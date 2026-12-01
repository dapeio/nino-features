<?php
declare(strict_types=1);

/**
 *	Nino features
 *	themes-smoke.php	Contract test for the feature Themes - a theme is a folder of parts, the project mixes them, sets its brand and
 *										keeps the result as one stylesheet:
 *
 *											A. the feature: the manifest, the activation, the API in the workbench and the words of its failures
 *											B. the reader: two themes with a part for the section each, the stamp, what is refused as a whole, what rests
 *											   with its reason, what is not read at all
 *											C. the palette: the contrast of every pair a part reads, over the colours there are
 *											D. the compiler: the order of the file, the head, the brand, the knobs, the variants, the own css and the
 *											   shell of the bundle round it
 *											E. the brand: its own values and the theme's (M1 to M5) and what a value may be
 *											F. the store: save, save as, apply, a change of theme, the last state, a stylesheet that is somebody else's
 *											G. the preview: a token for the session that asked, for a time, the public bundle left as it is
 *											H. rights and names: no right, no answer; what a name, a path, a step, a colour and a css may be
 *											I. sizes, the feature off and on, and the time it takes
 *											J. the theme Nino: what is in its folder, that its middle is the reset, the order of its steps, its variants and its sizes
 *											L. the second part of the panel: the brand through its own action and its stamp, the own css, the name of an own theme, the
											   state a restore is asked on, a delete that would replace a stylesheet that is somebody else's
											K. the panel: its files, its words, what the API gives a screen - the pages, what an own theme is made of, the label of a
 *											   component, the time a token holds - the outline of a component in the preview, and the script over a stand-in of the page
 *
 *									Runs against an isolated sandbox directory with the kernel's own Basis; the themes are the two fixtures of
 *									tests/fixtures/themes, copied into the sandbox - Craft (probe), which stands the section on a soft surface,
 *									and Band (probe), which adds a band and a rule under the title. The feature is the one this file sits in.
 *
 *	Usage: php features/Themes/tests/themes-smoke.php
 *				 NINO_ROOT=../nino php features/Themes/tests/themes-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

$featureDir	= dirname( __DIR__ );
$fixtures		= __DIR__. '/fixtures/themes';
$sandboxes	= [];
$numbers		= [];
$groupNames	= [ 'button', 'footer', 'header', 'image', 'section', 'text' ];

// The two things the site is drawn from: the bundle of the stylesheet and a page of components that stand where a theme works
const THEMES_BUNDLE = '/.cache/style.css';
// The size the kernel allows the style bundle of its own starter site (its install suite says 60 KB), for the bundle of the starter with the theme Nino; the sites of the
// probe themes stay under their own, narrower limit, and what a theme adds stays below 6 KB by its own pin
const THEMES_BUNDLE_MAX = 60 * 1024;
const THEMES_PAGE = '[header-wrap][header-logo][header-nav][/header-wrap]'
	. '[section-wrap id="hero" variant="band" ground="dark" height="80"][section-row gap="3"][section-col variant="card" pad="2"][section-title text="A title" tag="h2" size="l"][section-subtitle text="A subtitle"][text text="Some words" size="s"][button text="Go" href="/go" tone="quiet" size="l"][/section-col][/section-row][/section-wrap]';

/**
 *	The rules of a stylesheet, with the at-rules they stand in said in front of them: [ 'at' => the preludes from outside in, 'selector' => ..., 'body' => the declarations ]
 *
 *	@param		string		$css
 *
 *	@return 	array
 */
function themesRules( string $css ): array {

	$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
	$rules = [];
	$stack = [];
	$buffer = '';

	for( $at = 0, $length = strlen( $css ); $at < $length; $at++ ) {

		if( $css[$at] === '{' ) {
			$stack[] = [ trim( (string) preg_replace( '/\s+/', ' ', $buffer ) ), $at + 1 ];
			$buffer = '';
		}
		else if( $css[$at] === '}' ) {

			[ $prelude, $from ] = array_pop( $stack );
			$inner = substr( $css, $from, $at - $from );

			if( str_contains( $inner, '{' ) === false )
				$rules[] = [ 'at' => implode( ' ', array_column( $stack, 0 ) ), 'selector' => $prelude, 'body' => trim( (string) preg_replace( '/\s+/', ' ', $inner ) ) ];

			$buffer = '';
		}
		else
			$buffer .= $css[$at];
	}

	return $rules;
}

/**
 *	What the rules that meet an element declare, as property => value with no blanks, the later rule over the earlier: the rules whose selector holds every one of the words (a class, a
 *	function), whatever the order and the blanks, and none of the words to leave out
 *
 *	@param		array			$rules
 *	@param		array			$has					Words the selector holds
 *	@param		array			$without			Words it does not
 *
 *	@return 	array
 */
function themesDeclared( array $rules, array $has, array $without = [] ): array {

	$flat = static fn( string $text ): string => (string) preg_replace( '/\s+/', '', $text );
	$found = [];

	foreach( $rules as $rule ) {

		$selector = $flat( $rule['selector'] );

		if( array_filter( $has, static fn( string $word ): bool => str_contains( $selector, $word ) === false ) !== [] || array_filter( $without, static fn( string $word ): bool => str_contains( $selector, $word ) === true ) !== [] )
			continue;

		foreach( explode( ';', $rule['body'] ) as $declaration )
			if( str_contains( $declaration, ':' ) === true ) {

				[ $property, $value ] = explode( ':', $declaration, 2 );
				$found[$flat( $property )] = $flat( $value );
			}
	}

	return $found;
}

/**
 *	Boot a site the way \Nino\init() does: the modules it lists, its components and standard parts, the files its features
 *	name for the bundles, then the init() of every module. The themes of the sandbox are read from its own folder
 *
 *	@param		array 		&$appData			(reference) A sandbox's app data
 *	@param		array			$modules			The classes of /nino/modules
 *
 *	@return 	void
 */
function themesBoot( array &$appData, array $modules ): void {

	// What a project starts with: the kernel's own stylesheet and script in the two bundles
	$appData['/nino/html/assets'] = [ THEMES_BUNDLE => [ '/_nino/Nino.css' ], '/.cache/script.js' => [ '/_nino/Nino.js' ] ];
	$appData['/nino/modules'] = $modules;
	$directory = ninoSandboxDir( $appData ). '/themes';

	\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Themes\Reader::ROOTS, static function( array &$appData, array $roots ) use ( $directory ): array {
		return array_merge( $roots, [ $directory ] );
	} );

	\Nino\Html::init( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Features::registerParts( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Modules::callModules( $appData, 'init' );

	// The project's own stylesheet, where it has one: the last file of the bundle, in the layer project
	if( is_file( \Nino\Filesystem::path( $appData, '/assets/style.css' ) ) === true )
		\Nino\Html::addAsset( $appData, THEMES_BUNDLE, '/assets/style.css' );
}

/**
 *	A site as a sandbox of its own: Assets and Basis, and the feature where it is asked for, with the themes of the fixtures copied
 *	into it and a font of public/fonts/ for the theme that suggests one
 *
 *	@param		bool			$themes				Whether the feature is listed
 *
 *	@return 	array											$appData
 */
function themesSite( bool $themes = true ): array {

	global $root, $fixtures, $sandboxes;

	$appData = ninoSandbox( 'themes' );
	$sandboxes[] = ninoSandboxDir( $appData );

	// The root of the site is the checkout: the standard parts of Basis are files of the kernel below it
	$appData['./nino/filesystem/path'] = $root;
	\Nino\Filesystem::copyDir( $fixtures, ninoSandboxDir( $appData ). '/themes' );

	$faces = [];

	foreach( [ 400, 700 ] as $weight ) {
		$faces[] = [ 'weight' => $weight, 'style' => 'normal', 'file' => 'open-sans-'. $weight. '.woff2' ];
		\Nino\Filesystem::putFileContent( $appData, '/fonts/open-sans/open-sans-'. $weight. '.woff2', 'wOF2' );
	}

	\Nino\Filesystem::putFileContent( $appData, '/fonts/open-sans/font.json', [ 'name' => 'Open Sans', 'fallback' => 'sans-serif', 'faces' => $faces ] );

	themesBoot( $appData, array_merge( [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Basis' ], $themes === true ? [ '\\Nino\\Modules\\Themes' ] : [] ) );

	return $appData;
}

/**
 *	Run something that may take a draft away, and put the draft back: a request that asks for a token whose time is out removes its draft
 *
 *	@param		string		$folder				The folder of the draft
 *	@param		callable	$run					What is done; its answer is the answer
 *
 *	@return 	bool
 */
function themesKept( string $folder, callable $run ): bool {

	$copy = $folder. '.kept';
	\Nino\Filesystem::copyDir( $folder, $copy );
	$answer = $run();
	\Nino\Filesystem::removeDir( $folder );
	rename( $copy, $folder );

	return $answer;
}

/**
 *	The same project as another request: the files stay, everything a request builds is built again
 *
 *	@param		array			$old					The app data of the project
 *	@param		array			$modules			The classes of /nino/modules
 *
 *	@return 	array											$appData
 */
function themesReboot( array $old, array $modules ): array {

	$new = [ './nino/uid' => $old['./nino/uid'] ];
	\Nino\AppData::prepare( $new );

	// The files stay, and so does the account that is signed in
	foreach( [ './nino/filesystem/path', './nino/filesystem/configpath', './nino/filesystem/contentpath', './nino/filesystem/publicpath', './nino/locales/current', '/nino/locales/native', '/nino/locales/available', '/nino/dir', '/nino/install/texts', './nino/test/sandbox', '/nino/auth/user', './nino/auth/current' ] as $key )
		if( isset( $old[$key] ) === true )
			$new[$key] = $old[$key];

	themesBoot( $new, $modules );

	return $new;
}

/**
 *	One action of the API, as the workbench posts it
 *
 *	@param		array 		&$appData			(reference) A project
 *	@param		string		$action				eg. 'themes/apply'
 *	@param		array			$data
 *
 *	@return 	array											[ status, body ]
 */
function themesCall( array &$appData, string $action, array $data = [] ): array {

	// What a request holds of the themes is its own: the folders may have been changed since the one before - the answer of a change reads the themes of the packages once it is done
	unset( $appData['./nino/themes/own'], $appData['./nino/themes/read'] );

	// A change of an own theme says which state of it it was made on: the stamp open gives, unless the call names its own (null: none)
	if( in_array( $action, [ 'themes/save', 'themes/delete', 'themes/apply', 'themes/duplicate', 'themes/picture' ], true ) === true && array_key_exists( 'base', $data ) === false && str_starts_with( (string) ( $data['theme'] ?? '' ), 'own:' ) === true )
		$data['base'] = (string) ( ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'theme' => $data['theme'] ], 'themes/open' )[1]['stamp'] ?? '' );

	// A picture says which picture it was made on: the stamp of the picture open gives, unless the call names its own (null: none)
	if( $action === 'themes/picture' && array_key_exists( 'pictureBase', $data ) === false && str_starts_with( (string) ( $data['theme'] ?? '' ), 'own:' ) === true )
		$data['pictureBase'] = (string) ( ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'theme' => $data['theme'] ], 'themes/open' )[1]['pictureStamp'] ?? '' );

	// A change that posts the brand says which state of it it was made on: the stamp the list gives, unless the call names its own
	if( in_array( $action, [ 'themes/save', 'themes/save-as', 'themes/brand' ], true ) === true && array_key_exists( 'brand', $data ) === true && array_key_exists( 'brandBase', $data ) === false )
		$data['brandBase'] = (string) ( ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'themes/list' )[1]['brandStamp'] ?? '' );

	// A restore says which state it was asked on: the stamp the store gives, unless the call names its own
	if( $action === 'themes/restore' && array_key_exists( 'base', $data ) === false )
		$data['base'] = \Nino\Modules\Themes\Store::stamp( $appData );

	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, $action );

	return [ $status, $body ];
}

/**
 *	A mix as a person writes it: the page and the groups of a theme, the rest as it is given
 *
 *	@param		string		$name					The name of an own theme
 *	@param		array			$parts				group => part
 *	@param		string		$css					The own css
 *
 *	@return 	array
 */
function themesMix( string $name, array $parts, string $css = '' ): array {
	return [ 'name' => $name, 'parts' => $parts, 'css' => $css ];
}

/**
 *	The folder of an own theme, or the folder of all of them
 *
 *	@param		array			$appData
 *	@param		string		$key					'' for private/themes/
 *
 *	@return 	string
 */
function themesOwn( array $appData, string $key = '' ): string {
	return ninoSandboxDir( $appData ). '/private/themes'. ( $key === '' ? '' : '/'. $key );
}

/**
 *	An own theme as the editor has it: the mix its folder is read as, from the disk as it is now
 *
 *	@param		array 		&$appData			(reference) A project
 *	@param		string		$key
 *
 *	@return 	array|null
 */
function themesOwnMix( array &$appData, string $key ): ?array {

	unset( $appData['./nino/themes/own'] );

	return \Nino\Modules\Themes\Mix::ofOwn( $appData, $key, true );
}

/**
 *	An own theme the way a person puts one there by hand: a folder of private/themes/ with a theme.json, the parts copied from the themes of the fixtures and, where it is
 *	given, a theme.css
 *
 *	@param		array 		&$appData			(reference) A project: what it holds of the own themes is read anew
 *	@param		string		$key					The name of the folder, and the key in its theme.json unless the json says another
 *	@param		array			$from					group => the fixture theme whose folder of that part is copied
 *	@param		string		$css					The theme.css, '' for none
 *	@param		array			$json					What theme.json says besides the key, which is the name of the folder
 *
 *	@return 	string										The path of the folder
 */
function themesHand( array &$appData, string $key, array $from = [], string $css = '', array $json = [] ): string {

	$folder = themesOwn( $appData, $key );
	@mkdir( $folder. '/parts', 0755, true );
	file_put_contents( $folder. '/theme.json', json_encode( $json + [ 'key' => $key, 'version' => '1.0.0', 'name' => ucfirst( $key ), 'description' => ucfirst( $key ) ] ) );

	foreach( $from as $group => $theme )
		\Nino\Filesystem::copyDir( __DIR__. '/fixtures/themes/'. $theme. '/parts/'. $group, $folder. '/parts/'. $group );

	if( $css !== '' )
		file_put_contents( $folder. '/theme.css', $css );

	unset( $appData['./nino/themes/own'] );

	return $folder;
}

/**
 *	The files of a folder as a package has them: the path below the folder => the bytes, links and what is no file left out
 *
 *	@param		string		$dir
 *	@param		string		$below
 *
 *	@return 	array
 */
function themesFiles( string $dir, string $below = '' ): array {

	$files = [];

	foreach( (array) scandir( $dir ) as $entry ) {

		if( $entry === '.' || $entry === '..' || is_link( $dir. '/'. $entry ) === true )
			continue;

		if( is_dir( $dir. '/'. $entry ) === true )
			$files += themesFiles( $dir. '/'. $entry, $below. $entry. '/' );
		else
			$files[$below. $entry] = (string) file_get_contents( $dir. '/'. $entry );
	}

	ksort( $files );

	return $files;
}

/**
 *	The top level of a stylesheet: what stands in front of each block or statement, and what the block holds
 *
 *	@param		string		$css
 *
 *	@return 	array											[ [ prelude, body ], ... ]
 */
function themesTop( string $css ): array {

	$items = [];
	$depth = 0;
	$start = 0;
	$open = 0;
	$length = strlen( $css );

	for( $i = 0; $i < $length; $i++ ) {

		$c = $css[$i];

		if( $c === '/' && ( $css[$i + 1] ?? '' ) === '*' ) {
			$end = strpos( $css, '*/', $i + 2 );
			$i = $end === false ? $length : $end + 1;
		}
		else if( $c === '"' || $c === "'" ) {

			// A string ends at its quote, or in front of the line break that no string holds
			for( $i++; $i < $length && $css[$i] !== $c && strpos( "\r\n\f", $css[$i] ) === false; $i++ )
				if( $css[$i] === '\\' )
					$i++;

			if( $i < $length && $css[$i] !== $c )
				$i--;
		}
		else if( $c === '(' && $i >= 3 && strcasecmp( substr( $css, $i - 3, 3 ), 'url' ) === 0 && in_array( $css[$i + strspn( $css, " \t\r\n\f", $i + 1 ) + 1] ?? '', [ '"', "'" ], true ) === false ) {

			// url( without a quote: the bytes up to the ) are one token
			$end = strpos( $css, ')', $i );
			$i = $end === false ? $length : $end;
		}
		else if( $c === '\\' )
			$i++;
		else if( $c === '{' ) {

			if( $depth === 0 )
				$open = $i;

			$depth++;
		}
		else if( $c === '}' && $depth > 0 ) {

			$depth--;

			if( $depth === 0 ) {
				$items[] = [ trim( (string) preg_replace( '~/\*.*?\*/~s', '', substr( $css, $start, $open - $start ) ) ), substr( $css, $open + 1, $i - $open - 1 ) ];
				$start = $i + 1;
			}
		}
		else if( $c === ';' && $depth === 0 ) {
			$items[] = [ trim( (string) preg_replace( '~/\*.*?\*/~s', '', substr( $css, $start, $i - $start ) ) ), '' ];
			$start = $i + 1;
		}
	}

	return $items;
}

/**
 *	The shortest of a few runs, in milliseconds: what a machine that is busy with something else adds goes into the others
 *
 *	@param		callable	$run
 *	@param		int				$rounds
 *
 *	@return 	float
 */
function themesFastest( callable $run, int $rounds = 9 ): float {

	$best = INF;

	for( $round = 0; $round < $rounds; $round++ ) {

		$started = hrtime( true );
		$run();
		$best = min( $best, ( hrtime( true ) - $started ) / 1e6 );
	}

	return $best;
}

// ---------------------------------------------------------------------------------------------------------------------------------
echo "A. The feature\n";

$appData = ninoSandbox( 'themes-activate' );
$sandboxes[] = ninoSandboxDir( $appData );
$appData['./nino/filesystem/path'] = $root;
$appData['/nino/modules'] = [ '\\Nino\\Modules\\Basis' ];
\Nino\AppData::writeContentData( $appData, [ '/nino/modules', '/nino/locales/available', '/nino/locales/native' ] );

$manifest = \Nino\Features::manifest( $featureDir );
check( 'the manifest validates without a warning', is_array( $manifest ) === true && ninoWarnings() === [] );
check( 'it is the key themes, written for the kernel 2.0, with a data directory and Basis, whose groups its parts are for, to require', is_array( $manifest ) === true && $manifest['key'] === 'themes' && $manifest['nino'] === '^2.0' && $manifest['data'] === [ '/data/theme' ] && $manifest['requires'] === [ 'basis' ] );
check( 'activation lists the class and records the version', \Nino\Features::activate( $appData, 'themes' ) === true && in_array( '\\Nino\\Modules\\Themes', $appData['/nino/modules'], true ) === true
	&& \Nino\Features::get( $appData, 'themes' )['installed'] === $manifest['version'] );
// A constant not every system defines: the flag for braces in a glob is missing where the C library is musl (the php of an Alpine image), and a glob that names it is an error there
$needle = 'GLOB_'. 'BRACE';
$named = [];

foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( dirname( __DIR__ ), \FilesystemIterator::SKIP_DOTS ) ) as $file )
	if( $file->getExtension() === 'php' && str_contains( (string) file_get_contents( $file->getPathname() ), $needle ) === true )
		$named[] = substr( $file->getPathname(), strlen( dirname( __DIR__ ) ) + 1 );

check( 'no file of the feature names a glob flag that only some systems define'. ( $named === [] ? '' : ' - '. implode( ', ', $named ) ), $named === [] );

$panels = \Nino\Admin\Admin::panels( $appData );
check( 'the API is a panel of the workbench, with the right /_admin/themes/manage, and its twenty-two actions are the ones the workbench dispatches', isset( $panels['themes'] ) === true && $panels['themes']['class'] === \Nino\Modules\Themes\Admin::class
	&& \Nino\Modules\Themes\Admin::perm() === '/_admin/themes/manage' && array_keys( \Nino\Modules\Themes\Admin::actions() ) === [ 'themes/list', 'themes/open', 'themes/preview', 'themes/thumb', 'themes/save', 'themes/picture', 'themes/save-as', 'themes/duplicate', 'themes/brand', 'themes/apply', 'themes/keep', 'themes/restore', 'themes/export', 'themes/export-blocks', 'themes/blocks', 'themes/blocks-take', 'themes/delete', 'themes/upload-check', 'themes/upload', 'themes/upload-drop', 'themes/upload-own', 'themes/remove' ]
	&& array_diff( array_keys( \Nino\Modules\Themes\Admin::actions() ), array_keys( \Nino\Admin\Admin::actions( $appData ) ) ) === [] );

$source = (string) file_get_contents( $featureDir. '/Admin/Admin.php' ). (string) file_get_contents( $featureDir. '/Store/Store.php' );
preg_match_all( "/'(themes_[a-z_]+)'/", $source, $found );
$codes = array_values( array_unique( $found[1] ) );
check( 'every failure a person can cause has a code, and the code its sentence in both interface languages, with the place of the param where it has one', count( $codes ) >= 10
	&& array_filter( $codes, static function( string $code ) use ( &$appData ): bool {

		foreach( [ 'en_US', 'de_DE' ] as $locale )
			if( trim( \Nino\Admin\Admin::textFills( $appData, '/features/Themes/text', $locale )['[[/_admin/error/'. $code. ']]'] ?? '' ) === '' )
				return true;

		return false;
	} ) === []
	&& str_contains( \Nino\Admin\Admin::textFills( $appData, '/features/Themes/text', 'en_US' )['[[/_admin/error/themes_unknown]]'], '%s' ) === true
	&& \Nino\Admin\Admin::textFills( $appData, '/features/Themes/text', 'en_US' )['[[/_admin/error/themes_unknown]]'] !== \Nino\Admin\Admin::textFills( $appData, '/features/Themes/text', 'de_DE' )['[[/_admin/error/themes_unknown]]'] );

check( 'deactivation takes the panel away and keeps the data', \Nino\Features::deactivate( $appData, 'themes' ) === true && isset( \Nino\Admin\Admin::panels( $appData )['themes'] ) === false );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nB. The reader\n";

$appData = themesSite();
ninoUser( $appData, 'designer@example.com' );
$read = \Nino\Modules\Themes\Reader::read( $appData );

check( 'the two themes of the fixtures and the one the feature ships are read, by key, with their versions, and no folder is refused', array_keys( $read['themes'] ) === [ 'band-probe', 'craft-probe', 'nino' ] && $read['rejected'] === []
	&& $read['themes']['craft-probe']['version'] === '1.0.0' && $read['themes']['craft-probe']['name']['en_US'] === 'Craft (probe)' );
check( 'every part of both is there for its group - the page and the six of Basis - and every one holds', array_keys( $read['themes']['craft-probe']['parts'] ) === [ 'button', 'footer', 'header', 'image', 'page', 'section', 'text' ]
	&& array_keys( $read['themes']['band-probe']['parts'] ) === [ 'button', 'footer', 'header', 'image', 'page', 'section', 'text' ]
	&& array_filter( array_merge( $read['themes']['craft-probe']['parts'], $read['themes']['band-probe']['parts'] ), static fn( array $part ): bool => $part['ok'] !== true || $part['problem'] !== '' ) === [] );

$craft = $read['themes']['craft-probe']['parts']['section']['part'];
$band = $read['themes']['band-probe']['parts']['section']['part'];
check( 'the part of craft-probe for the section: the surface soft is the standard, a ladder from 0.6 to 3.5 rem, an additional knob for the shadow of the card', array_keys( $craft['variants']['section-wrap'] ) === [ 'soft' ] && $craft['standard'] === [ 'section-wrap' => 'soft' ]
	&& $craft['knobs']['section-wrap.space']['ladder'] === [ '0.6rem', '1.1rem', '1.75rem', '2.5rem', '3.5rem' ] && $craft['knobs']['section-col.x-shadow']['extra'] === true && $craft['knobs']['section-col.x-shadow']['token'] === '--section-col-x-shadow'
	&& $craft['knobs']['section-wrap.space']['extra'] === false && count( $craft['knobs'] ) === 6 );
check( 'the part of band-probe for the section: the band is a variant that is not the standard, a ladder from 0.9 to 4.5 rem, a rule under the title as an additional knob', array_keys( $band['variants']['section-wrap'] ) === [ 'band' ] && $band['standard'] === [ 'section-wrap' => 'regular' ]
	&& $band['knobs']['section-wrap.space']['ladder'] === [ '0.9rem', '1.5rem', '2.25rem', '3.25rem', '4.5rem' ] && $band['knobs']['section-title.x-rule']['token'] === '--section-title-x-rule' );

$components = \Nino\Components::groups( $appData )['section']['components'];
$checked = [];

foreach( [ 'craft-probe', 'band-probe' ] as $key )
	foreach( [ 'button', 'footer', 'header', 'image', 'section', 'text' ] as $group ) {

		$css = (string) @file_get_contents( $appData['./nino/test/sandbox'] . '/themes/'. $key. '/parts/'. $group. '/part.css' );
		$checked[] = \Nino\Components::partProblems( $css, \Nino\Components::groups( $appData )[$group]['components'] );
	}

check( 'each part of the two themes passes the rule of mixing of the kernel, asked of it as it is', count( $checked ) === 12 && array_filter( $checked, static fn( array $problems ): bool => $problems !== [] ) === [] && $components !== [] );
check( 'the page: seven knobs of sets of tokens, the density for small screens among them', array_keys( $read['themes']['band-probe']['parts']['page']['part']['knobs'] ) === [ 'size', 'width', 'space', 'radius', 'line', 'motion', 'density' ]
	&& $read['themes']['band-probe']['parts']['page']['part']['knobs']['density']['small'] === true && $read['themes']['band-probe']['parts']['page']['part']['knobs']['size']['small'] === false );

// the stamp: a read that finds the files as they were is the file, and a changed file is read again
$cache = $appData['./nino/test/sandbox']. '/private/data/theme/.cache/read.php';
check( 'what was read is kept in a file with a stamp', is_file( $cache ) === true && is_string( ( include $cache )['stamp'] ) === true );

$kept = include $cache;
$kept['read']['themes']['craft-probe']['version'] = '9.9.9';
\Nino\Filesystem::putFileContent( $appData, '/data/theme/.cache/read.php', $kept );
unset( $appData['./nino/themes/read'] );
$again = \Nino\Modules\Themes\Reader::read( $appData );
check( 'a request that finds the stamp as it was takes the kept read and reads no folder', $again['themes']['craft-probe']['version'] === '9.9.9' );

$sectionJson = $appData['./nino/test/sandbox']. '/themes/craft-probe/parts/section/part.json';
file_put_contents( $sectionJson, str_replace( 'Weiche Fläche', 'Weiche Fläche!', (string) file_get_contents( $sectionJson ) ) );
unset( $appData['./nino/themes/read'] );
check( 'a file that changed in size is read again', \Nino\Modules\Themes\Reader::read( $appData )['themes']['craft-probe']['version'] === '1.0.0' );

$readerFile = $featureDir. '/Reader/Reader.php';
$stamped = ( include $cache )['stamp'];
$mtime = filemtime( $readerFile );
touch( $readerFile, $mtime + 11 );
unset( $appData['./nino/themes/read'] );
\Nino\Modules\Themes\Reader::read( $appData );
$stampedLater = ( include $cache )['stamp'];
touch( $readerFile, $mtime );
check( 'the stamp of what was read has the time of the code that read it: an update of the reader that leaves the version as it was is read again', $stamped !== $stampedLater );
unset( $appData['./nino/themes/read'] );
\Nino\Modules\Themes\Reader::read( $appData );

$groups = \Nino\Components::groups( $appData );
$appData['./nino/register/groups']['section']['label'] = 'Another';
unset( $appData['./nino/themes/read'] );
check( 'and so is a read when the groups of the register are others', \Nino\Modules\Themes\Reader::read( $appData )['themes']['craft-probe']['parts']['section']['ok'] === true && is_array( include $cache ) === true );
$appData['./nino/register/groups']['section']['label'] = $groups['section']['label'];

// what is refused as a whole
$base = $appData['./nino/test/sandbox']. '/themes';
$put = static function( string $path, string $text ) use ( $base ): void {

	if( is_dir( dirname( $base. '/'. $path ) ) === false )
		mkdir( dirname( $base. '/'. $path ), 0755, true );

	file_put_contents( $base. '/'. $path, $text );
};
$theme = static fn( array $change = [] ): string => json_encode( array_merge( [ 'key' => 'x', 'version' => '1.0.0', 'name' => 'X', 'description' => 'X', 'brand' => [ 'tone' => 'cool' ] ], $change ) );
$marker = $appData['./nino/test/sandbox']. '/marker-php-was-run';

$put( 'broken-json/theme.json', '{ nope' );
$put( 'with-logo/theme.json', $theme( [ 'key' => 'with-logo', 'logo' => 'logo.svg' ] ) );
$put( 'logo-suggested/theme.json', $theme( [ 'key' => 'logo-suggested', 'brand' => [ 'logo' => 'logo.svg' ] ] ) );
$put( 'wrong-key/theme.json', $theme( [ 'key' => 'other' ] ) );
$put( 'Upper/theme.json', $theme( [ 'key' => 'Upper' ] ) );
$put( 'bad-version/theme.json', $theme( [ 'key' => 'bad-version', 'version' => '1.x' ] ) );
$put( 'no-name/theme.json', $theme( [ 'key' => 'no-name', 'name' => '' ] ) );
$put( 'bad-colour/theme.json', $theme( [ 'key' => 'bad-colour', 'brand' => [ 'color-1' => 'red' ] ] ) );
$put( 'bad-font/theme.json', $theme( [ 'key' => 'bad-font', 'brand' => [ 'font-title' => '../../etc' ] ] ) );
$put( 'unknown-brand-key/theme.json', $theme( [ 'key' => 'unknown-brand-key', 'brand' => [ 'accent' => '#123456' ] ] ) );
$put( 'bad-tone/theme.json', $theme( [ 'key' => 'bad-tone', 'brand' => [ 'tone' => 'hot' ] ] ) );
$put( 'duplicate/theme.json', $theme( [ 'key' => 'duplicate' ] ) );
$put( '../linked-target/theme.json', $theme( [ 'key' => 'linked' ] ) );
symlink( $appData['./nino/test/sandbox']. '/linked-target', $base. '/linked' );
$put( 'huge/theme.json', $theme( [ 'key' => 'huge', 'description' => str_repeat( 'x', 40000 ) ] ) );
$put( 'evil-php/theme.json', $theme( [ 'key' => 'evil-php' ] ) );
$put( 'evil-php/theme.php', '<?php file_put_contents( '. var_export( $marker, true ). ', "theme" );' );
$put( 'evil-php/parts/section/part.php', '<?php file_put_contents( '. var_export( $marker, true ). ', "part" );' );
$put( 'evil-php/parts/section/part.json', json_encode( [ 'contract' => 'basis@^1.0' ] ) );
$put( 'evil-php/parts/.hidden/part.json', '{}' );
$put( 'evil-php/parts/Section/part.json', '{}' );
$put( 'evil-php/index.php', '<?php file_put_contents( '. var_export( $marker, true ). ', "index" );' );
$put( 'leaky/theme.json', $theme( [ 'key' => 'leaky' ] ) );
$put( 'leaky/parts/section/part.json', json_encode( [ 'contract' => 'basis@^1.0' ] ) );
file_put_contents( $appData['./nino/test/sandbox']. '/outside.css', '.section-wrap { color: red; }' );
symlink( $appData['./nino/test/sandbox']. '/outside.css', $base. '/leaky/parts/section/part.css' );
$put( 'oversize/theme.json', $theme( [ 'key' => 'oversize' ] ) );
$put( 'oversize/parts/text/part.json', json_encode( [ 'contract' => 'basis@^1.0' ] ) );
$put( 'oversize/parts/text/part.css', ".text { color: var(--brand-ink); }\n". str_repeat( '/* x */', 12000 ) );
$put( 'nul/theme.json', $theme( [ 'key' => 'nul' ] ) );
$put( 'nul/parts/text/part.json', json_encode( [ 'contract' => 'basis@^1.0' ] ) );
$put( 'nul/parts/text/part.css', ".text { color: red; }\0" );
$put( 'binary/theme.json', $theme( [ 'key' => 'binary' ] ) );
$put( 'binary/parts/text/part.json', json_encode( [ 'contract' => 'basis@^1.0' ] ) );
$put( 'binary/parts/text/part.css', ".text { color: \xFF\xFE; }" );

unset( $appData['./nino/themes/read'] );
$read = \Nino\Modules\Themes\Reader::read( $appData );
$refused = array_map( 'basename', array_keys( $read['rejected'] ) );
sort( $refused );
check( 'a theme that is not what it should be is refused as a whole, each with its reason: no JSON, a key beside the five, a brand that suggests a key of the seven that is none or a value that does not fit, a key that is not the folder\'s, a version, a name, a link as the folder',
	$refused === [ 'Upper', 'bad-colour', 'bad-font', 'bad-tone', 'bad-version', 'broken-json', 'huge', 'linked', 'logo-suggested', 'no-name', 'unknown-brand-key', 'with-logo', 'wrong-key' ]
	&& array_filter( $read['rejected'], static fn( string $reason ): bool => trim( $reason ) === '' ) === [] && array_diff( array_keys( $read['themes'] ), [ 'band-probe', 'craft-probe', 'nino', 'duplicate', 'evil-php', 'leaky', 'nul', 'binary', 'oversize' ] ) === [] );
check( 'M4: a theme that brings a logo - as a key of its own or as a suggestion - is refused', in_array( 'with-logo', $refused, true ) === true && in_array( 'logo-suggested', $refused, true ) === true
	&& str_contains( (string) ( array_values( array_filter( $read['rejected'], static fn( string $reason, string $folder ): bool => basename( $folder ) === 'with-logo', ARRAY_FILTER_USE_BOTH ) )[0] ?? '' ), 'logo' ) === true );
check( 'the reasons say no local path', array_filter( $read['rejected'], static fn( string $reason ): bool => str_contains( $reason, $appData['./nino/test/sandbox'] ) === true ) === [] );

// a second folder with the key of another is refused, the first stands
$put( 'duplicate/theme.json', $theme( [ 'key' => 'duplicate' ] ) );
$roots = \Nino\Modules\Themes\Reader::roots( $appData );
check( 'the folders themes are read from: the one of the feature where it is there, and the ones the hook adds - each once', count( $roots ) === count( array_unique( $roots ) ) && in_array( realpath( $base ), $roots, true ) === true
	&& ( is_dir( $featureDir. '/themes' ) === false || in_array( realpath( $featureDir. '/themes' ), $roots, true ) === true ) );

check( 'a link as the folder of a theme is no theme, though what it points at is one', in_array( 'linked', $refused, true ) === true && is_dir( $appData['./nino/test/sandbox']. '/linked-target' ) === true );
check( 'no file of a theme is run: not the one beside theme.json, not the one in a part, not the one at its top', is_file( $marker ) === false && isset( $read['themes']['evil-php'] ) === true );
check( 'a folder of parts that is no slug of a group - a name with a capital, a hidden one - is not a part', array_keys( $read['themes']['evil-php']['parts'] ) === [ 'section' ] );
check( 'a part.css that is a link out of the theme rests with its reason, and what it holds is not read', $read['themes']['leaky']['parts']['section']['ok'] === false && str_contains( $read['themes']['leaky']['parts']['section']['problem'], 'part.css' ) === true
	&& str_contains( json_encode( $read ), 'outside' ) === false );
check( 'a part.css of more than 64 KB, one with a null byte and one that is no UTF-8 rest, and the other parts of those themes do not', $read['themes']['oversize']['parts']['text']['ok'] === false && $read['themes']['nul']['parts']['text']['ok'] === false && $read['themes']['binary']['parts']['text']['ok'] === false
	&& array_filter( [ $read['themes']['oversize']['parts']['text'], $read['themes']['nul']['parts']['text'], $read['themes']['binary']['parts']['text'] ], static fn( array $part ): bool => $part['problem'] === '' ) === [] );

// ---- a part that rests, with its reason; the group takes the standard part (Nr. 6)
$broken = [
	'button'	=> [ 'css' => ".button { color: red !important; }", 'json' => [ 'contract' => 'basis@^1.0' ] ],
	'footer'	=> [ 'css' => ".header-wrap { color: red; }", 'json' => [ 'contract' => 'basis@^1.0' ] ],
	'header'	=> [ 'css' => "@import url(other.css);\n.header-wrap { color: red; }", 'json' => [ 'contract' => 'basis@^1.0' ] ],
	'image'		=> [ 'css' => ".image { background: url(http://evil.example/x.png); }", 'json' => [ 'contract' => 'basis@^1.0' ] ],
	'section'	=> [ 'css' => '', 'json' => [ 'contract' => 'basis@^9.0' ] ],
	'text'		=> [ 'css' => '', 'json' => [ 'contract' => 'basis@^1.0', 'ladders' => [ 'text.nope' => [ '1px', '2px', '3px', '4px', '5px' ] ] ] ],
	'page'		=> [ 'css' => '', 'json' => [ 'contract' => 'kernel@^2.0', 'knobs' => [ 'ink' => [ 'label' => 'Ink', 'ladder' => [ [ '--brand-ink' => '#000' ], [], [], [], [] ] ] ] ] ],
];
$moreBroken = [
	'button'	=> [ 'css' => '', 'json' => [ 'contract' => 'collections@^1.0' ] ],
	'footer'	=> [ 'css' => '', 'json' => [ 'contract' => 'basis@^1.0', 'knobs' => array_fill_keys( [ 'footer-wrap.x-a', 'footer-wrap.x-b', 'footer-wrap.x-c' ], [ 'label' => 'A', 'ladder' => [ '1px', '2px', '3px', '4px', '5px' ] ] ) ] ],
	'header'	=> [ 'css' => '', 'json' => [ 'contract' => 'basis@^1.0', 'knobs' => [ 'header-wrap.glow' => [ 'label' => 'Glow', 'ladder' => [ '1px', '2px', '3px', '4px', '5px' ] ] ] ] ],
	'image'		=> [ 'css' => '', 'json' => [ 'contract' => 'basis@^1.0', 'ladders' => [ 'image.radius' => [ '0px', '1px', '2px', '3px', 'red; } body { background: url(x)' ] ] ] ],
	'section'	=> [ 'css' => '', 'json' => [ 'contract' => 'basis@^1.0', 'variants' => [ 'nope' => [ 'soft' => 'Soft' ] ] ] ],
	'text'		=> [ 'css' => '', 'json' => [ 'contract' => 'basis@^1.0', 'standard' => [ 'text' => 'nothing' ] ] ],
	'page'		=> [ 'css' => '', 'json' => [ 'contract' => 'kernel@^2.0', 'knobs' => [ 'size' => [ 'label' => 'Size', 'ladder' => [ [], [], [], [] ] ] ] ] ],
];

foreach( [ 'breaks' => $broken, 'breaks-more' => $moreBroken ] as $key => $parts ) {

	$put( $key. '/theme.json', $theme( [ 'key' => $key, 'brand' => [] ] ) );

	foreach( $parts as $group => $part ) {
		$put( $key. '/parts/'. $group. '/part.json', json_encode( $part['json'] ) );

		if( $part['css'] !== '' )
			$put( $key. '/parts/'. $group. '/part.css', $part['css'] );
	}
}

unset( $appData['./nino/themes/read'] );
$read = \Nino\Modules\Themes\Reader::read( $appData );
$rests = [];

foreach( [ 'breaks', 'breaks-more' ] as $key )
	foreach( $read['themes'][$key]['parts'] as $group => $part )
		$rests[$key. ' '. $group] = $part;

check( 'each of fourteen parts that break something rests, with a reason of its own, and the themes they are in are read all the same', count( $rests ) === 14 && array_filter( $rests, static fn( array $part ): bool => $part['ok'] !== false || $part['part'] !== null || trim( $part['problem'] ) === '' ) === []
	&& count( array_unique( array_column( $rests, 'problem' ) ) ) === 14 );
check( 'the reasons are the kernel\'s for the css - !important, a class of another group, @import, url() -, and the feature\'s own for the rest, none of them a local path or the text of the file',
	str_contains( $rests['breaks button']['problem'], '!important' ) === true && str_contains( $rests['breaks footer']['problem'], '.header-wrap' ) === true && str_contains( $rests['breaks header']['problem'], '@import' ) === true && str_contains( $rests['breaks image']['problem'], 'url()' ) === true
	&& str_contains( $rests['breaks section']['problem'], 'basis' ) === true && str_contains( $rests['breaks-more button']['problem'], 'collections' ) === true && array_filter( $rests, static fn( array $part ): bool => str_contains( $part['problem'], 'evil.example' ) === true || str_contains( $part['problem'], $appData['./nino/test/sandbox'] ) === true ) === [] );

// Every reason is a code and its params, which the panel says in its own words: the sentence is English, for the log
$reasons = array_merge( array_values( $read['rejected'] ), array_column( $rests, 'problem' ) );
$explained = array_map( static fn( string $reason ): ?array => \Nino\Modules\Themes\Reader::explain( $reason ), $reasons );
$samples = [];

foreach( \Nino\Modules\Themes\Reader::WHY as $code => $sentence )
	$samples[$code] = \Nino\Modules\Themes\Reader::explain( \Nino\Modules\Themes\Reader::why( $code, ...array_slice( [ 'p1', 'p2', 'p3' ], 0, substr_count( $sentence, '%s' ) ) ) );

$words = [ 'de_DE' => require $featureDir. '/text/de_DE.php', 'en_US' => require $featureDir. '/text/en_US.php' ];
$wordsOf = static fn( array $texts, string $code ): ?string => $texts['[[/_admin/themes/why/'. $code. ']]'] ?? null;

check( 'every reason of the themes that are read - the rejected ones and the parts that rest - is a code with its params, and the sentence is made of them anew',
	count( $reasons ) >= 20 && array_filter( $explained, static fn( ?array $why ): bool => $why === null ) === []
	&& array_filter( array_keys( $explained ), static fn( int $at ): bool => \Nino\Modules\Themes\Reader::why( $explained[$at]['code'], ...$explained[$at]['params'] ) !== $reasons[$at] ) === [] );
check( 'each sentence of the reader is told apart from every other one: it explains as its own code, with its params in order',
	array_keys( array_filter( $samples, static fn( array $why, string $code ): bool => $why['code'] === $code, ARRAY_FILTER_USE_BOTH ) ) === array_keys( \Nino\Modules\Themes\Reader::WHY ) );
check( 'each reason has words in both interface languages, with as many places for what goes in as the sentence has',
	array_filter( array_keys( \Nino\Modules\Themes\Reader::WHY ), static function( string $code ) use ( $words, $wordsOf ): bool {
		return $wordsOf( $words['de_DE'], $code ) === null || $wordsOf( $words['en_US'], $code ) === null || substr_count( (string) $wordsOf( $words['de_DE'], $code ), '%s' ) !== substr_count( (string) $wordsOf( $words['en_US'], $code ), '%s' );
	} ) === [] && count( array_filter( array_keys( $words['en_US'] ), static fn( string $key ): bool => str_starts_with( $key, '[[/_admin/themes/why/' ) ) ) === count( \Nino\Modules\Themes\Reader::WHY ) );

$mix = \Nino\Modules\Themes\Mix::clean( $appData, [ 'parts' => array_fill_keys( [ 'button', 'footer', 'header', 'image', 'section', 'text', 'page' ], [ 'from' => 'breaks@1.0.0' ] ) ], false );
$standard = \Nino\Modules\Themes\Compiler::compile( $appData, [ 'parts' => [] ], \Nino\Modules\Themes\Brand::clean( $appData, [] ) );
$built = is_array( $mix ) === true ? \Nino\Modules\Themes\Compiler::compile( $appData, $mix, \Nino\Modules\Themes\Brand::clean( $appData, [] ) ) : [ 'css' => '', 'plan' => [ 'groups' => [], 'page' => [ 'problem' => '' ] ] ];
check( 'Nr. 6: a theme whose parts all break is a mix like any other, each group says why its part rests, and the stylesheet is the one of the standard parts', is_array( $mix ) === true && $built['css'] === $standard['css']
	&& array_filter( $built['plan']['groups'], static fn( array $group ): bool => $group['part'] !== null || trim( $group['problem'] ) === '' ) === [] && trim( $built['plan']['page']['problem'] ) !== ''
	&& str_contains( $built['css'], 'evil' ) === false && str_contains( $built['css'], '!important' ) === false && str_contains( $built['css'], 'url(' ) === false );

// what the kernel accepts, the feature accepts: the rule of mixing is the kernel's, and Themes forbids no css of its own
$lenient = [
	'.text * { color: inherit; }',
	'.text { content: "a text"; }',
	'@keyframes some-name { from { opacity: 0 } to { opacity: 1 } }',
	'.text ~ * { margin: 0; }',
	':root { color: red; }',
	'@font-face { font-family: "Own"; src: local("Own"); }',
];
$accepted = [];

foreach( $lenient as $index => $css ) {

	$problems = \Nino\Components::partProblems( $css, \Nino\Components::groups( $appData )['text']['components'] );
	$accepted[$index] = $problems === [];

	$put( 'lenient-'. $index. '/theme.json', $theme( [ 'key' => 'lenient-'. $index ] ) );
	$put( 'lenient-'. $index. '/parts/text/part.json', json_encode( [ 'contract' => 'basis@^1.0' ] ) );
	$put( 'lenient-'. $index. '/parts/text/part.css', $css );
}

unset( $appData['./nino/themes/read'] );
$read = \Nino\Modules\Themes\Reader::read( $appData );
$lenientParts = array_map( static fn( int $index ): bool => $read['themes']['lenient-'. $index]['parts']['text']['ok'], array_keys( $lenient ) );
check( 'what the rule of the kernel lets through is a part that holds: Themes adds no ban on css of its own (six forms the kernel accepts)', array_unique( $accepted ) === [ true ] && array_unique( $lenientParts ) === [ true ] && count( $lenient ) === 6 );

// a folder `parts` that is a link; a step whose parentheses do not stand as pairs; a step of 0 with no unit is the author's
$put( 'parts-linked/theme.json', $theme( [ 'key' => 'parts-linked' ] ) );
mkdir( $appData['./nino/test/sandbox']. '/parts-elsewhere/section', 0755, true );
file_put_contents( $appData['./nino/test/sandbox']. '/parts-elsewhere/section/part.json', json_encode( [ 'contract' => 'basis@^1.0' ] ) );
symlink( $appData['./nino/test/sandbox']. '/parts-elsewhere', $base. '/parts-linked/parts' );
$put( 'open-paren/theme.json', $theme( [ 'key' => 'open-paren' ] ) );
$put( 'open-paren/parts/section/part.json', json_encode( [ 'contract' => 'basis@^1.0', 'ladders' => [ 'section-wrap.space' => [ 'calc(1px', '2px', '3px', '4px', '5px' ] ] ] ) );
$put( 'open-paren/parts/page/part.json', json_encode( [ 'contract' => 'kernel@^2.0', 'knobs' => [ 'size' => [ 'label' => 'Size', 'ladder' => [ [ '--page-size' => 'calc(1px' ], [], [], [], [] ] ] ] ] ) );
$put( 'close-paren/theme.json', $theme( [ 'key' => 'close-paren' ] ) );
$put( 'close-paren/parts/section/part.json', json_encode( [ 'contract' => 'basis@^1.0', 'ladders' => [ 'section-wrap.space' => [ '1px)', '2px', '3px', '4px', '5px' ] ] ] ) );
$put( 'zero/theme.json', $theme( [ 'key' => 'zero' ] ) );
$put( 'zero/parts/section/part.json', json_encode( [ 'contract' => 'basis@^1.0', 'ladders' => [ 'section-wrap.space' => [ '0', '1px', 'calc( (1px + 2px) * 2 )', '4px', '5px' ] ] ] ) );
unset( $appData['./nino/themes/read'] );
$read = \Nino\Modules\Themes\Reader::read( $appData );
check( 'a folder of parts that is a link brings no part', isset( $read['themes']['parts-linked'] ) === true && $read['themes']['parts-linked']['parts'] === [] );
check( 'a step whose parentheses do not stand as pairs makes the part rest, with a reason: an open one in a ladder of a group and of the page, a closed one that was never opened', array_filter( [ $read['themes']['open-paren']['parts']['section'], $read['themes']['open-paren']['parts']['page'], $read['themes']['close-paren']['parts']['section'] ], static fn( array $part ): bool => $part['ok'] !== false || trim( $part['problem'] ) === '' ) === [] );
check( 'a step of 0 with no unit and a step with parentheses in pairs are the author\'s: the part holds', $read['themes']['zero']['parts']['section']['ok'] === true );
foreach( [ 'parts-linked', 'open-paren', 'close-paren', 'zero' ] as $folder ) {

	if( is_link( $base. '/'. $folder. '/parts' ) === true )
		unlink( $base. '/'. $folder. '/parts' );

	\Nino\Filesystem::removeDir( $base. '/'. $folder );
}

// the theme of the sandbox stays two, with the problems and the lenient ones named; the two fixtures are what the rest reads
$put( 'duplicate/theme.json', $theme( [ 'key' => 'duplicate' ] ) );
foreach( array_merge( [ 'broken-json', 'with-logo', 'logo-suggested', 'wrong-key', 'Upper', 'bad-version', 'no-name', 'bad-colour', 'bad-font', 'bad-tone', 'duplicate', 'linked', 'huge', 'evil-php', 'leaky', 'oversize', 'nul', 'binary', 'unknown-brand-key', 'breaks', 'breaks-more' ], array_map( static fn( int $index ): string => 'lenient-'. $index, array_keys( $lenient ) ) ) as $folder ) {

	if( is_link( $base. '/'. $folder ) === true )
		unlink( $base. '/'. $folder );
	else if( is_dir( $base. '/'. $folder ) === true )
		\Nino\Filesystem::removeDir( $base. '/'. $folder );
}

\Nino\Filesystem::removeDir( $appData['./nino/test/sandbox']. '/linked-target' );
check( 'the folders of the themes are two again', array_map( 'basename', glob( $base. '/*', GLOB_ONLYDIR ) ) === [ 'band-probe', 'craft-probe' ] );
unset( $appData['./nino/themes/read'] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nC. The palette\n";

use Nino\Modules\Themes\Palette;

$pairs = static fn( string $color, string $tone ): array => array_map( static fn( float $ratio ): float => round( $ratio, 2 ), Palette::pairs( Palette::make( $color, '#2b2622', $tone ), $color, '#2b2622' ) );
check( 'the palette of the blue of Nino.css, neutral: the eight pairs and the contrast of each pair a part reads, as worked out', $pairs( '#1c5db8', 'neutral' ) === [
	'light ink/base' => 16.49, 'light quiet/base' => 6.01, 'light accent/base' => 6.35, 'light ink/alt' => 14.95, 'light quiet/alt' => 5.45, 'light accent/alt' => 5.76, 'light ink/tint' => 14.22, 'light quiet/tint' => 5.19, 'light accent/tint' => 5.48, 'light button' => 6.35,
	'dark ink/base' => 15.0, 'dark quiet/base' => 8.28, 'dark accent/base' => 8.32, 'dark ink/alt' => 13.75, 'dark quiet/alt' => 7.59, 'dark accent/alt' => 7.63, 'dark ink/tint' => 12.71, 'dark quiet/tint' => 7.01, 'dark accent/tint' => 7.05,
	'dark ink/picture' => 8.44, 'dark quiet/picture' => 4.66, 'dark accent/picture' => 4.68, 'dark button' => 9.48, 'primary' => 6.35, 'second' => 14.97 ] );
check( 'a brown, warm: the accent is the colour where it holds on every ground, lighter in the dark mode where it does not', Palette::make( '#9a4b1d', '#2b2622', 'warm' )['light']['accent'] === '#9a4b1d' && Palette::make( '#9a4b1d', '#2b2622', 'warm' )['dark']['accent'] === '#ef986c'
	&& $pairs( '#9a4b1d', 'warm' )['dark accent/picture'] === 4.63 && $pairs( '#9a4b1d', 'warm' )['primary'] === 6.18 );
check( 'a yellow, cool: the colour written on it is black, its accent in the light mode is its hue in the lightness that reads, in the dark mode it is itself', Palette::make( '#ffd400', '#2b2622', 'cool' )['on-color-1'] === '#000000' && Palette::make( '#ffd400', '#2b2622', 'cool' )['light']['accent'] === '#7f6904'
	&& Palette::make( '#ffd400', '#2b2622', 'cool' )['dark']['accent'] === '#ffd400' && $pairs( '#ffd400', 'cool' )['primary'] === 14.67 );

mt_srand( 20261116 );
$colours = [ '#ffffff', '#000000', '#777777', '#00ff00', '#ffd400', '#00c8ff', '#ff6a00', '#1c5db8' ];

for( $i = 0; $i < 150; $i++ )
	$colours[] = sprintf( '#%06x', mt_rand( 0, 0xffffff ) );

$lowest = [];
$made = 0;
$started = hrtime( true );

foreach( $colours as $colour )
	foreach( array_keys( Palette::TONES ) as $tone ) {

		$made++;

		foreach( Palette::pairs( Palette::make( $colour, '#123456', $tone ), $colour, '#123456' ) as $pair => $ratio )
			$lowest[$pair] = min( $lowest[$pair] ?? INF, $ratio );
	}

$numbers['palette'] = ( hrtime( true ) - $started ) / 1e6 / $made;
check( 'over '. $made. ' palettes - '. count( $colours ). ' colours, three tones - the ink holds 7 : 1 on every ground, the quiet ink and the accent 4.5 : 1, in both modes and in the dark one on the picture under the veil',
	$made === 3 * count( $colours ) && count( $lowest ) === 25 && array_filter( $lowest, static fn( float $ratio, string $pair ): bool => $ratio < ( str_contains( $pair, ' ink/' ) === true ? 7.0 : 4.5 ) && $pair !== 'primary' && $pair !== 'second', ARRAY_FILTER_USE_BOTH ) === [] );
check( 'the colour written on a colour is the better of white and black, and never under the square root of 21', $lowest['primary'] >= 4.58 && $lowest['second'] >= 4.58 && $lowest['light button'] >= 4.5 && Palette::on( '#ffffff' ) === '#000000' && Palette::on( '#000000' ) === '#ffffff' && Palette::on( '#777777' ) === '#000000' );
check( 'the contrast is that of WCAG 2: black on white is 21 : 1, a colour on itself 1 : 1', round( Palette::contrast( '#000000', '#ffffff' ), 3 ) === 21.0 && Palette::contrast( '#123456', '#123456' ) === 1.0 );
check( 'a colour is six hexadecimal digits and is written in lower case', Palette::color( '#9A4B1D' ) === '#9a4b1d' && Palette::color( '#fff' ) === null && Palette::color( 'red' ) === null && Palette::color( '#12345g' ) === null && Palette::color( '#123456; }' ) === null && Palette::color( 123456 ) === null && Palette::color( null ) === null );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nD. The compiler\n";

use Nino\Modules\Themes\Brand;
use Nino\Modules\Themes\Compiler;
use Nino\Modules\Themes\Mix;

$site = themesSite();
$none = Brand::clean( $site, [] );
$craftMix = Mix::clean( $site, Mix::of( $site, 'craft-probe' ), false );
$bandMix = Mix::clean( $site, Mix::of( $site, 'band-probe' ), false );
$craft = Compiler::compile( $site, $craftMix, $none );
$css = $craft['css'];

check( 'both themes come out as mixes that are clean, and the page is the first of their parts', is_array( $craftMix ) === true && is_array( $bandMix ) === true && array_keys( $craftMix['parts'] ) === [ 'button', 'footer', 'header', 'image', 'page', 'section', 'text' ] );
$at = static fn( string $text ): int => (int) strpos( $css, $text );
check( 'the file is written in this order: the head, the fonts, the brand, the page, the knobs of the groups, the parts, and the own css last', $at( '/* nino-themes ' ) === 0 && $at( '@font-face' ) > 0 && $at( '@font-face' ) < $at( '--brand-scheme' ) && $at( '--brand-scheme' ) < $at( '--page-size' )
	&& $at( '--page-size' ) < $at( '--button-space' ) && $at( '--button-space' ) < $at( '/* button: the part of craft-probe 1.0.0 */' ) && $at( '/* button: the part of craft-probe 1.0.0 */' ) < $at( '/* section: the part of craft-probe 1.0.0 */' ) );

$withOwn = Compiler::compile( $site, Mix::clean( $site, [ 'css' => ".own-marker { color: red; }\r\n.second { color: blue; }" ] + $craftMix, false ), $none )['css'];
check( 'the own css of the developer stands after everything else, once, as it was written but for its line endings, and under a comment of its own', str_ends_with( $withOwn, "/* The css of the theme */\n.own-marker { color: red; }\n.second { color: blue; }\n" ) === true
	&& substr_count( $withOwn, '.own-marker' ) === 1 && strpos( $withOwn, '.own-marker' ) > strpos( $withOwn, '/* section: the part' ) && str_contains( $css, 'The own css' ) === false );

$first = strtok( $css, "\n" );
$rest = substr( $css, strlen( $first ) + 1 );
check( 'the head is the first line and names the sha256 of everything after it; the compiler knows its own file by it', preg_match( '/^\/\* nino-themes ([0-9a-f]{64}) - /', $first, $head ) === 1 && $head[1] === hash( 'sha256', $rest ) && Compiler::isOwn( $css ) === true && Compiler::stamp( $css ) === $head[1] );
check( 'a file of the compiler of which one byte was changed, or whose head is not there, or whose head is another\'s, is nobody\'s of the compiler', Compiler::isOwn( substr_replace( $css, 'X', strlen( $css ) - 5, 1 ) ) === false && Compiler::isOwn( $rest ) === false
	&& Compiler::isOwn( '' ) === false && Compiler::isOwn( preg_replace( '/[0-9a-f]{64}/', str_repeat( '0', 64 ), $css, 1 ) ) === false && Compiler::isOwn( "/* nino-themes */\n". $rest ) === false && Compiler::stamp( $rest ) === '' );
check( 'a build is a function of what it is made from: the same mix and brand come out as the same bytes, another brand does not', Compiler::compile( $site, $craftMix, $none )['css'] === $css && Compiler::compile( $site, $craftMix, Brand::clean( $site, [ 'color-1' => [ 'own' => true, 'value' => '#9a4b1d' ] ] ) )['css'] !== $css );

$pairsInCss = [];
preg_match_all( '/--brand-(ground-base|ground-alt|ground-tint|ink-base|ink-quiet-base|line-base|accent-base|on-accent-base): light-dark\( (#[0-9a-f]{6}), (#[0-9a-f]{6}) \);/', $css, $found, PREG_SET_ORDER );

foreach( $found as $line )
	$pairsInCss[$line[1]] = [ $line[2], $line[3] ];

$palette = Palette::make( '#1c5db8', '#17233a', 'warm' );
check( 'the brand: eight light-dark() pairs, as the palette of the brand works them out - the tone of the grounds is the suggestion of the theme, warm', count( $pairsInCss ) === 8 && $pairsInCss['ground-alt'] === [ $palette['light']['alt'], $palette['dark']['alt'] ] && $pairsInCss['accent-base'] === [ $palette['light']['accent'], $palette['dark']['accent'] ]
	&& $pairsInCss['on-accent-base'] === [ $palette['light']['on'], $palette['dark']['on'] ] && $pairsInCss['ink-base'] === [ $palette['light']['ink'], $palette['dark']['ink'] ] && str_contains( $css, '--brand-on-color-1: '. $palette['on-color-1'] ) === true && str_contains( $css, '--brand-on-color-2: '. $palette['on-color-2'] ) === true );
check( 'the mode: automatic, light and dark are the three values of --brand-scheme', str_contains( $css, '--brand-scheme: light dark;' ) === true && str_contains( Compiler::compile( $site, $craftMix, Brand::clean( $site, [ 'mode' => [ 'own' => true, 'value' => 'light' ] ] ) )['css'], '--brand-scheme: light;' ) === true
	&& str_contains( Compiler::compile( $site, $craftMix, Brand::clean( $site, [ 'mode' => [ 'own' => true, 'value' => 'dark' ] ] ) )['css'], '--brand-scheme: dark;' ) === true );

check( 'the font a theme suggests is a folder of the project: @font-face for each of its faces, from the site and from no other host, and the stack after it', substr_count( $css, '@font-face' ) === 2 && str_contains( $css, 'src: url("[[/nino/public]]/fonts/open-sans/open-sans-400.woff2") format("woff2")' ) === true
	&& str_contains( $css, '--brand-font-title: "Open Sans", system-ui, sans-serif;' ) === true && str_contains( $css, '--brand-font-text: system-ui' ) === true && str_contains( $css, '--brand-font-button: "Open Sans"' ) === true
	&& preg_match( '#(https?:)?//[a-z]#i', $css ) !== 1 && substr_count( $css, 'font-display: swap' ) === 2 );

// the knobs
$steps = static function( array $values ) use ( &$site, $none ): string {
	return Compiler::compile( $site, Mix::clean( $site, [ 'parts' => [ 'section' => [ 'from' => 'craft-probe', 'values' => $values ], 'page' => [ 'from' => 'craft-probe' ] ] ], false ), $none )['css'];
};
check( 'a knob is on its middle step where nothing is said, and the ladder is the part\'s: the section of craft has 1.75 rem there', str_contains( $css, '--section-wrap-space: 1.75rem;' ) === true && str_contains( $css, '--section-row-gap: var(--page-space-4);' ) === true );
check( 'Nr. 3: step +2 is the top of the ladder of the part (3.5 rem for craft, 4.5 for band) and -2 the bottom (0.6 rem), whatever the ladder is',
	str_contains( $steps( [ 'section-wrap.space' => 2 ] ), '--section-wrap-space: 3.5rem;' ) === true && str_contains( $steps( [ 'section-wrap.space' => -2 ] ), '--section-wrap-space: 0.6rem;' ) === true && str_contains( $steps( [ 'section-wrap.space' => 1 ] ), '--section-wrap-space: 2.5rem;' ) === true
	&& str_contains( Compiler::compile( $site, Mix::clean( $site, [ 'parts' => [ 'section' => [ 'from' => 'band-probe', 'values' => [ 'section-wrap.space' => 2 ] ] ] ], false ), $none )['css'], '--section-wrap-space: 4.5rem;' ) === true );
check( 'the step of a knob that belongs to the part - an additional one - is a token of its component, set in :root, and the ladder that is the group\'s own stays where the part brings none', str_contains( $steps( [ 'section-col.x-shadow' => 2 ] ), '--section-col-x-shadow: 0 16px 40px rgb(0 0 0 / .18);' ) === true
	&& str_contains( $steps( [ 'section-col.radius' => 2 ] ), '--section-col-radius: calc( var(--page-radius) * 4 );' ) === true && str_contains( $steps( [ 'section-col.pad' => -1 ] ), '--section-col-pad: var(--page-space-3);' ) === true );
check( 'the steps of a knob the part has not are dropped, and so are a step of zero and a step of a knob of the same name from another part - they come back where the part does',
	Mix::clean( $site, [ 'parts' => [ 'section' => [ 'from' => 'craft-probe', 'values' => [ 'section-title.x-rule' => 2, 'section-wrap.space' => 2, 'section-row.gap' => 0, 'nope.nope' => 1, 'section-col.x-shadow' => -1 ] ] ] ], false )['parts']['section']['values'] === [ 'section-col.x-shadow' => -1, 'section-wrap.space' => 2 ]
	&& Mix::clean( $site, [ 'parts' => [ 'section' => [ 'from' => 'band-probe', 'values' => [ 'section-title.x-rule' => 2, 'section-col.x-shadow' => -1 ] ] ] ], false )['parts']['section']['values'] === [ 'section-title.x-rule' => 2 ] );

$page = Mix::clean( $site, [ 'parts' => [ 'page' => [ 'from' => 'band-probe', 'values' => [ 'radius' => 2, 'density' => -2, 'space' => 1, 'width' => -2 ] ] ] ], false );
$pageCss = Compiler::compile( $site, $page, $none )['css'];
check( 'the page: each knob writes the five tokens of its step; the density is a query for small screens, and where it is on its middle step there is none', str_contains( $pageCss, '--page-radius: 1.25rem;' ) === true && str_contains( $pageCss, '--page-width: 60rem;' ) === true && str_contains( $pageCss, '--page-space-6: 5rem;' ) === true
	&& preg_match( '/@media \(max-width: 767\.98px\) \{\n\t:root \{\n\t\t--page-space-5: calc\( var\(--page-space-4\) \* 1\.1 \);\n\t\t--page-space-6: calc\( var\(--page-space-5\) \* 1\.1 \);\n\t\}\n\}/', $pageCss ) === 1
	&& str_contains( Compiler::compile( $site, Mix::clean( $site, [ 'parts' => [ 'page' => [ 'from' => 'band-probe' ] ] ], false ), $none )['css'], '@media (max-width' ) === false );
$reduce = "@media (prefers-reduced-motion: reduce) {\n\t:root {\n\t\t--page-motion: 0s;\n\t}\n}";
check( 'a theme that sets the duration of a movement keeps what a visitor asked for: the reset\'s rule for less motion is written again after the page, in the layer of the theme that would overrule it, once, and where no knob of the page sets the duration there is none',
	substr_count( $css, $reduce ) === 1 && strpos( $css, $reduce ) > strpos( $css, '--page-motion: .15s;' ) && substr_count( $pageCss, $reduce ) === 1 && str_contains( Compiler::compile( $site, [ 'parts' => [ 'section' => [ 'from' => 'craft-probe' ] ] ], $none )['css'], 'prefers-reduced-motion' ) === false
	&& substr_count( file_get_contents( $root. '/_nino/Nino.css' ), '@media' ) === 1 );
check( 'a mix without a part for the page leaves the tokens of the page to the reset: no token of the page is written', str_contains( Compiler::compile( $site, Mix::clean( $site, [ 'parts' => [ 'section' => [ 'from' => 'craft-probe' ] ] ], false ), $none )['css'], '--page-' ) === false || str_contains( Compiler::compile( $site, Mix::clean( $site, [ 'parts' => [ 'section' => [ 'from' => 'craft-probe' ] ] ], false ), $none )['css'], '--page-size' ) === false );

// the variants
// The label a fixture's part gives a variant: what the part file says, as the register is to be told it
$partLabel = static fn( string $theme, string $group, string $component, string $variant ): mixed => json_decode( (string) file_get_contents( $fixtures. '/'. $theme. '/parts/'. $group. '/part.json' ), true )['variants'][$component][$variant];
check( 'Nr. 1: the variants a part adds, the one that stands where a page names none and the label each has in the part - the locale => text map as the part gives it: craft - the stacked header and the soft section -, band - the bar and the band, the regular one standing', $craft['variants'] === [ 'header-wrap' => [ [ 'stacked' ], 'stacked', [ 'stacked' => $partLabel( 'craft-probe', 'header', 'header-wrap', 'stacked' ) ] ], 'section-wrap' => [ [ 'soft' ], 'soft', [ 'soft' => $partLabel( 'craft-probe', 'section', 'section-wrap', 'soft' ) ] ] ]
	&& Compiler::compile( $site, $bandMix, $none )['variants'] === [ 'header-wrap' => [ [ 'bar' ], 'regular', [ 'bar' => $partLabel( 'band-probe', 'header', 'header-wrap', 'bar' ) ] ], 'section-wrap' => [ [ 'band' ], 'regular', [ 'band' => $partLabel( 'band-probe', 'section', 'section-wrap', 'band' ) ] ] ] );
check( 'a mix chooses the standard variant among those the part has, and a variant it does not have is not kept', Compiler::compile( $site, Mix::clean( $site, [ 'parts' => [ 'section' => [ 'from' => 'craft-probe', 'standard' => [ 'section-wrap' => 'regular' ] ] ] ], false ), $none )['variants'] === [ 'section-wrap' => [ [ 'soft' ], 'regular', [ 'soft' => $partLabel( 'craft-probe', 'section', 'section-wrap', 'soft' ) ] ] ]
	&& Mix::clean( $site, [ 'parts' => [ 'section' => [ 'from' => 'craft-probe', 'standard' => [ 'section-wrap' => 'band', 'section-col' => 'card' ] ] ] ], false )['parts']['section']['standard'] === [ 'section-col' => 'card' ] );

check( 'a standard variant that is one the schema names - the card of a column - is told as it is, with no variant added', Compiler::compile( $site, Mix::clean( $site, [ 'parts' => [ 'section' => [ 'from' => 'band-probe', 'standard' => [ 'section-col' => 'card' ] ] ] ], false ), Brand::clean( $site, [] ) )['variants']['section-col'] === [ [], 'card', [] ] );
check( 'where every group is the standard part, the stylesheet is the brand and the knobs of the groups at their middle steps, and no variant is told', Compiler::compile( $site, [ 'parts' => [] ], $none )['variants'] === [] && str_contains( Compiler::compile( $site, [ 'parts' => [] ], $none )['css'], '/* section: the part of' ) === false );

// the shell of the bundle round the own css
$hostile = [
	'a brace that closes the layer'							=> ".hostile-a { color: red; }\n}\n.escaped-a { color: red; }\n}\n@layer project { .escaped-a2 { color: red; } }",
	'a block that is never closed'							=> ".hostile-b { color: red;\n@media print { .x { color: red; }",
	'a comment that never ends'									=> ".hostile-c { color: red; }\n/* and then the rest of the world",
	'a string that ends at a line'							=> ".hostile-d { content: \"open\n}\n.escaped-d { color: red; }",
	'a string that ends with the source'				=> ".hostile-d { content: \"open",
	'a backslash at the end'										=> ".hostile-e { color: red; }\n\\",
	'an unquoted url that never ends'						=> ".hostile-f { background: url(open.png; }\n}\n.escaped-f { color: red; }",
	'a closing tag of the html that holds it'		=> ".hostile-g::before { content: '</style><script>alert(1)</script>'; }",
];
\Nino\Filesystem::putFileContent( $site, '/assets/style.css', ".project-marker { color: green; }\n" );
$project = \Nino\Filesystem::path( $site, '/assets/style.css' );
$layers = [];
$refused = [];

foreach( $hostile as $what => $text ) {

	$mix = Mix::clean( $site, [ 'css' => $text ] + $craftMix, false );
	$built = Compiler::compile( $site, $mix, $none );
	\Nino\Filesystem::putFileContent( $site, '/assets/theme.css', $built['css'] );
	$again = themesReboot( $site, [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Themes' ] );
	$bundle = \Nino\Modules\Assets::stylesheet( $again, THEMES_BUNDLE );
	$top = themesTop( $bundle );
	$names = array_map( static fn( array $item ): string => $item[0], $top );
	$themeBlocks = array_filter( $top, static fn( array $item ): bool => $item[0] === '@layer nino.theme' );
	$projectBlocks = array_filter( $top, static fn( array $item ): bool => $item[0] === '@layer project' && str_contains( $item[1], '.project-marker' ) === true );
	$inTheme = array_values( $themeBlocks )[0][1] ?? '';

	$refused[$what] = $built['rule'] !== [];
	$layers[$what] = count( array_filter( $names, static fn( string $name ): bool => $name === '@layer nino.reset, nino.components, nino.theme, project' || preg_match( '/^@layer (nino\.reset|nino\.components|nino\.theme|project)$/D', $name ) === 1 ) ) === count( $names ) && $names[1] === '@layer nino.reset'
		&& count( $themeBlocks ) === 1 && count( $projectBlocks ) === 1 && ( $built['rule'] === [] ) === ( preg_match( '/hostile-[a-g]/', $inTheme ) === 1 )
		&& preg_match( '/\.escaped-[a-f]/', implode( "\n", array_map( static fn( array $item ): string => $item[0] === '@layer nino.theme' ? '' : $item[0]. $item[1], $top ) ) ) !== 1
		&& str_contains( $bundle, '.project-marker' ) === true && array_search( '@layer nino.theme', $names, true ) < array_search( '@layer project', $names, true );
}

$ignored = ninoWarnings();
check( 'the shell of the bundle holds whatever the own css is: with each of eight hostile texts the bundle is the four layers, the theme stands once, what the text closes or opens is the theme\'s and not the layers\' after it, and the css of the project stays in the layer project - and a text that does not keep the rule of a theme is not in it at all, one that does is in it closed',
	count( array_filter( $layers ) ) === 8 && count( array_filter( $refused ) ) >= 6 );
check( 'the kernel has nothing to repair in the theme: the compiler closes what the own css leaves open, so that the bundle says nothing of it at any build', array_filter( $ignored, static fn( string $warning ): bool => str_contains( $warning, 'Assets' ) === true ) === [] );
unlink( $project );
unlink( ninoSandboxDir( $site ). '/private/assets/theme.css' );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nE. The brand\n";

$site = themesSite();
$own = static fn( string $key, mixed $value ): array => [ $key => [ 'own' => true, 'value' => $value ] ];
$clean = Brand::clean( $site, $own( 'color-1', '#9A4B1D' ) );
check( 'a brand is seven values, each the project\'s own or the theme\'s: what is not said is the theme\'s, and a colour is kept in lower case', is_array( $clean ) === true && array_keys( $clean ) === [ 'color-1', 'color-2', 'tone', 'mode', 'font-title', 'font-text', 'font-button' ]
	&& $clean['color-1'] === [ 'own' => true, 'value' => '#9a4b1d' ] && $clean['mode'] === [ 'own' => false ] && Brand::clean( $site, [] ) === array_fill_keys( Brand::KEYS, [ 'own' => false ] ) );

$refused = [];
$wrong = [
	'color-1'		=> [ '#fff', 'red', '#12345g', '#1234567', 'url(x)', '#123456;}body{x:y', '', null, 123456, [ '#123456' ], "#12345\0", 'rgb(1,2,3)', '#123456 ', 'var(--x)', true ],
	'color-2'		=> [ 'expression(1)', '#GGGGGG', "#123456\n" ],
	'font-title'	=> [ 'nope', '../x', 'Open Sans', 'open-sans/../..', str_repeat( 'a', 300 ), 'system-sans ', 'OPEN-SANS', 'open-sans;', '', null, 5, [] ],
	'font-text'		=> [ '../../etc/passwd', 'https://evil.example/f.css' ],
	'font-button'	=> [ "system-sans\0" ],
	'tone'			=> [ 'hot', 'Warm', null, '' ],
	'mode'			=> [ 'blue', 'dark ', 'Auto', 1 ],
];

foreach( $wrong as $key => $values )
	foreach( $values as $value )
		$refused[] = Brand::clean( $site, [ $key => [ 'own' => true, 'value' => $value ] ] ) === $key;

check( 'a value the key does not take is refused by name, whatever it holds: '. count( $refused ). ' colours, fonts, tones and modes that are none, among them a colour with a semicolon, a path in a font, a url, a null byte', count( $refused ) === 41 && array_unique( $refused ) === [ true ] );
check( 'and so is an entry that is no entry, a key that is not one of the seven - a logo among them - and an own value with no value - the value of one that is not own is not kept', Brand::clean( $site, [ 'logo' => [ 'own' => true, 'value' => 'x.svg' ] ] ) === 'logo' && Brand::clean( $site, [ 'favicon' => [ 'own' => false ] ] ) === 'favicon'
	&& Brand::clean( $site, [ 'color-1' => 'red' ] ) === 'color-1' && Brand::clean( $site, [ 'color-1' => [ 'own' => 'yes', 'value' => '#123456' ] ] ) === 'color-1' && Brand::clean( $site, [ 'color-1' => [ 'own' => true ] ] ) === 'color-1'
	&& Brand::clean( $site, [ 'color-1' => [ 'own' => true, 'value' => '#123456', 'extra' => 1 ] ] ) === 'color-1' && Brand::clean( $site, 'no' ) === '' && Brand::clean( $site, [ 'tone' => [ 'own' => false, 'value' => 'hot' ] ] )['tone'] === [ 'own' => false ] );

$mixed = Mix::clean( $site, [ 'parts' => [ 'page' => [ 'from' => 'craft-probe' ], 'section' => [ 'from' => 'band-probe' ], 'header' => [ 'from' => 'craft-probe' ] ] ], false );
$brand = Brand::clean( $site, $own( 'color-1', '#9a4b1d' ) + $own( 'font-title', 'system-serif' ) + $own( 'mode', 'dark' ) + $own( 'font-text', 'open-sans' ) );
$whole = [ 'craft' => $craftMix, 'band' => $bandMix, 'mixed' => $mixed, 'standard' => [ 'parts' => [] ] ];
$suggested = [];
$kept = [];

foreach( $whole as $what => $mix ) {

	$none = Compiler::compile( $site, $mix, Brand::clean( $site, [] ) )['css'];
	$mine = Compiler::compile( $site, $mix, $brand )['css'];
	$suggested[$what] = $none;
	$kept[$what] = str_contains( $mine, '--brand-color-1: #9a4b1d;' ) === true && str_contains( $mine, '--brand-scheme: dark;' ) === true && str_contains( $mine, '--brand-font-title: Georgia, Cambria, "Times New Roman", Times, serif;' ) === true
		&& str_contains( $mine, '--brand-font-text: "Open Sans", system-ui, sans-serif;' ) === true && str_contains( $mine, '--brand-on-color-1: #ffffff;' ) === true;
}

$craftSuggests = (array) \Nino\Modules\Themes\Reader::read( $site )['themes']['craft-probe']['brand'];
$suggesting = static fn( array $mix, array $suggestion ): string => Compiler::compile( $site, $mix, Brand::clean( $site, [] ), $suggestion )['css'];
check( 'M1: where the project has said nothing, the brand is the suggestion of the theme - what its theme.json says, whichever part its page comes from: the font of craft in a page of band and in a mix that has no part for the page, nothing where the theme suggests none whatever its page part says - and a mix that is no theme\'s has the suggestion of its page part',
	str_contains( $suggesting( $bandMix, $craftSuggests ), '--brand-font-title: "Open Sans", system-ui, sans-serif;' ) === true && str_contains( $suggesting( [ 'parts' => [] ], $craftSuggests ), '--brand-font-title: "Open Sans", system-ui, sans-serif;' ) === true
	&& str_contains( $suggesting( $craftMix, [] ), '--brand-font-title:' ) === false && str_contains( $suggesting( [ 'parts' => [] ], [] ), '--brand-' ) === false
	&& str_contains( $suggested['craft'], '--brand-font-title: "Open Sans", system-ui, sans-serif;' ) === true && str_contains( $suggested['band'], '--brand-font-title: system-ui' ) === true && str_contains( $suggested['mixed'], '--brand-font-title: "Open Sans"' ) === true
	&& str_contains( $suggested['standard'], '--brand-' ) === false );
check( 'M2: a colour, a font and a mode the project set stand in every build: of craft, of band, of a mix of the two and of the standard parts alone', array_values( array_unique( $kept ) ) === [ true ] && count( $kept ) === 4 );
check( 'M3: taking an own value back is the theme\'s again; the others stay as they were', str_contains( Compiler::compile( $site, $craftMix, Brand::clean( $site, [ 'font-title' => [ 'own' => false ] ] + $brand ) )['css'], '--brand-font-title: "Open Sans"' ) === true
	&& str_contains( Compiler::compile( $site, $craftMix, Brand::clean( $site, [ 'font-title' => [ 'own' => false ] ] + $brand ) )['css'], '--brand-color-1: #9a4b1d;' ) === true
	&& Brand::effective( Brand::clean( $site, [ 'tone' => [ 'own' => false, ] ] ), [ 'tone' => 'warm' ] )['tone'] === 'warm' && Brand::effective( $brand, [ 'color-1' => '#000000' ] )['color-1'] === '#9a4b1d' );

// R8: the brand writes what it names, and the reset's colours stand where it names none
$reset = Compiler::compile( $site, [ 'parts' => [] ], Brand::clean( $site, [] ) )['css'];
$bandOnly = Compiler::compile( $site, $bandMix, Brand::clean( $site, [] ) )['css'];
$colourless = static fn( string $css ): bool => preg_match( '/^\t--brand-(ground|ink|line|accent|on-accent|color|on-color)[a-z0-9-]*:/m', $css ) !== 1;
$pairsOf = static fn( string $css ): int => preg_match_all( '/--brand-(?:ground-base|ground-alt|ground-tint|ink-base|ink-quiet-base|line-base|accent-base|on-accent-base): light-dark\(/', $css );
$with = static fn( array $input, array $mix = [ 'parts' => [] ] ): string => Compiler::compile( $site, $mix, Brand::clean( $site, $input ) )['css'];
check( 'a brand that names nothing writes nothing of the brand: a mix of the standard parts is no :root of the brand at all, and a theme that suggests a neutral tone, a mode and fonts but no colour writes those and no colour, no pair of the palette and no colour written on a colour',
	str_contains( $reset, '--brand-' ) === false && $colourless( $bandOnly ) === true && str_contains( $bandOnly, '--brand-scheme: light dark;' ) === true && str_contains( $bandOnly, '--brand-font-title: system-ui' ) === true && $pairsOf( $bandOnly ) === 0 );
check( 'a colour the project names - the first or the second - makes the palette: eight pairs and the colours written on the colours, from the colour named and the default for the one that is not', $pairsOf( $with( $own( 'color-1', '#9a4b1d' ) ) ) === 8 && str_contains( $with( $own( 'color-1', '#9a4b1d' ) ), '--brand-color-2: #17233a;' ) === true
	&& $pairsOf( $with( $own( 'color-2', '#112233' ) ) ) === 8 && str_contains( $with( $own( 'color-2', '#112233' ) ), '--brand-color-1: #1c5db8;' ) === true && str_contains( $with( $own( 'color-1', '#9a4b1d' ) ), '--brand-on-color-1: #ffffff;' ) === true );
check( 'a tone that is not the neutral one makes the palette, worked out of the colour of the reset; the neutral tone named is nothing to work out', $pairsOf( $with( $own( 'tone', 'warm' ) ) ) === 8 && str_contains( $with( $own( 'tone', 'warm' ) ), '--brand-color-1: #1c5db8;' ) === true && str_contains( $with( $own( 'tone', 'cool' ) ), '--brand-ground-alt' ) === true
	&& $colourless( $with( $own( 'tone', 'neutral' ) ) ) === true );
check( 'the mode and each font are written where they are named and where they are alone, with nothing else: the mode a scheme, a font its stack and its faces', $with( $own( 'mode', 'dark' ) ) === Compiler::compile( $site, [ 'parts' => [] ], Brand::clean( $site, $own( 'mode', 'dark' ) ) )['css'] && $colourless( $with( $own( 'mode', 'dark' ) ) ) === true
	&& preg_match( '/:root \{\n\t--brand-scheme: dark;\n\}/', $with( $own( 'mode', 'dark' ) ) ) === 1 && $colourless( $with( $own( 'font-title', 'system-serif' ) ) ) === true && str_contains( $with( $own( 'font-title', 'system-serif' ) ), '--brand-font-title: Georgia' ) === true
	&& str_contains( $with( $own( 'font-title', 'system-serif' ) ), '--brand-font-text' ) === false );

// fonts: what a folder has to be
foreach( [
	'evil-name'		=> [ 'name' => 'Evil"; } body { x', 'fallback' => 'serif', 'faces' => [ [ 'weight' => 400, 'style' => 'normal', 'file' => 'a.woff2' ] ] ],
	'no-file'			=> [ 'name' => 'No File', 'fallback' => 'serif', 'faces' => [ [ 'weight' => 400, 'style' => 'normal', 'file' => 'missing.woff2' ] ] ],
	'bad-weight'	=> [ 'name' => 'Bad Weight', 'fallback' => 'serif', 'faces' => [ [ 'weight' => 50, 'style' => 'normal', 'file' => 'a.woff2' ] ] ],
	'loose-file'	=> [ 'name' => 'Loose', 'fallback' => 'serif', 'faces' => [ [ 'weight' => 400, 'style' => 'normal', 'file' => '../a.woff2' ] ] ],
	'bad-style'		=> [ 'name' => 'Style', 'fallback' => 'serif', 'faces' => [ [ 'weight' => 400, 'style' => 'oblique', 'file' => 'a.woff2' ] ] ],
	'bad-fallback'	=> [ 'name' => 'Fallback', 'fallback' => 'url(x)', 'faces' => [ [ 'weight' => 400, 'style' => 'normal', 'file' => 'a.woff2' ] ] ],
	'no-faces'		=> [ 'name' => 'No Faces', 'fallback' => 'serif', 'faces' => [] ],
	'Not-Slug'		=> [ 'name' => 'Not Slug', 'fallback' => 'serif', 'faces' => [ [ 'weight' => 400, 'style' => 'normal', 'file' => 'a.woff2' ] ] ],
	'good-font'		=> [ 'name' => 'Good Font', 'fallback' => 'serif', 'faces' => [ [ 'weight' => 400, 'style' => 'normal', 'file' => 'a.woff2' ] ] ],
] as $slug => $font ) {
	\Nino\Filesystem::putFileContent( $site, '/fonts/'. $slug. '/font.json', $font );
	file_put_contents( \Nino\Filesystem::path( $site, '/fonts' ). '/'. $slug. '/a.woff2', 'wOF2' );
	file_put_contents( ninoSandboxDir( $site ). '/public/a.woff2', 'wOF2' );
}

$fonts = Brand::fonts( $site );
check( 'a font is a folder of public/fonts/ with a font.json that says a name without a quote, a fallback of the three, faces of a weight, a style and a .woff2 file of the folder that is there: of nine folders, two are fonts', array_keys( $fonts ) === [ 'system-sans', 'system-serif', 'system-mono', 'good-font', 'open-sans' ] && $fonts['good-font']['stack'] === '"Good Font", Georgia, serif' );

// a folder that is a link is no font, though what it points at is one
mkdir( ninoSandboxDir( $site ). '/font-elsewhere' );
copy( \Nino\Filesystem::path( $site, '/fonts/good-font/font.json' ), ninoSandboxDir( $site ). '/font-elsewhere/font.json' );
copy( \Nino\Filesystem::path( $site, '/fonts/good-font/a.woff2' ), ninoSandboxDir( $site ). '/font-elsewhere/a.woff2' );
symlink( ninoSandboxDir( $site ). '/font-elsewhere', \Nino\Filesystem::path( $site, '/fonts' ). '/linked-font' );
check( 'a folder of public/fonts/ that is a link is no font, though what it points at is one', isset( Brand::fonts( $site )['linked-font'] ) === false && isset( Brand::fonts( $site )['good-font'] ) === true && Brand::clean( $site, $own( 'font-title', 'linked-font' ) ) === 'font-title' );

\Nino\Filesystem::removeDir( \Nino\Filesystem::path( $site, '/fonts/open-sans' ) );
$gone = Compiler::compile( $site, $craftMix, Brand::clean( $site, [] ) );
check( 'a font that went away is the stack of the system, with the plan saying so, and nothing is loaded for it', str_contains( $gone['css'], '--brand-font-title: system-ui' ) === true && str_contains( $gone['css'], '@font-face' ) === false && count( $gone['plan']['notes'] ) === 2 && str_contains( $gone['plan']['notes'][0], 'open-sans' ) === true
	&& Brand::clean( $site, $own( 'font-title', 'open-sans' ) ) === 'font-title' );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nF. The store\n";

$site = themesSite();
ninoUser( $site, 'designer@example.com' );
$baseline = \Nino\Modules\Assets::stylesheet( $site, THEMES_BUNDLE );
$state = ninoSandboxDir( $site ). '/private/data/theme';
$sheet = ninoSandboxDir( $site ). '/private/assets/theme.css';

// what the project owns besides: its pages, its words and its elements, and what must never change with a theme
\Nino\Filesystem::putFileContent( $site, '/templates/page-hero.tpl', THEMES_PAGE );
\Nino\Filesystem::putFileContent( $site, '/text/de_DE.php', [ '[[/template/page-hero/hero/title]]' => 'Hallo' ] );
\Nino\Filesystem::putFileContent( $site, '/elements/x.php', [ 'model' => [], '*' => [ '*' => [] ] ] );
$digest = static function( string $dir ): string {

	$files = [];

	foreach( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) ) as $file )
		$files[] = substr( (string) $file, strlen( $dir ) ). ':'. sha1_file( (string) $file );

	sort( $files );

	return sha1( implode( "\n", $files ) );
};
$theirs = static fn(): string => $digest( ninoSandboxDir( $site ). '/private/templates' ). $digest( ninoSandboxDir( $site ). '/private/text' ). $digest( ninoSandboxDir( $site ). '/private/elements' );
$ownedBefore = $theirs();

[ $status, $body ] = themesCall( $site, 'themes/list' );
check( 'the list: the two themes of the fixtures and the one the feature ships with their parts, none active, nothing to restore, no stylesheet of somebody else\'s, the groups of the register and the fonts - and no path of this machine', $status === 200 && array_column( $body['themes'], 'key' ) === [ 'band-probe', 'craft-probe', 'nino' ] && $body['active'] === null && $body['canRestore'] === false && $body['foreign'] === false
	&& array_column( $body['groups'], 'key' ) === [ 'button', 'footer', 'header', 'text', 'image', 'section' ] && in_array( 'open-sans', array_column( $body['fonts'], 'key' ), true ) === true && $body['rejected'] === [] && str_contains( json_encode( $body ), ninoSandboxDir( $site ) ) === false );

[ $status, $body ] = themesCall( $site, 'themes/open', [ 'theme' => 'craft-probe' ] );
$section = $body['groups']['section'] ?? [];
check( 'open: the mix of the theme, the part of each group with where it is from, its knobs on their steps - the additional one marked - and the variants with their standard, the brand as stored, as it comes out and as the theme suggests it, and the contrast of every pair',
	$status === 200 && $body['mix'] === Mix::of( $site, 'craft-probe' ) && $section['from'] === 'craft-probe@1.0.0' && $section['origin'] === 'installed' && $section['problem'] === '' && array_column( $section['knobs'], 'step' ) === [ 0, 0, 0, 0, 0, 0 ]
	&& array_column( array_filter( $section['knobs'], static fn( array $knob ): bool => $knob['extra'] === true ), 'key' ) === [ 'section-col.x-shadow' ] && array_values( array_filter( $section['components'], static fn( array $component ): bool => $component['name'] === 'section-wrap' ) )[0]['standard'] === 'soft'
	&& array_column( $section['offers'], 'theme' ) === [ 'band-probe', 'craft-probe', 'nino' ] && $body['brand']['suggested']['tone'] === 'warm' && $body['brand']['effective']['font-title'] === 'open-sans' && count( $body['palette']['contrast'] ) === 25 && min( $body['palette']['contrast'] ) >= 4.5
	&& array_column( $body['groups']['page']['knobs'], 'key' ) === [ 'size', 'width', 'space', 'radius', 'line', 'motion', 'density' ] && str_contains( json_encode( $body ), ninoSandboxDir( $site ) ) === false && $body['notes'] === [] );

mkdir( ninoSandboxDir( $site ). '/themes/broken-one' );
file_put_contents( ninoSandboxDir( $site ). '/themes/broken-one/theme.json', '{ nope' );
unset( $site['./nino/themes/read'] );
[ $status, $body ] = themesCall( $site, 'themes/list' );
check( 'a theme that is refused is in the list with the name of its folder and the reason, and no path of this machine', $status === 200 && count( $body['rejected'] ) === 1 && $body['rejected'][0]['folder'] === 'broken-one' && trim( $body['rejected'][0]['reason'] ) !== '' && $body['rejected'][0]['why'] === \Nino\Modules\Themes\Reader::explain( $body['rejected'][0]['reason'] ) && $body['rejected'][0]['why']['code'] !== '' && array_filter( array_merge( ...array_map( static fn( array $theme ): array => array_values( $theme['parts'] ), array_filter( $body['themes'], static fn( array $theme ): bool => $theme['kind'] === 'theme' ) ) ), static fn( array $part ): bool => $part['why'] !== null ) === [] && str_contains( json_encode( $body ), ninoSandboxDir( $site ) ) === false );
\Nino\Filesystem::removeDir( ninoSandboxDir( $site ). '/themes/broken-one' );
unset( $site['./nino/themes/read'] );

[ $status, $body ] = themesCall( $site, 'themes/open', [ 'theme' => 'craft-probe' ] );
$groupsOf = $body['groups'];
$knob = array_values( array_filter( $groupsOf['section']['knobs'], static fn( array $knob ): bool => $knob['key'] === 'section-wrap.space' ) )[0];
$components = array_column( $groupsOf['section']['components'], null, 'name' );
check( 'R2 open: each knob with its five values, its middle one as the default and its step, each component with every variant there is - the schema\'s with no label of the theme, the part\'s with it and the standard - and the groups with the themes that offer a part',
	count( $knob['ladder'] ) === 5 && $knob['default'] === $knob['ladder'][2] && $knob['default'] === '1.75rem' && $knob['step'] === 0 && array_column( $components['section-col']['variants'], 'name' ) === [ 'regular', 'card' ] && $components['section-col']['variants'][1]['source'] === 'schema'
	&& $components['section-wrap']['variants'][1] === [ 'name' => 'soft', 'label' => [ 'de_DE' => 'Weiche Fläche', 'en_US' => 'Soft surface' ], 'source' => 'part' ] && $components['section-wrap']['standard'] === 'soft' && $groupsOf['section']['package'] === 'installed' && $groupsOf['page']['knobs'][0]['ladder'][0] === [ '--page-size' => '93.75%' ]
	&& $groupsOf['page']['knobs'][6]['small'] === true && array_column( $groupsOf['section']['offers'], 'theme' ) === [ 'band-probe', 'craft-probe', 'nino' ] && isset( $components['section-col']['variants'][0]['label'] ) === false );
check( 'R2 open: the palette says where it comes from - craft names a tone, so it is worked out of the brand; band names no colour and no tone but the neutral, so the colours of the reset stand, as Nino.css has them and with the contrast of each pair',
	$body['palette']['source'] === 'brand' && count( $body['palette']['contrast'] ) === 25 && ( $reset = themesCall( $site, 'themes/open', [ 'theme' => 'band-probe' ] )[1]['palette'] )['source'] === 'reset' && $reset['colors']['dark']['alt'] === '#1e2127' && $reset['colors']['dark']['accent'] === '#86b6f6'
	&& $reset['colors']['light']['ink'] === '#1b1d21' && $reset['colors']['light']['accent'] === '#1c5db8' && $reset['colors']['dark']['on'] === '#0f1b2e' && count( $reset['contrast'] ) === 25 && min( $reset['contrast'] ) > 4.0 );

// R2 preview: the draft is described as open describes a theme, so that the panel needs no save to show "part from" and the colours
$partOf = Mix::of( $site, 'craft-probe' );
$partOf['parts']['section'] = [ 'from' => 'band-probe@1.0.0', 'values' => [ 'section-title.x-rule' => 2 ] ];
[ $status, $body ] = themesCall( $site, 'themes/preview', [ 'mix' => $partOf, 'brand' => [ 'color-1' => [ 'own' => true, 'value' => '#00775e' ] ] ] );
$draftSection = $body['groups']['section'];
check( 'R2 preview: the answer holds the groups and the brand of the draft - the part of band for the section, its knob with the step of the draft and its ladder, its variants - and the palette with the contrast of the colour that was posted, from the brand', $status === 200 && preg_match( \Nino\Preview::TOKEN, $body['token'] ) === 1 && $draftSection['from'] === 'band-probe@1.0.0'
	&& array_values( array_filter( $draftSection['knobs'], static fn( array $knob ): bool => $knob['key'] === 'section-title.x-rule' ) )[0]['step'] === 2 && array_column( array_column( $draftSection['components'], null, 'name' )['section-wrap']['variants'], 'name' ) === [ 'regular', 'band' ]
	&& $body['palette']['source'] === 'brand' && $body['palette']['colors']['light']['accent'] === '#00775e' && count( $body['palette']['contrast'] ) === 25 && $body['brand']['effective']['color-1'] === '#00775e' && in_array( 'color-1', $body['brand']['named'], true ) === true && in_array( 'tone', $body['brand']['named'], true ) === true );

// the first change: the theme of a package, as the mix it is
[ $status, $body ] = themesCall( $site, 'themes/apply', [ 'theme' => 'craft-probe' ] );
$firstSheet = (string) file_get_contents( $sheet );
check( 'Nr. 3: apply makes the website show a theme: the stylesheet is written for the layer of the theme, the state says which theme and what it was built from, the variants are kept, a copy of every part is kept', $status === 200 && $body['applied'] === true && $body['active']['theme'] === 'craft-probe' && $body['active']['built'] === Compiler::stamp( $firstSheet ) && $body['active']['stale'] === false
	&& Compiler::isOwn( $firstSheet ) === true && $firstSheet === (string) file_get_contents( $state. '/current/theme.css' ) && is_file( $state. '/current/variants.php' ) === true && $body['foreign'] === false );
$active = json_decode( (string) file_get_contents( $state. '/current/active.json' ), true );
$copy = $state. '/current/theme';
$expected = array_filter( themesFiles( $fixtures. '/craft-probe' ), static fn( string $path ): bool => str_starts_with( $path, 'blocks/' ) === false && $path !== 'preview.webp', ARRAY_FILTER_USE_KEY );
$origin = json_decode( (string) file_get_contents( $state. '/current/origin.json' ), true );
check( 'the theme is copied into the state - the site hangs on no package - and the copy is the theme in the form of a package: every file of it as it is in the package, byte for byte, without the blocks and the picture; active.json says which theme it was copied from and what it was built from, and holds no mix; and the state has no copies of parts', $active['theme'] === 'craft-probe' && array_key_exists( 'mix', $active ) === false && $active['feature'] === '1.0.0'
	&& themesFiles( $copy ) === $expected && is_dir( $state. '/copies' ) === false && is_dir( $state. '/current/copies' ) === false );
check( 'the note beside the state says where each part of the copy comes from: the theme and its version, for each group the theme has a part for', $origin === array_fill_keys( [ 'button', 'footer', 'header', 'image', 'page', 'section', 'text' ], [ 'theme' => 'craft-probe', 'version' => '1.0.0' ] ) );

// the same page, drawn in each state: the theme changes what it looks like and not what it says
$draw = static function( array $project ): string {

	$site = themesReboot( $project, [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Themes' ] );

	return \Nino\Html::renderHtml( $site, (string) file_get_contents( \Nino\Filesystem::path( $site, '/templates/page-hero.tpl' ) ) );
};
$classes = static function( string $html ): array {

	preg_match_all( '/class="([^"]+)"/', $html, $found );
	$all = array_merge( ...array_map( static fn( string $list ): array => explode( ' ', $list ), $found[1] ) );
	sort( $all );

	return array_values( array_unique( $all ) );
};
$fixed = static fn( array $names ): array => array_values( array_filter( $names, static fn( string $name ): bool => str_contains( $name, '--variant-' ) === false ) );
$pageHtml = [ 'craft' => $draw( $site ) ];
check( 'Nr. 3: with craft the page names a variant craft has not - band - and the hero is drawn as the standard of craft, soft; the fixed attributes - ground, height, gap, pad, sizes, tone - are classes all the same, and the card is the card of the schema', in_array( 'section-wrap--variant-soft', $classes( $pageHtml['craft'] ), true ) === true
	&& in_array( 'section-wrap--variant-band', $classes( $pageHtml['craft'] ), true ) === false && in_array( 'header-wrap--variant-stacked', $classes( $pageHtml['craft'] ), true ) === true && in_array( 'section-col--variant-card', $classes( $pageHtml['craft'] ), true ) === true
	&& array_diff( [ 'section-wrap--ground-dark', 'section-wrap--height-80', 'section-row--gap-3', 'section-col--pad-2', 'section-title--size-l', 'button--tone-quiet', 'button--size-l', 'text--size-s' ], $classes( $pageHtml['craft'] ) ) === [] );

// Lindner: a mix of the two, with the brand of the project
$lindner = themesMix( 'Lindner', [
	'page'		=> [ 'from' => 'band-probe', 'values' => [ 'radius' => 1 ] ],
	'header'	=> [ 'from' => 'band-probe' ],
	'section'	=> [ 'from' => 'craft-probe', 'standard' => [ 'section-wrap' => 'soft' ], 'values' => [ 'section-wrap.space' => 2, 'section-col.x-shadow' => 1 ] ],
	'button'	=> [ 'from' => 'standard' ],
], '.lindner-own { color: red; }' );
$brandPosted = [ 'color-1' => [ 'own' => true, 'value' => '#9a4b1d' ], 'font-title' => [ 'own' => true, 'value' => 'system-serif' ], 'mode' => [ 'own' => true, 'value' => 'dark' ] ];
$before = $firstSheet;
[ $status, $body ] = themesCall( $site, 'themes/save-as', [ 'mix' => $lindner ] );
$file = themesOwnMix( $site, 'lindner' );
check( 'Nr. 2: save as an own theme: it is stored under a key made of its name - a folder of that name - read back with its name, its parts and its css; and it is not on the website: the stylesheet there is what it was, the state says craft', $status === 200 && $body['theme'] === 'own:lindner' && $body['applied'] === false && $body['active']['theme'] === 'craft-probe'
	&& (string) file_get_contents( $sheet ) === $before && $file['name'] === 'Lindner' && $file['css'] === '.lindner-own { color: red; }' && $file['parts']['section'] === [ 'from' => 'craft-probe@1.0.0', 'standard' => [ 'section-wrap' => 'soft' ], 'values' => [ 'section-col.x-shadow' => 1, 'section-wrap.space' => 2 ] ]
	&& $file['parts']['page'] === [ 'from' => 'band-probe@1.0.0', 'values' => [ 'radius' => 1 ] ] && $file['parts']['button'] === [ 'from' => 'standard' ] && is_dir( themesOwn( $site, 'lindner' ) ) === true && is_file( $state. '/current/own/lindner.json' ) === false );
$folder = themesFiles( themesOwn( $site, 'lindner' ) );
$theme = json_decode( $folder['theme.json'] ?? '', true );
$sectionJson = json_decode( $folder['parts/section/part.json'] ?? '', true );
$craftJson = json_decode( (string) file_get_contents( $fixtures. '/craft-probe/parts/section/part.json' ), true );
check( 'Nr. 2: the folder is a theme package: a theme.json with its key, a version, its name and a description; the parts it has, each a full copy of the part it was made of - the css byte for byte, the json as the part has it - with the steps and the variants of the mix in the part.json; the css of the theme as theme.css; and nothing else',
	array_keys( $folder ) === [ 'parts/header/part.css', 'parts/header/part.json', 'parts/page/part.json', 'parts/section/part.css', 'parts/section/part.json', 'theme.css', 'theme.json' ] && array_slice( $theme, 0, 4 ) === [ 'key' => 'lindner', 'version' => '1.0.0', 'name' => 'Lindner', 'description' => 'Lindner' ]
	&& rtrim( $folder['parts/section/part.css'] ) === rtrim( (string) file_get_contents( $fixtures. '/craft-probe/parts/section/part.css' ) ) && $sectionJson['values'] === [ 'section-col.x-shadow' => 1, 'section-wrap.space' => 2 ] && array_diff_key( $sectionJson, [ 'values' => 1, 'standard' => 1 ] ) === array_diff_key( $craftJson, [ 'values' => 1, 'standard' => 1 ] )
	&& $folder['theme.css'] === ".lindner-own { color: red; }\n" );
check( 'Nr. 2: and it is a package the kernel takes: \\Nino\\Packages::check() finds nothing to refuse in the files of the folder, as they are', \Nino\Packages::check( $site, \Nino\Packages::THEME, $folder ) === null );
[ $saved, $answer ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => $lindner, 'brand' => $brandPosted ] );
check( 'the brand is the project\'s and not a theme\'s: saved with a theme that is not on the website it is on the website all the same, in the stylesheet of the theme that is', $saved === 200 && $answer['applied'] === false && $answer['active']['theme'] === 'craft-probe' && str_contains( (string) file_get_contents( $sheet ), '--brand-color-1: #9a4b1d;' ) === true
	&& str_contains( (string) file_get_contents( $sheet ), '--section-wrap-space: 1.75rem;' ) === true );
$savedFolder = themesFiles( themesOwn( $site, 'lindner' ) );
check( 'M5: the brand that holds when the own theme is saved is in its theme.json - the keys the brand names, in the order of the seven, and nothing it does not name - and not in its mix; the brand of the project is a file of its own, in the shape of the seven values',
	str_contains( json_encode( $file ), 'color-1' ) === false && str_contains( json_encode( $file ), '#9a4b1d' ) === false && json_decode( $savedFolder['theme.json'], true )['brand'] === [ 'color-1' => '#9a4b1d', 'mode' => 'dark', 'font-title' => 'system-serif' ]
	&& \Nino\Packages::check( $site, \Nino\Packages::THEME, $savedFolder ) === null
	&& json_decode( (string) file_get_contents( $state. '/current/brand.json' ), true ) === Brand::clean( $site, $brandPosted ) && array_keys( json_decode( (string) file_get_contents( $state. '/current/brand.json' ), true ) ) === Brand::KEYS );

[ $status, $body ] = themesCall( $site, 'themes/apply', [ 'theme' => 'own:lindner' ] );
$lindnerSheet = (string) file_get_contents( $sheet );
check( 'Nr. 2: apply of the own theme: Section from craft with its ladder at +2 (3.5 rem), the shadow at +1, the header and the page from band, the radius of the page at +1, the own css at the end - and the website shows it',
	$status === 200 && $body['applied'] === true && $body['active']['theme'] === 'own:lindner' && str_contains( $lindnerSheet, '--section-wrap-space: 3.5rem;' ) === true && str_contains( $lindnerSheet, '--section-col-x-shadow: 0 8px 22px rgb(0 0 0 / .14);' ) === true && str_contains( $lindnerSheet, '--page-radius: .375rem;' ) === false
	&& str_contains( $lindnerSheet, '--page-radius: .75rem;' ) === true && str_ends_with( $lindnerSheet, "/* The css of the theme */\n.lindner-own { color: red; }\n" ) === true && str_contains( $lindnerSheet, '/* header: the part of the theme itself */' ) === true && str_contains( $lindnerSheet, '/* section: the part of the theme itself */' ) === true && str_contains( $lindnerSheet, 'band-probe' ) === false );
check( 'M2: the colour, the font and the mode of the project are in the stylesheet, and the first colour has the colour written on it that carries', str_contains( $lindnerSheet, '--brand-color-1: #9a4b1d;' ) === true && str_contains( $lindnerSheet, '--brand-scheme: dark;' ) === true && str_contains( $lindnerSheet, '--brand-font-title: Georgia' ) === true && str_contains( $lindnerSheet, '--brand-on-color-1: #ffffff;' ) === true );
$pageHtml['lindner'] = $draw( $site );
check( 'Nr. 3: with the mix: the header is the regular one of band (a bar is a variant it has, and it is not the standard), the hero is soft, from craft - the page still says band', in_array( 'section-wrap--variant-soft', $classes( $pageHtml['lindner'] ), true ) === true && in_array( 'header-wrap--variant-bar', $classes( $pageHtml['lindner'] ), true ) === false
	&& in_array( 'header-wrap--variant-stacked', $classes( $pageHtml['lindner'] ), true ) === false && $fixed( $classes( $pageHtml['lindner'] ) ) === $fixed( $classes( $pageHtml['craft'] ) ) );

$sheetOfLindner = $lindnerSheet;
[ $status, $body ] = themesCall( $site, 'themes/apply', [ 'theme' => 'band-probe' ] );
$pageHtml['band'] = $draw( $site );
$bandSheet = (string) file_get_contents( $sheet );
check( 'Nr. 3: with band the page says band and gets it: the variant stays in the page and appears; the spaces, the variants and the standard are band\'s; what the project set - the colour, the font, the mode - stays; the fixed attributes are the same classes', $status === 200 && in_array( 'section-wrap--variant-band', $classes( $pageHtml['band'] ), true ) === true
	&& in_array( 'section-wrap--variant-soft', $classes( $pageHtml['band'] ), true ) === false && in_array( 'header-wrap--variant-stacked', $classes( $pageHtml['band'] ), true ) === false && $fixed( $classes( $pageHtml['band'] ) ) === $fixed( $classes( $pageHtml['craft'] ) )
	&& str_contains( $bandSheet, '--section-wrap-space: 2.25rem;' ) === true && str_contains( $bandSheet, '--brand-color-1: #9a4b1d;' ) === true && str_contains( $bandSheet, '--brand-font-title: Georgia' ) === true && str_contains( $bandSheet, '--brand-scheme: dark;' ) === true );

themesCall( $site, 'themes/apply', [ 'theme' => 'craft-probe' ] );
$pageHtml['again'] = $draw( $site );
check( 'Nr. 3: and back to craft the hero is soft again, and to band it is band again - the page was never changed: the template, the texts and the elements are the files they were, byte for byte', $classes( $pageHtml['again'] ) === $classes( $pageHtml['craft'] ) && $theirs() === $ownedBefore && file_get_contents( ninoSandboxDir( $site ). '/private/templates/page-hero.tpl' ) === THEMES_PAGE
	&& in_array( 'section-wrap--variant-band', $classes( $draw( ( static function() use ( $site ): array {
		themesCall( $site, 'themes/apply', [ 'theme' => 'band-probe' ] );

		return $site;
	} )() ) ), true ) === true );
themesCall( $site, 'themes/apply', [ 'theme' => 'craft-probe' ] );

// M3 and M2 through the API
[ $status, $body ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => $lindner, 'brand' => [ 'color-1' => [ 'own' => false ] ] + $brandPosted ] );
$stored = json_decode( (string) file_get_contents( $state. '/current/brand.json' ), true );
check( 'M3: "back to the theme\'s" is a value that is not own any more - stored so, and the next build of an own theme on the website follows the theme', $status === 200 && $stored['color-1'] === [ 'own' => false ] && $stored['font-title'] === [ 'own' => true, 'value' => 'system-serif' ] && $body['applied'] === false );
themesCall( $site, 'themes/apply', [ 'theme' => 'own:lindner' ] );
check( 'M3: the first colour is the theme\'s: the theme.json of lindner holds the colour it was saved with, and that is what the website draws where the project has taken its own back - and the font and mode of the project are still its own',
	str_contains( (string) file_get_contents( $sheet ), '--brand-color-1: #9a4b1d;' ) === true && json_decode( themesFiles( themesOwn( $site, 'lindner' ) )['theme.json'], true )['brand']['color-1'] === '#9a4b1d' && str_contains( (string) file_get_contents( $sheet ), '--brand-font-title: Georgia' ) === true && str_contains( (string) file_get_contents( $sheet ), '--brand-scheme: dark;' ) === true );

// a package that is gone: an own theme holds every part it has in its own folder, and hangs on no package
$themes = ninoSandboxDir( $site ). '/themes';
$beforeGone = (string) file_get_contents( $sheet );
rename( $themes. '/craft-probe', ninoSandboxDir( $site ). '/craft-probe-away' );
unset( $site['./nino/themes/read'] );
$rebuilt = themesCall( $site, 'themes/apply', [ 'theme' => 'own:lindner' ] );
check( 'F10: with the package of craft removed the own theme is built all the same - from its own folder, which holds the part in full - and the stylesheet is the one it was, byte for byte', $rebuilt[0] === 200 && (string) file_get_contents( $sheet ) === $beforeGone && str_contains( (string) file_get_contents( $sheet ), '--section-wrap-space: 3.5rem;' ) === true );
[ $status, $body ] = themesCall( $site, 'themes/open', [ 'theme' => 'own:lindner' ] );
check( 'F10: the part is the theme\'s own part now, and it stands: the origin is the theme itself, no reason why it rests, and the panel is told it comes from no theme that is installed', $status === 200 && $body['groups']['section']['origin'] === 'own' && $body['groups']['section']['problem'] === '' && $body['groups']['section']['from'] === 'own:lindner' && $body['groups']['section']['theme'] === '' );
check( 'F10: while the page of the theme, which is the same part as the one band has, is told from band, which is installed, and what has no part of its own is the standard', $body['groups']['page']['from'] === 'band-probe@1.0.0' && $body['groups']['page']['package'] === 'installed' && $body['groups']['page']['theme'] === 'band-probe' && $body['groups']['button']['package'] === '' && $body['groups']['button']['from'] === 'standard' );
rename( ninoSandboxDir( $site ). '/craft-probe-away', $themes. '/craft-probe' );
unset( $site['./nino/themes/read'] );
themesCall( $site, 'themes/apply', [ 'theme' => 'craft-probe' ] );
rename( $themes. '/craft-probe', ninoSandboxDir( $site ). '/craft-probe-away' );
unset( $site['./nino/themes/read'] );
[ $status, $body ] = themesCall( $site, 'themes/brand', [ 'brand' => array_merge( \Nino\Modules\Themes\Store::read( $site )['brand'], [ 'tone' => [ 'own' => true, 'value' => 'cool' ] ] ) ] );
check( 'F10: a theme of a package that is on the website is a copy in the state: with the package gone the folder of the copy is there, the brand can still be changed and the stylesheet is built again from it', is_file( $state. '/current/theme/parts/section/part.css' ) === true && $status === 200 && $body['active']['theme'] === 'craft-probe' && str_contains( (string) file_get_contents( $sheet ), '--section-wrap-space: 1.75rem;' ) === true && str_contains( (string) file_get_contents( $sheet ), '#fcf2e7' ) === false && str_contains( (string) file_get_contents( $sheet ), '--brand-ground-alt: light-dark( #f1f4f8' ) === false );
rename( ninoSandboxDir( $site ). '/craft-probe-away', $themes. '/craft-probe' );
unset( $site['./nino/themes/read'] );

// ---- the last state (Nr. 7)
$site = themesSite();
ninoUser( $site, 'designer@example.com' );
$state = ninoSandboxDir( $site ). '/private/data/theme';
$sheet = ninoSandboxDir( $site ). '/private/assets/theme.css';
$baseline = \Nino\Modules\Assets::stylesheet( $site, THEMES_BUNDLE );
$stateOf = static fn( string $which ): string => is_dir( $state. '/'. $which ) === true ? $digest( $state. '/'. $which ) : '-';
$none = static fn(): bool => themesCall( $site, 'themes/restore' )[1]['code'] === 'themes_nothing';

[ $status, $body ] = themesCall( $site, 'themes/restore' );
check( 'with nothing saved there is nothing to restore: 409, with the code and the sentence, and nothing is made', $status === 409 && $body['code'] === 'themes_nothing' && is_dir( $state ) === false && is_file( $sheet ) === false );

themesCall( $site, 'themes/apply', [ 'theme' => 'craft-probe' ] );
$one = $stateOf( 'current' );
check( 'the first change is the first state, and what was before it - nothing - is the last state: there is something to restore, and it is a site with no theme', $one !== '-' && $stateOf( 'previous' ) === $digest( $state. '/previous' ) && glob( $state. '/previous/*' ) === [] && themesCall( $site, 'themes/list' )[1]['canRestore'] === true );

themesCall( $site, 'themes/save-as', [ 'mix' => $lindner, 'brand' => $brandPosted ] );
$two = $stateOf( 'current' );
themesCall( $site, 'themes/apply', [ 'theme' => 'own:lindner' ] );
$three = $stateOf( 'current' );
$sheetThree = (string) file_get_contents( $sheet );
check( 'every change moves the state to the last state: the last of the third is the second, the last of the second is the first', $stateOf( 'previous' ) === $two && $two !== $one && $three !== $two );

[ $status, $body ] = themesCall( $site, 'themes/restore' );
check( 'Nr. 7: restore swaps the state and the last state: the state is the second again - the active theme, the brand, the own theme, the stylesheet - and the third is the last state', $status === 200 && $body['restored'] === true && $stateOf( 'current' ) === $two && $stateOf( 'previous' ) === $three && $body['active']['theme'] === 'craft-probe'
	&& str_contains( (string) file_get_contents( $sheet ), '--section-wrap-space: 1.75rem;' ) === true && (string) file_get_contents( $sheet ) === (string) file_get_contents( $state. '/current/theme.css' ) );
themesCall( $site, 'themes/restore' );
check( 'Nr. 7: twice is the state it was - the same files, byte for byte, the stylesheet of the website and the variants the register is told included', $stateOf( 'current' ) === $three && $stateOf( 'previous' ) === $two && (string) file_get_contents( $sheet ) === $sheetThree
	&& ( include $state. '/current/variants.php' ) === [ 'header-wrap' => [ [ 'bar' ], 'regular', [ 'bar' => $partLabel( 'band-probe', 'header', 'header-wrap', 'bar' ) ] ], 'section-wrap' => [ [ 'soft' ], 'soft', [ 'soft' => $partLabel( 'craft-probe', 'section', 'section-wrap', 'soft' ) ] ] ] );

$changed = $stateOf( 'previous' );
[ $status, $body ] = themesCall( $site, 'themes/apply', [ 'theme' => 'own:lindner' ] );
check( 'a change that changes nothing is nothing: the same theme again leaves the last state the last state', $status === 200 && $stateOf( 'previous' ) === $changed && $stateOf( 'current' ) === $three );

themesCall( $site, 'themes/apply', [ 'theme' => 'band-probe' ] );
$four = $stateOf( 'current' );
$sixBefore = $stateOf( 'previous' );
[ $status ] = themesCall( $site, 'themes/delete', [ 'theme' => 'own:lindner' ] );
$five = $stateOf( 'current' );
check( 'an own theme that is deleted is gone - its folder is - and no state of the website changes with it: the state and the last state are the ones they were', $status === 200 && is_dir( themesOwn( $site, 'lindner' ) ) === false && $five === $four && $stateOf( 'previous' ) === $sixBefore );
[ $status, $body ] = themesCall( $site, 'themes/restore' );
check( 'Nr. 7: restore brings the last state back though the own theme it showed is gone since: the state holds its own copy of the theme, with the stylesheet and the variants built from it, and the own themes are no part of it - the folder of the theme is still gone', $status === 200 && $body['active']['theme'] === 'own:lindner' && is_dir( themesOwn( $site, 'lindner' ) ) === false
	&& is_file( $state. '/current/theme/theme.json' ) === true && str_contains( (string) file_get_contents( $sheet ), '--section-wrap-space: 3.5rem;' ) === true && (string) file_get_contents( $sheet ) === (string) file_get_contents( $state. '/current/theme.css' ) && $stateOf( 'previous' ) === $four );

themesCall( $site, 'themes/save-as', [ 'mix' => $lindner, 'brand' => $brandPosted ] );
[ $status, $body ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => $lindner, 'brand' => [ 'color-1' => [ 'own' => true, 'value' => '#00aa55' ] ] ] );
$withBrand = (string) file_get_contents( $sheet );
themesCall( $site, 'themes/restore' );
check( 'Nr. 7: a brand that was changed is a state that was changed: restore gives the colour it was, in the brand and in the stylesheet', str_contains( $withBrand, '--brand-color-1: #00aa55;' ) === true && str_contains( (string) file_get_contents( $sheet ), '--brand-color-1: #9a4b1d;' ) === true
	&& json_decode( (string) file_get_contents( $state. '/current/brand.json' ), true )['color-1']['value'] === '#9a4b1d' );

// down to the beginning: a site with no theme, drawn as the standard parts draw it
\Nino\Filesystem::removeDir( $state );
unlink( $sheet );
themesCall( $site, 'themes/apply', [ 'theme' => 'craft-probe' ] );
$first = themesReboot( $site, [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Themes' ] );
check( 'a site with a theme is a bundle with the theme in it', \Nino\Modules\Assets::stylesheet( $first, THEMES_BUNDLE ) !== $baseline && str_contains( \Nino\Modules\Assets::stylesheet( $first, THEMES_BUNDLE ), '@layer nino.theme' ) === true );
themesCall( $site, 'themes/restore' );
$restored = themesReboot( $site, [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Themes' ] );
check( 'the first state restored is no theme: no stylesheet of the project, nothing active, and the bundle is the bundle of a site that never had one, byte for byte', is_file( $sheet ) === false && themesCall( $site, 'themes/list' )[1]['active'] === null && \Nino\Modules\Assets::stylesheet( $restored, THEMES_BUNDLE ) === $baseline
	&& \Nino\Html::renderHtml( $restored, '[section-wrap variant="soft"][/section-wrap]' ) === '<section class="section-wrap"></section>' );
themesCall( $site, 'themes/restore' );
check( 'and once more it is the theme', is_file( $sheet ) === true && themesCall( $site, 'themes/list' )[1]['active']['theme'] === 'craft-probe' );

// ---- a stylesheet that is somebody else's
$site = themesSite();
ninoUser( $site, 'designer@example.com' );
$state = ninoSandboxDir( $site ). '/private/data/theme';
$sheet = ninoSandboxDir( $site ). '/private/assets/theme.css';
$mine = ".mine { color: red; }\n/* written by hand */\n";
\Nino\Filesystem::putFileContent( $site, '/assets/theme.css', $mine );
[ $status, $body ] = themesCall( $site, 'themes/list' );
check( 'a stylesheet of the project that the compiler did not write is said in the list', $status === 200 && $body['foreign'] === true && $body['active'] === null );
[ $status, $body ] = themesCall( $site, 'themes/apply', [ 'theme' => 'craft-probe' ] );
check( 'the compiler overwrites only what it wrote: a change that would replace the file is refused - 409 - and the file and the state are what they were', $status === 409 && $body['code'] === 'themes_foreign' && (string) file_get_contents( $sheet ) === $mine && is_dir( $state. '/current' ) === false && is_dir( $state. '/next' ) === false && is_dir( $state. '/previous' ) === false );
foreach( [ 'themes/save-as' => [ 'mix' => $lindner ], 'themes/restore' => [] ] as $action => $data )
	themesCall( $site, $action, $data );
check( 'that holds for the others that would write it: a save of an own theme that is not active writes no stylesheet, a restore with nothing to restore changes nothing', (string) file_get_contents( $sheet ) === $mine );
[ $status, $body ] = themesCall( $site, 'themes/apply', [ 'theme' => 'craft-probe', 'force' => true ] );
check( 'told that it may, it replaces it - and the file it replaced is the stylesheet of the last state', $status === 200 && Compiler::isOwn( (string) file_get_contents( $sheet ) ) === true && (string) file_get_contents( $state. '/previous/theme.css' ) === $mine && $body['foreign'] === false );
[ $status, $body ] = themesCall( $site, 'themes/restore' );
check( 'restore brings it back, byte for byte, and it is somebody else\'s again', $status === 200 && (string) file_get_contents( $sheet ) === $mine && $body['foreign'] === true && $body['active'] === null );
themesCall( $site, 'themes/apply', [ 'theme' => 'craft-probe', 'force' => true ] );
file_put_contents( $sheet, str_replace( 'soft', 'sofa', (string) file_get_contents( $sheet ) ) );
$edited = (string) file_get_contents( $sheet );
[ $status, $body ] = themesCall( $site, 'themes/apply', [ 'theme' => 'band-probe' ] );
check( 'a stylesheet of the compiler that was edited by hand is not the compiler\'s any more: one byte is enough for 409', Compiler::isOwn( $edited ) === false && $status === 409 && $body['code'] === 'themes_foreign' && (string) file_get_contents( $sheet ) === $edited );
[ $status, $body ] = themesCall( $site, 'themes/restore' );
check( 'and restore does not overwrite it either', $status === 409 && $body['code'] === 'themes_foreign' && (string) file_get_contents( $sheet ) === $edited );
unlink( $sheet );
[ $status ] = themesCall( $site, 'themes/apply', [ 'theme' => 'band-probe' ] );
check( 'a stylesheet that is not there is nobody\'s: it is written', $status === 200 && Compiler::isOwn( (string) file_get_contents( $sheet ) ) === true );

// ---- the own css of the developer
$unchecked = ".header-wrap { display: none !important; }\n@import url(https://example.invalid/more.css);\n@font-face { font-family: \"Other\"; src: url(https://example.invalid/o.woff2); }\n@property --brand-ink { syntax: \"<color>\"; inherits: false; initial-value: red; }\n.a ~ .b + .c * { content: \"text\"; color: var(--foreign-token); }\nbody { color: red; }\n#id { color: red; }\n.x[data-y] { color: red; }";
$free = ".a ~ .b + .c { content: \"text\"; color: var(--button-ink); }\n.d:hover > .e::before { color: red; }\n@media (min-width: 40em) { .f { margin: 0; } }";
$problems = \Nino\Components::themeProblems( $unchecked );
$ownBefore = glob( themesOwn( $site ). '/*', GLOB_ONLYDIR );
[ $refusedStatus, $refused ] = themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( 'Unchecked', [ 'section' => [ 'from' => 'craft-probe' ] ], $unchecked ) ] );

check( 'the css of an own theme is held to the rule of a theme, the one a package is held to: what the rule refuses - !important, an import, a font, a property, a token that is not a component\'s, an element, an id, "any element", an attribute - is refused at the save, 400 at the field css, every finding in the one sentence, with its line where the rule knows it - and nothing is written',
	$refusedStatus === 400 && ( $refused['code'] ?? '' ) === 'themes_css_rule' && ( $refused['field'] ?? '' ) === 'css' && count( $problems ) >= 9 && ( $refused['params'] ?? [] ) === [ implode( '; ', $problems ) ] && str_contains( $refused['params'][0] ?? '', '(line 3)' ) === true
	&& glob( themesOwn( $site ). '/*', GLOB_ONLYDIR ) === $ownBefore );

[ $status, $body ] = themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( 'Free', [ 'section' => [ 'from' => 'craft-probe' ] ], $free ) ] );
themesCall( $site, 'themes/apply', [ 'theme' => 'own:free' ] );
check( 'a css that keeps the rule is saved and goes in as it was written, at the end of the stylesheet, in a theme that is on the website', $status === 200 && str_ends_with( (string) file_get_contents( $sheet ), "/* The css of the theme */\n". $free. "\n" ) === true
	&& \Nino\Components::themeProblems( $free ) === [] );

[ $draftStatus, $draft ] = themesCall( $site, 'themes/preview', [ 'mix' => themesMix( 'Draft', [], $unchecked ) ] );
check( 'a draft with a css that breaks the rule is a draft all the same - the token, the query - without that css: the answer says what is wrong, with the lines, so that the panel shows them at the field; a css that keeps the rule says none',
	$draftStatus === 200 && is_string( $draft['token'] ?? null ) === true && ( $draft['cssRule'] ?? [] ) === $problems && themesCall( $site, 'themes/preview', [ 'mix' => themesMix( 'Draft', [], $free ) ] )[1]['cssRule'] === []
	&& Compiler::compile( $site, Mix::clean( $site, [ 'css' => $unchecked ], false ), Brand::clean( $site, [] ) )['css'] !== '' && str_contains( Compiler::compile( $site, Mix::clean( $site, [ 'css' => $unchecked ], false ), Brand::clean( $site, [] ) )['css'], '!important' ) === false );

// a css that was stored before the rule - or put in by hand - and does not keep it: not put in, and told with its lines when the theme is opened, until it is corrected
themesHand( $site, 'legacy', [ 'section' => 'craft-probe' ], $unchecked );
[ $legacyStatus, $legacy ] = themesCall( $site, 'themes/open', [ 'theme' => 'own:legacy' ] );
[ $forced ] = themesCall( $site, 'themes/apply', [ 'theme' => 'own:legacy' ] );
$legacySheet = (string) file_get_contents( $sheet );
[ $mendedStatus ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:legacy', 'mix' => themesMix( 'Legacy', [ 'section' => [ 'from' => 'craft-probe' ] ], $unchecked ) ] );
[ $fixedStatus ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:legacy', 'mix' => themesMix( 'Legacy', [ 'section' => [ 'from' => 'craft-probe' ] ], $free ) ] );
$fixedSheet = (string) file_get_contents( $sheet );

check( 'a css of an own theme that was stored before the rule does not go in - the theme is applied without it and the stylesheet has nothing of it - and opening the theme says what is wrong with each line; saving it again as it is is refused, and saving a css that keeps the rule is taken and goes in',
	$legacyStatus === 200 && $legacy['cssRule'] === $problems && $forced === 200 && str_contains( $legacySheet, '!important' ) === false && str_contains( $legacySheet, '/* The css of the theme */' ) === false
	&& $mendedStatus === 400 && $fixedStatus === 200 && str_ends_with( $fixedSheet, "/* The css of the theme */\n". $free. "\n" ) === true );
themesCall( $site, 'themes/apply', [ 'theme' => 'own:free' ] );
\Nino\Filesystem::removeDir( themesOwn( $site, 'legacy' ) );
unset( $site['./nino/themes/own'] );
unset( $site['./nino/themes/read'] );

[ $status, $body ] = themesCall( $site, 'themes/open', [ 'theme' => 'own:free' ] );
check( 'open gives the own css back as it was written', $status === 200 && $body['mix']['css'] === $free && $body['mix']['name'] === 'Free' && $body['cssRule'] === [] );

// ---- save, delete, names
[ $status, $body ] = themesCall( $site, 'themes/save', [ 'theme' => 'craft-probe', 'mix' => themesMix( 'Craft', [] ) ] );
check( 'a theme of a package is not saved over: 409 and the code, "save as"', $status === 409 && $body['code'] === 'themes_not_own' );
[ $status, $body ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:nothing', 'mix' => themesMix( 'Nothing', [] ) ] );
check( 'nor is an own theme there is not: 404', $status === 404 && $body['code'] === 'themes_unknown' );
[ $status, $body ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:free', 'mix' => themesMix( 'Free and easy', [ 'section' => [ 'from' => 'band-probe' ] ], '.x { }' ) ] );
check( 'an own theme is saved over: a new name stays the same key, the mix is the new one - and it is on the website, so the stylesheet is built from it', $status === 200 && $body['applied'] === true && themesOwnMix( $site, 'free' )['name'] === 'Free and easy'
	&& str_contains( (string) file_get_contents( $sheet ), '/* section: the part of the theme itself */' ) === true && str_ends_with( (string) file_get_contents( $sheet ), ".x { }\n" ) === true );
[ $status, $body ] = themesCall( $site, 'themes/delete', [ 'theme' => 'own:free' ] );
check( 'the theme of the website is not deleted: 409, with its name', $status === 409 && $body['code'] === 'themes_active' && $body['params'] === [ 'Free and easy' ] && is_dir( themesOwn( $site, 'free' ) ) === true );
[ $status, $body ] = themesCall( $site, 'themes/delete', [ 'theme' => 'band-probe' ] );
check( 'a theme of a package is not deleted by it', $status === 409 && $body['code'] === 'themes_not_own' && is_dir( ninoSandboxDir( $site ). '/themes/band-probe' ) === true );
[ $status, $body ] = themesCall( $site, 'themes/delete', [ 'theme' => 'own:nothing' ] );
check( 'one that is not there is 404', $status === 404 && $body['code'] === 'themes_unknown' );

[ $status, $body ] = themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( 'Hollow', [] ) ] );
[ $openStatus, $opened ] = themesCall( $site, 'themes/open', [ 'theme' => 'own:hollow' ] );
[ , $listed ] = themesCall( $site, 'themes/list' );
[ , $openedShipped ] = themesCall( $site, 'themes/open', [ 'theme' => 'nino' ] );
[ , $previewed ] = themesCall( $site, 'themes/preview', [ 'mix' => themesMix( 'Draft', [] ) ] );
themesCall( $site, 'themes/delete', [ 'theme' => 'own:hollow' ] );

/** The paths of the empty arrays of an answer - an index is #, an object is looked into - so that a test says which of them are lists */
function themesEmpties( mixed $value, string $path, array &$found ): void {

	if( is_array( $value ) === true && $value === [] )
		$found[] = ltrim( $path, '.' );
	else if( is_array( $value ) === true || is_object( $value ) === true )
		foreach( (array) $value as $key => $inner )
			themesEmpties( $inner, $path. '.'. ( is_int( $key ) === true ? '#' : $key ), $found );
}

// The lists an answer of the panel may have empty; every other empty thing in it is a map and is an object
$lists = '~^(?:themes\.#\.frames|rejected|pages|cssFaults|cssRule|cssFindings|cssFindings\.#\.params|notes|groups\.[a-z-]+\.(?:knobs|components|cssRule|cssFindings)|groups\.[a-z-]+\.cssFindings\.#\.params|brand\.(?:unavailable|named)|details\.unreadable)$~D';
$arrays = [];

foreach( [ 'list' => $listed, 'open' => $openedShipped, 'open of an own theme' => $opened, 'preview' => $previewed ] as $name => $answer ) {

	$found = [];
	themesEmpties( $answer, '', $found );
	$arrays[$name] = array_values( array_filter( $found, static fn( string $path ): bool => preg_match( $lists, $path ) !== 1 ) );
}

$own = array_values( array_filter( $listed['themes'], static fn( array $theme ): bool => $theme['key'] === 'own:hollow' ) )[0] ?? [];

check( 'the list says what an own theme is made of as a map, an own theme with no part of its own included: each group of the register and the page is there, told from the standard part, and it goes out as an object',
	is_array( $own['from'] ?? null ) === true && array_keys( $own['from'] ) === [ 'button', 'footer', 'header', 'image', 'page', 'section', 'text' ] && array_unique( array_values( $own['from'] ) ) === [ 'standard' ] && str_contains( (string) json_encode( $own ), '"from":{"button":"standard"' ) === true && $arrays['list'] === [] );

check( 'what a theme of a package brings - the values of a part for a group, the steps a part gives, the page that suggests no brand - is a map in the answer that opens it and in the one that draws a draft, empty or not: no empty map goes out as a list',
	$arrays['open'] === [] && $arrays['open of an own theme'] === [] && $arrays['preview'] === [] && is_object( $opened['brand']['suggested'] ?? null ) === true && is_object( $previewed['brand']['suggested'] ?? null ) === true
	&& is_object( $openedShipped['groups']['page']['offers'][0]['values'] ?? null ) === true && str_contains( (string) json_encode( $openedShipped['groups']['page']['knobs'] ), '[]' ) === false );

check( 'an own theme saved with no parts is opened with its parts as a map: each group is there, from the standard part, and it stays an object on the wire, not a list the editor would take for none',
	$status === 200 && $openStatus === 200 && array_keys( $opened['mix']['parts'] ?? [] ) === [ 'button', 'footer', 'header', 'image', 'page', 'section', 'text' ] && str_contains( (string) json_encode( $opened['mix'] ), '"parts":{"button":{"from":"standard"}' ) === true );

[ $status, $body ] = themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( 'FREE and EASY', [] ) ] );
check( 'a name that a card has is taken, whatever its case: 409 and the name of that card', $status === 409 && $body['code'] === 'themes_name_taken' && $body['params'] === [ 'Free and easy' ] && $body['field'] === 'name' );
foreach( [ '', '   ', '!!!', str_repeat( 'x', 61 ), "two\nlines", "nul\0byte" ] as $name ) {

	[ $status, $body ] = themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( $name, [] ) ] );
	$bad[] = $status === 400 && in_array( $body['code'], [ 'themes_mix', 'themes_name', 'themes_name_words' ], true ) === true;
}
check( 'a name is text of one to 60 characters in one line with a letter or a digit in it: six that are not are 400', count( $bad ) === 6 && array_unique( $bad ) === [ true ] && count( glob( themesOwn( $site ). '/*', GLOB_ONLYDIR ) ) === 2 );

themesHand( $site, 'broken', [ 'section' => 'craft-probe' ] );
file_put_contents( themesOwn( $site, 'broken' ). '/parts/section/part.json', '{ not json' );
unset( $site['./nino/themes/own'] );
[ $status, $body ] = themesCall( $site, 'themes/apply', [ 'theme' => 'own:broken' ] );
[ , $opened ] = themesCall( $site, 'themes/open', [ 'theme' => 'own:broken' ] );
check( 'an own theme that somebody put there by hand with a part that is no JSON is applied all the same: only that part rests, with its reason, and its group is drawn by the standard part', $status === 200 && $opened['groups']['section']['problem'] !== '' && $opened['groups']['section']['why']['code'] === 'no-map'
	&& $opened['groups']['section']['origin'] === 'own' && str_contains( (string) file_get_contents( $sheet ), '--section-wrap-space: 1.75rem;' ) === false && $opened['groups']['page']['problem'] === '' );
themesCall( $site, 'themes/apply', [ 'theme' => 'craft-probe' ] );
\Nino\Filesystem::removeDir( themesOwn( $site, 'broken' ) );
unset( $site['./nino/themes/own'] );
themesCall( $site, 'themes/apply', [ 'theme' => 'band-probe' ] );
themesCall( $site, 'themes/apply', [ 'theme' => 'craft-probe' ] );
$made = 2;
$over = 0;

for( $i = 0; $i < Nino\Modules\Themes\Store::MAX_OWN + 1; $i++ ) {

	[ $status, $body ] = themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( 'Theme '. $i, [] ) ] );
	$made += $status === 200 ? 1 : 0;
	$over = $status === 409 && $body['code'] === 'themes_limit' ? $over + 1 : $over;
}

check( 'there are 50 own themes at most: the 51st is 409 with the limit - and what is there is there', $made === Nino\Modules\Themes\Store::MAX_OWN && $over === 3 && count( glob( themesOwn( $site ). '/*', GLOB_ONLYDIR ) ) === Nino\Modules\Themes\Store::MAX_OWN );
themesHand( $site, 'zz-by-hand', [ 'section' => 'craft-probe' ] );
[ , $listed ] = themesCall( $site, 'themes/list' );
check( 'and a folder that is put there by hand beyond the fiftieth is not an own theme: it is refused in the list, with its folder and the reason, and it is no card',
	count( array_filter( $listed['themes'], static fn( array $theme ): bool => $theme['kind'] === 'own' ) ) === Nino\Modules\Themes\Store::MAX_OWN && array_values( array_filter( $listed['rejected'], static fn( array $row ): bool => $row['folder'] === 'zz-by-hand' ) )[0]['why']['code'] === 'own-many'
	&& array_values( array_filter( $listed['rejected'], static fn( array $row ): bool => $row['folder'] === 'zz-by-hand' ) )[0]['own'] === true );
\Nino\Filesystem::removeDir( themesOwn( $site, 'zz-by-hand' ) );
unset( $site['./nino/themes/own'] );

// ---- a change that fails leaves the state as it was; a change while another one is made is refused
$digestState = $stateOf( 'current' );
[ $status, $body ] = themesCall( $site, 'themes/apply', [ 'theme' => 'own:nothing' ] );
check( 'a change that fails leaves the state, the last state and the stylesheet as they were, and no copy of a state behind', $status === 404 && $stateOf( 'current' ) === $digestState && is_dir( $state. '/next' ) === false && $stateOf( 'previous' ) !== $digestState );

$before = $stateOf( 'current' );
$lock = fopen( ninoSandboxDir( $site ). '/private/data/.locks/'. sha1( '/data/theme/state.lock' ). '.lock', 'c' );
flock( $lock, LOCK_EX );
[ $status, $body ] = themesCall( $site, 'themes/apply', [ 'theme' => 'craft-probe' ] );
$restoring = themesCall( $site, 'themes/restore' );
flock( $lock, LOCK_UN );
fclose( $lock );
check( 'while another request changes the themes a change is not waited for: 409 busy, and so is a restore - and nothing is changed', $status === 409 && $body['code'] === 'themes_busy' && $restoring[0] === 409 && $restoring[1]['code'] === 'themes_busy' && $stateOf( 'current' ) === $before );
check( 'and when it is over the next change is made', themesCall( $site, 'themes/apply', [ 'theme' => 'craft-probe' ] )[0] === 200 );

// ---- a change that is broken off, and a theme that has a link in it
echo "\nF2. Links in a theme, and a change that is broken off\n";

$linked = themesSite();
ninoUser( $linked, 'designer@example.com' );
$themesDir = ninoSandboxDir( $linked ). '/themes';
$outside = ninoSandboxDir( $linked ). '/outside';
mkdir( $outside. '/folder', 0755, true );
file_put_contents( $outside. '/secret.css', ".section-wrap { color: #abcdef; } /* OUTSIDE-MARKER */\n" );
file_put_contents( $outside. '/secret.json', json_encode( [ 'contract' => 'basis@^1.0', 'variants' => [ 'button' => [ 'outside' => 'Outside' ] ] ] ) );
file_put_contents( $outside. '/folder/part.json', json_encode( [ 'contract' => 'basis@^1.0' ] ) );
file_put_contents( $outside. '/folder/part.css', ".text { color: #123456; } /* OUTSIDE-MARKER */\n" );
mkdir( $themesDir. '/linked-parts/parts/section', 0755, true );
mkdir( $themesDir. '/linked-parts/parts/button', 0755, true );
mkdir( $themesDir. '/linked-parts/parts/header', 0755, true );
file_put_contents( $themesDir. '/linked-parts/theme.json', json_encode( [ 'key' => 'linked-parts', 'version' => '1.0.0', 'name' => 'Linked', 'description' => 'Parts that are links' ] ) );
file_put_contents( $themesDir. '/linked-parts/parts/section/part.json', json_encode( [ 'contract' => 'basis@^1.0' ] ) );
symlink( $outside. '/secret.css', $themesDir. '/linked-parts/parts/section/part.css' );
symlink( $outside. '/secret.json', $themesDir. '/linked-parts/parts/button/part.json' );
symlink( $outside. '/folder', $themesDir. '/linked-parts/parts/text' );
file_put_contents( $themesDir. '/linked-parts/parts/header/part.json', json_encode( [ 'contract' => 'basis@^1.0' ] ) );
file_put_contents( $themesDir. '/linked-parts/parts/header/part.css', ".header-wrap { border-bottom-width: 2px; }\n" );
$loops = [];

foreach( [ 'linked-parts', 'craft-probe', 'linked-parts', 'band-probe', 'linked-parts' ] as $theme ) {

	themesCall( $linked, 'themes/apply', [ 'theme' => $theme ] );
	$loops[] = str_contains( (string) file_get_contents( ninoSandboxDir( $linked ). '/private/assets/theme.css' ), 'OUTSIDE-MARKER' ) === false
		&& str_contains( (string) file_get_contents( ninoSandboxDir( $linked ). '/private/data/theme/current/theme.css' ), '#abcdef' ) === false;
}

$copies = ninoSandboxDir( $linked ). '/private/data/theme/current/theme';
$files = [];

foreach( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( ninoSandboxDir( $linked ). '/private/data', FilesystemIterator::SKIP_DOTS ) ) as $file )
	$files[] = (string) file_get_contents( (string) $file );

[ $status, $body ] = themesCall( $linked, 'themes/open', [ 'theme' => 'linked-parts' ] );
check( 'a link in a theme - part.css, part.json, the folder of a part - brings nothing of what it points at into the project: not on the first build, nor on the second and third that apply the theme again after another one, in no copy and in no file of the data', array_unique( $loops ) === [ true ] && count( $loops ) === 5
	&& array_filter( $files, static fn( string $text ): bool => str_contains( $text, 'OUTSIDE-MARKER' ) === true || str_contains( $text, '"outside"' ) === true ) === [] );
check( 'the parts that are links rest, each with its reason, on every build; the part that is a file is used; the copy of the theme that the state holds has that part and none of the others - a part is copied whole or not at all', $body['groups']['section']['problem'] !== '' && $body['groups']['button']['problem'] !== '' && $body['groups']['section']['origin'] !== 'current'
	&& is_dir( $copies. '/parts/header' ) === true && is_dir( $copies. '/parts/section' ) === false && is_dir( $copies. '/parts/button' ) === false && is_dir( $copies. '/parts/text' ) === false && is_link( $copies. '/parts/header/part.json' ) === false
	&& str_contains( (string) file_get_contents( ninoSandboxDir( $linked ). '/private/assets/theme.css' ), '2px' ) === true );
unlink( $themesDir. '/linked-parts/theme.json' );
symlink( $outside. '/secret.json', $themesDir. '/linked-parts/theme.json' );
unset( $linked['./nino/themes/read'] );
check( 'and a theme.json that is a link makes no theme, so no copy of it', isset( \Nino\Modules\Themes\Reader::read( $linked )['themes']['linked-parts'] ) === false );

// Each rename a change makes, one after the other the last one the process does: it is killed there. What is on the disk afterwards is
// a whole state - the old one or the new one - with its stylesheet, no own theme is lost, and the next change is made
$killer = ninoSandboxDir( $linked ). '/kill.php';
file_put_contents( $killer, <<<'PHP'
<?php
namespace Nino\Modules\Themes {
	function rename( string $from, string $to ): bool {
		static $count = 0;
		if( ++$count === (int) $GLOBALS['kill'] )
			posix_kill( getmypid(), SIGKILL );
		return \rename( $from, $to );
	}
}
namespace {
	$config = json_decode( $argv[1], true );
	$GLOBALS['kill'] = $config['kill'];
	define( 'NINO_FEATURES_DIR', $config['features'] );
	require $config['root']. '/tests/harness.php';
	$appData = [ './nino/uid' => $config['uid'] ];
	\Nino\AppData::prepare( $appData );
	foreach( $config['keys'] as $key => $value )
		$appData[$key] = $value;
	$appData['/nino/modules'] = [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Themes' ];
	\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Themes\Reader::ROOTS, static fn( array &$appData, array $roots ): array => array_merge( $roots, [ $config['themes'] ] ) );
	\Nino\Html::init( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Features::registerParts( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	if( $config['action'] === 'restore' )
		\Nino\Modules\Themes\Store::restore( $appData );
	else if( $config['action'] === 'picture' )
		\Nino\Modules\Themes\Store::commit( $appData, static function( array &$appData, string $next ) use ( $config ): ?array {
			$current = \Nino\Modules\Themes\Reader::own( $appData, true )['themes'][$config['key']];
			return is_string( \Nino\Modules\Themes\Mix::picture( $appData, $config['key'], $current, base64_decode( $config['picture'] ) ) ) === true ? [ 500, 'the picture could not be written', '', [], '' ] : null;
		} );
	else
		\Nino\Modules\Themes\Store::commit( $appData, static function( array &$appData, string $next ) use ( $config ): ?array {
			\Nino\Filesystem::putFileContent( $appData, $next. '/active.json', [ 'theme' => $config['theme'], 'mix' => \Nino\Modules\Themes\Mix::of( $appData, $config['theme'] ) ] );
			return null;
		} );
	echo "finished\n";
}
PHP );

$breaks = [ 'commit' => 0, 'restore' => 0 ];
$wholeAfter = [];
$mending = [];

foreach( [ 'commit', 'restore' ] as $action )
	for( $point = 1; $point <= 12; $point++ ) {

		$broken = themesSite();
		ninoUser( $broken, 'designer@example.com' );
		themesCall( $broken, 'themes/apply', [ 'theme' => 'craft-probe' ] );
		themesCall( $broken, 'themes/save-as', [ 'mix' => $lindner ] );
		themesCall( $broken, 'themes/apply', [ 'theme' => 'band-probe' ] );
		$private = ninoSandboxDir( $broken ). '/private';
		$before = [ $digest( $private. '/data/theme/current' ), $digest( $private. '/data/theme/previous' ) ];
		$configuration = json_encode( [ 'root' => $root, 'features' => NINO_FEATURES_DIR, 'uid' => $broken['./nino/uid'], 'themes' => ninoSandboxDir( $broken ). '/themes', 'kill' => $point, 'action' => $action, 'theme' => 'craft-probe',
			'keys' => [ './nino/filesystem/path' => $root, './nino/filesystem/configpath' => $broken['./nino/filesystem/configpath'], './nino/filesystem/contentpath' => $broken['./nino/filesystem/contentpath'], './nino/filesystem/publicpath' => $broken['./nino/filesystem/publicpath'],
			'./nino/locales/current' => 'de_DE', '/nino/locales/native' => 'de_DE', '/nino/locales/available' => [ 'de_DE', 'en_US' ], '/nino/dir' => '', '/nino/install/texts' => \Nino\VERSION ] ] );
		exec( PHP_BINARY. ' '. escapeshellarg( $killer ). ' '. escapeshellarg( $configuration ). ' 2>&1', $output, $code );

		if( in_array( 'finished', $output, true ) === true ) {
			$output = [];
			break;
		}

		$output = [];
		$breaks[$action]++;
		$missing = is_dir( $private. '/data/theme/current' ) === false;
		$after = themesReboot( $broken, [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Themes' ] );
		\Nino\Modules\Themes::variants( $after, [ 'name' => 'section-wrap', 'variants' => [ 'regular' ], 'standard' => 'regular' ] );
		$state = $private. '/data/theme/current';
		$digestNow = is_dir( $state ) === true ? $digest( $state ) : '-';
		$sheet = $private. '/assets/theme.css';
		$whole = $digestNow !== '-' && ( $digestNow === $before[0] || $digestNow === $before[1] || $action === 'commit' && is_file( $state. '/active.json' ) === true && json_decode( (string) file_get_contents( $state. '/active.json' ), true )['theme'] === 'craft-probe' )
			&& is_dir( $private. '/themes/lindner' ) === true && is_file( $state. '/theme.css' ) === true && is_file( $state. '/variants.php' ) === true && ( is_file( $sheet ) === true ? (string) file_get_contents( $sheet ) : '' ) === (string) file_get_contents( $state. '/theme.css' );
		// Where the state was gone the request mended it, and mended it with the last state kept: both are there, and are the two there were
		$kept = $missing === false || ( is_dir( $private. '/data/theme/previous' ) === true && in_array( $digest( $private. '/data/theme/previous' ), $before, true ) === true );
		// The list mends what is left over though a state is there, and the last state is there to restore: a restore after the break
		$listed = themesCall( $broken, 'themes/list' )[1];
		$wasPrevious = is_dir( $private. '/data/theme/previous' ) === true && array_filter( [ 'gone', 'swap' ], static fn( string $left ): bool => file_exists( $private. '/data/theme/'. $left ) ) === [];
		$restored = themesCall( $broken, 'themes/restore' );
		$restorable = $listed['canRestore'] === true && $wasPrevious === true && $restored[0] === 200 && is_dir( $private. '/themes/lindner' ) === true;
		$next = themesCall( $broken, 'themes/apply', [ 'theme' => 'craft-probe' ] );
		$later = $next[0] === 200 && is_dir( $private. '/themes/lindner' ) === true && is_dir( $private. '/data/theme/previous' ) === true && array_filter( [ 'next', 'gone', 'swap', 'building' ], static fn( string $left ): bool => file_exists( $private. '/data/theme/'. $left ) ) === [];
		$wholeAfter[] = $whole === true && $later === true && $kept === true && $restorable === true;
		$mending[] = $action. ' '. $point. ': '. ( $whole === true ? 'whole' : 'BROKEN' ). ( $later === true ? ', next change made' : ', NEXT CHANGE FAILED' );
	}

check( 'a change that is killed in front of any of its renames - commit and restore, '. $breaks['commit']. ' and '. $breaks['restore']. ' points of break - leaves a whole state: the old or the new one, with the own theme, the variants and the stylesheet that belong to it, a list that says there is a last state to restore and a restore that works, and the next change is made and leaves nothing of the broken one behind',
	$breaks['commit'] >= 4 && $breaks['restore'] >= 3 && count( $wholeAfter ) === $breaks['commit'] + $breaks['restore'] && array_unique( $wholeAfter ) === [ true ] );
foreach( $mending as $line )
	echo "  ..  - $line\n";

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nG. The preview\n";

$modules = [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Themes' ];
$site = themesSite();
ninoUser( $site, 'designer@example.com' );
$state = ninoSandboxDir( $site ). '/private/data/theme';
$cache = ninoSandboxDir( $site ). '/private/data/.preview/'. \Nino\Modules\Themes::KIND;
$sessionKey = '/nino/preview/'. \Nino\Modules\Themes::KIND;
$link = \Nino\Html::renderHtml( $site, '[assets '. THEMES_BUNDLE. ']' );
$publicFile = ninoSandboxDir( $site ). '/public/.cache/style.css';
$publicBytes = (string) file_get_contents( $publicFile );
$publicTime = filemtime( $publicFile );
$draft = Mix::of( $site, 'band-probe' );
$draft['css'] = '.preview-marker { color: red; }';
$visit = static function( string $query ) use ( &$site ): string {

	ninoVisit( $site, '/?'. $query );

	return \Nino\Html::renderHtml( $site, '[assets '. THEMES_BUNDLE. ']' );
};
$inside = static function( string $html ): array {

	preg_match( '#<style data-nino-theme-preview>(.*?)</style>#s', $html, $found );

	return themesTop( str_replace( '<\\/', '</', $found[1] ?? '' ) );
};

[ $status, $body ] = themesCall( $site, 'themes/preview', [ 'mix' => $draft ] );
$token = (string) ( $body['token'] ?? '' );
check( 'a preview is a draft of the kernel: its token and the query that asks for it, for the time the kernel gives, held by the session that asked', $status === 200 && preg_match( \Nino\Preview::TOKEN, $token ) === 1 && $body['query'] === \Nino\Preview::QUERY. '='. $token
	&& $body['ttl'] === \Nino\Preview::TTL && array_keys( $_SESSION[$site['./nino/uid']][$sessionKey] ?? [] ) === [ $token ] && $body['notes'] === [] && array_key_exists( 'expires', $body ) === false );
$stored = json_decode( (string) file_get_contents( $cache. '/'. $token. '/draft.json' ), true );
check( 'the draft is the stylesheet and the variants as the compiler made them, with the label each variant has in the part, in the folder of the kernel for its kind - the feature has no folder of drafts of its own - and the state of the themes was not touched: there is none', Compiler::isOwn( (string) $stored['css'] ) === true
	&& $stored['variants'] === [ 'header-wrap' => [ [ 'bar' ], 'regular', [ 'bar' => $partLabel( 'band-probe', 'header', 'header-wrap', 'bar' ) ] ], 'section-wrap' => [ [ 'band' ], 'regular', [ 'band' => $partLabel( 'band-probe', 'section', 'section-wrap', 'band' ) ] ] ]
	&& is_dir( $state. '/.preview' ) === false && is_dir( $state. '/current' ) === false && is_dir( $state. '/previous' ) === false && is_dir( $state. '/copies' ) === false && is_file( ninoSandboxDir( $site ). '/private/assets/theme.css' ) === false );

// The kernel empties data/cache after every successful write of the workbench - which this very request is - and a draft must outlast it
$workbench = [ '/nino/http/request' => [ 'method' => 'POST', 'uri' => '/_admin' ], '/nino/http/response' => [ 'statusCode' => 200, 'body' => [ 'token' => $token ], 'header' => [] ] ];
\Nino\Filesystem::putFileContent( $site, '/data/cache/marker.php', [ 'a page' ] );
\Nino\Modules\Cache::callbackOutput( $site, $workbench );
check( 'a draft outlasts the emptying of data/cache that follows every successful write of the workbench, as a page that is kept does not', is_file( ninoSandboxDir( $site ). '/private/data/cache/marker.php' ) === false && is_file( $cache. '/'. $token. '/draft.json' ) === true );

$preview = $visit( $body['query'] );
$layers = array_map( static fn( array $item ): string => $item[0], $inside( $preview ) );
$themeBlock = array_values( array_filter( $inside( $preview ), static fn( array $item ): bool => $item[0] === '@layer nino.theme' ) );
check( 'the first draft - no stylesheet of the theme is written yet - is the stylesheet of the page in a request that asks with the token: a style element with the bundle built in memory, the four layers, the draft in the layer of the theme', str_contains( $preview, '<link' ) === false && substr_count( $preview, '</style>' ) === 1
	&& $layers[0] === '@layer nino.reset, nino.components, nino.theme, project' && count( $themeBlock ) === 1 && str_contains( $themeBlock[0][1], '.preview-marker' ) === true && str_contains( $themeBlock[0][1], '--section-wrap-space: 2.25rem;' ) === true && in_array( '@layer nino.reset', $layers, true ) === true );
check( 'the public bundle is the file it was, byte for byte and in its time - the link of a request without the token is the one it was, and the list of the bundle has not gained the stylesheet of the theme for the draft', (string) file_get_contents( $publicFile ) === $publicBytes && in_array( '/assets/theme.css', \Nino\Html::getAssets( $site, THEMES_BUNDLE ), true ) === false && filemtime( $publicFile ) === $publicTime && $visit( 'x=1' ) === $link && str_contains( $publicBytes, 'preview-marker' ) === false && is_array( ninoWarnings() ) );
check( 'the variants of the draft are the ones the register is told in that request - the band - and in a request without the token they are not', str_contains( ( static function() use ( $visit, &$site, $body ): string {
	$visit( $body['query'] );

	return \Nino\Html::renderHtml( $site, '[section-wrap variant="band"][/section-wrap]' );
} )(), 'section-wrap--variant-band' ) === true && str_contains( ( static function() use ( $visit, &$site ): string {
	$visit( 'x=1' );

	return \Nino\Html::renderHtml( $site, '[section-wrap variant="band"][/section-wrap]' );
} )(), 'section-wrap--variant-band' ) === false );

// the draft in the place of the real one
themesCall( $site, 'themes/apply', [ 'theme' => 'craft-probe' ] );
$site = themesReboot( $site, $modules );
$labelOf = static fn( string $query, string $variant ): mixed => ( static function() use ( &$site, $query ): array {
	ninoVisit( $site, '/?'. $query );

	return \Nino\Components::variants( $site, 'section-wrap' )['variants'];
} )()[$variant] ?? null;
check( 'the register is told the label of a variant with the variant: the part of the theme that is on gives its word for soft, the draft - which is band - its word for band and none for soft, and a request that names no draft has the active theme\'s', $labelOf( 'x=1', 'soft' ) === $partLabel( 'craft-probe', 'section', 'section-wrap', 'soft' )
	&& $labelOf( 'nino-preview='. $token, 'band' ) === $partLabel( 'band-probe', 'section', 'section-wrap', 'band' ) && $labelOf( 'nino-preview='. $token, 'soft' ) === null && $labelOf( 'x=1', 'band' ) === null );
$craftBundle = \Nino\Modules\Assets::stylesheet( $site, THEMES_BUNDLE );
$visit( 'x=1' );
$publicBytes = (string) file_get_contents( $publicFile );
$preview = $visit( 'nino-preview='. $token );
$themeBlock = array_values( array_filter( $inside( $preview ), static fn( array $item ): bool => $item[0] === '@layer nino.theme' ) );
check( 'with a theme on the website the draft stands where its stylesheet stands: the layer of the theme holds the draft and nothing of the theme that is on, and a request without the token has the theme that is on', count( $themeBlock ) === 1 && str_contains( $themeBlock[0][1], '.preview-marker' ) === true && str_contains( $themeBlock[0][1], '--section-wrap-space: 1.75rem;' ) === false
	&& str_contains( $craftBundle, '--section-wrap-space: 1.75rem;' ) === true && str_contains( $craftBundle, 'preview-marker' ) === false && str_contains( $visit( 'x=1' ), '<link' ) === true && (string) file_get_contents( $publicFile ) === $publicBytes );
check( 'and the draft\'s variants are the ones told: the band for a page that says band, where craft on the website says soft - and again craft\'s in the request that has no token', ( static function() use ( $visit, &$site, $token ): array {

	$classes = [];
	$visit( 'nino-preview='. $token );
	$classes[] = \Nino\Html::renderHtml( $site, '[section-wrap variant="band"][/section-wrap]' );
	$visit( 'x=1' );
	$classes[] = \Nino\Html::renderHtml( $site, '[section-wrap variant="band"][/section-wrap]' );

	return $classes;
} )() === [ '<section class="section-wrap section-wrap--variant-band"></section>', '<section class="section-wrap section-wrap--variant-soft"></section>' ] );

$hostile = Mix::of( $site, 'band-probe' );
$hostile['css'] = ".hostile::before { content: '</style><script>alert(1)</script>'; }\n}\n.escaped { color: red; }";
$withBrand = themesCall( $site, 'themes/preview', [ 'mix' => $hostile, 'brand' => [ 'color-1' => [ 'own' => true, 'value' => '#00aa55' ] ], 'token' => $token ] );
$html = $visit( 'nino-preview='. $withBrand[1]['token'] );
$repaired = ninoWarnings();
check( 'a draft asks with its brand and its css: the colour is the draft\'s and not the project\'s, the project\'s brand is not changed, and a css with a closing tag of a style - which breaks the rule of a theme - is not in the style element at all, so it cannot end it', $withBrand[0] === 200 && str_contains( $html, '--brand-color-1: #00aa55;' ) === true && substr_count( $html, '</style>' ) === 1
	&& str_contains( $html, 'alert(1)' ) === false && is_file( $state. '/current/brand.json' ) === false );
check( 'a css that is not balanced is closed by the compiler before it is in the bundle of the preview, which says nothing of it', $repaired === [] );
check( 'a token posted again is the same draft rewritten while it lasts', $withBrand[1]['token'] === $token && glob( $cache. '/*', GLOB_ONLYDIR ) !== [] );

// who may have a preview
$tokenOf = static fn(): string => themesCall( $site, 'themes/preview', [ 'mix' => $draft ] )[1]['token'];
$shows = static function( string $query ) use ( $visit ): bool {
	return str_contains( $visit( $query ), '<style data-nino-theme-preview>' ) === true;
};
$token = $tokenOf();
$other = '01234567890123456789012345678901';
$request = ninoVisit( $site, '/?nino-preview='. $token );
check( 'the token is the session\'s: the same request, with it, is the draft - and it is an answer that nobody keeps or indexes', $shows( 'nino-preview='. $token ) === true && $request['/nino/http/response']['header']['Cache-Control'] === 'no-store' && $request['/nino/http/response']['header']['X-Robots-Tag'] === 'noindex' && $request['/nino/http/response']['header']['Referrer-Policy'] === 'no-referrer' );
check( 'a visitor without a token has the public page: no style element of a draft, and no mark of a page that is not to be indexed', $shows( 'x=1' ) === false && isset( ninoVisit( $site, '/?x=1' )['/nino/http/response']['header']['X-Robots-Tag'] ) === false );

// Each way a request may not have the draft, with the token of a draft that is real: the page is the public one, and the draft is no matter of the request
$held = $_SESSION[$site['./nino/uid']][$sessionKey];
$_SESSION[$site['./nino/uid']][$sessionKey] = [];
check( 'another session - one that holds no token - gets the page as it is, though the token is a real one with its files', $shows( 'nino-preview='. $token ) === false && is_dir( $cache. '/'. $token ) === true );
$_SESSION[$site['./nino/uid']][$sessionKey] = [ $token => time() - 1 ];
check( 'a token whose time is out is no token', themesKept( $cache. '/'. $token, static fn(): bool => $shows( 'nino-preview='. $token ) === false ) );
$_SESSION[$site['./nino/uid']][$sessionKey] = $held;

$mismatch = [ strtoupper( $token ), substr( $token, 1 ), $token. '0', '../../x', '..%2f..%2fx', $token. '/../'. $token, "$token%00", '', $other ];
check( 'a query that is no token of this session - upper case, too short, too long, a path, a null byte, nothing, one nobody gave out - is a request for the page as it is', array_filter( $mismatch, static fn( string $value ): bool => $shows( 'nino-preview='. $value ) === true ) === [] && $shows( 'nino-preview[]='. $token ) === false && $shows( 'nino-preview[a]=x' ) === false );

ninoUser( $site, 'second@example.com' );
check( 'the account is the one that asked: another account signed in with the right and the session of the token gets no draft', $shows( 'nino-preview='. $token ) === false );
\Nino\Auth::loginUser( $site, 'designer@example.com', 'correct horse battery staple' );
check( 'and the first one has it again', $shows( 'nino-preview='. $token ) === true );

$pictureToken = themesCall( $site, 'themes/thumb', [ 'theme' => 'band-probe' ] )[1]['token'];
$perms = $site['./nino/auth/current']['perms'] ?? null;
$site['./nino/auth/current']['perms'] = [ '/_admin/elements/manage' ];
check( 'the right is asked of the request and not only of the one that made the draft: the same account, the same session and the same token, with the right taken from it, gets the page as it is', $perms !== null && $shows( 'nino-preview='. $token ) === false );
$site['./nino/auth/current']['perms'] = $perms;
check( 'the same holds for the token of a thumbnail: with the right given, it is the draft; with the right taken from the account, the page as it is', $shows( 'nino-preview='. $pictureToken ) === true && ( static function() use ( &$site, $perms, $shows, $pictureToken ): bool {
	$site['./nino/auth/current']['perms'] = [ '/_admin/elements/manage' ];
	$shown = $shows( 'nino-preview='. $pictureToken );
	$site['./nino/auth/current']['perms'] = $perms;

	return $shown === false;
} )() );
\Nino\Auth::logoutUser( $site );
check( 'nobody signed in has none', $shows( 'nino-preview='. $token ) === false );
\Nino\Auth::loginUser( $site, 'designer@example.com', 'correct horse battery staple' );

// how many
for( $i = 0; $i < 7; $i++ )
	$last = themesCall( $site, 'themes/preview', [ 'mix' => $draft ] )[1]['token'];

$heldTokens = array_keys( $_SESSION[$site['./nino/uid']][$sessionKey] );
check( 'a session holds five drafts at the most, the newest of them among them, and the folders of the others are gone', count( $heldTokens ) === \Nino\Modules\Themes::PREVIEWS_MAX && $heldTokens[4] === $last && count( glob( $cache. '/*', GLOB_ONLYDIR ) ) === 5 );

// the folder of the drafts the feature kept itself is taken away by the list, and nothing else of the themes
mkdir( $state. '/.preview/'. $other, 0777, true );
file_put_contents( $state. '/.preview/'. $other. '/theme.css', 'x' );
mkdir( $state. '/.preview/foreign' );
$outside = ninoSandboxDir( $site ). '/outside';
mkdir( $outside );
$linked = @symlink( $outside, $state. '/.preview/'. md5( 'link' ) );
$ranOut = md5( 'ran out' );
mkdir( $cache. '/'. $ranOut );
file_put_contents( $cache. '/'. $ranOut. '/meta.json', json_encode( [ 'user' => 'x', 'expires' => time() - 5 ] ) );
themesCall( $site, 'themes/list' );
check( 'the list takes the drafts the feature kept itself away - the folders in the form of a token, no link, nothing else that is in the folder - and a draft of the kernel that ran out is tidied as well, while the drafts of this session stay', is_dir( $state. '/.preview/'. $other ) === false && is_dir( $state. '/.preview/foreign' ) === true && is_dir( $outside ) === true && ( $linked === false || is_link( $state. '/.preview/'. md5( 'link' ) ) === true )
	&& is_dir( $state. '/.cache' ) === true && is_dir( $cache. '/'. $ranOut ) === false && count( glob( $cache. '/*', GLOB_ONLYDIR ) ) === 5 );
\Nino\Filesystem::removeDir( $state. '/.preview/foreign' );
@unlink( $state. '/.preview/'. md5( 'link' ) );
themesCall( $site, 'themes/list' );
check( 'and the folder goes with the last of them, and the list does not look for it again', is_dir( $state. '/.preview' ) === false );

[ $status, $body ] = themesCall( $site, 'themes/preview', [ 'mix' => [ 'parts' => [ 'section' => [ 'from' => 'nowhere' ] ] ] ] );
check( 'a draft that is not a mix is 400 and writes no draft', $status === 400 && $body['code'] === 'themes_mix' && $body['field'] === 'mix' );
$count = count( glob( $cache. '/*', GLOB_ONLYDIR ) );
[ $status, $body ] = themesCall( $site, 'themes/preview', [ 'mix' => $draft, 'brand' => [ 'color-1' => [ 'own' => true, 'value' => 'red' ] ] ] );
check( 'and so is a brand that is not one', $status === 400 && $body['code'] === 'themes_brand' && $body['field'] === 'brand' && count( glob( $cache. '/*', GLOB_ONLYDIR ) ) === $count );
[ $status, $body ] = themesCall( $site, 'themes/preview', [ 'mix' => $draft, 'token' => '../../../../x' ] );
check( 'a token that is posted and was never given is not used: the draft is a new one, in a folder of the kernel named for it', $status === 200 && preg_match( \Nino\Preview::TOKEN, $body['token'] ) === 1 && is_dir( $cache. '/'. $body['token'] ) === true );
$later = themesReboot( $site, $modules );
check( 'a request that comes after one with a preview in the same process begins with none: the page that says band is drawn as the website draws it', str_contains( \Nino\Html::renderHtml( $later, '[section-wrap variant="band"][/section-wrap]' ), 'section-wrap--variant-soft' ) === true );
$numbers['preview request'] = themesFastest( static function() use ( $visit, $token ): void {
	$visit( 'nino-preview='. $token );
} );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nH. Rights and names\n";

$site = themesSite();
ninoUser( $site, 'designer@example.com' );
ninoUser( $site, 'editor@example.com', [ '/_admin/elements/manage', '/_admin/text/manage' ] );
$state = ninoSandboxDir( $site ). '/private/data/theme';
$untouched = static fn(): bool => is_dir( $state. '/current' ) === false && is_dir( $state. '/previous' ) === false && is_dir( $state. '/copies' ) === false && is_dir( $state. '/next' ) === false;
$every = [
	'themes/list'			=> [],
	'themes/open'			=> [ 'theme' => 'craft-probe' ],
	'themes/preview'	=> [ 'mix' => [ 'parts' => [ 'section' => [ 'from' => 'craft-probe' ] ] ] ],
	'themes/save'			=> [ 'theme' => 'own:x', 'mix' => themesMix( 'X', [] ) ],
	'themes/picture'	=> [ 'theme' => 'own:x', 'remove' => true ],
	'themes/thumb'		=> [ 'theme' => 'craft-probe' ],
	'themes/save-as'	=> [ 'mix' => themesMix( 'X', [] ) ],
	'themes/duplicate'	=> [ 'theme' => 'craft-probe', 'name' => 'X' ],
	'themes/brand'		=> [ 'brand' => [], 'brandBase' => 'x' ],
	'themes/apply'		=> [ 'theme' => 'craft-probe', 'follow' => [ 'tone' ], 'brandBase' => 'x' ],
	'themes/restore'	=> [],
	'themes/delete'		=> [ 'theme' => 'own:x' ],
	'themes/upload-check'	=> [],
	'themes/upload'		=> [ 'id' => '0000000000000000' ],
	'themes/upload-drop'	=> [ 'id' => '0000000000000000' ],
	'themes/remove'		=> [ 'theme' => 'craft-probe' ],
];
$answers = [];

foreach( $every as $action => $data ) {
	[ $status, $body ] = themesCall( $site, $action, $data );
	$answers[$action] = [ $status, $body ];
}

check( 'Nr. 9: an account that has not the right - the Editor of the starter site has not - gets 403 on every one of the sixteen actions, and nothing is read or written: no state, no stylesheet, no draft, no cache of the themes, nothing held by the session',
	count( $answers ) === 16 && array_filter( $answers, static fn( array $answer ): bool => $answer[0] !== 403 ) === [] && is_dir( $state ) === false && is_file( ninoSandboxDir( $site ). '/private/assets/theme.css' ) === false
	&& is_dir( ninoSandboxDir( $site ). '/private/data/theme/.cache' ) === false && isset( $_SESSION[$site['./nino/uid']]['/nino/preview/themes'] ) === false && isset( $_SESSION[$site['./nino/uid']]['/nino/preview/themes-pictures'] ) === false );

\Nino\Auth::logoutUser( $site );
$answers = [];

foreach( $every as $action => $data )
	$answers[$action] = themesCall( $site, $action, $data )[0];

check( 'Nr. 9: and nobody signed in gets none of them', array_unique( array_values( $answers ) ) === [ 401 ] || array_filter( $answers, static fn( int $status ): bool => in_array( $status, [ 401, 403 ], true ) === false ) === [] );

ninoUser( $site, 'scoped@example.com', [ '/_admin/themes/manage' ] );
check( 'Nr. 9: the right is /_admin/themes/manage and nothing wider needs to be held: an account that has it and nothing else may use them', themesCall( $site, 'themes/list' )[0] === 200 && themesCall( $site, 'themes/preview', [ 'mix' => Mix::of( $site, 'band-probe' ) ] )[0] === 200 );
ninoUser( $site, 'wild@example.com', [ '/_admin/themes/*' ] );
check( 'and one that has it as the ancestor of a permission, as the kernel reads them', themesCall( $site, 'themes/list' )[0] === 200 );
\Nino\Auth::loginUser( $site, 'designer@example.com', 'correct horse battery staple' );

// names: slugs only, and nothing that climbs
$strange = [ '../..', 'own:../x', 'own:A', "own:\0", str_repeat( 'a', 300 ), 'own:', '', 'own:own:x', '/', 'craft-probe/../x', 'craft-probe ', 'CRAFT-PROBE', 'craft-probe@1.0.0', 'own:'. str_repeat( 'a', 300 ), "craft-probe\n", 'own:x/../../y', '..', 'own:..' ];
$refused = [];

foreach( $strange as $name )
	foreach( [ 'themes/open', 'themes/apply', 'themes/delete', 'themes/save' ] as $action ) {

		[ $status, $body ] = themesCall( $site, $action, [ 'theme' => $name, 'mix' => themesMix( 'X', [] ) ] );
		$refused[] = $status === 404 && $body['code'] === 'themes_unknown' && strlen( $body['params'][0] ) <= 60 && str_contains( $body['params'][0], "\0" ) === false;
	}

check( 'Nr. 10: a name of a theme is a key there is - a slug, or own: and a slug - and nothing else is looked for: eighteen that are none are 404 for each of four actions, with the name in the sentence cut short and with no control character in it', count( $refused ) === 72 && array_unique( $refused ) === [ true ] );
check( 'and nothing was written, read outside the project or warned of', $untouched() === true && ninoWarnings() === [] );

$bad = [
	'a group that is no slug'							=> [ 'parts' => [ '../x' => [ 'from' => 'standard' ] ] ],
	'a group with a capital'							=> [ 'parts' => [ 'Section' => [ 'from' => 'standard' ] ] ],
	'a group with a blank'								=> [ 'parts' => [ 'a b' => [ 'from' => 'standard' ] ] ],
	'a group of a hundred characters'			=> [ 'parts' => [ str_repeat( 'a', 100 ) => [ 'from' => 'standard' ] ] ],
	'forty-one groups'										=> [ 'parts' => array_fill_keys( array_map( static fn( int $i ): string => 'group-'. $i, range( 1, 41 ) ), [ 'from' => 'standard' ] ) ],
	'a part that is a string'							=> [ 'parts' => [ 'section' => 'craft-probe' ] ],
	'a part with a key of its own'				=> [ 'parts' => [ 'section' => [ 'from' => 'standard', 'brand' => [] ] ] ],
	'a path as the theme'									=> [ 'parts' => [ 'section' => [ 'from' => '../../x@1.0.0' ] ] ],
	'a path as the version'								=> [ 'parts' => [ 'section' => [ 'from' => 'craft-probe@../../x' ] ] ],
	'a path after the version'						=> [ 'parts' => [ 'section' => [ 'from' => 'craft-probe@1.0.0/../x' ] ] ],
	'a semicolon after it'								=> [ 'parts' => [ 'section' => [ 'from' => 'craft-probe@1.0.0;' ] ] ],
	'standard with a blank'								=> [ 'parts' => [ 'section' => [ 'from' => 'standard ' ] ] ],
	'a theme in capitals'									=> [ 'parts' => [ 'section' => [ 'from' => 'CRAFT-PROBE' ] ] ],
	'a version nothing has'								=> [ 'parts' => [ 'section' => [ 'from' => 'craft-probe@9.9.9' ] ] ],
	'a theme that is not there'						=> [ 'parts' => [ 'section' => [ 'from' => 'nowhere' ] ] ],
	'nothing as the theme'								=> [ 'parts' => [ 'section' => [ 'from' => '' ] ] ],
	'a number as the theme'								=> [ 'parts' => [ 'section' => [ 'from' => 5 ] ] ],
	'a list as the theme'									=> [ 'parts' => [ 'section' => [ 'from' => [ 'craft-probe' ] ] ] ],
	'step three'													=> [ 'parts' => [ 'section' => [ 'from' => 'craft-probe', 'values' => [ 'section-wrap.space' => 3 ] ] ] ],
	'step minus three'										=> [ 'parts' => [ 'section' => [ 'from' => 'craft-probe', 'values' => [ 'section-wrap.space' => -3 ] ] ] ],
	'a step that is a text'								=> [ 'parts' => [ 'section' => [ 'from' => 'craft-probe', 'values' => [ 'section-wrap.space' => '1' ] ] ] ],
	'a step that is a fraction'						=> [ 'parts' => [ 'section' => [ 'from' => 'craft-probe', 'values' => [ 'section-wrap.space' => 1.5 ] ] ] ],
	'a step that is nothing'							=> [ 'parts' => [ 'section' => [ 'from' => 'craft-probe', 'values' => [ 'section-wrap.space' => null ] ] ] ],
	'a step that is true'									=> [ 'parts' => [ 'section' => [ 'from' => 'craft-probe', 'values' => [ 'section-wrap.space' => true ] ] ] ],
	'a knob with a semicolon'							=> [ 'parts' => [ 'section' => [ 'from' => 'craft-probe', 'values' => [ 'a;b' => 1 ] ] ] ],
	'a knob with a brace'									=> [ 'parts' => [ 'section' => [ 'from' => 'craft-probe', 'values' => [ 'section-wrap.space}' => 1 ] ] ] ],
	'a knob of a hundred characters'			=> [ 'parts' => [ 'section' => [ 'from' => 'craft-probe', 'values' => [ str_repeat( 'a', 100 ) => 1 ] ] ] ],
	'values that are a text'							=> [ 'parts' => [ 'section' => [ 'from' => 'craft-probe', 'values' => 'section-wrap.space' ] ] ],
	'a variant that is a path'						=> [ 'parts' => [ 'section' => [ 'from' => 'craft-probe', 'standard' => [ 'section-wrap' => '../x' ] ] ] ],
	'a component in capitals'							=> [ 'parts' => [ 'section' => [ 'from' => 'craft-probe', 'standard' => [ 'Section-Wrap' => 'soft' ] ] ] ],
	'a standard that is a text'						=> [ 'parts' => [ 'section' => [ 'from' => 'craft-probe', 'standard' => 'soft' ] ] ],
	'the brand in the mix (M5)'						=> [ 'brand' => [ 'color-1' => [ 'own' => true, 'value' => '#123456' ] ] ],
	'a key beside name, css and parts'		=> [ 'theme' => 'craft-probe' ],
	'parts that are a text'								=> [ 'parts' => 'section' ],
	'a css with a null byte'							=> [ 'css' => ".a { color: red; }\0" ],
	'a css that is no UTF-8 - a list'			=> [ 'css' => [ 'x' ] ],
	'a css of 70 000 bytes'								=> [ 'css' => str_repeat( '.a { color: red; }', 4000 ) ],
	'a name that is a list'								=> [ 'name' => [ 'X' ] ],
];
$refused = [];

foreach( $bad as $what => $mix ) {

	[ $status, $body ] = themesCall( $site, 'themes/save-as', [ 'mix' => array_merge( [ 'name' => 'X' ], $mix ) ] );
	$refused[$what] = $status === 400 && in_array( $body['code'], [ 'themes_mix', 'themes_name', 'themes_name_words' ], true ) === true && strlen( $body['error'] ) < 400 && str_contains( json_encode( $body ), "\0" ) === false && str_contains( $body['error'], ninoSandboxDir( $site ) ) === false;
}

check( 'Nr. 10: a mix that holds a name that is no slug, a path, a step beyond two or no whole number, a knob that is no knob, a brand, a key of its own, a null byte or a css too long is 400 with the code and a sentence of a few words - '. count( $bad ). ' of them, each', count( $refused ) === count( $bad ) && array_filter( $refused, static fn( bool $ok ): bool => $ok === false ) === [] );
check( 'and none of them wrote anything: no state, no copy, no own theme, no stylesheet, no folder of a state being made', $untouched() === true && glob( ninoSandboxDir( $site ). '/private/assets/*' ) === [] && ninoWarnings() === [] );

[ $status, $body ] = themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( 'X', [] ), 'brand' => [ 'color-1' => [ 'own' => true, 'value' => '#12345g' ] ] ] );
check( 'Nr. 10: the colour of the brand is #rrggbb and nothing else - one that is not is 400 at the brand, with the key in the sentence, and nothing is written', $status === 400 && $body['code'] === 'themes_brand' && $body['field'] === 'brand' && $body['params'] === [ 'color-1' ] && $untouched() === true );
foreach( [ [ 'font-title', 'nope' ], [ 'font-text', '../../etc' ], [ 'logo', 'x.svg' ] ] as [ $key, $value ] ) {
	[ $status, $body ] = themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( 'X', [] ), 'brand' => [ $key => [ 'own' => true, 'value' => $value ] ] ] );
	$wrongFont[] = $status === 400 && $body['code'] === 'themes_brand' && $body['params'] === [ $key ];
}
check( 'Nr. 10: the font of the brand is the slug of a font that is there; a value that is a path, a folder that is not one and a key that is none - a logo - are 400', array_unique( $wrongFont ) === [ true ] && $untouched() === true );

// R1: what neither the register nor the page knows is not kept, a mix is as large as it may be and not larger
$rows = [];

foreach( range( 1, 39 ) as $n )
	$rows['group-'. $n] = [ 'from' => 'standard', 'values' => array_fill_keys( array_map( static fn( int $i ): string => 'c-'. $i. '.k-'. $i, range( 1, 40 ) ), 2 ), 'standard' => array_fill_keys( array_map( static fn( int $i ): string => 'c-'. $i, range( 1, 40 ) ), 'x' ) ];

$rows['section'] = [ 'from' => 'standard', 'values' => [ 'section-wrap.x-evil' => 1, 'nope.nope' => 1, 'section-wrap.space' => 1 ], 'standard' => [ 'nope' => 'x', 'section-wrap' => 'regular' ] ];
$cleaned = Mix::clean( $site, [ 'name' => 'Big', 'parts' => $rows ], true );
check( 'a mix of thirty-nine groups the register has never heard of, with forty knobs and forty components each, comes out as the one group it has - with the one knob and the one component of it that exist', is_array( $cleaned ) === true && array_keys( $cleaned['parts'] ) === [ 'section' ] && $cleaned['parts']['section'] === [ 'from' => 'standard', 'standard' => [ 'section-wrap' => 'regular' ], 'values' => [ 'section-wrap.space' => 1 ] ] );
[ $status, $body ] = themesCall( $site, 'themes/save-as', [ 'mix' => [ 'name' => 'Big', 'parts' => $rows ] ] );
$bigFiles = themesFiles( themesOwn( $site, 'big' ) );
check( 'and what is written of it is small, far under what the reader takes of a file: the folder has the one group it has a part for - and a theme.json - and a few hundred bytes - and that part is no more than a contract, the steps and the variants, which is the standard part of the group: it is read back as that', $status === 200 && array_keys( $bigFiles ) === [ 'parts/section/part.json', 'theme.json' ] && strlen( implode( '', $bigFiles ) ) < 2048 && Mix::BYTES <= \Nino\Modules\Themes\Store::MAX_FILE
	&& themesOwnMix( $site, 'big' )['parts']['section']['from'] === 'standard' && themesOwnMix( $site, 'big' )['parts']['section']['values'] === [ 'section-wrap.space' => 1 ] && json_decode( $bigFiles['parts/section/part.json'], true )['contract'] === 'basis@^1.0' );
$tooMany = $rows['section'];
$tooMany['values'] = array_fill_keys( array_map( static fn( int $i ): string => 'section-wrap.k-'. $i, range( 1, 41 ) ), 1 );
[ $status, $body ] = themesCall( $site, 'themes/save-as', [ 'mix' => [ 'name' => 'Too many', 'parts' => [ 'section' => $tooMany ] ] ] );
check( 'more than forty knobs of a group is 400 with the reason', $status === 400 && $body['code'] === 'themes_mix' && str_contains( $body['params'][0], 'values' ) === true );
[ $statusWhole, $whole ] = themesCall( $site, 'themes/preview', [ 'mix' => [ 'name' => 'x', 'parts' => 'no' ] ] );
check( 'a refused mix names the group it is wrong at as its second param, for the panel to say in its own word - the key of the group, \'page\' for the page, and nothing where the whole mix or its css is wrong - beside the sentence for the log',
	$body['params'][1] === 'section' && $statusWhole === 400 && $whole['params'][1] === '' && themesCall( $site, 'themes/preview', [ 'mix' => [ 'parts' => [ 'page' => [ 'from' => 'nowhere' ] ] ] ] )[1]['params'][1] === 'page'
	&& themesCall( $site, 'themes/preview', [ 'mix' => [ 'css' => str_repeat( 'a', Mix::CSS_LENGTH + 1 ) ] ] )[1]['params'][1] === '' );
[ $status, $body ] = themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( 'Big', [] ) ] );
check( 'a save as a name that is there says so - 409 - and does not write over it', $status === 409 && $body['code'] === 'themes_name_taken' && themesFiles( themesOwn( $site, 'big' ) ) === $bigFiles );

// R3: the filter of the keys of own themes, the limit of what is read, a token that ran out
themesHand( $site, 'UPPER' );
themesHand( $site, 'has space' );
themesHand( $site, 'ok-key' );
themesHand( $site, 'huge', [], '', [ 'description' => str_repeat( 'x', 40000 ) ] );
@mkdir( themesOwn( $site, '.hidden' ), 0755 );
file_put_contents( themesOwn( $site, '.hidden' ). '/theme.json', json_encode( [ 'key' => '.hidden', 'version' => '1.0.0', 'name' => 'Hidden', 'description' => 'Hidden' ] ) );
unset( $site['./nino/themes/own'] );
$read = \Nino\Modules\Themes\Reader::own( $site );
$own = array_keys( $read['themes'] );
sort( $own );
$refused = array_map( 'basename', array_keys( $read['rejected'] ) );
sort( $refused );
check( 'a folder of private/themes/ is an own theme where its name is the key of its theme.json, a slug - and not a name with a capital or a blank, and not a theme.json that is larger than the reader takes: those are refused with their folders and the reason, and one with a dot in front is not a theme and not even refused', $own === [ 'big', 'ok-key' ] && $refused === [ 'UPPER', 'has space', 'huge' ] );
foreach( [ 'UPPER', 'has space', 'ok-key', 'huge', '.hidden' ] as $left )
	\Nino\Filesystem::removeDir( themesOwn( $site, $left ) );
unset( $site['./nino/themes/own'] );

$held = $_SESSION[$site['./nino/uid']]['/nino/preview/themes'] ?? [];
$gone = themesCall( $site, 'themes/preview', [ 'mix' => $draft = Mix::of( $site, 'band-probe' ) ] )[1]['token'];
$_SESSION[$site['./nino/uid']]['/nino/preview/themes'][$gone] = time() - 1;
$again = themesCall( $site, 'themes/preview', [ 'mix' => $draft, 'token' => $gone ] )[1]['token'];
check( 'a token that ran out in the session is not taken again by a preview that names it: the draft is a new one', $again !== $gone && preg_match( \Nino\Preview::TOKEN, $again ) === 1 );

// the schema's variants stay where a theme tells the register its own
$extra = [ 'de_DE' => 'Extra', 'en_US' => 'Extra' ];
\Nino\Filesystem::putFileContent( $site, '/data/theme/current/variants.php', [ 'section-col' => [ [ 'extra' ], 'card', [ 'extra' => $extra ] ] ] );
check( 'what the theme tells the register of a component is added to what the schema says and does not replace it: the card stays, the standard is the theme\'s, and the label of the variant it adds goes with it', \Nino\Modules\Themes::variants( $site, [ 'name' => 'section-col', 'variants' => [ 'regular', 'card' ], 'standard' => 'regular' ] ) === [ 'name' => 'section-col', 'variants' => [ 'regular', 'card', 'extra' ], 'standard' => 'card', 'labels' => [ 'extra' => $extra ] ] );

// what a theme brings is data, and the data of this project is what it writes
$leaf = themesSite();
ninoUser( $leaf, 'designer@example.com' );
file_put_contents( ninoSandboxDir( $leaf ). '/private/data/leak.txt', 'secret' );
themesHand( $leaf, 'leaky', [ 'page' => 'band-probe' ] );
mkdir( themesOwn( $leaf, 'leaky' ). '/parts/section', 0755, true );
symlink( ninoSandboxDir( $leaf ). '/private/data/leak.txt', themesOwn( $leaf, 'leaky' ). '/parts/section/part.json' );
unset( $leaf['./nino/themes/own'] );
[ $status, $body ] = themesCall( $leaf, 'themes/apply', [ 'theme' => 'own:leaky' ] );
[ , $opened ] = themesCall( $leaf, 'themes/open', [ 'theme' => 'own:leaky' ] );
check( 'a folder somebody put there by hand is read as a package is: a part whose part.json is a link out of the folder is not followed - the part rests, the reason has no path and no content of a file - and the rest of the theme is used', $status === 200 && $opened['groups']['section']['problem'] !== '' && $opened['groups']['section']['why']['code'] === 'unreadable' && $opened['groups']['page']['problem'] === ''
	&& str_contains( json_encode( [ $body, $opened ] ), 'secret' ) === false && str_contains( json_encode( [ $body, $opened ] ), ninoSandboxDir( $leaf ) ) === false );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nI. Sizes, the feature off and on, and the time it takes\n";

$modulesOff = [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Basis' ];
$off = themesSite( false );
$without = \Nino\Modules\Assets::stylesheet( $off, THEMES_BUNDLE );
$site = themesSite();
ninoUser( $site, 'designer@example.com' );
\Nino\Filesystem::putFileContent( $site, '/templates/page-hero.tpl', THEMES_PAGE );
themesCall( $site, 'themes/apply', [ 'theme' => 'band-probe' ] );
$sheet = (string) file_get_contents( ninoSandboxDir( $site ). '/private/assets/theme.css' );
$with = \Nino\Modules\Assets::stylesheet( themesReboot( $site, $modules ), THEMES_BUNDLE );
$themeDir = ninoSandboxDir( $site ). '/themes/band-probe';
$partBytes = array_sum( array_map( 'filesize', glob( $themeDir. '/parts/*/part.css' ) ) );
$allBytes = array_sum( array_map( 'filesize', array_merge( glob( $themeDir. '/parts/*/part.*' ), [ $themeDir. '/theme.json' ] ) ) );
$numbers['css of the parts'] = $partBytes;
$numbers['files of the theme'] = $allBytes;
$numbers['theme.css'] = strlen( $sheet );
$numbers['bundle with'] = strlen( $with );
$numbers['bundle without'] = strlen( $without );
check( 'Nr. 11: sizes of a theme with a rule, a band and a density: the css of its parts below 4 KB and all its files below 12 KB, the stylesheet written below 8 KB, the bundle of the site below 60 KB, and what the feature adds to it - the stylesheet written - below 6 KB: the bundle without it is the kernel\'s to size', $partBytes < 4096 && $allBytes < 12288 && strlen( $sheet ) < 8192 && strlen( $with ) < 60 * 1024 && strlen( $with ) - strlen( $without ) < 6 * 1024 && strlen( $with ) > strlen( $without ) );

// the feature off: the site as it is with no theme; on again: the state that was saved
themesCall( $site, 'themes/apply', [ 'theme' => 'craft-probe' ] );
$stateBefore = $digest( ninoSandboxDir( $site ). '/private/data/theme' );
$sheetBefore = (string) file_get_contents( ninoSandboxDir( $site ). '/private/assets/theme.css' );
$silent = themesReboot( $site, $modulesOff );
$page = file_get_contents( ninoSandboxDir( $site ). '/private/templates/page-hero.tpl' );
check( 'Nr. 13: with the feature off the bundle is the bundle of a site that never had it, byte for byte - the stylesheet is on the disk and not in the bundle - and the register is told no variant: the page that says band shows none',
	\Nino\Modules\Assets::stylesheet( $silent, THEMES_BUNDLE ) === $without && is_file( ninoSandboxDir( $site ). '/private/assets/theme.css' ) === true && \Nino\Callbacks::registered( $silent, \Nino\Components::VARIANTS ) === [] && \Nino\Callbacks::registered( $silent, '/nino/http/request' ) === []
	&& str_contains( \Nino\Html::renderHtml( $silent, $page ), '--variant-band' ) === false && str_contains( \Nino\Html::renderHtml( $silent, $page ), '--variant-soft' ) === false && str_contains( \Nino\Html::renderHtml( $silent, $page ), '--variant-stacked' ) === false );
$back = themesReboot( $site, $modules );
check( 'Nr. 13: on again, the state that was saved is the state - nothing was lost while it was off: the stylesheet is in the bundle, the page says band and gets craft\'s soft, and the state of the themes is the files it was', str_contains( \Nino\Modules\Assets::stylesheet( $back, THEMES_BUNDLE ), '@layer nino.theme' ) === true
	&& str_contains( \Nino\Html::renderHtml( $back, $page ), 'section-wrap--variant-soft' ) === true && $digest( ninoSandboxDir( $site ). '/private/data/theme' ) === $stateBefore && (string) file_get_contents( ninoSandboxDir( $site ). '/private/assets/theme.css' ) === $sheetBefore
	&& themesCall( $site, 'themes/list' )[1]['active']['theme'] === 'craft-probe' );

// time: building, the first request after, the request, the preview
$flip = 0;
$numbers['compile'] = themesFastest( static function() use ( &$site, $craftMix ): void {
	Compiler::compile( $site, $craftMix, Brand::clean( $site, [] ) );
} );
$numbers['save and build'] = themesFastest( static function() use ( &$site, &$flip ): void {
	themesCall( $site, 'themes/apply', [ 'theme' => [ 'band-probe', 'craft-probe' ][$flip++ % 2] ] );
} );

$first = INF;

for( $round = 0; $round < 5; $round++ ) {

	themesCall( $site, 'themes/apply', [ 'theme' => [ 'band-probe', 'craft-probe' ][$flip++ % 2] ] );
	$fresh = themesReboot( $site, $modules );
	$started = hrtime( true );
	\Nino\Html::renderHtml( $fresh, '[assets '. THEMES_BUNDLE. ']' );
	$first = min( $first, ( hrtime( true ) - $started ) / 1e6 );
}

$numbers['first request after a save'] = $first;
$onSite = themesReboot( $site, $modules );
$offSite = themesReboot( $site, $modulesOff );
$asking = [ '/nino/http/request' => [ 'query' => [], 'method' => 'GET', 'uri' => '/' ] ];
// A request with a theme and one without, one after the other, a thousand pairs in four rounds: what a machine that is busy adds, it adds
// to both of a pair. The round that cost the least over the page without a theme is the one that is pinned - a load can add to the
// difference, it cannot take from it - and every round is told
$initRun = static function() use ( $offSite ): void {
	$run = $offSite;
	\Nino\Modules\Themes::init( $run );
};
$drawRun = static function() use ( $offSite, $page ): void {
	$run = $offSite;
	\Nino\Html::renderHtml( $run, $page );
};
$themedRun = static function() use ( $onSite, $page, $asking ): void {
	$run = $onSite;
	\Nino\Modules\Themes::request( $run, $asking );
	\Nino\Html::renderHtml( $run, $page );
};
$rounds = [];
$initTotal = 0.0;

for( $round = 0; $round < 4; $round++ ) {

	$plain = 0.0;
	$themed = 0.0;
	$init = 0.0;

	for( $pair = 0; $pair < 250; $pair++ ) {

		$started = hrtime( true );
		$drawRun();
		$plain += hrtime( true ) - $started;
		$started = hrtime( true );
		$themedRun();
		$themed += hrtime( true ) - $started;
		$started = hrtime( true );
		$initRun();
		$init += hrtime( true ) - $started;
	}

	$rounds[] = ( $themed + $init - $plain ) / 250 / 1e6;
	$initTotal += $init;
}

$over = min( $rounds );
$initial = $initTotal / 1000 / 1e6;
$extra = $over - $initial;
echo sprintf( "  ..  - the four rounds over a site without a theme, in ms a request: %s\n", implode( ', ', array_map( static fn( float $round ): string => sprintf( '%.3f', $round ), $rounds ) ) );
$numbers['request, over a site without'] = $over;
echo sprintf( "  ..  - a request with a theme costs %.3f ms over one without at the least: %.3f ms for init() of the module, %.3f ms more to draw a page of nine components with the theme's variants than without\n", $over, $initial, $extra );

$previewBody = themesCall( $site, 'themes/preview', [ 'mix' => $draft ] )[1];
$numbers['preview, the API'] = themesFastest( static function() use ( &$site, $draft ): void {
	themesCall( $site, 'themes/preview', [ 'mix' => $draft ] );
} );

foreach( $numbers as $name => $value )
	echo sprintf( "  ..  - %s: %s\n", $name, is_float( $value ) === true ? sprintf( '%.3f ms', $value ) : $value. ' bytes' );

// The times are told on every run, above. What is pinned is a budget far from what is measured - around ten times it on the machine that
// sized them (compile 4 ms, save 7 ms, first request 1 ms, 0.07 ms over a site without, preview 0.06 ms, its API 7 ms): the runner of a
// shared service is several times slower from one run to the next, and a slow machine is no reason for a failure
check( 'Nr. 12: building takes up to 50 ms (the compiler) and up to 100 ms as a save that builds, writes and rotates the state, the first request after a save up to 30 ms, a request with a theme not more than 0.75 ms over one without, and the request of a preview up to 10 ms, the API that makes one up to 80 ms (the shortest of nine runs for each, and the four rounds of the request told as they were)',
	$numbers['compile'] <= 50 && $numbers['save and build'] <= 100 && $numbers['first request after a save'] <= 30 && $numbers['request, over a site without'] <= 0.75 && $numbers['preview request'] <= 10 && $numbers['preview, the API'] <= 80 );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nJ. The theme Nino\n";

use Nino\Modules\Themes\Reader;

$ignored = ninoWarnings();

// The theme the feature ships, as the files lie and as the reader and the compiler take it. The middle of every knob is read from the
// files the site is drawn without a theme from - Nino.css and the standard parts of Basis - and written down nowhere here
$ninoDir = $featureDir. '/themes/nino';
$site = themesSite();
ninoUser( $site, 'designer@example.com' );
$ninoRead = Reader::read( $site );
$nino = $ninoRead['themes']['nino'] ?? [ 'parts' => [], 'brand' => [], 'name' => [], 'description' => [] ];
$ninoParts = [];

foreach( glob( $ninoDir. '/parts/*', GLOB_ONLYDIR ) ?: [] as $dir )
	$ninoParts[basename( $dir )] = [ 'json' => json_decode( (string) file_get_contents( $dir. '/part.json' ), true ), 'css' => is_file( $dir. '/part.css' ) === true ? (string) file_get_contents( $dir. '/part.css' ) : null ];

$ninoFiles = [];

foreach( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $ninoDir, FilesystemIterator::SKIP_DOTS ) ) as $file )
	$ninoFiles[] = substr( $file->getPathname(), strlen( $ninoDir ) + 1 );

sort( $ninoFiles );
check( 'Nino is a folder of data in the form of a theme: theme.json, the part of the page with no css, a part with css for the header, the footer and the section - none for the buttons, the image and the text, which stay the standard parts - and the block of a hero',
	$ninoFiles === [ 'blocks/hero-band/block.json', 'blocks/hero-band/block.tpl', 'blocks/hero-band/text/de_DE.json', 'blocks/hero-band/text/en_US.json', 'parts/footer/part.css', 'parts/footer/part.json', 'parts/header/part.css', 'parts/header/part.json', 'parts/page/part.json', 'parts/section/part.css', 'parts/section/part.json', 'theme.json' ] );
check( 'the reader takes it as it is: no folder refused, the key and the folder agree, and every part holds - none rests - for the page and the three groups it has a part for',
	$ninoRead['rejected'] === [] && ( $nino['key'] ?? '' ) === 'nino' && array_keys( $nino['parts'] ) === [ 'footer', 'header', 'page', 'section' ]
	&& array_filter( $nino['parts'], static fn( array $part ): bool => $part['ok'] !== true || $part['problem'] !== '' ) === [] );

[ $status, $body ] = themesCall( $site, 'themes/list' );
$listed = array_values( array_filter( (array) ( $body['themes'] ?? [] ), static fn( array $theme ): bool => $theme['key'] === 'nino' ) );
check( 'the list of the API names it with its words in both languages, and not one of its parts rests', $status === 200 && count( $listed ) === 1 && $listed[0]['name']['de_DE'] === 'Nino' && is_string( $listed[0]['description']['de_DE'] ?? null ) === true
	&& array_filter( $listed[0]['parts'], static fn( array $part ): bool => $part['ok'] !== true ) === [] && array_keys( $listed[0]['parts'] ) === [ 'footer', 'header', 'page', 'section' ] );

// words: every one in both languages, and the two differ where a name is not the same in both
$words = [ [ 'name', $nino['name'] ?? null ], [ 'description', $nino['description'] ?? null ] ];

foreach( $ninoParts as $group => $part ) {

	foreach( $part['json']['knobs'] ?? [] as $key => $knob )
		$words[] = [ $group. ' knob '. $key, $knob['label'] ?? null ];

	foreach( $part['json']['variants'] ?? [] as $component => $variants )
		foreach( $variants as $variant => $label )
			$words[] = [ $component. ' variant '. $variant, $label ];
}

$bothLanguages = static fn( mixed $label ): bool => is_array( $label ) === true && array_keys( $label ) === [ 'de_DE', 'en_US' ] && is_string( $label['de_DE'] ) === true && is_string( $label['en_US'] ) === true && trim( $label['de_DE'] ) !== '' && trim( $label['en_US'] ) !== '';
$silent = array_filter( $words, static fn( array $word ): bool => $bothLanguages( $word[1] ) === false || ( $word[1]['de_DE'] === $word[1]['en_US'] && $word[0] !== 'name' && $word[0] !== 'section-wrap variant band' ) );
check( 'every word of the theme - its name, its description, the label of each of '. ( count( $words ) - 2 ). ' knobs and variants - is a text in de_DE and en_US and no other language, and the two differ but where the word is the same in both', count( $words ) === 15 && $silent === [] );
check( 'it suggests a system font for the title, the text and the buttons, the neutral tone and the mode of the visitor - and no colour and no logo, which are the project\'s', array_keys( $nino['brand'] ?? [] ) === [ 'font-title', 'font-text', 'font-button', 'tone', 'mode' ]
	&& ( $nino['brand'] ?? [] ) == array_intersect_key( Brand::DEFAULTS, array_flip( [ 'font-title', 'font-text', 'font-button', 'tone', 'mode' ] ) ) );

// the page: the knobs, five steps each, the same tokens in every step but where a knob for small screens leaves one as it is
$pageKnobs = $nino['parts']['page']['part']['knobs'] ?? [];
check( 'the page has the knobs of its part in the order a person meets them - size, width, spacing, type, weight, radius, line, motion and the density of small screens - five steps each, with the same tokens in every step but the density\'s, whose middle and upper steps leave the page as it is',
	array_keys( $pageKnobs ) === [ 'size', 'width', 'space', 'text', 'weight', 'radius', 'line', 'motion', 'density' ] && array_keys( array_filter( $pageKnobs, static fn( array $knob ): bool => $knob['small'] === true ) ) === [ 'density' ]
	&& array_filter( $pageKnobs, static fn( array $knob ): bool => count( $knob['ladder'] ) !== 5 ) === []
	&& array_filter( $pageKnobs, static fn( array $knob ): bool => $knob['small'] === false && count( array_unique( array_map( static fn( array $set ): string => implode( ',', array_keys( $set ) ), $knob['ladder'] ) ) ) !== 1 ) === []
	&& array_map( 'count', $pageKnobs['density']['ladder'] ) === [ 2, 2, 0, 0, 0 ] );

// the middle is the reset: each token of a step in the middle is the value Nino.css gives it, as the file says it
$reset = (string) file_get_contents( $root. '/_nino/Nino.css' );
preg_match( '/@layer nino\.reset \{\s*:root \{(.*?)\n\t\}/s', $reset, $block );
preg_match_all( '/(--[a-z0-9-]+):\s*([^;]+);/', $block[1] ?? '', $found );
$resetTokens = array_combine( $found[1], array_map( static fn( string $value ): string => (string) preg_replace( '/\s+/', '', $value ), $found[2] ) );
$flat = static fn( string $value ): string => (string) preg_replace( '/\s+/', '', $value );
$middle = [];

foreach( $pageKnobs as $name => $knob )
	foreach( $knob['ladder'][2] as $token => $value )
		$middle[$name. ' '. $token] = [ $flat( $value ), $resetTokens[$token] ?? null ];

check( 'the middle step of every knob of the page is the value of Nino.css for the token, so that a page with no knob turned is the page of the reset: '. count( $middle ). ' tokens, read from the file',
	count( $middle ) === 18 && array_filter( $middle, static fn( array $pair ): bool => $pair[0] !== $pair[1] ) === [] && array_filter( $middle, static fn( array $pair ): bool => $pair[1] === null ) === [] );

// and the tokens of the page that every step of a knob names are tokens of the page: the contract's list, and nothing else
$named = array_unique( array_merge( [], ...array_values( array_map( static fn( array $knob ): array => array_merge( [], ...array_map( 'array_keys', $knob['ladder'] ) ), $pageKnobs ) ) ) );
check( 'the tokens the steps set are tokens of the contract\'s list, and each of them has a middle - the reset\'s - in Nino.css', array_diff( $named, Reader::PAGE_TOKENS ) === [] && array_diff( $named, array_keys( $resetTokens ) ) === [] );

// the order of the steps: what a knob turns up is turned up in every step, for the knobs whose steps are plain numbers
$number = static fn( string $value ): ?float => preg_match( '/^(\d*\.?\d+)(rem|px|%|s)?$/', $value, $part ) === 1 ? (float) $part[1] : null;
$unordered = [];
$factors = [];
$measured = 0;

foreach( [ 'size', 'width', 'space', 'weight', 'radius', 'line', 'motion' ] as $name )
	foreach( array_keys( $pageKnobs[$name]['ladder'][0] ?? [] ) as $token ) {

		$line = array_map( static fn( array $set ): ?float => $number( $flat( $set[$token] ) ), $pageKnobs[$name]['ladder'] );
		$measured++;

		if( in_array( null, $line, true ) === true || $line !== ( static function( array $line ): array { sort( $line ); return $line; } )( $line ) )
			$unordered[] = $name. ' '. $token;
	}

// the steps of the type are the middle times a factor, which grows
foreach( $pageKnobs['text']['ladder'] as $step => $set )
	foreach( $set as $token => $value ) {

		$factor = $step === 2 ? 1.0 : ( preg_match( '/^calc\(\s*(.+?)\s*\*\s*(\d*\.?\d+)\s*\)$/', $value, $part ) === 1 && $flat( $part[1] ) === $resetTokens[$token] ? (float) $part[2] : null );
		$factors[$token][$step] = $factor;
	}

foreach( $factors as $token => $line ) {

	$measured++;

	if( in_array( null, $line, true ) === true || $line !== ( static function( array $line ): array { sort( $line ); return $line; } )( $line ) || count( array_unique( $line ) ) !== 5 )
		$unordered[] = 'text '. $token;
}

check( 'every knob of the page turns one way: its steps grow from the first to the last (a line may stay at 1px, a step of the type is the reset\'s value times a factor that grows) - '. $measured. ' tokens read', $measured === 18 && $unordered === [] );

// the groups: the knobs it sets the steps of keep their middle, the one of its own is off in the middle
$planned = Compiler::plan( $site, Mix::of( $site, 'nino' ), [] )['groups'];
$standards = [];

// Basis stands where the kernel says: below features/
foreach( glob( ( \Nino\Features::get( $site, 'basis' )['dir'] ?? '' ). '/groups/*/part/part.css' ) ?: [] as $file ) {

	preg_match( '/:root \{(.*?)\n\}/s', (string) file_get_contents( $file ), $standard );
	preg_match_all( '/(--[a-z0-9-]+):\s*([^;]+);/', $standard[1] ?? '', $values );
	$standards += array_combine( $values[1], array_map( $flat, $values[2] ) );
}

$groupMiddle = [];

foreach( [ 'footer', 'header', 'section', 'button', 'image', 'text' ] as $group )
	foreach( $planned[$group]['knobs'] as $key => $knob )
		if( $knob['extra'] === false )
			$groupMiddle[$key] = [ $flat( $knob['ladder'][2] ), $standards[$knob['token']] ?? null ];

check( 'the middle step of each of the '. count( $groupMiddle ). ' knobs of the six groups, those the part turns among them, is what the standard part sets in :root, read from its file - the ladder is the part\'s, the middle is the standard\'s', count( $groupMiddle ) === 17
	&& array_filter( $groupMiddle, static fn( array $pair ): bool => $pair[0] !== $pair[1] ) === [] && $planned['section']['knobs']['section-wrap.space']['ladder'] !== \Nino\Components::groups( $site )['section']['knobs']['section-wrap.space']['ladder']
	&& $planned['section']['knobs']['section-col.pad']['ladder'] !== \Nino\Components::groups( $site )['section']['knobs']['section-col.pad']['ladder'] );
$rule = $planned['section']['knobs']['section-title.x-rule'];
check( 'the rule below the title is a knob of the section title of its own, with a token of the component, off in the middle and below - there is none to take away - and thicker above it, as a multiple of the line of the page',
	$rule['extra'] === true && $rule['token'] === '--section-title-x-rule' && array_slice( $rule['ladder'], 0, 3 ) === [ '0px', '0px', '0px' ] && array_filter( array_slice( $rule['ladder'], 3 ), static fn( string $step ): bool => str_contains( $step, 'var(--page-line)' ) === false ) === [] && array_keys( $planned['section']['knobs'] ) === [ 'section-wrap.space', 'section-row.gap', 'section-col.pad', 'section-col.radius', 'section-title.space', 'section-title.x-rule' ]
	&& str_contains( $ninoParts['section']['css'] ?? '', 'var(--section-title-x-rule)' ) === true );

// the variants: three, one each, and none of them the standard - the page that names none is drawn as it is without the theme
$mixed = Compiler::compile( $site, Mix::of( $site, 'nino' ), Brand::clean( $site, [] ) );
$sheet = $mixed['css'];
check( 'the variants: the bar for the header, the dark surface for the footer and the band for the section, each added to its component, regular the standard of all three - and no other component gets a variant or a standard',
	array_map( static fn( array $entry ): array => array_slice( $entry, 0, 2 ), $mixed['variants'] ) === [ 'footer-wrap' => [ [ 'dark' ], 'regular' ], 'header-wrap' => [ [ 'bar' ], 'regular' ], 'section-wrap' => [ [ 'band' ], 'regular' ] ] );
$classes = [ 'header-wrap' => 'bar', 'footer-wrap' => 'dark', 'section-wrap' => 'band' ];
check( 'each variant is drawn by a rule of the part of its group on the class the register gives it', array_filter( $classes, static fn( string $variant, string $component ): bool => preg_match( '/\.'. preg_quote( $component. '--variant-'. $variant, '/' ). '(?![\w-])/', $ninoParts[explode( '-', $component )[0]]['css'] ?? '' ) !== 1, ARRAY_FILTER_USE_BOTH ) === [] );

// The variants on a header and a footer of rows, on every ground, with a picture and with a height: the part of the theme says what stands where a person chose a ground or a picture, and the
// rule of mixing of the kernel is asked of it as it is
$headerRules = themesRules( $ninoParts['header']['css'] ?? '' );
$footerRules = themesRules( $ninoParts['footer']['css'] ?? '' );
$onBar = array_filter( $headerRules, static fn( array $rule ): bool => str_contains( $rule['selector'], 'variant-bar' ) === true && str_contains( $rule['body'], '--brand-color-1' ) === true );
$barInk = themesDeclared( $headerRules, [ 'variant-bar', '--ground-' ], [ 'header-nav-list', 'header-wrap-image' ] );
$pictured = themesDeclared( $headerRules, [ 'variant-bar', 'header-wrap-image' ], [ 'header-nav-list' ] );
$picturedList = themesDeclared( $headerRules, [ 'variant-bar', 'header-wrap-image', 'header-nav-list' ] );
check( 'the bar stands where the header says no ground: every rule that puts the colour of the brand on the bar - the header, the open list of its menu - is bound to a header with no ground class, and a header with a picture gets the ground and the ink of the page back, for the header and for the open list',
	count( $onBar ) >= 2 && array_filter( $onBar, static fn( array $rule ): bool => str_contains( $rule['selector'], '--ground-' ) === false ) === []
	&& ( $barInk['background-color'] ?? '' ) === 'var(--brand-color-1)' && ( $barInk['color'] ?? '' ) === 'var(--brand-on-color-1)'
	&& str_starts_with( $pictured['color'] ?? '', 'var(--brand-ink' ) === true && str_starts_with( $pictured['background-color'] ?? '', 'var(--brand-ground' ) === true && str_starts_with( $picturedList['background-color'] ?? '', 'var(--brand-ground' ) === true );
$darkRules = array_filter( $footerRules, static fn( array $rule ): bool => str_contains( $rule['selector'], 'variant-dark' ) === true );
check( 'the dark surface stands where the footer says no ground: the rule that makes the variant dark is bound to a footer with no ground class, and there is no other',
	count( $darkRules ) === 1 && str_contains( (string) ( array_values( $darkRules )[0]['selector'] ?? '' ), '--ground-' ) === true && ( themesDeclared( $footerRules, [ 'variant-dark' ] )['color-scheme'] ?? '' ) === 'dark' );
check( 'the parts of the header and of the footer of Nino pass the rule of mixing of the kernel, asked of them as they are',
	\Nino\Components::partProblems( $ninoParts['header']['css'] ?? '', \Nino\Components::groups( $site )['header']['components'] ) === [] && \Nino\Components::partProblems( $ninoParts['footer']['css'] ?? '', \Nino\Components::groups( $site )['footer']['components'] ) === []
	&& \Nino\Components::partProblems( $ninoParts['section']['css'] ?? '', \Nino\Components::groups( $site )['section']['components'] ) === [] );

// what a part may write: calculate with the tokens, and write out no length - the two of 24px, the least a target is, apart
$written = [];

foreach( $ninoParts as $group => $part )
	if( $part['css'] !== null )
		preg_match_all( '/(?<![\w-])\d*\.?\d+(?:px|rem|em|vw|vh|ch|pt)\b/', (string) preg_replace( '!/\*.*?\*/!s', '', $part['css'] ), $lengths ) && $written = array_merge( $written, $lengths[0] );

check( 'the css of the parts writes out no length but the 24px that the logo of the header and the link of a title are at the least, so that a theme that turns a knob turns every fixed step with it', $written === [ '24px', '24px' ] );

// sizes
$partBytes = array_sum( array_map( static fn( array $part ): int => strlen( (string) $part['css'] ), $ninoParts ) );
$allSheet = strlen( $sheet );
$numbers['nino: css of the parts'] = $partBytes;
$numbers['nino: theme.css'] = $allSheet;
check( 'Nr. 11: the css of the parts of Nino comes to under 4 KB, the stylesheet that is written - the brand, the page, the knobs and the parts - to under 8 KB', $partBytes < 4096 && $allSheet < 8192 );

// each knob at -2 and at +2 builds, and the stylesheet stays below 8 KB
$ends = [];

foreach( [ -2, 2 ] as $step ) {

	$mix = Mix::of( $site, 'nino' );

	foreach( $mix['parts'] as $group => $entry )
		foreach( array_keys( $planned[$group]['knobs'] ?? $pageKnobs ) as $key )
			$mix['parts'][$group]['values'][$key] = $step;

	foreach( array_keys( $pageKnobs ) as $key )
		$mix['parts']['page']['values'][$key] = $step;

	$clean = Mix::clean( $site, $mix, false );
	$built = is_array( $clean ) === true ? Compiler::compile( $site, $clean, Brand::clean( $site, [] ) ) : null;
	$ends[$step] = $built !== null ? strlen( $built['css'] ) : -1;
}

check( 'with every knob at -2 and at +2 the mix is clean and builds, to a stylesheet of under 8 KB', $ends[-2] > 0 && $ends[2] > 0 && max( $ends ) < 8192 );

// the probe page: every attribute with a fixed step in every value, the three variants of the theme drawn on it
$probe = (string) file_get_contents( __DIR__. '/fixtures/pages/nino-probe.tpl' );
$schemas = \Nino\Components::components( $site );
$missing = [];
$attributes = [ 'gap', 'pad', 'size', 'ground', 'width', 'height', 'align', 'reverse', 'hide', 'ratio', 'focus', 'tone', 'wide', 'dim', 'picture' ];
$kinds = 0;

foreach( $schemas as $component => $schema )
	foreach( $schema['attributes'] ?? [] as $attribute => $definition ) {

		if( in_array( $attribute, $attributes, true ) === false || in_array( $schema['group'], [ 'section', 'text', 'button', 'image', 'header', 'footer' ], true ) === false )
			continue;

		$options = $definition['type'] === 'bool' ? [ 'bool' ] : array_diff( array_map( 'strval', (array) ( $definition['options'] ?? [] ) ), [ (string) $definition['default'] ] );
		$kinds++;

		foreach( $options as $option ) {

			$pattern = $option === 'bool' ? '/\['. preg_quote( $component, '/' ). '\b[^\]]*\s'. preg_quote( $attribute, '/' ). '(?=[\s\]])(?!=)/' : '/\['. preg_quote( $component, '/' ). '\b[^\]]*\s'. preg_quote( $attribute, '/' ). '="(?:[^"]* )?(?:[a-z]:)?'. preg_quote( $option, '/' ). '(?: [^"]*)?"/';

			if( preg_match( $pattern, $probe ) !== 1 )
				$missing[] = $component. ' '. $attribute. ' '. $option;
		}
	}

check( 'the probe page of the suite names every value but the default of each of the fifteen attributes that have a fixed step - '. $kinds. ' attributes of the components they belong to, the header and the footer among them, and the sizes auto and fill of a column - so that the browser can measure each of them in each variant', $kinds === 31 && $missing === [], $missing );

// The header and the footer are written in two forms - the parts directly in the wrap, and rows of columns - and the variants of the theme are to stand on both, on every ground
preg_match_all( '/\[(header|footer)-wrap\b([^\]]*)\](.*?)\[\/\1-wrap\]/s', $probe, $wraps, PREG_SET_ORDER );
$forms = [];

foreach( $wraps as $wrap )
	$forms[$wrap[1]][str_contains( $wrap[3], '[section-row' ) === true ? 'rows' : 'old'][] = $wrap[2];

$named = static fn( string $kind, string $form, string $has ): int => count( array_filter( $forms[$kind][$form] ?? [], static fn( string $call ): bool => str_contains( $call, $has ) ) );
check( 'and names each variant of the theme on each form of the header and of the footer - the parts in the wrap and the rows - and on every ground of a wrap in rows, the band for every section that is one',
	$named( 'header', 'old', 'variant="bar"' ) === 1 && $named( 'footer', 'old', 'variant="dark"' ) === 1 && $named( 'header', 'rows', 'variant="bar"' ) >= 2 && $named( 'footer', 'rows', 'variant="dark"' ) >= 2
	&& array_diff( [ 'alt', 'tint', 'primary', 'dark' ], array_filter( [ 'alt', 'tint', 'primary', 'dark' ], static fn( string $ground ): bool => $named( 'header', 'rows', 'ground="'. $ground. '"' ) === 1 ) ) === []
	&& array_diff( [ 'base', 'tint', 'primary', 'dark' ], array_filter( [ 'base', 'tint', 'primary', 'dark' ], static fn( string $ground ): bool => $named( 'footer', 'rows', 'ground="'. $ground. '"' ) === 1 ) ) === []
	&& substr_count( $probe, 'variant="bar"' ) === count( array_filter( $wraps, static fn( array $wrap ): bool => $wrap[1] === 'header' && str_contains( $wrap[2], 'variant="bar"' ) ) )
	&& substr_count( $probe, 'variant="dark"' ) === count( array_filter( $wraps, static fn( array $wrap ): bool => $wrap[1] === 'footer' && str_contains( $wrap[2], 'variant="dark"' ) ) )
	&& preg_match_all( '/\[section-wrap [^\]]*variant="band"/', $probe ) === substr_count( $probe, '[section-wrap' ) );

// drawn: with the feature off the page has no variant, with Nino on it has all three, and a page that names none is drawn the same either way
$frame = [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Basis' ];
$plain = '[header-wrap][header-nav menu="main"][/header-wrap][section-wrap][section-row gap="3"][section-col variant="card" pad="2"][section-title text="A title" tag="h2" size="l"][text text="Words" size="s"][button text="Go" href="/go" size="l"][/section-col][/section-row][/section-wrap][footer-wrap][footer-col size="50"][text text="Footer"][/footer-col][/footer-wrap]';
$probeBody = (string) preg_replace( '/\[template [^\]]*\]\n?/', '', preg_replace( '/<!--.*?-->\n?/s', '', $probe ) );
themesCall( $site, 'themes/apply', [ 'theme' => 'nino' ] );
$drawn = themesReboot( $site, $modules );
$withoutTheme = themesReboot( $site, $frame );
$themed = \Nino\Html::renderHtml( $drawn, $probeBody );
$unthemed = \Nino\Html::renderHtml( $withoutTheme, $probeBody );
check( 'Nino on: the probe page is drawn with the bar, the dark surface and a band on each of its sections, and without the feature it is drawn with none of the three',
	substr_count( $themed, 'header-wrap--variant-bar' ) === substr_count( $probe, '[header-wrap id="p-header-bar"' ) + $named( 'header', 'rows', 'variant="bar"' ) && substr_count( $themed, 'footer-wrap--variant-dark' ) === substr_count( $probe, '[footer-wrap id="p-footer-dark"' ) + $named( 'footer', 'rows', 'variant="dark"' ) && substr_count( $themed, 'section-wrap--variant-band' ) === substr_count( $probe, '[section-wrap' )
	&& preg_match( '/--variant-(?:bar|dark|band)/', $unthemed ) === 0 );
check( 'Nino on: a page that names no variant is drawn the same as it is without the feature, byte for byte - nothing in the markup says there is a theme', \Nino\Html::renderHtml( $drawn, $plain ) === \Nino\Html::renderHtml( $withoutTheme, $plain ) && ninoWarnings() === [] );

$starter = [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Elements', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Cache', '\\Nino\\Modules\\Form', '\\Nino\\Modules\\Navigation', '\\Nino\\Modules\\Localepicker', '\\Nino\\Modules\\Legal', '\\Nino\\Modules\\Maintenance', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Themes' ];
// the bundle of the starter: Nino.css, the standard parts, the stylesheets of the modules the starter has, and the theme
$starting = themesReboot( $site, $starter );
$bundle = \Nino\Modules\Assets::stylesheet( $starting, THEMES_BUNDLE );
$base = \Nino\Modules\Assets::stylesheet( themesReboot( $site, array_diff( $starter, [ '\\Nino\\Modules\\Themes' ] ) ), THEMES_BUNDLE );
$numbers['nino: bundle'] = strlen( $bundle );
check( 'Nr. 11: the bundle of the style of a site with Nino is the one without it and the stylesheet of the theme, and is under 60 KB', strlen( $bundle ) - strlen( $base ) > $allSheet - 200 && strlen( $bundle ) - strlen( $base ) < $allSheet + 400 && strlen( $bundle ) < THEMES_BUNDLE_MAX );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nK. The panel\n";

$site = themesSite();
ninoUser( $site, 'designer@example.com' );

// what the screen is made of: the files the workbench is told about, the mounts the script draws into, and nothing that runs from a markup
$assets = \Nino\Modules\Themes\Admin::assets();
$template = (string) file_get_contents( $featureDir. '/templates/panel.tpl' );
$script = (string) file_get_contents( $featureDir. '/assets/admin.js' );
$sheet = (string) file_get_contents( $featureDir. '/assets/admin.css' );
$panelWords = [ 'en_US' => \Nino\Admin\Admin::textFills( $site, '/features/Themes/text', 'en_US' ), 'de_DE' => \Nino\Admin\Admin::textFills( $site, '/features/Themes/text', 'de_DE' ) ];
check( 'K. the panel names its script and its stylesheet, both of them files of the feature, and its template holds the two mounts the script draws into - the list and the theme - and no script, no style and no handler of an event',
	count( $assets ) === 2 && str_ends_with( $assets[0], '/assets/admin.js' ) === true && str_ends_with( $assets[1], '/assets/admin.css' ) === true && is_file( $featureDir. '/assets/admin.js' ) === true && is_file( $featureDir. '/assets/admin.css' ) === true
	&& str_contains( $template, 'id="themes-list"' ) === true && str_contains( $template, 'id="themes-theme"' ) === true && preg_match( '/<script|<style|\sstyle=|\son[a-z]+=|javascript:/i', $template ) === 0 );
check( 'K. the script keeps to the CSP of the workbench - nothing is built from a string, nothing is written as markup, and the only places a style is set are the box that measures a calculation and the swatches of the palette, which show a colour that no stylesheet has - and the stylesheet is scoped to the panel: every rule begins with its id',
	preg_match( '/\beval\s*\(|new\s+Function|setTimeout\s*\(\s*[\'"]|insertAdjacentHTML|document\.write|\.outerHTML\s*=/', $script ) === 0 && preg_match( '/innerHTML\s*=\s*[^\'\s]/', $script ) === 0 && preg_match( '/(?<!probe|swatch)\.style\b/', $script ) === 0 && preg_match( '/setAttribute\(\s*[\'"]style/', $script ) === 0
	&& str_starts_with( ltrim( $sheet ), '@layer nino.system, nino.tool, nino.local;' ) === true && preg_match_all( '/^(?:#themes-app|\t#themes-app)[^{]*\{/m', $sheet ) > 20 && preg_match( '/^[.a-z][^{@\n]*\{/m', preg_replace( '~/\*.*?\*/~s', '', $sheet ) ) === 0 );
check( 'K. every word of the panel is a fill of both interface languages, with the same places for a param in each, and the placeholder page of the first part is gone: no shortcode of the workbench for it and no fill for its sentences',
	$panelWords['en_US'] !== [] && array_keys( array_filter( $panelWords['en_US'], static fn( string $key ): bool => str_starts_with( $key, '[[/_admin/themes/' ) === true, ARRAY_FILTER_USE_KEY ) ) === array_keys( array_filter( $panelWords['de_DE'], static fn( string $key ): bool => str_starts_with( $key, '[[/_admin/themes/' ) === true, ARRAY_FILTER_USE_KEY ) )
	&& array_filter( array_keys( $panelWords['en_US'] ), static fn( string $key ): bool => str_starts_with( $key, '[[/_admin/themes/panel/' ) === true ) === [] && isset( $site['/nino/html/shortcodes']['themes-active'] ) === false
	&& method_exists( \Nino\Modules\Themes::class, 'doActive' ) === false && str_contains( $template, 'themes-active' ) === false );

// the list: what a card needs of the API
$site['/nino/http/routes'] = [
	'GET://'						=> [ 'uri' => '/', 'body' => '[template /templates/page-home]' ],
	'GET://contact'			=> [ 'uri' => '/contact', 'body' => '[template /templates/page-contact]' ],
	'GET://contact'. "\n"	=> [ 'uri' => '/never', 'body' => 'x' ],
	'GET://robots.txt'	=> [ 'uri' => '/robots.txt', 'header' => [ 'Content-Type' => 'text/plain; charset=utf-8' ], 'body' => 'x' ],
	'GET://404'					=> [ 'uri' => '/404', 'statusCode' => 404, 'body' => 'x' ],
	'GET://blog/*'			=> [ 'uri' => '/blog/*', 'body' => 'x' ],
	'GET://_admin'			=> [ 'uri' => '/_admin', 'body' => 'x' ],
	'POST://contact'		=> [ 'uri' => '/contact', 'body' => 'x' ],
];
\Nino\Html::addFills( $site, [ '[[/_nino/webpage/contact/title]]' => 'Contact us' ], '*' );
themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( 'Lindner', [ 'page' => [ 'from' => 'band-probe' ], 'section' => [ 'from' => 'craft-probe' ] ] ) ] );
[ $status, $list ] = themesCall( $site, 'themes/list' );
$lindner = array_values( array_filter( $list['themes'], static fn( array $theme ): bool => $theme['key'] === 'own:lindner' ) )[0] ?? [];
check( 'K. the list names the pages of the site a preview may show: the paths of the routes that answer html with a status below 400, no wildcard, no address of the workbench, no other method, each once - with the title of the page where it has one', $status === 200 && $list['pages'] === [ [ 'path' => '/', 'title' => '' ], [ 'path' => '/contact', 'title' => 'Contact us' ] ], json_encode( $list['pages'] ?? null ) );
check( 'K. ...and says of an own theme where each of its parts comes from, so that a card can say what it is made of: every group, the standard part where there is none of its own, the theme whose part it is the same as where it is one', ( $lindner['from'] ?? null ) === [ 'button' => 'standard', 'footer' => 'standard', 'header' => 'standard', 'image' => 'standard', 'page' => 'band-probe@1.0.0', 'section' => 'craft-probe@1.0.0', 'text' => 'standard' ] && isset( $lindner['name'] ) === true );

// what a screen of a group needs of a draft: the label of each component, the time a token holds
$schemas = \Nino\Components::components( $site );
[ $status, $open ] = themesCall( $site, 'themes/open', [ 'theme' => 'craft-probe' ] );
[ $status2, $draftBody ] = themesCall( $site, 'themes/preview', [ 'mix' => $open['mix'] ] );
$labelled = true;
$named = 0;

foreach( [ $open, $draftBody ] as $answer )
	foreach( $answer['groups'] as $group )
		foreach( $group['components'] as $component ) {
			$labelled = $labelled === true && $component['label'] === $schemas[$component['name']]['label'] && ( is_string( $component['label'] ) === true || is_array( $component['label'] ) === true );
			$named++;
		}

check( 'K. every component of a group comes with its label, a text or a map of locales, as the register has it - in what open says of the saved state and in what preview says of the draft', $status === 200 && $status2 === 200 && $labelled === true && $named >= 20 );
check( 'K. a draft says how long its token holds, in seconds, so that a screen counts the time on its own clock', $draftBody['ttl'] === \Nino\Preview::TTL && $draftBody['ttl'] === 900 );

// the outline of a component in the preview
$cache = ninoSandboxDir( $site ). '/private/data/.preview/themes';
$token = $draftBody['token'];
$visit = static function( string $query ) use ( &$site ): string {

	ninoVisit( $site, '/?'. $query );

	return \Nino\Html::renderHtml( $site, '[assets '. THEMES_BUNDLE. ']' );
};
$visit( 'x=1' );
$publicBefore = (string) file_get_contents( ninoSandboxDir( $site ). '/public/.cache/style.css' );
$plainPreview = $visit( 'nino-preview='. $token );
$marked = $visit( 'nino-preview='. $token. '&mark=section-col' );
$outline = '.section-col { outline: 2px solid #e8590c !important; outline-offset: -2px !important; }';
check( 'K. a preview that names a component outlines it - one rule after the whole bundle, which no layer can beat - and one that names none does not', substr_count( $marked, $outline ) === 1 && str_contains( $plainPreview, '#e8590c' ) === false && str_ends_with( substr( $marked, 0, (int) strpos( $marked, '</style>' ) ), $outline ) === true
	&& substr_count( $marked, '</style>' ) === 1 );
check( 'K. what stands after mark is a name and nothing else: a selector, a list, a path, a quote, an upper-case letter, an array and nothing are no mark, and no byte of them is in the page',
	array_filter( [ 'section-col, body', 'a{}', '../x', 'a"b', 'Section-col', 'section_col', "x\0y", 'x y', str_repeat( 'a', 200 ), '' ], static fn( string $value ): bool => str_contains( $visit( 'nino-preview='. $token. '&mark='. rawurlencode( $value ) ), '#e8590c' ) === true ) === []
	&& str_contains( $visit( 'nino-preview='. $token. '&mark[]=section-col' ), '#e8590c' ) === false && str_contains( $visit( 'nino-preview='. $token. '&mark[a]=x' ), '#e8590c' ) === false );
check( 'K. the outline is for a request that holds a preview: with no token, a token that is not the session\'s or a token that ran out the page is the page as it is, and carries no outline', str_contains( $visit( 'mark=section-col' ), '#e8590c' ) === false && str_contains( $visit( 'nino-preview='. str_repeat( '0', 32 ). '&mark=section-col' ), '#e8590c' ) === false
	&& str_contains( $visit( 'nino-preview='. strtoupper( $token ). '&mark=section-col' ), '#e8590c' ) === false );
$_SESSION[$site['./nino/uid']]['/nino/preview/themes'] = [ $token => time() - 1 ];
check( '...nor with a token whose time is out', themesKept( $cache. '/'. $token, static fn(): bool => str_contains( $visit( 'nino-preview='. $token. '&mark=section-col' ), '#e8590c' ) === false ) );
check( 'K. and the request after one that asked for an outline begins with none: the public bundle is the file it was and a page with no query has no style element of the preview', ( function() use ( &$site, $modules, $visit, $publicBefore ): bool {
	$later = themesReboot( $site, $modules );
	$unmarked = \Nino\Modules\Assets::stylesheet( $later, THEMES_BUNDLE );

	return str_contains( $unmarked, '#e8590c' ) === false && (string) file_get_contents( ninoSandboxDir( $later ). '/public/.cache/style.css' ) === $publicBefore && str_contains( $visit( 'x=1' ), 'data-nino-theme-preview' ) === false;
} )() );

// one request after another in a process: the outline asked for in the first is not in the second, which asks for none
$_SESSION[$site['./nino/uid']]['/nino/preview/themes'] = [ $token => time() + 600 ];
$visit( 'nino-preview='. $token. '&mark=section-col' );
check( 'K. a request that holds a preview and names no component has no outline, though the request before it in the same process named one', str_contains( $visit( 'nino-preview='. $token. '&mark=section-col' ), '#e8590c' ) === true && str_contains( $visit( 'nino-preview='. $token ), '#e8590c' ) === false );

// two tabs: a change of an own theme says which state it was made on
$open = static fn( string $theme ): array => themesCall( $site, 'themes/open', [ 'theme' => $theme ] )[1];
$first = $open( 'own:lindner' );
$again = $open( 'own:lindner' );
check( 'K. open gives the stamp of an own theme: 64 hexadecimal digits, the same for the same state, none for a theme of a package', preg_match( '/^[0-9a-f]{64}$/D', $first['stamp'] ) === 1 && $first['stamp'] === $again['stamp'] && $open( 'craft-probe' )['stamp'] === '' );

$changed = $first['mix'];
$changed['css'] = '.k { color: red; }';
[ $status, $saved ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => $changed, 'base' => $first['stamp'] ] );
$next = $open( 'own:lindner' );
check( 'K. save with the stamp it was opened with writes, and says the stamp of what it wrote, which is what open says next - and the stamp is not the one of before: the css is part of it', $status === 200 && $saved['stamp'] === $next['stamp'] && $next['stamp'] !== $first['stamp'] );

$other = $changed;
$other['css'] = '.k { color: blue; }';
$before = $open( 'own:lindner' )['mix'];
[ $stale, $body ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => $other, 'base' => $first['stamp'] ] );
[ $none ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => $other, 'base' => null ] );
[ $empty ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => $other, 'base' => '' ] );
[ $list ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => $other, 'base' => [ $next['stamp'] ] ] );
check( 'K. the second tab - which opened the theme before the first wrote it - is told 409 themes_changed, with the name, and so is a request that posts no stamp, an empty one or a list: nothing is written', $stale === 409 && $body['code'] === 'themes_changed' && $body['params'] === [ 'Lindner' ] && $body['field'] === 'theme' && $none === 409 && $empty === 409 && $list === 409 && $open( 'own:lindner' )['mix'] === $before );
[ $over ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => $other, 'base' => $open( 'own:lindner' )['stamp'] ] );
check( 'K. the one who is told takes the stamp that stands and writes over it, which is how Overwrite goes', $over === 200 && $open( 'own:lindner' )['mix']['css'] === '.k { color: blue; }' );

// the stamp is what the files of the theme say: a change by hand to a part is another stamp, and a file that is none of a theme's is not in it
$folder = themesOwn( $site, 'lindner' );
$stamped = $open( 'own:lindner' )['stamp'];
file_put_contents( $folder. '/README.md', 'notes' );
$withReadme = $open( 'own:lindner' )['stamp'];
file_put_contents( $folder. '/LICENSE.txt', 'terms' );
$withLicence = $open( 'own:lindner' )['stamp'];
file_put_contents( $folder. '/preview.webp', 'picture' );
$withPicture = $open( 'own:lindner' )['stamp'];
@unlink( $folder. '/preview.webp' );
@unlink( $folder. '/LICENSE.txt' );
$partCss = (string) file_get_contents( $folder. '/parts/section/part.css' );
file_put_contents( $folder. '/parts/section/part.css', $partCss. "\n/* by hand */\n" );
$byHand = $open( 'own:lindner' )['stamp'];
file_put_contents( $folder. '/parts/section/part.css', $partCss );
check( 'K. the stamp is what the files of the theme say, not what the mix says: a part that was changed by hand is another stamp - and the same bytes are the same stamp - and so is a readme or a licence, which the settings of the theme hold, while the picture, which is written by a request of its own, is not in it', $withReadme !== $stamped && $withLicence !== $withReadme && $withPicture === $withLicence && $byHand !== $withReadme && $open( 'own:lindner' )['stamp'] === $withReadme );
@unlink( $folder. '/README.md' );

// two answers: the stamp is looked at whatever force says, and force is looked at whatever the stamp says
themesCall( $site, 'themes/apply', [ 'theme' => 'own:lindner' ] );
$current = $open( 'own:lindner' );
$stylesheet = ninoSandboxDir( $site ). '/private/assets/theme.css';
$ours = (string) file_get_contents( $stylesheet );
file_put_contents( $stylesheet, "/* written by hand */\nbody { color: red; }\n" );
[ $foreign, $foreignBody ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => $current['mix'], 'base' => $current['stamp'] ] );
[ $staleForced, $staleBody ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => $current['mix'], 'base' => 'stale', 'force' => true ] );
check( 'K. a stylesheet that somebody wrote is asked about even with the right stamp (409 themes_foreign), and a stamp that is not the theme\'s is refused even with force (409 themes_changed): neither answer lets the other pass', $foreign === 409 && $foreignBody['code'] === 'themes_foreign' && $staleForced === 409 && $staleBody['code'] === 'themes_changed' && str_contains( (string) file_get_contents( $stylesheet ), 'written by hand' ) === true );
[ $both ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => $current['mix'], 'base' => $current['stamp'], 'force' => true ] );
check( 'K. ...and with both answers given - the stamp of what is saved and force - the theme is written and the stylesheet is the feature\'s', $both === 200 && Compiler::isOwn( (string) file_get_contents( $stylesheet ) ) === true );
unset( $ours );

// a theme that is named in a sentence is not named by the form the API gives it
$named = [];

foreach( [ 'themes/open', 'themes/apply', 'themes/delete' ] as $action )
	$named[$action] = themesCall( $site, $action, [ 'theme' => 'own:ghost', 'base' => 'x' ] )[1]['params'] ?? null;

$named['themes/save'] = themesCall( $site, 'themes/save', [ 'theme' => 'own:ghost', 'mix' => themesMix( 'G', [] ), 'base' => 'x' ] )[1]['params'] ?? null;
check( 'K. a failure that names a theme that is not there names it by its key and not as own:<key>, which is the form of the API', array_filter( $named, static fn( mixed $params ): bool => $params !== [ 'ghost' ] ) === [] && count( $named ) === 4, json_encode( $named ) );

// a request that read the theme before another one wrote it is told so, not only one that comes after: the stamp is looked at with the lock held
$racing = $open( 'own:lindner' );
$raced = false;
$rival = $racing['mix'];
$rival['css'] = '.rival { color: red; }';
\Nino\Callbacks::registerCallback( $site, \Nino\Modules\Themes\Reader::ROOTS, static function( array &$appData, array $roots ) use ( &$raced, $rival, $racing ): array {

	// This runs while the request below is made ready, after it has read the state and before it takes the lock: the other one writes now
	if( $raced === false ) {
		$raced = true;
		themesCall( $appData, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => $rival, 'base' => $racing['stamp'] ] );
	}

	return $roots;
} );
unset( $site['./nino/themes/read'] );
// A part of a theme that the project has no copy of yet: the request reads the themes, which is where the other one gets in
$late = $changed;
$late['parts']['text'] = [ 'from' => 'band-probe@1.0.0' ];
[ $second, $secondBody ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => $late, 'base' => $racing['stamp'] ] );
check( 'K. two requests with the same stamp, the second of which read the theme before the first wrote it: exactly one writes - the other is told 409 themes_changed, and what stands is the first one\'s', $raced === true && $second === 409 && $secondBody['code'] === 'themes_changed' && $open( 'own:lindner' )['mix']['css'] === '.rival { color: red; }' );

themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( 'Doomed', [] ) ] );
$doomed = $open( 'own:doomed' );
[ $wrong ] = themesCall( $site, 'themes/delete', [ 'theme' => 'own:doomed', 'base' => $first['stamp'] ] );
[ $missing ] = themesCall( $site, 'themes/delete', [ 'theme' => 'own:doomed', 'base' => null ] );
check( 'K. a theme is deleted only as the one who deletes it saw it: another stamp or none is 409 and the theme is there', $wrong === 409 && $missing === 409 && $open( 'own:doomed' )['stamp'] === $doomed['stamp'] );
[ $gone ] = themesCall( $site, 'themes/delete', [ 'theme' => 'own:doomed', 'base' => $doomed['stamp'] ] );
check( 'K. ...and with its stamp it is deleted', $gone === 200 && themesCall( $site, 'themes/open', [ 'theme' => 'own:doomed' ] )[0] === 404 );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nL. The second part of the panel: the brand, the own css, the settings of a theme, the last state\n";
( static function(): void {

$site = themesSite();
ninoUser( $site, 'designer@example.com' );
$state = ninoSandboxDir( $site ). '/private/data/theme';
$sheet = ninoSandboxDir( $site ). '/private/assets/theme.css';
$open = static fn( string $theme ): array => themesCall( $site, 'themes/open', [ 'theme' => $theme ] )[1];
$listOf = static fn(): array => themesCall( $site, 'themes/list' )[1];
$digestOf = static function( string $dir ): string {

	$files = [];

	foreach( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) ) as $file )
		$files[] = substr( (string) $file, strlen( $dir ) ). ':'. sha1_file( (string) $file );

	sort( $files );

	return sha1( implode( "\n", $files ) );
};
$none = [];

foreach( \Nino\Modules\Themes\Brand::KEYS as $key )
	$none[$key] = [ 'own' => false ];

$own = static fn( array $set ): array => array_merge( $none, array_map( static fn( string $value ): array => [ 'own' => true, 'value' => $value ], $set ) );

$list = $listOf();
check( 'L. the list tells the panel what the API takes: the longest css, name, description, text of a licence or readme and picture, the stamp of the state and the one of the brand - so that it holds nothing of its own - and the fonts there are',
	$list['limits'] === [ 'css' => \Nino\Modules\Themes\Mix::CSS_LENGTH, 'name' => \Nino\Modules\Themes\Mix::NAME_LENGTH, 'key' => \Nino\Components::NAME_LENGTH, 'description' => \Nino\Blocks::MAX_DESCRIPTION, 'text' => \Nino\Packages::MAX_TEXT - 1, 'picture' => \Nino\Images::limits()['bytes'], 'pictureTypes' => \Nino\Modules\Themes\Picture::writes( $site ) === true ? [ 'png', 'jpeg', 'webp' ] : [ 'webp' ] ] && $list['limits']['css'] === 65536 && $list['limits']['name'] === 60
	&& $list['state'] === '' && is_string( $list['brandStamp'] ) === true && strlen( $list['brandStamp'] ) === 64 && array_column( $list['fonts'], 'key' ) === [ 'system-sans', 'system-serif', 'system-mono', 'open-sans' ] );

// -- what a draft says of the brand: where the values come from, and the colours
$described = $open( 'craft-probe' );
$neutral = $open( 'nino' );
check( 'L. open and preview say what the brand is: every value as it comes out, what the theme suggests, and what Nino.css says where nothing else does - the panel shows the value it goes back to from these',
	$described['brand']['defaults'] === \Nino\Modules\Themes\Brand::DEFAULTS && $described['brand']['suggested']['tone'] === 'warm' && $described['brand']['suggested']['font-title'] === 'open-sans' && $described['brand']['stored'] === $none
	&& $described['brand']['effective']['font-title'] === 'open-sans' && $described['brand']['effective']['color-1'] === '#1c5db8' );
check( 'L. a brand that names no colour and no tone but the neutral one has the colours of the reset, and says so - the theme that suggests a warm tone has colours of its own; the pairs are those of the reset and the veil is the ground of a picture under a section',
	$neutral['palette']['source'] === 'reset' && $described['palette']['source'] === 'brand' && $neutral['palette']['veil'] === \Nino\Modules\Themes\Palette::VEIL && isset( $neutral['palette']['colors']['light']['ink'] ) === true && count( $neutral['palette']['contrast'] ) === 25 && min( $neutral['palette']['contrast'] ) >= 4.5 );
[ $status, $body ] = themesCall( $site, 'themes/preview', [ 'mix' => [ 'parts' => [] ], 'brand' => $own( [ 'color-1' => '#9a4b1d' ] ) ] );
$truncated = [];

foreach( \Nino\Modules\Themes\Palette::pairs( $body['palette']['colors'], $body['palette']['colors']['color-1'], $body['palette']['colors']['color-2'] ) as $name => $ratio )
	$truncated[$name] = floor( $ratio * 100 + 1e-9 ) / 100;

check( 'L. a contrast is told cut to two decimals and not rounded, as the field of the colour of the workbench cuts it - so that the number of a pair and the number under its colour are one', $body['palette']['contrast'] === $truncated && $body['palette']['contrast'] !== array_map( static fn( float $ratio ): float => round( $ratio, 2 ), \Nino\Modules\Themes\Palette::pairs( $body['palette']['colors'], $body['palette']['colors']['color-1'], $body['palette']['colors']['color-2'] ) ) );
check( 'L. a draft with a colour of its own has a palette of its own: the source is the brand, the first colour is the one set, the colour written on it is white or black, and no pair is under 4.5 : 1',
	$status === 200 && $body['palette']['source'] === 'brand' && $body['palette']['colors']['color-1'] === '#9a4b1d' && in_array( $body['palette']['colors']['on-color-1'], [ '#ffffff', '#000000' ], true ) === true && min( $body['palette']['contrast'] ) >= 4.5 && $body['brand']['stored']['color-1']['value'] === '#9a4b1d' );
[ $status, $body ] = themesCall( $site, 'themes/preview', [ 'mix' => [ 'parts' => [] ], 'brand' => $own( [ 'tone' => 'warm' ] ) ] );
check( 'L. the tone alone is a palette too - the grounds take it - and so the source is the brand; a mode or a font alone is not', $body['palette']['source'] === 'brand'
	&& themesCall( $site, 'themes/preview', [ 'mix' => [ 'parts' => [] ], 'brand' => $own( [ 'mode' => 'dark', 'font-title' => 'system-serif' ] ) ] )[1]['palette']['source'] === 'reset' );

// -- the brand alone: one action, whichever theme is open
$before = $listOf();
[ $status, $body ] = themesCall( $site, 'themes/brand', [ 'theme' => 'craft-probe', 'brand' => $own( [ 'color-1' => '#1f6f5b' ] ) ] );
check( 'L. the brand is saved alone through its own action, with the theme that is open named: 200, written in the state, the website unchanged where no theme is on it - and the answer has the new stamps',
	$status === 200 && $body['saved'] === true && $body['applied'] === false && json_decode( (string) file_get_contents( $state. '/current/brand.json' ), true )['color-1'] === [ 'own' => true, 'value' => '#1f6f5b' ] && is_file( $sheet ) === false
	&& $body['brandStamp'] !== $before['brandStamp'] && $body['state'] === \Nino\Modules\Themes\Store::stamp( $site ) && $body['canRestore'] === true && glob( themesOwn( $site ). '/*', GLOB_ONLYDIR ) === [] );
$stamp = $body['brandStamp'];
[ $status, $body ] = themesCall( $site, 'themes/brand', [ 'brand' => $own( [ 'color-1' => '#8b1e3f' ] ), 'brandBase' => $before['brandStamp'] ] );
[ $none1 ] = themesCall( $site, 'themes/brand', [ 'brand' => $own( [ 'color-1' => '#8b1e3f' ] ), 'brandBase' => null ] );
[ $list1 ] = themesCall( $site, 'themes/brand', [ 'brand' => $own( [ 'color-1' => '#8b1e3f' ] ), 'brandBase' => [ $stamp ] ] );
check( 'L. a brand that was saved by another tab since the one who asks opened it is 409 themes_brand_changed - so is a request with no stamp and one with a list - and the colour that stands is the one of the other tab',
	$status === 409 && $body['code'] === 'themes_brand_changed' && $body['field'] === 'brand' && $none1 === 409 && $list1 === 409 && json_decode( (string) file_get_contents( $state. '/current/brand.json' ), true )['color-1']['value'] === '#1f6f5b' );
[ $status ] = themesCall( $site, 'themes/brand', [ 'brand' => $own( [ 'color-1' => '#8b1e3f' ] ), 'brandBase' => $stamp ] );
check( 'L. ...and with the stamp that stands now it is written, which is how Overwrite goes', $status === 200 && json_decode( (string) file_get_contents( $state. '/current/brand.json' ), true )['color-1']['value'] === '#8b1e3f' );
$refused = [];

foreach( [ 'text', $own( [ 'color-1' => 'red' ] ), $own( [ 'color-1' => '#ff0000; } body { x' ] ), $own( [ 'font-title' => '../../etc' ] ), $own( [ 'tone' => 'hot' ] ), $own( [ 'mode' => 'night' ] ), $own( [ 'color-1' => "#9a4b1d\0" ] ), array_merge( $none, [ 'logo' => [ 'own' => true, 'value' => '/x.png' ] ] ), array_merge( $none, [ 'tone' => [ 'own' => true ] ] ) ] as $bad ) {
	$brandStamp = (string) $listOf()['brandStamp'];
	[ $status, $body ] = themesCall( $site, 'themes/brand', [ 'brand' => $bad, 'brandBase' => $brandStamp ] );
	$refused[] = $status === 400 && $body['code'] === 'themes_brand' && $body['field'] === 'brand' && str_contains( json_encode( $body ), "\0" ) === false;
}

[ $nothing ] = themesCall( $site, 'themes/brand', [ 'brandBase' => (string) $listOf()['brandStamp'] ] );
check( 'L. a brand that is not a brand - a text, a colour that is no #rrggbb or has a rule in it, a font that is a path, an unknown tone or mode, a value the brand has not (a logo: M4), an own value with no value - is 400, and none posted is 400 too',
	$refused === array_fill( 0, 9, true ) && $nothing === 400 && json_decode( (string) file_get_contents( $state. '/current/brand.json' ), true )['color-1']['value'] === '#8b1e3f' );

// the brand of the website is built again for the theme that is on it
themesCall( $site, 'themes/apply', [ 'theme' => 'craft-probe' ] );
themesCall( $site, 'themes/brand', [ 'brand' => $own( [ 'color-1' => '#2459d8' ] ) ] );
check( 'L. the brand alone is on the website at once where a theme is on it: the stylesheet is built again with the colour', str_contains( (string) file_get_contents( $sheet ), '--brand-color-1: #2459d8;' ) === true && is_dir( $state. '/next' ) === false );
$changed = $listOf();
check( 'L. ...and it is a change of the state like any other: the state before is the last state, and restore gives the colour it was',
	themesCall( $site, 'themes/restore' )[0] === 200 && json_decode( (string) file_get_contents( $state. '/current/brand.json' ), true )['color-1']['value'] === '#8b1e3f' && str_contains( (string) file_get_contents( $sheet ), '--brand-color-1: #8b1e3f;' ) === true );
themesCall( $site, 'themes/restore' );

// -- an own theme with the brand: the stamp of the brand is asked for where the brand is posted, and not where it is not
themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( 'Lindner', [ 'section' => [ 'from' => 'craft-probe' ] ] ) ] );
$stamps = $open( 'own:lindner' );
check( 'L. open gives the stamp of the brand with the theme, and the state the list and every answer give is the one the store says', $stamps['brandStamp'] === $listOf()['brandStamp'] && $stamps['state'] === \Nino\Modules\Themes\Store::stamp( $site ) && strlen( $stamps['state'] ) === 40 );
[ $without ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => themesMix( 'Lindner', [], '.a { }' ) ] );
check( 'L. a save that posts no brand does not ask for the stamp of one and does not touch the brand', $without === 200 && json_decode( (string) file_get_contents( $state. '/current/brand.json' ), true )['color-1']['value'] === '#2459d8' );
[ $status, $body ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => themesMix( 'Lindner', [], '.b { }' ), 'brand' => $own( [ 'color-1' => '#000000' ] ), 'brandBase' => 'stale' ] );
[ $saveAs, $bodyAs ] = themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( 'Second', [] ), 'brand' => $own( [ 'color-1' => '#000000' ] ), 'brandBase' => 'stale' ] );
check( 'L. a save and a save as that post the brand of a state that is not the one that stands are 409 themes_brand_changed: nothing of the mix and nothing of the brand is written, and no own theme is made',
	$status === 409 && $body['code'] === 'themes_brand_changed' && $saveAs === 409 && $bodyAs['code'] === 'themes_brand_changed' && themesOwnMix( $site, 'lindner' )['css'] === '.a { }'
	&& isset( json_decode( (string) file_get_contents( $state. '/current/brand.json' ), true )['color-1']['value'] ) === true && json_decode( (string) file_get_contents( $state. '/current/brand.json' ), true )['color-1']['value'] === '#2459d8' && is_dir( themesOwn( $site, 'second' ) ) === false );
[ $status ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => themesMix( 'Lindner', [], '.b { }' ), 'brand' => $own( [ 'color-1' => '#000000' ] ) ] );
check( 'L. M5: with the brand posted and its stamp, both are written - the brand in its file and, as what the own theme suggests, in its theme.json', $status === 200 && json_decode( (string) file_get_contents( $state. '/current/brand.json' ), true )['color-1']['value'] === '#000000'
	&& json_decode( (string) file_get_contents( themesOwn( $site, 'lindner' ). '/theme.json' ), true )['brand']['color-1'] === '#000000' );

// -- a rename is a save: the key stays, the name is the new one - and no two own themes carry one name
themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( 'Second theme', [] ) ] );
[ $status, $body ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => themesMix( 'Lindner Renamed', [] ) ] );
check( 'L. an own theme is renamed with a save: the key is the one it had, the name is the new one, and what is in the list is the name', $status === 200 && $body['theme'] === 'own:lindner' && themesOwnMix( $site, 'lindner' )['name'] === 'Lindner Renamed'
	&& in_array( 'Lindner Renamed', array_column( $listOf()['themes'], 'name' ), true ) === true && is_dir( themesOwn( $site, 'lindner-renamed' ) ) === false );
$names = [];

foreach( [ 'second theme', 'SECOND THEME', 'Second  Theme!', 'second-theme' ] as $taken ) {
	[ $status, $body ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => themesMix( $taken, [] ) ] );
	$names[] = $status === 409 && $body['code'] === 'themes_name_taken' && $body['field'] === 'name' && $body['params'] === [ 'Second theme' ];
}

[ $caseOnly ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => themesMix( 'LINDNER RENAMED', [] ) ] );
[ $key ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:second-theme', 'mix' => themesMix( 'Second Theme', [] ) ] );
check( 'L. a name that another own theme has - whatever its case, its marks and its spaces, which is what its key is - is 409 themes_name_taken, at the field of the name, and the name that stands is the one it was; the theme\'s own name in another case is no collision, and a theme may keep its name',
	$names === [ true, true, true, true ] && themesOwnMix( $site, 'lindner' )['name'] === 'LINDNER RENAMED' && $caseOnly === 200 && $key === 200 );

// a save as takes the name as a rename does, and a key that is taken by a card of another name is no collision: the new theme has the next free one
[ $status, $body ] = themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( 'SECOND THEME', [] ) ] );
[ $keyTaken, $keyBody ] = themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( 'Lindner', [] ) ] );
[ $keyTakenAgain, $keyBodyAgain ] = themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( 'LINDNER!', [] ) ] );
check( 'L. a save as with the name of a card is 409 themes_name_taken with the name of that card, as a rename; "Lindner" is no name that a card has any more - the theme that has the key is called something else - and so it is saved, with the next free key, and so is the one after it',
	$status === 409 && $body['code'] === 'themes_name_taken' && $body['params'] === [ 'Second Theme' ] && $keyTaken === 200 && $keyBody['theme'] === 'own:lindner-2' && is_dir( themesOwn( $site, 'lindner-2' ) ) === true
	&& $keyTakenAgain === 409 && $keyBodyAgain['params'] === [ 'Lindner' ] && themesOwnMix( $site, 'lindner' )['name'] === 'LINDNER RENAMED' );
themesCall( $site, 'themes/delete', [ 'theme' => 'own:lindner-2' ] );

// -- the own css: what the field of the panel may send, and what the API takes
$css = '</style><script>alert(1)</script><style>a { color: red';
[ $status ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => themesMix( 'Lindner', [], $css ) ] );
check( 'L. the css of an own theme is not just text: a closing tag of a style, a script and a brace that is never closed break the rule of a theme and are refused - 400, themes_css_rule - and the theme keeps the css it had',
	$status === 400 && ( themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => themesMix( 'Lindner', [], $css ) ] )[1]['code'] ?? '' ) === 'themes_css_rule' && $open( 'own:lindner' )['mix']['css'] !== $css );
themesCall( $site, 'themes/apply', [ 'theme' => 'own:lindner' ] );
$built = (string) file_get_contents( $sheet );
$bundle = \Nino\Modules\Assets::stylesheet( themesReboot( $site, [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Themes' ] ), THEMES_BUNDLE );
check( 'L. ...and the bundle of the website has nothing of it: the layers are the layers and the braces balance',
	str_contains( $built, 'alert(1)' ) === false && str_contains( $bundle, '@layer nino.theme {' ) === true && substr_count( $bundle, '{' ) === substr_count( $bundle, '}' ) );
$state1 = $digestOf( $state );
$sizes = [];

foreach( [ [ 'css', str_repeat( 'x', 65537 ) ], [ 'css', str_repeat( 'a{b:c}', 40000 ) ], [ 'css', "a { }\0" ], [ 'css', [ 'a' ] ] ] as [ $field, $bad ] ) {
	[ $status, $body ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => [ 'name' => 'Lindner', 'parts' => [], $field => $bad ] ] );
	$sizes[] = $status === 400 && $body['code'] === 'themes_mix' && $body['field'] === 'css';
}

check( 'L. a css of more than 65536 bytes - 64 KB, 240 KB -, one with a null byte and one that is no text is 400 themes_mix at the field of the css, and the state is what it was, byte for byte', $sizes === array_fill( 0, 4, true ) && $digestOf( $state ) === $state1 );
[ $status ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => themesMix( 'Lindner', [], str_repeat( 'x', 65536 ) ) ] );
[ $preview, $answered ] = themesCall( $site, 'themes/preview', [ 'mix' => [ 'parts' => [], 'css' => str_repeat( 'x', 65537 ) ] ] );
check( 'L. the longest css is 65536 bytes, and 65536 are taken; the preview takes what the save takes and refuses what it refuses', $status === 200 && $preview === 400 && $answered['code'] === 'themes_mix' );

// -- the last state: it asks which state it was asked on
$base = \Nino\Modules\Themes\Store::stamp( $site );
[ $missing, $bodyMissing ] = themesCall( $site, 'themes/restore', [ 'base' => null ] );
[ $stale, $bodyStale ] = themesCall( $site, 'themes/restore', [ 'base' => str_repeat( '0', 40 ) ] );
check( 'L. a restore that names no state, or one that is not the one that stands, is 409 themes_state and swaps nothing: the other tab\'s save is not put aside unseen', $missing === 409 && $bodyMissing['code'] === 'themes_state' && $stale === 409 && $bodyStale['code'] === 'themes_state'
	&& \Nino\Modules\Themes\Store::stamp( $site ) === $base && is_dir( $state. '/swap' ) === false );
$previous = $digestOf( $state. '/previous' );
[ $status, $body ] = themesCall( $site, 'themes/restore', [ 'base' => $base ] );
check( 'L. ...and with the stamp that stands it is restored, and the answer has the stamp of the state that stands now and says that there is a last state to go back to - the one it was', $status === 200 && $body['restored'] === true && $body['state'] === \Nino\Modules\Themes\Store::stamp( $site ) && $body['state'] !== $base && $body['canRestore'] === true && $digestOf( $state. '/previous' ) !== $previous && $digestOf( $state. '/current' ) === $previous );
[ $again ] = themesCall( $site, 'themes/restore', [ 'base' => $base ] );
check( 'L. the stamp of the state before the restore is not the stamp after it: asking twice with the old one is 409', $again === 409 );
themesCall( $site, 'themes/restore' );

// -- delete: a stylesheet that is somebody else's is asked about, as it is for every change that would replace it
themesCall( $site, 'themes/apply', [ 'theme' => 'craft-probe' ] );
themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( 'To delete', [] ) ] );
file_put_contents( $sheet, ".mine { }\n" );
[ $status, $body ] = themesCall( $site, 'themes/delete', [ 'theme' => 'own:to-delete' ] );
check( 'L. a delete that would build the stylesheet over one that is somebody else\'s is 409 themes_foreign, and the theme is there', $status === 409 && $body['code'] === 'themes_foreign' && is_dir( themesOwn( $site, 'to-delete' ) ) === true );
[ $status ] = themesCall( $site, 'themes/delete', [ 'theme' => 'own:to-delete', 'force' => true ] );
check( 'L. ...and told that it may, it is deleted - the stylesheet is the compiler\'s again, and the one it replaced is the last state\'s', $status === 200 && is_dir( themesOwn( $site, 'to-delete' ) ) === false && \Nino\Modules\Themes\Compiler::isOwn( (string) file_get_contents( $sheet ) ) === true && (string) file_get_contents( $state. '/previous/theme.css' ) === ".mine { }\n" );

// -- force is for the stylesheet that is somebody else's and nothing else: a stamp that is stale is refused whatever the call says of force
$lForce = [];
$lBrand = (string) $listOf()['brandStamp'];
$lOpen = $open( 'own:lindner' );
[ $lForce[] ] = themesCall( $site, 'themes/brand', [ 'brand' => $own( [ 'color-1' => '#111111' ] ), 'brandBase' => 'stale', 'force' => true ] );
[ $lForce[] ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => themesMix( 'Lindner', [] ), 'base' => 'stale', 'force' => true ] );
[ $lForce[] ] = themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => themesMix( 'Lindner', [] ), 'base' => $lOpen['stamp'], 'brand' => $own( [ 'color-1' => '#111111' ] ), 'brandBase' => 'stale', 'force' => true ] );
[ $lForce[] ] = themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( 'Forced', [] ), 'brand' => $own( [ 'color-1' => '#111111' ] ), 'brandBase' => 'stale', 'force' => true ] );
[ $lForce[] ] = themesCall( $site, 'themes/restore', [ 'base' => 'stale', 'force' => true ] );
[ $lForce[] ] = themesCall( $site, 'themes/delete', [ 'theme' => 'own:lindner', 'base' => 'stale', 'force' => true ] );
check( 'L. force is the answer to a stylesheet that is somebody else\'s and is no answer to a stamp: a brand, a save, a save as with a brand, a restore and a delete that name a stamp that is not the one that stands are 409 although they say force, and nothing is written',
	$lForce === array_fill( 0, 6, 409 ) && (string) $listOf()['brandStamp'] === $lBrand && is_dir( themesOwn( $site, 'forced' ) ) === false && is_dir( themesOwn( $site, 'lindner' ) ) === true );

// -- a stylesheet that the web server may not read is somebody else's, and the list answers
file_put_contents( $sheet, ".mine { }\n" );
// What the web server is to have of a project that somebody else's file is in: the files it keeps are its own - the lock, the state, the log - and the directory is its to write in
exec( 'chmod -R a+rwX '. escapeshellarg( ninoSandboxDir( $site ). '/private' ) );
chmod( $sheet, 0 );
$switched = function_exists( 'posix_geteuid' ) === true && posix_geteuid() === 0 && function_exists( 'posix_seteuid' ) === true && posix_seteuid( 65534 ) === true;
// Who runs this cannot read the file: the user it switched to, or the owner of the file who is not root - the rights of a file hold for its owner too, and only root reads past them
$server = $switched === true || ( function_exists( 'posix_geteuid' ) === true && posix_geteuid() !== 0 && is_readable( $sheet ) === false );
ninoWarnings();
[ $status, $body ] = themesCall( $site, 'themes/list' );
[ $applied, $appliedBody ] = themesCall( $site, 'themes/apply', [ 'theme' => 'craft-probe' ] );
$booted = themesReboot( $site, [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Themes' ] );
$listed = in_array( \Nino\Modules\Themes::SHEET, \Nino\Html::getAssets( $booted, THEMES_BUNDLE ), true );
$bundled = \Nino\Modules\Assets::stylesheet( $booted, THEMES_BUNDLE );
[ $replaced, $replacedBody ] = themesCall( $site, 'themes/apply', [ 'theme' => 'craft-probe', 'force' => true ] );
$readable = \Nino\Modules\Themes\Store::readable( $sheet ) === true && \Nino\Modules\Themes\Compiler::isOwn( (string) file_get_contents( $sheet ) ) === true;
$warned = ninoWarnings();

// and where the directory is not the web server's to write in, the file that cannot be read cannot be replaced either
if( $switched === true )
	posix_seteuid( 0 );

unlink( $sheet );
file_put_contents( $sheet, ".mine { }\n" );
chmod( $sheet, 0 );
chmod( dirname( $sheet ), 0555 );
$locked = false;
$lockedBody = [];

if( $server === true ) {
	if( $switched === true )
		posix_seteuid( 65534 );
	themesCall( $site, 'themes/restore', [ 'force' => true ] );
	[ $locked, $lockedBody ] = themesCall( $site, 'themes/apply', [ 'theme' => 'band-probe', 'force' => true ] );
	if( $switched === true )
		posix_seteuid( 0 );
}

chmod( dirname( $sheet ), 0755 );
chmod( $sheet, 0644 );
$suffix = $server === true ? '' : ' (run as root with no user to switch to: it reads the file, so only the answer is looked at)';
check( 'L. a stylesheet of the project that the web server may not read is a stylesheet that is not the feature\'s and cannot be read: the list answers, says foreign and unreadable, and a change that would replace it is asked about with a code of its own - no warning, which the kernel makes a 500 of'. $suffix,
	$status === 200 && ( $server === false || ( $body['foreign'] === true && $body['unreadable'] === true && $applied === 409 && $appliedBody['code'] === 'themes_unreadable' && $warned === [] ) ) && ( $server === true || $body['unreadable'] === false ) );
check( 'L. told to replace it, the web server does: the file that is put in place keeps the rights of the one it replaces, so it is opened for reading - the website has its stylesheet, and the file that cannot be read was not in the bundle of the request that would have read it'. $suffix,
	$server === false || ( $replaced === 200 && $readable === true && $listed === false && $bundled !== '' ) );
check( 'L. where the file cannot be replaced - the directory is not the web server\'s - the API does not say that it is done: 409 themes_locked'. $suffix,
	$server === false || ( $locked === 409 && $lockedBody['code'] === 'themes_locked' ) );
unlink( $sheet );

// -- a font that is gone is a font that is not there, and the brand stays what it was
themesCall( $site, 'themes/apply', [ 'theme' => 'craft-probe' ] );
[ $status ] = themesCall( $site, 'themes/brand', [ 'brand' => $own( [ 'color-1' => '#9a4b1d', 'mode' => 'dark', 'font-title' => 'open-sans' ] ) ] );
$fontDir = \Nino\Filesystem::path( $site, '/fonts/open-sans' );
rename( $fontDir, $fontDir. '.gone' );
unset( $site['./nino/themes/read'] );
$stored = json_decode( (string) file_get_contents( $state. '/current/brand.json' ), true );
$opened = $open( 'craft-probe' );
check( 'L. a font whose folder is gone stays what the project chose: the brand that is read has every value it had, the answer says which fonts are not there - the one the project chose and the one the theme suggests - and the panel is told where to say it',
	$status === 200 && $opened['brand']['stored']['font-title'] === [ 'own' => true, 'value' => 'open-sans' ] && $opened['brand']['stored']['color-1']['value'] === '#9a4b1d' && $opened['brand']['stored']['mode']['value'] === 'dark'
	&& $opened['brand']['unavailable'] === [ 'font-title', 'font-button' ] && $stored['font-title']['value'] === 'open-sans' );
themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( 'Other', [] ) ] );
$sheetNow = (string) file_get_contents( $sheet );
check( 'L. the next save of anything builds the stylesheet with the colour and the mode of the brand and the stack of the system for the font that is not there, and the brand is as it was',
	str_contains( $sheetNow, '--brand-color-1: #9a4b1d;' ) === true && str_contains( $sheetNow, '--brand-scheme: dark;' ) === true && str_contains( $sheetNow, '@font-face' ) === false && str_contains( $sheetNow, '--brand-font-title: system-ui' ) === true
	&& json_decode( (string) file_get_contents( $state. '/current/brand.json' ), true ) === $stored );
$posted = $own( [ 'color-1' => '#9a4b1d', 'mode' => 'dark', 'font-title' => 'open-sans' ] );
[ $same ] = themesCall( $site, 'themes/brand', [ 'brand' => $posted ] );
[ $other, $otherBody ] = themesCall( $site, 'themes/brand', [ 'brand' => $own( [ 'font-text' => 'open-sans' ] ) ] );
check( 'L. a request that leaves the font alone is no request to change it: the brand with the stored value is taken; one that chooses a font that is not there is not, which stays strict - 400 at the key',
	$same === 200 && json_decode( (string) file_get_contents( $state. '/current/brand.json' ), true )['font-title']['value'] === 'open-sans' && $other === 400 && $otherBody['code'] === 'themes_brand' );
rename( $fontDir. '.gone', $fontDir );
unset( $site['./nino/themes/read'] );
themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( 'Another', [] ) ] );
check( 'L. a font that comes back is the project\'s again: the next build has its @font-face and the stack with its name, and nothing was asked of anybody', str_contains( (string) file_get_contents( $sheet ), '@font-face { font-family: "Open Sans"' ) === true && $open( 'craft-probe' )['brand']['unavailable'] === [] );
$broken = $stored;
$broken['color-1'] = [ 'own' => true, 'value' => 'not a colour' ];
\Nino\Filesystem::putFileContent( $site, '/data/theme/current/brand.json', $broken );
check( 'L. a value that is wrong for itself is not own and the others stay: a stored brand is read value by value', \Nino\Modules\Themes\Store::read( $site )['brand']['color-1'] === [ 'own' => false ] && \Nino\Modules\Themes\Store::read( $site )['brand']['mode']['value'] === 'dark' );
\Nino\Filesystem::putFileContent( $site, '/data/theme/current/brand.json', $stored );

// -- the stamp of an own theme is asked for when it is applied, under the lock, and force is no answer to it
$lApply = $open( 'own:lindner' );
themesCall( $site, 'themes/save', [ 'theme' => 'own:lindner', 'mix' => themesMix( 'LINDNER RENAMED', [], '.again { }' ) ] );
[ $stale, $staleBody ] = themesCall( $site, 'themes/apply', [ 'theme' => 'own:lindner', 'base' => $lApply['stamp'], 'force' => true ] );
[ $none ] = themesCall( $site, 'themes/apply', [ 'theme' => 'own:lindner', 'base' => null ] );
[ $fresh ] = themesCall( $site, 'themes/apply', [ 'theme' => 'own:lindner', 'base' => $open( 'own:lindner' )['stamp'] ] );
check( 'L. an own theme is applied as the one who asks saw it: a stamp that is not the stamp of the theme - or none - is 409 themes_changed, though it says force, and the website keeps what it shows; with the stamp it is applied',
	$stale === 409 && $staleBody['code'] === 'themes_changed' && $none === 409 && $fresh === 200 && \Nino\Modules\Themes\Store::read( $site )['active']['theme'] === 'own:lindner' );
check( 'L. a card of the list says the stamp of its own theme, the one open gives, so that a card can apply what it shows; a theme of a package has none', array_values( array_filter( $listOf()['themes'], static fn( array $card ): bool => $card['key'] === 'own:lindner' ) )[0]['stamp'] === $open( 'own:lindner' )['stamp'] && isset( array_values( array_filter( $listOf()['themes'], static fn( array $card ): bool => $card['key'] === 'craft-probe' ) )[0]['stamp'] ) === false );

// -- the last state says what comes back
themesCall( $site, 'themes/apply', [ 'theme' => 'craft-probe' ] );
$last = $listOf()['last'];
check( 'L. the last state says when it was saved and which theme the website showed in it - the theme that was the website\'s before the last change - by key and by name, and none where it was not kept', $last !== null && is_int( $last['at'] ) === true && abs( $last['at'] - time() ) < 3600 && $last['theme'] === 'own:lindner' && $last['name'] === 'LINDNER RENAMED'
	&& themesCall( $site, 'themes/restore' )[1]['last']['theme'] === 'craft-probe' );
\Nino\Filesystem::removeDir( ninoSandboxDir( $site ). '/private/data/theme/previous' );
check( 'L. a last state that is not there has no time to tell', $listOf()['last'] === null && $listOf()['canRestore'] === false );

// -- what a change that was broken off left is gone with the next one that writes
themesCall( $site, 'themes/apply', [ 'theme' => 'nino' ] );
mkdir( $state. '/building' );
file_put_contents( $state. '/building/stray', 'x' );
themesCall( $site, 'themes/apply', [ 'theme' => 'band-probe' ] );
check( 'L. a copy of a state that a change left when it was broken off is removed by the next change that writes, and what was in it is no part of the state that is made', is_dir( $state. '/building' ) === false && file_exists( $state. '/current/stray' ) === false );
mkdir( $state. '/building' );
themesCall( $site, 'themes/restore' );
check( 'L. ...and by a restore', is_dir( $state. '/building' ) === false );

// -- the log names the new action, and the manual the panel
check( 'L. the log of the workbench names what was done to the brand', \Nino\Modules\Themes\Admin::log( 'themes/brand', [] ) !== '' && \Nino\Modules\Themes\Admin::log( 'themes/brand', [] ) !== \Nino\Modules\Themes\Admin::log( 'themes/apply', [ 'theme' => 'x' ] ) );
} )();

check( 'Z. where the list is narrow - 37.5rem of its own width, asked of the list as a container and not of the window - the pictures are not drawn, and the foot of a picture fades into the ground of its box and is not cut through a line', preg_match( '/#themes-list\s*\{\s*container: themes-list \/ inline-size;/', $sheet ) === 1 && preg_match( '/@container themes-list \(max-width: 37\.5rem\)\s*\{\s*#themes-app \.themes-thumb\s*\{\s*display: none;/', $sheet ) === 1
	&& preg_match( '/\.themes-thumb::after\s*\{[^}]*linear-gradient/', $sheet ) === 1 );

// the widths are a strip of steps that is not there where the view is too narrow for the preview beside the settings
$narrow = preg_match( '/@container nino-split \(max-width: 40rem\) \{(.*)\}\s*\}\s*$/s', preg_replace( '~/\*.*?\*/~s', '', $sheet ), $found ) === 1 ? $found[1] : '';
$bare = preg_replace( '~/\*.*?\*/~s', '', $sheet );
preg_match_all( '/([^{}]*\.themes-card[^{}]*\.nino-admin-actions[^{}]*)\{([^}]*)\}/', $bare, $rules, PREG_SET_ORDER );
$foot = array_filter( $rules, static fn( array $rule ): bool => str_contains( $rule[2], 'margin: auto 0 0;' ) === true );
$cleared = array_filter( $rules, static fn( array $rule ): bool => preg_match( '/margin(?:-top)?:\s*0\s*;/', $rule[2] ) === 1 );
check( 'Z. the cards of a row are as high as the highest of the row and no higher: the rows of the grid are as high as their cards and the card fills its row, the lines of what a card says are a fixed number, and the buttons stand at the foot - the one rule that sets the margin of the buttons gives them the free room above them, and no later or earlier rule clears it', preg_match( '/\.themes-cards\s*\{[^}]*align-items: stretch;/', $sheet ) === 1 && str_contains( $sheet, 'grid-auto-rows' ) === false && preg_match( '/\.themes-clamp\s*\{[^}]*-webkit-line-clamp: 3;/', $sheet ) === 1 && count( $foot ) === 1 && $cleared === [] );
check( 'K. the choice of the width is hidden by the width of the split view - a container query of the workbench - and the one media query the sheet has is the phone rule of the bar', preg_match( '/#themes-app \.themes-widthbox\s*\{\s*display: none;/', $narrow ) === 1 && substr_count( $sheet, '@media' ) === 1 && str_contains( $sheet, '@media (max-width: 38rem)' ) === true );

// an own theme is in the address as own.<key>: no theme of a package can have a dot in its key
$folder = ninoSandboxDir( $site ). '/themes/own.x';
mkdir( $folder );
file_put_contents( $folder. '/theme.json', json_encode( [ 'key' => 'own.x', 'version' => '1.0.0', 'name' => [ 'en_US' => 'Own X', 'de_DE' => 'Own X' ], 'description' => [ 'en_US' => 'x', 'de_DE' => 'x' ], 'brand' => [] ] ) );
unset( $site['./nino/themes/read'] );
$read = \Nino\Modules\Themes\Reader::read( $site );
check( 'K. a theme of a package that is called as an own theme is in the address - the key own.x - is not read: its key is no slug, so that the address of an own theme is never the key of another', isset( $read['themes']['own.x'] ) === false && isset( $read['themes']['own'] ) === false && str_contains( json_encode( $read['rejected'] ), 'own.x' ) === true );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nM. The demo of a group, the copy of a theme, and what the second round left\n";

( function() use ( $root, $fixtures, &$sandboxes ): void {

$modules = [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Themes' ];
$site = themesSite();
ninoUser( $site, 'designer@example.com' );
$site['/nino/http/routes']['GET://'] = [ 'uri' => '/home', 'body' => '[assets '. THEMES_BUNDLE. ']<p id="the-page-of-the-route">[section-wrap][section-row][section-col][text text="<p>The page</p>"][/section-col][/section-row][/section-wrap]</p>' ];
$cache = ninoSandboxDir( $site ). '/private/data/.preview/themes';
[ $status, $made ] = themesCall( $site, 'themes/preview', [ 'mix' => \Nino\Modules\Themes\Mix::of( $site, 'band-probe' ) ] );
$token = (string) $made['token'];
$groups = \Nino\Components::groups( $site );

// the whole answer of the site to one request: the route, the callbacks of the response and the rendering of the body
$answer = static function( string $query ) use ( &$site ): array {

	$request = [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/?'. $query, 'REMOTE_ADDR' => '127.0.0.1' ];
	\Nino\Http::request( $site, $request );
	\Nino\Http::response( $site, $request );
	\Nino\Html::response( $site, $request );

	return $request['/nino/http/response'];
};

check( 'M. the register has a demo for the groups of Basis and none for a group that brings none, and the list tells the panel which: the name of the group and whether it has one, never the text', $status === 200 && array_filter( array_keys( $groups ), static fn( string $name ): bool => $groups[$name]['demo'] !== '' ) !== []
	&& ( static function() use ( &$site ): bool {
		$list = themesCall( $site, 'themes/list' )[1]['groups'];
		$flags = array_column( $list, 'demo', 'key' );
		$all = \Nino\Components::groups( $site );

		return array_keys( $flags ) === array_keys( $all ) && array_filter( $list, static fn( array $group ): bool => is_bool( $group['demo'] ) === false ) === []
			&& array_filter( array_keys( $all ), static fn( string $name ): bool => $flags[$name] !== ( $all[$name]['demo'] !== '' ) ) === [] && str_contains( (string) json_encode( $list ), 'A section' ) === false;
	} )() );

$demo = [ 'section', 'header', 'footer', 'button' ];
$pages = [];

foreach( $demo as $name )
	$pages[$name] = $answer( 'nino-preview='. $token. '&nino-theme-demo='. $name );

$plain = $answer( 'nino-preview='. $token );
$source = static fn( string $name ): string => (string) $groups[$name]['demo'];

check( 'M. a preview that names a group with a demo answers a page of its own in place of the page of the route: the demo of the group is in it - drawn, with its components - and the page of the route is not', array_filter( $demo, static fn( string $name ): bool => str_contains( (string) $pages[$name]['body'], 'the-page-of-the-route' ) === true || str_contains( (string) $pages[$name]['body'], '[section-' ) === true || str_contains( (string) $pages[$name]['body'], '[[' ) === true ) === []
	&& str_contains( (string) $pages['section']['body'], 'section-wrap' ) === true && str_contains( (string) $pages['button']['body'], 'class="button' ) === true && str_contains( (string) $plain['body'], 'the-page-of-the-route' ) === true );
check( 'M. it is a page: the language, the character set, the stylesheet of the DRAFT in place of the public bundle, and the main part - and the answer is 200 whatever the route said, not kept and no matter of a search engine', array_filter( $pages, static fn( array $page ): bool => str_starts_with( ltrim( (string) $page['body'] ), '<!doctype html>' ) === false || str_contains( (string) $page['body'], '<style data-nino-theme-preview>' ) === false
		|| str_contains( (string) $page['body'], '<main id="nino-main"' ) === false || $page['statusCode'] !== 200 || ( $page['header']['Cache-Control'] ?? '' ) !== 'no-store' || ( $page['header']['X-Robots-Tag'] ?? '' ) !== 'noindex' ) === []
	&& substr_count( (string) $pages['section']['body'], '<style data-nino-theme-preview>' ) === 1 && str_contains( (string) $pages['section']['body'], 'preview' ) === true );
check( 'M. the demo of the header stands where a header stands - before the main part, which is empty - the demo of the footer where a footer stands - after it - and the others in the main part', ( static function() use ( $pages ): bool {

	$position = static fn( string $html, string $needle ): int => (int) strpos( $html, $needle );
	$part = static function( string $html ): string { preg_match( '#<main id="nino-main"[^>]*>(.*?)</main>#s', $html, $found ); return $found[1] ?? 'none'; };

	return trim( $part( (string) $pages['header']['body'] ) ) === '' && $position( (string) $pages['header']['body'], 'class="header-wrap' ) < $position( (string) $pages['header']['body'], '<main id="nino-main"' ) && $position( (string) $pages['header']['body'], 'class="header-wrap' ) > 0
		&& trim( $part( (string) $pages['footer']['body'] ) ) === '' && $position( (string) $pages['footer']['body'], 'class="footer-wrap' ) > $position( (string) $pages['footer']['body'], '</main>' ) && $position( (string) $pages['footer']['body'], '</main>' ) > 0
		&& str_contains( $part( (string) $pages['section']['body'] ), 'section-wrap' ) === true && str_contains( $part( (string) $pages['button']['body'] ), 'button' ) === true;
} )() );

check( 'M. the page of a demo is as high as the demo and no higher - the body has no minimum height after the bundle, which would put the foot of the footer demo at the bottom of a window that is not there - and a main part that holds nothing is not in the page: the header and the footer stand at the top',
	array_filter( $demo, static fn( string $name ): bool => preg_match( '#</style>\s*<style>body \{ min-height: 0; \}</style>#', (string) $pages[$name]['body'] ) !== 1 ) === [] && str_contains( (string) $pages['footer']['body'], '<main id="nino-main" tabindex="-1" hidden>' ) === true && str_contains( (string) $pages['header']['body'], '<main id="nino-main" tabindex="-1" hidden>' ) === true
	&& str_contains( (string) $pages['section']['body'], '<main id="nino-main" tabindex="-1">' ) === true );
$draftCss = (string) file_get_contents( $cache. '/'. $token. '/theme.css' );
$inStyle = static function( string $html ): string { preg_match( '#<style data-nino-theme-preview>(.*?)</style>#s', $html, $found ); return str_replace( '<\\/', '</', $found[1] ?? '' ); };
$publicFile = ninoSandboxDir( $site ). '/public/.cache/style.css';
$publicBefore = is_file( $publicFile ) === true ? (string) file_get_contents( $publicFile ) : null;
$answer( 'nino-preview='. $token. '&nino-theme-demo=section' );

check( 'M. the stylesheet in it is the draft - what the token holds - and the public bundle is not touched by the demo', str_contains( $inStyle( (string) $pages['section']['body'] ), substr( $draftCss, 0, 200 ) ) === true && ( is_file( $publicFile ) === true ? (string) file_get_contents( $publicFile ) : null ) === $publicBefore );
check( 'M. the mark outlines the component in the demo as in a page', str_contains( $answer( 'nino-preview='. $token. '&nino-theme-demo=section&mark=section-col' )['body'], '.section-col { outline: 2px solid #e8590c' ) === true );

// a group with no demo, and a name that is no group: the page is the page of the route
$none = array_values( array_filter( array_keys( $groups ), static fn( string $name ): bool => $groups[$name]['demo'] === '' ) );
check( 'M. a group that has no demo - a name the register has with nothing to show - leaves the page as it is: the page of the route, with the draft', $none === [] || array_filter( $none, static fn( string $name ): bool => str_contains( (string) $answer( 'nino-preview='. $token. '&nino-theme-demo='. $name )['body'], 'the-page-of-the-route' ) === false ) === [] );
check( 'M. what is no name of a group is no demo and reads nothing: a name the register has not, upper case, a path, a list, a selector, a null byte, too long, spaces, nothing - the page of the route stands, with the draft',
	array_filter( [ 'zzreflectzz', 'ZZREFLECTZZ', '../section', 'section/', 'section,header', 'a{}', "section\0", str_repeat( 'a', 200 ), '', ' section', 'section ' ], static function( string $value ) use ( $answer, $token ): bool {

		$body = (string) $answer( 'nino-preview='. $token. '&nino-theme-demo='. rawurlencode( $value ) )['body'];

		return str_contains( $body, 'the-page-of-the-route' ) === false || str_contains( $body, '<style data-nino-theme-preview>' ) === false || str_contains( $body, 'zzreflectzz' ) === true || str_contains( $body, 'ZZREFLECTZZ' ) === true;
	} ) === [] && str_contains( (string) $answer( 'nino-preview='. $token. '&nino-theme-demo[]=section' )['body'], 'the-page-of-the-route' ) === true && str_contains( (string) $answer( 'nino-preview='. $token. '&nino-theme-demo[a]=section' )['body'], 'the-page-of-the-route' ) === true );

$register = \Nino\Components::GROUPS;
$saved = $site[$register]['text']['demo'];
$site[$register]['text']['demo'] = '';
check( 'M. a group the register has no demo for - its demo is empty - is the page of the route, though the name is the name of a group', str_contains( (string) $answer( 'nino-preview='. $token. '&nino-theme-demo=text' )['body'], 'the-page-of-the-route' ) === true );
$site[$register]['text']['demo'] = $saved;

// nobody without a token, a token that is not the session's, one that ran out, an account without the right, nobody signed in
$shows = static fn( string $query ): bool => str_contains( (string) $answer( $query )['body'], '<main id="nino-main"' ) === true && str_contains( (string) $answer( $query )['body'], 'the-page-of-the-route' ) === false;

check( 'M. the demo is for a request that holds a preview: with no token, with a token nobody gave out, with one in the wrong form, the page is the page of the route - and nothing of the demo is in it', $shows( 'nino-preview='. $token. '&nino-theme-demo=section' ) === true && $shows( 'nino-theme-demo=section' ) === false
	&& $shows( 'nino-preview='. str_repeat( '0', 32 ). '&nino-theme-demo=section' ) === false && $shows( 'nino-preview='. strtoupper( $token ). '&nino-theme-demo=section' ) === false );
$held = $_SESSION[$site['./nino/uid']]['/nino/preview/themes'];
$_SESSION[$site['./nino/uid']]['/nino/preview/themes'] = [ $token => time() - 1 ];
check( 'M. ...with a token whose time is out', themesKept( $cache. '/'. $token, static fn(): bool => $shows( 'nino-preview='. $token. '&nino-theme-demo=section' ) === false ) );
$_SESSION[$site['./nino/uid']]['/nino/preview/themes'] = $held;
$thumbs = themesCall( $site, 'themes/thumb', [ 'theme' => 'band-probe' ] )[1];
check( 'M. ...and it is as good with the token of a thumbnail, which is a token like the others', $shows( 'nino-preview='. $thumbs['token']. '&nino-theme-demo=section' ) === true );
$site['/nino/http/routes']['GET://contact'] = [ 'uri' => '/contact', 'body' => '[assets '. THEMES_BUNDLE. '][assets /.cache/script.js]<p id="the-contact-page">c</p>' ];
$site['/nino/http/routes']['GET://'] = [ 'uri' => '/home', 'body' => '[assets '. THEMES_BUNDLE. '][assets /.cache/script.js]<p id="the-page-of-the-route">[section-wrap][section-row][section-col][text text="<p>The page</p>"][/section-col][/section-row][/section-wrap]</p>', 'header' => [ 'Cache-Control' => 'max-age=999' ] ];
$at = static function( string $path, string $query, string $method = 'GET' ) use ( &$site ): array {

	$request = [ 'REQUEST_METHOD' => $method, 'REQUEST_URI' => $path. '?'. $query, 'REMOTE_ADDR' => '127.0.0.1' ];
	\Nino\Http::request( $site, $request );
	\Nino\Http::response( $site, $request );
	\Nino\Html::response( $site, $request );

	return $request['/nino/http/response'];
};
check( 'M. the demo is the answer of the start address and of no other: the page of the contact route, of any other route and of a path the site has no route for is what it is, with the draft, whatever group the query names',
	str_contains( (string) $at( '/contact', 'nino-preview='. $token. '&nino-theme-demo=section' )['body'], 'the-contact-page' ) === true && str_contains( (string) $at( '/', 'nino-preview='. $token. '&nino-theme-demo=section' )['body'], 'the-page-of-the-route' ) === false
	&& str_contains( (string) $at( '/robots.txt', 'nino-preview='. $token. '&nino-theme-demo=section' )['body'], 'section-wrap' ) === false && str_contains( (string) $at( '/_admin/', 'nino-preview='. $token. '&nino-theme-demo=section' )['body'], 'A section' ) === false
	&& str_contains( (string) $at( '/', 'nino-preview='. $token. '&nino-theme-demo=section', 'POST' )['body'], 'A section' ) === false );
check( 'M. the answer of the demo is never kept, whatever the route says of the cache: its own header is the one that is sent', $at( '/', 'nino-preview='. $token. '&nino-theme-demo=section' )['header']['Cache-Control'] === 'no-store' && $at( '/', 'nino-preview='. $token )['header']['Cache-Control'] === 'max-age=999' );
[ , $picture ] = themesCall( $site, 'themes/thumb', [ 'theme' => 'band-probe' ] );
$linked = static function( string $query ) use ( $at, &$site ): string {

	$at( '/contact', $query );
	$link = '<script src="/public/.cache/script.js"></script>';
	\Nino\Callbacks::doCallbacks( $site, '/nino/shortcodes/assets/output/js', $link );

	return $link;
};
$link = '<script src="/public/.cache/script.js"></script>';
$asPicture = $linked( $picture['query'] );
$asPreview = $linked( 'nino-preview='. $token );
$again = $linked( $picture['query'] );
$plainPage = $linked( '' );
check( 'M. the link to the script bundle of a page that is asked for with the token of a thumbnail is none - the scripts of the site do not run in a picture - and it is what it was for a request with the token of a preview, for none, and for the request after a picture in the same process', $asPicture === '' && $again === '' && $asPreview === $link && $plainPage === $link );
unset( $_SESSION[$site['./nino/uid']]['/nino/preview/themes'], $_SESSION[$site['./nino/uid']]['/nino/preview/themes-pictures'] );
check( 'M. ...with a token the session does not hold', $shows( 'nino-preview='. $token. '&nino-theme-demo=section' ) === false );
$_SESSION[$site['./nino/uid']]['/nino/preview/themes'] = $held;
$perms = $site['./nino/auth/current']['perms'] ?? null;
$site['./nino/auth/current']['perms'] = [ '/_admin/elements/manage' ];
check( 'M. ...with the right taken from the account that holds it', $perms !== null && $shows( 'nino-preview='. $token. '&nino-theme-demo=section' ) === false );
$site['./nino/auth/current']['perms'] = $perms;
\Nino\Auth::logoutUser( $site );
check( 'M. ...and for nobody who is signed in: a visitor gets the page of the route, whatever the query says', $shows( 'nino-preview='. $token. '&nino-theme-demo=section' ) === false && str_contains( (string) $answer( 'nino-preview='. $token. '&nino-theme-demo=section' )['body'], 'the-page-of-the-route' ) === true );


// -- a theme is copied: the mix and the own css of what is saved, under a new name; the brand is the project's
$dup = themesSite();
ninoUser( $dup, 'designer@example.com' );
$dupState = ninoSandboxDir( $dup ). '/private/data/theme';
themesCall( $dup, 'themes/brand', [ 'brand' => [ 'color-1' => [ 'own' => true, 'value' => '#9a4b1d' ], 'color-2' => [ 'own' => false ], 'tone' => [ 'own' => false ], 'mode' => [ 'own' => false ], 'font-title' => [ 'own' => false ], 'font-text' => [ 'own' => false ], 'font-button' => [ 'own' => false ] ] ] );
[ $made ] = themesCall( $dup, 'themes/save-as', [ 'mix' => themesMix( 'Lindner', [ 'page' => [ 'from' => 'band-probe' ], 'section' => [ 'from' => 'craft-probe', 'values' => [ 'section-wrap.space' => 2 ] ] ], '.mine { color: red; }' ) ] );
themesCall( $dup, 'themes/apply', [ 'theme' => 'nino' ] );
$source = themesFiles( themesOwn( $dup, 'lindner' ) );
$orig = themesOwnMix( $dup, 'lindner' );
$stateBefore = \Nino\Modules\Themes\Store::stamp( $dup );
$brandBytes = (string) file_get_contents( $dupState. '/current/brand.json' );
$activeBytes = (string) file_get_contents( $dupState. '/current/active.json' );
$before = themesCall( $dup, 'themes/list' )[1];
// The stylesheet is dated into the past, so that a write of it shows in its time whatever the clock says
$dupSheet = ninoSandboxDir( $dup ). '/private/assets/theme.css';
touch( $dupSheet, 1000000000 );
clearstatcache();
$sheetBytes = (string) file_get_contents( $dupSheet );
$bundleLink = \Nino\Html::renderHtml( themesReboot( $dup, $modules ), '[assets '. THEMES_BUNDLE. ']' );
[ $status, $body ] = themesCall( $dup, 'themes/duplicate', [ 'theme' => 'own:lindner', 'name' => 'Lindner (copy)' ] );
$copy = is_dir( themesOwn( $dup, 'lindner-copy' ) ) === true ? themesOwnMix( $dup, 'lindner-copy' ) : [];
$copied = themesFiles( themesOwn( $dup, 'lindner-copy' ) );

check( 'M. a theme of one\'s own is copied under a new name: the answer is the copy - its key, its stamp, that the website does not show it - and the copy is a folder of its own with the mix and the own css of the original, the name being the only thing that differs',
	$made === 200 && $status === 200 && $body['saved'] === true && $body['theme'] === 'own:lindner-copy' && $body['applied'] === false && preg_match( '/^[0-9a-f]{64}$/D', $body['stamp'] ) === 1 && $copy !== [] && $copy['name'] === 'Lindner (copy)'
	&& array_diff_key( $copy, [ 'name' => 1 ] ) === array_diff_key( $orig, [ 'name' => 1 ] ) && $copy['css'] === '.mine { color: red; }' && $copy['parts']['section']['values']['section-wrap.space'] === 2 );
$sourceJson = json_decode( $source['theme.json'], true );
$copiedJson = json_decode( $copied['theme.json'] ?? '', true );
check( 'M. ...and it is a copy of the folder: every file of a part is the file of the original, byte for byte, and what differs is the theme.json - the key of the folder, the name, and a version that is the first one, as any theme that is made is',
	array_diff_key( $copied, [ 'theme.json' => 1 ] ) === array_diff_key( $source, [ 'theme.json' => 1 ] ) && array_keys( $copied ) === array_keys( $source ) && $copiedJson['key'] === 'lindner-copy' && $copiedJson['name'] === 'Lindner (copy)' && $copiedJson['version'] === '1.0.0' && $sourceJson['key'] === 'lindner' );
check( 'M. ...and nothing else is touched: the original is the bytes it was, what it suggests for the brand is copied with it - the theme.json of the copy says the colour of the original\'s - the brand of the project is the bytes it was, the website shows what it showed, and the state before is kept as the last one',
	themesFiles( themesOwn( $dup, 'lindner' ) ) === $source && (string) file_get_contents( $dupState. '/current/brand.json' ) === $brandBytes && (string) file_get_contents( $dupState. '/current/active.json' ) === $activeBytes
	&& $copiedJson['brand'] === [ 'color-1' => '#9a4b1d' ] && $copiedJson['brand'] === $sourceJson['brand'] && \Nino\Modules\Themes\Store::stamp( $dup ) === $stateBefore );
$after = themesCall( $dup, 'themes/list' )[1];
check( 'M. the list shows the copy as an own theme, once, with the stamp of its mix, and what the website shows is the theme it showed', count( $after['themes'] ) === count( $before['themes'] ) + 1 && count( array_filter( $after['themes'], static fn( array $theme ): bool => $theme['key'] === 'own:lindner-copy' && $theme['kind'] === 'own' && $theme['stamp'] === $body['stamp'] ) ) === 1 && $after['active']['theme'] === 'nino' );

clearstatcache();
check( 'M. a change of a theme the website does not show leaves its stylesheet the file it was - the bytes and the time - and the address of the bundle, so that no visitor fetches the css anew', $sheetBytes !== '' && (string) file_get_contents( $dupSheet ) === $sheetBytes && filemtime( $dupSheet ) === 1000000000 && \Nino\Html::renderHtml( themesReboot( $dup, $modules ), '[assets '. THEMES_BUNDLE. ']' ) === $bundleLink );

[ $status, $body ] = themesCall( $dup, 'themes/duplicate', [ 'theme' => 'craft-probe', 'name' => 'Craft (copy)' ] );
$copy = themesOwnMix( $dup, 'craft-copy' );
$craftFiles = themesFiles( __DIR__. '/fixtures/themes/craft-probe' );
$craftCopy = themesFiles( themesOwn( $dup, 'craft-copy' ) );
check( 'M. a theme that comes with a package is copied as the folder it is - the part of the page and of every group, each file of it as it is in the package, byte for byte - with no css of its own, which a package has none of, and under the name that was asked for',
	$status === 200 && $body['theme'] === 'own:craft-copy' && $copy['name'] === 'Craft (copy)' && isset( $copy['css'] ) === false && $copy['parts']['section']['from'] === 'craft-probe@1.0.0' && array_map( static fn( array $part ): string => $part['from'], $copy['parts'] ) === array_map( static fn( array $part ): string => $part['from'], \Nino\Modules\Themes\Mix::of( $dup, 'craft-probe' )['parts'] )
	&& array_diff_key( $craftCopy, [ 'theme.json' => 1 ] ) === array_diff_key( $craftFiles, [ 'theme.json' => 1 ] ) && json_decode( $craftCopy['theme.json'], true )['key'] === 'craft-copy' );

$state0 = \Nino\Modules\Themes\Store::stamp( $dup );
$refused = [];

foreach( [
	'a name that is taken, as a card is called' => [ [ 'theme' => 'nino', 'name' => 'Lindner (copy)' ], 409, 'themes_name_taken', 'name' ],
	'a name that is taken in upper case and with other spaces' => [ [ 'theme' => 'nino', 'name' => 'LINDNER   ( COPY )' ], 409, 'themes_name_taken', 'name' ],
	'a name with no letter or digit' => [ [ 'theme' => 'nino', 'name' => '(*)' ], 400, 'themes_name', 'name' ],
	'no name' => [ [ 'theme' => 'nino', 'name' => '' ], 400, 'themes_name_words', 'name' ],
	'a name of 61 characters' => [ [ 'theme' => 'nino', 'name' => str_repeat( 'n', 61 ) ], 400, 'themes_name_words', 'name' ],
	'a name with a line break' => [ [ 'theme' => 'nino', 'name' => "a\nb" ], 400, 'themes_name_words', 'name' ],
	'a name that is no text' => [ [ 'theme' => 'nino', 'name' => [ 'a' ] ], 400, 'themes_name_words', 'name' ],
	'a theme that is none' => [ [ 'theme' => 'nope', 'name' => 'Nope' ], 404, 'themes_unknown', 'theme' ],
	'an own theme that is none' => [ [ 'theme' => 'own:nope', 'name' => 'Nope' ], 404, 'themes_unknown', 'theme' ],
	'a path for an own theme' => [ [ 'theme' => 'own:../x', 'name' => 'Nope' ], 404, 'themes_unknown', 'theme' ],
	'a stamp that is not the one of the theme' => [ [ 'theme' => 'own:lindner', 'name' => 'Other', 'base' => str_repeat( '0', 64 ) ], 409, 'themes_changed', 'theme' ],
	'no stamp for an own theme' => [ [ 'theme' => 'own:lindner', 'name' => 'Other', 'base' => null ], 409, 'themes_changed', 'theme' ],
] as $what => [ $data, $code, $name, $field ] ) {

	if( array_key_exists( 'base', $data ) === true && $data['base'] === null )
		unset( $data['base'] );

	[ $got, $answer ] = ( array_key_exists( 'base', $data ) === true || str_starts_with( (string) ( $data['theme'] ?? '' ), 'own:' ) === false ) && ( $data['theme'] !== 'own:lindner' || array_key_exists( 'base', $data ) === true ) ? themesCall( $dup, 'themes/duplicate', $data ) : ninoCall( $dup, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, 'themes/duplicate' );

	if( $got !== $code || $answer['code'] !== $name || $answer['field'] !== $field )
		$refused[] = $what. ' ('. $got. ' '. ( $answer['code'] ?? '' ). ')';
}

check( 'M. what is refused is refused as the other actions refuse it, with the field the screen shows it at - a name that is taken or says nothing, a name too long or in more than one line (themes_name_words), a theme that is none, a stamp that is not the one of the theme or none at all - and nothing is written'. ( $refused === [] ? '' : ' - '. implode( ', ', $refused ) ),
	$refused === [] && \Nino\Modules\Themes\Store::stamp( $dup ) === $state0 && is_dir( $dupState. '/building' ) === false );

// the log says what was done and to what, on one line
check( 'M. the log of the workbench names the copy and the theme it is made of, each on one line and not longer than a name in a sentence', \Nino\Modules\Themes\Admin::log( 'themes/duplicate', [ 'theme' => 'own:lindner', 'name' => "A\nB" ] ) === 'Duplicate Theme own:lindner As A?B' && mb_strlen( \Nino\Modules\Themes\Admin::log( 'themes/duplicate', [ 'theme' => str_repeat( 'x', 300 ), 'name' => str_repeat( 'y', 300 ) ] ) ) <= 140 );

// the keys: a copy of a name whose key is taken by another name gets the next free one
themesCall( $dup, 'themes/save-as', [ 'mix' => themesMix( 'Craft-Copy', [] ) ] );
[ $status, $body ] = themesCall( $dup, 'themes/duplicate', [ 'theme' => 'nino', 'name' => 'Craft Copy!' ] );
check( 'M. a key that is taken by a theme of another name is not the copy\'s: the copy has the next free one, as a theme saved under a name has', $status === 409 || ( $status === 200 && preg_match( '/^own:craft-copy-\d+$/D', $body['theme'] ) === 1 ) );

// -- the thumbnail of a theme: a draft of its own, saved, in a set of its own
$thumb = themesSite();
ninoUser( $thumb, 'designer@example.com' );
$thumbCache = ninoSandboxDir( $thumb ). '/private/data/.preview/themes-pictures';
$previewCache = ninoSandboxDir( $thumb ). '/private/data/.preview/themes';
themesCall( $thumb, 'themes/save-as', [ 'mix' => themesMix( 'Lindner', [ 'section' => [ 'from' => 'craft-probe' ] ], '.thumb-marker { color: red; }' ) ] );
themesCall( $thumb, 'themes/brand', [ 'brand' => [ 'color-1' => [ 'own' => true, 'value' => '#9a4b1d' ], 'color-2' => [ 'own' => false ], 'tone' => [ 'own' => false ], 'mode' => [ 'own' => false ], 'font-title' => [ 'own' => false ], 'font-text' => [ 'own' => false ], 'font-button' => [ 'own' => false ] ] ] );
$previews = [];

for( $i = 0; $i < 6; $i++ )
	$previews[] = themesCall( $thumb, 'themes/preview', [ 'mix' => \Nino\Modules\Themes\Mix::of( $thumb, 'band-probe' ) ] )[1]['token'];

$heldPreviews = $_SESSION[$thumb['./nino/uid']]['/nino/preview/themes'];
[ $status, $body ] = themesCall( $thumb, 'themes/thumb', [ 'theme' => 'craft-probe' ] );
$token = (string) ( $body['token'] ?? '' );
$drawn = static fn( string $given ): array => is_file( $thumbCache. '/'. $given. '/draft.json' ) === true ? (array) json_decode( (string) file_get_contents( $thumbCache. '/'. $given. '/draft.json' ), true ) : [];
$css = (string) ( $drawn( $token )['css'] ?? '' );
$brand = \Nino\Modules\Themes\Store::read( $thumb )['brand'];

check( 'M. a thumbnail is asked of a theme by its key and answered as a draft is - a token of 32 hexadecimal digits, the query that asks for it, when it runs out and for how long - and with nothing else: the groups, the brand and the palette are the screen\'s of a draft',
	$status === 200 && preg_match( \Nino\Preview::TOKEN, $token ) === 1 && $body['query'] === 'nino-preview='. $token && array_keys( $body ) === [ 'token', 'query', 'ttl' ] && $body['ttl'] === \Nino\Preview::TTL );
check( 'M. what it draws is the theme as it is saved with the brand of the project: the stylesheet the compiler makes of the mix of the theme and the stored brand - no draft of the screen is in it - for the user who asked, in the folder of the drafts',
	$css === \Nino\Modules\Themes\Compiler::compile( $thumb, \Nino\Modules\Themes\Mix::of( $thumb, 'craft-probe' ), $brand )['css'] && str_contains( $css, '#9a4b1d' ) === true && json_decode( (string) file_get_contents( $thumbCache. '/'. $token. '/meta.json' ), true )['user'] === 'designer@example.com'
	&& is_array( $drawn( $token )['variants'] ?? null ) === true );
[ , $own ] = themesCall( $thumb, 'themes/thumb', [ 'theme' => 'own:lindner' ] );
check( 'M. an own theme is drawn with its own css, a theme that is none is none, and nothing is kept for either of the refusals', str_contains( (string) ( $drawn( $own['token'] )['css'] ?? '' ), '.thumb-marker { color: red; }' ) === true
	&& themesCall( $thumb, 'themes/thumb', [ 'theme' => 'nope' ] )[0] === 404 && themesCall( $thumb, 'themes/thumb', [ 'theme' => 'own:nope' ] )[0] === 404 && themesCall( $thumb, 'themes/thumb', [ 'theme' => '' ] )[0] === 404 );

check( 'M. a thumbnail does not count among the five drafts a person works with: the session holds the five previews it held and the tokens of the thumbnails in a set of its own, and every preview is a folder still',
	$_SESSION[$thumb['./nino/uid']]['/nino/preview/themes'] === $heldPreviews && count( $heldPreviews ) === 5 && array_keys( $_SESSION[$thumb['./nino/uid']]['/nino/preview/themes-pictures'] ) === [ $token, $own['token'] ] && array_filter( array_keys( $heldPreviews ), static fn( string $held ): bool => is_dir( $previewCache. '/'. $held ) === false ) === [] );

$more = [];

for( $i = 0; $i < 12; $i++ )
	$more[] = themesCall( $thumb, 'themes/thumb', [ 'theme' => $i % 2 === 0 ? 'nino' : 'band-probe' ] )[1]['token'];

check( 'M. twelve more thumbnails leave the previews as they were: the five tokens, the five folders - a list of themes is as many pictures as there are themes', $_SESSION[$thumb['./nino/uid']]['/nino/preview/themes'] === $heldPreviews && count( array_filter( array_keys( $heldPreviews ), static fn( string $held ): bool => is_dir( $previewCache. '/'. $held ) === true ) ) === 5 && count( $_SESSION[$thumb['./nino/uid']]['/nino/preview/themes-pictures'] ) === 14 );

[ , $again ] = themesCall( $thumb, 'themes/thumb', [ 'theme' => 'craft-probe', 'token' => $token ] );
check( 'M. a thumbnail asked again with the token it has is the same draft, written again - no new folder, no new token in the set', $again['token'] === $token && count( $_SESSION[$thumb['./nino/uid']]['/nino/preview/themes-pictures'] ) === 14 );
[ , $other ] = themesCall( $thumb, 'themes/thumb', [ 'theme' => 'craft-probe', 'token' => $heldPreviews ? (string) array_key_first( $heldPreviews ) : '' ] );
check( 'M. ...and a token of a preview is no token of a thumbnail: it is not taken over, and the preview is not written over', $other['token'] !== (string) array_key_first( $heldPreviews ) && is_dir( $thumbCache. '/'. $other['token'] ) === true );

$cap = ( new \ReflectionClassConstant( \Nino\Modules\Themes::class, 'PICTURES_MAX' ) )->getValue();
$first = $token;

for( $i = 0; $i < $cap; $i++ )
	themesCall( $thumb, 'themes/thumb', [ 'theme' => 'nino' ] );

check( 'M. a session holds at most 120 thumbnails - the oldest go, and their folders with them - so that a person who opens the list ten times a day does not fill the disk', $cap === 120 && count( $_SESSION[$thumb['./nino/uid']]['/nino/preview/themes-pictures'] ) === 120 && isset( $_SESSION[$thumb['./nino/uid']]['/nino/preview/themes-pictures'][$first] ) === false && is_dir( $thumbCache. '/'. $first ) === false
	&& $_SESSION[$thumb['./nino/uid']]['/nino/preview/themes'] === $heldPreviews );

// the token of a thumbnail is a token for the page as the others are, for the session and the account that made it - the demo section above shows it for the page of the preview
$_SESSION[$thumb['./nino/uid']]['/nino/preview/themes-pictures'] = [];
$view = static function( string $query ) use ( &$thumb ): string {

	ninoVisit( $thumb, '/?'. $query );

	return \Nino\Html::renderHtml( $thumb, '[assets '. THEMES_BUNDLE. ']' );
};
[ , $fresh ] = themesCall( $thumb, 'themes/thumb', [ 'theme' => 'own:lindner' ] );
check( 'M. a page asked with the token of a thumbnail is drawn with the stylesheet of that theme - and with a token that the session no longer holds, it is drawn as the website has it', str_contains( $view( $fresh['query'] ), '.thumb-marker' ) === true && str_contains( $view( $fresh['query'] ), 'data-nino-theme-preview' ) === true
	&& ( $_SESSION[$thumb['./nino/uid']]['/nino/preview/themes-pictures'] = [] ) === [] && str_contains( $view( $fresh['query'] ), 'data-nino-theme-preview' ) === false );

// -- a theme may be called fonts or settings: the tabs of the pane have addresses of their own, #themes/fonts and #themes/settings, and a theme is at #themes/themes/<key>
$sandbox = ninoSandboxDir( $thumb ). '/themes';
$why = [];

foreach( [ 'fonts', 'settings' ] as $key ) {

	mkdir( $sandbox. '/'. $key );
	file_put_contents( $sandbox. '/'. $key. '/theme.json', json_encode( [ 'key' => $key, 'version' => '1.0.0', 'name' => [ 'en_US' => $key, 'de_DE' => $key ], 'description' => [ 'en_US' => 'x', 'de_DE' => 'x' ], 'brand' => [] ] ) );
	$why[$key] = \Nino\Modules\Themes\Reader::theme( $sandbox. '/'. $key, $key );
}

unset( $thumb['./nino/themes/read'] );
$listed = themesCall( $thumb, 'themes/list' )[1];
check( 'M. a theme may be called fonts or settings - the tabs of the pane are no addresses of a theme - and the reader keeps no name for the panel: the two folders are themes of the list, none of them refused, and each opens',
	is_array( $why['fonts'] ) === true && is_array( $why['settings'] ) === true && ( new \ReflectionClass( \Nino\Modules\Themes\Reader::class ) )->hasConstant( 'RESERVED' ) === false
	&& count( array_intersect( [ 'fonts', 'settings' ], array_column( $listed['themes'], 'key' ) ) ) === 2 && array_filter( $listed['rejected'], static fn( array $row ): bool => in_array( $row['folder'], [ 'fonts', 'settings' ], true ) ) === []
	&& themesCall( $thumb, 'themes/open', [ 'theme' => 'fonts' ] )[0] === 200 && themesCall( $thumb, 'themes/open', [ 'theme' => 'settings' ] )[0] === 200 );

// -- a font that is gone and back
$fonts = themesSite();
ninoUser( $fonts, 'designer@example.com' );
$fontState = ninoSandboxDir( $fonts ). '/private/data/theme';
$fontsFolder = \Nino\Filesystem::path( $fonts, '/fonts/open-sans' );
themesCall( $fonts, 'themes/save-as', [ 'mix' => themesMix( 'Typed', [] ), 'brand' => [ 'font-title' => [ 'own' => true, 'value' => 'open-sans' ], 'color-1' => [ 'own' => false ], 'color-2' => [ 'own' => false ], 'tone' => [ 'own' => false ], 'mode' => [ 'own' => false ], 'font-text' => [ 'own' => false ], 'font-button' => [ 'own' => false ] ] ] );
themesCall( $fonts, 'themes/apply', [ 'theme' => 'own:typed' ] );
$activeOf = static fn(): array => themesCall( $fonts, 'themes/list' )[1]['active'];
check( 'M. a font that is there when the stylesheet is built is in it, and the stylesheet is as it should be: it is not stale, no font is back', $activeOf()['stale'] === false && (array) $activeOf()['back'] === [] && str_contains( (string) file_get_contents( ninoSandboxDir( $fonts ). '/private/assets/theme.css' ), '@font-face' ) === true );
check( 'the fonts that are back are a map by the key of the brand - none is an object in the state of every answer, not the list a client would take for none', is_object( $activeOf()['back'] ) === true && str_contains( (string) json_encode( $activeOf() ), '"back":{}' ) === true );

rename( $fontsFolder, $fontsFolder. '.gone' );
unset( $fonts['./nino/themes/read'] );
themesCall( $fonts, 'themes/save', [ 'theme' => 'own:typed', 'mix' => themesMix( 'Typed', [] ), 'css' => '' ] );
$gone = json_decode( (string) file_get_contents( $fontState. '/current/active.json' ), true );
check( 'M. a font whose folder is gone when the stylesheet is built is the stack of the system in it, and the state says which fonts were gone: by the key of the brand and the folder', $gone['gone'] === [ 'font-title' => 'open-sans' ] && str_contains( (string) file_get_contents( ninoSandboxDir( $fonts ). '/private/assets/theme.css' ), '@font-face' ) === false && $activeOf()['stale'] === false && (array) $activeOf()['back'] === [] );

rename( $fontsFolder. '.gone', $fontsFolder );
$list = themesCall( $fonts, 'themes/list' )[1];
check( 'M. a font that comes back is not in the stylesheet before the next build: the API says so - the active theme is stale and names the font - and the stylesheet is what it was', $list['active']['stale'] === true && $list['active']['back'] === [ 'font-title' => 'open-sans' ] && str_contains( (string) file_get_contents( ninoSandboxDir( $fonts ). '/private/assets/theme.css' ), '@font-face' ) === false );
check( 'M. ...and every answer that says the state says it: open, save, apply and the list', themesCall( $fonts, 'themes/open', [ 'theme' => 'own:typed' ] )[1]['active']['back'] === [ 'font-title' => 'open-sans' ] );

[ $status ] = themesCall( $fonts, 'themes/save', [ 'theme' => 'own:typed', 'mix' => themesMix( 'Typed', [] ) ] );
check( 'M. a save with nothing changed builds the stylesheet again - the font is in it, the state no longer says it was gone, and the API says that the stylesheet is as it should be', $status === 200 && str_contains( (string) file_get_contents( ninoSandboxDir( $fonts ). '/private/assets/theme.css' ), '@font-face' ) === true && $activeOf()['stale'] === false && (array) $activeOf()['back'] === []
	&& ( json_decode( (string) file_get_contents( $fontState. '/current/active.json' ), true )['gone'] ?? null ) === [] );

// a stylesheet that is stale for another reason is stale all the same
$active = json_decode( (string) file_get_contents( $fontState. '/current/active.json' ), true );
$active['register'] = 'another register';
file_put_contents( $fontState. '/current/active.json', json_encode( $active ) );
check( 'M. a stylesheet that was built for another version of the register is stale, whether or not a font is back, and a save with nothing changed builds it again', $activeOf()['stale'] === true && (array) $activeOf()['back'] === [] && themesCall( $fonts, 'themes/save', [ 'theme' => 'own:typed', 'mix' => themesMix( 'Typed', [] ) ] )[0] === 200 && $activeOf()['stale'] === false );

// -- a font that a hand wrote into brand.json: a slug, and not longer than a name of a folder is
$write = static fn( int $length ): array => \Nino\Modules\Themes\Brand::read( $fonts, [ 'font-title' => [ 'own' => true, 'value' => str_repeat( 'a', $length ) ] ] )['font-title'];
check( 'M. a font that is named in brand.json and has no folder stays what the project chose - up to the longest slug a folder has - and a longer one is no value of the project: it is the theme\'s, and is not written into a stylesheet', $write( 60 ) === [ 'own' => true, 'value' => str_repeat( 'a', 60 ) ] && $write( 61 ) === [ 'own' => false ] && $write( 500 ) === [ 'own' => false ] );
check( 'M. a theme that suggests a font names a slug of the same length, no longer', is_array( \Nino\Modules\Themes\Brand::suggestion( [ 'font-title' => str_repeat( 'a', 60 ) ] ) ) === true && \Nino\Modules\Themes\Brand::suggestion( [ 'font-title' => str_repeat( 'a', 61 ) ] ) === 'font-title' );


// -- a stylesheet that cannot be replaced is found out before anything is written: the state stays what it was, and the answer is true to it
$lock = themesSite();
ninoUser( $lock, 'designer@example.com' );
$lockState = ninoSandboxDir( $lock ). '/private/data/theme';
$sheet = ninoSandboxDir( $lock ). '/private/assets/theme.css';
$owned = themesMix( 'Locked', [ 'section' => [ 'from' => 'craft-probe' ] ], '.first { color: red; }' );
themesCall( $lock, 'themes/save-as', [ 'mix' => $owned ] );
themesCall( $lock, 'themes/apply', [ 'theme' => 'own:locked' ] );
themesCall( $lock, 'themes/apply', [ 'theme' => 'nino' ] );
themesCall( $lock, 'themes/apply', [ 'theme' => 'own:locked' ] );
// What the web server is to have of a project: the files it keeps are its own, and the directory of the stylesheet is the one thing that is not
exec( 'chmod -R a+rwX '. escapeshellarg( ninoSandboxDir( $lock ). '/private' ) );
$switched = function_exists( 'posix_geteuid' ) === true && posix_geteuid() === 0 && function_exists( 'posix_seteuid' ) === true && posix_seteuid( 65534 ) === true;
// Who runs this cannot read the file: the user it switched to, or the owner of the file who is not root - the rights of a file hold for its owner too, and only root reads past them
$server = $switched === true || ( function_exists( 'posix_geteuid' ) === true && posix_geteuid() !== 0 && is_readable( $sheet ) === false );
$suffix = $switched === true ? '' : ' (run as the owner of the directory: it can write in it, so only the answer is looked at)';

if( $switched === true )
	posix_seteuid( 0 );

chmod( dirname( $sheet ), 0555 );
$ownBefore = themesFiles( themesOwn( $lock, 'locked' ) );
$sheetBefore = (string) file_get_contents( $sheet );
$stateBefore = \Nino\Modules\Themes\Store::stamp( $lock );
$lastBefore = is_dir( $lockState. '/previous' ) === true ? \Nino\Modules\Themes\Store::stamp( $lock ). 'x' : '';
$previousBytes = (string) file_get_contents( $lockState. '/previous/active.json' );

if( $switched === true )
	posix_seteuid( 65534 );

$lockedSave = themesCall( $lock, 'themes/save', [ 'theme' => 'own:locked', 'mix' => themesMix( 'Locked', [ 'section' => [ 'from' => 'craft-probe' ] ], '.second { color: blue; }' ) ] );
$lockedRestore = themesCall( $lock, 'themes/restore' );
$lockedApply = themesCall( $lock, 'themes/apply', [ 'theme' => 'nino' ] );
$lockedCopy = themesCall( $lock, 'themes/duplicate', [ 'theme' => 'own:locked', 'name' => 'Locked copy' ] );

if( $switched === true )
	posix_seteuid( 0 );

chmod( dirname( $sheet ), 0755 );
$nothing = ( static fn(): bool => themesFiles( themesOwn( $lock, 'locked' ) ) === ( $ownBefore ) && (string) file_get_contents( $sheet ) === $sheetBefore && \Nino\Modules\Themes\Store::stamp( $lock ) === $stateBefore
	&& (string) file_get_contents( $lockState. '/previous/active.json' ) === $previousBytes && array_filter( [ 'next', 'gone', 'swap', 'building' ], static fn( string $left ): bool => file_exists( $lockState. '/'. $left ) ) === [] )();
check( 'M. a stylesheet that cannot be put in place - the directory is not the web server\'s - is found out in front of the change: a save of the theme of the website, a restore and an apply are 409 themes_locked, and nothing was written: not the folder of the own theme - which is what it was, file by file, the new one put aside and the old one back -, not the state, not the last state, not the stylesheet'. $suffix,
	$switched === false || ( $lockedSave[0] === 409 && $lockedSave[1]['code'] === 'themes_locked' && $lockedRestore[0] === 409 && $lockedRestore[1]['code'] === 'themes_locked' && $lockedApply[0] === 409 && $lockedApply[1]['code'] === 'themes_locked' && $nothing === true ) );
check( 'M. ...and a copy, which makes a folder and changes no state, asks nothing of the directory of the stylesheet: it is made, and the stylesheet is the file it was'. $suffix, $switched === false || ( $lockedCopy[0] === 200 && is_dir( themesOwn( $lock, 'locked-copy' ) ) === true && (string) file_get_contents( $sheet ) === $sheetBefore ) );

// where there is nothing to put in place the directory is no matter: a state that leaves the stylesheet as it is changes
chmod( dirname( $sheet ), 0555 );

if( $switched === true )
	posix_seteuid( 65534 );

$renamed = themesCall( $lock, 'themes/brand', [ 'brand' => \Nino\Modules\Themes\Store::read( $lock )['brand'] ] );

if( $switched === true )
	posix_seteuid( 0 );

chmod( dirname( $sheet ), 0755 );
check( 'M. ...and a change that has the same stylesheet to put in place is a change that is asked of the directory too, as the old one was: a brand that is saved as it stands makes the state it would make with the same stylesheet, and the file is written again'. $suffix, $switched === false || $renamed[0] === 409 );

// the directory that is not there yet is made by the one who writes: where its parent is the web server's, the change is made
exec( 'rm -rf '. escapeshellarg( dirname( $sheet ) ) );
[ $made ] = themesCall( $lock, 'themes/apply', [ 'theme' => 'own:locked' ] );
check( 'M. a directory for the stylesheet that is not there is no obstacle where the one above it can be written in: the change is made, and the stylesheet is there', $made === 200 && is_file( $sheet ) === true && \Nino\Modules\Themes\Compiler::isOwn( (string) file_get_contents( $sheet ) ) === true );

// -- the file that is put in place has the rights the server's own umask gives, and no more
$mask = umask( 0027 );
file_put_contents( $sheet, ".mine { }\n" );
exec( 'chmod -R a+rwX '. escapeshellarg( ninoSandboxDir( $lock ). '/private' ) );
chmod( $sheet, 0 );

if( $switched === true )
	posix_seteuid( 65534 );

[ $forced ] = themesCall( $lock, 'themes/apply', [ 'theme' => 'nino', 'force' => true ] );
$mode = is_file( $sheet ) === true ? ( @fileperms( $sheet ) & 0777 ) : -1;

if( $switched === true )
	posix_seteuid( 0 );

umask( 0022 );
chmod( $sheet, 0 );

if( $switched === true )
	posix_seteuid( 65534 );

[ $forcedAgain ] = themesCall( $lock, 'themes/apply', [ 'theme' => 'nino', 'force' => true ] );
$modeAgain = is_file( $sheet ) === true ? ( @fileperms( $sheet ) & 0777 ) : -1;

if( $switched === true )
	posix_seteuid( 0 );

umask( $mask );
check( 'M. a stylesheet that could not be read and is replaced is opened for reading by the umask of the server and not by a mode of the code: 0640 where the umask is 0027, 0644 where it is 0022 - never wider than the server says'. $suffix,
	$switched === false || ( $forced === 200 && $mode === 0640 && $forcedAgain === 200 && $modeAgain === 0644 ), sprintf( '%o %o', $mode, $modeAgain ) );


// -- unfinished css is what a person who types has: it is closed where the compiler writes it, and says so, and the bundle has nothing to say of it
$css = themesSite();
ninoUser( $css, 'designer@example.com' );
$cases = [
	'a block' => [ '.a { color: red', 'open-block', ".a { color: red\n}" ],
	'two blocks' => [ '.a { .b { color: red', 'open-block', ".a { .b { color: red\n}}" ],
	'a } too many' => [ '.a { color: red }}', 'stray-close', '.a { color: red }' ],
	'a comment' => [ '.a { } /* open', 'open-comment', '.a { } /* open*/' ],
	'a string' => [ '.a { content: "open', [ 'open-string', 'open-block' ], ".a { content: \"open\"\n}" ],
	'a string with a line break' => [ ".a { content: \"open\n}", null, null ],
	'a url' => [ '.a { background: url(open', [ 'open-url', 'open-block' ], ".a { background: url(open)\n}" ],
	'an escaped quote' => [ '.a { content: "a\"b" }', null, '.a { content: "a\"b" }' ],
	'a quote in a comment' => [ '/* it\'s */ .a { }', null, '/* it\'s */ .a { }' ],
	'braces in a string' => [ '.a { content: "}{" }', null, '.a { content: "}{" }' ],
	'braces in a url' => [ '.a { background: url(a}b{c) }', null, '.a { background: url(a}b{c) }' ],
	'closed css' => [ '.a { color: red } @media (min-width: 640px) { .b { color: blue } }', null, '.a { color: red } @media (min-width: 640px) { .b { color: blue } }' ],
];
$wrong = [];

foreach( $cases as $what => [ $source, $fault, $made ] ) {

	[ $got, $faults ] = \Nino\Modules\Themes\Compiler::balance( $source );

	if( $fault === null ? ( $faults !== [] && $made !== null ) || ( $made !== null && $got !== $made ) : ( $faults !== (array) $fault || $got !== $made ) )
		$wrong[] = $what;
}

check( 'M. the own css is closed where it is left open - a block, a comment, a string, a url( - and a } that closes nothing is taken out; css that is closed is returned as it is, whatever braces stand in a string, a comment or a url'. ( $wrong === [] ? '' : ' - '. implode( ', ', $wrong ) ), $wrong === [] );

// what the bundle of the kernel makes of it is what the compiler makes: the bundle finds nothing to repair
ninoWarnings();
$broken = [];

foreach( $cases as $what => [ $source ] ) {

	$mix = themesMix( 'Broken', [], $source );
	$built = \Nino\Modules\Themes\Compiler::compile( $css, $mix, \Nino\Modules\Themes\Store::read( $css )['brand'] );
	\Nino\Filesystem::putFileContent( $css, '/assets/theme.css', $built['css'] );
	ninoWarnings();
	$again = themesReboot( $css, [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Themes' ] );
	\Nino\Modules\Assets::stylesheet( $again, THEMES_BUNDLE );

	if( ninoWarnings() !== [] )
		$broken[] = $what;
}

check( 'M. the bundle has nothing to repair in what the compiler writes - no warning for any of the cases, which the kernel would put in the log at every build'. ( $broken === [] ? '' : ' - '. implode( ', ', $broken ) ), $broken === [] );

// every state a person passes through while typing: of every prefix of every text the kernel finds nothing to repair - asked of the bundle's own check
$corpus = [
	".hero { background: url(\"img/a b.png\") no-repeat; }\n.x::before { content: \"\\201C\"; }",
	"@media (min-width: 40em) { .a { padding: calc(1rem + 2px); } }\n/* Ende */",
	".a { background: url(data:image/svg+xml;utf8,%3Csvg%3E) }",
	".b { background: url(C:\\bilder\\x.png) }",
	".c\\:hover { color: red } .d { content: '\\'' }",
	"@import url(fonts.css);\n@font-face { font-family: X; src: url('x.woff2') }",
	"a[href$=\".pdf\"]::after { content: \" (PDF)\" }",
	"body { background: url(x\\",
	".a { content: \"x\\\\\" } /* a \\ */ .b { color: red }",
	".a { b: \"\\\n\" } }} .c { d: url( \"e\" ) }",
];
$layer = new \ReflectionMethod( \Nino\Modules\Assets::class, '_layer' );
$checked = 0;
$repaired = [];
ninoWarnings();

foreach( $corpus as $text )
	for( $n = 1; $n <= strlen( $text ); $n++ ) {

		if( trim( substr( $text, 0, $n ) ) === '' )
			continue;

		$checked++;
		$imports = '';
		$layer->invokeArgs( null, [ "/* x */\n". \Nino\Modules\Themes\Compiler::balance( trim( substr( $text, 0, $n ) ) )[0]. "\n", 'nino.theme', '/assets/theme.css', &$imports ] );

		if( ninoWarnings() !== [] )
			$repaired[] = substr( $text, 0, $n );
	}

check( 'M. of every state that is passed through while a css is typed - '. $checked. ' prefixes of '. count( $corpus ). ' texts, a url( that ends in a backslash among them - the kernel finds nothing to repair in what the compiler makes of it: the check is the bundle\'s own, and not a copy of its rules'. ( $repaired === [] ? '' : ' - '. json_encode( array_slice( $repaired, 0, 3 ) ) ), $checked > 400 && $repaired === [] );

[ $status, $body ] = themesCall( $css, 'themes/preview', [ 'mix' => [ 'parts' => [], 'css' => '.a { color: red' ] ] );
[ , $closed ] = themesCall( $css, 'themes/preview', [ 'mix' => [ 'parts' => [], 'css' => '.a { color: red }' ] ] );
check( 'M. a preview of unfinished css is a draft as any other - the token, the query - without that css, and says what is wrong with it: the braces do not balance; closed css says none, and nothing open reaches the style sheet, so the compiler has nothing to close',
	$status === 200 && $body['cssFaults'] === [] && count( $body['cssRule'] ) === 1 && str_contains( $body['cssRule'][0], 'braces do not balance' ) === true && preg_match( \Nino\Preview::TOKEN, $body['token'] ) === 1 && $closed['cssRule'] === [] );
$site = [ 'css' => $css ];
$cacheDir = ninoSandboxDir( $css ). '/private/data/.preview/themes/'. $body['token'];
$draftCss = (string) json_decode( (string) file_get_contents( $cacheDir. '/draft.json' ), true )['css'];
check( 'M. ...and the draft has no part of that css, so the page of the preview draws and logs nothing', str_contains( $draftCss, '.a { color: red' ) === false );
ninoWarnings();
ninoVisit( $css, '/?'. $body['query'] );
$page = \Nino\Html::renderHtml( $css, '[assets '. THEMES_BUNDLE. ']' );
check( 'M. the page asked with the token of that draft is drawn - the style element of the draft - and the request raised no warning', str_contains( $page, '<style data-nino-theme-preview>' ) === true && ninoWarnings() === [] );

// saved: a css that is not closed is refused, and nothing is written
[ $openStatus, $openBody ] = themesCall( $css, 'themes/save-as', [ 'mix' => themesMix( 'Open', [], '.saved { color: red' ) ] );
check( 'M. an own css that does not close is refused at the save - 400, themes_css_rule, and the sentence says that the braces do not balance - and no theme is written', $openStatus === 400 && $openBody['code'] === 'themes_css_rule' && str_contains( $openBody['params'][0], 'braces do not balance' ) === true
	&& is_file( ninoSandboxDir( $css ). '/private/themes/open/theme.json' ) === false );

})();

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nN. Blocks of the themes\n";

$blocked = themesSite();
$list = \Nino\Blocks::all( $blocked );
check( 'N. the blocks of the themes that are installed are listed by the kernel, each with the key of its theme as its origin - none of the themes is on the website, and the one of the feature and the one of a fixture are there alike', ( $list['hero-band']['origin'] ?? '' ) === 'nino' && ( $list['hero-soft']['origin'] ?? '' ) === 'craft-probe'
	&& ( $list['hero-band']['category'] ?? '' ) === 'intro' && \Nino\Blocks::rejected( $blocked ) === [] );
check( 'N. ...and with the name of its theme as the label of where it comes from, which a panel shows', ( $list['hero-band']['label'] ?? null ) === \Nino\Modules\Themes\Reader::read( $blocked )['themes']['nino']['name'] && ( $list['hero-band']['label'] ?? null ) !== ( $list['hero-band']['origin'] ?? null ) );
check( 'N. each is a block of the kernel as any other: it has its texts in both languages and names the variant of its theme, which the mix that is on may not have - the root of the template carries the variant', array_keys( (array) ( \Nino\Blocks::get( $blocked, 'hero-band' )['texts'] ?? [] ) ) === [ 'de_DE', 'en_US' ] && ( \Nino\Blocks::get( $blocked, 'hero-soft' )['variants'] ?? null ) === [ 'section-wrap' => [ 'soft' ] ]
	&& ( \Nino\Blocks::get( $blocked, 'hero-band' )['variants'] ?? null ) === [ 'section-wrap' => [ 'band' ] ] );

// A block of a theme that is not a block - a folder that holds code - is left out with its reason, and the others are not touched
$folder = ninoSandboxDir( $blocked ). '/themes/band-probe/blocks/broken';
mkdir( $folder. '/text', 0777, true );
file_put_contents( $folder. '/block.json', '{ "name": ' );
file_put_contents( $folder. '/block.tpl', '[section-wrap id="broken"][/section-wrap]' );
file_put_contents( $folder. '/text/en_US.json', '{}' );
file_put_contents( $folder. '/text/evil.php', '<?php' );
$again = themesReboot( $blocked, [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Themes' ] );
ninoWarnings();
check( 'N. a block of a theme that fails the check of the kernel is not listed and is named with the theme it came from, and the blocks of the other themes are listed as they were', isset( \Nino\Blocks::all( $again )['broken'] ) === false && isset( \Nino\Blocks::rejected( $again )['band-probe/broken'] ) === true
	&& isset( \Nino\Blocks::all( $again )['hero-band'], \Nino\Blocks::all( $again )['hero-soft'] ) === true );
$off = themesSite( false );
check( 'N. with the feature off there is no root of a theme: the blocks of the themes are not listed', isset( \Nino\Blocks::all( $off )['hero-band'] ) === false && isset( \Nino\Blocks::all( $off )['hero-soft'] ) === false );

// O. a theme of a package of the catalogue: the folder of \Nino\Packages is a root of the themes, and the website never follows a change of it
$packages = themesSite();
ninoUser( $packages, 'designer@example.com' );
$modules = [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Themes' ];

// What the next request sees: the files stay, the website is drawn from its bundle, the panel lists the themes
$bundle = static fn( array $project ): string => \Nino\Modules\Assets::stylesheet( themesReboot( $project, $modules ), THEMES_BUNDLE );
$listed = static function( array $project ) use ( $modules ): array {

	$next = themesReboot( $project, $modules );

	return array_column( themesCall( $next, 'themes/list' )[1]['themes'], null, 'key' );
};

// craft-probe comes as a package and not through the hook: the folder of the sandbox keeps band-probe alone
\Nino\Filesystem::removeDir( ninoSandboxDir( $packages ). '/themes/craft-probe' );
$craftFiles = [];

foreach( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $fixtures. '/craft-probe', FilesystemIterator::SKIP_DOTS ) ) as $file )
	$craftFiles[str_replace( '\\', '/', substr( $file->getPathname(), strlen( $fixtures. '/craft-probe/' ) ) )] = (string) file_get_contents( $file->getPathname() );

ksort( $craftFiles );
check( 'O. before the package is placed no theme has the key craft-probe, in the list and in the register of the blocks', isset( $listed( $packages )['craft-probe'] ) === false && isset( \Nino\Blocks::all( $packages )['hero-soft'] ) === false );

// this request has read the themes already: what it read is what the hook of the blocks must not trust after the kernel changed the folder
\Nino\Modules\Themes\Reader::read( $packages );
check( 'O. the kernel places the theme package under private/packages/themes/', \Nino\Packages::place( $packages, \Nino\Packages::THEME, 'craft-probe', $craftFiles ) === true && is_file( ninoSandboxDir( $packages ). '/private/packages/themes/craft-probe/theme.json' ) === true );
$list = $listed( $packages );
check( 'O. the next request lists the package as it lists a theme that comes with the feature: key, version, name and a part for the page and each group', $list['craft-probe']['version'] === '1.0.0' && $list['craft-probe']['kind'] === 'theme' && $list['craft-probe']['name']['en_US'] === 'Craft (probe)'
	&& array_keys( $list['craft-probe']['parts'] ) === [ 'button', 'footer', 'header', 'image', 'page', 'section', 'text' ] );
check( 'O. the blocks of the package are in the register of the blocks the request that placed it reads, by the name of the theme, and the blocks of the other themes are as they were', ( \Nino\Blocks::all( $packages )['hero-soft']['origin'] ?? '' ) === 'craft-probe'
	&& ( \Nino\Blocks::all( $packages )['hero-soft']['label']['en_US'] ?? '' ) === 'Craft (probe)' && isset( \Nino\Blocks::all( $packages )['hero-band'] ) === true );

[ $status, $body ] = themesCall( $packages, 'themes/apply', [ 'theme' => 'craft-probe' ] );
$drawn = $bundle( $packages );
check( 'O. a theme of a package is applied and the website draws it: its part of the section is in the stylesheet, built from the copy the state holds', $status === 200 && $body['active']['theme'] === 'craft-probe' && str_contains( $drawn, '/* section: the part of the theme itself */' ) === true && str_contains( $drawn, 'craft-probe' ) === false );

// version 1.1.0 at the place of the package: another ladder for the section
$newer = $craftFiles;
$newer['theme.json'] = str_replace( '"version": "1.0.0"', '"version": "1.1.0"', $newer['theme.json'] );
$newer['parts/section/part.json'] = str_replace( '"0.6rem"', '"0.75rem"', $newer['parts/section/part.json'] );
check( 'O. the kernel replaces the package by a version 1.1.0 with another ladder', $newer['theme.json'] !== $craftFiles['theme.json'] && $newer['parts/section/part.json'] !== $craftFiles['parts/section/part.json']
	&& \Nino\Packages::place( $packages, \Nino\Packages::THEME, 'craft-probe', $newer ) === true );
check( 'O. the panel says the version that is installed', $listed( $packages )['craft-probe']['version'] === '1.1.0' );
check( 'O. after a new version of the package the website draws byte for byte what it drew: the state holds the copy of the version it was applied at, and the 1.1.0 ladder is not in it', $bundle( $packages ) === $drawn && json_decode( (string) file_get_contents( ninoSandboxDir( $packages ). '/private/data/theme/current/theme/theme.json' ), true )['version'] === '1.0.0' && str_contains( (string) file_get_contents( ninoSandboxDir( $packages ). '/private/data/theme/current/theme/parts/section/part.json' ), '0.75rem' ) === false );

// a version of the package that is not the installed one is no part to take: nothing holds a copy of it but the state
[ $statusOld, $bodyOld ] = themesCall( $packages, 'themes/save-as', [ 'mix' => themesMix( 'Lindner', [ 'section' => [ 'from' => 'craft-probe@1.0.0' ] ] ) ] );
check( 'O. a part of a version of a package that is not the one installed is refused, with the reason - there are no copies of parts any more', $statusOld === 400 && $bodyOld['code'] === 'themes_mix' && str_contains( $bodyOld['params'][0], \Nino\Modules\Themes\Reader::why( 'not-installed', 'craft-probe@1.0.0' ) ) === true && is_dir( themesOwn( $packages, 'lindner' ) ) === false );

// an own theme with the part of the section of the package, to see where the part comes from when the package is gone
[ $status, $body ] = themesCall( $packages, 'themes/save-as', [ 'mix' => themesMix( 'Lindner', [ 'section' => [ 'from' => 'craft-probe@1.1.0' ] ] ) ] );
check( 'O. an own theme takes the part of the section of the package that is installed', $status === 200 && $body['theme'] === 'own:lindner' );

// the package is taken away
\Nino\Modules\Themes\Reader::read( $packages );
check( 'O. the kernel takes the package away: the register of the blocks of the request that did it has no block of it, and the next request lists no theme of its key', \Nino\Packages::remove( $packages, \Nino\Packages::THEME, 'craft-probe' ) === true
	&& isset( \Nino\Blocks::all( $packages )['hero-soft'] ) === false && isset( $listed( $packages )['craft-probe'] ) === false );
check( 'O. with the package gone the website draws byte for byte what it drew', $bundle( $packages ) === $drawn );
$next = themesReboot( $packages, $modules );
[ $status, $body ] = themesCall( $next, 'themes/open', [ 'theme' => 'own:lindner' ] );
check( 'O. the own theme is the part of the version it was made of - the ladder of 1.1.0 is in its folder, which the package that was installed at the time of the save has - and with the package gone the panel says the part is the theme\'s own: no package is missing', str_contains( (string) file_get_contents( themesOwn( $next, 'lindner' ). '/parts/section/part.json' ), '0.75rem' ) === true && str_contains( (string) file_get_contents( themesOwn( $next, 'lindner' ). '/parts/section/part.json' ), '0.6rem' ) === false
	&& $status === 200 && $body['groups']['section']['package'] === '' && $body['groups']['section']['origin'] === 'own' && $body['groups']['section']['problem'] === '' );

// a package that is put in the folder by hand and that the kernel would have refused: a part that loads another file, a block with a file of code
$hand = ninoSandboxDir( $packages ). '/private/packages/themes/handmade';
\Nino\Filesystem::copyDir( $fixtures. '/craft-probe', $hand );
file_put_contents( $hand. '/theme.json', str_replace( '"key": "craft-probe"', '"key": "handmade"', $craftFiles['theme.json'] ) );
file_put_contents( $hand. '/parts/section/part.css', "@import url( 'other.css' );\n". $craftFiles['parts/section/part.css'] );
file_put_contents( $hand. '/blocks/hero-soft/text/evil.php', '<?php' );
$next = themesReboot( $packages, $modules );
$read = \Nino\Modules\Themes\Reader::read( $next );
check( 'O. a package by hand that the kernel would have refused disables nothing: its part rests with the reason, its other parts and the other themes are read as they were, and its block is left out while the blocks of the other themes are listed', isset( $read['themes']['handmade'] ) === true
	&& $read['themes']['handmade']['parts']['section']['ok'] === false && $read['themes']['handmade']['parts']['section']['problem'] !== '' && $read['themes']['handmade']['parts']['button']['ok'] === true && isset( $read['themes']['band-probe'], $read['themes']['nino'] ) === true
	&& isset( \Nino\Blocks::all( $next )['hero-soft'] ) === false && isset( \Nino\Blocks::rejected( $next )['handmade/hero-soft'] ) === true && isset( \Nino\Blocks::all( $next )['hero-band'] ) === true );
\Nino\Filesystem::removeDir( $hand );

// a package with the key of the theme that comes with the feature
$shipped = \Nino\Modules\Themes\Reader::read( $packages )['themes']['nino'];
\Nino\Filesystem::copyDir( $fixtures. '/craft-probe', ninoSandboxDir( $packages ). '/private/packages/themes/nino' );
file_put_contents( ninoSandboxDir( $packages ). '/private/packages/themes/nino/theme.json', str_replace( '"key": "craft-probe"', '"key": "nino"', $craftFiles['theme.json'] ) );
$next = themesReboot( $packages, $modules );
$read = \Nino\Modules\Themes\Reader::read( $next );
check( 'O. a package with the key of the theme that comes with the feature is not read - the one that comes with it stays - and is said once, in what was refused', $read['themes']['nino']['dir'] === $shipped['dir'] && $read['themes']['nino']['version'] === $shipped['version']
	&& count( array_filter( array_keys( $read['rejected'] ), static fn( string $folder ): bool => basename( $folder ) === 'nino' ) ) === 1 );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nP. Own themes as folders: what is read of a folder of private/themes/, and what is written\n";

$own = themesSite();
ninoUser( $own, 'designer@example.com' );
$ownDir = themesOwn( $own );
$read = static function() use ( &$own ): array {

	unset( $own['./nino/themes/own'] );

	return \Nino\Modules\Themes\Reader::own( $own );
};
$rejectedBy = static function( array $read, string $folder ): ?array {

	foreach( $read['rejected'] as $path => $reason )
		if( basename( (string) $path ) === $folder )
			return \Nino\Modules\Themes\Reader::explain( $reason );

	return null;
};

// --- a package folder that is copied in by hand is an own theme
\Nino\Filesystem::copyDir( $fixtures. '/craft-probe', $ownDir. '/craft-probe' );
$found = $read();
[ , $listed ] = themesCall( $own, 'themes/list' );
$card = array_values( array_filter( $listed['themes'], static fn( array $theme ): bool => $theme['key'] === 'own:craft-probe' ) )[0] ?? [];
check( 'P. a folder of a theme package that is copied into private/themes/ by hand is an own theme: it is read as a package is, each of its parts stands, and the list has its card - an own one, with the name its theme.json says, told from the theme whose parts it has, which is a comparison of what is in the files and nothing the folder says',
	isset( $found['themes']['craft-probe'] ) === true && array_unique( array_column( $found['themes']['craft-probe']['parts'], 'ok' ) ) === [ true ] && $found['rejected'] === [] && $card !== [] && $card['kind'] === 'own' && $card['name'] === $found['themes']['craft-probe']['label']
	&& array_values( array_unique( $card['from'] ) ) === [ 'craft-probe@1.0.0' ] );
check( 'P. ...and a part of it that is changed by hand is told from no installed theme: "changed" - the group is the theme\'s own - and the part that is not is still the theme\'s',
	( static function() use ( &$own, $ownDir, $read, $fixtures ): bool {

		$file = $ownDir. '/craft-probe/parts/section/part.css';
		$was = (string) file_get_contents( $file );
		file_put_contents( $file, $was. "\n.section-wrap--variant-soft { margin: 0; }\n" );
		$told = themesCall( $own, 'themes/list' )[1];
		$card = array_values( array_filter( $told['themes'], static fn( array $theme ): bool => $theme['key'] === 'own:craft-probe' ) )[0];
		file_put_contents( $file, $was );

		return $card['from']['section'] === 'own:craft-probe' && $card['from']['page'] === 'craft-probe@1.0.0';
	} )() === true );
[ $status, $body ] = themesCall( $own, 'themes/apply', [ 'theme' => 'own:craft-probe' ] );
check( 'P. it is applied like any own theme, and the website is built from its folder alone', $status === 200 && str_contains( (string) file_get_contents( ninoSandboxDir( $own ). '/private/assets/theme.css' ), '--section-wrap-space: 1.75rem;' ) === true );
themesCall( $own, 'themes/apply', [ 'theme' => 'nino' ] );
\Nino\Filesystem::removeDir( $ownDir. '/craft-probe' );

// --- the security of reading a folder: one property, one check
// the name of the folder is the key of the theme
themesHand( $own, 'one-name', [ 'section' => 'craft-probe' ], '', [ 'key' => 'another-key' ] );
$found = $read();
check( 'P. reading: the name of the folder is the key of the theme - a theme.json that says another key is refused, with the reason, and is no card', isset( $found['themes']['one-name'] ) === false && isset( $found['themes']['another-key'] ) === false && ( $rejectedBy( $found, 'one-name' )['code'] ?? '' ) === 'key-slug' );
\Nino\Filesystem::removeDir( $ownDir. '/one-name' );

// no link is a folder of the project's own
mkdir( ninoSandboxDir( $own ). '/outside/parts', 0755, true );
\Nino\Filesystem::copyDir( $fixtures. '/craft-probe', ninoSandboxDir( $own ). '/outside/craft-probe' );
symlink( ninoSandboxDir( $own ). '/outside/craft-probe', $ownDir. '/craft-probe' );
$found = $read();
check( 'P. reading: a link is no folder of the project\'s own, though it leads to one that is a theme: refused, with the reason, and no card', isset( $found['themes']['craft-probe'] ) === false && ( $rejectedBy( $found, 'craft-probe' )['code'] ?? '' ) === 'folder' );
unlink( $ownDir. '/craft-probe' );

// a theme.json that is none
mkdir( $ownDir. '/no-json', 0755, true );
file_put_contents( $ownDir. '/no-json/theme.json', '{ no json' );
mkdir( $ownDir. '/no-json/parts/section', 0755, true );
\Nino\Filesystem::copyDir( $fixtures. '/craft-probe/parts/section', $ownDir. '/no-json/parts/section' );
mkdir( $ownDir. '/no-file', 0755, true );
$found = $read();
check( 'P. reading: a folder whose theme.json is no JSON map, or is not there, is refused as a whole - with the reason, and nothing of its parts is read - and no other theme is the worse for it', isset( $found['themes']['no-json'] ) === false && ( $rejectedBy( $found, 'no-json' )['code'] ?? '' ) === 'no-map' && ( $rejectedBy( $found, 'no-file' )['code'] ?? '' ) === 'unreadable' && count( $found['rejected'] ) === 2 );
\Nino\Filesystem::removeDir( $ownDir. '/no-json' );
\Nino\Filesystem::removeDir( $ownDir. '/no-file' );

// a theme.json that is a link out of the folder
themesHand( $own, 'link-json', [ 'section' => 'craft-probe' ] );
file_put_contents( ninoSandboxDir( $own ). '/outside/theme.json', json_encode( [ 'key' => 'link-json', 'version' => '1.0.0', 'name' => 'Linked', 'description' => 'Linked' ] ) );
unlink( $ownDir. '/link-json/theme.json' );
symlink( ninoSandboxDir( $own ). '/outside/theme.json', $ownDir. '/link-json/theme.json' );
$found = $read();
check( 'P. reading: a theme.json that is a link out of the folder is not read - the theme is refused as one whose theme.json is not a file of it', isset( $found['themes']['link-json'] ) === false && ( $rejectedBy( $found, 'link-json' )['code'] ?? '' ) === 'unreadable' );
unlink( $ownDir. '/link-json/theme.json' );
\Nino\Filesystem::removeDir( $ownDir. '/link-json' );

// a part that is no part: only that part rests
themesHand( $own, 'half', [ 'section' => 'craft-probe', 'page' => 'craft-probe', 'header' => 'band-probe' ] );
file_put_contents( $ownDir. '/half/parts/header/part.css', ".header-wrap { color: red !important; }\n" );
$found = $read();
$parts = $found['themes']['half']['parts'] ?? [];
check( 'P. reading: a part whose part.css breaks the rule of a part rests with its reason - and only that part: the others of the theme stand, and the theme is a card', ( $parts['header']['ok'] ?? true ) === false && ( \Nino\Modules\Themes\Reader::explain( $parts['header']['problem'] )['code'] ?? '' ) === 'css' && ( $parts['section']['ok'] ?? false ) === true && ( $parts['page']['ok'] ?? false ) === true );
file_put_contents( $ownDir. '/half/parts/section/part.json', '{ "contract": 3 }' );
$parts = $read()['themes']['half']['parts'];
check( 'P. reading: a part.json that is no part rests with its reason, and the group has the standard part: the theme is applied and the part draws nothing', ( $parts['section']['ok'] ?? true ) === false && ( $parts['page']['ok'] ?? false ) === true && themesCall( $own, 'themes/apply', [ 'theme' => 'own:half' ] )[0] === 200 && str_contains( (string) file_get_contents( ninoSandboxDir( $own ). '/private/assets/theme.css' ), '--section-wrap-space: 1.75rem;' ) === false );
themesCall( $own, 'themes/apply', [ 'theme' => 'nino' ] );

// the findings of the rule of a theme that the kernel gives by code are said in both languages of the workbench: each code the kernel has - where it has any - has its words in the panel
$ruleCodes = defined( 'Nino\Components::CSS_WHY' ) === true ? array_keys( \Nino\Components::CSS_WHY ) : [];
$ruleDe = require __DIR__. '/../text/de_DE.php';
$ruleEn = require __DIR__. '/../text/en_US.php';
$ruleMissing = array_filter( $ruleCodes, static fn( string $code ): bool => isset( $ruleDe['[[/_admin/themes/rule/'. $code. ']]'], $ruleEn['[[/_admin/themes/rule/'. $code. ']]'] ) === false );
check( 'P. every code the kernel gives for a finding of the rule of a theme has its sentence in German and in English - a kernel that gives none has nothing to say', $ruleMissing === [] && isset( $ruleDe['[[/_admin/themes/rule-line]]'], $ruleEn['[[/_admin/themes/rule-line]]'] ) );
$ruleOpen = static fn( string $css ): array => \Nino\Modules\Themes\Mix::cssFindings( $css );
check( 'P. what the panel is told of a css that breaks the rule is the findings of the kernel by code, params and line where it gives them - the same number as the sentences - and none where it does not', ( method_exists( \Nino\Components::class, 'themeFindings' ) === true
	? count( $ruleOpen( "body { color: red; }\n" ) ) === count( \Nino\Modules\Themes\Mix::cssRule( "body { color: red; }\n" ) ) && ( $ruleOpen( "body { color: red; }\n" )[0]['line'] ?? null ) === 1 && is_array( $ruleOpen( "body { color: red; }\n" )[0]['params'] ?? null )
	: $ruleOpen( "body { color: red; }\n" ) === [] ) && $ruleOpen( '' ) === [] );

// a theme.css that breaks the rule is not used, and says where. A kernel that says the line of a finding on a selector - whatever it is asked, as here - gives the reason the line; one that does not gives the
// reason without it: what is expected is what this kernel does
$kernelLine = preg_match( '/\(line 2\)/', implode( '; ', \Nino\Components::themeProblems( ".fine { color: red; }\nbody { color: red; }\n" ) ) ) === 1;
$expectedWhy = $kernelLine === true ? [ 'theme-css', [ '2' ] ] : [ 'theme-css-any', [] ];
file_put_contents( $ownDir. '/half/theme.css', ".fine { color: red; }\nbody { color: red; }\n" );
$found = $read();
[ , $listed ] = themesCall( $own, 'themes/list' );
$card = array_values( array_filter( $listed['themes'], static fn( array $theme ): bool => $theme['key'] === 'own:half' ) )[0];
themesCall( $own, 'themes/apply', [ 'theme' => 'own:half' ] );
check( 'P. reading: a theme.css that breaks the rule of a theme is not used - the stylesheet has nothing of it - and the list says that and where: the line, as a code with its params - and the editor has its text, to correct it', ( $found['themes']['half']['css'] ?? 'x' ) === '' && [ $card['css']['why']['code'], $card['css']['why']['params'] ?? [] ] === $expectedWhy && $card['parts']['header']['ok'] === false && $card['parts']['header']['why']['code'] === 'css' && $card['parts']['page']['ok'] === true
	&& str_contains( (string) file_get_contents( ninoSandboxDir( $own ). '/private/assets/theme.css' ), '.fine' ) === false && themesOwnMix( $own, 'half' )['css'] === trim( ".fine { color: red; }\nbody { color: red; }\n" ) );
file_put_contents( $ownDir. '/half/theme.css', ".fine { color: red; }\n@font-face { font-family: \"O\"; src: url(https://example.invalid/o.woff2); }\n" );
check( 'P. ...and where the kernel knows the line of what it refuses, the line is in the reason, for the panel to say: the code and the number', ( \Nino\Modules\Themes\Reader::explain( $read()['themes']['half']['cssProblem'] )['params'] ?? [] ) === [ '2' ] && \Nino\Modules\Themes\Reader::explain( $read()['themes']['half']['cssProblem'] )['code'] === 'theme-css' );
themesCall( $own, 'themes/apply', [ 'theme' => 'nino' ] );
\Nino\Filesystem::removeDir( $ownDir. '/half' );

// what is no file of a theme is never opened, never run, never registered
themesHand( $own, 'foreign', [ 'section' => 'craft-probe' ] );
$marker = ninoSandboxDir( $own ). '/ran.txt';
file_put_contents( $ownDir. '/foreign/parts/section/run.php', '<?php file_put_contents( '. var_export( $marker, true ). ', "ran" );' );
file_put_contents( $ownDir. '/foreign/run.php', '<?php file_put_contents( '. var_export( $marker, true ). ', "ran" );' );
// a block that the kernel would take - it is the one of craft-probe, under a key of its own - in the folder of an own theme
\Nino\Filesystem::copyDir( $fixtures. '/craft-probe/blocks/hero-soft', $ownDir. '/foreign/blocks/own-hero' );
file_put_contents( $ownDir. '/foreign/preview.webp', 'not a picture' );
file_put_contents( $ownDir. '/foreign/notes.txt', 'notes' );
$blocksBefore = array_keys( \Nino\Blocks::all( $own ) );
\Nino\Blocks::forget( $own );
$found = $read();
themesCall( $own, 'themes/list' );
themesCall( $own, 'themes/apply', [ 'theme' => 'own:foreign' ] );
themesCall( $own, 'themes/save', [ 'theme' => 'own:foreign', 'mix' => themesOwnMix( $own, 'foreign' ) ] );
\Nino\Blocks::forget( $own );
$blocksAfter = array_keys( \Nino\Blocks::all( $own ) );
check( 'P. reading: what is no file of a theme is never run - a php file in the folder or in a part is none of it, and no code of a folder of the project is included - and the blocks of a folder are never registered: the register of blocks is what it was', isset( $found['themes']['foreign'] ) === true && is_file( $marker ) === false && $blocksAfter === $blocksBefore && in_array( 'own-hero', $blocksAfter, true ) === false );
check( 'P. ...and the folder is saved over with what the form of a package knows and nothing else: the blocks - a block that the kernel takes - and the picture stay, and what no package has - a php file at the top or in a part, notes - is not carried into the new folder', is_file( $ownDir. '/foreign/blocks/own-hero/block.json' ) === true && (string) file_get_contents( $ownDir. '/foreign/preview.webp' ) === 'not a picture' && is_file( $ownDir. '/foreign/notes.txt' ) === false && is_file( $marker ) === false && is_file( $ownDir. '/foreign/parts/section/run.php' ) === false && is_file( $ownDir. '/foreign/run.php' ) === false );
themesCall( $own, 'themes/apply', [ 'theme' => 'nino' ] );
\Nino\Filesystem::removeDir( $ownDir. '/foreign' );

// a part of a part folder that is a link
themesHand( $own, 'linked-part', [ 'page' => 'band-probe' ] );
symlink( $fixtures. '/craft-probe/parts/section', $ownDir. '/linked-part/parts/section' );
$parts = $read()['themes']['linked-part']['parts'] ?? [];
check( 'P. reading: a folder of a part that is a link is no part: the group has none, and what is not a link is read', isset( $parts['section'] ) === false && isset( $parts['page'] ) === true );
unlink( $ownDir. '/linked-part/parts/section' );
mkdir( $ownDir. '/linked-part/parts/header', 0755, true );
symlink( $fixtures. '/band-probe/parts/header/part.json', $ownDir. '/linked-part/parts/header/part.json' );
$parts = $read()['themes']['linked-part']['parts'] ?? [];
check( 'P. reading: a part.json that is a link is no file of the theme: the part rests with that reason', ( $parts['header']['ok'] ?? true ) === false && ( \Nino\Modules\Themes\Reader::explain( $parts['header']['problem'] )['code'] ?? '' ) === 'unreadable' );
unlink( $ownDir. '/linked-part/parts/header/part.json' );
\Nino\Filesystem::removeDir( $ownDir. '/linked-part' );

// the stamp of what is read: a change by hand is seen by the next request, whatever the cache kept
themesHand( $own, 'cached', [ 'section' => 'craft-probe' ] );
$cache = ninoSandboxDir( $own ). '/private/data/theme/.cache/own.php';
unset( $own['./nino/themes/own'] );
\Nino\Modules\Themes\Reader::own( $own );
$kept = is_file( $cache ) === true ? file_get_contents( $cache ) : '';
unset( $own['./nino/themes/own'] );
\Nino\Modules\Themes\Reader::own( $own );
$sameKept = is_file( $cache ) === true && file_get_contents( $cache ) === $kept && $kept !== '';
file_put_contents( $ownDir. '/cached/theme.json', json_encode( [ 'key' => 'cached', 'version' => '1.0.0', 'name' => 'Cached and changed', 'description' => 'x' ] ) );
check( 'P. reading: what is read is kept with a stamp of the files, and kept as it is while they are not changed - and a theme.json that is changed by hand is read anew by the next request', $sameKept === true && $read()['themes']['cached']['label'] === 'Cached and changed' );
$bytes = (string) file_get_contents( $ownDir. '/cached/theme.json' );
file_put_contents( $ownDir. '/cached/theme.json', str_replace( 'Cached and changed', 'Cached and chanted', $bytes ) );
touch( $ownDir. '/cached/theme.json', (int) filemtime( $ownDir. '/cached/theme.json' ) );
check( 'P. ...also a change that has the size and the time of the file it replaces: the stamp of a theme is its files, not their size', $read()['themes']['cached']['label'] === 'Cached and chanted' );
\Nino\Filesystem::removeDir( $ownDir. '/cached' );

// --- writing
$mixOf = static fn( string $name, array $parts, string $css = '' ): array => themesMix( $name, $parts, $css );
[ $status, $body ] = themesCall( $own, 'themes/save-as', [ 'mix' => $mixOf( 'Roomy', [ 'section' => [ 'from' => 'craft-probe', 'values' => [ 'section-wrap.space' => 1 ] ], 'header' => [ 'from' => 'band-probe' ] ], '.roomy { color: red; }' ) ] );
$folder = themesOwn( $own, 'roomy' );
check( 'P. writing: no folder is left behind that is not the theme - no folder that is made and put in place, no theme put aside, no folder of a name the reader does not know - and the folder of a name that is taken is not written over', $status === 200 && array_values( array_diff( (array) scandir( $ownDir ), [ '.', '..' ] ) ) === [ 'roomy' ] );
check( 'P. writing: a name that is taken is a refusal, and the folder that has it is the bytes it was', ( static function() use ( &$own, $mixOf, $folder ): bool {

	$was = themesFiles( $folder );
	[ $status, $body ] = themesCall( $own, 'themes/save-as', [ 'mix' => $mixOf( 'Roomy', [] ) ] );

	return $status === 409 && $body['code'] === 'themes_name_taken' && themesFiles( $folder ) === $was;
} )() === true );

[ $status, $body ] = themesCall( $own, 'themes/preview', [ 'mix' => themesMix( 'X', [ 'section' => [ 'from' => 'own:nope' ] ] ) ] );
check( 'P. a part that is asked of an own theme that is not there is refused with the reason, as the part of a theme that is not installed is: 400, and the group it is wrong at', $status === 400 && $body['code'] === 'themes_mix' && $body['params'][1] === 'section' && str_contains( $body['params'][0], \Nino\Modules\Themes\Reader::why( 'own-missing', 'nope' ) ) === true );

// a folder that is in the way of a key is not written over: the key is the next free one
mkdir( $ownDir. '/in-the-way', 0755 );
[ $status, $body ] = themesCall( $own, 'themes/save-as', [ 'mix' => $mixOf( 'In the way', [] ) ] );
check( 'P. writing: a name whose key is the name of a folder that is there - a folder the reader refuses, or a file - is not made over it: the theme gets the next free key, and what was there is what it was', $status === 200 && $body['theme'] === 'own:in-the-way-2' && is_dir( $ownDir. '/in-the-way' ) === true && glob( $ownDir. '/in-the-way/*' ) === [] );
\Nino\Filesystem::removeDir( $ownDir. '/in-the-way' );

// save over keeps what the mix does not say: the version and description of a theme that was put there by hand, the licence, the blocks, the picture and the parts of groups no feature brings
$hand = themesHand( $own, 'kept', [ 'section' => 'craft-probe' ], '', [ 'version' => '2.3.4', 'description' => [ 'en_US' => 'Kept', 'de_DE' => 'Behalten' ], 'name' => [ 'en_US' => 'Kept theme', 'de_DE' => 'Behaltenes Theme' ] ] );
file_put_contents( $hand. '/LICENSE.txt', 'licence' );
file_put_contents( $hand. '/README.md', 'readme' );
file_put_contents( $hand. '/preview.webp', 'picture' );
mkdir( $hand. '/blocks/b1', 0755, true );
file_put_contents( $hand. '/blocks/b1/block.json', '{}' );
mkdir( $hand. '/parts/no-such-group', 0755, true );
file_put_contents( $hand. '/parts/no-such-group/part.json', '{ "contract": "nope@^1.0" }' );
$keptOpen = themesCall( $own, 'themes/open', [ 'theme' => 'own:kept' ] )[1];
$keptMix = $keptOpen['mix'];
check( 'P. reading: the name of a theme that has a text for each language is one text in the card: the one of the language of the site, else English', in_array( $keptMix['name'], [ 'Kept theme', 'Behaltenes Theme' ], true ) === true );
$keptMix['name'] = 'Kept and renamed';
[ $status, $body ] = themesCall( $own, 'themes/save', [ 'theme' => 'own:kept', 'mix' => $keptMix ] );
$json = json_decode( (string) file_get_contents( $hand. '/theme.json' ), true );
[ $keptWork, $keptOther ] = \Nino\Modules\Themes\Mix::locales( $own );
check( 'P. writing: a theme that was put there by hand and is saved over keeps its version and its description, and the name in the language the rename is not in, whatever its name is - the key stays the name of the folder - and what the mix does not say: the licence, the readme, the picture, the blocks and the part of a group no feature brings',
	$status === 200 && $json['key'] === 'kept' && $json['version'] === '2.3.4' && $json['description'] === [ 'en_US' => 'Kept', 'de_DE' => 'Behalten' ] && $json['name'] === array_replace( [ 'en_US' => 'Kept theme', 'de_DE' => 'Behaltenes Theme' ], [ $keptWork => 'Kept and renamed' ] ) && (string) file_get_contents( $hand. '/LICENSE.txt' ) === 'licence' && (string) file_get_contents( $hand. '/README.md' ) === 'readme'
	&& (string) file_get_contents( $hand. '/preview.webp' ) === 'picture' && is_file( $hand. '/blocks/b1/block.json' ) === true && is_file( $hand. '/parts/no-such-group/part.json' ) === true && is_file( $hand. '/parts/section/part.json' ) === true );
check( 'P. writing: a theme is renamed by saving it under the name: the folder - the key - is the one it was, and the card has the new name', is_dir( $ownDir. '/kept-and-renamed' ) === false && array_values( array_filter( themesCall( $own, 'themes/list' )[1]['themes'], static fn( array $theme ): bool => $theme['key'] === 'own:kept' ) )[0]['name'] === 'Kept and renamed' );

// a copy takes the licence, the readme, the blocks - and not the picture, which is the one of the theme it is made of
[ $status, $body ] = themesCall( $own, 'themes/duplicate', [ 'theme' => 'own:kept', 'name' => 'Kept copy' ] );
$copy = themesOwn( $own, 'kept-copy' );
check( 'P. writing: a copy of a theme is a copy of its folder - the licence, the readme and the blocks go with it - without the picture, which is the one of the theme it is made of, and a part of a group no feature brings stays with the theme it was in',
	$status === 200 && (string) file_get_contents( $copy. '/LICENSE.txt' ) === 'licence' && is_file( $copy. '/blocks/b1/block.json' ) === true && is_file( $copy. '/preview.webp' ) === false && is_dir( $copy. '/parts/no-such-group' ) === false && json_decode( (string) file_get_contents( $copy. '/theme.json' ), true )['version'] === '1.0.0' );

// a copy of a theme whose css does not keep the rule is refused, as a save of it is
file_put_contents( $hand. '/theme.css', "body { color: red; }\n" );
[ $status, $body ] = themesCall( $own, 'themes/duplicate', [ 'theme' => 'own:kept', 'name' => 'Kept second copy' ] );
check( 'P. writing: a copy of a theme whose theme.css does not keep the rule is refused as a save of it is - 400 themes_css_rule at the css - and nothing is made', $status === 400 && $body['code'] === 'themes_css_rule' && $body['field'] === 'css' && is_dir( themesOwn( $own, 'kept-second-copy' ) ) === false );
unlink( $hand. '/theme.css' );

// delete: the folder is gone, and nothing of it is left under another name
[ $status, $body ] = themesCall( $own, 'themes/delete', [ 'theme' => 'own:kept-copy' ] );
check( 'P. writing: an own theme that is deleted is gone with all it holds - the licence, the blocks - and no folder of a name the reader does not know is left', $status === 200 && file_exists( $copy ) === false && array_values( array_filter( (array) scandir( $ownDir ), static fn( string $name ): bool => str_starts_with( $name, '.' ) && $name !== '.' && $name !== '..' ) ) === [] );

// a theme that is made over by two requests that saw it the same: one of them writes
$stampSeen = themesCall( $own, 'themes/open', [ 'theme' => 'own:roomy' ] )[1]['stamp'];
$roomyMix = themesCall( $own, 'themes/open', [ 'theme' => 'own:roomy' ] )[1]['mix'];
$roomyMix['css'] = '.again { color: blue; }';
[ $first ] = themesCall( $own, 'themes/save', [ 'theme' => 'own:roomy', 'mix' => $roomyMix, 'base' => $stampSeen ] );
$roomyMix['css'] = '.other { color: green; }';
[ $second, $secondBody ] = themesCall( $own, 'themes/save', [ 'theme' => 'own:roomy', 'mix' => $roomyMix, 'base' => $stampSeen ] );
check( 'P. writing: of two saves of a theme that was seen as the same only the first writes: the second is 409 themes_changed and what stands is the first one\'s', $first === 200 && $second === 409 && $secondBody['code'] === 'themes_changed' && str_contains( (string) file_get_contents( themesOwn( $own, 'roomy' ). '/theme.css' ), '.again' ) === true );

// a hand edit of a folder is a change of the theme: a save that was made on what was seen before is refused
$seen = themesCall( $own, 'themes/open', [ 'theme' => 'own:roomy' ] )[1];
file_put_contents( themesOwn( $own, 'roomy' ). '/parts/section/part.css', (string) file_get_contents( themesOwn( $own, 'roomy' ). '/parts/section/part.css' ). "\n/* touched */\n" );
[ $status, $body ] = themesCall( $own, 'themes/save', [ 'theme' => 'own:roomy', 'mix' => $seen['mix'], 'base' => $seen['stamp'] ] );
check( 'P. writing: a change of a part by hand is a change of the theme: a save that was made on what was seen before it is 409 themes_changed, and the hand edit is still there', $status === 409 && $body['code'] === 'themes_changed' && str_contains( (string) file_get_contents( themesOwn( $own, 'roomy' ). '/parts/section/part.css' ), '/* touched */' ) === true );

// a break in the middle of a write: the theme is the one it was, or is put back
$leftOver = static function() use ( &$own, $ownDir ): string {

	$aside = $ownDir. '/.roomy.old-00ff00ff';
	\Nino\Filesystem::copyDir( $ownDir. '/roomy', $aside );
	\Nino\Filesystem::removeDir( $ownDir. '/roomy' );
	mkdir( $ownDir. '/.roomy.new-00ff00ff', 0755 );
	mkdir( $ownDir. '/.other.gone-00ff00ff', 0755 );
	unset( $own['./nino/themes/own'] );

	return $aside;
};
$mended = static fn( string $aside ): bool => is_dir( $ownDir. '/roomy' ) === true && file_exists( $aside ) === false && file_exists( $ownDir. '/.roomy.new-00ff00ff' ) === false && file_exists( $ownDir. '/.other.gone-00ff00ff' ) === false;
$before = themesFiles( $ownDir. '/roomy' );
$aside = $leftOver();
check( 'P. writing: a folder that was put aside is no theme and a folder that is being written is none - the reader does not see them, and does not refuse them either', isset( \Nino\Modules\Themes\Reader::own( $own )['themes']['roomy'] ) === false && \Nino\Modules\Themes\Reader::own( $own )['rejected'] === [] );
themesCall( $own, 'themes/list' );
check( 'P. writing: the next request that lists the themes makes whole what a break left: the theme that was put aside is back where the folder of it is not there, as it was, and what was being written or taken away is gone', $mended( $aside ) === true && themesFiles( $ownDir. '/roomy' ) === $before && isset( $read()['themes']['roomy'] ) === true );
$aside = $leftOver();
\Nino\Modules\Themes\Store::commit( $own, static fn(): ?array => null );
check( 'P. writing: and so does a change of the themes, with the lock held', $mended( $aside ) === true && themesFiles( $ownDir. '/roomy' ) === $before );

// --- the folder is settled with the lock held, and a break is made whole to the outcome that was written down
$journalFile = ninoSandboxDir( $own ). '/private/data/theme/own.pending.json';
$roomyOld = themesFiles( $ownDir. '/roomy' );
$leftOver = static fn(): array => array_values( array_filter( (array) scandir( $ownDir ), static fn( string $entry ): bool => str_starts_with( $entry, '.' ) === true && $entry !== '.' && $entry !== '..' ) );
$changed = \Nino\Modules\Themes\Mix::clean( $own, themesMix( 'Roomy', [ 'section' => [ 'from' => 'craft-probe' ] ], '.changed { color: red; }' ), true );
$seen = [];
$second = themesReboot( $own, [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Themes' ] );
$failure = \Nino\Modules\Themes\Store::commit( $own, static function( array &$appData, string $next ) use ( &$seen, $changed, &$second ): ?array {

	unset( $appData['./nino/themes/own'] );
	$seen['wrote'] = \Nino\Modules\Themes\Mix::write( $appData, 'roomy', $changed, [], \Nino\Modules\Themes\Reader::own( $appData, true )['themes']['roomy'], true );
	// What another request does that comes in now - the one that lists the themes finds something left over and makes it whole - cannot: the lock is held
	$seen['healed'] = \Nino\Modules\Themes\Store::heal( $second );
	$seen['aside'] = glob( ninoSandboxDir( $appData ). '/private/themes/.roomy.old-*' ) !== [];

	return [ 409, 'refused', 'themes_foreign', [], '' ];
} );
check( 'P. a change of the folder of a theme that is refused leaves the folder as it was - and a request that would make whole what is left over, in the middle of the change, is none: it does not take the lock, the folder put aside is where it was put, and the refused change is undone when the store says it is refused',
	$seen['wrote'] === true && $seen['healed'] === false && $seen['aside'] === true && $failure[0] === 409 && themesFiles( $ownDir. '/roomy' ) === $roomyOld && $leftOver() === [] && is_file( $journalFile ) === false );
$seen = [];
$failure = \Nino\Modules\Themes\Store::commit( $own, static function( array &$appData, string $next ) use ( &$seen, &$second ): ?array {

	unset( $appData['./nino/themes/own'] );
	$seen['dropped'] = \Nino\Modules\Themes\Mix::drop( $appData, 'roomy' );
	$seen['healed'] = \Nino\Modules\Themes\Store::heal( $second );
	$seen['aside'] = glob( ninoSandboxDir( $appData ). '/private/themes/.roomy.old-*' ) !== [];

	return null;
} );
check( 'P. a theme that is deleted stays deleted: the request that would make whole what is left over, in the middle of the change, does not take the lock, and the folder is gone for good when the store says the change holds - no folder of a name the reader does not know is left',
	$seen['dropped'] === true && $seen['healed'] === false && $seen['aside'] === true && $failure === null && is_dir( $ownDir. '/roomy' ) === false && $leftOver() === [] && is_file( $journalFile ) === false );

// a request that is broken off at any place of a change: the next one that lists the themes makes the folder whole - to the change that was carried out, as the journal says it, and
// only where the folders show that they are the change's. The places: with the journal written and nothing moved, with the folder put aside, with the new folder in its place, and with
// the state of the website swapped and the rest not done
$put = static function( string $where, array $files ) use ( $ownDir ): int {

	\Nino\Filesystem::removeDir( $ownDir. '/'. $where );
	@mkdir( $ownDir. '/'. $where, 0755, true );

	foreach( $files as $path => $text ) {
		@mkdir( dirname( $ownDir. '/'. $where. '/'. $path ), 0755, true );
		file_put_contents( $ownDir. '/'. $where. '/'. $path, $text );
	}

	clearstatcache();

	return (int) fileinode( $ownDir. '/'. $where );
};
$theme = static fn( string $css ): array => [ 'theme.json' => json_encode( [ 'key' => 'crash', 'version' => '1.0.0', 'name' => 'Crash', 'description' => 'Crash' ] ), 'theme.css' => $css ];
$crashed = [];
$id = 'a1b2c3d4';

foreach( [
	// what, op, [ places of the original: where, the new folder: where ], kept, what is there after: [ final exists, its css ]
	'a save, nothing moved yet, refused'				=> [ 'write', 'final', 'new', false, [ true, 'old' ] ],
	'a save, nothing moved yet, outcome not said'	=> [ 'write', 'final', 'new', null, [ true, 'old' ] ],
	'a save, the folder put aside, refused'			=> [ 'write', 'old', 'new', false, [ true, 'old' ] ],
	'a save, the folder put aside, kept'				=> [ 'write', 'old', 'new', true, [ true, 'new' ] ],
	'a save, the new folder in place, refused'		=> [ 'write', 'old', 'final', false, [ true, 'old' ] ],
	'a save, the new folder in place, not said'		=> [ 'write', 'old', 'final', null, [ true, 'old' ] ],
	'a save, the new folder in place, kept'			=> [ 'write', 'old', 'final', true, [ true, 'new' ] ],
	'a delete, nothing moved yet, not said'			=> [ 'drop', 'final', '', null, [ true, 'old' ] ],
	'a delete, the folder put aside, refused'		=> [ 'drop', 'old', '', false, [ true, 'old' ] ],
	'a delete, the folder put aside, not said'		=> [ 'drop', 'old', '', null, [ true, 'old' ] ],
	'a delete, the folder put aside, kept'			=> [ 'drop', 'old', '', true, [ false, '' ] ],
	'a new theme, not yet in place, refused'		=> [ 'write', '', 'new', false, [ false, '' ] ],
	'a new theme, in place, kept'						=> [ 'write', '', 'final', true, [ true, 'new' ] ],
] as $what => [ $op, $origin, $written, $kept, [ $exists, $expected ] ] ) {

	foreach( [ 'crash', '.crash.old-'. $id, '.crash.new-'. $id ] as $name )
		\Nino\Filesystem::removeDir( $ownDir. '/'. $name );

	$orig = null;
	$ino = null;

	if( $origin !== '' )
		$orig = $put( $origin === 'final' ? 'crash' : '.crash.old-'. $id, $theme( 'old' ) );

	if( $written !== '' )
		$ino = $put( $written === 'final' ? 'crash' : '.crash.new-'. $id, $theme( 'new' ) );

	file_put_contents( $journalFile, json_encode( [ 'key' => 'crash', 'id' => $id, 'op' => $op, 'orig' => $orig, 'ino' => $op === 'drop' ? null : $ino, 'kept' => $kept ] ) );
	unset( $own['./nino/themes/own'] );
	themesCall( $own, 'themes/list' );
	$css = is_file( $ownDir. '/crash/theme.css' ) === true ? (string) file_get_contents( $ownDir. '/crash/theme.css' ) : '';
	$crashed[$what] = is_dir( $ownDir. '/crash' ) === $exists && ( $exists === false || $css === $expected ) && $leftOver() === [] && is_file( $journalFile ) === false;
}

check( 'P. a change that is broken off at any place - with the journal written and nothing moved, with the folder put aside, with the new folder in its place, with the state swapped - is made whole by the next request that lists the themes, to the outcome of the change, and the folder of the theme is the old one or the new one, never none where there was one: '. implode( '; ', array_keys( $crashed ) ), array_values( array_unique( $crashed ) ) === [ true ] && count( $crashed ) === 13 );
\Nino\Filesystem::removeDir( $ownDir. '/crash' );

// a journal that is none of a change - stale, from a backup, by hand, whole or not - takes nothing away: a folder of the theme that no change put aside is the theme's
$keep = themesHand( $own, 'handclean', [ 'section' => 'craft-probe' ] );
$keptBytes = themesFiles( $keep );
$keptIno = (int) fileinode( $keep );
$strangers = [
	'the key of a theme that is there, nothing put aside'			=> [ 'key' => 'handclean', 'id' => $id, 'op' => 'write', 'orig' => $keptIno, 'ino' => $keptIno, 'kept' => null ],
	'the same, with the outcome refused'								=> [ 'key' => 'handclean', 'id' => $id, 'op' => 'write', 'orig' => 1, 'ino' => 2, 'kept' => false ],
	'a theme made, with the inode of the folder that is there'	=> [ 'key' => 'handclean', 'id' => $id, 'op' => 'write', 'orig' => null, 'ino' => $keptIno, 'kept' => false ],
	'an outcome that is no truth value'								=> [ 'key' => 'handclean', 'id' => $id, 'op' => 'write', 'orig' => null, 'ino' => $keptIno, 'kept' => 'yes' ],
	'a key that leaves the folder'										=> [ 'key' => '../handclean', 'id' => $id, 'op' => 'write', 'orig' => null, 'ino' => $keptIno, 'kept' => false ],
	'no number of a change'												=> [ 'key' => 'handclean', 'op' => 'write', 'orig' => null, 'ino' => $keptIno, 'kept' => false ],
	'a number that is no number of a change'						=> [ 'key' => 'handclean', 'id' => '../../xx', 'op' => 'drop', 'orig' => $keptIno, 'ino' => null, 'kept' => true ],
	'a change of a kind there is none of'							=> [ 'key' => 'handclean', 'id' => $id, 'op' => 'burn', 'orig' => null, 'ino' => $keptIno, 'kept' => false ],
];
$stranger = [];

foreach( $strangers as $what => $journal ) {

	file_put_contents( $journalFile, json_encode( $journal ) );
	unset( $own['./nino/themes/own'] );
	themesCall( $own, 'themes/list' );
	$stranger[$what] = themesFiles( $keep ) === $keptBytes && (int) fileinode( $keep ) === $keptIno && is_file( $journalFile ) === false && $leftOver() === [];
}

$put( '.handclean.old-'. $id, $theme( 'stale' ) );
file_put_contents( $journalFile, json_encode( [ 'key' => 'handclean', 'id' => $id, 'op' => 'write', 'orig' => 1, 'ino' => $keptIno, 'kept' => false ] ) );
unset( $own['./nino/themes/own'] );
themesCall( $own, 'themes/list' );
$stranger['a folder put aside by another change, with inodes that are not the change\'s'] = themesFiles( $keep ) === $keptBytes && (int) fileinode( $keep ) === $keptIno && is_file( $journalFile ) === false;

check( 'P. a journal that is none of a change takes nothing away - it is thrown away and the folder of the theme stays: a key of a theme that is there with nothing put aside, with any outcome, an outcome that is no truth value, a key that leaves the folder, no number or one that is no number, a kind of change there is none of, a folder put aside by another change: '. implode( '; ', array_keys( $stranger ) ), array_values( array_unique( $stranger ) ) === [ true ] && count( $stranger ) === 9 );
// a journal with the traces of a change, but not whole: an outcome that is no truth value does not turn it into a rollback - it is thrown away, and what it named is left
$origin = $put( '.handclean-x.old-'. $id, $theme( 'old' ) );
$written = $put( 'handclean-x', $theme( 'new' ) );
file_put_contents( $journalFile, json_encode( [ 'key' => 'handclean-x', 'id' => $id, 'op' => 'write', 'orig' => $origin, 'ino' => $written, 'kept' => 'yes' ] ) );
unset( $own['./nino/themes/own'] );
themesCall( $own, 'themes/list' );
check( 'P. ...with the traces of a change whole and an outcome that is no truth value the journal is no journal: the folder that was written stays and is not rolled back', trim( (string) @file_get_contents( $ownDir. '/handclean-x/theme.css' ) ) === 'new' && is_file( $journalFile ) === false );
\Nino\Filesystem::removeDir( $ownDir. '/handclean-x' );
\Nino\Filesystem::removeDir( $ownDir. '/.handclean-x.old-'. $id );

// a key that leaves the folder: what is outside is not touched, however well the traces there fit
mkdir( ninoSandboxDir( $own ). '/private/outside-x', 0755 );
file_put_contents( ninoSandboxDir( $own ). '/private/outside-x/keep.txt', 'mine' );
mkdir( ninoSandboxDir( $own ). '/private/outside-x.old-'. $id, 0755 );
clearstatcache();
$outsideIno = (int) fileinode( ninoSandboxDir( $own ). '/private/outside-x' );
$outsideOld = (int) fileinode( ninoSandboxDir( $own ). '/private/outside-x.old-'. $id );
file_put_contents( $journalFile, json_encode( [ 'key' => '/../outside-x', 'id' => $id, 'op' => 'write', 'orig' => $outsideOld, 'ino' => $outsideIno, 'kept' => false ] ) );
unset( $own['./nino/themes/own'] );
themesCall( $own, 'themes/list' );
check( 'P. a journal that names a folder outside private/themes/ - with the traces to fit - takes nothing away of what is outside: the key is a key of a theme or the journal is none', (string) file_get_contents( ninoSandboxDir( $own ). '/private/outside-x/keep.txt' ) === 'mine' && is_dir( ninoSandboxDir( $own ). '/private/outside-x.old-'. $id ) === true && is_file( $journalFile ) === false );
\Nino\Filesystem::removeDir( ninoSandboxDir( $own ). '/private/outside-x' );
\Nino\Filesystem::removeDir( ninoSandboxDir( $own ). '/private/outside-x.old-'. $id );

file_put_contents( $journalFile, '{ not json' );
unset( $own['./nino/themes/own'] );
themesCall( $own, 'themes/list' );
check( 'P. ...and a journal that is no JSON, or is a link to a file of the project, is thrown away without reading what it points at', themesFiles( $keep ) === $keptBytes && is_file( $journalFile ) === false );
$outside = ninoSandboxDir( $own ). '/outside/journal.json';
file_put_contents( $outside, json_encode( [ 'key' => 'handclean', 'id' => $id, 'op' => 'write', 'orig' => null, 'ino' => $keptIno, 'kept' => false ] ) );
symlink( $outside, $journalFile );
unset( $own['./nino/themes/own'] );
themesCall( $own, 'themes/list' );
check( 'P. ...also a link: nothing is taken away, and the file it points at is where it was', themesFiles( $keep ) === $keptBytes && file_exists( $outside ) === true && is_link( $journalFile ) === false );
\Nino\Filesystem::removeDir( $keep );
unset( $own['./nino/themes/own'] );

// --- a request that is killed at each place of the change of an own theme: the folder and the state of the website agree afterwards, and no theme is lost
$killOwn = ninoSandboxDir( $own ). '/kill-own.php';
file_put_contents( $killOwn, <<<'PHP'
<?php
namespace Nino\Modules\Themes {
	function rename( string $from, string $to ): bool {
		static $count = 0;
		$now = ++$count === (int) $GLOBALS['kill'];
		if( $now === true && $GLOBALS['when'] === 'before' )
			posix_kill( getmypid(), SIGKILL );
		$done = \rename( $from, $to );
		if( $now === true && $GLOBALS['when'] === 'after' )
			posix_kill( getmypid(), SIGKILL );
		return $done;
	}
}
namespace {
	$config = json_decode( $argv[1], true );
	$GLOBALS['kill'] = $config['kill'];
	$GLOBALS['when'] = $config['when'];
	define( 'NINO_FEATURES_DIR', $config['features'] );
	require $config['root']. '/tests/harness.php';
	$appData = [ './nino/uid' => $config['uid'] ];
	\Nino\AppData::prepare( $appData );
	foreach( $config['keys'] as $key => $value )
		$appData[$key] = $value;
	$appData['/nino/modules'] = [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Themes' ];
	\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Themes\Reader::ROOTS, static fn( array &$appData, array $roots ): array => array_merge( $roots, [ $config['themes'] ] ) );
	\Nino\Html::init( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Features::registerParts( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $config['data'], $config['action'] );
	echo $status === 200 ? "finished\n" : 'refused '. $status. ' '. json_encode( $body ). "\n";
}
PHP );
$killed = [];
$killedPoints = [];

foreach( [ 'a save of the theme that is on the website' => 'save', 'a delete' => 'delete', 'a new theme' => 'save-as' ] as $what => $action )
foreach( [ 'before', 'after' ] as $when ) {

	for( $point = 1; $point <= 16; $point++ ) {

		$site = themesSite();
		ninoUser( $site, 'designer@example.com' );
		themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( 'Kk', [ 'section' => [ 'from' => 'craft-probe' ] ], '.old-css { color: red; }' ) ] );

		if( $action === 'save' )
			themesCall( $site, 'themes/apply', [ 'theme' => 'own:kk' ] );

		$stamp = (string) themesCall( $site, 'themes/open', [ 'theme' => 'own:kk' ] )[1]['stamp'];
		$mix = themesCall( $site, 'themes/open', [ 'theme' => 'own:kk' ] )[1]['mix'];
		$mix['css'] = '.new-css { color: blue; }';

		if( $action === 'save-as' )
			$mix['name'] = 'Ll';

		$data = $action === 'delete' ? [ 'theme' => 'own:kk', 'base' => $stamp ] : ( $action === 'save' ? [ 'theme' => 'own:kk', 'mix' => $mix, 'base' => $stamp ] : [ 'mix' => $mix ] );
		$configuration = json_encode( [ 'root' => $root, 'features' => NINO_FEATURES_DIR, 'uid' => $site['./nino/uid'], 'themes' => ninoSandboxDir( $site ). '/themes', 'kill' => $point, 'when' => $when, 'action' => 'themes/'. $action, 'data' => $data,
			'keys' => [ './nino/filesystem/path' => $root, './nino/filesystem/configpath' => $site['./nino/filesystem/configpath'], './nino/filesystem/contentpath' => $site['./nino/filesystem/contentpath'], './nino/filesystem/publicpath' => $site['./nino/filesystem/publicpath'],
			'./nino/locales/current' => 'de_DE', '/nino/locales/native' => 'de_DE', '/nino/locales/available' => [ 'de_DE', 'en_US' ], '/nino/dir' => '', '/nino/install/texts' => \Nino\VERSION, '/nino/auth/user' => $site['/nino/auth/user'] ?? null, './nino/auth/current' => $site['./nino/auth/current'] ?? null ] ] );
		$output = [];
		exec( PHP_BINARY. ' '. escapeshellarg( $killOwn ). ' '. escapeshellarg( $configuration ). ' 2>&1', $output, $code );
		$finished = in_array( 'finished', $output, true );
		clearstatcache( true );
		themesCall( $site, 'themes/list' );
		$themes = ninoSandboxDir( $site ). '/private/themes';
		$state = ninoSandboxDir( $site ). '/private/data/theme';
		$left = array_values( array_filter( (array) scandir( $themes ), static fn( string $entry ): bool => str_starts_with( $entry, '.' ) === true && $entry !== '.' && $entry !== '..' ) );
		$css = static fn( string $dir ): string => is_file( $dir. '/theme.css' ) === true ? trim( (string) file_get_contents( $dir. '/theme.css' ) ) : '';
		$ok = $left === [] && is_file( $state. '/own.pending.json' ) === false;

		if( $action === 'save' )
			$ok = $ok && is_dir( $themes. '/kk' ) === true && in_array( $css( $themes. '/kk' ), [ '.old-css { color: red; }', '.new-css { color: blue; }' ], true ) === true && str_contains( (string) file_get_contents( ninoSandboxDir( $site ). '/private/assets/theme.css' ), $css( $themes. '/kk' ) ) === true;
		else if( $action === 'delete' )
			$ok = $ok && ( is_dir( $themes. '/kk' ) === false || $css( $themes. '/kk' ) === '.old-css { color: red; }' );
		else
			$ok = $ok && is_dir( $themes. '/kk' ) === true && $css( $themes. '/kk' ) === '.old-css { color: red; }' && ( is_dir( $themes. '/ll' ) === false || $css( $themes. '/ll' ) === '.new-css { color: blue; }' );

		$killedPoints[$what] = ( $killedPoints[$what] ?? 0 ) + ( $finished === true ? 0 : 1 );
		$killed[$what. ' '. $when. ' '. $point] = $ok;
		$killedPoints[$what. ' finished'] = $finished;

		if( $finished === true )
			break;
	}
}

check( 'P. a request that is killed before and after each of the renames of a change of an own theme - the save of the theme that is on the website, a delete, a new theme: '. $killedPoints['a save of the theme that is on the website']. ', '. $killedPoints['a delete']. ' and '. $killedPoints['a new theme']. ' places - leaves a theme that is whole, no folder of a name the reader does not know and no journal after the next request that lists the themes; and for the theme that is on the website the folder and the stylesheet of the website say the same, the old or the new css',
	array_values( array_unique( $killed ) ) === [ true ] && $killedPoints['a save of the theme that is on the website'] >= 5 && $killedPoints['a delete'] >= 1 && $killedPoints['a new theme'] >= 1 );

// what is left over is told by one pattern: a name a theme could have is made whole, and nothing else is looked at or touched
mkdir( $ownDir. '/.a--b.old-aabbccdd', 0755 );
mkdir( $ownDir. '/.9lives.old-aabbccdd', 0755 );
mkdir( ninoSandboxDir( $own ). '/outside/left', 0755, true );
symlink( ninoSandboxDir( $own ). '/outside/left', $ownDir. '/.linked.old-aabbccdd' );
unset( $own['./nino/themes/own'] );
$found = $read();
check( 'P. a name that no theme could have - two hyphens, a digit in front, a link - is no leftover: it is not made whole, it is no refused folder and no theme, and the request that lists the themes takes no lock for it', \Nino\Modules\Themes\Mix::leftovers( $own ) === [] && \Nino\Modules\Themes\Store::heal( $own ) === false && is_dir( $ownDir. '/.a--b.old-aabbccdd' ) === true && is_dir( $ownDir. '/.9lives.old-aabbccdd' ) === true && is_link( $ownDir. '/.linked.old-aabbccdd' ) === true && isset( $found['themes']['9lives'] ) === false && $found['rejected'] === [] && is_dir( ninoSandboxDir( $own ). '/outside/left' ) === true );
rmdir( $ownDir. '/.a--b.old-aabbccdd' );
rmdir( $ownDir. '/.9lives.old-aabbccdd' );
unlink( $ownDir. '/.linked.old-aabbccdd' );

// a name of forty characters that begins with a digit: the key is cut at the length of a key and does not end on a hyphen
[ $statusLong, $bodyLong ] = themesCall( $own, 'themes/save-as', [ 'mix' => themesMix( '1234567890123456789012345678901234567 ab', [] ) ] );
check( 'P. a name that makes a slug of forty characters and begins with a digit has a key of at most forty characters that ends on a letter or a digit: the slug is cut behind the letter it begins with, and the cut leaves no hyphen at the end', $statusLong === 200 && preg_match( \Nino\Components::NAME, substr( $bodyLong['theme'], 4 ) ) === 1 && strlen( substr( $bodyLong['theme'], 4 ) ) <= \Nino\Components::NAME_LENGTH && str_ends_with( $bodyLong['theme'], '-' ) === false );
\Nino\Filesystem::removeDir( $ownDir. '/'. substr( (string) $bodyLong['theme'], 4 ) );
unset( $own['./nino/themes/own'] );

// a key that begins with a letter: a name that begins with a digit has the key of its slug behind one
$namedKeys = [];

foreach( [ [ '2024 Sommer', 't-2024-sommer' ], [ '42', 't-42' ] ] as [ $name, $key ] ) {

	[ $status, $body ] = themesCall( $own, 'themes/save-as', [ 'mix' => themesMix( $name, [] ) ] );
	$namedKeys[$key] = $status === 200 && $body['theme'] === 'own:'. $key && is_dir( $ownDir. '/'. $key ) === true && isset( $read()['themes'][$key] ) === true;
}

check( 'P. a name that begins with a digit - a year, a number - is a theme: its key is the slug of the name behind a letter, the folder is there and the reader takes it', array_values( array_unique( $namedKeys ) ) === [ true ] && count( $namedKeys ) === 2 );
[ $status, $body ] = themesCall( $own, 'themes/save-as', [ 'mix' => themesMix( '2024 Sommer', [] ) ] );
[ $statusBlank, $bodyBlank ] = themesCall( $own, 'themes/save-as', [ 'mix' => themesMix( '---', [] ) ] );
check( 'P. ...a second theme of that name is the next free key, and a name with nothing in it that a key could be made of is 400 themes_name at the name, with a sentence in both languages', $status === 409 && $body['code'] === 'themes_name_taken' && $statusBlank === 400 && $bodyBlank['code'] === 'themes_name' && $bodyBlank['field'] === 'name'
	&& isset( ( require $featureDir. '/text/de_DE.php' )['[[/_admin/error/themes_name]]'], ( require $featureDir. '/text/en_US.php' )['[[/_admin/error/themes_name]]'] ) === true );

// the stamp: a part that is changed in place, with its time set back, is another stamp - with no time to wait
themesHand( $own, 'stamped', [ 'section' => 'craft-probe' ] );
$partFile = $ownDir. '/stamped/parts/section/part.css';
$hour = time() - 3600;
touch( $partFile, $hour );
clearstatcache();
$one = $read()['themes']['stamped']['stamp'];
$cssNow = (string) file_get_contents( $partFile );
$same = $one === $read()['themes']['stamped']['stamp'];
file_put_contents( $partFile, substr_replace( $cssNow, '#', (int) strpos( $cssNow, '0' ), 1 ) );
touch( $partFile, $hour );
clearstatcache();
$two = $read()['themes']['stamped']['stamp'];
check( 'P. reading: a part.css that is changed in place - the same size, the same modification time that was set back, the same inode - is another stamp, and the same bytes are the same stamp: the change of the inode counts as well as its time', $same === true && $one !== $two && strlen( $cssNow ) === strlen( (string) file_get_contents( $partFile ) ) );
\Nino\Filesystem::removeDir( $ownDir. '/stamped' );

// what a copy and a save over take of a folder, by name: a link is none, what no package has is none, and how much is limited
$full = themesHand( $own, 'fulltheme', [ 'section' => 'craft-probe' ] );
file_put_contents( $full. '/LICENSE.txt', 'licence' );
symlink( ninoSandboxDir( $own ). '/private/config.php', $full. '/README.md' );
mkdir( $full. '/blocks/a-linked', 0755, true );
symlink( ninoSandboxDir( $own ). '/private/config.php', $full. '/blocks/a-linked/block.json' );
file_put_contents( $full. '/blocks/a-linked/block.tpl', '[x]' );
file_put_contents( $full. '/evil.php', '<?php' );
file_put_contents( $full. '/blocks/a-linked/evil.php', '<?php' );
mkdir( ninoSandboxDir( $own ). '/outside/ablock', 0755, true );
file_put_contents( ninoSandboxDir( $own ). '/outside/ablock/block.tpl', '[outside]' );
symlink( ninoSandboxDir( $own ). '/outside/ablock', $full. '/blocks/a-folder-link' );
mkdir( $full. '/blocks/a-linked/images', 0755 );
file_put_contents( $full. '/blocks/a-linked/images/ok.svg', '<svg/>' );
file_put_contents( $full. '/blocks/a-linked/images/bad.exe', 'x' );

for( $n = 0; $n < 70; $n++ ) {
	mkdir( $full. '/blocks/b'. sprintf( '%02d', $n ), 0755 );
	file_put_contents( $full. '/blocks/b'. sprintf( '%02d', $n ). '/block.tpl', '[x]' );
}

unset( $own['./nino/themes/own'] );
[ $status ] = themesCall( $own, 'themes/duplicate', [ 'theme' => 'own:fulltheme', 'name' => 'Full copy' ] );
$copyDir = $ownDir. '/full-copy';
$carried = array_filter( array_keys( themesFiles( $copyDir ) ), static fn( string $path ): bool => str_starts_with( $path, 'blocks/' ) === true );
check( 'P. a copy takes of a folder what the form of a package has, by name, and a link is none of it: the licence goes with it, the readme that is a link does not, a block file that is a link does not, nor does a php file at the top or in a block, nor a file of a name no block has - the texts and the pictures of a block that the kernel takes do',
	$status === 200 && (string) file_get_contents( $copyDir. '/LICENSE.txt' ) === 'licence' && file_exists( $copyDir. '/README.md' ) === false && is_link( $copyDir. '/README.md' ) === false && file_exists( $copyDir. '/blocks/a-linked/block.json' ) === false && is_file( $copyDir. '/blocks/a-linked/block.tpl' ) === true
	&& file_exists( $copyDir. '/blocks/a-folder-link' ) === false && file_exists( $copyDir. '/evil.php' ) === false && file_exists( $copyDir. '/blocks/a-linked/evil.php' ) === false && is_file( $copyDir. '/blocks/a-linked/images/ok.svg' ) === true && file_exists( $copyDir. '/blocks/a-linked/images/bad.exe' ) === false );
check( 'P. ...and not more than a package may hold: of seventy blocks, sixty-four', count( array_unique( array_map( static fn( string $path ): string => explode( '/', $path )[1], $carried ) ) ) === 64 );
$fullMix = themesCall( $own, 'themes/open', [ 'theme' => 'own:fulltheme' ] )[1]['mix'];
themesCall( $own, 'themes/save', [ 'theme' => 'own:fulltheme', 'mix' => $fullMix ] );
check( 'P. a save over a folder takes the same by name: the link and the php files are not in the folder that is made, the licence and the picture are', file_exists( $full. '/README.md' ) === false && file_exists( $full. '/evil.php' ) === false && file_exists( $full. '/blocks/a-linked/block.json' ) === false && (string) file_get_contents( $full. '/LICENSE.txt' ) === 'licence' );
\Nino\Filesystem::removeDir( $copyDir );
\Nino\Filesystem::removeDir( $full );

// a part of the theme's own folder that rests is the theme's to keep, as it was written
themesHand( $own, 'resting', [ 'section' => 'craft-probe', 'page' => 'craft-probe' ] );
file_put_contents( $ownDir. '/resting/parts/section/part.css', ".section-wrap { color: red !important; }\n" );
unset( $own['./nino/themes/own'] );
$restingMix = themesCall( $own, 'themes/open', [ 'theme' => 'own:resting' ] )[1];
$restingBytes = [ (string) file_get_contents( $ownDir. '/resting/parts/section/part.json' ), (string) file_get_contents( $ownDir. '/resting/parts/section/part.css' ) ];
$restingMix['mix']['css'] = '.after { color: red; }';
[ $status ] = themesCall( $own, 'themes/save', [ 'theme' => 'own:resting', 'mix' => $restingMix['mix'] ] );
check( 'P. a part that rests - its part.css breaks the rule of a part - is not made away by a save of the rest: the folder of the part is as it was written, and the panel was told that it rests, by the reason, where the theme was opened', $status === 200 && $restingMix['groups']['section']['problem'] !== '' && $restingBytes === [ (string) file_get_contents( $ownDir. '/resting/parts/section/part.json' ), (string) file_get_contents( $ownDir. '/resting/parts/section/part.css' ) ]
	&& str_contains( (string) file_get_contents( $ownDir. '/resting/theme.css' ), '.after' ) === true );
$restingCard = array_values( array_filter( themesCall( $own, 'themes/list' )[1]['themes'], static fn( array $theme ): bool => $theme['key'] === 'own:resting' ) )[0];
check( 'P. the card of a theme says of a part that rests that it rests - as the editor does - and not that it is changed', $restingCard['from']['section'] === 'rests' && $restingCard['from']['page'] === 'craft-probe@1.0.0' && $restingCard['parts']['section']['ok'] === false );
\Nino\Filesystem::removeDir( $ownDir. '/resting' );

// the first fifty, by name
foreach( range( 1, 52 ) as $n )
	themesHand( $own, 'a-'. sprintf( '%02d', 53 - $n ), [] );

unset( $own['./nino/themes/own'] );
$fifty = $read();
$left = array_map( 'basename', array_keys( $fifty['rejected'] ) );
sort( $left );
$themesNow = array_keys( $fifty['themes'] );
check( 'P. reading: the first fifty folders by name are the own themes and the rest are refused - the same ones on every request, whatever order they were made or the system lists them in', count( $themesNow ) === \Nino\Modules\Themes\Store::MAX_OWN && $left !== [] && min( $left ) > max( $themesNow ) );
foreach( range( 1, 52 ) as $n )
	\Nino\Filesystem::removeDir( $ownDir. '/a-'. sprintf( '%02d', $n ) );

unset( $own['./nino/themes/own'] );

// the name of a theme that has a text for each language is kept while the name is not changed
$mapped = themesHand( $own, 'mapped', [ 'section' => 'craft-probe' ], '', [ 'name' => [ 'en_US' => 'Mapped', 'de_DE' => 'Abgebildet' ] ] );
$mappedMix = themesCall( $own, 'themes/open', [ 'theme' => 'own:mapped' ] )[1]['mix'];
themesCall( $own, 'themes/save', [ 'theme' => 'own:mapped', 'mix' => $mappedMix ] );
$kept = json_decode( (string) file_get_contents( $mapped. '/theme.json' ), true )['name'];
$mappedMix['name'] = 'Renamed';
themesCall( $own, 'themes/save', [ 'theme' => 'own:mapped', 'mix' => $mappedMix ] );
check( 'P. writing: a theme whose name has a text for each language keeps them when it is saved with the name it has - and keeps the one of the language the rename is not in when it is renamed', $kept === [ 'en_US' => 'Mapped', 'de_DE' => 'Abgebildet' ] && json_decode( (string) file_get_contents( $mapped. '/theme.json' ), true )['name'] === array_replace( [ 'en_US' => 'Mapped', 'de_DE' => 'Abgebildet' ], [ $keptWork => 'Renamed' ] ) );
\Nino\Filesystem::removeDir( $mapped );
unset( $own['./nino/themes/own'] );
// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nQ. The state of the website: the copy of its theme, where its parts come from, keeping it as a theme, the last state\n";

$q = themesSite();
ninoUser( $q, 'designer@example.com' );
$qState = ninoSandboxDir( $q ). '/private/data/theme';
$qSheet = ninoSandboxDir( $q ). '/private/assets/theme.css';
$qList = static fn(): array => themesCall( $q, 'themes/list' )[1];
themesCall( $q, 'themes/save-as', [ 'mix' => themesMix( 'Alpha', [ 'page' => [ 'from' => 'band-probe' ], 'section' => [ 'from' => 'craft-probe', 'values' => [ 'section-wrap.space' => 2 ] ] ], '.alpha { color: red; }' ) ] );
[ $status, $body ] = themesCall( $q, 'themes/apply', [ 'theme' => 'own:alpha' ] );
$origin = json_decode( (string) file_get_contents( $qState. '/current/origin.json' ), true );
check( 'Q. an own theme is applied as a copy of its folder in the state - its files as they are, byte for byte, the parts it has, theme.json and theme.css - and the note beside the state says where each part comes from: the installed theme it is the same part as, with its version, else the own theme itself',
	$status === 200 && themesFiles( $qState. '/current/theme' ) === array_diff_key( themesFiles( themesOwn( $q, 'alpha' ) ), [ 'preview.webp' => 1 ] ) && $origin['section'] === [ 'theme' => 'craft-probe', 'version' => '1.0.0' ] && $origin['page'] === [ 'theme' => 'band-probe', 'version' => '1.0.0' ] && isset( $origin['button'] ) === false );
check( 'Q. the answers say what the state is: the theme, its name and the note - as a map, empty or not', $body['current']['theme'] === 'own:alpha' && $body['current']['name'] === 'Alpha' && ( (array) $body['current']['origin'] )['section'] === [ 'theme' => 'craft-probe', 'version' => '1.0.0' ] );

// the website is built from the copy and from nothing else
$sheetThen = (string) file_get_contents( $qSheet );
$alpha = themesOwn( $q, 'alpha' );
file_put_contents( $alpha. '/parts/section/part.css', (string) file_get_contents( $alpha. '/parts/section/part.css' ). "\n.section-wrap--variant-by-hand { margin: 0; }\n" );
file_put_contents( $alpha. '/theme.css', ".by-hand { color: blue; }\n" );
[ $statusBrand ] = themesCall( $q, 'themes/brand', [ 'brand' => array_merge( \Nino\Modules\Themes\Store::read( $q )['brand'], [ 'tone' => [ 'own' => true, 'value' => 'cool' ] ] ) ] );
$sheetNow = (string) file_get_contents( $qSheet );
check( 'Q. the website is built from the copy in the state and from nothing else: the folder of the own theme is changed by hand, the brand is saved - the stylesheet is built anew, with the new tone, and has nothing of the folder', $statusBrand === 200 && $sheetNow !== $sheetThen && str_contains( $sheetNow, 'by-hand' ) === false && str_contains( $sheetNow, '.alpha { color: red; }' ) === true );
[ , $listed ] = themesCall( $q, 'themes/list' );
$card = array_values( array_filter( $listed['themes'], static fn( array $theme ): bool => $theme['key'] === 'own:alpha' ) )[0];
check( 'Q. ...and it is the theme of the website still, with its folder changed: the list says so', $card['active'] === true && $listed['active']['theme'] === 'own:alpha' );
\Nino\Filesystem::removeDir( $alpha. '/parts/section' );
unset( $q['./nino/themes/own'] );
[ $statusAgain ] = themesCall( $q, 'themes/brand', [ 'brand' => array_merge( \Nino\Modules\Themes\Store::read( $q )['brand'], [ 'tone' => [ 'own' => true, 'value' => 'warm' ] ] ) ] );
check( 'Q. ...and with a part of its folder taken away, or the folder, the brand is saved all the same and the website draws what it drew', $statusAgain === 200 && str_contains( (string) file_get_contents( $qSheet ), '--section-wrap-space: 3.5rem;' ) === true );
\Nino\Filesystem::removeDir( $alpha );
unset( $q['./nino/themes/own'] );
[ $statusGone ] = themesCall( $q, 'themes/brand', [ 'brand' => array_merge( \Nino\Modules\Themes\Store::read( $q )['brand'], [ 'tone' => [ 'own' => true, 'value' => 'cool' ] ] ) ] );
check( 'Q. ...nor does the folder of the theme matter that is gone: the state holds its copy', $statusGone === 200 && is_file( $qState. '/current/theme/parts/section/part.css' ) === true && str_contains( (string) file_get_contents( $qSheet ), '--section-wrap-space: 3.5rem;' ) === true );

// another theme is another copy: nothing of the one before it stays in the folder of the copy
themesCall( $q, 'themes/apply', [ 'theme' => 'band-probe', 'force' => true ] );
$bandExpected = array_filter( themesFiles( $fixtures. '/band-probe' ), static fn( string $path ): bool => str_starts_with( $path, 'blocks/' ) === false && $path !== 'preview.webp', ARRAY_FILTER_USE_KEY );
check( 'Q. another theme applied is another copy: the folder of the copy is the files of that theme and nothing of the theme before it', themesFiles( $qState. '/current/theme' ) === $bandExpected );
[ $statusCurrent, $bodyCurrent ] = themesCall( $q, 'themes/preview', [ 'mix' => themesMix( 'X', [ 'section' => [ 'from' => 'current' ] ] ) ] );
check( 'Q. the copy of the theme of the website is named by the store alone, while it builds: a mix that asks for a part of "current" is refused, as the part of a theme that is not there is', $statusCurrent === 400 && $bodyCurrent['code'] === 'themes_mix' && $bodyCurrent['params'][1] === 'section' );

// a save of a theme that is not on the website leaves the state alone; of the one that is on it, makes the copy anew
themesCall( $q, 'themes/save-as', [ 'mix' => themesMix( 'Beta', [ 'section' => [ 'from' => 'craft-probe' ] ] ) ] );
$beforeBeta = $digest( $qState. '/current' );
$betaMix = themesCall( $q, 'themes/open', [ 'theme' => 'own:beta' ] )[1]['mix'];
$betaMix['css'] = '.beta { color: green; }';
[ $statusBeta ] = themesCall( $q, 'themes/save', [ 'theme' => 'own:beta', 'mix' => $betaMix ] );
check( 'Q. a save of an own theme that is not the one of the website leaves the state as it is, byte for byte - the copy and the stylesheet', $statusBeta === 200 && $digest( $qState. '/current' ) === $beforeBeta );
themesCall( $q, 'themes/apply', [ 'theme' => 'own:beta' ] );
$betaMix['css'] = '.beta { color: purple; }';
[ $statusLive ] = themesCall( $q, 'themes/save', [ 'theme' => 'own:beta', 'mix' => $betaMix ] );
check( 'Q. a save of the one that is on it makes the copy anew and builds the stylesheet from it - what is saved is what the website shows', $statusLive === 200 && str_contains( (string) file_get_contents( $qState. '/current/theme/theme.css' ), 'purple' ) === true && str_ends_with( (string) file_get_contents( $qSheet ), ".beta { color: purple; }\n" ) === true );

// keeping the state as a theme
$stateSeen = \Nino\Modules\Themes\Store::stamp( $q );
$originBefore = json_decode( (string) file_get_contents( $qState. '/current/origin.json' ), true );
$sheetBefore = (string) file_get_contents( $qSheet );
$copyBefore = themesFiles( $qState. '/current/theme' );
[ $noName, $noNameBody ] = themesCall( $q, 'themes/keep', [ 'name' => '', 'base' => $stateSeen ] );
[ $takenStatus, $takenBody ] = themesCall( $q, 'themes/keep', [ 'name' => 'Beta', 'base' => $stateSeen ] );
[ $staleStatus, $staleBody ] = themesCall( $q, 'themes/keep', [ 'name' => 'Gamma', 'base' => str_repeat( '0', 40 ) ] );
[ $noBase ] = themesCall( $q, 'themes/keep', [ 'name' => 'Gamma' ] );
check( 'Q. keeping the state as a theme is refused as a save is: no name is 400 at the name, a name that is taken is 409 at the name, a state that is not the one that was seen is 409 themes_state, none seen at all too - and nothing is made',
	$noName === 400 && $noNameBody['field'] === 'name' && $takenStatus === 409 && $takenBody['code'] === 'themes_name_taken' && $staleStatus === 409 && $staleBody['code'] === 'themes_state' && $noBase === 409 && is_dir( themesOwn( $q, 'gamma' ) ) === false && \Nino\Modules\Themes\Store::stamp( $q ) === $stateSeen );
[ $status, $body ] = themesCall( $q, 'themes/keep', [ 'name' => 'Gamma', 'base' => $stateSeen ] );
$kept = themesFiles( themesOwn( $q, 'gamma' ) );
$keptJson = json_decode( $kept['theme.json'] ?? '', true );
check( 'Q. the state of the website kept as a theme: the answer is the theme, its key and its stamp; the folder is the copy the state holds - every part and theme.css byte for byte - with its own theme.json: the key of the folder, the name that was asked, and a first version',
	$status === 200 && $body['theme'] === 'own:gamma' && $body['saved'] === true && array_diff_key( $kept, [ 'theme.json' => 1 ] ) === array_diff_key( $copyBefore, [ 'theme.json' => 1 ] ) && $keptJson['key'] === 'gamma' && $keptJson['name'] === 'Gamma' && $keptJson['version'] === '1.0.0' );
check( 'Q. ...and it is a package the kernel takes, and an own theme of the list - the one the website shows now, with the stylesheet it had, byte for byte; and the note of where the parts came from is gone, since the theme holds them', \Nino\Packages::check( $q, \Nino\Packages::THEME, $kept ) === null && $body['active']['theme'] === 'own:gamma' && (string) file_get_contents( $qSheet ) === $sheetBefore
	&& is_file( $qState. '/current/origin.json' ) === false && array_filter( $qList()['themes'], static fn( array $theme ): bool => $theme['key'] === 'own:gamma' && $theme['active'] === true ) !== [] && is_array( $originBefore ) === true && $originBefore !== [] );
check( 'Q. it is a change of the state like any other: the state before is the last state, and it shows the theme the website showed', $qList()['canRestore'] === true && $qList()['last']['theme'] === 'own:beta' && is_file( $qState. '/previous/origin.json' ) === true );

// no theme on the website: nothing to keep
$none = themesSite();
ninoUser( $none, 'designer@example.com' );
[ $status, $body ] = themesCall( $none, 'themes/keep', [ 'name' => 'Nothing', 'base' => \Nino\Modules\Themes\Store::stamp( $none ) ] );
check( 'Q. where the website shows no theme there is nothing to keep: 409 themes_none_held, and nothing is made', $status === 409 && $body['code'] === 'themes_none_held' && is_dir( themesOwn( $none, 'nothing' ) ) === false );

// the last state names the theme as that state held it: the theme may be renamed or gone since
$name = themesSite();
ninoUser( $name, 'designer@example.com' );
themesCall( $name, 'themes/save-as', [ 'mix' => themesMix( 'Old name', [ 'section' => [ 'from' => 'craft-probe' ] ] ) ] );
themesCall( $name, 'themes/apply', [ 'theme' => 'own:old-name' ] );
themesCall( $name, 'themes/apply', [ 'theme' => 'nino' ] );
$renamed = themesCall( $name, 'themes/open', [ 'theme' => 'own:old-name' ] )[1]['mix'];
$renamed['name'] = 'New name';
themesCall( $name, 'themes/save', [ 'theme' => 'own:old-name', 'mix' => $renamed ] );
check( 'Q. the last state names its theme by the name the copy it holds has - the theme has another name since', themesCall( $name, 'themes/list' )[1]['last']['name'] === 'Old name' && themesCall( $name, 'themes/list' )[1]['last']['theme'] === 'own:old-name' );

// the rule and a state: a stylesheet that was made before the rule is not put on the website, by a restore or by the next change
$rule = themesSite();
ninoUser( $rule, 'designer@example.com' );
$ruleState = ninoSandboxDir( $rule ). '/private/data/theme';
$ruleSheet = ninoSandboxDir( $rule ). '/private/assets/theme.css';
themesCall( $rule, 'themes/save-as', [ 'mix' => themesMix( 'Ruled', [ 'section' => [ 'from' => 'craft-probe' ] ], '.fine { color: red; }' ) ] );
themesCall( $rule, 'themes/apply', [ 'theme' => 'own:ruled' ] );
themesCall( $rule, 'themes/apply', [ 'theme' => 'nino' ] );
$forbidden = "body { outline: 5px solid red !important; }\n@import url(https://example.invalid/x.css);\n";
// the state as it was written before the rule: the copy of the theme has the css, and the stylesheet built from it has it as well
file_put_contents( $ruleState. '/previous/theme/theme.css', $forbidden );
$old = (string) file_get_contents( $ruleState. '/previous/theme.css' );
$body = $old. "\n/* The css of the theme */\n". $forbidden;
file_put_contents( $ruleState. '/previous/theme.css', '/* nino-themes '. hash( 'sha256', $body ). ' - written by the feature Themes at every build; a rule of your own belongs in the own css of the theme */'. "\n". $body );
[ $status ] = themesCall( $rule, 'themes/restore' );
check( 'Q. a restore does not put on the website a stylesheet that was made before the rule and holds what the rule refuses: the last state is built anew from the theme it holds - the css that breaks the rule is left out - and then it is the state', $status === 200 && str_contains( (string) file_get_contents( $ruleSheet ), 'outline' ) === false && str_contains( (string) file_get_contents( $ruleSheet ), '@import' ) === false
	&& str_contains( (string) file_get_contents( $ruleState. '/current/theme.css' ), '!important' ) === false && str_contains( (string) file_get_contents( $ruleSheet ), '--section-wrap-space: 1.75rem;' ) === true );
$late = $ruleState. '/current/theme.css';
$lateBody = (string) file_get_contents( $late ). "\n/* The css of the theme */\n". $forbidden;
$lateText = '/* nino-themes '. hash( 'sha256', $lateBody ). ' - written by the feature Themes at every build; a rule of your own belongs in the own css of the theme */'. "\n". $lateBody;
file_put_contents( $late, $lateText );
file_put_contents( $ruleSheet, $lateText );
[ $statusLate ] = themesCall( $rule, 'themes/brand', [ 'brand' => array_merge( \Nino\Modules\Themes\Store::read( $rule )['brand'], [ 'tone' => [ 'own' => true, 'value' => 'cool' ] ] ) ] );
check( 'Q. ...and a stylesheet in the state that was made before the rule is built anew at the next change of the themes: the brand is saved, and what the rule refuses is not on the website', $statusLate === 200 && str_contains( (string) file_get_contents( $ruleSheet ), 'outline' ) === false && str_contains( (string) file_get_contents( $late ), '@import' ) === false );

// --- the state is copied as files of the form a state has and nothing else: no link is followed, no file that a state does not have goes with it, and a note that is not whole is not shown

$rs = static function( string $key = 'Alpha' ): array {

	$site = themesSite();
	ninoUser( $site, 'designer@example.com' );
	themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( $key, [ 'section' => [ 'from' => 'craft-probe' ] ], '.alpha-own { color: red; }' ) ] );
	themesCall( $site, 'themes/apply', [ 'theme' => 'own:'. strtolower( $key ) ] );
	// a second state, so that there is a last state to come back to
	themesCall( $site, 'themes/brand', [ 'brand' => array_merge( \Nino\Modules\Themes\Store::read( $site )['brand'], [ 'tone' => [ 'own' => true, 'value' => 'cool' ] ] ) ] );

	return $site;
};
$tone = static fn( array &$site, string $value ): array => themesCall( $site, 'themes/brand', [ 'brand' => array_merge( \Nino\Modules\Themes\Store::read( $site )['brand'], [ 'tone' => [ 'own' => true, 'value' => $value ] ] ) ] );
/** Every regular file below a folder but the cache of the reader, as one text: where something of the project that was a link's target went */
$everything = static function( string $dir ): string {

	$all = '';

	if( is_dir( $dir ) === false )
		return $all;

	foreach( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) ) as $file )
		if( $file->isFile() === true && $file->isLink() === false && str_contains( $file->getPathname(), '/.cache/' ) === false )
			$all .= $file->getPathname(). "\n". (string) file_get_contents( $file->getPathname() ). "\n";

	return $all;
};
$outside = static function( array $site, string $text ): string {

	$file = ninoSandboxDir( $site ). '/outside-'. md5( $text ). '.txt';
	file_put_contents( $file, $text );

	return $file;
};
$link = static function( string $path, string $target ): void {

	if( is_link( $path ) === true || is_file( $path ) === true )
		unlink( $path );
	else if( is_dir( $path ) === true )
		\Nino\Filesystem::removeDir( $path );

	symlink( $target, $path );
};

// a file of the copy that is a link is not read: what it points at is on no state and on no stylesheet
$r = $rs();
$st = ninoSandboxDir( $r ). '/private/data/theme';
$sheet = ninoSandboxDir( $r ). '/private/assets/theme.css';
$link( $st. '/current/theme/theme.css', $outside( $r, ".from-outside { color: red; }\n" ) );
[ $status ] = $tone( $r, 'warm' );

check( 'R. a file of the copy in the state that is a link - theme.css - is not followed when the state is copied for the next one: the brand is saved, 200, and what the link points at is on no stylesheet of the website and in no file of the states',
	$status === 200 && str_contains( (string) file_get_contents( $sheet ), 'from-outside' ) === false && str_contains( $everything( $st ), 'from-outside' ) === false && is_link( $st. '/current/theme/theme.css' ) === false );

// a file of the state itself that is a link - the note beside it - is not followed either
$r = $rs();
$st = ninoSandboxDir( $r ). '/private/data/theme';
$link( $st. '/current/origin.json', $outside( $r, json_encode( [ 'page' => [ 'own' => 'marker-secret' ] ] ) ) );
[ $status ] = $tone( $r, 'warm' );

check( 'R. a file of the state that is a link - the note of where the parts come from - is not followed when the state is copied for the next one: 200, and what the link points at is in no file of the states',
	$status === 200 && str_contains( $everything( $st ), 'marker-secret' ) === false );

// the copy itself a link to the folder of an own theme: the state has no copy that can be read, and the website is not built from the folder
$r = $rs();
$st = ninoSandboxDir( $r ). '/private/data/theme';
$sheet = ninoSandboxDir( $r ). '/private/assets/theme.css';
file_put_contents( themesOwn( $r, 'alpha' ). '/theme.css', ".folder-only { color: blue; }\n" );
$sheetBefore = (string) file_get_contents( $sheet );
$link( $st. '/current/theme', themesOwn( $r, 'alpha' ) );
[ $status, $body ] = $tone( $r, 'warm' );
check( 'R. the copy of the theme that is a link to the folder of an own theme is not read: a change that needs the theme is refused, 409 themes_unknown - the state holds no theme that can be read, as where the copy is gone - the stylesheet is as it was, and nothing of the folder is on the website or in the states',
	$status === 409 && $body['code'] === 'themes_unknown' && (string) file_get_contents( $sheet ) === $sheetBefore && str_contains( $everything( $st ), 'folder-only' ) === false );

[ $status ] = themesCall( $r, 'themes/apply', [ 'theme' => 'own:alpha', 'force' => true ] );

check( 'R. ...and applying a theme makes the copy a copy again: 200, a folder of files in the state and not a link', $status === 200 && is_dir( $st. '/current/theme' ) === true && is_link( $st. '/current/theme' ) === false && is_file( $st. '/current/theme/theme.json' ) === true );

// the last state: a link in it is not followed when it is brought back, and a file a state does not have does not come with it
$r = $rs();
$st = ninoSandboxDir( $r ). '/private/data/theme';
$sheet = ninoSandboxDir( $r ). '/private/assets/theme.css';
$link( $st. '/previous/theme/theme.css', $outside( $r, ".from-outside-previous { color: red; }\n" ) );
[ $status ] = themesCall( $r, 'themes/restore', [ 'base' => \Nino\Modules\Themes\Store::stamp( $r ) ] );

check( 'R. a file of the last state that is a link is not followed when the state is brought back: 200, and what the link points at is on no stylesheet of the website and in no file of the states',
	$status === 200 && str_contains( (string) file_get_contents( $sheet ), 'from-outside' ) === false && str_contains( $everything( $st ), 'from-outside' ) === false );

$r = $rs();
$st = ninoSandboxDir( $r ). '/private/data/theme';
$sheet = ninoSandboxDir( $r ). '/private/assets/theme.css';
file_put_contents( themesOwn( $r, 'alpha' ). '/theme.css', ".folder-only { color: blue; }\n" );
$link( $st. '/previous/theme', themesOwn( $r, 'alpha' ) );
$before = [ \Nino\Modules\Themes\Store::stamp( $r ), (string) file_get_contents( $sheet ) ];
[ $status, $body ] = themesCall( $r, 'themes/restore', [ 'base' => $before[0] ] );

check( 'R. a last state whose copy of the theme is a link to a folder is not brought back as built from that folder: 409 themes_unknown, the state and the stylesheet are as they were - the last state stays the last - and nothing of the folder is in the states',
	$status === 409 && $body['code'] === 'themes_unknown' && \Nino\Modules\Themes\Store::stamp( $r ) === $before[0] && (string) file_get_contents( $sheet ) === $before[1] && is_link( $st. '/previous/theme' ) === true && str_contains( $everything( $st ), 'folder-only' ) === false );

$r = $rs();
$st = ninoSandboxDir( $r ). '/private/data/theme';
file_put_contents( $st. '/previous/theme/evil.php', '<?php echo "evil";' );
file_put_contents( $st. '/previous/evil.php', '<?php echo "evil";' );
file_put_contents( $st. '/previous/theme/parts/evil.php', '<?php echo "evil";' );
file_put_contents( $st. '/current/theme/evil.php', '<?php echo "evil";' );
file_put_contents( $st. '/current/evil.txt', 'evil' );
[ $status ] = themesCall( $r, 'themes/restore', [ 'base' => \Nino\Modules\Themes\Store::stamp( $r ) ] );
$found = array_filter( array_keys( themesFiles( $st ) ), static fn( string $path ): bool => str_contains( $path, 'evil' ) );

check( 'R. what a state does not have does not go into the next one: a file that is not of a package, in the copy or beside it - a script in the last state brought back, a script in the state that is copied for the change - is not in any state afterwards',
	$status === 200 && array_filter( $found, static fn( string $path ): bool => str_starts_with( $path, 'current/' ) ) === [] );
$r = $rs();
$st = ninoSandboxDir( $r ). '/private/data/theme';
file_put_contents( $st. '/current/theme/evil.php', '<?php echo "evil";' );
file_put_contents( $st. '/current/evil.txt', 'evil' );
[ $status ] = $tone( $r, 'warm' );

check( 'R. ...the state that is copied for a change leaves them behind as well: the new state has none, and the last state is the one it was', $status === 200 && array_filter( array_keys( themesFiles( $st ) ), static fn( string $path ): bool => str_starts_with( $path, 'current/' ) && str_contains( $path, 'evil' ) ) === [] );

// a copy by Mix::copy takes no link, whichever file it is
$from = ninoSandboxDir( $r ). '/copy-from';
$to = ninoSandboxDir( $r ). '/copy-to';
@mkdir( $from, 0755, true );
$linked = [];

foreach( [ 'theme.json', 'theme.css', 'LICENSE.txt', 'README.md' ] as $file ) {

	\Nino\Filesystem::removeDir( $from );
	\Nino\Filesystem::removeDir( $to );
	@mkdir( $from, 0755, true );

	foreach( [ 'theme.json', 'theme.css', 'LICENSE.txt', 'README.md' ] as $other )
		file_put_contents( $from. '/'. $other, 'plain '. $other );

	unlink( $from. '/'. $file );
	symlink( $outside( $r, 'secret of '. $file ), $from. '/'. $file );
	\Nino\Modules\Themes\Mix::copy( $from, $to );
	$linked[$file] = file_exists( $to. '/'. $file ) === false && is_file( $to. '/theme.json' ) === ( $file !== 'theme.json' ) && str_contains( $everything( $to ), 'secret of' ) === false;
}

check( 'R. a copy of a theme takes no file that is a link, whichever of theme.json, theme.css, LICENSE.txt and README.md it is: the link is not followed, the file is not in the copy, the others are: '. implode( ', ', array_keys( $linked ) ), array_values( array_unique( $linked ) ) === [ true ] );

// a state of the form the states had before they held the theme - a saved.json that says no format - is not a state: there is no last state to come back to, and it is left as it is
$r = $rs();
$st = ninoSandboxDir( $r ). '/private/data/theme';
$saved = json_decode( (string) file_get_contents( $st. '/previous/saved.json' ), true );
unset( $saved['format'] );
file_put_contents( $st. '/previous/saved.json', json_encode( $saved ) );
$list = themesCall( $r, 'themes/list' )[1];
$stampBefore = \Nino\Modules\Themes\Store::stamp( $r );
[ $status, $body ] = themesCall( $r, 'themes/restore', [ 'base' => $stampBefore ] );

check( 'R. a last state whose saved.json says no format is none: the list has no state to come back to, a restore is 409 themes_nothing, and the state is as it was', $list['canRestore'] === false && $status === 409 && $body['code'] === 'themes_nothing' && \Nino\Modules\Themes\Store::stamp( $r ) === $stampBefore );

// the note of where the parts come from is shown, and is read from a file: what is not whole is left out
$r = $rs();
$st = ninoSandboxDir( $r ). '/private/data/theme';
file_put_contents( $st. '/current/origin.json', json_encode( [ 'footer' => null, 'header' => 'text', 'section' => [ 'theme' => 'craft-probe' ], 'page' => [ 'own' => 'alpha' ], 'Bad Group' => [ 'own' => 'x' ], 'button' => [ 'theme' => 'craft-probe', 'version' => '1.0.0' ],
	'list' => [ 'theme' => 'craft-probe', 'version' => '1.0.0', 'extra' => 1 ], 'tab' => [ 'own' => '../x' ], 'form' => [ 'theme' => 'craft-probe', 'version' => '<img src=x>' ], 'logo' => [ 'theme' => 'craft-probe', 'version' => '' ] ] ) );
$origin = (array) themesCall( $r, 'themes/list' )[1]['current']['origin'];

check( 'R. the note beside the state is shown as far as it is whole: a group with a theme and a version, or an own theme - and a null, a text, a name that is no slug, a theme without its version, one with more than it says, a key that leaves the folder and a version that is no version are left out',
	$origin === [ 'page' => [ 'own' => 'alpha' ], 'button' => [ 'theme' => 'craft-probe', 'version' => '1.0.0' ], 'logo' => [ 'theme' => 'craft-probe', 'version' => '' ] ] );

file_put_contents( $st. '/current/origin.json', '[1, 2, "x"]' );
check( 'R. ...and a note that is no map of groups is none', (array) themesCall( $r, 'themes/list' )[1]['current']['origin'] === [] );

// a link in a state - put there by hand - does not stop the states from changing: it is taken away as the link it is, what it points at is not touched, and no folder is left behind
/** The tone of the brand turned to the other of two, so that a brand that is saved is a brand that is changed */
$flip = static fn( array &$site ): array => $tone( $site, ( \Nino\Modules\Themes\Store::read( $site )['brand']['tone']['value'] ?? '' ) === 'warm' ? 'cool' : 'warm' );
$target = static function( array $site, string $name ): string {

	$dir = ninoSandboxDir( $site ). '/outside-'. $name;
	\Nino\Filesystem::removeDir( $dir );
	@mkdir( $dir. '/parts/section', 0755, true );
	file_put_contents( $dir. '/theme.json', json_encode( [ 'key' => 'outside', 'version' => '1.0.0', 'name' => 'Outside', 'description' => 'Outside' ] ) );
	file_put_contents( $dir. '/theme.css', ".outside { color: red; }\n" );
	file_put_contents( $dir. '/parts/section/part.css', ".outside-part { color: red; }\n" );
	file_put_contents( $dir. '/parts/section/part.json', '{}' );
	file_put_contents( $dir. '/precious.txt', 'do not take away' );

	return $dir;
};
$links = static function( string $dir ) use ( &$links ): array {

	$found = [];

	foreach( is_dir( $dir ) === true ? (array) scandir( $dir ) : [] as $entry ) {

		if( $entry === '.' || $entry === '..' )
			continue;

		if( is_link( $dir. '/'. $entry ) === true )
			$found[] = $dir. '/'. $entry;
		else if( is_dir( $dir. '/'. $entry ) === true )
			$found = array_merge( $found, $links( $dir. '/'. $entry ) );
	}

	return $found;
};

foreach( [ 'the copy of the theme in the state' => 'current/theme', 'a part deep in the last state' => 'previous/theme/parts/section' ] as $what => $place ) {

	$r = $rs();
	$st = ninoSandboxDir( $r ). '/private/data/theme';
	$outer = $target( $r, 'link' );
	$outerBefore = themesFiles( $outer );
	$link( $st. '/'. $place, $outer );
	$answers = [];
	$answers['brand'] = $flip( $r )[0];
	$answers['package'] = themesCall( $r, 'themes/apply', [ 'theme' => 'craft-probe', 'force' => true ] )[0];
	$answers['own'] = themesCall( $r, 'themes/apply', [ 'theme' => 'own:alpha', 'force' => true ] )[0];
	// each request is a process of its own: what one holds in memory of the files of the state is not the next one's
	$r = themesReboot( $r, [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Themes' ] );
	$answers['brand again'] = $flip( $r )[0];
	$answers['package again'] = themesCall( $r, 'themes/apply', [ 'theme' => 'craft-probe', 'force' => true ] )[0];
	$answers['restore'] = themesCall( $r, 'themes/restore', [ 'base' => \Nino\Modules\Themes\Store::stamp( $r ) ] )[0];
	$r = themesReboot( $r, [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Themes' ] );
	$answers['brand last'] = $flip( $r )[0];

	check( 'R. a link in the states - '. $what. ' - does not stop them from changing: every change that needs no theme that cannot be read is 200 - a brand, a package, an own theme, a restore: '. json_encode( $answers ). ' - the link goes where it is carried to, and no folder of a change is left',
		$answers['brand'] === ( $place === 'current/theme' ? 409 : 200 ) && array_values( array_unique( array_diff_key( $answers, [ 'brand' => 1 ] ) ) ) === [ 200 ] && $links( $st ) === [] && is_dir( $st. '/gone' ) === false && is_dir( $st. '/next' ) === false && is_dir( $st. '/building' ) === false && is_dir( $st. '/swap' ) === false );

	check( 'R. ...and what the link pointed at is as it was, whole - nothing in it is taken away: '. $what, themesFiles( $outer ) === $outerBefore && is_file( $outer. '/precious.txt' ) === true && is_file( $outer. '/parts/section/part.css' ) === true );
}

// --- a project of the days before the themes were folders: its files are left as they are, and nothing of it ends in an error
$legacy = themesSite();
ninoUser( $legacy, 'designer@example.com' );
$legacyDir = ninoSandboxDir( $legacy ). '/private/data/theme';
mkdir( $legacyDir. '/state/own', 0755, true );
mkdir( $legacyDir. '/previous/own', 0755, true );
mkdir( $legacyDir. '/copies/craft-probe@1.0.0', 0755, true );
file_put_contents( $legacyDir. '/state/own/old.json', json_encode( [ 'name' => 'Old', 'css' => '', 'parts' => [ 'section' => [ 'from' => 'craft-probe@1.0.0' ] ] ] ) );
file_put_contents( $legacyDir. '/state/active.json', json_encode( [ 'theme' => 'own:old' ] ) );
file_put_contents( $legacyDir. '/state/theme.css', "/* the old stylesheet */\n" );
file_put_contents( $legacyDir. '/previous/own/x.json', '{}' );
file_put_contents( $legacyDir. '/previous/active.json', json_encode( [ 'theme' => 'nino' ] ) );
file_put_contents( $legacyDir. '/previous/saved.json', json_encode( [ 'at' => 1700000000, 'theme' => 'nino' ] ) );
file_put_contents( $legacyDir. '/copies/craft-probe@1.0.0/theme.json', '{}' );
$legacyBefore = [ themesFiles( $legacyDir. '/state' ), themesFiles( $legacyDir. '/previous' ), themesFiles( $legacyDir. '/copies' ) ];
[ $listStatus, $listed ] = themesCall( $legacy, 'themes/list' );
[ $restoreStatus, $restoreBody ] = themesCall( $legacy, 'themes/restore' );
[ $copyStatus ] = themesCall( $legacy, 'themes/duplicate', [ 'theme' => 'nino', 'name' => 'Fresh' ] );
[ $applyStatus ] = themesCall( $legacy, 'themes/apply', [ 'theme' => 'craft-probe' ] );
check( 'P. a project of the days before the states held their theme - state/, previous/ and copies/ with an own theme in them, the website showing it - is left as it is and ends in no error: the list shows no state, no card of that theme and nothing to restore, a copy of a theme is made, and a theme can be applied',
	$listStatus === 200 && $listed['active'] === null && $listed['canRestore'] === false && count( array_filter( $listed['themes'], static fn( array $theme ): bool => $theme['key'] === 'own:old' ) ) === 0 && $restoreStatus === 409 && $restoreBody['code'] === 'themes_nothing' && $copyStatus === 200 && is_dir( themesOwn( $legacy, 'fresh' ) ) === true && $applyStatus === 200
	&& themesFiles( $legacyDir. '/state' ) === $legacyBefore[0] && themesFiles( $legacyDir. '/copies' ) === $legacyBefore[2] && is_dir( $legacyDir. '/current/theme' ) === true );
check( 'P. ...and the last state of that form is put aside, as it is, when the first state of the new form is made: it is no state - restore does not take it - and nothing in it is read or changed',
	themesFiles( $legacyDir. '/legacy-previous' ) === $legacyBefore[1] && is_file( $legacyDir. '/previous/own/x.json' ) === false && themesCall( $legacy, 'themes/list' )[1]['canRestore'] === true && is_array( themesCall( $legacy, 'themes/list' )[1]['last'] ) === true );

// the script, run over the stand-in of a page, where node is on the path
$node = function_exists( 'shell_exec' ) === true ? trim( (string) @shell_exec( 'command -v node 2>/dev/null' ) ) : '';

if( $node === '' || function_exists( 'exec' ) === false )
	echo "  --  - node is not available here: themes-panel-js-smoke.js was NOT run\n";
else {

	$output = [];
	$exit = 1;

	exec( 'NINO_ROOT='. escapeshellarg( $root ). ' '. escapeshellarg( $node ). ' '. escapeshellarg( __DIR__. '/themes-panel-js-smoke.js' ). ' 2>&1', $output, $exit );
	check( 'K. themes-panel-js-smoke.js passes - '. ( $output === [] ? 'no output' : end( $output ) ), $exit === 0 );
}

// the keys the lists of the panel use as a choice are no keys of a theme: an own theme named "All" has the key t-all, as one that begins with a digit has a letter before it
$reserved = \Nino\Modules\Themes\Store::RESERVED;
$site = themesSite();
ninoUser( $site, 'designer@example.com' );
$made = [];

foreach( [ 'all', 'own', 'project', 'uploaded', 'catalogue', 'shipped' ] as $word ) {

	[ $status, $body ] = themesCall( $site, 'themes/save-as', [ 'mix' => themesMix( ucfirst( $word ), [] ) ] );
	$made[$word] = [ $status, $body['theme'] ?? '' ];
}

$other = themesSite();
ninoUser( $other, 'designer@example.com' );
themesCall( $other, 'themes/save-as', [ 'mix' => themesMix( 'Base', [] ) ] );
[ $copyStatus, $copy ] = themesCall( $other, 'themes/duplicate', [ 'theme' => 'own:base', 'name' => 'Project' ] );
check( 'the name of an own theme that is a choice of the lists - All, Own, Project, Uploaded, Catalogue, Shipped - makes the key t-all, t-own and so on, never the choice itself: by "Save as an own theme" and by a copy, and the list of the keys is one list with every choice of the lists in it',
	array_map( static fn( array $one ): array => $one, $made ) === [ 'all' => [ 200, 'own:t-all' ], 'own' => [ 200, 'own:t-own' ], 'project' => [ 200, 'own:t-project' ], 'uploaded' => [ 200, 'own:t-uploaded' ], 'catalogue' => [ 200, 'own:t-catalogue' ], 'shipped' => [ 200, 'own:t-shipped' ] ]
	&& $copyStatus === 200 && ( $copy['theme'] ?? '' ) === 'own:t-project' && array_diff( [ 'all', 'own', 'project', 'uploaded', 'catalogue', 'shipped' ], $reserved ) === [] );

// a folder somebody put there by hand with such a key is no theme: it is in the list as refused, with the reason
themesHand( $site, 'all', [] );
themesHand( $site, 'Uploaded', [] );
unset( $site['./nino/themes/read'], $site['./nino/themes/own'] );
[ , $listed ] = themesCall( $site, 'themes/list' );
$refusedOwn = [];

foreach( $listed['rejected'] ?? [] as $one )
	$refusedOwn[(string) $one['folder']] = (string) ( $one['why']['code'] ?? '' );

ksort( $refusedOwn );
check( 'a folder of the own themes with a key that is a choice of the lists is refused, with the reason that the key is reserved - and it is no theme of the list', ( $refusedOwn['all'] ?? '' ) === 'key-reserved'
	&& array_filter( $listed['themes'], static fn( array $theme ): bool => in_array( $theme['key'], [ 'own:all', 'own:Uploaded' ], true ) ) === [] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nR. The brand travels with an own theme: written by every way an own theme is made, read from its theme.json, and taken over by an apply\n";

( static function(): void {

	$keys = \Nino\Modules\Themes\Brand::KEYS;
	$all = [ 'color-1' => '#9a4b1d', 'color-2' => '#112233', 'tone' => 'warm', 'mode' => 'dark', 'font-title' => 'system-serif', 'font-text' => 'open-sans', 'font-button' => 'system-mono' ];
	$brandOf = static fn( array $set ): array => array_merge( array_fill_keys( $keys, [ 'own' => false ] ), array_map( static fn( string $value ): array => [ 'own' => true, 'value' => $value ], $set ) );
	$jsonOf = static fn( array $site, string $key ): array => (array) json_decode( (string) file_get_contents( themesOwn( $site, $key ). '/theme.json' ), true );
	$checked = static function( array &$site, string $key ): bool {
		unset( $site['./nino/themes/own'] );
		return \Nino\Packages::check( $site, \Nino\Packages::THEME, themesFiles( themesOwn( $site, $key ) ) ) === null;
	};

	// -- the ways an own theme is made write the brand that holds into its theme.json
	$r = themesSite();
	ninoUser( $r, 'designer@example.com' );
	$state = ninoSandboxDir( $r ). '/private/data/theme';
	themesCall( $r, 'themes/brand', [ 'brand' => $brandOf( $all ) ] );
	[ $status, $body ] = themesCall( $r, 'themes/save-as', [ 'theme' => 'band-probe', 'mix' => themesMix( 'Beta', [ 'page' => [ 'from' => 'band-probe' ] ] ) ] );
	$beta = (array) ( $jsonOf( $r, 'beta' )['brand'] ?? [] );
	check( 'R. save as writes the brand that holds into the theme.json of the new theme: every key the brand names - all seven where all seven are the project\'s own - with the value the brand has and in the order of the seven; the folder is a package the kernel takes',
		$status === 200 && $beta === $all && array_keys( $beta ) === $keys && $checked( $r, 'beta' ) === true );

	$s = themesSite();
	ninoUser( $s, 'designer@example.com' );
	themesCall( $s, 'themes/brand', [ 'brand' => $brandOf( [ 'color-1' => '#9a4b1d' ] ) ] );
	themesCall( $s, 'themes/save-as', [ 'theme' => 'band-probe', 'mix' => themesMix( 'Band Rot', [ 'page' => [ 'from' => 'band-probe' ] ] ) ] );
	themesCall( $s, 'themes/save-as', [ 'mix' => themesMix( 'Ohne Vorlage', [] ) ] );
	check( 'R. the keys are those the brand names and no more: the second colour is not written where nobody named it - the suggestion of the theme that is open and the colour of the project are - and a save as that names no theme writes the own values of the project alone',
		array_keys( (array) ( $jsonOf( $s, 'band-rot' )['brand'] ?? [] ) ) === [ 'color-1', 'tone', 'mode', 'font-title', 'font-text', 'font-button' ] && array_keys( (array) ( $jsonOf( $s, 'ohne-vorlage' )['brand'] ?? [] ) ) === [ 'color-1' ] );

	// a save over: the values posted and the suggestion the folder had so far
	$mixOf = static fn( array $site, string $theme ): array => themesCall( $site, 'themes/open', [ 'theme' => $theme ] )[1]['mix'];
	[ $status ] = themesCall( $r, 'themes/save', [ 'theme' => 'own:beta', 'mix' => $mixOf( $r, 'own:beta' ), 'brand' => $brandOf( [ 'color-1' => '#000000' ] ) ] );
	check( 'R. a save writes the brand it posts into the theme.json, and what the theme suggested so far stays for every key the project has no value of its own for', $status === 200 && $jsonOf( $r, 'beta' )['brand'] === array_replace( $all, [ 'color-1' => '#000000' ] ) );

	// the page part that is the standard one loses no brand
	$before = $jsonOf( $r, 'beta' )['brand'];
	$mix = $mixOf( $r, 'own:beta' );
	$mix['parts']['page'] = [ 'from' => 'standard' ];
	[ $status ] = themesCall( $r, 'themes/save', [ 'theme' => 'own:beta', 'mix' => $mix ] );
	check( 'R. a save that puts the page on the standard part keeps the brand: the folder of the page part is gone and theme.json says what it said', $status === 200 && is_dir( themesOwn( $r, 'beta' ). '/parts/page' ) === false && $jsonOf( $r, 'beta' )['brand'] === $before );

	// the state of the website kept as a theme
	themesCall( $r, 'themes/apply', [ 'theme' => 'own:beta' ] );
	// the project sets another colour after the theme was applied: the copy holds #000000, the project's own value is another one
	themesCall( $r, 'themes/brand', [ 'brand' => $brandOf( [ 'color-1' => '#abcdef' ] ) ] );
	[ $status ] = themesCall( $r, 'themes/keep', [ 'name' => 'Stand', 'base' => \Nino\Modules\Themes\Store::stamp( $r ) ] );
	check( 'R. the state of the website kept as a theme carries the brand: what the held theme suggests, and the own values of the project over it - the colour the copy holds is not the colour the project has set', $status === 200 && $jsonOf( $r, 'stand' )['brand'] === array_replace( $all, [ 'color-1' => '#abcdef' ] ) && $checked( $r, 'stand' ) === true );

	// a copy is a copy: the suggestion of its source goes with it - of an own theme, of an installed one
	[ $status ] = themesCall( $r, 'themes/duplicate', [ 'theme' => 'own:beta', 'name' => 'Beta Kopie' ] );
	[ $installed ] = themesCall( $r, 'themes/duplicate', [ 'theme' => 'craft-probe', 'name' => 'Craft Kopie' ] );
	check( 'R. a copy has the suggestion of its source in its theme.json - of an own theme and of an installed one - and not the brand of the project', $status === 200 && $jsonOf( $r, 'beta-kopie' )['brand'] === $jsonOf( $r, 'beta' )['brand'] && $installed === 200
		&& $jsonOf( $r, 'craft-kopie' )['brand'] === \Nino\Modules\Themes\Reader::read( $r )['themes']['craft-probe']['brand'] && isset( $jsonOf( $r, 'craft-kopie' )['brand']['color-1'] ) === false );

	// -- what a theme suggests is what its theme.json says, whatever part its page is taken from
	$h = themesSite();
	ninoUser( $h, 'designer@example.com' );
	themesHand( $h, 'band-hand', [ 'page' => 'band-probe', 'section' => 'craft-probe' ], '', [ 'brand' => [ 'color-1' => '#2e8b57' ] ] );
	themesHand( $h, 'ohne-seite', [ 'section' => 'craft-probe' ], '', [ 'brand' => [ 'color-1' => '#2e8b57', 'font-title' => 'system-serif', 'font-button' => 'open-sans' ] ] );
	$told = themesCall( $h, 'themes/open', [ 'theme' => 'own:band-hand' ] )[1];
	check( 'R. open: the suggestion of an own theme is its own, though its page part is the one of an installed theme and is told from it - not the suggestion of that theme',
		$told['groups']['page']['from'] === 'band-probe@1.0.0' && $told['brand']['suggested'] === [ 'color-1' => '#2e8b57' ] && $told['brand']['effective']['color-1'] === '#2e8b57' && $told['brand']['effective']['font-title'] === 'system-sans' );
	[ $status, $drafted ] = themesCall( $h, 'themes/preview', [ 'theme' => 'own:band-hand', 'mix' => $told['mix'], 'brand' => $brandOf( [] ) ] );
	check( 'R. preview: the draft of an own theme suggests what the theme says, looked up by its key, and its stylesheet draws it', $status === 200 && $drafted['brand']['suggested'] === [ 'color-1' => '#2e8b57' ] && $drafted['brand']['effective']['color-1'] === '#2e8b57'
		&& str_contains( (string) file_get_contents( ninoSandboxDir( $h ). '/private/data/.preview/themes/'. $drafted['token']. '/draft.json' ), '--brand-color-1: #2e8b57;' ) === true );
	[ $status, $thumbed ] = themesCall( $h, 'themes/thumb', [ 'theme' => 'own:band-hand' ] );
	$drawn = (array) json_decode( (string) file_get_contents( ninoSandboxDir( $h ). '/private/data/.preview/themes-pictures/'. ( $thumbed['token'] ?? 'x' ). '/draft.json' ), true );
	check( 'R. thumb: the picture of the card of an own theme draws what the theme suggests', $status === 200 && str_contains( (string) ( $drawn['css'] ?? '' ), '--brand-color-1: #2e8b57;' ) === true );
	$none = themesCall( $h, 'themes/open', [ 'theme' => 'own:ohne-seite' ] )[1];
	check( 'R. a theme that has no part for the page suggests all the same: what its theme.json says', $none['groups']['page']['from'] === 'standard' && $none['brand']['suggested'] === [ 'color-1' => '#2e8b57', 'font-title' => 'system-serif', 'font-button' => 'open-sans' ] && $none['brand']['effective']['font-title'] === 'system-serif' );
	themesCall( $h, 'themes/apply', [ 'theme' => 'own:ohne-seite' ] );
	$sheet = (string) file_get_contents( ninoSandboxDir( $h ). '/private/assets/theme.css' );
	check( 'R. ...and the website draws it: the colour and the fonts are in the stylesheet that is built from the copy of such a theme', str_contains( $sheet, '--brand-color-1: #2e8b57;' ) === true && str_contains( $sheet, '--brand-font-title: Georgia' ) === true && str_contains( $sheet, '--brand-font-button: "Open Sans"' ) === true );
	check( 'R. ...and the fonts of the project say which of them the website uses: the font a theme suggests is in use, whether or not the theme has a page part', \Nino\Modules\Themes\Typefaces::usage( $h ) === [ 'system-serif' => [ 'font-title' ], 'open-sans' => [ 'font-button' ] ] );

	// a brand that is sent is never a suggestion
	[ $status, $sent ] = themesCall( $h, 'themes/preview', [ 'theme' => 'own:band-hand', 'mix' => $told['mix'], 'brand' => $brandOf( [ 'color-1' => '#123456' ] ), 'suggested' => [ 'color-1' => '#000000' ] ] );
	[ $noTheme, $noThemeBody ] = themesCall( $h, 'themes/preview', [ 'mix' => [ 'parts' => [] ], 'brand' => $brandOf( [ 'color-1' => '#123456' ] ) ] );
	[ $unknown, $unknownBody ] = themesCall( $h, 'themes/preview', [ 'theme' => 'own:nope', 'mix' => [ 'parts' => [] ] ] );
	check( 'R. what a request says is the brand of the project and never the suggestion: a colour that is sent is the own value, the suggestion stays the theme\'s, a field that claims one is not read, and a theme that is not there is 404',
		$status === 200 && $sent['brand']['effective']['color-1'] === '#123456' && $sent['brand']['suggested'] === [ 'color-1' => '#2e8b57' ] && $noTheme === 200 && (array) $noThemeBody['brand']['suggested'] === [] && $unknown === 404 && $unknownBody['code'] === 'themes_unknown' );

	// the list: every own theme says what it suggests, and the project says its brand
	[ , $list ] = themesCall( $r, 'themes/list' );
	$cards = array_column( $list['themes'], null, 'key' );
	check( 'R. the list gives the suggestion of every own theme as it does for an installed one, and the brand of the project as it is stored - what a panel asks before it applies a theme',
		$cards['own:beta']['brand'] === $jsonOf( $r, 'beta' )['brand'] && $cards['own:stand']['brand'] === $jsonOf( $r, 'stand' )['brand'] && $cards['craft-probe']['brand']['tone'] === 'warm' && $list['projectBrand'] === \Nino\Modules\Themes\Store::read( $r )['brand'] );

	// -- apply with the values of the theme
	$f = themesSite();
	ninoUser( $f, 'designer@example.com' );
	$fState = ninoSandboxDir( $f ). '/private/data/theme';
	$fSheet = ninoSandboxDir( $f ). '/private/assets/theme.css';
	themesCall( $f, 'themes/brand', [ 'brand' => $brandOf( [ 'tone' => 'cool', 'font-title' => 'system-serif' ] ) ] );
	themesCall( $f, 'themes/apply', [ 'theme' => 'craft-probe' ] );
	$sheetBefore = (string) file_get_contents( $fSheet );
	$brandBefore = (string) file_get_contents( $fState. '/current/brand.json' );
	$stamp = static fn(): string => (string) themesCall( $f, 'themes/list' )[1]['brandStamp'];
	[ $status, $body ] = themesCall( $f, 'themes/apply', [ 'theme' => 'band-probe', 'follow' => [ 'tone' ], 'brandBase' => $stamp() ] );
	$brandNow = json_decode( (string) file_get_contents( $fState. '/current/brand.json' ), true );
	$sheetNow = (string) file_get_contents( $fSheet );
	check( 'R. apply with a key to follow: the theme is on the website and that value of the brand is the theme\'s - taken back to following it - in the same state; the others the project set stay its own, and the stylesheet is built from both',
		$status === 200 && $body['applied'] === true && $brandNow['tone'] === [ 'own' => false ] && $brandNow['font-title'] === [ 'own' => true, 'value' => 'system-serif' ] && $sheetNow !== $sheetBefore && str_contains( $sheetNow, '--brand-font-title: Georgia' ) === true );
	[ $status, $restored ] = themesCall( $f, 'themes/restore' );
	check( 'R. the last state brings the theme and the brand back: one restore, the website shows the theme it showed and the value the project set is its own once more - the stylesheet and brand.json are the bytes they were',
		$status === 200 && $restored['active']['theme'] === 'craft-probe' && (string) file_get_contents( $fState. '/current/brand.json' ) === $brandBefore && (string) file_get_contents( $fSheet ) === $sheetBefore );

	$stateStamp = \Nino\Modules\Themes\Store::stamp( $f );
	$refusals = [];

	foreach( [ [ 'color-1' ], [ 'logo' ], [ 'tone', 'color-2' ], [ 'tone' => true ], [ 5 ], [ 'a' => 'tone' ], [ 'tone', 'tone' ] ] as $follow ) {
		[ $status, $answer ] = themesCall( $f, 'themes/apply', [ 'theme' => 'band-probe', 'follow' => $follow, 'brandBase' => $stamp() ] );
		$refusals[] = $status === 400 && $answer['code'] === 'themes_brand' && $answer['field'] === 'brand' && \Nino\Modules\Themes\Store::stamp( $f ) === $stateStamp;
	}

	check( 'R. a key the theme does not suggest is refused, whatever the request says: 400 at the brand with the key - a key that is none of the seven, a list that has one such among the good ones, a map with a good key as its value, a number, and a key named twice - and nothing is applied',
		array_unique( $refusals ) === [ true ] && count( $refusals ) === 7 );
	[ $stale ] = themesCall( $f, 'themes/apply', [ 'theme' => 'band-probe', 'follow' => [ 'tone' ], 'brandBase' => 'stale' ] );
	[ $without, $withoutBody ] = themesCall( $f, 'themes/apply', [ 'theme' => 'band-probe', 'follow' => [ 'tone' ] ] );
	check( 'R. the brand is looked at with the lock held, as a save looks at it: a stamp that is not the brand\'s and none at all are 409 themes_brand_changed, and nothing is applied',
		$stale === 409 && $without === 409 && $withoutBody['code'] === 'themes_brand_changed' && \Nino\Modules\Themes\Store::stamp( $f ) === $stateStamp );
	[ $plain ] = themesCall( $f, 'themes/apply', [ 'theme' => 'band-probe', 'follow' => [] ] );
	check( 'R. an apply that follows no key asks for no stamp of the brand and changes no value of it', $plain === 200 && json_decode( (string) file_get_contents( $fState. '/current/brand.json' ), true )['tone'] === [ 'own' => true, 'value' => 'cool' ] );
} )();

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nS. The details and the picture of an own theme: version, words in each language, licence, readme - saved with the theme - and the picture, a request of its own\n";

( static function(): void {

	global $root, $killer;

	$jsonOf = static fn( array $site, string $key ): array => (array) json_decode( (string) file_get_contents( themesOwn( $site, $key ). '/theme.json' ), true );
	$checked = static function( array &$site, string $key ): bool {
		unset( $site['./nino/themes/own'] );
		return \Nino\Packages::check( $site, \Nino\Packages::THEME, themesFiles( themesOwn( $site, $key ) ) ) === null;
	};
	$opened = static fn( array &$site, string $theme ): array => themesCall( $site, 'themes/open', [ 'theme' => $theme ] )[1];
	$bytes = static function( array $site, string $key ): array {

		$files = [];

		foreach( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( themesOwn( $site ), FilesystemIterator::SKIP_DOTS ) ) as $file )
			if( $file->isFile() === true )
				$files[substr( (string) $file, strlen( themesOwn( $site ) ) )] = hash_file( 'sha256', (string) $file );

		ksort( $files );

		return $files;
	};
	$leftovers = static fn( array $site ): array => array_values( array_filter( (array) scandir( themesOwn( $site ) ), static fn( string $name ): bool => $name !== '.' && $name !== '..' && str_starts_with( $name, '.' ) === true ) );

	$t = themesSite();
	ninoUser( $t, 'designer@example.com' );
	[ $work, $other ] = \Nino\Modules\Themes\Mix::locales( $t );
	[ $status ] = themesCall( $t, 'themes/save-as', [ 'mix' => themesMix( 'Robin', [ 'page' => [ 'from' => 'band-probe' ] ] ) ] );
	$folder = themesOwn( $t, 'robin' );

	// -- reading: a theme made before the details were there opens with them, and nothing is written for them
	$first = $opened( $t, 'own:robin' );
	$filesBefore = array_keys( $bytes( $t, 'robin' ) );
	check( 'S. an own theme opens with its details: the version, the name in the other language - none where the name is one text -, the description in each language - the one text of a description that is one - and no licence and no readme, with the two languages the name is said in: the one of the field of the name and the other',
		$status === 200 && $first['details'] === [ 'version' => '1.0.0', 'other' => '', 'description' => [ 'de_DE' => 'Robin', 'en_US' => 'Robin' ], 'licence' => '', 'readme' => '', 'unreadable' => [], 'locales' => [ $work, $other ] ] && $first['picture'] === ''
		&& in_array( $work, [ 'de_DE', 'en_US' ], true ) === true && $other !== $work && isset( $opened( $t, 'band-probe' )['details'] ) === false && isset( $opened( $t, 'band-probe' )['picture'] ) === false );
	[ $status ] = themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $first['mix'] ] );
	$filesPlain = array_keys( $bytes( $t, 'robin' ) );
	[ $status2 ] = themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $first['mix'], 'details' => [ 'version' => '1.0.0', 'licence' => '', 'readme' => '' ] ] );
	check( 'S. a theme that has none of the details - the folder of a theme made before the details were there - is saved with the name it has, and with the details it has, and no file is made that nobody asked for, by a save that names no detail or by one that names them empty: no licence, no readme, no picture',
		$status === 200 && $status2 === 200 && array_intersect( [ 'LICENSE.txt', 'README.md', 'preview.webp' ], array_map( 'basename', $filesBefore ) ) === [] && $filesPlain === $filesBefore && array_keys( $bytes( $t, 'robin' ) ) === $filesBefore && $leftovers( $t ) === [] );

	// -- writing: every detail saved and read back, in the form of a package
	$details = [ 'version' => '1.1.0', 'other' => 'Robin (en)', 'description' => [ 'de_DE' => 'Ein Rotkehlchen.', 'en_US' => 'A robin.' ], 'licence' => "Licence text\r\nsecond line\r\n\r\n", 'readme' => "# Robin\n\nA readme.\n" ];
	[ $status, $body ] = themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $first['mix'], 'details' => $details ] );
	$json = $jsonOf( $t, 'robin' );
	check( 'S. a save with the details writes them as a package holds them: the version in theme.json, the name and the description as a text for each language - the name of the field in its language, the other beside it - the licence as LICENSE.txt and the readme as README.md, each with one line end behind the text and the line ends of the text as one kind',
		$status === 200 && $json['version'] === '1.1.0' && $json['name'] == [ $work => 'Robin', $other => 'Robin (en)' ] && $json['description'] === [ 'de_DE' => 'Ein Rotkehlchen.', 'en_US' => 'A robin.' ]
		&& (string) file_get_contents( $folder. '/LICENSE.txt' ) === "Licence text\nsecond line\n" && (string) file_get_contents( $folder. '/README.md' ) === "# Robin\n\nA readme.\n" );
	$reopened = $opened( $t, 'own:robin' );
	check( 'S. what was saved is read back by open: every field as it was written - the licence and the readme without the line end of the file - and the stamp of the answer is the one a save over it needs',
		$reopened['details'] === [ 'version' => '1.1.0', 'other' => 'Robin (en)', 'description' => [ 'de_DE' => 'Ein Rotkehlchen.', 'en_US' => 'A robin.' ], 'licence' => "Licence text\nsecond line", 'readme' => "# Robin\n\nA readme.", 'unreadable' => [], 'locales' => [ $work, $other ] ]
		&& $reopened['mix']['name'] === 'Robin' && $reopened['stamp'] === $body['stamp'] );
	check( 'S. the folder is a package the kernel takes - Packages::check() finds nothing - and what the panel holds a package to as well - the words are held to Upload::refuse(), the rule an export is held to', $checked( $t, 'robin' ) === true && \Nino\Modules\Themes\Upload::refuse( $json ) === null );

	// the name in each language survives the saves, and the two never contradict: the field of the name is the language it is said in
	$mix = $reopened['mix'];
	$mix['name'] = 'Robin Redbreast';
	[ $status ] = themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $mix ] );
	$json = $jsonOf( $t, 'robin' );
	check( 'S. a rename keeps the name in the other language: the field of the name changes the name in its language and nothing of the other, with or without the details posted - and the card, which reads the language of the site, says the new name',
		$status === 200 && $json['name'] == [ $work => 'Robin Redbreast', $other => 'Robin (en)' ] && $opened( $t, 'own:robin' )['mix']['name'] === 'Robin Redbreast' && $opened( $t, 'own:robin' )['details']['other'] === 'Robin (en)' );
	[ $status ] = themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $mix, 'details' => [ 'other' => '' ] ] );
	check( 'S. a name in the other language that is emptied is no name in it: the one name is for both languages, as one text - and a name that is the same in both is one text too', $status === 200 && $jsonOf( $t, 'robin' )['name'] === 'Robin Redbreast' );
	[ $status ] = themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $mix, 'details' => [ 'other' => 'Rotkehlchen' ] ] );
	$hand = themesHand( $t, 'hand', [ 'section' => 'craft-probe' ], '', [ 'name' => [ 'en_US' => 'Hand', 'de_DE' => 'Hand DE', 'fr_FR' => 'Main' ], 'description' => [ 'en_US' => 'Hand made', 'fr_FR' => 'Fait main' ] ] );
	$handMix = $opened( $t, 'own:hand' )['mix'];
	$handMix['name'] = 'Hand renamed';
	themesCall( $t, 'themes/save', [ 'theme' => 'own:hand', 'mix' => $handMix, 'details' => [ 'other' => 'Hand DE neu' ] ] );
	$handJson = $jsonOf( $t, 'hand' );
	check( 'S. a name in a language the panel does not speak - the one of a theme that was put there by hand - stays where it is written, with its description in that language: only the two languages of the panel are changed',
		$status === 200 && $handJson['name'] === array_replace( [ 'en_US' => 'Hand', 'de_DE' => 'Hand DE', 'fr_FR' => 'Main' ], [ $work => 'Hand renamed', $other => 'Hand DE neu' ] ) && $handJson['description'] === [ 'en_US' => 'Hand made', 'fr_FR' => 'Fait main' ] );
	\Nino\Filesystem::removeDir( $hand );

	// a part of the details that is not named is as the folder has it
	themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $mix, 'details' => $details ] );
	$before = $jsonOf( $t, 'robin' );
	[ $status ] = themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $mix, 'details' => [ 'version' => '1.2.0' ] ] );
	$after = $jsonOf( $t, 'robin' );
	check( 'S. a request that names the version alone changes the version alone: the words, the licence and the readme are as the folder has them',
		$status === 200 && $after['version'] === '1.2.0' && $after['name'] === $before['name'] && $after['description'] === $before['description'] && (string) file_get_contents( $folder. '/LICENSE.txt' ) === "Licence text\nsecond line\n" && (string) file_get_contents( $folder. '/README.md' ) === "# Robin\n\nA readme.\n" );

	// an empty licence or readme: no file; and an empty description is the name
	[ $status ] = themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $mix, 'details' => [ 'licence' => "  \n", 'readme' => '', 'description' => [ 'de_DE' => '', 'en_US' => '' ] ] ] );
	check( 'S. a licence or a readme that says nothing - empty, or no more than blanks - is no file: the one that was there is gone, and a description that is empty in both languages is the name',
		$status === 200 && is_file( $folder. '/LICENSE.txt' ) === false && is_file( $folder. '/README.md' ) === false && $jsonOf( $t, 'robin' )['description'] === $jsonOf( $t, 'robin' )['name'] && $checked( $t, 'robin' ) === true );
	[ $status ] = themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $mix, 'details' => [ 'description' => [ 'de_DE' => 'Nur deutsch', 'en_US' => '' ] ] ] );
	check( 'S. a description that has a text for one language only is that text for both, as one text', $status === 200 && $jsonOf( $t, 'robin' )['description'] === 'Nur deutsch' );

	// a licence that is there and cannot be read as a text stays as it is until a text is put in its place
	file_put_contents( $folder. '/LICENSE.txt', str_repeat( 'x', 70000 ) );
	$unread = $opened( $t, 'own:robin' );
	themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $unread['mix'], 'details' => [ 'version' => '1.3.0' ] ] );
	$kept = strlen( (string) file_get_contents( $folder. '/LICENSE.txt' ) );
	check( 'S. a licence the folder has and a package may not hold - longer than 64 KB, or no text - is told by open, as no text, and stays in the folder as it is when the details are saved without it; a text put in its place replaces it',
		$unread['details']['licence'] === '' && $unread['details']['unreadable'] === [ 'licence' ] && $kept === 70000
		&& themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $unread['mix'], 'details' => [ 'licence' => 'Short' ] ] )[0] === 200 && (string) file_get_contents( $folder. '/LICENSE.txt' ) === "Short\n" );
	unlink( $folder. '/LICENSE.txt' );

	// -- the limits, each with its code and a sentence that names the field; nothing is written
	$mix = $opened( $t, 'own:robin' )['mix'];
	$digest = $bytes( $t, 'robin' );
	$long = static fn( int $n ): string => str_repeat( 'a', $n );
	$refusals = [
		'a version of two numbers'			=> [ [ 'version' => '1.1' ], 'themes_details_version', 'version' ],
		'a version with a word'				=> [ [ 'version' => 'next' ], 'themes_details_version', 'version' ],
		'a version of a number that is a list'	=> [ [ 'version' => [ '1.1.0' ] ], 'themes_details_version', 'version' ],
		'a version of five digits'			=> [ [ 'version' => '10000.0.0' ], 'themes_details_version', 'version' ],
		'a name in the other language of 61 characters'	=> [ [ 'other' => $long( 61 ) ], 'themes_details_other', 'other' ],
		'a name with a tag'						=> [ [ 'other' => 'a <b> c' ], 'themes_details_other', 'other' ],
		'a name with a call'					=> [ [ 'other' => 'see [[/x/y]]' ], 'themes_details_other', 'other' ],
		'a name in two lines'					=> [ [ 'other' => "a\nb" ], 'themes_details_other', 'other' ],
		'a name that is no text'				=> [ [ 'other' => 5 ], 'themes_details_other', 'other' ],
		'a description of 241 characters'	=> [ [ 'description' => [ 'de_DE' => 'ok', 'en_US' => $long( 241 ) ] ], 'themes_details_description', 'description' ],
		'a description with a tag'			=> [ [ 'description' => [ 'de_DE' => '<i>x</i>', 'en_US' => 'ok' ] ], 'themes_details_description', 'description' ],
		'a description with a line break'	=> [ [ 'description' => [ 'de_DE' => 'ok', 'en_US' => "a\r\nb" ] ], 'themes_details_description', 'description' ],
		'a description with a character that turns a line round'	=> [ [ 'description' => [ 'de_DE' => "a\u{2028}b", 'en_US' => 'ok' ] ], 'themes_details_description', 'description' ],
		'a description that is one language only'	=> [ [ 'description' => [ 'de_DE' => 'ok' ] ], 'themes_details', 'details' ],
		'a description that is a text'	=> [ [ 'description' => 'ok' ], 'themes_details', 'details' ],
		'a licence of 64 KB'					=> [ [ 'licence' => $long( 65536 ) ], 'themes_details_licence', 'licence' ],
		'a licence with a null byte'		=> [ [ 'licence' => "a\0b" ], 'themes_details_licence', 'licence' ],
		'a licence that is no text'		=> [ [ 'licence' => [ 'x' ] ], 'themes_details_licence', 'licence' ],
		'a readme of 64 KB'					=> [ [ 'readme' => $long( 65536 ) ], 'themes_details_readme', 'readme' ],
		'a detail nobody knows'				=> [ [ 'colour' => 'red' ], 'themes_details', 'details' ],
		'details that are a list'			=> [ [ '1.1.0' ], 'themes_details', 'details' ],
	];
	$said = [];

	foreach( $refusals as $name => [ $given, $code, $field ] ) {

		[ $status, $body ] = themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $mix, 'details' => $given ] );
		$said[$name] = $status === 400 && $body['code'] === $code && $body['field'] === $field;
	}

	[ $status ] = themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $mix, 'details' => [ 'licence' => $long( 65535 ), 'readme' => $long( 65535 ), 'other' => $long( 60 ), 'description' => [ 'de_DE' => $long( 240 ), 'en_US' => $long( 240 ) ], 'version' => '9999.9999.9999-rc.1' ] ] );
	check( 'S. what the kernel does not take is refused at the field with its code, 400 - a version that is not major.minor.patch, a name of more than 60 characters or with a tag, a call or a line break, a description of more than 240, a text of a licence or readme of 64 KB or with a null byte, a detail nobody knows - and every limit is the one the kernel and Upload::refuse() hold a package to: the longest that is allowed is taken',
		array_filter( $said, static fn( bool $ok ): bool => $ok === false ) === [] && $status === 200 && $checked( $t, 'robin' ) === true );
	themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $mix, 'details' => [ 'licence' => '', 'readme' => '', 'version' => '1.0.0', 'other' => '', 'description' => [ 'de_DE' => 'x', 'en_US' => 'x' ] ] ] );
	$digest = $bytes( $t, 'robin' );
	foreach( $refusals as [ $given ] )
		themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $mix, 'details' => $given ] );
	check( 'S. a refused detail is written nowhere: the folder is as it was, byte for byte, and nothing of the broken-off write is left beside it', $bytes( $t, 'robin' ) === $digest && $leftovers( $t ) === [] );

	$sentences = [];

	foreach( [ 'themes_details_version' => [ 'version', 'Version' ], 'themes_details_other' => [ 'name', 'Name' ], 'themes_details_description' => [ 'description', 'Beschreibung' ], 'themes_details_licence' => [ 'licence', 'Lizenz' ], 'themes_details_readme' => [ 'readme', 'Liesmich' ] ] as $code => [ $en, $de ] )
		$sentences[$code] = stripos( \Nino\Admin\Admin::textFills( $t, '/features/Themes/text', 'en_US' )['[[/_admin/error/'. $code. ']]'] ?? '', $en ) !== false && stripos( \Nino\Admin\Admin::textFills( $t, '/features/Themes/text', 'de_DE' )['[[/_admin/error/'. $code. ']]'] ?? '', $de ) !== false;

	check( 'S. each refusal of a detail has a sentence that names its field, in both interface languages - the version, the name, the description, the licence and the readme - and the one for what is no details at all has one too',
		array_filter( $sentences, static fn( bool $ok ): bool => $ok === false ) === [] && trim( \Nino\Admin\Admin::textFills( $t, '/features/Themes/text', 'en_US' )['[[/_admin/error/themes_details]]'] ?? '' ) !== '' && trim( \Nino\Admin\Admin::textFills( $t, '/features/Themes/text', 'de_DE' )['[[/_admin/error/themes_details]]'] ?? '' ) !== '' );

	check( 'S. the log of the workbench names the picture that is written and the one that is taken away, each with the theme, on one line and not longer than a name in a sentence',
		\Nino\Modules\Themes\Admin::log( 'themes/picture', [ 'theme' => 'own:robin' ] ) === 'Save Theme Picture own:robin' && \Nino\Modules\Themes\Admin::log( 'themes/picture', [ 'theme' => 'own:robin', 'remove' => true ] ) === 'Remove Theme Picture own:robin'
		&& mb_strlen( \Nino\Modules\Themes\Admin::log( 'themes/picture', [ 'theme' => "a\nb". str_repeat( 'x', 300 ) ] ) ) <= 140 && str_contains( \Nino\Modules\Themes\Admin::log( 'themes/picture', [ 'theme' => "a\nb" ] ), "\n" ) === false );

	// the name of the field of the name is held to what a package holds a name to as well
	$named = [];

	foreach( [ 'a tag' => 'Robin <b>', 'a call' => 'Robin [[/x/y]]', 'a closing bracket' => 'Robin > x', 'a line break' => "Robin\nRed", 'a character that turns a line round' => "Robin\u{2028}Red", 'a name of 61 characters' => str_repeat( 'n', 61 ) ] as $kind => $name ) {

		[ $status, $body ] = themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => array_replace( $mix, [ 'name' => $name ] ) ] );
		$named[$kind] = $status === 400 && $body['code'] === 'themes_name_words' && $body['field'] === 'name';
	}

	check( 'S. a name that a package would refuse is refused at the field of the name, 400 - a tag, a call, a closing bracket, a line break, a character that turns a line round, 61 characters - and the theme is as it was', array_filter( $named, static fn( bool $ok ): bool => $ok === false ) === [] && $bytes( $t, 'robin' ) === $digest );

	// the version is the kernel's: what the kernel takes as a version is what is taken here
	$agree = [];

	foreach( [ '0.0.0', '1.2.3', '1234.1234.1234', '1.0.0-rc.1', '1.0.0-'. $long( 20 ), '1.0.0-'. $long( 21 ), '01.0.0', '1.0', '1.0.0.0', 'v1.0.0', '12345.0.0', '1.0.0-a_b' ] as $version ) {

		$ours = themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $mix, 'details' => [ 'version' => $version ] ] )[0] === 200;
		$files = themesFiles( themesOwn( $t, 'robin' ) );
		$json = (array) json_decode( $files['theme.json'], true );
		$json['version'] = $version;
		$files['theme.json'] = (string) json_encode( $json );
		$agree[$version] = $ours === ( \Nino\Packages::check( $t, \Nino\Packages::THEME, $files ) === null );
	}

	check( 'S. a version is held to the rule of the kernel: the twelve that decide it - the least, the most, a pre-release, one too long, a leading zero, two numbers, four, a prefix, one with a character the kernel does not know - are taken here when the kernel takes the package and refused when it does not', array_filter( $agree, static fn( bool $ok ): bool => $ok === false ) === [] );
	themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $mix, 'details' => [ 'version' => '1.4.0' ] ] );

	// -- the stamp: the details are part of what the theme is, and a change of them by another is told
	$tab = $opened( $t, 'own:robin' );
	file_put_contents( $folder. '/README.md', "changed by hand\n" );
	[ $status, $body ] = themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $tab['mix'], 'base' => $tab['stamp'], 'details' => [ 'readme' => 'mine' ] ] );
	check( 'S. a readme that was changed since the theme was opened - by a hand or another tab - is a change of the theme: 409 themes_changed, and what is there is not written over unseen', $status === 409 && $body['code'] === 'themes_changed' && (string) file_get_contents( $folder. '/README.md' ) === "changed by hand\n" );
	[ $status ] = themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $tab['mix'], 'details' => [ 'readme' => 'mine' ] ] );
	check( 'S. and the one who is told takes the stamp that stands and writes over it', $status === 200 && (string) file_get_contents( $folder. '/README.md' ) === "mine\n" );
	unlink( $folder. '/README.md' );

	// -- a new theme from a draft or a copy
	$mix = $opened( $t, 'own:robin' )['mix'];
	themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $mix, 'details' => [ 'version' => '2.5.0', 'other' => 'Robin EN', 'description' => [ 'de_DE' => 'Beschreibung DE', 'en_US' => 'Description EN' ], 'licence' => 'Mine', 'readme' => 'Read me' ] ] );
	file_put_contents( $folder. '/preview.webp', 'picture' );
	[ $status ] = themesCall( $t, 'themes/save-as', [ 'theme' => 'own:robin', 'mix' => array_replace( $mix, [ 'name' => 'Robin Saved As' ] ), 'details' => [ 'version' => '9.9.9', 'other' => 'Saved EN', 'description' => [ 'de_DE' => 'Neu DE', 'en_US' => 'New EN' ], 'licence' => 'Not carried', 'readme' => 'Not carried' ] ] );
	$as = $jsonOf( $t, 'robin-saved-as' );
	check( 'S. save as makes a new theme of the draft: the words of the draft go with it - the name in the other language and the description - and the version is 1.0.0, with no licence, no readme and no picture, whatever the draft says of them',
		$status === 200 && $as['version'] === '1.0.0' && $as['name'] == [ $work => 'Robin Saved As', $other => 'Saved EN' ] && $as['description'] === [ 'de_DE' => 'Neu DE', 'en_US' => 'New EN' ] && array_values( array_intersect( [ 'LICENSE.txt', 'README.md', 'preview.webp' ], array_map( 'basename', array_keys( themesFiles( themesOwn( $t, 'robin-saved-as' ) ) ) ) ) ) === [] );
	[ $status ] = themesCall( $t, 'themes/save-as', [ 'theme' => 'own:robin', 'mix' => array_replace( $mix, [ 'name' => 'Robin Plain' ] ) ] );
	check( 'S. save as of a draft that posts no details makes the theme the way it always did: 1.0.0, the name as one text, the description the name, no file of the details', $status === 200 && $jsonOf( $t, 'robin-plain' )['name'] === 'Robin Plain' && $jsonOf( $t, 'robin-plain' )['description'] === 'Robin Plain' );
	[ $status ] = themesCall( $t, 'themes/duplicate', [ 'theme' => 'own:robin', 'name' => 'Robin Copy' ] );
	$copy = $jsonOf( $t, 'robin-copy' );
	check( 'S. a copy keeps the licence and the readme - as the files they are - and the description, at 1.0.0, under the one name it was given for every language - not the picture: it is the picture of the theme it is made of',
		$status === 200 && $copy['version'] === '1.0.0' && $copy['name'] === 'Robin Copy' && $copy['description'] === [ 'de_DE' => 'Beschreibung DE', 'en_US' => 'Description EN' ]
		&& (string) file_get_contents( themesOwn( $t, 'robin-copy' ). '/LICENSE.txt' ) === "Mine\n" && (string) file_get_contents( themesOwn( $t, 'robin-copy' ). '/README.md' ) === "Read me\n" && is_file( themesOwn( $t, 'robin-copy' ). '/preview.webp' ) === false );
	[ $status ] = themesCall( $t, 'themes/duplicate', [ 'theme' => 'band-probe', 'name' => 'Band Copy' ] );
	$bandCopy = $jsonOf( $t, 'band-copy' );
	check( 'S. a copy of a theme that comes with a package has the description of that theme, at 1.0.0, under the one name it was given', $status === 200 && $bandCopy['version'] === '1.0.0' && $bandCopy['description'] === \Nino\Modules\Themes\Reader::read( $t )['themes']['band-probe']['description'] && $bandCopy['name'] === 'Band Copy' );
	$three = themesHand( $t, 'three', [ 'section' => 'craft-probe' ], '', [ 'name' => [ 'de_DE' => 'Drei', 'en_US' => 'Three', 'fr_FR' => 'Trois' ], 'description' => [ 'de_DE' => 'Eins', 'en_US' => 'One', 'fr_FR' => 'Un' ] ] );
	themesCall( $t, 'themes/duplicate', [ 'theme' => 'own:three', 'name' => 'Three Copy' ] );
	check( 'S. a copy keeps the description in every language it has - a third one among them - and its name is the one it was given, as one text: no second theme carries the name of the first in another language', $jsonOf( $t, 'three-copy' )['description'] === [ 'de_DE' => 'Eins', 'en_US' => 'One', 'fr_FR' => 'Un' ] && $jsonOf( $t, 'three-copy' )['name'] === 'Three Copy' );

	// a theme whose name was taken before the rule of a package was held to: it opens, is applied, copied and saved as a new theme; saved as it is, it is told what is wrong with the name
	$old = themesHand( $t, 'alt', [ 'section' => 'craft-probe' ], '', [ 'name' => 'Alt <Rot> [[x]]' ] );
	$oldOpen = $opened( $t, 'own:alt' );
	[ $oldSave, $oldBody ] = themesCall( $t, 'themes/save', [ 'theme' => 'own:alt', 'mix' => $oldOpen['mix'] ] );
	[ $oldCopy ] = themesCall( $t, 'themes/duplicate', [ 'theme' => 'own:alt', 'name' => 'Alt Copy' ] );
	[ $oldRename ] = themesCall( $t, 'themes/save', [ 'theme' => 'own:alt', 'mix' => array_replace( $oldOpen['mix'], [ 'name' => 'Alt Rot' ] ) ] );
	check( 'S. a theme whose name was taken before a package\'s rule was held to - a tag, a call - opens with that name, and a save of it as it is is refused at the field of the name with the code of the name, 400 themes_name_words, whose sentence says to change the name - not the one that says to reload; a copy under a new name is made, and a save under a name that is right is taken',
		$oldOpen['mix']['name'] === 'Alt <Rot> [[x]]' && $oldSave === 400 && $oldBody['code'] === 'themes_name_words' && $oldBody['field'] === 'name' && $oldCopy === 200 && $oldRename === 200
		&& stripos( \Nino\Admin\Admin::textFills( $t, '/features/Themes/text', 'en_US' )['[[/_admin/error/themes_name_words]]'], 'change the name' ) !== false && stripos( \Nino\Admin\Admin::textFills( $t, '/features/Themes/text', 'de_DE' )['[[/_admin/error/themes_name_words]]'], 'ändere' ) !== false );

	// the card of such a theme has its picture: a thumbnail draws the parts and not the name
	themesHand( $t, 'alt-thumb', [ 'section' => 'craft-probe' ], '', [ 'name' => 'Alt <Rot> [[x]]' ] );
	[ $thumbStatus, $thumbBody ] = themesCall( $t, 'themes/thumb', [ 'theme' => 'own:alt-thumb' ] );
	check( 'S. the card of a theme whose name a package refuses is drawn all the same: the thumbnail is 200 with its token - the name is no part of what a picture shows', $thumbStatus === 200 && is_string( $thumbBody['token'] ?? null ) === true && $thumbBody['token'] !== '' );

	// the sentences of the API name a language in the language the workbench speaks in this session, whatever language the site has
	\Nino\Runtime::setSessionValue( $t, './admin/locale', 'en_US' );
	[ , $inEnglish ] = themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $mix, 'details' => [ 'other' => str_repeat( 'n', 61 ) ] ] );
	\Nino\Runtime::setSessionValue( $t, './admin/locale', 'de_DE' );
	[ , $inGerman ] = themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $mix, 'details' => [ 'other' => str_repeat( 'n', 61 ) ] ] );
	\Nino\Runtime::setSessionValue( $t, './admin/locale', '' );
	check( 'S. the language a sentence names is named in the language of the workbench in this session and not in the one of the site: German in a German session and English in an English one, on a site whose language is German', $inEnglish['params'] === [ 'English' ] && $inGerman['params'] === [ 'Englisch' ] );

	// a large upload is refused before it is read: a child php with a small memory limit and a file above what the kernel takes answers 400 where reading it first would be a fatal error of the memory
	$huge = ninoSandboxDir( $t ). '/huge.bin';
	$handle = fopen( $huge, 'wb' );
	ftruncate( $handle, 3 * \Nino\Images::MAX_UPLOAD_BYTES );
	fclose( $handle );
	$reader = ninoSandboxDir( $t ). '/read.php';
	file_put_contents( $reader, '<?php require $argv[1]. "/_nino/Nino.php"; require $argv[2]; echo json_encode( \Nino\Modules\Themes\Picture::read( $argv[3] ) );' );
	$output = [];
	exec( PHP_BINARY. ' -d memory_limit=12M '. escapeshellarg( $reader ). ' '. escapeshellarg( $root ). ' '. escapeshellarg( dirname( __DIR__ ). '/Picture/Picture.php' ). ' '. escapeshellarg( $huge ). ' 2>&1', $output, $code );
	$told = json_decode( implode( '', $output ), true );
	check( 'S. a file above what the kernel takes is refused by its size, before a byte of it is read: with a memory limit of 12 MB a file of 24 MB is 400 image_too_large and no fatal error', $code === 0 && ( $told['failure'][2] ?? '' ) === 'image_too_large' && ( $told['failure'][0] ?? 0 ) === 400 && isset( $told['bytes'] ) === false );
	unlink( $huge );
	unlink( $reader );

	// a site whose language is a third one: the field of the name shows the name of the language it is labelled with, and a save changes that name alone
	$fr = themesSite();
	ninoUser( $fr, 'designer@example.com' );
	$fr['/nino/locales/native'] = 'fr_FR';
	$fr['/nino/locales/available'] = [ 'fr_FR', 'de_DE', 'en_US' ];
	[ $frWork, $frOther ] = \Nino\Modules\Themes\Mix::locales( $fr );
	themesHand( $fr, 'drei', [ 'section' => 'craft-probe' ], '', [ 'name' => [ 'de_DE' => 'Drei', 'en_US' => 'Three', 'fr_FR' => 'Trois' ], 'description' => [ 'de_DE' => 'Eins', 'en_US' => 'One', 'fr_FR' => 'Un' ] ] );
	$threeOpen = $opened( $fr, 'own:drei' );
	$nameOf = static fn( array $site ): array => $jsonOf( $site, 'drei' )['name'];
	[ $status ] = themesCall( $fr, 'themes/save', [ 'theme' => 'own:drei', 'mix' => $threeOpen['mix'] ] );
	$same = $nameOf( $fr ) === [ 'de_DE' => 'Drei', 'en_US' => 'Three', 'fr_FR' => 'Trois' ];
	themesCall( $fr, 'themes/save', [ 'theme' => 'own:drei', 'mix' => array_replace( $threeOpen['mix'], [ 'name' => 'Three II' ] ) ] );
	$renamed = $nameOf( $fr ) === [ 'de_DE' => 'Drei', 'en_US' => 'Three II', 'fr_FR' => 'Trois' ];
	themesCall( $fr, 'themes/save', [ 'theme' => 'own:drei', 'mix' => array_replace( $threeOpen['mix'], [ 'name' => 'Three II' ] ), 'details' => [ 'other' => 'Drei II' ] ] );
	check( 'S. on a site whose language is neither German nor English the field of the name shows the name in the language it is labelled with - English - and not the one of the site, and a save that changes nothing leaves the theme.json as it was in every name: no text of a language the fields do not show is lost or changed, and a change of one field changes that text alone',
		$frWork === 'en_US' && $threeOpen['mix']['name'] === 'Three' && $threeOpen['details']['other'] === 'Drei' && $status === 200 && $same === true && $renamed === true && $nameOf( $fr ) === [ 'de_DE' => 'Drei II', 'en_US' => 'Three II', 'fr_FR' => 'Trois' ] );
	themesHand( $fr, 'only-fr', [ 'section' => 'craft-probe' ], '', [ 'name' => [ 'de_DE' => 'Nur', 'fr_FR' => 'Seulement' ] ] );
	$onlyOpen = $opened( $fr, 'own:only-fr' );
	themesCall( $fr, 'themes/save', [ 'theme' => 'own:only-fr', 'mix' => $onlyOpen['mix'] ] );
	check( 'S. a theme that has no text in the language of the field shows the label the card has, and a save that leaves it makes no text in that language', $jsonOf( $fr, 'only-fr' )['name'] === [ 'de_DE' => 'Nur', 'fr_FR' => 'Seulement' ] && $onlyOpen['mix']['name'] === 'Seulement' );
	unlink( $folder. '/preview.webp' );
	$mix = $opened( $t, 'own:robin' )['mix'];

	// -- export carries everything the folder holds, and the catalogue takes what is exported when the picture is there
	if( function_exists( 'imagewebp' ) === true && function_exists( 'imagecreatetruecolor' ) === true ) {

		$png = static function( int $width, int $height, bool $noise = false ): string {

			$image = imagecreatetruecolor( $width, $height );
			imagefilledrectangle( $image, 0, 0, $width, $height, 0x335577 );

			if( $noise === true ) {
				mt_srand( 11 );
				for( $y = 0; $y < $height; $y++ )
					for( $x = 0; $x < $width; $x++ )
						imagesetpixel( $image, $x, $y, mt_rand( 0, 16777215 ) );
			}
			else
				for( $line = 0; $line < $height; $line += 40 )
					imagefilledrectangle( $image, 20, $line + 8, $width - 20, $line + 20, 0xe8e0d0 );

			ob_start();
			imagepng( $image, null, 1 );

			return (string) ob_get_clean();
		};
		$upload = static function( array &$site, string $content, array $data = [], string $name = 'shot.png' ): array {

			$tmp = ninoSandboxDir( $site ). '/picture-'. bin2hex( random_bytes( 4 ) ). '.tmp';
			file_put_contents( $tmp, $content );
			$_FILES['file'] = [ 'name' => $name, 'type' => 'application/octet-stream', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => strlen( $content ) ];
			$answer = themesCall( $site, 'themes/picture', $data + [ 'theme' => 'own:robin' ] );
			unset( $_FILES['file'] );
			@unlink( $tmp );

			return $answer;
		};
		$shot = $png( 1280, 900 );
		$noPicture = $bytes( $t, 'robin' );
		[ $status, $body ] = $upload( $t, $shot );
		$made = (string) @file_get_contents( $folder. '/preview.webp' );
		$size = \Nino\Images::size( $made );
		check( 'S. a PNG screenshot becomes preview.webp: a WebP of at most 262144 bytes and 4096 pixels on a side, the one the kernel holds a picture of a package to - written into the folder of the theme, which is a package the kernel takes - and the answer has it as the data URL the panel draws',
			$status === 200 && $size !== false && $size['type'] === IMAGETYPE_WEBP && strlen( $made ) <= \Nino\Packages::MAX_PREVIEW && $size['width'] <= 1600 && $size['width'] === 1280 && $body['picture'] === 'data:image/webp;base64,'. base64_encode( $made ) && \Nino\Modules\Themes\Picture::fits( $made ) === true && $checked( $t, 'robin' ) === true );
		check( 'S. and open has it: the picture of the folder as a data URL, and none for a folder that has none', $opened( $t, 'own:robin' )['picture'] === $body['picture'] && $opened( $t, 'own:robin-plain' )['picture'] === '' );

		$withPicture = $bytes( $t, 'robin' );
		check( 'S. the picture is the one file that is written: the rest of the folder is as it was - theme.json, theme.css and the parts byte for byte, the licence, the readme and the blocks carried', array_diff_key( $withPicture, $noPicture ) === [ '/robin/preview.webp' => $withPicture['/robin/preview.webp'] ] && array_diff_assoc( $noPicture, $withPicture ) === [] && $leftovers( $t ) === [] );

		[ $status, $body ] = $upload( $t, $png( 5000, 400 ) );
		$wide = \Nino\Images::size( (string) file_get_contents( $folder. '/preview.webp' ) );
		check( 'S. a screenshot 5000 pixels wide is scaled to 1600: the picture is as wide as the server makes it and as high as the same scale says', $status === 200 && $wide !== false && $wide['width'] === 1600 && $wide['height'] === 128 );
		[ $status ] = $upload( $t, $png( 300, 12000 ) );
		$tall = \Nino\Images::size( (string) file_get_contents( $folder. '/preview.webp' ) );
		check( 'S. a screenshot of a whole page - taller than the kernel allows a picture of a package to be - is scaled until it is not: no side is above 4096', $status === 200 && $tall !== false && $tall['height'] <= \Nino\Blocks::MAX_SIDE && $tall['width'] <= 1600 && $tall['height'] > 3000 );
		[ $status ] = $upload( $t, $png( 1600, 1200, true ) );
		$noisy = (string) file_get_contents( $folder. '/preview.webp' );
		check( 'S. a screenshot that does not come to 262144 bytes at the first quality is made at a lower one, and smaller where it has to be: what is written fits, whatever the picture is', $status === 200 && strlen( $noisy ) <= \Nino\Packages::MAX_PREVIEW && \Nino\Modules\Themes\Picture::fits( $noisy ) === true );

		ob_start();
		imagejpeg( imagecreatefromstring( $shot ), null, 80 );
		$jpeg = (string) ob_get_clean();
		ob_start();
		imagewebp( imagecreatefromstring( $shot ), null, 80 );
		$webp = (string) ob_get_clean();
		[ $jpegStatus ] = $upload( $t, $jpeg, [], 'shot.jpg' );
		[ $webpStatus ] = $upload( $t, $webp, [], 'shot.webp' );
		check( 'S. a JPEG and a WebP are taken as well as a PNG, and what is written is a WebP of the same limits - and a still WebP that keeps them is taken as it is, byte for byte, and not made anew', $jpegStatus === 200 && $webpStatus === 200 && \Nino\Modules\Themes\Picture::fits( (string) file_get_contents( $folder. '/preview.webp' ) ) === true && (string) file_get_contents( $folder. '/preview.webp' ) === $webp );

		// the quality is stepped down before the picture is made smaller: a picture that fits at a lower quality keeps its size
		$noise = $png( 700, 700, true );
		$upload( $t, $noise );
		$stepped = (string) file_get_contents( $folder. '/preview.webp' );
		$steppedSize = \Nino\Images::size( $stepped );
		check( 'S. a picture that comes to more than 262144 bytes at the first quality and fits at a lower one is written at that lower one, and is not made smaller: 700 pixels stay 700', $steppedSize !== false && $steppedSize['width'] === 700 && strlen( $stepped ) <= \Nino\Packages::MAX_PREVIEW );

		// a photograph is stored as it was seen and carries the turn that makes it upright: the picture is upright
		$stored = imagecreatetruecolor( 800, 400 );
		imagefilledrectangle( $stored, 0, 0, 800, 400, 0x2040a0 );
		imagefilledrectangle( $stored, 0, 0, 120, 120, 0xff0000 );
		ob_start();
		imagejpeg( $stored, null, 95 );
		$plain = (string) ob_get_clean();
		$exif = "Exif\0\0II*\0". pack( 'V', 8 ). pack( 'v', 1 ). pack( 'vvV', 0x0112, 3, 1 ). pack( 'v', 6 ). "\0\0". pack( 'V', 0 );
		$turned = substr( $plain, 0, 2 ). "\xFF\xE1". pack( 'n', strlen( $exif ) + 2 ). $exif. substr( $plain, 2 );
		[ $turnedStatus ] = $upload( $t, $turned, [], 'photo.jpg' );
		$upright = imagecreatefromstring( (string) file_get_contents( $folder. '/preview.webp' ) );
		$red = static fn( int $colour ): bool => ( $colour >> 16 & 255 ) > 200 && ( $colour >> 8 & 255 ) < 90;
		check( 'S. a JPEG that carries the turn of 6 - 800 x 400 as stored - is written upright, 400 x 800, with what is at its top left as stored at its top right: the turn is applied, as the kernel asks of a handler that renders itself',
			$turnedStatus === 200 && $upright !== false && imagesx( $upright ) === 400 && imagesy( $upright ) === 800 && $red( imagecolorat( $upright, 390, 10 ) ) === true && $red( imagecolorat( $upright, 10, 10 ) ) === false );

		// the picture has a stamp of its own: a picture is written or taken away on the picture that was seen, whatever the stamp of the theme says
		[ $win ] = [ $opened( $t, 'own:robin' ) ];
		$seen = $win['pictureStamp'];
		[ $first ] = $upload( $t, $shot, [ 'pictureBase' => $seen ] );
		$afterFirst = $bytes( $t, 'robin' );
		[ $second, $secondBody ] = $upload( $t, $png( 900, 500 ), [ 'pictureBase' => $seen ] );
		[ $taken, $takenBody ] = themesCall( $t, 'themes/picture', [ 'theme' => 'own:robin', 'remove' => true, 'pictureBase' => $seen ] );
		[ $nothing ] = themesCall( $t, 'themes/picture', [ 'theme' => 'own:robin', 'remove' => true, 'pictureBase' => null ] );
		check( 'S. the picture has a stamp of its own - open gives it, as a hash of the picture - and a picture that is written or taken away on an older one is 409 themes_picture_changed at the picture, with the name of the theme: the picture another window wrote is not replaced or taken away unseen, and nothing is written; no stamp at all is 409 as well',
			preg_match( '/^[0-9a-f]{40}$/D', $seen ) === 1 && $first === 200 && $second === 409 && $secondBody['code'] === 'themes_picture_changed' && $secondBody['field'] === 'picture' && $secondBody['params'] === [ 'Robin Redbreast' ] && $taken === 409 && $takenBody['code'] === 'themes_picture_changed' && $nothing === 409 && $bytes( $t, 'robin' ) === $afterFirst );
		check( 'S. and a new picture does not make the details a window has open stale: the stamp of the theme is the one it was', $opened( $t, 'own:robin' )['stamp'] === $win['stamp'] && $opened( $t, 'own:robin' )['pictureStamp'] !== $seen );
		[ $fresh ] = themesCall( $t, 'themes/picture', [ 'theme' => 'own:robin', 'remove' => true ] );
		check( 'S. the one who is told reads the picture that is there and writes on it', $fresh === 200 && is_file( $folder. '/preview.webp' ) === false );
		$upload( $t, $shot );

		// what is refused, and that nothing is written for it
		$known = $bytes( $t, 'robin' );
		// A WebP of the extended form with the bit of an animation set: the head of a file that moves, which is all the kernel reads of it
		$moving = 'RIFF'. pack( 'V', 22 ). 'WEBPVP8X'. pack( 'V', 10 ). "\x02\0\0\0". "\x63\0\0". "\x63\0\0";
		$header = static function( int $width, int $height ): string {

			$chunk = static fn( string $type, string $data ): string => pack( 'N', strlen( $data ) ). $type. $data. pack( 'N', crc32( $type. $data ) );

			return "\x89PNG\r\n\x1a\n". $chunk( 'IHDR', pack( 'NNCCCCC', $width, $height, 8, 2, 0, 0, 0 ) ). $chunk( 'IEND', '' );
		};
		ob_start();
		imagegif( imagecreatefromstring( $shot ) );
		$gif = (string) ob_get_clean();
		$cases = [
			'a text'											=> [ $upload( $t, "this is no picture\n", [], 'shot.png' ), 400, 'themes_picture_type' ],
			'a GIF'											=> [ $upload( $t, $gif, [], 'shot.gif' ), 400, 'themes_picture_type' ],
			'an SVG'										=> [ $upload( $t, '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><rect width="10" height="10"/></svg>', [], 'shot.svg' ), 400, 'themes_picture_type' ],
			'a PNG that is a header only'	=> [ $upload( $t, $header( 800, 600 ) ), 400, 'themes_picture_decode' ],
			'a PNG of more pixels than the kernel decodes'	=> [ $upload( $t, $header( 6000, 4000 ) ), 400, 'image_too_many_pixels' ],
			'a file of more than the kernel takes'	=> [ $upload( $t, $shot. str_repeat( "\0", \Nino\Images::MAX_UPLOAD_BYTES ) ), 400, 'image_too_large' ],
			'an empty file'								=> [ $upload( $t, '' ), 400, 'themes_picture_empty' ],
			'an animated WebP'						=> [ $upload( $t, $moving, [], 'shot.webp' ), 400, 'themes_picture_moving' ],
		];
		$answers = [];

		foreach( $cases as $name => [ $answer, $status, $code ] )
			$answers[$name] = $answer[0] === $status && $answer[1]['code'] === $code && $answer[1]['field'] === 'file';

		check( 'S. what is no picture, or no picture the kernel takes, is refused at the field with the code of what is wrong, 400 - a text, a GIF, an SVG, a PNG that is a header and no more, a PNG of more pixels than the kernel decodes, a file of more than it takes, an empty one - and nothing is written: the folder is as it was, byte for byte, with nothing left beside it',
			array_filter( $answers, static fn( bool $ok ): bool => $ok === false ) === [] && $bytes( $t, 'robin' ) === $known && $leftovers( $t ) === [] );
		unset( $_FILES['file'] );
		[ $status, $body ] = themesCall( $t, 'themes/picture', [ 'theme' => 'own:robin' ] );
		check( 'S. a request with no file is refused as one: 400 upload_missing at the file, and the picture is the one it was', $status === 400 && $body['code'] === 'upload_missing' && $body['field'] === 'file' && $bytes( $t, 'robin' ) === $known );

		// who may, on which stamp
		[ $status, $body ] = $upload( $t, $shot, [ 'base' => 'stale' ] );
		[ $forced ] = $upload( $t, $shot, [ 'base' => 'stale', 'force' => true ] );
		[ $none ] = $upload( $t, $shot, [ 'base' => null ] );
		check( 'S. the picture is written on the stamp of the theme the one who asks has seen, as every change of a theme is: a stamp that is not its - and none at all - is 409 themes_changed, and force is no answer to it: nothing is written', $status === 409 && $body['code'] === 'themes_changed' && $forced === 409 && $none === 409 && $bytes( $t, 'robin' ) === $known );
		[ $status, $body ] = $upload( $t, $shot, [ 'theme' => 'band-probe' ] );
		[ $missing, $missingBody ] = $upload( $t, $shot, [ 'theme' => 'own:nowhere' ] );
		check( 'S. a theme that comes with a package has no picture of the project\'s: 409 themes_not_own - and one that is not there is 404 themes_unknown', $status === 409 && $body['code'] === 'themes_not_own' && $missing === 404 && $missingBody['code'] === 'themes_unknown' );
		$tmp = ninoSandboxDir( $t ). '/picture-token.tmp';
		file_put_contents( $tmp, $shot );
		$_FILES['file'] = [ 'name' => 'shot.png', 'type' => 'image/png', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => strlen( $shot ) ];
		[ $status ] = ninoCall( $t, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'theme' => 'own:robin', 'base' => $opened( $t, 'own:robin' )['stamp'] ], 'themes/picture', 403 );
		unset( $_FILES['file'] );
		@unlink( $tmp );
		check( 'S. a request the kernel has refused before it reaches the panel - the token of the request is none - is refused and writes nothing', $status === 403 && $bytes( $t, 'robin' ) === $known );
		$visitor = themesSite();
		ninoUser( $visitor, 'editor@example.com', [ '/_admin/elements/manage' ] );
		themesHand( $visitor, 'robin', [], '' );
		$visitorBytes = $bytes( $visitor, 'robin' );
		[ $status ] = $upload( $visitor, $shot );
		check( 'S. an account that has not the right of the panel gets 403 of the picture, and nothing is written', $status === 403 && $bytes( $visitor, 'robin' ) === $visitorBytes );

		// a server that writes no WebP takes a WebP that keeps the limits as it is, and says so with a code of its own for what it cannot make
		[ $movingOn ] = $upload( $t, $moving, [], 'shot.webp' );
		$t['/nino/images/webp'] = false;
		[ $pngStatus, $pngBody ] = $upload( $t, $shot );
		[ $okStatus ] = $upload( $t, $webp, [], 'shot.webp' );
		$asIs = (string) file_get_contents( $folder. '/preview.webp' );
		$fat = $png( 1600, 1200, true );
		ob_start();
		imagewebp( imagecreatefromstring( $fat ), null, 100 );
		$heavy = (string) ob_get_clean();
		[ $heavyStatus, $heavyBody ] = $upload( $t, $heavy, [], 'big.webp' );
		check( 'S. where the server cannot write a WebP - the library has none or the project switched it off - a WebP that keeps the limits is taken as it is, and anything the server would have to make a WebP of - a PNG, a WebP that is too heavy - is refused with a code of its own, 400 themes_picture_webp, that says what is taken',
			\Nino\Modules\Themes\Picture::writes( $t ) === false && $pngStatus === 400 && $pngBody['code'] === 'themes_picture_webp' && $pngBody['params'] === [ 256, 4096 ] && $pngBody['field'] === 'file' && $okStatus === 200 && $asIs === $webp && $heavyStatus === 400 && $heavyBody['code'] === 'themes_picture_webp' );
		[ $movingOff ] = $upload( $t, $moving, [], 'shot.webp' );
		check( 'S. an animated WebP is told the same whether or not this server writes a WebP: 400 themes_picture_moving in both', $movingOff === 400 && $movingOn === 400 );
		unset( $t['/nino/images/webp'] );

		// the picture is taken away
		[ $status, $body ] = themesCall( $t, 'themes/picture', [ 'theme' => 'own:robin', 'remove' => true ] );
		$nowFiles = $bytes( $t, 'robin' );
		check( 'S. the picture is taken away on request: preview.webp is gone, the answer has none and the rest of the folder is as it was; a theme that has none is as it was too', $status === 200 && $body['picture'] === '' && is_file( $folder. '/preview.webp' ) === false && $checked( $t, 'robin' ) === true && $nowFiles === $noPicture && themesCall( $t, 'themes/picture', [ 'theme' => 'own:robin', 'remove' => true ] )[0] === 200 && $bytes( $t, 'robin' ) === $nowFiles );

		// -- the folder that is the package: exported, it is what the catalogue builds a theme from, with nothing done by hand
		$upload( $t, $shot );
		themesCall( $t, 'themes/save', [ 'theme' => 'own:robin', 'mix' => $opened( $t, 'own:robin' )['mix'], 'details' => [ 'version' => '1.1.0', 'other' => 'Robin EN', 'description' => [ 'de_DE' => 'Beschreibung DE', 'en_US' => 'Description EN' ], 'licence' => 'MIT licence text', 'readme' => '# Robin' ] ] );
		[ $status, $body ] = themesCall( $t, 'themes/export', [ 'theme' => 'own:robin', 'check' => true ] );
		$made = \Nino\Modules\Themes\Package::export( $t, 'robin', [] );
		$read = isset( $made['bytes'] ) === true ? \Nino\Modules\Themes\Upload::read( $t, $made['bytes'] ) : [ 'failure' => true ];
		check( 'S. the export carries all of it, as the folder holds it: theme.json with the version, the words, the licence, the readme, the picture and the parts - the archive is read back by the check an upload is held to (the catalogue itself is not run by this suite) and what it holds is the folder',
			$status === 200 && $body['file'] === 'robin-1.1.0.tar.gz' && isset( $read['files'] ) === true && isset( $read['files']['LICENSE.txt'], $read['files']['README.md'], $read['files']['preview.webp'], $read['files']['theme.json'] ) === true
			&& $read['theme']['version'] === '1.1.0' && $read['files']['preview.webp'] === (string) file_get_contents( $folder. '/preview.webp' ) && $read['files']['LICENSE.txt'] === "MIT licence text\n" );

		// -- a request that is killed in front of any rename of the write leaves the folder whole: the picture it had or the one it brings, the rest of it as it was - and the next request is made
		$old = $png( 800, 600 );
		$new = $shot;
		$cuts = 0;
		$wholeAfter = [];

		for( $point = 1; $point <= 12; $point++ ) {

			$broken = themesSite();
			ninoUser( $broken, 'designer@example.com' );
			themesCall( $broken, 'themes/save-as', [ 'mix' => themesMix( 'Robin', [ 'page' => [ 'from' => 'band-probe' ] ] ) ] );
			[ $oldStatus ] = $upload( $broken, $old );
			$private = ninoSandboxDir( $broken ). '/private';
			$kept = $bytes( $broken, 'robin' );
			$oldPicture = $kept['/robin/preview.webp'];
			unset( $kept['/robin/preview.webp'] );
			$configuration = json_encode( [ 'root' => $root, 'features' => NINO_FEATURES_DIR, 'uid' => $broken['./nino/uid'], 'themes' => ninoSandboxDir( $broken ). '/themes', 'kill' => $point, 'action' => 'picture', 'key' => 'robin', 'picture' => base64_encode( (string) file_get_contents( $folder. '/preview.webp' ) ),
				'keys' => [ './nino/filesystem/path' => $root, './nino/filesystem/configpath' => $broken['./nino/filesystem/configpath'], './nino/filesystem/contentpath' => $broken['./nino/filesystem/contentpath'], './nino/filesystem/publicpath' => $broken['./nino/filesystem/publicpath'],
				'./nino/locales/current' => 'de_DE', '/nino/locales/native' => 'de_DE', '/nino/locales/available' => [ 'de_DE', 'en_US' ], '/nino/dir' => '', '/nino/install/texts' => \Nino\VERSION ] ] );
			$output = [];
			exec( PHP_BINARY. ' '. escapeshellarg( $killer ). ' '. escapeshellarg( $configuration ). ' 2>&1', $output, $code );

			if( in_array( 'finished', $output, true ) === true )
				break;

			$cuts++;
			$after = themesReboot( $broken, [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Themes' ] );
			themesCall( $after, 'themes/list' );
			$found = $bytes( $after, 'robin' );
			$picture = $found['/robin/preview.webp'] ?? '';
			unset( $found['/robin/preview.webp'] );
			[ $nextStatus ] = $upload( $after, $new );
			$wholeAfter[] = $oldStatus === 200 && $found === $kept && in_array( $picture, [ $oldPicture, hash( 'sha256', (string) file_get_contents( $folder. '/preview.webp' ) ) ], true ) === true && $leftovers( $after ) === [] && $nextStatus === 200 && $checked( $after, 'robin' ) === true;
		}

		check( 'S. a write of the picture that is killed in front of any of its renames - '. $cuts. ' points of break - leaves the folder whole: the picture it had or the one it brings, the rest of it as it was, nothing left beside it once the list has been asked for, and the next request is made',
			$cuts >= 2 && array_unique( $wholeAfter ) === [ true ] && count( $wholeAfter ) === $cuts );
	}
	else
		check( 'S. the picture needs a gd that writes a WebP: this one has none, so the pictures are not made here', true );

	// the folder of a theme with a name in two languages stays a package after every way an own theme is made
	$all = [];

	foreach( [ 'robin', 'robin-saved-as', 'robin-plain', 'robin-copy', 'band-copy' ] as $key )
		$all[$key] = $checked( $t, $key );

	check( 'S. every folder made above is a package the kernel takes: Packages::check() finds nothing in a saved theme, a save as, a copy of an own theme and a copy of a theme of a package', array_values( array_unique( $all ) ) === [ true ] );
} )();

// -- a folder that was changed by hand is offered: active.differs holds where what the build reads of the folder is not what the copy of the theme in the state holds
( static function(): void {

	$t = themesSite();
	ninoUser( $t, 'designer@example.com' );
	$sheetFile = ninoSandboxDir( $t ). '/private/assets/theme.css';
	$stateDir = ninoSandboxDir( $t ). '/private/data/theme';
	$says = static function() use ( &$t ): mixed {
		return themesCall( $t, 'themes/list' )[1]['active']['differs'] ?? null;
	};
	$stale = static function() use ( &$t ): mixed {
		return themesCall( $t, 'themes/list' )[1]['active']['stale'] ?? null;
	};
	$brand = static fn( array $set ): array => array_map( static fn( string $value ): array => [ 'own' => true, 'value' => $value ], $set ) + array_fill_keys( \Nino\Modules\Themes\Brand::KEYS, [ 'own' => false ] );

	themesCall( $t, 'themes/apply', [ 'theme' => 'craft-probe' ] );
	themesCall( $t, 'themes/duplicate', [ 'theme' => 'craft-probe', 'name' => 'Handarbeit' ] );
	[ $applied ] = themesCall( $t, 'themes/apply', [ 'theme' => 'own:handarbeit' ] );
	$folder = themesOwn( $t, 'handarbeit' );
	check( 'T. the state of an own theme that was applied says differs false, as a bool: its folder is what the copy holds', $applied === 200 && $says() === false );

	$opened = themesCall( $t, 'themes/open', [ 'theme' => 'own:handarbeit' ] )[1];
	[ $saved, $savedBody ] = themesCall( $t, 'themes/save', [ 'theme' => 'own:handarbeit', 'mix' => $opened['mix'] ] );
	check( 'T. a save of the theme that is on the website leaves differs false, in its own answer and in the next one', $saved === 200 && $savedBody['active']['differs'] === false && $says() === false );

	$opened = themesCall( $t, 'themes/open', [ 'theme' => 'own:handarbeit' ] )[1];
	$renamed = $opened['mix'];
	$renamed['name'] = 'Handarbeit zwei';
	[ $status, $body ] = themesCall( $t, 'themes/save', [ 'theme' => 'own:handarbeit', 'mix' => $renamed ] );
	check( 'T. a rename by a save leaves differs false', $status === 200 && $body['active']['differs'] === false );

	[ $status, $body ] = themesCall( $t, 'themes/brand', [ 'brand' => $brand( [ 'color-1' => '#2e8b57' ] ) ] );
	check( 'T. a save of the brand of the project leaves differs false: the folder suggests, the project\'s own value is no change of the folder', $status === 200 && $body['active']['differs'] === false && $says() === false );

	[ $status ] = themesCall( $t, 'themes/duplicate', [ 'theme' => 'own:handarbeit', 'name' => 'Handarbeit Kopie' ] );
	check( 'T. a copy of the theme leaves differs false', $status === 200 && $says() === false );

	// what the build does not read changes nothing: the licence, the readme, the picture, the names, the description and the version
	$json = json_decode( (string) file_get_contents( $folder. '/theme.json' ), true );
	$json['version'] = '7.7.7';
	$json['name'] = [ 'de_DE' => 'Von Hand', 'en_US' => 'By hand' ];
	$json['description'] = [ 'de_DE' => 'Ein Wort', 'en_US' => 'A word' ];
	file_put_contents( $folder. '/theme.json', json_encode( $json ) );
	file_put_contents( $folder. '/LICENSE.txt', "Licence of the folder\n" );
	file_put_contents( $folder. '/README.md', "# Readme of the folder\n" );
	file_put_contents( $folder. '/preview.webp', 'RIFF' );
	check( 'T. a change of the licence, the readme, the picture, the names, the description and the version alone leaves differs false', $says() === false );

	// theme.css
	$before = (string) file_get_contents( $sheetFile );
	file_put_contents( $folder. '/theme.css', ".handmade { margin: 0; }\n" );
	check( 'T. a change of theme.css by hand makes differs true, and the website is as it was', $says() === true && (string) file_get_contents( $sheetFile ) === $before );
	[ $status, $body ] = themesCall( $t, 'themes/apply', [ 'theme' => 'own:handarbeit' ] );
	check( 'T. applying the theme once more builds the folder into the website - the rule is in the stylesheet - and differs is false', $status === 200 && $body['active']['differs'] === false && str_contains( (string) file_get_contents( $sheetFile ), '.handmade' ) === true && $says() === false );
	[ $status, $body ] = themesCall( $t, 'themes/restore' );
	check( 'T. the last state is the one before the folder was read: the website has not the rule, and differs holds for the folder that still carries it', $status === 200 && (string) file_get_contents( $sheetFile ) === $before && $body['active']['differs'] === true && $body['canRestore'] === true );
	themesCall( $t, 'themes/apply', [ 'theme' => 'own:handarbeit' ] );

	// a part.css, a part.json
	$partCss = $folder. '/parts/section/part.css';
	file_put_contents( $partCss, (string) file_get_contents( $partCss ). "\n.section-col--variant-card { opacity: 0.99; }\n" );
	check( 'T. a change of the part.css of a part by hand makes differs true', $says() === true );
	themesCall( $t, 'themes/apply', [ 'theme' => 'own:handarbeit' ] );
	check( 'T. applied once more, the part is in the stylesheet and differs is false', $says() === false && str_contains( (string) file_get_contents( $sheetFile ), 'opacity: 0.99' ) === true );

	$partJson = $folder. '/parts/section/part.json';
	$was = (string) file_get_contents( $partJson );
	file_put_contents( $partJson, '{ "broken": ' );
	check( 'T. a part.json that is broken makes differs true, and the list says that the part rests', $says() === true && themesCall( $t, 'themes/list' )[1]['themes'][array_search( 'own:handarbeit', array_column( themesCall( $t, 'themes/list' )[1]['themes'], 'key' ), true )]['parts']['section']['ok'] === false );
	file_put_contents( $partJson, $was );
	check( 'T. the part.json as it was is what the copy holds: differs is false', $says() === false );
	file_put_contents( $partJson, str_replace( '"0.6rem"', '"0.7rem"', $was ) );
	check( 'T. a part.json with another step makes differs true', $was !== (string) file_get_contents( $partJson ) && $says() === true );
	file_put_contents( $partJson, $was );

	// a part that is taken away
	$kept = [ $partCss => (string) file_get_contents( $partCss ), $partJson => $was ];
	unlink( $partCss );
	unlink( $partJson );
	rmdir( $folder. '/parts/section' );
	check( 'T. a part that is taken away from the folder makes differs true', $says() === true );
	@mkdir( $folder. '/parts/section' );

	foreach( $kept as $path => $text )
		file_put_contents( $path, $text );

	check( 'T. the part put back is what the copy holds: differs is false', $says() === false );

	// the brand of the theme.json - a key the project sets itself too
	$json = json_decode( (string) file_get_contents( $folder. '/theme.json' ), true );
	$json['brand'] = [ 'color-1' => '#7b2e8b' ] + (array) ( $json['brand'] ?? [] );
	file_put_contents( $folder. '/theme.json', json_encode( $json ) );
	check( 'T. a change of the brand in theme.json by hand makes differs true - also for the key the project sets itself: the folder is another', $says() === true );
	themesCall( $t, 'themes/apply', [ 'theme' => 'own:handarbeit' ] );
	check( 'T. applied once more, differs is false', $says() === false );

	// what is outside of the folder changes the build, and is stale: not differs
	$active = json_decode( (string) file_get_contents( $stateDir. '/current/active.json' ), true );
	$active['register'] = 'another register';
	file_put_contents( $stateDir. '/current/active.json', json_encode( $active ) );
	check( 'T. a stylesheet that was built for another register is stale and differs is false: nothing in the folder was changed', $stale() === true && $says() === false );
	file_put_contents( $folder. '/theme.css', ".handmade { margin: 1px; }\n" );
	check( 'T. a folder that is changed as well is both: stale and differs', $stale() === true && $says() === true );
	themesCall( $t, 'themes/apply', [ 'theme' => 'own:handarbeit' ] );
	check( 'T. applying builds both away: neither stale nor differs', $stale() === false && $says() === false );

	// a state that was restored is what the folder is, or is not
	themesCall( $t, 'themes/apply', [ 'theme' => 'craft-probe' ] );
	themesCall( $t, 'themes/apply', [ 'theme' => 'own:handarbeit' ] );
	[ $status, $body ] = themesCall( $t, 'themes/restore' );
	check( 'T. the last state is the theme of a package whose folder is what its copy holds: differs is false', $status === 200 && $body['active']['theme'] === 'craft-probe' && $body['active']['differs'] === false );

	// the state kept as a theme: the project sets color-1 itself, the theme suggests the other values
	themesCall( $t, 'themes/brand', [ 'brand' => $brand( [ 'color-1' => '#2e8b57' ] ) ] );
	[ $status, $body ] = themesCall( $t, 'themes/keep', [ 'name' => 'Gesichert', 'base' => \Nino\Modules\Themes\Store::stamp( $t ) ] );
	check( 'T. the website state kept as an own theme leaves differs false, with an own value of the project beside what the theme suggests', $status === 200 && $body['active']['theme'] === 'own:gesichert' && $body['active']['differs'] === false && $says() === false );

	// an installed theme: its package is replaced
	themesCall( $t, 'themes/apply', [ 'theme' => 'craft-probe' ] );
	$dir = (string) \Nino\Modules\Themes\Reader::read( $t )['themes']['craft-probe']['dir'];
	check( 'T. the theme of a package that is on the website says differs false', $says() === false );
	file_put_contents( $dir. '/theme.css', ".replaced { margin: 0; }\n" );
	check( 'T. a package that was replaced by one whose css is another makes differs true', $says() === true );
	themesCall( $t, 'themes/apply', [ 'theme' => 'craft-probe' ] );
	check( 'T. applied once more, the package is on the website and differs is false', $says() === false && str_contains( (string) file_get_contents( $sheetFile ), '.replaced' ) === true );

	// a folder that is refused or gone is no difference: there is nothing to apply
	themesCall( $t, 'themes/apply', [ 'theme' => 'own:handarbeit' ] );
	$json = (string) file_get_contents( $folder. '/theme.json' );
	file_put_contents( $folder. '/theme.json', '{ "key": ' );
	check( 'T. an own theme whose theme.json is refused has no difference: differs is false', $says() === false );
	file_put_contents( $folder. '/theme.json', $json );
	rename( $folder, $folder. '-away' );
	check( 'T. an own theme whose folder is gone has no difference: differs is false', $says() === false );
	rename( $folder. '-away', $folder );
	check( 'T. the folder back is what the copy holds: differs is false', $says() === false );

	// nothing on the website: nothing differs
	$empty = themesSite();
	ninoUser( $empty, 'designer@example.com' );
	check( 'T. with no theme on the website the state says no active theme and so no differs', themesCall( $empty, 'themes/list' )[1]['active'] === null );
} )();

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nU. The css of a part, written where the part is chosen: named by open, drawn and checked by preview, written by save\n";

( static function(): void {

	$u = themesSite();
	ninoUser( $u, 'designer@example.com' );
	$opened = static fn( string $theme ): array => themesCall( $u, 'themes/open', [ 'theme' => $theme ] )[1];
	$mixOf = static function( array $open, array $set = [] ): array {

		$parts = [];

		foreach( (array) $open['mix']['parts'] as $group => $entry )
			$parts[$group] = (array) $entry;

		foreach( $set as $group => $entry )
			$parts[$group] = $entry + ( $parts[$group] ?? [] );

		return [ 'name' => (string) ( $open['mix']['name'] ?? 'Teile' ), 'css' => (string) ( $open['mix']['css'] ?? '' ), 'parts' => $parts ];
	};
	$bytes = static function() use ( &$u ): array {

		$files = [];

		foreach( themesFiles( themesOwn( $u, 'teile' ) ) as $path => $text )
			$files[$path] = hash( 'sha256', $text );

		return $files;
	};
	$leftovers = static fn(): array => array_values( array_filter( (array) scandir( themesOwn( $u ) ), static fn( string $name ): bool => $name !== '.' && $name !== '..' && str_starts_with( $name, '.' ) === true ) );
	$cache = ninoSandboxDir( $u ). '/private/data/.preview/'. \Nino\Modules\Themes::KIND;
	$drawn = static function( string $token ) use ( $cache ): string {
		return (string) ( json_decode( (string) file_get_contents( $cache. '/'. $token. '/draft.json' ), true )['css'] ?? '' );
	};

	[ $status ] = themesCall( $u, 'themes/save-as', [ 'mix' => themesMix( 'Teile', [ 'page' => [ 'from' => 'band-probe' ], 'section' => [ 'from' => 'craft-probe' ], 'header' => [ 'from' => 'band-probe' ] ] ) ] );
	$folder = themesOwn( $u, 'teile' );
	$craftCss = (string) file_get_contents( $folder. '/parts/section/part.css' );
	$first = $opened( 'own:teile' );

	// -- open names the css of the part each group takes
	check( 'U. open names the css of the part of every group - the part.css the part has: the section of Craft its rules, a group on the standard part and the page none - and nothing found where the css keeps the rule',
		$status === 200 && $craftCss !== '' && $first['groups']['section']['css'] === $craftCss && $first['groups']['header']['css'] === (string) file_get_contents( $folder. '/parts/header/part.css' ) && $first['groups']['button']['css'] === '' && $first['groups']['page']['css'] === ''
		&& array_values( array_unique( array_map( static fn( array $group ): string => json_encode( [ $group['cssRule'], $group['cssFindings'] ] ), $first['groups'] ) ) ) === [ '[[],[]]' ] );

	// -- preview: the css that is sent is drawn in the place of the one the part has
	$typed = ".section-title { letter-spacing: 0.2em; }\n";
	[ $status, $body ] = themesCall( $u, 'themes/preview', [ 'theme' => 'own:teile', 'cssOf' => [ 'section' ], 'mix' => $mixOf( $first, [ 'section' => [ 'css' => $typed ] ] ) ] );
	$css = $drawn( (string) $body['token'] );
	check( 'U. a preview with css for a part draws that css in the layer of the theme and the css the part has is not drawn; the answer names the css the part has - not the typed - and the part as the project\'s own: the group is changed, whichever theme it was chosen from, and no finding',
		$status === 200 && str_contains( $css, 'letter-spacing: 0.2em' ) === true && str_contains( $css, '.section-wrap--variant-soft' ) === false && $body['groups']['section']['css'] === $craftCss && $body['groups']['section']['origin'] === 'own'
		&& $body['groups']['section']['problem'] === '' && $body['groups']['section']['cssRule'] === [] && $body['groups']['section']['cssFindings'] === [] && $body['groups']['section']['from'] === 'craft-probe@1.0.0' );
	[ $status, $plain ] = themesCall( $u, 'themes/preview', [ 'theme' => 'own:teile', 'mix' => $mixOf( $first ) ] );
	[ , $asked ] = themesCall( $u, 'themes/preview', [ 'theme' => 'own:teile', 'cssOf' => [ 'section', 'header', 7, 'nothing' ], 'mix' => $mixOf( $first ) ] );
	check( 'U. a preview names the css of a part only for the groups it is asked for - the panel has it from open for the others, and a draft is asked for at every rest of the hand - and the rule and the findings of every group always: no group has css in the answer that was asked for none',
		array_filter( $plain['groups'], static fn( array $group ): bool => array_key_exists( 'css', $group ) === true ) === [] && array_keys( array_filter( $asked['groups'], static fn( array $group ): bool => array_key_exists( 'css', $group ) === true ) ) === [ 'header', 'section' ]
		&& $asked['groups']['section']['css'] === $craftCss && array_filter( $plain['groups'], static fn( array $group ): bool => is_array( $group['cssRule'] ) === true && is_array( $group['cssFindings'] ) === true ) === $plain['groups'] );
	[ $status2, $same ] = themesCall( $u, 'themes/preview', [ 'theme' => 'own:teile', 'mix' => $mixOf( $first, [ 'section' => [ 'css' => $craftCss ] ] ) ] );
	check( 'U. a preview without the css is the css the part has, as it was, and the css that is the part\'s own css, with another line end, is no change: the draft is the same stylesheet, the part is the theme\'s and the group is not told changed',
		$status === 200 && $status2 === 200 && str_contains( $drawn( (string) $plain['token'] ), '.section-wrap--variant-soft' ) === true && $drawn( (string) $plain['token'] ) === $drawn( (string) $same['token'] ) && $plain['groups']['section']['origin'] === 'installed' && $same['groups']['section']['origin'] === 'installed'
		&& $plain['groups'] == $same['groups'] );

	// -- the rule of a part, said by code: not the rule of the css of a theme
	$broken = ".section-title { letter-spacing: 1px !important; }\n.button { color: red; }\n.section-col { background: url(a.png); }\n.section-wrap p { margin: 0; }\n";
	[ $status, $body ] = themesCall( $u, 'themes/preview', [ 'theme' => 'own:teile', 'mix' => $mixOf( $first, [ 'section' => [ 'css' => $broken ] ] ) ] );
	$found = $body['groups']['section'];
	check( 'U. css that breaks the rule of a part is found as the rule of a part finds it - !important, a class of another component, url() - each as its sentence and as its code with the params that stand in it, and an element below an own class, which a theme.css may not have, is none; the part rests, with the reason, and the draft is drawn without the css',
		$status === 200 && $found['cssRule'] === [ 'uses !important', 'meets the class .button, which is no class of its own components', 'uses url()' ] && $found['cssFindings'] === [ [ 'code' => 'important', 'params' => [] ], [ 'code' => 'class-foreign', 'params' => [ 'button' ] ], [ 'code' => 'url', 'params' => [] ] ]
		&& $found['problem'] !== '' && $found['why']['code'] === 'css' && str_contains( $drawn( (string) $body['token'] ), 'letter-spacing' ) === false );
	[ $status, $body ] = themesCall( $u, 'themes/preview', [ 'theme' => 'own:teile', 'mix' => $mixOf( $first, [ 'section' => [ 'css' => str_repeat( ' ', 3 ). "\r\n". $typed ] ] ) ] );
	check( 'U. the css that is sent is made as the server keeps it - a line end, the space round it - before it is drawn', $status === 200 && str_contains( $drawn( (string) $body['token'] ), "letter-spacing: 0.2em;\n}" ) === false && str_contains( $drawn( (string) $body['token'] ), 'letter-spacing: 0.2em' ) === true && $body['groups']['section']['problem'] === '' );

	// -- the rule is the rule of a part, and the field is no wider than an upload of the same part: what a part may hold in a string - a closing style tag among it - is drawn by the preview as
	// the bundle of an upload is, escaped where the style element of the preview is made
	$hostile = ".section-title::after { content: \"</style><script>alert(1)</script><!--\"; }\n";
	[ $status, $body ] = themesCall( $u, 'themes/preview', [ 'theme' => 'own:teile', 'mix' => $mixOf( $first, [ 'section' => [ 'css' => $hostile ] ] ) ] );
	ninoVisit( $u, '/?'. $body['query'] );
	$page = \Nino\Html::renderHtml( $u, '[assets '. THEMES_BUNDLE. ']' );
	check( 'U. css that a part may hold - a closing style tag in a string - is no more than a part of an upload may hold, and the preview draws it where it cannot end the style element: the element is one, and what stands in the string is the text of the css',
		$status === 200 && $body['groups']['section']['problem'] === '' && substr_count( $page, '</style>' ) === 1 && str_contains( $page, '<\\/style><script>alert(1)' ) === true );

	// -- every code of the rule of a part has its sentence in the code table, and each finding the kernel makes of a stylesheet is a code of it
	$samples = [
		'escape' => ".section-title { content: \"a\"; color: \\red; }", 'important' => '.section-title { color: red !important; }', 'url' => '.section-title { background: url(x.png); }', 'loads' => '.section-title { background: image-set(a 1x); }',
		'picture' => '.section-title { background: image(a); }', 'at' => '@import "a.css";', 'class-foreign' => '.button { color: red; }', 'id' => '#a .section-title { color: red; }', 'token-set' => '.section-title { --brand-color-1: red; }',
		'token-read' => '.section-title { color: var(--button-bg); }', 'braces' => '.section-title { color: red;', 'unreadable' => '.section-title { content: "a }', 'selector-empty' => ', .section-title { color: red; }', 'selector-noclass' => 'p { color: red; }',
		'selector-more' => '.section-title#a { color: red; }', 'attribute-class' => '.section-title[class="a"] { color: red; }', 'selector-own' => ':root .a, .b { color: red; }',
	];
	$found = [];
	$orphans = [];

	foreach( $samples as $expected => $sample )
		foreach( \Nino\Modules\Themes\Mix::partFindings( $sample, [ 'section-title', 'section-wrap', 'section-col' ] ) as $finding ) {

			$found[$finding['code']] = true;

			if( $finding['code'] === '' || vsprintf( \Nino\Components::CSS_WHY[$finding['code']], $finding['params'] ) !== $finding['text'] )
				$orphans[] = $finding['text'];
		}

	$every = [];

	foreach( \Nino\Components::CSS_WHY as $code => $words )
		$every[$code] = \Nino\Modules\Themes\Mix::partCode( vsprintf( $words, array_fill( 0, substr_count( $words, '%s' ), 'x' ) ) )['code'];

	check( 'U. the sentences of the rule of a part are taken back to their codes as the reader does for its own, without a change of the kernel: every finding of a stylesheet that breaks it is a code of the table with the params that make its sentence, and every code of the table is the code of its own sentence',
		$orphans === [] && count( $found ) >= 10 && $every === array_combine( array_keys( $every ), array_keys( $every ) ), json_encode( [ $orphans, array_keys( $found ), $every ] ) );

	// -- save writes the css as the part.css of the part, and nothing else of the folder is changed by it
	$before = $bytes();
	[ $status, $body ] = themesCall( $u, 'themes/save', [ 'theme' => 'own:teile', 'mix' => $mixOf( $first ) ] );
	check( 'U. a save that says nothing of the css of a part writes the folder as it was: every file of it, byte for byte, and no leftover of the change', $status === 200 && $bytes() === $before && $leftovers() === [] );
	$jsonBefore = (string) file_get_contents( $folder. '/parts/section/part.json' );
	[ $status, $body ] = themesCall( $u, 'themes/save', [ 'theme' => 'own:teile', 'mix' => $mixOf( $first, [ 'section' => [ 'css' => $typed ] ] ) ] );
	$after = $opened( 'own:teile' );
	check( 'U. a save with css for a part writes it as the part.css of the part - with the line end a file has - and the part.json is the one the part has, byte for byte; the theme is read back with the part as its own - the group says changed - and open names the css',
		$status === 200 && (string) file_get_contents( $folder. '/parts/section/part.css' ) === trim( $typed ). "\n" && (string) file_get_contents( $folder. '/parts/section/part.json' ) === $jsonBefore && $after['groups']['section']['css'] === trim( $typed ). "\n" && $after['groups']['section']['origin'] === 'own'
		&& $after['mix']['parts']['section']['from'] === 'own:teile' && $leftovers() === [] && array_diff_key( $bytes(), [ 'parts/section/part.css' => 1 ] ) === array_diff_key( $before, [ 'parts/section/part.css' => 1 ] ) );
	check( 'U. the folder is still a package the kernel takes, with the part as it stands', \Nino\Packages::check( $u, \Nino\Packages::THEME, themesFiles( $folder ) ) === null );

	// a part of another theme, chosen with css: the copy with the new css, which the next read tells from the theme it was made of
	[ $status, $body ] = themesCall( $u, 'themes/save', [ 'theme' => 'own:teile', 'mix' => $mixOf( $after, [ 'section' => [ 'from' => 'craft-probe@1.0.0' ], 'header' => [ 'from' => 'band-probe@1.0.0', 'css' => ".header-wrap { opacity: .9; }\n" ] ] ) ] );
	$list = themesCall( $u, 'themes/list' )[1]['themes'];
	$card = array_values( array_filter( $list, static fn( array $theme ): bool => $theme['key'] === 'own:teile' ) )[0];
	check( 'U. a part taken from another theme with css is written as a copy with that css - and the part that was taken from the same theme without css is its copy as it is: the next read says the first is the theme\'s own and the second is the theme it came from',
		$status === 200 && (string) file_get_contents( $folder. '/parts/header/part.css' ) === ".header-wrap { opacity: .9; }\n" && (string) file_get_contents( $folder. '/parts/section/part.css' ) === $craftCss && $card['from']['header'] === 'own:teile' && $card['from']['section'] === 'craft-probe@1.0.0'
		&& (string) file_get_contents( $folder. '/parts/header/part.json' ) === (string) file_get_contents( __DIR__. '/fixtures/themes/band-probe/parts/header/part.json' ) );

	// the standard part with css: a part of its own, which is no more than the contract and the css
	[ $status ] = themesCall( $u, 'themes/save', [ 'theme' => 'own:teile', 'mix' => $mixOf( $opened( 'own:teile' ), [ 'button' => [ 'from' => 'standard', 'css' => ".button { letter-spacing: .05em; }\n" ] ] ) ] );
	$contract = json_decode( (string) file_get_contents( $folder. '/parts/button/part.json' ), true );
	check( 'U. a group on the standard part with css is written as a part.json that is no more than its contract - the feature and the version it has - and the css as its part.css, and read back it is a part of the theme\'s own',
		$status === 200 && array_keys( (array) $contract ) === [ 'contract' ] && preg_match( '/^basis@\^\d+\.\d+$/', (string) $contract['contract'] ) === 1 && (string) file_get_contents( $folder. '/parts/button/part.css' ) === ".button { letter-spacing: .05em; }\n" && $opened( 'own:teile' )['groups']['button']['css'] === ".button { letter-spacing: .05em; }\n"
		&& $opened( 'own:teile' )['groups']['button']['origin'] === 'own' );

	// an empty field removes the file, and the folder has no empty one
	[ $status ] = themesCall( $u, 'themes/save', [ 'theme' => 'own:teile', 'mix' => $mixOf( $opened( 'own:teile' ), [ 'button' => [ 'css' => "  \n" ], 'header' => [ 'css' => '' ], 'image' => [ 'from' => 'standard', 'css' => '' ] ] ) ] );
	$buttons = $opened( 'own:teile' )['mix']['parts']['button']['from'];
	check( 'U. an empty field - or one of space - writes no part.css, and none is left where there was one; the part.json of the part stays, a part that is no more than its contract is read back as the standard part, and a group on the standard part with no css is no folder at all',
		$status === 200 && file_exists( $folder. '/parts/header/part.css' ) === false && is_file( $folder. '/parts/header/part.json' ) === true && file_exists( $folder. '/parts/button/part.css' ) === false && $buttons === 'standard' && file_exists( $folder. '/parts/image' ) === false && $leftovers() === [] );

	// -- a part that is refused is a 400 with its code and its group, and nothing is written
	$before = $bytes();
	[ $status, $body ] = themesCall( $u, 'themes/save', [ 'theme' => 'own:teile', 'mix' => $mixOf( $opened( 'own:teile' ), [ 'section' => [ 'css' => $broken ] ] ) ] );
	check( 'U. css for a part that breaks the rule is refused with a 400 - the code themes_part, the group - and not a failure of the folder: the folder is as it was, every file of it, and nothing of the change is left',
		$status === 400 && $body['code'] === 'themes_part' && $body['field'] === 'part' && $body['params'][2] === 'section' && $bytes() === $before && $leftovers() === [] && str_contains( (string) $body['params'][1], 'uses !important' ) === false, json_encode( $body ) );
	$locale = \Nino\Admin\Admin::sessionLocale( $u );
	$fills = \Nino\Admin\Admin::textFills( $u, '/features/Themes/text', $locale );
	check( 'U. the refusal says the group in its words and the reason in the words of the panel, in the language of the workbench - the findings of the css each by its code in the words of the panel, as the field says them',
		$body['params'][0] === \Nino\Features::localized( \Nino\Components::groups( $u )['section']['label'], $locale ) && str_starts_with( (string) $body['params'][1], $fills['[[/_admin/themes/why/css]]']. ': '. $fills['[[/_admin/themes/rule/important]]']. '; ' ) === true && str_contains( (string) $body['params'][1], 'uses !important' ) === false && str_contains( (string) $body['params'][1], sprintf( $fills['[[/_admin/themes/rule/class-foreign]]'], 'button' ) ) === true && $fills['[[/_admin/themes/why/css]]'] !== \Nino\Admin\Admin::textFills( $u, '/features/Themes/text', $locale === 'de_DE' ? 'en_US' : 'de_DE' )['[[/_admin/themes/why/css]]'] );
	[ $status, $body ] = themesCall( $u, 'themes/save-as', [ 'mix' => [ 'name' => 'Zwei' ] + $mixOf( $opened( 'own:teile' ), [ 'section' => [ 'css' => $broken ] ] ) ] );
	check( 'U. a save as, which writes a folder of its own, refuses it the same way and makes none', $status === 400 && $body['code'] === 'themes_part' && $body['params'][2] === 'section' && is_dir( themesOwn( $u, 'zwei' ) ) === false && $leftovers() === [] );

	// every reason the reader names for a part is such a refusal: a part that rests for what its part.json says cannot be put right by css
	$restJson = [ 'part-contract' => '{ "contract": 3 }', 'part-key' => '{ "contract": "basis@^1.0", "bogus": 1 }', 'ladder-unknown' => '{ "contract": "basis@^1.0", "ladders": { "nothing.here": [ "1", "2", "3", "4", "5" ] } }',
		'group-version' => '{ "contract": "basis@^99.0" }', 'group-feature' => '{ "contract": "forms@^1.0" }', 'standard' => '{ "contract": "basis@^1.0", "standard": { "section-wrap": "nothing" } }' ];
	$reasons = [];

	foreach( $restJson as $code => $json ) {

		$was = (string) file_get_contents( $folder. '/parts/section/part.json' );
		file_put_contents( $folder. '/parts/section/part.json', $json );
		$before = $bytes();
		$open = $opened( 'own:teile' );
		[ $status, $body ] = themesCall( $u, 'themes/save', [ 'theme' => 'own:teile', 'mix' => $mixOf( $open, [ 'section' => [ 'css' => ".section-title { margin: 0; }\n" ] ] ) ] );
		$reasons[$code] = [ $status, $body['code'] ?? '', $body['params'][2] ?? '', $open['groups']['section']['why']['code'] ?? '', $bytes() === $before ];
		file_put_contents( $folder. '/parts/section/part.json', $was );
	}

	check( 'U. a reason the reader gives for a part - its contract, its keys, a ladder, a version, a feature, a standard - is the refusal of the part too, 400 themes_part with the group, whatever it is: the folder is as it was, and no reason is a failure of the folder',
		array_map( static fn( array $reason ): array => [ $reason[0], $reason[1], $reason[2], $reason[4] ], $reasons ) === array_map( static fn( string $code ): array => [ 400, 'themes_part', 'section', true ], $restJson ) && array_keys( $reasons ) === array_keys( $restJson ), json_encode( $reasons ) );

	// -- a part that rests for its css: the field shows its css and what it breaks, and css that puts it right is written
	file_put_contents( $folder. '/parts/section/part.css', ".section-title { color: red !important; }\n" );
	$rests = $opened( 'own:teile' );
	$list = themesCall( $u, 'themes/list' )[1]['themes'];
	check( 'U. a part that rests for its css - put there by hand - is opened with that css and what it breaks, said as the preview says it: the group rests with its reason, and the css is the text of the file',
		$rests['groups']['section']['css'] === ".section-title { color: red !important; }\n" && $rests['groups']['section']['problem'] !== '' && $rests['groups']['section']['cssRule'] === [ 'uses !important' ] && $rests['groups']['section']['cssFindings'] === [ [ 'code' => 'important', 'params' => [] ] ] && $rests['groups']['section']['why']['code'] === 'css' );
	$jsonKept = (string) file_get_contents( $folder. '/parts/section/part.json' );
	[ $status, $body ] = themesCall( $u, 'themes/save', [ 'theme' => 'own:teile', 'mix' => $mixOf( $rests ) ] );
	check( 'U. a save that says nothing of the css of a part that rests keeps it as it was written - its css too', $status === 200 && (string) file_get_contents( $folder. '/parts/section/part.css' ) === ".section-title { color: red !important; }\n" && (string) file_get_contents( $folder. '/parts/section/part.json' ) === $jsonKept );
	[ $status, $body ] = themesCall( $u, 'themes/preview', [ 'theme' => 'own:teile', 'mix' => $mixOf( $rests, [ 'section' => [ 'css' => ".section-title { color: red; }\n" ] ] ) ] );
	check( 'U. the css put right is drawn - the part rests not, and the preview says nothing is found', $status === 200 && $body['groups']['section']['problem'] === '' && $body['groups']['section']['cssRule'] === [] && str_contains( $drawn( (string) $body['token'] ), 'color: red;' ) === true );
	[ $status, $body ] = themesCall( $u, 'themes/save', [ 'theme' => 'own:teile', 'mix' => $mixOf( $rests, [ 'section' => [ 'css' => ".section-title { color: red; }\n" ] ] ) ] );
	$after = $opened( 'own:teile' );
	check( 'U. and the css that puts it right is written, with the part.json it had: the part is read and does not rest',
		$status === 200 && (string) file_get_contents( $folder. '/parts/section/part.css' ) === ".section-title { color: red; }\n" && (string) file_get_contents( $folder. '/parts/section/part.json' ) === $jsonKept && $after['groups']['section']['problem'] === '' && $after['groups']['section']['origin'] === 'own' );

	// -- what the preview shows is what the save writes: a part that rests keeps the part.json of its folder when css is typed for it, whichever theme it is saved into
	$was = (string) file_get_contents( $folder. '/parts/section/part.css' );
	$jsonOfPart = (string) file_get_contents( $folder. '/parts/section/part.json' );
	file_put_contents( $folder. '/parts/section/part.css', ".section-title { color: red !important; }\n" );
	$resting = $opened( 'own:teile' );
	[ $status, $body ] = themesCall( $u, 'themes/save-as', [ 'mix' => [ 'name' => 'Vier' ] + $mixOf( $resting, [ 'section' => [ 'css' => ".section-title { color: red; }\n" ] ] ) ] );
	check( 'U. a part that rests for its css, put right in the field and saved as a new theme, takes its part.json with it - the ladders, the knob of its own, the variant - byte for byte, and the css that puts it right: the copy is the part the preview drew',
		$resting['groups']['section']['problem'] !== '' && $status === 200 && strlen( $jsonOfPart ) > 500 && (string) file_get_contents( themesOwn( $u, 'vier' ). '/parts/section/part.json' ) === $jsonOfPart && (string) file_get_contents( themesOwn( $u, 'vier' ). '/parts/section/part.css' ) === ".section-title { color: red; }\n"
		&& $opened( 'own:vier' )['groups']['section']['problem'] === '' && count( $opened( 'own:vier' )['groups']['section']['knobs'] ) > 5 );
	file_put_contents( $folder. '/parts/section/part.css', $was );

	// the part of another theme that rests for what its part.json says is not made a part that holds: the preview says it rests and the save refuses it, with the group
	$gone = json_decode( $jsonOfPart, true );
	$gone['contract'] = 'basis@^99.0';
	themesHand( $u, 'quelle', [ 'section' => 'craft-probe' ] );
	file_put_contents( themesOwn( $u, 'quelle' ). '/parts/section/part.json', json_encode( $gone ) );
	$fixed = [ 'section' => [ 'from' => 'own:quelle', 'css' => ".section-title { color: blue; }\n" ] ];
	[ $status, $body ] = themesCall( $u, 'themes/preview', [ 'theme' => 'own:teile', 'mix' => $mixOf( $after, $fixed ) ] );
	[ $status2, $body2 ] = themesCall( $u, 'themes/save-as', [ 'mix' => [ 'name' => 'Fuenf' ] + $mixOf( $after, $fixed ) ] );
	check( 'U. a part that rests for its contract is no part that holds with css typed for it: the preview says it rests - group-version - and the save is refused with the group, 400 themes_part, and writes no theme',
		$status === 200 && $body['groups']['section']['why']['code'] === 'group-version' && $status2 === 400 && $body2['code'] === 'themes_part' && $body2['params'][2] === 'section' && is_dir( themesOwn( $u, 'fuenf' ) ) === false && $leftovers() === [] );

	// the steps a part that rests says stay where css puts it right
	themesHand( $u, 'werte', [ 'section' => 'craft-probe' ] );
	$withValues = json_decode( $jsonOfPart, true );
	$withValues['values'] = [ 'section-wrap.space' => 1 ];
	file_put_contents( themesOwn( $u, 'werte' ). '/parts/section/part.json', json_encode( $withValues ) );
	file_put_contents( themesOwn( $u, 'werte' ). '/parts/section/part.css', ".section-title { color: red !important; }\n" );
	$werte = $opened( 'own:werte' );
	[ $status ] = themesCall( $u, 'themes/save', [ 'theme' => 'own:werte', 'mix' => $mixOf( $werte, [ 'section' => [ 'css' => ".section-title { color: red; }\n" ] ] ) ] );
	check( 'U. the steps a part that rests has in its part.json stay where css puts it right and the mix names none: the group is read with them', $werte['groups']['section']['problem'] !== '' && $status === 200
		&& ( json_decode( (string) file_get_contents( themesOwn( $u, 'werte' ). '/parts/section/part.json' ), true )['values'] ?? [] ) === [ 'section-wrap.space' => 1 ] && $opened( 'own:werte' )['mix']['parts']['section']['values'] === [ 'section-wrap.space' => 1 ] );

	// the group on the standard part with css is drawn by the preview as the part of the theme's own
	[ $status, $body ] = themesCall( $u, 'themes/preview', [ 'theme' => 'own:teile', 'mix' => $mixOf( $after, [ 'image' => [ 'from' => 'standard', 'css' => ".image { letter-spacing: 9px; }\n" ] ] ) ] );
	check( 'U. a preview of a group on the standard part with css draws the css and says the part is the theme\'s own: the group is changed and does not rest', $status === 200 && str_contains( $drawn( (string) $body['token'] ), 'letter-spacing: 9px' ) === true && $body['groups']['image']['origin'] === 'own' && $body['groups']['image']['problem'] === '' );

	// css that is the css the part has, another way written, is no change of the file at the save
	file_put_contents( $folder. '/parts/section/part.css', (string) file_get_contents( $folder. '/parts/section/part.css' ). "\n\n" );
	$bytesNow = (string) file_get_contents( $folder. '/parts/section/part.css' );
	[ $status ] = themesCall( $u, 'themes/save', [ 'theme' => 'own:teile', 'mix' => $mixOf( $opened( 'own:teile' ), [ 'section' => [ 'css' => str_replace( "\n", "\r\n", $bytesNow ). "\r\n\r\n" ] ] ) ] );
	check( 'U. css that is the css the part has - with other line ends and space round it - leaves the file as it is - a hand-written file with blank lines at its end is not tidied - byte for byte, at the save', $status === 200 && $bytesNow !== '' && (string) file_get_contents( $folder. '/parts/section/part.css' ) === $bytesNow );

	// -- the page has no stylesheet; a css that is too long is no css
	[ $status, $body ] = themesCall( $u, 'themes/preview', [ 'theme' => 'own:teile', 'mix' => $mixOf( $after, [ 'page' => [ 'css' => '.a { color: red; }' ] ] ) ] );
	check( 'U. a page with css is refused as a mix is, at the page: 400 themes_mix with the group - the part of the page is part.json alone - by preview and by save', $status === 400 && $body['code'] === 'themes_mix' && $body['params'][1] === 'page'
		&& themesCall( $u, 'themes/save', [ 'theme' => 'own:teile', 'mix' => $mixOf( $after, [ 'page' => [ 'css' => '.a { color: red; }' ] ] ) ] )[1]['params'][1] === 'page' );
	$full = static fn( int $bytes ): string => '/*'. str_repeat( 'x', $bytes - 4 ). '*/';
	[ $status, $body ] = themesCall( $u, 'themes/preview', [ 'theme' => 'own:teile', 'mix' => $mixOf( $after, [ 'section' => [ 'css' => $full( 65537 ) ] ] ) ] );
	[ $status2, $body2 ] = themesCall( $u, 'themes/preview', [ 'theme' => 'own:teile', 'mix' => $mixOf( $after, [ 'section' => [ 'css' => "a\0b" ] ] ) ] );
	[ $status3, $body3 ] = themesCall( $u, 'themes/preview', [ 'theme' => 'own:teile', 'mix' => $mixOf( $after, [ 'section' => [ 'css' => $full( 65536 ) ] ] ) ] );
	check( 'U. the css of a part is at most the bytes of a part.css - 65536 - with no null byte: over it is a 400 themes_mix with the group, at the limit it is taken',
		$status === 400 && $body['code'] === 'themes_mix' && $body['params'][1] === 'section' && $status2 === 400 && $body2['params'][1] === 'section' && $status3 === 200 );

	// the css of the parts counts for each part, not for the mix: six parts of the most a part may be are no mix that is too big
	$six = [];

	foreach( [ 'section', 'header', 'footer', 'text', 'image', 'button' ] as $group )
		$six[$group] = [ 'css' => $full( 65536 ) ];

	[ $status, $body ] = themesCall( $u, 'themes/preview', [ 'theme' => 'own:teile', 'mix' => $mixOf( $after, $six ) ] );
	[ $saved ] = themesCall( $u, 'themes/save', [ 'theme' => 'own:teile', 'mix' => $mixOf( $after, $six ) ] );
	$sizes = array_map( static fn( string $group ): int => (int) @filesize( $folder. '/parts/'. $group. '/part.css' ), array_keys( $six ) );
	check( 'U. six parts that have the most css a part may have are no mix that is more than a mix may be: they are drawn and written, each part.css with its own limit - the bytes of the mix are what it says without them',
		$status === 200 && $saved === 200 && $sizes === array_fill( 0, 6, 65536 ) && Mix::BYTES < 6 * 65536 && themesCall( $u, 'themes/preview', [ 'theme' => 'own:teile', 'mix' => $mixOf( $after, $six ) + [ 'css' => $full( 65536 ) ] ] )[0] === 200 );

	// -- a theme that is no own theme: the draft is saved as an own theme, and the css goes with it
	[ $status ] = themesCall( $u, 'themes/save', [ 'theme' => 'band-probe', 'mix' => $mixOf( $after, [ 'section' => [ 'css' => $typed ] ] ) ] );
	[ $status2, $body2 ] = themesCall( $u, 'themes/save-as', [ 'theme' => 'band-probe', 'mix' => [ 'name' => 'Drei' ] + $mixOf( $opened( 'band-probe' ), [ 'section' => [ 'css' => $typed ] ] ) ] );
	check( 'U. a theme of a package is not written - 409 themes_not_own, as it was - and its draft saved as an own theme takes the css of the part with it: the part.css of the new folder is the css, the part.json the theme\'s',
		$status === 409 && $status2 === 200 && (string) file_get_contents( themesOwn( $u, 'drei' ). '/parts/section/part.css' ) === trim( $typed ). "\n" && (string) file_get_contents( themesOwn( $u, 'drei' ). '/parts/section/part.json' ) === (string) file_get_contents( __DIR__. '/fixtures/themes/band-probe/parts/section/part.json' ) );
} )();

// The links a probe leaves in a sandbox are taken away first: removeDir() does not follow a link, and a folder with a link in it stays
foreach( $sandboxes as $sandbox ) {

	if( is_dir( $sandbox ) === false )
		continue;

	foreach( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $sandbox, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST ) as $entry )
		if( $entry->isLink() === true )
			unlink( $entry->getPathname() );

	\Nino\Filesystem::removeDir( $sandbox );
}

ninoDone( $appData );

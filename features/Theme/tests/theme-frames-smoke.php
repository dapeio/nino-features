<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-frames-smoke.php	Contract test for the header and the footer of the website that the working theme builds: the templates and the map the build writes, the forms of the blocks,
 *													the words, the texts, what is foreign and stays, what the takeover of a foreign frame does, the change of the theme and the way back, the answer of the hook
 *													of the frames and the words of the pages that are unmet
 *
 *													A. the build: a template for the standard form and for each form of the blocks of the category, the hidden ones too; the map; the texts
 *													B. a change of a form changes the template; the texts of the panel stay where the form of the block did not change them
 *													C. what is foreign stays: a template of a word that is not the build's, a standard frame that the build did not write, until it is taken over
 *													D. the takeover: the activation of a theme that names a side replaces the foreign frame and makes a backup of the kernel first
 *													E. another theme brings its own header and the files of the last one are gone; the way back brings the old one
 *													F. a block that is not there: an empty frame and the report says it
 *													G. the hook of the frames and the unmet words
 *													H. the pages: the website shows the header after each change, no page of the cache is stale, and the word none stays empty
 *													I. the takeover by a restore, and the maintenance mode
 *													J. the way back brings the header of the project
 *													K. a state that holds no frame leaves the header and the footer of the project in place; a header of more than 16 KiB is held and laid
 *													L. a footer whose standard form rests on a feature that is off: the first form of the side that draws stands for it, and its texts come back with the feature
 *													M. a form that a page names by its word and that rests on a feature that is off keeps its word and its texts: no other form takes the word, a text a person writes while it rests stays,
 *														a change of the theme and a template of the project with the word are heard, a state put back while it rests gives it the texts of the state, and the hold passes a map that is rewritten;
 *														a state saved while it rests holds its texts, where the theme did not change the form, and a text written into its text file while it rests stands over the one of the hold
 *
 *	Usage: php features/Theme/tests/theme-frames-smoke.php
 *				 NINO_ROOT=../nino php features/Theme/tests/theme-frames-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );

/** Copy a folder with everything in it */
function ftCopy( string $from, string $to ): void {

	mkdir( $to, 0755, true );

	foreach( (array) scandir( $from ) as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $from. '/'. $name ) === true ? ftCopy( $from. '/'. $name, $to. '/'. $name ) : copy( $from. '/'. $name, $to. '/'. $name );
}

/** Remove a folder this test made */
function ftRemove( string $dir ): void {

	foreach( is_dir( $dir ) === true ? (array) scandir( $dir ) : [] as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $dir. '/'. $name ) === true && is_link( $dir. '/'. $name ) === false ? ftRemove( $dir. '/'. $name ) : unlink( $dir. '/'. $name );

	@rmdir( $dir );
}

$features = sys_get_temp_dir(). '/nino-theme-frames-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static fn() => ftRemove( $features ) );

// Hello brings a component a footer calls, and the feature is switched off and on in L
foreach( [ 'Basis', 'Design', 'Theme', 'Hello' ] as $name )
	ftCopy( dirname( __DIR__, 2 ). '/'. $name, $features. '/'. $name );

ftRemove( $features. '/Theme/tests' );
// This test makes its own themes; the start theme is the business of the unit
ftRemove( $features. '/Theme/install' );

defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

use Nino\Modules\Theme;
use Nino\Modules\Theme\Compiler;

$json = static fn( array $data ): string => json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n";
$words = static fn( string $de, string $en ): array => [ 'de_DE' => $de, 'en_US' => $en ];

/** A header the way a block writes it, told apart by a sticky bar ('s' is the plain one) */
function ftHeader( string $size = 's' ): string {
	return "[header-wrap id=\"header\"". ( $size === 's' ? '' : ' sticky' ). "]\n\t[header-logo]\n\t[header-nav]\n\t[header-actions]\n\t\t[button ~button href=\"~link\" size=\"s\"]\n\t[/header-actions]\n[/header-wrap]\n";
}

/** A header of one logo only */
function ftSlim(): string {
	return "[header-wrap id=\"header\"]\n\t[header-logo]\n[/header-wrap]\n";
}

/** A footer */
function ftFooter(): string {
	return "[footer-wrap id=\"footer\"]\n\t[footer-col size=\"100\"]\n\t\t[footer-nav]\n\t[/footer-col]\n\t[footer-legal]\n[/footer-wrap]\n";
}

/**
 *	The files of a theme with a header block (with a slim and a hidden form) and a footer block
 *
 *	@param		string		$key
 *	@param		string		$size					Tells one header from another
 *	@param		array 		$named				What theme.json names under frames
 *	@param		string		$head					The block of the header
 *	@param		string		$button				The text of the button
 *
 *	@return 	array
 */
function ftTheme( string $key, string $size = 's', array $named = [ 'header' => 'ft-head', 'footer' => 'ft-foot' ], string $head = 'ft-head', string $button = 'Kontakt' ): array {

	global $json, $words;

	$files = [
		'theme.json'	=> $json( [ 'key' => $key, 'version' => '1.0.0', 'name' => $words( 'Probe '. $key, 'Probe '. $key ), 'description' => $words( 'Zum Prüfen.', 'To test.' ), 'license' => 'MIT', 'frames' => $named ] ),
		'blocks/'. $head. '/block.json'	=> $json( [ 'name' => $words( 'Kopf', 'Head' ), 'description' => $words( 'Ein Kopf.', 'A head.' ), 'category' => 'header', 'rank' => 10, 'images' => [],
			'label' => $words( 'Voll', 'Full' ), 'variants' => [ 'slim' => [ 'label' => $words( 'Schlank', 'Slim' ) ], 'secret' => [ 'label' => $words( 'Geheim', 'Secret' ), 'hidden' => true ], 'x' => [ 'label' => $words( 'X', 'X' ) ] ] ] ),
		'blocks/'. $head. '/block.tpl'	=> ftHeader( $size ),
		'blocks/'. $head. '/variants/slim.tpl'	=> ftSlim(),
		'blocks/'. $head. '/variants/secret.tpl'	=> ftSlim(),
		'blocks/'. $head. '/variants/x.tpl'	=> ftSlim(),
		'blocks/'. $head. '/text/de_DE.json'	=> $json( [ 'button' => $button, 'link' => 'page:/' ] ),
		'blocks/'. $head. '/text/en_US.json'	=> $json( [ 'button' => $button. ' EN', 'link' => 'page:/' ] ),
	];

	if( $head === 'ft-head' )
		$files += [
			'blocks/ft-foot/block.json'	=> $json( [ 'name' => $words( 'Fuß', 'Foot' ), 'description' => $words( 'Ein Fuß.', 'A foot.' ), 'category' => 'footer', 'rank' => 10, 'images' => [] ] ),
			'blocks/ft-foot/block.tpl'	=> ftFooter(),
			'blocks/ft-foot/text/de_DE.json'	=> '[]'. "\n",
			'blocks/ft-foot/text/en_US.json'	=> '[]'. "\n",
		];

	return $files;
}

/** Put a theme into the own themes of the project, as a folder */
function ftOwn( string $private, string $key, array $files ): void {

	foreach( $files as $path => $bytes ) {
		@mkdir( dirname( $private. '/data/theme/own/'. $key. '/'. $path ), 0755, true );
		file_put_contents( $private. '/data/theme/own/'. $key. '/'. $path, $bytes );
	}
}

/** The next request: the register is read anew and the modules start */
function ftRestart( array &$appData ): void {

	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Features::registerParts( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
}

/** The next request from nothing, as ftVisit() starts it: the register of the components is read afresh, so a feature switched off or on counts (ftRestart() keeps the register it had) */
function ftFresh( string $sandbox ): array {

	$_SESSION = [];
	$appData = [ './nino/uid' => $sandbox ];
	\Nino\AppData::prepare( $appData );
	$appData['./nino/filesystem/path']				= $sandbox;
	$appData['./nino/filesystem/configpath']	= $sandbox. '/private';
	$appData['./nino/filesystem/contentpath']	= $sandbox. '/private';
	$appData['./nino/filesystem/publicpath']	= $sandbox. '/public';
	$appData['./nino/test/sandbox']						= $sandbox;
	\Nino\Filesystem::init( $appData );
	\Nino\AppData::init( $appData );
	$appData['/nino/dir'] = '';
	\Nino\Locales::init( $appData );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );

	return $appData;
}

/** A footer that shows the text title of its block and calls nothing of a feature */
function ftPlain(): string {
	return "[footer-wrap id=\"footer\"]\n\t[footer-col size=\"100\"]\n\t\t[text ~title]\n\t[/footer-col]\n\t[footer-legal]\n[/footer-wrap]\n";
}

/**
 *	The files to write for a theme whose footer ft-foot has the standard form block.tpl, which calls [hello], a hidden form secret and - with $plain - a form plain that calls nothing of a feature;
 *	with $alt a second footer ft-alt of a later rank, whose block.tpl shows its own text title and calls [hello] where $altRests, with a hidden form quiet that calls nothing
 *
 *	@param		bool			$plain
 *	@param		bool			$alt
 *	@param		bool			$altRests
 *	@param		string		$title				The German text title of ft-foot, which block.tpl and plain show
 *	@param		string		$named				The footer theme.json names
 *
 *	@return 	array
 */
function ftRest( bool $plain = true, bool $alt = true, bool $altRests = false, string $title = 'Titel des Blocks', string $named = 'ft-foot' ): array {

	global $json, $words;

	$hello = "[footer-wrap id=\"footer\"]\n\t[footer-col size=\"100\"]\n\t\t[hello]\n\t\t[text ~title]\n\t[/footer-col]\n\t[footer-legal]\n[/footer-wrap]\n";
	$variants = [ 'secret' => [ 'label' => $words( 'Geheim', 'Secret' ), 'hidden' => true ] ] + ( $plain === true ? [ 'plain' => [ 'label' => $words( 'Schlicht', 'Plain' ) ] ] : [] );
	$files = ftTheme( 'ft-rest', 's', [ 'header' => 'ft-head', 'footer' => $named ] );
	$files['blocks/ft-foot/block.json'] = $json( [ 'name' => $words( 'Fuß', 'Foot' ), 'description' => $words( 'Ein Fuß.', 'A foot.' ), 'category' => 'footer', 'rank' => 10, 'images' => [], 'label' => $words( 'Gruß', 'Hello' ), 'variants' => $variants ] );
	$files['blocks/ft-foot/block.tpl'] = $hello;
	$files['blocks/ft-foot/variants/secret.tpl'] = ftFooter();
	$files['blocks/ft-foot/text/de_DE.json'] = $json( [ 'title' => $title ] );
	$files['blocks/ft-foot/text/en_US.json'] = $json( [ 'title' => 'Block title' ] );

	// Without $plain the form goes from the working theme, where an earlier write put it
	$files['blocks/ft-foot/variants/plain.tpl'] = $plain === true ? ftPlain() : null;

	if( $alt === true )
		$files += [
			'blocks/ft-alt/block.json'	=> $json( [ 'name' => $words( 'Anderer Fuß', 'Other foot' ), 'description' => $words( 'Ein Fuß.', 'A foot.' ), 'category' => 'footer', 'rank' => 20, 'images' => [], 'label' => $words( 'Voll', 'Full' ),
				'variants' => [ 'quiet' => [ 'label' => $words( 'Still', 'Quiet' ), 'hidden' => true ] ] ] ),
			'blocks/ft-alt/block.tpl'	=> $altRests === true ? $hello : ftPlain(),
			'blocks/ft-alt/variants/quiet.tpl'	=> ftFooter(),
			'blocks/ft-alt/text/de_DE.json'	=> $json( [ 'title' => 'Anderer Titel' ] ),
			'blocks/ft-alt/text/en_US.json'	=> $json( [ 'title' => 'Other title' ] ),
		];

	return $files;
}

/**
 *	The files of a theme whose footer ft-foot draws without a feature (block.tpl) and has a form greet that calls [hello], and whose second footer ft-alt calls [hello] in block.tpl: the words
 *	of the two forms that rest while Hello is off are ft-foot-greet (a form that is not the standard form of its block) and ft-alt
 *
 *	@param		string		$alt					The German text title of ft-alt
 *	@param		string		$greet				The German text title of ft-foot
 *	@param		bool			$new					Whether a third footer ft-foot-greet, whose key is the word of the form greet, is there
 *	@param		string		$newTitle			The German text title of that footer
 *
 *	@return 	array
 */
function ftWords( string $alt = 'Anderer Titel', string $greet = 'Titel des Blocks', bool $new = false, string $newTitle = 'Neuer Block' ): array {

	global $json, $words;

	$hello = "[footer-wrap id=\"footer\"]\n\t[footer-col size=\"100\"]\n\t\t[hello]\n\t\t[text ~title]\n\t[/footer-col]\n\t[footer-legal]\n[/footer-wrap]\n";
	$files = ftRest( true, true, true );
	$files['blocks/ft-foot/block.json'] = $json( [ 'name' => $words( 'Fuß', 'Foot' ), 'description' => $words( 'Ein Fuß.', 'A foot.' ), 'category' => 'footer', 'rank' => 10, 'images' => [], 'label' => $words( 'Gruß', 'Hello' ),
		'variants' => [ 'secret' => [ 'label' => $words( 'Geheim', 'Secret' ), 'hidden' => true ], 'plain' => [ 'label' => $words( 'Schlicht', 'Plain' ) ], 'greet' => [ 'label' => $words( 'Grüßen', 'Greet' ) ] ] ] );
	$files['blocks/ft-foot/block.tpl'] = ftPlain();
	$files['blocks/ft-foot/variants/greet.tpl'] = $hello;
	$files['blocks/ft-foot/text/de_DE.json'] = $json( [ 'title' => $greet ] );
	$files['blocks/ft-alt/text/de_DE.json'] = $json( [ 'title' => $alt ] );

	if( $new === true )
		$files += [
			'blocks/ft-foot-greet/block.json'	=> $json( [ 'name' => $words( 'Neu', 'New' ), 'description' => $words( 'Ein Fuß.', 'A foot.' ), 'category' => 'footer', 'rank' => 30, 'images' => [] ] ),
			'blocks/ft-foot-greet/block.tpl'	=> ftPlain(),
			'blocks/ft-foot-greet/text/de_DE.json'	=> $json( [ 'title' => $newTitle ] ),
			'blocks/ft-foot-greet/text/en_US.json'	=> $json( [ 'title' => $newTitle. ' EN' ] ),
		];

	return $files;
}

/** The files below a folder, path => bytes */
function ftTreeOf( string $dir, string $below = '' ): array {

	$found = [];

	foreach( is_dir( $dir. $below ) === true ? (array) scandir( $dir. $below ) : [] as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $dir. $below. '/'. $name ) === true ? $found += ftTreeOf( $dir, $below. '/'. $name ) : $found[$below. '/'. $name] = (string) file_get_contents( $dir. $below. '/'. $name );

	ksort( $found );

	return $found;
}

/** The text of a project in a language */
function ftText( array &$appData, string $locale ): array {
	return (array) \Nino\Filesystem::getFileContent( $appData, '/text/'. $locale. '.php', [] );
}

/** A request of a visitor to the page of this test, the whole way: the body */
function ftVisit( string $sandbox, string $uri ): string {

	$_SESSION = [];
	$appData = [ './nino/uid' => $sandbox ];
	\Nino\AppData::prepare( $appData );
	$appData['./nino/filesystem/path']				= $sandbox;
	$appData['./nino/filesystem/configpath']	= $sandbox. '/private';
	$appData['./nino/filesystem/contentpath']	= $sandbox. '/private';
	$appData['./nino/filesystem/publicpath']	= $sandbox. '/public';
	$appData['./nino/test/sandbox']						= $sandbox;
	\Nino\Filesystem::init( $appData );
	\Nino\AppData::init( $appData );
	$appData['/nino/dir'] = '';
	\Nino\Locales::init( $appData );
	\Nino\Csrf::init( $appData );
	\Nino\Html::init( $appData );
	\Nino\Auth::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	// The sandbox has no kernel module of its own: the shortcodes of the frame are the kernel's
	\Nino\Modules\Template::init( $appData );
	\Nino\Features::registerParts( $appData );
	$appData['./nino/locales/current'] = 'de_DE';
	\Nino\Runtime::setSessionValue( $appData, './nino/csrf/token', str_repeat( 'c', 64 ) );
	$appData['./nino/jstext/nonce'] = str_repeat( 'a', 32 );
	$request = \Nino\request( $appData, [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri, 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'example.com', 'HTTPS' => 'on' ] );


	return (string) ( $request['/nino/http/response']['body'] ?? '' );
}

$appData = ninoSandbox( 'theme-frames' );
$sandbox = ninoSandboxDir( $appData );
$private = $sandbox. '/private';
$templates = $private. '/templates';
$mapFile = $private. '/data/theme/live/frames.php';

ninoUser( $appData, 'dev@example.com' );

foreach( [ 'basis', 'design', 'theme', 'hello' ] as $key )
	\Nino\Features::activate( $appData, $key );

$appData['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] );
ftRestart( $appData );

// The routes of a page that draws the header and the footer, and of a page that draws the word none
@mkdir( $templates, 0755, true );
// The scaffold of a new site, which carries [[header]] and [[footer]] where the frames go
foreach( [ 'html-header.tpl', 'html-footer.tpl' ] as $scaffold )
	copy( $root. '/_admin/install/library/base/templates/'. $scaffold, $templates. '/'. $scaffold );

\Nino\Filesystem::mutate( $appData, '/config.php', static function( array $content ): array {
	$content['/nino/locales/native'] = 'de_DE';
	$content['/nino/http/routes']['GET://ft'] = [ 'uri' => '/ft', 'body' => '[frame /templates/frame-header]<main>FT-PAGE</main>[frame /templates/frame-footer]' ];
	$content['/nino/http/routes']['GET://ft-none'] = [ 'uri' => '/ft-none', 'body' => '[frame /templates/frame-header-none]<main>FT-NONE</main>[frame /templates/frame-footer]' ];
	return $content;
} );

echo "\nA. The build, and what is foreign stays\n";

// A project with a header of its own and a template of a word the build would take: nobody built them
file_put_contents( $templates. '/frame-header.tpl', '<header>Meiner</header>' );
file_put_contents( $templates. '/frame-header-ft-head-x.tpl', '<header>Von Hand X</header>' );

$first = Theme::write( $appData, ftTheme( 'ft-one' ), Theme::stamp( $appData ) );
$map = (array) @include $mapFile;
check( 'the first write of a theme that names a header and a footer: the footer is built from block.tpl of the block, byte for byte, with no problem', $first['problem'] === null && (string) @file_get_contents( $templates. '/frame-footer.tpl' ) === ftFooter() );
check( 'a frame-header.tpl that the project had stays as it is, no kernel backup is made without adoptFrames(), and the map says the standard of the header is not the build\'s', (string) file_get_contents( $templates. '/frame-header.tpl' ) === '<header>Meiner</header>'
	&& ( $map['header']['standard']['own'] ?? null ) === false && in_array( 'frame-header.tpl', $map['files'] ?? [], true ) === false && \Nino\Modules\Theme\Frames::foreign( $appData, Theme::current( $appData )['files'] ) === [ 'header' ] );
check( 'a frame-header-ft-head-x.tpl of the project stays as it is, and the form of the block that would have the word takes the next free one: -2', (string) file_get_contents( $templates. '/frame-header-ft-head-x.tpl' ) === '<header>Von Hand X</header>'
	&& (string) @file_get_contents( $templates. '/frame-header-ft-head-x-2.tpl' ) === ftSlim() && ( $map['header']['words']['ft-head-x-2']['variant'] ?? '' ) === 'x' && in_array( 'frame-header-ft-head-x.tpl', $map['files'], true ) === false );
check( 'every other form of the header block has its template, the hidden form too, from the source of the form - with no mark of block or variant - and the map names its block, its variant and whether it is hidden', (string) @file_get_contents( $templates. '/frame-header-ft-head.tpl' ) === ftHeader()
	&& (string) @file_get_contents( $templates. '/frame-header-ft-head-slim.tpl' ) === ftSlim() && (string) @file_get_contents( $templates. '/frame-header-ft-head-secret.tpl' ) === ftSlim() && (string) @file_get_contents( $templates. '/frame-footer-ft-foot.tpl' ) === ftFooter()
	&& array_diff_key( $map['header']['words']['ft-head-secret'] ?? [], [ 'print' => 1 ] ) === [ 'block' => 'ft-head', 'variant' => 'secret', 'hidden' => true ] && array_diff_key( $map['header']['words']['ft-head-slim'] ?? [], [ 'print' => 1 ] ) === [ 'block' => 'ft-head', 'variant' => 'slim', 'hidden' => false ]
	&& ( $map['footer']['standard'] ?? [] ) === [ 'block' => 'ft-foot', 'variant' => '', 'own' => true ] && in_array( 'frame-header-ft-head-secret.tpl', $map['files'], true ) === true && in_array( 'frame-footer.tpl', $map['files'], true ) === true );
check( 'the texts of the forms are written in both languages from the texts of the block, under the name of the template', ( ftText( $appData, 'de_DE' )['[[/template/frame-header-ft-head-slim/header/button]]'] ?? null ) === null
	&& ( ftText( $appData, 'de_DE' )['[[/template/frame-header-ft-head/header/button]]'] ?? '' ) === 'Kontakt' && ( ftText( $appData, 'en_US' )['[[/template/frame-header-ft-head/header/button]]'] ?? '' ) === 'Kontakt EN' );
$page = ftVisit( $sandbox, '/ft' );
check( 'the page draws the header of the project and the footer of the theme', str_contains( $page, 'Meiner' ) === true && str_contains( $page, 'id="footer"' ) === true && str_contains( $page, 'FT-PAGE' ) === true );

echo "\nB. The takeover\n";

ftOwn( $private, 'ft-two', ftTheme( 'ft-two', 's', [ 'header' => 'ft-two-head', 'footer' => 'ft-foot' ], 'ft-two-head', 'Zwei' ) + array_filter( ftTheme( 'ft-one' ), static fn( string $path ): bool => str_starts_with( $path, 'blocks/ft-foot/' ), ARRAY_FILTER_USE_KEY ) );
$backups = glob( $private. '/.backups/*' ) ?: [];
$activated = Theme::activate( $appData, 'own', 'ft-two', Theme::stamp( $appData ) );
$map = (array) @include $mapFile;
check( 'the activation of a theme that names the header replaces the project\'s header with the one of the block, and says it made a backup of the kernel and that it took the header over', $activated['problem'] === null && $activated['adopted'] === [ 'header' ]
	&& is_string( $activated['backup'] ) === true && $activated['backup'] !== '' && count( glob( $private. '/.backups/*' ) ?: [] ) === count( $backups ) + 1 && (string) file_get_contents( $templates. '/frame-header.tpl' ) === ftHeader()
	&& ( $map['header']['standard']['own'] ?? null ) === true && in_array( 'frame-header.tpl', $map['files'], true ) === true );
check( 'the foreign template of a word stays through the takeover', (string) file_get_contents( $templates. '/frame-header-ft-head-x.tpl' ) === '<header>Von Hand X</header>' );

echo "\nC. Another theme, and the way back\n";

check( 'the files of the header of the last theme are gone, with their texts, and those of the new header are there', is_file( $templates. '/frame-header-ft-head-slim.tpl' ) === false && is_file( $templates. '/frame-header-ft-head-secret.tpl' ) === false
	&& is_file( $templates. '/frame-header-ft-two-head-slim.tpl' ) === true && ( ftText( $appData, 'de_DE' )['[[/template/frame-header-ft-head/header/button]]'] ?? null ) === null && ( ftText( $appData, 'de_DE' )['[[/template/frame-header/header/button]]'] ?? '' ) === 'Zwei' );
check( 'and the foreign file stays', (string) file_get_contents( $templates. '/frame-header-ft-head-x.tpl' ) === '<header>Von Hand X</header>' );
$restored = Theme::restore( $appData, $activated['state'], Theme::stamp( $appData ) );
$map = (array) @include $mapFile;
check( 'a state put back gives back the header the project had when it was saved - its own, which the activation took over - and the forms of the old theme, and no file of the other is left; the header is not the build\'s', $restored['problem'] === null && $restored['adopted'] === [] && (string) file_get_contents( $templates. '/frame-header.tpl' ) === '<header>Meiner</header>'
	&& in_array( 'frame-header.tpl', $map['files'], true ) === false && is_file( $templates. '/frame-header-ft-head-slim.tpl' ) === true && is_file( $templates. '/frame-header-ft-two-head-slim.tpl' ) === false );

echo "\nD. A form changes, a text of the panel stays\n";

// The way back left the header with the project: the sections that follow work on a header the build owns, so it is made the build's here (no backup: the backups of the kernel are few)
\Nino\Modules\Theme\Frames::adopt( $appData, [ 'header' ] );
Theme::build( $appData, true );

\Nino\Filesystem::mutate( $appData, '/text/de_DE.php', static function( array $content ): array {
	$content['[[/template/frame-header/header/button]]'] = 'Von Hand';
	return $content;
} );
$built = Theme::build( $appData, true );
check( 'a build with no change of a form leaves the templates and the text of the panel as they are', $built['problem'] === null && ftText( $appData, 'de_DE' )['[[/template/frame-header/header/button]]'] === 'Von Hand' && (string) file_get_contents( $templates. '/frame-header.tpl' ) === ftHeader() );
// A language that is added in the panel of the languages: the build that follows writes the texts of the new language and leaves those a person changed in the others
[ $langStatus ] = ninoCall( $appData, [ \Nino\Modules\Language\Admin::class, 'apiAddLocale' ], [ 'locale' => 'it_IT' ] );
$built = Theme::build( $appData, true );
check( 'a language added in the panel of the languages: the next build keeps the text a person changed in the panel of the texts, in every language that was there, and writes the texts of the form into the new one', $langStatus === 200 && $built['problem'] === null
	&& ftText( $appData, 'de_DE' )['[[/template/frame-header/header/button]]'] === 'Von Hand' && ( ftText( $appData, 'it_IT' )['[[/template/frame-header/header/button]]'] ?? null ) === 'Kontakt' );
$put = Theme::write( $appData, ftTheme( 'ft-one', 'xl' ), Theme::stamp( $appData ) );
check( 'a form saved with another source changes its template and the templates of its word', $put['problem'] === null && (string) file_get_contents( $templates. '/frame-header.tpl' ) === ftHeader( 'xl' ) && (string) file_get_contents( $templates. '/frame-header-ft-head.tpl' ) === ftHeader( 'xl' )
	&& ftText( $appData, 'de_DE' )['[[/template/frame-header/header/button]]'] === 'Von Hand' );
$page = ftVisit( $sandbox, '/ft' );
check( 'the page a request draws after the change shows the new header (the sandbox has no page cache: this checks the drawn page, not the dropping of a cache)', str_contains( $page, 'sticky' ) === true || preg_match( '/id="header"[^>]*sticky|header--sticky|sticky/', $page ) === 1 );
$put = Theme::write( $appData, ftTheme( 'ft-one', 'xl', [ 'header' => 'ft-head', 'footer' => 'ft-foot' ], 'ft-head', 'Anders' ), Theme::stamp( $appData ) );
check( 'a text of the block that changes is written to the project', $put['problem'] === null && ftText( $appData, 'de_DE' )['[[/template/frame-header/header/button]]'] === 'Anders' );

echo "\nE. The page that chooses none\n";

$none = ftVisit( $sandbox, '/ft-none' );
check( 'a page with the frame none draws no header, whatever the theme has', str_contains( $none, 'FT-NONE' ) === true && str_contains( $none, 'id="header"' ) === false );

echo "\nF. A block that is not there\n";

$hadText = ftText( $appData, 'de_DE' )['[[/template/frame-header/header/button]]'] ?? null;
$put = Theme::write( $appData, [ 'theme.json' => $json( [ 'key' => 'ft-one', 'version' => '1.0.0', 'name' => $words( 'Probe', 'Probe' ), 'description' => $words( 'Zum Prüfen.', 'To test.' ), 'license' => 'MIT', 'frames' => [ 'header' => 'ft-ghost', 'footer' => 'ft-foot' ] ] ) ] + ftTheme( 'ft-one' ), Theme::stamp( $appData ) );
$report = Theme::report( $appData );
check( 'a header the theme names and does not have: the file of the build is empty, and the report says which block is missing', $put['problem'] === null && (string) file_get_contents( $templates. '/frame-header.tpl' ) === '' && ( $report['frames']['missing'] ?? [] ) !== [] );
check( 'and the words of that frame go with it: the text the block had written under frame-header is gone from both languages, where it was there before', $hadText === 'Anders' && ( ftText( $appData, 'de_DE' )['[[/template/frame-header/header/button]]'] ?? null ) === null
	&& ( ftText( $appData, 'en_US' )['[[/template/frame-header/header/button]]'] ?? null ) === null );

$put = Theme::write( $appData, [ 'theme.json' => $json( [ 'key' => 'ft-one', 'version' => '1.0.0', 'name' => $words( 'Probe', 'Probe' ), 'description' => $words( 'Zum Prüfen.', 'To test.' ), 'license' => 'MIT', 'frames' => [ 'header' => 'ft-head' ] ] ) ] + ftTheme( 'ft-one' ), Theme::stamp( $appData ) );
$map = (array) @include $mapFile;
check( 'a theme that names no footer takes the standard footer of the build away with its texts, and keeps the template of every form: the header stays', $put['problem'] === null && is_file( $templates. '/frame-footer.tpl' ) === false && is_file( $templates. '/frame-footer-ft-foot.tpl' ) === true
	&& is_file( $templates. '/frame-header.tpl' ) === true && $map['footer']['standard'] === null && isset( $map['footer']['words']['ft-foot'] ) === true && in_array( 'frame-footer.tpl', $map['files'], true ) === false && ( ftText( $appData, 'de_DE' )['[[/template/frame-footer/footer/legal]]'] ?? null ) === null );

echo "\nG. The hook of the frames and the words that are unmet\n";

Theme::write( $appData, ftTheme( 'ft-one' ), Theme::stamp( $appData ) );
$ask = [];
$answer = \Nino\Callbacks::doCallbacks( $appData, Theme::FRAMES, $ask );
$answer = is_array( $answer ) === true ? $answer : [];
$forms = array_column( (array) ( $answer['header']['forms'] ?? [] ), null, 'word' );
check( 'the hook answers the standard frame and the forms of each side, with "block - form" per language, and tells the hidden ones', ( $answer['header']['standard']['block'] ?? '' ) === 'ft-head' && ( $forms['ft-head-slim']['label']['de_DE'] ?? '' ) === 'Kopf · Schlank'
	&& ( $forms['ft-head-slim']['label']['en_US'] ?? '' ) === 'Head · Slim' && ( $forms['ft-head-secret']['hidden'] ?? null ) === true && ( $answer['footer']['standard']['label']['de_DE'] ?? '' ) === 'Fuß' );
$wordsOn = false;
\Nino\Callbacks::registerCallback( $appData, Theme::USES, static function( array &$appData, mixed &$answer = null ) use ( &$wordsOn ): array {
	return $wordsOn === false ? ( is_array( $answer ) === true ? $answer : [] ) : [ 'blocks' => [], 'looks' => [], 'words' => [ 'header' => [ 'ft-head-slim' => 2, 'nobody' => 3, 'none' => 1 ], 'footer' => [ 'default' => 1 ] ] ];
} );
ftOwn( $private, 'ft-one', ftTheme( 'ft-one' ) );
$wordsOn = true;
$kept = Theme::activate( $appData, 'own', 'ft-one', Theme::stamp( $appData ) );
check( 'a word of a page that the build has no frame for is a row of unmet: the side, the word and the pages - the words that exist, none and default are no row', $kept['problem'] === null && ( $kept['unmet']['words'] ?? [] ) === [ [ 'side' => 'header', 'word' => 'nobody', 'pages' => 3 ] ] );
$told = \Nino\Modules\Theme\Admin::activated( $appData, $kept );
check( 'the panel says the unmet word and the number of them, and where nothing was taken over it has no frames in its answer', ( $told['unmet']['words'] ?? [] ) === [ [ 'side' => 'header', 'word' => 'nobody', 'pages' => 3 ] ] && ( $told['more']['words'] ?? 0 ) === 1 && array_key_exists( 'frames', $told ) === false );
$told = \Nino\Modules\Theme\Admin::activated( $appData, [ 'adopted' => [ 'header' ], 'backup' => '2026-12-01-101500-manual' ] + $kept );
check( 'a takeover is in the answer with its backup', ( $told['frames'] ?? [] ) === [ 'adopted' => [ 'header' ], 'backup' => '2026-12-01-101500-manual' ] );
$wordsOn = false;
$kept = Theme::activate( $appData, 'own', 'ft-one', Theme::stamp( $appData ) );
check( 'where nobody names a word the answer has no words', array_key_exists( 'words', $kept['unmet'] ) === false );

echo "\nH. The standard form, the words and what is left out\n";

// The standard frame is the standard form of the block, not block.tpl
$standardForm = ftTheme( 'ft-one' );
$standardForm['blocks/ft-head/block.json'] = $json( [ 'name' => $words( 'Kopf', 'Head' ), 'description' => $words( 'Ein Kopf.', 'A head.' ), 'category' => 'header', 'rank' => 10, 'images' => [], 'standard' => 'slim', 'label' => $words( 'Voll', 'Full' ),
	'variants' => [ 'slim' => [ 'label' => $words( 'Schlank', 'Slim' ) ], 'secret' => [ 'label' => $words( 'Geheim', 'Secret' ), 'hidden' => true ], 'x' => [ 'label' => $words( 'X', 'X' ) ] ] ] );
$put = Theme::write( $appData, $standardForm, Theme::stamp( $appData ) );
check( 'the standard frame is the standard form of the block that block.json names, not block.tpl', $put['problem'] === null && (string) file_get_contents( $templates. '/frame-header.tpl' ) === ftSlim() && (string) file_get_contents( $templates. '/frame-header-ft-head.tpl' ) === ftHeader() );

// The word of a form stays through the builds, also when the file that made it dodge is gone
unlink( $templates. '/frame-header-ft-head-x.tpl' );
Theme::build( $appData, true );
$map = (array) @include $mapFile;
check( 'the word of a form stays through the builds: the form that took -2 keeps it when the file it gave way to is gone', isset( $map['header']['words']['ft-head-x-2'] ) === true && is_file( $templates. '/frame-header-ft-head-x-2.tpl' ) === true && isset( $map['header']['words']['ft-head-x'] ) === false );

// A word is cut to forty characters, and a reserved word is not given
$long = str_repeat( 'a', 30 ). '-block';
$odd = ftTheme( 'ft-one' );

foreach( [ 'none', 'default', $long ] as $key )
	$odd += [
		'blocks/'. $key. '/block.json'	=> $json( [ 'name' => $words( 'Kopf', 'Head' ), 'description' => $words( 'Ein Kopf.', 'A head.' ), 'category' => 'header', 'rank' => 20, 'images' => [], 'label' => $words( 'Voll', 'Full' ), 'variants' => [ 'slim' => [ 'label' => $words( 'Schlank', 'Slim' ) ] ] ] ),
		'blocks/'. $key. '/block.tpl'		=> ftHeader(),
		'blocks/'. $key. '/variants/slim.tpl'	=> ftSlim(),
		'blocks/'. $key. '/text/de_DE.json'	=> $json( [ 'button' => 'K', 'link' => 'page:/' ] ),
		'blocks/'. $key. '/text/en_US.json'	=> $json( [ 'button' => 'K', 'link' => 'page:/' ] ),
	];

$put = Theme::write( $appData, $odd, Theme::stamp( $appData ) );
$map = (array) @include $mapFile;
$known = array_keys( $map['header']['words'] ?? [] );
check( 'a reserved word is never the word of a form: the blocks none and default get none-2 and default-2, and no word is longer than forty characters', $put['problem'] === null && in_array( 'none', $known, true ) === false && in_array( 'default', $known, true ) === false
	&& in_array( 'none-2', $known, true ) === true && in_array( 'default-2', $known, true ) === true && array_filter( $known, static fn( string $word ): bool => strlen( $word ) > 40 ) === [] && count( array_filter( $known, static fn( string $word ): bool => str_starts_with( $word, 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaa-block' ) ) ) === 2 && count( array_filter( $known, static fn( string $word ): bool => strlen( $word ) === 40 ) ) === 1 );

// A block with a picture is not built, and the report says it
$picture = ftTheme( 'ft-one' );
$picture['blocks/ft-pic/block.json'] = $json( [ 'name' => $words( 'Bild', 'Pic' ), 'description' => $words( 'Mit Bild.', 'With a picture.' ), 'category' => 'header', 'rank' => 30,
	'images' => [ 'background' => [ 'placeholder' => '/nino/placeholder/landscape', 'width' => 1920, 'height' => 1080, 'label' => $words( 'Bild', 'Picture' ) ] ] ] );
$picture['blocks/ft-pic/text/de_DE.json'] = '[]'. "\n";
$picture['blocks/ft-pic/text/en_US.json'] = '[]'. "\n";
$picture['blocks/ft-pic/block.tpl'] = "[header-wrap id=\"header\" image=\"~background\"]\n\t[header-logo]\n[/header-wrap]\n";
$put = Theme::write( $appData, $picture, Theme::stamp( $appData ) );
$report = Theme::report( $appData );
check( 'a block with a picture is not built into a template and the report names it', $put['problem'] === null && glob( $templates. '/frame-header-ft-pic*.tpl' ) === [] && in_array( 'ft-pic', $report['frames']['images'] ?? [], true ) === true );

// A language of the project the block has no texts in has the texts of the native language
$put = Theme::write( $appData, ftTheme( 'ft-one' ), Theme::stamp( $appData ) );
check( 'a language the block has no texts in has the texts of the native language: the language added above reads Kontakt, not the English text', $put['problem'] === null && ( ftText( $appData, 'it_IT' )['[[/template/frame-header-ft-head/header/button]]'] ?? '' ) === 'Kontakt' );

// The map is part of what a build must have written
Theme::write( $appData, ftTheme( 'ft-one' ), Theme::stamp( $appData ) );
$complete = Compiler::complete( $appData );
unlink( $mapFile );
$without = Compiler::complete( $appData );
Theme::build( $appData );
check( 'a build that lacks the map is not complete, and the next build writes it', $complete === true && $without === false && is_file( $mapFile ) === true && Compiler::complete( $appData ) === true );

// A word the project has a template for is not unmet
file_put_contents( $templates. '/frame-header-mine.tpl', '<header>Mein Kopf</header>' );
$mineOn = false;
\Nino\Callbacks::registerCallback( $appData, Theme::USES, static function( array &$appData, mixed &$answer = null ) use ( &$mineOn ): array {
	return $mineOn === false ? ( is_array( $answer ) === true ? $answer : [] ) : [ 'blocks' => [], 'looks' => [], 'words' => [ 'header' => [ 'mine' => 1, 'ghost' => 2 ] ] ];
} );
$mineOn = true;
$kept = Theme::activate( $appData, 'own', 'ft-one', Theme::stamp( $appData ) );
$mineOn = false;
check( 'a word that has a template of the project is no unmet word, one that has none is', ( $kept['unmet']['words'] ?? [] ) === [ [ 'side' => 'header', 'word' => 'ghost', 'pages' => 2 ] ] );

echo "\nI. The takeover by a restore, and the maintenance mode\n";

// A state to put back, and a header of the project that no build wrote
$two = Theme::activate( $appData, 'own', 'ft-two', Theme::stamp( $appData ) );
$noHeader = Theme::write( $appData, [ 'theme.json' => $json( [ 'key' => 'ft-two', 'version' => '1.0.0', 'name' => $words( 'Probe', 'Probe' ), 'description' => $words( 'Zum Prüfen.', 'To test.' ), 'license' => 'MIT', 'frames' => [ 'footer' => 'ft-foot' ] ] ) ] + ftTheme( 'ft-two', 's', [ 'footer' => 'ft-foot' ], 'ft-two-head', 'Zwei' ), Theme::stamp( $appData ) );
file_put_contents( $templates. '/frame-header.tpl', '<header>Wieder meiner</header>' );
$backups = count( glob( $private. '/.backups/*' ) ?: [] );
$back = Theme::restore( $appData, $two['state'], Theme::stamp( $appData ) );
check( 'putting a state back that names the header replaces the header of the project, with a backup of the kernel first', $back['problem'] === null && $back['adopted'] === [ 'header' ] && is_string( $back['backup'] ) === true && $back['backup'] !== ''
	&& count( glob( $private. '/.backups/*' ) ?: [] ) === $backups + 1 && (string) file_get_contents( $templates. '/frame-header.tpl' ) !== '<header>Wieder meiner</header>' );

// In the maintenance mode no backup of the kernel can be made: nothing is changed
Theme::write( $appData, $noHeader['problem'] === null ? [ 'theme.json' => $json( [ 'key' => 'ft-two', 'version' => '1.0.0', 'name' => $words( 'Probe', 'Probe' ), 'description' => $words( 'Zum Prüfen.', 'To test.' ), 'license' => 'MIT', 'frames' => [ 'footer' => 'ft-foot' ] ] ) ] + ftTheme( 'ft-two', 's', [ 'footer' => 'ft-foot' ], 'ft-two-head', 'Zwei' ) : [], Theme::stamp( $appData ) );
file_put_contents( $templates. '/frame-header.tpl', '<header>Meiner im Wartungsmodus</header>' );
$appData['/nino/maintenance/status'] = true;
$backups = count( glob( $private. '/.backups/*' ) ?: [] );
$treeBefore = ftTreeOf( $private. '/data/theme/current' );
$refused = Theme::activate( $appData, 'own', 'ft-one', Theme::stamp( $appData ) );
check( 'in the maintenance mode the takeover is refused with frames_mode: no backup, the header of the project and the working theme are as they were', ( $refused['problem']['code'] ?? '' ) === 'frames_mode' && count( glob( $private. '/.backups/*' ) ?: [] ) === $backups
	&& (string) file_get_contents( $templates. '/frame-header.tpl' ) === '<header>Meiner im Wartungsmodus</header>' && ftTreeOf( $private. '/data/theme/current' ) === $treeBefore );
unset( $appData['/nino/maintenance/status'] );

echo "\nJ. The way back brings the header of the project\n";

// The project has a header of its own (the working theme names none): an activation that names the header takes it over, and the state it made holds the file
$own = '<header>Eigener Kopf</header>';
file_put_contents( $templates. '/frame-header.tpl', $own );
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ '[[/template/frame-header/hand/phone]]' => 'Tel 0123' ], true );
\Nino\Features::mergeText( $appData, '/text/en_US.php', [ '[[/template/frame-header/hand/phone]]' => 'Call 0123' ], true );
$map = (array) @include $mapFile;
$owned = in_array( 'frame-header.tpl', $map['files'] ?? [], true );
$took = Theme::activate( $appData, 'own', 'ft-one', Theme::stamp( $appData ) );
$map = (array) @include $mapFile;
$held = $took['state'] !== '' ? Theme\States::frames( $appData, $took['state'] ) : [];
check( 'a state made by an activation that takes the header over holds the template of the project byte for byte, in a folder of its own, and the theme of the state names no header', $owned === false && $took['problem'] === null && $took['adopted'] === [ 'header' ] && $held === [ 'header' => $own ]
	&& (string) @file_get_contents( Theme\States::path( $appData, $took['state'] ). '/frames/frame-header.tpl' ) === $own && (string) file_get_contents( $templates. '/frame-header.tpl' ) !== $own && in_array( 'frame-header.tpl', $map['files'], true ) === true );
$back = Theme::restore( $appData, $took['state'], Theme::stamp( $appData ) );
$map = (array) @include $mapFile;
$page = ftVisit( $sandbox, '/ft' );
check( 'the way back brings the header of the project: the file is there byte for byte, the build does not own it, nothing was taken over and no backup was made', $back['problem'] === null && $back['adopted'] === [] && $back['backup'] === '' && (string) @file_get_contents( $templates. '/frame-header.tpl' ) === $own
	&& in_array( 'frame-header.tpl', $map['files'], true ) === false && ( $map['header']['standard'] ?? null ) === null );
check( 'and the page shows the header of the project', str_contains( $page, 'Eigener Kopf' ) === true && str_contains( $page, 'FT-PAGE' ) === true );
check( 'and the texts of the header of the project come back with it in each language, held by the state as the project had them',
	( ftText( $appData, 'de_DE' )['[[/template/frame-header/hand/phone]]'] ?? '' ) === 'Tel 0123' && ( ftText( $appData, 'en_US' )['[[/template/frame-header/hand/phone]]'] ?? '' ) === 'Call 0123'
	&& ( Theme\States::frameTexts( $appData, $took['state'] )['header']['de_DE']['[[/template/frame-header/hand/phone]]'] ?? '' ) === 'Tel 0123' );

// A state that holds no frame of a side and whose theme names none of it - every state of a project from before the frames were built - does not take the header and the footer of the
// project with it: the files the build wrote stay as the project's, with their texts. (A restore that removed them, as the theme of such a state asks of the build, left the website with
// no header and no footer and said nothing.)
echo "\nK. A state that holds no frame leaves the header and the footer of the project in place\n";

ftOwn( $private, 'ft-none', ftTheme( 'ft-none', 's', [] ) );
$none = Theme::activate( $appData, 'own', 'ft-none', Theme::stamp( $appData ) );
$one = Theme::activate( $appData, 'own', 'ft-one', Theme::stamp( $appData ) );
$map = (array) @include $mapFile;
check( 'the theme that names a header and a footer builds both, and the state of the activation holds the theme that names none', $none['problem'] === null && $one['problem'] === null && $one['state'] !== ''
	&& (string) @file_get_contents( $templates. '/frame-header.tpl' ) === ftHeader() && (string) @file_get_contents( $templates. '/frame-footer.tpl' ) === ftFooter()
	&& in_array( 'frame-header.tpl', $map['files'], true ) === true && in_array( 'frame-footer.tpl', $map['files'], true ) === true
	&& ( (array) json_decode( (string) @file_get_contents( Theme\States::path( $appData, $one['state'] ). '/'. Theme\States::THEME. '/theme.json' ), true ) )['frames'] === [] );
// The state is the one of a project from before the frames were built: no folder of frames, no texts of built frames
ftRemove( Theme\States::path( $appData, $one['state'] ). '/frames' );
@unlink( Theme\States::path( $appData, $one['state'] ). '/'. Theme\States::BUILT_TEXTS );
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ '[[/template/frame-header/header/button]]' => 'Von Hand' ], true );
$backups = count( glob( $private. '/.backups/*' ) ?: [] );
$old = Theme::restore( $appData, $one['state'], Theme::stamp( $appData ) );
$map = (array) @include $mapFile;
$page = ftVisit( $sandbox, '/ft' );
check( 'putting that state back: no problem, the answer names the sides that stay, nothing is taken over and no backup of the kernel is made', $old['problem'] === null && $old['kept'] === [ 'header', 'footer' ] && $old['adopted'] === [] && $old['backup'] === ''
	&& count( glob( $private. '/.backups/*' ) ?: [] ) === $backups );
check( 'the header and the footer stay byte for byte, as the project\'s: not in the list of the build, and the map names no standard frame', (string) @file_get_contents( $templates. '/frame-header.tpl' ) === ftHeader() && (string) @file_get_contents( $templates. '/frame-footer.tpl' ) === ftFooter()
	&& in_array( 'frame-header.tpl', $map['files'], true ) === false && in_array( 'frame-footer.tpl', $map['files'], true ) === false && ( $map['header']['standard'] ?? null ) === null );
check( 'the texts of the header stay, the one a person wrote in the panel too', ( ftText( $appData, 'de_DE' )['[[/template/frame-header/header/button]]'] ?? '' ) === 'Von Hand' && ( ftText( $appData, 'en_US' )['[[/template/frame-header/header/button]]'] ?? '' ) === 'Kontakt EN' );
check( 'the website shows the header and the footer', str_contains( $page, 'id="header"' ) === true && str_contains( $page, 'Von Hand' ) === true && str_contains( $page, 'id="footer"' ) === true && str_contains( $page, 'FT-PAGE' ) === true );
check( 'the forms of the blocks of the theme of the state are built as the theme says, whether the side is named or not', ( $map['header']['words'] ?? [] ) !== [] && array_filter( array_keys( $map['header']['words'] ), static fn( string $word ): bool => is_file( $templates. '/frame-header-'. $word. '.tpl' ) === false ) === [] );
check( 'the files are foreign to the build: a theme that names them finds the project\'s', Theme\Frames::foreign( $appData, ftTheme( 'ft-one' ) ) === [ 'header', 'footer' ] );

// The next activation of a theme that names them takes them over a second time, with the backup of the kernel
$second = Theme::activate( $appData, 'own', 'ft-one', Theme::stamp( $appData ) );
$map = (array) @include $mapFile;
check( 'the next activation of a theme that names the header and the footer takes them over a second time, with a backup of the kernel', $second['problem'] === null && $second['adopted'] === [ 'header', 'footer' ] && $second['backup'] !== ''
	&& glob( $private. '/.backups/'. $second['backup']. '*' ) !== [] && in_array( 'frame-header.tpl', $map['files'], true ) === true && in_array( 'frame-footer.tpl', $map['files'], true ) === true );

// A state that holds the frame of one side: that side is laid, the other stays; and a state that holds none of a project with no frame of the build keeps nothing
Theme::activate( $appData, 'own', 'ft-none', Theme::stamp( $appData ) );
$mixed = Theme::activate( $appData, 'own', 'ft-one', Theme::stamp( $appData ) );
mkdir( Theme\States::path( $appData, $mixed['state'] ). '/'. Theme\States::FRAMES, 0755, true );
file_put_contents( Theme\States::path( $appData, $mixed['state'] ). '/'. Theme\States::FRAMES. '/frame-header.tpl', '<header>Der Kopf des Projekts</header>' );
$held = Theme\States::frames( $appData, $mixed['state'] );
$back = Theme::restore( $appData, $mixed['state'], Theme::stamp( $appData ) );
check( 'a state that holds the header of the project lays it, and the footer of the build the state does not hold stays: kept names the footer alone', $held === [ 'header' => '<header>Der Kopf des Projekts</header>' ] && $back['problem'] === null && $back['kept'] === [ 'footer' ]
	&& (string) @file_get_contents( $templates. '/frame-header.tpl' ) === '<header>Der Kopf des Projekts</header>' && (string) @file_get_contents( $templates. '/frame-footer.tpl' ) === ftFooter() );
$nothing = Theme::restore( $appData, $mixed['state'], Theme::stamp( $appData ) );
check( 'a restore with nothing of the build to release names no side', $nothing['problem'] === null && $nothing['kept'] === [] );

// A header of the project that is bigger than a block may be is held by the state and laid back (the kernel draws a template up to a megabyte)
$big = '<header>'. str_repeat( 'Kopf ', 4000 ). '</header>';
file_put_contents( $templates. '/frame-header.tpl', $big );
$taken = Theme::activate( $appData, 'own', 'ft-two', Theme::stamp( $appData ) );
$bigHeld = $taken['state'] !== '' ? Theme\States::frames( $appData, $taken['state'] ) : [];
check( 'a header of the project of more than 16 KiB is held by the state of the activation that takes it over, byte for byte', strlen( $big ) > 16384 && $taken['problem'] === null && $taken['adopted'] === [ 'header', 'footer' ] && ( $bigHeld['header'] ?? null ) === $big );
$laid = Theme::restore( $appData, $taken['state'], Theme::stamp( $appData ) );
check( 'and putting the state back lays it: the header is there byte for byte and is no file of the build', $laid['problem'] === null && (string) @file_get_contents( $templates. '/frame-header.tpl' ) === $big && in_array( 'frame-header.tpl', ( (array) @include $mapFile )['files'] ?? [], true ) === false );

// A state of a change that did not end builds nothing, so it releases nothing: the header and the footer the build owns stay in its list
$built = Theme::activate( $appData, 'own', 'ft-one', Theme::stamp( $appData ) );
file_put_contents( \Nino\Filesystem::path( $appData, Theme::UNFINISHED ), '<?php return [ \'at\' => 1 ];' );
$half = Theme::activate( $appData, 'own', 'ft-one', Theme::stamp( $appData ) );
$halfJson = Theme\States::path( $appData, $half['state'] ). '/'. Theme\States::THEME. '/theme.json';
file_put_contents( $halfJson, $json( [ 'frames' => [] ] + (array) json_decode( (string) file_get_contents( $halfJson ), true ) ) );
file_put_contents( \Nino\Filesystem::path( $appData, Theme::UNFINISHED ), '<?php return [ \'at\' => 1 ];' );
$stopped = Theme::restore( $appData, $half['state'], Theme::stamp( $appData ) );
$map = (array) @include $mapFile;
check( 'the state of a change that did not end is put back with the mark set and releases no side: kept is empty and the build still lists the header and the footer',
	$built['problem'] === null && $half['problem'] === null && $stopped['problem'] === null && $stopped['unfinished'] === true && $stopped['kept'] === [] && in_array( 'frame-header.tpl', $map['files'], true ) === true && in_array( 'frame-footer.tpl', $map['files'], true ) === true );

echo "\nL. A footer whose standard form rests on a feature that is off\n";

// The case above left the mark of a change that did not end: this section starts from a working theme that builds
unlink( \Nino\Filesystem::path( $appData, Theme::UNFINISHED ) );
$footer = static fn(): string => (string) @file_get_contents( $templates. '/frame-footer.tpl' );
$put = Theme::write( $appData, ftRest(), Theme::stamp( $appData ) );
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ '[[/template/frame-footer/footer/title]]' => 'Von der Redaktion' ], true );
check( 'with Hello on, the footer of the website is the standard form of ft-foot, which calls [hello], and the report replaces nothing', $put['problem'] === null && str_contains( $footer(), '[hello]' ) === true && ( Theme::report( $appData )['frames']['replaced'] ?? null ) === [] );

// Hello goes off: a request from nothing reads the register without it, and the build that follows finds the standard form at rest (ftRestart() keeps the register, so the form would not rest)
\Nino\Features::deactivate( $appData, 'hello' );
$appData = ftFresh( $sandbox );
$built = Theme::build( $appData );
$report = Theme::report( $appData );
$map = (array) @include $mapFile;
$page = ftVisit( $sandbox, '/ft' );
check( 'the standard form rests and another form of the same block draws: the footer is the form plain - not secret, which is hidden -, the report names the block as missing and the form that stands for it, and the page has its footer',
	$built['problem'] === null && $footer() === ftPlain() && ( $report['frames']['missing'] ?? [] ) === [ 'footer' => 'ft-foot' ]
	&& ( $report['frames']['replaced'] ?? [] ) === [ 'footer' => [ 'block' => 'ft-foot', 'variant' => '', 'instead' => [ 'block' => 'ft-foot', 'variant' => 'plain' ] ] ]
	&& ( $map['footer']['standard'] ?? null ) === [ 'block' => 'ft-foot', 'variant' => 'plain', 'own' => true ] && str_contains( $page, '<footer' ) === true && str_contains( $page, 'FT-PAGE' ) === true );
check( 'the map holds the text a person wrote for the standard frame while the form rests', ( $map['held']['footer']['texts']['de_DE']['/template/frame-footer/footer/title'] ?? null ) === 'Von der Redaktion' && ( $map['held']['footer']['block'] ?? null ) === 'ft-foot' );
$textsBefore = [ ftText( $appData, 'de_DE' ), ftText( $appData, 'en_US' ) ];
$second = Theme::build( $appData, true );
check( 'a second build with nothing changed draws the same form, writes no text and keeps the map as it was', $second['problem'] === null && $footer() === ftPlain() && [ ftText( $appData, 'de_DE' ), ftText( $appData, 'en_US' ) ] === $textsBefore && (array) ( @include $mapFile ) === $map );

// Hello on: the standard form draws, with the text the person wrote
\Nino\Features::activate( $appData, 'hello' );
$appData = ftFresh( $sandbox );
$built = Theme::build( $appData );
$map = (array) @include $mapFile;
$report = Theme::report( $appData );
check( 'with Hello back the standard form draws, with the text the person wrote before the form came to rest; the map holds nothing and the report replaces nothing', $built['problem'] === null && str_contains( $footer(), '[hello]' ) === true
	&& ( ftText( $appData, 'de_DE' )['[[/template/frame-footer/footer/title]]'] ?? null ) === 'Von der Redaktion' && ( ftText( $appData, 'en_US' )['[[/template/frame-footer/footer/title]]'] ?? null ) === 'Block title'
	&& ( $map['held'] ?? null ) === [] && ( $report['frames']['replaced'] ?? null ) === [] && ( $map['footer']['standard'] ?? null ) === [ 'block' => 'ft-foot', 'variant' => '', 'own' => true ] );
Theme::build( $appData, true );
check( 'and the next build keeps that text: it counts as the project\'s', ( ftText( $appData, 'de_DE' )['[[/template/frame-footer/footer/title]]'] ?? null ) === 'Von der Redaktion' && str_contains( ftVisit( $sandbox, '/ft' ), 'Von der Redaktion' ) === true );

// The block loses its form plain; Hello off: ft-alt stands in and writes its own text under the key the person wrote to; the person changes it while ft-alt stands; Hello on
$put = Theme::write( $appData, ftRest( false ), Theme::stamp( $appData ) );
\Nino\Features::deactivate( $appData, 'hello' );
$appData = ftFresh( $sandbox );
$built = Theme::build( $appData );
$shown = ftText( $appData, 'de_DE' )['[[/template/frame-footer/footer/title]]'] ?? null;
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ '[[/template/frame-footer/footer/title]]' => 'Während des Ersatzes' ], true );
\Nino\Features::activate( $appData, 'hello' );
$appData = ftFresh( $sandbox );
$back = Theme::build( $appData );
check( 'a text a person changed while another form stood in stays when the standard form is back: the held text gives way to the newer one, and the texts the person did not change are laid',
	$put['problem'] === null && $built['problem'] === null && $back['problem'] === null && $shown === 'Anderer Titel' && str_contains( $footer(), '[hello]' ) === true
	&& ( ftText( $appData, 'de_DE' )['[[/template/frame-footer/footer/title]]'] ?? null ) === 'Während des Ersatzes' && ( ftText( $appData, 'en_US' )['[[/template/frame-footer/footer/title]]'] ?? null ) === 'Block title' );

// Hello off, and the developer changes the text of the resting form in the Theme lab; Hello on: the form says something else than when it came to rest, so its texts are written
\Nino\Features::deactivate( $appData, 'hello' );
$appData = ftFresh( $sandbox );
$built = Theme::build( $appData );
$put = Theme::write( $appData, ftRest( false, true, false, 'Neuer Titel des Blocks' ), Theme::stamp( $appData ) );
\Nino\Features::activate( $appData, 'hello' );
$appData = ftFresh( $sandbox );
$back = Theme::build( $appData );
check( 'a text of the resting form that the theme changes while it rests: when the form is back it shows the text of the theme, not the held one',
	$built['problem'] === null && $put['problem'] === null && $back['problem'] === null && str_contains( $footer(), '[hello]' ) === true && ( ftText( $appData, 'de_DE' )['[[/template/frame-footer/footer/title]]'] ?? null ) === 'Neuer Titel des Blocks' );

// Hello off, the theme names ft-alt, which draws; then it names ft-foot, whose standard form rests: the build never drew that form, so there is nothing to hold
\Nino\Features::deactivate( $appData, 'hello' );
$appData = ftFresh( $sandbox );
$alt = Theme::write( $appData, ftRest( true, true, false, 'Titel des Blocks', 'ft-alt' ), Theme::stamp( $appData ) );
$altMap = (array) @include $mapFile;
$put = Theme::write( $appData, ftRest(), Theme::stamp( $appData ) );
$map = (array) @include $mapFile;
check( 'a standard form that rests when the theme names its block, and that the build never drew: the form plain stands in and the map holds no text for it',
	$alt['problem'] === null && $put['problem'] === null && ( $altMap['footer']['standard'] ?? null ) === [ 'block' => 'ft-alt', 'variant' => '', 'own' => true ]
	&& ( Theme::report( $appData )['frames']['replaced']['footer']['instead'] ?? null ) === [ 'block' => 'ft-foot', 'variant' => 'plain' ] && ( $map['held'] ?? null ) === [] );

// Hello stays off, and the block has no other form that draws and is not hidden: the next footer of the side stands for it
$put = Theme::write( $appData, ftRest( false ), Theme::stamp( $appData ) );
$report = Theme::report( $appData );
check( 'where every form of the block rests or is hidden, the first form of another footer of the theme stands for it, and the report says so', $put['problem'] === null && $footer() === ftPlain()
	&& ( $report['frames']['replaced']['footer']['instead'] ?? null ) === [ 'block' => 'ft-alt', 'variant' => '' ] && str_contains( ftVisit( $sandbox, '/ft' ), '<footer' ) === true );

// Nothing of the side draws that is not hidden: the frame is empty, as for a block the theme has not
$put = Theme::write( $appData, ftRest( false, true, true ), Theme::stamp( $appData ) );
$report = Theme::report( $appData );
check( 'where no form of the side draws that is not hidden - the standard forms rest, the others are hidden - the frame is empty, the report names the block as missing and replaces nothing', $put['problem'] === null && $footer() === ''
	&& ( $report['frames']['missing'] ?? [] ) === [ 'footer' => 'ft-foot' ] && ( $report['frames']['replaced'] ?? null ) === [] && str_contains( ftVisit( $sandbox, '/ft' ), '<footer' ) === false );

echo "\nM. A form that a page names by its word and that rests on a feature that is off\n";

// A page that names a word of the footer: the form behind the word needs Hello, which goes off and on
$wordKey = static fn( string $word ): string => '[[/template/frame-footer-'. $word. '/footer/title]]';
$readMap = static fn(): array => (array) @include $mapFile;
$said = 'Text der Redaktion';
$later = 'Text aus der Ruhe';
$changed = 'Text des Themes';
$mine = 'Eigener Fuß des Projekts';
$fresh = 'Text des neuen Blocks';

\Nino\Filesystem::mutate( $appData, '/config.php', static function( array $content ): array {

	foreach( [ 'ft-foot', 'ft-foot-greet', 'ft-alt' ] as $word )
		$content['/nino/http/routes']['GET://fw-'. $word] = [ 'uri' => '/fw-'. $word, 'body' => '[frame /templates/frame-header]<main>FW-PAGE</main>[frame /templates/frame-footer-'. $word. ']' ];

	return $content;
} );

// Hello on and a theme built: where every case starts
$begin = static function( array $files ) use ( &$appData, $sandbox ): array {

	\Nino\Features::activate( $appData, 'hello' );
	$appData = ftFresh( $sandbox );

	return Theme::write( $appData, $files, Theme::stamp( $appData ) );
};
$off = static function() use ( &$appData, $sandbox ): array {

	\Nino\Features::deactivate( $appData, 'hello' );
	$appData = ftFresh( $sandbox );

	return Theme::build( $appData );
};
$on = static function() use ( &$appData, $sandbox ): array {

	\Nino\Features::activate( $appData, 'hello' );
	$appData = ftFresh( $sandbox );

	return Theme::build( $appData );
};

// The sections above left a template with the word of the form ft-foot that the build does not own (its map was replaced) and a form that holds another word: the footers go from the theme,
// so that every case here starts from words that nothing holds
unlink( $templates. '/frame-footer-ft-foot.tpl' );
$bare = ftRest();

foreach( array_keys( ftWords( 'Anderer Titel', 'Titel des Blocks', true ) + $bare ) as $path )
	if( str_starts_with( $path, 'blocks/ft-foot/' ) === true || str_starts_with( $path, 'blocks/ft-alt/' ) === true || str_starts_with( $path, 'blocks/ft-foot-greet/' ) === true )
		$bare[$path] = null;

$begin( $bare );

// A case starts from the theme without footers and then from the theme it names, so that the words of the forms are the ones their names give and nothing holds one
$start = static function( array $files ) use ( $begin, $bare ): array {

	$begin( $bare );

	return $begin( $files );
};

// The form is the standard form of its block: its word is the key of the block
$put = $begin( ftRest() );
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ $wordKey( 'ft-foot' ) => $said ], true );
$built = $off();
$map = $readMap();
check( 'a word form that is the standard form of its block rests: the map holds its word with its form and the text a person wrote, and the page that names the word draws a footer',
	$put['problem'] === null && $built['problem'] === null && ( $map['resting']['footer']['ft-foot']['block'] ?? null ) === 'ft-foot' && ( $map['resting']['footer']['ft-foot']['variant'] ?? null ) === ''
	&& ( $map['resting']['footer']['ft-foot']['texts']['de_DE']['/template/frame-footer-ft-foot/footer/title'] ?? null ) === $said && isset( $map['footer']['words']['ft-foot'] ) === false
	&& is_file( $templates. '/frame-footer-ft-foot.tpl' ) === false && str_contains( ftVisit( $sandbox, '/fw-ft-foot' ), '<footer' ) === true );
$back = $on();
$map = $readMap();
check( 'the form is back under the same word with the text the person wrote, in the language it was written for and with the text of the form in the other; the page shows it, and the map holds nothing',
	$back['problem'] === null && ( $map['footer']['words']['ft-foot']['block'] ?? null ) === 'ft-foot' && ( ftText( $appData, 'de_DE' )[$wordKey( 'ft-foot' )] ?? null ) === $said
	&& ( ftText( $appData, 'en_US' )[$wordKey( 'ft-foot' )] ?? null ) !== null && ( ftText( $appData, 'en_US' )[$wordKey( 'ft-foot' )] ?? null ) !== $said
	&& str_contains( ftVisit( $sandbox, '/fw-ft-foot' ), $said ) === true && ( $map['resting'] ?? null ) === [] );

// The form is not the standard form: the standard frame draws while it rests
$put = $start( ftWords() );
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ $wordKey( 'ft-foot-greet' ) => $said ], true );
$built = $off();
$map = $readMap();
$textsRest = [ ftText( $appData, 'de_DE' ), ftText( $appData, 'en_US' ) ];
$second = Theme::build( $appData, true );
check( 'a word form that is not the standard form of its block rests the same way, and a second build while it rests changes neither the map nor the texts',
	$put['problem'] === null && $built['problem'] === null && ( $map['resting']['footer']['ft-foot-greet']['variant'] ?? null ) === 'greet' && ( $map['resting']['footer']['ft-alt']['block'] ?? null ) === 'ft-alt'
	&& $second['problem'] === null && $readMap() === $map && [ ftText( $appData, 'de_DE' ), ftText( $appData, 'en_US' ) ] === $textsRest );
$on();
check( 'with the feature on that form is back with its word and its text, the other form too',
	( $readMap()['footer']['words']['ft-foot-greet']['variant'] ?? null ) === 'greet' && ( ftText( $appData, 'de_DE' )[$wordKey( 'ft-foot-greet' )] ?? null ) === $said && str_contains( ftVisit( $sandbox, '/fw-ft-foot-greet' ), $said ) === true
	&& isset( $readMap()['footer']['words']['ft-alt'] ) === true );

// A new form would take the word while the old one rests
$start( ftWords() );
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ $wordKey( 'ft-foot-greet' ) => $said ], true );
$off();
$put = Theme::write( $appData, ftWords( 'Anderer Titel', 'Titel des Blocks', true, $fresh ), Theme::stamp( $appData ) );
$map = $readMap();
$took = null;

foreach( (array) ( $map['footer']['words'] ?? [] ) as $word => $form )
	if( $form['block'] === 'ft-foot-greet' )
		$took = $word;

check( 'a form that is new while a word rests does not get the word: the word stays with the form that rests, and the new form gets another',
	$put['problem'] === null && $took !== null && $took !== 'ft-foot-greet' && ( $map['resting']['footer']['ft-foot-greet']['block'] ?? null ) === 'ft-foot' );
$on();
$map = $readMap();
$page = ftVisit( $sandbox, '/fw-ft-foot-greet' );
check( 'when the feature is on the form is back under its word, the page that names the word shows that form with the text of the person and not the new block, and the new block keeps its word',
	( $map['footer']['words']['ft-foot-greet']['block'] ?? null ) === 'ft-foot' && ( $map['footer']['words']['ft-foot-greet']['variant'] ?? null ) === 'greet' && str_contains( $page, $said ) === true && str_contains( $page, $fresh ) === false
	&& ( $map['footer']['words'][$took]['block'] ?? null ) === 'ft-foot-greet' );

// A person writes while the form rests
$start( ftWords() );
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ $wordKey( 'ft-alt' ) => $said ], true );
$off();
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ $wordKey( 'ft-alt' ) => $later ], true );
Theme::build( $appData, true );
$on();
check( 'a text a person writes for the key of the form while it rests stays over the held text; the text of the language the person did not write is the held one',
	( ftText( $appData, 'de_DE' )[$wordKey( 'ft-alt' )] ?? null ) === $later && ( ftText( $appData, 'en_US' )[$wordKey( 'ft-alt' )] ?? null ) !== null && ( ftText( $appData, 'en_US' )[$wordKey( 'ft-alt' )] ?? null ) !== $later );

// The theme changes the form while it rests
$start( ftWords() );
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ $wordKey( 'ft-alt' ) => $said ], true );
$off();
$put = Theme::write( $appData, ftWords( $changed ), Theme::stamp( $appData ) );
$on();
check( 'a text of the form that the theme changes while it rests: the form comes back under its word with the text of the theme, not the held one',
	$put['problem'] === null && isset( $readMap()['footer']['words']['ft-alt'] ) === true && ( ftText( $appData, 'de_DE' )[$wordKey( 'ft-alt' )] ?? null ) === $changed );

// A map that has no key resting
$start( ftWords() );
$map = $readMap();
unset( $map['resting'] );
file_put_contents( $mapFile, '<?php return '. var_export( $map, true ). ';' );
$read = \Nino\Modules\Theme\Frames::map( $appData );
$built = Theme::build( $appData, true );
check( 'a map without the key resting reads as a map where nothing rests, and the next build runs and writes the key', ( $read['resting'] ?? null ) === [] && $built['problem'] === null && ( $readMap()['resting'] ?? null ) === [] );

// The project puts a template of its own with the word while the form rests
$start( ftWords() );
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ $wordKey( 'ft-alt' ) => $said ], true );
$off();
file_put_contents( $templates. '/frame-footer-ft-alt.tpl', '<footer>'. $mine. '</footer>' );
Theme::build( $appData, true );
$map = $readMap();
check( 'a template of the project with the word ends the hold: the map holds nothing for it and the page shows the file of the project', ( $map['resting']['footer']['ft-alt'] ?? null ) === null && str_contains( ftVisit( $sandbox, '/fw-ft-alt' ), $mine ) === true );
$on();
$map = $readMap();
check( 'when the feature is on the form gets another word, and the file of the project is as it was', isset( $map['footer']['words']['ft-alt'] ) === false && (string) file_get_contents( $templates. '/frame-footer-ft-alt.tpl' ) === '<footer>'. $mine. '</footer>'
	&& in_array( 'frame-footer-ft-alt.tpl', $map['files'], true ) === false );
unlink( $templates. '/frame-footer-ft-alt.tpl' );

// The same where no build runs while the template of the project is there: the build that finds the form back finds the file
$start( ftWords() );
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ $wordKey( 'ft-alt' ) => $said ], true );
$off();
file_put_contents( $templates. '/frame-footer-ft-alt.tpl', '<footer>'. $mine. '</footer>' );
$on();
$map = $readMap();
check( 'a template of the project that is there when the form is back keeps its word too: the form gets another word, the file is as it was and the page that names the word shows it',
	isset( $map['footer']['words']['ft-alt'] ) === false && (string) file_get_contents( $templates. '/frame-footer-ft-alt.tpl' ) === '<footer>'. $mine. '</footer>' && str_contains( ftVisit( $sandbox, '/fw-ft-alt' ), $mine ) === true );
unlink( $templates. '/frame-footer-ft-alt.tpl' );

// The map is rewritten by a takeover
$start( ftWords() );
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ $wordKey( 'ft-alt' ) => $said ], true );
$off();
$before = $readMap()['resting'] ?? null;
$stored = \Nino\Modules\Theme\Frames::adopt( $appData, [] );
$after = $readMap();
$on();
check( 'the hold passes Frames::adopt(), which rewrites the map from what map() reads: the word and the text are there and come back with the form',
	$stored === true && ( $before['footer']['ft-alt']['texts']['de_DE']['/template/frame-footer-ft-alt/footer/title'] ?? null ) === $said && ( $after['resting'] ?? null ) === $before && ( ftText( $appData, 'de_DE' )[$wordKey( 'ft-alt' )] ?? null ) === $said );

// A map spoilt by hand: an entry with a word that is no word, and keys of the entry that are not keys of its template, are dropped and never reach the texts of the project
$start( ftWords() );
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ $wordKey( 'ft-alt' ) => $said ], true );
$off();
$good = $readMap();
$entry = $good['resting']['footer']['ft-alt'];
$spoilt = $entry;
$spoilt['texts']['de_DE']['/project/company/general/name'] = $mine;
$spoilt['texts']['de_DE']['/template/frame-footer-ft-alt-quiet/footer/title'] = $mine;
$good['resting']['footer'] = [ 'ft-alt' => $spoilt, '../../x' => $entry, 'Ft_Alt' => $entry ];
file_put_contents( $mapFile, '<?php return '. var_export( $good, true ). ';' );
$read = \Nino\Modules\Theme\Frames::map( $appData )['resting'];
$on();
check( 'an entry of the hold with a word that is no word is dropped, and the keys of an entry that are not keys of its template are dropped: no foreign key is written into the texts',
	array_keys( $read['footer'] ?? [] ) === [ 'ft-alt' ] && array_keys( $read['footer']['ft-alt']['texts']['de_DE'] ?? [] ) === [ '/template/frame-footer-ft-alt/footer/title' ]
	&& array_key_exists( '[[/project/company/general/name]]', ftText( $appData, 'de_DE' ) ) === false && array_key_exists( '[[/template/frame-footer-ft-alt-quiet/footer/title]]', ftText( $appData, 'de_DE' ) ) === false
	&& ( ftText( $appData, 'de_DE' )[$wordKey( 'ft-alt' )] ?? null ) === $said );

// The build that finds the form back finds a new block whose key is the held word
$start( ftWords() );
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ $wordKey( 'ft-foot-greet' ) => $said ], true );
$off();
\Nino\Features::activate( $appData, 'hello' );
$appData = ftFresh( $sandbox );
$put = Theme::write( $appData, ftWords( 'Anderer Titel', 'Titel des Blocks', true, $fresh ), Theme::stamp( $appData ) );
$map = $readMap();
$page = ftVisit( $sandbox, '/fw-ft-foot-greet' );
check( 'a new block whose key is the held word and that comes in the build that finds the form back does not take the word: the form has it, the page shows the form with the text of the person',
	$put['problem'] === null && ( $map['footer']['words']['ft-foot-greet']['block'] ?? null ) === 'ft-foot' && ( $map['footer']['words']['ft-foot-greet']['variant'] ?? null ) === 'greet' && str_contains( $page, $said ) === true && str_contains( $page, $fresh ) === false
	&& array_keys( array_filter( (array) $map['footer']['words'], static fn( array $form ): bool => $form['block'] === 'ft-foot-greet' ) ) !== [] );

// A word whose template the last build did not own holds no texts
$start( ftWords() );
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ $wordKey( 'ft-alt' ) => $said ], true );
$map = $readMap();
$map['files'] = array_values( array_diff( $map['files'], [ 'frame-footer-ft-alt.tpl' ] ) );
file_put_contents( $mapFile, '<?php return '. var_export( $map, true ). ';' );
$off();
$map = $readMap();
check( 'a form whose template the last build did not own rests with its word and holds none of the texts', isset( $map['resting']['footer']['ft-alt'] ) === true && ( $map['resting']['footer']['ft-alt']['texts'] ?? null ) === [] );
unlink( $templates. '/frame-footer-ft-alt.tpl' );

// What holds: a block of the theme, of the category of the side, with no pictures. A block of the project with the key, a block of another category and a block with pictures do not
$start( ftWords() );
$off();
$project = $private. '/blocks/ft-alt';

foreach( array_filter( ftWords(), static fn( string $path ): bool => str_starts_with( $path, 'blocks/ft-alt/' ), ARRAY_FILTER_USE_KEY ) as $path => $bytes ) {
	@mkdir( dirname( $private. '/'. $path ), 0755, true );
	file_put_contents( $private. '/'. $path, $bytes );
}

$built = Theme::build( $appData, true );
$map = $readMap();
check( 'a block of the project that takes the key of the block of a resting form ends the hold: the form is no form of the theme', $built['problem'] === null && isset( $map['resting']['footer']['ft-alt'] ) === false && isset( $map['resting']['footer']['ft-foot-greet'] ) === true );
ftRemove( $project );

$start( ftWords() );
$off();
$other = ftWords();
$other['blocks/ft-alt/block.json'] = str_replace( '"category": "footer"', '"category": "header"', (string) $other['blocks/ft-alt/block.json'] );
$other['blocks/ft-alt/block.tpl'] = "[header-wrap id=\"header\"]\n\t[header-logo]\n\t[header-actions]\n\t\t[hello]\n\t\t[button ~title href=\"page:/\" size=\"s\"]\n\t[/header-actions]\n[/header-wrap]\n";
$other['blocks/ft-alt/variants/quiet.tpl'] = ftSlim();
$put = Theme::write( $appData, $other, Theme::stamp( $appData ) );
$map = $readMap();
check( 'a block that is of another category when the build finds it ends the hold', $put['problem'] === null && isset( $map['resting']['footer']['ft-alt'] ) === false && isset( $map['resting']['footer']['ft-foot-greet'] ) === true );

$start( ftWords() );
$off();
$other = ftWords();
$block = (array) json_decode( (string) $other['blocks/ft-alt/block.json'], true );
$block['images'] = [ 'background' => [ 'placeholder' => '/nino/placeholder/landscape', 'width' => 1920, 'height' => 1080, 'label' => $words( 'Bild', 'Picture' ) ] ];
$other['blocks/ft-alt/block.json'] = $json( $block );
$other['blocks/ft-alt/block.tpl'] = "[footer-wrap id=\"footer\" image=\"~background\"]\n\t[footer-col size=\"100\"]\n\t\t[hello]\n\t\t[text ~title]\n\t[/footer-col]\n[/footer-wrap]\n";
$put = Theme::write( $appData, $other, Theme::stamp( $appData ) );
$map = $readMap();
check( 'a block that carries pictures when the build finds it ends the hold', $put['problem'] === null && isset( $map['resting']['footer']['ft-alt'] ) === false && isset( $map['resting']['footer']['ft-foot-greet'] ) === true );

// A variant that is no more in block.json ends the hold of its form, the rest of the holds stays
$start( ftWords() );
$off();
$other = ftWords();
$block = (array) json_decode( (string) $other['blocks/ft-foot/block.json'], true );
unset( $block['variants']['greet'] );
$other['blocks/ft-foot/block.json'] = $json( $block );
$other['blocks/ft-foot/variants/greet.tpl'] = null;
$put = Theme::write( $appData, $other, Theme::stamp( $appData ) );
$map = $readMap();
check( 'a variant that is out of block.json while its form rests ends the hold of that form, and the hold of the other form stays', $put['problem'] === null && isset( $map['resting']['footer']['ft-foot-greet'] ) === false && isset( $map['resting']['footer']['ft-alt'] ) === true );

// A footer of one form only, which needs the feature: the side has no form while it rests
$solo = ftRest( false, false );
$solo['blocks/ft-foot/block.json'] = $json( [ 'name' => $words( 'Fuß', 'Foot' ), 'description' => $words( 'Ein Fuß.', 'A foot.' ), 'category' => 'footer', 'rank' => 10, 'images' => [] ] );
$solo['blocks/ft-foot/variants/secret.tpl'] = null;
$put = $start( $solo );
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ $wordKey( 'ft-foot' ) => $said ], true );
$off();
$map = $readMap();
$held = isset( $map['resting']['footer']['ft-foot'] ) === true;
$on();
check( 'a footer whose only form needs the feature that is off, so that no form of the side draws, keeps its word and its text', $put['problem'] === null && $held === true && ( ftText( $appData, 'de_DE' )[$wordKey( 'ft-foot' )] ?? null ) === $said && ( $readMap()['resting'] ?? null ) === [] );

// A state put back while the form rests: the texts of the state come back with the form; a text written after the state was saved and before the form came to rest stays
$keyed = static function( array $files, string $key ) use ( $json ): array {
	$theme = (array) json_decode( (string) $files['theme.json'], true );
	$theme['key'] = $key;
	$files['theme.json'] = $json( $theme );
	return array_filter( $files, static fn( ?string $bytes ): bool => $bytes !== null );
};
ftOwn( $private, 'ft-words', $keyed( ftWords(), 'ft-words' ) );
$otherEn = 'Other title B';
$filesB = $keyed( ftWords( $changed, $changed. ' Block' ), 'ft-words-b' );
$filesB['blocks/ft-alt/text/en_US.json'] = $json( [ 'title' => $otherEn ] );
ftOwn( $private, 'ft-words-b', $filesB );
$standardKey = '[[/template/frame-footer/footer/title]]';
$saidEn = $said. ' EN';
$both = static fn( string $key, string $de, string $en ): bool => [ ftText( $appData, 'de_DE' )[$key] ?? null, ftText( $appData, 'en_US' )[$key] ?? null ] === [ $de, $en ];
$begin( $bare );
$first = Theme::activate( $appData, 'own', 'ft-words', Theme::stamp( $appData ) );
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ $wordKey( 'ft-alt' ) => $said, $standardKey => $said. ' Standard' ], true );
\Nino\Features::mergeText( $appData, '/text/en_US.php', [ $wordKey( 'ft-alt' ) => $saidEn, $standardKey => $saidEn. ' Standard' ], true );
$saved = Theme::activate( $appData, 'own', 'ft-words-b', Theme::stamp( $appData ) );
$third = Theme::activate( $appData, 'own', 'ft-words', Theme::stamp( $appData ) );
$off();
$back = Theme::restore( $appData, $saved['state'], Theme::stamp( $appData ) );
$on();
check( 'a state put back while the form rests brings the text of the state back with the form, in each language, not the text of the hold, and the page that names the word shows it',
	$first['problem'] === null && $saved['problem'] === null && $third['problem'] === null && $back['problem'] === null
	&& $both( $wordKey( 'ft-alt' ), $said, $saidEn ) === true && str_contains( ftVisit( $sandbox, '/fw-ft-alt' ), $said ) === true );
check( 'the same put back gives the frame of the side that is drawn the texts of the state too, beside the form that rests',
	$both( $standardKey, $said. ' Standard', $saidEn. ' Standard' ) === true );

// The hold was made under another theme than the one the state holds: the form of that theme stands for the word when it is activated, and the texts of the state are not laid into its hold
$begin( $bare );
Theme::activate( $appData, 'own', 'ft-words', Theme::stamp( $appData ) );
$saved = Theme::activate( $appData, 'own', 'ft-words-b', Theme::stamp( $appData ) );
$off();
$back = Theme::restore( $appData, $saved['state'], Theme::stamp( $appData ) );
$other = Theme::activate( $appData, 'own', 'ft-words-b', Theme::stamp( $appData ) );
$on();
check( 'a state of one theme put back while the hold of the form was made under another theme leaves the hold: the other theme, activated next, shows its own text of the form, in each language',
	$back['problem'] === null && $other['problem'] === null && $both( $wordKey( 'ft-alt' ), $changed, $otherEn ) === true && str_contains( ftVisit( $sandbox, '/fw-ft-alt' ), $changed ) === true );

// The same theme (key and version), its form changed by a write of the working theme while the form rests: the older state brings the older text of the form, the state the restore saved brings the new one
foreach( [ 'both languages' => [ 'Neuer Formtext', 'New form text' ], 'only English' => [ null, 'Only the new English text' ] ] as $what => [ $newDe, $newEn ] ) {

	$begin( $bare );
	Theme::activate( $appData, 'own', 'ft-words', Theme::stamp( $appData ) );
	$older = Theme::activate( $appData, 'own', 'ft-words-b', Theme::stamp( $appData ) );
	Theme::activate( $appData, 'own', 'ft-words', Theme::stamp( $appData ) );
	$wrote = Theme::write( $appData, [ 'blocks/ft-alt/text/en_US.json' => $json( [ 'title' => $newEn ] ) ] + ( $newDe === null ? [] : [ 'blocks/ft-alt/text/de_DE.json' => $json( [ 'title' => $newDe ] ) ] ), Theme::stamp( $appData ) );
	$off();
	$one = Theme::restore( $appData, $older['state'], Theme::stamp( $appData ) );
	$two = Theme::restore( $appData, $one['state'], Theme::stamp( $appData ) );
	$on();
	check( 'a state of the same theme put back while the form rests, then the state that put-back saved: the form shows the text the working theme says, not that of the older state (changed in '. $what. ')',
		$wrote['problem'] === null && $one['problem'] === null && $two['problem'] === null && $both( $wordKey( 'ft-alt' ), $newDe ?? 'Anderer Titel', $newEn ) === true );
}

// A hold that has no fingerprint (a map written before the fingerprints) takes nothing from a state
$begin( $bare );
Theme::activate( $appData, 'own', 'ft-words', Theme::stamp( $appData ) );
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ $wordKey( 'ft-alt' ) => $said ], true );
$saved = Theme::activate( $appData, 'own', 'ft-words-b', Theme::stamp( $appData ) );
Theme::activate( $appData, 'own', 'ft-words', Theme::stamp( $appData ) );
$off();
$stored = (array) include $mapFile;
unset( $stored['resting']['footer']['ft-alt']['print'], $stored['resting']['footer']['ft-alt']['current'] );
file_put_contents( $mapFile, '<?php return '. var_export( $stored, true ). ';' );
$back = Theme::restore( $appData, $saved['state'], Theme::stamp( $appData ) );
$on();
check( 'a hold with no fingerprint takes no text of a state put back while the form rests: the form comes back with the text of the theme', $back['problem'] === null && ( ftText( $appData, 'de_DE' )[$wordKey( 'ft-alt' )] ?? null ) === 'Anderer Titel' );

$begin( $bare );
Theme::activate( $appData, 'own', 'ft-words', Theme::stamp( $appData ) );
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ $wordKey( 'ft-alt' ) => $said ], true );
$saved = Theme::activate( $appData, 'own', 'ft-words-b', Theme::stamp( $appData ) );
Theme::activate( $appData, 'own', 'ft-words', Theme::stamp( $appData ) );
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ $wordKey( 'ft-alt' ) => $later ], true );
$off();
$back = Theme::restore( $appData, $saved['state'], Theme::stamp( $appData ) );
$on();
check( 'a text a person wrote after the state was saved and before the form came to rest stays when the state is put back while it rests', $back['problem'] === null && ( ftText( $appData, 'de_DE' )[$wordKey( 'ft-alt' )] ?? null ) === $later );

// A language goes while the form rests: the held text of that language is not laid
$start( ftWords() );
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ $wordKey( 'ft-alt' ) => $said ], true );
$off();
ninoUser( $appData, 'dev@example.com' );
[ $added ] = ninoCall( $appData, [ \Nino\Modules\Language\Admin::class, 'apiAddLocale' ], [ 'locale' => 'it_IT' ] );
[ $saved ] = ninoCall( $appData, [ \Nino\Modules\Language\Admin::class, 'apiSave' ], [ 'fields' => [ '/nino/locales/available' => [ 'de_DE', 'it_IT' ] ] ] );
unlink( $private. '/text/en_US.php' );
$appData = ftFresh( $sandbox );
$built = Theme::build( $appData, true );
\Nino\Features::activate( $appData, 'hello' );
$appData = ftFresh( $sandbox );
// What the build would write is asked of the plan: the writer visits the languages of the project only, so that a file says nothing of a language the plan names
$plan = \Nino\Modules\Theme\Frames::plan( $appData, [ 'theme.json' => (string) ftWords()['theme.json'] ] );
$on();
check( 'a language that the project has not when the form is back gets no text of the hold: the plan names the languages of the project only, and the other languages have the held text', $added === 200 && $saved === 200 && $built['problem'] === null
	&& array_keys( $plan['texts']['set']['frame-footer-ft-alt'] ?? [] ) !== [] && array_diff( array_keys( $plan['texts']['set']['frame-footer-ft-alt'] ?? [] ), [ 'de_DE', 'it_IT' ] ) === []
	&& ( ftText( $appData, 'de_DE' )[$wordKey( 'ft-alt' )] ?? null ) === $said );

// A state saved while a form rests holds its texts: the way back after the feature is on brings the text a person wrote. The theme the state is saved under has no form with that word, so the hold ends there
ftOwn( $private, 'ft-other', ftTheme( 'ft-other' ) );
$restedState = static function( ?string $theme = null ) use ( $begin, $off, $wordKey, $said, $keyed, $json, &$appData ): array {

	$begin( $keyed( ftWords(), 'ft-words' ) );
	\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ $wordKey( 'ft-alt' ) => $said ], true );
	$off();

	if( $theme !== null )
		Theme::write( $appData, $keyed( ftWords( 'Text des Themes' ), 'ft-words' ), Theme::stamp( $appData ) );

	return Theme::activate( $appData, 'own', 'ft-other', Theme::stamp( $appData ) );
};
$saved = $restedState();
$kept = \Nino\Modules\Theme\States::builtTexts( $appData, (string) $saved['state'] );
$on();
$back = Theme::restore( $appData, $saved['state'], Theme::stamp( $appData ) );
check( 'a state saved while a form rests holds its category in the file of the built texts, and putting it back after the feature is on brings the text a person wrote, not the text of the theme, and the page that names the word shows it',
	$saved['problem'] === null && $back['problem'] === null && isset( $kept['frame-footer-ft-alt'] ) === true
	&& ( ftText( $appData, 'de_DE' )[$wordKey( 'ft-alt' )] ?? null ) === $said && str_contains( ftVisit( $sandbox, '/fw-ft-alt' ), $said ) === true );

// The theme changed the form while it rested (print differs from current): the state holds no text of that form, and the text of the theme stands
$saved = $restedState( 'changed' );
$kept = \Nino\Modules\Theme\States::builtTexts( $appData, (string) $saved['state'] );
$on();
$back = Theme::restore( $appData, $saved['state'], Theme::stamp( $appData ) );
check( 'a state saved while the theme has changed a form that rests holds no text of that form, and putting it back after the feature is on gives the form the text of the theme, not the older text of a person',
	$saved['problem'] === null && $back['problem'] === null && isset( $kept['frame-footer-ft-alt'] ) === false
	&& ( ftText( $appData, 'de_DE' )[$wordKey( 'ft-alt' )] ?? null ) === 'Text des Themes' );

// A text a person writes into the text file of the form while it rests is newer than the text of the hold, and the state holds it
$begin( $keyed( ftWords(), 'ft-words' ) );
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ $wordKey( 'ft-alt' ) => $said ], true );
$off();
\Nino\Features::mergeText( $appData, '/text/de_DE.php', [ $wordKey( 'ft-alt' ) => $later ], true );
$saved = Theme::activate( $appData, 'own', 'ft-other', Theme::stamp( $appData ) );
$on();
$back = Theme::restore( $appData, $saved['state'], Theme::stamp( $appData ) );
check( 'a text a person wrote into the text file of a form while it rests is in the state saved then, and putting the state back after the feature is on gives the form that text, not the text of the hold',
	$saved['problem'] === null && $back['problem'] === null && ( ftText( $appData, 'de_DE' )[$wordKey( 'ft-alt' )] ?? null ) === $later );

ninoDone( $appData );

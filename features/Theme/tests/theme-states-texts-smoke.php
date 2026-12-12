<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-states-texts-smoke.php	Contract test for the texts of the header and the footer that a state holds: the texts of every frame the build wrote are in the state, and putting the state back
 *																lays them over what the build writes from the form
 *
 *																A. a state holds the texts of the standard frames and of the forms of the words, in each language, in built.json - and none where the build owns nothing
 *																B. a text of the panel of the texts of the standard header and of the form of a word survives another theme and the way back, in both languages, escaped as before
 *																C. the stamps are the build's: a build that changes no form after the way back leaves the texts, a changed form writes its own
 *																D. a state saved before the file was held, a file that is no map, a file over the limit: put back as the theme of the state says, with no problem
 *																E. where the form of the build and the state differ: keys the form has not are not laid, keys the state lacks keep the text of the build, a language the state
 *																	 holds no text of keeps the text of the build
 *																F. the file travels with the backup of the kernel
 *
 *	Usage: php features/Theme/tests/theme-states-texts-smoke.php
 *				 NINO_ROOT=../nino php features/Theme/tests/theme-states-texts-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );

/** Copy a folder with everything in it */
function stCopy( string $from, string $to ): void {

	mkdir( $to, 0755, true );

	foreach( (array) scandir( $from ) as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $from. '/'. $name ) === true ? stCopy( $from. '/'. $name, $to. '/'. $name ) : copy( $from. '/'. $name, $to. '/'. $name );
}

/** Remove a folder this test made */
function stRemove( string $dir ): void {

	foreach( is_dir( $dir ) === true ? (array) scandir( $dir ) : [] as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $dir. '/'. $name ) === true && is_link( $dir. '/'. $name ) === false ? stRemove( $dir. '/'. $name ) : unlink( $dir. '/'. $name );

	@rmdir( $dir );
}

$features = sys_get_temp_dir(). '/nino-theme-states-texts-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static fn() => stRemove( $features ) );

foreach( [ 'Basis', 'Design', 'Theme' ] as $name )
	stCopy( dirname( __DIR__, 2 ). '/'. $name, $features. '/'. $name );

stRemove( $features. '/Theme/tests' );
// This test makes its own themes; the start theme is the business of the unit
stRemove( $features. '/Theme/install' );

defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

use Nino\Modules\Theme;
use Nino\Modules\Theme\States;

$json = static fn( array $data ): string => json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n";
$words = static fn( string $de, string $en ): array => [ 'de_DE' => $de, 'en_US' => $en ];

/** A header with a button, told apart by a sticky bar */
function stHeader( bool $sticky = false ): string {
	return "[header-wrap id=\"header\"". ( $sticky === true ? ' sticky' : '' ). "]\n\t[header-logo]\n\t[header-nav]\n\t[header-actions]\n\t\t[button ~button href=\"~link\" size=\"s\"]\n\t[/header-actions]\n[/header-wrap]\n";
}

/** A footer with a line of text */
function stFooter(): string {
	return "[footer-wrap id=\"footer\"]\n\t[footer-col size=\"100\"]\n\t\t[text ~line]\n\t[/footer-col]\n[/footer-wrap]\n";
}

/**
 *	The files of a theme with a header block (a form for a word, the standard frame is block.tpl) and a footer block
 *
 *	@param		string		$key
 *	@param		string		$button				The text of the button of the header
 *	@param		bool			$sticky				Whether the source of the standard form is another
 *
 *	@return 	array
 */
function stTheme( string $key, string $button = 'Kontakt', bool $sticky = false ): array {

	global $json, $words;

	return [
		'theme.json'	=> $json( [ 'key' => $key, 'version' => '1.0.0', 'name' => $words( 'Probe '. $key, 'Probe '. $key ), 'description' => $words( 'Zum Prüfen.', 'To test.' ), 'license' => 'MIT', 'frames' => [ 'header' => 'st-head', 'footer' => 'st-foot' ] ] ),
		'blocks/st-head/block.json'	=> $json( [ 'name' => $words( 'Kopf', 'Head' ), 'description' => $words( 'Ein Kopf.', 'A head.' ), 'category' => 'header', 'rank' => 10, 'images' => [],
			'label' => $words( 'Voll', 'Full' ), 'variants' => [ 'wide' => [ 'label' => $words( 'Weit', 'Wide' ) ] ] ] ),
		'blocks/st-head/block.tpl'	=> stHeader( $sticky ),
		'blocks/st-head/variants/wide.tpl'	=> stHeader( true ),
		'blocks/st-head/text/de_DE.json'	=> $json( [ 'button' => $button, 'link' => 'page:/' ] ),
		'blocks/st-head/text/en_US.json'	=> $json( [ 'button' => $button. ' EN', 'link' => 'page:/' ] ),
		'blocks/st-foot/block.json'	=> $json( [ 'name' => $words( 'Fuß', 'Foot' ), 'description' => $words( 'Ein Fuß.', 'A foot.' ), 'category' => 'footer', 'rank' => 10, 'images' => [] ] ),
		'blocks/st-foot/block.tpl'	=> stFooter(),
		'blocks/st-foot/text/de_DE.json'	=> $json( [ 'line' => 'Fuß '. $key ] ),
		'blocks/st-foot/text/en_US.json'	=> $json( [ 'line' => 'Foot '. $key ] ),
	];
}

/** Put a theme into the own themes of the project, as a folder */
function stOwn( string $private, string $key, array $files ): void {

	foreach( $files as $path => $bytes ) {
		@mkdir( dirname( $private. '/data/theme/own/'. $key. '/'. $path ), 0755, true );
		file_put_contents( $private. '/data/theme/own/'. $key. '/'. $path, $bytes );
	}
}

/** The next request: the register is read anew and the modules start */
function stRestart( array &$appData ): void {

	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Features::registerParts( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
}

/** The text of a project in a language */
function stText( array &$appData, string $locale ): array {
	return (array) \Nino\Filesystem::getFileContent( $appData, '/text/'. $locale. '.php', [] );
}

/** A text of the panel of the texts, as the panel writes it */
function stPanel( array &$appData, string $locale, string $key, string $text ): void {

	\Nino\Filesystem::mutate( $appData, '/text/'. $locale. '.php', static function( array $content ) use ( $key, $text ): array {
		$content['[['. $key. ']]'] = $text;
		return $content;
	} );
}

/** A request of a visitor to a page of this test, the whole way: the body */
function stVisit( string $sandbox, string $uri ): string {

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

$appData = ninoSandbox( 'theme-states-texts' );
$sandbox = ninoSandboxDir( $appData );
$private = $sandbox. '/private';
$templates = $private. '/templates';
$mapFile = $private. '/data/theme/live/frames.php';

ninoUser( $appData, 'dev@example.com' );

foreach( [ 'basis', 'design', 'theme' ] as $key )
	\Nino\Features::activate( $appData, $key );

$appData['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] );
stRestart( $appData );

@mkdir( $templates, 0755, true );
// The scaffold of a new site, which carries [[header]] and [[footer]] where the frames go
foreach( [ 'html-header.tpl', 'html-footer.tpl' ] as $scaffold )
	copy( $root. '/_admin/install/library/base/templates/'. $scaffold, $templates. '/'. $scaffold );

// A page that draws the standard header and one that draws the form of a word
\Nino\Filesystem::mutate( $appData, '/config.php', static function( array $content ): array {
	$content['/nino/locales/native'] = 'de_DE';
	$content['/nino/http/routes']['GET://st'] = [ 'uri' => '/st', 'body' => '[frame /templates/frame-header]<main>ST-PAGE</main>[frame /templates/frame-footer]' ];
	$content['/nino/http/routes']['GET://st-wide'] = [ 'uri' => '/st-wide', 'body' => '[frame /templates/frame-header-st-head-wide]<main>ST-WIDE</main>' ];
	return $content;
} );

const BUTTON = '/template/frame-header/header/button';
const WIDE = '/template/frame-header-st-head-wide/header/button';
const LINE = '/template/frame-footer/footer/line';
const LINK = '/template/frame-header/header/link';

// A text with markup and a quote in it: the panel of the texts keeps it as it is typed, the page escapes it
$hand = 'Ruf <script>alert("x")</script> an';

stOwn( $private, 'st-a', stTheme( 'st-a' ) );
stOwn( $private, 'st-b', stTheme( 'st-b', 'Zwei' ) );

echo "\nA. What a state holds\n";

// A project that has no theme has no frames: its state is the folder it always was
$none = Theme::activate( $appData, 'own', 'st-a', Theme::stamp( $appData ) );
check( 'the first activation, of a project whose build owned nothing, saves a state with no file of texts of frames', $none['problem'] === null && is_dir( States::path( $appData, $none['state'] ) ) === true
	&& is_file( States::path( $appData, $none['state'] ). '/'. States::BUILT_TEXTS ) === false && States::builtTexts( $appData, $none['state'] ) === [] );
check( 'and the build wrote the standard frames and the forms: the texts of the form are in the files of the texts', ( stText( $appData, 'de_DE' )['[['. BUTTON. ']]'] ?? '' ) === 'Kontakt' && ( stText( $appData, 'de_DE' )['[['. WIDE. ']]'] ?? '' ) === 'Kontakt'
	&& ( stText( $appData, 'en_US' )['[['. BUTTON. ']]'] ?? '' ) === 'Kontakt EN' && ( stText( $appData, 'de_DE' )['[['. LINE. ']]'] ?? '' ) === 'Fuß st-a' );

// A person changes texts in the panel of the texts: the standard header, the form of a word, the footer, and one in the other language
stPanel( $appData, 'de_DE', BUTTON, $hand );
stPanel( $appData, 'de_DE', WIDE, 'Weit von Hand' );
stPanel( $appData, 'en_US', BUTTON, 'By hand' );
stPanel( $appData, 'de_DE', LINE, 'Fuß von Hand' );
$beforeStd = stVisit( $sandbox, '/st' );
$beforeWide = stVisit( $sandbox, '/st-wide' );
check( 'the pages draw the texts of the panel, and the markup in the text is escaped by the same way as every text of the panel', str_contains( $beforeStd, '&lt;script&gt;' ) === true && str_contains( $beforeStd, '<script>alert' ) === false && str_contains( $beforeWide, 'Weit von Hand' ) === true );

$out = Theme::activate( $appData, 'own', 'st-b', Theme::stamp( $appData ) );
$held = States::builtTexts( $appData, $out['state'] );
check( 'a state saved from a project with built frames holds their texts in built.json: the standard header, the form of a word and the footer, each language, the keys as the text files have them',
	$out['problem'] === null && ( $held['frame-header']['de_DE']['[['. BUTTON. ']]'] ?? null ) === $hand && ( $held['frame-header']['en_US']['[['. BUTTON. ']]'] ?? null ) === 'By hand'
	&& ( $held['frame-header-st-head-wide']['de_DE']['[['. WIDE. ']]'] ?? null ) === 'Weit von Hand' && ( $held['frame-footer']['de_DE']['[['. LINE. ']]'] ?? null ) === 'Fuß von Hand'
	&& ( $held['frame-header-st-head']['de_DE']['[[/template/frame-header-st-head/header/button]]'] ?? null ) === 'Kontakt' );
check( 'no text of another template is in it, and the folder of the state is the files it had and built.json', array_diff( array_keys( $held ), [ 'frame-header', 'frame-header-st-head', 'frame-header-st-head-wide', 'frame-footer', 'frame-footer-st-foot' ] ) === []
	&& array_values( array_diff( (array) scandir( States::path( $appData, $out['state'] ) ), [ '.', '..' ] ) ) === [ 'built.json', 'design.json', 'state.json', 'theme' ]
	&& ( stText( $appData, 'de_DE' )['[['. BUTTON. ']]'] ?? '' ) === 'Zwei' && ( stText( $appData, 'de_DE' )['[['. LINE. ']]'] ?? '' ) === 'Fuß st-b' );

echo "\nB. The way back brings the texts\n";

$back = Theme::restore( $appData, $out['state'], Theme::stamp( $appData ) );
check( 'the state put back brings the text of the standard header and of the form of a word in German, the text in English and the text of the footer, and says no problem',
	$back['problem'] === null && ( stText( $appData, 'de_DE' )['[['. BUTTON. ']]'] ?? null ) === $hand && ( stText( $appData, 'de_DE' )['[['. WIDE. ']]'] ?? null ) === 'Weit von Hand'
	&& ( stText( $appData, 'en_US' )['[['. BUTTON. ']]'] ?? null ) === 'By hand' && ( stText( $appData, 'de_DE' )['[['. LINE. ']]'] ?? null ) === 'Fuß von Hand' && Theme::current( $appData )['theme']['key'] === 'st-a' );
check( 'the pages draw what they drew before the other theme, byte for byte', stVisit( $sandbox, '/st' ) === $beforeStd && stVisit( $sandbox, '/st-wide' ) === $beforeWide );
check( 'a text of the form the panel did not change is the text of the form', ( stText( $appData, 'en_US' )['[['. WIDE. ']]'] ?? null ) === 'Kontakt EN' );

echo "\nC. The stamps are the build's\n";

$map = (array) @include $mapFile;
$stamps = $map['stamps'] ?? [];
$built = Theme::build( $appData, true );
check( 'a build that changes no form after the way back leaves the texts as they are, and the stamps', $built['problem'] === null && ( stText( $appData, 'de_DE' )['[['. BUTTON. ']]'] ?? null ) === $hand && ( stText( $appData, 'de_DE' )['[['. WIDE. ']]'] ?? null ) === 'Weit von Hand'
	&& ( stText( $appData, 'en_US' )['[['. BUTTON. ']]'] ?? null ) === 'By hand' && ( (array) @include $mapFile )['stamps'] === $stamps );
$put = Theme::write( $appData, stTheme( 'st-a' ), Theme::stamp( $appData ) );
check( 'so does a write of the working theme that holds the same forms', $put['problem'] === null && ( stText( $appData, 'de_DE' )['[['. BUTTON. ']]'] ?? null ) === $hand && ( stText( $appData, 'de_DE' )['[['. LINE. ']]'] ?? null ) === 'Fuß von Hand' );
$put = Theme::write( $appData, stTheme( 'st-a', 'Neu' ), Theme::stamp( $appData ) );
check( 'a form that is changed in the working theme writes its own texts: the text of the panel is replaced by the text of the form', $put['problem'] === null && ( stText( $appData, 'de_DE' )['[['. BUTTON. ']]'] ?? null ) === 'Neu' );

echo "\nD. A state without the texts, and one with a file that cannot be read\n";

// An older state: the same state as above, saved before the file was held
Theme::activate( $appData, 'own', 'st-a', Theme::stamp( $appData ) );
stPanel( $appData, 'de_DE', BUTTON, 'Eigener Text' );
$older = Theme::activate( $appData, 'own', 'st-b', Theme::stamp( $appData ) );
unlink( States::path( $appData, $older['state'] ). '/'. States::BUILT_TEXTS );
$back = Theme::restore( $appData, $older['state'], Theme::stamp( $appData ) );
check( 'a state with no file of texts of frames is put back as the theme of the state says: no problem, the text of the form', $back['problem'] === null && States::builtTexts( $appData, $older['state'] ) === []
	&& ( stText( $appData, 'de_DE' )['[['. BUTTON. ']]'] ?? null ) === 'Kontakt' && is_file( $templates. '/frame-header.tpl' ) === true );

stPanel( $appData, 'de_DE', BUTTON, 'Eigener Text' );
$broken = Theme::activate( $appData, 'own', 'st-b', Theme::stamp( $appData ) );
file_put_contents( States::path( $appData, $broken['state'] ). '/'. States::BUILT_TEXTS, '{ this is no json' );
$back = Theme::restore( $appData, $broken['state'], Theme::stamp( $appData ) );
check( 'a file that is no json is no text: the state is put back, the text of the form stands, nothing is refused', $back['problem'] === null && States::builtTexts( $appData, $broken['state'] ) === [] && ( stText( $appData, 'de_DE' )['[['. BUTTON. ']]'] ?? null ) === 'Kontakt' );

stPanel( $appData, 'de_DE', BUTTON, 'Eigener Text' );
$big = Theme::activate( $appData, 'own', 'st-b', Theme::stamp( $appData ) );
file_put_contents( States::path( $appData, $big['state'] ). '/'. States::BUILT_TEXTS, $json( [ 'frame-header' => [ 'de_DE' => [ '[['. BUTTON. ']]' => 'Eigener Text', '[[/template/frame-header/header/pad]]' => str_repeat( 'x', 1048576 ) ] ] ] ) );
$back = Theme::restore( $appData, $big['state'], Theme::stamp( $appData ) );
check( 'a file over the limit of the texts of a state holds none: the state is put back, the text of the form stands', $back['problem'] === null && States::builtTexts( $appData, $big['state'] ) === [] && ( stText( $appData, 'de_DE' )['[['. BUTTON. ']]'] ?? null ) === 'Kontakt' );

// What is read of a file that is a map: only the templates the build writes, only keys of the template, only strings, only languages by their form
stPanel( $appData, 'de_DE', BUTTON, 'Eigener Text' );
$odd = Theme::activate( $appData, 'own', 'st-b', Theme::stamp( $appData ) );
file_put_contents( States::path( $appData, $odd['state'] ). '/'. States::BUILT_TEXTS, $json( [
	'frame-header'	=> [ 'de_DE' => [ '[['. BUTTON. ']]' => 'Gelesen', '[[/template/frame-footer/footer/line]]' => 'Fremder Schlüssel', '[[/template/frame-header/header/n]]' => 5, 'plain' => 'kein Schlüssel' ], 'de' => [ '[['. BUTTON. ']]' => 'Falsche Sprache' ] ],
	'page-home'			=> [ 'de_DE' => [ '[[/template/page-home/a/b]]' => 'Seite' ] ],
	'frame-footer'	=> 'no map',
] ) );
check( 'the reader answers only the keys of the template the build writes, strings, languages in their form', States::builtTexts( $appData, $odd['state'] ) === [ 'frame-header' => [ 'de_DE' => [ '[['. BUTTON. ']]' => 'Gelesen' ] ] ] );

echo "\nE. The form of the build and the state differ\n";

// The state holds a key the form has not (a rest in the text files) and lacks a key the form has; the build is of the same theme
Theme::activate( $appData, 'own', 'st-a', Theme::stamp( $appData ) );
stPanel( $appData, 'de_DE', BUTTON, 'Wieder da' );
stPanel( $appData, 'de_DE', '/template/frame-header/header/rest', 'Ein Rest' );
\Nino\Filesystem::mutate( $appData, '/text/de_DE.php', static function( array $content ): array {
	unset( $content['[['. LINK. ']]'] );
	return $content;
} );
$odd = Theme::activate( $appData, 'own', 'st-b', Theme::stamp( $appData ) );
$held = States::builtTexts( $appData, $odd['state'] );
// A language the project gets after the state was saved
[ $langStatus ] = ninoCall( $appData, [ \Nino\Modules\Language\Admin::class, 'apiAddLocale' ], [ 'locale' => 'it_IT' ] );
Theme::build( $appData, true );
$back = Theme::restore( $appData, $odd['state'], Theme::stamp( $appData ) );
check( 'the state held the rest and no link of the button', ( $held['frame-header']['de_DE']['[[/template/frame-header/header/rest]]'] ?? null ) === 'Ein Rest' && isset( $held['frame-header']['de_DE']['[['. LINK. ']]'] ) === false );
check( 'a key the form of the build has not is not laid: no text stands in the files that no template reads', $back['problem'] === null && array_key_exists( '[[/template/frame-header/header/rest]]', stText( $appData, 'de_DE' ) ) === false
	&& ( stText( $appData, 'de_DE' )['[['. BUTTON. ']]'] ?? null ) === 'Wieder da' );
check( 'a key of the form that the state lacks has the text of the build', ( stText( $appData, 'de_DE' )['[['. LINK. ']]'] ?? null ) === 'page:/' );
check( 'a language the state holds no text of has the texts of the build, and the build wrote them', $langStatus === 200 && ( stText( $appData, 'it_IT' )['[['. BUTTON. ']]'] ?? null ) === 'Kontakt' && ( stText( $appData, 'it_IT' )['[['. LINE. ']]'] ?? null ) === 'Fuß st-a' );

echo "\nG. Only what the build of the restore wrote is laid\n";

// A state of theme A with a text of the panel; the text is changed after it; the state of the very same theme is put back: the build changes no form, so the later text stays
Theme::activate( $appData, 'own', 'st-a', Theme::stamp( $appData ) );
stPanel( $appData, 'de_DE', BUTTON, 'T0' );
$same = Theme::activate( $appData, 'own', 'st-b', Theme::stamp( $appData ) );
Theme::activate( $appData, 'own', 'st-a', Theme::stamp( $appData ) );
stPanel( $appData, 'de_DE', BUTTON, 'T1' );
$back = Theme::restore( $appData, $same['state'], Theme::stamp( $appData ) );
check( 'a state of the theme that is the working theme, with the same form, leaves the text a person wrote after the state was saved', $back['problem'] === null && ( stText( $appData, 'de_DE' )['[['. BUTTON. ']]'] ?? null ) === 'T1' );

// The form is changed in the working theme, then the state is put back: the build writes the form of the state, and the texts of the state come with it
Theme::write( $appData, stTheme( 'st-a', 'Neu' ), Theme::stamp( $appData ) );
$back = Theme::restore( $appData, $same['state'], Theme::stamp( $appData ) );
check( 'a form changed in the working theme and the state put back: the build writes the form of the state and the text of the state is laid over it', $back['problem'] === null && ( stText( $appData, 'de_DE' )['[['. BUTTON. ']]'] ?? null ) === 'T0' );

// The state of theme A with a text of the panel, then another theme, then a second theme of the form of A, then the state: the texts are the texts of the form, so the text of the state comes back
Theme::activate( $appData, 'own', 'st-a', Theme::stamp( $appData ) );
stPanel( $appData, 'de_DE', BUTTON, 'T0' );
$via = Theme::activate( $appData, 'own', 'st-b', Theme::stamp( $appData ) );
Theme::activate( $appData, 'own', 'st-a', Theme::stamp( $appData ) );
$back = Theme::restore( $appData, $via['state'], Theme::stamp( $appData ) );
check( 'another theme and then a theme of the same form between: the text of the state is laid, since nobody changed the texts of the form', $back['problem'] === null && ( stText( $appData, 'de_DE' )['[['. BUTTON. ']]'] ?? null ) === 'T0' );

// One language is the text of the form and the other was changed after the state: the first is laid, the second stays
Theme::activate( $appData, 'own', 'st-a', Theme::stamp( $appData ) );
stPanel( $appData, 'de_DE', BUTTON, 'D0' );
stPanel( $appData, 'en_US', BUTTON, 'E0' );
$two = Theme::activate( $appData, 'own', 'st-b', Theme::stamp( $appData ) );
Theme::activate( $appData, 'own', 'st-a', Theme::stamp( $appData ) );
stPanel( $appData, 'en_US', BUTTON, 'E1' );
$back = Theme::restore( $appData, $two['state'], Theme::stamp( $appData ) );
check( 'a language whose texts are the texts of the form gets the text of the state, the language a person changed after the state keeps its text', $back['problem'] === null && ( stText( $appData, 'de_DE' )['[['. BUTTON. ']]'] ?? null ) === 'D0' && ( stText( $appData, 'en_US' )['[['. BUTTON. ']]'] ?? null ) === 'E1' );

// A text file that cannot be written: laying answers false (a directory stands where the file of the language is)
$file = $private. '/text/en_US.php';
$kept = (string) file_get_contents( $file );
unlink( $file );
mkdir( $file );
$failed = \Nino\Modules\Theme\Frames::relay( $appData, [ 'frame-header' => [ 'en_US' => [ '[['. BUTTON. ']]' => 'X' ] ] ] );
rmdir( $file );
file_put_contents( $file, $kept );
check( 'a text file that cannot be written is the answer false', $failed === false );

echo "\nF. The backup of the kernel\n";

$manifest = array_values( \Nino\Backup::manifest( $appData ) );
check( 'the file is below data/theme/ with the state, so the backup of the kernel holds it and a restore of the backup brings it back', in_array( 'data/theme/states/'. $two['state']. '/'. States::BUILT_TEXTS, $manifest, true ) === true );

ninoDone( $appData );

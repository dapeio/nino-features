<?php
declare(strict_types=1);

/**
 *	Nino features
 *	design-css-smoke.php	Contract test for the own css of the project in the feature Design - the tab "Own CSS", the file private/assets/style.css
 *												and the right that writes it:
 *
 *													A. the pieces: the tab, its right and its words, the actions, the files of the tab, the file at one place
 *													B. the right: every action with it, with the right of the panel alone, with none; no tab without it; a request that failed its token
 *													C. the text: what is read, what is written and where, the stamp, a second session, a path that is not asked for
 *													D. what is refused: the size, the bytes that are no text, what could end a style element, braces that are not closed - and what is not
 *													E. the website: the file is a file of the bundle in the layer project, the stylesheet of the brand stands behind it, the stamp of the
 *													   bundle moves, and values that are saved or put back leave the file as it is
 *													F. the preview: the text as it is typed, for the session and the account that hold the token, the public bundle untouched, and a
 *													   draft of the brand and one of the css that leave each other's file alone
 *													G. the codes the tab sends and the sentences it has
 *													H. the script of the tab, over a stand-in of the page
 *
 *												Runs against an isolated sandbox directory with the feature Design on and nothing beside it.
 *
 *	Usage: php features/Design/tests/design-css-smoke.php
 *				 NINO_ROOT=../nino php features/Design/tests/design-css-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

use Nino\Modules\Design;
use Nino\Modules\Design\ProjectCss;

$featureDir	= dirname( __DIR__ );
$sandboxes	= [];

const CSS_BUNDLE = '/.cache/style.css';
const CSS_MARK = '.project-own-mark { color: rgb( 1 2 3 ); }';

/**
 *	Boot a site the way \Nino\init() does: the modules it lists, the files it names for the bundles, then the init() of every module
 *
 *	@param		array 		&$appData			(reference) A sandbox's app data
 *	@param		bool			$design				Whether the feature is on
 *
 *	@return 	void
 */
function cssBoot( array &$appData, bool $design = true ): void {

	// The bundle of a project as the setup leaves it: the kernel's stylesheet and the project's own
	$appData['/nino/html/assets'] = [ CSS_BUNDLE => [ '/_nino/Nino.css', '/assets/style.css' ], '/.cache/script.js' => [ '/_nino/Nino.js' ] ];
	$listed = (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] );
	$appData['/nino/modules'] = array_values( array_unique( array_merge( [ '\\Nino\\Modules\\Assets' ], $design === true ? $listed : array_diff( $listed, [ '\\Nino\\Modules\\Design' ] ) ) ) );

	\Nino\Html::init( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
}

/**
 *	A site as a sandbox of its own, with an account that holds the right of the panel and the right of the own css
 *
 *	@return 	array											$appData
 */
function cssSite(): array {

	global $root, $sandboxes;

	$appData = ninoSandbox( 'design-css' );
	$dir = ninoSandboxDir( $appData );
	$sandboxes[] = $dir;
	mkdir( $dir. '/_nino', 0755, true );
	copy( $root. '/_nino/Nino.css', $dir. '/_nino/Nino.css' );
	check( 'the feature is switched on in the project', \Nino\Features::activate( $appData, 'design' ) === true );
	cssBoot( $appData );
	ninoUser( $appData, 'writer@example.com', [ Design::PERM, Design::CSS_PERM ] );

	// The first request of the workbench of a day writes what the workbench writes of itself - the daily backup, the words of its base unit -, which is nobody's matter here
	cssCall( $appData, 'design/css' );

	return $appData;
}

/**
 *	The same project as another request: the files stay, everything a request builds is built anew
 *
 *	@param		array			$old					The app data of the project
 *	@param		bool			$design				Whether the feature is on
 *
 *	@return 	array											$appData
 */
function cssReboot( array $old, bool $design = true ): array {

	$new = [ './nino/uid' => $old['./nino/uid'] ];
	\Nino\AppData::prepare( $new );

	foreach( [ './nino/filesystem/path', './nino/filesystem/configpath', './nino/filesystem/contentpath', './nino/filesystem/publicpath', './nino/locales/current', '/nino/locales/native', '/nino/locales/available', '/nino/dir', '/nino/install/texts', './nino/test/sandbox', '/nino/auth/user', './nino/auth/current' ] as $key )
		if( isset( $old[$key] ) === true )
			$new[$key] = $old[$key];

	cssBoot( $new, $design );

	return $new;
}

/**
 *	One action of the API, as the workbench posts it
 *
 *	@param		array 		&$appData			(reference) A project
 *	@param		string		$action				eg. 'design/css-save'
 *	@param		array			$data
 *	@param		int				$before				The status the request has when the action is reached: 403 for one that failed its token
 *
 *	@return 	array											[ status, body ]
 */
function cssCall( array &$appData, string $action, array $data = [], int $before = 200 ): array {

	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data + [ 'locale' => 'en_US' ], $action, $before );

	return [ $status, is_array( $body ) === true ? json_decode( (string) json_encode( $body ), true ) : $body ];
}

/** Every file of the sandbox, path => hash of its bytes, but what a request writes whatever it does: the log, the locks, the cache, the backups, the drafts */
function cssFiles( array &$appData ): array {

	$dir = ninoSandboxDir( $appData );
	$out = [];

	foreach( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) ) as $file )
		if( $file->isFile() === true && preg_match( '~^/(?:private/data/(?:\.locks|cache|logs|backups|\.preview)|private/\.?logs)|/logs\.[0-9-]+\.php$~', substr( (string) $file, strlen( $dir ) ) ) !== 1 )
			$out[substr( (string) $file, strlen( $dir ) )] = hash_file( 'sha256', (string) $file );

	ksort( $out );

	return $out;
}

/** The text of the block of a layer in a bundle: from its @layer line to the next one */
function cssBlock( string $bundle, string $layer ): string {

	$at = strpos( $bundle, '@layer '. $layer. ' {' );

	if( $at === false )
		return '';

	$end = strpos( $bundle, '@layer ', $at + 1 );

	return substr( $bundle, $at, $end === false ? null : $end - $at );
}

$site = cssSite();
$sheet = ninoSandboxDir( $site ). '/private/assets/style.css';
$brand = ninoSandboxDir( $site ). '/private/assets/brand.css';
$save = static function( string $css, ?string $base = null, bool $force = false ) use ( &$site ): array {

	$base ??= hash( 'sha256', (string) @file_get_contents( ninoSandboxDir( $site ). '/private/assets/style.css' ) );

	return cssCall( $site, 'design/css-save', [ 'css' => $css, 'base' => $base, 'force' => $force ] );
};

// ---------------------------------------------------------------------------------------------------------------------------------
echo "A. The pieces\n";

$tabs = \Nino\Admin\Admin::panels( $site )['design']['tabs'] ?? [];
$words = [ 'en_US' => require $featureDir. '/text/en_US.php', 'de_DE' => require $featureDir. '/text/de_DE.php' ];
$script = (string) file_get_contents( $featureDir. '/assets/admin-css.js' );
preg_match_all( "/\\bword\\(\\s*'([a-z0-9\\/-]+)'/", $script, $asked );
$keys = array_merge( array_map( static fn( string $key ): string => '/_admin/design/css/'. $key, array_filter( array_unique( $asked[1] ), static fn( string $key ): bool => str_ends_with( $key, '/' ) === false ) ), [ ProjectCss::nav()[1], ProjectCss::tab() ] );
$missing = array_filter( $keys, static fn( string $key ): bool => ( $words['en_US']['[['. $key. ']]'] ?? '' ) === '' || ( $words['de_DE']['[['. $key. ']]'] ?? '' ) === '' );

check( 'the panel Design has the tab of the own css under the right /_admin/design/css - which is not the right of the panel -, with the label of the right and the name of the tab as words of both languages',
	( $tabs['design-css']['perm'] ?? '' ) === '/_admin/design/css' && Design::CSS_PERM !== Design::PERM && $tabs['design-css']['class'] === ProjectCss::class && $tabs['design-css']['panes'] === [ 'design-css-list' ] && $tabs['design-css']['parent'] === 'design'
	&& $tabs['design-css']['addressTab'] === 'css' && ( $words['en_US']['[['. ProjectCss::nav()[1]. ']]'] ?? '' ) !== ( $words['en_US']['[['. ProjectCss::tab(). ']]'] ?? '' ) && $missing === [] );

$assets = ProjectCss::assets();

check( 'the tab brings three actions and two files of the feature, a script that every word of is a fill of both languages and a stylesheet scoped to the mount of the tab',
	array_keys( ProjectCss::actions() ) === [ 'design/css', 'design/css-save', 'design/css-preview' ] && count( $assets ) === 2 && str_ends_with( $assets[0], '/features/Design/assets/admin-css.js' ) === true && str_ends_with( $assets[1], '/features/Design/assets/admin-css.css' ) === true
	&& is_file( $featureDir. '/assets/admin-css.js' ) === true && is_file( $featureDir. '/assets/admin-css.css' ) === true && count( $asked[1] ) > 4 && str_contains( $script, "const MOUNT = 'design-css-list';" ) === true
	&& preg_match_all( '/^(?:#design-css-list[^{]*)\{/m', (string) file_get_contents( $featureDir. '/assets/admin-css.css' ) ) === preg_match_all( '/^[^\s@\/*}][^{]*\{/m', (string) file_get_contents( $featureDir. '/assets/admin-css.css' ) ) );

check( 'the actions of the tab are those of the panel\'s registry beside the actions of the panel, and the kernel knows each by its own name',
	array_diff( array_keys( ProjectCss::actions() ), array_keys( \Nino\Admin\Admin::actions( $site ) ) ) === [] && array_intersect( array_keys( ProjectCss::actions() ), array_keys( \Nino\Modules\Design\Admin::actions() ) ) === [] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nB. The right\n";

/** The statuses of the three actions for the account that is signed in: reading, saving with the stamp of the empty text, and a preview */
$statuses = static fn(): array => [ cssCall( $GLOBALS['site'], 'design/css' )[0], cssCall( $GLOBALS['site'], 'design/css-save', [ 'css' => CSS_MARK, 'base' => hash( 'sha256', '' ) ] )[0], cssCall( $GLOBALS['site'], 'design/css-preview', [ 'css' => CSS_MARK ] )[0] ];

ninoUser( $site, 'panel@example.com', [ Design::PERM ] );
$panels = \Nino\Admin\Admin::visiblePanels( $site );
$shown = array_keys( $panels['design']['tabs'] ?? [] );
$before = cssFiles( $site );
$denied = $statuses();

check( 'an account with the right of the panel and not the right of the own css has the panel and no tab of the own css, and every action of the tab is refused - 403 - with nothing written',
	isset( $panels['design'] ) === true && in_array( 'design-css', $shown, true ) === false && $denied === [ 403, 403, 403 ] && cssFiles( $site ) === $before && is_file( $sheet ) === false );

ninoUser( $site, 'nothing@example.com', [] );
$before = cssFiles( $site );

check( 'an account with no right has no panel and no tab, and every action of the tab is refused - 403 - with nothing written', isset( \Nino\Admin\Admin::visiblePanels( $site )['design'] ) === false && $statuses() === [ 403, 403, 403 ] && cssFiles( $site ) === $before && is_file( $sheet ) === false );

$offered = array_values( array_filter( \Nino\Modules\Users\Admin::permOptions( $site ), static fn( array $option ): bool => $option['perm'] === Design::CSS_PERM ) );

check( 'the right is offered to the roles with its own label - write the own css of the project - apart from the right of the panel, which it is not part of and which no role has by itself: the editor role has neither',
	count( $offered ) === 1 && $offered[0]['label'] === ProjectCss::nav()[1] && $offered[0]['offered'] === true && in_array( Design::CSS_PERM, \Nino\Modules\Users\Roles::defaults( $site )['editor']['perms'], true ) === false
	&& in_array( Design::PERM, \Nino\Modules\Users\Roles::defaults( $site )['editor']['perms'], true ) === false );

ninoUser( $site, 'full@example.com' );

check( 'full access has the right as it has every right: the tab is in the pane and the actions answer',
	in_array( 'design-css', array_keys( \Nino\Admin\Admin::visiblePanels( $site )['design']['tabs'] ?? [] ), true ) === true && $statuses() === [ 200, 200, 200 ] );
unlink( $sheet );

ninoUser( $site, 'css-only@example.com', [ Design::CSS_PERM ] );
$panels = \Nino\Admin\Admin::visiblePanels( $site );

check( 'the right of the own css is a right of its own: an account that has it and not the right of the panel is shown the panel with the tab alone - no screen of its own - and reads, writes and previews, and the actions of the panel are refused',
	array_keys( $panels['design']['tabs'] ?? [] ) === [ 'design-css' ] && ( $panels['design']['own'] ?? true ) === false && $statuses() === [ 200, 200, 200 ]
	&& [ cssCall( $site, 'design/open' )[0], cssCall( $site, 'design/save', [ 'values' => [], 'base' => '' ] )[0], cssCall( $site, 'design/preview', [ 'values' => [] ] )[0] ] === [ 403, 403, 403 ] );
unlink( $sheet );

ninoUser( $site, 'writer2@example.com', [ Design::PERM, Design::CSS_PERM ] );
$before = cssFiles( $site );
$untoken = [ cssCall( $site, 'design/css', [], 403 )[0], cssCall( $site, 'design/css-save', [ 'css' => CSS_MARK, 'base' => hash( 'sha256', '' ) ], 403 )[0], cssCall( $site, 'design/css-preview', [ 'css' => CSS_MARK ], 403 )[0] ];
$direct = static fn( string $method, array $data ): int => ninoCall( $GLOBALS['site'], [ ProjectCss::class, $method ], $data, null, 403 )[0];

check( 'a request that failed its token is refused by each of the three actions - by the dispatcher of the workbench and by the action itself - and nothing is written',
	$untoken === [ 403, 403, 403 ] && [ $direct( 'apiCss', [] ), $direct( 'apiSave', [ 'css' => CSS_MARK, 'base' => '' ] ), $direct( 'apiPreview', [ 'css' => CSS_MARK ] ) ] === [ 403, 403, 403 ] && cssFiles( $site ) === $before && is_file( $sheet ) === false );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nC. The text\n";

// The pages a preview may show: the routes that answer html, not the wildcards and not an error
$site['/nino/http/routes']['GET://'] = [ 'uri' => '/', 'body' => '<p>Home</p>' ];
$site['/nino/http/routes']['GET://about'] = [ 'uri' => '/about', 'body' => '<p>About</p>' ];
$site['/nino/http/routes']['GET://blog/*'] = [ 'uri' => '/blog/*', 'body' => '<p>Post</p>' ];
$site['/nino/http/routes']['GET://gone'] = [ 'uri' => '/gone', 'body' => '<p>Gone</p>', 'statusCode' => 404 ];

$before = cssFiles( $site );
[ $status, $read ] = cssCall( $site, 'design/css' );

check( 'the text of a project that has none is empty with the stamp of the empty text, the limit and the pages of the preview - the paths of the routes that answer html, with no wildcard and none that answers an error; asking writes nothing - no file, no lock that stays',
	$status === 200 && $read['css'] === '' && $read['stamp'] === hash( 'sha256', '' ) && $read['max'] === 262144 && $read['exists'] === false && $read['problem'] === '' && array_column( $read['pages'], 'path' ) === [ '/', '/about' ] && cssFiles( $site ) === $before && is_file( $sheet ) === false
	&& array_filter( array_keys( cssFiles( $site ) ), static fn( string $path ): bool => str_starts_with( $path, '/private/assets/' ) === true ) === [] );

// A file that is there already - what the setup leaves, or what somebody wrote by hand - is what the tab shows, whatever the rule says of it
$hand = static function( string $css ) use ( &$site ): array {
	\Nino\Filesystem::putFileContent( $site, '/assets/style.css', $css );

	return cssCall( $site, 'design/css' )[1];
};
$markup = $hand( "<!-- old -->\na { color: red; }\n" );
$open = $hand( "a { color: red;\n" );
$setup = $hand( (string) file_get_contents( $root. '/_admin/install/library/frame/assets/style.css' ) );
$hand( "<!-- old -->\na { color: red; }\n" );
[ $keepsMarkup ] = $save( "<!-- old -->\na { color: red; }\n", hash( 'sha256', "<!-- old -->\na { color: red; }\n" ) );
$onDisk = (string) file_get_contents( $sheet );
$hand( "<!-- old -->\na { color: red; }\n" );
[ $fixedStatus ] = $save( "a { color: red; }\n", hash( 'sha256', "<!-- old -->\na { color: red; }\n" ) );

check( 'a file that breaks the rule - a comment mark of html, braces that are not closed - is shown as it is, and it is saved only when the text keeps the rule; what the setup leaves in the file is shown as well; nothing is replaced that was not shown',
	$markup['css'] === "<!-- old -->\na { color: red; }\n" && $markup['problem'] === '' && $open['css'] === "a { color: red;\n" && $open['problem'] === '' && $setup['css'] !== '' && $setup['problem'] === '' && str_contains( $setup['css'], 'This site\'s own stylesheet' ) === true
	&& $keepsMarkup === 400 && $onDisk === "<!-- old -->\na { color: red; }\n" && $fixedStatus === 200 && file_get_contents( $sheet ) === "a { color: red; }\n" );

$big = $hand( str_repeat( 'a', 262145 ) );
$nul = $hand( "a { content: \"\0\"; }" );
$utf = $hand( "a { content: \"\xff\"; }" );

check( 'a file that cannot be shown - longer than the limit, with a NUL byte, with bytes that are no utf-8 - is not shown: the answer names the rule and has no text, and the stamp is the one of the bytes that are there, so that a save is made over what was not seen only by one who says so with force',
	$big['css'] === '' && $big['problem'] === 'design_css_big' && $nul['css'] === '' && $nul['problem'] === 'design_css_nul' && $utf['css'] === '' && $utf['problem'] === 'design_css_utf8'
	&& $big['stamp'] === hash( 'sha256', str_repeat( 'a', 262145 ) ) && $big['exists'] === true );
unlink( $sheet );

$before = cssFiles( $site );
$text = "/* Own css */\n". CSS_MARK. "\nbody { margin: 0; }\n";
[ $status, $saved ] = $save( $text );

check( 'a text that is saved is the file, byte for byte: private/assets/style.css, and the answer gives the stamp of those bytes - which is what the next read gives',
	$status === 200 && $saved['saved'] === true && file_get_contents( $sheet ) === $text && $saved['stamp'] === hash( 'sha256', $text ) && cssCall( $site, 'design/css' )[1]['stamp'] === $saved['stamp'] && cssCall( $site, 'design/css' )[1]['css'] === $text );

$after = cssFiles( $site );

check( 'and the file is the one place it is written to: nothing else of the project changed but that file - not config.php, not a template, not the stylesheet of the brand, not the values',
	array_keys( array_diff_assoc( $after, $before ) ) === [ '/private/assets/style.css' ] && array_diff_key( $before, $after ) === [] );

$before = cssFiles( $site );
[ $status ] = cssCall( $site, 'design/css-save', [ 'css' => "a { color: red; }\n", 'base' => hash( 'sha256', $text ), 'file' => '../../config.php', 'path' => '/config.php', 'target' => '/templates/page-home.tpl', 'sheet' => '/assets/brand.css' ] );
$after = cssFiles( $site );

check( 'no path, name or file of the request is read: a request that names others writes the one file and nothing else',
	$status === 200 && array_keys( array_diff_assoc( $after, $before ) ) === [ '/private/assets/style.css' ] && file_get_contents( $sheet ) === "a { color: red; }\n" );

[ $status, $second ] = $save( "b { color: blue; }\n", hash( 'sha256', "a { color: red; }\n" ) );
[ $stale, $changed ] = $save( "c { color: green; }\n", hash( 'sha256', "a { color: red; }\n" ) );
[ $noBase ] = cssCall( $site, 'design/css-save', [ 'css' => "d { color: gray; }\n" ] );
$onFile = (string) file_get_contents( $sheet );
[ $forced ] = $save( "e { color: black; }\n", hash( 'sha256', 'something else' ), true );

check( 'a save is made on the stamp the text was opened with: the first session that saves wins, the second is 409 and its text is not written - the answer says so with its code - and a save that names no stamp is the same; force writes over what is there',
	$status === 200 && $stale === 409 && $changed['code'] === 'design_css_changed' && $noBase === 409 && $onFile === "b { color: blue; }\n" && $forced === 200 && file_get_contents( $sheet ) === "e { color: black; }\n" );

$forceFixed = "g { color: teal; }\n";
$save( $forceFixed, hash( 'sha256', "e { color: black; }\n" ), true );
$wrongBase = hash( 'sha256', 'not the file' );
$notForce = array_map( static fn( mixed $value ): int => cssCall( $GLOBALS['site'], 'design/css-save', [ 'css' => "h { color: gold; }\n", 'base' => $wrongBase, 'force' => $value ] )[0], [ 'true', 1, 'yes', [ true ], null, false ] );

check( 'force is the boolean true and nothing that only looks like it: the string "true", 1, "yes", a list, null and false are no force - 409 each, the file is as it was',
	$notForce === array_fill( 0, 6, 409 ) && file_get_contents( $sheet ) === $forceFixed );

// The file is looked at with the lock held: while another request holds the lock of the file, a save is told to try once more and writes nothing
$other = cssReboot( $site );
$held = \Nino\Filesystem::lockFile( $other, Design::PROJECT_SHEET );
[ $busy, $busyBody ] = $save( "i { color: ivory; }\n", hash( 'sha256', $forceFixed ) );
\Nino\Filesystem::unlockFile( $other, Design::PROJECT_SHEET );
[ $free ] = $save( "i { color: ivory; }\n", hash( 'sha256', $forceFixed ) );

check( 'while another request holds the lock of the file a save is 409 with the code of a busy file and nothing is written; once the lock is let go the same save goes through',
	$held === true && $busy === 409 && $busyBody['code'] === 'design_css_busy' && $free === 200 && file_get_contents( $sheet ) === "i { color: ivory; }\n" );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nD. What is refused\n";

$fixed = "f { color: #123; }\n";
$save( $fixed, null, true );
$stands = static fn(): bool => file_get_contents( $GLOBALS['sheet'] ) === $GLOBALS['fixed'];
$limit = ProjectCss::MAX_BYTES;
$exact = '/*'. str_repeat( 'a', $limit - 4 ). '*/';
[ $atLimit ] = $save( $exact );
$over = '/*'. str_repeat( 'a', $limit - 3 ). '*/';
$save( $fixed );
[ $overStatus, $overBody ] = $save( $over );
[ $overPreview ] = cssCall( $site, 'design/css-preview', [ 'css' => $over ] );

check( 'the limit is 256 KB in bytes: a text of exactly that many is written and one byte more is refused - 413, by the save and by the preview - and the file stays',
	$atLimit === 200 && strlen( $exact ) === 262144 && $overStatus === 413 && $overBody['code'] === 'design_css_big' && $overPreview === 413 && $stands() === true && strlen( $over ) === 262145 );

$save( $fixed );
$nul = $save( "a { content: \"\0\"; }" );
[ $wire ] = cssCall( $site, 'design/css-save', [ 'css' => "a { content: \"\xff\xfe\"; }", 'base' => hash( 'sha256', $fixed ) ] );
$direct = [ ProjectCss::refusal( "a { content: \"\xff\xfe\"; }" )[2] ?? '', ProjectCss::refusal( "a { content: \"\xc3\"; }" )[2] ?? '', ProjectCss::refusal( "a { content: \"\u{e4}\u{1F600}\"; }" )[2] ?? 'none' ];

check( 'bytes that are no text are refused with their own code - a NUL byte, bytes that are not utf-8, half of a character - and nothing is written; a character that is utf-8, of one byte or of four, is text. Json carries no byte that is not utf-8: such a request does not reach the text and is refused as a text that is missing',
	$nul[0] === 400 && $nul[1]['code'] === 'design_css_nul' && $wire === 400 && $direct === [ 'design_css_utf8', 'design_css_utf8', 'none' ] && $stands() === true );

$markup = [ "a { }\n</style><script>x</script>", "a { }\n</STYLE >", "<!-- a { } -->", "a { } -->", "a { content: '<!--'; }", "/* </style */" ];
$refused = array_map( static fn( string $css ): array => [ $GLOBALS['save']( $css )[0], $GLOBALS['save']( $css )[1]['code'] ?? '' ], $markup );

check( 'a text that could end a style element or a comment of html - </style in any case of letters, <!--, -->, in a string and in a comment as well - is refused whatever else it holds, and nothing is written',
	$refused === array_fill( 0, 6, [ 400, 'design_css_markup' ] ) && $stands() === true );

$open = [ 'a { color: red;', "a { color: red; }\n}", "/* a comment that is not closed\na { }", "a { content: \"open; }", "a { background: url(open.png; }", "a { b { c: d; }" ];
$refused = array_map( static fn( string $css ): array => [ $GLOBALS['save']( $css )[0], $GLOBALS['save']( $css )[1]['code'] ?? '' ], $open );

check( 'braces, comments, strings and url() that are not closed - or a } that closes nothing - are refused with the code of the faults, and nothing is written: what follows such a text in the bundle would be taken into the wrong layer',
	$refused === array_fill( 0, 6, [ 400, 'design_css_faults' ] ) && $stands() === true );

[ , $preview ] = cssCall( $site, 'design/css-preview', [ 'css' => "a { color: red;\n/* open" ] );

check( 'the preview takes a text that is not closed - the bundle repairs it - and says what is wrong with it: each fault once, by its name; a text that is closed has none',
	array_diff( [ 'open-comment', 'open-block' ], $preview['faults'] ) === [] && count( $preview['faults'] ) === 2 && cssCall( $site, 'design/css-preview', [ 'css' => $fixed ] )[1]['faults'] === [] );

$balance = [ ProjectCss::balance( "a { color: red; }\n" ), ProjectCss::balance( "a { color: red;\n/* open" ), ProjectCss::balance( "a { }\n}\nb { content: \"x" ), ProjectCss::balance( "a { background: url(x.png" ) ];

check( 'balance() is public and gives the css closed the way the bundle closes it, with each fault once: a text that is closed is returned as it is; an open comment, block, string and url( are ended; a } that closes nothing is taken out',
	$balance === [ [ "a { color: red; }\n", [] ], [ "a { color: red;\n/* open*/\n}", [ 'open-comment', 'open-block' ] ], [ "a { }\n\nb { content: \"x\"\n}", [ 'stray-close', 'open-string', 'open-block' ] ], [ "a { background: url(x.png)\n}", [ 'open-url', 'open-block' ] ] ] );

$free = "@import url( \"https://fonts.example.test/x.css\" );\nbody > header #logo, .a:hover { background: url( data/x.png ) !important; }\n@media (min-width: 40em) { h1 { color: red !important; } }\n@font-face { font-family: X; src: url( x.woff2 ); }\n";
[ $freeStatus ] = $save( $free );

check( 'what is not checked is free: elements, ids, url(), @import, @font-face and !important are the css of the one who wrote it, and are written as they are',
	$freeStatus === 200 && file_get_contents( $sheet ) === $free );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nE. The website\n";

$mine = "/* mine */\n". CSS_MARK. "\n";
$save( $mine );
Design::restore( $site, [ 'color-1' => '#9a4b1d' ] );
$site = cssReboot( $site );
$bundle = \Nino\Modules\Assets::stylesheet( $site, CSS_BUNDLE );

check( 'the file is the stylesheet of the project in the bundle - the layer project, the last of the layers - once, and the stylesheet of the brand stands behind it in the same layer, so that a value of the brand wins against the same token written here',
	preg_match( '/^@layer [^;{]*, project;/m', $bundle ) === 1 && substr_count( $bundle, CSS_MARK ) === 1 && str_contains( cssBlock( $bundle, 'project' ), CSS_MARK ) === true
	&& \Nino\Html::getAssets( $site, CSS_BUNDLE ) === [ '/_nino/Nino.css', '/assets/style.css', '/assets/brand.css' ] && strpos( $bundle, CSS_MARK ) < strpos( $bundle, '--brand-color-1: #9a4b1d;' ) && substr_count( $bundle, '@layer project {' ) === 2 );

$off = cssReboot( $site, false );
$offBundle = \Nino\Modules\Assets::stylesheet( $off, CSS_BUNDLE );

check( 'it is the kernel that loads it: with the feature off the bundle has the file as it has it with the feature on, in the same layer, and no stylesheet of the brand',
	str_contains( cssBlock( $offBundle, 'project' ), CSS_MARK ) === true && in_array( '\\Nino\\Modules\\Design', $off['/nino/modules'], true ) === false && str_contains( $offBundle, '--brand-color-1: #9a4b1d;' ) === false );

$link = static fn(): string => \Nino\Html::renderHtml( $GLOBALS['site'], '[assets '. CSS_BUNDLE. ']' );
$was = $link();
$save( "/* mine */\n". CSS_MARK, hash( 'sha256', $mine ) );
$site = cssReboot( $site );
$later = $link();

check( 'a save moves the stamp of the bundle - the address of the stylesheet is another', $was !== $later && preg_match( '/style\.css\?v=([0-9a-f]+)/', $was ) === 1 );

// The stamp of the bundle is the size and the whole second of the time of each file. A text saved over one of the same size in the second of the one before it is the case:
// the file is given a time later than the old one - here a time ahead of the clock, so that the case does not depend on it
$same = (string) file_get_contents( $sheet );
$future = time() + 1000;
touch( $sheet, $future );
$site = cssReboot( $site );
$one = $link();
$GLOBALS['site'] = $site;
[ $twice ] = $save( strrev( $same ) === $same ? $same. ' ' : strtr( $same, [ 'mine' => 'mind' ] ), hash( 'sha256', $same ) );
clearstatcache( true, $sheet );
$site = cssReboot( $site );

check( 'a text saved over one of the same size in the same second is a new stamp as well: the file has a time one second after the old one and the address of the stylesheet is another',
	$twice === 200 && strlen( (string) file_get_contents( $sheet ) ) === strlen( $same ) && filemtime( $sheet ) === $future + 1 && $link() !== $one );

// The html cache is dropped by a save, and the drafts whose time is out go
$site['./nino/html/cache'] = [ 'page' => 'cached' ];
$stale = ninoSandboxDir( $site ). '/private/data/.preview/'. Design::CSS_KIND. '/'. str_repeat( 'b', 32 );
mkdir( $stale, 0755, true );
file_put_contents( $stale. '/meta.json', json_encode( [ 'user' => 'writer@example.com', 'expires' => 1 ] ) );
file_put_contents( $stale. '/draft.json', json_encode( [ 'css' => 'a { }' ] ) );
$saved = $save( "/* later */\n". CSS_MARK. "\n", hash( 'sha256', (string) file_get_contents( $sheet ) ) );

check( 'a save drops the cache of the pages and tidies the drafts of a preview whose time is out', $saved[0] === 200 && isset( $site['./nino/html/cache'] ) === false && is_dir( $stale ) === false );

$kept = hash_file( 'sha256', $sheet );
$time = filemtime( $sheet );
Design::restore( $site, [ 'color-2' => '#112233', 'size' => 'large' ] );
Design::restore( $site, [] );
$build = Design::build( $site );

check( 'values that are saved, put back and taken back, and a build, leave the file as it is - its bytes and its time: it is the one file of the project that no build writes', $build === true && hash_file( 'sha256', $sheet ) === $kept && filemtime( $sheet ) === $time && is_file( $sheet ) === true );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nF. The preview\n";

Design::restore( $site, [ 'color-1' => '#9a4b1d' ] );
$site = cssReboot( $site );
$visit = static function( string $query ) use ( &$site ): string {

	ninoVisit( $site, '/?'. $query );

	return (string) \Nino\Modules\Assets::doShortcode( $site, [ CSS_BUNDLE ] );
};
$inside = static function( string $html ): string {

	preg_match( '#<style data-nino-design-preview>(.*?)</style>#s', $html, $found );

	return str_replace( '<\\/', '</', $found[1] ?? '' );
};

$drafted = ".typed-in-the-field { color: rgb( 9 8 7 ); }\n";
[ $status, $draft ] = cssCall( $site, 'design/css-preview', [ 'css' => $drafted ] );
$token = (string) ( $draft['token'] ?? '' );
$publicFile = ninoSandboxDir( $site ). '/public/.cache/style.css';
$visit( 'x=1' );
$publicBefore = (string) file_get_contents( $publicFile );
$page = $visit( 'nino-preview='. $token );
$styled = $inside( $page );

check( 'a preview of the text is a draft of the kernel of its own kind: a token and the query that asks for it; a request that holds it has the bundle in memory with the typed text in the layer project, and not the saved text, and the stylesheet of the brand behind it as it is saved',
	$status === 200 && preg_match( \Nino\Preview::TOKEN, $token ) === 1 && $draft['query'] === \Nino\Preview::QUERY. '='. $token && $draft['faults'] === [] && str_contains( $page, '<link' ) === false
	&& str_contains( cssBlock( $styled, 'project' ), $drafted ) === true && str_contains( $styled, CSS_MARK ) === false && strpos( $styled, $drafted ) < strpos( $styled, '--brand-color-1: #9a4b1d;' ) );

check( 'the public bundle stays as it is: the file is the one it was, byte for byte, and a request without the token has the link and none of the typed text',
	(string) file_get_contents( $publicFile ) === $publicBefore && str_contains( $visit( 'x=1' ), '<link' ) === true && str_contains( $visit( 'x=1' ), 'typed-in-the-field' ) === false && str_contains( $publicBefore, 'typed-in-the-field' ) === false );

check( 'a request that holds a draft is a preview request of the kernel: not to be kept and not to be indexed', ( ninoVisit( $site, '/?'. \Nino\Preview::QUERY. '='. $token )['/nino/http/response']['header']['X-Robots-Tag'] ?? '' ) === 'noindex'
	&& ( ninoVisit( $site, '/' )['/nino/http/response']['header']['X-Robots-Tag'] ?? '' ) !== 'noindex' );

$shows = static fn( string $query ): bool => str_contains( $visit( $query ), 'typed-in-the-field' ) === true;
$held = $_SESSION[$site['./nino/uid']]['/nino/preview/'. Design::CSS_KIND] ?? [];
$_SESSION[$site['./nino/uid']]['/nino/preview/'. Design::CSS_KIND] = [];
$otherSession = $shows( 'nino-preview='. $token );
$_SESSION[$site['./nino/uid']]['/nino/preview/'. Design::CSS_KIND] = $held;
$sameAgain = $shows( 'nino-preview='. $token );
$perms = $site['./nino/auth/current']['perms'] ?? null;
$site['./nino/auth/current']['perms'] = [ Design::PERM ];
$withoutRight = $shows( 'nino-preview='. $token );
$site['./nino/auth/current']['perms'] = $perms;
$twice = $shows( 'nino-preview='. $token );
$session = $_SESSION[$site['./nino/uid']];
ninoUser( $site, 'writer3@example.com', [ Design::PERM, Design::CSS_PERM ] );
$otherAccount = $shows( 'nino-preview='. $token );
$_SESSION[$site['./nino/uid']] = $session;

check( 'the token is the session\'s and the account\'s, and the right is asked of the request and not only of the one that made the draft: another session, another account, and the same account with the right taken from it get the page as it is - and the one that holds the token has the draft',
	$sameAgain === true && $otherSession === false && $withoutRight === false && $twice === true && $otherAccount === false );

[ , $brandDraft ] = cssCall( $site, 'design/preview', [ 'values' => [ 'color-1' => '#445566' ] ] );
$brandPage = $inside( $visit( 'nino-preview='. ( $brandDraft['token'] ?? '' ) ) );

check( 'a draft of the brand is no draft of the own css and the other way round: the draft of the brand has the saved text of the project in the layer project and its own colour, and the draft of the text has the saved brand',
	str_contains( $brandPage, '--brand-color-1: #445566;' ) === true && str_contains( $brandPage, '#9a4b1d' ) === false && str_contains( cssBlock( $brandPage, 'project' ), CSS_MARK ) === true && str_contains( $brandPage, 'typed-in-the-field' ) === false
	&& str_contains( $styled, '#445566' ) === false && str_contains( $styled, '--brand-color-1: #9a4b1d;' ) === true );

// A draft of the text before the project has a stylesheet of its own
$bare = cssSite();
[ , $bareDraft ] = cssCall( $bare, 'design/css-preview', [ 'css' => $drafted ] );
$site = $bare;
$barePage = $inside( $visit( 'nino-preview='. ( $bareDraft['token'] ?? '' ) ) );

check( 'a draft shows where the project has no file yet: the bundle of the draft has the typed text in the layer project, and the file is not made by it',
	str_contains( cssBlock( $barePage, 'project' ), $drafted ) === true && is_file( ninoSandboxDir( $bare ). '/private/assets/style.css' ) === false );

// A draft of another feature in the same bundle: the template that a second callback made of its own is left as it is
$foreign = static function( array &$appData, string $template ): string { return '<style data-foreign-preview>.f { color: red; }</style>'; };
$site = cssSite();
\Nino\Callbacks::registerCallback( $site, '/nino/shortcodes/assets/output/css', $foreign, 4 );
[ , $draft ] = cssCall( $site, 'design/css-preview', [ 'css' => $drafted ] );
$theirs = $visit( 'nino-preview='. $draft['token'] );

check( 'where a callback before it has made the link a style of its own, the draft of the own css leaves it as it is', $theirs === '<style data-foreign-preview>.f { color: red; }</style>' );
// What the callback answered is the template of the bundle for the rest of the process: the plain link is put back the way the kernel's own test does
( new ReflectionProperty( \Nino\Modules\Assets::class, '_template' ) )->setValue( null, [ 'css' => '<link rel="stylesheet" href="[[filename]]" type="text/css" />', 'js' => '<script src="[[filename]]"></script>' ] );
$site = cssSite();
$after = $visit( '' );

check( 'and the page that asks for no preview afterwards has the plain link', str_contains( $after, '<link rel="stylesheet"' ) === true && str_contains( $after, 'preview' ) === false );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nG. The codes and the sentences\n";

$site = cssSite();
$sheet = ninoSandboxDir( $site ). '/private/assets/style.css';
$sent = [];
$note = static function( array $answer ) use ( &$sent ): void {

	foreach( [ $answer[1]['code'] ?? null, $answer[1]['problem'] ?? null ] as $code )
		if( is_string( $code ) === true && $code !== '' )
			$sent[$code] = true;
};
$empty = hash( 'sha256', '' );

foreach( [ [ 'css' => str_repeat( 'a', 262145 ) ], [ 'css' => "a { content: \"\0\"; }" ], [ 'css' => 'a { }</style>' ], [ 'css' => 'a { color: red;' ], [ 'css' => [ 'not a text' ] ] ] as $data )
	$note( cssCall( $site, 'design/css-save', $data + [ 'base' => $empty ] ) );

$note( cssCall( $site, 'design/css-save', [ 'css' => 'a { }', 'base' => hash( 'sha256', 'not the file' ) ] ) );

// What the file holds and cannot be shown is told by the read: the size, a NUL byte, bytes that are no utf-8
foreach( [ str_repeat( 'a', 262145 ), "a { content: \"\0\"; }", "a { content: \"\xff\"; }" ] as $held )
	$note( [ 200, ( static function( string $css ) use ( &$site ): array {
		\Nino\Filesystem::putFileContent( $site, '/assets/style.css', $css );

		return cssCall( $site, 'design/css' )[1];
	} )( $held ) ] );

unlink( $sheet );

// A save while another request holds the lock of the file
$other = cssReboot( $site );
\Nino\Filesystem::lockFile( $other, Design::PROJECT_SHEET );
$note( cssCall( $site, 'design/css-save', [ 'css' => 'a { }', 'base' => $empty ] ) );
\Nino\Filesystem::unlockFile( $other, Design::PROJECT_SHEET );

// A directory where the file should be: it is no file, the stamp is the one of no file, and the write has nowhere to go
mkdir( $sheet, 0755 );
$note( cssCall( $site, 'design/css-save', [ 'css' => 'a { }', 'base' => $empty ] ) );
rmdir( $sheet );

// A file the server may not read: the read is made as an account of the system that may not
$unreadable = false;

if( function_exists( 'posix_seteuid' ) === true && posix_geteuid() === 0 ) {

	file_put_contents( $sheet, 'a { }' );
	chmod( $sheet, 0 );
	$unreadable = posix_seteuid( 65534 );

	if( $unreadable === true ) {

		try {
			$answer = cssCall( $site, 'design/css' );
		}
		finally {
			posix_seteuid( 0 );
		}

		$note( $answer );
	}

	chmod( $sheet, 0644 );
	unlink( $sheet );
}

if( $unreadable === false )
	echo "  --  the read of a file the server may not read is not made here: no account of the system to make it as\n";

$sentences = [];

foreach( [ 'en_US', 'de_DE' ] as $locale ) {
	$sentences[$locale] = array_values( array_map( static fn( string $key ): string => substr( $key, strlen( '[[/_admin/error/' ), -2 ), array_filter( array_keys( $words[$locale] ), static fn( string $key ): bool => str_starts_with( $key, '[[/_admin/error/design_css_' ) ) ) );
	sort( $sentences[$locale] );
}

$codes = array_keys( $sent );
sort( $codes );
$unsent = array_values( array_diff( $sentences['en_US'], $codes ) );

check( 'every code the tab sent - the size, a NUL byte, no utf-8, the markup, the braces, a text that is missing, a stamp that is not the file\'s, a busy file, a file that cannot be written, one that cannot be read - is a sentence of both languages, and there is no sentence of a code it never sends',
	$sentences['en_US'] === $sentences['de_DE'] && array_diff( $codes, $sentences['en_US'] ) === [] && $unsent === ( $unreadable === true ? [] : [ 'design_css_locked' ] ) && count( $sentences['en_US'] ) === 10 );
check( 'nothing of it was a warning', ninoWarnings() === [] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nH. The script of the tab\n";

$node = trim( (string) shell_exec( 'command -v node 2>/dev/null' ) );

if( $node === '' )
	echo "  --  node is not on the path: the script of the tab is not run\n";
else {
	$exit = 1;
	$output = [];

	exec( 'NINO_ROOT='. escapeshellarg( $root ). ' '. escapeshellarg( $node ). ' '. escapeshellarg( __DIR__. '/design-css-js-smoke.js' ). ' 2>&1', $output, $exit );
	check( 'H. design-css-js-smoke.js passes - '. ( $output === [] ? 'no output' : end( $output ) ), $exit === 0 );
}

foreach( $sandboxes as $sandbox )
	if( is_dir( $sandbox ) === true )
		\Nino\Filesystem::removeDir( $sandbox );

ninoDone( $site );

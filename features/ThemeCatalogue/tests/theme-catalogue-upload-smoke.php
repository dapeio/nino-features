<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-catalogue-upload-smoke.php		Contract test for the theme file of the feature ThemeCatalogue over the features of this catalogue: a theme file is chosen, shown, kept in
 *																			the own themes, a theme of the own themes is downloaded and deleted - through the real actions of the panel
 *
 *																			A. the check: what a file that is chosen holds - name, version, licence, picture, counts, the groups of its parts the project has not -
 *																			   and what stands in the way of its key; the limits - size, entries, the codes of the kernel's check - each refused with words, and nothing held
 *																			   and nothing kept for a file that is refused
 *																			B. what is kept: a free key, a key of the own themes (asked, then replace or keep both with the names of both), the key of a delivered or an installed
 *																			   theme (kept under the next free key without a question), a file of an older version, the most the own themes hold
 *																			C. the held file: it is gone once the theme is kept, once it is dropped, once its time is out and once another file is held; another account, another
 *																			   name and bytes that are not the held ones are refused; a stage a killed request left is swept
 *																			D. two requests of two processes for one key: the one that holds the lock keeps, the other is told the key is taken, the folder is whole
 *																			E. the download: the file with its name and headers, the bytes Theme packs, the same twice; a theme that is gone is refused with words
 *																			F. the delete: the theme is gone, the working theme is refused, one that is gone is refused, a stage of a killed delete is swept
 *																			G. every action asks for the right of the panel, and the right of Theme does not open it
 *
 *	Usage: php features/ThemeCatalogue/tests/theme-catalogue-upload-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeCatalogue/tests/theme-catalogue-upload-smoke.php
 */

// The helper process of the race: it holds the lock of the writers of Theme until two other processes say by a file that they wait for it
if( ( $argv[1] ?? '' ) === '--hold' ) {

	[ , , $lock, $held, $first, $second ] = $argv;
	$handle = fopen( $lock, 'c' );
	flock( $handle, LOCK_EX );
	touch( $held );

	// Never longer than the writers wait themselves, so that a writer that does not wait cannot hold the test up
	for( $wait = 0; $wait < 3000 && ( is_file( $first ) === false || is_file( $second ) === false ); $wait++ )
		usleep( 1000 );

	exit( 0 );
}

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

// The second process of the race waits for the lock of the writers in Store::under() with usleep(): a function of the namespace of Theme that is defined before the class is read
// is the one the call finds, and says by a file that the process waits - so the test goes on when the process does wait, and not after a time
$spy = sys_get_temp_dir(). '/theme-catalogue-upload-spy-'. getmypid(). '.php';
file_put_contents( $spy, <<<'SPY'
<?php
namespace Nino\Modules\Theme {

	// Waiting for the lock: a file says that the process waits
	function usleep( int $microseconds ): void {

		if( isset( $GLOBALS['upWaiting'] ) === true && is_file( $GLOBALS['upWaiting'] ) === false )
			touch( $GLOBALS['upWaiting'] );

		\usleep( $microseconds );
	}
}

// Theme itself is in the namespace of the modules
namespace Nino\Modules {

	// A folder that is put aside: it can fail, or the process stops after it was done and says so by a file, so that the test can kill it where a delete is half done
	function rename( string $from, string $to ): bool {

		$mode = $GLOBALS['upRename'] ?? null;

		if( is_array( $mode ) === false )
			return \rename( $from, $to );

		if( $mode['fail'] === true )
			return false;

		$done = \rename( $from, $to );
		touch( $mode['stop'] );

		while( true )
			\usleep( 1000 );
	}
}
SPY
);
require $spy;
unlink( $spy );

use Nino\Modules\Theme;
use Nino\Modules\Theme\Sources;
use Nino\Modules\Theme\Staging;
use Nino\Modules\Theme\Store;
use Nino\Modules\ThemeCatalogue;

$words = static fn( string $de, string $en ): array => [ 'de_DE' => $de, 'en_US' => $en ];
$json = static fn( array $data ): string => json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n";

// The smallest WebP the kernel takes as the picture of a theme
$webp = (string) base64_decode( 'UklGRhoAAABXRUJQVlA4TA0AAAAvAAAAEAcQERGIiP4HAA==' );

/**
 *	The files of a theme: the theme.json and, as asked, a picture, a part for a group no project has, a block and a look of the part of the header
 *
 *	@param		string		$key
 *	@param		string		$version
 *	@param		string		$name					The name in both languages, with the language added
 *	@param		bool			$rich					Whether it holds a picture, a part of a group that is not there, a look and a block
 *
 *	@return 	array											path => bytes
 */
function upTheme( string $key, string $version, string $name = '', bool $rich = false ): array {

	global $json, $words, $webp;

	$files = [ 'theme.json' => Store::form( 'theme.json', $json( [ 'key' => $key, 'version' => $version, 'name' => $words( ( $name !== '' ? $name : 'Probe '. $key ). ' (de)', ( $name !== '' ? $name : 'Probe '. $key ). ' (en)' ), 'description' => $words( 'Ein Theme zum Prüfen.', 'A theme to test.' ), 'license' => 'MIT' ] ) ) ];

	if( $rich === true ) {

		$from = NINO_FEATURES_DIR. '/Theme/install/data/theme/start';
		$files['preview.webp'] = $webp;
		$files['parts/nowhere-group/part.json'] = Store::form( 'parts/nowhere-group/part.json', $json( [ 'contract' => 'nowhere-group@^1.0' ] ) );
		$files['parts/footer/part.json'] = (string) file_get_contents( $from. '/parts/footer/part.json' );
		$files['parts/footer/looks/footer-wrap.dark.css'] = (string) file_get_contents( $from. '/parts/footer/looks/footer-wrap.dark.css' );
		$files['blocks/hero-band/block.json'] = (string) file_get_contents( $from. '/blocks/hero-band/block.json' );
		$files['blocks/hero-band/block.tpl'] = (string) file_get_contents( $from. '/blocks/hero-band/block.tpl' );
		$files['blocks/hero-band/text/de_DE.json'] = (string) file_get_contents( $from. '/blocks/hero-band/text/de_DE.json' );
		$files['blocks/hero-band/text/en_US.json'] = (string) file_get_contents( $from. '/blocks/hero-band/text/en_US.json' );
	}

	ksort( $files, SORT_STRING );

	return $files;
}

/** The file of a theme as a .tar.gz, packed the way Theme packs a folder: a fixed time, the order of the paths; the folder is the key of the theme unless one is named */
function upPack( array $files, string $folder = '' ): string {

	$limits = \Nino\Packages::LIMITS[\Nino\Packages::THEME];
	$folder = $folder !== '' ? $folder : (string) ( \Nino\Packages::identity( \Nino\Packages::THEME, $files )['key'] ?? '' );
	$bytes = \Nino\Archive::write( $folder, $files, \Nino\Packages::entries( \Nino\Packages::THEME ), \Nino\Blocks::MAX_PICTURE, $limits['bytes'], 0 );

	if( is_string( $bytes ) === false )
		throw new \RuntimeException( 'cannot pack '. $folder );

	return $bytes;
}

/** Put the files of a theme into the themes of the project, as a folder */
function upOwn( string $sandbox, string $key, array $files ): void {

	foreach( $files as $path => $bytes ) {
		is_dir( dirname( $sandbox. '/private/data/theme/own/'. $key. '/'. $path ) ) === true || mkdir( dirname( $sandbox. '/private/data/theme/own/'. $key. '/'. $path ), 0755, true );
		file_put_contents( $sandbox. '/private/data/theme/own/'. $key. '/'. $path, $bytes );
	}
}

/** The files below a folder, relative path => md5, none where there is no folder; the hidden entries of the project's own (locks, logs, the register) are left out unless $dots */
function upTree( string $base, bool $dots = false ): array {

	$tree = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true && ( $dots === true || preg_match( '~/\\.|^/private/config\\.php$~', substr( $file->getPathname(), strlen( $base ) ) ) !== 1 ) )
			$tree[substr( $file->getPathname(), strlen( $base ) )] = md5_file( $file->getPathname() );

	ksort( $tree );

	return $tree;
}

/** What a request that was cut off or never came back leaves of a held file or a stage: the names with a dot at the front below the data of the theme and the own themes */
function upStages( string $sandbox ): array {

	$left = [];

	foreach( [ '/private/data/theme', '/private/data/theme/own' ] as $dir )
		foreach( is_dir( $sandbox. $dir ) === true ? (array) scandir( $sandbox. $dir ) : [] as $name )
			if( is_string( $name ) === true && preg_match( '/^\.[^.]/', $name ) === 1 && $name !== '.locks' )
				$left[] = $dir. '/'. $name;

	sort( $left );

	return $left;
}

/** The next request: the register is read anew and the modules start */
function upRestart( array &$appData ): void {

	$appData['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] );
	unset( $appData['/nino/html/assets']['/.cache/style.css'] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
}

/** One action of the panel, as the workbench sends it: status, body, and the request with its response */
function upCall( array &$appData, string $action, array $data = [] ): array {

	[ $status, $body, $request ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, 'theme-catalogue/'. $action );

	return [ $status, is_string( $body ) === true ? $body : json_decode( (string) json_encode( $body ), true ), $request ];
}

/** How many lines of the activity log of the workbench hold a text */
function upLogged( array &$appData, string $text ): int {
	return count( array_filter( array_map( static fn( mixed $line ): string => is_array( $line ) === true ? implode( ' ', array_map( 'strval', $line ) ) : (string) $line, \Nino\Modules\Logs\Admin::recentLines( $appData, 1000 ) ), static fn( string $line ): bool => str_contains( $line, $text ) === true ) );
}

/**
 *	Choose a file the way php hands it over - a file of its own in the sandbox, and the entry of $_FILES - and send it to the check
 *
 *	@param		array 		&$appData
 *	@param		string		$bytes
 *	@param		int				$error				The error code php says
 *	@param		int				$modified			The time of the file as the browser says it
 *
 *	@return 	array											[ status, body, request ]
 */
function upChoose( array &$appData, string $bytes, int $error = UPLOAD_ERR_OK, int $modified = 0 ): array {

	$tmp = ninoSandboxDir( $appData ). '/upload-'. bin2hex( random_bytes( 4 ) ). '.tmp';
	file_put_contents( $tmp, $bytes );
	$_FILES['file'] = [ 'name' => 'theme.tar.gz', 'type' => 'application/gzip', 'tmp_name' => $tmp, 'error' => $error, 'size' => strlen( $bytes ) ];

	$answer = upCall( $appData, 'upload-check', $modified > 0 ? [ 'modified' => $modified ] : [] );

	unset( $_FILES['file'] );
	@unlink( $tmp );

	return $answer;
}

/** An archive the way a tool that does not care writes it: ustar entries of [ name, bytes, type ], gzip over them */
function upRaw( array $entries ): string {

	$tar = '';

	foreach( $entries as [ $name, $bytes, $type ] ) {

		$head = str_pad( $name, 100, "\0" ). sprintf( '%07o', $type === '5' ? 0755 : 0644 ). "\0". sprintf( '%07o', 0 ). "\0". sprintf( '%07o', 0 ). "\0". sprintf( '%011o', strlen( $bytes ) ). "\0". sprintf( '%011o', 0 ). "\0". '        '. $type
			. str_pad( '', 100, "\0" ). "ustar\0". '00'. str_pad( '', 32, "\0" ). str_pad( '', 32, "\0" ). str_pad( '', 16, "\0" ). str_pad( '', 155, "\0" );
		$head = str_pad( $head, 512, "\0" );
		$sum = 0;

		foreach( str_split( $head ) as $char )
			$sum += ord( $char );

		$head = substr( $head, 0, 148 ). sprintf( '%06o', $sum ). "\0 ". substr( $head, 156 );
		$tar .= $head. $bytes. str_repeat( "\0", ( 512 - strlen( $bytes ) % 512 ) % 512 );
	}

	return (string) gzencode( $tar. str_repeat( "\0", 1024 ), 9 );
}

/**
 *	A project with the features switched on and a signed-in account that holds the right of the panel
 *
 *	@return 	array											$appData
 */
$project = static function(): array {

	$appData = ninoSandbox( 'theme-catalogue-upload' );
	$dir = ninoSandboxDir( $appData );

	foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
		is_dir( $dir. $sub ) === true || mkdir( $dir. $sub, 0777, true );

	foreach( [ 'basis', 'design', 'theme', 'theme-catalogue' ] as $key )
		if( \Nino\Features::activate( $appData, $key ) !== true )
			throw new \RuntimeException( 'cannot switch on '. $key );

	upRestart( $appData );
	ninoUser( $appData, 'maker@example.com', [ ThemeCatalogue::PERM ] );

	return $appData;
};

echo "\nA. The check\n";

$appData = $project();
$sandbox = ninoSandboxDir( $appData );
$panel = \Nino\Admin\Admin::panels( $appData )['theme-catalogue'] ?? [];
check( 'the panel has the actions of the upload, the download and the delete beside the three of the list, and the four of the catalogue on the net', array_keys( \Nino\Modules\ThemeCatalogue\Admin::actions() ) === [ 'theme-catalogue/list', 'theme-catalogue/picture', 'theme-catalogue/activate',
	'theme-catalogue/upload-check', 'theme-catalogue/upload-drop', 'theme-catalogue/upload', 'theme-catalogue/download', 'theme-catalogue/delete', 'theme-catalogue/offers', 'theme-catalogue/install', 'theme-catalogue/remove', 'theme-catalogue/offer-picture' ] && ( $panel['perm'] ?? '' ) === ThemeCatalogue::PERM );
check( 'the list says how large a theme file may be', ( upCall( $appData, 'list' )[1]['limit'] ?? 0 ) === 16 * 1024 * 1024 );

$rich = upTheme( 'probe-rich', '2.1.0', 'Reich', true );
$before = upTree( $sandbox );
[ $status, $check ] = upChoose( $appData, upPack( $rich ), UPLOAD_ERR_OK, 1700000000 );
$theme = $check['theme'] ?? [];
check( 'a theme file that is chosen is shown: its name in the language of the session, key, version and licence, the picture as a data address, and what it holds counted - files, parts, styles, blocks',
	$status === 200 && ( $theme['key'] ?? '' ) === 'probe-rich' && ( $theme['name'] ?? '' ) === 'Reich (de)' && ( $theme['version'] ?? '' ) === '2.1.0' && ( $theme['license'] ?? '' ) === 'MIT' && ( $theme['description'] ?? '' ) === 'Ein Theme zum Prüfen.'
	&& ( $theme['picture'] ?? '' ) === 'data:image/webp;base64,'. base64_encode( $webp ) && ( $theme['files'] ?? 0 ) === count( $rich ) && ( $theme['parts'] ?? 0 ) === 2 && ( $theme['styles'] ?? 0 ) === 1 && ( $theme['blocks'] ?? 0 ) === 1 );
check( '...the groups of its parts that this project has not - the part of a group nobody here brings, not the footer, which the project has - and the time the file was changed as the browser says it', ( $theme['groups'] ?? [] ) === [ 'nowhere-group' ] && ( $theme['modified'] ?? 0 ) === 1700000000 );
check( '...and a free key: nothing in its way, no other theme with it, no other key it is kept under', array_key_exists( 'taken', $theme ) === true && $theme['taken'] === null && ( $theme['other'] ?? null ) === false && ( $theme['as'] ?? null ) === '' );
check( '...the answer names the held file and for how long it is held: 900 seconds', preg_match( '/^[0-9a-f]{32}$/D', (string) ( $check['id'] ?? '' ) ) === 1 && ( $check['seconds'] ?? 0 ) === Staging::HOLD && Staging::HOLD === 900 );
check( '...and the file is held below the data of the theme under a name with a dot at the front, the bytes of the file, and nothing else of the project changed', is_file( $sandbox. '/private/data/theme/.upload-'. $check['id']. '.tgz' ) === true
	&& hash_file( 'sha256', $sandbox. '/private/data/theme/.upload-'. $check['id']. '.tgz' ) === hash( 'sha256', upPack( $rich ) ) && upStages( $sandbox ) === [ '/private/data/theme/.upload-'. $check['id']. '.tgz' ]
	&& upTree( $sandbox ) === $before && Sources::get( $appData, 'own', 'probe-rich' ) === null );
check( 'the session holds the name, the hash, the account and the time, and not the bytes', array_keys( $_SESSION[Staging::SESSION] ?? [] ) === [ 'id', 'sum', 'account', 'until' ] && $_SESSION[Staging::SESSION]['id'] === $check['id'] && $_SESSION[Staging::SESSION]['sum'] === hash( 'sha256', upPack( $rich ) )
	&& strlen( (string) json_encode( $_SESSION[Staging::SESSION] ) ) < 400 );
check( 'the check raised no warning', ninoWarnings() === [] );

[ $status, ] = upCall( $appData, 'upload-drop', [ 'id' => $check['id'] ] );
check( 'a file that is not wanted is dropped and its stage is gone', $status === 200 && upStages( $sandbox ) === [] && isset( $_SESSION[Staging::SESSION] ) === false );

// The limits and what the kernel's check refuses: each with its words, and nothing held, nothing kept
$refusals = [];
$big = sys_get_temp_dir(). '/theme-catalogue-upload-big-'. getmypid();
$handle = fopen( $big, 'w' );
ftruncate( $handle, \Nino\Catalogue::ARCHIVE_BYTES[\Nino\Packages::THEME] + 1 );
fclose( $handle );
$_FILES['file'] = [ 'name' => 'big.tar.gz', 'type' => 'application/gzip', 'tmp_name' => $big, 'error' => UPLOAD_ERR_OK, 'size' => filesize( $big ) ];
[ $status, $body ] = upCall( $appData, 'upload-check' );
unset( $_FILES['file'] );
unlink( $big );
$refusals['a file over the size of an archive of a theme'] = [ $status, $body['code'] ?? '', $body['params'] ?? [], 413, 'theme_archive_large', [ '16' ] ];

[ $status, $body ] = upChoose( $appData, 'this is no archive' );
$refusals['bytes that are no archive'] = [ $status, $body['code'] ?? '', $body['params'] ?? [], 400, 'theme_archive_broken', [] ];

$many = [];

for( $at = 0; $at < \Nino\Packages::entries( \Nino\Packages::THEME ) + 5; $at++ )
	$many[] = [ 'theme-folder/file-'. $at, '', '0' ];

[ $status, $body ] = upChoose( $appData, upRaw( $many ) );
$refusals['more entries than a theme may have'] = [ $status, $body['code'] ?? '', $body['params'] ?? [], 400, 'theme_archive_limit', [] ];

[ $status, $body ] = upChoose( $appData, upRaw( [ [ 'theme-folder/theme.json', '{}', '0' ], [ '../outside/theme.json', '{}', '0' ] ] ) );
$refusals['an entry that is no path of plain names'] = [ $status, $body['code'] ?? '', $body['params'] ?? [], 400, 'theme_archive_form', [ '../outside/theme.json' ] ];

[ $status, $body ] = upChoose( $appData, upRaw( [ [ 'theme-folder/notes.txt', 'hello', '0' ] ] ) );
$refusals['a file that is no file of a theme'] = [ $status, $body['code'] ?? '', $body['params'] ?? [], 409, 'theme_fault', [ 'notes.txt', 'not-allowed' ] ];

$noVersion = upTheme( 'probe-bad', '1.0.0' );
$noVersion['theme.json'] = Store::form( 'theme.json', $json( [ 'key' => 'probe-bad', 'name' => 'Bad', 'description' => 'No version' ] ) );
[ $status, $body ] = upChoose( $appData, upPack( [ 'theme.json' => $noVersion['theme.json'] ], 'probe-bad' ) );
$refusals['a theme.json with no version: the check of the kernel, by its code and its file'] = [ $status, $body['code'] ?? '', $body['params'] ?? [], 409, 'theme_fault', [ 'theme.json', 'file-version' ] ];

$markup = upTheme( 'probe-markup', '1.0.0' );
$markup['theme.json'] = Store::form( 'theme.json', $json( [ 'key' => 'probe-markup', 'version' => '1.0.0', 'name' => 'A <b>name</b>', 'description' => 'Markup' ] ) );
[ $status, $body ] = upChoose( $appData, upPack( $markup, 'probe-markup' ) );
$refusals['a name that is markup'] = [ $status, $body['code'] ?? '', $body['params'] ?? [], 409, 'theme_fault', [ 'theme.json', 'file-markup' ] ];

[ $status, $body ] = upChoose( $appData, '' );
$refusals['an empty file'] = [ $status, $body['code'] ?? '', $body['params'] ?? [], 400, 'upload_missing', [] ];

[ $status, $body ] = upChoose( $appData, 'x', UPLOAD_ERR_INI_SIZE );
$refusals['a file that php refused for its size'] = [ $status, $body['code'] ?? '', [], 413, 'upload_too_large', [] ];

foreach( $refusals as $what => [ $status, $code, $params, $wantStatus, $wantCode, $wantParams ] )
	check( $what. ' is refused with '. $wantStatus. ' and the code '. $wantCode. ( $wantParams === [] ? '' : ' with '. json_encode( $wantParams ) ), $status === $wantStatus && $code === $wantCode && ( $wantParams === [] || $params === $wantParams ) );

$spoken = [ 'en_US' => require NINO_FEATURES_DIR. '/Theme/text/en_US.php', 'de_DE' => require NINO_FEATURES_DIR. '/Theme/text/de_DE.php' ];
$kernelWords = [ 'en_US' => require $root. '/_admin/text/en_US.php', 'de_DE' => require $root. '/_admin/text/de_DE.php' ];
check( 'every one of those codes has its words in both languages, in the texts of the Theme panel or of the workbench', array_filter( array_unique( array_column( $refusals, 4 ) ), static function( string $code ) use ( $spoken, $kernelWords ): bool {

	foreach( [ 'en_US', 'de_DE' ] as $language )
		if( ( $spoken[$language]['[[/_admin/error/'. $code. ']]'] ?? $kernelWords[$language]['[[/_admin/error/'. $code. ']]'] ?? '' ) === '' )
			return true;

	return false;
} ) === [] );
check( 'nothing was held and nothing was kept for any of them, and no warning was raised', upStages( $sandbox ) === [] && upTree( $sandbox ) === $before && ninoWarnings() === [] && isset( $_SESSION[Staging::SESSION] ) === false );


/** The files of an own theme as a folder holds them: path => bytes */
function upFolder( string $sandbox, string $key ): array {

	$files = [];
	$dir = $sandbox. '/private/data/theme/own/'. $key;

	foreach( is_dir( $dir ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true )
			$files[substr( $file->getPathname(), strlen( $dir ) + 1 )] = (string) file_get_contents( $file->getPathname() );

	ksort( $files, SORT_STRING );

	return $files;
}

/** A theme file chosen and kept as the screen does it: the check, then the upload of what the check named */
function upKeep( array &$appData, array $files, string $how = '', int $error = UPLOAD_ERR_OK, string $folder = '' ): array {

	[ $status, $check ] = upChoose( $appData, upPack( $files, $folder ), $error );

	if( $status !== 200 )
		return [ $status, $check, $check ];

	[ $status, $kept ] = upCall( $appData, 'upload', [ 'id' => $check['id'], 'how' => $how ] );

	return [ $status, $kept, $check ];
}

echo "\nB. What is kept\n";

$appData = $project();
$sandbox = ninoSandboxDir( $appData );
$first = upTheme( 'probe-new', '1.0.0', 'Neu' );
$first['README.md'] = "# The first version\n";
ksort( $first, SORT_STRING );

[ $status, $kept, $check ] = upKeep( $appData, $first );
check( 'the check of the file wrote no line into the activity log and the keeping wrote one', upLogged( $appData, 'Keep an uploaded theme as an own theme' ) === 1 && upLogged( $appData, 'Keep an uploaded theme' ) === 1 );
check( 'a theme file whose key is free is kept in the own themes: the answer names the key, the version and that nothing was replaced', $status === 200 && $kept === [ 'key' => 'probe-new', 'asked' => 'probe-new', 'version' => '1.0.0', 'replaced' => false ] );
check( '...its folder holds the files of the file, byte for byte, and no stage of the file or of the keeping is left anywhere', upFolder( $sandbox, 'probe-new' ) === $first && upStages( $sandbox ) === [] && isset( $_SESSION[Staging::SESSION] ) === false );
[ , $list ] = upCall( $appData, 'list' );
check( '...the list has it among the themes of the project, and it is not the working theme - the website is as it was', in_array( 'own:probe-new', array_map( static fn( array $one ): string => $one['kind']. ':'. $one['key'], $list['stock'] ), true ) === true
	&& ( Theme::current( $appData )['theme']['key'] ?? '' ) === 'nino' && Theme::states( $appData ) === [] );

// The key of the own themes: the preview says what is there, the upload asks, and replace and both are the two answers
$second = upTheme( 'probe-new', '2.0.0', 'Neu', true );
$treeKept = upTree( $sandbox );
[ , $check ] = upChoose( $appData, upPack( $second ), UPLOAD_ERR_OK, 1700000000 );
$theme = $check['theme'];
check( 'the preview of a file whose key is in the own themes says so, with the version and the date of the one there, and the key "keep both" would use',
	( $theme['taken']['version'] ?? '' ) === '1.0.0' && ( $theme['taken']['time'] ?? 0 ) === (int) filemtime( $sandbox. '/private/data/theme/own/probe-new/theme.json' ) && ( $theme['version'] ?? '' ) === '2.0.0' && ( $theme['as'] ?? '' ) === 'probe-new-2' && ( $theme['other'] ?? null ) === false );

[ $status, $answer ] = upCall( $appData, 'upload', [ 'id' => $check['id'] ] );
check( 'with no answer to the question the upload is refused with 409 and the code theme_exists with the key, and the own themes are as they were', $status === 409 && ( $answer['code'] ?? '' ) === 'theme_exists' && ( $answer['params'] ?? [] ) === [ 'probe-new' ] && upTree( $sandbox ) === $treeKept && upFolder( $sandbox, 'probe-new' ) === $first );
check( '...and the file is held on, so that the question can be answered - until it is dropped', upStages( $sandbox ) === [ '/private/data/theme/.upload-'. $check['id']. '.tgz' ] );
upCall( $appData, 'upload-drop', [ 'id' => $check['id'] ] );
check( '...a drop lets go of it', upStages( $sandbox ) === [] );

[ , $check ] = upChoose( $appData, upPack( $second ) );
[ $status, $answer ] = upCall( $appData, 'upload', [ 'id' => $check['id'], 'how' => 'replace' ] );
check( 'Replace puts the theme in the place of the one there, whole: the answer says it was replaced, the folder holds the files of the new file and none of the old one', $status === 200 && ( $answer['replaced'] ?? null ) === true && ( $answer['key'] ?? '' ) === 'probe-new' && upFolder( $sandbox, 'probe-new' ) === $second
	&& is_file( $sandbox. '/private/data/theme/own/probe-new/README.md' ) === false && upStages( $sandbox ) === [] );

[ , $check ] = upChoose( $appData, upPack( upTheme( 'probe-new', '0.5.0', 'Neu' ) ) );
[ $status, $answer ] = upCall( $appData, 'upload', [ 'id' => $check['id'], 'how' => 'replace' ] );
check( 'there is no rule of versions: a file of an older version replaces a newer one', $status === 200 && $answer['version'] === '0.5.0' && ( Sources::get( $appData, 'own', 'probe-new' )['version'] ?? '' ) === '0.5.0' );

[ $status, $answer, $check ] = upKeep( $appData, $second, 'both' );
check( 'Keep both keeps the file under the next free key: the answer names it and the key the file had, the one there is as it was', $status === 200 && ( $answer['key'] ?? '' ) === 'probe-new-2' && ( $answer['asked'] ?? '' ) === 'probe-new' && ( $answer['replaced'] ?? null ) === false
	&& ( Sources::get( $appData, 'own', 'probe-new' )['version'] ?? '' ) === '0.5.0' );
$copy = (array) json_decode( (string) file_get_contents( $sandbox. '/private/data/theme/own/probe-new-2/theme.json' ), true );
check( '...the copy has the key of its folder in its theme.json and the name of the theme with the number of the key in every language, and every other file of it is the file\'s', $copy['key'] === 'probe-new-2' && $copy['name'] === $words( 'Neu (de) (2)', 'Neu (en) (2)' )
	&& array_diff_key( upFolder( $sandbox, 'probe-new-2' ), [ 'theme.json' => 1 ] ) === array_diff_key( $second, [ 'theme.json' => 1 ] ) && Sources::get( $appData, 'own', 'probe-new-2' ) !== null );
[ $status, $answer ] = upKeep( $appData, $second, 'both' );
check( '...and once more it is -3', $status === 200 && $answer['key'] === 'probe-new-3' && ( Sources::get( $appData, 'own', 'probe-new-3' )['name']['en_US'] ?? '' ) === 'Neu (en) (3)' );

// The key of a delivered theme and of an installed one: kept under the next free key without a question
[ , $check ] = upChoose( $appData, upPack( upTheme( 'nino', '9.0.0', 'Nino' ) ) );
check( 'the preview of a file with the key of the delivered theme says that a delivered or an installed theme has it and names the key it is kept under, and that nothing of the own themes is in the way', ( $check['theme']['other'] ?? null ) === true
	&& array_key_exists( 'taken', $check['theme'] ) === true && $check['theme']['taken'] === null && ( $check['theme']['as'] ?? '' ) === 'nino-2' );
[ $status, $answer ] = upCall( $appData, 'upload', [ 'id' => $check['id'] ] );
$copy = (array) json_decode( (string) file_get_contents( $sandbox. '/private/data/theme/own/nino-2/theme.json' ), true );
check( 'it is kept as nino-2 without a question, the delivered theme is as it was, and the copy is told from it by its name', $status === 200 && $answer['key'] === 'nino-2' && $answer['asked'] === 'nino' && $copy['key'] === 'nino-2' && $copy['name']['en_US'] === 'Nino (en) (2)'
	&& is_dir( $sandbox. '/private/data/theme/own/nino' ) === false && ( Sources::get( $appData, 'shipped', 'nino' )['name'] ?? '' ) === 'Nino' && ( Sources::get( $appData, 'shipped', 'nino' )['version'] ?? '' ) === '1.1.0' );
check( 'a second file with that key is nino-3', upKeep( $appData, upTheme( 'nino', '9.1.0', 'Nino' ) )[1]['key'] === 'nino-3' );

check( 'a theme is installed the way a package of the catalogue is placed', \Nino\Packages::place( $appData, 'theme', 'probe-pack', upTheme( 'probe-pack', '3.0.0' ) ) === true );
[ $status, $answer, $check ] = upKeep( $appData, upTheme( 'probe-pack', '4.0.0' ) );
check( 'the key of an installed theme is dealt with as the key of the delivered one: the preview says so, and the file is kept as probe-pack-2 with the installed theme as it was', ( $check['theme']['other'] ?? null ) === true && $status === 200 && $answer['key'] === 'probe-pack-2'
	&& ( Sources::get( $appData, 'installed', 'probe-pack' )['version'] ?? '' ) === '3.0.0' && ( Sources::get( $appData, 'own', 'probe-pack-2' )['version'] ?? '' ) === '4.0.0' );

[ $status, $answer ] = upKeep( $appData, upTheme( 'probe-bad', '1.0.0' ), '', UPLOAD_ERR_OK, 'probe-bad' );
check( 'the check raised no warning, and no stage is left', ninoWarnings() === [] && upStages( $sandbox ) === [] );

// The most the own themes hold
$full = $project();
$fullDir = ninoSandboxDir( $full );

for( $at = 1; $at < Theme::OWN_MOST; $at++ )
	upOwn( $fullDir, 'fill-'. $at, [ 'theme.json' => Store::form( 'theme.json', $json( [ 'key' => 'fill-'. $at, 'version' => '1.0.0', 'name' => 'Fill', 'description' => 'Fill' ] ) ) ] );

check( 'the own themes hold 199 themes', Sources::count( $full, 'own' ) === 199 && Theme::OWN_MOST === 200 );
[ $status, $answer ] = upKeep( $full, upTheme( 'the-200th', '1.0.0' ) );
check( 'the 200th theme is kept', $status === 200 && Sources::count( $full, 'own' ) === 200 );
$tree = upTree( $fullDir );
[ $status, $answer ] = upKeep( $full, upTheme( 'the-201st', '1.0.0' ) );
check( 'the 201st is refused with 409 and the code theme_many with the number the own themes hold at most, and nothing is written, nothing is held', $status === 409 && ( $answer['code'] ?? '' ) === 'theme_many' && ( $answer['params'] ?? [] ) === [ '200' ] && upTree( $fullDir ) === $tree && upStages( $fullDir ) === [] );
[ $status, $answer ] = upKeep( $full, upTheme( 'the-200th', '2.0.0' ), 'both' );
check( '...so is a copy of a theme that is there: Keep both makes a theme more', $status === 409 && $answer['code'] === 'theme_many' && Sources::count( $full, 'own' ) === 200 );
[ $status, $answer ] = upKeep( $full, upTheme( 'the-200th', '2.0.0' ), 'replace' );
check( '...and Replace is kept: it makes none', $status === 200 && $answer['replaced'] === true && Sources::count( $full, 'own' ) === 200 && Sources::get( $full, 'own', 'the-200th' )['version'] === '2.0.0' );

echo "\nC. The held file\n";

$appData = $project();
$sandbox = ninoSandboxDir( $appData );
$bytes = upPack( upTheme( 'probe-held', '1.0.0' ) );
$tree = upTree( $sandbox );

[ , $check ] = upChoose( $appData, $bytes );
[ $status, $answer ] = upCall( $appData, 'upload', [ 'id' => $check['id'] ] );
check( 'a theme that is kept lets go of its stage: no file below the data of the theme, nothing held by the session', $status === 200 && upStages( $sandbox ) === [] && isset( $_SESSION[Staging::SESSION] ) === false );
[ $status, $answer ] = upCall( $appData, 'upload', [ 'id' => $check['id'] ] );
check( 'the same name once more is refused with 409 and the code theme_unstaged - the file is not held any more', $status === 409 && ( $answer['code'] ?? '' ) === 'theme_unstaged' );

[ , $check ] = upChoose( $appData, upPack( upTheme( 'probe-dropped', '1.0.0' ) ) );
upCall( $appData, 'upload-drop', [ 'id' => str_repeat( '0', 32 ) ] );
check( 'a drop with a name that is not the held one lets go of nothing', upStages( $sandbox ) === [ '/private/data/theme/.upload-'. $check['id']. '.tgz' ] );
upCall( $appData, 'upload-drop', [ 'id' => $check['id'] ] );
[ $status, $answer ] = upCall( $appData, 'upload', [ 'id' => $check['id'] ] );
check( 'a file that was dropped is gone and cannot be kept afterwards', upStages( $sandbox ) === [] && $status === 409 && $answer['code'] === 'theme_unstaged' && Sources::get( $appData, 'own', 'probe-dropped' ) === null );

[ , $check ] = upChoose( $appData, upPack( upTheme( 'probe-late', '1.0.0' ) ) );
$_SESSION[Staging::SESSION]['until'] = time() - 1;
[ $status, $answer ] = upCall( $appData, 'upload', [ 'id' => $check['id'] ] );
check( 'a file whose time is out is refused with theme_unstaged, nothing is kept, and the stage is gone', $status === 409 && $answer['code'] === 'theme_unstaged' && upStages( $sandbox ) === [] && Sources::get( $appData, 'own', 'probe-late' ) === null );

[ , $first ] = upChoose( $appData, upPack( upTheme( 'probe-one', '1.0.0' ) ) );
[ , $second ] = upChoose( $appData, upPack( upTheme( 'probe-two', '1.0.0' ) ) );
check( 'a second file lets go of the first: one stage is held', upStages( $sandbox ) === [ '/private/data/theme/.upload-'. $second['id']. '.tgz' ] );
[ $status, $answer ] = upCall( $appData, 'upload', [ 'id' => $first['id'] ] );
check( '...and the name of the first is refused', $status === 409 && $answer['code'] === 'theme_unstaged' && Sources::get( $appData, 'own', 'probe-one' ) === null );
upCall( $appData, 'upload-drop', [ 'id' => $second['id'] ] );

// Another account, another file in the place of the held one
[ , $check ] = upChoose( $appData, upPack( upTheme( 'probe-account', '1.0.0' ) ) );
$file = $sandbox. '/private/data/theme/.upload-'. $check['id']. '.tgz';
$kept = (string) file_get_contents( $file );
ninoUser( $appData, 'other@example.com', [ ThemeCatalogue::PERM ] );
[ $status, $answer ] = upCall( $appData, 'upload', [ 'id' => $check['id'] ] );
check( 'a file held for one account is refused for another account of the same session: 409 theme_unstaged, nothing kept', $status === 409 && $answer['code'] === 'theme_unstaged' && Sources::get( $appData, 'own', 'probe-account' ) === null );
\Nino\Auth::loginUser( $appData, 'maker@example.com', 'correct horse battery staple' );
[ $status, ] = upCall( $appData, 'upload', [ 'id' => $check['id'] ] );
check( '...the first account, signed in once more, keeps it: the hold is of the account, not lost', $status === 200 && Sources::get( $appData, 'own', 'probe-account' ) !== null );

[ , $check ] = upChoose( $appData, upPack( upTheme( 'probe-swapped', '1.0.0' ) ) );
file_put_contents( $sandbox. '/private/data/theme/.upload-'. $check['id']. '.tgz', upPack( upTheme( 'probe-swapped', '6.6.6' ) ) );
[ $status, $answer ] = upCall( $appData, 'upload', [ 'id' => $check['id'] ] );
check( 'bytes that are not the bytes the session has the hash of are refused with theme_unstaged and the stage is removed - the theme that is shown is the theme that is kept', $status === 409 && $answer['code'] === 'theme_unstaged' && upStages( $sandbox ) === [] && Sources::get( $appData, 'own', 'probe-swapped' ) === null );

[ , $check ] = upChoose( $appData, upPack( upTheme( 'probe-empty', '1.0.0' ) ) );
[ $status, $answer ] = upCall( $appData, 'upload', [ 'id' => '../../private/config' ] );
check( 'a name that is no name of a stage is refused, and what is held stays held', $status === 409 && $answer['code'] === 'theme_unstaged' && upStages( $sandbox ) === [ '/private/data/theme/.upload-'. $check['id']. '.tgz' ] );
upCall( $appData, 'upload-drop', [ 'id' => $check['id'] ] );

// What a killed request leaves: a stage of no session, old enough
$old = $sandbox. '/private/data/theme/.upload-'. bin2hex( random_bytes( 16 ) ). '.tgz';
$young = $sandbox. '/private/data/theme/.upload-'. bin2hex( random_bytes( 16 ) ). '.tgz';
file_put_contents( $old, 'x' );
file_put_contents( $young, 'x' );
touch( $old, time() - Staging::HOLD - 5 );
upChoose( $appData, upPack( upTheme( 'probe-sweep', '1.0.0' ) ) );
check( 'a stage of a killed request is swept by the next check, once it is older than the time a file is held; a younger one is not touched', is_file( $old ) === false && is_file( $young ) === true );
upCall( $appData, 'upload-drop', [ 'id' => $_SESSION[Staging::SESSION]['id'] ] );
unlink( $young );
check( 'the held file of a session whose time is out is swept by the next action', ( static function() use ( &$appData, $sandbox ): bool {
	upChoose( $appData, upPack( upTheme( 'probe-out', '1.0.0' ) ) );
	$id = $_SESSION[Staging::SESSION]['id'];
	$_SESSION[Staging::SESSION]['until'] = time() - 1;
	upCall( $appData, 'upload-drop', [ 'id' => str_repeat( '0', 32 ) ] );
	return is_file( $sandbox. '/private/data/theme/.upload-'. $id. '.tgz' ) === false && isset( $_SESSION[Staging::SESSION] ) === false;
} )() );
check( 'a stage that is a link is never followed', ( static function() use ( &$appData, $sandbox ): bool {
	$target = $sandbox. '/private/outside.txt';
	file_put_contents( $target, 'keep' );
	$link = $sandbox. '/private/data/theme/.upload-'. bin2hex( random_bytes( 16 ) ). '.tgz';
	symlink( $target, $link );
	touch( $link, time() - Staging::HOLD - 5 );
	upCall( $appData, 'upload-drop' );
	$ok = is_file( $target ) === true && is_link( $link ) === true;
	unlink( $link );
	return $ok;
} )() );
check( 'nothing raised a warning', ninoWarnings() === [] );

// A refusal of the keeping that a moment later may not be: the file is held on, and the same name is kept when the lock is let go of
$lockPath = \Nino\Filesystem::path( $appData, '/data' ). '/.locks/'. sha1( \Nino\Filesystem::lockKey( $appData, Theme::LOCK ) ). '.lock';
is_dir( dirname( $lockPath ) ) === true || mkdir( dirname( $lockPath ), 0755, true );
[ , $check ] = upChoose( $appData, upPack( upTheme( 'probe-busy', '1.0.0' ) ) );
$other = fopen( $lockPath, 'c' );
flock( $other, LOCK_EX );
[ $status, $answer ] = upCall( $appData, 'upload', [ 'id' => $check['id'] ] );
flock( $other, LOCK_UN );
fclose( $other );
check( 'a keeping that finds the lock held by another change is refused with 409 theme_busy, and the file is held on', $status === 409 && $answer['code'] === 'theme_busy' && upStages( $sandbox ) === [ '/private/data/theme/.upload-'. $check['id']. '.tgz' ] && Sources::get( $appData, 'own', 'probe-busy' ) === null );
[ $status, $answer ] = upCall( $appData, 'upload', [ 'id' => $check['id'] ] );
check( '...and the retry with the same name keeps it, and lets go of the file', $status === 200 && $answer['key'] === 'probe-busy' && upStages( $sandbox ) === [] );

// The key taken between the preview and the keeping: the file is held on, the answer carries the preview as it is then, and the answer to the question is kept
[ , $check ] = upChoose( $appData, upPack( upTheme( 'probe-late', '2.0.0' ) ) );
upOwn( $sandbox, 'probe-late', upTheme( 'probe-late', '1.0.0' ) );
[ $status, $answer ] = upCall( $appData, 'upload', [ 'id' => $check['id'] ] );
check( 'a key that was taken after the preview is refused with 409 theme_exists, and the file is held on', $status === 409 && $answer['code'] === 'theme_exists' && upStages( $sandbox ) === [ '/private/data/theme/.upload-'. $check['id']. '.tgz' ] );
check( '...the answer carries what the preview says then: the version of the theme in the way, the key a copy would have, and the file itself', ( $answer['theme']['taken']['version'] ?? '' ) === '1.0.0' && ( $answer['theme']['as'] ?? '' ) === 'probe-late-2' && ( $answer['theme']['version'] ?? '' ) === '2.0.0' );
[ $status, $answer ] = upCall( $appData, 'upload', [ 'id' => $check['id'], 'how' => 'both' ] );
check( '...and Keep both with the same name keeps it under the next key and lets go of the file', $status === 200 && $answer['key'] === 'probe-late-2' && upStages( $sandbox ) === [] && Sources::get( $appData, 'own', 'probe-late' )['version'] === '1.0.0' );

// A file that is refused as a theme is let go of
[ , $check ] = upChoose( $appData, upPack( upTheme( 'probe-fine', '1.0.0' ) ) );
file_put_contents( $sandbox. '/private/data/theme/.upload-'. $check['id']. '.tgz', 'no archive' );
$_SESSION[Staging::SESSION]['sum'] = hash( 'sha256', 'no archive' );
[ $status, ] = upCall( $appData, 'upload', [ 'id' => $check['id'] ] );
check( 'a held file that is no theme any more is refused and let go of', $status === 400 && upStages( $sandbox ) === [] );

echo "\nD. Two processes, one key\n";

$appData = $project();
$sandbox = ninoSandboxDir( $appData );
$signals = $sandbox. '/signals';
is_dir( $signals ) === true || mkdir( $signals, 0700, true );
$lockFile = \Nino\Filesystem::path( $appData, '/data' ). '/.locks/'. sha1( \Nino\Filesystem::lockKey( $appData, Theme::LOCK ) ). '.lock';
$mine = upTheme( 'probe-race', '1.0.0', 'Mine' );
$theirs = upTheme( 'probe-race', '2.0.0', 'Theirs', true );
[ , $check ] = upChoose( $appData, upPack( $mine ) );

[ $near, $far ] = (array) stream_socket_pair( STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP );
$holder = proc_open( [ PHP_BINARY, __FILE__, '--hold', $lockFile, $signals. '/held', $signals. '/waits-child', $signals. '/waits-parent' ], [ [ 'file', '/dev/null', 'r' ], [ 'file', '/dev/null', 'w' ], [ 'file', '/dev/null', 'w' ] ], $pipes );

for( $wait = 0; $wait < 200000 && is_file( $signals. '/held' ) === false; $wait++ )
	usleep( 100 );

$pid = pcntl_fork();

if( $pid === 0 ) {

	fclose( $near );
	$GLOBALS['upWaiting'] = $signals. '/waits-child';
	[ $childStatus, $childBody ] = upKeep( $appData, $theirs );
	fwrite( $far, json_encode( [ $childStatus, $childBody['code'] ?? 'ok', $childBody['version'] ?? '' ] ). "\n" );
	posix_kill( getmypid(), SIGKILL );
}

fclose( $far );
$GLOBALS['upWaiting'] = $signals. '/waits-parent';
[ $status, $answer ] = upCall( $appData, 'upload', [ 'id' => $check['id'] ] );
$child = (array) json_decode( (string) fgets( $near ), true );
pcntl_waitpid( $pid, $exit );
proc_close( $holder );
unset( $GLOBALS['upWaiting'] );
clearstatcache();

$answers = [ [ $status, $answer['code'] ?? 'ok', $answer['version'] ?? '' ], $child ];
usort( $answers, static fn( array $a, array $b ): int => $a[0] <=> $b[0] );
check( 'both uploads waited for the lock the third process held, and then one of them kept its theme and the other was told the key is taken: 200 and 409 with theme_exists', is_file( $signals. '/waits-child' ) === true && is_file( $signals. '/waits-parent' ) === true
	&& $answers[0][0] === 200 && $answers[1][0] === 409 && $answers[1][1] === 'theme_exists' );
$wins = $answers[0][2];
$folder = upFolder( $sandbox, 'probe-race' );
check( 'the folder is whole: it holds all the files of the one that kept, and none of the other', $folder === ( $wins === '1.0.0' ? $mine : $theirs ) && Sources::count( $appData, 'own' ) === 1 );
check( 'no stage of the keeping is left', array_filter( upStages( $sandbox ), static fn( string $path ): bool => str_contains( $path, '/own/' ) ) === [] );

echo "\nE. The download\n";

$appData = $project();
$sandbox = ninoSandboxDir( $appData );
$files = upTheme( 'probe-down', '1.2.3', 'Down', true );
upOwn( $sandbox, 'probe-down', $files );
$source = Sources::get( $appData, 'own', 'probe-down' );
$packed = Theme::pack( $appData, $source['dir'] );
[ $status, $body, $request ] = upCall( $appData, 'download', [ 'key' => 'probe-down' ] );
$header = $request['/nino/http/response']['header'] ?? [];
$raw = $request['/nino/http/response']['body'] ?? null;
check( 'a theme of the own themes is downloaded as the file Theme packs: 200, the file as the answer, application/gzip, the name <key>-<version>.tar.gz as an attachment', $status === 200 && ( $request['/nino/http/response']['raw'] ?? false ) === true && $raw === $packed['bytes']
	&& ( $header['Content-Type'] ?? '' ) === 'application/gzip' && ( $header['Content-Disposition'] ?? '' ) === 'attachment; filename="'. $packed['file']. '"' && $packed['file'] === 'probe-down-1.2.3.tar.gz' );
check( '...with its length, no sniffing and no cache', ( $header['Content-Length'] ?? '' ) === (string) strlen( $packed['bytes'] ) && ( $header['X-Content-Type-Options'] ?? '' ) === 'nosniff' && ( $header['Cache-Control'] ?? '' ) === 'private, no-store' );
[ , , $twice ] = upCall( $appData, 'download', [ 'key' => 'probe-down' ] );
check( '...the same bytes the second time', ( $twice['/nino/http/response']['body'] ?? null ) === $raw );
$read = Theme::read( $appData, (string) $raw );
check( '...and they are a theme file the upload takes: the files of the folder, byte for byte', $read['problem'] === null && $read['files'] === $files && $read['key'] === 'probe-down' );
check( 'a download changes nothing in the project', ( static function() use ( &$appData, $sandbox ): bool {
	$tree = upTree( $sandbox, true );
	upCall( $appData, 'download', [ 'key' => 'probe-down' ] );
	return upTree( $sandbox, true ) === $tree;
} )() );

$project2 = $project();
$sandbox2 = ninoSandboxDir( $project2 );
[ $status, $body ] = upCall( $project2, 'download', [ 'key' => 'probe-down' ] );
check( 'a theme that is not there is refused with 409 and the code theme_source with the key, as a JSON error and no file', $status === 409 && ( $body['code'] ?? '' ) === 'theme_source' && ( $body['params'] ?? [] ) === [ 'probe-down' ] );
$refused = true;

foreach( [ '', '../x', 'a/b', str_repeat( 'a', 300 ), 'nino' ] as $bad ) {
	[ $status, $body ] = upCall( $project2, 'download', [ 'key' => $bad ] );
	$refused = $refused && $status === 409 && ( $body['code'] ?? '' ) === 'theme_source';
}
check( 'a key that is no key of an own theme - empty, a path, too long, the delivered theme - is refused with theme_source', $refused === true );

echo "\nF. The delete\n";

$appData = $project();
$sandbox = ninoSandboxDir( $appData );
upOwn( $sandbox, 'probe-gone', upTheme( 'probe-gone', '1.0.0' ) );
upOwn( $sandbox, 'probe-stay', upTheme( 'probe-stay', '1.0.0' ) );
$stay = upFolder( $sandbox, 'probe-stay' );
[ $status, $body ] = upCall( $appData, 'delete', [ 'key' => 'probe-gone' ] );
check( 'a theme of the own themes is taken away: 200 with its key, the folder is gone and no stage of the delete is left', $status === 200 && ( $body['key'] ?? '' ) === 'probe-gone' && file_exists( $sandbox. '/private/data/theme/own/probe-gone' ) === false && upStages( $sandbox ) === [] );
check( '...every other theme is as it was, and the list does not have it', upFolder( $sandbox, 'probe-stay' ) === $stay && array_column( upCall( $appData, 'list' )[1]['stock'], 'key' ) !== [] && in_array( 'probe-gone', array_column( upCall( $appData, 'list' )[1]['stock'], 'key' ), true ) === false );
check( '...and it is one line of the activity log that names the theme', upLogged( $appData, 'Delete own theme "probe-gone"' ) === 1 );
[ $status, $body ] = upCall( $appData, 'delete', [ 'key' => 'probe-gone' ] );
check( 'one that is gone is refused with 409 and theme_source, and the refusal wrote no second line', $status === 409 && $body['code'] === 'theme_source' && $body['params'] === [ 'probe-gone' ] && upLogged( $appData, 'Delete own theme "probe-gone"' ) === 1 );
[ $status, $body ] = upCall( $appData, 'delete', [ 'key' => 'nino' ] );
check( 'the delivered theme is no theme of the own themes: theme_source, and it is still there', $status === 409 && $body['code'] === 'theme_source' && Sources::get( $appData, 'shipped', 'nino' ) !== null );

$activated = Theme::activate( $appData, 'own', 'probe-stay', Theme::stamp( $appData ) );
$tree = upTree( $sandbox, true );
[ $status, $body ] = upCall( $appData, 'delete', [ 'key' => 'probe-stay' ] );
check( 'the working theme is refused with 409 and theme_working with its key, and nothing is changed', $activated['problem'] === null && $status === 409 && $body['code'] === 'theme_working' && $body['params'] === [ 'probe-stay' ] && upTree( $sandbox, true ) === $tree );
[ , $other ] = upKeep( $appData, upTheme( 'probe-stay', '1.0.1' ), 'both' );
[ $status, ] = upCall( $appData, 'delete', [ 'key' => $other['key'] ] );
check( 'a copy of the working theme under another key is no working theme and is taken away', $status === 200 && file_exists( $sandbox. '/private/data/theme/own/'. $other['key'] ) === false );

// A delete that fails to put the folder aside says so with words of its own, the key in them, and the theme is as it was
upOwn( $sandbox, 'probe-cut', upTheme( 'probe-cut', '1.0.0' ) );
$GLOBALS['upRename'] = [ 'fail' => true ];
[ $status, $body ] = upCall( $appData, 'delete', [ 'key' => 'probe-cut' ] );
unset( $GLOBALS['upRename'] );
$ownWords = [ 'en_US' => (array) require NINO_FEATURES_DIR. '/Theme/text/en_US.php', 'de_DE' => (array) require NINO_FEATURES_DIR. '/Theme/text/de_DE.php' ];
check( 'a theme that cannot be put aside is refused with 500 and the code theme_ownremove with its key, and it is there as it was', $status === 500 && $body['code'] === 'theme_ownremove' && $body['params'] === [ 'probe-cut' ] && Sources::get( $appData, 'own', 'probe-cut' ) !== null );
check( '...its words are its own - they name the theme and not the working theme - in both languages', ( $ownWords['en_US']['[[/_admin/error/theme_ownremove]]'] ?? '' ) !== '' && ( $ownWords['de_DE']['[[/_admin/error/theme_ownremove]]'] ?? '' ) !== ''
	&& str_contains( $ownWords['en_US']['[[/_admin/error/theme_ownremove]]'], '%s' ) === true && stripos( $ownWords['en_US']['[[/_admin/error/theme_ownremove]]'], 'working' ) === false && stripos( $ownWords['de_DE']['[[/_admin/error/theme_ownremove]]'], 'Arbeits' ) === false );

// A real delete that is killed after it put the folder aside: the name it used begins with a dot, so the theme is gone from the list and the count, and the next change of the own themes - an upload - removes it
$signals = $sandbox. '/signals';
is_dir( $signals ) === true || mkdir( $signals, 0700, true );
$count = Sources::count( $appData, 'own' );
$pid = pcntl_fork();

if( $pid === 0 ) {

	$GLOBALS['upRename'] = [ 'fail' => false, 'stop' => $signals. '/aside' ];
	upCall( $appData, 'delete', [ 'key' => 'probe-cut' ] );
	posix_kill( getmypid(), SIGKILL );
}

for( $wait = 0; $wait < 20000 && is_file( $signals. '/aside' ) === false; $wait++ )
	usleep( 500 );

posix_kill( $pid, SIGKILL );
pcntl_waitpid( $pid, $exit );
clearstatcache();
$left = array_values( array_filter( (array) scandir( $sandbox. '/private/data/theme/own' ), static fn( string $name ): bool => str_contains( $name, 'probe-cut' ) ) );
check( 'a delete that is killed after it put the folder aside leaves one folder, with a dot at the front of its name', is_file( $signals. '/aside' ) === true && count( $left ) === 1 && preg_match( '/^\.probe-cut\.[0-9a-f]{12}\.tmp$/D', $left[0] ) === 1 );
check( '...it is no theme: the list does not have it and the own themes do not count it', Sources::get( $appData, 'own', 'probe-cut' ) === null && Sources::count( $appData, 'own' ) === $count - 1 );
upKeep( $appData, upTheme( 'probe-sweeper', '1.0.0' ) );
check( '...and an upload, which is another change of the own themes, removes it', array_values( array_filter( (array) scandir( $sandbox. '/private/data/theme/own' ), static fn( string $name ): bool => str_contains( $name, 'probe-cut' ) ) ) === [] );

// A stage that was left in the own themes by a stopped keeping is removed by the next upload, whatever the next upload is
mkdir( $sandbox. '/private/data/theme/own/.probe-stage.0123456789ab.tmp', 0755, true );
file_put_contents( $sandbox. '/private/data/theme/own/.probe-stage.0123456789ab.tmp/theme.json', '{}' );
upKeep( $appData, upTheme( 'probe-sweeper-2', '1.0.0' ) );
check( 'a stage in the own themes is removed by an upload', is_dir( $sandbox. '/private/data/theme/own/.probe-stage.0123456789ab.tmp' ) === false );

// The working theme of the own themes is downloaded from its own folder, which can hold what the working copy does not
file_put_contents( $sandbox. '/private/data/theme/own/probe-stay/README.md', "# notes\n" );
$packed = Theme::pack( $appData, $sandbox. '/private/data/theme/own/probe-stay' );
[ $status, , $request ] = upCall( $appData, 'download', [ 'key' => 'probe-stay' ] );
check( 'the working theme that is a theme of the own themes is downloaded: the own folder is packed, not the working copy', $status === 200 && ( $request['/nino/http/response']['body'] ?? '' ) === $packed['bytes'] && Theme::read( $appData, $packed['bytes'] )['files']['README.md'] === "# notes\n"
	&& is_file( Store::dir( $appData ). '/README.md' ) === false );
check( 'nothing raised a warning', ninoWarnings() === [] );

echo "\nG. The right of the panel\n";

$appData = $project();
$sandbox = ninoSandboxDir( $appData );
upOwn( $sandbox, 'probe-right', upTheme( 'probe-right', '1.0.0' ) );
ninoUser( $appData, 'theme-only@example.com', [ '/_admin/theme/manage' ] );
$tree = upTree( $sandbox );
$refused = true;

foreach( [ 'list', 'picture', 'activate', 'upload-check', 'upload-drop', 'upload', 'download', 'delete' ] as $action ) {
	[ $status, $body ] = upCall( $appData, $action, [ 'key' => 'probe-right', 'id' => str_repeat( '0', 32 ) ] );

	if( $status !== 403 ) {
		$refused = false;
	}
}
check( 'an account with the right of Theme and not the right of the catalogue is refused by every action with 403, and nothing is changed', $refused === true && upTree( $sandbox ) === $tree );

ninoDone( $appData );

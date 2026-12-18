<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-lab-look-tokens-smoke.php		Contract test for the tokens a look carries: a look that sets tokens travels with them through the look pool, the lab and a theme, and a look of tokens
 *																	alone - no css file - is a look wherever a look is read, through the real actions of the panel and real requests of the website
 *
 *																	A. the look pool: an entry of tokens alone is listed, drawn as a tile and imported; what is no entry stays none
 *																	B. copying a look into the own pool and duplicating an entry: the tokens go along, no empty file is made
 *																	C. saving in the lab: a look with tokens changes its label or its ground and keeps them; the tokens are held to the register; the form of the file
 *																	D. taking a look away, and the list of the lab
 *																	E. a theme: its sources, keeping the working theme, taking a look from it, the file, a state of the theme
 *																	F. a block of the pool with looks of tokens: listed with its looks, its tile, its looks taken
 *
 *	Usage: php features/ThemeLab/tests/theme-lab-look-tokens-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeLab/tests/theme-lab-look-tokens-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );

/** Copy a folder with everything in it */
function lookCopy( string $from, string $to ): void {

	mkdir( $to, 0755, true );

	foreach( (array) scandir( $from ) as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $from. '/'. $name ) === true ? lookCopy( $from. '/'. $name, $to. '/'. $name ) : copy( $from. '/'. $name, $to. '/'. $name );
}

/** Remove a folder this test made */
function lookRemove( string $dir ): void {

	foreach( is_dir( $dir ) === true ? (array) scandir( $dir ) : [] as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $dir. '/'. $name ) === true && is_link( $dir. '/'. $name ) === false ? lookRemove( $dir. '/'. $name ) : unlink( $dir. '/'. $name );

	@rmdir( $dir );
}

// The features directory of this run: the features the lab asks for, and the one whose component is off - the pools are the ones this suite makes. The pool of the block pool the checkout
// delivers is held by theme-lab-pool-delivered-smoke.php; it is left here to show that the list of the looks never reads it
$features = sys_get_temp_dir(). '/nino-theme-lab-looktokens-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static fn() => lookRemove( $features ) );

foreach( [ 'Basis', 'Design', 'Theme', 'Builder', 'ThemeLab', 'Countdown', 'Collections', 'Social', 'Gallery', 'Slider' ] as $name ) {
	lookCopy( dirname( __DIR__, 2 ). '/'. $name, $features. '/'. $name );
	lookRemove( $features. '/'. $name. '/tests' );
}

lookRemove( $features. '/ThemeLab/pool-looks' );
lookRemove( $features. '/ThemeLab/pool' );

defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

use Nino\Modules\Theme;
use Nino\Modules\ThemeLab;
use Nino\Modules\ThemeLab\BlockPool;
use Nino\Modules\ThemeLab\LookPool;
use Nino\Preview;

/** The next request: the register is read anew and the modules start */
function lookRestart( array &$appData ): void {

	$appData['/nino/modules'] = array_values( array_unique( array_merge( [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Elements', '\\Nino\\Modules\\Navigation' ], (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] ) ) ) );
	unset( $appData['/nino/html/assets']['/.cache/style.css'], $appData['./nino/theme/drafts'] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
}

/** One action of the panel of the lab, as the workbench sends it; the body of an answer that is no json (the file) is as it is */
function lookCall( array &$appData, string $action, array $data = [] ): array {

	$data += [ 'locale' => 'en_US' ];
	[ $status, $body, $request ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, 'theme-lab/'. $action );

	return [ $status, is_string( $body ) === true ? $body : json_decode( (string) json_encode( $body ), true ), $request ];
}

/** The whole answer to a request of the website: the request, the response of the route with its callbacks, and the drawing of the page */
function lookAnswer( array &$appData, string $uri ): array {

	$request = [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri, 'REMOTE_ADDR' => '127.0.0.1' ];
	\Nino\Http::request( $appData, $request );
	\Nino\Http::response( $appData, $request );
	\Nino\Html::response( $appData, $request );

	return $request['/nino/http/response'];
}

/** The files of a folder, relative path => md5; what the kernel keeps on its own - the hidden folders (locks, logs, previews) and the register - is left out */
function lookTree( string $base ): array {

	$tree = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true && preg_match( '~/\\.|^/private/config\\.php$|^/private/data/cache/|/live/report\\.php$~', substr( $file->getPathname(), strlen( $base ) ) ) !== 1 )
			$tree[substr( $file->getPathname(), strlen( $base ) )] = md5_file( $file->getPathname() );

	ksort( $tree );

	return $tree;
}

/** The files of a folder, path below it => bytes */
function lookFilesOf( string $base ): array {

	$files = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true )
			$files[substr( $file->getPathname(), strlen( $base ) + 1 )] = (string) file_get_contents( $file->getPathname() );

	ksort( $files );

	return $files;
}

/** An entry put in a folder: path below it => bytes */
function lookPut( string $dir, array $files ): void {

	foreach( $files as $path => $bytes ) {

		$file = $dir. '/'. $path;
		is_dir( dirname( $file ) ) === true || mkdir( dirname( $file ), 0777, true );
		file_put_contents( $file, $bytes );
	}
}

/** The names in a folder, the ones with a dot included */
function lookNames( string $dir ): array {
	return array_values( array_diff( is_dir( $dir ) === true ? (array) scandir( $dir ) : [], [ '.', '..' ] ) );
}

/** The files of an entry in the order lookFilesOf() has them */
function lookSorted( array $files ): array {

	ksort( $files );

	return $files;
}

/** The files of an entry: the part.json of its group with the one look and the css of the look */
function lookEntry( string $group, string $component, string $word, string $css, array $entry = [], string $contract = 'basis@^1.0', array $part = [] ): array {

	return [
		'parts/'. $group. '/part.json'	=> (string) json_encode( [ 'contract' => $contract, 'looks' => [ $component => [ $word => $entry + [ 'label' => [ 'de_DE' => ucfirst( $word ), 'en_US' => ucfirst( $word ) ] ] ] ] ] + $part, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ). "\n",
		'parts/'. $group. '/looks/'. $component. '.'. $word. '.css'	=> $css,
	];
}

/** What the css of the website holds: the bundle the response builds, and the stylesheet the theme builds from its parts */
function lookSite( array &$appData ): string {

	lookAnswer( $appData, '/' );
	$dir = ninoSandboxDir( $appData );
	$css = (string) @file_get_contents( $dir. '/private/assets/theme.css' );

	foreach( glob( $dir. '/public/.cache/*.css' ) ?: [] as $file )
		$css .= (string) file_get_contents( $file );

	return $css;
}

/** A restore of a backup, as the panel of the backups does it; the files the restore may sweep are older than the second it is made in */
function lookRestore( array &$appData, string $id ): int {

	$sandbox = ninoSandboxDir( $appData );

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $sandbox, \FilesystemIterator::SKIP_DOTS ) ) as $file )
		if( $file->isFile() === true && $file->isLink() === false )
			touch( $file->getPathname(), time() - 10 );

	clearstatcache();
	\Nino\Backup::$second = time() + 100;
	$restored = ninoCall( $appData, [ \Nino\Modules\Backups\Admin::class, 'apiRestore' ], [ 'date' => $id ] );
	\Nino\Backup::$second = null;
	unset( $appData['./nino/filesystem/cache'] );
	clearstatcache();
	\Nino\Auth::loginUser( $appData, 'maker@example.com', 'correct horse battery staple' );

	return $restored[0];
}

/** What the kernel reads back of the file: the files of one folder of the feature, pool or pool-looks - path below it => bytes; null where the kernel reads no file */
function lookRead( mixed $bytes, string $folder ): ?array {

	$all = is_string( $bytes ) === true ? \Nino\Archive::read( $bytes, 'ThemeLab', \Nino\Modules\ThemeLab\BlockPool::fileEntries(), \Nino\Blocks::MAX_PICTURE, \Nino\Packages::LIMITS[\Nino\Packages::THEME]['bytes'] ) : null;

	if( is_array( $all ) === false )
		return null;

	$files = [];

	foreach( $all as $path => $content )
		if( str_starts_with( (string) $path, $folder. '/' ) === true )
			$files[substr( (string) $path, strlen( $folder ) + 1 )] = $content;

	return $files;
}

/**
 *	A project with the features switched on and a signed-in account that holds the right of the lab - the backup and the restore of the project are made in it as well
 *
 *	@param		bool			$withPage			Whether the project has a page of its own - then it is no theme website
 *
 *	@return 	array											$appData
 */
$project = static function( bool $withPage ): array {

	$appData = ninoSandbox( 'theme-lab-looktokens' );
	$dir = ninoSandboxDir( $appData );
	mkdir( $dir. '/private', 0755, true );
	mkdir( $dir. '/public', 0755, true );

	foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
		is_dir( $dir. $sub ) === true || mkdir( $dir. $sub, 0777, true );

	\Nino\Filesystem::putFileContent( $appData, '/config.php', [
		'/nino/error/display'			=> true,
		'/nino/auth/maxtries'			=> 5,
		'/nino/auth/cooldown'			=> 3600,
		'/nino/locales/native'		=> $appData['/nino/locales/native'],
		'/nino/locales/available'	=> $appData['/nino/locales/available'],
	] );
	$appData['/nino/auth/roles'] = \Nino\Modules\Users\Roles::defaults( $appData );

	if( $withPage === true ) {
		$appData['/nino/http/routes']['GET://'] = [ 'uri' => '/start', 'body' => '[template /templates/page-start]', 'navs' => [ 'main' => 1 ] ];
		\Nino\AppData::writeContentData( $appData, [ '/nino/http/routes' ] );
	}

	foreach( [ 'basis', 'design', 'theme', 'builder', 'theme-lab' ] as $key )
		if( \Nino\Features::activate( $appData, $key ) !== true )
			throw new \RuntimeException( 'cannot switch on '. $key );

	lookRestart( $appData );
	ninoUser( $appData, 'maker@example.com' );

	return $appData;
};

$appData = $project( false );
$dir = ninoSandboxDir( $appData );
$own = $dir. '/private/data/theme-lab/pool-looks';
$delivered = $features. '/ThemeLab/pool-looks';
$version = (string) \Nino\Features::get( $appData, 'theme-lab' )['version'];

// What a refusal says: every code of the pool that an action answered, to be held to its sentences at the end
$said = [];
$call = static function( string $action, array $data = [] ) use ( &$appData, &$said ): array {

	$answer = lookCall( $appData, $action, $data );

	if( is_array( $answer[1] ) === true && is_string( $answer[1]['code'] ?? null ) === true && str_starts_with( $answer[1]['code'], 'theme-lab_pool_look_' ) === true )
		$said[$answer[1]['code']] = $answer[1]['params'] ?? [];

	return $answer;
};

$stamp = static function() use ( &$appData ): string { return Theme::stamp( $appData ); };
$working = static function() use ( &$appData ): array { return Theme::current( $appData )['files']; };
$part = static function( string $group ) use ( $working ): array { return (array) json_decode( (string) ( $working()['parts/'. $group. '/part.json'] ?? '' ), true ); };


$tokens = [ 'button.radius' => '2rem', 'button.space' => '1.25rem' ];
$pillCss = ".button--look-pillar { border-radius: 999px; }\n";

/** The files of an entry that has tokens and, where css is given, the file of the look */
function tokEntry( string $component, string $word, array $tokens, ?string $css = null, array $entry = [], string $group = 'button' ): array {

	$files = [ 'parts/'. $group. '/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0', 'looks' => [ $component => [ $word => $entry + [ 'label' => [ 'de_DE' => ucfirst( $word ), 'en_US' => ucfirst( $word ) ], 'tokens' => $tokens ] ] ] ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ). "\n" ];

	if( $css !== null )
		$files['parts/'. $group. '/looks/'. $component. '.'. $word. '.css'] = $css;

	return $files;
}

// The delivered pool: a look of tokens only, a look with tokens and css, and what is no entry - a look with neither, with an empty map of tokens, and tokens of another component
$deliveredEntries = [
	'button-round'			=> tokEntry( 'button', 'round', $tokens ),
	'button-pillar'			=> tokEntry( 'button', 'pillar', $tokens, $pillCss ),
	'bad-nothing'				=> tokEntry( 'button', 'nothing', [] ),
	'bad-foreign'				=> tokEntry( 'button', 'foreign', [ 'button-group.gap' => '1rem' ] ),
	'bad-css-only'			=> lookEntry( 'button', 'button', 'plain', '' ) ,
];
unset( $deliveredEntries['bad-css-only']['parts/button/looks/button.plain.css'] );

foreach( $deliveredEntries as $key => $files )
	lookPut( $delivered. '/'. $key, $files );

$keysOf = static function( array $entries ): array { return array_column( $entries, 'key' ); };
$row = static function( array $entries, string $key ): array {

	foreach( $entries as $one )
		if( $one['key'] === $key )
			return $one;

	return [];
};
$fresh = static function() use ( &$appData, &$dir, &$own, $project ): void {

	$appData = $project( false );
	$dir = ninoSandboxDir( $appData );
	$own = $dir. '/private/data/theme-lab/pool-looks';
};
$take = static function( string $entry, array $more = [] ) use ( $call, $stamp ): array { return $call( 'lookpool-take', [ 'entry' => $entry, 'stamp' => $stamp() ] + $more ); };
$save = static function( array $files ) use ( &$appData, $stamp ): array { return lookCall( $appData, 'save', [ 'stamp' => $stamp(), 'files' => $files ] ); };
$lookOf = static function( string $word, string $component = 'button' ) use ( $part ): array { return (array) ( $part( 'button' )['looks'][$component][$word] ?? [] ); };

echo "A. The look pool: a look of tokens only\n";

[ $status, $list ] = $call( 'lookpool-list' );
$entries = $list['entries'] ?? [];
check( 'a look that sets tokens and has no css file is an entry: listed with no reason, its labels, and not off', $status === 200 && ( $row( $entries, 'button-round' )['reason'] ?? 'x' ) === '' && ( $row( $entries, 'button-round' )['off'] ?? null ) === false
	&& ( $row( $entries, 'button-round' )['labels'] ?? [] ) === [ 'de_DE' => 'Round', 'en_US' => 'Round' ] && ( $row( $entries, 'button-round' )['look'] ?? '' ) === 'round' );
check( 'a look with tokens and its css is an entry as it was', ( $row( $entries, 'button-pillar' )['reason'] ?? 'x' ) === '' );
check( 'a look with no css and no tokens is none: its reason says the part.json and the css; an empty map of tokens is no tokens', str_contains( (string) ( $row( $entries, 'bad-css-only' )['reason'] ?? '' ), 'and no more' ) === true && str_contains( (string) ( $row( $entries, 'bad-nothing' )['reason'] ?? '' ), 'and no more' ) === true );
check( 'tokens of another component of the group are the kernel\'s to refuse: the entry is listed with its sentence', str_contains( (string) ( $row( $entries, 'bad-foreign' )['reason'] ?? '' ), 'tokens of the look' ) === true );

$fresh();
$workingBefore = $working();
[ $status, $made ] = $call( 'lookpool-tile', [ 'entry' => 'button-round', 'token' => '' ] );
$draftOf = static function( string $token ) use ( &$appData ): array { return (array) \Nino\Filesystem::getFileContent( $appData, \Nino\Preview::DIR. '/'. ThemeLab::TILE. '/'. $token. '/draft.json', [] ); };
check( 'the tile of a look of tokens only is a draft: 200, state ok, and nothing is written', $status === 200 && ( $made['state'] ?? '' ) === 'ok' && $working() === $workingBefore );
check( 'the draft of the tile holds the part.json with the look and its tokens, and no file for the look: none is asked of the entry', array_keys( (array) ( $draftOf( (string) ( $made['token'] ?? '' ) )['files'] ?? [] ) ) === [ 'parts/button/part.json' ]
	&& ( json_decode( (string) ( $draftOf( (string) ( $made['token'] ?? '' ) )['files']['parts/button/part.json'] ?? '' ), true )['looks']['button']['round']['tokens'] ?? [] ) === $tokens );

[ $status, $taken ] = $take( 'button-round' );
$round = $lookOf( 'round' );
check( 'it is imported: 200, the look has its tokens as the entry has them and where it came from, and no css file is made', $status === 200 && ( $round['tokens'] ?? [] ) === $tokens && ( $round['source']['theme'] ?? '' ) === 'theme-lab'
	&& isset( $working()['parts/button/looks/button.round.css'] ) === false && array_keys( array_diff_assoc( $working(), $workingBefore ) ) === [ 'parts/button/part.json' ] );
[ $status, $again ] = $take( 'button-round' );
check( 'it is a look the working theme has: theme-lab_taken, as for a look with a file', $status === 409 && ( $again['code'] ?? '' ) === 'theme-lab_taken' );
[ $status ] = $take( 'button-pillar' );
check( 'a look with tokens and css is imported with both', $status === 200 && ( $lookOf( 'pillar' )['tokens'] ?? [] ) === $tokens && ( $working()['parts/button/looks/button.pillar.css'] ?? '' ) === $pillCss );
[ $status, $asked ] = $take( 'bad-foreign' );
check( 'an entry the kernel refuses is not imported', $status === 409 || $status === 400 );
check( 'the key order of the part.json is the order of the form: label, tokens, source - and the tokens are sorted by name', array_keys( $lookOf( 'round' ) ) === [ 'label', 'tokens', 'source' ] && array_keys( $lookOf( 'round' )['tokens'] ) === [ 'button.radius', 'button.space' ] );

echo "\nB. Copying and duplicating a look of tokens only\n";

[ $status, $copied ] = $call( 'lookpool-copy', [ 'group' => 'button', 'component' => 'button', 'look' => 'round', 'entry' => 'my-round', 'stamp' => $stamp() ] );
$files = lookFilesOf( $own. '/my-round' );
$json = json_decode( (string) ( $files['parts/button/part.json'] ?? '' ), true );
check( 'a look of tokens only is copied into the own pool with its tokens and no file: the folder holds the part.json alone, and the entry has no source', $status === 200 && array_keys( $files ) === [ 'parts/button/part.json' ]
	&& ( $json['looks']['button']['round']['tokens'] ?? [] ) === $tokens && isset( $json['looks']['button']['round']['source'] ) === false );
[ , $list ] = $call( 'lookpool-list' );
check( 'the own entry is listed as good and the working theme has the look', ( $row( $list['entries'], 'my-round' )['reason'] ?? 'x' ) === '' && ( $row( $list['entries'], 'my-round' )['own'] ?? null ) === true && ( $row( $list['entries'], 'my-round' )['has'] ?? null ) === true );
[ $status ] = $call( 'lookpool-copy', [ 'group' => 'button', 'component' => 'button', 'look' => 'pillar', 'entry' => 'my-pillar', 'stamp' => $stamp() ] );
$files = lookFilesOf( $own. '/my-pillar' );
check( 'a look with tokens and css is copied with both', $status === 200 && array_keys( $files ) === [ 'parts/button/looks/button.pillar.css', 'parts/button/part.json' ] && ( json_decode( $files['parts/button/part.json'], true )['looks']['button']['pillar']['tokens'] ?? [] ) === $tokens );

// A look that says only its label is copied as it was: with an empty file, which is what makes it an entry
[ $status ] = $save( [ 'parts/button/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0', 'looks' => [ 'button' => [ 'round' => $lookOf( 'round' ), 'pillar' => $lookOf( 'pillar' ), 'bare' => [ 'label' => 'Bare' ] ] ] ] ) ] );
[ $copyStatus ] = $call( 'lookpool-copy', [ 'group' => 'button', 'component' => 'button', 'look' => 'bare', 'entry' => 'my-bare', 'stamp' => $stamp() ] );
check( 'a look with a label and neither css nor tokens is copied with the empty file it has always been given', $status === 200 && $copyStatus === 200 && lookFilesOf( $own. '/my-bare' )['parts/button/looks/button.bare.css'] === '' );

[ $status, $dup ] = $call( 'lookpool-duplicate', [ 'entry' => 'button-round', 'word' => 'ball', 'names' => [ 'de_DE' => 'Ball', 'en_US' => 'Ball' ] ] );
$files = lookFilesOf( $own. '/'. ( $dup['key'] ?? '-' ) );
$json = json_decode( (string) ( $files['parts/button/part.json'] ?? '' ), true );
check( 'a look of tokens only is duplicated with the new word and the same tokens, and no file is made', $status === 200 && ( $dup['key'] ?? '' ) === 'button-round-2' && array_keys( $files ) === [ 'parts/button/part.json' ]
	&& array_keys( $json['looks']['button'] ?? [] ) === [ 'ball' ] && ( $json['looks']['button']['ball']['tokens'] ?? [] ) === $tokens && ( $json['looks']['button']['ball']['label']['en_US'] ?? '' ) === 'Ball' );
[ $status, $dup ] = $call( 'lookpool-duplicate', [ 'entry' => 'button-pillar', 'word' => 'tall', 'names' => [ 'en_US' => 'Tall' ] ] );
$files = lookFilesOf( $own. '/'. ( $dup['key'] ?? '-' ) );
check( 'a look with tokens and css is duplicated with both: the class of the css has the new word', $status === 200 && array_keys( $files ) === [ 'parts/button/looks/button.tall.css', 'parts/button/part.json' ] && $files['parts/button/looks/button.tall.css'] === str_replace( 'look-pillar', 'look-tall', $pillCss )
	&& ( json_decode( $files['parts/button/part.json'], true )['looks']['button']['tall']['tokens'] ?? [] ) === $tokens );
[ $status ] = $call( 'lookpool-duplicate', [ 'entry' => 'bad-nothing', 'word' => 'x', 'names' => [ 'en_US' => 'X' ] ] );
check( 'an entry that is none is not duplicated', $status === 400 );

[ $status, $taken ] = $take( 'my-round', [ 'how' => 'replace' ] );
check( 'an own entry of tokens only is imported over the look: replace, the tokens of the entry', $status === 200 && ( $lookOf( 'round' )['tokens'] ?? [] ) === $tokens );

echo "\nC. The lab: saving a look with tokens\n";

$fresh();
$take( 'button-round' );
$take( 'button-pillar' );
$partText = static function() use ( $working ): string { return $working()['parts/button/part.json']; };
$edit = static function( callable $change ) use ( $part ): string {

	$json = $part( 'button' );
	$change( $json );

	return (string) json_encode( $json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n";
};
$bytesBefore = $partText();
[ $status ] = $save( [ 'parts/button/part.json' => $edit( static function( array &$json ): void { $json['looks']['button']['round']['label'] = [ 'de_DE' => 'Rund', 'en_US' => 'Round one' ]; } ) ] );
check( 'the label of a look with tokens is changed and saved: 200, the tokens stay as they were', $status === 200 && ( $lookOf( 'round' )['label']['en_US'] ?? '' ) === 'Round one' && ( $lookOf( 'round' )['tokens'] ?? [] ) === $tokens );
$sectionPart = static function( string $ground ) use ( $part ): string {

	$json = $part( 'section' );
	$json['contract'] ??= 'basis@^1.0';
	$json['looks']['section-col']['tile'] = [ 'label' => 'Tile', 'ground' => $ground, 'tokens' => [ 'section-col.pad' => '2rem', 'section-col.radius' => '1rem' ] ];

	return (string) json_encode( $json );
};
[ $status ] = $save( [ 'parts/section/part.json' => $sectionPart( 'base' ) ] );
[ $status2, $gb ] = $save( [ 'parts/section/part.json' => $sectionPart( 'alt' ) ] );
check( 'the ground of a look with tokens is changed and saved: 200, the tokens stay', $status === 200 && $status2 === 200 && ( $part( 'section' )['looks']['section-col']['tile']['ground'] ?? '' ) === 'alt' && ( $part( 'section' )['looks']['section-col']['tile']['tokens'] ?? [] ) === [ 'section-col.pad' => '2rem', 'section-col.radius' => '1rem' ] );
$beforeBad = $working();
$bad = [
	'a token the project has none of'		=> [ static function( array &$json ): void { $json['looks']['button']['round']['tokens']['button.nope'] = '1rem'; }, 'theme-lab_token' ],
	'a value its kind does not take'		=> [ static function( array &$json ): void { $json['looks']['button']['round']['tokens']['button.radius'] = 'red'; }, 'theme-lab_value' ],
	'tokens that are no map'						=> [ static function( array &$json ): void { $json['looks']['button']['round']['tokens'] = 'big'; }, 'theme-lab_part' ],
	'a key beside the known ones'				=> [ static function( array &$json ): void { $json['looks']['button']['round']['colour'] = 'red'; }, 'theme-lab_part' ],
];

foreach( $bad as $what => [ $change, $code ] ) {
	[ $status, $body ] = $save( [ 'parts/button/part.json' => $edit( $change ) ] );
	check( 'a look with '. $what. ' is refused whole: 400 '. $code. ', and the working theme is as it was', $status === 400 && ( $body['code'] ?? '' ) === $code && $working() === $beforeBad );
}

[ $status, $body ] = $save( [ 'parts/button/part.json' => $edit( static function( array &$json ): void { $json['looks']['button']['round']['tokens']['button-group.gap'] = '1rem'; } ) ] );
check( 'a token of another component of the group is refused by the kernel with its own sentence, and nothing is written', $status !== 200 && $working() === $beforeBad );
[ $status ] = $save( [ 'parts/button/part.json' => $edit( static function( array &$json ): void { $json['looks']['button']['fresh'] = [ 'label' => 'Fresh', 'tokens' => [ 'button.line' => '3px' ] ]; } ) ] );
check( 'a look that is new in the lab, with tokens and no css, is saved: 200, no file', $status === 200 && ( $lookOf( 'fresh' )['tokens'] ?? [] ) === [ 'button.line' => '3px' ] && isset( $working()['parts/button/looks/button.fresh.css'] ) === false );
[ $status ] = $save( [ 'parts/button/part.json' => $edit( static function( array &$json ): void { $json['looks']['button']['fresh']['tokens'] = []; } ) ] );
check( 'a look whose tokens are all taken away says none: the key is not written', $status === 200 && array_key_exists( 'tokens', $lookOf( 'fresh' ) ) === false );

// The form: the keys of an entry in one order and the tokens by name, whoever wrote them
$text = '{"contract":"basis@^1.0","looks":{"button":{"round":{"source":{"version":"1","theme":"theme-lab","name":{"en_US":"Look pool","de_DE":"Stilpool"}},"tokens":{"button.space":"1.25rem","button.radius":"2rem"},"ground":"alt","label":{"en_US":"Round","de_DE":"Rund"}}}}}';
$formed = \Nino\Modules\Theme\Store::form( 'parts/button/part.json', $text );
check( 'the form of a look: label, ground, tokens, source, each map by name', preg_match( '/"label".*"ground".*"tokens".*"button\.radius".*"button\.space".*"source"/s', $formed ) === 1 && preg_match( '/"de_DE": "Rund".*"en_US": "Round"/s', $formed ) === 1 );
check( 'a look with empty tokens is written with none', str_contains( \Nino\Modules\Theme\Store::form( 'parts/button/part.json', '{"contract":"basis@^1.0","looks":{"button":{"x":{"label":"X","tokens":{}}}}}' ), 'tokens' ) === false );
check( 'a look with no tokens is written as it was: label, ground, source', \Nino\Modules\Theme\Store::form( 'parts/button/part.json', '{"looks":{"button":{"x":{"source":{"theme":"t"},"ground":"alt","label":"X"}}},"contract":"basis@^1.0"}' )
	=== "{\n    \"contract\": \"basis@^1.0\",\n    \"looks\": {\n        \"button\": {\n            \"x\": {\n                \"label\": \"X\",\n                \"ground\": \"alt\",\n                \"source\": {\n                    \"theme\": \"t\"\n                }\n            }\n        }\n    }\n}\n" );

echo "\nD. The lab: removing and listing\n";

$removal = ThemeLab::removal( $appData, 'button', 'button', 'round' );
check( 'taking a look of tokens only away writes the part.json and names no file', is_array( $removal ) === true && array_keys( $removal ) === [ 'parts/button/part.json' ] );
$removalCss = ThemeLab::removal( $appData, 'button', 'button', 'pillar' );
check( 'taking a look with css away names the file as a null', is_array( $removalCss ) === true && array_keys( $removalCss ) === [ 'parts/button/part.json', 'parts/button/looks/button.pillar.css' ] && $removalCss['parts/button/looks/button.pillar.css'] === null );
[ , $listed ] = lookCall( $appData, 'list' );
$own1 = [];

foreach( $listed['looks'] ?? [] as $group )
	foreach( $group['components'] as $component )
		foreach( $component['own'] as $one )
			$own1[$one['look']] = $one;

check( 'the list of the lab has the tokens of each own look, as a map, and an empty list for a look with none', ( $own1['pillar']['tokens'] ?? null ) === $tokens && ( $own1['round']['tokens'] ?? null ) === $tokens );

$gradientTokens = [];

foreach( $listed['tokens'] ?? [] as $group )
	foreach( $group['components'] as $component )
		foreach( $component['tokens'] as $token )
			if( $token['kind'] === 'gradient' )
				$gradientTokens[] = $token;

check( 'the list of the lab gives every token of the kind gradient the words of the kernel as its options, a word each with no label of its own', $gradientTokens !== []
	&& array_filter( $gradientTokens, static fn( array $token ): bool => ( $token['options'] ?? null ) !== array_map( static fn( string $word ): array => [ $word, '' ], \Nino\Components::GRADIENTS ) ) === [] );

echo "\nE. A theme: the sources, keeping, the file\n";

[ $status, $kept ] = lookCall( $appData, 'keep', [ 'stamp' => $stamp(), 'name' => 'Tokens probe' ] );
check( 'the working theme is kept as a theme of its own: 200 - its looks of tokens go with it', $status === 200 && ( $kept['key'] ?? '' ) === 'tokens-probe' );
$kind = 'own';
[ $status, $sourced ] = lookCall( $appData, 'source', [ 'kind' => $kind, 'key' => $kept['key'] ?? '' ] );
$listedLooks = [];

foreach( $sourced['parts'] ?? [] as $one )
	foreach( $one['looks'] as $look )
		if( $one['group'] === 'button' )
			$listedLooks[] = $look['component']. '.'. $look['look'];

sort( $listedLooks );
check( 'the source lists a look of tokens only and one with css, and no look that has neither: the one that says only its label is no look of it', $status === 200 && $listedLooks === [ 'button.pillar', 'button.round' ] );
[ , $listedSource ] = lookCall( $appData, 'source', [ 'kind' => $kind, 'key' => $kept['key'] ?? '' ] );
$byLook = [];

foreach( $listedSource['parts'] ?? [] as $one )
	foreach( $one['looks'] as $look )
		$byLook[$look['look']] = $look;

check( 'a look of tokens only has its label in the list', ( $byLook['round']['label'] ?? '' ) === 'Rund' );

// The working theme moves away from the kept one; taking the look of the kept theme puts its tokens back
[ $status ] = $save( [ 'parts/button/part.json' => $edit( static function( array &$json ): void { $json['looks']['button']['round']['tokens'] = [ 'button.radius' => '9px' ]; } ) ] );
[ $status, $body ] = lookCall( $appData, 'take', [ 'stamp' => $stamp(), 'kind' => $kind, 'key' => $kept['key'] ?? '', 'group' => 'button', 'component' => 'button', 'look' => 'round', 'how' => 'replace' ] );
check( 'a look of tokens only is taken from a theme with its tokens: 200, the values of the theme replace the working theme\'s, and no file is made', $status === 200 && ( $lookOf( 'round' )['tokens'] ?? [] ) === $tokens && isset( $working()['parts/button/looks/button.round.css'] ) === false );
[ $status ] = lookCall( $appData, 'take', [ 'stamp' => $stamp(), 'kind' => $kind, 'key' => $kept['key'] ?? '', 'group' => 'button', 'component' => 'button', 'look' => 'pillar', 'how' => 'replace' ] );
check( 'a look with css and tokens is taken with both', $status === 200 && ( $lookOf( 'pillar' )['tokens'] ?? [] ) === $tokens && ( $working()['parts/button/looks/button.pillar.css'] ?? '' ) === $pillCss );

// The file of the theme: the bytes of the part.json are the bytes that were written
$packed = Theme::pack( $appData, \Nino\Modules\Theme\Store::dir( $appData ) );
$readBack = is_string( $packed['bytes'] ?? null ) === true ? Theme::read( $appData, $packed['bytes'] ) : [ 'files' => [] ];
check( 'the file of the working theme read back holds the part.json as it is: the tokens of every look', ( $readBack['files']['parts/button/part.json'] ?? '' ) === $partText() && str_contains( $partText(), 'button.radius' ) === true );


// The states of the theme: the bytes of the part.json that were written are the bytes of the state
$saved = \Nino\Modules\Theme\Store::under( $appData, static fn(): array => \Nino\Modules\Theme\States::save( $appData, 'probe' ), $problem );
check( 'a state saved with looks of tokens has the part.json as it is', is_array( $saved ) === true && $saved['problem'] === null && is_file( \Nino\Modules\Theme\States::path( $appData, (string) $saved['id'] ). '/theme/parts/button/part.json' )
	&& file_get_contents( \Nino\Modules\Theme\States::path( $appData, (string) $saved['id'] ). '/theme/parts/button/part.json' ) === $partText() );

echo "\nF. A block of the pool that brings looks of tokens\n";

$fresh();
$pooled = $dir. '/private/data/theme-lab/pool/tok-footer';
lookCopy( __DIR__. '/fixtures/pool/seven-forms-footer', $pooled );
lookRemove( $pooled. '/parts' );
lookPut( $pooled, [ 'parts/button/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0', 'looks' => [ 'button' => [
	'round'		=> [ 'label' => 'Round', 'tokens' => $tokens ],
	'pillar'	=> [ 'label' => 'Pillar', 'tokens' => $tokens ],
	'bare'		=> [ 'label' => 'Bare' ],
] ] ], JSON_PRETTY_PRINT ). "\n", 'parts/button/looks/button.pillar.css' => $pillCss ] );
$folder = BlockPool::block( $appData, 'tok-footer' )['folder'] ?? [];
$words = [];

foreach( BlockPool::parts( $folder ) as $one )
	foreach( $one['looks'] as $look )
		$words[] = $look['look'];

check( 'the looks of a block of the pool are those with css and those with tokens: round and pillar, and not the one that says only its label', $words === [ 'pillar', 'round' ] );
[ , $blocks ] = lookCall( $appData, 'pool-list' );
$listedBlock = array_values( array_filter( $blocks['blocks'] ?? [], static fn( array $one ): bool => $one['key'] === 'tok-footer' ) );
check( 'the block is listed with no reason', ( $listedBlock[0]['reason'] ?? 'x' ) === '' );

$tiles = ( new \ReflectionMethod( BlockPool::class, '_tileLooks' ) )->invokeArgs( null, [ &$appData, $folder ] );
$tiled = json_decode( (string) ( $tiles['parts/button/part.json'] ?? '' ), true );
check( 'the tile of the block is drawn with its looks: the part.json has round and pillar with their tokens, the file of pillar is brought and none is made for round', ( array_keys( $tiles ) === [ 'parts/button/looks/button.pillar.css', 'parts/button/part.json' ] || array_keys( $tiles ) === [ 'parts/button/part.json', 'parts/button/looks/button.pillar.css' ] )
	&& array_keys( $tiled['looks']['button'] ?? [] ) === [ 'pillar', 'round' ] && ( $tiled['looks']['button']['round']['tokens'] ?? [] ) === $tokens );
[ $status, $tileAnswer ] = lookCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'tok-footer', 'token' => '' ] );
check( 'the tile is asked for through the panel: 200, and it is drawn', $status === 200 && ( $tileAnswer['state'] ?? '' ) === 'ok' );
check( 'its draft has the part.json with both looks and the file of the look that has one', array_keys( (array) ( $draftOf( (string) ( $tileAnswer['token'] ?? '' ) )['files'] ?? [] ) ) === [ 'parts/button/looks/button.pillar.css', 'parts/button/part.json' ] || array_keys( (array) ( $draftOf( (string) ( $tileAnswer['token'] ?? '' ) )['files'] ?? [] ) ) === [ 'parts/button/part.json', 'parts/button/looks/button.pillar.css' ] );

$stampNow = $stamp();
$done = BlockPool::takeLook( $appData, 'tok-footer', 'parts/button/looks/button.round.css', $stampNow );
check( 'a look of tokens only is taken from a block of the pool: no problem, its tokens, no file', $done['problem'] === null && ( $lookOf( 'round' )['tokens'] ?? [] ) === $tokens && isset( $working()['parts/button/looks/button.round.css'] ) === false );
$done = BlockPool::takeLook( $appData, 'tok-footer', 'parts/button/looks/button.bare.css', $stamp() );
check( 'a look of the block that has neither css nor tokens is none of its looks: missing', ( $done['problem']['code'] ?? '' ) === 'missing' && array_key_exists( 'bare', (array) ( $part( 'button' )['looks']['button'] ?? [] ) ) === false );
[ $status, $viaAction ] = lookCall( $appData, 'take', [ 'stamp' => $stamp(), 'kind' => 'pool', 'key' => 'pool', 'block' => 'tok-footer', 'group' => 'button', 'component' => 'button', 'look' => 'pillar' ] );
check( 'through the action of the panel a look with tokens and css is taken with both', $status === 200 && ( $lookOf( 'pillar' )['tokens'] ?? [] ) === $tokens && ( $working()['parts/button/looks/button.pillar.css'] ?? '' ) === $pillCss );
[ $status, $copyAnswer ] = lookCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'tok-footer', 'stamp' => $stamp() ] );
$offered = array_map( static fn( array $one ): string => $one['component']. '.'. $one['look'], (array) ( $copyAnswer['looks'] ?? [] ) );
sort( $offered );
check( 'taking the block names the looks it brings: round is one of them (the working theme has it) and bare is none', $status === 200 && in_array( 'button.bare', $offered, true ) === false );

echo "\nG. A look whose tokens hold a token the project has none of\n";

$fresh();
lookPut( $own. '/button-odd', tokEntry( 'button', 'odd', [ 'button.nope' => '1rem', 'button.radius' => '2rem' ] ) );
[ $status ] = $take( 'button-odd' );
check( 'an own entry whose tokens name a token the project has none of is taken: 200, the tokens are the working theme\'s', $status === 200 && ( $lookOf( 'odd' )['tokens']['button.nope'] ?? '' ) === '1rem' );
[ $status ] = $save( [ 'parts/button/part.json' => $edit( static function( array &$json ): void { $json['looks']['button']['odd']['label'] = [ 'de_DE' => 'Seltsam', 'en_US' => 'Odd one' ]; } ) ] );
check( 'a label change of that look is saved: 200, and the token it holds stays - the values the working theme has are left as they are', $status === 200 && ( $lookOf( 'odd' )['label']['en_US'] ?? '' ) === 'Odd one' && ( $lookOf( 'odd' )['tokens']['button.nope'] ?? '' ) === '1rem' );
[ $status, $body ] = $save( [ 'parts/button/part.json' => $edit( static function( array &$json ): void { $json['looks']['button']['odd']['tokens']['button.other'] = '1rem'; } ) ] );
check( 'a token that is new to the look is held to the register all the same: 400 theme-lab_token', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_token' );
$fresh();

echo "\nH. The lab: the tokens of an addition\n";

// An addition has the token fields of a look: the same register holds them, the same kinds of value, the same refusals - and the file keeps them beside the looks
$fresh();
$take( 'button-round' );
$modOf = static function( string $word, string $component = 'button' ) use ( $part ): array { return (array) ( $part( 'button' )['mods'][$component][$word] ?? [] ); };
$editMods = static function( callable $change ) use ( $part ): string {

	$json = $part( 'button' );
	$change( $json );

	return (string) json_encode( $json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n";
};
$modTokens = [ 'button.space' => '1.25rem', 'button.radius' => '2rem' ];
[ $status ] = $save( [ 'parts/button/part.json' => $editMods( static function( array &$json ) use ( $modTokens ): void { $json['mods']['button']['pill'] = [ 'tokens' => $modTokens ]; } ) ] );
check( 'an addition with a length and a share is saved: 200, the entry has the tokens and nothing else, and the form sorts them by name', $status === 200 && $modOf( 'pill' ) === [ 'tokens' => [ 'button.radius' => '2rem', 'button.space' => '1.25rem' ] ] && array_keys( $modOf( 'pill' )['tokens'] ) === [ 'button.radius', 'button.space' ] );
check( '...the look of the same part is as it was, and the rule of the addition has both values in the build, the space as the build works it out', ( $lookOf( 'round' )['tokens'] ?? [] ) === $tokens && str_contains( lookSite( $appData ), '.button--mod-pill' ) === true && preg_match( '/\.button--mod-pill \{[^}]*--button-radius: 2rem;[^}]*--button-space: calc\( 1\.25rem \*/s', lookSite( $appData ) ) === 1 );
[ , $listed ] = lookCall( $appData, 'list' );
$buttonOf = array_column( array_column( $listed['looks'], null, 'group' )['button']['components'], null, 'component' )['button'];
check( 'the list has the tokens of an addition as a map, with its axis, and the axes of the component: small and large are said by its attribute size, quiet by its attribute tone', ( $buttonOf['mods'] ?? [] ) === [ [ 'mod' => 'pill', 'axis' => 'corner', 'tokens' => [ 'button.radius' => '2rem', 'button.space' => '1.25rem' ] ] ]
	&& array_filter( array_column( $buttonOf['axes'], 'covered', 'axis' ) ) === [ 'size' => [ 'small' => 'size', 'large' => 'size' ], 'colour' => [ 'quiet' => 'tone' ] ] );
$beforeMods = $working();
$badMods = [
	'a token the project has none of'		=> [ static function( array &$json ): void { $json['mods']['button']['pill']['tokens']['button.nope'] = '1rem'; }, 'theme-lab_token' ],
	'a value its kind does not take'		=> [ static function( array &$json ): void { $json['mods']['button']['pill']['tokens']['button.radius'] = 'red'; }, 'theme-lab_value' ],
	'tokens that are no map'						=> [ static function( array &$json ): void { $json['mods']['button']['pill']['tokens'] = 'big'; }, 'theme-lab_part' ],
	'a key beside the tokens'						=> [ static function( array &$json ): void { $json['mods']['button']['pill']['ground'] = 'alt'; }, 'theme-lab_part' ],
	'no tokens'													=> [ static function( array &$json ): void { $json['mods']['button']['pill']['tokens'] = []; }, 'theme-lab_mod_tokens' ],
];

foreach( $badMods as $what => [ $change, $code ] ) {
	[ $status, $body ] = $save( [ 'parts/button/part.json' => $editMods( $change ) ] );
	check( 'an addition with '. $what. ' is refused as a look is: 400 '. $code. ', and the working theme is as it was', $status === 400 && ( $body['code'] ?? '' ) === $code && $working() === $beforeMods );
}

[ $status ] = $save( [ 'parts/button/part.json' => $editMods( static function( array &$json ): void { $json['mods']['button']['pill']['tokens']['button-group.gap'] = '1rem'; } ) ] );
check( 'a token of another component of the group is refused by the kernel with its own sentence, and nothing is written', $status !== 200 && $working() === $beforeMods );
[ $status ] = $save( [ 'parts/button/part.json' => $editMods( static function( array &$json ): void { $json['mods']['button']['pill']['tokens']['button.line'] = '3px'; } ) ] );
check( 'a value that is added to an addition is saved beside the others', $status === 200 && ( $modOf( 'pill' )['tokens']['button.line'] ?? '' ) === '3px' && count( $modOf( 'pill' )['tokens'] ) === 3 );
[ $status ] = $save( [ 'parts/button/part.json' => $editMods( static function( array &$json ): void { $json['looks']['button']['round']['label'] = [ 'de_DE' => 'Rund', 'en_US' => 'Round one' ]; } ) ] );
check( 'a look of the part that is edited leaves the additions as they are, and an addition that is edited leaves the looks', $status === 200 && ( $modOf( 'pill' )['tokens']['button.line'] ?? '' ) === '3px' && ( $lookOf( 'round' )['label']['en_US'] ?? '' ) === 'Round one' );

// A theme from outside holds a token of an addition that the project has none of: the lab leaves it where it is, as it does for a look, and holds a new one to the register
$outside = $part( 'button' );
$outside['mods']['button']['bold'] = [ 'tokens' => [ 'button.nope' => '1rem', 'button.radius' => '1rem' ] ];
$written = Theme::write( $appData, [ 'parts/button/part.json' => (string) json_encode( $outside, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ], $stamp() );
[ $status ] = $save( [ 'parts/button/part.json' => $editMods( static function( array &$json ): void { $json['mods']['button']['bold']['tokens']['button.radius'] = '2rem'; } ) ] );
check( 'an addition that holds a token the project has none of is saved with another value changed: 200, and the token it holds stays', $written['problem'] === null && $status === 200 && ( $modOf( 'bold' )['tokens']['button.nope'] ?? '' ) === '1rem' && ( $modOf( 'bold' )['tokens']['button.radius'] ?? '' ) === '2rem' );
[ $status, $body ] = $save( [ 'parts/button/part.json' => $editMods( static function( array &$json ): void { $json['mods']['button']['bold']['tokens']['button.other'] = '1rem'; } ) ] );
check( 'a token that is new to the addition is held to the register all the same: 400 theme-lab_token', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_token' );

// The addition is taken away by a save that leaves it out, and the form of the file is as the theme writes it
[ $status, $body ] = $save( [ 'parts/button/part.json' => $editMods( static function( array &$json ): void { unset( $json['mods']['button']['bold'] ); } ) ] );
check( 'a save that leaves out an addition the theme has is refused: 400 theme-lab_part - taking one away is the action remove', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_part' && isset( $part( 'button' )['mods']['button']['bold'] ) === true );
[ $status ] = lookCall( $appData, 'remove', [ 'stamp' => $stamp(), 'group' => 'button', 'component' => 'button', 'mod' => 'bold', 'hard' => true ] );
check( 'an addition taken away by remove: the word is gone from the part, the other stays', $status === 200 && array_keys( (array) ( $part( 'button' )['mods']['button'] ?? [] ) ) === [ 'pill' ] );
$formed = \Nino\Modules\Theme\Store::form( 'parts/button/part.json', '{"mods":{"button":{"pill":{"tokens":{"button.space":"1rem","button.radius":"2rem"}},"bold":{"tokens":{"button.line":"2px"}}}},"contract":"basis@^1.0"}' );
check( 'the form of an addition: the words of a component by name, the tokens by name', preg_match( '/"bold".*"button\.line".*"pill".*"button\.radius".*"button\.space"/s', $formed ) === 1 );

echo "\nI. The lab: the words an attribute says, one by one\n";

// Every entry of ThemeLab::ATTRIBUTE_MODS is held by the server on its own: the word of that component is refused as an addition (the refusal comes before the tokens are looked at, so any token will do), and the words that are not in the
// list are not refused - the axis stays offered for them. The components are those of the features that have them
$fresh();

foreach( [ 'collections', 'social', 'gallery', 'slider' ] as $key )
	if( \Nino\Features::activate( $appData, $key ) !== true )
		throw new \RuntimeException( 'cannot switch on '. $key );

lookRestart( $appData );
ninoUser( $appData, 'maker@example.com' );

$groupOf = static function( string $component ) use ( &$appData ): string {

	foreach( \Nino\Components::groups( $appData ) as $group => $declared )
		if( in_array( $component, array_map( 'strval', (array) $declared['components'] ), true ) === true )
			return (string) $group;

	return '';
};
$modPart = static function( string $component, string $word, array $tokens ) use ( &$appData, $groupOf, $part ): array {

	$group = $groupOf( $component );
	$json = $part( $group ) ?: [ 'contract' => ThemeLab::contract( $appData, $group ) ];
	$json['mods'][$component][$word] = [ 'tokens' => $tokens ];

	return [ 'parts/'. $group. '/part.json' => (string) json_encode( $json ) ];
};

$expected = [
	'button'					=> [ 'small' => 'size', 'large' => 'size', 'quiet' => 'tone' ],
	'icon'						=> [ 'small' => 'size', 'large' => 'size' ],
	'section-title'		=> [ 'small' => 'size', 'large' => 'size' ],
	'text'						=> [ 'small' => 'size', 'large' => 'size' ],
	'social'					=> [ 'small' => 'size', 'large' => 'size' ],
	'section-col'			=> [ 'dense' => 'pad', 'airy' => 'pad', 'center' => 'align' ],
	'section-row'			=> [ 'dense' => 'gap', 'airy' => 'gap', 'center' => 'halign', 'spread' => 'halign' ],
	'slider'					=> [ 'dense' => 'gap', 'airy' => 'gap' ],
	'button-group'		=> [ 'center' => 'align' ],
	'gallery'					=> [ 'columns' => 'columns' ],
];
check( 'the list of the words an attribute says is these entries and no other: one component, one word, one attribute each', ThemeLab::ATTRIBUTE_MODS === $expected );

foreach( $expected as $component => $words )
	foreach( $words as $word => $attribute ) {

		$tree = lookTree( $dir );
		[ $status, $body ] = $save( $modPart( $component, $word, [ $component. '.x' => '1' ] ) );
		check( 'the word '. $word. ' of '. $component. ' is refused as an addition: its attribute '. $attribute. ' says it - 400 theme-lab_mod_axis with the component, the word and the attribute', $groupOf( $component ) !== '' && $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_mod_axis' && ( $body['params'] ?? [] ) === [ $component, $word, $attribute ] && lookTree( $dir ) === $tree );
	}

[ $status ] = $save( $modPart( 'button-group', 'stacked', [ 'button-group.gap' => '1rem' ] ) );
check( 'a word of an axis that the attribute says only in part is made: stacked of button-group, whose attribute align says center', $status === 200 && ( $part( 'button' )['mods']['button-group']['stacked']['tokens'] ?? [] ) === [ 'button-group.gap' => '1rem' ] );
[ $status ] = $save( $modPart( 'button', 'ink', [ 'button.radius' => '1rem' ] ) );
check( '...and ink of button, whose attribute tone says quiet and not ink', $status === 200 && isset( $part( 'button' )['mods']['button']['ink'] ) === true );
[ , $listed ] = lookCall( $appData, 'list' );
$groupButton = array_column( array_column( $listed['looks'], null, 'group' )['button']['components'], null, 'component' );
check( 'the list says it word by word: button-group has center covered by align in the axis layout, button has quiet covered by tone in the axis colour, and ink and stacked are not', ( array_column( $groupButton['button-group']['axes'], 'covered', 'axis' )['layout'] ?? null ) === [ 'center' => 'align' ] && ( array_column( $groupButton['button']['axes'], 'covered', 'axis' )['colour'] ?? null ) === [ 'quiet' => 'tone' ] );

// A word of the schema of the component is a look of it and no addition: collection-list has plain among its looks
$tree = lookTree( $dir );
[ $status, $body ] = $save( $modPart( 'collection-list', 'plain', [ 'collection-list.gap' => '1rem' ] ) );
check( 'a word that the schema of the component has as a look is refused as an addition: plain of collection-list - 400 theme-lab_mod_look with the component and the word', in_array( 'plain', (array) ( \Nino\Components::components( $appData )['collection-list']['looks'] ?? [] ), true ) === true && $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_mod_look' && ( $body['params'] ?? [] ) === [ 'collection-list', 'plain' ] && lookTree( $dir ) === $tree );
[ $status ] = $save( $modPart( 'collection-list', 'dots', [ 'collection-list.gap' => '1rem' ] ) );
check( '...and a word that it has not is made', $status === 200 && isset( $part( 'collection' )['mods']['collection-list']['dots'] ) === true );

check( 'it ended without a warning', ninoWarnings() === [] );

ninoDone( $appData );

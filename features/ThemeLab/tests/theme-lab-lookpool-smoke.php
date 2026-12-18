<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-lab-lookpool-smoke.php		Contract test for the look pool of the lab: the entries of the pool - one look of a component each - read, refused, drawn as a tile, imported into the working theme, and the own
 *																	pool written from the working theme and from an entry, through the real actions of the panel and real requests of the website
 *
 *																	A. the feature: the six actions, the log, the folder of the own pool in the backup of the project
 *																	B. reading: the delivered entries and the own ones laid over them, each refusal an entry can have - two looks, the word of a look of the schema, regular, a standard, no part.json,
 *																	   a fault the kernel finds, more files than the look, a part with no label - listed with its reason and no tile, a component of a feature that is off marked off, what is no entry
 *																	   (a name with a dot, a link, a name that is no key), the list reads pool-looks/ and never pool/, the block list never pool-looks/, and nothing of the pool is in the
 *																	   register or in the css of the website before it is imported
 *																	C. the tile: the demo of the group in the working theme with the look as the standard look, drawn without the scripts of the website, only in the draft - nothing is written,
 *																	   the group is the draft's and never the request's, a visitor and an account without the right have the start page, a refused entry, an entry that is off, a group without a
 *																	   demo and a component that has the most looks have no draft
 *																	D. importing: a copy of the look beside the looks of the part of its group with its source, a part that is made with the contract of the entry, a look the theme has is
 *																	   theme-lab_taken and replace puts the entry in its place, the ninth look of a component is its own code, a stale stamp, an entry that is refused or off, the css of the website after it
 *																	E. copying a look of the working theme into the own pool: the saved theme and not the draft, the key it is given, the question where the key is held and over, what is not copied
 *																	F. duplicating: a free key, the new word and labels, the class of the look written with the new word, the words of the lab for a word, the word of the schema, the labels
 *																	G. removing: the own entry only, a delivered one is refused, a delivered entry of the key is the entry of the pool once more
 *																	H. the limits and what a write leaves: 200 entries in the own pool, a cut write is swept by the next one, a link as the folder of the pool
 *																	I. the file: the delivered pool and the own one - blocks below ThemeLab/pool/ and entries below ThemeLab/pool-looks/, the own one of a key being the one -, an entry that is refused
 *																	   and a pool that is too large are no file
 *																	J. a backup and a restore of the own look pool: exactly the pool of the backup, with the feature on or off
 *																	K. paths and rights: a key of a request is never a path, an account without the right is 403 for each action, a website with no theme is theme-lab_no_theme
 *																	L. the words: a sentence in both languages for each code of the pool, and for no other
 *
 *	Usage: php features/ThemeLab/tests/theme-lab-lookpool-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeLab/tests/theme-lab-lookpool-smoke.php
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
$features = sys_get_temp_dir(). '/nino-theme-lab-lookpool-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static fn() => lookRemove( $features ) );

foreach( [ 'Basis', 'Design', 'Theme', 'Builder', 'ThemeLab', 'Countdown' ] as $name ) {
	lookCopy( dirname( __DIR__, 2 ). '/'. $name, $features. '/'. $name );
	lookRemove( $features. '/'. $name. '/tests' );
}

lookRemove( $features. '/ThemeLab/pool-looks' );

// The words the delivered files hold, which the answers are compared with: those of the lab in both languages, and the label of the component button
$labWords = [ 'de_DE' => (array) include $features. '/ThemeLab/text/de_DE.php', 'en_US' => (array) include $features. '/ThemeLab/text/en_US.php' ];
$buttonLabel = (array) ( ( include $features. '/Basis/components/button/component.php' )['label'] ?? [] );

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

	$appData = ninoSandbox( 'theme-lab-lookpool' );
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

$pillCss = ".button--look-pill { border-radius: 999px; letter-spacing: .04em; }\n";
$softCss = ".button--look-soft { border-radius: var(--page-radius); }\n";
$tileCss = ".section-col--look-tile { border-radius: var(--page-radius); }\n";

// The delivered pool: three good entries, one of a feature that is off, and each of the ways an entry is refused
$deliveredEntries = [
	'button-pill'			=> lookEntry( 'button', 'button', 'pill', $pillCss ),
	'button-soft'			=> lookEntry( 'button', 'button', 'soft', $softCss, [ 'label' => [ 'de_DE' => 'Weich', 'en_US' => 'Soft' ], 'directions' => [ 'soft', 'modern' ] ] ),
	'section-col-tile'	=> lookEntry( 'section', 'section-col', 'tile', $tileCss, [ 'ground' => 'alt', 'directions' => [ 'clear', 'classic' ] ] ),
	'countdown-soft'	=> lookEntry( 'countdown', 'countdown', 'soft', ".countdown--look-soft { --countdown-radius: 2px; }\n", [], 'countdown@^1.0' ),
	'bad-two'					=> [ 'parts/button/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0', 'looks' => [ 'button' => [ 'one' => [ 'label' => 'One' ], 'two' => [ 'label' => 'Two' ] ] ] ] ), 'parts/button/looks/button.one.css' => ".button--look-one { border-radius: 1px; }\n", 'parts/button/looks/button.two.css' => ".button--look-two { border-radius: 2px; }\n" ],
	'bad-schema'			=> lookEntry( 'section', 'section-col', 'card', ".section-col--look-card { border-radius: 3px; }\n", [ 'ground' => 'alt' ] ),
	'bad-regular'			=> lookEntry( 'button', 'button', 'regular', ".button--look-regular { border-radius: 4px; }\n" ),
	'bad-standard'		=> lookEntry( 'button', 'button', 'std', ".button--look-std { border-radius: 5px; }\n", [], 'basis@^1.0', [ 'standard' => [ 'button' => 'std' ] ] ),
	'bad-nopart'			=> [ 'parts/button/looks/button.lone.css' => ".button--look-lone { border-radius: 6px; }\n" ],
	'bad-kernel'			=> lookEntry( 'button', 'button', 'heavy', ".button--look-heavy { color: red !important; }\n" ),
	'bad-extra'				=> lookEntry( 'button', 'button', 'extra', ".button--look-extra { border-radius: 7px; }\n" ) + [ 'block.json' => "{}\n" ],
	'bad-nolabel'			=> [ 'parts/button/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0', 'looks' => [ 'button' => [ 'bare' => [ 'ground' => 'x' ] ] ] ] ), 'parts/button/looks/button.bare.css' => ".button--look-bare { border-radius: 8px; }\n" ],
	'bad-twocomp'			=> [ 'parts/button/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0', 'looks' => [ 'button' => [ 'one' => [ 'label' => 'One' ] ], 'button-group' => [ 'two' => [ 'label' => 'Two' ] ] ] ] ), 'parts/button/looks/button.one.css' => ".button--look-one { border-radius: 1px; }\n", 'parts/button/looks/button-group.two.css' => ".button-group--look-two { gap: 1px; }\n" ],
	'bad-order'	=> lookEntry( 'button', 'button', 'odd', ".button--look-odd { border-radius: 9px; }\n", [ 'directions' => [ 'modern', 'soft' ] ] ),
	'bad-twoparts'		=> lookEntry( 'button', 'button', 'first', ".button--look-first { border-radius: 9px; }\n" ) + lookEntry( 'section', 'section-col', 'second', ".section-col--look-second { border-radius: 9px; }\n" ),
];

foreach( $deliveredEntries as $key => $files )
	lookPut( $delivered. '/'. $key, $files );

mkdir( $delivered. '/bad-empty', 0755, true );
mkdir( $delivered. '/.hidden-entry', 0755, true );
mkdir( $delivered. '/Bad_Key', 0755, true );
lookPut( $delivered. '/.hidden-entry', lookEntry( 'button', 'button', 'ghost', ".button--look-ghost { border-radius: 1px; }\n" ) );
lookPut( $delivered. '/Bad_Key', lookEntry( 'button', 'button', 'ghost', ".button--look-ghost { border-radius: 1px; }\n" ) );
mkdir( $features. '/outside-entry', 0755, true );
lookPut( $features. '/outside-entry', lookEntry( 'button', 'button', 'linked', ".button--look-linked { border-radius: 1px; }\n" ) );
symlink( $features. '/outside-entry', $delivered. '/linked-entry' );

$keysOf = static function( array $entries ): array { return array_column( $entries, 'key' ); };
$row = static function( array $entries, string $key ): array {

	foreach( $entries as $one )
		if( $one['key'] === $key )
			return $one;

	return [];
};

echo "A. The feature\n";

$lookActions = array_values( array_filter( array_keys( \Nino\Modules\ThemeLab\Admin::actions() ), static fn( string $action ): bool => str_starts_with( $action, 'theme-lab/lookpool-' ) === true ) );
check( 'the panel has six actions of the look pool: list, tile, take, copy, duplicate and remove', $lookActions === [ 'theme-lab/lookpool-list', 'theme-lab/lookpool-tile', 'theme-lab/lookpool-take', 'theme-lab/lookpool-copy', 'theme-lab/lookpool-duplicate', 'theme-lab/lookpool-remove' ]
	&& array_keys( LookPool::actions() ) === $lookActions && array_intersect( array_keys( BlockPool::actions() ), $lookActions ) === [] );
check( 'the log has a line for each action that changes something, in English, naming the look - and none for the list and the tile', str_contains( \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/lookpool-take', [ 'entry' => 'button-pill' ] ), 'button-pill' ) === true
	&& str_contains( \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/lookpool-copy', [ 'component' => 'button', 'look' => 'mine' ] ), 'button.mine' ) === true
	&& str_contains( \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/lookpool-duplicate', [ 'entry' => 'button-pill', 'word' => 'round' ] ), 'round' ) === true
	&& str_contains( \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/lookpool-remove', [ 'entry' => 'button-pill' ] ), 'button-pill' ) === true
	&& \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/lookpool-list', [] ) === '' && \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/lookpool-tile', [ 'entry' => 'button-pill' ] ) === ''
	&& \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/pool-take', [ 'block' => 'x', 'kind' => 'pool', 'key' => 'pool' ] ) === 'Take block "x" from the block pool' );
check( 'the folder of the own look pool lies in the data the manifest names for the backup - /data/theme-lab, with the own block pool - and the feature answers no backup and no restore itself', ( include $features. '/ThemeLab/feature.php' )['data'] === [ '/data/theme-lab' ]
	&& str_starts_with( LookPool::OWN, ( include $features. '/ThemeLab/feature.php' )['data'][0]. '/' ) === true && array_key_exists( 'answers', include $features. '/ThemeLab/feature.php' ) === false );
check( 'the delivered folder is pool-looks/ of the feature, and no folder the kernel reads as the parts or the looks of a feature', LookPool::DELIVERED === '/ThemeLab/pool-looks' && BlockPool::DELIVERED === '/ThemeLab/pool' );

echo "\nB. Reading\n";

$workingBefore = $working();
$treeBefore = lookTree( $dir );
[ $status, $list ] = $call( 'lookpool-list' );
$entries = $list['entries'] ?? [];
check( 'the list is the answer: 200, the entries of the delivered folder by key, and how many more the folders have than the list holds', $status === 200 && array_keys( $list ) === [ 'entries', 'more', 'directions', 'axes' ] && $list['axes'] === \Nino\Components::MODS && $list['more'] === 0
	&& $keysOf( $entries ) === [ 'bad-empty', 'bad-extra', 'bad-kernel', 'bad-nolabel', 'bad-nopart', 'bad-order', 'bad-regular', 'bad-schema', 'bad-standard', 'bad-two', 'bad-twocomp', 'bad-twoparts', 'button-pill', 'button-soft', 'countdown-soft', 'section-col-tile' ] );
check( 'looking changes nothing: the working theme and the files of the project are as they were', $working() === $workingBefore && lookTree( $dir ) === $treeBefore );
check( 'a name with a dot, a name that is no key and a link are no entries: ghost, Bad_Key and linked-entry are not in the list', array_diff( [ '.hidden-entry', 'Bad_Key', 'linked-entry', 'ghost' ], $keysOf( $entries ) ) === [ '.hidden-entry', 'Bad_Key', 'linked-entry', 'ghost' ] );

$pill = $row( $entries, 'button-pill' );
check( 'a good entry has its group, component and look, the labels in each language, the name of its component, and is neither own nor covering, refused, off or in the working theme', $pill === [ 'key' => 'button-pill', 'kind' => 'look', 'group' => 'button', 'component' => 'button', 'componentLabel' => $pill['componentLabel'] ?? '', 'look' => 'pill', 'axis' => '', 'word' => '', 'labels' => [ 'de_DE' => 'Pill', 'en_US' => 'Pill' ],
	'directions' => [], 'own' => false, 'covers' => false, 'off' => false, 'reason' => '', 'has' => false, 'same' => false, 'clash' => false ] && ( $pill['componentLabel'] ?? '' ) !== '' );
$tile = $row( $entries, 'section-col-tile' );
check( 'an entry of another group has that group: section-col of the group section, with the labels it says', ( $tile['group'] ?? '' ) === 'section' && ( $tile['component'] ?? '' ) === 'section-col' && ( $row( $entries, 'button-soft' )['labels'] ?? [] ) === [ 'de_DE' => 'Weich', 'en_US' => 'Soft' ] && ( $tile['reason'] ?? 'x' ) === '' );

check( 'the list says the words of the directions the kernel has, in its order, once for the whole list', ( $list['directions'] ?? null ) === \Nino\Components::DIRECTIONS && ( $list['directions'][0] ?? '' ) === 'clear' && count( $list['directions'] ?? [] ) === 10 );
check( 'an entry says its directions as the part.json has them - the list in the order of the kernel - and an entry with no field says none: an empty list', ( $row( $entries, 'button-soft' )['directions'] ?? null ) === [ 'soft', 'modern' ] && ( $tile['directions'] ?? null ) === [ 'clear', 'classic' ] && ( $row( $entries, 'button-pill' )['directions'] ?? null ) === [] );
check( 'an entry whose directions the kernel refuses is listed with that reason and says no direction of its own', str_contains( (string) ( $row( $entries, 'bad-order' )['reason'] ?? '' ), 'directions' ) === true && ( $row( $entries, 'bad-order' )['directions'] ?? null ) === [] );

// Each way an entry is refused: its reason, no group of a shape that is none, and the reason says what is wrong
$reasons = [
	'bad-two'				=> 'one look of one component',
	'bad-schema'		=> 'built in',
	'bad-regular'		=> 'is the built-in look of every component',
	'bad-standard'	=> 'one look and no more',
	'bad-nopart'		=> 'exactly one part.json',
	'bad-empty'			=> 'exactly one part.json',
	'bad-twocomp'		=> 'one look of one component',
	'bad-twoparts'	=> 'exactly one part.json',
	'bad-extra'			=> 'and no more',
	'bad-nolabel'		=> 'no label',
	'bad-order'	=> 'directions',
];

foreach( $reasons as $key => $words )
	check( 'the entry '. $key. ' is listed with the reason that says it - '. $words. ' - and is not off', ( $row( $entries, $key )['reason'] ?? '' ) !== '' && str_contains( $row( $entries, $key )['reason'], $words ) === true && ( $row( $entries, $key )['off'] ?? null ) === false && ( $row( $entries, $key )['has'] ?? null ) === false );

check( 'an entry the kernel refuses - the css has !important - is listed with the sentence of the kernel', str_contains( (string) ( $row( $entries, 'bad-kernel' )['reason'] ?? '' ), 'important' ) === true );
check( 'an entry of a component the register does not know - its feature is off - is no fault: off, with no reason, and the group and the look it has', ( $row( $entries, 'countdown-soft' )['off'] ?? null ) === true && ( $row( $entries, 'countdown-soft' )['reason'] ?? 'x' ) === '' && ( $row( $entries, 'countdown-soft' )['group'] ?? '' ) === 'countdown' && ( $row( $entries, 'countdown-soft' )['componentLabel'] ?? 'x' ) === '' );
check( 'every entry of the list that is none of those is good: three have no reason', count( array_filter( $entries, static fn( array $one ): bool => $one['reason'] === '' && $one['off'] === false ) ) === 3 );

// The own pool is laid over the delivered one: an own entry of the key of a delivered one is the one, and says it covers
lookPut( $own. '/button-pill', lookEntry( 'button', 'button', 'pill', ".button--look-pill { border-radius: 2px; }\n", [ 'label' => [ 'de_DE' => 'Eigene Pille', 'en_US' => 'Own pill' ] ] ) );
lookPut( $own. '/button-own', lookEntry( 'button', 'button', 'mine', ".button--look-mine { border-radius: 3px; }\n" ) );
[ , $list ] = $call( 'lookpool-list' );
$entries = $list['entries'];
check( 'an own entry of the key of a delivered one is the one that is listed, marked own, and covers it: its labels, not the delivered ones', ( $row( $entries, 'button-pill' )['own'] ?? null ) === true && ( $row( $entries, 'button-pill' )['covers'] ?? null ) === true
	&& ( $row( $entries, 'button-pill' )['labels'] ?? [] ) === [ 'de_DE' => 'Eigene Pille', 'en_US' => 'Own pill' ] && count( array_filter( $entries, static fn( array $one ): bool => $one['key'] === 'button-pill' ) ) === 1 );
check( 'an own entry of a key the feature does not deliver is own and covers none', ( $row( $entries, 'button-own' )['own'] ?? null ) === true && ( $row( $entries, 'button-own' )['covers'] ?? null ) === false && ( $row( $entries, 'button-soft' )['own'] ?? null ) === false );
check( 'the entry that covers is read from the own folder, the delivered folder keeps what it had', LookPool::entry( $appData, 'button-pill' )['own'] === true && lookFilesOf( $delivered. '/button-pill' ) === array_replace( [], ( static function( array $files ): array { ksort( $files ); return $files; } )( $deliveredEntries['button-pill'] ) ) );

// The two pools do not read one another's folders: pool/ is the block pool's, pool-looks/ the look pool's
$deliveredBlocks = array_values( array_filter( array_diff( (array) scandir( $features. '/ThemeLab/pool' ), [ '.', '..' ] ), static fn( string $name ): bool => is_dir( $features. '/ThemeLab/pool/'. $name ) === true ) );
$blocksWithParts = array_values( array_filter( $deliveredBlocks, static fn( string $name ): bool => is_dir( $features. '/ThemeLab/pool/'. $name. '/parts' ) === true ) );
check( 'the list of the looks reads pool-looks/ and never pool/: a block of pool/ with looks of its own below parts/ is no entry, and no entry has the group header', $blocksWithParts !== []
	&& array_intersect( $deliveredBlocks, $keysOf( $entries ) ) === [] && array_filter( $entries, static fn( array $one ): bool => $one['group'] === 'header' ) === [] );
lookPut( $dir. '/private/data/theme-lab/pool/own-block', [ 'block.json' => "{}\n", 'parts/button/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0' ] ) ] );
[ , $list2 ] = $call( 'lookpool-list' );
check( 'a folder of the own block pool is no entry of the look pool either', $keysOf( $list2['entries'] ) === $keysOf( $entries ) );
lookRemove( $dir. '/private/data/theme-lab/pool' );
[ , $blocks ] = lookCall( $appData, 'pool-list' );
$poolKeys = array_map( static fn( array $block ): string => $block['key'], array_filter( $blocks['blocks'] ?? [], static fn( array $block ): bool => $block['source']['kind'] === 'pool' ) );
check( 'the list of the blocks never reads pool-looks/: no entry of the look pool is a block of the pool, though the list has the blocks the feature delivers', $deliveredBlocks !== [] && array_diff( $deliveredBlocks, $poolKeys ) === [] && array_intersect( $poolKeys, $keysOf( $entries ) ) === [] && array_diff( array_keys( \Nino\Blocks::all( $appData ) ), [ 'x' ] ) !== [] );

// Falle: the kernel reads nothing of pool-looks/ - not as a part or a look of the feature, not in the css of the website, not in the register of the looks of a component
$siteBefore = lookSite( $appData );
check( 'nothing of the pool is in the css of the website before it is imported: no look of an entry, delivered or own, is in it', array_filter( [ 'look-pill', 'look-soft', 'look-mine', 'look-tile', 'look-heavy', 'look-ghost', 'look-linked' ], static fn( string $word ): bool => str_contains( $siteBefore, $word ) === true ) === [] && $siteBefore !== '' );
check( 'nothing of it is in the register: the looks of a component are the ones of its schema', \Nino\Components::looks( $appData, 'button' )['looks'] === [] || array_diff( array_keys( \Nino\Components::looks( $appData, 'button' )['looks'] ), [ 'regular' ] ) === [] );
check( 'the parts of the working theme are as they were: no look of the pool', $working() === $workingBefore && ninoWarnings() === [] );

echo "\nC. The tile\n";

// The own entries of the first sections are gone: the delivered ones are the pool
lookRemove( $own );
$workingBefore = $working();
$treeBefore = lookTree( $dir );
$stampBefore = $stamp();
[ $status, $made ] = $call( 'lookpool-tile', [ 'entry' => 'button-pill', 'token' => '' ] );
check( 'a tile of a good entry is a draft: 200, state ok, the token and the query that asks for it, how long it holds, and the address of the start page', $status === 200 && ( $made['state'] ?? '' ) === 'ok' && preg_match( Preview::TOKEN, (string) ( $made['token'] ?? '' ) ) === 1
	&& $made['query'] === Preview::QUERY. '='. $made['token'] && $made['ttl'] === Preview::TTL && $made['address'] === '/' && array_keys( $made ) === [ 'state', 'token', 'query', 'ttl', 'address' ] );
check( 'it writes nothing: the files of the project - the working theme, the own pool, the delivered one - are as they were, and so is the stamp', $working() === $workingBefore && lookTree( $dir ) === $treeBefore && $stamp() === $stampBefore && is_dir( $own ) === false && lookFilesOf( $delivered. '/button-pill' ) !== [] );
[ , $renewed ] = $call( 'lookpool-tile', [ 'entry' => 'button-pill', 'token' => $made['token'] ] );
check( 'the token the screen holds for the tile is renewed and not made anew', ( $renewed['token'] ?? '' ) === $made['token'] );

$start = lookAnswer( $appData, '/' );
$visit = lookAnswer( $appData, '/?'. $made['query'] );
$body = (string) $visit['body'];
// The page of the demo is the first that asks for the compiled stylesheet of the website, which is a cache of the working theme: what the website has is compared from there
$siteBefore = lookSite( $appData );
check( 'the request that holds the token is answered with the demo of the group of the component - a page of its own, not the start page - though it names no demo', $visit['statusCode'] === 200 && str_contains( $body, '<title>Preview</title>' ) === true
	&& str_contains( (string) $start['body'], '<title>Preview</title>' ) === false && preg_match( '#<main id="nino-main" tabindex="-1">(.*?)</main>#s', $body, $inner ) === 1 && str_contains( $inner[1], 'class="button' ) === true );
check( 'every button of the demo is drawn in the look: it is the standard look of its component in the draft', substr_count( $body, 'button--look-pill' ) >= 6 && preg_match_all( '/class="button[^"]*"/', $body, $classes ) > 6 && count( array_filter( $classes[0], static fn( string $class ): bool => str_contains( $class, 'button--look-pill' ) === false ) ) < count( $classes[0] ) );
check( 'it is drawn with the draft: the stylesheet in it is the one of the draft and holds the css of the look', substr_count( $body, '<style data-nino-theme-preview>' ) === 1 && str_contains( $body, '.button--look-pill { border-radius: 999px; letter-spacing: .04em; }' ) === true );
check( 'it is drawn without the scripts of the website: no script element, no script.js, no text for the scripts', str_contains( $body, '<script' ) === false && str_contains( $body, 'script.js' ) === false && str_contains( $body, '[jstext]' ) === false && str_contains( $body, '[[' ) === false );
check( 'it is kept by nobody and indexed by nobody', ( $visit['header']['Cache-Control'] ?? '' ) === 'no-store' && ( $visit['header']['X-Robots-Tag'] ?? '' ) === 'noindex' );
check( 'the group is the draft\'s: the demo another group is asked for in the request is not drawn - the answer is the same page', (string) lookAnswer( $appData, '/?'. ThemeLab::DEMO. '=section&'. $made['query'] )['body'] === $body && (string) lookAnswer( $appData, '/?'. $made['query']. '&'. ThemeLab::DEMO. '=nothing-of-the-kind' )['body'] === $body );
[ $status, $pushed ] = $call( 'lookpool-tile', [ 'entry' => 'button-pill', 'group' => 'section', 'demo' => 'section', 'component' => 'section-col', 'look' => 'tile' ] );
check( 'the fields of the action never set the group: a group or a demo named in the request of the tile is not the draft\'s - the tile shows the demo of the group of the entry', $status === 200 && ( $pushed['state'] ?? '' ) === 'ok'
	&& (string) lookAnswer( $appData, '/?'. ( $pushed['query'] ?? '' ) )['body'] === $body );
check( 'only the start address: any other page with the token is that page', (string) lookAnswer( $appData, '/contact?'. $made['query'] )['body'] === (string) lookAnswer( $appData, '/contact' )['body'] );
check( 'the website is as it was while the draft is drawn: the same stylesheet, no look of the pool in it, and the working theme is as it was', lookSite( $appData ) === $siteBefore && str_contains( $siteBefore, 'look-pill' ) === false && $working() === $workingBefore );

// The demo of the lab, which the draft of the lab asks for with the query, has the scripts of the website: the tile is the only one drawn without them
$labDraft = lookCall( $appData, 'preview', [ 'stamp' => $stamp(), 'files' => [ 'theme.css' => ".lab-probe { padding: 1px; }\n" ] ] );
$labBody = (string) lookAnswer( $appData, '/?'. ThemeLab::DEMO. '=button&'. ( $labDraft[1]['query'] ?? '' ) )['body'];
check( 'the demo of the lab is as it is: the same page with the scripts of the website, for the draft of the lab and the query that names the group', str_contains( $labBody, '<title>Preview</title>' ) === true && str_contains( $labBody, '<script' ) === true );
check( 'the token of the lab draws the demo of the group the query names and not the draft of a tile, and the token of a tile asks for no demo of the query: two kinds of draft, each its own', str_contains( (string) lookAnswer( $appData, '/?'. $labDraft[1]['query'] )['body'], '<title>Preview</title>' ) === false );

// Nobody else: a visitor, an account without the right of the lab
ninoUser( $appData, 'other@example.com', [ Theme::PERM ] );
check( 'an account without the right of the lab has the start page', (string) lookAnswer( $appData, '/?'. $made['query'] )['body'] === (string) $start['body'] );
\Nino\Auth::logoutUser( $appData );
check( 'a visitor has the start page', (string) lookAnswer( $appData, '/?'. $made['query'] )['body'] === (string) $start['body'] );
\Nino\Auth::loginUser( $appData, 'maker@example.com', 'correct horse battery staple' );

// What the answer says where there is no draft
[ $status, $refused ] = $call( 'lookpool-tile', [ 'entry' => 'bad-schema' ] );
check( 'an entry that is refused has no draft: state refused with its reason, and no token', $status === 200 && ( $refused['state'] ?? '' ) === 'refused' && str_contains( (string) ( $refused['reason'] ?? '' ), 'built in' ) === true && array_keys( $refused ) === [ 'state', 'reason' ] );
[ $status, $off ] = $call( 'lookpool-tile', [ 'entry' => 'countdown-soft' ] );
check( 'an entry of a component whose feature is off has no draft: state off', $status === 200 && $off === [ 'state' => 'off' ] );
$buttonDemo = $appData[\Nino\Components::GROUPS]['button']['demo'];
$appData[\Nino\Components::GROUPS]['button']['demo'] = '';
[ $status, $bare ] = $call( 'lookpool-tile', [ 'entry' => 'button-pill' ] );
check( 'an entry of a group that has no demo has no draft: state demo', $status === 200 && $bare === [ 'state' => 'demo' ] );
$appData[\Nino\Components::GROUPS]['button']['demo'] = $buttonDemo;
[ , $drawn ] = $call( 'lookpool-tile', [ 'entry' => 'button-pill' ] );
check( 'the same entry with a demo has its draft: the check above fails for the demo and for nothing else', ( $drawn['state'] ?? '' ) === 'ok' );
[ $status, $none ] = $call( 'lookpool-tile', [ 'entry' => 'nothing-of-that' ] );
check( 'an entry the pool has not is 404 with the code theme-lab_pool_look_missing and the key', $status === 404 && ( $none['code'] ?? '' ) === 'theme-lab_pool_look_missing' && ( $none['params'] ?? [] ) === [ 'nothing-of-that' ] && ( $none['field'] ?? '' ) === 'entry' );

// A look the working theme has is drawn as the entry has it, and the working theme's own is not touched
$mine = [ 'parts/button/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0', 'looks' => [ 'button' => [ 'pill' => [ 'label' => [ 'de_DE' => 'Meine', 'en_US' => 'Mine' ] ] ] ] ] ), 'parts/button/looks/button.pill.css' => ".button--look-pill { border-radius: 3px; }\n" ];
[ $status, $saved ] = lookCall( $appData, 'save', [ 'stamp' => $stamp(), 'files' => $mine ] );
check( 'the working theme has a look of the word of the entry: saved through the lab', $status === 200 && ( $part( 'button' )['looks']['button']['pill']['label']['en_US'] ?? '' ) === 'Mine' );
$workingMine = $working();
[ , $listed ] = $call( 'lookpool-list' );
check( 'the list says that the working theme has it', ( $row( $listed['entries'], 'button-pill' )['has'] ?? null ) === true && ( $row( $listed['entries'], 'button-soft' )['has'] ?? null ) === false );
[ , $over ] = $call( 'lookpool-tile', [ 'entry' => 'button-pill' ] );
$overBody = (string) lookAnswer( $appData, '/?'. ( $over['query'] ?? '' ) )['body'];
check( 'its tile is drawn with the css of the entry in place of the theme\'s, and the theme is not changed', str_contains( $overBody, 'border-radius: 999px' ) === true && str_contains( $overBody, 'border-radius: 3px' ) === false && $working() === $workingMine );

// The most looks of a component: a part with eight looks of it takes no ninth, and the tile has no draft for it. The part keeps the look it has: a save that drops a look is no save
$eight = [ 'contract' => 'basis@^1.0', 'looks' => [ 'button' => $part( 'button' )['looks']['button'] ] ];
$eightFiles = [];

for( $i = 1; $i <= 7; $i++ ) {
	$eight['looks']['button']['l'. $i] = [ 'label' => [ 'de_DE' => 'L'. $i, 'en_US' => 'L'. $i ] ];
	$eightFiles['parts/button/looks/button.l'. $i. '.css'] = ".button--look-l". $i. " { border-radius: ". $i. "px; }\n";
}

[ $status ] = lookCall( $appData, 'save', [ 'stamp' => $stamp(), 'files' => [ 'parts/button/part.json' => (string) json_encode( $eight ) ] + $eightFiles ] );
check( 'the working theme has eight looks of the button', $status === 200 && count( $part( 'button' )['looks']['button'] ) === 8 );
$workingEight = $working();
[ $status, $full ] = $call( 'lookpool-tile', [ 'entry' => 'button-soft' ] );
check( 'a component that has the most looks has no draft for a look it lacks: state limit', $status === 200 && $full === [ 'state' => 'limit' ] );
[ $status, $present ] = $call( 'lookpool-tile', [ 'entry' => 'button-pill' ] );
check( 'a look it has is not one more: the entry of the look the part holds has its draft', $status === 200 && ( $present['state'] ?? '' ) === 'ok' && $working() === $workingEight );
check( 'none of it ended in a warning', ninoWarnings() === [] );


// The next sections start in a project of their own: the working theme as the lab ships it, no own pool
$fresh = static function( bool $withPage = false ) use ( &$appData, &$dir, &$own, $project ): void {

	$appData = $project( $withPage );
	$dir = ninoSandboxDir( $appData );
	$own = $dir. '/private/data/theme-lab/pool-looks';
};
$take = static function( string $entry, array $more = [] ) use ( $call, $stamp ): array { return $call( 'lookpool-take', [ 'entry' => $entry, 'stamp' => $stamp() ] + $more ); };

echo "\nD. Importing\n";

$fresh();
$workingBefore = $working();
$siteBefore = lookSite( $appData );
check( 'the working theme has no part of the button and nothing of the pool before the import', isset( $workingBefore['parts/button/part.json'] ) === false && str_contains( $siteBefore, 'look-pill' ) === false );
$stampBefore = $stamp();
[ $status, $taken ] = $take( 'button-pill' );
check( 'an entry is imported: 200 with the new stamp, what was taken, its source, the parts and the looks the screen shows', $status === 200 && $taken['stamp'] === $stamp() && $taken['stamp'] !== $stampBefore
	&& ( $taken['taken']['entry'] ?? '' ) === 'button-pill' && ( $taken['taken']['group'] ?? '' ) === 'button' && ( $taken['taken']['component'] ?? '' ) === 'button' && ( $taken['taken']['look'] ?? '' ) === 'pill'
	&& in_array( $taken['taken']['source']['name'] ?? '', [ 'Look pool', 'Stilpool' ], true ) === true && ( $taken['taken']['source']['version'] ?? '' ) === $version && is_array( $taken['parts'] ?? null ) === true && is_array( $taken['looks'] ?? null ) === true && is_array( $taken['uses'] ?? null ) === true );
$made = $part( 'button' );
check( 'the part of the group is made where the theme has none, with the contract of the entry, and holds the look with its labels and where it came from: the lab, the look pool, the version', ( $made['contract'] ?? '' ) === 'basis@^1.0'
	&& array_keys( $made['looks']['button'] ?? [] ) === [ 'pill' ] && ( $made['looks']['button']['pill']['label'] ?? [] ) === [ 'de_DE' => 'Pill', 'en_US' => 'Pill' ]
	&& ( $made['looks']['button']['pill']['source'] ?? [] ) === [ 'theme' => 'theme-lab', 'name' => [ 'en_US' => 'Look pool', 'de_DE' => 'Stilpool' ], 'version' => $version ] );
check( 'the css of the look is the css of the entry, byte for byte, below the part of its group, and nothing else of the theme changed', ( $working()['parts/button/looks/button.pill.css'] ?? '' ) === $pillCss
	&& array_keys( array_diff_assoc( $working(), $workingBefore ) ) === [ 'parts/button/looks/button.pill.css', 'parts/button/part.json' ] && array_diff_key( $workingBefore, $working() ) === [] );
check( 'the pool is as it was: the delivered entry is not touched and no own entry is made', lookFilesOf( $delivered. '/button-pill' ) === lookSorted( $deliveredEntries['button-pill'] ) && is_dir( $own ) === false );
lookAnswer( $appData, '/' );
check( 'the css of the website has the look after the import - the pool has no style in the website before', str_contains( lookSite( $appData ), 'button--look-pill' ) === true && str_contains( $siteBefore, 'button--look-pill' ) === false );

[ $status, $twice ] = $take( 'button-pill' );
check( 'the look is in the working theme: 409 theme-lab_taken with the look, and the theme is as it was', $status === 409 && ( $twice['code'] ?? '' ) === 'theme-lab_taken' && ( $twice['params'] ?? [] ) !== [] && $working()['parts/button/looks/button.pill.css'] === $pillCss );
$mineCss = ".button--look-pill { border-radius: 2px; }\n";
[ $status ] = lookCall( $appData, 'save', [ 'stamp' => $stamp(), 'files' => [ 'parts/button/looks/button.pill.css' => $mineCss ] ] );
check( 'the look is changed in the lab: saved', $status === 200 && ( $working()['parts/button/looks/button.pill.css'] ?? '' ) === $mineCss );
[ $status ] = $take( 'button-pill' );
check( 'a look that was changed is still the theme\'s: 409 and the change is kept', $status === 409 && $working()['parts/button/looks/button.pill.css'] === $mineCss );
[ $status ] = $take( 'button-pill', [ 'how' => 'replace' ] );
check( 'replace puts the entry in its place: 200, its css and its source are the entry\'s', $status === 200 && $working()['parts/button/looks/button.pill.css'] === $pillCss && ( $part( 'button' )['looks']['button']['pill']['source']['theme'] ?? '' ) === 'theme-lab' );
[ $status ] = $take( 'button-soft' );
check( 'a second look of the component comes beside the first', $status === 200 && array_keys( $part( 'button' )['looks']['button'] ) === [ 'pill', 'soft' ] );
[ $status ] = $take( 'section-col-tile' );
check( 'an entry of another group is a part of its own: the group\'s part is made, and the ground of the look is kept', $status === 200 && isset( $part( 'section' )['looks']['section-col']['tile'] ) === true && ( $part( 'section' )['looks']['section-col']['tile']['ground'] ?? '' ) === 'alt' );

$before = $working();
[ $status, $stale ] = $call( 'lookpool-take', [ 'entry' => 'button-soft', 'stamp' => 'stale', 'how' => 'replace' ] );
check( 'a stamp the screen read before another change is 409 theme-lab_changed and nothing is written', $status === 409 && ( $stale['code'] ?? '' ) === 'theme-lab_changed' && $working() === $before );
[ $status, $none ] = $take( 'nothing-of-that' );
check( 'an entry the pool has not is 404 theme-lab_pool_look_missing', $status === 404 && ( $none['code'] ?? '' ) === 'theme-lab_pool_look_missing' );
$refusedCodes = [];

foreach( [ 'bad-two', 'bad-schema', 'bad-regular', 'bad-standard', 'bad-nopart', 'bad-kernel', 'bad-extra', 'bad-nolabel', 'bad-twocomp', 'bad-twoparts', 'bad-empty', 'bad-order' ] as $bad ) {
	[ $status, $body ] = $take( $bad );
	$refusedCodes[$bad] = $status. ' '. ( $body['code'] ?? '' );
}

check( 'an entry that is refused is taken by nobody: 4xx for each, the theme is as it was', count( array_filter( $refusedCodes, static fn( string $says ): bool => $says[0] === '4' ) ) === count( $refusedCodes ) && $working() === $before );
[ $status, $off ] = $take( 'countdown-soft' );
check( 'an entry of a component the register does not know is 409 theme-lab_pool_look_off and nothing is written', $status === 409 && ( $off['code'] ?? '' ) === 'theme-lab_pool_look_off' && $working() === $before );

// The ninth look: a part with eight looks of a component takes no ninth, and the answer is the lab's own code in the language of the screen
$fresh();
$eight = [ 'contract' => 'basis@^1.0', 'looks' => [ 'button' => [] ] ];
$eightFiles = [];

for( $i = 1; $i <= 8; $i++ ) {
	$eight['looks']['button']['l'. $i] = [ 'label' => [ 'de_DE' => 'L'. $i, 'en_US' => 'L'. $i ] ];
	$eightFiles['parts/button/looks/button.l'. $i. '.css'] = ".button--look-l". $i. " { border-radius: ". $i. "px; }\n";
}

[ $status ] = lookCall( $appData, 'save', [ 'stamp' => $stamp(), 'files' => [ 'parts/button/part.json' => (string) json_encode( $eight ) ] + $eightFiles ] );
check( 'the working theme has eight looks of the button', $status === 200 && count( $part( 'button' )['looks']['button'] ) === 8 );
$workingEight = $working();
[ $status, $ninth ] = $take( 'button-pill' );
check( 'the ninth look is refused with the code of the look pool - the entry, the component, the most - and not with the English sentence of the kernel', $status === 409 && ( $ninth['code'] ?? '' ) === 'theme-lab_pool_look_limit' && ( $ninth['params'] ?? [] ) === [ 'pill', 'button', 8 ]
	&& str_contains( (string) ( $ninth['error'] ?? '' ), 'theme_fault' ) === false && $working() === $workingEight );

echo "\nE. Copying a look of the working theme\n";

$fresh();
$take( 'button-pill' );
$take( 'button-soft' );
$before = lookTree( $dir );
[ $status, $ask ] = $call( 'lookpool-copy', [ 'group' => 'button', 'component' => 'button', 'look' => 'pill', 'stamp' => $stamp() ] );
check( 'a look whose key the delivered pool holds is a question: 409 theme-lab_pool_look_ask with the key and the entry that would be replaced - delivered, with its labels - and nothing is written', $status === 409 && ( $ask['code'] ?? '' ) === 'theme-lab_pool_look_ask'
	&& ( $ask['key'] ?? '' ) === 'button-pill' && ( $ask['held']['own'] ?? null ) === false && ( $ask['held']['labels'] ?? [] ) !== [] && lookTree( $dir ) === $before && is_dir( $own ) === false );
$mine = ".button--look-pill { border-radius: 5px; padding-inline: 2em; }\n";
[ $status ] = lookCall( $appData, 'save', [ 'stamp' => $stamp(), 'files' => [ 'parts/button/looks/button.pill.css' => $mine ] ] );
[ $status, $copied ] = $call( 'lookpool-copy', [ 'group' => 'button', 'component' => 'button', 'look' => 'pill', 'entry' => 'my-pill', 'stamp' => $stamp() ] );
$entryFiles = lookFilesOf( $own. '/my-pill' );
$entryJson = json_decode( (string) ( $entryFiles['parts/button/part.json'] ?? '' ), true );
check( 'a look is copied under the key the request names: 200, not replaced; the folder has the part.json and the css of the look and nothing else', $status === 200 && $copied === [ 'key' => 'my-pill', 'replaced' => false ]
	&& array_keys( $entryFiles ) === [ 'parts/button/looks/button.pill.css', 'parts/button/part.json' ] && $entryFiles['parts/button/looks/button.pill.css'] === $mine );
check( 'its part.json has the contract of the theme\'s part and the one look with its labels and no source - what the theme says of where it came from stays with the theme - and no standard', ( $entryJson['contract'] ?? '' ) === 'basis@^1.0'
	&& array_keys( $entryJson ) === [ 'contract', 'looks' ] && array_keys( $entryJson['looks'] ) === [ 'button' ] && array_keys( $entryJson['looks']['button'] ) === [ 'pill' ] && isset( $entryJson['looks']['button']['pill']['source'] ) === false && ( $entryJson['looks']['button']['pill']['label']['en_US'] ?? '' ) === 'Pill' );
[ , $listed ] = $call( 'lookpool-list' );
$mineRow = $row( $listed['entries'], 'my-pill' );
check( 'the list has it as an own entry of the group, the component and the look, and the working theme has it', ( $mineRow['own'] ?? null ) === true && ( $mineRow['group'] ?? '' ) === 'button' && ( $mineRow['look'] ?? '' ) === 'pill' && ( $mineRow['has'] ?? null ) === true && ( $mineRow['reason'] ?? 'x' ) === '' );

// The saved theme, not the draft
$draftCss = ".button--look-pill { border-radius: 77px; }\n";
[ $status, $draft ] = lookCall( $appData, 'preview', [ 'stamp' => $stamp(), 'files' => [ 'parts/button/looks/button.pill.css' => $draftCss ] ] );
[ $status, $kept ] = $call( 'lookpool-copy', [ 'group' => 'button', 'component' => 'button', 'look' => 'pill', 'entry' => 'my-pill', 'stamp' => $stamp() ] );
check( 'a key the own pool holds is a question too, with the entry that would be replaced - an own one - and the entry is as it was', $status === 409 && ( $kept['code'] ?? '' ) === 'theme-lab_pool_look_ask' && ( $kept['held']['own'] ?? null ) === true && lookFilesOf( $own. '/my-pill' ) === $entryFiles );
[ $status, $over ] = $call( 'lookpool-copy', [ 'group' => 'button', 'component' => 'button', 'look' => 'pill', 'entry' => 'my-pill', 'stamp' => $stamp(), 'over' => true ] );
check( 'over replaces it: 200, replaced; the css is the saved css of the theme and never the draft of the lab', $status === 200 && ( $over['replaced'] ?? null ) === true && lookFilesOf( $own. '/my-pill' )['parts/button/looks/button.pill.css'] === $mine && str_contains( implode( '', lookFilesOf( $own. '/my-pill' ) ), '77px' ) === false );
[ $status, $named ] = $call( 'lookpool-copy', [ 'group' => 'button', 'component' => 'button', 'look' => 'soft', 'stamp' => $stamp(), 'over' => true ] );
check( 'with no key the key is the component and the look: button-soft - which the delivered pool holds, so the own entry is laid over it', $status === 200 && ( $named['key'] ?? '' ) === 'button-soft' && ( $named['replaced'] ?? null ) === true && is_file( $own. '/button-soft/parts/button/part.json' ) === true );
$before = lookTree( $dir );
[ $status, $schema ] = $call( 'lookpool-copy', [ 'group' => 'section', 'component' => 'section-col', 'look' => 'card', 'stamp' => $stamp() ] );
check( 'a look of the schema is no look of the working theme: 404 theme-lab_no_look, nothing is written', $status === 404 && ( $schema['code'] ?? '' ) === 'theme-lab_no_look' && lookTree( $dir ) === $before );
[ $status, $absent ] = $call( 'lookpool-copy', [ 'group' => 'button', 'component' => 'button', 'look' => 'nothing', 'stamp' => $stamp() ] );
check( 'a look the theme has not is 404 theme-lab_no_look', $status === 404 && ( $absent['code'] ?? '' ) === 'theme-lab_no_look' && lookTree( $dir ) === $before );
[ $status, $stale ] = $call( 'lookpool-copy', [ 'group' => 'button', 'component' => 'button', 'look' => 'pill', 'entry' => 'fresh-one', 'stamp' => 'stale' ] );
check( 'a stamp that is stale is 409 theme-lab_changed, nothing is written', $status === 409 && ( $stale['code'] ?? '' ) === 'theme-lab_changed' && lookTree( $dir ) === $before );
[ $status ] = $call( 'lookpool-copy', [ 'group' => 'button', 'component' => 'button', 'look' => 'pill', 'entry' => '../escape', 'stamp' => $stamp() ] );
check( 'a key that is a path is 400 and writes nothing', $status === 400 && lookTree( $dir ) === $before && is_dir( $dir. '/escape' ) === false );
[ $status, $badLook ] = $call( 'lookpool-copy', [ 'group' => 'button', 'component' => 'button', 'look' => '../pill', 'stamp' => $stamp() ] );
check( 'a look that is a path makes no key: 400 theme-lab_pool_look_missing and nothing is written', $status === 400 && ( $badLook['code'] ?? '' ) === 'theme-lab_pool_look_missing' && lookTree( $dir ) === $before );
check( 'it ended without a warning', ninoWarnings() === [] );

echo "\nF. Duplicating\n";

$names = [ 'de_DE' => 'Rund', 'en_US' => 'Round' ];
[ $status, $dup ] = $call( 'lookpool-duplicate', [ 'entry' => 'button-pill', 'word' => 'round', 'names' => $names ] );
check( 'a delivered entry is duplicated under the first free key: 200, button-pill-2, and the answer names the one it comes from', $status === 200 && $dup === [ 'key' => 'button-pill-2', 'from' => 'button-pill' ] );
$dupFiles = lookFilesOf( $own. '/button-pill-2' );
$dupJson = json_decode( (string) ( $dupFiles['parts/button/part.json'] ?? '' ), true );
check( 'the entry has the new word and the labels of the request, in both languages, and the class of its css is the class of the new word', array_keys( $dupFiles ) === [ 'parts/button/looks/button.round.css', 'parts/button/part.json' ] && array_keys( $dupJson['looks']['button'] ?? [] ) === [ 'round' ]
	&& ( $dupJson['looks']['button']['round']['label'] ?? [] ) === $names && $dupFiles['parts/button/looks/button.round.css'] === str_replace( '--look-pill', '--look-round', $pillCss ) && str_contains( $dupFiles['parts/button/looks/button.round.css'], 'look-pill' ) === false );
check( 'the entry it comes from is as it was', lookFilesOf( $delivered. '/button-pill' ) === lookSorted( $deliveredEntries['button-pill'] ) );
[ $status, $dup3 ] = $call( 'lookpool-duplicate', [ 'entry' => 'button-pill', 'word' => 'round', 'names' => $names ] );
check( 'the key is free: the next duplicate is button-pill-3', $status === 200 && ( $dup3['key'] ?? '' ) === 'button-pill-3' && is_dir( $own. '/button-pill-2' ) === true );
[ $status, $dupOwn ] = $call( 'lookpool-duplicate', [ 'entry' => 'my-pill', 'word' => 'wide', 'names' => [ 'en_US' => 'Wide' ] ] );
check( 'an own entry is duplicated too, with the label of the one language the request gives', $status === 200 && ( $dupOwn['key'] ?? '' ) === 'my-pill-2' && ( json_decode( (string) lookFilesOf( $own. '/my-pill-2' )['parts/button/part.json'], true )['looks']['button']['wide']['label'] ?? [] ) === [ 'en_US' => 'Wide' ] );
$before = lookTree( $dir );
$refusals = [];

foreach( [
	'no label'				=> [ [ 'entry' => 'button-pill', 'word' => 'round', 'names' => [] ], 400, 'theme-lab_pool_names' ],
	'empty label'			=> [ [ 'entry' => 'button-pill', 'word' => 'round', 'names' => [ 'en_US' => '  ' ] ], 400, 'theme-lab_pool_names' ],
	'regular'					=> [ [ 'entry' => 'button-pill', 'word' => 'regular', 'names' => $names ], 400, 'theme-lab_look_regular' ],
	'word with a dot'	=> [ [ 'entry' => 'button-pill', 'word' => 'a.b', 'names' => $names ], 400, 'theme-lab_look_word' ],
	'word too long'		=> [ [ 'entry' => 'button-pill', 'word' => str_repeat( 'a', 80 ), 'names' => $names ], 400, 'theme-lab_look_word' ],
	'schema word'			=> [ [ 'entry' => 'section-col-tile', 'word' => 'card', 'names' => $names ], 409, 'theme-lab_pool_look_schema' ],
	'long label'			=> [ [ 'entry' => 'button-pill', 'word' => 'round', 'names' => [ 'en_US' => str_repeat( 'x', 500 ) ] ], 400, 'theme-lab_look_label' ],
	'no such entry'		=> [ [ 'entry' => 'nothing-of-that', 'word' => 'round', 'names' => $names ], 404, 'theme-lab_pool_look_missing' ],
	'refused entry'		=> [ [ 'entry' => 'bad-schema', 'word' => 'round', 'names' => $names ], 400, 'theme-lab_pool_look_invalid' ],
] as $why => [ $data, $wantStatus, $wantCode ] ) {
	[ $status, $body ] = $call( 'lookpool-duplicate', $data );
	$refusals[$why] = [ $status, $body['code'] ?? '' ] === [ $wantStatus, $wantCode ];
}

check( 'each refusal of a duplicate is its own code - '. implode( ', ', array_keys( $refusals ) ), array_filter( $refusals, static fn( bool $ok ): bool => $ok === false ) === [] );
check( 'a refused duplicate writes nothing', lookTree( $dir ) === $before && ninoWarnings() === [] );

echo "\nG. Removing\n";

[ $status, $gone ] = $call( 'lookpool-remove', [ 'entry' => 'button-pill-2' ] );
check( 'an own entry is removed: 200 with the key, not delivered, and no folder of it is left - no rest with a dot either', $status === 200 && $gone === [ 'key' => 'button-pill-2', 'shown' => false ] && lookNames( $own ) === [ 'button-pill-3', 'button-soft', 'my-pill', 'my-pill-2' ] );
$deliveredBefore = lookFilesOf( $delivered );
[ $status, $deliveredOne ] = $call( 'lookpool-remove', [ 'entry' => 'section-col-tile' ] );
check( 'a delivered entry is no entry to remove: 409 theme-lab_pool_look_own, and it is as it was', $status === 409 && ( $deliveredOne['code'] ?? '' ) === 'theme-lab_pool_look_own' && lookFilesOf( $delivered ) === $deliveredBefore );
[ $status, $missing ] = $call( 'lookpool-remove', [ 'entry' => 'nothing-of-that' ] );
check( 'an entry the pool has not is 404', $status === 404 && ( $missing['code'] ?? '' ) === 'theme-lab_pool_look_missing' );
[ , $listed ] = $call( 'lookpool-list' );
check( 'the own entry of a key lies over the delivered one: button-soft is the own one and covers', ( $row( $listed['entries'], 'button-soft' )['own'] ?? null ) === true && ( $row( $listed['entries'], 'button-soft' )['covers'] ?? null ) === true );
[ $status, $back ] = $call( 'lookpool-remove', [ 'entry' => 'button-soft' ] );
[ , $listed ] = $call( 'lookpool-list' );
check( 'the delivered entry of the key is the entry once more: removing the own one says shown, and the list has the delivered one - not own, not covering - with its own labels', $status === 200 && ( $back['shown'] ?? null ) === true
	&& ( $row( $listed['entries'], 'button-soft' )['own'] ?? null ) === false && ( $row( $listed['entries'], 'button-soft' )['covers'] ?? null ) === false && ( $row( $listed['entries'], 'button-soft' )['labels']['en_US'] ?? '' ) === 'Soft' && is_dir( $own. '/button-soft' ) === false );
check( 'it ended without a warning', ninoWarnings() === [] );

echo "\nH. The limits and what a write leaves\n";

lookRemove( $own );

for( $i = 1; $i <= LookPool::MOST; $i++ )
	lookPut( $own. '/e'. $i, lookEntry( 'button', 'button', 'w'. $i, ".button--look-w". $i. " { border-radius: 1px; }\n" ) );

$before = lookTree( $dir );
[ $status, $full ] = $call( 'lookpool-copy', [ 'group' => 'button', 'component' => 'button', 'look' => 'pill', 'entry' => 'one-more', 'stamp' => $stamp() ] );
check( 'the own pool holds 200 entries and no more: the 201st is 409 theme-lab_pool_look_full with the numbers, and nothing is written', $status === 409 && ( $full['code'] ?? '' ) === 'theme-lab_pool_look_full' && ( $full['params'][0] ?? 0 ) === 200 && lookTree( $dir ) === $before );
[ $status, $fullDup ] = $call( 'lookpool-duplicate', [ 'entry' => 'e1', 'word' => 'round', 'names' => $names ] );
check( 'a duplicate of a full pool is the same refusal', $status === 409 && ( $fullDup['code'] ?? '' ) === 'theme-lab_pool_look_full' && lookTree( $dir ) === $before );
[ $status, $replaced ] = $call( 'lookpool-copy', [ 'group' => 'button', 'component' => 'button', 'look' => 'pill', 'entry' => 'e1', 'stamp' => $stamp(), 'over' => true ] );
check( 'an entry that is replaced is no entry more: over in a full pool is 200', $status === 200 && ( $replaced['replaced'] ?? null ) === true && count( lookNames( $own ) ) === 200 );

// A write that was cut off leaves a folder with a dot: the next write sweeps it, and none of them is an entry
lookRemove( $own );
lookPut( $own. '/.work-e1', [ 'x' => '1' ] );
lookPut( $own. '/.gone-e2', [ 'x' => '1' ] );
lookPut( $own. '/.old-lost', lookEntry( 'button', 'button', 'lost', ".button--look-lost { border-radius: 1px; }\n" ) );
[ , $listed ] = $call( 'lookpool-list' );
check( 'what a cut-off write leaves is no entry: the list has none of it', array_filter( $listed['entries'], static fn( array $one ): bool => str_starts_with( $one['key'], '.' ) === true || $one['key'] === 'lost' ) === [] );
[ $status ] = $call( 'lookpool-copy', [ 'group' => 'button', 'component' => 'button', 'look' => 'pill', 'entry' => 'after-cut', 'stamp' => $stamp() ] );
check( 'the next write sweeps the rests - the folder that was moved aside, whose key has no entry, is the entry once more - and writes its own', $status === 200 && lookNames( $own ) === [ 'after-cut', 'lost' ] );

// A link where the pool lies is no pool, and a link where an entry lies is replaced as a folder
lookRemove( $own );
mkdir( $dir. '/outside', 0755, true );
file_put_contents( $dir. '/outside/keep.txt', 'kept' );
lookPut( $dir. '/outside/inner-entry', lookEntry( 'button', 'button', 'inner', ".button--look-inner { border-radius: 1px; }\n" ) );
symlink( $dir. '/outside', $own );
$outside = lookTree( $dir. '/outside' );
[ $status, $linked ] = $call( 'lookpool-copy', [ 'group' => 'button', 'component' => 'button', 'look' => 'pill', 'entry' => 'through-link', 'stamp' => $stamp() ] );
check( 'where the folder of the own pool is a link nothing is written through it: the copy is refused - 500 theme-lab_pool_look_write - and what it points to is as it was', $status === 500 && ( $linked['code'] ?? '' ) === 'theme-lab_pool_look_write' && lookTree( $dir. '/outside' ) === $outside );
[ $status ] = $call( 'lookpool-remove', [ 'entry' => 'inner-entry' ] );
check( 'a link as the pool has no entry to remove: 404 and what it points to is as it was', $status === 404 && lookTree( $dir. '/outside' ) === $outside );
unlink( $own );

echo "\nI. The file\n";

$fresh();
$take( 'button-pill' );
$all = lookCall( $appData, 'pool-download' );
check( 'an entry that is refused stops the file: 400 theme-lab_pool_look_invalid with the entry and the reason, and no file', $all[0] === 400 && ( $all[1]['code'] ?? '' ) === 'theme-lab_pool_look_invalid' && ( $all[1]['params'][0] ?? '' ) === 'bad-empty' && ( $all[1]['field'] ?? '' ) === 'entry' && is_array( $all[1] ) === true );

foreach( [ 'bad-two', 'bad-schema', 'bad-regular', 'bad-standard', 'bad-nopart', 'bad-kernel', 'bad-extra', 'bad-nolabel', 'bad-twocomp', 'bad-twoparts', 'bad-order' ] as $bad )
	lookRemove( $delivered. '/'. $bad );

lookRemove( $delivered. '/bad-empty' );
lookRemove( $delivered. '/.hidden-entry' );
lookRemove( $delivered. '/Bad_Key' );
unlink( $delivered. '/linked-entry' );
lookRemove( $features. '/outside-entry' );

$goodKeys = [ 'button-pill', 'button-soft', 'countdown-soft', 'section-col-tile' ];
[ $status, $bytes ] = lookCall( $appData, 'pool-download' );
$looksIn = lookRead( $bytes, 'pool-looks' );
$blocksIn = lookRead( $bytes, 'pool' );
check( 'the file is one file with both pools: the entries below ThemeLab/pool-looks/ and the blocks below ThemeLab/pool/, the files of an entry as they are delivered', $status === 200 && is_array( $looksIn ) === true && is_array( $blocksIn ) === true && $blocksIn !== []
	&& array_keys( array_filter( $looksIn, static fn( string $path ): bool => substr_count( $path, '/' ) === 3, ARRAY_FILTER_USE_KEY ) ) !== [] && array_unique( array_map( static fn( string $path ): string => explode( '/', $path )[0], array_keys( $looksIn ) ) ) !== []
	&& array_values( array_unique( array_map( static fn( string $path ): string => explode( '/', $path )[0], array_keys( $looksIn ) ) ) ) === $goodKeys );
$expected = [];

foreach( $goodKeys as $key )
	foreach( lookFilesOf( $delivered. '/'. $key ) as $path => $content )
		$expected[$key. '/'. $path] = $content;

ksort( $expected );
ksort( $looksIn );
check( 'what is below pool-looks/ is the delivered entries, byte for byte, and nothing else; no entry is below pool/ and no block below pool-looks/', $looksIn === $expected && array_filter( array_keys( $blocksIn ), static fn( string $path ): bool => str_starts_with( $path, 'pool-looks' ) === true ) === []
	&& array_filter( array_keys( $blocksIn ), static fn( string $path ): bool => in_array( explode( '/', $path )[0], $goodKeys, true ) === true ) === [] );

// The own entry of a key is the one
$mine = ".button--look-pill { border-radius: 1px; }\n";
lookCall( $appData, 'save', [ 'stamp' => $stamp(), 'files' => [ 'parts/button/looks/button.pill.css' => $mine ] ] );
$call( 'lookpool-copy', [ 'group' => 'button', 'component' => 'button', 'look' => 'pill', 'entry' => 'button-pill', 'stamp' => $stamp(), 'over' => true ] );
$call( 'lookpool-copy', [ 'group' => 'button', 'component' => 'button', 'look' => 'pill', 'entry' => 'my-pill', 'stamp' => $stamp() ] );
[ $status, $bytes ] = lookCall( $appData, 'pool-download' );
$looksIn = lookRead( $bytes, 'pool-looks' );
check( 'the own entry of a key is the entry of the file, the delivered one under that key is not, and an own entry with a key of its own is in it', $status === 200 && ( $looksIn['button-pill/parts/button/looks/button.pill.css'] ?? '' ) === $mine && isset( $looksIn['my-pill/parts/button/part.json'] ) === true
	&& ( $looksIn['button-soft/parts/button/looks/button.soft.css'] ?? '' ) === $softCss && lookFilesOf( $delivered. '/button-pill' ) === lookSorted( $deliveredEntries['button-pill'] ) );

// The pool that is too large: a folder of more entries than the pool lists is no file - the own one past 200, the delivered one past 400 (below)
for( $i = 1; $i <= 201; $i++ )
	mkdir( $own. '/z'. $i, 0755, true );

[ $status, $large ] = lookCall( $appData, 'pool-download' );
check( 'more entries in the own folder than the own pool may have are no file: 409 theme-lab_pool_large', $status === 409 && ( $large['code'] ?? '' ) === 'theme-lab_pool_large' && is_array( $large ) === true );
lookRemove( $own );

// A file that Archive reads back: the folder of the feature is the one folder
$ownRead = lookCall( $appData, 'pool-download' );
check( 'the file is one the kernel reads back as one folder, ThemeLab: nothing is outside of it', $ownRead[0] === 200 && is_array( \Nino\Archive::read( (string) $ownRead[1], 'ThemeLab', \Nino\Modules\ThemeLab\BlockPool::fileEntries(), \Nino\Blocks::MAX_PICTURE, \Nino\Packages::LIMITS[\Nino\Packages::THEME]['bytes'] ) ) === true
	&& is_string( \Nino\Archive::read( (string) $ownRead[1], 'Other', \Nino\Modules\ThemeLab\BlockPool::fileEntries(), \Nino\Blocks::MAX_PICTURE, \Nino\Packages::LIMITS[\Nino\Packages::THEME]['bytes'] ) ) === true );

// The delivered folder has a limit of its own, above the own pool's: copies of one delivered entry under keys of their own, in the copy of the feature this suite runs on
$copies = static function( int $count ) use ( $delivered, $deliveredEntries ): void {

	for( $i = 1; $i <= $count; $i++ )
		is_dir( $delivered. '/dl'. sprintf( '%03d', $i ) ) === true || lookPut( $delivered. '/dl'. sprintf( '%03d', $i ), $deliveredEntries['button-pill'] );
};
$shown = static function( array $listed ): int { return count( array_filter( $listed['entries'], static fn( array $one ): bool => $one['own'] === false ) ); };

$fresh();
$take( 'button-pill' );
$good = count( lookNames( $delivered ) );

$copies( 201 - $good );
[ $status, $listed ] = $call( 'lookpool-list' );
check( 'the delivered pool of 201 entries is listed whole: 201 delivered entries and more 0', $status === 200 && $shown( $listed ) === 201 && ( $listed['more'] ?? -1 ) === 0 );
$copies( 400 - $good );
[ $status, $listed ] = $call( 'lookpool-list' );
check( 'the delivered pool of 400 entries is listed whole: 400 delivered entries and more 0', $status === 200 && $shown( $listed ) === 400 && ( $listed['more'] ?? -1 ) === 0 );

// The own pool is as small as it was beside a delivered pool that holds 400: the 201st is refused with the numbers
for( $i = 1; $i <= LookPool::MOST; $i++ )
	lookPut( $own. '/e'. $i, lookEntry( 'button', 'button', 'w'. $i, ".button--look-w". $i. " { border-radius: 1px; }\n" ) );

[ $status, $full ] = $call( 'lookpool-copy', [ 'group' => 'button', 'component' => 'button', 'look' => 'pill', 'entry' => 'one-more', 'stamp' => $stamp() ] );
check( 'beside 400 delivered entries the own pool still holds 200 and no more: the 201st is 409 theme-lab_pool_look_full with 200', $status === 409 && ( $full['code'] ?? '' ) === 'theme-lab_pool_look_full' && ( $full['params'][0] ?? 0 ) === 200 && count( lookNames( $own ) ) === 200 );
lookRemove( $own );

$copies( 401 - $good );
[ $status, $listed ] = $call( 'lookpool-list' );
check( 'the 401st delivered entry is counted and not listed: 400 delivered entries and more 1', $status === 200 && $shown( $listed ) === 400 && ( $listed['more'] ?? -1 ) === 1 );
[ $status, $large ] = lookCall( $appData, 'pool-download' );
check( 'a delivered pool of 401 entries is no file: 409 theme-lab_pool_large', $status === 409 && ( $large['code'] ?? '' ) === 'theme-lab_pool_large' );

// A delivered pool beyond what the entries of one theme are is a file: the blocks and the entries are counted together against the entries the writer of the file has (BlockPool::fileEntries())
foreach( glob( $delivered. '/dl*' ) ?: [] as $folder )
	if( (int) substr( basename( $folder ), 2 ) > 350 )
		lookRemove( $folder );

$started = microtime( true );
[ $status, $bytes ] = lookCall( $appData, 'pool-download' );
$read = is_string( $bytes ) === true ? \Nino\Archive::read( $bytes, 'ThemeLab', \Nino\Modules\ThemeLab\BlockPool::fileEntries(), \Nino\Blocks::MAX_PICTURE, \Nino\Packages::LIMITS[\Nino\Packages::THEME]['bytes'] ) : null;
$entries = 1;
$folders = [];

foreach( is_array( $read ) === true ? array_keys( $read ) : [] as $path ) {

	$entries++;

	for( $up = dirname( (string) $path ); $up !== '.'; $up = dirname( $up ) )
		$folders[$up] = true;
}

$entries += count( $folders );
echo "  --  the file of 350 delivered entries: ". $entries. " entries of the archive, made and read back in ". round( microtime( true ) - $started, 1 ). " s\n";
check( 'a delivered pool of 350 entries is one file though the archive has more entries than the 2001 of one theme: 200, and the kernel reads it back with the entries the writer has, every entry in it', $status === 200 && is_array( $read ) === true
	&& $entries > \Nino\Packages::entries( \Nino\Packages::THEME ) && count( array_filter( array_keys( $read ), static fn( string $path ): bool => str_starts_with( $path, 'pool-looks/dl350/' ) ) ) === 2 );
check( 'and the entries of one theme are too few for it: the kernel reads it back with them as a count that is too large', is_array( \Nino\Archive::read( (string) $bytes, 'ThemeLab', \Nino\Packages::entries( \Nino\Packages::THEME ), \Nino\Blocks::MAX_PICTURE, \Nino\Packages::LIMITS[\Nino\Packages::THEME]['bytes'] ) ) === false );

foreach( glob( $delivered. '/dl*' ) ?: [] as $folder )
	lookRemove( $folder );

echo "\nJ. A backup and a restore\n";

$fresh();
$take( 'button-pill' );
$call( 'lookpool-copy', [ 'group' => 'button', 'component' => 'button', 'look' => 'pill', 'entry' => 'my-pill', 'stamp' => $stamp() ] );
$kept = lookFilesOf( $own. '/my-pill' );
$id = \Nino\Modules\Backups::now( $appData );
check( 'a backup is made and the own look pool is in it', is_string( $id ) === true && $id !== '' && $kept !== [] );
$call( 'lookpool-duplicate', [ 'entry' => 'my-pill', 'word' => 'round', 'names' => $names ] );
file_put_contents( $own. '/my-pill/parts/button/looks/button.pill.css', "changed after the backup\n" );
check( 'the own pool has an entry more and a changed one: it is not what the backup has', lookNames( $own ) === [ 'my-pill', 'my-pill-2' ] && lookFilesOf( $own. '/my-pill' ) !== $kept );
$status = lookRestore( $appData, (string) $id );
lookRestart( $appData );
[ , $listed ] = $call( 'lookpool-list' );
check( 'a restore puts back exactly the pool of the backup: the entry made after it is gone, the changed one is as it was, byte for byte - and the list reads it', $status === 200 && lookNames( $own ) === [ 'my-pill' ] && lookFilesOf( $own. '/my-pill' ) === $kept && ( $row( $listed['entries'], 'my-pill' )['own'] ?? null ) === true && $row( $listed['entries'], 'my-pill-2' ) === [] );

// With the feature off when the backup is restored
check( 'the feature is switched off', \Nino\Features::deactivate( $appData, 'theme-lab' ) === true );
lookRestart( $appData );
lookPut( $own. '/later', lookEntry( 'button', 'button', 'later', ".button--look-later { border-radius: 1px; }\n" ) );
$status = lookRestore( $appData, (string) $id );
check( 'a restore with the feature off sweeps the entry made after the backup and puts back the one in it', $status === 200 && lookNames( $own ) === [ 'my-pill' ] && lookFilesOf( $own. '/my-pill' ) === $kept );
check( 'the feature is switched on and lists the entry', \Nino\Features::activate( $appData, 'theme-lab' ) === true );
lookRestart( $appData );
\Nino\Auth::loginUser( $appData, 'maker@example.com', 'correct horse battery staple' );
[ , $listed ] = $call( 'lookpool-list' );
check( 'the entry of the backup is in the list', ( $row( $listed['entries'], 'my-pill' )['own'] ?? null ) === true );

echo "\nK. Paths and rights\n";

$fresh();
mkdir( $features. '/outside-entry', 0755, true );
lookPut( $features. '/outside-entry', lookEntry( 'button', 'button', 'linked', ".button--look-linked { border-radius: 1px; }\n" ) );
mkdir( $own, 0755, true );
symlink( $features. '/outside-entry', $own. '/linked-entry' );
$outside = lookTree( $features. '/outside-entry' );
$before = lookTree( $dir );
$beforeWorking = $working();
$paths = [];

foreach( [ '../outside-entry', '../../ThemeLab/pool-looks/button-pill', '.hidden', 'a/b', 'Bad_Key', 'linked-entry', str_repeat( 'a', 80 ) ] as $path )
	foreach( [ 'lookpool-tile' => [], 'lookpool-take' => [ 'stamp' => $stamp() ], 'lookpool-duplicate' => [ 'word' => 'round', 'names' => $names ], 'lookpool-remove' => [] ] as $action => $more ) {
		[ $status ] = $call( $action, [ 'entry' => $path ] + $more );
		$paths[$action. ' '. $path] = $status;
	}

check( 'a key of a request is never a path: tile, take, duplicate and remove of a path, a name with a dot, a name that is no key, a link and a key too long are all refused - 400 or 404, never 200', array_filter( $paths, static fn( int $status ): bool => $status !== 400 && $status !== 404 && ( $status !== 200 ) === false ) === [] && array_filter( $paths, static fn( int $status ): bool => $status === 200 ) === [] );
[ $status ] = $call( 'lookpool-copy', [ 'group' => 'button', 'component' => 'button', 'look' => 'pill', 'entry' => 'linked-entry', 'stamp' => $stamp() ] );
check( 'nothing was written or read through them: the project, the working theme and what the link points to are as they were - a copy under the key of a link is no copy of a look the theme has', $status === 404 && lookTree( $features. '/outside-entry' ) === $outside && $working() === $beforeWorking );
[ , $listed ] = $call( 'lookpool-list' );
check( 'a link in the own pool is no entry: it is not listed', $row( $listed['entries'], 'linked-entry' ) === [] && lookTree( $dir ) === $before );

ninoUser( $appData, 'theme-only@example.com', [ Theme::PERM ] );
$denied = [];
$before = lookTree( $dir );

foreach( [ 'lookpool-list' => [], 'lookpool-tile' => [ 'entry' => 'button-pill' ], 'lookpool-take' => [ 'entry' => 'button-pill', 'stamp' => $stamp() ], 'lookpool-copy' => [ 'group' => 'button', 'component' => 'button', 'look' => 'pill', 'stamp' => $stamp() ],
	'lookpool-duplicate' => [ 'entry' => 'button-pill', 'word' => 'round', 'names' => $names ], 'lookpool-remove' => [ 'entry' => 'button-pill' ] ] as $action => $data ) {
	[ $status ] = $call( $action, $data );
	$denied[$action] = $status;
}

check( 'with the right of Theme alone each of the six actions is 403 and nothing is written', array_filter( $denied, static fn( int $status ): bool => $status !== 403 ) === [] && count( $denied ) === 6 && lookTree( $dir ) === $before && $working() === $beforeWorking );
\Nino\Auth::loginUser( $appData, 'maker@example.com', 'correct horse battery staple' );

$fresh( true );
$noTheme = [];

foreach( [ 'lookpool-list' => [], 'lookpool-tile' => [ 'entry' => 'button-pill' ], 'lookpool-take' => [ 'entry' => 'button-pill', 'stamp' => 'x' ], 'lookpool-copy' => [ 'group' => 'button', 'component' => 'button', 'look' => 'pill', 'stamp' => 'x' ],
	'lookpool-duplicate' => [ 'entry' => 'button-pill', 'word' => 'round', 'names' => $names ], 'lookpool-remove' => [ 'entry' => 'button-pill' ] ] as $action => $data ) {
	[ $status, $body ] = $call( $action, $data );
	$noTheme[$action] = $status. ' '. ( $body['code'] ?? '' );
}

check( 'in a project that is no theme website each of the six actions is 409 theme-lab_no_theme', array_filter( $noTheme, static fn( string $says ): bool => $says !== '409 theme-lab_no_theme' ) === [] && count( $noTheme ) === 6 && is_dir( $own ) === false );
check( 'it ended without a warning', ninoWarnings() === [] );

echo "\nM. The looks of the page\n";

// An entry of the look of the page: parts/page/part.json with the look as the theme has it, and the css of the look where it has one
$pageEntry = static function( string $word, array $entry, ?string $css = null ) use ( $version ): array {

	$files = [ 'parts/page/part.json' => (string) json_encode( [ 'contract' => 'kernel@^2.0', 'looks' => [ 'page' => [ $word => $entry + [ 'label' => [ 'de_DE' => ucfirst( $word ), 'en_US' => ucfirst( $word ) ] ] ] ] ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ). "\n" ];

	if( $css !== null )
		$files['parts/page/looks/page.'. $word. '.css'] = $css;

	return $files;
};

$fresh();
lookPut( $own. '/page-narrow', $pageEntry( 'narrow', [ 'directions' => [ 'editorial', 'fine' ], 'tokens' => [ 'space-spread' => '1.25', 'width' => '46rem' ] ] ) );
lookPut( $own. '/page-night', $pageEntry( 'night', [ 'directions' => [ 'poster', 'modern' ], 'ground' => 'dark' ] ) );
lookPut( $own. '/page-sleek', $pageEntry( 'sleek', [ 'ground' => 'alt' ], ".page--look-sleek .section-wrap { padding-block: 1rem; }\n" ) );
lookPut( $own. '/page-bare', $pageEntry( 'bare', [] ) );
[ , $listed ] = $call( 'lookpool-list' );
$narrowRow = $row( $listed['entries'], 'page-narrow' );
$nightRow = $row( $listed['entries'], 'page-night' );
check( 'an entry of the page is read: it is good, not off - the page is no component of the register - and it names the page as its component, in the word of the language of the session', ( $narrowRow['reason'] ?? 'x' ) === '' && ( $narrowRow['off'] ?? null ) === false
	&& ( $narrowRow['group'] ?? '' ) === 'page' && ( $narrowRow['component'] ?? '' ) === 'page' && ( $narrowRow['look'] ?? '' ) === 'narrow' && ( $narrowRow['componentLabel'] ?? '' ) === $labWords['de_DE']['[[/_admin/theme-lab/components/page]]'] && ( $narrowRow['directions'] ?? [] ) === [ 'editorial', 'fine' ] && ( $narrowRow['own'] ?? null ) === true );
check( 'a look of the page that says nothing but its ground is an entry with no css file and no tokens: good, and a look of a ground and css is good', ( $nightRow['reason'] ?? 'x' ) === '' && ( $nightRow['off'] ?? null ) === false && ( $row( $listed['entries'], 'page-sleek' )['reason'] ?? 'x' ) === '' );
check( 'a look of the page that says nothing but its label has no tokens and no ground, so it holds the css file all the same: without it the entry is refused', ( $row( $listed['entries'], 'page-bare' )['reason'] ?? '' ) !== '' );
\Nino\Runtime::setSessionValue( $appData, './admin/locale', 'en_US' );
check( 'the word of the page follows the language of the session', ( $row( $call( 'lookpool-list' )[1]['entries'], 'page-narrow' )['componentLabel'] ?? '' ) === $labWords['en_US']['[[/_admin/theme-lab/components/page]]']
	&& trim( $labWords['de_DE']['[[/_admin/theme-lab/components/page]]'] ) !== '' && $labWords['en_US']['[[/_admin/theme-lab/components/page]]'] !== $labWords['de_DE']['[[/_admin/theme-lab/components/page]]'] );
\Nino\Runtime::setSessionValue( $appData, './admin/locale', 'de_DE' );

// Importing: a look of the page, never the standard
$before = $working();
[ $status, $taken ] = $take( 'page-narrow' );
$pagePart = $part( 'page' );
check( 'an entry of the page is imported: 200, the look is in looks.page of parts/page/part.json with its tokens, directions and its source, with the contract of the entry, and the theme has no standard of the page', $status === 200 && ( $taken['taken']['group'] ?? '' ) === 'page' && ( $taken['taken']['component'] ?? '' ) === 'page'
	&& ( $pagePart['contract'] ?? '' ) === 'kernel@^2.0' && array_keys( $pagePart['looks']['page'] ?? [] ) === [ 'narrow' ] && ( $pagePart['looks']['page']['narrow']['tokens'] ?? [] ) === [ 'space-spread' => '1.25', 'width' => '46rem' ]
	&& ( $pagePart['looks']['page']['narrow']['directions'] ?? [] ) === [ 'editorial', 'fine' ] && ( $pagePart['looks']['page']['narrow']['source']['theme'] ?? '' ) === 'theme-lab' && isset( $pagePart['standard'] ) === false
	&& array_keys( array_diff_assoc( $working(), $before ) ) === [ 'parts/page/part.json' ] );
[ $status, $twice ] = $take( 'page-narrow' );
check( 'the look the theme has is theme-lab_taken, and replace puts the entry in its place', $status === 409 && ( $twice['code'] ?? '' ) === 'theme-lab_taken' && $take( 'page-narrow', [ 'how' => 'replace' ] )[0] === 200 );
[ $status ] = $take( 'page-night' );
check( 'a look of the page that has a ground only is imported with no css file: 200, the ground is in the part, and there is no file of the look', $status === 200 && ( $part( 'page' )['looks']['page']['night']['ground'] ?? '' ) === 'dark' && isset( $working()['parts/page/looks/page.night.css'] ) === false );
[ $status ] = $take( 'page-sleek' );
check( 'a look of the page with css is imported with its file below parts/page/looks/', $status === 200 && ( $working()['parts/page/looks/page.sleek.css'] ?? '' ) === ".page--look-sleek .section-wrap { padding-block: 1rem; }\n" && isset( $part( 'page' )['standard'] ) === false );
check( 'the list says the looks the theme has', in_array( true, [ $row( $call( 'lookpool-list' )[1]['entries'], 'page-narrow' )['has'] ?? false ], true ) === true );

// The ninth look of the page is the limit, with the number the kernel has
$fresh();

for( $i = 1; $i <= 9; $i++ )
	lookPut( $own. '/page-l'. $i, $pageEntry( 'l'. $i, [ 'tokens' => [ 'width' => ( 40 + $i ). 'rem' ] ] ) );

$statuses = [];

for( $i = 1; $i <= 8; $i++ )
	$statuses[] = $take( 'page-l'. $i )[0];

$before = $working();
[ $status, $over ] = $take( 'page-l9' );
check( 'eight looks of the page are imported: 200 each; the ninth is 409 theme-lab_pool_look_limit with the look, the page and eight, and nothing is written', $statuses === array_fill( 0, 8, 200 ) && $status === 409 && ( $over['code'] ?? '' ) === 'theme-lab_pool_look_limit'
	&& ( $over['params'] ?? [] ) === [ 'l9', 'page', 8 ] && $working() === $before && count( $part( 'page' )['looks']['page'] ) === 8 );
check( 'it ended without a warning', ninoWarnings() === [] );

// Copying: a look of the page of the saved theme is an entry of the pool in the form of the theme
$fresh();
lookPut( $own. '/page-narrow', $pageEntry( 'narrow', [ 'directions' => [ 'editorial', 'fine' ], 'tokens' => [ 'width' => '46rem' ] ] ) );
lookPut( $own. '/page-night', $pageEntry( 'night', [ 'directions' => [ 'poster', 'modern' ], 'ground' => 'dark' ] ) );
$take( 'page-narrow' );
$take( 'page-night' );
$partJson = $part( 'page' );
$partJson['looks']['page']['narrow']['hidden'] = true;
[ $status ] = lookCall( $appData, 'save', [ 'stamp' => $stamp(), 'files' => [ 'parts/page/part.json' => (string) json_encode( $partJson ), 'parts/page/looks/page.narrow.css' => ".page--look-narrow .section-wrap { padding-block: 2rem; }\n" ] ] );
check( 'the lab saves the page look with a css file and hidden', $status === 200 && ( $part( 'page' )['looks']['page']['narrow']['hidden'] ?? null ) === true );
[ $status, $copied ] = $call( 'lookpool-copy', [ 'group' => 'page', 'component' => 'page', 'look' => 'narrow', 'entry' => 'my-narrow', 'stamp' => $stamp() ] );
$files = lookFilesOf( $own. '/my-narrow' );
$json = json_decode( (string) ( $files['parts/page/part.json'] ?? '' ), true );
check( 'a look of the page is copied into the own pool: 200; the entry is parts/page/part.json and the css of the look and no more', $status === 200 && $copied === [ 'key' => 'my-narrow', 'replaced' => false ] && array_keys( $files ) === [ 'parts/page/looks/page.narrow.css', 'parts/page/part.json' ]
	&& $files['parts/page/looks/page.narrow.css'] === ".page--look-narrow .section-wrap { padding-block: 2rem; }\n" );
check( 'the entry has the contract of the page, the one look with its label, directions and tokens as the theme has them, and no source, no hidden, no standard', ( $json['contract'] ?? '' ) === 'kernel@^2.0' && array_keys( $json ) === [ 'contract', 'looks' ] && array_keys( $json['looks'] ) === [ 'page' ]
	&& array_keys( $json['looks']['page'] ) === [ 'narrow' ] && array_keys( $json['looks']['page']['narrow'] ) === [ 'label', 'directions', 'tokens' ] && $json['looks']['page']['narrow']['tokens'] === [ 'width' => '46rem' ] && $json['looks']['page']['narrow']['directions'] === [ 'editorial', 'fine' ] );
[ $status, $copiedNight ] = $call( 'lookpool-copy', [ 'group' => 'page', 'component' => 'page', 'look' => 'night', 'entry' => 'my-night', 'stamp' => $stamp() ] );
check( 'a look of the page that has a ground and no css is copied with no css file: the entry is its part.json alone, and the list has it as good', $status === 200 && array_keys( lookFilesOf( $own. '/my-night' ) ) === [ 'parts/page/part.json' ]
	&& ( $row( $call( 'lookpool-list' )[1]['entries'], 'my-night' )['reason'] ?? 'x' ) === '' );
[ $status, $named ] = $call( 'lookpool-copy', [ 'group' => 'page', 'component' => 'page', 'look' => 'night', 'stamp' => $stamp() ] );
check( 'with no key the key is page-<look>: the own pool holds it, so it is asked first - 409 theme-lab_pool_look_ask with the key', $status === 409 && ( $named['code'] ?? '' ) === 'theme-lab_pool_look_ask' && ( $named['key'] ?? '' ) === 'page-night' );
[ $status, $named ] = $call( 'lookpool-copy', [ 'group' => 'page', 'component' => 'page', 'look' => 'night', 'stamp' => $stamp(), 'over' => true ] );
check( 'over replaces it under that key: 200, replaced', $status === 200 && ( $named['key'] ?? '' ) === 'page-night' && ( $named['replaced'] ?? null ) === true );
[ $status, $wrong ] = $call( 'lookpool-copy', [ 'group' => 'button', 'component' => 'page', 'look' => 'night', 'stamp' => $stamp() ] );
check( 'the page is the group page: the component page of another group is no look of the theme, 404', $status === 404 && ( $wrong['code'] ?? '' ) === 'theme-lab_no_look' );
[ $status, $absent ] = $call( 'lookpool-copy', [ 'group' => 'page', 'component' => 'page', 'look' => 'nothing', 'stamp' => $stamp() ] );
check( 'a look of the page the theme has not is 404 theme-lab_no_look', $status === 404 && ( $absent['code'] ?? '' ) === 'theme-lab_no_look' );

// What an entry of the page may not be: a hidden, a page look in another group, a look of another component in the group page, a ground alone at a component
$refusals = [
	'page-hidden'		=> $pageEntry( 'hid', [ 'ground' => 'dark', 'hidden' => true ] ),
	'page-elsewhere'	=> [ 'parts/foo/part.json' => $pageEntry( 'x', [ 'ground' => 'dark' ] )['parts/page/part.json'], 'parts/foo/looks/page.x.css' => ".page--look-x .a { gap: 0; }\n" ],
	'foo-in-page'		=> [ 'parts/page/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0', 'looks' => [ 'button' => [ 'x' => [ 'label' => 'X', 'ground' => 'dark' ] ] ] ] ), 'parts/page/looks/button.x.css' => ".button--look-x { gap: 0; }\n" ],
	'button-ground'	=> [ 'parts/section/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0', 'looks' => [ 'section-col' => [ 'x' => [ 'label' => 'X', 'ground' => 'alt' ] ] ] ] ) ],
];

foreach( $refusals as $key => $files )
	lookPut( $own. '/'. $key, $files );

[ , $listed ] = $call( 'lookpool-list' );

foreach( [ 'page-hidden' => 'a look of the page with hidden', 'page-elsewhere' => 'a look of the page in another group', 'foo-in-page' => 'a look of a component in the group page', 'button-ground' => 'a ground alone at a component of a group, which needs its css' ] as $key => $what ) {

	$one = $row( $listed['entries'], $key );
	check( $what. ' is refused with a reason and is not listed as the page: '. $key, ( $one['reason'] ?? '' ) !== '' && ( $one['componentLabel'] ?? '' ) !== $labWords['de_DE']['[[/_admin/theme-lab/components/page]]'] );
}

foreach( array_keys( $refusals ) as $key )
	lookRemove( $own. '/'. $key );

// The file packs them
[ $status, $bytes ] = lookCall( $appData, 'pool-download' );
$packed = lookRead( $bytes, 'pool-looks' );
check( 'the file of the pool packs the entries of the page: 200, with parts/page/part.json of each and the css file of the one that has it', $status === 200 && is_array( $packed ) === true && isset( $packed['my-narrow/parts/page/part.json'], $packed['my-narrow/parts/page/looks/page.narrow.css'], $packed['my-night/parts/page/part.json'] ) === true && isset( $packed['my-night/parts/page/looks/page.night.css'] ) === false );
check( 'it ended without a warning', ninoWarnings() === [] );

echo "\nN. The tile of a look of the page\n";

// The tile of an entry of the page is the demo of the sections under the look: the <html> and the <body> of the page it is drawn on carry the look and its ground, and no other tile carries them
$fresh();
lookPut( $own. '/page-night', $pageEntry( 'night', [ 'ground' => 'dark' ] ) );
lookPut( $own. '/page-narrow', $pageEntry( 'narrow', [ 'tokens' => [ 'width' => '46rem' ] ] ) );
lookPut( $own. '/page-sleek', $pageEntry( 'sleek', [ 'ground' => 'alt' ], ".page--look-sleek .section-wrap { padding-block: 1rem; }\n" ) );
lookPut( $own. '/button-big', [ 'parts/button/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0', 'looks' => [ 'button' => [ 'big' => [ 'label' => [ 'de_DE' => 'Gross', 'en_US' => 'Big' ], 'tokens' => [ 'button.height' => '125%' ] ] ] ] ] ) ] );
lookPut( $own. '/button-pill', lookEntry( 'button', 'button', 'pill', $pillCss ) );

// The page a tile is: what its request answers
$tilePage = static function( string $entry ) use ( &$appData, $call ): array {

	[ $status, $made ] = $call( 'lookpool-tile', [ 'entry' => $entry ] );
	$body = (string) lookAnswer( $appData, '/?'. ( $made['query'] ?? '' ) )['body'];
	preg_match( '#<html[^>]*>#', $body, $html );
	preg_match( '#<body[^>]*>#', $body, $bodyTag );

	return [ 'state' => $made['state'] ?? '', 'body' => $body, 'html' => $html[0] ?? '', 'bodyTag' => $bodyTag[0] ?? '' ];
};

$night = $tilePage( 'page-night' );
$narrow = $tilePage( 'page-narrow' );
$sections = substr_count( $night['body'], 'class="section-wrap' );
check( 'the tile of a look of the page is a draft: state ok', $night['state'] === 'ok' && $narrow['state'] === 'ok' );
check( 'the page of it is the demo of the sections: more than one section, drawn without the scripts of the website and without a header', $sections > 1 && str_contains( $night['body'], 'A section after a section' ) === true && str_contains( $night['body'], '<script' ) === false && str_contains( $night['body'], '<header' ) === false );
check( 'its <html> has the look of the page, and its <body> the ground of the look where the look has one', preg_match( '/class="[^"]*\bpage--look-night\b/', $night['html'] ) === 1 && preg_match( '/class="[^"]*\bpage--ground-dark\b/', $night['bodyTag'] ) === 1 );
check( 'a look of the page that says no ground has no ground at the <body>, and the look at the <html>', preg_match( '/class="[^"]*\bpage--look-narrow\b/', $narrow['html'] ) === 1 && str_contains( $narrow['bodyTag'], 'page--ground-' ) === false && str_contains( $narrow['body'], '--page-width: 46rem' ) === true );
check( 'the demo is the same sections for each look of the page: the pictures differ in the look and nothing else', $sections === substr_count( $narrow['body'], 'class="section-wrap' ) );

// The working theme has a standard look of the page: a page of the website has its class, and the tile of a look of a component is no page of the website
$take( 'page-narrow' );
$standard = $part( 'page' );
$standard['standard']['page'] = 'narrow';
[ $status ] = lookCall( $appData, 'save', [ 'stamp' => $stamp(), 'files' => [ 'parts/page/part.json' => (string) json_encode( $standard ) ] ] );
check( 'the working theme has the look narrow as the standard look of the page', $status === 200 && ( $part( 'page' )['standard']['page'] ?? '' ) === 'narrow' );
$pill = $tilePage( 'button-pill' );
$big = $tilePage( 'button-big' );
check( 'the tile of a look of a component has no look of the page, though the theme has one as its standard: no class of the look or the ground at the <html> or the <body>, whatever the group', str_contains( $pill['html'], 'page--look-' ) === false && str_contains( $pill['bodyTag'], 'page--ground-' ) === false
	&& str_contains( $big['html'], 'page--look-' ) === false && str_contains( $big['bodyTag'], 'page--ground-' ) === false && $pill['state'] === 'ok' && $big['state'] === 'ok' );
check( 'the demo of the page is asked for in the draft only: the same start page with no token has no look of the page', str_contains( (string) lookAnswer( $appData, '/' )['body'], 'page--look-' ) === false );

// An entry that has no css file: the file of the working theme under the name of its look is not the look's
$withCss = $take( 'page-sleek' );
check( 'the working theme has the look sleek of the page with a css file', $withCss[0] === 200 && isset( $working()['parts/page/looks/page.sleek.css'] ) === true );
lookRemove( $own. '/page-sleek' );
lookPut( $own. '/page-sleek', $pageEntry( 'sleek', [ 'ground' => 'dark' ] ) );
$bare = $tilePage( 'page-sleek' );
check( 'the tile of an entry of the page with no css file draws no css file of the working theme under that name: the rule of the file is not in its page, the ground of the entry is', $bare['state'] === 'ok' && str_contains( $bare['body'], 'padding-block: 1rem' ) === false && preg_match( '/class="[^"]*\bpage--ground-dark\b/', $bare['bodyTag'] ) === 1 );
check( 'and the working theme has its file all the same', ( $working()['parts/page/looks/page.sleek.css'] ?? '' ) === ".page--look-sleek .section-wrap { padding-block: 1rem; }\n" );
$hasPill = $take( 'button-pill' );
lookRemove( $own. '/button-pill' );
lookPut( $own. '/button-pill', [ 'parts/button/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0', 'looks' => [ 'button' => [ 'pill' => [ 'label' => 'Pill', 'tokens' => [ 'button.height' => '125%' ] ] ] ] ] ) ] );
$barePill = $tilePage( 'button-pill' );
check( 'an entry of a component with tokens and no css file is the same: the file of the working theme under the name of the look is not drawn', $hasPill[0] === 200 && $barePill['state'] === 'ok' && str_contains( $barePill['body'], 'letter-spacing: .04em' ) === false );
check( 'it ended without a warning', ninoWarnings() === [] );

echo "\nO. Additions\n";

// An entry holds a look or an addition. The addition is one word of the kernel's axes of one component - { tokens } and no label, no css file - under the key mod-<component>-<word>
$modEntry = static function( string $component, string $word, array $tokens, string $group = 'button', array $more = [] ): array {
	return [ 'parts/'. $group. '/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0', 'mods' => [ $component => [ $word => [ 'tokens' => $tokens ] + $more ] ] ] ) ];
};
$boldTokens = [ 'button.weight' => '700' ];
$capsTokens = [ 'button.transform' => 'uppercase' ];

$fresh();
$ownMods = [
	'mod-button-bold'		=> $modEntry( 'button', 'bold', $boldTokens ),
	'mod-button-caps'		=> $modEntry( 'button', 'caps', $capsTokens ),
];

foreach( $ownMods as $key => $files )
	lookPut( $own. '/'. $key, $files );

// A look of the button with the word bold is delivered: the addition bold of the button stands beside it, neither covers the other
lookPut( $delivered. '/button-bold', lookEntry( 'button', 'button', 'bold', '', [ 'tokens' => [ 'button.weight' => '800' ] ] ) );
unlink( $delivered. '/button-bold/parts/button/looks/button.bold.css' );
rmdir( $delivered. '/button-bold/parts/button/looks' );

[ $status, $list ] = $call( 'lookpool-list' );
$entries = $list['entries'] ?? [];
$bold = $row( $entries, 'mod-button-bold' );
$boldLook = $row( $entries, 'button-bold' );
check( 'the list has the addition bold of the button and the look bold of the button side by side, each once: the entry of the addition is of its kind, axis and word, has no look, no labels, is the project\'s own and covers nothing',
	$status === 200 && count( array_filter( $entries, static fn( array $one ): bool => $one['component'] === 'button' && ( $one['look'] === 'bold' || $one['word'] === 'bold' ) ) ) === 2
	&& ( $bold['kind'] ?? '' ) === 'mod' && ( $bold['axis'] ?? '' ) === (string) array_key_first( array_filter( \Nino\Components::MODS, static fn( array $words ): bool => in_array( 'bold', $words, true ) === true ) ) && ( $bold['word'] ?? '' ) === 'bold' && ( $bold['look'] ?? 'x' ) === '' && ( $bold['labels'] ?? 'x' ) === [] && ( $bold['own'] ?? null ) === true && ( $bold['covers'] ?? null ) === false
	&& ( $bold['reason'] ?? 'x' ) === '' && ( $bold['has'] ?? null ) === false && ( $bold['same'] ?? null ) === false && ( $bold['group'] ?? '' ) === 'button' && ( $bold['component'] ?? '' ) === 'button' && ( $bold['componentLabel'] ?? '' ) !== '' );
check( '...and the look bold keeps its key, its kind and its delivery: it is not covered, it covers nothing', ( $boldLook['kind'] ?? '' ) === 'look' && ( $boldLook['look'] ?? '' ) === 'bold' && ( $boldLook['word'] ?? 'x' ) === '' && ( $boldLook['own'] ?? null ) === false && ( $boldLook['covers'] ?? null ) === false && ( $boldLook['reason'] ?? 'x' ) === '' );
check( 'a look has no key that begins with mod-: every delivered key the checkout brings that begins with it holds an addition and no look, so that no addition ever covers a delivered look',
	array_filter( array_map( 'basename', glob( dirname( __DIR__ ). '/pool-looks/*', GLOB_ONLYDIR ) ?: [] ), static fn( string $name ): bool => str_starts_with( $name, LookPool::MOD_KEY ) === true
		&& array_filter( glob( dirname( __DIR__ ). '/pool-looks/'. $name. '/parts/*/part.json' ) ?: [], static fn( string $file ): bool => isset( ( (array) json_decode( (string) file_get_contents( $file ), true ) )['mods'] ) === false || isset( ( (array) json_decode( (string) file_get_contents( $file ), true ) )['looks'] ) === true ) !== [] ) === [] );

// What is refused as an entry of an addition, each with the reason in the list
$refusedMods = [
	'mod-button-neon'		=> $modEntry( 'button', 'neon', $boldTokens ),
	'mod-button-pill'		=> $modEntry( 'button', 'pill', [ 'button.radius' => '999px' ] ) + [ 'parts/button/looks/button.pill.css' => ".button--look-pill { border-radius: 1px; }\n" ],
	'mod-button-large'	=> $modEntry( 'button', 'large', [ 'button.height' => '125%' ], 'button', [ 'label' => 'Large' ] ),
	'mod-button-small'	=> $modEntry( 'button', 'small', [] ),
	'mod-button-tall'		=> [ 'parts/button/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0', 'mods' => [ 'button' => [ 'tall' => [ 'tokens' => [ 'button.height' => '150%' ] ], 'slim' => [ 'tokens' => [ 'button.height' => '75%' ] ] ] ] ] ) ],
	'mod-button-airy'		=> [ 'parts/button/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0', 'mods' => [ 'button' => [ 'airy' => [ 'tokens' => [ 'button.space' => '2rem' ] ] ] ], 'looks' => [ 'button' => [ 'x' => [ 'label' => 'X', 'tokens' => [ 'button.radius' => '1px' ] ] ] ] ] ) ],
	'mod-section-col-card'	=> $modEntry( 'section-col', 'card', [ 'section-col.pad' => '1rem' ], 'section' ),
	'mod-wrong-key'			=> $modEntry( 'button', 'italic', [ 'button.transform' => 'none' ] ),
	'mod-page-dense'		=> [ 'parts/page/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0', 'mods' => [ 'page' => [ 'dense' => [ 'tokens' => [ 'width' => '40rem' ] ] ] ] ] ) ],
	'mod-looks-key'			=> lookEntry( 'button', 'button', 'ink', ".button--look-ink { border-radius: 1px; }\n" ),
];

foreach( $refusedMods as $key => $files )
	lookPut( $own. '/'. $key, $files );

[ , $listRefused ] = $call( 'lookpool-list' );
$reasons = [];

foreach( array_keys( $refusedMods ) as $key )
	$reasons[$key] = (string) ( $row( $listRefused['entries'], $key )['reason'] ?? '' );

check( 'each entry of an addition that is no good is listed with a reason and none is listed as good: a word the kernel has not, a css file, a label, no tokens, two words, a look beside the addition, a word that is no word of the kernel, a page, a key that is not the key of the addition',
	count( array_filter( $reasons, static fn( string $reason ): bool => $reason === '' ) ) === 0 );
check( 'a word the kernel has not says so', str_contains( $reasons['mod-button-neon'], '"neon" is no addition' ) === true && str_contains( $reasons['mod-button-pill'], 'part.json and no more' ) === true );
check( 'a word of the schema of a component that is no word of the kernel is no addition', str_contains( $reasons['mod-section-col-card'], 'is no addition' ) === true );
check( 'an entry of an addition under another key than its own, and an entry of a look under a key of the additions, are refused with the key as the reason', str_contains( $reasons['mod-wrong-key'], 'is '. LookPool::MOD_KEY ) === true && str_contains( $reasons['mod-looks-key'], 'does not begin with '. LookPool::MOD_KEY ) === true );
foreach( array_keys( $refusedMods ) as $key )
	lookRemove( $own. '/'. $key );

// A word an attribute of the component says already (ThemeLab::ATTRIBUTE_MODS) is no addition of it, whatever else the entry is: neither listed as good nor imported. The entries are good in every other respect
$byAttribute = [
	'mod-button-large'	=> $modEntry( 'button', 'large', [ 'button.height' => '125%' ] ),
	'mod-button-quiet'	=> $modEntry( 'button', 'quiet', [ 'button.weight' => '300' ] ),
	// A component that is not its group: the list of the words is the component's, the group is the folder of its part
	'mod-button-group-center'	=> $modEntry( 'button-group', 'center', [ 'button-group.direction' => 'column' ], 'button' ),
];

foreach( $byAttribute as $key => $files )
	lookPut( $own. '/'. $key, $files );

[ , $listAttribute ] = $call( 'lookpool-list' );
$workingAttribute = $working();
[ $statusLarge, $takenLarge ] = $take( 'mod-button-large' );
[ $statusQuiet ] = $take( 'mod-button-quiet' );
[ $statusGroup ] = $take( 'mod-button-group-center' );
check( 'an entry whose word an attribute of the component says is listed with a reason, with the attribute in it, and is not offered as one to import',
	( $row( $listAttribute['entries'], 'mod-button-large' )['reason'] ?? '' ) !== '' && str_contains( (string) ( $row( $listAttribute['entries'], 'mod-button-large' )['reason'] ?? '' ), ThemeLab::ATTRIBUTE_MODS['button']['large'] ) === true
	&& ( $row( $listAttribute['entries'], 'mod-button-quiet' )['reason'] ?? '' ) !== '' && ( $row( $listAttribute['entries'], 'mod-button-group-center' )['reason'] ?? '' ) !== '' && ( $row( $listAttribute['entries'], 'mod-button-large' )['has'] ?? null ) === false );
check( '...and it is not taken: 400, the entry is not valid, and the working theme is as it was', $statusLarge === 400 && $statusQuiet === 400 && $statusGroup === 400 && ( $takenLarge['code'] ?? '' ) === 'theme-lab_pool_look_invalid' && $working() === $workingAttribute );
check( 'a word of the same axis that no attribute says is still an addition of the component', ( $row( $listAttribute['entries'], 'mod-button-bold' )['reason'] ?? 'x' ) === '' );

foreach( array_keys( $byAttribute ) as $key )
	lookRemove( $own. '/'. $key );

// The addition has no tile: its state is its own, and nothing is drawn or written
$workingBefore = $working();
$treeBefore = lookTree( $dir );
[ $status, $noTile ] = $call( 'lookpool-tile', [ 'entry' => 'mod-button-bold' ] );
check( 'the tile of an addition is the state mod and has no draft: 200, no token, no query, and nothing is written', $status === 200 && $noTile === [ 'state' => 'mod' ] && $working() === $workingBefore && lookTree( $dir ) === $treeBefore );
[ $status, $noTileRefused ] = $call( 'lookpool-tile', [ 'entry' => 'mod-button-neon' ] );
check( 'an entry of an addition that is not there is the entry the pool has not', $status === 404 && ( $noTileRefused['code'] ?? '' ) === 'theme-lab_pool_look_missing' );

// Importing: the part of the working theme is read, the word is put under mods and the part is written as the lab writes one
[ $status, $taken ] = $take( 'mod-button-bold' );
$made = $part( 'button' );
check( 'an addition is imported into the part of its group: 200, the new stamp, what was taken - the word is the mod - and the screens the answer refreshes; no word of the part',
	$status === 200 && $taken['stamp'] === $stamp() && ( $taken['taken']['entry'] ?? '' ) === 'mod-button-bold' && ( $taken['taken']['mod'] ?? '' ) === 'bold' && ( $taken['taken']['look'] ?? 'x' ) === '' && ( $taken['taken']['component'] ?? '' ) === 'button'
	&& is_array( $taken['parts'] ?? null ) === true && is_array( $taken['looks'] ?? null ) === true && array_key_exists( 'part', $taken ) === true && $taken['part'] === null );
check( 'the part is made where the theme has none, with the contract of the entry, the tokens of the addition and nothing else: no source, no label, no css file',
	$made === [ 'contract' => 'basis@^1.0', 'mods' => [ 'button' => [ 'bold' => [ 'tokens' => $boldTokens ] ] ] ] && array_filter( array_keys( $working() ), static fn( string $path ): bool => str_starts_with( $path, 'parts/button/looks/' ) === true ) === [] );
lookAnswer( $appData, '/' );
check( 'the stylesheet of the website has the rule of the addition after the import, and the pool is as it was', str_contains( lookSite( $appData ), 'button--mod-bold' ) === true && lookFilesOf( $own. '/mod-button-bold' ) === lookSorted( [ 'parts/button/part.json' => $ownMods['mod-button-bold']['parts/button/part.json'] ] ) );
[ , $afterList ] = $call( 'lookpool-list' );
$boldNow = $row( $afterList['entries'], 'mod-button-bold' );
check( 'the list says the working theme has it, with the same tokens: imported', ( $boldNow['has'] ?? null ) === true && ( $boldNow['same'] ?? null ) === true && ( $row( $afterList['entries'], 'mod-button-caps' )['has'] ?? null ) === false );
$beforeAgain = $working();
[ $status, $repeat ] = $take( 'mod-button-bold' );
check( 'an addition the working theme has is theme-lab_taken, whatever its tokens are, and the theme is as it was', $status === 409 && ( $repeat['code'] ?? '' ) === 'theme-lab_taken' && ( $repeat['params'][0] ?? '' ) === 'button.bold' && $working() === $beforeAgain );

// The word with other tokens is a state of its own: the theme's tokens stay until the request says replace
$changed = $part( 'button' );
$changed['mods']['button']['bold']['tokens'] = [ 'button.weight' => '900', 'button.tracking' => '2px' ];
$written = Theme::write( $appData, [ 'parts/button/part.json' => (string) json_encode( $changed ) ], $stamp() );
[ , $differs ] = $call( 'lookpool-list' );
$boldDiffers = $row( $differs['entries'], 'mod-button-bold' );
check( 'the working theme has the word with other tokens: the entry is a word the theme has and is not the same', $written['problem'] === null && ( $boldDiffers['has'] ?? null ) === true && ( $boldDiffers['same'] ?? null ) === false && ( $boldDiffers['reason'] ?? 'x' ) === '' );
[ $status ] = $take( 'mod-button-bold' );
check( 'it is not replaced unless the request says so: 409 and the tokens of the theme are kept', $status === 409 && ( $part( 'button' )['mods']['button']['bold']['tokens'] ?? [] ) === [ 'button.tracking' => '2px', 'button.weight' => '900' ] );
[ $status ] = $take( 'mod-button-bold', [ 'how' => 'replace' ] );
check( 'replace puts the tokens of the entry in their place, those of the theme are gone', $status === 200 && ( $part( 'button' )['mods']['button']['bold']['tokens'] ?? [] ) === $boldTokens );

// A second addition and a look come beside the first; what the part has is kept; a stale stamp writes nothing
[ $status ] = $take( 'mod-button-caps' );
check( 'a second addition is put beside the first, and the additions of the part stand in the order of their words', $status === 200 && array_keys( $part( 'button' )['mods']['button'] ) === [ 'bold', 'caps' ] );
// The tokens of an entry are the theme's where they are the same whatever the order they stand in: the theme writes them sorted
lookPut( $own. '/mod-button-light', $modEntry( 'button', 'light', [ 'button.weight' => '300', 'button.tracking' => '1px' ] ) );
[ $status ] = $take( 'mod-button-light' );
[ , $sorted ] = $call( 'lookpool-list' );
check( 'an addition with its tokens in another order than the theme writes them is the same one after the import: same', $status === 200 && array_keys( $part( 'button' )['mods']['button']['light']['tokens'] ) === [ 'button.tracking', 'button.weight' ] && ( $row( $sorted['entries'], 'mod-button-light' )['same'] ?? null ) === true );
[ $status ] = $take( 'button-soft' ) ;
check( 'a look is imported into the part that has additions, and the additions stay', $status === 200 && array_keys( $part( 'button' )['mods']['button'] ) === [ 'bold', 'caps', 'light' ] && isset( $part( 'button' )['looks']['button']['soft'] ) === true );
$beforeStale = $working();
[ $status, $staleMod ] = $call( 'lookpool-take', [ 'entry' => 'mod-button-bold', 'stamp' => 'stale', 'how' => 'replace' ] );
check( 'a stamp the screen read before another change is 409 theme-lab_changed and nothing is written', $status === 409 && ( $staleMod['code'] ?? '' ) === 'theme-lab_changed' && $working() === $beforeStale );

// A word the theme has as the other thing - an addition where the entry is a look, a look where the entry is an addition - is no fault of the entry: it is listed as it is, marked clash, has no tile and is not imported. The kernel refuses a part that has a word as both
[ , $withMod ] = $call( 'lookpool-list' );
$boldForm = $row( $withMod['entries'], 'button-bold' );
$beforeClash = $working();
[ $status, $clashTile ] = $call( 'lookpool-tile', [ 'entry' => 'button-bold' ] );
[ $statusTake, $clashLook ] = $take( 'button-bold' );
check( 'the working theme has the addition bold of the button: the look bold is listed with no reason and marked clash, its tile is the state clash, and it is not imported: 409 theme-lab_pool_look_clash with the word and the component, the theme as it was',
	( $boldForm['reason'] ?? 'x' ) === '' && ( $boldForm['clash'] ?? null ) === true && $status === 200 && $clashTile === [ 'state' => 'clash' ] && $statusTake === 409 && ( $clashLook['code'] ?? '' ) === 'theme-lab_pool_look_clash' && ( $clashLook['params'] ?? [] ) === [ 'Bold', $buttonLabel['de_DE'] ?? '' ] && $working() === $beforeClash );
check( 'an entry the working theme has no clash with is not marked: the look soft and the addition bold', ( $row( $withMod['entries'], 'button-soft' )['clash'] ?? null ) === false && ( $row( $withMod['entries'], 'mod-button-bold' )['clash'] ?? null ) === false );
[ $status ] = $take( 'button-pill' );
lookPut( $own. '/mod-button-pill', $modEntry( 'button', 'pill', [ 'button.radius' => '999px' ] ) );
[ , $withForm ] = $call( 'lookpool-list' );
$clash = $row( $withForm['entries'], 'mod-button-pill' );
check( 'the working theme has the look pill of the button: the addition pill is listed with no reason and marked clash, in no sentence of the kernel', $status === 200 && ( $clash['reason'] ?? 'x' ) === '' && ( $clash['clash'] ?? null ) === true && ( $clash['has'] ?? null ) === false );
$beforeClash = $working();
[ $status, $clashTake ] = $take( 'mod-button-pill' );
check( 'it is not imported: 409 theme-lab_pool_look_clash, naming the word and the component as the workbench does in its language - the German word of the lab and the German label of the component, not pill and button - and the theme is as it was', $status === 409 && ( $clashTake['code'] ?? '' ) === 'theme-lab_pool_look_clash'
	&& ( $clashTake['params'] ?? [] ) === [ $labWords['de_DE']['[[/_admin/theme-lab/mod-word/pill]]'] ?? '', $buttonLabel['de_DE'] ?? '' ] && $labWords['de_DE']['[[/_admin/theme-lab/mod-word/pill]]'] !== 'pill' && ( $buttonLabel['de_DE'] ?? '' ) !== 'button' && $working() === $beforeClash );
lookRemove( $own. '/mod-button-pill' );

// The most looks of a component is the room of looks: an addition is no look and is imported all the same
$eightMods = $part( 'button' );
unset( $eightMods['mods']['button']['caps'] );

for( $i = count( $eightMods['looks']['button'] ); $i < 8; $i++ )
	$eightMods['looks']['button']['l'. $i] = [ 'label' => 'L'. $i, 'tokens' => [ 'button.radius' => $i. 'px' ] ];

$writeEight = Theme::write( $appData, [ 'parts/button/part.json' => (string) json_encode( $eightMods ) ], $stamp() );
[ $status ] = $take( 'mod-button-caps' );
check( 'a component that has the most looks takes an addition: the room is the room of looks', $writeEight['problem'] === null && count( $part( 'button' )['looks']['button'] ) === 8 && $status === 200 && isset( $part( 'button' )['mods']['button']['caps'] ) === true );

// Copying: an addition of the working theme becomes an entry of the own pool, under the key of its word
$fresh();
foreach( [ 'mod-button-bold', 'mod-button-caps' ] as $key )
	lookRemove( $own. '/'. $key );
lookPut( $own. '/mod-button-bold', $modEntry( 'button', 'bold', $boldTokens ) );
$take( 'mod-button-bold' );
lookRemove( $own. '/mod-button-bold' );
$mine = $part( 'button' );
$mine['mods']['button']['bold']['tokens'] = [ 'button.weight' => '600', 'button.tracking' => '1px' ];
$mine['mods']['button']['caps'] = [ 'tokens' => $capsTokens ];
Theme::write( $appData, [ 'parts/button/part.json' => (string) json_encode( $mine ) ], $stamp() );
[ $status, $copied ] = $call( 'lookpool-copy', [ 'stamp' => $stamp(), 'group' => 'button', 'component' => 'button', 'mod' => 'bold', 'entry' => 'whatever' ] );
$copiedFiles = lookFilesOf( $own. '/mod-button-bold' );
check( 'an addition of the working theme is copied into the own pool: 200 under the key of its word - not the key the request gives - with the contract and the tokens of the theme, no source, no label, no css file',
	$status === 200 && ( $copied['key'] ?? '' ) === 'mod-button-bold' && ( $copied['replaced'] ?? null ) === false && array_keys( $copiedFiles ) === [ 'parts/button/part.json' ]
	&& json_decode( $copiedFiles['parts/button/part.json'], true ) === [ 'contract' => 'basis@^1.0', 'mods' => [ 'button' => [ 'bold' => [ 'tokens' => [ 'button.tracking' => '1px', 'button.weight' => '600' ] ] ] ] ] && is_dir( $own. '/whatever' ) === false );
[ , $afterCopy ] = $call( 'lookpool-list' );
check( 'the copy is listed as an addition the working theme has with the same tokens', ( $row( $afterCopy['entries'], 'mod-button-bold' )['kind'] ?? '' ) === 'mod' && ( $row( $afterCopy['entries'], 'mod-button-bold' )['same'] ?? null ) === true && ( $row( $afterCopy['entries'], 'mod-button-bold' )['reason'] ?? 'x' ) === '' );
[ $status, $ask ] = $call( 'lookpool-copy', [ 'stamp' => $stamp(), 'group' => 'button', 'component' => 'button', 'mod' => 'bold' ] );
check( 'a key the pool holds is asked first: 409 theme-lab_pool_look_ask with the key, and the entry is as it was', $status === 409 && ( $ask['code'] ?? '' ) === 'theme-lab_pool_look_ask' && ( $ask['key'] ?? '' ) === 'mod-button-bold' && ( $ask['held']['own'] ?? null ) === true && lookFilesOf( $own. '/mod-button-bold' ) === $copiedFiles );
$mine['mods']['button']['bold']['tokens'] = [ 'button.weight' => '500' ];
Theme::write( $appData, [ 'parts/button/part.json' => (string) json_encode( $mine ) ], $stamp() );
[ $status, $over ] = $call( 'lookpool-copy', [ 'stamp' => $stamp(), 'group' => 'button', 'component' => 'button', 'mod' => 'bold', 'over' => true ] );
check( 'over replaces it', $status === 200 && ( $over['replaced'] ?? null ) === true && ( json_decode( lookFilesOf( $own. '/mod-button-bold' )['parts/button/part.json'], true )['mods']['button']['bold']['tokens'] ?? [] ) === [ 'button.weight' => '500' ] );
[ $status, $noMod ] = $call( 'lookpool-copy', [ 'stamp' => $stamp(), 'group' => 'button', 'component' => 'button', 'mod' => 'italic' ] );
check( 'a word the working theme has not as an addition is 404 theme-lab_no_look', $status === 404 && ( $noMod['code'] ?? '' ) === 'theme-lab_no_look' && is_dir( $own. '/mod-button-italic' ) === false );
[ $status, $noMod ] = $call( 'lookpool-copy', [ 'stamp' => 'stale', 'group' => 'button', 'component' => 'button', 'mod' => 'caps' ] );
check( 'a stale stamp is theme-lab_changed and nothing is written', $status === 409 && ( $noMod['code'] ?? '' ) === 'theme-lab_changed' && is_dir( $own. '/mod-button-caps' ) === false );
$take( 'button-soft' );
[ $status, $lookAsKey ] = $call( 'lookpool-copy', [ 'stamp' => $stamp(), 'group' => 'button', 'component' => 'button', 'look' => 'soft', 'entry' => 'mod-button-soft' ] );
check( 'a look of the working theme copied under a key of the additions is refused: 400 theme-lab_pool_look_invalid, the key of a look does not begin with mod-, and nothing is written', $status === 400 && ( $lookAsKey['code'] ?? '' ) === 'theme-lab_pool_look_invalid' && str_contains( (string) ( $lookAsKey['params'][1] ?? '' ), 'does not begin with mod-' ) === true && is_dir( $own. '/mod-button-soft' ) === false );

// Duplicating is for looks: an addition has no new word to give and no label
$treeDup = lookTree( $dir );
[ $status, $dup ] = $call( 'lookpool-duplicate', [ 'entry' => 'mod-button-bold', 'word' => 'heavy', 'names' => [ 'de_DE' => 'Schwer', 'en_US' => 'Heavy' ] ] );
check( 'an entry that holds an addition is not duplicated: 400 theme-lab_pool_look_mod, and nothing is written', $status === 400 && ( $dup['code'] ?? '' ) === 'theme-lab_pool_look_mod' && lookTree( $dir ) === $treeDup );

// The file: the entry of an addition is one file of the pool
[ $status, $bytes ] = lookCall( $appData, 'pool-download' );
$packed = lookRead( $bytes, 'pool-looks' );
check( 'the file of the pool packs the entry of an addition: its part.json, byte for byte, and no css file', $status === 200 && is_array( $packed ) === true && ( $packed['mod-button-bold/parts/button/part.json'] ?? 'x' ) === lookFilesOf( $own. '/mod-button-bold' )['parts/button/part.json']
	&& array_values( array_filter( array_keys( $packed ), static fn( string $path ): bool => str_starts_with( $path, 'mod-button-bold/' ) === true ) ) === [ 'mod-button-bold/parts/button/part.json' ] && isset( $packed['button-bold/parts/button/part.json'] ) === true );

// Removing an addition of the own pool is removing an entry
[ $status, $removed ] = $call( 'lookpool-remove', [ 'entry' => 'mod-button-bold' ] );
check( 'an entry that holds an addition is removed like any entry of the own pool', $status === 200 && ( $removed['key'] ?? '' ) === 'mod-button-bold' && is_dir( $own. '/mod-button-bold' ) === false );

// The block pool holds additions beside the looks: the part of a block holds a contract, looks and additions and no more
$blockFolder = [ 'parts/button/part.json' => $modEntry( 'button', 'bold', $boldTokens )['parts/button/part.json'] ];
$blockMore = [ 'parts/button/part.json' => (string) json_encode( (array) json_decode( $blockFolder['parts/button/part.json'], true ) + [ 'tokens' => [] ] ) ];
check( 'the block pool accepts a part with additions and refuses any other key but the contract and the looks', BlockPool::partsProblem( $appData, 'a-block', $blockFolder ) === '' && str_starts_with( BlockPool::partsProblem( $appData, 'a-block', $blockMore ), 'parts/button/part.json: ' ) === true );
check( 'it ended without a warning', ninoWarnings() === [] );

echo "\nL. The words\n";

$sentences = [ 'de_DE' => include $features. '/ThemeLab/text/de_DE.php', 'en_US' => include $features. '/ThemeLab/text/en_US.php' ];
$ofLooks = [];

foreach( $sentences as $locale => $texts )
	foreach( $texts as $key => $text )
		if( preg_match( '~^\[\[/_admin/error/(theme-lab_pool_look_[a-z_]+)\]\]$~', (string) $key, $found ) === 1 )
			$ofLooks[$locale][$found[1]] = (string) $text;

ksort( $said );
$sent = array_keys( $said );
check( 'every code the look pool sent has its sentence in both languages, and every sentence of the look pool has a code that was sent: '. implode( ', ', $sent ), array_keys( $ofLooks['en_US'] ?? [] ) !== [] && array_diff( $sent, array_keys( $ofLooks['en_US'] ) ) === [] && array_diff( $sent, array_keys( $ofLooks['de_DE'] ) ) === []
	&& array_diff( array_keys( $ofLooks['en_US'] ), $sent ) === [] && array_diff( array_keys( $ofLooks['de_DE'] ), $sent ) === [] );
$bad = [];

foreach( $ofLooks['en_US'] ?? [] as $code => $text )
	if( preg_match_all( '/%[sd]/', $text ) !== preg_match_all( '/%[sd]/', $ofLooks['de_DE'][$code] ?? '' ) || preg_match_all( '/%[sd]/', $text ) > count( $said[$code] ?? [] ) )
		$bad[] = $code;

check( 'the two languages have the same places for the numbers and the words, and no more than the code sends', $bad === [] );
check( 'it ended without a warning', ninoWarnings() === [] );

ninoDone( $appData );

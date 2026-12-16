<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-exercises-surface-smoke.php		The test of the feature CrmExercises, the page of the library and the tab of the card of a client on the surface of the CRM: what the package puts into the page - its three scripts (with Files off the script of the settings alone) and its style sheet, linked by the hash of their content and served as the bytes of the
 *																	files of the feature, its words in the language of the request, its part of the data block with what the account may do (the permission of the Elements panel, the permission of the panel of Files), the language the exercises are
 *																	written in and the size of a chunk as Files wants it - for an owner who holds both permissions, one who holds one of them, one who holds none, and a visitor, who is given nothing of it. The scripts of the page are run by their own suites,
 *																	which this suite starts. Every request goes the way a request of the site goes, with the app data of a request of its own. It travels with the feature and runs against the checkout three levels up, or the one NINO_ROOT names.
 *
 *	Usage: php features/CrmExercises/tests/crm-exercises-surface-smoke.php
 *	       NINO_ROOT=../nino php features/CrmExercises/tests/crm-exercises-surface-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$catalogue = dirname( __DIR__, 2 );

/**
 *	Copy a folder with what is in it
 *
 *	@param		string		$from
 *	@param		string		$to
 *
 *	@return 	void
 */
function sxCopy( string $from, string $to ): void {

	mkdir( $to, 0755, true );

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $from, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::SELF_FIRST ) as $item ) {

		$target = $to. '/'. substr( (string) $item->getPathname(), strlen( $from ) + 1 );

		if( $item->isDir() === true )
			mkdir( $target, 0755, true );
		else
			copy( (string) $item->getPathname(), $target );
	}
}

/**
 *	Take a folder of the suite away with what is in it
 *
 *	@param		string		$folder
 *
 *	@return 	void
 */
function sxRemove( string $folder ): void {

	if( is_dir( $folder ) === false && is_link( $folder ) === false )
		return;

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? rmdir( (string) $item->getPathname() ) : unlink( (string) $item->getPathname() );

	rmdir( $folder );
}

/*	The features directory of the suite: a folder of its own, made for the run, with copies of the features the package stands on and the package itself - never the folder of the catalogue	*/
$features = sys_get_temp_dir(). '/nino-crm-exercises-surface-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Crm', 'Files', 'CrmPortal', 'CrmFiles', 'CrmExercises' ] as $name )
	sxCopy( $catalogue. '/'. $name, $features. '/'. $name );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-exercises-surface-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

date_default_timezone_set( 'UTC' );

register_shutdown_function( static function() use ( $features ): void {
	sxRemove( $features );
} );

/**
 *	A request of a project that exists: the app data of a sandbox that is on the disk already, the way a request builds it, with the session of the account that is signed in
 *
 *	@param		string		$sandbox							The directory of the project
 *	@param		array|null	$session						What the session holds; null for a visitor
 *
 *	@return 	array
 */
function sxRequest( string $sandbox, ?array $session = null ): array {

	$_SESSION = $session ?? [];

	$appData = [ './nino/uid' => $sandbox ];
	\Nino\AppData::prepare( $appData );
	$appData['./nino/filesystem/path']				= $sandbox;
	$appData['./nino/filesystem/configpath']	= $sandbox. '/private';
	$appData['./nino/filesystem/contentpath']	= $sandbox. '/private';
	$appData['./nino/filesystem/publicpath']	= $sandbox. '/public';
	$appData['./nino/locales/current']				= 'de_DE';
	$appData['/nino/locales/native']					= 'de_DE';
	$appData['/nino/locales/available']				= [ 'de_DE', 'en_US' ];
	$appData['/nino/dir']											= '';
	$config																		= (array) \Nino\Filesystem::getFileContent( $appData, '/config.php', [] );
	$appData['/nino/modules']									= (array) ( $config['/nino/modules'] ?? [] );
	$appData['/nino/auth/user']								= (array) ( $config['/nino/auth/user'] ?? [] );
	$appData['/nino/features']								= (array) ( $config['/nino/features'] ?? [] );
	$appData['./nino/test/sandbox']						= $sandbox;

	\Nino\Html::init( $appData );

	// The look of the site's mails, which a project has from its wizard
	if( is_file( $GLOBALS['root']. '/_admin/install/library/base/text/global.php' ) === true )
		\Nino\Html::addFills( $appData, (array) include $GLOBALS['root']. '/_admin/install/library/base/text/global.php', '*' );

	// The facts of the website the address of a link and the sign-in link of a member are built on
	\Nino\Html::addFills( $appData, [ '[[/nino/dir]]' => '', '[[/project/website/general/url]]' => 'example.org/club', '[[/project/company/contact/email]]' => 'owner@example.org', '[[/project/company/general/name]]' => 'The Club' ], '*' );
	\Nino\Csrf::init( $appData );
	\Nino\Auth::init( $appData );
	\Nino\Modules::callModules( $appData, 'init' );

	return $appData;
}

const SX_ACCOUNTS = [
	'admin@example.org'			=> [ 'admin password', [ '/*' ] ],
	'plain@example.org'			=> [ 'plain password', [] ],
	'crm@example.org'				=> [ 'crm password', [ '/_admin/crm/manage' ] ],
	'elements@example.org'	=> [ 'elements password', [ '/_admin/crm/manage', '/_admin/elements/manage' ] ],
	'files@example.org'			=> [ 'files password', [ '/_admin/crm/manage', '/_admin/files/manage' ] ],
];

/**
 *	A project with the features the package stands on and the package switched on, and the accounts of the workbench of the suite
 *
 *	@param		string		$name
 *	@param		array 		$only					The features to switch on, in order
 *
 *	@return 	array											[ the directory of the project, the sessions of the accounts by their address ]
 */
function sxWorld( string $name, array $only = [ 'basis', 'members', 'crm', 'files', 'crm-portal', 'crm-exercises' ] ): array {

	$project = ninoSandbox( $name );

	foreach( $only as $key )
		if( \Nino\Features::activate( $project, $key ) !== true )
			echo "FAIL  - the feature $key was not switched on\n";

	$where = ninoSandboxDir( $project );
	$a = sxRequest( $where );
	$sessions = [];

	foreach( SX_ACCOUNTS as $mail => [ $password, $perms ] )
		\Nino\Auth::insertUser( $a, $mail, $password, $perms );

	foreach( SX_ACCOUNTS as $mail => [ $password ] ) {
		$b = sxRequest( $where );
		\Nino\Auth::loginUser( $b, $mail, $password );
		$sessions[$mail] = $_SESSION;
	}

	check( 'the world of the suite, '. $name. ', starts with no warning or notice of PHP', ninoWarnings() === [] );

	return [ $where, $sessions ];
}

/**
 *	A page of the site, as a visitor or an account asks for it
 *
 *	@param		string		$where
 *	@param		string		$uri
 *	@param		array|null	$session
 *
 *	@return 	array											[ status, body, headers, the app data of the request ]
 */
function sxGet( string $where, string $uri, ?array $session = null ): array {

	$a = sxRequest( $where, $session );
	$kept = $_SERVER;
	$_SERVER = [ 'REMOTE_ADDR' => '127.0.0.1' ] + $_SERVER;

	try {
		$request = \Nino\request( $a, [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri, 'REMOTE_ADDR' => '127.0.0.1' ] );
	}
	finally {
		$_SERVER = $kept;
	}

	return [ (int) $request['/nino/http/response']['statusCode'], $request['/nino/http/response']['body'] ?? null, $request['/nino/http/response']['header'] ?? [], $a ];
}

/**
 *	The data block of a page of the surface
 *
 *	@param		mixed			$body
 *
 *	@return 	array
 */
function sxBlock( mixed $body ): array {

	return preg_match( '~<script type="application/json" id="crm-data">(.*?)</script>~s', (string) $body, $found ) === 1 ? (array) json_decode( $found[1], true ) : [];
}

echo "The page of the library\n";

[ $where, $s ] = sxWorld( 'surface' );
$a = sxRequest( $where, $s['admin@example.org'] );
$chunk = \Nino\Modules\Files\Store::chunkBytes( $a );

$scripts = array_values( array_filter( \Nino\Modules\Crm\Surface\Scripts::entries( $a ), static fn( array $one ): bool => $one['package'] === 'crm-exercises' ) );
check( 'the script of the settings, the style sheet and the two scripts of the package are on the list of the page, each of the package and in its folder, and none was refused', array_column( $scripts, 'name' ) === [ 'crm-exercises-settings.js', 'crm-exercises.css', 'crm-exercises.js', 'crm-exercises-plan.js' ] && \Nino\Modules\Crm\Surface\Scripts::refused( $a ) === []
	&& array_filter( $scripts, static fn( array $one ): bool => str_starts_with( (string) realpath( $one['file'] ), (string) realpath( $one['folder'] ) ) === false ) === [] );
$data = \Nino\Modules\Crm\Register::all( $a, './crm/surface/data' )['crm-exercises'] ?? [];
check( 'the data of the page are the package\'s: its key, its own method', ( $data['package'] ?? '' ) === 'crm-exercises' && ( $data['source'] ?? null ) === [ \Nino\Modules\CrmExercises\Surface::class, 'data' ] );
// The words of the package as its text files have them: what the page is given is held against them
$wordsDe = (array) require $features. '/CrmExercises/Surface/text/de_DE.php';
$wordsEn = (array) require $features. '/CrmExercises/Surface/text/en_US.php';
check( 'the words of the package are in both languages with the same keys and the same places for a value, none empty, and the page has them in the language of the request', ( static function() use ( $features ): bool {

	$de = (array) require $features. '/CrmExercises/Surface/text/de_DE.php';
	$en = (array) require $features. '/CrmExercises/Surface/text/en_US.php';

	foreach( $de as $key => $text )
		if( is_string( $text ) === false || $text === '' || is_string( $en[$key] ?? null ) === false || $en[$key] === '' || substr_count( $text, '%s' ) !== substr_count( (string) $en[$key], '%s' ) )
			return false;

	return array_keys( $de ) === array_keys( $en ) && isset( $de['exercises.title'], $de['nav.exercises'] );
} )() === true && \Nino\Modules\Crm\Surface\Texts::word( $a, 'exercises.title' ) === $wordsDe['exercises.title'] && \Nino\Modules\Crm\Surface\Texts::word( $a, 'nav.exercises' ) === $wordsDe['nav.exercises']
	&& $wordsDe['exercises.title'] !== $wordsEn['exercises.title'] && $wordsDe['nav.exercises'] !== $wordsEn['nav.exercises'] );
check( 'no warning or notice of PHP was raised by the package that enters its page', ninoWarnings() === [] );

$expect = [
	'admin@example.org'			=> [ true, true ],
	'elements@example.org'	=> [ true, false ],
	'files@example.org'			=> [ false, true ],
	'crm@example.org'				=> [ false, false ],
];

foreach( $expect as $mail => [ $elements, $files ] ) {

	$page = sxGet( $where, '/crm', $s[$mail] );
	$block = sxBlock( $page[1] );

	check( 'the page of '. $mail. ' carries the part of the package: the permission of the Elements panel is '. var_export( $elements, true ). ', the permission of Files '. var_export( $files, true ). ', the language of the site, and the chunk Files wants - a whole number above 0 - and nothing of an exercise',
		$page[0] === 200 && ( $block['packages']['crm-exercises'] ?? [] ) === [ 'elements' => $elements, 'files' => $files, 'native' => 'de_DE', 'chunk' => $chunk ] && is_int( $block['packages']['crm-exercises']['chunk'] ?? null ) === true && $chunk > 0 );
}

$page = sxGet( $where, '/crm', $s['crm@example.org'] );
$block = sxBlock( $page[1] );
check( 'the words of the package are in the page: the title, the sentences of the permissions that are missing, and the refusals of Files that say where to change what', ( $block['texts']['exercises.title'] ?? '' ) === $wordsDe['exercises.title'] && ( $block['texts']['exercises.denied-elements'] ?? '' ) !== '' && ( $block['texts']['exercises.denied-files'] ?? '' ) !== ''
	&& ( $block['texts']['error.crm_exercises_files_quota'] ?? '' ) !== '' && ( $block['texts']['error.crm_exercises_files_type'] ?? '' ) !== '' && ( $block['texts']['error.crm_exercises_files_size'] ?? '' ) !== '' );
preg_match_all( '~/crm/assets/([0-9a-f]+-crm-exercises(?:-plan|-settings)?\.(?:js|css))~', (string) $page[1], $assets );
check( 'the page links the style sheet and the three scripts of the package, the settings, the library and the tab of the card of a client, by the hash of their content, and the files are served: the bytes of the files of the feature', count( $assets[1] ) === 4 && ( static function() use ( $where, $s, $assets, $features ): bool {

	foreach( $assets[1] as $asset ) {

		$served = sxGet( $where, '/crm/assets/'. $asset, $s['crm@example.org'] );
		$own = $features. '/CrmExercises/Surface/assets/'. preg_replace( '~^[0-9a-f]+-~', '', $asset );

		if( $served[0] !== 200 || is_file( $own ) === false )
			return false;
	}

	return true;
} )() === true );

$visitor = sxGet( $where, '/crm', null );
$plain = sxGet( $where, '/crm', $s['plain@example.org'] );
check( 'the page of a visitor and the one of an account without the permission of the CRM have none of it: no data of the package and no script', str_contains( (string) $visitor[1], 'crm-exercises' ) === false && str_contains( (string) $plain[1], 'crm-exercises' ) === false );
check( 'no warning or notice of PHP was raised by the pages', ninoWarnings() === [] );

echo "\nThe settings\n";

/**
 *	A class taken out of the modules of a project: the feature stays installed and its folder where it was, and a request of the project does not start it
 *
 *	@param		string		$where
 *	@param		string		$class				The class, without its namespace
 *
 *	@return 	void
 */
function sxWithout( string $where, string $class ): void {

	$config = (array) include $where. '/private/config.php';
	$config['/nino/modules'] = array_values( array_filter( (array) $config['/nino/modules'], static fn( string $module ): bool => $module !== '\\Nino\\Modules\\'. $class ) );
	file_put_contents( $where. '/private/config.php', '<?php return '. var_export( $config, true ). ';' );
	clearstatcache();
	function_exists( 'opcache_invalidate' ) === true && @opcache_invalidate( $where. '/private/config.php', true );
}

$keys = [ \Nino\Modules\CrmExercises\Done::ATTEMPTS, \Nino\Modules\CrmExercises\Done::LOGGED, \Nino\Modules\CrmExercises\Share::HITS ];
$entered = array_values( array_intersect( array_keys( \Nino\Modules\Crm\Settings::defaults( $a ) ), $keys ) );
check( 'with Files on the three settings of the package are entered, and the page of the CRM has the script that shows them', $entered === $keys && in_array( 'crm-exercises-settings.js', array_column( $scripts, 'name' ), true ) === true );

[ $off, $offSessions ] = sxWorld( 'surface-no-files' );
sxWithout( $off, 'Files' );
$b = sxRequest( $off, $offSessions['admin@example.org'] );
$offScripts = array_values( array_filter( \Nino\Modules\Crm\Surface\Scripts::entries( $b ), static fn( array $one ): bool => $one['package'] === 'crm-exercises' ) );
$offEntered = array_values( array_intersect( array_keys( \Nino\Modules\Crm\Settings::defaults( $b ) ), $keys ) );
check( 'with Files off the package is on and enters the two settings of the portal and not the fetches of the links', \Nino\Modules\Crm::featureOn( $b, 'files' ) === false && \Nino\Modules\Crm::featureOn( $b, 'crm-exercises' ) === true && $offEntered === [ $keys[0], $keys[1] ] );
check( 'with Files off the script of the settings is the only script and there is no style sheet or part of the data block of the package', array_column( $offScripts, 'name' ) === [ 'crm-exercises-settings.js' ] && ( \Nino\Modules\Crm\Register::all( $b, './crm/surface/data' )['crm-exercises'] ?? null ) === null );
$offPage = sxGet( $off, '/crm', $offSessions['crm@example.org'] );
preg_match_all( '~/crm/assets/([0-9a-f]+-[a-z0-9-]*exercises[a-z0-9-]*\.(?:js|css))~', (string) $offPage[1], $offAssets );
check( 'with Files off the page links the script of the settings alone, by the hash of its content, and it is served', $offPage[0] === 200 && count( $offAssets[1] ) === 1 && str_ends_with( $offAssets[1][0], '-crm-exercises-settings.js' )
	&& ( $served = sxGet( $off, '/crm/assets/'. $offAssets[1][0], $offSessions['crm@example.org'] ) )[0] === 200 && is_file( $features. '/CrmExercises/Surface/assets/crm-exercises-settings.js' ) === true );
check( 'with Files off no part of the data block belongs to the package', ( sxBlock( $offPage[1] )['packages']['crm-exercises'] ?? null ) === null );
check( 'no warning or notice of PHP was raised by the settings', ninoWarnings() === [] );

echo "\nThe script of the page\n";

$node = trim( (string) shell_exec( 'command -v node 2>/dev/null' ) );
$js = dirname( __DIR__, 1 ). '/tests/crm-exercises-js-smoke.js';

if( $node !== '' && is_file( $js ) === true ) {

	$output = [];
	exec( 'NINO_ROOT='. escapeshellarg( $root ). ' '. escapeshellarg( $node ). ' '. escapeshellarg( $js ). ' 2>&1', $output, $code );
	echo implode( "\n", array_slice( $output, -3 ) ), "\n";
	check( 'the suite of the script passes', $code === 0 );

	$output = [];
	exec( 'NINO_ROOT='. escapeshellarg( $root ). ' '. escapeshellarg( $node ). ' '. escapeshellarg( dirname( $js ). '/crm-exercises-settings-js-smoke.js' ). ' 2>&1', $output, $code );
	echo implode( "\n", array_slice( $output, -3 ) ), "\n";
	check( 'the suite of the script of the settings passes', $code === 0 );
}
else
	echo "  --  the suite of the script did not run: node is not on the path\n";

echo "\n";

foreach( (array) ( $GLOBALS['sxSandboxes'] ?? [] ) as $folder )
	sxRemove( $folder );

sxRemove( $features );
ninoDone( $a );

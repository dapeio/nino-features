<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-unit-removed-smoke.php		The four phases the install unit of the CRM brings to the type crm-phases: a phase the owner deleted for good stays deleted when the unit is applied once more, with the CRM on and with
 *														the CRM off - the kernel keeps the list (Elements::REMOVED) and the package listens for nothing -, one made anew under its name is off the list, a phase deleted in one language only is no entry and
 *														comes back in that language, and the entry an older version of the package wrote holds the phase away. Over the real ways: the actions of the workbench that switch the CRM on and off and delete
 *														and make an element, and the list as the config of the project keeps it.
 *
 *	Usage: php features/Crm/tests/crm-unit-removed-smoke.php
 *	       NINO_ROOT=../nino php features/Crm/tests/crm-unit-removed-smoke.php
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
function ucCopy( string $from, string $to ): void {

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
function ucRemove( string $folder ): void {

	if( is_dir( $folder ) === false && is_link( $folder ) === false )
		return;

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? rmdir( (string) $item->getPathname() ) : unlink( (string) $item->getPathname() );

	rmdir( $folder );
}

$features = sys_get_temp_dir(). '/nino-crm-unit-removed-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static function() use ( $features ): void {
	ucRemove( $features );
} );

// The core alone: no other package is in the directory of the features
ucCopy( $catalogue. '/Crm', $features. '/Crm' );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-unit-removed-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

date_default_timezone_set( 'UTC' );

$a = ninoSandbox( 'crm-unit-removed' );
$sandbox = ninoSandboxDir( $a );

\Nino\Features::activate( $a, 'crm' ) === true || exit( "the suite cannot switch on crm\n" );
\Nino\Modules::callModules( $a, 'init' );

$type = '/crm-phases';
$unit = (array) include $catalogue. '/Crm/install/elements/crm-phases.php';
$names = array_map( 'strval', array_keys( $unit['*'] ) );
sort( $names );

/** The names of the phases the project has, sorted */
$have = static function() use ( &$a, $type ): array {

	$hits = \Nino\Elements::queryElements( $a, $type, [], '*', [] );
	$found = array_map( static fn( array $hit ): string => \Nino\Elements::getElementUriFromUri( (string) ( $hit['.uri'] ?? '' ) ), is_array( $hits ) === true ? $hits : [] );
	sort( $found );

	return $found;
};

/** The names of the phases that have a German version, as the type file keeps them */
$haveDe = static function() use ( &$a ): array {

	$file = \Nino\Filesystem::getFileContent( $a, '/elements/crm-phases.php', [] );

	return array_map( 'strval', array_keys( is_array( $file ) === true && is_array( $file['de_DE'] ?? null ) === true ? $file['de_DE'] : [] ) );
};

/** The list of the kernel for the type, as the config of the project keeps it */
$kept = static function() use ( &$a ): array {

	$list = \Nino\Filesystem::getFileContent( $a, '/config.php', [] )[\Nino\Elements::REMOVED] ?? [];

	return array_values( array_map( 'strval', (array) ( is_array( $list ) === true ? ( $list['crm-phases'] ?? [] ) : [] ) ) );
};

/** What the requests wrote is read from the files */
$fresh = static function() use ( &$a ): void {
	unset( $a['./nino/elements/cache'] );
};

$owner = 'owner@example.org';
\Nino\Auth::insertUser( $a, $owner, 'correct horse battery staple', [ '/*' ] );
\Nino\Auth::loginUser( $a, $owner, 'correct horse battery staple' );

/** One action of the workbench in a request of its own, as the page posts it; the status and the code */
$live = static function( string $action, array $data ) use ( $sandbox ): string {

	$request = [ './nino/uid' => $sandbox ];
	\Nino\AppData::prepare( $request );
	$request['./nino/filesystem/path']				= $sandbox;
	$request['./nino/filesystem/configpath']	= $sandbox. '/private';
	$request['./nino/filesystem/contentpath']	= $sandbox. '/private';
	$request['./nino/filesystem/publicpath']	= $sandbox. '/public';
	$request['./nino/locales/current']				= 'de_DE';
	$request['/nino/locales/native']					= 'de_DE';
	$request['/nino/locales/available']				= [ 'de_DE', 'en_US' ];
	$request['/nino/dir']											= '';
	$config																		= (array) \Nino\Filesystem::getFileContent( $request, '/config.php', [] );

	// The settings of the project are what a request has from the start, the list of the kernel among them
	foreach( $config as $key => $value )
		$request[(string) $key] = $value;

	\Nino\Csrf::init( $request );
	\Nino\Auth::init( $request );
	\Nino\Modules::callModules( $request, 'init' );
	ninoWireLive( $request );
	$answer = ninoLive( $request, $action, $data, \Nino\Csrf::getToken( $request ) );

	return $answer['status']. ' '. ( is_array( $answer['body'] ) === true && is_string( $answer['body']['code'] ?? null ) === true ? $answer['body']['code'] : '-' );
};

/** The CRM switched on or off by the action of the workbench */
$switch = static fn( bool $on ): string => $live( $on === true ? 'features/activate' : 'features/deactivate', [ 'key' => 'crm' ] );
/** A phase deleted in every language by the action of the workbench */
$remove = static fn( string $name ): string => $live( 'elements/delete', [ 'type' => 'crm-phases', 'uri' => $name ] );
$active = static function() use ( &$a ): bool {

	$config = (array) \Nino\Filesystem::getFileContent( $a, '/config.php', [] );

	return in_array( '\\Nino\\Modules\\Crm', (array) ( $config['/nino/modules'] ?? [] ), true ) === true;
};

check( 'the project has the four phases the unit brings, and the list is empty', $names === [ 'master', 'mix', 'recording', 'review' ] && $have() === $names && $kept() === [] && $active() === true );

// The CRM on, a phase deleted for good, the CRM off and on
$answer = $remove( 'recording' );
$fresh();
check( 'a phase deleted for good while the CRM is on is on the list of the kernel and gone from the project', $answer === '200 -' && $kept() === [ 'recording' ] && in_array( 'recording', $have(), true ) === false );
$cycle = [ $switch( false ), $switch( true ) ];
$fresh();
check( 'the CRM switched off and on does not bring it back, and the others are there', $cycle === [ '200 -', '200 -' ] && $active() === true && $have() === [ 'master', 'mix', 'review' ] && $kept() === [ 'recording' ] );

// The CRM off, a phase deleted for good, the CRM on
$off = $switch( false );
$fresh();
$answer = $remove( 'mix' );
$fresh();
check( 'a phase deleted for good while the CRM is off is on the list of the kernel and gone from the project', $off === '200 -' && $active() === false && $answer === '200 -' && $kept() === [ 'recording', 'mix' ] && $have() === [ 'master', 'review' ] );
$on = $switch( true );
$fresh();
check( 'the CRM switched on does not bring it back, nor the other one', $on === '200 -' && $active() === true && $have() === [ 'master', 'review' ] && $kept() === [ 'recording', 'mix' ] );

// A phase made anew under the name of one deleted, the CRM off
$switch( false );
$made = $live( 'elements/save', [ 'type' => 'crm-phases', 'uri' => 'mix', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Mischen', 'order' => 20 ] ] );
$fresh();
check( 'a phase made anew under the name of one deleted, the CRM off, is off the list and on the project', $made === '200 -' && $kept() === [ 'recording' ] && in_array( 'mix', $have(), true ) === true );
$switch( true );
$fresh();
check( 'the CRM switched on keeps the words of the phase made anew, and the other deleted phase stays away', ( \Nino\Elements::getElement( $a, $type. '/mix', 'de_DE' )['title'] ?? '' ) === 'Mischen' && in_array( 'recording', $have(), true ) === false && $kept() === [ 'recording' ] );

// One language deleted only: no entry, and the unit brings the language back
$one = \Nino\Elements::deleteElement( $a, $type. '/master', 'de_DE' );
$fresh();
check( 'a phase deleted in one language only is not on the list and is still an element of the project', $one === true && $kept() === [ 'recording' ] && in_array( 'master', $have(), true ) === true && in_array( 'master', $haveDe(), true ) === false );
$switch( false );
$switch( true );
$fresh();
check( 'the CRM switched off and on brings that language back to the phase and writes no entry', in_array( 'master', $haveDe(), true ) === true && $kept() === [ 'recording' ] );

// An entry from the time the package wrote the list itself: the form is the one the kernel reads
$stored = \Nino\Filesystem::getFileContent( $a, '/config.php', [] )[\Nino\Elements::REMOVED] ?? [];
$stored['crm-phases'] = array_merge( (array) ( $stored['crm-phases'] ?? [] ), [ 'review' ] );
$a[\Nino\Elements::REMOVED] = $stored;
\Nino\AppData::writeContentData( $a, [ \Nino\Elements::REMOVED ] );
$switch( false );
$left = $remove( 'review' );
$fresh();
$cycle = [ $switch( true ), $switch( false ), $switch( true ) ];
$fresh();
check( 'a phase that is on the list from before and is deleted for good is on it once, and with the CRM switched on, off and on it stays away', $left === '200 -' && $cycle === array_fill( 0, 3, '200 -' ) && $have() === [ 'master', 'mix' ]
	&& array_count_values( $kept() )['review'] === 1 && $kept() === [ 'recording', 'review' ] );

echo "\n";
ucRemove( $sandbox );
ninoDone( $a );

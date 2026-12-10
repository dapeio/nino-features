<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-portal-seed-smoke.php		The sentences of the greeting the install unit of the portal brings: a sentence the owner deleted for good stays deleted when the unit is applied once more, with the portal on and with the portal
 *													off - the kernel keeps the list (Elements::REMOVED) and the package listens for nothing. Over the real ways - the actions of the workbench that switch the portal on and off and delete and make an
 *													element, Features::activate() - and the list the kernel keeps, with the entry an older version of the package wrote.
 *
 *	Usage: php features/CrmPortal/tests/crm-portal-seed-smoke.php
 *	       NINO_ROOT=../nino php features/CrmPortal/tests/crm-portal-seed-smoke.php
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
function ptCopy( string $from, string $to ): void {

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
function ptRemove( string $folder ): void {

	if( is_dir( $folder ) === false && is_link( $folder ) === false )
		return;

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? rmdir( (string) $item->getPathname() ) : unlink( (string) $item->getPathname() );

	rmdir( $folder );
}

$features = sys_get_temp_dir(). '/nino-crm-portal-seed-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static function() use ( $features ): void {
	ptRemove( $features );
} );

foreach( [ 'Basis', 'Crm', 'Members', 'CrmPortal' ] as $name )
	ptCopy( $catalogue. '/'. $name, $features. '/'. $name );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-portal-seed-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

date_default_timezone_set( 'UTC' );

$a = ninoSandbox( 'crm-portal-seed' );
$sandbox = ninoSandboxDir( $a );

foreach( [ 'basis', 'crm', 'members', 'crm-portal' ] as $key )
	\Nino\Features::activate( $a, $key ) === true || exit( "the suite cannot switch on ". $key. "\n" );

\Nino\Modules::callModules( $a, 'init' );

$type = '/crm-greetings';

/** The names of the sentences the project has, sorted */
$have = static function() use ( &$a, $type ): array {

	$hits = \Nino\Elements::queryElements( $a, $type, [], '*', [] );
	$names = array_map( static fn( array $hit ): string => \Nino\Elements::getElementUriFromUri( (string) ( $hit['.uri'] ?? '' ) ), is_array( $hits ) === true ? $hits : [] );
	sort( $names );

	return $names;
};

/** The names of the sentences that have a German version, as the type file keeps them */
$haveDe = static function() use ( &$a ): array {

	$file = \Nino\Filesystem::getFileContent( $a, '/elements/crm-greetings.php', [] );

	return array_map( 'strval', array_keys( is_array( $file ) === true && is_array( $file['de_DE'] ?? null ) === true ? $file['de_DE'] : [] ) );
};

/** The list of the kernel for the type, as the config of the project keeps it */
$kept = static function() use ( &$a ): array {

	$list = \Nino\AppData::stored( $a, \Nino\Elements::REMOVED, [] );

	return array_values( array_map( 'strval', (array) ( is_array( $list ) === true ? ( $list['crm-greetings'] ?? [] ) : [] ) ) );
};

/** The unit applied once more, as the update of the package does it */
$apply = static function() use ( &$a ): bool {

	$report = [];

	return \Nino\Features::activate( $a, 'crm-portal', [], $report ) === true;
};

$unit = (array) include $catalogue. '/CrmPortal/install/elements/crm-greetings.php';
$names = array_map( 'strval', array_keys( $unit['*'] ) );
sort( $names );

check( 'the project has every sentence the unit brings, and the list is empty', count( $names ) > 50 && $have() === $names && $kept() === [] );

// A sentence the owner deleted in every language
$gone = 'early-01';
$deleted = \Nino\Elements::deleteElement( $a, $type. '/'. $gone, '*' );
check( 'a sentence the owner deletes for good is on the list of the kernel, and the others are not', $deleted === true && $kept() === [ $gone ] && in_array( $gone, $have(), true ) === false && count( $have() ) === count( $names ) - 1 );

// A sentence deleted in one language only
$partial = 'morning-01';
$one = \Nino\Elements::deleteElement( $a, $type. '/'. $partial, 'de_DE' );
check( 'a sentence deleted in one language only is not on the list, and the element is still there without that language', $one === true && $kept() === [ $gone ] && in_array( $partial, $have(), true ) === true && in_array( $partial, $haveDe(), true ) === false );

// A sentence deleted and made anew under the same name
$renewed = 'night-01';
$twice = \Nino\Elements::deleteElement( $a, $type. '/'. $renewed, '*' ) === true && $kept() === [ $gone, $renewed ];
$made = \Nino\Elements::insertElement( $a, $type. '/'. $renewed, [ 'text' => 'Ein eigener Satz der Inhaberin.', 'daytime' => 'night' ], 'de_DE' );
check( 'a sentence the owner deletes and makes anew under its name falls off the list', $twice === true && is_array( $made ) === true && $kept() === [ $gone ] && in_array( $renewed, $have(), true ) === true );

// A sentence of the owner's own, made and deleted: no name the unit brings
$own = 'mine-01';
$ownMade = \Nino\Elements::insertElement( $a, $type. '/'. $own, [ 'text' => 'Ein Satz, den das Paket nicht mitbringt.' ], 'de_DE' );
$ownGone = \Nino\Elements::deleteElement( $a, $type. '/'. $own, '*' );
check( 'a sentence the unit does not bring is never put on the list', is_array( $ownMade ) === true && $ownGone === true && $kept() === [ $gone ] );

// The unit applied once more
$ok = $apply();
$after = $have();
check( 'with the unit applied once more the sentence the owner deleted stays deleted, and the others are there', $ok === true && in_array( $gone, $after, true ) === false && count( $after ) === count( $names ) - 1 && $kept() === [ $gone ] );

$text = \Nino\Elements::getElementWithFallback( $a, $type. '/'. $renewed, 'de_DE' );
check( 'the sentence the owner made anew keeps its words and the sentence deleted in one language is brought back in it', is_array( $text ) === true && ( $text['text'] ?? '' ) === 'Ein eigener Satz der Inhaberin.'
	&& in_array( $partial, $haveDe(), true ) === true );

// A sentence the owner made anew after the unit was applied: it is on the project and off the list
$back = \Nino\Elements::insertElement( $a, $type. '/'. $gone, [ 'text' => 'Wieder da.', 'daytime' => 'early' ], 'de_DE' );
check( 'a sentence that was deleted is made anew by the owner after the unit was applied: it is on the project and off the list', is_array( $back ) === true && $kept() === [] && in_array( $gone, $have(), true ) === true );

// The list is the one the kernel reads: another run of the unit changes nothing
$before = $have();
check( 'a second run of the unit writes no sentence', $apply() === true && $have() === $before && $kept() === [] );

// The same over the actions of the workbench, in requests of their own: the kernel keeps the list for a portal that is on and for one that is off, and the package listens to nothing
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

/** The portal switched on or off by the action of the workbench */
$switch = static fn( bool $on ): string => $live( $on === true ? 'features/activate' : 'features/deactivate', [ 'key' => 'crm-portal' ] );
/** A sentence deleted in every language by the action of the workbench */
$remove = static fn( string $name ): string => $live( 'elements/delete', [ 'type' => 'crm-greetings', 'uri' => $name ] );

// Reads of the files: the requests above wrote them
$fresh = static function() use ( &$a ): void {
	unset( $a['./nino/elements/cache'] );
};
$active = static function() use ( &$a ): bool {

	$config = (array) \Nino\Filesystem::getFileContent( $a, '/config.php', [] );

	return in_array( '\\Nino\\Modules\\CrmPortal', (array) ( $config['/nino/modules'] ?? [] ), true ) === true;
};

// The portal off, a sentence deleted for good, the portal on
$off = $switch( false );
$fresh();
$before = $have();
$answer = $remove( 'early-06' );
$fresh();
check( 'the portal is switched off by the workbench and its sentences are still there', $off === '200 -' && $active() === false && in_array( 'early-06', $before, true ) === true );
check( 'a sentence deleted for good while the portal is off is on the list of the kernel and gone from the project', $answer === '200 -' && in_array( 'early-06', $kept(), true ) === true && in_array( 'early-06', $have(), true ) === false );
$on = $switch( true );
$fresh();
check( 'the portal switched back on does not bring the sentence back, and every other sentence is there', $on === '200 -' && $active() === true && in_array( 'early-06', $have(), true ) === false && in_array( 'early-06', $kept(), true ) === true
	&& array_values( array_diff( $names, $have() ) ) === [ 'early-06' ] );

// The portal on, a sentence deleted for good, the portal off and on
$answer = $remove( 'early-07' );
$fresh();
check( 'a sentence deleted for good while the portal is on is on the list', $answer === '200 -' && in_array( 'early-07', $kept(), true ) === true && in_array( 'early-07', $have(), true ) === false );
$cycle = [ $switch( false ), $switch( true ) ];
$fresh();
check( 'the portal switched off and on does not bring it back, nor the one deleted while it was off', $cycle === [ '200 -', '200 -' ] && $active() === true && array_intersect( [ 'early-06', 'early-07' ], $have() ) === [] && array_intersect( [ 'early-06', 'early-07' ], $kept() ) === [ 'early-06', 'early-07' ] );

// A sentence made anew under the name, the portal off: off the list, and it stays with its words
$switch( false );
$made = $live( 'elements/save', [ 'type' => 'crm-greetings', 'uri' => 'early-06', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'text' => 'Ein neuer Satz.', 'daytime' => 'early' ] ] );
$fresh();
check( 'a sentence made anew under the name of one deleted, the portal off, is off the list and on the project', $made === '200 -' && in_array( 'early-06', $kept(), true ) === false && in_array( 'early-06', $have(), true ) === true );
$switch( true );
$fresh();
check( 'the portal switched on keeps the words of the sentence made anew, and the other deleted sentence stays away', ( \Nino\Elements::getElement( $a, $type. '/early-06', 'de_DE' )['text'] ?? '' ) === 'Ein neuer Satz.' && in_array( 'early-07', $have(), true ) === false && in_array( 'early-07', $kept(), true ) === true );

// One language deleted only: no entry, and the portal brings the language back
$switch( false );
$one = \Nino\Elements::deleteElement( $a, $type. '/early-08', 'de_DE' );
$fresh();
check( 'a sentence deleted in one language only, the portal off, is not on the list and is still an element of the project', $one === true && in_array( 'early-08', $kept(), true ) === false && in_array( 'early-08', $have(), true ) === true && in_array( 'early-08', $haveDe(), true ) === false );
$switch( true );
$fresh();
check( 'the portal switched on brings that language back to the sentence and writes no entry', in_array( 'early-08', $haveDe(), true ) === true && in_array( 'early-08', $kept(), true ) === false );

// An entry from the time the package wrote the list itself: the form is the one the kernel reads
$stored = \Nino\AppData::stored( $a, \Nino\Elements::REMOVED, [] );
$stored['crm-greetings'] = array_merge( (array) ( $stored['crm-greetings'] ?? [] ), [ 'noon-01' ] );
$a[\Nino\Elements::REMOVED] = $stored;
\Nino\AppData::writeContentData( $a, [ \Nino\Elements::REMOVED ] );
$fresh();
$switch( false );
$left = $remove( 'noon-01' );
$fresh();
$cycle = [ $switch( true ), $switch( false ), $switch( true ) ];
$fresh();
check( 'a sentence that is on the list from before and is deleted for good is on it once, and with the portal switched on, off and on it stays away', $left === '200 -' && $cycle === array_fill( 0, 3, '200 -' ) && in_array( 'noon-01', $have(), true ) === false
	&& array_count_values( $kept() )['noon-01'] === 1 && array_values( array_diff( $names, $have() ) ) === [ 'early-07', 'noon-01' ] );

echo "\n";
ptRemove( $sandbox );
ninoDone( $a );

<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-portal-seed-smoke.php		The sentences of the greeting the install unit of the portal brings: a sentence the owner deleted for good stays deleted when the unit is applied once more, as the four phases of the CRM do, and
 *													what the unit brings is read from its file in one place. Over the real ways - Features::activate(), the delete and the insert of an element - and the list the kernel keeps (Elements::REMOVED).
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

check( 'the names the package reads from the file of its unit are the names of the sentences the unit brings, and the project has every one of them', \Nino\Modules\CrmPortal\Greeting::seeded() !== [] && count( $names ) > 50
	&& array_values( array_diff( \Nino\Modules\CrmPortal\Greeting::seeded(), $names ) ) === [] && array_values( array_diff( $names, \Nino\Modules\CrmPortal\Greeting::seeded() ) ) === [] && $have() === $names && $kept() === [] );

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

echo "\n";
ptRemove( $sandbox );
ninoDone( $a );

<?php
declare(strict_types=1);

/**
 *	Nino features
 *	sysadmin-errors-smoke.php	Contract test for the Errors tab of the Sysadmin feature (Modules\Sysadmin\Errors) and its cell in the state
 *												row of the Dashboard: the tab is one of the panel's tabs and has the right of the panel; its action lists the
 *												entries of the log of the website newest first, each message as text, the kinds told by one rule, an empty log
 *												and a log that a hand wrote; the cell counts the errors of the last day - no warnings - over the two months the
 *												day can touch, is sent only to an account that has the right, leads to the tab, and is not registered where the
 *												kernel has no state row. The clock is the feature's own (./sysadmin/now), never the wall clock. Travels with the
 *												feature and runs against the checkout three levels up, or the one NINO_ROOT names.
 *
 *	Usage: php features/Sysadmin/tests/sysadmin-errors-smoke.php
 *	       NINO_ROOT=../nino php features/Sysadmin/tests/sysadmin-errors-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

$feature = dirname( __DIR__ );

$asks = (string) ( (array) include $feature. '/feature.php' )['nino'];

if( \Nino\Features::satisfies( $asks ) === false ) {
	echo "  --  - this Nino (". \Nino\VERSION. ") is older than the one the feature asks for ($asks): the checks were NOT run\n";
	exit( 0 );
}

$appData = ninoSandbox( 'sysadmin-errors' );
$appData['/nino/install/completed']	= true;
$appData['/nino/dir']								= '';
$appData['/nino/auth/user']					= [];
$appData['/nino/auth/maxtries']			= 3;
$appData['/nino/auth/cooldown']			= 3600;
$appData['/nino/modules']						= [ '\\Nino\\Modules\\Elements' ];
$_SERVER['REMOTE_ADDR']							= '127.0.0.1';
\Nino\AppData::writeContentData( $appData, [ '/nino/modules', '/nino/locales/available', '/nino/locales/native' ] );

check( 'activation succeeds', \Nino\Features::activate( $appData, 'sysadmin' ) === true );

// The clock of the feature: a day and an hour that never move. Local time, as the kernel writes the log
$now		= (int) strtotime( '2026-12-17 12:00:00' );
$hour		= 3600;
$stamp	= static fn( int $time ): string => date( 'Y-m-d H:i:s', $time );
$appData['./sysadmin/now'] = $now;

// The types of the log: what the kernel writes for an exception, an error of php and the three levels that let a request go on
$ERROR			= [ 'type' => E_USER_ERROR ];
$WARNING		= [ 'type' => E_USER_WARNING ];
$NOTICE			= [ 'type' => E_USER_NOTICE ];
$EXCEPTION	= [ 'type' => 'Exception' ];

/** Write the log of a month; an entry is { type, message, file, line } and a time */
$log = static function( string $month, array $entries ) use ( &$appData ): void {
	\Nino\Filesystem::putFileContent( $appData, '/data/logs.'. $month. '.php', array_values( $entries ) );
};

/** An entry of the kernel's form at a time */
$entry = static fn( array $kind, int $time, string $message = 'm', string $file = '/srv/site/_nino/Nino/Thing.php', int $line = 7 ): array => $kind + [ 'message' => $message, 'file' => $file, 'line' => $line, 'date' => date( 'Y-m-d H:i:s', $time ) ];

/** Remove the log of every month */
$wipe = static function() use ( &$appData ): void {
	foreach( glob( \Nino\Filesystem::path( $appData, '/data' ). '/logs.*.php' ) ?: [] as $file )
		unlink( $file );
	clearstatcache();
	unset( $appData['./nino/filesystem/cache'] );
};

$Errors	= \Nino\Modules\Sysadmin\Errors::class;
$Admin	= \Nino\Modules\Sysadmin\Admin::class;
$list		= static function() use ( &$appData, $Errors ): array { return ninoCall( $appData, [ $Errors, 'apiList' ] ); };


// --- The tab ----------------------------------------------------------------------------

echo "Sysadmin Errors - the tab\n";

$panels = \Nino\Admin\Admin::allPanels( $appData );
$tabs		= $panels['sysadmin']['tabs'] ?? [];

check( 'the panel names the tab, which has the right of the panel', $Admin::tabs() === [ $Errors ] && $Errors::perm() === $Admin::perm() );
check( 'the registry makes it a tab of the panel Sysadmin, before the tab of the settings, under the uri the cell leads to', is_array( $tabs ) === true
	&& array_column( $tabs, 'uri' ) === [ $Errors::TAB, 'sysadmin-settings' ] && ( $panels[ $Errors::TAB ]['perm'] ?? null ) === $Admin::MANAGE_PERM );
check( 'its action is named after the tab and is the registry\'s', isset( \Nino\Admin\Admin::actions( $appData )[ $Errors::TAB. '/list' ] ) === true );
check( 'the address of the tab is the one the registry writes for it', \Nino\AdminAddress::of( 'sysadmin', [], $Errors::TAB ) === '#sysadmin/errors' );

$words = [ 'en_US' => (array) include $feature. '/text/en_US.php', 'de_DE' => (array) include $feature. '/text/de_DE.php' ];
check( 'its words are in both languages under the same keys, none empty, the same places to fill in each', array_keys( $words['en_US'] ) === array_keys( $words['de_DE'] )
	&& count( array_filter( array_merge( $words['en_US'], $words['de_DE'] ), static fn( string $text ): bool => trim( $text ) === '' ) ) === 0
	&& count( array_filter( array_keys( $words['en_US'] ), static fn( string $key ): bool => substr_count( $words['en_US'][$key], '%s' ) !== substr_count( $words['de_DE'][$key], '%s' ) ) ) === 0 );

$needed = [ 'nav' => $Errors::nav()[1], 'cell' => '/_admin/sysadmin/errors/cell' ];
check( 'the labels the server hands out - the tab\'s and the cell\'s - are words of the panel', count( array_filter( $needed, static fn( string $key ): bool => ( $words['en_US']['[['. $key. ']]'] ?? '' ) === '' || ( $words['de_DE']['[['. $key. ']]'] ?? '' ) === '' ) ) === 0 );
echo "\n";


// --- Who may read the log ---------------------------------------------------------------

echo "Sysadmin Errors - the right\n";

$wipe();
$log( date( 'Y-m', $now ), [ $entry( $ERROR, $now - $hour ) ] );

check( 'a visitor who is not signed in is turned away, and so is an account without the right of the panel', ( static function() use ( &$appData, $list ): bool {
	$guest = $list();
	ninoUser( $appData, 'plain@example.com', [], 'plain password' );
	$plain = $list();
	return $guest[0] === 401 && $plain[0] === 403 && isset( $guest[1]['entries'] ) === false && isset( $plain[1]['entries'] ) === false;
} )() );
ninoUser( $appData, 'sysonly@example.com', [ $Admin::MANAGE_PERM ], 'sysonly password' );
[ $status, $body ] = $list();
check( 'the right of the panel is the right of the tab', $status === 200 && count( $body['entries'] ) === 1 );
echo "\n";


// --- The list ---------------------------------------------------------------------------

echo "Sysadmin Errors - the list\n";

$wipe();
[ $status, $body ] = $list();
check( 'a website with no log has an empty list', $status === 200 && $body === [ 'entries' => [], 'total' => 0 ] );

$month = date( 'Y-m', $now );
$log( $month, [
	$entry( $ERROR, $now - 5 * $hour, 'first' ),
	$entry( $WARNING, $now - 4 * $hour, 'second' ),
	$entry( $NOTICE, $now - 3 * $hour, 'third' ),
	$entry( $EXCEPTION, $now - 2 * $hour, 'fourth' ),
	$entry( [ 'type' => E_USER_DEPRECATED ], $now - $hour, 'fifth' ),
] );
[ $status, $body ] = $list();
check( 'the entries come newest first - the file is in the order they came in', $status === 200 && array_column( $body['entries'], 'message' ) === [ 'fifth', 'fourth', 'third', 'second', 'first' ] && $body['total'] === 5 );
check( 'each carries its time as the kernel wrote it', array_column( $body['entries'], 'date' ) === array_map( $stamp, [ $now - $hour, $now - 2 * $hour, $now - 3 * $hour, $now - 4 * $hour, $now - 5 * $hour ] ) );
check( 'the kind is the one the report tells: exceptions and php errors are errors, E_USER_WARNING a warning, the other user levels notices', array_column( $body['entries'], 'level' ) === [ 'notice', 'error', 'notice', 'warning', 'error' ]
	&& array_column( $body['entries'], 'level' ) === array_map( static fn( array $kind ): ?string => \Nino\Modules\Sysadmin\Report::level( $kind['type'] ), [ [ 'type' => E_USER_DEPRECATED ], $EXCEPTION, $NOTICE, $WARNING, $ERROR ] ) );
check( 'the place is the file with the line, the directory of the project taken off', ( static function() use ( &$appData, $log, $entry, $ERROR, $now, $month, $list ): bool {
	$root = dirname( \Nino\Filesystem::path( $appData, '/data' ), 2 );
	$log( $month, [ $entry( $ERROR, $now - 60, 'in', $root. '/private/code.php', 12 ), $entry( $ERROR, $now - 120, 'out', '/elsewhere/code.php', 0 ), $entry( $ERROR, $now - 180, 'none', '', 0 ) ] );
	$places = array_column( $list()[1]['entries'], 'place', 'message' );
	return $places === [ 'in' => '/private/code.php:12', 'out' => '/elsewhere/code.php', 'none' => '' ];
} )() );

$log( $month, [ $entry( [ 'type' => E_DEPRECATED ], $now - 60, 'php deprecation' ), $entry( [ 'type' => E_USER_DEPRECATED ], $now - 120, 'user deprecation' ), $entry( $ERROR, $now - 180, 'an error' ), $entry( $WARNING, $now - 240, 'a warning' ) ] );
[ , $body ] = $list();
check( 'a deprecation is a notice in the tab, whichever kind it is', array_column( $body['entries'], 'level', 'message' ) === [ 'php deprecation' => 'notice', 'user deprecation' => 'notice', 'an error' => 'error', 'a warning' => 'warning' ] );
$counted = \Nino\Modules\Sysadmin\Report::log( $appData, $now - 86400, $now );
check( 'the report counts what it counted: one error and one warning of the four, no deprecation among them', $counted['errors'] === 1 && $counted['warnings'] === 1 );

$log( $month, [ $entry( $ERROR, $now - 300, 'came first' ), $entry( $ERROR, $now - 300, 'came second' ), $entry( $ERROR, $now - 400, 'before both' ) ] );
check( 'of two entries of one second the one that came later is shown first', array_column( $list()[1]['entries'], 'message' ) === [ 'came second', 'came first', 'before both' ] );

$script = '<script>alert(1)</script><b>x</b>';
$log( $month, [ $entry( $ERROR, $now - 60, $script ), $entry( $ERROR, $now - 120, str_repeat( 'ä', 5000 ) ) ] );
[ , $body ] = $list();
check( 'a message is sent as it is - the script of the panel sets it as text - and cut at a length', $body['entries'][0]['message'] === $script
	&& mb_strlen( $body['entries'][1]['message'], 'UTF-8' ) === $Errors::MESSAGE_LENGTH );

$log( $month, [
	$entry( $ERROR, $now - 60, 'kept' ),
	'not an entry',
	[ 'type' => E_USER_WARNING, 'message' => 'no date' ],
	[ 'type' => 'no kind', 'message' => 'x', 'date' => $stamp( $now - 90 ) ],
	[ 'type' => E_USER_ERROR, 'message' => [ 'array' ], 'file' => 5, 'line' => 'x', 'date' => $stamp( $now - 120 ) ],
	$entry( $ERROR, $now + $hour, 'later than the clock' ),
] );
[ $status, $body ] = $list();
check( 'what is no entry, has no time or no kind, or is later than the clock is left out, and an entry with odd fields is told without them', $status === 200
	&& array_column( $body['entries'], 'message' ) === [ 'kept', '' ] && $body['entries'][1]['place'] === '' && $body['total'] === 2 );

$log( $month, array_map( static fn( int $at ): array => $entry( $ERROR, $now - $at - 1, 'e'. $at ), range( 0, \Nino\Runtime::MAX_LOG_ENTRIES - 1 ) ) );
$older = date( 'Y-m', mktime( 12, 0, 0, (int) date( 'n', $now ) - 1, 1, (int) date( 'Y', $now ) ) );
$log( $older, [ $entry( $ERROR, $now - 20 * 86400, 'old one' ), $entry( $WARNING, $now - 21 * 86400, 'old two' ) ] );
[ , $body ] = $list();
check( 'at most as many entries as a month\'s log holds are sent, the newest of the months; the total says how many there are', count( $body['entries'] ) === $Errors::LIMIT && $Errors::LIMIT === \Nino\Runtime::MAX_LOG_ENTRIES
	&& $body['entries'][0]['message'] === 'e0' && $body['total'] === \Nino\Runtime::MAX_LOG_ENTRIES + 2 && in_array( 'old one', array_column( $body['entries'], 'message' ), true ) === false );

$log( $month, [ $entry( $ERROR, $now - 3 * $hour, 'this month' ) ] );
[ , $body ] = $list();
check( 'a month before is read, in its place after the newer ones', array_column( $body['entries'], 'message' ) === [ 'this month', 'old one', 'old two' ] );

// The kernel prunes the log files of the months before the first day three months back (\Nino\Runtime::RETENTION_MONTHS, private): the current month and that many before it
// are kept. The tab reads exactly those; the constant is read from the kernel, so that a smaller MONTHS of the feature goes red against it
$kept = (int) ( new \ReflectionClassConstant( \Nino\Runtime::class, 'RETENTION_MONTHS' ) )->getValue();
$monthBack = static fn( int $back ): string => date( 'Y-m', mktime( 12, 0, 0, (int) date( 'n', $now ) - $back, 1, (int) date( 'Y', $now ) ) );
$log( $monthBack( $kept ), [ $entry( $ERROR, $now - 80 * 86400, 'oldest kept' ) ] );
$log( $monthBack( $kept + 1 ), [ $entry( $ERROR, $now - 110 * 86400, 'too old' ) ] );
$messages = array_column( $list()[1]['entries'], 'message' );
check( 'the oldest month the kernel keeps is read, the month before it is not', $Errors::MONTHS === $kept + 1 && in_array( 'oldest kept', $messages, true ) === true && in_array( 'too old', $messages, true ) === false );
echo "\n";
echo "\n";


// --- The cell ---------------------------------------------------------------------------

echo "Sysadmin Errors - the cell of the Dashboard\n";

$hook = defined( '\\Nino\\Modules\\Dashboard\\Admin::STATE' ) === true;

// Registered where the kernel has the state row, and nowhere else: the feature is initialised the way a request does it
$before = $hook === true ? count( \Nino\Callbacks::registered( $appData, \Nino\Modules\Dashboard\Admin::STATE ) ) : 0;
\Nino\Modules\Sysadmin::init( $appData );
$after = $hook === true ? count( \Nino\Callbacks::registered( $appData, \Nino\Modules\Dashboard\Admin::STATE ) ) : count( \Nino\Callbacks::registered( $appData, '/nino/admin/dashboard/state' ) );

check( 'the callback of the state row is registered exactly where the kernel has the row', $after - $before === ( $hook === true ? 1 : 0 ) && ( $hook === true || $after === 0 ) );

if( $hook === false )
	echo "  --  - this Nino has no state row in its Dashboard: the cell was NOT run\n";
else {

	$summary = static function() use ( &$appData ): array { return ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'dashboard/summary' ); };
	$cell		 = static function() use ( $summary ): ?array {
		[ $status, $body ] = $summary();
		return $status === 200 ? ( array_column( $body['state'] ?? [], null, 'key' )[ \Nino\Modules\Sysadmin\Errors::CELL ] ?? null ) : null;
	};

	ninoUser( $appData, 'sysonly@example.com', [ $Admin::MANAGE_PERM ], 'sysonly password' );

	$wipe();
	$cellOf = static function( array $entries, array $before = [] ) use ( $log, $month, $cell, $now ): ?array {
		$log( $month, $entries );
		if( $before !== [] )
			$log( date( 'Y-m', $now - 86400 ), $before );
		return $cell();
	};

	$none = $cell();
	check( 'no log is no error: the cell is calm', $none !== null && $none['value'] === '0' && $none['state'] === 'ok' );
	check( 'it says its word and leads to the tab', $none['label'] === '/_admin/sysadmin/errors/cell' && $none['address'] === \Nino\AdminAddress::of( 'sysadmin', [], $Errors::TAB ) && isset( $none['perm'] ) === false );

	$only = $cellOf( array_map( static fn( int $at ): array => $entry( $WARNING, $now - $at * 60 ), range( 1, 40 ) ) );
	check( 'forty warnings of a fresh installation are no error: the cell stays calm', $only['value'] === '0' && $only['state'] === 'ok' );

	$three = $cellOf( [ $entry( $ERROR, $now - 3600 ), $entry( $EXCEPTION, $now - 7200 ), $entry( $ERROR, $now - 10 ), $entry( $WARNING, $now - 60 ), $entry( $NOTICE, $now - 60 ) ] );
	check( 'the errors of the last day are counted - exceptions among them, warnings and notices not - and the cell asks for attention', $three['value'] === '3' && $three['state'] === 'warn' );
	check( 'a cell that asks and a cell that is calm do not say the same', $three['value'] !== $none['value'] && $three['state'] !== $none['state'] );

	$one = $cellOf( [ $entry( $ERROR, $now - 3600 ) ] );
	check( 'a single error already asks for attention', $one['value'] === '1' && $one['state'] === 'warn' );

	// A deprecation of php is a notice: the kind of the tab, no error for the cell
	$deprecations = [ $entry( [ 'type' => E_DEPRECATED ], $now - 60 ), $entry( [ 'type' => E_USER_DEPRECATED ], $now - 120 ) ];
	$deprecated = $cellOf( $deprecations );
	check( 'deprecations are no errors: the cell stays calm', $deprecated['value'] === '0' && $deprecated['state'] === 'ok' );
	check( 'an error beside them is the only one that counts', $cellOf( array_merge( $deprecations, [ $entry( $ERROR, $now - 30 ) ] ) )['value'] === '1' );

	check( 'an error from 25 hours ago does not count, one from 23 hours does', $cellOf( [ $entry( $ERROR, $now - 25 * $hour ) ] )['value'] === '0' && $cellOf( [ $entry( $ERROR, $now - 23 * $hour ) ] )['value'] === '1' );
	check( 'an error that happens after the clock is no error yet', $cellOf( [ $entry( $ERROR, $now + $hour ) ] )['value'] === '0' );

	// The day reaches into the month before: a clock just after midnight of the first
	$first = (int) strtotime( '2026-12-01 03:00:00' );
	$appData['./sysadmin/now'] = $first;
	$wipe();
	$log( '2026-11', [ $entry( $ERROR, $first - 2 * $hour, 'november, within the day' ), $entry( $ERROR, $first - 30 * $hour, 'november, too long ago' ), $entry( $WARNING, $first - $hour ) ] );
	$log( '2026-12', [ $entry( $ERROR, $first - 60, 'december' ) ] );
	check( 'an error of the month before that the day still reaches counts, one it does not reach does not', $cell()['value'] === '2' );
	$wipe();
	$log( '2026-11', [ $entry( $ERROR, $first - 2 * $hour ) ] );
	check( '...also where this month has no log yet', $cell()['value'] === '1' );
	$appData['./sysadmin/now'] = $now;

	// What it reads: this month's file and the one the day began in, and no other
	$wipe();
	$log( '2026-09', [ $entry( $ERROR, $now - 60 ) ] );
	$log( '2026-10', [ $entry( $ERROR, $now - 60 ) ] );
	check( 'only the months the last day touches are read', $cell()['value'] === '0' );

	// Who is sent the cell: the kernel asks for the right as well, after the callback has answered - the callback does not read the log for an account without it
	ninoUser( $appData, 'plain3@example.com', [], 'plain3 password' );
	$log( $month, [ $entry( $ERROR, $now - 60 ) ] );
	$handed = [];
	check( 'the callback answers no cell for an account without the right', $Errors::callbackState( $appData, $handed ) === [] );
	ninoUser( $appData, 'sysonly@example.com', [ $Admin::MANAGE_PERM ], 'sysonly password' );
	check( '...and the cell for one that has it', array_keys( $Errors::callbackState( $appData, $handed ) ) === [ $Errors::CELL ] );

	$wipe();
	$log( $month, [ $entry( $ERROR, $now - 60 ) ] );
	ninoUser( $appData, 'plain2@example.com', [], 'plain2 password' );
	[ $status, $body ] = $summary();
	check( 'an account without the right of the panel is sent no cell', $status === 200 && in_array( $Errors::CELL, array_column( $body['state'] ?? [], 'key' ), true ) === false );
	ninoUser( $appData, 'sysonly@example.com', [ $Admin::MANAGE_PERM ], 'sysonly password' );
	check( 'an account with it is, and only the one', $cell() !== null && $cell()['value'] === '1' );
	ninoUser( $appData, 'admin@example.com' );
	[ , $body ] = $summary();
	check( 'an account that holds every right is sent it among the kernel\'s cells, after them', ( $body['state'] ?? [] ) !== [] && end( $body['state'] )['key'] === $Errors::CELL && count( $body['state'] ) > 1 );
}
echo "\n";

ninoDone( $appData );

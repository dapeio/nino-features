<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-exercises-calendar-smoke.php		The calendar view of the page of the exercises in the REAL portal, over real requests (\Nino\request()), with the clock of the portal set (never the wall clock): the address (show, from, day - what is none is the
 *																			default: a week from today, today chosen), the overview as a week, a month and a list - February 2028 with its 29th, a month of six rows, the turn of the year, the nights the clock is put forward and back in
 *																			Europe/Berlin (a weekly assignment stays on its weekday), the minute before and after midnight of the zone of the site -, the exercises of the chosen day (an assignment with no day on every day, one that is
 *																			due once on that day, daily with a number of times, endless), the mark of a day (past and future, a day with no occurrence, a permanent assignment, yesterday's mark that does not make today done, an
 *																			assignment with no day that is done on every day, the turn of a plan from the list to the calendar and back with every mark where it was), the sign of a day that is done, the post with a day in the order of
 *																			its questions (a visitor, a member of no client, the account of another client and a step of the gate give one answer), the number of statements for a plan of two assignments and for two hundred that never
 *																			end, and the states: no plan, nothing on a day, a type that cannot be read. It travels with the feature and runs against the checkout three levels up, or the one NINO_ROOT names.
 *
 *	Usage: php features/CrmExercises/tests/crm-exercises-calendar-smoke.php
 *	       NINO_ROOT=../nino php features/CrmExercises/tests/crm-exercises-calendar-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/portal-helpers.php';

$features = sys_get_temp_dir(). '/nino-crm-exercises-calendar-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Crm', 'Files', 'CrmPortal', 'CrmExercises' ] as $name )
	peCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-exercises-calendar-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

/**	The words that ship - of the feature, of the features beside it and of the kernel - as the text files have them: what a page says is held against them, and no wording is spelled out in this suite.
	shippedWord() is the text of a key with its placeholders filled - a key without a text ends the run -, shippedPiece() the longest run of it between
	its placeholders and the characters a page writes as entities: what a page shows of it whatever is put in	*/
function shippedWord( string $key, array $with = [], string $locale = 'de_DE' ): string {

	static $words = [];

	if( isset( $words[$locale] ) === false ) {

		// The files of the feature itself first, then those of the features beside it and of the kernel: a key the feature has is never read from another
		$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
		$words[$locale] = [];

		foreach( [ dirname( __DIR__ ). '/', dirname( __DIR__, 2 ). '/*/', $root. '/_admin/', $root. '/_admin/Nino/Modules/*/', $root. '/_nino/Nino/Modules/*/' ] as $base )
			foreach( [ 'install/text', 'text', 'Surface/text' ] as $dir )
				foreach( glob( $base. $dir. '/'. $locale. '.php' ) ?: [] as $file )
					$words[$locale] += (array) include $file;
	}

	$said = $words[$locale]['[['. $key. ']]'] ?? $words[$locale][$key] ?? null;

	if( is_string( $said ) === false || trim( $said ) === '' )
		throw new \RuntimeException( 'no text for '. $key. ' in '. $locale );

	return strtr( $said, $with );
}

function shippedPiece( string $key, string $locale = 'de_DE' ): string {

	// A page writes & < > " and ' as entities: a run of the text ends at them as it ends at a placeholder
	$parts = preg_split( '~\{[a-z-]+\}|%[sdn]|[&<>"\']~', shippedWord( $key, [], $locale ) ) ?: [ '' ];
	usort( $parts, static fn( string $a, string $b ): int => strlen( $b ) <=> strlen( $a ) );

	if( trim( $parts[0] ) === '' )
		throw new \RuntimeException( 'no run of text in '. $key. ' in '. $locale );

	return trim( $parts[0] );
}

/**	A word of the portal of the exercises, as shippedWord() has it	*/
function pcWord( string $name, array $with = [], string $locale = 'de_DE' ): string {

	return shippedWord( '/feature/crm-exercises/portal/'. $name, $with, $locale );
}

date_default_timezone_set( 'UTC' );

register_shutdown_function( static function() use ( $features ): void {

	foreach( (array) ( $GLOBALS['peSandboxes'] ?? [] ) as $folder )
		peRemove( (string) $folder );

	peRemove( $features );
} );

$GLOBALS['peMails'] = [];
$GLOBALS['peSet'] = [ '/nino/mail/cap' => 1000000 ];

const PC_WILD = '[x] [[y]] <i>z</i> {w} {{v}}';

/**
 *	The hook of a request that sets the clock of the portal and the zone of the site: what "today" is
 *
 *	@param		string		$utc					The moment, in UTC
 *	@param		string		$zone
 *
 *	@return 	callable
 */
function pcAt( string $utc, string $zone = 'Europe/Berlin' ): callable {

	return static function( array &$a ) use ( $utc, $zone ): void {

		$a[\Nino\Modules\CrmPortal\Greeting::CLOCK] = ( new \DateTimeImmutable( $utc, new \DateTimeZone( 'UTC' ) ) )->getTimestamp();
		\Nino\Callbacks::registerCallback( $a, \Nino\Modules\CrmPortal\Greeting::ZONE, static function( array &$a, array &$ask ) use ( $zone ): void {
			$ask['zone'] = $zone;
		} );
	};
}

/**
 *	The view of a plan, turned by the owner
 *
 *	@return 	bool
 */
function pcView( string $where, array $owner, int $client, string $view ): bool {

	$plan = peBody( $where, $owner, 'crm-exercises/plan', [ 'client' => $client ] );

	return ( peBody( $where, $owner, 'crm-exercises/plan-save', [ 'client' => $client, 'was' => (string) ( $plan['plan']['changed'] ?? '' ), 'view' => $view, 'text' => (string) ( $plan['plan']['text'] ?? '' ) ] )['plan']['view'] ?? '' ) === $view;
}

/**
 *	The days of the overview of a page: for each day its date, its address (the query), its count, whether it says that all is done, whether it is marked as today and as the chosen day, and its classes
 *
 *	@param		array 		$r						As peServe() answers
 *
 *	@return 	array
 */
function pcDays( array $r ): array {

	preg_match_all( '~<(?:li|td) class="crm-ex__day([^"]*)">\s*<(a|span) class="crm-ex__day-link[^"]*"( href="([^"]*)")?( aria-current="date")?[^>]*>(.*?)</\2>\s*</(?:li|td)>~s', (string) $r[2], $found, PREG_SET_ORDER );
	$days = [];

	foreach( $found as $one ) {

		parse_str( html_entity_decode( (string) parse_url( html_entity_decode( $one[4] ), PHP_URL_QUERY ) ), $query );
		preg_match( '~crm-ex__sr"[^>]*>([^<]*)<~', $one[6], $said );
		preg_match( '~crm-ex__day-sum">([0-9]+)<~', $one[6], $count );
		$date = (string) ( $query['day'] ?? '' );

		if( $date === '' && preg_match( '~, ([0-9.]+|[0-9/]+)~', (string) ( $said[1] ?? '' ), $guess ) === 1 )
			$date = $guess[1];

		$days[] = [ 'day' => $date, 'href' => html_entity_decode( $one[4] ), 'count' => (int) ( $count[1] ?? 0 ), 'done' => preg_match( '~<span class="crm-ex__day-done"[^>]*>~', $one[6], $sign ) === 1 && str_contains( $sign[0], ' hidden' ) === false, 'today' => str_contains( $one[6], 'crm-ex__today' ), 'current' => $one[5] !== '', 'link' => $one[2] === 'a', 'class' => trim( $one[1] ), 'said' => (string) ( $said[1] ?? '' ) ];
	}

	return $days;
}

/**
 *	The list of the days of an overview, as the dates only
 */
function pcDates( array $r ): array {

	return array_column( pcDays( $r ), 'day' );
}

/**
 *	The cards of the day below the overview: [ id of the assignment, title, done ]
 */
function pcCards( array $r ): array {

	preg_match_all( '~<article class="crm-ex__card crm-card([^"]*)" id="exercise-([0-9]+)".*?<h[2-5] class="crm-ex__title"[^>]*>(.*?)</h[2-5]>~s', (string) $r[2], $found, PREG_SET_ORDER );

	return array_map( static fn( array $one ): array => [ (int) $one[2], $one[3], str_contains( $one[1], 'crm-ex__card--done' ) ], $found );
}

/**
 *	The card of one assignment on a page
 */
function pcCard( array $r, int $id ): string {

	return preg_match( '~<article class="crm-ex__card[^"]*" id="exercise-'. $id. '".*?</article>~s', (string) $r[2], $found ) === 1 ? $found[0] : '';
}

/**
 *	The fields of the form of a card: name => value, token left out
 */
function pcForm( string $card ): array {

	preg_match_all( '~<input type="hidden" name="([a-z_]+)" value="([^"]*)">~', $card, $found, PREG_SET_ORDER );
	$fields = [];

	foreach( $found as $one )
		if( $one[1] !== '_csrf' )
			$fields[$one[1]] = html_entity_decode( $one[2] );

	return $fields;
}

$world = static function( string $name ): array {

	[ $where ] = peWorld( $name, [ 'basis', 'members', 'crm', 'files', 'crm-portal', 'crm-exercises' ] );
	$owner = peOwner( $where );
	$clients = [];

	foreach( [ 'ada' => 'Ada Example', 'bob' => 'Bob Beispiel', 'dan' => 'Dan Dates', 'cleo' => 'Cleo Plan' ] as $who => $title )
		$clients[$who] = peClient( $where, $owner, $title );

	foreach( [ [ '00002', 'Scales' ], [ '2', 'Arpeggios' ], [ '00003', 'Metronome' ], [ '00005', 'Rhythm' ], [ '00006', 'Warm up' ], [ '00007', 'Chords '. PC_WILD ] ] as [ $uri, $title ] )
		peExercise( $where, $owner, $uri, $title, 'About '. $title );

	$accounts = [];

	foreach( [ 'ann' => 'ada', 'ann2' => 'ada', 'bob' => 'bob', 'dan' => 'dan', 'cleo' => 'cleo' ] as $who => $client ) {
		$accounts[$who] = peMember( $where, $who, strtolower( (string) $clients[$client]['number'] ) );
		$id = (int) $clients[$client]['id'];
		peTx( $where, static fn( array &$a ): bool => \Nino\Modules\CrmPortal\Accounts::link( $a, $id, (string) $accounts[$who]['id'] ) );
	}

	$accounts['eve'] = peMember( $where, 'eve', strtolower( (string) $clients['ada']['number'] ) );

	return [ $where, $owner, $accounts, array_map( static fn( array $client ): int => (int) $client['id'], $clients ) ];
};

/**	The plan of Ada, in the order that the pins name: an assignment with no day (Scales), one due once on 2026-12-18 (Arpeggios), a daily one with three times from 2026-12-16 (Rhythm), a daily one without end from 2026-12-01 (Warm up), a weekly one twice from 2026-12-14 (Chords), a permanent one with no day (Metronome) and a permanent one due once on 2026-12-17	*/
$plan = static function( string $where, array $owner, int $client ): array {

	$ids = pePlan( $where, $owner, $client, [
		[ '00002', [ 'text' => 'Slowly' ] ],
		[ '2', [ 'day' => '2026-12-18' ] ],
		[ '00005', [ 'day' => '2026-12-16', 'rhythm' => 'daily', 'times' => 3 ] ],
		[ '00006', [ 'day' => '2026-12-01', 'rhythm' => 'daily', 'times' => 0 ] ],
		[ '00007', [ 'day' => '2026-12-14', 'rhythm' => 'weekly', 'times' => 2 ] ],
		[ '00003', [ 'mode' => 'permanent' ] ],
		[ '00003', [ 'mode' => 'permanent', 'day' => '2026-12-17' ] ],
	] );

	return [ 'scales' => $ids[0], 'arp' => $ids[1], 'rhythm' => $ids[2], 'warm' => $ids[3], 'chords' => $ids[4], 'metro' => $ids[5], 'metro17' => $ids[6] ];
};

echo "The world\n";

[ $where, $owner, $acc, $ids ] = $world( 'pc-main' );
$item = $plan( $where, $owner, $ids['ada'] );
$planBob = pePlan( $where, $owner, $ids['bob'], [ [ '00002', [] ], [ '2', [ 'day' => '2026-12-16' ] ] ] );
pcView( $where, $owner, $ids['bob'], 'calendar' );
check( 'the world starts with no warning or notice of PHP, and the accounts are signed in', ninoWarnings() === [] && $acc['ann']['session'] !== [] && $acc['ann2']['session'] !== [] && $acc['bob']['session'] !== [] && $acc['eve']['session'] !== [] && count( array_filter( $item ) ) === 7 );

/**	A page of the portal for an account ('' for a visitor), with the clock at a moment	*/
$get = static function( string $who, string $uri, string $utc = '2026-12-16 10:00:00', array $o = [] ) use ( &$where, &$acc ): array {

	$session = $who === '' ? [] : $acc[$who]['session'];

	return peServe( $where, $session, $uri, 'GET', [], $o + [ 'hook' => pcAt( $utc ) ] );
};
$post = static function( string $who, array $fields, array $o = [] ) use ( &$where, &$acc ): array {

	$session = $who === '' ? [] : $acc[$who]['session'];

	return peServe( $where, $session, '/.crm/exercises/done', 'POST', $fields, $o );
};
$marks = static function() use ( &$where, &$acc ): array {

	$names = [];

	foreach( [ 'ann', 'ann2', 'bob', 'dan' ] as $who )
		$names[(string) $acc[$who]['id']] = $who;

	$rows = array_map( static fn( array $row ): array => [ (int) $row['item'], $names[(string) $row['member_id']] ?? '?', (string) $row['day'] ], peRows( $where, 'SELECT item, member_id, day FROM exercise_done' ) );
	usort( $rows, static fn( array $a, array $b ): int => [ $a[0], $a[1], $a[2] ] <=> [ $b[0], $b[1], $b[2] ] );

	return $rows;
};
$locate = static fn( array $r ): string => (string) ( $r[1]['Location'] ?? '' );
$ada = static fn( string $kind = '' ): array => array_map( static fn( array $row ): array => [ $row['kind'], $row['ref'], $row['by'], (array) json_decode( (string) $row['data'], true ) ], peRows( $where, 'SELECT kind, ref, "by", data FROM logbook WHERE client_id = :c AND source = \'crm-exercises\' AND kind LIKE :k ORDER BY id', [ 'c' => $ids['ada'], 'k' => $kind === '' ? 'exercise-%' : $kind ] ) );
$main = static fn( array $r ): string => preg_match( '~<main.*</main>~s', (string) $r[2], $found ) === 1 ? $found[0] : '';

echo "A plan whose view is the list is the list page\n";

$list = $get( 'ann', '/portal/exercises' );
check( 'a plan with the view list is drawn as the list: no overview, no calendar, whatever the address says', $list[0] === 200 && str_contains( (string) $list[2], 'crm-ex__layout' ) && str_contains( (string) $list[2], 'crm-ex--calendar' ) === false && str_contains( (string) $get( 'ann', '/portal/exercises?show=month&from=2026-12-05&day=2026-12-07' )[2], 'crm-ex__month' ) === false );

check( 'the owner turns the plan to the calendar', pcView( $where, $owner, $ids['ada'], 'calendar' ) === true );

echo "The address\n";

// 2026-12-16 is a Wednesday; Europe/Berlin is UTC+1 in December
$page = $get( 'ann', '/portal/exercises' );
$days = pcDays( $page );
check( 'a page with no address is a week from today with today chosen: seven days from the 16th, the 16th marked as today and as the chosen day - and as nothing else', $page[0] === 200 && pcDates( $page ) === [ '2026-12-16', '2026-12-17', '2026-12-18', '2026-12-19', '2026-12-20', '2026-12-21', '2026-12-22' ]
	&& array_column( array_filter( $days, static fn( array $day ): bool => $day['today'] ), 'day' ) === [ '2026-12-16' ] && array_column( array_filter( $days, static fn( array $day ): bool => $day['current'] ), 'day' ) === [ '2026-12-16' ] && str_contains( (string) $page[2], 'crm-ex--calendar' ) );
$sames = [];

foreach( [ 'show' => '?show=year', 'show as a list' => '?show[]=month', 'from' => '?from=2026-02-30', 'from with a space' => '?from=2026-12-01%20', 'from a year before the plans' => '?from=1999-12-31', 'from after them' => '?from=2101-01-01', 'from a word' => '?from=today', 'day' => '?day=2026-13-01', 'day short' => '?day=2026-1-5', 'day a list' => '?day[]=2026-12-20', 'all three' => '?show=&from=x&day=y', 'show in capitals' => '?show=WEEK' ] as $label => $query )
	$sames[$label] = pcDates( $get( 'ann', '/portal/exercises'. $query ) ) === pcDates( $page ) && array_column( array_filter( pcDays( $get( 'ann', '/portal/exercises'. $query ) ), static fn( array $day ): bool => $day['current'] ), 'day' ) === [ '2026-12-16' ];

check( 'a show, from or day that is none is the default - a week from today, today chosen - and says nothing of what it was: '. implode( ', ', array_keys( $sames ) ), array_filter( $sames, static fn( bool $same ): bool => $same === false ) === [] );
$chosen = $get( 'ann', '/portal/exercises?show=week&from=2026-12-14&day=2026-12-18' );
check( 'a week from the 14th with the 18th chosen shows those seven days, marks the 18th as the chosen day and the 16th as today, and heads the day below with it', pcDates( $chosen ) === [ '2026-12-14', '2026-12-15', '2026-12-16', '2026-12-17', '2026-12-18', '2026-12-19', '2026-12-20' ]
	&& array_column( array_filter( pcDays( $chosen ), static fn( array $day ): bool => $day['current'] ), 'day' ) === [ '2026-12-18' ] && array_column( array_filter( pcDays( $chosen ), static fn( array $day ): bool => $day['today'] ), 'day' ) === [ '2026-12-16' ] && str_contains( (string) $chosen[2], '<span>'. pcWord( 'weekday-5' ). ', 18.12.2026</span>' ) );
$english = $get( 'ann', '/portal/exercises?show=week&from=2026-12-14&day=2026-12-18', '2026-12-16 10:00:00', [ 'locale' => 'en_US' ] );
check( 'in English the days are written the American way with English words, and no key of a text is left', str_contains( (string) $english[2], '<span>'. pcWord( 'weekday-5', [], 'en_US' ). ', 12/18/2026</span>' ) && str_contains( (string) $english[2], pcWord( 'weekday-1', [], 'en_US' ). ', 12/14/2026' ) && pcWord( 'weekday-5', [], 'en_US' ) !== pcWord( 'weekday-5' ) && preg_match( '~\[\[|/feature/crm-exercises/~', $main( $english ) ) === 0 );

echo "The overview: week, month, list\n";

$week = $get( 'ann', '/portal/exercises?show=week&from=2026-12-16&day=2026-12-16' );
$byDay = static function( array $r ): array {

	$by = [];

	foreach( pcDays( $r ) as $day )
		$by[$day['day']] = $day;

	return $by;
};
$w = $byDay( $week );
// Scales (no day) and Metronome (permanent, no day) on every day; Arpeggios on the 18th; Rhythm (daily x3) on the 16th, 17th, 18th; Warm up (daily, endless) every day; Chords (weekly x2) on the 14th and 21st; Metronome-17 on the 17th
check( 'each day of the week says how many exercises are due on it: the ones with no day on every day, the one of the day, the daily ones for as many days as they have, the weekly one on its weekday',
	array_map( static fn( array $day ): int => $day['count'], $w ) === [ '2026-12-16' => 4, '2026-12-17' => 5, '2026-12-18' => 5, '2026-12-19' => 3, '2026-12-20' => 3, '2026-12-21' => 4, '2026-12-22' => 3 ] );
check( 'each day is a link to itself that keeps the view and the first day, and leads to the exercises of the day; the day says its weekday, its date and its count for a screen reader', $w['2026-12-17']['href'] === '/portal/exercises?show=week&from=2026-12-16&day=2026-12-17#exercises-day' && $w['2026-12-17']['said'] === pcWord( 'weekday-4' ). ', 17.12.2026, '. pcWord( 'count-many', [ '{count}' => '5' ] ) && $w['2026-12-16']['said'] === pcWord( 'weekday-3' ). ', 16.12.2026, '. pcWord( 'count-many', [ '{count}' => '4' ] ). ', '. pcWord( 'today' ) );
check( 'the bar names the week, has back, today and forward as links that move the first day and the chosen day by seven days, and the switch has three links of which the one that is on is current', str_contains( (string) $week[2], '<p class="crm-ex__period">16.12.2026 – 22.12.2026</p>' )
	&& str_contains( (string) $week[2], 'href="/portal/exercises?show=week&amp;from=2026-12-09&amp;day=2026-12-09"' ) && str_contains( (string) $week[2], 'href="/portal/exercises?show=week&amp;from=2026-12-23&amp;day=2026-12-23"' ) && str_contains( (string) $week[2], 'href="/portal/exercises?show=week&amp;from=2026-12-16&amp;day=2026-12-16"' )
	&& preg_match( '~<a class="crm-ex__switch-link" href="/portal/exercises\\?show=week&amp;from=2026-12-16&amp;day=2026-12-16" aria-current="true">'. preg_quote( shippedWord( '/feature/crm-exercises/portal/show-week' ), '~' ). '</a>~', (string) $week[2] ) === 1 && str_contains( (string) $week[2], '>'. shippedWord( '/feature/crm-exercises/portal/show-month' ). '</a>' ) && str_contains( (string) $week[2], '>'. shippedWord( '/feature/crm-exercises/portal/show-list' ). '</a>' )
	&& substr_count( (string) $week[2], 'crm-ex__switch-link" href="/portal/exercises?show=week&amp;from=2026-12-16&amp;day=2026-12-16" aria-current="true"' ) === 1 && preg_match_all( '~crm-ex__switch-link" href="[^"]*" aria-current="true"~', (string) $week[2] ) === 1 );

$month = $get( 'ann', '/portal/exercises?show=month&from=2026-12-10&day=2026-12-10' );
$m = pcDays( $month );
check( 'a month is the calendar month of from as a grid of whole weeks: December 2026 from Monday the 30th of November to Sunday the 3rd of January - five rows, the days of the neighbours dimmed and links as well', count( $m ) === 35 && $m[0]['day'] === '2026-11-30' && $m[34]['day'] === '2027-01-03' && array_sum( array_map( static fn( array $day ): int => str_contains( $day['class'], 'crm-ex__day--outside' ) ? 1 : 0, $m ) ) === 4
	&& array_filter( $m, static fn( array $day ): bool => $day['link'] === false ) === [] && substr_count( (string) $month[2], '<tr>' ) === 6 && substr_count( (string) $month[2], '<th scope="col"' ) === 7 && str_contains( (string) $month[2], '<p class="crm-ex__period">'. pcWord( 'month-12' ). ' 2026</p>' ) );
$m1 = $byDay( $month );
check( 'the grid says what the week does for the days it has in common, and a day of the month before counts as well: the 30th of November has the ones with no day and the endless daily one does not start before December', $m1['2026-12-16']['count'] === 4 && $m1['2026-11-30']['count'] === 2 && $m1['2026-12-01']['count'] === 3 && $m1['2027-01-03']['count'] === 3 );
check( 'back leads to the first of November, forward to the first of January (the turn of the year), today to today in the same view, and the switch to a week keeps the first day and the chosen day', str_contains( (string) $month[2], 'href="/portal/exercises?show=month&amp;from=2026-11-01&amp;day=2026-11-01"' ) && str_contains( (string) $month[2], 'href="/portal/exercises?show=month&amp;from=2027-01-01&amp;day=2027-01-01"' )
	&& str_contains( (string) $month[2], 'href="/portal/exercises?show=month&amp;from=2026-12-16&amp;day=2026-12-16"' ) && str_contains( (string) $month[2], 'href="/portal/exercises?show=week&amp;from=2026-12-10&amp;day=2026-12-10"' ) );
$january = $get( 'ann', '/portal/exercises?show=month&from=2027-01-15&day=2027-01-15' );
check( 'January 2027 goes back to December 2026 and forward to February; its grid starts on the 28th of December', str_contains( (string) $january[2], 'from=2026-12-01&amp;day=2026-12-01' ) && str_contains( (string) $january[2], 'from=2027-02-01&amp;day=2027-02-01' ) && pcDates( $january )[0] === '2026-12-28' && str_contains( (string) $january[2], pcWord( 'month-1' ). ' 2027' ) );
$leap = $get( 'ann', '/portal/exercises?show=month&from=2028-02-10&day=2028-02-29' );
$l = pcDays( $leap );
check( 'February 2028 has its 29th: the grid is five rows from Monday the 31st of January to Sunday the 5th of March, the 29th is a day of the month and the chosen one', count( $l ) === 35 && $l[0]['day'] === '2028-01-31' && $l[34]['day'] === '2028-03-05' && in_array( '2028-02-29', array_column( $l, 'day' ), true ) === true && array_column( array_filter( $l, static fn( array $day ): bool => $day['current'] ), 'day' ) === [ '2028-02-29' ]
	&& str_contains( (string) $get( 'ann', '/portal/exercises?show=month&from=2027-02-10' )[2], 'class="crm-ex__period">'. pcWord( 'month-2' ). ' 2027' ) && count( pcDays( $get( 'ann', '/portal/exercises?show=month&from=2027-02-10' ) ) ) === 28 && str_contains( (string) $leap[2], pcWord( 'weekday-2' ). ', 29.02.2028' ) );
$six = $get( 'ann', '/portal/exercises?show=month&from=2026-08-10&day=2026-08-10' );
check( 'a month of six rows has them: August 2026 starts on a Saturday and the grid is 42 days from the 27th of July to the 6th of September', count( pcDays( $six ) ) === 42 && pcDates( $six )[0] === '2026-07-27' && pcDates( $six )[41] === '2026-09-06' && substr_count( (string) $six[2], '<tr>' ) === 7 );
$short = $get( 'ann', '/portal/exercises?show=month&from=2027-02-10&day=2027-02-10' );
check( 'February 2027 begins on a Monday and ends on a Sunday: four rows of the days of the month alone, none dimmed', count( pcDays( $short ) ) === 28 && substr_count( (string) $short[2], 'crm-ex__day--outside' ) === 0 && substr_count( (string) $short[2], '<tr>' ) === 5 );

$daysList = $get( 'ann', '/portal/exercises?show=list&from=2026-12-10&day=2026-12-10' );
$dl = pcDays( $daysList );
check( 'the list is the days of the calendar month that have an exercise, one line each in order - every day of December here, since two assignments have no day - with the words for the count', count( $dl ) === 31 && $dl[0]['day'] === '2026-12-01' && $dl[30]['day'] === '2026-12-31' && str_contains( (string) $daysList[2], 'crm-ex__days' ) && $dl[15]['said'] === pcWord( 'weekday-3' ). ', 16.12.2026, '. pcWord( 'count-many', [ '{count}' => '4' ] ). ', '. pcWord( 'today' ) && str_contains( (string) $daysList[2], '<span class="crm-ex__day-sum">4</span><span class="crm-ex__day-unit">'. shippedWord( '/feature/crm-exercises/portal/unit-many' ). '</span>' ) );

echo "The exercises of the chosen day\n";

$day16 = $get( 'ann', '/portal/exercises?show=week&from=2026-12-16&day=2026-12-16' );
$titles = static fn( array $r ): array => array_map( static fn( array $card ): string => $card[1], pcCards( $r ) );
check( 'the 16th has what has no day, the daily ones that run on it and nothing of the days before or after - in the order of the plan, each as a card with its mark - and the permanent one with no day, whose card has no form', $titles( $day16 ) === [ 'Scales', 'Rhythm', 'Warm up', 'Metronome' ] && substr_count( (string) $day16[2], '<form class="crm-ex__form"' ) === 3 );
check( 'the 18th: the one that is due once on it, the daily one for its third day', $titles( $get( 'ann', '/portal/exercises?day=2026-12-18&from=2026-12-16&show=week' ) ) === [ 'Scales', 'Arpeggios', 'Rhythm', 'Warm up', 'Metronome' ] );
check( 'the 19th: the daily one that has run its three times is gone, the endless one is there', $titles( $get( 'ann', '/portal/exercises?day=2026-12-19&from=2026-12-16&show=week' ) ) === [ 'Scales', 'Warm up', 'Metronome' ] );
check( 'the 17th has the permanent one that is due on it, with no form and no mark; the 14th and the 21st have the weekly one, the 22nd and the 28th (its third) do not', $titles( $get( 'ann', '/portal/exercises?day=2026-12-17' ) ) === [ 'Scales', 'Rhythm', 'Warm up', 'Metronome', 'Metronome' ]
	&& in_array( 'Chords '. str_replace( [ '[', '<', '>' ], [ '&#91;', '&lt;', '&gt;' ], PC_WILD ), $titles( $get( 'ann', '/portal/exercises?day=2026-12-14' ) ), true ) === true && in_array( 'Chords '. str_replace( [ '[', '<', '>' ], [ '&#91;', '&lt;', '&gt;' ], PC_WILD ), $titles( $get( 'ann', '/portal/exercises?day=2026-12-21' ) ), true ) === true
	&& count( $titles( $get( 'ann', '/portal/exercises?day=2026-12-22' ) ) ) === 3 && count( $titles( $get( 'ann', '/portal/exercises?day=2026-12-28' ) ) ) === 3 );
check( 'a day long before the plan has the ones with no day only, and the endless one that began on the 1st of December is not due on the 30th of November', $titles( $get( 'ann', '/portal/exercises?day=2026-11-30' ) ) === [ 'Scales', 'Metronome' ] && $titles( $get( 'ann', '/portal/exercises?day=2000-01-01' ) ) === [ 'Scales', 'Metronome' ] );
check( 'the card of an exercise is the card of the list: its title, the text of the owner, the description, below the heading of the day (a level lower)', str_contains( pcCard( $day16, $item['scales'] ), '<h3 class="crm-ex__title"' ) && str_contains( pcCard( $day16, $item['scales'] ), '<p class="crm-ex__text">Slowly</p>' ) && str_contains( pcCard( $day16, $item['scales'] ), 'About Scales' ) && str_contains( (string) $day16[2], '<h2 class="crm-ex__daily-title"' ) );
check( 'a title with the marks of markup in it is text on a day of the calendar too: the brackets and the tags are entities, and no warning of the kernel', str_contains( (string) $get( 'ann', '/portal/exercises?day=2026-12-14' )[2], 'Chords &#91;x] &#91;&#91;y]] &lt;i&gt;z&lt;/i&gt; {w} {{v}}' ) && str_contains( (string) $get( 'ann', '/portal/exercises?day=2026-12-14' )[2], '<i>z</i>' ) === false && ninoWarnings() === [] );

echo "The mark of a day\n";

$form = static fn( array $r, int $id ): array => pcForm( pcCard( $r, $id ) );
$f = $form( $day16, $item['rhythm'] );
check( 'the form of a card that is due on a day posts that day, the item, on, and where to lead back to: the view, the first day and the chosen day - and an assignment with no day posts the day empty', $f === [ 'item' => (string) $item['rhythm'], 'day' => '2026-12-16', 'on' => '1', 'show' => 'week', 'from' => '2026-12-16', 'at' => '2026-12-16' ] && $form( $day16, $item['scales'] )['day'] === '' );
$r = $post( 'ann', $f );
check( 'a post marks that day: a 303 to the same view with the place of the card; one row for the account at that day, one line of the logbook with the day in it',
	$r[0] === 303 && $locate( $r ) === '/portal/exercises?show=week&from=2026-12-16&day=2026-12-16&item='. $item['rhythm']. '&done-state=done#exercise-'. $item['rhythm'] && $marks() === [ [ $item['rhythm'], 'ann', '2026-12-16' ] ] && $ada( 'exercise-done' ) === [ [ 'exercise-done', (string) $item['rhythm'], 'ann@example.org', [ 'title' => 'Rhythm', 'day' => '2026-12-16' ] ] ] );
$landed = $get( 'ann', $locate( $r ) );
check( 'the page it leads to is that day in that view, says it in the card of the assignment - done, with the button that takes it back - and the overview is the same week', $landed[0] === 200 && pcDates( $landed ) === pcDates( $day16 ) && str_contains( pcCard( $landed, $item['rhythm'] ), shippedPiece( '/feature/crm-exercises/portal/state-done' ) ) && str_contains( pcCard( $landed, $item['rhythm'] ), 'crm-ex__card--done' ) && $form( $landed, $item['rhythm'] )['on'] === '0'
	&& str_contains( pcCard( $landed, $item['scales'] ), shippedPiece( '/feature/crm-exercises/portal/state-done' ) ) === false );
check( 'the same post a second time changes nothing and writes no second line', $locate( $post( 'ann', $f ) ) === $locate( $r ) && count( $marks() ) === 1 && count( $ada( 'exercise-done' ) ) === 1 );
$other = $get( 'ann', '/portal/exercises?day=2026-12-17&from=2026-12-16&show=week' );
check( 'yesterday\'s mark does not make today done: the next day shows the same assignment open - and a day with the mark shows it as done, the page of another account shows it open', array_column( array_filter( pcCards( $other ), static fn( array $card ): bool => $card[0] === $item['rhythm'] ), 2 ) === [ false ] && array_column( array_filter( pcCards( $landed ), static fn( array $card ): bool => $card[0] === $item['rhythm'] ), 2 ) === [ true ]
	&& array_column( array_filter( pcCards( $get( 'ann2', '/portal/exercises' ) ), static fn( array $card ): bool => $card[0] === $item['rhythm'] ), 2 ) === [ false ] );
$past = $post( 'ann', [ 'item' => (string) $item['warm'], 'day' => '2026-12-05', 'on' => '1', 'show' => 'week', 'from' => '2026-12-03', 'at' => '2026-12-05' ] );
$future = $post( 'ann', [ 'item' => (string) $item['warm'], 'day' => '2027-06-01', 'on' => '1', 'show' => 'month', 'from' => '2027-06-01', 'at' => '2027-06-01' ] );
check( 'a day in the past and a day far in the future are marked as well, each in the view it came from; the endless one has no end', $locate( $past ) === '/portal/exercises?show=week&from=2026-12-03&day=2026-12-05&item='. $item['warm']. '&done-state=done#exercise-'. $item['warm'] && $locate( $future ) === '/portal/exercises?show=month&from=2027-06-01&day=2027-06-01&item='. $item['warm']. '&done-state=done#exercise-'. $item['warm']
	&& count( $marks() ) === 3 && array_column( array_filter( pcCards( $get( 'ann', '/portal/exercises?day=2026-12-05&from=2026-12-03' ) ), static fn( array $card ): bool => $card[0] === $item['warm'] ), 2 ) === [ true ] && array_column( array_filter( pcCards( $get( 'ann', '/portal/exercises?day=2026-12-06&from=2026-12-03' ) ), static fn( array $card ): bool => $card[0] === $item['warm'] ), 2 ) === [ false ] );
$undo = $post( 'ann', [ 'item' => (string) $item['warm'], 'day' => '2026-12-05', 'on' => '0', 'show' => 'week', 'from' => '2026-12-03', 'at' => '2026-12-05' ] );
check( 'the mark of the past day is taken back: only that row goes, one line of the logbook for it, none for the second time', str_contains( $locate( $undo ), 'done-state=undone' ) && count( $marks() ) === 2 && count( $ada( 'exercise-undone' ) ) === 1 && count( $ada( 'exercise-undone' ) ) === 1 && $marks() === [ [ $item['rhythm'], 'ann', '2026-12-16' ], [ $item['warm'], 'ann', '2027-06-01' ] ]
	&& $locate( $post( 'ann', [ 'item' => (string) $item['warm'], 'day' => '2026-12-05', 'on' => '0' ] ) ) === '/portal/exercises?item='. $item['warm']. '&done-state=undone#exercise-'. $item['warm'] && count( $ada( 'exercise-undone' ) ) === 1 );
peRun( $where, 'DELETE FROM exercise_done' );
peRun( $where, 'DELETE FROM logbook WHERE source = \'crm-exercises\' AND kind IN ( \'exercise-done\', \'exercise-undone\' )' );

echo "What does not fit\n";

$refused = static fn( array $r ): string => $r[0]. ' '. substr( $locate( $r ), strpos( $locate( $r ), 'done-state=' ) ?: 0, 21 );
$one = static fn( int $id, string $day, array $more = [] ): array => $more + [ 'item' => (string) $id, 'day' => $day, 'on' => '1', 'show' => 'week', 'from' => '2026-12-16', 'at' => '2026-12-16' ];
check( 'a day that is no occurrence of the assignment is refused with the state invalid, in the same view, and nothing is written: the day before it begins, the day after the last, a day between the weekly ones, a day that is none', ( static function() use ( $post, $one, $item, $marks, $refused ): bool {

	foreach( [ [ 'rhythm', '2026-12-15' ], [ 'rhythm', '2026-12-19' ], [ 'arp', '2026-12-17' ], [ 'chords', '2026-12-15' ], [ 'chords', '2026-12-28' ], [ 'warm', '2026-11-30' ], [ 'warm', '2026-02-30' ], [ 'warm', '2026-12-5' ], [ 'warm', '2026-12-05 ' ], [ 'warm', 'x' ], [ 'warm', '1999-12-31' ], [ 'warm', '2101-01-01' ] ] as [ $name, $day ] )
		if( $refused( $post( 'ann', $one( $item[$name], $day ) ) ) !== '303 done-state=invalid#exerc' && str_contains( $post( 'ann', $one( $item[$name], $day ) )[1]['Location'] ?? '', 'done-state=invalid' ) === false )
			return false;

	return $marks() === [];
} )() );
check( 'an assignment with no day takes no day: a day on it is no occurrence', $post( 'ann', $one( $item['scales'], '2026-12-16' ) )[1]['Location'] === '/portal/exercises?show=week&from=2026-12-16&day=2026-12-16&item='. $item['scales']. '&done-state=invalid#exercise-'. $item['scales'] && $marks() === [] );
check( 'a permanent assignment has no mark with a day or without: invalid, nothing written', str_contains( (string) $post( 'ann', $one( $item['metro'], '' ) )[1]['Location'], 'done-state=invalid' ) && str_contains( (string) $post( 'ann', $one( $item['metro17'], '2026-12-17' ) )[1]['Location'], 'done-state=invalid' ) && $marks() === [] );
check( 'in a plan that is a calendar the day empty is the mark of an assignment with no day only: for one with a day it is refused, and nothing is written', str_contains( (string) $post( 'ann', $one( $item['warm'], '' ) )[1]['Location'], 'done-state=invalid' ) && str_contains( (string) $post( 'ann', $one( $item['arp'], '' ) )[1]['Location'], 'done-state=invalid' ) && $marks() === [] );
$script = static fn( int $id, string $day, array $more = [] ): array => $post( 'ann', $one( $id, $day, $more + [ 'script' => '1' ] ) );
check( 'with the script the same is a 409 with its code - a day that is no occurrence, a permanent assignment - and a mark that fits is a 200', $script( $item['arp'], '2026-12-17' )[0] === 409 && ( $script( $item['arp'], '2026-12-17' )[2]['code'] ?? '' ) === 'crm_exercises_day' && $script( $item['metro'], '' )[0] === 409 && $script( $item['arp'], '2026-12-18' )[0] === 200 && $script( $item['arp'], '2026-12-18' )[2] === [ 'state' => 'done', 'item' => $item['arp'], 'done' => true ] && $marks() === [ [ $item['arp'], 'ann', '2026-12-18' ] ] );
peRun( $where, 'DELETE FROM exercise_done' );
check( 'the posted place never gets into the address but as what it is: a view that is none, a day that is none and a text with a line break are left out', $locate( $post( 'ann', $one( $item['arp'], '2026-12-17', [ 'show' => 'x', 'from' => "2026-12-16\r\nLocation: /x", 'at' => '//evil.example/' ] ) ) ) === '/portal/exercises?item='. $item['arp']. '&done-state=invalid#exercise-'. $item['arp']
	&& $locate( $post( 'ann', $one( $item['arp'], '2026-12-17', [ 'show' => [ 'week' ], 'from' => [ '2026-12-16' ], 'at' => '2026-12-17' ] ) ) ) === '/portal/exercises?day=2026-12-17&item='. $item['arp']. '&done-state=invalid#exercise-'. $item['arp'] );

echo "An assignment with no day: one mark, done on every day\n";

$s = $post( 'ann', $one( $item['scales'], '' ) );
check( 'the mark of an assignment with no day is the day empty: one row, and the assignment is done on every day of every view - the 16th, the 1st of March, a day long before', str_contains( $locate( $s ), 'done-state=done' ) && $marks() === [ [ $item['scales'], 'ann', '' ] ] && ( static function() use ( $get, $item ): bool {

	foreach( [ '2026-12-16', '2027-03-01', '2001-05-05', '2026-12-31' ] as $day )
		if( array_column( array_filter( pcCards( $get( 'ann', '/portal/exercises?day='. $day ) ), static fn( array $card ): bool => $card[0] === $item['scales'] ), 2 ) !== [ true ] )
			return false;

	return true;
} )() && array_column( array_filter( pcCards( $get( 'ann2', '/portal/exercises?day=2026-12-16' ) ), static fn( array $card ): bool => $card[0] === $item['scales'] ), 2 ) === [ false ] );
check( 'it is taken back on every day at once', $post( 'ann', $one( $item['scales'], '', [ 'on' => '0' ] ) )[0] === 303 && $marks() === [] && array_column( array_filter( pcCards( $get( 'ann', '/portal/exercises?day=2027-03-01' ) ), static fn( array $card ): bool => $card[0] === $item['scales'] ), 2 ) === [ false ] );

echo "The sign of a day that is done\n";

// The 17th: Scales, Rhythm, Warm up to tick off; the permanent ones, none of them open
$sign = static fn( string $who, string $query ): array => array_map( static fn( array $day ): bool => $day['done'], array_column( pcDays( $get( $who, '/portal/exercises?show=week&from=2026-12-16'. $query ) ), null, 'day' ) );
check( 'no day has the sign while something is open', array_filter( $sign( 'ann', '' ) ) === [] );
$post( 'ann', $one( $item['scales'], '' ) );
$post( 'ann', $one( $item['warm'], '2026-12-17' ) );
$post( 'ann', $one( $item['rhythm'], '2026-12-17' ) );
$signs = $sign( 'ann', '&day=2026-12-17' );
check( 'the 17th has the sign when the three of it that are to be ticked off are, whatever else stands on it: the permanent ones that are due do not stop it and do not make it; the 16th, whose Rhythm and Warm up are open, has none', $signs['2026-12-17'] === true && $signs['2026-12-16'] === false && $signs['2026-12-18'] === false
	&& str_contains( (string) $get( 'ann', '/portal/exercises?show=week&from=2026-12-16' )[2], pcWord( 'weekday-4' ). ', 17.12.2026, '. pcWord( 'count-many', [ '{count}' => '5' ] ). ', '. pcWord( 'all-done' ) ) && str_contains( (string) $get( 'ann', '/portal/exercises?show=week&from=2026-12-16' )[2], 'crm-ex__day-done' ) );
$post( 'ann', $one( $item['warm'], '2026-12-17', [ 'on' => '0' ] ) );
check( 'taking one back takes the sign away', $sign( 'ann', '' )['2026-12-17'] === false );
$post( 'ann', $one( $item['warm'], '2026-12-17' ) );
check( 'another account of the client has none of it: the sign is of the account that is signed in', $sign( 'ann2', '' )['2026-12-17'] === false );
$post( 'ann', $one( $item['warm'], '2026-12-19' ) );
$post( 'ann', $one( $item['warm'], '2026-12-20' ) );
$only = $sign( 'ann', '&show=week' );
check( 'the 19th has only the ones with no day and the endless one: with Scales and Warm up done it has the sign, and the 20th too', $only['2026-12-19'] === true && $only['2026-12-20'] === true );
// A client with only permanent assignments
$bobOnly = pePlan( $where, $owner, $ids['dan'], [ [ '00003', [ 'mode' => 'permanent' ] ], [ '00002', [ 'mode' => 'permanent', 'day' => '2026-12-16' ] ] ] );
pcView( $where, $owner, $ids['dan'], 'calendar' );
$permanentOnly = $get( 'dan', '/portal/exercises?show=week&from=2026-12-16' );
check( 'a day with only permanent exercises has a count and no sign - not an empty one that says "all done"', array_column( pcDays( $permanentOnly ), 'count', 'day' )['2026-12-16'] === 2 && str_contains( (string) $permanentOnly[2], 'crm-ex__day-done' ) === false && str_contains( (string) $permanentOnly[2], shippedPiece( '/feature/crm-exercises/portal/all-done' ) ) === false );
peRun( $where, 'DELETE FROM exercise_done' );

echo "The turn of a plan from the list to the calendar and back\n";

check( 'in the list the mark of an assignment with a day is the day empty, as it is of every assignment there: the post with the day empty is taken, the assignment shows as done in the list', pcView( $where, $owner, $ids['ada'], 'list' ) === true && $post( 'ann', $one( $item['arp'], '' ) )[0] === 303 && str_contains( $locate( $post( 'ann', $one( $item['arp'], '' ) ) ), 'done-state=done' ) && $marks() === [ [ $item['arp'], 'ann', '' ] ] );
$post( 'ann', $one( $item['scales'], '' ) );
$listPage = $get( 'ann', '/portal/exercises' );
$listDone = static fn( array $r ): array => array_column( array_map( static fn( array $row ): array => [ $row[3], $row[0] === 'crm-ex__row--done' || str_contains( $row[0], 'crm-ex__row--done' ) ], ( static function( array $r ): array {

	preg_match_all( '~<li class="crm-ex__row([^"]*)"[^>]*>\s*<a class="crm-ex__link" href="([^"]*)"( aria-current="true")?>\s*<span class="crm-ex__name">(.*?)</span>~s', (string) $r[2], $found, PREG_SET_ORDER );

	return array_map( static fn( array $one ): array => [ trim( $one[1] ), $one[2], ( $one[3] ?? '' ) !== '', $one[4] ], $found );
} )( $r ) ), 1, 0 );
check( 'the list shows both as done, and the others open', array_filter( $listDone( $listPage ) ) !== [] && array_keys( array_filter( $listDone( $listPage ) ) ) === [ 'Scales', 'Arpeggios' ] );
$before = $marks();
check( 'the owner turns the plan to the calendar: no mark is lost and none is written - Scales (no day) is done on every day, Arpeggios (a day) is open on its day: the mark of the list is not a mark of the 18th', pcView( $where, $owner, $ids['ada'], 'calendar' ) === true && $marks() === $before
	&& array_column( array_filter( pcCards( $get( 'ann', '/portal/exercises?day=2026-12-18' ) ), static fn( array $card ): bool => $card[0] === $item['arp'] ), 2 ) === [ false ] && array_column( array_filter( pcCards( $get( 'ann', '/portal/exercises?day=2026-12-18' ) ), static fn( array $card ): bool => $card[0] === $item['scales'] ), 2 ) === [ true ] );
$post( 'ann', $one( $item['arp'], '2026-12-18' ) );
$post( 'ann', $one( $item['warm'], '2026-12-17' ) );
$between = $marks();
check( 'in the calendar Arpeggios is done on the 18th, in the list its mark is the day empty and nothing else: the owner turns the plan back and the list shows what it showed - Scales and Arpeggios done, Warm up open, whatever the days say', count( $between ) === 4 && pcView( $where, $owner, $ids['ada'], 'list' ) === true && $marks() === $between && array_keys( array_filter( $listDone( $get( 'ann', '/portal/exercises' ) ) ) ) === [ 'Scales', 'Arpeggios' ] );
check( 'and the calendar shows what it showed before the turn back: Arpeggios done on the 18th and open on the 17th - the list of the plan does not take a mark of a day', pcView( $where, $owner, $ids['ada'], 'calendar' ) === true && $marks() === $between && array_column( array_filter( pcCards( $get( 'ann', '/portal/exercises?day=2026-12-18' ) ), static fn( array $card ): bool => $card[0] === $item['arp'] ), 2 ) === [ true ] && array_column( array_filter( pcCards( $get( 'ann', '/portal/exercises?day=2026-12-17' ) ), static fn( array $card ): bool => $card[0] === $item['warm'] ), 2 ) === [ true ] );
peRun( $where, 'DELETE FROM exercise_done' );
pcView( $where, $owner, $ids['ada'], 'list' );
$form16 = $form( $get( 'ann', '/portal/exercises?item='. $item['warm'] ), $item['warm'] );
check( 'a form that was drawn in the list and posted after the owner turned the plan to the calendar is refused, for an assignment with a day: the state invalid, nothing written; and one for an assignment with no day goes through', ( static function() use ( &$where, $owner, $ids, $post, $form16, $item, $marks, $one ): bool {

	pcView( $where, $owner, $ids['ada'], 'calendar' );
	$refused = str_contains( (string) $post( 'ann', $form16 )[1]['Location'], 'done-state=invalid' ) && $marks() === [];
	$through = str_contains( (string) $post( 'ann', [ 'item' => (string) $item['scales'], 'day' => '', 'on' => '1' ] )[1]['Location'], 'done-state=done' ) && $marks() === [ [ $item['scales'], 'ann', '' ] ];

	return $refused && $through;
} )() );
peRun( $where, 'DELETE FROM exercise_done' );
pcView( $where, $owner, $ids['ada'], 'list' );
$logBefore = count( $ada() );
$listDay = $post( 'ann', $one( $item['arp'], '2026-12-18' ) );
$listScript = $post( 'ann', $one( $item['arp'], '2026-12-18', [ 'script' => '1' ] ) );
check( 'in a plan that is a list a day of an occurrence is refused: the state invalid (409 crm_exercises_day for the script), no row, no line of the logbook', str_contains( $locate( $listDay ), 'done-state=invalid' ) && $listScript[0] === 409 && ( $listScript[2]['code'] ?? '' ) === 'crm_exercises_day' && $marks() === [] && count( $ada() ) === $logBefore );
pcView( $where, $owner, $ids['ada'], 'calendar' );

echo "Whose marks\n";

$post( 'ann2', $one( $item['arp'], '2026-12-18' ) );
$post( 'ann2', $one( $item['scales'], '' ) );
$seen = static fn( string $who ): array => array_column( array_filter( pcCards( $get( $who, '/portal/exercises?day=2026-12-18&show=week&from=2026-12-16' ) ), static fn( array $card ): bool => $card[2] ), 0 );
check( 'two accounts of one client see each their own marks: the marks of ann2 are not done for ann, and the other way round', $seen( 'ann2' ) === [ $item['scales'], $item['arp'] ] && $seen( 'ann' ) === [] && $marks() === [ [ $item['scales'], 'ann2', '' ], [ $item['arp'], 'ann2', '2026-12-18' ] ]
	&& array_filter( $sign( 'ann', '&day=2026-12-18' ) ) === [] );
peRun( $where, 'DELETE FROM exercise_done' );

echo "Who and what: one answer\n";

$unknown = $post( 'ann', $one( 987654, '2026-12-16' ) );
$same = peSame( $unknown );
$sames = [];

foreach( [ 'the assignment of another client' => [ 'ann', $planBob[1], '2026-12-16' ], 'no id' => [ 'ann', '', '2026-12-16' ], 'a word' => [ 'ann', 'abc', '2026-12-16' ], 'an id with a letter' => [ 'ann', $item['arp']. 'x', '2026-12-18' ] ] as $label => [ $who, $id, $day ] )
	$sames[$label] = peSame( $post( $who, [ 'item' => (string) $id, 'day' => $day, 'on' => '1' ] ) ) === $same;

check( 'an assignment nobody has, another client\'s, no id, a word and an id with a letter are that same 404 - status, headers and body - with a day in the post as without, and nothing is written: '. implode( ', ', array_keys( $sames ) ), $unknown[0] === 404 && array_filter( $sames, static fn( bool $same ): bool => $same === false ) === [] && $marks() === [] && ( $unknown[1]['Cache-Control'] ?? '' ) === 'no-store' );
// What a post names that is no occurrence - the day before the assignment is due and a text that is no day - is answered as the post of an assignment that nobody has: who asks and what is asked come before the day
$asks = [ 'an occurrence' => '2026-12-18', 'a day that is no occurrence' => '2026-12-17', 'no day at all' => 'x' ];
$unknowns = [];

foreach( [ '' => '', 'with the script' => '1' ] as $how => $flag )
	foreach( $asks as $what => $day )
		$unknowns[$how. ' '. $what] = peSame( $post( 'ann', $one( 987654, $day, $flag === '' ? [] : [ 'script' => $flag ] ) ) );

check( 'the post of an assignment nobody has is one answer for every day it names, with the script and without', count( array_unique( array_filter( $unknowns, static fn( string $key ): bool => str_starts_with( $key, ' ' ), ARRAY_FILTER_USE_KEY ) ) ) === 1 && count( array_unique( array_filter( $unknowns, static fn( string $key ): bool => str_starts_with( $key, 'with' ), ARRAY_FILTER_USE_KEY ) ) ) === 1 );
$pairs = static function( string $day, string $flag ) use ( $post, $one, $item ): array {

	$more = $flag === '' ? [] : [ 'script' => $flag ];

	return [ 'a visitor' => peSame( $post( '', $one( $item['arp'], $day, $more ) ) ), 'a member of no client' => peSame( $post( 'eve', $one( $item['arp'], $day, $more ) ) ), 'the account of another client' => peSame( $post( 'bob', $one( $item['arp'], $day, $more ) ) ) ];
};
$differ = [];

foreach( [ '' => '', 'with the script' => '1' ] as $how => $flag ) {

	$want = peSame( $post( 'ann', $one( 987654, '2026-12-18', $flag === '' ? [] : [ 'script' => $flag ] ) ) );

	foreach( $asks as $what => $day ) {

		$first = $pairs( $day, $flag );
		$next = $pairs( $day, $flag );

		foreach( array_merge( $first, $next ) as $who => $answer )
			if( $answer !== $want )
				$differ[] = trim( $how. ' '. $what. ' '. $who );
	}
}

check( 'a visitor, a member of no client and the account of another client that name an assignment that exists get the answer of an assignment nobody has - for a day that is its own, a day that is no occurrence and a text that is no day, with the script and without, and on the next request as well'. ( $differ === [] ? '' : ': '. implode( ', ', array_unique( $differ ) ) ), $differ === [] && $marks() === [] );
peTx( $where, static fn( array &$a ): mixed => \Nino\Modules\Crm\Settings::set( $a, 'privacy_text', 'Privacy text' ) );
$heldAll = [];

foreach( [ '' => '', 'with the script' => '1' ] as $how => $flag )
	foreach( $asks as $what => $day ) {
		$heldOne = $post( 'ann', $one( $item['arp'], $day, $flag === '' ? [] : [ 'script' => $flag ] ) );
		$heldAll[] = peSame( $heldOne ) === peSame( $post( 'ann', $one( 987654, '2026-12-18', $flag === '' ? [] : [ 'script' => $flag ] ) ) ) && peSame( $post( 'ann', $one( $item['arp'], $day, $flag === '' ? [] : [ 'script' => $flag ] ) ) ) === peSame( $heldOne );
	}

$held = peSame( $post( 'ann', $one( $item['arp'], '2026-12-18' ) ) );
$heldAgain = peSame( $post( 'ann', $one( $item['arp'], '2026-12-18' ) ) );
$heldPage = $get( 'ann', '/portal/exercises' );
peTx( $where, static fn( array &$a ): mixed => \Nino\Modules\Crm\Settings::set( $a, 'privacy_text', '' ) );
check( 'the account of the right client with a step of the gate to take gets it too - for each of the days above, with the script and without, the next time as well - and nothing is written; its page leads to the step, and when the step is done the same post goes through', $held === $same && $heldAgain === $same && array_filter( $heldAll ) === $heldAll && $marks() === [] && $heldPage[0] === 303 && $post( 'ann', $one( $item['arp'], '2026-12-18' ) )[0] === 303 && count( $marks() ) === 1 );
peRun( $where, 'DELETE FROM exercise_done' );
check( 'the page of the calendar is the plan of the client who asks and of nobody else: Bob, asking for the day of an assignment of Ada, has the cards of his own plan; a visitor is shown no card', str_contains( (string) $get( '', '/portal/exercises?day=2026-12-18' )[2], 'crm-ex__card' ) === false && $titles( $get( 'bob', '/portal/exercises?day=2026-12-18&show=month' ) ) === [ 'Scales' ] );

echo "The clock and the zone of the site\n";

// Europe/Berlin is UTC+2 in summer: 21:59 UTC is 23:59 of the 15th, 22:00 UTC is 00:00 of the 16th
$before = $get( 'ann', '/portal/exercises', '2026-06-15 21:59:00' );
$after = $get( 'ann', '/portal/exercises', '2026-06-15 22:00:00' );
check( 'one minute before midnight of the zone it is still the 15th, one minute after it is the 16th: the week begins with it, and the day that is marked as today moves with it', pcDates( $before )[0] === '2026-06-15' && pcDates( $after )[0] === '2026-06-16' && array_column( array_filter( pcDays( $before ), static fn( array $day ): bool => $day['today'] ), 'day' ) === [ '2026-06-15' ] && array_column( array_filter( pcDays( $after ), static fn( array $day ): bool => $day['today'] ), 'day' ) === [ '2026-06-16' ] );
$utc = $get( 'ann', '/portal/exercises', '2026-06-15 22:30:00', [ 'hook' => pcAt( '2026-06-15 22:30:00', 'UTC' ) ] );
$tokyo = $get( 'ann', '/portal/exercises', '2026-06-15 22:30:00', [ 'hook' => pcAt( '2026-06-15 22:30:00', 'Asia/Tokyo' ) ] );
check( 'the day is the day of the zone of the site and of nobody else: the same moment is the 15th in UTC, the 16th in Berlin and the 16th in Tokyo - and the clock of the machine is read by nothing', pcDates( $utc )[0] === '2026-06-15' && pcDates( $after )[0] === '2026-06-16' && pcDates( $tokyo )[0] === '2026-06-16' && pcDates( $get( 'ann', '/portal/exercises', '2030-01-01 00:00:00' ) )[0] === '2030-01-01' );
check( 'the page for today is the page for the day of the zone: the same exercises are on the day the clock says', $titles( $after ) === $titles( $get( 'ann', '/portal/exercises?day=2026-06-16' ) ) && str_contains( (string) $after[2], '<span>'. pcWord( 'weekday-2' ). ', 16.06.2026</span>' ) );

// A weekly assignment on Mondays through the nights the clocks of Europe/Berlin are put forward (2027-03-28) and back (2027-10-31): Scales from Monday the 22nd of March, Arpeggios from Monday the 25th of October, both without end
pePlan( $where, $owner, $ids['cleo'], [ [ '00002', [ 'day' => '2027-03-22', 'rhythm' => 'weekly', 'times' => 0 ] ], [ '2', [ 'day' => '2027-10-25', 'rhythm' => 'weekly', 'times' => 0 ] ] ] );
pcView( $where, $owner, $ids['cleo'], 'calendar' );
$on = static fn( string $day ): array => array_map( static fn( array $card ): string => $card[1], pcCards( $get( 'cleo', '/portal/exercises?day='. $day, '2027-03-20 12:00:00' ) ) );
check( 'a weekly assignment stays on its Monday through the end of March: the 22nd, the 29th (after the clocks went forward), the 5th of April - and on no other day of those weeks', $on( '2027-03-22' ) === [ 'Scales' ] && $on( '2027-03-29' ) === [ 'Scales' ] && $on( '2027-04-05' ) === [ 'Scales' ] && $on( '2027-03-28' ) === [] && $on( '2027-03-30' ) === [] && $on( '2027-04-04' ) === [] && $on( '2027-03-15' ) === [] );
check( 'and through the end of October, when they are put back: Arpeggios on the 25th, the 1st of November and the 8th, on no other day of those weeks - and Scales, which is weekly since March, on the Mondays of the autumn', $on( '2027-10-25' ) === [ 'Scales', 'Arpeggios' ] && $on( '2027-11-01' ) === [ 'Scales', 'Arpeggios' ] && $on( '2027-11-08' ) === [ 'Scales', 'Arpeggios' ] && $on( '2027-10-31' ) === [] && $on( '2027-11-02' ) === [] && $on( '2027-10-18' ) === [ 'Scales' ] );
$march = $get( 'cleo', '/portal/exercises?show=week&from=2027-03-26&day=2027-03-29', '2027-03-20 12:00:00' );
$oct = $get( 'cleo', '/portal/exercises?show=month&from=2027-10-10&day=2027-10-10', '2027-10-20 12:00:00' );
check( 'the overview counts them on the Mondays of the week and of the month that hold a change of the clock, and on no other day', array_column( array_filter( pcDays( $march ), static fn( array $day ): bool => $day['count'] > 0 ), 'day' ) === [ '2027-03-29' ]
	&& array_column( array_filter( pcDays( $oct ), static fn( array $day ): bool => $day['count'] > 0 ), 'count', 'day' ) === [ '2027-09-27' => 1, '2027-10-04' => 1, '2027-10-11' => 1, '2027-10-18' => 1, '2027-10-25' => 2 ] );

echo "The states\n";

$dan = $get( 'cleo', '/portal/exercises?day=2027-03-20', '2027-03-20 12:00:00' );
check( 'a day with nothing due says so in a sentence in the place of the cards, and the overview is above it', $dan[0] === 200 && str_contains( (string) $dan[2], shippedPiece( '/feature/crm-exercises/portal/day-empty' ) ) && pcCards( $dan ) === [] && count( pcDays( $dan ) ) === 7 );
check( 'the list of a month with nothing is that sentence of the month, not an empty list', str_contains( (string) $get( 'cleo', '/portal/exercises?show=list&from=2027-02-10', '2027-03-20 12:00:00' )[2], shippedPiece( '/feature/crm-exercises/portal/list-empty' ) ) && str_contains( (string) $get( 'cleo', '/portal/exercises?show=list&from=2027-02-10', '2027-03-20 12:00:00' )[2], 'crm-ex__days' ) === false );
check( 'a client with no assignments - in a plan that is a calendar - is told that nothing is assigned yet, with no overview', ( static function() use ( $where, $owner, $ids, $get ): bool {

	pcView( $where, $owner, $ids['dan'], 'calendar' );
	peRun( $where, 'DELETE FROM exercise_items WHERE client_id = :c', [ 'c' => $ids['dan'] ] );
	$r = $get( 'dan', '/portal/exercises' );

	return $r[0] === 200 && str_contains( (string) $r[2], shippedPiece( '/feature/crm-exercises/portal/empty' ) ) && str_contains( (string) $r[2], 'crm-ex__month' ) === false && str_contains( (string) $r[2], 'crm-ex__week' ) === false;
} )() );
$type = (string) file_get_contents( $where. '/private/elements/crm-exercises.php' );
file_put_contents( $where. '/private/elements/crm-exercises.php', "<?php\nreturn 'broken';\n" );
$broken = $get( 'ann', '/portal/exercises' );
$brokenPost = $post( 'ann', $one( $item['arp'], '2026-12-18' ) );
file_put_contents( $where. '/private/elements/crm-exercises.php', $type );
check( 'a type that cannot be read is said: the exercises cannot be loaded - never that there are none, no overview, no card; the post is a 503 with Retry-After and writes nothing', $broken[0] === 200 && str_contains( (string) $broken[2], shippedPiece( '/feature/crm-exercises/portal/unavailable' ) ) && str_contains( (string) $broken[2], shippedPiece( '/feature/crm-exercises/portal/empty' ) ) === false && pcDays( $broken ) === [] && $brokenPost[0] === 503 && ( $brokenPost[1]['Retry-After'] ?? '' ) === '5' && $marks() === [] && ninoWarnings() === [] );
check( 'the first and the last day of a plan have no day before and after: the week of the 2000-01-01 has no link back, the month of December 2100 none forward', str_contains( (string) $get( 'ann', '/portal/exercises?from=2000-01-01&day=2000-01-01' )[2], 'from=1999-12-25' ) === false && str_contains( (string) $get( 'ann', '/portal/exercises?show=month&from=2100-12-05&day=2100-12-05' )[2], 'from=2101-01-01' ) === false && $get( 'ann', '/portal/exercises?show=month&from=2100-12-05&day=2100-12-05' )[0] === 200
	&& pcDays( $get( 'ann', '/portal/exercises?show=month&from=2000-01-05&day=2000-01-05' ) )[0]['link'] === false );

echo "The site in maintenance, the portal off\n";

$dropPortal = static function( string $class ) use ( &$where ): void {

	$config = (array) include $where. '/private/config.php';
	$config['/nino/modules'] = array_values( array_filter( (array) $config['/nino/modules'], static fn( string $module ): bool => $module !== '\\Nino\\Modules\\'. $class ) );
	file_put_contents( $where. '/private/config.php', '<?php return '. var_export( $config, true ). ';' );
	clearstatcache();
	function_exists( 'opcache_invalidate' ) === true && @opcache_invalidate( $where. '/private/config.php', true );
};
pcView( $where, $owner, $ids['ada'], 'calendar' );
peRun( $where, 'DELETE FROM exercise_done' );
$configBefore = (string) file_get_contents( $where. '/private/config.php' );
$GLOBALS['peMaintenance'] = true;
peTx( $where, static fn( array &$a ): mixed => \Nino\Modules\Maintenance::set( $a, true ) );
$mPage = $get( 'ann', '/portal/exercises?show=week&from=2026-12-16&day=2026-12-18' );
$mPost = $post( 'ann', $one( $item['arp'], '2026-12-18' ) );
$mVisitor = $post( '', $one( $item['arp'], '2026-12-18' ) );
peTx( $where, static fn( array &$a ): mixed => \Nino\Modules\Maintenance::set( $a, false ) );
$GLOBALS['peMaintenance'] = false;
check( 'while the site is in maintenance the page of the calendar is the page, and the post with a day goes through - a client is not sent away - and the post of a visitor is the 404 it is otherwise', $mPage[0] === 200 && $titles( $mPage ) === [ 'Scales', 'Arpeggios', 'Rhythm', 'Warm up', 'Metronome' ] && $mPost[0] === 303 && $locate( $mPost ) === '/portal/exercises?show=week&from=2026-12-16&day=2026-12-16&item='. $item['arp']. '&done-state=done#exercise-'. $item['arp'] && $marks() === [ [ $item['arp'], 'ann', '2026-12-18' ] ] && $mVisitor[0] === 404 );
peRun( $where, 'DELETE FROM exercise_done' );
$dropPortal( 'CrmPortal' );
$noPage = $get( 'ann', '/portal/exercises?show=week&from=2026-12-16&day=2026-12-18' );
$noPost = $post( 'ann', $one( $item['arp'], '2026-12-18' ) );
$noScript = $post( 'ann', $one( $item['arp'], '2026-12-18', [ 'script' => '1' ] ) );
file_put_contents( $where. '/private/config.php', $configBefore );
clearstatcache();
function_exists( 'opcache_invalidate' ) === true && @opcache_invalidate( $where. '/private/config.php', true );
check( 'with the portal off the page of the calendar is a 404 with nothing in it, the post with a day - with the script and without - a 404 as well, and nothing is written; with the portal back the page is there', $noPage[0] === 404 && ( $noPage[2] === '' || $noPage[2] === null ) && $noPost[0] === 404 && $noScript[0] === 404 && $marks() === [] && $get( 'ann', '/portal/exercises?show=week&from=2026-12-16&day=2026-12-18' )[0] === 200 && ninoWarnings() === [] );

echo "The statements of the page\n";

// A plan of two hundred assignments, each daily without end, next to a plan of two: the page reads each thing once
$crowd = $ids['cleo'];
peRun( $where, 'DELETE FROM exercise_items WHERE client_id = :c', [ 'c' => $crowd ] );

for( $n = 0; $n < 200; $n++ )
	peRun( $where, 'INSERT INTO exercise_items ( client_id, exercise, position, day, rhythm, times, created ) VALUES ( :c, :e, :p, :d, :r, 0, \'2026-12-12T10:00:00Z\' )', [ 'c' => $crowd, 'e' => $n % 2 === 0 ? '00002' : '2', 'p' => $n, 'd' => $n % 10 === 0 ? '' : '2026-11-'. sprintf( '%02d', 1 + $n % 28 ), 'r' => $n % 10 === 0 ? 'once' : 'daily' ] );

peRun( $where, 'INSERT INTO exercise_done ( item, member_id, day, at ) SELECT id, :m, CASE WHEN day = \'\' THEN \'\' ELSE \'2026-12-16\' END, \'2026-12-12T08:00:00Z\' FROM exercise_items WHERE client_id = :c AND id % 3 = 0', [ 'c' => $crowd, 'm' => (string) $acc['cleo']['id'] ] );
$count = static function( string $who, string $uri ) use ( &$where, &$acc ): array {

	$session = $acc[$who]['session'];
	$r = peServe( $where, $session, $uri, 'GET', [], [ 'hook' => static function( array &$a ): void {

		pcAt( '2026-12-16 10:00:00' )( $a );
		\Nino\Modules\Crm\Db::pdo( $a )->setAttribute( \PDO::ATTR_STATEMENT_CLASS, [ PeCounting::class ] );
		PeCounting::$count = 0;
	} ] );

	return [ PeCounting::$count, $r ];
};
[ $two, $pageTwo ] = $count( 'bob', '/portal/exercises?show=month&from=2026-12-10&day=2026-12-16' );
[ $crowded, $pageCrowd ] = $count( 'cleo', '/portal/exercises?show=month&from=2026-12-10&day=2026-12-16' );
[ $crowdedWeek, ] = $count( 'cleo', '/portal/exercises?show=week&from=2026-12-10&day=2026-12-30' );
[ $crowdedList, ] = $count( 'cleo', '/portal/exercises?show=list&from=2026-12-10&day=2026-12-16' );
echo "  --  the month runs ". $two. " statements for a plan of two assignments, ". $crowded. " for two hundred that never end (a week ". $crowdedWeek. ", a list ". $crowdedList. ")\n";
check( 'the page of a month for a plan of two hundred assignments that never end runs as many statements as for a plan of two - the type, the plan, the assignments, the marks of the account for the days and the day chosen, the media of the day - in a week and in a list as well, and has its 200 cards', $two > 0 && $crowded === $two && $crowdedWeek === $two && $crowdedList === $two && count( pcCards( $pageCrowd ) ) === 200 && count( pcDays( $pageCrowd ) ) === 35 && ninoWarnings() === [] );
check( 'the marks of the account are read for the days shown: a third of the two hundred are done on the 16th, and the count of the 16th is 200', count( array_filter( pcCards( $pageCrowd ), static fn( array $card ): bool => $card[2] ) ) === 67 && array_column( pcDays( $pageCrowd ), 'count', 'day' )['2026-12-16'] === 200 );

echo "The media of the chosen day\n";

// The media of the exercises of the day come in one question: a day of two exercises, one with media, next to a day of ten exercises that all have media
$extra = [];

for( $n = 0; $n < 10; $n++ ) {
	peExercise( $where, $owner, sprintf( '%05d', 20 + $n ), 'Extra '. $n, 'About' );
	$extra[] = [ sprintf( '%05d', 20 + $n ), [] ];
	peRun( $where, 'INSERT INTO exercise_media ( exercise, kind, file, url, label, width, height, position, created ) VALUES ( :e, \'link\', \'\', \'https://example.org/x\', \'Link\', 0, 0, 0, \'2026-12-12T10:00:00Z\' )', [ 'e' => sprintf( '%05d', 20 + $n ) ] );
}

pePlan( $where, $owner, $ids['dan'], $extra );
pcView( $where, $owner, $ids['dan'], 'calendar' );
peRun( $where, 'INSERT INTO exercise_media ( exercise, kind, file, url, label, width, height, position, created ) VALUES ( \'00002\', \'link\', \'\', \'https://example.org/y\', \'Link\', 0, 0, 0, \'2026-12-12T10:00:00Z\' )' );
$media = static function( string $who ) use ( &$where, &$acc ): array {

	$session = $acc[$who]['session'];
	$r = peServe( $where, $session, '/portal/exercises?day=2026-12-16', 'GET', [], [ 'hook' => static function( array &$a ): void {

		pcAt( '2026-12-16 10:00:00' )( $a );
		\Nino\Modules\Crm\Db::pdo( $a )->setAttribute( \PDO::ATTR_STATEMENT_CLASS, [ PeCounting::class ] );
		PeCounting::$count = 0;
	} ] );

	return [ PeCounting::$count, $r ];
};
[ $oneMedia, $pageOne ] = $media( 'bob' );
[ $tenMedia, $pageTen ] = $media( 'dan' );
echo "  --  a day of two exercises, one with media, runs ". $oneMedia. " statements; a day of ten that all have media ". $tenMedia. "\n";
check( 'the media of the exercises of the day are read in one question: a day of ten exercises with media runs as many statements as a day of two with one, and the links of the media are on the page', $oneMedia > 0 && $tenMedia === $oneMedia && substr_count( (string) $pageTen[2], 'https://example.org/x' ) === 10 && substr_count( (string) $pageOne[2], 'https://example.org/y' ) === 1 && ninoWarnings() === [] );

echo "Done\n";

echo "\n";
foreach( (array) ( $GLOBALS['peSandboxes'] ?? [] ) as $folder )
	peRemove( (string) $folder );

peRemove( $features );
$a = peRequest( ninoSandboxDir( ninoSandbox( 'end' ) ) );
ninoDone( $a );

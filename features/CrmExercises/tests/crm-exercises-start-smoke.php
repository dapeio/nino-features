<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-exercises-start-smoke.php		The exercises on the start page of the REAL portal, over real requests (\Nino\request()), with the clock of the portal set (never the wall clock): the card of the exercises and the key figure over the cards - for a plan that is a calendar
 *																	the exercises of today with their state and "2 of 3 today", for a plan that is a list the ones still to do and "4 to do" -, the news ("new for you") that counts the assignments made since the visit before this one, and the page of a
 *																	client that has no plan, a text and no assignment, only permanent assignments, nothing that is due today, everything done, an exercise that is gone from the type and a type that cannot be read (the card and the figure say nothing, the
 *																	page is drawn, no warning). The two accounts of one client each count their own marks; a title and a text of hostile marks are text in the card; the day is the day of the zone of the site, at midnight of it as well; both languages;
 *																	and the number of statements of the start page for a plan of two hundred assignments, which is the number for a plan of a few. It travels with the feature and runs against the checkout three levels up, or the one NINO_ROOT names.
 *
 *	Usage: php features/CrmExercises/tests/crm-exercises-start-smoke.php
 *	       NINO_ROOT=../nino php features/CrmExercises/tests/crm-exercises-start-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/portal-helpers.php';

$features = sys_get_temp_dir(). '/nino-crm-exercises-start-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Crm', 'Files', 'CrmPortal', 'CrmExercises' ] as $name )
	peCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-exercises-start-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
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

date_default_timezone_set( 'UTC' );

register_shutdown_function( static function() use ( $features ): void {

	foreach( (array) ( $GLOBALS['peSandboxes'] ?? [] ) as $folder )
		peRemove( (string) $folder );

	peRemove( $features );
} );

$GLOBALS['peMails'] = [];
$GLOBALS['peSet'] = [ '/nino/mail/cap' => 1000000 ];

/**	What a hostile value of the owner or of a client looks like: every mark of markup, of a shortcode and of a placeholder in it	*/
const PS_WILD = '[x] [[y]] <i>z</i> {w} {{v}}';

/**	What the page has of it: the bracket is an entity, the tag is escaped, the braces stay as they are	*/
const PS_SHOWN = '&#91;x] &#91;&#91;y]] &lt;i&gt;z&lt;/i&gt; {w} {{v}}';

/**
 *	The hook of a request that sets the clock of the portal and the zone of the site: what "today" is
 *
 *	@param		string		$utc					The moment, in UTC
 *	@param		string		$zone
 *
 *	@return 	callable
 */
function psAt( string $utc, string $zone = 'Europe/Berlin' ): callable {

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
function psView( string $where, array $owner, int $client, string $view ): bool {

	$plan = peBody( $where, $owner, 'crm-exercises/plan', [ 'client' => $client ] );

	return ( peBody( $where, $owner, 'crm-exercises/plan-save', [ 'client' => $client, 'was' => (string) ( $plan['plan']['changed'] ?? '' ), 'view' => $view, 'text' => (string) ( $plan['plan']['text'] ?? '' ) ] )['plan']['view'] ?? '' ) === $view;
}

/**
 *	The card of the exercises on a start page
 *
 *	@param		array 		$r						As peServe() answers
 *	@param		string		$name					The data-card of the card
 *
 *	@return 	string										'' where the page has none
 */
function psCard( array $r, string $name = 'exercises' ): string {

	return preg_match( '~<article class="crm-start__card[^"]*" data-card="'. preg_quote( $name, '~' ). '">.*?</article>~s', (string) $r[2], $found ) === 1 ? $found[0] : '';
}

/**
 *	The rows of a card: the address, the title as the page has it (an entity is an entity), whether the row says Erledigt with its icon, whether it says Offen, and the line under the title
 *
 *	@param		string		$card
 *
 *	@return 	array
 */
function psRows( string $card ): array {

	preg_match_all( '~<li class="crm-start__row crm-ex__start([^"]*)"><a class="crm-start__link" href="([^"]*)">(.*?)</a></li>~s', $card, $found, PREG_SET_ORDER );

	return array_map( static function( array $one ): array {

		preg_match( '~<span class="crm-start__text">(.*?)</span>~s', $one[3], $title );
		preg_match( '~<span class="crm-start__meta crm-ex__start-text">(.*?)</span>~s', $one[3], $text );

		return [ 'title' => $title[1] ?? '', 'href' => html_entity_decode( $one[2] ), 'done' => str_contains( $one[3], 'class="crm-ex__done"' ) && str_contains( $one[3], '<svg' ), 'todo' => str_contains( $one[3], 'class="crm-ex__todo"' ), 'text' => $text[1] ?? '', 'class' => trim( $one[1] ) ];
	}, $found );
}

/**
 *	The key figure of the exercises over the cards: its value and what stands under it, as the page has them; null where there is none
 *
 *	@param		array 		$r
 *
 *	@return 	array|null
 */
function psTile( array $r ): ?array {

	if( preg_match( '~<li class="crm-kpis__item"><a [^>]*href="([^"]*)"[^>]*data-kpi="exercises"><span class="crm-kpi__label">(.*?)</span><span class="crm-kpi__value">(.*?)</span><span class="crm-kpi__sub">(.*?)</span></a></li>~s', (string) $r[2], $found ) !== 1 )
		return null;

	return [ 'href' => html_entity_decode( $found[1] ), 'label' => $found[2], 'value' => $found[3], 'sub' => $found[4] ];
}

/**
 *	A world: the clients Ada (calendar), Bob (list), Dan (no plan), Cleo (a text and no assignment), Eli (two hundred assignments, a list) and Fay (two hundred that never end, a calendar); the exercises Scales, Arpeggios, Metronome, Rhythm,
 *	Warm up and Chords of hostile marks; and the accounts ann and ann2 (Ada), bob, dan, cleo, eli, fay
 *
 *	@return 	array											[ where, session of the owner, accounts by name, ids of the clients by name, ids of the assignments by name ]
 */
$world = static function( string $name ): array {

	[ $where ] = peWorld( $name, [ 'basis', 'members', 'crm', 'files', 'crm-portal', 'crm-exercises' ] );
	$owner = peOwner( $where );
	$clients = [];

	foreach( [ 'ada' => 'Ada Example', 'bob' => 'Bob Beispiel', 'dan' => 'Dan Dates', 'cleo' => 'Cleo Text', 'eli' => 'Eli Crowd', 'fay' => 'Fay Crowd' ] as $who => $title )
		$clients[$who] = (int) peClient( $where, $owner, $title )['id'];

	foreach( [ [ '00002', 'Scales' ], [ '2', 'Arpeggios' ], [ '00003', 'Metronome' ], [ '00005', 'Rhythm' ], [ '00006', 'Warm up' ], [ '00007', 'Chords '. PS_WILD ] ] as [ $uri, $title ] )
		peExercise( $where, $owner, $uri, $title, 'About '. $title );

	$ada = pePlan( $where, $owner, $clients['ada'], [
		[ '00002', [ 'text' => 'Slowly' ] ],
		[ '2', [ 'day' => '2026-12-18' ] ],
		[ '00005', [ 'day' => '2026-12-16', 'rhythm' => 'daily', 'times' => 3 ] ],
		[ '00006', [ 'day' => '2026-12-01', 'rhythm' => 'daily', 'times' => 0 ] ],
		[ '00003', [ 'mode' => 'permanent' ] ],
	] );
	$bob = pePlan( $where, $owner, $clients['bob'], [ [ '00002', [ 'text' => 'Evenly' ] ], [ '2', [] ], [ '00003', [ 'mode' => 'permanent' ] ], [ '00007', [ 'text' => 'Text '. PS_WILD ] ] ] );
	psView( $where, $owner, $clients['ada'], 'calendar' );

	$plan = peBody( $where, $owner, 'crm-exercises/plan', [ 'client' => $clients['cleo'] ] );
	peBody( $where, $owner, 'crm-exercises/plan-save', [ 'client' => $clients['cleo'], 'was' => (string) $plan['plan']['changed'], 'view' => 'list', 'text' => 'Only a text' ] );

	$accounts = [];

	foreach( [ 'ann' => 'ada', 'ann2' => 'ada', 'bob' => 'bob', 'dan' => 'dan', 'cleo' => 'cleo', 'eli' => 'eli', 'fay' => 'fay' ] as $who => $client ) {
		$accounts[$who] = peMember( $where, $who, strtolower( (string) peRows( $where, 'SELECT number FROM clients WHERE id = :c', [ 'c' => $clients[$client] ] )[0]['number'] ) );
		$id = $clients[$client];
		peTx( $where, static fn( array &$a ): bool => \Nino\Modules\CrmPortal\Accounts::link( $a, $id, (string) $accounts[$who]['id'] ) );
	}

	return [ $where, $owner, $accounts, $clients, [ 'scales' => $ada[0], 'arp' => $ada[1], 'rhythm' => $ada[2], 'warm' => $ada[3], 'metro' => $ada[4], 'bobScales' => $bob[0], 'bobArp' => $bob[1], 'bobMetro' => $bob[2], 'bobChords' => $bob[3] ] ];
};

echo "The world\n";

[ $where, $owner, $acc, $ids, $item ] = $world( 'ps-main' );
psView( $where, $owner, $ids['fay'], 'calendar' );
check( 'the world starts with no warning or notice of PHP, and the accounts are signed in', ninoWarnings() === [] && $acc['ann']['session'] !== [] && $acc['ann2']['session'] !== [] && $acc['bob']['session'] !== [] && $acc['fay']['session'] !== [] && count( array_filter( $item ) ) === 9 );
check( 'the unit made the parts of the card and the words of the start page in both languages', is_file( $where. '/private/templates/crm-exercises-portal/start-row.tpl' ) === true && is_file( $where. '/private/templates/crm-exercises-portal/live.tpl' ) === true
	&& str_contains( (string) @file_get_contents( $where. '/private/text/de_DE.php' ), '/feature/crm-exercises/tile/open-one' ) === true && str_contains( (string) @file_get_contents( $where. '/private/text/en_US.php' ), '/feature/crm-exercises/tile/open-one' ) === true );

/**	The start page for an account ('' for a visitor), with the clock at a moment	*/
$start = static function( string $who, string $utc = '2026-12-16 10:00:00', array $o = [], string $uri = '/portal' ) use ( &$where, &$acc ): array {

	$session = $who === '' ? [] : $acc[$who]['session'];

	return peServe( $where, $session, $uri, 'GET', [], $o + [ 'hook' => psAt( $utc ) ] );
};
$post = static function( string $who, array $fields, array $o = [] ) use ( &$where, &$acc ): array {

	$session = $who === '' ? [] : $acc[$who]['session'];

	return peServe( $where, $session, '/.crm/exercises/done', 'POST', $fields, $o );
};
$mark = static fn( int $item, string $day = '' ): array => [ 'item' => (string) $item, 'day' => $day, 'on' => '1' ];
$marks = static function() use ( &$where ): array {

	return array_map( static fn( array $row ): array => [ (int) $row['item'], (string) $row['day'] ], peRows( $where, 'SELECT item, day FROM exercise_done ORDER BY item, member_id, day' ) );
};

check( 'the entry of the navigation to the exercises carries a picture: the link has an svg before its word', preg_match( '~<a class="crm-nav__link"[^>]*href="/portal/exercises"[^>]*><svg.*?</svg><span class="crm-nav__text">'. preg_quote( shippedWord( '/_nino/webpage/portal/exercises/name' ), '~' ). '</span>~s', (string) $start( 'ann' )[2] ) === 1 );

echo "A plan that is a calendar\n";

// 2026-12-16 is a Wednesday: Scales (no day), Rhythm (daily from the 16th, three times), Warm up (daily from the 1st) and Metronome (permanent) are due; Arpeggios are due on the 18th
$page = $start( 'ann' );
$card = psCard( $page );
$rows = psRows( $card );
$tile = psTile( $page );
check( 'the start page is there with the card of the exercises under the title of its own and the key figure over the cards', $page[0] === 200 && str_contains( $card, '<span>'. shippedWord( '/feature/crm-exercises/card/title' ). '</span>' ) && $tile !== null && $tile['label'] === shippedWord( '/feature/crm-exercises/tile/label' ) );
check( 'the card lists the exercises of today in the order of the plan: Scales, Rhythm, Warm up and the permanent Metronome - not Arpeggios, which are due on the 18th', array_column( $rows, 'title' ) === [ 'Scales', 'Rhythm', 'Warm up', 'Metronome' ] );
check( 'the ones that are ticked off and not done say "Offen", the permanent one says nothing of a state', array_column( $rows, 'todo' ) === [ true, true, true, false ] && array_column( $rows, 'done' ) === [ false, false, false, false ] );
check( 'every line leads to the exercise on the page of today, to the place of its card: ?day=<today> and the anchor', array_column( $rows, 'href' ) === [ '/portal/exercises?day=2026-12-16#exercise-'. $item['scales'], '/portal/exercises?day=2026-12-16#exercise-'. $item['rhythm'], '/portal/exercises?day=2026-12-16#exercise-'. $item['warm'], '/portal/exercises?day=2026-12-16#exercise-'. $item['metro'] ] );
check( 'the card ends with the way to all of them', str_contains( $card, '<a class="crm-start__more" href="/portal/exercises">'. shippedWord( '/feature/crm-exercises/card/all' ). '</a>' ) );
check( 'the key figure says 0 of 3 today - the permanent exercise is not one to tick off - and leads to the page', $tile === [ 'href' => '/portal/exercises', 'label' => shippedWord( '/feature/crm-exercises/tile/label' ), 'value' => shippedWord( '/feature/crm-exercises/tile/of', [ '{done}' => '0', '{total}' => '3' ] ), 'sub' => shippedWord( '/feature/crm-exercises/tile/today' ) ] ) && str_contains( shippedWord( '/feature/crm-exercises/tile/of' ), '{done}' ) && str_contains( shippedWord( '/feature/crm-exercises/tile/of' ), '{total}' );
check( 'the text of the assignment is the line under its title, as text', $rows[0]['text'] === 'Slowly' && $rows[1]['text'] === '' );

$post( 'ann', $mark( $item['scales'] ) );
$post( 'ann', $mark( $item['rhythm'], '2026-12-16' ) );
$after = $start( 'ann' );
$rowsAfter = psRows( psCard( $after ) );
check( 'what is done is done: the mark of Scales (no day, done on every day) and the mark of Rhythm on the 16th are lines with the icon and the word, Warm up is open - and the key figure is 2 of 3', array_column( $rowsAfter, 'done' ) === [ true, true, false, false ] && array_column( $rowsAfter, 'todo' ) === [ false, false, true, false ] && psTile( $after )['value'] === shippedWord( '/feature/crm-exercises/tile/of', [ '{done}' => '2', '{total}' => '3' ] ) );
check( 'a done line is the dimmed one, a permanent one has neither', str_contains( $rowsAfter[0]['class'], 'crm-ex__start--done' ) === true && $rowsAfter[3]['class'] === '' );

// Yesterday's mark of the daily Warm up does not make today done, and a mark of a day that is not today is not today's
$post( 'ann', $mark( $item['warm'], '2026-12-15' ) );
check( 'the mark of yesterday does not make today done', psRows( psCard( $start( 'ann' ) ) )[2]['done'] === false && psTile( $start( 'ann' ) )['value'] === shippedWord( '/feature/crm-exercises/tile/of', [ '{done}' => '2', '{total}' => '3' ] ) );
$post( 'ann', $mark( $item['warm'], '2026-12-16' ) );
check( 'with the last one done the key figure says 3 of 3, and the card still lists the exercises of today with their states', psTile( $start( 'ann' ) )['value'] === shippedWord( '/feature/crm-exercises/tile/of', [ '{done}' => '3', '{total}' => '3' ] ) && array_column( psRows( psCard( $start( 'ann' ) ) ), 'done' ) === [ true, true, true, false ] );

echo "The days of the zone\n";

// One minute before midnight of Europe/Berlin it is the 15th: Warm up has its mark of the 15th, Rhythm and Arpeggios are not due, Scales is done
$before = $start( 'ann', '2026-12-15 22:59:00' );
check( 'one minute before midnight of the zone it is the 15th: the card has Scales, Warm up and Metronome, with the mark of the 15th on Warm up, and the figure is 2 of 2', array_column( psRows( psCard( $before ) ), 'title' ) === [ 'Scales', 'Warm up', 'Metronome' ] && array_column( psRows( psCard( $before ) ), 'done' ) === [ true, true, false ] && psTile( $before )['value'] === shippedWord( '/feature/crm-exercises/tile/of', [ '{done}' => '2', '{total}' => '2' ] ) && str_contains( (string) psRows( psCard( $before ) )[0]['href'], 'day=2026-12-15' ) );
$midnight = $start( 'ann', '2026-12-15 23:01:00' );
check( 'one minute after it is the 16th, and the card is the card of the 16th', array_column( psRows( psCard( $midnight ) ), 'title' ) === [ 'Scales', 'Rhythm', 'Warm up', 'Metronome' ] && str_contains( (string) psRows( psCard( $midnight ) )[0]['href'], 'day=2026-12-16' ) );
check( 'the clock of the machine is read by nothing: a clock of 2030 is a page of 2030, on which Scales and Warm up are due, Rhythm and Arpeggios are over', array_column( psRows( psCard( $start( 'ann', '2030-01-01 12:00:00' ) ) ), 'title' ) === [ 'Scales', 'Warm up', 'Metronome' ] );
peRun( $where, 'DELETE FROM exercise_done' );

echo "The mark of the list is not a mark of a day\n";

// A dated assignment carries the mark of the list (the day empty) of this account: the calendar reads the mark of today for it, so the card and the figure leave it open
peRun( $where, 'INSERT INTO exercise_done ( item, member_id, day, at ) VALUES ( :i, :m, \'\', \'2026-12-12T08:00:00Z\' )', [ 'i' => $item['rhythm'], 'm' => (string) $acc['ann']['id'] ] );
$wholeMark = $start( 'ann' );
check( 'the mark of the list on a dated assignment (Rhythm) does not make it done today: the card says Offen for it, and the figure is 0 of 3', array_column( psRows( psCard( $wholeMark ) ), 'done' ) === [ false, false, false, false ] && array_column( psRows( psCard( $wholeMark ) ), 'todo' ) === [ true, true, true, false ] && psTile( $wholeMark )['value'] === shippedWord( '/feature/crm-exercises/tile/of', [ '{done}' => '0', '{total}' => '3' ] ) );
peRun( $where, 'DELETE FROM exercise_done' );

echo "What the page gives the script\n";

// The script reads these attributes of the real page; the words and the numbers are the page's
$live = $start( 'ann', '2026-12-16 10:00:00', [], '/portal/exercises' );
$day16 = preg_match( '~<a class="crm-ex__day-link" href="[^"]*day=2026-12-16[^"]*" aria-current="date" data-ex-day="2026-12-16" data-ex-check="(\d+)" data-ex-done="(\d+)">\s*<span class="crm-ex__sr" data-ex-said="([^"]*)" data-ex-said-all="([^"]*)">([^<]*)</span>(.*?)</a>~s', (string) $live[2], $d ) === 1 ? $d : [];
check( 'the real page carries the words of the live region the script says: saved, limit, invalid, missing and failed - each the sentence of the page', str_contains( (string) $live[2], 'role="status" aria-live="polite" data-ex-live data-ex-saved="'. shippedWord( '/feature/crm-exercises/portal/saved' ). '" data-ex-limit="'. shippedWord( '/feature/crm-exercises/portal/state-limit' ). '" data-ex-invalid="'. shippedWord( '/feature/crm-exercises/portal/state-invalid' ). '" data-ex-missing="'. shippedWord( '/feature/crm-exercises/portal/state-missing' ). '" data-ex-failed="'. shippedWord( '/feature/crm-exercises/portal/state-failed' ). '"' ) );
check( 'the day of the overview says how many are to tick off and how many are done - 3 and 0, where it has 4 exercises, one of them permanent - and both sentences for a screen reader, with and without "all done"', $day16 !== [] && $day16[1] === '3' && $day16[2] === '0' && $day16[3] === shippedWord( '/feature/crm-exercises/portal/weekday-3' ). ', 16.12.2026, '. shippedWord( '/feature/crm-exercises/portal/count-many', [ '{count}' => '4' ] ). ', '. shippedWord( '/feature/crm-exercises/portal/today' ) && $day16[4] === shippedWord( '/feature/crm-exercises/portal/weekday-3' ). ', 16.12.2026, '. shippedWord( '/feature/crm-exercises/portal/count-many', [ '{count}' => '4' ] ). ', '. shippedWord( '/feature/crm-exercises/portal/all-done' ). ', '. shippedWord( '/feature/crm-exercises/portal/today' ) && $day16[5] === $day16[3] );
check( '...and the sign of the day is there, hidden, with the mark the script finds it by', $day16 !== [] && str_contains( $day16[6], '<span class="crm-ex__day-done" aria-hidden="true" hidden data-ex-sign>' ) );
$formAt = (string) $live[2];
check( 'the form of a card names its parts for the script: the form, the button with its two words, its two faces and its label, and the line for a refusal', str_contains( $formAt, '<form class="crm-ex__form" method="post" action="/.crm/exercises/done" data-ex-form>' ) && str_contains( $formAt, 'data-ex-button data-ex-word-open="'. shippedWord( '/feature/crm-exercises/portal/mark-done' ). '" data-ex-word-done="'. shippedWord( '/feature/crm-exercises/portal/take-back' ). '">' )
	&& str_contains( $formAt, 'data-ex-icon="open">' ) && str_contains( $formAt, ' hidden data-ex-icon="done">' ) && str_contains( $formAt, '<span data-ex-label>'. shippedWord( '/feature/crm-exercises/portal/mark-done' ). '</span>' ) && str_contains( $formAt, 'role="alert" hidden data-ex-problem>' ) && str_contains( $formAt, 'data-ex-problem-text>' ) && str_contains( $formAt, 'data-exercise-item="'. $item['scales']. '"' ) );
$done = $post( 'ann', $mark( $item['scales'] ) );
$after = $start( 'ann', '2026-12-16 10:00:00', [], '/portal/exercises' );
check( 'a day that has something done says it: 1 of 3, and a card that is done has its badge shown and the other face of its button', str_contains( (string) $after[2], 'data-ex-check="3" data-ex-done="1"' ) && str_contains( (string) $after[2], '<span class="crm-ex__done" data-ex-badge>' ) && str_contains( (string) $after[2], ' hidden data-ex-icon="open">' ) && $done[0] === 303 );
peRun( $where, 'DELETE FROM exercise_done' );
psView( $where, $owner, $ids['ada'], 'list' );
$listPage = $start( 'ann', '2026-12-16 10:00:00', [], '/portal/exercises' );
$post( 'ann', $mark( $item['scales'] ) );
$listDone = $start( 'ann', '2026-12-16 10:00:00', [], '/portal/exercises' );
check( 'the list names every row for the script - the assignment it stands for - with a badge that is hidden while the assignment is open and shown when it is done, and carries the words of the live region as the calendar does', preg_match_all( '~<li class="crm-ex__row[^"]*" data-exercise-row="(\d+)">~', (string) $listPage[2], $rowIds ) >= 1 && $rowIds[1] === [ (string) $item['scales'], (string) $item['arp'], (string) $item['rhythm'], (string) $item['warm'], (string) $item['metro'] ]
	&& str_contains( (string) $listPage[2], '<span class="crm-ex__done" hidden data-ex-badge>' ) && str_contains( (string) $listDone[2], 'crm-ex__row--done" data-exercise-row="'. $item['scales']. '">' ) && str_contains( (string) $listPage[2], 'data-ex-live data-ex-saved="'. shippedWord( '/feature/crm-exercises/portal/saved' ). '"' ) && str_contains( (string) $listPage[2], 'data-ex-form' ) );
peRun( $where, 'DELETE FROM exercise_done' );
psView( $where, $owner, $ids['ada'], 'calendar' );

echo "Two accounts of one client\n";

$post( 'ann', $mark( $item['scales'] ) );
$mineAnn = psTile( $start( 'ann' ) )['value'];
$mineAnn2 = psTile( $start( 'ann2' ) )['value'];
check( 'the mark of one account is the mark of that account: ann has 1 of 3 and ann2 has none', $mineAnn === shippedWord( '/feature/crm-exercises/tile/of', [ '{done}' => '1', '{total}' => '3' ] ) && $mineAnn2 === shippedWord( '/feature/crm-exercises/tile/of', [ '{done}' => '0', '{total}' => '3' ] ) && array_column( psRows( psCard( $start( 'ann2' ) ) ), 'done' ) === [ false, false, false, false ] );
$post( 'ann2', $mark( $item['scales'] ) );
$post( 'ann2', $mark( $item['rhythm'], '2026-12-16' ) );
check( 'each counts its own: ann2 has 2 of 3 and ann still 1 of 3', psTile( $start( 'ann2' ) )['value'] === shippedWord( '/feature/crm-exercises/tile/of', [ '{done}' => '2', '{total}' => '3' ] ) && psTile( $start( 'ann' ) )['value'] === shippedWord( '/feature/crm-exercises/tile/of', [ '{done}' => '1', '{total}' => '3' ] ) );
// A mark of an account that does not belong to the client any more is no mark: the join on the accounts the portal holds
$other = (string) $acc['bob']['id'];
peRun( $where, 'INSERT INTO exercise_done ( item, member_id, day, at ) VALUES ( :i, :m, \'\', \'2026-12-12T08:00:00Z\' )', [ 'i' => $item['warm'], 'm' => $other ] );
peRun( $where, 'INSERT INTO exercise_done ( item, member_id, day, at ) VALUES ( :i, :m, \'2026-12-16\', \'2026-12-12T08:00:00Z\' )', [ 'i' => $item['warm'], 'm' => $other ] );
check( 'the marks of an account of another client on the assignment of this one are read by nobody: ann still has 1 of 3, and the page is drawn', psTile( $start( 'ann' ) )['value'] === shippedWord( '/feature/crm-exercises/tile/of', [ '{done}' => '1', '{total}' => '3' ] ) && ninoWarnings() === [] );
peRun( $where, 'DELETE FROM exercise_done' );

// The same two accounts with the plan turned to the list: the marks of the list are read for the account as well
psView( $where, $owner, $ids['ada'], 'list' );
$post( 'ann', $mark( $item['scales'] ) );
check( 'in the list the mark of one account is that account\'s: ann has Scales done and 3 to do, ann2 has all 4 to do (the permanent one is none of them)', psTile( $start( 'ann' ) )['value'] === '3' && psTile( $start( 'ann2' ) )['value'] === '4' && array_column( psRows( psCard( $start( 'ann2' ) ) ), 'title' )[0] === 'Scales' );
peRun( $where, 'DELETE FROM exercise_done' );
psView( $where, $owner, $ids['ada'], 'calendar' );

echo "Nothing to say\n";

$planless = $start( 'dan' );
check( 'a client with no plan has neither the card nor the figure, and no sentence of "no plan" on the start page', $planless[0] === 200 && psCard( $planless ) === '' && psTile( $planless ) === null && str_contains( (string) $planless[2], 'data-card="exercises"' ) === false && str_contains( (string) $planless[2], shippedPiece( '/feature/crm-exercises/portal/empty' ) ) === false );
$text = $start( 'cleo' );
check( 'a client with a text for the page and no assignment has neither', $text[0] === 200 && psCard( $text ) === '' && psTile( $text ) === null );
$visitor = $start( '' );
check( 'a visitor has neither the card nor the figure nor an error: the page asks them to sign in', $visitor[0] !== 500 && psCard( $visitor ) === '' && psTile( $visitor ) === null );

peRun( $where, 'UPDATE exercise_items SET mode = \'permanent\' WHERE client_id = :c', [ 'c' => $ids['ada'] ] );
$permanent = $start( 'ann' );
check( 'a plan with permanent assignments only has nothing to tick off: the card lists them - an exercise is an exercise - and the key figure says nothing', array_column( psRows( psCard( $permanent ) ), 'title' ) === [ 'Scales', 'Rhythm', 'Warm up', 'Metronome' ] && psTile( $permanent ) === null && array_filter( array_column( psRows( psCard( $permanent ) ), 'todo' ) ) === [] );
peRun( $where, 'UPDATE exercise_items SET mode = \'check\' WHERE client_id = :c AND id <> :m', [ 'c' => $ids['ada'], 'm' => $item['metro'] ] );

// Every assignment of the plan due once on the 18th: nothing is due today
peRun( $where, 'UPDATE exercise_items SET rhythm = \'once\', times = 0, day = \'2026-12-18\' WHERE client_id = :c', [ 'c' => $ids['ada'] ] );
$empty = $start( 'ann' );
check( 'nothing due today: neither the card nor the figure - and on the 18th, when all five are due, the card has them and the figure is 0 of 4', psCard( $empty ) === '' && psTile( $empty ) === null && $empty[0] === 200
	&& array_column( psRows( psCard( $start( 'ann', '2026-12-18 10:00:00' ) ) ), 'title' ) === [ 'Scales', 'Arpeggios', 'Rhythm', 'Warm up', 'Metronome' ] && psTile( $start( 'ann', '2026-12-18 10:00:00' ) )['value'] === shippedWord( '/feature/crm-exercises/tile/of', [ '{done}' => '0', '{total}' => '4' ] ) );
peRun( $where, 'UPDATE exercise_items SET day = \'\' WHERE id = :i', [ 'i' => $item['scales'] ] );
peRun( $where, 'UPDATE exercise_items SET rhythm = \'daily\', times = 3, day = \'2026-12-16\' WHERE id = :i', [ 'i' => $item['rhythm'] ] );
peRun( $where, 'UPDATE exercise_items SET rhythm = \'daily\', times = 0, day = \'2026-12-01\' WHERE id = :i', [ 'i' => $item['warm'] ] );
peRun( $where, 'UPDATE exercise_items SET day = \'\' WHERE id = :i', [ 'i' => $item['metro'] ] );

echo "A plan that is a list\n";

$list = $start( 'bob' );
$listCard = psCard( $list );
$listRows = psRows( $listCard );
$listTile = psTile( $list );
check( 'the card lists the exercises that are still to do, in the order of the plan - not the permanent one - each as a link to the assignment with the place of its card', array_column( $listRows, 'title' ) === [ 'Scales', 'Arpeggios', 'Chords '. PS_SHOWN ] && array_column( $listRows, 'href' ) === [ '/portal/exercises?item='. $item['bobScales']. '#exercise-'. $item['bobScales'], '/portal/exercises?item='. $item['bobArp']. '#exercise-'. $item['bobArp'], '/portal/exercises?item='. $item['bobChords']. '#exercise-'. $item['bobChords'] ] );
check( 'a line of the list has no state of its own - everything on it is to do - and the card ends with the way to all of them', array_filter( array_merge( array_column( $listRows, 'done' ), array_column( $listRows, 'todo' ) ) ) === [] && str_contains( $listCard, '<a class="crm-start__more" href="/portal/exercises">'. shippedWord( '/feature/crm-exercises/card/all' ). '</a>' ) );
check( 'the key figure says how many are to do: 3 - and the sentence under it is the plural', $listTile === [ 'href' => '/portal/exercises', 'label' => shippedWord( '/feature/crm-exercises/tile/label' ), 'value' => '3', 'sub' => shippedWord( '/feature/crm-exercises/tile/open-many', [ '{count}' => '3' ] ) ] );
check( 'the text of an assignment is the line under its title', $listRows[0]['text'] === 'Evenly' && $listRows[1]['text'] === '' );

$post( 'bob', $mark( $item['bobScales'] ) );
$post( 'bob', $mark( $item['bobArp'] ) );
$two = $start( 'bob' );
check( 'what is done leaves the list: two of three are done and one is to do - "1 exercise to do" in the singular', array_column( psRows( psCard( $two ) ), 'title' ) === [ 'Chords '. PS_SHOWN ] && psTile( $two )['value'] === '1' && psTile( $two )['sub'] === shippedWord( '/feature/crm-exercises/tile/open-one', [ '{count}' => '1' ] ) );
$post( 'bob', $mark( $item['bobChords'] ) );
$done = $start( 'bob' );
check( 'with everything done there is nothing to do: neither the card nor the figure (the exercises are on their page)', $done[0] === 200 && psCard( $done ) === '' && psTile( $done ) === null );
$post( 'bob', [ 'item' => (string) $item['bobChords'], 'day' => '', 'on' => '0' ] );
check( 'the mark taken back: the exercise is on the card', array_column( psRows( psCard( $start( 'bob' ) ) ), 'title' ) === [ 'Chords '. PS_SHOWN ] );
peRun( $where, 'DELETE FROM exercise_done' );

// More than the card lists: the first five, and the figure counts all
$many = $ids['cleo'];

for( $n = 0; $n < 8; $n++ )
	peRun( $where, 'INSERT INTO exercise_items ( client_id, exercise, position, created ) VALUES ( :c, \'00002\', :p, \'2026-12-12T10:00:00Z\' )', [ 'c' => $many, 'p' => $n ] );

$long = $start( 'cleo' );
check( 'the card lists the first five of eight that are to do, as every card of the start page does, and the figure counts all eight', count( psRows( psCard( $long ) ) ) === 5 && psTile( $long )['value'] === '8' && psTile( $long )['sub'] === shippedWord( '/feature/crm-exercises/tile/open-many', [ '{count}' => '8' ] ) );
peRun( $where, 'DELETE FROM exercise_items WHERE client_id = :c', [ 'c' => $many ] );

echo "An exercise that is gone, a type that cannot be read\n";

peRun( $where, 'INSERT INTO exercise_items ( client_id, exercise, position, created ) VALUES ( :c, \'00099\', 9, \'2026-12-12T10:00:00Z\' )', [ 'c' => $ids['bob'] ] );
peRun( $where, 'INSERT INTO exercise_items ( client_id, exercise, position, created ) VALUES ( :c, \'00099\', 9, \'2026-12-12T10:00:00Z\' )', [ 'c' => $ids['ada'] ] );
$gone = $start( 'bob' );
check( 'an assignment whose exercise is gone from the type is no line and no count: the page of the list is as it was', array_column( psRows( psCard( $gone ) ), 'title' ) === array_column( $listRows, 'title' ) && psTile( $gone )['value'] === '3' && ninoWarnings() === [] );
$goneCalendar = $start( 'ann', '2026-12-18 10:00:00' );
check( '...and in the calendar the same: no line, no count', array_column( psRows( psCard( $goneCalendar ) ), 'title' ) === [ 'Scales', 'Arpeggios', 'Rhythm', 'Warm up', 'Metronome' ] && psTile( $goneCalendar )['value'] === shippedWord( '/feature/crm-exercises/tile/of', [ '{done}' => '0', '{total}' => '4' ] ) );
peRun( $where, 'DELETE FROM exercise_items WHERE exercise = \'00099\'' );

$type = (string) file_get_contents( $where. '/private/elements/crm-exercises.php' );
file_put_contents( $where. '/private/elements/crm-exercises.php', "<?php\nreturn 'broken';\n" );
$broken = $start( 'bob' );
$brokenCalendar = $start( 'ann' );
file_put_contents( $where. '/private/elements/crm-exercises.php', $type );
check( 'a type that cannot be read: the page is drawn, the card and the figure say nothing - not "no plan", not "nothing to do" - and there is no warning of PHP', $broken[0] === 200 && psCard( $broken ) === '' && psTile( $broken ) === null && $brokenCalendar[0] === 200 && psCard( $brokenCalendar ) === '' && psTile( $brokenCalendar ) === null
	&& str_contains( (string) $broken[2], 'data-card="exercises"' ) === false && str_contains( (string) $broken[2], shippedPiece( '/feature/crm-exercises/portal/unavailable' ) ) === false && ninoWarnings() === [] );
check( '...and with the type whole the card is back', psCard( $start( 'bob' ) ) !== '' && psTile( $start( 'bob' ) ) !== null );

echo "Typed values are text\n";

$wild = $start( 'bob' );
$wildCard = psCard( $wild );
check( 'a title with brackets, tags and placeholders is text in the card: every mark is an entity, nothing of it is a tag, a shortcode or a place that is filled twice', str_contains( $wildCard, 'Chords '. PS_SHOWN ) && str_contains( $wildCard, '<i>' ) === false && ninoWarnings() === [] );
peRun( $where, 'UPDATE exercise_items SET text = :t WHERE id = :i', [ 't' => 'Text '. PS_WILD, 'i' => $item['bobScales'] ] );
$wildText = psRows( psCard( $start( 'bob' ) ) );
check( 'the text of an assignment with the same marks is text in the line under the title', $wildText[0]['text'] === 'Text '. PS_SHOWN && str_contains( psCard( $start( 'bob' ) ), '<i>' ) === false );
peRun( $where, 'UPDATE exercise_items SET text = \'Evenly\' WHERE id = :i', [ 'i' => $item['bobScales'] ] );

echo "Both languages\n";

$english = $start( 'bob', '2026-12-16 10:00:00', [ 'locale' => 'en_US' ] );
$englishCard = psCard( $english );
check( 'in English the card, the way to the rest and the figure have English words and no key of a text', str_contains( $englishCard, '<span>'. shippedWord( '/feature/crm-exercises/card/title', [], 'en_US' ). '</span>' ) && shippedWord( '/feature/crm-exercises/card/title', [], 'en_US' ) !== shippedWord( '/feature/crm-exercises/card/title' ) && str_contains( $englishCard, '>'. shippedWord( '/feature/crm-exercises/card/all', [], 'en_US' ). '</a>' ) && psTile( $english ) === [ 'href' => '/portal/exercises', 'label' => shippedWord( '/feature/crm-exercises/tile/label', [], 'en_US' ), 'value' => '3', 'sub' => shippedWord( '/feature/crm-exercises/tile/open-many', [ '{count}' => '3' ], 'en_US' ) ] && preg_match( '~\[\[|/feature/crm-exercises/~', $englishCard ) === 0 );
$englishCalendar = $start( 'ann', '2026-12-16 10:00:00', [ 'locale' => 'en_US' ] );
check( 'in English the calendar says "0 of 3" and "done today", and a line that is to do says "To do"', psTile( $englishCalendar )['value'] === shippedWord( '/feature/crm-exercises/tile/of', [ '{done}' => '0', '{total}' => '3' ], 'en_US' ) && psTile( $englishCalendar )['sub'] === shippedWord( '/feature/crm-exercises/tile/today', [], 'en_US' ) && psRows( psCard( $englishCalendar ) )[0]['todo'] === true && str_contains( psCard( $englishCalendar ), '>'. shippedWord( '/feature/crm-exercises/portal/todo', [], 'en_US' ). '</span>' ) );

echo "The news since the last visit\n";

// The mark is the sign-in before this one: what an assignment made after it is new
peRun( $where, 'UPDATE exercise_items SET created = \'2026-12-09T10:00:00Z\'' );
peRun( $where, 'UPDATE exercise_items SET created = \'2026-12-11T10:00:00Z\' WHERE id IN ( :a, :b )', [ 'a' => $item['scales'], 'b' => $item['arp'] ] );
peRun( $where, 'UPDATE exercise_items SET created = \'2026-12-11T10:00:00Z\' WHERE id = :b', [ 'b' => $item['bobScales'] ] );
$visit = static function( string $who, string $before ) use ( &$where, &$acc ): void {

	peRun( $where, 'UPDATE client_accounts SET visited_before = :b WHERE member_id = :m', [ 'b' => $before, 'm' => (string) $acc[$who]['id'] ] );
};
$news = static fn( array $r ): array => array_map( static fn( array $row ): array => [ $row['title'], $row['href'] ], psRows( preg_replace( '~class="crm-start__row"~', 'class="crm-start__row crm-ex__start"', psCard( $r, 'fresh' ) ) ) );

$visit( 'ann', '' );
check( 'at the first visit - no mark - nothing is new, not everything', $news( $start( 'ann' ) ) === [] );
$visit( 'ann', '2026-12-10T10:00:00Z' );
check( 'the two assignments made after the visit before this one are new: "2 new exercises", a link to the page of the exercises', $news( $start( 'ann' ) ) === [ [ shippedWord( '/feature/crm-exercises/fresh/exercises-many', [ '{count}' => '2' ] ), '/portal/exercises' ] ] );
$visit( 'ann', '2026-12-11T10:00:00Z' );
check( 'one that was made at the very moment of the mark is not new: the same boundary as the documents', $news( $start( 'ann' ) ) === [] );
$visit( 'ann', '2026-12-11T09:59:59Z' );
check( '...and one second before it is: "2 new exercises"', $news( $start( 'ann' ) ) === [ [ shippedWord( '/feature/crm-exercises/fresh/exercises-many', [ '{count}' => '2' ] ), '/portal/exercises' ] ] );
peRun( $where, 'UPDATE exercise_items SET created = \'2026-12-09T10:00:00Z\' WHERE id = :a', [ 'a' => $item['arp'] ] );
check( 'one is "1 new exercise", in the singular', $news( $start( 'ann' ) ) === [ [ shippedWord( '/feature/crm-exercises/fresh/exercises-one', [ '{count}' => '1' ] ), '/portal/exercises' ] ] );
check( 'in English "1 new exercise"', $news( $start( 'ann', '2026-12-16 10:00:00', [ 'locale' => 'en_US' ] ) ) === [ [ shippedWord( '/feature/crm-exercises/fresh/exercises-one', [ '{count}' => '1' ], 'en_US' ), '/portal/exercises' ] ] );
peRun( $where, 'UPDATE exercise_items SET created = \'2026-12-11T10:00:00Z\' WHERE id = :a', [ 'a' => $item['arp'] ] );

peRun( $where, 'INSERT INTO exercise_items ( client_id, exercise, position, created ) VALUES ( :c, \'00099\', 9, \'2026-12-12T10:00:00Z\' )', [ 'c' => $ids['ada'] ] );
check( 'an assignment whose exercise is not there is not news', $news( $start( 'ann' ) ) === [ [ shippedWord( '/feature/crm-exercises/fresh/exercises-many', [ '{count}' => '2' ] ), '/portal/exercises' ] ] );
peRun( $where, 'DELETE FROM exercise_items WHERE exercise = \'00099\'' );

$visit( 'bob', '2026-12-10T10:00:00Z' );
check( 'the assignments of another client are that client\'s: bob has one that is new, ann two', $news( $start( 'bob' ) ) === [ [ shippedWord( '/feature/crm-exercises/fresh/exercises-one', [ '{count}' => '1' ] ), '/portal/exercises' ] ] && $news( $start( 'ann' ) ) === [ [ shippedWord( '/feature/crm-exercises/fresh/exercises-many', [ '{count}' => '2' ] ), '/portal/exercises' ] ] );
$visit( 'ann2', '2026-12-10T10:00:00Z' );
check( 'the other account of the client has the same news by its own mark: the news are the client\'s, the mark is the account\'s', $news( $start( 'ann2' ) ) === [ [ shippedWord( '/feature/crm-exercises/fresh/exercises-many', [ '{count}' => '2' ] ), '/portal/exercises' ] ] );

// The sign-in that follows moves the mark: what the client saw is not new any more
peRun( $where, 'UPDATE client_accounts SET visited = :v WHERE member_id = :m', [ 'v' => '2026-12-14T08:00:00Z', 'm' => (string) $acc['ann']['id'] ] );
peTx( $where, static function( array &$a ) use ( $acc ): bool {

	\Nino\Modules\CrmPortal\Accounts::visit( $a, (string) $acc['ann']['id'] );

	return true;
} );
check( 'after the next sign-in the mark is the visit before it: the assignments of the 11th were seen, and nothing is new', $news( $start( 'ann' ) ) === [] );

echo "The statements of the start page\n";

// Two hundred assignments next to a few: the page reads each thing once, for a list and for a calendar
for( $n = 0; $n < 200; $n++ ) {
	peRun( $where, 'INSERT INTO exercise_items ( client_id, exercise, position, created ) VALUES ( :c, :e, :p, \'2026-12-12T10:00:00Z\' )', [ 'c' => $ids['eli'], 'e' => $n % 2 === 0 ? '00002' : '2', 'p' => $n ] );
	peRun( $where, 'INSERT INTO exercise_items ( client_id, exercise, position, day, rhythm, times, created ) VALUES ( :c, :e, :p, :d, :r, 0, \'2026-12-12T10:00:00Z\' )', [ 'c' => $ids['fay'], 'e' => $n % 2 === 0 ? '00002' : '2', 'p' => $n, 'd' => $n % 10 === 0 ? '' : '2026-11-'. sprintf( '%02d', 1 + $n % 28 ), 'r' => $n % 10 === 0 ? 'once' : 'daily' ] );
}

peRun( $where, 'INSERT INTO exercise_done ( item, member_id, day, at ) SELECT id, :m, \'\', \'2026-12-12T08:00:00Z\' FROM exercise_items WHERE client_id = :c AND id % 3 = 0', [ 'c' => $ids['eli'], 'm' => (string) $acc['eli']['id'] ] );
peRun( $where, 'INSERT INTO exercise_done ( item, member_id, day, at ) SELECT id, :m, CASE WHEN day = \'\' THEN \'\' ELSE \'2026-12-16\' END, \'2026-12-12T08:00:00Z\' FROM exercise_items WHERE client_id = :c AND id % 3 = 0', [ 'c' => $ids['fay'], 'm' => (string) $acc['fay']['id'] ] );
$visit( 'eli', '2026-12-10T10:00:00Z' );
$visit( 'fay', '2026-12-10T10:00:00Z' );
$visit( 'bob', '2026-12-10T10:00:00Z' );
$visit( 'ann', '2026-12-10T10:00:00Z' );
$count = static function( string $who ) use ( &$where, &$acc ): array {

	$session = $acc[$who]['session'];
	$r = peServe( $where, $session, '/portal', 'GET', [], [ 'hook' => static function( array &$a ): void {

		psAt( '2026-12-16 10:00:00' )( $a );
		\Nino\Modules\Crm\Db::pdo( $a )->setAttribute( \PDO::ATTR_STATEMENT_CLASS, [ PeCounting::class ] );
		PeCounting::$count = 0;
	} ] );

	return [ PeCounting::$count, $r ];
};
[ $listFew, ] = $count( 'bob' );
[ $listCrowd, $listPage ] = $count( 'eli' );
[ $calendarFew, ] = $count( 'ann' );
[ $calendarCrowd, $calendarPage ] = $count( 'fay' );
echo "  --  the start page runs ". $listFew. " statements for a list of a few assignments, ". $listCrowd. " for two hundred; ". $calendarFew. " for a calendar of a few, ". $calendarCrowd. " for two hundred that never end\n";
check( 'the start page of a list of two hundred assignments runs as many statements as that of a few - the type, the plan, the assignments, the marks of the account and the news, each once', $listFew > 0 && $listCrowd === $listFew && ninoWarnings() === [] );
check( '...and the same for a calendar of two hundred that never end', $calendarFew > 0 && $calendarCrowd === $calendarFew );
$listDone = (int) peRows( $where, 'SELECT COUNT(*) AS n FROM exercise_done d JOIN exercise_items i ON i.id = d.item WHERE i.client_id = :c', [ 'c' => $ids['eli'] ] )[0]['n'];
$calendarDone = (int) peRows( $where, 'SELECT COUNT(*) AS n FROM exercise_done d JOIN exercise_items i ON i.id = d.item WHERE i.client_id = :c', [ 'c' => $ids['fay'] ] )[0]['n'];
check( 'and the card and the figure are of the two hundred: five lines of the list and as many to do as are not done; in the calendar five lines of today and the figure over the two hundred that are due', $listDone > 60 && count( psRows( psCard( $listPage ) ) ) === 5 && psTile( $listPage )['value'] === (string) ( 200 - $listDone ) && count( psRows( psCard( $calendarPage ) ) ) === 5 && psTile( $calendarPage )['value'] === $calendarDone. ' von 200' );
check( '...with the news of the two hundred counted in one question: "200 new exercises"', $news( $listPage ) === [ [ shippedWord( '/feature/crm-exercises/fresh/exercises-many', [ '{count}' => '200' ] ), '/portal/exercises' ] ] );

echo "Done\n";

echo "\n";
foreach( (array) ( $GLOBALS['peSandboxes'] ?? [] ) as $folder )
	peRemove( (string) $folder );

peRemove( $features );
$a = peRequest( ninoSandboxDir( ninoSandbox( 'end' ) ) );
ninoDone( $a );

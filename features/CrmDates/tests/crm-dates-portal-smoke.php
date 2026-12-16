<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-dates-portal-smoke.php		The dates of a client in the REAL portal, over real requests: the page /portal/dates for an account of the portal - only the dates of its own group, soonest first, a date that is running and
 *																a day that lasts all day in it, the place, the link that puts a date into a calendar app and the subscription in the head of the page -, the calendar file of a date of another group,
 *																the visitor, the account with no right and the account whose gate step is pending, the card and the key figure of the next date on the start page, the zone of the site, the values
 *																that must not become markup, the client that is switched off, a group that is no slug, and the project with the portal switched off or removed (no page, no route answer, no place in
 *																the portal, the surface of the CRM as it is), in both orders in which the two packages are switched on.
 *
 *	Usage: php features/CrmDates/tests/crm-dates-portal-smoke.php
 *	       NINO_ROOT=../nino php features/CrmDates/tests/crm-dates-portal-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/portal-world.php';

$features = sys_get_temp_dir(). '/nino-crm-dates-portal-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Events', 'Crm', 'CrmDates', 'CrmPortal' ] as $name )
	pdCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-dates-portal-smoke.php names its own features directory\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

date_default_timezone_set( 'UTC' );

register_shutdown_function( static function() use ( $features ): void {

	foreach( (array) ( $GLOBALS['pdSandboxes'] ?? [] ) as $folder )
		pdRemove( (string) $folder );

	pdRemove( $features );
} );

$GLOBALS['pdMails'] = [];
$clock = static fn( string $utc ): array => [ \Nino\Modules\Events::CLOCK => ( new \DateTimeImmutable( $utc, new \DateTimeZone( 'UTC' ) ) )->getTimestamp() ];
$GLOBALS['pdSet'] = $clock( '2026-12-05T12:00' );

/**	The slugs of the dates a page lists, in the order of the page	*/
$slugs = static fn( array $r ): array => preg_match_all( '~data-date="([^"]*)"~', (string) $r[2], $found ) > 0 ? $found[1] : [];
$has = static fn( array $r, string $needle ): bool => str_contains( (string) $r[2], $needle );

// The words of the feature, as its text file has them: what a page says is held against them, and no wording is spelled out here. $word() is the text of a key with its
// placeholders filled, $piece() the longest run of it between its placeholders - what a page shows of it whatever is put in
$words = include dirname( __DIR__ ). '/install/text/de_DE.php';
$word = static fn( string $name, array $with = [] ): string => strtr( (string) $words['[[/feature/crm-dates/'. $name. ']]'], $with );
$wordsEn = include dirname( __DIR__ ). '/install/text/en_US.php';
$wordEn = static fn( string $name ): string => (string) $wordsEn['[[/feature/crm-dates/'. $name. ']]'];
$piece = static function( string $name ) use ( $words ): string {
	$parts = preg_split( '~\{[a-z-]+\}|%[sdn]~', (string) $words['[[/feature/crm-dates/'. $name. ']]'] ) ?: [ '' ];
	usort( $parts, static fn( string $a, string $b ): int => strlen( $b ) <=> strlen( $a ) );
	return trim( $parts[0] );
};

/**
 *	A world with the clients Ada (K-0001), Bob (K-0002) and Carla (K-0003, switched off), the dates of the suite, and the accounts ann (Ada), bob (Bob) and carl (Carla), linked to their clients
 *
 *	@param		string		$name
 *	@param		array 		$only
 *
 *	@return 	array											[ where, session of the owner, accounts by name ]
 */
$world = static function( string $name, array $only ): array {

	[ $where ] = pdWorld( $name, $only );
	$owner = pdOwner( $where );
	$ids = [];

	foreach( [ 'K-0001' => 'Ada Example', 'K-0002' => 'Bob Beispiel', 'K-0003' => 'Carla Aus', 'K-0004' => 'Dan Dates' ] as $number => $title ) {
		$made = pdBody( $where, $owner, 'crm-clients/save', [ 'name' => $title, 'street' => 'Weg 1', 'zip' => '12345', 'city' => 'Berlin', 'country' => 'DE' ] );
		$ids[$number] = (int) ( $made['client']['id'] ?? 0 );
	}

	$day = static fn( string $start, string $group, string $title, array $more = [] ): array => [ 'title' => $title, 'start' => $start, 'group' => $group ] + $more;

	pdMake( $where, 'ada-running', $day( '2026-12-05T10:00', 'k-0001', 'Running', [ 'end' => '2026-12-05T14:00', 'place' => 'Studio' ] ) );
	pdMake( $where, 'ada-today', $day( '2026-12-05', 'k-0001', 'All day today' ) );
	pdMake( $where, 'ada-soon', $day( '2026-12-07T09:00', 'k-0001', 'Kickoff [x] <b>"q"</b> {{y}}', [ 'end' => '2026-12-07T10:30', 'place' => 'Hall <1> [[z]] "q"' ] ) );
	pdMake( $where, 'ada-multi', $day( '2026-12-08T09:00', 'k-0001', 'Workshop', [ 'end' => '2026-12-10T17:00' ] ) );
	pdMake( $where, 'ada-later', $day( '2026-12-24T18:00', 'k-0001', 'Christmas' ) );
	pdMake( $where, '20261224', $day( '2026-12-24T19:00', 'k-0001', 'Digits only' ) );
	pdMake( $where, 'ada-upper', $day( '2026-12-25T10:00', 'K-0001', 'Group in capitals' ) );
	pdMake( $where, 'ada-spaced', $day( '2026-12-26T10:00', ' k-0001 ', 'Group with spaces' ) );
	pdMake( $where, 'ada-far', $day( '2027-06-01T10:00', 'k-0001', 'Far away' ) );
	pdMake( $where, 'ada-farther', $day( '2028-06-01T10:00', 'k-0001', 'Too far away' ) );
	pdMake( $where, 'ada-past', $day( '2026-11-10T09:00', 'k-0001', 'Earlier', [ 'end' => '2026-11-10T10:00' ] ) );
	pdMake( $where, 'ada-yesterday', $day( '2026-12-04', 'k-0001', 'Yesterday all day' ) );
	pdMake( $where, 'dan-past', $day( '2026-11-01T10:00', 'k-0004', 'Dans old date', [ 'end' => '2026-11-01T11:00' ] ) );
	pdMake( $where, 'bob-soon', $day( '2026-12-06T10:00', 'k-0002', 'Bobs date' ) );
	pdMake( $where, 'carl-soon', $day( '2026-12-06T11:00', 'k-0003', 'Carlas date' ) );
	pdMake( $where, 'open-house', $day( '2026-12-06T12:00', '', 'Open house' ) );
	pdMake( $where, 'team', $day( '2026-12-06T13:00', 'team', 'Team day' ) );
	pdMake( $where, 'typed', $day( '2026-12-06T14:00', '!!!', 'Typed group' ) );
	pdMake( $where, 'ada-by-hand', $day( '2026-12-06T15:00', 'k-0001', 'Made by hand' ), false );
	pdMake( $where, 'open-with-row', $day( '2026-12-06T17:00', '', 'Open date with a row' ), false );
	pdMake( $where, 'swapped', $day( '2026-12-06T16:00', 'k-0002', 'Group of Bob' ), false );

	$a = pdRequest( $where, $owner );
	\Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO crm_dates ( name, client_id ) VALUES ( :name, :client )', [ 'name' => 'swapped', 'client' => $ids['K-0001'] ] );
	\Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO crm_dates ( name, client_id ) VALUES ( :name, :client )', [ 'name' => 'open-with-row', 'client' => $ids['K-0001'] ] );
	\Nino\Modules\Crm\Db::close( $a );

	$accounts = [];

	foreach( [ 'ann' => 'K-0001', 'bob' => 'K-0002', 'carl' => 'K-0003', 'dan' => 'K-0004' ] as $who => $number ) {
		$accounts[$who] = pdMember( $where, $who, strtolower( $number ) );
		$a = pdRequest( $where, $owner );
		\Nino\Modules\CrmPortal\Accounts::link( $a, $ids[$number], $accounts[$who]['id'] );
		\Nino\Modules\Crm\Db::close( $a );
	}

	// A member of the group of Ada whose account no client holds
	$accounts['eve'] = pdMember( $where, 'eve', 'k-0001' );

	pdBody( $where, $owner, 'crm-clients/active', [ 'id' => (string) $ids['K-0003'], 'active' => false ] );

	return [ $where, $owner, $accounts, $ids ];
};

echo "The world\n";

[ $where, $owner, $acc, $ids ] = $world( 'pd-a', [ 'basis', 'members', 'events', 'crm', 'crm-portal', 'crm-dates' ] );
check( 'the world starts with no warning or notice of PHP and the accounts are signed in', ninoWarnings() === [] && $acc['ann']['session'] !== [] && $acc['bob']['session'] !== [] && $acc['carl']['session'] !== [] );

$serve = static function( string $who, string $uri, array $o = [] ) use ( &$where, &$acc ): array {

	$session = $who === '' ? [] : $acc[$who]['session'];
	$r = pdServe( $where, $session, $uri, 'GET', [], $o );

	return $r;
};

$S = static fn( string $who ): array => $acc[$who]['session'];

$next = static function( array $r ) use ( $has ): array {

	return preg_match( '~data-kpi="dates"[^>]*><span class="crm-kpi__label">([^<]*)</span><span class="crm-kpi__value">([^<]*)</span><span class="crm-kpi__sub">([^<]*)</span>~', (string) $r[2], $found ) === 1 ? array_slice( $found, 1 ) : [];
};
/**	A second solo tile makes the row of key figures stand, as the figure of the files does where Files is on: the probe is an entry of the portal's own register	*/
$withRow = [ 'hook' => static function( array &$a ): void {

	$a['./crm/portal/slots']['tile']['probe'] = [ 'package' => 'crm-dates', 'key' => 'probe', 'label' => '/feature/crm-dates/tile/label', 'tile' => static fn(): array => [ 'href' => '/portal', 'value' => '1', 'sub' => '' ], 'rank' => 100, 'solo' => true ];
} ];

echo "The page of the dates\n";

$page = $serve( 'ann', '/portal/dates' );
$expected = [ 'ada-today', 'ada-running', 'ada-soon', 'ada-multi', 'ada-later', '20261224', 'ada-upper', 'ada-spaced', 'ada-far' ];
check( 'an account sees the dates of its group that are not over, soonest first: a day that lasts all day today, the date that is running, and the ones that follow - and nothing of the past', $page[0] === 200 && $slugs( $page ) === $expected );
check( 'it sees no date of another client, of the group of Members, of a group that is no slug, of none, none that was made by hand with no row, none a row names for an element of another group or of none, and none beyond the days Events looks ahead',
	array_intersect( $slugs( $page ), [ 'bob-soon', 'carl-soon', 'open-house', 'team', 'typed', 'ada-by-hand', 'swapped', 'open-with-row', 'ada-farther', 'ada-past', 'ada-yesterday', 'dan-past' ] ) === [] );
check( 'the page is the page of the portal: the head with its title, the entry of the navigation marked as the page, the style of the package linked, and nothing said to the log',
	trim( (string) $words['[[/_nino/webpage/portal/dates/title]]'] ) !== '' && $has( $page, 'class="crm-head__title">'. $words['[[/_nino/webpage/portal/dates/title]]']. '</h1>' ) && preg_match( '~<a[^>]*href="/portal/dates"[^>]*aria-current="page"~', (string) $page[2] ) === 1 && $has( $page, '/public/.cache/crm-portal.css' ) && str_contains( (string) @file_get_contents( $where. '/public/.cache/crm-portal.css' ), '.crm-dates__row' ) && ninoWarnings() === [] );
check( 'a date that has begun and is not over, and a day that is today, carry the word that they are running; the ones that follow do not', substr_count( (string) $page[2], 'crm-pill--info' ) === 2 && $has( $page, 'id="date-ada-today" data-date="ada-today"' ) && preg_match( '~crm-dates__row--running" id="date-ada-today"~', (string) $page[2] ) === 1 && preg_match( '~crm-dates__row--running" id="date-ada-running"~', (string) $page[2] ) === 1 && preg_match( '~crm-dates__row crm-card" id="date-ada-soon"~', (string) $page[2] ) === 1 );
check( 'a day has no time but the word for all day, a date with an end the time to it, a date that goes on over days the day of its end - in the words of the page', trim( $word( 'portal/all-day' ) ) !== '' && trim( $word( 'portal/until' ) ) !== '' && $has( $page, '05.12.2026, '. $word( 'portal/all-day' ) ) && $has( $page, '05.12.2026, 10:00–14:00' ) && $has( $page, '08.12.2026, 09:00 '. $word( 'portal/until' ). ' 10.12.2026, 17:00' ) );
check( 'the place stands with the dates that have one, and each date has its link to the calendar file - the one Events draws, for every slug of the list, a name of digits only included', $has( $page, 'crm-dates__place' ) && substr_count( (string) $page[2], 'crm-dates__place' ) === 2 && substr_count( (string) $page[2], 'class="event-ics"' ) === 9 && $has( $page, 'href="/.events/20261224.ics"' ) && $has( $page, 'href="/.events/ada-running.ics"' ) );
check( 'the subscription to the calendar is the action in the head of the page, drawn by Events, and stands once', substr_count( (string) $page[2], 'class="event-feed"' ) === 1 && strpos( (string) $page[2], 'class="event-feed"' ) < strpos( (string) $page[2], 'crm-dates__list' ) && preg_match( '~crm-head__actions">.*class="event-feed" href="https://example\.org/club/\.events\.ics\?k=[0-9a-f]{64}"~s', (string) $page[2] ) === 1 );
check( 'a value of a date does not become markup: the title and the place come out as text, the bracket as an entity, and nothing of them is read as a component (no warning of the kernel)', $has( $page, '<span class="crm-dates__title">Kickoff &#91;x] &lt;b&gt;&quot;q&quot;&lt;/b&gt; {{y}}</span>' ) && $has( $page, 'Hall &lt;1&gt; &#91;&#91;z]] &quot;q&quot;' ) && $has( $page, '<b>' ) === false && ninoWarnings() === [] );
$main = static fn( array $r ): string => (string) ( preg_match( '~<main.*</main>~s', (string) $r[2], $found ) === 1 ? $found[0] : '' );
check( 'no raw key of a text and no place of the markup is left in the main part of the page', $main( $page ) !== '' && preg_match( '~\[\[|/feature/crm-dates/|/_nino/webpage/portal/dates~', $main( $page ) ) === 0 );
$english = $serve( 'ann', '/portal/dates', [ 'locale' => 'en_US' ] );
check( 'in English the page has the same dates and the English words: the title, all day, until, running and the subscription', $english[0] === 200 && $slugs( $english ) === $expected && $wordsEn['[[/_nino/webpage/portal/dates/title]]'] !== $words['[[/_nino/webpage/portal/dates/title]]'] && $has( $english, 'class="crm-head__title">'. $wordsEn['[[/_nino/webpage/portal/dates/title]]']. '</h1>' )
	&& array_filter( [ 'portal/all-day', 'portal/until', 'portal/running' ], static fn( string $name ): bool => trim( $wordEn( $name ) ) === '' || $wordEn( $name ) === $word( $name ) ) === [] && $has( $english, $wordEn( 'portal/all-day' ) ) && $has( $english, ' '. $wordEn( 'portal/until' ). ' Dec 10, 2026, 5:00' ) && $has( $english, '>'. $wordEn( 'portal/running' ). '</span>' ) && preg_match( '~\[\[|/feature/crm-dates/~', $main( $english ) ) === 0 );
$bob = $serve( 'bob', '/portal/dates' );
check( 'the account of another client sees its own dates and none of the first: the group of the element and the row of the client are the client\'s own, and a row that names the client for an element of another group is no date of it', $slugs( $bob ) === [ 'bob-soon' ] );
check( 'a parameter that names another client, group or date changes nothing of what the page lists', $slugs( $serve( 'ann', '/portal/dates?client=2&group=k-0002&id=bob-soon&k=1&slug=bob-soon' ) ) === $expected && $slugs( $serve( 'bob', '/portal/dates?client=1&group=k-0001' ) ) === [ 'bob-soon' ] );
$late = $clock( '2026-12-25T00:00' );
$lateAnn = $serve( 'ann', '/portal/dates', [ 'set' => $late ] );
$lateCard = $serve( 'ann', '/portal', $withRow + [ 'set' => $late ] );
check( 'a date whose group is written in capitals or with spaces around it is the date of the client of that group all the same - on the page, in the card and as the key figure - and of no other account', $slugs( $lateAnn ) === [ 'ada-upper', 'ada-spaced', 'ada-far' ] && $slugs( $serve( 'bob', '/portal/dates', [ 'set' => $late ] ) ) === []
	&& $has( $lateCard, 'href="/portal/dates#date-ada-upper"' ) && $has( $lateCard, 'href="/portal/dates#date-ada-spaced"' ) && preg_match( '~^0?25\.( ?Dez\.?|12\.)$~u', $next( $lateCard )[1] ?? '' ) === 1 && $has( $serve( 'bob', '/portal', $withRow + [ 'set' => $late ] ), 'date-ada-upper' ) === false );
$dan = $serve( 'dan', '/portal/dates' );
check( 'a client with no date that is coming gets the sentence that nothing is coming, no list, and still the way to the calendar', $dan[0] === 200 && $slugs( $dan ) === [] && $has( $dan, 'crm-dates__empty' ) && $has( $dan, 'crm-dates__list' ) === false && $has( $dan, 'class="event-feed"' ) );
check( 'no warning or notice of PHP was raised by the pages', ninoWarnings() === [] );

echo "The calendar files and the doors\n";

$ics = static fn( string $who, string $slug ): int => $serve( $who, '/.events/'. $slug. '.ics' )[0];
check( 'the calendar file of a date of the group of the account is the file of Events: 200, and one event in it', $ics( 'ann', 'ada-running' ) === 200 && substr_count( (string) $serve( 'ann', '/.events/ada-running.ics' )[2], 'BEGIN:VEVENT' ) === 1 && $ics( 'ann', '20261224' ) === 200 );
check( 'the calendar file of a date of another client\'s group, of a group of Members, of a group that is no slug is a 404, and so is one that is none', $ics( 'ann', 'bob-soon' ) === 404 && $ics( 'ann', 'team' ) === 404 && $ics( 'ann', 'typed' ) === 404 && $ics( 'ann', 'carl-soon' ) === 404 && $ics( 'ann', 'nope' ) === 404 && $ics( 'bob', 'ada-running' ) === 404 && $ics( '', 'ada-running' ) === 404 && $ics( 'bob', 'bob-soon' ) === 200 );
check( 'the portal host answers for the calendar of Events: the paths /.events and /.events.ics are the portal\'s own', ( \Nino\Modules\CrmPortal\Slots::find( $page[3], 'owned', 'dates' )['prefixes'] ?? [] ) === [ '/.events', '/.events.ics' ] );

/**	The body of a page that does not hold what is in it for one request alone: the nonce, the token, the place to come back to and the page itself	*/
$plain = static fn( array $r, string $uri ): string => str_replace( $uri, '/portal/page', (string) preg_replace( [ '~nonce="[^"]*"~', '~name="_csrf" value="[^"]*"~', '~<title>.*?</title>~s', '~\s+~' ], [ 'nonce=""', 'name="_csrf" value=""', '', ' ' ], (string) $r[2] ) );
$doors = [];

foreach( [ 'a visitor' => '', 'a member of the group whose account no client holds' => 'eve', 'the account of a client that is switched off' => 'carl' ] as $label => $who ) {

	$dates = $serve( $who, '/portal/dates' );
	$other = $serve( $who, '/portal/projekte' );
	$doors[$who] = $dates;
	check( $label. ' is answered by the page of the dates exactly as by another page of the portal: the same status ('. $dates[0]. '), the same place to go to, the same page but for its title - and no date, no title and no subscription in it', $dates[0] === $other[0] && ( $dates[1]['Location'] ?? '' ) === ( $other[1]['Location'] ?? '' ) && $plain( $dates, '/portal/dates' ) === $plain( $other, '/portal/projekte' ) && preg_match( '~data-date=|crm-dates__list|class="event-feed"|Running|Kickoff~', (string) $dates[2] ) === 0 );
}

$setting = pdRequest( $where, $owner );
\Nino\Modules\Crm\Settings::set( $setting, 'privacy_text', 'Privacy text' );
$held = $serve( 'ann', '/portal/dates' );
$heldStart = $serve( 'ann', '/portal' );
check( 'while a step of the gate is pending the page leads to the step - a 303 to the page of the privacy policy, with the page asked for to come back to - and draws no date, no head and no subscription; the start page draws no card', $held[0] === 303 && str_starts_with( (string) ( $held[1]['Location'] ?? '' ), '/portal/datenschutz' ) && $has( $held, 'Running' ) === false && $has( $held, 'event-feed' ) === false && $has( $heldStart, 'data-card="dates"' ) === false );
$shortcode = static function( string $who ) use ( $where, $acc, $clock ): string {

	$a = pdRequest( $where, $who === '' ? [] : $acc[$who]['session'], $clock( '2026-12-05T12:00' ) );

	return \Nino\Html::renderHtml( $a, '[crm-dates-portal]' );
};
check( 'the shortcode on a page outside the portal draws no date, no head and no subscription while a step of the gate is pending - the redirect of the route is not the thing that holds it back - and for a visitor', preg_match( '~data-date=|crm-head|event-feed|crm-dates__list~', $shortcode( 'ann' ) ) === 0 && preg_match( '~data-date=|crm-head|event-feed|crm-dates__list~', $shortcode( '' ) ) === 0 );
$setting = pdRequest( $where, $owner );
\Nino\Modules\Crm\Settings::set( $setting, 'privacy_text', '' );
check( 'and with no step pending the shortcode of the same account draws the dates, so that the pin above is not the shortcode drawing nothing', str_contains( $shortcode( 'ann' ), 'data-date="ada-running"' ) );
check( 'once no step is pending the same account reads the page', $slugs( $serve( 'ann', '/portal/dates' ) ) === $expected );

echo "The probes: what is asked for\n";

$before = count( pdBodyRows( $where, $owner ) );
$probes = [ '/portal/dates?x=%3Cscript%3E', '/portal/dates/', '/portal/dates/../projekte', '/portal/dates%00', '/portal/dates?id[]=1&client=%00', '/portal//dates', '/portal/DATES', '/portal/dates.php' ];
$answers = array_map( static fn( string $uri ): array => [ $uri, $serve( 'ann', $uri )[0], $slugs( $serve( 'ann', $uri ) ) ], $probes );
check( 'an address with an injected tag, a null byte, a jump up, a double slash, other letters or an ending is no way to the page with another list: it is the page with its own dates or the page that is not there', array_filter( $answers, static fn( array $one ): bool => $one[1] === 200 ? $one[2] !== $expected && $one[2] !== [] : false ) === [] );
$names = [ '../ada-running', 'ada-running%00', 'ada%2Frunning', '..%2Fada-running', 'ADA-RUNNING', 'ada-running%20', '%2e%2e/ada-running', 'ada-running.ics' ];
check( 'a calendar file asked for with a jump up, a null byte, an encoded slash, other letters or a space is none: a 404, never the file of another date', array_filter( array_map( static fn( string $id ): int => $serve( 'ann', '/.events/'. $id. '.ics' )[0], $names ), static fn( int $status ): bool => $status === 200 ) === [] );
$posted = pdServe( $where, $acc['ann']['session'], '/portal/dates', 'POST', [ 'client' => '2', 'title' => 'x' ] );
$postedNoToken = pdServe( $where, $acc['ann']['session'], '/portal/dates', 'POST', [ 'client' => '2', 'title' => 'x' ], [ 'token' => false ] );
check( 'a post to the page, with the token of the session and without, is no page and changes no row: the dates of the CRM are the same after it', $posted[0] !== 200 && $postedNoToken[0] !== 200 && count( pdBodyRows( $where, $owner ) ) === $before );
$session = $acc['ann']['session'];
$api = static function( array $session, string $action, array $data ) use ( $where ): int {

	$a = pdRequest( $where, $session );
	$request = ninoVisit( $a, '/crm/api', 'POST', [ 'REMOTE_ADDR' => '127.0.0.1', 'CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => \Nino\Csrf::getToken( $a ) ] );
	$request['/nino/http/request']['body'] = json_encode( [ 'action' => $action, 'data' => $data ] );
	\Nino\Http::response( $a, $request );

	return (int) $request['/nino/http/response']['statusCode'];
};
check( 'the surface of the CRM is shut to an account of the portal while it answers the owner: the list of the dates and the one that deletes a date are no 200 for it, and the row of the date is there still', $api( $owner, 'crm-dates/list', [ 'client' => (string) $ids['K-0001'] ] ) === 200 && $api( $session, 'crm-dates/list', [ 'client' => (string) $ids['K-0001'] ] ) !== 200 && $api( $session, 'crm-dates/delete', [ 'client' => (string) $ids['K-0001'], 'id' => 'ada-soon' ] ) !== 200 && count( pdBodyRows( $where, $owner ) ) === $before );
check( 'no warning or notice of PHP was raised by the probes', ninoWarnings() === [] );

echo "The start page: the card and the key figure\n";

$start = $serve( 'ann', '/portal' );
$cardRows = preg_match_all( '~class="crm-start__link" href="(/portal/dates#date-[^"]*)"~', (string) $start[2], $links ) > 0 ? $links[1] : [];
check( 'the card lists the dates of the next 30 days, the first five of them, each with the way to its row on the page of the dates - the one beyond the 30 days is not in it', $start[0] === 200 && $cardRows === [ '/portal/dates#date-ada-today', '/portal/dates#date-ada-running', '/portal/dates#date-ada-soon', '/portal/dates#date-ada-multi', '/portal/dates#date-ada-later' ] && $has( $start, 'Far away' ) === false );
check( 'a row of the card says where a date begins and no more - the portal does not let the line wrap, so a date over days has its first day and hour there, and the whole of it on the page', $has( $start, '<span class="crm-start__extra">08.12.2026, 09:00</span>' ) && $has( $start, '<span class="crm-start__extra">05.12.2026, '. $word( 'portal/all-day' ). '</span>' ) && $has( $start, 'crm-start__extra">07.12.2026, 09:00</span>' ) && preg_match( '~crm-start__extra">[^<]* '. preg_quote( $word( 'portal/until' ), '~' ). ' ~u', (string) $start[2] ) === 0 );
check( 'the card says how many dates are left out, and links to the page of the dates', str_contains( $word( 'card/more' ), '{count}' ) && $has( $start, $word( 'card/more', [ '{count}' => '3' ] ) ) && preg_match( '~<a[^>]*href="/portal/dates"[^>]*>[^<]*'. preg_quote( $word( 'card/more', [ '{count}' => '3' ] ), '~' ). '~', (string) $start[2] ) === 1 );
check( 'a value of a date is text in the card as well: no tag, no bracket of a component, and nothing said to the log', $has( $start, 'Kickoff &#91;x] &lt;b&gt;&quot;q&quot;&lt;/b&gt; {{y}}' ) && $has( $start, '<b>' ) === false && ninoWarnings() === [] );
check( 'a figure that is no more than a date makes no row of key figures: the portal draws the row where another figure stands by itself', $next( $start ) === [] );

$tileAt = static function( string $at, string $who = 'ann' ) use ( $serve, $next, $withRow, $clock ): array {

	return $next( $serve( $who, '/portal', $withRow + [ 'set' => $clock( $at ) ] ) );
};
$today = $tileAt( '2026-12-05T12:00' );
$tomorrow = $tileAt( '2026-12-06T12:00' );
$days = $tileAt( '2026-12-01T12:00' );
$in = $tileAt( '2026-12-02T23:59' );
check( 'where a figure stands by itself the key figure is the next date: its label, its day, and when it is - today for the day that is today', ( $today[0] ?? '' ) === $word( 'tile/label' ) && $word( 'tile/label' ) !== '' && preg_match( '~^0?5\.( ?Dez\.?|12\.)$~u', $today[1] ?? '' ) === 1 && ( $today[2] ?? '' ) === $word( 'tile/today' ) && $word( 'tile/today' ) !== '' );
check( 'tomorrow for the date of the day after, and the number of days for the ones after that - counted in days of the site, not in hours', preg_match( '~^0?7\.( ?Dez\.?|12\.)$~u', $tomorrow[1] ?? '' ) === 1 && ( $tomorrow[2] ?? '' ) === $word( 'tile/tomorrow' ) && $word( 'tile/tomorrow' ) !== $word( 'tile/today' ) && ( $days[2] ?? '' ) === $word( 'tile/days', [ '{days}' => '3' ] ) && ( $in[2] ?? '' ) === $word( 'tile/days', [ '{days}' => '2' ] ) && str_contains( $word( 'tile/days' ), '{days}' ) === true );
$running = $tileAt( '2026-12-09T12:00' );
check( 'a date that began on an earlier day and is running is the next one, and it is today - never a number of days below nothing', preg_match( '~^0?8\.( ?Dez\.?|12\.)$~u', $running[1] ?? '' ) === 1 && ( $running[2] ?? '' ) === $word( 'tile/today' ) );
check( 'the key figure links to the page of the dates', preg_match( '~data-kpi="dates"~', (string) $serve( 'ann', '/portal', $withRow )[2] ) === 1 && preg_match( '~<a[^>]*href="/portal/dates"[^>]*data-kpi="dates"~', (string) $serve( 'ann', '/portal', $withRow )[2] ) === 1 );
$dan = $serve( 'dan', '/portal', $withRow );
check( 'a client with no date that is coming has no card and no key figure, and the start page is drawn all the same', $dan[0] === 200 && $has( $dan, 'data-card="dates"' ) === false && $next( $dan ) === [] && ninoWarnings() === [] );
$late = $serve( 'ann', '/portal', $withRow + [ 'set' => $clock( '2028-06-02T12:00' ) ] );
check( 'and so has one whose dates are all over: the clock of the site decides, the card and the key figure are gone', $has( $late, 'data-card="dates"' ) === false && $next( $late ) === [] );
check( 'the key figure of one client says nothing of the dates of the other: bob sees the day of its own date', preg_match( '~^0?6\.( ?Dez\.?|12\.)$~u', $tileAt( '2026-12-05T12:00', 'bob' )[1] ?? '' ) === 1 );

echo "A group that is nobody's, and a type that cannot be read\n";

$a = pdRequest( $where, $owner, $clock( '2026-12-05T12:00' ) );
$none = [ \Nino\Modules\CrmDates\Portal::upcoming( $a, [ 'id' => $ids['K-0001'], 'number' => 'x' ] ), \Nino\Modules\CrmDates\Portal::upcoming( $a, [ 'id' => $ids['K-0001'], 'number' => '' ] ), \Nino\Modules\CrmDates\Portal::upcoming( $a, [ 'id' => $ids['K-0001'], 'number' => 'K-0' ] ), \Nino\Modules\CrmDates\Portal::upcoming( $a, [ 'id' => 999, 'number' => 'K-0001' ] ) ];
check( 'a client whose number has no group of the form of a slug is shown no date at all - the dates of no group are nobody\'s, never everybody\'s - and a number that no row names a date for has none either', $none === [ [], [], [], [] ] );
check( 'the dates of the client are the list of the function, in the order of the page', array_map( static fn( array $date ): string => (string) $date['slug'], (array) \Nino\Modules\CrmDates\Portal::upcoming( $a, [ 'id' => $ids['K-0001'], 'number' => 'K-0001' ] ) ) === $expected );

$file = $where. '/private/elements/events.php';
$good = (string) file_get_contents( $file );
file_put_contents( $file, "<?php\nreturn 'x';\n" );
$broken = $serve( 'ann', '/portal/dates' );
$brokenStart = $serve( 'ann', '/portal', $withRow );
check( 'where the type of Events cannot be read the page says so and lists nothing - it is not the sentence that nothing is coming - and the start page has no card and no figure', $broken[0] === 200 && $slugs( $broken ) === [] && $has( $broken, $piece( 'portal/unavailable' ) ) && $has( $broken, $piece( 'portal/empty' ) ) === false && $piece( 'portal/unavailable' ) !== $piece( 'portal/empty' ) && $has( $brokenStart, 'data-card="dates"' ) === false && $next( $brokenStart ) === [] );
file_put_contents( $file, $good );
check( 'with the type restored the page lists the dates it listed before the file was damaged', $slugs( $serve( 'ann', '/portal/dates' ) ) === $expected );
$warnings = ninoWarnings();
check( 'no warning or notice of PHP was raised by the start page and the type that cannot be read', $warnings === [] );

echo "The zone of the site\n";

[ $whereZ, $ownerZ, $accZ ] = $world( 'pd-zone', [ 'basis', 'members', 'events', 'crm', 'crm-portal', 'crm-dates' ] );
$zoneA = pdRequest( $whereZ, $ownerZ );
\Nino\Features::saveSettings( $zoneA, 'events', [ 'timezone' => 'Asia/Tokyo' ] );
pdMake( $whereZ, 'tokyo-midnight', [ 'title' => 'After midnight', 'start' => '2026-12-10T00:30', 'group' => 'k-0004' ] );
$tokyo = $clock( '2026-12-09T14:10' );
$inTokyo = static function( string $who, string $uri, array $o = [] ) use ( $whereZ, &$accZ ): array {

	$session = $accZ[$who]['session'];

	return pdServe( $whereZ, $session, $uri, 'GET', [], $o );
};
$zoned = $inTokyo( 'dan', '/portal', $withRow + [ 'set' => $tokyo ] );
$zonedPage = $inTokyo( 'dan', '/portal/dates', [ 'set' => $tokyo ] );
check( 'the dates are read in the zone of the site, not the one php runs in: a date after midnight there is the next day, the key figure says tomorrow and names the 10th', date_default_timezone_get() === 'UTC' && ( $next( $zoned )[2] ?? '' ) === $word( 'tile/tomorrow' ) && preg_match( '~^0?10\.( ?Dez\.?|12\.)$~u', $next( $zoned )[1] ?? '' ) === 1 );
check( 'and the page of the dates writes its day and its hour as the site has them: the 10th, half past midnight', $has( $zonedPage, 'datetime="2026-12-10T00:30"' ) && $has( $zonedPage, '10.12.2026, 00:30' ) );
$ask = static fn( array $r ): string => \Nino\Modules\CrmPortal\Greeting::zone( $r[3] )->getName();
check( 'the portal asks the zone of the site through the hook and the package answers it: the zone of Events, with the portal and with the page alike', $ask( $zonedPage ) === 'Asia/Tokyo' );
check( 'the answer of the hook is the zone of the setting of Events and nothing else: where the setting is the server\'s the zone is the one php runs in', ( static function() use ( $whereZ, $ownerZ, $clock ): string {

	$a = pdRequest( $whereZ, $ownerZ );
	\Nino\Features::saveSettings( $a, 'events', [ 'timezone' => 'server' ] );
	$session = [];
	$r = pdServe( $whereZ, $session, '/portal', 'GET', [], [ 'set' => $clock( '2026-12-09T14:10' ) ] );

	return \Nino\Modules\CrmPortal\Greeting::zone( $r[3] )->getName();
} )() === 'UTC' );
check( 'no warning or notice of PHP was raised by the zone', ninoWarnings() === [] );

echo "Both orders of the registration\n";

[ $whereB, $ownerB, $accB ] = $world( 'pd-b', [ 'basis', 'members', 'events', 'crm', 'crm-dates', 'crm-portal' ] );
$sessionB = $accB['ann']['session'];
$pageB = pdServe( $whereB, $sessionB, '/portal/dates' );
$startB = pdServe( $whereB, $sessionB, '/portal' );
$entries = static function( array $a ): array {

	$found = [];

	foreach( [ 'area' => 'dates', 'card' => 'dates', 'tile' => 'dates', 'headAction' => 'calendar', 'owned' => 'dates', 'words' => 'dates', 'style' => 'dates', 'gather' => 'dates' ] as $point => $key )
		$found[$point] = \Nino\Modules\CrmPortal\Slots::find( $a, $point, $key );

	return $found;
};
check( 'the package has its entry at every point of the portal it uses - the page, the card, the key figure, the button of the head, the paths of the calendar, the words, the style and the reading of the start page - whichever of the two is switched on first', count( array_filter( $entries( $page[3] ) ) ) === 8 && $entries( $page[3] ) === $entries( $pageB[3] ) );
check( 'the page and the card of the world where the package was switched on first are those of the world where the portal was', $pageB[0] === 200 && $slugs( $pageB ) === $expected && $has( $startB, 'href="/portal/dates#date-ada-soon"' ) && ( $acc['ann']['id'] !== $accB['ann']['id'] ) );
check( 'the zone is answered in both orders: one callback of the package on the hook', array_filter( \Nino\Callbacks::registered( $pageB[3], '/crm/portal/zone' ), static fn( mixed $callback ): bool => $callback === [ \Nino\Modules\CrmDates\Portal::class, 'callbackZone' ] ) !== [] && \Nino\Callbacks::registered( $pageB[3], '/crm/portal/zone' ) === \Nino\Callbacks::registered( $page[3], '/crm/portal/zone' ) );
check( 'no warning or notice of PHP was raised in the second world', ninoWarnings() === [] );

echo "The portal off, on, and removed\n";

[ $whereO, $ownerO, $accO, $idsO ] = $world( 'pd-off', [ 'basis', 'members', 'events', 'crm', 'crm-portal', 'crm-dates' ] );
$a = pdRequest( $whereO, $ownerO );
$switched = \Nino\Features::deactivate( $a, 'crm-portal' );
ninoWarnings();
$annO = $accO['ann']['session'];
$visitorO = [];
$offVisitor = pdServe( $whereO, $visitorO, '/portal/dates' );
$offMember = pdServe( $whereO, $annO, '/portal/dates' );
$offIcs = pdServe( $whereO, $annO, '/.events/ada-running.ics' );
$offSlots = (array) ( $offMember[3]['./crm/portal/slots'] ?? [] );
check( 'with the portal off the page is a page that is not there for a visitor and for the account that had it: a 404 with no page in it, and nothing said to the log', $switched === true && $offVisitor[0] === 404 && trim( (string) $offVisitor[2] ) === '' && $offMember[0] === 404 && trim( (string) $offMember[2] ) === '' && ninoWarnings() === [] );
check( 'with the portal off the package enters nothing in the portal: no place at any point, no answer to the question of the zone', $offSlots === [] && \Nino\Callbacks::registered( $offMember[3], '/crm/portal/zone' ) === [] );
$ownerSession = $ownerO;
$offList = pdBody( $whereO, $ownerO, 'crm-dates/list', [ 'client' => (string) $idsO['K-0001'] ] );
$offSurface = pdServe( $whereO, $ownerSession, '/crm' );
check( 'with the portal off the surface of the CRM is what it is: the list of the dates of a client answers with them, and the page of the surface is drawn for the owner', $offList !== [] && count( (array) ( $offList['upcoming'] ?? [] ) ) >= 5 && $offSurface[0] === 200 && $has( $offSurface, 'portal/dates' ) === false );
check( 'with the portal off the calendar file of Events is the route of Events alone: it answers for the group of the member as it does with the portal', $offIcs[0] === 200 );
check( 'the shortcode of the page is there and the page is not drawn by it: a call of it answers nothing', isset( $offMember[3]['./nino/html/shortcodes']['crm-dates-portal'] ) === true && \Nino\Html::renderHtml( $offMember[3], '[crm-dates-portal]' ) === '' );
$a = pdRequest( $whereO, $ownerO );
$switchedOn = \Nino\Features::activate( $a, 'crm-portal' );
$sessionO = $accO['ann']['session'];
$onO = pdServe( $whereO, $sessionO, '/portal/dates' );
check( 'with the portal switched on after it was off the page is there with its dates, and the places are entered', $switchedOn === true && $onO[0] === 200 && $slugs( $onO ) === $expected && count( array_filter( $entries( $onO[3] ) ) ) === 8 );
check( 'no warning or notice of PHP was raised by the states of the portal', ninoWarnings() === [] );

echo "The table of the dates cannot be read\n";

echo "The route of the page names its features\n";

[ $whereK, $ownerK, $accK ] = $world( 'pd-route', [ 'basis', 'members', 'events', 'crm', 'crm-portal', 'crm-dates' ] );
$a = pdRequest( $whereK, $ownerK );
$configK = (array) \Nino\Filesystem::getFileContent( $a, '/config.php', [] );
$routeK = (array) ( $configK['/nino/http/routes']['GET://portal/dates'] ?? [] );
$bothOn = pdServe( $whereK, $accK['ann']['session'], '/portal/dates' );
check( 'the route the unit installs names the features crm-dates and crm-portal, as config.php has it after the activation', ( $routeK['feature'] ?? null ) === [ 'crm-dates', 'crm-portal' ] );
check( 'with the portal and the package on the page answers 200 for the account, with its dates', $bothOn[0] === 200 && $slugs( $bothOn ) !== [] );

$a = pdRequest( $whereK, $ownerK );
$packageOff = \Nino\Features::deactivate( $a, 'crm-dates' );
ninoWarnings();
$offPackage = pdServe( $whereK, $accK['ann']['session'], '/portal/dates' );
$gonePackage = [];
$offPackageVisitor = pdServe( $whereK, $gonePackage, '/portal/dates' );
check( 'with the package off and the portal on the page is a 404 with no page in it, for the account and for a visitor, and nothing is said to the log', $packageOff === true && $offPackage[0] === 404 && trim( (string) $offPackage[2] ) === '' && $offPackageVisitor[0] === 404 && trim( (string) $offPackageVisitor[2] ) === '' && ninoWarnings() === [] );

// A route that was entered before the unit named features has no 'feature': the answer of the package is what makes the page a page that is not there where the portal is off
[ $whereL, $ownerL, $accL ] = $world( 'pd-route-old', [ 'basis', 'members', 'events', 'crm', 'crm-portal', 'crm-dates' ] );
$a = pdRequest( $whereL, $ownerL );
$configL = (array) \Nino\Filesystem::getFileContent( $a, '/config.php', [] );
unset( $configL['/nino/http/routes']['GET://portal/dates']['feature'] );
\Nino\Filesystem::putFileContent( $a, '/config.php', $configL );
$oldOn = pdServe( $whereL, $accL['ann']['session'], '/portal/dates' );
$a = pdRequest( $whereL, $ownerL );
$oldOff = \Nino\Features::deactivate( $a, 'crm-portal' );
ninoWarnings();
$oldRoute = (array) ( ( (array) \Nino\Filesystem::getFileContent( $a, '/config.php', [] ) )['/nino/http/routes']['GET://portal/dates'] ?? [] );
$oldOffAccount = pdServe( $whereL, $accL['ann']['session'], '/portal/dates' );
$oldOffVisitorSession = [];
$oldOffVisitor = pdServe( $whereL, $oldOffVisitorSession, '/portal/dates' );
check( 'a route of config.php that names no feature answers 200 with the dates while the portal is on', array_key_exists( 'feature', $oldRoute ) === false && $oldOn[0] === 200 && $slugs( $oldOn ) !== [] );
check( 'a route of config.php that names no feature is a 404 with no page in it with the portal off, for the account and for a visitor, and nothing is said to the log', $oldOff === true && $oldOffAccount[0] === 404 && trim( (string) $oldOffAccount[2] ) === '' && $oldOffVisitor[0] === 404 && trim( (string) $oldOffVisitor[2] ) === '' && ninoWarnings() === [] );

[ $whereF, $ownerF, $accF ] = $world( 'pd-fail', [ 'basis', 'members', 'events', 'crm', 'crm-portal', 'crm-dates' ] );
$a = pdRequest( $whereF, $ownerF );
\Nino\Modules\Crm\Db::exec( $a, 'DROP TABLE crm_dates' );
\Nino\Modules\Crm\Db::close( $a );
ninoWarnings();
$failed = pdServe( $whereF, $accF['ann']['session'], '/portal/dates' );
$failedWarnings = ninoWarnings();
$failedStart = pdServe( $whereF, $accF['ann']['session'], '/portal' );
$failedStartWarnings = ninoWarnings();
check( 'where the table of the dates cannot be read the page says the dates cannot be reached - it is no empty list, no sentence that nothing is coming, and no page of an error - and says so to the log', $failed[0] === 200 && $slugs( $failed ) === [] && $has( $failed, $piece( 'portal/unavailable' ) ) && $has( $failed, $piece( 'portal/empty' ) ) === false && count( $failedWarnings ) === 1 && str_starts_with( $failedWarnings[0], 'CrmDates: the dates of a client could not be read (PDOException)' ) );
check( 'and the start page is drawn without the card and the figure, the portal saying so in its log', $failedStart[0] === 200 && $has( $failedStart, 'data-card="dates"' ) === false && $next( $failedStart ) === [] && count( array_filter( $failedStartWarnings, static fn( string $warning ): bool => str_contains( $warning, '(dates)' ) ) ) === 3 );

[ $whereR, $ownerR, $accR, $idsR ] = $world( 'pd-removed', [ 'basis', 'members', 'events', 'crm', 'crm-portal', 'crm-dates' ] );
$a = pdRequest( $whereR, $ownerR );
$beforeRemoved = $slugs( pdServe( $whereR, $accR['ann']['session'], '/portal/dates' ) );
pdRemove( $features. '/CrmPortal' );
unset( $a['./nino/features/all'] );
ninoWarnings();
$gone = [];
$removedPage = pdServe( $whereR, $gone, '/portal/dates' );
$removedMember = pdServe( $whereR, $accR['ann']['session'], '/portal/dates' );
$removedList = pdBody( $whereR, $ownerR, 'crm-dates/list', [ 'client' => (string) $idsR['K-0001'] ] );
$removedSurface = pdServe( $whereR, $ownerR, '/crm' );
$removedWarnings = ninoWarnings();
check( 'the world was whole before the portal was removed: the page had the dates', $beforeRemoved === $expected );
check( 'with the portal removed the page is a page that is not there, as it is with the portal off: a 404 with no page in it, for a visitor and for the account', $removedPage[0] === 404 && trim( (string) $removedPage[2] ) === '' && $removedMember[0] === 404 && trim( (string) $removedMember[2] ) === '' );
check( 'with the portal removed the package enters nothing - no place, no answer to the question of the zone - and the surface of the CRM runs: the list of the dates, the page of the surface', ( $removedMember[3]['./crm/portal/slots'] ?? [] ) === [] && \Nino\Callbacks::registered( $removedMember[3], '/crm/portal/zone' ) === [] && count( (array) ( $removedList['upcoming'] ?? [] ) ) >= 5 && $removedSurface[0] === 200 );
check( 'and nothing of this said a thing to the log: the package names no class of the portal where the portal is not there', $removedWarnings === [] );

ninoDone( $a );

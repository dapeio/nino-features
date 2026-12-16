<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-exercises-portal-smoke.php		The exercises of a client in the REAL portal, over real requests (\Nino\request()): the page /portal/exercises - the plan as a list, the assignment that is shown (the one the request names, else the first that is
 *																		ticked off and not done, else the first), the exercise of it with the text of the owner, the description and the media of every kind, the state of a file that is gone, the exercise that is gone from the type, the type that cannot
 *																		be read, the permanent assignment - and the form of the mark, POST /.crm/exercises/done, in the order of its questions: the token, the count, who and what - one answer for a visitor, a member of no client, the account of another
 *																		client and an account with a step of the gate to take -, what does not fit, the write, the second post that changes nothing and writes no second line of the logbook, the mark taken back, the script's answer. The marks of two accounts
 *																		of one client, the exercises '00002' and '2', every typed value as text (title, description, texts, labels, addresses), the number of statements of the page for a plan of two and of two hundred, the page and the form where
 *																		each package that is not required is off, the portal off, Files off and the maintenance page on, the database held by another process, and the deletion of a client against the mark in a process of its own, round after round. It travels with the feature and runs against the checkout
 *																		three levels up, or the one NINO_ROOT names.
 *
 *	Usage: php features/CrmExercises/tests/crm-exercises-portal-smoke.php
 *	       PE_ROUNDS=5 php features/CrmExercises/tests/crm-exercises-portal-smoke.php      (a probe with a number of rounds of its own; a run has the 20 of ninoRounds(), and the 200 where NINO_TEST_STRESS is set)
 *	       NINO_ROOT=../nino php features/CrmExercises/tests/crm-exercises-portal-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/portal-helpers.php';

$features = sys_get_temp_dir(). '/nino-crm-exercises-portal-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Events', 'Pdf', 'Crm', 'Files', 'CrmFiles', 'CrmMediareview', 'CrmDates', 'CrmDocuments', 'CrmPortal', 'CrmExercises' ] as $name )
	peCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-exercises-portal-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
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

/**	Every request of the suite comes from one address: the cap of the mails an address may have an hour is not the question of the suite, and the accounts of the rounds of the race would meet it	*/
$GLOBALS['peSet'] = [ '/nino/mail/cap' => 1000000 ];

/**	What a hostile value of the owner or of a client looks like: every mark of markup, of a shortcode and of a placeholder in it	*/
const PE_WILD = '[x] [[y]] <i>z</i> {w} {{v}}';

/**	The text of the page of the plan, with the same marks and a line break	*/
const PE_LEAD = "Hello [[lead]] <u>there</u> {lead}\nSecond line";

const PE_BASE = [ 'basis', 'members', 'crm', 'files', 'crm-portal', 'crm-exercises' ];
const PE_ALL = [ 'basis', 'members', 'events', 'pdf', 'crm', 'files', 'crm-files', 'crm-mediareview', 'crm-dates', 'crm-documents', 'crm-portal', 'crm-exercises' ];

$samples = [
	'png'	=> "\x89PNG\r\n\x1a\n\x00\x00\x00\rIHDR\x00\x00\x00\x03\x00\x00\x00\x02\x08\x06\x00\x00\x00\x1f\x15\xc4\x89\x00\x00\x00\x00IEND\xaeB`\x82",
	'jpg'	=> "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00\xFF\xD9",
	'pdf'	=> "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n",
	'mp3'	=> "\xFF\xFB\x90\x00". str_repeat( "\x00", 400 ),
	'mp4'	=> "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom",
	'wav'	=> "RIFF\x24\x00\x00\x00WAVEfmt \x10\x00\x00\x00\x01\x00\x01\x00\x40\x1f\x00\x00\x80\x3e\x00\x00\x02\x00\x10\x00data\x00\x00\x00\x00",
];

/**
 *	A world: the clients Ada (K-0001), Bob (K-0002), Dan (K-0003, no plan at all) and Cleo (K-0004, a text for the page and no assignment); the exercises 00002 (Scales), 2 (Arpeggios), 00003 (Metronome), 00004 (a title and a
 *	description of hostile marks); the plan of Ada - Scales with a text of the owner, Arpeggios, Metronome as a permanent one, the hostile exercise, and an assignment of an exercise that is not there - and of Bob; the media of 00002 and of 2; and the
 *	accounts ann and ann2 (Ada), bob (Bob), dan (Dan), cleo (Cleo) and eve (of the group of Ada, held by no client)
 *
 *	@param		string		$name
 *	@param		array 		$only
 *
 *	@return 	array											[ where, session of the owner, accounts by name, the ids of the clients by name, the ids of the assignments by name ]
 */
$world = static function( string $name, array $only, bool $media = true ) use ( $samples ): array {

	[ $where ] = peWorld( $name, $only );
	$owner = peOwner( $where );
	$clients = [];

	foreach( [ 'ada' => 'Ada Example', 'bob' => 'Bob Beispiel', 'dan' => 'Dan Dates', 'cleo' => 'Cleo Text' ] as $who => $title )
		$clients[$who] = peClient( $where, $owner, $title );

	peExercise( $where, $owner, '00002', 'Scales', "Play <b>slowly</b>.\nSecond [[line]] {here}" );
	peExercise( $where, $owner, '2', 'Arpeggios', 'Broken chords' );
	peExercise( $where, $owner, '00003', 'Metronome', 'Keep the beat' );
	peExercise( $where, $owner, '00004', 'Chords '. PE_WILD, 'Description '. PE_WILD );

	$ada = pePlan( $where, $owner, (int) $clients['ada']['id'], [ [ '00002', [ 'text' => "Practice slowly\nand evenly [[t]] <b>x</b>" ] ], [ '2', [] ], [ '00003', [ 'mode' => 'permanent' ] ], [ '00004', [ 'text' => 'Text '. PE_WILD ] ] ] );
	$bob = pePlan( $where, $owner, (int) $clients['bob']['id'], [ [ '00002', [] ], [ '2', [] ] ] );

	// An assignment of an exercise that is not there: the type has no such element (the veto of its deletion has stopped nobody who changed the file)
	peRun( $where, 'INSERT INTO exercise_items ( client_id, exercise, position, created ) VALUES ( :client, \'00099\', 4, \'2026-12-12T10:00:00Z\' )', [ 'client' => (int) $clients['ada']['id'] ] );
	$gone = (int) ( peRows( $where, 'SELECT id FROM exercise_items WHERE exercise = \'00099\'' )[0]['id'] ?? 0 );

	$plan = peBody( $where, $owner, 'crm-exercises/plan', [ 'client' => (int) $clients['ada']['id'] ] );
	peBody( $where, $owner, 'crm-exercises/plan-save', [ 'client' => (int) $clients['ada']['id'], 'was' => (string) $plan['plan']['changed'], 'view' => 'list', 'text' => PE_LEAD ] );
	$plan = peBody( $where, $owner, 'crm-exercises/plan', [ 'client' => (int) $clients['cleo']['id'] ] );
	peBody( $where, $owner, 'crm-exercises/plan-save', [ 'client' => (int) $clients['cleo']['id'], 'was' => (string) $plan['plan']['changed'], 'view' => 'list', 'text' => 'Only a text' ] );

	if( $media === true && in_array( 'files', $only, true ) === true ) {

		// The folder of the library, as the owner makes it with the fix of the status
		$a = peRequest( $where, $owner );
		\Nino\Modules\CrmExercises\Library::make( $a );
		\Nino\Modules\Crm\Db::close( $a );

		peMedium( $where, $owner, '00002', 'Scales picture.png', $samples['png'], 'Picture '. PE_WILD );
		peMedium( $where, $owner, '00002', 'Film.mp4', $samples['mp4'], 'Film' );
		peMedium( $where, $owner, '00002', 'Sound.mp3', $samples['mp3'], 'Sound' );
		peMedium( $where, $owner, '00002', 'Sheet.pdf', $samples['pdf'], 'Sheet '. PE_WILD );
		peBody( $where, $owner, 'crm-exercises/media-link', [ 'exercise' => '00002', 'url' => 'https://example.org/scales?x=[[y]]&z={w}', 'label' => 'Link '. PE_WILD ] );
		peMedium( $where, $owner, '2', 'Only jpg.jpg', $samples['jpg'], 'Arpeggio picture' );
	}

	$accounts = [];

	foreach( [ 'ann' => 'ada', 'ann2' => 'ada', 'bob' => 'bob', 'dan' => 'dan', 'cleo' => 'cleo' ] as $who => $client ) {
		$accounts[$who] = peMember( $where, $who, strtolower( (string) $clients[$client]['number'] ) );
		$id = (int) $clients[$client]['id'];
		peTx( $where, static fn( array &$a ): bool => \Nino\Modules\CrmPortal\Accounts::link( $a, $id, (string) $accounts[$who]['id'] ) );
	}

	// A member of the group of Ada whose account no client holds
	$accounts['eve'] = peMember( $where, 'eve', strtolower( (string) $clients['ada']['number'] ) );

	return [ $where, $owner, $accounts, array_map( static fn( array $client ): int => (int) $client['id'], $clients ), [ 'scales' => $ada[0], 'arpeggios' => $ada[1], 'metronome' => $ada[2], 'wild' => $ada[3], 'gone' => $gone, 'bobScales' => $bob[0], 'bobArpeggios' => $bob[1] ] ];
};

/**	The rows of the list of a page: [ the class of the row, the address, whether it is the current one, the name ]	*/
$rowsOf = static function( array $r ): array {

	preg_match_all( '~<li class="crm-ex__row([^"]*)"[^>]*>\s*<a class="crm-ex__link" href="([^"]*)"( aria-current="true")?>\s*<span class="crm-ex__name">(.*?)</span>~s', (string) $r[2], $found, PREG_SET_ORDER );

	return array_map( static fn( array $one ): array => [ trim( $one[1] ), $one[2], ( $one[3] ?? '' ) !== '', $one[4] ], $found );
};

/**	The id of the assignment whose card the page draws; 0 for none	*/
$shownOf = static fn( array $r ): int => preg_match( '~data-exercise-item="([0-9]+)"~', (string) $r[2], $found ) === 1 ? (int) $found[1] : 0;

/**	The card of a page: from the article to its end	*/
$cardOf = static fn( array $r ): string => preg_match( '~<article class="crm-ex__card.*?</article>~s', (string) $r[2], $found ) === 1 ? $found[0] : '';

/**	The part of the page that is the main part: what a page of the portal draws between its bar and its foot	*/
$mainOf = static fn( array $r ): string => preg_match( '~<main.*</main>~s', (string) $r[2], $found ) === 1 ? $found[0] : '';

$has = static fn( array $r, string $needle ): bool => str_contains( (string) $r[2], $needle );

echo "The world\n";

[ $where, $owner, $acc, $ids, $item ] = $world( 'pe-main', PE_BASE );
check( 'the world starts with no warning or notice of PHP, and the accounts are signed in', ninoWarnings() === [] && $acc['ann']['session'] !== [] && $acc['ann2']['session'] !== [] && $acc['bob']['session'] !== [] && $acc['eve']['session'] !== [] );
check( 'the unit made the route of the page, its page template and its parts, and the words of the page in both languages',
	is_file( $where. '/private/templates/page-portal-exercises.tpl' ) === true && is_file( $where. '/private/templates/crm-exercises-portal/card.tpl' ) === true && str_contains( (string) @file_get_contents( $where. '/private/text/de_DE.php' ), '/feature/crm-exercises/portal/mark-done' ) === true
	&& str_contains( (string) @file_get_contents( $where. '/private/text/en_US.php' ), '/feature/crm-exercises/portal/mark-done' ) === true );

$S = static fn( string $who ): array => $acc[$who]['session'];

/**	A page of the portal for an account ('' for a visitor)	*/
$get = static function( string $who, string $uri, array $o = [] ) use ( &$where, &$acc ): array {

	$session = $who === '' ? [] : $acc[$who]['session'];

	return peServe( $where, $session, $uri, 'GET', [], $o );
};

/**	A post to the form of the mark for an account ('' for a visitor)	*/
$post = static function( string $who, array $fields, array $o = [] ) use ( &$where, &$acc ): array {

	$session = $who === '' ? [] : $acc[$who]['session'];

	return peServe( $where, $session, '/.crm/exercises/done', 'POST', $fields, $o );
};

/**	The rows of the table of the marks, as [ item, name of the account, day ]	*/
$marks = static function() use ( &$where, &$acc ): array {

	$names = [];

	foreach( [ 'ann', 'ann2', 'bob', 'dan' ] as $who )
		$names[(string) $acc[$who]['id']] = $who;

	$rows = array_map( static fn( array $row ): array => [ (int) $row['item'], $names[(string) $row['member_id']] ?? '?', (string) $row['day'] ], peRows( $where, 'SELECT item, member_id, day FROM exercise_done' ) );
	usort( $rows, static fn( array $a, array $b ): int => [ $a[0], $a[1], $a[2] ] <=> [ $b[0], $b[1], $b[2] ] );

	return $rows;
};

/**	The lines of the logbook of a client that this package wrote, by kind, reference, address of the account and data	*/
$log = static function( int $client, string $kind = '' ) use ( &$where ): array {

	return array_map( static fn( array $row ): array => [ $row['kind'], $row['ref'], $row['by'], (array) json_decode( (string) $row['data'], true ) ], peRows( $where, 'SELECT kind, ref, "by", data FROM logbook WHERE client_id = :c AND source = \'crm-exercises\' AND kind LIKE :k ORDER BY id', [ 'c' => $client, 'k' => $kind === '' ? 'exercise-%' : $kind ] ) );
};

echo "The page\n";

$page = $get( 'ann', '/portal/exercises' );
$rows = $rowsOf( $page );
check( 'the page of an account is 200, the page of the portal: its head with the title, the entry of the navigation marked as the page, the style sheet of the package in the bundle, and nothing said to the log',
	$page[0] === 200 && $has( $page, 'class="crm-head__title">'. shippedWord( '/_nino/webpage/portal/exercises/title' ). '</h1>' ) && preg_match( '~<a[^>]*href="/portal/exercises"[^>]*aria-current="page"~', (string) $page[2] ) === 1
	&& str_contains( (string) @file_get_contents( $where. '/public/.cache/crm-portal.css' ), '.crm-ex__row' ) && ninoWarnings() === [] );
check( 'the list has every assignment whose exercise there is, in the order of the plan, and none of the assignment of an exercise that is gone', array_column( $rows, 3 ) === [ 'Scales', 'Arpeggios', 'Metronome', 'Chords '. str_replace( [ '[', '<', '>' ], [ '&#91;', '&lt;', '&gt;' ], PE_WILD ) ] );
check( 'each row is a link to its assignment with the place of its card, and the first is the current one - and the only one', array_column( $rows, 1 ) === array_map( static fn( int $id ): string => '/portal/exercises?item='. $id. '#exercise-'. $id, [ $item['scales'], $item['arpeggios'], $item['metronome'], $item['wild'] ] ) && array_column( $rows, 2 ) === [ true, false, false, false ] );
check( 'the card of the first assignment is drawn: its place is the one the link names, and it is the assignment that is shown', $shownOf( $page ) === $item['scales'] && $has( $page, 'id="exercise-'. $item['scales']. '"' ) );
check( 'the list is a navigation with a name, and an ordered list', $has( $page, '<nav class="crm-ex__nav" aria-label="'. shippedWord( '/feature/crm-exercises/portal/list' ). '">' ) && $has( $page, '<ol class="crm-ex__list">' ) );
check( 'the text of the page for the client is the lead over the list: the line break is a break, and the marks of markup and of a shortcode are text', $has( $page, '<p class="crm-ex__lead">Hello &#91;&#91;lead]] &lt;u&gt;there&lt;/u&gt; {lead}<br>'. "\n". 'Second line</p>' ) && $has( $page, '<u>' ) === false );
check( 'no raw key of a text and no place of the markup is left in the main part of the page', $mainOf( $page ) !== '' && preg_match( '~\[\[|/feature/crm-exercises/|/_nino/webpage/portal/exercises~', $mainOf( $page ) ) === 0 );

$english = $get( 'ann', '/portal/exercises', [ 'locale' => 'en_US' ] );
check( 'in English the page has the same list and the English words, no key of a text', $english[0] === 200 && array_column( $rowsOf( $english ), 3 ) === array_column( $rows, 3 ) && $has( $english, 'class="crm-head__title">'. shippedWord( '/_nino/webpage/portal/exercises/title', [], 'en_US' ). '</h1>' ) && $has( $english, 'aria-label="'. shippedWord( '/feature/crm-exercises/portal/list', [], 'en_US' ). '"' ) && shippedWord( '/feature/crm-exercises/portal/list', [], 'en_US' ) !== shippedWord( '/feature/crm-exercises/portal/list' ) && $has( $english, '<span data-ex-label>'. shippedWord( '/feature/crm-exercises/portal/mark-done', [], 'en_US' ). '</span>' ) && preg_match( '~\[\[|/feature/crm-exercises/~', $mainOf( $english ) ) === 0 );

echo "The assignment that is shown\n";

$shown = static function( string $who, string $query ) use ( $get, $shownOf ): int {
	return $shownOf( $get( $who, '/portal/exercises'. $query ) );
};
check( '?item= names the assignment that is shown, and the row of it is the current one', $shown( 'ann', '?item='. $item['arpeggios'] ) === $item['arpeggios'] && array_column( $rowsOf( $get( 'ann', '/portal/exercises?item='. $item['arpeggios'] ) ), 2 ) === [ false, true, false, false ] );
check( 'an id that is none is the default: not a number, zero, negative, with a sign, with letters after the digits, too long, an array, empty', ( static function() use ( $shown, $item ): bool {

	foreach( [ '?item=abc', '?item=0', '?item=-'. $item['arpeggios'], '?item=%2B'. $item['arpeggios'], '?item='. $item['arpeggios']. 'x', '?item=99999999999', '?item[]='. $item['arpeggios'], '?item=', '?item='. $item['arpeggios']. '.0', '?item=0'. $item['arpeggios'] ] as $query )
		if( $shown( 'ann', $query ) !== $item['scales'] )
			return false;

	return true;
} )() );
check( 'an id of another client\'s assignment, of an assignment whose exercise is gone, and of one that nobody has are the default, and say nothing of what is not there', $shown( 'ann', '?item='. $item['bobScales'] ) === $item['scales'] && $shown( 'ann', '?item='. $item['gone'] ) === $item['scales'] && $shown( 'ann', '?item=12345' ) === $item['scales']
	&& ! str_contains( (string) $get( 'ann', '/portal/exercises?item='. $item['bobScales'] )[2], 'exercise-'. $item['bobScales'] ) );
check( 'the other client sees its own list and never an assignment of the first: the ids are no way into another plan', array_column( $rowsOf( $get( 'bob', '/portal/exercises?item='. $item['scales'] ) ), 3 ) === [ 'Scales', 'Arpeggios' ] && $shown( 'bob', '?item='. $item['scales'] ) === $item['bobScales'] );

echo "Done and not done\n";

check( 'the default is the first assignment that is ticked off and not done: with the first done it is the second; the permanent one never counts as open', ( static function() use ( &$where, &$acc, $item ): bool {

	peRun( $where, 'INSERT INTO exercise_done ( item, member_id, day, at ) VALUES ( :i, :m, \'\', \'2026-12-12T08:00:00Z\' )', [ 'i' => $item['scales'], 'm' => (string) $acc['ann']['id'] ] );

	return true;
} )() );
$after = $get( 'ann', '/portal/exercises' );
check( '...with the first done the second is shown, the first row is dimmed and says Erledigt with its icon - and so does nobody else of the client: the other account has none done', $shownOf( $after ) === $item['arpeggios'] && $rowsOf( $after )[0][0] === 'crm-ex__row--done' && substr_count( (string) $after[2], 'class="crm-ex__done" data-ex-badge' ) === 1
	&& $shownOf( $get( 'ann2', '/portal/exercises' ) ) === $item['scales'] && substr_count( (string) $get( 'ann2', '/portal/exercises' )[2], 'class="crm-ex__done" data-ex-badge' ) === 0 );
$firstDone = $get( 'ann', '/portal/exercises?item='. $item['scales'] );
check( 'the card of a done assignment is on the dimmed surface, with the word and the icon in its head, and its button takes the mark back; a card that is not done has the button that marks', $has( $firstDone, 'crm-ex__card crm-card crm-ex__card--done' ) && substr_count( $cardOf( $firstDone ), 'class="crm-ex__done" data-ex-badge' ) === 1 && str_contains( $cardOf( $firstDone ), '<input type="hidden" name="on" value="0">' ) && str_contains( $cardOf( $firstDone ), shippedPiece( '/feature/crm-exercises/portal/take-back' ) )
	&& str_contains( $cardOf( $get( 'ann2', '/portal/exercises?item='. $item['scales'] ) ), '<input type="hidden" name="on" value="1">' ) && str_contains( $cardOf( $get( 'ann2', '/portal/exercises?item='. $item['scales'] ) ), shippedPiece( '/feature/crm-exercises/portal/mark-done' ) ) );
peRun( $where, 'DELETE FROM exercise_done' );
peRun( $where, 'INSERT INTO exercise_done ( item, member_id, day, at ) VALUES ( :a, :m, \'\', \'2026-12-12T08:00:00Z\' ), ( :b, :m, \'\', \'2026-12-12T08:00:00Z\' ), ( :c, :m, \'\', \'2026-12-12T08:00:00Z\' ), ( :d, :m, \'\', \'2026-12-12T08:00:00Z\' )', [ 'a' => $item['scales'], 'b' => $item['arpeggios'], 'c' => $item['metronome'], 'd' => $item['wild'], 'm' => (string) $acc['ann']['id'] ] );
$allDone = $get( 'ann', '/portal/exercises' );
check( 'with all that are ticked off done the default is the first of the list; a permanent assignment shows no mark even where a tick of it is stored, and has no form', $shownOf( $allDone ) === $item['scales'] && $rowsOf( $allDone )[2][0] === '' && $rowsOf( $allDone )[0][0] === 'crm-ex__row--current crm-ex__row--done'
	&& substr_count( (string) $allDone[2], 'class="crm-ex__row crm-ex__row--done"' ) === 2 && substr_count( (string) $allDone[2], 'class="crm-ex__row crm-ex__row--current crm-ex__row--done"' ) === 1 );
$permanent = $get( 'ann', '/portal/exercises?item='. $item['metronome'] );
check( '...the card of the permanent assignment has no form, no mark and no state', $shownOf( $permanent ) === $item['metronome'] && str_contains( $cardOf( $permanent ), '<form' ) === false && str_contains( $cardOf( $permanent ), 'crm-ex__done' ) === false && str_contains( $cardOf( $permanent ), 'Keep the beat' ) );
peRun( $where, 'DELETE FROM exercise_done' );

echo "The exercise\n";

$card = $cardOf( $get( 'ann', '/portal/exercises?item='. $item['scales'] ) );
check( 'the card has the title, the text of the owner with its line break as a break and its marks as text, and the description in the form of its field: a break, and the marks of markup and of a shortcode as text',
	str_contains( $card, '<h2 class="crm-ex__title" id="exercise-'. $item['scales']. '-title">Scales</h2>' ) && str_contains( $card, '<p class="crm-ex__text">Practice slowly<br>'. "\n". 'and evenly &#91;&#91;t]] &lt;b&gt;x&lt;/b&gt;</p>' )
	&& str_contains( $card, '<div class="crm-ex__description">Play &lt;b&gt;slowly&lt;/b&gt;.<br>'. "\n". 'Second &#91;&#91;line]] {here}</div>' ) && str_contains( $card, '<b>' ) === false );
$wild = $cardOf( $get( 'ann', '/portal/exercises?item='. $item['wild'] ) );
$wildText = str_replace( [ '[', '<', '>' ], [ '&#91;', '&lt;', '&gt;' ], PE_WILD );
check( 'a title, a description and a text of the owner with [, [[, <, { and {{ in them are the text they are: in the card, in the row and in the head - no tag, no shortcode, no placeholder is made of them, and no warning of the kernel', str_contains( $wild, 'Chords '. $wildText. '</h2>' ) && str_contains( $wild, 'Description '. $wildText. '</div>' ) && str_contains( $wild, 'Text '. $wildText. '</p>' )
	&& str_contains( $wild, '<i>' ) === false && preg_match( '~\[(?!\])~', (string) preg_replace( '~&#91;~', '', $wild ) ) === 0 && ninoWarnings() === [] );
check( 'the form of the card is a post to the form of the mark, with the token of the session, the id of the assignment, the day empty and on', str_contains( $card, '<form class="crm-ex__form" method="post" action="/.crm/exercises/done" data-ex-form>' ) && preg_match( '~name="_csrf" value="[0-9a-f]{64}"~', $card ) === 1 && str_contains( $card, '<input type="hidden" name="item" value="'. $item['scales']. '">' ) && str_contains( $card, '<input type="hidden" name="day" value="">' ) );

echo "The media\n";

$media = $card;
check( 'the media of the exercise are one section with a heading, its images a grid, the rest a list in the order of the owner', str_contains( $media, '<section class="crm-ex__media"' ) && str_contains( $media, '<h3 class="crm-ex__subtitle"' ) && substr_count( $media, '<ul class="crm-ex__images">' ) === 1 && substr_count( $media, '<ul class="crm-ex__files">' ) === 1
	&& preg_match( '~crm-ex__file--video.*crm-ex__file--audio.*crm-ex__file--pdf.*crm-ex__file--link~s', $media ) === 1 );
$medium = static fn( string $name ): int => (int) ( peRows( $where, 'SELECT m.id FROM exercise_media m WHERE m.label LIKE :l', [ 'l' => $name. '%' ] )[0]['id'] ?? 0 );
$picture = $medium( 'Picture' );
$film = $medium( 'Film' );
$sound = $medium( 'Sound' );
$sheet = $medium( 'Sheet' );
check( 'an image is a link to its file with a picture in it that loads lazily, with the size the row has, and the text for a reader that is its label as text', str_contains( $media, '<a class="crm-ex__image-link" href="/.crm/exercises/file/'. $picture. '"><img src="/.crm/exercises/file/'. $picture. '" alt="Picture '. $wildText. '" loading="lazy" decoding="async" width="3" height="2"></a>' ) );
check( 'a film has its player (controls, nothing loaded before it is played) and the link that saves it; a sound the same', str_contains( $media, '<video class="crm-ex__player" controls playsinline preload="none" src="/.crm/exercises/file/'. $film. '" aria-label="Film"></video>' ) && str_contains( $media, '<audio class="crm-ex__player" controls preload="none" src="/.crm/exercises/file/'. $sound. '" aria-label="Sound"></audio>' )
	&& str_contains( $media, 'href="/.crm/exercises/file/'. $film. '?download=1"' ) && str_contains( $media, 'href="/.crm/exercises/file/'. $sound. '?download=1"' ) );
check( 'a pdf is a link to its file that opens in a tab of its own, with the link that saves it', str_contains( $media, '<a class="crm-ex__open" href="/.crm/exercises/file/'. $sheet. '" target="_blank" rel="noopener" aria-label="'. shippedWord( '/feature/crm-exercises/portal/open-new-tab', [ '{label}' => 'Sheet '. $wildText ] ). '"><svg' ) && str_contains( shippedWord( '/feature/crm-exercises/portal/open-new-tab' ), '{label}' ) && str_contains( $media, 'href="/.crm/exercises/file/'. $sheet. '?download=1"' ) && str_contains( $media, '<span>Sheet '. $wildText. '</span>' ) );
check( 'a link opens in a new tab with noopener noreferrer, is never embedded, and its address and label are text: the brackets are entities, the ampersand is one', str_contains( $media, 'href="https://example.org/scales?x=&#91;&#91;y]]&amp;z={w}" target="_blank" rel="noopener noreferrer" aria-label="'. shippedWord( '/feature/crm-exercises/portal/open-new-tab', [ '{label}' => 'Link '. $wildText ] ). '"' ) && str_contains( $media, '<span>Link '. $wildText. '</span>' ) && str_contains( $media, '<iframe' ) === false && str_contains( $media, '<embed' ) === false );
check( 'no raw bracket, tag or place is left of a label, a name or an address of the media', str_contains( $media, '<i>' ) === false && preg_match( '~\[\[y\]\]~', $media ) === 0 && ninoWarnings() === [] );
$arp = $cardOf( $get( 'ann', '/portal/exercises?item='. $item['arpeggios'] ) );
check( 'the exercises 00002 and 2 are two exercises with two sets of media: Scales has five, Arpeggios its one picture, and neither shows a medium of the other', substr_count( $media, 'class="crm-ex__file ' ) === 4 && substr_count( $media, 'class="crm-ex__image"' ) === 1 && substr_count( $arp, 'class="crm-ex__image"' ) === 1 && str_contains( $arp, 'alt="Arpeggio picture"' ) && str_contains( $arp, 'crm-ex__file' ) === false
	&& str_contains( $media, 'Arpeggio picture' ) === false && str_contains( $arp, 'Film' ) === false );
$unmeasured = peRun( $where, 'UPDATE exercise_media SET width = 0, height = 0 WHERE id = :id', [ 'id' => $picture ] );
check( 'an image whose row has no size is drawn with none, not with 0 by 0', $unmeasured === 1 && str_contains( (string) $cardOf( $get( 'ann', '/portal/exercises?item='. $item['scales'] ) ), 'loading="lazy" decoding="async"></a>' ) );
peRun( $where, 'UPDATE exercise_media SET width = 3, height = 2 WHERE id = :id', [ 'id' => $picture ] );

echo "A file that is gone, a file that is lost, an address that is no link\n";

$goneFile = (string) peRows( $where, 'SELECT file FROM exercise_media WHERE id = :id', [ 'id' => $sound ] )[0]['file'];
peTx( $where, static fn( array &$a ): mixed => \Nino\Modules\Files\Store::removeBytes( $a, $goneFile ) );
$goneCard = $cardOf( $get( 'ann', '/portal/exercises?item='. $item['scales'] ) );
check( 'a file that Files carries as gone is a sentence in the place of the player and of the link that saves it: the other media stay', str_contains( $goneCard, '<li class="crm-ex__file crm-ex__file--gone">' ) && str_contains( $goneCard, shippedPiece( '/feature/crm-exercises/portal/gone' ) ) && str_contains( $goneCard, '<audio' ) === false && str_contains( $goneCard, '/file/'. $sound ) === false
	&& str_contains( $goneCard, '<video' ) && str_contains( $goneCard, '/file/'. $sheet ) );
$english = $cardOf( $get( 'ann', '/portal/exercises?item='. $item['scales'], [ 'locale' => 'en_US' ] ) );
check( '...and in English', str_contains( $english, shippedPiece( '/feature/crm-exercises/portal/gone', 'en_US' ) ) );
$path = peTx( $where, static fn( array &$a ): ?string => \Nino\Modules\Files::path( $a, (string) peRows( $where, 'SELECT file FROM exercise_media WHERE id = :id', [ 'id' => $film ] )[0]['file'] ) );
rename( (string) $path, $path. '.away' );
check( 'a file whose bytes are not on the disk is that sentence as well, and no address of it is offered', str_contains( (string) $cardOf( $get( 'ann', '/portal/exercises?item='. $item['scales'] ) ), '/file/'. $film ) === false && substr_count( $cardOf( $get( 'ann', '/portal/exercises?item='. $item['scales'] ) ), 'crm-ex__file--gone' ) === 2 );
rename( $path. '.away', (string) $path );
peRun( $where, 'UPDATE exercise_media SET url = :u WHERE kind = \'link\'', [ 'u' => 'javascript:alert(1)' ] );
$noLink = $cardOf( $get( 'ann', '/portal/exercises?item='. $item['scales'] ) );
check( 'a row of a link whose address is no address the rules of a link take - kept in the database by hand - is its label as text, with no link', str_contains( $noLink, 'javascript:' ) === false && str_contains( $noLink, 'crm-ex__file--link' ) && str_contains( $noLink, '<span class="crm-ex__open">' ) );
peRun( $where, 'UPDATE exercise_media SET url = :u WHERE kind = \'link\'', [ 'u' => 'https://example.org/scales?x=[[y]]&z={w}' ] );

echo "The exercise that is gone, the type that cannot be read\n";

$type = (string) file_get_contents( $where. '/private/elements/crm-exercises.php' );
file_put_contents( $where. '/private/elements/crm-exercises.php', "<?php\nreturn 'broken';\n" );
$broken = $get( 'ann', '/portal/exercises' );
check( 'a type that cannot be read is said: the exercises cannot be loaded at the moment - never that there are none; no list, no card, no form', $broken[0] === 200 && $has( $broken, shippedPiece( '/feature/crm-exercises/portal/unavailable' ) ) && $has( $broken, shippedPiece( '/feature/crm-exercises/portal/empty' ) ) === false && $rowsOf( $broken ) === [] && $has( $broken, '<form class="crm-ex__form"' ) === false && ninoWarnings() === [] );
check( '...and the entry of the navigation is there, so that the page can say it', preg_match( '~<a[^>]*href="/portal/exercises"~', (string) $get( 'dan', '/portal' )[2] ) === 1 );
file_put_contents( $where. '/private/elements/crm-exercises.php', $type );
$fine = $get( 'ann', '/portal/exercises' );
check( 'the type that is readable once more gives the list as it was: the assignment of the exercise that is gone is no line, and nothing is said of it', $rowsOf( $fine ) === $rows && $has( $fine, '00099' ) === false && ninoWarnings() === [] );
$onlyGone = $get( 'ann', '/portal/exercises' );
peRun( $where, 'DELETE FROM exercise_items WHERE client_id = :c AND exercise <> \'00099\'', [ 'c' => $ids['ada'] ] );
peRun( $where, 'UPDATE exercise_plans SET text = \'\' WHERE client_id = :c', [ 'c' => $ids['ada'] ] );
$bare = $get( 'ann', '/portal/exercises' );
check( 'a plan whose every exercise is gone is the sentence that nothing is assigned, and a 200', $bare[0] === 200 && $has( $bare, shippedPiece( '/feature/crm-exercises/portal/empty' ) ) && $rowsOf( $bare ) === [] && $onlyGone[0] === 200 );

echo "No plan, a text only\n";

$dan = $get( 'dan', '/portal/exercises' );
$cleo = $get( 'cleo', '/portal/exercises' );
check( 'a client with no plan is told that nothing is assigned yet, in a 200 and with no list; a client with a text and no assignment has the text over that sentence', $dan[0] === 200 && $has( $dan, shippedPiece( '/feature/crm-exercises/portal/empty' ) ) && $rowsOf( $dan ) === [] && $cleo[0] === 200 && $has( $cleo, '<p class="crm-ex__lead">Only a text</p>' ) && $has( $cleo, shippedPiece( '/feature/crm-exercises/portal/empty' ) ) );
$entry = static fn( array $r ): bool => preg_match( '~<a[^>]*href="/portal/exercises"~', (string) $r[2] ) === 1;
check( 'the entry of the navigation is there for a client who has an assignment whose exercise there is, or a text for the page, and not for one who has neither - nor for one whose every assignment is of an exercise that is gone', $entry( $get( 'bob', '/portal' ) ) === true && $entry( $get( 'cleo', '/portal' ) ) === true && $entry( $get( 'dan', '/portal' ) ) === false && $entry( $get( 'ann', '/portal' ) ) === false );

echo "The form of the mark\n";

[ $where, $owner, $acc, $ids, $item ] = $world( 'pe-post', PE_BASE );
peTx( $where, static fn( array &$a ): mixed => \Nino\Modules\Crm\Settings::set( $a, \Nino\Modules\CrmExercises\Done::ATTEMPTS, '5000' ) );
$set = static fn( string $key, string $value ): mixed => peTx( $where, static fn( array &$a ): mixed => \Nino\Modules\Crm\Settings::set( $a, $key, $value ) );
$locate = static fn( array $r ): string => (string) ( $r[1]['Location'] ?? '' );
$on = static fn( int $id, array $more = [] ): array => $more + [ 'item' => (string) $id, 'day' => '', 'on' => '1' ];
$off = static fn( int $id, array $more = [] ): array => $more + [ 'item' => (string) $id, 'day' => '', 'on' => '0' ];
$scales = $item['scales'];
$adaLog = static fn( string $kind = '' ): array => $log( $ids['ada'], $kind );

$r = $post( 'ann', $on( $scales ) );
check( 'a post marks the assignment: a 303 to the page with the assignment, the state and the place of its card - one row for the account, the day empty, and one line of the logbook with the title, the address of the account and the id of the assignment',
	$r[0] === 303 && $locate( $r ) === '/portal/exercises?item='. $scales. '&done-state=done#exercise-'. $scales && $marks() === [ [ $scales, 'ann', '' ] ] && $adaLog( 'exercise-done' ) === [ [ 'exercise-done', (string) $scales, 'ann@example.org', [ 'title' => 'Scales', 'day' => '' ] ] ] );
check( 'the mark is the account\'s own: the other account of the client sees the assignment as not done, and shows it by default', $rowsOf( $get( 'ann2', '/portal/exercises' ) )[0][0] === 'crm-ex__row--current' && $shownOf( $get( 'ann2', '/portal/exercises' ) ) === $scales && str_contains( $cardOf( $get( 'ann2', '/portal/exercises?item='. $scales ) ), 'crm-ex__card--done' ) === false );
$landed = $get( 'ann', $locate( $r ) );
check( 'the page it leads to says so in the card of the assignment, and the assignment is done: its row is dimmed, its card too, and the next open one is not the one shown by default', $landed[0] === 200 && str_contains( $cardOf( $landed ), shippedPiece( '/feature/crm-exercises/portal/state-done' ) ) && str_contains( $cardOf( $landed ), 'crm-note--success' ) && $shownOf( $landed ) === $scales && $shownOf( $get( 'ann', '/portal/exercises' ) ) === $item['arpeggios'] );
$second = $post( 'ann', $on( $scales ) );
check( 'the same post a second time changes nothing and is answered as the first: one row, one line of the logbook, the same address', $locate( $second ) === $locate( $r ) && $second[0] === 303 && count( $marks() ) === 1 && count( $adaLog( 'exercise-%done' ) ) === 1 );
$r2 = $post( 'ann2', $on( $scales ) );
check( 'the other account of the client marks the same assignment as its own: two rows, one for each; each sees it as done, and the plan of the owner shows both', $r2[0] === 303 && $marks() === [ [ $scales, 'ann', '' ], [ $scales, 'ann2', '' ] ] && count( $adaLog( 'exercise-done' ) ) === 2
	&& $rowsOf( $get( 'ann', '/portal/exercises' ) )[0][0] === 'crm-ex__row--done' && $rowsOf( $get( 'ann2', '/portal/exercises' ) )[0][0] === 'crm-ex__row--done'
	&& count( array_filter( (array) peBody( $where, $owner, 'crm-exercises/plan', [ 'client' => $ids['ada'] ] )['items'][0]['stand'], static fn( array $stand ): bool => $stand['whole'] === true ) ) === 2 );
$undo = $post( 'ann', $off( $scales ) );
check( 'taking the mark back deletes the row of that account and no other, says so, and writes one line - the second takes nothing back and writes none', $undo[0] === 303 && $locate( $undo ) === '/portal/exercises?item='. $scales. '&done-state=undone#exercise-'. $scales && $marks() === [ [ $scales, 'ann2', '' ] ] && count( $adaLog( 'exercise-undone' ) ) === 1
	&& $locate( $post( 'ann', $off( $scales ) ) ) === $locate( $undo ) && count( $adaLog( 'exercise-undone' ) ) === 1 && $marks() === [ [ $scales, 'ann2', '' ] ] );
check( 'the page after it says so, and the assignment is not done for the account that took the mark back', str_contains( $cardOf( $get( 'ann', $locate( $undo ) ) ), shippedPiece( '/feature/crm-exercises/portal/state-undone' ) ) && $rowsOf( $get( 'ann', '/portal/exercises' ) )[0][0] === 'crm-ex__row--current' );
peRun( $where, 'DELETE FROM exercise_done' );
peRun( $where, 'DELETE FROM logbook WHERE source = \'crm-exercises\' AND kind IN ( \'exercise-done\', \'exercise-undone\' )' );

echo "What does not fit\n";

$refused = static fn( array $r ): string => $r[0]. ' '. $locate( $r );
check( 'a permanent assignment has no mark: the state invalid on the page, nothing written, no line of the logbook', $refused( $post( 'ann', $on( $item['metronome'] ) ) ) === '303 /portal/exercises?item='. $item['metronome']. '&done-state=invalid#exercise-'. $item['metronome'] && $refused( $post( 'ann', $off( $item['metronome'] ) ) ) === '303 /portal/exercises?item='. $item['metronome']. '&done-state=invalid#exercise-'. $item['metronome'] && $marks() === [] && $adaLog( 'exercise-%done' ) === [] );
check( 'a day of an occurrence does not fit this view: the same state - a day that is a day, one that is none, one that is long - and nothing is written', ( static function() use ( $post, $on, $scales, $refused, $marks ): bool {

	foreach( [ '2026-12-14', '2026-02-30', '2026-12-14 ', 'x', str_repeat( '9', 300 ) ] as $day )
		if( $refused( $post( 'ann', $on( $scales, [ 'day' => $day ] ) ) ) !== '303 /portal/exercises?item='. $scales. '&done-state=invalid#exercise-'. $scales )
			return false;

	return $marks() === [];
} )() );
check( 'a value of on that is no switch is the same state, and a post with no on and no day at all: no day is the day empty, no on is no switch', $refused( $post( 'ann', [ 'item' => (string) $scales, 'day' => '', 'on' => '2' ] ) ) === '303 /portal/exercises?item='. $scales. '&done-state=invalid#exercise-'. $scales && $refused( $post( 'ann', [ 'item' => (string) $scales ] ) ) === '303 /portal/exercises?item='. $scales. '&done-state=invalid#exercise-'. $scales
	&& $marks() === [] && $refused( $post( 'ann', [ 'item' => (string) $scales, 'on' => '1' ] ) ) === '303 /portal/exercises?item='. $scales. '&done-state=done#exercise-'. $scales && $marks() === [ [ $scales, 'ann', '' ] ] );
peRun( $where, 'DELETE FROM exercise_done' );
$script = static fn( int $id, array $fields ): array => $post( 'ann', $fields + [ 'item' => (string) $id, 'day' => '', 'on' => '1', 'script' => '1' ] );
check( 'with the script the answer is json: the new state of a mark, and of a mark taken back; and the error with its code for what does not fit - the permanent assignment, a day, a value of on', $script( $scales, [] )[0] === 200 && $script( $scales, [] )[2] === [ 'state' => 'done', 'item' => $scales, 'done' => true ] && $script( $scales, [ 'on' => '0' ] )[2] === [ 'state' => 'undone', 'item' => $scales, 'done' => false ]
	&& $script( $item['metronome'], [] )[0] === 409 && ( $script( $item['metronome'], [] )[2]['code'] ?? '' ) === 'crm_exercises_day' && ( $script( $scales, [ 'day' => '2026-12-14' ] )[2]['code'] ?? '' ) === 'crm_exercises_day' && $script( $scales, [ 'on' => '7' ] )[0] === 400 && ( $script( $scales, [ 'on' => '7' ] )[2]['code'] ?? '' ) === 'crm_exercises_on' && $marks() === [] );
check( 'the answer of the script says nothing of the page: no location, nothing cached', ( $script( $scales, [] )[1]['Location'] ?? '' ) === '' && ( $script( $scales, [] )[1]['Cache-Control'] ?? '' ) !== 'public' );
peRun( $where, 'DELETE FROM exercise_done' );
peRun( $where, 'DELETE FROM logbook WHERE source = \'crm-exercises\' AND kind IN ( \'exercise-done\', \'exercise-undone\' )' );

echo "Who and what: one answer\n";

$unknown = $post( 'ann', $on( 987654 ) );
check( 'an assignment nobody has is a 404 in plain text that is kept by no cache, with nothing in it', $unknown[0] === 404 && $unknown[2] === 'Not Found' && ( $unknown[1]['Cache-Control'] ?? '' ) === 'no-store' && str_starts_with( (string) ( $unknown[1]['Content-Type'] ?? '' ), 'text/plain' ) && ( $unknown[1]['Location'] ?? '' ) === '' );
$same = peSame( $unknown );
$sames = [];

foreach( [ 'the assignment of another client' => [ 'ann', $item['bobScales'] ], 'the assignment of an exercise that is gone' => [ 'ann', $item['gone'] ], 'no id' => [ 'ann', '' ], 'a word' => [ 'ann', 'abc' ], 'zero' => [ 'ann', '0' ], 'a negative number' => [ 'ann', '-'. $scales ], 'digits and a letter' => [ 'ann', $scales. 'x' ], 'eleven digits' => [ 'ann', '12345678901' ], 'a leading zero' => [ 'ann', '0'. $scales ], 'an address' => [ 'ann', 'https://evil.example/' ] ] as $label => [ $who, $id ] )
	$sames[$label] = peSame( $post( $who, [ 'item' => (string) $id, 'day' => '', 'on' => '1' ] ) ) === $same;

check( 'each of these is that same 404 - status, headers and body - and writes nothing: '. implode( ', ', array_keys( $sames ) ), array_filter( $sames, static fn( bool $same ): bool => $same === false ) === [] && $marks() === [] );
$arrayItem = peSame( $post( 'ann', [ 'item' => [ (string) $scales ], 'day' => '', 'on' => '1' ] ) );
check( 'an item that is a list is the same 404 as well', $arrayItem === $same && $marks() === [] );

$pairs = static function() use ( $post, $on, $scales, $acc ): array {

	return [ 'a visitor' => peSame( $post( '', $on( $scales ) ) ), 'a member of no client' => peSame( $post( 'eve', $on( $scales ) ) ), 'the account of another client' => peSame( $post( 'bob', $on( $scales ) ) ) ];
};
$first = $pairs();
$next = $pairs();
check( 'a visitor, a member of no client and the account of another client who names an assignment that exists get that 404, and the next request is answered the same', array_unique( array_merge( array_values( $first ), array_values( $next ) ) ) === [ $same ] && $marks() === [] );
$set( 'privacy_text', 'Privacy text' );
$held = peSame( $post( 'ann', $on( $scales ) ) );
$heldAgain = peSame( $post( 'ann', $on( $scales ) ) );
$heldPage = $get( 'ann', '/portal/exercises' );
$set( 'privacy_text', '' );
check( 'the account of the right client with a step of the gate to take gets it too, the next time as well - and nothing is written; its page leads to the step', $held === $same && $heldAgain === $same && $marks() === [] && $heldPage[0] === 303 );
check( 'with the step done the post goes through: the same account marks the same assignment', $post( 'ann', $on( $scales ) )[0] === 303 && $marks() === [ [ $scales, 'ann', '' ] ] );
peRun( $where, 'DELETE FROM exercise_done' );
peRun( $where, 'DELETE FROM logbook WHERE source = \'crm-exercises\' AND kind IN ( \'exercise-done\', \'exercise-undone\' )' );

$type = (string) file_get_contents( $where. '/private/elements/crm-exercises.php' );
file_put_contents( $where. '/private/elements/crm-exercises.php', "<?php\nreturn 'broken';\n" );
$typeAnn = $post( 'ann', $on( $scales ) );
$typeBob = $post( 'bob', $on( $scales ) );
$typeNobody = $post( '', $on( $scales ) );
$typeUnknown = $post( 'ann', $on( 987654 ) );
file_put_contents( $where. '/private/elements/crm-exercises.php', $type );
check( 'while the type of the exercises cannot be read the account whose assignment it is gets a 503 with Retry-After - the assignment is no assignment of an exercise that is gone - and anybody else the 404, which says nothing; nothing is written', $typeAnn[0] === 503 && ( $typeAnn[1]['Retry-After'] ?? '' ) === '5' && ( $typeAnn[1]['Cache-Control'] ?? '' ) === 'no-store' && peSame( $typeBob ) === $same && peSame( $typeNobody ) === $same && peSame( $typeUnknown ) === $same && $marks() === [] );
check( 'an account that is signed in as the visitor answers the same with the script: the 404 says nothing', peSame( $post( '', $on( $scales, [ 'script' => '1' ] ) ) ) === $same && peSame( $post( 'bob', $on( $scales, [ 'script' => '1' ] ) ) ) === $same );

echo "The token and the count\n";

$expired = $post( 'ann', $on( $scales ), [ 'token' => false ] );
$wrong = $post( 'ann', $on( $scales ), [ 'token' => str_repeat( 'a', 64 ) ] );
$visitor = $post( '', $on( 987654 ), [ 'token' => false ] );
check( 'a post with no token, or with one that is not the session\'s, is the state expired - and is that for everybody: it says nothing of the assignment, which may be anybody\'s or nobody\'s - and nothing is written', $expired[0] === 303 && $locate( $expired ) === '/portal/exercises?item='. $scales. '&done-state=expired#exercise-'. $scales && $locate( $wrong ) === $locate( $expired )
	&& $locate( $visitor ) === '/portal/exercises?item=987654&done-state=expired#exercise-987654' && $marks() === [] );
check( 'a posted item that is no id never gets into the address it goes to: the state alone', $locate( $post( 'ann', [ 'item' => '//evil.example/x', 'on' => '1' ], [ 'token' => false ] ) ) === '/portal/exercises?done-state=expired' && $locate( $post( '', [ 'item' => "1\r\nLocation: /x", 'on' => '1' ], [ 'token' => false ] ) ) === '/portal/exercises?done-state=expired' );
$gone = $post( 'ann', $on( $scales, [ 'script' => '1' ] ), [ 'token' => false ] );
check( 'with the script the same is a 409 with its code, which is no redirect', $gone[0] === 409 && ( $gone[2]['code'] ?? '' ) === 'crm_exercises_expired' && ( $gone[1]['Location'] ?? '' ) === '' );
$ip = '10.20.30.40';
$set( \Nino\Modules\CrmExercises\Done::ATTEMPTS, '3' );
$tries = [];

for( $n = 0; $n < 6; $n++ )
	$post( 'ann', $on( $scales ), [ 'token' => false, 'ip' => $ip ] );

foreach( [ 'ann', 'bob', '' ] as $who )
	$tries[$who] = $post( $who, $on( $scales ), [ 'ip' => $ip ] );

check( 'the posts that were refused for their token are not counted: six of them from one address and the address still has all its three tries - the first of the next is a post that is answered by what it is', $locate( $tries['ann'] ) === '/portal/exercises?item='. $scales. '&done-state=done#exercise-'. $scales && $tries['bob'][0] === 404 && $tries[''][0] === 404 );
$over = [ $post( 'ann', $on( $scales ), [ 'ip' => $ip ] ), $post( 'bob', $on( $scales ), [ 'ip' => $ip ] ), $post( '', $on( 55 ), [ 'ip' => $ip ] ), $post( 'ann', $on( $scales, [ 'script' => '1' ] ), [ 'ip' => $ip ] ) ];
check( 'over the number of the setting the state is limit for everybody who posts from that address - the account, the account of another client, a visitor - and with the script a 429; and the first post over the number is already refused, nothing is looked at before', $locate( $over[0] ) === '/portal/exercises?item='. $scales. '&done-state=limit#exercise-'. $scales && $locate( $over[1] ) === $locate( $over[0] ) && $locate( $over[2] ) === '/portal/exercises?item=55&done-state=limit#exercise-55'
	&& $over[3][0] === 429 && ( $over[3][2]['code'] ?? '' ) === 'crm_exercises_limit' && $marks() === [ [ $scales, 'ann', '' ] ] );
check( 'another address is not affected', $post( 'ann', $off( $scales ), [ 'ip' => '10.20.30.41' ] )[0] === 303 && $marks() === [] );
check( 'the setting takes a whole number from 1 to 10000 and nothing else, and the switch of the logbook 0 or 1', ( static function() use ( $set ): bool {

	foreach( [ '0', '10001', '-1', '1.5', '', 'x', '01', '+3' ] as $value )
		if( $set( \Nino\Modules\CrmExercises\Done::ATTEMPTS, $value ) === true )
			return false;

	foreach( [ '', '2', 'on', 'true' ] as $value )
		if( $set( \Nino\Modules\CrmExercises\Done::LOGGED, $value ) === true )
			return false;

	return $set( \Nino\Modules\CrmExercises\Done::ATTEMPTS, '10000' ) === true && $set( \Nino\Modules\CrmExercises\Done::ATTEMPTS, '300' ) === true && $set( \Nino\Modules\CrmExercises\Done::LOGGED, '0' ) === true && $set( \Nino\Modules\CrmExercises\Done::LOGGED, '1' ) === true;
} )() );
$set( \Nino\Modules\CrmExercises\Done::ATTEMPTS, '5000' );
check( 'the defaults are 300 tries an hour and the logbook on', ( static function() use ( &$where ): array {

	[ $fresh ] = peWorld( 'pe-defaults', PE_BASE );

	return peTx( $fresh, static fn( array &$a ): array => [ \Nino\Modules\Crm\Settings::get( $a, 'exercises_done_attempts' ), \Nino\Modules\Crm\Settings::get( $a, 'exercises_done_logged' ) ] );
} )() === [ '300', '1' ] );

echo "The logbook\n";

peRun( $where, 'DELETE FROM exercise_done' );
peRun( $where, 'DELETE FROM logbook WHERE source = \'crm-exercises\' AND kind IN ( \'exercise-done\', \'exercise-undone\' )' );
$set( \Nino\Modules\CrmExercises\Done::LOGGED, '0' );
$silent = $post( 'ann', $on( $item['arpeggios'] ) );
$silentBack = $post( 'ann', $off( $item['arpeggios'] ) );
$set( \Nino\Modules\CrmExercises\Done::LOGGED, '1' );
check( 'where the setting is off the mark goes and the mark is taken back, and no line of the logbook is written for either', $silent[0] === 303 && $locate( $silent ) === '/portal/exercises?item='. $item['arpeggios']. '&done-state=done#exercise-'. $item['arpeggios'] && $locate( $silentBack ) === '/portal/exercises?item='. $item['arpeggios']. '&done-state=undone#exercise-'. $item['arpeggios'] && $adaLog( 'exercise-%done' ) === [] && $marks() === [] );
$post( 'ann', $on( $item['wild'] ) );
$entries = $adaLog( 'exercise-done' );
check( 'the line of a title with marks in it holds the title as it is: no bracket, tag or place is turned into anything, in the line and in what the owner is told of it', $entries === [ [ 'exercise-done', (string) $item['wild'], 'ann@example.org', [ 'title' => 'Chords '. PE_WILD, 'day' => '' ] ] ]
	&& ( static function() use ( $where, $owner, $ids, $item ): bool {

		$told = (array) json_decode( (string) json_encode( peBody( $where, $owner, 'crm-logbook/list', [ 'client' => (string) $ids['ada'] ] ) ), true );
		$found = array_values( array_filter( (array) ( $told['entries'] ?? [] ), static fn( array $entry ): bool => $entry['kind'] === 'exercise-done' ) );

		return count( $found ) === 1 && ( $found[0]['data']['title'] ?? '' ) === 'Chords '. PE_WILD && $found[0]['by'] === 'ann@example.org' && $found[0]['source'] === 'crm-exercises';
	} )() );
check( 'a title of more than the value of the logbook is cut, and one with a line break in it is one line: the mark is kept all the same', ( static function() use ( &$where, $owner, $ids, $item, $post, $on, $marks ): bool {

	$long = "Long\nline ". str_repeat( 'é', 300 );
	peExercise( $where, $owner, '00007', $long );
	$id = pePlan( $where, $owner, $ids['bob'], [ [ '00007', [] ] ] )[0];
	$answer = $post( 'bob', $on( $id ) );
	$line = peRows( $where, 'SELECT data FROM logbook WHERE ref = :r AND kind = \'exercise-done\'', [ 'r' => (string) $id ] );
	$data = (array) json_decode( (string) ( $line[0]['data'] ?? '' ), true );

	return $answer[0] === 303 && count( $line ) === 1 && mb_strlen( (string) $data['title'], 'UTF-8' ) === \Nino\Modules\Crm\Logbook::VALUE && str_contains( (string) $data['title'], "\n" ) === false && str_starts_with( (string) $data['title'], 'Long' );
} )() );
check( 'the lines are about the client of the account and nobody else\'s: the logbook of the other client has none of Ada\'s', $log( $ids['bob'], 'exercise-done' ) !== [] && array_filter( $log( $ids['bob'], 'exercise-done' ), static fn( array $line ): bool => in_array( $line[1], [ (string) $item['wild'], (string) $item['scales'] ], true ) ) === [] && ninoWarnings() === [] );

echo "What the page says after a post\n";

$states = [ 'done' => [ shippedPiece( '/feature/crm-exercises/portal/state-done' ), shippedPiece( '/feature/crm-exercises/portal/state-done', 'en_US' ), 'success' ], 'undone' => [ shippedPiece( '/feature/crm-exercises/portal/state-undone' ), shippedPiece( '/feature/crm-exercises/portal/state-undone', 'en_US' ), 'success' ], 'expired' => [ shippedPiece( '/feature/crm-exercises/portal/state-expired' ), shippedPiece( '/feature/crm-exercises/portal/state-expired', 'en_US' ), 'warning' ], 'limit' => [ shippedPiece( '/feature/crm-exercises/portal/state-limit' ), shippedPiece( '/feature/crm-exercises/portal/state-limit', 'en_US' ), 'warning' ], 'invalid' => [ shippedPiece( '/feature/crm-exercises/portal/state-invalid' ), shippedPiece( '/feature/crm-exercises/portal/state-invalid', 'en_US' ), 'warning' ] ];
$said = [];

foreach( $states as $state => [ $de, $en, $tone ] ) {

	$one = $cardOf( $get( 'ann', '/portal/exercises?item='. $scales. '&done-state='. $state ) );
	$two = $cardOf( $get( 'ann', '/portal/exercises?item='. $scales. '&done-state='. $state, [ 'locale' => 'en_US' ] ) );
	$said[$state] = str_contains( $one, $de ) && str_contains( $two, $en ) && $de !== $en && str_contains( $one, 'crm-note--'. $tone );
}

check( 'each state of a post is a sentence in the card, in both languages, a success or a warning: '. implode( ', ', array_keys( $states ) ), array_filter( $said, static fn( bool $ok ): bool => $ok === false ) === [] );
check( 'a state that is none - a word, markup, a list - is no sentence and no note, and nothing of it is on the page', ( static function() use ( $get, $cardOf, $scales ): bool {

	foreach( [ 'nope', '%3Cscript%3E', 'done%20', '', 'Done' ] as $state )
		if( str_contains( $cardOf( $get( 'ann', '/portal/exercises?item='. $scales. '&done-state='. $state ) ), 'crm-ex__note' ) === true )
			return false;

	return str_contains( $cardOf( $get( 'ann', '/portal/exercises?item='. $scales. '&done-state[]=done' ) ), 'crm-ex__note' ) === false;
} )() );

echo "A line of the logbook that fails, the page for a visitor\n";

peRun( $where, 'DELETE FROM exercise_done' );
peRun( $where, 'DELETE FROM logbook WHERE source = \'crm-exercises\' AND kind IN ( \'exercise-done\', \'exercise-undone\' )' );
peRun( $where, 'CREATE TRIGGER pe_no_line BEFORE INSERT ON logbook WHEN NEW.kind = \'exercise-done\' BEGIN SELECT RAISE( ABORT, \'no line\' ); END' );
ninoWarnings();
$noLine = $post( 'ann', $on( $scales ) );
$warned = ninoWarnings();
peRun( $where, 'DROP TRIGGER pe_no_line' );
check( 'a line of the logbook that cannot be written is a warning and holds the mark back from nothing: the post is the 303 of a mark that was made, the row is there, no line is', $noLine[0] === 303 && $locate( $noLine ) === '/portal/exercises?item='. $scales. '&done-state=done#exercise-'. $scales && $marks() === [ [ $scales, 'ann', '' ] ] && $adaLog( 'exercise-done' ) === []
	&& count( array_filter( $warned, static fn( string $w ): bool => str_starts_with( $w, 'CrmExercises: the logbook entry exercise-done' ) ) ) === 1 );
peRun( $where, 'DELETE FROM exercise_done' );

$plainPage = static fn( array $r, string $uri ): string => str_replace( [ $uri, rawurlencode( $uri ) ], [ '/portal/page', '%2Fportal%2Fpage' ], (string) preg_replace( [ '~nonce="[^"]*"~', '~name="_csrf" value="[^"]*"~', '~<title>.*?</title>~s', '~crm-head__title">[^<]*<~', '~\s+~' ], [ 'nonce=""', 'name="_csrf" value=""', '', 'crm-head__title"><', ' ' ], (string) $r[2] ) );
$doorOk = true;

foreach( [ 'a visitor' => '', 'a member of no client' => 'eve' ] as $label => $who ) {

	$mine = $get( $who, '/portal/exercises' );
	$other = $get( $who, '/portal/projekte' );
	$withItem = $get( $who, '/portal/exercises?item='. $item['scales'] );
	check( $label. ' gets from the page of the exercises what the portal gives on any other page: the same status ('. $mine[0]. '), the same place to go to, the same page but for its title - and with ?item= of an assignment the same, and nothing of an exercise', $mine[0] === $other[0] && ( $mine[1]['Location'] ?? '' ) === ( $other[1]['Location'] ?? '' ) && $plainPage( $mine, '/portal/exercises' ) === $plainPage( $other, '/portal/projekte' )
		&& $withItem[0] === $mine[0] && str_replace( '/portal/exercises', '/portal/page', $plainPage( $withItem, '/portal/exercises?item='. $item['scales'] ) ) === $plainPage( $mine, '/portal/exercises' ) && preg_match( '~crm-ex__|Scales~', (string) $withItem[2] ) === 0 );
}

check( 'with ?item= of the assignment of another client the account shows its own default, and nothing of the other\'s', $shownOf( $get( 'bob', '/portal/exercises?item='. $item['scales'] ) ) === $item['bobScales'] && $shownOf( $get( 'ann', '/portal/exercises?item='. $item['bobScales'] ) ) === $item['scales'] );

echo "The database is held by another process\n";

peRun( $where, 'DELETE FROM exercise_done' );
$lock = peLock( $where );
$heldPost = $post( 'ann', $on( $scales ) );
$heldPage = $get( 'ann', '/portal/exercises' );
$freed = peUnlock( $lock );
check( 'while another process holds the write lock of the database the post is a 503 with Retry-After and no store - nothing is written, nothing is said that the assignment is not there - and the page is the busy page of the portal, a 503 too; the lock is let go', $lock[2] === 'locked' && $freed === 'free' && $heldPost[0] === 503 && ( $heldPost[1]['Retry-After'] ?? '' ) === '5' && ( $heldPost[1]['Cache-Control'] ?? '' ) === 'no-store' && $marks() === []
	&& $heldPage[0] === 503 && ( $heldPage[1]['Retry-After'] ?? '' ) === '5' && $rowsOf( $heldPage ) === [] );
check( 'with the lock gone the same post goes through and the page is the list', $post( 'ann', $on( $scales ) )[0] === 303 && $marks() === [ [ $scales, 'ann', '' ] ] && count( $rowsOf( $get( 'ann', '/portal/exercises' ) ) ) === 4 );
peRun( $where, 'DELETE FROM exercise_done' );
peRun( $where, 'DELETE FROM logbook WHERE source = \'crm-exercises\' AND kind IN ( \'exercise-done\', \'exercise-undone\' )' );

echo "The statements of the page\n";

// A plan of two hundred assignments of one exercise next to a plan of two: the page reads each once, so that the statements it runs are the same
$crowd = (int) $ids['dan'];

for( $n = 0; $n < 200; $n++ )
	peRun( $where, 'INSERT INTO exercise_items ( client_id, exercise, position, created ) VALUES ( :c, :e, :p, \'2026-12-12T10:00:00Z\' )', [ 'c' => $crowd, 'e' => $n % 2 === 0 ? '00002' : '2', 'p' => $n ] );

peRun( $where, 'INSERT INTO exercise_done ( item, member_id, day, at ) SELECT id, :m, \'\', \'2026-12-12T08:00:00Z\' FROM exercise_items WHERE client_id = :c AND id % 3 = 0', [ 'c' => $crowd, 'm' => (string) $acc['dan']['id'] ] );
$count = static function( string $who, string $uri ) use ( &$where, &$acc ): array {

	$session = $acc[$who]['session'];
	$counted = 0;
	$r = peServe( $where, $session, $uri, 'GET', [], [ 'hook' => static function( array &$a ) use ( &$counted ): void {

		\Nino\Modules\Crm\Db::pdo( $a )->setAttribute( \PDO::ATTR_STATEMENT_CLASS, [ PeCounting::class ] );
		PeCounting::$count = 0;
	} ] );

	return [ PeCounting::$count, $r ];
};
[ $two, $pageTwo ] = $count( 'bob', '/portal/exercises' );
[ $crowded, $pageCrowd ] = $count( 'dan', '/portal/exercises' );
[ $crowdedItem, ] = $count( 'dan', '/portal/exercises?item='. (int) ( peRows( $where, 'SELECT id FROM exercise_items WHERE client_id = :c ORDER BY position DESC LIMIT 1', [ 'c' => $crowd ] )[0]['id'] ?? 0 ) );
echo "  --  the page runs ". $two. " statements for a plan of two assignments, ". $crowded. " for two hundred, ". $crowdedItem. " for two hundred with the last one chosen\n";
check( 'the page of a plan of two hundred assignments runs as many statements as the page of a plan of two - each thing it reads is read once, whatever the plan - and the list has every one of them', $two > 0 && $crowded === $two && $crowdedItem === $two && count( $rowsOf( $pageCrowd ) ) === 200 && count( $rowsOf( $pageTwo ) ) === 3 );
check( 'the marks of the two hundred are read for the account: every third row is done, and the first open one is the default', substr_count( (string) $pageCrowd[2], 'crm-ex__row--done' ) === 67 && $rowsOf( $pageCrowd )[1][2] === true );
[ $postStatements ] = ( static function() use ( &$where, &$acc, $crowd ): array {

	$session = $acc['dan']['session'];
	$id = (int) ( peRows( $where, 'SELECT id FROM exercise_items WHERE client_id = :c AND id % 3 = 1 ORDER BY id LIMIT 1', [ 'c' => $crowd ] )[0]['id'] ?? 0 );
	$r = peServe( $where, $session, '/.crm/exercises/done', 'POST', [ 'item' => (string) $id, 'day' => '', 'on' => '1' ], [ 'hook' => static function( array &$a ): void {

		\Nino\Modules\Crm\Db::pdo( $a )->setAttribute( \PDO::ATTR_STATEMENT_CLASS, [ PeCounting::class ] );
		PeCounting::$count = 0;
	} ] );

	return [ PeCounting::$count, $r ];
} )();
echo "  --  a post of a mark runs ". $postStatements. " statements in a plan of two hundred\n";
check( 'a post of a mark in a plan of two hundred asks for the assignment, not for the plan', $postStatements > 0 && $postStatements < 40 );

echo "The files route on the host of the portal\n";

$fileId = (int) ( peRows( $where, 'SELECT id FROM exercise_media WHERE kind = \'pdf\'' )[0]['id'] ?? 0 );
$set( 'portal_host', 'portal.example.org' );
$onPortal = $get( 'ann', '/.crm/exercises/file/'. $fileId, [ 'server' => [ 'HTTP_HOST' => 'portal.example.org' ] ] );
$bobPortal = $get( 'bob', '/.crm/exercises/file/'. $fileId, [ 'server' => [ 'HTTP_HOST' => 'portal.example.org' ] ] );
$nobodyPortal = $get( '', '/.crm/exercises/file/'. $fileId, [ 'server' => [ 'HTTP_HOST' => 'portal.example.org' ] ] );
$none = $get( 'ann', '/.crm/exercises/file/987654', [ 'server' => [ 'HTTP_HOST' => 'portal.example.org' ] ] );
check( 'the host of the portal delivers the file of a medium to the account whose plan has the exercise, as the file of the exercise: the type, a pdf shown in a sandbox, no cache',
	$onPortal[0] === 200 && ( $onPortal[4]['file'] ?? '' ) !== '' && ( $onPortal[1]['Content-Type'] ?? '' ) === 'application/pdf' && ( $onPortal[1]['Content-Security-Policy'] ?? '' ) === 'sandbox' && ( $onPortal[1]['Cache-Control'] ?? '' ) === 'private, no-store' );
check( '...and the account of the client whose plan has Scales as well - Bob has it - but not for a visitor or an id nobody has: the same 404 for both', $bobPortal[0] === 200 && $nobodyPortal[0] === 404 && peSame( $nobodyPortal ) === peSame( $none ) );
check( '...Dan, whose plan has the exercise as well, gets it; Cleo, whose plan has none, gets the 404 of an id nobody has', $get( 'dan', '/.crm/exercises/file/'. $fileId, [ 'server' => [ 'HTTP_HOST' => 'portal.example.org' ] ] )[0] === 200 && peSame( $get( 'cleo', '/.crm/exercises/file/'. $fileId, [ 'server' => [ 'HTTP_HOST' => 'portal.example.org' ] ] ) ) === peSame( $none ) );
$hostPage = $get( 'ann', '/exercises', [ 'server' => [ 'HTTP_HOST' => 'portal.example.org' ] ] );
$hostPost = $post( 'ann', $on( $scales ), [ 'server' => [ 'HTTP_HOST' => 'portal.example.org' ] ] );
$hostLanded = $get( 'ann', $locate( $hostPost ), [ 'server' => [ 'HTTP_HOST' => 'portal.example.org' ] ] );
check( 'on the host of the portal the page is the page of that host: its links are the paths of the host, its form posts to the path the host owns - and the post goes through there and leads back to a page of the host that is there', $hostPage[0] === 200 && str_contains( (string) $hostPage[2], 'href="/exercises?item='. $scales. '#exercise-'. $scales. '"' ) && str_contains( (string) $hostPage[2], '<form class="crm-ex__form" method="post" action="/.crm/exercises/done" data-ex-form>' )
	&& $hostPost[0] === 303 && str_starts_with( $locate( $hostPost ), '/portal/exercises?item='. $scales ) && $hostLanded[0] === 200 && str_contains( $cardOf( $hostLanded ), shippedPiece( '/feature/crm-exercises/portal/state-done' ) ) );
$set( 'portal_host', '' );
peRun( $where, 'DELETE FROM exercise_done' );

echo "The packages that are not required\n";

// The page and the form with the other packages of the CRM on and off, each of the four off by itself and all of them on at once - the world above has none of them
$matrix = [
	'all of them on' => PE_ALL,
	'without crm-files (and so without crm-mediareview, which needs it)' => array_values( array_diff( PE_ALL, [ 'crm-files', 'crm-mediareview' ] ) ),
	'without crm-dates' => array_values( array_diff( PE_ALL, [ 'crm-dates' ] ) ),
	'without crm-documents' => array_values( array_diff( PE_ALL, [ 'crm-documents' ] ) ),
	'without crm-mediareview' => array_values( array_diff( PE_ALL, [ 'crm-mediareview' ] ) ),
];

foreach( $matrix as $label => $only ) {

	[ $where, $owner, $acc, $ids, $item ] = $world( 'pe-m-'. count( $only ). '-'. substr( md5( $label ), 0, 6 ), $only );
	$list = $get( 'ann', '/portal/exercises' );
	$wanted = [ 'Scales', 'Arpeggios', 'Metronome' ];
	$names = array_slice( array_column( $rowsOf( $list ), 3 ), 0, 3 );
	$marked = $post( 'ann', $on( $item['scales'] ) );
	$after = $get( 'ann', $locate( $marked ) );
	check( $label. ': the page is the list of the plan with the exercise of the first assignment and its five media, and the form marks it as done: a 303, a row for the account, and the page says it', $list[0] === 200 && $names === $wanted && $shownOf( $list ) === $item['scales'] && substr_count( $cardOf( $list ), 'class="crm-ex__file ' ) === 4 && $marked[0] === 303 && $marks() === [ [ $item['scales'], 'ann', '' ] ] && str_contains( $cardOf( $after ), shippedPiece( '/feature/crm-exercises/portal/state-done' ) ) && ninoWarnings() === [] );
	check( $label. ': the entry of the navigation is there for the client with a plan and for nobody else, and no other package has taken its place or its key', preg_match( '~<a[^>]*href="/portal/exercises"~', (string) $get( 'bob', '/portal' )[2] ) === 1 && preg_match( '~<a[^>]*href="/portal/exercises"~', (string) $get( 'dan', '/portal' )[2] ) === 0 );
}

echo "The portal off, Files off, the site in maintenance\n";

[ $where, $owner, $acc, $ids, $item ] = $world( 'pe-off', PE_BASE );
$a = peRequest( $where );
$drop = static function( string $class ) use ( &$where ): void {

	$config = (array) include $where. '/private/config.php';
	$config['/nino/modules'] = array_values( array_filter( (array) $config['/nino/modules'], static fn( string $module ): bool => $module !== '\\Nino\\Modules\\'. $class ) );
	file_put_contents( $where. '/private/config.php', '<?php return '. var_export( $config, true ). ';' );
	clearstatcache();
	function_exists( 'opcache_invalidate' ) === true && @opcache_invalidate( $where. '/private/config.php', true );
};
$beforeOff = $get( 'ann', '/portal/exercises' );
$modulesBefore = (string) file_get_contents( $where. '/private/config.php' );

// Maintenance: the page of the portal and the form are open - the portal keeps the page, the route of the form says so itself
$GLOBALS['peMaintenance'] = true;
peTx( $where, static fn( array &$a ): mixed => \Nino\Modules\Maintenance::set( $a, true ) );
$mPage = $get( 'ann', '/portal/exercises' );
$mPost = $post( 'ann', $on( $item['scales'] ) );
$mVisitor = $post( '', $on( $item['scales'] ) );
$pdfId = (int) ( peRows( $where, 'SELECT id FROM exercise_media WHERE kind = \'pdf\'' )[0]['id'] ?? 0 );
peTx( $where, static fn( array &$a ): mixed => \Nino\Modules\Maintenance::set( $a, false ) );
$made = peBody( $where, $owner, 'crm-exercises/share-make', [ 'id' => $pdfId ] );
$token = substr( (string) ( $made['path'] ?? '' ), strlen( '/.crm/exercises/shared/' ) );
$GLOBALS['peMaintenance'] = true;
peTx( $where, static fn( array &$a ): mixed => \Nino\Modules\Maintenance::set( $a, true ) );
$mFile = $get( 'ann', '/.crm/exercises/file/'. $pdfId );
$mFileVisitor = $get( '', '/.crm/exercises/file/'. $pdfId );
$mShared = $get( '', '/.crm/exercises/shared/'. $token );
$mSharedNone = $get( '', '/.crm/exercises/shared/'. str_repeat( 'A', 43 ) );
peTx( $where, static fn( array &$a ): mixed => \Nino\Modules\Maintenance::set( $a, false ) );
$GLOBALS['peMaintenance'] = false;
check( 'while the site is in maintenance the file of an exercise of the plan is delivered to the account (200, the pdf) and a visitor gets the 404, as ever; the link that was made for a file works for whoever holds it and a token nobody has is the 404', $pdfId > 0 && preg_match( '/^[A-Za-z0-9_-]{43}$/D', $token ) === 1 && $mFile[0] === 200 && ( $mFile[1]['Content-Type'] ?? '' ) === 'application/pdf' && $mFileVisitor[0] === 404 && $mShared[0] === 200 && ( $mShared[4]['file'] ?? '' ) !== '' && $mSharedNone[0] === 404 );
$GLOBALS['peMaintenance'] = false;
check( 'while the site is in maintenance the page of the exercises is the page and the form goes through - a client is not sent away - and a post of a visitor is the 404 it is otherwise', $mPage[0] === 200 && $rowsOf( $mPage ) === $rowsOf( $beforeOff ) && $mPost[0] === 303 && $locate( $mPost ) === '/portal/exercises?item='. $item['scales']. '&done-state=done#exercise-'. $item['scales'] && $marks() === [ [ $item['scales'], 'ann', '' ] ] && $mVisitor[0] === 404 );
peRun( $where, 'DELETE FROM exercise_done' );

$drop( 'Files' );
$noFiles = $get( 'ann', '/portal/exercises' );
$noFilesPost = $post( 'ann', $on( $item['arpeggios'] ) );
$noFilesCard = $cardOf( $noFiles );
check( 'with Files off the page and the form go: the list, the text, the description, a link and the sentence that the files cannot be loaded - and no player, no image, no address of a file; the mark is written', $noFiles[0] === 200 && array_column( $rowsOf( $noFiles ), 3 ) === array_column( $rowsOf( $beforeOff ), 3 ) && str_contains( $noFilesCard, shippedPiece( '/feature/crm-exercises/portal/files-unreadable' ) ) && str_contains( $noFilesCard, 'crm-ex__file--link' ) && str_contains( $noFilesCard, '<video' ) === false && str_contains( $noFilesCard, '<img' ) === false && str_contains( $noFilesCard, '/.crm/exercises/file/' ) === false
	&& $noFilesPost[0] === 303 && $marks() === [ [ $item['arpeggios'], 'ann', '' ] ] && ninoWarnings() === [] );
file_put_contents( $where. '/private/config.php', $modulesBefore );
clearstatcache();
function_exists( 'opcache_invalidate' ) === true && @opcache_invalidate( $where. '/private/config.php', true );
peRun( $where, 'DELETE FROM exercise_done' );

$drop( 'CrmPortal' );
$noPortal = $get( 'ann', '/portal/exercises' );
$noPortalPost = $post( 'ann', $on( $item['scales'] ) );
$planNoPortal = peBody( $where, $owner, 'crm-exercises/plan', [ 'client' => $ids['ada'] ] );
check( 'with the portal off the page is a 404 with nothing in it, the form a 404 as well, and nothing is written; the plan of the owner is read all the same', $noPortal[0] === 404 && ( $noPortal[2] === '' || $noPortal[2] === null ) && $noPortalPost[0] === 404 && $marks() === [] && count( (array) ( $planNoPortal['items'] ?? [] ) ) === 5 && ninoWarnings() === [] );
file_put_contents( $where. '/private/config.php', $modulesBefore );
clearstatcache();
function_exists( 'opcache_invalidate' ) === true && @opcache_invalidate( $where. '/private/config.php', true );
check( 'with the portal back the page is there as it was', $get( 'ann', '/portal/exercises' )[0] === 200 );

echo "A client that is deleted while it is marked: two real processes, round after round\n";

if( function_exists( 'pcntl_fork' ) === false )
	echo "  --  the deletion of a client against a mark in two processes did not run: no pcntl\n";
else {

	[ $race, $raceOwner ] = [ null, null ];
	[ $race, $raceOwner, $raceAcc ] = $world( 'pe-race', PE_BASE, false );
	peTx( $race, static fn( array &$a ): mixed => \Nino\Modules\Crm\Settings::set( $a, \Nino\Modules\CrmExercises\Done::ATTEMPTS, '10000' ) );
	peExercise( $race, $raceOwner, '00009', 'Raced' );
	$temp = $race. '/race';
	mkdir( $temp, 0755, true );
	$rounds = max( 1, (int) ( getenv( 'PE_ROUNDS' ) ?: ninoRounds( 20, 200 ) ) );
	$broken = [];
	$orders = [ 'marked' => 0, 'deleted' => 0 ];

	for( $round = 1; $round <= $rounds; $round++ ) {

		$made = peClient( $race, $raceOwner, 'Raced '. $round );
		$cid = (int) $made['id'];
		$member = peMember( $race, 'r'. $round, strtolower( (string) $made['number'] ) );
		peTx( $race, static fn( array &$a ): bool => \Nino\Modules\CrmPortal\Accounts::link( $a, $cid, (string) $member['id'] ) );
		peRun( $race, 'INSERT INTO exercise_items ( client_id, exercise, position, created ) VALUES ( :c, \'00009\', 0, \'2026-12-12T10:00:00Z\' )', [ 'c' => $cid ] );
		$itemId = (int) peRows( $race, 'SELECT id FROM exercise_items WHERE client_id = :c', [ 'c' => $cid ] )[0]['id'];
		@unlink( $temp. '/go' );
		$pids = [];

		// The mark and the deletion are released by one signal and each waits a time of its own after it: they come in either order, and at about the same moment
		foreach( [ 'mark', 'del' ] as $who ) {

			@unlink( $temp. '/ready-'. $who );
			@unlink( $temp. '/out-'. $who );
			$delay = random_int( 0, 40000 );
			$pid = pcntl_fork();

			if( $pid === 0 ) {

				try {
					$hook = static function( array &$a ) use ( $temp, $who, $delay ): void {

						touch( $temp. '/ready-'. $who );

						while( file_exists( $temp. '/go' ) === false )
							usleep( 200 );

						usleep( $delay );
					};

					if( $who === 'mark' ) {
						$session = $member['session'];
						$r = peServe( $race, $session, '/.crm/exercises/done', 'POST', [ 'item' => (string) $itemId, 'day' => '', 'on' => '1' ], [ 'hook' => $hook ] );
						file_put_contents( $temp. '/out-mark', json_encode( [ $r[0], $r[1]['Location'] ?? '' ] ) );
					}
					else {
						$a = peRequest( $race, $raceOwner );
						$hook( $a );
						$request = ninoVisit( $a, '/crm/api', 'POST', [ 'REMOTE_ADDR' => '127.0.0.1', 'CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => \Nino\Csrf::getToken( $a ) ] );
						$request['/nino/http/request']['body'] = json_encode( [ 'action' => 'crm-clients/delete', 'data' => [ 'id' => (string) $cid, 'confirm' => (string) $made['number'] ] ] );
						\Nino\Http::response( $a, $request );
						file_put_contents( $temp. '/out-del', json_encode( [ (int) $request['/nino/http/response']['statusCode'] ] ) );
					}
				}
				catch( \Throwable $e ) {
					file_put_contents( $temp. '/out-'. $who, json_encode( [ 0, 'thrown '. get_class( $e ). ': '. $e->getMessage() ] ) );
				}

				posix_kill( getmypid(), SIGKILL );
				exit( 0 );
			}

			$pids[$who] = $pid;
		}

		foreach( array_keys( $pids ) as $who )
			for( $wait = 0; $wait < 20000 && file_exists( $temp. '/ready-'. $who ) === false; $wait++ )
				usleep( 500 );

		touch( $temp. '/go' );

		foreach( $pids as $pid )
			pcntl_waitpid( $pid, $status );

		$marked = (array) json_decode( (string) @file_get_contents( $temp. '/out-mark' ), true );
		$deleted = (array) json_decode( (string) @file_get_contents( $temp. '/out-del' ), true );
		$left = peRows( $race, 'SELECT ( SELECT COUNT(*) FROM exercise_done WHERE item = :i ) + ( SELECT COUNT(*) FROM exercise_items WHERE client_id = :c ) + ( SELECT COUNT(*) FROM logbook WHERE client_id = :c ) + ( SELECT COUNT(*) FROM clients WHERE id = :c ) + ( SELECT COUNT(*) FROM client_accounts WHERE client_id = :c ) AS n', [ 'i' => $itemId, 'c' => $cid ] )[0]['n'];

		// Whichever came first: the client and everything of it are gone; the mark was answered as written (303 to the page, the state done) - the client was there when it was made - or as the 404 of a client that was gone. Never anything else, and never a row of a mark of an assignment that is not there
		$wrote = $marked === [ 303, '/portal/exercises?item='. $itemId. '&done-state=done#exercise-'. $itemId ];

		if( ( $deleted[0] ?? 0 ) !== 200 || (int) $left !== 0 || ( $wrote === false && ( $marked[0] ?? 0 ) !== 404 ) )
			$broken[] = $round. ': delete '. json_encode( $deleted ). ', left '. $left. ', marked '. json_encode( $marked );
		else
			$orders[$wrote === true ? 'marked' : 'deleted']++;
	}

	if( $broken !== [] )
		fwrite( STDERR, 'BROKEN '. json_encode( array_slice( $broken, 0, 5 ) ). "\n" );

	echo "  --  the rounds went ". $orders['marked']. " times mark first and ". $orders['deleted']. " times deletion first\n";
	check( $rounds. ' rounds of the mark against the deletion of the client, each in a process of its own and both released by one signal file: after each, nothing of the client is left - no mark, no assignment, no line of the logbook, no account, no client - the deletion was 200, and the mark was answered as written or with the 404 of a client that was gone', $broken === [] && array_sum( $orders ) === $rounds );
	check( 'the database of the race is whole: no row of any table names a client or an assignment that is not there', peRows( $race, 'PRAGMA foreign_key_check' ) === [] && peRows( $race, 'PRAGMA integrity_check' ) === [ [ 'integrity_check' => 'ok' ] ] && peRows( $race, 'SELECT COUNT(*) AS n FROM exercise_done WHERE item NOT IN ( SELECT id FROM exercise_items )' )[0]['n'] === 0 );
	check( 'the race ran with no warning or notice of PHP', ninoWarnings() === [] );
}

echo "Done\n";

echo "\n";
foreach( (array) ( $GLOBALS['peSandboxes'] ?? [] ) as $folder )
	peRemove( (string) $folder );

peRemove( $features );
$a = peRequest( ninoSandboxDir( ninoSandbox( 'end' ) ) );
ninoDone( $a );

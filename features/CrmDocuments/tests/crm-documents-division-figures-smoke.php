<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-documents-division-figures-smoke.php		The figures, the export and the first screen by the division of a document, over real requests: the books at a glance, the block of the figures, what needs the owner, the latest
 *																			documents and the lines of the ledger, each for all the documents, for the ones without a division, for a key and for a key no division has any more (the sums over every
 *																			key and over none are the sums over all: the check that finds a document that falls out of every filter); a credit note counted with its invoice; the action of the figures and
 *																			the 400 of a division that is no key; the CSV of the accountant (the column at the end, a title in the native language, a title that is a formula, a key whose element is
 *																			gone as it is, none as an empty cell, and a file that is the old file with one more column where no division is made); the first screen of the CRM narrowed to a division -
 *																			what the core and the documents narrow and say so (filtered), a package that does not narrow, the request that is no division and the documents that are off. The keys of the
 *																			divisions in this test are invented: the package knows none.
 *
 *	Usage: php features/CrmDocuments/tests/crm-documents-division-figures-smoke.php
 *	       NINO_ROOT=../nino php features/CrmDocuments/tests/crm-documents-division-figures-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/portal-helpers.php';

$features = sys_get_temp_dir(). '/nino-crm-documents-division-figures-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Files', 'Crm', 'CrmFiles', 'Pdf', 'CrmDocuments' ] as $name )
	dpCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-documents-division-figures-smoke.php names its own features directory\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

register_shutdown_function( static function() use ( $features ): void {

	foreach( (array) ( $GLOBALS['dpSandboxes'] ?? [] ) as $folder )
		dpRemove( (string) $folder );

	dpRemove( $features );
} );

use Nino\Modules\Crm\Db;
use Nino\Modules\Crm\Divisions;
use Nino\Modules\CrmDocuments\Clock;
use Nino\Modules\CrmDocuments\Documents;
use Nino\Modules\CrmDocuments\Export;
use Nino\Modules\CrmDocuments\Figures;

/**
 *	A division made through the endpoint of the Elements, the way the screen of the values makes it, with a title in two languages
 */
function fgMake( array &$web, string $key, int $order, string $de, string $en ): void {

	dpAnswer( $web, 'elements/save', [ 'type' => 'crm-divisions', 'uri' => $key, 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => $de, 'order' => $order ] ] );
	dpAnswer( $web, 'elements/save', [ 'type' => 'crm-divisions', 'uri' => $key, 'locale' => 'en_US', 'isNew' => false, 'fields' => [ 'title' => $en, 'order' => $order ] ] );
}

/**
 *	The element of a division taken away with no veto, as the Elements panel does it while the CRM is off: the rows keep the key
 */
function fgOrphan( array &$web, string $key ): void {

	$kept = $web['./nino/callbacks']['/nino/elements/delete/crm-divisions'] ?? null;
	unset( $web['./nino/callbacks']['/nino/elements/delete/crm-divisions'] );
	\Nino\Elements::remove( $web, 'crm-divisions', $key, [] );

	if( $kept !== null )
		$web['./nino/callbacks']['/nino/elements/delete/crm-divisions'] = $kept;

	Divisions::forget( $web );
	\Nino\Modules\Crm\Projects::forget( $web );
}

/**
 *	The sum of a list of lists of numbers, key by key
 */
function fgSum( array $lists ): array {

	$sum = [];

	foreach( $lists as $list )
		foreach( $list as $key => $value )
			if( is_int( $value ) === true )
				$sum[$key] = ( $sum[$key] ?? 0 ) + $value;

	return $sum;
}

/**
 *	A GET of the surface of the CRM as the owner
 */
function fgGet( array &$web, string $uri ): array {

	dpOwner( $web );
	$request = ninoVisit( $web, $uri, 'GET', [ 'REMOTE_ADDR' => '127.0.0.1' ] );
	\Nino\Http::response( $web, $request );

	return [ (int) $request['/nino/http/response']['statusCode'], $request['/nino/http/response'] ];
}

/**
 *	The CSV of the books as it was written with the columns of the first ten words: what the export made before a division was a column of it
 */
function fgOldCsv( array $rows, array $texts ): string {

	$line = static fn( array $cells ): string => implode( ';', array_map( static fn( string $cell ): string => preg_match( '/[;"\r\n]/', $cell ) === 1 ? '"'. str_replace( '"', '""', $cell ). '"' : $cell, $cells ) );
	$lines = [ $line( array_map( static fn( string $key ): string => (string) ( $texts['export.col-'. $key] ?? $key ), [ 'number', 'category', 'date', 'client', 'net', 'vat', 'gross', 'state', 'paid', 'project' ] ) ) ];

	foreach( $rows as $row )
		$lines[] = $line( [
			Export::text( $row['number'] ), Export::text( (string) ( $texts['category.'. $row['category']] ?? $row['category'] ) ), \Nino\Modules\Crm\Format::day( $row['date'], 'de_DE' ), Export::text( $row['client_title'] ),
			Export::amount( $row['net'] ), Export::amount( $row['vat'] ), Export::amount( $row['gross'] ), Export::text( (string) ( $texts['state.'. $row['state']] ?? $row['state'] ) ),
			\Nino\Modules\Crm\Format::day( $row['paid_at'], 'de_DE' ), Export::text( \Nino\Modules\Crm\Projects::named( (string) $row['project'], (string) $row['project_title'] ) ),
		] );

	return "\xEF\xBB\xBF". implode( "\r\n", $lines ). "\r\n";
}

echo "The world with divisions\n";

[ $project, $where ] = dpWorld( 'fg-docs', [ 'basis', 'members', 'files', 'crm', 'crm-files', 'pdf', 'crm-documents' ] );
$web = dpRequest( $where );
dpSignIn( $web, 'admin@example.org' );
ninoWarnings();
dpSetupSeller( $web );

$day = Clock::today();
$year = (int) Clock::year();
$native = \Nino\Locales::getNativeLocale( $web );
$step = static fn( int $id, string $state ): string => dpAnswer( $web, 'crm-documents/state', [ 'id' => $id, 'state' => $state ] );
$due = static function( int $id, int $days ) use ( &$web ): void { Db::exec( $web, 'UPDATE documents SET due_date = :due WHERE id = :id', [ 'due' => ( new \DateTimeImmutable( Clock::today() ) )->modify( ( $days < 0 ? '' : '+' ). $days. ' days' )->format( 'Y-m-d' ), 'id' => $id ] ); };
$until = static function( int $id, int $days ) use ( &$web ): void { Db::exec( $web, 'UPDATE documents SET valid_until = :until WHERE id = :id', [ 'until' => ( new \DateTimeImmutable( Clock::today() ) )->modify( ( $days < 0 ? '' : '+' ). $days. ' days' )->format( 'Y-m-d' ), 'id' => $id ] ); };
$make = static fn( string $category, int $client, string $division, bool $final = true ): array => $final === true ? dpFinal( $web, $category, $client, [ 'division' => $division ] ) : dpDraft( $web, $category, $client, [ 'division' => $division ] );

foreach( [ 'qzone' => 10, 'qztwo' => 20, 'qzlost' => 30 ] as $key => $order )
	fgMake( $web, $key, $order, 'Qz '. $key, 'Qy '. $key );

// The clients: the default of Ada is the first division, so a document of Ada that is in another one is told apart from the client it is frozen with
$ada = dpClient( $web, [ 'name' => 'Ada Example', 'division' => 'qzone' ] );
$bea = dpClient( $web, [ 'name' => 'Bea Example' ] );
$cem = dpClient( $web, [ 'name' => 'Cem Example', 'division' => 'qztwo' ] );

// qzone: two open invoices (one overdue), a paid one, an offer that is open and one that was accepted, and a draft
$z1 = $make( 'invoice', (int) $ada['id'], 'qzone' );
$z2 = $make( 'invoice', (int) $ada['id'], 'qzone' );
$z3 = $make( 'invoice', (int) $ada['id'], 'qzone' );
$z4 = $make( 'offer', (int) $ada['id'], 'qzone' );
$z5 = $make( 'offer', (int) $ada['id'], 'qzone' );
$z6 = $make( 'invoice', (int) $ada['id'], 'qzone', false );
$due( (int) $z2['id'], -20 );
$paid = [ $step( (int) $z3['id'], 'sent' ), $step( (int) $z3['id'], 'paid' ), $step( (int) $z5['id'], 'accepted' ) ];

// qztwo: two open invoices of two clients - the one of Ada is overdue and Ada's default is another division -, an offer that runs out within a week, and an invoice that was taken back in full by a credit note
$t1 = $make( 'invoice', (int) $cem['id'], 'qztwo' );
$t2 = $make( 'invoice', (int) $ada['id'], 'qztwo' );
$t3 = $make( 'offer', (int) $cem['id'], 'qztwo' );
$x1 = $make( 'invoice', (int) $ada['id'], 'qztwo' );
$due( (int) $t2['id'], -21 );
$until( (int) $t3['id'], 3 );
$credit = dpBody( $web, 'crm-documents/credit', [ 'id' => $x1['id'] ] );
dpPost( $web, 'crm-documents/save', [ 'id' => $credit['document']['id'] ?? 0, 'template_key' => 'credit-note' ] );
$creditFinal = dpBody( $web, 'crm-documents/finalise', [ 'id' => $credit['document']['id'] ?? 0 ] );

// none: an open invoice and a paid one, a draft, an offer that was declined and an offer that is open and past the day it is valid until
$n1 = $make( 'invoice', (int) $bea['id'], '' );
$n2 = $make( 'invoice', (int) $bea['id'], '' );
$n3 = $make( 'invoice', (int) $bea['id'], '', false );
$n4 = $make( 'offer', (int) $bea['id'], '' );
$n5 = $make( 'offer', (int) $bea['id'], '' );
$until( (int) $n5['id'], -5 );
$paid = array_merge( $paid, [ $step( (int) $n2['id'], 'sent' ), $step( (int) $n2['id'], 'paid' ), $step( (int) $n4['id'], 'declined' ) ] );

// a key whose element is gone: an invoice that is overdue, a paid one, an offer that is open and a draft
$l1 = $make( 'invoice', (int) $ada['id'], 'qzlost' );
$l2 = $make( 'invoice', (int) $ada['id'], 'qzlost' );
$l3 = $make( 'offer', (int) $ada['id'], 'qzlost' );
$l4 = $make( 'invoice', (int) $ada['id'], 'qzlost', false );
$due( (int) $l1['id'], -22 );
$paid = array_merge( $paid, [ $step( (int) $l2['id'], 'sent' ), $step( (int) $l2['id'], 'paid' ) ] );
fgOrphan( $web, 'qzlost' );

$g = (int) $z1['gross'];
$buckets = [ 'qzone', 'qztwo', 'qzlost', '' ];
$ids = static fn( array ...$documents ): array => array_map( static fn( array $document ): int => (int) $document['id'], $documents );

check( 'the world is made: documents in two divisions, none, and one whose element is gone - the credit note of the invoice of the second holds it, whatever the default of its client is', $g > 0 && array_unique( $paid ) === [ '200 -' ] && Divisions::known( $web, 'qzlost' ) === false
	&& ( $credit['document']['division'] ?? '#' ) === 'qztwo' && ( $creditFinal['document']['division'] ?? '#' ) === 'qztwo' && Documents::get( $web, (int) $x1['id'] )['state'] === 'cancelled' && ninoWarnings() === [] );

// --- The books at a glance -----------------------------------------------------------------------------------------------------

$all = Figures::summary( $web );
$by = [];

foreach( $buckets as $bucket )
	$by[$bucket] = Figures::summary( $web, $bucket );

$counted = [ 'count', 'gross', 'overdue_count', 'overdue_gross', 'offers_count', 'offers_gross', 'paid_count', 'paid_gross', 'drafts_count' ];

check( 'the books of every division, of none and of the key that has no element: the open invoices, the overdue ones, the offers, what was paid and the drafts, as the documents were made - an invoice that a credit note took back is none',
	array_intersect_key( $by['qzone'], array_flip( $counted ) ) === [ 'count' => 2, 'gross' => 2 * $g, 'overdue_count' => 1, 'overdue_gross' => $g, 'offers_count' => 1, 'offers_gross' => $g, 'paid_count' => 1, 'paid_gross' => $g, 'drafts_count' => 1 ]
	&& array_intersect_key( $by['qztwo'], array_flip( $counted ) ) === [ 'count' => 2, 'gross' => 2 * $g, 'overdue_count' => 1, 'overdue_gross' => $g, 'offers_count' => 1, 'offers_gross' => $g, 'paid_count' => 0, 'paid_gross' => 0, 'drafts_count' => 0 ]
	&& array_intersect_key( $by[''], array_flip( $counted ) ) === [ 'count' => 1, 'gross' => $g, 'overdue_count' => 0, 'overdue_gross' => 0, 'offers_count' => 1, 'offers_gross' => $g, 'paid_count' => 1, 'paid_gross' => $g, 'drafts_count' => 1 ]
	&& array_intersect_key( $by['qzlost'], array_flip( $counted ) ) === [ 'count' => 1, 'gross' => $g, 'overdue_count' => 1, 'overdue_gross' => $g, 'offers_count' => 1, 'offers_gross' => $g, 'paid_count' => 1, 'paid_gross' => $g, 'drafts_count' => 1 ] );
check( 'the sums of the books over every division, over none and over the key that has no element are the books of all the documents: a document that falls out of every filter, or into two, is found here',
	array_intersect_key( fgSum( $by ), array_flip( $counted ) ) === array_intersect_key( $all, array_flip( $counted ) ) && $all['count'] === 6 && $all['drafts_count'] === 3
	&& $all['overdue_oldest'] === min( array_filter( array_column( $by, 'overdue_oldest' ), static fn( string $day ): bool => $day !== '' ) ) && $all['drafts_last'] === max( array_column( $by, 'drafts_last' ) ) );
check( 'where the days are none the oldest due day and the day of the newest draft are none, and the year is the same for every filter', $by['']['overdue_oldest'] === '' && $by['qzone']['overdue_oldest'] !== '' && $by['qzlost']['overdue_oldest'] < $by['qztwo']['overdue_oldest'] && $by['qztwo']['overdue_oldest'] < $by['qzone']['overdue_oldest']
	&& $by['qztwo']['drafts_last'] === '' && $by['']['drafts_last'] === $day && array_unique( array_column( $by, 'paid_year' ) ) === [ $year ] );
check( 'a key that no division has and no document holds is a division with nothing in it: its books are zeros, never the books of all', Figures::summary( $web, 'qznone' ) === array_merge( Figures::summary( $web, 'qznone' ), array_fill_keys( $counted, 0 ) ) && Figures::summary( $web, 'qznone' )['overdue_oldest'] === '' );

// --- The block of the figures --------------------------------------------------------------------------------------------------

$figAll = Figures::figures( $web );
$fig = [];

foreach( $buckets as $bucket )
	$fig[$bucket] = Figures::figures( $web, null, $bucket );

$monthSum = static fn( array $parts ): array => ( static fn( array $parts ): array => array_map( static fn( int $at ): array => fgSum( array_map( static fn( array $part ): array => $part['months'][$at], $parts ) ) + [ 'month' => $parts[0]['months'][$at]['month'] ], array_keys( $parts[0]['months'] ) ) )( array_values( $parts ) );
$offerSum = static fn( array $parts ): array => array_map( static fn( string $result ): array => fgSum( array_column( array_column( $parts, 'offers' ), $result ) ), array_combine( [ 'accepted', 'declined', 'expired', 'open' ], [ 'accepted', 'declined', 'expired', 'open' ] ) );

check( 'the months of every division: what was billed (a credit note taken off), what was paid and what is open, in the month of the documents', array_intersect_key( $fig['qzone']['months'][0], [ 'billed' => 0, 'paid' => 0, 'open' => 0 ] ) === [ 'billed' => 3 * $g, 'paid' => $g, 'open' => 2 * $g ]
	&& array_intersect_key( $fig['qztwo']['months'][0], [ 'billed' => 0, 'paid' => 0, 'open' => 0 ] ) === [ 'billed' => 2 * $g, 'paid' => 0, 'open' => 2 * $g ]
	&& array_intersect_key( $fig['']['months'][0], [ 'billed' => 0, 'paid' => 0, 'open' => 0 ] ) === [ 'billed' => 2 * $g, 'paid' => $g, 'open' => $g ]
	&& array_intersect_key( $fig['qzlost']['months'][0], [ 'billed' => 0, 'paid' => 0, 'open' => 0 ] ) === [ 'billed' => 2 * $g, 'paid' => $g, 'open' => $g ] );
check( 'the credit note is counted with its invoice: the second division was billed the invoice that was taken back and the credit note, and the first, whose client the invoice was made for, neither', $fig['qztwo']['months'][0]['billed'] === 2 * $g && $fig['qzone']['months'][0]['billed'] === 3 * $g );
check( 'the sums of the months over every division, none and the key that has no element are the months of all the documents, month by month; so are the offers of the year by what became of them',
	$monthSum( $fig ) === array_map( static fn( array $month ): array => [ 'billed' => $month['billed'], 'paid' => $month['paid'], 'open' => $month['open'], 'month' => $month['month'] ], $figAll['months'] ) && $figAll['months'][0]['billed'] === 9 * $g
	&& array_map( static fn( array $offer ): array => [ 'count' => $offer['count'], 'gross' => $offer['gross'] ], $figAll['offers'] ) === $offerSum( $fig ) && count( $figAll['months'] ) === 12 && $fig['qzone']['year'] === $year );
check( 'the offers of the year by what became of them, for each division: accepted, declined, expired and open', $fig['qzone']['offers'] === [ 'accepted' => [ 'count' => 1, 'gross' => $g ], 'declined' => [ 'count' => 0, 'gross' => 0 ], 'expired' => [ 'count' => 0, 'gross' => 0 ], 'open' => [ 'count' => 1, 'gross' => $g ] ]
	&& $fig['qztwo']['offers']['open'] === [ 'count' => 1, 'gross' => $g ] && $fig['qztwo']['offers']['accepted']['count'] === 0 && $fig['']['offers']['declined'] === [ 'count' => 1, 'gross' => $g ] && $fig['']['offers']['expired'] === [ 'count' => 1, 'gross' => $g ]
	&& $fig['']['offers']['open']['count'] === 0 && $fig['qzlost']['offers']['open'] === [ 'count' => 1, 'gross' => $g ] );
check( 'the clients that were billed most are those of the division: Ada has the invoices of three divisions and is billed what is in each of them, and the client that has none in a division is not in its list',
	$fig['qzone']['clients'] === [ [ 'client_id' => (int) $ada['id'], 'client_title' => 'Ada Example', 'billed' => 3 * $g ] ] && $fig['qztwo']['clients'] === [ [ 'client_id' => (int) $ada['id'], 'client_title' => 'Ada Example', 'billed' => $g ], [ 'client_id' => (int) $cem['id'], 'client_title' => 'Cem Example', 'billed' => $g ] ]
	&& $fig['']['clients'] === [ [ 'client_id' => (int) $bea['id'], 'client_title' => 'Bea Example', 'billed' => 2 * $g ] ] && $fig['qzlost']['clients'] === [ [ 'client_id' => (int) $ada['id'], 'client_title' => 'Ada Example', 'billed' => 2 * $g ] ]
	&& array_column( $figAll['clients'], 'billed', 'client_id' ) === [ (int) $ada['id'] => 6 * $g, (int) $bea['id'] => 2 * $g, (int) $cem['id'] => $g ] );

// --- What needs the owner, the latest documents and the ledger ------------------------------------------------------------------

$needsAll = Figures::needs( $web );
$needs = [];

foreach( $buckets as $bucket )
	$needs[$bucket] = Figures::needs( $web, $bucket );

$needIds = static fn( array $list ): array => array_map( static fn( array $need ): string => $need['kind']. ':'. $need['id'], $list );

check( 'what needs the owner by division: the overdue invoices and the offers that run out within the week, each in the division of its document', $needIds( $needs['qzone'] ) === [ 'overdue:'. $z2['id'] ] && $needIds( $needs['qztwo'] ) === [ 'overdue:'. $t2['id'], 'expiring:'. $t3['id'] ]
	&& $needIds( $needs['qzlost'] ) === [ 'overdue:'. $l1['id'] ] && $needs[''] === [] );
check( 'the needs of all the documents are the needs of every division put together, in the order of the whole: the oldest due day first, the offers after', $needIds( $needsAll ) === [ 'overdue:'. $l1['id'], 'overdue:'. $t2['id'], 'overdue:'. $z2['id'], 'expiring:'. $t3['id'] ] && count( array_merge( ...array_values( $needs ) ) ) === count( $needsAll ) );

$recent = [];

foreach( $buckets as $bucket )
	$recent[$bucket] = array_column( Figures::recent( $web, 100, $bucket ), 'id' );

$allRecent = array_column( Figures::recent( $web, 100 ), 'id' );
sort( $allRecent );
$parts = array_merge( ...array_values( $recent ) );
sort( $parts );

check( 'the latest documents by division: the documents of the division and no other, drafts among them; every document is in exactly one of them, and the limit is the limit of each', $parts === $allRecent && count( $allRecent ) === count( array_unique( $allRecent ) ) && count( $allRecent ) === 20
	&& $recent['qzone'] === array_reverse( $ids( $z1, $z2, $z3, $z4, $z5, $z6 ) ) && count( Figures::recent( $web, 2, 'qzone' ) ) === 2 && count( Figures::recent( $web, 0, 'qzone' ) ) === 0 && Figures::recent( $web, 100, 'qznone' ) === []
	&& $recent[''] === array_reverse( $ids( $n1, $n2, $n3, $n4, $n5 ) ) && $recent['qzlost'] === array_reverse( $ids( $l1, $l2, $l3, $l4 ) ) );

$ledger = Figures::ledger( $web, $year );
$divisionOf = array_column( $ledger, 'division', 'id' );

check( 'the ledger has the division of each document as the row holds it: the invoice, the credit note that holds its invoice\'s, none and the key that has no element', $divisionOf[(int) $z1['id']] === 'qzone' && $divisionOf[(int) $credit['document']['id']] === 'qztwo' && $divisionOf[(int) $n1['id']] === ''
	&& $divisionOf[(int) $l1['id']] === 'qzlost' && array_column( Figures::ledger( $web, null, [ (int) $t1['id'] ] ), 'division' ) === [ 'qztwo' ] && array_column( $ledger, 'division', 'id' ) == array_column( Db::rows( $web, 'SELECT id, division FROM documents WHERE state != \'draft\' AND category IN ( \'offer\', \'invoice\', \'credit\' )' ), 'division', 'id' ) );

// --- The action of the figures -------------------------------------------------------------------------------------------------

$asked = static fn( mixed $division ): array => dpPost( $web, 'crm-documents/figures', $division === '#' ? [] : [ 'division' => $division ] );
$monthsOf = static fn( array $answer ): array => array_map( static fn( array $month ): int => $month['billed'], (array) ( $answer[1]['months'] ?? [] ) );

check( 'the action of the figures without the word division is all the documents, with the empty text it is those without a division, with a key it is the documents that hold it - the key that has no element too - and the settings come with each',
	$monthsOf( $asked( '#' ) ) === array_column( $figAll['months'], 'billed' ) && $monthsOf( $asked( '' ) ) === array_column( $fig['']['months'], 'billed' ) && $monthsOf( $asked( 'qzone' ) ) === array_column( $fig['qzone']['months'], 'billed' )
	&& $monthsOf( $asked( 'qzlost' ) ) === array_column( $fig['qzlost']['months'], 'billed' ) && $asked( 'qzlost' )[1]['clients'] === $fig['qzlost']['clients'] && $asked( 'qztwo' )[1]['offers'] === $fig['qztwo']['offers'] && is_array( $asked( 'qzone' )[1]['settings'] ?? null ) === true
	&& $monthsOf( $asked( 'qzone' ) ) !== $monthsOf( $asked( '#' ) ) && $monthsOf( $asked( 'qznone' ) ) === array_fill( 0, 12, 0 ) );

$refused = [ 'a list' => [ 'qzone' ], 'a number' => 1, 'nothing' => null, 'a flag' => false, 'capitals' => 'QZONE', 'a space' => 'qz one', 'a null byte' => "qzone\0", 'too long' => str_repeat( 'a', 31 ), 'a digit first' => '1qz', 'a double hyphen' => 'qz--one' ];
$answers = array_map( static fn( mixed $division ): string => dpCode( $asked( $division ) ), $refused );

check( 'a division that is no text and no key is the 400 crm_documents_format at the field division, never all the documents and never none', array_values( array_unique( $answers ) ) === [ '400 crm_documents_format' ] && count( $answers ) === count( $refused ) && ( $asked( [ 'x' ] )[1]['field'] ?? '' ) === 'division' );

// --- The CSV of the accountant -------------------------------------------------------------------------------------------------

fgMake( $web, 'qzformula', 40, '=X', '=X' );
$f1 = $make( 'invoice', (int) $ada['id'], 'qzformula' );
$de = require $source. '/CrmDocuments/Surface/text/de_DE.php';
$en = require $source. '/CrmDocuments/Surface/text/en_US.php';
$unknown = [ ( require $source. '/Crm/Surface/text/de_DE.php' )['division.unknown'], ( require $source. '/Crm/Surface/text/en_US.php' )['division.unknown'] ];
$csvUri = '/crm/export/documents.csv?year='. $year;
[ $status, $csv ] = fgGet( $web, $csvUri );
$lines = explode( "\r\n", rtrim( (string) ( $csv['body'] ?? '' ), "\r\n" ) );
$cells = array_map( static fn( string $line ): array => str_getcsv( $line, ';', '"', '' ), $lines );
$cellOf = static function( array $document ) use ( $cells ): array { foreach( $cells as $row ) if( ( $row[0] ?? '' ) === $document['number'] ) return $row; return []; };
$title = static fn( string $key ): string => ( $native === 'en_US' ? 'Qy ' : 'Qz ' ). $key;

check( 'the CSV has a column at the end: its head is the word of the package in the language of the surface, after the ten of the books, in every line of the file', $status === 200 && array_unique( array_map( 'count', $cells ) ) === [ 11 ] && in_array( $cells[0][10], [ $de['export.col-division'], $en['export.col-division'] ], true ) === true
	&& trim( $de['export.col-division'] ) !== '' && trim( $en['export.col-division'] ) !== '' && $de['export.col-division'] !== $en['export.col-division'] && array_slice( $cells[0], 0, 10 ) === array_slice( str_getcsv( explode( "\r\n", fgOldCsv( [], \Nino\Modules\Crm\Surface\Texts::all( $web ) ) )[0], ';', '"', '' ), 0, 10 ) );
check( 'the cell is the title of the division in the native language of the site, whatever the language of the surface is: not the title of the other language, and no key where the division is there', ( $cellOf( $z1 )[10] ?? '#' ) === $title( 'qzone' ) && ( $cellOf( $t1 )[10] ?? '#' ) === $title( 'qztwo' ) && ( $cellOf( $creditFinal['document'] ?? [ 'number' => '' ] )[10] ?? '#' ) === $title( 'qztwo' ) && $native !== '' );
// The surface in the other language than the site: the head is English, the titles are still those of the native language
$web['./dp/session'][$web['./nino/uid']]['./admin/locale'] = $native === 'de_DE' ? 'en_US' : 'de_DE';
unset( $web['./crm/surface/texts/locale'], $web['./crm/surface/texts/words'] );
Divisions::forget( $web );
$currentKept = $web['./nino/locales/current'];
$web['./nino/locales/current'] = $web['./dp/session'][$web['./nino/uid']]['./admin/locale'];
[ $otherStatus, $otherCsv ] = fgGet( $web, $csvUri );
$web['./nino/locales/current'] = $currentKept;
Divisions::forget( $web );
$otherCells = array_map( static fn( string $line ): array => str_getcsv( $line, ';', '"', '' ), explode( "\r\n", rtrim( (string) ( $otherCsv['body'] ?? '' ), "\r\n" ) ) );
$otherRow = array_values( array_filter( $otherCells, static fn( array $row ): bool => ( $row[0] ?? '' ) === $t1['number'] ) );
unset( $web['./dp/session'][$web['./nino/uid']]['./admin/locale'], $web['./crm/surface/texts/locale'], $web['./crm/surface/texts/words'] );

check( 'with the surface in the other language than the site the head is in the language of the surface and the title of a division is still the one of the native language of the site', $otherStatus === 200 && $otherCells[0][10] === ( $native === 'de_DE' ? $en['export.col-division'] : $de['export.col-division'] )
	&& $otherCells[0][10] !== $cells[0][10] && ( $otherRow[0][10] ?? '#' ) === $title( 'qztwo' ) );
check( 'a document without a division has an empty cell, and a key that no division has any more is written as it is held - not as "Unknown (...)", not empty', ( $cellOf( $n1 )[10] ?? '#' ) === '' && ( $cellOf( $l1 )[10] ?? '#' ) === 'qzlost' && str_contains( (string) $csv['body'], sprintf( $unknown[0], 'qzlost' ) ) === false && str_contains( (string) $csv['body'], sprintf( $unknown[1], 'qzlost' ) ) === false && str_contains( $unknown[0], '%s' ) === true && str_contains( $unknown[1], '%s' ) === true );
check( 'a title that is a formula is written as text, with an apostrophe in front, like every cell of text', ( $cellOf( $f1 )[10] ?? '#' ) === '\'=X' && str_contains( (string) $csv['body'], ';\'=X' ) === true );
check( 'the division is read as the document holds it, not as the client it is frozen with has it: the invoice of Ada, whose default is the first division, in the second is the second', ( $cellOf( $t2 )[10] ?? '#' ) === $title( 'qztwo' ) && Db::row( $web, 'SELECT division FROM clients WHERE id = :id', [ 'id' => $ada['id'] ] )['division'] === 'qzone' );

// A title with a semicolon and a quote is quoted like every cell, and a title with a line break stays one cell
fgMake( $web, 'qzquote', 50, 'A; "B"', 'A; "B"' );
$q1 = $make( 'invoice', (int) $bea['id'], 'qzquote' );
$quoted = (string) ( fgGet( $web, $csvUri )[1]['body'] ?? '' );

check( 'a title that holds a semicolon and quotes is quoted as the other cells are, and is read back whole', str_contains( $quoted, ';"A; ""B"""' ) === true && ( str_getcsv( explode( "\r\n", rtrim( $quoted, "\r\n" ) )[array_search( $q1['number'], array_column( array_map( static fn( string $line ): array => str_getcsv( $line, ';', '"', '' ), explode( "\r\n", rtrim( $quoted, "\r\n" ) ) ), 0 ), true )], ';', '"', '' )[10] ?? '#' ) === 'A; "B"' );

echo "The world without divisions\n";

[ , $bareWhere ] = dpWorld( 'fg-none', [ 'basis', 'members', 'files', 'crm', 'pdf', 'crm-documents' ] );
$bare = dpRequest( $bareWhere );
dpSignIn( $bare, 'admin@example.org' );
ninoWarnings();
dpSetupSeller( $bare );

$carol = dpClient( $bare, [ 'name' => 'Carol Example', 'company' => '=SUM(A1)' ] );
$b1 = dpFinal( $bare, 'invoice', (int) $carol['id'] );
$b2 = dpFinal( $bare, 'offer', (int) $carol['id'] );
$b3 = dpFinal( $bare, 'invoice', (int) $carol['id'], [ 'project' => (string) ( dpProject( $bare, (int) $carol['id'], 'Mix; "Two"' )['id'] ?? '' ) ] );
dpAnswer( $bare, 'crm-documents/state', [ 'id' => $b1['id'], 'state' => 'sent' ] );
dpAnswer( $bare, 'crm-documents/state', [ 'id' => $b1['id'], 'state' => 'paid' ] );
$bareCredit = dpBody( $bare, 'crm-documents/credit', [ 'id' => $b3['id'] ] );
dpPost( $bare, 'crm-documents/save', [ 'id' => $bareCredit['document']['id'] ?? 0, 'template_key' => 'credit-note' ] );
dpBody( $bare, 'crm-documents/finalise', [ 'id' => $bareCredit['document']['id'] ?? 0 ] );
[ $bareStatus, $bareCsv ] = fgGet( $bare, $csvUri );
$bareBody = (string) ( $bareCsv['body'] ?? '' );
$old = fgOldCsv( Figures::ledger( $bare, $year ), \Nino\Modules\Crm\Surface\Texts::all( $bare ) );

check( 'where no division is made the file is the file of before with one more column and nothing else: the head has the word of the package behind the old head, and every other line the semicolon of an empty cell at its end, byte for byte - quoting, the apostrophe of a formula and the order of the lines kept',
	$bareStatus === 200 && count( Figures::ledger( $bare, $year ) ) === 4 && in_array( substr( explode( "\r\n", $bareBody )[0], strlen( explode( "\r\n", $old )[0] ) ), [ ';'. $de['export.col-division'], ';'. $en['export.col-division'] ], true ) === true
	&& $bareBody === implode( "\r\n", array_map( static fn( string $line, int $at ): string => $line. ( $at === 0 ? substr( explode( "\r\n", $bareBody )[0], strlen( explode( "\r\n", $old )[0] ) ) : ';' ), explode( "\r\n", rtrim( $old, "\r\n" ) ), array_keys( explode( "\r\n", rtrim( $old, "\r\n" ) ) ) ) ). "\r\n" );
check( 'the world without divisions has the cell empty for every document, the formula of the client is text and the project with a semicolon and quotes is quoted', array_unique( array_map( static fn( array $row ): string => $row[10] ?? '#', array_slice( array_map( static fn( string $line ): array => str_getcsv( $line, ';', '"', '' ), explode( "\r\n", rtrim( $bareBody, "\r\n" ) ) ), 1 ) ) ) === [ '' ]
	&& str_contains( $bareBody, ';\'=SUM(A1);' ) === true && str_contains( $bareBody, ';"P-0001 Mix; ""Two""";' ) === true );

// The books of the world without divisions are the books of all of them, and the empty text is every document of it
check( 'in the world without divisions the books for none are the books of all the documents, and the first screen says no division and names the core and the documents only where one is asked for', Figures::summary( $bare, '' ) === Figures::summary( $bare ) && Figures::figures( $bare, null, '' ) === Figures::figures( $bare ) && Figures::needs( $bare, '' ) === Figures::needs( $bare )
	&& Figures::summary( $bare, 'qzone' )['count'] === 0 );

// --- The first screen ----------------------------------------------------------------------------------------------------------

echo "The first screen\n";

$over = static fn( array &$on, mixed $division = '#' ): array => dpPost( $on, 'crm/overview', $division === '#' ? [] : [ 'division' => $division ] );
$part = static fn( array $answer, string $key ): array => (array) ( ( (array) ( $answer[1]['packages'] ?? [] ) )[$key] ?? [] );

$noWord = $over( $web );
$noWordRaw = $noWord[1];

check( 'the request without the word division is the first screen of all: the answer says division null and filtered nothing - and the part of the documents is the books of all the documents, the latest ones and what needs the owner of all',
	$noWord[0] === 200 && array_key_exists( 'division', $noWordRaw ) === true && $noWordRaw['division'] === null && $noWordRaw['filtered'] === [] && $part( $noWord, 'crm-documents' )['summary'] === Figures::summary( $web ) && array_column( $part( $noWord, 'crm-documents' )['recent'], 'id' ) === array_column( Figures::recent( $web, 8 ), 'id' )
	&& $needIds( array_filter( $noWordRaw['needs'], static fn( array $need ): bool => $need['package'] === 'crm-documents' ) ) === $needIds( $needsAll ) && $noWordRaw['summary'] === [ 'clients' => 3 ] );

$ask = [ 'qzone' => $over( $web, 'qzone' ), 'qztwo' => $over( $web, 'qztwo' ), 'qzlost' => $over( $web, 'qzlost' ), '' => $over( $web, '' ) ];

check( 'narrowed to a division the screen says which one and what it narrowed - the core and the documents, and no other part: crm first, then crm-documents', array_values( array_unique( array_map( static fn( array $answer ): string => json_encode( $answer[1]['filtered'] ), $ask ) ) ) === [ '["crm","crm-documents"]' ]
	&& array_map( static fn( array $answer ): mixed => $answer[1]['division'], $ask ) === [ 'qzone' => 'qzone', 'qztwo' => 'qztwo', 'qzlost' => 'qzlost', '' => '' ] );
check( 'the books, the latest documents and the needs on the screen are those of the division: for a key, for none and for the key that has no element, ',
	array_map( static fn( array $answer ): array => $part( $answer, 'crm-documents' )['summary'], $ask ) === [ 'qzone' => $by['qzone'], 'qztwo' => $by['qztwo'], 'qzlost' => $by['qzlost'], '' => $by[''] ]
	&& array_column( $part( $ask['qzone'], 'crm-documents' )['recent'], 'id' ) === array_slice( $recent['qzone'], 0, 8 ) && array_column( $part( $ask['qztwo'], 'crm-documents' )['recent'], 'id' ) === array_slice( $recent['qztwo'], 0, 8 )
	&& $needIds( $ask['qztwo'][1]['needs'] ) === [ 'overdue:'. $t2['id'], 'expiring:'. $t3['id'] ] && $ask['qzlost'][1]['needs'][0]['id'] === (int) $l1['id'] && $ask[''][1]['needs'] === []);
check( 'the count of the active clients on the screen is the count of the clients that hold the division as their default - the core narrows its own number by the column of the client', array_map( static fn( array $answer ): int => $answer[1]['summary']['clients'], $ask ) === [ 'qzone' => 1, 'qztwo' => 1, 'qzlost' => 0, '' => 1 ] );

Db::exec( $web, 'UPDATE clients SET division = \'qzlost\' WHERE id = :id', [ 'id' => $bea['id'] ] );
Db::exec( $web, 'UPDATE clients SET active = 0 WHERE id = :id', [ 'id' => $cem['id'] ] );
$lostClients = $over( $web, 'qzlost' );
$twoClients = $over( $web, 'qztwo' );
$noneClients = $over( $web, '' );
$allClients = $over( $web );

check( 'the key that has no element is counted as it is held, an inactive client is not counted, and none counts the clients that have none', $lostClients[1]['summary']['clients'] === 1 && $twoClients[1]['summary']['clients'] === 0 && $noneClients[1]['summary']['clients'] === 0 && $allClients[1]['summary']['clients'] === 2 );

$sent = [ 'a list' => [ 'qzone' ], 'a number' => 1, 'nothing' => null, 'a flag' => true, 'capitals' => 'QZONE', 'a space' => 'qz one', 'a null byte' => "qzone\0", 'too long' => str_repeat( 'a', 31 ), 'a digit first' => '1qz', 'an object' => [ 'a' => 1 ] ];
$refusals = array_map( static fn( mixed $division ): string => dpCode( $over( $web, $division ) ), $sent );

check( 'a division that is no text and no key is the 400 crm_overview_division at the field division - never all and never none - and no answer of the screen', array_values( array_unique( $refusals ) ) === [ '400 crm_overview_division' ] && ( $over( $web, 'QZ' )[1]['field'] ?? '' ) === 'division' );

$words = [ 'de_DE' => require $source. '/Crm/text/de_DE.php', 'en_US' => require $source. '/Crm/text/en_US.php' ];

check( 'the refusal has a sentence in each language, and the two are not the same', is_string( $words['de_DE']['[[/_admin/error/crm_overview_division]]'] ?? null ) === true && is_string( $words['en_US']['[[/_admin/error/crm_overview_division]]'] ?? null ) === true
	&& $words['de_DE']['[[/_admin/error/crm_overview_division]]'] !== $words['en_US']['[[/_admin/error/crm_overview_division]]'] && $words['en_US']['[[/_admin/error/crm_overview_division]]'] !== '' );

// A package that does not narrow shows what it shows for all the divisions and is not named
$files = $part( $noWord, 'crm-files' );
$filesTwo = $part( $ask['qztwo'], 'crm-files' );

check( 'a package that does not narrow its part - the files - has the same part for every division and for none, and is not among the parts that were narrowed', $files !== [] && $filesTwo === $files && $part( $ask[''], 'crm-files' ) === $files && in_array( 'crm-files', $ask['qztwo'][1]['filtered'], true ) === false && in_array( 'crm-files', $ask['qzone'][1]['filtered'], true ) === false );

// A listener that names a part it has none of, twice, or in no form, is not believed: only the parts that are on the screen are named
\Nino\Callbacks::registerCallback( $web, \Nino\Modules\Crm\Overview::HOOK, static function( array &$appData, mixed &$argument ): void {
	$argument['filtered'] = array_merge( $argument['filtered'], [ 'crm-ghost', 7, 'crm', 'crm-documents', null, [ 'crm-files' ] ] );
} );
$claimed = $over( $web, 'qzone' );
$claimedAll = $over( $web );

check( 'a listener that says a key that has no part on the screen, a key that is no text, the core or a part that was named already does not change what the screen says: crm and the documents, once each, and nothing at all for all the divisions', $claimed[1]['filtered'] === [ 'crm', 'crm-documents' ] && $claimedAll[1]['filtered'] === [] );

// The signed-out and the account without the permission
dpSignIn( $web, 'plain@example.org' );
$plain = $over( $web, 'qzone' );
dpSignIn( $web, '' );
$nobody = $over( $web, 'qzone' );
dpSignIn( $web, 'admin@example.org' );

check( 'the permission is the one of the screen: a division changes nobody\'s right to see it', $plain[0] === 403 && in_array( $nobody[0], [ 401, 403 ], true ) === true && $over( $web, 'qzone' )[0] === 200 );

// --- The documents are off -----------------------------------------------------------------------------------------------------

echo "The core without the documents\n";

\Nino\Features::deactivate( $project, 'crm-documents' );
$off = dpRequest( $where );
dpSignIn( $off, 'admin@example.org' );
ninoWarnings();
$offAll = $over( $off );
$offOne = $over( $off, 'qzone' );
$offLost = $over( $off, 'qzlost' );

check( 'without the documents the screen narrows the core and says so and nothing else: no part of the documents, filtered is the core', $offAll[0] === 200 && $offAll[1]['filtered'] === [] && $offOne[0] === 200 && $offOne[1]['filtered'] === [ 'crm' ] && $offLost[1]['filtered'] === [ 'crm' ]
	&& isset( ( (array) $offOne[1]['packages'] )['crm-documents'] ) === false && $offOne[1]['division'] === 'qzone' && $offLost[1]['summary']['clients'] === 1 );

check( 'no message of PHP was raised by any of it', ninoWarnings() === [] );

ninoDone( $web );

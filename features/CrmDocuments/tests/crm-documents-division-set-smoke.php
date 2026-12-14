<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-documents-division-set-smoke.php		The correction of the division of a finalised document, over real requests: the action crm-documents/division moves the division of an invoice, an offer and a document without lines together with the credit
 *																			notes of the invoice - drafts and finalised ones - and writes nothing else (not the version, not the time of the change, not a file, a hash, the frozen client, the release or the signature), one
 *																			line of the logbook with the old and the new key and the number of the credit notes that went with it; a draft, a credit note, a key that no division has (unless the document holds it, which changes
 *																			nothing and writes nothing), a post without the permission or the token, and a document that is not there are refused with their codes. The orders against a credit note that is finalised, made or
 *																			saved at the same moment are run with second processes that stop at places of a throwaway copy of the package, then in a loop (CRM_DOCUMENTS_RACE_ROUNDS=200 makes a probe of it).
 *																			The keys of the divisions in this test are invented: the package knows none.
 *
 *	Usage: php features/CrmDocuments/tests/crm-documents-division-set-smoke.php
 *	       NINO_ROOT=../nino php features/CrmDocuments/tests/crm-documents-division-set-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );
$isWorker = ( $argv[1] ?? '' ) === 'worker';

require __DIR__. '/portal-helpers.php';

/**
 *	A place of the throwaway copy of the package where a process of the suite stops until the suite lets it go: it says so with a file and waits for another. Nothing in the package calls it; the copy does
 */
function dsHold( string $name ): ?array {

	if( in_array( $name, explode( ',', (string) getenv( 'DS_HOLD' ) ), true ) === false )
		return null;

	$go = (string) getenv( 'DS_GO' );
	touch( $go. '-at-'. $name );
	dpAwait( $go. '-go-'. $name, 60 );

	return null;
}

/**
 *	A change of the throwaway copy: the text is there exactly once
 */
function dsPatch( string $file, string $from, string $to ): void {

	$code = (string) file_get_contents( $file );

	if( substr_count( $code, $from ) !== 1 )
		exit( "crm-documents-division-set-smoke.php: the place to stop at is not in ". basename( $file ). " exactly once\n" );

	file_put_contents( $file, str_replace( $from, $to, $code ) );
}

if( $isWorker === true )
	$features = (string) $argv[2];
else {
	$features = sys_get_temp_dir(). '/nino-crm-documents-division-set-'. bin2hex( random_bytes( 6 ) );
	mkdir( $features, 0755, true );

	foreach( [ 'Basis', 'Members', 'Crm', 'Pdf', 'CrmDocuments', 'CrmPortal' ] as $name )
		dpCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

	// The copy the second processes run: the places where they stop - after a document is read and before the lock of the correction, inside its transaction, where a credit note is about to be made from its invoice, where a draft is
	// about to be written
	$patched = $features. '-patched';
	mkdir( $patched, 0755, true );

	foreach( [ 'Basis', 'Members', 'Crm', 'Pdf', 'CrmDocuments', 'CrmPortal' ] as $name )
		dpCopy( $features. '/'. $name, $patched. '/'. $name );

	dsPatch( $patched. '/CrmDocuments/Documents/Documents.php', "\t\t\t\$pdo = Db::pdo( \$appData );\n\t\t\t\$pdo->exec( 'BEGIN IMMEDIATE' );\n\n\t\t\ttry {\n\t\t\t\t\$held = \$pdo->prepare( 'SELECT id, number, title", "\t\t\t\\dsHold( 'set-before' );\n\t\t\t\$pdo = Db::pdo( \$appData );\n\t\t\t\$pdo->exec( 'BEGIN IMMEDIATE' );\n\n\t\t\ttry {\n\t\t\t\t\$held = \$pdo->prepare( 'SELECT id, number, title" );
	dsPatch( $patched. '/CrmDocuments/Documents/Documents.php', "\t\t\t\t}\n\n\t\t\t\t\$pdo->exec( 'COMMIT' );\n\t\t\t}\n\t\t\tcatch( \\Throwable \$e ) {\n\t\t\t\t\$pdo->exec( 'ROLLBACK' );\n\t\t\t\tthrow \$e;\n\t\t\t}\n\n\t\t\treturn (array) self::get( \$appData, \$id );\n\t\t}\n\n\t\t/**\n\t\t *\tWhy a project",
		"\t\t\t\t}\n\n\t\t\t\t\\dsHold( 'set-inside' );\n\t\t\t\t\$pdo->exec( 'COMMIT' );\n\t\t\t}\n\t\t\tcatch( \\Throwable \$e ) {\n\t\t\t\t\$pdo->exec( 'ROLLBACK' );\n\t\t\t\tthrow \$e;\n\t\t\t}\n\n\t\t\treturn (array) self::get( \$appData, \$id );\n\t\t}\n\n\t\t/**\n\t\t *\tWhy a project" );
	dsPatch( $patched. '/CrmDocuments/Documents/Documents.php', "\t\t\t\$values = self::clean( \$appData, \$input, [ 'division_keeps' => \$keeps ] + \$current );\n", "\t\t\t\$values = self::clean( \$appData, \$input, [ 'division_keeps' => \$keeps ] + \$current );\n\t\t\t\\dsHold( 'save-before' );\n" );
	dsPatch( $patched. '/CrmDocuments/Finalise/Finalise.php', "self::derive( \$appData, \$invoice, 'credit', -1, \$invoice['vat_mode'], ", "\\dsHold( 'credit-read' ) ?? self::derive( \$appData, \$invoice, 'credit', -1, \$invoice['vat_mode'], " );
}

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-documents-division-set-smoke.php names its own features directory\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

if( $isWorker === false )
	register_shutdown_function( static function() use ( $features, $patched ): void {

		foreach( (array) ( $GLOBALS['dpSandboxes'] ?? [] ) as $folder )
			dpRemove( (string) $folder );

		dpRemove( $features );
		dpRemove( $patched );
	} );

use Nino\Modules\Crm\Db;
use Nino\Modules\Crm\Logbook;
use Nino\Modules\CrmDocuments\Documents;
use Nino\Modules\CrmDocuments\Hooks;

/**
 *	A division made through the endpoint of the Elements, the way the screen of the values makes it
 */
function dsMake( array &$web, string $key, int $order = 10 ): string {

	return dpAnswer( $web, 'elements/save', [ 'type' => 'crm-divisions', 'uri' => $key, 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Qz '. $key, 'order' => $order ] ] );
}

/**
 *	A process of the suite: this file, run as a worker that answers one request of the owner and says its code. The places it stops at are named in $hold; the files of the signals begin with $go
 */
function dsWorker( string $features, string $where, string $go, string $mode, array $args = [], string $hold = '', bool $gate = false ): array {

	return dpSpawn( __FILE__, array_merge( [ 'worker', $features, $where, $go, $mode ], $args ), [ 'DS_HOLD' => $hold, 'DS_GO' => $go, 'DS_GATE' => $gate === true ? '1' : '' ] );
}

/**
 *	What a worker answered: its code, and what it wrote on the error output
 */
function dsDone( array $spawned ): array {

	[ $out, $err, $status ] = dpFinish( $spawned );

	return [ (string) json_decode( $out, true ), trim( $err ), $status ];
}

if( $isWorker === true ) {

	$worker = dpRequest( (string) $argv[3] );
	dpSignIn( $worker, 'admin@example.org' );
	ninoWarnings();

	// The start of a round of the loop: the worker says it is up and waits for the file
	if( getenv( 'DS_GATE' ) === '1' ) {
		touch( (string) $argv[4]. '-up-'. getmypid() );
		dpAwait( (string) $argv[4], 60 );
	}

	$answer = match( $argv[5] ) {
		'set'      => dpPost( $worker, 'crm-documents/division', [ 'id' => (int) $argv[6], 'division' => (string) $argv[7] ] ),
		'finalise' => dpPost( $worker, 'crm-documents/finalise', [ 'id' => (int) $argv[6] ] ),
		'credit'   => dpPost( $worker, 'crm-documents/credit', [ 'id' => (int) $argv[6] ] ),
		'wipe'     => dpPost( $worker, 'crm/wipe', [ 'confirm' => \Nino\Modules\Crm\Wipe::word( $worker ) ] ),
		'save'     => dpPost( $worker, 'crm-documents/save', [ 'id' => (int) $argv[6], 'notes' => (string) $argv[7], 'template_key' => 'credit-note' ] ),
	};

	echo json_encode( dpCode( $answer ) );
	exit( 0 );
}

echo "The world with two divisions\n";

[ $project, $where ] = dpWorld( 'ds-docs', [ 'crm', 'pdf', 'crm-documents' ] );
$web = dpRequest( $where );
dpSignIn( $web, 'admin@example.org' );
ninoWarnings();
dpSetupSeller( $web );

dsMake( $web, 'qzone', 10 );
dsMake( $web, 'qztwo', 20 );

$firm = dpClient( $web, [ 'name' => 'Grace Hopper', 'company' => 'Firm GmbH', 'business' => true, 'vat_id' => 'DE999999999', 'email' => 'grace@example.org', 'buyer_reference' => '991-12345-67' ] );
$firmId = (int) $firm['id'];
$two = [ [ 'title' => 'First', 'qty' => '1', 'price' => '100,00', 'unit_code' => 'HUR', 'unit' => 'h' ], [ 'title' => 'Second', 'qty' => '1', 'price' => '50,00', 'unit_code' => 'HUR', 'unit' => 'h' ] ];

/**
 *	A finalised invoice of the division, with a credit note that is finalised and one that is a draft
 *
 *	@return 	array											[ invoice, finalised credit note, draft credit note ] as the rows of the table
 */
$bookOf = static function( string $division ) use ( &$web, $firmId, $two ): array {

	$invoice = dpFinal( $web, 'invoice', $firmId, [ 'division' => $division, 'lines' => $two ] );
	$first = (array) ( dpBody( $web, 'crm-documents/credit', [ 'id' => $invoice['id'] ] )['document'] ?? [] );
	dpPost( $web, 'crm-documents/save', [ 'id' => $first['id'], 'template_key' => 'credit-note', 'lines' => [ [ 'title' => 'First', 'qty' => '-1', 'price' => '100,00', 'unit_code' => 'HUR', 'unit' => 'h' ] ] ] );
	dpBody( $web, 'crm-documents/finalise', [ 'id' => $first['id'] ] );
	$second = (array) ( dpBody( $web, 'crm-documents/credit', [ 'id' => $invoice['id'] ] )['document'] ?? [] );
	dpPost( $web, 'crm-documents/save', [ 'id' => $second['id'], 'template_key' => 'credit-note', 'lines' => [ [ 'title' => 'Second', 'qty' => '-1', 'price' => '50,00', 'unit_code' => 'HUR', 'unit' => 'h' ] ] ] );

	return [ dpRow( $web, (int) $invoice['id'] ), dpRow( $web, (int) $first['id'] ), dpRow( $web, (int) $second['id'] ) ];
};

/**
 *	The bytes a finalised document is: the row without its division, and the files by their hashes
 */
$bytesOf = static function( array $row ) use ( &$web ): array {

	$files = [];

	foreach( [ 'pdf_path', 'xml_path' ] as $column )
		$files[$column] = $row[$column] === '' ? '' : hash_file( 'sha256', \Nino\Filesystem::path( $web, (string) $row[$column] ) );

	return [ array_diff_key( $row, [ 'division' => 1 ] ), $files ];
};

$divisionOf = static fn( int $id ): string => (string) Db::row( $web, 'SELECT division FROM documents WHERE id = :id', [ 'id' => $id ] )['division'];
$entries = static function() use ( &$web, $firmId ): array {

	return array_values( array_filter( dpLog( $web, $firmId ), static fn( array $entry ): bool => $entry['kind'] === 'document-division' ) );
};
$set = static fn( int $id, mixed $key ): array => dpPost( $web, 'crm-documents/division', [ 'id' => $id, 'division' => $key ] );

// --- The correction -------------------------------------------------------------------------------------------------------------

[ $invoice, $credit, $draftCredit ] = $bookOf( 'qzone' );
$ids = [ (int) $invoice['id'], (int) $credit['id'], (int) $draftCredit['id'] ];

// A released document that is signed: neither is a part of the division
Db::exec( $web, 'UPDATE documents SET released = 1, released_at = \'2026-01-01T10:00:00Z\', sign_id = \'sign-x\', sign_state = \'signed\', signed_at = \'2026-01-02T10:00:00Z\' WHERE id = :id', [ 'id' => $ids[0] ] );
$before = array_map( $bytesOf, [ dpRow( $web, $ids[0] ), dpRow( $web, $ids[1] ), dpRow( $web, $ids[2] ) ] );

check( 'the book of the suite is an invoice of the first division, a finalised credit note and a draft credit note of it, and the invoice has its PDF and its electronic invoice', $invoice['state'] !== 'draft' && $credit['state'] !== 'draft' && $draftCredit['state'] === 'draft' && $before[0][1]['pdf_path'] !== '' && $before[0][1]['xml_path'] !== ''
	&& [ $invoice['division'], $credit['division'], $draftCredit['division'] ] === [ 'qzone', 'qzone', 'qzone' ] );

$moved = $set( $ids[0], 'qztwo' );
$after = array_map( $bytesOf, [ dpRow( $web, $ids[0] ), dpRow( $web, $ids[1] ), dpRow( $web, $ids[2] ) ] );

check( 'the correction of an invoice answers the document as save does, with the new division', dpCode( $moved ) === '200 -' && ( $moved[1]['document']['division'] ?? '#' ) === 'qztwo' && ( $moved[1]['document']['id'] ?? 0 ) === $ids[0] && array_key_exists( 'pdf_url', (array) ( $moved[1]['document'] ?? [] ) ) );
check( 'the credit notes of the invoice move with it, the finalised one and the draft', array_map( $divisionOf, $ids ) === [ 'qztwo', 'qztwo', 'qztwo' ] );
check( 'nothing else of the three is written: not the version, not the time of the change, not the number, the client frozen into it, the release, the signature, the PDF and the electronic invoice with their hashes, and the files are the bytes they were', $after === $before );

$logged = $entries();

check( 'the logbook has one line for the correction - not one for each credit note - with the document, the old and the new key and the number of the credit notes that went with it', count( $logged ) === 1 && $logged[0]['source'] === 'crm-documents' && $logged[0]['ref'] === (string) $ids[0]
	&& ( $logged[0]['data']['from'] ?? '#' ) === 'qzone' && ( $logged[0]['data']['to'] ?? '#' ) === 'qztwo' && ( $logged[0]['data']['credits'] ?? -1 ) === 2 && ( $logged[0]['data']['document'] ?? 0 ) === $ids[0] && ( $logged[0]['data']['label'] ?? '' ) === $invoice['number'] );
check( 'the kind is one the package entered, and its sentence is a word of the surface in both languages', Logbook::kindOf( $web, 'crm-documents', 'document-division' ) === true && in_array( 'document-division', Hooks::KINDS, true ) === true
	&& \Nino\Modules\Crm\Surface\Texts::word( $web, 'logbook.kind-document-division' ) !== 'logbook.kind-document-division' );

// To none, and back: a line each, and the credit notes follow every time
$none = $set( $ids[0], '' );
$back = $set( $ids[0], 'qzone' );

check( 'the division of a document may be made none and be given back, and the credit notes are where their invoice is', dpCode( $none ) === '200 -' && dpCode( $back ) === '200 -' && array_map( $divisionOf, $ids ) === [ 'qzone', 'qzone', 'qzone' ] && count( $entries() ) === 3
	&& array_map( static fn( array $entry ): string => ( $entry['data']['from'] ?? '#' ). '>'. ( $entry['data']['to'] ?? '#' ), array_reverse( $entries() ) ) === [ 'qzone>qztwo', 'qztwo>', '>qzone' ] );

// The same key: nothing is written, and no line
$same = $set( $ids[0], 'qzone' );

check( 'the division the document holds, asked for a second time, is the answer of the document and writes no line', dpCode( $same ) === '200 -' && count( $entries() ) === 3 && array_map( $bytesOf, [ dpRow( $web, $ids[0] ) ] ) === [ $before[0] ] );

// An offer and a document without lines are documents of the books too; neither has credit notes
$offer = dpFinal( $web, 'offer', $firmId, [ 'division' => 'qzone' ] );
$plain = dpFinal( $web, 'information', $firmId, [ 'division' => 'qzone' ] );
$offerMoved = $set( (int) $offer['id'], 'qztwo' );
$plainMoved = $set( (int) $plain['id'], '' );

check( 'an offer and a document without lines are corrected as an invoice is, with no credit note', dpCode( $offerMoved ) === '200 -' && $divisionOf( (int) $offer['id'] ) === 'qztwo' && dpCode( $plainMoved ) === '200 -' && $divisionOf( (int) $plain['id'] ) === '' && count( $entries() ) === 5
	&& ( $entries()[0]['data']['credits'] ?? -1 ) === 0 );

// Another invoice's credit note stays where it is
[ $other, $otherCredit ] = $bookOf( 'qzone' );
$set( $ids[0], 'qztwo' );

check( 'the credit notes of another invoice do not move', $divisionOf( (int) $other['id'] ) === 'qzone' && $divisionOf( (int) $otherCredit['id'] ) === 'qzone' );

// --- What is refused ------------------------------------------------------------------------------------------------------------

$draft = dpDraft( $web, 'invoice', $firmId, [ 'division' => 'qzone' ] );
$draftBefore = dpRow( $web, (int) $draft['id'] );
$onDraft = $set( (int) $draft['id'], 'qztwo' );
$onCredit = $set( $ids[1], 'qzone' );
$onDraftCredit = $set( $ids[2], 'qzone' );

check( 'the division of a draft is not corrected: 409 crm_documents_division_draft at division, and the draft is as it was; the draft of a credit note is a draft', dpCode( $onDraft ) === '409 crm_documents_division_draft' && ( $onDraft[1]['field'] ?? '' ) === 'division' && dpRow( $web, (int) $draft['id'] ) === $draftBefore
	&& dpCode( $onDraftCredit ) === '409 crm_documents_division_draft' );
check( 'the division of a credit note is not corrected alone: 409 crm_documents_division_credit at division, and neither it nor its invoice has moved', dpCode( $onCredit ) === '409 crm_documents_division_credit' && ( $onCredit[1]['field'] ?? '' ) === 'division' && array_map( $divisionOf, $ids ) === [ 'qztwo', 'qztwo', 'qztwo' ] );

$rows = static fn(): array => [ dpRow( $web, $ids[0] ), dpRow( $web, $ids[1] ), dpRow( $web, $ids[2] ) ];
$held = $rows();
$refused = [];

foreach( [ 'no division' => 'qznone', 'a key with capitals' => 'QzOne', 'a path' => '../qzone', 'a long key' => str_repeat( 'a', 80 ), 'a number' => 5, 'a list' => [ 'qzone' ], 'null' => null, 'true' => true ] as $what => $value )
	$refused[$what] = dpCode( $set( $ids[0], $value ) ). ' '. ( $set( $ids[0], $value )[1]['field'] ?? '' );

$noWord = dpPost( $web, 'crm-documents/division', [ 'id' => $ids[0] ] );

check( 'a division that is none, no key or no text is the 400 crm_documents_format at division, and nothing is written, no line either', array_unique( array_values( $refused ) ) === [ '400 crm_documents_format division' ] && dpCode( $noWord ) === '400 crm_documents_format' && ( $noWord[1]['field'] ?? '' ) === 'division'
	&& $rows() === $held && count( $entries() ) === 6 );

$unknown = dpPost( $web, 'crm-documents/division', [ 'id' => 999999, 'division' => 'qzone' ] );
$noId = dpPost( $web, 'crm-documents/division', [ 'division' => 'qzone' ] );
$badId = dpPost( $web, 'crm-documents/division', [ 'id' => 'x1', 'division' => 'qzone' ] );

check( 'a document that is not there, no id and an id that is no number are refused, and nothing is made', dpCode( $unknown ) === '404 crm_documents_unknown' && dpCode( $noId )[0] === '4' && dpCode( $badId )[0] === '4' && dpCode( $noId ) !== '404 crm_documents_unknown' && $rows() === $held );

$plainAccount = dpRequest( $where );
dpSignIn( $plainAccount, 'plain@example.org' );
$noRight = dpPost( $plainAccount, 'crm-documents/division', [ 'id' => $ids[0], 'division' => 'qzone' ] );
$noToken = dpPost( $web, 'crm-documents/division', [ 'id' => $ids[0], 'division' => 'qzone' ], [ 'token' => '' ] );
$visitor = dpRequest( $where );
dpSignIn( $visitor, '' );
$noSession = dpPost( $visitor, 'crm-documents/division', [ 'id' => $ids[0], 'division' => 'qzone' ], [ 'token' => '' ] );

check( 'an account without the permission of the CRM is the 403, a post without its token and a visitor are refused, and the division stays', $noRight[0] === 403 && $noToken[0] === 403 && $noSession[0] === 403 && $rows() === $held && count( $entries() ) === 6 );

// --- A key whose division is gone -----------------------------------------------------------------------------------------------

Db::exec( $web, 'UPDATE documents SET division = \'qzlost\' WHERE id IN ( :a, :b, :c )', [ 'a' => $ids[0], 'b' => $ids[1], 'c' => $ids[2] ] );
$orphan = $rows();
$sameOrphan = $set( $ids[0], 'qzlost' );
$otherOrphan = $set( $ids[0], 'qzother' );

check( 'a document that holds a key no division has is corrected to that key with no change at all: the document, no write, no line - and to another key that no division has it is refused', dpCode( $sameOrphan ) === '200 -' && ( $sameOrphan[1]['document']['division'] ?? '#' ) === 'qzlost' && $rows() === $orphan && count( $entries() ) === 6
	&& dpCode( $otherOrphan ) === '400 crm_documents_format' );

$fromOrphan = $set( $ids[0], 'qzone' );
$last = $entries()[0] ?? [];

check( 'from such a key it is corrected to a division like any other, and the line has the key as it was', dpCode( $fromOrphan ) === '200 -' && array_map( $divisionOf, $ids ) === [ 'qzone', 'qzone', 'qzone' ] && ( $last['data']['from'] ?? '#' ) === 'qzlost' && ( $last['data']['to'] ?? '#' ) === 'qzone' && count( $entries() ) === 7 );

// A credit note of the invoice that holds another key than its invoice (a file of a version of the package without the rule) comes to the invoice's
Db::exec( $web, 'UPDATE documents SET division = \'qzlost\' WHERE id = :id', [ 'id' => $ids[1] ] );
$set( $ids[0], 'qztwo' );

check( 'a credit note that held another key than its invoice comes to the invoice\'s', array_map( $divisionOf, $ids ) === [ 'qztwo', 'qztwo', 'qztwo' ] );

// --- The credit note that comes after the correction ----------------------------------------------------------------------------

$late = (array) ( dpBody( $web, 'crm-documents/credit', [ 'id' => $ids[0] ] )['document'] ?? [] );

check( 'a credit note made after the correction has the new division', ( $late['division'] ?? '#' ) === 'qztwo' );

// --- The orders against a credit note that is finalised, made or saved at the same moment --------------------------------------

$go = $where. '/go-';
$crossed = static function( int $invoiceId ) use ( &$web ): array {

	return array_map( static fn( array $row ): string => (string) $row['division'], Db::rows( $web, 'SELECT division FROM documents WHERE id = :id OR ( parent_id = :id AND category = \'credit\' ) ORDER BY id', [ 'id' => $invoiceId ] ) );
};

// A: the correction has read the document and waits at the lock; the credit note draft is finalised first - it is moved all the same, the state does not matter
[ $a, , $aDraft ] = $bookOf( 'qzone' );
$aCredit = (int) $aDraft['id'];
$one = $go. 'a1';
$setter = dsWorker( $patched, $where, $one, 'set', [ $a['id'], 'qztwo' ], 'set-before' );
$waited = dpAwait( $one. '-at-set-before' );
$finalised = dpBody( $web, 'crm-documents/finalise', [ 'id' => $aCredit ] );
touch( $one. '-go-set-before' );
[ $said, $err ] = dsDone( $setter );
$entry = array_values( array_filter( $entries(), static fn( array $line ): bool => $line['ref'] === (string) $a['id'] ) )[0] ?? [];

check( 'a credit note finalised between the reading of the invoice by the correction and its lock is moved too, and the invoice and both are in the new division: the finalised credit note is in the books with it', $waited === true && $said === '200 -' && $err === '' && ( $finalised['document']['state'] ?? '' ) !== 'draft' && $crossed( (int) $a['id'] ) === [ 'qztwo', 'qztwo', 'qztwo' ] && ( $entry['data']['credits'] ?? -1 ) === 2 );

// B: the correction holds the lock while the credit note draft is finalised by another process: it waits for the commit, and the credit note it finalises holds the new division
[ $b, , $bDraft ] = $bookOf( 'qzone' );
$bCredit = (int) $bDraft['id'];
$two2 = $go. 'b1';
$setter = dsWorker( $patched, $where, $two2, 'set', [ $b['id'], 'qztwo' ], 'set-inside' );
$waited = dpAwait( $two2. '-at-set-inside' );
$finisher = dsWorker( $patched, $where, $two2. 'f', 'finalise', [ $bCredit ] );
touch( $two2. '-go-set-inside' );
[ $said ] = dsDone( $setter );
[ $finishedAs, $err ] = dsDone( $finisher );

check( 'a credit note finalised by another process while the correction holds the lock is finalised after it, with the new division: the division it freezes with is its invoice\'s', $waited === true && $said === '200 -' && $finishedAs === '200 -' && $err === '' && $crossed( (int) $b['id'] ) === [ 'qztwo', 'qztwo', 'qztwo' ] && Db::row( $web, 'SELECT state FROM documents WHERE id = :id', [ 'id' => $bCredit ] )['state'] !== 'draft' );

// C: a credit note draft is saved by a window that has read it before the correction: it is written with the division its invoice holds then
[ $c, , $cDraft ] = $bookOf( 'qzone' );
$cCredit = (int) $cDraft['id'];
$three = $go. 'c1';
$saver = dsWorker( $patched, $where, $three, 'save', [ $cCredit, 'saved in a window' ], 'save-before' );
$waited = dpAwait( $three. '-at-save-before' );
$cMoved = $set( (int) $c['id'], 'qztwo' );
touch( $three. '-go-save-before' );
[ $savedAs, $err ] = dsDone( $saver );

check( 'a credit note draft that a window saves after the correction has read it is written with the division of its invoice, not the one the window read', $waited === true && dpCode( $cMoved ) === '200 -' && $savedAs === '200 -' && $err === '' && $crossed( (int) $c['id'] ) === [ 'qztwo', 'qztwo', 'qztwo' ] && Db::row( $web, 'SELECT notes FROM documents WHERE id = :id', [ 'id' => $cCredit ] )['notes'] === 'saved in a window' );

// D: a credit note is made from the invoice by a process that has read the invoice, while the correction runs: it is made with the new division, or moved by the correction
[ $d ] = $bookOf( 'qzone' );
$four = $go. 'd1';
$maker = dsWorker( $patched, $where, $four, 'credit', [ $d['id'] ], 'credit-read' );
$waited = dpAwait( $four. '-at-credit-read' );
$setter = dsWorker( $patched, $where, $four. 's', 'set', [ $d['id'], 'qztwo' ] );

// The correction either waits for the lock the credit note holds, or - where the invoice is read outside of the lock - is through at once: what is awaited is the end of one or the lapse of a time that is no part of the result
for( $looks = 0; $looks < 3000 && proc_get_status( $setter[0] )['running'] === true; $looks++ )
	usleep( 1000 );

touch( $four. '-go-credit-read' );
[ $madeAs, $errMade ] = dsDone( $maker );
[ $setAs, $errSet ] = dsDone( $setter );

check( 'a credit note made from an invoice while its division is corrected has the division of its invoice at the end, whichever came first, and every credit note of the invoice with it', $waited === true && $setAs === '200 -' && $madeAs === '200 -' && $errMade === '' && $errSet === '' && $crossed( (int) $d['id'] ) === [ 'qztwo', 'qztwo', 'qztwo', 'qztwo' ] );

// --- The rounds: a correction started together with the finalising of a credit note, the making of one, or the saving of the draft of one --------------

$rounds = max( 1, (int) ( getenv( 'CRM_DOCUMENTS_RACE_ROUNDS' ) ?: 6 ) );
$wrong = [];

for( $round = 0; $round < $rounds; $round++ ) {

	$start = $round % 2 === 0 ? 'qzone' : 'qztwo';
	$target = $start === 'qzone' ? 'qztwo' : 'qzone';
	$kind = $round % 3;
	$invoiceRound = dpFinal( $web, 'invoice', $firmId, [ 'division' => $start ] );
	$creditRound = 0;

	if( $kind !== 1 ) {
		$creditRound = (int) ( dpBody( $web, 'crm-documents/credit', [ 'id' => $invoiceRound['id'] ] )['document']['id'] ?? 0 );
		dpPost( $web, 'crm-documents/save', [ 'id' => $creditRound, 'template_key' => 'credit-note' ] );
	}

	$gate = $go. 'r'. $round;
	$other = match( $kind ) {
		0 => dsWorker( $patched, $where, $gate, 'finalise', [ $creditRound ], '', true ),
		1 => dsWorker( $patched, $where, $gate, 'credit', [ $invoiceRound['id'] ], '', true ),
		2 => dsWorker( $patched, $where, $gate, 'save', [ $creditRound, 'round '. $round ], '', true ),
	};
	$pair = [ dsWorker( $patched, $where, $gate, 'set', [ $invoiceRound['id'], $target ], '', true ), $other ];

	for( $waited = 0; $waited < 60000 && count( glob( $gate. '-up-*' ) ?: [] ) < 2; $waited++ )
		usleep( 1000 );

	touch( $gate );
	$answers = [ dsDone( $pair[0] ), dsDone( $pair[1] ) ];
	$states = $crossed( (int) $invoiceRound['id'] );
	$ended = $kind === 0 ? Db::row( $web, 'SELECT state FROM documents WHERE id = :id', [ 'id' => $creditRound ] )['state'] !== 'draft' : true;

	if( $answers[0][0] !== '200 -' || $answers[1][0] !== '200 -' || $answers[0][1] !== '' || $answers[1][1] !== '' || $states !== [ $target, $target ] || $ended === false )
		$wrong[] = $round. ': '. json_encode( [ $answers, $states ] );
}

check( 'a correction started together with the finalising of a credit note, the making of one or the saving of its draft, '. $rounds. ' rounds in turn: both are answered, and every credit note is in the division of its invoice in every round'. ( $wrong === [] ? '' : ' - '. $wrong[0] ), $wrong === [] );

// --- Two corrections: a key that no division has is valid only for the document that holds it when the lock is taken ----------

$lostBook = $bookOf( 'qzone' );
$lostId = (int) $lostBook[0]['id'];
Db::exec( $web, 'UPDATE documents SET division = \'qzlost\' WHERE id = :id OR parent_id = :id', [ 'id' => $lostId ] );
$stay = $go. 'o1';
$staying = dsWorker( $patched, $where, $stay, 'set', [ $lostId, 'qzlost' ], 'set-before' );
$waited = dpAwait( $stay. '-at-set-before' );
$leaves = $set( $lostId, 'qzone' );
touch( $stay. '-go-set-before' );
[ $stayedAs, $err ] = dsDone( $staying );

check( 'a correction to the key a document held, that waits for the lock while another correction gives the document a division, is refused when it gets the lock - the key is no division - and the document is where the other put it', $waited === true && dpCode( $leaves ) === '200 -' && $stayedAs === '400 crm_documents_format' && $err === '' && $crossed( $lostId ) === [ 'qzone', 'qzone', 'qzone' ] );

// --- What the customer sees after a correction ----------------------------------------------------------------------------------

/**
 *	The text a PDF sets: the content streams of the file, inflated
 */
function dsPdfText( string $file ): string {

	preg_match_all( '/stream\r?\n(.*?)\r?\nendstream/s', (string) file_get_contents( $file ), $found );

	return implode( "\n", array_map( static fn( string $stream ): string => (string) @gzuncompress( $stream ), $found[1] ) );
}

[ $portalProject, $portalWhere ] = dpWorld( 'ds-portal', [ 'basis', 'members', 'crm', 'pdf', 'crm-documents', 'crm-portal' ] );
$portal = dpRequest( $portalWhere );
dpSignIn( $portal, 'admin@example.org' );
ninoWarnings();
dpSetupSeller( $portal );
dsMake( $portal, 'qzone', 10 );
dsMake( $portal, 'qztwo', 20 );
$firmOne = dpClient( $portal, [ 'name' => 'Grace Hopper', 'company' => 'Firm GmbH', 'business' => true, 'vat_id' => 'DE999999999', 'email' => 'grace@example.org', 'buyer_reference' => '991-12345-67' ] );
$mails = [];
dpTransport( $portal, $mails );
$member = dpMember( $portal, $mails, 'ann', dpGroup( $firmOne ) );
dpSignIn( $portal, 'admin@example.org' );
\Nino\Modules\CrmPortal\Accounts::link( $portal, (int) $firmOne['id'], $member['id'] );
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$unit = [ 'title' => 'Mix', 'qty' => '1', 'price' => '100,00', 'unit_code' => 'HUR', 'unit' => 'h' ];
$shown = dpFinal( $portal, 'invoice', (int) $firmOne['id'], [ 'lines' => [ $unit ], 'division' => 'qzone' ] );
$pdfFile = \Nino\Filesystem::path( $portal, (string) $shown['pdf_path'] );
$pdfBefore = hash_file( 'sha256', $pdfFile );
$portalMoved = dpPost( $portal, 'crm-documents/division', [ 'id' => $shown['id'], 'division' => 'qztwo' ] );
dpAnswer( $portal, 'crm-documents/release', [ 'id' => $shown['id'], 'mail' => true, 'note' => 'Here is the invoice' ] );
$GLOBALS['dpMails'] = [];
dpAnswer( $portal, 'crm-documents/unrelease', [ 'id' => $shown['id'] ] );
$GLOBALS['dpMails'] = [];
dpAnswer( $portal, 'crm-documents/release', [ 'id' => $shown['id'], 'mail' => true, 'note' => 'Here is the invoice' ] );
[ $status, , $html ] = dpPage( $portalWhere, $portal, 'ann', '/portal/documents' );
[ , , $htmlEn ] = dpPage( $portalWhere, $portal, 'ann', '/portal/documents', 'GET', [], [ 'locale' => 'en_US' ] );
[ , , $htmlOne ] = dpPage( $portalWhere, $portal, 'ann', '/portal/documents?document='. $shown['id'] );
[ $pdfStatus, $pdfHeaders ] = dpPage( $portalWhere, $portal, 'ann', '/.crm/documents/pdf/'. $shown['id'] );
$mailed = json_encode( (array) $GLOBALS['dpMails'] ) ?: '';
$said = static fn( string $text ): bool => str_contains( $text, 'qzone' ) === true || str_contains( $text, 'qztwo' ) === true || str_contains( $text, 'Qz ' ) === true || str_contains( $text, 'division' ) === true || str_contains( $text, 'Sparte' ) === true;

check( 'a document corrected to another division is on the page of the customer, in both languages and alone, with no key, no title and no word of a division, and its PDF is sent as the file it was: the bytes are the same', dpCode( $portalMoved ) === '200 -' && $status === 200 && str_contains( (string) $html, 'data-document="'. $shown['id']. '"' )
	&& $said( (string) $html ) === false && $said( (string) $htmlEn ) === false && $said( (string) $htmlOne ) === false && $pdfStatus === 200 && ( $pdfHeaders['Content-Type'] ?? '' ) === 'application/pdf' && hash_file( 'sha256', $pdfFile ) === $pdfBefore && $said( dsPdfText( $pdfFile ) ) === false );
check( 'the mail of the release after the correction says nothing of a division either', $mailed !== '' && count( (array) $GLOBALS['dpMails'] ) >= 1 && $said( $mailed ) === false );

dpSignIn( $web, 'admin@example.org' );

// --- The test phase against a correction: before it and while it runs ------------------------------------------------------------

$wipeHolds = static fn( string $word ): int => (int) Db::row( $web, 'SELECT COUNT(*) AS n FROM logbook WHERE kind = \'document-division\'' )['n'];

// A: the correction has read the document and waits for the lock; the test phase deletes everything first
[ $w1 ] = $bookOf( 'qzone' );
$wipeGo = $go. 'w1';
$late = dsWorker( $patched, $where, $wipeGo, 'set', [ $w1['id'], 'qztwo' ], 'set-before' );
$waited = dpAwait( $wipeGo. '-at-set-before' );
$wiped = dpAnswer( $web, 'crm/wipe', [ 'confirm' => \Nino\Modules\Crm\Wipe::word( $web ) ] );
touch( $wipeGo. '-go-set-before' );
[ $lateAs, $err ] = dsDone( $late );

check( 'a correction that waited for the lock while the test phase deleted the books is told the document is not there, the 404, and writes nothing: no document, no row of a credit note, no line of the logbook', $waited === true && $wiped === '200 -' && $lateAs === '404 crm_documents_unknown' && $err === ''
	&& (int) Db::row( $web, 'SELECT COUNT(*) AS n FROM documents' )['n'] === 0 && (int) Db::row( $web, 'SELECT COUNT(*) AS n FROM document_lines' )['n'] === 0 && $wipeHolds( '' ) === 0 );

// B: the correction holds the lock inside its transaction while the test phase of another process starts: it is through first, and the test phase deletes what it wrote
dpSetupSeller( $web );
$firmId = (int) dpClient( $web, [ 'name' => 'Ada Example Two' ] )['id'];
$w2 = dpFinal( $web, 'invoice', $firmId, [ 'division' => 'qzone' ] );
$wipeGo = $go. 'w2';
$early = dsWorker( $patched, $where, $wipeGo, 'set', [ $w2['id'], 'qztwo' ], 'set-inside' );
$waited = dpAwait( $wipeGo. '-at-set-inside' );
$wiper = dsWorker( $patched, $where, $wipeGo. 'w', 'wipe' );
touch( $wipeGo. '-go-set-inside' );
[ $earlyAs, $errSet ] = dsDone( $early );
[ $wipedAs, $errWipe ] = dsDone( $wiper );

check( 'a correction through its transaction before the test phase of another process is answered 200, and the test phase deletes the document, its rows and the line of the logbook: no half of either', $waited === true && $earlyAs === '200 -' && $wipedAs === '200 -' && $errSet === '' && $errWipe === ''
	&& (int) Db::row( $web, 'SELECT COUNT(*) AS n FROM documents' )['n'] === 0 && (int) Db::row( $web, 'SELECT COUNT(*) AS n FROM document_lines' )['n'] === 0 && $wipeHolds( '' ) === 0 );

// --- The logbook shows a key as it is, and the world is as it was ---------------------------------------------------------------

check( 'no round and no refusal made a warning', ninoWarnings() === [] );

ninoDone( $web );

<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-documents-division-smoke.php		The division of the documents, over real requests: the column of the schema (version 6; a file made whole and a file raised from version 5 have the same columns in the same order), what a new
 *																			document takes where nobody names a division (the division of its project, else the default of its client, else none) and what it takes where one is named, the division
 *																			of a draft that is changed (named, kept where its element is gone, following the default where it moved with it), the credit note that holds the division of its invoice, the invoice from
 *																			an offer and the copy that hold their source's, the template a new draft starts with, the filter of the list, the hook that holds a division while a document names it (also for the
 *																			package that is off), and what no page, mail, PDF or electronic invoice of the customer says of it. The keys of the divisions in this test are invented: the package knows none.
 *
 *	Usage: php features/CrmDocuments/tests/crm-documents-division-smoke.php
 *	       NINO_ROOT=../nino php features/CrmDocuments/tests/crm-documents-division-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/portal-helpers.php';

$features = sys_get_temp_dir(). '/nino-crm-documents-division-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Crm', 'Pdf', 'CrmDocuments', 'CrmPortal' ] as $name )
	dpCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-documents-division-smoke.php names its own features directory\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

register_shutdown_function( static function() use ( $features ): void {

	foreach( (array) ( $GLOBALS['dpSandboxes'] ?? [] ) as $folder )
		dpRemove( (string) $folder );

	dpRemove( $features );
} );

use Nino\Modules\Crm\Db;
use Nino\Modules\Crm\Divisions;
use Nino\Modules\Crm\Projects;
use Nino\Modules\CrmDocuments\Documents;
use Nino\Modules\CrmDocuments\Orders;

/**
 *	A division made through the endpoint of the Elements, the way the screen of the values makes it
 */
function dvMake( array &$web, string $key, int $order = 10 ): string {

	return dpAnswer( $web, 'elements/save', [ 'type' => 'crm-divisions', 'uri' => $key, 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Qz '. $key, 'order' => $order ] ] );
}

/**
 *	The element of a division taken away with no veto, as the Elements panel does it while the CRM is off: the rows keep the key
 */
function dvOrphan( array &$web, string $key ): void {

	$kept = $web['./nino/callbacks']['/nino/elements/delete/crm-divisions'] ?? null;
	unset( $web['./nino/callbacks']['/nino/elements/delete/crm-divisions'] );
	\Nino\Elements::remove( $web, 'crm-divisions', $key, [] );

	if( $kept !== null )
		$web['./nino/callbacks']['/nino/elements/delete/crm-divisions'] = $kept;

	Divisions::forget( $web );
	Projects::forget( $web );
}

/**
 *	The columns of a table in their order, as the file says them: name, type, whether NULL is refused, the default, the key
 */
function dvColumns( array &$web, string $table ): array {

	return array_map( static fn( array $column ): array => [ $column['name'], $column['type'], (int) $column['notnull'], $column['dflt_value'], (int) $column['pk'] ], Db::rows( $web, 'PRAGMA table_info( "'. $table. '" )' ) );
}

/**
 *	The text a PDF sets: the content streams of the file, inflated
 */
function dvPdfText( string $file ): string {

	preg_match_all( '/stream\r?\n(.*?)\r?\nendstream/s', (string) file_get_contents( $file ), $found );

	return implode( "\n", array_map( static fn( string $stream ): string => (string) @gzuncompress( $stream ), $found[1] ) );
}

/**
 *	The division an answer of the endpoint carries on its document; '#' where it carries none
 */
function dvOf( array $answer ): string {

	return (string) ( $answer[1]['document']['division'] ?? '#' );
}

echo "The world without the portal\n";

[ $project, $where ] = dpWorld( 'dv-docs', [ 'crm', 'pdf', 'crm-documents' ] );
$web = dpRequest( $where );
dpSignIn( $web, 'admin@example.org' );
ninoWarnings();
dpSetupSeller( $web );

$line = [ [ 'title' => 'Mix', 'qty' => '1', 'price' => '100,00' ] ];
$draftOf = static fn( int $client, array $more = [] ): array => $more + [ 'category' => 'invoice', 'client_id' => $client, 'template_key' => 'invoice', 'lines' => $line ];
$save = static function( array $body ) use ( &$web ): array { return dpPost( $web, 'crm-documents/save', $body ); };
$count = static function() use ( &$web ): int { return (int) Db::row( $web, 'SELECT COUNT(*) AS n FROM documents' )['n']; };
$listed = static function( array $more = [] ) use ( &$web ): array { return array_column( (array) ( dpBody( $web, 'crm-documents/list', $more )['documents'] ?? [] ), 'division', 'id' ); };

// --- No division in the project: nothing differs ---------------------------------------------------------------------------------

$plainClient = (int) dpClient( $web, [ 'name' => 'Plain Client' ] )['id'];
$plainOne = dpDraft( $web, 'invoice', $plainClient );
$plainTwo = dpFinal( $web, 'invoice', $plainClient );
$plainCredit = (array) ( dpBody( $web, 'crm-documents/credit', [ 'id' => $plainTwo['id'] ] )['document'] ?? [] );
$plainCopy = (array) ( dpBody( $web, 'crm-documents/copy', [ 'id' => $plainTwo['id'] ] )['document'] ?? [] );

check( 'where no division is made every document has none: the draft, the finalised document, the credit note of it and the copy of it carry division as the empty text, in the answer and in the row', ( $plainOne['division'] ?? '#' ) === '' && ( $plainTwo['division'] ?? '#' ) === '' && ( $plainCredit['division'] ?? '#' ) === '' && ( $plainCopy['division'] ?? '#' ) === ''
	&& array_values( array_unique( array_column( Db::rows( $web, 'SELECT division FROM documents' ), 'division' ) ) ) === [ '' ] );
check( 'the list carries division on each row, and the filter of the empty text is every one of them while a key is none', array_values( array_unique( $listed() ) ) === [ '' ] && count( $listed( [ 'division' => '' ] ) ) === $count() && $listed( [ 'division' => 'qzone' ] ) === [] );

$before = $count();
$refusedNone = $save( $draftOf( $plainClient, [ 'division' => 'qzone' ] ) );

check( 'a division is named where there is none to name: refused as a wrong format at division, and no document is made', dpCode( $refusedNone ) === '400 crm_documents_format' && ( $refusedNone[1]['field'] ?? '' ) === 'division' && $count() === $before );

// --- The column: made whole, and raised from the version before --------------------------------------------------------------

$whole = dvColumns( $web, 'documents' );
$last = $whole[count( $whole ) - 1];
$register = Db::row( $web, 'SELECT version FROM schema_versions WHERE package = \'crm-documents\'' );

check( 'the documents have the column division as the last one: text, never NULL, none by default; the register says version 6', $last === [ 'division', 'TEXT', 1, "''", 0 ] && ( $register['version'] ?? 0 ) === 6 );

[ , $raisedWhere ] = dpWorld( 'dv-raised', [ 'crm', 'pdf', 'crm-documents' ] );
$raised = dpRequest( $raisedWhere );
dpSignIn( $raised, 'admin@example.org' );
dpSetupSeller( $raised );
$kept = dpFinal( $raised, 'invoice', (int) dpClient( $raised )['id'] );
Db::exec( $raised, 'ALTER TABLE documents DROP COLUMN division' );
Db::exec( $raised, 'UPDATE schema_versions SET version = 5 WHERE package = \'crm-documents\'' );
$opened = dpRequest( $raisedWhere );
$register = Db::row( $opened, 'SELECT version FROM schema_versions WHERE package = \'crm-documents\'' );

check( 'a file the package made at version 5 gets the column when the package opens it, in the same place with the same type and default as a file made whole - the same columns in the same order - and the document it held has none', dvColumns( $opened, 'documents' ) === $whole && ( $register['version'] ?? 0 ) === 6
	&& Db::row( $opened, 'SELECT division FROM documents WHERE id = :id', [ 'id' => $kept['id'] ] )['division'] === '' );

// --- The divisions, the clients and the projects of the world -----------------------------------------------------------------

foreach( [ 'qzone' => 10, 'qztwo' => 20, 'qzlost' => 30 ] as $key => $order )
	dvMake( $web, $key, $order );

$ada = dpClient( $web, [ 'name' => 'Ada Example', 'division' => 'qzone' ] );
$bea = dpClient( $web, [ 'name' => 'Bea Example' ] );
$cem = dpClient( $web, [ 'name' => 'Cem Example', 'division' => 'qztwo' ] );
$adaProject = dpProject( $web, (int) $ada['id'], 'Ada project' );
$adaTwoProject = dpProject( $web, (int) $ada['id'], 'Ada other project' );
$adaBareProject = dpProject( $web, (int) $ada['id'], 'Ada bare project' );
Projects::setDivision( $web, (string) $adaTwoProject['id'], 'qztwo' );
Projects::setDivision( $web, (string) $adaBareProject['id'], '' );

check( 'the world has three divisions, a client of the first, one with none and one of the second, and projects of the first (made with the default of the client), the second and none', Divisions::keys( $web ) === [ 'qzone', 'qztwo', 'qzlost' ] && Projects::state( $web, (string) $adaProject['id'] )['division'] === 'qzone'
	&& Projects::state( $web, (string) $adaTwoProject['id'] )['division'] === 'qztwo' && Projects::state( $web, (string) $adaBareProject['id'] )['division'] === '' && ninoWarnings() === [] );

// --- A new document: the division of its project, else the default of its client, else none --------------------------------------

$byClient = $save( $draftOf( (int) $ada['id'] ) );
$byProject = $save( $draftOf( (int) $ada['id'], [ 'project' => (string) $adaTwoProject['id'] ] ) );
$byBareProject = $save( $draftOf( (int) $ada['id'], [ 'project' => (string) $adaBareProject['id'] ] ) );
$byNobody = $save( $draftOf( (int) $bea['id'] ) );
$byOther = $save( $draftOf( (int) $cem['id'] ) );

check( 'a new draft without a division takes the default of its client', dvOf( $byClient ) === 'qzone' && dvOf( $byOther ) === 'qztwo' );
check( 'a new draft in a project takes the division of the project, and the project goes before the client: the client of the first has the first and the project the second', dvOf( $byProject ) === 'qztwo' );
check( 'a project that has no division makes the draft one without, though the client of the draft has a default; the default of the client is only for a draft without a project, and a client that has none and no project leaves the draft without', dvOf( $byBareProject ) === '' && dvOf( $byClient ) === 'qzone' && dvOf( $byNobody ) === '' );

$namedOne = $save( $draftOf( (int) $ada['id'], [ 'division' => 'qztwo' ] ) );
$namedNone = $save( $draftOf( (int) $ada['id'], [ 'division' => '' ] ) );
$namedInProject = $save( $draftOf( (int) $ada['id'], [ 'project' => (string) $adaTwoProject['id'], 'division' => 'qzone' ] ) );

check( 'a division the caller names is taken, over the default of the client and of the project; the empty text is a division named too: none', dvOf( $namedOne ) === 'qztwo' && dvOf( $namedNone ) === '' && dvOf( $namedInProject ) === 'qzone' );

$before = $count();
$bad = [ 'a key no division has' => 'qznone', 'a list' => [ 'qzone' ], 'a number' => 1, 'nothing' => null, 'a key with a null byte' => "qzone\0", 'a key in capitals' => 'QZONE' ];
$refused = array_map( static fn( mixed $value ): string => dpCode( $save( $draftOf( (int) $ada['id'], [ 'division' => $value ] ) ) ), $bad );

check( 'a division that is no key of a division is refused as a wrong format at division, whatever it is made of, and no document is made', array_values( array_unique( $refused ) ) === [ '400 crm_documents_format' ] && $count() === $before );

// The client is told by the frozen copy of the client: never
$frozen = dpFinal( $web, 'invoice', (int) $ada['id'], [ 'division' => 'qztwo' ] );
$moved = dpAnswer( $web, 'crm-clients/save', [ 'id' => $ada['id'], 'division' => 'qztwo' ] );
$frozenRow = Db::row( $web, 'SELECT client_json, division FROM documents WHERE id = :id', [ 'id' => $frozen['id'] ] );
$movedBack = dpAnswer( $web, 'crm-clients/save', [ 'id' => $ada['id'], 'division' => 'qzone' ] );

check( 'the division of a finalised document is its own: it stays where the division of its client is changed, and is not read from the copy of the client the document froze', $moved === '200 -' && $movedBack === '200 -' && ( json_decode( (string) $frozenRow['client_json'], true )['division'] ?? 'qzone' ) === 'qzone' && ( $frozen['division'] ?? '' ) === 'qztwo' && $frozenRow['division'] === 'qztwo' && Documents::get( $web, (int) $frozen['id'] )['division'] === 'qztwo' && $listed()[(int) $frozen['id']] === 'qztwo' );

// --- A draft that is changed -----------------------------------------------------------------------------------------------------

$draft = $byClient[1]['document'];
$changed = $save( [ 'id' => $draft['id'], 'division' => 'qztwo' ] );
$cleared = $save( [ 'id' => $draft['id'], 'division' => '' ] );
$refused = $save( [ 'id' => $draft['id'], 'division' => 'qznone' ] );
$stored = Documents::get( $web, (int) $draft['id'] )['division'];

check( 'the division of a draft is changed freely: to another, to none; one no division has is refused and the draft keeps what it had', dvOf( $changed ) === 'qztwo' && dvOf( $cleared ) === '' && dpCode( $refused ) === '400 crm_documents_format' && $stored === '' );

$other = $save( [ 'id' => $draft['id'], 'notes' => 'a note' ] );

check( 'a change that names no division leaves the division of the draft as it is', dvOf( $other ) === '' && Documents::get( $web, (int) $draft['id'] )['notes'] === 'a note' );

// The default is followed where the draft stood on it
$moves = $save( $draftOf( (int) $ada['id'] ) );
$toCem = $save( [ 'id' => $moves[1]['document']['id'], 'client_id' => $cem['id'] ] );
$toBea = $save( [ 'id' => $moves[1]['document']['id'], 'client_id' => $bea['id'] ] );
$toProject = $save( [ 'id' => $moves[1]['document']['id'], 'client_id' => $ada['id'], 'project' => (string) $adaTwoProject['id'] ] );
$noProject = $save( [ 'id' => $moves[1]['document']['id'], 'project' => '' ] );

check( 'a draft that moves to another client takes the default of that client where it held the default of the old one - and none where the new client has none', dvOf( $moves ) === 'qzone' && dvOf( $toCem ) === 'qztwo' && dvOf( $toBea ) === '' );
check( 'a draft that moves to another project takes the division of that project, and back to none it takes the default of its client', dvOf( $toProject ) === 'qztwo' && dvOf( $noProject ) === 'qzone' );

$toBeaFrom = $save( $draftOf( (int) $ada['id'], [ 'division' => 'qztwo' ] ) );
$toProjectFrom = $save( $draftOf( (int) $ada['id'], [ 'division' => 'qztwo' ] ) );
$stays = [ dvOf( $save( [ 'id' => $toBeaFrom[1]['document']['id'], 'client_id' => $bea['id'] ] ) ), dvOf( $save( [ 'id' => $toProjectFrom[1]['document']['id'], 'project' => (string) $adaProject['id'] ] ) ) ];
$named = $save( [ 'id' => $toBeaFrom[1]['document']['id'], 'client_id' => $cem['id'], 'project' => '', 'division' => 'qzone' ] );

check( 'a draft whose division is not the default it was made with keeps it where it moves, to a client that has none and to a project of another division; a division that is named with the move is the one it gets', $stays === [ 'qztwo', 'qztwo' ] && dvOf( $named ) === 'qzone' );

// The project of a draft is moved by the step of the project too
$stepDraft = $save( $draftOf( (int) $ada['id'] ) );
$stepId = (int) $stepDraft[1]['document']['id'];
dpPost( $web, 'crm-documents/project', [ 'id' => $stepId, 'project' => (string) $adaTwoProject['id'] ] );
$afterStep = Documents::get( $web, $stepId )['division'];
$chosenStep = $save( $draftOf( (int) $ada['id'], [ 'division' => '' ] ) );
dpPost( $web, 'crm-documents/project', [ 'id' => $chosenStep[1]['document']['id'], 'project' => (string) $adaTwoProject['id'] ] );

check( 'the step that moves the project of a draft moves the division with it where the draft held the default, and leaves a division that was chosen', $afterStep === 'qztwo' && Documents::get( $web, (int) $chosenStep[1]['document']['id'] )['division'] === '' );

// --- A division whose element is gone ------------------------------------------------------------------------------------------

$ghost = $save( $draftOf( (int) $ada['id'], [ 'division' => 'qzlost' ] ) );
$ghostId = (int) $ghost[1]['document']['id'];
$ghostFinal = dpFinal( $web, 'invoice', (int) $ada['id'], [ 'division' => 'qzlost' ] );
$ghostProject = dpProject( $web, (int) $cem['id'], 'Ghost project' );
Projects::setDivision( $web, (string) $ghostProject['id'], 'qzlost' );
$ghostDefault = dpClient( $web, [ 'name' => 'Ghost Default', 'division' => 'qzlost' ] );
dvOrphan( $web, 'qzlost' );
Db::exec( $web, 'UPDATE clients SET division = \'qzlost\' WHERE id = :id', [ 'id' => $ghostDefault['id'] ] );

check( 'the element of a division is gone and the documents, the project and the client keep the key', Divisions::known( $web, 'qzlost' ) === false && Documents::get( $web, $ghostId )['division'] === 'qzlost' && Projects::state( $web, (string) $ghostProject['id'] )['division'] === 'qzlost' );

$notes = $save( [ 'id' => $ghostId, 'notes' => 'the key stays' ] );
$twice = $save( [ 'id' => $ghostId, 'division' => 'qzlost' ] );
$strange = $save( [ 'id' => $ghostId, 'division' => 'qzother' ] );
$listedGhost = $listed( [ 'division' => 'qzlost' ] );

check( 'a draft that holds a key no division has is saved with it a second time, whatever else the request changes, and when the request sends the same key; another key that no division has is refused', dvOf( $notes ) === 'qzlost' && dvOf( $twice ) === 'qzlost' && dpCode( $strange ) === '400 crm_documents_format' && Documents::get( $web, $ghostId )['division'] === 'qzlost' );
check( 'the key is shown as it is: the list has it on the row, and the filter of that key finds exactly those documents', array_keys( $listedGhost ) === [ $ghostId, (int) $ghostFinal['id'] ] || array_keys( $listedGhost ) === [ (int) $ghostFinal['id'], $ghostId ] );

$clearedGhost = $save( [ 'id' => $ghostId, 'division' => '' ] );

check( 'a key whose division is gone is made none only where the request says none', dvOf( $clearedGhost ) === '' );

$followGhost = $save( $draftOf( (int) $cem['id'] ) );
$followId = (int) $followGhost[1]['document']['id'];
$toGhost = $save( [ 'id' => $followId, 'project' => (string) $ghostProject['id'] ] );
$fromGhost = $save( [ 'id' => $followId, 'project' => '' ] );
$byGhostClient = $save( $draftOf( (int) $ghostDefault['id'] ) );

check( 'a draft that moves to a project whose division has no element takes the key of the project, never none, and one that is made for a client whose default has no element takes it too', dvOf( $followGhost ) === 'qztwo' && dvOf( $toGhost ) === 'qzlost' && dvOf( $fromGhost ) === 'qztwo' && dvOf( $byGhostClient ) === 'qzlost' );

// --- The credit note, the invoice from an offer, the copy -------------------------------------------------------------------------

$invoice = dpFinal( $web, 'invoice', (int) $ada['id'], [ 'division' => 'qztwo' ] );
$credit = dpBody( $web, 'crm-documents/credit', [ 'id' => $invoice['id'] ] );
$creditId = (int) ( $credit['document']['id'] ?? 0 );

check( 'the credit note of an invoice holds the division of the invoice: not the default of its client, which is the first division', ( $credit['document']['division'] ?? '#' ) === 'qztwo' && $invoice['division'] === 'qztwo' );

// A row that is not the invoice's: the next write of the credit note puts it right, whatever the request says
Db::exec( $web, 'UPDATE documents SET division = \'qzone\' WHERE id = :id', [ 'id' => $creditId ] );
$creditSaved = $save( [ 'id' => $creditId, 'notes' => 'credit note', 'template_key' => 'credit-note' ] );
$creditOther = $save( [ 'id' => $creditId, 'division' => 'qzone' ] );
$creditNone = $save( [ 'id' => $creditId, 'division' => '' ] );
$creditSame = $save( [ 'id' => $creditId, 'division' => 'qztwo' ] );

check( 'a credit note holds the division of its invoice, enforced: a write that names no division, and one that names another, are answered with the division of the invoice or refused, and nothing is written but the division of the invoice', dvOf( $creditSaved ) === 'qztwo'
	&& dpCode( $creditOther ) === '400 crm_documents_format' && dpCode( $creditNone ) === '400 crm_documents_format' && dvOf( $creditSame ) === 'qztwo' && Documents::get( $web, $creditId )['division'] === 'qztwo' );

$creditFinal = dpBody( $web, 'crm-documents/finalise', [ 'id' => $creditId ] );

check( 'and the credit note finalised holds it', ( $creditFinal['document']['division'] ?? '#' ) === 'qztwo' );

$ghostCredit = dpBody( $web, 'crm-documents/credit', [ 'id' => $ghostFinal['id'] ] );

check( 'the credit note of an invoice whose division has no element holds the key', ( $ghostCredit['document']['division'] ?? '#' ) === 'qzlost' );

$offerOne = dpFinal( $web, 'offer', (int) $ada['id'], [ 'division' => 'qztwo' ] );
$offerNone = dpFinal( $web, 'offer', (int) $ada['id'], [ 'division' => '' ] );
$offerProject = dpFinal( $web, 'offer', (int) $ada['id'], [ 'project' => (string) $adaTwoProject['id'], 'division' => 'qzone' ] );
$fromOne = dpBody( $web, 'crm-documents/from-offer', [ 'id' => $offerOne['id'] ] );
$fromNone = dpBody( $web, 'crm-documents/from-offer', [ 'id' => $offerNone['id'] ] );
$fromProject = dpBody( $web, 'crm-documents/from-offer', [ 'id' => $offerProject['id'] ] );

check( 'the invoice made from an offer holds the division of the offer: its own, whatever the default of the client and the division of the project are - also none', ( $fromOne['document']['division'] ?? '#' ) === 'qztwo' && ( $fromNone['document']['division'] ?? '#' ) === '' && ( $fromProject['document']['division'] ?? '#' ) === 'qzone' );

$copyOne = dpBody( $web, 'crm-documents/copy', [ 'id' => $invoice['id'] ] );
$copyNone = dpBody( $web, 'crm-documents/copy', [ 'id' => $offerNone['id'] ] );
$copyPlain = dpFinal( $web, 'information', (int) $ada['id'], [ 'division' => 'qztwo' ] );
$copyPlainDraft = dpBody( $web, 'crm-documents/copy', [ 'id' => $copyPlain['id'] ] );
$copyDefault = dpFinal( $web, 'invoice', (int) $ada['id'], [ 'project' => (string) $adaBareProject['id'] ] );
$copyDefaultDraft = dpBody( $web, 'crm-documents/copy', [ 'id' => $copyDefault['id'] ] );

check( 'the copy of a document holds its division: the first copied with its own, one without any stays without, also a document without lines, and the default of the client does not come in', ( $copyOne['document']['division'] ?? '#' ) === 'qztwo' && ( $copyNone['document']['division'] ?? '#' ) === '' && ( $copyPlainDraft['document']['division'] ?? '#' ) === 'qztwo'
	&& ( $copyDefaultDraft['document']['division'] ?? '#' ) === '' );

$offerGhost = dpFinal( $web, 'offer', (int) $ada['id'], [ 'division' => 'qztwo' ] );
Db::exec( $web, 'UPDATE documents SET division = \'qzlost\' WHERE id = :id', [ 'id' => $offerGhost['id'] ] );
$fromGhost = dpBody( $web, 'crm-documents/from-offer', [ 'id' => $offerGhost['id'] ] );
$copyGhost = dpBody( $web, 'crm-documents/copy', [ 'id' => $ghostFinal['id'] ] );
$creditGhostSaved = $save( [ 'id' => (int) ( $ghostCredit['document']['id'] ?? 0 ), 'notes' => 'ghost credit', 'template_key' => 'credit-note', 'division' => 'qzlost' ] );
$creditGhostFinal = dpBody( $web, 'crm-documents/finalise', [ 'id' => (int) ( $ghostCredit['document']['id'] ?? 0 ) ] );
$copyGhostSaved = $save( [ 'id' => (int) ( $copyGhost['document']['id'] ?? 0 ), 'notes' => 'ghost copy', 'division' => 'qzlost' ] );

check( 'the key of the source is always taken where a division is inherited, also where no division has it: the invoice from an offer, the copy and the credit note of an invoice (which is saved with the key and finalised) hold it, none is refused and none is made none',
	( $fromGhost['document']['division'] ?? '#' ) === 'qzlost' && ( $copyGhost['document']['division'] ?? '#' ) === 'qzlost' && dvOf( $creditGhostSaved ) === 'qzlost' && ( $creditGhostFinal['document']['division'] ?? '#' ) === 'qzlost' && dvOf( $copyGhostSaved ) === 'qzlost' );

// A key that is stored and sent as it is stays valid for a draft, one that no division has and the draft does not hold does not
Db::exec( $web, 'UPDATE documents SET division = \'qzlost\' WHERE id = :id', [ 'id' => $ghostId ] );
$ghostSame = $save( [ 'id' => $ghostId, 'division' => 'qzlost', 'notes' => 'same key' ] );
$ghostOther = $save( [ 'id' => $ghostId, 'division' => 'qznone' ] );

check( 'a division the draft holds is never refused where the request names it as it is, and another key no division has is', dvOf( $ghostSame ) === 'qzlost' && dpCode( $ghostOther ) === '400 crm_documents_format' );

// The division of a project is the division of a document in it, none included
$bareDraft = $save( $draftOf( (int) $ada['id'], [ 'project' => (string) $adaBareProject['id'] ] ) );
$moveBare = $save( $draftOf( (int) $ada['id'] ) );
$toBare = $save( [ 'id' => $moveBare[1]['document']['id'], 'project' => (string) $adaBareProject['id'] ] );
$stepBare = $save( $draftOf( (int) $ada['id'] ) );
dpPost( $web, 'crm-documents/project', [ 'id' => $stepBare[1]['document']['id'], 'project' => (string) $adaBareProject['id'] ] );

check( 'a document in a project that has no division holds none, though its client has a default: where it is made, where a draft moves into the project and where the step moves it', dvOf( $bareDraft ) === '' && dvOf( $toBare ) === '' && Documents::get( $web, (int) $stepBare[1]['document']['id'] )['division'] === '' );

// --- The template a new draft starts with -------------------------------------------------------------------------------------------

$firm = (int) dpClient( $web, [ 'name' => 'Template Client' ] )['id'];
dpDraft( $web, 'invoice', $firm, [ 'template_key' => 'credit-note', 'division' => 'qzone' ] );
dpDraft( $web, 'invoice', $firm, [ 'template_key' => 'invoice', 'division' => 'qztwo' ] );
dpDraft( $web, 'invoice', $firm, [ 'template_key' => 'invoice', 'division' => '' ] );

check( 'the template a draft starts with is the one of the newest document of the same division, then the one of the newest document: the first division has the older template, none and the second the newest, and a division no document of the client has the newest',
	Documents::template( $web, 'invoice', $firm ) === 'invoice' && Documents::template( $web, 'invoice', $firm, 'qzone' ) === 'credit-note' && Documents::template( $web, 'invoice', $firm, 'qztwo' ) === 'invoice' && Documents::template( $web, 'invoice', $firm, '' ) === 'invoice'
	&& Documents::template( $web, 'invoice', $firm, 'qzlost' ) === 'invoice' );

// --- The filter of the list ---------------------------------------------------------------------------------------------------------

$byOne = $listed( [ 'division' => 'qzone' ] );
$byTwo = $listed( [ 'division' => 'qztwo' ] );
$byNone = $listed( [ 'division' => '' ] );
$all = $listed();
$beside = $listed( [ 'division' => 'qztwo', 'client' => (string) $ada['id'] ] );

check( 'the filter of the list is exactly one division: a key is the documents that hold it, the empty text those without one, and no filter is all of them; together with another filter both hold',
	count( $all ) === $count() && array_values( array_unique( $byOne ) ) === [ 'qzone' ] && array_values( array_unique( $byTwo ) ) === [ 'qztwo' ] && array_values( array_unique( $byNone ) ) === [ '' ] && count( $byOne ) + count( $byTwo ) + count( $byNone ) + count( $listed( [ 'division' => 'qzlost' ] ) ) === count( $all )
	&& $byOne !== [] && $byTwo !== [] && $byNone !== [] && array_diff_key( $beside, $byTwo ) === [] && $beside !== [] && count( $beside ) < count( $byTwo ) );

foreach( [ 'a list' => [ 'qzone' ], 'a key no one has' => 'qznone', 'a number' => 5 ] as $what => $value ) {
	$answer = dpPost( $web, 'crm-documents/list', [ 'division' => $value ] );
	$bodies[$what] = $answer[0] === 200 ? count( (array) ( $answer[1]['documents'] ?? [] ) ) : dpCode( $answer );
}

check( 'a filter that is no text is the 400 at division and never all the documents; a key that nobody holds is the empty list', $bodies['a list'] === '400 crm_documents_format' && $bodies['a number'] === '400 crm_documents_format' && $bodies['a key no one has'] === 0
	&& dpCode( dpPost( $web, 'crm-documents/list', [ 'division' => null ] ) ) === '400 crm_documents_format' && ( dpPost( $web, 'crm-documents/list', [ 'division' => 'Qz' ] )[1]['field'] ?? '' ) === 'division' );
check( 'the model answers a filter that is no text with no document, and no entry with all', Documents::list( $web, [ 'division' => null ] ) === [] && Documents::list( $web, [ 'division' => [ '' ] ] ) === [] && count( Documents::list( $web, [] ) ) === $count() );

// --- The hook that holds a division ------------------------------------------------------------------------------------------------

dvMake( $web, 'qzfree', 40 );
dvMake( $web, 'qzheld', 50 );
$free = dpAnswer( $web, 'elements/delete', [ 'type' => 'crm-divisions', 'uri' => 'qzfree', 'locale' => 'de_DE' ] );
dpFinal( $web, 'invoice', (int) $bea['id'], [ 'division' => 'qzheld' ] );
dpDraft( $web, 'offer', (int) $bea['id'], [ 'division' => 'qzheld' ] );
$held = dpPost( $web, 'elements/delete', [ 'type' => 'crm-divisions', 'uri' => 'qzheld', 'locale' => 'de_DE' ] );
$entry = array_values( array_filter( Divisions::holds( $web, 'qzheld' ), static fn( array $hold ): bool => $hold['key'] === 'crm-documents' ) )[0] ?? [];

check( 'a division that no document holds is deleted', $free === '200 -' && Divisions::known( $web, 'qzfree' ) === false );
check( 'a division that documents hold - in every state - is not deleted: the 409 with the number of the documents among the entries of the packages, and the entry of the package is the one that was asked', dpCode( $held ) === '409 crm_division_used' && ( $held[1]['params'] ?? [] ) === [ 0, 0, 0, 2 ] && Divisions::known( $web, 'qzheld' ) === true
	&& ( $entry['count'] ?? 0 ) === 2 && ( $entry['why'] ?? '' ) !== '' && ( $entry['names'] ?? '' ) !== '' && str_starts_with( (string) ( $entry['why'] ?? '' ), 'division-hold' ) === false && Divisions::holds( $web, 'qzone' ) !== [] );
check( 'a division is held by a document that holds the division of a client alone too: the hook counts the documents and nothing else, and for no division it adds nothing', count( Divisions::holds( $web, 'qznone' ) ) === 0 && count( Divisions::holds( $web, '' ) ) === 0 );

// A package that is off does not answer, and that is no hold (the key stays on the documents and is shown as it is)
\Nino\Features::deactivate( $project, 'crm-documents' );
$off = dpRequest( $where );
dpSignIn( $off, 'admin@example.org' );
$offHolds = Divisions::holds( $off, 'qzheld' );
$offDelete = dpAnswer( $off, 'elements/delete', [ 'type' => 'crm-divisions', 'uri' => 'qzheld', 'locale' => 'de_DE' ] );
\Nino\Features::activate( $project, 'crm-documents' );
$web = dpRequest( $where );
dpSignIn( $web, 'admin@example.org' );

check( 'with the package switched off the division is not held by it: no entry, the deletion is allowed, and the documents keep the key for the package that comes back', $offHolds === [] && $offDelete === '200 -' && Db::row( $web, 'SELECT COUNT(*) AS n FROM documents WHERE division = \'qzheld\'' )['n'] === 2 && Documents::list( $web, [ 'division' => 'qzheld' ] ) !== [] );

// --- The documents of the portal part ---------------------------------------------------------------------------------------------------

echo "The portal\n";

[ $portalProject, $portalWhere ] = dpWorld( 'dv-portal', [ 'basis', 'members', 'crm', 'pdf', 'crm-documents', 'crm-portal' ] );
$portal = dpRequest( $portalWhere );
dpSignIn( $portal, 'admin@example.org' );
ninoWarnings();
dpSetupSeller( $portal );

foreach( [ 'qzone' => 10, 'qztwo' => 20 ] as $key => $order )
	dvMake( $portal, $key, $order );

$firmOne = dpClient( $portal, [ 'name' => 'Grace Hopper', 'company' => 'Firm GmbH', 'business' => true, 'vat_id' => 'DE999999999', 'email' => 'grace@example.org', 'buyer_reference' => '991-12345-67', 'division' => 'qzone' ] );
$firmProject = dpProject( $portal, (int) $firmOne['id'], 'Firm project' );
$mails = [];
dpTransport( $portal, $mails );
$member = dpMember( $portal, $mails, 'ann', dpGroup( $firmOne ) );
dpSignIn( $portal, 'admin@example.org' );
\Nino\Modules\CrmPortal\Accounts::link( $portal, (int) $firmOne['id'], $member['id'] );
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$memberOf = [ 'id' => $member['id'], 'email' => $member['email'], 'name' => $member['name'] ];

$unit = [ 'title' => 'Mix', 'qty' => '1', 'price' => '100,00', 'unit_code' => 'HUR', 'unit' => 'h' ];
$shownInvoice = dpFinal( $portal, 'invoice', (int) $firmOne['id'], [ 'lines' => [ $unit ], 'project' => (string) $firmProject['id'] ] );
$shownOffer = dpFinal( $portal, 'offer', (int) $firmOne['id'], [ 'lines' => [ $unit ], 'project' => (string) $firmProject['id'], 'division' => 'qztwo' ] );
$ordered = dpFinal( $portal, 'offer', (int) $firmOne['id'], [ 'lines' => [ $unit ], 'division' => 'qztwo', 'title' => 'The order' ] );

check( 'the world of the portal has an invoice of the first division with its PDF and its electronic invoice, and two offers of the second', ( $shownInvoice['division'] ?? '' ) === 'qzone' && ( $shownInvoice['xml_path'] ?? '' ) !== '' && ( $shownInvoice['pdf_path'] ?? '' ) !== '' && ( $shownOffer['division'] ?? '' ) === 'qztwo' && $member['signed'] === true );

foreach( [ $shownInvoice, $shownOffer, $ordered ] as $one )
	dpAnswer( $portal, 'crm-documents/release', [ 'id' => $one['id'] ] );

dpAnswer( $portal, 'crm-documents/release', [ 'id' => $shownInvoice['id'], 'mail' => true, 'note' => 'Here is the invoice' ] );
$GLOBALS['dpMails'] = [];
[ $status, , $html ] = dpPage( $portalWhere, $portal, 'ann', '/portal/documents' );
[ , , $htmlEn ] = dpPage( $portalWhere, $portal, 'ann', '/portal/documents', 'GET', [], [ 'locale' => 'en_US' ] );
[ , , $htmlOne ] = dpPage( $portalWhere, $portal, 'ann', '/portal/documents?document='. $shownInvoice['id'] );
$mailed = json_encode( (array) $GLOBALS['dpMails'] ) ?: '';
$pdfText = dvPdfText( \Nino\Filesystem::path( $portal, (string) $shownInvoice['pdf_path'] ) );
$xmlText = (string) file_get_contents( \Nino\Filesystem::path( $portal, (string) $shownInvoice['xml_path'] ) );
$tokens = json_encode( \Nino\Modules\CrmDocuments\Render::data( $portal, Documents::get( $portal, (int) $shownInvoice['id'] ), Documents::get( $portal, (int) $shownInvoice['id'] )['lines'], Documents::get( $portal, (int) $shownInvoice['id'] )['client_frozen'] ) ) ?: '';
$said = static fn( string $text ): bool => str_contains( $text, 'qzone' ) === true || str_contains( $text, 'Qz qzone' ) === true || str_contains( $text, 'qztwo' ) === true || str_contains( $text, 'division' ) === true;

check( 'the page of the customer lists the released documents and says nothing of a division: neither a key nor a title nor the word, in either language and on the page of one document', $status === 200 && str_contains( (string) $html, 'data-document="'. $shownInvoice['id']. '"' ) && $said( (string) $html ) === false && $said( (string) $htmlEn ) === false && $said( (string) $htmlOne ) === false );
check( 'the mail of the release, the text the PDF sets, the electronic invoice and what the template of the PDF is given say nothing of a division', $mailed !== '' && count( (array) $GLOBALS['dpMails'] ) >= 1 && $said( $mailed ) === false && strlen( $pdfText ) > 100 && $said( $pdfText ) === false && str_contains( $xmlText, 'Firm GmbH' ) === true && $said( $xmlText ) === false && $said( $tokens ) === false );

// The order of an offer makes no document, and the division of the offer stays
$countBefore = (int) Db::row( $portal, 'SELECT COUNT(*) AS n FROM documents' )['n'];
$orderedNow = Orders::order( $portal, $firmOne, $memberOf, (int) $ordered['id'], 'Sentence', [], [], [ 'ip' => '127.0.0.1', 'agent' => 'Suite/1.0' ] );
$orderedRow = Documents::get( $portal, (int) $ordered['id'] );

check( 'the order of an offer in the portal accepts it and makes no document: the division of the offer stays, and no other document is made', is_array( $orderedNow ) === true && $orderedRow['state'] === 'accepted' && $orderedRow['division'] === 'qztwo' && (int) Db::row( $portal, 'SELECT COUNT(*) AS n FROM documents' )['n'] === $countBefore );

$fromOrdered = dpBody( $portal, 'crm-documents/from-offer', [ 'id' => $ordered['id'] ] );

check( 'the invoice made of an offer that was ordered in the portal holds the division of the offer', ( $fromOrdered['document']['division'] ?? '#' ) === 'qztwo' && ninoWarnings() === [] );

// --- What a request of the surface cannot say, and what the step of the project does not move -------------------------------------

// A key the request lists as one to keep is no key to keep: the surface says it, and the draft is refused as with any key no division has
$before = $count();
$sneak = dpPost( $web, 'crm-documents/save', $draftOf( (int) $ada['id'], [ 'division' => 'qzsneak', 'division_keeps' => [ 'qzsneak' ] ] ) );
$sneakDraft = $save( $draftOf( (int) $ada['id'] ) );
$sneakChange = dpPost( $web, 'crm-documents/save', [ 'id' => $sneakDraft[1]['document']['id'], 'division' => 'qzsneak', 'division_keeps' => [ 'qzsneak' ] ] );

check( 'a key no division has is refused with the list of keys to keep beside it too, where a draft is made and where one is changed: the wrong format at division, nothing is made and the draft keeps its division',
	dpCode( $sneak ) === '400 crm_documents_format' && dpCode( $sneakChange ) === '400 crm_documents_format' && $count() === $before + 1 && Documents::get( $web, (int) $sneakDraft[1]['document']['id'] )['division'] === 'qzone' );

// The division of a fixed invoice is not moved by the step of the project
$stepFixed = dpFinal( $web, 'invoice', (int) $ada['id'], [ 'project' => (string) $adaProject['id'] ] );
$stepFixedAnswer = dpPost( $web, 'crm-documents/project', [ 'id' => $stepFixed['id'], 'project' => (string) $adaTwoProject['id'] ] );
$stepFixedRow = Documents::get( $web, (int) $stepFixed['id'] );

check( 'a fixed invoice moved from a project of the first division to a project of the second keeps the first: the project is moved, the division is not',
	$stepFixed['division'] === 'qzone' && $stepFixedAnswer[0] === 200 && $stepFixedRow['project'] === (string) $adaTwoProject['id'] && $stepFixedRow['division'] === 'qzone' );

// ... and neither is the division of a credit note, a draft that does not follow the default
$creditStepInvoice = dpFinal( $web, 'invoice', (int) $ada['id'], [ 'project' => (string) $adaProject['id'] ] );
$creditStep = dpBody( $web, 'crm-documents/credit', [ 'id' => $creditStepInvoice['id'] ] );
$creditStepId = (int) ( $creditStep['document']['id'] ?? 0 );
dpPost( $web, 'crm-documents/project', [ 'id' => $creditStepId, 'project' => (string) $adaTwoProject['id'] ] );
$creditAtTwo = Documents::get( $web, $creditStepId );
dpPost( $web, 'crm-documents/project', [ 'id' => $creditStepId, 'project' => '' ] );
$creditAtNone = Documents::get( $web, $creditStepId );

check( 'the draft of a credit note moved by the step to a project of the second division, and to none, holds the division of its invoice',
	$creditStepInvoice['division'] === 'qzone' && $creditAtTwo['category'] === 'credit' && $creditAtTwo['project'] === (string) $adaTwoProject['id'] && $creditAtTwo['division'] === 'qzone' && $creditAtNone['project'] === '' && $creditAtNone['division'] === 'qzone' );

ninoDone( $web );

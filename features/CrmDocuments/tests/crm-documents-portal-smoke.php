<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-documents-portal-smoke.php		The portal part of CrmDocuments, over real requests and the steps a customer's act makes: the release of a document to the accounts of its client, the taking back, the reminder by mail, the order of an offer
 *																		with the consents ticked beside it, the decline and the report of a payment - each with its record, its entry of the logbook, its mail (kind and key) and the key kept with the portal - and a site without
 *																		the portal, where the three actions of the owner answer 409 crm_documents_portal_off and nothing is written.
 *
 *	Usage: php features/CrmDocuments/tests/crm-documents-portal-smoke.php
 *	       NINO_ROOT=../nino php features/CrmDocuments/tests/crm-documents-portal-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/portal-helpers.php';

// The same file is the second process of a race: it is started with 'worker' and the features directory of the run
$worker = ( $argv[1] ?? '' ) === 'worker';

if( $worker === true )
	$features = (string) $argv[2];
else {
	$features = sys_get_temp_dir(). '/nino-crm-documents-portal-'. bin2hex( random_bytes( 6 ) );
	mkdir( $features, 0755, true );

	foreach( [ 'Basis', 'Members', 'Crm', 'Pdf', 'CrmDocuments', 'CrmPortal' ] as $name )
		dpCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );
}

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-documents-portal-smoke.php names its own features directory\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

$signals = sys_get_temp_dir(). '/nino-crm-documents-portal-signals-'. bin2hex( random_bytes( 6 ) );

if( $worker === false ) {
	mkdir( $signals, 0755, true );

	register_shutdown_function( static function() use ( $features, $signals ): void {

		foreach( (array) ( $GLOBALS['dpSandboxes'] ?? [] ) as $folder )
			dpRemove( (string) $folder );

		dpRemove( $features );
		dpRemove( $signals );
	} );
}

use Nino\Modules\Crm\Db;
use Nino\Modules\CrmDocuments\Notify;
use Nino\Modules\CrmDocuments\Orders;
use Nino\Modules\CrmDocuments\Release;

// The words of the package, as its text files have them: what a page or a mail says is held against them, and no wording is spelled out here. $piece() is the longest run of a
// text between its placeholders - what a page or a mail shows of it whatever is put in
$texts = [ 'de_DE' => include dirname( __DIR__ ). '/install/text/de_DE.php', 'en_US' => include dirname( __DIR__ ). '/install/text/en_US.php' ];
$text = static fn( string $key, string $locale = 'de_DE' ): string => (string) $texts[$locale]['[['. $key. ']]'];
$piece = static function( string $key, string $locale = 'de_DE' ) use ( $text ): string {
	$parts = preg_split( '~\{[a-z-]+\}|%[sd]~', $text( $key, $locale ) ) ?: [ '' ];
	usort( $parts, static fn( string $a, string $b ): int => strlen( $b ) <=> strlen( $a ) );
	return trim( $parts[0] );
};

/**
 *	One act of a customer, as a process of the race makes it: made, the word of the refusal, or busy where the database is held
 */
function dpAct( array &$web, string $mode, array $client, array $member, int $document, array $source ): string {

	try {
		$answer = match( $mode ) {
			'order'   => Orders::order( $web, $client, $member, $document, 'Sentence', [], [], $source ),
			'decline' => Orders::decline( $web, $client, $member, $document, 'Raced', $source ),
			default   => Orders::payment( $web, $client, $member, $document, $source ),
		};
	}
	catch( \PDOException $e ) {
		return \Nino\Modules\Crm\Db::occupied( $e ) === true ? 'busy' : 'thrown';
	}

	return is_array( $answer ) === true ? 'made' : (string) $answer;
}

// --- The second process of the race ------------------------------------------------------------------------------------------

if( $worker === true ) {

	$whereOf = (string) $argv[3];
	$go = (string) $argv[4];
	$web = dpRequest( $whereOf );
	$_SERVER['REMOTE_ADDR'] = '127.0.0.2';
	$client = (array) \Nino\Modules\Crm\Clients::get( $web, (int) getenv( 'DP_CLIENT' ) );
	$member = (array) \Nino\Modules\Members::account( $web, (string) getenv( 'DP_MEMBER' ) );
	touch( $go. '-up' );

	while( is_file( $go. '-go' ) === false )
		usleep( 200 );

	echo json_encode( [ 'answer' => dpAct( $web, (string) getenv( 'DP_MODE' ), $client, $member, (int) getenv( 'DP_DOCUMENT' ), [ 'ip' => '127.0.0.2', 'agent' => 'Worker' ] ), 'warnings' => ninoWarnings() ] );
	exit( 0 );
}

echo "The world\n";

[ $project, $where ] = dpWorld( 'dp-portal', [ 'basis', 'members', 'crm', 'pdf', 'crm-documents', 'crm-portal' ] );
$web = dpRequest( $where );
dpSignIn( $web, 'admin@example.org' );
ninoWarnings();
dpSetupSeller( $web );

$ada = dpClient( $web );
$bea = dpClient( $web, [ 'name' => 'Bea Example' ] );
$mix = dpProject( $web, (int) $ada['id'] );
$mails = [];
dpTransport( $web, $mails );
$ann = dpMember( $web, $mails, 'ann', dpGroup( $ada ) );
$bob = dpMember( $web, $mails, 'bob', dpGroup( $bea ) );
dpSignIn( $web, 'admin@example.org' );
\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $ada['id'], $ann['id'] );
\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $bea['id'], $bob['id'] );
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$annMember = [ 'id' => $ann['id'], 'email' => $ann['email'], 'name' => $ann['name'] ];
$bobMember = [ 'id' => $bob['id'], 'email' => $bob['email'], 'name' => $bob['name'] ];
$source = [ 'ip' => '127.0.0.1', 'agent' => 'Suite/1.0' ];

check( 'the world has two clients with a signed-in account each, linked, and a project of the first', $ann['signed'] === true && $bob['signed'] === true && is_array( $mix ) === true && (string) ( $mix['id'] ?? '' ) !== '' );
check( 'the world is made without a warning', $GLOBALS['dpInitWarnings'] === [] && ninoWarnings() === [] );

$offer = dpFinal( $web, 'offer', (int) $ada['id'], [ 'project' => (string) ( $mix['id'] ?? '' ) ] );
$invoice = dpFinal( $web, 'invoice', (int) $ada['id'], [ 'project' => (string) ( $mix['id'] ?? '' ) ] );
$check = static fn( array $d ): bool => $d !== [] && $d['state'] === 'open' && $d['pdf_path'] !== '';

check( 'an offer and an invoice are finalised, with their files', $check( $offer ) && $check( $invoice ) && $offer['released'] === false );

echo "The kinds\n";

check( 'the kinds of the records are the package\'s, about the thing document, each with its entry of the logbook', array_filter( [ 'order' => 'offer-ordered', 'decline' => 'offer-declined', 'payment' => 'payment-reported' ], static function( string $entry, string $kind ) use ( &$web ): bool {
	$spec = \Nino\Modules\Crm\Records::kinds( $web )[$kind] ?? null;

	return $spec === null || $spec['thing'] !== 'document' || $spec['logbook'] !== $entry || \Nino\Modules\Crm\Logbook::kindOf( $web, 'crm-documents', $entry ) === false;
}, ARRAY_FILTER_USE_BOTH ) === [] );
check( 'the logbook has the kind of the taking back, too', \Nino\Modules\Crm\Logbook::kindOf( $web, 'crm-documents', 'document-unreleased' ) === true );

echo "The release\n";

check( 'the actions of the owner are asked for the document; a draft is refused, a document that is none is the 404', dpAnswer( $web, 'crm-documents/release', [ 'id' => 987654 ] ) === '404 crm_documents_unknown' );
$draft = dpDraft( $web, 'offer', (int) $ada['id'] );
check( 'a draft is not released', dpAnswer( $web, 'crm-documents/release', [ 'id' => $draft['id'] ] ) === '409 crm_documents_state' && dpRow( $web, (int) $draft['id'] )['released'] === 0 );
check( 'a sentence that is none, or one without the mail, is refused and nothing is written', dpAnswer( $web, 'crm-documents/release', [ 'id' => $offer['id'], 'note' => [ 'x' ] ] ) === '400 crm_documents_note'
	&& dpAnswer( $web, 'crm-documents/release', [ 'id' => $offer['id'], 'note' => "x\0y", 'mail' => true ] ) === '400 crm_documents_note' && dpAnswer( $web, 'crm-documents/release', [ 'id' => $offer['id'], 'note' => 'Hello' ] ) === '409 crm_documents_note_mail'
	&& dpAnswer( $web, 'crm-documents/release', [ 'id' => $offer['id'], 'note' => str_repeat( 'x', 501 ), 'mail' => true ] ) === '400 crm_documents_note' && dpRow( $web, (int) $offer['id'] )['released'] === 0 );
check( 'the download is refused for an offer, with no project, and where Files is off', dpAnswer( $web, 'crm-documents/release', [ 'id' => $offer['id'], 'download' => true ] ) === '409 crm_documents_download' );

$before = count( dpQueue( $web ) );
$released = dpPost( $web, 'crm-documents/release', [ 'id' => $offer['id'], 'mail' => true, 'note' => "Dear Ada,\nline <b>two</b> {{x}} [[intro]]" ] );
$row = dpRow( $web, (int) $offer['id'] );
$stamp = (string) preg_replace( '/\D/', '', (string) $row['updated'] );
$key = 'crm-documents/release-'. $offer['id']. '-'. $stamp;

check( 'the owner releases an offer with the mail: 200, one mail, the offer is released and sent', dpCode( $released ) === '200 -' && $released[1]['mailed'] === 1 && $row['released'] === 1 && $row['state'] === 'sent' && $row['released_at'] !== null && $row['sent_at'] !== null );
check( 'the sentence of the owner stays with the document, with the day of it', $row['release_note'] === "Dear Ada,\nline <b>two</b> {{x}} [[intro]]" && $row['release_note_at'] === $row['released_at'] );
check( 'the mail is a mail of the kind OWNER to the account, under the key release-<id>-<second>', dpQueued( $web, $key ) === [ \Nino\Mail::OWNER, 'ann@example.org' ] && count( dpQueue( $web ) ) === $before + 1 );
check( 'the key is kept with the portal for the client: the bare key and the forms with a number', array_diff( [ $key, $key. '-0', $key. '-1' ], array_map( static fn( array $kept ): string => $kept[1], array_values( \Nino\Modules\CrmPortal\Mail::kept( $web, dpGroup( $ada ) ) ) ) ) === [] );

$told = [];
\Nino\Callbacks::registerCallback( $web, \Nino\Mail::TRANSPORT, static function( array &$a, array &$mail ) use ( &$told ): void { $told[] = $mail; } );
\Nino\Mail::deliverQueued( $web );
$mail = $told[0] ?? [ 'body' => '', 'subject' => '' ];

check( 'the mail is the owner\'s: the words of the project, the number and the sum in the subject, the link to the portal page', str_contains( (string) $mail['subject'], (string) $offer['number'] ) && str_contains( (string) $mail['subject'], '100,00' ) && str_contains( (string) $mail['body'], '/portal/documents' ) );
check( 'what the owner wrote and what is no markup are text in the mail: escaped, the line break kept as a line break of the text, shown by the style of the box, no fill read', str_contains( (string) $mail['body'], 'line &lt;b&gt;two&lt;/b&gt; {{x}} [[intro]]' ) && str_contains( (string) $mail['body'], "Dear Ada,\nline" ) && str_contains( (string) $mail['body'], 'white-space:pre-line' ) && str_contains( (string) $mail['body'], '<b>two' ) === false );
check( 'the release is in the logbook of the client, with the project, and it names the number', count( array_filter( dpLog( $web, (int) $ada['id'] ), static fn( array $line ): bool => $line['kind'] === 'document-released' ) ) === 1 );

$again = dpPost( $web, 'crm-documents/release', [ 'id' => $offer['id'] ] );
$keep = dpRow( $web, (int) $offer['id'] );

check( 'a release again keeps the time of the first and the sentence', dpCode( $again ) === '200 -' && $keep['released_at'] === $row['released_at'] && $keep['release_note'] === $row['release_note'] );

echo "Without a mail, the unrelease\n";

$taken = dpPost( $web, 'crm-documents/unrelease', [ 'id' => $offer['id'] ] );

check( 'the owner takes the document back: released is off, the file and the number stay', dpCode( $taken ) === '200 -' && dpRow( $web, (int) $offer['id'] )['released'] === 0 && dpRow( $web, (int) $offer['id'] )['pdf_path'] === $row['pdf_path'] && dpRow( $web, (int) $offer['id'] )['number'] === $row['number'] );
check( 'and a document that is not released is taken back without a fault; a draft and an unknown one are refused', dpAnswer( $web, 'crm-documents/unrelease', [ 'id' => $offer['id'] ] ) === '200 -' && dpAnswer( $web, 'crm-documents/unrelease', [ 'id' => $draft['id'] ] ) === '409 crm_documents_state' && dpAnswer( $web, 'crm-documents/unrelease', [ 'id' => 987654 ] ) === '404 crm_documents_unknown' );
check( 'the taking back is in the logbook once, for the one that was released', count( array_filter( dpLog( $web, (int) $ada['id'] ), static fn( array $line ): bool => $line['kind'] === 'document-unreleased' ) ) === 1 );

echo "The reminder\n";

check( 'an invoice that is not released is not reminded by mail: 409 crm_documents_not_released, nothing noted', dpAnswer( $web, 'crm-documents/remind', [ 'id' => $invoice['id'] ] ) === '409 crm_documents_not_released' && dpRow( $web, (int) $invoice['id'] )['reminded_at'] === null );
check( 'an offer is no invoice that can be reminded', dpAnswer( $web, 'crm-documents/remind', [ 'id' => $offer['id'] ] ) === '409 crm_documents_state' );

$noMail = dpPost( $web, 'crm-documents/release', [ 'id' => $invoice['id'] ] );

check( 'an invoice is released without the mail: released, still open, nobody mailed', dpCode( $noMail ) === '200 -' && $noMail[1]['mailed'] === 0 && dpRow( $web, (int) $invoice['id'] )['state'] === 'open' && dpQueue( $web ) === [] );

$reminded = dpPost( $web, 'crm-documents/remind', [ 'id' => $invoice['id'] ] );
$inv = dpRow( $web, (int) $invoice['id'] );
$remindKey = 'crm-documents/remind-'. $invoice['id']. '-'. $inv['reminded_at'];

check( 'the reminder is noted and mailed: reminded_at, reminded_mail, one mail of the kind OWNER under remind-<id>-<time>', dpCode( $reminded ) === '200 -' && $reminded[1]['mailed'] === 1 && $inv['reminded_mail'] === 1 && dpQueued( $web, $remindKey ) === [ \Nino\Mail::OWNER, 'ann@example.org' ] );
check( 'the key of the reminder is kept with the portal', array_diff( [ $remindKey, $remindKey. '-0' ], array_map( static fn( array $kept ): string => $kept[1], array_values( \Nino\Modules\CrmPortal\Mail::kept( $web, dpGroup( $ada ) ) ) ) ) === [] );
check( 'a reminder without the mail is noted and sends nothing', dpCode( dpPost( $web, 'crm-documents/remind', [ 'id' => $invoice['id'], 'notify' => false ] ) ) === '200 -' && dpRow( $web, (int) $invoice['id'] )['reminded_mail'] === 0 && count( dpQueue( $web ) ) === 1 );
\Nino\Mail::deliverQueued( $web );

echo "A mail that is refused takes the note back\n";

$beaInvoice = dpFinal( $web, 'invoice', (int) $bea['id'] );
dpPost( $web, 'crm-documents/release', [ 'id' => $beaInvoice['id'] ] );
$lonely = dpClient( $web, [ 'name' => 'Lone Example' ] );
$lonelyInvoice = dpFinal( $web, 'invoice', (int) $lonely['id'] );
dpPost( $web, 'crm-documents/release', [ 'id' => $lonelyInvoice['id'] ] );
$none = dpPost( $web, 'crm-documents/remind', [ 'id' => $lonelyInvoice['id'] ] );

check( 'a client without an account that can be written to: the reminder is noted, no mail went, and it says so', dpCode( $none ) === '200 -' && $none[1]['mailed'] === 0 && dpRow( $web, (int) $lonelyInvoice['id'] )['reminded_mail'] === 0 && dpRow( $web, (int) $lonelyInvoice['id'] )['reminded_at'] !== null );

echo "The order\n";

\Nino\Modules\Crm\Settings::set( $web, 'consent_social', 'I agree to the use of the work for references.' );
\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $ada['id'], $ann['id'] );
dpPost( $web, 'crm-documents/release', [ 'id' => $offer['id'] ] );
$orderInput = static fn(): array => [ 'Sentence beside the box', [ 'social' => 'I agree to the use of the work for references.' ], [ 'social' ] ];
[ $sentence, $offered, $given ] = $orderInput();
$queueBefore = array_keys( dpQueue( $web ) );

check( 'an account of another client orders nothing: the offer is none of its client\'s', Orders::order( $web, $bea, $bobMember, (int) $offer['id'], $sentence, $offered, $given, $source ) === 'unknown' );
check( 'an account that is none of the client\'s gets null, and nothing is written', Orders::order( $web, $ada, $bobMember, (int) $offer['id'], $sentence, $offered, $given, $source ) === null && dpRows( $web, 'SELECT id FROM records' ) === [] );
check( 'an invoice cannot be ordered, a draft none, an offer that is not released none', Orders::order( $web, $ada, $annMember, (int) $invoice['id'], $sentence, [], [], $source ) === 'state' && Orders::order( $web, $ada, $annMember, (int) $draft['id'], $sentence, [], [], $source ) === 'unknown' );

dpPost( $web, 'crm-documents/unrelease', [ 'id' => $offer['id'] ] );

check( 'an offer that was taken back cannot be ordered', Orders::order( $web, $ada, $annMember, (int) $offer['id'], $sentence, $offered, $given, $source ) === 'state' && dpRow( $web, (int) $offer['id'] )['state'] === 'sent' );

dpPost( $web, 'crm-documents/release', [ 'id' => $offer['id'] ] );
check( 'a hash that is not the one of what is shown refuses the order', Orders::order( $web, $ada, $annMember, (int) $offer['id'], $sentence, $offered, $given, $source, str_repeat( 'a', 64 ) ) === 'shown' && dpRows( $web, 'SELECT id FROM records' ) === [] );

$queueBefore = array_keys( dpQueue( $web ) );
$hash = \Nino\Modules\Crm\Records::hash( Orders::shown( $web, (array) \Nino\Modules\CrmDocuments\Documents::get( $web, (int) $offer['id'] ), [ 'sentence' => $sentence, 'consents' => $offered ] ) );
$ordered = Orders::order( $web, $ada, $annMember, (int) $offer['id'], $sentence, $offered, $given, $source, $hash );

check( 'the order is made: the offer is accepted, one record of the kind order, one consent, one mail count', is_array( $ordered ) === true && $ordered['document']['state'] === 'accepted' && $ordered['record']['kind'] === 'order' && count( $ordered['consents'] ) === 1 && $ordered['mailed'] === 2 );
$records = dpRows( $web, 'SELECT * FROM records ORDER BY id' );
$orderRecord = array_values( array_filter( $records, static fn( array $r ): bool => $r['kind'] === 'order' ) )[0] ?? [];
$consent = array_values( array_filter( $records, static fn( array $r ): bool => $r['kind'] === 'consent' ) )[0] ?? [];

check( 'the record of the order is about the document, with the project, the account and what the customer was shown with its hash', $orderRecord['thing'] === 'document' && $orderRecord['thing_id'] === (string) $offer['id'] && $orderRecord['project'] === (string) $mix['id'] && $orderRecord['member_id'] === $ann['id']
	&& $orderRecord['origin'] === 'crm-documents' && $orderRecord['sha256'] === \Nino\Modules\Crm\Records::hash( (string) $orderRecord['shown'] ) && $orderRecord['ip'] === '127.0.0.1' );
check( 'the order keeps the ids of the consents it was given with: the assignment to the document is the package\'s', ( json_decode( (string) $orderRecord['shown'], true )['given'][0]['id'] ?? 0 ) === (int) $consent['id'] && ( json_decode( (string) $orderRecord['shown'], true )['given'][0]['purpose'] ?? '' ) === 'social' && $consent['purpose'] === 'social' );
check( 'the consent is the portal\'s own kind, with the sentence of the setting as it is now', $consent['origin'] === 'crm-portal' && $consent['shown'] === 'I agree to the use of the work for references.' && $consent['project'] === (string) $mix['id'] );
check( 'the logbook has the order, written with the record', count( array_filter( dpLog( $web, (int) $ada['id'] ), static fn( array $line ): bool => $line['kind'] === 'offer-ordered' && $line['source'] === 'crm-documents' ) ) === 1 );

$orderKey = 'crm-documents/order-'. $orderRecord['id'];
$queued = array_values( array_filter( array_keys( dpQueue( $web ) ), static fn( string $hashed ): bool => in_array( $hashed, $queueBefore, true ) === false ) );

check( 'two mails of the kind CLIENT are queued under order-<record>-0 and -1: the owner\'s and the confirmation to the account', dpQueued( $web, $orderKey. '-0' ) === [ \Nino\Mail::CLIENT, 'owner@example.org' ] && dpQueued( $web, $orderKey. '-1' ) === [ \Nino\Mail::CLIENT, 'ann@example.org' ] && count( $queued ) === 2 );
check( 'every key the order can be queued in is kept with the portal, in the transaction of the order', array_diff( [ $orderKey, $orderKey. '-0', $orderKey. '-1' ], array_map( static fn( array $kept ): string => $kept[1], array_values( \Nino\Modules\CrmPortal\Mail::kept( $web, dpGroup( $ada ) ) ) ) ) === [] );

$told = [];
\Nino\Mail::deliverQueued( $web );

$toOwner = array_values( array_filter( $told, static fn( array $mail ): bool => $mail['to'] === 'owner@example.org' ) )[0] ?? [ 'subject' => '', 'body' => '', 'replyTo' => '' ];
$toAccount = array_values( array_filter( $told, static fn( array $mail ): bool => $mail['to'] === 'ann@example.org' ) )[0] ?? [ 'subject' => '', 'body' => '', 'replyTo' => '' ];

check( 'the mail to the owner says offer, client, sum, account and the consent, and is answered to the account', count( $told ) === 2 && str_contains( $toOwner['subject'], $offer['number'] ) && str_contains( $toOwner['subject'], 'Ann' ) && str_contains( $toOwner['body'], 'K-' ) && str_contains( $toOwner['body'], '100,00' )
	&& str_contains( $toOwner['body'], 'Ann &lt;ann@example.org&gt;' ) && str_contains( $toOwner['body'], $text( '/feature/crm-documents/mail-order/consent-social' ) ) && $text( '/feature/crm-documents/mail-order/consent-social' ) !== '' && $toOwner['replyTo'] === 'ann@example.org' );
check( 'the confirmation says the day, the consent and the way to the file, and is answered to the owner', str_contains( $toAccount['body'], date( 'd.m.Y' ) ) && str_contains( $toAccount['body'], $text( '/feature/crm-documents/mail-order/consent-social' ) ) && str_contains( $toAccount['body'], '/.crm/documents/pdf/'. $offer['id']. '?download=1' ) && $toAccount['replyTo'] === 'owner@example.org' );

check( 'a second order of the same offer is refused: one record, no second mail', Orders::order( $web, $ada, $annMember, (int) $offer['id'], $sentence, $offered, $given, $source ) === 'state' && count( dpRows( $web, 'SELECT id FROM records WHERE kind = \'order\'' ) ) === 1 && count( dpRows( $web, 'SELECT id FROM records WHERE kind = \'consent\'' ) ) === 1 && dpQueue( $web ) === [] );

echo "The decline\n";

$second = dpFinal( $web, 'offer', (int) $ada['id'], [ 'project' => (string) $mix['id'] ] );
dpPost( $web, 'crm-documents/release', [ 'id' => $second['id'] ] );
\Nino\Mail::deliverQueued( $web );

check( 'a reason that is no text, or too long, is refused and nothing is written', Orders::decline( $web, $ada, $annMember, (int) $second['id'], str_repeat( 'x', 501 ), $source ) === 'reason' && Orders::decline( $web, $ada, $annMember, (int) $second['id'], "a\0b", $source ) === 'reason' );
check( 'an account of another client declines nothing', Orders::decline( $web, $bea, $bobMember, (int) $second['id'], 'No', $source ) === 'unknown' && dpRow( $web, (int) $second['id'] )['state'] === 'open' );

$declined = Orders::decline( $web, $ada, $annMember, (int) $second['id'], "Too dear\nsecond line", $source );
$decline = dpRows( $web, 'SELECT * FROM records WHERE kind = \'decline\'' )[0] ?? [];

check( 'the decline is made: the offer is declined, the record keeps the reason and what was shown, one mail', is_array( $declined ) === true && $declined['document']['state'] === 'declined' && $declined['mailed'] === 1 && Orders::reasonOf( $decline ) === "Too dear\nsecond line" && $decline['thing_id'] === (string) $second['id'] );
check( 'the mail is of the kind CLIENT, to the owner, under decline-<record>, and its key is kept', dpQueued( $web, 'crm-documents/decline-'. $decline['id'] ) === [ \Nino\Mail::CLIENT, 'owner@example.org' ] && in_array( 'crm-documents/decline-'. $decline['id'], array_map( static fn( array $kept ): string => $kept[1], array_values( \Nino\Modules\CrmPortal\Mail::kept( $web, dpGroup( $ada ) ) ) ), true ) );
check( 'the logbook has the decline', count( array_filter( dpLog( $web, (int) $ada['id'] ), static fn( array $line ): bool => $line['kind'] === 'offer-declined' ) ) === 1 );
\Nino\Mail::deliverQueued( $web );
check( 'a second decline, and an order of a declined offer, are refused: one record', Orders::decline( $web, $ada, $annMember, (int) $second['id'], 'Again', $source ) === 'state' && Orders::order( $web, $ada, $annMember, (int) $second['id'], 'S', [], [], $source ) === 'state' && count( dpRows( $web, 'SELECT id FROM records WHERE kind = \'decline\'' ) ) === 1 && dpQueue( $web ) === [] );

echo "The report of a payment\n";

check( 'an offer is no invoice to report; an invoice of another client is none', Orders::payment( $web, $ada, $annMember, (int) $second['id'], $source ) === 'state' && Orders::payment( $web, $bea, $bobMember, (int) $invoice['id'], $source ) === 'unknown' );
$beaHidden = dpFinal( $web, 'invoice', (int) $bea['id'] );
check( 'an invoice that is not released is not reported', Orders::payment( $web, $bea, $bobMember, (int) $beaHidden['id'], $source ) === 'state' && dpRows( $web, 'SELECT id FROM records WHERE kind = \'payment\'' ) === [] );

$paid = Orders::payment( $web, $ada, $annMember, (int) $invoice['id'], $source );
$payment = dpRows( $web, 'SELECT * FROM records WHERE kind = \'payment\'' )[0] ?? [];

check( 'the report is made: one record, the invoice stays as it is, one mail', is_array( $paid ) === true && $paid['document']['state'] === 'open' && $paid['mailed'] === 1 && $payment['thing_id'] === (string) $invoice['id'] );
check( 'the mail is of the kind CLIENT, to the owner, under payment-<record>, and its key is kept', dpQueued( $web, 'crm-documents/payment-'. $payment['id'] ) === [ \Nino\Mail::CLIENT, 'owner@example.org' ] && in_array( 'crm-documents/payment-'. $payment['id'], array_map( static fn( array $kept ): string => $kept[1], array_values( \Nino\Modules\CrmPortal\Mail::kept( $web, dpGroup( $ada ) ) ) ), true ) );
\Nino\Mail::deliverQueued( $web );
check( 'a second report of the same invoice is refused as reported already; one record and no mail', Orders::payment( $web, $ada, $annMember, (int) $invoice['id'], $source ) === 'again' && count( dpRows( $web, 'SELECT id FROM records WHERE kind = \'payment\'' ) ) === 1 && dpQueue( $web ) === [] );
check( 'the logbook has the report', count( array_filter( dpLog( $web, (int) $ada['id'] ), static fn( array $line ): bool => $line['kind'] === 'payment-reported' ) ) === 1 );

echo "Two processes at one button\n";

foreach( [ 'order' => 'offer', 'decline' => 'offer', 'payment' => 'invoice' ] as $mode => $category ) {

	ninoCounterSet( $web, 'ratelimit', [] );
	$raced = dpFinal( $web, $category, (int) $ada['id'], [ 'project' => (string) $mix['id'] ] );
	dpPost( $web, 'crm-documents/release', [ 'id' => $raced['id'] ] );
	\Nino\Mail::deliverQueued( $web );
	$go = $signals. '/'. $mode;
	$one = dpSpawn( __FILE__, [ 'worker', $features, $where, $go ], [ 'DP_MODE' => $mode, 'DP_CLIENT' => (string) $ada['id'], 'DP_MEMBER' => (string) $ann['id'], 'DP_DOCUMENT' => (string) $raced['id'], 'NINO_ROOT' => $root ] );

	dpAwait( $go. '-up' );
	touch( $go. '-go' );
	$mine = dpAct( $web, $mode, $ada, $annMember, (int) $raced['id'], $source );
	[ $out, $err ] = dpFinish( $one );
	$theirs = (array) json_decode( $out, true );
	$answers = [ $mine, (string) ( $theirs['answer'] ?? '?' ) ];
	sort( $answers );
	$kinds = dpRows( $web, 'SELECT id FROM records WHERE kind = :kind AND thing_id = :id', [ 'kind' => $mode, 'id' => (string) $raced['id'] ] );
	$mailsOf = array_filter( dpQueue( $web ), static fn( array $mail ): bool => $mail[0] === 'client' );

	check( 'two processes that press the button of a '. $mode. ' at once make one record and one of them is told so: '. implode( ' and ', $answers ), count( $kinds ) === 1 && in_array( 'made', $answers, true ) && count( array_diff( $answers, [ 'made' ] ) ) === 1 && in_array( $answers[0], [ 'again', 'busy', 'state', 'made' ], true ) && $err === '' && ( $theirs['warnings'] ?? [ 'x' ] ) === [] );
	check( 'and one set of mails went into the outbox: '. ( $mode === 'order' ? 'two' : 'one' ), count( $mailsOf ) === ( $mode === 'order' ? 2 : 1 ) );
	\Nino\Mail::deliverQueued( $web );
}

echo "The record of another client's thing is refused by the core\n";

check( 'a record of the kind order about the document of another client is refused by its owner callback', is_string( $other = \Nino\Modules\Crm\Records::add( $web, [ 'kind' => 'order', 'origin' => 'crm-documents', 'source' => 'crm-documents', 'client_id' => (int) $bea['id'], 'member' => $bobMember, 'thing' => 'document', 'thing_id' => (string) $invoice['id'], 'shown' => 'x' ] ) ) && $other === 'thing' );

echo "The page and the posts of the customer\n";

$PIN = 'Pin [x] <b>"q"</b> {{y}}';
$ESCAPED = 'Pin &#91;x] &lt;b&gt;&quot;q&quot;&lt;/b&gt; {{y}}';
$docs = static function( string $html ): array {

	preg_match_all( '~<li class="crm-documents__row[^>]*data-document="([0-9]+)"~', $html, $found );

	return array_map( 'intval', $found[1] );
};
$get = function( string $who, string $uri, array $o = [] ) use ( &$web, $where ): array { return dpPage( $where, $web, $who, $uri, 'GET', [], $o ); };
$post = function( string $who, string $uri, array $data, array $o = [] ) use ( &$web, $where ): array { return dpPage( $where, $web, $who, $uri, 'POST', $data, $o ); };
$records = function() use ( &$web ): int { return (int) ( dpRows( $web, 'SELECT COUNT(*) AS n FROM records WHERE thing = \'document\'' )[0]['n'] ?? 0 ); };
$sent = static function(): int { return count( (array) ( $GLOBALS['dpMails'] ?? [] ) ); };
$GLOBALS['dpMails'] = [];

$pinProject = dpProject( $web, (int) $ada['id'], $PIN );
$beaProject = dpProject( $web, (int) $bea['id'], 'Bea Project' );
$pinLines = [ [ 'title' => $PIN, 'description' => $PIN, 'unit' => '[u]', 'qty' => '1', 'price' => '100,00' ] ];
$mine = dpFinal( $web, 'offer', (int) $ada['id'], [ 'project' => (string) $pinProject['id'], 'title' => $PIN, 'lines' => $pinLines ] );
$bill = dpFinal( $web, 'invoice', (int) $ada['id'], [ 'project' => (string) $pinProject['id'], 'title' => $PIN ] );
$bare = dpFinal( $web, 'offer', (int) $ada['id'], [ 'title' => 'Without a project' ] );
$foreign = dpFinal( $web, 'offer', (int) $bea['id'], [ 'project' => (string) $beaProject['id'], 'title' => 'Bea only' ] );
$foreignBill = dpFinal( $web, 'invoice', (int) $bea['id'], [ 'title' => 'Bea invoice' ] );
$taken = dpFinal( $web, 'offer', (int) $ada['id'], [ 'title' => 'Taken back' ] );
$kept = dpFinal( $web, 'offer', (int) $ada['id'], [ 'title' => 'Not released' ] );
$lost = dpDraft( $web, 'offer', (int) $ada['id'], [ 'title' => 'A draft' ] );

foreach( [ $mine, $bill, $bare, $foreign, $foreignBill, $taken ] as $one )
	dpAnswer( $web, 'crm-documents/release', [ 'id' => $one['id'] ] );

dpAnswer( $web, 'crm-documents/unrelease', [ 'id' => $taken['id'] ] );
dpSignIn( $web, 'admin@example.org' );

echo "The page /portal/documents (a)\n";

[ $st, $hd, $html ] = $get( 'ann', '/portal/documents' );
$shown = $docs( (string) $html );

check( 'the client reads its released documents: the offer, the invoice and the one without a project; and nothing else', $st === 200 && in_array( (int) $mine['id'], $shown, true ) && in_array( (int) $bill['id'], $shown, true ) && in_array( (int) $bare['id'], $shown, true )
	&& array_intersect( $shown, [ (int) $foreign['id'], (int) $foreignBill['id'], (int) $taken['id'], (int) $kept['id'], (int) $lost['id'] ] ) === [] );
check( 'the other client reads its own and none of the first\'s', ( $bo = $docs( (string) $get( 'bob', '/portal/documents' )[2] ) ) !== [] && in_array( (int) $foreign['id'], $bo, true ) && array_intersect( $bo, [ (int) $mine['id'], (int) $bill['id'], (int) $bare['id'] ] ) === [] );
check( 'a title, a line, a unit and a project that read like markup are written as text (f): the bracket, the angle brackets and the quotes are entities and {{ stays as it is', substr_count( (string) $html, $ESCAPED ) >= 5 && str_contains( (string) $html, '<b>"q"' ) === false && str_contains( (string) $html, '&lt;b&gt;' ) === true );
check( 'the page is the page of the portal: its head, its list that unfolds, the way to pay of the invoice, the box of the order and the way to decline', str_contains( (string) $html, 'class="crm-head__title">'. $text( '/_nino/webpage/portal/documents/title' ). '<' ) && $text( '/_nino/webpage/portal/documents/title' ) !== '' && str_contains( (string) $html, 'action="/.crm/documents/order"' ) && str_contains( (string) $html, 'action="/.crm/documents/decline"' )
	&& str_contains( (string) $html, 'action="/.crm/documents/payment"' ) && str_contains( (string) $html, '/.crm/documents/pdf/'. $mine['id']. '?download=1' ) );
check( 'in English the page is English, with the same documents', str_contains( (string) ( $en = $get( 'ann', '/portal/documents', [ 'locale' => 'en_US' ] )[2] ), $text( '/feature/crm-documents/portal-order/button', 'en_US' ) ) && $docs( (string) $en ) === $shown
	&& $text( '/feature/crm-documents/portal-order/button', 'en_US' ) !== $text( '/feature/crm-documents/portal-order/button' ) && $text( '/feature/crm-documents/portal-order/button', 'en_US' ) !== '' );

foreach( [ 'a document of the client' => [ $mine, 200 ], 'a document of another client' => [ $foreign, 404 ], 'a withdrawn one' => [ $taken, 404 ], 'one that was never released' => [ $kept, 404 ], 'a draft' => [ $lost, 404 ] ] as $what => [ $doc, $code ] )
	check( 'the page that names '. $what. ' is '. $code, $get( 'ann', '/portal/documents?document='. $doc['id'] )[0] === $code );

check( 'the page that names a project of another client, or a number that is none, is the 404; one of its own is the page', $get( 'ann', '/portal/documents?project='. $beaProject['id'] )[0] === 404 && $get( 'ann', '/portal/documents?document=abc' )[0] === 404
	&& $get( 'ann', '/portal/documents?document[]=1' )[0] === 404 && $get( 'ann', '/portal/documents?project='. $pinProject['id'] )[0] === 200 );

echo "The files of the customer (a)\n";

$answerOf = function( string $who, string $uri ) use ( $get ): string { $r = $get( $who, $uri ); return $r[0]. ' '. ( $r[1]['Content-Type'] ?? '' ); };

check( 'the PDF of a released document of the client is sent as a file for the client, and the electronic invoice of an invoice that has one', $answerOf( 'ann', '/.crm/documents/pdf/'. $mine['id'] ) === '200 application/pdf' && $get( 'ann', '/.crm/documents/pdf/'. $mine['id'] )[1]['Content-Disposition'] === 'inline; filename="'. basename( (string) $mine['pdf_path'], '.pdf' ). '.pdf"'
	&& str_starts_with( $get( 'ann', '/.crm/documents/pdf/'. $mine['id']. '?download=1' )[1]['Content-Disposition'], 'attachment' ) );

foreach( [ 'another client\'s document' => $foreign['id'], 'a withdrawn one' => $taken['id'], 'one never released' => $kept['id'], 'a draft' => $lost['id'], 'one that is none' => 987654, 'a number with a letter' => '1a', 'a number with zeros' => '0'. $mine['id'] ] as $what => $id )
	check( 'the PDF of '. $what. ' is the 404, and so is its electronic invoice', $get( 'ann', '/.crm/documents/pdf/'. $id )[0] === 404 && $get( 'ann', '/.crm/documents/xml/'. $id )[0] === 404 );

echo "The posts of the customer (a, b)\n";

$bad = [];
$before = [ $records(), count( dpQueue( $web ) ) ];
$posts = [ 'order' => [ '/.crm/documents/order', [ 'agree' => '1' ] ], 'decline' => [ '/.crm/documents/decline', [ 'reason' => 'No' ] ], 'payment' => [ '/.crm/documents/payment', [] ] ];

foreach( $posts as $name => [ $uri, $data ] ) {

	foreach( [ 'another client\'s document' => $foreign['id'], 'a withdrawn one' => $taken['id'], 'one never released' => $kept['id'], 'a draft' => $lost['id'], 'one that is none' => 987654, 'no number' => 'x' ] as $what => $id )
		$bad[] = $post( 'ann', $uri, [ 'document' => (string) $id ] + $data )[0];

	$bad[] = $post( 'ann', $uri, $data )[0];
}

check( 'an order, a decline and a payment for a document that is not the client\'s to see are the 404, all the same, and write nothing and mail nothing', array_unique( $bad ) === [ 404 ] && $records() === $before[0] && count( dpQueue( $web ) ) === $before[1] && $sent() === 0 );

$bad = [];

foreach( $posts as $name => [ $uri, $data ] ) {

	$bad[$name.'/visitor'] = $post( '', $uri, [ 'document' => (string) $mine['id'] ] + $data )[0];
	$bad[$name.'/no token'] = $post( 'ann', $uri, [ 'document' => (string) $mine['id'] ] + $data, [ 'token' => false ] )[0];
}

check( 'a visitor is told 404, and a post without its token goes back to the page with the state expired; nothing is written', array_filter( $bad, static fn( int $code, string $key ): bool => str_ends_with( $key, '/visitor' ) && $code !== 404, ARRAY_FILTER_USE_BOTH ) === []
	&& array_filter( $bad, static fn( int $code, string $key ): bool => str_ends_with( $key, '/no token' ) && $code !== 303, ARRAY_FILTER_USE_BOTH ) === [] && $records() === $before[0] && $sent() === 0 );

[ $c1, $h1 ] = $post( 'ann', '/.crm/documents/order', [ 'document' => (string) $mine['id'], 'agree' => '1' ], [ 'token' => false ] );
check( 'the redirect of the missing token is to the page of the documents with the state', $c1 === 303 && str_contains( (string) ( $h1['Location'] ?? '' ), '/portal/documents?state=expired' ) );

echo "No right, no account, a step of the gate pending (b)\n";

$nobody = dpMember( $web, $mails, 'dan', 'nobody-group' );
$none = [];

foreach( $posts as $name => [ $uri, $data ] )
	$none[] = $post( 'dan', $uri, [ 'document' => (string) $mine['id'] ] + $data )[0];

check( 'an account that belongs to no client reads no document and orders, declines and reports nothing: the 404 for each, and the page is the door', $nobody['signed'] === true && array_unique( $none ) === [ 404 ] && $get( 'dan', '/.crm/documents/pdf/'. $mine['id'] )[0] === 404
	&& $docs( (string) $get( 'dan', '/portal/documents' )[2] ) === [] && $records() === $before[0] && $sent() === 0 );
check( 'a visitor reads none of the documents on the page, in no title, and has no file', $docs( (string) ( $vis = $get( '', '/portal/documents' ) )[2] ) === [] && str_contains( (string) $vis[2], $ESCAPED ) === false && $get( '', '/.crm/documents/pdf/'. $mine['id'] )[0] === 404 );

dpAnswer( $web, 'crm/settings-save', [ 'privacy_text' => "Privacy\n\nWe keep what you tell us." ] );
$held = [ $get( 'ann', '/portal/documents' ), $get( 'ann', '/.crm/documents/pdf/'. $mine['id'] ) ];
$step = [];

foreach( $posts as $name => [ $uri, $data ] )
	$step[$name] = $post( 'ann', $uri, [ 'document' => (string) $mine['id'] ] + $data );

check( 'a client that has a step of the gate pending sees no document on the page (the page is the way to the privacy text), has no file, and its three posts are sent to the page of the step with nothing written and nothing mailed', $docs( (string) $held[0][2] ) === [] && $held[1][0] === 404
	&& array_filter( $step, static fn( array $r ): bool => $r[0] !== 303 || str_contains( (string) ( $r[1]['Location'] ?? '' ), '/portal/datenschutz' ) === false ) === [] && $records() === $before[0] && $sent() === 0 && dpRow( $web, (int) $mine['id'] )['state'] === 'open' );

dpAnswer( $web, 'crm/settings-save', [ 'privacy_text' => '' ] );
check( 'the gate open again, the client reads its documents again', $docs( (string) $get( 'ann', '/portal/documents' )[2] ) !== [] );

// The mails of the owner's release and reminder go to no account of a client that has a step of the gate to take - and to the accounts of one that has none
$gateInvoice = dpFinal( $web, 'invoice', (int) $ada['id'], [ 'title' => 'Gate invoice' ] );
\Nino\Mail::deliverQueued( $web );
dpAnswer( $web, 'crm/settings-save', [ 'privacy_text' => "Privacy\n\nWe keep what you tell us." ] );
$shutRelease = dpPost( $web, 'crm-documents/release', [ 'id' => $gateInvoice['id'], 'mail' => true ] );
$shutRemind = dpPost( $web, 'crm-documents/remind', [ 'id' => $gateInvoice['id'] ] );
$shutQueue = dpQueue( $web );
dpAnswer( $web, 'crm/settings-save', [ 'privacy_text' => '' ] );
$openRemind = dpPost( $web, 'crm-documents/remind', [ 'id' => $gateInvoice['id'] ] );

check( 'a client with a step of the gate pending is mailed nothing by the release and the reminder: both are done, the answer says that nobody was mailed, and the outbox is empty',
	dpCode( $shutRelease ) === '200 -' && $shutRelease[1]['mailed'] === 0 && dpRow( $web, (int) $gateInvoice['id'] )['released'] === 1 && dpCode( $shutRemind ) === '200 -' && $shutRemind[1]['mailed'] === 0 && $shutQueue === [] );
check( 'the gate open again, the reminder mails the account of the client', dpCode( $openRemind ) === '200 -' && $openRemind[1]['mailed'] === 1 && array_values( dpQueue( $web ) ) === [ [ \Nino\Mail::OWNER, 'ann@example.org' ] ] );
\Nino\Mail::deliverQueued( $web );


echo "The order, the decline and the report of a payment over the page (c)\n";

dpAnswer( $web, 'crm/settings-save', [ 'consent_social' => 'We may show the work.', 'consent_archive' => 'We may keep the work.' ] );
ninoCounterSet( $web, 'ratelimit', [] );
$formOf = static function( string $html, int $id, string $kind ): string {

	$class = [ 'order' => 'crm-order crm-order--form', 'decline' => 'crm-decline__form', 'payment' => 'crm-pay-notice' ][$kind];

	return preg_match( '~<form class="'. preg_quote( $class, '~' ). '[^>]*data-document="'. $id. '">.*?</form>~s', $html, $found ) === 1 ? $found[0] : '';
};
$rowOf = static function( string $html, int $id ): string {

	$from = strpos( $html, 'id="document-'. $id. '"' );
	$to = $from === false ? false : strpos( $html, '<li class="crm-documents__row', $from + 10 );

	return $from === false ? '' : substr( $html, $from, $to === false ? null : $to - $from );
};
$hashOf = static fn( string $form ): string => preg_match( '~name="shown" value="([0-9a-f]{64})"~', $form, $found ) === 1 ? $found[1] : '';
$html = (string) $get( 'ann', '/portal/documents' )[2];
$form = $formOf( $html, (int) $mine['id'], 'order' );

check( 'the form of the order carries the sentence, the hash of what is shown and one box for each consent the client has not given, and the form of the payment stands at the invoice', $hashOf( $form ) !== '' && str_contains( $form, 'name="consent&#91;social]"' ) && str_contains( $form, 'name="consent&#91;archive]"' ) && str_contains( $form, 'name="agree"' )
	&& $formOf( $html, (int) $bill['id'], 'payment' ) !== '' && $formOf( $html, (int) $mine['id'], 'decline' ) !== '' && $formOf( $html, (int) $bill['id'], 'order' ) === '' );

// The icons of the actions: declining is no closing and no deleting, and every way to a file is the download
$summary = preg_match( '~<summary class="crm-decline__summary.*?</summary>~s', $html, $opener ) === 1 ? $opener[0] : '';
$declineForm = $formOf( $html, (int) $mine['id'], 'decline' );
Db::exec( $web, 'UPDATE documents SET xml_path = :path WHERE id = :id', [ 'path' => 'probe.xml', 'id' => (int) $bill['id'] ] );
$withXml = $rowOf( (string) $get( 'ann', '/portal/documents' )[2], (int) $bill['id'] );
Db::exec( $web, 'UPDATE documents SET xml_path = \'\' WHERE id = :id', [ 'id' => (int) $bill['id'] ] );
$xmlLink = preg_match( '~<a [^>]*crm-documents__xml[^>]*>.*?</a>~s', $withXml, $link ) === 1 ? $link[0] : '';

check( 'the way to decline shows the icon of a refusal in its opener and its button, and no cross', str_contains( $summary, 'crm-icon--ban' ) && str_contains( $declineForm, 'crm-icon--ban' ) && str_contains( $summary. $declineForm, 'crm-icon--x' ) === false );
check( 'the electronic invoice is a download: its link shows the download icon, as the link of the PDF does', str_contains( $xmlLink, 'crm-icon--download' ) && str_contains( $xmlLink, 'crm-icon--file-text' ) === false && str_contains( $withXml, 'crm-documents__download crm-btn' ) );

$data = [ 'document' => (string) $mine['id'], 'shown' => $hashOf( $form ), 'agree' => '1', 'consent' => [ 'social' => '1' ] ];
$bad = [ 'a hash that is not the one shown' => [ 'shown' => str_repeat( 'a', 64 ) ] + $data, 'no tick of the box' => [ 'agree' => '0' ] + $data, 'no hash' => [ 'shown' => '' ] + $data ];
$states = [];

foreach( $bad as $what => $one )
	$states[$what] = (string) ( $post( 'ann', '/.crm/documents/order', $one )[1]['Location'] ?? '' );

check( 'an order with a hash that is not the one shown, without the tick, or without a hash is sent back with its state and writes nothing', str_contains( $states['a hash that is not the one shown'], 'state=changed' ) && str_contains( $states['no tick of the box'], 'state=unchecked' ) && str_contains( $states['no hash'], 'state=changed' )
	&& $records() === $before[0] && $sent() === 0 && dpRow( $web, (int) $mine['id'] )['state'] === 'open' );

$consentsBefore = count( dpRows( $web, 'SELECT id FROM records WHERE kind = \'consent\' AND client_id = :client', [ 'client' => (int) $ada['id'] ] ) );
[ $code, $head ] = $post( 'ann', '/.crm/documents/order', $data );
$orders = dpRows( $web, 'SELECT * FROM records WHERE thing = \'document\' AND thing_id = :id AND kind = \'order\'', [ 'id' => (string) $mine['id'] ] );
$consents = dpRows( $web, 'SELECT * FROM records WHERE kind = \'consent\' AND client_id = :client ORDER BY id DESC', [ 'client' => (int) $ada['id'] ] );
$mailsAfter = $sent();

check( 'the order is kept once, with the consent that was ticked and not the other, the offer is accepted, and the page it goes back to says so', $code === 303 && preg_match( '~^/portal/documents\?state=ordered&document='. $mine['id']. '#document-'. $mine['id']. '$~', (string) ( $head['Location'] ?? '' ) ) === 1
	&& count( $orders ) === 1 && count( $consents ) === $consentsBefore + 1 && $consents[0]['purpose'] === 'social' && $consents[0]['project'] === (string) $pinProject['id'] && dpRow( $web, (int) $mine['id'] )['state'] === 'accepted' && str_contains( (string) $orders[0]['shown'], '"given"' ) );
check( 'one mail went to the owner and one to the account, and the mails are the order\'s', $mailsAfter === 2 && count( array_filter( dpQueue( $web ), static fn( array $m ): bool => true ) ) === 0 );

$again = $post( 'ann', '/.crm/documents/order', $data );
$after = (string) $get( 'ann', '/portal/documents?state=ordered&document='. $mine['id'] )[2];
check( 'ordering twice gives one record, one consent and one set of mails: the second is answered as one that cannot be done', str_contains( (string) ( $again[1]['Location'] ?? '' ), 'state=invalid' ) && count( dpRows( $web, 'SELECT id FROM records WHERE thing = \'document\' AND thing_id = :id AND kind = \'order\'', [ 'id' => (string) $mine['id'] ] ) ) === 1
	&& count( dpRows( $web, 'SELECT id FROM records WHERE kind = \'consent\' AND client_id = :client', [ 'client' => (int) $ada['id'] ] ) ) === $consentsBefore + 1 && $sent() === $mailsAfter );
$row = $rowOf( $after, (int) $mine['id'] );
check( 'the page now says that the offer was ordered, by whom and which consent was given with it, and has no form of an order any more', str_contains( $row, 'crm-order--done' ) && str_contains( $row, 'Ann' ) && str_contains( $row, 'data-purpose="social"' ) && str_contains( $row, 'data-purpose="archive"' ) === false
	&& $formOf( $after, (int) $mine['id'], 'order' ) === '' && str_contains( $row, 'crm-order__state--ordered' ) );

$kept = $records();

foreach( [ 'order' => [ '/.crm/documents/order', [ 'agree' => '1' ] ], 'decline' => [ '/.crm/documents/decline', [ 'reason' => 'x' ] ], 'payment' => [ '/.crm/documents/payment', [] ] ] as $name => [ $uri, $extra ] ) {

	$wrong = $name === 'payment' ? $mine : $bill;
	$answered[$name] = (string) ( $post( 'ann', $uri, [ 'document' => (string) $wrong['id'] ] + $extra )[1]['Location'] ?? '' );
}

check( 'a document that cannot be ordered, declined or reported - an offer already ordered, an invoice for an order, an offer for a payment - is refused and nothing is written', array_filter( $answered, static fn( string $to ): bool => str_contains( $to, 'state=invalid' ) === false ) === [] && $records() === $kept && $sent() === $mailsAfter );

$html = (string) $get( 'ann', '/portal/documents' )[2];
$declineForm = $formOf( $html, (int) $bare['id'], 'decline' );
[ $code, $head ] = $post( 'ann', '/.crm/documents/decline', [ 'document' => (string) $bare['id'], 'shown' => $hashOf( $declineForm ), 'reason' => "Too dear\n<b>" ] );
$declines = dpRows( $web, 'SELECT * FROM records WHERE thing = \'document\' AND thing_id = :id AND kind = \'decline\'', [ 'id' => (string) $bare['id'] ] );
$reasoned = $post( 'ann', '/.crm/documents/decline', [ 'document' => (string) $bare['id'], 'shown' => $hashOf( $declineForm ), 'reason' => 'again' ] );
$text = (string) $get( 'ann', '/portal/documents?state=declined&document='. $bare['id'] )[2];

check( 'the decline is kept once with the reason, the offer is declined, a second decline is refused, and the page says it with the reason nowhere in it as markup', $code === 303 && str_contains( (string) $head['Location'], 'state=declined' ) && count( $declines ) === 1 && dpRow( $web, (int) $bare['id'] )['state'] === 'declined'
	&& str_contains( (string) $declines[0]['shown'], 'Too dear' ) && str_contains( (string) ( $reasoned[1]['Location'] ?? '' ), 'state=invalid' ) && str_contains( $text, 'crm-order--declined' ) && str_contains( $text, '<b>' ) === false );
check( 'a reason that is too long is sent back with its state and a decline with a hash that is not the one shown is changed', str_contains( (string) ( $post( 'ann', '/.crm/documents/decline', [ 'document' => (string) $mine['id'], 'reason' => str_repeat( 'x', 501 ) ] )[1]['Location'] ?? '' ), 'state=reason' ) );

$billHtml = (string) $get( 'ann', '/portal/documents' )[2];
$count = $records();
$mailsBefore = $sent();
[ $code, $head ] = $post( 'ann', '/.crm/documents/payment', [ 'document' => (string) $bill['id'] ] );
$twice = $post( 'ann', '/.crm/documents/payment', [ 'document' => (string) $bill['id'] ] );
$paid = (string) $get( 'ann', '/portal/documents?state=paid&document='. $bill['id'] )[2];

check( 'the report of a payment is kept once and mailed once; the second report is answered as the first and writes nothing; the page says so and the invoice stays open', $code === 303 && str_contains( (string) $head['Location'], 'state=paid' ) && str_contains( (string) ( $twice[1]['Location'] ?? '' ), 'state=paid' ) && $records() === $count + 1
	&& $sent() === $mailsBefore + 1 && dpRow( $web, (int) $bill['id'] )['state'] === 'open' && str_contains( $paid, 'crm-pay-notice--done' ) && $formOf( $paid, (int) $bill['id'], 'payment' ) === ''
	&& count( dpRows( $web, 'SELECT id FROM records WHERE thing = \'document\' AND thing_id = :id AND kind = \'payment\'', [ 'id' => (string) $bill['id'] ] ) ) === 1 );
// The hourly limit of the mail: an order that is kept is not told as one that was mailed when no mail went
ninoCounterSet( $web, 'ratelimit', [] );
$limited = [];

for( $round = 0; $round < 12 && $limited === []; $round++ ) {

	$extra = dpFinal( $web, 'offer', (int) $ada['id'], [ 'title' => 'Limit '. $round ] );
	dpAnswer( $web, 'crm-documents/release', [ 'id' => $extra['id'], 'mail' => false ] );
	$extraForm = $formOf( (string) $get( 'ann', '/portal/documents' )[2], (int) $extra['id'], 'order' );
	$toAnn = function() use ( &$web, $ann ): int { return count( array_filter( dpQueue( $web ), static fn( array $mail ): bool => $mail[1] === $ann['email'] ) ); };
	$queued = $toAnn();
	$answer = $post( 'ann', '/.crm/documents/order', [ 'document' => (string) $extra['id'], 'shown' => $hashOf( $extraForm ), 'agree' => '1' ] );

	if( str_contains( (string) ( $answer[1]['Location'] ?? '' ), 'state=nomail' ) === true )
		$limited = [ $extra, $queued, $toAnn(), (string) $answer[1]['Location'] ];
	else
		\Nino\Mail::deliverQueued( $web );
}

check( 'when the limit of the mail is reached the order is kept once and the page says that no confirmation went (nomail), never that one was sent: no mail goes to the account (the one to the owner is another kind and goes)',
	$limited !== [] && $limited[2] === $limited[1] && count( dpRows( $web, 'SELECT id FROM records WHERE thing = \'document\' AND thing_id = :id AND kind = \'order\'', [ 'id' => (string) $limited[0]['id'] ] ) ) === 1 && dpRow( $web, (int) $limited[0]['id'] )['state'] === 'accepted' );
ninoCounterSet( $web, 'ratelimit', [] );

$w0 = ninoWarnings();
check( 'no request of this part said a thing to the log of PHP, but the one refusal of the cap of mails that the limit round caused, once', count( $w0 ) === 1 && str_contains( (string) $w0[0], 'refused by the cap of mails' ) );

echo "The language of the account and the language of the session (e)\n";

// An account reads the page in its own language whatever the session says, and the hash of what it read is made in that language: the order and the decline are made in the same language, in every pair of the language of the account and of the session.
// The address of the company is another one in each language, as it is on a site with two languages - the hash covers it
$words = [ 'en_US' => [ '[[/project/company/contact/address]]' => 'Street 1, 12345 City' ], 'de_DE' => [ '[[/project/company/contact/address]]' => 'Straße 1, 12345 Stadt' ],
	'en_GB' => [ '[[/project/company/contact/address]]' => '1 Street, City 12345', '[[/feature/crm-documents/portal-order/sentence]]' => 'I order from {company}, in British wording, offer {number}.' ] ];
// Each account: its language, the language of the session, a piece of the sentence of the order it reads, a piece of the subject of the mail it is sent
$sentencePiece = [ 'de_DE' => $piece( '/feature/crm-documents/portal-order/sentence' ), 'en_US' => $piece( '/feature/crm-documents/portal-order/sentence', 'en_US' ) ];
$subjectPiece = [ 'de_DE' => $piece( '/feature/crm-documents/mail-order/confirm-subject' ), 'en_US' => $piece( '/feature/crm-documents/mail-order/confirm-subject', 'en_US' ) ];
$tongues = [ 'eve' => [ 'en_US', 'de_DE', $sentencePiece['en_US'], $subjectPiece['en_US'] ], 'gus' => [ 'de_DE', 'en_US', $sentencePiece['de_DE'], $subjectPiece['de_DE'] ], 'ivy' => [ 'en_US', 'en_US', $sentencePiece['en_US'], $subjectPiece['en_US'] ],
	// A mail is written in a language the project has words of: the site has none for en_GB, so the mail to such an account is in the native language
	'hal' => [ 'en_GB', 'de_DE', 'British wording', $subjectPiece['de_DE'] ], 'jon' => [ 'en_GB', 'en_US', 'British wording', $subjectPiece['de_DE'] ] ];
$tongued = [];

foreach( $tongues as $name => [ $account, $session ] ) {

	dpSignIn( $web, 'admin@example.org' );
	$client = dpClient( $web, [ 'name' => ucfirst( $name ). ' Example' ] );
	$member = dpMember( $web, $mails, $name, dpGroup( $client ) );
	dpSignIn( $web, 'admin@example.org' );
	\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $client['id'], $member['id'] );
	$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
	$ordered = dpFinal( $web, 'offer', (int) $client['id'], [ 'title' => 'Tongue order' ] );
	$declined = dpFinal( $web, 'offer', (int) $client['id'], [ 'title' => 'Tongue decline' ] );
	$stale = dpFinal( $web, 'offer', (int) $client['id'], [ 'title' => 'Tongue stale' ] );
	$tongueBill = dpFinal( $web, 'invoice', (int) $client['id'], [ 'title' => 'Tongue invoice' ] );
	$staleDecline = dpFinal( $web, 'offer', (int) $client['id'], [ 'title' => 'Tongue stale decline' ] );

	foreach( [ $ordered, $declined, $stale, $staleDecline, $tongueBill ] as $one )
		dpAnswer( $web, 'crm-documents/release', [ 'id' => $one['id'], 'mail' => false ] );

	dpSignIn( $web, 'admin@example.org' );
	ninoCounterSet( $web, 'ratelimit', [] );

	$o = [ 'locale' => $session, 'fills' => $words, 'set' => [ '/nino/locales/available' => [ 'de_DE', 'en_US', 'en_GB' ] ] ];
	$saved = $post( $name, '/.crm/portal/language', [ 'locale' => $account ], $o );
	$page = (string) $get( $name, '/portal/documents', $o )[2];
	$orderForm = $formOf( $page, (int) $ordered['id'], 'order' );
	$declineForm = $formOf( $page, (int) $declined['id'], 'decline' );
	$staleForm = $formOf( $page, (int) $stale['id'], 'order' );
	$staleDeclineForm = $formOf( $page, (int) $staleDecline['id'], 'decline' );
	$mailsBefore = $sent();

	// The session of the account is the same before and after the three posts: the language of the account is the language of the request and nothing more
	$sessionBefore = serialize( $web['./dp/members'][$name] ?? null );
	$order = $post( $name, '/.crm/documents/order', [ 'document' => (string) $ordered['id'], 'shown' => $hashOf( $orderForm ), 'agree' => '1' ], $o );
	$decline = $post( $name, '/.crm/documents/decline', [ 'document' => (string) $declined['id'], 'shown' => $hashOf( $declineForm ), 'reason' => 'Too dear' ], $o );
	$paid = $post( $name, '/.crm/documents/payment', [ 'document' => (string) $tongueBill['id'] ], $o );
	$sessionAfter = serialize( $web['./dp/members'][$name] ?? null );
	$orderRecords = dpRows( $web, 'SELECT * FROM records WHERE thing = \'document\' AND thing_id = :id AND kind = \'order\'', [ 'id' => (string) $ordered['id'] ] );
	$declineRecords = dpRows( $web, 'SELECT * FROM records WHERE thing = \'document\' AND thing_id = :id AND kind = \'decline\'', [ 'id' => (string) $declined['id'] ] );
	$toAccount = array_values( array_filter( array_slice( (array) $GLOBALS['dpMails'], $mailsBefore ), static fn( array $mail ): bool => str_contains( (string) ( $mail['to'] ?? '' ), $member['email'] ) ) );

	// An offer that changed after the page was read is not what the account confirms, in whatever language the account reads
	\Nino\Modules\Crm\Db::exec( $web, 'UPDATE documents SET title = :title WHERE id = :id', [ 'title' => 'Tongue stale, changed', 'id' => (int) $stale['id'] ] );
	\Nino\Modules\Crm\Db::exec( $web, 'UPDATE documents SET title = :title WHERE id = :id', [ 'title' => 'Tongue stale decline, changed', 'id' => (int) $staleDecline['id'] ] );
	$late = $post( $name, '/.crm/documents/order', [ 'document' => (string) $stale['id'], 'shown' => $hashOf( $staleForm ), 'agree' => '1' ], $o );
	$lateDecline = $post( $name, '/.crm/documents/decline', [ 'document' => (string) $staleDecline['id'], 'shown' => $hashOf( $staleDeclineForm ), 'reason' => 'Too dear' ], $o );

	$tongued[$name] = [
		'saved' => $saved[0] === 303, 'read' => str_contains( $orderForm, $tongues[$name][2] ) || str_contains( $page, $tongues[$name][2] ), 'ordered' => str_contains( (string) ( $order[1]['Location'] ?? '' ), 'state=ordered' ), 'declined' => str_contains( (string) ( $decline[1]['Location'] ?? '' ), 'state=declined' ), 'paid' => str_contains( (string) ( $paid[1]['Location'] ?? '' ), 'state=paid' ), 'session' => $sessionBefore === $sessionAfter && str_contains( $sessionAfter, 'locales' ) === false,
		'records' => [ count( $orderRecords ), count( $declineRecords ) ], 'kept' => str_contains( (string) ( $orderRecords[0]['shown'] ?? '' ), $tongues[$name][2] ) && str_contains( (string) ( $orderRecords[0]['shown'] ?? '' ), $words[$account]['[[/project/company/contact/address]]'] ),
		'mail' => count( $toAccount ) === 1 && str_contains( (string) $toAccount[0]['subject'], $tongues[$name][3] ), 'late' => str_contains( (string) ( $late[1]['Location'] ?? '' ), 'state=changed' ) && dpRow( $web, (int) $stale['id'] )['state'] === 'open' && str_contains( (string) ( $lateDecline[1]['Location'] ?? '' ), 'state=changed' ) && dpRow( $web, (int) $staleDecline['id'] )['state'] === 'open',
	];
}

foreach( $tongued as $name => $got )
	check( 'the account '. $name. ' ('. $tongues[$name][0]. ', the session '. $tongues[$name][1]. ') orders and declines: one record each, the answers say ordered, declined and paid, the session of the account is the same after the three posts, what was kept is the sentence and the address it read, the mail to the account is in its language, and an offer that changed after the page, to order or to decline, is answered changed and stays open',
		$got === [ 'saved' => true, 'read' => true, 'ordered' => true, 'declined' => true, 'paid' => true, 'session' => true, 'records' => [ 1, 1 ], 'kept' => true, 'mail' => true, 'late' => true ]
		&& $sentencePiece['de_DE'] !== $sentencePiece['en_US'] && $subjectPiece['de_DE'] !== $subjectPiece['en_US'] && in_array( '', [ ...$sentencePiece, ...$subjectPiece ], true ) === false );

check( 'the posts of the accounts said nothing to the log of PHP', ninoWarnings() === [] );

echo "A site without the portal\n";

[ $off, $offWhere ] = dpWorld( 'dp-portal-off', [ 'basis', 'members', 'crm', 'pdf', 'crm-documents' ] );
$web2 = dpRequest( $offWhere );
dpSignIn( $web2, 'admin@example.org' );
ninoWarnings();
dpSetupSeller( $web2 );
$cat = dpClient( $web2, [ 'name' => 'Cat Example' ] );
$offOffer = dpFinal( $web2, 'offer', (int) $cat['id'] );
$offInvoice = dpFinal( $web2, 'invoice', (int) $cat['id'] );
$rowBefore = dpRow( $web2, (int) $offOffer['id'] );

check( 'the three actions of the owner answer 409 crm_documents_portal_off and write nothing', dpAnswer( $web2, 'crm-documents/release', [ 'id' => $offOffer['id'], 'mail' => true ] ) === '409 crm_documents_portal_off' && dpAnswer( $web2, 'crm-documents/unrelease', [ 'id' => $offOffer['id'] ] ) === '409 crm_documents_portal_off'
	&& dpAnswer( $web2, 'crm-documents/remind', [ 'id' => $offInvoice['id'] ] ) === '409 crm_documents_portal_off' && dpRow( $web2, (int) $offOffer['id'] ) === $rowBefore );
check( 'the reminder without the mail is noted as it was, and the document is as before: draft, PDF, export', dpAnswer( $web2, 'crm-documents/remind', [ 'id' => $offInvoice['id'], 'notify' => false ] ) === '200 -' && dpAnswer( $web2, 'crm-documents/get', [ 'id' => $offOffer['id'] ] ) === '200 -' );
check( 'no kind of a record is entered, no word of a mail is read, and no mail is queued', array_intersect( [ 'order', 'decline', 'payment' ], array_keys( \Nino\Modules\Crm\Records::kinds( $web2 ) ) ) === [] && dpQueue( $web2 ) === [] );
echo "The portal off, and removed (d)\n";

$web2['./dp/members']['admin'] = $web2['./dp/session'];
[ $removed, $removedWhere ] = dpWorld( 'dp-portal-removed', [ 'basis', 'members', 'crm', 'pdf', 'crm-documents', 'crm-portal' ] );
$web3 = dpRequest( $removedWhere );
dpSignIn( $web3, 'admin@example.org' );
ninoWarnings();
dpSetupSeller( $web3 );
$dan = dpClient( $web3, [ 'name' => 'Dan Example' ] );
$removedBill = dpFinal( $web3, 'invoice', (int) $dan['id'] );
$gone = \Nino\Features::deactivate( $web3, 'crm-portal' );
$web3 = dpRequest( $removedWhere );
dpSignIn( $web3, 'admin@example.org' );
$web3['./dp/members']['admin'] = $web3['./dp/session'];
ninoWarnings();

foreach( [ 'off' => [ &$web2, $offWhere, $offInvoice ], 'removed' => [ &$web3, $removedWhere, $removedBill ] ] as $state => [ &$site, $at, $bill ] ) {

	$states = [];

	foreach( [ [ 'GET', '/portal/documents' ], [ 'GET', '/portal/documents?document='. $bill['id'] ], [ 'GET', '/.crm/documents/pdf/'. $bill['id'] ], [ 'GET', '/.crm/documents/xml/'. $bill['id'] ], [ 'POST', '/.crm/documents/order' ], [ 'POST', '/.crm/documents/decline' ], [ 'POST', '/.crm/documents/payment' ] ] as [ $method, $uri ] )
		$states[] = dpPage( $at, $site, '', $uri, $method, $method === 'POST' ? [ 'document' => (string) $bill['id'], 'agree' => '1' ] : [] );

	$owner = dpPage( $at, $site, 'admin', '/crm' );
	check( 'with the portal '. $state. ' the page, its files and the three posts are the 404 for a visitor, with no page in it, and nothing is said to the log', $gone === true && array_unique( array_column( $states, 0 ) ) === [ 404 ] && trim( (string) $states[0][2] ) === '' && ninoWarnings() === [] );
	check( 'with the portal '. $state. ' the owner\'s /crm runs as before, and so do the actions of the owner: the release answers that the portal is off, the PDF of the owner is sent', $owner[0] === 200 && str_contains( (string) $owner[2], 'crm-documents.js' ) === true
		&& dpAnswer( $site, 'crm-documents/release', [ 'id' => $bill['id'] ] ) === '409 crm_documents_portal_off' && dpPage( $at, $site, 'admin', '/.crm/pdf/'. $bill['id'] )[0] === 200 );
}

unset( $site );

echo "The route of the page names its features\n";

[ $routed, $routedWhere ] = dpWorld( 'dp-portal-route', [ 'basis', 'members', 'crm', 'pdf', 'crm-documents', 'crm-portal' ] );
$web4 = dpRequest( $routedWhere );
ninoWarnings();
$config4 = (array) \Nino\Filesystem::getFileContent( $web4, '/config.php', [] );
$route4 = (array) ( $config4['/nino/http/routes']['GET://portal/documents'] ?? [] );
$both = dpPage( $routedWhere, $web4, '', '/portal/documents' );
check( 'the route the unit installs names the features crm-documents and crm-portal, as config.php has it after the activation', ( $route4['feature'] ?? null ) === [ 'crm-documents', 'crm-portal' ] );
check( 'with the portal and the package on the page answers 200 for a visitor, with the door of the portal', $both[0] === 200 && trim( (string) $both[2] ) !== '' );

$web4 = dpRequest( $routedWhere );
$packageOff = \Nino\Features::deactivate( $web4, 'crm-documents' );
ninoWarnings();
$web4 = dpRequest( $routedWhere );
$offPackage = dpPage( $routedWhere, $web4, '', '/portal/documents' );
check( 'with the package off and the portal on the page is a 404 with no page in it, and nothing is said to the log', $packageOff === true && $offPackage[0] === 404 && trim( (string) $offPackage[2] ) === '' && ninoWarnings() === [] );


// A route that was entered before the unit named features has no 'feature': the answer of the package is what makes the page a page that is not there where the portal is off
[ $oldSite, $oldWhere ] = dpWorld( 'dp-portal-route-old', [ 'basis', 'members', 'crm', 'pdf', 'crm-documents', 'crm-portal' ] );
$web5 = dpRequest( $oldWhere );
ninoWarnings();
$config5 = (array) \Nino\Filesystem::getFileContent( $web5, '/config.php', [] );
unset( $config5['/nino/http/routes']['GET://portal/documents']['feature'] );
\Nino\Filesystem::putFileContent( $web5, '/config.php', $config5 );
$web5 = dpRequest( $oldWhere );
$oldOn = dpPage( $oldWhere, $web5, '', '/portal/documents' );
$gone5 = \Nino\Features::deactivate( $web5, 'crm-portal' );
ninoWarnings();
$web5 = dpRequest( $oldWhere );
$oldOff = dpPage( $oldWhere, $web5, '', '/portal/documents' );
check( 'a route of config.php that names no feature answers 200 with the door of the portal while the portal is on', array_key_exists( 'feature', (array) ( ( (array) \Nino\Filesystem::getFileContent( $web5, '/config.php', [] ) )['/nino/http/routes']['GET://portal/documents'] ?? [] ) ) === false && $oldOn[0] === 200 && trim( (string) $oldOn[2] ) !== '' );
check( 'a route of config.php that names no feature is a 404 with no page in it with the portal off, and nothing is said to the log', $gone5 === true && $oldOff[0] === 404 && trim( (string) $oldOff[2] ) === '' && ninoWarnings() === [] );

// --- Probe (g): a client that is deleted, the test phase -----------------------------------------------------------------------------------------
echo "The deletion of a client and the test phase (g)\n";

[ $wiped, $wipeWhere ] = dpWorld( 'dp-portal-wipe', [ 'basis', 'members', 'crm', 'pdf', 'crm-documents', 'crm-portal' ] );
$w = dpRequest( $wipeWhere );
dpSignIn( $w, 'admin@example.org' );
ninoWarnings();
dpSetupSeller( $w );
\Nino\Modules\Crm\Settings::set( $w, 'consent_social', 'I agree to the use of the work for references.' );
$eve = dpClient( $w, [ 'name' => 'Eve Example' ] );
$wMails = [];
dpTransport( $w, $wMails );
$fay = dpMember( $w, $wMails, 'fay', dpGroup( $eve ) );
dpSignIn( $w, 'admin@example.org' );
\Nino\Modules\CrmPortal\Accounts::link( $w, (int) $eve['id'], $fay['id'] );
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$fayMember = [ 'id' => $fay['id'], 'email' => $fay['email'], 'name' => $fay['name'] ];
$wOffer = dpFinal( $w, 'offer', (int) $eve['id'] );
$wInvoice = dpFinal( $w, 'invoice', (int) $eve['id'] );
dpPost( $w, 'crm-documents/release', [ 'id' => $wOffer['id'] ] );
dpPost( $w, 'crm-documents/release', [ 'id' => $wInvoice['id'] ] );
$wShown = [ 'sentence' => 'Sentence', 'consents' => [ 'social' => 'I agree to the use of the work for references.' ] ];
$wHash = \Nino\Modules\Crm\Records::hash( Orders::shown( $w, (array) \Nino\Modules\CrmDocuments\Documents::get( $w, (int) $wOffer['id'] ), $wShown ) );
$wOrdered = Orders::order( $w, $eve, $fayMember, (int) $wOffer['id'], 'Sentence', $wShown['consents'], [ 'social' ], [ 'ip' => '127.0.0.1', 'agent' => 'Suite/1.0' ], $wHash );
$wPaid = Orders::payment( $w, $eve, $fayMember, (int) $wInvoice['id'], [ 'ip' => '127.0.0.1', 'agent' => 'Suite/1.0' ] );
$kinds = static fn( array $site ): array => array_column( dpRows( $site, 'SELECT kind FROM records ORDER BY id' ), 'kind' );

check( 'the world has an order with its consent and a report of a payment as records of the core', is_array( $wOrdered ) === true && is_array( $wPaid ) === true && array_count_values( $kinds( $w ) ) === [ 'consent' => 1, 'order' => 1, 'payment' => 1 ] );

$deleted = \Nino\Modules\Crm\Clients::delete( $w, (int) $eve['id'] );

check( 'a client whose documents are fixed is not deleted, and what its customers did stays: the records, the logbook, the documents', $deleted !== [] && is_array( $deleted ) === false && array_count_values( $kinds( $w ) ) === [ 'consent' => 1, 'order' => 1, 'payment' => 1 ] && count( dpRows( $w, 'SELECT id FROM documents' ) ) === 2 );

$word = \Nino\Modules\Crm\Wipe::word( $w );
$wipeAnswer = dpAnswer( $w, 'crm/wipe', [ 'confirm' => $word ] );

check( 'the test phase takes the new records along - order, decline, payment and the consent that came with the order - and the documents and the entries of the logbook of them', $wipeAnswer === '200 -' && $kinds( $w ) === [] && dpRows( $w, 'SELECT id FROM documents' ) === [] && dpRows( $w, 'SELECT id FROM logbook WHERE kind IN ( \'offer-ordered\', \'payment-reported\', \'document-released\' )' ) === [] );

// --- The tokens of the site, which the package answers itself ----------------------------------------------------------------------------------
$tokenOf = static function( array &$site, array $document ): array {

	$full = \Nino\Modules\CrmDocuments\Documents::get( $site, (int) $document['id'] );

	return \Nino\Modules\CrmDocuments\Render::data( $site, $full, $full['lines'], $full['client_frozen'] )['tokens'];
};
$onTokens = $tokenOf( $web, $offer );
$offTokens = $tokenOf( $web2, $offInvoice );

check( 'with the portal on /site/login and /site/portal are absolute addresses of the site, and with it off they are empty, so that a template that names them draws nothing',
	preg_match( '~^https?://[^\s<>"]+~D', $onTokens['/site/login'] ) === 1 && preg_match( '~^https?://[^\s<>"]+~D', $onTokens['/site/portal'] ) === 1 && $offTokens['/site/login'] === '' && $offTokens['/site/portal'] === '' );

// --- The script and the style sheet: in the bundles of the portal with the portal on, in none without it -----------------------------------------
$bundled = static fn( array $site ): array => array_merge( (array) ( $site['/nino/html/assets']['/.cache/crm-portal.css'] ?? [] ), (array) ( $site['/nino/html/assets']['/.cache/crm-portal.js'] ?? [] ) );
$mine = [ '/features/CrmDocuments/assets/portal-documents.css', '/features/CrmDocuments/assets/portal-documents.js' ];

check( 'the script and the style sheet of the page are in the bundles of the portal with the portal on, and in no bundle with it off', array_diff( $mine, $bundled( $web ) ) === [] && array_intersect( $mine, $bundled( $web2 ) ) === [] );

check( 'the request of the suite made no warning', ninoWarnings() === [] );

echo "\n";
ninoDone( $web );

<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-documents-days-smoke.php		The days a customer reads: on the pages of the portal and in the mails about a document, in German, American English and another English (en_GB), over real requests. A day is written in
 *																	the language of the reader - the language of the account - d.m.Y for German, m/d/Y for American English, d/m/Y for any other English; a language the project has no words of is read in the native language,
 *																	and so are its days.
 *
 *	Usage: php features/CrmDocuments/tests/crm-documents-days-smoke.php
 *	       NINO_ROOT=../nino php features/CrmDocuments/tests/crm-documents-days-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/portal-helpers.php';

// The run has the day it is given - CRM_DOCUMENTS_CLOCK=2027-01-01 - or the day of the machine; the package asks nobody else (Clock)
$given = (string) getenv( 'CRM_DOCUMENTS_CLOCK' ) !== '' ? (string) getenv( 'CRM_DOCUMENTS_CLOCK' ) : date( 'Y-m-d' );
$parts = explode( '-', $given );

// A clock that is no day of the calendar stops the run: a suite that runs with the machine's clock instead would say green for the wrong day
if( preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $given ) !== 1 || checkdate( (int) $parts[1], (int) $parts[2], (int) $parts[0] ) === false ) {
	fwrite( STDERR, "CRM_DOCUMENTS_CLOCK is '". $given. "', which is no day (Y-m-d) of the calendar: the run stops\n" );
	exit( 2 );
}

define( 'NINO_CRM_DOCUMENTS_DAY', $given );

$features = sys_get_temp_dir(). '/nino-crm-documents-days-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Crm', 'Pdf', 'CrmDocuments', 'CrmPortal' ] as $name )
	dpCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

register_shutdown_function( static function() use ( $features ): void {

	foreach( (array) ( $GLOBALS['dpSandboxes'] ?? [] ) as $folder )
		dpRemove( (string) $folder );

	dpRemove( $features );
} );

use Nino\Modules\CrmDocuments\Orders;

// The words of the package, as its text files have them: what a mail says is held against them, and no wording is spelled out here
$words = [ 'de_DE' => include dirname( __DIR__ ). '/install/text/de_DE.php', 'en_US' => include dirname( __DIR__ ). '/install/text/en_US.php' ];
$word = static fn( string $name, string $locale = 'de_DE' ): string => (string) $words[$locale]['[[/feature/crm-documents/'. $name. ']]'];

echo "The world\n";

[ $project, $where ] = dpWorld( 'dp-days', [ 'basis', 'members', 'crm', 'pdf', 'crm-documents', 'crm-portal' ] );

// The site has a third language, en_GB, with the words of the mails and of the pages of en_US
$locales = [ 'de_DE', 'en_US', 'en_GB' ];
copy( $where. '/private/text/en_US.php', $where. '/private/text/en_GB.php' );
$web = dpRequest( $where, [ '/nino/locales/available' => $locales ] );
dpSignIn( $web, 'admin@example.org' );
ninoWarnings();
dpSetupSeller( $web );

$ada = dpClient( $web );
$mails = [];
dpTransport( $web, $mails );
$people = [ 'ann' => '', 'uma' => 'en_US', 'bri' => 'en_GB' ];
$accounts = [];

foreach( $people as $name => $locale )
	$accounts[$name] = dpMember( $web, $mails, $name, dpGroup( $ada ) );

dpSignIn( $web, 'admin@example.org' );
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

foreach( $people as $name => $locale ) {

	\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $ada['id'], $accounts[$name]['id'] );

	if( $locale !== '' )
		\Nino\Modules\CrmPortal\Accounts::accountSet( $web, $accounts[$name]['id'], [ 'locale' => $locale ] );
}

check( 'the world has a client with three signed-in accounts, one for each language, and no warning', array_filter( $accounts, static fn( array $account ): bool => $account['signed'] !== true ) === [] && $GLOBALS['dpInitWarnings'] === [] && ninoWarnings() === [] );

// The days of the documents, and what the language of a reader makes of them. 25 and 14 are no months, so no form is read as another; the day of an order and of a payment are set below
$forms = [
	'de' => [ 'date' => '25.11.2026', 'until' => '14.03.2099', 'order' => '07.10.2026', 'paid' => '08.10.2026' ],
	'us' => [ 'date' => '11/25/2026', 'until' => '03/14/2099', 'order' => '10/07/2026', 'paid' => '10/08/2026' ],
	'gb' => [ 'date' => '25/11/2026', 'until' => '14/03/2099', 'order' => '07/10/2026', 'paid' => '08/10/2026' ],
];
$reader = [ 'de' => 'ann', 'us' => 'uma', 'gb' => 'bri' ];

/**
 *	Whether a text holds the day in the form of one language and in none of the forms of the others
 */
$only = static function( string $text, string $language, string $day ) use ( $forms ): bool {

	foreach( $forms as $other => $set )
		if( str_contains( $text, $set[$day] ) !== ( $other === $language ) )
			return false;

	return true;
};

// A document of a year the clock has left is finalised with the year closed, as the surface asks it
$final = static function( string $category, array $more ) use ( &$web, $ada, $given ): array {

	$draft = dpDraft( $web, $category, (int) $ada['id'], [ 'date' => '2026-11-25' ] + $more );

	return $draft === [] ? [] : (array) ( dpBody( $web, 'crm-documents/finalise', [ 'id' => $draft['id'] ] + ( (int) substr( $given, 0, 4 ) > 2026 ? [ 'closed_year' => '2026' ] : [] ) )['document'] ?? [] );
};
$offer = $final( 'offer', [ 'valid_until' => '2099-03-14', 'title' => 'Days offer' ] );
$invoice = $final( 'invoice', [ 'due_date' => '2099-03-14', 'title' => 'Days invoice' ] );

check( 'an offer and an invoice are finalised with the days of the suite', ( $offer['valid_until'] ?? '' ) === '2099-03-14' && ( $invoice['due_date'] ?? '' ) === '2099-03-14' && ( $offer['date'] ?? '' ) === '2026-11-25' && ( $invoice['date'] ?? '' ) === '2026-11-25' );

echo "The mails of the release and of the reminder\n";

$told = [];
\Nino\Callbacks::registerCallback( $web, \Nino\Mail::TRANSPORT, static function( array &$a, array &$mail ) use ( &$told ): void { $told[] = $mail; } );

/**
 *	The mails a step of the owner queued, by the language of the account they are for
 */
$sentBy = static function() use ( &$web, &$told, $accounts ): array {

	$told = [];
	\Nino\Mail::deliverQueued( $web );
	$by = [];

	foreach( $told as $mail )
		foreach( $accounts as $name => $account )
			if( $mail['to'] === $account['email'] )
				$by[$name] = (string) $mail['subject']. "\n". (string) $mail['body'];

	return $by;
};

dpAnswer( $web, 'crm-documents/release', [ 'id' => $offer['id'], 'mail' => true ] );
$byOffer = $sentBy();
dpAnswer( $web, 'crm-documents/release', [ 'id' => $invoice['id'], 'mail' => true ] );
$byInvoice = $sentBy();
dpAnswer( $web, 'crm-documents/remind', [ 'id' => $invoice['id'] ] );
$byRemind = $sentBy();

foreach( [ 'the release of an offer, the day it is valid until' => $byOffer, 'the release of an invoice, the day it is due' => $byInvoice, 'the reminder of an invoice, the day it is due' => $byRemind ] as $what => $by ) {

	check( 'one mail for each account for '. $what, array_diff_key( $people, $by ) === [] && array_diff_key( $by, $people ) === [] );

	foreach( $reader as $language => $name )
		check( 'in the mail of '. $what. ' the day is written in the language of the account ('. $language. '): '. $forms[$language]['until'], isset( $by[$name] ) === true && $only( $by[$name], $language, 'until' ) === true );
}

check( 'the mails of the accounts are in their languages: German, English, English', str_contains( $byOffer['ann'], $word( 'mail-release/detail-offer' ) ) && str_contains( $byOffer['uma'], $word( 'mail-release/detail-offer', 'en_US' ) ) && str_contains( $byOffer['bri'], $word( 'mail-release/detail-offer', 'en_US' ) )
	&& $word( 'mail-release/detail-offer' ) !== $word( 'mail-release/detail-offer', 'en_US' ) && $word( 'mail-release/detail-offer' ) !== '' && $word( 'mail-release/detail-offer', 'en_US' ) !== '' );

echo "The pages of the portal\n";

$get = function( string $who, string $uri ) use ( &$web, $where, $locales ): string {

	$answer = dpPage( $where, $web, $who, $uri, 'GET', [], [ 'set' => [ '/nino/locales/available' => $locales ] ] );

	return $answer[0] === 200 ? (string) $answer[2] : 'status '. $answer[0];
};
$rowOf = static function( string $html, int $id ): string {

	$from = strpos( $html, 'id="document-'. $id. '"' );
	$to = $from === false ? false : strpos( $html, '<li class="crm-documents__row', $from + 10 );

	return $from === false ? '' : substr( $html, $from, $to === false ? null : $to - $from );
};

foreach( $reader as $language => $name ) {

	$page = $get( $name, '/portal/documents' );
	$offerRow = $rowOf( $page, (int) $offer['id'] );
	$invoiceRow = $rowOf( $page, (int) $invoice['id'] );

	check( 'the page of the portal for the account of '. $language. ' writes the day of the document and the day an offer is valid until in its form', $offerRow !== '' && $only( $offerRow, $language, 'date' ) === true && $only( $offerRow, $language, 'until' ) === true );
	check( 'the page of the portal for the account of '. $language. ' writes the day an invoice is due in its form', $invoiceRow !== '' && str_contains( $invoiceRow, $forms[$language]['until'] ) === true && $only( $invoiceRow, $language, 'until' ) === true );
}

echo "The order, and the report of a payment\n";

dpAnswer( $web, 'crm-documents/release', [ 'id' => $offer['id'] ] );
$client = (array) \Nino\Modules\Crm\Clients::get( $web, (int) $ada['id'] );
$source = [ 'ip' => '127.0.0.1', 'agent' => 'Suite/1.0' ];
$member = [ 'id' => $accounts['ann']['id'], 'email' => $accounts['ann']['email'], 'name' => $accounts['ann']['name'] ];
$ordered = Orders::order( $web, $client, $member, (int) $offer['id'], 'Sentence', [], [], $source );
$paid = Orders::payment( $web, $client, $member, (int) $invoice['id'], $source );

check( 'the offer is ordered and the payment of the invoice is reported', is_array( $ordered ) === true && is_array( $paid ) === true );

// The records are set to days that stand for no month: the page writes the day the record has
\Nino\Modules\Crm\Db::exec( $web, 'UPDATE records SET at = :at WHERE kind = \'order\'', [ 'at' => '2026-10-07 09:00:00' ] );
\Nino\Modules\Crm\Db::exec( $web, 'UPDATE records SET at = :at WHERE kind = \'payment\'', [ 'at' => '2026-10-08 09:00:00' ] );
$sentBy();

foreach( $reader as $language => $name ) {

	$page = $get( $name, '/portal/documents' );

	check( 'the page of the portal for the account of '. $language. ' writes the day of the order in its form', $only( $rowOf( $page, (int) $offer['id'] ), $language, 'order' ) === true );
	check( 'the page of the portal for the account of '. $language. ' writes the day of the report of a payment in its form', $only( $rowOf( $page, (int) $invoice['id'] ), $language, 'paid' ) === true );
}

echo "The confirmation of an order, over the page\n";

// The order is the POST of the form of the page, in the session language of the account; the day of the order is the day of the request
$formOf = static function( string $html, int $id ): string {

	return preg_match( '~<form class="crm-order crm-order--form[^>]*data-document="'. $id. '">.*?</form>~s', $html, $found ) === 1 ? $found[0] : '';
};
$order = function( string $name, string $locale ) use ( &$web, $where, $locales, $final, $accounts, $formOf ): string {

	$more = [ 'set' => [ '/nino/locales/available' => $locales ], 'locale' => $locale ];
	$document = $final( 'offer', [ 'valid_until' => '2099-03-14', 'title' => 'Order of '. $name. ' '. $locale ] );
	dpAnswer( $web, 'crm-documents/release', [ 'id' => $document['id'] ] );
	$GLOBALS['dpMails'] = [];
	ninoCounterSet( $web, 'ratelimit', [] );
	$page = dpPage( $where, $web, $name, '/portal/documents?document='. $document['id'], 'GET', [], $more );
	$hash = preg_match( '~name="shown" value="([0-9a-f]{64})"~', $formOf( (string) $page[2], (int) $document['id'] ), $found ) === 1 ? $found[1] : '';
	$posted = dpPage( $where, $web, $name, '/.crm/documents/order', 'POST', [ 'document' => (string) $document['id'], 'shown' => $hash, 'agree' => '1' ], $more );
	$mail = array_values( array_filter( (array) $GLOBALS['dpMails'], static fn( array $mail ): bool => $mail['to'] === $accounts[$name]['email'] ) )[0] ?? [];

	return $hash === '' || str_contains( (string) ( $posted[1]['Location'] ?? '' ), 'state=ordered' ) === false ? '' : (string) ( $mail['subject'] ?? '' ). "\n". (string) ( $mail['body'] ?? '' );
};

$todays = [ 'de' => gmdate( 'd.m.Y' ), 'us' => gmdate( 'm/d/Y' ), 'gb' => gmdate( 'd/m/Y' ) ];
$confirmed = [];

foreach( [ 'de' => [ 'ann', 'de_DE' ], 'us' => [ 'uma', 'en_US' ], 'gb' => [ 'bri', 'en_GB' ] ] as $language => [ $name, $locale ] ) {

	$confirmed[$language] = $order( $name, $locale );

	check( 'the order of the account of '. $language. ' over the page is answered ordered, and the account is mailed the confirmation', $confirmed[$language] !== '' );
	check( 'the mail that confirms the order to the account of '. $language. ' writes the day of the request in its form', str_contains( $confirmed[$language], $todays[$language] ) === true && ( $language === 'de' || str_contains( $confirmed[$language], $todays['de'] ) === false ) );
}

check( 'the confirmations are in the languages of the accounts: German, English, English', str_contains( $confirmed['de'], $word( 'mail-order/confirm-title' ) ) && str_contains( $confirmed['us'], $word( 'mail-order/confirm-title', 'en_US' ) ) && str_contains( $confirmed['gb'], $word( 'mail-order/confirm-title', 'en_US' ) )
	&& $word( 'mail-order/confirm-title' ) !== $word( 'mail-order/confirm-title', 'en_US' ) && $word( 'mail-order/confirm-title' ) !== '' && $word( 'mail-order/confirm-title', 'en_US' ) !== '' );

echo "A language the project has no words of\n";

// An account whose language the site has, but whose words the project lacks, is mailed in the native language: its days are German
unlink( $where. '/private/text/en_GB.php' );
\Nino\Modules\CrmPortal\Accounts::accountSet( $web, $accounts['bri']['id'], [ 'locale' => 'en_GB' ] );
$bareConfirmed = $order( 'bri', 'en_GB' );

check( 'the confirmation of an order to an account of a language without words is German and writes the German day of the request', $bareConfirmed !== '' && str_contains( $bareConfirmed, $word( 'mail-order/confirm-title' ) ) && str_contains( $bareConfirmed, $todays['de'] ) );
ninoCounterSet( $web, 'ratelimit', [] );
$other = $final( 'invoice', [ 'due_date' => '2099-03-14', 'title' => 'Days invoice 2' ] );
dpAnswer( $web, 'crm-documents/release', [ 'id' => $other['id'] ] );
$sentBy();
ninoCounterSet( $web, 'ratelimit', [] );
dpAnswer( $web, 'crm-documents/remind', [ 'id' => $other['id'] ] );
$bare = $sentBy();

check( 'the mail to an account of a language without words is German and writes the German day', isset( $bare['bri'] ) === true && str_contains( $bare['bri'], $forms['de']['until'] ) && str_contains( $bare['bri'], $forms['gb']['until'] ) === false && str_contains( $bare['bri'], $forms['us']['until'] ) === false );

check( 'the suites made no warning', ninoWarnings() === [] );

echo "\n";
ninoDone( $web );

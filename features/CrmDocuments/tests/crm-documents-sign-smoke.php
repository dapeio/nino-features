<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-documents-sign-smoke.php		The part of CrmDocuments that asks for signatures through Sign, over real requests: the three actions (rights, refusals, the link that is the answer's and nobody else's, the claim of a request by one UPDATE and the second process that
 *																	loses it), what Sign tells (the callbacks that write only by the id of a request, the overlay of the live state that writes nothing), the page of Sign as a page of the portal, the row, the note and the entry of the start page, the hold of the deletion of a client (signed,
 *																	Sign off, an index that cannot be read) and the step of the test phase.
 *
 *	Usage: php features/CrmDocuments/tests/crm-documents-sign-smoke.php
 *	       NINO_ROOT=../nino php features/CrmDocuments/tests/crm-documents-sign-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/portal-helpers.php';

// The same file is the second process of a race: it is started with 'worker' and the features directory of the run
$worker = ( $argv[1] ?? '' ) === 'worker';

if( $worker === true )
	$features = (string) $argv[2];
else {
	$features = sys_get_temp_dir(). '/nino-crm-documents-sign-'. bin2hex( random_bytes( 6 ) );
	mkdir( $features, 0755, true );

	foreach( [ 'Basis', 'Members', 'Crm', 'Pdf', 'Sign', 'CrmDocuments', 'CrmPortal' ] as $name )
		dpCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );
}

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-documents-sign-smoke.php names its own features directory\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

$signals = sys_get_temp_dir(). '/nino-crm-documents-sign-signals-'. bin2hex( random_bytes( 6 ) );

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
use Nino\Modules\CrmDocuments\Signing;

// The words of the feature, as its text files have them: what a page says is held against them, and no wording is spelled out here. $word() is the text of a key with its
// placeholders filled, $piece() the longest run of it between its placeholders - what a page shows of it whatever is put in
$words = [ 'de_DE' => include dirname( __DIR__ ). '/install/text/de_DE.php', 'en_US' => include dirname( __DIR__ ). '/install/text/en_US.php' ];
$word = static fn( string $name, array $with = [], string $locale = 'de_DE' ): string => strtr( (string) $words[$locale]['[[/feature/crm-documents/'. $name. ']]'], $with );
$piece = static function( string $name, string $locale = 'de_DE' ) use ( $words ): string {
	$parts = preg_split( '~\{[a-z-]+\}|%[sdn]~', (string) $words[$locale]['[[/feature/crm-documents/'. $name. ']]'] ) ?: [ '' ];
	usort( $parts, static fn( string $a, string $b ): int => strlen( $b ) <=> strlen( $a ) );
	return trim( $parts[0] );
};

/**
 *	The id a request that is made says, or why not: the answer of an ask for a signature as the process of a race has it
 */
function sgAsk( array &$web, int $document, string $account ): string {

	try {
		$answer = Signing::request( $web, $document, $account, null, false );
	}
	catch( \PDOException $e ) {
		return \Nino\Modules\Crm\Db::occupied( $e ) === true ? 'busy' : 'thrown';
	}

	return is_array( $answer ) === true ? 'made' : $answer;
}

/**
 *	A request of the owner with the routes of the project, as the server has them: the address of a page of the portal is known to it
 */
function sgWeb( string $where ): array {

	$probe = dpRequest( $where );
	$config = (array) \Nino\Filesystem::getFileContent( $probe, '/config.php', [] );

	return dpRequest( $where, [ '/nino/http/routes' => (array) ( $config['/nino/http/routes'] ?? [] ), '/nino/features' => (array) ( $config['/nino/features'] ?? [] ) ] );
}

/**
 *	Whether the package listens to an event of Sign: a callback of its Signing class is entered for it
 */
function sgListens( array $site, string $event ): bool {

	foreach( (array) ( $site['./nino/callbacks'][$event] ?? [] ) as $prio )
		foreach( (array) $prio as $callback )
			if( is_array( $callback ) === true && ( $callback[0] ?? '' ) === \Nino\Modules\CrmDocuments\Signing::class )
				return true;

	return false;
}

/**
 *	An action of the owner over the endpoint, with the counters of the limits of the mails as they are on a fresh day: the suite asks more often than a person does
 */
function sgPost( array &$web, string $action, array $data = [], array $o = [] ): array {

	foreach( [ 'ratelimit', 'sign-tries', 'members-tries' ] as $counter )
		ninoCounterSet( $web, $counter, [] );

	return dpPost( $web, $action, $data, $o );
}

/**
 *	Sign the owner in as an account of the suite that has the permissions it is given
 */
function sgUser( array &$web, string $email, array $perms ): void {

	if( \Nino\Auth::getUser( $web, $email ) === false )
		\Nino\Auth::insertUser( $web, $email, 'sign password', $perms );

	$_SESSION = [];
	unset( $web['./nino/auth/current'] );
	\Nino\Auth::loginUser( $web, $email, 'sign password' );
	$web['./dp/session'] = $_SESSION;
	$web['./dp/auth'] = $web['./nino/auth/current'] ?? null;
}

/**
 *	The token of the link a mail carries, the last mail to the address
 */
function sgToken( array $mails, string $to ): string {

	foreach( array_reverse( $mails ) as $mail )
		if( ( $mail['to'] ?? '' ) === $to && preg_match( '~\.sign\?t=([A-Za-z0-9_-]+)~', (string) ( $mail['body'] ?? '' ), $found ) === 1 )
			return $found[1];

	return '';
}

/**
 *	The token of a link the answer of the action carries
 */
function sgLinkToken( mixed $link ): string {

	return is_string( $link ) === true && preg_match( '~\.sign\?t=([A-Za-z0-9_-]+)~', $link, $found ) === 1 ? $found[1] : '';
}

/**
 *	The requests of Sign by id
 */
function sgRequests( array &$web ): array {

	return array_column( \Nino\Modules\Sign::requests( $web ), null, 'id' );
}

/**
 *	How many mails went to an address
 */
function sgMailed( array $mails, string $to ): int {

	return count( array_filter( $mails, static fn( array $mail ): bool => ( $mail['to'] ?? '' ) === $to ) );
}

/**
 *	A document that asks for a signature: a privacy document, finalised
 */
function sgDocument( array &$web, int $client, string $title = '' ): array {

	return dpFinal( $web, 'privacy', $client, $title === '' ? [] : [ 'title' => $title ] );
}

// --- The second process of the race ------------------------------------------------------------------------------------------

if( $worker === true ) {

	$whereOf = (string) $argv[3];
	$go = (string) $argv[4];
	$web = dpRequest( $whereOf );
	$_SERVER['REMOTE_ADDR'] = '127.0.0.2';
	touch( $go. '-up' );

	while( is_file( $go. '-go' ) === false )
		usleep( 200 );

	echo json_encode( [ 'answer' => sgAsk( $web, (int) getenv( 'SG_DOCUMENT' ), (string) getenv( 'SG_ACCOUNT' ) ), 'warnings' => ninoWarnings() ] );
	exit( 0 );
}

echo "The world\n";

[ $project, $where ] = dpWorld( 'sg-portal', [ 'basis', 'members', 'crm', 'pdf', 'sign', 'crm-documents', 'crm-portal' ] );
$web = sgWeb( $where );
dpSignIn( $web, 'admin@example.org' );
ninoWarnings();
dpSetupSeller( $web );
\Nino\Features::saveSettings( $web, 'pdf', [ 'tags' => [ 'contract', 'privacy', 'offer', 'invoice', 'information', 'credit' ] ] );

$ada = dpClient( $web );
$bea = dpClient( $web, [ 'name' => 'Bea Example' ] );
$mails = [];
dpTransport( $web, $mails );
$ann = dpMember( $web, $mails, 'ann', dpGroup( $ada ) );
$cat = dpMember( $web, $mails, 'cat', dpGroup( $ada ) );
$bob = dpMember( $web, $mails, 'bob', dpGroup( $bea ) );
dpSignIn( $web, 'admin@example.org' );
\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $ada['id'], $ann['id'] );
\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $ada['id'], $cat['id'] );
\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $bea['id'], $bob['id'] );
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

check( 'the world has two clients, three accounts that are signed in and linked, and the features that the actions need', $ann['signed'] === true && $cat['signed'] === true && $bob['signed'] === true
	&& \Nino\Modules\Crm::featureOn( $web, 'sign' ) === true && \Nino\Modules\Crm::featureOn( $web, 'crm-portal' ) === true );
check( 'the world is made without a warning', $GLOBALS['dpInitWarnings'] === [] && ninoWarnings() === [] );

$index = Db::row( $web, 'SELECT sql FROM sqlite_master WHERE type = \'index\' AND name = \'documents_sign\'' );

check( 'a new file has the index of the signatures, and it holds only the documents that have a request', str_contains( (string) ( $index['sql'] ?? '' ), 'sign_id' ) === true && str_contains( (string) ( $index['sql'] ?? '' ), 'WHERE' ) === true );

$offer = dpFinal( $web, 'offer', (int) $ada['id'] );
$draft = dpDraft( $web, 'privacy', (int) $ada['id'] );
$p1 = sgDocument( $web, (int) $ada['id'], 'Privacy of Ada' );
$p2 = sgDocument( $web, (int) $ada['id'], 'Second privacy' );

check( 'an offer, a draft and two finalised privacy documents are made', $offer !== [] && $draft !== [] && $draft['state'] === 'draft' && $p1['state'] === 'open' && $p2['state'] === 'open' && $p1['sign_id'] === '' );

echo "The actions and their rights\n";

$names = [ 'crm-documents/sign', 'crm-documents/sign-remind', 'crm-documents/sign-cancel' ];
$asks = [ 'crm-documents/sign' => [ 'id' => $p1['id'], 'account' => $ann['id'] ], 'crm-documents/sign-remind' => [ 'id' => $p1['id'] ], 'crm-documents/sign-cancel' => [ 'id' => $p1['id'] ] ];

dpSignIn( $web, 'plain@example.org' );

$denied = array_map( static function( string $name ) use ( &$web, $asks ): string { return dpAnswer( $web, $name, $asks[$name] ); }, $names );

dpSignIn( $web, 'admin@example.org' );
$noToken = array_map( static function( string $name ) use ( &$web, $asks ): int { return dpPost( $web, $name, $asks[$name], [ 'token' => '' ] )[0]; }, $names );



check( 'an account without the permission of the CRM is refused by each of the three actions, and so is a post without its token: nothing is asked of Sign', count( array_filter( $denied, static fn( string $answer ): bool => str_starts_with( $answer, '403' ) ) ) === 3
	&& array_unique( $noToken ) === [ 403 ] && \Nino\Modules\Sign::requests( $web ) === [] && sgMailed( $mails, 'ann@example.org' ) === 1 );

$ask = static fn( array $more ): string => dpCode( sgPost( $web, 'crm-documents/sign', $more ) );

check( 'a request that is none is refused with its code and nothing is asked: no id, no such document, an offer, a draft, a document that is not signed',
	$ask( [ 'account' => $ann['id'] ] ) === '400 crm_documents_id' && $ask( [ 'id' => 9999, 'account' => $ann['id'] ] ) === '404 crm_documents_unknown' && $ask( [ 'id' => $offer['id'], 'account' => $ann['id'] ] ) === '400 crm_documents_category'
	&& $ask( [ 'id' => $draft['id'], 'account' => $ann['id'] ] ) === '409 crm_documents_state' && \Nino\Modules\Sign::requests( $web ) === [] );
check( 'the days are 1 to 90, whole and plain: 0, 91, a sentence, a number with an exponent and a fraction are the 400 crm_documents_days',
	array_unique( array_map( static fn( string $days ): string => $ask( [ 'id' => $p1['id'], 'account' => $ann['id'], 'days' => $days ] ), [ '0', '91', 'soon', '1e1', '1.5', '-3', '1000' ] ) ) === [ '400 crm_documents_days' ] && \Nino\Modules\Sign::requests( $web ) === [] );
check( 'the account is one of the client of the document: none, an id that has no account, the account of another client and a text that is no id are the 400 crm_documents_account',
	array_unique( array_map( static fn( string $account ): string => $ask( [ 'id' => $p1['id'], 'account' => $account ] ), [ '', 'aaaaaaaaaaaa', $bob['id'], 'ANN', '../ann' ] ) ) === [ '400 crm_documents_account' ] && \Nino\Modules\Sign::requests( $web ) === [] );

echo "A request\n";

$before = sgMailed( $mails, 'ann@example.org' );
$made = sgPost( $web, 'crm-documents/sign', [ 'id' => $p1['id'], 'account' => $ann['id'], 'days' => '7' ] );
$stored = dpRow( $web, (int) $p1['id'] );
$requests = sgRequests( $web );
$request = $requests[$stored['sign_id']] ?? [];

check( 'the document asks the account: the answer says 200, requested, the id of the request and that the mail went out; the row says the same and Sign holds the request of the account', $made[0] === 200 && ( $made[1]['mailed'] ?? false ) === true && ( $made[1]['document']['sign_state'] ?? '' ) === 'requested'
	&& preg_match( '/^[a-f0-9]{12}$/D', (string) $stored['sign_id'] ) === 1 && $stored['sign_state'] === 'requested' && $stored['state'] === 'open' && count( $requests ) === 1 && ( $request['account'] ?? '' ) === $ann['id'] && ( $request['status'] ?? '' ) === 'requested'
	&& sgMailed( $mails, 'ann@example.org' ) === $before + 1 );
check( 'the answer carries no link and the document in it no token: a link that is mailed is in the mail alone', array_key_exists( 'link', (array) $made[1] ) === false && sgToken( $mails, 'ann@example.org' ) !== '' && str_contains( (string) json_encode( $made[1] ), sgToken( $mails, 'ann@example.org' ) ) === false );

$token = sgToken( $mails, 'ann@example.org' );
$twice = sgPost( $web, 'crm-documents/sign', [ 'id' => $p1['id'], 'account' => $cat['id'] ] );

check( 'a document that waits for a signature asks no second time, whoever is asked: the 409 crm_documents_pending, and the request stays the one that was made', dpCode( $twice ) === '409 crm_documents_pending' && count( sgRequests( $web ) ) === 1 && dpRow( $web, (int) $p1['id'] )['sign_id'] === $stored['sign_id'] && sgMailed( $mails, 'cat@example.org' ) === 1 );

$view = dpBody( $web, 'crm-documents/get', [ 'id' => $p1['id'] ] )['document'] ?? [];

check( 'the owner who may manage Sign is given the two links of the PDFs of the request, and they are those of Sign', $view['sign_shown_url'] === '/.sign/pdf?r='. $stored['sign_id']. '&kind=shown' && $view['sign_signed_url'] === '' );

$whole = dpBody( $web, 'crm-documents/get', [ 'id' => $p1['id'] ] );
$wholeOffer = dpBody( $web, 'crm-documents/get', [ 'id' => $offer['id'] ] );

check( 'what the script needs to ask is in the view of a document that is signed: the accounts of its client, by id, with what to call them and whether they are on, and the days the link is good for - and in the view of an offer nothing of it', array_column( (array) ( $whole['accounts'] ?? [] ), 'email', 'id' ) === [ $ann['id'] => 'ann@example.org', $cat['id'] => 'cat@example.org' ]
	&& array_unique( array_column( (array) $whole['accounts'], 'active' ) ) === [ true ] && ( $whole['sign_days'] ?? 0 ) === 14 && array_key_exists( 'accounts', $wholeOffer ) === false && array_key_exists( 'sign_days', $wholeOffer ) === false );

// An account that is switched off is in the view as one that is off: the script offers the accounts that are on
$dan = \Nino\Modules\Members::add( $web, 'dan@example.org', 'Dan', dpGroup( $ada ) );
\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $ada['id'], $dan['id'] );
\Nino\Modules\Members::change( $web, $dan['id'], [ 'active' => false ] );
$offView = dpBody( $web, 'crm-documents/get', [ 'id' => $p1['id'] ] );
\Nino\Modules\Members::remove( $web, $dan['id'] );

check( 'an account that is switched off is in the view with active false, and the ones that are on stay true', array_column( (array) ( $offView['accounts'] ?? [] ), 'active', 'id' ) === [ $ann['id'] => true, $cat['id'] => true, $dan['id'] => false ] );

$mayCrm = [ \Nino\Modules\Crm::MANAGE_PERM ];

sgUser( $web, 'crm@example.org', $mayCrm );

$crmView = dpBody( $web, 'crm-documents/get', [ 'id' => $p1['id'] ] )['document'] ?? [];
$quiet = sgPost( $web, 'crm-documents/sign', [ 'id' => $p2['id'], 'account' => $ann['id'], 'notify' => false ] );
$remindQuiet = sgPost( $web, 'crm-documents/sign-remind', [ 'id' => $p1['id'], 'notify' => false ] );

check( 'an account that may manage the CRM and not Sign sees no link to a PDF of Sign - a page that would answer 404 -, and may not have a link in place of a mail: the 403 crm_documents_link_perm, for the ask and for the reminder, and nothing is asked',
	$crmView['sign_shown_url'] === '' && $crmView['sign_signed_url'] === '' && dpCode( $quiet ) === '403 crm_documents_link_perm' && dpCode( $remindQuiet ) === '403 crm_documents_link_perm' && count( sgRequests( $web ) ) === 1 && dpRow( $web, (int) $p2['id'] )['sign_id'] === '' );

dpSignIn( $web, 'admin@example.org' );

$beforeQuiet = count( $mails );
$quiet = sgPost( $web, 'crm-documents/sign', [ 'id' => $p2['id'], 'account' => $ann['id'], 'notify' => false ] );
$quietToken = sgLinkToken( $quiet[1]['link'] ?? '' );
$after = dpBody( $web, 'crm-documents/get', [ 'id' => $p2['id'] ] )['document'] ?? [];

check( 'without a mail the request is made and the answer carries the link once: nobody is mailed, the document says requested and carries no link, and the link opens the request',
	$quiet[0] === 200 && ( $quiet[1]['mailed'] ?? true ) === false && $quietToken !== '' && count( $mails ) === $beforeQuiet && $after['sign_state'] === 'requested' && str_contains( (string) json_encode( $after ), $quietToken ) === false
	&& ( \Nino\Modules\Sign::requests( $web )[0]['account'] ?? '' ) === $ann['id'] );

echo "The reminder and the taking back\n";

$noRequest = dpCode( sgPost( $web, 'crm-documents/sign-remind', [ 'id' => $offer['id'] ] ) );
$reminded = sgPost( $web, 'crm-documents/sign-remind', [ 'id' => $p1['id'] ] );
$newToken = sgToken( $mails, 'ann@example.org' );
$remindedQuiet = sgPost( $web, 'crm-documents/sign-remind', [ 'id' => $p2['id'], 'notify' => false ] );
$renewed = sgLinkToken( $remindedQuiet[1]['link'] ?? '' );

check( 'a reminder of a document with a request sends the link once more with a new token, so that the old one is dead; without a mail the new link is the answer\'s and nobody else\'s; a document that asked for nothing is the 409 crm_documents_category or state',
	$noRequest === '400 crm_documents_category' && $reminded[0] === 200 && $newToken !== '' && $newToken !== $token && str_contains( (string) json_encode( $reminded[1] ), $newToken ) === false && $remindedQuiet[0] === 200 && $renewed !== '' && $renewed !== $quietToken
	&& array_key_exists( 'link', (array) ( $reminded[1] ?? [] ) ) === false && str_contains( (string) json_encode( dpBody( $web, 'crm-documents/get', [ 'id' => $p2['id'] ] ) ), $renewed ) === false );

$old = dpPage( $where, $web, '', '/.sign?t='. $token );
$new = dpPage( $where, $web, '', '/.sign?t='. $newToken );

check( 'the old link opens nothing and the new one opens the request', $old[0] === 404 && $new[0] === 200 );

$p3 = sgDocument( $web, (int) $ada['id'], 'Third privacy' );

check( 'a document that asked for nothing has nothing to remind or to take back: the 409 crm_documents_state for both', dpCode( sgPost( $web, 'crm-documents/sign-remind', [ 'id' => $p3['id'] ] ) ) === '409 crm_documents_state' && dpCode( sgPost( $web, 'crm-documents/sign-cancel', [ 'id' => $p3['id'] ] ) ) === '409 crm_documents_state' );

$cancelled = sgPost( $web, 'crm-documents/sign-cancel', [ 'id' => $p2['id'] ] );
$p2Row = dpRow( $web, (int) $p2['id'] );

check( 'a request that is taken back is cancelled in Sign and on the document, which asks anew - and a request that was taken back is no request to take back', $cancelled[0] === 200 && ( $cancelled[1]['document']['sign_state'] ?? '' ) === 'cancelled' && $p2Row['sign_state'] === 'cancelled' && ( sgRequests( $web )[$p2Row['sign_id']]['status'] ?? '' ) === 'cancelled'
	&& dpCode( sgPost( $web, 'crm-documents/sign-cancel', [ 'id' => $p2['id'] ] ) ) === '409 crm_documents_state' );

$anew = sgPost( $web, 'crm-documents/sign', [ 'id' => $p2['id'], 'account' => $cat['id'] ] );

check( 'a document whose request was taken back asks anew, another account this time: a new request, the old one stays cancelled', $anew[0] === 200 && dpRow( $web, (int) $p2['id'] )['sign_id'] !== $p2Row['sign_id'] && ( sgRequests( $web )[$p2Row['sign_id']]['status'] ?? '' ) === 'cancelled' && sgMailed( $mails, 'cat@example.org' ) === 2 );

echo "The state that Sign has, laid over the state that was stored\n";

$p4 = sgDocument( $web, (int) $ada['id'], 'Fourth privacy' );
$quiet4 = sgPost( $web, 'crm-documents/sign', [ 'id' => $p4['id'], 'account' => $ann['id'], 'notify' => false ] );
$token4 = sgLinkToken( $quiet4[1]['link'] ?? '' );
dpAs( $web, 'ann' );
$seen = dpPage( $where, $web, 'ann', '/.sign?t='. $token4 );
dpSignIn( $web, 'admin@example.org' );
$row4 = dpRow( $web, (int) $p4['id'] );
$list = dpBody( $web, 'crm-documents/list', [] )['documents'] ?? [];
$listed = array_column( $list, null, 'id' )[(int) $p4['id']] ?? [];
$got = dpBody( $web, 'crm-documents/get', [ 'id' => $p4['id'] ] )['document'] ?? [];

check( 'a request that the member looked at is viewed in the list and in the document, and the row says what it said: nothing is written by a read', $seen[0] === 200 && $row4['sign_state'] === 'requested' && ( $listed['sign_state'] ?? '' ) === 'viewed' && ( $got['sign_state'] ?? '' ) === 'viewed' && dpRow( $web, (int) $p4['id'] ) === $row4 );

\Nino\Modules\Sign::cancel( $web, $row4['sign_id'] );
$got = dpBody( $web, 'crm-documents/get', [ 'id' => $p4['id'] ] )['document'] ?? [];

check( 'a request that was taken back in the panel of Sign is cancelled in the list and the document, and the row still says what it said', ( $got['sign_state'] ?? '' ) === 'cancelled' && dpRow( $web, (int) $p4['id'] ) === $row4 );

$indexFile = $where. '/private/data/sign/requests.php';
$indexKept = (string) file_get_contents( $indexFile );

file_put_contents( $indexFile, '<?php return [];' );
$empty = dpBody( $web, 'crm-documents/get', [ 'id' => $p4['id'] ] )['document'] ?? [];
file_put_contents( $indexFile, '<?php this is no php' );
$broken = dpBody( $web, 'crm-documents/get', [ 'id' => $p4['id'] ] )['document'] ?? [];
unlink( $indexFile );
$missing = dpBody( $web, 'crm-documents/get', [ 'id' => $p4['id'] ] )['document'] ?? [];
file_put_contents( $indexFile, $indexKept );

check( 'an index that is empty or not there holds no request, so the document says it is cancelled - one that cannot be read says nothing: the document says what it was stored with - and nothing is written in either case', [ $empty['sign_state'], $broken['sign_state'], $missing['sign_state'] ] === [ 'cancelled', 'requested', 'cancelled' ] && dpRow( $web, (int) $p4['id'] ) === $row4 && ninoWarnings() === [] );

$now = dpCode( sgPost( $web, 'crm-documents/sign-remind', [ 'id' => $p4['id'] ] ) );

check( 'an action that works on a request asks Sign first and writes what it says: the reminder of a request that was taken back is the 409 crm_documents_state and the row says cancelled', $now === '409 crm_documents_state' && dpRow( $web, (int) $p4['id'] )['sign_state'] === 'cancelled' );

echo "What Sign tells\n";

$p5 = sgDocument( $web, (int) $ada['id'], 'Fifth privacy' );
$quiet5 = sgPost( $web, 'crm-documents/sign', [ 'id' => $p5['id'], 'account' => $ann['id'], 'notify' => false ] );
$token5 = sgLinkToken( $quiet5[1]['link'] ?? '' );
$logBefore = count( dpLog( $web, (int) $ada['id'] ) );

dpAs( $web, 'ann' );
dpPage( $where, $web, 'ann', '/.sign?t='. $token5 );
$signed = dpPage( $where, $web, 'ann', '/.sign', 'POST', [ 't' => $token5, 'action' => 'sign', 'consent' => '1', 'name' => 'Ann Example' ] );
dpSignIn( $web, 'admin@example.org' );
$row5 = dpRow( $web, (int) $p5['id'] );
$log5 = array_values( array_filter( dpLog( $web, (int) $ada['id'] ), static fn( array $line ): bool => $line['kind'] === 'document-signed' ) );

check( 'a member who signs ends the document: signed in the state and in the request, the time of the signature, one entry of the logbook, written by the account that signed, and the member is sent back to the page of the documents', in_array( $signed[0], [ 200, 303 ], true ) === true && $row5['state'] === 'signed' && $row5['sign_state'] === 'signed' && (string) $row5['signed_at'] !== ''
	&& count( $log5 ) === 1 && ( $log5[0]['by'] ?? '' ) === 'ann@example.org' && (string) ( $log5[0]['ref'] ?? '' ) === (string) $p5['id'] && count( dpLog( $web, (int) $ada['id'] ) ) === $logBefore + 1 && ( $signed[1]['Location'] ?? '' ) !== '' );

$p6 = sgDocument( $web, (int) $ada['id'], 'Sixth privacy' );
$quiet6 = sgPost( $web, 'crm-documents/sign', [ 'id' => $p6['id'], 'account' => $cat['id'], 'notify' => false ] );
$token6 = sgLinkToken( $quiet6[1]['link'] ?? '' );

dpAs( $web, 'cat' );
dpPage( $where, $web, 'cat', '/.sign?t='. $token6 );
dpPage( $where, $web, 'cat', '/.sign', 'POST', [ 't' => $token6, 'action' => 'decline', 'reason' => 'No' ] );
dpSignIn( $web, 'admin@example.org' );
$row6 = dpRow( $web, (int) $p6['id'] );
$log6 = array_values( array_filter( dpLog( $web, (int) $ada['id'] ), static fn( array $line ): bool => $line['kind'] === 'document-sign-declined' ) );

check( 'a member who declines ends the document: declined in the state and in the request, and an entry of the logbook of its own kind, written by the account that declined', $row6['state'] === 'declined' && $row6['sign_state'] === 'declined' && count( $log6 ) === 1 && ( $log6[0]['by'] ?? '' ) === 'cat@example.org' && \Nino\Modules\Crm\Logbook::kindOf( $web, 'crm-documents', 'document-sign-declined' ) === true );

// A request of the panel of Sign, which no document names, is signed: no document is touched and nothing is written to the logbook
$panel = \Nino\Modules\Sign::request( $web, 'privacy', \Nino\Modules\CrmDocuments\Signing::dataOf( $web, (array) \Nino\Modules\CrmDocuments\Documents::get( $web, (int) $p3['id'] ) ), $ann['id'], [ 'title' => 'Panel', 'notify' => false ] );
$rowsBefore = dpRows( $web, 'SELECT id, state, sign_id, sign_state, updated FROM documents ORDER BY id' );
$logsBefore = count( dpLog( $web, (int) $ada['id'] ) );

check( 'a request that is made in the panel of Sign is made', is_array( $panel ) === true && is_string( $panel['link'] ?? null ) === true );

dpAs( $web, 'ann' );
$panelToken = sgLinkToken( $panel['link'] );
dpPage( $where, $web, 'ann', '/.sign?t='. $panelToken );
dpPage( $where, $web, 'ann', '/.sign', 'POST', [ 't' => $panelToken, 'action' => 'sign', 'consent' => '1', 'name' => 'Ann Example' ] );
dpSignIn( $web, 'admin@example.org' );

check( 'a signature of a request that no document names touches no document and writes nothing to the logbook: the rows are as they were', dpRows( $web, 'SELECT id, state, sign_id, sign_state, updated FROM documents ORDER BY id' ) === $rowsBefore && count( dpLog( $web, (int) $ada['id'] ) ) === $logsBefore && ( sgRequests( $web )[$panel['id']]['status'] ?? '' ) === 'signed' );

// The callbacks are asked with what is not a request, and with a request of a document that is not open any more
$tells = [ [], [ 'id' => 5 ], [ 'id' => 'ZZZZZZZZZZZZ', 'signed' => gmdate( 'c' ) ], [ 'id' => $row5['sign_id'], 'signed' => 'yesterday' ], [ 'id' => $row5['sign_id'] ], [ 'id' => "ab\0cdefabcdef" ] ];
$rowsNow = dpRows( $web, 'SELECT id, state, sign_id, sign_state, updated FROM documents ORDER BY id' );

foreach( $tells as $tell ) {
	\Nino\Callbacks::doCallbacks( $web, '/sign/signed', $tell );
	\Nino\Callbacks::doCallbacks( $web, '/sign/declined', $tell );
}

check( 'what is no request of Sign, and a request of a document that is signed already, changes no row and says nothing: the callbacks write by the id of a request and by nothing else', dpRows( $web, 'SELECT id, state, sign_id, sign_state, updated FROM documents ORDER BY id' ) === $rowsNow && ninoWarnings() === [] );

echo "The page of Sign as a page of the portal\n";

$p7 = sgDocument( $web, (int) $ada['id'], 'Seventh privacy' );
$quiet7 = sgPost( $web, 'crm-documents/sign', [ 'id' => $p7['id'], 'account' => $ann['id'], 'notify' => false ] );
$token7 = sgLinkToken( $quiet7[1]['link'] ?? '' );
$sign7 = dpRow( $web, (int) $p7['id'] )['sign_id'];
$back = rawurlencode( '/portal/documents' );
$framed = static fn( array $page ): bool => str_contains( $page[2], 'crm-head' ) === true && str_contains( $page[2], 'crm-card' ) === true;

$asAnn = dpPage( $where, $web, 'ann', '/.sign?t='. $token7. '&return='. $back );
$asCat = dpPage( $where, $web, 'cat', '/.sign?t='. $token7. '&return='. $back );
$asBob = dpPage( $where, $web, 'bob', '/.sign?t='. $token7. '&return='. $back );
$visitor = dpPage( $where, $web, '', '/.sign?t='. $token7. '&return='. $back );
$noReturn = dpPage( $where, $web, 'ann', '/.sign?t='. $token7 );
$evil = dpPage( $where, $web, 'ann', '/.sign?t='. $token7. '&return='. rawurlencode( '//evil.example/portal' ) );
$other = dpPage( $where, $web, 'ann', '/.sign?t='. $token7. '&return='. rawurlencode( '/not-the-portal' ) );

check( 'the request opens as a page of the portal for the account it is for, with the way back to the page of the documents; a visitor with the link, an address that leads out of the portal and none are shown the page of Sign, and the account of another one has no page at all',
	$asAnn[0] === 200 && $framed( $asAnn ) === true && $framed( $asBob ) === false && $framed( $asCat ) === false && $framed( $visitor ) === false && $framed( $noReturn ) === false && $framed( $evil ) === false && $framed( $other ) === false
	&& $asBob[0] === 404 && $asCat[0] === 404 && $visitor[0] === 200 );
check( 'the page is never kept or passed on, whoever draws it: no-store and no-referrer are on each of the answers', array_unique( array_map( static fn( array $page ): string => str_contains( strtolower( (string) ( $page[1]['Cache-Control'] ?? '' ) ), 'no-store' ) === true && ( $page[1]['Referrer-Policy'] ?? '' ) === 'no-referrer' ? 'kept' : 'open', [ $asAnn, $asCat, $asBob, $visitor, $noReturn, $evil, $other ] ) ) === [ 'kept' ] );

// The callback itself, as Sign calls it, with what fails closed
$call = static function( array $framedIn, string $who ) use ( &$web, $where ): array {

	$_SESSION = $who === '' ? [] : (array) ( $web['./dp/members'][$who] ?? [] );
	$config = (array) \Nino\Filesystem::getFileContent( $web, '/config.php', [] );
	$site = dpRequest( $where, [ '/nino/http/routes' => (array) ( $config['/nino/http/routes'] ?? [] ), '/nino/features' => (array) ( $config['/nino/features'] ?? [] ) ] );
	\Nino\Modules\CrmDocuments\Signing::callbackPage( $site, $framedIn );

	return $framedIn;
};
$base = [ 'id' => $sign7, 'state' => 'live', 'key' => 't', 'account' => $ann['id'], 'return' => '/portal/documents', 'body' => '[template /templates/page-sign]' ];
$ownFrame = $call( $base, 'ann' )['body'];
$catFrame = $call( $base, 'cat' )['body'];
$fail = array_map( static fn( array $set ): string => $call( $set + $base, 'ann' )['body'], [ [ 'account' => '' ], [ 'account' => 'aaaaaaaaaaaa' ], [ 'account' => $bob['id'] ], [ 'return' => '' ], [ 'return' => '//evil.example' ], [ 'return' => 'https://evil.example/portal' ], [ 'return' => "/portal\0/x" ], [ 'account' => [ 1 ] ] ] );
$visitorFrame = $call( $base, '' )['body'];
$bobFrame = $call( $base, 'bob' )['body'];

check( 'the listener takes the body of the portal only for the signed-in client to whom the account of the request belongs - the other account of the same client as well -, with a way back that is a page of the portal: each other case leaves the body as Sign had it', $ownFrame === '[template /templates/page-portal-signing]' && $catFrame === '[template /templates/page-portal-signing]'
	&& array_unique( $fail ) === [ '[template /templates/page-sign]' ] && $visitorFrame === '[template /templates/page-sign]' && $bobFrame === '[template /templates/page-sign]' );

echo "The portal\n";

dpPost( $web, 'crm-documents/release', [ 'id' => $p7['id'] ] );
dpPost( $web, 'crm-documents/release', [ 'id' => $p5['id'] ] );
dpPost( $web, 'crm-documents/release', [ 'id' => $p4['id'] ] );
$listAnn = dpPage( $where, $web, 'ann', '/portal/documents' );
$listBob = dpPage( $where, $web, 'bob', '/portal/documents' );
$startAnn = dpPage( $where, $web, 'ann', '/portal' );
$linkOf = '/.sign?r='. $sign7;
$cancelledRow = dpRow( $web, (int) $p4['id'] );

check( 'the row of a document that waits for a signature has the button to Sign, with the way back to the page; the other client sees none of it, and the start page names the document with the same way', $listAnn[0] === 200 && str_contains( $listAnn[2], $linkOf. '&amp;return=' ) === true && str_contains( $listAnn[2], $word( 'portal-list/sign' ) ) === true && $word( 'portal-list/sign' ) !== ''
	&& str_contains( $listBob[2], $linkOf ) === false && str_contains( $startAnn[2], $linkOf ) === true && str_contains( $startAnn[2], $word( 'card/row-sign' ) ) === true && $word( 'card/row-sign' ) !== '' );
check( 'the row of a document whose request was taken back has no button to sign, though the document still names the request', $cancelledRow['sign_id'] !== '' && $cancelledRow['sign_state'] === 'cancelled' && str_contains( $listAnn[2], '/.sign?r='. $cancelledRow['sign_id'] ) === false && str_contains( $startAnn[2], '/.sign?r='. $cancelledRow['sign_id'] ) === false );
check( 'the row of a signed document has the signed file, and no button to sign', str_contains( $listAnn[2], '/.sign/pdf?r='. dpRow( $web, (int) $p5['id'] )['sign_id']. '&amp;kind=signed' ) === true && str_contains( $listAnn[2], $word( 'portal-list/signed' ) ) === true && $word( 'portal-list/signed' ) !== '' && str_contains( $listAnn[2], '/.sign?r='. dpRow( $web, (int) $p5['id'] )['sign_id'] ) === false );

$sign5 = dpRow( $web, (int) $p5['id'] )['sign_id'];
$noteOwn = dpPage( $where, $web, 'ann', '/portal/documents?sign='. $sign5. '&sign-state=signed' );
$noteForeign = dpPage( $where, $web, 'bob', '/portal/documents?sign='. $sign5. '&sign-state=signed' );
$noteWord = dpPage( $where, $web, 'ann', '/portal/documents?sign='. $sign5. '&sign-state=swindled' );
$noteId = dpPage( $where, $web, 'ann', '/portal/documents?sign=aaaaaaaaaaaa&sign-state=signed' );

check( 'what Sign says on the way back is a note on the page for the row of the client\'s own document: the signature, the decline, and nothing for a request that is another client\'s, a word that is no state, or an id that no row has',
	str_contains( $noteOwn[2], 'crm-sign__state--signed' ) === true && str_contains( $noteForeign[2], 'crm-sign__state' ) === false && str_contains( $noteWord[2], 'crm-sign__state' ) === false && str_contains( $noteId[2], 'crm-sign__state' ) === false );

// The row of a request is the row of the account that was asked: the other account of the same client is given no link that would answer 404 for it
$listCat = dpPage( $where, $web, 'cat', '/portal/documents' );
$startCat = dpPage( $where, $web, 'cat', '/portal' );
$noteCat = dpPage( $where, $web, 'cat', '/portal/documents?sign='. $sign5. '&sign-state=signed' );

check( 'the other account of the same client sees no button to sign, no signed file, no entry on its start page and no note of the return for the request of the account that was asked - none of those links would open for it',
	$listCat[0] === 200 && str_contains( $listCat[2], $linkOf ) === false && str_contains( $listCat[2], '/.sign/pdf?r='. $sign5 ) === false && str_contains( $listCat[2], $word( 'portal-list/sign' ) ) === false && str_contains( $listCat[2], $word( 'portal-list/signed' ) ) === false
	&& str_contains( $startCat[2], $linkOf ) === false && str_contains( $startCat[2], $word( 'card/row-sign' ) ) === false && str_contains( $noteCat[2], 'crm-sign__state' ) === false );

// What Sign says over what the row stores: a request that the panel took back is no button, and an action works on what Sign says
$p9 = sgDocument( $web, (int) $ada['id'], 'Ninth privacy' );
dpPost( $web, 'crm-documents/release', [ 'id' => $p9['id'] ] );
sgPost( $web, 'crm-documents/sign', [ 'id' => $p9['id'], 'account' => $ann['id'], 'notify' => false ] );
$row9 = dpRow( $web, (int) $p9['id'] );
\Nino\Modules\Sign::cancel( $web, $row9['sign_id'] );
$listLive = dpPage( $where, $web, 'ann', '/portal/documents' );
$startLive = dpPage( $where, $web, 'ann', '/portal' );

check( 'a request that the panel of Sign took back is no button in the portal and no entry of the start page, though the row still says it waits: what Sign says is laid over the row',
	$row9['sign_state'] === 'requested' && str_contains( $listLive[2], '/.sign?r='. $row9['sign_id'] ) === false && str_contains( $startLive[2], '/.sign?r='. $row9['sign_id'] ) === false );

$takeBack = sgPost( $web, 'crm-documents/sign-cancel', [ 'id' => $p9['id'] ] );

check( 'taking back a request that the panel took back first is answered as for a request that does not wait, and the row says what Sign says: cancelled', str_starts_with( dpCode( $takeBack ), '409' ) === true && dpRow( $web, (int) $p9['id'] )['sign_state'] === 'cancelled' );

$p10 = sgDocument( $web, (int) $ada['id'], 'Tenth privacy' );
sgPost( $web, 'crm-documents/sign', [ 'id' => $p10['id'], 'account' => $ann['id'], 'notify' => false ] );
$row10 = dpRow( $web, (int) $p10['id'] );
\Nino\Modules\Sign::cancel( $web, $row10['sign_id'] );
$askAnew = sgPost( $web, 'crm-documents/sign', [ 'id' => $p10['id'], 'account' => $cat['id'], 'notify' => false ] );

check( 'a document whose request the panel took back can ask anew, another account this time: the 200, a new request, and the row is the new one',
	dpCode( $askAnew ) === '200 -' && dpRow( $web, (int) $p10['id'] )['sign_id'] !== $row10['sign_id'] && ( sgRequests( $web )[dpRow( $web, (int) $p10['id'] )['sign_id']]['account'] ?? '' ) === $cat['id'] );

// A title that is markup does not become markup: in the row, in the logbook of the page, in the page of Sign
$wild = '<b>"A"</b> [x] {{y}} \'z\' &amp;';
$p8 = sgDocument( $web, (int) $ada['id'], $wild );
dpPost( $web, 'crm-documents/release', [ 'id' => $p8['id'] ] );
$quiet8 = sgPost( $web, 'crm-documents/sign', [ 'id' => $p8['id'], 'account' => $ann['id'], 'notify' => false ] );
$token8 = sgLinkToken( $quiet8[1]['link'] ?? '' );
$wildList = dpPage( $where, $web, 'ann', '/portal/documents' );
$wildSign = dpPage( $where, $web, 'ann', '/.sign?t='. $token8. '&return='. $back );
$wildStart = dpPage( $where, $web, 'ann', '/portal' );

check( 'a title that is markup is text in the row, in the page of Sign and on the start page: no tag and no bracket that opens a call comes out of it', str_contains( $wildList[2], '<b>"A"</b>' ) === false && str_contains( $wildList[2], '&lt;b&gt;' ) === true && str_contains( $wildSign[2], '<b>"A"</b>' ) === false
	&& str_contains( $wildStart[2], '<b>"A"</b>' ) === false && str_contains( $wildList[2], '[x]' ) === false && str_contains( $wildList[2], '&#91;x]' ) === true && str_contains( $wildStart[2], '[x]' ) === false );

$needs = array_values( array_filter( \Nino\Modules\CrmDocuments\Figures::needs( $web ), static fn( array $need ): bool => $need['kind'] === 'sign' ) );
$needMine = array_values( array_filter( $needs, static fn( array $need ): bool => $need['id'] === (int) $p7['id'] ) );

check( 'a request that the member looked at needs the owner: the overview names the document with the state, after the invoices that are overdue, and a document whose request only waits does not', count( $needMine ) === 1 && $needMine[0]['sign_state'] === 'viewed' && $needMine[0]['title'] === 'Seventh privacy' && array_filter( $needs, static fn( array $need ): bool => in_array( $need['id'], [ (int) $p5['id'], (int) $p6['id'] ], true ) ) === [] );
check( 'the link of the request carries the page of the documents as the way back, so that the signature ends there', str_contains( (string) ( $quiet7[1]['link'] ?? '' ), 'return='. rawurlencode( '/portal/documents' ) ) === true );

echo "A release, a sign off and the page of a project\n";

$beforeOff = dpRow( $web, (int) $p7['id'] );
$memberSessions = $web['./dp/members'] ?? [];
\Nino\Features::deactivate( $web, 'sign' );
$web = sgWeb( $where );
$web['./dp/members'] = $memberSessions;
dpSignIn( $web, 'admin@example.org' );
dpTransport( $web, $mails );
$offAsk = dpCode( sgPost( $web, 'crm-documents/sign', [ 'id' => $p3['id'], 'account' => $ann['id'] ] ) );
$offRemind = dpCode( sgPost( $web, 'crm-documents/sign-remind', [ 'id' => $p7['id'] ] ) );
$offCancel = dpCode( sgPost( $web, 'crm-documents/sign-cancel', [ 'id' => $p7['id'] ] ) );
$offGet = dpBody( $web, 'crm-documents/get', [ 'id' => $p7['id'] ] )['document'] ?? [];
$offList = dpPage( $where, $web, 'ann', '/portal/documents' );

check( 'with Sign off the three actions are the 409 sign_off and nothing is written, the document keeps what it said, has no link to a PDF of Sign, and the portal has no button for it',
	$offAsk === '409 sign_off' && $offRemind === '409 sign_off' && $offCancel === '409 sign_off' && dpRow( $web, (int) $p7['id'] ) === $beforeOff && $offGet['sign_state'] === 'requested' && str_contains( $offList[2], $linkOf ) === false );

// A document that was stored as looked at needs the owner only where Sign is on to say it; a signed file is no link where Sign cannot answer for it
Db::exec( $web, 'UPDATE documents SET sign_state = \'viewed\' WHERE id = :id', [ 'id' => (int) $p7['id'] ] );
$offNeeds = array_filter( \Nino\Modules\CrmDocuments\Figures::needs( $web ), static fn( array $need ): bool => $need['kind'] === 'sign' );
Db::exec( $web, 'UPDATE documents SET sign_state = :state WHERE id = :id', [ 'state' => $beforeOff['sign_state'], 'id' => (int) $p7['id'] ] );

check( 'with Sign off a document stored as looked at is no need of the owner, and the row of a signed document has no signed file in the portal: the page of Sign is not there to answer it',
	$offNeeds === [] && str_contains( $offList[2], 'Fifth privacy' ) === true && str_contains( $offList[2], '/.sign/pdf?r=' ) === false && str_contains( $offList[2], $word( 'portal-list/signed' ) ) === false );

\Nino\Features::activate( $web, 'sign' );
$web = sgWeb( $where );
$web['./dp/members'] = $memberSessions;
dpSignIn( $web, 'admin@example.org' );
dpTransport( $web, $mails );

echo "The deletion of a client\n";

[ $erased, $eraseWhere ] = dpWorld( 'sg-erase', [ 'basis', 'members', 'crm', 'pdf', 'sign', 'crm-documents', 'crm-portal' ] );
$e = sgWeb( $eraseWhere );
dpSignIn( $e, 'admin@example.org' );
ninoWarnings();
dpSetupSeller( $e );
\Nino\Features::saveSettings( $e, 'pdf', [ 'tags' => [ 'contract', 'privacy', 'offer', 'invoice', 'information', 'credit' ] ] );
$eMails = [];
dpTransport( $e, $eMails );
$eve = dpClient( $e, [ 'name' => 'Eve Example' ] );
$fay = dpClient( $e, [ 'name' => 'Fay Example' ] );
$gus = dpClient( $e, [ 'name' => 'Gus Example' ] );
$eveA = dpMember( $e, $eMails, 'eve', dpGroup( $eve ) );
$fayA = dpMember( $e, $eMails, 'fay', dpGroup( $fay ) );
$gusA = dpMember( $e, $eMails, 'gus', dpGroup( $gus ) );
dpSignIn( $e, 'admin@example.org' );
\Nino\Modules\CrmPortal\Accounts::link( $e, (int) $eve['id'], $eveA['id'] );
\Nino\Modules\CrmPortal\Accounts::link( $e, (int) $fay['id'], $fayA['id'] );
\Nino\Modules\CrmPortal\Accounts::link( $e, (int) $gus['id'], $gusA['id'] );
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
ninoWarnings();

$hal = dpClient( $e, [ 'name' => 'Hal Example' ] );
$privacyData = static fn( array &$site ): array => \Nino\Modules\CrmDocuments\Signing::dataOf( $site, (array) \Nino\Modules\CrmDocuments\Documents::get( $site, (int) dpFinal( $site, 'privacy', (int) $hal['id'] )['id'] ) );

// Fay has a request of the panel of Sign that is signed; Eve one that waits; Gus none. The requests are of Sign: no document of the clients names them
$data = $privacyData( $e );
$eveRequest = \Nino\Modules\Sign::request( $e, 'privacy', $data, $eveA['id'], [ 'title' => 'Eve', 'notify' => false ] );
$fayRequest = \Nino\Modules\Sign::request( $e, 'privacy', $data, $fayA['id'], [ 'title' => 'Fay', 'notify' => false ] );
dpAs( $e, 'fay' );
dpPage( $eraseWhere, $e, 'fay', '/.sign?t='. sgLinkToken( $fayRequest['link'] ?? '' ) );
dpPage( $eraseWhere, $e, 'fay', '/.sign', 'POST', [ 't' => sgLinkToken( $fayRequest['link'] ?? '' ), 'action' => 'sign', 'consent' => '1', 'name' => 'Fay' ] );
dpSignIn( $e, 'admin@example.org' );

$preview = static fn( array &$site, array $client ): array => (array) ( dpBody( $site, 'crm-clients/delete-preview', [ 'id' => $client['id'] ] )['preview'] ?? [] );
$fayPreview = $preview( $e, $fay );

check( 'a client whose account has signed is not deleted: the preview says so with the number of the requests, the deletion is the 409 crm_documents_client_signed, and the request stays',
	( $fayRequest['id'] ?? '' ) !== '' && ( sgRequests( $e )[$fayRequest['id']]['status'] ?? '' ) === 'signed' && in_array( 'signed', $fayPreview['reasons'] ?? [], true ) === true && ( $fayPreview['counts']['signed'] ?? 0 ) === 1 && ( $fayPreview['deletable'] ?? true ) === false
	&& dpAnswer( $e, 'crm-clients/delete', [ 'id' => $fay['id'], 'confirm' => $fay['number'] ] ) === '409 crm_documents_client_signed' && ( sgRequests( $e )[$fayRequest['id']]['status'] ?? '' ) === 'signed' );

// Gus has an account and no request: nothing holds him, and he goes
$gusDelete = dpAnswer( $e, 'crm-clients/delete', [ 'id' => $gus['id'], 'confirm' => $gus['number'] ] );

check( 'a client whose accounts have no request is deleted as it was, and the requests of the others stay', $gusDelete === '200 -' && count( sgRequests( $e ) ) === 2 );

\Nino\Features::deactivate( $e, 'sign' );
$e = sgWeb( $eraseWhere );
dpSignIn( $e, 'admin@example.org' );
$evePreview = $preview( $e, $eve );
$offDelete = dpAnswer( $e, 'crm-clients/delete', [ 'id' => $eve['id'], 'confirm' => $eve['number'] ] );

check( 'with Sign off the requests of the accounts of a client are held, for the deletion would not tell Sign: the preview says so with their number and the deletion is the 409 crm_documents_client_sign_off, and the request stays', in_array( 'signoff', $evePreview['reasons'] ?? [], true ) === true && ( $evePreview['counts']['signoff'] ?? 0 ) >= 1
	&& $offDelete === '409 crm_documents_client_sign_off' && count( dpRows( $e, 'SELECT id FROM clients WHERE id = :id', [ 'id' => (int) $eve['id'] ] ) ) === 1 );

$fayOffPreview = $preview( $e, $fay );
$fayOffDelete = dpAnswer( $e, 'crm-clients/delete', [ 'id' => $fay['id'], 'confirm' => $fay['number'] ] );

check( 'with Sign off a client whose account has a signed request is held by the step that counts every request of the accounts, as the step of the signed ones counts nothing then: the preview has the reason signoff with the one request, and the deletion is the 409 crm_documents_client_sign_off',
	in_array( 'signoff', $fayOffPreview['reasons'] ?? [], true ) === true && ( $fayOffPreview['counts']['signoff'] ?? 0 ) === 1 && $fayOffDelete === '409 crm_documents_client_sign_off' && ( sgRequests( $e )[$fayRequest['id']]['status'] ?? '' ) === 'signed' );

\Nino\Features::activate( $e, 'sign' );
$e = sgWeb( $eraseWhere );
dpSignIn( $e, 'admin@example.org' );

$eIndex = $eraseWhere. '/private/data/sign/requests.php';
$eKept = (string) file_get_contents( $eIndex );
file_put_contents( $eIndex, '<?php this is no php' );
$brokenPreview = $preview( $e, $eve );
$brokenDelete = dpAnswer( $e, 'crm-clients/delete', [ 'id' => $eve['id'], 'confirm' => $eve['number'] ] );
file_put_contents( $eIndex, $eKept );

check( 'an index of Sign that cannot be read holds the client back: never nought, the number is at least the accounts of the client, and the answer is the 409 crm_documents_client_sign_off', in_array( 'signoff', $brokenPreview['reasons'] ?? [], true ) === true && ( $brokenPreview['counts']['signoff'] ?? 0 ) >= 1 && $brokenDelete === '409 crm_documents_client_sign_off' );

$eveDelete = dpAnswer( $e, 'crm-clients/delete', [ 'id' => $eve['id'], 'confirm' => $eve['number'] ] );

check( 'a client whose account has a request that waits is deleted with Sign on, and Sign takes the request of the account with it - the request of the client that signed stays', $eveDelete === '200 -' && ( sgRequests( $e )[$eveRequest['id']] ?? null ) === null && ( sgRequests( $e )[$fayRequest['id']]['status'] ?? '' ) === 'signed' );

echo "The test phase\n";

$wipeWord = \Nino\Modules\Crm\Wipe::word( $e );
$allButSign = array_values( array_diff( \Nino\Modules\Crm\Wipe::permissions( $e ), [ Signing::PERM ] ) );
sgUser( $e, 'crm2@example.org', array_merge( $mayCrm, $allButSign ) );
$noPermWipe = dpAnswer( $e, 'crm/wipe', [ 'confirm' => $wipeWord ] );
$noPermDelete = dpAnswer( $e, 'crm-clients/delete', [ 'id' => $fay['id'], 'confirm' => $fay['number'] ] );
$requestsBefore = count( sgRequests( $e ) );
dpSignIn( $e, 'admin@example.org' );

check( 'an account that holds every permission but the one of Sign cannot run the test phase, nor delete a client - the step that takes Sign\'s data along asks for it: it is refused and no request is removed', str_starts_with( $noPermWipe, '403' ) === true && str_starts_with( $noPermDelete, '403' ) === true && in_array( Signing::PERM, \Nino\Modules\Crm\Wipe::permissions( $e ), true ) === true && count( sgRequests( $e ) ) === $requestsBefore && $requestsBefore >= 1 );

$eKept2 = (string) file_get_contents( $eIndex );
$clientsBefore = count( dpRows( $e, 'SELECT id FROM clients' ) );
file_put_contents( $eIndex, '<?php this is no php' );
$brokenWipe = dpAnswer( $e, 'crm/wipe', [ 'confirm' => $wipeWord ] );
file_put_contents( $eIndex, $eKept2 );
$brokenWarned = ninoWarnings();

check( 'a test phase that cannot read the index of Sign stops before it removes anything and says why: it is not done, the clients and the documents are all there, and so are the requests', $brokenWipe !== '200 -' && count( $brokenWarned ) === 1 && str_contains( $brokenWarned[0], 'package sign could not read' ) === true && count( dpRows( $e, 'SELECT id FROM clients' ) ) === $clientsBefore && dpRows( $e, 'SELECT id FROM documents' ) !== [] && count( sgRequests( $e ) ) === $requestsBefore );

$spent = [];
$left = [
	\Nino\Modules\CrmDocuments\Signing::wipeLeftover( $e, $spent, [ [ $fayRequest['id'], $gusA['id'] ] ] ),
	\Nino\Modules\CrmDocuments\Signing::wipeLeftover( $e, $spent, [ [ 'x', 'y' ] ] ),
	\Nino\Modules\CrmDocuments\Signing::wipeLeftover( $e, $spent, [ 'text' ] ),
	\Nino\Modules\CrmDocuments\Signing::wipeLeftover( $e, $spent, [] ),
];

check( 'the step after the commit removes only a request that is still the request of that account - one that has gone to another account is left alone - and answers false for what it cannot read as a pair', $left === [ true, false, false, true ] && isset( sgRequests( $e )[$fayRequest['id']] ) === true );

$wipeAnswer = dpAnswer( $e, 'crm/wipe', [ 'confirm' => $wipeWord ] );

check( 'the test phase takes every request of the accounts of the clients, the signed one with the others, and the documents', $wipeAnswer === '200 -' && sgRequests( $e ) === [] && dpRows( $e, 'SELECT id FROM documents' ) === [] );

// Sign is off: the requests are still there, and the test phase takes them. It is the one step that is made with Sign off - the class of Sign is there, though its feature is not
dpTransport( $e, $eMails );
$ivy = dpClient( $e, [ 'name' => 'Ivy Example' ] );
$ivyA = dpMember( $e, $eMails, 'ivy', dpGroup( $ivy ) );
dpSignIn( $e, 'admin@example.org' );
\Nino\Modules\CrmPortal\Accounts::link( $e, (int) $ivy['id'], $ivyA['id'] );
$ivyRequest = \Nino\Modules\Sign::request( $e, 'privacy', $data, $ivyA['id'], [ 'title' => 'Ivy', 'notify' => false ] );
dpAs( $e, 'ivy' );
dpPage( $eraseWhere, $e, 'ivy', '/.sign?t='. sgLinkToken( $ivyRequest['link'] ?? '' ) );
dpPage( $eraseWhere, $e, 'ivy', '/.sign', 'POST', [ 't' => sgLinkToken( $ivyRequest['link'] ?? '' ), 'action' => 'sign', 'consent' => '1', 'name' => 'Ivy' ] );
dpSignIn( $e, 'admin@example.org' );
$ivySigned = is_array( $ivyRequest ) === true && ( sgRequests( $e )[$ivyRequest['id']]['status'] ?? '' ) === 'signed';
$accountsFile = \Nino\Filesystem::path( $e, (string) ( new \ReflectionClassConstant( \Nino\Modules\Members::class, 'ACCOUNTS' ) )->getValue() );
$accountsKept = (string) file_get_contents( $accountsFile );
file_put_contents( $accountsFile, '<?php this is no php' );
$unknownPreview = $preview( $e, $ivy );
$unknownDelete = dpAnswer( $e, 'crm-clients/delete', [ 'id' => $ivy['id'], 'confirm' => $ivy['number'] ] );
file_put_contents( $accountsFile, $accountsKept );
ninoWarnings();

check( 'accounts that cannot be read hold the client back as well: Sign is asked nothing about accounts nobody knows, so the number is never nought and the deletion is the 409 crm_documents_client_sign_off', in_array( 'signoff', $unknownPreview['reasons'] ?? [], true ) === true && ( $unknownPreview['counts']['signoff'] ?? 0 ) >= 1 && $unknownDelete === '409 crm_documents_client_sign_off' && count( dpRows( $e, 'SELECT id FROM clients WHERE id = :id', [ 'id' => (int) $ivy['id'] ] ) ) === 1 );

\Nino\Features::deactivate( $e, 'sign' );
$e = sgWeb( $eraseWhere );
dpSignIn( $e, 'admin@example.org' );
$offWipe = dpAnswer( $e, 'crm/wipe', [ 'confirm' => \Nino\Modules\Crm\Wipe::word( $e ) ] );
\Nino\Features::activate( $e, 'sign' );
$e = sgWeb( $eraseWhere );
dpSignIn( $e, 'admin@example.org' );

check( 'the test phase takes the requests with Sign off as well, the one that was really signed among them: the index is empty after it, and nothing is a warning', $ivySigned === true && $offWipe === '200 -' && sgRequests( $e ) === [] && ninoWarnings() === [] );

echo "A request that is gone\n";

[ $goneWorld, $goneWhere ] = dpWorld( 'sg-gone', [ 'basis', 'members', 'crm', 'pdf', 'sign', 'crm-documents', 'crm-portal' ] );
$g = sgWeb( $goneWhere );
dpSignIn( $g, 'admin@example.org' );
ninoWarnings();
dpSetupSeller( $g );
\Nino\Features::saveSettings( $g, 'pdf', [ 'tags' => [ 'contract', 'privacy', 'offer', 'invoice', 'information', 'credit' ] ] );
$gMails = [];
dpTransport( $g, $gMails );
$kim = dpClient( $g, [ 'name' => 'Kim Example' ] );
$kimA = dpMember( $g, $gMails, 'kima', dpGroup( $kim ) );
$kimB = dpMember( $g, $gMails, 'kimb', dpGroup( $kim ) );
dpSignIn( $g, 'admin@example.org' );
\Nino\Modules\CrmPortal\Accounts::link( $g, (int) $kim['id'], $kimA['id'] );
\Nino\Modules\CrmPortal\Accounts::link( $g, (int) $kim['id'], $kimB['id'] );
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
ninoWarnings();

$goneDoc = sgDocument( $g, (int) $kim['id'], 'Kim privacy' );
dpPost( $g, 'crm-documents/release', [ 'id' => $goneDoc['id'] ] );
sgPost( $g, 'crm-documents/sign', [ 'id' => $goneDoc['id'], 'account' => $kimA['id'], 'notify' => false ] );
$goneRow = dpRow( $g, (int) $goneDoc['id'] );
$goneOnly = array_keys( sgRequests( $g ) ) === [ $goneRow['sign_id'] ];
$removed = \Nino\Modules\Members::remove( $g, $kimA['id'] );
dpSignIn( $g, 'admin@example.org' );
$goneIndex = array_keys( sgRequests( $g ) );
$goneGet = dpBody( $g, 'crm-documents/get', [ 'id' => $goneDoc['id'] ] )['document'] ?? [];
$goneList = dpPage( $goneWhere, $g, 'kimb', '/portal/documents' );
$goneAfter = dpRow( $g, (int) $goneDoc['id'] );
$goneAnswers = [ dpAnswer( $g, 'crm-documents/sign-remind', [ 'id' => $goneDoc['id'] ] ), dpAnswer( $g, 'crm-documents/sign-cancel', [ 'id' => $goneDoc['id'] ] ) ];

check( 'the only request of the site is that of an account that Members deletes: Sign takes it away with the account, the index holds none, and the document says it is cancelled - an empty index is no unreadable one - while its row is not written; the portal shows the other account no row of it',
	$goneOnly === true && $removed === 'ok' && $goneIndex === [] && $goneRow['sign_state'] === 'requested' && ( $goneGet['sign_state'] ?? '' ) === 'cancelled' && $goneAfter === $goneRow
	&& str_contains( $goneList[2], '/.sign?r='. $goneRow['sign_id'] ) === false && str_contains( $goneList[2], $word( 'portal-list/sign' ) ) === false );

$goneAsk = sgPost( $g, 'crm-documents/sign', [ 'id' => $goneDoc['id'], 'account' => $kimB['id'], 'notify' => false ] );
$goneNew = dpRow( $g, (int) $goneDoc['id'] );

check( 'the document of that request can ask another account: the 200, a new request, and the row is the new one', dpCode( $goneAsk ) === '200 -' && $goneNew['sign_id'] !== $goneRow['sign_id'] && $goneNew['sign_state'] === 'requested' && ( sgRequests( $g )[$goneNew['sign_id']]['account'] ?? '' ) === $kimB['id'] );

$backDoc = sgDocument( $g, (int) $kim['id'], 'Kim second' );
sgPost( $g, 'crm-documents/sign', [ 'id' => $backDoc['id'], 'account' => $kimB['id'], 'notify' => false ] );
sgPost( $g, 'crm-documents/sign-cancel', [ 'id' => $backDoc['id'] ] );
$backAnswers = [ dpAnswer( $g, 'crm-documents/sign-remind', [ 'id' => $backDoc['id'] ] ), dpAnswer( $g, 'crm-documents/sign-cancel', [ 'id' => $backDoc['id'] ] ) ];

check( 'reminding and taking back a request that is gone are answered as for a request that was taken back', $goneAnswers === $backAnswers && str_starts_with( $goneAnswers[0], '409' ) === true && str_starts_with( $goneAnswers[1], '409' ) === true );

echo "A site without the portal\n";

[ $bare, $bareWhere ] = dpWorld( 'sg-bare', [ 'basis', 'members', 'crm', 'pdf', 'sign', 'crm-documents' ] );
$b = sgWeb( $bareWhere );
dpSignIn( $b, 'admin@example.org' );
ninoWarnings();
dpSetupSeller( $b );
\Nino\Features::saveSettings( $b, 'pdf', [ 'tags' => [ 'contract', 'privacy', 'offer', 'invoice', 'information', 'credit' ] ] );
$jon = dpClient( $b, [ 'name' => 'Jon Example' ] );
$jonDoc = sgDocument( $b, (int) $jon['id'], 'Jon privacy' );
Db::exec( $b, 'UPDATE documents SET sign_id = \'aaaaaaaaaaaa\', sign_state = \'requested\' WHERE id = :id', [ 'id' => (int) $jonDoc['id'] ] );
$bareRow = dpRow( $b, (int) $jonDoc['id'] );
$bareAsk = array_map( static fn( string $action ): string => dpAnswer( $b, $action, [ 'id' => $jonDoc['id'], 'account' => 'aaaaaaaaaaaa' ] ), $names );
$bareGet = dpBody( $b, 'crm-documents/get', [ 'id' => $jonDoc['id'] ] )['document'] ?? [];
$barePreview = $preview( $b, $jon );

check( 'without the portal there are no actions to ask for a signature, what a row stores of a request stays as it was and the document says that Sign holds none, the deletion of a client holds nothing for Sign, and the callbacks of Sign are not listened to',
	array_unique( array_map( static fn( string $answer ): string => substr( $answer, 0, 3 ), $bareAsk ) ) === [ '404' ] && dpRow( $b, (int) $jonDoc['id'] ) === $bareRow && $bareGet['sign_state'] === 'cancelled' && ( $barePreview['counts']['signed'] ?? null ) === null && ( $barePreview['counts']['signoff'] ?? null ) === null
	&& sgListens( $b, '/sign/signed' ) === false && sgListens( $b, '/sign/declined' ) === false && sgListens( $b, '/sign/page' ) === false && sgListens( $web, '/sign/signed' ) === true && sgListens( $web, '/sign/declined' ) === true && sgListens( $web, '/sign/page' ) === true );
check( 'a site that has no portal and a document with a request reads the row as it is: the list has the id of the request, and no link to a PDF of Sign is given', ( array_column( dpBody( $b, 'crm-documents/list', [] )['documents'] ?? [], null, 'id' )[(int) $jonDoc['id']]['sign_id'] ?? '' ) === 'aaaaaaaaaaaa' && ( $bareGet['sign_shown_url'] ?? 'x' ) !== 'x' );

// A request Sign really holds and a member looked at: the document of it is the need of the owner where the portal asked for it, and without the portal it is none
$jonAccount = \Nino\Modules\Members::add( $b, 'jonb@example.org', 'Jon B', dpGroup( $jon ) );
$viewDoc = sgDocument( $b, (int) $jon['id'], 'Jon viewed' );
$viewRequest = \Nino\Modules\Sign::request( $b, 'privacy', \Nino\Modules\CrmDocuments\Signing::dataOf( $b, (array) \Nino\Modules\CrmDocuments\Documents::get( $b, (int) $viewDoc['id'] ) ), $jonAccount['id'], [ 'title' => 'Jon viewed', 'notify' => false ] );
dpPage( $bareWhere, $b, '', '/.sign?t='. sgLinkToken( $viewRequest['link'] ?? '' ) );
dpSignIn( $b, 'admin@example.org' );
Db::exec( $b, 'UPDATE documents SET sign_id = :sign, sign_state = \'requested\' WHERE id = :id', [ 'sign' => $viewRequest['id'], 'id' => (int) $viewDoc['id'] ] );
$bareNeeds = array_filter( \Nino\Modules\CrmDocuments\Figures::needs( $b ), static fn( array $need ): bool => $need['kind'] === 'sign' );

check( 'without the portal a request that a member looked at is no need of the owner: nobody asked for it from here', ( sgRequests( $b )[$viewRequest['id']]['status'] ?? '' ) === 'viewed' && $bareNeeds === [] );

echo "The race for a request\n";

$rounds = (int) ( getenv( 'SG_ROUNDS' ) ?: 12 );
$results = [];

for( $round = 0; $round < $rounds; $round++ ) {

	$race = sgDocument( $web, (int) $ada['id'], 'Race '. $round );

	foreach( [ 'ratelimit', 'sign-tries', 'members-tries' ] as $counter )
		ninoCounterSet( $web, $counter, [] );

	$go = $signals. '/race-'. $round;
	$raced = dpSpawn( __FILE__, [ 'worker', $features, $where, $go ], [ 'SG_DOCUMENT' => (string) $race['id'], 'SG_ACCOUNT' => (string) $cat['id'] ] );

	if( dpAwait( $go. '-up' ) === false ) {
		$results[] = 'no worker';
		continue;
	}

	touch( $go. '-go' );
	$mine = sgAsk( $web, (int) $race['id'], (string) $ann['id'] );
	[ $out, $err, $status ] = dpFinish( $raced );
	$theirs = (array) json_decode( $out, true );
	$held = array_filter( sgRequests( $web ), static fn( array $one ): bool => in_array( $one['status'], [ 'requested', 'viewed' ], true ) === true && in_array( $one['account'], [ $ann['id'], $cat['id'] ], true ) === true );
	$row = dpRow( $web, (int) $race['id'] );
	$ok = $status === 0 && $err === '' && ( $theirs['warnings'] ?? [ 'x' ] ) === [] && in_array( $mine, [ 'made', 'pending', 'busy' ], true ) === true && in_array( $theirs['answer'] ?? '', [ 'made', 'pending', 'busy' ], true ) === true && count( array_filter( [ $mine, $theirs['answer'] ?? '' ], static fn( string $answer ): bool => $answer === 'made' ) ) <= 1;

	// Exactly one request of the document waits where one was made; the document names the request that waits, and no other
	$mine === 'made' || ( $theirs['answer'] ?? '' ) === 'made' ? $ok = $ok && $row['sign_state'] === 'requested' && isset( $held[$row['sign_id']] ) === true : $ok = $ok && true;
	$results[] = $ok === true ? 'ok' : 'wrong: '. $mine. ' / '. ( $theirs['answer'] ?? '?' ). ' '. $err;

	// The requests of Sign that wait are the requests the documents name: none is left over from the loser
	foreach( $held as $one )
		if( dpRows( $web, 'SELECT id FROM documents WHERE sign_id = :id', [ 'id' => $one['id'] ] ) === [] && in_array( $one['id'], array_column( dpRows( $web, 'SELECT sign_id FROM documents WHERE id = :id', [ 'id' => (int) $race['id'] ] ), 'sign_id' ), true ) === false )
			$results[] = 'left over '. $one['id'];

	dpRemove( $go. '-up' );
}

check( 'two processes that ask for the same document at once make one request, and the loser has taken its own back: no request of Sign waits that no document names, in '. $rounds. ' rounds', array_unique( $results ) === [ 'ok' ] );
check( 'the suite made no warning', ninoWarnings() === [] );

echo "\n";
ninoDone( $web );

<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-documents-slots-smoke.php		What CrmDocuments puts into the page of a project of the portal: the hold of the files while an offer waits for its order (the listener of '/crm/project/withheld', judged by the project and the client it belongs to,
 *																	and the sentence on the overview), and the button to the documents of the project - over real requests of the signed-in customer, with the offers made, released, ordered, declined, run out and taken back
 *																	through the endpoint and the steps of the customer. A site without the portal holds nothing and draws nothing.
 *
 *	Usage: php features/CrmDocuments/tests/crm-documents-slots-smoke.php
 *	       NINO_ROOT=../nino php features/CrmDocuments/tests/crm-documents-slots-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/portal-helpers.php';

$features = sys_get_temp_dir(). '/nino-crm-documents-slots-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Crm', 'Pdf', 'CrmDocuments', 'CrmPortal' ] as $name )
	dpCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-documents-slots-smoke.php names its own features directory\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

register_shutdown_function( static function() use ( $features ): void {

	foreach( (array) ( $GLOBALS['dpSandboxes'] ?? [] ) as $folder )
		dpRemove( (string) $folder );

	dpRemove( $features );
} );

use Nino\Modules\Crm\Projects;
use Nino\Modules\CrmDocuments\Orders;

// The words of the feature, as its text files have them: what a page says is held against them, and no wording is spelled out here. $word() is the text of a key with its
// placeholders filled, $piece() the longest run of it between its placeholders - what a page shows of it whatever is put in
$words = [ 'de_DE' => include dirname( __DIR__ ). '/install/text/de_DE.php', 'en_US' => include dirname( __DIR__ ). '/install/text/en_US.php' ];
$word = static fn( string $name, array $with = [], string $locale = 'de_DE' ): string => strtr( (string) $words[$locale]['[[/feature/crm-documents/'. $name. ']]'], $with );
$piece = static function( string $name, string $locale = 'de_DE' ) use ( $words ): string {
	$parts = preg_split( '~\{[a-z-]+\}|%[sdn]~', (string) $words[$locale]['[[/feature/crm-documents/'. $name. ']]'] ) ?: [ '' ];
	usort( $parts, static fn( string $a, string $b ): int => strlen( $b ) <=> strlen( $a ) );
	return trim( $parts[0] );
};

echo "The world\n";

[ $project, $where ] = dpWorld( 'dp-slots', [ 'basis', 'members', 'crm', 'pdf', 'crm-documents', 'crm-portal' ] );
$web = dpRequest( $where );
dpSignIn( $web, 'admin@example.org' );
ninoWarnings();
dpSetupSeller( $web );

$ada = dpClient( $web );
$bea = dpClient( $web, [ 'name' => 'Bea Example' ] );
$mix = dpProject( $web, (int) $ada['id'], 'Mix' );
$master = dpProject( $web, (int) $ada['id'], 'Master' );
$beaOwn = dpProject( $web, (int) $bea['id'], 'Bea own' );
$mails = [];
dpTransport( $web, $mails );
$ann = dpMember( $web, $mails, 'ann', dpGroup( $ada ) );
$bob = dpMember( $web, $mails, 'bob', dpGroup( $bea ) );
dpSignIn( $web, 'admin@example.org' );
\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $ada['id'], $ann['id'] );
\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $bea['id'], $bob['id'] );
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$annMember = [ 'id' => $ann['id'], 'email' => $ann['email'], 'name' => $ann['name'] ];
$source = [ 'ip' => '127.0.0.1', 'agent' => 'Suite/1.0' ];
$shared = Projects::share( $web, (string) $mix['id'], (int) $bea['id'], [ 'source' => 'crm-documents' ] );
$get = function( string $who, string $uri, array $o = [] ) use ( &$web, $where ): array { return dpPage( $where, $web, $who, $uri, 'GET', [], $o ); };

// The overview of a project as the customer reads it, in German unless the language is given
$overview = function( string $who, array $project, string $locale = 'de_DE' ) use ( $get ): string {

	$page = $get( $who, ( $locale === 'de_DE' ? '/portal/projekte' : '/portal/projects' ). '?project='. $project['id'], [ 'locale' => $locale ] );

	return $page[0] === 200 ? (string) $page[2] : 'status '. $page[0];
};
$holdOf = static fn( string $html ): string => preg_match( '~<div class="crm-project__hold .*?</div>~s', $html, $found ) === 1 ? $found[0] : '';
$buttonOf = static fn( string $html ): string => preg_match( '~<a class="crm-btn crm-btn--secondary[^>]*>.*?</a>~s', $html, $found ) === 1 ? $found[0] : '';
$waiting = static function( array $project, array $client ) use ( &$web ): ?array {

	Projects::forget( $web );

	return Projects::waiting( $web, (string) $project['id'], (int) $client['id'] );
};
$forProject = static fn( array $project ): array => [ 'project' => (string) $project['id'] ];

check( 'the world has two clients with an account each, a project of the first released to the second as a guest, and a project of the second', $ann['signed'] === true && $bob['signed'] === true && is_array( $shared ) === true && (string) ( $beaOwn['id'] ?? '' ) !== '' );
check( 'the world is made without a warning', $GLOBALS['dpInitWarnings'] === [] && ninoWarnings() === [] );

$offer = dpFinal( $web, 'offer', (int) $ada['id'], $forProject( $mix ) );
$invoice = dpFinal( $web, 'invoice', (int) $ada['id'], $forProject( $mix ) );
$beaOffer = dpFinal( $web, 'offer', (int) $bea['id'], $forProject( $beaOwn ) );

echo "What holds the files back\n";

check( 'an offer that is finalised and not released holds nothing: the customer does not know it', $waiting( $mix, $ada ) === null );

dpPost( $web, 'crm-documents/release', [ 'id' => $offer['id'] ] );
$held = $waiting( $mix, $ada );

check( 'a released offer that can be ordered holds the project: the key of the package, the id of the offer, its number', is_array( $held ) === true && $held['key'] === 'crm-documents' && $held['id'] === (int) $offer['id'] && $held['label'] === $offer['number'] && $held['detail'] === [ 'document' => (int) $offer['id'] ] );
check( 'the question is about the project: the guest it is released to, and any other number, get the same entry', ( $waiting( $mix, $bea )['id'] ?? 0 ) === (int) $offer['id'] && ( $waiting( $mix, [ 'id' => 987654 ] )['id'] ?? 0 ) === (int) $offer['id'] );
check( 'the offer holds the project it names and no other project of its client, and not the project of another client', $waiting( $master, $ada ) === null && $waiting( $beaOwn, $bea ) === null && $waiting( $beaOwn, $ada ) === null );
check( 'a project that is none, or has an id that is no id, is held by nothing', $waiting( [ 'id' => '987654' ], $ada ) === null && $waiting( [ 'id' => 'x/../y' ], $ada ) === null );

dpPost( $web, 'crm-documents/release', [ 'id' => $beaOffer['id'] ] );

check( 'the offer of the other client holds its own project, and an invoice of the project holds nothing', ( $waiting( $beaOwn, $bea )['id'] ?? 0 ) === (int) $beaOffer['id'] && $waiting( $master, $ada ) === null );

dpPost( $web, 'crm-documents/unrelease', [ 'id' => $offer['id'] ] );

check( 'an offer that is taken back holds nothing', $waiting( $mix, $ada ) === null );

dpPost( $web, 'crm-documents/release', [ 'id' => $offer['id'] ] );
$days = static fn( ?string $day ) => \Nino\Modules\Crm\Db::exec( $web, 'UPDATE documents SET valid_until = :day WHERE id = :id', [ 'day' => $day, 'id' => (int) $offer['id'] ] );
$days( date( 'Y-m-d', time() - 86400 * 2 ) );

check( 'an offer that is past its validity holds nothing', $waiting( $mix, $ada ) === null );

$days( date( 'Y-m-d', time() + 86400 * 20 ) );

check( 'an offer that is valid for days still holds the project', ( $waiting( $mix, $ada )['id'] ?? 0 ) === (int) $offer['id'] );

$pdf = static fn( string $path ) => \Nino\Modules\Crm\Db::exec( $web, 'UPDATE documents SET pdf_path = :path WHERE id = :id', [ 'path' => $path, 'id' => (int) $offer['id'] ] );
$kept = (string) \Nino\Modules\Crm\Db::rows( $web, 'SELECT pdf_path FROM documents WHERE id = :id', [ 'id' => (int) $offer['id'] ] )[0]['pdf_path'];
$pdf( '' );

check( 'a released offer that has no file is not the customer\'s to see, so it holds nothing', $kept !== '' && $waiting( $mix, $ada ) === null );

$pdf( $kept );

check( 'with its file the same offer holds the project', ( $waiting( $mix, $ada )['id'] ?? 0 ) === (int) $offer['id'] );

$days( null );
$second = dpFinal( $web, 'offer', (int) $ada['id'], $forProject( $mix ) + [ 'title' => 'Second' ] );
dpPost( $web, 'crm-documents/release', [ 'id' => $second['id'] ] );
$both = $waiting( $mix, $ada );

check( 'with two offers that wait, the newest is the one named', is_array( $both ) === true && $both['id'] === (int) $second['id'] );

$declined = Orders::decline( $web, $ada, $annMember, (int) $second['id'], 'Too late', $source );

check( 'an offer that is declined is no hold, the other one that waits is', is_array( $declined ) === true && ( $waiting( $mix, $ada )['id'] ?? 0 ) === (int) $offer['id'] );

$hash = \Nino\Modules\Crm\Records::hash( Orders::shown( $web, (array) \Nino\Modules\CrmDocuments\Documents::get( $web, (int) $offer['id'] ), [ 'sentence' => 'Ordered' ] ) );
$ordered = Orders::order( $web, $ada, $annMember, (int) $offer['id'], 'Ordered', [], [], $source, $hash );

check( 'an offer that is ordered holds nothing: the project is open', is_array( $ordered ) === true && $waiting( $mix, $ada ) === null );

$draft = dpDraft( $web, 'offer', (int) $ada['id'], $forProject( $master ) );

check( 'an offer that is a draft holds nothing', $draft !== [] && $draft['state'] === 'draft' && $waiting( $master, $ada ) === null );

echo "The sentence and the button on the page of the project\n";

dpPost( $web, 'crm-documents/unrelease', [ 'id' => $beaOffer['id'] ] );
$pin = 'Pin [x] <b>"q"</b> {{y}}';
$pinned = 'Pin &#91;x] &lt;b&gt;&quot;q&quot;&lt;/b&gt; {{y}}';
$open = dpFinal( $web, 'offer', (int) $ada['id'], $forProject( $master ) );
dpPost( $web, 'crm-documents/release', [ 'id' => $open['id'] ] );
\Nino\Modules\Crm\Db::exec( $web, 'UPDATE documents SET number = :number WHERE id = :id', [ 'number' => $pin, 'id' => (int) $open['id'] ] );

$own = $overview( 'ann', $master );
$hold = $holdOf( $own );

check( 'the customer reads the sentence where the files are held, with the number of the offer, and a way to the offer', str_contains( $hold, $word( 'hold/waiting', [ '{label}' => $pinned ] ). ' '. $word( 'hold/waiting-next' ) ) && str_contains( $word( 'hold/waiting' ), '{label}' ) === true && str_contains( $hold, 'href="/portal/documents?document='. $open['id']. '#document-'. $open['id']. '"' ) && str_contains( $hold, $word( 'hold/open' ) ) && $word( 'hold/open' ) !== '' && $word( 'hold/waiting-next' ) !== '' );
check( 'what the offer is called is text in it: escaped, no tag, no place of a template', str_contains( $own, $pin ) === false && str_contains( $hold, '<b>' ) === false );

$english = $holdOf( $overview( 'ann', $master, 'en_US' ) );

check( 'in English the sentence is the English one, with the same way to the offer', str_contains( $english, $word( 'hold/waiting', [ '{label}' => $pinned ], 'en_US' ). ' '. $word( 'hold/waiting-next', [], 'en_US' ) ) && $word( 'hold/waiting', [], 'en_US' ) !== $word( 'hold/waiting' ) && str_contains( $english, $word( 'hold/open', [], 'en_US' ) ) && $word( 'hold/open', [], 'en_US' ) !== '' && str_contains( $english, '?document='. $open['id'] ) );

$guestPage = $overview( 'bob', $mix );
dpPost( $web, 'crm-documents/unrelease', [ 'id' => $open['id'] ] );
$third = dpFinal( $web, 'offer', (int) $ada['id'], $forProject( $mix ) + [ 'title' => 'Third secret' ] );
dpPost( $web, 'crm-documents/release', [ 'id' => $third['id'] ] );
$guestHeld = $holdOf( $overview( 'bob', $mix ) );

check( 'a guest of the project reads the sentence without the offer: no number, no title, no address of it', str_contains( $guestHeld, $word( 'hold/guest' ) ) && $word( 'hold/guest' ) !== '' && str_contains( $guestHeld, (string) $third['number'] ) === false && str_contains( $guestHeld, 'Third secret' ) === false && str_contains( $guestHeld, $piece( 'hold/waiting' ) ) === false && $piece( 'hold/waiting' ) !== '' && str_contains( $guestHeld, 'crm-project__hold-link' ) === false && str_contains( $guestHeld, '?document=' ) === false );
check( 'the page of the guest has no button to documents, whatever the project holds', $buttonOf( $overview( 'bob', $mix ) ) === '' && $guestPage !== '' );

$noOffer = $overview( 'ann', $master );

check( 'the project that no offer holds has no sentence', $holdOf( $noOffer ) === '' );

dpPost( $web, 'crm-documents/unrelease', [ 'id' => $offer['id'] ] );
dpPost( $web, 'crm-documents/unrelease', [ 'id' => $second['id'] ] );
dpPost( $web, 'crm-documents/unrelease', [ 'id' => $third['id'] ] );
$bare = dpProject( $web, (int) $ada['id'], 'Bare' );

check( 'a customer that sees no document of the project has no button', $buttonOf( $overview( 'ann', $bare ) ) === '' && $buttonOf( $overview( 'ann', $mix ) ) === '' );

dpPost( $web, 'crm-documents/release', [ 'id' => $offer['id'] ] );
$button = $buttonOf( $overview( 'ann', $mix ) );

check( 'with a document of the project to read the button leads to the page of the documents of that project, secondary, with its icon', str_contains( $button, 'href="/portal/documents?project='. $mix['id']. '"' ) && str_contains( $button, 'crm-btn--secondary' ) && str_contains( $button, $word( 'button/documents' ) ) && $word( 'button/documents' ) !== '' && str_contains( $button, '<svg' ) );
check( 'the button of another project is no button of this one: the project without a document has none, the other customer\'s page has none', $buttonOf( $overview( 'ann', $bare ) ) === '' && $buttonOf( $overview( 'bob', $beaOwn ) ) === '' );
check( 'in English the button says so', str_contains( $buttonOf( $overview( 'ann', $mix, 'en_US' ) ), $word( 'button/documents', [], 'en_US' ) ) && $word( 'button/documents', [], 'en_US' ) !== $word( 'button/documents' ) && $word( 'button/documents', [], 'en_US' ) !== '' );

echo "A site without the portal\n";

[ $off, $offWhere ] = dpWorld( 'dp-slots-off', [ 'basis', 'members', 'crm', 'pdf', 'crm-documents' ] );
$web2 = dpRequest( $offWhere );
dpSignIn( $web2, 'admin@example.org' );
ninoWarnings();
dpSetupSeller( $web2 );
$cat = dpClient( $web2, [ 'name' => 'Cat Example' ] );
$catProject = dpProject( $web2, (int) $cat['id'] );
$catOffer = dpFinal( $web2, 'offer', (int) $cat['id'], [ 'project' => (string) $catProject['id'] ] );
\Nino\Modules\Crm\Db::exec( $web2, 'UPDATE documents SET released = 1, state = \'sent\' WHERE id = :id', [ 'id' => (int) $catOffer['id'] ] );
Projects::forget( $web2 );

check( 'where the portal is not on a document that was released holds nothing, and nothing is said to the log', Projects::waiting( $web2, (string) $catProject['id'], (int) $cat['id'] ) === null && ninoWarnings() === [] );
check( 'and the owner\'s /crm runs', dpPage( $offWhere, $web2, '', '/crm' )[0] !== 599 && ninoWarnings() === [] );

check( 'the request of the suite made no warning', ninoWarnings() === [] );

echo "\n";
ninoDone( $web );

<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-mediareview-portal-smoke.php		The route of the customers with the portal of the catalogue (CrmPortal) - the one every suite of the package runs with: the package is switched on beside it without a word, a member writes, a visitor and a member of
 *																			another client are told the 404 of a file that is none, and the guest of a project that was released to another client writes nothing.
 *
 *	Usage: php features/CrmMediareview/tests/crm-mediareview-portal-smoke.php
 *	       NINO_ROOT=../nino php features/CrmMediareview/tests/crm-mediareview-portal-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/helpers.php';

$features = sys_get_temp_dir(). '/nino-crm-mediareview-portal-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Files', 'Crm', 'Pdf', 'CrmDocuments', 'CrmFiles', 'CrmPortal', 'CrmMediareview' ] as $name )
	cfCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-mediareview-portal-smoke.php names its own features directory\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

register_shutdown_function( static function() use ( $features ): void {

	foreach( (array) ( $GLOBALS['cfSandboxes'] ?? [] ) as $folder )
		cfRemove( (string) $folder );

	cfRemove( $features );
} );

require __DIR__. '/world.php';
require __DIR__. '/functions-approval.php';

/**
 *	One request to the route of the portal: the status, the Location and the state it names
 *
 *	@return 	array											[ status, location, state, request ]
 */
function mrPortalPost( array &$web, array $post ): array {

	$request = cfServe( $web, '/.crm/mediareview/comment', 'POST', $post );
	$response = $request['/nino/http/response'];
	$location = (string) ( $response['header']['Location'] ?? '' );

	return [ (int) $response['statusCode'], $location, preg_match( '/review-state=([a-z]+)/D', $location, $found ) === 1 ? $found[1] : '', $request ];
}

echo "The route with the portal of the catalogue\n";

[ $project, $where ] = cfWorld( 'mr-portal-real', [ 'crm-portal', 'crm-mediareview' ] );
$web = cfRequest( $where );
cfSignIn( $web, 'admin@example.org' );
$mails = [];
cfTransport( $web, $mails );
check( 'the portal and the package are on, and switching them on said nothing', \Nino\Modules\Crm::featureOn( $web, 'crm-portal' ) === true && \Nino\Modules\Crm::featureOn( $web, 'crm-mediareview' ) === true && $GLOBALS['cfInitWarnings'] === []
	&& isset( $web['/nino/http/routes']['POST://.crm/mediareview/comment'] ) === true );

$ada = cfClient( $web );
$bea = cfClient( $web, [ 'name' => 'Bea Example' ] );
$made = cfProject( $web, (int) $ada['id'], 'Real' );
$folder = \Nino\Modules\CrmFiles\Folders::of( $web, (string) $made['project']['id'] );
$song = cfFile( $web, $folder, 'Real.mp3', 'REAL-AUDIO' );
$ann = cfMember( $web, $mails, 'ann', cfGroup( $ada ) );
$bob = cfMember( $web, $mails, 'bob', cfGroup( $bea ) );

cfAs( $web, 'ann' );
[ $status, $location, $state ] = mrPortalPost( $web, [ 'file' => $song['id'], 'text' => 'With the real portal' ] );
$rows = cfRows( $web, 'SELECT * FROM media_comments' );
check( 'a member of the client comments: a 303 with the state sent, to the site where the portal names no page of the file, and one row of the member', $status === 303 && $state === 'sent' && str_starts_with( $location, '/?review='. $song['id'] ) === true && count( $rows ) === 1 && $rows[0]['member_id'] === $ann['id'] );

cfAs( $web, '' );
$visitor = mrPortalPost( $web, [ 'file' => $song['id'], 'text' => 'A visitor' ] );
cfAs( $web, 'bob' );
$other = mrPortalPost( $web, [ 'file' => $song['id'], 'text' => 'Another client' ] );
check( 'a visitor and a member of another client are the same 404, and nothing is written', $visitor[0] === 404 && $other[0] === 404 && json_encode( $visitor[3]['/nino/http/response']['header'] ) === json_encode( $other[3]['/nino/http/response']['header'] ) && count( cfRows( $web, 'SELECT * FROM media_comments' ) ) === 1 );

cfSignIn( $web, 'admin@example.org' );
$shared = cfPost( $web, 'crm-projects/share', [ 'id' => (string) $made['project']['id'], 'client' => (string) $bea['id'] ] );
cfAs( $web, 'bob' );
$guest = mrPortalPost( $web, [ 'file' => $song['id'], 'text' => 'As a guest' ] );
check( 'a member of the client the project was released to is a guest and writes nothing: the project was shared, and the post is the 409 of a guest or the 404 of a file that is none', $shared[0] === 200 && in_array( $guest[0], [ 404, 409 ], true ) === true && count( cfRows( $web, 'SELECT * FROM media_comments' ) ) === 1 );

// The gate of the portal: a client that has not taken note of the privacy text approves nothing - the post is sent to the page of the step, and nothing is written or mailed
cfSignIn( $web, 'admin@example.org' );
cfBody( $web, 'crm-files/download', [ 'id' => (string) $made['project']['id'], 'on' => true ] );
$mine = cfFile( $web, $folder, 'Gate.mp3', 'GATE' );
\Nino\Modules\Crm\Settings::set( $web, 'privacy_text', "Privacy\n\nWe keep what you tell us." );
cfAs( $web, 'ann' );
$mails = [];
$gated = mrApprove( $web, mrForm( $web, (string) $made['project']['id'], $mine['id'] ) );
check( 'where the portal has no page for the step the post is the 404 of a form that has no place to go: nothing is written',
	$gated[0] === 404 && cfRows( $web, 'SELECT * FROM records WHERE kind = :k', [ 'k' => 'approval' ] ) === [] );
$web['/nino/http/routes']['GET://portal/privacy'] = [ 'uri' => '/portal/privacy' ];
$gated = mrApprove( $web, mrForm( $web, (string) $made['project']['id'], $mine['id'] ) );
check( 'a client that has not taken note of the privacy text is sent to its page by the post of an approval: a 303 to the step of the gate, no record, no entry of the logbook',
	$gated[0] === 303 && $gated[1] === '/portal/privacy' && cfRows( $web, 'SELECT * FROM records WHERE kind = :k', [ 'k' => 'approval' ] ) === [] && cfRows( $web, 'SELECT * FROM logbook WHERE kind = :k', [ 'k' => 'approved' ] ) === [] );
cfSignIn( $web, 'admin@example.org' );
\Nino\Modules\Crm\Settings::set( $web, 'privacy_text', '' );
cfAs( $web, 'ann' );
$free = mrApprove( $web, mrForm( $web, (string) $made['project']['id'], $mine['id'] ) );
check( 'with no text to take note of the same post is an approval', $free[0] === 303 && mrApprovalState( $free[1] ) === 'approved' && \Nino\Modules\CrmMediareview\Approval::approved( $web, $mine['id'] ) === true );

check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

echo "\n". $GLOBALS['ninoChecks']. " checks, ". $GLOBALS['ninoFailures']. " failed\n";
exit( $GLOBALS['ninoFailures'] === 0 ? 0 : 1 );

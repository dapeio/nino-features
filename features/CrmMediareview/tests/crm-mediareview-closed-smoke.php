<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-mediareview-closed-smoke.php		The route of the customers for a file that takes no comment: a version that a customer approved. The comment of the customer is a 409 with the code crm_mediareview_closed, nothing is written, nothing is made a task and nothing is mailed;
 *																			a comment that was written before the approval stays; the actions of the owner are not affected: the owner answers on a closed file.
 *
 *	Usage: php features/CrmMediareview/tests/crm-mediareview-closed-smoke.php
 *	       NINO_ROOT=../nino php features/CrmMediareview/tests/crm-mediareview-closed-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/helpers.php';

$features = sys_get_temp_dir(). '/nino-crm-mediareview-closed-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Files', 'Crm', 'Pdf', 'CrmDocuments', 'CrmFiles', 'CrmPortal', 'CrmMediareview' ] as $name )
	cfCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-mediareview-closed-smoke.php names its own features directory\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

register_shutdown_function( static function() use ( $features ): void {

	foreach( (array) ( $GLOBALS['cfSandboxes'] ?? [] ) as $folder )
		cfRemove( (string) $folder );

	cfRemove( $features );
} );

require __DIR__. '/world.php';
require __DIR__. '/functions-approval.php';

$mails = [];
[ $web, $where, $ada, $bea, $mix, $folder, $files, $ann, $bob ] = mrApprovalWorld( 'mr-closed', $mails );
cfBody( $web, 'crm-files/download', [ 'id' => $mix, 'on' => true ] );
\Nino\Modules\Crm\Settings::set( $web, 'mediareview_notify_owner', '1' );
$track = $files['one'];
$other = $files['free'];
$before = \Nino\Modules\CrmMediareview\Comments::add( $web, $track['id'], [ 'kind' => 'member', 'id' => $ann['id'], 'group' => cfGroup( $ada ) ], null, 'Written before it closed', '', '' );
cfAs( $web, 'ann' );

$request = cfServe( $web, '/.crm/mediareview/comment', 'POST', [ 'file' => $track['id'], 'text' => 'Before the approval' ] );
check( 'a file that was not approved takes the comment', (int) $request['/nino/http/response']['statusCode'] === 303 );

[ $status ] = mrApprove( $web, mrForm( $web, $mix, $track['id'] ) );
\Nino\Mail::deliverQueued( $web, 100 );
$mails = [];
$rows = count( cfRows( $web, 'SELECT * FROM media_comments' ) );
$tasks = count( cfRows( $web, 'SELECT * FROM tasks' ) );
$request = cfServe( $web, '/.crm/mediareview/comment', 'POST', [ 'file' => $track['id'], 'text' => 'Too late', 'script' => '1' ] );
\Nino\Mail::deliverQueued( $web, 100 );
check( 'a version that was approved is a 409 crm_mediareview_closed for the script of the portal: nothing is written, no task is made and no mail is queued', $status === 303 && (int) $request['/nino/http/response']['statusCode'] === 409 && ( $request['/nino/http/response']['body']['code'] ?? '' ) === 'crm_mediareview_closed'
	&& count( cfRows( $web, 'SELECT * FROM media_comments' ) ) === $rows && count( cfRows( $web, 'SELECT * FROM tasks' ) ) === $tasks && $mails === [] );
$plain = cfServe( $web, '/.crm/mediareview/comment', 'POST', [ 'file' => $track['id'], 'text' => 'Too late, by form' ] );
$to = (string) ( $plain['/nino/http/response']['header']['Location'] ?? '' );
check( 'the same post of a form that was sent without the script is a 303 to the page of the file with the state closed, never the page of the kernel: nothing is written, no task is made and no mail is queued',
	(int) $plain['/nino/http/response']['statusCode'] === 303 && str_contains( $to, 'review='. $track['id'] ) === true && str_contains( $to, 'review-state=closed' ) === true
	&& count( cfRows( $web, 'SELECT * FROM media_comments' ) ) === $rows && count( cfRows( $web, 'SELECT * FROM tasks' ) ) === $tasks && $mails === [] );
$request = cfServe( $web, '/.crm/mediareview/comment', 'POST', [ 'file' => $other['id'], 'text' => 'Another title' ] );
check( 'another file of the project takes its comment as before', (int) $request['/nino/http/response']['statusCode'] === 303 );

cfSignIn( $web, 'admin@example.org' );
check( 'the comments that were written before the approval stay, and the owner goes on: the file is read and answered', count( cfRows( $web, 'SELECT * FROM media_comments WHERE file = :f', [ 'f' => $track['id'] ] ) ) === 2 && is_array( $before ) === true
	&& cfAnswer( $web, 'crm-mediareview/comments', [ 'file' => $track['id'] ] ) === '200 -' && cfAnswer( $web, 'crm-mediareview/answer', [ 'file' => $track['id'], 'parent' => $before['id'], 'text' => 'Noted' ] ) === '200 -' );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

echo "\n". $GLOBALS['ninoChecks']. " checks, ". $GLOBALS['ninoFailures']. " failed\n";
exit( $GLOBALS['ninoFailures'] === 0 ? 0 : 1 );

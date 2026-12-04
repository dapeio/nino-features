<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-mediareview-closed-smoke.php		The route of the customers for a file that takes no comment: Comments::closed() is the place where a later feature - the approval of a version - says so, and it says no for every file. This suite puts
 *																			the answer yes in a copy of the package and asks the route: the answer is a 409 with the code crm_mediareview_closed, nothing is written and nothing is mailed. The actions of the owner are not
 *																			affected: the owner answers on a closed file.
 *
 *	Usage: php features/CrmMediareview/tests/crm-mediareview-closed-smoke.php
 *	       NINO_ROOT=../nino php features/CrmMediareview/tests/crm-mediareview-closed-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/helpers.php';

$features = sys_get_temp_dir(). '/nino-crm-mediareview-closed-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Files', 'Crm', 'Pdf', 'CrmDocuments', 'CrmFiles', 'CrmMediareview' ] as $name )
	cfCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

cfCopy( __DIR__. '/fixtures/CrmPortal', $features. '/CrmPortal' );

// The copy of the package answers yes where the original answers no
$patched = (string) file_get_contents( $features. '/CrmMediareview/Comments/Comments.php' );
$closed = preg_replace( '/(public static function closed\( array &\$appData, string \$file \): bool \{\s*)return false;/', '$1return true;', $patched, 1, $count );
$count === 1 || exit( "the suite cannot close the copy of the package\n" );
file_put_contents( $features. '/CrmMediareview/Comments/Comments.php', $closed );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-mediareview-closed-smoke.php names its own features directory\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

register_shutdown_function( static function() use ( $features ): void {

	foreach( (array) ( $GLOBALS['cfSandboxes'] ?? [] ) as $folder )
		cfRemove( (string) $folder );

	cfRemove( $features );
} );

require __DIR__. '/world.php';

[ $project, $where ] = cfWorld( 'mr-closed', [ 'crm-portal', 'crm-mediareview' ] );
$web = cfRequest( $where );
cfSignIn( $web, 'admin@example.org' );
$mails = [];
cfTransport( $web, $mails );
$client = cfClient( $web );
$made = cfProject( $web, (int) $client['id'], 'Closed' );
$folder = \Nino\Modules\CrmFiles\Folders::of( $web, (string) $made['project']['id'] );
$track = cfFile( $web, $folder, 'Closed.mp3', 'CLOSED' );
$member = cfMember( $web, $mails, 'ann', cfGroup( $client ) );
\Nino\Modules\Crm\Settings::set( $web, 'mediareview_notify_owner', '1' );
cfAs( $web, 'ann' );

$request = cfServe( $web, '/.crm/mediareview/comment', 'POST', [ 'file' => $track['id'], 'text' => 'Too late' ] );
$mails = [];
\Nino\Mail::deliverQueued( $web, 100 );
check( 'a file that takes no comment is a 409 crm_mediareview_closed for the customer: nothing is written, no task is made and no mail is queued', (int) $request['/nino/http/response']['statusCode'] === 409 && ( $request['/nino/http/response']['body']['code'] ?? '' ) === 'crm_mediareview_closed'
	&& cfRows( $web, 'SELECT * FROM media_comments' ) === [] && cfRows( $web, 'SELECT * FROM tasks' ) === [] && $mails === [] );

cfSignIn( $web, 'admin@example.org' );
$answer = \Nino\Modules\CrmMediareview\Comments::add( $web, $track['id'], [ 'kind' => 'member', 'id' => $member['id'], 'group' => cfGroup( $client ) ], null, 'Written before it closed', '', '' );
check( 'the owner goes on: the comments of the file are read and answered', cfAnswer( $web, 'crm-mediareview/comments', [ 'file' => $track['id'] ] ) === '200 -' && cfAnswer( $web, 'crm-mediareview/answer', [ 'file' => $track['id'], 'parent' => $answer['id'], 'text' => 'Noted' ] ) === '200 -' );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

echo "\n". $GLOBALS['ninoChecks']. " checks, ". $GLOBALS['ninoFailures']. " failed\n";
exit( $GLOBALS['ninoFailures'] === 0 ? 0 : 1 );

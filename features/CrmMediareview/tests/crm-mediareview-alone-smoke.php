<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-mediareview-alone-smoke.php		The package in the states of the packages around it, over real requests: the portal off and removed (the route of the customers is not there and the owner's actions work), CRM files off and
 *																		removed (the package is not on and answers as something that is not there, and the deletion of a client refuses while its table is in the database), the package off and on.
 *
 *	Usage: php features/CrmMediareview/tests/crm-mediareview-alone-smoke.php
 *	       NINO_ROOT=../nino php features/CrmMediareview/tests/crm-mediareview-alone-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/helpers.php';

$features = sys_get_temp_dir(). '/nino-crm-mediareview-alone-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Files', 'Crm', 'Pdf', 'CrmDocuments', 'CrmFiles', 'CrmPortal', 'CrmMediareview' ] as $name )
	cfCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-mediareview-alone-smoke.php names its own features directory\n" );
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
 *	A world with a client, a project with a folder and a track in it, a member of the client, and a comment of the member
 *
 *	@return 	array											[ web, where, client, project id, folder id, track, member, mails ]
 */
function mrAloneWorld( string $name, array $more = [ 'crm-mediareview' ] ): array {

	[ $project, $where ] = cfWorld( $name, $more );
	$web = cfRequest( $where );
	cfSignIn( $web, 'admin@example.org' );
	$mails = [];
	cfTransport( $web, $mails );
	$client = cfClient( $web );
	$made = cfProject( $web, (int) $client['id'], 'Alone' );
	$folder = \Nino\Modules\CrmFiles\Folders::of( $web, (string) $made['project']['id'] );
	$track = cfFile( $web, $folder, 'Alone.mp3', 'ALONE' );
	$member = cfMember( $web, $mails, 'ann', cfGroup( $client ) );
	cfSignIn( $web, 'admin@example.org' );

	return [ $web, $where, $client, (string) $made['project']['id'], $folder, $track, $member, &$mails ];
}

$mineOf = static fn( array &$web ): array => array_keys( array_filter( \Nino\Modules\Crm\Api::actions( $web ), static fn( array $one ): bool => $one['package'] === 'crm-mediareview' ) );
/**	What the package has entered at the player of the page of a project and in the portal: the listener of the hook of the player and the places of the portal that are the package's	*/
$playerOf = static function( array &$web ): array {

	$listener = array_values( array_filter( \Nino\Callbacks::registered( $web, \Nino\Modules\CrmFiles\Tabs::PLAYER ), static fn( mixed $one ): bool => $one === [ \Nino\Modules\CrmMediareview\Player::class, 'callbackPlayer' ] ) );
	$slots = [];

	if( class_exists( \Nino\Modules\CrmPortal\Slots::class ) === true )
		foreach( [ 'words', 'style', 'script', 'owned', 'headAction', 'action', 'need', 'fresh' ] as $point )
			foreach( \Nino\Modules\CrmPortal\Slots::list( $web, $point ) as $entry )
				if( $entry['package'] === 'crm-mediareview' )
					$slots[] = $point;

	return [ count( $listener ), $slots ];
};

// --- The portal off: the owner works, the customers have no route ---------------------------------------------------------------------

echo "The portal off and on\n";

[ $web, $where, $client, $project, $folder, $track, $member ] = mrAloneWorld( 'mr-alone-portal-off' );
$post = cfServe( $web, '/.crm/mediareview/comment', 'POST', [ 'file' => $track['id'], 'text' => 'No portal' ] );
check( 'without the portal there is no route of the customers: the post to it is a 404 of the site, and no comment is written', $post['/nino/http/response']['statusCode'] === 404 && cfRows( $web, 'SELECT * FROM media_comments' ) === [] && isset( $web['/nino/http/routes']['POST://.crm/mediareview/comment'] ) === false && \Nino\Modules\Crm\Hosts::shared( $web, '/.crm/mediareview/comment' ) === false );
$made = \Nino\Modules\CrmMediareview\Comments::add( $web, $track['id'], [ 'kind' => 'member', 'id' => $member['id'], 'group' => cfGroup( $client ) ], 3.0, 'Written by hand', '', '' );
check( 'the five actions of the owner work all the same, with the comments there are: the owner reads, answers, marks and deletes them and lists the approvals', count( $mineOf( $web ) ) === 5 && cfAnswer( $web, 'crm-mediareview/comments', [ 'file' => $track['id'] ] ) === '200 -'
	&& cfAnswer( $web, 'crm-mediareview/answer', [ 'file' => $track['id'], 'parent' => $made['id'], 'text' => 'Fine' ] ) === '200 -' && cfAnswer( $web, 'crm-mediareview/done', [ 'file' => $track['id'], 'id' => $made['id'] ] ) === '200 -'
	&& cfAnswer( $web, 'crm-mediareview/delete', [ 'file' => $track['id'], 'id' => $made['id'] ] ) === '200 -' && cfAnswer( $web, 'crm-mediareview/approvals', [ 'project' => $project ] ) === '200 -' );
$approve = cfServe( $web, '/.crm/mediareview/approve', 'POST', [ 'file' => $track['id'], 'project' => $project ] );
check( 'without the portal the route of the approval is not there either: 404 of the site, no approval is kept', $approve['/nino/http/response']['statusCode'] === 404 && count( \Nino\Modules\CrmMediareview\Approval::all( $web ) ) === 0 && isset( $web['/nino/http/routes']['POST://.crm/mediareview/approve'] ) === false );
check( 'the data block part says the portal is not on', \Nino\Modules\CrmMediareview\Surface::data( $web )['portal'] === false );
check( 'without the portal the package has no listener at the player of the page of a project and no place in the portal', $playerOf( $web ) === [ 0, [] ] );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

[ $web, $where, $client, $project, $folder, $track, $member ] = mrAloneWorld( 'mr-alone-portal-on', [ 'crm-portal', 'crm-mediareview' ] );
check( 'with the portal on the route is entered and the part of the data block says so', isset( $web['/nino/http/routes']['POST://.crm/mediareview/comment'] ) === true && \Nino\Modules\CrmMediareview\Surface::data( $web )['portal'] === true );
check( 'with the portal on the package answers at the player of the page of a project and has its words, its style sheet, its script, its path and its sentence on the list of the projects in the portal', $playerOf( $web ) === [ 1, [ 'words', 'style', 'script', 'owned', 'headAction', 'action', 'need', 'fresh' ] ] );
\Nino\Features::deactivate( $web, 'crm-portal' );
$off = cfRequest( $where );
cfSignIn( $off, 'admin@example.org' );
$off['./cf/members'] = $web['./cf/members'] ?? [];
$post = cfServe( $off, '/.crm/mediareview/comment', 'POST', [ 'file' => $track['id'], 'text' => 'Gone' ] );
check( 'a portal that is switched off takes the route with it: 404, nothing is written', $post['/nino/http/response']['statusCode'] === 404 && cfRows( $off, 'SELECT * FROM media_comments' ) === [] && count( $mineOf( $off ) ) === 5 );
cfRemove( $features. '/CrmPortal' );
$removed = cfRequest( $where );
cfSignIn( $removed, 'admin@example.org' );
$post = cfServe( $removed, '/.crm/mediareview/comment', 'POST', [ 'file' => $track['id'], 'text' => 'Gone' ] );
check( 'a portal that is removed is the same: the route is not there, the actions work, and nothing said a thing', $post['/nino/http/response']['statusCode'] === 404 && count( $mineOf( $removed ) ) === 5 && cfAnswer( $removed, 'crm-mediareview/comments', [ 'file' => $track['id'] ] ) === '200 -' );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

// --- The package off and on --------------------------------------------------------------------------------------------------------

echo "The package off and on\n";

cfCopy( $source. '/CrmPortal', $features. '/CrmPortal', [ 'tests' ] );
[ $web, $where, $client, $project, $folder, $track, $member ] = mrAloneWorld( 'mr-alone-self', [ 'crm-portal', 'crm-mediareview' ] );
\Nino\Modules\CrmMediareview\Comments::add( $web, $track['id'], [ 'kind' => 'member', 'id' => $member['id'], 'group' => cfGroup( $client ) ], null, 'Kept', '', '' );
check( 'the package is switched off', \Nino\Features::deactivate( $web, 'crm-mediareview' ) === true );
$self = cfRequest( $where );
cfSignIn( $self, 'admin@example.org' );
check( 'switched off, the package enters nothing: no action, no route, no listener of Files and of the members - and Files and CRM files go on', $mineOf( $self ) === [] && cfAnswer( $self, 'crm-mediareview/comments', [ 'file' => $track['id'] ] ) === '404 action'
	&& isset( $self['/nino/http/routes']['POST://.crm/mediareview/comment'] ) === false && cfAnswer( $self, 'crm-files/list', [ 'folder' => $folder ] ) === '200 -' && $playerOf( $self ) === [ 0, [] ] );
check( 'the deletion of a client answers that a package is off while its table has comments, and nothing is deleted', cfPost( $self, 'crm-clients/delete', [ 'id' => (string) $client['id'], 'confirm' => $client['number'] ] )[1]['code'] === 'crm_package_off' && \Nino\Modules\Crm\Clients::get( $self, (int) $client['id'] ) !== null );
check( 'the test phase refuses in the same way', cfPost( $self, 'crm/wipe', [ 'confirm' => \Nino\Modules\Crm\Wipe::word( $self ) ] )[1]['code'] === 'crm_package_off' );
check( 'switched on, it has the comment it kept and works', \Nino\Features::activate( $self, 'crm-mediareview' ) === true && count( cfRows( $self, 'SELECT * FROM media_comments' ) ) === 1 );
$on = cfRequest( $where );
cfSignIn( $on, 'admin@example.org' );
check( '...and the deletion of the client deletes the comment with it', count( $mineOf( $on ) ) === 5 && cfPost( $on, 'crm-clients/delete', [ 'id' => (string) $client['id'], 'confirm' => $client['number'] ] )[0] === 200 && cfRows( $on, 'SELECT * FROM media_comments' ) === [] );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

// --- An approved version and the package off ---------------------------------------------------------------------------------------

echo "An approved version and the package off\n";

[ $web, $where, $client, $project, $folder, $track, $member ] = mrAloneWorld( 'mr-alone-approved', [ 'crm-portal', 'crm-mediareview' ] );
$web['/nino/http/routes']['GET://portal/projects'] = [ 'uri' => '/portal/projects', 'body' => '<p>page</p>' ];
cfBody( $web, 'crm-files/download', [ 'id' => $project, 'on' => true ] );
cfAs( $web, 'ann' );
$mailsOff = [];
cfTransport( $web, $mailsOff );
[ , $location ] = mrApprove( $web, mrForm( $web, $project, $track['id'] ) );
cfSignIn( $web, 'admin@example.org' );
check( 'a version is approved, and the file is held', mrApprovalState( $location ) === 'approved' && cfAnswer( $web, 'crm-files/delete', [ 'id' => $track['id'] ] ) === '409 crm_mediareview_approved' );
\Nino\Features::deactivate( $web, 'crm-mediareview' );
$off = cfRequest( $where );
cfSignIn( $off, 'admin@example.org' );
$list = json_decode( (string) json_encode( cfBody( $off, 'crm-files/list', [ 'folder' => $folder ] ) ), true )['list'] ?? [];
check( 'with the package off CRM files shows the file as any other: no part of the package in its row, and nobody holds it back - the change that was refused is made: the decision is that nobody protects an approved version where the package is off',
	count( $list ) === 1 && ( $list[0]['packages'] ?? null ) === [] && cfAnswer( $off, 'crm-files/rename', [ 'id' => $track['id'], 'name' => 'Alone2.mp3' ] ) === '200 -' && cfAnswer( $off, 'crm-files/delete', [ 'id' => $track['id'] ] ) === '200 -' );
check( 'the record of the approval is still in the database, and the core still knows that a record names the project - the core refuses to delete it, with its own sentence, as it has no hold of the package to ask',
	count( cfRows( $off, 'SELECT * FROM records WHERE kind = :k', [ 'k' => 'approval' ] ) ) === 1 && \Nino\Modules\Crm\Records::namesProject( $off, $project ) === true && \Nino\Modules\Crm\Projects::held( $off, $project, 'delete' ) === null );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

// --- CRM files off and removed -------------------------------------------------------------------------------------------------------

echo "CRM files off and removed\n";

[ $web, $where, $client, $project, $folder, $track, $member ] = mrAloneWorld( 'mr-alone-files', [ 'crm-portal', 'crm-mediareview' ] );
$refused = \Nino\Features::deactivate( $web, 'crm-files' );
$without = cfRequest( $where );
cfSignIn( $without, 'admin@example.org' );
check( 'CRM files cannot be switched off under the package that needs it: the kernel refuses and names the package, and both stay on', is_string( $refused ) === true && str_contains( $refused, 'crm-mediareview' ) === true && \Nino\Modules\Crm::featureOn( $without, 'crm-files' ) === true && \Nino\Modules\Crm::featureOn( $without, 'crm-mediareview' ) === true );
\Nino\Features::deactivate( $web, 'crm-mediareview' );
\Nino\Features::deactivate( $web, 'crm-files' );
$files = cfRequest( $where );
cfSignIn( $files, 'admin@example.org' );
check( 'with CRM files off and the package off nothing of the package is there: no action, no route, no setting, and the core says nothing', $mineOf( $files ) === [] && isset( $files['/nino/http/routes']['POST://.crm/mediareview/comment'] ) === false && \Nino\Modules\Crm\Settings::known( $files, 'mediareview_length' ) === false && ninoWarnings() === [] );
cfRemove( $features. '/CrmFiles' );
$gone = cfRequest( $where );
cfSignIn( $gone, 'admin@example.org' );
check( 'with CRM files removed it is the same: the core runs and the package is not on', $mineOf( $gone ) === [] && \Nino\Modules\Crm::featureOn( $gone, 'crm' ) === true && \Nino\Modules\Crm::featureOn( $gone, 'crm-mediareview' ) === false && cfAnswer( $gone, 'crm-mediareview/comments', [ 'file' => $track['id'] ] ) === '404 action' );
check( 'nothing of this said a thing to the log of PHP, but what the missing package says', count( array_filter( ninoWarnings(), static fn( string $one ): bool => str_contains( $one, 'crm-files' ) === false && str_contains( $one, 'CrmFiles' ) === false ) ) === 0 );

echo "\n". $GLOBALS['ninoChecks']. " checks, ". $GLOBALS['ninoFailures']. " failed\n";
exit( $GLOBALS['ninoFailures'] === 0 ? 0 : 1 );

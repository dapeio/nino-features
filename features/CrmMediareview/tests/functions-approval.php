<?php
declare(strict_types=1);

// The helpers of the suite of the approval: the post to the route, the form of a version and a world with two clients

use Nino\Modules\CrmMediareview\Approval;

/**
 *	A post to the route of the approval
 *
 *	@return 	array											[ status, Location, request ]
 */
function mrApprove( array &$web, array $post, bool $csrf = true ): array {

	$request = cfServe( $web, '/.crm/mediareview/approve', 'POST', $post, $csrf );
	$response = $request['/nino/http/response'];

	return [ (int) $response['statusCode'], (string) ( $response['header']['Location'] ?? '' ), $request ];
}

/**
 *	The state a Location names
 */
function mrApprovalState( string $location ): string {

	return preg_match( '/approval-state=([a-z]+)/D', $location, $found ) === 1 ? $found[1] : '';
}

/**
 *	The fields of the form of a version, as the page of the portal would send them
 */
function mrForm( array &$web, string $project, string $file, string $note = '' ): array {

	return [ 'project' => $project, 'file' => $file, 'shown' => Approval::hash( (array) \Nino\Modules\CrmFiles\Scope::get( $web, $project ), (array) \Nino\Modules\Files::file( $web, $file ) ), 'note' => $note ];
}

/**
 *	A world with two clients, the files of a project of the first and a member of each
 *
 *	@return 	array
 */
function mrApprovalWorld( string $name, array &$mails, array $more = [] ): array {

	[ $project, $where ] = cfWorld( $name, array_merge( [ 'crm-portal', 'crm-mediareview' ], $more ) );
	$web = cfRequest( $where );
	cfSignIn( $web, 'admin@example.org' );
	cfTransport( $web, $mails );
	$ada = cfClient( $web );
	$bea = cfClient( $web, [ 'name' => 'Bea Example', 'company' => 'Bea GmbH' ] );
	$mixed = cfProject( $web, (int) $ada['id'], 'Mix' );
	$mix = (string) $mixed['project']['id'];
	$folder = \Nino\Modules\CrmFiles\Folders::of( $web, $mix );
	$beaProject = cfProject( $web, (int) $bea['id'], 'Beas' );
	$beaFolder = \Nino\Modules\CrmFiles\Folders::of( $web, (string) $beaProject['project']['id'] );
	$staff = \Nino\Modules\Files\Store::addFolder( $web, 'staff', 'Staff' );
	$web['/nino/http/routes']['GET://portal/projects'] = [ 'uri' => '/portal/projects', 'body' => '<p>page</p>' ];

	$files = [
		'one'    => cfFile( $web, $folder, 'Song.01.mp3', 'SONG-ONE' ),
		'two'    => cfFile( $web, $folder, 'Song.02.mp3', 'SONG-TWO' ),
		'clip'   => cfFile( $web, $folder, 'Clip.mp4', 'CLIP', [ 'kind' => 'owner', 'id' => '' ], true, 'video/mp4' ),
		'text'   => cfFile( $web, $folder, 'Notes.txt', 'NOTES', [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' ),
		'final'  => cfFile( $web, $folder, 'Master.mp3', 'MASTER', [ 'kind' => 'owner', 'id' => '' ], true, 'audio/mpeg', 5, true ),
		'bare'   => cfFile( $web, $folder, 'Bare.mp3', 'BARE' ),
		'free'   => cfFile( $web, $folder, 'Free.mp3', 'FREE' ),
		'bea'    => cfFile( $web, $beaFolder, 'Bea.mp3', 'BEA' ),
		'staff'  => cfFile( $web, $staff['id'], 'Staff.mp3', 'STAFF' ),
	];

	// A file whose bytes are not on the server any more: the entry stays and says so
	cfAnswer( $web, 'crm-files/remove', [ 'id' => $files['bare']['id'] ] ) === '200 -' || fwrite( STDERR, "the bytes of the bare file were not removed\n" );

	$ann = cfMember( $web, $mails, 'ann', cfGroup( $ada ) );
	$bob = cfMember( $web, $mails, 'bob', cfGroup( $bea ) );

	return [ $web, $where, $ada, $bea, $mix, $folder, $files, $ann, $bob ];
}

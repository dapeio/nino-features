<?php
declare(strict_types=1);

use Nino\Modules\CrmMediareview\Comments;

/**
 *	A world of its own with two clients, a member each, a project with a folder and a track each, and comments on the tracks
 *
 *	@return 	array											[ web, where, [ client, ... ], [ member, ... ], [ track, ... ] ]
 */
function mrErase( string $name ): array {

	[ $project, $where ] = cfWorld( $name, [ 'crm-portal', 'crm-mediareview' ] );
	$web = cfRequest( $where );
	cfSignIn( $web, 'admin@example.org' );
	$mails = [];
	cfTransport( $web, $mails );
	$clients = [];
	$members = [];
	$tracks = [];

	foreach( [ 'Xena Example', 'Yan Example' ] as $title ) {
		$client = cfClient( $web, [ 'name' => $title ] );
		$made = cfProject( $web, (int) $client['id'], 'Mix' );
		$folder = \Nino\Modules\CrmFiles\Folders::of( $web, (string) $made['project']['id'] );
		$member = \Nino\Modules\Members::add( $web, strtolower( substr( $title, 0, 3 ) ). '@example.org', substr( $title, 0, 3 ), cfGroup( $client ) );
		$track = cfFile( $web, $folder, 'Track.mp3', 'TRACK-'. $title );
		$root = Comments::add( $web, $track['id'], [ 'kind' => 'member', 'id' => $member['id'], 'group' => cfGroup( $client ) ], 12.5, 'Root of '. $title, '', '/portal' );
		Comments::add( $web, $track['id'], [ 'kind' => 'owner' ], null, 'Answer to '. $title, $root['id'], '' );
		Comments::add( $web, $track['id'], [ 'kind' => 'member', 'id' => $member['id'], 'group' => cfGroup( $client ) ], null, 'Second of '. $title, '', '/portal' );
		$clients[] = $client;
		$members[] = $member;
		$tracks[] = $track;
	}

	return [ $web, $where, $clients, $members, $tracks ];
}

$rowsOf = static fn( array &$web, string $file ): int => (int) cfRows( $web, 'SELECT COUNT(*) AS n FROM media_comments WHERE file = :f', [ 'f' => $file ] )[0]['n'];

echo "The deletion of a client\n";

[ $e, $eWhere, $eClients, $eMembers, $eTracks ] = mrErase( 'mr-erase' );
// A comment of a member of the first client on a file that lies in the folder of the second: the file was moved there after it was written
\Nino\Modules\Crm\Db::exec( $e, 'INSERT INTO media_comments ( id, file, author, member_id, text, created ) VALUES ( \'cccccccccccc\', :file, \'member\', :member, \'Moved\', \'2026-01-01T00:00:00Z\' )', [ 'file' => $eTracks[1]['id'], 'member' => $eMembers[0]['id'] ] );
\Nino\Modules\Crm\Db::exec( $e, 'INSERT INTO media_comments ( id, file, author, text, created ) VALUES ( \'111111111111\', :file, \'owner\', \'Digits\', \'2026-01-01T00:00:00Z\' )', [ 'file' => $eTracks[0]['id'] ] );
check( 'the world has three comments on each track, one of them with an id of twelve digits, and one of the first member on the track of the second', $rowsOf( $e, $eTracks[0]['id'] ) === 4 && $rowsOf( $e, $eTracks[1]['id'] ) === 4 );

$preview = json_decode( (string) json_encode( cfBody( $e, 'crm-clients/delete-preview', [ 'id' => (string) $eClients[0]['id'] ] ) ), true );
check( 'the preview of the deletion of a client names the comments that go with it, counted as the deletion deletes them: the comments and their answers on the files of its folders', ( $preview['preview']['counts']['comments'] ?? -1 ) === 5 );

$deleted = cfPost( $e, 'crm-clients/delete', [ 'id' => (string) $eClients[0]['id'], 'confirm' => $eClients[0]['number'] ] );
check( 'the deletion of a client deletes the comments on its files and the answers to them, and no comment of another client', $deleted[0] === 200 && ( $deleted[1]['counts']['comments'] ?? -1 ) === 5 && $rowsOf( $e, $eTracks[0]['id'] ) === 0 && $rowsOf( $e, $eTracks[1]['id'] ) === 3 );

echo "The account of a member, the file, the test phase\n";

\Nino\Modules\Members::remove( $e, $eMembers[1]['id'] );
check( 'a member that is removed leaves its comments to the conversation of the project, with no account: nothing of the rows is gone but the key of the account', $rowsOf( $e, $eTracks[1]['id'] ) === 3 && cfRows( $e, 'SELECT member_id FROM media_comments WHERE author = \'member\'' ) === [ [ 'member_id' => '' ], [ 'member_id' => '' ] ] );

$gone = \Nino\Modules\Files::deleteFile( $e, $eTracks[1]['id'] );
check( 'a file that is deleted takes its comments with it, whoever deletes it', is_array( $gone ) === true && $rowsOf( $e, $eTracks[1]['id'] ) === 0 && cfRows( $e, 'SELECT * FROM media_comments' ) === [] );

[ $w, $wWhere, $wClients, $wMembers, $wTracks ] = mrErase( 'mr-wipe' );
// A file that is moved into a folder of the site is no file of a client: the test phase does not delete it, and the comments on it are the test phase's to delete all the same
$wStaff = \Nino\Modules\Files\Store::addFolder( $w, 'staff', 'Staff' );
\Nino\Modules\Files::moveFile( $w, $wTracks[0]['id'], (string) $wStaff['id'] );
$wiped = cfPost( $w, 'crm/wipe', [ 'confirm' => \Nino\Modules\Crm\Wipe::word( $w ) ] );
check( 'the test phase deletes every comment, those on a file that stays too, and says how many', $wiped[0] === 200 && ( json_decode( (string) json_encode( $wiped[1] ), true )['comments'] ?? -1 ) === 6 && cfRows( $w, 'SELECT * FROM media_comments' ) === [] );

echo "The status\n";

[ $s, $sWhere, $sClients, $sMembers, $sTracks ] = mrErase( 'mr-status' );
\Nino\Modules\Crm\Db::exec( $s, 'INSERT INTO media_comments ( id, file, author, text, created ) VALUES ( \'aaaaaaaaaaaa\', \'bbbbbbbbbbbb\', \'owner\', \'Loose\', \'2026-01-01T00:00:00Z\' )' );
$line = static fn( array &$web ): array => array_values( array_filter( (array) ( cfBody( $web, 'crm/status' )['lines'] ?? [] ), static fn( mixed $one ): bool => is_array( $one ) === true && ( $one['key'] ?? '' ) === 'mediareview-comments' ) )[0] ?? [];
$loose = $line( $s );
check( 'a comment of a file Files does not have is said by the status, with how many files', $loose['state'] === 'loose' && $loose['count'] === 1 && ( $loose['fixable'] ?? true ) !== false );
$fixed = cfPost( $s, 'crm/setup', [ 'key' => 'mediareview-comments' ] );
check( 'the fix deletes them, and the comments of files that are there stay', $fixed[0] === 200 && $line( $s )['state'] === 'ok' && cfRows( $s, 'SELECT * FROM media_comments WHERE id = \'aaaaaaaaaaaa\'' ) === [] && count( cfRows( $s, 'SELECT * FROM media_comments' ) ) === 6 );

$index = $sWhere. '/private/data/files.php';
$kept = (string) file_get_contents( $index );
\Nino\Modules\Crm\Db::exec( $s, 'INSERT INTO media_comments ( id, file, author, text, created ) VALUES ( \'aaaaaaaaaaaa\', \'bbbbbbbbbbbb\', \'owner\', \'Loose\', \'2026-01-01T00:00:00Z\' )' );
$sMails = [];
cfTransport( $s, $sMails );
$zed = cfMember( $s, $sMails, 'zed', cfGroup( $sClients[0] ) );
$zedSession = $s['./cf/members'];
file_put_contents( $index, '<?php this is not php' );
$broken = cfRequest( $sWhere );
cfSignIn( $broken, 'admin@example.org' );
$unread = $line( $broken );
$refusedFix = cfPost( $broken, 'crm/setup', [ 'key' => 'mediareview-comments' ] );
check( 'an index of Files that cannot be read is no list of nothing: the status says index and no number, the fix refuses, and no comment is deleted', $unread['state'] === 'index' && $refusedFix[0] !== 200 && count( cfRows( $broken, 'SELECT * FROM media_comments' ) ) === 7 );
$overview = json_decode( (string) json_encode( cfBody( $broken, 'crm/overview' ) ), true )['packages']['crm-mediareview'] ?? [];
check( '...the first screen says index false and carries no number', $overview === [ 'index' => false ] );
// Where the rows are made with a number from an index that cannot be read the call ends in an error: the pin is a line of its own, and no crash
try {
	$unreadRows = \Nino\Modules\Crm\Projects::list( $broken );
}
catch( \Throwable $e ) {
	$unreadRows = [];
}

check( '...and the rows of the projects say no number of open comments, where they would say 0: an index that cannot be read says nothing, and the rows of the world have a project each', count( $unreadRows ) === 2 && array_filter( $unreadRows, static fn( array $row ): bool => array_key_exists( 'comments_open', $row ) === true ) === [] );
$ownerAnswers = [];

foreach( [ 'crm-mediareview/comments' => [ 'file' => $sTracks[0]['id'] ], 'crm-mediareview/answer' => [ 'file' => $sTracks[0]['id'], 'parent' => 'aaaaaaaaaaaa', 'text' => 'x' ], 'crm-mediareview/done' => [ 'file' => $sTracks[0]['id'], 'id' => 'aaaaaaaaaaaa' ], 'crm-mediareview/delete' => [ 'file' => $sTracks[0]['id'], 'id' => 'aaaaaaaaaaaa' ], 'crm-mediareview/approvals' => [ 'project' => '00001' ] ] as $action => $data )
{
	// Without the guard of the index the file is looked up in it: the error of PHP is the answer, and the pin is a line and no crash
	try {
		$ownerAnswers[$action] = cfAnswer( $broken, $action, $data );
	}
	catch( \Throwable $e ) {
		$ownerAnswers[$action] = 'error';
	}
}

check( 'the five actions of the owner say 503 crm_files_index while the index of Files cannot be read: it is no list of nothing, and no 404 says the file is none', array_values( array_unique( $ownerAnswers ) ) === [ '503 crm_files_index' ] );
$wipeBroken = cfPost( $broken, 'crm/wipe', [ 'confirm' => \Nino\Modules\Crm\Wipe::word( $broken ) ] );
check( '...and the deletion of a client and the test phase end before anything is deleted, the fail closed answer of a step that cannot look', $wipeBroken[0] !== 200 && count( cfRows( $broken, 'SELECT * FROM media_comments' ) ) === 7 );
$broken['./cf/members'] = $zedSession;
cfAs( $broken, 'zed' );
$brokenPost = null;

// A route that looks the file up in an index that cannot be read ends in the error of PHP; the pin is a line of its own for that, and no crash
try {
	$brokenPost = cfServe( $broken, '/.crm/mediareview/comment', 'POST', [ 'file' => $sTracks[0]['id'], 'text' => 'Index broken' ] );
}
catch( \Throwable $e ) {
	$brokenPost = null;
}

check( 'a member who posts while the index of Files cannot be read is told neither that the file is none nor that the comment is sent: the file is not looked up, and nothing is written', $brokenPost !== null && (int) $brokenPost['/nino/http/response']['statusCode'] === 503 && ( $brokenPost['/nino/http/response']['header']['Retry-After'] ?? '' ) === '5' && count( cfRows( $broken, 'SELECT * FROM media_comments' ) ) === 7 );

file_put_contents( $index, $kept );
$reread = cfRequest( $sWhere );
cfSignIn( $reread, 'admin@example.org' );
$readRows = \Nino\Modules\Crm\Projects::list( $reread );
check( '...and once it can be read the rows say the number: the two comments of members that are open on each project', count( array_filter( $readRows, static fn( array $row ): bool => ( $row['comments_open'] ?? null ) === 2 ) ) === 2 );

// An index that is not there is no list of nothing either: the file of the index is taken away, and the comments are the same seven
rename( $index, $index. '.away' );
$missing = cfRequest( $sWhere );
cfSignIn( $missing, 'admin@example.org' );
$absent = $line( $missing );
$absentFix = cfPost( $missing, 'crm/setup', [ 'key' => 'mediareview-comments' ] );
check( 'an index of Files that is not there while comments are is no list of nothing: the status says index and not loose, the fix refuses, and every comment is still there', $absent['state'] === 'index' && ( $absent['fixable'] ?? true ) === false && $absentFix[0] !== 200 && count( cfRows( $missing, 'SELECT * FROM media_comments' ) ) === 7 );
check( '...the first screen says index false, and the rows of the projects carry no number', ( json_decode( (string) json_encode( cfBody( $missing, 'crm/overview' ) ), true )['packages']['crm-mediareview'] ?? [] ) === [ 'index' => false ] && array_filter( \Nino\Modules\Crm\Projects::list( $missing ), static fn( array $row ): bool => array_key_exists( 'comments_open', $row ) === true ) === [] );
rename( $index. '.away', $index );

// The accounts of the members cannot be read: the comments of the members of a client are not known, and the deletion of the client ends before anything is deleted
[ $a, $aWhere, $aClients, $aMembers, $aTracks ] = mrErase( 'mr-accounts' );
$accounts = $aWhere. '/private/data/members.php';
$accountsKept = (string) file_get_contents( $accounts );
file_put_contents( $accounts, '<?php this is not php' );
$unreadable = cfRequest( $aWhere );
cfSignIn( $unreadable, 'admin@example.org' );
$heldPreview = json_decode( (string) json_encode( cfBody( $unreadable, 'crm-clients/delete-preview', [ 'id' => (string) $aClients[0]['id'] ] ) ), true )['preview'] ?? [];
// Without the hold the step that deletes ends in an error of PHP, and the transaction goes back: the pin is a line of its own, and no crash
try {
	$refusedDelete = cfPost( $unreadable, 'crm-clients/delete', [ 'id' => (string) $aClients[0]['id'], 'confirm' => $aClients[0]['number'] ] );
}
catch( \Throwable $e ) {
	$refusedDelete = [ 0, null ];
}

check( 'accounts of members that cannot be read are no list of nobody: the client is held back - the preview says so and names the package - the deletion ends before anything is deleted, and its comments are there', $heldPreview['deletable'] === false && in_array( \Nino\Modules\CrmMediareview::KEY, array_column( $heldPreview['features'], 'key' ), true ) === true && $refusedDelete[0] === 409 && \Nino\Modules\Crm\Clients::get( $unreadable, (int) $aClients[0]['id'] ) !== null && count( cfRows( $unreadable, 'SELECT * FROM media_comments' ) ) === 6 );
file_put_contents( $accounts, $accountsKept );
ninoWarnings();

$warned = ninoWarnings();
check( 'nothing of this said a thing to the log of PHP, but what the broken index said', count( array_filter( $warned, static fn( string $one ): bool => str_contains( $one, 'files' ) === false && str_contains( $one, 'index' ) === false && str_contains( $one, 'Files' ) === false ) ) === 0 );

<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-files-portal-smoke.php		The package with the REAL portal on, over real requests: what a member of a client, a guest of a released project, an account that is linked to no client and the account of another client have of a file by the
 *																route of Files - while the download of the project is closed and open, while a step of the gate is pending, once a release is taken back or the link of the account is gone - and the page the portal gives a link for a
 *																customer to a file. The package of the fixtures that stands for the portal in the other suites is not in this sandbox: two features with the key crm-portal never share one.
 *
 *	Usage: php features/CrmFiles/tests/crm-files-portal-smoke.php
 *	       NINO_ROOT=../nino php features/CrmFiles/tests/crm-files-portal-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/helpers.php';

$features = sys_get_temp_dir(). '/nino-crm-files-portal-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Files', 'Crm', 'CrmFiles', 'CrmPortal' ] as $name )
	cfCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-files-portal-smoke.php names its own features directory\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

register_shutdown_function( static function() use ( $features ): void {

	foreach( (array) ( $GLOBALS['cfSandboxes'] ?? [] ) as $folder )
		cfRemove( (string) $folder );

	cfRemove( $features );
} );

require __DIR__. '/world.php';

// --- The world: three clients, a project of the first that is released to the second, and the accounts ------------------------------------

echo "The world with the portal\n";

[ $project, $where ] = cfWorld( 'cf-portal', [ 'crm-portal' ] );

$web = cfRequest( $where );
cfSignIn( $web, 'admin@example.org' );
ninoWarnings();

// The page of a project is a page of the site: the project gives it its address, as the pages of the portal are tested with
$web['/nino/http/routes']['GET://portal/projects'] = [ 'uri' => '/portal/projects', 'body' => '<p>page</p>' ];

$ada = cfClient( $web );
$bea = cfClient( $web, [ 'name' => 'Bea Example' ] );
$cy = cfClient( $web, [ 'name' => 'Cy Example' ] );
$made = cfProject( $web, (int) $ada['id'], 'Mix' );
$mixId = (string) $made['project']['id'];
$folder = \Nino\Modules\CrmFiles\Folders::of( $web, $mixId );

$mails = [];
cfTransport( $web, $mails );
$ann = cfMember( $web, $mails, 'ann', cfGroup( $ada ) );
$bob = cfMember( $web, $mails, 'bob', cfGroup( $bea ) );
$carol = cfMember( $web, $mails, 'carol', cfGroup( $ada ) );
$dan = cfMember( $web, $mails, 'dan', cfGroup( $cy ) );
cfSignIn( $web, 'admin@example.org' );

// ann, bob and dan are the accounts of their clients; carol is in the group of the first client and is linked to none
$linked = [ \Nino\Modules\CrmPortal\Accounts::link( $web, (int) $ada['id'], $ann['id'] ), \Nino\Modules\CrmPortal\Accounts::link( $web, (int) $bea['id'], $bob['id'] ), \Nino\Modules\CrmPortal\Accounts::link( $web, (int) $cy['id'], $dan['id'] ) ];
check( 'the accounts of the suite are signed in and linked to their clients - and the one in the group of the first client is linked to none', $ann['signed'] === true && $bob['signed'] === true && $carol['signed'] === true && $dan['signed'] === true && $linked === [ true, true, true ]
	&& \Nino\Modules\CrmPortal\Accounts::clientOf( $web, $carol['id'] ) === null && ( \Nino\Modules\CrmPortal\Accounts::clientOf( $web, $ann['id'] )['number'] ?? '' ) === $ada['number'] );

$song = cfFile( $web, $folder, 'Song.01.mp3', 'SONG-BYTES' );
$final = cfFile( $web, $folder, 'Song.final.wav', 'FINAL-BYTES', [ 'kind' => 'owner', 'id' => '' ], true, 'audio/x-wav', 5, true );
$sheet = cfFile( $web, $folder, 'Notes.final.pdf', 'PDF-BYTES', [ 'kind' => 'owner', 'id' => '' ], true, 'application/pdf', 5, true );
$brief = cfFile( $web, $folder, 'Brief.pdf', 'BRIEF-BYTES', [ 'kind' => 'owner', 'id' => '' ], true, 'application/pdf' );
$secret = cfFile( $web, $folder, 'Secret.final.wav', 'SECRET', [ 'kind' => 'owner', 'id' => '' ], false, 'audio/x-wav', 5, true );
$theirs = cfFile( $web, $folder, 'Theirs.mp3', 'THEIRS', [ 'kind' => 'member', 'id' => $ann['id'] ] );

$read = static function( string $who ) use ( &$web, $song, $final, $sheet, $brief, $secret, $theirs ): array {

	cfAs( $web, $who );

	return [ 'song' => cfDownload( $web, $song['id'] ), 'final' => cfDownload( $web, $final['id'] ), 'final-save' => cfDownload( $web, $final['id'], '?download=1' ), 'pdf' => cfDownload( $web, $sheet['id'] ), 'brief' => cfDownload( $web, $brief['id'] ), 'secret' => cfDownload( $web, $secret['id'] ),
		'theirs-save' => cfDownload( $web, $theirs['id'], '?download=1' ) ];
};
$none = array_fill_keys( [ 'song', 'final', 'final-save', 'pdf', 'brief', 'secret', 'theirs-save' ], 404 );
$release = static function( bool $on ) use ( &$web, $mixId ): void {

	cfAs( $web, '' );
	cfSignIn( $web, 'admin@example.org' );
	cfPost( $web, 'crm-files/download', [ 'id' => $mixId, 'on' => $on ] );
};
$privacy = static function( string $text ) use ( &$web ): void {

	cfAs( $web, '' );
	cfSignIn( $web, 'admin@example.org' );
	\Nino\Modules\Crm\Settings::set( $web, 'privacy_text', $text );
};

check( 'the package enters the hook that gives a guest read access and the page of a link, which are the portal\'s, and it is the real portal that is on: no package of the fixtures', in_array( [ \Nino\Modules\CrmFiles\Access::class, 'callbackGranted' ], \Nino\Callbacks::registered( $web, '/files/granted' ), true ) === true
	&& in_array( [ \Nino\Modules\CrmFiles\Browser::class, 'callbackPage' ], \Nino\Callbacks::registered( $web, '/crm-files/page' ), true ) === true && class_exists( \Nino\Modules\CrmPortal\Gate::class ) === true );

// --- The rules of the project, with the portal ------------------------------------------------------------------------------------------

echo "The rules of the project\n";

$mixOwn = [ 'song' => 200, 'final' => 404, 'final-save' => 404, 'pdf' => 404, 'brief' => 200, 'secret' => 404, 'theirs-save' => 200 ];

check( 'while the download is closed the client plays and sees what a browser shows in place, and has no final file and nothing it saves; the account that is linked to no client is held to the rules of the project as the client is', $read( 'ann' ) === $mixOwn && $read( 'carol' ) === array_merge( $mixOwn, [ 'theirs-save' => 404 ] ) );
check( 'a guest of a project that is not released to its client, and the account of another client, have nothing', $read( 'bob' ) === $none && $read( 'dan' ) === $none );

$shared = \Nino\Modules\Crm\Projects::shareCrm( $web, $mixId, (int) $bea['id'] );
check( 'the owner releases the project to the second client', is_array( $shared ) === true && ( $shared['created'] ?? false ) === true );
check( 'a guest of the released project has, while its download is closed, nothing: the final files it reads are the files that are saved by the download only - and what the client plays is the client\'s', $read( 'bob' ) === $none && $read( 'dan' ) === $none );

$release( true );
check( 'with the download open the guest reads the visible final files of the project, of any kind - to play, to show and to save - and no file that is not final, no hidden file and no file a member of the client put there; the account of a client the project is not released to still nothing',
	$read( 'bob' ) === [ 'song' => 404, 'final' => 200, 'final-save' => 200, 'pdf' => 200, 'brief' => 404, 'secret' => 404, 'theirs-save' => 404 ] && $read( 'dan' ) === $none );
check( 'the client has the project as it has it without the portal while the download is open, and the account that is linked to no client the same', $read( 'ann' ) === [ 'song' => 200, 'final' => 200, 'final-save' => 200, 'pdf' => 200, 'brief' => 200, 'secret' => 404, 'theirs-save' => 200 ]
	&& $read( 'carol' ) === [ 'song' => 200, 'final' => 200, 'final-save' => 200, 'pdf' => 200, 'brief' => 200, 'secret' => 404, 'theirs-save' => 200 ] );

// A guest reads, and reads only: the grant of Files is read access, and the folder of the project is not the group of the guest
cfAs( $web, 'bob' );
$listed = \Nino\Modules\Files::folders( $web, cfGroup( $bea ) );
check( 'the guest has no write access to the folder of the project: no upload of its own, and the folder is no folder of its group', cfAnswer( $web, 'crm-files/upload', [ 'folder' => $folder ] ) !== '200 -' && \Nino\Modules\CrmFiles\Access::reach( $web, $bea, $folder )['as'] === 'guest'
	&& \Nino\Modules\CrmFiles\Access::reach( $web, $ada, $folder )['as'] === 'own' && \Nino\Modules\CrmFiles\Access::reach( $web, $cy, $folder )['as'] === 'none' && is_array( $listed ) === true );

// --- The gate ---------------------------------------------------------------------------------------------------------------------------

echo "The gate\n";

$privacy( 'The text of the privacy that nobody has taken note of yet.' );
check( 'while a step of the gate is pending the client is given no file, whatever it is, and the guest of the client that has the step pending the same, and so is the member of its group that has no account of the portal (the step is the client\'s)',
	\Nino\Modules\CrmPortal\Gate::pending( $web, $ada ) === 'privacy' && $read( 'ann' ) === $none && $read( 'bob' ) === $none && $read( 'carol' ) === $none );
$held = [ 'file' => $final, 'member' => $bob, 'download' => false, 'listing' => false, 'granted' => false ];
\Nino\Modules\CrmFiles\Access::callbackGranted( $web, $held );
$privacy( '' );
$open = [ 'file' => $final, 'member' => $bob, 'download' => false, 'listing' => false, 'granted' => false ];
\Nino\Modules\CrmFiles\Access::callbackGranted( $web, $open );
check( 'the grant of a guest is asked of the gate as well: it is given where its client has no step to take, and not where it has one', $held['granted'] === false && $open['granted'] === true );
check( 'with the step taken the client has the project, and the guest its files', $read( 'ann' )['final'] === 200 && $read( 'bob' )['final'] === 200 );

// What cannot be judged is not given: the gate cannot be read while the table of the evidence of the portal is gone
\Nino\Modules\Crm\Db::exec( $web, 'ALTER TABLE client_accounts RENAME TO client_accounts_aside' );
$blind = [ $read( 'ann' ), $read( 'bob' ), $read( 'carol' ) ];
\Nino\Modules\Crm\Db::exec( $web, 'ALTER TABLE client_accounts_aside RENAME TO client_accounts' );
\Nino\Modules\Crm\Db::exec( $web, 'ALTER TABLE project_shares RENAME TO project_shares_aside' );
$unshown = $read( 'bob' );
\Nino\Modules\Crm\Db::exec( $web, 'ALTER TABLE project_shares_aside RENAME TO project_shares' );
check( 'a guest of a project whose releases cannot be read is given nothing, and has its files with the rows', $unshown === $none && $read( 'bob' )['final'] === 200 );
check( 'an account whose link to a client cannot be read is given no file - not the client\'s, not the guest\'s, not the account that is in the group of a client and linked to none; the files are there with the table',
	$blind[0] === $none && $blind[1] === $none && $blind[2] === $none && $read( 'ann' )['final'] === 200 && $read( 'bob' )['final'] === 200 );

// --- The release is taken back, and the link of the account --------------------------------------------------------------------------------

echo "The release and the link\n";

cfAs( $web, '' );
cfSignIn( $web, 'admin@example.org' );
$unshared = \Nino\Modules\Crm\Projects::unshare( $web, $mixId, (int) $bea['id'] );
check( 'a release that is taken back takes the guest\'s files with it, and the client keeps its own', is_array( $unshared ) === true && $read( 'bob' ) === $none && $read( 'ann' )['final'] === 200 );
cfAs( $web, '' );
cfSignIn( $web, 'admin@example.org' );
\Nino\Modules\Crm\Projects::shareCrm( $web, $mixId, (int) $bea['id'] );
check( 'a release that is made a second time is a release', $read( 'bob' )['final'] === 200 );
\Nino\Modules\Crm\Db::exec( $web, 'DELETE FROM client_accounts WHERE member_id = :member', [ 'member' => $bob['id'] ] );
check( 'the account whose link to its client is gone is no guest: it reads nothing of the project that was released to the client it was linked to', $read( 'bob' ) === $none );
\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $bea['id'], $bob['id'] );
$read( '' );
// A client that is switched off has no account the portal lets in: the guest of a project released to it reads nothing
\Nino\Modules\Crm\Db::exec( $web, 'UPDATE clients SET active = 0 WHERE id = :id', [ 'id' => (int) $bea['id'] ] );
$switched = $read( 'bob' );
\Nino\Modules\Crm\Db::exec( $web, 'UPDATE clients SET active = 1 WHERE id = :id', [ 'id' => (int) $bea['id'] ] );
check( 'the guest of a client that is switched off reads nothing, and the guest of the client that is on reads', $switched === $none && $read( 'bob' )['final'] === 200 );

// A question that names no account cannot be told: where the portal is on, the file is not given
$nobody = [ 'file' => $final, 'member' => null, 'download' => false, 'listing' => false, 'allowed' => true ];
\Nino\Modules\CrmFiles\Access::callbackAllowed( $web, $nobody );
$nobodyGranted = [ 'file' => $final, 'member' => null, 'download' => false, 'listing' => false, 'granted' => false ];
\Nino\Modules\CrmFiles\Access::callbackGranted( $web, $nobodyGranted );
check( 'a question of Files with no account in it is answered no, and gives no grant', $nobody['allowed'] === false && $nobodyGranted['granted'] === false );
check( 'a visitor has nothing, with the portal as without', $read( '' ) === $none );

// --- The page of a link for a customer ------------------------------------------------------------------------------------------------

echo "The page of a link\n";

cfAs( $web, '' );
cfSignIn( $web, 'admin@example.org' );
$page = cfPost( $web, 'crm-files/share', [ 'id' => $song['id'] ] );
$expected = \Nino\Modules\CrmPortal\Pages::address( $web, \Nino\Modules\CrmPortal\Pages::PROJECTS ). '?project='. $mixId. '&tab=preview&file='. $song['id'];
check( 'the portal gives the page of a link: the tab of the project page that the kind of the file belongs to, with the file in its query, a path of the site, for the client the file is the client\'s', $page[0] === 200 && $page[1]['target'] === $expected && str_starts_with( $page[1]['target'], '/' ) === true && $page[1]['client'] === (int) $ada['id'] && $page[1]['object'] === 'Song.01.mp3' );

$free = \Nino\Modules\CrmFiles\Folders::makeIn( $web, $ada, 'Free Folder' );
$loose = cfFile( $web, $free['id'], 'Loose.txt', 'LOOSE', [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' );
$upload = cfBody( $web, 'crm-files/upload-folder', [ 'client' => (int) $ada['id'] ] );
$uploadFolder = (string) ( $upload['folder']['id'] ?? '' );
$uploaded = $uploadFolder === '' ? [] : cfFile( $web, $uploadFolder, 'Cover.01.mp3', 'COVER', [ 'kind' => 'member', 'id' => $ann['id'] ] );
check( 'a file that is in no folder of a project has no page, and the file of the upload folder of a client has none where the project has no route of the page of the uploads (the install unit of the package is not applied)', cfAnswer( $web, 'crm-files/share', [ 'id' => $loose['id'] ] ) === '409 crm_files_page'
	&& $uploadFolder !== '' && cfAnswer( $web, 'crm-files/share', [ 'id' => (string) ( $uploaded['id'] ?? '' ) ] ) === '409 crm_files_page' );
$web['/nino/http/routes']['GET://portal/upload'] = [ 'uri' => '/portal/upload', 'body' => '<p>page</p>' ];
$uploadPage = cfPost( $web, 'crm-files/share', [ 'id' => (string) ( $uploaded['id'] ?? '' ) ] );
check( 'with the route of the page of the uploads - which the install unit of the package enters - the file of the upload folder has the page of the uploads, with the file in its query, for the client whose folder it is, and the file of no folder still has none',
	$uploadPage[0] === 200 && $uploadPage[1]['target'] === '/portal/upload?file='. $uploaded['id'] && $uploadPage[1]['client'] === (int) $ada['id'] && $uploadPage[1]['object'] === 'Cover.01.mp3' && cfAnswer( $web, 'crm-files/share', [ 'id' => $loose['id'] ] ) === '409 crm_files_page' );
unset( $web['/nino/http/routes']['GET://portal/upload'] );

final class CfStrayPage {

	public static function listen( array &$appData, mixed &$asked ): mixed {

		$asked['page'] = '/stray/page';

		return $asked;
	}
}

$stray = $web;
\Nino\Callbacks::registerCallback( $stray, '/crm-files/page', [ 'CfStrayPage', 'listen' ] );
$strayPage = cfPost( $stray, 'crm-files/share', [ 'id' => $song['id'] ] );
check( 'a listener that belongs to no package that is on does not move the page of the portal', $strayPage[0] === 200 && $strayPage[1]['target'] === $expected );

// A name that jumps a path or holds a null byte is cleaned by Files, and the page names the file by its id alone; an id that is none is no file
$jump = cfFile( $web, $folder, "..\\..//x\0.01.mp3", 'JUMP' );
$jumped = cfPost( $web, 'crm-files/share', [ 'id' => $jump['id'] ] );
check( 'the page of a file whose name jumps a path or holds a null byte holds the id of the file and none of the name: no segment of a jump, no null byte, no second slash', $jumped[0] === 200 && str_contains( $jumped[1]['target'], '&file='. $jump['id'] ) === true && preg_match( '~(\.\./|\\\\|\x00|//)~', $jumped[1]['target'] ) === 0
	&& str_contains( (string) $jumped[1]['object'], "\0" ) === false && str_contains( (string) $jumped[1]['object'], '/' ) === false );
$asked = [ 'project' => $mixId, 'file' => [ 'id' => "../../x\0 y" ], 'upload' => false, 'page' => '' ];
\Nino\Modules\CrmFiles\Browser::callbackPage( $web, $asked );
check( 'an id with a jump, a null byte and a blank in it is written out as text in the query - never as a path, a blank or a byte - and an answer that has no file gives none', preg_match( '~^/[^\s\\\\]*$~D', $asked['page'] ) === 1 && str_contains( $asked['page'], '..%2F' ) === true && str_contains( $asked['page'], "\0" ) === false
	&& cfAnswer( $web, 'crm-files/share', [ 'id' => '../../x' ] ) === '404 crm_files_unknown' && cfAnswer( $web, 'crm-files/share', [ 'id' => "\0" ] ) !== '200 -' );
$none1 = [ 'project' => $mixId, 'file' => [], 'upload' => false, 'page' => '' ];
\Nino\Modules\CrmFiles\Browser::callbackPage( $web, $none1 );
check( 'a question with no file is answered with no page', $none1['page'] === '' );

$noToken = cfPost( $web, 'crm-files/share', [ 'id' => $song['id'] ], [ 'token' => '' ] );
check( 'the action that makes the link answers no request without the token', $noToken[0] !== 200 );
cfSignIn( $web, 'plain@example.org' );
check( 'an account without the right to the files has no link', cfPost( $web, 'crm-files/share', [ 'id' => $song['id'] ] )[0] !== 200 );
cfSignIn( $web, 'admin@example.org' );

// --- The files of the clients for the account at the workbench that holds the permission of the CRM alone ------------------------------------------

echo "The workbench with the permission of the CRM alone\n";

cfAs( $web, '' );
cfSignIn( $web, 'admin@example.org' );
$clip = cfFile( $web, $folder, 'Clip.01.mp4', 'CLIP-BYTES', [ 'kind' => 'owner', 'id' => '' ], true, 'video/mp4' );
$picture = cfFile( $web, $folder, 'Cover.01.png', 'PICTURE-BYTES', [ 'kind' => 'owner', 'id' => '' ], false, 'image/png' );
$goneSong = cfFile( $web, $folder, 'Lost.01.mp3', 'LOST-BYTES' );
$theirMix = cfProject( $web, (int) $cy['id'], 'Their Mix' );
$theirFolder = \Nino\Modules\CrmFiles\Folders::of( $web, (string) $theirMix['project']['id'] );
$theirSong = cfFile( $web, $theirFolder, 'Their.01.mp3', 'THEIR-BYTES' );
$staffFolder = \Nino\Modules\Files\Store::addFolder( $web, 'staff', 'Staff' );
$staffSong = cfFile( $web, $staffFolder['id'], 'Staff.01.mp3', 'STAFF-BYTES' );
cfPost( $web, 'crm-files/remove', [ 'id' => $goneSong['id'] ] );
$opened = [ 'audio' => $song, 'hidden audio' => $secret, 'video' => $clip, 'hidden image' => $picture, 'removed audio' => $goneSong, 'audio of another client' => $theirSong, 'pdf' => $brief ];
$answer = static function( array &$who, string $id, string $query = '' ): array {

	$request = cfGet( $who, '/.files/'. $id. $query );

	return [ $request[0], $request[1]['header'] ?? [], $request[1]['file'] ?? null, $request[1]['body'] ?? '' ];
};
$ownerWeb = $web;
cfSignIn( $ownerWeb, 'admin@example.org' );
$crmWeb = $web;
cfSignIn( $crmWeb, 'crm@example.org' );
$plainWeb = $web;
cfSignIn( $plainWeb, 'plain@example.org' );
$visitorWeb = $web;
cfSignIn( $visitorWeb, '' );
$pairs = [];

foreach( $opened as $kind => $file )
	foreach( [ '', '?download=1' ] as $query )
		$pairs[$kind. $query] = [ $answer( $crmWeb, $file['id'], $query ), $answer( $ownerWeb, $file['id'], $query ) ];

check( 'an account with the permission of the CRM alone has the files of the clients the CRM shows it, as the owner has them - audio, hidden audio, video, a hidden image and a pdf, of its client and of another, shown and saved: the same status, the same bytes, the same headers',
	count( $pairs ) === 14 && array_values( array_unique( array_map( static fn( array $pair ): bool => $pair[0] === $pair[1], $pairs ) ) ) === [ true ] && $pairs['audio'][0][0] === 200 && $pairs['video'][0][0] === 200 && $pairs['hidden image?download=1'][0][0] === 200 && $pairs['audio of another client'][0][0] === 200
	&& $pairs['audio'][0][2] === \Nino\Modules\Files::path( $web, $song['id'] ) && $pairs['audio'][0][1]['Content-Type'] === 'audio/mpeg' && str_starts_with( (string) $pairs['audio'][0][1]['Content-Disposition'], 'inline' ) === true && str_starts_with( (string) $pairs['audio?download=1'][0][1]['Content-Disposition'], 'attachment' ) === true
	&& $pairs['video'][0][1]['Content-Type'] === 'video/mp4' && $pairs['hidden image'][0][1]['Content-Type'] === 'image/png' );
check( '...a file whose bytes were taken from the server is the 410 of the owner for that account, with its sentence', $pairs['removed audio'][0][0] === 410 && $pairs['removed audio'][0][3] !== '' && $pairs['removed audio'][0] === $pairs['removed audio'][1] );

$nothing = $answer( $crmWeb, 'ffffffffffff' );
$refused = [ 'a file of no client, for the account of the CRM' => $answer( $crmWeb, $staffSong['id'] ), 'a file of no client, saved' => $answer( $crmWeb, $staffSong['id'], '?download=1' ), 'an id nobody has' => $nothing, 'an id that is no id' => $answer( $crmWeb, '..%2f..%2fx' ),
	'a visitor' => $answer( $visitorWeb, $song['id'] ), 'an account with no permission at the workbench' => $answer( $plainWeb, $song['id'] ), 'the same, a hidden file saved' => $answer( $plainWeb, $secret['id'], '?download=1' ) ];
check( 'a file of a folder that is no client\'s, an id nobody has, a visitor and an account at the workbench without the permission of the CRM get the 404 of a file nobody has - the same body and the same headers, and no bytes',
	$nothing[0] === 404 && array_values( array_unique( array_map( static fn( array $one ): bool => $one === $nothing, $refused ) ) ) === [ true ] && $nothing[2] === null );

$members = [];

foreach( [ 'ann', 'carol', 'dan' ] as $who ) {

	cfAs( $web, $who );
	$request = cfServe( $web, '/.files/'. $theirSong['id'] )['/nino/http/response'];
	$members[$who] = [ $request['statusCode'], $request['header'] ?? [], $request['file'] ?? null, $request['body'] ?? '' ];
	$members[$who. ' hidden'] = [ cfDownload( $web, $secret['id'] ), cfDownload( $web, $picture['id'] ) ];
}

check( 'a member of a client has not the files of another client through this: the file of the other client is the same 404 as before for ann and carol and the hidden files of their own folder stay hidden from them; the files of its own client are as the rules of the project say',
	$members['ann'] === $nothing && $members['carol'] === $nothing && $members['dan'][0] === 200 && $members['ann hidden'] === [ 404, 404 ] && $members['carol hidden'] === [ 404, 404 ] && $members['dan hidden'] === [ 404, 404 ] );
cfAs( $web, '' );

// What cannot be judged is not given: the clients cannot be read, so it is not known whether the folder is a client's
\Nino\Modules\Crm\Db::exec( $web, 'ALTER TABLE clients RENAME TO clients_aside' );
$blind = $answer( $crmWeb, $song['id'] );
\Nino\Modules\Crm\Db::exec( $web, 'ALTER TABLE clients_aside RENAME TO clients' );
$seeing = $answer( $crmWeb, $song['id'] );
check( 'where the clients cannot be read the account of the CRM is given nothing - the 404 of a file nobody has - and with the table back it has the file', $blind === $nothing && $seeing[0] === 200 );
ninoWarnings();

// --- The portal off ----------------------------------------------------------------------------------------------------------------------

echo "The portal off\n";

$off = \Nino\Features::deactivate( $web, 'crm-portal' );
$gone = cfRequest( $where );
cfSignIn( $gone, 'admin@example.org' );
check( 'with the portal off the package answers no hook of the portal: no grant, no page and no link; the rules of the project stay', $off === true && in_array( [ \Nino\Modules\CrmFiles\Access::class, 'callbackGranted' ], \Nino\Callbacks::registered( $gone, '/files/granted' ), true ) === false
	&& in_array( [ \Nino\Modules\CrmFiles\Browser::class, 'callbackPage' ], \Nino\Callbacks::registered( $gone, '/crm-files/page' ), true ) === false && cfAnswer( $gone, 'crm-files/share', [ 'id' => $song['id'] ] ) === '404 action'
	&& in_array( [ \Nino\Modules\CrmFiles\Access::class, 'callbackAllowed' ], \Nino\Callbacks::registered( $gone, '/files/allowed' ), true ) === true );
check( 'with the portal off no folder reaches a client as a guest\'s', \Nino\Modules\CrmFiles\Access::reach( $gone, $bea, $folder )['as'] === 'none' && \Nino\Modules\CrmFiles\Access::reach( $gone, $ada, $folder )['as'] === 'own' );
$gone['./cf/members'] = $web['./cf/members'];
cfAs( $gone, 'bob' );
check( 'with the portal off a guest has nothing, and a member of the client has what the rules of the project give it', cfDownload( $gone, $final['id'] ) === 404 );
cfAs( $gone, 'ann' );
check( '...and the client has the project', cfDownload( $gone, $final['id'] ) === 200 && cfDownload( $gone, $song['id'] ) === 200 );

check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

ninoDone( $web );

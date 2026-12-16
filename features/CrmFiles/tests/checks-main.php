<?php
declare(strict_types=1);

[ $project, $where, $request ] = cfWorld( 'cf-main' );
$web = cfRequest( $where );
cfSignIn( $web, 'admin@example.org' );
$GLOBALS['cfMain'] = $web;
$initWarnings = $GLOBALS['cfInitWarnings'];

check( 'the package is on with the core and Files, and activating it said nothing', \Nino\Modules\Crm::featureOn( $web, 'crm-files' ) === true && \Nino\Modules\Crm::featureOn( $web, 'files' ) === true && $initWarnings === [] );

$tables = array_column( cfRows( $web, 'SELECT name FROM sqlite_master WHERE type = \'table\' AND name LIKE \'files\\_%\' ESCAPE \'\\\' ORDER BY name' ), 'name' );
check( 'the schema is three tables in the database of the CRM - the folders, the downloads and the grave stones of the groups that are being closed - and nothing is kept below /data of its own', $tables === [ 'files_closing', 'files_downloads', 'files_folders' ] && is_dir( $where. '/private/data/crm-files' ) === false );

$actions = array_keys( array_filter( \Nino\Modules\Crm\Api::actions( $web ), static fn( array $one ): bool => $one['package'] === 'crm-files' ) );
sort( $actions );
check( 'it enters the 24 actions of the files, all named crm-files/..., and none for the share of a link, which is the portal\'s', count( $actions ) === 24 && array_filter( $actions, static fn( string $name ): bool => str_starts_with( $name, 'crm-files/' ) === false ) === [] && in_array( 'crm-files/share', $actions, true ) === false );

// --- The folder of a project ---------------------------------------------------------------------------------------------

echo "The folder of a project, the upload folder of a client\n";

$ada = cfClient( $web );
$bea = cfClient( $web, [ 'name' => 'Bea Example', 'company' => 'Bea GmbH' ] );
$group = cfGroup( $ada );
$mixed = cfProject( $web, (int) $ada['id'], 'Mix' );
$plain = cfProject( $web, (int) $ada['id'], 'Plain', false );
$mixId = (string) ( $mixed['project']['id'] ?? '' );
$plainId = (string) ( $plain['project']['id'] ?? '' );
$mixFolder = \Nino\Modules\CrmFiles\Folders::of( $web, $mixId );

check( 'a project that is made with the folder box ticked has its folder in the group of its client, named by its title, and a row that names the client, the project and the folder',
	$mixFolder !== '' && \Nino\Modules\Files\Store::folder( $web, $mixFolder )['group'] === $group && \Nino\Modules\Files\Store::folder( $web, $mixFolder )['name'] === 'Mix'
	&& \Nino\Modules\CrmFiles\Folders::row( $web, $mixId )['client_id'] === (int) $ada['id'] && \Nino\Modules\CrmFiles\Folders::row( $web, $mixId )['folder'] === $mixFolder );
check( 'a project made without the box has none: no folder is made for a project nobody asked it for', $plainId !== '' && \Nino\Modules\CrmFiles\Folders::of( $web, $plainId ) === '' && \Nino\Modules\CrmFiles\Folders::row( $web, $plainId ) === null && count( cfIndex( $web )['folders'] ) === 1 );

$made = cfPost( $web, 'crm-files/folder-make', [ 'id' => $plainId ] );
$again = cfPost( $web, 'crm-files/folder-make', [ 'id' => $plainId ] );
check( 'the action makes the folder of a project that has none, and answers the same folder, made nothing, the second time',
	$made[0] === 200 && $made[1]['made'] === true && $again[0] === 200 && $again[1]['made'] === false && $again[1]['folder']['id'] === $made[1]['folder']['id'] && count( cfIndex( $web )['folders'] ) === 2
	&& \Nino\Modules\CrmFiles\Folders::of( $web, $plainId ) === $made[1]['folder']['id'] );
check( 'a project nobody has, an id that is none and a client that is switched off are refused with their codes and make no folder',
	cfAnswer( $web, 'crm-files/folder-make', [ 'id' => '99999' ] ) === '404 crm_files_project' && cfAnswer( $web, 'crm-files/folder-make', [ 'id' => '../x' ] ) === '404 crm_files_project' && count( cfIndex( $web )['folders'] ) === 2 );

// A project of a client, then the client switched off
$off = cfClient( $web, [ 'name' => 'Off Example' ] );
$offProject = cfProject( $web, (int) $off['id'], 'Off', false );
cfBody( $web, 'crm-clients/active', [ 'id' => $off['id'], 'active' => false ] );
check( '...a client that is switched off gets no folder', cfAnswer( $web, 'crm-files/folder-make', [ 'id' => (string) $offProject['project']['id'] ] ) === '409 crm_files_inactive' && count( cfIndex( $web )['folders'] ) === 2 );

check( 'the row is a mapping only while the project belongs to the client it names: a project that another client has now has no folder, and the folder is not touched',
	(function() use ( &$web, $mixId, $bea, $mixFolder ): bool {
		$before = \Nino\Modules\CrmFiles\Folders::of( $web, $mixId );
		$project = \Nino\Modules\Crm\Projects::get( $web, $mixId );
		// The project's element is changed the way the owner changes it: its client field
		\Nino\Elements::updateElement( $web, \Nino\Modules\Crm\Projects::TYPE. '/'. $mixId, [ 'client' => $bea['number'] ], '*' );
		\Nino\Modules\Crm\Projects::forget( $web );
		$moved = \Nino\Modules\CrmFiles\Folders::of( $web, $mixId ) === '' && \Nino\Modules\Files\Store::folder( $web, $mixFolder ) !== null;
		\Nino\Elements::updateElement( $web, \Nino\Modules\Crm\Projects::TYPE. '/'. $mixId, [ 'client' => $project['client'] ], '*' );
		\Nino\Modules\Crm\Projects::forget( $web );

		return $before === $mixFolder && $moved === true && \Nino\Modules\CrmFiles\Folders::of( $web, $mixId ) === $mixFolder;
	} )() );

// The upload folder
$up = cfPost( $web, 'crm-files/upload-folder', [ 'client' => (string) $ada['id'] ] );
$up2 = cfPost( $web, 'crm-files/upload-folder', [ 'client' => (string) $ada['id'] ] );
check( 'the upload folder of a client is made once, in its group, marked as the folder the group uploads into, and named by its number and title',
	$up[0] === 200 && $up[1]['folder']['upload'] === true && $up2[1]['folder']['id'] === $up[1]['folder']['id'] && \Nino\Modules\Files\Store::folder( $web, $up[1]['folder']['id'] )['group'] === $group
	&& str_starts_with( \Nino\Modules\Files\Store::folder( $web, $up[1]['folder']['id'] )['name'], $ada['number']. ' ' ) === true && count( array_filter( \Nino\Modules\Files\Store::folders( $web, $group ), static fn( array $folder ): bool => $folder['upload'] === true ) ) === 1 );
$beaPosted = \Nino\Modules\Crm\Clients::add( $web, [ 'name' => 'Cleo Example' ], [ 'crm-files' => [ 'upload' => true ] ] );
check( 'a client that is made with the upload box ticked has the folder at once, and the answer to the page names it', is_array( $beaPosted ) && is_string( $beaPosted['packages']['crm-files']['folder'] ?? null ) && $beaPosted['packages']['crm-files']['folder'] !== ''
	&& \Nino\Modules\Files\Store::folder( $web, $beaPosted['packages']['crm-files']['folder'] )['upload'] === true );
check( 'a client that is switched off has no upload folder made, and a client that is nobody\'s is refused', cfAnswer( $web, 'crm-files/upload-folder', [ 'client' => (string) $off['id'] ] ) === '409 crm_files_inactive' && cfAnswer( $web, 'crm-files/upload-folder', [ 'client' => '9999' ] ) === '404 crm_files_client' );

$added = cfPost( $web, 'crm-files/folder-add', [ 'client' => (string) $ada['id'], 'name' => 'Masters' ] );
$renamed = cfPost( $web, 'crm-files/folder-rename', [ 'id' => $added[1]['folder']['id'] ?? '', 'name' => 'Masters 2026' ] );
check( 'another folder of the group is made and renamed by the actions, and a name that is none or too long is refused', $added[0] === 200 && \Nino\Modules\Files\Store::folder( $web, $added[1]['folder']['id'] )['group'] === $group && $renamed[0] === 200 && \Nino\Modules\Files\Store::folder( $web, $added[1]['folder']['id'] )['name'] === 'Masters 2026'
	&& cfAnswer( $web, 'crm-files/folder-add', [ 'client' => (string) $ada['id'], 'name' => '' ] ) === '400 crm_files_name' && cfAnswer( $web, 'crm-files/folder-add', [ 'client' => (string) $ada['id'], 'name' => str_repeat( 'x', 161 ) ] ) === '400 crm_files_long' );

$warned = ninoWarnings();
check( 'nothing of this said a thing to the log of PHP', $warned === [] );

if( $warned !== [] )
	fwrite( STDERR, mb_substr( json_encode( $warned ), 0, 1500 ). "\n" );

// --- The download of a project, and what a member of the client has -------------------------------------------------------

echo "The download of a project and the rules of Access\n";

$mails = [];
cfTransport( $web, $mails );
$ann = cfMember( $web, $mails, 'ann', $group );
$bob = cfMember( $web, $mails, 'bob', cfGroup( $bea ) );
check( 'the two members of the suite are signed in, each in a session of their own', $ann['signed'] === true && $bob['signed'] === true );

cfSignIn( $web, 'admin@example.org' );
$song = cfFile( $web, $mixFolder, 'Song.01.mp3', 'SONG-BYTES' );
$final = cfFile( $web, $mixFolder, 'Song.final.wav', 'FINAL-BYTES', [ 'kind' => 'owner', 'id' => '' ], true, 'audio/x-wav', 5, true );
$sheet = cfFile( $web, $mixFolder, 'Notes.pdf', 'PDF-BYTES', [ 'kind' => 'owner', 'id' => '' ], true, 'application/pdf' );
$text = cfFile( $web, $mixFolder, 'Readme.txt', 'TEXT-BYTES', [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' );
$secret = cfFile( $web, $mixFolder, 'Secret.01.mp3', 'SECRET', [ 'kind' => 'owner', 'id' => '' ], false );
$theirs = cfFile( $web, $mixFolder, 'Theirs.mp3', 'THEIRS', [ 'kind' => 'member', 'id' => $ann['id'] ] );
$other = cfFile( $web, $added[1]['folder']['id'], 'Free.txt', 'FREE', [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' );

$read = static function( string $who ) use ( &$web, $song, $final, $sheet, $text, $secret, $theirs, $other ): array {

	cfAs( $web, $who );

	return [ 'song' => cfDownload( $web, $song['id'] ), 'song-save' => cfDownload( $web, $song['id'], '?download=1' ), 'final' => cfDownload( $web, $final['id'] ), 'pdf' => cfDownload( $web, $sheet['id'] ), 'text' => cfDownload( $web, $text['id'] ),
		'secret' => cfDownload( $web, $secret['id'] ), 'theirs-save' => cfDownload( $web, $theirs['id'], '?download=1' ), 'free' => cfDownload( $web, $other['id'] ) ];
};

check( 'the download of a project is closed at first: no row, and a project that nobody has is closed too', \Nino\Modules\CrmFiles\Release::on( $web, $mixId ) === false && \Nino\Modules\CrmFiles\Release::on( $web, '99999' ) === false && cfRows( $web, 'SELECT * FROM files_downloads' ) === [] );
check( 'a member of the client has, while it is closed, what a browser plays and shows in place, and no file that is saved, no final file and no file that is no media - and a file it put there itself, whatever the switch says; a hidden file none; and a folder that belongs to no project and is no upload folder is shut to it',
	$read( 'ann' ) === [ 'song' => 200, 'song-save' => 404, 'final' => 404, 'pdf' => 200, 'text' => 404, 'secret' => 404, 'theirs-save' => 200, 'free' => 404 ] );
check( 'a member of another client has nothing of it, whatever the switch says', $read( 'bob' ) === array_fill_keys( [ 'song', 'song-save', 'final', 'pdf', 'text', 'secret', 'theirs-save', 'free' ], 404 ) );

cfAs( $web, '' );
cfSignIn( $web, 'admin@example.org' );
$on = cfPost( $web, 'crm-files/download', [ 'id' => $mixId, 'on' => true ] );
$onAgain = cfPost( $web, 'crm-files/download', [ 'id' => $mixId, 'on' => true ] );
check( 'the owner opens the download: the row names the project and its client, the day of the first opening stays, and the logbook has one line for it, however often the owner presses',
	$on[0] === 200 && $on[1]['download'] === true && $on[1]['download_at'] !== '' && $onAgain[1]['download_at'] === $on[1]['download_at'] && \Nino\Modules\CrmFiles\Release::on( $web, $mixId ) === true
	&& count( cfRows( $web, 'SELECT * FROM files_downloads' ) ) === 1 && (int) cfRows( $web, 'SELECT client_id FROM files_downloads' )[0]['client_id'] === (int) $ada['id']
	&& count( cfRows( $web, 'SELECT * FROM logbook WHERE source = \'crm-files\' AND kind = \'download-released\' AND project = :project', [ 'project' => $mixId ] ) ) === 1 );
check( 'a member of the client has everything of the project that is visible while it is open - the hidden file stays hidden - and a member of another client still nothing', $read( 'ann' ) === [ 'song' => 200, 'song-save' => 200, 'final' => 200, 'pdf' => 200, 'text' => 200, 'secret' => 404, 'theirs-save' => 200, 'free' => 404 ]
	&& $read( 'bob' ) === array_fill_keys( [ 'song', 'song-save', 'final', 'pdf', 'text', 'secret', 'theirs-save', 'free' ], 404 ) );

// What cannot be judged is not given: the table that says which projects name a folder cannot be read
\Nino\Modules\Crm\Db::exec( $web, 'ALTER TABLE files_folders RENAME TO files_folders_aside' );
$blind = $read( 'ann' );
\Nino\Modules\Crm\Db::exec( $web, 'ALTER TABLE files_folders_aside RENAME TO files_folders' );
$sighted = $read( 'ann' );
check( 'a member of a client is given nothing of a project whose rows cannot be read - not the files it may play, not the ones it put there, and not the files of a folder that is no project\'s - and what it has is back with the rows', array_unique( array_values( $blind ) ) === [ 404 ] && $sighted['song'] === 200 && $sighted['theirs-save'] === 200 && $sighted['free'] === 404 );
ninoWarnings();

// A package that holds the files back while the client has a step to take
$withheld = false;
\Nino\Callbacks::registerCallback( $web, '/crm/project/withheld', static function( array &$appData, array &$asked ) use ( &$withheld ): void {

	if( $withheld === true )
		$asked['withheld'][] = [ 'key' => 'crm-offer', 'id' => 1, 'label' => 'An offer waits' ];
} );
$withheld = true;
check( 'a project whose offer waits for the order gives no file to its client - inline or saved - and the folder that belongs to no project is shut as before', $read( 'ann' ) === array_fill_keys( [ 'song', 'song-save', 'final', 'pdf', 'text', 'secret', 'theirs-save', 'free' ], 404 ) );
$withheld = false;
\Nino\Callbacks::registerCallback( $web, '/crm/project/withheld', static function( array &$appData, array &$asked ): void { throw new \RuntimeException( 'it cannot be read' ); } );
check( 'a listener that cannot say what it holds back holds the files back: what cannot be judged is not given', $read( 'ann' )['song'] === 404 && $read( 'ann' )['free'] === 404 );
unset( $web['./nino/callbacks']['/crm/project/withheld'] );

check( 'the download is closed again by the owner, and a project of a client the owner moves it away from is closed for the new client: the switch the owner turned for one client is no switch for another',
	cfAnswer( $web, 'crm-files/download', [ 'id' => $mixId, 'on' => false ] ) === '200 -' && \Nino\Modules\CrmFiles\Release::on( $web, $mixId ) === false && cfRows( $web, 'SELECT * FROM files_downloads' ) === [] );
cfBody( $web, 'crm-files/download', [ 'id' => $mixId, 'on' => true ] );
\Nino\Elements::updateElement( $web, \Nino\Modules\Crm\Projects::TYPE. '/'. $mixId, [ 'client' => $bea['number'] ], '*' );
\Nino\Modules\Crm\Projects::forget( $web );
$movedOn = \Nino\Modules\CrmFiles\Release::on( $web, $mixId );
\Nino\Elements::updateElement( $web, \Nino\Modules\Crm\Projects::TYPE. '/'. $mixId, [ 'client' => $ada['number'] ], '*' );
\Nino\Modules\Crm\Projects::forget( $web );
check( '...', $movedOn === false && \Nino\Modules\CrmFiles\Release::on( $web, $mixId ) === true );

check( 'the action refuses what is not true or false, a project nobody has and an id that is none', cfAnswer( $web, 'crm-files/download', [ 'id' => $mixId, 'on' => 'yes' ] ) === '400 crm_files_format' && cfAnswer( $web, 'crm-files/download', [ 'id' => '99999', 'on' => true ] ) === '404 crm_files_project'
	&& cfAnswer( $web, 'crm-files/download', [ 'id' => "../x", 'on' => true ] ) === '404 crm_files_project' );
$warned = ninoWarnings();
check( 'nothing of this said a thing to the log of PHP', $warned === [] );

if( $warned !== [] )
	fwrite( STDERR, mb_substr( json_encode( $warned ), 0, 1500 ). "\n" );

// --- The screen Files: the actions that read and change the files of the clients -------------------------------------------

echo "The actions of the screen Files\n";

cfAs( $web, '' );
$clientsFolder = \Nino\Modules\Files\Store::addFolder( $web, 'staff', 'Staff' );
$staffFile = cfFile( $web, $clientsFolder['id'], 'Staff.txt', 'STAFF', [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' );

$tree = cfBody( $web, 'crm-files/tree' );
$ofAda = array_values( array_filter( $tree['clients'] ?? [], static fn( array $one ): bool => $one['number'] === $ada['number'] ) )[0] ?? [];
check( 'the tree lists the clients that are on with the projects, files and bytes of their folders, and no client that is off', $ofAda['projects'] === 2 && $ofAda['files'] >= 6 && $ofAda['bytes'] > 0 && count( $tree['clients'] ) === 3 && $tree['allowed'] === true && array_key_exists( 'zip', $tree ) && $tree['limit'] === 400 );
$one = cfBody( $web, 'crm-files/tree', [ 'client' => (string) $ada['id'] ] );
$mixRow = array_values( array_filter( $one['folders'] ?? [], static fn( array $row ): bool => ( $row['id'] ?? '' ) === $mixId ) )[0] ?? [];
check( 'a client\'s folders are its projects with the folder each has and the files in it, then its upload folder, then the others of its group - and not the folder of a group that is no client\'s',
	$mixRow['folder'] === $mixFolder && $mixRow['files'] === 6 && array_column( $one['folders'], 'kind' ) === [ 'project', 'project', 'uploads', 'folder' ] && in_array( $clientsFolder['id'], array_column( $one['folders'], 'folder' ), true ) === false );
check( 'a client that is none, an id that is none, and no session or no permission are answered with their codes', cfAnswer( $web, 'crm-files/tree', [ 'client' => '99' ] ) === '404 crm_files_client' && cfAnswer( $web, 'crm-files/tree', [ 'client' => 'x' ] ) === '400 crm_files_client' );

$listed = cfBody( $web, 'crm-files/list', [ 'folder' => $mixFolder ] );
check( 'a folder is listed with its client and its project, the files of one title together with the address each is opened at, what a browser shows, what the editor opens and the name a copy gets',
	$listed['folder']['kind'] === 'project' && $listed['project']['id'] === $mixId && $listed['project']['download'] === true && count( $listed['list'] ) === 6 && $listed['list'][0]['url'] === '/.files/'. $listed['list'][0]['id']
	&& array_values( array_filter( $listed['list'], static fn( array $row ): bool => $row['id'] === $text['id'] ) )[0]['text'] === true && array_values( array_filter( $listed['list'], static fn( array $row ): bool => $row['id'] === $song['id'] ) )[0]['copy'] === 'Song.02.mp3'
	&& array_values( array_filter( $listed['list'], static fn( array $row ): bool => $row['id'] === $sheet['id'] ) )[0]['inline'] === true && $listed['limits']['chunk'] > 0 );
check( 'a folder of the site - a group that is no client\'s - and one nobody has are no folders of the clients: 404, alike, and nothing is listed', cfAnswer( $web, 'crm-files/list', [ 'folder' => $clientsFolder['id'] ] ) === '404 crm_files_folder' && cfAnswer( $web, 'crm-files/list', [ 'folder' => 'ffffffffffff' ] ) === '404 crm_files_folder'
	&& cfAnswer( $web, 'crm-files/list', [ 'folder' => '../x' ] ) === '400 crm_files_folder' );

$renamed = cfPost( $web, 'crm-files/rename', [ 'id' => $song['id'], 'name' => 'Mix.01.mp3' ] );
check( 'a file is renamed, and a name the folder has (in any case), an extension that changes, a version that goes and a name that is too long are refused', $renamed[0] === 200 && $renamed[1]['file']['name'] === 'Mix.01.mp3' && \Nino\Modules\Files::file( $web, $song['id'] )['name'] === 'Mix.01.mp3'
	&& cfAnswer( $web, 'crm-files/rename', [ 'id' => $sheet['id'], 'name' => 'mix.01.MP3' ] ) === '409 crm_files_taken' && cfAnswer( $web, 'crm-files/rename', [ 'id' => $sheet['id'], 'name' => 'Notes.exe' ] ) !== '200 -'
	&& cfAnswer( $web, 'crm-files/rename', [ 'id' => $song['id'], 'name' => str_repeat( 'x', 200 ) ] ) === '400 crm_files_long' && cfAnswer( $web, 'crm-files/rename', [ 'id' => $staffFile['id'], 'name' => 'x.txt' ] ) === '404 crm_files_unknown' );

$copied = cfPost( $web, 'crm-files/copy', [ 'id' => $song['id'], 'folder' => $mixFolder ] );
check( 'a copy into the folder it is in takes the next version of its title, and says it was renamed; a file of a folder that is no client\'s is no file to copy',
	$copied[0] === 200 && $copied[1]['file']['name'] === 'Mix.02.mp3' && $copied[1]['renamed'] === true && file_get_contents( (string) \Nino\Modules\Files::path( $web, $copied[1]['file']['id'] ) ) === 'SONG-BYTES' && cfAnswer( $web, 'crm-files/copy', [ 'id' => $staffFile['id'], 'folder' => $mixFolder ] ) === '404 crm_files_unknown'
	&& cfAnswer( $web, 'crm-files/copy', [ 'id' => $song['id'], 'folder' => $clientsFolder['id'] ] ) === '404 crm_files_folder' );

$mastersId = $added[1]['folder']['id'];
$moved = cfPost( $web, 'crm-files/move', [ 'id' => $copied[1]['file']['id'], 'folder' => $mastersId ] );
$clash = cfFile( $web, $mastersId, 'Mix.01.mp3', 'CLASH' );
$movedAgain = cfPost( $web, 'crm-files/move', [ 'id' => $song['id'], 'folder' => $mastersId ] );
check( 'a file is moved into another folder of a client, and a file with the name the folder has already comes as the next version; a folder that is no client\'s takes none',
	$moved[0] === 200 && $moved[1]['file']['folder'] === $mastersId && $moved[1]['file']['name'] === 'Mix.02.mp3' && $movedAgain[0] === 200 && $movedAgain[1]['file']['name'] === 'Mix.03.mp3' && cfAnswer( $web, 'crm-files/move', [ 'id' => $song['id'], 'folder' => $clientsFolder['id'] ] ) === '404 crm_files_folder' );
cfBody( $web, 'crm-files/move', [ 'id' => $song['id'], 'folder' => $mixFolder ] );

$created = cfPost( $web, 'crm-files/create', [ 'folder' => $mixFolder, 'name' => 'Notes' ] );
$readNew = cfPost( $web, 'crm-files/read', [ 'id' => $created[1]['file']['id'] ?? '' ] );
check( 'a text file is made empty, hidden from the customer, with the extension txt where there is none; a name the folder has and a type that is no text are refused',
	$created[0] === 200 && $created[1]['file']['name'] === 'Notes.txt' && $created[1]['file']['visible'] === false && $created[1]['file']['size'] === 0 && $readNew[1]['editable'] === true && $readNew[1]['text'] === ''
	&& cfAnswer( $web, 'crm-files/create', [ 'folder' => $mixFolder, 'name' => 'notes.TXT' ] ) === '409 crm_files_taken' && cfAnswer( $web, 'crm-files/create', [ 'folder' => $mixFolder, 'name' => 'Run.exe' ] ) === '400 crm_files_type' );
$wrote = cfPost( $web, 'crm-files/write', [ 'id' => $created[1]['file']['id'], 'text' => "Zeile\nzwei", 'sha' => $readNew[1]['sha'] ] );
$wroteStale = cfPost( $web, 'crm-files/write', [ 'id' => $created[1]['file']['id'], 'text' => 'Late', 'sha' => $readNew[1]['sha'] ] );
check( 'the text of a file is written when the checksum it was read with is still the file\'s, and refused - nothing written - where somebody else has written since; a null byte, a text that is no UTF-8 and one that is too long are refused',
	$wrote[0] === 200 && file_get_contents( (string) \Nino\Modules\Files::path( $web, $created[1]['file']['id'] ) ) === "Zeile\nzwei" && $wroteStale[0] === 409 && $wroteStale[1]['code'] === 'crm_files_changed'
	&& file_get_contents( (string) \Nino\Modules\Files::path( $web, $created[1]['file']['id'] ) ) === "Zeile\nzwei"
	&& cfAnswer( $web, 'crm-files/write', [ 'id' => $created[1]['file']['id'], 'text' => "a\0b", 'sha' => $wrote[1]['sha'] ] ) === '400 crm_files_utf8'
	&& cfAnswer( $web, 'crm-files/write', [ 'id' => $created[1]['file']['id'], 'text' => str_repeat( 'x', 1048577 ), 'sha' => $wrote[1]['sha'] ] ) === '400 crm_files_big' && cfAnswer( $web, 'crm-files/write', [ 'id' => $created[1]['file']['id'], 'text' => 'x', 'sha' => 'not' ] ) === '400 crm_files_sha'
	&& cfAnswer( $web, 'crm-files/read', [ 'id' => $song['id'] ] ) === '409 crm_files_kind' );
$binary = cfFile( $web, $mixFolder, 'Binary.txt', "a\xffb", [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' );
$binaryRead = cfPost( $web, 'crm-files/read', [ 'id' => $binary['id'] ] );
check( 'a file whose bytes are no UTF-8 is read as what is left of it, is said not to be editable and why, and is never overwritten', $binaryRead[1]['editable'] === false && $binaryRead[1]['reason'] === 'utf8' && cfAnswer( $web, 'crm-files/write', [ 'id' => $binary['id'], 'text' => 'x', 'sha' => $binaryRead[1]['sha'] ] ) === '409 crm_files_readonly' && file_get_contents( (string) \Nino\Modules\Files::path( $web, $binary['id'] ) ) === "a\xffb" );
cfBody( $web, 'crm-files/delete', [ 'id' => $binary['id'] ] );

$zipCheck = cfBody( $web, 'crm-files/zip', [ 'ids' => [ $text['id'], $final['id'] ] ] );
check( 'the question before a ZIP says how many files and how many bytes, and refuses a choice that is empty, too long, no id, one nobody has and a file of a folder that is no client\'s',
	$zipCheck['count'] === 2 && $zipCheck['bytes'] === strlen( 'TEXT-BYTES' ) + strlen( 'FINAL-BYTES' ) && cfAnswer( $web, 'crm-files/zip', [ 'ids' => [] ] ) === '400 crm_files_ids' && cfAnswer( $web, 'crm-files/zip', [ 'ids' => array_map( static fn( int $at ): string => sprintf( '%012x', $at ), range( 1, 401 ) ) ] ) === '400 crm_files_ids'
	&& cfAnswer( $web, 'crm-files/zip', [ 'ids' => [ 'x' ] ] ) === '400 crm_files_ids' && cfAnswer( $web, 'crm-files/zip', [ 'ids' => [ 'ffffffffffff' ] ] ) === '404 crm_files_unknown' && cfAnswer( $web, 'crm-files/zip', [ 'ids' => [ $staffFile['id'] ] ] ) === '404 crm_files_unknown' );

$deleted = cfPost( $web, 'crm-files/delete', [ 'id' => $created[1]['file']['id'] ] );
check( 'a file is deleted with its bytes, and a file of a folder that is no client\'s is none of this action\'s: it stays', $deleted[0] === 200 && \Nino\Modules\Files::file( $web, $created[1]['file']['id'] ) === null && is_file( (string) \Nino\Modules\Files\Store::bytes( $web, $created[1]['file']['id'], 'txt' ) ) === false
	&& cfAnswer( $web, 'crm-files/delete', [ 'id' => $staffFile['id'] ] ) === '404 crm_files_unknown' && \Nino\Modules\Files::file( $web, $staffFile['id'] ) !== null );

// Who may: the permission of the CRM for a read, that of Files as well for what changes a file - the answer of the endpoint and of the package's own guard
$plainWeb = $web;
cfSignIn( $plainWeb, 'crm@example.org' );
$crmOnly = [ 'crm-files/tree' => [], 'crm-files/list' => [ 'folder' => $mixFolder ], 'crm-files/uploads' => [], 'crm-files/project' => [ 'id' => $mixId ] ];
$changing = [ 'crm-files/rename' => [ 'id' => $song['id'], 'name' => 'X.01.mp3' ], 'crm-files/delete' => [ 'id' => $song['id'] ], 'crm-files/move' => [ 'id' => $song['id'], 'folder' => $mastersId ], 'crm-files/copy' => [ 'id' => $song['id'], 'folder' => $mastersId ],
	'crm-files/read' => [ 'id' => $text['id'] ], 'crm-files/write' => [ 'id' => $text['id'], 'text' => 'x', 'sha' => str_repeat( 'a', 64 ) ], 'crm-files/create' => [ 'folder' => $mixFolder, 'name' => 'n' ], 'crm-files/zip' => [ 'ids' => [ $text['id'] ] ],
	'crm-files/final' => [ 'id' => $song['id'], 'on' => true ], 'crm-files/upload-folder' => [ 'client' => (string) $ada['id'] ], 'crm-files/overview' => [ 'client' => (string) $ada['id'] ], 'crm-files/folder-make' => [ 'id' => $plainId ],
	'crm-files/folder-add' => [ 'client' => (string) $ada['id'], 'name' => 'x' ], 'crm-files/folder-rename' => [ 'id' => $mastersId, 'name' => 'x' ], 'crm-files/folder-delete' => [ 'id' => $mastersId ], 'crm-files/upload' => [ 'folder' => $mixFolder ],
	'crm-files/change' => [ 'id' => $song['id'], 'visible' => false ], 'crm-files/notify' => [ 'ids' => [ $song['id'] ] ], 'crm-files/remove' => [ 'id' => $song['id'] ], 'crm-files/download' => [ 'id' => $mixId, 'on' => false ] ];
$reads = [];
$refused = [];

foreach( $crmOnly as $action => $data )
	$reads[$action] = cfPost( $plainWeb, $action, $data )[0];

foreach( $changing as $action => $data )
	$refused[$action] = cfPost( $plainWeb, $action, $data )[0];

check( 'an account with the permission of the CRM alone reads the files and changes none: every action that changes a file or hands it on is the 403 of the panel of Files, and nothing changed', array_unique( array_values( $reads ) ) === [ 200 ] && array_unique( array_values( $refused ) ) === [ 403 ]
	&& \Nino\Modules\Files::file( $web, $song['id'] )['name'] === 'Mix.03.mp3' && \Nino\Modules\Files::file( $web, $text['id'] ) !== null );
$nobody = $web;
cfSignIn( $nobody, 'plain@example.org' );
$none = array_unique( array_map( static fn( string $action ): int => cfPost( $nobody, $action, [] )[0], array_keys( $crmOnly + $changing ) ) );
$visitor = $web;
cfSignIn( $visitor, '' );
[ $h2p, $h2where ] = cfWorld( 'cf-h2' );
$h2 = cfRequest( $h2where );
cfSignIn( $h2, 'crm@example.org' );
$h2before = \Nino\Features::setting( $h2, 'files', 'notifyMembers', false );
$h2saved = cfPost( $h2, 'crm/notifications-save', [ 'files_members' => $h2before === true ? '0' : '1' ] );
$h2config = (array) \Nino\Filesystem::getFileContent( $h2, '/config.php', [] );
check( 'an account with the permission of the CRM alone is refused the switch of Files that would change: 403 not_allowed at the switch, as the guard says it',  cfCode( $h2saved ) === '403 not_allowed' && ( $h2saved[1]['field'] ?? '' ) === 'files_members' );
check( 'an account with the permission of the CRM alone does not change the settings of Files through the notifications of the CRM: the file of the configuration says what it said',
	( $h2config['/nino/features']['files']['settings']['notifyMembers'] ?? false ) === $h2before && ( static function() use ( $h2where, $h2before ): bool { $again = cfRequest( $h2where ); return \Nino\Features::setting( $again, 'files', 'notifyMembers', false ) === $h2before; } )() );
check( 'an account without the permission of the CRM and a visitor are refused by every action: 403 and 401', $none === [ 403 ] && array_unique( array_map( static fn( string $action ): int => cfPost( $visitor, $action, [] )[0], array_keys( $crmOnly + $changing ) ) ) === [ 401 ] );
check( 'a post without the token is refused by the kernel before an action runs', cfPost( $web, 'crm-files/delete', [ 'id' => $song['id'] ], [ 'token' => '' ] )[0] === 403 && \Nino\Modules\Files::file( $web, $song['id'] ) !== null );
cfSignIn( $web, 'admin@example.org' );
$warned = ninoWarnings();
check( 'nothing of this said a thing to the log of PHP', $warned === [] );

if( $warned !== [] )
	fwrite( STDERR, mb_substr( json_encode( $warned ), 0, 1500 ). "\n" );

// --- The tab Files of a project: the actions of the owner that Files does the work of ------------------------------------

echo "The tab Files of a project\n";

$card = cfBody( $web, 'crm-files/project', [ 'id' => $mixId ] );
check( 'the file half of the card of a project: its folder, the files in it as rows with their address and who put them there, the download, whether the account may change files, and the limits an upload runs into',
	$card['folder']['id'] === $mixFolder && count( $card['list'] ) === 6 && $card['project']['download'] === true && $card['project']['download_at'] !== '' && $card['allowed'] === true && $card['withheld'] === false && $card['notify'] === false && $card['limits']['chunk'] > 0 && $card['client']['number'] === $ada['number']
	&& cfAnswer( $web, 'crm-files/project', [ 'id' => '99999' ] ) === '404 crm_files_project' && cfBody( $web, 'crm-files/project', [ 'id' => $plainId ] )['list'] === [] );

$marked = cfPost( $web, 'crm-files/final', [ 'id' => $song['id'], 'on' => true ] );
check( 'a file is marked Final by the owner and the mark is taken off again; it is the flag of Files, which nothing of the package reads as an approval - and what is not true or false, a file nobody has and one of another group are refused',
	$marked[0] === 200 && $marked[1]['final'] === true && \Nino\Modules\Files::file( $web, $song['id'] )['final'] === true && cfBody( $web, 'crm-files/final', [ 'id' => $song['id'], 'on' => false ] )['final'] === false
	&& cfAnswer( $web, 'crm-files/final', [ 'id' => $song['id'], 'on' => 'yes' ] ) === '400 crm_files_format' && cfAnswer( $web, 'crm-files/final', [ 'id' => $staffFile['id'], 'on' => true ] ) === '404 crm_files_unknown' && \Nino\Modules\Files::file( $web, $staffFile['id'] )['final'] === false );

$changed = cfPost( $web, 'crm-files/change', [ 'id' => $song['id'], 'visible' => false, 'notify' => false ] );
check( 'a file is made invisible, renamed and moved by one action, and it is Files that does it: a folder that is no client\'s and a name that is too long are refused, and nothing is mailed where the owner says so',
	$changed[0] === 200 && $changed[1]['file']['visible'] === false && $changed[1]['mailed'] === 0 && cfAnswer( $web, 'crm-files/change', [ 'id' => $song['id'], 'folder' => $clientsFolder['id'] ] ) === '404 crm_files_folder'
	&& cfAnswer( $web, 'crm-files/change', [ 'id' => $song['id'], 'name' => str_repeat( 'x', 161 ) ] ) === '400 crm_files_long' && \Nino\Modules\Files::file( $web, $song['id'] )['folder'] === $mixFolder );
$mailsBefore = count( $mails );
$visible = cfPost( $web, 'crm-files/change', [ 'id' => $song['id'], 'visible' => true, 'notify' => true ] );
check( 'a file that is made visible is told to the group by the mail of Files where the owner says so: one mail for each active member of the group of the client, and none to a member of another', $visible[0] === 200 && $visible[1]['mailed'] === 1 && count( $mails ) === $mailsBefore + 1 && ( $mails[$mailsBefore]['to'] ?? $mails[$mailsBefore]['recipients'][0] ?? '' ) !== '' );
$told = cfPost( $web, 'crm-files/notify', [ 'ids' => [ $song['id'], $final['id'] ], 'notify' => false ] );
check( 'the mail about several files is Files\': refused for a file of a folder that is no client\'s, an id that is none and one nobody has - and nothing is mailed where the owner says not', $told[0] === 200 && $told[1]['mailed'] === 0 && count( $mails ) === $mailsBefore + 1
	&& cfAnswer( $web, 'crm-files/notify', [ 'ids' => [ $staffFile['id'] ] ] ) === '404 crm_files_unknown' && cfAnswer( $web, 'crm-files/notify', [ 'ids' => [ 'zz' ] ] ) === '404 crm_files_unknown' && count( $mails ) === $mailsBefore + 1 );

$removed = cfPost( $web, 'crm-files/remove', [ 'id' => $text['id'] ] );
$removedAgain = cfPost( $web, 'crm-files/remove', [ 'id' => $text['id'] ] );
cfOwner( $web );
check( 'the bytes of a file are removed from the server and its entry stays with the time they went, and a second removal changes nothing and says so; the file is then no file to download or to copy',
	$removed[0] === 200 && $removed[1]['changed'] === true && $removed[1]['file']['gone'] !== '' && is_file( (string) \Nino\Modules\Files\Store::bytes( $web, $text['id'], 'txt' ) ) === false && $removedAgain[1]['changed'] === false
	&& cfDownload( $web, $text['id'] ) === 410 && cfAnswer( $web, 'crm-files/read', [ 'id' => $text['id'] ] ) === '409 crm_files_gone' && cfAnswer( $web, 'crm-files/zip', [ 'ids' => [ $text['id'] ] ] ) === '409 crm_files_gone' );

$sent = cfUpload( $web, $mixFolder, 'Upload.01.txt', str_repeat( 'ABCDEFGH', 1000 ) );
$uploaded = end( $sent );
check( 'the owner uploads into a folder of a client in the chunks of Files, and the file is in the folder: a folder that is no client\'s and one nobody has are refused before a byte is taken', $uploaded[0] === 200 && $uploaded[1]['name'] === 'Upload.01.txt' && \Nino\Modules\Files::file( $web, $uploaded[1]['id'] )['folder'] === $mixFolder
	&& cfUpload( $web, $clientsFolder['id'], 'Staff.01.txt', 'x' )[0][0] === 404 && cfUpload( $web, 'ffffffffffff', 'Staff.01.txt', 'x' )[0][0] === 404 && cfUpload( $web, $clientsFolder['id'], 'Staff.01.txt', 'x' )[0][1]['code'] === 'crm_files_folder'
	&& count( \Nino\Modules\Files::files( $web, $clientsFolder['id'] ) ) === 1 );
check( 'an upload that Files refuses is answered with the code of Files: a type that is none', cfUpload( $web, $mixFolder, 'Run.exe', 'MZ' )[0][1]['code'] === 'files_type' );

$over = cfPost( $web, 'crm-files/overview', [ 'client' => (string) $ada['id'], 'folder' => $mixFolder ] );
check( 'what Files lists of the group of a client: its folders and the files of the folder that was asked for, as rows - and nothing of another group, whatever is asked',
	$over[0] === 200 && $over[1]['group'] === $group && array_unique( array_column( $over[1]['folders'], 'group' ) ) === [ $group ] && count( $over[1]['files'] ) === count( \Nino\Modules\Files::files( $web, $mixFolder ) ) && cfAnswer( $web, 'crm-files/overview', [ 'client' => (string) $ada['id'], 'folder' => $clientsFolder['id'] ] ) === '404 crm_files_folder'
	&& cfAnswer( $web, 'crm-files/overview', [ 'client' => (string) $ada['id'], 'folder' => (string) $beaPosted['packages']['crm-files']['folder'] ] ) === '404 crm_files_folder' );

// --- The hook of the packages that hold a file -------------------------------------------------------------------------------

echo "The hook that holds a file\n";

$holdProject = cfWorld( 'cf-hold', [ 'crm-files-hold' ] );
$hold = cfRequest( $holdProject[1] );
cfSignIn( $hold, 'admin@example.org' );
$hc = cfClient( $hold );
$hp = cfProject( $hold, (int) $hc['id'], 'Held' );
$hf = \Nino\Modules\CrmFiles\Folders::of( $hold, (string) $hp['project']['id'] );
$hv1 = cfFile( $hold, $hf, 'Held.01.mp3', 'ONE' );
$hv2 = cfFile( $hold, $hf, 'Held.02.mp3', 'TWO' );
$hOther = \Nino\Modules\Files\Store::addFolder( $hold, \Nino\Modules\Crm\Clients::group( (string) $hc['number'] ), 'Other' );

$gone = static fn( string $id ): bool => \Nino\Modules\Files::file( $hold, $id ) === null;
$hold['./cf/hold'] = [ 'mode' => 'hold', 'id' => $hv1['id'] ];
$refuse = cfPost( $hold, 'crm-files/delete', [ 'id' => $hv1['id'] ] );
check( 'a package that holds a file keeps it from being deleted: the answer is 409 with the code of the package, its sentence on one line and its name, and the file is there; another file of the folder goes',
	$refuse[0] === 409 && $refuse[1]['code'] === 'crm_files_hold_approved' && $refuse[1]['error'] === 'The approved version stays.' && $gone( $hv1['id'] ) === false && cfAnswer( $hold, 'crm-files/delete', [ 'id' => $hv2['id'] ] ) === '200 -' && $gone( $hv2['id'] ) === true );
$hv2 = cfFile( $hold, $hf, 'Held.02.mp3', 'TWO' );

$answers = [];

foreach( [ 'crm-files/delete' => [ 'id' => $hv1['id'] ], 'crm-files/remove' => [ 'id' => $hv1['id'] ], 'crm-files/move' => [ 'id' => $hv1['id'], 'folder' => $hOther['id'] ], 'crm-files/change' => [ 'id' => $hv1['id'], 'folder' => $hOther['id'] ] ] as $action => $data )
	$answers[$action] = cfAnswer( $hold, $action, $data );

check( 'it keeps the file from being removed from the server and from being moved - by the action that moves and by the change of Files that takes a folder - and the file is where it was, with its bytes', array_unique( array_values( $answers ) ) === [ '409 crm_files_hold_approved' ] && \Nino\Modules\Files::file( $hold, $hv1['id'] )['folder'] === $hf && \Nino\Modules\Files::path( $hold, $hv1['id'] ) !== null );
check( 'a change that is no move is not asked about, and a move to the folder the file is in is none: nothing holds them', cfAnswer( $hold, 'crm-files/change', [ 'id' => $hv1['id'], 'visible' => true, 'notify' => false ] ) === '200 -' && cfAnswer( $hold, 'crm-files/change', [ 'id' => $hv1['id'], 'folder' => $hf, 'notify' => false ] ) === '200 -' && cfAnswer( $hold, 'crm-files/move', [ 'id' => $hv1['id'], 'folder' => $hf ] ) === '200 -' );
$hold['./cf/hold']['asked'] = [];
cfPost( $hold, 'crm-files/move', [ 'id' => $hv1['id'], 'folder' => $hOther['id'] ] );
check( 'the listener is told what is asked: the change (by both names, change and op), the file, the folder it is in and the folder it goes to', $hold['./cf/hold']['asked'] === [ [ 'change' => 'move', 'op' => 'move', 'file' => $hv1['id'], 'folder' => $hf, 'to' => $hOther['id'] ] ] );

$folderRefused = cfPost( $hold, 'crm-files/folder-delete', [ 'id' => $hf ] );
check( 'the folder with a file that is held is not deleted, nor is a file of it: the folder and every file in it is asked, the first that is held is the answer, and nothing is deleted before all are asked', $folderRefused[0] === 409 && \Nino\Modules\Files\Store::folder( $hold, $hf ) !== null && \Nino\Modules\Files::file( $hold, $hv1['id'] ) !== null && \Nino\Modules\Files::file( $hold, $hv2['id'] ) !== null );
$hold['./cf/hold'] = [ 'mode' => 'hold', 'id' => $hf ];
check( 'a package that holds the folder itself keeps it from being deleted: the question about a folder has no file in it', cfAnswer( $hold, 'crm-files/folder-delete', [ 'id' => $hf ] ) === '409 crm_files_hold_approved' && \Nino\Modules\Files\Store::folder( $hold, $hf ) !== null );

// Fail closed: what cannot be trusted holds
foreach( [ 'throw' => 'a listener that breaks', 'nonsense' => 'a listener whose answer is no array', 'loose' => 'a listener that says held with a text that is no boolean' ] as $mode => $what ) {
	$hold['./cf/hold'] = [ 'mode' => $mode, 'id' => '' ];
	$answered = cfPost( $hold, 'crm-files/delete', [ 'id' => $hv2['id'] ] );
	check( $what. ' holds the file: 409, the file is there, and the answer says what was the matter', $answered[0] === 409 && $answered[1]['code'] === 'crm_files_held' && \Nino\Modules\Files::file( $hold, $hv2['id'] ) !== null && $answered[1]['error'] !== '' );
}

$hold['./cf/hold'] = [ 'mode' => 'code', 'id' => '' ];
$foreign = cfPost( $hold, 'crm-files/delete', [ 'id' => $hv2['id'] ] );
$hold['./cf/hold'] = [ 'mode' => 'nowhy', 'id' => '' ];
$nowhy = cfPost( $hold, 'crm-files/delete', [ 'id' => $hv2['id'] ] );
check( 'a code that is not the key of the package that holds is not passed on, and a hold with no reason is a hold with a sentence of the package\'s own saying so', $foreign[0] === 409 && $foreign[1]['code'] === 'crm_files_held' && $nowhy[0] === 409 && $nowhy[1]['code'] === 'crm_files_held' && $nowhy[1]['error'] !== '' );
$hold['./cf/hold'] = [ 'mode' => 'false', 'id' => '' ];
check( 'a listener that says held false, and one that says nothing, hold nothing', cfAnswer( $hold, 'crm-files/remove', [ 'id' => $hv2['id'] ] ) === '200 -' && cfAnswer( $hold, 'crm-files/remove', [ 'id' => $hv1['id'] ] ) === '200 -' );

// A listener of no package that is on
$hold['./cf/hold'] = [ 'mode' => 'none', 'id' => '' ];

final class CfStray {

	public static function listen( array &$appData, mixed &$asked ): mixed {

		$GLOBALS['cfStrayAsked'] = ( $GLOBALS['cfStrayAsked'] ?? 0 ) + 1;

		return null;
	}
}

\Nino\Callbacks::registerCallback( $hold, '/crm-files/held', [ 'CfStray', 'listen' ] );
$GLOBALS['cfStrayAsked'] = 0;
$stray = cfPost( $hold, 'crm-files/delete', [ 'id' => $hv2['id'] ] );
check( 'a listener that belongs to no feature that is on - a class of no folder of a package - holds every file, and is not asked what it would do', $stray[0] === 409 && $stray[1]['code'] === 'crm_files_held' && $GLOBALS['cfStrayAsked'] === 0 && \Nino\Modules\Files::file( $hold, $hv2['id'] ) !== null );
unset( $hold['./nino/callbacks']['/crm-files/held'] );
$owners = [ \Nino\Modules\CrmFiles\Held::owner( $hold, [ \Nino\Modules\CrmFilesHold::class, 'callbackHeld' ] ), \Nino\Modules\CrmFiles\Held::owner( $hold, [ 'CfStray', 'listen' ] ), \Nino\Modules\CrmFiles\Held::owner( $hold, 'strlen' ), \Nino\Modules\CrmFiles\Held::owner( $hold, static fn(): int => 1 ),
	\Nino\Modules\CrmFiles\Held::owner( $hold, [ 'NoSuchClass', 'x' ] ), \Nino\Modules\CrmFiles\Held::owner( $hold, [ \Nino\Modules\CrmFilesHold::class ] ), \Nino\Modules\CrmFiles\Held::owner( $hold, [ \Nino\Modules\CrmFiles\Held::class, 'owner' ] ) ];
check( 'the owner of a listener is read from the folder and the namespace of a feature that is on, never from a name: the fixture package is its own, and a class of nobody, a function, a closure and a class that is not there are none', $owners === [ 'crm-files-hold', '', '', '', '', '', 'crm-files' ] );

$hold['./cf/hold'] = [ 'mode' => 'none', 'id' => '' ];
$folderGone = cfPost( $hold, 'crm-files/folder-delete', [ 'id' => $hf ] );
check( 'with no hold the folder and its files are deleted, and the row that named the folder goes with it', $folderGone[0] === 200 && \Nino\Modules\Files\Store::folder( $hold, $hf ) === null && \Nino\Modules\CrmFiles\Folders::row( $hold, (string) $hp['project']['id'] ) === null && \Nino\Modules\Files::file( $hold, $hv1['id'] ) === null );
$warned = ninoWarnings();
check( 'nothing of this said a thing to the log of PHP', $warned === [] );

if( $warned !== [] )
	fwrite( STDERR, mb_substr( json_encode( $warned ), 0, 1500 ). "\n" );

// --- The list of the uploads, the ZIPs ---------------------------------------------------------------------------------------

echo "The uploads and the ZIPs\n";

cfSignIn( $web, 'admin@example.org' );
$uploadFolder = (string) $up[1]['folder']['id'];
$mine = cfFile( $web, $uploadFolder, 'Mine.wav', 'MINE', [ 'kind' => 'member', 'id' => $ann['id'] ], true, 'audio/x-wav', 3 * 86400 );
$old = cfFile( $web, $uploadFolder, 'Old.wav', 'OLDBYTES', [ 'kind' => 'member', 'id' => $ann['id'] ], true, 'audio/x-wav', 40 * 86400 );
$dup = cfFile( $web, $uploadFolder, 'mine.WAV', 'MINE2', [ 'kind' => 'owner', 'id' => '' ], true, 'audio/x-wav', 2 * 86400 );
cfBody( $web, 'crm-files/remove', [ 'id' => $dup['id'] ] );
$dup2 = cfFile( $web, $uploadFolder, 'Mine.WAV', 'MINE3', [ 'kind' => 'owner', 'id' => '' ], true, 'audio/x-wav', 86400 );
$uploads = cfBody( $web, 'crm-files/uploads' );
$rowOf = static fn( string $id ): array => array_values( array_filter( $uploads['rows'] ?? [], static fn( array $row ): bool => $row['id'] === $id ) )[0] ?? [];
check( 'the uploads are the files of the upload folders of the clients, the newest first, with the client, who sent them - the name of the account for a member, none for the owner - and their age in days; a removed file is listed as that and counts for nothing; a file of the folders of a project is none of them',
	$rowOf( $mine['id'] )['client'] === $ada['number'] && $rowOf( $mine['id'] )['by'] === [ 'kind' => 'member', 'label' => 'Ann' ] && $rowOf( $mine['id'] )['age'] === 3 && $rowOf( $dup['id'] )['gone'] !== '' && $rowOf( $song['id'] ) === []
	&& $uploads['summary'] === [ 'count' => 3, 'bytes' => strlen( 'MINE' ) + strlen( 'OLDBYTES' ) + strlen( 'MINE3' ), 'old_count' => 1, 'old_bytes' => strlen( 'OLDBYTES' ) ] && $uploads['rows'][0]['id'] === $dup2['id'] && $uploads['old_days'] === 30 && $uploads['limit'] === 400 && $uploads['allowed'] === true );

$zipOf = static function( array $response ): array {

	$zip = new \ZipArchive();
	$names = [];

	if( is_string( $response['file'] ?? null ) === true && $zip->open( $response['file'] ) === true ) {

		for( $at = 0; $at < $zip->numFiles; $at++ )
			$names[(string) $zip->getNameIndex( $at )] = (string) $zip->getFromIndex( $at );

		$zip->close();
	}

	ksort( $names );

	return $names;
};
$uploadsZip = cfGet( $web, '/crm/uploads.zip?ids='. implode( ',', [ $mine['id'], $dup2['id'], $old['id'] ] ) );
check( 'the ZIP of the uploads is the file the kernel streams as an attachment that no cache keeps: each file as <number of the client>/<name>, a name that is taken already - in any case - made unique before its extension, the bytes as they are',
	$uploadsZip[0] === 200 && $uploadsZip[1]['header']['Content-Type'] === 'application/zip' && str_starts_with( $uploadsZip[1]['header']['Content-Disposition'], 'attachment;' ) && $uploadsZip[1]['header']['Cache-Control'] === 'private, no-store'
	&& $zipOf( $uploadsZip[1] ) === [ $ada['number']. '/Mine-2.wav' => 'MINE3', $ada['number']. '/Mine.wav' => 'MINE', $ada['number']. '/Old.wav' => 'OLDBYTES' ] );
$filesZip = cfGet( $web, '/crm/files.zip?ids='. implode( ',', [ $final['id'], $sheet['id'], $other['id'] ] ) );
check( 'the ZIP of files is made of <number>/<name of the folder>/<name>, and the name of a folder that has a slash, a dot at its end or no name at all is made safe: nothing reaches out of the directory the ZIP is unpacked into',
	$filesZip[0] === 200 && $zipOf( $filesZip[1] ) === [ $ada['number']. '/Mix/Notes.pdf' => 'PDF-BYTES', $ada['number']. '/Mix/Song.final.wav' => 'FINAL-BYTES', $ada['number']. '/Masters 2026/Free.txt' => 'FREE' ] ? true : $zipOf( $filesZip[1] ) === [ $ada['number']. '/Masters 2026/Free.txt' => 'FREE', $ada['number']. '/Mix/Notes.pdf' => 'PDF-BYTES', $ada['number']. '/Mix/Song.final.wav' => 'FINAL-BYTES' ]
	&& [ \Nino\Modules\CrmFiles\Zip::entryName( [ 'id' => 'aaaaaaaaaaaa', 'name' => '../../etc/passwd' ] ), \Nino\Modules\CrmFiles\Zip::entryName( [ 'id' => 'aaaaaaaaaaaa', 'name' => '...' ] ), \Nino\Modules\CrmFiles\Zip::entryName( [ 'id' => 'aaaaaaaaaaaa', 'name' => 'a:b*c' ] ), \Nino\Modules\CrmFiles\Zip::entryName( [ 'id' => 'aaaaaaaaaaaa', 'name' => str_repeat( 'é', 120 ) ] ) ] === [ 'etc-passwd', 'aaaaaaaaaaaa', 'a-b-c', str_repeat( 'é', 80 ) ] );

$refusals = [];

foreach( [ '' => [ 400, '/crm/files.zip' ], 'a,,b' => [ 400, '/crm/files.zip?ids=a,,b' ], 'unknown' => [ 404, '/crm/files.zip?ids=ffffffffffff' ], 'staff' => [ 404, '/crm/files.zip?ids='. $staffFile['id'] ], 'gone' => [ 410, '/crm/files.zip?ids='. $text['id'] ],
	'not an upload' => [ 404, '/crm/uploads.zip?ids='. $final['id'] ], 'one bad' => [ 404, '/crm/files.zip?ids='. $final['id']. ',ffffffffffff' ], 'path' => [ 400, '/crm/files.zip?ids=../../etc/passwd' ] ] as $what => [ $expect, $uri ] )
	$refusals[$what] = cfGet( $web, $uri )[0] === $expect;

check( 'a choice that is none, has an empty place, names a file nobody has, one of a folder that is no client\'s, one that was removed, a file of the folders of a project for the uploads, or a path is refused before a ZIP is made - 400, 404, 410 - and the whole choice is refused for the first that is none', array_values( array_unique( $refusals ) ) === [ true ] );
$zipFiles = glob( $where. '/private/data/crm-zip/*' ) ?: [];
$visitor2 = $web;
cfSignIn( $visitor2, '' );
$plain2 = $web;
cfSignIn( $plain2, 'crm@example.org' );
check( 'the route asks the session first (401), then the permission of the CRM and that of Files (403), whatever the ids are: no ZIP is made for them', cfGet( $visitor2, '/crm/files.zip?ids='. $final['id'] )[0] === 401 && cfGet( $plain2, '/crm/files.zip?ids='. $final['id'] )[0] === 403 && cfGet( $plain2, '/crm/uploads.zip?ids='. $mine['id'] )[0] === 403
	&& count( glob( $where. '/private/data/crm-zip/*' ) ?: [] ) === count( $zipFiles ) );
cfSignIn( $web, 'admin@example.org' );

// No room: the disk says less than the ZIP needs, nothing is made
\Nino\Backup::$diskFree = 10;
$room = cfGet( $web, '/crm/files.zip?ids='. $final['id'] );
\Nino\Backup::$diskFree = null;
check( 'a disk that has not the room for the stored files is the 507, and no ZIP and nothing of one lies in the folder', $room[0] === 507 && count( glob( $where. '/private/data/crm-zip/*' ) ?: [] ) === count( $zipFiles ) );

// Pack: a file that cannot be added leaves nothing - not the ZIP, not what libzip makes beside it
$target = $where. '/private/data/crm-zip/files-'. bin2hex( random_bytes( 4 ) ). '.zip';
$packed = \Nino\Modules\CrmFiles\Zip::pack( [ [ 'file' => $final, 'number' => 'K-1', 'path' => (string) \Nino\Modules\Files::path( $web, $final['id'] ) ], [ 'file' => $sheet, 'number' => 'K-1', 'path' => $where. '/nothing-here' ] ], $target );
check( 'a ZIP that cannot be made whole is no ZIP: nothing of it is left, with the files libzip leaves beside a ZIP', $packed === false && glob( $target. '*' ) === [] );
$stale = $where. '/private/data/crm-zip/files-'. bin2hex( random_bytes( 4 ) ). '.zip';
$staleTemp = $stale. '.a1b2c3';
$young = $where. '/private/data/crm-zip/uploads-'. bin2hex( random_bytes( 4 ) ). '.zip';
$staleFinal = $where. '/private/data/crm-zip/final-'. bin2hex( random_bytes( 4 ) ). '.zip';
$foreignZip = $where. '/private/data/crm-zip/documents-'. bin2hex( random_bytes( 4 ) ). '.zip';
$foreignName = $where. '/private/data/crm-zip/notes.txt';

foreach( [ $stale, $staleTemp, $staleFinal, $young, $foreignZip, $foreignName ] as $path )
	file_put_contents( $path, 'x' );

foreach( [ $stale, $staleTemp, $staleFinal, $foreignZip, $foreignName ] as $path )
	touch( $path, time() - 7200 );

$statusLeft = \Nino\Modules\CrmFiles\Status::left( $web );
\Nino\Modules\CrmFiles\Zip::sweep( $web );
check( 'a ZIP of a request that was killed is taken away by the next ZIP once it is older than an hour, with the file libzip left beside it and a final ZIP of a client; a younger one, the ZIPs of another package and a file that is no ZIP stay, and the status said so before (it counts the ZIPs of the files and the uploads)',
	$statusLeft['state'] === 'left' && $statusLeft['count'] === 2 && is_file( $stale ) === false && is_file( $staleTemp ) === false && is_file( $staleFinal ) === false && is_file( $young ) === true && is_file( $foreignZip ) === true && is_file( $foreignName ) === true );
@unlink( $young );
@unlink( $foreignZip );

// Nino runs on musl on the server of its owner: GLOB_BRACE is the glibc's alone, and PHP on musl stops at it with "Undefined constant" (measured 08.12.2026 on the musl instance of the owner, in the theme)
$glibcSource = '';

foreach( array_merge( glob( dirname( __DIR__ ). '/*.php' ) ?: [], glob( dirname( __DIR__ ). '/*/*.php' ) ?: [] ) as $file )
	if( basename( dirname( $file ) ) !== 'tests' )
		$glibcSource .= (string) file_get_contents( $file );

check( 'nothing of the glibc alone is in the source of the package: no GLOB_BRACE, no strptime(), no setlocale(), no //TRANSLIT', $glibcSource !== '' && preg_match( '#GLOB_BRACE|strptime\\(|setlocale\\(|//TRANSLIT#', $glibcSource ) === 0 );
@unlink( $foreignName );

$zipSource = '';

foreach( [ 'pack', 'drop', 'send', 'weigh', 'sweep', 'cleanup', 'remember', 'entryName' ] as $method ) {

	$reflect = new \ReflectionMethod( \Nino\Modules\CrmFiles\Zip::class, $method );
	$zipSource .= implode( '', array_slice( (array) file( (string) $reflect->getFileName() ), $reflect->getStartLine() - 1, $reflect->getEndLine() - $reflect->getStartLine() + 1 ) );
}

check( 'the code that makes the ZIP names no database: no connection, no query, no file of the database, no hash of a file, no second way into any file but the files of the ZIP', $zipSource !== '' && preg_match( '/\b(PDO|SQLite3|Db::|sqlite|crm\.sqlite|hash_file|file_get_contents|fopen|finfo|copy\()/', (string) preg_replace( '~/\*.*?\*/|//[^\n]*~s', '', $zipSource ) ) === 0 );
$warned = ninoWarnings();
check( 'nothing of this said a thing to the log of PHP', $warned === [] );

if( $warned !== [] )
	fwrite( STDERR, mb_substr( json_encode( $warned ), 0, 1500 ). "\n" );

// --- The overview, the figures of a project, the status ----------------------------------------------------------------------

echo "The overview, the figures and the status\n";

// A finished project with files and none of them marked Final, a finished project whose files have lain for long, a finished project that has a Final
$late = cfProject( $web, (int) $ada['id'], 'Late' );
$lateId = (string) $late['project']['id'];
$lateFolder = \Nino\Modules\CrmFiles\Folders::of( $web, $lateId );
cfFile( $web, $lateFolder, 'Late.01.mp3', 'LATE' );
$stale = cfProject( $web, (int) $ada['id'], 'Stale' );
$staleId = (string) $stale['project']['id'];
cfFile( $web, \Nino\Modules\CrmFiles\Folders::of( $web, $staleId ), 'Stale.01.mp3', 'STALE-BYTES', [ 'kind' => 'owner', 'id' => '' ], true, 'audio/mpeg', 90 * 86400 );
cfFile( $web, \Nino\Modules\CrmFiles\Folders::of( $web, $staleId ), 'Stale.final.mp3', 'STALE-FINAL', [ 'kind' => 'owner', 'id' => '' ], true, 'audio/mpeg', 80 * 86400, true );

foreach( [ $lateId, $staleId, $mixId ] as $done )
	\Nino\Elements::updateElement( $web, \Nino\Modules\Crm\Projects::TYPE. '/'. $done, [ 'done' => true ], '*' );

\Nino\Modules\Crm\Projects::forget( $web );
$overview = cfBody( $web, 'crm/overview' );
$part = (array) ( ( (array) ( $overview['packages'] ?? [] ) )['crm-files'] ?? [] );
$need = array_values( array_filter( $overview['needs'] ?? [], static fn( array $one ): bool => $one['kind'] === 'finals' ) )[0] ?? [];
check( 'the overview says what the files take - the files and the bytes of the clients, the removed ones apart, the projects that are done and whose files have lain there for long, and the uploads of the customers - and names the finished projects whose files have no Final',
	$part['index'] === true && $part['files'] > 10 && $part['removed'] === 2 && $part['stale']['days'] === 60 && $part['stale']['count'] === 1 && $part['stale']['bytes'] === strlen( 'STALE-BYTES' ) + strlen( 'STALE-FINAL' ) && $part['uploads']['count'] === 3 );
check( 'the need finals is the finished projects that have files on the server and none marked Final: the project that has one is none, the one with only removed files is none, and the entry names the client and the project',
	$need['package'] === 'crm-files' && array_column( $need['items'], 'number' ) === [ $lateId ] && $need['count'] === 1 && $need['items'][0]['client_title'] === $ada['title'] && $need['items'][0]['title'] === 'Late' && $need['items'][0]['count'] === 1 );

$rows = cfBody( $web, 'crm-projects/list' )['projects'] ?? [];
$mixList = array_values( array_filter( $rows, static fn( array $row ): bool => $row['id'] === $mixId ) )[0] ?? [];
$plainList = array_values( array_filter( $rows, static fn( array $row ): bool => $row['id'] === $offProject['project']['id'] ) )[0] ?? [];
check( 'the rows of the list of projects carry what the package adds - the folder, how many files, whether the client may download - from one question for the whole list', $mixList['folder'] === $mixFolder && $mixList['files'] === 6 + 1 && $mixList['download'] === true && $plainList['folder'] === '' && $plainList['files'] === 0 && $plainList['download'] === false );

// What a package adds to the rows of a list of files
$rowsHold = $hold;
$rowsHold['./cf/rows'] = [ 'mode' => 'counts' ];
$rf = \Nino\Modules\CrmFiles\Folders::of( $rowsHold, (string) $hp['project']['id'] ) ?: ( \Nino\Modules\CrmFiles\Folders::make( $rowsHold, (string) $hp['project']['id'] )['folder']['id'] ?? '' );
$r1 = cfFile( $rowsHold, $rf, 'Row.01.mp3', 'R1' );
$r2 = cfFile( $rowsHold, $rf, 'Row.02.mp3', 'R2' );
$counted = cfBody( $rowsHold, 'crm-files/list', [ 'folder' => $rf ] );
check( 'a package adds a small value to the row of each file with one question for the whole list - not for each row -, and what it says of a file that is not in the list, or under the key of another package, is left out',
	array_column( array_column( $counted['list'], 'packages' ), 'crm-files-hold' ) === [ [ 'comments' => 3 ], [ 'comments' => 3 ] ] && $rowsHold['./cf/rows']['asked'] === 1 && ninoWarnings() === [] );
$rowsHold['./cf/rows'] = [ 'mode' => 'foreign' ];
$foreign = cfBody( $rowsHold, 'crm-files/list', [ 'folder' => $rf ] );
$rowsHold['./cf/rows'] = [ 'mode' => 'big' ];
$big = cfBody( $rowsHold, 'crm-files/list', [ 'folder' => $rf ] );
$bigWarnings = ninoWarnings();
$rowsHold['./cf/rows'] = [ 'mode' => 'throw' ];
$threw = cfBody( $rowsHold, 'crm-files/list', [ 'folder' => $rf ] );
$threwWarnings = ninoWarnings();
check( 'a part under the key of another package, one that is too large for a row, and a listener that throws add nothing to the rows - and the list is answered all the same, each with a warning that names no file', array_unique( array_map( static fn( mixed $one ): int => count( (array) $one ), array_column( $foreign['list'], 'packages' ) ) ) === [ 0 ] && array_unique( array_map( static fn( mixed $one ): int => count( (array) $one ), array_column( $big['list'], 'packages' ) ) ) === [ 0 ]
	&& count( $bigWarnings ) === 1 && count( $threwWarnings ) === 1 && count( $threw['list'] ) === 2 && str_contains( $bigWarnings[0], $r1['id'] ) === false );

// The status
$lines = array_column( \Nino\Modules\Crm\Status::lines( $web ), null, 'key' );

check( 'the lines of the status are six, the zip and the groups among them hints, the folders, the groups that are being closed and the ZIPs with a fix, and they say ok where nothing is the matter', count( array_filter( $lines, static fn( array $line ): bool => str_starts_with( $line['key'], 'files-' ) ) ) === 6 && $lines['files-closing']['fixable'] === true && \Nino\Modules\CrmFiles\Status::closing( $web )['state'] === 'ok' && $lines['files-zip']['hint'] === true && $lines['files-groups']['hint'] === true
	&& $lines['files-folders']['fixable'] === true && $lines['files-zip-left']['fixable'] === true && $lines['files-index']['fixable'] === false && $lines['files-index']['state'] === 'ok' && \Nino\Modules\CrmFiles\Status::index( $web )['state'] === 'ok' && \Nino\Modules\CrmFiles\Status::zip( $web )['state'] === 'ok'
	&& \Nino\Modules\CrmFiles\Status::folders( $web )['state'] === 'ok' && \Nino\Modules\CrmFiles\Status::left( $web )['state'] === 'ok' && \Nino\Modules\CrmFiles\Status::groups( $web )['state'] === 'ok' );

// A row whose project is gone, a row whose folder is gone, and a project that belongs to another client now
$offId = (string) $offProject['project']['id'];
\Nino\Modules\Crm\Db::exec( $web, 'INSERT INTO files_folders ( project, client_id, folder, since, by ) VALUES ( :p, :c, :f, :s, \'\' )', [ 'p' => '77777', 'c' => (int) $ada['id'], 'f' => $mixFolder, 's' => '2026-01-01T00:00:00Z' ] );
\Nino\Modules\Crm\Db::exec( $web, 'INSERT INTO files_folders ( project, client_id, folder, since, by ) VALUES ( :p, :c, :f, :s, \'\' )', [ 'p' => $offId, 'c' => (int) $off['id'], 'f' => 'abababababab', 's' => '2026-01-01T00:00:00Z' ] );
\Nino\Elements::updateElement( $web, \Nino\Modules\Crm\Projects::TYPE. '/'. $lateId, [ 'client' => $bea['number'] ], '*' );
\Nino\Modules\Crm\Projects::forget( $web );
$stray = \Nino\Modules\CrmFiles\Status::folders( $web );
check( 'a row whose project is gone, one whose folder is gone and one whose project has another client now are told by the status, with how many', $stray['state'] === 'stray' && $stray['count'] === 3 && $stray['label'] !== '' && $stray['detail'] !== '' );
check( 'the fix deletes the rows whose project or folder is gone, and the row of a project that has another client now stays, and no folder is touched', \Nino\Modules\CrmFiles\Status::fixFolders( $web ) === true && \Nino\Modules\CrmFiles\Status::folders( $web )['count'] === 1
	&& \Nino\Modules\CrmFiles\Folders::row( $web, '77777' ) === null && \Nino\Modules\CrmFiles\Folders::row( $web, $offId ) === null && \Nino\Modules\CrmFiles\Folders::row( $web, $lateId ) !== null && \Nino\Modules\Files\Store::folder( $web, $mixFolder ) !== null && \Nino\Modules\Files\Store::folder( $web, $lateFolder ) !== null );
\Nino\Elements::updateElement( $web, \Nino\Modules\Crm\Projects::TYPE. '/'. $lateId, [ 'client' => $ada['number'] ], '*' );
\Nino\Modules\Crm\Projects::forget( $web );

// A folder in a group of a client that is not there
$ghost = \Nino\Modules\Files\Store::addFolder( $web, 'k-9999', 'Ghost' );
check( 'a folder of a group of a client that is not there is told by the status as a hint, and it is deleted by nobody: it may be what an older backup that was restored brings back', \Nino\Modules\CrmFiles\Status::groups( $web )['state'] === 'orphans' && \Nino\Modules\CrmFiles\Status::groups( $web )['count'] === 1 && array_column( \Nino\Modules\Crm\Status::lines( $web ), null, 'key' )['files-groups']['hint'] === true );
\Nino\Modules\Files\Store::deleteFolder( $web, $ghost['id'] );

// An index of Files that cannot be read: nothing is judged
$indexFile = $where. '/private/data/files.php';
$indexKept = (string) file_get_contents( $indexFile );
file_put_contents( $indexFile, '<?php return 5;' );
\Nino\Filesystem::getFileContent( $web, '/data/files.php', null );
unset( $web['./files/store/parsed'] );
$unreadable = [ 'index' => \Nino\Modules\CrmFiles\Status::index( $web )['state'], 'folders' => \Nino\Modules\CrmFiles\Status::folders( $web )['state'], 'groups' => \Nino\Modules\CrmFiles\Status::groups( $web )['state'], 'fix' => \Nino\Modules\CrmFiles\Status::fixFolders( $web ),
	'tree' => cfAnswer( $web, 'crm-files/tree' ), 'list' => cfAnswer( $web, 'crm-files/list', [ 'folder' => $mixFolder ] ), 'delete' => cfAnswer( $web, 'crm-files/delete', [ 'id' => $song['id'] ] ), 'make' => cfAnswer( $web, 'crm-files/folder-make', [ 'id' => $plainId ] ),
	'zip' => cfGet( $web, '/crm/files.zip?ids='. $song['id'] )[0], 'overview' => (array) ( ( (array) ( cfBody( $web, 'crm/overview' )['packages'] ?? [] ) )['crm-files'] ?? null ) ];
check( 'where the index of Files cannot be read the status says so and judges no folder, the fix deletes nothing, every action answers 503, the ZIP is the 503 and the overview says there is no index - nothing takes it for an index with nothing in it',
	$unreadable['index'] === 'unreadable' && $unreadable['folders'] === 'index' && $unreadable['groups'] === 'index' && $unreadable['fix'] === 'index' && $unreadable['tree'] === '503 crm_files_index' && $unreadable['list'] === '503 crm_files_index' && $unreadable['delete'] === '503 crm_files_index'
	&& $unreadable['make'] === '503 crm_files_index' && $unreadable['zip'] === 503 && $unreadable['overview'] === [ 'index' => false ] && count( cfRows( $web, 'SELECT * FROM files_folders' ) ) === 4 );
file_put_contents( $indexFile, $indexKept );
unset( $web['./files/store/parsed'] );
\Nino\Filesystem::getFileContent( $web, '/data/files.php', null );
check( 'the index is read again as it was, and the files are where they were', \Nino\Modules\CrmFiles\Status::index( $web )['state'] === 'ok' && \Nino\Modules\Files::file( $web, $song['id'] ) !== null );
$warned = ninoWarnings();
check( 'nothing of this said a thing to the log of PHP', $warned === [] );

if( $warned !== [] )
	fwrite( STDERR, mb_substr( json_encode( $warned ), 0, 1500 ). "\n" );

// --- The deletion of a client and the test phase ------------------------------------------------------------------------------

echo "The deletion of a client and the test phase\n";

[ $eraseProject, $eraseWhere ] = cfWorld( 'cf-erase', [] );
$erase = cfRequest( $eraseWhere );
cfSignIn( $erase, 'admin@example.org' );
$told = [];
\Nino\Callbacks::registerCallback( $erase, '/files/delete', static function( array &$appData, array &$entry ) use ( &$told ): void { $told[] = $entry['id']; } );

$e1 = cfClient( $erase, [ 'name' => 'Erase One' ] );
$e2 = cfClient( $erase, [ 'name' => 'Erase Two' ] );
$p1 = cfProject( $erase, (int) $e1['id'], 'One' );
$p2 = cfProject( $erase, (int) $e2['id'], 'Two' );
$f1 = \Nino\Modules\CrmFiles\Folders::of( $erase, (string) $p1['project']['id'] );
$f2 = \Nino\Modules\CrmFiles\Folders::of( $erase, (string) $p2['project']['id'] );
$u1 = cfBody( $erase, 'crm-files/upload-folder', [ 'client' => (string) $e1['id'] ] )['folder']['id'];
$x1 = cfBody( $erase, 'crm-files/folder-add', [ 'client' => (string) $e1['id'], 'name' => 'More' ] )['folder']['id'];
$staffEraseFolder = \Nino\Modules\Files\Store::addFolder( $erase, 'staff', 'Staff' );
$staffEraseFile = cfFile( $erase, $staffEraseFolder['id'], 'Staff.txt', 'S', [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' );
$filesOne = [ cfFile( $erase, $f1, 'One.01.mp3', 'A1' ), cfFile( $erase, $f1, 'One.02.mp3', 'A2' ), cfFile( $erase, $u1, 'Up.wav', 'A3', [ 'kind' => 'member', 'id' => 'abababababab' ], true, 'audio/x-wav' ), cfFile( $erase, $x1, 'More.txt', 'A4', [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' ) ];
$fileTwo = cfFile( $erase, $f2, 'Two.01.mp3', 'B1' );
cfBody( $erase, 'crm-files/download', [ 'id' => (string) $p1['project']['id'], 'on' => true ] );
cfBody( $erase, 'crm-files/download', [ 'id' => (string) $p2['project']['id'], 'on' => true ] );

$preview = cfBody( $erase, 'crm-clients/delete-preview', [ 'id' => (string) $e1['id'] ] )['preview'] ?? [];
check( 'the preview of the deletion of a client counts its files - those of all its folders - and names no reason against it', ( $preview['counts']['files'] ?? -1 ) === 4 && ( $preview['deletable'] ?? false ) === true );
$deleted = cfPost( $erase, 'crm-clients/delete', [ 'id' => (string) $e1['id'], 'confirm' => $e1['number'] ] );
check( 'the deletion of a client deletes its folders - the project\'s, the upload folder and the others - with their files and their bytes, tells Files of every file, and takes both rows of the project; and the files and rows of another client and the folders of the site stay',
	$deleted[0] === 200 && ( $deleted[1]['counts']['files'] ?? -1 ) === 4 && cfClientFolders( $erase ) === [ $f2 ] && array_diff( array_column( $filesOne, 'id' ), $told ) === [] && count( $told ) === 4
	&& array_filter( array_column( $filesOne, 'id' ), static fn( string $id ): bool => is_file( (string) \Nino\Modules\Files\Store::bytes( $erase, $id, pathinfo( (string) $id, PATHINFO_EXTENSION ) ?: 'mp3' ) ) ) === [] && \Nino\Modules\Files::file( $erase, $fileTwo['id'] ) !== null && is_file( (string) \Nino\Modules\Files::path( $erase, $fileTwo['id'] ) ) === true
	&& \Nino\Modules\Files::file( $erase, $staffEraseFile['id'] ) !== null && cfRows( $erase, 'SELECT project FROM files_folders' ) === [ [ 'project' => (string) $p2['project']['id'] ] ] && count( cfRows( $erase, 'SELECT project FROM files_downloads' ) ) === 1 );
$bytesLeft = array_map( 'basename', glob( $eraseWhere. '/private/data/files/*.*' ) ?: [] );
check( 'no bytes of the files of the deleted client are left in the folder of Files: what is there is the other client\'s file and the file of the site', array_values( array_diff( $bytesLeft, [ $fileTwo['id']. '.mp3', $staffEraseFile['id']. '.txt' ] ) ) === [] );

// A step that runs when a client has the group again - an older backup was restored, the number was given anew - deletes nothing, and is done
$e3 = cfClient( $erase, [ 'name' => 'Erase Three' ] );
$f3 = \Nino\Modules\Files\Store::addFolder( $erase, cfGroup( $e3 ), 'Three' );
$done = [];
check( 'the step that deletes the folders of a group where a client has the group again deletes nothing and says it is done', \Nino\Modules\CrmFiles\Erase::finish( $erase, [ 'group' => cfGroup( $e3 ) ], $done ) === true && \Nino\Modules\Files\Store::folder( $erase, $f3['id'] ) !== null && ( $done['files'] ?? 0 ) === 0 );
check( 'a step that is asked with a group that is none - no shape of a group of a client, nothing - is not done and touches nothing', \Nino\Modules\CrmFiles\Erase::finish( $erase, [ 'group' => 'staff' ], $done ) === false && \Nino\Modules\CrmFiles\Erase::finish( $erase, [], $done ) === false && \Nino\Modules\CrmFiles\Erase::finish( $erase, [ 'group' => 'k-1' ], $done ) === false
	&& \Nino\Modules\Files::file( $erase, $staffEraseFile['id'] ) !== null );

// An index that cannot be read: a client is held, the deletion refuses, nothing is deleted
$eraseIndex = $eraseWhere. '/private/data/files.php';
$kept = (string) file_get_contents( $eraseIndex );
file_put_contents( $eraseIndex, '<?php return "broken";' );
unset( $erase['./files/store/parsed'] );
\Nino\Filesystem::getFileContent( $erase, '/data/files.php', null );
$held = cfPost( $erase, 'crm-clients/delete', [ 'id' => (string) $e2['id'], 'confirm' => $e2['number'] ] );
$heldPreview = cfBody( $erase, 'crm-clients/delete-preview', [ 'id' => (string) $e2['id'] ] )['preview'] ?? [];
check( 'a client is held back from the deletion while the index of Files cannot be read, the preview names the hold, and nothing of the client is deleted', $held[0] === 409 && $held[1]['code'] === 'crm_clients_delete_held' && array_column( (array) ( $heldPreview['held'] ?? $heldPreview['features'] ?? [] ), 'key' ) !== [] && \Nino\Modules\Crm\Clients::get( $erase, (int) $e2['id'] ) !== null && cfRows( $erase, 'SELECT * FROM files_folders' ) !== [] );
$wipeIndexWord = \Nino\Modules\Crm\Wipe::word( $erase );
$wipeBroken = cfPost( $erase, 'crm/wipe', [ 'confirm' => $wipeIndexWord ] );
check( 'the test phase with an index that cannot be read ends before anything is deleted, and says which step it was', $wipeBroken[0] !== 200 && \Nino\Modules\Crm\Clients::get( $erase, (int) $e2['id'] ) !== null && cfRows( $erase, 'SELECT * FROM files_folders' ) !== [] && str_contains( json_encode( $wipeBroken[1] ), 'files' ) === true );
$brokenWarnings = ninoWarnings();
check( 'the run that ended says so in one warning that names the package and the kind of the throwable and no path', count( $brokenWarnings ) === 1 && str_contains( $brokenWarnings[0], 'files' ) === true && str_contains( $brokenWarnings[0], 'RuntimeException' ) === true && str_contains( $brokenWarnings[0], '/' ) === false );
file_put_contents( $eraseIndex, $kept );
unset( $erase['./files/store/parsed'] );
\Nino\Filesystem::getFileContent( $erase, '/data/files.php', null );

// The test phase: every client goes, with its folders; the folders of the site stay; a folder that a group of a client that is not there has is nobody's business of the run
$ghost2 = \Nino\Modules\Files\Store::addFolder( $erase, 'k-9998', 'Ghost' );
$wiped = cfPost( $erase, 'crm/wipe', [ 'confirm' => $wipeIndexWord ] );
check( 'the test phase deletes the folders of every client with their files and the rows of both tables, counts the files, and leaves the folders of the site; a folder of a group of a number that no client had is not gathered and stays (the status names it)',
	$wiped[0] === 200 && ( $wiped[1]['files'] ?? -1 ) === 1 && array_values( array_diff( cfClientFolders( $erase ), [ $ghost2['id'] ] ) ) === [] && \Nino\Modules\Files\Store::folder( $erase, $ghost2['id'] ) !== null && \Nino\Modules\Files::file( $erase, $staffEraseFile['id'] ) !== null
	&& cfRows( $erase, 'SELECT * FROM files_folders' ) === [] && cfRows( $erase, 'SELECT * FROM files_downloads' ) === [] && \Nino\Modules\Files::file( $erase, $fileTwo['id'] ) === null && \Nino\Modules\CrmFiles\Status::groups( $erase )['count'] === 1 );

// A leftover that runs later - days after, after a restore - deletes only what is nobody's now
$e4 = cfClient( $erase, [ 'name' => 'Erase Four' ] );
$f4 = \Nino\Modules\Files\Store::addFolder( $erase, cfGroup( $e4 ), 'Four' );
$none = [];
check( 'a leftover of the test phase that finds a client with the group - the number was given anew - deletes nothing and is done; where nobody has it, it deletes the folders of the group, the ones that were made after the list was read too',
	\Nino\Modules\CrmFiles\Erase::leftover( $erase, $none, [ 'groups' => [ cfGroup( $e4 ) ] ] ) === true && \Nino\Modules\Files\Store::folder( $erase, $f4['id'] ) !== null
	&& \Nino\Modules\CrmFiles\Erase::leftover( $erase, $none, [ 'groups' => [ 'k-9998' ] ] ) === true && \Nino\Modules\Files\Store::folder( $erase, $ghost2['id'] ) === null
	&& \Nino\Modules\CrmFiles\Erase::leftover( $erase, $none, [ 'groups' => [ 'staff' ] ] ) === false && \Nino\Modules\CrmFiles\Erase::leftover( $erase, $none, [] ) === false && \Nino\Modules\Files::file( $erase, $staffEraseFile['id'] ) !== null );
$warned = ninoWarnings();
check( 'nothing of this said a thing to the log of PHP', $warned === [] );

if( $warned !== [] )
	fwrite( STDERR, mb_substr( json_encode( $warned ), 0, 1500 ). "\n" );

// --- The hooks the package hears, the setting that is its own, the switches of Files it shows -------------------------------

echo "The hooks, the setting and the switches\n";

// The hook '/crm-documents/released' is fired by crm-documents in the transaction of a release; here the suite fires it itself, to hold the listener apart from a release
check( 'the package listens to the release of a document only where crm-documents is on, and to nothing of the PDF files of a document: in the world without it the hook has no listener of the package', array_filter( \Nino\Callbacks::registered( $web, '/crm-documents/released' ), static fn( mixed $callback ): bool => is_array( $callback ) === true && str_contains( (string) $callback[0], 'CrmFiles' ) ) === [] );
check( 'the package registers the hook of Files that narrows what a member has, and no hook of the PDF of a document', in_array( [ \Nino\Modules\CrmFiles\Access::class, 'callbackAllowed' ], \Nino\Callbacks::registered( $web, '/files/allowed' ), true ) === true && array_filter( \Nino\Callbacks::registered( $web, '/pdf/template/uses' ), static fn( mixed $callback ): bool => is_array( $callback ) === true && str_contains( (string) $callback[0], 'CrmFiles' ) ) === [] );

[ $docsProject, $docsWhere ] = cfWorld( 'cf-docs', [ 'pdf', 'crm-documents' ] );
$docs = cfRequest( $docsWhere );
cfSignIn( $docs, 'admin@example.org' );
$dc = cfClient( $docs );
$dp = cfProject( $docs, (int) $dc['id'], 'Docs' );
$dpId = (string) $dp['project']['id'];
check( 'where crm-documents is on the package listens to the release of a document', in_array( [ \Nino\Modules\CrmFiles\Release::class, 'callbackReleased' ], \Nino\Callbacks::registered( $docs, '/crm-documents/released' ), true ) === true );
$told = [ 'document' => [ 'project' => $dpId ], 'download' => false, 'by' => 'owner@example.org', 'refusal' => null ];
\Nino\Callbacks::doCallbacks( $docs, '/crm-documents/released', $told );
check( 'a document released without the files opens none, and one with no project opens none', \Nino\Modules\CrmFiles\Release::on( $docs, $dpId ) === false && $told['refusal'] === null );
$told = [ 'document' => [ 'project' => '' ], 'download' => true, 'by' => 'owner@example.org', 'refusal' => null ];
\Nino\Callbacks::doCallbacks( $docs, '/crm-documents/released', $told );
$told2 = [ 'document' => 'not a document', 'download' => true, 'by' => 'owner@example.org', 'refusal' => null ];
\Nino\Callbacks::doCallbacks( $docs, '/crm-documents/released', $told2 );
check( '...nor does one that names no project or is no document', cfRows( $docs, 'SELECT * FROM files_downloads' ) === [] && $told['refusal'] === null && $told2['refusal'] === null );

$pdo = \Nino\Modules\Crm\Db::pdo( $docs );
$pdo->exec( 'BEGIN IMMEDIATE' );
$told = [ 'document' => [ 'project' => $dpId ], 'download' => true, 'by' => 'owner@example.org', 'refusal' => null ];
\Nino\Callbacks::doCallbacks( $docs, '/crm-documents/released', $told );
$joined = \Nino\Modules\CrmFiles\Release::on( $docs, $dpId ) === true;
$pdo->exec( 'ROLLBACK' );
check( 'a document that is released with the files opens the download of its project in the transaction of the release - it joins it, and a release that is taken back takes the opening with it',
	$joined === true && $told['refusal'] === null && \Nino\Modules\CrmFiles\Release::on( $docs, $dpId ) === false && cfRows( $docs, 'SELECT * FROM files_downloads' ) === [] && cfRows( $docs, 'SELECT * FROM logbook WHERE kind = \'download-released\'' ) === [] );
$told = [ 'document' => [ 'project' => $dpId ], 'download' => true, 'by' => 'owner@example.org', 'refusal' => null ];
\Nino\Callbacks::doCallbacks( $docs, '/crm-documents/released', $told );
$line = cfRows( $docs, 'SELECT * FROM logbook WHERE kind = \'download-released\'' );
check( 'the opening that stays is the project\'s download, with the account the document says and one line of the logbook', \Nino\Modules\CrmFiles\Release::on( $docs, $dpId ) === true && $told['refusal'] === null && cfRows( $docs, 'SELECT by FROM files_downloads' ) === [ [ 'by' => 'owner@example.org' ] ] && count( $line ) === 1 && $line[0]['kind'] === 'download-released' && $line[0]['project'] === $dpId );
$told = [ 'document' => [ 'project' => '99999' ], 'download' => true, 'by' => 'owner@example.org', 'refusal' => null ];
\Nino\Callbacks::doCallbacks( $docs, '/crm-documents/released', $told );
check( 'a project that is not there refuses the opening: the release of the document is told so, and nothing is written', is_array( $told['refusal'] ) === true && $told['refusal']['status'] === 409 && $told['refusal']['code'] === 'crm_files_release' && count( cfRows( $docs, 'SELECT * FROM files_downloads' ) ) === 1 );

// The setting that is the package's own
$settings = cfPost( $web, 'crm/settings-save', [ 'notify_files' => '1' ] );
check( 'the setting notify_files is 0 at first, is written 1 by the settings of the CRM, and a value that is none is refused and changes nothing', $settings[0] === 200 && \Nino\Modules\Crm\Settings::get( $web, 'notify_files' ) === '1' && cfAnswer( $web, 'crm/settings-save', [ 'notify_files' => '2' ] ) !== '200 -' && \Nino\Modules\Crm\Settings::get( $web, 'notify_files' ) === '1'
	&& cfBody( $web, 'crm-files/project', [ 'id' => $mixId ] )['notify'] === true );
cfBody( $web, 'crm/settings-save', [ 'notify_files' => '0' ] );
$switches = cfBody( $web, 'crm/notifications' );
$switches['switches'] = (array) ( $switches['switches'] ?? [] );
check( 'the switches of Files that the owner has - the mail about an upload and the mail to the group - are shown with the notifications of the CRM, and written through Files, which holds them', array_key_exists( 'files_owner', $switches['switches'] ?? [] ) && array_key_exists( 'files_members', $switches['switches'] ?? [] ) && $switches['switches']['files_members'] === '0' );
$saved = cfPost( $web, 'crm/notifications-save', [ 'files_members' => '1', 'files_owner' => '1' ] );
check( 'a switch that is saved is the setting of Files: the group is mailed by Files from then on, and the owner is mailed of uploads', $saved[0] === 200 && \Nino\Features::setting( $web, 'files', 'notifyMembers', false ) === true && \Nino\Features::setting( $web, 'files', 'notifyOwner', false ) === true );
cfBody( $web, 'crm/notifications-save', [ 'files_members' => '0', 'files_owner' => '0' ] );

check( 'the files of a client are shared with the host of the CRM, so that the owner plays them there', \Nino\Modules\Crm\Hosts::shared( $web, '/.files/'. $song['id'] ) === true && \Nino\Modules\Crm\Hosts::shared( $web, '/.crm/files/x' ) === false );
check( 'the kind of the logbook is the package\'s: entered under its key, and no other', \Nino\Modules\Crm\Logbook::kindOf( $web, 'crm-files', 'download-released' ) === true && \Nino\Modules\Crm\Logbook::kindOf( $web, 'crm-files', 'approved' ) === false );
$warned = ninoWarnings();
check( 'nothing of this said a thing to the log of PHP', $warned === [] );

if( $warned !== [] )
	fwrite( STDERR, mb_substr( json_encode( $warned ), 0, 1500 ). "\n" );

// --- The processes: what the deletion of a client does against a second process --------------------------------------------

echo "The deletion of a client against a second process\n";

$run = static function( string $tag, string $mode, array $args, array $env = [] ) use ( $features, $root, $signals ): array {

	$go = $signals. '/go-'. bin2hex( random_bytes( 5 ) ). '-'. $tag;
	$spawned = cfSpawn( __DIR__. '/crm-files-smoke.php', [ 'worker', $features, (string) $args['where'], $go ], $env + [ 'CF_MODE' => $mode, 'CF_INI' => '', 'NINO_ROOT' => $root, 'CF_ACTION' => (string) ( $args['action'] ?? '' ), 'CF_DATA' => json_encode( $args['data'] ?? [] ) ] );

	return [ 'go' => $go, 'spawned' => $spawned, 'pid' => (int) ( proc_get_status( $spawned[0] )['pid'] ?? 0 ) ];
};
$start = static function( array $one ): void { cfAwait( $one['go']. '-up' ); touch( $one['go']. '-go' ); };
$fresh = static function( string $name ) use ( &$cfRaceWorld ): array {

	[ $project, $where ] = cfWorld( $name );
	$world = cfRequest( $where );
	cfSignIn( $world, 'admin@example.org' );
	$client = cfClient( $world, [ 'name' => 'Race '. $name ] );
	$made = cfProject( $world, (int) $client['id'], 'Raced' );

	return [ $world, $where, $client, (string) $made['project']['id'], \Nino\Modules\CrmFiles\Folders::of( $world, (string) $made['project']['id'] ) ];
};
$groupFolders = static fn( array &$world, array $client ): array => array_keys( array_filter( cfIndex( $world )['folders'] ?? [], static fn( array $folder ): bool => $folder['group'] === cfGroup( $client ) ) );
$answerOf = static fn( array $one ): array => (array) json_decode( cfFinish( $one['spawned'] )[0], true );

// 1. The deletion is in its transaction - the rows of the client are deleted, the client row is next - when another process makes the folder of a project of that client: it makes the folder, and cannot write its row until the deletion has committed
[ $w1, $where1, $c1, $p1id, $f1 ] = $fresh( 'cf-race-1' );
$p1b = cfProject( $w1, (int) $c1['id'], 'Second', false );
$D = $run( 'D', 'delete-hold', [ 'where' => $where1, 'action' => 'crm-clients/delete', 'data' => [ 'id' => (string) $c1['id'], 'confirm' => $c1['number'] ] ] );
$start( $D );
cfAwait( $D['go']. '-held' );
$W = $run( 'W', 'plain', [ 'where' => $where1, 'action' => 'crm-files/folder-make', 'data' => [ 'id' => (string) $p1b['project']['id'] ] ] );
$start( $W );

// The folder of the second project is made in the index, then the process waits for the lock of the database
for( $waited = 0; $waited < 20000 && count( $groupFolders( $w1, $c1 ) ) < 2; $waited++ ) {
	usleep( 1000 );
	unset( $w1['./files/store/parsed'] );
	\Nino\Filesystem::getFileContent( $w1, '/data/files.php', null );
}

$folderMade = count( $groupFolders( $w1, $c1 ) ) === 2;
cfAwaitIdle( $W['pid'] );
touch( $D['go']. '-release' );
$deleterAnswer = $answerOf( $D );
$writerAnswer = $answerOf( $W );
unset( $w1['./files/store/parsed'] );
check( 'a folder that is made while the client is being deleted - the folder is in Files, the row waits for the lock - is no folder of anybody once the deletion is through: the row finds no client, the maker deletes the folder, the answer says the client is gone, and nothing is left of the client in Files or in the tables',
	$folderMade === true && $deleterAnswer['answer'] === '200 -' && in_array( $writerAnswer['answer'], [ '404 crm_files_client', '404 crm_files_project' ], true ) === true && $groupFolders( $w1, $c1 ) === [] && cfRows( $w1, 'SELECT * FROM files_folders' ) === [] && $writerAnswer['warnings'] === [] && $deleterAnswer['warnings'] === [] );

// 2. The other order: the row is written and the process holds the write lock while it is - the deletion waits for it, and takes the row and the folder with the client
[ $w2, $where2, $c2, $p2id ] = $fresh( 'cf-race-2' );
$p2b = cfProject( $w2, (int) $c2['id'], 'Second', false );
$W = $run( 'W', 'insert-hold', [ 'where' => $where2, 'action' => 'crm-files/folder-make', 'data' => [ 'id' => (string) $p2b['project']['id'] ] ], [ 'CF_TABLE' => 'files_folders' ] );
$start( $W );
cfAwait( $W['go']. '-held' );
$D = $run( 'D', 'plain', [ 'where' => $where2, 'action' => 'crm-clients/delete', 'data' => [ 'id' => (string) $c2['id'], 'confirm' => $c2['number'] ] ] );
$start( $D );
cfAwaitIdle( $D['pid'] );
touch( $W['go']. '-release' );
$writerAnswer = $answerOf( $W );
$deleterAnswer = $answerOf( $D );
unset( $w2['./files/store/parsed'] );
check( 'a folder whose row is written before the deletion of the client commits goes with the client: the maker was answered that it is made - its answer is true of the order it had -, and the deletion deletes the row and the folders of the group, and nothing is left',
	$writerAnswer['answer'] === '200 -' && $writerAnswer['body']['made'] === true && $deleterAnswer['answer'] === '200 -' && $groupFolders( $w2, $c2 ) === [] && cfRows( $w2, 'SELECT * FROM files_folders' ) === [] && \Nino\Modules\Crm\Clients::get( $w2, (int) $c2['id'] ) === null );

// 3. The download of a project is opened while the client is being deleted: the row names the client and the table restricts it
[ $w3, $where3, $c3, $p3id ] = $fresh( 'cf-race-3' );
$D = $run( 'D', 'delete-hold', [ 'where' => $where3, 'action' => 'crm-clients/delete', 'data' => [ 'id' => (string) $c3['id'], 'confirm' => $c3['number'] ] ] );
$start( $D );
cfAwait( $D['go']. '-held' );
$W = $run( 'W', 'plain', [ 'where' => $where3, 'action' => 'crm-files/download', 'data' => [ 'id' => $p3id, 'on' => true ] ] );
$start( $W );
cfAwaitIdle( $W['pid'] );
touch( $D['go']. '-release' );
$deleterAnswer = $answerOf( $D );
$writerAnswer = $answerOf( $W );
check( 'a download that is opened while the client is deleted is refused as for a project that is not there once the deletion has committed, and no row is left that names the client', $deleterAnswer['answer'] === '200 -' && $writerAnswer['answer'] === '404 crm_files_project' && cfRows( $w3, 'SELECT * FROM files_downloads' ) === [] );

[ $w4, $where4, $c4, $p4id ] = $fresh( 'cf-race-4' );
$W = $run( 'W', 'insert-hold', [ 'where' => $where4, 'action' => 'crm-files/download', 'data' => [ 'id' => $p4id, 'on' => true ] ], [ 'CF_TABLE' => 'files_downloads' ] );
$start( $W );
cfAwait( $W['go']. '-held' );
$D = $run( 'D', 'plain', [ 'where' => $where4, 'action' => 'crm-clients/delete', 'data' => [ 'id' => (string) $c4['id'], 'confirm' => $c4['number'] ] ] );
$start( $D );
cfAwaitIdle( $D['pid'] );
touch( $W['go']. '-release' );
$writerAnswer = $answerOf( $W );
$deleterAnswer = $answerOf( $D );
check( 'a download whose row is in when the deletion of the client begins is deleted with the client: the owner was told it was opened, and it is gone with the client - one order, and the answer is true of it', $writerAnswer['answer'] === '200 -' && $deleterAnswer['answer'] === '200 -' && cfRows( $w4, 'SELECT * FROM files_downloads' ) === [] && cfRows( $w4, 'SELECT * FROM files_folders' ) === [] );

// 4. The test phase is in its transaction while the folder of a project is made
[ $w5, $where5, $c5, $p5id ] = $fresh( 'cf-race-5' );
$p5b = cfProject( $w5, (int) $c5['id'], 'Second', false );
$D = $run( 'D', 'wipe-hold', [ 'where' => $where5, 'action' => 'crm/wipe', 'data' => [ 'confirm' => \Nino\Modules\Crm\Wipe::word( $w5 ) ] ] );
$start( $D );
cfAwait( $D['go']. '-held' );
$W = $run( 'W', 'plain', [ 'where' => $where5, 'action' => 'crm-files/folder-make', 'data' => [ 'id' => (string) $p5b['project']['id'] ] ] );
$start( $W );

for( $waited = 0; $waited < 20000 && count( $groupFolders( $w5, $c5 ) ) < 2; $waited++ ) {
	usleep( 1000 );
	unset( $w5['./files/store/parsed'] );
	\Nino\Filesystem::getFileContent( $w5, '/data/files.php', null );
}

cfAwaitIdle( $W['pid'] );
touch( $D['go']. '-release' );
$deleterAnswer = $answerOf( $D );
$writerAnswer = $answerOf( $W );
unset( $w5['./files/store/parsed'] );
check( 'a folder that is made while the test phase runs is no folder of any client after it: the test phase deletes the folders of the clients, the maker finds no client and deletes its own', $deleterAnswer['answer'] === '200 -' && in_array( $writerAnswer['answer'], [ '404 crm_files_client', '404 crm_files_project' ], true ) === true && cfClientFolders( $w5 ) === [] && cfRows( $w5, 'SELECT * FROM files_folders' ) === [] );

// 5. The steps that make a folder that has no row, one at a time, with the deletion of the client between them
[ $w6, $where6, $c6 ] = $fresh( 'cf-race-6' );
$client6 = \Nino\Modules\Crm\Clients::get( $w6, (int) $c6['id'] );
$made6 = \Nino\Modules\Files\Store::addFolder( $w6, cfGroup( $c6 ), 'Between' );
cfBody( $w6, 'crm-clients/delete', [ 'id' => (string) $c6['id'], 'confirm' => $c6['number'] ] );
$more6 = \Nino\Modules\Files\Store::addFolder( $w6, cfGroup( $c6 ), 'After' );
$settled = \Nino\Modules\CrmFiles\Folders::settle( $w6, (int) $c6['id'], cfGroup( $c6 ), $more6 );
check( 'a folder that was made for a client after its deletion is through is deleted by the step that asks whether the client is still there, and the answer says the client is gone; the folder made before the deletion went with the client', $settled === 'client' && $groupFolders( $w6, $c6 ) === [] && \Nino\Modules\Files\Store::folder( $w6, $made6['id'] ) === null );
[ $w7, $where7, $c7, $p7id ] = $fresh( 'cf-race-7' );
$p7b = cfProject( $w7, (int) $c7['id'], 'Second', false );
$between = \Nino\Modules\Files\Store::addFolder( $w7, cfGroup( $c7 ), 'Between' );
cfBody( $w7, 'crm-clients/delete', [ 'id' => (string) $c7['id'], 'confirm' => $c7['number'] ] );
$late = \Nino\Modules\Files\Store::addFolder( $w7, cfGroup( $c7 ), 'Late' );
$attached = \Nino\Modules\CrmFiles\Folders::attach( $w7, (string) $p7b['project']['id'], (int) $c7['id'], $late['id'], 'x' );
check( 'the row of a folder that is made after the client was deleted is refused, the answer says that the client is gone, and the folder is deleted by the call that refused it: the group has no client, nobody can have put a file into the folder and nobody else would delete it', $attached === 'client' && \Nino\Modules\Files\Store::folder( $w7, $late['id'] ) === null && cfRows( $w7, 'SELECT * FROM files_folders' ) === [] );

// A project that is removed between the first reading of it and the row: the row and the folder go
[ $w8, $where8, $c8, $p8id ] = $fresh( 'cf-race-8' );
$p8b = cfProject( $w8, (int) $c8['id'], 'Second', false );
$between8 = \Nino\Modules\Files\Store::addFolder( $w8, cfGroup( $c8 ), 'Between' );
\Nino\Elements::deleteElement( $w8, \Nino\Modules\Crm\Projects::TYPE. '/'. $p8b['project']['id'], '*' );
\Nino\Modules\Crm\Projects::forget( $w8 );
$attached8 = \Nino\Modules\CrmFiles\Folders::attach( $w8, (string) $p8b['project']['id'], (int) $c8['id'], $between8['id'], 'x' );
check( 'where the project was removed meanwhile no row is written, and the folder that was made for it is deleted: it is empty, and Files looks and deletes in one step', $attached8 === 'unknown' && \Nino\Modules\Files\Store::folder( $w8, $between8['id'] ) === null && \Nino\Modules\CrmFiles\Folders::row( $w8, (string) $p8b['project']['id'] ) === null );

// The removal of a project, told: both rows go and the folder stays
$p8c = cfProject( $w8, (int) $c8['id'], 'Third' );
$p8cFolder = \Nino\Modules\CrmFiles\Folders::of( $w8, (string) $p8c['project']['id'] );
cfBody( $w8, 'crm-files/download', [ 'id' => (string) $p8c['project']['id'], 'on' => true ] );
$removedTold = [ 'project' => (string) $p8c['project']['id'] ];
\Nino\Callbacks::doCallbacks( $w8, '/crm/project/removed', $removedTold );
$p8d = cfProject( $w8, (int) $c8['id'], 'Fourth' );
$p8dFolder = \Nino\Modules\CrmFiles\Folders::of( $w8, (string) $p8d['project']['id'] );
$p8dFile = cfFile( $w8, $p8dFolder, 'Kept.01.mp3', 'KEPT' );
$removedTold8d = [ 'project' => (string) $p8d['project']['id'] ];
\Nino\Callbacks::doCallbacks( $w8, '/crm/project/removed', $removedTold8d );
check( 'a project that is removed takes its two rows with it and its folder where the folder is empty, and leaves the folder where it has files - the files of a client are the client\'s, and the owner decides about them', cfRows( $w8, 'SELECT * FROM files_folders WHERE project = :p', [ 'p' => (string) $p8c['project']['id'] ] ) === [] && cfRows( $w8, 'SELECT * FROM files_downloads WHERE project = :p', [ 'p' => (string) $p8c['project']['id'] ] ) === []
	&& \Nino\Modules\Files\Store::folder( $w8, $p8cFolder ) === null && \Nino\Modules\Files\Store::folder( $w8, $p8dFolder ) !== null && \Nino\Modules\Files::file( $w8, $p8dFile['id'] ) !== null && cfRows( $w8, 'SELECT * FROM files_folders WHERE project = :p', [ 'p' => (string) $p8d['project']['id'] ] ) === [] );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

// --- The ZIPs in a process of their own: nothing left behind, the memory flat for a large file ---------------------------------

echo "The ZIPs of a request in a process of their own\n";

[ $zw, $zwhere, $zc, $zpid, $zfolder ] = $fresh( 'cf-zip' );
$smallOne = cfFile( $zw, $zfolder, 'Small.mp3', str_repeat( 'S', 5000 ) );
$smallTwo = cfFile( $zw, $zfolder, 'Small.02.mp3', str_repeat( 'T', 5000 ) );
$zipDir = $zwhere. '/private/data/crm-zip';
$Z = $run( 'Z', 'zip', [ 'where' => $zwhere, 'action' => '/crm/files.zip?ids='. $smallOne['id']. ','. $smallTwo['id'] ] );
$start( $Z );
$zipped = $answerOf( $Z );
check( 'a ZIP is a file that lies in the folder of the ZIPs while the request is answered, whole, and is gone when the process that answered it ends: nothing of it is left, not the ZIP and not what libzip makes beside it, and the process said nothing in its log',
	$zipped['status'] === 200 && $zipped['there'] === true && $zipped['size'] > 10000 && str_starts_with( $zipped['file'], $zipDir. '/files-' ) === true && is_file( $zipped['file'] ) === false && ( glob( $zipDir. '/*' ) ?: [] ) === [] && $zipped['warnings'] === [] );

// A large file: a sparse file of 100 MB is packed by a process that may use 24 MB, and the answer is the ZIP of it - the memory does not follow the size
$bigId = bin2hex( random_bytes( 6 ) );
$bigPath = (string) \Nino\Modules\Files\Store::bytes( $zw, $bigId, 'zip' );
$bigHandle = fopen( $bigPath, 'wb' );
ftruncate( $bigHandle, 100 * 1048576 );
fclose( $bigHandle );
\Nino\Modules\Files\Store::addFile( $zw, $bigId, [ 'folder' => $zfolder, 'name' => 'Big.zip', 'ext' => 'zip', 'size' => 100 * 1048576, 'mime' => 'application/zip', 'sha256' => str_repeat( '0', 64 ), 'by' => [ 'kind' => 'owner', 'id' => '' ], 'visible' => true, 'final' => false, 'created' => gmdate( 'Y-m-d\TH:i:s\Z' ) ], 0 );
$ZB = $run( 'ZB', 'zip', [ 'where' => $zwhere, 'action' => '/crm/files.zip?ids='. $bigId ], [ 'CF_INI' => 'memory_limit=24M' ] );
$start( $ZB );
$bigZipped = $answerOf( $ZB );
check( 'the ZIP of a file of 100 MB is made by a process that may use 24 MB, which is no more than it uses for a small one: stored, read by libzip piece by piece, never held - and the file is gone with the process, and the process said nothing in its log',
	$bigZipped['status'] === 200 && $bigZipped['there'] === true && $bigZipped['size'] > 100 * 1048576 && $bigZipped['peak'] < 24 * 1048576 && $bigZipped['peak'] <= $zipped['peak'] + 16 * 1048576 && is_file( $bigZipped['file'] ) === false && ( glob( $zipDir. '/*' ) ?: [] ) === [] && $bigZipped['warnings'] === [] );
fwrite( STDERR, 'ZIP MEMORY small '. round( $zipped['peak'] / 1048576, 1 ). ' MB, 100 MB file '. round( $bigZipped['peak'] / 1048576, 1 ). " MB\n" );
\Nino\Modules\Files\Store::deleteFile( $zw, $bigId );

// A ZIP that cannot be written for want of room: the disk says so while the file is made
\Nino\Backup::$diskFree = 0;
$noRoom = cfGet( $zw, '/crm/files.zip?ids='. $smallOne['id'] );
\Nino\Backup::$diskFree = null;
check( 'a disk that has no room is the 507 with no file of a ZIP made', $noRoom[0] === 507 && ( glob( $zipDir. '/*' ) ?: [] ) === [] );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

// --- The race: many rounds of the owner's actions against the deletion of the same client -------------------------------------

echo "The race of the actions of the owner against the deletion of a client\n";

$rounds = ninoRounds( 20, 200 );
[ $rw, $rwhere ] = cfWorld( 'cf-loop' );
$race = cfRequest( $rwhere );
cfSignIn( $race, 'admin@example.org' );
$plan = $signals. '/plan-'. bin2hex( random_bytes( 5 ) );
$A = $run( 'A', 'loop', [ 'where' => $rwhere ], [ 'CF_PART' => 'folders', 'CF_PLAN' => $plan ] );
$B = $run( 'B', 'loop', [ 'where' => $rwhere ], [ 'CF_PART' => 'files', 'CF_PLAN' => $plan ] );
$start( $A );
$start( $B );
$broken = [];
$deletedAnswers = [];

for( $round = 1; $round <= $rounds; $round++ ) {

	$rc = cfClient( $race, [ 'name' => 'Raced '. $round ] );
	$rp = cfProject( $race, (int) $rc['id'], 'Main' );
	$rq = cfProject( $race, (int) $rc['id'], 'Other', false );
	$rfolder = \Nino\Modules\CrmFiles\Folders::of( $race, (string) $rp['project']['id'] );
	$rother = \Nino\Modules\Files\Store::addFolder( $race, cfGroup( $rc ), 'Elsewhere' )['id'];
	$rfile = cfFile( $race, $rfolder, 'Main.01.mp3', 'RACE' );
	file_put_contents( $plan. '-tmp', json_encode( [ 'client' => $rc['id'], 'project' => (string) $rq['project']['id'], 'project2' => (string) $rp['project']['id'], 'folder' => $rfolder, 'file' => $rfile['id'], 'other' => $rother, 'spread' => 25000 ] ) );
	rename( $plan. '-tmp', $plan. '-round-'. $round );
	usleep( random_int( 0, 25000 ) );
	$gone = cfPost( $race, 'crm-clients/delete', [ 'id' => (string) $rc['id'], 'confirm' => $rc['number'] ] );
	$deletedAnswers[$gone[0]] = ( $deletedAnswers[$gone[0]] ?? 0 ) + 1;
	cfAwait( $A['go']. '-done-folders-'. $round );
	cfAwait( $B['go']. '-done-files-'. $round );
	unset( $race['./files/store/parsed'] );

	// Wherever the actions came in the order of the deletion, once both are through nothing of the client is left - no folder of its group, no row of either table, no client
	$why = [ $gone[0] !== 200 ? 'delete '. cfCode( $gone ) : '', array_keys( array_filter( cfIndex( $race )['folders'] ?? [], static fn( array $folder ): bool => $folder['group'] === cfGroup( $rc ) ) ) !== [] ? 'folders' : '',
		cfRows( $race, 'SELECT * FROM files_folders WHERE client_id = :c', [ 'c' => (int) $rc['id'] ] ) !== [] ? 'rows folders' : '', cfRows( $race, 'SELECT * FROM files_downloads WHERE client_id = :c', [ 'c' => (int) $rc['id'] ] ) !== [] ? 'rows downloads' : '',
		\Nino\Modules\Crm\Clients::get( $race, (int) $rc['id'] ) !== null ? 'client' : '' ];

	if( array_filter( $why ) !== [] )
		$broken[] = $round. ': '. implode( ', ', array_filter( $why ) );
}

touch( $plan. '-stop' );
$counts = [];
$racedParts = 0;

foreach( [ $A, $B ] as $one ) {

	$said = $answerOf( $one );
	$counts[] = $said['counts'] ?? [];
	// The one thing a process says of the race is Files' own: the part of an upload whose last chunk is being read goes with the folders (Files::dropParts()), and Files hashes it without asking whether it is still there
	$said['warnings'] = array_values( array_filter( (array) ( $said['warnings'] ?? [] ), static function( string $line ) use ( &$racedParts ): bool {

		if( preg_match( '~^hash_file\(.*/\.upload/[0-9a-f]+\.part\): Failed to open stream: No such file or directory$~D', $line ) === 1 ) {
			$racedParts++;

			return false;
		}

		return true;
	} ) );
	$broken = array_merge( $broken, $said['warnings'] === [] ? [] : [ 'warnings '. mb_substr( json_encode( $said['warnings'] ), 0, 300 ) ] );
}

$bytes = array_map( static fn( string $path ): string => basename( $path, '.'. pathinfo( $path, PATHINFO_EXTENSION ) ), glob( $rwhere. '/private/data/files/*.*' ) ?: [] );
$entries = array_keys( cfIndex( $race )['files'] ?? [] );
if( $broken !== [] )
	fwrite( STDERR, 'BROKEN '. json_encode( array_slice( $broken, 0, 10 ) ). "\n" );

check( $rounds. ' rounds of the actions that make a folder, a row, a file or a download against the deletion of the client they are for: after each, nothing of the client is left in Files or in the tables, and the deletion itself was answered 200', $broken === [] && $deletedAnswers === [ 200 => $rounds ] );
check( 'and no bytes are left in the folder of Files that no entry names: what an upload made while its folder was deleted is gone with it', array_values( array_diff( $bytes, $entries ) ) === [] );
$merged = [];

foreach( $counts as $each )
	foreach( $each as $answer => $n )
		$merged[$answer] = ( $merged[$answer] ?? 0 ) + $n;

ksort( $merged );
fwrite( STDERR, 'RACE ROUNDS '. $rounds. ' ANSWERS '. json_encode( $merged ). ' PARTS TAKEN WHILE READ '. $racedParts. "\n" );
check( 'the rounds met both orders: some of the actions were answered before the deletion and some after it', count( array_filter( array_keys( $merged ), static fn( string $answer ): bool => str_starts_with( $answer, '200' ) ) ) >= 1 && count( array_filter( array_keys( $merged ), static fn( string $answer ): bool => str_starts_with( $answer, '404' ) || str_starts_with( $answer, '409' ) ) ) >= 1 );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

// --- What was left out above: the rest of the pins ------------------------------------------------------------------------------

echo "The rest\n";

// The project is read from the disk inside the transaction of the write - the element cache of this request still has the project that another request removed (each state of app data has a cache of its own, as a second process has)
[ $rw2, $rwhere2, $rc2, $rpid2 ] = $fresh( 'cf-rest-1' );
$rother2 = cfRequest( $rwhere2 );
cfSignIn( $rother2, 'admin@example.org' );
\Nino\Modules\Crm\Projects::get( $rw2, $rpid2 );
$rdeleted2 = cfPost( $rother2, 'elements/delete', [ 'type' => 'crm-projects', 'uri' => $rpid2, 'locale' => 'de_DE' ] );
$rstale2 = \Nino\Modules\Crm\Projects::get( $rw2, $rpid2 ) !== null;
$wrote = \Nino\Modules\CrmFiles\Release::write( $rw2, $rpid2, true, 'x@example.org' );
check( 'a download that is opened for a project that was removed since this request read it is refused as unknown, and no row is written for it: the request still has the project as it read it, and Projects::exists() reads the disk inside the transaction', cfCode( $rdeleted2 ) === '200 -' && $rstale2 === true && $wrote === 'unknown' && cfRows( $rw2, 'SELECT * FROM files_downloads' ) === [] );

// The client is deleted between the look at it and the row (a trigger of this connection does the deletion inside the transaction, before the insert): the table refuses the row, and the answer says the client is gone
foreach( [ 'files_downloads', 'files_folders' ] as $rtable ) {

	[ $rwc, $rwherec, $rcc ] = $fresh( 'cf-rest-1c-'. $rtable );
	$rcproject = cfProject( $rwc, (int) $rcc['id'], 'Spare', false );
	$rcid = (string) $rcproject['project']['id'];
	\Nino\Modules\Crm\Db::exec( $rwc, 'DELETE FROM files_folders' );
	\Nino\Modules\Crm\Db::exec( $rwc, 'CREATE TEMP TRIGGER cf_gone BEFORE INSERT ON '. $rtable. ' BEGIN DELETE FROM clients WHERE id = NEW.client_id; END' );

	try {

		if( $rtable === 'files_downloads' )
			$rcanswer = \Nino\Modules\CrmFiles\Release::write( $rwc, $rcid, true, 'x@example.org' );
		else {
			$rcmade = \Nino\Modules\Files\Store::addFolder( $rwc, cfGroup( $rcc ), 'Orphan' );
			$rcanswer = \Nino\Modules\CrmFiles\Folders::attach( $rwc, $rcid, (int) $rcc['id'], $rcmade['id'], 'x' );
		}
	}
	catch( \Throwable $e ) {
		$rcanswer = 'threw '. $e->getMessage();
	}

	check( 'the row that is written for a client that is deleted meanwhile is refused by the table of '. $rtable. ', the answer says that the client is gone, and nothing of the row or of the folder is left',
		$rcanswer === 'client' && cfRows( $rwc, 'SELECT * FROM '. $rtable ) === [] && ( $rtable === 'files_downloads' || ( isset( $rcmade['id'] ) === true && \Nino\Modules\Files\Store::folder( $rwc, $rcmade['id'] ) === null ) ) );
}

// Several projects that name one folder: the strictest holds
[ $rw3, $rwhere3, $rc3, $rpid3, $rfolder3 ] = $fresh( 'cf-rest-2' );
$rp3b = cfProject( $rw3, (int) $rc3['id'], 'Twin', false );
$rid3b = (string) $rp3b['project']['id'];
\Nino\Modules\Crm\Db::exec( $rw3, 'INSERT INTO files_folders ( project, client_id, folder, since, by ) VALUES ( :p, :c, :f, :s, \'\' )', [ 'p' => $rid3b, 'c' => (int) $rc3['id'], 'f' => $rfolder3, 's' => '2026-01-01T00:00:00Z' ] );
cfBody( $rw3, 'crm-files/download', [ 'id' => $rpid3, 'on' => true ] );
check( 'two projects that name one folder: the files are open for the client only where the download of both is open, whichever is asked about', \Nino\Modules\CrmFiles\Release::onFolder( $rw3, $rfolder3 ) === false && count( \Nino\Modules\CrmFiles\Folders::projectsOf( $rw3, $rfolder3 ) ) === 2
	&& \Nino\Modules\CrmFiles\Release::onFolder( $rw3, 'ffffffffffff' ) === null );
cfBody( $rw3, 'crm-files/download', [ 'id' => $rid3b, 'on' => true ] );
check( '...and open when both are', \Nino\Modules\CrmFiles\Release::onFolder( $rw3, $rfolder3 ) === true );

// An older backup that has no row for a folder that is there: the folder is a folder of the client, deleted by nobody
[ $rw4, $rwhere4, $rc4, $rpid4, $rfolder4 ] = $fresh( 'cf-rest-3' );
$kept4 = cfFile( $rw4, $rfolder4, 'Kept.01.mp3', 'KEPT' );
\Nino\Modules\Crm\Db::exec( $rw4, 'DELETE FROM files_folders' );
$tree4 = cfBody( $rw4, 'crm-files/tree', [ 'client' => (string) $rc4['id'] ] );
$fix4 = \Nino\Modules\CrmFiles\Status::fixFolders( $rw4 );
check( 'a folder that no row names - the database of an older backup was restored, the index of Files is of today - is a folder of its client all the same: it is listed, it is not the project\'s, and neither the status nor its fix nor anything else deletes it',
	array_column( $tree4['folders'], 'kind' ) === [ 'project', 'folder' ] && $tree4['folders'][0]['folder'] === '' && \Nino\Modules\Files\Store::folder( $rw4, $rfolder4 ) !== null && $fix4 === true && \Nino\Modules\Files::file( $rw4, $kept4['id'] ) !== null && \Nino\Modules\CrmFiles\Folders::of( $rw4, $rpid4 ) === '' );
check( 'the package keeps nothing below /data that belongs to a row, so it asks for no restore of its own: nothing of it is in the manifest\'s data, and it listens to no restore', \Nino\Features::get( $rw4, 'crm-files' )['data'] === [] && array_filter( \Nino\Callbacks::registered( $rw4, '/nino/admin/restore' ), static fn( mixed $callback ): bool => is_array( $callback ) === true && str_contains( (string) $callback[0], 'CrmFiles' ) ) === []
	&& array_filter( \Nino\Callbacks::registered( $rw4, '/nino/admin/backup' ), static fn( mixed $callback ): bool => is_array( $callback ) === true && str_contains( (string) $callback[0], 'CrmFiles' ) ) === [] );

// What comes after the deletion of a client: nothing makes a folder or a file for it
[ $rw5, $rwhere5, $rc5, $rpid5, $rfolder5 ] = $fresh( 'cf-rest-4' );
$rp5b = cfProject( $rw5, (int) $rc5['id'], 'Other', false );
$rfile5 = cfFile( $rw5, $rfolder5, 'Gone.01.mp3', 'G' );
$rother5 = \Nino\Modules\Files\Store::addFolder( $rw5, cfGroup( $rc5 ), 'Elsewhere' )['id'];
cfBody( $rw5, 'crm-clients/delete', [ 'id' => (string) $rc5['id'], 'confirm' => $rc5['number'] ] );
$after = [ 'upload' => cfUpload( $rw5, $rfolder5, 'After.txt', 'AFTER' )[0][0], 'move' => cfAnswer( $rw5, 'crm-files/move', [ 'id' => $rfile5['id'], 'folder' => $rother5 ] ), 'change' => cfAnswer( $rw5, 'crm-files/change', [ 'id' => $rfile5['id'], 'visible' => false ] ),
	'folder-add' => cfAnswer( $rw5, 'crm-files/folder-add', [ 'client' => (string) $rc5['id'], 'name' => 'After' ] ), 'make' => cfAnswer( $rw5, 'crm-files/folder-make', [ 'id' => (string) $rp5b['project']['id'] ] ), 'download' => cfAnswer( $rw5, 'crm-files/download', [ 'id' => (string) $rp5b['project']['id'], 'on' => true ] ),
	'upload-folder' => cfAnswer( $rw5, 'crm-files/upload-folder', [ 'client' => (string) $rc5['id'] ] ) ];
unset( $rw5['./files/store/parsed'] );
check( 'after the deletion of a client nothing makes a folder, a file, a row or a download for it: every action that names it is answered as for something that is not there, and what is in Files and in the tables is what the deletion left - nothing',
	$after === [ 'upload' => 404, 'move' => '404 crm_files_unknown', 'change' => '404 crm_files_unknown', 'folder-add' => '404 crm_files_client', 'make' => '404 crm_files_project', 'download' => '404 crm_files_project', 'upload-folder' => '404 crm_files_client' ]
	&& cfClientFolders( $rw5 ) === [] && cfRows( $rw5, 'SELECT * FROM files_folders' ) === [] && cfRows( $rw5, 'SELECT * FROM files_downloads' ) === [] );

// An upload that is under way while the deletion of the client is in its transaction: it is done before the folders go, and goes with them
[ $rw6, $rwhere6, $rc6, $rpid6, $rfolder6 ] = $fresh( 'cf-rest-5' );
$D = $run( 'D', 'delete-hold', [ 'where' => $rwhere6, 'action' => 'crm-clients/delete', 'data' => [ 'id' => (string) $rc6['id'], 'confirm' => $rc6['number'] ] ] );
$start( $D );
cfAwait( $D['go']. '-held' );
$sent = cfUpload( $rw6, $rfolder6, 'During.txt', 'DURING-BYTES' );
$landed = array_values( array_filter( \Nino\Modules\Files::files( $rw6, $rfolder6 ), static fn( array $file ): bool => $file['name'] === 'During.txt' ) );
touch( $D['go']. '-release' );
$deleterAnswer = $answerOf( $D );
unset( $rw6['./files/store/parsed'] );
check( 'a file that is uploaded while the deletion of its client is in its transaction is uploaded - Files does not use the database - and goes with the folders after the commit, with its bytes', $sent[0][0] === 200 && count( $landed ) === 1 && $deleterAnswer['answer'] === '200 -' && cfClientFolders( $rw6 ) === [] && \Nino\Modules\Files::file( $rw6, $landed[0]['id'] ) === null
	&& is_file( $rwhere6. '/private/data/files/'. $landed[0]['id']. '.txt' ) === false );

// A file that is large is not read for the editor
[ $rw7, $rwhere7, $rc7, $rpid7, $rfolder7 ] = $fresh( 'cf-rest-6' );
$staffFolder7 = \Nino\Modules\Files\Store::addFolder( $rw7, 'staff', 'Staff' )['id'];
$staffId7 = cfFile( $rw7, $staffFolder7, 'Staff.txt', 'S', [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' )['id'];
$bigText = cfFile( $rw7, $rfolder7, 'Big.txt', str_repeat( 'A', 3 * 1048576 ), [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' );
$before = memory_get_peak_usage( true );
$bigRead = cfBody( $rw7, 'crm-files/read', [ 'id' => $bigText['id'] ] );
check( 'a text file of 3 MB is no file for the editor: it is said to be too large, no byte of it is read, and the answer is as small as for a small file', $bigRead['editable'] === false && $bigRead['reason'] === 'big' && $bigRead['text'] === '' && memory_get_peak_usage( true ) - $before < 2 * 1048576 && cfAnswer( $rw7, 'crm-files/write', [ 'id' => $bigText['id'], 'text' => 'x', 'sha' => $bigRead['sha'] ] ) === '409 crm_files_readonly' );

// A row that names the folder of another client's group is no mapping, whoever wrote it: the folder is not the project's, and the project has none
[ $rw8, $rwhere8, $rc8, $rpid8, $rfolder8 ] = $fresh( 'cf-rest-7' );
$rc8b = cfClient( $rw8, [ 'name' => 'Stranger' ] );
$rp8b = cfProject( $rw8, (int) $rc8b['id'], 'Strange', false );
\Nino\Modules\Crm\Db::exec( $rw8, 'INSERT INTO files_folders ( project, client_id, folder, since, by ) VALUES ( :p, :c, :f, :s, \'\' )', [ 'p' => (string) $rp8b['project']['id'], 'c' => (int) $rc8b['id'], 'f' => $rfolder8, 's' => '2026-01-01T00:00:00Z' ] );
check( 'a row that names a folder of the group of another client is no mapping: the project has no folder, the folder is not its own, and the status says there is a row that is none', \Nino\Modules\CrmFiles\Folders::of( $rw8, (string) $rp8b['project']['id'] ) === '' && array_column( \Nino\Modules\CrmFiles\Folders::projectsOf( $rw8, $rfolder8 ), 'id' ) === [ $rpid8 ] && \Nino\Modules\CrmFiles\Status::folders( $rw8 )['count'] === 1 );

// A file or a folder that is nobody's and one that is no client's are answered alike, to the byte: nothing tells that an id exists
$pairs = [];

foreach( [ 'crm-files/rename' => [ 'name' => 'x.txt' ], 'crm-files/delete' => [], 'crm-files/copy' => [ 'folder' => $rfolder7 ], 'crm-files/read' => [], 'crm-files/final' => [ 'on' => true ], 'crm-files/move' => [ 'folder' => $rfolder7 ], 'crm-files/change' => [ 'visible' => false ], 'crm-files/remove' => [] ] as $action => $data ) {
	$nobodys = cfPost( $rw7, $action, [ 'id' => 'ffffffffffff' ] + $data );
	$staffs = cfPost( $rw7, $action, [ 'id' => $staffId7 ] + $data );
	$pairs[$action] = [ $nobodys[0], $nobodys[1] ] === [ $staffs[0], $staffs[1] ];
}

foreach( [ 'crm-files/list' => 'folder', 'crm-files/folder-rename' => 'id', 'crm-files/folder-delete' => 'id', 'crm-files/upload' => 'folder' ] as $action => $key ) {
	$nobodys = cfPost( $rw7, $action, [ $key => 'ffffffffffff', 'name' => 'x' ] );
	$staffs = cfPost( $rw7, $action, [ $key => $staffFolder7, 'name' => 'x' ] );
	$pairs[$action] = [ $nobodys[0], $nobodys[1] ] === [ $staffs[0], $staffs[1] ];
}

check( 'a file or a folder nobody has and one of a group that is no client\'s are answered alike, status and body, by every action that names one - nothing says that an id exists', array_values( array_unique( $pairs ) ) === [ true ] && count( $pairs ) === 12 );

// Ids of Files that are digits only are keys of integers in php and texts everywhere else: the lists, the rows and the counts say them as texts
$digits = '123456789012';
$digitFile = \Nino\Modules\Files\Store::addFile( $rw7, $digits, [ 'folder' => $rfolder7, 'name' => 'Digits.01.mp3', 'ext' => 'mp3', 'size' => 6, 'mime' => 'audio/mpeg', 'sha256' => hash( 'sha256', 'DIGITS' ), 'by' => [ 'kind' => 'owner', 'id' => '' ], 'visible' => true, 'final' => false, 'created' => gmdate( 'Y-m-d\TH:i:s\Z' ) ], 0 );
file_put_contents( (string) \Nino\Modules\Files\Store::bytes( $rw7, $digits, 'mp3' ), 'DIGITS' );
$digitList = cfBody( $rw7, 'crm-files/list', [ 'folder' => $rfolder7 ] );
$digitRow = array_values( array_filter( $digitList['list'] ?? [], static fn( array $row ): bool => $row['id'] === $digits ) )[0] ?? [];
$digitCard = cfBody( $rw7, 'crm-files/project', [ 'id' => $rpid7 ] );
$digitZip = cfBody( $rw7, 'crm-files/zip', [ 'ids' => [ $digits ] ] );
check( 'a file whose id is digits only is a text in the list, the card and the question before a ZIP, and is found by it', $digitRow !== [] && is_string( $digitRow['id'] ) === true && $digitRow['url'] === '/.files/'. $digits && in_array( $digits, array_column( $digitCard['list'], 'id' ), true ) === true && $digitZip['count'] === 1
	&& cfAnswer( $rw7, 'crm-files/rename', [ 'id' => $digits, 'name' => 'Digits.02.mp3' ] ) === '200 -' );

// The ZIP of a link is no file of the ZIP, and the ZIP of the package is made without a database in a process that has none open
$linkTarget = $rwhere7. '/linked.txt';
file_put_contents( $linkTarget, 'LINKED' );
$linkPath = $rwhere7. '/link-to-file.txt';
symlink( $linkTarget, $linkPath );
$linkZip = $rwhere7. '/private/data/crm-zip/files-'. bin2hex( random_bytes( 4 ) ). '.zip';
is_dir( $rwhere7. '/private/data/crm-zip' ) === true || mkdir( $rwhere7. '/private/data/crm-zip', 0755, true );
$linkControl = $rwhere7. '/private/data/crm-zip/files-'. bin2hex( random_bytes( 4 ) ). '.zip';
$controlMade = \Nino\Modules\CrmFiles\Zip::pack( [ [ 'file' => $bigText, 'number' => 'K-1', 'path' => $linkTarget ] ], $linkControl );
@unlink( $linkControl );
check( 'a path that is a link is no file of a ZIP, though the file it leads to is one that is packed whole, and one that is gone is none: the ZIP is not made, and nothing of it is left', $controlMade === true && \Nino\Modules\CrmFiles\Zip::pack( [ [ 'file' => $bigText, 'number' => 'K-1', 'path' => $linkPath ] ], $linkZip ) === false && glob( $linkZip. '*' ) === [] );
$P = $run( 'P', 'pack', [ 'where' => $rwhere7, 'action' => (string) \Nino\Modules\Files::path( $rw7, $bigText['id'] ) ] );
$start( $P );
$packed = $answerOf( $P );
check( 'a process that makes a ZIP of files opens neither a connection to the database nor its file: the ZIP is made whole and none of the descriptors of the process is the file of the database', $packed['made'] === true && $packed['entries'] === [ 'K-1/Big.txt' ] && $packed['database'] === [] && $packed['held'] === 0 && $packed['warnings'] === [] );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

// --- Windows between a read and a write, and what cannot be read: each as a second process or a broken file makes it ------------------

echo "The windows and what cannot be read\n";

// The project is removed by a second process while the folder is made - the first process waits for the index of Files after it has read the project
[ $n1w, $n1where, $n1c ] = $fresh( 'cf-n1' );
$n1p = cfProject( $n1w, (int) $n1c['id'], 'Second', false );
$n1id = (string) $n1p['project']['id'];
$n1locked = \Nino\Filesystem::lockFile( $n1w, \Nino\Modules\Files\Store::INDEX );
$W = $run( 'W', 'plain', [ 'where' => $n1where, 'action' => 'crm-files/folder-make', 'data' => [ 'id' => $n1id ] ] );
$start( $W );
cfAwaitIdle( $W['pid'] );
$n1deleted = cfPost( $n1w, 'elements/delete', [ 'type' => 'crm-projects', 'uri' => $n1id, 'locale' => 'de_DE' ] );
\Nino\Filesystem::unlockFile( $n1w, \Nino\Modules\Files\Store::INDEX );
$n1answer = $answerOf( $W );
\Nino\Modules\Crm\Projects::forget( $n1w );
unset( $n1w['./files/store/parsed'], $n1w['./nino/elements/cache'] );
check( 'a project that another process removes while its folder is made has no row after it, and the maker does not say that it made one: the project is read from the disk inside the transaction that writes the row; the empty folder it made is deleted with it, and nothing is left for the status to name',
	$n1locked === true && cfCode( $n1deleted ) === '200 -' && $n1answer['answer'] !== '200 -' && ( $n1answer['body']['made'] ?? null ) !== true && cfRows( $n1w, 'SELECT * FROM files_folders WHERE project = :p', [ 'p' => $n1id ] ) === [] && count( $groupFolders( $n1w, $n1c ) ) === 1 && \Nino\Modules\CrmFiles\Status::folders( $n1w )['state'] === 'ok' && $n1answer['warnings'] === [] );

// What a member of the client has of the files of a project whose download is closed, after the rows changed, and while the projects cannot be read
[ $n2p, $n2where ] = cfWorld( 'cf-n2' );
$n2 = cfRequest( $n2where );
cfSignIn( $n2, 'admin@example.org' );
$n2a = cfClient( $n2 );
$n2b = cfClient( $n2, [ 'name' => 'Bea Example' ] );
$n2mails = [];
cfTransport( $n2, $n2mails );
cfMember( $n2, $n2mails, 'ann', cfGroup( $n2a ) );
cfSignIn( $n2, 'admin@example.org' );
$n2make = static function( string $title ) use ( &$n2, $n2a ): array {

	$made = cfProject( $n2, (int) $n2a['id'], $title );
	$id = (string) $made['project']['id'];
	$folder = \Nino\Modules\CrmFiles\Folders::of( $n2, $id );
	$final = cfFile( $n2, $folder, $title. '.final.wav', 'FINAL', [ 'kind' => 'owner', 'id' => '' ], true, 'audio/x-wav', 5, true );
	$text = cfFile( $n2, $folder, $title. '.txt', 'TEXT', [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' );

	return [ $id, $folder, $final['id'], $text['id'] ];
};
$n2read = static function( array &$web, array $files ): array {

	cfAs( $web, 'ann' );
	$got = [ cfDownload( $web, $files[2] ), cfDownload( $web, $files[3] ), cfDownload( $web, $files[2], '?download=1' ) ];
	cfAs( $web, '' );
	cfSignIn( $web, 'admin@example.org' );

	return $got;
};
$closed = [ 404, 404, 404 ];
$n2m = $n2make( 'Moved' );
$n2before = $n2read( $n2, $n2m );
\Nino\Elements::updateElement( $n2, \Nino\Modules\Crm\Projects::TYPE. '/'. $n2m[0], [ 'client' => $n2b['number'] ], '*' );
\Nino\Modules\Crm\Projects::forget( $n2 );
check( 'a project that has another client than its row says is no reason to open its files: the member of the old client has what it had while the download was closed - no final file, no file to save', $n2before === $closed && $n2read( $n2, $n2m ) === $closed );
$n2r = $n2make( 'Removed' );
cfPost( $n2, 'elements/delete', [ 'type' => 'crm-projects', 'uri' => $n2r[0], 'locale' => 'de_DE' ] );
\Nino\Modules\Crm\Projects::forget( $n2 );
check( 'the folder that a removed project leaves with files in it is shut to the member of its client: it is no folder of a project and no upload folder', $n2read( $n2, $n2r ) === $closed );
$n2d = $n2make( 'Restored' );
\Nino\Modules\Crm\Db::exec( $n2, 'DELETE FROM files_folders WHERE project = :p', [ 'p' => $n2d[0] ] );
check( 'a folder whose row is gone - the database of an older backup was restored - is shut to the member too', $n2read( $n2, $n2d ) === $closed );
$n2o = $n2make( 'Open' );
cfBody( $n2, 'crm-files/download', [ 'id' => $n2o[0], 'on' => true ] );
check( 'the control: where the download is open the member has the final file and the text, so that the closed ones above are the rows\' doing', $n2read( $n2, $n2o ) === [ 200, 200, 200 ] );
$n2hold = static fn( array $entry ): \Closure => static function( array &$appData, array &$asked ) use ( $entry ): void { $asked['withheld'][] = $entry; };
\Nino\Callbacks::registerCallback( $n2, '/crm/project/withheld', $n2hold( [ 'label' => 'A key is missing' ] ) );
check( 'an entry of the hook that holds the files back and has no key is a hold, as a listener that breaks is: the files stay back', $n2read( $n2, $n2o ) === $closed );
unset( $n2['./nino/callbacks']['/crm/project/withheld'] );
$n2k = $n2make( 'Kept' );
$n2type = $n2where. '/private/elements/crm-projects.php';
$n2typeKept = (string) file_get_contents( $n2type );
file_put_contents( $n2type, '<?php return false;' );
clearstatcache();
$n2blind = cfRequest( $n2where );
$n2blind['./cf/members'] = $n2['./cf/members'];
cfSignIn( $n2blind, 'admin@example.org' );
$n2status = \Nino\Modules\CrmFiles\Status::folders( $n2blind );
$n2during = $n2read( $n2blind, $n2k );
$n2fix = \Nino\Modules\CrmFiles\Status::fixFolders( $n2blind );
$n2rows = cfRows( $n2blind, 'SELECT project FROM files_folders WHERE project = :p', [ 'p' => $n2k[0] ] );
file_put_contents( $n2type, $n2typeKept );
clearstatcache();
$n2back = cfRequest( $n2where );
cfSignIn( $n2back, 'admin@example.org' );
check( 'the projects that cannot be read - the core throws for the type - are no projects that are gone: the status says that it cannot judge and does not say that rows are stray, its fix deletes no row and says why not, the member has nothing, and the folder of the project is its folder when they can be read',
	( $n2status['state'] ?? '' ) === 'projects' && $n2fix === 'projects' && count( $n2rows ) === 1 && $n2during === $closed && \Nino\Modules\CrmFiles\Folders::of( $n2back, $n2k[0] ) === $n2k[1] );
$n2warned = ninoWarnings();
check( 'what was said of the type file that cannot be read is what the kernel says of it, and nothing else', $n2warned !== [] && array_unique( $n2warned ) === [ 'Invalid element php file \'/elements/crm-projects.php\'' ] );

// The test phase while the first folder of a client is made
[ $n3p, $n3where ] = cfWorld( 'cf-n3' );
$n3 = cfRequest( $n3where );
cfSignIn( $n3, 'admin@example.org' );
$n3c = cfClient( $n3, [ 'name' => 'First Client' ] );
$D = $run( 'D', 'wipe-hold', [ 'where' => $n3where, 'action' => 'crm/wipe', 'data' => [ 'confirm' => \Nino\Modules\Crm\Wipe::word( $n3 ) ] ] );
$start( $D );
cfAwait( $D['go']. '-held' );
$n3added = cfPost( $n3, 'crm-files/folder-add', [ 'client' => (string) $n3c['id'], 'name' => 'Made while wiping' ] );
touch( $D['go']. '-release' );
$n3wipe = $answerOf( $D );
$n3after = cfRequest( $n3where );
cfSignIn( $n3after, 'admin@example.org' );
$n3new = cfClient( $n3after, [ 'name' => 'Somebody New' ] );
check( 'a folder that is made for a client that had none while the test phase runs is gone after the run, or was refused: a client that is made afterwards - it gets the number again - has no file of the one before',
	$n3wipe['answer'] === '200 -' && \Nino\Modules\Files\Store::folders( $n3after, cfGroup( $n3c ) ) === [] && ( $n3new['number'] ?? '' ) !== '' && \Nino\Modules\Files\Store::folders( $n3after, cfGroup( $n3new ) ) === [] );

// The hook that holds a file is asked about the change of its bytes and of its name, and by both of the names
$hp2 = cfProject( $hold, (int) $hc['id'], 'Lyrics' );
$hf2 = \Nino\Modules\CrmFiles\Folders::of( $hold, (string) $hp2['project']['id'] );
$hw = cfFile( $hold, $hf2, 'Lyrics.01.txt', 'APPROVED TEXT', [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' );
\Nino\Callbacks::registerCallback( $hold, '/crm-files/held', [ \Nino\Modules\CrmFilesHold::class, 'callbackHeld' ] );
$hold['./cf/hold'] = [ 'mode' => 'hold', 'id' => $hw['id'] ];
$hread = cfBody( $hold, 'crm-files/read', [ 'id' => $hw['id'] ] );
$hnames = [ 'write' => cfAnswer( $hold, 'crm-files/write', [ 'id' => $hw['id'], 'text' => 'SOMETHING ELSE', 'sha' => (string) ( $hread['sha'] ?? '' ) ] ), 'rename' => cfAnswer( $hold, 'crm-files/rename', [ 'id' => $hw['id'], 'name' => 'Lyrics.02.txt' ] ),
	'change' => cfAnswer( $hold, 'crm-files/change', [ 'id' => $hw['id'], 'name' => 'Lyrics.03.txt', 'visible' => false, 'notify' => false ] ) ];
check( 'a file that is held keeps its bytes and its name: the text is not written over, it is not renamed by the action or by the change - each is 409 with the code of the package that holds it',
	array_unique( array_values( $hnames ) ) === [ '409 crm_files_hold_approved' ] && file_get_contents( (string) \Nino\Modules\Files::path( $hold, $hw['id'] ) ) === 'APPROVED TEXT' && \Nino\Modules\Files::file( $hold, $hw['id'] )['name'] === 'Lyrics.01.txt' && \Nino\Modules\Files::file( $hold, $hw['id'] )['visible'] === true );
$hold['./cf/hold']['asked'] = [];
cfPost( $hold, 'crm-files/rename', [ 'id' => $hw['id'], 'name' => 'Lyrics.02.txt' ] );
check( 'the listener is told the name of the change both ways, and of a rename that it is one', $hold['./cf/hold']['asked'] !== [] && $hold['./cf/hold']['asked'][0]['change'] === 'rename' && $hold['./cf/hold']['asked'][0]['op'] === 'rename' );
$hold['./cf/hold'] = [ 'mode' => 'none', 'id' => '' ];
check( 'the control: where nothing holds it the same file is written, renamed and changed', cfAnswer( $hold, 'crm-files/write', [ 'id' => $hw['id'], 'text' => 'SOMETHING ELSE', 'sha' => (string) ( $hread['sha'] ?? '' ) ] ) === '200 -' && cfAnswer( $hold, 'crm-files/rename', [ 'id' => $hw['id'], 'name' => 'Lyrics.02.txt' ] ) === '200 -' );

// A listener of another package takes the project back after the folder was made: the folder that was made for it is not left
$h6refuse = static function( array &$appData, array &$asked ): void { $asked['refusal'] = [ 'status' => 409, 'message' => 'No.', 'code' => 'x_no', 'params' => [], 'field' => '' ]; };
\Nino\Callbacks::registerCallback( $n3after, \Nino\Modules\Crm\Projects::ADDED, $h6refuse );
$h6client = cfClient( $n3after, [ 'name' => 'Refused' ] );
$h6before = count( \Nino\Modules\Files\Store::folders( $n3after, cfGroup( $h6client ) ) );
$h6 = cfProject( $n3after, (int) $h6client['id'], 'Taken back' );
unset( $n3after['./files/store/parsed'] );
check( 'a project that another package takes back has no row, and the folder that was made for it is deleted with it: it is empty, and the removal of the project looks and deletes in one step', $h6 === 'refused' && count( \Nino\Modules\Files\Store::folders( $n3after, cfGroup( $h6client ) ) ) === $h6before && \Nino\Modules\CrmFiles\Status::folders( $n3after )['state'] === 'ok' && cfRows( $n3after, 'SELECT * FROM files_folders WHERE client_id = :c', [ 'c' => (int) $h6client['id'] ] ) === [] );

// A database that is busy is no transaction of the caller - the second process holds the lock longer than the core waits
[ $n7w, $n7where, $n7c ] = $fresh( 'cf-n7' );
$n7p = cfProject( $n7w, (int) $n7c['id'], 'Busy', false );
$n7id = (string) $n7p['project']['id'];
$n7sig = $signals. '/busy-'. bin2hex( random_bytes( 4 ) );
$n7code = '$p = new PDO( "sqlite:'. $n7where. '/private/data/crm.sqlite" ); $p->exec( "BEGIN IMMEDIATE" ); touch( "'. $n7sig. '-held" ); while( is_file( "'. $n7sig. '-go" ) === false ) usleep( 1000 ); $p->exec( "ROLLBACK" );';
$n7locker = proc_open( [ PHP_BINARY, '-r', $n7code ], [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $n7pipes );
cfAwait( $n7sig. '-held' );
$n7download = cfPost( $n7w, 'crm-files/download', [ 'id' => $n7id, 'on' => true ] );
$n7make = cfPost( $n7w, 'crm-files/folder-make', [ 'id' => $n7id ] );
$n7told = [ 'project' => $n7id, 'posted' => [ 'crm-files' => [ 'folder' => true ] ], 'refusal' => null ];

// A lock that is not told as busy reaches here as the exception of the database: the pin below fails on it, and the holder is let go all the same
try {
	\Nino\Modules\CrmFiles\Folders::callbackAdded( $n7w, $n7told );
}
catch( \PDOException $e ) {
	$n7told['refusal'] = [ 'status' => 0, 'code' => 'thrown' ];
}

touch( $n7sig. '-go' );
fclose( $n7pipes[1] );
fclose( $n7pipes[2] );
proc_close( $n7locker );
unset( $n7w['./files/store/parsed'] );
check( 'a database that another process holds is no transaction of the caller: the download, the folder and the form of a project are answered 503 (crm_busy with the time to wait for the actions), as the core says it, no row is written, and the folder that the call made is deleted: nothing names it', ( $n7told['refusal']['status'] ?? 0 ) === 503 && ( $n7told['refusal']['code'] ?? '' ) === 'crm_files_folder_busy' && $n7download[0] === 503 && ( $n7download[1]['code'] ?? '' ) === 'crm_busy' && $n7make[0] === 503 && ( $n7make[1]['code'] ?? '' ) === 'crm_busy' && ( $n7make[2]['/nino/http/response']['header']['Retry-After'] ?? '' ) === '5' && cfRows( $n7w, 'SELECT * FROM files_downloads' ) === [] && cfRows( $n7w, 'SELECT * FROM files_folders WHERE project = :p', [ 'p' => $n7id ] ) === [] && count( \Nino\Modules\Files\Store::folders( $n7w, cfGroup( $n7c ) ) ) === 1 );

// A database that is busy is no database that failed, for the actions that only read as well: the second process holds the file locked for reading - EXCLUSIVE; a writer that holds the write lock alone leaves the readers their reading - for longer than the core waits
[ $n8w, $n8where, $n8c, $n8id, $n8folder ] = $fresh( 'cf-n8' );
$n8file = cfFile( $n8w, $n8folder, 'Note.txt', 'NOTE', [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' );
$n8ways = [
	'tree'     => [ 'crm-files/tree', [] ],
	'client'   => [ 'crm-files/tree', [ 'client' => (string) $n8c['id'] ] ],
	'list'     => [ 'crm-files/list', [ 'folder' => $n8folder ] ],
	'project'  => [ 'crm-files/project', [ 'id' => $n8id ] ],
	'uploads'  => [ 'crm-files/uploads', [] ],
	'overview' => [ 'crm-files/overview', [ 'client' => (string) $n8c['id'] ] ],
	'read'     => [ 'crm-files/read', [ 'id' => $n8file['id'] ] ],
	'zip'      => [ 'crm-files/zip', [ 'ids' => [ $n8file['id'] ] ] ],
];
$n8before = [];

foreach( $n8ways as $name => [ $action, $data ] )
	$n8before[$name] = cfCode( cfPost( $n8w, $action, $data ) );

// The connection of this request is open when the lock comes, as it is for a request that the lock overtakes, and waits for it a moment only, so that the ways are asked one after the other. A request that begins under the lock is answered by the core before it reaches the package
\Nino\Modules\Crm\Db::pdo( $n8w )->exec( 'PRAGMA busy_timeout = 50' );
$n8sig = $signals. '/reading-'. bin2hex( random_bytes( 4 ) );
$n8code = '$p = new PDO( "sqlite:'. $n8where. '/private/data/crm.sqlite" ); $p->exec( "BEGIN EXCLUSIVE" ); touch( "'. $n8sig. '-held" ); while( is_file( "'. $n8sig. '-go" ) === false ) usleep( 1000 ); $p->exec( "ROLLBACK" );';
$n8locker = proc_open( [ PHP_BINARY, '-r', $n8code ], [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $n8pipes );
cfAwait( $n8sig. '-held' );
$n8held = [];
$n8retry = [];

foreach( $n8ways as $name => [ $action, $data ] ) {
	$answer = cfPost( $n8w, $action, $data );
	$n8held[$name] = cfCode( $answer );
	$n8retry[$name] = $answer[2]['/nino/http/response']['header']['Retry-After'] ?? '';
}

touch( $n8sig. '-go' );
fclose( $n8pipes[1] );
fclose( $n8pipes[2] );
proc_close( $n8locker );
$n8after = [];

foreach( $n8ways as $name => [ $action, $data ] )
	$n8after[$name] = cfCode( cfPost( $n8w, $action, $data ) );

check( 'the control: where nothing holds the database every way that only reads answers 200', array_values( array_unique( array_merge( array_values( $n8before ), array_values( $n8after ) ) ) ) === [ '200 -' ] );
check( 'a database that another process holds locked for longer than the core waits is answered 503 crm_busy with the time to wait by every action that only reads - the folders of the clients, a folder, a project, the uploads, the overview of a client, the text of a file and the question before a ZIP - and not as a database that failed',
	array_values( array_unique( $n8held ) ) === [ '503 crm_busy' ] && count( $n8held ) === count( $n8ways ) && array_values( array_unique( $n8retry ) ) === [ '5' ] );

// Another failure of the database stays the failure of the database for the same ways
\Nino\Modules\Crm\Db::exec( $n8w, 'ALTER TABLE project_states RENAME TO project_states_aside' );
$n8failed = [ cfAnswer( $n8w, 'crm-files/tree' ), cfAnswer( $n8w, 'crm-files/list', [ 'folder' => $n8folder ] ), cfAnswer( $n8w, 'crm-files/project', [ 'id' => $n8id ] ) ];
\Nino\Modules\Crm\Db::exec( $n8w, 'ALTER TABLE project_states_aside RENAME TO project_states' );
check( 'a table that cannot be read is still the failure of the database for the ways that only read: 500 crm_database', $n8failed === [ '500 crm_database', '500 crm_database', '500 crm_database' ] );
ninoWarnings();

// A database that is held is busy for the two routes of the ZIPs as well, and for the question whether a group is being closed: the sentence of crm_busy with the time to wait, and an exception that the caller answers - not "it is being closed". The same
// second process as above, holding the file locked for reading
[ $n9w, $n9where, $n9c, $n9id, $n9folder ] = $fresh( 'cf-n9' );
$n9file = cfFile( $n9w, $n9folder, 'Note.txt', 'NOTE', [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' );
$n9group = cfGroup( $n9c );
$n9asked = static fn( array &$web ): bool => ( static function() use ( &$web, $n9folder ): bool {

	$asked = [ 'allowed' => true, 'folder' => \Nino\Modules\Files\Store::folder( $web, $n9folder ) ];
	\Nino\Modules\CrmFiles\Access::callbackFolder( $web, $asked );

	return $asked['allowed'] === true;
} )();
$n9closing = static function( array &$web ) use ( $n9group ): string {

	try {
		return \Nino\Modules\CrmFiles\Scope::closing( $web, $n9group ) === true ? 'closing' : 'open';
	}
	catch( \PDOException $e ) {
		return \Nino\Modules\Crm\Db::occupied( $e ) === true ? 'busy' : 'failed';
	}
};
$n9reach = static function( array &$web ) use ( $n9c, $n9folder ): string {

	try {
		return \Nino\Modules\CrmFiles\Access::reach( $web, $n9c + [ 'number' => (string) $n9c['number'] ], $n9folder )['as'];
	}
	catch( \PDOException $e ) {
		return \Nino\Modules\Crm\Db::occupied( $e ) === true ? 'busy' : 'failed';
	}
};
$n9ways = [ 'files' => '/crm/files.zip?ids='. $n9file['id'], 'uploads' => '/crm/uploads.zip?ids='. $n9file['id'] ];
$n9before = [ 'files' => cfGet( $n9w, $n9ways['files'] )[0], 'uploads' => cfGet( $n9w, $n9ways['uploads'] )[0], 'closing' => $n9closing( $n9w ), 'reach' => $n9reach( $n9w ), 'folder' => $n9asked( $n9w ) ];
$n9texts = [ 'busy' => \Nino\Modules\Crm\Surface\Texts::word( $n9w, 'error.crm_busy' ), 'database' => \Nino\Modules\Crm\Surface\Texts::word( $n9w, 'error.crm_database' ) ];

\Nino\Modules\Crm\Db::pdo( $n9w )->exec( 'PRAGMA busy_timeout = 50' );
$n9sig = $signals. '/zip-'. bin2hex( random_bytes( 4 ) );
$n9code = '$p = new PDO( "sqlite:'. $n9where. '/private/data/crm.sqlite" ); $p->exec( "BEGIN EXCLUSIVE" ); touch( "'. $n9sig. '-held" ); while( is_file( "'. $n9sig. '-go" ) === false ) usleep( 1000 ); $p->exec( "ROLLBACK" );';
$n9locker = proc_open( [ PHP_BINARY, '-r', $n9code ], [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $n9pipes );
cfAwait( $n9sig. '-held' );
$n9zip = [];

foreach( $n9ways as $name => $uri ) {
	$answer = cfGet( $n9w, $uri );
	$n9zip[$name] = [ $answer[0], $answer[1]['body'] ?? '', $answer[1]['header']['Retry-After'] ?? '', str_starts_with( (string) ( $answer[1]['header']['Content-Type'] ?? '' ), 'text/plain' ) ];
}

$n9held = [ 'closing' => $n9closing( $n9w ), 'reach' => $n9reach( $n9w ), 'folder' => $n9asked( $n9w ) ];
touch( $n9sig. '-go' );
fclose( $n9pipes[1] );
fclose( $n9pipes[2] );
proc_close( $n9locker );
$n9after = [ 'closing' => $n9closing( $n9w ), 'reach' => $n9reach( $n9w ), 'folder' => $n9asked( $n9w ) ];
check( 'the control: where nothing holds the database the route of the ZIP of files answers 200 and that of the uploads 404 for a file that is no upload, the group is not being closed, the folder reaches the client and the hook of Files lets a member know of it, before the lock and after it', [ $n9before['files'], $n9before['uploads'] ] === [ 200, 404 ] && $n9before['closing'] === 'open' && $n9before['reach'] === 'own' && $n9before['folder'] === true && $n9after === [ 'closing' => 'open', 'reach' => 'own', 'folder' => true ] );
check( 'a database that another process holds for longer than the core waits is the 503 with the sentence of crm_busy and the time to wait for /crm/files.zip and /crm/uploads.zip - not the sentence of a database that could not be opened, and no ZIP',
	array_values( array_unique( array_map( 'json_encode', $n9zip ) ) ) === [ json_encode( [ 503, $n9texts['busy'], '5', true ] ) ] && count( $n9zip ) === 2 && $n9texts['busy'] !== $n9texts['database'] && $n9texts['busy'] !== '' );
check( 'a database that another process holds is not "the group is being closed": closing() throws the exception that the caller answers as busy, reach() passes it on and gives nothing, and the hook of Files still refuses what it cannot judge - the member does not get to know of the folder',
	$n9held === [ 'closing' => 'busy', 'reach' => 'busy', 'folder' => false ] );

// Any other failure of the database stays what it was for the same ways: the ZIP says the database could not be opened, and a group of a client whose table cannot be read is taken for one that is being closed
\Nino\Modules\Crm\Db::pdo( $n9w )->exec( 'PRAGMA busy_timeout = '. \Nino\Modules\Crm\Db::BUSY );
\Nino\Modules\Crm\Db::exec( $n9w, 'ALTER TABLE files_closing RENAME TO files_closing_aside' );
$n9gone = [ 'closing' => $n9closing( $n9w ), 'folder' => $n9asked( $n9w ) ];
\Nino\Modules\Crm\Db::exec( $n9w, 'ALTER TABLE files_closing_aside RENAME TO files_closing' );
\Nino\Modules\Crm\Db::exec( $n9w, 'ALTER TABLE clients RENAME TO clients_aside' );
$n9zipFailed = cfGet( $n9w, $n9ways['files'] );
\Nino\Modules\Crm\Db::exec( $n9w, 'ALTER TABLE clients_aside RENAME TO clients' );
check( 'a table that cannot be read is no lock: a group whose rows of closing cannot be read is taken for one that is being closed and the folder is shut to the member - and a ZIP over a table that is gone says the database could not be opened, with no time to wait',
	$n9gone === [ 'closing' => 'closing', 'folder' => false ] && $n9zipFailed[0] === 503 && ( $n9zipFailed[1]['body'] ?? '' ) === $n9texts['database'] && ( $n9zipFailed[1]['header']['Retry-After'] ?? '' ) === '' );
ninoWarnings();

// A file that is held against deletion comes into a folder while the folder is being deleted: Files asks the packages about the folder and about each file in it INSIDE the write that deletes them, under the lock of its index. The second process
// stands still in that question - the hold package waits for a signal file, the lock held - and a third moves the held file into the folder: it waits for the lock, and finds no folder when it has it. Nothing that is held is deleted
$hp3 = cfProject( $hold, (int) $hc['id'], 'Window' );
$hf3 = \Nino\Modules\CrmFiles\Folders::of( $hold, (string) $hp3['project']['id'] );
$wEarly = cfFile( $hold, $hf3, 'Early.01.txt', 'EARLY', [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' );
$wOther = \Nino\Modules\Files\Store::addFolder( $hold, \Nino\Modules\Crm\Clients::group( (string) $hc['number'] ), 'Elsewhere' );
$wHeld = cfFile( $hold, $wOther['id'], 'Approved.01.mp3', 'APPROVED' );
$pause = $signals. '/pause-'. bin2hex( random_bytes( 4 ) );
$D = $run( 'D', 'plain', [ 'where' => $holdProject[1], 'action' => 'crm-files/folder-delete', 'data' => [ 'id' => $hf3 ] ], [ 'CF_HOLD' => json_encode( [ 'mode' => 'none', 'id' => '', 'pause' => $pause ] ) ] );
$start( $D );
$stood = cfAwait( $pause. '-held' );
$M = $run( 'M', 'plain', [ 'where' => $holdProject[1], 'action' => 'crm-files/move', 'data' => [ 'id' => $wHeld['id'], 'folder' => $hf3 ] ], [ 'CF_HOLD' => json_encode( [ 'mode' => 'hold', 'id' => $wHeld['id'], 'only' => [ 'delete' ] ] ) ] );
$start( $M );
cfAwaitIdle( $M['pid'] );
touch( $pause. '-release' );
$deleterAnswer = $answerOf( $D );
$moverAnswer = $answerOf( $M );
unset( $hold['./files/store/parsed'] );
check( 'a file that is held against deletion and is moved into a folder while the folder is being deleted is not deleted with it: the folder is asked about under the lock that deletes it, the move waits for the lock and finds no folder - 404 - and the held file is where it was, with its bytes',
	$stood === true && $deleterAnswer['answer'] === '200 -' && $moverAnswer['answer'] === '404 crm_files_folder' && \Nino\Modules\Files\Store::folder( $hold, $hf3 ) === null && \Nino\Modules\Files::file( $hold, $wEarly['id'] ) === null && \Nino\Modules\Files::file( $hold, $wHeld['id'] )['folder'] === $wOther['id']
	&& is_file( (string) \Nino\Modules\Files::path( $hold, $wHeld['id'] ) ) === true && $deleterAnswer['warnings'] === [] && $moverAnswer['warnings'] === [] );

// The same window for the folder that goes with its project: the removal of the project deletes its folder where it is empty, in one step of Files - a file that is moved into it at that moment is in it when it is looked at, and the folder stays, or the move finds no folder
$hp4 = cfProject( $hold, (int) $hc['id'], 'Window Two' );
$hp4id = (string) $hp4['project']['id'];
$hf4 = \Nino\Modules\CrmFiles\Folders::of( $hold, $hp4id );
$wMaster = cfFile( $hold, $wOther['id'], 'Master.01.wav', 'MASTER', [ 'kind' => 'owner', 'id' => '' ], true, 'audio/x-wav' );
$pause = $signals. '/pause-'. bin2hex( random_bytes( 4 ) );
$D = $run( 'D', 'plain', [ 'where' => $holdProject[1], 'action' => 'elements/delete', 'data' => [ 'type' => 'crm-projects', 'uri' => $hp4id, 'locale' => 'de_DE' ] ], [ 'CF_HOLD' => json_encode( [ 'mode' => 'none', 'id' => '', 'pause' => $pause ] ) ] );
$start( $D );
$stood = cfAwait( $pause. '-held' );
$M = $run( 'M', 'plain', [ 'where' => $holdProject[1], 'action' => 'crm-files/move', 'data' => [ 'id' => $wMaster['id'], 'folder' => $hf4 ] ], [ 'CF_HOLD' => json_encode( [ 'mode' => 'none', 'id' => '' ] ) ] );
$start( $M );
cfAwaitIdle( $M['pid'] );
touch( $pause. '-release' );
$deleterAnswer = $answerOf( $D );
$moverAnswer = $answerOf( $M );
unset( $hold['./files/store/parsed'] );
check( 'a file that is moved into the empty folder of a project while the project is removed is never lost with the folder: the folder was looked at and deleted in one step - the move waited for the lock and found no folder - and the file is in the folder it came from',
	$stood === true && $deleterAnswer['answer'] === '200 -' && $moverAnswer['answer'] === '404 crm_files_folder' && \Nino\Modules\Files\Store::folder( $hold, $hf4 ) === null && \Nino\Modules\Files::file( $hold, $wMaster['id'] )['folder'] === $wOther['id']
	&& is_file( (string) \Nino\Modules\Files::path( $hold, $wMaster['id'] ) ) === true && $deleterAnswer['warnings'] === [] && $moverAnswer['warnings'] === [] );

// A listener of a package that is off, two projects that name one folder, and bytes that are a link
check( 'a listener of a package that is off is no listener of a package that is on: the folder of a feature that is switched off is no owner', \Nino\Modules\CrmFiles\Held::owner( $hold, [ \Nino\Modules\CrmDocuments::class, 'init' ] ) === '' );
$n2t = cfProject( $n2, (int) $n2a['id'], 'Twin', false );
$n2tid = (string) $n2t['project']['id'];
$n2first = $n2make( 'Pair' );
\Nino\Modules\Crm\Db::exec( $n2, 'INSERT INTO files_folders ( project, client_id, folder, since, by ) VALUES ( :p, :c, :f, :s, \'\' )', [ 'p' => $n2tid, 'c' => (int) $n2a['id'], 'f' => $n2first[1], 's' => '2026-01-01T00:00:00Z' ] );
cfBody( $n2, 'crm-files/download', [ 'id' => $n2first[0], 'on' => true ] );
$onlyFirst = $n2read( $n2, $n2first );
cfBody( $n2, 'crm-files/download', [ 'id' => $n2first[0], 'on' => false ] );
cfBody( $n2, 'crm-files/download', [ 'id' => $n2tid, 'on' => true ] );
$onlySecond = $n2read( $n2, $n2first );
cfBody( $n2, 'crm-files/download', [ 'id' => $n2first[0], 'on' => true ] );
check( 'two projects that name one folder: the member has the files of it only where the download of both is open, whichever of the two is the open one', $onlyFirst === $closed && $onlySecond === $closed && $n2read( $n2, $n2first ) === [ 200, 200, 200 ] );

$zipLinkFile = cfFile( $n2, $n2first[1], 'Linked.01.mp3', 'LINKED' );
$zipLinkPath = (string) \Nino\Modules\Files::path( $n2, $zipLinkFile['id'] );
rename( $zipLinkPath, $zipLinkPath. '.real' );
symlink( $zipLinkPath. '.real', $zipLinkPath );
$zipLinked = cfAnswer( $n2, 'crm-files/zip', [ 'ids' => [ $zipLinkFile['id'] ] ] );
unlink( $zipLinkPath );
rename( $zipLinkPath. '.real', $zipLinkPath );
check( 'a file whose bytes are a link is no file for the question before a ZIP: it is answered as a file nobody has, 404, not as a failure', $zipLinked === '404 crm_files_unknown' && cfAnswer( $n2, 'crm-files/zip', [ 'ids' => [ $zipLinkFile['id'] ] ] ) === '200 -' );

$textLinked = cfFile( $n2, $n2first[1], 'Linked.txt', 'TEXT', [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' );
$textPath = (string) \Nino\Modules\Files::path( $n2, $textLinked['id'] );
rename( $textPath, $textPath. '.real' );
symlink( $textPath. '.real', $textPath );
$textAnswer = cfAnswer( $n2, 'crm-files/read', [ 'id' => $textLinked['id'] ] );
$textWrite = cfAnswer( $n2, 'crm-files/write', [ 'id' => $textLinked['id'], 'text' => 'X', 'sha' => hash( 'sha256', 'TEXT' ) ] );
unlink( $textPath );
rename( $textPath. '.real', $textPath );
check( 'a text file whose bytes are a link is neither read nor written by the editor: 404 as for a file nobody has, and what the link leads to is not touched', $textAnswer === '404 crm_files_unknown' && $textWrite === '404 crm_files_unknown' && file_get_contents( $textPath ) === 'TEXT' );

// The grave stone of a group: between the commit of the deletion of a client (or of the test phase) and the deletion of its folders the group has no client, and what Files would say of it is not what the owner meant. A second process
// does the deletion, and waits for the lock of the index of Files after its commit - the main process holds it - while a member of the group asks for what it had
$naWorld = static function( string $name ): array {

	[ $project, $where ] = cfWorld( $name );
	$w = cfRequest( $where );
	cfSignIn( $w, 'admin@example.org' );
	$c = cfClient( $w, [ 'name' => 'Closing '. $name ] );
	$mails = [];
	cfTransport( $w, $mails );
	$ann = cfMember( $w, $mails, 'ann', cfGroup( $c ) );
	cfSignIn( $w, 'admin@example.org' );
	$made = cfProject( $w, (int) $c['id'], 'Mix' );
	$id = (string) $made['project']['id'];
	$folder = \Nino\Modules\CrmFiles\Folders::of( $w, $id );
	$final = cfFile( $w, $folder, 'Mix.final.wav', 'FINAL', [ 'kind' => 'owner', 'id' => '' ], true, 'audio/x-wav', 5, true );
	$free = cfBody( $w, 'crm-files/folder-add', [ 'client' => (string) $c['id'], 'name' => 'Notes' ] )['folder']['id'];
	$freeFile = cfFile( $w, $free, 'Notes.txt', 'NOTES', [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' );
	$up = cfBody( $w, 'crm-files/upload-folder', [ 'client' => (string) $c['id'] ] )['folder']['id'];
	$upFile = cfFile( $w, $up, 'Mine.01.mp3', 'MINE', [ 'kind' => 'member', 'id' => (string) $ann['id'] ] );
	cfBody( $w, 'crm-files/download', [ 'id' => $id, 'on' => true ] );

	return [ $w, $where, $c, [ $final['id'], $upFile['id'], $freeFile['id'] ], $folder, $mails, $up ];
};
$naRead = static function( array &$w, array $ids ): array {

	cfAs( $w, 'ann' );
	$got = array_map( static fn( string $id ): int => cfDownload( $w, $id ), $ids );
	cfAs( $w, '' );
	cfSignIn( $w, 'admin@example.org' );

	return $got;
};

foreach( [ 'deletion' => [ 'crm-clients/delete', 'client' ], 'wipe' => [ 'crm/wipe', 'wipe' ] ] as $kind => [ $action, $what ] ) {

	[ $naw, $nawhere, $nac, $naids, $nafolder, $namails, $naup ] = $naWorld( 'cf-na-'. $kind );
	$nabefore = $naRead( $naw, $naids );
	cfAs( $naw, 'ann' );
	$naopen = cfMemberUpload( $naw, $naup, 'Before.txt', 'BEFORE' );
	cfAs( $naw, '' );
	cfSignIn( $naw, 'admin@example.org' );
	$naData = $what === 'client' ? [ 'id' => (string) $nac['id'], 'confirm' => $nac['number'] ] : [ 'confirm' => \Nino\Modules\Crm\Wipe::word( $naw ) ];
	$nalock = \Nino\Filesystem::lockFile( $naw, \Nino\Modules\Files\Store::INDEX );
	$D = $run( 'D', 'plain', [ 'where' => $nawhere, 'action' => $action, 'data' => $naData ] );
	$start( $D );

	for( $waited = 0; $waited < 30000 && cfRows( $naw, 'SELECT * FROM files_closing' ) === []; $waited++ )
		usleep( 1000 );

	$nainside = $naRead( $naw, $naids );
	$naheld = count( \Nino\Modules\Files::files( $naw, $naup ) );
	cfAs( $naw, 'ann' );
	$naupload = cfMemberUpload( $naw, $naup, 'During.txt', 'DURING' );
	cfAs( $naw, '' );
	cfSignIn( $naw, 'admin@example.org' );
	$nauploaded = count( \Nino\Modules\Files::files( $naw, $naup ) );
	$naclosing = cfRows( $naw, 'SELECT grp FROM files_closing' );
	$nastatus = \Nino\Modules\CrmFiles\Status::closing( $naw );
	$nagone = \Nino\Modules\Crm\Clients::ofGroup( $naw, cfGroup( $nac ) ) === null;
	\Nino\Filesystem::unlockFile( $naw, \Nino\Modules\Files\Store::INDEX );
	$naanswer = $answerOf( $D );
	unset( $naw['./files/store/parsed'] );
	$naafter = $naRead( $naw, $naids );
	check( 'between the commit of the '. ( $what === 'client' ? 'deletion of a client' : 'test phase' ). ' and the deletion of its folders the group has no client and every file of it is shut to its members - the upload folder and the files of a project whose download is open as well - and a member uploads nothing into it: the route answers as for a folder nobody has, where it took the file a moment before; the status says that the group is being closed; afterwards nothing of it is left, the mark with it',
		$nalock === true && $nabefore === [ 200, 200, 404 ] && $naopen[0] === 200 && $naupload[0] === 404 && ( $naupload[1]['code'] ?? '' ) === 'files_folder' && $nauploaded === $naheld && $nagone === true && count( $naclosing ) === 1 && $nainside === [ 404, 404, 404 ] && $nastatus['state'] === 'closing' && $naanswer['answer'] === '200 -'
		&& $naafter === [ 404, 404, 404 ] && cfRows( $naw, 'SELECT * FROM files_closing' ) === [] && cfClientFolders( $naw ) === [] && \Nino\Modules\CrmFiles\Status::closing( $naw )['state'] === 'ok' );
}

// A step that is not through - the folders are there, the mark is there: the group stays shut for good, also where a client has the group again, and the status line and its fix say and do what they promise
[ $nb, $nbwhere, $nbc, $nbids, $nbfolder ] = $naWorld( 'cf-na-stays' );
\Nino\Modules\Crm\Db::exec( $nb, 'INSERT INTO files_closing ( grp, since ) VALUES ( :g, :s )', [ 'g' => cfGroup( $nbc ), 's' => '2026-01-01T00:00:00Z' ] );
$nbread = $naRead( $nb, $nbids );
$nbfix = \Nino\Modules\CrmFiles\Status::fixClosing( $nb );
$nbstill = cfRows( $nb, 'SELECT * FROM files_closing' );
$nbstate = \Nino\Modules\CrmFiles\Status::closing( $nb )['state'];
$nbIndex = $nbwhere. '/private/data/files.php';
$nbKept = (string) file_get_contents( $nbIndex );
file_put_contents( $nbIndex, '<?php return "broken";' );
unset( $nb['./files/store/parsed'] );
\Nino\Filesystem::getFileContent( $nb, '/data/files.php', null );
$nbDone = [];
$nbFinishBroken = \Nino\Modules\CrmFiles\Erase::finish( $nb, [ 'group' => cfGroup( $nbc ) ], $nbDone );
$nbLeftBroken = \Nino\Modules\CrmFiles\Erase::leftover( $nb, $nbDone, [ 'groups' => [ cfGroup( $nbc ) ] ] );
$nbStoneBroken = count( cfRows( $nb, 'SELECT * FROM files_closing' ) );
file_put_contents( $nbIndex, $nbKept );
unset( $nb['./files/store/parsed'] );
\Nino\Filesystem::getFileContent( $nb, '/data/files.php', null );
$nbFinishKept = \Nino\Modules\CrmFiles\Erase::finish( $nb, [ 'group' => cfGroup( $nbc ) ], $nbDone );
$nbStoneKept = count( cfRows( $nb, 'SELECT * FROM files_closing' ) );

foreach( \Nino\Modules\Files\Store::folders( $nb, cfGroup( $nbc ) ) as $one )
	\Nino\Modules\Files\Store::deleteFolder( $nb, (string) $one['id'] );

unset( $nb['./files/store/parsed'] );
$nbfixed = \Nino\Modules\CrmFiles\Status::fixClosing( $nb );
check( 'a group whose mark stands is shut where a client has it; a step that cannot read the index is not done and leaves the mark, and one that finds a client with the group is done and leaves it as well; the folders are there, so the fix leaves the mark and says so - and the mark goes with the fix once the folders are gone',
	$nbread === [ 404, 404, 404 ] && $nbfix === 'left' && count( $nbstill ) === 1 && $nbstate === 'closing' && $nbFinishBroken === false && $nbLeftBroken === false && $nbStoneBroken === 1 && $nbFinishKept === true && $nbStoneKept === 1 && $nbfixed === true && cfRows( $nb, 'SELECT * FROM files_closing' ) === [] );

// The type file of the projects when nobody knows which projects there are - it is not there, it is no array, it has no model or an empty one, a bucket or an element that is none, it answers false or a number: Projects::exists() throws for each of them, as
// elementIds() says null. The status says that it cannot judge, the fix deletes no row, the answers say that the projects cannot be read, not that a write failed, and the folder the maker made is deleted
$nbrows = cfRows( $n2, 'SELECT COUNT(*) AS n FROM files_folders' )[0]['n'];
$nbtype = $n2where. '/private/elements/crm-projects.php';
$nbsaved = (string) file_get_contents( $nbtype );
$nbforms = [ 'missing' => null, 'empty array' => '<?php return [];', 'no model' => "<?php return [ 'title' => 'Projekte' ];", 'empty model' => "<?php return [ 'model' => [], '*' => [] ];", 'bucket that is no list' => "<?php return [ 'model' => [ 'title' => 'x' ], '*' => 'x' ];",
	'element that is none' => "<?php return [ 'model' => [ 'title' => 'x' ], '*' => [ '00001' => 'x' ] ];", 'no bucket for all' => "<?php return [ 'title' => 'x', 'model' => [ 'title' => [ 'type' => 'string' ] ] ];", 'false' => '<?php return false;', 'number' => '<?php return 5;' ];
$nbmade = cfProject( $n2, (int) $n2a['id'], 'Unmade', false );
$nbmadeId = (string) $nbmade['project']['id'];
$nbresults = [];

foreach( $nbforms as $form => $code ) {

	if( $code === null )
		rename( $nbtype, $nbtype. '.aside' );
	else
		file_put_contents( $nbtype, $code );

	clearstatcache();
	$nbblind = cfRequest( $n2where );
	cfSignIn( $nbblind, 'admin@example.org' );

	try {
		$nbstate = \Nino\Modules\CrmFiles\Status::folders( $nbblind )['state'];
		$nbfix = \Nino\Modules\CrmFiles\Status::fixFolders( $nbblind );
		$nbafter = cfRows( $nbblind, 'SELECT COUNT(*) AS n FROM files_folders' )[0]['n'];
		$nbfolderMake = cfAnswer( $nbblind, 'crm-files/folder-make', [ 'id' => $nbmadeId ] );
		$nbdownload = cfAnswer( $nbblind, 'crm-files/download', [ 'id' => $nbmadeId, 'on' => true ] );
		$nbcard = cfAnswer( $nbblind, 'crm-files/project', [ 'id' => $nbmadeId ] );
		$nbmadeFolder = \Nino\Modules\Files\Store::addFolder( $nbblind, cfGroup( $n2a ), 'Made '. count( $nbresults ) );
		$nbattach = \Nino\Modules\CrmFiles\Folders::attach( $nbblind, $n2first[0], (int) $n2a['id'], $nbmadeFolder['id'], 'x' );
		$nbresults[$form] = [ $nbstate, $nbfix, $nbafter === $nbrows, $nbfolderMake, $nbdownload, $nbcard, (int) cfRows( $nbblind, 'SELECT COUNT(*) AS n FROM files_downloads WHERE project = :p', [ 'p' => $nbmadeId ] )[0]['n'], $nbattach, \Nino\Modules\Files\Store::folder( $nbblind, $nbmadeFolder['id'] ) === null ];
	}
	catch( \Throwable $e ) {
		$nbresults[$form] = [ 'threw '. get_class( $e ) ];
	}

	if( $code === null )
		rename( $nbtype. '.aside', $nbtype );
	else
		file_put_contents( $nbtype, $nbsaved );

	clearstatcache();
}

check( 'a type file of the projects that nobody can read a list of projects from - not there, no array, no model, an empty one, a bucket or an element that is none, false, a number - is read as the core reads it: the status says that it cannot judge, the fix deletes no row and says why, the answers say that the projects cannot be read, nothing is written and the folder the maker made is deleted',
	$nbresults === array_fill_keys( array_keys( $nbforms ), [ 'projects', 'projects', true, '503 crm_files_projects', '503 crm_files_projects', '503 crm_files_projects', 0, 'projects', true ] ) );

// A type file that is no php: the kernel stops at it, and the package says that the projects cannot be read - for the folder, the download, the card of a project, the status and its fix, each in a request of its own (the kernel keeps the fingerprint of a
// file it could not include, and a second read in the same request is given what it read before), the project looked at before the file was spoilt or not
$synAnswers = [];
$synRows = [];
$synFolders = count( \Nino\Modules\Files\Store::folders( $n2, cfGroup( $n2a ) ) );

foreach( [ 'crm-files/folder-make' => [ 'id' ], 'crm-files/download' => [ 'id', 'on' ], 'crm-files/project' => [ 'id' ], 'status' => [], 'fix' => [] ] as $synAction => $synFields ) {

	$synWarm = cfRequest( $n2where );
	cfSignIn( $synWarm, 'admin@example.org' );
	$synProject = cfProject( $synWarm, (int) $n2a['id'], 'Warm '. $synAction, false );
	$synId = (string) $synProject['project']['id'];
	\Nino\Modules\Crm\Projects::get( $synWarm, $synId );
	file_put_contents( $nbtype, "<?php\nreturn [ 'model' => \n" );
	clearstatcache();

	try {
		$synAnswers[] = match( $synAction ) { 'status' => \Nino\Modules\CrmFiles\Status::folders( $synWarm )['state'], 'fix' => \Nino\Modules\CrmFiles\Status::fixFolders( $synWarm ), default => cfAnswer( $synWarm, $synAction, [ 'id' => $synId, 'on' => true ] ) };
	}
	catch( \Throwable $e ) {
		$synAnswers[] = 'threw '. get_class( $e );
	}

	file_put_contents( $nbtype, $nbsaved );
	clearstatcache();
	$synBack = cfRequest( $n2where );
	$synRows[] = cfRows( $synBack, 'SELECT * FROM files_folders WHERE project = :p', [ 'p' => $synId ] ) === [] && cfRows( $synBack, 'SELECT * FROM files_downloads WHERE project = :p', [ 'p' => $synId ] ) === [] && cfRows( $synBack, 'SELECT COUNT(*) AS n FROM files_folders' )[0]['n'] === $nbrows;
}

// Told once that the projects cannot be read, the same request writes nothing more for them: the download and then the folder, in ONE request
$oneWarm = cfRequest( $n2where );
cfSignIn( $oneWarm, 'admin@example.org' );
$oneProject = cfProject( $oneWarm, (int) $n2a['id'], 'One request', false );
$oneId = (string) $oneProject['project']['id'];
\Nino\Modules\Crm\Projects::get( $oneWarm, $oneId );
file_put_contents( $nbtype, "<?php\nreturn [ 'model' => \n" );
clearstatcache();

try {
	$oneAnswers = [ cfAnswer( $oneWarm, 'crm-files/download', [ 'id' => $oneId, 'on' => true ] ), cfAnswer( $oneWarm, 'crm-files/folder-make', [ 'id' => $oneId ] ) ];
}
catch( \Throwable $e ) {
	$oneAnswers = [ 'threw '. get_class( $e ) ];
}

file_put_contents( $nbtype, $nbsaved );
clearstatcache();
$oneBack = cfRequest( $n2where );
check( 'a request that was told once that the projects cannot be read writes nothing more for them: the folder that follows the refused download in the same request is refused too, and no row is written', $oneAnswers === [ '503 crm_files_projects', '503 crm_files_projects' ] && cfRows( $oneBack, 'SELECT * FROM files_folders WHERE project = :p', [ 'p' => $oneId ] ) === [] && cfRows( $oneBack, 'SELECT * FROM files_downloads WHERE project = :p', [ 'p' => $oneId ] ) === [] );

// A database that fails is answered as a database that fails, and is no sign that the projects cannot be read
\Nino\Modules\Crm\Db::exec( $n2, 'ALTER TABLE project_states RENAME TO project_states_aside' );
$dbOpen = cfRequest( $n2where );
cfSignIn( $dbOpen, 'admin@example.org' );
$dbCard = cfAnswer( $dbOpen, 'crm-files/project', [ 'id' => $n2first[0] ] );
\Nino\Modules\Crm\Db::exec( $n2, 'ALTER TABLE project_states_aside RENAME TO project_states' );
check( 'a table of the core that cannot be read is the failure of the database - 500 crm_database - and not the answer that the projects cannot be read, and the request is not marked as one that could not read them', $dbCard === '500 crm_database' && ( $dbOpen['./crm-files/projects-unread'] ?? false ) === false );
ninoWarnings();

$synBack = cfRequest( $n2where );
check( 'a type file that is no php is a type that cannot be read: 503 for the folder, the download and the card of a project, the status cannot judge and its fix says so - no row is written or deleted, no folder is made for the project and nothing is left of the attempt', $synAnswers === [ '503 crm_files_projects', '503 crm_files_projects', '503 crm_files_projects', 'projects', 'projects' ] && $synRows === [ true, true, true, true, true ] && count( \Nino\Modules\Files\Store::folders( $synBack, cfGroup( $n2a ) ) ) === $synFolders );
$nbwarned = ninoWarnings();
check( 'what was said of it is what the kernel says of such a file, and nothing else', array_diff( array_unique( $nbwarned ), [ 'Invalid element php file \'/elements/crm-projects.php\'' ] ) === [] );

// Members learn nothing of a folder that is shut to them: no mail names a file of it, whatever the owner or the setting of Files says
$nmFree = cfBody( $n2, 'crm-files/folder-add', [ 'client' => (string) $n2a['id'], 'name' => 'Internal Notes' ] )['folder']['id'];
$nmHidden = cfFile( $n2, $nmFree, 'Secret.Plan.01.txt', 'PLAN', [ 'kind' => 'owner', 'id' => '' ], false, 'text/plain' );
$nmOpen = cfFile( $n2, $n2o[1], 'Visible.Plan.01.txt', 'PLAN', [ 'kind' => 'owner', 'id' => '' ], false, 'text/plain' );
$nmCount = count( $n2mails );
$nmChange = cfPost( $n2, 'crm-files/change', [ 'id' => $nmHidden['id'], 'visible' => true, 'notify' => true ] );
$nmNotify = cfPost( $n2, 'crm-files/notify', [ 'ids' => [ $nmHidden['id'] ], 'notify' => true ] );
$nmShut = count( $n2mails ) - $nmCount;
$nmControl = cfPost( $n2, 'crm-files/change', [ 'id' => $nmOpen['id'], 'visible' => true, 'notify' => true ] );
$nmSeen = array_slice( $n2mails, $nmCount );
check( 'a file that is made visible in a folder that is shut to the members is mailed to nobody - by the change, by the mail of the upload and by the mail of Files itself, which asks the hook of the folder for each recipient and says that it mailed none - and the mail of a file of an open project is sent, so that the silence is the folder\'s', $nmChange[0] === 200 && $nmChange[1]['mailed'] === 0 && $nmNotify[0] === 200 && $nmNotify[1]['mailed'] === 0 && $nmShut === 0
	&& $nmControl[0] === 200 && count( $nmSeen ) === 1 && $nmSeen[0]['to'] === 'ann@example.org' && str_contains( (string) $nmSeen[0]['body'], 'Visible.Plan.01.txt' ) );

// The folder of a hold is held against being renamed
\Nino\Callbacks::registerCallback( $hold, '/crm-files/held', [ \Nino\Modules\CrmFilesHold::class, 'callbackHeld' ] );
$hold['./cf/hold'] = [ 'mode' => 'hold', 'id' => $hf2 ];
$frRefused = cfAnswer( $hold, 'crm-files/folder-rename', [ 'id' => $hf2, 'name' => 'Renamed' ] );
$frName = \Nino\Modules\Files\Store::folder( $hold, $hf2 )['name'];
$hold['./cf/hold'] = [ 'mode' => 'none', 'id' => '' ];
check( 'a folder that a package holds is not renamed: 409 with the code of the package, and the folder has the name it had; where nothing holds it the rename is done', $frRefused === '409 crm_files_hold_approved' && $frName !== 'Renamed' && cfAnswer( $hold, 'crm-files/folder-rename', [ 'id' => $hf2, 'name' => 'Renamed' ] ) === '200 -' );

// A switch that is as it was is saved by an account that holds the permission of the CRM alone, and one that would change is refused without a change
$h2again = cfRequest( $h2where );
cfSignIn( $h2again, 'crm@example.org' );
$h2same = cfPost( $h2again, 'crm/notifications-save', [ 'files_members' => $h2before === true ? '1' : '0' ] );
check( 'the switch of Files that is saved as it was is no failure for an account that has the CRM only', $h2same[0] === 200 );
$warnedEnd = ninoWarnings();
check( 'nothing of this said a thing to the log of PHP', $warnedEnd === [] );

if( $warnedEnd !== [] )
	fwrite( STDERR, mb_substr( json_encode( $warnedEnd ), 0, 1500 ). "\n" );

require __DIR__. '/checks-hooks.php';

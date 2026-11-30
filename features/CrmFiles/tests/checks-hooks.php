<?php
declare(strict_types=1);

// The pins of what Files asks of the package and what the package asks of the core: the hooks '/files/folder-allowed' and '/files/held', the operations of Files that the actions call, the questions the test phase and the transactions ask, and the permission of
// Files where a form makes a folder. Run from the end of checks-main.php, in its scope: the processes of the suite, the signals and the helpers are the ones it defines

echo "The hooks Files asks, and what the package asks of the core\n";

[ $hkProject, $hkWhere ] = cfWorld( 'cf-hooks', [ 'crm-files-hold' ] );
$hk = cfRequest( $hkWhere );
cfSignIn( $hk, 'admin@example.org' );
$hkMails = [];
cfTransport( $hk, $hkMails );
$hkc = cfClient( $hk, [ 'name' => 'Hook Example' ] );
$hkGroup = cfGroup( $hkc );
$hkAnn = cfMember( $hk, $hkMails, 'ann', $hkGroup );
cfSignIn( $hk, 'admin@example.org' );
$hkp = cfProject( $hk, (int) $hkc['id'], 'Open Mix' );
$hkpId = (string) $hkp['project']['id'];
$hkFolder = \Nino\Modules\CrmFiles\Folders::of( $hk, $hkpId );
$hkUp = (string) cfBody( $hk, 'crm-files/upload-folder', [ 'client' => (string) $hkc['id'] ] )['folder']['id'];
$hkFree = (string) cfBody( $hk, 'crm-files/folder-add', [ 'client' => (string) $hkc['id'], 'name' => 'Internal Notes Of The Owner' ] )['folder']['id'];
$hkSong = cfFile( $hk, $hkFolder, 'Song.01.mp3', 'SONG' );
$hkNote = cfFile( $hk, $hkFree, 'Plan.01.txt', 'PLAN', [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' );
$hkHidden = cfFile( $hk, $hkFolder, 'Draft.01.mp3', 'DRAFT', [ 'kind' => 'owner', 'id' => '' ], false );
$hkStaff = \Nino\Modules\Files\Store::addFolder( $hk, 'staff', 'Staff' );
$hkStaffFile = cfFile( $hk, $hkStaff['id'], 'Staff.01.txt', 'STAFF', [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' );
ninoWarnings();

// What the member sees of the folders: the browser of Files asks the hook for each folder, and the folder that is shut is not named
cfAs( $hk, 'ann' );
$hkMember = \Nino\Modules\Members::current( $hk );
\Nino\Features::registerComponents( $hk );
$hkBrowser = \Nino\Html::renderHtml( $hk, '[files-browser]' );
$hkAsks = [];

foreach( [ 'browse', 'read', 'upload', 'notify' ] as $purpose )
	foreach( [ 'project' => $hkFolder, 'upload' => $hkUp, 'free' => $hkFree ] as $name => $id )
		$hkAsks[$purpose. ' '. $name] = \Nino\Modules\Files::folderAllowed( $hk, (array) \Nino\Modules\Files\Store::folder( $hk, $id ), $hkMember, $purpose );

cfAs( $hk, '' );
cfSignIn( $hk, 'admin@example.org' );
check( 'the folder of a client that no project names and that is no upload folder is not there for a member, whatever it asks - to list it, read a file of it, upload into it, be mailed about it - and the folder of an open project and the upload folder are',
	array_keys( array_filter( $hkAsks, static fn( bool $allowed ): bool => $allowed === false ) ) === [ 'browse free', 'read free', 'upload free', 'notify free' ] && $hkMember !== null );
check( 'the file browser of Files names no folder that is shut and no file in it, and draws the folders that are open with their files', str_contains( $hkBrowser, 'Open Mix' ) === true && str_contains( $hkBrowser, 'Song.01.mp3' ) === true && str_contains( $hkBrowser, 'Internal Notes' ) === false && str_contains( $hkBrowser, 'Plan.01.txt' ) === false
	&& str_contains( $hkBrowser, 'Draft.01.mp3' ) === false );

// A question that cannot be answered is a no: where the table that says which project names a folder cannot be read, the hook throws inside the package, and the folder of the project is no folder the member is told of
\Nino\Modules\Crm\Db::exec( $hk, 'ALTER TABLE files_folders RENAME TO files_folders_aside' );
cfAs( $hk, 'ann' );
$hkBlind = \Nino\Html::renderHtml( $hk, '[files-browser]' );
$hkBlindAsks = [];

foreach( [ 'browse', 'read', 'upload', 'notify' ] as $purpose )
	$hkBlindAsks[] = \Nino\Modules\Files::folderAllowed( $hk, (array) \Nino\Modules\Files\Store::folder( $hk, $hkFolder ), $hkMember, $purpose );

cfAs( $hk, '' );
cfSignIn( $hk, 'admin@example.org' );
\Nino\Modules\Crm\Db::exec( $hk, 'ALTER TABLE files_folders_aside RENAME TO files_folders' );
check( 'where the question whether a folder is open cannot be answered - the table of the folders of the projects cannot be read - the hook says no: the folder of the project is not listed, read, uploaded into or mailed about, and the folders that need no row are as they were',
	$hkBlindAsks === [ false, false, false, false ] && str_contains( $hkBlind, 'Open Mix' ) === false && str_contains( $hkBlind, 'Internal Notes' ) === false && \Nino\Modules\Files::folderAllowed( $hk, (array) \Nino\Modules\Files\Store::folder( $hk, $hkFolder ), $hkMember, 'browse' ) === true );
ninoWarnings();

// The mails of Files to the group name nothing of a shut folder: Files asks the hook for each recipient, and where no recipient is left it sends none and says so
$hkBefore = count( $hkMails );
$hkShut = \Nino\Modules\Files::change( $hk, $hkNote['id'], [ 'visible' => true ], true );
$hkNotified = \Nino\Modules\Files::notify( $hk, [ $hkNote['id'] ], true );
$hkOpen = \Nino\Modules\Files::change( $hk, $hkHidden['id'], [ 'visible' => true ], true );
check( 'the mail of Files to the group about a file of a folder that is shut goes to nobody - by the change and by the notice - and the one about a file of an open folder goes to the member: the silence is the folder\'s',
	is_array( $hkShut ) === true && $hkShut['mailed'] === 0 && is_array( $hkNotified ) === true && $hkNotified['mailed'] === 0 && count( $hkMails ) === $hkBefore + 1 && is_array( $hkOpen ) === true && $hkOpen['mailed'] === 1 && ( $hkMails[$hkBefore]['to'] ?? '' ) === 'ann@example.org' );

// The hook of Files that holds: asked INSIDE the write of Files, by every place that changes a file - the actions of the package and the panel of Files alike
$hk['./cf/hold'] = [ 'mode' => 'hold', 'id' => $hkSong['id'] ];
$hkDelete = \Nino\Modules\Files::deleteFile( $hk, $hkSong['id'] );
$hkVeto = \Nino\Modules\Files::veto( $hk );
$hkKept = $hk[\Nino\Modules\CrmFiles\Held::KEPT] ?? null;
$hk['./cf/hold'] = [ 'mode' => 'hold', 'id' => $hkFolder, 'asked' => [] ];
$hkMove = \Nino\Modules\Files::moveFolder( $hk, $hkFolder, 'staff' );
$hkMoveAsked = $hk['./cf/hold']['asked'][0] ?? [];
$hkRename = \Nino\Modules\Files::renameFolder( $hk, $hkFolder, 'Renamed By The Panel' );
$hkFolderDelete = \Nino\Modules\Files::deleteFolder( $hk, $hkFolder );
check( 'the panel of Files is held as the actions of the package are: a package that holds a file keeps it from Files\' own deletion, its sentence is the one Files says, and the package that held it is kept for the answer of an action with the code it gave',
	$hkDelete === 'held' && ( $hkVeto['why'] ?? '' ) === 'The approved version stays.' && ( $hkKept['code'] ?? '' ) === 'crm_files_hold_approved' && ( $hkKept['package'] ?? '' ) === 'crm-files-hold' && \Nino\Modules\Files::file( $hk, $hkSong['id'] ) !== null );
check( 'a folder of a client that a package holds is kept from being moved to another group, renamed and deleted by Files\' own operations, and the question about a move of the folder is the question about a move with no file and the group in to',
	$hkMove === 'held' && $hkRename === 'held' && $hkFolderDelete === 'held' && $hkMoveAsked === [ 'change' => 'move', 'op' => 'move', 'file' => null, 'folder' => $hkFolder, 'to' => 'staff' ] && \Nino\Modules\Files\Store::folder( $hk, $hkFolder )['name'] === 'Open Mix' && \Nino\Modules\Files\Store::folder( $hk, $hkFolder )['group'] === $hkGroup );

$hk['./cf/hold'] = [ 'mode' => 'hold', 'id' => '', 'asked' => [] ];
$hkStaffDelete = \Nino\Modules\Files::deleteFile( $hk, $hkStaffFile['id'] );
check( 'a file of a folder that is no client\'s is asked of no package of the CRM: the hook of the packages is not heard for it, and Files deletes it', is_array( $hkStaffDelete ) === true && $hk['./cf/hold']['asked'] === [] && \Nino\Modules\Files::file( $hk, $hkStaffFile['id'] ) === null );

// A move into a folder where the name is taken is ONE write of Files that asks for the move and for the new name: a package that holds the name keeps the file where it is, with its name
$hkClashTarget = \Nino\Modules\Files\Store::addFolder( $hk, $hkGroup, 'Clash Target' );
$hkClashOne = cfFile( $hk, $hkFolder, 'Clash.01.mp3', 'ONE' );
cfFile( $hk, $hkClashTarget['id'], 'Clash.01.mp3', 'TWO' );
$hk['./cf/hold'] = [ 'mode' => 'hold', 'id' => $hkClashOne['id'], 'only' => [ 'rename' ] ];
$hkClash = cfAnswer( $hk, 'crm-files/move', [ 'id' => $hkClashOne['id'], 'folder' => $hkClashTarget['id'] ] );
$hkClashStays = \Nino\Modules\Files::file( $hk, $hkClashOne['id'] );
$hk['./cf/hold'] = [ 'mode' => 'none', 'id' => '' ];
$hkClashFree = cfAnswer( $hk, 'crm-files/move', [ 'id' => $hkClashOne['id'], 'folder' => $hkClashTarget['id'] ] );
$hkClashMoved = \Nino\Modules\Files::file( $hk, $hkClashOne['id'] );
check( 'a file that is moved into a folder where its name is taken is moved and renamed in one write: a package that holds the name keeps it in its folder, with its name - 409 - and where nothing holds it the file comes as the next version',
	$hkClash === '409 crm_files_hold_approved' && $hkClashStays['folder'] === $hkFolder && $hkClashStays['name'] === 'Clash.01.mp3' && $hkClashFree === '200 -' && $hkClashMoved['folder'] === $hkClashTarget['id'] && $hkClashMoved['name'] === 'Clash.02.mp3' );

// A hold of a listener of Files that is none of this package's is the sentence Files kept and the code of the package of the folders, and what an action held before is no part of it
final class CfStrayHeld {

	public static function listen( array &$appData, mixed &$asked ): mixed {

		$asked['held'] = true;
		$asked['why'] = "A foreign\nhold.";

		return $asked;
	}
}

$hkForeign = $hk;
$hkForeign[\Nino\Modules\CrmFiles\Held::KEPT] = [ 'package' => 'crm-files-hold', 'why' => 'Stale.', 'code' => 'crm_files_hold_approved' ];
\Nino\Callbacks::registerCallback( $hkForeign, '/files/held', [ 'CfStrayHeld', 'listen' ] );
$hkForeignAnswer = cfPost( $hkForeign, 'crm-files/delete', [ 'id' => $hkSong['id'] ] );
check( 'a change that a listener of Files of no package of the CRM holds is answered 409 with the sentence Files kept and the code of this package - not the code and the sentence of an earlier hold of the request - and the file stays',
	$hkForeignAnswer[0] === 409 && ( $hkForeignAnswer[1]['code'] ?? '' ) === 'crm_files_held' && ( $hkForeignAnswer[1]['error'] ?? '' ) === 'A foreign hold.' && \Nino\Modules\Files::file( $hk, $hkSong['id'] ) !== null );

// A change that this package does not know is held where it is asked about a folder of a client: what cannot be judged is not given
$hkUnknown = [ 'op' => 'teleport', 'file' => null, 'folder' => (array) \Nino\Modules\Files\Store::folder( $hk, $hkFolder ), 'to' => '', 'name' => '', 'held' => false, 'why' => '' ];
\Nino\Modules\CrmFiles\Held::callbackFiles( $hk, $hkUnknown );
$hkUnknownStaff = [ 'op' => 'teleport', 'file' => null, 'folder' => (array) \Nino\Modules\Files\Store::folder( $hk, $hkStaff['id'] ), 'to' => '', 'name' => '', 'held' => false, 'why' => '' ];
\Nino\Modules\CrmFiles\Held::callbackFiles( $hk, $hkUnknownStaff );
check( 'a change that is none of those Files knows is held for a folder of a client, and passes for a folder that is no client\'s', $hkUnknown['held'] === true && $hkUnknown['why'] !== '' && $hkUnknownStaff['held'] === false );
$hk['./cf/hold'] = [ 'mode' => 'none', 'id' => '' ];

// The hook answers what a listener of no package that is on says by nothing: the answer of such a listener to the rows of a list and to the page of a link is not read
final class CfStrayRows {

	public static function listen( array &$appData, mixed &$asked ): mixed {

		$asked['packages']['crm-files-hold'] = array_fill_keys( (array) ( $asked['files'] ?? [] ), [ 'stray' => 1 ] );
		$asked['packages'][''] = array_fill_keys( (array) ( $asked['files'] ?? [] ), [ 'stray' => 2 ] );

		return $asked;
	}
}

\Nino\Callbacks::registerCallback( $hk, '/crm/files/rows', [ 'CfStrayRows', 'listen' ] );
$hkRows = cfBody( $hk, 'crm-files/list', [ 'folder' => $hkFolder ] );
unset( $hk['./nino/callbacks']['/crm/files/rows'] );
\Nino\Callbacks::registerCallback( $hk, '/crm/files/rows', [ \Nino\Modules\CrmFilesHold::class, 'callbackRows' ] );
check( 'what a listener that belongs to no package that is on says of the rows of a list is not read: no row has a part of it', $hkRows['list'] !== [] && array_unique( array_map( static fn( mixed $one ): int => count( (array) $one ), array_column( $hkRows['list'], 'packages' ) ) ) === [ 0 ] );
ninoWarnings();

// The permission of Files where a form makes a folder: an account that has the CRM alone is refused with the 403 of the guard - the project is taken back, no folder is made - and the actions of the package say the same
$hkCrm = $hk;
cfSignIn( $hkCrm, 'crm@example.org' );
$hkFoldersBefore = count( \Nino\Modules\Files\Store::folders( $hk, $hkGroup ) );
$hkTold = [ 'project' => $hkpId, 'posted' => [ 'crm-files' => [ 'folder' => true ] ], 'refusal' => null ];
\Nino\Modules\CrmFiles\Folders::callbackAdded( $hkCrm, $hkTold );
$hkNew = cfProject( $hkCrm, (int) $hkc['id'], 'By The Crm Alone' );
$hkClientTold = [ 'client' => (array) \Nino\Modules\Crm\Clients::get( $hk, (int) $hkc['id'] ), 'posted' => [ 'crm-files' => [ 'upload' => true ] ], 'answers' => [] ];
\Nino\Modules\CrmFiles\Folders::callbackClientAdded( $hkCrm, $hkClientTold );
$hkDenied = ninoVisit( $hkCrm, '/crm/api', 'POST', [ 'REMOTE_ADDR' => '127.0.0.1' ] );
\Nino\Modules\CrmFiles\Guard::refuse( $hkCrm, $hkDenied, 'denied' );
check( 'where the account lacks the permission of Files a form that asks for a folder is refused with 403 and the code of the folder, the project is taken back and no folder is made, nor the upload folder of a client; and what Files answers denied is the 403 not_allowed of the kernel',
	( $hkTold['refusal']['status'] ?? 0 ) === 403 && ( $hkTold['refusal']['code'] ?? '' ) === 'crm_files_folder_denied' && $hkNew === 'refused' && ( $hkClientTold['answers']['crm-files']['refused'] ?? '' ) === 'denied' && count( \Nino\Modules\Files\Store::folders( $hk, $hkGroup ) ) === $hkFoldersBefore
	&& \Nino\Modules\CrmFiles\Folders::make( $hkCrm, $hkpId ) === 'denied' && (int) $hkDenied['/nino/http/response']['statusCode'] === 403 && ( $hkDenied['/nino/http/response']['body']['code'] ?? '' ) === 'not_allowed' );
ninoWarnings();

// A run of the test phase that is not finished: nothing is made - no folder, no release, no row - and the answers say why. The row of the journal is the one the core keeps
$hkNowFolder = count( \Nino\Modules\Files\Store::folders( $hk, $hkGroup ) );
$hkPlain = cfProject( $hk, (int) $hkc['id'], 'No Folder Yet', false );
$hkSecond = cfClient( $hk, [ 'name' => 'Second Hook Example' ] );
$hkPlainId = (string) $hkPlain['project']['id'];
\Nino\Modules\Crm\Db::exec( $hk, 'INSERT INTO settings ( key, value ) VALUES ( :key, :value )', [ 'key' => \Nino\Modules\Crm\Wipe::JOURNAL, 'value' => '{}' ] );
$hk['./cf/hold'] = [ 'mode' => 'none', 'id' => '', 'asked' => [] ];
$hkWiping = [ 'make' => cfAnswer( $hk, 'crm-files/folder-make', [ 'id' => $hkPlainId ] ), 'add' => cfAnswer( $hk, 'crm-files/folder-add', [ 'client' => (string) $hkc['id'], 'name' => 'While Wiping' ] ), 'open' => cfAnswer( $hk, 'crm-files/download', [ 'id' => $hkPlainId, 'on' => true ] ), 'upload' => cfAnswer( $hk, 'crm-files/upload-folder', [ 'client' => (string) $hkSecond['id'] ] ) ];
$hkNothingMade = $hk['./cf/hold']['asked'] === [];
$hkMade = \Nino\Modules\Files\Store::addFolder( $hk, $hkGroup, 'Between' );
$hkAttach = \Nino\Modules\CrmFiles\Folders::attach( $hk, $hkPlainId, (int) $hkc['id'], $hkMade['id'], 'x' );
$hkClosed = cfAnswer( $hk, 'crm-files/download', [ 'id' => $hkPlainId, 'on' => false ] );
\Nino\Modules\Crm\Db::exec( $hk, 'DELETE FROM settings WHERE key = :key', [ 'key' => \Nino\Modules\Crm\Wipe::JOURNAL ] );
check( 'while a run of the test phase is not finished no folder is made for a project or a client, no download is opened and no row is written - each is answered 409 with its own code - no folder is made and deleted for it, the folder an attach had was deleted, and the download can still be closed',
	$hkNothingMade === true && $hkWiping === [ 'make' => '409 crm_files_wiping', 'add' => '409 crm_files_wiping', 'open' => '409 crm_files_wiping', 'upload' => '409 crm_files_wiping' ] && $hkAttach === 'wiping' && \Nino\Modules\Files\Store::folder( $hk, $hkMade['id'] ) === null && cfRows( $hk, 'SELECT * FROM files_folders WHERE project = :p', [ 'p' => $hkPlainId ] ) === []
	&& cfRows( $hk, 'SELECT * FROM files_downloads WHERE project = :p', [ 'p' => $hkPlainId ] ) === [] && $hkClosed === '200 -' && count( \Nino\Modules\Files\Store::folders( $hk, $hkGroup ) ) === $hkNowFolder
	&& cfAnswer( $hk, 'crm-files/folder-make', [ 'id' => $hkPlainId ] ) === '200 -' && cfAnswer( $hk, 'crm-files/download', [ 'id' => $hkPlainId, 'on' => true ] ) === '200 -' && cfAnswer( $hk, 'crm-files/upload-folder', [ 'client' => (string) $hkSecond['id'] ] ) === '200 -' );

// An opening the logbook refuses is no opening: the row is taken back with it, and the answer is the failure of the write of the files
$hkLogged = cfProject( $hk, (int) $hkc['id'], 'Logbook Refused', false );
$hkLoggedId = (string) $hkLogged['project']['id'];
$hkNoKind = $hk;
unset( $hkNoKind['./crm/logbook/kinds']['crm-files'] );
$hkNoLine = cfAnswer( $hkNoKind, 'crm-files/download', [ 'id' => $hkLoggedId, 'on' => true ] );
check( 'a download whose line the logbook refuses is not opened: 500 crm_files_write, no row of the download is left', $hkNoLine === '500 crm_files_write' && cfRows( $hk, 'SELECT * FROM files_downloads WHERE project = :p', [ 'p' => $hkLoggedId ] ) === [] );

// Two projects that name one folder: the removal of one leaves the folder to the other, empty or not
$hkTwin = cfProject( $hk, (int) $hkc['id'], 'Twin Of The Plain', false );
$hkTwinId = (string) $hkTwin['project']['id'];
$hkShared = \Nino\Modules\CrmFiles\Folders::of( $hk, $hkPlainId );
\Nino\Modules\Crm\Db::exec( $hk, 'INSERT INTO files_folders ( project, client_id, folder, since, by ) VALUES ( :p, :c, :f, :s, \'\' )', [ 'p' => $hkTwinId, 'c' => (int) $hkc['id'], 'f' => $hkShared, 's' => '2026-01-01T00:00:00Z' ] );
$hkRemoved = [ 'project' => $hkTwinId ];
\Nino\Callbacks::doCallbacks( $hk, '/crm/project/removed', $hkRemoved );
$hkFolderStays = \Nino\Modules\Files\Store::folder( $hk, $hkShared ) !== null && \Nino\Modules\CrmFiles\Folders::of( $hk, $hkPlainId ) === $hkShared;
$hkRemovedLast = [ 'project' => $hkPlainId ];
\Nino\Callbacks::doCallbacks( $hk, '/crm/project/removed', $hkRemovedLast );
check( 'the folder that two projects name goes with the removal of the last of them and not with the first: it is the other project\'s folder as long as that one is there', $hkFolderStays === true && \Nino\Modules\Files\Store::folder( $hk, $hkShared ) === null );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

// The uploads that were begun in the folders of a client that goes are taken with them - by the deletion of a client and by the test phase - and the upload begun in the folder of a client that stays is not
foreach( [ 'client' => 'the deletion of a client', 'wipe' => 'the test phase' ] as $kind => $what ) {

	[ $dw, $dwhere, $dc, $dpid, $dfolder ] = $fresh( 'cf-drop-'. $kind );
	$sc = cfClient( $dw, [ 'name' => 'Stays '. $kind ] );
	$sproject = cfProject( $dw, (int) $sc['id'], 'Stays' );
	$sfolder = \Nino\Modules\CrmFiles\Folders::of( $dw, (string) $sproject['project']['id'] );
	$dbegun = cfChunk( $dw, 'crm-files/upload', [ 'folder' => $dfolder, 'name' => 'Half.txt', 'size' => 8, 'upload' => '', 'index' => 0, 'count' => 2 ], cfPart( $dw, 'ABCD' ) );
	$sbegun = cfChunk( $dw, 'crm-files/upload', [ 'folder' => $sfolder, 'name' => 'Half.txt', 'size' => 8, 'upload' => '', 'index' => 0, 'count' => 2 ], cfPart( $dw, 'EFGH' ) );
	$begun = static fn(): array => [ count( glob( $dwhere. '/private/data/files/.upload/*.part' ) ?: [] ), count( glob( $dwhere. '/private/data/files/.upload/*.owner' ) ?: [] ) ];
	$before = $begun();

	if( $kind === 'client' )
		cfBody( $dw, 'crm-clients/delete', [ 'id' => (string) $dc['id'], 'confirm' => $dc['number'] ] );
	else
		cfBody( $dw, 'crm/wipe', [ 'confirm' => \Nino\Modules\Crm\Wipe::word( $dw ) ] );

	check( 'the uploads that were begun in the folders of a client that goes are taken with them by '. $what. ' - the part and the reservation Files keeps of it - and the one begun in the folder of a client that stays is not',
		$dbegun[0] === 200 && $sbegun[0] === 200 && $before === [ 2, 2 ] && $begun() === ( $kind === 'client' ? [ 1, 1 ] : [ 0, 0 ] ) );
}

// A run of the step that stops after the folders went - a folder comes into the group of the client meanwhile, as the panel of Files can make one for a group that has members - and is pressed a second time: the uploads that were begun are taken by the first run, which
// still knows the ids of the folders, and nothing of them is left for the second
foreach( [ 'client' => 'the deletion of a client', 'wipe' => 'the test phase' ] as $kind => $what ) {

	[ $rw, $rwhere, $rc, $rpid, $rfolder ] = $fresh( 'cf-retry-'. $kind );
	cfFile( $rw, $rfolder, 'Retry.01.mp3', 'R' );
	$begun = cfChunk( $rw, 'crm-files/upload', [ 'folder' => $rfolder, 'name' => 'Half.txt', 'size' => 8, 'upload' => '', 'index' => 0, 'count' => 2 ], cfPart( $rw, 'ABCD' ) );
	$parts = static fn(): int => count( glob( $rwhere. '/private/data/files/.upload/*' ) ?: [] );
	$before = $parts();
	$late = 0;
	\Nino\Callbacks::registerCallback( $rw, '/files/delete', static function( array &$appData, array &$entry ) use ( &$late, $rc ): void {

		// The first file that goes: a folder comes into the group after the folders were deleted, before the step looks whether any is left
		if( $late++ === 0 )
			\Nino\Modules\Files\Store::addFolder( $appData, cfGroup( $rc ), 'Late' );
	} );
	$word = $kind === 'wipe' ? \Nino\Modules\Crm\Wipe::word( $rw ) : '';
	$first = $kind === 'client' ? cfPost( $rw, 'crm-clients/delete', [ 'id' => (string) $rc['id'], 'confirm' => $rc['number'] ] ) : cfPost( $rw, 'crm/wipe', [ 'confirm' => $word ] );
	$afterFirst = $parts();
	$second = $kind === 'client' ? cfPost( $rw, 'crm-clients/delete', [ 'number' => $rc['number'], 'confirm' => $rc['number'] ] ) : cfPost( $rw, 'crm/wipe', [ 'confirm' => $word ] );
	unset( $rw['./files/store/parsed'] );
	check( 'where the step that deletes the folders of a client stops after they went and is pressed a second time, the uploads that were begun are gone after the first run and nothing of them is left after the second - by '. $what. ' - and the folders and the mark of the group are gone after the second',
		$begun[0] === 200 && $before >= 2 && $first[0] !== 200 && $afterFirst === 0 && $second[0] === 200 && $parts() === 0 && \Nino\Modules\Files\Store::folders( $rw, cfGroup( $rc ) ) === [] && cfRows( $rw, 'SELECT * FROM files_closing' ) === [] );
}

check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

<?php
declare(strict_types=1);

// The approval of a version, in one process: the route, the record, the mail, the protection, the action, the first screen, the deletion of a client

use Nino\Modules\CrmMediareview\Approval;
use Nino\Modules\Crm\Records;
use Nino\Modules\Crm\Settings;

if( ( $argv[1] ?? '' ) === 'worker' )
	return;

echo "The approval of a customer\n";

$mails = [];
[ $web, $where, $ada, $bea, $mix, $folder, $files, $ann, $bob ] = mrApprovalWorld( 'mr-approval', $mails );
check( 'the world is there: two members are signed in and the route of the approval is entered with the portal', $ann['signed'] === true && $bob['signed'] === true && isset( $web['/nino/http/routes']['POST://.crm/mediareview/approve'] ) === true );
check( 'the kind of the record and the kind of the entry of the logbook are entered', isset( Records::kinds( $web )['approval'] ) === true && \Nino\Modules\Crm\Logbook::kindOf( $web, 'crm-mediareview', 'approved' ) === true );

cfBody( $web, 'crm-files/download', [ 'id' => $mix, 'on' => true ] );
cfAs( $web, 'ann' );
$songOne = $files['one']['id'];
$mails = [];
[ $status, $location ] = mrApprove( $web, mrForm( $web, $mix, $songOne, "  Sounds <b>good</b>\r\nThank you  " ) );
$list = Approval::ofProject( $web, $mix );
$record = cfRows( $web, 'SELECT * FROM records WHERE kind = :k', [ 'k' => 'approval' ] );
check( 'a member of the client approves a version: a 303 to the page of the portal with the file and the state approved, and one approval that holds the file, the title, the version, the SHA-256, the project and the note as it was written down',
	$status === 303 && $location === '/portal/projects?project='. $mix. '&tab=preview&file='. $songOne. '&review='. $songOne. '&approval-state=approved' && count( $list ) === 1 && $list[0]['file'] === $songOne && $list[0]['title'] === 'Song' && $list[0]['version'] === '01' && $list[0]['name'] === 'Song.01.mp3'
	&& $list[0]['sha256'] === hash( 'sha256', 'SONG-ONE' ) && $list[0]['project'] === $mix && $list[0]['note'] === "Sounds <b>good</b>\nThank you" && $list[0]['member']['id'] === $ann['id'] && $list[0]['member']['email'] === 'ann@example.org' && $list[0]['client_id'] === (int) $ada['id'] );
check( 'the record is of the kind approval, about the file, with the purpose title, the address and the browser of the request, and a hash of what the page showed',
	count( $record ) === 1 && $record[0]['thing'] === 'file' && $record[0]['thing_id'] === $songOne && $record[0]['purpose'] === 'title' && $record[0]['origin'] === 'crm-mediareview' && $record[0]['ip'] === '127.0.0.1' && $record[0]['sha256'] === hash( 'sha256', $record[0]['shown'] )
	&& ( json_decode( $record[0]['shown'], true )['file']['sha256'] ?? '' ) === hash( 'sha256', 'SONG-ONE' ) );
$entry = cfRows( $web, 'SELECT * FROM logbook WHERE kind = :k', [ 'k' => 'approved' ] );
check( 'the logbook has one entry of the kind approved, of the source of the package, for the client and the project', count( $entry ) === 1 && $entry[0]['source'] === 'crm-mediareview' && (int) $entry[0]['client_id'] === (int) $ada['id'] && $entry[0]['project'] === $mix );
check( 'the mail to the owner is queued under the key of the approval and is not sent in the request', $mails === [] && \Nino\Mail::state( $web, 'crm-mediareview/approval-'. $list[0]['id'] ) !== \Nino\Mail::STATE_UNKNOWN );
\Nino\Mail::deliverQueued( $web, 100 );
$body = (string) ( $mails[0]['body'] ?? '' );
check( 'the outbox delivers it once to the contact address of the company, with the reply going to the member and a subject that names the version; the note is shown escaped, with its line break',
	count( $mails ) === 1 && $mails[0]['to'] === 'owner@example.org' && ( $mails[0]['replyTo'] ?? '' ) === 'ann@example.org' && str_contains( (string) $mails[0]['subject'], 'Song v01' ) === true && str_contains( $body, 'Sounds &lt;b&gt;good&lt;/b&gt;<br>Thank you' ) === true && str_contains( $body, '<b>good' ) === false
	&& preg_match( '/\[\[(heading|intro|label-file|label-project|label-client|label-who|label-note|cta|notice|file|project|client|who|note)\]\]/', $body ) === 0 && str_contains( $body, '/crm#project-'. $mix. '-files' ) === true );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

// --- Who may not, and what is no version ------------------------------------------------------------------------------------

echo "Who may not, and what may not be approved\n";

$count = count( Approval::all( $web )[$mix] ?? [] );
$answers = [];

foreach( [ 'a visitor' => [ '', $files['two']['id'] ], 'a member of another client' => [ 'bob', $files['two']['id'] ], 'an id that is none' => [ 'ann', 'aaaaaaaaaaaa' ], 'an id that is no id' => [ 'ann', '../x' ],
	'a file of the site' => [ 'ann', $files['staff']['id'] ], 'a file of another client' => [ 'ann', $files['bea']['id'] ] ] as $who => [ $as, $id ] ) {

	cfAs( $web, $as );
	$request = cfServe( $web, '/.crm/mediareview/approve', 'POST', [ 'project' => $mix, 'file' => $id, 'shown' => str_repeat( 'a', 64 ), 'note' => '' ] );
	$response = $request['/nino/http/response'];
	$answers[$who] = [ (int) $response['statusCode'], (string) ( $response['body'] ?? '' ), (string) ( $response['header']['Cache-Control'] ?? '' ), (string) ( $response['header']['Location'] ?? '' ) ];
}

check( 'a visitor, a member of another client, an id that is none, an id that is no id, a file of the site and a file of another client are ONE answer: 404, the same text, kept by no cache, and nothing is written',
	count( array_unique( array_map( 'json_encode', $answers ) ) ) === 1 && $answers['a visitor'][0] === 404 && str_contains( $answers['a visitor'][2], 'no-store' ) === true && $answers['a visitor'][3] === '' && count( Approval::all( $web )[$mix] ?? [] ) === $count );

// An upload of a member of another client that lies in the folder: the account sees it and is no member of the group
$guestFile = cfFile( $web, $folder, 'Guest.mp3', 'GUEST', [ 'kind' => 'member', 'id' => $bob['id'] ] );
cfAs( $web, 'bob' );
$request = cfServe( $web, '/.crm/mediareview/approve', 'POST', [ 'project' => $mix, 'file' => $guestFile['id'], 'shown' => str_repeat( 'a', 64 ), 'note' => '', 'script' => '1' ] );
check( 'an account that reads a file of the folder of another client and is no member of its group is a guest: for the script of the portal 409 crm_mediareview_guest, and nothing is written',
	(int) $request['/nino/http/response']['statusCode'] === 409 && ( $request['/nino/http/response']['body']['code'] ?? '' ) === 'crm_mediareview_guest' && count( Approval::all( $web )[$mix] ?? [] ) === $count );
$form = cfServe( $web, '/.crm/mediareview/approve', 'POST', [ 'project' => $mix, 'file' => $guestFile['id'], 'shown' => str_repeat( 'a', 64 ), 'note' => '' ] );
$to = (string) ( $form['/nino/http/response']['header']['Location'] ?? '' );
check( 'the same post of a form that was sent without the script is a 303 to the page of the file with the approval state guest, and nothing is written', (int) $form['/nino/http/response']['statusCode'] === 303 && str_contains( $to, 'approval-state=guest' ) === true && str_contains( $to, 'review='. $guestFile['id'] ) === true && count( Approval::all( $web )[$mix] ?? [] ) === $count );

cfAs( $web, 'ann' );
$states = [];

foreach( [ 'a text file' => $files['text'], 'a final file' => $files['final'], 'a file without bytes' => $files['bare'] ] as $what => $one ) {
	$form = [ 'project' => $mix, 'file' => $one['id'], 'shown' => str_repeat( 'b', 64 ), 'note' => '' ];
	$states[$what] = mrApprovalState( mrApprove( $web, $form )[1] );
}

check( 'a file that is no audio or video file, a final file and a file whose bytes are not on the server are invalid, and nothing is written', array_values( array_unique( $states ) ) === [ 'invalid' ] && count( Approval::all( $web )[$mix] ?? [] ) === $count );

$states = [];
$form = mrForm( $web, $mix, $files['free']['id'] );
$states['the project of another client'] = mrApprovalState( mrApprove( $web, [ 'project' => '00099' ] + $form )[1] );
$states['no project'] = mrApprovalState( mrApprove( $web, [ 'project' => '' ] + $form )[1] );
$states['an array'] = mrApprovalState( mrApprove( $web, [ 'project' => [ $mix ] ] + $form )[1] );
check( 'a project that is none of the folder of the file - one that is not there, none, or an array - is invalid', array_values( array_unique( $states ) ) === [ 'invalid' ] && count( Approval::all( $web )[$mix] ?? [] ) === $count );

[ $status, $location ] = mrApprove( $web, mrForm( $web, $mix, $songOne ) );
check( 'a version that was approved is invalid for a second approval, and keeps its one record', $status === 303 && mrApprovalState( $location ) === 'invalid' && count( Approval::all( $web )[$mix] ?? [] ) === $count );

$form = mrForm( $web, $mix, $files['free']['id'] );
[ , $location ] = mrApprove( $web, [ 'shown' => hash( 'sha256', 'else' ) ] + $form );
[ , $none ] = mrApprove( $web, [ 'shown' => '' ] + $form );
[ , $array ] = mrApprove( $web, [ 'shown' => [ 'x' ] ] + $form );
[ , $other ] = mrApprove( $web, [ 'shown' => mrForm( $web, $mix, $files['clip']['id'] )['shown'] ] + $form );
check( 'a form that shows another version than the file is at the time of the post - a wrong hash, none, an array, the hash of another file - is changed, and nothing is written', [ mrApprovalState( $location ), mrApprovalState( $none ), mrApprovalState( $array ), mrApprovalState( $other ) ] === [ 'changed', 'changed', 'changed', 'changed' ] && count( Approval::all( $web )[$mix] ?? [] ) === $count );

$long = str_repeat( 'x', Approval::NOTE + 1 );
[ , $tooLong ] = mrApprove( $web, [ 'note' => $long ] + $form );
[ , $array ] = mrApprove( $web, [ 'note' => [ 'x' ] ] + $form );
[ , $bad ] = mrApprove( $web, [ 'note' => "\xC3\x28" ] + $form );
check( 'a note that is longer than the bound, an array and bytes that are no UTF-8 are the state note, and nothing is written', [ mrApprovalState( $tooLong ), mrApprovalState( $array ), mrApprovalState( $bad ) ] === [ 'note', 'note', 'note' ] && count( Approval::all( $web )[$mix] ?? [] ) === $count );

$expired = mrApprove( $web, $form, false );
check( 'a post without the token of the form is a 303 with the state expired, and writes nothing', $expired[0] === 303 && mrApprovalState( $expired[1] ) === 'expired' && count( Approval::all( $web )[$mix] ?? [] ) === $count );

cfAs( $web, 'ann' );
$get = cfServe( $web, '/.crm/mediareview/approve?project='. $mix. '&file='. $files['free']['id'], 'GET' );
check( 'the route answers only a post: a get is no approval, whoever sends it, and nothing is written', in_array( (int) $get['/nino/http/response']['statusCode'], [ 404, 405 ], true ) === true && Approval::approved( $web, $files['free']['id'] ) === false );

// A file whose bytes are gone from the disk with no word of it in the index, a run of the test phase that is not finished, and a member that is asked about another client than its own
$vanished = cfFile( $web, $folder, 'Vanished.mp3', 'VANISHED' );
unlink( (string) \Nino\Modules\Files\Store::path( $web, $vanished['id'] ) );
[ , $location ] = mrApprove( $web, mrForm( $web, $mix, $vanished['id'] ) );
check( 'a file whose bytes are not on the disk is invalid, whatever the index says of it', mrApprovalState( $location ) === 'invalid' && Approval::approved( $web, $vanished['id'] ) === false );
\Nino\Modules\Crm\Db::exec( $web, 'INSERT INTO settings ( key, value ) VALUES ( :k, :v )', [ 'k' => \Nino\Modules\Crm\Wipe::JOURNAL, 'v' => '{}' ] );
[ , $location ] = mrApprove( $web, mrForm( $web, $mix, $files['free']['id'] ) );
\Nino\Modules\Crm\Db::exec( $web, 'DELETE FROM settings WHERE key = :k', [ 'k' => \Nino\Modules\Crm\Wipe::JOURNAL ] );
check( 'while a run of the test phase is not finished nothing is approved: invalid, asked inside the write lock, and nothing is written', mrApprovalState( $location ) === 'invalid' && Approval::approved( $web, $files['free']['id'] ) === false );
$memberOfAda = [ 'id' => $ann['id'], 'email' => 'ann@example.org', 'name' => 'Ann', 'group' => cfGroup( $ada ) ];
$asked = Approval::approve( $web, $memberOfAda, (array) \Nino\Modules\Crm\Clients::get( $web, (int) $bea['id'] ), $files['free']['id'], $mix, Approval::hash( (array) \Nino\Modules\CrmFiles\Scope::get( $web, $mix ), (array) \Nino\Modules\Files::file( $web, $files['free']['id'] ) ), '', [] );
check( 'a member who is asked about with the client of another is a guest: the account is of the group of one client and the version lies in the folder of the other', $asked['state'] === 'guest' && Approval::approved( $web, $files['free']['id'] ) === false );

$exact = str_repeat( 'é', Approval::NOTE );
$clipForm = mrForm( $web, $mix, $files['clip']['id'], $exact );
[ , $location ] = mrApprove( $web, $clipForm );
check( 'a note of exactly the bound, in multibyte characters, is kept whole; a video file is approved', mrApprovalState( $location ) === 'approved' && Approval::ofFile( Approval::ofProject( $web, $mix ), $files['clip']['id'] )['note'] === $exact );

// The next version of a title is approved on its own; an older one after that is not
[ , $location ] = mrApprove( $web, mrForm( $web, $mix, $files['two']['id'] ) );
$older = cfFile( $web, $folder, 'Song.00.mp3', 'SONG-ZERO' );
[ , $olderState ] = mrApprove( $web, mrForm( $web, $mix, $older['id'] ) );
check( 'the next version of a title that was approved can be approved as well - the newest approval of the title is the one a list shows - and a version older than an approved one is invalid',
	mrApprovalState( $location ) === 'approved' && mrApprovalState( $olderState ) === 'invalid' && Approval::ofTitle( Approval::ofProject( $web, $mix ), [ 'versions' => [ [ 'id' => $songOne ], [ 'id' => $files['two']['id'] ] ] ] )['file'] === $files['two']['id'] );

// A project that is done takes no approval
\Nino\Elements::updateElement( $web, \Nino\Modules\Crm\Projects::TYPE. '/'. $mix, [ 'done' => true ], '*' );
[ , $location ] = mrApprove( $web, mrForm( $web, $mix, $files['free']['id'] ) );
\Nino\Elements::updateElement( $web, \Nino\Modules\Crm\Projects::TYPE. '/'. $mix, [ 'done' => false ], '*' );
check( 'a project that is done takes no approval: invalid', mrApprovalState( $location ) === 'invalid' );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

// --- The mail does not come --------------------------------------------------------------------------------------------------

echo "The mail that does not come\n";

\Nino\Html::addFills( $web, [ '[[/project/company/contact/email]]' => '' ], '*' );
[ , $location ] = mrApprove( $web, mrForm( $web, $mix, $files['free']['id'] ) );
$warned = ninoWarnings();
check( 'a mail that cannot be made is a warning and the state nomail: the approval is kept', mrApprovalState( $location ) === 'nomail' && Approval::approved( $web, $files['free']['id'] ) === true && count( $warned ) === 1 && str_contains( $warned[0], 'contact address' ) === true );
\Nino\Html::addFills( $web, [ '[[/project/company/contact/email]]' => 'owner@example.org' ], '*' );

// A mail that throws in the making - a render that breaks, not a word that is missing - is no fault of the approval: it is kept and the customer is told nomail
$break = true;
\Nino\Callbacks::registerCallback( $web, '/nino/html/render', static function( array &$appData, mixed &$html ) use ( &$break ): mixed {

	if( $break === true && is_string( $html ) === true && str_contains( $html, 'overflow-wrap:anywhere' ) === true )
		throw new \RuntimeException( 'the render breaks' );

	return $html;
} );
$thrown = cfFile( $web, $folder, 'Thrown.mp3', 'THROWN' );
try {
	[ $status, $location ] = mrApprove( $web, mrForm( $web, $mix, $thrown['id'] ) );
}
catch( \Throwable $e ) {
	[ $status, $location ] = [ 0, '' ];
}

$break = false;
check( 'a mail that throws is a warning and the state nomail: a 303, and the approval is kept', $status === 303 && mrApprovalState( $location ) === 'nomail' && Approval::approved( $web, $thrown['id'] ) === true && count( ninoWarnings() ) === 1 );

// --- The protection ---------------------------------------------------------------------------------------------------------

echo "What keeps an approved version as it is\n";

cfSignIn( $web, 'admin@example.org' );
$spareFile = cfFile( $web, $folder, 'Spare.mp3', 'SPARE' );
$elsewhere = cfProject( $web, (int) $ada['id'], 'Other' );
$target = [ 'id' => \Nino\Modules\CrmFiles\Folders::of( $web, (string) $elsewhere['project']['id'] ) ];
$held = [
	'delete' => cfAnswer( $web, 'crm-files/delete', [ 'id' => $songOne ] ),
	'move'   => cfAnswer( $web, 'crm-files/move', [ 'id' => $songOne, 'folder' => $target['id'] ] ),
	'rename' => cfAnswer( $web, 'crm-files/rename', [ 'id' => $songOne, 'name' => 'Other.01.mp3' ] ),
];
$still = \Nino\Modules\Files::file( $web, $songOne );
// The sentence of the refusal is the word of the surface of the package in the language of the request
$heldWhy = (string) ( ( include __DIR__. '/../Surface/text/de_DE.php' )['mediareview.held-approved'] ?? '' );
check( 'an approved version is not deleted, moved or renamed: 409 crm_mediareview_approved for each, with a sentence, and the file stays where it is with its name',
	array_values( array_unique( $held ) ) === [ '409 crm_mediareview_approved' ] && $still !== null && $still['folder'] === $folder && $still['name'] === 'Song.01.mp3' && trim( $heldWhy ) !== '' && ( cfPost( $web, 'crm-files/delete', [ 'id' => $songOne ] )[1]['error'] ?? '' ) === $heldWhy );
$spareAnswers = [ cfAnswer( $web, 'crm-files/rename', [ 'id' => $spareFile['id'], 'name' => 'Spare2.01.mp3' ] ), cfAnswer( $web, 'crm-files/move', [ 'id' => $spareFile['id'], 'folder' => $target['id'] ] ), cfAnswer( $web, 'crm-files/delete', [ 'id' => $spareFile['id'] ] ) ];
check( 'a version nobody approved is renamed, moved and deleted as before', $spareAnswers === [ '200 -', '200 -', '200 -' ] && \Nino\Modules\Files::file( $web, $spareFile['id'] ) === null );
check( 'the bytes of an approved version can still be removed from the server: the evidence keeps the SHA-256 of the version', cfAnswer( $web, 'crm-files/remove', [ 'id' => $files['two']['id'] ] ) === '200 -' && Approval::approved( $web, $files['two']['id'] ) === true );

$project = \Nino\Modules\Crm\Projects::held( $web, $mix, 'delete' );
$client = \Nino\Modules\Crm\Projects::held( $web, $mix, 'client' );
check( 'a project with an approval is held for its deletion and for another client, by the package, with the code of each', $project !== null && $project['key'] === 'crm-mediareview' && $project['delete_code'] === 'crm_project_approved' && $client !== null && $client['client_code'] === 'crm_mediareview_project_client'
	&& \Nino\Modules\Crm\Projects::held( $web, (string) \Nino\Modules\Crm\Projects::list( $web, (string) $bea['number'] )[0]['id'], 'delete' ) === null );

// The hook, asked in forms it does not know, says nothing; asked of what it knows it answers and nothing else
$odd = [ 'change' => 'remove', 'file' => $files['one'], 'held' => false ];
\Nino\Modules\CrmMediareview\Protect::callbackHeld( $web, $odd );
$none = [ 'change' => 'delete', 'file' => null, 'held' => false ];
\Nino\Modules\CrmMediareview\Protect::callbackHeld( $web, $none );
$junk = 'junk';
\Nino\Modules\CrmMediareview\Protect::callbackHeld( $web, $junk );
check( 'the hook does not hold a change of the bytes, a change of a folder, or a question it does not know', $odd['held'] === false && $none['held'] === false && $junk === 'junk' );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

// FAIL CLOSED: where the approvals cannot be read the file is held
$spare = [];
$mine = mrApprovalWorld( 'mr-approval-broken', $spare );
$broken = $mine[0];
$brokenFile = $mine[6]['free']['id'];
\Nino\Modules\Crm\Db::exec( $broken, 'ALTER TABLE records RENAME TO records_away' );
$answer = cfPost( $broken, 'crm-files/delete', [ 'id' => $brokenFile ] );
ninoWarnings();
check( 'where the approvals cannot be read the question of the hook throws and CRM files holds the file: 409, and the file stays', $answer[0] === 409 && \Nino\Modules\Files::file( $broken, $brokenFile ) !== null );
\Nino\Modules\Crm\Db::exec( $broken, 'ALTER TABLE records_away RENAME TO records' );
check( 'and where the approvals can be read, the same file is deleted', cfAnswer( $broken, 'crm-files/delete', [ 'id' => $brokenFile ] ) === '200 -' );
ninoWarnings();

// FAIL CLOSED: where the projects cannot be told the approved file stays held
$spare = [];
[ $pw, $pwhere, $pada, $pbea, $pmix, $pfolder, $pfiles ] = mrApprovalWorld( 'mr-approval-projects', $spare );
cfBody( $pw, 'crm-files/download', [ 'id' => $pmix, 'on' => true ] );
cfAs( $pw, 'ann' );
$pone = $pfiles['one']['id'];
mrApprove( $pw, mrForm( $pw, $pmix, $pone ) );
cfSignIn( $pw, 'admin@example.org' );
$typeFile = $pwhere. '/private/elements/crm-projects.php';
rename( $typeFile, $typeFile. '.away' );
$pw2 = cfRequest( $pwhere );
cfSignIn( $pw2, 'admin@example.org' );
$unreadable = cfAnswer( $pw2, 'crm-files/delete', [ 'id' => $pone ] );
file_put_contents( $typeFile, "<?php return 'junk';" );
$pw3 = cfRequest( $pwhere );
cfSignIn( $pw3, 'admin@example.org' );
$junked = cfAnswer( $pw3, 'crm-files/delete', [ 'id' => $pone ] );
unlink( $typeFile );
rename( $typeFile. '.away', $typeFile );
ninoWarnings();
check( 'where the type of the projects is missing or is no list, the project of an approval cannot be told and the approved file stays held: 409 crm_files_held, and the file is there', $unreadable === '409 crm_files_held' && $junked === '409 crm_files_held' && \Nino\Modules\Files::file( $pw2, $pone ) !== null );

// --- The comments --------------------------------------------------------------------------------------------------------------

echo "The comments of an approved version\n";

cfAs( $web, 'ann' );
$before = count( cfRows( $web, 'SELECT * FROM media_comments' ) );
$request = cfServe( $web, '/.crm/mediareview/comment', 'POST', [ 'file' => $songOne, 'text' => 'Too late', 'script' => '1' ] );
check( 'a version that was approved takes no comment of the customer: for the script of the portal 409 crm_mediareview_closed, and nothing is written', (int) $request['/nino/http/response']['statusCode'] === 409 && ( $request['/nino/http/response']['body']['code'] ?? '' ) === 'crm_mediareview_closed' && count( cfRows( $web, 'SELECT * FROM media_comments' ) ) === $before );
check( 'the comments of a member are closed in the transaction, too: add() says closed for a member and writes nothing', \Nino\Modules\CrmMediareview\Comments::add( $web, $songOne, [ 'kind' => 'member', 'id' => $ann['id'], 'group' => cfGroup( $ada ) ], null, 'Late', '', '' ) === 'closed' && count( cfRows( $web, 'SELECT * FROM media_comments' ) ) === $before );
cfSignIn( $web, 'admin@example.org' );
$open = \Nino\Modules\CrmMediareview\Comments::add( $web, $files['final']['id'], [ 'kind' => 'owner', 'id' => '' ], null, 'Owner says', '', '' );
check( 'the owner goes on on an approved file: the comments are read and an owner comment is written', is_array( $open ) === true && cfAnswer( $web, 'crm-mediareview/comments', [ 'file' => $songOne ] ) === '200 -' && is_array( \Nino\Modules\CrmMediareview\Comments::add( $web, $songOne, [ 'kind' => 'owner', 'id' => '' ], null, 'Noted', '', '' ) ) === true );
$comments = cfBody( $web, 'crm-mediareview/comments', [ 'file' => $songOne ] );
check( 'the answer of the comments says the file is approved, by whom and when', ( $comments['approval']['id'] ?? 0 ) === Approval::ofFile( Approval::ofProject( $web, $mix ), $songOne )['id'] && ( $comments['approval']['member']['email'] ?? '' ) === 'ann@example.org' && ( $comments['closed'] ?? null ) !== false );

// --- The action of the owner ------------------------------------------------------------------------------------------------

echo "The approvals of the owner\n";

$answer = cfBody( $web, 'crm-mediareview/approvals', [ 'project' => $mix ] );
$byFile = array_column( (array) ( $answer['approvals'] ?? [] ), null, 'file' );
check( 'the approvals of a project are listed, the newest first, each with what the record keeps and whether the file is there, under what name, without bytes, and still the version that was approved - and with no address and no browser',
	( $answer['project'] ?? '' ) === $mix && count( $answer['approvals'] ) === 5 && $answer['approvals'][0]['id'] > $answer['approvals'][1]['id'] && $byFile[$songOne]['current'] === [ 'exists' => true, 'name' => 'Song.01.mp3', 'gone' => false, 'same' => true ]
	&& $byFile[$files['two']['id']]['current']['gone'] === true && isset( $byFile[$songOne]['ip'] ) === false && isset( $byFile[$songOne]['agent'] ) === false && isset( $answer['titles']['approved'], $answer['titles']['open'] ) === true );
$openBefore = $answer['titles']['open'];
cfFile( $web, $folder, 'Hidden.mp3', 'HIDDEN', [ 'kind' => 'owner', 'id' => '' ], false );
$counted = cfBody( $web, 'crm-mediareview/approvals', [ 'project' => $mix ] );
check( 'a file the customer cannot see is no open title: the number does not change with an invisible version', $counted['titles']['open'] === $openBefore && $counted['index'] === true );
check( 'a project that is none, one that is not there and an id that is no id are one answer: 404 crm_mediareview_project',
	array_unique( [ cfAnswer( $web, 'crm-mediareview/approvals', [ 'project' => '00099' ] ), cfAnswer( $web, 'crm-mediareview/approvals', [ 'project' => '' ] ), cfAnswer( $web, 'crm-mediareview/approvals', [ 'project' => '../x' ] ) ] ) === [ '404 crm_mediareview_project' ] );
check( 'there is no action that gives, changes or deletes an approval', array_values( array_filter( array_keys( \Nino\Modules\Crm\Api::actions( $web ) ), static fn( string $name ): bool => str_starts_with( $name, 'crm-mediareview/' ) && str_contains( $name, 'approv' ) ) ) === [ 'crm-mediareview/approvals' ] );
cfSignIn( $web, 'plain@example.org' );
check( 'an account without the permission of the CRM is refused', str_starts_with( cfAnswer( $web, 'crm-mediareview/approvals', [ 'project' => $mix ] ), '40' ) === true );
cfSignIn( $web, 'admin@example.org' );

// An index that is not there, or cannot be read, says nothing of the files: no number and no word of whether a file is there - the approvals are told as the core has them
$indexFile = $where. '/private/data/files.php';
$keptIndex = (string) file_get_contents( $indexFile );
file_put_contents( $indexFile, '<?php this is not php' );
$broken = cfRequest( $where );
cfSignIn( $broken, 'admin@example.org' );
$unreadable = cfAnswer( $broken, 'crm-mediareview/approvals', [ 'project' => $mix ] );
unlink( $indexFile );
$missing = cfRequest( $where );
cfSignIn( $missing, 'admin@example.org' );
$none = cfBody( $missing, 'crm-mediareview/approvals', [ 'project' => $mix ] );
file_put_contents( $indexFile, $keptIndex );
check( 'where the index of Files cannot be read the action says 503; where it is not there while approvals name files it says index false and carries the approvals alone: no current, no titles',
	$unreadable === '503 crm_files_index' && $none['index'] === false && count( $none['approvals'] ) === 5 && isset( $none['titles'] ) === false && isset( $none['approvals'][0]['current'] ) === false);
ninoWarnings();

// --- The first screen and the list of files --------------------------------------------------------------------------------

echo "The first screen and the files\n";

$overview = cfBody( $web, 'crm/overview' );
$need = array_values( array_filter( (array) ( $overview['needs'] ?? $overview['packages'] ?? [] ), static fn( mixed $one ): bool => is_array( $one ) === true && ( $one['kind'] ?? '' ) === 'approved' ) );
check( 'the first screen has the need approved: how many in the last days, the newest of them with the file, the project and the client', count( $need ) === 1 && $need[0]['count'] === 5 && $need[0]['package'] === 'crm-mediareview' && $need[0]['items'][0]['project'] === $mix && $need[0]['items'][0]['client_title'] !== '' );
$byId = array_column( json_decode( (string) json_encode( cfBody( $web, 'crm-files/list', [ 'folder' => $folder ] ) ), true )['list'] ?? [], 'packages', 'id' );
$part = (array) ( $byId[$songOne]['crm-mediareview'] ?? [] );

check( 'the list of the files of the folder says of an approved file who approved it and when', ( $part['approved']['by'] ?? '' ) === 'Ann' && ( $part['approved']['at'] ?? '' ) !== '' );
$figures = \Nino\Modules\Crm\Projects::list( $web )[0] ?? [];
check( 'the figures of the project row count the approvals', json_encode( $figures ) !== '' && str_contains( json_encode( $figures ), 'approvals' ) === true );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

// --- The injection ----------------------------------------------------------------------------------------------------------

echo "Text of people\n";

$evil = "<script>alert(1)</script> [[/project/company/contact/email]] [csrf] [[/project/company/general/name]] [[link]] [[who]] [[file]] [[note]]\nSecond <b>line</b>";
$eve = cfMember( $web, $mails, 'eve', cfGroup( $ada ), '<i>Eve</i> [[link]]' );
\Nino\Mail::deliverQueued( $web, 100 );
$mails = [];
cfAs( $web, 'eve' );
$victim = cfFile( $web, $folder, 'Evil.mp3', 'EVIL' );
[ , $location ] = mrApprove( $web, mrForm( $web, $mix, $victim['id'], $evil ) );
\Nino\Mail::deliverQueued( $web, 100 );
$body = (string) ( $mails[0]['body'] ?? '' );
$kept = Approval::ofFile( Approval::ofProject( $web, $mix ), $victim['id'] );
check( 'a note that carries markup, a fill, a shortcode and a token is kept as it was written - and shown in the mail escaped, not run: the mail holds none of the live ones',
	mrApprovalState( $location ) === 'approved' && $kept['note'] === $evil && str_contains( $body, '&lt;script&gt;alert(1)&lt;/script&gt;' ) === true && str_contains( $body, '<script>' ) === false && str_contains( $body, '[[/project/company/contact/email]] [csrf] [[/project/company/general/name]] [[link]] [[who]] [[file]] [[note]]' ) === true
	&& str_contains( $body, 'Second &lt;b&gt;line&lt;/b&gt;' ) === true && str_contains( $body, '&lt;i&gt;Eve&lt;/i&gt; [[link]]' ) === true && str_contains( $body, '<i>Eve' ) === false && substr_count( $body, '[[link]]' ) === 2 );
check( 'the control characters and the marks of direction of a note are taken out, and the line breaks stay', Approval::reason( "a\x00b\u{202E}c\r\nd\x07" ) === "abc\nd" && Approval::reason( null ) === '' && Approval::reason( 5 ) === null );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

// --- The deletion of a client and the test phase ---------------------------------------------------------------------------

echo "The deletion of a client and the test phase\n";

cfSignIn( $web, 'admin@example.org' );
$preview = cfBody( $web, 'crm-clients/delete-preview', [ 'id' => (string) $ada['id'] ] );
$recordsBefore = (int) cfRows( $web, 'SELECT COUNT(*) AS n FROM records' )[0]['n'];
$logBefore = (int) cfRows( $web, 'SELECT COUNT(*) AS n FROM logbook WHERE kind = :k', [ 'k' => 'approved' ] )[0]['n'];
check( 'the preview of the deletion of a client counts the approvals with the records that go with it, and names no hold of this package: the core carries the evidence', ( $preview['preview']['counts']['records'] ?? 0 ) === $recordsBefore && $recordsBefore > 0 && $logBefore > 0 && ( $preview['preview']['deletable'] ?? false ) === true );
$answer = cfPost( $web, 'crm-clients/delete', [ 'id' => (string) $ada['id'], 'confirm' => $ada['number'] ] );
check( 'the deletion of a client deletes the approvals with it - the records, the entries of the logbook that name them - although the files are approved: the erasure of a client is no change of a file that a package may hold',
	$recordsBefore > 0 && $answer[0] === 200 && cfRows( $web, 'SELECT COUNT(*) AS n FROM records' )[0]['n'] === 0 && cfRows( $web, 'SELECT COUNT(*) AS n FROM logbook WHERE kind = :k', [ 'k' => 'approved' ] )[0]['n'] === 0 && Approval::all( $web ) === [] && \Nino\Modules\Files::file( $web, $songOne ) === null );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

$wipeMails = [];
$wiped = mrApprovalWorld( 'mr-approval-wipe', $wipeMails );
$wipeWeb = $wiped[0];
cfBody( $wipeWeb, 'crm-files/download', [ 'id' => $wiped[4], 'on' => true ] );
cfAs( $wipeWeb, 'ann' );
mrApprove( $wipeWeb, mrForm( $wipeWeb, $wiped[4], $wiped[6]['one']['id'] ) );
cfSignIn( $wipeWeb, 'admin@example.org' );
$before = count( cfRows( $wipeWeb, 'SELECT * FROM records' ) );
$answer = cfPost( $wipeWeb, 'crm/wipe', [ 'confirm' => \Nino\Modules\Crm\Wipe::word( $wipeWeb ) ] );
check( 'the test phase deletes the approvals with everything else', $before === 1 && $answer[0] === 200 && cfRows( $wipeWeb, 'SELECT COUNT(*) AS n FROM records' )[0]['n'] === 0 && Approval::all( $wipeWeb ) === [] );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

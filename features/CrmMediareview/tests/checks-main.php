<?php
declare(strict_types=1);

use Nino\Modules\Crm\Settings;

/**
 *	One request to the route of the portal as the member who is speaking: the answer's status, its Location and the whole request
 *
 *	@return 	array											[ status, location, request ]
 */
function mrPost( array &$web, array $post, bool $csrf = true, array $server = [] ): array {

	$request = cfServe( $web, '/.crm/mediareview/comment', 'POST', $post, $csrf, [], $server );
	$response = $request['/nino/http/response'];

	return [ (int) $response['statusCode'], (string) ( $response['header']['Location'] ?? '' ), $request ];
}

/**
 *	Deliver what the outbox holds, as a run of the cron job does, to the transport of the suite
 */
function mrDeliver( array &$web ): array {

	return \Nino\Mail::deliverQueued( $web, 100 );
}

/**
 *	The comments of the table, as the rows say them, oldest first
 */
function mrRows( array &$web ): array {

	return cfRows( $web, 'SELECT * FROM media_comments ORDER BY rowid' );
}

/**
 *	The state a Location names
 */
function mrState( string $location ): string {

	return preg_match( '/review-state=([a-z]+)/D', $location, $found ) === 1 ? $found[1] : '';
}

[ $project, $where, $request ] = cfWorld( 'mr-main', [ 'crm-portal', 'crm-mediareview' ] );
$web = cfRequest( $where );
cfSignIn( $web, 'admin@example.org' );
$GLOBALS['cfMain'] = $web;
$mails = [];
cfTransport( $web, $mails );
$initWarnings = $GLOBALS['cfInitWarnings'];

echo "The package, its schema and what it enters\n";

check( 'the package is on with the core, Files, CRM files and the portal, and activating it said nothing', \Nino\Modules\Crm::featureOn( $web, 'crm-mediareview' ) === true && $initWarnings === [] );

$actions = array_keys( array_filter( \Nino\Modules\Crm\Api::actions( $web ), static fn( array $one ): bool => $one['package'] === 'crm-mediareview' ) );
sort( $actions );
check( 'it enters five actions, all named crm-mediareview/...', $actions === [ 'crm-mediareview/answer', 'crm-mediareview/approvals', 'crm-mediareview/comments', 'crm-mediareview/delete', 'crm-mediareview/done' ] );

$de = (array) require $source. '/CrmMediareview/Surface/text/de_DE.php';
$en = (array) require $source. '/CrmMediareview/Surface/text/en_US.php';
$switches = [];

foreach( [ 'mediareview_owner', 'mediareview_members' ] as $key )
	foreach( [ 'sw', 'hint' ] as $part )
		$switches[] = \Nino\Modules\Crm\Surface\Texts::word( $web, 'mailnotes.'. $part. '-'. $key ) !== 'mailnotes.'. $part. '-'. $key && isset( $de['mailnotes.'. $part. '-'. $key], $en['mailnotes.'. $part. '-'. $key] );

check( 'the two switches of the mails have their label and their sentence in both languages: the settings draw no raw key for them, and the two files of words have the same keys', array_unique( $switches ) === [ true ] && array_diff_key( $de, $en ) === [] && array_diff_key( $en, $de ) === [] );

$schema = array_column( cfRows( $web, 'SELECT name FROM sqlite_master WHERE name LIKE \'media\\_%\' ESCAPE \'\\\' ORDER BY name' ), 'name' );
check( 'the schema is one table with three indexes in the database of the CRM, the partial index of the members and the key of an answer to its comment among them, and the core accepted both', $schema === [ 'media_comments', 'media_comments_file', 'media_comments_member', 'media_comments_open' ]
	&& str_contains( (string) cfRows( $web, 'SELECT sql FROM sqlite_master WHERE name = \'media_comments_member\'' )[0]['sql'], 'WHERE' ) === true && cfRows( $web, 'PRAGMA foreign_key_list( media_comments )' )[0]['on_delete'] === 'CASCADE' );

check( 'the settings are the package\'s own: both mails are off, a comment has up to 2000 characters, an address may send 60 in an hour',
	Settings::get( $web, 'mediareview_notify_owner' ) === '0' && Settings::get( $web, 'mediareview_notify_members' ) === '0' && Settings::get( $web, 'mediareview_length' ) === '2000' && Settings::get( $web, 'mediareview_attempts' ) === '60' );

check( 'the values of the settings are taken as whole numbers within their bounds: 99 and 5001 characters are none, 0 and 301 attempts are none, and a text is none',
	Settings::set( $web, 'mediareview_length', '99' ) !== true && Settings::set( $web, 'mediareview_length', '5001' ) !== true && Settings::set( $web, 'mediareview_length', 'abc' ) !== true && Settings::set( $web, 'mediareview_length', '1e3' ) !== true
	&& Settings::set( $web, 'mediareview_attempts', '0' ) !== true && Settings::set( $web, 'mediareview_attempts', '301' ) !== true
	&& Settings::set( $web, 'mediareview_length', '100' ) === true && Settings::set( $web, 'mediareview_length', '5000' ) === true && Settings::set( $web, 'mediareview_attempts', '1' ) === true && Settings::set( $web, 'mediareview_attempts', '300' ) === true
	&& Settings::set( $web, 'mediareview_length', '2000' ) === true && Settings::set( $web, 'mediareview_attempts', '60' ) === true );

check( 'the route of the customer is entered while the portal is on, and every host answers its path', isset( $web['/nino/http/routes']['POST://.crm/mediareview/comment'] ) === true && \Nino\Modules\Crm\Hosts::shared( $web, '/.crm/mediareview/comment' ) === true );
$lines = array_values( array_filter( (array) ( cfBody( $web, 'crm/status' )['lines'] ?? [] ), static fn( mixed $line ): bool => is_array( $line ) === true && ( $line['key'] ?? '' ) === 'mediareview-comments' ) );
check( 'the status has one line of the package, and it says ok for a database with no loose comment', count( $lines ) === 1 && $lines[0]['state'] === 'ok' );

// --- A world -------------------------------------------------------------------------------------------------------------

$ada = cfClient( $web );
$bea = cfClient( $web, [ 'name' => 'Bea Example', 'company' => 'Bea GmbH' ] );
$adaGroup = cfGroup( $ada );
$mixed = cfProject( $web, (int) $ada['id'], 'Mix' );
$mixId = (string) $mixed['project']['id'];
$mixFolder = \Nino\Modules\CrmFiles\Folders::of( $web, $mixId );
$beaProject = cfProject( $web, (int) $bea['id'], 'Beas' );
$beaFolder = \Nino\Modules\CrmFiles\Folders::of( $web, (string) $beaProject['project']['id'] );
$staffFolder = \Nino\Modules\Files\Store::addFolder( $web, 'staff', 'Staff' );
$song = cfFile( $web, $mixFolder, 'Song.v2.mp3', 'AUDIO-BYTES' );
$clip = cfFile( $web, $mixFolder, 'Clip.mp4', 'VIDEO-BYTES', [ 'kind' => 'owner', 'id' => '' ], true, 'video/mp4' );
$text = cfFile( $web, $mixFolder, 'Notes.txt', 'NOTES', [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' );
$beaSong = cfFile( $web, $beaFolder, 'Bea.mp3', 'BEA-AUDIO' );
$staffSong = cfFile( $web, $staffFolder['id'], 'Staff.mp3', 'STAFF-AUDIO' );
// The page the real portal gives for a file of a project: the page of its files, with the file in the query
$web['/nino/http/routes']['GET://portal/projects'] = [ 'uri' => '/portal/projects', 'body' => '<p>page</p>' ];
$page = '/portal/projects?project='. $mixId. '&tab=preview&file=';

$ann = cfMember( $web, $mails, 'ann', $adaGroup );
$bob = cfMember( $web, $mails, 'bob', cfGroup( $bea ) );
check( 'two members of two clients are signed in', $ann['signed'] === true && $bob['signed'] === true );

// --- A comment of a customer -----------------------------------------------------------------------------------------------

echo "The comment of a customer\n";

ninoWarnings();
cfAs( $web, 'ann' );
[ $status, $location ] = mrPost( $web, [ 'file' => $song['id'], 'text' => 'Nice  bass', 'at' => '1:02' ] );
$rows = mrRows( $web );
check( 'a member of the client comments on a track at a second: a 303 to the page of the portal with the file and the state sent, and one row that holds the file, the member, the second, the text and the page',
	$status === 303 && $location === $page. $song['id']. '&review='. $song['id']. '&review-state=sent' && count( $rows ) === 1 && $rows[0]['file'] === $song['id'] && $rows[0]['member_id'] === $ann['id'] && $rows[0]['author'] === 'member' && (float) $rows[0]['at'] === 62.0
	&& $rows[0]['text'] === 'Nice  bass' && $rows[0]['page'] === '/portal/projects?project='. $mixId. '&tab=preview&file='. $song['id'] && $rows[0]['parent'] === null && (int) $rows[0]['done'] === 0 );
$first = $rows[0]['id'];

[ $status, $location ] = mrPost( $web, [ 'file' => $clip['id'], 'text' => 'Whole clip' ] );
check( 'a comment with no second is for the whole file: at is null', $status === 303 && mrState( $location ) === 'sent' && mrRows( $web )[1]['at'] === null && mrRows( $web )[1]['file'] === $clip['id'] );

[ $status, $location ] = mrPost( $web, [ 'file' => $song['id'], 'text' => 'Reply of mine', 'parent' => $first ] );
$reply = mrRows( $web )[2];
check( 'a comment on a comment is kept as an answer to it, with no second of its own where none was typed', mrState( $location ) === 'sent' && $reply['parent'] === $first && $reply['author'] === 'member' );

[ $status, $location ] = mrPost( $web, [ 'file' => $song['id'], 'text' => 'Reply to the reply', 'parent' => $reply['id'] ] );
check( 'a comment on an answer is pointed at the comment at the root: the thread is one level deep', mrState( $location ) === 'sent' && mrRows( $web )[3]['parent'] === $first );

[ $status, $location ] = mrPost( $web, [ 'file' => $song['id'], 'text' => 'Wrong parent', 'parent' => 'aaaaaaaaaaaa' ] );
check( 'a comment on a comment that is not there is no answer to it: it is invalid and nothing is written', mrState( $location ) === 'invalid' && count( mrRows( $web ) ) === 4 );

// The write asks a second time, inside its transaction, what the route asked before: the group of the member is the group of the folder, and a parent is a comment of the same file
$asAnn = [ 'kind' => 'member', 'id' => $ann['id'], 'group' => $adaGroup ];
check( 'a member writes on a file of the folder of its own client only: the write itself refuses a file of the folder of another client, with nothing written', \Nino\Modules\CrmMediareview\Comments::add( $web, $beaSong['id'], $asAnn, 1.0, 'Not mine' ) === 'file' && count( mrRows( $web ) ) === 4 );

$asParent = \Nino\Modules\CrmMediareview\Comments::add( $web, $clip['id'], $asAnn, null, 'Under a comment of another file', $first );
[ , $location ] = mrPost( $web, [ 'file' => $clip['id'], 'text' => 'Under a comment of another file', 'parent' => $first ] );
check( 'a comment is an answer to a comment of the same file only: the comment of another file as the parent is refused by the write and is invalid at the route, and nothing is written', $asParent === 'parent' && mrState( $location ) === 'invalid' && count( mrRows( $web ) ) === 4 );

$goneSong = cfFile( $web, $mixFolder, 'Gone.mp3', 'GONE-AUDIO' );
$removed = \Nino\Modules\Files\Store::removeBytes( $web, $goneSong['id'] );
[ $status, $location ] = mrPost( $web, [ 'file' => $goneSong['id'], 'text' => 'On a file with no bytes' ] );
check( 'a file whose bytes were taken from the server takes no comment of a member: the route says invalid, and nothing is written', is_array( $removed ) === true && $status === 303 && mrState( $location ) === 'invalid' && count( mrRows( $web ) ) === 4 );

$times = [];

foreach( [ 'abc' => 'invalid', '-1' => 'invalid', '99:99:99' => 'invalid', '1e3' => 'invalid', '0:61' => 'invalid', '100:00:00' => 'invalid' ] as $typed => $state ) {
	[ , $location ] = mrPost( $web, [ 'file' => $song['id'], 'text' => 'Bad time', 'at' => (string) $typed ] );
	$times[(string) $typed] = mrState( $location ) === $state;
}

check( 'a second that is typed and is none - a word, a minus, a time over its bounds, an exponent - is invalid, and nothing is written', array_filter( $times ) === $times && count( mrRows( $web ) ) === 4 );

[ $status, $location ] = mrPost( $web, [ 'file' => $song['id'], 'text' => "  \r\n  " ] );
check( 'a text of blanks is invalid', mrState( $location ) === 'invalid' && count( mrRows( $web ) ) === 4 );

[ $status, $location ] = mrPost( $web, [ 'file' => $text['id'], 'text' => 'On a text' ] );
check( 'a text file whose project is not released for download is held back from the member by Files: the answer of a file that is none, and nothing is written', $status === 404 && count( mrRows( $web ) ) === 4 );
cfBody( $web, 'crm-files/download', [ 'id' => $mixId, 'on' => true ] );
cfAs( $web, 'ann' );
[ $status, $location ] = mrPost( $web, [ 'file' => $text['id'], 'text' => 'On a text' ] );
check( 'a file that is no audio or video file takes no comment where the member may read it: invalid, and nothing is written', mrState( $location ) === 'invalid' && count( mrRows( $web ) ) === 4 );

[ $status, $location ] = mrPost( $web, [ 'file' => $song['id'], 'text' => str_repeat( 'x', 2001 ) ] );
$exact = mrPost( $web, [ 'file' => $song['id'], 'text' => str_repeat( 'ä', 2000 ) ] );
check( 'a text over the setting is long and is not written; a text of exactly the setting\'s length is, counted in characters and not in bytes', mrState( $location ) === 'long' && mrState( $exact[1] ) === 'sent' && count( mrRows( $web ) ) === 5 );

check( 'a post whose fields are no texts is no comment: a list for the text is invalid', (function() use ( &$web, $song ): bool {
	$request = cfServe( $web, '/.crm/mediareview/comment', 'POST', [ 'file' => $song['id'], 'text' => [ 'a' ] ] );

	return str_contains( (string) ( $request['/nino/http/response']['header']['Location'] ?? '' ), 'review-state=invalid' ) === true && count( mrRows( $web ) ) === 5;
} )() );

Settings::set( $web, 'mediareview_length', '100' );
[ , $location ] = mrPost( $web, [ 'file' => $song['id'], 'text' => str_repeat( 'x', 101 ) ] );
Settings::set( $web, 'mediareview_length', '2000' );
check( 'the length is the setting: 101 characters are long where the setting says 100', mrState( $location ) === 'long' && count( mrRows( $web ) ) === 5 );

// The way a second is typed: as the player of a page writes the position, or by hand
$typedTimes = [ '0:02.5' => 2.5, '1:05.7' => 65.7, '0:03,5' => 3.5, '75' => 75.0, '1:02:03' => 3723.0, '0' => 0.0, '  1:05 ' => 65.0, '0:00.04' => 0.0 ];
$readTimes = [];

foreach( $typedTimes as $typed => $want ) {
	mrPost( $web, [ 'file' => $song['id'], 'text' => 'Time '. $typed, 'at' => (string) $typed ] );
	$last = mrRows( $web )[count( mrRows( $web ) ) - 1];
	$readTimes[(string) $typed] = $last['at'] !== null && abs( (float) $last['at'] - $want ) < 0.001;
}

check( 'a second is read as m:ss, h:mm:ss, a number or with a tenth after a point or a comma, blanks around it are none, and kept to one decimal', array_filter( $readTimes ) === $readTimes );

mrPost( $web, [ 'file' => $song['id'], 'text' => 'List for the second', 'at' => [ '1' ] ] );
mrPost( $web, [ 'file' => $song['id'], 'text' => "Line\r\nbreak \xC3( and a null byte \0 gone" ] );
$cleaned = mrRows( $web );
check( 'a time that is a list is read as none, and the text is cleaned: the carriage returns and the bytes that are no UTF-8 or a null byte are gone, the line break stays', $cleaned[count( $cleaned ) - 2]['at'] === null && $cleaned[count( $cleaned ) - 2]['text'] === 'List for the second' && mb_check_encoding( $cleaned[count( $cleaned ) - 1]['text'], 'UTF-8' ) === true
	&& str_contains( $cleaned[count( $cleaned ) - 1]['text'], "\r" ) === false && str_contains( $cleaned[count( $cleaned ) - 1]['text'], "\0" ) === false && str_starts_with( $cleaned[count( $cleaned ) - 1]['text'], "Line\nbreak " ) === true );

$get = cfServe( $web, '/.crm/mediareview/comment', 'GET' );
check( 'the route answers a post only: a GET of its address is the 404 of the site', (int) $get['/nino/http/response']['statusCode'] === 404 );

$counters = glob( $where. '/private/data/.counters/crm-mediareview-comments/*.php' ) ?: [];
check( 'the counter has a file of its own, hashed: neither the address of the visitor nor a name is written in it', $counters !== [] && array_filter( $counters, static fn( string $file ): bool => str_contains( (string) file_get_contents( $file ), '127.0.0.1' ) === true ) === [] );
ninoCountersReset( $web );

// The page of the redirect
// The real portal never writes a page that is no path of the site: the answers the package must not trust are the probe's, which answers the hook alone for this one request
\Nino\Features::activate( $web, 'crm-page-probe' );
\Nino\Callbacks::removeCallbacks( $web, \Nino\Modules\CrmFiles\Browser::PAGE );
\Nino\Modules\CrmPageProbe::init( $web );
$web['./cf/probe/page'] = '//evil.example/x';
[ , $location ] = mrPost( $web, [ 'file' => $song['id'], 'text' => 'Page', 'return' => 'https://evil.example/', 'page' => 'https://evil.example/' ] );
check( 'a page that is no path of the site is none, a field return or page of the post is read by nobody: the redirect goes to the site and the row keeps the own path of the site', str_starts_with( $location, '/?review=' ) === true && mrRows( $web )[count( mrRows( $web ) ) - 1]['page'] === '/' && str_contains( $location, 'evil' ) === false );
unset( $web['./cf/probe/page'] );
\Nino\Callbacks::removeCallbacks( $web, \Nino\Modules\CrmFiles\Browser::PAGE );
\Nino\Callbacks::registerCallback( $web, \Nino\Modules\CrmFiles\Browser::PAGE, [ \Nino\Modules\CrmFiles\Browser::class, 'callbackPage' ] );
// A page with a query and an anchor, through a real post: the probe answers the hook for this one request
$web['./cf/probe/page'] = '/portal/files?tab=a#top';
\Nino\Callbacks::removeCallbacks( $web, \Nino\Modules\CrmFiles\Browser::PAGE );
\Nino\Modules\CrmPageProbe::init( $web );
[ , $anchored ] = mrPost( $web, [ 'file' => $song['id'], 'text' => 'Page with an anchor' ] );
check( 'a page with a query and an anchor gets the file and the state in its own query, before the anchor, and the row keeps the page with its query and without the anchor', $anchored === '/portal/files?tab=a&review='. $song['id']. '&review-state=sent#top' && mrRows( $web )[count( mrRows( $web ) ) - 1]['page'] === '/portal/files?tab=a' );
unset( $web['./cf/probe/page'] );
\Nino\Callbacks::removeCallbacks( $web, \Nino\Modules\CrmFiles\Browser::PAGE );
\Nino\Callbacks::registerCallback( $web, \Nino\Modules\CrmFiles\Browser::PAGE, [ \Nino\Modules\CrmFiles\Browser::class, 'callbackPage' ] );
[ , $location ] = mrPost( $web, [ 'file' => $song['id'], 'text' => 'Page with query' ] );
check( 'the page of the real portal has a query of its own - the project and the tab - and the file and the state come after it, and what is stored of it is the page with that query', $location === $page. $song['id']. '&review='. $song['id']. '&review-state=sent' && mrRows( $web )[count( mrRows( $web ) ) - 1]['page'] === $page. $song['id'] );

// The path that is kept with a comment: the query stays, what could lead away from the site or break a header is none
$paths = [
	'/portal/projects?project=00001&tab=preview&file=abc' => '/portal/projects?project=00001&tab=preview&file=abc',
	'/portal/projects?file=a#top' => '/portal/projects?file=a',
	'/portal/projects' => '/portal/projects',
	'//evil.example/x?a=1' => '', '/\\evil.example/x?a=1' => '', 'https://evil.example/x?a=1' => '', 'javascript:alert(1)' => '', '/javascript:alert(1)?a=1' => '', 'portal/x?a=1' => '',
	"/portal?a=1\r\nSet-Cookie: x=1" => '', "/portal?a=1\x00" => '', '/portal?a=b c' => '', "/portal?a=\xff" => '',
	'/portal?f='. str_repeat( 'a', 300 ) => '', '' => '',
];
$pathsGot = array_map( static fn( string $in ): string => \Nino\Modules\CrmMediareview\Comments::pathOf( $in ), array_keys( $paths ) );
check( 'the path kept with a comment has its query and no anchor; a host, a scheme, a backslash, a control character, a blank, a byte that is no text and a path that is too long are none', array_values( $paths ) === $pathsGot );

// --- Who gets the same answer -------------------------------------------------------------------------------------------------

echo "Who may not\n";

$count = count( mrRows( $web ) );
$answers = [];

foreach( [ 'a visitor' => [ '', $song['id'] ], 'a member of another client' => [ 'bob', $song['id'] ], 'an id that is none' => [ 'ann', 'aaaaaaaaaaaa' ], 'a file of the site\'s own folder' => [ 'ann', $staffSong['id'] ], 'a file of another client' => [ 'ann', $beaSong['id'] ], 'an id that is no id' => [ 'ann', '../x' ], 'an id with a null byte' => [ 'ann', "aaaaaaaaaaaa\0" ] ] as $who => [ $as, $id ] ) {
	cfAs( $web, $as );
	$request = cfServe( $web, '/.crm/mediareview/comment', 'POST', [ 'file' => $id, 'text' => 'Probe' ] );
	$response = $request['/nino/http/response'];
	$answers[$who] = [ (int) $response['statusCode'], (string) ( $response['body'] ?? '' ), (string) ( $response['header']['Cache-Control'] ?? '' ), (string) ( $response['header']['Location'] ?? '' ), (string) ( $response['header']['Content-Type'] ?? '' ) ];
}

check( 'a visitor, a member of another client, an id that is none, a file of the site\'s folder, a file of another client and an id that is no id are ONE answer: 404, the same text in plain text, kept by no cache, and nothing is written',
	count( array_unique( array_map( 'json_encode', $answers ) ) ) === 1 && $answers['a visitor'][0] === 404 && str_contains( $answers['a visitor'][2], 'no-store' ) === true && $answers['a visitor'][3] === '' && str_contains( $answers['a visitor'][4], 'text/plain' ) === true && count( mrRows( $web ) ) === $count );

// A file of the member's own upload that lies in the folder of another client: the account sees it and is no member of the group
$guestSong = cfFile( $web, $mixFolder, 'Guest.mp3', 'GUEST-AUDIO', [ 'kind' => 'member', 'id' => $bob['id'] ] );
cfAs( $web, 'bob' );
$request = cfServe( $web, '/.crm/mediareview/comment', 'POST', [ 'file' => $guestSong['id'], 'text' => 'As a guest', 'script' => '1' ] );
check( 'an account that reads a file of the folder of another client - its own upload, moved there - and is no member of its group is a guest: for the script of the portal 409 crm_mediareview_hidden, and nothing is written',
	(int) $request['/nino/http/response']['statusCode'] === 409 && ( $request['/nino/http/response']['body']['code'] ?? '' ) === 'crm_mediareview_hidden' && count( mrRows( $web ) ) === $count );

$form = cfServe( $web, '/.crm/mediareview/comment', 'POST', [ 'file' => $guestSong['id'], 'text' => 'As a guest, by form' ] );
$to = (string) ( $form['/nino/http/response']['header']['Location'] ?? '' );
check( 'the same post of a form that was sent without the script is a 303 to the page of the file with the state hidden, and nothing is written', (int) $form['/nino/http/response']['statusCode'] === 303 && str_contains( $to, 'review='. $guestSong['id'] ) === true && str_contains( $to, 'review-state=hidden' ) === true && count( mrRows( $web ) ) === $count );

// --- The token and the cap ------------------------------------------------------------------------------------------------------

echo "The token and the cap\n";

cfAs( $web, 'ann' );
Settings::set( $web, 'mediareview_attempts', '3' );
ninoCountersReset( $web );
$expired = [];

for( $try = 0; $try < 5; $try++ )
	$expired[] = mrPost( $web, [ 'file' => $song['id'], 'text' => 'No token' ], false );

check( 'a post without the token of the form is a 303 with the state expired, writes nothing, and is not counted: five of them leave the cap of three whole', array_unique( array_map( static fn( array $one ): string => $one[0]. mrState( $one[1] ), $expired ) ) === [ '303expired' ]
	&& count( mrRows( $web ) ) === $count && mrState( mrPost( $web, [ 'file' => $song['id'], 'text' => 'One' ] )[1] ) === 'sent' );

$more = [ mrPost( $web, [ 'file' => $song['id'], 'text' => 'Two' ] ), mrPost( $web, [ 'file' => $song['id'], 'text' => 'Three' ] ), mrPost( $web, [ 'file' => $song['id'], 'text' => 'Four' ] ) ];
check( 'the cap counts each post after the token, by the address: the fourth in an hour is the state limit, and nothing is written for it', [ mrState( $more[0][1] ), mrState( $more[1][1] ), mrState( $more[2][1] ) ] === [ 'sent', 'sent', 'limit' ] && count( mrRows( $web ) ) === $count + 3 );

cfAs( $web, '' );
$visitor = mrPost( $web, [ 'file' => $song['id'], 'text' => 'Visitor' ] );
check( 'the cap is the address\'s: a visitor of the same address is told limit before anything is looked at, whoever it is, and one of another address is the 404 of a visitor', mrState( $visitor[1] ) === 'limit' && $visitor[0] === 303 && str_contains( $visitor[1], 'review=' ) === true
	&& mrPost( $web, [ 'file' => $song['id'], 'text' => 'Visitor' ], true, [ 'REMOTE_ADDR' => '203.0.113.9' ] )[0] === 404 );
ninoCountersReset( $web );

// The counter is kept under the bare address, so that the kernel counts the addresses of one network of IPv6 as one: the third address of a network, where two are allowed, is the limit
Settings::set( $web, 'mediareview_attempts', '2' );
cfAs( $web, 'ann' );
$network = [];

foreach( [ '2001:db8:5:6::1', '2001:db8:5:6::2', '2001:db8:5:6::3' ] as $address )
	$network[] = mrState( mrPost( $web, [ 'file' => $song['id'], 'text' => 'Network' ], true, [ 'REMOTE_ADDR' => $address ] )[1] );

check( 'the cap counts the addresses of one IPv6 network as one: the third address of a network is the state limit where two are allowed', $network === [ 'sent', 'sent', 'limit' ] );
\Nino\Modules\Crm\Db::exec( $web, 'DELETE FROM tasks WHERE ref IN ( SELECT file || \':\' || id FROM media_comments WHERE text = \'Network\' )' );
\Nino\Modules\Crm\Db::exec( $web, 'DELETE FROM media_comments WHERE text = \'Network\'' );
ninoCountersReset( $web );
Settings::set( $web, 'mediareview_attempts', '60' );
cfAs( $web, 'ann' );

$limitLocation = mrPost( $web, [ 'file' => 'not-an-id', 'text' => 'x' ], false )[1];
check( 'a state that is said before the file is looked at names no file that is none: an id that is no id is not echoed', str_contains( $limitLocation, 'not-an-id' ) === false && mrState( $limitLocation ) === 'expired' );


// --- The actions of the owner ---------------------------------------------------------------------------------------------------

echo "The actions of the owner\n";

$taskRows = cfRows( $web, 'SELECT * FROM tasks ORDER BY id' );
check( 'every comment that was written was made a task of the project, one for each, named by the file and the comment', count( $taskRows ) === count( mrRows( $web ) ) && $taskRows[0]['source'] === 'crm-mediareview' && $taskRows[0]['ref'] === $song['id']. ':'. $first && str_contains( (string) $taskRows[0]['text'], 'Ann' ) === true );

$list = cfPost( $web, 'crm-mediareview/comments', [ 'file' => $song['id'] ] );
$top = $list[1]['comments'] ?? [];
check( 'the owner reads the comments of a file: the ones at a second first, then the others, each with its answers, the name of the one who wrote it, and the file with its address and whether it plays',
	$list[0] === 200 && $top !== [] && (float) $top[0]['at'] === 0.0 && (float) $top[2]['at'] === 2.5 && array_column( $top, 'id', 'id' )[$first] === $first && array_values( array_filter( $top, static fn( array $one ): bool => $one['id'] === $first ) )[0]['by']['label'] === 'Ann' && count( array_values( array_filter( $top, static fn( array $one ): bool => $one['id'] === $first ) )[0]['answers'] ) === 2 && $list[1]['file']['kind'] === 'audio' && $list[1]['file']['playable'] === true && $list[1]['length'] === 2000 && $list[1]['notify'] === false );

check( 'a file of a client that is a video is read, and a text, a file of the site\'s folder, an id that is none, a list and a null byte are all the same 404 crm_mediareview_unknown',
	cfAnswer( $web, 'crm-mediareview/comments', [ 'file' => $clip['id'] ] ) === '200 -' && cfAnswer( $web, 'crm-mediareview/comments', [ 'file' => $text['id'] ] ) === '404 crm_mediareview_unknown' && cfAnswer( $web, 'crm-mediareview/comments', [ 'file' => $staffSong['id'] ] ) === '404 crm_mediareview_unknown'
	&& cfAnswer( $web, 'crm-mediareview/comments', [ 'file' => 'aaaaaaaaaaaa' ] ) === '404 crm_mediareview_unknown' && cfAnswer( $web, 'crm-mediareview/comments', [ 'file' => [ $song['id'] ] ] ) === '404 crm_mediareview_unknown' && cfAnswer( $web, 'crm-mediareview/comments', [ 'file' => $song['id']. "\0" ] ) === '404 crm_mediareview_unknown'
	&& cfAnswer( $web, 'crm-mediareview/comments', [ 'file' => $song['id']. '/../x' ] ) === '404 crm_mediareview_unknown' );

$all = [ 'crm-mediareview/comments' => [ 'file' => $song['id'] ], 'crm-mediareview/answer' => [ 'file' => $song['id'], 'parent' => $first, 'text' => 'No right' ], 'crm-mediareview/done' => [ 'file' => $song['id'], 'id' => $first ], 'crm-mediareview/delete' => [ 'file' => $song['id'], 'id' => $first ] ];
$before = mrRows( $web );
$refused = [];

foreach( $all as $action => $data ) {
	cfSignIn( $web, 'plain@example.org' );
	$refused[$action.' plain'] = cfCode( cfPost( $web, $action, $data ) );
	cfSignIn( $web, 'admin@example.org' );
	$refused[$action.' token'] = cfCode( cfPost( $web, $action, $data, [ 'token' => '' ] ) );
}

cfSignIn( $web, '' );
$refused['visitor'] = cfCode( cfPost( $web, 'crm-mediareview/comments', $all['crm-mediareview/comments'] ) );
cfSignIn( $web, 'admin@example.org' );
$visitorCode = array_pop( $refused );
check( 'no action works for an account without the permission of the CRM or without the token of the page: 403 each, for a visitor 401, and nothing is changed', array_values( array_unique( array_map( static fn( string $code ): string => substr( $code, 0, 3 ), $refused ) ) ) === [ '403' ] && $visitorCode === '401 session' && mrRows( $web ) === $before );

cfSignIn( $web, 'crm@example.org' );
check( 'the permission of the CRM is the one that is needed, and the one that is enough: an account that has only that reads and answers', cfAnswer( $web, 'crm-mediareview/comments', [ 'file' => $song['id'] ] ) === '200 -' );
cfSignIn( $web, 'admin@example.org' );

$answer = cfPost( $web, 'crm-mediareview/answer', [ 'file' => $song['id'], 'parent' => $first, 'text' => "Thanks\nWe fix it", 'at' => 5 ] );
$made = $answer[1]['comment'] ?? [];
check( 'the owner answers a comment: the answer is the owner\'s, has the comment as its parent, has no second of its own although one was posted, and no mail was sent where notify was not true',
	$answer[0] === 200 && ( $made['by']['kind'] ?? '' ) === 'owner' && $made['parent'] === $first && $made['at'] === null && $made['text'] === "Thanks\nWe fix it" && $answer[1]['mailed'] === 0 && \Nino\Mail::state( $web, 'crm-mediareview/answer-'. $made['id'] ) === \Nino\Mail::STATE_UNKNOWN );

check( 'an answer needs a comment to answer: none, a comment that is none, a comment of another file are the same 404; a text that is no text, empty or too long, and a notify that is no boolean, are refused with their codes',
	cfAnswer( $web, 'crm-mediareview/answer', [ 'file' => $song['id'], 'text' => 'Own' ] ) === '404 crm_mediareview_unknown' && cfAnswer( $web, 'crm-mediareview/answer', [ 'file' => $song['id'], 'parent' => 'aaaaaaaaaaaa', 'text' => 'x' ] ) === '404 crm_mediareview_unknown'
	&& cfAnswer( $web, 'crm-mediareview/answer', [ 'file' => $clip['id'], 'parent' => $first, 'text' => 'x' ] ) === '404 crm_mediareview_unknown' && cfAnswer( $web, 'crm-mediareview/answer', [ 'file' => $song['id'], 'parent' => $first, 'text' => '  ' ] ) === '400 crm_mediareview_empty'
	&& cfAnswer( $web, 'crm-mediareview/answer', [ 'file' => $song['id'], 'parent' => $first, 'text' => str_repeat( 'x', 2001 ) ] ) === '400 crm_mediareview_long' && cfAnswer( $web, 'crm-mediareview/answer', [ 'file' => $song['id'], 'parent' => $first, 'text' => [ 'x' ] ] ) === '400 crm_mediareview_format'
	&& cfAnswer( $web, 'crm-mediareview/answer', [ 'file' => $song['id'], 'parent' => $first, 'text' => 'x', 'notify' => 'yes' ] ) === '400 crm_mediareview_format' && cfAnswer( $web, 'crm-mediareview/answer', [ 'file' => $song['id'], 'parent' => $first, 'text' => 'x', 'notify' => 1 ] ) === '400 crm_mediareview_format' );

$flip = cfPost( $web, 'crm-mediareview/done', [ 'file' => $song['id'], 'id' => $first ] );
$flop = cfPost( $web, 'crm-mediareview/done', [ 'file' => $song['id'], 'id' => $first ] );
check( 'done is turned around by each call, for a comment of the file only', ( $flip[1]['comment']['done'] ?? null ) === true && ( $flop[1]['comment']['done'] ?? null ) === false && cfAnswer( $web, 'crm-mediareview/done', [ 'file' => $clip['id'], 'id' => $first ] ) === '404 crm_mediareview_unknown'
	&& cfAnswer( $web, 'crm-mediareview/done', [ 'file' => $song['id'], 'id' => 'zz' ] ) === '404 crm_mediareview_unknown' );

// --- The mails --------------------------------------------------------------------------------------------------------------------

echo "The mails\n";

$mails = [];
Settings::set( $web, 'mediareview_notify_owner', '1' );
cfAs( $web, 'ann' );
$evil = "<script>alert(1)</script> [[/project/company/contact/email]] [csrf] [[/project/company/general/name]] [[link]] [[who]] [[file]] [[answer]] [[comment]]\nSecond <b>line</b>";
[ , $location ] = mrPost( $web, [ 'file' => $song['id'], 'text' => $evil, 'at' => '0:30' ] );
$evilId = mrRows( $web )[count( mrRows( $web ) ) - 1]['id'];
check( 'a customer\'s comment is queued and not sent in the request: the outbox holds it under the key of the comment', mrState( $location ) === 'sent' && $mails === [] && \Nino\Mail::state( $web, 'crm-mediareview/comment-'. $evilId ) !== \Nino\Mail::STATE_UNKNOWN
	&& ( glob( $where. '/private/data/.mail-bodies/*' ) ?: [] ) === [] );
$done = mrDeliver( $web );
$mail = $mails[0] ?? [];
$body = (string) ( $mail['body'] ?? '' );
check( 'the outbox delivers it once, to the contact address of the company, with the reply going to the member, a subject that names the file, and the owner\'s language',
	$done['delivered'] === 1 && count( $mails ) === 1 && $mail['to'] === 'owner@example.org' && str_contains( (string) $mail['subject'], 'Song.v2.mp3' ) === true && ( $mail['replyTo'] ?? '' ) === 'ann@example.org' );
check( 'a text that carries markup, a fill, a shortcode and a token of the page is shown as it was written: escaped, not run - the mail holds none of the live ones and the second the text was written at', str_contains( $body, '&lt;script&gt;alert(1)&lt;/script&gt;' ) === true && str_contains( $body, '<script>' ) === false && str_contains( $body, '[[/project/company/contact/email]]' ) === true
	&& str_contains( $body, '[[/project/company/general/name]]' ) === true && str_contains( $body, '[csrf]' ) === true && str_contains( $body, '[[link]] [[who]] [[file]] [[answer]] [[comment]]' ) === true && str_contains( $body, 'Second &lt;b&gt;line&lt;/b&gt;' ) === true && str_contains( $body, '0:30' ) === true && str_contains( $body, '<br>' ) === true && str_contains( $body, 'Ann' ) === true );
check( 'every token of the template is filled: the only tokens left in the mail are the ones the customer wrote, once each', preg_match_all( '/\[\[(heading|intro|label-file|label-time|label-who|cta|notice)\]\]/', $body ) === 0 && substr_count( $body, '[[link]]' ) === 1 && substr_count( $body, '[[who]]' ) === 1 && substr_count( $body, '[[file]]' ) === 1 && substr_count( $body, '[[comment]]' ) === 1 && substr_count( $body, '[[time]]' ) === 0 && str_contains( $body, '/crm#project-'. $mixId. '-files' ) === true );

// The name of the member and the name of the file are text of people, too
$mails = [];
$eve = cfMember( $web, $mails, 'eve', $adaGroup, '<i>Eve</i> [[link]]' );
$mails = [];
cfAs( $web, 'eve' );
mrPost( $web, [ 'file' => $song['id'], 'text' => 'From Eve' ] );
mrDeliver( $web );
$body = (string) ( $mails[0]['body'] ?? '' );
check( 'the name of the member is shown as it was written, escaped and not run, and the token in it is no token', $eve['signed'] === true && count( $mails ) === 1 && str_contains( $body, '&lt;i&gt;Eve&lt;/i&gt; [[link]]' ) === true && str_contains( $body, '<i>Eve' ) === false );
cfAs( $web, 'ann' );

$mails = [];
Settings::set( $web, 'mediareview_notify_owner', '0' );
mrPost( $web, [ 'file' => $song['id'], 'text' => 'No mail' ] );
mrDeliver( $web );
check( 'with the setting off no mail is made for a comment', $mails === [] );

$mails = [];
$answer = cfPost( $web, 'crm-mediareview/answer', [ 'file' => $song['id'], 'parent' => $evilId, 'text' => $evil, 'notify' => true ] );
$answerId = (string) ( $answer[1]['comment']['id'] ?? '' );
check( 'an answer with notify true is queued, under the key of the answer, as a mail of the owner', $answer[0] === 200 && $answer[1]['mailed'] === 1 && \Nino\Mail::state( $web, 'crm-mediareview/answer-'. $answerId ) !== \Nino\Mail::STATE_UNKNOWN && $mails === [] );
// A mail of the kind OWNER keeps its text in a file of its own in the outbox, a mail of the kind CLIENT in the list: the file says which it is
check( 'the mail of the answer is of the kind OWNER - its text waits in a file of its own and it counts against no cap - and the mail of a customer\'s comment is of the kind CLIENT, with none', count( glob( $where. '/private/data/.mail-bodies/*' ) ?: [] ) === 1 );
mrDeliver( $web );
$mail = $mails[0] ?? [];
$body = (string) ( $mail['body'] ?? '' );
check( 'it goes to the account that wrote the comment, in the project\'s mail template with its band, with the text of the answer escaped line by line and nothing of it run',
	count( $mails ) === 1 && $mail['to'] === 'ann@example.org' && str_contains( $body, '&lt;script&gt;' ) === true && str_contains( $body, '<script>' ) === false && str_contains( $body, '[[/project/company/contact/email]]' ) === true && str_contains( $body, '[csrf]' ) === true && str_contains( $body, '[[link]] [[who]] [[file]] [[answer]] [[comment]]' ) === true
	&& str_contains( $body, '0:30' ) === true && str_contains( $body, '/portal/projects?project='. $mixId. '&amp;tab=preview&amp;file='. $song['id']. '&amp;review='. $song['id'] ) === true && str_contains( $body, 'The Club' ) === true && preg_match_all( '/\[\[(heading|greeting|intro|label-time|time|cta|notice|closing)\]\]/', $body ) === 0 && substr_count( $body, '[[link]]' ) === 1 && substr_count( $body, '[[answer]]' ) === 1 );

check( 'the answer to an answer, or to a comment of the owner, mails nobody', cfPost( $web, 'crm-mediareview/answer', [ 'file' => $song['id'], 'parent' => $answerId, 'text' => 'More', 'notify' => true ] )[1]['mailed'] === 0 );

$deleted = cfPost( $web, 'crm-mediareview/delete', [ 'file' => $song['id'], 'id' => $first ] );
check( 'the owner deletes a comment and the answers to it, and is told how many rows went; a comment of another file or none is the 404', $deleted[0] === 200 && $deleted[1]['deleted'] >= 4 && cfRows( $web, 'SELECT id FROM media_comments WHERE id = :id OR parent = :id', [ 'id' => $first ] ) === []
	&& cfAnswer( $web, 'crm-mediareview/delete', [ 'file' => $song['id'], 'id' => $first ] ) === '404 crm_mediareview_unknown' );

echo "The overview, the figures and the rows of the files\n";

$open = (int) cfRows( $web, 'SELECT COUNT(*) AS n FROM media_comments WHERE author = \'member\' AND done = 0' )[0]['n'];
$songOpen = (int) cfRows( $web, 'SELECT COUNT(*) AS n FROM media_comments WHERE author = \'member\' AND done = 0 AND file = :f', [ 'f' => $song['id'] ] )[0]['n'];
$songTotal = (int) cfRows( $web, 'SELECT COUNT(*) AS n FROM media_comments WHERE file = :f', [ 'f' => $song['id'] ] )[0]['n'];
$over = json_decode( (string) json_encode( cfBody( $web, 'crm/overview' ) ), true )['packages']['crm-mediareview'] ?? [];
check( 'the first screen counts the open comments of members - an answer of the owner is no work - and the files that have them, and lists the file with the most first, with its project',
	$open > 0 && ( $over['index'] ?? false ) === true && $over['count'] === $open && $over['files'] === 2 && $over['list'][0]['file'] === $song['id'] && $over['list'][0]['count'] === $songOpen && $over['list'][0]['project'] === $mixId && $over['list'][0]['project_title'] === 'Mix' );
$figures = cfBody( $web, 'crm-projects/list', [ 'client' => $ada['id'] ] )['projects'][0] ?? [];
$doneOne = cfPost( $web, 'crm-mediareview/done', [ 'file' => $clip['id'], 'id' => (string) cfRows( $web, 'SELECT id FROM media_comments WHERE file = :f', [ 'f' => $clip['id'] ] )[0]['id'] ] );
$overAfter = json_decode( (string) json_encode( cfBody( $web, 'crm/overview' ) ), true )['packages']['crm-mediareview'] ?? [];
$figuresAfter = cfBody( $web, 'crm-projects/list', [ 'client' => $ada['id'] ] )['projects'][0] ?? [];
$rowsAfter = array_column( json_decode( (string) json_encode( cfBody( $web, 'crm-files/list', [ 'folder' => $mixFolder ] ) ), true )['list'] ?? [], 'packages', 'id' );
check( 'a comment the owner marked as done is no open comment: the first screen and the row of the project count one less, and the file with no open comment is not listed', ( $doneOne[1]['comment']['done'] ?? null ) === true && $overAfter['count'] === $open - 1 && $overAfter['files'] === 1 && ( $figuresAfter['comments_open'] ?? -1 ) === $open - 1 && ( $rowsAfter[$clip['id']]['crm-mediareview'] ?? null ) === [ 'total' => 1, 'open' => 0 ] );
cfPost( $web, 'crm-mediareview/done', [ 'file' => $clip['id'], 'id' => $doneOne[1]['comment']['id'] ] );
check( 'the row of a project says how many comments of members are open on the files of its folder', ( $figures['comments_open'] ?? -1 ) === $open );
$rows = json_decode( (string) json_encode( cfBody( $web, 'crm-files/list', [ 'folder' => $mixFolder ] ) ), true )['list'] ?? [];
$byId = array_column( $rows, 'packages', 'id' );
check( 'the list of the files of a folder says for a file how many comments it has and how many are open, and says nothing for a file without',
	( $byId[$song['id']]['crm-mediareview'] ?? null ) === [ 'total' => $songTotal, 'open' => $songOpen ] && $byId[$text['id']] === [] && $byId[$guestSong['id']] === [] );

// The thread is a row that holds the key of its parent, and the key deletes with it
$probe = \Nino\Modules\CrmMediareview\Comments::add( $web, $clip['id'], [ 'kind' => 'owner' ], null, 'Root', '', '' );
$child = \Nino\Modules\CrmMediareview\Comments::add( $web, $clip['id'], [ 'kind' => 'owner' ], null, 'Child', $probe['id'], '' );
\Nino\Modules\Crm\Db::exec( $web, 'DELETE FROM media_comments WHERE id = :id', [ 'id' => $probe['id'] ] );
check( 'the key of an answer to its comment is kept by the database: a comment that is deleted takes its answers with it, whoever deletes it', is_array( $child ) === true && cfRows( $web, 'SELECT id FROM media_comments WHERE id = :id', [ 'id' => $child['id'] ] ) === [] );

echo "Ids that are digits, texts that are markup\n";

// An id of twelve digits is a whole number to PHP as soon as it is the key of an array: the package keeps the ids as texts all the way
\Nino\Filesystem::forceDir( $web, \Nino\Modules\Files\Store::BYTES );
file_put_contents( (string) \Nino\Modules\Files\Store::bytes( $web, '123456789012', 'mp3' ), 'DIGITS' );
$digits = \Nino\Modules\Files\Store::addFile( $web, '123456789012', [ 'folder' => $mixFolder, 'name' => 'Digits.mp3', 'ext' => 'mp3', 'size' => 6, 'mime' => 'audio/mpeg', 'sha256' => hash( 'sha256', 'DIGITS' ), 'by' => [ 'kind' => 'owner', 'id' => '' ], 'visible' => true, 'final' => false, 'created' => gmdate( \Nino\Modules\Files\Store::TIME, time() - 5 ) ], 0 );
cfAs( $web, 'ann' );
[ , $location ] = mrPost( $web, [ 'file' => '123456789012', 'text' => 'Digits' ] );
cfSignIn( $web, 'admin@example.org' );
$digitsOver = json_decode( (string) json_encode( cfBody( $web, 'crm/overview' ) ), true )['packages']['crm-mediareview'] ?? [];
$digitsList = json_decode( (string) json_encode( cfBody( $web, 'crm-files/list', [ 'folder' => $mixFolder ] ) ), true )['list'] ?? [];
$digitsRow = array_values( array_filter( $digitsList, static fn( array $one ): bool => $one['id'] === '123456789012' ) )[0] ?? [];
$digitsLine = array_values( array_filter( (array) ( cfBody( $web, 'crm/status' )['lines'] ?? [] ), static fn( mixed $one ): bool => is_array( $one ) === true && ( $one['key'] ?? '' ) === 'mediareview-comments' ) )[0] ?? [];
check( 'a file whose id is twelve digits takes a comment, is listed on the first screen as a text, has its numbers in the list of its folder, and is no loose comment for the status', is_array( $digits ) === true && mrState( $location ) === 'sent' && array_filter( $digitsOver['list'], static fn( array $one ): bool => $one['file'] === '123456789012' ) !== []
	&& ( $digitsRow['packages']['crm-mediareview'] ?? null ) === [ 'total' => 1, 'open' => 1 ] && $digitsLine['state'] === 'ok' && cfAnswer( $web, 'crm-mediareview/comments', [ 'file' => '123456789012' ] ) === '200 -' );

// The text of a comment is what the member wrote, as text: the answers of the actions carry it as it is, and the script that draws it sets it as text
$readBack = cfPost( $web, 'crm-mediareview/comments', [ 'file' => $song['id'] ] )[1]['comments'] ?? [];
$texts = array_column( $readBack, 'text' );
check( 'the answer of an action carries a text that is markup as it was written: not escaped, not run, not cut - the page that draws it sets it as text', in_array( $evil, $texts, true ) === true );

$foreign = (string) cfRows( $web, 'SELECT id FROM media_comments WHERE file = :f ORDER BY rowid LIMIT 1', [ 'f' => $clip['id'] ] )[0]['id'];
$injection = [ 'crm-mediareview/comments' => [ 'file' => "' OR 1=1 --" ], 'crm-mediareview/done' => [ 'file' => $song['id'], 'id' => $foreign ], 'crm-mediareview/delete' => [ 'file' => $song['id'], 'id' => $foreign ], 'crm-mediareview/answer' => [ 'file' => $song['id'], 'parent' => $foreign, 'text' => 'x' ],
	'crm-mediareview/delete ' => [ 'file' => $song['id'], 'id' => "x' OR '1'='1" ] ];
$beforeRows = mrRows( $web );
$injected = array_map( static fn( string $action, array $data ): string => cfAnswer( $web, trim( $action ), $data ), array_keys( $injection ), $injection );
check( 'an id that is a piece of SQL, and the id of a comment of another file, are the 404 of a thing that is not there, and nothing is changed', array_unique( $injected ) === [ '404 crm_mediareview_unknown' ] && mrRows( $web ) === $beforeRows );

$warned = ninoWarnings();
check( 'nothing of this said a thing to the log of PHP', $warned === [] );

if( $warned !== [] )
	fwrite( STDERR, mb_substr( json_encode( $warned ), 0, 1500 ). "\n" );

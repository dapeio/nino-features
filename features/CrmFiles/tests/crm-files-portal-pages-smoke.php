<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-files-portal-pages-smoke.php		The files in the pages of the REAL portal, over real requests: the places the package enters in the portal (the card, the key figure and what is new on the start page, the count beside each project, the page where a
 *																			customer sends files), the figures for the client, for a guest of a released project, for an account whose gate step is pending and for the account of another client, the page of the uploads in
 *																			both languages, the upload through the route of Files - with a jump in the name, a null byte, no token, a client whose folder is shut - and the mail to the owner that an upload of a customer sends.
 *
 *	Usage: php features/CrmFiles/tests/crm-files-portal-pages-smoke.php
 *	       NINO_ROOT=../nino php features/CrmFiles/tests/crm-files-portal-pages-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/helpers.php';

// The same file is the second process of the race: it is started with 'worker' and the features directory of the run
$worker = ( $argv[1] ?? '' ) === 'worker';

if( $worker === true )
	$features = (string) $argv[2];
else {
	$features = sys_get_temp_dir(). '/nino-crm-files-pages-'. bin2hex( random_bytes( 6 ) );
	mkdir( $features, 0755, true );

	foreach( [ 'Basis', 'Members', 'Files', 'Crm', 'CrmFiles', 'CrmPortal' ] as $name )
		cfCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );
}

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-files-portal-pages-smoke.php names its own features directory\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

/**	The words that ship - of the feature, of the features beside it and of the kernel - as the text files have them: what a page says is held against them, and no wording is spelled out in this suite.
	shippedWord() is the text of a key with its placeholders filled - a key without a text ends the run -, shippedPiece() the longest run of it between
	its placeholders and the characters a page writes as entities: what a page shows of it whatever is put in	*/
function shippedWord( string $key, array $with = [], string $locale = 'de_DE' ): string {

	static $words = [];

	if( isset( $words[$locale] ) === false ) {

		// The files of the feature itself first, then those of the features beside it and of the kernel: a key the feature has is never read from another
		$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
		$words[$locale] = [];

		foreach( [ dirname( __DIR__ ). '/', dirname( __DIR__, 2 ). '/*/', $root. '/_admin/', $root. '/_admin/Nino/Modules/*/', $root. '/_nino/Nino/Modules/*/' ] as $base )
			foreach( [ 'install/text', 'text', 'Surface/text' ] as $dir )
				foreach( glob( $base. $dir. '/'. $locale. '.php' ) ?: [] as $file )
					$words[$locale] += (array) include $file;
	}

	$said = $words[$locale]['[['. $key. ']]'] ?? $words[$locale][$key] ?? null;

	if( is_string( $said ) === false || trim( $said ) === '' )
		throw new \RuntimeException( 'no text for '. $key. ' in '. $locale );

	return strtr( $said, $with );
}

function shippedPiece( string $key, string $locale = 'de_DE' ): string {

	// A page writes & < > " and ' as entities: a run of the text ends at them as it ends at a placeholder
	$parts = preg_split( '~\{[a-z-]+\}|%[sdn]|[&<>"\']~', shippedWord( $key, [], $locale ) ) ?: [ '' ];
	usort( $parts, static fn( string $a, string $b ): int => strlen( $b ) <=> strlen( $a ) );

	if( trim( $parts[0] ) === '' )
		throw new \RuntimeException( 'no run of text in '. $key. ' in '. $locale );

	return trim( $parts[0] );
}

$signals = sys_get_temp_dir(). '/nino-crm-files-pages-signals-'. bin2hex( random_bytes( 6 ) );

if( $worker === false ) {
	mkdir( $signals, 0755, true );

	register_shutdown_function( static function() use ( $features, $signals ): void {

		foreach( (array) ( $GLOBALS['cfSandboxes'] ?? [] ) as $folder )
			cfRemove( (string) $folder );

		cfRemove( $features );
		cfRemove( $signals );
	} );
}

require __DIR__. '/world.php';

// --- The second process of the race ------------------------------------------------------------------------------------------

if( $worker === true ) {

	$mode = (string) getenv( 'CP_MODE' );
	$whereOf = (string) $argv[3];
	$go = (string) $argv[4];

	if( $mode === 'delete' ) {

		// The deletion of the client, held inside its transaction by a trigger of this connection until the suite lets it go: the write lock of the database is the one thing the other process meets
		$admin = cfRequest( $whereOf );
		cfSignIn( $admin, 'admin@example.org' );

		if( getenv( 'CP_HOLD' ) === '1' ) {

			$connection = \Nino\Modules\Crm\Db::pdo( $admin );
			$hold = static function() use ( $go ): int {

				touch( $go. '-held' );

				while( clearstatcache( true ) === null && is_file( $go. '-release' ) === false )
					usleep( 500 );

				return 0;
			};
			method_exists( $connection, 'createFunction' ) === true ? $connection->createFunction( 'cp_hold', $hold ) : $connection->sqliteCreateFunction( 'cp_hold', $hold );
			$connection->exec( 'CREATE TEMP TRIGGER cp_hold BEFORE DELETE ON clients BEGIN SELECT cp_hold(); END' );
		}

		touch( $go. '-up' );

		while( is_file( $go. '-go' ) === false )
			usleep( 200 );

		$answer = cfPost( $admin, 'crm-clients/delete', [ 'id' => (string) getenv( 'CP_CLIENT' ), 'confirm' => (string) getenv( 'CP_NUMBER' ) ] );
		echo json_encode( [ 'answer' => cfCode( $answer ), 'warnings' => ninoWarnings() ] );
		exit( 0 );
	}

	// A customer's upload through the route of Files, as the form posts it
	$GLOBALS['cpWhere'] = $whereOf;
	$session = (array) json_decode( (string) getenv( 'CP_SESSION' ), true );
	$bytes = 'RACED-BYTES';
	$chunk = sys_get_temp_dir(). '/nino-cp-chunk-'. bin2hex( random_bytes( 4 ) );
	file_put_contents( $chunk, $bytes );
	touch( $go. '-up' );

	while( is_file( $go. '-go' ) === false )
		usleep( 200 );

	$answer = cpServe( $whereOf, $session, '/.files/upload', 'POST', [ 'folder' => (string) getenv( 'CP_FOLDER' ), 'name' => 'Raced.txt', 'size' => (string) strlen( $bytes ), 'upload' => '', 'index' => '0', 'count' => '1' ],
		[ 'files' => [ 'chunk' => [ 'name' => 'blob', 'type' => 'application/octet-stream', 'tmp_name' => $chunk, 'error' => UPLOAD_ERR_OK, 'size' => strlen( $bytes ) ] ] ] );
	@unlink( $chunk );
	echo json_encode( [ 'status' => $answer[0], 'body' => $answer[2] ?? null, 'warnings' => ninoWarnings() ] );
	exit( 0 );
}

echo "The world\n";

[ $project, $where ] = cfWorld( 'cf-pages', [ 'crm-portal' ] );
$web = cfRequest( $where );
cfSignIn( $web, 'admin@example.org' );
ninoWarnings();

$ada = cfClient( $web );
$bea = cfClient( $web, [ 'name' => 'Bea Example' ] );
$made = cfProject( $web, (int) $ada['id'], 'Mix' );
$mixId = (string) $made['project']['id'];
$mixFolder = \Nino\Modules\CrmFiles\Folders::of( $web, $mixId );
$mails = [];
cfTransport( $web, $mails );
$ann = cfMember( $web, $mails, 'ann', cfGroup( $ada ) );
$bob = cfMember( $web, $mails, 'bob', cfGroup( $bea ) );
cfSignIn( $web, 'admin@example.org' );
\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $ada['id'], $ann['id'] );
\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $bea['id'], $bob['id'] );
$GLOBALS['cpWhere'] = $where;
$session = static fn( string $who ): array => (array) ( $web['./cf/members'][$who] ?? [] );
$song = cfFile( $web, $mixFolder, 'Song.01.mp3', 'SONG-BYTES' );
$upload = cfBody( $web, 'crm-files/upload-folder', [ 'client' => (int) $ada['id'] ] );
$uf = (string) $upload['folder']['id'];

// A third client with a member (dan), a member of the group of the first client whose account is linked to no client (eve)
$dan = cfClient( $web, [ 'name' => 'Dan Example' ] );
$danMember = cfMember( $web, $mails, 'dan', cfGroup( $dan ) );
$danFolder = (string) cfBody( $web, 'crm-files/upload-folder', [ 'client' => (int) $dan['id'] ] )['folder']['id'];
cfSignIn( $web, 'admin@example.org' );
\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $dan['id'], $danMember['id'] );
$eve = cfMember( $web, $mails, 'eve', cfGroup( $ada ) );
cfSignIn( $web, 'admin@example.org' );
$shared = \Nino\Modules\Crm\Projects::shareCrm( $web, $mixId, (int) $bea['id'] );

$S = [ '' => [] ];

foreach( [ 'ann', 'bob', 'dan', 'eve' ] as $who )
	$S[$who] = (array) ( $web['./cf/members'][$who] ?? [] );
$GLOBALS['cpMails'] = [];

/**	One request as one of the people of the suite	*/
$get = static function( string $who, string $uri, array $o = [] ) use ( $where, &$S ): array {

	$s = $S[$who];
	$r = cpServe( $where, $s, $uri, 'GET', [], $o );
	$S[$who] = $s;

	return $r;
};
$post = static function( string $who, string $uri, array $data, array $o = [] ) use ( $where, &$S ): array {

	$s = $S[$who];
	$r = cpServe( $where, $s, $uri, 'POST', $data, $o );
	$S[$who] = $s;

	return $r;
};
$put = static function( string $who, string $folder, string $name, string $bytes, array $o = [] ) use ( $post, &$web ): array {

	return $post( $who, '/.files/upload', [ 'folder' => $folder, 'name' => $name, 'size' => (string) strlen( $bytes ), 'upload' => '', 'index' => '0', 'count' => '1' ], $o + [ 'files' => [ 'chunk' => cfPart( $web, $bytes ) ] ] );
};
$has = static fn( array $r, string $needle ): bool => str_contains( (string) $r[2], $needle );
$mark = static function( string $who, string $time ) use ( &$web ): void {

	\Nino\Modules\Crm\Db::exec( $web, 'UPDATE client_accounts SET visited_before = :b WHERE member_id = :m', [ 'b' => $time, 'm' => $GLOBALS['cpIds'][$who] ] );
};
$GLOBALS['cpIds'] = [ 'ann' => $ann['id'], 'bob' => $bob['id'], 'dan' => $danMember['id'] ];
$files = static function( string $folder ) use ( &$web ): array {

	unset( $web['./files/store/parsed'] );

	return array_values( \Nino\Modules\Files\Store::files( $web, $folder ) );
};

echo "The places of the package in the portal\n";

$page = $get( 'ann', '/portal/upload' );
$a = $page[3];
foreach( [ 'card' => 'files', 'tile' => 'files', 'fresh' => 'files', 'pill' => 'files', 'gather' => 'files', 'area' => 'upload', 'style' => 'files', 'script' => 'files', 'words' => 'files', 'icon' => 'files', 'owned' => 'files' ] as $point => $key )
	check( 'the package has its entry '. $key. ' at the point '. $point, \Nino\Modules\CrmPortal\Slots::find( $a, $point, $key ) !== null );
check( 'the entry of the pill is for a guest of a released project as well, and the area stands after the pages of the portal', ( \Nino\Modules\CrmPortal\Slots::find( $a, 'pill', 'files' )['guest'] ?? false ) === true && ( \Nino\Modules\CrmPortal\Slots::find( $a, 'area', 'upload' )['uri'] ?? '' ) === '/portal/upload' );
check( 'the files of the portal are the portal\'s own: the prefixes /.files and /.crm/files are owned by the package, so that the portal draws no frame around a download or the ZIP', ( \Nino\Modules\CrmPortal\Slots::find( $a, 'owned', 'files' )['prefixes'] ?? [] ) === [ '/.files', '/.crm/files' ] );
check( 'the style and the script of the package are linked in the page, and the entry of the navigation is the page itself, marked as the current one', $has( $page, '/public/.cache/crm-portal.css' ) && $has( $page, '/public/.cache/crm-portal.js' ) && str_contains( (string) @file_get_contents( $where. '/public/.cache/crm-portal.css' ), '.crm-up__note' ) && str_contains( (string) @file_get_contents( $where. '/public/.cache/crm-portal.js' ), 'crm-upload--over' ) && preg_match( '~<a[^>]*href="/portal/upload"[^>]*aria-current="page"~', (string) $page[2] ) === 1 );

echo "The page of the uploads\n";

check( 'the page is the page of the member: the form of Files, put into the upload folder of the group, with the token of the session, and the sentence of an empty folder', $page[0] === 200 && $has( $page, 'crm-head__title">'. shippedWord( '/_nino/webpage/portal/upload/title' ) ) && $has( $page, 'id="crm-up-heading">'. shippedWord( '/feature/crm-files/upload/heading' ). '</h2>' ) && $has( $page, 'class="files-upload crm-upload"' ) && $has( $page, 'name="folder" value="'. $uf. '"' ) && $has( $page, 'name="_csrf"' ) && $has( $page, 'crm-up__none' ) );
$mark( 'ann', '2000-06-01T00:00:00Z' );
$uploaded = $put( 'ann', $uf, 'Ann Notes.txt', 'ANN-BYTES' );
check( 'a member of the client sends a file through the route of Files: the answer is the 200 of the route, and the file is in the folder, by the member', $uploaded[0] === 200 && count( $files( $uf ) ) === 1 && ( $files( $uf )[0]['by']['id'] ?? '' ) === $ann['id'] );
$fileId = (string) ( $files( $uf )[0]['id'] ?? '' );
$page = $get( 'ann', '/portal/upload?file='. $fileId );
check( 'the page lists the file with its size, its day, a link to show and one to save, marks the row the address names, and says nothing is new for what the member sent itself', $has( $page, 'Ann Notes.txt' ) && $has( $page, '/.files/'. $fileId ) && $has( $page, '?download=1' ) && preg_match( '~<li class="crm-up__row" data-files-id="'. $fileId. '" aria-current="true">~', (string) $page[2] ) === 1 && preg_match_all( '~crm-up__row" data-files-id="[0-9a-f]+" aria-current~', (string) $page[2] ) === 1 && $has( $page, 'crm-up__new' ) === false );
$other = cfFile( $web, $uf, 'Back.pdf', 'PDF-BYTES', [ 'kind' => 'owner', 'id' => '' ], true, 'application/pdf', 60 );
$page = $get( 'ann', '/portal/upload' );
check( 'a file of the owner in the folder is listed with the mark that it is new, and the newest stands first', $has( $page, 'Back.pdf' ) && strpos( (string) $page[2], 'Ann Notes.txt' ) < strpos( (string) $page[2], 'Back.pdf' ) && $has( $page, 'crm-up__new' ) );
$en = $get( 'ann', '/portal/upload', [ 'locale' => 'en_US' ] );
check( 'in English the page speaks English: the head, the form and the list have no key and no German in them', $en[0] === 200 && $has( $en, 'id="crm-up-form-heading">'. shippedWord( '/feature/crm-files/upload/send', [], 'en_US' ). '</h2>' ) && $has( $en, 'id="crm-up-heading">'. shippedWord( '/feature/crm-files/upload/heading', [], 'en_US' ). '</h2>' ) && preg_match( '~\[\[/feature/~', (string) $en[2] ) === 0 && $has( $en, shippedWord( '/_nino/webpage/portal/upload/title' ) ) === false && $has( $en, shippedWord( '/_nino/webpage/portal/upload/title', [], 'en_US' ) ) && $has( $en, 'Back.pdf' ) );
[ $madeY, $madeM, $madeD ] = explode( '-', substr( (string) $files( $uf )[0]['created'], 0, 10 ) );
$madeDe = $get( 'ann', '/portal/upload', [ 'locale' => 'de_DE' ] );
check( 'the day of a file is written in the order of the language of the page: d.m.Y in German, m/d/Y in American English', $has( $madeDe, '>'. $madeD. '.'. $madeM. '.'. $madeY. '<' ) && $has( $en, '>'. $madeM. '/'. $madeD. '/'. $madeY. '<' ) && $has( $en, $madeD. '.'. $madeM. '.'. $madeY ) === false );
check( 'the page says nothing of a file the member may not list: a hidden file of the folder is not in the list', ( function() use ( &$web, $uf, $get ): bool { cfFile( $web, $uf, 'Hidden.txt', 'H', [ 'kind' => 'owner', 'id' => '' ], false ); return str_contains( (string) $get( 'ann', '/portal/upload' )[2], 'Hidden.txt' ) === false; } )() );

// What a file or a project is called enters the markup escaped: a name that is markup is text on the page of the uploads and on the start page
$markup = cfFile( $web, $uf, 'a<b>Bold</b>&amp;.txt', 'M', [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain', 1 );
$markedProject = cfProject( $web, (int) $ada['id'], '<u>Under</u> "q"' );
cfFile( $web, \Nino\Modules\CrmFiles\Folders::of( $web, (string) $markedProject['project']['id'] ), 'Fresh.mp3', 'F', [ 'kind' => 'owner', 'id' => '' ], true, 'audio/mpeg', 1 );
$escaped = $get( 'ann', '/portal/upload' );
$escapedStart = $get( 'ann', '/portal' );
check( 'what a file or a project is called is text on the page: a name with markup characters (what Files keeps of it) is escaped on the page of the uploads, and the title of a project that is markup is escaped on the start page', $has( $escaped, 'b&gt;&amp;amp;.txt' ) && $has( $escaped, '>b>&amp;.txt' ) === false && $has( $escapedStart, '&lt;u&gt;Under&lt;/u&gt; &quot;q&quot;' ) && $has( $escapedStart, '<u>Under</u>' ) === false );

echo "The page for those it is not for\n";

$visitor = $get( '', '/portal/upload' );
check( 'a visitor is shown the door of the portal - a 200 with the sign-in - and no form and no file', $visitor[0] === 200 && $has( $visitor, 'class="crm-door' ) && $has( $visitor, 'crm-head__title' ) === false && $has( $visitor, 'files-upload' ) === false && $has( $visitor, 'Back.pdf' ) === false );
$eveSeen = $get( 'eve', '/portal/upload' );
check( 'a member of a group whose account is linked to no client is no member for the portal: it is shown the door, and no form and no file', $eveSeen[0] === 200 && $has( $eveSeen, 'class="crm-door' ) && $has( $eveSeen, 'crm-head__title' ) === false && $has( $eveSeen, 'files-upload' ) === false && $has( $eveSeen, 'Back.pdf' ) === false );
$danSeen = $get( 'dan', '/portal/upload' );
check( 'the account of another client has its own page: its form carries its own folder and none of the files of the first client', $has( $danSeen, 'Back.pdf' ) === false && $has( $danSeen, 'name="folder" value="'. $danFolder. '"' ) && $has( $danSeen, 'name="folder" value="'. $uf. '"' ) === false );
\Nino\Modules\Crm\Db::exec( $web, 'INSERT INTO files_closing ( grp, since ) VALUES ( :g, :s )', [ 'g' => cfGroup( $ada ), 's' => '2026-01-01T00:00:00Z' ] );
$closing = $get( 'ann', '/portal/upload' );
\Nino\Modules\Crm\Db::exec( $web, 'DELETE FROM files_closing WHERE grp = :g', [ 'g' => cfGroup( $ada ) ] );
check( 'the folder is Files\' to give: for a group that is being closed the page says the upload cannot be reached - no form, no file - and the entry of the navigation is not there', $closing[0] === 200 && $has( $closing, 'crm-up__empty' ) && $has( $closing, shippedPiece( '/feature/crm-files/upload/off' ) ) && $has( $closing, shippedPiece( '/feature/crm-files/upload/preparing' ) ) === false && $has( $closing, 'files-upload' ) === false && $has( $closing, 'Back.pdf' ) === false && $has( $closing, 'href="/portal/upload"' ) === false );
// A client the owner made no upload folder for: the area is being set up, which is not what a folder that Files withholds says
$fay = cfClient( $web, [ 'name' => 'Fay Example' ] );
$fayMember = cfMember( $web, $mails, 'fay', cfGroup( $fay ) );
cfSignIn( $web, 'admin@example.org' );
\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $fay['id'], $fayMember['id'] );
$S['fay'] = (array) ( $web['./cf/members']['fay'] ?? [] );
$fayPage = $get( 'fay', '/portal/upload' );
check( 'where the client has no folder for uploads yet the page says the area is being set up - no form, no file - and not that the upload cannot be reached', $fayPage[0] === 200 && $has( $fayPage, 'crm-up__empty' ) && $has( $fayPage, shippedPiece( '/feature/crm-files/upload/preparing' ) ) && $has( $fayPage, shippedPiece( '/feature/crm-files/upload/off' ) ) === false && $has( $fayPage, 'files-upload' ) === false );
\Nino\Modules\Crm\Settings::set( $web, 'privacy_text', 'Privacy text' );
$held = $get( 'ann', '/portal/upload' );
check( 'while a step of the gate is pending the portal leads to the step - a 303 to the page of the privacy policy, with the page asked for to come back to - and draws no form and no file', $held[0] === 303 && str_starts_with( (string) ( $held[1]['Location'] ?? '' ), '/portal/datenschutz' ) && $has( $held, 'files-upload' ) === false && $has( $held, 'Back.pdf' ) === false );
$beforeHeld = count( $files( $uf ) );
$heldPut = $put( 'ann', $uf, 'Held.txt', 'HELD' );
check( 'and the route of Files takes no file from that client either: the folder is not its to use', $heldPut[0] === 404 && count( $files( $uf ) ) === $beforeHeld );
// The step is the client's: a member of its group that has no account of the portal is held back by it as well, in reading and in sending
$eveHeldPut = $put( 'eve', $uf, 'EveHeld.txt', 'EH' );
$eveHeldGet = $get( 'eve', '/.files/'. $song['id'] );
check( 'while a step of the gate is pending a member of the group of the client that has no account of the portal sends nothing and reads nothing through the route of Files: a 404 for both', $eveHeldPut[0] === 404 && count( $files( $uf ) ) === $beforeHeld && $eveHeldGet[0] === 404 );
\Nino\Modules\Crm\Settings::set( $web, 'privacy_text', '' );
$eveFreeGet = $get( 'eve', '/.files/'. $song['id'] );
check( 'once no step is pending the same member reads the file: a 200', $eveFreeGet[0] === 200 );

echo "The start page and the list of the projects\n";

$mark( 'ann', '2000-06-01T00:00:00Z' );
$start = $get( 'ann', '/portal' );
check( 'the start page has the key figure of the new files, the row of the files in the card with the project and the count, and what is new in the line of the news', $has( $start, 'data-kpi="files"' ) && $has( $start, 'data-card="files"' ) && $has( $start, shippedWord( '/feature/crm-files/card/new-one', [ '{count}' => '1' ] ) ) && $has( $start, 'P-0001 Mix' ) === true );
check( 'what is new since the visit before this one is a line of its own: the files of both projects count, and the way leads to the list of the projects where more than one has some', preg_match( '~data-card="fresh".*?href="/portal/projekte">.*?'. preg_quote( shippedWord( '/feature/crm-files/fresh/files-many', [ '{count}' => '2' ] ), '~' ). '~s', (string) $start[2] ) === 1 );
$list = $get( 'ann', '/portal/projects', [ 'locale' => 'en_US' ] );
check( 'the list of the projects has the count of the files beside the project', $has( $list, 'data-package="files"' ) && $has( $list, '</span> '. shippedWord( '/feature/crm-files/pill/file-one', [], 'en_US' ). '</span>' ) );
$mark( 'ann', '2999-01-01T00:00:00Z' );
check( 'with the visit before this one in the future nothing is new: no key figure and no card of the files', $has( $get( 'ann', '/portal' ), 'data-kpi="files"' ) === false && $has( $get( 'ann', '/portal' ), 'data-card="files"' ) === false );
$mark( 'ann', '2000-06-01T00:00:00Z' );
cfFile( $web, $mixFolder, 'Own.mp3', 'O', [ 'kind' => 'member', 'id' => $ann['id'] ], true, 'audio/mpeg', 1 );
cfAs( $web, 'ann' );
$readOwn = array_column( \Nino\Modules\CrmFiles\Start::read( $web, (array) \Nino\Modules\Crm\Clients::get( $web, (int) $ada['id'] ) ), null, 'project' );
cfAs( $web, '' );
cfSignIn( $web, 'admin@example.org' );
check( 'a file the member put into a project folder itself is no news to the member, and it is one of the files of the project', ( $readOwn[$mixId]['files'] ?? 0 ) === 2 && ( $readOwn[$mixId]['new'] ?? 0 ) === 1 && ( $readOwn[$mixId]['fresh'] ?? 0 ) === 1 );
$bobStart = $get( 'bob', '/portal/projects' );
check( 'the files of a project that is released to the client are not counted for it while the download is closed, and a client that has no project of its own shows none', $has( $bobStart, 'data-package="files"' ) === false );
cfAs( $web, '' );
cfSignIn( $web, 'admin@example.org' );
cfPost( $web, 'crm-files/download', [ 'id' => $mixId, 'on' => true ] );
$final = cfFile( $web, $mixFolder, 'Final.mp3', 'FIN', [ 'kind' => 'owner', 'id' => '' ], true, 'audio/mpeg', 5, true );
$bobList = $get( 'bob', '/portal/projects' );
check( 'with the download open the guest has the count of what it may read in the list of the projects, in a project that is not its own, and no more than that', $has( $bobList, 'data-package="files"' ) && $has( $bobList, '<span class="crm-projects__number">1</span>' ) );
check( 'the account of a client the project is not released to has no count and no news', $has( $get( 'dan', '/portal/projects' ), 'data-package="files"' ) === false && $has( $get( 'dan', '/portal' ), 'data-card="files"' ) === false );
check( 'a visitor has none of it: no card, no key figure, no count', $has( $get( '', '/portal' ), 'data-card="files"' ) === false );
\Nino\Modules\Crm\Settings::set( $web, 'privacy_text', 'Privacy text' );
check( 'while a step of the gate is pending the figures are not drawn for the client', $has( $get( 'ann', '/portal' ), 'data-card="files"' ) === false );
\Nino\Modules\Crm\Settings::set( $web, 'privacy_text', '' );

echo "The route of Files with what a page of a customer could post\n";

$count = count( $files( $uf ) );
$jump = $put( 'ann', $uf, '../../evil.txt', 'JUMP' );
$entries = $files( $uf );
check( 'a name with a path jump is stored as a name without it: the file is in the folder, under a clean name, and nothing is written outside the folder of the bytes', $jump[0] === 200 && count( $entries ) === $count + 1 && array_filter( $entries, static fn( array $e ): bool => str_contains( (string) $e['name'], '/' ) || str_contains( (string) $e['name'], '..' ) ) === [] && is_file( dirname( $where, 1 ). '/evil.php' ) === false && is_file( $where. '/evil.php' ) === false );
$count = count( $files( $uf ) );
$null = $put( 'ann', $uf, "Nu\0ll.txt", 'NULL' );
check( 'a name with a null byte is stored without the byte: the file is in the folder and no name of the folder has a control character', $null[0] === 200 && count( $files( $uf ) ) === $count + 1 && array_filter( $files( $uf ), static fn( array $e ): bool => preg_match( '/[\x00-\x1f]/', (string) $e['name'] ) === 1 ) === [] );
$count = count( $files( $uf ) );
$bare = $put( 'ann', $uf, 'NoToken.txt', 'NT', [ 'token' => false ] );
check( 'a post without the token of the session is refused and stores nothing', $bare[0] === 403 && count( $files( $uf ) ) === $count );
$foreign = $put( 'dan', $uf, 'Foreign.txt', 'FO' );
check( 'the account of another client cannot send into the folder of the first: refused, and nothing is stored', $foreign[0] === 404 && count( $files( $uf ) ) === $count );
$danFile = cfFile( $web, $danFolder, 'Dan Secret.txt', 'DAN', [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' );
$foreignPage = $get( 'ann', '/portal/upload?file='. $danFile['id'] );
$injected = $get( 'ann', '/portal/upload?file='. rawurlencode( '"><script>alert(1)</script>' ) );
check( 'the id of a file that is another client\'s in the address shows nothing of it and marks no row, and an address that is markup is not echoed: it is no id', $foreignPage[0] === 200 && $has( $foreignPage, 'Dan Secret' ) === false && $has( $foreignPage, $danFile['id'] ) === false && preg_match( '~crm-up__row" data-files-id="[0-9a-f]+" aria-current~', (string) $foreignPage[2] ) === 0
	&& $has( $injected, '<script>alert(1)' ) === false && $has( $injected, 'alert(1)' ) === false );
$foreignGet = $get( 'ann', '/.files/'. $danFile['id'] );
check( 'and the file route of Files does not give the file of another client to the member', $foreignGet[0] === 404 );
$mixCount = count( $files( $mixFolder ) );
$mixPut = $put( 'ann', $mixFolder, 'ToProject.txt', 'TP' );
check( 'a member cannot send into the folder of a project: that folder is no upload folder', $mixPut[0] === 404 && count( $files( $mixFolder ) ) === $mixCount );
$guestPut = $put( 'bob', $uf, 'Guest.txt', 'GU' );
check( 'a guest of a released project has no right to the folder of the client the project is released by', $guestPut[0] === 404 && count( $files( $uf ) ) === $count );
$evePut = $put( 'eve', $uf, 'Eve.txt', 'EV' );
check( 'a member of the group whose account is linked to no client is no member of the portal - the page of the uploads is the door for it - and with no step pending the route of Files is the group\'s own: the upload is taken, and the file is the member\'s', $evePut[0] === 200 && count( $files( $uf ) ) === $count + 1 && count( array_filter( $files( $uf ), static fn( array $e ): bool => ( $e['by']['id'] ?? '' ) === $eve['id'] ) ) === 1 );
$count = count( $files( $uf ) );
$visitorPut = $put( '', $uf, 'Visitor.txt', 'VI' );
check( 'a visitor sends nothing', $visitorPut[0] === 404 && count( $files( $uf ) ) === $count );
$big = $put( 'ann', $uf, 'Big.txt', str_repeat( 'B', 4 * 1024 * 1024 ) );
check( 'a file over the size the route takes in one chunk is refused: nothing of it is stored', $big[0] === 400 && count( $files( $uf ) ) === $count );

echo "The mail to the owner\n";

$GLOBALS['cpMails'] = [];
$quiet = $put( 'ann', $uf, 'Quiet.txt', 'QU' );
check( 'with notifyOwner off - the default - an upload of a member sends no mail', $quiet[0] === 200 && $GLOBALS['cpMails'] === [] );
\Nino\Features::saveSettings( $web, 'files', [ 'notifyOwner' => true ] );
$GLOBALS['cpMails'] = [];
$loud = $put( 'ann', $uf, 'Loud.txt', 'LO' );
$loudId = (string) ( array_values( array_filter( $files( $uf ), static fn( array $e ): bool => $e['name'] === 'Loud.txt' ) )[0]['id'] ?? '' );
$sent = $GLOBALS['cpMails'];
check( 'with notifyOwner on one mail goes to the contact address of the owner for the upload, naming the file and the one who sent it',
	$loud[0] === 200 && count( $sent ) === 1 && ( $sent[0]['to'] ?? '' ) === 'owner@example.org' && str_contains( (string) ( $sent[0]['body'] ?? '' ), 'Loud.txt' ) && str_contains( (string) ( $sent[0]['body'] ?? '' ), 'Ann' ) && $loudId !== '' );
\Nino\Features::saveSettings( $web, 'files', [ 'notifyOwner' => false ] );

echo "The cost of the pages\n";

$GLOBALS['cpCounting'] = true;
$cost = static function( string $who, string $uri ) use ( $get ): array {

	$GLOBALS['cpStatements'] = 0;
	$r = $get( $who, $uri );

	return [ $r[0], $GLOBALS['cpStatements'] ];
};
$zed = cfClient( $web, [ 'name' => 'Zed Example' ] );
$zedMade = cfProject( $web, (int) $zed['id'], 'Big' );
$zedFolder = \Nino\Modules\CrmFiles\Folders::of( $web, (string) $zedMade['project']['id'] );
$zedUp = (string) cfBody( $web, 'crm-files/upload-folder', [ 'client' => (int) $zed['id'] ] )['folder']['id'];
$zedMember = cfMember( $web, $mails, 'zed', cfGroup( $zed ) );
cfSignIn( $web, 'admin@example.org' );
\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $zed['id'], $zedMember['id'] );
$S['zed'] = (array) ( $web['./cf/members']['zed'] ?? [] );
$costs = [];

foreach( [ 20 => 20, 200 => 180 ] as $total => $add ) {

	for( $i = 0; $i < $add; $i++ )
		foreach( [ $zedFolder, $zedUp ] as $folderOf )
			cfFile( $web, $folderOf, 'Take.'. sprintf( '%03d', $i + $total ). '.mp3', 'T' );

	$costs[$total] = [ 'start' => $cost( 'zed', '/portal' ), 'list' => $cost( 'zed', '/portal/projects' ), 'upload' => $cost( 'zed', '/portal/upload' ) ];
}

$GLOBALS['cpCounting'] = false;
$bounds = [ 'start' => 70, 'list' => 68, 'upload' => 45 ];

foreach( $bounds as $page => $bound )
	check( 'the page '. $page. ' of a client with 20 and with 200 files in a project (and in its folder of uploads) makes the same few statements of the database - '. $costs[20][$page][1]. ' and '. $costs[200][$page][1]. ', no more than '. $bound. ' - whatever the number of files: what the rules ask for a folder is asked once for the request',
		$costs[20][$page][0] === 200 && $costs[200][$page][0] === 200 && $costs[200][$page][1] <= $bound && $costs[200][$page][1] <= $costs[20][$page][1] + 10 );

echo "What an upload asks afresh\n";

// The questions a list asks for each file are kept for the request; the question of an upload is not. The first question is asked for the same folder and the same account, then a second connection to the database (the app data of the suite) changes
// what the answer depends on, and the upload that follows is asked in the same request
$closingFor = static function( string $who ) use ( $where, &$S, $uf ): array {

	$a = cpRequest( $where, $S[$who] );
	$asked = [ 'a' => $a, 'member' => \Nino\Modules\Members::current( $a ), 'folder' => \Nino\Modules\Files\Store::folder( $a, $uf ) ];

	return $asked;
};
$one = $closingFor( 'ann' );
$a = $one['a'];
$readFirst = \Nino\Modules\Files::folderAllowed( $a, $one['folder'], $one['member'], 'read' );
\Nino\Modules\Crm\Db::exec( $web, 'INSERT INTO files_closing ( grp, since ) VALUES ( :g, :s )', [ 'g' => cfGroup( $ada ), 's' => '2026-01-01T00:00:00Z' ] );
$uploadAfter = \Nino\Modules\Files::folderAllowed( $a, $one['folder'], $one['member'], 'upload' );
\Nino\Modules\Crm\Db::exec( $web, 'DELETE FROM files_closing WHERE grp = :g', [ 'g' => cfGroup( $ada ) ] );
check( 'a group that starts to be closed after the folder was asked about for a list is shut to the upload that follows in the same request: the upload asks the database afresh', $readFirst === true && $uploadAfter === false );

\Nino\Modules\Crm\Settings::set( $web, 'privacy_text', 'Privacy text' );
$agreed = \Nino\Modules\Crm\Records::insert( $web, \Nino\Modules\Crm\Db::pdo( $web ), [ 'kind' => \Nino\Modules\CrmPortal\Privacy::KIND, 'origin' => \Nino\Modules\CrmPortal::KEY, 'source' => \Nino\Modules\CrmPortal::KEY, 'client_id' => (int) $ada['id'],
	'member' => [ 'id' => (string) $ann['id'], 'email' => (string) $ann['email'], 'name' => (string) $ann['name'] ], 'shown' => 'Privacy text', 'ip' => '127.0.0.1', 'agent' => 'Smoke' ] );
$two = $closingFor( 'ann' );
$a = $two['a'];
$gateFirst = \Nino\Modules\Files::allowed( $a, $files( $uf )[0] ?? [] );
$kept = \Nino\Modules\Crm\Db::row( $web, 'SELECT id FROM records WHERE client_id = :c AND kind = :k', [ 'c' => (int) $ada['id'], 'k' => \Nino\Modules\CrmPortal\Privacy::KIND ] );
\Nino\Modules\Crm\Db::exec( $web, 'DELETE FROM records WHERE client_id = :c AND kind = :k', [ 'c' => (int) $ada['id'], 'k' => \Nino\Modules\CrmPortal\Privacy::KIND ] );
$gateUpload = \Nino\Modules\Files::folderAllowed( $a, $two['folder'], $two['member'], 'upload' );
\Nino\Modules\Crm\Settings::set( $web, 'privacy_text', '' );
check( 'a client whose agreement to the privacy text is gone after the account was asked about for a list has a step of the gate pending for the upload that follows in the same request: the upload asks the database afresh', is_array( $agreed ) === true && $kept !== null && $gateFirst === true && $gateUpload === false );

echo "The upload against the deletion of the client, in a second process\n";

$run = static function( string $tag, string $mode, string $whereOf, array $env ) use ( $features, $root, $signals ): array {

	$go = $signals. '/go-'. bin2hex( random_bytes( 5 ) ). '-'. $tag;
	$spawned = cfSpawn( __FILE__, [ 'worker', $features, $whereOf, $go ], $env + [ 'CP_MODE' => $mode, 'CF_INI' => '', 'NINO_ROOT' => $root ] );

	return [ 'go' => $go, 'spawned' => $spawned, 'pid' => (int) ( proc_get_status( $spawned[0] )['pid'] ?? 0 ) ];
};
$start = static function( array $one ): void { cfAwait( $one['go']. '-up' ); touch( $one['go']. '-go' ); };
$answerOf = static fn( array $one ): array => (array) json_decode( cfFinish( $one['spawned'] )[0], true );
$raceWorld = static function( string $name ) use ( &$mails ): array {

	[ $project, $at ] = cfWorld( $name, [ 'crm-portal' ] );
	$w = cfRequest( $at );
	cfSignIn( $w, 'admin@example.org' );
	$client = cfClient( $w, [ 'name' => 'Race '. $name ] );
	$folder = (string) cfBody( $w, 'crm-files/upload-folder', [ 'client' => (int) $client['id'] ] )['folder']['id'];
	$m = [];
	cfTransport( $w, $m );
	$member = cfMember( $w, $m, 'ron', cfGroup( $client ) );
	cfSignIn( $w, 'admin@example.org' );
	\Nino\Modules\CrmPortal\Accounts::link( $w, (int) $client['id'], $member['id'] );

	return [ $w, $at, $client, $folder, (array) $w['./cf/members']['ron'] ];
};
$left = static function( array &$w, string $folder ): array {

	unset( $w['./files/store/parsed'] );

	return [ 'files' => array_values( \Nino\Modules\Files\Store::files( $w, $folder ) ), 'folder' => \Nino\Modules\Files\Store::folder( $w, $folder ) ];
};

// 1. The upload is through while the deletion is held inside its transaction: the file is in the folder, and the deletion that follows takes the file, its folder and its bytes with the client
[ $w1, $at1, $c1, $f1, $s1 ] = $raceWorld( 'cp-race-1' );
$D = $run( 'D', 'delete', $at1, [ 'CP_HOLD' => '1', 'CP_CLIENT' => (string) $c1['id'], 'CP_NUMBER' => (string) $c1['number'] ] );
$start( $D );
cfAwait( $D['go']. '-held' );
$U = $run( 'U', 'upload', $at1, [ 'CP_SESSION' => json_encode( $s1 ), 'CP_FOLDER' => $f1 ] );
$start( $U );
$uploadAnswer = $answerOf( $U );
$inside = $left( $w1, $f1 );
$bytesInside = count( (array) glob( $at1. '/private/data/files/*' ) );
touch( $D['go']. '-release' );
$deleteAnswer = $answerOf( $D );
$after = $left( $w1, $f1 );
check( 'an upload that is through while the deletion of the client is held in its transaction is the customer\'s: it is answered with a 200 and is in the folder - and once the deletion has committed neither the file, nor its folder, nor its bytes are left of the client',
	$uploadAnswer['status'] === 200 && count( $inside['files'] ) === 1 && $bytesInside === 1 && $deleteAnswer['answer'] === '200 -' && $after['files'] === [] && $after['folder'] === null && glob( $at1. '/private/data/files/*' ) === [] && $uploadAnswer['warnings'] === [] && $deleteAnswer['warnings'] === [] );

// 2. The other order: the deletion has committed when the upload comes - the customer's session is still there, the folder is not
[ $w2, $at2, $c2, $f2, $s2 ] = $raceWorld( 'cp-race-2' );
$D = $run( 'D', 'delete', $at2, [ 'CP_HOLD' => '0', 'CP_CLIENT' => (string) $c2['id'], 'CP_NUMBER' => (string) $c2['number'] ] );
$start( $D );
$deleteAnswer = $answerOf( $D );
$U = $run( 'U', 'upload', $at2, [ 'CP_SESSION' => json_encode( $s2 ), 'CP_FOLDER' => $f2 ] );
$start( $U );
$uploadAnswer = $answerOf( $U );
$after = $left( $w2, $f2 );
check( 'an upload that comes once the client is deleted is refused as for a folder that is not there, and it leaves nothing: no file, no folder and no bytes', $deleteAnswer['answer'] === '200 -' && $uploadAnswer['status'] === 404 && $after['files'] === [] && $after['folder'] === null && glob( $at2. '/private/data/files/*' ) === [] );

// 3. Rounds of both at once, with a spread of the moment the second one starts at: wherever the two meet, nothing of the client is left and neither process says a thing to the log. The rounds go on until both ends have come
// (an upload that is through before the deletion, and one that is refused after it) - at least three and at most 60 - and CP_ROUNDS asks for more
$rounds = max( 3, (int) getenv( 'CP_ROUNDS' ) );
$mostRounds = max( $rounds, 60 );
$kept = [];
$statuses = [];
[ $w3, $at3 ] = $raceWorld( 'cp-race-3' );

for( $round = 0; $round < $mostRounds && ( $round < $rounds || ( $statuses['200'] ?? 0 ) === 0 || ( $statuses['404'] ?? 0 ) === 0 ); $round++ ) {

	// The routes of the site count what comes from one address: each round is a new visitor to them
	ninoCountersReset( $w3 );
	$c = cfClient( $w3, [ 'name' => 'Round '. $round ] );
	$f = (string) cfBody( $w3, 'crm-files/upload-folder', [ 'client' => (int) $c['id'] ] )['folder']['id'];
	$m = [];
	cfTransport( $w3, $m );
	$member = cfMember( $w3, $m, 'r'. $round, cfGroup( $c ) );
	cfSignIn( $w3, 'admin@example.org' );
	\Nino\Modules\CrmPortal\Accounts::link( $w3, (int) $c['id'], $member['id'] );
	$D = $run( 'D'. $round, 'delete', $at3, [ 'CP_HOLD' => '0', 'CP_CLIENT' => (string) $c['id'], 'CP_NUMBER' => (string) $c['number'] ] );
	$U = $run( 'U'. $round, 'upload', $at3, [ 'CP_SESSION' => json_encode( $w3['./cf/members']['r'. $round] ), 'CP_FOLDER' => $f ] );
	cfAwait( $D['go']. '-up' );
	cfAwait( $U['go']. '-up' );
	$first = random_int( 0, 1 ) === 0 ? [ $D, $U ] : [ $U, $D ];
	touch( $first[0]['go']. '-go' );
	usleep( random_int( 0, (int) ( getenv( 'CP_SPREAD' ) ?: 300000 ) ) );
	touch( $first[1]['go']. '-go' );
	$d = $answerOf( $D );
	$u = $answerOf( $U );
	$statuses[(string) ( $u['status'] ?? '?' )] = ( $statuses[(string) ( $u['status'] ?? '?' )] ?? 0 ) + 1;
	$rest = $left( $w3, $f );

	// Three answers are true. 200: the upload was through before the deletion took the client. 404: it came after, for a folder that is not there. 400 files_chunk: it was begun, and the deletion took its part (Files::dropParts() before the folders go) between the last
	// byte and the putting together of the file - the upload is gone, and nothing of it is left. A 400 with any other code is a failure of the upload that has nothing to do with the deletion. Measured in 120 rounds: one 400 of this kind, none in 30 runs of 3 rounds
	$told = is_array( $u['body'] ?? null ) === true ? $u['body'] : [];
	$honest = ( $u['status'] ?? 0 ) === 400 && ( $told['code'] ?? '' ) === 'files_chunk';

	if( ( $d['answer'] ?? '' ) !== '200 -' || ( in_array( $u['status'] ?? 0, [ 200, 404 ], true ) === false && $honest === false ) || $rest['files'] !== [] || $rest['folder'] !== null || glob( $at3. '/private/data/files/*' ) !== [] || ( $d['warnings'] ?? [ 'x' ] ) !== [] || ( $u['warnings'] ?? [ 'x' ] ) !== [] )
		$kept[] = [ 'round' => $round, 'delete' => $d, 'upload' => $u, 'files' => count( $rest['files'] ), 'folder' => $rest['folder'] !== null ];
}

check( 'in '. ( $round ). ' rounds of an upload and the deletion of its client at the same time - the answers of the uploads: '. json_encode( $statuses ). ' - the deletion is through each time, the upload is answered with a 200, refused for a folder that is not there or refused as an upload that is gone, and nothing of the client is left and no process wrote to the log', $kept === [] );
check( 'both ends of the race came: an upload that was through before the deletion took the client (a 200, and it was erased with the rest), and an upload that came after it was refused (a 404)', ( $statuses['200'] ?? 0 ) > 0 && ( $statuses['404'] ?? 0 ) > 0 );

if( $kept !== [] )
	fwrite( STDERR, mb_substr( json_encode( $kept ), 0, 2000 ). "\n" );

ninoDone( $web );

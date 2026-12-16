<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-files-portal-project-smoke.php		The files on the page of a project in the REAL portal, over real requests: the three tabs (preview, files, media) with their counts and what is new, the tab a file in the address opens, the player and its versions - on the page and
 *																				as the piece the page asks for on its own -, the files that were removed, the way to save one file and the ZIP of the final files of a project, for a member, for a guest of a released project, for the account of another client, for
 *																				an account that is linked to no client, for a visitor, for a gate step that is pending and for an account that is gone - with the ids of other clients, projects and files, a name that is markup and a request without the session.
 *
 *	Usage: php features/CrmFiles/tests/crm-files-portal-project-smoke.php
 *	       NINO_ROOT=../nino php features/CrmFiles/tests/crm-files-portal-project-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/helpers.php';

// The same file is the second process of the race: it is started with 'worker' and the features directory of the run
$worker = ( $argv[1] ?? '' ) === 'worker';

if( $worker === true )
	$features = (string) $argv[2];
else {
	$features = sys_get_temp_dir(). '/nino-crm-files-project-'. bin2hex( random_bytes( 6 ) );
	mkdir( $features, 0755, true );

	foreach( [ 'Basis', 'Members', 'Files', 'Crm', 'CrmFiles', 'CrmPortal' ] as $name )
		cfCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

	cfCopy( __DIR__. '/fixtures/CrmFilesPlayer', $features. '/CrmFilesPlayer' );
}

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-files-portal-project-smoke.php names its own features directory\n" );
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

$signals = sys_get_temp_dir(). '/nino-crm-files-project-signals-'. bin2hex( random_bytes( 6 ) );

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

	// The ZIP of the final files of a project, as the member of its client asks for it
	$GLOBALS['cpWhere'] = $whereOf;
	$session = (array) json_decode( (string) getenv( 'CP_SESSION' ), true );
	touch( $go. '-up' );

	while( is_file( $go. '-go' ) === false )
		usleep( 200 );

	$answer = cpServe( $whereOf, $session, '/.crm/files/final.zip?project='. rawurlencode( (string) getenv( 'CP_PROJECT' ) ) );
	$path = $answer[3]['./crm-files/zip/pending'][0] ?? null;
	$names = [];
	$zip = new \ZipArchive();

	if( $answer[0] === 200 && is_string( $path ) === true && $zip->open( $path ) === true ) {

		for( $at = 0; $at < $zip->numFiles; $at++ )
			$names[(string) $zip->getNameIndex( $at )] = (string) $zip->getFromIndex( $at );

		$zip->close();
	}

	ksort( $names );
	echo json_encode( [ 'status' => $answer[0], 'names' => $names, 'warnings' => ninoWarnings() ] );
	exit( 0 );
}

echo "The world\n";

[ $project, $where ] = cfWorld( 'cf-project', [ 'crm-portal', 'crm-files-player' ] );
$web = cfRequest( $where );
cfSignIn( $web, 'admin@example.org' );
ninoWarnings();

// The page of a project is a page of the site: the project gives it its address, as the pages of the portal are tested with
$web['/nino/http/routes']['GET://portal/projects'] = [ 'uri' => '/portal/projects', 'body' => '<p>page</p>' ];

$ada = cfClient( $web );
$bea = cfClient( $web, [ 'name' => 'Bea Example' ] );
$dan = cfClient( $web, [ 'name' => 'Dan Example' ] );
$mixId = (string) cfProject( $web, (int) $ada['id'], 'Mix' )['project']['id'];
$secretId = (string) cfProject( $web, (int) $dan['id'], 'Secret' )['project']['id'];
$mixFolder = \Nino\Modules\CrmFiles\Folders::of( $web, $mixId );
$secretFolder = \Nino\Modules\CrmFiles\Folders::of( $web, $secretId );
$mails = [];
cfTransport( $web, $mails );
$ann = cfMember( $web, $mails, 'ann', cfGroup( $ada ) );
$bob = cfMember( $web, $mails, 'bob', cfGroup( $bea ) );
$danMember = cfMember( $web, $mails, 'dan', cfGroup( $dan ) );
$eve = cfMember( $web, $mails, 'eve', cfGroup( $ada ) );
cfSignIn( $web, 'admin@example.org' );
\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $ada['id'], $ann['id'] );
\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $bea['id'], $bob['id'] );
\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $dan['id'], $danMember['id'] );
\Nino\Modules\Crm\Projects::shareCrm( $web, $mixId, (int) $bea['id'] );
$GLOBALS['cpWhere'] = $where;

$owner = [ 'kind' => 'owner', 'id' => '' ];
$song1 = cfFile( $web, $mixFolder, 'Song.01.mp3', 'SONG-ONE', $owner, true, 'audio/mpeg', 90000 );
$song2 = cfFile( $web, $mixFolder, 'Song.02.mp3', 'SONG-TWO', $owner, true, 'audio/mpeg', 5 );
$other = cfFile( $web, $mixFolder, 'Other.01.mp3', 'OTHER-ONE', $owner, true, 'audio/mpeg', 90000 );
$hidden = cfFile( $web, $mixFolder, 'Hidden.01.mp3', 'HIDDEN', $owner, false, 'audio/mpeg' );
$cover = cfFile( $web, $mixFolder, 'Cover.png', 'PNG-BYTES', $owner, true, 'image/png' );
$final1 = cfFile( $web, $mixFolder, 'Master.mp3', 'FINAL-ONE', $owner, true, 'audio/mpeg', 5, true );
$final2 = cfFile( $web, $mixFolder, 'Booklet.pdf', 'FINAL-TWO', $owner, true, 'application/pdf', 5, true );
$finalHidden = cfFile( $web, $mixFolder, 'Draft.mp3', 'FINAL-HIDDEN', $owner, false, 'audio/mpeg', 5, true );
$finalGone = cfFile( $web, $mixFolder, 'Old.wav', 'FINAL-GONE', $owner, true, 'audio/wav', 5, true );
$markup = cfFile( $web, $mixFolder, 'x[[/feature/crm-files/project/all]]<img src=x onerror=alert(1)>.txt', 'MARKUP', $owner, true, 'text/plain' );
$secret1 = cfFile( $web, $secretFolder, 'Secret.01.mp3', 'SECRET-ONE', $owner, true, 'audio/mpeg' );
$secret2 = cfFile( $web, $secretFolder, 'Secret-final.mp3', 'SECRET-FINAL', $owner, true, 'audio/mpeg', 5, true );
cfPost( $web, 'crm-files/remove', [ 'id' => $other['id'] ] );
cfPost( $web, 'crm-files/remove', [ 'id' => $finalGone['id'] ] );

$S = [ '' => [] ];

foreach( [ 'ann' => $ann, 'bob' => $bob, 'dan' => $danMember, 'eve' => $eve ] as $who => $member )
	$S[$who] = (array) ( $web['./cf/members'][$who] ?? [] );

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
$has = static fn( array $r, string $needle ): bool => str_contains( (string) $r[2], $needle );
$base = static fn( array $o = [] ): string => ( $o['locale'] ?? 'de_DE' ) === 'en_US' ? '/portal/projects' : '/portal/projekte';
$page = static fn( string $who, string $query = '', array $o = [] ): array => $get( $who, $base( $o ). '?project='. $mixId. $query, $o );
$zipOf = static function( array $r ): ?array {

	$path = $r[3]['./crm-files/zip/pending'][0] ?? null;
	$zip = new \ZipArchive();

	if( is_string( $path ) === false || $zip->open( $path ) !== true )
		return null;

	$names = [];

	for( $at = 0; $at < $zip->numFiles; $at++ )
		$names[(string) $zip->getNameIndex( $at )] = (string) $zip->getFromIndex( $at );

	$zip->close();
	ksort( $names );

	return $names;
};
/**	The section of a tab of the page, and whether it is the open one	*/
$section = static function( array $r, string $tab ): ?array {

	return preg_match( '~<section class="crm-project__section crm-project__section--'. $tab. '" id="crm-project-'. $tab. '"( hidden)?>(.*?)</section>~s', (string) $r[2], $found ) === 1 ? [ $found[1] === '', $found[2] ] : null;
};
$id = static fn( array $file ): string => (string) $file['id'];

echo "The tabs of a project\n";

$p = $page( 'ann' );
$a = $p[3];

foreach( [ 'preview', 'files', 'media' ] as $tab )
	check( 'the package has its tab '. $tab. ' at the point tab, with what the portal asks of it', ( \Nino\Modules\CrmPortal\Slots::find( $a, 'tab', $tab )['claims'] ?? null ) !== null && ( \Nino\Modules\CrmPortal\Slots::find( $a, 'tab', $tab )['when'] ?? null ) !== null );
check( 'the package has its piece of the page at the point fragment', \Nino\Modules\CrmPortal\Slots::find( $a, 'fragment', 'files-player' ) !== null );
check( 'the page of the project has the overview and the three tabs, and the overview stands open', $p[0] === 200 && preg_match_all( '~class="crm-project__tab[^"]*"[^>]*data-tab="(\w+)"~', (string) $p[2], $tabs ) === 4 && $tabs[1] === [ 'overview', 'preview', 'files', 'media' ] );
$badges = static function( array $r ): array {

	preg_match_all( '~<a [^>]*data-tab="(\w+)"[^>]*>(.*?)</a>~s', (string) $r[2], $anchors, PREG_SET_ORDER );

	return array_column( array_map( static fn( array $one ): array => [ $one[1], preg_match( '~crm-project__(new|count)[^>]*>(\d+)<~', $one[2], $found ) === 1 ? $found[1]. ' '. $found[2] : '' ], $anchors ), 1, 0 );
};
check( 'each tab says how many files it has that are on the server - the removed ones are not counted: 2 of the preview, 2 final files, 2 other files', $badges( $p ) === [ 'overview' => '', 'preview' => 'count 2', 'files' => 'count 2', 'media' => 'count 2' ] );
check( 'the tabs say their words in German: Vorschau, Dateien, Medien - and no key of a text is left on the page', $has( $p, 'aria-label="'. shippedWord( '/feature/crm-files/tab/preview' ). '"' ) && $has( $p, 'aria-label="'. shippedWord( '/feature/crm-files/tab/files' ). '"' ) && $has( $p, 'aria-label="'. shippedWord( '/feature/crm-files/tab/media' ). '"' ) && str_contains( (string) $p[2], '[[/feature/' ) === false );
$en = $page( 'ann', '', [ 'locale' => 'en_US' ] );
check( 'in English the tabs say Preview, Files and Media, and the player says its words in English', $en[0] === 200 && $has( $en, 'aria-label="'. shippedWord( '/feature/crm-files/tab/preview', [], 'en_US' ). '"' ) && $has( $en, 'aria-label="'. shippedWord( '/feature/crm-files/tab/files', [], 'en_US' ). '"' ) && $has( $en, 'aria-label="'. shippedWord( '/feature/crm-files/tab/media', [], 'en_US' ). '"' ) && $has( $en, shippedWord( '/feature/crm-files/project/versions', [], 'en_US' ) ) && str_contains( (string) $en[2], '[[/feature/' ) === false && $has( $en, shippedWord( '/feature/crm-files/project/versions' ) ) === false );

// The day of a file is written in the order of the language of the page, in the element that carries exactly that day: the meta of a title, the day of a version and the row of the files tab
$shown = static function( string $iso, string $locale ): string {

	[ $year, $month, $day ] = explode( '-', substr( $iso, 0, 10 ) );

	return $locale === 'en_US' ? $month. '/'. $day. '/'. $year : $day. '.'. $month. '.'. $year;
};
$daysOf = static function( array $answer, string $locale, string $tab, string $pattern ) use ( $section, $shown ): array {

	$pane = $section( $answer, $tab );

	if( $pane === null || preg_match_all( $pattern, $pane[1], $found, PREG_SET_ORDER ) < 1 )
		return [ 'none' ];

	return array_map( static fn( array $one ): bool => isset( $one[2] ) === true ? $one[2] === $shown( $one[1], $locale ) : $one[1] !== '', $found );
};
$pageIn = [ 'de_DE' => $p, 'en_US' => $en ];
$versionDays = static function( string $locale ) use ( $pageIn, $section, $shown ): array {

	preg_match_all( '~<time class="crm-fp__date" datetime="([^"]+)">~', (string) $section( $pageIn[$locale], 'preview' )[1], $found );

	return array_map( static fn( string $iso ): string => $shown( $iso, $locale ), $found[1] );
};
check( 'the meta of a title of the preview carries the day of its file in the order of the language of the page: d.m.Y in German, m/d/Y in American English',
	array_map( static function( string $locale ) use ( $pageIn, $section, $versionDays ): bool {

		preg_match_all( '~<span class="crm-fp__meta">([^<]*)</span>~', (string) $section( $pageIn[$locale], 'preview' )[1], $found );

		return $found[1] !== [] && array_diff( $found[1], $versionDays( $locale ) ) === [];
	}, [ 'de_DE', 'en_US' ] ) === [ true, true ] );
check( 'the day of a version of a title is written in the order of the language of the page, in the element of the version: d.m.Y in German, m/d/Y in American English',
	array_map( static fn( string $locale ): array => $daysOf( $pageIn[$locale], $locale, 'preview', '~<time class="crm-fp__date" datetime="([^"]+)">([^<]*)</time>~' ), [ 'de_DE', 'en_US' ] ) === [ [ true, true ], [ true, true ] ] );
check( 'the day of a file in the row of the files tab is written in the order of the language of the page, in the element of the row: d.m.Y in German, m/d/Y in American English',
	array_map( static fn( string $locale ): array => $daysOf( $pageIn[$locale], $locale, 'files', '~<time class="crm-up__date" datetime="([^"]+)">([^<]*)</time>~' ), [ 'de_DE', 'en_US' ] ) === [ [ true, true, true ], [ true, true, true ] ] );

$preview = $section( $p, 'preview' );
$files = $section( $p, 'files' );
$media = $section( $p, 'media' );
check( 'the preview lists the titles - Song with its newer version - and the player of the first with the route of Files as its source', $preview !== null && $preview[0] === false && str_contains( $preview[1], 'crm-fp__name">Song</span>' ) && str_contains( $preview[1], '<audio class="crm-fp__player" controls preload="none" src="/.files/'. $id( $song2 ). '"' ) );
check( 'the versions of the title are listed - the newer first - and the open one is marked; the removed file of another title says that it is removed', str_contains( $preview[1], 'Song.02.mp3' ) && str_contains( $preview[1], 'Song.01.mp3' ) && strpos( $preview[1], 'Song.02.mp3' ) < strpos( $preview[1], 'Song.01.mp3' ) && preg_match( '~aria-current="true">Song.02.mp3~', $preview[1] ) === 1 && str_contains( $preview[1], 'Other' ) );
check( 'a file the member may not list - hidden - is in no tab, and the files of another client are in none', str_contains( (string) $p[2], 'Hidden' ) === false && str_contains( (string) $p[2], 'Draft' ) === false && str_contains( (string) $p[2], 'Secret' ) === false );
check( 'the files tab lists the final files - the removed one with its sentence and no way to open it - and the media tab the rest', $files !== null && str_contains( $files[1], 'Master.mp3' ) && str_contains( $files[1], 'Booklet.pdf' ) && str_contains( $files[1], 'Old.wav' ) && str_contains( $files[1], 'data-files-gone' ) && $media !== null && str_contains( $media[1], 'Cover.png' ) && str_contains( $media[1], 'Song.0' ) === false );
check( 'the download of the project is closed: no way to save a file, no way to take all home, and the sentence that says so', str_contains( (string) $p[2], '?download=1' ) === false && str_contains( (string) $p[2], 'final.zip' ) === false && $has( $p, shippedPiece( '/feature/crm-files/project/locked' ) ) );
check( 'a name that is markup is text on the page: escaped, its place is no place of the template, and a tag in it is no tag', $media !== null && str_contains( $media[1], '&lt;img src=x onerror=alert(1)&gt;' ) && str_contains( (string) $p[2], '<img src=x' ) === false && str_contains( $media[1], 'Alle Final-Dateien' ) === false );

\Nino\Modules\Crm\Db::exec( $web, 'UPDATE client_accounts SET visited_before = :b WHERE member_id = :m', [ 'b' => gmdate( 'Y-m-d\TH:i:s\Z', time() - 3600 ), 'm' => $ann['id'] ] );
$news = $page( 'ann' );
check( 'what came after the visit before this one is counted as new beside the tab - 1 file of the preview, 2 final files, 2 other files - and the rows say new', $badges( $news ) === [ 'overview' => '', 'preview' => 'new 1', 'files' => 'new 2', 'media' => 'new 2' ] && substr_count( (string) $news[2], 'crm-up__new' ) >= 4 );
\Nino\Modules\Crm\Db::exec( $web, 'UPDATE client_accounts SET visited_before = :b WHERE member_id = :m', [ 'b' => '', 'm' => $ann['id'] ] );

echo "The tab a file opens\n";

$open = static function( array $r ): string {

	foreach( [ 'preview', 'files', 'media', 'overview' ] as $tab )
		if( preg_match( '~crm-project__section--'. $tab. '" id="crm-project-'. $tab. '">~', (string) $r[2] ) === 1 )
			return $tab;

	return '';
};
check( 'with no file in the address the overview is open', $open( $p ) === 'overview' );
check( 'a file of the preview in the address opens the preview and its player, and the version in the address is the one that plays', $open( $page( 'ann', '&file='. $id( $song1 ) ) ) === 'preview' && str_contains( (string) $page( 'ann', '&file='. $id( $song1 ) )[2], 'src="/.files/'. $id( $song1 ). '"' ) );
check( 'a final file opens the files, any other the media', $open( $page( 'ann', '&file='. $id( $final2 ) ) ) === 'files' && $open( $page( 'ann', '&file='. $id( $cover ) ) ) === 'media' );
check( 'the tab in the address wins over the file', $open( $page( 'ann', '&tab=media&file='. $id( $song1 ) ) ) === 'media' );
check( 'a file that is hidden, one of another client, one that is none and what is no id open nothing: the overview stays open', array_unique( array_map( static fn( string $q ): string => $open( $page( 'ann', $q ) ), [ '&file='. $id( $hidden ), '&file='. $id( $secret1 ), '&file='. str_repeat( '0', 12 ), '&file=../../x', '&file[]='. $id( $song1 ), '&file=' ] ) ) === [ 'overview' ] );
check( 'the page of the link a customer gets names the tab of the kind of the file', ( function() use ( &$web, $song1, $final1, $cover, $mixId ): bool {
	$projects = \Nino\Modules\CrmPortal\Pages::address( $web, \Nino\Modules\CrmPortal\Pages::PROJECTS );
	cfAs( $web, '' );
	cfSignIn( $web, 'admin@example.org' );
	$targets = array_map( static function( array $f ) use ( &$web ): string { return (string) ( cfPost( $web, 'crm-files/share', [ 'id' => $f['id'] ] )[1]['target'] ?? '' ); }, [ $song1, $final1, $cover ] );

	return $targets === [ $projects. '?project='. $mixId. '&tab=preview&file='. $song1['id'], $projects. '?project='. $mixId. '&tab=files&file='. $final1['id'], $projects. '?project='. $mixId. '&tab=media&file='. $cover['id'] ];
} )() );

echo "The player on its own\n";

$frag = static fn( string $who, string $project, string $file, array $o = [] ): array => $get( $who, '/.crm/portal/fragment?key=files-player&project='. rawurlencode( $project ). '&file='. rawurlencode( $file ), $o );
$f = $frag( 'ann', $mixId, $id( $song1 ) );
check( 'the piece for a version is the pane of its title with that version playing and no frame of a page', $f[0] === 200 && $has( $f, 'src="/.files/'. $id( $song1 ). '"' ) && preg_match( '~aria-current="true">Song.01.mp3~', (string) $f[2] ) === 1 && str_contains( (string) $f[2], '<html' ) === false && str_contains( (string) $f[2], 'crm-fp__versions' ) );
check( 'the piece is what the page draws for the same file', str_contains( (string) $page( 'ann', '&file='. $id( $song1 ) )[2], trim( (string) $f[2] ) ) );
check( 'a removed version has its sentence and no player and no way to save it', $frag( 'ann', $mixId, $id( $other ) )[0] === 200 && str_contains( (string) $frag( 'ann', $mixId, $id( $other ) )[2], '<audio' ) === false && str_contains( (string) $frag( 'ann', $mixId, $id( $other ) )[2], shippedPiece( '/feature/crm-files/project/version-gone' ) ) );
check( 'a file of the media, a final file, a hidden file, a file of another client and a file that is none are no piece: 404 with a plain body', array_unique( array_map( static fn( string $file ): string => ( $r = $frag( 'ann', $mixId, $file ) )[0]. ':'. strlen( (string) $r[2] ), [ $id( $cover ), $id( $final1 ), $id( $hidden ), $id( $secret1 ), str_repeat( 'a', 12 ), '../x', '' ] ) ) === [ '404:9' ] );
check( 'a project of another client, one that is none and a file of another client asked in a project of the member are 404 as well', $frag( 'ann', $secretId, $id( $secret1 ) )[0] === 404 && $frag( 'ann', 'P-9999', $id( $song1 ) )[0] === 404 && $frag( 'ann', $mixId, $id( $secret1 ) )[0] === 404 && $frag( 'dan', $mixId, $id( $song1 ) )[0] === 404 );
check( 'a visitor, an account of no client and a request with a list in the place of the id are 404', $frag( '', $mixId, $id( $song1 ) )[0] === 404 && $frag( 'eve', $mixId, $id( $song1 ) )[0] === 404 && $get( 'ann', '/.crm/portal/fragment?key=files-player&project='. $mixId. '&file[]='. $id( $song1 ) )[0] === 404 );
check( 'a guest of the released project is given no piece of the preview: it may read the final files and nothing else', $frag( 'bob', $mixId, $id( $song1 ) )[0] === 404 );

echo "A package that plays the files\n";

$withPlayer = static fn( array $player ): array => [ 'set' => [ './cf/player' => $player ] ];
$asked = '&tab=preview&file='. $id( $song1 );
$played = $page( 'ann', '&file='. $id( $song1 ), $withPlayer( [ 'mode' => 'html', 'html' => 'PLAYING <b>&</b>' ] ) );
$playedPane = $section( $played, 'preview' );
check( 'a package that plays the files puts its markup in the place of the audio element - it is asked for the file and the project of the page - and the versions stay', $playedPane !== null && str_contains( $playedPane[1], '<div class="cf-player" data-file="'. $id( $song1 ). '" data-project="'. $mixId. '">PLAYING <b>&</b></div>' ) && str_contains( $playedPane[1], '<audio' ) === false && str_contains( $playedPane[1], 'crm-fp__versions' ) );
$playedFragment = $get( 'ann', '/.crm/portal/fragment?key=files-player&project='. $mixId. '&file='. $id( $song1 ), $withPlayer( [ 'mode' => 'html', 'html' => 'PLAYING' ] ) );
check( 'the piece for a version has the player of the package as well', $playedFragment[0] === 200 && $has( $playedFragment, '<div class="cf-player" data-file="'. $id( $song1 ). '"' ) && $has( $playedFragment, '<audio' ) === false );
$big = $page( 'ann', '&file='. $id( $song1 ), $withPlayer( [ 'mode' => 'big' ] ) );
check( 'an answer of more markup than the player takes is not taken: the audio element of the browser stands', $has( $big, '<audio' ) && $has( $big, 'cf-player-big' ) === false );
$under = $page( 'ann', '&file='. $id( $song1 ), $withPlayer( [ 'mode' => 'html', 'html' => 'PLAYING', 'after' => 'UNDER <b>&</b>' ] ) );
$underPane = $section( $under, 'preview' );
check( 'what a package puts under the player - it is asked for the file and the project - stands in the pane below the element of the player and above the name of the file, as it is given', $underPane !== null
	&& str_contains( $underPane[1], '<div class="cf-after" data-file="'. $id( $song1 ). '" data-project="'. $mixId. '">UNDER <b>&</b></div>' ) === true && strpos( $underPane[1], 'cf-player' ) < strpos( $underPane[1], 'cf-after' ) && strpos( $underPane[1], 'cf-after' ) < strpos( $underPane[1], 'crm-fp__filename' ) );
$underFragment = $get( 'ann', '/.crm/portal/fragment?key=files-player&project='. $mixId. '&file='. $id( $song1 ), $withPlayer( [ 'mode' => 'html', 'html' => 'PLAYING', 'after' => 'UNDER' ] ) );
check( 'the piece for a version has what stands under the player as well', $underFragment[0] === 200 && $has( $underFragment, '<div class="cf-after" data-file="'. $id( $song1 ). '" data-project="'. $mixId. '">UNDER</div>' ) && strpos( (string) $underFragment[2], 'cf-after' ) < strpos( (string) $underFragment[2], 'crm-fp__filename' ) );
$bigAfter = $page( 'ann', '&file='. $id( $song1 ), $withPlayer( [ 'mode' => 'bigafter' ] ) );
$bigAfterFragment = $get( 'ann', '/.crm/portal/fragment?key=files-player&project='. $mixId. '&file='. $id( $song1 ), $withPlayer( [ 'mode' => 'bigafter' ] ) );
check( 'a piece under the player over its own bound (2 MiB) is left out and the html of the same answer stands, on the page and in the piece for a version - the bound of the one does not take the other away', $has( $bigAfter, '<div class="cf-player">SMALL</div>' ) && $has( $bigAfter, 'cf-after-big' ) === false && strlen( (string) $bigAfter[2] ) < 1048576
	&& $has( $bigAfterFragment, '<div class="cf-player">SMALL</div>' ) && $has( $bigAfterFragment, 'cf-after-big' ) === false );
$bigHtml = $page( 'ann', '&file='. $id( $song1 ), $withPlayer( [ 'mode' => 'bightml' ] ) );
check( 'an answer whose html is over its bound is no answer, the piece under the player of that answer with it: the audio element stands', $has( $bigHtml, '<audio' ) && $has( $bigHtml, 'cf-player-big' ) === false && $has( $bigHtml, 'cf-after' ) === false );
$bare = $page( 'ann', '&file='. $id( $song1 ) );
check( 'without a package that answers there is nothing under the player: the pane is the audio element, the name of the file and the versions', $has( $bare, 'cf-after' ) === false && str_contains( (string) $bare[2], '[[after]]' ) === false );
$stray = $page( 'ann', '&file='. $id( $song1 ), $withPlayer( [ 'mode' => 'stray' ] ) );
check( 'a listener that is a method of no package that is on is asked and not heard: its markup is not on the page and the audio element stands', $has( $stray, '<audio' ) && $has( $stray, 'STRAY' ) === false && $has( $stray, 'cf-stray' ) === false );

echo "Saving one file and the ZIP while the download is closed\n";

$zip = static fn( string $who, string $project, array $o = [] ): array => $get( $who, '/.crm/files/final.zip?project='. rawurlencode( $project ), $o );
check( 'with the download closed the ZIP is the 403 - the member is told the download is closed - and nothing is made', $zip( 'ann', $mixId )[0] === 403 && ( $zip( 'ann', $mixId )[3]['./crm-files/zip/pending'] ?? [] ) === [] );
check( 'with the download closed a final file is no download: the route of Files answers 404 for ?download=1 and gives the bytes of nothing', $get( 'ann', '/.files/'. $id( $final1 ). '?download=1' )[0] === 404 && $get( 'ann', '/.files/'. $id( $final1 ). '?download=1' )[2] !== 'FINAL-ONE' );
check( 'a guest sees the files tab with the final files only - listed, with no way to save them - and no tab of the preview or the media', ( function() use ( $page, $section ): bool {
	$g = $page( 'bob' );

	return $g[0] === 200 && $section( $g, 'files' ) !== null && $section( $g, 'preview' ) === null && $section( $g, 'media' ) === null && str_contains( (string) $g[2], 'Song' ) === false && str_contains( (string) $g[2], 'Cover' ) === false && str_contains( (string) $section( $g, 'files' )[1], 'Master.mp3' ) && str_contains( (string) $g[2], '?download=1' ) === false;
} )() );

cfAs( $web, '' );
cfSignIn( $web, 'admin@example.org' );
cfPost( $web, 'crm-files/download', [ 'id' => $mixId, 'on' => true ] );

echo "Saving one file and the ZIP while the download is open\n";

$p = $page( 'ann' );
$files = $section( $p, 'files' );
check( 'with the download open each file has the way to save it, the files tab has the way to take all home, and the sentence of the closed download is gone', $files !== null && str_contains( $files[1], '/.files/'. $id( $final1 ). '?download=1' ) && str_contains( $files[1], 'href="/.crm/files/final.zip?project='. $mixId. '"' ) && $has( $p, shippedPiece( '/feature/crm-files/project/locked' ) ) === false && $has( $p, shippedPiece( '/feature/crm-files/project/locked-one' ) ) === false );
check( 'the way to save a removed file is not drawn, and the one of a hidden file is not either', str_contains( (string) $p[2], '/.files/'. $id( $finalGone ). '?download=1' ) === false && str_contains( (string) $p[2], $id( $hidden ) ) === false );
check( 'a member saves a final file through the route of Files with its bytes, and a removed file is not given', ( function() use ( $get, $id, $final1, $finalGone ): bool {
	$r = $get( 'ann', '/.files/'. $id( $final1 ). '?download=1' );
	$gone = $get( 'ann', '/.files/'. $id( $finalGone ). '?download=1' );

	return $r[0] === 200 && str_contains( (string) ( $r[1]['Content-Disposition'] ?? '' ), 'attachment' ) && in_array( $gone[0], [ 404, 410 ], true ) && str_contains( (string) $gone[2], 'FINAL-GONE' ) === false;
} )() );

$z = $zip( 'ann', $mixId );
$names = $zipOf( $z );
check( 'the ZIP of the final files is made: 200, a ZIP that is saved and no cache keeps, with the two files that are final, visible and on the server - and nothing else: no preview, no media, no hidden final, no removed final, nothing of another client',
	$z[0] === 200 && ( $z[1]['Content-Type'] ?? '' ) === 'application/zip' && str_contains( (string) ( $z[1]['Content-Disposition'] ?? '' ), 'attachment' ) && str_contains( (string) ( $z[1]['Cache-Control'] ?? '' ), 'no-store' ) && ( $z[1]['X-Content-Type-Options'] ?? '' ) === 'nosniff'
	&& $names !== null && array_values( $names ) === [ 'FINAL-TWO', 'FINAL-ONE' ] && array_keys( $names ) === [ 'Mix/Booklet.pdf', 'Mix/Master.mp3' ] );
$g = $zip( 'bob', $mixId );
check( 'a guest of the released project takes the same final files home, and no other', $g[0] === 200 && array_keys( (array) $zipOf( $g ) ) === [ 'Mix/Booklet.pdf', 'Mix/Master.mp3' ] );
check( 'the guest sees the files with the way to save them, and still nothing of the preview and the media', ( function() use ( $page, $section, $id, $final1 ): bool {
	$g = $page( 'bob' );

	return $section( $g, 'files' ) !== null && str_contains( (string) $section( $g, 'files' )[1], '/.files/'. $id( $final1 ). '?download=1' ) && $section( $g, 'preview' ) === null;
} )() );
check( 'the ZIP is no route for a write: a post is no ZIP, with or without the token', $post( 'ann', '/.crm/files/final.zip?project='. $mixId, [] )[0] !== 200 && $post( 'ann', '/.crm/files/final.zip?project='. $mixId, [], [ 'token' => false ] )[0] !== 200 );

$bytesPath = (string) \Nino\Modules\Files::path( $web, $id( $final2 ) );
$outside = dirname( $bytesPath ). '/../../outside-'. bin2hex( random_bytes( 4 ) ). '.txt';
file_put_contents( $outside, 'OUTSIDE-SECRET' );
rename( $bytesPath, $bytesPath. '.keep' );
symlink( $outside, $bytesPath );
$linked = $zip( 'ann', $mixId );
unlink( $bytesPath );
rename( $bytesPath. '.keep', $bytesPath );
unlink( $outside );
check( 'a file whose bytes are a link to something else is no file of the ZIP: the ZIP has the other final file and not a byte of what the link points at', $linked[0] === 200 && array_keys( (array) $zipOf( $linked ) ) === [ 'Mix/Master.mp3' ] && str_contains( implode( '', (array) $zipOf( $linked ) ), 'OUTSIDE-SECRET' ) === false );

echo "What the ZIP is not given to\n";

$names = [ 'another client' => $zip( 'dan', $mixId ), 'a project that is none' => $zip( 'ann', 'P-9999' ), 'a project of another client' => $zip( 'ann', $secretId ), 'an account of no client' => $zip( 'eve', $mixId ), 'a visitor' => $zip( '', $mixId ), 'no id' => $get( 'ann', '/.crm/files/final.zip' ),
	'an id with a jump' => $zip( 'ann', '../../etc' ), 'a list in the place of the id' => $get( 'ann', '/.crm/files/final.zip?project[]='. $mixId ), 'a null byte' => $zip( 'ann', $mixId. "\0" ) ];

foreach( $names as $who => $r )
	check( 'the ZIP of '. $who. ' is the 404 with a plain body and nothing is made', $r[0] === 404 && $r[2] === 'Not Found' && ( $r[3]['./crm-files/zip/pending'] ?? [] ) === [] );

cfAs( $web, '' );
cfSignIn( $web, 'admin@example.org' );
cfPost( $web, 'crm-files/download', [ 'id' => $secretId, 'on' => true ] );
$own = $zip( 'dan', $secretId );
check( 'the member of the other client has its own ZIP: the final file of its project and none of the first client\'s', $own[0] === 200 && array_keys( (array) $zipOf( $own ) ) === [ 'Secret/Secret-final.mp3' ] );
check( 'and the first client has not got it: the ZIP of that project asked for by the first client is 404, and so is its player', $zip( 'ann', $secretId )[0] === 404 && $frag( 'ann', $secretId, $id( $secret1 ) )[0] === 404 && $zip( 'bob', $secretId )[0] === 404 );

\Nino\Modules\Crm\Settings::set( $web, 'privacy_text', 'Privacy text' );
$pending = $zip( 'ann', $mixId );
$pendingPage = $page( 'ann' );
check( 'while a step of the gate is pending the ZIP is the 404 as well and the page draws no file', $pending[0] === 404 && ( $pending[3]['./crm-files/zip/pending'] ?? [] ) === [] && $has( $pendingPage, 'Master.mp3' ) === false );
\Nino\Modules\Crm\Settings::set( $web, 'privacy_text', '' );

cfPost( $web, 'crm-files/download', [ 'id' => $mixId, 'on' => false ] );
\Nino\Modules\Crm\Settings::set( $web, 'privacy_text', 'Privacy text' );
$pendingClosed = $zip( 'ann', $mixId );
\Nino\Modules\Crm\Settings::set( $web, 'privacy_text', '' );
check( 'a pending step of the gate with the download closed is the 404 and not the 403 of the closed download: the closed download is not told to a member that has not passed the gate', $pendingClosed[0] === 404 && $pendingClosed[2] === 'Not Found' && $zip( 'ann', $mixId )[0] === 403 );
cfPost( $web, 'crm-files/download', [ 'id' => $mixId, 'on' => true ] );

echo "A title and a version whose name is markup\n";

$tag = 'Ti<b>"&\'tle';
$tagOne = cfFile( $web, $mixFolder, $tag. '.01.mp3', 'TAG-ONE', $owner, true, 'audio/mpeg', 90000 );
$tagTwo = cfFile( $web, $mixFolder, $tag. '.02.mp3', 'TAG-TWO', $owner, true, 'audio/mpeg', 90000 );
$escaped = htmlspecialchars( $tag, ENT_QUOTES | ENT_SUBSTITUTE );
$tagPage = $page( 'ann', '&file='. $id( $tagOne ) );
$tagPiece = $frag( 'ann', $mixId, $id( $tagOne ) );
check( 'the name of a title and of a version that is markup is text on the project page: the list of the titles and the list of the versions say it escaped and no tag of it is on the page', $tagPage[0] === 200 && substr_count( (string) $tagPage[2], $escaped ) >= 3 && $has( $tagPage, 'Ti<b>' ) === false && $has( $tagPage, $tag ) === false );
check( 'the same holds for the piece of a version: its list of versions says the name escaped and has no tag of it', $tagPiece[0] === 200 && substr_count( (string) $tagPiece[2], $escaped ) >= 2 && $has( $tagPiece, 'Ti<b>' ) === false && $has( $tagPiece, $tag ) === false );

echo "The statements of the database of the pages of a project\n";

$GLOBALS['cpCounting'] = true;
$cost = static function( string $who, string $uri ) use ( $get ): array {

	$GLOBALS['cpStatements'] = 0;
	$r = $get( $who, $uri );

	return [ $r[0], $GLOBALS['cpStatements'] ];
};
cfSignIn( $web, 'admin@example.org' );
$zed = cfClient( $web, [ 'name' => 'Zed Example' ] );
$zedId = (string) cfProject( $web, (int) $zed['id'], 'Big' )['project']['id'];
$zedFolder = \Nino\Modules\CrmFiles\Folders::of( $web, $zedId );
$zedMember = cfMember( $web, $mails, 'zed', cfGroup( $zed ) );
cfSignIn( $web, 'admin@example.org' );
\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $zed['id'], $zedMember['id'] );
$S['zed'] = (array) ( $web['./cf/members']['zed'] ?? [] );
cfPost( $web, 'crm-files/download', [ 'id' => $zedId, 'on' => true ] );
$costs = [];
$zedFirst = null;

foreach( [ 20 => 20, 200 => 180 ] as $total => $add ) {

	for( $i = 0; $i < $add; $i++ ) {
		$one = cfFile( $web, $zedFolder, 'Take.'. sprintf( '%03d', $i + $total ). '.mp3', 'T', $owner, true, 'audio/mpeg', 5, $i % 2 === 0 );
		if( $i === 1 && $total === 20 )
			$zedFirst = $one;
	}

	$costs[$total] = [ 'page' => $cost( 'zed', $base(). '?project='. $zedId. '&file='. $id( $zedFirst ) ), 'piece' => $cost( 'zed', '/.crm/portal/fragment?key=files-player&project='. $zedId. '&file='. $id( $zedFirst ) ), 'zip' => $cost( 'zed', '/.crm/files/final.zip?project='. $zedId ) ];
}

$GLOBALS['cpCounting'] = false;

foreach( [ 'page' => 60, 'piece' => 45, 'zip' => 50 ] as $what => $bound )
	check( 'the '. $what. ' of a project with 20 and with 200 files makes the same few statements of the database - '. $costs[20][$what][1]. ' and '. $costs[200][$what][1]. ', no more than '. $bound. ' - whatever the number of files', $costs[20][$what][0] === 200 && $costs[200][$what][0] === 200 && $costs[200][$what][1] <= $bound && $costs[200][$what][1] <= $costs[20][$what][1] + 10 );

$answers = [];

for( $round = 0; $round < \Nino\Modules\CrmFiles\Finals::LIMIT + 2; $round++ ) {
	$r = $zip( 'bob', $mixId );
	$answers[] = $r[0]. ( isset( $r[1]['Retry-After'] ) === true ? '/'. ( (int) $r[1]['Retry-After'] > 0 ? 'wait' : '?' ) : '' ). ( ( $r[3]['./crm-files/zip/pending'] ?? [] ) === [] ? '-none' : '' );
}

check( 'a session that asks for more than the limit of ZIPs within the window is told to wait - 429 with the time to wait, and no ZIP is made for it', count( array_filter( $answers, static fn( string $a ): bool => $a === '429/wait-none' ) ) >= 1 && count( array_filter( $answers, static fn( string $a ): bool => str_starts_with( $a, '200' ) === true ) ) >= 1 && array_diff( $answers, [ '200', '429/wait-none' ] ) === [] );

echo "A folder that two projects name\n";

// The strictest of the projects that name a folder holds: a project whose download is open does not give what another project of the folder keeps closed
$twinId = (string) cfProject( $web, (int) $ada['id'], 'Twin' )['project']['id'];
\Nino\Modules\Crm\Db::exec( $web, 'UPDATE files_folders SET folder = :folder WHERE project = :project', [ 'folder' => $mixFolder, 'project' => $twinId ] );
cfPost( $web, 'crm-files/download', [ 'id' => $mixId, 'on' => true ] );
cfPost( $web, 'crm-files/download', [ 'id' => $twinId, 'on' => true ] );
$both = $zip( 'ann', $mixId );
cfPost( $web, 'crm-files/download', [ 'id' => $twinId, 'on' => false ] );
$strict = $zip( 'ann', $mixId );
check( 'the ZIP of a project whose download is open is made while the other project of its folder has the download open, and is the 404 of no file while that one is closed: the files are asked as downloads, the strictest holds', $both[0] === 200 && array_keys( (array) $zipOf( $both ) ) === [ 'Mix/Booklet.pdf', 'Mix/Master.mp3' ] && $strict[0] === 404 && ( $strict[3]['./crm-files/zip/pending'] ?? [] ) === [] );
\Nino\Modules\Crm\Db::exec( $web, 'DELETE FROM files_folders WHERE project = :project', [ 'project' => $twinId ] );

// The file is listed and not played: a listener of Files that says no where the file is not asked to be listed (the player is the page's to draw only for a file the member may play)
$noplay = $page( 'ann', '&tab=preview&file='. $id( $song1 ), [ 'set' => [ './cf/player' => [ 'noplay' => $id( $song1 ) ] ] ] );
$noplayPane = $section( $noplay, 'preview' );
check( 'a file that is listed and that a listener of Files does not let the member play has no player and no way to save: the audio element is not drawn and the file is not given to the page, while its row is in the list', $noplayPane !== null && str_contains( $noplayPane[1], '<audio' ) === false && str_contains( $noplayPane[1], '/.files/'. $id( $song1 ). '"' ) === false && str_contains( (string) $noplay[2], 'Song' ) );

echo "An account that is gone\n";

$gone = $S['ann'];
check( 'before it is removed the account has its ZIP', $zip( 'ann', $mixId )[0] === 200 );
cfSignIn( $web, 'admin@example.org' );
check( 'the account is removed', \Nino\Modules\Members::remove( $web, $ann['id'] ) === 'ok' );
$S['ann'] = $gone;
$after = $zip( 'ann', $mixId );
check( 'once the account is gone its session has no ZIP, no piece of the player and no page of files: the 404, the 404 and the door of the portal', $after[0] === 404 && $frag( 'ann', $mixId, $id( $song1 ) )[0] === 404 && $has( $page( 'ann' ), 'Master.mp3' ) === false );

echo "The ZIP against the deletion of the client, in a second process\n";

$run = static function( string $tag, string $mode, string $whereOf, array $env ) use ( $features, $root, $signals ): array {

	$go = $signals. '/go-'. bin2hex( random_bytes( 5 ) ). '-'. $tag;
	$spawned = cfSpawn( __FILE__, [ 'worker', $features, $whereOf, $go ], $env + [ 'CP_MODE' => $mode, 'CF_INI' => '', 'NINO_ROOT' => $root ] );

	return [ 'go' => $go, 'spawned' => $spawned ];
};
$answerOf = static fn( array $one ): array => (array) json_decode( cfFinish( $one['spawned'] )[0], true );
$raceClient = static function( array &$w, string $name ): array {

	$client = cfClient( $w, [ 'name' => $name ] );
	$made = cfProject( $w, (int) $client['id'], 'Race' );
	$projectId = (string) $made['project']['id'];
	$folder = \Nino\Modules\CrmFiles\Folders::of( $w, $projectId );
	$o = [ 'kind' => 'owner', 'id' => '' ];
	cfFile( $w, $folder, 'One.mp3', 'RACE-ONE', $o, true, 'audio/mpeg', 5, true );
	cfFile( $w, $folder, 'Two.pdf', 'RACE-TWO', $o, true, 'application/pdf', 5, true );
	cfPost( $w, 'crm-files/download', [ 'id' => $projectId, 'on' => true ] );
	$m = [];
	cfTransport( $w, $m );
	$member = cfMember( $w, $m, 'r'. bin2hex( random_bytes( 3 ) ), cfGroup( $client ) );
	cfSignIn( $w, 'admin@example.org' );
	\Nino\Modules\CrmPortal\Accounts::link( $w, (int) $client['id'], $member['id'] );

	return [ $client, $projectId, $folder, (array) $w['./cf/members'][array_key_last( $w['./cf/members'] )] ];
};
$raceLeft = static function( array &$w, string $folder ): array {

	unset( $w['./files/store/parsed'] );

	return [ 'files' => array_values( \Nino\Modules\Files\Store::files( $w, $folder ) ), 'folder' => \Nino\Modules\Files\Store::folder( $w, $folder ) ];
};
$whole = [ 'Race/One.mp3' => 'RACE-ONE', 'Race/Two.pdf' => 'RACE-TWO' ];

// 1. The deletion is held inside its transaction while the ZIP is asked for: the ZIP is the whole one - what the client had when it was read - or the busy answer, never a part of it; after the deletion nothing is left and there is no ZIP
[ $project2, $at1 ] = cfWorld( 'cf-project-race-1', [ 'crm-portal' ] );
$w1 = cfRequest( $at1 );
cfSignIn( $w1, 'admin@example.org' );
[ $c1, $p1, $f1, $s1 ] = $raceClient( $w1, 'Race One' );
$D = $run( 'D', 'delete', $at1, [ 'CP_HOLD' => '1', 'CP_CLIENT' => (string) $c1['id'], 'CP_NUMBER' => (string) $c1['number'] ] );
cfAwait( $D['go']. '-up' );
touch( $D['go']. '-go' );
cfAwait( $D['go']. '-held' );
$Z = $run( 'Z', 'zip', $at1, [ 'CP_SESSION' => json_encode( $s1 ), 'CP_PROJECT' => $p1 ] );
cfAwait( $Z['go']. '-up' );
touch( $Z['go']. '-go' );
$zipAnswer = $answerOf( $Z );
touch( $D['go']. '-release' );
$deleteAnswer = $answerOf( $D );
$after = $raceLeft( $w1, $f1 );
check( 'a ZIP asked for while the deletion of the client is held in its transaction is the whole ZIP of what the client had, or the busy answer - never a part of it - and once the deletion has committed the client has no file, no folder and no bytes, and no ZIP is left',
	in_array( $zipAnswer['status'], [ 200, 503 ], true ) && ( $zipAnswer['status'] !== 200 || $zipAnswer['names'] === $whole ) && $deleteAnswer['answer'] === '200 -' && $after['files'] === [] && $after['folder'] === null && glob( $at1. '/private/data/files/*' ) === []
	&& glob( $at1. '/private/data/crm-zip/*' ) === [] && $zipAnswer['warnings'] === [] && $deleteAnswer['warnings'] === []
	&& ( static function( string $at ): bool {

		$text = '';

		foreach( glob( $at. '/private/.logs/*' ) ?: [] as $one )
			$text .= preg_match( "/return '([^']+)'/", (string) file_get_contents( $one ), $m ) === 1 ? (string) base64_decode( $m[1] ) : '';

		return str_contains( $text, 'Deleted client' ) === true && str_contains( $text, 'Downloaded' ) === false;
	} )( $at1 ) );

// 2. The other order: the client is deleted when the ZIP is asked for - the session of the member is still there, the project is not
[ $project3, $at2 ] = cfWorld( 'cf-project-race-2', [ 'crm-portal' ] );
$w2 = cfRequest( $at2 );
cfSignIn( $w2, 'admin@example.org' );
[ $c2, $p2, $f2, $s2 ] = $raceClient( $w2, 'Race Two' );
$D = $run( 'D', 'delete', $at2, [ 'CP_HOLD' => '0', 'CP_CLIENT' => (string) $c2['id'], 'CP_NUMBER' => (string) $c2['number'] ] );
cfAwait( $D['go']. '-up' );
touch( $D['go']. '-go' );
$deleteAnswer = $answerOf( $D );
$Z = $run( 'Z', 'zip', $at2, [ 'CP_SESSION' => json_encode( $s2 ), 'CP_PROJECT' => $p2 ] );
cfAwait( $Z['go']. '-up' );
touch( $Z['go']. '-go' );
$zipAnswer = $answerOf( $Z );
$after = $raceLeft( $w2, $f2 );
check( 'a ZIP asked for once the client is deleted is the 404 and leaves nothing: no ZIP, no file, no bytes', $deleteAnswer['answer'] === '200 -' && $zipAnswer['status'] === 404 && $zipAnswer['names'] === [] && $after['files'] === [] && glob( $at2. '/private/data/crm-zip/*' ) === [] && glob( $at2. '/private/data/files/*' ) === [] );

// 3. Rounds of both at once, with a spread of the moment each starts at: wherever the two meet the ZIP is the whole one, the 404, the 403 of a download whose row is gone already, the busy answer or the failure to make it - the file went while it was packed - and never a part of one; the deletion is through each time, nothing is left and neither process says a thing to the log. The suite runs few rounds; CP_ROUNDS asks for more
$rounds = max( 3, (int) getenv( 'CP_ROUNDS' ) );
$kept = [];
$statuses = [];
[ $project4, $at3 ] = cfWorld( 'cf-project-race-3', [ 'crm-portal' ] );
$w3 = cfRequest( $at3 );
cfSignIn( $w3, 'admin@example.org' );

for( $round = 0; $round < $rounds; $round++ ) {

	[ $c, $p, $f, $s ] = $raceClient( $w3, 'Round '. $round );
	$D = $run( 'D'. $round, 'delete', $at3, [ 'CP_HOLD' => '0', 'CP_CLIENT' => (string) $c['id'], 'CP_NUMBER' => (string) $c['number'] ] );
	$Z = $run( 'Z'. $round, 'zip', $at3, [ 'CP_SESSION' => json_encode( $s ), 'CP_PROJECT' => $p ] );
	cfAwait( $D['go']. '-up' );
	cfAwait( $Z['go']. '-up' );
	$first = random_int( 0, 1 ) === 0 ? [ $D, $Z ] : [ $Z, $D ];
	touch( $first[0]['go']. '-go' );
	usleep( random_int( 0, (int) ( getenv( 'CP_SPREAD' ) ?: 40000 ) ) );
	touch( $first[1]['go']. '-go' );
	$d = $answerOf( $D );
	$z = $answerOf( $Z );
	$statuses[(string) ( $z['status'] ?? '?' )] = ( $statuses[(string) ( $z['status'] ?? '?' )] ?? 0 ) + 1;
	$rest = $raceLeft( $w3, $f );

	if( ( $d['answer'] ?? '' ) !== '200 -' || in_array( $z['status'] ?? 0, [ 200, 403, 404, 500, 503 ], true ) === false || ( ( $z['status'] ?? 0 ) === 200 && ( $z['names'] ?? [] ) !== $whole ) || $rest['files'] !== [] || $rest['folder'] !== null || glob( $at3. '/private/data/files/*' ) !== []
		|| glob( $at3. '/private/data/crm-zip/*' ) !== [] || ( $d['warnings'] ?? [ 'x' ] ) !== [] || ( ( $z['warnings'] ?? [ 'x' ] ) !== [] && ( $z['status'] ?? 0 ) !== 500 ) )
		$kept[] = [ 'round' => $round, 'delete' => $d, 'zip' => $z, 'files' => count( $rest['files'] ), 'folder' => $rest['folder'] !== null ];
}

check( 'in '. $rounds. ' rounds of a ZIP and the deletion of its client at the same time - the answers of the ZIPs: '. json_encode( $statuses ). ' - a ZIP is whole or none, the deletion is through each time, nothing of the client is left, no ZIP is left and no process wrote to the log', $kept === [] );

if( $kept !== [] )
	fwrite( STDERR, mb_substr( json_encode( $kept ), 0, 2000 ). "\n" );

ninoDone( $web );

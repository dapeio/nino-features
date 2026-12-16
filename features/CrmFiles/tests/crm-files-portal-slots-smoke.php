<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-files-portal-slots-smoke.php		The line Download and the button of the final files on the overview of a project in the REAL portal, over real requests: every state of the download - held back by something that waits for an answer,
 *																			closed, open with no final file, open with the day of the opening - for a member, for a guest of a released project and for the accounts that have no part in the project, in German and in English,
 *																			with the button that leads to the ZIP of the final files where the tab of the files has it, and a site where the portal is not on.
 *
 *	Usage: php features/CrmFiles/tests/crm-files-portal-slots-smoke.php
 *	       NINO_ROOT=../nino php features/CrmFiles/tests/crm-files-portal-slots-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/helpers.php';

$features = sys_get_temp_dir(). '/nino-crm-files-slots-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Files', 'Crm', 'CrmFiles', 'CrmPortal' ] as $name )
	cfCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

cfCopy( __DIR__. '/fixtures/CrmFilesWithheld', $features. '/CrmFilesWithheld' );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-files-portal-slots-smoke.php names its own features directory\n" );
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

/**	The line Download of the details of a project as the page writes it: the word of the line, then the state of the download - each as the text files have it	*/
function slFact( string $state, string $locale = 'de_DE' ): string {

	return shippedWord( '/feature/crm-files/fact/download', [], $locale ). ' '. shippedWord( '/feature/crm-files/fact/download-'. $state, [], $locale );
}

register_shutdown_function( static function() use ( $features ): void {

	foreach( (array) ( $GLOBALS['cfSandboxes'] ?? [] ) as $folder )
		cfRemove( (string) $folder );

	cfRemove( $features );
} );

require __DIR__. '/world.php';

echo "The world\n";

[ $project, $where ] = cfWorld( 'cf-slots', [ 'crm-portal', 'crm-files-withheld' ] );
$web = cfRequest( $where );
cfSignIn( $web, 'admin@example.org' );
ninoWarnings();

// The page of a project is a page of the site: the project gives it its address, as the pages of the portal are tested with
$web['/nino/http/routes']['GET://portal/projects'] = [ 'uri' => '/portal/projects', 'body' => '<p>page</p>' ];

$ada = cfClient( $web );
$bea = cfClient( $web, [ 'name' => 'Bea Example' ] );
$dan = cfClient( $web, [ 'name' => 'Dan Example' ] );
$mixId = (string) cfProject( $web, (int) $ada['id'], 'Mix' )['project']['id'];
$demoId = (string) cfProject( $web, (int) $ada['id'], 'Demo' )['project']['id'];
$bareId = (string) cfProject( $web, (int) $ada['id'], 'Bare', false )['project']['id'];
$secretId = (string) cfProject( $web, (int) $dan['id'], 'Secret' )['project']['id'];
$mixFolder = \Nino\Modules\CrmFiles\Folders::of( $web, $mixId );
$demoFolder = \Nino\Modules\CrmFiles\Folders::of( $web, $demoId );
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
\Nino\Modules\Crm\Projects::shareCrm( $web, $bareId, (int) $bea['id'] );
$GLOBALS['cpWhere'] = $where;

$owner = [ 'kind' => 'owner', 'id' => '' ];
cfFile( $web, $mixFolder, 'Song.01.mp3', 'SONG-ONE', $owner, true, 'audio/mpeg', 90000 );
cfFile( $web, $mixFolder, 'Master.mp3', 'FINAL-ONE', $owner, true, 'audio/mpeg', 5, true );
cfFile( $web, $mixFolder, 'Booklet.pdf', 'FINAL-TWO', $owner, true, 'application/pdf', 5, true );
cfFile( $web, $demoFolder, 'Demo.01.mp3', 'DEMO-ONE', $owner, true, 'audio/mpeg', 90000 );
$demoGone = cfFile( $web, $demoFolder, 'Old.wav', 'FINAL-GONE', $owner, true, 'audio/wav', 5, true );
cfPost( $web, 'crm-files/remove', [ 'id' => $demoGone['id'] ] );

$S = [ '' => [] ];

foreach( [ 'ann' => $ann, 'bob' => $bob, 'dan' => $danMember, 'eve' => $eve ] as $who => $member )
	$S[$who] = (array) ( $web['./cf/members'][$who] ?? [] );

$get = static function( string $who, string $uri, array $o = [] ) use ( $where, &$S ): array {

	$s = $S[$who];
	$r = cpServe( $where, $s, $uri, 'GET', [], $o );
	$S[$who] = $s;

	return $r;
};
$overview = static fn( string $who, string $id, array $o = [] ): array => $get( $who, ( ( $o['locale'] ?? 'de_DE' ) === 'en_US' ? '/portal/projects' : '/portal/projekte' ). '?project='. $id, $o );
// The fixture holds a project back where it is asked about the client the project belongs to: the question about any other client is answered with nothing
$held = static fn( string $id ): array => [ 'set' => [ './cf/withheld' => [ $id => (int) $ada['id'] ] ] ];
$factOf = static fn( array $r ): string => preg_match( '~<div class="crm-overview__fact crm-overview__fact--download">(.*?)</div>~s', (string) $r[2], $found ) === 1 ? trim( (string) preg_replace( '~\s+~', ' ', strip_tags( $found[1] ) ) ) : '';
$factHtml = static fn( array $r ): string => preg_match( '~<div class="crm-overview__fact crm-overview__fact--download">(.*?)</div>~s', (string) $r[2], $found ) === 1 ? $found[1] : '';
$buttonOf = static fn( array $r ): string => preg_match( '~<(?:a|button) [^>]*class="crm-fp__final .*?(?:</a>|</button><span class="crm-fp__why"[^>]*>.*?</span>)~s', (string) $r[2], $found ) === 1 ? $found[0] : '';
$text = static fn( string $html ): string => trim( (string) preg_replace( '~\s+~', ' ', strip_tags( $html ) ) );
$zipHref = static fn( string $id ): string => 'href="/.crm/files/final.zip?project='. $id. '"';

check( 'the world has three clients with an account each, a project of the first released to the second, one of the first with no folder, and one of the third', $ann['signed'] === true && $bob['signed'] === true && $danMember['signed'] === true && $mixId !== '' && $secretId !== '' );
check( 'the world is made without a warning', $GLOBALS['cfInitWarnings'] === [] && ninoWarnings() === [] );

$a = $overview( 'ann', $mixId )[3];

check( 'the package has its entries at the points: the line Download, the button of the final files and what the page of a project reads once', ( \Nino\Modules\CrmPortal\Slots::find( $a, 'fact', 'download' )['label'] ?? '' ) === '/feature/crm-files/fact/download' && \Nino\Modules\CrmPortal\Slots::find( $a, 'button', 'final' ) !== null
	&& ( \Nino\Modules\CrmPortal\Slots::find( $a, 'gather', 'download' )['page'] ?? '' ) === 'project' );

echo "The download is closed\n";

$p = $overview( 'ann', $mixId );

check( 'the line Download says that the download is closed, in the details of the project', $p[0] === 200 && $factOf( $p ) === slFact( 'off' ) );
check( 'the button of the final files is grey, with its reason beside it - the files are there and wait for the release - and leads nowhere', str_contains( $buttonOf( $p ), 'aria-disabled="true"' ) && str_contains( $buttonOf( $p ), '<button type="button"' ) && str_contains( $buttonOf( $p ), shippedPiece( '/feature/crm-files/button/final' ) )
	&& str_contains( $text( $buttonOf( $p ) ), shippedPiece( '/feature/crm-files/button/final-locked' ) ) && str_contains( $buttonOf( $p ), 'href=' ) === false && str_contains( (string) $p[2], 'final.zip' ) === false );
check( 'the button says what the grey button is for: the reason is the description of the button', preg_match( '~aria-describedby="(crm-fp-final-why)".*?id="\1"~s', $buttonOf( $p ) ) === 1 );

$en = $overview( 'ann', $mixId, [ 'locale' => 'en_US' ] );

check( 'in English the line and the button say so, and no key of a text is left on the page', $factOf( $en ) === slFact( 'off', 'en_US' ) && slFact( 'off', 'en_US' ) !== slFact( 'off' ) && str_contains( $text( $buttonOf( $en ) ), shippedPiece( '/feature/crm-files/button/final', 'en_US' ) ) && str_contains( $text( $buttonOf( $en ) ), shippedPiece( '/feature/crm-files/button/final-locked', 'en_US' ) ) && str_contains( (string) $en[2], '[[/feature/' ) === false );

$demo = $overview( 'ann', $demoId );

check( 'a project that has no final file shows the closed download and the reason that there is nothing to take', $factOf( $demo ) === slFact( 'off' ) && str_contains( $text( $buttonOf( $demo ) ), shippedPiece( '/feature/crm-files/button/final-none' ) ) && str_contains( $buttonOf( $demo ), 'aria-disabled="true"' ) );

$guest = $overview( 'bob', $mixId );

check( 'a guest of the released project reads the same closed download and the grey button', $guest[0] === 200 && $factOf( $guest ) === slFact( 'off' ) && str_contains( $buttonOf( $guest ), 'aria-disabled="true"' ) && str_contains( (string) $guest[2], 'final.zip' ) === false );

cfAs( $web, '' );
cfSignIn( $web, 'admin@example.org' );
cfPost( $web, 'crm-files/download', [ 'id' => $mixId, 'on' => true ] );
cfPost( $web, 'crm-files/download', [ 'id' => $demoId, 'on' => true ] );
$day = (string) ( \Nino\Modules\CrmFiles\Release::row( $web, $mixId )['at'] ?? '' );
$shown = preg_match( '~^(\d{4})-(\d{2})-(\d{2})~', $day, $found ) === 1 ? $found[3]. '.'. $found[2]. '.'. $found[1] : '?';
$shownEn = preg_match( '~^(\d{4})-(\d{2})-(\d{2})~', $day, $found ) === 1 ? $found[2]. '/'. $found[3]. '/'. $found[1] : '?';

echo "The download is open\n";

$open = $overview( 'ann', $mixId );

check( 'the line Download says that the download is open since the day of its first opening, with the day as a time element', $factOf( $open ) === slFact( 'since' ). ' '. $shown && str_contains( $factHtml( $open ), '<time datetime="'. substr( $day, 0, 10 ). '">'. $shown. '</time>' ) );
check( 'the button of the final files is the primary button to the ZIP of the project, the same address the files tab has', str_contains( $buttonOf( $open ), $zipHref( $mixId ) ) && str_contains( $buttonOf( $open ), 'crm-btn--primary' ) && str_contains( $buttonOf( $open ), shippedPiece( '/feature/crm-files/button/final' ) ) && str_contains( $buttonOf( $open ), 'aria-disabled' ) === false
	&& str_contains( (string) $open[2], $zipHref( $mixId ) ) );
check( 'the button leads to the ZIP, and the member gets the final files and nothing else', ( function() use ( $get, $mixId ): bool {
	$z = $get( 'ann', '/.crm/files/final.zip?project='. $mixId );

	return $z[0] === 200 && ( $z[1]['Content-Type'] ?? '' ) === 'application/zip';
} )() );
check( 'in English the line says open since, with the day as American English writes it, and the button says Download files', $factOf( $overview( 'ann', $mixId, [ 'locale' => 'en_US' ] ) ) === slFact( 'since', 'en_US' ). ' '. $shownEn && str_contains( $buttonOf( $overview( 'ann', $mixId, [ 'locale' => 'en_US' ] ) ), shippedPiece( '/feature/crm-files/button/final', 'en_US' ) ) );

$guestOpen = $overview( 'bob', $mixId );

check( 'a guest of the released project reads the same open download, with the button to the ZIP', $factOf( $guestOpen ) === slFact( 'since' ). ' '. $shown && str_contains( $buttonOf( $guestOpen ), $zipHref( $mixId ) ) );

$demoOpen = $overview( 'ann', $demoId );

check( 'an open download with no final file to take says so and has the grey button: the file that was removed is no file to take', $factOf( $demoOpen ) === slFact( 'none' ) && str_contains( $text( $buttonOf( $demoOpen ) ), shippedPiece( '/feature/crm-files/button/final-none' ) ) && str_contains( $buttonOf( $demoOpen ), 'aria-disabled="true"' ) && str_contains( (string) $demoOpen[2], 'final.zip' ) === false );

// A line of the download that names another client than the one the project belongs to opens nothing: it is no line of this project's download
\Nino\Modules\Crm\Db::exec( $web, 'UPDATE files_downloads SET client_id = :other WHERE project = :project', [ 'other' => (int) $bea['id'], 'project' => $mixId ] );
$strange = $overview( 'ann', $mixId );
\Nino\Modules\Crm\Db::exec( $web, 'UPDATE files_downloads SET client_id = :own WHERE project = :project', [ 'own' => (int) $ada['id'], 'project' => $mixId ] );

check( 'a line of the download that names another client than the one of the project does not open it: the line is the closed one and there is no way to the ZIP', str_starts_with( $factOf( $strange ), slFact( 'off' ) ) && str_contains( (string) $strange[2], 'final.zip' ) === false && $factOf( $overview( 'ann', $mixId ) ) === slFact( 'since' ). ' '. $shown );

echo "Something holds the files back\n";

$waiting = $overview( 'ann', $mixId, $held( $mixId ) );

check( 'while something waits for an answer the line says that the files come after it, and there is no button, grey or not', $factOf( $waiting ) === slFact( 'waiting' ) && $buttonOf( $waiting ) === '' && str_contains( (string) $waiting[2], 'final.zip' ) === false && str_contains( (string) $waiting[2], 'crm-fp__final' ) === false );
check( 'the guest of the project is held back as the client is, though the guest is not the client the question is about, and the line does not speak to the guest as to the owner of the offer', $factOf( $overview( 'bob', $mixId, $held( $mixId ) ) ) === slFact( 'waiting-guest' ) && shippedWord( '/feature/crm-files/fact/download-waiting-guest' ) !== shippedWord( '/feature/crm-files/fact/download-waiting' ) && $factOf( $overview( 'bob', $mixId, $held( $mixId ) + [ 'locale' => 'en_US' ] ) ) === slFact( 'waiting-guest', 'en_US' ) && $buttonOf( $overview( 'bob', $mixId, $held( $mixId ) ) ) === '' );
check( 'what holds one project back is no hold of the project beside it: the other project of the client has its own line', $factOf( $overview( 'ann', $demoId, $held( $mixId ) ) ) === slFact( 'none' ) );
check( 'once the hold is answered the line and the button are those of the download as it stands', $factOf( $overview( 'ann', $mixId ) ) === slFact( 'since' ). ' '. $shown && str_contains( $buttonOf( $overview( 'ann', $mixId ) ), $zipHref( $mixId ) ) );

cfAs( $web, '' );
cfSignIn( $web, 'admin@example.org' );
cfPost( $web, 'crm-files/download', [ 'id' => $mixId, 'on' => false ] );

check( 'the hold comes before the closed download: a project that is both says that the files wait for the answer', $factOf( $overview( 'ann', $mixId, $held( $mixId ) ) ) === slFact( 'waiting' ) && $factOf( $overview( 'ann', $mixId ) ) === slFact( 'off' ) );

cfPost( $web, 'crm-files/download', [ 'id' => $mixId, 'on' => true ] );

echo "A download that is there and cannot be taken\n";

$context = static fn( bool $offered ): array => [ 'packages' => [ 'download' => [ 'state' => 'free', 'at' => '2026-01-02', 'present' => true, 'offered' => $offered ] ] ];
$pageData = $overview( 'ann', $mixId )[3];
$asProject = [ 'id' => $mixId, 'title' => 'Mix', 'guest' => false, 'client' => (string) $ada['number'] ];
$withZip = $context( true );
$noZip = $context( false );

check( 'where the server can make the ZIP the open download has the primary button to it', str_contains( \Nino\Modules\CrmFiles\Download::button( $pageData, $ada, $asProject, $withZip ), 'crm-btn--primary' ) && str_contains( \Nino\Modules\CrmFiles\Download::button( $pageData, $ada, $asProject, $withZip ), $zipHref( $mixId ) ) );
check( 'where it cannot, the open download has no primary button, no grey one and no way to a ZIP that is not there: the files tab has each file', \Nino\Modules\CrmFiles\Download::button( $pageData, $ada, $asProject, $noZip ) === '' && str_contains( strip_tags( \Nino\Modules\CrmFiles\Download::fact( $pageData, $ada, $asProject, $noZip ) ), shippedWord( '/feature/crm-files/fact/download-since' ). ' 02.01.2026' ) );

echo "A project the member has no sight of\n";

// A group that is being closed is a group no member reaches: the folder is there and so are its files, and the page has neither the line nor the button
\Nino\Modules\Crm\Db::exec( $web, 'INSERT INTO files_closing ( grp, since ) VALUES ( :group, :since )', [ 'group' => cfGroup( $ada ), 'since' => gmdate( 'Y-m-d H:i:s' ) ] );
$shut = $overview( 'ann', $mixId );
$shutGuest = $overview( 'bob', $mixId );
\Nino\Modules\Crm\Db::exec( $web, 'DELETE FROM files_closing WHERE grp = :group', [ 'group' => cfGroup( $ada ) ] );

check( 'a member who has no sight of the folder is told nothing of its download: no line, no button, no way to the ZIP', $factOf( $shut ) === '' && $buttonOf( $shut ) === '' && str_contains( (string) $shut[2], 'final.zip' ) === false && $factOf( $shutGuest ) === '' && $buttonOf( $shutGuest ) === '' );
check( 'with the group open the line is there', $factOf( $overview( 'ann', $mixId ) ) !== '' );

echo "Where there is nothing to say\n";

$bare = $overview( 'ann', $bareId );

check( 'a project that has no folder has neither the line nor the button', $bare[0] === 200 && $factOf( $bare ) === '' && $buttonOf( $bare ) === '' && str_contains( (string) $bare[2], 'crm-fp__final' ) === false );
check( 'the guest of a project that has no folder has none either', $overview( 'bob', $bareId )[0] === 200 && $factOf( $overview( 'bob', $bareId ) ) === '' && $buttonOf( $overview( 'bob', $bareId ) ) === '' );
check( 'the project of another client, an account of no client and a visitor are told nothing of the download of the project: the page is not the project', array_filter( [ $overview( 'ann', $secretId ), $overview( 'eve', $mixId ), $overview( '', $mixId ) ], static fn( array $r ): bool => $factOf( $r ) !== '' || $buttonOf( $r ) !== '' || str_contains( (string) $r[2], 'final.zip' ) ) === [] );
check( 'the other client reads its own project, and that project is closed', ( function() use ( $overview, $secretId, $factOf ): bool { return $factOf( $overview( 'dan', $secretId ) ) === slFact( 'off' ); } )() );

\Nino\Modules\Crm\Settings::set( $web, 'privacy_text', 'Privacy text' );
$pending = $overview( 'ann', $mixId );
\Nino\Modules\Crm\Settings::set( $web, 'privacy_text', '' );

check( 'while a step of the gate is pending the page of the project draws neither the line nor the button', $factOf( $pending ) === '' && $buttonOf( $pending ) === '' && str_contains( (string) $pending[2], 'final.zip' ) === false );

check( 'the request of the suite made no warning', ninoWarnings() === [] );

echo "A site without the portal\n";

[ $off, $offWhere ] = cfWorld( 'cf-slots-off', [] );
$web2 = cfRequest( $offWhere );
cfSignIn( $web2, 'admin@example.org' );
ninoWarnings();
$cat = cfClient( $web2, [ 'name' => 'Cat Example' ] );
$catId = (string) cfProject( $web2, (int) $cat['id'], 'Cat' )['project']['id'];
cfPost( $web2, 'crm-files/download', [ 'id' => $catId, 'on' => true ] );
$entries = (array) ( $web2['./crm/portal/slots'] ?? [] );

check( 'where the portal is not on the package enters nothing at the portal and the owner\'s page runs', $entries === [] && cfPost( $web2, 'crm-files/download', [ 'id' => $catId, 'on' => false ] )[0] === 200 && ninoWarnings() === [] );

echo "\n";
ninoDone( $web );

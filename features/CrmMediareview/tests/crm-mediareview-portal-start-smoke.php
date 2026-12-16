<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-mediareview-portal-start-smoke.php		What the package says on the start page and on the overview of a project in the REAL portal, over real requests: the row of each version that is ready for the approval (Ready for approval), the line of the project
 *																						with new files, and the news of the answers of the owner to the comments of the client's accounts since the visit before this one - for a member of the client, and nothing for a guest of a released project, for a visitor and
 *																						for what is not ready (an approved version, a version that is not the newest, a file that is no medium, a final file, a file whose bytes are gone). What a person typed is text on the page.
 *
 *	Usage: php features/CrmMediareview/tests/crm-mediareview-portal-start-smoke.php
 *	       NINO_ROOT=../nino php features/CrmMediareview/tests/crm-mediareview-portal-start-smoke.php
 */
$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/helpers.php';

$features = sys_get_temp_dir(). '/nino-crm-mediareview-start-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Files', 'Crm', 'Pdf', 'CrmDocuments', 'CrmFiles', 'CrmPortal', 'CrmMediareview' ] as $name )
	cfCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

cfCopy( $source. '/CrmFiles/tests/fixtures/CrmFilesWithheld', $features. '/CrmFilesWithheld' );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-mediareview-portal-start-smoke.php names its own features directory\n" );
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

register_shutdown_function( static function() use ( $features ): void {

	foreach( (array) ( $GLOBALS['cfSandboxes'] ?? [] ) as $folder )
		cfRemove( (string) $folder );

	cfRemove( $features );
} );

require __DIR__. '/world.php';
require __DIR__. '/functions-approval.php';
require __DIR__. '/functions-portal.php';

use Nino\Modules\CrmMediareview\Approval;
use Nino\Modules\CrmMediareview\Comments;

echo "The world\n";

$mails = [];
[ $web, $where, $ada, $bea, $mix, $folder, $files, $ann, $bob ] = mrApprovalWorld( 'mr-start', $mails, [ 'crm-files-withheld' ] );
$dan = cfMember( $web, $mails, 'dan', cfGroup( $bea ), '' );
cfSignIn( $web, 'admin@example.org' );
\Nino\Modules\Crm\Projects::shareCrm( $web, $mix, (int) $bea['id'] );
$GLOBALS['mrpWhere'] = $where;
ninoWarnings();

$S = [ '' => [] ];

foreach( [ 'ann' => $ann, 'bob' => $bob, 'dan' => $dan ] as $who => $member )
	$S[$who] = (array) ( $web['./cf/members'][$who] ?? [] );

$get = static function( string $who, string $uri, array $o = [] ) use ( $where, &$S ): array {

	$s = $S[$who];
	$r = mrpServe( $where, $s, $uri, 'GET', [], $o );
	$S[$who] = $s;

	return $r;
};
$post = static function( string $who, string $uri, array $data, array $o = [] ) use ( $where, &$S ): array {

	$s = $S[$who];
	$r = mrpServe( $where, $s, $uri, 'POST', $data, $o );
	$S[$who] = $s;

	return $r;
};
$id = static fn( array $file ): string => (string) $file['id'];
$one = $id( $files['one'] );
$base = static fn( array $o = [] ): string => ( $o['locale'] ?? 'de_DE' ) === 'en_US' ? '/portal/projects' : '/portal/projekte';
$page = static fn( string $who, string $file, string $query = '', array $o = [] ): array => $get( $who, $base( $o ). '?project='. $mix. '&file='. $file. $query, $o );
$piece = static fn( string $who, string $file, array $o = [] ): array => $get( $who, '/.crm/portal/fragment?key=files-player&project='. $mix. '&file='. $file, $o );
$has = static fn( array $r, string $needle ): bool => str_contains( (string) $r[2], $needle );
$block = static function( array $r, string $file ): string {

	return preg_match( '~<div class="crm-mr" data-mr-file="'. preg_quote( $file, '~' ). '">(.*)~s', (string) $r[2], $found ) === 1 ? $found[1] : '';
};
$owner = [ 'kind' => 'owner', 'id' => '' ];
$member = [ 'kind' => 'member', 'id' => (string) $ann['id'], 'group' => cfGroup( $ada ) ];


$start = static fn( string $who, array $o = [] ): array => $get( $who, ( $o['locale'] ?? 'de_DE' ) === 'en_US' ? '/portal' : '/portal', $o );
$ready = static function( array $r ): array {

	preg_match_all( '~<a [^>]*href="([^"]*)"[^>]*>(?:(?!</a>).)*?'. preg_quote( shippedPiece( '/feature/crm-mediareview/start/ready' ), '~' ). '~s', (string) $r[2], $found );

	return $found[1];
};
$two = $id( $files['two'] );
$clip = $id( $files['clip'] );
$free = $id( $files['free'] );

echo "The row of a version that is ready\n";

$s = $start( 'ann' );
$rows = $ready( $s );
check( 'the start page has a row for the newest version of each title that may be approved - Song, Clip and Free - and none for the older version, the text, the final file and the file whose bytes are gone', $s[0] === 200 && count( $rows ) === 3 && substr_count( (string) $s[2], shippedPiece( '/feature/crm-mediareview/start/ready' ) ) === 3 && $has( $s, 'Mix · Song' ) && $has( $s, 'Mix · Clip' ) && $has( $s, 'Mix · Free' ) && $has( $s, 'Mix · Notes' ) === false && $has( $s, 'Mix · Master' ) === false && $has( $s, 'Mix · Bare' ) === false );
check( 'the row of the title leads to the page of its newest version, which opens it', str_contains( implode( ' ', $rows ), 'file='. $two ) && str_contains( implode( ' ', $rows ), 'file='. $clip ) && str_contains( implode( ' ', $rows ), 'file='. $free ) && str_contains( implode( ' ', $rows ), 'file='. $id( $files['one'] ) ) === false );
$en = $start( 'ann', [ 'locale' => 'en_US' ] );
check( 'in English the row says Ready for approval', $en[0] === 200 && shippedPiece( '/feature/crm-mediareview/start/ready', 'en_US' ) !== shippedPiece( '/feature/crm-mediareview/start/ready' ) && substr_count( (string) $en[2], shippedPiece( '/feature/crm-mediareview/start/ready', 'en_US' ) ) === 3 && str_contains( (string) $en[2], '[[/feature/' ) === false );

$p = $page( 'ann', $two );
check( 'the overview of the project has the line that says there are files to approve, with the way to the preview', $has( $p, 'class="crm-mr-need"' ) && $has( $p, shippedPiece( '/feature/crm-mediareview/start/need' ) ) && $has( $p, 'tab=preview' ) );

echo "Who is asked of nothing\n";

foreach( [ 'a guest of the released project, whose own project has a row of its own' => 'bob', 'a visitor' => '' ] as $label => $who ) {

	$s = $start( $who );
	$p = $get( $who, '/portal/projekte?project='. $mix );
	check( $label. ' has no row and no line of the package for the project of the other client: the rows of a client are the ones of its own projects', str_contains( (string) $s[2], 'Mix · ' ) === false && str_contains( (string) $p[2], 'crm-mr-need' ) === false );
}

echo "An approved version\n";

$done = $post( 'ann', '/.crm/mediareview/approve', mrForm( $web, $mix, $two ) );
$s = $start( 'ann' );
check( 'an approved version is no row any more, and the other titles are', $done[0] === 303 && count( $ready( $s ) ) === 2 && $has( $s, 'Mix · Song' ) === false && $has( $s, 'Mix · Clip' ) );
$post( 'ann', '/.crm/mediareview/approve', mrForm( $web, $mix, $clip ) );
$post( 'ann', '/.crm/mediareview/approve', mrForm( $web, $mix, $free ) );
$p = $page( 'ann', $two );
$s = $start( 'ann' );
check( 'where every title is approved there is no row and no line', $ready( $s ) === [] && str_contains( (string) $p[2], 'crm-mr-need' ) === false );

echo "A project that is done\n";

cfSignIn( $web, 'admin@example.org' );
$freshFile = cfFile( $web, $folder, 'Later.01.mp3', 'LATER' );
check( 'a project that is open has a row for the new title', count( $ready( $start( 'ann' ) ) ) === 1 );
\Nino\Elements::updateElement( $web, \Nino\Modules\Crm\Projects::TYPE. '/'. $mix, [ 'done' => true ], '*' );
$s = $start( 'ann' );
$p = $page( 'ann', $id( $freshFile ) );
check( 'a project that is done has no row on the start page, no line on its overview and no button of the approval under its player', $ready( $s ) === [] && str_contains( (string) $p[2], 'crm-mr-need' ) === false && str_contains( (string) $p[2], 'data-mr-open' ) === false );
\Nino\Elements::updateElement( $web, \Nino\Modules\Crm\Projects::TYPE. '/'. $mix, [ 'done' => false ], '*' );

echo "What a person typed\n";

cfSignIn( $web, 'admin@example.org' );
$evil = cfFile( $web, $folder, 'Evil[[csrf]]<img src=x onerror=alert(1)>.01.mp3', 'EVIL' );
$s = $start( 'ann' );
check( 'the name of a title that is markup is text on the start page', str_contains( (string) $s[2], '<img src=x' ) === false && str_contains( (string) $s[2], 'Evil&#91;&#91;csrf]]&lt;img src=x onerror=alert(1)&gt;' ) && count( $ready( $s ) ) === 2 );

echo "The answers of the owner\n";

$mine = Comments::add( $web, $id( $files['one'] ), [ 'kind' => 'member', 'id' => (string) $ann['id'], 'group' => cfGroup( $ada ) ], 3.0, 'Ann asks', '', '/x' );
$theirs = [ 'id' => 'abcdef012345' ];
\Nino\Modules\Crm\Db::exec( $web, 'INSERT INTO media_comments ( id, file, parent, author, member_id, at, text, done, created, page ) VALUES ( :id, :file, NULL, :author, :member, 4.0, :text, 0, :created, :page )', [ 'id' => $theirs['id'], 'file' => $id( $files['one'] ), 'author' => 'member', 'member' => (string) $dan['id'], 'text' => 'Dan asks', 'created' => gmdate( 'Y-m-d\TH:i:s\Z' ), 'page' => '/x' ] );
$old = Comments::add( $web, $id( $files['one'] ), [ 'kind' => 'member', 'id' => (string) $ann['id'], 'group' => cfGroup( $ada ) ], 5.0, 'Ann asked long ago', '', '/x' );
$answered = Comments::add( $web, $id( $files['one'] ), $owner, null, 'Owner answers Ann', $mine['id'], '/x' );
Comments::add( $web, $id( $files['one'] ), $owner, null, 'Owner answers Dan', $theirs['id'], '/x' );
$long = Comments::add( $web, $id( $files['one'] ), $owner, null, 'Owner answered long ago', $old['id'], '/x' );
\Nino\Modules\Crm\Db::exec( $web, 'UPDATE media_comments SET created = :c WHERE id = :id', [ 'c' => gmdate( 'Y-m-d\TH:i:s\Z', time() - 7200 ), 'id' => $long['id'] ] );
$first = $start( 'ann' );
check( 'without a mark - the first visit - there is no news', str_contains( (string) $first[2], shippedPiece( '/feature/crm-mediareview/fresh/answers-one' ) ) === false && str_contains( (string) $first[2], shippedPiece( '/feature/crm-mediareview/fresh/answers-many' ) ) === false );
\Nino\Modules\Crm\Db::exec( $web, 'UPDATE client_accounts SET visited_before = :b WHERE member_id = :m', [ 'b' => gmdate( 'Y-m-d\TH:i:s\Z', time() - 3600 ), 'm' => $ann['id'] ] );
$s = $start( 'ann' );
check( 'the answer of the owner to the comment of the account that came in since the visit before is news: one answer, in the singular', $has( $s, shippedWord( '/feature/crm-mediareview/fresh/answers-one', [ '{count}' => '1' ] ) ) && $has( $s, shippedPiece( '/feature/crm-mediareview/fresh/answers-many' ) ) === false );
Comments::add( $web, $id( $files['one'] ), $owner, null, 'Owner answers Ann a second time', $mine['id'], '/x' );
$s = $start( 'ann' );
check( 'two of them are said in the plural; the answer to the account of another client and the answer that is older than the mark are not counted', $has( $s, shippedWord( '/feature/crm-mediareview/fresh/answers-many', [ '{count}' => '2' ] ) ) );
$en = $start( 'ann', [ 'locale' => 'en_US' ] );
check( 'in English the news say answers to your comments', shippedWord( '/feature/crm-mediareview/fresh/answers-many', [], 'en_US' ) !== shippedWord( '/feature/crm-mediareview/fresh/answers-many' ) && $has( $en, shippedWord( '/feature/crm-mediareview/fresh/answers-many', [ '{count}' => '2' ], 'en_US' ) ) );
$g = $start( 'bob' );
check( 'the guest and the visitor are told no news', str_contains( (string) $g[2], shippedPiece( '/feature/crm-mediareview/fresh/answers-many' ) ) === false && str_contains( (string) $start( '' )[2], shippedPiece( '/feature/crm-mediareview/fresh/answers-many' ) ) === false );

Comments::add( $web, $id( $files['one'] ), [ 'kind' => 'member', 'id' => (string) $ann['id'], 'group' => cfGroup( $ada ) ], null, 'Ann answers herself', $mine['id'], '/x' );
$s = $start( 'ann' );
check( 'an answer of a member is no answer of the owner: the news stay at two', $has( $s, shippedWord( '/feature/crm-mediareview/fresh/answers-many', [ '{count}' => '2' ] ) ) && $has( $s, shippedWord( '/feature/crm-mediareview/fresh/answers-many', [ '{count}' => '3' ] ) ) === false );

echo "A project whose files are held back\n";

$held = [ 'set' => [ './cf/withheld' => [ $mix => (int) $ada['id'] ] ] ];
$s = $start( 'ann', $held );
check( 'a project whose files are held back from its client has no row on the start page and no news of answers', $s[0] === 200 && $ready( $s ) === [] && str_contains( (string) $s[2], shippedPiece( '/feature/crm-mediareview/fresh/answers-many' ) ) === false );
$s = $start( 'ann' );
check( 'the same page without the hold has the rows and the news', count( $ready( $s ) ) >= 1 && $has( $s, shippedWord( '/feature/crm-mediareview/fresh/answers-many', [ '{count}' => '2' ] ) ) );

echo "A project that has no media\n";

cfSignIn( $web, 'admin@example.org' );
$quiet = cfProject( $web, (int) $ada['id'], 'Quiet' );
$p = $get( 'ann', $base(). '?project='. $quiet['project']['id'] );
check( 'the overview of a project that has no file to approve has no line about new files, where the project beside it has one', $p[0] === 200 && str_contains( (string) $p[2], 'crm-mr-need' ) === false && str_contains( (string) $get( 'ann', $base(). '?project='. $mix )[2], 'crm-mr-need' ) );

echo "The link of the mail about an answer\n";

// Ann writes on the file through the real route, the owner answers with a mail, and the link of that mail is followed as Ann follows it
$mails = [];
$sent = $post( 'ann', '/.crm/mediareview/comment', [ 'file' => $one, 'text' => 'Ann asks by the page' ] );
$asked = cfRows( $web, 'SELECT id, page FROM media_comments WHERE text = :t', [ 't' => 'Ann asks by the page' ] )[0] ?? [ 'id' => '', 'page' => '' ];
$reply = cfPost( $web, 'crm-mediareview/answer', [ 'file' => $one, 'parent' => $asked['id'], 'text' => 'The owner replies by mail', 'notify' => true ] );
\Nino\Mail::deliverQueued( $web, 100 );
$mail = $mails[0] ?? [];
$href = preg_match( '~<a href="([^"]*)"~', (string) ( $mail['body'] ?? '' ), $found ) === 1 ? html_entity_decode( $found[1] ) : '';
$tail = $asked['page']. '&review='. $one;
$path = (string) preg_replace( '~^https://example\.org~', '', $href );
// The site of the world lives in a directory of the host: the link carries it in front of the path the portal answers at
$dir = str_ends_with( $path, $tail ) === true ? substr( $path, 0, -strlen( $tail ) ) : '?';
$path = substr( $path, strlen( $dir ) );
check( 'the comment of a member keeps the query of the page it was written on, and the owner\'s answer is mailed once', $sent[0] === 303 && $asked['page'] === strstr( (string) ( $sent[1]['Location'] ?? '' ), '&review=', true ) && str_contains( $asked['page'], '?project='. $mix. '&tab=preview&file='. $one ) && ( $reply[1]['mailed'] ?? 0 ) === 1 && count( $mails ) === 1 );
check( 'the link of the mail is a path of the site with the page of the file and the file named once more: the project and the file of the page stay in it',
	str_starts_with( $href, 'https://example.org/' ) === true && $dir !== '?' && \Nino\Http::isSitePath( $path ) === true && $path === $tail );
$linked = $get( 'ann', $path );
check( 'the link opens the page of the portal that shows the file with its player and the answer of the owner', $linked[0] === 200 && $has( $linked, 'data-mr-file="'. $one. '"' ) && $has( $linked, 'The owner replies by mail' ) && $has( $linked, 'Ann asks by the page' ) );
check( 'a member of another client who follows the link sees neither the file nor the answer', $has( $get( 'dan', $path ), 'The owner replies by mail' ) === false );

check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

echo "\n". $GLOBALS['ninoChecks']. " checks, ". $GLOBALS['ninoFailures']. " failed\n";
exit( $GLOBALS['ninoFailures'] === 0 ? 0 : 1 );

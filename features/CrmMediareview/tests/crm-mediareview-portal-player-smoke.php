<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-mediareview-portal-player-smoke.php		What the page of a project in the REAL portal shows under the player of a file, over real requests - on the page and in the piece the page asks for on its own: the form of a comment, the thread, the
 *																						button of the approval and its dialog for a member of the client, the sentence of every state a post can end with, an approved version (the line, no form, no button), and nothing of it for a guest of a
 *																						released project, for the account of another client, for a visitor and for the account of a client that is switched off. The thread of a file with many long comments is cut at its old end and the form and the button stand
 *																						(the bound of the part under the player), and what a person typed - markup, [[ ]], a null byte - is text on the page and in the piece.
 *
 *	Usage: php features/CrmMediareview/tests/crm-mediareview-portal-player-smoke.php
 *	       NINO_ROOT=../nino php features/CrmMediareview/tests/crm-mediareview-portal-player-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/helpers.php';

$features = sys_get_temp_dir(). '/nino-crm-mediareview-player-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Files', 'Crm', 'Pdf', 'CrmDocuments', 'CrmFiles', 'CrmPortal', 'CrmMediareview' ] as $name )
	cfCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-mediareview-portal-player-smoke.php names its own features directory\n" );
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
[ $web, $where, $ada, $bea, $mix, $folder, $files, $ann, $bob ] = mrApprovalWorld( 'mr-player', $mails );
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

$first = $page( 'ann', $one );
check( 'the page of a project answers for the member of the client with the file in the address', $first[0] === 200 && $has( $first, 'class="crm-fp__player"' ) );

echo "A member of the client\n";

$p = $first;
check( 'under the player stands the part of the package: the file, the form of a comment with the route, the token and the id of the file - and the player is the one the script reads the time of', $has( $p, '<div class="crm-mr" data-mr-file="'. $one. '">' ) && $has( $p, 'data-mr-media' ) && $has( $p, 'action="/.crm/mediareview/comment"' ) && $has( $p, '<input type="hidden" name="file" value="'. $one. '">' ) && $has( $p, 'name="_csrf"' ) && $has( $p, 'data-mr-form' ) );
check( 'a file with no comments says so, in German, and the heading and the form say their words', shippedPiece( '/feature/crm-mediareview/thread/none' ) !== shippedPiece( '/feature/crm-mediareview/thread/none', 'en_US' ) && shippedPiece( '/feature/crm-mediareview/form/text' ) !== shippedPiece( '/feature/crm-mediareview/form/text', 'en_US' ) && $has( $p, shippedPiece( '/feature/crm-mediareview/thread/none' ) ) && $has( $p, shippedPiece( '/feature/crm-mediareview/form/text' ) ) && $has( $p, '>'. shippedWord( '/feature/crm-mediareview/form/button' ). '<' ) && str_contains( (string) $p[2], '[[/feature/' ) === false );
check( 'the version that may be approved has its button as a link to the same page with the dialog open, and the dialog carries the project, the file and the hash of what the page shows', $has( $p, 'data-mr-open' ) && $has( $p, 'approve='. $one ) && $has( $p, '<dialog class="crm-mr-approve__dialog"' ) && $has( $p, 'name="shown" value="'. Approval::hash( (array) \Nino\Modules\CrmFiles\Scope::get( $web, $mix ), (array) \Nino\Modules\Files::file( $web, $one ) ). '"' ) && $has( $p, 'action="/.crm/mediareview/approve"' ) && $has( $p, 'name="project" value="'. $mix. '"' ) );
check( 'the dialog is shut where the script is not asked, and open where the address says approve=file', preg_match( '~<dialog class="crm-mr-approve__dialog"[^>]* open>~', (string) $p[2] ) === 0 && $has( $page( 'ann', $one, '&approve='. $one ), 'crm-mr-approve__dialog" id="crm-mr-dialog-'. $one. '" aria-labelledby="crm-mr-warning-'. $one. '" open' ) );
check( 'the page is the page a post goes back to: the dialog link and the cancel link carry the file of the address', $has( $p, 'href="/portal/projekte?project='. $mix. '&amp;file='. $one. '&amp;approve='. $one. '#crm-mr-approve-'. $one. '"' ) || $has( $p, 'approve='. $one. '#crm-mr-approve-'. $one ) );
$en = $page( 'ann', $one, '', [ 'locale' => 'en_US' ] );
check( 'in English the words are English, and no key is left on the page', $en[0] === 200 && $has( $en, shippedPiece( '/feature/crm-mediareview/thread/none', 'en_US' ) ) && $has( $en, shippedPiece( '/feature/crm-mediareview/form/text', 'en_US' ) ) && str_contains( (string) $en[2], '[[/feature/' ) === false );

$fragment = $piece( 'ann', $one );
check( 'the piece the page asks for on its own has the same parts: the player, the form, the button', $fragment[0] === 200 && $has( $fragment, 'data-mr-media' ) && $has( $fragment, 'data-mr-form' ) && $has( $fragment, 'data-mr-open' ) && $block( $fragment, $one ) !== '' );

echo "The thread\n";

$mark = '<script>alert(1)</script>[[/feature/crm-mediareview/thread/none]][csrf][template x]'. "\0". 'END';
$a = Comments::add( $web, $one, $member, 12.5, "Line one\n". $mark, '', '/x' );
$b = Comments::add( $web, $one, $member, null, 'Without a time', '', '/x' );
$c = Comments::add( $web, $one, $owner, null, 'The owner answers', is_array( $a ) === true ? $a['id'] : '', '/x' );
is_array( $a ) === true && Comments::toggle( $web, $one, $a['id'] );
$p = $page( 'ann', $one );
$t = $block( $p, $one );
check( 'the comments are on the page - the timed one first, with its time as a link to the file at that second and the second for the script - and the heading counts three', is_array( $a ) === true && is_array( $b ) === true && is_array( $c ) === true && str_contains( $t, 'data-mr-at="12.5"' ) && str_contains( $t, '#t=12.5' ) && str_contains( $t, '>0:12<' ) && strpos( $t, 'Line one' ) < strpos( $t, 'Without a time' ) && preg_match( '~crm-mr__count">3<~', $t ) === 1 );
check( 'a person\'s markup is text: tags, the brackets of a text and of the token, the null byte - nothing of it is read as part of the page, and the line break is one', str_contains( $t, '&lt;script&gt;alert(1)&lt;/script&gt;' ) && str_contains( $t, '&#91;&#91;/feature/crm-mediareview/thread/none]]' ) && str_contains( $t, '&#91;csrf]' ) && str_contains( $t, '&#91;template x]' ) && str_contains( (string) $p[2], '<script>alert(1)' ) === false && str_contains( (string) $p[2], "\0" ) === false && preg_match( '~Line one<br>~', $t ) === 1 );
check( 'the answer of the owner stands under its comment with the label of the owner, the member is named by the name of the account - never by the address - and the one the owner dealt with has its mark', str_contains( $t, 'The Club' ) && str_contains( $t, 'Ann' ) && str_contains( (string) $p[2], 'ann@example.org' ) === false && str_contains( $t, shippedWord( '/feature/crm-mediareview/thread/done' ) ) );
check( 'every comment and answer has the button to answer it, hidden until the script is there', substr_count( $t, 'data-mr-reply' ) === 3 && substr_count( $t, 'data-mr-script' ) >= 4 );
check( 'the piece has the same thread', $block( $piece( 'ann', $one ), $one ) !== '' && str_contains( $block( $piece( 'ann', $one ), $one ), 'Without a time' ) );

echo "The sentences of the states\n";

foreach( \Nino\Modules\CrmMediareview\Post::STATES as $state ) {

	$s = $page( 'ann', $one, '&review='. $one. '&review-state='. $state );

	// A guest meets this state, and a guest reads no part of the package: the member never does, and the page has no sentence for it
	if( $state === 'hidden' ) {
		check( 'the state hidden has no sentence: it is the state of a guest, who reads nothing of the package', str_contains( $block( $s, $one ), '<div class="crm-mr__states"></div>' ) );

		continue;
	}

	check( 'the state '. $state. ' of a comment is said in a sentence of the page, under the player of that file: no key is left and the tone is '. ( $state === 'sent' ? 'success' : 'warning' ), $s[0] === 200 && str_contains( $block( $s, $one ), 'crm-note--'. ( $state === 'sent' ? 'success' : 'warning' ) ) && str_contains( (string) $s[2], '[[/feature/' ) === false && str_contains( $block( $s, $one ), '<div class="crm-mr__states"><' ) );
}

foreach( \Nino\Modules\CrmMediareview\Approve::STATES as $state ) {

	$s = $page( 'ann', $one, '&review='. $one. '&approval-state='. $state );

	if( $state === 'guest' )
		check( 'the state guest has no sentence: a guest reads no part of the package, and the member never meets it', str_contains( $block( $s, $one ), '<div class="crm-mr__states"></div>' ) );
	else
		check( 'the state '. $state. ' of an approval is said in a sentence', str_contains( $block( $s, $one ), 'crm-note--'. ( in_array( $state, [ 'approved', 'nomail' ], true ) ? 'success' : 'warning' ) ) );
}

$s = $page( 'ann', $one, '&review='. $id( $files['two'] ). '&review-state=sent' );
check( 'a state is said under the file it names only', str_contains( $block( $s, $one ), '<div class="crm-mr__states"></div>' ) );
$s = $page( 'ann', $one, '&review='. $one. '&review-state=nonsense' );
check( 'a state nobody knows says nothing', str_contains( $block( $s, $one ), '<div class="crm-mr__states"></div>' ) );

echo "The list of the projects\n";

$s = $get( 'ann', '/portal/projekte?review-state=expired' );
check( 'a state that ended before a file was known says its sentence on the list of the projects', $s[0] === 200 && str_contains( (string) $s[2], shippedPiece( '/feature/crm-mediareview/state/expired' ) ) );
$s = $get( 'ann', '/portal/projekte?approval-state=expired' );
check( 'the page that was open too long for an approval says so', str_contains( (string) $s[2], shippedPiece( '/feature/crm-mediareview/approval/state-expired' ) ) );
$s = $get( 'ann', '/portal/projekte?review-state=limit' );
check( 'too many comments is said on the list as well', str_contains( (string) $s[2], shippedPiece( '/feature/crm-mediareview/state/limit' ) ) );
$s = $get( 'ann', '/portal/projekte?review-state=sent' );
check( 'a state that is no state of the list is not said there', str_contains( (string) $s[2], shippedPiece( '/feature/crm-mediareview/state/sent' ) ) === false );

// The post itself: what the route answers for a form that was open too long or sent too often is followed to the page it names, and the sentence is there - with the id of the file in the address as well
$lost = static function( array $r ) use ( $get ): array {

	$at = (string) ( $r[1]['Location'] ?? '' );

	return [ $r[0], $at, $get( 'ann', $at ) ];
};
$noToken = $lost( $post( 'ann', '/.crm/mediareview/comment', [ 'file' => $one, 'text' => 'Typed in vain' ], [ 'token' => false ] ) );
$wrongToken = $lost( $post( 'ann', '/.crm/mediareview/comment', [ 'file' => $one, 'text' => 'Typed in vain', '_csrf' => 'wrong' ] ) );

foreach( [ 'without a token' => $noToken, 'with a token that is none' => $wrongToken ] as $label => $r )
	check( 'a comment posted '. $label. ' is a 303 to the list with the id of the file, and the list says that the page was open too long and that the comment is not saved', $r[0] === 303 && str_starts_with( $r[1], '/portal/projekte?' ) && str_contains( $r[1], 'review='. $one ) && str_contains( $r[1], 'review-state=expired' ) && str_contains( (string) $r[2][2], shippedPiece( '/feature/crm-mediareview/state/expired' ) ) && str_contains( (string) $r[2][2], 'data-mr-lost' ) );

\Nino\Modules\Crm\Settings::set( $web, 'mediareview_attempts', '1' );
$post( 'ann', '/.crm/mediareview/comment', [ 'file' => 'not-an-id', 'text' => 'Uses the one that is allowed' ] );
$limited = $lost( $post( 'ann', '/.crm/mediareview/comment', [ 'file' => $one, 'text' => 'One too many' ] ) );
check( 'a comment over the limit of the hour is a 303 to the list with the id of the file, and the list says that there are too many and that the comment is not saved', $limited[0] === 303 && str_contains( $limited[1], 'review='. $one ) && str_contains( $limited[1], 'review-state=limit' ) && str_contains( (string) $limited[2][2], shippedPiece( '/feature/crm-mediareview/state/limit' ) ) );
\Nino\Modules\Crm\Settings::set( $web, 'mediareview_attempts', '60' );

$late = $lost( $post( 'ann', '/.crm/mediareview/approve', mrForm( $web, $mix, $one ), [ 'token' => false ] ) );
check( 'an approval posted without a token is a 303 to the list with the id of the file, and the list says that the page was open too long', $late[0] === 303 && str_contains( $late[1], 'review='. $one ) && str_contains( (string) $late[2][2], shippedPiece( '/feature/crm-mediareview/approval/state-expired' ) ) );

$s = $get( 'ann', '/portal/projekte?review='. $one. '&review-state=expired' );
check( 'the sentence is said once on the list with the id of the file in the address', substr_count( (string) $s[2], 'data-mr-lost' ) === 1 );
$s = $page( 'ann', $one, '&review='. $one. '&review-state=expired' );
check( 'the page of that file says the sentence under its player only: the list is not drawn a second time', substr_count( (string) $s[2], shippedPiece( '/feature/crm-mediareview/state/expired' ) ) === 1 );

echo "Who sees nothing of it\n";

foreach( [ 'a guest of the released project' => 'bob', 'a visitor' => '' ] as $label => $who ) {

	$g = $page( $who, $one );
	$f = $piece( $who, $one );
	check( $label. ' has nothing of the package on the page or in the piece: no part, no form, no button, no comment', str_contains( (string) $g[2], 'data-mr-' ) === false && str_contains( (string) $f[2], 'data-mr-' ) === false && str_contains( (string) $g[2], 'Without a time' ) === false && str_contains( (string) $f[2], 'Without a time' ) === false );
}

check( 'the guest is given no piece of the preview at all, and the visitor none', $piece( 'bob', $one )[0] === 404 && $piece( '', $one )[0] === 404 );

// The listener itself, asked as each of them: only the member of the client has an answer, a guest of the folder and a stranger have none
$ask = static function( string $who ) use ( &$web, $files, $mix ): array {

	cfAs( $web, $who );
	$asked = [ 'file' => $files['one'], 'project' => $mix, 'html' => '', 'after' => '' ];
	\Nino\Modules\CrmMediareview\Player::callbackPlayer( $web, $asked );

	return $asked;
};
$answer = $ask( 'ann' );
check( 'the listener answers the member of the client with the medium and the part under it', str_contains( $answer['html'], 'data-mr-media' ) && str_contains( $answer['after'], 'data-mr-form' ) );
check( 'it answers the guest of the folder with nothing, the member of another client with nothing, and the visitor with nothing', $ask( 'bob' ) === [ 'file' => $files['one'], 'project' => $mix, 'html' => '', 'after' => '' ] && $ask( '' )['html'] === '' && $ask( 'dan' )['after'] === '' );
$wrong = [ 'file' => $files['one'], 'project' => (string) ( (int) $mix + 1 ), 'html' => '', 'after' => '' ];
cfAs( $web, 'ann' );
\Nino\Modules\CrmMediareview\Player::callbackPlayer( $web, $wrong );
check( 'it answers nothing for a project that is not the one of the folder of the file for that client', $wrong['html'] === '' && $wrong['after'] === '' );
$gone = [ 'file' => (array) \Nino\Modules\Files::file( $web, $id( $files['bare'] ) ), 'project' => $mix, 'html' => '', 'after' => '' ];
cfAs( $web, 'ann' );
\Nino\Modules\CrmMediareview\Player::callbackPlayer( $web, $gone );
check( 'it answers nothing for a file whose bytes are gone', isset( $gone['file']['gone'] ) === true && $gone['html'] === '' );
$text = [ 'file' => $files['text'], 'project' => $mix, 'html' => '', 'after' => '' ];
\Nino\Modules\CrmMediareview\Player::callbackPlayer( $web, $text );
check( 'it answers nothing for a file that is no audio or video', $text['html'] === '' );
cfSignIn( $web, 'admin@example.org' );

echo "An approved version\n";

Comments::add( $web, $id( $files['two'] ), $member, 2.0, 'Said before the approval', '', '/x' );

$approved = $post( 'ann', '/.crm/mediareview/approve', mrForm( $web, $mix, $id( $files['two'] ), "Fine <b>work</b>\n[[csrf]]" ) );
$two = $id( $files['two'] );
$p = $page( 'ann', $two );
$t = $block( $p, $two );
check( 'the approval is given by the post of the dialog - a 303 with the state', $approved[0] === 303 && mrApprovalState( (string) ( $approved[1]['Location'] ?? '' ) ) === 'approved' );
check( 'an approved version says when and by whom - German day, the name of the account - and carries the note as text; no button, no form, the sentence that the version takes no more comments', str_contains( $t, shippedPiece( '/feature/crm-mediareview/approval/done' ) ) && str_contains( $t, gmdate( 'd.m.Y' ) ) && str_contains( $t, ' '. shippedWord( '/feature/crm-mediareview/approval/by' ). ' ' ) && str_contains( $t, 'Ann' ) && str_contains( $t, 'Fine &lt;b&gt;work&lt;/b&gt;' ) && str_contains( $t, '&#91;&#91;csrf]]' ) && str_contains( $t, 'data-mr-open' ) === false && str_contains( $t, 'data-mr-form' ) === false && str_contains( $t, shippedPiece( '/feature/crm-mediareview/thread/closed' ) ) );
$tEn = $block( $page( 'ann', $two, '', [ 'locale' => 'en_US' ] ), $two );
$dayOf = static fn( string $block, string $pattern ): string => preg_match( $pattern, $block, $found ) === 1 ? $found[1] : '';
$approvalDay = '~crm-mr-approve__done.*?<time datetime="[^"]*">([^<]*)</time>~s';
$commentDay = '~<time class="crm-mr__date" datetime="[^"]*">([^<]*)</time>~';
check( 'the day of the approval is written in the order of the language of the page, in the line of the approval itself: m/d/Y in American English, d.m.Y in German', $dayOf( $tEn, $approvalDay ) === gmdate( 'm/d/Y' ) && $dayOf( $t, $approvalDay ) === gmdate( 'd.m.Y' ) );
check( 'the day of a comment is written in the order of the language of the page, in its own time element: m/d/Y in American English, d.m.Y in German', $dayOf( $tEn, $commentDay ) === gmdate( 'm/d/Y' ) && $dayOf( $t, $commentDay ) === gmdate( 'd.m.Y' ) );
check( 'the thread of an approved version is there to read, and the dialog is not', str_contains( $t, 'crm-mr__box' ) && str_contains( $t, '<dialog' ) === false );
check( 'the other version of the title, the older one, has no button either: a newer version was approved', str_contains( $block( $page( 'ann', $one ), $one ), 'data-mr-open' ) === false );

echo "A thread that does not fit\n";

\Nino\Modules\Crm\Settings::set( $web, 'mediareview_length', '5000' );
$long = str_repeat( '&', 4990 );
$ids = [];

for( $n = 1; $n <= 120; $n++ ) {
	$made = Comments::add( $web, $id( $files['clip'] ), $member, (float) $n, 'N'. str_pad( (string) $n, 3, '0', STR_PAD_LEFT ). $long, '', '/x' );
	$ids[] = is_array( $made ) === true ? $made['id'] : '';
}

$clip = $id( $files['clip'] );
$p = $page( 'ann', $clip );
$t = $block( $p, $clip );
check( '120 long comments are made, together more than the part under the player may hold', count( array_filter( $ids ) ) === 120 );
check( 'the part under the player is within its bound and the page has it: the form and the button of the approval stand, the heading counts all 120', $p[0] === 200 && strlen( $t ) <= \Nino\Modules\CrmFiles\Tabs::AFTER_BYTES && str_contains( $t, 'data-mr-form' ) && str_contains( $t, 'data-mr-open' ) && preg_match( '~crm-mr__count">120<~', $t ) === 1 );
check( 'the newest comments stay and the oldest are left out and counted in a sentence', str_contains( $t, 'N120' ) && str_contains( $t, 'N001' ) === false && str_contains( shippedWord( '/feature/crm-mediareview/thread/cut' ), '{count}' ) && preg_match( '~'. str_replace( preg_quote( '{count}', '~' ), '(\d+)', preg_quote( shippedWord( '/feature/crm-mediareview/thread/cut' ), '~' ) ). '~', $t, $cut ) === 1 && (int) $cut[1] > 0 && (int) $cut[1] < 120 );
$f = $piece( 'ann', $clip );
check( 'the piece is cut the same way', $f[0] === 200 && str_contains( (string) $f[2], 'data-mr-form' ) && str_contains( (string) $f[2], 'data-mr-open' ) && str_contains( (string) $f[2], shippedPiece( '/feature/crm-mediareview/thread/cut' ) ) );

echo "Names and titles that are markup\n";

cfSignIn( $web, 'admin@example.org' );
$bad = cfFile( $web, $folder, 'Evil[[x]][csrf]<img src=x onerror=alert(1)>.03.mp3', 'EVIL' );
$p = $page( 'ann', $id( $bad ) );
check( 'the name of a file that is markup is text on the page, in the label of the player and in the dialog', $p[0] === 200 && str_contains( (string) $p[2], '<img src=x' ) === false && str_contains( (string) $p[2], 'aria-label="Evil&#91;&#91;x]]&#91;csrf]&lt;img src=x onerror=alert(1)&gt;.03.mp3"' ) );

echo "An account whose name is markup\n";

cfSignIn( $web, 'admin@example.org' );
$named = cfFile( $web, $folder, 'Named.01.mp3', 'NAMED' );
$zed = cfMember( $web, $mails, 'zed', cfGroup( $ada ), '<b>Zed</b>[[/feature/crm-mediareview/thread/none]][csrf]' );
$S['zed'] = (array) ( $web['./cf/members']['zed'] ?? [] );
Comments::add( $web, $one, [ 'kind' => 'member', 'id' => (string) $zed['id'], 'group' => cfGroup( $ada ) ], 5.0, 'Said by Zed', '', '/x' );
$post( 'zed', '/.crm/mediareview/approve', mrForm( $web, $mix, $id( $named ), '' ) );
$thread = $page( 'ann', $one );
$fragment = $piece( 'ann', $one );
$approvedBy = $page( 'ann', $id( $named ) );
$fragmentApproved = $piece( 'ann', $id( $named ) );

foreach( [ 'the thread, on the page' => $thread, 'the thread, in the piece' => $fragment, 'the line of the approval, on the page' => $approvedBy, 'the line of the approval, in the piece' => $fragmentApproved ] as $label => $r )
	check( 'the name of an account that is markup is text in '. $label. ': no tag, no text of the page and no token is read out of it', $r[0] === 200 && str_contains( (string) $r[2], '<b>Zed' ) === false && str_contains( (string) $r[2], '&lt;b&gt;Zed&lt;/b&gt;&#91;&#91;/feature/crm-mediareview/thread/none]]&#91;csrf]' ) );

echo "The post goes back to the page\n";

$sent = $post( 'ann', '/.crm/mediareview/comment', [ 'file' => $one, 'text' => 'Posted from the page', 'at' => '0:03' ] );
$back = (string) ( $sent[1]['Location'] ?? '' );
check( 'a comment posted from the page is answered with the redirect to the page of the file with the state', $sent[0] === 303 && str_contains( $back, 'file='. $one ) && str_contains( $back, 'review='. $one ) && str_contains( $back, 'review-state=sent' ) );
$follow = $get( 'ann', $back );
check( 'the page it goes back to says that the comment is saved, and the thread has it', $follow[0] === 200 && str_contains( $block( $follow, $one ), shippedPiece( '/feature/crm-mediareview/state/sent' ) ) && str_contains( $block( $follow, $one ), 'Posted from the page' ) );

echo "A client that is switched off\n";

// The post of a page that stood open: the account of a client the owner switched off is answered with the 404 of the portal and nothing is written
$before = count( Comments::of( $web, $one ) );
$records = count( cfRows( $web, 'SELECT * FROM records WHERE kind = :k', [ 'k' => 'approval' ] ) );
cfSignIn( $web, 'admin@example.org' );
$off = cfAnswer( $web, 'crm-clients/active', [ 'id' => (string) $ada['id'], 'active' => false ] );
$g = $page( 'ann', $one );
$f = $piece( 'ann', $one );
$late = $post( 'ann', '/.crm/mediareview/comment', [ 'file' => $one, 'text' => 'Too late' ] );
$gone = $post( 'ann', '/.crm/mediareview/approve', mrForm( $web, $mix, $one ) );
check( 'the account of a client that is switched off meets the page of no client and the 404 of the piece, and no part of the package on either', $off === '200 -' && $g[0] !== 0 && $f[0] === 404 && str_contains( (string) $g[2], 'data-mr-' ) === false && str_contains( (string) $f[2], 'data-mr-' ) === false );
check( 'its post of a comment and of an approval is answered with the 404, and nothing is written', $late[0] === 404 && $gone[0] === 404 && count( Comments::of( $web, $one ) ) === $before && Approval::approved( $web, $one ) === false );

// An account made in the group of the client while it is off - the owner adds a member by hand - is active and signed in, and the group of the account names the client: the portal does not know the client of it
$eve = cfMember( $web, $mails, 'eve', cfGroup( $ada ) );
$S['eve'] = (array) ( $web['./cf/members']['eve'] ?? [] );
cfSignIn( $web, 'admin@example.org' );
check( 'the account is made and signed in while its client stays off', $eve['signed'] === true && \Nino\Modules\Crm\Clients::get( $web, (int) $ada['id'] )['active'] === false );
$g = $page( 'eve', $one );
$f = $piece( 'eve', $one );
$late = $post( 'eve', '/.crm/mediareview/comment', [ 'file' => $one, 'text' => 'Too late' ] );
$gone = $post( 'eve', '/.crm/mediareview/approve', mrForm( $web, $mix, $one ) );
check( 'such an account has no part of the package on the page or in the piece', str_contains( (string) $g[2], 'data-mr-' ) === false && $f[0] === 404 );
check( 'such an account writes no comment and gives no approval: the answer is the 404 of a client that is none, nothing is written and nothing is mailed', $late[0] === 404 && $gone[0] === 404 && count( Comments::of( $web, $one ) ) === $before && Approval::approved( $web, $one ) === false && count( cfRows( $web, 'SELECT * FROM records WHERE kind = :k', [ 'k' => 'approval' ] ) ) === $records );

check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

echo "\n". $GLOBALS['ninoChecks']. " checks, ". $GLOBALS['ninoFailures']. " failed\n";
exit( $GLOBALS['ninoFailures'] === 0 ? 0 : 1 );

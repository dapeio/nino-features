<?php
declare(strict_types=1);

// The test of the feature Role Dashboard: the store of the lists of blocks - save, blocks, the role of the account, the limits, the file that backs it. php features/RoleDashboard/tests/role-dashboard-smoke.php
$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

use Nino\Modules\RoleDashboard as Store;

$dir = dirname( __DIR__ );
$appData = ninoSandbox( 'role-dashboard' );
$appData['/nino/install/completed'] = true;
$appData['/nino/dir'] = '';
$appData['/nino/auth/user'] = [];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$appData['/nino/modules'] = [];
$appData['/nino/auth/roles'] = [
	'editor' => [ 'label' => 'Editor', 'perms' => [] ],
	'team' => [ 'label' => 'Team', 'perms' => [] ],
	'developer' => [ 'label' => 'Developer', 'perms' => [ '/*' ] ],
];
\Nino\AppData::writeContentData( $appData, [ '/nino/modules', '/nino/locales/available', '/nino/locales/native', '/nino/auth/roles' ] );

$file = ninoSandboxDir( $appData ). '/private'. Store::STORAGE;

/** What the file holds, as the sandbox's disk has it - or null where it is not there */
function bytes( string $file ): ?string {
	clearstatcache( true, $file );
	return is_file( $file ) === true ? (string) file_get_contents( $file ) : null;
}

/** Put a file in place by hand, as a person or another version would, and forget what the request has read of it */
function handWrite( array &$appData, string $file, string $php ): void {
	@mkdir( dirname( $file ), 0755, true );
	file_put_contents( $file, $php );
	unset( $appData['./nino/filesystem/cache'] );
}

/** A file of the form of this class, written by hand */
function handFile( array &$appData, string $file, array $roles, int $version = 1 ): void {
	handWrite( $appData, $file, '<?php return '. var_export( [ 'version' => $version, 'roles' => $roles ], true ). ';' );
}

$tile = static fn( string $name = 'events:dates', array $extra = [] ): array => [ 'art' => 'tile', 'tile' => $name ] + $extra;
$note = static fn( string $text = 'A note of the suite' ): array => [ 'art' => 'note', 'text' => $text ];
$action = static fn( string $word = 'Open it', array $extra = [] ): array => array_merge( [ 'word' => $word, 'panel' => 'elements', 'tab' => null, 'parts' => [] ], $extra );
$actions = static fn( int $count = 1 ): array => [ 'art' => 'actions', 'items' => array_map( static fn( int $number ): array => [ 'word' => 'Open '. $number, 'panel' => 'elements', 'tab' => null, 'parts' => [] ], range( 1, $count ) ) ];
// What a stored tile reads as: options and words are always there
$full = static fn( array $block ): array => $block['art'] === 'tile' ? [ 'art' => 'tile', 'tile' => $block['tile'], 'options' => $block['options'] ?? [], 'words' => $block['words'] ?? [] ] : $block;

// --- The manifest and the switch --------------------------------------------------------------------------------------------

$manifest = \Nino\Features::manifest( $dir );
check( 'the manifest validates for this kernel without a warning, names the file of the lists under data and has no setting, no component and no panel',
	is_array( $manifest ) === true && ninoWarnings() === [] && \Nino\Features::satisfies( (string) $manifest['nino'] ) === true && isset( $manifest['components'] ) === false
	&& $manifest['data'] === [ Store::STORAGE ] && $manifest['settings'] === [] && $manifest['key'] === 'role-dashboard' && $manifest['category'] === 'system'
	&& str_ends_with( Store::STORAGE, '.php' ) === true && method_exists( Store::class, 'adminPanels' ) === false && is_dir( $dir. '/Admin' ) === false );

check( 'activation lists the class and makes no file of lists', \Nino\Features::activate( $appData, 'role-dashboard' ) === true && in_array( '\\Nino\\Modules\\RoleDashboard', $appData['/nino/modules'], true ) === true
	&& bytes( $file ) === null );

// --- Reading a file that is not there --------------------------------------------------------------------------------------

check( 'a role has an empty list where there is no file, and reading makes none', Store::blocks( $appData, 'editor' ) === [] && Store::blocks( $appData, 'nosuchrole' ) === [] && bytes( $file ) === null );
check( 'an empty list saved where there is no file is accepted and makes none', Store::save( $appData, 'editor', [] ) === true && bytes( $file ) === null );

// --- The round trip --------------------------------------------------------------------------------------------------------

$list = [
	$tile( 'events:dates', [ 'options' => [ 'rows' => 2 ], 'words' => [ 'action' => 'Eintragen' ] ] ),
	$tile( 'submissions:latest' ),
	$actions( 2 ),
	$note(),
];
check( 'a list is saved', Store::save( $appData, 'editor', $list ) === true && is_file( $file ) === true );
check( 'it comes back as it was saved, in order, each tile with its options and words in the fixed form', Store::blocks( $appData, 'editor' ) === array_map( $full, $list ) );

$other = [ $note( 'For the team' ), $tile( 'posts:blog' ) ];
$editorBytes = bytes( $file );
check( 'the list of a second role is saved beside the first, and the first is the same', Store::save( $appData, 'team', $other ) === true && Store::blocks( $appData, 'editor' ) === array_map( $full, $list )
	&& Store::blocks( $appData, 'team' ) === array_map( $full, $other ) );

$stored = include $file;
check( 'the file is of the form version 1 with the lists under their role ids', $stored['version'] === 1 && array_keys( $stored['roles'] ) === [ 'editor', 'team' ] );

// A role that the project does not have: its list stays in the file where another role is saved
handFile( $appData, $file, $stored['roles'] + [ 'gone' => [ $note( 'Of a role that was deleted' ) ] ] );
$withOrphan = include $file;
check( 'a role that is not there has no list, whatever the file holds for it', Store::blocks( $appData, 'gone' ) === [] );
check( 'saving a role leaves the entry of a role that is not there and the entry of the other role as they were', Store::save( $appData, 'editor', [ $note( 'Edited' ) ] ) === true
	&& ( include $file )['roles']['gone'] === $withOrphan['roles']['gone'] && ( include $file )['roles']['team'] === $withOrphan['roles']['team'] && Store::blocks( $appData, 'editor' ) === [ $note( 'Edited' ) ] );
check( 'a role that is not there cannot be saved, with a list or with none, and the file stays as it is', ( static function() use ( &$appData, $file, $note ): bool {
	$before = bytes( $file );
	return Store::save( $appData, 'gone', [ $note() ] ) === Store::REFUSED_ROLE && Store::save( $appData, 'gone', [] ) === Store::REFUSED_ROLE && Store::save( $appData, 'Editor', [ $note() ] ) === Store::REFUSED_ROLE
		&& bytes( $file ) === $before;
} )() );

check( 'an empty list takes the entry of the role out of the file and no other', Store::save( $appData, 'editor', [] ) === true && array_keys( ( include $file )['roles'] ) === [ 'team', 'gone' ]
	&& Store::blocks( $appData, 'editor' ) === [] && Store::blocks( $appData, 'team' ) === array_map( $full, $other ) );
$noop = bytes( $file );
check( 'saving an empty list for a role that has no entry writes nothing', Store::save( $appData, 'editor', [] ) === true && bytes( $file ) === $noop );

// --- The limits: each one on the line and over it -----------------------------------------------------------------------------

/** Whether a list is taken and comes back as it is - and where it is not, that the file is the bytes it was */
$takes = static function( array $blocks ) use ( &$appData, $file, $full ): bool {
	return Store::save( $appData, 'team', $blocks ) === true && Store::blocks( $appData, 'team' ) === array_map( $full, $blocks );
};
$refuses = static function( array $blocks, string $role = 'team' ) use ( &$appData, $file ): bool {
	$before = bytes( $file );
	return Store::save( $appData, $role, $blocks ) === Store::REFUSED_BLOCKS && bytes( $file ) === $before;
};

check( 'twelve blocks are taken and thirteen are refused as a whole', $takes( array_fill( 0, 12, $note() ) ) === true && $refuses( array_fill( 0, 12 + 1, $note() ) ) === true );
check( 'six actions are taken, seven are refused and so is none', $takes( [ $actions( 6 ) ] ) === true && $refuses( [ $actions( 6 + 1 ) ] ) === true && $refuses( [ [ 'art' => 'actions', 'items' => [] ] ] ) === true );
check( 'a word of 40 characters is taken - counted in characters, not in bytes - and one of 41 is refused', $takes( [ [ 'art' => 'actions', 'items' => [ $action( str_repeat( 'ä', 40 ) ) ] ] ] ) === true
	&& $refuses( [ [ 'art' => 'actions', 'items' => [ $action( str_repeat( 'ä', 40 + 1 ) ) ] ] ] ) === true );
check( 'the word of a tile has the same limit', $takes( [ $tile( 'events:dates', [ 'words' => [ 'action' => str_repeat( 'ö', 40 ) ] ] ) ] ) === true
	&& $refuses( [ $tile( 'events:dates', [ 'words' => [ 'action' => str_repeat( 'ö', 40 + 1 ) ] ] ) ] ) === true );
check( 'a note of 280 characters is taken and one of 281 is refused', $takes( [ $note( str_repeat( 'ü', 280 ) ) ] ) === true && $refuses( [ $note( str_repeat( 'ü', 280 + 1 ) ) ] ) === true );
check( 'a word and a note have at least one character that is no space', $refuses( [ [ 'art' => 'actions', 'items' => [ $action( '' ) ] ] ] ) === true && $refuses( [ [ 'art' => 'actions', 'items' => [ $action( '   ' ) ] ] ] ) === true
	&& $refuses( [ $note( '' ) ] ) === true && $refuses( [ $note( '  ' ) ] ) === true && $refuses( [ $tile( 'events:dates', [ 'words' => [ 'action' => '' ] ] ) ] ) === true );
check( 'the spaces around a word are not part of it, and the limit counts what is left', Store::save( $appData, 'team', [ $note( '  padded  ' ) ] ) === true && Store::blocks( $appData, 'team' ) === [ $note( 'padded' ) ]
	&& Store::save( $appData, 'team', [ [ 'art' => 'actions', 'items' => [ $action( ' '. str_repeat( 'a', 40 ). ' ' ) ] ] ] ) === true
	&& Store::blocks( $appData, 'team' )[0]['items'][0]['word'] === str_repeat( 'a', 40 ) );

// Eight parts of an address are taken, nine are refused; one part is 200 characters at most
$parts = static fn( array $parts ): array => [ [ 'art' => 'actions', 'items' => [ $action( 'Open it', [ 'parts' => $parts ] ) ] ] ];
check( 'an address has eight parts at most, a part 200 characters', $takes( $parts( array_fill( 0, 8, 'key' ) ) ) === true && $refuses( $parts( array_fill( 0, 8 + 1, 'key' ) ) ) === true
	&& $takes( $parts( [ str_repeat( 'k', 200 ) ] ) ) === true && $refuses( $parts( [ str_repeat( 'k', 200 + 1 ) ] ) ) === true && $refuses( $parts( [ '' ] ) ) === true );

// --- What is refused ----------------------------------------------------------------------------------------------------------

check( 'a word that begins with a slash is refused: the workbench would read it as the key of a text of its own - in an action, in a tile, also after spaces',
	$refuses( [ [ 'art' => 'actions', 'items' => [ $action( '/_admin/common/save' ) ] ] ] ) === true && $refuses( [ $tile( 'events:dates', [ 'words' => [ 'action' => '/_admin/common/save' ] ] ) ] ) === true
	&& $refuses( [ [ 'art' => 'actions', 'items' => [ $action( '  /x' ) ] ] ] ) === true && $takes( [ [ 'art' => 'actions', 'items' => [ $action( 'a/b' ) ] ] ] ) === true );

$controls = [ 'tab' => "a\tb", 'line feed' => "a\nb", 'carriage return' => "a\rb", 'null byte' => "a\0b", 'escape' => "a\x1bb", 'next line' => "a\u{85}b", 'line separator' => "a\u{2028}b", 'paragraph separator' => "a\u{2029}b", 'trailing line feed' => "ab\n" ];
$loose = [];
foreach( $controls as $name => $text )
	if( $refuses( [ $note( $text ) ] ) === false || $refuses( [ [ 'art' => 'actions', 'items' => [ $action( $text ) ] ] ] ) === false
		|| $refuses( [ $tile( 'events:dates', [ 'words' => [ 'action' => $text ] ] ) ] ) === false )
		$loose[] = $name;
check( 'a control character in a word or a note is refused wherever it stands - '. implode( ', ', array_keys( $controls ) ). ( $loose === [] ? '' : ' - NOT: '. implode( ', ', $loose ) ), $loose === [] );
check( 'text that is no UTF-8 is refused', $refuses( [ $note( "caf\xe9" ) ] ) === true && $refuses( [ $tile( 'events:dates', [ 'options' => [ 'rows' => "caf\xe9" ] ] ) ] ) === true );
check( 'a word or a note that is no text is refused', $refuses( [ [ 'art' => 'note', 'text' => 7 ] ] ) === true && $refuses( [ [ 'art' => 'note', 'text' => [ 'a' ] ] ] ) === true && $refuses( [ [ 'art' => 'note' ] ] ) === true );
check( 'a block of no known kind is refused, whatever else is in the list', $refuses( [ $note(), [ 'art' => 'html', 'text' => '<b>x</b>' ] ] ) === true && $refuses( [ [ 'text' => 'no art' ] ] ) === true && $refuses( [ [ 'art' => 5 ] ] ) === true && $refuses( [ 'text' ] ) === true );
check( 'a list that is a map is refused', $refuses( [ 'first' => $note() ] ) === true );
check( 'a field that the kind of the block does not have is refused', $refuses( [ $note() + [ 'url' => 'https://example.org/' ] ] ) === true && $refuses( [ $tile( 'events:dates', [ 'href' => '#x' ] ) ] ) === true
	&& $refuses( [ [ 'art' => 'actions', 'items' => [ $action( 'Open it', [ 'href' => 'https://example.org/' ] ) ] ] ] ) === true && $refuses( [ [ 'art' => 'actions', 'items' => [ $action() ], 'url' => 'x' ] ] ) === true
	&& $refuses( [ $tile( 'events:dates', [ 'words' => [ 'action' => 'ok', 'label' => 'x' ] ] ) ] ) === true );
check( 'the name of a tile is <source>:<key> in lower case and nothing else', $takes( [ $tile( 'types:summary' ), $tile( 'elements:blog-post' ) ] ) === true && $refuses( [ $tile( 'events' ) ] ) === true && $refuses( [ $tile( 'Events:dates' ) ] ) === true
	&& $refuses( [ $tile( 'events:dates:more' ) ] ) === true && $refuses( [ $tile( ':dates' ) ] ) === true && $refuses( [ $tile( 'events:' ) ] ) === true && $refuses( [ $tile( 'a/b:c' ) ] ) === true && $refuses( [ $tile( '' ) ] ) === true
	&& $refuses( [ [ 'art' => 'tile', 'tile' => [ 'events:dates' ] ] ] ) === true && $refuses( [ [ 'art' => 'tile' ] ] ) === true );

$bad = [];
foreach( [ 'panel' => [ 'Elements', 'a b', '', '#elements', 'javascript:alert(1)', 'http://example.org/', '../x', '1a', 5, null, str_repeat( 'a', 65 ) ], 'tab' => [ 'Types', 'a/b', '', '#x', 'http://example.org/', 'javascript:alert(1)', 7, str_repeat( 'a', 65 ) ] ] as $field => $values )
	foreach( $values as $value )
		if( $refuses( [ [ 'art' => 'actions', 'items' => [ $action( 'Open it', [ $field => $value ] ) ] ] ] ) === false )
			$bad[] = $field. ' '. var_export( $value, true );
check( 'a panel and a tab are slugs of the workbench - never an address, a scheme or a path'. ( $bad === [] ? '' : ' - NOT: '. implode( ', ', $bad ) ), $bad === [] );
check( 'a tab is a slug or null, and an action has no other field for an address', $takes( [ [ 'art' => 'actions', 'items' => [ $action( 'Open it', [ 'tab' => 'types' ] ), $action( 'Open it', [ 'tab' => null ] ) ] ] ] ) === true );
check( 'the parts of an address are texts or one word of the workbench, in a list', $takes( $parts( [ 'events', [ 'word' => '@new' ] ] ) ) === true && $refuses( $parts( [ [ 'word' => 'new' ] ] ) ) === true && $refuses( $parts( [ [ 'word' => '@New' ] ] ) ) === true
	&& $refuses( $parts( [ [ 'word' => '@new', 'x' => 1 ] ] ) ) === true && $refuses( $parts( [ [ 'x' => '@new' ] ] ) ) === true && $refuses( $parts( [ 5 ] ) ) === true && $refuses( $parts( [ null ] ) ) === true
	&& $refuses( $parts( [ "a\nb" ] ) ) === true && $refuses( $parts( [ 'a' => 'b' ] ) ) === true );
check( 'an address that is kept is its three fields and gives no string to follow', Store::blocks( $appData, 'team' ) === [ [ 'art' => 'actions', 'items' => [ [ 'word' => 'Open it', 'panel' => 'elements', 'tab' => null, 'parts' => [ 'events', [ 'word' => '@new' ] ] ] ] ] ] );

// --- Options of a tile: a list or a map, as JSON writes them --------------------------------------------------------------

$object = json_decode( '{"rows":2,"names":{"a":true}}', true );
$empty = json_decode( '[]', true );
$emptyObject = json_decode( '{}', true );
check( 'the options of a tile may be [] , {} or an object, and come back as the array the JSON stands for', $takes( [ $tile( 'events:dates', [ 'options' => $empty ] ), $tile( 'events:dates', [ 'options' => $emptyObject ] ), $tile( 'posts:blog', [ 'options' => $object ] ) ] ) === true
	&& Store::blocks( $appData, 'team' )[2]['options'] === [ 'rows' => 2, 'names' => [ 'a' => true ] ] && Store::blocks( $appData, 'team' )[0]['options'] === [] && Store::blocks( $appData, 'team' )[1]['options'] === [] );
check( 'a tile without options or words has both empty', Store::save( $appData, 'team', [ [ 'art' => 'tile', 'tile' => 'events:dates' ] ] ) === true && Store::blocks( $appData, 'team' ) === [ [ 'art' => 'tile', 'tile' => 'events:dates', 'options' => [], 'words' => [] ] ] );
check( 'options that are not data are refused: a text, an object, a function, a depth of five', $refuses( [ $tile( 'events:dates', [ 'options' => 'rows=2' ] ) ] ) === true && $refuses( [ $tile( 'events:dates', [ 'options' => new \stdClass() ] ) ] ) === true
	&& $refuses( [ $tile( 'events:dates', [ 'options' => [ 'x' => new \stdClass() ] ] ) ] ) === true && $refuses( [ $tile( 'events:dates', [ 'options' => [ 'a' => [ 'b' => [ 'c' => [ 'd' => [ 'e' => 1 ] ] ] ] ] ] ) ] ) === true
	&& $takes( [ $tile( 'events:dates', [ 'options' => [ 'a' => [ 'b' => [ 'c' => [ 'd' => 1 ] ] ] ] ] ) ] ) === true && $refuses( [ $tile( 'events:dates', [ 'words' => 'x' ] ) ] ) === true );
$long = static fn( int $bytes ): array => [ 'k' => str_repeat( 'x', $bytes - strlen( json_encode( [ 'k' => '' ] ) ) ) ];
check( 'the options of a tile are 2000 bytes long as JSON at most: 2000 are taken, 2001 are refused', strlen( (string) json_encode( $long( 2000 ) ) ) === 2000 && $takes( [ $tile( 'events:dates', [ 'options' => $long( 2000 ) ] ) ] ) === true
	&& $refuses( [ $tile( 'events:dates', [ 'options' => $long( 2001 ) ] ) ] ) === true );
check( 'a tile with a long list of numbers, a long text or many keys is refused, so is a number that has no JSON', $refuses( [ $tile( 'events:dates', [ 'options' => range( 1, 60000 ) ] ) ] ) === true
	&& $refuses( [ $tile( 'events:dates', [ 'options' => [ 'k' => str_repeat( 'x', 8000000 ) ] ] ) ] ) === true && $refuses( [ $tile( 'events:dates', [ 'options' => [ 'k' => NAN ] ] ) ] ) === true
	&& $refuses( [ $tile( 'events:dates', [ 'options' => [ 'k' => INF ] ] ) ] ) === true && $refuses( [ $tile( 'events:dates', [ 'options' => [ 'k' => -INF ] ] ) ] ) === true && $takes( [ $tile( 'events:dates', [ 'options' => [ 'k' => 1.5, 'j' => -0.0 ] ] ) ] ) === true );
check( 'a key of the options is 200 characters at most and text', $takes( [ $tile( 'events:dates', [ 'options' => [ str_repeat( 'k', 200 ) => 1 ] ] ) ] ) === true && $refuses( [ $tile( 'events:dates', [ 'options' => [ str_repeat( 'k', 201 ) => 1 ] ] ) ] ) === true
	&& $refuses( [ $tile( 'events:dates', [ 'options' => [ "k\xe9" => 1 ] ] ) ] ) === true );
check( 'the name of a tile is 200 bytes at most', $takes( [ $tile( 'a:'. str_repeat( 'b', 198 ) ) ] ) === true && $refuses( [ $tile( 'a:'. str_repeat( 'b', 199 ) ) ] ) === true );
check( 'a panel and a tab are 64 characters at most', $takes( [ [ 'art' => 'actions', 'items' => [ $action( 'Open it', [ 'panel' => str_repeat( 'a', 64 ), 'tab' => str_repeat( 'a', 64 ) ] ) ] ] ] ) === true
	&& $refuses( [ [ 'art' => 'actions', 'items' => [ $action( 'Open it', [ 'panel' => str_repeat( 'a', 65 ) ] ) ] ] ] ) === true && $refuses( [ [ 'art' => 'actions', 'items' => [ $action( 'Open it', [ 'tab' => str_repeat( 'a', 65 ) ] ) ] ] ] ) === true );
check( 'the actions of a block are a list', $refuses( [ [ 'art' => 'actions', 'items' => [ 'first' => $action() ] ] ] ) === true );
check( 'the words of a tile are an array, and a list is not one', $takes( [ $tile( 'events:dates', [ 'words' => [] ] ) ] ) === true && $refuses( [ $tile( 'events:dates', [ 'words' => [ 'ok' ] ] ) ] ) === true );

// --- Reading what is broken: it falls out, quietly, and nothing is written -------------------------------------------------

$good = [ 'art' => 'note', 'text' => 'Kept' ];
handFile( $appData, $file, [ 'editor' => [
	[ 'art' => 'html', 'text' => 'unknown kind' ],
	$good,
	[ 'art' => 'actions', 'items' => array_map( static fn( int $n ): array => [ 'word' => 'W'. $n, 'panel' => 'elements', 'tab' => null, 'parts' => [] ], range( 1, 6 + 1 ) ) ],
	[ 'art' => 'actions', 'items' => [ [ 'word' => '/key', 'panel' => 'elements', 'tab' => null, 'parts' => [] ] ] ],
	[ 'art' => 'actions', 'items' => [ [ 'word' => 'Link', 'panel' => 'javascript:alert(1)', 'tab' => null, 'parts' => [] ] ] ],
	[ 'art' => 'actions', 'items' => [ [ 'word' => 'Link', 'panel' => 'elements', 'tab' => null, 'parts' => [], 'href' => 'http://example.org/' ] ] ],
	[ 'art' => 'note', 'text' => str_repeat( 'x', 280 + 1 ) ],
	[ 'art' => 'note', 'text' => "line\nbreak" ],
	[ 'art' => 'tile', 'tile' => 'not a name' ],
	'a string',
	null,
	[ 'art' => 'tile', 'tile' => 'events:dates' ],
], 'team' => 'not a list', 'developer' => [ 'a' => $good ] ] );
$before = bytes( $file );
check( 'a block of an unknown kind, an action or a word or a note over its limit, a word that begins with a slash, a panel that is no slug, a field that is none of the block\'s, a tile of no name and what is no block fall out, and the rest stays in order',
	Store::blocks( $appData, 'editor' ) === [ $good, [ 'art' => 'tile', 'tile' => 'events:dates', 'options' => [], 'words' => [] ] ] );
check( 'an entry that is no list, and a list that is a map, are an empty list', Store::blocks( $appData, 'team' ) === [] && Store::blocks( $appData, 'developer' ) === [] );
check( 'reading wrote nothing: the file is the bytes it was', bytes( $file ) === $before );

handFile( $appData, $file, [ 'editor' => array_fill( 0, 12 + 3, $good ) ] );
check( 'of more blocks than there may be the first ones that are valid are read, not more than the limit', count( Store::blocks( $appData, 'editor' ) ) === 12 );

$mixed = [ [ 'art' => 'html' ] ];
foreach( range( 1, 14 ) as $number ) {
	$mixed[] = [ 'art' => 'note', 'text' => 'Note '. $number ];
	if( $number === 2 || $number === 5 )
		$mixed[] = [ 'art' => 'note', 'text' => '' ];
}
handFile( $appData, $file, [ 'editor' => $mixed ] );
check( 'a broken block among the first twelve does not count: the first twelve that are valid are read, in order', Store::blocks( $appData, 'editor' ) === array_map( static fn( int $number ): array => [ 'art' => 'note', 'text' => 'Note '. $number ], range( 1, 12 ) ) );

// A file that is damaged, or of another version, gives nothing and is never written over
$damaged = [
	'version 2' => static fn( array &$appData, string $file ) => handFile( $appData, $file, [ 'editor' => [ $good ] ], 2 ),
	'version as text' => static fn( array &$appData, string $file ) => handWrite( $appData, $file, '<?php return [ \'version\' => \'1\', \'roles\' => [ \'editor\' => [ [ \'art\' => \'note\', \'text\' => \'x\' ] ] ] ];' ),
	'no version' => static fn( array &$appData, string $file ) => handWrite( $appData, $file, '<?php return [ \'roles\' => [ \'editor\' => [ [ \'art\' => \'note\', \'text\' => \'x\' ] ] ] ];' ),
	'version 1 without roles' => static fn( array &$appData, string $file ) => handWrite( $appData, $file, '<?php return [ \'version\' => 1 ];' ),
	'roles that are no array' => static fn( array &$appData, string $file ) => handWrite( $appData, $file, '<?php return [ \'version\' => 1, \'roles\' => \'x\' ];' ),
	'a value that is no array' => static fn( array &$appData, string $file ) => handWrite( $appData, $file, '<?php return \'x\';' ),
	'a file that does not parse' => static fn( array &$appData, string $file ) => handWrite( $appData, $file, '<?php return [ \'version\' => 1, ' ),
	'a file that holds nothing' => static fn( array &$appData, string $file ) => handWrite( $appData, $file, '' ),
];
$failed = [];
foreach( $damaged as $name => $make ) {

	$make( $appData, $file );
	$before = bytes( $file );
	ninoWarnings();

	try {
		$read = Store::blocks( $appData, 'editor' );
		$saved = Store::save( $appData, 'team', [ $good ] );
		$cleared = Store::save( $appData, 'team', [] );
	}
	catch( \Throwable $e ) {
		$failed[] = $name. ' threw '. $e::class;
		continue;
	}

	if( $read !== [] || bytes( $file ) !== $before || in_array( $saved, [ Store::REFUSED_FILE ], true ) === false || in_array( $cleared, [ Store::REFUSED_FILE ], true ) === false )
		$failed[] = $name. ' ('. var_export( $read, true ). ' '. var_export( $saved, true ). ' '. var_export( $cleared, true ). ')';
}
check( 'a file of another version or form, or one that does not parse, is read as an empty list, is refused by a save - with the reason of the file - and is the bytes it was after the read and the save'. ( $failed === [] ? '' : ' - NOT: '. implode( '; ', $failed ) ), $failed === [] );

// --- Reading never writes ----------------------------------------------------------------------------------------------------

handFile( $appData, $file, [ 'editor' => [ $good, $tile() ], 'gone' => [ $good ] ] );
$before = bytes( $file );
$mtime = filemtime( $file );
foreach( [ 'editor', 'team', 'gone', 'nosuchrole', '' ] as $role )
	Store::blocks( $appData, $role );
Store::roleOf( $appData );
clearstatcache( true, $file );
check( 'reading every role - one that is there, one without a list, one that is gone, one that never was - leaves the file the bytes and the time it had', bytes( $file ) === $before && filemtime( $file ) === $mtime );

// --- The lock: a second process saves another role of the same file at the same time ---------------------------------------------

$rounds = ninoRounds( 30, 60 );
$sandbox = ninoSandboxDir( $appData );
$script = $sandbox. '/writer.php';
file_put_contents( $script, <<<'PHP'
<?php
declare(strict_types=1);

// The second process: the same project directory, the same roles, and the role 'team' saved over and over once it is told to go
[ , $root, $sandbox, $rounds ] = $argv;
define( 'NINO_FEATURES_DIR', $sandbox. '/features' );
require $root. '/tests/harness.php';

$appData = [ './nino/uid' => $sandbox ];
\Nino\AppData::prepare( $appData );
$appData['./nino/filesystem/path'] = $sandbox;
$appData['./nino/filesystem/configpath'] = $sandbox. '/private';
$appData['./nino/filesystem/contentpath'] = $sandbox. '/private';
$appData['./nino/filesystem/publicpath'] = $sandbox. '/public';
$appData['/nino/dir'] = '';
$appData['/nino/modules'] = [];
$appData['/nino/auth/roles'] = [ 'editor' => [ 'label' => 'Editor', 'perms' => [] ], 'team' => [ 'label' => 'Team', 'perms' => [] ] ];

echo "ready\n";
fgets( STDIN );

$saved = 0;
for( $round = 1; $round <= (int) $rounds; $round++ )
	$saved += \Nino\Modules\RoleDashboard::save( $appData, 'team', [ [ 'art' => 'note', 'text' => 'Theirs '. $round ] ] ) === true ? 1 : 0;

echo $saved, "\n";
exit( $saved === (int) $rounds ? 0 : 1 );
PHP );
mkdir( $sandbox. '/features', 0755, true );
\Nino\Filesystem::copyDir( $dir, $sandbox. '/features/RoleDashboard' );
handFile( $appData, $file, [] );

$child = proc_open( [ PHP_BINARY, $script, $root, $sandbox, (string) $rounds ], [ 0 => [ 'pipe', 'r' ], 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes );
$ready = is_resource( $child ) === true ? fgets( $pipes[1] ) : false;
check( 'a second process is started over the same project and says it is ready', $ready !== false && trim( $ready ) === 'ready' );

if( is_resource( $child ) === true ) {

	// Both write, each its own role, over the same file; the second starts when it is told to
	fwrite( $pipes[0], "go\n" );
	fflush( $pipes[0] );
	$mine = [];

	for( $round = 1; $round <= $rounds; $round++ )
		$mine[] = Store::save( $appData, 'editor', [ $note( 'Mine '. $round ) ] );

	$out = (string) stream_get_contents( $pipes[1] );
	$err = (string) stream_get_contents( $pipes[2] );
	foreach( $pipes as $pipe )
		fclose( $pipe );
	$exit = proc_close( $child );

	unset( $appData['./nino/filesystem/cache'] );
	$final = bytes( $file ) === null ? [ 'roles' => [] ] : include $file;
	check( 'both processes saved every round, and the file holds the last list of each role: no write of the one undid a write of the other'. ( $exit === 0 ? '' : ' - NOT: '. trim( $err. $out ) ),
		$exit === 0 && $mine === array_fill( 0, $rounds, true ) && ( $final['roles']['editor'] ?? null ) === [ $note( 'Mine '. $rounds ) ] && ( $final['roles']['team'] ?? null ) === [ $note( 'Theirs '. $rounds ) ] );
}

// --- The role of the account -------------------------------------------------------------------------------------------------

check( 'a visitor has no role', Store::roleOf( $appData ) === null );
\Nino\Auth::insertUser( $appData, 'norole@example.org', 'norole password', [ '/*' ] );
\Nino\Auth::loginUser( $appData, 'norole@example.org', 'norole password' );
check( 'an account without a role has none', Store::roleOf( $appData ) === null );
\Nino\Auth::insertUser( $appData, 'team@example.org', 'team password', [], 'team' );
\Nino\Auth::loginUser( $appData, 'team@example.org', 'team password' );
check( 'an account has the id of its role, whatever the role is called', Store::roleOf( $appData ) === 'team' );
\Nino\Auth::insertUser( $appData, 'dev@example.org', 'dev password', [], 'developer' );
\Nino\Auth::loginUser( $appData, 'dev@example.org', 'dev password' );
handFile( $appData, $file, [ 'team' => [ $good ] ] );
check( 'the role with every right has what is stored for it, and the list of another role is not its own', Store::roleOf( $appData ) === 'developer' && Store::blocks( $appData, 'developer' ) === [] && Store::blocks( $appData, 'team' ) === [ $good ] );

// --- The backup ---------------------------------------------------------------------------------------------------------------

$carried = array_values( \Nino\Backup::manifest( $appData ) );
check( 'the backup carries the file while the feature is on', in_array( ltrim( Store::STORAGE, '/' ), $carried, true ) === true );

// --- Off ----------------------------------------------------------------------------------------------------------------------

$before = bytes( $file );
check( 'deactivation keeps the file as it is, and the backup still carries it', \Nino\Features::deactivate( $appData, 'role-dashboard' ) === true && bytes( $file ) === $before
	&& in_array( ltrim( Store::STORAGE, '/' ), array_values( \Nino\Backup::manifest( $appData ) ), true ) === true && in_array( '\\Nino\\Modules\\RoleDashboard', $appData['/nino/modules'], true ) === false );

// Nothing of the old components API or the old stylesheet vocabulary is left in the folder
$oldWorld = [];
foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ) ) as $item )
	if( str_contains( (string) $item, '/tests/' ) === false && preg_match( '/Feature::shortcode|Modules\\\\Components|(?<![-\w])nino-[a-z]|--(?:space|color|radius|fontsize)-|Nino\.ui\./', (string) file_get_contents( (string) $item ) ) === 1 )
		$oldWorld[] = (string) $item;
check( 'no file of the feature names the vocabulary of Nino 1', $oldWorld === [] );

ninoDone( $appData );

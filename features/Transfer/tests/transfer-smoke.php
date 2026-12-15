<?php
declare(strict_types=1);

/**
 *	Nino
 *	transfer-smoke.php	The test of the feature Transfer, over real workbench requests (handlePost): the two doors of every action,
 *											the types with their number, the head and every cell of a type that has every kind of field in two
 *											languages, the cells that a spreadsheet would take for a formula, the line of the activity log that
 *											every export writes (and nothing of the content in it), the answer for a type that is not there, and
 *											the words of the panel. The script of the panel is transfer-js-smoke.js, which this suite starts where
 *											node is on the path.
 *
 *	Usage: php features/Transfer/tests/transfer-smoke.php
 *	       NINO_ROOT=../nino php features/Transfer/tests/transfer-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

$dir = dirname( __DIR__ );

/** One workbench request, through the dispatch: the session, the doors and the action's own guard */
function transferCall( array &$appData, string $action, array $data = [] ): array {
	return ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, $action );
}

/** The lines the activity log holds for an export (the log has the logins and the backups too), whichever day's file they are in */
function transferLog( array &$appData ): array {

	$lines = [];

	foreach( (array) glob( ninoSandboxDir( $appData ). '/private/.logs/*.php' ) as $file ) {

		$raw = (string) file_get_contents( $file );
		$decoded = (string) base64_decode( substr( $raw, strlen( \Nino\Backup\Seal::STUB_PREFIX ), -strlen( \Nino\Backup\Seal::STUB_SUFFIX ) ) );

		foreach( explode( "\n", $decoded ) as $line )
			if( str_contains( $line, 'Export of element type' ) === true )
				$lines[] = $line;
	}

	return $lines;
}

$appData = ninoSandbox( 'transfer' );
$manifest = \Nino\Features::manifest( $dir );
check( 'the manifest validates, is written for this kernel, keeps no data and brings no component', is_array( $manifest ) === true && \Nino\Features::satisfies( (string) $manifest['nino'] ) === true
	&& $manifest['data'] === [] && $manifest['requires'] === [] && isset( $manifest['components'] ) === false && ( $manifest['assets'] ?? [] ) === [] );
check( 'the feature switches on', \Nino\Features::activate( $appData, 'transfer' ) === true );
check( 'the class answers the panel', \Nino\Modules\Transfer::adminPanels( $appData ) === [ \Nino\Modules\Transfer\Admin::class ] );

// --- the type with every kind of field, in two languages -------------------------------------------------------------------------
\Nino\Elements::insertElementType( $appData, '/places', [ 'title' => [ 'type' => 'string' ] ] );
\Nino\Elements::insertElementType( $appData, '/probe', [
	'title'		=> [ 'type' => 'string', 'locale' => true ],
	'body'		=> [ 'type' => 'string', 'html' => true, 'blocks' => true, 'locale' => true ],
	'teaser'	=> [ 'type' => 'string', 'locale' => true ],
	'phone'		=> [ 'type' => 'string' ],
	'count'		=> [ 'type' => 'integer' ],
	'price'		=> [ 'type' => 'double' ],
	'on'			=> [ 'type' => 'boolean' ],
	'off'			=> [ 'type' => 'boolean' ],
	'never'		=> [ 'type' => 'boolean' ],
	'day'			=> [ 'type' => 'date' ],
	'at'			=> [ 'type' => 'datetime' ],
	'tags'		=> [ 'type' => 'array' ],
	'place'		=> [ 'type' => 'element', 'elementType' => 'places' ],
	'spots'		=> [ 'type' => 'element', 'elementType' => 'places', 'multiple' => 0 ],
	'pic'			=> [ 'type' => 'image', 'width' => 10, 'height' => 10 ],
] );
\Nino\Elements::insertElementType( $appData, '/empty', [ 'title' => [ 'type' => 'string' ], 'note' => [ 'type' => 'string', 'locale' => true ] ] );

foreach( [ 'main', 'second' ] as $name )
	\Nino\Elements::insertElement( $appData, '/places/'. $name, [ 'title' => $name ], 'de_DE' );

$saved = [
	\Nino\Elements::save( $appData, 'probe', 'one', 'de_DE', [
		'title' => 'Titel', 'body' => '<p>a &amp; b &lt;c&gt;</p>', 'teaser' => 'Nur deutsch', 'phone' => '+49 30 1', 'count' => 3, 'price' => 1.5, 'on' => true, 'off' => false,
		'day' => '2026-12-24', 'at' => '2026-12-24T18:30', 'tags' => [ 'x', 'y z' ], 'place' => '/places/main', 'spots' => [ '/places/main', '/places/second' ],
	], [ 'new' => true ] ),
	\Nino\Elements::save( $appData, 'probe', 'one', 'en_US', [ 'title' => 'Title', 'body' => '<p>Hello</p>' ] ),
	// An element that has little: one language, one field, the rest never set
	\Nino\Elements::save( $appData, 'probe', 'two', 'en_US', [ 'title' => 'Only English' ], [ 'new' => true ] ),
];
check( 'the elements are saved', array_filter( $saved, static fn( array $result ): bool => $result['ok'] !== true ) === [] );
// An image is set by an upload and never by save(): the old writer sets the name the way a stored element holds it
\Nino\Elements::updateElement( $appData, '/probe/one', [ 'pic' => 'photo.jpg' ], 'de_DE' );
ninoWarnings();

// --- the two doors ---------------------------------------------------------------------------------------------------------------
foreach( [ 'transfer/types' => [], 'transfer/export' => [ 'type' => 'probe' ] ] as $action => $data ) {

	ninoUser( $appData, 'nobody@example.org', [] );
	check( $action. ': an account with neither right is refused with 403', transferCall( $appData, $action, $data )[0] === 403 );
	ninoUser( $appData, 'elements@example.org', [ '/_admin/elements/manage' ] );
	check( $action. ': an account with the right of the panel Elements and not its own is refused with 403', transferCall( $appData, $action, $data )[0] === 403 );
	ninoUser( $appData, 'transfer@example.org', [ \Nino\Modules\Transfer\Admin::MANAGE_PERM ] );
	check( $action. ': an account with its own right and not the one of the panel Elements is refused with 403', transferCall( $appData, $action, $data )[0] === 403 );
}

check( 'a refused export writes no line into the log and answers no rows', transferLog( $appData ) === [] );
ninoUser( $appData, 'both@example.org', [ \Nino\Modules\Transfer\Admin::MANAGE_PERM, '/_admin/elements/manage' ] );
check( 'an account with both rights gets the types and an export', transferCall( $appData, 'transfer/types' )[0] === 200 && transferCall( $appData, 'transfer/export', [ 'type' => 'probe' ] )[0] === 200 );

// --- the types -------------------------------------------------------------------------------------------------------------------
$types = transferCall( $appData, 'transfer/types' )[1]['types'];
$listed = \Nino\Elements::readTypes( $appData )['types'];
check( 'the types name every type readTypes() lists, each with its key, its title and the number of its elements', count( $types ) === count( $listed ) && count( $types ) >= 3
	&& array_column( $types, 'type' ) === array_column( $listed, 'type' ) && array_column( $types, 'count' ) === array_column( $listed, 'count' )
	&& array_column( $types, 'title' ) === array_column( $listed, 'title' ) );
$counts = array_column( $types, 'count', 'type' );
check( 'the number is the number of the elements', $counts['probe'] === 2 && $counts['places'] === 2 && $counts['empty'] === 0 );

// --- the cells of the type with every kind of field ------------------------------------------------------------------------------
$export = transferCall( $appData, 'transfer/export', [ 'type' => 'probe' ] )[1];
$columns = [ 'uri', 'title[de_DE]', 'title[en_US]', 'body[de_DE]', 'body[en_US]', 'teaser[de_DE]', 'teaser[en_US]', 'phone', 'count', 'price', 'on', 'off', 'never', 'day', 'at', 'tags', 'place', 'spots', 'pic' ];
check( 'the head is uri, then the fields in the order of the model, a field with a language once for each language of the website', $export['columns'] === $columns && $export['type'] === 'probe' );
check( 'every row is a list of strings as long as the head', count( $export['rows'] ) === 2 && array_filter( $export['rows'], static fn( array $row ): bool => count( $row ) === count( $columns ) && array_filter( $row, 'is_string' ) === $row ) === $export['rows'] );

$rows = [];
foreach( $export['rows'] as $row )
	$rows[$row[0]] = array_combine( $columns, $row );

check( 'the first element: the name, the text of each language, a string as it is stored',
	$rows['one']['uri'] === 'one' && $rows['one']['title[de_DE]'] === 'Titel' && $rows['one']['title[en_US]'] === 'Title' && $rows['one']['phone'] === '+49 30 1' );
check( 'html is the source as it is stored, with its entities',
	$rows['one']['body[de_DE]'] === '<p>a &amp; b &lt;c&gt;</p>' && $rows['one']['body[de_DE]'] === \Nino\Elements::read( $appData, 'probe', 'one' )['locales']['de_DE']['body'] && $rows['one']['body[en_US]'] === '<p>Hello</p>' );
check( 'a field with text in one language only is empty in the other, and not the text of the first (the values of readList() would give it)',
	$rows['one']['teaser[de_DE]'] === 'Nur deutsch' && $rows['one']['teaser[en_US]'] === '' && $rows['two']['title[de_DE]'] === '' && $rows['two']['title[en_US]'] === 'Only English'
	&& ( \Nino\Elements::readList( $appData, 'probe', [ 'locale' => 'en_US' ] )['elements'][0]['values']['teaser'] ?? '' ) === 'Nur deutsch' );
check( 'integer and double are digits with a point, a boolean is 1 or 0 and one that was never set is empty', $rows['one']['count'] === '3' && $rows['one']['price'] === '1.5'
	&& $rows['one']['on'] === '1' && $rows['one']['off'] === '0' && $rows['one']['never'] === '' && $rows['two']['count'] === '' && $rows['two']['price'] === '' && $rows['two']['on'] === '' && $rows['two']['off'] === '' );
check( 'a date is as it is stored and a datetime has a blank for the T', $rows['one']['day'] === '2026-12-24' && $rows['one']['at'] === '2026-12-24 18:30' && $rows['two']['day'] === '' && $rows['two']['at'] === '' );
check( 'an array has its values with " | " between, a reference the name of the element in its type, several references their names with " | ", an image its file name',
	$rows['one']['tags'] === 'x | y z' && $rows['one']['place'] === 'main' && $rows['one']['spots'] === 'main | second' && $rows['one']['pic'] === 'photo.jpg'
	&& $rows['two']['tags'] === '' && $rows['two']['place'] === '' && $rows['two']['spots'] === '' && $rows['two']['pic'] === '' );

// A number is written with fixed patterns, whatever the server's locale and the size of the number
// serialize_precision is the host's: with 17 digits json_encode() writes 0.1 as 0.10000000000000001
$precision = ini_set( 'serialize_precision', '17' );
$digits = array_map( static fn( float $value ): string => \Nino\Modules\Transfer::cell( [ 'type' => 'double' ], $value ), [ 0.1, 1.5, 1 / 3 ] );
ini_set( 'serialize_precision', (string) $precision );
check( 'a double is the same text whatever serialize_precision the host has', $digits === [ '0.1', '1.5', '0.3333333333333333' ] && ini_get( 'serialize_precision' ) === (string) $precision );
check( 'a double has no exponent, no locale and no ".0" where it is whole', array_map( static fn( float $value ): string => \Nino\Modules\Transfer::cell( [ 'type' => 'double' ], $value ), [ 2.0, 0.1, 0.0000001, 1.0E+25, -1.25E-5, 123456789.125, -0.5, 1 / 3 ] )
	=== [ '2', '0.1', '0.0000001', '10000000000000000000000000', '-0.0000125', '123456789.125', '-0.5', '0.3333333333333333' ] );

// A value that holds the separator is exported as it is: the file cannot tell it from two values, which the import has to decide
check( 'a value that holds " | " is written as it is', \Nino\Modules\Transfer::cell( [ 'type' => 'array' ], [ 'a | b', 'c' ] ) === 'a | b | c' && \Nino\Modules\Transfer::cell( [ 'type' => 'string' ], 'a | b' ) === 'a | b' );

// What a spreadsheet takes for a formula or a number is the server's text as it was typed: the apostrophe is the browser's csvCell() and its test is transfer-js-smoke.js
\Nino\Elements::insertElementType( $appData, '/risky', [ 'text' => [ 'type' => 'string' ], 'more' => [ 'type' => 'string', 'locale' => true ] ] );
$risky = [ '+49 30 1', '-5', '=1+1', '@name', '\'Zitat', ' =x', '00123', '1,5', "Zeile 1\nZeile 2", 'a,"b"' ];
foreach( $risky as $at => $text )
	\Nino\Elements::save( $appData, 'risky', 'r'. $at, 'de_DE', [ 'text' => $text, 'more' => $text ], [ 'new' => true ] );
$out = transferCall( $appData, 'transfer/export', [ 'type' => 'risky' ] )[1];
check( 'a text that begins like a formula or a number comes as the cell exactly as it was typed', array_column( $out['rows'], 1 ) === $risky && array_column( $out['rows'], 2 ) === $risky && array_column( $out['rows'], 3 ) === array_fill( 0, count( $risky ), '' ) );

// --- a type whose field keys clash with the columns of the file ------------------------------------------------------------------
\Nino\Elements::insertElementType( $appData, '/clash-uri', [ 'uri' => [ 'type' => 'string' ] ] );
\Nino\Elements::insertElementType( $appData, '/clash-digits', [ 'title' => [ 'type' => 'string' ], '2025' => [ 'type' => 'integer' ] ] );
foreach( [ 'clash-uri', 'clash-digits' ] as $type ) {

	$clash = transferCall( $appData, 'transfer/export', [ 'type' => $type ] );
	check( 'export of "'. $type. '" is refused with 400 and the code transfer_keys', $clash[0] === 400 && ( $clash[1]['code'] ?? '' ) === 'transfer_keys' && isset( $clash[1]['rows'] ) === false );
}
check( 'a model with those keys is told by clashingKeys(), one without is not', \Nino\Modules\Transfer::clashingKeys( [ 'uri' => [], 'a' => [], '12' => [] ] ) === [ 'uri', '12' ] && \Nino\Modules\Transfer::clashingKeys( [ 'uri2' => [], 'a1' => [], 'a.b' => [] ] ) === [] );

// --- a type without elements: the head only --------------------------------------------------------------------------------------
$none = transferCall( $appData, 'transfer/export', [ 'type' => 'empty' ] );
check( 'a type without elements answers its head and no row', $none[0] === 200 && $none[1]['columns'] === [ 'uri', 'title', 'note[de_DE]', 'note[en_US]' ] && $none[1]['rows'] === [] );

// --- the log: one line for each export, the type and the number, none of the content ---------------------------------------------
$before = count( transferLog( $appData ) );
transferCall( $appData, 'transfer/export', [ 'type' => 'probe' ] );
$lines = transferLog( $appData );
check( 'an export writes one line into the activity log, by the account, with the type and the number of elements', count( $lines ) === $before + 1 && str_contains( (string) end( $lines ), 'both@example.org' ) === true
	&& str_contains( (string) end( $lines ), 'probe' ) === true && str_contains( (string) end( $lines ), '2 elements' ) === true );
check( 'the line holds nothing the elements hold', array_filter( $lines, static fn( string $line ): bool => preg_match( '/Titel|Only English|photo|49 30|Nur deutsch/', $line ) === 1 ) === [] );
transferCall( $appData, 'transfer/types' );
check( 'the list of the types writes none', count( transferLog( $appData ) ) === $before + 1 );
/** Every file below the sandbox but the log, with what is in it: an export changes none and adds none */
$tree = static function() use ( &$appData ): array {

	$files = [];

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( ninoSandboxDir( $appData ), \FilesystemIterator::SKIP_DOTS ) ) as $file )
		if( str_contains( $file->getPathname(), '/.logs/' ) === false )
			$files[$file->getPathname()] = md5_file( $file->getPathname() );

	return $files;
};
$files = $tree();
transferCall( $appData, 'transfer/export', [ 'type' => 'probe' ] );
transferCall( $appData, 'transfer/export', [ 'type' => 'empty' ] );
check( 'nothing of an export is left on the server: no file below the project but the log is added or changed', $tree() === $files );

// --- a type that is not there ----------------------------------------------------------------------------------------------------
foreach( [ 'nothing', '', '../probe', 'probe/one' ] as $type ) {

	$lost = transferCall( $appData, 'transfer/export', [ 'type' => $type ] );
	check( 'export of the type "'. $type. '" answers 404 with a code of its own', $lost[0] === 404 && ( $lost[1]['code'] ?? '' ) === 'transfer_type' );
}
check( 'a type that is not there writes no line', count( transferLog( $appData ) ) === $before + 3 );

// --- the words -------------------------------------------------------------------------------------------------------------------
$words = [ 'de_DE' => include $dir. '/text/de_DE.php', 'en_US' => include $dir. '/text/en_US.php' ];
$script = (string) file_get_contents( $dir. '/assets/admin.js' );
check( 'both languages of the panel have the same keys, and none is empty', array_keys( $words['de_DE'] ) === array_keys( $words['en_US'] ) && array_filter( $words['de_DE'] + $words['en_US'], static fn( string $text ): bool => $text === '' ) === [] );
$own = array_map( static fn( string $key ): string => trim( $key, '[]' ), array_keys( $words['en_US'] ) );
preg_match_all( "~'(/_admin/(?!common/)[a-z/_-]+)'~", $script, $read );
check( 'every word the script reads is one the panel brings in both languages, and each of them is read (the rail entry and the failed load are read by the workbench)', array_diff( array_unique( $read[1] ), $own ) === [] && array_diff( array_filter( $own, static fn( string $key ): bool => str_starts_with( $key, '/_admin/error/' ) === false ), $read[1], [ '/_admin/transfer/nav', '/_admin/transfer/error/load' ] ) === [] );
preg_match_all( "~'(transfer_[a-z_]+)'~", (string) file_get_contents( $dir. '/Admin/Admin.php' ), $answered );
$sentences = array_values( array_filter( $own, static fn( string $key ): bool => str_starts_with( $key, '/_admin/error/' ) === true ) );
$codes = array_map( static fn( string $code ): string => '/_admin/error/'. $code, array_unique( $answered[1] ) );
sort( $codes );
sort( $sentences );
check( 'every code the server answers has its sentence, and every sentence of an error is for a code the server answers', $sentences !== [] && $codes === $sentences );
check( 'the rail entry has a sign of its own: an svg that draws, no script in it', preg_match( '/^<svg [^>]*>(<path d="[^"]+"\/>)+<\/svg>$/', \Nino\Modules\Transfer\Admin::icon() ) === 1 );

// The script of the panel, in node
$node = function_exists( 'shell_exec' ) === true ? trim( (string) @shell_exec( 'command -v node 2>/dev/null' ) ) : '';
if( $node === '' || function_exists( 'exec' ) === false )
	echo "  --  - node is not available here: transfer-js-smoke.js was NOT run\n";
else {
	$output = [];
	exec( 'NINO_ROOT='. escapeshellarg( $root ). ' '. escapeshellarg( $node ). ' '. escapeshellarg( __DIR__. '/transfer-js-smoke.js' ). ' 2>&1', $output, $exit );
	check( 'the script\'s own suite passes ('. trim( (string) end( $output ) ). ')', $exit === 0 );
}

check( 'the feature switches off and its actions are gone', \Nino\Features::deactivate( $appData, 'transfer' ) === true && transferCall( $appData, 'transfer/types' )[0] !== 200 );

ninoDone( $appData );

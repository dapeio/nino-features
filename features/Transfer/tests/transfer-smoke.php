<?php
declare(strict_types=1);

/**
 *	Nino
 *	transfer-smoke.php	The test of the feature Transfer, over real workbench requests (handlePost): the two doors of every action,
 *											the types with their number, the head and every cell of a type that has every kind of field in two
 *											languages, the cells that a spreadsheet would take for a formula, the line of the activity log that
 *											every export writes (and nothing of the content in it), the answer for a type that is not there, the
 *											check and the import of rows (every kind of field both ways, the apostrophe, the rights, a stamp that
 *											holds an element back, the numbered types, two processes at one element, Search, Posts, Hours, Legal) and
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
function transferLog( array &$appData, string $what = 'Export of element type' ): array {

	$lines = [];

	foreach( (array) glob( ninoSandboxDir( $appData ). '/private/.logs/*.php' ) as $file ) {

		$raw = (string) file_get_contents( $file );
		$decoded = (string) base64_decode( substr( $raw, strlen( \Nino\Backup\Seal::STUB_PREFIX ), -strlen( \Nino\Backup\Seal::STUB_SUFFIX ) ) );

		foreach( explode( "\n", $decoded ) as $line )
			if( str_contains( $line, $what ) === true )
				$lines[] = $line;
	}

	return $lines;
}



/*	The process of the race: a request of its own over a project that is on the disk already, which waits for a signal file - never for a length of time - and then imports the bundle it was given	*/
if( ( $argv[1] ?? '' ) === 'apply-worker' ) {

	$sandbox = (string) $argv[3];
	$signal = (string) $argv[4];
	$kind = (string) $argv[5];
	$worker = [ './nino/uid' => $sandbox ];
	\Nino\AppData::prepare( $worker );
	$worker['./nino/filesystem/path']				= $sandbox;
	$worker['./nino/filesystem/configpath']	= $sandbox. '/private';
	$worker['./nino/filesystem/contentpath']	= $sandbox. '/private';
	$worker['./nino/filesystem/publicpath']	= $sandbox. '/public';
	$worker['./nino/locales/current']				= 'de_DE';
	$worker['/nino/locales/native']					= 'de_DE';
	$worker['/nino/locales/available']				= [ 'de_DE', 'en_US' ];
	$worker['/nino/dir']											= '';
	$config																		= (array) \Nino\Filesystem::getFileContent( $worker, '/config.php', [] );
	$worker['/nino/modules']									= (array) ( $config['/nino/modules'] ?? [] );
	$worker['/nino/auth/user']								= (array) ( $config['/nino/auth/user'] ?? [] );
	$worker['/nino/features']								= (array) ( $config['/nino/features'] ?? [] );
	$worker['./nino/test/sandbox']						= $sandbox;
	\Nino\Html::init( $worker );
	\Nino\Csrf::init( $worker );
	\Nino\Auth::init( $worker );
	\Nino\Modules::callModules( $worker, 'init' );
	\Nino\Auth::loginUser( $worker, 'both@example.org', 'correct horse battery staple' );
	$data = (array) json_decode( (string) file_get_contents( $sandbox. '/race-'. $kind. '.json' ), true );

	touch( $signal. '-up-'. $kind );

	while( is_file( $signal. '-go' ) === false )
		usleep( 200 );

	$answer = ninoCall( $worker, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, 'transfer/apply' );
	echo json_encode( array_column( (array) ( $answer[1]['rows'] ?? [] ), 'state' ) );
	exit( 0 );
}

/** The rows of a request: line numbers from 2, as a file has them under its head */
function transferRows( array $cells ): array {

	$rows = [];

	foreach( array_values( $cells ) as $at => $row )
		$rows[] = [ 'line' => $at + 2, 'cells' => $row ];

	return $rows;
}

/**
 *	A bundle as the browser sends it: the check, then the import with the 'was' that the check gave each row. $between runs
 *	after the check and before the import, where somebody else may change an element
 *
 *	@return array [ 'check' => [ status, body ], 'apply' => [ status, body ], 'rows' => the rows of the import's answer, 'states' => their states ]
 */
function transferBundle( array &$appData, string $type, array $columns, array $cells, ?callable $between = null ): array {

	$check = transferCall( $appData, 'transfer/check', [ 'type' => $type, 'columns' => $columns, 'rows' => transferRows( $cells ) ] );

	if( $between !== null )
		$between();

	$rows = transferRows( $cells );

	foreach( $rows as $at => $row )
		$rows[$at]['was'] = $check[1]['rows'][$at]['was'] ?? null;

	$apply = transferCall( $appData, 'transfer/apply', [ 'type' => $type, 'columns' => $columns, 'rows' => $rows ] );
	$answer = json_decode( (string) json_encode( $apply[1] ), true );

	return [ 'check' => $check, 'apply' => $apply, 'rows' => $answer['rows'] ?? [], 'states' => array_column( $answer['rows'] ?? [], 'state' ), 'checked' => array_column( json_decode( (string) json_encode( $check[1] ), true )['rows'] ?? [], 'state' ) ];
}

/** One row of cells of a head from what a test says of its columns: the columns it does not name are empty */
function transferCells( array $columns, array $named ): array {
	return array_map( static fn( string $column ): string => (string) ( $named[$column] ?? '' ), $columns );
}

/** What csvCell() of the workbench does to a cell before the browser writes it: a cell that a spreadsheet would take for a formula gets an apostrophe */
function transferCsv( string $text ): string {
	return preg_match( '/^[\t\r\n ]*[=+\-@]/', $text ) === 1 ? "'". $text : $text;
}

/** Every file below the project but the log and the configuration (a sign-in writes it), with what is in it */
function transferTree( array &$appData ): array {

	$files = [];

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( ninoSandboxDir( $appData ), \FilesystemIterator::SKIP_DOTS ) ) as $file )
		if( str_contains( $file->getPathname(), '/.logs/' ) === false && str_ends_with( $file->getPathname(), '/private/config.php' ) === false )
			$files[$file->getPathname()] = md5_file( $file->getPathname() );

	return $files;
}

/** The first of the codes of a row's errors, and the field and the parameters of it */
function transferWhy( array $bundle, int $row = 0, string $which = 'apply' ): array {

	$answer = json_decode( (string) json_encode( $bundle[$which][1] ), true );
	$errors = $answer['rows'][$row]['errors'] ?? [];

	return [ $errors[0]['code'] ?? '', $errors[0]['field'] ?? '', $errors[0]['params'] ?? [] ];
}

$appData = ninoSandbox( 'transfer' );
$manifest = \Nino\Features::manifest( $dir );
check( 'the manifest validates, is written for this kernel, keeps no data and brings no component', is_array( $manifest ) === true && \Nino\Features::satisfies( (string) $manifest['nino'] ) === true
	&& $manifest['data'] === [] && $manifest['requires'] === [] && isset( $manifest['components'] ) === false && ( $manifest['assets'] ?? [] ) === [] );
check( 'the feature switches on', \Nino\Features::activate( $appData, 'transfer' ) === true );
check( 'the class answers the panel', \Nino\Modules\Transfer::adminPanels( $appData ) === [ \Nino\Modules\Transfer\Admin::class ] );

check( 'the panel has two panes, the list and the view of an import, and loads the reader of a file before its own script', \Nino\Modules\Transfer\Admin::panes() === [ 'transfer-list', 'transfer-import' ]
	&& array_map( 'basename', \Nino\Modules\Transfer\Admin::assets() ) === [ 'reader.js', 'admin.js' ] && array_filter( \Nino\Modules\Transfer\Admin::assets(), static fn( string $path ): bool => is_file( NINO_FEATURES_DIR. substr( $path, strlen( \Nino\Filesystem::FEATURES_DIR ) ) ) === false ) === [] );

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
check( 'the answer names the rows one request takes, which the browser cuts a file by', transferCall( $appData, 'transfer/types' )[1]['batch'] === \Nino\Modules\Transfer::BATCH );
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

// === the way back: check and import =================================================================================================
// An account that may do everything the feature's two doors let through; the rights of narrower accounts come in their own sections
ninoUser( $appData, 'both@example.org', [ \Nino\Modules\Transfer\Admin::MANAGE_PERM, '/_admin/elements/manage' ] );
$head = $export['columns'];
$typeFile = ninoSandboxDir( $appData ). '/private/elements/probe.php';

// --- a file exported and handed back changes nothing -------------------------------------------------------------------------------
$before = transferTree( $appData );
$round = transferBundle( $appData, 'probe', $head, $export['rows'] );
check( 'a file exported and handed to the check is the same in every row, and it names the column of the image as left out', $round['checked'] === [ 'same', 'same' ] && $round['check'][0] === 200
	&& $round['check'][1]['counts'] === [ 'new' => 0, 'changed' => 0, 'same' => 2, 'refused' => 0 ] && $round['check'][1]['ignored'] === [ [ 'column' => 'pic', 'reason' => 'image' ] ] );
check( 'the same file handed to the import is the same in every row, and not one byte of the type file or of any other file is changed', $round['states'] === [ 'same', 'same' ] && $round['apply'][0] === 200 && transferTree( $appData ) === $before );

// A file that went through a spreadsheet: every cell as csvCell() writes it, which the browser reads back as the cell it was
$apostrophes = array_map( static fn( array $row ): array => array_map( 'transferCsv', $row ), $export['rows'] );
check( 'the apostrophe csvCell() puts before a cell like "+49 30 1" does not make a change', transferBundle( $appData, 'probe', $head, $apostrophes )['checked'] === [ 'same', 'same' ] && $apostrophes[0][array_search( 'phone', $head, true )] === "'+49 30 1" );
check( 'html that the sanitising would clean is the same where the cleaned text is what is stored: the check shows the value that would be stored', transferBundle( $appData, 'probe', $head, array_map( static function( array $row ) use ( $head ): array { $row[array_search( 'body[en_US]', $head, true )] = $row[array_search( 'body[en_US]', $head, true )] === '' ? '' : '<p>Hello</p><script>alert(1)</script>'; return $row; }, $export['rows'] ) )['checked'] === [ 'same', 'same' ] );

// The check writes nothing, and shows the html as it would be stored
$files = transferTree( $appData );
$preview = transferCall( $appData, 'transfer/check', [ 'type' => 'probe', 'columns' => [ 'uri', 'title[de_DE]', 'body[de_DE]', 'phone' ], 'rows' => transferRows( [ [ 'one', 'Changed', '<p>Hi</p><script>alert(1)</script><b onclick="x()">b</b>', '+1' ], [ 'brand-new', 'New', '', '' ] ] ) ] );
$bodyChange = array_values( array_filter( $preview[1]['rows'][0]['changes'], static fn( array $change ): bool => $change['field'] === 'body' ) )[0] ?? [];
check( 'the check of a file that changes an element and makes another writes nothing: not a byte of any file', array_column( $preview[1]['rows'], 'state' ) === [ 'changed', 'new' ] && transferTree( $appData ) === $files );
check( 'the html of a cell is shown as it would be stored: the script is gone and the text that stays is the new value', ( $bodyChange['new'] ?? '' ) === \Nino\Html::sanitizeHtml( '<p>Hi</p><script>alert(1)</script><b onclick="x()">b</b>', 'blocks' ) && str_contains( $bodyChange['new'] ?? '', 'script' ) === false && str_contains( $bodyChange['new'] ?? '', 'onclick' ) === false && $bodyChange['old'] === '<p>a &amp; b &lt;c&gt;</p>' );

// --- every kind of field, both ways, in two languages ---------------------------------------------------------------------------
$kinds = transferBundle( $appData, 'probe', $head, [ transferCells( $head, [
	'uri' => 'kinds', 'title[de_DE]' => 'Neu', 'title[en_US]' => 'New', 'body[de_DE]' => '<p>Ein <strong>Text</strong></p>', 'body[en_US]' => '<p>A text</p>', 'teaser[en_US]' => 'Only here',
	'phone' => "'+49 30 1", 'count' => '7', 'price' => '2,5', 'on' => 'ja', 'off' => 'nein', 'day' => '24.12.2026', 'at' => '24.12.2026 18:30', 'tags' => ' x | y z |  | w ', 'place' => 'main', 'spots' => 'main | second', 'pic' => 'evil.jpg',
] ) ] );
$stored = \Nino\Elements::read( $appData, 'probe', 'kinds' );
check( 'a new element: the check says new, the import says created, in two languages', $kinds['checked'] === [ 'new' ] && $kinds['states'] === [ 'created' ] && $kinds['rows'][0]['uri'] === 'kinds' && $kinds['rows'][0]['saved'] === [ 'de_DE', 'en_US' ] );
check( 'text, html and the language of each field are in the language they were written for', ( $stored['locales']['de_DE']['title'] ?? '' ) === 'Neu' && ( $stored['locales']['en_US']['title'] ?? '' ) === 'New'
	&& ( $stored['locales']['de_DE']['body'] ?? '' ) === '<p>Ein <strong>Text</strong></p>' && ( $stored['locales']['en_US']['teaser'] ?? '' ) === 'Only here' && ( $stored['locales']['de_DE']['teaser'] ?? '' ) === '' );
check( 'a number with a comma, yes, no (a no is a field that was never set), a date and a datetime of the German form, a list with blanks and empty values, references: stored as the form stores them',
	$stored['global']['phone'] === '+49 30 1' && $stored['global']['count'] === 7 && $stored['global']['price'] === 2.5 && $stored['global']['on'] === true && ( $stored['global']['off'] ?? null ) === null
	&& $stored['global']['day'] === '2026-12-24' && $stored['global']['at'] === '2026-12-24T18:30' && $stored['global']['tags'] === [ 'x', 'y z', 'w' ]
	&& $stored['global']['place'] === '/places/main' && $stored['global']['spots'] === [ '/places/main', '/places/second' ] );
check( 'the column of an image sets nothing', ( $stored['global']['pic'] ?? null ) === null || $stored['global']['pic'] === '' );
$reexport = transferCall( $appData, 'transfer/export', [ 'type' => 'probe' ] )[1];
$kindsRow = array_values( array_filter( $reexport['rows'], static fn( array $row ): bool => $row[0] === 'kinds' ) )[0];
check( 'exported, the new element is the text of the canonical forms', $kindsRow === transferCells( $head, [
	'uri' => 'kinds', 'title[de_DE]' => 'Neu', 'title[en_US]' => 'New', 'body[de_DE]' => '<p>Ein <strong>Text</strong></p>', 'body[en_US]' => '<p>A text</p>', 'teaser[en_US]' => 'Only here',
	'phone' => '+49 30 1', 'count' => '7', 'price' => '2.5', 'on' => '1', 'day' => '2026-12-24', 'at' => '2026-12-24 18:30', 'tags' => 'x | y z | w', 'place' => 'main', 'spots' => 'main | second',
] ) );
$twice = transferBundle( $appData, 'probe', $head, $reexport['rows'] );
check( 'and that file is the same in every row, the new element too', $twice['checked'] === [ 'same', 'same', 'same' ] && $twice['states'] === [ 'same', 'same', 'same' ] );

// The forms the import takes and the export does not write
$forms = [
	[ 'count', ' +12 ', 12 ], [ 'count', '-5', -5 ], [ 'price', '1.5', 1.5 ], [ 'price', '-0,25', -0.25 ], [ 'price', '3', 3.0 ], [ 'on', 'YES', true ], [ 'on', 'True', true ], [ 'on', '1', true ], [ 'off', 'Nein', false ], [ 'off', 'FALSE', false ], [ 'off', '0', false ], [ 'off', 'no', false ],
	[ 'day', '2026-12-24', '2026-12-24' ], [ 'day', '1.2.2026', '2026-02-01' ], [ 'at', '2026-12-24T18:30', '2026-12-24T18:30' ], [ 'at', '2026-12-24 18:30', '2026-12-24T18:30' ], [ 'at', '24.12.2026 18:30', '2026-12-24T18:30' ],
];
foreach( $forms as $at => [ $column, $text, $value ] ) {

	transferBundle( $appData, 'probe', $head, [ transferCells( $head, [ 'uri' => 'form'. $at, 'title[de_DE]' => 'Form', $column => $text ] ) ] );
	$got = \Nino\Elements::read( $appData, 'probe', 'form'. $at )['global'][$column] ?? null;
	check( 'the cell "'. $text. '" of a '. $column. ' is read as '. json_encode( $value ), $value === false ? $got !== true : $got === $value );
}

// A boolean that is empty is no: a yes or no cannot be emptied
transferBundle( $appData, 'probe', $head, [ transferCells( $head, [ 'uri' => 'form-off', 'title[de_DE]' => 'Off', 'on' => '1' ] ) ] );
$flip = transferBundle( $appData, 'probe', $head, [ transferCells( $head, [ 'uri' => 'form-off', 'title[de_DE]' => 'Off', 'on' => '' ] ) ] );
check( 'an empty cell of a yes or no says no', $flip['checked'] === [ 'changed' ] && \Nino\Elements::read( $appData, 'probe', 'form-off' )['global']['on'] === false );

// A value that the form would not take today, as an older version or a hand left it: a row that does not change it is not refused for it
\Nino\Elements::save( $appData, 'probe', 'legacy', 'de_DE', [ 'title' => 'Alt' ], [ 'new' => true ] );
\Nino\Elements::updateElement( $appData, '/probe/legacy', [ 'day' => 'kein Datum' ], 'de_DE' );
ninoWarnings();
$old = transferBundle( $appData, 'probe', [ 'uri', 'title[de_DE]', 'day' ], [ [ 'legacy', 'Alt', 'kein Datum' ] ] );
check( 'a value that is stored and is no value of its field today is the same where the file has it as the export wrote it', $old['checked'] === [ 'same' ] && $old['states'] === [ 'same' ] );
$old = transferBundle( $appData, 'probe', [ 'uri', 'title[de_DE]', 'day' ], [ [ 'legacy', 'Neu', 'kein Datum' ] ] );
check( 'and the row that changes another field is saved, the value left as it is', $old['states'] === [ 'updated' ] && \Nino\Elements::read( $appData, 'probe', 'legacy' )['global']['day'] === 'kein Datum' && \Nino\Elements::read( $appData, 'probe', 'legacy' )['locales']['de_DE']['title'] === 'Neu' );
check( 'a value that is changed is read: a day that is none is refused', transferWhy( transferBundle( $appData, 'probe', [ 'uri', 'day' ], [ [ 'legacy', 'auch kein Datum' ] ] ) )[0] === 'transfer_value' );

// --- the apostrophe -------------------------------------------------------------------------------------------------------------
$riskyHead = [ 'uri', 'text', 'more[de_DE]', 'more[en_US]' ];
$exported = transferCall( $appData, 'transfer/export', [ 'type' => 'risky' ] )[1];
$viaSheet = array_map( static fn( array $row ): array => array_map( 'transferCsv', $row ), $exported['rows'] );
check( 'a text that begins like a formula or a number comes back as it was after the apostrophe of csvCell(): +49 30 1, -5, =1+1, @name and a blank before =x', transferBundle( $appData, 'risky', $riskyHead, $viaSheet )['checked'] === array_fill( 0, count( $risky ), 'same' )
	&& $viaSheet[0][1] === "'+49 30 1" && $viaSheet[2][1] === "'=1+1" && $viaSheet[5][1] === "' =x" && $viaSheet[4][1] === "'Zitat" );
$fresh = array_map( static fn( string $text ): array => [ 'uri' => 'new-'. md5( $text ), 'text' => transferCsv( $text ), 'more[de_DE]' => transferCsv( $text ) ], $risky );
transferBundle( $appData, 'risky', $riskyHead, array_map( static fn( array $named ): array => transferCells( $riskyHead, $named ), $fresh ) );
$kept = array_map( static fn( array $named ): string => (string) ( \Nino\Elements::read( $appData, 'risky', $named['uri'] )['global']['text'] ?? '#' ), $fresh );
check( 'new elements made from those cells hold the text as it was typed: the one apostrophe of csvCell() is taken off and none of the text\'s own', $kept === $risky && in_array( "'Zitat", $kept, true ) === true );
\Nino\Elements::save( $appData, 'risky', 'quoted', 'de_DE', [ 'text' => "'=kept", 'more' => 'x' ], [ 'new' => true ] );
$quoted = transferBundle( $appData, 'risky', $riskyHead, [ [ 'quoted', "'=kept", 'x', '' ] ] );
check( 'a stored text that begins with an apostrophe and a formula sign is the export\'s cell as it stands: the row is the same and the text keeps its apostrophe', $quoted['checked'] === [ 'same' ] && $quoted['states'] === [ 'same' ] && \Nino\Elements::read( $appData, 'risky', 'quoted' )['global']['text'] === "'=kept" );
check( 'only the apostrophe in front of =, +, -, @ is taken: "\'\'x", "\'x" and "x\'" stay', array_map( [ \Nino\Modules\Transfer::class, 'plain' ], [ "''=x", "'x", "x'", "'", "'=" , "  '=x" ] ) === [ "''=x", "'x", "x'", "'", '=', "  '=x" ] );

// --- a value the field does not take refuses the row, and the element is not made --------------------------------------------------
\Nino\Elements::insertElementType( $appData, '/opts', [ 'kind' => [ 'type' => 'string', 'options' => [ 'a', 'b' ] ], 'short' => [ 'type' => 'string', 'maxlength' => 5 ], 'must' => [ 'type' => 'string', 'required' => true ] ] );
$optHead = [ 'uri', 'kind', 'short', 'must' ];
$wrong = [
	[ 'probe', $head, 'count', 'abc', 'transfer_value' ], [ 'probe', $head, 'count', '1.5', 'transfer_value' ], [ 'probe', $head, 'count', '5.0', 'transfer_value' ], [ 'probe', $head, 'count', '99999999999999999999', 'transfer_value' ],
	[ 'probe', $head, 'price', '1.234,5', 'transfer_value' ], [ 'probe', $head, 'price', '1.2.3', 'transfer_value' ], [ 'probe', $head, 'price', '1e5', 'transfer_value' ],
	[ 'probe', $head, 'on', 'vielleicht', 'transfer_value' ], [ 'probe', $head, 'day', '2026-02-30', 'transfer_value' ], [ 'probe', $head, 'day', '31.02.2026', 'transfer_value' ], [ 'probe', $head, 'day', 'morgen', 'transfer_value' ],
	[ 'probe', $head, 'at', '2026-12-24', 'transfer_value' ], [ 'probe', $head, 'at', '24.12.2026 25:00', 'transfer_value' ], [ 'probe', $head, 'at', '2026-12-24 24:00', 'transfer_value' ], [ 'probe', $head, 'at', '2026-12-24 10:60', 'transfer_value' ], [ 'probe', $head, 'at', '2026-13-01 10:00', 'transfer_value' ],
	[ 'probe', $head, 'place', 'gibtsnicht', 'transfer_reference' ], [ 'probe', $head, 'spots', 'main | gibtsnicht', 'transfer_reference' ], [ 'probe', $head, 'place', 'a/b', 'transfer_value' ], [ 'probe', $head, 'place', '*', 'transfer_value' ], [ 'probe', $head, 'spots', 'main | main', 'elements_reference' ],
	[ 'opts', $optHead, 'kind', 'zzz', 'transfer_value' ], [ 'opts', $optHead, 'short', 'toolong', 'transfer_value' ],
];
foreach( $wrong as $at => [ $type, $columns, $column, $text, $code ] ) {

	$files = transferTree( $appData );
	$named = [ 'uri' => 'wrong'. $at, 'title[de_DE]' => 'Wrong', 'must' => 'yes', $column => $text ];
	$bundle = transferBundle( $appData, $type, $columns, [ transferCells( $columns, $named ) ] );
	[ $got, $field ] = transferWhy( $bundle, 0, 'check' );
	check( 'the cell "'. $text. '" of '. $type. '/'. $column. ' refuses the row with '. $code. ' at the check and at the import, and nothing is written', $bundle['checked'] === [ 'refused' ] && $bundle['states'] === [ 'refused' ] && $got === $code
		&& transferWhy( $bundle )[0] === $code && transferWhy( $bundle )[1] === $column && transferTree( $appData ) === $files );
}
$why = transferWhy( transferBundle( $appData, 'probe', $head, [ transferCells( $head, [ 'uri' => 'why', 'day' => '31.02.2026' ] ) ] ), 0, 'check' );
check( 'the refusal names the column and what it expects, in a form that is the same in both languages', $why === [ 'transfer_value', 'day', [ 'day', '2026-12-24' ] ] );
$why = transferWhy( transferBundle( $appData, 'probe', $head, [ transferCells( $head, [ 'uri' => 'why', 'title[en_US]' => 'x', 'place' => 'nowhere' ] ) ] ), 0, 'check' );
check( 'a reference to an element that is not there names the column and the target', $why === [ 'transfer_reference', 'place', [ 'place', '/places/nowhere' ] ] );
$noMust = transferBundle( $appData, 'opts', $optHead, [ transferCells( $optHead, [ 'uri' => 'must-not', 'kind' => 'a' ] ) ] );
check( 'a required field that is empty refuses a new element with the code of the Elements, at the check as at the import, and a new element that has it is made', $noMust['checked'] === [ 'refused' ] && transferWhy( $noMust, 0, 'check' ) === [ 'elements_missing_key', 'must', [ 'must' ] ] && transferWhy( $noMust ) === [ 'elements_missing_key', 'must', [ 'must' ] ]
	&& transferBundle( $appData, 'opts', $optHead, [ transferCells( $optHead, [ 'uri' => 'must', 'kind' => 'b', 'short' => 'ok', 'must' => 'here' ] ) ] )['states'] === [ 'created' ] );
check( 'an empty option is no option: it empties the field', transferBundle( $appData, 'opts', $optHead, [ transferCells( $optHead, [ 'uri' => 'must', 'kind' => '', 'must' => 'here' ] ) ] )['states'] === [ 'updated' ] && ( \Nino\Elements::read( $appData, 'opts', 'must' )['global']['kind'] ?? 'x' ) === '' );

// --- the head and the shape of a request ------------------------------------------------------------------------------------------
$files = transferTree( $appData );
foreach( [ 'transfer/check', 'transfer/apply' ] as $action ) {

	$ask = static function( array $data ) use ( &$appData, $action ): array { return transferCall( $appData, $action, $data ); };
	check( $action. ': a file without the column uri is refused with 400 transfer_columns', ( $ask( [ 'type' => 'probe', 'columns' => [ 'title[de_DE]' ], 'rows' => [] ] )[1]['code'] ?? '' ) === 'transfer_columns' );
	check( $action. ': a column twice is refused with 400 transfer_columns, even where one of them is a column that is left out', ( $ask( [ 'type' => 'probe', 'columns' => [ 'uri', 'phone', 'phone' ], 'rows' => [] ] )[1]['code'] ?? '' ) === 'transfer_columns'
		&& ( $ask( [ 'type' => 'probe', 'columns' => [ 'uri', 'pic', 'pic' ], 'rows' => [] ] )[1]['code'] ?? '' ) === 'transfer_columns' );
	check( $action. ': a type that is not there is 404 transfer_type, a type with a field that clashes with the file 400 transfer_keys', $ask( [ 'type' => 'nothing', 'columns' => [ 'uri' ], 'rows' => [] ] )[0] === 404 && ( $ask( [ 'type' => 'clash-uri', 'columns' => [ 'uri' ], 'rows' => [] ] )[1]['code'] ?? '' ) === 'transfer_keys' );
	check( $action. ': rows that are no list of cells of text are refused with 400', $ask( [ 'type' => 'probe', 'columns' => [ 'uri' ], 'rows' => 'x' ] )[0] === 400 && $ask( [ 'type' => 'probe', 'columns' => [ 'uri' ], 'rows' => [ [ 'line' => 2, 'cells' => [ [ 'a' ] ] ] ] ] )[0] === 400
		&& $ask( [ 'type' => 'probe', 'columns' => [ 'uri' ], 'rows' => [ [ 'line' => '2', 'cells' => [ 'a' ] ] ] ] )[0] === 400 && $ask( [ 'type' => 'probe', 'columns' => 'uri', 'rows' => [] ] )[0] === 400 && $ask( [] )[0] === 404 );
	check( $action. ': no rows is a request that answers no rows', ( $ask( [ 'type' => 'probe', 'columns' => [ 'uri' ], 'rows' => [] ] )[1]['rows'] ?? 'x' ) === [] );

	// Eleven rows are refused whole, and not one of them is looked at; ten are taken
	$eleven = transferRows( array_map( static fn( int $at ): array => [ 'batch-'. $at ], range( 1, 11 ) ) );
	$answer = $ask( [ 'type' => 'probe', 'columns' => [ 'uri' ], 'rows' => $eleven ] );
	check( $action. ': eleven rows in a request are refused with 400 transfer_batch and the number a request takes, and nothing is written', $answer[0] === 400 && ( $answer[1]['code'] ?? '' ) === 'transfer_batch' && ( $answer[1]['params'] ?? [] ) === [ \Nino\Modules\Transfer::BATCH ] && transferTree( $appData ) === $files );
}
$ten = transferBundle( $appData, 'probe', [ 'uri', 'title[de_DE]' ], array_map( static fn( int $at ): array => [ 'batch-'. $at, 'Batch '. $at ], range(1, 10) ) );
check( 'ten rows in a request are taken: ten new elements', $ten['checked'] === array_fill( 0, 10, 'new' ) && $ten['states'] === array_fill( 0, 10, 'created' ) && \Nino\Elements::read( $appData, 'probe', 'batch-10' )['ok'] === true );

$short = transferBundle( $appData, 'probe', [ 'uri', 'phone' ], [ [ 'short-1' ], [ 'short-2', '1', '2' ] ] );
check( 'a row with fewer or more cells than the head is refused with transfer_columns: a cut off row would empty the fields it lost', $short['checked'] === [ 'refused', 'refused' ] && $short['states'] === [ 'refused', 'refused' ] && transferWhy( $short )[0] === 'transfer_columns' && \Nino\Elements::read( $appData, 'probe', 'short-1' )['ok'] === false );

// --- the names ---------------------------------------------------------------------------------------------------------------------
$files = transferTree( $appData );
foreach( [ 'a/b', '../x', 'a b', '-x', '*', '.hidden' ] as $name ) {

	$bundle = transferBundle( $appData, 'probe', [ 'uri', 'title[de_DE]' ], [ [ $name, 'Name' ] ] );
	check( 'the name "'. $name. '" is refused with transfer_uri, at the check and at the import, and nothing is written', $bundle['checked'] === [ 'refused' ] && $bundle['states'] === [ 'refused' ] && transferWhy( $bundle )[0] === 'transfer_uri' && transferTree( $appData ) === $files );
}
check( 'a name of letters, digits, hyphens and underscores, with capitals, is a new element; blanks around it are not part of it', transferBundle( $appData, 'probe', [ 'uri', 'title[de_DE]' ], [ [ ' Mixed-Case_1 ', 'Name' ] ] )['states'] === [ 'created' ] && \Nino\Elements::read( $appData, 'probe', 'Mixed-Case_1' )['ok'] === true );
$dup = transferBundle( $appData, 'probe', [ 'uri', 'title[de_DE]' ], [ [ 'dup', 'First' ], [ 'dup', 'Second' ], [ 'other', 'Third' ] ] );
check( 'one name twice in a request: the second row is refused with transfer_duplicate and the first is the one that is saved', $dup['checked'] === [ 'new', 'refused', 'new' ] && $dup['states'] === [ 'created', 'refused', 'created' ] && transferWhy( $dup, 1 )[0] === 'transfer_duplicate'
	&& \Nino\Elements::read( $appData, 'probe', 'dup' )['locales']['de_DE']['title'] === 'First' );
check( 'an empty name is no name for a type that names its elements', transferWhy( transferBundle( $appData, 'probe', [ 'uri', 'title[de_DE]' ], [ [ '', 'Name' ] ] ) )[0] === 'transfer_uri' );

// --- the columns that are left out, and the fields that are not in the file --------------------------------------------------------
$columnsOut = [ 'uri', 'title[de_DE]', 'title[fr_FR]', 'price[de_DE]', 'title', 'nofield', 'pic', '' ];
$out = transferBundle( $appData, 'probe', $columnsOut, [ [ 'one', 'Titel', 'Titre', '9', 'Plain', 'x', 'evil.jpg', 'y' ] ] );
check( 'a column of another language, of no field, of a field that has no language and is written with one, of a field with a language and written without, of an image or with no name is left out and said so, each with its reason',
	$out['check'][1]['ignored'] === [ [ 'column' => 'title[fr_FR]', 'reason' => 'locale' ], [ 'column' => 'price[de_DE]', 'reason' => 'field' ], [ 'column' => 'title', 'reason' => 'field' ], [ 'column' => 'nofield', 'reason' => 'field' ], [ 'column' => 'pic', 'reason' => 'image' ], [ 'column' => '', 'reason' => 'field' ] ]
	&& $out['apply'][1]['ignored'] === $out['check'][1]['ignored'] );
check( 'and none of them changes anything: the row is the same, the price and the image are as they were', $out['checked'] === [ 'same' ] && $out['states'] === [ 'same' ] && \Nino\Elements::read( $appData, 'probe', 'one' )['global']['price'] === 1.5 && \Nino\Elements::read( $appData, 'probe', 'one' )['global']['pic'] === 'photo.jpg' );

// --- an empty cell empties the field, a column that is missing leaves its field alone ---------------------------------------------
\Nino\Elements::save( $appData, 'probe', 'clear', 'de_DE', [ 'title' => 'T', 'phone' => '+1', 'count' => 3, 'tags' => [ 'a' ], 'place' => '/places/main', 'spots' => [ '/places/main' ], 'price' => 2.5, 'day' => '2026-01-02' ], [ 'new' => true ] );
\Nino\Elements::save( $appData, 'probe', 'clear', 'en_US', [ 'title' => 'E', 'teaser' => 'kept' ] );
$cleared = transferBundle( $appData, 'probe', [ 'uri', 'phone', 'count', 'tags', 'place', 'spots', 'day', 'teaser[en_US]' ], [ [ 'clear', '', '', '', '', '', '', '' ] ] );
$read = \Nino\Elements::read( $appData, 'probe', 'clear' );
check( 'an empty cell empties the field, of every kind, and the check shows what it was', $cleared['checked'] === [ 'changed' ] && $cleared['states'] === [ 'updated' ] && ( $read['global']['phone'] ?? 'x' ) === '' && $read['global']['count'] === null && ( $read['global']['tags'] ?? 'x' ) === []
	&& ( $read['global']['place'] ?? 'x' ) === '' && ( $read['global']['spots'] ?? 'x' ) === [] && ( $read['global']['day'] ?? 'x' ) === '' && ( $read['locales']['en_US']['teaser'] ?? 'x' ) === ''
	&& array_column( $cleared['check'][1]['rows'][0]['changes'], 'old', 'field' )['phone'] === '+1' && array_column( $cleared['check'][1]['rows'][0]['changes'], 'new', 'field' )['phone'] === '' );
check( 'a column that is missing leaves its field alone: the title of both languages and the price are as they were', ( $read['locales']['de_DE']['title'] ?? '' ) === 'T' && ( $read['locales']['en_US']['title'] ?? '' ) === 'E' && ( $read['global']['price'] ?? 0 ) === 2.5 );
check( 'the same file a second time is the same in every row', transferBundle( $appData, 'probe', [ 'uri', 'phone', 'count', 'tags', 'place', 'spots', 'day', 'teaser[en_US]' ], [ [ 'clear', '', '', '', '', '', '', '' ] ] )['states'] === [ 'same' ] );

// --- nothing in a file deletes an element ------------------------------------------------------------------------------------------
$names = static fn(): array => array_column( \Nino\Elements::readList( $appData, 'probe' )['elements'], 'uri' );
$listed = $names();
transferBundle( $appData, 'probe', [ 'uri', 'title[de_DE]' ], [ [ 'two', 'Zwei' ] ] );
check( 'a file with one element of a type that has many deletes none: the elements of the type are the ones it had, and those the file does not name are as they were', $names() === $listed
	&& \Nino\Elements::read( $appData, 'probe', 'one' )['locales']['de_DE']['title'] === 'Titel' && \Nino\Elements::read( $appData, 'probe', 'two' )['locales']['de_DE']['title'] === 'Zwei' );

// --- a field of a language and a field of none, changed together: one element, two saves, and no 409 ------------------------------
$both = transferBundle( $appData, 'probe', [ 'uri', 'phone', 'title[de_DE]', 'title[en_US]', 'teaser[de_DE]' ], [ [ 'one', '+49 1', 'Deutsch', 'English', 'Teaser' ] ] );
$read = \Nino\Elements::read( $appData, 'probe', 'one' );
check( 'a field without a language and the fields of two languages are saved by one row: both languages, the field of none once, no 409', $both['states'] === [ 'updated' ] && $both['rows'][0]['saved'] === [ 'de_DE', 'en_US' ] && $read['global']['phone'] === '+49 1'
	&& $read['locales']['de_DE']['title'] === 'Deutsch' && $read['locales']['en_US']['title'] === 'English' && $read['locales']['de_DE']['teaser'] === 'Teaser' );
check( 'the check lists each change with its field, its language and the cells it is from and to; the stored values of the fields that change are the values to hold the element against', ( static function() use ( $both ): bool {
	$changes = $both['check'][1]['rows'][0]['changes'];
	$was = json_decode( (string) json_encode( $both['check'][1]['rows'][0]['was'] ), true );
	return $changes === [
		[ 'field' => 'phone', 'locale' => '', 'old' => '+49 30 1', 'new' => '+49 1' ], [ 'field' => 'title', 'locale' => 'de_DE', 'old' => 'Titel', 'new' => 'Deutsch' ],
		[ 'field' => 'title', 'locale' => 'en_US', 'old' => 'Title', 'new' => 'English' ], [ 'field' => 'teaser', 'locale' => 'de_DE', 'old' => 'Nur deutsch', 'new' => 'Teaser' ],
	] && $was === [ 'global' => [ 'phone' => '+49 30 1' ], 'locales' => [ 'de_DE' => [ 'title' => 'Titel', 'teaser' => 'Nur deutsch' ], 'en_US' => [ 'title' => 'Title' ] ] ];
} )() );
check( 'the same file sent a second time changes nothing: every row is the same', transferBundle( $appData, 'probe', [ 'uri', 'phone', 'title[de_DE]', 'title[en_US]', 'teaser[de_DE]' ], [ [ 'one', '+49 1', 'Deutsch', 'English', 'Teaser' ] ] )['states'] === [ 'same' ] );
// A language the element did not have is added by a save of that language alone
$added = transferBundle( $appData, 'probe', [ 'uri', 'title[de_DE]', 'title[en_US]' ], [ [ 'dup', 'First', 'Added' ] ] );
check( 'a language the element had not is added: the other language is as it was', $added['states'] === [ 'updated' ] && \Nino\Elements::read( $appData, 'probe', 'dup' )['locales']['en_US']['title'] === 'Added' && \Nino\Elements::read( $appData, 'probe', 'dup' )['locales']['de_DE']['title'] === 'First' );

// --- required fields: a yes or no that says no is there, a number that is empty is not -----------------------------------------------------
\Nino\Elements::insertElementType( $appData, '/reqs', [ 'flag' => [ 'type' => 'boolean', 'required' => true ], 'size' => [ 'type' => 'integer', 'required' => true ], 'label' => [ 'type' => 'string', 'required' => true ] ] );
$reqHead = [ 'uri', 'flag', 'size', 'label' ];
$reqs = transferBundle( $appData, 'reqs', $reqHead, [ [ 'no', 'nein', '0', 'x' ], [ 'nosize', 'ja', '', 'x' ], [ 'nolabel', 'ja', '3', '' ] ] );
check( 'a new element needs its required fields: a yes or no that says no and a zero are there, an empty number and an empty text are not', $reqs['checked'] === [ 'new', 'refused', 'refused' ] && $reqs['states'] === [ 'created', 'refused', 'refused' ] && transferWhy( $reqs, 1, 'check' )[0] === 'elements_missing_key' && transferWhy( $reqs, 1 ) === [ 'elements_missing_key', 'size', [ 'size' ] ] && transferWhy( $reqs, 2 ) === [ 'elements_missing_key', 'label', [ 'label' ] ]
	&& \Nino\Elements::read( $appData, 'reqs', 'no' )['global']['flag'] === false && \Nino\Elements::read( $appData, 'reqs', 'no' )['global']['size'] === 0 );
check( 'a file without the column of a required field cannot make a new element', transferWhy( transferBundle( $appData, 'reqs', [ 'uri', 'size', 'label' ], [ [ 'noflag', '1', 'x' ] ] ) ) === [ 'elements_missing_key', 'flag', [ 'flag' ] ] );
$empty = transferBundle( $appData, 'reqs', $reqHead, [ [ 'no', 'nein', '0', '' ] ] );
check( 'a required field that the file empties refuses the row of an element that is there, and the element keeps its text', $empty['checked'] === [ 'refused' ] && transferWhy( $empty ) === [ 'elements_missing_key', 'label', [ 'label' ] ] && \Nino\Elements::read( $appData, 'reqs', 'no' )['global']['label'] === 'x' );

// --- the rights ------------------------------------------------------------------------------------------------------------------------
$as = static function( string $mail ) use ( &$appData ): bool { \Nino\Auth::logoutUser( $appData ); return \Nino\Auth::loginUser( $appData, $mail, 'correct horse battery staple' ) !== false; };
$probe = [ \Nino\Modules\Transfer\Admin::MANAGE_PERM, '/_admin/elements/manage' ];
ninoUser( $appData, 'narrow@example.org', array_merge( $probe, [ '/_admin/elements/probe/update/phone', '/_admin/elements/probe/update/title' ] ) );
$narrow = [ 'uri', 'phone', 'price', 'title[en_US]' ];
$denied = transferBundle( $appData, 'probe', $narrow, [ [ 'two', '', '99', 'Only English' ] ] );
check( 'an account that may not change a field gets the row refused with elements_fields_not_allowed and the field, at the check and at the import, and the field is as it was', $denied['checked'] === [ 'refused' ] && $denied['states'] === [ 'refused' ]
	&& transferWhy( $denied, 0, 'check' ) === [ 'elements_fields_not_allowed', 'price', [ 'price' ] ] && transferWhy( $denied ) === [ 'elements_fields_not_allowed', 'price', [ 'price' ] ] && ( \Nino\Elements::read( $appData, 'probe', 'two' )['global']['price'] ?? null ) === null );
$denied = transferBundle( $appData, 'probe', $narrow, [ [ 'two', '+7', '99', 'Changed' ] ] );
check( 'and the fields it may change are not saved with it: the row is refused whole', $denied['states'] === [ 'refused' ] && ( \Nino\Elements::read( $appData, 'probe', 'two' )['global']['phone'] ?? '' ) === '' && \Nino\Elements::read( $appData, 'probe', 'two' )['locales']['en_US']['title'] === 'Only English' );
$allowed = transferBundle( $appData, 'probe', $narrow, [ [ 'one', '+7', '1.5', 'By narrow' ] ] );
check( 'a field it may not change that the file leaves as it is does not matter: the row is saved with the fields it may change', $allowed['checked'] === [ 'changed' ] && $allowed['states'] === [ 'updated' ] && \Nino\Elements::read( $appData, 'probe', 'one' )['global']['phone'] === '+7' && \Nino\Elements::read( $appData, 'probe', 'one' )['locales']['en_US']['title'] === 'By narrow' );
$sameValue = transferBundle( $appData, 'probe', [ 'uri', 'phone', 'price' ], [ [ 'one', '+8', '1,5' ] ] );
check( 'a field that the file writes in another form and that has the stored value is no change and needs no right: the row is saved with the field it may change', $sameValue['checked'] === [ 'changed' ] && $sameValue['states'] === [ 'updated' ] && \Nino\Elements::read( $appData, 'probe', 'one' )['global']['phone'] === '+8' && \Nino\Elements::read( $appData, 'probe', 'one' )['global']['price'] === 1.5 );
$denied = transferBundle( $appData, 'probe', [ 'uri', 'title[de_DE]' ], [ [ 'by-narrow', 'New' ] ] );
check( 'an account that may not add elements of the type gets a new row refused with elements_insert_not_allowed, and nothing is made', $denied['checked'] === [ 'refused' ] && $denied['states'] === [ 'refused' ] && transferWhy( $denied )[0] === 'elements_insert_not_allowed' && \Nino\Elements::read( $appData, 'probe', 'by-narrow' )['ok'] === false );
ninoUser( $appData, 'insert@example.org', array_merge( $probe, [ '/_admin/elements/probe/insert', '/_admin/elements/probe/update/title' ] ) );
check( 'an account that may add elements and change the title makes a new element with a title, and not one with a phone', transferBundle( $appData, 'probe', [ 'uri', 'title[de_DE]' ], [ [ 'by-insert', 'New' ] ] )['states'] === [ 'created' ]
	&& transferWhy( transferBundle( $appData, 'probe', [ 'uri', 'title[de_DE]', 'phone' ], [ [ 'by-insert-2', 'New', '+1' ] ] ) ) === [ 'elements_fields_not_allowed', 'phone', [ 'phone' ] ] && \Nino\Elements::read( $appData, 'probe', 'by-insert-2' )['ok'] === false );
ninoUser( $appData, 'label@example.org', array_merge( $probe, [ '/_admin/elements/reqs/update/label' ] ) );
$sameFlag = transferBundle( $appData, 'reqs', $reqHead, [ [ 'no', 'nein', '0', 'y' ] ] );
check( 'a required yes or no that the file writes in another form and that says what is stored is no change of an element that is there: it is not sent, and needs no right', $sameFlag['checked'] === [ 'changed' ] && $sameFlag['states'] === [ 'updated' ] && \Nino\Elements::read( $appData, 'reqs', 'no' )['global']['label'] === 'y' );
// The other types of the project are not those of the account
check( 'a type the account has no right in is refused the same way', transferWhy( transferBundle( $appData, 'opts', $optHead, [ transferCells( $optHead, [ 'uri' => 'by-insert', 'kind' => 'a', 'must' => 'x' ] ) ] ) )[0] === 'elements_insert_not_allowed' );

// What the list of the types offers: an import only where the account may add an element or change a field of the type - never for a field of an image, and never for a type whose field keys the file cannot carry
$importable = static function() use ( &$appData ): array {
	$types = transferCall( $appData, 'transfer/types' )[1]['types'];
	return array_column( $types, 'importable', 'type' );
};
$as( 'insert@example.org' );
$listed = $importable();
check( 'the list says for every type whether an import into it can do anything: a boolean for each, and none for a type whose field keys clash with the columns', count( array_filter( $listed, 'is_bool' ) ) === count( $listed ) && $listed['clash-uri'] === false && $listed['clash-digits'] === false );
check( 'an account that may add elements of a type, and change one field of it, may import into that type and into no other', $listed['probe'] === true && $listed['places'] === false && $listed['reqs'] === false && $listed['risky'] === false );
$as( 'narrow@example.org' );
$listed = $importable();
check( 'an account that may change fields of a type and not add elements may import into it', $listed['probe'] === true && $listed['places'] === false );
ninoUser( $appData, 'adder@example.org', array_merge( $probe, [ '/_admin/elements/probe/insert' ] ) );
check( 'an account that may add elements of a type and change no field of it may import into it: the new rows are what it can do', $importable()['probe'] === true && $importable()['places'] === false );
ninoUser( $appData, 'reads@example.org', array_merge( $probe, [ '/_admin/elements/places/update/title' ] ) );
$listed = $importable();
check( 'an account that holds the right of the panel and no right in a type has no import offered for that type, and has it for the type it holds a right in', $listed['probe'] === false && $listed['places'] === true && $listed['reqs'] === false );
ninoUser( $appData, 'picture@example.org', array_merge( $probe, [ '/_admin/elements/probe/update/pic' ] ) );
check( 'a right in the field of an image alone is no reason to import: the file never carries an image', $importable()['probe'] === false );
ninoUser( $appData, 'picture-and-title@example.org', array_merge( $probe, [ '/_admin/elements/probe/update/pic', '/_admin/elements/probe/update/count' ] ) );
check( 'with the right in another field as well it is', $importable()['probe'] === true );
$as( 'both@example.org' );
$listed = $importable();
check( 'an account with no narrower right than the panel\'s may import into every type that the file can carry', $listed['probe'] === true && $listed['places'] === true && $listed['reqs'] === true && $listed['empty'] === true && $listed['clash-uri'] === false );

// The doors, with a request that would change an element
$files = transferTree( $appData );
$imports = count( transferLog( $appData, 'Import of element type' ) );
foreach( [ 'nobody@example.org' => [], 'elements@example.org' => [ '/_admin/elements/manage' ], 'transfer@example.org' => [ \Nino\Modules\Transfer\Admin::MANAGE_PERM ] ] as $mail => $perms ) {

	$as( $mail );
	$body = [ 'type' => 'probe', 'columns' => [ 'uri', 'title[de_DE]' ], 'rows' => [ [ 'line' => 2, 'cells' => [ 'one', 'By '. $mail ], 'was' => [ 'global' => new \stdClass(), 'locales' => [ 'de_DE' => [ 'title' => 'Deutsch' ] ] ] ] ] ];
	check( 'an account with '. ( $perms === [] ? 'neither right' : ( $perms === [ '/_admin/elements/manage' ] ? 'the right of the panel Elements alone' : 'its own right alone' ) ). ' is refused with 403 for the check and for the import, and no element changes',
		transferCall( $appData, 'transfer/check', $body )[0] === 403 && transferCall( $appData, 'transfer/apply', $body )[0] === 403 && transferTree( $appData ) === $files );
}
$as( 'both@example.org' );
check( 'a refused import writes no line into the log', $imports > 0 && count( transferLog( $appData, 'Import of element type' ) ) === $imports );

// --- a stamp that holds an element back -------------------------------------------------------------------------------------------
\Nino\Elements::save( $appData, 'probe', 'stamp', 'de_DE', [ 'title' => 'Alpha', 'phone' => '1', 'count' => 1 ], [ 'new' => true ] );
\Nino\Elements::save( $appData, 'probe', 'stamp', 'en_US', [ 'title' => 'Beta' ] );
$stampHead = [ 'uri', 'title[de_DE]', 'phone', 'count' ];
$late = transferBundle( $appData, 'probe', $stampHead, [ [ 'stamp', 'Gamma', '2', '3' ] ], static function() use ( &$appData ): void { \Nino\Elements::save( $appData, 'probe', 'stamp', 'de_DE', [ 'title' => 'Someone else' ] ); } );
$read = \Nino\Elements::read( $appData, 'probe', 'stamp' );
check( 'an element that somebody changed between the check and the import is not overwritten: the row says changed_since with the field, and none of its fields is written, those that nobody touched too', $late['checked'] === [ 'changed' ] && $late['states'] === [ 'changed_since' ]
	&& transferWhy( $late ) === [ 'elements_changed', 'title', [ 'title' ] ] && $read['locales']['de_DE']['title'] === 'Someone else' && $read['global']['phone'] === '1' && $read['global']['count'] === 1 );
$late = transferBundle( $appData, 'probe', $stampHead, [ [ 'stamp', 'Gamma', '2', '3' ] ], static function() use ( &$appData ): void { \Nino\Elements::save( $appData, 'probe', 'stamp', 'de_DE', [ 'phone' => '1000' ] ); } );
check( 'a field of none changed in between holds the row back as well', $late['states'] === [ 'changed_since' ] && \Nino\Elements::read( $appData, 'probe', 'stamp' )['global']['phone'] === '1000' && \Nino\Elements::read( $appData, 'probe', 'stamp' )['locales']['de_DE']['title'] === 'Someone else' );
$late = transferBundle( $appData, 'probe', $stampHead, [ [ 'stamp', 'Gamma', '2000', '1' ] ], static function() use ( &$appData ): void { \Nino\Elements::save( $appData, 'probe', 'stamp', 'de_DE', [ 'phone' => '2000' ] ); } );
check( 'a field that somebody changed to what the file says is no change of the row: the import holds the other fields against what they were and saves them', $late['checked'] === [ 'changed' ] && $late['states'] === [ 'updated' ] && \Nino\Elements::read( $appData, 'probe', 'stamp' )['locales']['de_DE']['title'] === 'Gamma' && \Nino\Elements::read( $appData, 'probe', 'stamp' )['global']['phone'] === '2000' );
$mix = transferBundle( $appData, 'probe', [ 'uri', 'title[de_DE]' ], [ [ 'dup', 'Changed in between' ], [ 'stamp', 'Delta' ] ], static function() use ( &$appData ): void { \Nino\Elements::save( $appData, 'probe', 'dup', 'de_DE', [ 'title' => 'Taken' ] ); } );
check( 'a row held back does not hold the other rows of its bundle back', $mix['states'] === [ 'changed_since', 'updated' ] && \Nino\Elements::read( $appData, 'probe', 'stamp' )['locales']['de_DE']['title'] === 'Delta' && \Nino\Elements::read( $appData, 'probe', 'dup' )['locales']['de_DE']['title'] === 'Taken' );
// Two languages: the second language held back after the first was saved
$half = transferBundle( $appData, 'probe', [ 'uri', 'title[de_DE]', 'title[en_US]' ], [ [ 'stamp', 'Epsilon', 'Zeta' ] ], static function() use ( &$appData ): void { \Nino\Elements::save( $appData, 'probe', 'stamp', 'en_US', [ 'title' => 'Elsewhere' ] ); } );
$read = \Nino\Elements::read( $appData, 'probe', 'stamp' );
check( 'where the second language is held back after the first was saved the row says partial: the language that is saved, and the language and the field that are not', $half['states'] === [ 'partial' ] && $half['rows'][0]['saved'] === [ 'de_DE' ]
	&& $half['rows'][0]['errors'][0]['code'] === 'elements_changed' && $half['rows'][0]['errors'][0]['locale'] === 'en_US' && $half['rows'][0]['errors'][0]['field'] === 'title' && $read['locales']['de_DE']['title'] === 'Epsilon' && $read['locales']['en_US']['title'] === 'Elsewhere' );

// An element that is gone since the check is not made anew by the import: the row says changed_since and nothing is written
\Nino\Elements::save( $appData, 'probe', 'gone', 'de_DE', [ 'title' => 'Gone', 'phone' => 'x1' ], [ 'new' => true ] );
$gone = transferBundle( $appData, 'probe', [ 'uri', 'phone' ], [ [ 'gone', 'x2' ] ], static function() use ( &$appData ): void { \Nino\Elements::remove( $appData, 'probe', 'gone' ); } );
check( 'an element that was deleted between the check and the import is not made anew: changed_since with elements_unknown, and it stays deleted', $gone['checked'] === [ 'changed' ] && $gone['states'] === [ 'changed_since' ] && transferWhy( $gone )[0] === 'elements_unknown' && \Nino\Elements::read( $appData, 'probe', 'gone' )['ok'] === false );
\Nino\Elements::save( $appData, 'probe', 'gone-lang', 'de_DE', [ 'title' => 'Gone', 'phone' => 'x1' ], [ 'new' => true ] );
$goneLang = transferBundle( $appData, 'probe', [ 'uri', 'title[de_DE]' ], [ [ 'gone-lang', 'Gone 2' ] ], static function() use ( &$appData ): void { \Nino\Elements::remove( $appData, 'probe', 'gone-lang' ); } );
check( 'an element deleted between the check and the import whose row changes a field of a language only is not made anew either', $goneLang['checked'] === [ 'changed' ] && $goneLang['states'] === [ 'changed_since' ] && \Nino\Elements::read( $appData, 'probe', 'gone-lang' )['ok'] === false );

// A field of none that changes needs its value in the stamp, as a field of a language does
\Nino\Elements::save( $appData, 'probe', 'held', 'de_DE', [ 'title' => 'Old', 'phone' => 'p1' ], [ 'new' => true ] );
$held = transferCall( $appData, 'transfer/apply', [ 'type' => 'probe', 'columns' => [ 'uri', 'title[de_DE]', 'phone' ], 'rows' => [ [ 'line' => 2, 'cells' => [ 'held', 'New', 'p2' ], 'was' => [ 'global' => new \stdClass(), 'locales' => [ 'de_DE' => [ 'title' => 'Old' ] ] ] ] ] ] );
check( 'a field of none that changes and has no value in the stamp refuses the row with transfer_stamp, and the field of a language that has one is not written either', $held[1]['rows'][0]['state'] === 'refused' && $held[1]['rows'][0]['errors'][0]['code'] === 'transfer_stamp'
	&& \Nino\Elements::read( $appData, 'probe', 'held' )['global']['phone'] === 'p1' && \Nino\Elements::read( $appData, 'probe', 'held' )['locales']['de_DE']['title'] === 'Old' );

// Lines: a stored text with CRLF comes back from a file that has LF (csvCell() writes LF) and is the same
\Nino\Elements::save( $appData, 'probe', 'lines', 'de_DE', [ 'title' => 'Lines', 'teaser' => "a\r\nb" ], [ 'new' => true ] );
$lines = transferBundle( $appData, 'probe', [ 'uri', 'teaser[de_DE]' ], [ [ 'lines', "a\nb" ] ] );
check( 'a stored text with CRLF is the same where the file has it with LF', $lines['checked'] === [ 'same' ] && $lines['states'] === [ 'same' ] && \Nino\Elements::read( $appData, 'probe', 'lines' )['locales']['de_DE']['teaser'] === "a\r\nb" );

// A field of none changed on an element that only one language holds is saved in that language: no empty entry of the other
\Nino\Elements::save( $appData, 'probe', 'only-en', 'en_US', [ 'title' => 'Only English' ], [ 'new' => true ] );
$writtenIn = [];
\Nino\Callbacks::registerCallback( $appData, '/nino/elements/probe/update', static function( array &$appData, mixed &$data ) use ( &$writtenIn ): mixed { $writtenIn[] = (string) ( \Nino\Elements::writing( $appData )['locale'] ?? '' ); return $data; } );
$onlyEn = transferBundle( $appData, 'probe', [ 'uri', 'phone' ], [ [ 'only-en', '+5' ] ] );
$appData['./nino/callbacks']['/nino/elements/probe/update'] = [];
check( 'a field of none changed on an element of one language is saved in that language: the write is for the language that holds the element, none other', $onlyEn['states'] === [ 'updated' ] && $writtenIn === [ 'en_US' ] && \Nino\Elements::read( $appData, 'probe', 'only-en' )['global']['phone'] === '+5' && array_keys( \Nino\Elements::read( $appData, 'probe', 'only-en' )['raw'] ) === [ '*', 'en_US' ] );

// The import without the check
$files = transferTree( $appData );
$sent = static function( mixed $was ) use ( &$appData, $stampHead ): array { return transferCall( $appData, 'transfer/apply', [ 'type' => 'probe', 'columns' => $stampHead, 'rows' => [ [ 'line' => 2, 'cells' => [ 'stamp', 'Eta', '', '' ] ] + ( $was === null ? [] : [ 'was' => $was ] ) ] ] ); };
foreach( [ 'no was' => null, 'a text' => 'x', 'a list' => [ 'a' ], 'no locales' => [ 'global' => new \stdClass() ], 'the title of the wrong language' => [ 'global' => [ 'phone' => '5', 'count' => 1 ], 'locales' => [ 'en_US' => [ 'title' => 'Epsilon' ] ] ], 'a field that does not change' => [ 'global' => [ 'count' => 1 ], 'locales' => [ 'de_DE' => [ 'price' => 1 ] ] ] ] as $what => $was ) {

	$answer = $sent( $was );
	check( 'an import without the values of the check ('. $what. ') refuses the row with transfer_stamp and writes nothing', $answer[0] === 200 && $answer[1]['rows'][0]['state'] === 'refused' && $answer[1]['rows'][0]['errors'][0]['code'] === 'transfer_stamp' && transferTree( $appData ) === $files );
}
$answer = $sent( [ 'global' => [ 'phone' => 'invented', 'count' => 1 ], 'locales' => [ 'de_DE' => [ 'title' => 'Epsilon' ] ] ] );
check( 'a value of the browser\'s own making holds the element back as a stale one does: the element is not overwritten', $answer[1]['rows'][0]['state'] === 'changed_since' && $answer[1]['rows'][0]['errors'][0]['code'] === 'elements_changed' && transferTree( $appData ) === $files );
$read = \Nino\Elements::read( $appData, 'probe', 'stamp' );
$answer = $sent( [ 'global' => [ 'phone' => $read['global']['phone'], 'count' => 1, 'title' => 'ignored', 'price' => 5, 'nothing' => 1 ], 'locales' => [ 'de_DE' => [ 'title' => 'Epsilon', 'teaser' => 'ignored' ], 'fr_FR' => [ 'title' => 'x' ] ] ] );
$read = \Nino\Elements::read( $appData, 'probe', 'stamp' );
check( 'a value for a field the file does not change is not read: only the fields that change are held against the element, and nothing else is written', $answer[1]['rows'][0]['state'] === 'updated' && $read['locales']['de_DE']['title'] === 'Eta' && ( $read['global']['phone'] ?? '' ) === '' && ( $read['global']['price'] ?? null ) === null && $read['locales']['en_US']['title'] === 'Elsewhere' );
$answer = $sent( null );
check( 'the rows that need no stamp need none: a row that is the same, and a new element', $sent( null )[1]['rows'][0]['state'] === 'same'
	&& transferCall( $appData, 'transfer/apply', [ 'type' => 'probe', 'columns' => [ 'uri', 'title[de_DE]' ], 'rows' => [ [ 'line' => 2, 'cells' => [ 'no-stamp', 'Without' ] ] ] ] )[1]['rows'][0]['state'] === 'created' );
check( 'a file sent to the import a second time is the same in every row', transferBundle( $appData, 'probe', [ 'uri', 'title[de_DE]', 'phone' ], [ [ 'stamp', 'Theta', '+11' ], [ 'no-stamp', 'Without', '' ] ] )['states'] === [ 'updated', 'same' ]
	&& transferBundle( $appData, 'probe', [ 'uri', 'title[de_DE]', 'phone' ], [ [ 'stamp', 'Theta', '+11' ], [ 'no-stamp', 'Without', '' ] ] )['states'] === [ 'same', 'same' ] );

// --- a type that numbers its elements --------------------------------------------------------------------------------------------------
\Nino\Elements::insertElementType( $appData, '/nums', [ 'title' => [ 'type' => 'string', 'locale' => true, 'required' => true ], 'n' => [ 'type' => 'integer' ] ], true );
$numHead = [ 'uri', 'title[de_DE]', 'title[en_US]', 'n' ];
$nums = transferBundle( $appData, 'nums', $numHead, [ [ '', 'Eins', 'One', '1' ], [ '', 'Zwei', '', '2' ] ] );
check( 'a type with numbers gives a row without a name the next number, and every language of the element is saved under it', $nums['checked'] === [ 'new', 'new' ] && $nums['states'] === [ 'created', 'created' ] && array_column( $nums['rows'], 'uri' ) === [ '00001', '00002' ]
	&& \Nino\Elements::read( $appData, 'nums', '00001' )['locales']['en_US']['title'] === 'One' && \Nino\Elements::read( $appData, 'nums', '00001' )['locales']['de_DE']['title'] === 'Eins' && $nums['rows'][0]['saved'] === [ 'de_DE', 'en_US' ] && $nums['rows'][1]['saved'] === [ 'de_DE' ] );
$exp = transferCall( $appData, 'transfer/export', [ 'type' => 'nums' ] )[1];
check( 'a file of that type exported and handed back is the same in every row', transferBundle( $appData, 'nums', $exp['columns'], $exp['rows'] )['states'] === [ 'same', 'same' ] );
$files = transferTree( $appData );
$unknown = transferBundle( $appData, 'nums', $numHead, [ [ '00099', 'x', '', '' ], [ 'my-name', 'x', '', '' ], [ '42', 'x', '', '' ] ] );
check( 'a name that no element has is refused where the type numbers: the number is given by the type, whatever the file says (a number, a name, a number a spreadsheet made of "00042")', $unknown['checked'] === [ 'refused', 'refused', 'refused' ] && $unknown['states'] === [ 'refused', 'refused', 'refused' ] && transferWhy( $unknown )[0] === 'transfer_uri' && transferTree( $appData ) === $files );
$change = transferBundle( $appData, 'nums', $numHead, [ [ '00002', 'Zwei, geändert', 'Two', '' ] ] );
check( 'a number that an element has is a change of that element, a new language included', $change['states'] === [ 'updated' ] && \Nino\Elements::read( $appData, 'nums', '00002' )['locales']['en_US']['title'] === 'Two' && \Nino\Elements::read( $appData, 'nums', '00002' )['global']['n'] === null );
// The bundle with a new row that has no name, sent twice: the row has nothing the file could know it by, and is made a second time
$bundle = [ [ '', 'Drei', '', '3' ] ];
transferBundle( $appData, 'nums', $numHead, $bundle );
$second = transferBundle( $appData, 'nums', $numHead, $bundle );
check( 'a new row without a name in a type with numbers is made a second time by a second import of the same bundle: the file cannot tell which element it made (the manual says so)', $second['states'] === [ 'created' ] && $second['rows'][0]['uri'] === '00004' && count( \Nino\Elements::readList( $appData, 'nums' )['elements'] ) === 4 );
check( 'the title is required in the first language of a new element that a type with numbers makes: a row with the title of the second language alone is made in that language', transferBundle( $appData, 'nums', $numHead, [ [ '', '', 'Only English', '' ] ] )['states'] === [ 'created' ]
	&& \Nino\Elements::read( $appData, 'nums', '00005' )['locales']['en_US']['title'] === 'Only English' );
$noTitle = transferBundle( $appData, 'nums', $numHead, [ [ '', '', '', '5' ] ] );
check( 'a new element of a type with numbers without the required title in any language is refused at the check as at the import', $noTitle['checked'] === [ 'refused' ] && transferWhy( $noTitle, 0, 'check' )[0] === 'elements_missing_key' && transferWhy( $noTitle )[0] === 'elements_missing_key' );

// === types of other features, and Search ==============================================================================================
// A project with some features of the catalogue switched on, the modules started as a request starts them, and an account with both doors
function transferWorld( string $name, array $features, string $root ): array {

	$world = ninoSandbox( $name );
	$world['./nino/filesystem/path'] = $root;

	foreach( array_merge( [ 'basis' ], $features, [ 'transfer' ] ) as $key )
		\Nino\Features::activate( $world, $key );

	$world['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $world, '/config.php', [] )['/nino/modules'] ?? [] );
	\Nino\Html::init( $world );
	\Nino\Features::registerComponents( $world );
	\Nino\Modules::callModules( $world, 'init' );
	\Nino\Features::registerParts( $world );
	ninoUser( $world, 'both@example.org', [ \Nino\Modules\Transfer\Admin::MANAGE_PERM, '/_admin/elements/manage' ] );
	ninoWarnings();

	return $world;
}

// --- Search finds what an import made ------------------------------------------------------------------------------------------------
$world = transferWorld( 'transfer-search', [ 'search' ], $root );
$world['/nino/elements/index'] = [ 'articles' => [ 0 => 'title', 1 => 'summary' ] ];
\Nino\Elements::insertElementType( $world, '/articles', [ 'title' => [ 'type' => 'string', 'locale' => true ], 'summary' => [ 'type' => 'string', 'locale' => true ] ] );
\Nino\Elements::insertElement( $world, '/articles/old', [ 'title' => 'Old news', 'summary' => 'Nothing' ], 'de_DE' );
\Nino\Modules\Search::createIndexes( $world );
$found = static function( string $word ) use ( &$world ): array {
	\Nino\Modules\Search::forget( $world );
	return array_column( \Nino\Modules\Search::getElements( $world, 'articles', $word ), '.uri' );
};
check( 'the search does not know the word before the import', $found( 'Zebrafink' ) === [] );
$searched = transferBundle( $world, 'articles', [ 'uri', 'title[de_DE]', 'title[en_US]', 'summary[de_DE]' ], [ [ 'bird', 'Zebrafink', 'Zebrafinch', 'Ein kleiner Vogel' ] ] );
check( 'the import saves through the Elements, so that Search finds the new element at once', $searched['states'] === [ 'created' ] && $found( 'Zebrafink' ) === [ '/articles/bird' ] );
$changed = transferBundle( $world, 'articles', [ 'uri', 'title[de_DE]' ], [ [ 'bird', 'Goldammer' ] ] );
check( 'and the word of a change replaces the old one', $changed['states'] === [ 'updated' ] && $found( 'Goldammer' ) === [ '/articles/bird' ] && $found( 'Zebrafink' ) === [] );

// --- Posts: a date ahead, the format of the German date, a title that is too long, a draft, a missing title --------------------------------
$world = transferWorld( 'transfer-posts', [ 'seo', 'search', 'posts' ], $root );
$postHead = [ 'uri', 'title[de_DE]', 'date', 'author' ];
$ahead = date( 'Y-m-d', time() + 86400 * 400 );
$post = transferBundle( $world, 'posts', $postHead, [ [ 'later', 'Später', $ahead, 'Ada' ], [ 'german', 'Deutsch', '24.12.2030', '' ], [ 'long', str_repeat( 'x', 201 ), '2026-01-01', '' ], [ 'nodate', 'Ohne Datum', '', '' ], [ 'notitle', '', '2026-01-01', '' ] ] );
check( 'a post dated ahead is made as the form makes it, a German date is stored as the form stores it, a post without a date is made as a draft, and a title longer than the field takes and a post without its required title are refused',
	$post['checked'] === [ 'new', 'new', 'refused', 'new', 'refused' ] && $post['states'] === [ 'created', 'created', 'refused', 'created', 'refused' ] && \Nino\Elements::read( $world, 'posts', 'later' )['global']['date'] === $ahead && \Nino\Elements::read( $world, 'posts', 'german' )['global']['date'] === '2030-12-24'
	&& ( \Nino\Elements::read( $world, 'posts', 'nodate' )['global']['date'] ?? '' ) === ''
	&& transferWhy( $post, 2 ) === [ 'transfer_value', 'title', [ 'title[de_DE]', '≤ 200' ] ] && transferWhy( $post, 4 )[0] === 'elements_missing_key' && \Nino\Elements::read( $world, 'posts', 'long' )['ok'] === false && \Nino\Elements::read( $world, 'posts', 'notitle' )['ok'] === false );
$exportPosts = transferCall( $world, 'transfer/export', [ 'type' => 'posts' ] )[1];
check( 'the posts exported are handed back the same in every row', transferBundle( $world, 'posts', $exportPosts['columns'], $exportPosts['rows'] )['states'] === [ 'same', 'same', 'same' ] );

// --- Hours: the callbacks of a type refuse at the write, with their own sentence ---------------------------------------------------
$world = transferWorld( 'transfer-hours', [ 'hours' ], $root );
$hoursHead = [ 'uri', 'name[de_DE]', 'mon', 'tue' ];
$hours = transferBundle( $world, 'locations', $hoursHead, [ [ 'main', 'Hauptgeschäft', '9-18', '' ], [ 'branch', 'Filiale', '9-x', '' ] ] );
check( 'a type whose callback refuses at the write: the check says new for both, the import makes the one and refuses the other with the sentence of the callback', $hours['checked'] === [ 'new', 'new' ] && $hours['states'] === [ 'created', 'refused' ]
	&& $hours['rows'][1]['errors'][0]['code'] === 'elements_vetoed' && str_contains( (string) ( $hours['rows'][1]['errors'][0]['error'] ?? '' ), '9-x' ) === true && \Nino\Elements::read( $world, 'locations', 'branch' )['ok'] === false );
check( 'a callback that writes its own form is stored in that form: 9-18 is 09:00-18:00', \Nino\Elements::read( $world, 'locations', 'main' )['global']['mon'] === '09:00-18:00' );
check( 'the file that was imported, sent a second time, is changed in the row the callback normalised (the check compares what the file says), and the file as exported is the same', transferBundle( $world, 'locations', $hoursHead, [ [ 'main', 'Hauptgeschäft', '9-18', '' ] ] )['checked'] === [ 'changed' ]
	&& transferBundle( $world, 'locations', $hoursHead, [ [ 'main', 'Hauptgeschäft', '09:00-18:00', '' ] ] )['states'] === [ 'same' ] );

// --- a type with placeholders: Legal ----------------------------------------------------------------------------------------------------
\Nino\Elements::insertElementType( $appData, '/legal', [ 'title' => [ 'type' => 'string', 'locale' => true ], 'text' => [ 'type' => 'string', 'locale' => true, 'html' => true ] ] );
$legalText = '<strong>[[/project/company/general/name]]</strong>, #/project/company/contact/email#';
$legal = transferBundle( $appData, 'legal', [ 'uri', 'title[de_DE]', 'text[de_DE]' ], [ [ 'imprint', 'Impressum', $legalText ] ] );
check( 'a text with placeholders is saved as it is written and comes back the same', $legal['states'] === [ 'created' ] && \Nino\Elements::read( $appData, 'legal', 'imprint' )['locales']['de_DE']['text'] === $legalText
	&& transferBundle( $appData, 'legal', [ 'uri', 'title[de_DE]', 'text[de_DE]' ], [ [ 'imprint', 'Impressum', $legalText ] ] )['states'] === [ 'same' ] );

// --- the log: one line for each import, the type and the numbers, none of the content ---------------------------------------------------
$before = count( transferLog( $appData, 'Import of element type' ) );
transferBundle( $appData, 'legal', [ 'uri', 'title[de_DE]' ], [ [ 'imprint', 'Secret Imprint Title' ], [ 'second', 'Another Secret' ] ] );
$lines = transferLog( $appData, 'Import of element type' );
check( 'an import writes one line into the activity log, by the account, with the type and the numbers', count( $lines ) === $before + 1 && str_contains( (string) end( $lines ), 'both@example.org' ) === true && str_contains( (string) end( $lines ), 'legal: 1 created, 1 updated, 0 without change, 0 not saved' ) === true );
check( 'the line holds nothing the elements hold', array_filter( $lines, static fn( string $line ): bool => preg_match( '/Secret|Impressum|imprint/', $line ) === 1 ) === [] );
transferCall( $appData, 'transfer/check', [ 'type' => 'legal', 'columns' => [ 'uri' ], 'rows' => [] ] );
check( 'a check writes none', count( transferLog( $appData, 'Import of element type' ) ) === $before + 1 );


// --- two imports at one element, in two processes ----------------------------------------------------------------------------------------
// Both read the elements as they are and import a title of their own with the values the check gave: whoever saves second finds the element changed
$sandbox = ninoSandboxDir( $appData );
$racers = [];
foreach( range( 1, 6 ) as $at )
	\Nino\Elements::save( $appData, 'probe', 'race-'. $at, 'de_DE', [ 'title' => 'Start' ], [ 'new' => true ] );

foreach( [ 'A', 'B' ] as $kind ) {

	$rows = [];

	foreach( range( 1, 6 ) as $at )
		$rows[] = [ 'line' => $at + 1, 'cells' => [ 'race-'. $at, 'By '. $kind ], 'was' => [ 'global' => new \stdClass(), 'locales' => [ 'de_DE' => [ 'title' => 'Start' ] ] ] ];

	file_put_contents( $sandbox. '/race-'. $kind. '.json', json_encode( [ 'type' => 'probe', 'columns' => [ 'uri', 'title[de_DE]' ], 'rows' => $rows ] ) );
}

$signal = $sandbox. '/race';
$runs = [];
foreach( [ 'A', 'B' ] as $kind ) {

	$process = proc_open( [ PHP_BINARY, __FILE__, 'apply-worker', NINO_FEATURES_DIR, $sandbox, $signal, $kind ], [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes, null, [ 'NINO_ROOT' => $root ] + getenv() );
	$runs[$kind] = [ 'process' => $process, 'pipes' => $pipes ];
}

for( $until = microtime( true ) + 120; microtime( true ) < $until && ( is_file( $signal. '-up-A' ) === false || is_file( $signal. '-up-B' ) === false ); )
	usleep( 1000 );

touch( $signal. '-go' );
$said = [];

foreach( $runs as $kind => $run ) {
	$said[$kind] = (array) json_decode( trim( (string) stream_get_contents( $run['pipes'][1] ) ), true );
	stream_get_contents( $run['pipes'][2] );
	proc_close( $run['process'] );
}

unset( $appData['./nino/elements/cache'] );
$outcomes = [];
foreach( range( 0, 5 ) as $at ) {
	$pair = [ $said['A'][$at] ?? '?', $said['B'][$at] ?? '?' ];
	sort( $pair );
	$outcomes[] = $pair;
}
$winners = array_map( static fn( int $at ): string => (string) \Nino\Elements::read( $appData, 'probe', 'race-'. ( $at + 1 ) )['locales']['de_DE']['title'], range( 0, 5 ) );
check( 'two imports at the same elements at the same time: for each element one says updated and the other changed_since, and the title is the one of the process that says updated', $outcomes === array_fill( 0, 6, [ 'changed_since', 'updated' ] )
	&& array_filter( range( 0, 5 ), static fn( int $at ): bool => $winners[$at] !== 'By '. ( $said['A'][$at] === 'updated' ? 'A' : 'B' ) ) === [] );
check( 'and no element is made twice or lost', count( array_filter( $names(), static fn( string $uri ): bool => str_starts_with( $uri, 'race-' ) ) ) === 6 );

check( 'the check and the import raise no warning and no notice of their own, on any of the rows above', ninoWarnings() === [] );

// --- the words -------------------------------------------------------------------------------------------------------------------
$words = [ 'de_DE' => include $dir. '/text/de_DE.php', 'en_US' => include $dir. '/text/en_US.php' ];
$script = (string) file_get_contents( $dir. '/assets/admin.js' );
check( 'both languages of the panel have the same keys, and none is empty', array_keys( $words['de_DE'] ) === array_keys( $words['en_US'] ) && array_filter( $words['de_DE'] + $words['en_US'], static fn( string $text ): bool => $text === '' ) === [] );
$own = array_map( static fn( string $key ): string => trim( $key, '[]' ), array_keys( $words['en_US'] ) );
preg_match_all( "~'(/_admin/(?!common/)[a-z/_-]+)'~", $script, $read );
check( 'every word the script reads is one the panel brings in both languages, and each of them is read (the rail entry and the failed load are read by the workbench)', array_diff( array_unique( $read[1] ), $own ) === [] && array_diff( array_filter( $own, static fn( string $key ): bool => str_starts_with( $key, '/_admin/error/' ) === false ), $read[1], [ '/_admin/transfer/nav', '/_admin/transfer/error/load' ] ) === [] );
preg_match_all( "~'(transfer_[a-z_]+)'~", (string) file_get_contents( $dir. '/Admin/Admin.php' ). (string) file_get_contents( $dir. '/Transfer.php' ), $answered );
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

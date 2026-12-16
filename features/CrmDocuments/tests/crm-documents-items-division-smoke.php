<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-documents-items-division-smoke.php		The division of an item, over real requests: the field of the type of the items, the rule for its value at both doors of the type - the endpoint of the CRM (a division that no division has is refused with
 *																			400 crm_documents_item_division at the field, the empty text is none, a key that the item holds and no division has any more stays savable while the write does not change it) and \Nino\Elements::save() called
 *																			directly, as the Elements panel calls it -, the hold of a division by the items that name it (together with the documents, fail closed where the type cannot be read), the items the
 *																			editor is offered for a division (those of the division, those for every division, all of them for a draft with none; the item of a key that no division has fits only that key and none), the line of a draft that
 *																			stays where the division changes, the screen of the values that draws the field, and a project whose type is the one without the field. The keys of the divisions in this test are invented: the package
 *																			knows none.
 *
 *	Usage: php features/CrmDocuments/tests/crm-documents-items-division-smoke.php
 *	       NINO_ROOT=../nino php features/CrmDocuments/tests/crm-documents-items-division-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/portal-helpers.php';

$features = sys_get_temp_dir(). '/nino-crm-documents-items-division-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Crm', 'Pdf', 'CrmDocuments', 'CrmPortal' ] as $name )
	dpCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-documents-items-division-smoke.php names its own features directory\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

register_shutdown_function( static function() use ( $features ): void {

	foreach( (array) ( $GLOBALS['dpSandboxes'] ?? [] ) as $folder )
		dpRemove( (string) $folder );

	dpRemove( $features );
} );

use Nino\Modules\Crm\Divisions;
use Nino\Modules\CrmDocuments\Items;

/**
 *	A division made through the endpoint of the Elements, the way the screen of the values makes it
 */
function idMake( array &$web, string $key, int $order = 10 ): string {

	return dpAnswer( $web, 'elements/save', [ 'type' => 'crm-divisions', 'uri' => $key, 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Qz '. $key, 'order' => $order ] ] );
}

/**
 *	The element of a division taken away with no veto, as the Elements panel does it while the CRM is off: the items keep the key
 */
function idOrphan( array &$web, string $key ): void {

	$kept = $web['./nino/callbacks']['/nino/elements/delete/crm-divisions'] ?? null;
	unset( $web['./nino/callbacks']['/nino/elements/delete/crm-divisions'] );
	\Nino\Elements::remove( $web, 'crm-divisions', $key, [] );

	if( $kept !== null )
		$web['./nino/callbacks']['/nino/elements/delete/crm-divisions'] = $kept;

	Divisions::forget( $web );
}

/**
 *	An item saved through the endpoint of the CRM, as the screen of the values saves it; $fields beside the title and the price
 */
function idSave( array &$web, string $id, array $fields, bool $new = true ): array {

	return dpPost( $web, 'elements/save', [ 'type' => 'crm-items', 'uri' => $id, 'locale' => 'de_DE', 'isNew' => $new, 'fields' => $fields + ( $new === true ? [ 'title' => 'Qz '. $id, 'price' => 10 ] : [] ) ] );
}

/**
 *	An item saved by the Elements directly: the way the Elements panel of the workbench writes, with no hook of the CRM before it
 */
function idDirect( array &$web, string $id, array $fields, bool $new = true ): bool {

	return \Nino\Elements::save( $web, 'crm-items', $id, 'de_DE', $fields + ( $new === true ? [ 'title' => 'Qz '. $id, 'price' => 10 ] : [] ), [ 'new' => $new ] )['ok'] === true;
}

/**
 *	The division an item holds, as the type file says it; '#' for an item that is not there
 */
function idHeld( array &$web, string $id ): string {

	$element = \Nino\Elements::getElement( $web, '/crm-items/'. $id, '*' );

	return is_array( $element ) === true ? (string) ( $element['division'] ?? '' ) : '#';
}

/**
 *	The titles of the items a list offers, in its order
 */
function idTitles( array $items ): string {

	return implode( '|', array_column( $items, 'title' ) );
}

echo "The world without a division\n";

[ $project, $where ] = dpWorld( 'id-items', [ 'crm', 'pdf', 'crm-documents' ] );
$web = dpRequest( $where );
dpSignIn( $web, 'admin@example.org' );
ninoWarnings();
dpSetupSeller( $web );

$model = \Nino\Elements::getElementModel( $web, '/crm-items' );

check( 'the type of the items has the field division: a text with no choice of its own - the screen of the values makes the choice of it - and a label in both languages', ( $model['division']['type'] ?? '' ) === 'string' && isset( $model['division']['options'] ) === false
	&& ( $model['division']['label']['en_US'] ?? '' ) !== '' && ( $model['division']['label']['de_DE'] ?? '' ) !== '' );

$types = (array) ( dpBody( $web, 'elements/types' )['types'] ?? [] );
$screen = array_values( array_filter( $types, static fn( array $type ): bool => ( $type['type'] ?? '' ) === 'crm-items' ) )[0] ?? [];

check( 'the screen of the values gets the field with the type: it draws a choice of the divisions of it, by the name division', ( $screen['model']['division']['type'] ?? '' ) === 'string' );

check( 'with no division made an item is made with none, and the empty text is none', idSave( $web, 'plain', [ 'division' => '' ] )[0] === 200 && idHeld( $web, 'plain' ) === '' && idSave( $web, 'bare', [] )[0] === 200 && idHeld( $web, 'bare' ) === '' );
check( 'a key is refused where no division is made: 400 crm_documents_item_division at the field division, and nothing is stored', dpCode( idSave( $web, 'nokey', [ 'division' => 'alpha' ] ) ) === '400 crm_documents_item_division' && idHeld( $web, 'nokey' ) === '#'
	&& ( idSave( $web, 'nokey', [ 'division' => 'alpha' ] )[1]['field'] ?? '' ) === 'division' );

$listed = dpBody( $web, 'crm-documents/list' );
$catalogue = dpBody( $web, 'crm-documents/items' );

check( 'the catalogue carries division on each item - the editor and the screen of the values - and with no division made the editor is offered every item', array_column( $listed['items'] ?? [], 'division' ) === [ '', '' ] && array_column( $catalogue['items'] ?? [], 'division' ) === [ '', '' ]
	&& idTitles( Items::list( $web ) ) === 'Qz plain|Qz bare' && idTitles( Items::list( $web, '', true, '' ) ) === idTitles( Items::list( $web ) ) );

echo "The two doors\n";

check( 'two divisions are made', idMake( $web, 'alpha', 10 ) === '200 -' && idMake( $web, 'beta', 20 ) === '200 -' );

// the endpoint of the CRM
check( 'endpoint: a key that no division has is refused for a new item - 400 crm_documents_item_division at division, nothing stored', dpCode( idSave( $web, 'bad', [ 'division' => 'nope' ] ) ) === '400 crm_documents_item_division' && idHeld( $web, 'bad' ) === '#' );
check( 'endpoint: a division is taken for a new item, and the empty text is none', idSave( $web, 'a-one', [ 'division' => 'alpha' ] )[0] === 200 && idHeld( $web, 'a-one' ) === 'alpha' && idSave( $web, 'free', [ 'division' => '' ] )[0] === 200 && idHeld( $web, 'free' ) === '' );
check( 'endpoint: a stored division is changed to another that is there, and to none; to one that is not there it is refused and stays', dpAnswer( $web, 'elements/save', [ 'type' => 'crm-items', 'uri' => 'a-one', 'locale' => 'de_DE', 'isNew' => false, 'fields' => [ 'division' => 'beta' ] ] ) === '200 -' && idHeld( $web, 'a-one' ) === 'beta'
	&& dpCode( idSave( $web, 'a-one', [ 'division' => 'nope' ], false ) ) === '400 crm_documents_item_division' && idHeld( $web, 'a-one' ) === 'beta' && idSave( $web, 'a-one', [ 'division' => '' ], false )[0] === 200 && idHeld( $web, 'a-one' ) === '' );
check( 'endpoint: a value that is no text is refused as a division is - a number, a list, null - and the item stays', dpCode( idSave( $web, 'a-one', [ 'division' => 7 ], false ) ) === '400 crm_documents_item_division' && dpCode( idSave( $web, 'a-one', [ 'division' => [ 'alpha' ] ], false ) ) === '400 crm_documents_item_division'
	&& dpCode( idSave( $web, 'a-one', [ 'division' => null ], false ) ) === '400 crm_documents_item_division' && idHeld( $web, 'a-one' ) === '' );
check( 'endpoint: a save that holds no division asks nothing of it: another field of an item whose division is gone is saved', idSave( $web, 'a-one', [ 'price' => 11 ], false )[0] === 200 );

// the Elements directly, as the panel writes
check( 'direct: a key that no division has is refused for a new item and nothing is stored, and the sentence of the refusal is the package\'s, in no form the CRM reads', idDirect( $web, 'd-bad', [ 'division' => 'nope' ] ) === false && idHeld( $web, 'd-bad' ) === '#' );
check( 'direct: a division is taken for a new item, the empty text is none, and a stored division is changed to another that is there and to none', idDirect( $web, 'd-one', [ 'division' => 'alpha' ] ) === true && idHeld( $web, 'd-one' ) === 'alpha' && idDirect( $web, 'd-two', [ 'division' => '' ] ) === true
	&& idDirect( $web, 'd-one', [ 'division' => 'beta' ], false ) === true && idHeld( $web, 'd-one' ) === 'beta' && idDirect( $web, 'd-one', [ 'division' => '' ], false ) === true && idHeld( $web, 'd-one' ) === '' );
check( 'direct: a stored division is not changed to one that is not there, and not to a value that is no text', idDirect( $web, 'd-one', [ 'division' => 'alpha' ], false ) === true && idDirect( $web, 'd-one', [ 'division' => 'nope' ], false ) === false && idDirect( $web, 'd-one', [ 'division' => 5 ], false ) === false && idHeld( $web, 'd-one' ) === 'alpha' );

$refused = \Nino\Elements::save( $web, 'crm-items', 'd-bad', 'de_DE', [ 'title' => 'Qz d-bad', 'price' => 10, 'division' => 'nope' ], [ 'new' => true ] );
$sentence = (string) ( $refused['error'] ?? $refused['message'] ?? '' );
// The sentence of the refusal as the text file of the surface has it, with the item in its place
$vetoWord = (string) ( include dirname( __DIR__ ). '/Surface/text/de_DE.php' )['veto.item-division'];

check( 'the refusal of the kernel door is a sentence of the package that names the item - and in none of the forms the CRM reads from the kernel: an element that is not there, a write that could not be made', $refused['ok'] === false && $sentence === sprintf( $vetoWord, 'd-bad' ) && str_contains( $vetoWord, '%s' ) === true
	&& ( $refused['code'] ?? '' ) === 'elements_vetoed' );

// a division that is gone, held by an item
check( 'items for the hold are made: one of each division, and one for every division', idDirect( $web, 'hold-a', [ 'division' => 'alpha' ] ) === true && idSave( $web, 'hold-b', [ 'division' => 'beta' ] )[0] === 200 );
idOrphan( $web, 'beta' );

check( 'a division whose element is gone stays on its item', idHeld( $web, 'hold-b' ) === 'beta' && Divisions::known( $web, 'beta' ) === false );
check( 'endpoint: an item of a key that no division has is saved while the write does not change the key - without the field, and with the key it has', idSave( $web, 'hold-b', [ 'price' => 12 ], false )[0] === 200 && idSave( $web, 'hold-b', [ 'division' => 'beta' ], false )[0] === 200 && idHeld( $web, 'hold-b' ) === 'beta' );
check( 'direct: the same - the item is saved with the key it has, and with a title only', idDirect( $web, 'hold-b', [ 'division' => 'beta', 'price' => 13 ], false ) === true && idDirect( $web, 'hold-b', [ 'title' => 'Held B' ], false ) === true && idHeld( $web, 'hold-b' ) === 'beta' );
check( 'endpoint: an item of a key that is gone is not changed to another key that is gone, and not to a key that is not there at all - the item stays', dpCode( idSave( $web, 'hold-b', [ 'division' => 'other' ], false ) ) === '400 crm_documents_item_division' && idHeld( $web, 'hold-b' ) === 'beta' );
check( 'direct: the same', idDirect( $web, 'hold-b', [ 'division' => 'other' ], false ) === false && idHeld( $web, 'hold-b' ) === 'beta' );
check( 'endpoint: an item of a key that is gone is changed to a division that is there, and to none', idSave( $web, 'hold-b', [ 'division' => 'alpha' ], false )[0] === 200 && idHeld( $web, 'hold-b' ) === 'alpha' );
check( 'a key that is gone is a key that is not there for a second item too: the orphan of one item is no leave for another', dpCode( idSave( $web, 'fresh-b', [ 'division' => 'beta' ] ) ) === '400 crm_documents_item_division' && idDirect( $web, 'fresh-b', [ 'division' => 'beta' ] ) === false && idHeld( $web, 'fresh-b' ) === '#' );

// the items for the draft
echo "The items of a draft\n";

check( 'a division whose element is made anew after it was gone is a key an item can take', idMake( $web, 'beta', 20 ) === '200 -' && idSave( $web, 'b-one', [ 'division' => 'beta', 'title' => 'Beta item', 'sort' => 5 ] )[0] === 200 );
// An item of a key that no division has and that no veto saw: the file of the type changed by hand
$file = '/elements/crm-items.php';
$type = (array) \Nino\Filesystem::getFileContent( $web, $file, [] );
$type['*']['lost'] = [ 'division' => 'gone', 'price' => 3.0, 'hidden' => false, 'sort' => 90 ];
$type['de_DE']['lost'] = [ 'title' => 'Lost one' ];
\Nino\Filesystem::putFileContent( $web, $file, $type );

// sort fields: set the order of the titles
foreach( [ 'plain' => 1, 'bare' => 2, 'free' => 3, 'a-one' => 4, 'd-one' => 5, 'd-two' => 6, 'hold-a' => 7, 'hold-b' => 8 ] as $id => $order )
	idSave( $web, $id, [ 'sort' => $order ], false );

idSave( $web, 'b-one', [ 'sort' => 9 ], false );
idSave( $web, 'hold-b', [ 'division' => '' ], false );
idSave( $web, 'a-one', [ 'division' => 'alpha' ], false );

$all = idTitles( Items::list( $web ) );

check( 'with no word of a division all active items are there, the item of a key that no division has among them, in the order of the field sort', Items::list( $web ) !== [] && str_contains( $all, 'Lost one' ) && count( Items::list( $web ) ) === count( Items::list( $web, '', true, '' ) ) );

$alpha = array_column( Items::list( $web, '', true, 'alpha' ), 'id' );
$beta = array_column( Items::list( $web, '', true, 'beta' ), 'id' );
$gone = array_column( Items::list( $web, '', true, 'gone' ), 'id' );
$none = array_column( Items::list( $web, '', true, '' ), 'id' );

check( 'the items of a division: those of the division and those for every division, and not those of another division', in_array( 'a-one', $alpha, true ) && in_array( 'hold-a', $alpha, true ) && in_array( 'plain', $alpha, true ) && in_array( 'free', $alpha, true )
	&& in_array( 'b-one', $alpha, true ) === false && in_array( 'lost', $alpha, true ) === false );
check( '...the same for the other division', in_array( 'b-one', $beta, true ) && in_array( 'plain', $beta, true ) && in_array( 'a-one', $beta, true ) === false && in_array( 'hold-a', $beta, true ) === false && in_array( 'lost', $beta, true ) === false );
check( 'a key that no division has fits the items of that key and those for every division, and no other', in_array( 'lost', $gone, true ) && in_array( 'plain', $gone, true ) && in_array( 'a-one', $gone, true ) === false && in_array( 'b-one', $gone, true ) === false );
check( 'a draft that has none is offered every item, those of a key that no division has too', array_diff( [ 'a-one', 'b-one', 'lost', 'plain', 'hold-a' ], $none ) === [] );
check( 'the search of the list narrows what the division leaves, and an item that is hidden is none of them, whatever its division', array_column( Items::list( $web, 'beta item', true, 'beta' ), 'id' ) === [ 'b-one' ] && Items::list( $web, 'beta item', true, 'alpha' ) === []
	&& idSave( $web, 'b-one', [ 'hidden' => true ], false )[0] === 200 && in_array( 'b-one', array_column( Items::list( $web, '', true, 'beta' ), 'id' ), true ) === false && in_array( 'b-one', array_column( Items::list( $web, '', false, 'beta' ), 'id' ), true ) === true );
idSave( $web, 'b-one', [ 'hidden' => false ], false );

// the actions
$byList = static fn( array $more ): array => array_column( (array) ( dpBody( $web, 'crm-documents/list', $more )['items'] ?? [] ), 'id' );
$byTemplates = static fn( array $more ): array => array_column( (array) ( dpBody( $web, 'crm-documents/templates', [ 'category' => 'invoice' ] + $more )['items'] ?? [] ), 'id' );

check( 'the list of the documents is asked for a division: the items of the division and those for every division - and the filter of the documents is the same word', $byList( [ 'division' => 'alpha' ] ) === $alpha && $byList( [ 'division' => 'gone' ] ) === $gone && $byList( [ 'division' => '' ] ) === $none && $byList( [] ) === $none );
check( 'the templates are asked for a division the same way, and with none they hold all items', $byTemplates( [ 'division' => 'alpha' ] ) === $alpha && $byTemplates( [ 'division' => 'beta' ] ) === $beta && $byTemplates( [] ) === $none );
check( 'a division that is no text and no key is no leave to show all: 400 crm_documents_format at division, for the list and for the templates', dpCode( dpPost( $web, 'crm-documents/templates', [ 'category' => 'invoice', 'division' => 'No Key!' ] ) ) === '400 crm_documents_format'
	&& dpCode( dpPost( $web, 'crm-documents/templates', [ 'category' => 'invoice', 'division' => 5 ] ) ) === '400 crm_documents_format' && dpCode( dpPost( $web, 'crm-documents/list', [ 'division' => 'No Key!' ] ) ) === '400 crm_documents_format' );
check( 'each item of the editor carries its division, the screen of the items carries it in the answer of all items, the empty text for an item that has none', ( array_column( (array) dpBody( $web, 'crm-documents/list' )['items'], 'division', 'id' )['a-one'] ?? '#' ) === 'alpha'
	&& ( array_column( (array) dpBody( $web, 'crm-documents/items' )['items'], 'division', 'id' )['lost'] ?? '#' ) === 'gone' && ( array_column( (array) dpBody( $web, 'crm-documents/items' )['items'], 'division', 'id' )['plain'] ?? '#' ) === '' );

// a draft: the line stays
$client = (int) dpClient( $web, [ 'name' => 'Items Client' ] )['id'];
$draft = dpPost( $web, 'crm-documents/save', [ 'category' => 'invoice', 'client_id' => $client, 'template_key' => 'invoice', 'division' => 'alpha', 'lines' => [ [ 'title' => 'Qz a-one', 'qty' => '1', 'price' => '10,00' ] ] ] );
$id = (int) ( $draft[1]['document']['id'] ?? 0 );
$moved = dpPost( $web, 'crm-documents/save', [ 'id' => $id, 'division' => 'beta' ] );
$got = dpBody( $web, 'crm-documents/get', [ 'id' => $id ] );

check( 'a line that is in the draft stays when the division of the draft changes to one the item does not fit: the draft holds its words and its price, and the editor is given all items to narrow them by the division it has at that moment',
	$draft[0] === 200 && $moved[0] === 200 && ( $got['document']['division'] ?? '' ) === 'beta' && array_column( (array) ( $got['document']['lines'] ?? [] ), 'title' ) === [ 'Qz a-one' ] && count( $got['items'] ?? [] ) === count( Items::list( $web ) )
	&& array_column( $got['items'] ?? [], 'division', 'id' )['a-one'] === 'alpha' );

// R6: the hold
echo "The hold of a division\n";

$held = dpPost( $web, 'elements/delete', [ 'type' => 'crm-divisions', 'uri' => 'alpha', 'locale' => 'de_DE' ] );
$documents = (int) \Nino\Modules\Crm\Db::row( $web, 'SELECT COUNT(*) AS n FROM documents WHERE division = :division', [ 'division' => 'alpha' ] )['n'];
$items = count( array_filter( \Nino\Elements::queryElements( $web, '/crm-items', [], '*', [] ), static fn( array $hit ): bool => idHeld( $web, \Nino\Elements::getElementUriFromUri( (string) $hit['.uri'] ) ) === 'alpha' ) );

check( 'a division that items name is not deleted at the endpoint: 409 crm_division_used with the items among the entries of the packages - together with the documents that name it, one hold of the package', dpCode( $held ) === '409 crm_division_used' && $items >= 2 && ( $held[1]['params'] ?? [] ) === [ 0, 0, 0, $items + $documents ] );
check( '...and by the Elements directly, as the panel deletes: the element is still there', \Nino\Elements::remove( $web, 'crm-divisions', 'alpha', [] )['ok'] === false && Divisions::known( $web, 'alpha' ) === true );

$entry = array_values( array_filter( Divisions::holds( $web, 'alpha' ), static fn( array $hold ): bool => $hold['key'] === 'crm-documents' ) )[0] ?? [];

check( 'the hold of the package says it in its words, the same as for documents: one entry, the count of the items and the documents together', ( $entry['count'] ?? 0 ) === $items + $documents && ( $entry['names'] ?? '' ) !== '' && ( $entry['why'] ?? '' ) !== '' );

idDirect( $web, 'solo', [ 'division' => 'alpha' ] );
idMake( $web, 'gamma', 30 );
idDirect( $web, 'only-gamma', [ 'division' => 'gamma' ] );
$onlyItems = (array) ( Divisions::holds( $web, 'gamma' )[0] ?? [] );

check( 'an item alone holds a division: a division that no document names and one item does is in use with that one item', ( $onlyItems['key'] ?? '' ) === 'crm-documents' && ( $onlyItems['count'] ?? 0 ) === 1 && dpCode( dpPost( $web, 'elements/delete', [ 'type' => 'crm-divisions', 'uri' => 'gamma', 'locale' => 'de_DE' ] ) ) === '409 crm_division_used' );

check( 'when the item lets go of the division it is deleted at both doors', idSave( $web, 'only-gamma', [ 'division' => '' ], false )[0] === 200 && dpAnswer( $web, 'elements/delete', [ 'type' => 'crm-divisions', 'uri' => 'gamma', 'locale' => 'de_DE' ] ) === '200 -' && Divisions::known( $web, 'gamma' ) === false );

// the type cannot be read: the division is held
$kept = (array) \Nino\Filesystem::getFileContent( $web, $file, [] );
idMake( $web, 'delta', 40 );
\Nino\Filesystem::putFileContent( $web, $file, 5 );
$unread = dpAnswer( $web, 'elements/delete', [ 'type' => 'crm-divisions', 'uri' => 'delta', 'locale' => 'de_DE' ] );
\Nino\Filesystem::putFileContent( $web, $file, $kept );
ninoWarnings();

check( 'a type of the items that is no list holds every division (fail closed): the division is not deleted, and it is deleted once the type can be read', $unread === '409 crm_division_used' && Divisions::known( $web, 'delta' ) === true && dpAnswer( $web, 'elements/delete', [ 'type' => 'crm-divisions', 'uri' => 'delta', 'locale' => 'de_DE' ] ) === '200 -' );

// the type without the field
echo "A type that has none\n";

$old = $kept;
unset( $old['model']['division'] );

foreach( $old['*'] as $key => $fields )
	if( is_array( $fields ) === true )
		unset( $old['*'][$key]['division'] );

\Nino\Filesystem::putFileContent( $web, $file, $old );

$oldAll = Items::list( $web, '', false );

check( 'an instance that has the type as it was before the field keeps it: every item reads as one for every division, the list for a division has them all, and the screen of the items says the empty text', $oldAll !== [] && array_unique( array_column( $oldAll, 'division' ) ) === [ '' ]
	&& count( Items::list( $web, '', true, 'alpha' ) ) === count( Items::list( $web ) ) && array_unique( array_column( (array) dpBody( $web, 'crm-documents/items' )['items'], 'division' ) ) === [ '' ] );
check( '...a write of an item with no field is no write of a division: saved at both doors', idSave( $web, 'plain', [ 'price' => 14 ], false )[0] === 200 && idDirect( $web, 'plain', [ 'price' => 15 ], false ) === true );
check( '...and the hold counts none of the items of it', ( Divisions::holds( $web, 'alpha' )[0]['count'] ?? 0 ) === $documents );

\Nino\Filesystem::putFileContent( $web, $file, $kept );

ninoDone( $web );

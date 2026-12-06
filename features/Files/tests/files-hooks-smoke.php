<?php
declare(strict_types=1);

/**
 *	Nino features
 *	files-hooks-smoke.php	The two questions the feature Files asks other features, and the operations a feature calls in place of the data layer: who may know of a folder
 *									('/files/folder-allowed': the file browser, a file that is read, the upload form and the route of an upload, the mails to a group - a folder that is withheld is a
 *									folder that is not there, whoever the member is, and the owner at the workbench is no member), whether a change is held ('/files/held': delete, remove, move,
 *									rename, write and the three of a folder, asked inside the write under the lock of the index), what the answers of a listener have to be for either to count - a throw,
 *									an answer that is no array and one with a value that is neither true nor false are a no and a hold, with a warning - the operations moveFile, copyFile, renameFile,
 *									moveFolder, writeFile, createTextFile, dropParts and indexState, and deleteFolder that deletes only a folder with nothing in it. The two-process pins use real processes
 *									and files that say what each has reached, never a time; the loops run every round of two processes against each other. Without a listener nothing of it is
 *									asked and every answer is what it was. One pin for each behaviour, over the structure and never the words.
 *
 *	Usage: php features/Files/tests/files-hooks-smoke.php
 *	       NINO_ROOT=../nino php features/Files/tests/files-hooks-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

$appData = ninoSandbox( 'files' );
$appData['./nino/filesystem/path'] = $root;
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$sandbox = ninoSandboxDir( $appData );

// The project directory and its fill, which \Nino\request() registers from the same key on every request - empty
// here, the way a site at the domain root has it - and the facts of the website the mails are built on: its
// address, which every link of a mail starts with (\Nino\Html::absoluteUrl()), and the contact address
$appData['/nino/dir'] = '';

// The look of the site's mails: the base unit's words, which a project has from its wizard
if( is_file( $root. '/_admin/install/library/base/text/global.php' ) === true )
	\Nino\Html::addFills( $appData, (array) include $root. '/_admin/install/library/base/text/global.php', '*' );

\Nino\Html::addFills( $appData, [ '[[/nino/dir]]' => '', '[[/project/website/general/url]]' => 'example.org/club', '[[/project/company/contact/email]]' => 'owner@example.org', '[[/project/company/general/name]]' => 'The Club' ], '*' );
\Nino\AppData::writeContentData( $appData, [ '/nino/modules', '/nino/locales/available', '/nino/locales/native' ] );

// The workbench's entry point, which ninoCall() hands a panel action
$panel = [ \Nino\Admin\Admin::class, 'handlePost' ];

/*	A transport takes the mail so nothing is actually sent - the same \Nino\Mail::TRANSPORT callback the Mailer
	feature registers. $delivery is what the stub says about the mail, so that a refusal is as easy to make as a delivery	*/
$mails = [];
$delivery = true;
\Nino\Callbacks::registerCallback( $appData, \Nino\Mail::TRANSPORT, static function( array &$appData, array &$mail ) use ( &$mails, &$delivery ): void {
	$mails[] = $mail;
	$mail['sent'] = $delivery;
} );

// What the features that build on this one are told: the entry of a file that came in or went
$told = [];
foreach( [ '/files/upload', '/files/add', '/files/delete' ] as $event )
	\Nino\Callbacks::registerCallback( $appData, $event, static function( array &$appData, array &$entry ) use ( &$told, $event ): void {
		$told[] = [ $event, $entry ];
	} );

/**
 *	The data files of the feature as they are on disk, read fresh
 *
 *	@param		array 		&$appData
 *
 *	@return 	array										The index as it is stored
 */
function filesIndex( array &$appData ): array {

	$state = \Nino\Filesystem::getFileContent( $appData, '/data/files.php', [] );

	return is_array( $state ) === true ? $state : [];
}

/**
 *	Switch the feature on - the way a project does: Members and Basis first, the unit applied add-only, the class listed in /nino/modules, the
 *	version recorded - and boot what a request boots: the register of the components, the guard of the token, the modules
 *
 *	@param		array 		&$appData
 *
 *	@return 	true|string							True, or why not
 */
function filesActivate( array &$appData ): true|string {

	$activated = \Nino\Features::activate( $appData, 'files' );

	if( $activated !== true )
		return $activated;

	$stored = \Nino\Filesystem::getFileContent( $appData, '/config.php', [] );
	$appData['/nino/modules'] = array_merge( [ '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Csrf' ], (array) ( $stored['/nino/modules'] ?? [] ) );
	$appData['/nino/features'] = (array) ( $stored['/nino/features'] ?? [] );
	unset( $appData['./nino/features/all'] );

	return true;
}

/**
 *	A file part as php hands it over: a stored chunk the test made
 *
 *	@param		array 		&$appData
 *	@param		string		$bytes
 *
 *	@return 	array										The entry of $_FILES
 */
function filesPart( array &$appData, string $bytes ): array {

	$path = ninoSandboxDir( $appData ). '/chunk-'. bin2hex( random_bytes( 4 ) );
	file_put_contents( $path, $bytes );

	return [ 'name' => 'blob', 'type' => 'application/octet-stream', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => strlen( $bytes ) ];
}

/**
 *	The elements of a rendered piece of html by xpath, as a document reads them
 *
 *	@param		string		$html
 *	@param		string		$query
 *
 *	@return 	array										The DOMElements
 */
function filesFind( string $html, string $query ): array {

	$document = new DOMDocument();
	libxml_use_internal_errors( true );
	$document->loadHTML( '<?xml encoding="UTF-8"><body>'. $html. '</body>' );
	libxml_clear_errors();

	return iterator_to_array( ( new DOMXPath( $document ) )->query( $query ) ?: [] );
}

/**
 *	@param		DOMElement	$element
 *
 *	@return 	array										The classes of the element
 */
function filesClasses( DOMElement $element ): array {

	return array_values( array_filter( preg_split( '/\s+/', $element->getAttribute( 'class' ) ) ?: [] ) );
}


/**
 *	A request of the site the way the web server hands it over, answered by the routes and the callbacks that are
 *	registered: the request built, the global callbacks of the response run - the csrf guard and the gate of Members
 *	among them - and then the route's own. A post carries the csrf token of the session unless $csrf is false.
 *	Nothing is rendered
 *
 *	@param		array 		&$appData
 *	@param		string		$uri
 *	@param		string		$method
 *	@param		array 		$post
 *	@param		bool			$csrf					Whether a post carries the token
 *	@param		array 		$files				What php makes of the file parts, $_FILES
 *	@param		array 		$server				More of $_SERVER: a Range as HTTP_RANGE, the address of the client
 *
 *	@return 	array										The request, response and all
 */
function filesServe( array &$appData, string $uri, string $method = 'GET', array $post = [], bool $csrf = true, array $files = [], array $server = [] ): array {

	// What a request keeps for itself alone is gone before the next one begins
	unset( $appData['./files/forms'] );

	$_POST = $post + ( $method === 'POST' && $csrf === true ? [ '_csrf' => \Nino\Csrf::getToken( $appData ) ] : [] );
	$_FILES = $files;
	$request = ninoVisit( $appData, $uri, $method, $server );
	\Nino\Http::response( $appData, $request );
	$_POST = [];
	$_FILES = [];

	// What \Nino\Http::output() does once the answer is finished: it asks which work may run after it, and runs that once the client is let go. What the answer was
	// when it was finished - the mails that had gone, the work that was left - is kept for a test to read
	// The response is finished the way output() finishes it, on a copy the test goes on reading as data: what a module hears of the answer going out, and a body that is data made into its json
	$finished = $request;
	\Nino\Callbacks::doCallbacks( $appData, '/nino/http/output', $finished );

	if( is_array( $finished['/nino/http/response']['body'] ?? null ) === true )
		$finished['/nino/http/response']['body'] = (string) json_encode( $finished['/nino/http/response']['body'] );

	$work = \Nino\Http::prepareAfter( $appData, $finished );
	$GLOBALS['filesAfter'] = [ 'mails' => count( $GLOBALS['mails'] ), 'work' => count( $work ) ];

	foreach( $work as $each )
		$each();

	return $request;
}

/**
 *	What a response says in the places a visitor and a test read it
 *
 *	@param		array 		$request
 *
 *	@return 	array										[ status, Location, Content-Type, body ]
 */
function filesAnswer( array $request ): array {

	$response = $request['/nino/http/response'];

	return [ $response['statusCode'], (string) ( $response['header']['Location'] ?? '' ), (string) ( $response['header']['Content-Type'] ?? '' ), $response['body'] ?? '' ];
}

/**
 *	A new window for every cap: the counter of the feature and the mail cap of the kernel, which counts the same client
 *
 *	@param		array 		&$appData
 *
 *	@return 	void
 */
function filesFresh( array &$appData ): void {

	ninoCounterSet( $appData, 'files-tries', [] );
	ninoCounterSet( $appData, 'members-tries', [] );
	ninoCounterSet( $appData, 'ratelimit', [] );
}

/**
 *	A visitor who has never been here: no session, nobody signed in
 *
 *	@return 	void
 */
function filesVisitor(): void {

	$_SESSION = [];
	unset( $GLOBALS['appData']['./nino/auth/current'] );
}

/**
 *	Who is at the workbench: nobody, the plain account (which may do nothing there) or the full-access one. The kernel
 *	keeps who is signed in for the request, so a change of person drops that first
 *
 *	@param		string		$who					'', 'plain' or 'admin'
 *
 *	@return 	void
 */
function filesWorkbench( string $who ): void {

	global $appData;

	filesVisitor();

	if( $who === 'admin' )
		\Nino\Auth::loginUser( $appData, 'admin@example.com', 'correct horse battery staple' );
	else if( $who === 'plain' )
		\Nino\Auth::loginUser( $appData, 'plain@example.com', 'plain password' );
}

/**
 *	Sign an account in the way a member does: a link is mailed, the page it opens asks, the button of that page signs in
 *
 *	@param		array 		&$appData
 *	@param		array 		$account
 *
 *	@return 	bool											Whether the member is signed in afterwards
 */
function filesSignIn( array &$appData, array $account ): bool {

	global $mails;

	filesFresh( $appData );
	filesVisitor();

	$count = count( $mails );

	if( \Nino\Modules\Members::link( $appData, $account, 'login' ) !== true || preg_match( '~href="https://example\.org/club/\.members/login\?t=([A-Za-z0-9_-]+)"~', (string) ( $mails[$count]['body'] ?? '' ), $found ) !== 1 )
		return false;

	filesServe( $appData, '/.members/login?t='. $found[1] );
	filesServe( $appData, '/.members/confirm', 'POST', [ 'token' => $found[1] ] );

	return ( \Nino\Modules\Members::current( $appData )['id'] ?? '' ) === $account['id'];
}


/**
 *	Speak as somebody: the session of the browser they signed in with, or none
 *
 *	@param		string		$who					ada, bob, cyd, dora or '' for a visitor
 *
 *	@return 	void
 */
function filesAs( string $who ): void {

	$_SESSION = $who === '' ? [] : $GLOBALS['sessions'][$who];
	unset( $GLOBALS['appData']['./nino/auth/current'] );
}

/**
 *	A file in the index with its bytes on the disk
 *
 *	@param		array 		&$appData
 *	@param		string		$folder
 *	@param		string		$name
 *	@param		string		$bytes
 *	@param		array 		$by
 *	@param		bool			$visible
 *
 *	@return 	array										The entry with its id
 */
function filesMake( array &$appData, string $folder, string $name, string $bytes, array $by = [ 'kind' => 'owner', 'id' => '' ], bool $visible = true ): array {

	[ $clean, $ext ] = \Nino\Modules\Files\Store::cleanName( $name );
	$id = bin2hex( random_bytes( 6 ) );
	\Nino\Filesystem::forceDir( $appData, '/data/files' );

	file_put_contents( (string) \Nino\Modules\Files\Store::bytes( $appData, $id, $ext ), $bytes );

	$entry = \Nino\Modules\Files\Store::addFile( $appData, $id, [ 'folder' => $folder, 'name' => $clean, 'ext' => $ext, 'size' => strlen( $bytes ), 'mime' => 'audio/mpeg', 'sha256' => hash( 'sha256', $bytes ),
		'by' => $by, 'visible' => $visible, 'final' => false, 'created' => gmdate( \Nino\Modules\Files\Store::TIME, time() - 5 ) ], 0 );

	return is_array( $entry ) === true ? $entry : [];
}

/**
 *	Whether the bytes of a file are on the disk, by the entry of the index
 *
 *	@param		array 		&$appData
 *	@param		array|null	$file
 *
 *	@return 	bool
 */
function filesBytes( array &$appData, ?array $file ): bool {

	return $file !== null && is_file( (string) \Nino\Modules\Files\Store::bytes( $appData, $file['id'], $file['ext'] ) );
}

/**
 *	A listener that says what it is asked, to be read afterwards
 *
 *	@param		array 		&$appData
 *	@param		string		$hook
 *	@param		callable	$answer				( array &$asked ): mixed - what it answers; the array it was given is changed in place
 *	@param		array 		&$log					Every array a listener was given, as it was given
 *
 *	@return 	void
 */
function hooksListen( array &$appData, string $hook, callable $answer, array &$log ): void {

	\Nino\Callbacks::registerCallback( $appData, $hook, static function( array &$appData, array &$asked ) use ( $answer, &$log ): mixed {

		$log[] = $asked;

		return $answer( $asked );
	} );
}

/**
 *	Take every listener of a hook away
 *
 *	@param		array 		&$appData
 *	@param		string		$hook
 *
 *	@return 	void
 */
function hooksSilence( array &$appData, string $hook ): void {

	unset( $appData['./nino/callbacks'][$hook] );
}

// --- The feature is on, with its members --------------------------------------------

echo "The feature, its members and its folders\n";

$dir = dirname( __DIR__ );
$store = \Nino\Modules\Files\Store::class;
ninoWarnings();
check( 'activation succeeds - Members and Basis first', filesActivate( $appData ) === true );
\Nino\Html::init( $appData );
\Nino\Features::registerComponents( $appData );
\Nino\Csrf::init( $appData );
\Nino\Modules::callModules( $appData, 'init' );
\Nino\Features::registerParts( $appData );
$appData['/nino/install/completed'] = true;
ninoWarnings();

$ada = \Nino\Modules\Members::add( $appData, 'ada@example.org', 'Ada Lovelace', 'staff' );
$bob = \Nino\Modules\Members::add( $appData, 'bob@example.org', 'Bob', 'guests' );
$cyd = \Nino\Modules\Members::add( $appData, 'cyd@example.org', 'Cyd', 'staff' );
$dora = \Nino\Modules\Members::add( $appData, 'dora@example.org', 'Dora', 'staff' );
$eve = \Nino\Modules\Members::add( $appData, 'eve@example.org', 'Eve', 'void' );
$sessions = [];

foreach( [ 'ada' => $ada, 'bob' => $bob, 'cyd' => $cyd, 'dora' => $dora, 'eve' => $eve ] as $who => $account ) {
	filesSignIn( $appData, $account );
	$sessions[$who] = $_SESSION;
}

filesVisitor();
ninoUser( $appData, 'admin@example.com' );
ninoUser( $appData, 'plain@example.com', [], 'plain password' );

// The folders: three of the group staff (one of them takes the uploads of the group), one of guests - and a group, void, whose member has no folder at all
$shut = $store::addFolder( $appData, 'staff', 'Shut' );
$open = $store::addFolder( $appData, 'staff', 'Open' );
$drop = $store::addFolder( $appData, 'staff', 'Dropbox' );
$lobby = $store::addFolder( $appData, 'guests', 'Lobby' );
$store::markUpload( $appData, $drop['id'], true );
$inShut = filesMake( $appData, $shut['id'], 'Shut.mp3', 'SHUT-BYTES' );
$byAda = filesMake( $appData, $shut['id'], 'Adas.mp3', 'ADAS-BYTES', [ 'kind' => 'member', 'id' => $ada['id'] ], false );
$inOpen = filesMake( $appData, $open['id'], 'Open.mp3', 'OPEN-BYTES' );
$inLobby = filesMake( $appData, $lobby['id'], 'Lobby.mp3', 'LOBBY-BYTES' );

check( 'the five members are signed in, each in a session of their own - the owner has an account at the workbench - and the folders are made', count( array_filter( [ 'ada' => $ada, 'bob' => $bob, 'cyd' => $cyd, 'dora' => $dora, 'eve' => $eve ], static function( array $account, string $who ): bool {
	filesAs( $who );
	return ( \Nino\Modules\Members::current( $GLOBALS['appData'] )['id'] ?? '' ) === $account['id'];
}, ARRAY_FILTER_USE_BOTH ) ) === 5 && is_array( $shut ) && is_array( $open ) && is_array( $drop ) && is_array( $lobby ) && $inShut !== [] && $byAda !== [] );
filesVisitor();

/**
 *	The browser a member is shown, as the page renders it
 *
 *	@param		array 		&$appData
 *	@param		string		$who
 *
 *	@return 	string
 */
function hooksBrowser( array &$appData, string $who ): string {

	filesAs( $who );
	ninoVisit( $appData, '/club/files' );

	return \Nino\Html::renderHtml( $appData, '[files-browser]' );
}

/**
 *	The ids of the folders a rendered browser lists
 *
 *	@param		string		$html
 *
 *	@return 	array
 */
function hooksListed( string $html ): array {

	return array_map( static fn( DOMElement $section ): string => $section->getAttribute( 'data-files-folder' ), filesFind( $html, '//section[contains(@class, "files-browser-folder")]' ) );
}

/**
 *	One chunk through the route of the members, as the script posts it
 *
 *	@param		array 		&$appData
 *	@param		array 		$fields
 *	@param		array 		$part
 *
 *	@return 	array										[ status, body, request ]
 */
function filesMemberSend( array &$appData, array $fields, array $part ): array {

	// A post carries strings, whatever the script means by them
	$request = filesServe( $appData, '/.files/upload', 'POST', array_map( static fn( mixed $value ): mixed => is_int( $value ) === true ? (string) $value : $value, $fields ), true, [ 'chunk' => $part ] );

	return [ $request['/nino/http/response']['statusCode'], $request['/nino/http/response']['body'] ?? null, $request ];
}

// --- /files/folder-allowed ------------------------------------------------------------

echo "\n/files/folder-allowed - a folder that is withheld from a member is a folder that is not there\n";

$FOLDER = \Nino\Modules\Files::FOLDER_HOOK;
$without = [ 'ada' => hooksBrowser( $appData, 'ada' ), 'cyd' => hooksBrowser( $appData, 'cyd' ), 'bob' => hooksBrowser( $appData, 'bob' ), 'eve' => hooksBrowser( $appData, 'eve' ) ];
$staffOrder = [ $drop['id'], $open['id'], $shut['id'] ];
check( 'with no listener the browser lists every folder of the group of the member - in the order of the names - and the member of a group with no folder is shown what such a group is shown',
	hooksListed( $without['ada'] ) === $staffOrder && hooksListed( $without['cyd'] ) === $staffOrder && hooksListed( $without['bob'] ) === [ $lobby['id'] ] && hooksListed( $without['eve'] ) === [] && str_contains( $without['eve'], 'files-browser-none' ) === true );

$log = [];
hooksListen( $appData, $FOLDER, static function( array &$asked ) use ( $shut, $ada, $bob ): void {

	if( $asked['folder']['id'] === $shut['id'] && in_array( $asked['member']['id'] ?? '', [ $ada['id'], $bob['id'] ], true ) === true )
		$asked['allowed'] = false;
}, $log );

$adas = hooksBrowser( $appData, 'ada' );
$purposes = array_count_values( array_column( $log, 'purpose' ) );
check( 'the folder a listener withholds from the member is left out of the browser whole - no section, no id, no name, no file name, no size of it - and the folders of the group that are left are listed as before',
	hooksListed( $adas ) === [ $drop['id'], $open['id'] ] && str_contains( $adas, $shut['id'] ) === false && str_contains( $adas, 'Shut' ) === false && str_contains( $adas, 'Adas.mp3' ) === false && str_contains( $adas, $inShut['id'] ) === false
	&& str_contains( $adas, $open['id'] ) === true && str_contains( $adas, 'Open.mp3' ) === true );
check( '...the same listener, asked for another member of the group, lets the folder be listed',
	hooksListed( hooksBrowser( $appData, 'cyd' ) ) === $staffOrder );
check( '...the question is asked once for each folder of the group with the purpose browse - and not a second time for each file of a folder that is listed',
	$purposes === [ 'browse' => 3 ] && count( $log ) === 6 );

$asked = $log[0];
check( 'what a listener is told: the group, the folder as the index has it, the account that is signed in as Members has it, the purpose and allowed true - nothing else',
	array_keys( $asked ) === [ 'group', 'folder', 'member', 'purpose', 'allowed' ] && $asked['group'] === 'staff' && array_keys( $asked['folder'] ) === [ 'id', 'group', 'name', 'upload', 'created' ] && $asked['allowed'] === true
	&& array_keys( $asked['member'] ) === [ 'id', 'email', 'name', 'group', 'active', 'created', 'login' ] && $asked['member']['id'] === $ada['id'] && in_array( $asked['purpose'], \Nino\Modules\Files::PURPOSES, true ) === true );

// --- A file of a folder that is withheld: not there for the member, the uploader of it included
filesFresh( $appData );
$plain404 = [];

foreach( [ 'a visitor' => '', 'a file nobody has' => 'ada' ] as $kind => $who ) {
	filesAs( $who );
	$plain404[$kind] = filesServe( $appData, $kind === 'a visitor' ? '/.files/'. $inShut['id'] : '/.files/ffffffffffff' )['/nino/http/response'];
}

$log = [];
$answers = [];

foreach( [ 'a file of the folder, by the owner' => $inShut, 'a file of the folder that the member uploaded themselves' => $byAda ] as $kind => $file ) {
	filesAs( 'ada' );
	$answers[$kind] = filesServe( $appData, '/.files/'. $file['id'] )['/nino/http/response'];
}

filesAs( 'cyd' );
$cydGets = filesServe( $appData, '/.files/'. $inShut['id'] )['/nino/http/response'];
$cydOwn = filesServe( $appData, '/.files/'. $byAda['id'] )['/nino/http/response'];
$sameAs = array_filter( $answers, static fn( array $answer ): bool => $answer['statusCode'] === 404 && $answer['body'] === $GLOBALS['plain404']['a visitor']['body'] && $answer['header'] === $GLOBALS['plain404']['a visitor']['header'] && array_key_exists( 'file', $answer ) === false );
check( 'a file of a folder that is withheld is answered 404 as a file nobody has is - the file the member put there themselves too, which the rule alone would give them - and not the file the others of the group get',
	count( $sameAs ) === 2 && $plain404['a file nobody has']['statusCode'] === 404 && $plain404['a file nobody has']['body'] === $plain404['a visitor']['body'] && $plain404['a file nobody has']['header'] === $plain404['a visitor']['header']
	&& $cydGets['statusCode'] === 200 && ( $cydGets['file'] ?? '' ) === \Nino\Modules\Files::path( $appData, $inShut['id'] ) && $cydOwn['statusCode'] === 404 );
check( '...allowed() answers the same - false for the member, true for the other - and asks the purpose read, for the folder of the file',
	( static function() use ( &$appData, $inShut, $byAda, &$log ): bool {
		filesAs( 'ada' );
		$log = [];
		$no = [ \Nino\Modules\Files::allowed( $appData, $inShut ), \Nino\Modules\Files::allowed( $appData, $byAda ), \Nino\Modules\Files::allowed( $appData, $inShut, true, true ) ];
		$asked = $log;
		filesAs( 'cyd' );
		$log = [];
		$yes = \Nino\Modules\Files::allowed( $appData, $inShut );

		return $no === [ false, false, false ] && $yes === true && array_unique( array_column( $asked, 'purpose' ) ) === [ 'read' ] && count( $asked ) === 3 && count( $log ) === 1;
	} )() );

// A module that grants a member read access to the file does not get past the folder
\Nino\Callbacks::registerCallback( $appData, '/files/granted', static function( array &$appData, array &$asked ) use ( $inShut ): void {
	if( ( $asked['file']['id'] ?? '' ) === $inShut['id'] )
		$asked['granted'] = true;
} );
filesAs( 'bob' );
$granted = filesServe( $appData, '/.files/'. $inShut['id'] )['/nino/http/response']['statusCode'];
hooksSilence( $appData, $FOLDER );
$log = [];
$grantedFree = filesServe( $appData, '/.files/'. $inShut['id'] )['/nino/http/response']['statusCode'];
hooksSilence( $appData, '/files/granted' );
check( 'a file that /files/granted gives a member of another group is still not there where the folder is withheld from that member, and is read where it is not', $granted === 404 && $grantedFree === 200 );

// --- The owner at the workbench is no member and sees everything
hooksListen( $appData, $FOLDER, static function( array &$asked ): void { $asked['allowed'] = false; }, $log );
$log = [];
filesWorkbench( 'admin' );
$listed = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'files/list' );
$ownerGets = filesServe( $appData, '/.files/'. $inShut['id'] )['/nino/http/response'];
$ownerBrowser = \Nino\Html::renderHtml( $appData, '[files-browser]' );
check( 'a listener that withholds every folder from everybody changes nothing for the owner: the panel lists the folders of every group, the route hands out the file, and nobody is asked',
	$listed[0] === 200 && count( $listed[1]['folders'] ) === 4 && $ownerGets['statusCode'] === 200 && $ownerBrowser === '' && $log === [] );
filesVisitor();
$withheldAll = [];

foreach( [ 'ada', 'cyd', 'dora' ] as $who )
	$withheldAll[$who] = hooksBrowser( $appData, $who );

check( 'a member from whom every folder is withheld is shown what a group with no folder is shown - the same markup, byte for byte, as the member of a group that has none',
	array_unique( array_values( $withheldAll ) ) === [ $without['eve'] ] && hooksListed( $withheldAll['ada'] ) === [] );
hooksSilence( $appData, $FOLDER );

// --- The route asks '/files/opened' for the account at the workbench that holds no permission of the panel, and for nobody else
$OPENED = \Nino\Modules\Files::OPENED_HOOK;
$openedFor = [ $inShut['id'] ];
$log = [];
hooksListen( $appData, $OPENED, static function( array &$asked ) use ( &$openedFor, &$appData ): void {

	// What a package does: it knows who is at the workbench and which files it shows that account
	if( isset( $appData['./nino/auth/current'] ) === true && in_array( $asked['file']['id'], $openedFor, true ) === true )
		$asked['opened'] = true;
}, $log );

$opened = [];

foreach( [ '', '?download=1' ] as $query ) {

	filesWorkbench( 'admin' );
	$opened['owner'.$query] = filesServe( $appData, '/.files/'. $inShut['id']. $query )['/nino/http/response'];
	filesWorkbench( 'plain' );
	$opened['plain'.$query] = filesServe( $appData, '/.files/'. $inShut['id']. $query )['/nino/http/response'];
}

filesWorkbench( 'plain' );
$notOpened = filesServe( $appData, '/.files/'. $byAda['id'] )['/nino/http/response'];
filesVisitor();
$visitorOn = filesServe( $appData, '/.files/'. $inShut['id'] )['/nino/http/response'];
$visitorNone = filesServe( $appData, '/.files/ffffffffffff' )['/nino/http/response'];
check( 'a listener of /files/opened gives the account at the workbench without the permission of the panel the bytes of the file it opens - the same status, file, type, disposition and headers as the owner has, shown and saved - and not the file it does not open, which is the 404 of a file nobody has',
	$opened['plain']['statusCode'] === 200 && ( $opened['plain']['file'] ?? '' ) === \Nino\Modules\Files::path( $appData, $inShut['id'] ) && $opened['plain'] === $opened['owner'] && $opened['plain?download=1'] === $opened['owner?download=1']
	&& str_starts_with( (string) $opened['plain?download=1']['header']['Content-Disposition'], 'attachment' ) === true && str_starts_with( (string) $opened['plain']['header']['Content-Disposition'], 'inline' ) === true
	&& $notOpened === $visitorNone && $notOpened['statusCode'] === 404 && array_key_exists( 'file', $notOpened ) === false );
check( '...the listener is asked after the rule and the permission said no, for a file that is there, and with nothing but the file, whether it is saved, and opened false: the owner and a member who has the file are not asked, nor is an id nobody has',
	count( $log ) === 4 && array_keys( $log[0] ) === [ 'file', 'download', 'opened' ] && $log[0]['opened'] === false && array_column( $log, 'download' ) === [ false, true, false, false ] && array_values( array_unique( array_column( array_column( $log, 'file' ), 'id' ) ) ) === [ $inShut['id'], $byAda['id'] ]
	&& ( static function() use ( &$appData, &$log, $inShut ): bool {
		$log = [];
		filesWorkbench( 'admin' );
		filesServe( $appData, '/.files/'. $inShut['id'] );
		filesServe( $appData, '/.files/ffffffffffff' );
		filesAs( 'cyd' );
		filesServe( $appData, '/.files/'. $inShut['id'] );

		return $log === [];
	} )() );
check( '...a visitor, where the listener says no for the account that is nobody, has the 404 as well', $visitorOn['statusCode'] === 404 && $visitorOn === $visitorNone );

// A listener that throws, or answers anything but true, opens nothing - and the throw is a warning that names no account
hooksSilence( $appData, $OPENED );
$log = [];
$broken = [];
foreach( [ 'throws' => static function( array &$asked ): void { throw new \RuntimeException( 'secret@example.org' ); }, 'answers a text' => static function( array &$asked ): void { $asked['opened'] = 'true'; }, 'answers one' => static function( array &$asked ): void { $asked['opened'] = 1; } ] as $kind => $answer ) {

	hooksSilence( $appData, $OPENED );
	hooksListen( $appData, $OPENED, $answer, $log );
	ninoWarnings();
	filesWorkbench( 'plain' );
	$broken[$kind] = [ filesServe( $appData, '/.files/'. $inShut['id'] )['/nino/http/response'], ninoWarnings() ];
}

check( 'a listener of /files/opened that throws or answers a value that is not true gives nothing: the 404, and for the throw one warning that names the hook and no address',
	array_values( array_unique( array_map( static fn( array $one ): int => $one[0]['statusCode'], $broken ) ) ) === [ 404 ] && count( $broken['throws'][1] ) === 1 && str_contains( (string) json_encode( $broken['throws'][1], JSON_UNESCAPED_SLASHES ), '/files/opened' ) === true && str_contains( (string) json_encode( $broken['throws'][1] ), 'secret@example.org' ) === false
	&& $broken['answers a text'][1] === [] && $broken['answers one'][1] === [] );
// The answer of a listener is the array it returns where it returns one: a true that is returned opens the file without a reference being set, and a value that is not the boolean true - a number, a text, an object, a list - opens nothing
$returned = [];
foreach( [ 'a returned true' => static fn( array $asked ): array => [ 'opened' => true ], 'a returned one' => static fn( array $asked ): array => [ 'opened' => 1 ], 'a returned text' => static fn( array $asked ): array => [ 'opened' => 'yes' ],
	'a returned object' => static fn( array $asked ): array => [ 'opened' => new \stdClass() ], 'a returned list' => static fn( array $asked ): array => [ 'opened' => [ true ] ], 'a returned flag that is no answer' => static fn( array $asked ): array => [ 'allowed' => true ] ] as $kind => $answer ) {

	hooksSilence( $appData, $OPENED );
	$log = [];
	hooksListen( $appData, $OPENED, $answer, $log );
	filesWorkbench( 'plain' );
	$returned[$kind] = filesServe( $appData, '/.files/'. $inShut['id'] )['/nino/http/response']['statusCode'];
}

check( 'a listener of /files/opened that returns the array is heard by what it returns: the boolean true opens the file, and a number, a text, an object, a list or an array with no opened open nothing', $returned === [ 'a returned true' => 200, 'a returned one' => 404, 'a returned text' => 404, 'a returned object' => 404, 'a returned list' => 404, 'a returned flag that is no answer' => 404 ] );
hooksSilence( $appData, $OPENED );
filesVisitor();

// --- The upload: the form, and the route
filesFresh( $appData );
filesAs( 'cyd' );
ninoVisit( $appData, '/club/files' );
$formFree = \Nino\Html::renderHtml( $appData, '[files-upload]' );
$log = [];
hooksListen( $appData, $FOLDER, static function( array &$asked ) use ( $drop, $cyd ): void {

	if( $asked['folder']['id'] === $drop['id'] && ( $asked['member']['id'] ?? '' ) === $cyd['id'] && $asked['purpose'] === 'upload' )
		$asked['allowed'] = false;
}, $log );
$formCyd = \Nino\Html::renderHtml( $appData, '[files-upload]' );
filesAs( 'ada' );
ninoVisit( $appData, '/club/files' );
$formAda = \Nino\Html::renderHtml( $appData, '[files-upload]' );
check( 'the upload form is drawn for the member whose group has an upload folder - and for the member from whom a listener withholds it for the upload it is not drawn at all, as for a group with none',
	str_contains( $formFree, $drop['id'] ) === true && $formCyd === '' && str_contains( $formAda, $drop['id'] ) === true && array_unique( array_column( $log, 'purpose' ) ) === [ 'upload' ] );

$parts = static fn(): array => array_map( 'basename', glob( \Nino\Filesystem::path( $GLOBALS['appData'], '/data/files/.upload' ). '/*' ) ?: [] );
$post = static function( string $who, string $folder, bool $plain ) use ( &$appData ): array {

	filesFresh( $appData );
	filesAs( $who );
	$bytes = 'Hello from a member of the group';
	$fields = $plain === true ? [ 'folder' => $folder, 'return' => '/club/files' ] : [ 'folder' => $folder, 'name' => 'note.txt', 'size' => (string) strlen( $bytes ), 'upload' => '', 'index' => '0', 'count' => '1' ];
	$request = filesServe( $appData, '/.files/upload', 'POST', $fields, true, [ 'chunk' => [ 'name' => 'note.txt', 'type' => 'text/plain', 'tmp_name' => filesPart( $appData, $bytes )['tmp_name'], 'error' => UPLOAD_ERR_OK, 'size' => strlen( $bytes ) ] ] );

	return filesAnswer( $request );
};
$before = $parts();
$nobody = [ $post( 'cyd', 'ffffffffffff', false ), $post( 'cyd', 'ffffffffffff', true ) ];
$withheld = [ $post( 'cyd', $drop['id'], false ), $post( 'cyd', $drop['id'], true ) ];
$allowedOne = $post( 'ada', $drop['id'], false );
check( 'the route of a member\'s upload answers a folder that is withheld from the member as it answers a folder nobody has: the same status, the same body for the script, the same redirect for the plain form - and nothing is stored',
	$withheld === $nobody && $withheld[0][0] === 404 && $withheld[1][0] === 303 && $withheld[1][1] === '/club/files?files=files_folder' && $parts() === $before );
check( '...the member from whom it is not withheld uploads into it, and the file is in the folder',
	$allowedOne[0] === 200 && count( array_filter( \Nino\Modules\Files::files( $appData, $drop['id'] ), static fn( array $file ): bool => $file['name'] === 'note.txt' ) ) === 1 && $parts() === $before );

// A listener that changes its mind between the chunks of one upload: the next chunk is the refusal
hooksSilence( $appData, $FOLDER );
filesFresh( $appData );
filesAs( 'ada' );
$chunks = 'The text of a file that is longer than one chunk, in three of them.';
$first = filesMemberSend( $appData, [ 'folder' => $drop['id'], 'name' => 'long.txt', 'size' => strlen( $chunks ), 'upload' => '', 'index' => 0, 'count' => 3 ], filesPart( $appData, substr( $chunks, 0, 25 ) ) );
hooksListen( $appData, $FOLDER, static function( array &$asked ) use ( $drop ): void { $asked['allowed'] = $asked['folder']['id'] !== $drop['id']; }, $log );
$second = filesMemberSend( $appData, [ 'folder' => $drop['id'], 'name' => 'long.txt', 'size' => strlen( $chunks ), 'upload' => $first[1]['upload'] ?? '', 'index' => 1, 'count' => 3 ], filesPart( $appData, substr( $chunks, 25, 25 ) ) );
hooksSilence( $appData, $FOLDER );
check( 'a chunk is asked for like the first: a folder that was let upload into and is withheld by the second chunk is the folder nobody has - a 404 files_folder - and the upload is not taken further',
	$first[0] === 200 && $second[0] === 404 && ( $second[1]['code'] ?? '' ) === 'files_folder' );
\Nino\Modules\Files::dropParts( $appData, [ $drop['id'] ] );

// --- The mails to the members about a folder
function hooksTo( array $mails, int $from ): array {

	$to = array_column( array_slice( $mails, $from ), 'to' );
	sort( $to );

	return $to;
}

filesFresh( $appData );
filesVisitor();
filesWorkbench( 'admin' );
$staffMail = [ 'ada@example.org', 'cyd@example.org', 'dora@example.org' ];
$count = count( $mails );
$reply = \Nino\Modules\Files::notifyMembers( $appData, $shut, [ $inShut ], true );
check( 'with no listener the mail about a file goes to every active member of the group of the folder', $reply === true && hooksTo( $mails, $count ) === $staffMail );

$log = [];
hooksListen( $appData, $FOLDER, static function( array &$asked ) use ( $cyd ): void { $asked['allowed'] = ( $asked['member']['id'] ?? '' ) !== $cyd['id']; }, $log );
filesFresh( $appData );
$count = count( $mails );
$told = [];
$reply = \Nino\Modules\Files::notifyMembers( $appData, $shut, [ $inShut ], true );
check( 'a recipient from whom the folder is withheld is not mailed: one question for each recipient with the purpose notify, the account as the argument, and the mail goes to the others only',
	$reply === true && hooksTo( $mails, $count ) === [ 'ada@example.org', 'dora@example.org' ] && array_unique( array_column( $log, 'purpose' ) ) === [ 'notify' ] && array_column( array_column( $log, 'member' ), 'email' ) === $staffMail );
check( '...the mail the others get names the files of the folder as it always did, and the one who is left out is named nowhere in the mails',
	count( array_filter( array_slice( $mails, $count ), static fn( array $mail ): bool => str_contains( (string) $mail['body'], 'Shut.mp3' ) === true && str_contains( (string) $mail['body'], 'cyd@example.org' ) === false ) ) === 2 );

// ...whatever calls it: the panel's own ways, which mail the group when they are asked to
filesFresh( $appData );
$count = count( $mails );
$changed = \Nino\Modules\Files::change( $appData, $byAda['id'], [ 'visible' => true ], true );
$notified = \Nino\Modules\Files::notify( $appData, [ $byAda['id'] ], true );
check( 'the other ways to mail a group - a file that is made visible (change) and notify - ask the same question and leave the same member out',
	is_array( $changed ) === true && $changed['mailed'] === 2 && is_array( $notified ) === true && $notified['mailed'] === 2 && hooksTo( $mails, $count ) === [ 'ada@example.org', 'ada@example.org', 'dora@example.org', 'dora@example.org' ] );
\Nino\Modules\Files::change( $appData, $byAda['id'], [ 'visible' => false ], false );

hooksSilence( $appData, $FOLDER );
hooksListen( $appData, $FOLDER, static function( array &$asked ): void { $asked['allowed'] = false; }, $log );
filesFresh( $appData );
$count = count( $mails );
$none = \Nino\Modules\Files::notifyMembers( $appData, $shut, [ $inShut ], true );
check( 'where nobody may know of the folder no mail goes out, and the answer is the one for a group nobody is in: true', $none === true && count( $mails ) === $count && ( new ReflectionClassConstant( \Nino\Modules\Files::class, 'MAILED' ) )->getValue() !== '' && ( $appData['./nino/files/mailed'] ?? null ) === 0 );
hooksSilence( $appData, $FOLDER );
filesVisitor();

// --- What a listener has to answer for it to count: fail closed
$probe = static function( callable $listener, ?array $member = null, string $purpose = 'browse', ?array $folder = null ) use ( &$appData, $open, $ada, $FOLDER ): array {

	hooksSilence( $appData, $FOLDER );
	ninoWarnings();
	$log = [];
	\Nino\Callbacks::registerCallback( $appData, $FOLDER, static function( array &$appData, array &$asked ) use ( $listener, &$log ): mixed {
		$log[] = $asked;
		return $listener( $asked );
	} );
	$answer = \Nino\Modules\Files::folderAllowed( $appData, $folder ?? $open, array_key_exists( 'member', [ 'member' => $member ] ) && $member !== null ? $member : $ada, $purpose );
	$said = ninoWarnings();
	hooksSilence( $appData, $FOLDER );

	return [ $answer, $said, $log ];
};

$cases = [
	'says nothing (null) and leaves the array as it was'	=> [ static function( array &$asked ): mixed { return null; }, true, false ],
	'sets allowed to true'																=> [ static function( array &$asked ): mixed { $asked['allowed'] = true; return null; }, true, false ],
	'sets allowed to false'																=> [ static function( array &$asked ): mixed { $asked['allowed'] = false; return null; }, false, false ],
	'returns the array with allowed false'								=> [ static function( array &$asked ): mixed { return [ 'allowed' => false ] + $asked; }, false, false ],
	'returns the array with allowed true'									=> [ static function( array &$asked ): mixed { return $asked; }, true, false ],
	'returns false'																				=> [ static function( array &$asked ): mixed { return false; }, false, true ],
	'returns true'																				=> [ static function( array &$asked ): mixed { return true; }, false, true ],
	'returns a string'																		=> [ static function( array &$asked ): mixed { return 'yes'; }, false, true ],
	'returns an array without allowed'										=> [ static function( array &$asked ): mixed { return [ 'group' => 'staff' ]; }, false, true ],
	'sets allowed to "yes"'																=> [ static function( array &$asked ): mixed { $asked['allowed'] = 'yes'; return null; }, false, true ],
	'sets allowed to 1'																		=> [ static function( array &$asked ): mixed { $asked['allowed'] = 1; return null; }, false, true ],
	'sets allowed to null'																=> [ static function( array &$asked ): mixed { $asked['allowed'] = null; return null; }, false, true ],
	'throws an exception'																	=> [ static function( array &$asked ): mixed { throw new RuntimeException( 'secret ada@example.org' ); }, false, true ],
	'throws an error'																			=> [ static function( array &$asked ): mixed { return intdiv( 1, 0 ); }, false, true ],
];

foreach( $cases as $kind => [ $listener, $expected, $warns ] ) {

	[ $answer, $said, $asked ] = $probe( $listener );
	check( "a listener that $kind: the folder is ". ( $expected === true ? 'allowed' : 'withheld' ). ( $warns === true ? ' and a warning says so, without a name of a member' : ' and nothing is said' ),
		$answer === $expected && count( $asked ) === 1 && ( $warns === false ? $said === [] : ( count( $said ) === 1 && str_contains( (string) $said[0], 'Files:' ) === true && str_contains( (string) $said[0], 'ada@example.org' ) === false && str_contains( (string) $said[0], 'secret' ) === false ) ) );
}

// One no is the answer: the listeners after it are not asked, and what a later one sets does not take it back
hooksSilence( $appData, $FOLDER );
$order = [];

foreach( [ 'first' => false, 'second' => true, 'third' => true ] as $name => $allowed )
	\Nino\Callbacks::registerCallback( $appData, $FOLDER, static function( array &$appData, array &$asked ) use ( $name, $allowed, &$order ): void { $order[] = $name; $asked['allowed'] = $allowed; } );

check( 'two listeners that say no and yes: the answer is no, and the one after the no is not asked', \Nino\Modules\Files::folderAllowed( $appData, $open, $ada, 'browse' ) === false && $order === [ 'first' ] );
hooksSilence( $appData, $FOLDER );
$order = [];

foreach( [ 'first' => true, 'second' => true, 'third' => false ] as $name => $allowed )
	\Nino\Callbacks::registerCallback( $appData, $FOLDER, static function( array &$appData, array &$asked ) use ( $name, $allowed, &$order ): void { $order[] = $name; $asked['allowed'] = $allowed; } );

check( '...and a no that comes last is the answer too, with every listener asked once, in the order they were registered',
	\Nino\Modules\Files::folderAllowed( $appData, $open, $ada, 'browse' ) === false && $order === [ 'first', 'second', 'third' ] );
hooksSilence( $appData, $FOLDER );

// A listener does not change what Files reads: the member, the folder and the purpose are Files' own
[ $answer, $said, $asked ] = $probe( static function( array &$asked ): mixed { $asked['member'] = null; $asked['folder']['group'] = 'other'; $asked['purpose'] = 'nothing'; $asked['group'] = 'other'; return null; } );
check( 'what a listener writes of the member, the folder and the purpose into its array is no answer: the answer is the allowed that is in it', $answer === true && $said === [] );

// What is no question: a purpose that is none, a folder that is none - where a listener is there to ask - and a visitor, who is asked as nobody
$none = [];
foreach( [ 'a purpose that is none' => [ $open, $ada, 'delete' ], 'an empty purpose' => [ $open, $ada, '' ], 'a folder with no id' => [ [ 'group' => 'staff' ], $ada, 'browse' ], 'a folder with an id that is none' => [ [ 'id' => '../x', 'group' => 'staff' ], $ada, 'browse' ],
	'a folder with no group' => [ [ 'id' => $open['id'] ], $ada, 'browse' ], 'a folder with a group that is no text' => [ [ 'id' => $open['id'], 'group' => [ 'staff' ] ], $ada, 'browse' ], 'an empty array' => [ [], $ada, 'browse' ] ] as $kind => [ $folder, $member, $purpose ] ) {
	$called = 0;
	hooksSilence( $appData, $FOLDER );
	\Nino\Callbacks::registerCallback( $appData, $FOLDER, static function( array &$appData, array &$asked ) use ( &$called ): void { $called++; } );
	$none[$kind] = \Nino\Modules\Files::folderAllowed( $appData, $folder, $member, $purpose ) === false && $called === 0;
}

check( 'a purpose that is none and a folder that is none are a no without asking a listener', array_filter( $none ) === $none );
hooksSilence( $appData, $FOLDER );
check( '...and where no listener is registered nobody is asked and every folder is allowed', \Nino\Modules\Files::folderAllowed( $appData, $open, $ada, 'browse' ) === true && \Nino\Modules\Files::folderAllowed( $appData, [], null, 'whatever' ) === true );
[ $answer, $said, $asked ] = $probe( static function( array &$asked ): mixed { return null; }, null );
$visitorLog = [];
hooksListen( $appData, $FOLDER, static function( array &$asked ): void { $asked['allowed'] = $asked['member'] === null; }, $visitorLog );
check( 'a question about nobody carries a member that is null - the listener decides - and the answer is what it says', \Nino\Modules\Files::folderAllowed( $appData, $open, null, 'browse' ) === true && $visitorLog[0]['member'] === null );
hooksSilence( $appData, $FOLDER );

// --- /files/held ------------------------------------------------------------------------

echo "\n/files/held - what is asked before a file or a folder is deleted, removed, moved, renamed or written over\n";

$HELD = \Nino\Modules\Files::HELD_HOOK;
$files = \Nino\Modules\Files::class;
$room = $store::addFolder( $appData, 'held', 'Room' );
$annex = $store::addFolder( $appData, 'held', 'Annex' );
$other = $store::addFolder( $appData, 'elsewhere', 'Other' );
$counted = 0;
\Nino\Callbacks::registerCallback( $appData, '/files/delete', static function( array &$appData, array &$entry ) use ( &$counted ): void { $counted++; } );

/**
 *	A listener of the question about a change that holds what it is asked about - or none of it
 *
 *	@param		array 		&$appData
 *	@param		array 		&$log					What it was asked, as it was asked
 *	@param		callable|null	$holds			( array $asked ): mixed - what it answers; null: it holds nothing and answers null
 *
 *	@return 	void
 */
function hooksHold( array &$appData, array &$log, ?callable $holds = null ): void {

	hooksSilence( $appData, \Nino\Modules\Files::HELD_HOOK );
	hooksListen( $appData, \Nino\Modules\Files::HELD_HOOK, static function( array &$asked ) use ( $holds ): mixed {

		if( $holds === null )
			return null;

		return $holds( $asked );
	}, $log );
}

/**
 *	What a listener says that holds a change, with the sentence
 *
 *	@param		string		$why
 *
 *	@return 	callable
 */
function hooksSays( mixed $why ): callable {

	return static function( array &$asked ) use ( $why ): void {
		$asked['held'] = true;
		$asked['why'] = $why;
	};
}

filesWorkbench( 'admin' );
$log = [];

// --- A file: delete
$one = filesMake( $appData, $room['id'], 'One.mp3', 'ONE-BYTES' );
hooksHold( $appData, $log, hooksSays( "  Approved\t by\n the \x07office\u{202E}  " ) );
$counted = 0;
$answer = $files::deleteFile( $appData, $one['id'] );
check( 'a file that a listener holds is not deleted: the answer is held, the entry and the bytes are there, and nobody is told that a file was deleted',
	$answer === 'held' && $store::file( $appData, $one['id'] ) === $one && filesBytes( $appData, $one ) === true && $counted === 0 );
check( 'after a question the flag that says one is being heard is gone and the index takes a write as before',
	isset( $appData['./nino/files/asking'] ) === false && is_array( $store::addFolder( $appData, 'flagged', 'Flagged' ) ) === true && $store::folders( $appData, 'flagged' ) !== [] );
foreach( $store::folders( $appData, 'flagged' ) as $each )
	$store::deleteFolder( $appData, $each['id'] );
check( '...what is asked is the operation delete, the entry as the index has it, its folder, and nothing for the other fields - held false and no sentence yet',
	count( $log ) === 1 && array_keys( $log[0] ) === [ 'op', 'file', 'folder', 'to', 'name', 'held', 'why' ] && $log[0]['op'] === 'delete' && $log[0]['file'] === $one && $log[0]['folder'] === $store::folder( $appData, $room['id'] ) && $log[0]['to'] === '' && $log[0]['name'] === '' && $log[0]['held'] === false && $log[0]['why'] === '' );
check( '...the sentence of the listener is passed on as it is told by veto(): control characters out, a format character out, blanks run together',
	$files::veto( $appData ) === [ 'op' => 'delete', 'why' => 'Approved by the office' ] );

$sentence = [];

foreach( [ 'a sentence of more than 300 characters' => str_repeat( 'ä', 400 ), 'no text (a list)' => [ 'x' ], 'no text (a number)' => 7, 'blanks' => " \t\n ", 'a null byte and bytes that are no utf-8' => "Held\0 by \xC3\x28 us" ] as $kind => $why ) {
	hooksHold( $appData, $log, hooksSays( $why ) );
	$files::deleteFile( $appData, $one['id'] );
	$sentence[$kind] = $files::veto( $appData )['why'] ?? null;
}

check( '...a sentence is cut to 300 characters - counted as characters - and what is no text, or only blanks, is no sentence at all; bytes that are no utf-8 are replaced and a null byte is gone',
	mb_strlen( $sentence['a sentence of more than 300 characters'], 'UTF-8' ) === 300 && $sentence['no text (a list)'] === '' && $sentence['no text (a number)'] === '' && $sentence['blanks'] === '' && str_contains( $sentence['a null byte and bytes that are no utf-8'], "\0" ) === false
	&& mb_check_encoding( $sentence['a null byte and bytes that are no utf-8'], 'UTF-8' ) === true && str_starts_with( $sentence['a null byte and bytes that are no utf-8'], 'Held' ) === true );

// The panel says it: a 409, with the code of the held change and the sentence as its one param
hooksHold( $appData, $log, hooksSays( 'Approved by the office' ) );
$panel = [ \Nino\Admin\Admin::class, 'handlePost' ];
$said = ninoCall( $appData, $panel, [ 'id' => $one['id'] ], 'files/delete' );
check( 'the panel answers the deletion of a file that is held with a 409 - the code files_held and the sentence as the param - and the file stays',
	$said[0] === 409 && $said[1]['code'] === 'files_held' && $said[1]['params'] === [ 'Approved by the office' ] && isset( $said[1]['field'] ) === false && $store::file( $appData, $one['id'] ) === $one && filesBytes( $appData, $one ) === true );
hooksHold( $appData, $log, hooksSays( '' ) );
$saidNone = ninoCall( $appData, $panel, [ 'id' => $one['id'] ], 'files/delete' );
check( '...a listener that holds it with no sentence is a 409 with the code files_held_none and no param, and the sentence of both codes is there in both languages',
	$saidNone[0] === 409 && $saidNone[1]['code'] === 'files_held_none' && isset( $saidNone[1]['params'] ) === false && array_filter( [ 'en_US', 'de_DE' ], static fn( string $locale ): bool => trim( (string) ( \Nino\Admin\Admin::textFills( $GLOBALS['appData'], '/features/Files/text', $locale )['[[/_admin/error/files_held_none]]'] ?? '' ) ) === ''
		|| trim( (string) ( \Nino\Admin\Admin::textFills( $GLOBALS['appData'], '/features/Files/text', $locale )['[[/_admin/error/files_held]]'] ?? '' ) ) === '' ) === [] );

hooksHold( $appData, $log );
$counted = 0;
$gone = $files::deleteFile( $appData, $one['id'] );
check( 'a listener that holds nothing lets the file go: the entry and the bytes are gone, the callback /files/delete is told once, and veto() has nothing to say',
	is_array( $gone ) === true && $gone['id'] === $one['id'] && $store::file( $appData, $one['id'] ) === null && filesBytes( $appData, $one ) === false && $counted === 1 && $files::veto( $appData ) === null );

// --- A file: remove
$two = filesMake( $appData, $room['id'], 'Two.mp3', 'TWO-BYTES' );
hooksHold( $appData, $log, hooksSays( 'No' ) );
$log = [];
$held = $files::removeFile( $appData, $two['id'] );
check( 'a file that is held keeps its bytes on the server when it is asked to be removed: held, the entry has no gone, the bytes are there - the operation asked is remove',
	$held === 'held' && isset( $store::file( $appData, $two['id'] )['gone'] ) === false && filesBytes( $appData, $two ) === true && count( $log ) === 1 && $log[0]['op'] === 'remove' && $log[0]['file'] === $two );
hooksHold( $appData, $log );
$removed = $files::removeFile( $appData, $two['id'] );
hooksHold( $appData, $log, hooksSays( 'No' ) );
$log = [];
$repeated = $files::removeFile( $appData, $two['id'] );
check( 'a file whose bytes are removed already is not asked about a second time - the answer is as it was, with changed false - and one that is removed with nothing holding it has no bytes left',
	is_array( $removed ) === true && $removed['changed'] === true && is_array( $repeated ) === true && $repeated['changed'] === false && $log === [] && filesBytes( $appData, $two ) === false );

// --- A folder: delete, with its files
$box = $store::addFolder( $appData, 'held', 'Box' );
$b1 = filesMake( $appData, $box['id'], 'B1.mp3', 'B1' );
$b2 = filesMake( $appData, $box['id'], 'B2.mp3', 'B2', [ 'kind' => 'owner', 'id' => '' ], false );
$b3 = filesMake( $appData, $box['id'], 'B3.mp3', 'B3' );
$store::removeBytes( $appData, $b3['id'] );
$order = array_keys( array_filter( $store::read( $appData )['files'], static fn( array $file ): bool => $file['folder'] === $GLOBALS['box']['id'] ) );
hooksHold( $appData, $log );
$log = [];
$counted = 0;
$files::deleteFolder( $appData, $box['id'], true );
hooksHold( $appData, $log, static function( array &$asked ) use ( $b2 ): void { if( ( $asked['file']['id'] ?? '' ) === $b2['id'] ) { $asked['held'] = true; $asked['why'] = 'B2 stays'; } } );
$log = [];
$held = $files::deleteFolder( $appData, $box['id'] );
check( 'a folder is asked about first - folder-delete, with no file - and then each file in it, delete, in the order of the index, the one whose bytes were removed too; the first that is held ends it, and nothing is deleted: the folder, the three entries and the bytes of two',
	$held === 'held' && array_column( $log, 'op' ) === [ 'folder-delete', 'delete', 'delete' ] && $log[0]['file'] === null && $log[0]['folder']['id'] === $box['id'] && array_column( array_slice( $log, 1 ), 'file' ) === array_map( static fn( string $id ): array => $GLOBALS['store']::file( $GLOBALS['appData'], $id ), array_slice( $order, 0, 2 ) )
	&& $files::veto( $appData ) === [ 'op' => 'delete', 'why' => 'B2 stays' ] && $store::folder( $appData, $box['id'] ) !== null && count( $store::files( $appData, $box['id'] ) ) === 3 && filesBytes( $appData, $b1 ) === true && filesBytes( $appData, $b2 ) === true && $counted === 0 );
$panelHeld = ninoCall( $appData, $panel, [ 'id' => $box['id'] ], 'files/folder/delete' );
check( '...the panel says a folder that cannot be deleted the same way, a 409 with the sentence', $panelHeld[0] === 409 && $panelHeld[1]['code'] === 'files_held' && $panelHeld[1]['params'] === [ 'B2 stays' ] );

hooksHold( $appData, $log, hooksSays( 'The folder stays' ) );
$log = [];
$heldFolder = $files::deleteFolder( $appData, $box['id'] );
check( 'a listener that holds the folder itself is asked once, before the files, and nothing else', $heldFolder === 'held' && array_column( $log, 'op' ) === [ 'folder-delete' ] && $store::folder( $appData, $box['id'] ) !== null );

hooksHold( $appData, $log );
$notEmpty = $files::deleteFolder( $appData, $box['id'], true );
$log = [];
hooksHold( $appData, $log, hooksSays( 'never asked' ) );
$notEmptyAsked = $files::deleteFolder( $appData, $box['id'], true );
check( 'a folder with files in it is not deleted with $onlyEmpty - notempty, nothing changes, and a listener is not asked about a folder that is not going', $notEmpty === 'notempty' && $notEmptyAsked === 'notempty' && $log === [] && count( $store::files( $appData, $box['id'] ) ) === 3 );

hooksHold( $appData, $log );
$counted = 0;
$deleted = $files::deleteFolder( $appData, $box['id'] );
check( 'a folder that nothing holds is deleted with its files, each told to /files/delete after the deletion, the bytes gone with the entries',
	$deleted === [ 'deleted' => 3 ] && $counted === 3 && $store::folder( $appData, $box['id'] ) === null && $store::files( $appData, $box['id'] ) === [] && filesBytes( $appData, $b1 ) === false && filesBytes( $appData, $b2 ) === false );

// --- A folder with nothing in it
$empty = $store::addFolder( $appData, 'held', 'Empty' );
hooksHold( $appData, $log, hooksSays( 'Stays' ) );
$log = [];
$heldEmpty = $files::deleteFolder( $appData, $empty['id'], true );
hooksHold( $appData, $log );
$goesEmpty = $files::deleteFolder( $appData, $empty['id'], true );
check( 'an empty folder is deleted with $onlyEmpty and asked about first - held where a listener holds it - and the answer says that no file went with it; a folder nobody has is unknown',
	$heldEmpty === 'held' && $goesEmpty === [ 'deleted' => 0 ] && $store::folder( $appData, $empty['id'] ) === null && $files::deleteFolder( $appData, $empty['id'], true ) === 'unknown' && $files::deleteFolder( $appData, '../x', true ) === 'unknown' );
$keeps = $store::addFolder( $appData, 'held', 'Keeps' );
$kept = filesMake( $appData, $keeps['id'], 'Kept.mp3', 'KEPT' );
$files::removeFile( $appData, $kept['id'] );
check( 'a file whose bytes were removed from the server is an entry in the folder: the folder with it is not empty', $files::deleteFolder( $appData, $keeps['id'], true ) === 'notempty' && $store::file( $appData, $kept['id'] ) !== null );
$files::deleteFolder( $appData, $keeps['id'] );
check( 'without the permission of the panel the answer is denied, whatever the arguments, for every operation of the owner that asks it',
	( static function() use ( &$appData, $files, $room, $annex, $other ): bool {

		filesWorkbench( 'plain' );
		$entry = filesMake( $appData, $room['id'], 'Denied.mp3', 'DENIED' );
		$all = [ $files::deleteFolder( $appData, $room['id'], true ), $files::moveFile( $appData, $entry['id'], $annex['id'] ), $files::copyFile( $appData, $entry['id'], $annex['id'], 'Copy.mp3' ), $files::renameFile( $appData, $entry['id'], 'Other.mp3' ),
			$files::writeFile( $appData, $entry['id'], 'x' ), $files::createTextFile( $appData, $room['id'], 'a.txt' ), $files::moveFolder( $appData, $room['id'], 'elsewhere' ), $files::renameFolder( $appData, $room['id'], 'Renamed' ) ];
		filesWorkbench( 'admin' );
		$files::deleteFile( $appData, $entry['id'] );

		return $all === array_fill( 0, 8, 'denied' );
	} )() );

// --- A file: move, rename and the rest of what change() does
$song = filesMake( $appData, $room['id'], 'Song.03.mp3', 'SONG-BYTES', [ 'kind' => 'member', 'id' => $ada['id'] ], false );
hooksHold( $appData, $log, hooksSays( 'Held' ) );
$log = [];
$visible = $files::change( $appData, $song['id'], [ 'visible' => true, 'final' => true ], false );
check( 'a change of whether a file is shown and of the mark final asks nobody - neither is a change the question is about', is_array( $visible ) === true && $visible['file']['visible'] === true && $visible['file']['final'] === true && $log === [] );
$files::change( $appData, $song['id'], [ 'visible' => false, 'final' => false ] );

$log = [];
$moveHeld = $files::change( $appData, $song['id'], [ 'folder' => $annex['id'] ] );
check( 'the move of a file into another folder of its group, which change() makes, is asked as move: the file as it is, the folder it leaves, the id of the folder it goes to - and a veto leaves it where it was',
	$moveHeld === 'held' && count( $log ) === 1 && $log[0]['op'] === 'move' && $log[0]['file'] === $song && $log[0]['folder']['id'] === $room['id'] && $log[0]['to'] === $annex['id'] && $log[0]['name'] === ''
	&& $store::file( $appData, $song['id'] )['folder'] === $room['id'] && $files::veto( $appData ) === [ 'op' => 'move', 'why' => 'Held' ] );
$log = [];
$moveSame = $files::change( $appData, $song['id'], [ 'folder' => $room['id'], 'visible' => true ] );
$moveRefused = [ 'another group' => $files::change( $appData, $song['id'], [ 'folder' => $other['id'] ] ), 'nobody\'s folder' => $files::change( $appData, $song['id'], [ 'folder' => 'ffffffffffff' ] ) ];
check( 'a move into the folder the file is in is no move, and a move that is refused for what it is - another group, no such folder - is refused as it was, before anybody is asked',
	is_array( $moveSame ) === true && $moveSame['file']['visible'] === true && $moveRefused === [ 'another group' => 'folder', 'nobody\'s folder' => 'folder' ] && $log === [] );
$files::change( $appData, $song['id'], [ 'visible' => false ] );

$log = [];
$renameHeld = $files::change( $appData, $song['id'], [ 'name' => '  Renamed.04.mp3 ' ] );
check( 'a new name is asked as rename - with the file as it is and the name as it will be kept - and a veto keeps the old name',
	$renameHeld === 'held' && count( $log ) === 1 && $log[0]['op'] === 'rename' && $log[0]['file'] === $song && $log[0]['name'] === 'Renamed.04.mp3' && $log[0]['to'] === '' && $log[0]['folder']['id'] === $room['id'] && $store::file( $appData, $song['id'] )['name'] === 'Song.03.mp3' );
$log = [];
$same = $files::change( $appData, $song['id'], [ 'name' => ' Song.03.mp3 ' ] );
$bad = [ 'a name that is none' => $files::change( $appData, $song['id'], [ 'name' => '..' ] ), 'another extension' => $files::change( $appData, $song['id'], [ 'name' => 'Song.03.wav' ] ), 'a version that is none' => $files::change( $appData, $song['id'], [ 'name' => 'Song.mp3' ] ) ];
check( 'the name the file has is no change and the names that are refused - none, another extension, no version where there was one - are refused as they were, and nobody is asked about either',
	is_array( $same ) === true && $bad === [ 'a name that is none' => 'name', 'another extension' => 'ext', 'a version that is none' => 'version' ] && $log === [] );

// Name and folder together are one write: every refusal first, then the questions, and a veto of either - or a refusal of the folder - leaves the name and the folder as they were
hooksHold( $appData, $log, static function( array &$asked ): void { if( $asked['op'] === 'move' ) { $asked['held'] = true; $asked['why'] = 'Not there'; } } );
$log = [];
$both = $files::change( $appData, $song['id'], [ 'name' => 'Both.03.mp3', 'folder' => $annex['id'] ] );
$kept = $store::file( $appData, $song['id'] );
check( 'a change with a name and a folder is asked as rename and as move in one write: where the move is held the answer is held, and the file has the name it had and is where it was',
	$both === 'held' && array_column( $log, 'op' ) === [ 'rename', 'move' ] && $kept['name'] === 'Song.03.mp3' && $kept['folder'] === $room['id'] && $files::veto( $appData ) === [ 'op' => 'move', 'why' => 'Not there' ] );
hooksHold( $appData, $log, static function( array &$asked ): void { if( $asked['op'] === 'rename' ) { $asked['held'] = true; $asked['why'] = 'Not renamed'; } } );
$log = [];
$both = $files::change( $appData, $song['id'], [ 'name' => 'Both.03.mp3', 'folder' => $annex['id'], 'visible' => false ] );
$kept = $store::file( $appData, $song['id'] );
check( 'a change whose rename is held asks nothing about the move and changes nothing - not the folder, not whether the file is shown',
	$both === 'held' && array_column( $log, 'op' ) === [ 'rename' ] && $kept['name'] === 'Song.03.mp3' && $kept['folder'] === $room['id'] && $kept['visible'] === $song['visible'] );
hooksHold( $appData, $log );
$log = [];
$noFolder = $files::change( $appData, $song['id'], [ 'name' => 'Both.03.mp3', 'folder' => 'ffffffffffff' ] );
$kept = $store::file( $appData, $song['id'] );
check( 'a change with a name and a folder that is refused is refused whole: the name stays and nobody is asked',
	$noFolder === 'folder' && $log === [] && $kept['name'] === 'Song.03.mp3' );
$done = $files::change( $appData, $song['id'], [ 'name' => 'Both.03.mp3', 'folder' => $annex['id'] ] );
check( 'a change with a name and a folder that nothing holds makes both',
	is_array( $done ) === true && $done['file']['name'] === 'Both.03.mp3' && $done['file']['folder'] === $annex['id'] && $done['file']['id'] === $song['id'] );
$files::change( $appData, $song['id'], [ 'name' => 'Song.03.mp3', 'folder' => $room['id'] ] );
hooksHold( $appData, $log );
$files::deleteFile( $appData, $song['id'] );

// --- renameFolder
hooksHold( $appData, $log, hooksSays( 'Folder held' ) );
$log = [];
$folderHeld = $files::renameFolder( $appData, $annex['id'], '  Annex 2 ' );
$folderSame = $files::renameFolder( $appData, $annex['id'], ' Annex ' );
check( 'a folder that is renamed is asked as folder-rename - the folder as it is, no file, and the cleaned name - and a veto keeps the name; the name it has is no rename and asks nobody',
	$folderHeld === 'held' && count( $log ) === 1 && $log[0]['op'] === 'folder-rename' && $log[0]['file'] === null && $log[0]['folder'] === $store::folder( $appData, $annex['id'] ) && $log[0]['name'] === 'Annex 2' && $store::folder( $appData, $annex['id'] )['name'] === 'Annex'
	&& is_array( $folderSame ) === true && $folderSame['name'] === 'Annex' && count( $log ) === 1 && $files::renameFolder( $appData, $annex['id'], '' ) === 'empty' && $files::renameFolder( $appData, $annex['id'], str_repeat( 'x', 81 ) ) === 'long' && count( $log ) === 1 );
hooksHold( $appData, $log );
$renamedFolder = $files::renameFolder( $appData, $annex['id'], 'Annex 2' );
check( 'a folder that nothing holds is renamed', is_array( $renamedFolder ) === true && $renamedFolder['name'] === 'Annex 2' && $files::renameFolder( $appData, 'ffffffffffff', 'x' ) === 'unknown' );
$files::renameFolder( $appData, $annex['id'], 'Annex' );

// --- moveFile
$mv = filesMake( $appData, $room['id'], 'Mv.mp3', 'MV-BYTES', [ 'kind' => 'member', 'id' => $ada['id'] ], false );
hooksHold( $appData, $log, hooksSays( 'Stays in the room' ) );
$log = [];
$moveFile = $files::moveFile( $appData, $mv['id'], $other['id'] );
check( 'moveFile - which takes a folder of any group, as the data layer does - is asked as move before the entry moves, with the id of the folder the file goes to - and a veto leaves the file, the sender and the bytes',
	$moveFile === 'held' && count( $log ) === 1 && $log[0]['op'] === 'move' && $log[0]['to'] === $other['id'] && $log[0]['folder']['id'] === $room['id'] && $log[0]['file'] === $mv && $store::file( $appData, $mv['id'] ) === $mv && filesBytes( $appData, $mv ) === true );
$log = [];
$sameFolder = $files::moveFile( $appData, $mv['id'], $room['id'] );
$refused = [ 'no such file' => $files::moveFile( $appData, 'ffffffffffff', $room['id'] ), 'an id that is none' => $files::moveFile( $appData, '../x', $room['id'] ), 'no such folder' => $files::moveFile( $appData, $mv['id'], 'ffffffffffff' ), 'a folder that is none' => $files::moveFile( $appData, $mv['id'], '' ) ];
check( 'a move into the folder the file is in is answered as it is and asks nobody - and the refusals are the ones of the data layer: unknown, folder',
	is_array( $sameFolder ) === true && $sameFolder['file'] === $mv && $sameFolder['before'] === $mv && $log === [] && $refused === [ 'no such file' => 'unknown', 'an id that is none' => 'unknown', 'no such folder' => 'folder', 'a folder that is none' => 'folder' ] );
hooksHold( $appData, $log );
$moved = $files::moveFile( $appData, $mv['id'], $other['id'] );
check( 'a move that nothing holds puts the file into the folder of another group - its id, bytes and visibility stay and the owner is its sender afterwards',
	is_array( $moved ) === true && $moved['file']['folder'] === $other['id'] && $moved['before']['folder'] === $room['id'] && $moved['file']['by'] === [ 'kind' => 'owner', 'id' => '' ] && $moved['file']['visible'] === false && filesBytes( $appData, $moved['file'] ) === true && $moved['file']['id'] === $mv['id'] );

// --- renameFile
$rn = filesMake( $appData, $room['id'], 'Rn.03.mp3', 'RN-BYTES' );
hooksHold( $appData, $log, hooksSays( 'Name stays' ) );
$log = [];
$renameFile = $files::renameFile( $appData, $rn['id'], 'Rn.04.mp3' );
$noRename = [ 'the name it has' => $files::renameFile( $appData, $rn['id'], 'Rn.03.mp3' ), 'none' => $files::renameFile( $appData, $rn['id'], '..' ), 'another extension' => $files::renameFile( $appData, $rn['id'], 'Rn.03.wav' ), 'no version' => $files::renameFile( $appData, $rn['id'], 'Rn.mp3' ), 'no file' => $files::renameFile( $appData, 'ffffffffffff', 'Rn.mp3' ) ];
check( 'renameFile is asked as rename with the name it will be kept under and a veto keeps the old one; the name it has is answered as it is and the refusals - name, ext, version, unknown - are the data layer\'s, none of them asked',
	$renameFile === 'held' && count( $log ) === 1 && $log[0]['op'] === 'rename' && $log[0]['name'] === 'Rn.04.mp3' && $log[0]['file'] === $rn && $store::file( $appData, $rn['id'] )['name'] === 'Rn.03.mp3'
	&& is_array( $noRename['the name it has'] ) === true && $noRename['none'] === 'name' && $noRename['another extension'] === 'ext' && $noRename['no version'] === 'version' && $noRename['no file'] === 'unknown' );
hooksHold( $appData, $log );
$renamed = $files::renameFile( $appData, $rn['id'], ' Rn.04.mp3 ' );
check( 'a rename that nothing holds changes the name and nothing else - before says what it was', is_array( $renamed ) === true && $renamed['file']['name'] === 'Rn.04.mp3' && $renamed['before']['name'] === 'Rn.03.mp3' && $renamed['file']['folder'] === $rn['folder'] && $renamed['file']['sha256'] === $rn['sha256'] );

// --- copyFile: a new file, nobody is asked
hooksHold( $appData, $log, hooksSays( 'Held' ) );
$log = [];
$copy = $files::copyFile( $appData, $rn['id'], $other['id'], 'Copy.04.mp3' );
check( 'copyFile makes a new file - the owner\'s, visible as the original is, with a new id and the same bytes - and asks nobody',
	is_array( $copy ) === true && $copy['id'] !== $rn['id'] && $copy['folder'] === $other['id'] && $copy['by'] === [ 'kind' => 'owner', 'id' => '' ] && $copy['visible'] === true && $copy['sha256'] === $rn['sha256'] && file_get_contents( (string) $store::path( $appData, $copy['id'] ) ) === 'RN-BYTES' && $log === [] );
check( '...the refusals are the data layer\'s: unknown, folder, name, ext, gone',
	[ $files::copyFile( $appData, 'ffffffffffff', $other['id'], 'x.mp3' ), $files::copyFile( $appData, $rn['id'], 'ffffffffffff', 'x.mp3' ), $files::copyFile( $appData, $rn['id'], $other['id'], '..' ), $files::copyFile( $appData, $rn['id'], $other['id'], 'x.wav' ) ] === [ 'unknown', 'folder', 'name', 'ext' ]
	&& ( static function() use ( &$appData, $files, $store, $copy, $other, &$log ): bool { hooksHold( $appData, $log ); $files::removeFile( $appData, $copy['id'] ); return $files::copyFile( $appData, $copy['id'], $other['id'], 'Gone.04.mp3' ) === 'gone'; } )() );

// --- writeFile: other bytes under the id of the file
$txt = filesMake( $appData, $room['id'], 'Notes.txt', 'FIRST' );
$store::changeFile( $appData, $txt['id'], [ 'visible' => true ] );
hooksHold( $appData, $log, hooksSays( 'Bytes stay' ) );
$log = [];
$written = $files::writeFile( $appData, $txt['id'], 'SECOND TEXT' );
$staysAsWas = file_get_contents( (string) $store::path( $appData, $txt['id'] ) ) === 'FIRST' && $store::file( $appData, $txt['id'] )['sha256'] === hash( 'sha256', 'FIRST' ) && $store::file( $appData, $txt['id'] )['size'] === 5;
$leftBehind = glob( \Nino\Filesystem::path( $appData, '/data/files/.upload' ). '/*.part' ) ?: [];
check( 'writeFile is asked as write, with the file as it is, after the checks and before the bytes go over the old - and a veto leaves the bytes, the size and the sha256 as they were, and no part of the attempt on the disk',
	$written === 'held' && count( $log ) === 1 && $log[0]['op'] === 'write' && $log[0]['file']['id'] === $txt['id'] && $log[0]['to'] === '' && $log[0]['name'] === '' && $staysAsWas === true && $leftBehind === [] );
$log = [];
$changed = $files::writeFile( $appData, $txt['id'], 'SECOND TEXT', hash( 'sha256', 'something else' ) );
$unknown = $files::writeFile( $appData, 'ffffffffffff', 'x' );
check( 'a file that has another sha256 than the caller read is not written - changed - and an unknown one is unknown: neither is asked', $changed === 'changed' && $unknown === 'unknown' && $log === [] );
hooksHold( $appData, $log );
$written = $files::writeFile( $appData, $txt['id'], 'SECOND TEXT', hash( 'sha256', 'FIRST' ) );
check( 'a write that nothing holds puts the bytes over the old ones - size, sha256 and the day follow, the name, the folder, the sender and whether it is visible stay - and before says what it was',
	is_array( $written ) === true && file_get_contents( (string) $store::path( $appData, $txt['id'] ) ) === 'SECOND TEXT' && $written['file']['size'] === 11 && $written['file']['sha256'] === hash( 'sha256', 'SECOND TEXT' ) && $written['before']['size'] === 5
	&& $written['file']['name'] === 'Notes.txt' && $written['file']['visible'] === true && $written['file']['folder'] === $room['id'] );
$files::removeFile( $appData, $txt['id'] );
check( 'a file whose bytes were removed has nothing to write over: gone', $files::writeFile( $appData, $txt['id'], 'x' ) === 'gone' );

// --- moveFolder
$wander = $store::addFolder( $appData, 'held', 'Wander' );
$store::markUpload( $appData, $wander['id'], true );
$w1 = filesMake( $appData, $wander['id'], 'W1.mp3', 'W1', [ 'kind' => 'member', 'id' => $ada['id'] ] );
$w2 = filesMake( $appData, $wander['id'], 'W2.mp3', 'W2' );
hooksHold( $appData, $log, static function( array &$asked ) use ( $w2 ): void { if( ( $asked['file']['id'] ?? '' ) === $w2['id'] ) { $asked['held'] = true; $asked['why'] = 'W2 stays'; } } );
$log = [];
$moveFolder = $files::moveFolder( $appData, $wander['id'], 'elsewhere' );
check( 'a folder that is moved to another group is asked as folder-move - with the group it goes to - and then each of its files as move, to the id of the folder, which does not change; a veto of the second leaves the folder in its group, with its mark and its files and the sender of each',
	$moveFolder === 'held' && array_column( $log, 'op' ) === [ 'folder-move', 'move', 'move' ] && $log[0]['to'] === 'elsewhere' && $log[0]['file'] === null && $log[0]['folder']['group'] === 'held' && $log[1]['to'] === $wander['id'] && $log[1]['file']['id'] === $w1['id'] && $log[2]['file']['id'] === $w2['id']
	&& $store::folder( $appData, $wander['id'] )['group'] === 'held' && $store::folder( $appData, $wander['id'] )['upload'] === true && $store::file( $appData, $w1['id'] )['by'] === [ 'kind' => 'member', 'id' => $ada['id'] ] );
$log = [];
$sameGroup = $files::moveFolder( $appData, $wander['id'], 'held' );
$badGroup = [ 'no slug' => $files::moveFolder( $appData, $wander['id'], 'Not A Slug' ), 'empty' => $files::moveFolder( $appData, $wander['id'], '' ), 'no folder' => $files::moveFolder( $appData, 'ffffffffffff', 'elsewhere' ) ];
check( 'a folder moved to the group it is in is answered as it is, and a group that is no slug, and a folder nobody has, are refused as they are - none of them asked',
	is_array( $sameGroup ) === true && $sameGroup['group'] === 'held' && $badGroup === [ 'no slug' => 'group', 'empty' => 'group', 'no folder' => 'unknown' ] && $log === [] );
hooksHold( $appData, $log );
$wandered = $files::moveFolder( $appData, $wander['id'], 'elsewhere' );
check( 'a folder that nothing holds goes to the other group, with its files under the ids they had: the mark of the upload folder is off - the group may have one - and the file a member put there is the owner\'s at present',
	is_array( $wandered ) === true && $wandered['group'] === 'elsewhere' && $wandered['upload'] === false && $store::file( $appData, $w1['id'] )['by'] === [ 'kind' => 'owner', 'id' => '' ] && $store::file( $appData, $w1['id'] )['folder'] === $wander['id']
	&& $store::file( $appData, $w2['id'] )['by'] === [ 'kind' => 'owner', 'id' => '' ] && filesBytes( $appData, $w1 ) === true && $store::used( $appData, 'elsewhere' ) >= 4 );
\Nino\Features::saveSettings( $appData, 'files', [ 'quota' => 1 ] );
$big = $store::addFolder( $appData, 'held', 'Big' );
$fat = filesMake( $appData, $big['id'], 'Fat.mp3', str_repeat( 'F', 600000 ) );
$fat2 = filesMake( $appData, $big['id'], 'Fat2.mp3', str_repeat( 'G', 600000 ) );
$tooBig = $files::moveFolder( $appData, $big['id'], 'elsewhere' );
\Nino\Features::saveSettings( $appData, 'files', [ 'quota' => 0 ] );
check( 'a group takes a folder of files only where it has room for them - quota - decided inside the write: the folder and its files stay', $tooBig === 'quota' && $store::folder( $appData, $big['id'] )['group'] === 'held' );

// --- createTextFile
hooksHold( $appData, $log, hooksSays( 'Held' ) );
$log = [];
$made = $files::createTextFile( $appData, $room['id'], 'ToDo' );
$madeMd = $files::createTextFile( $appData, $room['id'], 'Readme.md' );
check( 'createTextFile makes an empty file - a name with no dot is a txt - hidden, the owner\'s, with its bytes on the disk and the sha256 of nothing; nobody is asked',
	is_array( $made ) === true && $made['name'] === 'ToDo.txt' && $made['ext'] === 'txt' && $made['size'] === 0 && $made['visible'] === false && $made['by'] === [ 'kind' => 'owner', 'id' => '' ] && $made['sha256'] === hash( 'sha256', '' ) && $made['mime'] === 'text/plain'
	&& is_file( (string) $store::path( $appData, $made['id'] ) ) === true && filesize( (string) $store::path( $appData, $made['id'] ) ) === 0 && is_array( $madeMd ) === true && $madeMd['ext'] === 'md' && $log === [] && $store::file( $appData, $made['id'] ) === $made );
$refusals = [ 'a name that is taken, in another case' => $files::createTextFile( $appData, $room['id'], 'TODO.TXT' ), 'an extension that is no text file' => $files::createTextFile( $appData, $room['id'], 'Song.mp3' ), 'a name that is none' => $files::createTextFile( $appData, $room['id'], '..' ),
	'no such folder' => $files::createTextFile( $appData, 'ffffffffffff', 'a.txt' ), 'a folder that is none' => $files::createTextFile( $appData, '../x', 'a.txt' ) ];
check( '...a name the folder has in any case is taken, a type that is no txt or md is refused, and so are a name that is none and a folder that is not there - the bytes of a refused file are not left',
	$refusals === [ 'a name that is taken, in another case' => 'taken', 'an extension that is no text file' => 'type', 'a name that is none' => 'name', 'no such folder' => 'folder', 'a folder that is none' => 'folder' ]
	&& count( glob( \Nino\Filesystem::path( $appData, '/data/files' ). '/*.txt' ) ?: [] ) === count( array_filter( $store::read( $appData )['files'], static fn( array $file ): bool => $file['ext'] === 'txt' && isset( $file['gone'] ) === false ) ) );
\Nino\Features::saveSettings( $appData, 'files', [ 'types' => [ 'mp3' ] ] );
$typeOff = $files::createTextFile( $appData, $room['id'], 'Off.txt' );
\Nino\Features::saveSettings( $appData, 'files', [ 'types' => (array) \Nino\Features::manifest( $dir )['settings']['types']['default'] ] );
check( '...and a txt that the setting types does not list is refused as well', $typeOff === 'type' );
hooksHold( $appData, $log );

// --- What a listener has to answer for a change to go: fail closed
$victim = filesMake( $appData, $room['id'], 'Victim.mp3', 'VICTIM' );
$probeHeld = static function( callable $listener ) use ( &$appData, $files, &$victim, $store ): array {

	hooksSilence( $appData, \Nino\Modules\Files::HELD_HOOK );
	ninoWarnings();
	$log = [];
	\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Files::HELD_HOOK, static function( array &$appData, array &$asked ) use ( $listener, &$log ): mixed {
		$log[] = $asked;
		return $listener( $asked );
	} );
	$answer = $files::removeFile( $appData, $victim['id'] );
	$said = ninoWarnings();
	hooksSilence( $appData, \Nino\Modules\Files::HELD_HOOK );

	return [ $answer, $said, count( $log ), isset( $appData['./nino/files/asking'] ) ];
};

$heldCases = [
	'says nothing (null)'															=> [ static function( array &$asked ): mixed { return null; }, false, false ],
	'sets held to false'															=> [ static function( array &$asked ): mixed { $asked['held'] = false; return null; }, false, false ],
	'returns the array with held false'								=> [ static function( array &$asked ): mixed { return $asked; }, false, false ],
	'sets held to true'																=> [ static function( array &$asked ): mixed { $asked['held'] = true; return null; }, true, false ],
	'returns the array with held true'								=> [ static function( array &$asked ): mixed { return [ 'held' => true ] + $asked; }, true, false ],
	'returns true'																		=> [ static function( array &$asked ): mixed { return true; }, true, true ],
	'returns false'																		=> [ static function( array &$asked ): mixed { return false; }, true, true ],
	'returns a string'																=> [ static function( array &$asked ): mixed { return 'no'; }, true, true ],
	'returns an array without held'										=> [ static function( array &$asked ): mixed { return [ 'op' => 'remove' ]; }, true, true ],
	'sets held to "no"'																=> [ static function( array &$asked ): mixed { $asked['held'] = 'no'; return null; }, true, true ],
	'sets held to 0'																	=> [ static function( array &$asked ): mixed { $asked['held'] = 0; return null; }, true, true ],
	'sets held to null'																=> [ static function( array &$asked ): mixed { $asked['held'] = null; return null; }, true, true ],
	'throws an exception'															=> [ static function( array &$asked ): mixed { throw new RuntimeException( 'secret ada@example.org Victim.mp3' ); }, true, true ],
	'throws an error'																	=> [ static function( array &$asked ): mixed { return intdiv( 1, 0 ); }, true, true ],
];

foreach( $heldCases as $kind => [ $listener, $holds, $warns ] ) {

	[ $answer, $said, $asked, $asking ] = $probeHeld( $listener );
	check( "a listener that $kind: the file is ". ( $holds === true ? 'held' : 'let go' ). ( $warns === true ? ' and a warning says so, naming neither a file nor an account' : ' and nothing is said' ). ' - and the flag that a question is being heard is gone',
		( $holds === true ? $answer === 'held' && isset( $store::file( $appData, $victim['id'] )['gone'] ) === false : is_array( $answer ) === true && $answer['changed'] === true ) && $asked === 1 && $asking === false
		&& ( $warns === false ? $said === [] : ( count( $said ) === 1 && str_contains( (string) $said[0], 'Files:' ) === true && str_contains( (string) $said[0], 'ada@example.org' ) === false && str_contains( (string) $said[0], 'secret' ) === false && str_contains( (string) $said[0], $victim['id'] ) === false && str_contains( (string) $said[0], 'Victim' ) === false ) ) );

	if( $holds === false ) {
		// Put it back for the next case: its bytes are what the next case asks about a second time
		$victim = filesMake( $appData, $room['id'], 'Victim.mp3', 'VICTIM' );
	}
}

// The first listener that holds ends it, and a listener after it is not asked - one that does not hold is passed
hooksSilence( $appData, $HELD );
$order = [];

foreach( [ 'first' => false, 'second' => true, 'third' => true ] as $name => $holds )
	\Nino\Callbacks::registerCallback( $appData, $HELD, static function( array &$appData, array &$asked ) use ( $name, $holds, &$order ): void { $order[] = $name; $asked['held'] = $holds; $asked['why'] = 'by '. $name; } );

$byOrder = $files::deleteFile( $appData, $victim['id'] );
check( 'of three listeners the first that holds ends the question - the one before it was passed, the one after it is not asked - and its sentence is the answer', $byOrder === 'held' && $order === [ 'first', 'second' ] && $files::veto( $appData ) === [ 'op' => 'delete', 'why' => 'by second' ] );
hooksSilence( $appData, $HELD );

// A veto is the veto of that call: the next change that nothing holds has none to read
hooksHold( $appData, $log );
$later = $files::renameFile( $appData, $victim['id'], 'Victim.mp3' );
check( 'veto() is the veto of the last call of an operation: after one that nothing holds there is none', is_array( $later ) === true && $files::veto( $appData ) === null );

// A request that is cut short by the kernel is no veto and no warning: the failure goes on, with the lock off and the flag gone
hooksSilence( $appData, $HELD );
\Nino\Callbacks::registerCallback( $appData, $HELD, static function( array &$appData, array &$asked ): void { \Nino\Runtime::fail( 'the request ends here' ); } );
$ended = null;
try {
	$files::deleteFile( $appData, $victim['id'] );
}
catch( \Nino\Failure $failure ) {
	$ended = $failure->getMessage();
}

hooksSilence( $appData, $HELD );
$after = $files::renameFile( $appData, $victim['id'], 'Victim 2.mp3' );
check( 'a failure the kernel throws in a listener ends the call as it ends everything - it is not taken for an answer of the listener - and the lock of the index is off and the flag is gone: the next write works',
	$ended === 'the request ends here' && isset( $appData['./nino/files/asking'] ) === false && is_array( $after ) === true && $store::file( $appData, $victim['id'] ) !== null );

// While a question is heard the index is locked and what a listener writes of it is a write that did not work: no lost update, no unlocked lock
$during = [];
$entered = false;
hooksHold( $appData, $log, static function( array &$asked ) use ( &$appData, &$during, &$entered, $store, $files, $victim, $room ): void {

	// Asked a second time by the call it makes itself, where the lock of the index does not keep it out: it answers once
	if( $entered === true )
		return;

	$entered = true;
	$before = \Nino\Filesystem::getFileContent( $appData, '/data/files.php', [] );
	$during = [ 'folder' => $store::addFolder( $appData, 'inside', 'Inside' ), 'rename' => $files::renameFolder( $appData, $room['id'], 'Renamed inside' ), 'mark' => $store::markUpload( $appData, $room['id'], true ), 'file' => $store::file( $appData, $victim['id'] )['name'],
		'delete' => $store::deleteFile( $appData, $victim['id'] ), 'folders' => count( $store::folders( $appData, 'held' ) ), 'same' => $before === \Nino\Filesystem::getFileContent( $appData, '/data/files.php', [] ) ];
	$entered = false;
} );
$outer = $files::renameFile( $appData, $victim['id'], 'Victim 3.mp3' );
check( 'a listener may read what Files holds while it is asked, and every write of the index it makes meanwhile is a write that did not work - write, or unknown for the two that change a folder, which cannot tell a lock it did not get from a folder nobody has - and changes nothing: the call that asked it goes on and writes what it was to write',
	$during['folder'] === 'write' && $during['rename'] === 'unknown' && $during['mark'] === 'unknown' && $during['delete'] === 'write' && $during['file'] === 'Victim 2.mp3' && $during['same'] === true && $during['folders'] >= 1 && is_array( $outer ) === true && $outer['file']['name'] === 'Victim 3.mp3'
	&& $store::folder( $appData, $room['id'] )['name'] === 'Room' && $store::addFolder( $appData, 'inside', 'Inside' ) !== 'write' && isset( $appData['./nino/files/asking'] ) === false );
hooksHold( $appData, $log );
$files::deleteFile( $appData, $victim['id'] );
foreach( $store::folders( $appData, 'inside' ) as $each )
	$store::deleteFolder( $appData, $each['id'] );

// --- Without a listener the data layer is asked nothing and answers what it did: the signatures keep their old callers
check( 'the data layer works with no question, as it did: deleteFolder, deleteFile, removeBytes, renameFolder, moveFile, changeFile, writeBytes and renameFile take the question as the last argument and null is none',
	( static function() use ( &$appData, $store, $room ): bool {

		$folder = $store::addFolder( $appData, 'plainlayer', 'Plain' );
		$file = filesMake( $appData, $folder['id'], 'Plain.txt', 'PLAIN' );
		$steps = [ $store::renameFile( $appData, $file['id'], 'Plain 2.txt' ), $store::writeBytes( $appData, $file['id'], 'NEW' ), $store::changeFile( $appData, $file['id'], [ 'final' => true ] ), $store::moveFile( $appData, $file['id'], $room['id'] ) ];
		$ok = count( array_filter( $steps, 'is_array' ) ) === 4 && $store::renameFolder( $appData, $folder['id'], 'Plain 2' )['name'] === 'Plain 2' && is_array( $store::removeBytes( $appData, $file['id'] ) ) && is_array( $store::deleteFile( $appData, $file['id'] ) )
			&& $store::deleteFolder( $appData, $folder['id'], true ) !== 'notempty' && $store::folder( $appData, $folder['id'] ) === null;

		return $ok;
	} )() );

// --- The uploads that are not finished, of the folders that are named
echo "\nFiles::dropParts() and Files::indexState()\n";

filesWorkbench( 'admin' );
$begin = static function( string $folder, string $name ) use ( &$appData, $files ): array {

	$bytes = str_repeat( 'x', 250 );
	$answer = $files::upload( $appData, $folder, [ 'name' => $name, 'size' => 250, 'upload' => '', 'index' => 0, 'count' => 3 ], filesPart( $appData, substr( $bytes, 0, 100 ) ) );

	return is_array( $answer ) === true && isset( $answer['part'] ) === true ? $answer['part'] : [];
};
$partsDir = \Nino\Filesystem::path( $appData, '/data/files/.upload' );
$kinds = static fn( string $upload ): array => array_values( array_filter( [ 'part', 'chunk', 'owner' ], static fn( string $kind ): bool => is_file( $GLOBALS['partsDir']. '/'. $upload. '.'. $kind ) ) );
$dropA = $store::addFolder( $appData, 'dropping', 'A' );
$dropB = $store::addFolder( $appData, 'dropping', 'B' );
$a1 = $begin( $dropA['id'], 'a1.txt' );
$a2 = \Nino\Modules\Files\Upload::receive( $appData, $dropA, [ 'name' => 'a2.txt', 'size' => 250, 'upload' => '', 'index' => 0, 'count' => 3 ], filesPart( $appData, str_repeat( 'y', 100 ) ), [ 'kind' => 'member', 'id' => $ada['id'] ], true )['part'] ?? [];
$b1 = $begin( $dropB['id'], 'b1.txt' );
file_put_contents( $partsDir. '/0123456789abcdef.part', 'nobody\'s part' );
file_put_contents( $partsDir. '/fedcba9876543210.part', 'garbage reservation' );
file_put_contents( $partsDir. '/fedcba9876543210.owner', 'not json' );
check( 'three uploads are begun, two of two accounts in a folder and one in another, each with its part, its length and its reservation', count( array_filter( [ $a1, $a2, $b1 ], static fn( array $part ): bool => $part !== [] ) ) === 3 && $kinds( $a1['upload'] ) === [ 'part', 'chunk', 'owner' ] && $kinds( $b1['upload'] ) === [ 'part', 'chunk', 'owner' ] );
$dropped = $files::dropParts( $appData, [ $dropA['id'] ] );
check( 'dropParts takes the unfinished uploads begun for the folders named - the part, the length kept beside it, the reservation - and counts the parts; the uploads of other folders, a part with no reservation and a reservation that cannot be read stay as they are',
	$dropped === 2 && $kinds( $a1['upload'] ) === [] && $kinds( $a2['upload'] ) === [] && $kinds( $b1['upload'] ) === [ 'part', 'chunk', 'owner' ] && is_file( $partsDir. '/0123456789abcdef.part' ) === true && is_file( $partsDir. '/fedcba9876543210.part' ) === true && is_file( $partsDir. '/fedcba9876543210.owner' ) === true );
check( '...a second call finds nothing; no ids, an id that is none and a list of things that are no ids name no folder - never every folder; an id of a folder nobody has names none',
	$files::dropParts( $appData, [ $dropA['id'] ] ) === 0 && $files::dropParts( $appData, [] ) === 0 && $files::dropParts( $appData, [ '', '../x', 'ffffffffffff', 7, null, [ $dropB['id'] ], '*' ] ) === 0 && $kinds( $b1['upload'] ) === [ 'part', 'chunk', 'owner' ] );
$chunk = filesPart( $appData, str_repeat( 'x', 100 ) );
$next = $files::upload( $appData, $dropB['id'], [ 'name' => 'b1.txt', 'size' => 250, 'upload' => $b1['upload'], 'index' => 1, 'count' => 3 ], $chunk );
check( '...and the upload that stayed goes on: its next chunk is taken', is_array( $next ) === true && ( $next['part']['index'] ?? -1 ) === 1 );
filesVisitor();
check( 'dropParts asks no permission: a call with nobody at the workbench takes the uploads as well - it is for what runs without a person - and the uploads of a folder that is named twice are counted once',
	$files::dropParts( $appData, [ $dropB['id'], $dropB['id'] ] ) === 1 && $kinds( $b1['upload'] ) === [] );
unlink( $partsDir. '/0123456789abcdef.part' );
unlink( $partsDir. '/fedcba9876543210.part' );
unlink( $partsDir. '/fedcba9876543210.owner' );
filesWorkbench( 'admin' );

// The index: missing, readable, unreadable - which the readers answer as an index with nothing in it
$indexPath = \Nino\Filesystem::path( $appData, '/data/files.php' );
$indexBytes = (string) file_get_contents( $indexPath );
$flush = static function() use ( &$appData ): void { unset( $appData['./nino/filesystem/cache'], $appData['./files/store/parsed'] ); };
$states = [ 'readable' => $files::indexState( $appData ) ];
rename( $indexPath, $indexPath. '.away' );
$flush();
$states['missing'] = $files::indexState( $appData );
file_put_contents( $indexPath, '<?php return 5;' );
$flush();
$states['not an array'] = $files::indexState( $appData );
$readsAsEmpty = $store::read( $appData ) === [ 'folders' => [], 'files' => [] ];
file_put_contents( $indexPath, '<?php return [ "folders" => ;' );
$flush();
$states['a file php cannot load'] = $files::indexState( $appData );
file_put_contents( $indexPath, '' );
$flush();
$states['an empty file'] = $files::indexState( $appData );
unlink( $indexPath );
rename( $indexPath. '.away', $indexPath );
$flush();
check( 'indexState says what the index is - readable, missing, unreadable for a file that is no array, for one php cannot load and for an empty one - where read() answers every one of the unreadable as an index with nothing in it',
	$states === [ 'readable' => 'readable', 'missing' => 'missing', 'not an array' => 'unreadable', 'a file php cannot load' => 'unreadable', 'an empty file' => 'unreadable' ] && $readsAsEmpty === true && $files::indexState( $appData ) === 'readable' && (string) file_get_contents( $indexPath ) === $indexBytes );

// --- Two processes: what is asked is what is done ------------------------------------------

echo "\nTwo processes - the question is asked under the lock of the write, so nothing comes between it and the change\n";

/**
 *	The script a second process runs: it boots the sandbox of this suite, signs in at the workbench, listens for the question about a change - and may stop in it, inside the lock, until
 *	it is told to go on - does one operation of Files and writes what it answered and what it was asked. Everything that two processes tell each other is a file that exists
 *
 *	@param		array 		&$appData
 *	@param		string		$root					The checkout the suite runs against
 *
 *	@return 	string										The path of the script
 */
function hooksChild( array &$appData, string $root ): string {

	$sandbox = ninoSandboxDir( $appData );
	$script = $sandbox. '/hooks-child.php';

	file_put_contents( $script, '<?php
define( "NINO_FEATURES_DIR", '. var_export( NINO_FEATURES_DIR, true ). ' );
require '. var_export( $root. '/tests/harness.php', true ). ';
$sandbox = '. var_export( $sandbox, true ). ';
$_SERVER["REMOTE_ADDR"] = "127.0.0.1";
$appData = [ "./nino/uid" => $sandbox ];
\Nino\AppData::prepare( $appData );
$appData["./nino/filesystem/path"] = $sandbox;
$appData["./nino/filesystem/configpath"] = $sandbox. "/private";
$appData["./nino/filesystem/contentpath"] = $sandbox. "/private";
$appData["./nino/filesystem/publicpath"] = $sandbox. "/public";
$appData["./nino/test/sandbox"] = $sandbox;
\Nino\Filesystem::init( $appData );
\Nino\AppData::init( $appData );
\Nino\Auth::loginUser( $appData, "admin@example.com", "correct horse battery staple" );
$GLOBALS["adminSession"] = [ $_SESSION, $appData["./nino/auth/current"] ?? null ];
$appData["/nino/dir"] = "";
\Nino\Html::init( $appData );
\Nino\Features::registerComponents( $appData );
\Nino\Csrf::init( $appData );
\Nino\Modules::callModules( $appData, "init" );
$appData["/nino/install/completed"] = true;

/*	Wait until a file is there: the other process says it has done what it was to do. Not a time - the wait ends when the file does, and a file that never comes ends it with a failure	*/
$until = static function( string $path ): void {
	$limit = microtime( true ) + 60;
	while( is_file( $path ) === false )
		if( microtime( true ) > $limit ) { fwrite( STDERR, "waited for ". $path. " for good" ); exit( 3 ); } else usleep( 200 );
};

/*	An answer is there whole or not at all: written beside and renamed	*/
$save = static function( string $path, array $answer ): void {
	file_put_contents( $path. ".tmp", json_encode( $answer ) );
	rename( $path. ".tmp", $path );
};

$files = \Nino\Modules\Files::class;
/*	The route of the upload of a member, as the web server hands it over: one chunk that is the whole file	*/
function hooksUpload( array &$appData, array $job ): array {

	$_SESSION = $job["session"];
	unset( $appData["./nino/auth/current"], $appData["./nino/filesystem/cache"], $appData["./files/store/parsed"] );
	$path = $job["tmp"];
	file_put_contents( $path, $job["bytes"] );
	$_POST = [ "folder" => $job["args"][0], "name" => $job["args"][1], "size" => (string) strlen( $job["bytes"] ), "upload" => "", "index" => "0", "count" => "1", "_csrf" => \Nino\Csrf::getToken( $appData ) ];
	$_FILES = [ "chunk" => [ "name" => "blob", "type" => "application/octet-stream", "tmp_name" => $path, "error" => UPLOAD_ERR_OK, "size" => strlen( $job["bytes"] ) ] ];
	$_SERVER["REMOTE_ADDR"] = "127.0.0.1";
	ninoCounterSet( $appData, "files-tries", [] );
	$request = ninoVisit( $appData, "/.files/upload", "POST" );
	\Nino\Http::response( $appData, $request );
	$_POST = [];
	$_FILES = [];

	return [ $request["/nino/http/response"]["statusCode"], $request["/nino/http/response"]["body"] ?? null ];
}

/*	Whether this process takes the lock of the index at once, without waiting for it	*/
function hooksTryLock( array &$appData ): bool {

	unset( $appData["./nino/filesystem/cache"], $appData["./files/store/parsed"] );
	$taken = \Nino\Filesystem::lockFile( $appData, \Nino\Modules\Files\Store::INDEX, false );

	if( $taken === true )
		\Nino\Filesystem::unlockFile( $appData, \Nino\Modules\Files\Store::INDEX );

	return $taken;
}

$work = static function( array $job ) use ( &$appData, $files, $until ): array {

	$asked = [];
	unset( $appData["./nino/callbacks"][\Nino\Modules\Files::HELD_HOOK] );

	// A listener of the question about a folder that says where it is at the first question of a purpose and waits - outside the lock of the index, for the question is asked before it is taken
	if( is_array( $job["folderListen"] ?? null ) === true ) {
		$folderListen = $job["folderListen"];
		$folderPaused = false;
		\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Files::FOLDER_HOOK, static function( array &$appData, array &$question ) use ( $folderListen, &$folderPaused, $until ): void {
			// Outside the lock of the index, or - where the job says inLock - at the question that is heard inside it
			if( $folderPaused === false && $question["purpose"] === $folderListen["purpose"] && ( ( $appData[\Nino\Modules\Files::ASKING] ?? false ) === true ) === ( $folderListen["inLock"] ?? false ) ) {
				$folderPaused = true;
				touch( $folderListen["asked"] );
				$until( $folderListen["go"] );
			}
		} );
	}

	if( is_array( $job["listen"] ?? null ) === true ) {
		$listen = $job["listen"];
		$paused = false;
		\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Files::HELD_HOOK, static function( array &$appData, array &$question ) use ( $listen, &$asked, &$paused, $until ): void {

			$asked[] = [ $question["op"], $question["file"]["id"] ?? "", $question["folder"]["id"] ?? "" ];

			// An account that is deleted from inside the question: Members calls what hears the removal of an account
			if( ( $listen["remove"] ?? "" ) !== "" )
				\Nino\Modules\Members::remove( $appData, $listen["remove"] );

			// Hold what a file of the list is, so that the change that was asked about does not go on
			if( in_array( $question["file"]["id"] ?? "", $listen["holds"] ?? [], true ) === true ) {
				$question["held"] = true;
				$question["why"] = "held in the race";
			}

			if( $paused === false && ( $listen["pause"] ?? "" ) === $question["op"] ) {
				$paused = true;
				touch( $listen["asked"] );
				$until( $listen["go"] );
			}
		} );
	}

	if( ( $job["started"] ?? "" ) !== "" )
		touch( $job["started"] );

	if( ( $job["after"] ?? "" ) !== "" )
		$until( $job["after"] );

	if( ( $job["jitter"] ?? 0 ) > 0 )
		usleep( random_int( 0, (int) $job["jitter"] ) );

	$answer = match( $job["op"] ) {
		"deleteFolder"	=> $files::deleteFolder( $appData, $job["args"][0], $job["args"][1] ?? false ),
		"moveFile"			=> $files::moveFile( $appData, $job["args"][0], $job["args"][1] ),
		"deleteFile"		=> $files::deleteFile( $appData, $job["args"][0] ),
		"moveFolder"		=> $files::moveFolder( $appData, $job["args"][0], $job["args"][1] ),
		"renameFile"		=> $files::renameFile( $appData, $job["args"][0], $job["args"][1] ),
		"writeFile"			=> $files::writeFile( $appData, $job["args"][0], $job["args"][1] ),
		"renameFolder"	=> $files::renameFolder( $appData, $job["args"][0], $job["args"][1] ),
		"memberUpload"	=> hooksUpload( $appData, $job ),
		"tryLock"				=> hooksTryLock( $appData ),
		default					=> "no such operation",
	};

	return [ "answer" => $answer, "asked" => $asked, "veto" => $files::veto( $appData ) ];
};

$job = json_decode( (string) file_get_contents( $argv[1] ), true );

// A job of one operation, or - for a loop - a list of rounds, each waiting at its own gate
if( isset( $job["rounds"] ) === false ) {
	$save( $job["result"], $work( $job ) );
	exit( 0 );
}

foreach( $job["rounds"] as $round ) {
	$until( $round["gate"] );
	$save( $round["result"], $work( $round ) );
}
' );

	return $script;
}

/**
 *	Start a process of that script
 *
 *	@param		array 		&$appData
 *	@param		string		$script
 *	@param		string		$name					The name of its job
 *	@param		array 		$job
 *
 *	@return 	array										[ process, pipes ]
 */
function hooksStart( array &$appData, string $script, string $name, array $job ): array {

	$file = ninoSandboxDir( $appData ). '/job-'. $name. '.json';
	file_put_contents( $file, json_encode( $job ) );
	$process = proc_open( [ PHP_BINARY, $script, $file ], [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes );

	return [ $process, $pipes ];
}

/**
 *	Wait until the process is done and read what it left
 *
 *	@param		array 		$running			What hooksStart() answered
 *	@param		string		$result				The file the job writes its answer to
 *
 *	@return 	array										The answer, answer asked and veto - and 'stderr' and 'exit' where it did not finish well
 */
function hooksFinish( array $running, string $result ): array {

	[ $process, $pipes ] = $running;
	$out = (string) stream_get_contents( $pipes[1] );
	$err = (string) stream_get_contents( $pipes[2] );
	fclose( $pipes[1] );
	fclose( $pipes[2] );
	$exit = proc_close( $process );
	// What this process read of the index is what it was before the other wrote: the next read is of the disk
	unset( $GLOBALS['appData']['./nino/filesystem/cache'], $GLOBALS['appData']['./files/store/parsed'] );
	$answer = is_file( $result ) === true ? json_decode( (string) file_get_contents( $result ), true ) : null;

	return is_array( $answer ) === true ? $answer : [ 'answer' => 'no answer', 'asked' => [], 'veto' => null, 'stderr' => $err. $out, 'exit' => $exit ];
}

/**
 *	Wait until the process of the suite sees a file - the one another process made to say it is there
 *
 *	@param		string		$path
 *
 *	@return 	bool											False after a minute: that is a failure and no pin
 */
function hooksSee( string $path ): bool {

	$limit = microtime( true ) + 60;

	while( is_file( $path ) === false ) {

		if( microtime( true ) > $limit )
			return false;

		usleep( 200 );
	}

	return true;
}

$dirSig = ninoSandboxDir( $appData ). '/sig';
@mkdir( $dirSig );
$child = hooksChild( $appData, $root );

/**
 *	A folder of a group of its own with the files it is given, and a file in another folder that is to be moved: what a round of a pin works on
 *
 *	@param		array 		&$appData
 *	@param		string		$group
 *	@param		int				$inside				How many files are in the folder to be deleted
 *
 *	@return 	array										folder, other, mover, inside
 */
function hooksScene( array &$appData, string $group, int $inside ): array {

	$store = \Nino\Modules\Files\Store::class;
	$folder = $store::addFolder( $appData, $group, 'Going' );
	$other = $store::addFolder( $appData, $group, 'Staying' );
	$files = [];

	for( $each = 0; $each < $inside; $each++ )
		$files[] = filesMake( $appData, $folder['id'], 'In'. $each. '.mp3', 'IN-'. $each );

	return [ 'folder' => $folder, 'other' => $other, 'mover' => filesMake( $appData, $other['id'], 'Mover.mp3', 'MOVER-BYTES' ), 'inside' => $files ];
}

// One: a folder is being deleted and a file is moved into it that moment - the question about the folder is asked under the lock, so the move waits for it and finds no folder
$scene = hooksScene( $appData, 'raceone', 2 );
$sig = static fn( string $name ): string => $GLOBALS['dirSig']. '/'. $name;
$a = hooksStart( $appData, $child, 'one-a', [ 'op' => 'deleteFolder', 'args' => [ $scene['folder']['id'] ], 'listen' => [ 'pause' => 'folder-delete', 'asked' => $sig( 'one-asked' ), 'go' => $sig( 'one-go' ) ], 'result' => $sig( 'one-a.json' ) ] );
$sawAsked = hooksSee( $sig( 'one-asked' ) );
$b = hooksStart( $appData, $child, 'one-b', [ 'op' => 'moveFile', 'args' => [ $scene['mover']['id'], $scene['folder']['id'] ], 'started' => $sig( 'one-b-started' ), 'result' => $sig( 'one-b.json' ) ] );
$sawStarted = hooksSee( $sig( 'one-b-started' ) );
touch( $sig( 'one-go' ) );
$resA = hooksFinish( $a, $sig( 'one-a.json' ) );
$resB = hooksFinish( $b, $sig( 'one-b.json' ) );
$moverNow = $store::file( $appData, $scene['mover']['id'] );
check( 'a file that is moved into a folder while the folder is deleted - the question about it asked and held at its place, under the lock - is not lost: the move waits for the lock, finds no folder (folder), and the file is where it was, with its bytes',
	$sawAsked === true && $sawStarted === true && $resA['answer'] === [ 'deleted' => 2 ] && $resB['answer'] === 'folder' && $moverNow !== null && $moverNow['folder'] === $scene['other']['id'] && filesBytes( $appData, $moverNow ) === true && $store::folder( $appData, $scene['folder']['id'] ) === null );
check( '...the listener was asked about the folder and the two files that were in it when it took the lock, and about no other', array_column( $resA['asked'], 0 ) === [ 'folder-delete', 'delete', 'delete' ] && array_unique( array_column( $resA['asked'], 2 ) ) === [ $scene['folder']['id'] ]
	&& array_filter( array_column( $resA['asked'], 1 ), static fn( string $id ): bool => $id !== '' && in_array( $id, array_column( $GLOBALS['scene']['inside'], 'id' ), true ) === false ) === [] );

// Two: the folder is deleted only if it is empty - the check and the deletion are one write; a file that was put there first is kept with its folder
$scene = hooksScene( $appData, 'racetwo', 0 );
$a = hooksStart( $appData, $child, 'two-a', [ 'op' => 'deleteFolder', 'args' => [ $scene['folder']['id'], true ], 'listen' => [ 'pause' => 'folder-delete', 'asked' => $sig( 'two-asked' ), 'go' => $sig( 'two-go' ) ], 'result' => $sig( 'two-a.json' ) ] );
hooksSee( $sig( 'two-asked' ) );
$b = hooksStart( $appData, $child, 'two-b', [ 'op' => 'moveFile', 'args' => [ $scene['mover']['id'], $scene['folder']['id'] ], 'started' => $sig( 'two-b-started' ), 'result' => $sig( 'two-b.json' ) ] );
hooksSee( $sig( 'two-b-started' ) );
touch( $sig( 'two-go' ) );
$resA = hooksFinish( $a, $sig( 'two-a.json' ) );
$resB = hooksFinish( $b, $sig( 'two-b.json' ) );
$moverNow = $store::file( $appData, $scene['mover']['id'] );
check( 'an empty folder that is deleted only if it is empty, while a file is moved into it: the folder goes - it was empty under the lock - the move finds no folder and the file stays where it was; nothing is lost',
	$resA['answer'] === [ 'deleted' => 0 ] && $resB['answer'] === 'folder' && $moverNow !== null && $moverNow['folder'] === $scene['other']['id'] && filesBytes( $appData, $moverNow ) === true && $store::folder( $appData, $scene['folder']['id'] ) === null );

$scene = hooksScene( $appData, 'racethree', 0 );
$a = hooksStart( $appData, $child, 'three-a', [ 'op' => 'moveFile', 'args' => [ $scene['mover']['id'], $scene['folder']['id'] ], 'listen' => [ 'pause' => 'move', 'asked' => $sig( 'three-asked' ), 'go' => $sig( 'three-go' ) ], 'result' => $sig( 'three-a.json' ) ] );
hooksSee( $sig( 'three-asked' ) );
$b = hooksStart( $appData, $child, 'three-b', [ 'op' => 'deleteFolder', 'args' => [ $scene['folder']['id'], true ], 'started' => $sig( 'three-b-started' ), 'result' => $sig( 'three-b.json' ) ] );
hooksSee( $sig( 'three-b-started' ) );
touch( $sig( 'three-go' ) );
$resA = hooksFinish( $a, $sig( 'three-a.json' ) );
$resB = hooksFinish( $b, $sig( 'three-b.json' ) );
$moverNow = $store::file( $appData, $scene['mover']['id'] );
check( 'and the other way round: a file that is moved into an empty folder - the question held at its place, under the lock - is in it when the folder is asked to go only if it is empty: the folder stays with the file (notempty) and the file is not lost',
	$resA['answer']['file']['folder'] === $scene['folder']['id'] && $resB['answer'] === 'notempty' && $moverNow !== null && $moverNow['folder'] === $scene['folder']['id'] && filesBytes( $appData, $moverNow ) === true && $store::folder( $appData, $scene['folder']['id'] ) !== null );

// Three: a file is deleted while another process moves it - the question is asked under the lock, so the move finds no file
$scene = hooksScene( $appData, 'racefour', 0 );
$a = hooksStart( $appData, $child, 'four-a', [ 'op' => 'deleteFile', 'args' => [ $scene['mover']['id'] ], 'listen' => [ 'pause' => 'delete', 'asked' => $sig( 'four-asked' ), 'go' => $sig( 'four-go' ) ], 'result' => $sig( 'four-a.json' ) ] );
hooksSee( $sig( 'four-asked' ) );
$b = hooksStart( $appData, $child, 'four-b', [ 'op' => 'moveFile', 'args' => [ $scene['mover']['id'], $scene['folder']['id'] ], 'started' => $sig( 'four-b-started' ), 'result' => $sig( 'four-b.json' ) ] );
hooksSee( $sig( 'four-b-started' ) );
touch( $sig( 'four-go' ) );
$resA = hooksFinish( $a, $sig( 'four-a.json' ) );
$resB = hooksFinish( $b, $sig( 'four-b.json' ) );
check( 'a file that one process deletes - the question held at its place - and another moves is gone and the move says unknown: it did not move a file that was being deleted, and its bytes are gone with it',
	is_array( $resA['answer'] ) === true && $resB['answer'] === 'unknown' && $store::file( $appData, $scene['mover']['id'] ) === null && filesBytes( $appData, $scene['mover'] ) === false && $store::files( $appData, $scene['folder']['id'] ) === [] );

// Four: the listener of the process that holds the lock holds a file - and the folder with it - while a file comes into the folder in the other
$scene = hooksScene( $appData, 'racefive', 1 );
$a = hooksStart( $appData, $child, 'five-a', [ 'op' => 'deleteFolder', 'args' => [ $scene['folder']['id'] ], 'listen' => [ 'pause' => 'folder-delete', 'holds' => [ $scene['inside'][0]['id'] ], 'asked' => $sig( 'five-asked' ), 'go' => $sig( 'five-go' ) ], 'result' => $sig( 'five-a.json' ) ] );
hooksSee( $sig( 'five-asked' ) );
$b = hooksStart( $appData, $child, 'five-b', [ 'op' => 'moveFile', 'args' => [ $scene['mover']['id'], $scene['folder']['id'] ], 'started' => $sig( 'five-b-started' ), 'result' => $sig( 'five-b.json' ) ] );
hooksSee( $sig( 'five-b-started' ) );
touch( $sig( 'five-go' ) );
$resA = hooksFinish( $a, $sig( 'five-a.json' ) );
$resB = hooksFinish( $b, $sig( 'five-b.json' ) );
check( 'a folder whose file a listener holds stays with all its files - the one it holds and the one that was moved in after - and the answer of the one who asked says why',
	$resA['answer'] === 'held' && $resA['veto'] === [ 'op' => 'delete', 'why' => 'held in the race' ] && is_array( $resB['answer'] ) === true && $resB['answer']['file']['folder'] === $scene['folder']['id'] && count( $store::files( $appData, $scene['folder']['id'] ) ) === 2
	&& filesBytes( $appData, $store::file( $appData, $scene['inside'][0]['id'] ) ) === true && filesBytes( $appData, $store::file( $appData, $scene['mover']['id'] ) ) === true );

// --- Loops: every round is a deletion of a folder and a move into it, started together, the order left to the machine - and a pause of a random few thousandths of a second for each
echo "\nThe loops - what the two do at once is one of the two orders, whichever comes first\n";

/**
 *	Rounds of two processes against each other
 *
 *	@param		array 		&$appData
 *	@param		string		$script
 *	@param		string		$name
 *	@param		int				$rounds
 *	@param		bool			$onlyEmpty		Whether the folder is deleted only if it is empty - it has no file but the one that comes then - or has a file of its own and the question about each is asked
 *
 *	@return 	array										The tally by outcome, and the rounds that were neither of the two orders
 */
function hooksLoop( array &$appData, string $script, string $name, int $rounds, bool $onlyEmpty ): array {

	$store = \Nino\Modules\Files\Store::class;
	$dir = ninoSandboxDir( $appData ). '/loop-'. $name;
	@mkdir( $dir );
	$scenes = [];
	$jobsA = [];
	$jobsB = [];

	for( $each = 0; $each < $rounds; $each++ ) {

		$scene = hooksScene( $appData, 'loop'. $name, $onlyEmpty === true ? 0 : 1 );
		$scenes[$each] = $scene;
		$jobsA[] = [ 'gate' => $dir. '/gate-'. $each, 'result' => $dir. '/a-'. $each. '.json', 'op' => 'deleteFolder', 'args' => [ $scene['folder']['id'], $onlyEmpty ], 'listen' => [ 'record' => true ], 'jitter' => 3000 ];
		$jobsB[] = [ 'gate' => $dir. '/gate-'. $each, 'result' => $dir. '/b-'. $each. '.json', 'op' => 'moveFile', 'args' => [ $scene['mover']['id'], $scene['folder']['id'] ], 'jitter' => 3000 ];
	}

	$a = hooksStart( $appData, $script, $name. '-a', [ 'rounds' => $jobsA ] );
	$b = hooksStart( $appData, $script, $name. '-b', [ 'rounds' => $jobsB ] );
	$tally = [];
	$odd = [];

	foreach( $scenes as $each => $scene ) {

		touch( $dir. '/gate-'. $each );
		$seen = hooksSee( $dir. '/a-'. $each. '.json' ) && hooksSee( $dir. '/b-'. $each. '.json' );
		unset( $appData['./nino/filesystem/cache'], $appData['./files/store/parsed'] );

		$resA = (array) json_decode( (string) @file_get_contents( $dir. '/a-'. $each. '.json' ), true );
		$resB = (array) json_decode( (string) @file_get_contents( $dir. '/b-'. $each. '.json' ), true );
		$mover = $store::file( $appData, $scene['mover']['id'] );
		$asked = array_column( (array) ( $resA['asked'] ?? [] ), 1 );
		$bytes = filesBytes( $appData, $mover ?? $scene['mover'] );
		$goes = $onlyEmpty === true ? ( $resA['answer'] ?? null ) === [ 'deleted' => 0 ] : ( is_array( $resA['answer'] ?? null ) === true );
		$first = $goes === true && ( $resB['answer'] ?? null ) === 'folder' && $mover !== null && $mover['folder'] === $scene['other']['id'] && $bytes === true && $store::folder( $appData, $scene['folder']['id'] ) === null
			&& $store::file( $appData, $scene['inside'][0]['id'] ?? 'ffffffffffff' ) === null && ( $onlyEmpty === true || in_array( $scene['inside'][0]['id'], $asked, true ) === true ) && in_array( $scene['mover']['id'], $asked, true ) === false;
		$second = $onlyEmpty === true
			? ( $resA['answer'] ?? null ) === 'notempty' && is_array( $resB['answer'] ?? null ) === true && $mover !== null && $mover['folder'] === $scene['folder']['id'] && $bytes === true && $store::folder( $appData, $scene['folder']['id'] ) !== null
			: is_array( $resB['answer'] ?? null ) === true && ( $resB['answer']['file']['folder'] ?? '' ) === $scene['folder']['id'] && is_array( $resA['answer'] ?? null ) === true && $mover === null && $bytes === false && in_array( $scene['mover']['id'], $asked, true ) === true
				&& in_array( $scene['inside'][0]['id'], $asked, true ) === true && $store::folder( $appData, $scene['folder']['id'] ) === null;
		$kind = $first === true ? 'deleted first' : ( $second === true ? 'moved first' : 'neither' );
		$tally[$kind] = ( $tally[$kind] ?? 0 ) + 1;

		if( $seen === false || $kind === 'neither' )
			$odd[$each] = [ $resA, $resB ];
	}

	hooksFinish( $a, $dir. '/a-0.json' );
	hooksFinish( $b, $dir. '/b-0.json' );

	return [ $tally, $odd ];
}

[ $tally, $odd ] = hooksLoop( $appData, $child, 'empty', 200, true );
fwrite( STDOUT, '  note - the folder that is deleted only if it is empty, 200 rounds: '. json_encode( $tally ). "\n" );
check( 'a folder deleted only if it is empty against a file that is moved into it, 200 rounds of two processes: every round is one of the two orders - the folder went and the move found none, or the file was there first and the folder stayed with it - and no file was lost in any',
	$odd === [] && array_sum( $tally ) === 200 && ( $tally['neither'] ?? 0 ) === 0 );

[ $tally, $odd ] = hooksLoop( $appData, $child, 'held', 200, false );
fwrite( STDOUT, '  note - the folder that is deleted with its files and the question about each, 200 rounds: '. json_encode( $tally ). "\n" );
check( 'a folder deleted with its files - each asked about under the same lock - against a file that is moved into it, 200 rounds: a file that went with the folder was asked about first, a file that was not asked about is still in the folder it was in, and no round lost one',
	$odd === [] && array_sum( $tally ) === 200 && ( $tally['neither'] ?? 0 ) === 0 );

// --- An id of nothing but digits is a key that php turns into an integer: every comparison of an id in the data layer and in what a listener is told is made as text
echo "\nIds of digits\n";

$digitFolders = [ '111111111111' => 'Digits one', '333333333333' => 'Digits two' ];
\Nino\Filesystem::mutate( $appData, '/data/files.php', static function( mixed $state ) use ( $store, $digitFolders ): array {
	$index = $store::parse( $state );
	foreach( $digitFolders as $id => $name )
		$index['folders'][$id] = [ 'group' => 'digits', 'name' => $name, 'upload' => false, 'created' => gmdate( $store::TIME ) ];
	return $index;
}, [] );
$digitFile = filesMake( $appData, '111111111111', 'Digit.mp3', 'DIGIT-BYTES' );
\Nino\Filesystem::mutate( $appData, '/data/files.php', static function( mixed $state ) use ( $store, $digitFile ): array {
	$index = $store::parse( $state );
	$index['files']['222222222222'] = $index['files'][$digitFile['id']];
	unset( $index['files'][$digitFile['id']] );
	return $index;
}, [] );
rename( (string) $store::bytes( $appData, $digitFile['id'], 'mp3' ), (string) $store::bytes( $appData, '222222222222', 'mp3' ) );
$digitLog = [];
hooksHold( $appData, $digitLog );
$digitReply = $files::moveFile( $appData, '222222222222', '333333333333' );
$back = $files::moveFile( $appData, '222222222222', '111111111111' );
$digitOne = $files::deleteFolder( $appData, '111111111111', true );
$digitAsked = array_map( static fn( array $one ): array => [ $one['op'], $one['file']['id'] ?? null, $one['folder']['id'] ?? null, $one['to'] ], $digitLog );
$digitLog = [];
hooksHold( $appData, $digitLog, static function( array &$asked ): void { $asked['held'] = false; } );
$digitDeleted = $files::deleteFolder( $appData, '111111111111' );
$digitAsked2 = array_map( static fn( array $one ): array => [ $one['op'], $one['file']['id'] ?? null, $one['folder']['id'] ?? null ], $digitLog );
hooksHold( $appData, $digitLog );
check( 'a file and a folder whose ids are digits only are moved, asked about and deleted as any other: the listener is told the ids as text, and the folder with a file in it is not empty',
	is_array( $digitReply ) === true && $digitReply['file']['folder'] === '333333333333' && is_array( $back ) === true && $digitOne === 'notempty' && $digitAsked[0] === [ 'move', '222222222222', '111111111111', '333333333333' ] && $digitAsked[1] === [ 'move', '222222222222', '333333333333', '111111111111' ]
	&& $digitAsked2[0] === [ 'folder-delete', null, '111111111111' ] && $digitAsked2[1] === [ 'delete', '222222222222', '111111111111' ] && is_array( $digitDeleted ) === true && $digitDeleted['deleted'] === 1 && $store::file( $appData, '222222222222' ) === null && filesBytes( $appData, [ 'id' => '222222222222', 'ext' => 'mp3' ] ) === false );

$asked = [];
\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Files::FOLDER_HOOK, static function( array &$appData, array &$question ) use ( &$asked ): void { $asked[] = [ $question['folder']['id'], $question['group'] ]; } );
$digitAllowed = $files::folderAllowed( $appData, $store::folders( $appData, 'digits' )[0] ?? [], $ada, 'browse' ) === true && $files::folderAllowed( $appData, $store::folder( $appData, '333333333333' ) ?? [], $ada, 'browse' ) === true;
hooksSilence( $appData, \Nino\Modules\Files::FOLDER_HOOK );
check( 'the folder with an id of digits is asked about as text, and allowed where nobody says no', $digitAllowed === true && $asked === [ [ '333333333333', 'digits' ], [ '333333333333', 'digits' ] ] );

$digitFolder = $store::folder( $appData, '333333333333' ) ?? [];
$store::reserve( $appData, $digitFolder, 'abcdef0123456789', [ 'kind' => 'owner', 'id' => '' ], 10, 0 );
$kept = \Nino\Filesystem::path( $appData, $store::PARTS ). '/abcdef0123456789.owner';
$had = is_file( $kept );
$dropped = $files::dropParts( $appData, [ '333333333333' ] );
check( 'dropParts names a folder whose id is digits by its text: the reservation of the upload begun for it goes', $had === true && $dropped === 0 && is_file( $kept ) === false );
$store::reserve( $appData, $digitFolder, 'abcdef0123456789', [ 'kind' => 'owner', 'id' => '' ], 10, 0 );
$droppedInt = $files::dropParts( $appData, [ 333333333333 ] );
check( 'dropParts takes the id of a folder that comes as an integer - array_keys() hands one over for an id of digits - as its text, and the upload begun for it goes', $droppedInt === 0 && is_file( $kept ) === false );
$files::deleteFolder( $appData, '333333333333' );

// --- Round two of the checks: the writers that go round the gate, a change made whole, the upload against the move of its folder, what an index is, a question that asks itself

echo "\nThe gate, a change made whole, the upload against a move, the state of the index, a question that asks itself\n";

// An account that a listener of the question deletes: the write of the index that this makes is refused as every other, and a warning says so - nothing is lost silently
$sam = \Nino\Modules\Members::add( $appData, 'sam@example.org', 'Sam', 'held' );
$samsFile = filesMake( $appData, $room['id'], 'Sams.mp3', 'SAMS', [ 'kind' => 'member', 'id' => $sam['id'] ] );
$samsVictim = filesMake( $appData, $room['id'], 'SamsVictim.mp3', 'SV' );
$samsIndex = null;
$samsAfter = null;
$samsAgain = null;
ninoWarnings();
hooksHold( $appData, $log, static function( array &$asked ) use ( &$appData, $sam, $samsFile, $files, $store, &$samsIndex, &$samsAfter, &$samsAgain ): void {

	$samsIndex = hash( 'sha256', (string) file_get_contents( \Nino\Filesystem::path( $appData, '/data/files.php' ) ) );
	\Nino\Modules\Members::remove( $appData, $sam['id'] );
	$samsAgain = $files::forgetSender( $appData, $sam['id'] );
	$samsAfter = hash( 'sha256', (string) file_get_contents( \Nino\Filesystem::path( $appData, '/data/files.php' ) ) );
} );
$samsDeleted = $files::deleteFile( $appData, $samsVictim['id'] );
$samsWarnings = implode( "\n", ninoWarnings() );
hooksHold( $appData, $log );
$samsSender = $store::file( $appData, $samsFile['id'] )['by'] ?? null;
check( 'an account that a listener of the question deletes: the write of the index that its removal makes is refused with a warning - the index is what it was and the call that asked goes on - and the files keep the id of the account as their sender',
	$samsDeleted['id'] === $samsVictim['id'] && $samsIndex === $samsAfter && $samsAgain === false && str_contains( $samsWarnings, 'could not be made nameless' ) === true && \Nino\Modules\Members::account( $appData, $sam['id'] ) === null && $samsSender === [ 'kind' => 'member', 'id' => $sam['id'] ] );
check( '...and forgetSender() finishes it once the question is over, for the account that is gone - and is nothing for an id nobody sent a file by',
	$files::forgetSender( $appData, $sam['id'] ) === true && ( $store::file( $appData, $samsFile['id'] )['by'] ?? null ) === [ 'kind' => 'member', 'id' => '' ] && $files::forgetSender( $appData, 'ffffffffffff' ) === true && $files::forgetSender( $appData, '' ) === true );

// The same in two processes: the one that is asked deletes the account while another process asks for the lock of the index - which it does not get before the question is over, and what it writes is there afterwards
$scene = hooksScene( $appData, 'racesix', 0 );
$lia = \Nino\Modules\Members::add( $appData, 'lia@example.org', 'Lia', 'racesix' );
$lias = filesMake( $appData, $scene['other']['id'], 'Lias.mp3', 'LIAS', [ 'kind' => 'member', 'id' => $lia['id'] ] );
$a = hooksStart( $appData, $child, 'six-a', [ 'op' => 'deleteFile', 'args' => [ $scene['mover']['id'] ], 'listen' => [ 'pause' => 'delete', 'remove' => $lia['id'], 'asked' => $sig( 'six-asked' ), 'go' => $sig( 'six-go' ) ], 'result' => $sig( 'six-a.json' ) ] );
hooksSee( $sig( 'six-asked' ) );
$b = hooksStart( $appData, $child, 'six-b', [ 'op' => 'renameFolder', 'args' => [ $scene['other']['id'], 'Staying renamed' ], 'started' => $sig( 'six-b-started' ), 'result' => $sig( 'six-b.json' ) ] );
hooksSee( $sig( 'six-b-started' ) );
touch( $sig( 'six-go' ) );
$resA = hooksFinish( $a, $sig( 'six-a.json' ) );
$resB = hooksFinish( $b, $sig( 'six-b.json' ) );
check( 'an account deleted from inside a question while another process writes: the write of the other is there afterwards - the lock was not let go in the middle of the question - and so is the deletion that was asked for',
	is_array( $resA['answer'] ) === true && is_array( $resB['answer'] ) === true && ( $store::folder( $appData, $scene['other']['id'] )['name'] ?? '' ) === 'Staying renamed' && $store::file( $appData, $scene['mover']['id'] ) === null
	&& ( $store::file( $appData, $lias['id'] )['by'] ?? null ) === [ 'kind' => 'member', 'id' => $lia['id'] ] && \Nino\Modules\Members::account( $appData, $lia['id'] ) === null );

// A change with a name and a folder is whole: see the pins of change() above. The upload of a member against the move of its folder to another group
$upFolder = $store::addFolder( $appData, 'staff', 'Race upload' );
$store::markUpload( $appData, $upFolder['id'], true );
$before = count( glob( \Nino\Filesystem::path( $appData, '/data/files' ). '/*.*' ) ?: [] );
$a = hooksStart( $appData, $child, 'up-a', [ 'op' => 'memberUpload', 'args' => [ $upFolder['id'], 'FromAda.txt' ], 'session' => $sessions['ada'], 'tmp' => $sig( 'up-chunk' ), 'bytes' => 'from ada', 'folderListen' => [ 'purpose' => 'upload', 'asked' => $sig( 'up-asked' ), 'go' => $sig( 'up-go' ) ], 'result' => $sig( 'up-a.json' ) ] );
hooksSee( $sig( 'up-asked' ) );
$b = hooksStart( $appData, $child, 'up-b', [ 'op' => 'moveFolder', 'args' => [ $upFolder['id'], 'guests' ], 'result' => $sig( 'up-b.json' ) ] );
$resB = hooksFinish( $b, $sig( 'up-b.json' ) );
touch( $sig( 'up-go' ) );
$resA = hooksFinish( $a, $sig( 'up-a.json' ) );
check( 'the folder moves to another group between the question of the route and the write of the file: the upload is refused as the folder nobody has - the file is in no folder, its bytes are not on the server - and the folder is the other group\'s',
	is_array( $resB['answer'] ) === true && ( $resA['answer'][0] ?? 0 ) === 404 && ( $resA['answer'][1]['code'] ?? '' ) === 'files_folder' && $store::files( $appData, $upFolder['id'] ) === [] && ( $store::folder( $appData, $upFolder['id'] )['group'] ?? '' ) === 'guests'
	&& count( glob( \Nino\Filesystem::path( $appData, '/data/files' ). '/*.*' ) ?: [] ) === $before );

// The same against the mark of the upload folder: it is taken off between the question and the write
$upFolder2 = $store::addFolder( $appData, 'staff', 'Race upload two' );
$store::markUpload( $appData, $upFolder2['id'], true );
$a = hooksStart( $appData, $child, 'up2-a', [ 'op' => 'memberUpload', 'args' => [ $upFolder2['id'], 'FromAda.txt' ], 'session' => $sessions['ada'], 'tmp' => $sig( 'up2-chunk' ), 'bytes' => 'from ada', 'folderListen' => [ 'purpose' => 'upload', 'asked' => $sig( 'up2-asked' ), 'go' => $sig( 'up2-go' ) ], 'result' => $sig( 'up2-a.json' ) ] );
hooksSee( $sig( 'up2-asked' ) );
$store::markUpload( $appData, $upFolder2['id'], false );
touch( $sig( 'up2-go' ) );
$resA = hooksFinish( $a, $sig( 'up2-a.json' ) );
check( 'the mark of the upload folder is taken off between the question of the route and the write of the file: the same refusal, nothing is stored', ( $resA['answer'][0] ?? 0 ) === 404 && ( $resA['answer'][1]['code'] ?? '' ) === 'files_folder' && $store::files( $appData, $upFolder2['id'] ) === [] );
$store::markUpload( $appData, $upFolder2['id'], true );
$a = hooksStart( $appData, $child, 'up3-a', [ 'op' => 'memberUpload', 'args' => [ $upFolder2['id'], 'FromAda.txt' ], 'session' => $sessions['ada'], 'tmp' => $sig( 'up3-chunk' ), 'bytes' => 'from ada', 'result' => $sig( 'up3-a.json' ) ] );
$resA = hooksFinish( $a, $sig( 'up3-a.json' ) );
check( 'with nothing moved the upload of a member into the upload folder of the group is stored, with the member as its sender', ( $resA['answer'][0] ?? 0 ) === 200 && count( $store::files( $appData, $upFolder2['id'] ) ) === 1 && ( $store::files( $appData, $upFolder2['id'] )[0]['by']['kind'] ?? '' ) === 'member' );

// The folder moves to another group and takes the mark of the upload folder there: the mark is on, the group is not the member's
$upFolder3 = $store::addFolder( $appData, 'staff', 'Race upload three' );
$store::markUpload( $appData, $upFolder3['id'], true );
$a = hooksStart( $appData, $child, 'up4-a', [ 'op' => 'memberUpload', 'args' => [ $upFolder3['id'], 'FromAda.txt' ], 'session' => $sessions['ada'], 'tmp' => $sig( 'up4-chunk' ), 'bytes' => 'from ada', 'folderListen' => [ 'purpose' => 'upload', 'asked' => $sig( 'up4-asked' ), 'go' => $sig( 'up4-go' ) ], 'result' => $sig( 'up4-a.json' ) ] );
hooksSee( $sig( 'up4-asked' ) );
$store::moveFolder( $appData, $upFolder3['id'], 'guests' );
$store::markUpload( $appData, $upFolder3['id'], true );
touch( $sig( 'up4-go' ) );
$resA = hooksFinish( $a, $sig( 'up4-a.json' ) );
check( 'a folder that is moved to another group and marked as its upload folder is no folder for the member of the first group: the same refusal, nothing is stored', ( $resA['answer'][0] ?? 0 ) === 404 && $store::files( $appData, $upFolder3['id'] ) === [] );

// The question of the last chunk is heard with the index locked: a process that wants the lock meanwhile does not get it, and what it writes waits for the listener - and is there afterwards
$lockFolder = $store::addFolder( $appData, 'staff', 'Held by a listener' );
$lockOther = $store::addFolder( $appData, 'staff', 'Waits for a listener' );
$store::markUpload( $appData, $lockFolder['id'], true );
$free = hooksFinish( hooksStart( $appData, $child, 'lock-free', [ 'op' => 'tryLock', 'result' => $sig( 'lock-free.json' ) ] ), $sig( 'lock-free.json' ) );
$a = hooksStart( $appData, $child, 'lock-a', [ 'op' => 'memberUpload', 'args' => [ $lockFolder['id'], 'Slow.txt' ], 'session' => $sessions['ada'], 'tmp' => $sig( 'lock-chunk' ), 'bytes' => 'slow', 'folderListen' => [ 'purpose' => 'upload', 'inLock' => true, 'asked' => $sig( 'lock-asked' ), 'go' => $sig( 'lock-go' ) ], 'result' => $sig( 'lock-a.json' ) ] );
$sawLocked = hooksSee( $sig( 'lock-asked' ) );
$tried = hooksFinish( hooksStart( $appData, $child, 'lock-try', [ 'op' => 'tryLock', 'result' => $sig( 'lock-try.json' ) ] ), $sig( 'lock-try.json' ) );
$b = hooksStart( $appData, $child, 'lock-b', [ 'op' => 'renameFolder', 'args' => [ $lockOther['id'], 'Written after the listener' ], 'started' => $sig( 'lock-b-started' ), 'result' => $sig( 'lock-b.json' ) ] );
$sawWriter = hooksSee( $sig( 'lock-b-started' ) );
touch( $sig( 'lock-go' ) );
$resA = hooksFinish( $a, $sig( 'lock-a.json' ) );
$resB = hooksFinish( $b, $sig( 'lock-b.json' ) );
check( 'while a listener of the question about the folder is heard for the last chunk of a member\'s upload, the lock of the index is held: a process that asks for it gets none, one that writes waits for the listener and its write is there afterwards, and the upload is stored',
	$free['answer'] === true && $sawLocked === true && $sawWriter === true && $tried['answer'] === false && ( $resA['answer'][0] ?? 0 ) === 200 && count( $store::files( $appData, $lockFolder['id'] ) ) === 1 && is_array( $resB['answer'] ) === true && ( $store::folder( $appData, $lockOther['id'] )['name'] ?? '' ) === 'Written after the listener' );
$store::markUpload( $appData, $lockFolder['id'], false );

// 200 rounds of the upload of a member and the move of its folder to another group, started together: the file is in the folder of the group of the member as the member's, or it was refused - and the folder was moved first
$dir = ninoSandboxDir( $appData ). '/loop-up';
@mkdir( $dir );
$scenes = [];
$jobsA = [];
$jobsB = [];

for( $each = 0; $each < 200; $each++ ) {

	// A group has one upload folder: the mark is set for the round that is run, not for all
	$made = $store::addFolder( $appData, 'staff', 'Round '. $each );
	$scenes[$each] = $made;
	$jobsA[] = [ 'gate' => $dir. '/gate-'. $each, 'result' => $dir. '/a-'. $each. '.json', 'op' => 'memberUpload', 'args' => [ $made['id'], 'Round.txt' ], 'session' => $sessions['ada'], 'tmp' => $dir. '/chunk-'. $each, 'bytes' => 'round', 'jitter' => 1 ];
	$jobsB[] = [ 'gate' => $dir. '/gate-'. $each, 'result' => $dir. '/b-'. $each. '.json', 'op' => 'moveFolder', 'args' => [ $made['id'], 'guests' ], 'jitter' => 25000 ];
}

$a = hooksStart( $appData, $child, 'loop-up-a', [ 'rounds' => $jobsA ] );
$b = hooksStart( $appData, $child, 'loop-up-b', [ 'rounds' => $jobsB ] );
$tally = [];
$odd = [];

foreach( $scenes as $each => $made ) {

	$store::markUpload( $appData, $made['id'], true );
	touch( $dir. '/gate-'. $each );
	$seen = hooksSee( $dir. '/a-'. $each. '.json' ) && hooksSee( $dir. '/b-'. $each. '.json' );
	unset( $appData['./nino/filesystem/cache'], $appData['./files/store/parsed'] );
	$resA = (array) json_decode( (string) @file_get_contents( $dir. '/a-'. $each. '.json' ), true );
	$inside = $store::files( $appData, $made['id'] );
	$group = $store::folder( $appData, $made['id'] )['group'] ?? '';
	$status = $resA['answer'][0] ?? 0;
	// The upload came first: the file is in, and the move that followed made it the owner's. The move came first: the upload was refused and nothing is in the folder
	$uploadFirst = $status === 200 && count( $inside ) === 1 && $inside[0]['by'] === [ 'kind' => 'owner', 'id' => '' ] && $group === 'guests';
	$moveFirst = $status === 404 && $inside === [] && $group === 'guests';
	$kind = $uploadFirst === true ? 'upload first' : ( $moveFirst === true ? 'move first' : 'neither' );
	$tally[$kind] = ( $tally[$kind] ?? 0 ) + 1;

	if( $seen === false || $kind === 'neither' )
		$odd[$each] = [ $resA, $inside, $group ];
}

hooksFinish( $a, $dir. '/a-0.json' );
hooksFinish( $b, $dir. '/b-0.json' );
fwrite( STDOUT, '  note - the upload of a member against the move of its folder, 200 rounds: '. json_encode( $tally ). "\n" );
check( 'the upload of a member against the move of its folder to another group, 200 rounds of two processes: every round is one of the two orders - and no file of a member is in the folder of another group', $odd === [] && array_sum( $tally ) === 200 );
$store::markUpload( $appData, $drop['id'], true );

// What an index is: the form this class writes - the folders and the files, each a list - and nothing else
$indexPath = \Nino\Filesystem::path( $appData, '/data/files.php' );
$indexKept = (string) file_get_contents( $indexPath );
$states = [];
$stateFolder = [ 'aaaaaaaaaaaa' => [ 'group' => 'staff', 'name' => 'A', 'upload' => false, 'created' => '' ] ];
$stateFile = static fn( mixed $size ): array => [ 'bbbbbbbbbbbb' => [ 'folder' => 'aaaaaaaaaaaa', 'name' => 'B.mp3', 'ext' => 'mp3', 'size' => $size, 'mime' => '', 'sha256' => '', 'by' => [ 'kind' => 'owner', 'id' => '' ], 'visible' => true, 'final' => false, 'created' => '' ] ];
$states['the index of the suite'] = $files::indexState( $appData );
foreach( [ 'empty array' => [], 'folders no list' => [ 'folders' => 'x', 'files' => 5 ], 'another array' => [ 'title' => 'x' ], 'only folders' => [ 'folders' => [] ], 'both lists' => [ 'folders' => [], 'files' => [] ],
	'one folder and one file' => [ 'folders' => $stateFolder, 'files' => $stateFile( 5 ) ], 'every size a string' => [ 'folders' => $stateFolder, 'files' => $stateFile( '5' ) ],
	'a group that is no slug' => [ 'folders' => [ 'aaaaaaaaaaaa' => [ 'group' => 'No Slug', 'name' => 'A' ] ], 'files' => [] ], 'every folder a string' => [ 'folders' => [ 'aaaaaaaaaaaa' => 'A' ], 'files' => [] ] ] as $label => $content ) {

	file_put_contents( $indexPath, '<?php return '. var_export( $content, true ). ';' );
	unset( $appData['./nino/filesystem/cache'], $appData['./files/store/parsed'] );
	$states[$label] = $files::indexState( $appData );
}

file_put_contents( $indexPath, $indexKept );
unset( $appData['./nino/filesystem/cache'], $appData['./files/store/parsed'] );
check( 'the index is readable where it has a list of folders and a list of files and parse() keeps every entry of them, and unreadable for any other array - one that is empty, one with other keys, one whose lists are none, and one that parse() leaves entries out of',
	$states === [ 'the index of the suite' => 'readable', 'empty array' => 'unreadable', 'folders no list' => 'unreadable', 'another array' => 'unreadable', 'only folders' => 'unreadable', 'both lists' => 'readable', 'one folder and one file' => 'readable', 'every size a string' => 'unreadable', 'a group that is no slug' => 'unreadable', 'every folder a string' => 'unreadable' ] );

// A listener that asks the question it is being asked: no, with a warning, and no end without one
$deep = 0;
$inner = [];
$reenterFile = filesMake( $appData, $room['id'], 'Reenter.mp3', 'RE' );
ninoWarnings();
hooksListen( $appData, \Nino\Modules\Files::FOLDER_HOOK, static function( array &$asked ) use ( &$appData, &$deep, &$inner, $reenterFile, $files ): void {

	if( ++$deep > 20 )
		return;

	$inner = [ $files::allowed( $appData, $reenterFile ), $files::folderAllowed( $appData, $asked['folder'], $asked['member'], 'browse' ) ];
}, $log );
filesAs( 'ada' );
$reentered = $files::folderAllowed( $appData, $store::folder( $appData, $room['id'] ), $ada, 'browse' );
$reenterWarnings = implode( "\n", ninoWarnings() );
check( 'a listener that asks the question it is asked - folderAllowed() or allowed() - is answered no with a warning, and the question ends: it is heard once',
	$deep === 1 && $inner === [ false, false ] && $reentered === true && str_contains( $reenterWarnings, 'asked the question it is being asked' ) === true );
hooksSilence( $appData, \Nino\Modules\Files::FOLDER_HOOK );
check( 'after such a question the flag is gone: the next question is heard', \Nino\Modules\Files::folderAllowed( $appData, $store::folder( $appData, $room['id'] ), $ada, 'browse' ) === true && isset( $appData['./nino/files/folder-asking'] ) === false );
filesWorkbench( 'admin' );

// The write that puts the file of a member in asks the folder a second time, in the lock: a listener that says yes outside and no inside - the route answers the folder nobody has and stores nothing
$store::markUpload( $appData, $drop['id'], true );
$partsDir = \Nino\Filesystem::path( $appData, '/data/files' );
$onDisk = static fn(): array => array_map( 'basename', array_merge( glob( $partsDir. '/*.*' ) ?: [], glob( $partsDir. '/.upload/*' ) ?: [] ) );
$inLock = static fn( array $appData ): bool => ( $appData['./nino/files/asking'] ?? false ) === true;
$listing = count( $store::files( $appData, $drop['id'] ) );
$diskBefore = $onDisk();
hooksListen( $appData, \Nino\Modules\Files::FOLDER_HOOK, static function( array &$asked ) use ( &$appData, $inLock ): void { if( $inLock( $appData ) === true && $asked['purpose'] === 'upload' ) $asked['allowed'] = false; }, $log );
filesFresh( $appData );
filesAs( 'ada' );
$late = filesMemberSend( $appData, [ 'folder' => $drop['id'], 'name' => 'late.txt', 'size' => 4, 'upload' => '', 'index' => 0, 'count' => 1 ], filesPart( $appData, 'late' ) );
hooksSilence( $appData, \Nino\Modules\Files::FOLDER_HOOK );
check( 'a listener that says yes before the write and no inside it: the upload is answered as the folder nobody has, no file is stored, no bytes are left - no part, no length and no reservation either', $late[0] === 404 && ( $late[1]['code'] ?? '' ) === 'files_folder' && count( $store::files( $appData, $drop['id'] ) ) === $listing && array_diff( $onDisk(), $diskBefore ) === [] );

// ... and a listener that writes in the lock: its write is refused, the upload goes on
$wrote = [];
hooksListen( $appData, \Nino\Modules\Files::FOLDER_HOOK, static function( array &$asked ) use ( &$appData, $inLock, $store, &$wrote ): void { if( $inLock( $appData ) === true && $asked['purpose'] === 'upload' ) $wrote[] = $store::addFolder( $appData, 'staff', 'Sneaky' ); }, $log );
filesFresh( $appData );
filesAs( 'ada' );
$kept = filesMemberSend( $appData, [ 'folder' => $drop['id'], 'name' => 'kept.txt', 'size' => 4, 'upload' => '', 'index' => 0, 'count' => 1 ], filesPart( $appData, 'kept' ) );
hooksSilence( $appData, \Nino\Modules\Files::FOLDER_HOOK );
check( 'a listener that writes the index while the file of a member is put in: its write is refused - and the upload is stored', $kept[0] === 200 && $wrote === [ 'write' ] && count( $store::files( $appData, $drop['id'] ) ) === $listing + 1 && array_filter( $store::folders( $appData, 'staff' ), static fn( array $each ): bool => $each['name'] === 'Sneaky' ) === [] );

// A failure of the kernel in the listener while the file is put in: the failure goes up, the bytes and the reservation go - on the script's route, the plain form and the last of two chunks
$failing = static function( array &$asked ) use ( &$appData, $inLock ): void { if( $inLock( $appData ) === true && $asked['purpose'] === 'upload' ) \Nino\Runtime::fail( 'the request ends here' ); };
$wentUp = [];
$after = [];
foreach( [ 'script' => 0, 'form' => 1, 'chunks' => 2 ] as $way => $kind ) {

	$diskBefore = $onDisk();
	$listing = count( $store::files( $appData, $drop['id'] ) );
	hooksListen( $appData, \Nino\Modules\Files::FOLDER_HOOK, $failing, $log );
	filesFresh( $appData );
	filesAs( 'ada' );

	try {
		if( $kind === 0 )
			filesMemberSend( $appData, [ 'folder' => $drop['id'], 'name' => 'cut.txt', 'size' => 3, 'upload' => '', 'index' => 0, 'count' => 1 ], filesPart( $appData, 'cut' ) );
		else if( $kind === 1 )
			filesServe( $appData, '/.files/upload', 'POST', [ 'folder' => $drop['id'], 'return' => '/club/files' ], true, [ 'chunk' => [ 'name' => 'cut.txt' ] + filesPart( $appData, 'cut' ) ] );
		else {
			$firstPart = filesMemberSend( $appData, [ 'folder' => $drop['id'], 'name' => 'cut.txt', 'size' => 6, 'upload' => '', 'index' => 0, 'count' => 2 ], filesPart( $appData, 'cut' ) );
			filesMemberSend( $appData, [ 'folder' => $drop['id'], 'name' => 'cut.txt', 'size' => 6, 'upload' => $firstPart[1]['upload'] ?? '', 'index' => 1, 'count' => 2 ], filesPart( $appData, 'cut' ) );
		}

		$wentUp[$way] = 'no failure';
	}
	catch( \Nino\Failure $failure ) {
		$wentUp[$way] = $failure->getMessage();
	}

	hooksSilence( $appData, \Nino\Modules\Files::FOLDER_HOOK );
	$after[$way] = [ array_values( array_diff( $onDisk(), $diskBefore ) ), count( $store::files( $appData, $drop['id'] ) ) === $listing ];
	$store::dropParts( $appData, [ $drop['id'] ] );
}

check( 'a failure of the kernel in the listener while the file of a member is put in goes up on every way of the upload - the script, the plain form and the last of two chunks - and leaves no bytes under the name of a file, no entry and no reservation',
	$wentUp === [ 'script' => 'the request ends here', 'form' => 'the request ends here', 'chunks' => 'the request ends here' ] && array_filter( $after, static fn( array $each ): bool => $each[1] !== true || array_filter( $each[0], static fn( string $name ): bool => str_ends_with( $name, '.txt' ) || str_ends_with( $name, '.owner' ) ) !== [] ) === [] );
filesWorkbench( 'admin' );

// forgetSender() takes the uploads of an account that is gone and of no other: a live account keeps them, Members that cannot be read is no knowledge, and an id of digits is text
$liveFile = filesMake( $appData, $room['id'], 'Live.mp3', 'LIVE', [ 'kind' => 'member', 'id' => $ada['id'] ] );
ninoWarnings();
$liveAnswer = $files::forgetSender( $appData, $ada['id'] );
$liveWarning = implode( "\n", ninoWarnings() );
check( 'forgetSender() refuses the id of a live account, with a warning, and the uploads of that account keep their sender', $liveAnswer === false && str_contains( $liveWarning, 'made nameless only where Members is there' ) === true && ( $store::file( $appData, $liveFile['id'] )['by'] ?? null ) === [ 'kind' => 'member', 'id' => $ada['id'] ] );
$goneFile = filesMake( $appData, $room['id'], 'Gone.mp3', 'GONE', [ 'kind' => 'member', 'id' => '123456789012' ] );
$digitsAnswer = $files::forgetSender( $appData, '123456789012' );
check( 'forgetSender() takes the uploads of an id of digits that no account has, as text', $digitsAnswer === true && ( $store::file( $appData, $goneFile['id'] )['by'] ?? null ) === [ 'kind' => 'member', 'id' => '' ] );
$accountsPath = \Nino\Filesystem::path( $appData, \Nino\Modules\Members::ACCOUNTS );
$accountsKept = (string) file_get_contents( $accountsPath );
$unreadable = [];
foreach( [ 'not an array' => "<?php return 'x';", 'no accounts' => '<?php return [ "title" => "x" ];' ] as $label => $source ) {

	file_put_contents( $accountsPath, $source );
	unset( $appData['./nino/filesystem/cache'], $appData['./files/store/parsed'] );
	$stays = filesMake( $appData, $room['id'], 'Stays.mp3', 'STAYS', [ 'kind' => 'member', 'id' => 'eeeeeeeeeeee' ] );
	ninoWarnings();
	$unreadable[$label] = [ $files::forgetSender( $appData, 'eeeeeeeeeeee' ), ( $store::file( $appData, $stays['id'] )['by']['id'] ?? '' ), ninoWarnings() !== [] ];
}

file_put_contents( $accountsPath, $accountsKept );
unset( $appData['./nino/filesystem/cache'], $appData['./files/store/parsed'] );
check( 'forgetSender() refuses where the accounts of Members cannot be read - whatever the file is - and changes nothing', $unreadable === [ 'not an array' => [ false, 'eeeeeeeeeeee', true ], 'no accounts' => [ false, 'eeeeeeeeeeee', true ] ] );
check( 'forgetSender() with no id, and with the id of an account nobody ever had, changes nothing and says true', $files::forgetSender( $appData, '' ) === true && $files::forgetSender( $appData, 'dddddddddddd' ) === true );


// --- What asks nobody
echo "\nWhat is no question\n";

$wiped = filesMake( $appData, ( $wipeFolder = $store::addFolder( $appData, 'wiped', 'Wiped' ) )['id'], 'Wiped.mp3', 'WIPED' );
$wipeLog = [];
hooksHold( $appData, $wipeLog, hooksSays( 'Held' ) );
hooksListen( $appData, \Nino\Modules\Files::FOLDER_HOOK, static function( array &$asked ): void { $asked['allowed'] = false; }, $wipeLog );
$lost = $store::wipeGroups( $appData, static fn( string $group ): bool => $group === 'wiped' );
$direct = [ $store::deleteFile( $appData, $inLobby['id'] ), $store::deleteFolder( $appData, $lobby['id'] ) ];
check( 'the data layer asks nobody when it is called as it is called without a question: a group that is wiped goes with its folders and files, whatever a listener holds - the wiping of a group is no change that is asked about - and so go a file and a folder deleted through the data layer',
	is_array( $lost ) === true && count( $lost['folders'] ) === 1 && count( $lost['files'] ) === 1 && $wipeLog === [] && $store::file( $appData, $wiped['id'] ) === null && is_array( $direct[0] ) === true && is_array( $direct[1] ) === true && $store::folder( $appData, $lobby['id'] ) === null );
hooksSilence( $appData, \Nino\Modules\Files::HELD_HOOK );
hooksSilence( $appData, \Nino\Modules\Files::FOLDER_HOOK );

// Every writer of the data layer, called by a listener while a question is heard, changes neither the index nor a file of the bytes: the writers that the questions are asked in have the lock of the index
$writers = filesMake( $appData, ( $writeFolder = $store::addFolder( $appData, 'writers', 'Writers' ) )['id'], 'Writers.txt', 'WRITERS' );
$otherFolder = $store::addFolder( $appData, 'writers', 'Other' );
$beforeWrites = null;
$afterWrites = null;
$answers = [];
hooksHold( $appData, $log, static function( array &$asked ) use ( &$appData, &$beforeWrites, &$afterWrites, &$answers, $store, $writers, $writeFolder, $otherFolder ): void {

	$snap = static fn(): string => hash( 'sha256', (string) file_get_contents( \Nino\Filesystem::path( $appData, '/data/files.php' ) ). implode( ',', array_map( 'basename', glob( \Nino\Filesystem::path( $appData, '/data/files' ). '/*' ) ?: [] ) ). implode( ',', array_map( 'basename', glob( \Nino\Filesystem::path( $appData, '/data/files/.upload' ). '/*' ) ?: [] ) ) );
	$beforeWrites = $snap();
	$answers = [
		$store::addFolder( $appData, 'writers', 'Added' ), $store::renameFolder( $appData, $writeFolder['id'], 'Renamed' ), $store::markUpload( $appData, $writeFolder['id'], true ), $store::moveFolder( $appData, $writeFolder['id'], 'elsewhere' ),
		$store::deleteFolder( $appData, $otherFolder['id'] ), $store::wipeGroups( $appData, static fn( string $group ): bool => $group === 'writers' ), $store::changeFile( $appData, $writers['id'], [ 'visible' => false ] ),
		$store::moveFile( $appData, $writers['id'], $otherFolder['id'] ), $store::copyFile( $appData, $writers['id'], $otherFolder['id'], 'Copy.txt' ), $store::writeBytes( $appData, $writers['id'], 'OTHER' ), $store::renameFile( $appData, $writers['id'], 'Rewritten.txt' ),
		$store::removeBytes( $appData, $writers['id'] ), $store::deleteFile( $appData, $writers['id'] ), $store::createText( $appData, $writeFolder['id'], 'New.txt' ), $store::reserve( $appData, $writeFolder, 'abcdef0123456789', [ 'kind' => 'owner', 'id' => '' ], 10, 0 ),
		$store::dropPartsOf( $appData, [ $writeFolder['id'] ] ),
	];
	$afterWrites = $snap();
} );
$files::renameFile( $appData, $writers['id'], 'Writers 2.txt' );
$refusals = array_values( array_filter( $answers, static fn( mixed $answer ): bool => is_array( $answer ) === false ) );
check( 'every writer of the data layer that a listener calls while a question is heard is a refusal and changes nothing - not the index, not the bytes, not the unfinished uploads - and the call that asked goes on and writes what it was to write',
	count( $answers ) === 16 && count( $refusals ) === 16 && $beforeWrites !== null && $beforeWrites === $afterWrites && $store::file( $appData, $writers['id'] )['name'] === 'Writers 2.txt' && is_array( $store::folder( $appData, $writeFolder['id'] ) ) === true );
hooksHold( $appData, $log );

echo "\n";
ninoDone( $appData );

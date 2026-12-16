<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-exercises-media-smoke.php		The test of the feature CrmExercises, the media of an exercise - the part of the package that keeps files: the actions of the library at the endpoint (the media of an exercise with their upload, their links, their labels, their
 *																	order, their deletion and the links that share a file), the one rule of access to the bytes (the route of the file: the owner, and the client whose plan has the exercise, and every other request the same 404 - a visitor, a member of
 *																	no client, a member of the group of the library, the account of another client, a client with a step of the gate to take, an unknown id, a medium that is a link to a page), the links that share a file (a link
 *																	that was taken back, a token of the length of a token that is none, the token of a medium that was deleted, the fetches over the number: the same 404; a valid link gives the bytes on the host of the website, of the CRM
 *																	and of the portal), the two answers the package gives Files (the folder of the library is no folder of a member's, whoever put the member in its group; a file a medium names is held and a change
 *																	of the name is not, and after the medium is deleted nothing holds the file and the file is gone), the veto and the clearing at the deletion of an exercise - in the surface and in the panel Elements -, and what the two
 *																	lines of the status count. Every request goes the way a request of the site goes - the route, the guard of the token, the session, the permission, the endpoint /crm/api, the routes of the package - with the app data of a request
 *																	of its own, so that a pair of answers is a pair of requests. One pin for each behaviour, over the structure and never the words. It travels with the feature and runs against the checkout three levels up, or the one NINO_ROOT names.
 *
 *	Usage: php features/CrmExercises/tests/crm-exercises-media-smoke.php
 *	       NINO_ROOT=../nino php features/CrmExercises/tests/crm-exercises-media-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$catalogue = dirname( __DIR__, 2 );

/**
 *	Copy a folder with what is in it
 *
 *	@param		string		$from
 *	@param		string		$to
 *
 *	@return 	void
 */
function mxCopy( string $from, string $to ): void {

	mkdir( $to, 0755, true );

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $from, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::SELF_FIRST ) as $item ) {

		$target = $to. '/'. substr( (string) $item->getPathname(), strlen( $from ) + 1 );

		if( $item->isDir() === true )
			mkdir( $target, 0755, true );
		else
			copy( (string) $item->getPathname(), $target );
	}
}

/**
 *	Take a folder of the suite away with what is in it
 *
 *	@param		string		$folder
 *
 *	@return 	void
 */
function mxRemove( string $folder ): void {

	if( is_dir( $folder ) === false && is_link( $folder ) === false )
		return;

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? rmdir( (string) $item->getPathname() ) : unlink( (string) $item->getPathname() );

	rmdir( $folder );
}

/*	The features directory of the suite: a folder of its own, made for the run, with copies of the features the package stands on and the package itself - never the folder of the catalogue	*/
$features = sys_get_temp_dir(). '/nino-crm-exercises-media-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Crm', 'Files', 'CrmPortal', 'CrmFiles', 'CrmExercises' ] as $name )
	mxCopy( $catalogue. '/'. $name, $features. '/'. $name );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-exercises-media-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

date_default_timezone_set( 'UTC' );

register_shutdown_function( static function() use ( $features ): void {
	mxRemove( $features );
} );

/**
 *	A request of a project that exists: the app data of a sandbox that is on the disk already, the way a request builds it, with the session of the account that is signed in
 *
 *	@param		string		$sandbox							The directory of the project
 *	@param		array|null	$session						What the session holds; null for a visitor
 *
 *	@return 	array
 */
function mxRequest( string $sandbox, ?array $session = null ): array {

	$_SESSION = $session ?? [];

	$appData = [ './nino/uid' => $sandbox ];
	\Nino\AppData::prepare( $appData );

	// A connection of the suite waits one second for a lock another process holds, not the five of a site (Db::BUSY): what holds the file for longer than the wait holds it until it is told to let go
	$appData['./crm/db/wait'] = 1000;
	$appData['./nino/filesystem/path']				= $sandbox;
	$appData['./nino/filesystem/configpath']	= $sandbox. '/private';
	$appData['./nino/filesystem/contentpath']	= $sandbox. '/private';
	$appData['./nino/filesystem/publicpath']	= $sandbox. '/public';
	$appData['./nino/locales/current']				= 'de_DE';
	$appData['/nino/locales/native']					= 'de_DE';
	$appData['/nino/locales/available']				= [ 'de_DE', 'en_US' ];
	$appData['/nino/dir']											= '';
	$config																		= (array) \Nino\Filesystem::getFileContent( $appData, '/config.php', [] );
	$appData['/nino/modules']									= (array) ( $config['/nino/modules'] ?? [] );
	$appData['/nino/auth/user']								= (array) ( $config['/nino/auth/user'] ?? [] );
	$appData['/nino/features']								= (array) ( $config['/nino/features'] ?? [] );
	$appData['./nino/test/sandbox']						= $sandbox;

	\Nino\Html::init( $appData );

	// The look of the site's mails, which a project has from its wizard
	if( is_file( $GLOBALS['root']. '/_admin/install/library/base/text/global.php' ) === true )
		\Nino\Html::addFills( $appData, (array) include $GLOBALS['root']. '/_admin/install/library/base/text/global.php', '*' );

	// The facts of the website the address of a link and the sign-in link of a member are built on
	\Nino\Html::addFills( $appData, [ '[[/nino/dir]]' => '', '[[/project/website/general/url]]' => 'example.org/club', '[[/project/company/contact/email]]' => 'owner@example.org', '[[/project/company/general/name]]' => 'The Club' ], '*' );
	\Nino\Csrf::init( $appData );
	\Nino\Auth::init( $appData );
	\Nino\Modules::callModules( $appData, 'init' );

	return $appData;
}

const MX_ACCOUNTS = [
	'admin@example.org'		=> [ 'admin password', [ '/*' ] ],
	'plain@example.org'		=> [ 'plain password', [] ],
	'crm@example.org'			=> [ 'crm password', [ '/_admin/crm/manage' ] ],
	'files@example.org'		=> [ 'files password', [ '/_admin/files/manage' ] ],
];

/**
 *	A project with the features the package stands on and the package switched on, and the accounts of the workbench of the suite
 *
 *	@param		string		$name
 *	@param		array 		$only					The features to switch on, in order
 *
 *	@return 	array											[ the directory of the project, the sessions of the accounts by their address ]
 */
function mxWorld( string $name, array $only = [ 'basis', 'members', 'crm', 'files', 'crm-portal', 'crm-exercises' ] ): array {

	$project = ninoSandbox( $name );

	foreach( $only as $key )
		if( \Nino\Features::activate( $project, $key ) !== true )
			echo "FAIL  - the feature $key was not switched on\n";

	$where = ninoSandboxDir( $project );
	$a = mxRequest( $where );
	$sessions = [];

	foreach( MX_ACCOUNTS as $mail => [ $password, $perms ] )
		\Nino\Auth::insertUser( $a, $mail, $password, $perms );

	foreach( MX_ACCOUNTS as $mail => [ $password ] ) {
		$b = mxRequest( $where );
		\Nino\Auth::loginUser( $b, $mail, $password );
		$sessions[$mail] = $_SESSION;
	}

	check( 'the world of the suite, '. $name. ', starts with no warning or notice of PHP', ninoWarnings() === [] );

	return [ $where, $sessions ];
}

/**
 *	One post to the endpoint, the way the page makes it: the request of the site, the route, the guard of the token, the callbacks of the route. Each is a request of its own, with the session of the account
 *
 *	@param		string		$where
 *	@param		array|null	$session
 *	@param		string		$action
 *	@param		mixed			$data
 *	@param		array 		$o						token (null: the token of the session; '' none), hook (a function the request is given once its modules have started), chunk (the bytes of a file part: the post is a multipart one)
 *
 *	@return 	array											[ status, body, the app data of the request, the response ]
 */
function mxPost( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): array {

	$a = mxRequest( $where, $session );

	if( isset( $o['hook'] ) === true )
		$o['hook']( $a );

	$token = array_key_exists( 'token', $o ) === true ? (string) $o['token'] : \Nino\Csrf::getToken( $a );
	$multipart = array_key_exists( 'chunk', $o ) === true;
	$server = [ 'REMOTE_ADDR' => '127.0.0.1', 'CONTENT_TYPE' => $multipart === true ? 'multipart/form-data; boundary=suite' : 'application/json' ];

	if( $token !== '' )
		$server['HTTP_X_CSRF_TOKEN'] = $token;

	if( isset( $o['host'] ) === true )
		$server['HTTP_HOST'] = $o['host'];

	$request = ninoVisit( $a, '/crm/api', 'POST', $server );
	$posted = $_POST;
	$files = $_FILES;
	$_POST = [];

	if( $multipart === true ) {

		$path = $where. '/chunk-'. bin2hex( random_bytes( 4 ) );
		file_put_contents( $path, (string) $o['chunk'] );
		$_POST = [ 'action' => $action, 'data' => json_encode( $data ) ];
		$_FILES = [ 'chunk' => [ 'name' => 'blob', 'type' => 'application/octet-stream', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => strlen( (string) $o['chunk'] ) ] ];
	}
	else
		$request['/nino/http/request']['body'] = json_encode( [ 'action' => $action, 'data' => $data ] );

	try {
		\Nino\Http::response( $a, $request );
	}
	catch( \Throwable $e ) {

		// What a request that ends in an error is to the person: no answer of the package - the pins that expect one say it on their own lines
		$request['/nino/http/response']['statusCode'] = 599;
		$request['/nino/http/response']['body'] = [ 'thrown' => get_class( $e ). ': '. $e->getMessage() ];
	}
	finally {
		$_POST = $posted;
		$_FILES = $files;
	}

	// What the page reads: the answer as json carries it
	$body = $request['/nino/http/response']['body'] ?? null;
	$json = is_array( $body ) === true ? (string) json_encode( $body ) : '';
	$body = $json !== '' ? json_decode( $json, true ) : $body;

	return [ (int) $request['/nino/http/response']['statusCode'], $body, $a, $request['/nino/http/response'] ];
}

/**
 *	The status and the code of a post, for a pin that asks nothing more
 *
 *	@return 	string										'409 crm_exercises_media_changed' - the status and the code ('-' for none)
 */
function mxAnswer( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): string {

	[ $status, $body ] = mxPost( $where, $session, $action, $data, $o );

	return $status. ' '. ( is_array( $body ) === true && is_string( $body['code'] ?? null ) === true ? $body['code'] : '-' );
}

/**
 *	The body of a post that was answered 200; [] for any other answer
 *
 *	@return 	array
 */
function mxBody( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): array {

	[ $status, $body ] = mxPost( $where, $session, $action, $data, $o );

	return $status === 200 && is_array( $body ) === true ? $body : [];
}

/**
 *	A request of the site that is not a post to the endpoint, answered by the route and its callbacks, as the kernel finishes it
 *
 *	@param		string		$where
 *	@param		array|null	$session
 *	@param		string		$uri
 *	@param		array 		$server				More of $_SERVER: a Range as HTTP_RANGE, the host as HTTP_HOST, the address of the client
 *	@param		callable|null	$hook				A function the request is given once its modules have started
 *
 *	@return 	array											The response: statusCode, body, header and file
 */
function mxVisit( string $where, ?array $session, string $uri, array $server = [], ?callable $hook = null ): array {

	$a = mxRequest( $where, $session );

	if( $hook !== null )
		$hook( $a );

	$_SERVER['REMOTE_ADDR'] = (string) ( $server['REMOTE_ADDR'] ?? '127.0.0.1' );
	$request = ninoVisit( $a, $uri, 'GET', $server + [ 'REMOTE_ADDR' => '127.0.0.1' ] );

	try {
		\Nino\Http::response( $a, $request );

		// What the kernel does with the answer when it is finished: a file is answered whole or as the range that was asked for
		( new \ReflectionMethod( '\Nino\Http', '_finalizeResponse' ) )->invokeArgs( null, [ &$request ] );
	}
	catch( \Throwable $e ) {
		$request['/nino/http/response']['statusCode'] = 599;
		$request['/nino/http/response']['body'] = get_class( $e ). ': '. $e->getMessage();
	}

	return $request['/nino/http/response'];
}

/**
 *	What a response says that two answers of "the same" have to say alike: the status, the body, the headers and the file - without the headers the kernel adds by the clock
 *
 *	@param		array 		$response
 *
 *	@return 	string
 */
function mxSame( array $response ): string {

	$header = (array) ( $response['header'] ?? [] );
	ksort( $header );
	unset( $header['Date'], $header['Last-Modified'] );

	return (string) json_encode( [ $response['statusCode'] ?? 0, $response['body'] ?? null, $header, $response['file'] ?? null ] );
}

/**
 *	Rows of the database of the CRM through the connection of the core, in a request of their own; the connection is let go afterwards
 *
 *	@return 	array
 */
function mxRows( string $where, string $sql, array $params = [] ): array {

	$a = mxRequest( $where );
	$rows = \Nino\Modules\Crm\Db::rows( $a, $sql, $params );
	\Nino\Modules\Crm\Db::close( $a );

	return $rows;
}

/**
 *	One statement on the database of the CRM, in a request of its own
 *
 *	@return 	string										'ok', or the class of what it threw
 */
function mxRun( string $where, string $sql, array $params = [] ): string {

	$a = mxRequest( $where );

	try {
		\Nino\Modules\Crm\Db::exec( $a, $sql, $params );
		$answer = 'ok';
	}
	catch( \PDOException $e ) {
		$answer = 'PDOException';
	}

	\Nino\Modules\Crm\Db::close( $a );

	return $answer;
}

/**
 *	The count of a table
 *
 *	@return 	int
 */
function mxCount( string $where, string $table, string $condition = '1' ): int {

	return (int) ( mxRows( $where, 'SELECT COUNT(*) AS n FROM '. $table. ' WHERE '. $condition )[0]['n'] ?? -1 );
}

/**
 *	A piece of work in a request of its own, the connection of the core let go afterwards
 *
 *	@param		string		$where
 *	@param		callable	$work					( array &$appData ): mixed
 *	@param		array|null	$session
 *
 *	@return 	mixed
 */
function mxTx( string $where, callable $work, ?array $session = null ): mixed {

	$a = mxRequest( $where, $session );

	try {
		return $work( $a );
	}
	finally {
		\Nino\Modules\Crm\Db::close( $a );
	}
}

/**
 *	The index of Files as it is on the disk, and the ids of the files in the folders of the library
 *
 *	@return 	array
 */
function mxIndex( string $where ): array {

	return mxTx( $where, static fn( array &$a ): array => \Nino\Modules\Files\Store::read( $a ) );
}

/**
 *	The files of the folders of the library, by id
 *
 *	@return 	array
 */
function mxLibraryFiles( string $where ): array {

	return mxTx( $where, static function( array &$a ): array {

		$found = [];

		foreach( \Nino\Modules\CrmExercises\Library::folders( $a ) as $folder )
			foreach( \Nino\Modules\Files::files( $a, (string) $folder['id'] ) as $file )
				$found[(string) $file['id']] = $file;

		return $found;
	} );
}

/**
 *	The samples of the bytes of a file of each extension that Files takes for what its extension says
 *
 *	@return 	array											extension => bytes
 */
function mxSamples(): array {

	return [
		'jpg'		=> "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00\xFF\xD9",
		'png'		=> "\x89PNG\r\n\x1a\n\x00\x00\x00\rIHDR\x00\x00\x00\x03\x00\x00\x00\x02\x08\x06\x00\x00\x00\x1f\x15\xc4\x89\x00\x00\x00\x00IEND\xaeB`\x82",
		'gif'		=> "GIF89a\x01\x00\x01\x00\x80\x00\x00\x00\x00\x00\xff\xff\xff!\xf9\x04\x01\x00\x00\x00\x00,\x00\x00\x00\x00\x01\x00\x01\x00\x00\x02\x02D\x01\x00;",
		'webp'	=> "RIFF\x1a\x00\x00\x00WEBPVP8 \x0e\x00\x00\x00\x30\x01\x00\x9d\x01\x2a\x01\x00\x01\x00\x01\x40\x25\xa4\x00\x03\x70\x00\xfe",
		'pdf'		=> "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n",
		'mp3'		=> "\xFF\xFB\x90\x00". str_repeat( "\x00", 400 ),
		'wav'		=> "RIFF\x24\x00\x00\x00WAVEfmt \x10\x00\x00\x00\x01\x00\x01\x00\x40\x1f\x00\x00\x80\x3e\x00\x00\x02\x00\x10\x00data\x00\x00\x00\x00",
		'm4a'		=> "\x00\x00\x00\x20ftypM4A \x00\x00\x00\x00M4A mp42isom\x00\x00\x00\x00",
		'ogg'		=> "OggS\x00\x02". str_repeat( "\x00", 8 ). "\x01\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x01\x1e\x01vorbis\x00\x00\x00\x00\x01\x44\xac\x00\x00",
		'mp4'		=> "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom",
		'webm'	=> "\x1a\x45\xdf\xa3\x9f\x42\x86\x81\x01\x42\xf7\x81\x01\x42\xf2\x81\x04\x42\xf3\x81\x08\x42\x82\x84webm\x42\x87\x81\x02\x42\x85\x81\x02",
		'mov'		=> "\x00\x00\x00\x14ftypqt  \x00\x00\x00\x00qt  ",
		'txt'		=> "Notes\nof the day\n",
	];
}

/**
 *	A file posted to an exercise in chunks, in order, the way the surface posts it: the answer of a chunk carries the upload id of the next
 *
 *	@param		string		$where
 *	@param		array|null	$session
 *	@param		string		$exercise
 *	@param		string		$name
 *	@param		string		$bytes
 *	@param		array 		$extra				More fields of every chunk: label
 *	@param		int|null	$chunk				The length of a chunk; the whole file by default
 *
 *	@return 	array											The answers - [ status, body ] - of the chunks that were posted, up to the first that is not a 200
 */
function mxUpload( string $where, ?array $session, string $exercise, string $name, string $bytes, array $extra = [], ?int $chunk = null ): array {

	$chunk ??= max( 1, strlen( $bytes ) );
	$count = max( 1, (int) ceil( strlen( $bytes ) / $chunk ) );
	$upload = '';
	$answers = [];

	for( $index = 0; $index < $count; $index++ ) {

		$answer = mxPost( $where, $session, 'crm-exercises/media-upload', $extra + [ 'exercise' => $exercise, 'name' => $name, 'size' => strlen( $bytes ), 'upload' => $upload, 'index' => $index, 'count' => $count ], [ 'chunk' => substr( $bytes, $index * $chunk, $chunk ) ] );
		$answers[] = $answer;

		if( $answer[0] !== 200 )
			break;

		$upload = (string) ( $answer[1]['upload'] ?? '' );
	}

	return $answers;
}

/**
 *	The medium a finished upload made, as the owner is told of it; [] where the upload did not finish
 *
 *	@return 	array
 */
function mxMade( string $where, ?array $session, string $exercise, string $name, string $bytes, array $extra = [] ): array {

	$answers = mxUpload( $where, $session, $exercise, $name, $bytes, $extra );
	$last = $answers[count( $answers ) - 1] ?? [ 0, null ];

	return $last[0] === 200 && is_array( $last[1]['media'] ?? null ) === true ? $last[1]['media'] : [];
}

/**
 *	The sentence the transport of the suite takes the mails with: nothing is sent, and what was handed over is kept for a test to read
 *
 *	@return 	void
 */
function mxTransport( array &$appData, array &$mails ): void {

	\Nino\Callbacks::registerCallback( $appData, \Nino\Mail::TRANSPORT, static function( array &$appData, array &$mail ) use ( &$mails ): void {
		$mails[] = $mail;
		$mail['sent'] = true;
	} );
}

/**
 *	A request of the site that signs somebody in, as a browser does: the route, the callbacks of the route
 *
 *	@return 	void
 */
function mxServe( array &$appData, string $uri, string $method = 'GET', array $post = [] ): void {

	$_POST = $post + ( $method === 'POST' ? [ '_csrf' => \Nino\Csrf::getToken( $appData ) ] : [] );
	$request = ninoVisit( $appData, $uri, $method, [ 'REMOTE_ADDR' => '127.0.0.1' ] );
	\Nino\Http::response( $appData, $request );
	$_POST = [];
}

/**
 *	Make a member in a group and sign it in the way a member does: a link is mailed, the page it opens asks, the button of that page signs in. The portal links the account to the client of the group, where there is one
 *
 *	@param		string		$where
 *	@param		string		$name
 *	@param		string		$group
 *
 *	@return 	array											The session of the member; [] where it could not be signed in
 */
function mxMember( string $where, string $name, string $group ): array {

	$web = mxRequest( $where );
	$mails = [];
	mxTransport( $web, $mails );
	$account = \Nino\Modules\Members::add( $web, $name. '@example.org', ucfirst( $name ), $group );

	if( is_array( $account ) === false )
		return [];

	if( ( $client = \Nino\Modules\Crm\Clients::ofGroup( $web, $group ) ) !== null )
		\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $client['id'], (string) $account['id'] );

	ninoCounterSet( $web, 'members-tries', [] );
	ninoCounterSet( $web, 'ratelimit', [] );
	$_SESSION = [];
	unset( $web['./nino/auth/current'] );

	if( \Nino\Modules\Members::link( $web, $account, 'login' ) !== true || preg_match( '~href="https://example\.org/club/\.members/login\?t=([A-Za-z0-9_-]+)"~', (string) ( $mails[0]['body'] ?? '' ), $found ) !== 1 )
		return [];

	mxServe( $web, '/.members/login?t='. $found[1] );
	mxServe( $web, '/.members/confirm', 'POST', [ 'token' => $found[1] ] );
	$session = $_SESSION;
	\Nino\Modules\Crm\Db::close( $web );

	return ( \Nino\Modules\Members::current( $web )['id'] ?? '' ) === $account['id'] ? $session : [];
}

/**
 *	A client made through the endpoint
 *
 *	@return 	array											The client as the answer has it
 */
function mxClient( string $where, array $session, string $name ): array {

	return (array) ( mxBody( $where, $session, 'crm-clients/save', [ 'name' => $name ] )['client'] ?? [] );
}

/**
 *	One setting of the CRM, written
 *
 *	@return 	void
 */
function mxSet( string $where, string $key, string $value ): void {

	mxTx( $where, static function( array &$a ) use ( $key, $value ): void {
		\Nino\Modules\Crm\Settings::set( $a, $key, $value );
	} );
}

/**
 *	One setting of Files, written the way its panel writes it
 *
 *	@return 	void
 */
function mxFilesSet( string $where, string $key, mixed $value ): void {

	mxTx( $where, static function( array &$a ) use ( $key, $value ): void {

		$problems = [];
		\Nino\Features::saveSettings( $a, 'files', [ $key => $value ], $problems );
	} );
}

/**
 *	An exercise made through the endpoint, with the name it is to have
 *
 *	@return 	bool
 */
function mxExercise( string $where, array $session, string $uri, string $title, bool $hidden = false ): bool {

	return mxAnswer( $where, $session, 'elements/save', [ 'type' => 'crm-exercises', 'uri' => $uri, 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => $title, 'description' => '', 'hidden' => $hidden ] ] ) === '200 -';
}

/**
 *	An assignment of an exercise in the plan of a client
 *
 *	@return 	void
 */
function mxAssign( string $where, int $client, string $exercise ): void {

	mxTx( $where, static function( array &$a ) use ( $client, $exercise ): void {

		$now = '2026-12-12T10:00:00Z';
		\Nino\Modules\Crm\Db::exec( $a, 'INSERT OR IGNORE INTO exercise_plans ( client_id, view, text, changed ) VALUES ( :client, \'list\', \'\', :now )', [ 'client' => $client, 'now' => $now ] );
		\Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO exercise_items ( client_id, exercise, position, text, day, rhythm, times, mode, created ) VALUES ( :client, :exercise, 0, \'\', \'\', \'once\', 0, \'check\', :now )', [ 'client' => $client, 'exercise' => $exercise, 'now' => $now ] );
	} );
}

/**
 *	The folders of the group of the library, as Files has them
 *
 *	@return 	array
 */
function mxFolders( string $where ): array {

	return mxTx( $where, static fn( array &$a ): array => \Nino\Modules\Files::folders( $a, \Nino\Modules\CrmExercises\Library::GROUP ) );
}

/**
 *	One line of the status of the CRM, as the endpoint answers it
 *
 *	@return 	array											The line; [] where there is none
 */
function mxLine( string $where, array $session, string $key ): array {

	foreach( mxBody( $where, $session, 'crm/status' )['lines'] ?? [] as $line )
		if( ( $line['key'] ?? '' ) === $key )
			return $line;

	return [];
}


/**
 *	The id of the account of Members with an address
 *
 *	@return 	string
 */
function mxAccountId( string $where, string $email ): string {

	return mxTx( $where, static function( array &$a ) use ( $email ): string {

		foreach( \Nino\Modules\Members::accounts( $a ) as $account )
			if( $account['email'] === $email )
				return (string) $account['id'];

		return '';
	} );
}

/**
 *	A second process that holds the write lock of the database of the CRM - BEGIN EXCLUSIVE - until it is told to let go
 *
 *	@return 	array											The process, its pipes
 */
function mxLock( string $where ): array {

	$code = '$p = new PDO( "sqlite:". getenv( "MX_DB" ) ); $p->setAttribute( PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION ); $p->exec( "BEGIN EXCLUSIVE" ); echo "locked\n"; fflush( STDOUT ); fgets( STDIN ); $p->exec( "ROLLBACK" ); echo "free\n";';
	$process = proc_open( [ PHP_BINARY, '-r', $code ], [ [ 'pipe', 'r' ], [ 'pipe', 'w' ], [ 'file', '/dev/null', 'w' ] ], $pipes, null, [ 'MX_DB' => $where. '/private/data/crm.sqlite' ] );

	return [ $process, $pipes, trim( (string) fgets( $pipes[1] ) ) ];
}

/**
 *	Let the lock go
 *
 *	@return 	string										free
 */
function mxUnlock( array $lock ): string {

	fwrite( $lock[1][0], "go\n" );
	$line = trim( (string) fgets( $lock[1][1] ) );
	proc_close( $lock[0] );

	return $line;
}

/**
 *	The cases of the package in one world: with CrmFiles on and with it off the same cases run
 *
 *	@param		string		$label
 *	@param		bool			$files					Whether CrmFiles is on
 *
 *	@return 	void
 */
function mxCases( string $label, bool $files ): void {

	[ $where, $s ] = mxWorld( 'media-'. $label, array_merge( [ 'basis', 'members', 'crm', 'files', 'crm-portal' ], $files === true ? [ 'crm-files' ] : [], [ 'crm-exercises' ] ) );
	$admin = $s['admin@example.org'];
	$crmOnly = $s['crm@example.org'];
	$filesOnly = $s['files@example.org'];
	$plain = $s['plain@example.org'];
	$cases = static fn( string $text ): string => '['. $label. '] '. $text;
	$samples = mxSamples();
	$code = static fn( ?array $session, string $action, mixed $data = [], array $o = [] ): string => mxAnswer( $where, $session, $action, $data, $o );
	$media = static fn( string $exercise ): array => (array) ( mxBody( $where, $admin, 'crm-exercises/media', [ 'exercise' => $exercise ] )['media'] ?? [] );
	$upload = static fn( string $name, string $bytes, int $size, array $extra = [] ): array => mxPost( $where, $admin, 'crm-exercises/media-upload', $extra + [ 'exercise' => '00002', 'name' => $name, 'size' => $size, 'upload' => '', 'index' => 0, 'count' => 1 ], [ 'chunk' => $bytes ] );
	$parts = static fn(): array => glob( $where. '/private/data/files/.upload/*' ) ?: [];

	foreach( [ '00002' => 'Scales', '2' => 'Chords', '00003' => 'Rhythm', '00004' => 'Breathing', '00005' => 'Warm-up', '00006' => 'Posture' ] as $uri => $title )
		mxExercise( $where, $admin, (string) $uri, $title, (string) $uri === '00005' ) === true || print( "FAIL  - the exercise $uri was not made\n" );

	// --- the folder of the library ----------------------------------------------------------------------------------------------
	check( $cases( 'the library has no folder yet: an upload says where it is made, and the status line of the folder says it is missing' ), $code( $admin, 'crm-exercises/media-upload', [ 'exercise' => '00002', 'name' => 'a.pdf', 'size' => 10, 'upload' => '', 'index' => 0, 'count' => 1 ], [ 'chunk' => '0123456789' ] ) === '409 crm_exercises_folder'
		&& ( mxLine( $where, $admin, 'exercises-library' )['state'] ?? '' ) === 'missing' && mxFolders( $where ) === [] );
	check( $cases( 'Fix of the folder makes the one folder of the library' ), $code( $admin, 'crm/setup', [ 'key' => 'exercises-library' ] ) === '200 -' && count( mxFolders( $where ) ) === 1 );

	// --- who may do what ------------------------------------------------------------------------------------------------------------
	$pdf = mxMade( $where, $admin, '00002', 'Scale.pdf', $samples['pdf'], [ 'label' => 'The scale' ] );
	check( $cases( 'a pdf is uploaded to an exercise: the medium is a pdf with its label, at the first place, with the name and the size of its file, no link of it and no address' ),
		( $pdf['kind'] ?? '' ) === 'pdf' && $pdf['label'] === 'The scale' && $pdf['position'] === 0 && $pdf['name'] === 'Scale.pdf' && $pdf['size'] === strlen( $samples['pdf'] ) && $pdf['state'] === 'ok' && $pdf['share'] === null && $pdf['url'] === '' && $pdf['exercise'] === '00002' );

	$writes = [
		'crm-exercises/media-upload' => [ 'exercise' => '00002', 'name' => 'a.pdf', 'size' => 10, 'upload' => '', 'index' => 0, 'count' => 1 ], 'crm-exercises/media-link' => [ 'exercise' => '00002', 'url' => 'https://example.org/x' ],
		'crm-exercises/media-label' => [ 'id' => $pdf['id'], 'label' => 'x', 'was' => 'The scale' ], 'crm-exercises/media-move' => [ 'exercise' => '00002', 'ids' => [ $pdf['id'] ], 'was' => [ $pdf['id'] ] ], 'crm-exercises/media-delete' => [ 'id' => $pdf['id'] ],
		'crm-exercises/share-make' => [ 'id' => $pdf['id'] ], 'crm-exercises/share-revoke' => [ 'id' => $pdf['id'] ],
	];
	$rights = [ 'crm' => [], 'files' => [], 'plain' => [], 'visitor' => [], 'token' => [] ];

	foreach( $writes as $action => $data ) {
		$rights['crm'][] = $code( $crmOnly, $action, $data );
		$rights['files'][] = $code( $filesOnly, $action, $data );
		$rights['plain'][] = $code( $plain, $action, $data );
		$rights['visitor'][] = $code( null, $action, $data );
		$rights['token'][] = $code( $admin, $action, $data, [ 'token' => '' ] );
	}

	check( $cases( 'an account with the permission of the CRM and not that of the panel of Files is refused by every writing action with 403 and the code of the package - never a 500' ), array_unique( $rights['crm'] ) === [ '403 crm_exercises_files_denied' ] );
	check( $cases( 'an account with the permission of the panel of Files and not that of the CRM, an account with neither, a visitor and a post with no token are refused by every writing action: 403 not_allowed, 401 session and 403 csrf' ),
		array_unique( $rights['files'] ) === [ '403 not_allowed' ] && array_unique( $rights['plain'] ) === [ '403 not_allowed' ] && array_unique( $rights['visitor'] ) === [ '401 session' ] && array_unique( $rights['token'] ) === [ '403 csrf' ] );
	check( $cases( 'the reading actions ask the permission of the CRM alone: an account with it reads the library and the media, one with the permission of Files only is refused' ), $code( $crmOnly, 'crm-exercises/library' ) === '200 -' && $code( $crmOnly, 'crm-exercises/media', [ 'exercise' => '00002' ] ) === '200 -'
		&& $code( $filesOnly, 'crm-exercises/library' ) === '403 not_allowed' && $code( $filesOnly, 'crm-exercises/media', [ 'exercise' => '00002' ] ) === '403 not_allowed' && $code( null, 'crm-exercises/media', [ 'exercise' => '00002' ] ) === '401 session' );
	check( $cases( 'the refused actions changed nothing: one medium, one file, no link' ), mxCount( $where, 'exercise_media' ) === 1 && count( mxLibraryFiles( $where ) ) === 1 && mxCount( $where, 'exercise_shares' ) === 0 );

	// --- the exercise an action names -----------------------------------------------------------------------------------------
	$names = [ 'there is none' => [ '00009', '404 crm_exercises_unknown' ], 'a blank in it' => [ 'a b', '400 crm_exercises_exercise' ], 'a path' => [ '../x', '400 crm_exercises_exercise' ], 'none' => [ '', '400 crm_exercises_exercise' ], 'a list' => [ [ '00002' ], '400 crm_exercises_exercise' ] ];

	foreach( $names as $what => [ $name, $expected ] )
		check( $cases( "an action that names an exercise of the name that is $what is refused: $expected, for the list of its media, a link and a chunk" ),
			$code( $admin, 'crm-exercises/media', [ 'exercise' => $name ] ) === $expected && $code( $admin, 'crm-exercises/media-link', [ 'exercise' => $name, 'url' => 'https://example.org/x' ] ) === $expected && $code( $admin, 'crm-exercises/media-move', [ 'exercise' => $name, 'ids' => [] ] ) === $expected
			&& $upload( 'a.pdf', $samples['pdf'], strlen( $samples['pdf'] ), [ 'exercise' => $name ] )[1]['code'] === substr( $expected, 4 ) );

	check( $cases( 'the name of an exercise is text: the media of 2 and of 00002 are two lists, the number 2 as a whole number names the exercise 2, and the library counts them apart' ), ( static function() use ( $where, $admin, $samples, $media ): bool {

		$two = mxMade( $where, $admin, '2', 'Two.pdf', $samples['pdf'] );
		$numbers = (array) ( mxBody( $where, $admin, 'crm-exercises/media', [ 'exercise' => 2 ] )['media'] ?? [] );
		$count = [];

		foreach( mxBody( $where, $admin, 'crm-exercises/library' )['exercises'] ?? [] as $row )
			$count[$row['id']] = $row['media'];

		return ( $two['exercise'] ?? '' ) === '2' && array_column( $numbers, 'id' ) === [ $two['id'] ] && array_column( $media( '00002' ), 'id' ) === [ 1 ] && ( $count['2'] ?? -1 ) === 1 && ( $count['00002'] ?? -1 ) === 1 && ( $count['00003'] ?? -1 ) === 0;
	} )() );

	// --- what a file is ---------------------------------------------------------------------------------------------------------------
	$kinds = [ 'jpg' => 'image', 'gif' => 'image', 'webp' => 'image', 'mp3' => 'audio', 'wav' => 'audio', 'm4a' => 'audio', 'ogg' => 'audio', 'mp4' => 'video', 'webm' => 'video', 'mov' => 'video' ];
	$found = [];

	foreach( $kinds as $ext => $kind )
		$found[$ext] = mxMade( $where, $admin, '00003', 'File.'. $ext, $samples[$ext] )['kind'] ?? '-';

	check( $cases( 'the kind of a medium comes from the extension of the file: image, audio and video, as the table has it' ), $found === $kinds );
	check( $cases( 'the table of the kinds has the extensions of the plan - image jpg jpeg png gif webp, pdf, video mp4 m4v mov webm, audio mp3 m4a wav flac aiff aif ogg opus aac - and none other' ), ( static function(): bool {

		$wanted = [ 'jpg' => 'image', 'jpeg' => 'image', 'png' => 'image', 'gif' => 'image', 'webp' => 'image', 'pdf' => 'pdf', 'mp4' => 'video', 'm4v' => 'video', 'mov' => 'video', 'webm' => 'video',
			'mp3' => 'audio', 'm4a' => 'audio', 'wav' => 'audio', 'flac' => 'audio', 'aiff' => 'audio', 'aif' => 'audio', 'ogg' => 'audio', 'opus' => 'audio', 'aac' => 'audio' ];

		foreach( $wanted as $ext => $kind )
			if( \Nino\Modules\CrmExercises\Media::kindOf( $ext ) !== $kind )
				return false;

		foreach( [ 'txt', 'zip', 'docx', 'svg', 'html', 'php', 'csv', 'md', '' ] as $ext )
			if( \Nino\Modules\CrmExercises\Media::kindOf( $ext ) !== null )
				return false;

		return count( array_merge( ...array_values( \Nino\Modules\CrmExercises\Media::KINDS ) ) ) === count( $wanted );
	} )() );

	$png = mxMade( $where, $admin, '00003', 'Pic.png', $samples['png'] );
	check( $cases( 'the size of an image is measured when it is uploaded and kept in the row: the width and the height of the picture, and nothing for a file that is no image' ), ( $png['width'] ?? 0 ) === 3 && $png['height'] === 2 && $media( '00003' )[0]['width'] === 0 && $media( '00002' )[0]['height'] === 0 );

	$known = count( mxLibraryFiles( $where ) );
	[ $status, $body ] = $upload( 'Notes.txt', $samples['txt'], strlen( $samples['txt'] ) );
	check( $cases( 'a file of another extension is refused with the first chunk: 400 and the code, nothing stored - no file, no part, no row' ), $status === 400 && ( $body['code'] ?? '' ) === 'crm_exercises_kind' && count( mxLibraryFiles( $where ) ) === $known && $parts() === [] );
	[ $status, $body ] = $upload( 'Fake.pdf', $samples['png'], strlen( $samples['png'] ) );
	check( $cases( 'a file whose bytes are not what its extension says is refused by Files, in the sentence of the package, and nothing is kept' ), $status === 400 && ( $body['code'] ?? '' ) === 'crm_exercises_files_type' && count( mxLibraryFiles( $where ) ) === $known && $parts() === [] && mxCount( $where, 'exercise_media', 'exercise = \'00002\'' ) === 1 );
	[ $status, $body ] = $upload( 'Big.png', str_repeat( 'x', 100 ), 9 * 1048576, [ 'count' => 9 ] );
	check( $cases( 'an image of more than 8 MiB by what the fields say is refused with the first chunk, with the limit in the answer - and nothing was stored' ), $status === 400 && ( $body['code'] ?? '' ) === 'crm_exercises_image_size' && ( $body['params'] ?? [] ) === [ 8 ] && $parts() === [] && count( mxLibraryFiles( $where ) ) === $known );
	[ $status, $body ] = $upload( 'Big.jpg', str_repeat( 'x', 100 ), 9 * 1048576, [ 'count' => 9, 'index' => 3, 'upload' => '0123456789abcdef' ] );
	check( $cases( 'the same answer for a later chunk of such an image, and for a name in capitals' ), $status === 400 && ( $body['code'] ?? '' ) === 'crm_exercises_image_size' && $upload( 'BIG.PNG', 'x', 9 * 1048576 )[1]['code'] === 'crm_exercises_image_size' );

	$chunked = mxMade( $where, $admin, '00002', 'Song.mp3', $samples['mp3'] );
	$chunks = mxUpload( $where, $admin, '00002', 'Long.mp3', $samples['mp3'] . $samples['mp3'], [], 300 );
	$last = $chunks[count( $chunks ) - 1];
	check( $cases( 'a file in chunks: every chunk but the last is answered with the upload id and its index, the last with the medium, and the bytes are the bytes that were posted' ), count( $chunks ) === 3 && array_column( array_column( $chunks, 1 ), 'index' ) === [ 0, 1 ] && ( $last[1]['media']['kind'] ?? '' ) === 'audio'
		&& mxTx( $where, static fn( array &$a ): string => (string) file_get_contents( (string) \Nino\Modules\Files::path( $a, $last[1]['media']['file'] ) ) ) === $samples['mp3'] . $samples['mp3'] && ( $chunked['position'] ?? -1 ) === 1 && $last[1]['media']['position'] === 2 );
	check( $cases( 'the files of the media are not visible to any member and lie in the one folder of the library' ), ( static function() use ( $where ): bool {

		$folder = mxFolders( $where )[0]['id'];

		foreach( mxLibraryFiles( $where ) as $file )
			if( $file['visible'] !== false || $file['folder'] !== $folder || $file['by'] !== [ 'kind' => 'owner', 'id' => '' ] )
				return false;

		return true;
	} )() );

	// --- the settings of Files hold, in sentences of the package ------------------------------------------------------------------
	mxFilesSet( $where, 'quota', 1 );
	[ $status, $body ] = $upload( 'Quota.pdf', 'x', 2 * 1048576, [ 'count' => 2 ] );
	check( $cases( 'a quota of the group that the file would exceed is refused in the sentence of the package, with the quota in it - and the sentence is in both languages of the surface' ), $status === 400 && ( $body['code'] ?? '' ) === 'crm_exercises_files_quota' && ( $body['params'] ?? [] ) === [ 1 ]
		&& ( static function(): bool {

			foreach( [ 'de_DE', 'en_US' ] as $locale ) {

				$words = (array) require dirname( __DIR__ ). '/Surface/text/'. $locale. '.php';

				foreach( [ 'error.crm_exercises_files_quota', 'error.crm_exercises_files_size', 'error.crm_exercises_files_type' ] as $key )
					if( trim( (string) ( $words[$key] ?? '' ) ) === '' )
						return false;
			}

			return true;
		} )() );
	mxFilesSet( $where, 'quota', 0 );
	mxFilesSet( $where, 'maxSize', 1 );
	[ $status, $body ] = $upload( 'Size.mp3', 'x', 2 * 1048576, [ 'count' => 2 ] );
	check( $cases( 'a file larger than the setting of Files is refused in the sentence of the package, with the limit in it' ), $status === 400 && ( $body['code'] ?? '' ) === 'crm_exercises_files_size' && ( $body['params'] ?? [] ) === [ 1 ] );
	mxFilesSet( $where, 'maxSize', 500 );
	mxFilesSet( $where, 'types', [ 'pdf', 'mp3' ] );
	[ $status, $body ] = $upload( 'Video.mp4', $samples['mp4'], strlen( $samples['mp4'] ) );
	check( $cases( 'a project whose Files does not list mp4 refuses an mp4: the sentence of the package, and no file' ), $status === 400 && ( $body['code'] ?? '' ) === 'crm_exercises_files_type' );
	mxFilesSet( $where, 'types', [ 'jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'docx', 'xlsx', 'pptx', 'odt', 'ods', 'odp', 'txt', 'md', 'csv', 'zip', 'mp3', 'wav', 'm4a', 'ogg', 'mp4', 'webm', 'mov' ] );
	check( $cases( 'with the setting as it was the same upload is taken' ), ( $upload( 'Video.mp4', $samples['mp4'], strlen( $samples['mp4'] ) )[1]['media']['kind'] ?? '' ) === 'video' );
	$known = count( mxLibraryFiles( $where ) );

	// --- between the file and its row ---------------------------------------------------------------------------------------------
	$ended = static function( array &$a ): void {
		\Nino\Callbacks::registerCallback( $a, '/files/add', static function( array &$appData, array &$entry ): void {
			throw new \RuntimeException( 'ended' );
		} );
	};
	[ $status ] = mxPost( $where, $admin, 'crm-exercises/media-upload', [ 'exercise' => '00002', 'name' => 'Cut.pdf', 'size' => strlen( $samples['pdf'] ), 'upload' => '', 'index' => 0, 'count' => 1 ], [ 'chunk' => $samples['pdf'], 'hook' => $ended ] );
	$line = mxLine( $where, $admin, 'exercises-files' );
	check( $cases( 'a request that ends between the file and its row leaves the file in the folder and no row: nothing deletes it, and the status line counts it as a hint with no fix' ), $status === 599 && count( mxLibraryFiles( $where ) ) === $known + 1 && ( $line['state'] ?? '' ) === 'stray' && ( $line['count'] ?? 0 ) === 1 && ( $line['fixable'] ?? true ) === false
		&& $media( '00002' )[count( $media( '00002' ) ) - 1]['name'] !== 'Cut.pdf' );
	check( $cases( 'the files no medium names are counted once more, with the folder of the library there, and the other line of the status counts nothing lost' ), ( mxLine( $where, $admin, 'exercises-lost' )['state'] ?? '' ) === 'ok' );

	$gone = static function( array &$a ): void {
		\Nino\Callbacks::registerCallback( $a, '/files/add', static function( array &$appData, array &$entry ): void {
			\Nino\Elements::remove( $appData, 'crm-exercises', '00004' );
		} );
	};
	$known = count( mxLibraryFiles( $where ) );
	[ $status, $body ] = mxPost( $where, $admin, 'crm-exercises/media-upload', [ 'exercise' => '00004', 'name' => 'Late.pdf', 'size' => strlen( $samples['pdf'] ), 'upload' => '', 'index' => 0, 'count' => 1 ], [ 'chunk' => $samples['pdf'], 'hook' => $gone ] );
	check( $cases( 'an exercise that is deleted while its file is being put in: the row is not written, the file is deleted and the answer says that there is no such exercise' ), $status === 404 && ( $body['code'] ?? '' ) === 'crm_exercises_unknown' && mxCount( $where, 'exercise_media', 'exercise = \'00004\'' ) === 0 && count( mxLibraryFiles( $where ) ) === $known );

	// --- links ------------------------------------------------------------------------------------------------------------------------
	$link = mxBody( $where, $admin, 'crm-exercises/media-link', [ 'exercise' => '00002', 'url' => 'https://example.org/scales?x=1', 'label' => 'Scales online' ] )['media'] ?? [];
	check( $cases( 'a link is a medium of the kind link with its address and label, no file, no size and no link to share, at the end of the exercise' ), ( $link['kind'] ?? '' ) === 'link' && $link['url'] === 'https://example.org/scales?x=1' && $link['label'] === 'Scales online' && $link['file'] === '' && $link['name'] === '' && $link['state'] === 'ok' && $link['position'] === 4 );

	$urls = [ 'http://example.org/x' => 'crm_exercises_url', 'ftp://example.org/x' => 'crm_exercises_url', 'javascript:alert(1)' => 'crm_exercises_url', '//example.org/x' => 'crm_exercises_url', 'https://' => 'crm_exercises_url', 'https:///x' => 'crm_exercises_url', 'https://user@example.org/x' => 'crm_exercises_url',
		'https://user:pass@example.org/x' => 'crm_exercises_url', 'https://exa mple.org/x' => 'crm_exercises_url', "https://example.org/x\n" . 'y' => 'crm_exercises_url', 'https://example.org\\x' => 'crm_exercises_url', 'https://example.org/' . str_repeat( 'a', 500 ) => 'crm_exercises_url_long', '' => 'crm_exercises_url' ];
	$refused = [];

	foreach( $urls as $url => $expected )
		$refused[] = $code( $admin, 'crm-exercises/media-link', [ 'exercise' => '00002', 'url' => $url ] ) === '400 '. $expected;

	check( $cases( 'an address of another scheme, with no host, with a user or a password, with a blank, a line break or a backslash in it, or of more than 500 characters is refused, and nothing is written' ), array_unique( $refused ) === [ true ] && count( $media( '00002' ) ) === 5 && $code( $admin, 'crm-exercises/media-link', [ 'exercise' => '00002', 'url' => 123 ] ) === '400 crm_exercises_url' );
	$long = 'https://example.org/'. str_repeat( 'a', 480 );
	check( $cases( 'an address of exactly 500 characters, in capitals for the scheme, with a port and a place, is taken' ), $code( $admin, 'crm-exercises/media-link', [ 'exercise' => '00002', 'url' => $long ] ) === '200 -' && $code( $admin, 'crm-exercises/media-link', [ 'exercise' => '00002', 'url' => 'HTTPS://example.org:8443/a#b' ] ) === '200 -' );

	// --- what is typed is data ----------------------------------------------------------------------------------------------------
	$text = '[[/project/website/general/url]] [x] <b>bold</b> [template /x]';
	$typed = mxBody( $where, $admin, 'crm-exercises/media-link', [ 'exercise' => '00006', 'url' => 'https://example.org/[[/nino/dir]]/<i>?a=[x]', 'label' => $text ] )['media'] ?? [];
	$named = mxMade( $where, $admin, '00006', '[[x]]<b>.pdf', $samples['pdf'], [ 'label' => $text ] );
	$read = mxBody( $where, $admin, 'crm-exercises/media', [ 'exercise' => '00006' ] );
	check( $cases( '[, [[ and < in a label, an address and the name of a file are kept as they were typed and are read back as they were: no shortcode, no fill and no markup acts on them in the answers' ), ( $typed['label'] ?? '' ) === $text && $typed['url'] === 'https://example.org/[[/nino/dir]]/<i>?a=[x]'
		&& $named['label'] === $text && str_contains( $named['name'], '[[x]]<b>' ) === true && array_column( $read['media'] ?? [], 'label' ) === [ $text, $text ] && str_contains( (string) json_encode( $read ), 'example.org\/club' ) === false );
	$shown = mxVisit( $where, $admin, '/.crm/exercises/file/'. $named['id'] );
	check( $cases( 'the name of the file with [[ and < in it reaches the header of the download only as Files cleans it for a header' ), $shown['statusCode'] === 200 && str_contains( (string) $shown['header']['Content-Disposition'], '[[' ) === false && str_contains( (string) $shown['header']['Content-Disposition'], '<b>' ) === false && str_contains( (string) $shown['header']['Content-Disposition'], 'filename=' ) === true );

	// --- labels --------------------------------------------------------------------------------------------------------------------------
	$id = $pdf['id'];
	check( $cases( 'a label is changed with the label it was read with: the medium has the new one, trimmed' ), ( mxBody( $where, $admin, 'crm-exercises/media-label', [ 'id' => $id, 'label' => '  Scale, new  ', 'was' => 'The scale' ] )['media']['label'] ?? '' ) === 'Scale, new' );
	[ $status, $body ] = mxPost( $where, $admin, 'crm-exercises/media-label', [ 'id' => $id, 'label' => 'Other', 'was' => 'The scale' ] );
	check( $cases( 'a label written over a label that another window changed is refused: 409 with the code, the media as they are, and nothing is written' ), $status === 409 && ( $body['code'] ?? '' ) === 'crm_exercises_media_changed' && array_column( $body['media'] ?? [], 'label' )[0] === 'Scale, new' && $media( '00002' )[0]['label'] === 'Scale, new' );
	check( $cases( 'a label with no was is refused, one with a control character, a line break or a bidi mark, one of more than 200 characters, one that is no text: 400' ), $code( $admin, 'crm-exercises/media-label', [ 'id' => $id, 'label' => 'x' ] ) === '400 crm_exercises_was'
		&& $code( $admin, 'crm-exercises/media-label', [ 'id' => $id, 'label' => "a\x01b", 'was' => 'Scale, new' ] ) === '400 crm_exercises_label' && $code( $admin, 'crm-exercises/media-label', [ 'id' => $id, 'label' => "a\nb", 'was' => 'Scale, new' ] ) === '400 crm_exercises_label'
		&& $code( $admin, 'crm-exercises/media-label', [ 'id' => $id, 'label' => "a\u{202E}b", 'was' => 'Scale, new' ] ) === '400 crm_exercises_label' && $code( $admin, 'crm-exercises/media-label', [ 'id' => $id, 'label' => str_repeat( 'ä', 201 ), 'was' => 'Scale, new' ] ) === '400 crm_exercises_label_long'
		&& $code( $admin, 'crm-exercises/media-label', [ 'id' => $id, 'label' => [ 'x' ], 'was' => 'Scale, new' ] ) === '400 crm_exercises_label' && $media( '00002' )[0]['label'] === 'Scale, new' );
	check( $cases( 'a label of exactly 200 characters is taken, and the label of a medium that is none is the 404 and a bad id the 400' ), $code( $admin, 'crm-exercises/media-label', [ 'id' => $id, 'label' => str_repeat( 'ä', 200 ), 'was' => 'Scale, new' ] ) === '200 -'
		&& $code( $admin, 'crm-exercises/media-label', [ 'id' => 9999, 'label' => 'x', 'was' => '' ] ) === '404 crm_exercises_media' && $code( $admin, 'crm-exercises/media-label', [ 'id' => 'a', 'label' => 'x', 'was' => '' ] ) === '400 crm_exercises_media_id' );
	$code( $admin, 'crm-exercises/media-label', [ 'id' => $id, 'label' => 'The scale', 'was' => str_repeat( 'ä', 200 ) ] );

	// --- order ---------------------------------------------------------------------------------------------------------------------------
	$ids = array_column( $media( '00002' ), 'id' );
	$turned = array_reverse( $ids );
	$moved = mxBody( $where, $admin, 'crm-exercises/media-move', [ 'exercise' => '00002', 'ids' => $turned, 'was' => $ids ] );
	check( $cases( 'the media are put in the order that was sent: the answer and the list have it, and the positions are 0, 1, 2 ...' ), array_column( $moved['media'] ?? [], 'id' ) === $turned && array_column( $media( '00002' ), 'id' ) === $turned && array_column( $media( '00002' ), 'position' ) === range( 0, count( $turned ) - 1 ) );
	[ $status, $body ] = mxPost( $where, $admin, 'crm-exercises/media-move', [ 'exercise' => '00002', 'ids' => array_slice( $ids, 1 ), 'was' => $turned ] );
	check( $cases( 'an order that lacks a medium is a window that read an older list: 409, the media as they are, nothing written' ), $status === 409 && ( $body['code'] ?? '' ) === 'crm_exercises_media_changed' && array_column( $body['media'] ?? [], 'id' ) === $turned && array_column( $media( '00002' ), 'id' ) === $turned );
	check( $cases( 'an order with a medium that is not the exercise\'s, with a medium twice, with an id that is none or that is no list is refused, and nothing is written' ), $code( $admin, 'crm-exercises/media-move', [ 'exercise' => '00002', 'ids' => array_merge( $ids, [ $named['id'] ] ), 'was' => $turned ] ) === '409 crm_exercises_media_changed'
		&& $code( $admin, 'crm-exercises/media-move', [ 'exercise' => '00002', 'ids' => array_merge( $ids, [ $ids[0] ] ), 'was' => $turned ] ) === '400 crm_exercises_ids' && $code( $admin, 'crm-exercises/media-move', [ 'exercise' => '00002', 'ids' => [ 'a' ], 'was' => $turned ] ) === '400 crm_exercises_ids'
		&& $code( $admin, 'crm-exercises/media-move', [ 'exercise' => '00002', 'ids' => 'all', 'was' => $turned ] ) === '400 crm_exercises_ids' && array_column( $media( '00002' ), 'id' ) === $turned );
	// Two windows that name the same media in an older order: the second must not write its own over the first
	[ $status, $body ] = mxPost( $where, $admin, 'crm-exercises/media-move', [ 'exercise' => '00002', 'ids' => $ids, 'was' => $ids ] );
	check( $cases( 'an order sent by a window that read an older order of the same media is a window that read an older list: 409, the media as they are, nothing written - the order of the first window stands' ), $status === 409 && ( $body['code'] ?? '' ) === 'crm_exercises_media_changed' && array_column( $body['media'] ?? [], 'id' ) === $turned && array_column( $media( '00002' ), 'id' ) === $turned );
	check( $cases( 'an order sent with no order it was read in, or with one that is no list of ids, is refused as no order and nothing is written' ), $code( $admin, 'crm-exercises/media-move', [ 'exercise' => '00002', 'ids' => $ids ] ) === '400 crm_exercises_ids'
		&& $code( $admin, 'crm-exercises/media-move', [ 'exercise' => '00002', 'ids' => $ids, 'was' => 'all' ] ) === '400 crm_exercises_ids' && $code( $admin, 'crm-exercises/media-move', [ 'exercise' => '00002', 'ids' => $ids, 'was' => [ 'a' ] ] ) === '400 crm_exercises_ids' && array_column( $media( '00002' ), 'id' ) === $turned );
	check( $cases( 'the order given as texts is the same order' ), $code( $admin, 'crm-exercises/media-move', [ 'exercise' => '00002', 'ids' => array_map( 'strval', $ids ), 'was' => array_map( 'strval', $turned ) ] ) === '200 -' && array_column( $media( '00002' ), 'id' ) === $ids );

	// --- who may have a file: the one rule ------------------------------------------------------------------------------------------
	$ada = mxClient( $where, $admin, 'Ada Example' );
	$bob = mxClient( $where, $admin, 'Bob Beispiel' );
	$adaSession = mxMember( $where, 'ada', \Nino\Modules\Crm\Clients::group( (string) $ada['number'] ) );
	$bobSession = mxMember( $where, 'bob', \Nino\Modules\Crm\Clients::group( (string) $bob['number'] ) );
	$friend = mxMember( $where, 'friend', 'friends' );
	$inLibrary = mxMember( $where, 'hand', 'crm-exercises' );
	check( $cases( 'two clients with an account each, a member of no client and a member that was put in the group of the library by hand are signed in' ), $adaSession !== [] && $bobSession !== [] && $friend !== [] && $inLibrary !== [] );
	mxAssign( $where, (int) $ada['id'], '00002' );
	mxAssign( $where, (int) $bob['id'], '2' );

	$two = mxMade( $where, $admin, '2', 'Chord.pdf', $samples['pdf'] );
	$page = array_values( array_filter( $media( '00002' ), static fn( array $row ): bool => $row['kind'] === 'link' ) )[0];
	$stateOf = static fn( string $exercise, int $id ): string => (string) ( array_values( array_filter( (array) ( mxBody( $where, $admin, 'crm-exercises/media', [ 'exercise' => $exercise ] )['media'] ?? [] ), static fn( array $row ): bool => $row['id'] === $id ) )[0]['state'] ?? '-' );
	$route = static fn( array $medium ): string => '/.crm/exercises/file/'. $medium['id'];
	$unknown = mxVisit( $where, null, '/.crm/exercises/file/99999' );
	$asked = [ 'a visitor' => null, 'a member of no client' => $friend, 'a member of the group of the library' => $inLibrary, 'the account of another client' => $bobSession, 'a workbench account with neither permission' => $plain, 'an account with the permission of Files only' => $filesOnly ];
	$same = [];

	foreach( $asked as $who => $session )
		$same[$who] = mxSame( mxVisit( $where, $session, $route( $pdf ) ) ) === mxSame( $unknown ) && mxSame( mxVisit( $where, $session, $route( $pdf ) ) ) === mxSame( $unknown );

	check( $cases( 'the file of a medium is asked for by a visitor, a member of no client, a member of the group of the library, the account of another client, an account with no permission and one with the permission of Files only: each gets the same answer as an id nobody has, twice' ), array_values( array_unique( $same ) ) === [ true ] );
	check( $cases( 'that answer is a 404 in plain text that is kept by no cache, the same for every one of them' ), $unknown['statusCode'] === 404 && $unknown['body'] === 'Not Found' && str_starts_with( (string) $unknown['header']['Content-Type'], 'text/plain' ) && $unknown['header']['Cache-Control'] === 'no-store' && isset( $unknown['file'] ) === false );
	$strange = [];

	foreach( [ 'abc', '0', '01', '1/2', '99999999999', '-1', '1%20', '1.0' ] as $path )
		$strange[] = mxSame( mxVisit( $where, $adaSession, '/.crm/exercises/file/'. $path ) ) === mxSame( $unknown );

	check( $cases( 'an id that is none - letters, zero, a leading zero, a second segment, ten digits and more, a sign, a blank, a dot - is the same 404 for a client' ), array_unique( $strange ) === [ true ] );

	$mine = mxVisit( $where, $adaSession, $route( $pdf ) );
	$file = mxTx( $where, static fn( array &$a ): ?string => \Nino\Modules\Files::path( $a, $pdf['file'] ) );
	check( $cases( 'the client whose plan has the exercise gets the bytes: 200, the file named for the kernel, the type of the index, shown in place, kept by no cache, nosniff and a sandbox for a pdf' ), $mine['statusCode'] === 200 && $mine['file'] === $file && $mine['header']['Content-Type'] === 'application/pdf'
		&& str_starts_with( (string) $mine['header']['Content-Disposition'], 'inline;' ) && $mine['header']['Cache-Control'] === 'private, no-store' && $mine['header']['X-Content-Type-Options'] === 'nosniff' && $mine['header']['Content-Security-Policy'] === 'sandbox' );
	$saved = mxVisit( $where, $adaSession, $route( $pdf ). '?download=1' );
	check( $cases( '?download=1 saves it: attachment, and the policy that lets the bytes run nothing' ), str_starts_with( (string) $saved['header']['Content-Disposition'], 'attachment;' ) && str_contains( (string) $saved['header']['Content-Security-Policy'], "default-src 'none'" ) && str_contains( (string) $saved['header']['Content-Security-Policy'], 'sandbox' ) );
	$ranged = mxVisit( $where, $adaSession, $route( $pdf ), [ 'HTTP_RANGE' => 'bytes=0-9' ] );
	check( $cases( 'a request for a range is answered 206 with the range and its length' ), $ranged['statusCode'] === 206 && $ranged['header']['Content-Range'] === 'bytes 0-9/'. strlen( $samples['pdf'] ) && $ranged['header']['Content-Length'] === '10' );
	check( $cases( 'the owner with the permission of the CRM gets the file of every medium, the one with the permission of the CRM alone as well - and the file of the exercise 2 is the one of 2 and not of 00002' ),
		mxVisit( $where, $admin, $route( $pdf ) )['file'] === $file && mxVisit( $where, $crmOnly, $route( $two ) )['statusCode'] === 200 && mxVisit( $where, $crmOnly, $route( $pdf ) )['statusCode'] === 200 );
	check( $cases( 'a client has the files of the exercise of its plan and no other: the name of an exercise is text - the plan with 2 does not open a file of 00002, and the plan with 00002 none of 2' ), mxVisit( $where, $bobSession, $route( $two ) )['statusCode'] === 200 && mxVisit( $where, $adaSession, $route( $two ) )['statusCode'] === 404
		&& mxVisit( $where, $bobSession, $route( $pdf ) )['statusCode'] === 404 );
	check( $cases( 'a medium that is a link to a page has no file: the same 404 for the owner and for the client whose plan has the exercise' ), mxSame( mxVisit( $where, $admin, $route( $page ) ) ) === mxSame( $unknown ) && mxSame( mxVisit( $where, $adaSession, $route( $page ) ) ) === mxSame( $unknown ) );

	mxSet( $where, 'privacy_text', 'Privacy text' );
	check( $cases( 'a client with a step of the gate to take is answered like a stranger, and the owner is not touched by it' ), mxSame( mxVisit( $where, $adaSession, $route( $pdf ) ) ) === mxSame( $unknown ) && mxSame( mxVisit( $where, $adaSession, $route( $pdf ) ) ) === mxSame( $unknown ) && mxVisit( $where, $admin, $route( $pdf ) )['statusCode'] === 200 );
	mxSet( $where, 'privacy_text', '' );
	check( $cases( 'without the step the client has the file' ), mxVisit( $where, $adaSession, $route( $pdf ) )['statusCode'] === 200 );
	mxRun( $where, 'DELETE FROM exercise_items WHERE client_id = :client', [ 'client' => $ada['id'] ] );
	check( $cases( 'a client whose plan lost the exercise has no file of it' ), mxSame( mxVisit( $where, $adaSession, $route( $pdf ) ) ) === mxSame( $unknown ) );
	mxAssign( $where, (int) $ada['id'], '00002' );

	mxExercise( $where, $admin, '00007', 'Hidden', true );
	$secret = mxMade( $where, $admin, '00007', 'Secret.pdf', $samples['pdf'] );
	mxAssign( $where, (int) $ada['id'], '00007' );
	check( $cases( 'an exercise that is hidden from the choice is no less assigned: its file is the client\'s' ), mxVisit( $where, $adaSession, $route( $secret ) )['statusCode'] === 200 && mxVisit( $where, $bobSession, $route( $secret ) )['statusCode'] === 404 );

	// --- an index or a type that cannot be read is not "no file" -----------------------------------------------------------------------
	$index = (string) file_get_contents( $where. '/private/data/files.php' );
	file_put_contents( $where. '/private/data/files.php', "<?php\nreturn 'broken';\n" );
	$busy = mxVisit( $where, $adaSession, $route( $pdf ) );
	check( $cases( 'while the index of Files cannot be read a client who may have the file is answered 503 with the time to wait, the owner too, and a visitor is told 404 as ever' ), $busy['statusCode'] === 503 && $busy['header']['Retry-After'] === '5' && mxVisit( $where, $admin, $route( $pdf ) )['statusCode'] === 503
		&& mxSame( mxVisit( $where, null, $route( $pdf ) ) ) === mxSame( $unknown ) && mxSame( mxVisit( $where, $bobSession, $route( $pdf ) ) ) === mxSame( $unknown ) );
	check( $cases( 'the actions say the same of such an index: the list of the media and the upload are 503, and deleting a medium with a file is 503 and keeps the row' ), $code( $admin, 'crm-exercises/media', [ 'exercise' => '00002' ] ) === '503 crm_exercises_index' && $code( $admin, 'crm-exercises/media-upload', [ 'exercise' => '00002', 'name' => 'a.pdf', 'size' => 10, 'upload' => '', 'index' => 0, 'count' => 1 ], [ 'chunk' => '0123456789' ] ) === '503 crm_exercises_index'
		&& $code( $admin, 'crm-exercises/media-delete', [ 'id' => $pdf['id'] ] ) === '503 crm_exercises_index' && mxCount( $where, 'exercise_media', 'id = '. $pdf['id'] ) === 1 && ( mxLine( $where, $admin, 'exercises-files' )['state'] ?? '' ) === 'unreadable' && ( mxLine( $where, $admin, 'exercises-lost' )['state'] ?? '' ) === 'unreadable' );
	file_put_contents( $where. '/private/data/files.php', $index );
	check( $cases( 'with the index as it was the file is the client\'s' ), mxVisit( $where, $adaSession, $route( $pdf ) )['statusCode'] === 200 );

	$type = (string) file_get_contents( $where. '/private/elements/crm-exercises.php' );
	file_put_contents( $where. '/private/elements/crm-exercises.php', "<?php\nreturn 'broken';\n" );
	check( $cases( 'while the type of the exercises cannot be read a client is answered 503, the owner too, a stranger 404, and the actions that name an exercise say that the type cannot be read - not that there is no such exercise' ), mxVisit( $where, $adaSession, $route( $pdf ) )['statusCode'] === 503 && mxSame( mxVisit( $where, $bobSession, $route( $pdf ) ) ) === mxSame( $unknown )
		&& $code( $admin, 'crm-exercises/media', [ 'exercise' => '00002' ] ) === '503 crm_exercises_type' && $code( $admin, 'crm-exercises/media-link', [ 'exercise' => '00002', 'url' => 'https://example.org/x' ] ) === '503 crm_exercises_type' && $code( $admin, 'crm-exercises/library' ) === '503 crm_exercises_type' && mxCount( $where, 'exercise_media', 'exercise = \'00002\'' ) === count( $ids ) );
	file_put_contents( $where. '/private/elements/crm-exercises.php', $type );

	// --- a file that Files has lost ----------------------------------------------------------------------------------------------------
	$path = mxTx( $where, static fn( array &$a ): ?string => \Nino\Modules\Files::path( $a, $two['file'] ) );
	rename( (string) $path, $path. '.away' );
	$missing = mxVisit( $where, $bobSession, $route( $two ) );
	check( $cases( 'a file whose bytes are not on the disk is a 404 for the client who may have it, as for any other id, and the medium says missing' ), mxSame( $missing ) === mxSame( $unknown ) && $stateOf( '2', $two['id'] ) === 'missing'
		&& ( mxLine( $where, $admin, 'exercises-lost' )['count'] ?? 0 ) === 1 );
	rename( $path. '.away', (string) $path );
	mxTx( $where, static fn( array &$a ): mixed => \Nino\Modules\Files\Store::removeBytes( $a, $two['file'] ) );
	$goneAnswer = mxVisit( $where, $bobSession, $route( $two ) );
	check( $cases( 'a file Files carries as gone is a 410 for the client who may have it and the owner, and the same 404 as any unknown id for a stranger - and the medium says gone' ), $goneAnswer['statusCode'] === 410 && mxVisit( $where, $admin, $route( $two ) )['statusCode'] === 410 && mxSame( mxVisit( $where, $adaSession, $route( $two ) ) ) === mxSame( $unknown )
		&& $stateOf( '2', $two['id'] ) === 'gone' && ( mxLine( $where, $admin, 'exercises-lost' )['state'] ?? '' ) === 'lost' );
	$two = mxMade( $where, $admin, '2', 'Chord.pdf', $samples['pdf'] );

	// --- "create link" -------------------------------------------------------------------------------------------------------------------
	$made = mxBody( $where, $admin, 'crm-exercises/share-make', [ 'id' => $pdf['id'] ] );
	$token = substr( (string) ( $made['path'] ?? '' ), strlen( '/.crm/exercises/shared/' ) );
	check( $cases( 'a link is made for a file: the path ends in a token of 43 characters of base64url, the address is the site\'s absolute address of the path, and the medium has it' ), preg_match( '/^[A-Za-z0-9_-]{43}$/D', $token ) === 1 && $made['made'] === true && $made['url'] === 'https://example.org/club/.crm/exercises/shared/'. $token
		&& ( $media( '00002' )[0]['share']['path'] ?? '' ) === $made['path'] && mxRows( $where, 'SELECT token FROM exercise_shares' )[0]['token'] === $token );
	$second = mxBody( $where, $admin, 'crm-exercises/share-make', [ 'id' => $pdf['id'] ] );
	check( $cases( 'a second request gives the link there is - the same token - and makes no other row' ), $second['path'] === $made['path'] && $second['made'] === false && mxCount( $where, 'exercise_shares' ) === 1 );
	check( $cases( 'a link to a page has no link of its own to make: 409, and no row; a medium that is none is the 404' ), $code( $admin, 'crm-exercises/share-make', [ 'id' => $page['id'] ] ) === '409 crm_exercises_not_file' && $code( $admin, 'crm-exercises/share-make', [ 'id' => 9999 ] ) === '404 crm_exercises_media' && mxCount( $where, 'exercise_shares' ) === 1 );

	$shared = mxVisit( $where, null, '/.crm/exercises/shared/'. $token );
	check( $cases( 'anybody who has the link gets the raw file, with the headers of the file route and no referrer, noindex' ), $shared['statusCode'] === 200 && $shared['file'] === $file && $shared['header']['Content-Type'] === 'application/pdf' && $shared['header']['Cache-Control'] === 'private, no-store' && $shared['header']['X-Content-Type-Options'] === 'nosniff'
		&& $shared['header']['Content-Security-Policy'] === 'sandbox' && $shared['header']['Referrer-Policy'] === 'no-referrer' && $shared['header']['X-Robots-Tag'] === 'noindex' && str_starts_with( (string) $shared['header']['Content-Disposition'], 'inline;' ) );
	check( $cases( 'the link answers a range with 206, and ?download=1 saves the file' ), mxVisit( $where, null, '/.crm/exercises/shared/'. $token, [ 'HTTP_RANGE' => 'bytes=2-5' ] )['statusCode'] === 206 && str_starts_with( (string) mxVisit( $where, null, '/.crm/exercises/shared/'. $token. '?download=1' )['header']['Content-Disposition'], 'attachment;' ) );
	check( $cases( 'the link is a link for any account as for none: a client, a member of no client and the owner get the same bytes' ), mxVisit( $where, $adaSession, '/.crm/exercises/shared/'. $token )['file'] === $file && mxVisit( $where, $friend, '/.crm/exercises/shared/'. $token )['file'] === $file && mxVisit( $where, $admin, '/.crm/exercises/shared/'. $token )['file'] === $file );

	mxSet( $where, 'crm_host', 'crm.example.org' );
	mxSet( $where, 'portal_host', 'portal.example.org' );
	$hosts = [];

	foreach( [ 'example.org', 'crm.example.org', 'portal.example.org' ] as $host )
		$hosts[$host] = mxVisit( $where, null, '/.crm/exercises/shared/'. $token, [ 'HTTP_HOST' => $host ] )['file'] ?? '-';

	check( $cases( 'a link gives the file to a visitor on the host of the website, on the host of the CRM and on the host of the portal' ), array_values( array_unique( $hosts ) ) === [ $file ] );
	$onPortal = mxBody( $where, $admin, 'crm-exercises/share-make', [ 'id' => $pdf['id'] ], [ 'host' => 'crm.example.org' ] );
	check( $cases( 'the address of a link is the portal host\'s, as the portal owns the path' ), $onPortal['url'] === 'https://portal.example.org/.crm/exercises/shared/'. $token );
	check( $cases( 'on the host of the CRM and the host of the portal the file route answers the owner and the client of the host' ), mxVisit( $where, $adaSession, $route( $pdf ), [ 'HTTP_HOST' => 'portal.example.org' ] )['statusCode'] === 200 && mxVisit( $where, $admin, $route( $pdf ), [ 'HTTP_HOST' => 'crm.example.org' ] )['statusCode'] === 200 );
	mxSet( $where, 'crm_host', '' );
	mxSet( $where, 'portal_host', '' );

	$wrong = substr( $token, 0, 42 ). ( $token[42] === 'A' ? 'B' : 'A' );
	check( $cases( 'a token of the length of a token that is none, a token that is too short, too long and with other characters are the same 404 as any link that is none' ), ( static function() use ( $where, $token, $wrong, $unknown ): bool {

		foreach( [ $wrong, substr( $token, 0, 42 ), $token. 'A', substr( $token, 0, 42 ). '=', substr( $token, 0, 42 ). '/', str_repeat( 'A', 43 ), strtolower( $token ) === $token ? strtoupper( $token ) : strtolower( $token ) ] as $try )
			if( mxSame( mxVisit( $where, null, '/.crm/exercises/shared/'. $try ) ) !== mxSame( $unknown ) )
				return false;

		return true;
	} )() );

	check( $cases( 'a link that is taken back is the same 404, and a link made after it has another token, which gives the file while the old one does not' ), ( static function() use ( $where, $admin, $pdf, $token, $unknown, $file ): bool {

		$revoked = mxBody( $where, $admin, 'crm-exercises/share-revoke', [ 'id' => $pdf['id'] ] );
		$gone = mxSame( mxVisit( $where, null, '/.crm/exercises/shared/'. $token ) ) === mxSame( $unknown ) && mxSame( mxVisit( $where, null, '/.crm/exercises/shared/'. $token ) ) === mxSame( $unknown );
		$new = mxBody( $where, $admin, 'crm-exercises/share-make', [ 'id' => $pdf['id'] ] );
		$other = substr( (string) $new['path'], strlen( '/.crm/exercises/shared/' ) );

		return ( $revoked['revoked'] ?? null ) === true && $gone === true && $new['made'] === true && $other !== $token && mxVisit( $where, null, '/.crm/exercises/shared/'. $other )['file'] === $file && mxSame( mxVisit( $where, null, '/.crm/exercises/shared/'. $token ) ) === mxSame( $unknown );
	} )() );
	check( $cases( 'taking back a link that there is none of is no error: nothing was revoked' ), ( mxBody( $where, $admin, 'crm-exercises/share-revoke', [ 'id' => $page['id'] ] )['revoked'] ?? null ) === false && $code( $admin, 'crm-exercises/share-revoke', [ 'id' => 9999 ] ) === '404 crm_exercises_media' );

	$token = substr( (string) mxBody( $where, $admin, 'crm-exercises/share-make', [ 'id' => $pdf['id'] ] )['path'], strlen( '/.crm/exercises/shared/' ) );
	$short = static fn( string $seen ): array => [ $seen, mxVisit( $where, null, '/.crm/exercises/shared/'. $seen )['statusCode'] ];
	mxSet( $where, 'exercises_share_hits', '3' );
	mxTx( $where, static function( array &$a ): void {
		ninoCountersReset( $a );
	} );
	$fetches = [];

	foreach( [ str_repeat( 'x', 43 ), 'short', str_repeat( 'y', 44 ) ] as $tried )
		$fetches[] = mxVisit( $where, null, '/.crm/exercises/shared/'. $tried )['statusCode'];

	check( $cases( 'the fetches of a link are counted for the network address before the table is looked at: three tries at a token that is none, one of them of the wrong length, and the link that is right is the same 404 - over the number - for that address' ), $fetches === [ 404, 404, 404 ] && mxSame( mxVisit( $where, null, '/.crm/exercises/shared/'. $token ) ) === mxSame( $unknown ) );
	check( $cases( 'another network address is counted apart: the link gives the file to it' ), ( mxVisit( $where, null, '/.crm/exercises/shared/'. $token, [ 'REMOTE_ADDR' => '10.9.8.7' ] )['file'] ?? '' ) === $file );
	mxTx( $where, static function( array &$a ): void {
		ninoCountersReset( $a );
	} );
	$count = [];

	for( $i = 0; $i < 5; $i++ )
		$count[] = mxVisit( $where, null, '/.crm/exercises/shared/'. $token )['statusCode'];

	check( $cases( 'a link that is fetched within the number gives the file and the ones over the number are the 404' ), $count === [ 200, 200, 200, 404, 404 ] );
	mxSet( $where, 'exercises_share_hits', '600' );
	check( $cases( 'the setting is a whole number from 1 to 100000, 600 by default: 0, a sign, a leading zero, a text and a number above it are refused' ), ( static function() use ( $where ): bool {

		$a = mxRequest( $where );
		$answers = [];

		foreach( [ '0', '-1', '007', 'many', '100001', '', '1.5' ] as $value )
			$answers[] = \Nino\Modules\Crm\Settings::set( $a, 'exercises_share_hits', $value ) !== true;

		$ok = \Nino\Modules\Crm\Settings::set( $a, 'exercises_share_hits', '100000' ) === true && \Nino\Modules\Crm\Settings::set( $a, 'exercises_share_hits', '1' ) === true;
		\Nino\Modules\Crm\Settings::set( $a, 'exercises_share_hits', '600' );
		\Nino\Modules\Crm\Db::close( $a );

		return array_unique( $answers ) === [ true ] && $ok === true && \Nino\Modules\CrmExercises\Share::DEFAULT_HITS === 600;
	} )() );
	mxTx( $where, static function( array &$a ): void {
		ninoCountersReset( $a );
	} );

	// --- the way through /.files/<id> is shut to every member --------------------------------------------------------------------------
	check( $cases( 'the file of a medium is made visible to the members, as the owner can: the rule of Files would give it to the group that has the folder' ), mxTx( $where, static function( array &$a ) use ( $pdf ): bool {

		$changed = \Nino\Modules\Files::change( $a, $pdf['file'], [ 'visible' => true ], false );

		return is_array( $changed ) === true && $changed['file']['visible'] === true;
	}, $admin ) === true );
	$unknownFile = mxVisit( $where, null, '/.files/aaaaaaaaaaaa' );
	$byFiles = [];

	foreach( [ 'a visitor' => null, 'a member of no client' => $friend, 'a client' => $adaSession, 'a member that was put in the group of the library by hand' => $inLibrary, 'a workbench account without the permission of Files' => $crmOnly ] as $who => $session )
		$byFiles[$who] = mxSame( mxVisit( $where, $session, '/.files/'. $pdf['file'] ) ) === mxSame( $unknownFile );

	check( $cases( '/.files/<id> of a file of the library is the 404 of an id nobody has for a visitor, a member of no client, a client, a member of the group of the library - whoever put it there - and an account without the permission of Files' ), array_values( array_unique( $byFiles ) ) === [ true ] && $unknownFile['statusCode'] === 404 );
	check( $cases( 'the owner with the permission of Files gets the bytes there, as for any file' ), mxVisit( $where, $filesOnly, '/.files/'. $pdf['file'] )['statusCode'] === 200 && mxVisit( $where, $admin, '/.files/'. $pdf['file'] )['file'] === $file );
	$marked = mxTx( $where, static function( array &$a ): bool {

		$folder = \Nino\Modules\CrmExercises\Library::folder( $a );

		return is_array( \Nino\Modules\Files::markFolder( $a, (string) $folder['id'], true ) );
	}, $admin );
	$view = mxTx( $where, static function( array &$a ) use ( $inLibrary, $pdf, $marked ): array {

		$folder = \Nino\Modules\CrmExercises\Library::folder( $a );
		$member = \Nino\Modules\Members::current( $a );
		$browser = \Nino\Modules\Files::componentFilesBrowser( $a, [], '', [] );
		$form = \Nino\Modules\Files::componentFilesUpload( $a, [], '', [] );

		return [ 'marked' => $marked, 'group' => $member['group'] ?? '', 'folders' => \Nino\Modules\Files::folderAllowed( $a, $folder, $member, 'browse' ), 'upload' => \Nino\Modules\Files::folderAllowed( $a, $folder, $member, 'upload' ),
			'read' => \Nino\Modules\Files::allowed( $a, \Nino\Modules\Files::file( $a, $pdf['file'] ) ?? [], false ), 'browser' => $browser, 'form' => $form, 'name' => $folder['name'] ];
	}, $inLibrary );
	check( $cases( 'the browser and the upload form of Files show the folder of the library to no member - not to the one that was put in its group, though the folder is the upload folder of the group and its file is visible' ), $view['marked'] === true && $view['group'] === 'crm-exercises' && $view['folders'] === false && $view['upload'] === false && $view['read'] === false
		&& str_contains( $view['browser'], $view['name'] ) === false && str_contains( $view['browser'], 'Scale' ) === false && str_contains( $view['form'], $view['name'] ) === false && str_contains( $view['form'], 'type="file"' ) === false );
	mxTx( $where, static function( array &$a ): void {

		$folder = \Nino\Modules\CrmExercises\Library::folder( $a );
		\Nino\Modules\Files::markFolder( $a, (string) $folder['id'], false );
		\Nino\Modules\Files::change( $a, \Nino\Modules\Files::files( $a, (string) $folder['id'] )[0]['id'], [ 'visible' => false ], false );
	}, $admin );
	$crmFolderMembers = mxTx( $where, static function( array &$a ): array {

		$folders = [];

		foreach( \Nino\Modules\Files\Store::read( $a )['folders'] as $id => $folder )
			if( preg_match( \Nino\Modules\Crm\Clients::GROUP, (string) $folder['group'] ) === 1 )
				$folders[] = (string) $id;

		return $folders;
	} );
	check( $cases( 'the folder of the library is among the folders of no client, with CrmFiles on or off' ), in_array( mxFolders( $where )[0]['id'], $crmFolderMembers, true ) === false );


	// --- an account that is off is no account of a client ---------------------------------------------------------------------------------
	$off = [];

	foreach( [ 'cora' => 'a client that is switched off', 'dan' => 'an account that is switched off', 'eve' => 'an account the client has taken away' ] as $name => $what ) {

		$client = mxClient( $where, $admin, ucfirst( $name ). ' Example' );
		$session = mxMember( $where, $name, \Nino\Modules\Crm\Clients::group( (string) $client['number'] ) );
		mxAssign( $where, (int) $client['id'], '00002' );
		$off[$name] = [ $client, $session, mxVisit( $where, $session, $route( $pdf ) )['statusCode'] ];
	}

	check( $cases( 'three more clients with an account and the exercise in their plans have the file before anything is switched off' ), array_column( $off, 2 ) === [ 200, 200, 200 ] );
	$answered = [];
	$answered['client'] = mxAnswer( $where, $admin, 'crm-clients/active', [ 'id' => (string) $off['cora'][0]['id'], 'active' => false ] );
	mxTx( $where, static function( array &$a ) use ( $where, $off ): void {

		\Nino\Modules\CrmPortal\Accounts::switchAccount( $a, mxAccountId( $where, 'dan@example.org' ), false );
		\Nino\Modules\CrmPortal\Accounts::removeAccount( $a, (int) $off['eve'][0]['id'], mxAccountId( $where, 'eve@example.org' ) );
	} );
	$sameAs = [];

	foreach( $off as $name => [ , $session ] )
		$sameAs[$name] = mxSame( mxVisit( $where, $session, $route( $pdf ) ) ) === mxSame( $unknown ) && mxSame( mxVisit( $where, $session, $route( $pdf ) ) ) === mxSame( $unknown );

	check( $cases( 'the account of a client that is switched off, an account that the owner switched off and an account that was taken from its client get the same 404 as a stranger, twice' ), $answered['client'] === '200 -' && array_values( $sameAs ) === [ true, true, true ] );

	// A client that is switched off in the middle of a session (the window between the two writes of the switch): the session of its account is still good, and the portal lets the account in no more
	$fay = mxClient( $where, $admin, 'Fay Example' );
	$faySession = mxMember( $where, 'fay', \Nino\Modules\Crm\Clients::group( (string) $fay['number'] ) );
	mxAssign( $where, (int) $fay['id'], '00002' );
	$before = mxVisit( $where, $faySession, $route( $pdf ) )['statusCode'];
	mxRun( $where, 'UPDATE clients SET active = 0 WHERE id = :id', [ 'id' => $fay['id'] ] );
	check( $cases( 'the account whose session is still good but whose client is off gets the same 404 as a stranger, twice - and had the file before' ), $before === 200 && ( mxTx( $where, static fn( array &$a ): bool => \Nino\Modules\Members::current( $a ) !== null, $faySession ) ) === true
		&& mxSame( mxVisit( $where, $faySession, $route( $pdf ) ) ) === mxSame( $unknown ) && mxSame( mxVisit( $where, $faySession, $route( $pdf ) ) ) === mxSame( $unknown ) );

	// --- every step of the gate that the portal knows ---------------------------------------------------------------------------------------
	$data = static function( array &$a ): void {
		$register = './crm/portal/slots';
		$a[$register]['ready']['probe'] = [ 'package' => 'crm-exercises', 'key' => 'probe', 'ready' => static fn( array &$appData, array $client ): bool => false ];
	};
	check( $cases( 'a client whose data the portal still asks for (the step data of the gate) is answered like a stranger, twice, the owner is not touched, and without the step the client has the file' ),
		mxSame( mxVisit( $where, $adaSession, $route( $pdf ), [], $data ) ) === mxSame( $unknown ) && mxSame( mxVisit( $where, $adaSession, $route( $pdf ), [], $data ) ) === mxSame( $unknown ) && mxVisit( $where, $admin, $route( $pdf ), [], $data )['statusCode'] === 200
		&& mxVisit( $where, $adaSession, $route( $pdf ) )['statusCode'] === 200 && ( mxTx( $where, static function( array &$a ) use ( $data ): string {

			$data( $a );

			return \Nino\Modules\CrmPortal\Gate::pending( $a, \Nino\Modules\Crm\Clients::get( $a, 1 ) ?? [ 'id' => 1 ] );
		} ) ) === 'data' );

	// --- an exercise that is gone, with its row left behind ---------------------------------------------------------------------------------
	mxExercise( $where, $admin, '00008', 'Gone' );
	$lone = mxMade( $where, $admin, '00008', 'Lone.pdf', $samples['pdf'] );
	$loneToken = substr( (string) mxBody( $where, $admin, 'crm-exercises/share-make', [ 'id' => $lone['id'] ] )['path'], strlen( '/.crm/exercises/shared/' ) );
	mxAssign( $where, (int) $ada['id'], '00008' );
	check( $cases( 'before the exercise is gone the owner, the client and the link have its file' ), mxVisit( $where, $admin, $route( $lone ) )['statusCode'] === 200 && mxVisit( $where, $adaSession, $route( $lone ) )['statusCode'] === 200 && mxVisit( $where, null, '/.crm/exercises/shared/'. $loneToken )['statusCode'] === 200 );
	$typeFile = $where. '/private/elements/crm-exercises.php';
	$typeData = (array) include $typeFile;

	foreach( $typeData as $key => $bucket )
		if( is_array( $bucket ) === true && isset( $bucket['00008'] ) === true )
			unset( $typeData[$key]['00008'] );

	file_put_contents( $typeFile, "<?php\nreturn ". var_export( $typeData, true ). ";\n" );
	check( $cases( 'an exercise that is gone with its medium left behind has no file for the link, the owner and the client: the same 404 as an id nobody has' ), mxSame( mxVisit( $where, null, '/.crm/exercises/shared/'. $loneToken ) ) === mxSame( $unknown ) && mxSame( mxVisit( $where, $admin, $route( $lone ) ) ) === mxSame( $unknown )
		&& mxSame( mxVisit( $where, $adaSession, $route( $lone ) ) ) === mxSame( $unknown ) );
	mxBody( $where, $admin, 'crm-exercises/media-delete', [ 'id' => $lone['id'] ] );
	mxRun( $where, 'DELETE FROM exercise_items WHERE exercise = \'00008\'' );

	// --- a file that is no file of the library -------------------------------------------------------------------------------------------------
	$outside = mxMade( $where, $admin, '00002', 'Outside.pdf', $samples['pdf'] );
	$outToken = substr( (string) mxBody( $where, $admin, 'crm-exercises/share-make', [ 'id' => $outside['id'] ] )['path'], strlen( '/.crm/exercises/shared/' ) );
	check( $cases( 'a file in the library is served to the owner, the client and the link' ), mxVisit( $where, $admin, $route( $outside ) )['statusCode'] === 200 && mxVisit( $where, $adaSession, $route( $outside ) )['statusCode'] === 200 && mxVisit( $where, null, '/.crm/exercises/shared/'. $outToken )['statusCode'] === 200 );
	mxTx( $where, static function( array &$a ) use ( $outside ): void {

		$elsewhere = \Nino\Modules\Files\Store::addFolder( $a, 'elsewhere', 'Elsewhere' );
		\Nino\Modules\Files\Store::moveFile( $a, $outside['file'], (string) $elsewhere['id'] );
	} );
	check( $cases( 'a row that names a file outside the folders of the library has no bytes for anybody: the owner, the client and the link get the same 404' ), mxSame( mxVisit( $where, $admin, $route( $outside ) ) ) === mxSame( $unknown ) && mxSame( mxVisit( $where, $adaSession, $route( $outside ) ) ) === mxSame( $unknown )
		&& mxSame( mxVisit( $where, null, '/.crm/exercises/shared/'. $outToken ) ) === mxSame( $unknown ) );
	mxBody( $where, $admin, 'crm-exercises/media-delete', [ 'id' => $outside['id'] ] );

	// --- no mail about a folder of the library ---------------------------------------------------------------------------------------------------
	$mails = [];
	$mailed = mxTx( $where, static function( array &$a ) use ( &$mails, $samples, $pdf ): array {

		mxTransport( $a, $mails );
		$folder = \Nino\Modules\CrmExercises\Library::folder( $a );
		$group = \Nino\Modules\Files\Store::addFolder( $a, 'friends', 'Shared' );
		$made = [];

		foreach( [ (string) $folder['id'], (string) $group['id'] ] as $target ) {

			$file = bin2hex( random_bytes( 6 ) );
			\Nino\Filesystem::forceDir( $a, \Nino\Modules\Files\Store::BYTES );
			file_put_contents( (string) \Nino\Modules\Files\Store::bytes( $a, $file, 'pdf' ), $samples['pdf'] );
			\Nino\Modules\Files\Store::addFile( $a, $file, [ 'folder' => $target, 'name' => 'Mail.pdf', 'ext' => 'pdf', 'size' => strlen( $samples['pdf'] ), 'mime' => 'application/pdf', 'sha256' => hash( 'sha256', $samples['pdf'] ), 'by' => [ 'kind' => 'owner', 'id' => '' ], 'visible' => true, 'final' => false, 'created' => gmdate( \Nino\Modules\Files\Store::TIME ) ], 0 );
			$made[] = $file;
		}

		$answers = [];
		$answers['library change'] = \Nino\Modules\Files::change( $a, $made[0], [ 'visible' => true ], true );
		$answers['library notify'] = \Nino\Modules\Files::notify( $a, [ $made[0] ], true );
		$inLibraryMails = count( $mails );
		$answers['group notify'] = \Nino\Modules\Files::notify( $a, [ $made[1] ], true );

		foreach( $made as $file )
			\Nino\Modules\Files\Store::deleteFile( $a, $file );

		\Nino\Modules\Files\Store::deleteFolder( $a, (string) $group['id'] );

		return [ 'library' => $inLibraryMails, 'group' => count( $mails ) - $inLibraryMails, 'answers' => $answers ];
	}, $admin );
	check( $cases( 'the owner who shows a file of the library to the members, or tells them of it, mails no account in the group of the library - while the same call for the folder of another group mails its member (the mail is a mail of the suite)' ), $mailed['library'] === 0 && $mailed['group'] === 1 && is_array( $mailed['answers']['library change'] ) && is_array( $mailed['answers']['library notify'] ) );

	// --- fields an upload must not take --------------------------------------------------------------------------------------------------------
	$friends = mxTx( $where, static fn( array &$a ): array => \Nino\Modules\Files\Store::addFolder( $a, 'friends', 'Shared' ) );
	$knownFiles = array_keys( mxLibraryFiles( $where ) );
	$mails = [];
	$push = static function( array &$a ) use ( &$mails ): void {
		mxTransport( $a, $mails );
	};
	[ $status, $body ] = mxPost( $where, $admin, 'crm-exercises/media-upload', [ 'exercise' => '00002', 'name' => 'Pushed.pdf', 'size' => strlen( $samples['pdf'] ), 'upload' => '', 'index' => 0, 'count' => 1, 'folder' => $friends['id'], 'id' => $pdf['file'], 'file' => $pdf['file'], 'replace' => true, 'visible' => true, 'notify' => true, 'page' => '/x' ], [ 'chunk' => $samples['pdf'], 'hook' => $push ] );
	$pushed = $body['media']['file'] ?? '';
	$entry = mxIndex( $where )['files'][$pushed] ?? [];
	check( $cases( 'an upload with the fields folder, id, file, replace, visible, notify and page put in is put in the folder of the library, not visible, with nobody mailed - and no file of another folder or of another medium is touched' ), $status === 200 && in_array( $pushed, $knownFiles, true ) === false && ( $entry['folder'] ?? '' ) === mxFolders( $where )[0]['id'] && ( $entry['visible'] ?? true ) === false
		&& $mails === [] && \count( \Nino\Modules\Files\Store::class === '' ? [] : array_filter( mxIndex( $where )['files'], static fn( array $file ): bool => $file['folder'] === $friends['id'] ) ) === 0 );
	mxBody( $where, $admin, 'crm-exercises/media-delete', [ 'id' => $body['media']['id'] ?? 0 ] );
	mxTx( $where, static function( array &$a ) use ( $friends ): void {
		\Nino\Modules\Files\Store::deleteFolder( $a, (string) $friends['id'] );
	} );

	// --- a database that another process holds -------------------------------------------------------------------------------------------------
	if( $files === false ) {

		mxExercise( $where, $admin, '00010', 'Locked' );
		$sentenceBusy = mxTx( $where, static fn( array &$a ): string => \Nino\Modules\Crm\Surface\Texts::word( $a, 'exercises.veto-unreadable' ) );
		$lock = mxLock( $where );
		$locked = [
			'visitor' => mxVisit( $where, null, $route( $pdf ) ), 'unknown' => mxVisit( $where, null, '/.crm/exercises/file/99999' ), 'client' => mxVisit( $where, $adaSession, $route( $pdf ) ), 'owner' => mxVisit( $where, $admin, $route( $pdf ) ),
			'shared' => mxVisit( $where, null, '/.crm/exercises/shared/'. $token ), 'shared none' => mxVisit( $where, null, '/.crm/exercises/shared/'. str_repeat( 'B', 43 ) ),
		];
		$panelLocked = mxTx( $where, static fn( array &$a ): array => ninoCall( $a, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'type' => 'crm-exercises', 'uri' => '00010' ], 'elements/delete' ), $admin );
		$apiLocked = mxAnswer( $where, $admin, 'elements/delete', [ 'type' => 'crm-exercises', 'uri' => '00010' ] );
		$freed = mxUnlock( $lock );
		check( $cases( 'a real lock of another process: the process holds the database' ), $lock[2] === 'locked' && $freed === 'free' );
		check( $cases( 'while another process holds the database every request for a file - a stranger\'s, a client\'s, the owner\'s, a link\'s and a wrong link\'s - is the 503 with the time to wait, and no 404' ), ( static function() use ( $locked ): bool {

			foreach( $locked as $answer )
				if( $answer['statusCode'] !== 503 || ( $answer['header']['Retry-After'] ?? '' ) !== '5' || isset( $answer['file'] ) === true )
					return false;

			return true;
		} )() );
		check( $cases( 'after the lock the answers are as they were: the client and the link have the file, a stranger is told 404 as ever' ), mxVisit( $where, $adaSession, $route( $pdf ) )['statusCode'] === 200 && mxVisit( $where, null, '/.crm/exercises/shared/'. $token )['statusCode'] === 200 && mxSame( mxVisit( $where, $friend, $route( $pdf ) ) ) === mxSame( $unknown ) );
		check( $cases( 'deleting an exercise while the database cannot be read is vetoed: the panel Elements says 409 with the sentence of the package, the endpoint is 503, and the exercise is still there' ), $panelLocked[0] === 409 && ( $panelLocked[1]['error'] ?? '' ) === $sentenceBusy && $sentenceBusy !== '' && str_starts_with( $apiLocked, '503' )
			&& in_array( '00010', array_column( mxBody( $where, $admin, 'elements/list', [ 'type' => 'crm-exercises', 'locale' => 'de_DE' ] )['elements'] ?? [], 'uri' ), true ) );
		mxAnswer( $where, $admin, 'elements/delete', [ 'type' => 'crm-exercises', 'uri' => '00010' ] );
	}

	// --- a file that a medium names is held in Files ----------------------------------------------------------------------------------
	$panel = [ \Nino\Admin\Admin::class, 'handlePost' ];
	$held = mxTx( $where, static function( array &$a ) use ( $panel, $pdf ): array {

		$sentence = \Nino\Modules\Crm\Surface\Texts::word( $a, 'exercises.held-file' );
		$folder = \Nino\Modules\CrmExercises\Library::folder( $a );
		$other = \Nino\Modules\Files\Store::addFolder( $a, 'crm-exercises', 'Second' );
		$answers = [];

		$answers['delete'] = ninoCall( $a, $panel, [ 'id' => $pdf['file'] ], 'files/delete' );
		$answers['remove'] = ninoCall( $a, $panel, [ 'id' => $pdf['file'] ], 'files/remove' );
		$answers['move'] = ninoCall( $a, $panel, [ 'id' => $pdf['file'], 'folder' => $other['id'] ], 'files/save' );
		$answers['rename'] = ninoCall( $a, $panel, [ 'id' => $pdf['file'], 'name' => 'Renamed.pdf' ], 'files/save' );
		$answers['write'] = \Nino\Modules\Files::writeFile( $a, $pdf['file'], 'new bytes' );
		$answers['folder-move'] = \Nino\Modules\Files::moveFolder( $a, (string) $folder['id'], 'elsewhere' );
		$answers['folder-rename'] = \Nino\Modules\Files::renameFolder( $a, (string) $folder['id'], 'Exercises, renamed' );
		$answers['folder-move-empty'] = \Nino\Modules\Files::moveFolder( $a, (string) $other['id'], 'elsewhere' );
		$answers['folder-delete'] = \Nino\Modules\Files::deleteFolder( $a, (string) $other['id'] );
		$name = \Nino\Modules\Files::file( $a, $pdf['file'] )['name'];
		\Nino\Modules\Files::renameFile( $a, $pdf['file'], 'Scale.pdf' );
		\Nino\Modules\Files::renameFolder( $a, (string) $folder['id'], \Nino\Modules\CrmExercises\Library::name( $a ) );

		return [ 'sentence' => $sentence, 'answers' => $answers, 'name' => $name, 'bytes' => (string) @file_get_contents( (string) ( \Nino\Modules\Files::path( $a, $pdf['file'] ) ?? '/nonexistent' ) ) ];
	}, $admin );
	$says = static fn( array $answer ): bool => $answer[0] === 409 && $answer[1]['code'] === 'files_held' && $answer[1]['params'] === [ $held['sentence'] ];
	check( $cases( 'in the panel of Files deleting, removing and moving a file that a medium names is a 409 with the sentence of the package, and the file is as it was' ), $says( $held['answers']['delete'] ) && $says( $held['answers']['remove'] ) && $says( $held['answers']['move'] ) && $held['sentence'] !== '' && $held['bytes'] === $samples['pdf'] );
	check( $cases( 'overwriting such a file and moving the folder of the library are held as well, and renaming the file and the folder is free' ), $held['answers']['write'] === 'held' && $held['answers']['folder-move'] === 'held' && $held['answers']['folder-move-empty'] === 'held' && $held['answers']['rename'][0] === 200 && is_array( $held['answers']['folder-rename'] ) && $held['name'] === 'Renamed.pdf' );
	check( $cases( 'deleting a folder of the library that holds no file a medium names is free: the second folder is gone' ), is_array( $held['answers']['folder-delete'] ) );
	$files = mxLibraryFiles( $where );
	check( $cases( 'the file the aborted upload left, which no medium names, is the owner\'s to delete in Files: nothing holds it - and the status line then counts none' ), ( static function() use ( $where, $files, $admin ): bool {

		$stray = array_values( array_filter( $files, static fn( array $file ): bool => $file['name'] === 'Cut.pdf' ) );

		return count( $stray ) === 1 && is_array( mxTx( $where, static fn( array &$a ): array|string => \Nino\Modules\Files::deleteFile( $a, $stray[0]['id'] ), $admin ) ) && ( mxLine( $where, $admin, 'exercises-files' )['state'] ?? '' ) === 'ok';
	} )() );

	mxRun( $where, 'ALTER TABLE exercise_media RENAME TO exercise_media_away' );
	$unreadable = mxTx( $where, static fn( array &$a ): array|string => \Nino\Modules\Files::deleteFile( $a, $pdf['file'] ), $admin );
	mxRun( $where, 'ALTER TABLE exercise_media_away RENAME TO exercise_media' );
	check( $cases( 'where the database cannot be read the change of a file is held (fail closed), and with the table back the file is held for the reason of the medium' ), $unreadable === 'held' && mxCount( $where, 'exercise_media', 'id = '. $pdf['id'] ) === 1 );

	// --- deleting a medium: the row and its link, COMMIT, then the file --------------------------------------------------------------------------
	$log = $where. '/held.log';
	$watch = static function( array &$a ) use ( $log ): void {
		\Nino\Callbacks::registerCallback( $a, '/files/held', static function( array &$appData, array &$asked ) use ( $log ): void {

			$pdo = \Nino\Modules\Crm\Db::pdo( $appData );
			$row = \Nino\Modules\Crm\Db::row( $appData, 'SELECT id FROM exercise_media WHERE file = :file', [ 'file' => (string) ( $asked['file']['id'] ?? '' ) ] );

			// A transaction that is open refuses another to begin: the question is asked outside the one of the package, or it is no question of Files
			try {
				$pdo->exec( 'BEGIN IMMEDIATE' );
				$pdo->exec( 'ROLLBACK' );
				$open = false;
			}
			catch( \PDOException $e ) {
				$open = true;
			}

			file_put_contents( $log, json_encode( [ $asked['op'], $row !== null, $open ] ). "\n", FILE_APPEND );
		} );
	};
	$spot = static fn( string $name ): string => (string) ( array_values( array_filter( $media( '00002' ), static fn( array $row ): bool => $row['name'] === $name ) )[0]['id'] ?? '0' );
	$before = count( $media( '00002' ) );
	[ $status, $body ] = mxPost( $where, $admin, 'crm-exercises/media-delete', [ 'id' => $pdf['id'] ], [ 'hook' => $watch ] );
	check( $cases( 'a medium with a file and a link is deleted: the row and the link are gone, the others of the exercise have the places 0, 1, 2 ... and the file is deleted from Files and from the disk' ), $status === 200 && $body['file'] === 'deleted' && mxCount( $where, 'exercise_media', 'id = '. $pdf['id'] ) === 0 && mxCount( $where, 'exercise_shares' ) === 0
		&& count( $media( '00002' ) ) === $before - 1 && array_column( $media( '00002' ), 'position' ) === range( 0, $before - 2 ) && isset( mxLibraryFiles( $where )[$pdf['file']] ) === false && is_file( $file ) === false );
	check( $cases( 'Files was asked about the deletion when the row was gone and when no transaction of the database was open: row, COMMIT, then the file' ), trim( (string) file_get_contents( $log ) ) === json_encode( [ 'delete', false, false ] ) );
	check( $cases( 'the link of a deleted medium is the same 404, and so is its file route for the owner' ), mxSame( mxVisit( $where, null, '/.crm/exercises/shared/'. $token ) ) === mxSame( $unknown ) && mxSame( mxVisit( $where, $admin, $route( $pdf ) ) ) === mxSame( $unknown ) );
	check( $cases( 'a link to a page is deleted with no file to delete, and a medium that is none is the 404' ), ( mxBody( $where, $admin, 'crm-exercises/media-delete', [ 'id' => $page['id'] ] )['file'] ?? '' ) === 'none' && $code( $admin, 'crm-exercises/media-delete', [ 'id' => $page['id'] ] ) === '404 crm_exercises_media' && $code( $admin, 'crm-exercises/media-delete', [ 'id' => 'x' ] ) === '400 crm_exercises_media_id' );
	$after = mxPost( $where, $admin, 'crm-exercises/media-delete', [ 'id' => $secret['id'] ] );
	check( $cases( 'after the deletion nothing holds the file and nothing names it: no row, no file in the folder' ), $after[1]['file'] === 'deleted' && mxCount( $where, 'exercise_media', 'file = \''. $secret['file'] .'\'' ) === 0 && isset( mxLibraryFiles( $where )[$secret['file']] ) === false );

	// --- deleting an exercise ---------------------------------------------------------------------------------------------------------------
	$veto = mxPost( $where, $admin, 'elements/delete', [ 'type' => 'crm-exercises', 'uri' => '00002' ] );
	$sentence = mxTx( $where, static fn( array &$a ): string => \Nino\Modules\Crm\Surface\Texts::word( $a, 'exercises.veto-used' ) );
	check( $cases( 'an exercise that an assignment names is not deleted: 409 crm_elements_vetoed with the sentence of the package, which is none of the forms the kernel\'s sentences have; the exercise and its media stay' ), $veto[0] === 409 && $veto[1]['code'] === 'crm_elements_vetoed' && $veto[1]['error'] === $sentence && $sentence !== ''
		&& preg_match( '/does not exist|could not be written/', $sentence ) !== 1 && in_array( '00002', array_column( mxBody( $where, $admin, 'elements/list', [ 'type' => 'crm-exercises', 'locale' => 'de_DE' ] )['elements'] ?? [], 'uri' ), true ) && count( $media( '00002' ) ) === $before - 2 );
	mxRun( $where, 'INSERT INTO exercise_templates ( title, changed ) VALUES ( \'Standard\', \'2026-12-12T10:00:00Z\' )' );
	mxRun( $where, 'INSERT INTO exercise_template_items ( template, exercise, position, day_offset, rhythm, times ) VALUES ( 1, \'00003\', 0, NULL, \'once\', 0 )' );
	check( $cases( 'an exercise that a line of a standard plan names is not deleted either' ), mxAnswer( $where, $admin, 'elements/delete', [ 'type' => 'crm-exercises', 'uri' => '00003' ] ) === '409 crm_elements_vetoed' && mxCount( $where, 'exercise_media', 'exercise = \'00003\'' ) === 11 );
	$panelVeto = mxTx( $where, static fn( array &$a ): array => ninoCall( $a, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'type' => 'crm-exercises', 'uri' => '00003' ], 'elements/delete' ), $admin );
	check( $cases( 'the panel Elements is vetoed the same way' ), $panelVeto[0] === 409 && mxCount( $where, 'exercise_media', 'exercise = \'00003\'' ) === 11 );
	mxRun( $where, 'INSERT INTO exercise_items ( client_id, exercise, position, created ) VALUES ( :client, \'00099\', 5, \'2026-12-12T10:00:00Z\' )', [ 'client' => $ada['id'] ] );
	mxRun( $where, 'DELETE FROM exercise_template_items' );
	mxRun( $where, 'DELETE FROM exercise_templates' );
	$files = count( mxLibraryFiles( $where ) );
	$rowsOf = static fn( string $exercise ): array => array_column( mxRows( $where, 'SELECT file FROM exercise_media WHERE exercise = :exercise AND file <> \'\'', [ 'exercise' => $exercise ] ), 'file' );
	$of3 = $rowsOf( '00003' );
	mxBody( $where, $admin, 'crm-exercises/share-make', [ 'id' => (int) ( mxRows( $where, 'SELECT id FROM exercise_media WHERE exercise = \'00003\' LIMIT 1' )[0]['id'] ) ] );
	check( $cases( 'an exercise nobody names is deleted though another exercise is named that is gone already (an assignment of a missing exercise holds up no other): 200' ), mxAnswer( $where, $admin, 'elements/delete', [ 'type' => 'crm-exercises', 'uri' => '00003' ] ) === '200 -' );
	check( $cases( 'the media and the links of a deleted exercise are deleted, and then their files from Files and from the disk - the other exercises keep theirs' ), mxCount( $where, 'exercise_media', 'exercise = \'00003\'' ) === 0 && mxCount( $where, 'exercise_shares' ) === 0 && count( mxLibraryFiles( $where ) ) === $files - count( $of3 )
		&& array_intersect( $of3, array_keys( mxLibraryFiles( $where ) ) ) === [] && glob( $where. '/private/data/files/*.*' ) !== false && count( array_filter( $of3, static fn( string $id ): bool => glob( $where. '/private/data/files/'. $id. '.*' ) !== [] ) ) === 0 && mxCount( $where, 'exercise_media', 'exercise = \'00002\'' ) === $before - 2 );
	mxBody( $where, $admin, 'crm-exercises/share-make', [ 'id' => (int) ( mxRows( $where, 'SELECT id FROM exercise_media WHERE exercise = \'00006\' AND file <> \'\' LIMIT 1' )[0]['id'] ) ] );
	$of6 = $rowsOf( '00006' );
	$deleted = mxTx( $where, static fn( array &$a ): array => ninoCall( $a, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'type' => 'crm-exercises', 'uri' => '00006' ], 'elements/delete' ), $admin );
	check( $cases( 'deleting an exercise in the panel Elements clears its media the same way: rows, links and files' ), $deleted[0] === 200 && mxCount( $where, 'exercise_media', 'exercise = \'00006\'' ) === 0 && mxCount( $where, 'exercise_shares' ) === 0 && array_intersect( $of6, array_keys( mxLibraryFiles( $where ) ) ) === [] && $of6 !== [] );

	// --- the library, and what the status counts ---------------------------------------------------------------------------------------------
	$library = [];

	foreach( mxBody( $where, $admin, 'crm-exercises/library' )['exercises'] ?? [] as $row )
		$library[$row['id']] = $row;

	check( $cases( 'the library lists the exercises with the numbers of their media, their assignments and their standard plans - and the exercise that is gone but has a row is listed as not there' ), ( $library['00002']['assignments'] ?? -1 ) === 5 && ( $library['00002']['media'] ?? -1 ) === $before - 2 && ( $library['2']['assignments'] ?? -1 ) === 1 && ( $library['00099']['exists'] ?? true ) === false
		&& isset( $library['00003'] ) === false && ( $library['00005']['media'] ?? -1 ) === 0 && ( $library['00002']['exists'] ?? false ) === true );
	$lost = mxLine( $where, $admin, 'exercises-lost' );
	check( $cases( 'the line of the media with no file counts the one whose file Files carries as gone, and the line of the files with no medium counts none' ), ( $lost['state'] ?? '' ) === 'lost' && ( $lost['count'] ?? 0 ) === 1 && ( $lost['fixable'] ?? true ) === false && ( mxLine( $where, $admin, 'exercises-files' )['state'] ?? '' ) === 'ok' );
	check( $cases( 'both lines are hints, and the sentence of each state is there in both languages of the surface' ), ( static function() use ( $where, $admin ): bool {

		$lines = array_column( array_filter( (array) ( mxBody( $where, $admin, 'crm/status' )['lines'] ?? [] ), static fn( array $line ): bool => in_array( $line['key'], [ 'exercises-files', 'exercises-lost' ], true ) ), null, 'key' );

		foreach( [ 'de_DE', 'en_US' ] as $locale ) {

			$words = (array) require dirname( __DIR__ ). '/Surface/text/'. $locale. '.php';

			foreach( [ 'files-label', 'files-ok', 'files-stray', 'files-unreadable', 'files-off', 'lost-label', 'lost-ok', 'lost-lost', 'lost-unreadable', 'lost-off', 'held-file', 'held-folder', 'held-unreadable', 'veto-used', 'veto-unreadable', 'gone' ] as $word )
				if( trim( (string) ( $words['exercises.'. $word] ?? '' ) ) === '' )
					return false;
		}

		return count( $lines ) === 2 && ( $lines['exercises-files']['hint'] ?? false ) === true && ( $lines['exercises-lost']['hint'] ?? false ) === true;
	} )() );

	check( $cases( 'the case ran with no warning or notice of PHP' ), ninoWarnings() === [] );
}

mxCases( 'files-off', false );
mxCases( 'files-on', true );

$a = mxRequest( ninoSandboxDir( ninoSandbox( 'end' ) ) );
ninoDone( $a );

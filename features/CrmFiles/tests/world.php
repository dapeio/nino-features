<?php
declare(strict_types=1);

// The helpers of the suites of the package that need the kernel, which the suite has loaded before it requires this file: the sandboxes, the requests, the clients, the projects and the files of a world

function cfRequest( string $sandbox, array $set = [] ): array {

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
	$appData['./nino/test/sandbox']						= $sandbox;
	$appData									= $set + $appData;

	\Nino\Html::init( $appData );

	// The look of the site's mails, which a project has from its wizard, and the facts of the website the links of a mail are built on
	if( is_file( $GLOBALS['root']. '/_admin/install/library/base/text/global.php' ) === true )
		\Nino\Html::addFills( $appData, (array) include $GLOBALS['root']. '/_admin/install/library/base/text/global.php', '*' );

	\Nino\Html::addFills( $appData, [ '[[/nino/dir]]' => '', '[[/project/website/general/url]]' => 'example.org/club', '[[/project/company/contact/email]]' => 'owner@example.org', '[[/project/company/general/name]]' => 'The Club' ], '*' );
	\Nino\Csrf::init( $appData );
	\Nino\Auth::init( $appData );
	\Nino\Modules::callModules( $appData, 'init' );

	return $appData;
}

/**
 *	A sandbox with the core, Files and the package on (and, where asked, more), the accounts of the suite and the first request
 *
 *	@param		string		$name
 *	@param		array 		$more					Keys of features to switch on after the package
 *
 *	@return 	array											[ project, folder of the sandbox, request ]
 */
function cfWorld( string $name, array $more = [], array $first = [ 'crm', 'files', 'crm-files' ] ): array {

	$project = ninoSandbox( $name );
	$GLOBALS['cfSandboxes'][] = ninoSandboxDir( $project );

	foreach( array_merge( [ 'basis', 'members' ], $first, $more ) as $key ) {
		$done = \Nino\Features::activate( $project, $key );

		if( $done !== true )
			fwrite( STDERR, 'activating '. $key. ': '. ( is_string( $done ) === true ? $done : 'refused' ). "\n" );
	}

	$where = ninoSandboxDir( $project );
	$request = cfRequest( $where );
	$GLOBALS['cfInitWarnings'] = ninoWarnings();

	\Nino\Auth::insertUser( $request, 'admin@example.org', 'correct horse battery staple', [ '/*' ] );
	\Nino\Auth::insertUser( $request, 'plain@example.org', 'plain password', [] );
	\Nino\Auth::insertUser( $request, 'crm@example.org', 'crm password', [ '/_admin/crm/manage' ] );
	ninoWarnings();

	return [ $project, $where, $request ];
}

function cfSignIn( array &$appData, string $who ): void {

	$passwords = [ 'admin@example.org' => 'correct horse battery staple', 'plain@example.org' => 'plain password', 'crm@example.org' => 'crm password' ];

	$_SESSION = [];
	unset( $appData['./nino/auth/current'] );

	if( $who !== '' )
		\Nino\Auth::loginUser( $appData, $who, $passwords[$who] );

	// The session is a global of the process: each request of the suite takes the one of the app data it is made with, and the account it makes current is kept with it
	$appData['./cf/session'] = $_SESSION;
	$appData['./cf/auth'] = $appData['./nino/auth/current'] ?? null;
}

/**
 *	Speak as the account that cfSignIn() signed in: its session, and the account the kernel made current with it
 */
function cfOwner( array &$appData ): void {

	$_SESSION = $appData['./cf/session'] ?? [];

	if( is_array( $appData['./cf/auth'] ?? null ) === true )
		$appData['./nino/auth/current'] = $appData['./cf/auth'];
	else
		unset( $appData['./nino/auth/current'] );
}

function cfPost( array &$appData, string $action, mixed $data = [], array $o = [] ): array {

	cfOwner( $appData );

	$token = array_key_exists( 'token', $o ) === true ? (string) $o['token'] : \Nino\Csrf::getToken( $appData );
	$server = [ 'REMOTE_ADDR' => '127.0.0.1', 'CONTENT_TYPE' => 'application/json' ];

	if( $token !== '' )
		$server['HTTP_X_CSRF_TOKEN'] = $token;

	$request = ninoVisit( $appData, '/crm/api', 'POST', $server );
	$request['/nino/http/request']['body'] = json_encode( [ 'action' => $action, 'data' => $data ] );
	$posted = $_POST;
	$files = $_FILES;
	$_POST = [];
	$_FILES = $o['files'] ?? [];

	try {
		\Nino\Http::response( $appData, $request );
	}
	finally {
		$_POST = $posted;
		$_FILES = $files;
	}

	return [ (int) $request['/nino/http/response']['statusCode'], $request['/nino/http/response']['body'] ?? null, $request ];
}

function cfCode( array $answer ): string {

	return $answer[0]. ' '. ( is_array( $answer[1] ) === true && is_string( $answer[1]['code'] ?? null ) === true ? $answer[1]['code'] : '-' );
}

function cfAnswer( array &$appData, string $action, mixed $data = [] ): string {

	return cfCode( cfPost( $appData, $action, $data ) );
}

function cfBody( array &$appData, string $action, mixed $data = [] ): array {

	[ $status, $body ] = cfPost( $appData, $action, $data );

	return $status === 200 && is_array( $body ) === true ? $body : [];
}

/**
 *	A page or a file of the site, as a visitor asks for it: the request of the site, the route, the callbacks of the route
 *
 *	@return 	array											[ status, response ]
 */
function cfGet( array &$web, string $uri, array $server = [] ): array {

	cfOwner( $web );
	$request = ninoVisit( $web, $uri, 'GET', $server + [ 'REMOTE_ADDR' => '127.0.0.1' ] );
	\Nino\Http::response( $web, $request );

	return [ (int) $request['/nino/http/response']['statusCode'], $request['/nino/http/response'] ];
}

/**
 *	A client with an address, made through the endpoint
 *
 *	@return 	array											The client as the answer has it; [] where it was not made
 */
function cfClient( array &$web, array $fields = [] ): array {

	return (array) ( cfBody( $web, 'crm-clients/save', $fields + [ 'name' => 'Ada Example', 'street' => 'Weg 1', 'zip' => '12345', 'city' => 'Berlin', 'country' => 'DE' ] )['client'] ?? [] );
}

/**
 *	A project made the way a package makes one, with the folder where it is asked for
 *
 *	@return 	array|string							The answer of Projects::add()
 */
function cfProject( array &$web, int $client, string $title = 'Mix', bool $folder = true ): array|string {

	return \Nino\Modules\Crm\Projects::add( $web, $client, [ 'title' => $title, 'packages' => $folder === true ? [ 'crm-files' => [ 'folder' => true ] ] : [] ], [ 'source' => 'crm-files', 'text' => 'Made by the suite' ] );
}

/**
 *	A file with its bytes in a folder of Files
 *
 *	@return 	array											The entry with its id
 */
function cfFile( array &$web, string $folder, string $name, string $bytes, array $by = [ 'kind' => 'owner', 'id' => '' ], bool $visible = true, string $mime = 'audio/mpeg', int $age = 5, bool $final = false ): array {

	[ $clean, $ext ] = \Nino\Modules\Files\Store::cleanName( $name );
	$id = bin2hex( random_bytes( 6 ) );

	\Nino\Filesystem::forceDir( $web, \Nino\Modules\Files\Store::BYTES );
	file_put_contents( (string) \Nino\Modules\Files\Store::bytes( $web, $id, $ext ), $bytes );

	$entry = \Nino\Modules\Files\Store::addFile( $web, $id, [ 'folder' => $folder, 'name' => $clean, 'ext' => $ext, 'size' => strlen( $bytes ), 'mime' => $mime, 'sha256' => hash( 'sha256', $bytes ),
		'by' => $by, 'visible' => $visible, 'final' => $final, 'created' => gmdate( \Nino\Modules\Files\Store::TIME, time() - $age ) ], 0 );

	return is_array( $entry ) === true ? $entry : [];
}

function cfIndex( array &$web ): array {

	$state = \Nino\Filesystem::getFileContent( $web, '/data/files.php', [] );

	return is_array( $state ) === true ? $state : [];
}

/**
 *	The group of a client, as Files has it
 */
function cfGroup( array $client ): string {

	return \Nino\Modules\Crm\Clients::group( (string) $client['number'] );
}

/**
 *	A row of the database of the CRM, for a pin that says nothing of it changed
 */
function cfRows( array &$web, string $sql, array $params = [] ): array {

	return \Nino\Modules\Crm\Db::rows( $web, $sql, $params );
}

/**
 *	The folders of the groups of the clients: the id of every folder of Files whose group is the group of a client number
 */
function cfClientFolders( array &$web ): array {

	return array_keys( array_filter( cfIndex( $web )['folders'] ?? [], static fn( array $folder ): bool => preg_match( '/^k-[0-9]{4,}$/D', (string) $folder['group'] ) === 1 ) );
}

/**
 *	One request of the site as a browser makes it: the route, the callbacks of the route, and what the kernel does once the answer is finished
 *
 *	@return 	array											The request
 */
function cfServe( array &$appData, string $uri, string $method = 'GET', array $post = [], bool $csrf = true, array $files = [], array $server = [] ): array {

	$_POST = $post + ( $method === 'POST' && $csrf === true ? [ '_csrf' => \Nino\Csrf::getToken( $appData ) ] : [] );
	$_FILES = $files;
	$request = ninoVisit( $appData, $uri, $method, $server + [ 'REMOTE_ADDR' => '127.0.0.1' ] );
	\Nino\Http::response( $appData, $request );
	$_POST = [];
	$_FILES = [];

	return $request;
}

/**
 *	The sentence the transport of the suite takes the mails with: nothing is sent, and what was handed over is kept for a test to read
 */
function cfTransport( array &$appData, array &$mails ): void {

	\Nino\Callbacks::registerCallback( $appData, \Nino\Mail::TRANSPORT, static function( array &$appData, array &$mail ) use ( &$mails ): void {
		$mails[] = $mail;
		$mail['sent'] = true;
	} );
}

/**
 *	Make a member of the group of a client and sign it in the way a member does: a link is mailed, the page it opens asks, the button of that page signs in. The session the member keeps is put away under its name
 *
 *	@return 	array											The account
 */
function cfMember( array &$web, array &$mails, string $name, string $group ): array {

	$account = \Nino\Modules\Members::add( $web, $name. '@example.org', ucfirst( $name ), $group );

	ninoCounterSet( $web, 'members-tries', [] );
	ninoCounterSet( $web, 'ratelimit', [] );
	$_SESSION = [];
	unset( $web['./nino/auth/current'] );

	$count = count( $mails );

	if( \Nino\Modules\Members::link( $web, $account, 'login' ) !== true || preg_match( '~href="https://example\.org/club/\.members/login\?t=([A-Za-z0-9_-]+)"~', (string) ( $mails[$count]['body'] ?? '' ), $found ) !== 1 )
		return $account + [ 'signed' => false ];

	cfServe( $web, '/.members/login?t='. $found[1] );
	cfServe( $web, '/.members/confirm', 'POST', [ 'token' => $found[1] ] );
	$web['./cf/members'][$name] = $_SESSION;

	return $account + [ 'signed' => ( \Nino\Modules\Members::current( $web )['id'] ?? '' ) === $account['id'] ];
}

/**
 *	Speak as a member that was signed in by cfMember(), or as a visitor ('')
 */
function cfAs( array &$web, string $who ): void {

	$_SESSION = $who === '' ? [] : (array) ( $web['./cf/members'][$who] ?? [] );
	unset( $web['./nino/auth/current'] );
}

/**
 *	What the file route of Files says to the person who speaks now
 *
 *	@return 	int												The status
 */
function cfDownload( array &$web, string $id, string $query = '' ): int {

	$request = cfServe( $web, '/.files/'. $id. $query );

	return (int) $request['/nino/http/response']['statusCode'];
}

/**
 *	A file part as php hands it over: a stored chunk the suite made
 */
function cfPart( array &$web, string $bytes ): array {

	$path = ninoSandboxDir( $web ). '/chunk-'. bin2hex( random_bytes( 4 ) );
	file_put_contents( $path, $bytes );

	return [ 'name' => 'blob', 'type' => 'application/octet-stream', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => strlen( $bytes ) ];
}

/**
 *	One chunk through the endpoint, as the script of the surface posts it: a multipart post whose fields are the action and its data, and whose file part is the chunk
 *
 *	@return 	array											[ status, body, request ]
 */
function cfChunk( array &$web, string $action, array $fields, array $part ): array {

	cfOwner( $web );
	$token = \Nino\Csrf::getToken( $web );
	$request = ninoVisit( $web, '/crm/api', 'POST', [ 'REMOTE_ADDR' => '127.0.0.1', 'CONTENT_TYPE' => 'multipart/form-data; boundary=suite', 'HTTP_X_CSRF_TOKEN' => $token ] );
	$_POST = [ 'action' => $action, 'data' => json_encode( $fields ) ];
	$_FILES = [ 'chunk' => $part ];

	try {
		\Nino\Http::response( $web, $request );
	}
	finally {
		$_POST = [];
		$_FILES = [];
	}

	return [ (int) $request['/nino/http/response']['statusCode'], $request['/nino/http/response']['body'] ?? null, $request ];
}

/**
 *	A file posted in chunks, in order: the answer of one carries the upload id of the next
 *
 *	@return 	array											The answers of the chunks that were posted - it stops at the first that is not a 200
 */
function cfUpload( array &$web, string $folder, string $name, string $bytes, array $extra = [], ?int $chunk = null ): array {

	$chunk ??= \Nino\Modules\Files\Store::chunkBytes( $web );
	$count = max( 1, (int) ceil( strlen( $bytes ) / $chunk ) );
	$upload = '';
	$answers = [];

	for( $index = 0; $index < $count; $index++ ) {

		$answer = cfChunk( $web, 'crm-files/upload', $extra + [ 'folder' => $folder, 'name' => $name, 'size' => strlen( $bytes ), 'upload' => $upload, 'index' => $index, 'count' => $count ], cfPart( $web, substr( $bytes, $index * $chunk, $chunk ) ) );
		$answers[] = $answer;

		if( $answer[0] !== 200 )
			break;

		$upload = (string) ( $answer[1]['upload'] ?? '' );
	}

	return $answers;
}

/**
 *	A file posted by a member to the upload route of Files, in one chunk, as the form of [files-upload] posts it: the member is the one cfAs() speaks as
 *
 *	@return 	array											[ status, the answer of the route ]
 */
function cfMemberUpload( array &$web, string $folder, string $name, string $bytes ): array {

	$request = cfServe( $web, '/.files/upload', 'POST', [ 'folder' => $folder, 'name' => $name, 'size' => (string) strlen( $bytes ), 'upload' => '', 'index' => '0', 'count' => '1' ], true, [ 'chunk' => cfPart( $web, $bytes ) ] );

	return [ (int) $request['/nino/http/response']['statusCode'], $request['/nino/http/response']['body'] ?? null ];
}

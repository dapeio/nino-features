<?php
declare(strict_types=1);

// The helpers of the suite of the portal part of the package: copying and removing folders, the sandboxes, the requests of the owner and of the customers, the clients, the documents and the accounts of a world. The suite has loaded the kernel before it requires this file

function dpCopy( string $from, string $to, array $skip = [] ): void {

	mkdir( $to, 0755, true );

	foreach( array_diff( (array) scandir( $from ), [ '.', '..' ] ) as $name ) {

		if( in_array( $name, $skip, true ) === true )
			continue;

		if( is_dir( $from. '/'. $name ) === true )
			dpCopy( $from. '/'. $name, $to. '/'. $name, $skip );
		else
			copy( $from. '/'. $name, $to. '/'. $name );
	}
}

function dpRemove( string $folder ): void {

	if( is_dir( $folder ) === false && is_link( $folder ) === false )
		return;

	if( is_link( $folder ) === true ) {
		unlink( $folder );

		return;
	}

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? @rmdir( (string) $item->getPathname() ) : @unlink( (string) $item->getPathname() );

	@rmdir( $folder );
}

/**
 *	Wait until a file is there, or a number of seconds have gone: signal files are how the processes of the suite wait for one another
 */
function dpAwait( string $file, int $seconds = 30 ): bool {

	for( $waited = 0; $waited < $seconds * 1000; $waited++ ) {

		clearstatcache( true, $file );

		if( is_file( $file ) === true )
			return true;

		usleep( 1000 );
	}

	return false;
}

function dpRequest( string $sandbox, array $set = [] ): array {

	$appData = [ './nino/uid' => $sandbox ];
	\Nino\AppData::prepare( $appData );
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

	if( is_file( $GLOBALS['root']. '/_admin/install/library/base/text/global.php' ) === true )
		\Nino\Html::addFills( $appData, (array) include $GLOBALS['root']. '/_admin/install/library/base/text/global.php', '*' );

	\Nino\Html::addFills( $appData, [ '[[/nino/dir]]' => '', '[[/project/website/general/url]]' => 'example.org/club', '[[/project/company/contact/email]]' => 'owner@example.org', '[[/project/company/general/name]]' => 'The Club' ], '*' );
	\Nino\Csrf::init( $appData );
	\Nino\Auth::init( $appData );
	\Nino\Modules::callModules( $appData, 'init' );

	return $appData;
}

/**
 *	A sandbox with the features on, the accounts of the suite and the first request
 *
 *	@return 	array											[ project, folder of the sandbox, request ]
 */
function dpWorld( string $name, array $features ): array {

	$project = ninoSandbox( $name );
	$GLOBALS['dpSandboxes'][] = ninoSandboxDir( $project );

	foreach( $features as $key ) {
		$done = \Nino\Features::activate( $project, $key );

		if( $done !== true )
			fwrite( STDERR, 'activating '. $key. ': '. ( is_string( $done ) === true ? $done : 'refused' ). "\n" );
	}

	$where = ninoSandboxDir( $project );
	$request = dpRequest( $where );
	$GLOBALS['dpInitWarnings'] = ninoWarnings();

	\Nino\Auth::insertUser( $request, 'admin@example.org', 'correct horse battery staple', [ '/*' ] );
	\Nino\Auth::insertUser( $request, 'plain@example.org', 'plain password', [] );
	ninoWarnings();

	return [ $project, $where, $request ];
}

function dpSignIn( array &$appData, string $who ): void {

	$passwords = [ 'admin@example.org' => 'correct horse battery staple', 'plain@example.org' => 'plain password' ];

	$_SESSION = [];
	unset( $appData['./nino/auth/current'] );

	if( $who !== '' )
		\Nino\Auth::loginUser( $appData, $who, $passwords[$who] );

	$appData['./dp/session'] = $_SESSION;
	$appData['./dp/auth'] = $appData['./nino/auth/current'] ?? null;
}

/**
 *	Speak as the account that dpSignIn() signed in: its session, and the account the kernel made current with it
 */
function dpOwner( array &$appData ): void {

	$_SESSION = $appData['./dp/session'] ?? [];

	if( is_array( $appData['./dp/auth'] ?? null ) === true )
		$appData['./nino/auth/current'] = $appData['./dp/auth'];
	else
		unset( $appData['./nino/auth/current'] );
}

function dpPost( array &$appData, string $action, mixed $data = [], array $o = [] ): array {

	dpOwner( $appData );

	// A draft is saved and finalised from the version that was read, as the surface does; a finalising confirms the year of the date of the draft
	if( is_array( $data ) === true && isset( $data['id'] ) === true && in_array( $action, [ 'crm-documents/save', 'crm-documents/remove', 'crm-documents/finalise' ], true ) === true && array_key_exists( 'version', $data ) === false ) {

		$held = \Nino\Modules\Crm\Db::row( $appData, 'SELECT state, version, SUBSTR( date, 1, 4 ) AS year FROM documents WHERE id = :id', [ 'id' => (int) $data['id'] ] );

		if( $held !== null && ( $held['state'] === 'draft' || $action === 'crm-documents/save' ) )
			$data['version'] = (string) $held['version'];

		if( $held !== null && $action === 'crm-documents/finalise' && array_key_exists( 'closed_year', $data ) === false && (int) $held['year'] < (int) date( 'Y' ) )
			$data['closed_year'] = (string) $held['year'];
	}

	$token = array_key_exists( 'token', $o ) === true ? (string) $o['token'] : \Nino\Csrf::getToken( $appData );
	$server = [ 'REMOTE_ADDR' => '127.0.0.1', 'CONTENT_TYPE' => 'application/json' ];

	if( $token !== '' )
		$server['HTTP_X_CSRF_TOKEN'] = $token;

	$_SERVER['REQUEST_METHOD'] = 'POST';
	$request = ninoVisit( $appData, '/crm/api', 'POST', $server );
	$request['/nino/http/request']['body'] = json_encode( [ 'action' => $action, 'data' => $data ] );
	$posted = $_POST;
	$_POST = [];

	try {
		\Nino\Http::response( $appData, $request );
	}
	finally {
		$_POST = $posted;
	}

	return [ (int) $request['/nino/http/response']['statusCode'], $request['/nino/http/response']['body'] ?? null, $request ];
}

function dpCode( array $answer ): string {

	return $answer[0]. ' '. ( is_array( $answer[1] ) === true && is_string( $answer[1]['code'] ?? null ) === true ? $answer[1]['code'] : '-' );
}

function dpAnswer( array &$appData, string $action, mixed $data = [] ): string {

	return dpCode( dpPost( $appData, $action, $data ) );
}

function dpBody( array &$appData, string $action, mixed $data = [] ): array {

	[ $status, $body ] = dpPost( $appData, $action, $data );

	return $status === 200 && is_array( $body ) === true ? $body : [];
}

function dpClient( array &$web, array $fields = [] ): array {

	return (array) ( dpBody( $web, 'crm-clients/save', $fields + [ 'name' => 'Ada Example', 'street' => 'Weg 1', 'zip' => '12345', 'city' => 'Berlin', 'country' => 'DE' ] )['client'] ?? [] );
}

function dpProject( array &$web, int $client, string $title = 'Mix' ): array {

	$made = \Nino\Modules\Crm\Projects::add( $web, $client, [ 'title' => $title, 'packages' => [] ], [ 'source' => 'crm-documents', 'text' => 'Made by the suite' ] );

	return is_array( $made ) === true ? $made['project'] : [];
}

/**
 *	A draft made through the endpoint: the first line is one of a hundred euros
 */
function dpDraft( array &$web, string $category, int $client, array $more = [] ): array {

	$plain = in_array( $category, [ 'contract', 'privacy', 'information' ], true );
	$base = [ 'category' => $category, 'client_id' => $client, 'template_key' => [ 'offer' => 'offer', 'invoice' => 'invoice', 'credit' => 'credit-note', 'contract' => 'contract', 'privacy' => 'privacy', 'information' => 'information' ][$category] ]
		+ ( $plain === true ? [ 'title' => 'Title of '. $category ] : [ 'lines' => [ [ 'title' => 'Mix', 'qty' => '1', 'price' => '100,00' ] ] ] );

	return (array) ( dpBody( $web, 'crm-documents/save', $more + $base )['document'] ?? [] );
}

/**
 *	A draft made and finalised through the endpoint
 */
function dpFinal( array &$web, string $category, int $client, array $more = [] ): array {

	$draft = dpDraft( $web, $category, $client, $more );

	return $draft === [] ? [] : (array) ( dpBody( $web, 'crm-documents/finalise', [ 'id' => $draft['id'] ] )['document'] ?? [] );
}

function dpRows( array &$web, string $sql, array $params = [] ): array {

	return \Nino\Modules\Crm\Db::rows( $web, $sql, $params );
}

function dpRow( array &$web, int $id ): array {

	return (array) \Nino\Modules\Crm\Db::row( $web, 'SELECT * FROM documents WHERE id = :id', [ 'id' => $id ] );
}

/**
 *	The group of a client, as Members has it
 */
function dpGroup( array $client ): string {

	return \Nino\Modules\Crm\Clients::group( (string) $client['number'] );
}

/**
 *	The mails that wait in the outbox, by the hash of their key: kind and recipient. Read before the outbox is delivered
 *
 *	@return 	array											sha256 of the key => [ kind, to ]
 */
function dpQueue( array &$web ): array {

	$state = \Nino\Filesystem::getFileContent( $web, '/data/mail-queue.php', [] );
	$state = is_string( $state ) === true ? json_decode( $state, true ) : $state;
	$found = [];

	foreach( (array) ( is_array( $state ) === true ? ( $state['waiting'] ?? [] ) : [] ) as $mail )
		$found[(string) $mail['key']] = [ (string) $mail['kind'], (string) $mail['to'] ];

	return $found;
}

/**
 *	What the outbox holds under a key: [ kind, to ]; null for none
 */
function dpQueued( array &$web, string $key ): ?array {

	return dpQueue( $web )[hash( 'sha256', $key )] ?? null;
}

function dpTransport( array &$appData, array &$mails ): void {

	\Nino\Callbacks::registerCallback( $appData, \Nino\Mail::TRANSPORT, static function( array &$appData, array &$mail ) use ( &$mails ): void {
		$mails[] = $mail;
		$mail['sent'] = true;
	} );
}

function dpServe( array &$appData, string $uri, string $method = 'GET', array $post = [], bool $csrf = true, array $server = [] ): array {

	$_POST = $post + ( $method === 'POST' && $csrf === true ? [ '_csrf' => \Nino\Csrf::getToken( $appData ) ] : [] );
	$_SERVER['REQUEST_METHOD'] = $method;
	$request = ninoVisit( $appData, $uri, $method, $server + [ 'REMOTE_ADDR' => '127.0.0.1' ] );
	\Nino\Http::response( $appData, $request );
	$_POST = [];

	return $request;
}

/**
 *	Make a member of the group of a client and sign it in the way a member does: a link is mailed, the page it opens asks, the button of that page signs in
 *
 *	@return 	array											The account, with signed (whether it is the current account now)
 */
function dpMember( array &$web, array &$mails, string $name, string $group ): array {

	$account = \Nino\Modules\Members::add( $web, $name. '@example.org', ucfirst( $name ), $group );

	ninoCounterSet( $web, 'members-tries', [] );
	ninoCounterSet( $web, 'ratelimit', [] );
	$_SESSION = [];
	unset( $web['./nino/auth/current'] );

	$count = count( $mails );

	if( \Nino\Modules\Members::link( $web, $account, 'login' ) !== true || preg_match( '~href="https://example\.org/club/\.members/login\?t=([A-Za-z0-9_-]+)"~', (string) ( $mails[$count]['body'] ?? '' ), $found ) !== 1 )
		return $account + [ 'signed' => false ];

	dpServe( $web, '/.members/login?t='. $found[1] );
	dpServe( $web, '/.members/confirm', 'POST', [ 'token' => $found[1] ] );
	$web['./dp/members'][$name] = $_SESSION;

	return $account + [ 'signed' => ( \Nino\Modules\Members::current( $web )['id'] ?? '' ) === $account['id'] ];
}

/**
 *	Speak as a member that dpMember() signed in, or as a visitor ('')
 */
function dpAs( array &$web, string $who ): void {

	$_SESSION = $who === '' ? [] : (array) ( $web['./dp/members'][$who] ?? [] );
	unset( $web['./nino/auth/current'] );
}

/**
 *	The seller of a site and the templates, as the owner enters them
 */
function dpSetupSeller( array &$web ): void {

	dpAnswer( $web, 'crm/settings-save', [ 'seller_name' => 'Studio Example', 'seller_street' => 'Hauptstr. 2', 'seller_zip' => '10115', 'seller_city' => 'Berlin', 'seller_country' => 'DE', 'seller_contact' => 'Max Example', 'seller_phone' => '+49 30 123456',
		'seller_email' => 'studio@example.org', 'vat_id' => 'DE123456789', 'tax_id' => '12/345/67890', 'iban' => 'DE89 3704 0044 0532 0130 00', 'paypal' => 'StudioExample' ] );

	\Nino\Modules\Crm\Status::fix( $web, 'templates-offer' );
}

/**
 *	The entries of the logbook of a client, the newest first
 */
function dpLog( array &$web, int $client ): array {

	$page = \Nino\Modules\Crm\Logbook::of( $web, [ 'client' => $client ], null, 200 );

	return is_array( $page ) === true ? $page['rows'] : [];
}

/**
 *	Start a process of the suite: this file again, in the mode 'worker'
 *
 *	@return 	array											[ process, pipes ]
 */
function dpSpawn( string $file, array $args, array $env = [] ): array {

	$process = proc_open( array_merge( [ PHP_BINARY, '-d', 'error_reporting=-1', $file ], $args ), [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes, null, $env + getenv() );

	return [ $process, $pipes ];
}

/**
 *	What a process wrote, and its end: [ output, errors, status ]
 */
function dpFinish( array $spawned ): array {

	[ $process, $pipes ] = $spawned;
	$out = (string) stream_get_contents( $pipes[1] );
	$err = (string) stream_get_contents( $pipes[2] );
	fclose( $pipes[1] );
	fclose( $pipes[2] );

	return [ $out, $err, proc_close( $process ) ];
}

/**
 *	A request of the site the way the server builds it - the modules that draw a page, the routes of the project, the session of a member - and answered the way the kernel answers a page; the work after the answer is run and the outbox is delivered, and
 *	the mails that went out are in $GLOBALS['dpMails']
 *
 *	@param		string		$where
 *	@param		array 		&$web					The world: where the sessions of the members are kept (dpMember())
 *	@param		string		$who					ann, bob, ... or '' for a visitor
 *	@param		string		$uri
 *	@param		string		$method
 *	@param		array 		$post					What the form posts; the token of the session is added unless 'token' is false
 *	@param		array 		$o						token, locale, host, set, fills (locale => the words of the project in that language)
 *
 *	@return 	array											[ status, headers, body, the app data of the request ]
 */
function dpPage( string $where, array &$web, string $who, string $uri, string $method = 'GET', array $post = [], array $o = [] ): array {

	$_SESSION = $who === '' ? [] : (array) ( $web['./dp/members'][$who] ?? [] );
	$appData = [ './nino/uid' => $where ];
	\Nino\AppData::prepare( $appData );
	$appData['./nino/filesystem/path'] = $where;
	$appData['./nino/filesystem/configpath'] = $where. '/private';
	$appData['./nino/filesystem/contentpath'] = $where. '/private';
	$appData['./nino/filesystem/publicpath'] = $where. '/public';
	$appData['./nino/locales/current'] = (string) ( $o['locale'] ?? 'de_DE' );
	$appData['/nino/locales/native'] = 'de_DE';
	$appData['/nino/locales/available'] = [ 'de_DE', 'en_US' ];
	$appData['/nino/dir'] = '';
	$config = (array) \Nino\Filesystem::getFileContent( $appData, '/config.php', [] );
	$appData['/nino/modules'] = (array) ( $config['/nino/modules'] ?? [] );
	$appData['/nino/auth/user'] = (array) ( $config['/nino/auth/user'] ?? [] );
	$appData['/nino/features'] = (array) ( $config['/nino/features'] ?? [] );
	$appData['/nino/http/routes'] = (array) ( $config['/nino/http/routes'] ?? $appData['/nino/http/routes'] ?? [] );
	$appData['./nino/test/sandbox'] = $where;
	$appData = (array) ( $o['set'] ?? [] ) + $appData;

	foreach( [ '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Localepicker', '\\Nino\\Modules\\Navigation' ] as $module )
		if( in_array( $module, $appData['/nino/modules'], true ) === false )
			$appData['/nino/modules'][] = $module;

	\Nino\Html::init( $appData );

	// The words of the project that the request of the owner has as well: a document that a page renders is the one the owner made
	if( is_file( $GLOBALS['root']. '/_admin/install/library/base/text/global.php' ) === true )
		\Nino\Html::addFills( $appData, (array) include $GLOBALS['root']. '/_admin/install/library/base/text/global.php', '*' );

	\Nino\Html::addFills( $appData, [ '[[/project/website/general/url]]' => 'example.org/club', '[[/project/company/contact/email]]' => 'owner@example.org', '[[/project/company/general/name]]' => 'The Club', '[[/project/mail/address/envelope]]' => 'club@example.org' ], '*' );

	// The words of the project in one language: locale => fills. A fill of no language wins over one of a language, so the keys named here leave the fills of no language
	foreach( (array) ( $o['fills'] ?? [] ) as $tongue => $fills ) {

		foreach( array_keys( (array) $fills ) as $key )
			unset( $appData['./nino/html/fills']['*'][$key] );

		\Nino\Html::addFills( $appData, (array) $fills, (string) $tongue );
	}

	\Nino\Csrf::init( $appData );
	\Nino\Auth::init( $appData );
	\Nino\Callbacks::registerCallback( $appData, \Nino\Mail::TRANSPORT, static function( array &$appData, array &$mail ): void {

		$GLOBALS['dpMails'][] = $mail;
		$mail['sent'] = true;
	} );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );

	$_POST = $post + ( $method === 'POST' && ( $o['token'] ?? true ) !== false ? [ '_csrf' => \Nino\Csrf::getToken( $appData ) ] : [] );
	$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
	$_SERVER['REQUEST_METHOD'] = $method;
	$request = ninoVisit( $appData, $uri, $method, [ 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_USER_AGENT' => 'Smoke/1.0' ] + ( isset( $o['host'] ) === true ? [ 'HTTP_HOST' => $o['host'] ] : [] ) );

	try {
		\Nino\Html::addFills( $appData, \Nino\Html::bootFills( $appData ), '*' );
		\Nino\Http::response( $appData, $request );
		\Nino\Locales::response( $appData, $request );
		\Nino\Html::addFills( $appData, \Nino\Html::requestFills( $request, '' ), '*' );
		\Nino\Html::response( $appData, $request );
	}
	catch( \Throwable $e ) {
		$request['/nino/http/response']['statusCode'] = 599;
		$request['/nino/http/response']['body'] = 'thrown '. get_class( $e ). ': '. $e->getMessage();
	}

	try {
		foreach( \Nino\Http::prepareAfter( $appData, $request ) as $work )
			$work();

		\Nino\Mail::deliverQueued( $appData );
	}
	catch( \Throwable $e ) {
		echo 'FAIL  - the work after the answer threw '. get_class( $e ). ': '. $e->getMessage(). "\n";
	}

	$_POST = [];

	if( $who !== '' )
		$web['./dp/members'][$who] = $_SESSION;

	return [ (int) $request['/nino/http/response']['statusCode'], (array) ( $request['/nino/http/response']['header'] ?? [] ), $request['/nino/http/response']['body'] ?? null, $appData ];
}

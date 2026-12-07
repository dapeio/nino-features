<?php
declare(strict_types=1);

// The helpers of the suites that read pages of the portal: one request of the site as a browser makes it, the page drawn the way the kernel draws a body, for whoever the session says

/**
 *	A request of a project that exists, the way the server builds it: the modules that draw a page, the routes of the project, the session of whoever is signed in
 *
 *	@param		string		$where
 *	@param		array 		$session
 *	@param		array 		$set
 *
 *	@return 	array
 */
function mrpRequest( string $where, array $session = [], array $set = [] ): array {

	$_SESSION = $session;
	$appData = [ './nino/uid' => $where ];
	\Nino\AppData::prepare( $appData );
	$appData['./nino/filesystem/path']				= $where;
	$appData['./nino/filesystem/configpath']	= $where. '/private';
	$appData['./nino/filesystem/contentpath']	= $where. '/private';
	$appData['./nino/filesystem/publicpath']	= $where. '/public';
	$appData['./nino/locales/current']				= $GLOBALS['mrpLocale'] ?? 'de_DE';
	$appData['/nino/locales/native']					= 'de_DE';
	$appData['/nino/locales/available']				= [ 'de_DE', 'en_US' ];
	$appData['/nino/dir']											= '';
	$config																		= (array) \Nino\Filesystem::getFileContent( $appData, '/config.php', [] );
	$appData['/nino/modules']									= (array) ( $config['/nino/modules'] ?? [] );
	$appData['/nino/auth/user']								= (array) ( $config['/nino/auth/user'] ?? [] );
	$appData['/nino/features']								= (array) ( $config['/nino/features'] ?? [] );
	$appData['/nino/http/routes']							= (array) ( $config['/nino/http/routes'] ?? $appData['/nino/http/routes'] ?? [] );
	$appData['./nino/test/sandbox']						= $where;
	$appData																	= $set + $appData;

	foreach( [ '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Localepicker', '\\Nino\\Modules\\Navigation' ] as $module )
		if( in_array( $module, $appData['/nino/modules'], true ) === false )
			$appData['/nino/modules'][] = $module;

	\Nino\Html::init( $appData );
	\Nino\Html::addFills( $appData, [ '[[/project/website/general/url]]' => 'example.org', '[[/project/company/contact/email]]' => 'owner@example.org', '[[/project/company/general/name]]' => 'The Club', '[[/project/mail/address/envelope]]' => 'owner@example.org' ], '*' );
	\Nino\Csrf::init( $appData );
	\Nino\Auth::init( $appData );
	\Nino\Callbacks::registerCallback( $appData, \Nino\Mail::TRANSPORT, static function( array &$appData, array &$mail ): void {

		$GLOBALS['mrpMails'][] = $mail;
		$mail['sent'] = true;
	} );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );

	return $appData;
}

/**
 *	One request of the site: the route, the callbacks of the response, the page drawn the way the kernel draws a body, and the work the outbox leaves for after the answer
 *
 *	@param		string		$where
 *	@param		array 		$session			Whoever is signed in; what the request leaves in it comes out
 *	@param		string		$uri
 *	@param		string		$method
 *	@param		array 		$post					What the form posts; the token of the session is added unless 'token' is false
 *	@param		array 		$o						token, files, set, locale, host
 *
 *	@return 	array											[ status, headers, body, the app data of the request ]
 */
function mrpServe( string $where, array &$session, string $uri, string $method = 'GET', array $post = [], array $o = [] ): array {

	$GLOBALS['mrpLocale'] = (string) ( $o['locale'] ?? 'de_DE' );
	$a = mrpRequest( $where, $session, (array) ( $o['set'] ?? [] ) );
	$_POST = $post + ( $method === 'POST' && ( $o['token'] ?? true ) !== false ? [ '_csrf' => \Nino\Csrf::getToken( $a ) ] : [] );
	$_FILES = (array) ( $o['files'] ?? [] );
	$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
	$_SERVER['REQUEST_METHOD'] = $method;
	$request = ninoVisit( $a, $uri, $method, [ 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_USER_AGENT' => 'Smoke/1.0' ] + ( isset( $o['host'] ) === true ? [ 'HTTP_HOST' => $o['host'] ] : [] ) );

	try {
		\Nino\Html::addFills( $a, \Nino\Html::bootFills( $a ), '*' );
		\Nino\Http::response( $a, $request );
		\Nino\Locales::response( $a, $request );
		\Nino\Html::addFills( $a, \Nino\Html::requestFills( $request, '' ), '*' );
		\Nino\Html::response( $a, $request );
	}
	catch( \Throwable $e ) {
		$request['/nino/http/response']['statusCode'] = 599;
		$request['/nino/http/response']['body'] = 'thrown '. get_class( $e ). ': '. $e->getMessage();
	}

	// The work after the answer: what the kernel hands out where the server cannot let the client go itself is run by the suite, and the outbox is delivered, which is what the answer of a site that finds a mail due does after it
	try {
		foreach( \Nino\Http::prepareAfter( $a, $request ) as $work )
			$work();

		\Nino\Mail::deliverQueued( $a );
	}
	catch( \Throwable $e ) {
		echo 'FAIL  - the work after the answer threw '. get_class( $e ). ': '. $e->getMessage(). "\n";
	}

	$_POST = [];
	$_FILES = [];
	$session = $_SESSION;

	return [ (int) $request['/nino/http/response']['statusCode'], (array) ( $request['/nino/http/response']['header'] ?? [] ), $request['/nino/http/response']['body'] ?? null, $a ];
}

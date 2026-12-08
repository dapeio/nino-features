<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	/**
	 *	Pages		Where the pages of the portal are. A page is an Element-URI of its own, in English and fixed (/portal, /portal/privacy ...); the address a client types is the key of the route that renders it, a
	 *							word of the project, in the language of the request. No class of the package writes an address by hand: it asks here, and a page whose route the project does not have has no address ('') -
	 *							what the gate, a redirect or a link then does is the question of the one that asks, and the line of the status says which page is missing. The base of the portal is the address of its start page in the
	 *							native language of the site; every page of the portal lies below it, which the host of the portal maps and the page a request names to go on to (Gate::onward()) is held to.
	 *
	 *	@package						Dape/Nino
	 */
	class Pages {

		/**	The Element-URIs of the pages the package itself needs to name: the start page, the page of the privacy policy and the page of the data of the client	*/
		public const string HOME = '/portal';
		public const string PRIVACY = '/portal/privacy';
		public const string DATA = '/portal/my-data';
		public const string PROJECTS = '/portal/projects';

		/**	The routes of Members that sign a client in and out	*/
		private const array SIGN_IN = [ 'GET://.members/login', 'POST://.members/login', 'POST://.members/code', 'POST://.members/confirm', 'GET://.members/logout', 'POST://.members/logout' ];

		/**	The pages the gate knows by name, with the order of the status: the uri of the page is what a route renders	*/
		public const array NEEDED = [ self::HOME, self::PRIVACY, self::DATA, self::PROJECTS ];

		/**
		 *	The address of a page, as a visitor types it: the path of the route that renders the Element-URI in a language, without the directory of the project
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$uri					The Element-URI of the page, /portal or below
		 *	@param		string		$locale				The language the address is asked for; the one of the request where none is given
		 *
		 *	@return 	string										A path; '' where the project has no route for the page
		 */
		public static function address( array &$appData, string $uri, string $locale = '' ): string {

			if( self::inside( $uri ) === false )
				return '';

			$route = \Nino\Http::findRouteUri( $appData, $uri, $locale === '' ? \Nino\Locales::getCurrentLocale( $appData ) : $locale );

			// The key of a route is its method, a colon and the address as typed behind a slash: GET://portal/privacy. An address with a star is a subtree and no page; one that is no plain path is none
			if( $route === null || str_starts_with( $route, 'GET://' ) === false )
				return '';

			$path = substr( $route, 5 );

			return preg_match( '#^/[A-Za-z0-9._~-]+(?:/[A-Za-z0-9._~-]+)*$#D', $path ) === 1 && array_intersect( explode( '/', $path ), [ '.', '..' ] ) === [] ? $path : '';
		}

		/**
		 *	The base of the portal: the address of the start page in the native language of the site
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										A path; '' where the project has no start page of the portal
		 */
		public static function base( array &$appData ): string {

			return self::address( $appData, self::HOME, \Nino\Locales::getNativeLocale( $appData ) );
		}

		/**
		 *	Keep what the portal needs of the project open while the site is in maintenance, for the request: the pages of the portal and the sign-in routes of Members, which a client who is not signed in goes through to reach the page. A client is a member
		 *	and no account of the workbench: the switch takes him for a visitor of the website, and the website's own pages stay as they are. The pages are the GET routes that answer a path of /portal or below it, or the address of a route of a page of the portal, and render a page of the portal (inside(): the
		 *	rule of the host of the portal, which does not ask for the shape of a name - a route with a star or a capital is the portal's too), the pages the project holds in config.php among them; a post below /portal (the sign-up for a workshop) is the
		 *	website's and stays shut. The sign-in routes are the six of SIGN_IN, each with its own method. Both are questions of \Nino\Modules\Maintenance::open(), asked for the path the routes read, so the order of the modules decides nothing. Called from init()
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function open( array &$appData ): void {

			if( class_exists( \Nino\Modules\Maintenance::class ) === false )
				return;

			// The paths are /portal and below it, and the address of every GET route that renders a page of the portal: an address is a word of the project, and a start page renamed to /kundenbereich is
			// the portal's as /portal is (the host of the portal maps / to it). The routes of config.php are there before the modules start. An address that is no plain path is left out - Maintenance::open()
			// refuses a list with one in it
			$paths = [ self::HOME, self::HOME. '/*' ];

			foreach( (array) ( $appData['/nino/http/routes'] ?? [] ) as $key => $route ) {

				if( is_string( $key ) === false || str_starts_with( $key, 'GET://' ) === false || is_array( $route ) === false || is_string( $route['uri'] ?? null ) === false || ( $route['uri'] !== self::HOME && str_starts_with( $route['uri'], self::HOME. '/' ) === false ) )
					continue;

				$path = substr( $key, 5 );
				$plain = str_ends_with( $path, '/*' ) === true ? substr( $path, 0, -2 ) : $path;

				if( preg_match( '#^/[A-Za-z0-9._~-]+(?:/[A-Za-z0-9._~-]+)*$#D', $plain ) === 1 && array_intersect( explode( '/', $plain ), [ '.', '..' ] ) === [] )
					$paths[] = $path;
			}

			\Nino\Modules\Maintenance::open( $appData, array_values( array_unique( $paths ) ), [ self::class, 'page' ] );
			\Nino\Modules\Maintenance::open( $appData, [ '/.members/login', '/.members/code', '/.members/confirm', '/.members/logout' ], [ self::class, 'signIn' ] );
		}

		/**
		 *	Whether the request is for a page of the portal: a GET whose route renders the Element-URI /portal or one below it. The question of open() for the paths of the portal
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$request
		 *
		 *	@return 	bool
		 */
		public static function page( array &$appData, array $request ): bool {

			if( ( $request['/nino/http/request']['method'] ?? '' ) !== 'GET' )
				return false;

			$route = \Nino\Http::requestRoute( $appData, (string) ( $request['/nino/http/request']['uri'] ?? '' ), 'GET' );

			return is_array( $route ) === true && is_string( $route['uri'] ?? null ) === true && ( $route['uri'] === self::HOME || str_starts_with( $route['uri'], self::HOME. '/' ) === true );
		}

		/**
		 *	Whether the request is one of the sign-in routes of Members: the method and the path make a key of SIGN_IN. The question of open() for the paths of the sign-in
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$request
		 *
		 *	@return 	bool
		 */
		public static function signIn( array &$appData, array $request ): bool {

			return in_array( ( $request['/nino/http/request']['method'] ?? '' ). ':/'. ( $request['/nino/http/request']['uri'] ?? '' ), self::SIGN_IN, true );
		}

		/**
		 *	Whether an Element-URI is a page of the portal: /portal or a path below it
		 *
		 *	@param		string		$uri
		 *
		 *	@return 	bool
		 */
		public static function inside( string $uri ): bool {

			return $uri === self::HOME || ( str_starts_with( $uri, self::HOME. '/' ) === true && preg_match( '#^/portal(?:/[a-z0-9]+(?:-[a-z0-9]+)*)+$#D', $uri ) === 1 );
		}
	}
}

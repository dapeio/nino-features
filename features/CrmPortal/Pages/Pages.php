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
		 *	Keep what the portal needs of the project open while the site is in maintenance: the routes of its pages, which the project holds in config.php - the unit that made them is add-only, so a project that has them already has them
		 *	without the field - and the sign-in routes of Members, which a client who is not signed in goes through to reach the page. A client is a member and no account of the workbench: the switch takes him for a visitor of the website, and
		 *	the website's own pages stay as they are. A page is one whose Element-URI is /portal or lies below it - the rule of the host of the portal (Host::internal()), which does not ask for the shape of a name: a route with a star or a capital is the portal's too
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function open( array &$appData ): void {

			foreach( (array) ( $appData['/nino/http/routes'] ?? [] ) as $key => $route )
				if( is_string( $key ) === true && str_starts_with( $key, 'GET:/' ) === true && is_array( $route ) === true && is_string( $route['uri'] ?? null ) === true && ( $route['uri'] === self::HOME || str_starts_with( $route['uri'], self::HOME. '/' ) === true ) )
					$appData['/nino/http/routes'][$key]['maintenance'] = false;

			foreach( self::SIGN_IN as $key )
				if( is_array( $appData['/nino/http/routes'][$key] ?? null ) === true )
					$appData['/nino/http/routes'][$key]['maintenance'] = false;
		}

		/**
		 *	'/nino/http/request': open() for the request, whichever order the modules of Members and of the portal are listed in - the routes of Members are there whenever the request is routed
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackRequest( array &$appData, array &$request ): void {

			self::open( $appData );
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

<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	use Nino\Modules\Crm\Hosts;
	use Nino\Modules\Crm\Settings;

	/**
	 *	Host		The portal under a host of its own (the setting portal_host, eg. portal.example.com for a site whose address is crm.example.com). The web server hands both names to the one installation and passes the Host header
	 *							on unchanged; the package tells the two apart by that header alone, never by X-Forwarded-Host, and the header only decides whether a request is the portal's: every address the package writes is built from the
	 *							setting, never from the header. A header that is not the setting - another name, an address, an empty one - is a request of the site, and the site answers as it did before there was a setting. The setting is
	 *							read only where it matters: by a request whose header is not the site's own and by a request of the site's own host for a page the portal has moved (the base of the portal and below), and through the
	 *							connection that only reads (Settings::readOnly()). A project served from a directory (/nino/dir) has no portal host: the function is off there.
	 *
	 *							On the portal host the path space of the package stays the one of the pages: the sessions, the targets, the return fields, the database and the routes are those of the site. Only the edges translate.
	 *							'/nino/http/request' maps the path of the request into the portal's (/ is the base of the portal, /projects is <base>/projects, /robots.txt is the robots file; what begins with /. - the endpoints of the packages - and the base
	 *							itself, which stays an alias for the fonts the style sheet names relative to itself, are left alone), and Http::request() keeps the copy getRequest() answers after that callback. '/nino/http/output' turns a
	 *							Location below the base back into the address of the host, marks every answer of the host noindex and turns a link a package wrote below the base into the host's. The routes, the cookies and the session stay host-bound:
	 *							no cookie names a domain, a client signs in once on the new name.
	 *
	 *							The other way, on the site's own host and for GET only: a page below the base answers 301 with the address on the portal host (query kept). The sign-in of Members is not moved: a link to it that points at the website signs in there, and the page of the portal it leads to is moved on to the portal host, where the client signs in once more. The answer is made
	 *							by the route /.crm/portal/host, which the request is turned into: the gate of Members has no say over a request the package has already decided on.
	 *
	 *							Absolute addresses ('/nino/html/absolute-url') are the portal host's for the paths the portal owns - the base, /.crm/portal and what a package entered with Slots::owned() - whoever asks and whatever host the
	 *							request had, and for /.members only where the link is one that the portal makes for an account of a client (Accounts::invite() and resend() set the mark Host::LINK for the length of the call) or the request is the portal host's own:
	 *							the sign-in links of the other members of the website stay on the website. That is a limit: a link that the panel of Members makes for an account of a client carries no mark and points at the website, because the
	 *							hook knows the path and not the account; the client signs in on the website, is moved on to the portal host by the 301 of its page, and signs in once more. The mark is no part of any request - it is set by the code that
	 *							makes the link and never read from a query or a header. A mail is written on a request of the workbench; the workbench, the CRM and the address of the site itself stay where they are. href() is the address a page writes for a path of the portal.
	 *
	 *							The places of the owner - the CRM, the workbench and the sign-in of the kernel - are no host of the portal's: on the portal host they are 404 (Hosts::refuse(): a text, no-store, no redirect, no word of the site), asked for by any
	 *							method, and so is every spelling a web server would read as one of them (capitals, a percent-encoded character, a dot segment, a run of slashes). The names of the app and of the CRM, and the start page of the CRM, are the core's.
	 *
	 *	@package						Dape/Nino
	 */
	class Host {

		/**	The setting; the shape of a name it may hold is the rule of Settings::validHost()	*/
		public const string KEY = 'portal_host';

		/**	The route that answers the redirects to the portal host, and the robots.txt of the host	*/
		public const string ROUTE = '/.crm/portal/host';
		public const string ROBOTS = '/portal/robots.txt';
		private const string ROBOTS_BODY = "User-agent: *\nDisallow: /\n";

		/**	The endpoints of the package itself that lie outside the base: the sign-in of Members and the routes of the forms	*/
		private const array OWN = [ '/.members', '/.crm/portal' ];

		// What the package keeps for the request: the name the setting holds ('' for none), the answer a request was turned into
		private const string CACHE = './crm/portal/host';
		private const string REDIRECT = './crm/portal/host-redirect';

		/**	Set for the length of a call of Members::link() that the portal makes for an account of a client: the link it makes is the portal host's. Of no other link of Members - a member of the website is not the portal's, and its link stays on the website	*/
		public const string LINK = './crm/portal/link';

		/**
		 *	The routes and the callbacks: called by CrmPortal::init()
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			$appData['/nino/http/routes']['GET:/'. self::ROUTE] = [ 'uri' => self::ROUTE, 'maintenance' => false ];
			$appData['/nino/http/routes']['GET:/'. self::ROBOTS] = [ 'uri' => self::ROBOTS, 'maintenance' => false, 'header' => [ 'Content-Type' => 'text/plain; charset=utf-8', 'Cache-Control' => 'no-cache' ] ];

			\Nino\Callbacks::registerCallback( $appData, '/nino/http/request', [ self::class, 'callbackRequest' ] );
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET:/'. self::ROUTE, [ self::class, 'callbackRedirect' ] );
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET:/'. self::ROBOTS, [ self::class, 'callbackRobots' ] );
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/output', [ self::class, 'callbackOutput' ], 1 );
			\Nino\Callbacks::registerCallback( $appData, '/nino/html/absolute-url', [ self::class, 'callbackAbsoluteUrl' ] );
			\Nino\Callbacks::registerCallback( $appData, '/members/open', [ self::class, 'callbackOpen' ] );
		}

		/**
		 *	The portal host the owner set: the setting where it is a name, is not the site's own and the project is not served from a directory; '' for none. Read once for the request, through the connection that only reads
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string
		 */
		public static function configured( array &$appData ): string {

			if( is_string( $appData[self::CACHE] ?? null ) === true )
				return $appData[self::CACHE];

			$host = '';

			// The directory is not there where nothing has asked for a request yet (a job, a worker of the tests): the project is at the root of its host
			if( rtrim( (string) ( $appData['/nino/dir'] ?? '' ), '/' ) === '' ) {
				$value = Settings::readOnly( $appData, self::KEY );
				$host = Settings::validHost( $value ) === true && Settings::isSiteHost( $appData, $value ) === false ? $value : '';
			}

			return $appData[self::CACHE] = $host;
		}

		/**
		 *	The request is forgotten what was read of the settings: called when one is written
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function forget( array &$appData ): void {

			unset( $appData[self::CACHE] );
		}

		/**
		 *	The Host header of a request, as it is compared: lower case, without the port and without the dot of a name that is written complete
		 *
		 *	@param		array 		$request
		 *
		 *	@return 	string										'' where the request has none
		 */
		public static function seen( array $request ): string {

			$header = $request['/nino/http/request']['header']['Host'] ?? '';

			if( is_string( $header ) === false )
				return '';

			$header = strtolower( trim( $header ) );

			return str_starts_with( $header, '[' ) === true ? $header : (string) preg_replace( '/\.$/D', '', (string) preg_replace( '/:[0-9]*$/D', '', $header ) );
		}

		/**
		 *	Whether the request is for the website's own host
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$request
		 *
		 *	@return 	bool
		 */
		public static function onSite( array &$appData, array $request ): bool {

			return self::seen( $request ) !== '' && Settings::isSiteHost( $appData, self::seen( $request ) ) === true;
		}

		/**
		 *	Whether the request is the portal host's: its Host header is the setting
		 *
		 *	@param		array 		&$appData
		 *	@param		array|null	$request			The request; the one being answered where none is given
		 *
		 *	@return 	bool
		 */
		public static function active( array &$appData, ?array $request = null ): bool {

			$request ??= \Nino\Http::getRequest( $appData );

			if( $request === false )
				return false;

			$seen = self::seen( $request );

			// A request to the website's own host is never the portal host's, and the setting is not read for it
			if( $seen === '' || self::onSite( $appData, $request ) === true )
				return false;

			return $seen === self::configured( $appData );
		}

		/**
		 *	A path as a web server reads it to decide which script answers: in lower case, percent-decoded once, the dot segments resolved and every run of slashes one
		 *
		 *	@param		string		$uri					A cleaned path of a request
		 *
		 *	@return 	string
		 */
		public static function path( string $uri ): string {

			$parts = [];

			foreach( explode( '/', strtolower( rawurldecode( $uri ) ) ) as $part ) {

				if( $part === '' || $part === '.' )
					continue;

				if( $part === '..' )
					array_pop( $parts );
				else
					$parts[] = $part;
			}

			return '/'. implode( '/', $parts );
		}

		/**
		 *	Whether a path is one of the owner's, as a web server reads it: the CRM (/crm...), the workbench (/_admin..., whatever follows the name) or the sign-in of the kernel (/.nino...)
		 *
		 *	@param		string		$uri					A cleaned path of a request
		 *
		 *	@return 	bool
		 */
		public static function ownerPlace( string $uri ): bool {

			$path = self::path( $uri );

			return str_starts_with( $path, '/_admin' ) === true || in_array( $path, [ '/crm', '/.nino' ], true ) === true || str_starts_with( $path, '/crm/' ) === true || str_starts_with( $path, '/.nino/' ) === true;
		}

		/**
		 *	The path in the space of the pages for a path of the portal host: / is the base of the portal, /x is <base>/x, /robots.txt is the robots file. What begins with /. (the endpoints of the packages) and the base itself are left alone
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$uri					A cleaned path of a request
		 *
		 *	@return 	string
		 */
		public static function internal( array &$appData, string $uri ): string {

			$base = Pages::base( $appData );

			if( $base === '' || str_starts_with( $uri, '/.' ) === true || $uri === self::ROBOTS || $uri === $base || str_starts_with( $uri, $base. '/' ) === true )
				return $uri;

			return $uri === '/robots.txt' ? self::ROBOTS : ( $uri === '' || $uri === '/' ? $base : $base. $uri );
		}

		/**
		 *	The path on the portal host for a path in the space of the pages, with the query and the place it may carry: <base> is /, <base>/x?a=1 is /x?a=1. Any other path is left alone
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$path
		 *
		 *	@return 	string
		 */
		public static function external( array &$appData, string $path ): string {

			$base = Pages::base( $appData );

			if( $base === '' || preg_match( '~^'. preg_quote( $base, '~' ). '(?=$|[/?#])~', $path ) !== 1 )
				return $path;

			$rest = substr( $path, strlen( $base ) );

			// One slash and then what is left: <base>//x and <base>/\x are the path /x of the host, never an address of another host (a browser reads // and /\ at the start as that)
			return '/'. ( $rest !== '' && $rest[0] === '/' ? ltrim( $rest, '/\\' ) : $rest );
		}

		/**
		 *	Whether a path is one a browser reads as a path of the same host: it begins with one slash and the next character is neither a slash nor a backslash
		 *
		 *	@param		string		$path
		 *
		 *	@return 	bool
		 */
		public static function local( string $path ): bool {

			return preg_match( '~^/(?![/\\\\])~', $path ) === 1 && preg_match( '~[\\x00-\\x20\\x7F]~', $path ) === 0;
		}

		/**
		 *	The paths the portal owns: the base of its pages, the endpoints of the package and what the packages entered with Slots::owned()
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array										A list of paths
		 */
		public static function owned( array &$appData ): array {

			$paths = self::OWN;

			if( Pages::base( $appData ) !== '' )
				$paths[] = Pages::base( $appData );

			foreach( Slots::list( $appData, 'owned' ) as $entry )
				array_push( $paths, ...$entry['prefixes'] );

			return $paths;
		}

		/**
		 *	Whether the portal owns a path: its base, or an endpoint of the packages it uses, with nothing but a path, a query or a place behind the name
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$path
		 *
		 *	@return 	bool
		 */
		public static function owns( array &$appData, string $path ): bool {

			foreach( self::owned( $appData ) as $name )
				if( str_starts_with( $path, $name ) === true && ( strlen( $path ) === strlen( $name ) || strpbrk( $path[strlen( $name )], '/?#' ) !== false ) )
					return true;

			return false;
		}

		/**
		 *	The address a page of the portal writes for a path in the space of the pages: on the portal host the path of the host (<base>/projects is /projects, the base is /), otherwise the directory of the project and the path as it is. Not escaped
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$path					The base or a path below it, with its query and place
		 *
		 *	@return 	string
		 */
		public static function href( array &$appData, string $path ): string {

			return self::active( $appData ) === true ? self::external( $appData, $path ) : \Nino\Filesystem::getDir( $appData ). $path;
		}

		/**
		 *	The address a mail or a document gives for the way in: the start page of the portal host where there is one, else the address of the site
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										'' where there is neither
		 */
		public static function login( array &$appData ): string {

			return self::configured( $appData ) === '' || Pages::base( $appData ) === '' ? \Nino\Html::absoluteUrl( $appData ) : \Nino\Html::absoluteUrl( $appData, Pages::base( $appData ) );
		}

		/**
		 *	The pages that lie outside the base of the portal: the project gave them an address that the portal host cannot map
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array										A list of the Element-URIs of the pages of the package that have an address outside
		 */
		public static function outside( array &$appData ): array {

			$base = Pages::base( $appData );
			$outside = [];

			foreach( Pages::NEEDED as $uri ) {

				$address = Pages::address( $appData, $uri, \Nino\Locales::getNativeLocale( $appData ) );

				if( $address !== '' && $base !== '' && $address !== $base && str_starts_with( $address, $base. '/' ) === false )
					$outside[] = $uri;
			}

			return $outside;
		}

		/**
		 *	'/nino/http/request': a request of the portal host is mapped into the path space of the pages (the Host header is the setting); a GET to the site's own host for a page the portal has moved is turned into the route that
		 *	answers the redirect. The setting is read only where the request is for a path of the portal or its header is not the site's. Nothing is done where there is no setting
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackRequest( array &$appData, array &$request ): void {

			$uri = (string) ( $request['/nino/http/request']['uri'] ?? '' );
			$seen = self::seen( $request );

			// A request that names no host fails closed: the places of the portal are not there where a portal host is set
			if( $seen === '' ) {

				if( self::owns( $appData, self::path( $uri ) ) === true && self::configured( $appData ) !== '' )
					Hosts::refuse( $request );

				return;
			}

			$onSite = self::onSite( $appData, $request );

			// The website's own host has something to do for the pages the portal has moved and for nothing else: it reads the setting for those alone
			$base = Pages::base( $appData );
			$moved = $base !== '' && ( $uri === $base || str_starts_with( $uri, $base. '/' ) === true );

			if( $onSite === true && $moved === false )
				return;

			$host = self::configured( $appData );

			if( $host === '' )
				return;

			if( $seen === $host ) {

				// The places of the owner are not the portal's: no path of them is mapped into the portal's, they are not there
				if( self::ownerPlace( $uri ) === true ) {
					unset( $request[self::REDIRECT] );
					Hosts::refuse( $request );

					return;
				}

				$mapped = self::internal( $appData, $uri );
				$request['/nino/http/request']['uri'] = $mapped;
				$request['/nino/http/response']['uri'] = $mapped;

				return;
			}

			// The site's own host: the pages the portal has moved answer with the address on the portal host
			if( $onSite === false || ( $request['/nino/http/request']['method'] ?? '' ) !== 'GET' )
				return;

			$request[self::REDIRECT] = [ 'to' => 'https://'. $host. self::external( $appData, $uri ). self::query( $request ), 'status' => 301 ];
			$request['/nino/http/request']['uri'] = self::ROUTE;
			$request['/nino/http/response']['uri'] = self::ROUTE;
		}

		/**
		 *	The answer of the route a request was turned into: the redirect callbackRequest() made, once. The route asked for by hand has none and is 404
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackRedirect( array &$appData, array &$request ): void {

			$redirect = $request[self::REDIRECT] ?? null;
			unset( $request[self::REDIRECT] );

			if( is_array( $redirect ) === false || is_string( $redirect['to'] ?? null ) === false ) {
				Gate::notFound( $request );

				return;
			}

			\Nino\Http::redirect( $appData, $request, $redirect['to'], (int) ( $redirect['status'] ?? 301 ) );
		}

		/**
		 *	The robots.txt of the portal host: everything is disallowed. The route is the site's alias of nothing else, so it answers 404 on any other host
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackRobots( array &$appData, array &$request ): void {

			if( self::active( $appData, $request ) === false ) {
				Gate::notFound( $request );

				return;
			}

			$request['/nino/http/response']['statusCode'] = 200;
			$request['/nino/http/response']['body'] = self::ROBOTS_BODY;
		}

		/**
		 *	'/members/open': the robots.txt of the host is no business of the gate
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$list
		 *
		 *	@return 	void
		 */
		public static function callbackOpen( array &$appData, array &$list ): void {

			$list[] = self::ROBOTS;
		}

		/**
		 *	'/nino/http/output': an answer of the portal host is marked noindex, its Location below the base is the address of the host, and a link a package wrote below the base is the host's
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackOutput( array &$appData, array &$request ): void {

			if( self::active( $appData, $request ) === false )
				return;

			$request['/nino/http/response']['header']['X-Robots-Tag'] = 'noindex, nofollow';
			$base = Pages::base( $appData );
			$location = $request['/nino/http/response']['header']['Location'] ?? null;

			if( is_string( $location ) === true && $base !== '' && preg_match( '~^'. preg_quote( $base, '~' ). '(?=$|[/?#])~', $location ) === 1 )
				$request['/nino/http/response']['header']['Location'] = self::local( self::external( $appData, $location ) ) === true ? self::external( $appData, $location ) : '/';

			$body = $request['/nino/http/response']['body'] ?? null;

			if( is_string( $body ) === true && $base !== '' && str_contains( $body, $base ) === true && \Nino\Http::answersHtml( (array) $request['/nino/http/response'] ) === true )
				$request['/nino/http/response']['body'] = self::relinked( $appData, $body, $base );
		}

		/**
		 *	The links of a page of the portal host that name the path of the pages are the host's: a package writes the page a form returns to - always a path below the base - as the address of a link as well (the link that asks for a new code),
		 *	and has no way to know that the host has none of the base
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$html
		 *	@param		string		$base
		 *
		 *	@return 	string
		 */
		private static function relinked( array &$appData, string $html, string $base ): string {

			return (string) preg_replace_callback( '~(\bhref=)(["\'])('. preg_quote( $base, '~' ). '(?:[/?#][^"\']*)?)\2~i', static function( array $link ) use ( &$appData ): string {

				$mapped = self::external( $appData, $link[3] );

				return $link[1]. $link[2]. ( self::local( $mapped ) === true ? $mapped : $link[3] ). $link[2];
			}, $html );
		}

		/**
		 *	'/nino/html/absolute-url': the address of a path the portal owns is the portal host's, where there is a setting; any other path, the workbench and the CRM among them, is left to the site. Whatever host the request had
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$args				path and url
		 *
		 *	@return 	void
		 */
		public static function callbackAbsoluteUrl( array &$appData, array &$args ): void {

			$path = $args['path'] ?? null;

			if( is_string( $path ) === false || self::owns( $appData, $path ) === false )
				return;

			// The sign-in of Members is the portal host's for the links the portal makes for its clients, and for what is asked on the portal host itself; the links Members makes for the members of the website stay on the website
			if( str_starts_with( $path, '/.members' ) === true && ( $appData[self::LINK] ?? false ) !== true && self::active( $appData ) === false )
				return;

			$host = self::configured( $appData );

			if( $host !== '' )
				$args['url'] = 'https://'. $host. self::external( $appData, $path );
		}

		/**
		 *	The query of a request as it may be written into a Location: the question mark and what is written after it, and nothing that can end the line of a header
		 *
		 *	@param		array 		$request
		 *
		 *	@return 	string										'' for none
		 */
		private static function query( array $request ): string {

			$raw = (string) ( $request['REQUEST_URI'] ?? '' );
			$cut = strpos( $raw, '?' );
			$query = $cut === false ? '' : substr( $raw, $cut + 1 );
			$query = substr( $query, 0, strcspn( $query, '#' ) );

			return $query !== '' && preg_match( '/^[\x21-\x7e]*$/D', $query ) === 1 ? '?'. $query : '';
		}
	}
}

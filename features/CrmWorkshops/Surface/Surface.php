<?php
declare(strict_types=1);

namespace Nino\Modules\CrmWorkshops {

	/**
	 *	Surface		The page of the owner at /crm/workshops: an app of the surface of the CRM (Surface\Apps), a page of its own with no rail, which the script of the package draws from the key the data block names (app:
	 *						workshops) and which stays signed in as the other pages of the CRM do (the route is told to the devices that stay signed in by Apps::add()). The events, the people at them, the messages and the check-in
	 *						on the day are screens of that one page - the hash tells which: #events, #event-<uid>, #new and #checkin-<uid> -, so that the check-in is the same app as a phone opens from its home screen and a
	 *						login comes back to it with the hash kept.
	 *
	 *						GET  /crm/workshops											the page: the login of the surface without a session (200, back to this address), the page that says so with 403 for an account without the permission of the CRM, the
	 *																										page of the app for one that has it (Surface::page(): the same policy, the same endpoint, the same token). It holds no event and no person: they come through the
	 *																										endpoint, and no text of an owner is ever put in the markup
	 *						GET  /crm/workshops/manifest.webmanifest	the web app manifest: an id, a start address and a scope of its own, the icon and the colours of the CRM. Public, no session asked, nothing of an event in it
	 *						GET  /crm/workshops/icon.svg, icon.png, icon-192.png, icon-512.png	the icon of the app (Icons): the picture of the image slot /icon/crm-workshops, else the letters WS on the surface of the brand
	 *
	 *						What the package gives the page besides its script, style sheet and words is its part of the data block, which the script reads with kit.data( 'crm-workshops' ): the numbers the rules of the fields
	 *						and the messages have (the script mirrors them to say what is wrong before the post), what a banner may be, the languages of the site and the countries of the form, the zone of the site, how often the
	 *						check-in asks again, and what the account may do.
	 *
	 *	@package						Dape/Nino
	 */
	class Surface {

		/**	The key of the app, its routes and the scope it covers	*/
		public const string APP = 'workshops';
		public const string ROUTE = '/crm/workshops';
		public const string MANIFEST = '/crm/workshops/manifest.webmanifest';

		/**	How often the check-in asks for the state again, in seconds	*/
		public const int POLL = 15;

		/**
		 *	Enter the app: its routes, its icon and its place in the register of the apps of the surface
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool											Whether the app is entered
		 */
		public static function init( array &$appData ): bool {

			$package = [ 'package' => \Nino\Modules\CrmWorkshops::KEY ];

			$appData['/nino/http/routes']['GET://crm/workshops'] = [ 'uri' => self::ROUTE, 'maintenance' => false ];
			$appData['/nino/http/routes']['GET://crm/workshops/manifest.webmanifest'] = [ 'uri' => self::MANIFEST, 'maintenance' => false, 'header' => [ 'Content-Type' => 'application/manifest+json; charset=utf-8', 'Cache-Control' => 'public, max-age=3600' ] ];

			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET://crm/workshops', [ self::class, 'callbackPage' ] );
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET://crm/workshops/manifest.webmanifest', [ self::class, 'callbackManifest' ] );

			$icon = \Nino\Modules\Crm\Surface\Icons::add( $appData, $package + [ 'key' => self::APP, 'prefix' => 'workshops-', 'slot' => '/icon/crm-workshops', 'route' => '/crm/workshops/icon', 'letters' => 'WS' ] );
			$registered = $icon === true && \Nino\Modules\Crm\Surface\Icons::registerIcons( $appData, self::APP ) === true;

			return $registered === true && \Nino\Modules\Crm\Surface\Apps::add( $appData, $package + [ 'key' => self::APP, 'route' => self::ROUTE, 'scope' => self::ROUTE, 'manifest' => self::MANIFEST, 'values' => [ self::class, 'values' ], 'icon' => self::APP ] );
		}

		/**
		 *	The name of the app: the name of the website as text and the word of the app behind it; the word alone where the website has no name
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										Not escaped
		 */
		public static function name( array &$appData ): string {

			$site = \Nino\Modules\Crm::siteName( $appData );

			return $site === '' ? \Nino\Modules\Crm\Surface\Texts::word( $appData, 'workshops.app.short' ) : str_replace( '%s', $site, \Nino\Modules\Crm\Surface\Texts::word( $appData, 'workshops.app.name' ) );
		}

		/**
		 *	GET /crm/workshops: the page of the app, or the login, or the page that says there is no permission
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackPage( array &$appData, array &$request ): void {

			\Nino\Modules\Crm\Surface::page( $appData, $request, self::APP );
		}

		/**
		 *	GET /crm/workshops/manifest.webmanifest: the web app manifest of the events. An id, a start address and a scope of its own, standalone, the colours and the icons of the surface
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackManifest( array &$appData, array &$request ): void {

			$dir = rtrim( \Nino\Filesystem::getDir( $appData ), '/' );

			$request['/nino/http/response']['statusCode'] = 200;
			$request['/nino/http/response']['header']['Content-Type'] = 'application/manifest+json; charset=utf-8';
			$request['/nino/http/response']['header']['Cache-Control'] = 'public, max-age=3600';
			$colours = \Nino\Modules\Crm\Surface\App::colours( $appData );
			$request['/nino/http/response']['body'] = \Nino\Modules\Crm\Surface\App::json( [
				'id'               => $dir. self::ROUTE,
				'name'             => self::name( $appData ),
				'short_name'       => \Nino\Modules\Crm\Surface\Texts::word( $appData, 'workshops.app.short' ),
				'start_url'        => $dir. self::ROUTE,
				'scope'            => $dir. self::ROUTE,
				'display'          => 'standalone',
				...( $colours['page'] === '' ? [] : [ 'background_color' => $colours['page'] ] ),
				...( $colours['bar'] === '' ? [] : [ 'theme_color' => $colours['bar'] ] ),
				'lang'             => str_replace( '_', '-', \Nino\Modules\Crm\Surface\Texts::locale( $appData ) ),
				'icons'            => \Nino\Modules\Crm\Surface\App::icons( $appData, $dir, self::APP ),
			] );
		}

		/**
		 *	The values the head of the page of the app and of its login are filled with: those of the surface, with the manifest and the title of this app
		 *
		 *	@param		array 		&$appData
		 *	@param		string		&$dir					The directory the project is served from, without the closing slash
		 *
		 *	@return 	array											[[token]] => value, to be escaped by the filling
		 */
		public static function values( array &$appData, string &$dir ): array {

			return [
				'manifest'  => $dir. self::MANIFEST,
				'app-title' => \Nino\Modules\Crm\Surface\Texts::word( $appData, 'workshops.app.short' ),
				'title'     => \Nino\Modules\Crm\Surface\Texts::word( $appData, 'workshops.page.title' ),
			] + \Nino\Modules\Crm\Surface\App::values( $appData, $dir, self::APP );
		}

		/**
		 *	The part of the package in the data block of the page: numbers, languages, countries and what the account may do - nothing of an event or a person
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array
		 */
		public static function data( array &$appData ): array {

			$limits = \Nino\Images::limits();

			return [
				'timezone'	=> \Nino\Modules\CrmWorkshops::zone( $appData )->getName(),
				'locales'		=> \Nino\Locales::getAvailableLocales( $appData ),
				'locale'		=> \Nino\Locales::getNativeLocale( $appData ),
				'countries'	=> Persons::COUNTRIES,
				'rules'			=> [ 'limits' => Rules::LIMITS, 'maxPrice' => Rules::MAX_PRICE, 'maxCapacity' => Rules::MAX_CAPACITY ],
				'messages'	=> [ 'subject' => Messages::LIMITS['subject'], 'text' => Messages::LIMITS['text'] ],
				'banner'		=> [ 'bytes' => $limits['bytes'], 'types' => [ 'image/jpeg', 'image/png', 'image/gif', 'image/webp' ], 'width' => Banner::MIN_WIDTH, 'height' => Banner::MIN_HEIGHT ],
				'poll'			=> self::POLL,
			];
		}
	}
}

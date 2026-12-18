<?php
declare(strict_types=1);

namespace Nino\Modules\CrmFiles {

	/**
	 *	Surface		What the package gives the page /crm besides its script, style sheet and words: its part of the data block, which the script reads with kit.data( 'crm-files' ), and the app Files - the browser of the
	 *						files of the clients as a page of its own at /crm/files, with a manifest, so that it opens like an app on a phone. The part of the data block holds portal, whether the portal that shows the files to the customers
	 *						is on - the switch of the download, the mail to the customer and the link for a customer mean nothing without it -, and nothing of a client or a file. What the account may do with the files, action by action, is
	 *						told by each answer of the actions.
	 *
	 *						The app is entered with Surface\Apps::add(), which is also what lets the route through the device check of the CRM (Devices::allow): the route is no host of its own and no address the package opens by hand.
	 *						Its icon is made and answered by Surface\Icons, in the colours of the surface.
	 *
	 *	@package						Dape/Nino
	 */
	class Surface {

		/**	The key of the app, the name the data block gives the page	*/
		public const string APP = 'files';

		/**	The page of the app and its manifest	*/
		public const string ROUTE = '/crm/files';
		public const string MANIFEST = '/crm/files/manifest.webmanifest';

		/**
		 *	Enter the routes of the app, its icon and the app
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool											Whether the app is entered
		 */
		public static function init( array &$appData ): bool {

			$package = [ 'package' => \Nino\Modules\CrmFiles::KEY ];

			$appData['/nino/http/routes']['GET://crm/files'] = [ 'uri' => self::ROUTE, 'maintenance' => false ];
			$appData['/nino/http/routes']['GET://crm/files/manifest.webmanifest'] = [ 'uri' => self::MANIFEST, 'maintenance' => false, 'header' => [ 'Content-Type' => 'application/manifest+json; charset=utf-8', 'Cache-Control' => 'public, max-age=3600' ] ];

			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET://crm/files', [ self::class, 'callbackPage' ] );
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET://crm/files/manifest.webmanifest', [ self::class, 'callbackManifest' ] );

			$icon = \Nino\Modules\Crm\Surface\Icons::add( $appData, $package + [ 'key' => self::APP, 'prefix' => 'files-', 'slot' => '/icon/crm-files', 'route' => '/crm/files/icon', 'letters' => 'FI' ] );
			$registered = $icon === true && \Nino\Modules\Crm\Surface\Icons::registerIcons( $appData, self::APP ) === true;

			return $registered === true && \Nino\Modules\Crm\Surface\Apps::add( $appData, $package + [ 'key' => self::APP, 'route' => self::ROUTE, 'scope' => self::ROUTE, 'manifest' => self::MANIFEST, 'values' => [ self::class, 'values' ], 'icon' => self::APP ] );
		}

		/**
		 *	The name of the app: the name of the site and the word, or the short word where the site has no name
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string
		 */
		public static function name( array &$appData ): string {

			$site = \Nino\Modules\Crm::siteName( $appData );

			return $site === '' ? \Nino\Modules\Crm\Surface\Texts::word( $appData, 'files.app.short' ) : str_replace( '%s', $site, \Nino\Modules\Crm\Surface\Texts::word( $appData, 'files.app.name' ) );
		}

		/**
		 *	The page of the app: the page of the surface, drawn for the app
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
		 *	The manifest of the app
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
				'short_name'       => \Nino\Modules\Crm\Surface\Texts::word( $appData, 'files.app.short' ),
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
		 *	What the page of the app has besides the common values: the manifest, the title of the app and of the page
		 *
		 *	@param		array 		&$appData
		 *	@param		string		&$dir					The directory the site is served from
		 *
		 *	@return 	array
		 */
		public static function values( array &$appData, string &$dir ): array {

			return [
				'manifest'  => $dir. self::MANIFEST,
				'app-title' => \Nino\Modules\Crm\Surface\Texts::word( $appData, 'files.app.short' ),
				'title'     => \Nino\Modules\Crm\Surface\Texts::word( $appData, 'files.page.title' ),
			] + \Nino\Modules\Crm\Surface\App::values( $appData, $dir, self::APP );
		}

		/**
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											portal
		 */
		public static function data( array &$appData ): array {

			return [ 'portal' => \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) ];
		}
	}
}

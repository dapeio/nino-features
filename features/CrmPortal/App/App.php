<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	use Nino\Modules\Crm\Settings;
	use Nino\Modules\Crm\Surface\Icons as AppIcons;

	/**
	 *	App		The portal as an app on the home screen of a phone: the web app manifest (GET /portal/manifest.webmanifest), the icon (GET /portal/icon.svg, and the PNGs of 180, 192 and 512 pixels) and the lines the head of a portal page
	 *						gets - the manifest, the colour of the bar of the browser, the apple-touch-icon and the title of the app - which the shortcode [crm-portal-app] draws in the frame.
	 *
	 *						The name of the app is the name the owner typed in the settings (app_name), else the whole name of the website; the short name of the manifest is the whole name up to 30 characters (shortName()). The icon is
	 *						the one the surface draws for every app of the CRM (Surface\Icons, which this class only asks): the picture the owner put into the image slot /icon/crm-portal, else the icon set of the website where it
	 *						is its own, else the initials of the name on the surface of the brand, else the touch icon of the set. The portal enters its app there with the key portal and answers the routes itself: the routes of the
	 *						core's icons lie below /crm, which the portal host does not answer, and those of the portal lie below the base of the pages.
	 *
	 *						The manifest and the icons name nobody but the website: its name, the colours of its theme and the initials of its name. A visitor may read them - a browser asks for a manifest without a session, so Members
	 *						is told to leave the routes open ('/members/open') - and nothing in them is a client's. The name is text: it is put into the JSON escaped, its brackets as [ and ] (the response is rendered once more,
	 *						and a fill or a shortcode of the name would be read), and a null byte is left out. The colours are the ones the core reads from the brand of the site (Surface\Icons::colours()).
	 *
	 *	@package						Dape/Nino
	 */
	class App {

		/**	The key of the app of the portal in the icons of the surface	*/
		public const string KEY = 'portal';

		/**	The routes: the manifest, the icon as SVG and the icon as PNG of 180 pixels, and the PNGs of 192 and 512	*/
		public const string MANIFEST = '/portal/manifest.webmanifest';
		public const string ICON = '/portal/icon.svg';
		public const string ICON_PNG = '/portal/icon.png';
		public const string ICON_192 = '/portal/icon-192.png';
		public const string ICON_512 = '/portal/icon-512.png';

		/**	The page the app opens and the part of the site it covers	*/
		public const string START = Pages::HOME;
		public const string SCOPE = Pages::HOME;

		/**	The setting of the name the owner gives the app, and the most characters of the short name	*/
		public const string NAME_KEY = 'app_name';
		private const int SHORT = 30;

		/**
		 *	Enter the app in the icons of the surface, register the routes and open them for Members
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			// The route of the entry is a name the surface asks for (a page below /crm that no other app has); no route of it is registered - the icons are answered below the base of the pages, which the host of the portal answers and /crm it
			// does not. Measured: /crm/portal-app(.svg|.png) are 404, no list of the core names the route, and it only keeps the name in the register of the icons - harmless; the core should let an app that answers its routes itself leave
			// the route out. The colours come from Icons::colours(): the brand of the site (the style sheets the pages load), with the
			// ground of the dark scheme for the line of the bar that followMode() of portal.js follows
			AppIcons::add( $appData, [ 'package' => \Nino\Modules\CrmPortal::KEY, 'key' => self::KEY, 'prefix' => 'portal-', 'slot' => '/icon/crm-portal', 'route' => '/crm/portal-app', 'letters' => [ self::class, 'letters' ] ] );

			$appData['/nino/http/routes']['GET:/'. self::MANIFEST] = [ 'uri' => self::MANIFEST, 'maintenance' => false, 'header' => [ 'Content-Type' => 'application/manifest+json; charset=utf-8', 'Cache-Control' => 'public, max-age=3600' ] ];
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET:/'. self::MANIFEST, [ self::class, 'callbackManifest' ] );

			foreach( [ self::ICON => [ 'callbackIcon', 'image/svg+xml; charset=utf-8' ], self::ICON_PNG => [ 'callbackIconPng', 'image/png' ], self::ICON_192 => [ 'callbackIconPng192', 'image/png' ], self::ICON_512 => [ 'callbackIconPng512', 'image/png' ] ] as $route => [ $method, $type ] ) {
				$appData['/nino/http/routes']['GET:/'. $route] = [ 'uri' => $route, 'maintenance' => false, 'header' => [ 'Content-Type' => $type, 'Cache-Control' => 'public, max-age=86400' ] ];
				\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET:/'. $route, [ self::class, $method ] );
			}

			\Nino\Callbacks::registerCallback( $appData, '/members/open', [ self::class, 'callbackOpen' ] );
		}

		/**
		 *	The routes a browser fetches without a session
		 *
		 *	@return 	array
		 */
		public static function routes(): array {

			return [ self::MANIFEST, self::ICON, self::ICON_PNG, self::ICON_192, self::ICON_512 ];
		}

		/**
		 *	'/members/open': the manifest and the icons are no business of the gate - a browser fetches them without a session
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$list				The uris Members is told are open
		 *
		 *	@return 	void
		 */
		public static function callbackOpen( array &$appData, array &$list ): void {

			array_push( $list, ...self::routes() );
		}

		/**
		 *	The name the owner gave the app in the settings (app_name), '' where there is none - or no database yet, or it is locked or damaged: a request for a manifest or a page must not make one nor wait for one
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										Not escaped
		 */
		public static function chosenName( array &$appData ): string {

			return str_replace( "\0", '', Settings::readOnly( $appData, self::NAME_KEY ) );
		}

		/**
		 *	The name of the app: the name the owner gave it or else the name of the website, as text, a null byte left out; the word of the portal where there is neither
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										Not escaped
		 */
		public static function name( array &$appData ): string {

			$name = trim( self::chosenName( $appData ) );

			if( $name !== '' )
				return $name;

			$name = trim( str_replace( "\0", '', \Nino\Modules\Crm::siteName( $appData ) ) );

			return $name !== '' ? $name : str_replace( "\0", '', trim( (string) \Nino\Html::resolveTextfill( $appData, '/feature/crm-portal/app/name' ) ) );
		}

		/**
		 *	The short name of the manifest: the whole name where it has at most 30 characters, else the words that fit within 30 characters - where only one word of several fits, the first 30 characters of the name (the
		 *	first word of a name is as often a given name as a brand: it is no name on its own)
		 *
		 *	@param		string		$name
		 *
		 *	@return 	string
		 */
		public static function shortName( string $name ): string {

			$name = trim( $name );

			if( mb_strlen( $name, 'UTF-8' ) <= self::SHORT )
				return $name;

			$short = '';
			$words = 0;

			foreach( preg_split( '/\s+/u', $name ) ?: [] as $word ) {

				$next = $short === '' ? $word : $short. ' '. $word;

				if( mb_strlen( $next, 'UTF-8' ) > self::SHORT )
					break;

				$short = $next;
				$words++;
			}

			return $words > 1 ? $short : rtrim( mb_substr( $name, 0, self::SHORT, 'UTF-8' ) );
		}

		/**
		 *	The initials of a name: the first letter (with its marks) or digit of the first and of the last word, in capitals where that stays one character; for one word its first letter
		 *
		 *	@param		string		$name
		 *
		 *	@return 	string										'?' for a name with no letter in it
		 */
		public static function initials( string $name ): string {

			$words = [];

			// mb_scrub() takes a byte that is no UTF-8 out without a word about it - a character cut off at the end as well
			foreach( preg_split( '/\s+/u', trim( mb_scrub( $name, 'UTF-8' ) ) ) ?: [] as $word )
				if( preg_match( '/\p{L}\p{M}*|\p{N}/u', $word, $found ) === 1 )
					$words[] = $found[0];

			if( $words === [] )
				return '?';

			return implode( '', array_map( static fn( string $letter ): string => mb_strlen( mb_strtoupper( $letter ) ) === mb_strlen( $letter ) ? mb_strtoupper( $letter ) : $letter, count( $words ) === 1 ? $words : [ $words[0], $words[count( $words ) - 1] ] ) );
		}

		/**
		 *	The letters of the icon: the initials of the name of the app (the core calls this where the app is drawn)
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string
		 */
		public static function letters( array &$appData ): string {

			return mb_substr( self::initials( self::name( $appData ) ), 0, 2, 'UTF-8' );
		}

		/**
		 *	The JSON of a manifest, with the brackets of its strings as [ and ]
		 *
		 *	@param		array 		$document
		 *
		 *	@return 	string
		 */
		public static function json( array $document ): string {

			return \Nino\Modules\Crm\Surface\App::json( $document );
		}

		/**
		 *	'/nino/http/response/GET://portal/manifest.webmanifest': the web app manifest. The name of the website and its short form, the page the app opens and the part of the site it covers, standalone, the colours, the
		 *	language of the site and the icons: the SVG and the PNGs of the icon
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackManifest( array &$appData, array &$request ): void {

			$name = self::name( $appData );
			$colours = AppIcons::colours( $appData );

			$request['/nino/http/response']['statusCode'] = 200;
			$request['/nino/http/response']['header']['Content-Type'] = 'application/manifest+json; charset=utf-8';
			$request['/nino/http/response']['header']['Cache-Control'] = 'public, max-age=3600';
			$request['/nino/http/response']['body'] = self::json( [
				'name'             => $name,
				'short_name'       => self::shortName( $name ),
				'start_url'        => Host::href( $appData, self::START ),
				'scope'            => Host::href( $appData, self::SCOPE ),
				'display'          => 'standalone',
				'background_color' => $colours['page'],
				'theme_color'      => $colours['brand'],
				'lang'             => str_replace( '_', '-', \Nino\Locales::getCurrentLocale( $appData ) ),
				'icons'            => AppIcons::manifestIcons( $appData, self::KEY, '', Host::href( $appData, self::ICON ), Host::href( $appData, self::ICON_PNG ) ),
			] );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackIcon( array &$appData, array &$request ): void {

			AppIcons::answerSvg( $appData, $request, self::KEY );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackIconPng( array &$appData, array &$request ): void {

			AppIcons::answerPng( $appData, $request, self::KEY, 180 );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackIconPng192( array &$appData, array &$request ): void {

			AppIcons::answerPng( $appData, $request, self::KEY, 192 );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackIconPng512( array &$appData, array &$request ): void {

			AppIcons::answerPng( $appData, $request, self::KEY, 512 );
		}

		/**
		 *	The colours of the bar of the browser (theme-color) for the role that paints the bar of the style (Chrome::STYLES)
		 *
		 *	@param		array 		$colours				AppIcons::colours(): brand, light and dark
		 *	@param		string		$role					'brand' the colour of the brand in both schemes, any other the ground of the page in each
		 *
		 *	@return 	array											[ the colour for the light scheme, the colour for the dark one - null where the page has one scheme ]
		 */
		public static function bar( array $colours, string $role ): array {

			return $role === 'brand' ? [ $colours['brand'], $colours['dark'] === null ? null : $colours['brand'] ] : [ $colours['light'], $colours['dark'] ];
		}

		/**
		 *	The lines the head of a portal page gets: the manifest, the colour of the bar of the browser (light and dark), the apple-touch-icon where the app has one, and the two lines that make iOS an app of it; the title is the
		 *	whole name of the app, as text
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										Markup, tab-indented to stand in the head
		 */
		public static function headTags( array &$appData ): string {

			$colours = AppIcons::colours( $appData );
			[ $light, $dark ] = self::bar( $colours, Chrome::STYLES[Chrome::styleKey( $appData )]['bar'] );
			$colour = static function( string $value, string $media ) use ( &$appData ): string {

				return View::draw( $appData, 'app-colour', [ '[[colour]]' => View::esc( $value ), '[[media]]' => $media === '' ? '' : ' media="'. $media. '"' ] );
			};

			return View::draw( $appData, 'app-head', [
				'[[manifest]]'	=> View::esc( Host::href( $appData, self::MANIFEST ) ),
				'[[colours]]'		=> $dark === null ? $colour( $light, '' ) : $colour( $light, '(prefers-color-scheme: light)' ). "\n\t\t". $colour( $dark, '(prefers-color-scheme: dark)' ),
				'[[touch]]'			=> AppIcons::hasTouch( $appData, self::KEY ) === true ? View::draw( $appData, 'app-touch', [ '[[href]]' => View::esc( Host::href( $appData, self::ICON_PNG ). AppIcons::touchQuery( $appData, self::KEY ) ) ] ) : '',
				'[[title]]'			=> View::esc( self::name( $appData ) ),
			] );
		}

		/**
		 *	[crm-portal-app]: the lines of the head of the app
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	string
		 */
		public static function doHead( array &$appData, array $args ): string {

			return self::headTags( $appData );
		}

		/**
		 *	The card that tells a client how to put the portal on its home screen, under the message of the owner: on the start page and on the list of the projects - not on the page of a project. It is drawn hidden: portal.js
		 *	shows it where the page is no app yet (not standalone), the window is under 1024px wide and the device has not put it away (localStorage), so that nothing is shown without the script and nothing is stored on
		 *	the server. The sentences are the words of the portal, one for each system; the button to install is shown by the script where the browser offers the install itself
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										Markup
		 */
		public static function note( array &$appData ): string {

			return View::draw( $appData, 'home' );
		}
	}
}

<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	/**
	 *	Dock		What the package enters in the portal (CrmPortal\Slots) where the portal is on: the path below which the portal host answers for the bytes of the media, the links and the form of the marks, /.crm/exercises, the page of the exercises (the
	 *						entry of the navigation with its picture, the style sheet, the script that marks without a reload and the root of the words the parts are drawn with) and what the start page says (Start: what is read once for it, the card, the key figure and the news). The portal host answers the paths it owns and nothing else of the endpoints of the packages, and absolute addresses
	 *						(Html::absoluteUrl(), which Share::url() asks) are the portal host's for them: a link that is made for the client and the owner is one address on every host (Hosts::share() makes the same path answer on the host of the website and of the CRM).
	 *						The entries are made from init() and write nothing; a portal that refuses one says so in the log, and the page is drawn without it. The page and the form need no file: where Files is off they are there, and say of the media what they can.
	 *
	 *	@package						Dape/Nino
	 */
	class Dock {

		/**
		 *	Enter the shortcode of the page of the exercises and the answer of its route: the page is the one the route of the package draws, and a page whose shortcode is not there would show it as text. Where the portal is not on the page
		 *	answers as a page that is not there, also where the route the unit entered does not name the features (a route of a project that was set up before it did)
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function shortcode( array &$appData ): void {

			\Nino\Feature::shortcode( $appData, 'crm-exercises-portal', [ Portal::class, 'doExercises' ], false );
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET:/'. Portal::URI, [ Portal::class, 'callbackResponse' ] );
		}

		/**
		 *	Enter the places of the package in the portal, and the route of the form of the marks
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function enter( array &$appData ): void {

			$slots = \Nino\Modules\CrmPortal\Slots::class;
			$package = [ 'package' => \Nino\Modules\CrmExercises::KEY ];
			$key = [ 'key' => Portal::KEY ];

			$slots::owned( $appData, $package + $key + [ 'prefixes' => [ rtrim( Download::SHARE, '/' ) ] ] );
			$slots::words( $appData, $package + $key + [ 'root' => Portal::WORDS ] );
			$slots::style( $appData, $package + $key + [ 'file' => '/features/CrmExercises/assets/portal-exercises.css' ] );
			$slots::icon( $appData, $package + [ 'key' => 'list-checks', 'name' => 'list-checks', 'parts' => [ [ 'path', [ 'd' => 'm3 17 2 2 4-4' ] ], [ 'path', [ 'd' => 'm3 7 2 2 4-4' ] ], [ 'path', [ 'd' => 'M13 6h8' ] ], [ 'path', [ 'd' => 'M13 12h8' ] ], [ 'path', [ 'd' => 'M13 18h8' ] ] ] ] );
			$slots::area( $appData, $package + $key + [ 'icon' => 'circle-check', 'uri' => Portal::URI, 'rank' => 350, 'when' => [ Portal::class, 'shown' ] ] );

			// The script that marks without a reload, and what the start page says: what is read once for it, the card, the key figure and the news
			$slots::script( $appData, $package + $key + [ 'file' => '/features/CrmExercises/assets/portal-exercises.js' ] );
			$slots::gather( $appData, $package + $key + [ 'page' => 'start', 'load' => [ Start::class, 'load' ] ] );
			$slots::card( $appData, $package + $key + [ 'icon' => 'list-checks', 'title' => Start::WORDS. 'card/title', 'content' => [ Start::class, 'card' ], 'rank' => 350 ] );
			$slots::tile( $appData, $package + $key + [ 'label' => Start::WORDS. 'tile/label', 'tile' => [ Start::class, 'tile' ], 'rank' => 350 ] );
			$slots::fresh( $appData, $package + $key + [ 'words' => [ 'one' => Start::WORDS. 'fresh/exercises-one', 'many' => Start::WORDS. 'fresh/exercises-many' ], 'count' => [ Start::class, 'fresh' ], 'href' => [ Start::class, 'href' ], 'rank' => 350 ] );

			// The form of the portal posts to this route: open while the site is in maintenance, as the other steps of a client in the portal are
			$appData['/nino/http/routes']['POST:/'. Done::ROUTE] = [ 'uri' => Done::ROUTE, 'maintenance' => false ];
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/POST:/'. Done::ROUTE, [ Done::class, 'callback' ] );
		}
	}
}

<?php
declare(strict_types=1);

namespace Nino\Modules\CrmDates {

	/**
	 *	Dock		What the package enters in the portal (CrmPortal\Slots) where the portal is on: the page of the dates (the area /portal/dates), its style sheet, the root of the words the parts are drawn with, the paths below which the
	 *						portal host answers for the calendar of Events (/.events, /.events.ics), the card and the key figure of the next date on the start page with what they read once (gather), and the button of the calendar in the head
	 *						of the page. The zone of the site is answered to the greeting of the portal. The entries are made from init() and write nothing; a portal that refuses one says so in the log, and the page is drawn without it.
	 *
	 *	@package						Dape/Nino
	 */
	class Dock {

		/**
		 *	Enter the shortcode of the page of the dates and the answer of its route: the page is the one the route of the package draws, and a page whose shortcode is not there would show it as text. Where the portal is not on the page
		 *	answers as a page that is not there, also where the route the unit entered does not name the features (a route of a project that was set up before it did)
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function shortcode( array &$appData ): void {

			\Nino\Feature::shortcode( $appData, 'crm-dates-portal', [ Portal::class, 'doDates' ], false );
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET://portal/dates', [ Portal::class, 'callbackResponse' ] );
		}

		/**
		 *	Enter the places of the package in the portal and the answer to the question of the zone of the site
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function enter( array &$appData ): void {

			$slots = \Nino\Modules\CrmPortal\Slots::class;
			$package = [ 'package' => \Nino\Modules\CrmDates::KEY ];
			$key = [ 'key' => Portal::KEY ];

			\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\CrmPortal\Greeting::ZONE, [ Portal::class, 'callbackZone' ] );
			$slots::words( $appData, $package + $key + [ 'root' => Portal::WORDS ] );
			$slots::style( $appData, $package + $key + [ 'file' => '/features/CrmDates/assets/portal-dates.css' ] );
			$slots::owned( $appData, $package + $key + [ 'prefixes' => [ '/.events', '/.events.ics' ] ] );
			$slots::gather( $appData, $package + $key + [ 'page' => 'start', 'load' => [ Portal::class, 'load' ] ] );
			$slots::card( $appData, $package + $key + [ 'icon' => 'calendar', 'title' => Portal::WORDS. 'card/title', 'content' => [ Portal::class, 'card' ], 'rank' => 400 ] );
			$slots::tile( $appData, $package + $key + [ 'label' => Portal::WORDS. 'tile/label', 'tile' => [ Portal::class, 'tile' ], 'rank' => 400, 'solo' => false ] );
			$slots::headAction( $appData, $package + [ 'key' => 'calendar', 'area' => Portal::URI, 'button' => [ Portal::class, 'button' ], 'rank' => 400 ] );
			$slots::area( $appData, $package + $key + [ 'icon' => 'calendar', 'uri' => Portal::URI, 'rank' => 300 ] );
		}
	}
}

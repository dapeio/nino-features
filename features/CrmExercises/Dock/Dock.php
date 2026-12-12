<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	/**
	 *	Dock		What the package enters in the portal (CrmPortal\Slots) where the portal is on: the path below which the portal host answers for the bytes of the media and the links, /.crm/exercises. The portal host answers the paths it owns and
	 *						nothing else of the endpoints of the packages, and absolute addresses (Html::absoluteUrl(), which Share::url() asks) are the portal host's for them: a link that is made for the client and the owner is one address on every host
	 *						(Hosts::share() makes the same path answer on the host of the website and of the CRM). The entry is made from init() and writes nothing; a portal that refuses it says so in the log.
	 *
	 *	@package						Dape/Nino
	 */
	class Dock {

		/**
		 *	Enter the places of the package in the portal
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function enter( array &$appData ): void {

			\Nino\Modules\CrmPortal\Slots::owned( $appData, [ 'package' => \Nino\Modules\CrmExercises::KEY, 'key' => 'exercises', 'prefixes' => [ rtrim( Download::SHARE, '/' ) ] ] );
		}
	}
}

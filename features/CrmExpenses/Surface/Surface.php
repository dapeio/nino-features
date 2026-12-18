<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExpenses {

	/**
	 *	Surface		What the package gives the page /crm besides its words: its part of the data block, which the script reads with kit.data( 'crm-expenses' ). An account that lacks the permission of the CRM or the one of the panel
	 *						gets allowed: false and nothing else - no category, no year, no figure. An account with both gets allowed: true, today (the day of the clock), the categories (key, kind, counts, share, receipt - no title: the titles are words of
	 *						the surface), the years that have entries (newest first) and the categories used last for each kind (up to five, the one written last first). No amount and no name is in it.
	 *
	 *	@package						Dape/Nino
	 */
	class Surface {

		/**
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											allowed, and for an account that is allowed today, categories, years and recent
		 */
		public static function data( array &$appData ): array {

			if( \Nino\Auth::checkPermission( $appData, \Nino\Modules\Crm::MANAGE_PERM ) !== true || \Nino\Auth::checkPermission( $appData, \Nino\Modules\CrmExpenses::PERM ) !== true )
				return [ 'allowed' => false ];

			return [ 'allowed' => true, 'today' => Clock::today(), 'categories' => Categories::all(), 'years' => Entries::years( $appData ), 'recent' => Entries::recent( $appData ) ];
		}
	}
}

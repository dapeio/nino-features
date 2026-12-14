<?php
declare(strict_types=1);

namespace Nino\Modules\CrmSites {

	/**
	 *	Surface		What the package gives the page /crm besides its words: its part of the data block, which the script reads with kit.data( 'crm-sites' ). It holds write, whether the account holds the permission of the
	 *						panel of the package, and limit, how many websites the directory holds. Nothing of a client and nothing of a website: what the account may do with a website is told by each answer of the actions.
	 *
	 *	@package						Dape/Nino
	 */
	class Surface {

		/**
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											write and limit
		 */
		public static function data( array &$appData ): array {

			return [ 'write' => Api::can( $appData )['write'], 'limit' => \Nino\Modules\CrmSites::LIMIT ];
		}
	}
}

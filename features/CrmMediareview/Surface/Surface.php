<?php
declare(strict_types=1);

namespace Nino\Modules\CrmMediareview {

	/**
	 *	Surface		What the package gives the page /crm: its part of the data block, which the script reads with kit.data( 'crm-mediareview' ). It holds portal (whether the portal that lets the customers write comments is on),
	 *						length (the most characters of a comment) and notify (whether the owner's answer is mailed by default), and nothing of a client, a file or a comment: what a comment says is told by the actions.
	 *
	 *	@package						Dape/Nino
	 */
	class Surface {

		/**
		 *	@param		array 		&$appData
		 *
		 *	@return 	array
		 */
		public static function data( array &$appData ): array {

			return [
				'portal' => \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ),
				'length' => Comments::length( $appData ),
				'notify' => \Nino\Modules\CrmMediareview::flag( $appData, \Nino\Modules\CrmMediareview::NOTIFY_MEMBERS ),
			];
		}
	}
}

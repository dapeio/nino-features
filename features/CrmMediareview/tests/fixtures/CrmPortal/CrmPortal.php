<?php
declare(strict_types=1);

namespace Nino\Modules {

	/**
	 *	CrmPortal		A package of the suite of CrmMediareview, made in the sandbox of the suite and never a feature of the catalogue: it is on where the portal would be, and answers the hook '/crm-files/page' with the page the suite
	 *											sets in app data under './cf/portal/page'
	 */
	class CrmPortal {

		public static function init( array &$appData ): void {

			if( \Nino\Modules\Crm::featureOn( $appData, 'crm' ) === false )
				return;

			\Nino\Callbacks::registerCallback( $appData, '/crm-files/page', [ self::class, 'callbackPage' ] );
		}

		public static function callbackPage( array &$appData, mixed &$asked ): mixed {

			$asked['page'] = (string) ( $appData['./cf/portal/page'] ?? '' );
			$appData['./cf/portal/asked'][] = [ 'project' => $asked['project'] ?? null, 'file' => $asked['file']['id'] ?? null, 'upload' => $asked['upload'] ?? null ];

			return $asked;
		}
	}
}

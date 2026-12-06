<?php
declare(strict_types=1);

namespace Nino\Modules {

	/**
	 *	CrmPageProbe		A package of the suite of CrmMediareview, made in the sandbox of the suite and never a feature of the catalogue: where the suite sets a page in app data under './cf/probe/page' it answers the hook '/crm-files/page' with
	 *											that text, whatever it is - a page that is no path of the site, which the real portal never writes - so that what the package does with an answer it must not trust is seen. Where none is set it answers nothing
	 */
	class CrmPageProbe {

		public static function init( array &$appData ): void {

			if( \Nino\Modules\Crm::featureOn( $appData, 'crm' ) === false )
				return;

			\Nino\Callbacks::registerCallback( $appData, '/crm-files/page', [ self::class, 'callbackPage' ] );
		}

		public static function callbackPage( array &$appData, mixed &$asked ): mixed {

			if( is_string( $appData['./cf/probe/page'] ?? null ) === true )
				$asked['page'] = $appData['./cf/probe/page'];

			return $asked;
		}
	}
}

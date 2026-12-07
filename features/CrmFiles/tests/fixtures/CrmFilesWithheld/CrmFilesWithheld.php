<?php
declare(strict_types=1);

namespace Nino\Modules {

	/**
	 *	CrmFilesWithheld		A package of the suite of CrmFiles, made in the sandbox of the suite and never a feature of the catalogue: it answers '/crm/project/withheld' the way a package with an offer to answer does. The projects it holds back are
	 *											the ones the suite sets in app data under './cf/withheld' (the id of a project => the id of the client the question has to be about); the entry it adds says its own key
	 */
	class CrmFilesWithheld {

		public static function init( array &$appData ): void {

			if( \Nino\Modules\Crm::featureOn( $appData, 'crm-files' ) === false || \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === false )
				return;

			\Nino\Callbacks::registerCallback( $appData, '/crm/project/withheld', [ self::class, 'callbackWithheld' ] );
		}

		public static function callbackWithheld( array &$appData, array &$ask ): void {

			$client = ( (array) ( $appData['./cf/withheld'] ?? [] ) )[(string) ( $ask['project'] ?? '' )] ?? null;

			if( $client !== null && $client === ( $ask['client'] ?? null ) )
				$ask['withheld'][] = [ 'key' => 'crm-offer', 'id' => 1, 'label' => 'An offer waits', 'detail' => [] ];
		}
	}
}

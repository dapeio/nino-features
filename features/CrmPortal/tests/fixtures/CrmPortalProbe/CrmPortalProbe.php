<?php
declare(strict_types=1);

namespace Nino\Modules {

	/**
	 *	CrmPortalProbe	A package of the suite of the portal: it enters what another package enters in the portal, once the portal is on. Never a feature of the catalogue
	 */
	class CrmPortalProbe {

		public const string KEY = 'crm-portal-probe';

		public static function init( array &$appData ): void {

			if( Crm::featureOn( $appData, 'crm' ) === false || Crm::featureOn( $appData, 'crm-portal' ) === false || Crm::featureOn( $appData, self::KEY ) === false )
				return;

			$package = [ 'package' => self::KEY ];

			// A client with no complete master data has to give it first, and only where the owner switched the condition on
			if( ( $appData['./crm-portal-probe/ready'] ?? true ) === true )
				\Nino\Modules\CrmPortal\Slots::ready( $appData, $package + [ 'key' => 'invoice', 'ready' => [ self::class, 'ready' ] ] );

			\Nino\Modules\CrmPortal\Slots::owned( $appData, $package + [ 'key' => 'files', 'prefixes' => [ '/.files', '/.review' ] ] );
			\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\CrmPortal\Activity::HOOK, [ self::class, 'callbackActivity' ] );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	bool
		 */
		public static function ready( array &$appData, array $client ): bool {

			return \Nino\Modules\Crm\Clients::complete( $client );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		&$ask
		 *
		 *	@return 	void
		 */
		public static function callbackActivity( array &$appData, array &$ask ): void {

			$ask['rows'][] = [ 'at' => '2099-01-02T03:04:05Z', 'kind' => 'order', 'client_id' => 1, 'client_title' => 'Ada Ltd', 'account' => 'Ada', 'object' => [ 'type' => 'document', 'id' => '7', 'label' => 'R-1' ] ];
			$ask['rows'][] = [ 'at' => 'yesterday', 'kind' => 'order', 'client_id' => 1, 'client_title' => 'Ada Ltd', 'account' => 'Ada', 'object' => [ 'type' => 'document', 'id' => '7', 'label' => 'R-1' ] ];
			$ask['rows'][] = [ 'at' => '2026-01-02T03:04:06Z', 'kind' => 'Not A Slug', 'client_id' => 1, 'client_title' => 'Ada Ltd', 'account' => 'Ada', 'object' => [ 'type' => 'document', 'id' => '7', 'label' => 'R-1' ] ];
			$ask['rows'][] = [ 'at' => '2098-01-02T03:04:07Z', 'kind' => 'bad-client', 'client_id' => '1', 'client_title' => 'Ada Ltd', 'account' => 'Ada', 'object' => [ 'type' => 'document', 'id' => '7', 'label' => 'R-1' ] ];
			$ask['rows'][] = [ 'at' => '2098-01-02T03:04:08Z', 'kind' => 'bad-title', 'client_id' => 1, 'client_title' => 5, 'account' => 'Ada', 'object' => [ 'type' => 'document', 'id' => '7', 'label' => 'R-1' ] ];
			$ask['rows'][] = [ 'at' => '2098-01-02T03:04:09Z', 'kind' => 'bad-account', 'client_id' => 1, 'client_title' => 'Ada Ltd', 'account' => null, 'object' => [ 'type' => 'document', 'id' => '7', 'label' => 'R-1' ] ];
			$ask['rows'][] = [ 'at' => '2098-01-02T03:04:10Z', 'kind' => 'bad-type', 'client_id' => 1, 'client_title' => 'Ada Ltd', 'account' => 'Ada', 'object' => [ 'type' => 'Not A Type', 'id' => '7', 'label' => 'R-1' ] ];
			$ask['rows'][] = 'no row';
		}
	}
}

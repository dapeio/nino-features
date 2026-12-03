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

			// What the surface of the portal takes: a page in the navigation, a block on the page of the data, a style and a script for the bundles, and a root of words - only where the suite asks for it
			if( ( $appData['./crm-portal-probe/surface'] ?? false ) === true ) {

				\Nino\Modules\CrmPortal\Slots::area( $appData, $package + [ 'key' => 'probe', 'icon' => 'folder', 'uri' => '/portal/probe', 'rank' => 300, 'dot' => [ self::class, 'dot' ] ] );
				\Nino\Modules\CrmPortal\Slots::area( $appData, $package + [ 'key' => 'probe-hidden', 'icon' => 'folder', 'uri' => '/portal/hidden', 'rank' => 310, 'when' => [ self::class, 'never' ] ] );
				\Nino\Modules\CrmPortal\Slots::area( $appData, $package + [ 'key' => 'probe-dotfail', 'icon' => 'folder', 'uri' => '/portal/dotfail', 'rank' => 320, 'dot' => [ self::class, 'dotFail' ] ] );
				\Nino\Modules\CrmPortal\Slots::headAction( $appData, $package + [ 'key' => 'probe', 'area' => '/portal/my-data', 'button' => [ self::class, 'action' ] ] );
				\Nino\Modules\CrmPortal\Slots::block( $appData, $package + [ 'key' => 'probe', 'page' => 'my-data', 'content' => [ self::class, 'block' ], 'rank' => 700 ] );
				\Nino\Modules\CrmPortal\Slots::block( $appData, $package + [ 'key' => 'probe-broken', 'page' => 'my-data', 'content' => [ self::class, 'broken' ], 'rank' => 100 ] );
				\Nino\Modules\CrmPortal\Slots::style( $appData, $package + [ 'key' => 'probe', 'file' => '/features/CrmPortalProbe/assets/probe.css' ] );
				\Nino\Modules\CrmPortal\Slots::script( $appData, $package + [ 'key' => 'probe', 'file' => '/features/CrmPortalProbe/assets/probe.js' ] );
				\Nino\Modules\CrmPortal\Slots::style( $appData, $package + [ 'key' => 'probe-early', 'file' => '/features/CrmPortalProbe/assets/probe-early.css', 'rank' => 100 ] );
				\Nino\Modules\CrmPortal\Slots::words( $appData, $package + [ 'key' => 'probe', 'root' => '/feature/crm-portal-probe/' ] );
			}

			\Nino\Modules\CrmPortal\Slots::owned( $appData, $package + [ 'key' => 'files', 'prefixes' => [ '/.files', '/.review' ] ] );
			\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\CrmPortal\Activity::HOOK, [ self::class, 'callbackActivity' ] );
		}

		/**
		 *	The entry of the navigation has the dot
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	bool
		 */
		public static function dot( array &$appData, array $client ): bool {

			return true;
		}

		/**
		 *	A dot that cannot be told
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	bool
		 */
		public static function dotFail( array &$appData, array $client ): bool {

			throw new \RuntimeException( 'the dot of the probe fails' );
		}

		/**
		 *	An entry that is never shown
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	bool
		 */
		public static function never( array &$appData, array $client ): bool {

			return false;
		}

		/**
		 *	A button in the head of the page of the data
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	string
		 */
		public static function action( array &$appData, array $client ): string {

			return '<a class="probe-action" href="#probe">Probe action</a>';
		}

		/**
		 *	A block of the page of the data: the company of the client, as the package writes it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$member
		 *
		 *	@return 	string
		 */
		public static function block( array &$appData, array $client, array $member ): string {

			return '<p class="probe-block">'. htmlspecialchars( (string) $client['company'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ). '</p>';
		}

		/**
		 *	A block that fails: the page is drawn without it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$member
		 *
		 *	@return 	string
		 */
		public static function broken( array &$appData, array $client, array $member ): string {

			throw new \RuntimeException( 'the block of the probe fails' );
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

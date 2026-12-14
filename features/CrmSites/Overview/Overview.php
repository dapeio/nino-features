<?php
declare(strict_types=1);

namespace Nino\Modules\CrmSites {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Db;

	/**
	 *	Overview		What the websites show on the first screen of the CRM: the domains that run out. A domain runs out where its website is not ended and the day it is paid until (domain_until) is the day the clock calls today, a day
	 *									in the next DAYS days or a day that has passed. It is a need of the owner (kind domains) and no task: a domain is no work of a project, and nothing is made of it. The need holds how many domains there are
	 *									(count), the days it looks ahead (days) and the first LIST_MAX of them, the earliest first, each with the host, the client and how many days are left (left: below nought for a day that has passed). The clock
	 *									is Clock.
	 *
	 *	@package						Dape/Nino
	 */
	class Overview {

		/**	The most domains the need lists	*/
		public const int LIST_MAX = 10;

		/**
		 *	'/crm/overview'
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$args				packages and needs
		 *
		 *	@return 	void
		 */
		public static function callbackOverview( array &$appData, mixed &$args ): void {

			if( is_array( $args ) === false || is_array( $args['needs'] ?? null ) === false )
				return;

			$today = Clock::today();
			$rows = Db::rows( $appData, 'SELECT id, client_id, host, domain_until FROM sites WHERE state <> \'ended\' AND domain_until <> \'\' AND domain_until <= :last ORDER BY domain_until, id', [ 'last' => Clock::after( $today, \Nino\Modules\CrmSites::DAYS ) ] );

			if( $rows === [] )
				return;

			$items = [];

			foreach( array_slice( $rows, 0, self::LIST_MAX ) as $row ) {

				$client = Clients::get( $appData, (int) $row['client_id'] );
				$items[] = [ 'id' => (int) $row['id'], 'host' => (string) $row['host'], 'client_id' => (int) $row['client_id'], 'client_title' => $client === null ? '' : Clients::title( $client ),
					'until' => (string) $row['domain_until'], 'left' => Clock::between( $today, (string) $row['domain_until'] ) ];
			}

			$args['needs'][] = [ 'kind' => 'domains', 'package' => \Nino\Modules\CrmSites::KEY, 'count' => count( $rows ), 'days' => \Nino\Modules\CrmSites::DAYS, 'items' => $items ];
		}
	}
}

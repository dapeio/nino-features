<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Db;

	/**
	 *	Overview		What the portal says on the overview of the CRM: the clients that are on and have no account, as needs of the kind account - one for each client, the first MOST of them by number - and how many there are
	 *							under packages.crm-portal. A client that has no account row is without one whether Members is on or not; where Members is off the rows are what the portal knows, and the line says the client has none of them.
	 *
	 *	@package						Dape/Nino
	 */
	class Overview {

		/**	The kind of the need	*/
		public const string KIND = 'account';

		/**	The most needs the portal names: the core carries 50 in all, and the other packages have their own	*/
		public const int MOST = 12;

		/**
		 *	'/crm/overview': the clients without an account
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$args				packages and needs
		 *
		 *	@return 	void
		 */
		public static function callbackOverview( array &$appData, array &$args ): void {

			$from = ' FROM clients c WHERE c.active = 1 AND NOT EXISTS ( SELECT 1 FROM client_accounts a WHERE a.client_id = c.id )';
			$args['packages'][\Nino\Modules\CrmPortal::KEY] = [ 'without' => (int) ( Db::row( $appData, 'SELECT COUNT(*) AS n'. $from )['n'] ?? 0 ) ];

			foreach( Db::rows( $appData, 'SELECT c.id, c.number, c.company, c.name, c.email'. $from. ' ORDER BY c.number LIMIT '. self::MOST ) as $row )
				$args['needs'][] = [ 'kind' => self::KIND, 'package' => \Nino\Modules\CrmPortal::KEY, 'client_id' => (int) $row['id'], 'client_title' => Clients::title( $row, (string) $row['number'] ), 'number' => (string) $row['number'] ];
		}
	}
}

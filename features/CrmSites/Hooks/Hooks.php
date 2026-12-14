<?php
declare(strict_types=1);

namespace Nino\Modules\CrmSites {

	use Nino\Modules\Crm\Clients;

	/**
	 *	Hooks		What the package adds to a client where the core asks for it, under packages.crm-sites: on the card ('/crm/client/view', Clients::VIEW) how many websites the client has, how many of them are live and the websites
	 *						with the fields a card shows - no note and no key, the part of a package is at most Clients::PART_BYTES -, and in the list of the clients ('/crm/clients/view', Clients::VIEWS) the two numbers for every client of
	 *						the list. The key of a website is not read here: the columns of the rows are Sites::COLUMNS.
	 *
	 *	@package						Dape/Nino
	 */
	class Hooks {

		/**	The fields of a website on the card	*/
		private const array CARD = [ 'id', 'host', 'state', 'golive', 'domain_until', 'key_set_at' ];

		/**
		 *	'/crm/client/view'
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$args				client and packages
		 *
		 *	@return 	void
		 */
		public static function callbackClientView( array &$appData, mixed &$args ): void {

			if( is_array( $args ) === false || is_array( $args['client'] ?? null ) === false || is_int( $args['client']['id'] ?? null ) === false )
				return;

			$sites = Sites::all( $appData, $args['client']['id'] );
			$part = [ 'count' => count( $sites ), 'live' => count( array_filter( $sites, static fn( array $site ): bool => $site['state'] === 'live' ) ), 'sites' => [], 'more' => false ];

			foreach( $sites as $site ) {

				$entry = array_intersect_key( $site, array_flip( self::CARD ) );

				// Where the websites are more than a part may hold the card lists those that fit and says it (more); the count is whole
				if( strlen( serialize( $part['sites'] ) ) + strlen( serialize( $entry ) ) > Clients::PART_BYTES - 1024 ) {
					$part['more'] = true;
					break;
				}

				$part['sites'][] = $entry;
			}

			$args['packages'][\Nino\Modules\CrmSites::KEY] = $part;
		}

		/**
		 *	'/crm/clients/view'
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$args				clients and packages
		 *
		 *	@return 	void
		 */
		public static function callbackClientsView( array &$appData, mixed &$args ): void {

			if( is_array( $args ) === false || is_array( $args['clients'] ?? null ) === false )
				return;

			$counts = Sites::counts( $appData );

			foreach( $args['clients'] as $client )
				if( is_array( $client ) === true && is_int( $client['id'] ?? null ) === true )
					$args['packages'][\Nino\Modules\CrmSites::KEY][$client['id']] = $counts[$client['id']] ?? [ 'count' => 0, 'live' => 0 ];
		}
	}
}

<?php
declare(strict_types=1);

namespace Nino\Modules\CrmSites {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Surface\Texts;

	/**
	 *	Erasure		What the package holds of a client that goes with its deletion and with the test phase: the websites. A website that is live holds the deletion of its client (callbackHolds(), the hook '/crm/client/holds'):
	 *						the client is not deleted while one is, and a website that is planned or ended goes with it. The step of the deletion (Erasure::add() of the core, key sites) counts the websites of the client and deletes
	 *						them in the transaction of the database step, in front of the client row, which the foreign key keeps in its place; the step of the test phase deletes every website, in front of the clients.
	 *
	 *						The rows run in the write transaction of the core, and they write only through the statement the core hands them. The holds are asked before that transaction, the rows inside it: a website that is made live
	 *						between the two is one the deletion of the client has to meet. The order is one of two: the website is live before the rows are read - then rows() finds it and ends the step with an exception, the whole transaction
	 *						goes back and nothing of the client is deleted - or it is made live after the client row is gone, and then the save finds no client and refuses (Api). A website that is deleted by hand in the meantime is
	 *						no live one: the count is read under the lock.
	 *
	 *	@package						Dape/Nino
	 */
	class Erasure {

		/**	The key of the step of the deletion and of the test phase: the name of its count	*/
		public const string KEY = 'sites';

		/**
		 *	How many websites the client has
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				id, number and email
		 *
		 *	@return 	int
		 */
		public static function count( array &$appData, array $client ): int {

			return (int) ( Db::row( $appData, 'SELECT COUNT(*) AS n FROM sites WHERE client_id = :client', [ 'client' => (int) $client['id'] ] )['n'] ?? 0 );
		}

		/**
		 *	The hook '/crm/client/holds': a client with a live website is held back. The count is how many of them are live, the sentence is the surface's. A database that cannot be read throws, and a listener that throws holds the client
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$asked				id, number, emails and holds, to which an entry is added
		 *
		 *	@return 	void
		 */
		public static function callbackHolds( array &$appData, array &$asked ): void {

			if( is_int( $asked['id'] ?? null ) === false || is_array( $asked['holds'] ?? null ) === false )
				return;

			$live = Sites::live( $appData, $asked['id'] );

			if( $live > 0 )
				$asked['holds'][] = [ 'key' => \Nino\Modules\CrmSites::KEY, 'label' => Texts::word( $appData, 'sites.hold-label' ), 'count' => $live, 'blocks' => true, 'why' => Texts::word( $appData, 'sites.hold-live' ) ];
		}

		/**
		 *	The websites of the client, inside the transaction of the database step: the client row goes after them
		 *
		 *	@param		array 		&$appData
		 *	@param		callable	$run					A statement of the transaction
		 *	@param		array 		$client				id, number and email
		 *
		 *	@return 	int												How many websites went
		 *
		 *	@throws		\RuntimeException					A website of the client is live: it holds the deletion
		 */
		public static function rows( array &$appData, callable $run, array $client ): int {

			if( Sites::live( $appData, (int) $client['id'] ) > 0 )
				throw new \RuntimeException( 'a website of the client is live' );

			return (int) $run( 'DELETE FROM sites WHERE client_id = :client', [ 'client' => (int) $client['id'] ] );
		}

		/**
		 *	The step of the test phase: every website goes
		 *
		 *	@param		array 		&$appData
		 *	@param		callable	$run					A statement of the transaction
		 *
		 *	@return 	int												How many websites went
		 */
		public static function rowsAll( array &$appData, callable $run ): int {

			return (int) $run( 'DELETE FROM sites' );
		}
	}
}

<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	/**
	 *	Erasure		What the package holds of a client that goes with its deletion and with the test phase: the ticks of the accounts, the assignments and the plan of the client, in the tables of the database of the CRM and nowhere
	 *							else. The step of the deletion of a client (Erasure::add() of the core, key exercises) counts the assignments (count) and deletes the rows in the transaction of the database step (rows): the ticks that name an assignment of
	 *							the client first, then the assignments, then the plan - the order the foreign keys want, and the one the key of the client restricts to, so that none can be left - and the client row goes after them. The step of the test
	 *							phase does the same for every client, in front of the clients (rowsAll). Nothing goes that belongs to no client: the library (the exercises are elements), the media and their links, the standard plans and the files stay, as the
	 *							articles do. Nothing is outside the database, so there is no gather and no leftover, and the package asks for no right of its own: its rows are the CRM's and the right of the CRM is the one that deletes a client.
	 *
	 *							An account that is deleted takes its ticks with it ('/members/removed', callbackRemoved()): the hook is told after the account is gone, and the ticks go in a transaction of their own - or in the savepoint of the one that is open, as where
	 *							the portal deletes the account for the owner - so that they go with it or not at all; the ticks of the other accounts of the client stay.
	 *
	 *							The answer of a step is the number of assignments that went. A plan with no assignment - its text and its view - goes too and is not counted.
	 *
	 *	@package						Dape/Nino
	 */
	class Erasure {

		/**	The key of the step of the deletion and of the test phase: the name of its count	*/
		public const string KEY = 'exercises';

		/**
		 *	How many exercises are assigned to the client
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				id, number and email
		 *
		 *	@return 	int
		 */
		public static function count( array &$appData, array $client ): int {

			return (int) ( \Nino\Modules\Crm\Db::row( $appData, 'SELECT COUNT(*) AS n FROM exercise_items WHERE client_id = :id', [ 'id' => (int) $client['id'] ] )['n'] ?? 0 );
		}

		/**
		 *	The rows of the client, inside the transaction of the database step: the client row goes after them
		 *
		 *	@param		array 		&$appData
		 *	@param		callable	$run					A statement of the transaction
		 *	@param		array 		$client				id, number and email
		 *
		 *	@return 	int												The assignments that went
		 */
		public static function rows( array &$appData, callable $run, array $client ): int {

			$mine = [ 'id' => (int) $client['id'] ];

			$run( 'DELETE FROM exercise_done WHERE item IN ( SELECT id FROM exercise_items WHERE client_id = :id )', $mine );
			$gone = $run( 'DELETE FROM exercise_items WHERE client_id = :id', $mine );
			$run( 'DELETE FROM exercise_plans WHERE client_id = :id', $mine );

			return $gone;
		}

		/**
		 *	'/members/removed': the ticks of an account that is gone. A database that cannot be written is a warning that names no person: the account is gone, and the ticks it left name nobody that belongs to a client (they are read through the accounts the
		 *	portal lists), so they are no state; the next deletion of the client takes them
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$account			id, email and group of the account
		 *
		 *	@return 	void
		 */
		public static function callbackRemoved( array &$appData, mixed &$account ): void {

			if( is_array( $account ) === false || is_string( $account['id'] ?? null ) === false || $account['id'] === '' )
				return;

			try {
				\Nino\Modules\Crm\Db::transaction( $appData, static function() use ( &$appData, $account ): void {
					\Nino\Modules\Crm\Db::exec( $appData, 'DELETE FROM exercise_done WHERE member_id = :member', [ 'member' => $account['id'] ] );
				} );
			}
			catch( \PDOException $e ) {
				trigger_error( 'CrmExercises: the ticks of an account that is gone could not be deleted', E_USER_WARNING );
			}
		}

		/**
		 *	The step of the test phase: the rows of every client, in front of the clients
		 *
		 *	@param		array 		&$appData
		 *	@param		callable	$run					A statement of the transaction
		 *
		 *	@return 	int												The assignments that went
		 */
		public static function rowsAll( array &$appData, callable $run ): int {

			$run( 'DELETE FROM exercise_done' );
			$gone = $run( 'DELETE FROM exercise_items' );
			$run( 'DELETE FROM exercise_plans' );

			return $gone;
		}
	}
}

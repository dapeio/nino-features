<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Db;

	/**
	 *	Erasure		What the package holds of a client that goes with its deletion and with the test phase: the rows of its tables and the accounts of Members of the client. The step of the deletion of a client (Erasure::add() of the core,
	 *								key portal) counts the accounts and the reports of problems (count), reads before the database step goes which accounts the client has and its group (gather: it reads and writes nothing, it runs in the transaction of
	 *								the database step), deletes the rows in that transaction (rows: the reports of the client, its message, the messages its accounts put away and the rows of its accounts; the client row goes after them, and the key
	 *								of each of these tables restricts, so that none can be left) and the accounts of Members after the commit (finish, again and again until none is left). The records of the client - the agreements to the privacy text, the
	 *								consents and their revocations - are the core's rows and go by the core's rule. What the step of the test phase does is the same for every client: the accounts that have a row of the portal or the group of a client that is there, and no other.
	 *
	 *								What is left after the database step and before finish() is the accounts of Members: the file of Members still holds them, with their links, their codes and the devices that stay signed in, and a session that is
	 *								signed in as one of them goes on to read as signed in until the account is gone - so the accounts go in finish() and not later, and a deletion that cannot finish (Members off, a write that failed) is not done: the
	 *								journal stays and the next press asks again. The rule: every account of Members in the group of a client belongs to the client - the group is made for it, and the portal puts every account it links or invites into it -, so finish() deletes the accounts of the group of the client and of no other group, only where no client holds the group, and reads Members once more: a group of which an account is left
	 *								is not done. Members::accountsRead() tells a file that cannot be read from a file with no account, and the step asks it after the accounts go: a file that cannot be read is not done, whatever the rows say of the group - an account of the group with no row is in that file - and a file that can be read with no account of the group in it is done, also where an earlier press took the last accounts of the site away and ended before the journal did. Nothing here takes "I cannot read them" for "there are none": where the client has rows and Members is off, a hold (the hook /crm/client/holds, Accounts::callbackHolds()) keeps it from being deleted with a
	 *								sentence that says why, and the gather of the test phase throws, so that the run ends before a client is deleted.
	 *
	 *								Where the package is off or gone its rows are there: the core keeps the deletion and the test phase from going on (crm_package_off), and says so.
	 *
	 *	@package						Dape/Nino
	 */
	class Erasure {

		/**	The key of the step of the deletion and of the test phase: the name of its count	*/
		public const string KEY = 'portal';

		/**	The shape of the id of an account of Members: twelve hexadecimal characters	*/
		private const string MEMBER = '/^[0-9a-f]{12}$/D';

		/**
		 *	How many accounts and reports of problems the client has: the count of the preview
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				id, number and email
		 *
		 *	@return 	int
		 */
		public static function count( array &$appData, array $client ): int {

			return (int) ( Db::row( $appData, 'SELECT ( SELECT COUNT(*) FROM client_accounts WHERE client_id = :a ) + ( SELECT COUNT(*) FROM portal_problems WHERE client_id = :p ) AS n', [ 'a' => (int) $client['id'], 'p' => (int) $client['id'] ] )['n'] ?? 0 );
		}

		/**
		 *	What the step needs to find the accounts when the rows are gone: the group and the ids of the accounts, asked before the database step and kept in the journal
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				id, number and email
		 *
		 *	@return 	array											group and members
		 */
		public static function gather( array &$appData, array $client ): array {

			return [ 'group' => Clients::group( (string) $client['number'] ), 'members' => array_map( 'strval', array_column( Db::rows( $appData, 'SELECT member_id FROM client_accounts WHERE client_id = :id ORDER BY rowid', [ 'id' => (int) $client['id'] ] ), 'member_id' ) ) ];
		}

		/**
		 *	The rows of the client, inside the transaction of the database step: the client row goes after them
		 *
		 *	@param		array 		&$appData
		 *	@param		callable	$run					A statement of the transaction
		 *	@param		array 		$client				id, number and email
		 *
		 *	@return 	int												How many rows of accounts and reports went
		 */
		public static function rows( array &$appData, callable $run, array $client ): int {

			$id = (int) $client['id'];
			$members = array_map( 'strval', array_column( Db::rows( $appData, 'SELECT member_id FROM client_accounts WHERE client_id = :id', [ 'id' => $id ] ), 'member_id' ) );

			Message::erase( $run, $members );
			$gone = $run( 'DELETE FROM portal_problems WHERE client_id = :id', [ 'id' => $id ] );
			$run( 'DELETE FROM portal_messages WHERE client_id = :id', [ 'id' => $id ] );

			return $gone + $run( 'DELETE FROM client_accounts WHERE client_id = :id', [ 'id' => $id ] );
		}

		/**
		 *	Delete the accounts of Members of the client after the commit, where no client holds the group now. Done only where Members could be read and, read once more, no account of the group is left; a step that cannot read, cannot delete or
		 *	finds one left answers false and is asked again
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$gathered			group and members
		 *	@param		array 		&$done				The counts so far: portal is raised by the accounts that went now
		 *
		 *	@return 	bool
		 */
		public static function finish( array &$appData, array $gathered, array &$done ): bool {

			$group = is_string( $gathered['group'] ?? null ) === true ? $gathered['group'] : '';
			$members = $gathered['members'] ?? null;

			if( preg_match( Clients::GROUP, $group ) !== 1 || is_array( $members ) === false || array_filter( $members, static fn( mixed $id ): bool => is_string( $id ) === false || preg_match( self::MEMBER, $id ) !== 1 ) !== [] )
				return false;

			// A client that holds the group now - the journal of a deletion that a restore of an older state of the database left - is no business of this step: what is its own is not deleted
			if( Clients::ofGroup( $appData, $group ) !== null )
				return true;

			if( \Nino\Modules\Crm::featureOn( $appData, 'members' ) === false )
				return $members === [];

			$gone = \Nino\Modules\Members::removeGroups( $appData, static fn( string $each ): bool => $each === $group );

			if( is_string( $gone ) === true )
				return false;

			$done[self::KEY] = (int) ( $done[self::KEY] ?? 0 ) + count( $gone );
			$left = \Nino\Modules\Members::accountsRead( $appData );

			// "I cannot read them" is no "there are none": where the file of the accounts cannot be read the step is not done, whatever the rows said of the group - an account of the group with no row (what a process that ended in the middle of an
			// invitation or of a link leaves) is in that file, and the file is where the group is told. Nothing is taken away from a file that cannot be read: removeGroups() writes only what it finds
			if( $left === null )
				return false;

			foreach( $left as $account )
				if( $account['group'] === $group )
					return false;

			return true;
		}

		/**
		 *	The rows of the portal of every client: the step of the test phase, in front of the clients; the answer counts them
		 *
		 *	@param		array 		&$appData
		 *	@param		callable	$run					A statement of the transaction
		 *
		 *	@return 	int												How many rows of accounts and reports went
		 */
		public static function rowsAll( array &$appData, callable $run ): int {

			$gone = $run( 'DELETE FROM portal_problems' ) + $run( 'DELETE FROM client_accounts' );
			$run( 'DELETE FROM portal_messages' );
			$run( 'DELETE FROM portal_dismissals' );

			return $gone;
		}

		/**
		 *	What the test phase has to find, read before a client or a row goes, inside the transaction of the run: the accounts of Members that belong to a client - an account with a row of the portal, and an account in the
		 *	group of a client that is there now. A group that only has the shape of the number of a client (k-2024, a page of Members) is no group of a client and its accounts are not read, whether a client of that number
		 *	was there or not: the test phase never takes an account of the website by the look of its group. Where there are rows and Members cannot be read - it is off, or the file gives no account at all - this throws
		 *	and the run ends before anything is deleted: "I cannot read them" is never "there are none"
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											A list of [ id, group ]
		 *
		 *	@throws		\RuntimeException					Members is off while the portal holds accounts, or the file of Members cannot be read
		 */
		public static function gatherAll( array &$appData ): array {

			$linked = array_map( 'strval', array_column( Db::rows( $appData, 'SELECT member_id FROM client_accounts' ), 'member_id' ) );

			if( \Nino\Modules\Crm::featureOn( $appData, 'members' ) === false ) {

				if( $linked !== [] )
					throw new \RuntimeException( 'the accounts cannot be read' );

				return [];
			}

			$accounts = \Nino\Modules\Members::accountsRead( $appData );

			// A file that cannot be read is no file with no account, whether the rows name accounts or not: an account in the group of a client has no row where a process ended in the middle of its making
			if( $accounts === null )
				throw new \RuntimeException( 'the accounts cannot be read' );

			$groups = [];

			foreach( Db::rows( $appData, 'SELECT number FROM clients' ) as $row )
				if( Clients::group( (string) $row['number'] ) !== '' )
					$groups[Clients::group( (string) $row['number'] )] = true;

			$found = [];

			foreach( $accounts as $account )
				if( in_array( (string) $account['id'], $linked, true ) === true || isset( $groups[(string) $account['group']] ) === true )
					$found[] = [ (string) $account['id'], (string) $account['group'] ];

			return $found;
		}

		/**
		 *	The test phase: delete the accounts the gather read, where their group belongs to no client now and they are still in it. Done only where Members could be read and none of them is left; one that is gone already is no failure
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$done				The counts so far: portal is raised by the accounts that went now
		 *	@param		array 		$gathered			A list of [ id, group ]
		 *
		 *	@return 	bool
		 */
		public static function leftover( array &$appData, array &$done, array $gathered ): bool {

			foreach( $gathered as $pair )
				if( is_array( $pair ) === false || is_string( $pair[0] ?? null ) === false || preg_match( self::MEMBER, $pair[0] ) !== 1 || is_string( $pair[1] ?? null ) === false )
					return false;

			if( $gathered === [] )
				return true;

			if( \Nino\Modules\Crm::featureOn( $appData, 'members' ) === false )
				return false;

			$deleted = 0;

			foreach( $gathered as [ $id, $group ] ) {

				// What belongs to somebody again - a number that is given anew - or never belonged to a client is not touched
				if( preg_match( Clients::GROUP, $group ) !== 1 || Clients::ofGroup( $appData, $group ) !== null )
					continue;

				$account = \Nino\Modules\Members::account( $appData, $id );

				// An account that is gone already is done; one that has another group by now is not the one that was read
				if( $account === null || $account['group'] !== $group )
					continue;

				if( \Nino\Modules\Members::remove( $appData, $id ) !== 'ok' )
					return false;

				$deleted++;
			}

			$done[self::KEY] = (int) ( $done[self::KEY] ?? 0 ) + $deleted;

			return true;
		}
	}
}

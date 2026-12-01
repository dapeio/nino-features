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
	 *								sentence that says why, and the gather of the test phase throws, so that the run ends before a client is deleted. A step that is asked with Members off is done only where nothing of Members can be open: the journal names no account and does not say that the file could not be read (unread), and no press kept ids in a row accounts.<group> - otherwise the journal and the row stay, and a press with Members on ends it. The test phase cannot begin while the deletion of a client is open (the core refuses it), so the row of a deletion that is not done is never in its way.
	 *
	 *								The mails that wait in the outbox of the kernel hold what the client did, and the notices of Members go to the old addresses of its accounts: both go with the client. What stops them from being queued is the client row (the portal
	 *								makes no mail for a client that is not there, see Mail::keepIn()) and the removal of the accounts; then finish() takes them out - \Nino\Mail::withdraw() for each key of the rows mail.<group>.<key> of portal_state, which every mail of the portal
	 *								writes before it is queued, and Members::withdrawNotices() for each account that Members does not have any more after the step - the accounts of the journal, which gather() read before the rows went: the accounts with a row of the portal and the accounts that Members held in the group without one, so that a press that is cut off after removeGroups() is followed by one that asks for the same accounts and their notices (an account that lives on - one that was moved into another group - keeps its notice). Where the file of Members could not be read for gather() the journal says so (unread), and the press reads the group itself before removeGroups() and keeps the ids it read in a row of portal_state (accounts.<group>), which every later press reads as well and which goes with the last of the notices - and deletes the rows of
	 *								the keys last. A mail that is not out of the outbox is no mail that is gone: where the outbox cannot be written or read, or a deliverer holds a mail, \Nino\Mail::state() says waiting or unreadable and the step is not done - the journal
	 *								stays and the next press asks; a mail that a deliverer holds has that attempt as its last (the outbox sets its expiry to that second) and goes out or is let go with it, so that the step is done from the press after the deliverer is
	 *								through. The test phase does the same for the rows of every group: leftover() withdraws them after the clients are gone.
	 *
	 *								What the deletion cannot take back, and says so: (a) the outbox is no part of a backup and the rows are - after an older backup is written back, the deletion of a client does not know the mails that were queued after that backup;
	 *								(b) where the outbox cannot be written at the press, the step is not done, and a run of the outbox before the next press delivers the mails of the client, which the kernel does for any mail that waits; (c) a mail whose transport has been
	 *								asked goes out whatever is written; (d) the codes that Members mails to an address wait under keys of the session that asked, are good for the minutes of the setting and name nobody; (e) a notice of Members that was queued when the
	 *								account had changed its address more often, while its notices waited in the outbox (up to the two days the outbox tries a mail) or went out in the last ten minutes, than Members has places for (Members::NOTICE_SLOTS) has no key; (f) a process
	 *								that ends between the queue() of a mail of the portal and its look at the client, while a deletion of that client is finished in that time, leaves that mail (see Mail); (g) a mail to the owner of a step that only looks, whose
	 *								row the database refused to write or whose transaction ended in a failure after the step (a reader of the file that refuses the COMMIT, a foreign key, a transaction that the database took back itself) and whose row could not be written afterwards either, waits with no row, and the deletion does not find it (see Mail).
	 *
	 *								Where the package is off or gone its rows are there: the core keeps the deletion and the test phase from going on (crm_package_off), and says so.
	 *
	 *	@package						Dape/Nino
	 */
	class Erasure {

		/**	The key of the step of the deletion and of the test phase: the name of its count	*/
		public const string KEY = 'portal';

		/**	The beginning of the name of a row of portal_state that keeps the ids of the accounts that finish() read in the group of a client before it took them out: accounts.<group>, a list in json	*/
		private const string LISTED = 'accounts.';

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
		 *	What the step needs to find the accounts when the rows are gone: the group and the ids of the accounts, asked before the database step and kept in the journal. They are the accounts that have a row of the portal and the accounts that Members
		 *	holds in the group of the client - an account the owner moved into the group has no row -, so that a press that is cut off after it took accounts out of Members is followed by one that asks for the same accounts and their notices. It reads
		 *	and writes nothing. Where Members is on and its file cannot be read, the journal says so (unread): finish() then reads the group before it removes anything and keeps what it read in a row of the portal, for every press after it -
		 *	"I cannot read them" is never "there are none" and never a reason to forget an account
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				id, number and email
		 *
		 *	@return 	array											group, members and unread (1 where the file of Members could not be read, 0 otherwise)
		 */
		public static function gather( array &$appData, array $client ): array {

			$group = Clients::group( (string) $client['number'] );
			$members = array_map( 'strval', array_column( Db::rows( $appData, 'SELECT member_id FROM client_accounts WHERE client_id = :id ORDER BY rowid', [ 'id' => (int) $client['id'] ] ), 'member_id' ) );

			$unread = 0;

			if( $group !== '' && \Nino\Modules\Crm::featureOn( $appData, 'members' ) === true ) {

				$accounts = \Nino\Modules\Members::accountsRead( $appData );

				if( $accounts === null )
					$unread = 1;
				else
					foreach( $accounts as $account )
						if( (string) $account['group'] === $group && in_array( (string) $account['id'], $members, true ) === false )
							$members[] = (string) $account['id'];
			}

			return [ 'group' => $group, 'members' => $members, 'unread' => $unread ];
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
		 *	Delete the accounts of Members of the client after the commit, where no client holds the group now. With Members off the step is done only where the journal names no account, does not say unread and no press kept ids of the group (accounts.<group>). Done only where Members could be read and, read once more, no account of the group is left; a step that cannot read, cannot delete or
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
			if( Clients::ofGroup( $appData, $group ) !== null ) {
				Db::exec( $appData, 'DELETE FROM portal_state WHERE name = :name', [ 'name' => self::LISTED. $group ] );

				return true;
			}

			// Members is off: nothing of it can be asked, so the step is done only where nothing of Members can be open - the journal does not say that its file could not be read (unread), no press kept the ids of accounts it read (a row accounts.<group>,
			// which cannot be read is not done) and the journal names no account. Otherwise the journal and the row stay, and a press with Members on ends the step
			if( \Nino\Modules\Crm::featureOn( $appData, 'members' ) === false )
				return $members === [] && (int) ( $gathered['unread'] ?? 0 ) !== 1 && self::listed( $appData, $group ) === [] && self::mails( $appData, $group, [] );

			// The file of Members could not be read when the journal was made, so the journal may not name every account of the group: the group is read here, before any account goes, and the ids of what it holds are kept in a row of the portal
			// before removeGroups() - the journal is the core's and a step cannot write to it. A press that is cut off after the accounts went finds them in that row and asks for their notices, as one that finds them in the journal does; the notices
			// are taken out after removeGroups() and only of the accounts that Members does not have then, as for every other group: an account that was moved into another group in the meantime keeps its notice. A file that cannot be read is not done
			$listed = [];

			if( (int) ( $gathered['unread'] ?? 0 ) === 1 ) {

				$before = \Nino\Modules\Members::accountsRead( $appData );
				$kept = self::listed( $appData, $group );

				if( $before === null || $kept === null )
					return false;

				$listed = $kept;

				foreach( $before as $account )
					if( (string) $account['group'] === $group && preg_match( self::MEMBER, (string) $account['id'] ) === 1 && in_array( (string) $account['id'], $listed, true ) === false )
						$listed[] = (string) $account['id'];

				if( $listed !== $kept )
					self::remember( $appData, $group, $listed );
			}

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

			// The accounts are gone and the client row is gone: nothing queues a mail for them. The mails of the portal and the notices of the accounts - the ones that were gathered and the ones this press took out of Members - are taken out, and the
			// rows that name them go last. An account that Members still has - one that was moved into another group, or into the group of another client, and that removeGroups() leaves - keeps its notice: it is read from the file after the removal, and a file
			// that could not be read has ended the step above
			$alive = array_column( $left, 'id' );

			if( self::mails( $appData, $group, array_values( array_filter( array_unique( array_merge( $members, $listed, $gone ) ), static fn( string $id ): bool => in_array( $id, $alive, true ) === false ) ) ) === false )
				return false;

			if( $listed !== [] )
				Db::exec( $appData, 'DELETE FROM portal_state WHERE name = :name', [ 'name' => self::LISTED. $group ] );

			return true;
		}

		/**
		 *	The ids of the accounts of a group that a press of finish() read from Members before it took them out, as an earlier press kept them
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$group
		 *
		 *	@return 	array|null								The ids; none where no press kept any; null where the row cannot be read - no answer, and never "there are none"
		 */
		private static function listed( array &$appData, string $group ): ?array {

			$row = Db::row( $appData, 'SELECT value FROM portal_state WHERE name = :name', [ 'name' => self::LISTED. $group ] );

			if( $row === null )
				return [];

			$ids = json_decode( (string) $row['value'], true );

			if( is_array( $ids ) === false || array_is_list( $ids ) === false || array_filter( $ids, static fn( mixed $id ): bool => is_string( $id ) === false || preg_match( self::MEMBER, $id ) !== 1 ) !== [] )
				return null;

			return $ids;
		}

		/**
		 *	Keep the ids of the accounts of a group that finish() has read: the row is the one place that a press that is cut off leaves them
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$group
		 *	@param		array 		$ids
		 *
		 *	@return 	void
		 */
		private static function remember( array &$appData, string $group, array $ids ): void {

			Db::exec( $appData, 'INSERT INTO portal_state ( name, value ) VALUES ( :name, :value ) ON CONFLICT( name ) DO UPDATE SET value = excluded.value', [ 'name' => self::LISTED. $group, 'value' => (string) json_encode( array_values( $ids ) ) ] );
		}

		/**
		 *	Take the mails of a client out of the outbox: the keys of its rows, then the notices of its accounts, and delete the rows of the keys once nothing waits - a row goes only with the mail it names. One that is not out
		 *	of the outbox (a deliverer holds it, the outbox cannot be written or read) leaves the step undone with its row, and the next press asks. Where no group is named - the test phase - the rows of every group
		 *	that no client holds are taken, and the rows of a group that a client holds are left: they are the mails of that client
		 *
		 *	@param		array 		&$appData
		 *	@param		string|null	$group				The group of the client that went; null for the test phase
		 *	@param		array 		$accounts			The ids of the accounts of Members that went with it
		 *
		 *	@return 	bool											Whether nothing of the client waits in the outbox any more
		 */
		private static function mails( array &$appData, ?string $group, array $accounts ): bool {

			$rows = Mail::kept( $appData, $group );

			if( $group === null )
				$rows = array_filter( $rows, static function( array $row ) use ( &$appData ): bool {

					return preg_match( Clients::GROUP, $row[0] ) === 1 && Clients::ofGroup( $appData, $row[0] ) === null;
				} );

			$done = Mail::withdraw( $appData, array_column( $rows, 1 ) );

			foreach( $accounts as $id )
				if( \Nino\Modules\Members::withdrawNotices( $appData, (string) $id ) === false )
					$done = false;

			if( $done === false )
				return false;

			Mail::forget( $appData, array_keys( $rows ) );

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
		 *	The test phase: delete the accounts the gather read, where no client holds their group and they are still in it, and take the mails of the clients out of the outbox. Done only where Members could be read and none of the accounts is left, and
		 *	nothing of the clients waits in the outbox (see mails()); one that is gone already is no failure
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

			$deleted = 0;
			$ours = [];

			if( $gathered !== [] ) {

				if( \Nino\Modules\Crm::featureOn( $appData, 'members' ) === false )
					return false;

				foreach( $gathered as [ $id, $group ] ) {

					// What a number that is given anew has made somebody's, or never belonged to a client, is not touched
					if( preg_match( Clients::GROUP, $group ) !== 1 || Clients::ofGroup( $appData, $group ) !== null )
						continue;

					$account = \Nino\Modules\Members::account( $appData, $id );

					// An account that is gone is done; one that has another group by the time of this step is not the one that was read
					if( $account !== null && $account['group'] !== $group )
						continue;

					if( $account !== null ) {

						if( \Nino\Modules\Members::remove( $appData, $id ) !== 'ok' )
							return false;

						$deleted++;
					}

					$ours[] = $id;
				}

				$done[self::KEY] = (int) ( $done[self::KEY] ?? 0 ) + $deleted;
			}

			return self::mails( $appData, null, $ours );
		}
	}
}

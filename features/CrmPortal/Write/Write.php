<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	use Nino\Modules\Crm\Db;

	/**
	 *	Nino features
	 *	Write.php			One write transaction of the portal, Db::transaction() of the core: the row with the foreign key first, whatever else belongs to it - the line of the logbook (which joins the transaction, in a savepoint, and checks its client in it),
	 *								the account in Members - inside, and everything or nothing. The transaction is BEGIN IMMEDIATE of the core's connection: a deletion of a client that is running waits for it or is waited for, so the two
	 *								are one after the other and the answer of each is the one of its order. What the core adds to Db::transaction() here is the refusal that is no throw - a step that answers false is taken back whole and is the
	 *								answer - and the undo of what the step did outside the database where the COMMIT itself fails.
	 *
	 *								No mail is sent inside it, but mails are put in the outbox: the code that Members mails to a new sign-in address (askChange()) and, where a code is taken (confirmChange()), the mails that '/members/changed' makes - to the
	 *								owner and to the old address - are made while the transaction is open, and the outbox delivers them after the answer. What the steps of the sign-in address and of the devices do is done in Members and written
	 *								nowhere in the database: their transaction only looks, and a COMMIT that it is refused for the lock of a reader ($writes false) leaves their answer standing - Members has done it, the mails are out, and the answer
	 *								says so. Where a step writes in the database as well and the COMMIT is refused, the database has kept nothing and the answer says that - and what the step did in Members is taken back where it can be (the move of an account
	 *								into a group, the account that an invitation made) and is left where it cannot (a row that names nobody is the portal's own way of saying that an account is gone).
	 *
	 *								The writes for the account of a client (inAccount(), asAccount()) begin with the look at the row of this account at this client, in the transaction: a client that is deleted is a client that is not there - the row went with it -
	 *								and what was begun for it writes nothing. The id of a client is given once (Clients::add() takes it from the sequences), so a client that is made after the deletion is never the one this request began for.
	 *
	 *								The cost: while the transaction is open every other writer of the CRM waits for it, up to the time the connection waits for a lock (five seconds, Db::BUSY). What the one that waited answers is the answer of a busy
	 *								database and never "there is none": a deletion of a client 503 crm_busy with Retry-After, an action of the owner of the portal (Accounts\Api) the same, a form of the portal (asAccount()) 503 with Retry-After and the
	 *								words that the portal is busy and the post is to be sent once more (the word form/busy of the project, in the language of the request) - nothing is written, and the form keeps nothing of what was typed, as it keeps nothing of a refused post. The steps that make or move an account of
	 *								Members run in it, so a lock of the file of Members that somebody holds for long holds the whole CRM's writers; the locks are taken in the one order - the database first, then the file of Members - and no code of
	 *								the package or of Members takes them the other way round, so the two do not wait for each other.
	 *
	 *	@package						Dape/Nino
	 */
	class Write {

		/**
		 *	Run a step in a write transaction
		 *
		 *	@param		array 		&$appData
		 *	@param		callable	$step					( \PDO $pdo ): mixed - the step; false rolls the transaction back and is the answer, anything else commits. A throwable rolls it back and goes on
		 *	@param		callable	$undo					( mixed $answer ): void - called where the COMMIT itself failed, with what the step answered, to take back what the step did outside the database (an account of Members that it made); null for none
		 *	@param		bool			$writes				False for a step that writes nothing in the database - it only looks - and does its work in Members: a COMMIT that is refused for the lock of a reader (the connection waits for the readers of the file, Db::BUSY) is then no failure of the step and
		 *																						its answer stands, since what it did in Members is done and the transaction of the database has nothing to keep
		 *
		 *	@return 	mixed											What the step answered
		 *
		 *	@throws		\Throwable								What the step threw, or the failure of the COMMIT, after the rollback
		 */
		public static function run( array &$appData, callable $step, ?callable $undo = null, bool $writes = true ): mixed {

			$refused = new \RuntimeException( 'the step refused' );
			$answer = null;
			$stepped = false;

			try {
				return Db::transaction( $appData, static function( \PDO $pdo ) use ( $step, $refused, &$answer, &$stepped ): mixed {

					$answer = $step( $pdo );
					$stepped = true;

					// The way out of Db::transaction() that takes everything back: a throw. It is this one's own, and nobody else's
					if( $answer === false )
						throw $refused;

					return $answer;
				} );
			}
			catch( \Throwable $e ) {

				if( $e === $refused )
					return false;

				// A step that wrote nothing in the database does not lose its answer to the end of its transaction
				if( $stepped === true && $writes === false && self::busy( $e ) === true )
					return $answer;

				// The step answered and the COMMIT is what failed: what the step did outside the database goes back
				if( $stepped === true && $undo !== null )
					$undo( $answer );

				throw $e;
			}
		}

		/**
		 *	Whether a failure of the database is the lock of another process that was not let go within the time the connection waits (SQLite: busy or locked) - and nothing else: a refusal of a key, a full disk or a damaged file is
		 *	another thing. A busy database is never "there is no such thing": it is answered as busy
		 *
		 *	@param		\Throwable		$e
		 *
		 *	@return 	bool
		 */
		public static function busy( \Throwable $e ): bool {

			return $e instanceof \PDOException && in_array( (int) ( is_array( $e->errorInfo ) === true ? ( $e->errorInfo[1] ?? 0 ) : 0 ), [ 5, 6 ], true ) === true;
		}

		/**
		 *	Run a step in a write transaction for the account of a client: the first thing of the transaction is the look at the row of this account at this client. A lock that is not let go in time is the \PDOException the caller answers
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$clientId
		 *	@param		string		$memberId			The id of the account of Members
		 *	@param		callable	$step					( \PDO $pdo ): mixed, as run() takes it
		 *	@param		callable	$undo					As run() takes it
		 *	@param		bool			$writes				As run() takes it
		 *
		 *	@return 	mixed											What the step answered, false where it refused; null where the account is not the account of this client - nothing was written
		 *
		 *	@throws		\PDOException							The lock was not got in time, or the database refused
		 */
		public static function inAccount( array &$appData, int $clientId, string $memberId, callable $step, ?callable $undo = null, bool $writes = true ): mixed {

			$held = true;

			$answer = self::run( $appData, static function( \PDO $pdo ) use ( $clientId, $memberId, $step, &$held ): mixed {

				if( Accounts::holds( $pdo, $clientId, $memberId ) === false ) {
					$held = false;

					return false;
				}

				return $step( $pdo );
			}, $undo, $writes );

			return $held === false ? null : $answer;
		}

		/**
		 *	The write of a form of the portal for the account of a client, with the answer of the two things that can stop it said here and nowhere else: where the account is not the account of this client the answer is the 404 of a client that
		 *	is not there, and where the database is held by another process longer than the connection waits it is the 503 with Retry-After - the one true answer for a form, which asks for another try. Nothing is written for either: the lock is
		 *	not got before the step begins, so nothing of the step is done, in Members as well - and a step that only looks and does its work in Members ($writes false) is answered with its own answer where the end of its transaction is refused
		 *	for the lock of a reader. Another failure of the database goes on to the caller
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		int				$clientId
		 *	@param		string		$memberId			The id of the account of Members
		 *	@param		callable	$step					( \PDO $pdo ): mixed, as run() takes it
		 *	@param		callable	$undo					As run() takes it
		 *	@param		bool			$writes				As run() takes it
		 *
		 *	@return 	mixed											What the step answered, false where it refused; null where the request is answered already - 404 or 503 - and the caller ends
		 */
		public static function asAccount( array &$appData, array &$request, int $clientId, string $memberId, callable $step, ?callable $undo = null, bool $writes = true ): mixed {

			try {
				$answer = self::inAccount( $appData, $clientId, $memberId, $step, $undo, $writes );
			}
			catch( \PDOException $e ) {

				if( self::busy( $e ) === false )
					throw $e;

				Gate::busy( $appData, $request );

				return null;
			}

			if( $answer === null )
				Gate::notFound( $request );

			return $answer;
		}
	}
}

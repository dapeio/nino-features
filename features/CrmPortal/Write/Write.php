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
	 *								No mail is sent inside it. What Members queues in it - the code that it mails to a new sign-in address (askChange()) and, where a code is taken (confirmChange()), the notice to the old address - waits in the outbox of the
	 *								kernel and is delivered after the answer. The mail to the owner that '/members/changed' makes is made while the transaction is open, with the row of its key written in it, and is not queued until the COMMIT went through
	 *								(Mail::flush(), run here): a transaction that goes back - the step refused, a throw, a COMMIT that the database refuses where the step writes ($writes true) - takes the row and the mail with it (Mail::discard()).
	 *								What the steps of the sign-in address and of the devices do is done in Members and written nowhere in the database: their transaction only looks ($writes false), and whatever ends it after the step - the COMMIT that a reader of the file
	 *								refuses, a COMMIT that a deferred foreign key refuses, a transaction that the database takes back itself (a full disk, an error of the file: RAISE( ROLLBACK ) in SQLite) - leaves their answer standing: Members has done it, the mails are out, and the answer says so. The removal of an account (Accounts::removeAccount()) is such a step although the hook of Members takes its rows away in the transaction: where the transaction ends in a failure the account is gone and its rows (client_accounts, portal_dismissals) stay, rows of an account that is gone, and the answer is true. The mail to the owner
	 *								that such a step made goes on as well: the row of its key went back with the transaction, or the database refused to write it (any refusal, not only a lock), and the row is written
	 *								in a transaction of its own, once (Mail::catchUp()); where that is refused as well the mail is queued with no row and one warning says so, a mail that the deletion of its client does not find. In a step that writes ($writes true) a row that the database refuses is the failure of the step, which goes back whole. Where a step writes in the database
	 *								as well and the COMMIT is refused, the database has kept nothing and the answer says that - and what the step did in Members is taken back where it can be (the move of an account into a group, the account that an
	 *								invitation made) and is left where it cannot (a row that names nobody is the portal's own way of saying that an account is gone).
	 *
	 *								No code of the package runs one transaction of run() inside another. Where one did, the inner transaction is a savepoint of the outer one: an inner step that goes back takes its rows back with the savepoint, but the mails it made
	 *								stay among the ones that wait for the COMMIT of the outer transaction (Mail::discard() acts where no transaction is open) and are queued with it, with no row - a mail that the deletion of its client does not find. An inner step that only looks and whose transaction the database ends itself keeps its answer, and the outer step that writes goes on with no transaction open: what it writes after that is written one statement at a time and nothing takes it back.
	 *
	 *								The writes for the account of a client (inAccount(), asAccount()) begin with the look at the row of this account at this client, in the transaction: a client that is deleted is a client that is not there - the row went with it -
	 *								and what was begun for it writes nothing. The id of a client is given once (Clients::add() takes it from the sequences), so a client that is made after the deletion is never the one this request began for.
	 *
	 *								The cost: while the transaction is open every other writer of the CRM waits for it, up to the time the connection waits for a lock (five seconds, Db::BUSY). What the one that waited answers is the answer of a busy
	 *								database and never "there is none": a deletion of a client 503 crm_busy with Retry-After, an action of the owner of the portal (Accounts\Api) 503 crm_busy_unsure with Retry-After where it writes, a form of the portal (asAccount()) 503 with Retry-After and the
	 *								words that the portal is busy and the post is to be sent once more (the word form/busy of the project, in the language of the request) - nothing is written, and the form keeps nothing of what was typed, as it keeps nothing of a refused post. A lock that comes after the COMMIT of the step stops what the route reads next, and the route answers as for a form that was saved (KEPT, CrmPortal::init()). The steps that make or move an account of
	 *								Members run in it, so a lock of the file of Members that somebody holds for long holds the whole CRM's writers; the locks are taken in the one order - the database first, then the file of Members - and no code of
	 *								the package or of Members takes them the other way round, so the two do not wait for each other.
	 *
	 *	@package						Dape/Nino
	 */
	class Write {

		/**	The key in the app data of how many transactions of run() are open: Mail makes its mail wait for the COMMIT while it is above nought	*/
		public const string OPEN = './crm-portal/write/open';

		/**	The key in the app data of whether the transaction of run() that is open at the moment is one of a step that only looks ($writes false): a mail that is made in it does not lose its answer to a row that cannot be written	*/
		public const string LOOKS = './crm-portal/write/looks';

		/**	The key in the app data of whether a transaction of run() has kept its step in this request - the COMMIT went through, or the step is one that only looks and its answer stands -: a lock that stops a read after that finds the form kept, and the answer of the route is the one of a form that was saved (CrmPortal::init()). It is cleared before each form is run and set by run() once no transaction of it is open	*/
		public const string KEPT = './crm-portal/write/kept';

		/**
		 *	Run a step in a write transaction
		 *
		 *	@param		array 		&$appData
		 *	@param		callable	$step					( \PDO $pdo ): mixed - the step; false rolls the transaction back and is the answer, anything else commits. A throwable rolls it back and goes on
		 *	@param		callable	$undo					( mixed $answer ): void - called where the COMMIT itself failed, with what the step answered, to take back what the step did outside the database (an account of Members that it made); null for none
		 *	@param		bool			$writes				False for a step that writes nothing in the database - it only looks - and does its work in Members: whatever ends its transaction after the step - a COMMIT that is refused for the lock of a reader (the connection waits for the readers of the file, Db::BUSY),
		 *																						for a foreign key, a transaction that the database takes back itself - is then no failure of the step and its answer stands, since what it did in Members is done and the transaction of the database has nothing to keep; the mails the step made go on,
		 *																						and the rows of their keys are written in a transaction of their own (Mail::catchUp())
		 *
		 *	@return 	mixed											What the step answered
		 *
		 *	@throws		\Throwable								What the step threw, or the failure of the COMMIT, after the rollback
		 */
		public static function run( array &$appData, callable $step, ?callable $undo = null, bool $writes = true ): mixed {

			$appData[self::OPEN] = (int) ( $appData[self::OPEN] ?? 0 ) + 1;
			$looked = $appData[self::LOOKS] ?? false;
			$appData[self::LOOKS] = $writes === false;
			$committed = false;
			$stood = false;

			try {
				$answer = self::attempt( $appData, $step, $undo, $writes, $committed, $stood );
			}
			finally {
				$appData[self::OPEN] = (int) $appData[self::OPEN] - 1;
				$appData[self::LOOKS] = $looked;

				// A transaction that did not commit takes the mails that waited for it with it - but not one whose answer stands (attempt()): what it did in Members is done, and its mails go on
				if( $committed === false && $stood === false )
					Mail::discard( $appData );
			}

			// What the request reads from here on - the mails that wait, the account, the next step of the gate - finds the step kept, and a lock that stops one of those reads is answered as that: the route asks for this
			if( ( $committed === true || $stood === true ) && (int) $appData[self::OPEN] === 0 ) {
				$appData[self::KEPT] = true;

				// For the suites: a closure in the app data is told the place before the reads that follow the COMMIT, and a process of its own can take the file there
				$at = $appData['./crm-portal/write/at'] ?? null;

				if( $at instanceof \Closure )
					$at( 'kept' );
			}

			// The rows of the keys that went back with a COMMIT that was refused for a step that only looks, and the rows that such a step could not write, are written in a transaction of their own
			Mail::catchUp( $appData, $stood );

			// The mails that waited for the COMMIT go into the outbox, once no transaction is open
			Mail::flush( $appData );

			return $answer;
		}

		/**
		 *	The transaction of run()
		 *
		 *	@param		array 		&$appData
		 *	@param		callable	$step
		 *	@param		callable	$undo
		 *	@param		bool			$writes
		 *	@param		bool			&$committed		Set once the COMMIT went through
		 *	@param		bool			&$stood				Set where the transaction of a step that writes nothing in the database ($writes false) ended in a failure after the step and the answer of the step is the answer
		 *
		 *	@return 	mixed
		 *
		 *	@throws		\Throwable
		 */
		private static function attempt( array &$appData, callable $step, ?callable $undo, bool $writes, bool &$committed, bool &$stood ): mixed {

			$refused = new \RuntimeException( 'the step refused' );
			$answer = null;
			$stepped = false;

			try {
				$done = Db::transaction( $appData, static function( \PDO $pdo ) use ( $step, $refused, &$answer, &$stepped ): mixed {

					$answer = $step( $pdo );
					$stepped = true;

					// The way out of Db::transaction() that takes everything back: a throw. It is this one's own, and nobody else's
					if( $answer === false )
						throw $refused;

					return $answer;
				} );
				$committed = true;

				return $done;
			}
			catch( \Throwable $e ) {

				if( $e === $refused )
					return false;

				// A step that wrote nothing in the database does not lose its answer to the end of its transaction, whatever ends it: the lock of a reader, a foreign key that is checked at the COMMIT, a transaction that the database took back itself
				// (Db::transaction() then throws a \LogicException, as it finds no transaction to end) - the step has done its work in Members, which no rollback reaches
				// A failure of the kernel ends the request and answers nothing: the step is not let stand, and goes back as for a failed COMMIT
				if( $stepped === true && $writes === false && $e instanceof \Nino\Failure === false ) {
					$stood = true;

					return $answer;
				}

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

			return $e instanceof \PDOException && Db::occupied( $e ) === true;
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
		 *	not got before the step begins, so nothing of the step is done, in Members as well. A lock that stops a read after the COMMIT of the step is neither: it is thrown to the route, which answers as for a form that was saved (KEPT) - and a step that only looks and does its work in Members ($writes false) is answered with its own answer where its transaction ends in a failure after the step. Another failure of the database goes on to the caller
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

				// A lock that stops a read after the COMMIT finds the step kept: it is the route's to answer (CrmPortal::init()), and "nothing was written" is not true of it
				if( self::busy( $e ) === false || ( $appData[self::KEPT] ?? false ) === true )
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

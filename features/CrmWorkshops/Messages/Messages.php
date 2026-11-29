<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\CrmWorkshops\Messages	see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules\CrmWorkshops {


	/**
	 *	Nino							A compact filesystembased php framework
	 *	Messages					What the owner writes to the people of an event: a subject and a free text to the confirmed, with the waiting list if the owner chooses, or - where the event has a check-in - to those who were
	 *										there. A message is kept (workshop_messages) with the list of its people made when it is made (workshop_recipients, one row for each registration), and it is handed to the outbox of the kernel as a round
	 *										mail of the owner (\Nino\Mail::OWNER), one mail for each person under the key crm-workshops/m-<uid of the message>-<uid of the registration>. The outbox delivers them at its pace - MailQueue::OWNER_BURST
	 *										at once and one for each MailQueue::OWNER_GAP seconds, which is 20 a minute for a cron job that runs every minute, so that 200 people need ten runs - and the page asks what became of each mail
	 *										(\Nino\Mail::states(): it waits, was sent, was given up on, or is not known any more after fourteen days) and tells the owner so; nothing of it is kept here but the row's own word:
	 *										open (not handed over yet: the outbox refused the mail or the budget of the request ended), queued (handed over - what the outbox says of it is asked, never kept) and skipped (the person had cancelled
	 *										by the time the row was reached).
	 *
	 *										No person gets a message twice. The key makes a second press of the same button the same mail: a mail that waits, or was sent and is still known to the outbox, is taken again as the one it is, and
	 *										answers its id. A mail the outbox gave up on is a mail that may be handed over again under its key (retry()); a row is written 'queued' only by the request whose write found it open, so that
	 *										two requests that run at the same time hand over the same mail once and write the line of the logbook once. A mail is delivered at least once, and the page says so: a process that dies between the
	 *										transport and the note sends it a second time.
	 *
	 *										The people of a message cannot be named from outside: the request names the group (audience) and the list is made from the registrations. A message is never changed or deleted by the owner; it
	 *										goes with its event, and the rows of a person go with the registration (Registrations::erase(), purge()).
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Messages {

		// Who a message goes to: the confirmed; the confirmed and the waiting list; those of them who were ticked off at the check-in
		public const array AUDIENCES = [ 'confirmed', 'with-waiting', 'attended' ];

		// The states of a row: open, queued (handed to the outbox), skipped
		public const array STATES = [ 'open', 'queued', 'skipped' ];

		// The longest subject and text, in characters
		public const array LIMITS = [ 'subject' => 120, 'text' => 4000 ];

		// The seconds one request hands mails over at most: what is not reached stays open and the owner continues it from the card, any number of times, from any device
		public const int BUDGET = 15;

		// The key of the app data that holds the clock of the budget, a closure that answers the seconds that have passed - the way a test makes the time the budget counts: nothing else sets it, and the budget is the one above
		public const string CLOCK_KEY = './crm-workshops/message/seconds';

		// What the key of a form looks like
		public const string KEY_PATTERN = '/^[A-Za-z0-9_-]{8,64}$/D';

		// The newest messages of an event the list asks the outbox about: the keys of all of them are asked in one question
		public const int LISTED = 30;

		/**
		 *	The fields of a message as the owner posts them, made fit and checked
		 *
		 *	@param		array 		$posted				subject, text, audience and key
		 *
		 *	@return 	array											values (subject, text, audience, key) and error: null, or [ status, message, code, params, field ]
		 */
		public static function fields( array $posted ): array {

			$values = [ 'subject' => '', 'text' => '', 'audience' => 'confirmed', 'key' => '' ];

			foreach( [ 'subject' => 'line', 'text' => 'text' ] as $field => $kind ) {

				$value = $posted[$field] ?? null;

				if( is_string( $value ) === false )
					return [ 'values' => $values, 'error' => [ 400, 'not a text', 'crm_workshops_text_invalid', [], $field ] ];

				// The separators of a line and of a paragraph are line breaks of the text (of the subject: blanks), not characters to be dropped
				$value = str_replace( [ "\u{2028}", "\u{2029}" ], $kind === 'line' ? ' ' : "\n", $value );
				$made = $kind === 'line' ? Rules::line( $value ) : Rules::text( $value );

				if( $made === null )
					return [ 'values' => $values, 'error' => [ 400, 'not a text', 'crm_workshops_text_invalid', [], $field ] ];

				// A text of white space, no-break spaces and invisible characters is no text
				if( preg_match( '/[^\s\p{Z}\p{Cf}]/u', $made ) !== 1 )
					$made = '';

				if( $made === '' )
					return [ 'values' => $values, 'error' => [ 400, 'the '. $field. ' is missing', $field === 'subject' ? 'crm_workshops_message_subject_missing' : 'crm_workshops_message_text_missing', [], $field ] ];

				if( mb_strlen( $made ) > self::LIMITS[$field] )
					return [ 'values' => $values, 'error' => [ 400, 'the text is too long', 'crm_workshops_text_long', [ self::LIMITS[$field] ], $field ] ];

				$values[$field] = $made;
			}

			$audience = $posted['audience'] ?? 'confirmed';

			if( is_string( $audience ) === false || in_array( $audience, self::AUDIENCES, true ) === false )
				return [ 'values' => $values, 'error' => [ 400, 'not a group of people', 'crm_workshops_message_audience', [], 'audience' ] ];

			$values['audience'] = $audience;

			// The key of the form: a post that repeats it is the same message. A request without one is a message of its own
			$key = $posted['key'] ?? null;
			$values['key'] = is_string( $key ) === true && preg_match( self::KEY_PATTERN, $key ) === 1 ? $key : bin2hex( random_bytes( 12 ) );

			return [ 'values' => $values, 'error' => null ];
		}

		/**
		 *	How many people each group has at the moment
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *
		 *	@return 	array											confirmed, with-waiting and attended
		 */
		public static function audiences( array &$appData, array $event ): array {

			$row = \Nino\Modules\Crm\Db::row( $appData, 'SELECT
					COALESCE( SUM( state = \'confirmed\' ), 0 ) AS confirmed,
					COALESCE( SUM( state IN ( \'confirmed\', \'waiting\' ) ), 0 ) AS everyone,
					COALESCE( SUM( state IN ( \'confirmed\', \'waiting\' ) AND attended_at IS NOT NULL ), 0 ) AS attended
				FROM workshop_registrations WHERE event_id = :event', [ 'event' => $event['id'] ] ) ?? [];

			return [ 'confirmed' => (int) ( $row['confirmed'] ?? 0 ), 'with-waiting' => (int) ( $row['everyone'] ?? 0 ), 'attended' => (int) ( $row['attended'] ?? 0 ) ];
		}

		/**
		 *	The registrations a group has at the moment: never a cancelled one and never one that is not finished
		 *
		 *	@param		\PDO			$pdo
		 *	@param		int				$eventId
		 *	@param		string		$audience			One of AUDIENCES
		 *
		 *	@return 	array											Rows of registrations, in the order they signed up
		 */
		private static function people( \PDO $pdo, int $eventId, string $audience ): array {

			$states = $audience === 'confirmed' ? '\'confirmed\'' : '\'confirmed\', \'waiting\'';
			$statement = $pdo->prepare( 'SELECT * FROM workshop_registrations WHERE event_id = :event AND state IN ( '. $states. ' )'. ( $audience === 'attended' ? ' AND attended_at IS NOT NULL' : '' ). ' ORDER BY id' );
			$statement->execute( [ 'event' => $eventId ] );

			return $statement->fetchAll();
		}

		/**
		 *	Whether a mail of the kind message can be built for the people a group has: the template and every word it needs in the language of each of them. Nothing is made or sent where it cannot
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *	@param		string		$audience
		 *
		 *	@return 	string										'' where it can; else the code of the reason: template, word, address
		 */
		public static function ready( array &$appData, array $event, string $audience ): string {

			$locales = [];

			foreach( self::people( \Nino\Modules\Crm\Db::pdo( $appData ), (int) $event['id'], $audience ) as $person )
				$locales[(string) $person['locale']] = true;

			foreach( array_keys( $locales === [] ? [ '' => true ] : $locales ) as $locale ) {

				$built = Mails::build( $appData, 'message', $event, [ 'name' => '', 'client_id' => null, 'locale' => (string) $locale, 'email' => 'person@example.invalid', 'state' => 'confirmed', 'uid' => '' ], [ 'subject' => 'x', 'text' => 'x' ] );

				if( is_string( $built ) === true )
					return Mails::codeOf( $built );
			}

			return '';
		}

		/**
		 *	Make a message: it is kept with the list of its people, as the registrations are at this moment. A second post of the same form (same key) finds the message that exists
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *	@param		array 		$values				subject, text, audience and key, as fields() answers them
		 *	@param		string		$by						The account
		 *	@param		int				$now
		 *
		 *	@return 	array											status: done, empty (the group has nobody) or known (the key was used); message: the row
		 */
		public static function create( array &$appData, array $event, array $values, string $by, int $now ): array {

			return Store::transaction( $appData, static function( \PDO $pdo ) use ( $event, $values, $by, $now ): array {

				$known = $pdo->prepare( 'SELECT * FROM workshop_messages WHERE event_id = :event AND message_key = :key' );
				$known->execute( [ 'event' => $event['id'], 'key' => $values['key'] ] );
				$found = $known->fetch();

				if( is_array( $found ) === true )
					return [ 'status' => 'known', 'message' => $found ];

				$people = self::people( $pdo, (int) $event['id'], $values['audience'] );

				if( $people === [] )
					return [ 'status' => 'empty', 'message' => null ];

				$uid = Store::uid();
				$pdo->prepare( 'INSERT INTO workshop_messages ( uid, event_id, message_key, subject, body, audience, created_by, created_at ) VALUES ( :uid, :event, :key, :subject, :body, :audience, :by, :at )' )
					->execute( [ 'uid' => $uid, 'event' => $event['id'], 'key' => $values['key'], 'subject' => $values['subject'], 'body' => $values['text'], 'audience' => $values['audience'], 'by' => $by, 'at' => $now ] );
				$id = (int) $pdo->lastInsertId();

				$insert = $pdo->prepare( 'INSERT INTO workshop_recipients ( message_id, registration_uid, email, name ) VALUES ( :message, :registration, :email, :name )' );

				foreach( $people as $person )
					$insert->execute( [ 'message' => $id, 'registration' => $person['uid'], 'email' => $person['email'], 'name' => $person['name'] ] );

				return [ 'status' => 'done', 'message' => [ 'id' => $id, 'uid' => $uid, 'event_id' => $event['id'], 'subject' => $values['subject'], 'body' => $values['text'], 'audience' => $values['audience'], 'created_by' => $by, 'created_at' => $now ] ];
			} );
		}

		/**
		 *	A message of an event by its uid: none for a message of another event
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *	@param		mixed			$uid
		 *
		 *	@return 	array|null
		 */
		public static function get( array &$appData, array $event, mixed $uid ): ?array {

			return is_string( $uid ) === true ? \Nino\Modules\Crm\Db::row( $appData, 'SELECT * FROM workshop_messages WHERE uid = :uid AND event_id = :event', [ 'uid' => $uid, 'event' => $event['id'] ] ) : null;
		}

		/**
		 *	The key of the mail of a person of a message in the outbox
		 *
		 *	@param		string		$message			The uid of the message
		 *	@param		string		$registration	The uid of the registration
		 *
		 *	@return 	string
		 */
		public static function key( string $message, string $registration ): string {

			return \Nino\Modules\CrmWorkshops::KEY. '/m-'. $message. '-'. $registration;
		}

		/**
		 *	Open the rows of the people whose mail the outbox gave up on, for another try by the owner's choice: the key is the same, and the outbox takes a mail it gave up on anew
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$message
		 *
		 *	@return 	int												How many rows
		 */
		public static function retry( array &$appData, array $message ): int {

			$rows = \Nino\Modules\Crm\Db::rows( $appData, 'SELECT id, registration_uid FROM workshop_recipients WHERE message_id = :message AND state = \'queued\' ORDER BY id', [ 'message' => $message['id'] ] );
			$keys = [];

			foreach( $rows as $row )
				$keys[(int) $row['id']] = self::key( (string) $message['uid'], (string) $row['registration_uid'] );

			$states = \Nino\Mail::states( $appData, array_values( $keys ) );
			$opened = 0;

			foreach( $keys as $id => $key )
				if( ( $states[$key] ?? '' ) === \Nino\Mail::STATE_FAILED )
					$opened += \Nino\Modules\Crm\Db::exec( $appData, 'UPDATE workshop_recipients SET state = \'open\', handed_at = NULL WHERE id = :id AND state = \'queued\'', [ 'id' => $id ] );

			return $opened;
		}

		/**
		 *	Hand the open rows of a message to the outbox, one after the other, until nothing is open, the outbox refuses a mail that is the same for everybody (its places are full, no session, no POST, the disk) or
		 *	the budget of the request is used. A row whose person has cancelled meanwhile, or whose registration is gone, is skipped and gets nothing
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *	@param		array 		$message
		 *	@param		string		$by						The account that sends
		 *	@param		int				$now
		 *
		 *	@return 	array											handed, skipped (this request) and stopped: '' (nothing is open any more), budget, full, session, method, unwritable, invalid, conflict, busy (the lock of a row was not had in time) or locks (the folder of the locks cannot be used) - or the code of a mail that cannot be built (template, word, address)
		 */
		public static function hand( array &$appData, array $event, array $message, string $by, int $now, bool $resume = false ): array {

			$started = self::seconds( $appData );
			$done = [ 'handed' => 0, 'skipped' => 0, 'resumed' => 0, 'stopped' => '' ];

			while( true ) {

				if( self::seconds( $appData ) - $started >= self::BUDGET ) {
					$done['stopped'] = self::open( $appData, $message ) > 0 ? 'budget' : '';
					break;
				}

				// One row at a time, alone for its message: a row is handed over or let go of (discard()), never both - the lock is the one that decides, from the choice of the row to its mark
				$step = Locks::held( $appData, 'message', (string) $message['uid'], static function() use ( &$appData, $event, $message, $by, $now, $resume ): array {
					return self::one( $appData, $event, $message, $by, $now, $resume );
				} );

				if( in_array( $step['status'], [ 'busy', 'locks' ], true ) === true ) {
					$done['stopped'] = (string) $step['status'];
					break;
				}

				if( $step['status'] === 'none' )
					break;

				if( $step['status'] === 'skipped' ) {
					$done['skipped']++;
					continue;
				}

				if( $step['status'] === 'stopped' ) {
					$done['stopped'] = (string) $step['code'];
					break;
				}

				$done[$step['status'] === 'resumed' ? 'resumed' : 'handed']++;
			}

			return $done;
		}

		/**
		 *	The next row of a message, handed over or skipped: the step that runs under the lock of the message
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *	@param		array 		$message
		 *	@param		string		$by
		 *	@param		int				$now
		 *	@param		bool			$resume				See hand()
		 *
		 *	@return 	array											status: none (nothing is open), skipped, stopped (with the code), handed or resumed
		 */
		private static function one( array &$appData, array $event, array $message, string $by, int $now, bool $resume ): array {

			$next = self::next( $appData, $message, $now );

			if( $next === null )
				return [ 'status' => 'none' ];

			if( $next === false )
				return [ 'status' => 'skipped' ];

			$sent = Mails::queue( $appData, 'message', $event, $next['registration'], [ 'subject' => (string) $message['subject'], 'text' => (string) $message['body'] ], self::key( (string) $message['uid'], (string) $next['registration']['uid'] ) );

			// The same key with other content: the mail of this person is in the outbox already, as it was written then. Without the owner's word the wave stands; with it the row is the one of that mail
			if( $sent['queued'] === false && ( $sent['code'] !== 'conflict' || $resume === false ) )
				return [ 'status' => 'stopped', 'code' => $sent['code'] ];

			// Nobody lets go of the row while the lock is held, so the row is open still: it is handed over, and the line of the logbook is written once
			if( \Nino\Modules\Crm\Db::exec( $appData, 'UPDATE workshop_recipients SET state = \'queued\', handed_at = :now WHERE id = :id AND state = \'open\'', [ 'now' => $now, 'id' => $next['id'] ] ) === 1 )
				Journal::message( $appData, $event, $message, $next['registration'], $by, $now );

			return [ 'status' => $sent['queued'] === false ? 'resumed' : 'handed' ];
		}

		/**
		 *	The seconds the budget of a request counts in: the monotonic clock of the machine, or the clock a test hands in (CLOCK_KEY)
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	float
		 */
		private static function seconds( array &$appData ): float {

			$clock = $appData[self::CLOCK_KEY] ?? null;

			return $clock instanceof \Closure ? (float) $clock() : hrtime( true ) / 1e9;
		}

		/**
		 *	The next open row of a message and its registration
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$message
		 *	@param		int				$now
		 *
		 *	@return 	array|false|null					The row (id) with its registration; false for a row that was skipped (the person has cancelled or is gone); null where nothing is open
		 */
		private static function next( array &$appData, array $message, int $now ): array|false|null {

			return Store::transaction( $appData, static function( \PDO $pdo ) use ( $message, $now ): array|false|null {

				$next = $pdo->prepare( 'SELECT r.id, r.registration_uid FROM workshop_recipients r WHERE r.message_id = :message AND r.state = \'open\' ORDER BY r.id LIMIT 1' );
				$next->execute( [ 'message' => $message['id'] ] );
				$row = $next->fetch();

				if( is_array( $row ) === false )
					return null;

				$person = $pdo->prepare( 'SELECT * FROM workshop_registrations WHERE uid = :uid' );
				$person->execute( [ 'uid' => $row['registration_uid'] ] );
				$registration = $person->fetch();

				if( is_array( $registration ) === false || in_array( $registration['state'], [ 'confirmed', 'waiting' ], true ) === false ) {

					$pdo->prepare( 'UPDATE workshop_recipients SET state = \'skipped\', handed_at = :now WHERE id = :id AND state = \'open\'' )->execute( [ 'now' => $now, 'id' => $row['id'] ] );

					return false;
				}

				return [ 'id' => (int) $row['id'], 'registration' => $registration ];
			} );
		}

		/**
		 *	Let go of what of a message is not handed over: the open rows become skipped, and nothing more is handed. What is in the outbox already stays there and is delivered, as no call of the kernel takes a mail
		 *	back. It runs under the lock of the message, the same that a hand-over holds from the choice of a row to its mark: a row is handed over before it, or let go of by it, and never both - what the answers of
		 *	a hand-over and of this say together is every person once
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$message
		 *	@param		int				$now
		 *
		 *	@return 	array											status done with let (how many rows were let go), or busy (the lock of the message was not had in time) or locks (the folder of the locks cannot be used) - and nothing was done
		 */
		public static function discard( array &$appData, array $message, int $now ): array {

			$done = Locks::held( $appData, 'message', (string) $message['uid'], static function() use ( &$appData, $message, $now ): array {
				return [ 'status' => 'done', 'let' => \Nino\Modules\Crm\Db::exec( $appData, 'UPDATE workshop_recipients SET state = \'skipped\', handed_at = :now WHERE message_id = :message AND state = \'open\'', [ 'now' => $now, 'message' => $message['id'] ] ) ];
			} );

			return $done;
		}

		/**
		 *	How many rows of a message are open
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$message
		 *
		 *	@return 	int
		 */
		private static function open( array &$appData, array $message ): int {

			return (int) ( \Nino\Modules\Crm\Db::row( $appData, 'SELECT COUNT(*) AS n FROM workshop_recipients WHERE message_id = :message AND state = \'open\'', [ 'message' => $message['id'] ] )['n'] ?? 0 );
		}

		/**
		 *	The word of a recipient: what the row says of it and, for a mail that was handed over, what the outbox says of its key
		 *
		 *	@param		string		$state				The state of the row
		 *	@param		string		$outbox				What \Nino\Mail::states() says of the key, '' for a row that was not handed over
		 *
		 *	@return 	string										open, skipped, waiting, sent, failed, unknown or unreadable
		 */
		private static function word( string $state, string $outbox ): string {

			return $state === 'queued' && in_array( $outbox, [ \Nino\Mail::STATE_WAITING, \Nino\Mail::STATE_SENT, \Nino\Mail::STATE_FAILED, \Nino\Mail::STATE_UNREADABLE ], true ) === true ? $outbox : ( $state === 'queued' ? 'unknown' : $state );
		}

		/**
		 *	The messages of an event, the newest first, each with the numbers of its rows and of what became of the mails: asked of the outbox once for all of them
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *	@param		int				$now
		 *
		 *	@return 	array											uid, subject, audience, created_at, total and the number of the people in each word: open, skipped, waiting, sent, failed, unknown, unreadable
		 */
		public static function forEvent( array &$appData, array $event, int $now ): array {

			$messages = \Nino\Modules\Crm\Db::rows( $appData, 'SELECT * FROM workshop_messages WHERE event_id = :event ORDER BY created_at DESC, id DESC LIMIT '. self::LISTED, [ 'event' => $event['id'] ] );
			$keys = [];
			$rows = [];

			foreach( $messages as $message ) {

				$rows[(int) $message['id']] = \Nino\Modules\Crm\Db::rows( $appData, 'SELECT registration_uid, state FROM workshop_recipients WHERE message_id = :message', [ 'message' => $message['id'] ] );

				foreach( $rows[(int) $message['id']] as $row )
					if( $row['state'] === 'queued' )
						$keys[] = self::key( (string) $message['uid'], (string) $row['registration_uid'] );
			}

			$states = $keys === [] ? [] : \Nino\Mail::states( $appData, $keys );
			$listed = [];

			foreach( $messages as $message ) {

				$counts = [ 'open' => 0, 'skipped' => 0, 'waiting' => 0, 'sent' => 0, 'failed' => 0, 'unknown' => 0, 'unreadable' => 0 ];

				foreach( $rows[(int) $message['id']] as $row )
					$counts[self::word( (string) $row['state'], (string) ( $states[self::key( (string) $message['uid'], (string) $row['registration_uid'] )] ?? '' ) )]++;

				$listed[] = [ 'uid' => $message['uid'], 'subject' => $message['subject'], 'audience' => $message['audience'], 'created_at' => (int) $message['created_at'], 'total' => count( $rows[(int) $message['id']] ) ] + $counts;
			}

			return $listed;
		}

		/**
		 *	One message with its text and its people
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$message
		 *
		 *	@return 	array											uid, subject, text, audience, created_at, created_by and recipients (email, name, state, done_at)
		 */
		public static function detail( array &$appData, array $message ): array {

			$rows = \Nino\Modules\Crm\Db::rows( $appData, 'SELECT * FROM workshop_recipients WHERE message_id = :message ORDER BY id', [ 'message' => $message['id'] ] );
			$keys = [];

			foreach( $rows as $row )
				if( $row['state'] === 'queued' )
					$keys[] = self::key( (string) $message['uid'], (string) $row['registration_uid'] );

			$states = $keys === [] ? [] : \Nino\Mail::states( $appData, $keys );

			return [
				'uid'        => $message['uid'],
				'subject'    => $message['subject'],
				'text'       => $message['body'],
				'audience'   => $message['audience'],
				'created_at' => (int) $message['created_at'],
				'created_by' => $message['created_by'],
				'recipients' => array_map( static fn( array $row ): array => [
					'email'   => $row['email'],
					'name'    => $row['name'],
					'state'   => self::word( (string) $row['state'], (string) ( $states[self::key( (string) $message['uid'], (string) $row['registration_uid'] )] ?? '' ) ),
					'done_at' => $row['handed_at'] === null ? null : (int) $row['handed_at'],
				], $rows ),
			];
		}
	}
}

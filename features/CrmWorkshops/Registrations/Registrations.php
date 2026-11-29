<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\CrmWorkshops\Registrations	see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules\CrmWorkshops {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Registrations			The people at an event as rows of the table workshop_registrations, and the rules of the seats. A person is asked for by the address alone (pending: a row, a link, no seat), is taken in the second
	 *										step (confirmed while a seat is free, else waiting, in the order of the queue) and gives the seat back (cancelled). Every step that counts the seats and writes - the completion, the cancellation, a
	 *										seat the owner gives, a change of the number of seats - runs in one Store::transaction(), which is BEGIN IMMEDIATE: the count and the write are one step, so that two completions for the last seat
	 *										make one confirmed and one waiting, and never more confirmed than seats through a sign-up or a seat the owner gives. The check-in is the owner's decision and may go over the seats (see arrive()); a change of
	 *										the seats the owner makes can leave more confirmed than seats (a smaller number is no reason to take a seat from a person that has it); the list shows it.
	 *
	 *										The state of the event follows the seats and no button does: an open event is full with its last confirmed seat and open again with a seat that is free (balance()), an event without a number of
	 *										seats is never full. A seat that is free goes to the first of the waiting at once, in the transaction that freed it (rebalance()); the people that moved up are answered, for the caller to mail.
	 *
	 *										THE CLIENT. A person that is taken in is a client of the CRM: the client the address belongs to, else one made from the form (Persons). The core opens a transaction of its own to make a client, so it is made
	 *										BEFORE the transaction of the seats - never inside it - and the row carries its id (client_id, a key that restricts: a client is not deleted behind the back of this table, its deletion takes the rows with
	 *										it, Erasure). The orders that are possible against the deletion of a client, and the answer of each: the client is deleted before the row is written - the key refuses the row, the answer is
	 *										client_gone and nothing was written; the row is written first - the deletion takes it with it in its own transaction, and the person is gone with the client; a client that was made for a person whose
	 *										registration then finds itself settled, closed or taken by a second request stays a client of the CRM, as it is the person's - and the answer says so (client_made), for the owner to see. Everything from the
	 *										looking for the client to the row is one step for one address (serialized(): the lock of the kernel on the stripe of the address, Locks), so that two requests for one address make one client and one registration, and
	 *										the second is told that the address is taken. Which client an address is: exactly one active client is the one; none - or only clients that are off - makes a new one; several are never chosen
	 *										here: the answer is ambiguous with the clients (number and name), and the owner's next word is the id of one of them or new (Persons::decide()).
	 *
	 *										Links. A link is a token of 32 random bytes, only its SHA-256 is kept, with a time it runs out: 48 hours while the sign-up is not finished, and once it is - when the link is the way to the state and to
	 *										the cancellation - until the event is over and a fortnight longer. Several links are valid for one registration at once (the table workshop_tokens): an address typed in again, or a link the owner sends
	 *										again, must not undo the one the person has in the mail already. At most MAX_TOKENS are kept, the oldest goes. A token is looked up by its hash alone, in a statement of its own.
	 *
	 *										What is kept of a person that never finished: a pending row holds the address, the language of the page it was asked on and the time, until its last link has run out. purge() takes it away - and
	 *										the cancelled rows of 90 days ago - in the next transaction that writes, so that nothing needs a cron job. The people who are confirmed or waiting are kept.
	 *
	 *										The check-in on the day (attend(), arrive()) ticks a confirmed or waiting person off as there - attended_at and attended_by, NULL for a person who is not - and takes people in who join on the day. It is
	 *										the owner's, for an event that is open, full or closed, and it sends no mail: a person of the waiting list who is ticked off is confirmed in the same step (the owner decides, as with moving up, so the
	 *										event may have more confirmed than seats), and a person who arrives is confirmed whether a seat is free or not. A cancelled registration is not there: giving the seat back takes the tick away.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Registrations {

		// The states of a registration. A row is live in every state but cancelled; the check-in is no state but the column attended_at
		public const array STATES = [ 'pending', 'confirmed', 'waiting', 'cancelled' ];

		// The states of an event that take a check-in: all but the draft and the cancelled event
		public const array CHECKIN_STATES = [ 'open', 'full', 'closed' ];

		// How long a link of a sign-up that is not finished lives, how long one of a finished sign-up outlives the event, how long a cancelled row is kept, in seconds
		public const int PENDING_TTL = 172800;
		public const int AFTER_EVENT = 1209600;
		public const int KEEP_CANCELLED = 7776000;

		// The most links one registration holds at once
		public const int MAX_TOKENS = 5;

		// What a token looks like: 32 bytes as base64url
		public const string TOKEN_PATTERN = '/^[A-Za-z0-9_-]{43}$/D';

		/**
		 *	A new token: 32 random bytes as base64url
		 *
		 *	@return 	string
		 */
		public static function token(): string {

			return rtrim( strtr( base64_encode( random_bytes( 32 ) ), '+/', '-_' ), '=' );
		}

		/**
		 *	What of a token is kept
		 *
		 *	@param		string		$token
		 *
		 *	@return 	string										The SHA-256 as 64 hex digits
		 */
		public static function hash( string $token ): string {

			return hash( 'sha256', $token );
		}

		/**
		 *	The moment a link made now stops working
		 *
		 *	@param		array 		$event
		 *	@param		string		$state				The state of the registration the link is for
		 *	@param		int				$now
		 *
		 *	@return 	int
		 */
		public static function expiry( array $event, string $state, int $now ): int {

			$ttl = $now + self::PENDING_TTL;

			if( $state === 'pending' )
				return $ttl;

			$last = $event['ends_at'] ?? $event['starts_at'];
			$over = $last === null ? null : Rules::instant( (string) $last, (string) $event['timezone'] );

			return max( $ttl, ( $over ?? $now ) + self::AFTER_EVENT );
		}

		/**
		 *	One registration by its uid
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$uid
		 *
		 *	@return 	array|null
		 */
		public static function get( array &$appData, string $uid ): ?array {

			return preg_match( Store::UID_PATTERN, $uid ) === 1 ? \Nino\Modules\Crm\Db::row( $appData, 'SELECT * FROM workshop_registrations WHERE uid = :uid', [ 'uid' => $uid ] ) : null;
		}

		/**
		 *	The registration a link belongs to, if the link is valid now: its hash is kept and has not run out
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$token
		 *	@param		int				$now
		 *
		 *	@return 	array|null								The row; null for a token that is none, unknown or run out
		 */
		public static function byToken( array &$appData, string $token, int $now ): ?array {

			if( preg_match( self::TOKEN_PATTERN, $token ) !== 1 )
				return null;

			return \Nino\Modules\Crm\Db::row( $appData, 'SELECT r.* FROM workshop_registrations r JOIN workshop_tokens t ON t.registration_id = r.id WHERE t.token_hash = :hash AND t.expires_at > :now', [ 'hash' => self::hash( $token ), 'now' => $now ] );
		}

		/**
		 *	The registration of an address at an event that is not cancelled
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$eventId
		 *	@param		string		$key					The address as it is compared
		 *
		 *	@return 	array|null
		 */
		public static function live( array &$appData, int $eventId, string $key ): ?array {

			return \Nino\Modules\Crm\Db::row( $appData, 'SELECT * FROM workshop_registrations WHERE event_id = :event AND email_key = :key AND state <> \'cancelled\'', [ 'event' => $eventId, 'key' => $key ] );
		}

		/**
		 *	The registrations of an event for the list of the owner: the confirmed in the order they were confirmed, the waiting in the order of the queue, then the pending and the cancelled, each by the time they were made
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$eventId
		 *
		 *	@return 	array
		 */
		public static function forEvent( array &$appData, int $eventId ): array {

			return \Nino\Modules\Crm\Db::rows( $appData, 'SELECT * FROM workshop_registrations WHERE event_id = :event ORDER BY CASE state WHEN \'confirmed\' THEN 0 WHEN \'waiting\' THEN 1 WHEN \'pending\' THEN 2 ELSE 3 END, COALESCE( queue, 0 ), COALESCE( completed_at, created_at ), id', [ 'event' => $eventId ] );
		}

		/**
		 *	How many registrations a client has, in every state, those that were cancelled among them: the ones that carry its id, and the ones that carry none - a person who asked for a link and never finished - with its address
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				id and email
		 *
		 *	@return 	int
		 */
		public static function held( array &$appData, array $client ): int {

			[ $match, $params ] = self::matching( $client );

			return (int) ( \Nino\Modules\Crm\Db::row( $appData, 'SELECT COUNT(*) AS n FROM workshop_registrations WHERE '. $match, $params )['n'] ?? 0 );
		}

		/**
		 *	The condition that says which registrations are a client's
		 *
		 *	@param		array 		$client				id and email
		 *
		 *	@return 	array											The condition and its parameters
		 */
		private static function matching( array $client ): array {

			return [ '( client_id = :client OR ( client_id IS NULL AND email_key = :mail ) )', [ 'client' => (int) $client['id'], 'mail' => mb_strtolower( trim( (string) ( $client['email'] ?? '' ) ), 'UTF-8' ) ] ];
		}

		/**
		 *	Delete the registrations of one client, in every state, with the links and the rows of the messages they had: the client is deleted and its data go. The statements run inside the transaction of the
		 *	database step of the deletion, in front of the row of the client; the state of every event follows the seats afterwards (full with a seat free becomes open), the waiting list does not move up and nobody is
		 *	mailed - a deletion is no cancellation
		 *
		 *	@param		callable	$run					A statement of the transaction of the core: ( string $sql, array $params ): int
		 *	@param		array 		$client				id and email
		 *
		 *	@return 	int												How many registrations went
		 */
		public static function erase( callable $run, array $client ): int {

			[ $match, $params ] = self::matching( $client );

			$run( 'DELETE FROM workshop_recipients WHERE registration_uid IN ( SELECT uid FROM workshop_registrations WHERE '. $match. ' )', $params );
			$gone = $run( 'DELETE FROM workshop_registrations WHERE '. $match, $params );
			self::settle( $run );

			return $gone;
		}

		/**
		 *	Delete every registration, with the links and the rows of the messages: the test phase takes the clients with all they hold
		 *
		 *	@param		callable	$run					A statement of the transaction of the core
		 *
		 *	@return 	int												How many registrations went
		 */
		public static function eraseAll( callable $run ): int {

			$run( 'DELETE FROM workshop_recipients' );
			$gone = $run( 'DELETE FROM workshop_registrations' );
			self::settle( $run );

			return $gone;
		}

		/**
		 *	The state of every event by its seats, in two statements: what balance() does for one event
		 *
		 *	@param		callable	$run					A statement of a transaction
		 *
		 *	@return 	void
		 */
		private static function settle( callable $run ): void {

			$confirmed = '( SELECT COUNT(*) FROM workshop_registrations r WHERE r.event_id = workshop_events.id AND r.state = \'confirmed\' )';

			$run( 'UPDATE workshop_events SET state = \'open\' WHERE state = \'full\' AND ( capacity IS NULL OR '. $confirmed. ' < capacity )' );
			$run( 'UPDATE workshop_events SET state = \'full\' WHERE state = \'open\' AND capacity IS NOT NULL AND '. $confirmed. ' >= capacity' );
		}

		/**
		 *	How many registrations an event has in each state
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$eventId
		 *
		 *	@return 	array											confirmed, waiting, pending and cancelled
		 */
		public static function counts( array &$appData, int $eventId ): array {

			$counts = [ 'confirmed' => 0, 'waiting' => 0, 'pending' => 0, 'cancelled' => 0 ];

			foreach( \Nino\Modules\Crm\Db::rows( $appData, 'SELECT state, COUNT(*) AS n FROM workshop_registrations WHERE event_id = :event GROUP BY state', [ 'event' => $eventId ] ) as $row )
				if( isset( $counts[$row['state']] ) === true )
					$counts[$row['state']] = (int) $row['n'];

			return $counts;
		}

		/**
		 *	How many confirmed and waiting each event has, for the list of the owner
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											event id => [ confirmed, waiting ]
		 */
		public static function overview( array &$appData ): array {

			$all = [];

			foreach( \Nino\Modules\Crm\Db::rows( $appData, 'SELECT event_id, state, COUNT(*) AS n FROM workshop_registrations WHERE state IN ( \'confirmed\', \'waiting\' ) GROUP BY event_id, state' ) as $row )
				$all[(int) $row['event_id']][$row['state']] = (int) $row['n'];

			return array_map( static fn( array $one ): array => [ 'confirmed' => $one['confirmed'] ?? 0, 'waiting' => $one['waiting'] ?? 0 ], $all );
		}

		/**
		 *	The people of the check-in: the confirmed and the waiting of an event, the confirmed in the order they were confirmed and the waiting in the order of the queue. The list of the check-in sorts
		 *	the confirmed by name, which only the caller knows
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$eventId
		 *
		 *	@return 	array											Rows of registrations
		 */
		public static function present( array &$appData, int $eventId ): array {

			return \Nino\Modules\Crm\Db::rows( $appData, 'SELECT * FROM workshop_registrations WHERE event_id = :event AND state IN ( \'confirmed\', \'waiting\' ) ORDER BY CASE state WHEN \'confirmed\' THEN 0 ELSE 1 END, COALESCE( queue, 0 ), COALESCE( completed_at, created_at ), id', [ 'event' => $eventId ] );
		}

		/**
		 *	Tick a person off as there, or take the tick back, to the state the caller names (the same call twice is the same state, nothing is toggled). In one transaction: the event and the registration are
		 *	read again; a person of the waiting list who is ticked off is confirmed - no mail, the event may then have more confirmed than seats - and the state of the event follows the seats. Taking the tick back
		 *	leaves the state of the registration as it is. A tick that is set is not set again: the first moment and the first account stay
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$eventId
		 *	@param		int				$id						The registration
		 *	@param		bool			$attended			The state to reach
		 *	@param		string		$by						The account
		 *	@param		int				$now
		 *
		 *	@return 	array											[ 'status' => done | closed (the event takes no check-in) | unknown (no such registration at this event) | stale (it is pending or cancelled), and for done: 'changed' => whether a row was written, 'moved' => whether a person left the waiting list ]
		 */
		public static function attend( array &$appData, int $eventId, int $id, bool $attended, string $by, int $now ): array {

			return Store::transaction( $appData, static fn( \PDO $pdo ): array => self::tick( $pdo, $eventId, $id, $attended, $by, $now ) );
		}

		/**
		 *	attend() inside a transaction
		 *
		 *	@param		\PDO			$pdo
		 *	@param		int				$eventId
		 *	@param		int				$id
		 *	@param		bool			$attended
		 *	@param		string		$by
		 *	@param		int				$now
		 *
		 *	@return 	array
		 */
		private static function tick( \PDO $pdo, int $eventId, int $id, bool $attended, string $by, int $now ): array {

			$event = self::fresh( $pdo, $eventId );

			if( in_array( $event['state'] ?? '', self::CHECKIN_STATES, true ) === false )
				return [ 'status' => 'closed' ];

			$load = $pdo->prepare( 'SELECT * FROM workshop_registrations WHERE id = :id AND event_id = :event' );
			$load->execute( [ 'id' => $id, 'event' => $eventId ] );
			$row = $load->fetch();

			if( is_array( $row ) === false )
				return [ 'status' => 'unknown' ];

			if( in_array( $row['state'], [ 'confirmed', 'waiting' ], true ) === false )
				return [ 'status' => 'stale' ];

			$changed = false;
			$moved = false;

			if( $attended === true ) {

				if( $row['state'] === 'waiting' ) {

					$pdo->prepare( 'UPDATE workshop_registrations SET state = \'confirmed\', queue = NULL, updated_at = :now WHERE id = :id' )->execute( [ 'now' => $now, 'id' => $id ] );
					self::extend( $pdo, $id, $event, 'confirmed', $now );
					$moved = true;
					$changed = true;
				}

				if( $row['attended_at'] === null ) {

					$pdo->prepare( 'UPDATE workshop_registrations SET attended_at = :now, attended_by = :by, updated_at = :now WHERE id = :id' )->execute( [ 'now' => $now, 'by' => $by, 'id' => $id ] );
					$changed = true;
				}
			}
			else if( $row['attended_at'] !== null ) {

				$pdo->prepare( 'UPDATE workshop_registrations SET attended_at = NULL, attended_by = NULL, updated_at = :now WHERE id = :id' )->execute( [ 'now' => $now, 'id' => $id ] );
				$changed = true;
			}

			self::balance( $pdo, $eventId );

			return [ 'status' => 'done', 'changed' => $changed, 'moved' => $moved, 'registration' => $row ];
		}

		/**
		 *	What a person is shown who joins on the day, and whether there is anything to show: the address has a registration that is confirmed or waiting (the person confirms that it is theirs, and arrive()
		 *	ticks it off), or it belongs to a client (the name cut short, the terms), or it is a new client (the form of a client, the terms)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *	@param		array 		$address			email and key
		 *
		 *	@return 	array											kind: listed (with the label of the person, to be confirmed by them) | known | new | ambiguous (no client is named: the address is for the owner to settle); for known and new the terms that are shown with their hash, for known and listed the label of the client
		 */
		public static function foreseen( array &$appData, array $event, array $address ): array {

			$row = \Nino\Modules\Crm\Db::row( $appData, 'SELECT state, name FROM workshop_registrations WHERE event_id = :event AND email_key = :key AND state IN ( \'confirmed\', \'waiting\' )', [ 'event' => $event['id'], 'key' => $address['key'] ] );
			$clients = Persons::find( $appData, $address['email'] );
			$client = count( $clients ) === 1 ? $clients[0] : null;

			if( $row !== null )
				return [ 'kind' => 'listed', 'label' => (string) ( $client['label'] ?? self::cut( (string) $row['name'] ) ) ];

			$terms = (string) $event['terms'];
			$shown = [ 'terms' => $terms, 'terms_hash' => $terms === '' ? '' : self::fingerprint( $terms ) ];

			// An address of several clients is none of the package's to choose, and none of the device's to show: nothing of the clients goes to the door - no name, no company, no number - and the person is
			// told that the address is not clear and to turn to the organiser, who settles it on the card of the event
			if( count( $clients ) > 1 )
				return [ 'kind' => 'ambiguous', 'label' => '' ];

			return [ 'kind' => $client === null ? 'new' : 'known', 'label' => $client['label'] ?? '' ] + $shown;
		}

		/**
		 *	What of a text is kept to show that a person was shown that text: its SHA-256
		 *
		 *	@param		string		$text
		 *
		 *	@return 	string
		 */
		public static function fingerprint( string $text ): string {

			return hash( 'sha256', $text );
		}

		/**
		 *	A name cut short: the first name and the first letter of the rest
		 *
		 *	@param		string		$name
		 *
		 *	@return 	string
		 */
		private static function cut( string $name ): string {

			$parts = preg_split( '/\s+/u', trim( $name ) ) ?: [];

			return count( $parts ) > 1 ? $parts[0]. ' '. mb_substr( (string) end( $parts ), 0, 1 ). '.' : trim( $name );
		}

		/**
		 *	A person who joins on the day and gives the details at the device themself: ticked off, confirmed and in the list, whether a seat is free or not, and no mail. An address that has a registration that
		 *	is confirmed or waiting has no second one: the row is ticked off (and confirmed). Any other address (none, asked for and not finished, cancelled - the cancelled row stays as history and the person is a row of their own, as with give()) goes the way of the second step of the sign-up: the terms of the event must be ticked, with the hash of the text that was shown, a new client needs the fields an invoice needs, and the client is
		 *	found or made by the same function. Nothing is written unless everything holds. The client is made before the transaction of the registration (see the class), the row in one transaction
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$eventId
		 *	@param		array 		$address			email and key, as Rules::email() has them
		 *	@param		array 		$posted				terms, terms_shown and the fields of the form
		 *	@param		string		$locale				The language the person is written to later
		 *	@param		string		$by						The account that is signed in
		 *	@param		int				$now
		 *
		 *	@return 	array											[ 'status' => done | closed | invalid ('errors' => field => code) | changed (a text differs from the one shown) | client (the CRM refused: 'error' is its code) | client_gone (the client was deleted meanwhile), and for done: 'registration', 'existing', 'created', 'revived' (a cancelled row taken up - its cancellation is not kept, the log says it), 'moved', 'changed' ]
		 */
		public static function arrive( array &$appData, int $eventId, array $address, array $posted, string $locale, string $by, int $now ): array {

			return self::serialized( $appData, (string) $address['key'], static function() use ( &$appData, $eventId, $address, $posted, $locale, $by, $now ): array { return self::arriveStep( $appData, $eventId, $address, $posted, $locale, $by, $now ); } );
		}

		/**
		 *	The step of arrive(), alone for its address
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$eventId
		 *	@param		array 		$address
		 *	@param		array 		$posted
		 *	@param		string		$locale
		 *	@param		string		$by
		 *	@param		int				$now
		 *
		 *	@return 	array
		 */
		private static function arriveStep( array &$appData, int $eventId, array $address, array $posted, string $locale, string $by, int $now ): array {

			$event = (array) \Nino\Modules\Crm\Db::row( $appData, 'SELECT * FROM workshop_events WHERE id = :id', [ 'id' => $eventId ] );

			if( in_array( $event['state'] ?? '', self::CHECKIN_STATES, true ) === false )
				return [ 'status' => 'closed' ];

			$row = self::latest( $appData, $eventId, (string) $address['key'] );

			// A person that is on the list is ticked off and nothing else is asked
			if( $row !== null && in_array( $row['state'], [ 'confirmed', 'waiting' ], true ) === true )
				return Store::transaction( $appData, static fn( \PDO $pdo ): array => self::tick( $pdo, $eventId, (int) $row['id'], true, $by, $now ) ) + [ 'existing' => true, 'created' => false ];

			// The device at the door chooses no client: an address of several is the owner's to settle on the card of the event, and the person is asked to turn to the organiser
			$decided = self::client( $appData, (string) $address['email'], null );

			if( isset( $decided['ambiguous'] ) === true )
				return [ 'status' => 'ambiguous' ];

			$client = $decided['client'];
			$existing = $client !== null;
			$terms = (string) $event['terms'];
			$errors = [];
			$person = [ 'name' => '', 'company' => '', 'street' => '', 'zip' => '', 'city' => '', 'country' => '' ];

			// What the person read is what is kept: a text that was changed since it was shown is not agreed to by a tick
			if( $terms !== '' && ( $posted['terms_shown'] ?? null ) !== self::fingerprint( $terms ) )
				return [ 'status' => 'changed' ];

			if( $terms !== '' && ( $posted['terms'] ?? null ) !== true )
				$errors['terms'] = 'crm_workshops_consent_missing';

			if( $existing === false ) {

				$checked = Rules::person( $posted, Persons::COUNTRIES );
				$person = $checked['values'];

				foreach( $checked['errors'] as $field => $refused )
					$errors[$field] = (string) $refused[2];

				if( $checked['errors'] === [] && \Nino\Modules\Crm\Clients::complete( $person ) === false )
					$errors['name'] = 'crm_workshops_field_missing';
			}

			if( $errors !== [] )
				return [ 'status' => 'invalid', 'errors' => $errors ];

			if( $existing === false ) {

				$made = Persons::make( $appData, (string) $address['email'], $person );

				if( is_string( $made ) === true )
					return [ 'status' => 'client', 'error' => $made ];

				$client = $made;
			}

			try {
				$result = Store::transaction( $appData, static function( \PDO $pdo ) use ( $eventId, $address, $locale, $by, $now, $terms, $person, $client, $existing ): array {

					self::purge( $pdo, $now );

					$event = self::fresh( $pdo, $eventId );

					if( in_array( $event['state'] ?? '', self::CHECKIN_STATES, true ) === false )
						return [ 'status' => 'closed' ];

					// The row of the address, read again under the lock: the one that is live (a cancelled row is history: it stays, and a person who comes again is a row of their own, as with a seat the owner gives)
					$found = $pdo->prepare( 'SELECT * FROM workshop_registrations WHERE event_id = :event AND email_key = :key AND state <> \'cancelled\' ORDER BY id DESC LIMIT 1' );
					$found->execute( [ 'event' => $eventId, 'key' => $address['key'] ] );
					$row = $found->fetch();
					$row = is_array( $row ) === true ? $row : null;

					// A second request that took the person in at the same moment: the row is there now
					if( $row !== null && in_array( $row['state'], [ 'confirmed', 'waiting' ], true ) === true )
						return self::tick( $pdo, $eventId, (int) $row['id'], true, $by, $now ) + [ 'existing' => true, 'created' => false ];

					$values = [
						'client' => $client['id'], 'now' => $now, 'by' => $by,
						'name' => $person['name'], 'company' => $person['company'], 'street' => $person['street'], 'zip' => $person['zip'], 'city' => $person['city'], 'country' => $person['country'],
						'terms_hash' => $terms === '' ? null : self::fingerprint( $terms ), 'terms_at' => $terms === '' ? null : $now,
					];

					if( $row !== null ) {

						// What the row holds of the person stays where the form gave nothing: a client that is known gives no fields
						$pdo->prepare( 'UPDATE workshop_registrations SET state = \'confirmed\', queue = NULL, name = CASE WHEN :name <> \'\' THEN :name ELSE name END, company = CASE WHEN :company <> \'\' THEN :company ELSE company END,
							street = CASE WHEN :street <> \'\' THEN :street ELSE street END, zip = CASE WHEN :zip <> \'\' THEN :zip ELSE zip END, city = CASE WHEN :city <> \'\' THEN :city ELSE city END,
							country = CASE WHEN :country <> \'\' THEN :country ELSE country END, client_id = :client,
							terms_hash = :terms_hash, terms_at = :terms_at, created_by = \'onsite\', completed_at = :now, cancelled_at = NULL, cancelled_by = NULL, attended_at = :now, attended_by = :by, updated_at = :now WHERE id = :id' )->execute( $values + [ 'id' => $row['id'] ] );
						$id = (int) $row['id'];
						self::extend( $pdo, $id, $event, 'confirmed', $now );
					}
					else {

						$pdo->prepare( 'INSERT INTO workshop_registrations ( uid, event_id, client_id, email_key, email, name, company, street, zip, city, country, state, queue, locale, terms_hash, terms_at, created_by, created_at, completed_at, attended_at, attended_by, updated_at )
							VALUES ( :uid, :event, :client, :key, :email, :name, :company, :street, :zip, :city, :country, \'confirmed\', NULL, :locale, :terms_hash, :terms_at, \'onsite\', :now, :now, :now, :by, :now )' )
							->execute( $values + [ 'uid' => Store::uid(), 'event' => $eventId, 'key' => $address['key'], 'email' => $address['email'], 'locale' => $locale ] );
						$id = (int) $pdo->lastInsertId();
					}

					self::balance( $pdo, $eventId );
					$load = $pdo->prepare( 'SELECT * FROM workshop_registrations WHERE id = :id' );
					$load->execute( [ 'id' => $id ] );

					return [ 'status' => 'done', 'registration' => (array) $load->fetch(), 'existing' => false, 'created' => $existing === false, 'moved' => false, 'changed' => true ];
				} );

				return self::madeBy( $result, $existing === false ? $client : null );
			}
			catch( \PDOException $e ) {

				// The client was deleted between its making and the row: the key refused the row, and nothing was written
				if( self::refusedKey( $e ) === true )
					return self::madeBy( [ 'status' => 'client_gone' ], $existing === false ? $client : null );

				throw $e;
			}
		}

		/**
		 *	An answer that failed after a client was made for the person says so: the client stays a client of the CRM, and the owner is told which, for its card
		 *
		 *	@param		array 		$result
		 *	@param		array|null	$client				The client that was made in this step; null where it was there before
		 *
		 *	@return 	array
		 */
		private static function madeBy( array $result, ?array $client ): array {

			if( $client === null || in_array( $result['status'] ?? '', [ 'done', 'client_gone', 'client', 'busy' ], true ) === true )
				return $result;

			return $result + [ 'client_made' => [ 'id' => $client['id'], 'number' => $client['number'], 'title' => $client['title'] ] ];
		}

		/**
		 *	Run the step of a person - find or make the client, write the row - alone for its address: the lock of the kernel on the stripe of the address (Locks), waited for at most ten seconds. Two requests for
		 *	one address come one after the other, and the second finds the client and the row of the first. A lock that is not had in that time is busy, and nothing was done
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key					The address as it is compared (Rules::email())
		 *	@param		callable	$step					Without arguments; its answer is the answer
		 *
		 *	@return 	array
		 */
		private static function serialized( array &$appData, string $key, callable $step ): array {

			return Locks::held( $appData, 'person', $key, $step );
		}

		/**
		 *	The client of a person: the one the address belongs to, a new one, or none yet because the owner has to choose
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$email
		 *	@param		mixed			$choice				null, new or the id of a client
		 *
		 *	@return 	array											[ 'client' => shape or null (to be made) ] or [ 'ambiguous' => the clients as Persons::choices() has them ]
		 */
		private static function client( array &$appData, string $email, mixed $choice ): array {

			$decided = Persons::decide( Persons::find( $appData, $email ), $choice );

			return isset( $decided['ambiguous'] ) === true ? [ 'ambiguous' => Persons::choices( $decided['ambiguous'] ) ] : $decided;
		}

		/**
		 *	The row of an address at an event: the live one, else the latest that was cancelled
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$eventId
		 *	@param		string		$key
		 *
		 *	@return 	array|null
		 */
		private static function latest( array &$appData, int $eventId, string $key ): ?array {

			return \Nino\Modules\Crm\Db::row( $appData, 'SELECT * FROM workshop_registrations WHERE event_id = :event AND email_key = :key ORDER BY CASE state WHEN \'cancelled\' THEN 1 ELSE 0 END, id DESC LIMIT 1', [ 'event' => $eventId, 'key' => $key ] );
		}

		/**
		 *	Whether a failure of the database is the key to a client refusing a row
		 *
		 *	@param		\PDOException	$e
		 *
		 *	@return 	bool
		 */
		private static function refusedKey( \PDOException $e ): bool {

			return str_contains( $e->getMessage(), 'FOREIGN KEY constraint failed' ) === true;
		}

		/**
		 *	Take away what is not wanted any more: the pending rows whose links have all run out, the links that have run out, the cancelled rows of 90 days ago. Run inside the transactions that write, so
		 *	that the next write cleans up and nothing needs a job
		 *
		 *	@param		\PDO			$pdo
		 *	@param		int				$now
		 *
		 *	@return 	int												How many registrations went
		 */
		public static function purge( \PDO $pdo, int $now ): int {

			$gone = 0;

			$statement = $pdo->prepare( 'DELETE FROM workshop_registrations WHERE state = \'pending\' AND NOT EXISTS ( SELECT 1 FROM workshop_tokens t WHERE t.registration_id = workshop_registrations.id AND t.expires_at > :now )' );
			$statement->execute( [ 'now' => $now ] );
			$gone += $statement->rowCount();

			// The rows of the messages that were written to a cancelled person go with the registration
			$statement = $pdo->prepare( 'DELETE FROM workshop_recipients WHERE registration_uid IN ( SELECT uid FROM workshop_registrations WHERE state = \'cancelled\' AND cancelled_at < :before )' );
			$statement->execute( [ 'before' => $now - self::KEEP_CANCELLED ] );

			$statement = $pdo->prepare( 'DELETE FROM workshop_registrations WHERE state = \'cancelled\' AND cancelled_at < :before' );
			$statement->execute( [ 'before' => $now - self::KEEP_CANCELLED ] );
			$gone += $statement->rowCount();

			$statement = $pdo->prepare( 'DELETE FROM workshop_tokens WHERE expires_at <= :now' );
			$statement->execute( [ 'now' => $now ] );

			return $gone;
		}

		/**
		 *	The clean-up of purge() when a list is read, and cheap: a read asks whether there is anything to take away, and only where there is does it take the lock of a write
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$now
		 *
		 *	@return 	void
		 */
		public static function tidy( array &$appData, int $now ): void {

			$due = \Nino\Modules\Crm\Db::row( $appData, 'SELECT 1 AS due FROM workshop_registrations WHERE ( state = \'pending\' AND NOT EXISTS ( SELECT 1 FROM workshop_tokens t WHERE t.registration_id = workshop_registrations.id AND t.expires_at > :now ) )
				OR ( state = \'cancelled\' AND cancelled_at < :before ) LIMIT 1', [ 'now' => $now, 'before' => $now - self::KEEP_CANCELLED ] ) ?? \Nino\Modules\Crm\Db::row( $appData, 'SELECT 1 AS due FROM workshop_tokens WHERE expires_at <= :now LIMIT 1', [ 'now' => $now ] );

			if( $due !== null )
				Store::transaction( $appData, static function( \PDO $pdo ) use ( $now ): void { self::purge( $pdo, $now ); } );
		}

		/**
		 *	A new link for a registration: the token is made, its hash is kept with the time it runs out, and the oldest links of those that were asked for (the first step, the owner's send again) beyond MAX_TOKENS
		 *	go; a link made with $keep (finishing, moving up) stays. There is always a link. Called inside a transaction
		 *
		 *	@param		\PDO			$pdo
		 *	@param		int				$registrationId
		 *	@param		array 		$event
		 *	@param		string		$state
		 *	@param		int				$now
		 *	@param		bool			$keep
		 *
		 *	@return 	string										The token, the only time it is known
		 */
		public static function issue( \PDO $pdo, int $registrationId, array $event, string $state, int $now, bool $keep = false ): string {

			$token = self::token();

			$pdo->prepare( 'INSERT INTO workshop_tokens ( token_hash, registration_id, expires_at, created_at, kept ) VALUES ( :hash, :id, :expires, :now, :kept )' )
				->execute( [ 'hash' => self::hash( $token ), 'id' => $registrationId, 'expires' => self::expiry( $event, $state, $now ), 'now' => $now, 'kept' => $keep === true ? 1 : 0 ] );

			// Only the links that asked for are rotated; the link of the mail that finished the sign-up or moved the person up ($keep) is never pushed out by them
			if( $keep === false )
				$pdo->prepare( 'DELETE FROM workshop_tokens WHERE registration_id = :id AND kept = 0 AND token_hash NOT IN ( SELECT token_hash FROM workshop_tokens WHERE registration_id = :id2 AND kept = 0 ORDER BY created_at DESC, rowid DESC LIMIT '. self::MAX_TOKENS. ' )' )
					->execute( [ 'id' => $registrationId, 'id2' => $registrationId ] );

			return $token;
		}

		/**
		 *	Make the links a registration has last as long as one made now would: the link of a sign-up that is finished is the way to its state and to its cancellation, and the one in the first mail is the one the person has
		 *
		 *	@param		\PDO			$pdo
		 *	@param		int				$registrationId
		 *	@param		array 		$event
		 *	@param		string		$state
		 *	@param		int				$now
		 *
		 *	@return 	void
		 */
		public static function extend( \PDO $pdo, int $registrationId, array $event, string $state, int $now ): void {

			$pdo->prepare( 'UPDATE workshop_tokens SET expires_at = :expires WHERE registration_id = :id AND expires_at < :expires' )
				->execute( [ 'expires' => self::expiry( $event, $state, $now ), 'id' => $registrationId ] );
		}

		/**
		 *	The first step: ask for the link of an address. An address with no registration that is live gets a pending row; an address that has one gets a new link for it. The caller has asked whether the event can
		 *	be signed up for. The row of a person that is cancelled is history, the new one is a row of its own
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event				A row of events
		 *	@param		array 		$address			email and key, as Rules::email() has them
		 *	@param		string		$locale				The language of the page the address was typed on
		 *	@param		int				$now
		 *
		 *	@return 	array											[ 'registration' => the row, 'token' => the link's token, 'known' => whether the address had a registration ]
		 */
		public static function ask( array &$appData, array $event, array $address, string $locale, int $now ): array {

			return Store::transaction( $appData, static function( \PDO $pdo ) use ( $event, $address, $locale, $now ): array {

				self::purge( $pdo, $now );

				$found = $pdo->prepare( 'SELECT * FROM workshop_registrations WHERE event_id = :event AND email_key = :key AND state <> \'cancelled\'' );
				$found->execute( [ 'event' => $event['id'], 'key' => $address['key'] ] );
				$row = $found->fetch();

				if( is_array( $row ) === false ) {

					$pdo->prepare( 'INSERT INTO workshop_registrations ( uid, event_id, email_key, email, state, locale, created_by, created_at, updated_at ) VALUES ( :uid, :event, :key, :email, \'pending\', :locale, \'visitor\', :now, :now )' )
						->execute( [ 'uid' => Store::uid(), 'event' => $event['id'], 'key' => $address['key'], 'email' => $address['email'], 'locale' => $locale, 'now' => $now ] );

					$found->execute( [ 'event' => $event['id'], 'key' => $address['key'] ] );
					$row = (array) $found->fetch();
					$known = false;
				}
				else
					$known = true;

				return [ 'registration' => $row, 'token' => self::issue( $pdo, (int) $row['id'], $event, (string) $row['state'], $now ), 'known' => $known ];
			} );
		}

		/**
		 *	The second step: finish the registration of a link. The registration is read, the client is found or made (a client that is found is never changed) - before the transaction -, and then in one
		 *	transaction the registration is read again and must still be pending, the seats are counted, the row becomes confirmed - or waiting when no seat is free or somebody waits already - and the state of the event
		 *	follows. A client that cannot be made leaves everything as it was
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id						The registration
		 *	@param		array 		$person				The fields of the form (name, company, street, zip, city, country), as Rules::person() has them; [] for a client that exists
		 *	@param		array 		$proofs				terms_hash, terms_at, privacy_hash, privacy_at, ip and agent
		 *	@param		int				$now
		 *
		 *	@return 	array											[ 'status' => done | settled (the row is not pending) | closed (the event cannot be signed up for any more) | client (the client could not be made, 'error' says why) | client_gone, 'registration' => the row, and for done: 'event', 'token' => a link for the mail, 'seat' => confirmed or waiting, 'created' => whether a client was made ]
		 */
		public static function complete( array &$appData, int $id, array $person, array $proofs, int $now, mixed $choice = null ): array {

			$row = \Nino\Modules\Crm\Db::row( $appData, 'SELECT email_key FROM workshop_registrations WHERE id = :id', [ 'id' => $id ] );

			if( $row === null )
				return [ 'status' => 'settled', 'registration' => [] ];

			return self::serialized( $appData, (string) $row['email_key'], static function() use ( &$appData, $id, $person, $proofs, $now, $choice ): array { return self::completeStep( $appData, $id, $person, $proofs, $now, $choice ); } );
		}

		/**
		 *	The step of complete(), alone for its address
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *	@param		array 		$person
		 *	@param		array 		$proofs
		 *	@param		int				$now
		 *	@param		mixed			$choice
		 *
		 *	@return 	array
		 */
		private static function completeStep( array &$appData, int $id, array $person, array $proofs, int $now, mixed $choice ): array {

			$row = \Nino\Modules\Crm\Db::row( $appData, 'SELECT * FROM workshop_registrations WHERE id = :id', [ 'id' => $id ] );

			if( $row === null || $row['state'] !== 'pending' )
				return [ 'status' => 'settled', 'registration' => $row ?? [] ];

			$event = (array) \Nino\Modules\Crm\Db::row( $appData, 'SELECT * FROM workshop_events WHERE id = :id', [ 'id' => $row['event_id'] ] );

			if( Rules::closed( $event, $now ) !== null )
				return [ 'status' => 'closed', 'registration' => $row, 'event' => $event ];

			// The client: the one the address belongs to, which stays as it is, else a new one made from the form
			$decided = self::client( $appData, (string) $row['email'], $choice );

			if( isset( $decided['ambiguous'] ) === true )
				return [ 'status' => 'ambiguous', 'clients' => $decided['ambiguous'], 'registration' => $row, 'event' => $event ];

			$client = $decided['client'];
			$existing = $client !== null;

			if( $client === null ) {

				$made = Persons::make( $appData, (string) $row['email'], $person );

				if( is_string( $made ) === true )
					return [ 'status' => 'client', 'error' => $made, 'registration' => $row, 'event' => $event ];

				$client = $made;
			}

			try {
				$result = Store::transaction( $appData, static function( \PDO $pdo ) use ( $id, $person, $proofs, $now, $client, $existing ): array {

					self::purge( $pdo, $now );

					$registration = $pdo->prepare( 'SELECT * FROM workshop_registrations WHERE id = :id' );
					$registration->execute( [ 'id' => $id ] );
					$row = $registration->fetch();

					if( is_array( $row ) === false || $row['state'] !== 'pending' )
						return [ 'status' => 'settled', 'registration' => is_array( $row ) === true ? $row : [] ];

					$event = self::fresh( $pdo, (int) $row['event_id'] );

					if( Rules::closed( $event, $now ) !== null )
						return [ 'status' => 'closed', 'registration' => $row, 'event' => $event ];

					$seat = self::seat( $pdo, $event );

					// The form of a client that exists was not shown, and what the registration keeps of it is nothing
					$fields = $existing === true ? [] : $person;

					$pdo->prepare( 'UPDATE workshop_registrations SET state = :seat, queue = :queue, name = :name, company = :company, street = :street, zip = :zip, city = :city, country = :country,
						terms_hash = :terms_hash, terms_at = :terms_at, privacy_hash = :privacy_hash, privacy_at = :privacy_at, ip = :ip, agent = :agent, client_id = :client,
						completed_at = :now, updated_at = :now WHERE id = :id AND state = \'pending\'' )
						->execute( [
							'seat' => $seat['state'], 'queue' => $seat['queue'], 'client' => $client['id'], 'now' => $now, 'id' => $id,
							'name' => (string) ( $fields['name'] ?? '' ), 'company' => (string) ( $fields['company'] ?? '' ), 'street' => (string) ( $fields['street'] ?? '' ),
							'zip' => (string) ( $fields['zip'] ?? '' ), 'city' => (string) ( $fields['city'] ?? '' ), 'country' => (string) ( $fields['country'] ?? '' ),
							'terms_hash' => $proofs['terms_hash'] ?? null, 'terms_at' => $proofs['terms_at'] ?? null, 'privacy_hash' => $proofs['privacy_hash'] ?? null, 'privacy_at' => $proofs['privacy_at'] ?? null,
							'ip' => (string) ( $proofs['ip'] ?? '' ), 'agent' => (string) ( $proofs['agent'] ?? '' ),
						] );

					self::balance( $pdo, (int) $event['id'] );

					self::extend( $pdo, $id, $event, $seat['state'], $now );
					$token = self::issue( $pdo, $id, $event, $seat['state'], $now, true );
					$registration->closeCursor();
					$registration->execute( [ 'id' => $id ] );

					return [ 'status' => 'done', 'seat' => $seat['state'], 'registration' => (array) $registration->fetch(), 'event' => $event, 'token' => $token, 'created' => $existing === false ];
				} );

				return self::madeBy( $result, $existing === false ? $client : null );
			}
			catch( \PDOException $e ) {

				if( self::refusedKey( $e ) === true )
					return [ 'status' => 'client_gone', 'registration' => $row, 'event' => $event ];

				throw $e;
			}
		}

		/**
		 *	A seat given by the owner: the address becomes confirmed (or waiting when the event is full) without the second step. The client is found or made from the fields the owner typed, before the
		 *	transaction. Mail or no mail is the caller's. An address that is live at the event is refused
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *	@param		array 		$address			email and key
		 *	@param		array 		$person				The fields of the form; they make the client where the address has none
		 *	@param		string		$locale				The language the mails of this registration are written in
		 *	@param		int				$now
		 *	@param		mixed			$choice				Which client the person is where the address belongs to several: the id of one, or new; null for no word
		 *
		 *	@return 	array											[ 'status' => done | taken | client | client_gone | closed | ambiguous (with the clients to choose from) | busy, ... ]; with done the row, the seat and a token; a failure after a client was made names it (client_made)
		 */
		public static function give( array &$appData, array $event, array $address, array $person, string $locale, int $now, mixed $choice = null ): array {

			return self::serialized( $appData, (string) $address['key'], static function() use ( &$appData, $event, $address, $person, $locale, $now, $choice ): array { return self::giveStep( $appData, $event, $address, $person, $locale, $now, $choice ); } );
		}

		/**
		 *	The step of give(), alone for its address
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *	@param		array 		$address
		 *	@param		array 		$person
		 *	@param		string		$locale
		 *	@param		int				$now
		 *	@param		mixed			$choice
		 *
		 *	@return 	array
		 */
		private static function giveStep( array &$appData, array $event, array $address, array $person, string $locale, int $now, mixed $choice ): array {

			$fresh = Store::get( $appData, (string) $event['uid'] );

			if( $fresh === null || in_array( $fresh['state'], [ 'open', 'full' ], true ) === false )
				return [ 'status' => 'closed' ];

			$known = self::live( $appData, (int) $fresh['id'], (string) $address['key'] );

			// An address that is live and finished is taken; a person that asked for a link and was not finished is the owner's to finish: the row is taken over
			if( $known !== null && $known['state'] !== 'pending' )
				return [ 'status' => 'taken', 'registration' => $known ];

			$decided = self::client( $appData, (string) $address['email'], $choice );

			if( isset( $decided['ambiguous'] ) === true )
				return [ 'status' => 'ambiguous', 'clients' => $decided['ambiguous'] ];

			$client = $decided['client'];
			$existing = $client !== null;

			if( $client === null ) {

				$made = Persons::make( $appData, (string) $address['email'], $person );

				if( is_string( $made ) === true )
					return [ 'status' => 'client', 'error' => $made ];

				$client = $made;
			}

			try {
				$result = Store::transaction( $appData, static function( \PDO $pdo ) use ( $event, $address, $person, $locale, $now, $client, $existing ): array {

					self::purge( $pdo, $now );

					$event = self::fresh( $pdo, (int) $event['id'] );

					if( in_array( $event['state'], [ 'open', 'full' ], true ) === false )
						return [ 'status' => 'closed' ];

					$found = $pdo->prepare( 'SELECT * FROM workshop_registrations WHERE event_id = :event AND email_key = :key AND state <> \'cancelled\'' );
					$found->execute( [ 'event' => $event['id'], 'key' => $address['key'] ] );
					$row = $found->fetch();

					if( is_array( $row ) === true && $row['state'] !== 'pending' )
						return [ 'status' => 'taken', 'registration' => $row ];

					$seat = self::seat( $pdo, $event );

					$values = [
						'seat' => $seat['state'], 'queue' => $seat['queue'], 'client' => $client['id'], 'now' => $now,
						'name' => (string) ( $person['name'] ?? '' ), 'company' => (string) ( $person['company'] ?? '' ), 'street' => (string) ( $person['street'] ?? '' ),
						'zip' => (string) ( $person['zip'] ?? '' ), 'city' => (string) ( $person['city'] ?? '' ), 'country' => (string) ( $person['country'] ?? '' ),
					];

					if( is_array( $row ) === true ) {

						$pdo->prepare( 'UPDATE workshop_registrations SET state = :seat, queue = :queue, name = :name, company = :company, street = :street, zip = :zip, city = :city, country = :country, client_id = :client,
							created_by = \'owner\', completed_at = :now, updated_at = :now WHERE id = :id' )->execute( $values + [ 'id' => $row['id'] ] );
						$id = (int) $row['id'];
					}
					else {

						$pdo->prepare( 'INSERT INTO workshop_registrations ( uid, event_id, client_id, email_key, email, name, company, street, zip, city, country, state, queue, locale, created_by, created_at, completed_at, updated_at )
							VALUES ( :uid, :event, :client, :key, :email, :name, :company, :street, :zip, :city, :country, :seat, :queue, :locale, \'owner\', :now, :now, :now )' )
							->execute( $values + [ 'uid' => Store::uid(), 'event' => $event['id'], 'key' => $address['key'], 'email' => $address['email'], 'locale' => $locale ] );
						$id = (int) $pdo->lastInsertId();
					}

					self::balance( $pdo, (int) $event['id'] );
					self::extend( $pdo, $id, $event, $seat['state'], $now );
					$token = self::issue( $pdo, $id, $event, $seat['state'], $now, true );
					$load = $pdo->prepare( 'SELECT * FROM workshop_registrations WHERE id = :id' );
					$load->execute( [ 'id' => $id ] );

					return [ 'status' => 'done', 'seat' => $seat['state'], 'registration' => (array) $load->fetch(), 'token' => $token, 'event' => $event, 'created' => $existing === false ];
				} );

				return self::madeBy( $result, $existing === false ? $client : null );
			}
			catch( \PDOException $e ) {

				if( self::refusedKey( $e ) === true )
					return [ 'status' => 'client_gone' ];

				throw $e;
			}
		}

		/**
		 *	Give a seat back: the registration becomes cancelled, and a seat it held goes to the first of the waiting in the same transaction. A registration that is cancelled already, or does not exist, changes nothing
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *	@param		string		$by						participant or owner
		 *	@param		int				$now
		 *	@param		int|null	$until				The latest moment a cancellation is taken (seconds), null for none: asked inside the transaction, against the row as it is then
		 *
		 *	@return 	array											[ 'status' => done | settled (it was cancelled already) | late (past $until), 'registration' => the row as it was, 'promoted' => the rows that moved up, each with a token for its mail ]
		 */
		public static function cancel( array &$appData, int $id, string $by, int $now, ?int $until = null ): array {

			return Store::transaction( $appData, static function( \PDO $pdo ) use ( $id, $by, $now, $until ): array {

				self::purge( $pdo, $now );

				$load = $pdo->prepare( 'SELECT * FROM workshop_registrations WHERE id = :id' );
				$load->execute( [ 'id' => $id ] );
				$row = $load->fetch();

				if( is_array( $row ) === false || $row['state'] === 'cancelled' )
					return [ 'status' => 'settled', 'registration' => is_array( $row ) === true ? $row : [], 'promoted' => [] ];

				if( $until !== null && $now > $until )
					return [ 'status' => 'late', 'registration' => $row, 'promoted' => [] ];

				$pdo->prepare( 'UPDATE workshop_registrations SET state = \'cancelled\', queue = NULL, attended_at = NULL, attended_by = NULL, cancelled_at = :now, cancelled_by = :by, updated_at = :now WHERE id = :id' )
					->execute( [ 'now' => $now, 'by' => $by, 'id' => $id ] );

				return [ 'status' => 'done', 'registration' => $row, 'promoted' => self::rebalance( $pdo, self::fresh( $pdo, (int) $row['event_id'] ), $now ) ];
			} );
		}

		/**
		 *	Move a person of the waiting list into a seat whether one is free or not (the owner decides; the event may then have more confirmed than seats), in one transaction
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id						The registration
		 *	@param		int				$now
		 *
		 *	@return 	array|null								The registration as it was and a token for its mail; null where it was not waiting any more or its event takes no one
		 */
		public static function promote( array &$appData, int $id, int $now ): ?array {

			return Store::transaction( $appData, static function( \PDO $pdo ) use ( $id, $now ): ?array {

				$load = $pdo->prepare( 'SELECT * FROM workshop_registrations WHERE id = :id' );
				$load->execute( [ 'id' => $id ] );
				$row = $load->fetch();

				if( is_array( $row ) === false || $row['state'] !== 'waiting' )
					return null;

				$event = self::fresh( $pdo, (int) $row['event_id'] );

				if( in_array( $event['state'], [ 'open', 'full' ], true ) === false )
					return null;

				$pdo->prepare( 'UPDATE workshop_registrations SET state = \'confirmed\', queue = NULL, updated_at = :now WHERE id = :id AND state = \'waiting\'' )->execute( [ 'now' => $now, 'id' => $id ] );
				self::extend( $pdo, $id, $event, 'confirmed', $now );
				$token = self::issue( $pdo, $id, $event, 'confirmed', $now, true );
				self::balance( $pdo, (int) $event['id'] );

				return [ 'registration' => $row, 'token' => $token ];
			} );
		}

		/**
		 *	Fill the seats that are free with the waiting, in the order of the queue, and set the state of the event by the seats. Inside a transaction; the caller mails the people that moved up
		 *
		 *	@param		\PDO			$pdo
		 *	@param		array 		$event
		 *	@param		int				$now
		 *
		 *	@return 	array											The rows that moved up, each with a token (key token) for the mail
		 */
		public static function rebalance( \PDO $pdo, array $event, int $now ): array {

			$promoted = [];
			$event = self::fresh( $pdo, (int) $event['id'] );

			// An event that is cancelled or closed keeps its waiting list as it is: nobody moves up into an event that will not take place
			if( in_array( $event['state'], [ 'open', 'full' ], true ) === true ) {

				while( true ) {

					$free = Rules::free( $event['capacity'] === null ? null : (int) $event['capacity'], self::confirmed( $pdo, (int) $event['id'] ) );

					if( $free !== null && $free < 1 )
						break;

					$next = $pdo->prepare( 'SELECT * FROM workshop_registrations WHERE event_id = :event AND state = \'waiting\' ORDER BY queue, id LIMIT 1' );
					$next->execute( [ 'event' => $event['id'] ] );
					$row = $next->fetch();

					if( is_array( $row ) === false )
						break;

					$pdo->prepare( 'UPDATE workshop_registrations SET state = \'confirmed\', queue = NULL, updated_at = :now WHERE id = :id' )->execute( [ 'now' => $now, 'id' => $row['id'] ] );
					$row['state'] = 'confirmed';
					self::extend( $pdo, (int) $row['id'], $event, 'confirmed', $now );
					$row['token'] = self::issue( $pdo, (int) $row['id'], $event, 'confirmed', $now, true );
					$promoted[] = $row;
				}
			}

			self::balance( $pdo, (int) $event['id'] );

			return $promoted;
		}

		/**
		 *	Set the state of an event by its seats: open with the last confirmed seat taken becomes full, full with a seat free becomes open. An event without a limit is open, and an event in any other state is left alone
		 *
		 *	@param		\PDO			$pdo
		 *	@param		int				$eventId
		 *
		 *	@return 	string										The state the event has
		 */
		public static function balance( \PDO $pdo, int $eventId ): string {

			$event = self::fresh( $pdo, $eventId );

			if( in_array( $event['state'], [ 'open', 'full' ], true ) === false )
				return (string) $event['state'];

			$free = Rules::free( $event['capacity'] === null ? null : (int) $event['capacity'], self::confirmed( $pdo, $eventId ) );
			$state = $free !== null && $free < 1 ? 'full' : 'open';

			if( $state !== $event['state'] )
				$pdo->prepare( 'UPDATE workshop_events SET state = :state, updated_at = :now WHERE id = :id AND state IN ( \'open\', \'full\' )' )->execute( [ 'state' => $state, 'now' => time(), 'id' => $eventId ] );

			return $state;
		}

		/**
		 *	The place a person gets now: confirmed while a seat is free and nobody waits, else waiting at the end of the queue. Called in a transaction, before the write
		 *
		 *	@param		\PDO			$pdo
		 *	@param		array 		$event
		 *
		 *	@return 	array											state and queue
		 */
		private static function seat( \PDO $pdo, array $event ): array {

			$free = Rules::free( $event['capacity'] === null ? null : (int) $event['capacity'], self::confirmed( $pdo, (int) $event['id'] ) );
			$waiting = (int) $pdo->query( 'SELECT COUNT(*) FROM workshop_registrations WHERE event_id = '. (int) $event['id']. ' AND state = \'waiting\'' )->fetchColumn();

			if( ( $free === null || $free > 0 ) && $waiting === 0 )
				return [ 'state' => 'confirmed', 'queue' => null ];

			return [ 'state' => 'waiting', 'queue' => (int) $pdo->query( 'SELECT COALESCE( MAX( queue ), 0 ) + 1 FROM workshop_registrations' )->fetchColumn() ];
		}

		/**
		 *	@param		\PDO			$pdo
		 *	@param		int				$eventId
		 *
		 *	@return 	int												The confirmed registrations of an event
		 */
		private static function confirmed( \PDO $pdo, int $eventId ): int {

			return (int) $pdo->query( 'SELECT COUNT(*) FROM workshop_registrations WHERE event_id = '. $eventId. ' AND state = \'confirmed\'' )->fetchColumn();
		}

		/**
		 *	@param		\PDO			$pdo
		 *	@param		int				$eventId
		 *
		 *	@return 	array											The event as it is in the transaction
		 */
		public static function fresh( \PDO $pdo, int $eventId ): array {

			$event = $pdo->prepare( 'SELECT * FROM workshop_events WHERE id = :id' );
			$event->execute( [ 'id' => $eventId ] );

			return (array) $event->fetch();
		}
	}
}

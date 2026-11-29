<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\CrmWorkshops\Store	see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules\CrmWorkshops {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Store							The events as rows of the table workshop_events: read, made, changed, copied, deleted, and the transaction the writes of the package run in. A change is one statement that
	 *										names the state it expects (a state is changed from the state the page saw, a save is refused for an event
	 *										that is closed meanwhile, a delete takes a draft only), so that two requests at once do not undo each other.
	 *										The rules of what a field may hold are Rules'; this class keeps what it is handed. A failure is a
	 *										\PDOException the caller answers.
	 *
	 *										The uid is the key of the public address of an event: 16 characters of a-z and 2-7 from 10 random bytes (80
	 *										bits), made once when the event is made and never changed with the title - and not to be guessed from the
	 *										ones before it.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Store {

		// What a uid looks like
		public const string UID_PATTERN = '/^[a-z2-7]{16}$/D';

		// The fields a save and a copy write
		private const array FIELDS = [ 'title', 'description', 'price_cents', 'location', 'starts_at', 'ends_at', 'capacity', 'signup_until', 'cancel_until', 'terms', 'image_alt' ];

		/**
		 *	A new uid: 10 random bytes in the letters a-z and the digits 2-7
		 *
		 *	@return 	string
		 */
		public static function uid(): string {

			$alphabet = 'abcdefghijklmnopqrstuvwxyz234567';
			$bits = '';

			foreach( str_split( random_bytes( 10 ) ) as $byte )
				$bits .= str_pad( decbin( ord( $byte ) ), 8, '0', STR_PAD_LEFT );

			$uid = '';

			foreach( str_split( $bits, 5 ) as $chunk )
				$uid .= $alphabet[bindec( $chunk )];

			return $uid;
		}

		/**
		 *	Every event
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											The rows
		 */
		public static function all( array &$appData ): array {

			return \Nino\Modules\Crm\Db::rows( $appData, 'SELECT * FROM workshop_events ORDER BY id' );
		}

		/**
		 *	One event
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$uid
		 *
		 *	@return 	array|null								The row; null for a uid that is none or that nobody has
		 */
		public static function get( array &$appData, string $uid ): ?array {

			return preg_match( self::UID_PATTERN, $uid ) === 1 ? \Nino\Modules\Crm\Db::row( $appData, 'SELECT * FROM workshop_events WHERE uid = :uid', [ 'uid' => $uid ] ) : null;
		}

		/**
		 *	Make an event as a draft
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$values				Checked by Rules::fields()
		 *	@param		string		$timezone			The zone the moments were read in
		 *	@param		string|null	$copiedFrom		The uid of the event this is the copy of
		 *
		 *	@return 	array											The row
		 */
		public static function insert( array &$appData, array $values, string $timezone, ?string $copiedFrom = null ): array {

			$now = time();

			for( $try = 0; $try < 5; $try++ ) {

				$uid = self::uid();

				try {
					\Nino\Modules\Crm\Db::exec( $appData, 'INSERT INTO workshop_events ( uid, title, description, price_cents, location, starts_at, ends_at, timezone, capacity, signup_until, cancel_until, state, terms, image, image_alt, copied_from, created_at, updated_at )
						VALUES ( :uid, :title, :description, :price_cents, :location, :starts_at, :ends_at, :timezone, :capacity, :signup_until, :cancel_until, \'draft\', :terms, \'\', :image_alt, :copied_from, :now, :now )',
						[ 'uid' => $uid, 'timezone' => $timezone, 'copied_from' => $copiedFrom, 'now' => $now ] + self::bind( $values ) );
				}
				catch( \PDOException $e ) {

					// A uid that is taken is made again; anything else is the caller's
					if( $try < 4 && str_contains( $e->getMessage(), 'workshop_events.uid' ) === true )
						continue;

					throw $e;
				}

				return (array) self::get( $appData, $uid );
			}

			throw new \RuntimeException( 'No free uid' );
		}

		/**
		 *	Save the fields of an event whose fields may change
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$uid
		 *	@param		array 		$values				Checked by Rules::fields(), in the zone of the event - which is not changed here: an event keeps the zone it was made in
		 *
		 *	@return 	bool											Whether the event is there and was not closed or cancelled
		 */
		public static function update( array &$appData, string $uid, array $values ): bool {

			return \Nino\Modules\Crm\Db::exec( $appData, 'UPDATE workshop_events SET title = :title, description = :description, price_cents = :price_cents, location = :location, starts_at = :starts_at, ends_at = :ends_at, capacity = :capacity,
				signup_until = :signup_until, cancel_until = :cancel_until, terms = :terms, image_alt = :image_alt, updated_at = :now
				WHERE uid = :uid AND state IN ( \'draft\', \'open\', \'full\' )', [ 'uid' => $uid, 'now' => time() ] + self::bind( $values ) ) === 1;
		}

		/**
		 *	Change the state of an event from the state the caller saw
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$uid
		 *	@param		string		$from
		 *	@param		string		$to
		 *
		 *	@return 	bool											Whether the event was in $from and is in $to now
		 */
		public static function move( array &$appData, string $uid, string $from, string $to ): bool {

			return \Nino\Modules\Crm\Db::exec( $appData, 'UPDATE workshop_events SET state = :to, updated_at = :now WHERE uid = :uid AND state = :from', [ 'uid' => $uid, 'from' => $from, 'to' => $to, 'now' => time() ] ) === 1;
		}

		/**
		 *	Set the banner of an event: the file of the largest size and the text for those who cannot see it
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$uid
		 *	@param		string		$from					The file the event has now ('' for none): the picture is only set while it is
		 *	@param		string		$image				The file; '' takes the banner off
		 *
		 *	@return 	bool											Whether the event was there, open to change and had $from
		 */
		public static function setImage( array &$appData, string $uid, string $from, string $image ): bool {

			return \Nino\Modules\Crm\Db::exec( $appData, 'UPDATE workshop_events SET image = :image, updated_at = :now WHERE uid = :uid AND image = :from AND state IN ( \'draft\', \'open\', \'full\' )', [ 'uid' => $uid, 'from' => $from, 'image' => $image, 'now' => time() ] ) === 1;
		}

		/**
		 *	Delete a draft
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$uid
		 *
		 *	@return 	bool											Whether it was a draft that was there
		 */
		public static function delete( array &$appData, string $uid ): bool {

			return \Nino\Modules\Crm\Db::exec( $appData, 'DELETE FROM workshop_events WHERE uid = :uid AND state = \'draft\'', [ 'uid' => $uid ] ) === 1;
		}

		/**
		 *	Delete an event whatever its state: the undoing of a copy that could not be finished, never a request
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$uid
		 *
		 *	@return 	void
		 */
		public static function discard( array &$appData, string $uid ): void {

			\Nino\Modules\Crm\Db::exec( $appData, 'DELETE FROM workshop_events WHERE uid = :uid', [ 'uid' => $uid ] );
		}

		/**
		 *	Run steps as one: BEGIN IMMEDIATE, the callback, COMMIT - a failure rolls back and is thrown again. What a step reads inside it is what it writes into: the write lock is taken before the first read,
		 *	so that two requests that count the seats of an event are one after the other. A step opens no transaction of its own and calls nothing of the core that does (Clients::add() is one), and it hands
		 *	nothing to the outbox: a mail is queued after the commit
		 *
		 *	@param		array 		&$appData
		 *	@param		callable	$steps				( \PDO $pdo ): mixed
		 *
		 *	@return 	mixed											What the callback answers
		 *
		 *	@throws		\PDOException							The database refuses
		 */
		public static function transaction( array &$appData, callable $steps ): mixed {

			$pdo = \Nino\Modules\Crm\Db::pdo( $appData );
			$pdo->exec( 'BEGIN IMMEDIATE' );

			try {
				$answer = $steps( $pdo );
				$pdo->exec( 'COMMIT' );

				return $answer;
			}
			catch( \Throwable $e ) {

				if( $pdo->inTransaction() === true )
					$pdo->exec( 'ROLLBACK' );

				throw $e;
			}
		}

		/**
		 *	The fields of the statements as parameters
		 *
		 *	@param		array 		$values				All of FIELDS, as Rules::fields() answers them
		 *
		 *	@return 	array
		 */
		private static function bind( array $values ): array {

			return array_intersect_key( $values, array_flip( self::FIELDS ) );
		}
	}
}

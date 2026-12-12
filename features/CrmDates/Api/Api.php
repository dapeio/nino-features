<?php
declare(strict_types=1);

namespace Nino\Modules\CrmDates {

	/**
	 *	Api		The actions of the dates behind the endpoint of the CRM (/crm/api, entered with Api::add() under the key of the package): what the page Dates, the tab of the card of a client and the tile
	 *						of the overview read, and the things the owner does with a date.
	 *
	 *						crm-dates/list		the dates of all clients, or of one (client: its id), a number of days ahead (days, 60 by default): upcoming, past and unreadable (the dates whose start is no moment), and
	 *															where all clients are asked for the elements that carry the group of a client and are nobody's (unassigned), the state of the type, the zone the times are read in,
	 *															the moment of the site and what the account may do (can)
	 *						crm-dates/get			one date of a client with its place, its words as plain lines and its link (id: the name of the element)
	 *						crm-dates/save		make a date (no id) or change one (id): client (the id of a client), title, start, end (Y-m-dTH:i; end is '' for none), place and text (plain lines; left out, the words
	 *															of the date stay as they are). Only what differs from what the date holds in the native language is written, and where nothing does nothing is. A change of a date may carry was, what
	 *															each field held when the form read it (client as the id of the client, title, start, end, place, text as plain lines): a field that differs from was is the one the person
	 *															changed and is written, one that equals was is not, and a field that another window changed since - what the date holds is not was - is refused, 409 crm_dates_edit_changed
	 *															with stored (the date as it stands) and changed (the fields). Without was a field is written where it differs from what the date holds
	 *						crm-dates/delete	delete a date (id; was, the date as the form read it: where another window changed it since, nothing is deleted - 409 crm_dates_delete_changed)
	 *						crm-dates/adopt		dates that carry the group of a client and are nobody's, for one group (group): deleted (mode delete; confirm is the group, typed by the owner and compared here - nothing fills it in) or given to the
	 *															client that has the group today (mode assign; client is that client's number and count the number of dates, as the dialog the owner confirmed named them, and they are
	 *															compared here: 409 crm_dates_changed where they are not what is there; a client that is switched off gets none). Deleting names the number of dates too (count), and it is
	 *															compared the same way. The group is compared without the difference of capitals
	 *						crm-dates/tidy		take the rows away whose element is not there (older than ten minutes; count is how many the owner was shown, compared here: 409 crm_dates_changed). Nothing takes them by itself
	 *
	 *						A date is one of a client and only so: it is a row of the table of the package that names it for that client AND an element whose group is the group of that client. A name that is
	 *						the element of another group, of none, of a client that is not there or of one whose row is another's answers 404 as a name that is not there does - the actions are no editor for the
	 *						type, and the Elements panel stays the place of every other date. The elements are written through the kernel (\Nino\Elements), under the permission of the panel and the scoped rights
	 *						it holds for the type (\Nino\Elements::rights()), field by field, so that an account that may not add, change a field or delete is refused here as
	 *						it is there; what is written is what the panel writes. What an action is posted is read with Values::posted() of the core and the guard of every action is its Values::permit(): the two calls the core declares for a package. Where the type is not whole (state()) nothing is read, written or deleted and the answer says why, in a code of its own for each state.
	 *
	 *	@package						Dape/Nino
	 */
	class Api {

		/**	The key of the package: the actions are named by it	*/
		public const string KEY = 'crm-dates';

		/**	The permission of the panel the elements are written through	*/
		public const string ELEMENTS = '/_admin/elements/manage';

		// The fields this package writes; the right to change each is asked as the panel asks it
		private const array FIELDS = [ 'title', 'start', 'end', 'place', 'text', 'group' ];

		// The fields of a date that a form reads and sends back as was: what a save compares with what the date holds and a delete compares as a whole
		private const array STAMP = [ 'client', 'title', 'start', 'end', 'place', 'text' ];

		/**
		 *	@return 	array											action => [ class, method ]
		 */
		public static function actions(): array {

			return [
				self::KEY. '/list' => [ self::class, 'apiList' ],
				self::KEY. '/get' => [ self::class, 'apiGet' ],
				self::KEY. '/save' => [ self::class, 'apiSave' ],
				self::KEY. '/delete' => [ self::class, 'apiDelete' ],
				self::KEY. '/adopt' => [ self::class, 'apiAdopt' ],
				self::KEY. '/tidy' => [ self::class, 'apiTidy' ],
			];
		}

		/**
		 *	The dates, by the filters: client (the id of a client) and days (how many days ahead, 1 to 3660, 60 by default)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiList( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request, false ) === false )
				return;

			$data = \Nino\Modules\Crm\Values::posted();
			$days = $data['days'] ?? Dates::AHEAD;

			if( ( array_key_exists( 'client', $data ) === true && is_string( $data['client'] ) === false ) || is_int( $days ) === false || $days < 1 || $days > Dates::MOST ) {
				\Nino\Http::fail( $request, 400, 'the filter is not valid', 'crm_dates_format' );
				return;
			}

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data, $days ): void {

				$client = null;
				$found = null;

				// The dates of all the clients are asked for by leaving the filter out: a client that is named is one, and an empty name is none
				if( array_key_exists( 'client', $data ) === true ) {

					$found = preg_match( '/^[1-9][0-9]{0,9}$/D', $data['client'] ) === 1 ? \Nino\Modules\Crm\Clients::get( $appData, (int) $data['client'] ) : null;

					if( $found === null ) {
						\Nino\Http::fail( $request, 404, 'there is no such client', 'crm_dates_client_unknown', [], 'client' );
						return;
					}

					$client = (int) $found['id'];
				}

				$list = Dates::list( $appData, $client, $days );
				$unassigned = $client === null && is_string( $list ) === false ? Dates::unassigned( $appData ) : [];
				$lonely = $client === null && is_string( $list ) === false ? Dates::lonely( $appData ) : [];

				\Nino\Http::ok( $request, self::context( $appData ) + ( is_string( $list ) === true ? [ 'upcoming' => [], 'past' => [], 'unreadable' => [] ] : $list ) + [ 'unassigned' => is_string( $unassigned ) === true ? [] : array_map( static function( array $one ) use ( &$appData ): array {

					$owner = \Nino\Modules\Crm\Clients::ofGroup( $appData, $one[0] );

					return [ 'group' => $one[0], 'count' => count( $one[1] ), 'client' => $owner === null ? null : [ 'id' => (int) $owner['id'], 'number' => (string) $owner['number'], 'title' => (string) $owner['title'], 'active' => $owner['active'] === true ] ];
				}, $unassigned ), 'lonely' => is_array( $lonely ) === true ? count( $lonely ) : 0 ] );
			}, true );
		}

		/**
		 *	One date of a client: id (the name of the element)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiGet( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request, false ) === false )
				return;

			$data = \Nino\Modules\Crm\Values::posted();

			if( is_string( $data['id'] ?? null ) === false ) {
				\Nino\Http::fail( $request, 400, 'the name of the date is not valid', 'crm_dates_format', [], 'id' );
				return;
			}

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				$date = Dates::get( $appData, $data['id'] );

				if( is_string( $date ) === true ) {
					self::unreadable( $request, $date );
					return;
				}

				if( $date === null ) {
					\Nino\Http::fail( $request, 404, 'there is no such date', 'crm_dates_unknown', [], 'id' );
					return;
				}

				\Nino\Http::ok( $request, self::context( $appData ) + [ 'date' => $date ] );
			}, true );
		}

		/**
		 *	Make a date, or change one of a client. The fields are checked before anything is written; the group of the date is the group of the client chosen.
		 *
		 *	Against the deletion of a client the result is always one of two orders, and the code tells which by what the key on the client and the lock of the type say:
		 *	- A date made, or given to another client (the row is written first, with a key on the client): the deletion of that client came first when the key refuses the row - nothing was touched, the answer is 409 and
		 *	  the date is as it was (crm_dates_client_gone for a date that was not made, crm_dates_client_gone_changed for one that stays where it was). Otherwise the row stands and the deletion of the client comes
		 *	  after it, takes the row in its transaction - it reads its names there, so it has this one - and the element after it: the date was the client's and goes with it. The write of the element is made under
		 *	  the lock of the type after a look at the file; where the element is gone the answer is 409 crm_dates_client_gone_removed when the client is gone, and 404 where it is not (another hand deleted it); where it
		 *	  was written and the client is gone, the element is deleted here if the deletion has not taken it (crm_dates_client_gone_removed, or crm_dates_client_gone for a date that was made).
		 *	- A date changed where it is (no row is written): the deletion came first when the look at the file under the lock finds no element - 409 crm_dates_client_gone_removed where the client is gone -, or after the write -
		 *	  the same answer, and the element is deleted here if it is still there. A date that another hand deleted is 404 and nothing is written: the write of the kernel makes an element that is not there, and the
		 *	  lock is let go by the write itself, so nothing is held after it and nothing is taken back once it has been written.
		 *
		 *	Against a second save of the same date the result is one of two orders, and the stamp (was) tells which: the field a form changed is written where the date still holds what the form read, and the comparison is made twice -
		 *	on the date as this request reads it (the answer is then 409 crm_dates_edit_changed before anything is touched), and under the lock of the type, against the file as locked, by the write of the kernel
		 *	(\Nino\Elements::save() with its option was: a second save that is between the look and the write is refused there, the row of a moved date is put back and nothing is written). A date that moves to another client
		 *	is moved by one statement that changes the row only where it still names the client the form read; where it names another, nothing was touched and the answer is the same 409. A field the form did not change is never written, so
		 *	that what another window changed in it stays. The first of two saves that carry the same was is written, the second is refused and the date is as the first left it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiSave( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request, true ) === false )
				return;

			$read = self::read( $request, \Nino\Modules\Crm\Values::posted() );

			if( $read === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $read ): void {

				$state = Dates::state( $appData );

				if( $state !== 'ok' ) {
					self::unreadable( $request, $state );
					return;
				}

				$id = $read['id'];
				$before = $id === '' ? null : Dates::get( $appData, $id );

				if( is_string( $before ) === true ) {
					self::unreadable( $request, $before );
					return;
				}

				if( $id !== '' && $before === null ) {
					\Nino\Http::fail( $request, 404, 'there is no such date', 'crm_dates_unknown', [], 'id' );
					return;
				}

				$chosen = preg_match( '/^[1-9][0-9]{0,9}$/D', $read['client'] ) === 1 ? \Nino\Modules\Crm\Clients::get( $appData, (int) $read['client'] ) : null;

				if( $chosen === null ) {
					\Nino\Http::fail( $request, 400, 'the client is none', 'crm_dates_client_unknown', [], 'client' );
					return;
				}

				// The form changed the client where it chose another than the one it read; with no stamp, where it chose another than the date has
				$was = $id === '' ? null : $read['was'];
				$edits = $was === null || isset( $was['client'] ) === false || $read['client'] !== $was['client'];
				$moves = $before === null || ( $edits === true && $before['client_id'] !== (int) $chosen['id'] );

				// A date that stays where it is has the client it has, whatever the form chose: a form that did not change the client does not send the date back to the one it read
				$client = $moves === false ? \Nino\Modules\Crm\Clients::get( $appData, $before['client_id'] ) : $chosen;

				if( $client === null ) {
					\Nino\Http::fail( $request, 404, 'there is no such date', 'crm_dates_unknown', [], 'id' );
					return;
				}

				$group = Dates::groupOf( $client );

				// A date is made for a client that is on, and moved to one; one that stays with the client it has is changed whether or not the client is switched on
				if( $moves === true && $client['active'] !== true ) {
					\Nino\Http::fail( $request, 400, 'the client is switched off', 'crm_dates_client_off', [], 'client' );
					return;
				}

				if( self::moments( $appData, $request, $read ) === null )
					return;

				// What differs from what the date holds in the native language, the language the form shows and this writes: the rest is not written, and a date that changes nothing is not touched.
				// With a stamp a field is the form's where it differs from what the form read; it is written where the date still holds what the form read, and it is another window's change - refused - where it does not
				$new = [ 'title' => $read['title'], 'start' => $read['start'], 'end' => $read['end'], 'place' => $read['place'] ];
				$fields = [];
				$changed = [];
				$stamp = [];
				$raw = $before === null || $was === null ? [] : (array) Dates::element( $appData, $id );

				if( $moves === true && $before !== null && $was !== null && isset( $was['client'] ) === true && (string) $before['client_id'] !== $was['client'] )
					$changed[] = 'client';

				foreach( $new as $field => $value ) {

					if( $before === null )
						$fields[$field] = $value;
					elseif( $was === null || isset( $was[$field] ) === false ) {

						if( $before[$field] !== $value )
							$fields[$field] = $value;
					}
					elseif( $value !== $was[$field] ) {

						if( $before[$field] === $was[$field] ) {
							$fields[$field] = $value;
							$stamp[$field] = is_scalar( $raw[$field] ?? null ) === true ? (string) $raw[$field] : '';
						}
						elseif( $before[$field] !== $value )
							$changed[] = $field;
					}
				}

				if( $read['text'] !== null ) {

					$text = \Nino\Html::sanitizeHtml( Dates::paragraphs( $appData, $read['text'] ), \Nino\Html::fieldFormat( \Nino\Elements::getElementModel( $appData, Dates::TYPE )['text'] ?? [] ) );
					$plain = Dates::plain( $text );

					if( $before === null )
						$fields['text'] = $text;
					elseif( $was === null || isset( $was['text'] ) === false ) {

						if( $plain !== $before['text'] )
							$fields['text'] = $text;
					}
					elseif( $plain !== $was['text'] ) {

						if( $before['text'] === $was['text'] ) {
							$fields['text'] = $text;
							$stamp['text'] = is_scalar( $raw['text'] ?? null ) === true ? (string) $raw['text'] : '';
						}
						elseif( $plain !== $before['text'] )
							$changed[] = 'text';
					}
				}

				// The start and the end are one statement, a pair that has to make sense together: a form that changes one of them while another window changed the other would write a pair nobody chose (an end before the
				// start). That is refused as a conflict of both fields. Where the other has not changed, it is written along with the first - with the value it was read with - so that the write of the kernel compares it
				// under the lock as well
				if( $before !== null && $was !== null && isset( $was['start'], $was['end'] ) === true && ( $new['start'] !== $was['start'] ) !== ( $new['end'] !== $was['end'] ) ) {

					$partner = $new['start'] !== $was['start'] ? 'end' : 'start';

					if( $before[$partner] !== $was[$partner] )
						array_push( $changed, 'start', 'end' );
					else {
						$fields[$partner] = $new[$partner];
						$stamp[$partner] = is_scalar( $raw[$partner] ?? null ) === true ? (string) $raw[$partner] : '';
					}
				}

				// Another window changed what this form changed: nothing is touched, and the answer says what stands there
				if( $changed !== [] ) {
					self::refuseChanged( $request, 'crm_dates_edit_changed', (array) $before, $changed );
					return;
				}

				if( $moves === true )
					$fields['group'] = $group;

				if( $before !== null && $fields === [] ) {
					\Nino\Http::ok( $request, self::context( $appData ) + [ 'date' => $before ] );
					return;
				}

				// The panel asks the right to add and then the right to change each field that is posted, for a new element as for one that is changed
				if( ( $before === null && self::rights( $appData )['insert'] === false ) || self::denied( $appData, array_keys( $fields ) ) !== [] ) {
					\Nino\Http::fail( $request, 403, 'not allowed to change the date', 'crm_dates_denied' );
					return;
				}

				$native = \Nino\Locales::getNativeLocale( $appData );
				$uri = $before === null ? self::name( $appData, $read['start'] ) : $id;

				if( $uri === '' ) {
					\Nino\Http::fail( $request, 500, 'the date could not be written', 'crm_dates_failed' );
					return;
				}

				// The row first: an element that is written with no row is nobody's, a row with no element is nothing
				try {
					if( $moves === true ) {

						// A form that read the client of the date moves it from there: the row changes only where it still names that client, in the one statement, so that a second move that came first is not undone
						$guarded = $before !== null && $was !== null && isset( $was['client'] ) === true;
						$wrote = \Nino\Modules\Crm\Db::exec( $appData, 'INSERT INTO '. Dates::TABLE. ' ( name, client_id, created ) VALUES ( :name, :client, :now ) ON CONFLICT( name ) DO UPDATE SET client_id = excluded.client_id'. ( $guarded === true ? ' WHERE '. Dates::TABLE. '.client_id = :was' : '' ),
							[ 'now' => time(), 'name' => $uri, 'client' => (int) $client['id'] ] + ( $guarded === true ? [ 'was' => (int) $was['client'] ] : [] ) );

						if( $guarded === true && $wrote === 0 ) {

							$now = Dates::get( $appData, $uri );
							self::refuseChanged( $request, 'crm_dates_edit_changed', is_array( $now ) === true ? $now : (array) $before, [ 'client' ] );

							return;
						}
					}
				}
				catch( \PDOException $e ) {

					// The key on the client refuses a row for a client that was deleted since it was read
					if( \Nino\Modules\Crm\Clients::get( $appData, (int) $client['id'] ) !== null )
						throw $e;

					// The deletion of the client came first: nothing was touched, the date is as it was
					\Nino\Http::fail( $request, 409, 'the client is not there any more', $id === '' ? 'crm_dates_client_gone' : 'crm_dates_client_gone_changed', [], 'client' );
					return;
				}

				// A date that is changed is written under the lock of the type, after a look at the file under it: the write of the kernel makes an element that is not there, so a date that another request deleted
				// since it was read is not written at all
				$stored = $before === null ? true : Dates::stored( $appData, $uri );

				if( $stored !== true ) {

					if( $moves === true )
						self::restore( $appData, $uri, null );

					// The element is gone: with the client it was given to - whose deletion took the row this save made and the element after it - or by another hand
					if( $stored === false && \Nino\Modules\Crm\Clients::get( $appData, (int) $client['id'] ) === null )
						\Nino\Http::fail( $request, 409, 'the client was deleted, and the date with it', 'crm_dates_client_gone_removed', [], 'client' );
					elseif( $stored === null )
						\Nino\Http::fail( $request, 500, 'the date could not be written', 'crm_dates_failed' );
					else
						\Nino\Http::fail( $request, 404, 'there is no such date', 'crm_dates_unknown', [], 'id' );

					return;
				}

				$sentence = null;
				$answer = [];
				set_error_handler( static function( int $errno, string $message ) use ( &$sentence ): bool {
					$sentence = $message;
					return true;
				} );

				// A date that is changed is written by the save of the kernel, which compares the fields it writes with what the form read (was) under the lock of the type, against the file as locked
				try {
					if( $before === null )
						$written = \Nino\Elements::insertElement( $appData, Dates::TYPE. '/'. $uri, $fields, $native );
					else {
						$answer = \Nino\Elements::save( $appData, ltrim( Dates::TYPE, '/' ), $uri, $native, $fields, $stamp === [] ? [] : [ 'was' => $stamp ] );
						$written = $answer['ok'] === true ? $answer : false;
					}
				}
				finally {
					restore_error_handler();
				}

				if( is_array( $written ) === false ) {

					if( $moves === true )
						self::restore( $appData, $uri, $before );

					// Another window changed a field since this request read the date, between that look and the write: nothing was written, and the file as it was locked is what the answer shows
					if( ( $answer['code'] ?? '' ) === 'elements_changed' ) {

						$owner = \Nino\Modules\Crm\Clients::get( $appData, (int) $before['client_id'] ) ?? $client;
						$named = array_map( 'strval', array_column( (array) $answer['fields'], 'field' ) );

						// The start and the end are named together, as the check before the write names them
						if( array_intersect( $named, [ 'start', 'end' ] ) !== [] )
							array_push( $named, 'start', 'end' );

						self::refuseChanged( $request, 'crm_dates_edit_changed', Dates::shaped( $appData, $uri, array_merge( $raw, (array) ( $answer['stored'] ?? [] ) ), $owner ), $named );

						return;
					}

					if( ( $answer['code'] ?? '' ) === 'elements_unknown' ) {
						\Nino\Http::fail( $request, 404, 'there is no such date', 'crm_dates_unknown', [], 'id' );
						return;
					}

					$refused = \Nino\Elements::refusals( $appData );

					if( $refused !== [] )
						\Nino\Http::fail( $request, 409, (string) $refused[0]['error'], 'crm_dates_vetoed', [ (string) $refused[0]['error'] ] );
					else
						\Nino\Http::fail( $request, 500, $sentence ?? ( ( $answer['code'] ?? '' ) === 'elements_save_failed' ? (string) $answer['error'] : 'the date could not be written' ), 'crm_dates_failed' );

					return;
				}

				$date = Dates::get( $appData, $uri );

				if( is_array( $date ) === false ) {

					// The client was deleted after the row was made: the date was the client's and goes with it. The deletion takes the element after its database step, and where it has not yet, this deletes it
					if( \Nino\Modules\Crm\Clients::get( $appData, (int) $client['id'] ) === null ) {
						self::gone( $appData, $request, $uri, $before === null );
						return;
					}

					\Nino\Http::fail( $request, 500, 'the date could not be read again', 'crm_dates_failed' );
					return;
				}

				\Nino\Modules\Crm\Api::made( $appData, ( $before === null ? 'Made' : 'Changed' ). ' the date '. $uri. ' of client '. $client['number'] );
				\Nino\Http::ok( $request, self::context( $appData ) + [ 'date' => $date ] );
			} );
		}

		/**
		 *	Delete a date of a client: id, and was where the form read the date. A date that another window changed since it was read is not deleted: it is compared on the date as this request reads it and, under the lock of the
		 *	type, by the delete of the kernel (\Nino\Elements::remove() with its option was), and the answer is 409 crm_dates_delete_changed with stored and changed. The element is read once: the comparison with the form
		 *	and the option was of the kernel are made of that one reading, so that a change between two readings is not missed. Two deletes of the same date at the same moment are both 200 (the kernel answers the delete
		 *	of an element that is gone as done, measured), and the date is gone either way; a delete that comes after is 404, as one that has no was
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiDelete( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request, true ) === false )
				return;

			$data = \Nino\Modules\Crm\Values::posted();

			if( is_string( $data['id'] ?? null ) === false ) {
				\Nino\Http::fail( $request, 400, 'the name of the date is not valid', 'crm_dates_format', [], 'id' );
				return;
			}

			$was = self::stamped( $request, $data );

			if( $was === false )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data, $was ): void {

				$date = Dates::get( $appData, $data['id'] );

				if( is_string( $date ) === true ) {
					self::unreadable( $request, $date );
					return;
				}

				if( $date === null ) {
					\Nino\Http::fail( $request, 404, 'there is no such date', 'crm_dates_unknown', [], 'id' );
					return;
				}

				if( self::rights( $appData )['delete'] === false ) {
					\Nino\Http::fail( $request, 403, 'not allowed to delete the date', 'crm_dates_denied' );
					return;
				}

				if( self::erase( $appData, $request, $date['id'], $was, $date ) === false )
					return;

				\Nino\Modules\Crm\Api::made( $appData, 'Deleted the date '. $date['id']. ' of client '. $date['client'] );
				\Nino\Http::ok( $request, self::context( $appData ) );
			} );
		}

		/**
		 *	The elements of a group that carry the group of a client and are nobody's, given to the client that has the group today, or deleted: group, mode (assign or delete) and confirm, which has to be the group
		 *	again. Never by itself, never for a group that is not asked by name, and no element that is a client's is touched
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiAdopt( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request, true ) === false )
				return;

			$data = \Nino\Modules\Crm\Values::posted();
			$group = $data['group'] ?? null;
			$mode = $data['mode'] ?? null;

			if( is_string( $group ) === false || is_string( $mode ) === false || in_array( $mode, [ 'assign', 'delete' ], true ) === false
				|| ( $mode === 'delete' && ( is_string( $data['confirm'] ?? null ) === false || is_int( $data['count'] ?? null ) === false ) ) || ( $mode === 'assign' && ( is_string( $data['client'] ?? null ) === false || is_int( $data['count'] ?? null ) === false ) ) ) {
				\Nino\Http::fail( $request, 400, 'the group and what is done with it are not valid', 'crm_dates_format', [], 'group' );
				return;
			}

			// Deleting is said by typing the group, in capitals or not: the server compares, nothing fills it in
			if( preg_match( \Nino\Modules\Crm\Clients::GROUP, $group ) !== 1 || ( $mode === 'delete' && mb_strtolower( $data['confirm'], 'UTF-8' ) !== $group ) ) {
				\Nino\Http::fail( $request, 400, 'the group is not said as it is', 'crm_dates_confirm', [ $group ], 'group' );
				return;
			}

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $group, $mode, $data ): void {

				$list = Dates::unassigned( $appData );

				if( is_string( $list ) === true ) {
					self::unreadable( $request, $list );
					return;
				}

				$names = null;

				foreach( $list as [ $one, $found ] )
					if( $one === $group )
						$names = $found;

				if( $names === null ) {
					\Nino\Http::fail( $request, 404, 'there are no such dates', 'crm_dates_group_unknown', [], 'group' );
					return;
				}

				if( $mode === 'assign' ) {

					$client = \Nino\Modules\Crm\Clients::ofGroup( $appData, $group );

					if( $client === null ) {
						\Nino\Http::fail( $request, 404, 'there is no client of this group', 'crm_dates_client_unknown', [], 'group' );
						return;
					}

					// A date is not given to a client that is switched off, as a save does not make one for it
					if( $client['active'] !== true ) {
						\Nino\Http::fail( $request, 400, 'the client is switched off', 'crm_dates_client_off', [], 'group' );
						return;
					}

					// What the owner was asked is what is done: the client that has the group today and the number of dates, as the dialog said them
					if( $data['client'] !== (string) $client['number'] || $data['count'] !== count( $names ) ) {
						\Nino\Http::fail( $request, 409, 'the dates or the client are not what the owner was shown', 'crm_dates_changed', [], 'group' );
						return;
					}

					if( ( self::rights( $appData )['update']['group'] ?? false ) === false ) {
						\Nino\Http::fail( $request, 403, 'not allowed to change the group of a date', 'crm_dates_denied' );
						return;
					}

					// One statement for all of them: a client that is deleted while it runs refuses it by the key, and no date is given to anybody - the dates stay as they were, nobody's
					$marks = [];
					$values = [ 'now' => time(), 'client' => (int) $client['id'] ];

					foreach( array_values( $names ) as $at => $name ) {
						$marks[] = '( :n'. $at. ', :client, :now )';
						$values['n'. $at] = $name;
					}

					try {
						\Nino\Modules\Crm\Db::exec( $appData, 'INSERT INTO '. Dates::TABLE. ' ( name, client_id, created ) VALUES '. implode( ', ', $marks ). ' ON CONFLICT( name ) DO UPDATE SET client_id = excluded.client_id', $values );
					}
					catch( \PDOException $e ) {

						if( \Nino\Modules\Crm\Clients::get( $appData, (int) $client['id'] ) !== null )
							throw $e;

						\Nino\Http::fail( $request, 409, 'the client is not there any more', 'crm_dates_assign_gone', [], 'group' );
						return;
					}

					\Nino\Modules\Crm\Api::made( $appData, 'Gave '. count( $names ). ' dates of the group '. $group. ' to client '. $client['number'] );
				}
				else {

					if( $data['count'] !== count( $names ) ) {
						\Nino\Http::fail( $request, 409, 'the dates are not what the owner was shown', 'crm_dates_changed', [], 'group' );
						return;
					}

					if( self::rights( $appData )['delete'] === false ) {
						\Nino\Http::fail( $request, 403, 'not allowed to delete the dates', 'crm_dates_denied' );
						return;
					}

					foreach( $names as $name )
						if( self::erase( $appData, $request, $name ) === false )
							return;

					\Nino\Modules\Crm\Api::made( $appData, 'Deleted '. count( $names ). ' dates of the group '. $group );
				}

				\Nino\Http::ok( $request, self::context( $appData ) + [ 'adopted' => count( $names ), 'mode' => $mode ] );
			} );
		}

		/**
		 *	Take the rows away that name no element: only on the word of the owner, who is shown how many they are
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiTidy( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request, true ) === false )
				return;

			$data = \Nino\Modules\Crm\Values::posted();

			if( is_int( $data['count'] ?? null ) === false || $data['count'] < 1 ) {
				\Nino\Http::fail( $request, 400, 'the number of rows is not valid', 'crm_dates_format', [], 'count' );
				return;
			}

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				// What the surface shows the button for: the right to delete the dates of the type
				if( self::rights( $appData )['delete'] === false ) {
					\Nino\Http::fail( $request, 403, 'not allowed to delete dates', 'crm_dates_denied' );
					return;
				}

				$done = Dates::tidy( $appData, $data['count'] );

				if( $done === 'changed' ) {
					\Nino\Http::fail( $request, 409, 'the rows are not what the owner was shown', 'crm_dates_changed', [], 'count' );
					return;
				}

				if( is_string( $done ) === true ) {
					self::unreadable( $request, $done );
					return;
				}

				\Nino\Modules\Crm\Api::made( $appData, 'Took '. $done. ' rows of dates that are not there away' );
				\Nino\Http::ok( $request, self::context( $appData ) + [ 'tidied' => $done ] );
			} );
		}

		/**
		 *	Delete an element and its row: the element first, so that a row that stays names nothing
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$name
		 *	@param		array|null	$was					What the form read of the date: where it is given, the date is compared with it and the delete of the kernel compares the element, as it was read once, with what the file holds under the lock of the type
		 *	@param		array|null	$date					The date as get() has it, for a delete that has a was
		 *
		 *	@return 	bool											False after the answer that says why not
		 */
		private static function erase( array &$appData, array &$request, string $name, ?array $was = null, ?array $date = null ): bool {

			if( $was !== null && $date !== null )
				return self::eraseRead( $appData, $request, $name, $was, $date );

			$sentence = null;
			set_error_handler( static function( int $errno, string $message ) use ( &$sentence ): bool {
				$sentence = $message;
				return true;
			} );

			try {
				$deleted = \Nino\Elements::deleteElement( $appData, Dates::TYPE. '/'. $name, '*' );
			}
			finally {
				restore_error_handler();
			}

			// A listener that holds a date back answers false and gives no sentence; an error the kernel raised is a failure
			if( $deleted !== true || $sentence !== null ) {

				if( $sentence !== null )
					\Nino\Http::fail( $request, 500, $sentence, 'crm_dates_failed' );
				else
					\Nino\Http::fail( $request, 409, 'the date is held back', 'crm_dates_kept' );

				return false;
			}

			\Nino\Modules\Crm\Db::exec( $appData, 'DELETE FROM '. Dates::TABLE. ' WHERE name = :name', [ 'name' => $name ] );

			return true;
		}

		/**
		 *	Delete an element and its row as the form read it. The element is read once; what the form read is compared with that reading, and the delete of the kernel is given the same reading as the element it is to delete,
		 *	so that a field that another window changed since is a refusal that deletes nothing - between the comparison and the option was there is no second look at the file that could take a change for the state the form read
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$name
		 *	@param		array 		$was					What the form read of the date
		 *	@param		array 		$date					The date as get() has it: the client is the one the row names
		 *
		 *	@return 	bool											False after the answer that says why not
		 */
		private static function eraseRead( array &$appData, array &$request, string $name, array $was, array $date ): bool {

			$type = ltrim( Dates::TYPE, '/' );
			$native = \Nino\Locales::getNativeLocale( $appData );
			$read = \Nino\Elements::read( $appData, $type, $name );
			$owner = \Nino\Modules\Crm\Clients::get( $appData, (int) $date['client_id'] );

			if( $read['ok'] !== true || $owner === null ) {
				\Nino\Http::fail( $request, 404, 'there is no such date', 'crm_dates_unknown', [], 'id' );
				return false;
			}

			$differs = static fn( array $shown ): array => array_keys( array_filter( $was, static fn( string $value, string $field ): bool => Dates::stamp( $shown )[$field] !== $value, ARRAY_FILTER_USE_BOTH ) );
			$shown = Dates::shaped( $appData, $name, (array) ( $read['locales'][$native] ?? [] ) + (array) $read['global'], $owner );
			$changed = $differs( $shown );

			if( $changed !== [] ) {
				self::refuseChanged( $request, 'crm_dates_delete_changed', $shown, $changed );
				return false;
			}

			$answer = \Nino\Elements::remove( $appData, $type, $name, [ 'was' => [ 'global' => $read['global'], 'locales' => $read['locales'] ] ] );

			if( $answer['ok'] === true ) {

				\Nino\Modules\Crm\Db::exec( $appData, 'DELETE FROM '. Dates::TABLE. ' WHERE name = :name', [ 'name' => $name ] );

				return true;
			}

			if( $answer['code'] === 'elements_delete_changed' && is_array( $answer['stored'] ?? null ) === true ) {

				$stored = (array) $answer['stored'];
				$now = Dates::shaped( $appData, $name, (array) ( ( (array) ( $stored['locales'] ?? [] ) )[$native] ?? [] ) + (array) ( $stored['global'] ?? [] ), $owner );

				// A field of the element that the form does not show (the link, another language) is no field of the answer: the date as it stands is shown with none to name
				self::refuseChanged( $request, 'crm_dates_delete_changed', $now, $differs( $now ) );
			}
			elseif( $answer['status'] === 404 )
				\Nino\Http::fail( $request, 404, 'there is no such date', 'crm_dates_unknown', [], 'id' );
			elseif( $answer['code'] === 'elements_save_failed' )
				\Nino\Http::fail( $request, 500, (string) $answer['error'], 'crm_dates_failed' );
			else
				\Nino\Http::fail( $request, 409, 'the date is held back', 'crm_dates_kept' );

			return false;
		}

		/**
		 *	The answer to a save or a delete of a date that another window changed since the form read it: 409 with the date as it stands (stored) and the fields that differ (changed), which the form says to the person
		 *
		 *	@param		array 		&$request
		 *	@param		string		$code
		 *	@param		array 		$stored				The date as get() has it
		 *	@param		array 		$changed			The fields of the form that another window changed
		 *
		 *	@return 	void
		 */
		private static function refuseChanged( array &$request, string $code, array $stored, array $changed ): void {

			\Nino\Http::fail( $request, 409, 'the date was changed since it was read', $code );
			$request['/nino/http/response']['body']['stored'] = $stored;
			$request['/nino/http/response']['body']['changed'] = array_values( array_unique( $changed ) );
		}

		/**
		 *	What a form says it read of a date (was): the values of the fields it showed, as text
		 *
		 *	@param		array 		&$request
		 *	@param		array 		$data
		 *
		 *	@return 	array|false|null					The fields it names; null where it names none; false after the 400 that says it is none that is valid
		 */
		private static function stamped( array &$request, array $data ): array|false|null {

			if( array_key_exists( 'was', $data ) === false || $data['was'] === null )
				return null;

			$was = [];

			if( is_array( $data['was'] ) === false ) {
				\Nino\Http::fail( $request, 400, 'what the form read is a list of the fields', 'crm_dates_format', [], 'was' );
				return false;
			}

			foreach( self::STAMP as $field )
				if( array_key_exists( $field, $data['was'] ) === true ) {

					if( is_string( $data['was'][$field] ) === false ) {
						\Nino\Http::fail( $request, 400, 'the field '. $field. ' of what the form read is not text', 'crm_dates_format', [], 'was' );
						return false;
					}

					$was[$field] = $data['was'][$field];
				}

			return $was === [] ? null : $was;
		}

		/**
		 *	Put a row back as it was where the element could not be written: the row of a date that was made is taken away, the row of one that was moved names the client it had
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$name
		 *	@param		array|null	$before				The date as it was; null for one that was made
		 *
		 *	@return 	void
		 */
		private static function restore( array &$appData, string $name, ?array $before ): void {

			if( $before === null ) {
				\Nino\Modules\Crm\Db::exec( $appData, 'DELETE FROM '. Dates::TABLE. ' WHERE name = :name', [ 'name' => $name ] );
				return;
			}

			// The row may be gone with the client it was moved to; the client it had may be gone too, and then the key refuses a row for it and there is none to put back
			try {
				\Nino\Modules\Crm\Db::exec( $appData, 'INSERT INTO '. Dates::TABLE. ' ( name, client_id, created ) VALUES ( :name, :client, :now ) ON CONFLICT( name ) DO UPDATE SET client_id = excluded.client_id', [ 'now' => time(), 'name' => $name, 'client' => $before['client_id'] ] );
			}
			catch( \PDOException $e ) {

				if( \Nino\Modules\Crm\Clients::get( $appData, (int) $before['client_id'] ) !== null )
					throw $e;
			}
		}

		/**
		 *	The answer of a save whose client was deleted after the row of the date was made: the date was the client's, and it goes with the client - one that was made and one that was changed alike. It is never written
		 *	back and never made anew. Where the element is there the deletion of the client has not yet taken it, and it is deleted here, under the lock of the type; where that does not work the answer is a 500 that
		 *	names the date, with a warning: the date stands with the group of the client that is gone, so it is nobody's and is not public
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$uri
		 *	@param		bool			$made					Whether the save made the date
		 *
		 *	@return 	void
		 */
		private static function gone( array &$appData, array &$request, string $uri, bool $made ): void {

			$outcome = self::takeBack( $appData, $uri );

			// The rows of the client went with it; a row of this date that is left names nothing
			if( $outcome === 'removed' )
				self::restore( $appData, $uri, null );

			if( $outcome === 'stuck' ) {

				trigger_error( 'CrmDates: the date '. $uri. ' of a client that is gone could not be deleted: it stands as the save left it', E_USER_WARNING );
				\Nino\Http::fail( $request, 500, 'the client is not there any more and the date could not be deleted', 'crm_dates_client_gone_stuck', [ $uri ], 'client' );

				return;
			}

			\Nino\Http::fail( $request, 409, 'the client is not there any more', $made === true ? 'crm_dates_client_gone' : 'crm_dates_client_gone_removed', [], 'client' );
		}

		/**
		 *	Delete the element of a date, under the lock of the type: the look at the file and the deletion are one hold of the lock, and what the look finds is what is deleted
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$uri
		 *
		 *	@return 	string										removed (no element is left) or stuck (an element is left that could not be deleted)
		 */
		private static function takeBack( array &$appData, string $uri ): string {

			// What is in the file under the lock, not what this request has read: the request that deleted the client may have taken the element in the meantime
			if( Dates::stored( $appData, $uri ) === false )
				return 'removed';

			// What the kernel says of a write that fails is of no use here: the answer is the state the file is read in afterwards
			set_error_handler( static fn(): bool => true );

			try {
				$deleted = \Nino\Elements::deleteElement( $appData, Dates::TYPE. '/'. $uri, '*' );
			}
			finally {
				restore_error_handler();
			}

			return $deleted === true && Dates::stored( $appData, $uri ) === false ? 'removed' : 'stuck';
		}

		/**
		 *	The guard of every action: the permission of the CRM and, for what writes, the one of the Elements panel - each 403 as the workbench gives it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		bool			$write
		 *
		 *	@return 	bool
		 */
		private static function guard( array &$appData, array &$request, bool $write ): bool {

			if( \Nino\Modules\Crm\Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return false;

			return $write === false || \Nino\Modules\Crm\Values::permit( $appData, $request, self::ELEMENTS ) === true;
		}

		/**
		 *	What every answer carries: the state of the type, the language the words are written in, the moment of the site and the zone the times are read in, and what the account may do - nothing where the type is not whole (state()), whose file is not asked for rights
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array
		 */
		private static function context( array &$appData ): array {

			$state = Dates::state( $appData );

			return [
				'state'		=> $state,
				'native'	=> \Nino\Locales::getNativeLocale( $appData ),
				'now'			=> $state === 'ok' ? \Nino\Modules\Events::now( $appData )->format( 'Y-m-d\TH:i' ) : '',
				'zone'		=> $state === 'ok' ? \Nino\Modules\Events::zone( $appData )->getName() : '',
				'can'			=> $state === 'ok' ? self::can( $appData ) : [ 'insert' => false, 'update' => false, 'delete' => false ],
			];
		}

		/**
		 *	What the account may do with the dates: it holds the permission of the Elements panel and, where that panel is described in detail for it, the scoped right for each thing
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											insert (the right to add and to change every field a new date has), update (every field this package writes) and delete, each a bool
		 */
		public static function can( array &$appData ): array {

			if( \Nino\Auth::checkPermission( $appData, self::ELEMENTS ) === false )
				return [ 'insert' => false, 'update' => false, 'delete' => false ];

			$rights = self::rights( $appData );
			$update = self::denied( $appData, self::FIELDS ) === [];

			return [ 'insert' => $update === true && $rights['insert'], 'update' => $update, 'delete' => $rights['delete'] ];
		}

		/**
		 *	What the account may do with the type of the dates, as the Elements panel asks it: \Nino\Elements::rights(), the scoped rights for adding, deleting and changing each field. The door of the panel is not asked here
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											insert (bool), delete (bool), update (field => bool)
		 */
		private static function rights( array &$appData ): array {

			return \Nino\Elements::rights( $appData, ltrim( Dates::TYPE, '/' ) );
		}

		/**
		 *	The fields of a write that the scoped rights of the Elements panel refuse
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$fields
		 *
		 *	@return 	array											The fields that are refused
		 */
		private static function denied( array &$appData, array $fields ): array {

			$denied = [];
			$update = self::rights( $appData )['update'];

			foreach( $fields as $field )
				if( ( $update[(string) $field] ?? false ) === false )
					$denied[] = (string) $field;

			return $denied;
		}

		/**
		 *	What a post of a save says, checked for its shape and for the text of the fields
		 *
		 *	@param		array 		&$request
		 *	@param		array 		$data
		 *
		 *	@return 	array|null								id, client, title, start, end, place, text (null where it is left out), was (null for none); null after the 400 that says what is wrong
		 */
		private static function read( array &$request, array $data ): ?array {

			foreach( [ 'client', 'title', 'start', 'end', 'place' ] as $field )
				if( is_string( $data[$field] ?? null ) === false ) {
					\Nino\Http::fail( $request, 400, 'the field '. $field. ' is not text', 'crm_dates_format', [], $field );
					return null;
				}

			foreach( [ 'id', 'text' ] as $field )
				if( array_key_exists( $field, $data ) === true && $data[$field] !== null && is_string( $data[$field] ) === false ) {
					\Nino\Http::fail( $request, 400, 'the field '. $field. ' is not text', 'crm_dates_format', [], $field );
					return null;
				}

			$was = self::stamped( $request, $data );

			if( $was === false )
				return null;

			$read = [ 'id' => (string) ( $data['id'] ?? '' ), 'client' => $data['client'], 'title' => trim( $data['title'] ), 'start' => $data['start'], 'end' => $data['end'], 'place' => trim( $data['place'] ), 'text' => isset( $data['text'] ) === true ? $data['text'] : null, 'was' => $was ];

			if( $read['id'] !== '' && preg_match( Dates::ID, $read['id'] ) !== 1 ) {
				\Nino\Http::fail( $request, 404, 'there is no such date', 'crm_dates_unknown', [], 'id' );
				return null;
			}

			if( $read['title'] === '' || mb_strlen( $read['title'], 'UTF-8' ) > Dates::TITLE || Dates::line( $read['title'] ) === false ) {
				\Nino\Http::fail( $request, 400, 'the title is one line of at most '. Dates::TITLE. ' characters', 'crm_dates_title', [ Dates::TITLE ], 'title' );
				return null;
			}

			if( mb_strlen( $read['place'], 'UTF-8' ) > Dates::PLACE || Dates::line( $read['place'] ) === false ) {
				\Nino\Http::fail( $request, 400, 'the place is one line of at most '. Dates::PLACE. ' characters', 'crm_dates_place', [ Dates::PLACE ], 'place' );
				return null;
			}

			if( $read['text'] !== null && ( mb_strlen( $read['text'], 'UTF-8' ) > Dates::TEXT || preg_match( '//u', $read['text'] ) !== 1 || preg_match( '/[\x{0}-\x{8}\x{B}\x{C}\x{E}-\x{1F}\x{7F}-\x{9F}\x{2028}\x{2029}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', $read['text'] ) === 1 ) ) {
				\Nino\Http::fail( $request, 400, 'the words are at most '. Dates::TEXT. ' characters', 'crm_dates_text', [ Dates::TEXT ], 'text' );
				return null;
			}

			return $read;
		}

		/**
		 *	The moments of a save, read in the zone of the site: the start is a moment that exists, so is the end where there is one, and the end is after the start
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		array 		$read
		 *
		 *	@return 	array|null								start and end (\DateTimeImmutable; the end null for none); null after the 400 that says what is wrong
		 */
		private static function moments( array &$appData, array &$request, array $read ): ?array {

			$start = Dates::moment( $appData, $read['start'] );

			if( is_string( $start ) === true ) {
				\Nino\Http::fail( $request, 400, $start === 'gap' ? 'the time does not exist in the zone of the site' : 'the start is no moment', $start === 'gap' ? 'crm_dates_gap' : 'crm_dates_start', [], 'start-time' );
				return null;
			}

			if( $read['end'] === '' )
				return [ 'start' => $start, 'end' => null ];

			$end = Dates::moment( $appData, $read['end'] );

			if( is_string( $end ) === true ) {
				\Nino\Http::fail( $request, 400, $end === 'gap' ? 'the time does not exist in the zone of the site' : 'the end is no moment', $end === 'gap' ? 'crm_dates_gap' : 'crm_dates_end', [], 'end-time' );
				return null;
			}

			if( $end <= $start ) {
				\Nino\Http::fail( $request, 400, 'the end is not after the start', 'crm_dates_end', [], 'end-time' );
				return null;
			}

			return [ 'start' => $start, 'end' => $end ];
		}

		/**
		 *	The name a new date is made under: on, the day it begins and a few letters at random - what the feed serves it by (lower-case letters, digits and hyphens) - that no element has
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$start				Y-m-dTH:i
		 *
		 *	@return 	string										'' where no free name was found
		 */
		private static function name( array &$appData, string $start ): string {

			for( $try = 0; $try < 5; $try++ ) {

				$rest = '';

				while( strlen( $rest ) < 6 )
					$rest .= base_convert( (string) random_int( 0, 35 ), 10, 36 );

				$name = 'on-'. substr( $start, 0, 4 ). substr( $start, 5, 2 ). substr( $start, 8, 2 ). '-'. $rest;

				if( \Nino\Elements::getElement( $appData, Dates::TYPE. '/'. $name, '*' ) === false )
					return $name;
			}

			return '';
		}


		/**
		 *	The answer for dates that cannot be trusted: 409, in the code of the state
		 *
		 *	@param		array 		&$request
		 *	@param		string		$state				off, missing or broken
		 *
		 *	@return 	void
		 */
		private static function unreadable( array &$request, string $state ): void {

			\Nino\Http::fail( $request, 409, 'the dates cannot be read: '. $state, 'crm_dates_'. $state );
		}
	}
}

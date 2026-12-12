<?php
declare(strict_types=1);

namespace Nino\Modules\CrmWorkshops {

	/**
	 *	Api		The actions of the events behind the endpoint of the CRM (POST /crm/api, entered with Api::add() under the key of the package): what the page of the owner at /crm/workshops reads, and the things the owner
	 *						does there. The endpoint checks the token, the session and the permission of the CRM; every action holds the permission itself as well (Values::permit()) and answers in the form of the endpoint - the
	 *						body of an action as it is, or a failure with status, error, code, params and field. A picture comes as a multipart post with the action and the data as fields and the file as the part file (image alone
	 *						takes a file). Every action that changed something writes a line of the activity log, by the account that did it (Api::made()).
	 *
	 *						crm-workshops/list							now (the clock of the site), timezone, events (the upcoming first, soonest first, then the past, latest first)
	 *						crm-workshops/get								uid -> event
	 *						crm-workshops/save							the fields of the card, with uid for an event that exists and without for a new one (a draft) -> event
	 *						crm-workshops/state							uid, state -> event: the state an event may go to (Rules::TRANSITIONS); open needs a title, a begin and a place
	 *						crm-workshops/duplicate					uid -> event: a new draft with everything but the dates, the state and the uid; the banner is a copy of its own
	 *						crm-workshops/delete						uid -> a draft only, with its banner
	 *						crm-workshops/image							uid and the file -> event: the banner, replaced after the new one is kept
	 *						crm-workshops/image-remove			uid -> event
	 *						crm-workshops/participants			uid -> event and its participants: the confirmed, the waiting list and the people that have not finished, each with the address as typed, the state, the time, the client and - where the client exists and the form said something else - the fields of the form
	 *						crm-workshops/participant-add		uid, email, name, company, street, zip, city, country, mail -> the participants: the owner gives a seat; a client is found by the address, a person that is none is made a client of the CRM from the fields (the name is asked for), the seat is confirmed or - the event being full - waiting; mail says whether the person is told
	 *						crm-workshops/participant-cancel	uid, id, mail -> the participants: the seat is given back and goes to the first of the waiting at once; mail says whether the person is told
	 *						crm-workshops/participant-promote	uid, id, mail -> the participants: a person on the waiting list is confirmed whether a seat is free or not (the owner decides; the event may then have more confirmed than seats)
	 *						crm-workshops/participant-resend	uid, id, mail -> the participants: a new link is mailed - the link that finishes the sign-up to a person that has not finished, the state and the cancellation to the others (only where the project has the portal)
	 *						crm-workshops/messages					uid -> the people each group has at the moment (audiences) and the messages of the event with the numbers of what became of the mails (a draft is a 409)
	 *						crm-workshops/message						uid, id -> one message with its text and its people, each with what the outbox says of the mail
	 *						crm-workshops/message-send			uid, key, subject, text, audience (confirmed, with-waiting or attended) -> the message is kept with the list of its people and handed to the outbox as far as the request comes; the answer has the numbers of the message and why it stopped
	 *						crm-workshops/message-continue	uid, id, retry -> the next part of a message of this event; with retry the people whose mail the outbox gave up on get another try
	 *						crm-workshops/checkin-list			uid -> the check-in of an event that is open, full or closed (a draft is a 404, a cancelled event a 409, and no data comes with either): the event, the numbers (there, confirmed, waiting) and the confirmed (by name) and the waiting (by the queue), each with the name, the company, the address and the marks
	 *						crm-workshops/checkin-set				uid, id, attended (true or false: the state to reach, not a toggle) -> the check-in; a person of the waiting list who is ticked off is confirmed, and no mail goes out
	 *						crm-workshops/checkin-lookup		uid, email -> what the person who joins on the day is shown: listed (ticked off by the next action), known (the name cut short, the terms of the event) or new (the form of a client, the terms), with the hash of the terms
	 *						crm-workshops/checkin-add				uid, email, terms, terms_shown and the fields of a client -> the event and the numbers of the check-in with the person who was entered, and no list of people, or the fields to put right (errors); the person joins confirmed and ticked off, the client is found or made as the sign-up does it, and no mail goes out
	 *						crm-workshops/invoices					uid -> how the invoices of an event that is open, full or closed stand (invoices-make is the closing): who was there with the state of the invoice of each - ready, blocked, missing, draft, fixed, cancelled or free - and why, the numbers and sums; where crm-documents is off the people carry no state (documents is false)
	 *						crm-workshops/invoices-make			uid, ids -> the closing, a portion of it: a draft for each person of ids who was there and lacks one, and the event closed where nobody who was there lacks one; ids are the people the owner was asked about (another list is a 409, and an empty one is the answer only where nobody lacks a draft); an event with no price is closed without drafts, an event with a price needs crm-documents (409 crm_documents_off)
	 *						crm-workshops/invoices-fix			uid, ids -> the drafts of the people who were there fixed, a portion of them (finalise of crm-documents); entered with the need crm-documents
	 *						crm-workshops/project-make			uid -> the project of the event made with the client the settings name, once (a second press finds the first one's: 409 crm_workshops_project_exists), with a folder in Files where Files is on; the event with its project
	 *						crm-workshops/project-match		uid -> the releases of the project matched to the people who count: released to the clients that lack it, taken back from those this package released it to for this event who do not count (409 crm_workshops_project_none for an event without a project); the numbers and the event
	 *						crm-workshops/settings					-> the client the projects of the events lie with: its number, title and whether it is switched on
	 *						crm-workshops/settings-save		client -> the same, the client set (a number K-0001) or none (''); 409 crm_workshops_settings_client for a client that is not there, crm_workshops_settings_inactive for one that is switched off
	 *						crm-workshops/cron							-> when the cron job of the outbox of the kernel last ran, what waits in the outbox, and the entry of the crontab that does it (Cron)
	 *
	 *						What comes back of the owner's text is text: the answer is JSON, the page writes it with textContent, nothing here puts it into markup or into a line of the log (the log names the uid).
	 *
	 *	@package						Dape/Nino
	 */
	class Api {

		/**	The key of the package: the actions are named by it	*/
		public const string KEY = 'crm-workshops';

		/**	The actions that take a file as a multipart post	*/
		public const array FILE_ACTIONS = [ self::KEY. '/image' ];

		// The words of the actions that are a yes or a no: only true and false, for every action (start())
		public const array WORDS = [ 'mail', 'retry', 'resume', 'discard' ];

		// Why the last mail of an action was not queued, '' where it was or none was asked for - what the answer of the action says
		private const string REASON = './crm-workshops/api/reason';

		/**
		 *	@param		bool			$portal				Whether the project has the portal: a new link and the state of a sign-up are mails that lead to a public page, and without the portal there is none, so no action asks for one
		 *
		 *	@return 	array											action => [ class, method ]
		 */
		public static function actions( bool $portal = true ): array {

			$actions = [];

			foreach( [ 'list', 'get', 'save', 'state', 'duplicate', 'delete', 'image', 'image-remove', 'participants', 'participant-add', 'participant-cancel', 'participant-promote', 'participant-resend', 'messages', 'message', 'message-send',
				'message-continue', 'invoices', 'invoices-make', 'project-make', 'project-match', 'settings', 'settings-save', 'checkin-list', 'checkin-set', 'checkin-lookup', 'checkin-add', 'cron' ] as $name ) {

				if( $name === 'participant-resend' && $portal === false )
					continue;

				$actions[self::KEY. '/'. $name] = [ self::class, 'api'. str_replace( ' ', '', ucwords( str_replace( '-', ' ', $name ) ) ) ];
			}

			return $actions;
		}

		/**
		 *	The action that needs the package crm-documents: the endpoint answers 409 crm_documents_off for it where the package is off, before the action is run
		 *
		 *	@return 	array											action => [ class, method ]
		 */
		public static function documenting(): array {

			return [ self::KEY. '/invoices-fix' => [ self::class, 'apiInvoicesFix' ] ];
		}

		/**
		 *	The permission of the CRM and the data of the action as the workbench posts them, with every yes-or-no word of the actions (WORDS: mail, retry, resume, discard) held to true or false
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	array|null								The data; null after the refusal that says why
		 */
		private static function start( array &$appData, array &$request ): ?array {

			if( \Nino\Modules\Crm\Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) !== true )
				return null;

			$data = \Nino\Modules\Crm\Values::posted();

			// A word of the owner is a yes or a no and nothing else, for every action: a text that looks like one is refused, not read as the opposite, and nothing is done. A word that is left out is the default of the action
			foreach( self::WORDS as $word ) {

				if( array_key_exists( $word, $data ) === true && is_bool( $data[$word] ) === false ) {
					\Nino\Http::fail( $request, 400, 'a word that is no yes or no', 'crm_workshops_word_invalid', [], $word );

					return null;
				}
			}

			return $data;
		}

		/**
		 *	Who the activity log names for an action of the owner: the account that is signed in
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string
		 */
		private static function actor( array &$appData ): string {

			$user = \Nino\Auth::getCurrentUser( $appData );

			return $user !== false ? (string) $user['mail'] : 'owner';
		}

		/**
		 *	The events: the upcoming first, soonest first, then the past, latest first
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiList( array &$appData, array &$request ): void {

			if( self::start( $appData, $request ) === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request ): void {

				Registrations::tidy( $appData, \Nino\Modules\CrmWorkshops::clock( $appData ) );
				$clock = \Nino\Modules\CrmWorkshops::clock( $appData );
				$zone = \Nino\Modules\CrmWorkshops::zone( $appData );
				$rows = Store::all( $appData );
				$counts = Registrations::overview( $appData );
				$past = static fn( array $row ): bool => self::past( $row, $clock );
				$upcoming = array_values( array_filter( $rows, static fn( array $row ): bool => $past( $row ) === false ) );
				$earlier = array_values( array_filter( $rows, $past ) );

				// By the instant of the begin, in the zone of each row; no begin sorts last among the upcoming (a draft that has no date yet), the newest of them first
				$begin = static fn( array $row ): int => $row['starts_at'] === null ? 0 : (int) Rules::instant( (string) $row['starts_at'], (string) $row['timezone'] );
				usort( $upcoming, static fn( array $a, array $b ): int => [ $a['starts_at'] === null ? 1 : 0, $begin( $a ), -$a['id'] ] <=> [ $b['starts_at'] === null ? 1 : 0, $begin( $b ), -$b['id'] ] );
				usort( $earlier, static fn( array $a, array $b ): int => [ $begin( $b ), $b['id'] ] <=> [ $begin( $a ), $a['id'] ] );

				\Nino\Http::ok( $request, [
					'now'      => \Nino\Modules\CrmWorkshops::now( $appData, $zone ),
					'timezone' => $zone->getName(),
					'events'   => array_map( static function( array $row ) use ( &$appData, $clock, $counts ): array { return self::summary( $appData, $row, $clock, $counts ); }, array_merge( $upcoming, $earlier ) ),
				] );
			} );
		}

		/**
		 *	One event: uid
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiGet( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				$row = self::find( $appData, $request, $data );

				if( $row !== null )
					\Nino\Http::ok( $request, [ 'event' => self::present( $appData, $row ) ] );
			}, true );
		}

		/**
		 *	Make a draft (no uid) or save the fields of an event (uid)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiSave( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				if( ( $data['uid'] ?? '' ) === '' ) {

					$zone = \Nino\Modules\CrmWorkshops::zone( $appData )->getName();
					$checked = Rules::fields( $data, [], $zone );

					if( $checked['error'] !== null ) {
						self::refuse( $request, $checked['error'] );
						return;
					}

					$row = Store::insert( $appData, $checked['values'], $zone );
					\Nino\Http::ok( $request, [ 'event' => self::present( $appData, $row ) ] );
					\Nino\Modules\Crm\Api::made( $appData, 'Created the event '. $row['uid'] );

					return;
				}

				$row = self::find( $appData, $request, $data );

				if( $row === null )
					return;

				if( in_array( $row['state'], Rules::EDITABLE, true ) === false ) {
					\Nino\Http::fail( $request, 409, 'the event is closed or cancelled', 'crm_workshops_locked' );
					return;
				}

				// In the zone of the event: it keeps the one it was made in
				$checked = Rules::fields( $data, $row, (string) $row['timezone'] );
				$error = $checked['error'] ?? ( $row['state'] === 'draft' ? null : Rules::openable( $checked['values'] ) );

				if( $error !== null ) {
					self::refuse( $request, $error );
					return;
				}

				if( Store::update( $appData, $row['uid'], $checked['values'] ) === false ) {
					\Nino\Http::fail( $request, 409, 'the event is closed or cancelled', 'crm_workshops_locked' );
					return;
				}

				// A number of seats that is larger lets the waiting list move up, and a smaller one is no reason to take a seat from a person that has it: the state of the event follows the seats
				$promoted = Store::transaction( $appData, static function( \PDO $pdo ) use ( &$appData, $row ): array { return Registrations::rebalance( $pdo, $row, \Nino\Modules\CrmWorkshops::clock( $appData ) ); } );
				$fresh = (array) Store::get( $appData, $row['uid'] );
				$told = self::moved( $appData, $fresh, $promoted );

				\Nino\Http::ok( $request, [ 'event' => self::present( $appData, $fresh ), 'moved' => count( $promoted ) ] + $told );
				\Nino\Modules\Crm\Api::made( $appData, 'Saved the event '. $row['uid']. ( $promoted === [] ? '' : ' - '. count( $promoted ). ' moved up from the waiting list' ) );
			} );
		}

		/**
		 *	Change the state: uid, state
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiState( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				$to = $data['state'] ?? null;

				if( is_string( $to ) === false || in_array( $to, Rules::STATES, true ) === false ) {
					\Nino\Http::fail( $request, 400, 'not a state', 'crm_workshops_state_invalid', [], 'state' );
					return;
				}

				$row = self::find( $appData, $request, $data );

				if( $row === null )
					return;

				if( in_array( $to, Rules::next( $row['state'] ), true ) === false ) {
					\Nino\Http::fail( $request, 409, 'the event cannot go to that state', 'crm_workshops_state_change', [], 'state' );
					return;
				}

				$error = $row['state'] === 'draft' && $to === 'open' ? Rules::openable( $row ) : null;

				if( $error !== null ) {
					self::refuse( $request, $error );
					return;
				}

				// From the state that was seen: a request that lost the race to another is told so
				if( Store::move( $appData, $row['uid'], $row['state'], $to ) === false ) {
					\Nino\Http::fail( $request, 409, 'the event changed meanwhile', 'crm_workshops_state_stale' );
					return;
				}

				\Nino\Http::ok( $request, [ 'event' => self::present( $appData, (array) Store::get( $appData, $row['uid'] ) ) ] );
				\Nino\Modules\Crm\Api::made( $appData, 'Moved the event '. $row['uid']. ' from '. $row['state']. ' to '. $to );
			} );
		}

		/**
		 *	Duplicate: uid. Everything but the dates and the state; the banner is a copy of its own
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiDuplicate( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				$row = self::find( $appData, $request, $data );

				if( $row === null )
					return;

				// A copy has no dates, and so no zone of its own yet: it is made in the zone of the website
				$checked = Rules::fields( [ 'starts_at' => null, 'ends_at' => null, 'signup_until' => null, 'cancel_until' => null ], $row, (string) $row['timezone'] );

				if( $checked['error'] !== null ) {
					self::refuse( $request, $checked['error'] );
					return;
				}

				$copy = Store::insert( $appData, $checked['values'], \Nino\Modules\CrmWorkshops::zone( $appData )->getName(), $row['uid'] );

				if( $row['image'] !== '' ) {

					$staged = Banner::copy( $appData, $row['uid'], $row['image'], $copy['uid'] );

					if( $staged === false || Store::setImage( $appData, $copy['uid'], '', $staged['image'] ) === false ) {

						Store::discard( $appData, $copy['uid'] );

						if( $staged !== false )
							Banner::discard( $appData, $staged );

						\Nino\Http::fail( $request, 500, 'the banner could not be copied', 'crm_workshops_image_failed' );
						return;
					}

					Banner::publish( $appData, $staged );
				}

				\Nino\Http::ok( $request, [ 'event' => self::present( $appData, (array) Store::get( $appData, $copy['uid'] ) ) ] );
				\Nino\Modules\Crm\Api::made( $appData, 'Duplicated the event '. $row['uid']. ' as '. $copy['uid'] );
			} );
		}

		/**
		 *	Delete a draft: uid
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiDelete( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				$row = self::find( $appData, $request, $data );

				if( $row === null )
					return;

				if( Store::delete( $appData, $row['uid'] ) === false ) {
					\Nino\Http::fail( $request, 409, 'only a draft can be deleted', 'crm_workshops_not_draft' );
					return;
				}

				// Every file of the directory of the event, not only the ones the row named: the sets of an upload that did not end go too
				Banner::sweep( $appData, $row['uid'] );
				\Nino\Http::ok( $request, [ 'deleted' => $row['uid'] ] );
				\Nino\Modules\Crm\Api::made( $appData, 'Deleted the event '. $row['uid'] );
			} );
		}

		/**
		 *	Put a banner on an event: uid and the file. The old set of files goes after the new one is kept
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiImage( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				$row = self::find( $appData, $request, $data );

				if( $row === null )
					return;

				if( in_array( $row['state'], Rules::EDITABLE, true ) === false ) {
					\Nino\Http::fail( $request, 409, 'the event is closed or cancelled', 'crm_workshops_locked' );
					return;
				}

				$failure = \Nino\Admin\Admin::uploadError( $_FILES['file'] ?? null );

				if( $failure !== null ) {
					\Nino\Http::fail( $request, $failure['status'], $failure['error'], $failure['code'], $failure['params'], 'file' );
					return;
				}

				// The bytes come from the file PHP stored, never from a name the browser gave; the name of the upload is not read at all
				$path = $_FILES['file']['tmp_name'] ?? null;
				$bytes = is_string( $path ) === true && str_contains( $path, "\0" ) === false && is_file( $path ) === true ? @file_get_contents( $path ) : false;

				if( is_string( $bytes ) === false || $bytes === '' ) {
					\Nino\Http::fail( $request, 400, 'no file uploaded', 'upload_missing', [], 'file' );
					return;
				}

				$refusal = Banner::refusal( $bytes );

				if( $refusal !== null ) {
					self::refuse( $request, array_merge( $refusal, [ 'file' ] ) );
					return;
				}

				// The files are written under pending names; the row is written with the final name, and only then do the files get it (Banner)
				$staged = Banner::stage( $appData, $row['uid'], $bytes );

				// A picture of a type that is taken which no decoder can read: broken, cut off, or a header with nothing behind it
				if( $staged === false ) {
					\Nino\Http::fail( $request, 400, 'the picture could not be made', 'crm_workshops_image_failed', [], 'file' );
					return;
				}

				$image = $staged['image'];

				if( Store::setImage( $appData, $row['uid'], $row['image'], $image ) === false ) {

					Banner::discard( $appData, $staged );
					\Nino\Http::fail( $request, 409, 'the event changed meanwhile', 'crm_workshops_state_stale' );
					return;
				}

				// A set that does not get its names now - the disk - is given them by the next look at the banner (Banner::settle())
				Banner::publish( $appData, $staged );

				// The old set goes after the new one is kept - and with it what an upload that did not end left, as far as it was there when this request began: a set that is
				// younger may be the one a second upload of this event is writing, and that upload may win the next compare-and-set
				Banner::sweep( $appData, $row['uid'], [ Banner::stem( $image ) ], (int) ( $_SERVER['REQUEST_TIME'] ?? time() ) );
				\Nino\Http::ok( $request, [ 'event' => self::present( $appData, (array) Store::get( $appData, $row['uid'] ) ) ] );
				\Nino\Modules\Crm\Api::made( $appData, 'Set the banner of the event '. $row['uid'] );
			} );
		}

		/**
		 *	Take the banner off: uid
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiImageRemove( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				$row = self::find( $appData, $request, $data );

				if( $row === null )
					return;

				if( in_array( $row['state'], Rules::EDITABLE, true ) === false ) {
					\Nino\Http::fail( $request, 409, 'the event is closed or cancelled', 'crm_workshops_locked' );
					return;
				}

				if( $row['image'] !== '' && Store::setImage( $appData, $row['uid'], $row['image'], '' ) === false ) {
					\Nino\Http::fail( $request, 409, 'the event changed meanwhile', 'crm_workshops_state_stale' );
					return;
				}

				Banner::remove( $appData, $row['uid'], $row['image'] );
				\Nino\Http::ok( $request, [ 'event' => self::present( $appData, (array) Store::get( $appData, $row['uid'] ) ) ] );

				if( $row['image'] !== '' )
					\Nino\Modules\Crm\Api::made( $appData, 'Removed the banner of the event '. $row['uid'] );
			} );
		}

		/**
		 *	The participants of an event: uid
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiParticipants( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				Registrations::tidy( $appData, \Nino\Modules\CrmWorkshops::clock( $appData ) );
				$row = self::find( $appData, $request, $data );

				if( $row !== null )
					\Nino\Http::ok( $request, self::people( $appData, $row ) );
			} );
		}

		/**
		 *	Give a seat: uid, email, the fields of the form, mail
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiParticipantAdd( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				$row = self::find( $appData, $request, $data );

				if( $row === null )
					return;

				if( in_array( $row['state'], [ 'open', 'full' ], true ) === false ) {
					\Nino\Http::fail( $request, 409, 'only an open event takes people', 'crm_workshops_not_open' );
					return;
				}

				$address = Rules::email( $data['email'] ?? null );

				if( $address === null ) {
					\Nino\Http::fail( $request, 400, 'not an address', 'crm_workshops_email_invalid', [], 'email' );
					return;
				}

				// The owner asks for the name and no more: an invoice will ask the rest of the person before it is made
				$checked = Rules::person( $data, Persons::COUNTRIES, false );
				$choice = $data['client'] ?? null;

				// A client is the word new or a whole number - the integer or its digits - and nothing else: 11.7 and 11abc are no client
				if( array_key_exists( 'client', $data ) === true && $choice !== null && $choice !== 'new' && ( ( is_int( $choice ) === true && $choice > 0 ) || ( is_string( $choice ) === true && preg_match( '/^[1-9][0-9]{0,15}$/D', $choice ) === 1 ) ) === false ) {
					\Nino\Http::fail( $request, 400, 'a client is a whole number or new', 'crm_workshops_word_invalid', [], 'client' );
					return;
				}

				// The name is asked for where a new client is made: the address has no active client, or the owner chose a new one
				$decided = Persons::decide( Persons::find( $appData, $address['email'] ), $choice );

				if( $checked['error'] !== null && array_key_exists( 'client', $decided ) === true && $decided['client'] === null ) {
					self::refuse( $request, $checked['error'] );
					return;
				}

				$locale = is_string( $data['locale'] ?? null ) === true && \Nino\Locales::verifyLocale( $appData, $data['locale'] ) === true ? $data['locale'] : \Nino\Locales::getNativeLocale( $appData );
				$given = Registrations::give( $appData, $row, $address, $checked['values'], $locale, \Nino\Modules\CrmWorkshops::clock( $appData ), $choice );

				if( $given['status'] !== 'done' ) {
					self::given( $request, $given, [ 'taken' => 'email' ] );
					return;
				}

				Journal::say( $appData, 'added-'. $given['seat'], $given['event'], $given['registration'], self::actor( $appData ) );

				$told = self::tell( $appData, $data, $given['seat'] === 'confirmed' ? 'confirmed' : 'waiting', $given['event'], $given['registration'] );
				\Nino\Http::ok( $request, self::people( $appData, (array) Store::get( $appData, $row['uid'] ) ) + [ 'added' => $given['registration']['uid'], 'mailed' => $told ] + self::said( $appData ) );
				\Nino\Modules\Crm\Api::made( $appData, 'Added the participant '. $given['registration']['uid']. ' to the event '. $row['uid']. ' ('. $given['seat']. ( $given['created'] === true ? ', a client was made' : '' ). ')' );
			} );
		}

		/**
		 *	Give a seat back: uid, id, mail
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiParticipantCancel( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				[ $event, $registration ] = self::registration( $appData, $request, $data );

				if( $registration === null )
					return;

				$done = Registrations::cancel( $appData, (int) $registration['id'], 'owner', \Nino\Modules\CrmWorkshops::clock( $appData ) );

				if( $done['status'] !== 'done' ) {
					\Nino\Http::fail( $request, 409, 'the sign-up is cancelled already', 'crm_workshops_state_stale' );
					return;
				}

				Journal::say( $appData, 'cancelled-owner', $event, $registration, self::actor( $appData ) );

				$told = self::tell( $appData, $data, 'cancelled', $event, $registration, [ 'by' => 'owner' ] );
				$mailed = self::moved( $appData, $event, $done['promoted'] );
				\Nino\Http::ok( $request, self::people( $appData, (array) Store::get( $appData, $event['uid'] ) ) + [ 'mailed' => $told, 'moved' => count( $done['promoted'] ), 'moved_mailed' => $mailed['moved_mailed'] ] + self::said( $appData ) );
				\Nino\Modules\Crm\Api::made( $appData, 'Cancelled the participant '. $registration['uid']. ' of the event '. $event['uid'] );
			} );
		}

		/**
		 *	Move a person from the waiting list into a seat: uid, id, mail
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiParticipantPromote( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				[ $event, $registration ] = self::registration( $appData, $request, $data );

				if( $registration === null )
					return;

				$moved = Registrations::promote( $appData, (int) $registration['id'], \Nino\Modules\CrmWorkshops::clock( $appData ) );

				if( $moved === null ) {
					\Nino\Http::fail( $request, 409, 'only a person on the waiting list of an open event moves up', 'crm_workshops_state_stale' );
					return;
				}

				Journal::say( $appData, 'moved-owner', $event, $registration, self::actor( $appData ) );

				$fresh = (array) Registrations::get( $appData, (string) $registration['uid'] );
				$told = self::tell( $appData, $data, 'promoted', $event, $fresh );
				\Nino\Http::ok( $request, self::people( $appData, (array) Store::get( $appData, $event['uid'] ) ) + [ 'mailed' => $told ] + self::said( $appData ) );
				\Nino\Modules\Crm\Api::made( $appData, 'Moved the participant '. $registration['uid']. ' of the event '. $event['uid']. ' up from the waiting list' );
			} );
		}

		/**
		 *	Mail a new link: uid, id, mail. The link that finishes the sign-up of a person that has not finished it, the state and the cancellation for the others; a mail of the owner, queued in this request
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiParticipantResend( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				[ $event, $registration ] = self::registration( $appData, $request, $data );

				if( $registration === null )
					return;

				if( $registration['state'] === 'cancelled' || in_array( $event['state'], [ 'open', 'full' ], true ) === false ) {
					\Nino\Http::fail( $request, 409, 'there is nothing to send for this sign-up', 'crm_workshops_state_stale' );
					return;
				}

				$now = \Nino\Modules\CrmWorkshops::clock( $appData );
				$token = \Nino\Modules\Crm\Db::transaction( $appData, static fn( \PDO $pdo ): string => Registrations::issue( $pdo, (int) $registration['id'], $event, (string) $registration['state'], $now ) );
				$kind = $registration['state'] === 'pending' ? 'link' : 'status';
				$sent = Mails::queue( $appData, $kind, $event, $registration, [ 'token' => $token ], \Nino\Modules\CrmWorkshops::KEY. '/'. $kind. '-'. $registration['uid']. '-'. $now. '-'. substr( hash( 'sha256', $token ), 0, 8 ) );
				$appData[self::REASON] = [ $sent['reason'], $sent['code'] ];

				\Nino\Http::ok( $request, self::people( $appData, $event ) + [ 'mailed' => $sent['queued'] === true ? 1 : 0 ] + self::said( $appData ) );
				\Nino\Modules\Crm\Api::made( $appData, ( $sent['queued'] === true ? 'Sent a new link to the participant ' : 'Made a new link that no mail carries for the participant ' ). $registration['uid']. ' of the event '. $event['uid'] );
			} );
		}

		/**
		 *	The messages of an event: uid
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiMessages( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				$row = self::messaging( $appData, $request, $data );

				if( $row !== null )
					\Nino\Http::ok( $request, self::messages( $appData, $row ) );
			} );
		}

		/**
		 *	One message of an event: uid, id
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiMessage( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				$row = self::messaging( $appData, $request, $data );

				if( $row === null )
					return;

				$message = Messages::get( $appData, $row, $data['id'] ?? null );

				if( $message === null ) {
					\Nino\Http::fail( $request, 404, 'no such message', 'crm_workshops_unknown', [], 'id' );
					return;
				}

				\Nino\Http::ok( $request, [ 'message' => Messages::detail( $appData, $message ) ] + self::wave( $appData ) );
			} );
		}

		/**
		 *	Write to the people of an event: uid, key, subject, text, audience. The message is kept with its list of people, then the mails are handed to the outbox as far as this request comes
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiMessageSend( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				$row = self::messaging( $appData, $request, $data );

				if( $row === null )
					return;

				$checked = Messages::fields( $data );

				if( $checked['error'] !== null ) {
					self::refuse( $request, $checked['error'] );
					return;
				}

				// A mail that cannot be built whole is said before anything is kept: the template or a word is missing, and nothing goes out half
				if( self::unbuildable( $appData, $request, $row, $checked['values']['audience'] ) === true )
					return;

				$now = \Nino\Modules\CrmWorkshops::clock( $appData );
				$made = Messages::create( $appData, $row, $checked['values'], self::actor( $appData ), $now );

				if( $made['status'] === 'empty' ) {
					\Nino\Http::fail( $request, 409, 'nobody is in that group', 'crm_workshops_message_empty', [], 'audience' );
					return;
				}

				$message = (array) $made['message'];
				$ran = Messages::hand( $appData, $row, $message, self::actor( $appData ), $now );

				\Nino\Http::ok( $request, self::messages( $appData, $row ) + [ 'message_uid' => $message['uid'], 'resumed' => $made['status'] === 'known', 'stopped' => $ran['stopped'], 'portion' => [ 'handed' => $ran['handed'], 'skipped' => $ran['skipped'] ] ] );
				\Nino\Modules\Crm\Api::made( $appData, ( $made['status'] === 'known' ? 'Went on with the message ' : 'Wrote the message ' ). $message['uid']. ' to the people of the event '. $row['uid']. ' ('. $ran['handed']. ' handed to the outbox'. ( $ran['stopped'] === '' ? '' : ', stopped: '. $ran['stopped'] ). ')' );
			} );
		}

		/**
		 *	Hand over the next part of a message: uid, id, retry (the mails the outbox gave up on are tried again), resume (go on over a conflict with the mail that lies in the outbox) or discard (let go of the rest)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiMessageContinue( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				$row = self::messaging( $appData, $request, $data );

				if( $row === null )
					return;

				$message = Messages::get( $appData, $row, $data['id'] ?? null );

				if( $message === null ) {
					\Nino\Http::fail( $request, 404, 'no such message', 'crm_workshops_unknown', [], 'id' );
					return;
				}

				if( self::unbuildable( $appData, $request, $row, (string) $message['audience'] ) === true )
					return;

				$now = \Nino\Modules\CrmWorkshops::clock( $appData );

				// The people whose mail the outbox gave up on are tried again on retry, under the key they had
				// The owner may let go of what is not handed over yet: nothing more is handed, what the outbox holds is delivered
				if( ( $data['discard'] ?? false ) === true ) {

					$let = Messages::discard( $appData, $message, $now );

					if( $let['status'] !== 'done' ) {
						self::given( $request, $let, [] );
						return;
					}

					$let = (int) $let['let'];
					\Nino\Http::ok( $request, self::messages( $appData, $row ) + [ 'message_uid' => $message['uid'], 'discarded' => $let ] );
					\Nino\Modules\Crm\Api::made( $appData, 'Let go of '. $let. ' people of the message '. $message['uid']. ' of the event '. $row['uid'] );

					return;
				}

				$reopened = ( $data['retry'] ?? false ) === true ? Messages::retry( $appData, $message ) : 0;
				$ran = Messages::hand( $appData, $row, $message, self::actor( $appData ), $now, ( $data['resume'] ?? false ) === true );

				\Nino\Http::ok( $request, self::messages( $appData, $row ) + [ 'message_uid' => $message['uid'], 'resumed' => true, 'stopped' => $ran['stopped'], 'portion' => [ 'handed' => $ran['handed'], 'skipped' => $ran['skipped'], 'resumed' => $ran['resumed'], 'reopened' => $reopened ] ] );
				\Nino\Modules\Crm\Api::made( $appData, 'Went on with the message '. $message['uid']. ' of the event '. $row['uid']. ' ('. $ran['handed']. ' handed to the outbox'. ( $ran['stopped'] === '' ? '' : ', stopped: '. $ran['stopped'] ). ')' );
			} );
		}

		/**
		 *	The check-in of an event: uid
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiCheckinList( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				$row = self::checkinEvent( $appData, $request, $data );

				if( $row !== null )
					\Nino\Http::ok( $request, self::checkin( $appData, $row ) );
			} );
		}

		/**
		 *	Tick a person off or take the tick back: uid, id, attended
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiCheckinSet( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				$row = self::checkinEvent( $appData, $request, $data );

				if( $row === null )
					return;

				if( is_bool( $data['attended'] ?? null ) === false ) {
					\Nino\Http::fail( $request, 400, 'attended is true or false', 'crm_workshops_attended_invalid', [], 'attended' );
					return;
				}

				$registration = is_string( $data['id'] ?? null ) === true ? Registrations::get( $appData, $data['id'] ) : null;

				// A registration of another event is none of this one
				if( $registration === null || (int) $registration['event_id'] !== (int) $row['id'] ) {
					\Nino\Http::fail( $request, 404, 'no such sign-up', 'crm_workshops_unknown', [], 'id' );
					return;
				}

				$done = Registrations::attend( $appData, (int) $row['id'], (int) $registration['id'], $data['attended'], self::actor( $appData ), \Nino\Modules\CrmWorkshops::clock( $appData ) );

				if( $done['status'] === 'closed' ) {
					\Nino\Http::fail( $request, 409, 'this event takes no check-in', 'crm_workshops_checkin_closed' );
					return;
				}

				if( $done['status'] !== 'done' ) {
					\Nino\Http::fail( $request, $done['status'] === 'unknown' ? 404 : 409, 'the sign-up is not there', $done['status'] === 'unknown' ? 'crm_workshops_unknown' : 'crm_workshops_state_stale', [], 'id' );
					return;
				}

				if( $done['moved'] === true )
					Journal::say( $appData, 'moved-owner', $row, $registration, self::actor( $appData ) );

				if( $done['changed'] === true )
					Journal::say( $appData, $data['attended'] === true ? 'attended' : 'attended-undone', $row, $registration, self::actor( $appData ) );

				// A tick that is taken back leaves the invoice of the person as it is, and the page says so: draft or fixed, '' for none
				$invoice = $data['attended'] === false && $done['changed'] === true ? Invoices::kept( $appData, (array) Registrations::get( $appData, (string) $registration['uid'] ) ) : '';

				\Nino\Http::ok( $request, self::checkin( $appData, (array) Store::get( $appData, $row['uid'] ) ) + [ 'changed' => $done['changed'], 'moved' => $done['moved'], 'invoice' => $invoice ] );

				if( $done['changed'] === true )
					\Nino\Modules\Crm\Api::made( $appData, ( $data['attended'] === true ? 'Checked in the participant ' : 'Took back the check-in of the participant ' ). $registration['uid']. ' of the event '. $row['uid']. ( $done['moved'] === true ? ' (moved up from the waiting list, no mail)' : '' ) );
			} );
		}

		/**
		 *	What a person who joins on the day is shown: uid, email. The device is the owner's - the permission of the CRM and the token are asked like for every action - and shows for any address typed in whether it
		 *	is on the list, a client's (its name cut short) or new: a person at the device can try addresses, as the owner can on the card of a client. The terms of the event are shown with the hash that arrive()
		 *	asks for again. An address of several clients answers ambiguous and names none of them - no name, no company, no number - the device tells the person to turn to the organiser, who settles the address
		 *	on the card of the event (participant-add with the client or new)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiCheckinLookup( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				$row = self::checkinEvent( $appData, $request, $data );

				if( $row === null )
					return;

				$address = Rules::email( $data['email'] ?? null );

				if( $address === null ) {
					\Nino\Http::fail( $request, 400, 'not an address', 'crm_workshops_email_invalid', [], 'email' );
					return;
				}

				$locale = \Nino\Modules\Crm\Surface\Texts::locale( $appData );
				$seen = Registrations::foreseen( $appData, $row, $address );

				\Nino\Http::ok( $request, $seen + [ 'email' => $address['email'], 'title' => $row['title'], 'price' => Display::price( (int) $row['price_cents'], $locale ) ] );
			} );
		}

		/**
		 *	A person joins on the day: uid, email, the ticks and the fields of the form
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiCheckinAdd( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				$row = self::checkinEvent( $appData, $request, $data );

				if( $row === null )
					return;

				$address = Rules::email( $data['email'] ?? null );

				if( $address === null ) {
					\Nino\Http::fail( $request, 400, 'not an address', 'crm_workshops_email_invalid', [], 'email' );
					return;
				}

				$done = Registrations::arrive( $appData, (int) $row['id'], $address, $data, \Nino\Locales::getNativeLocale( $appData ), self::actor( $appData ), \Nino\Modules\CrmWorkshops::clock( $appData ) );

				if( $done['status'] === 'invalid' ) {
					\Nino\Http::ok( $request, [ 'errors' => $done['errors'] ] );
					return;
				}

				if( $done['status'] !== 'done' ) {
					self::given( $request, $done, [], 'crm_workshops_checkin_closed' );
					return;
				}

				if( $done['changed'] === true ) {

					if( $done['moved'] === true )
						Journal::say( $appData, 'moved-owner', $row, $done['registration'], self::actor( $appData ) );

					Journal::say( $appData, $done['existing'] === true ? 'attended' : 'onsite', $row, $done['registration'], self::actor( $appData ) );
				}

				// The device that asks is in the hands of the person who joins: the answer names the person and holds the numbers, and no list with the names and addresses of the others (the owner asks for the list when the view is left)
				$state = self::checkin( $appData, (array) Store::get( $appData, $row['uid'] ) );
				unset( $state['people'] );

				\Nino\Http::ok( $request, $state + [ 'added' => $done['registration']['uid'], 'existing' => $done['existing'], 'created' => $done['created'] ] );

				// A person who is ticked off already, or a second post for the same address, changes nothing and is no line of the log
				if( $done['changed'] === true )
					\Nino\Modules\Crm\Api::made( $appData, ( $done['existing'] === true ? 'Checked in the participant ' : 'Added the participant ' ). $done['registration']['uid']. ' to the event '. $row['uid']. ' at the check-in'
						. ( $done['created'] === true ? ' (a client was made)' : '' ). ( $done['moved'] === true ? ' (moved up from the waiting list, no mail)' : '' ) );
			} );
		}

		/**
		 *	When the cron job of the outbox of the kernel last ran, what waits in the outbox, and the entry of the crontab that does it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiCron( array &$appData, array &$request ): void {

			if( self::start( $appData, $request ) === null )
				return;

			\Nino\Http::ok( $request, [ 'outbox' => Cron::state( $appData ), 'entry' => Cron::entry( $appData ) ] );
		}

		/**
		 *	How the invoices of an event stand: uid
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiInvoices( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				$row = self::invoicing( $appData, $request, $data );

				if( $row !== null )
					\Nino\Http::ok( $request, Invoices::standing( $appData, $row ) + [ 'project' => Projects::closing( $appData, $row ) ] );
			}, true );
		}

		/**
		 *	Close the event: the drafts the people who were there lack, a portion of them: uid and the people asked about (ids). An event with no price is closed without a draft, with or without crm-documents
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiInvoicesMake( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				$row = self::invoicing( $appData, $request, $data );

				if( $row === null )
					return;

				if( $row['state'] !== 'closed' && Invoices::begun( $appData, $row ) === false ) {
					\Nino\Http::fail( $request, 409, 'the event has not begun', 'crm_workshops_invoice_early' );
					return;
				}

				// The code and the sentence are the endpoint's own for an action that needs a package that is off: an event with a price needs crm-documents, one with none does not
				if( (int) $row['price_cents'] > 0 && Invoices::on( $appData ) === false ) {
					\Nino\Http::fail( $request, 409, 'the feature crm-documents is not active', 'crm_documents_off' );
					return;
				}

				$setup = Invoices::setup( $appData, $row );

				if( $setup !== '' ) {
					\Nino\Http::fail( $request, 409, 'crm-documents cannot make the drafts', 'crm_workshops_invoice_setup', [ \Nino\Modules\Crm\Surface\Texts::word( $appData, 'workshops.invoice.setup-'. $setup ) ] );
					return;
				}

				// What was asked is what is done: the people the owner saw in the question, and nobody else
				$ids = self::asked( $request, $data, Invoices::wanted( Invoices::standing( $appData, $row ) ) );

				if( $ids === null )
					return;

				$ran = Invoices::make( $appData, $row, self::actor( $appData ), \Nino\Modules\CrmWorkshops::clock( $appData ), $ids );
				$fresh = (array) Store::get( $appData, $row['uid'] );

				// The people who count for the project are the ones who were ticked off at the closing: the releases follow the closing, one client at a time, after the closing is written and under the lock of the event
				$matched = $ran['closed'] === true && Projects::of( $appData, $fresh ) !== null ? Projects::match( $appData, (string) $row['uid'] ) : null;

				\Nino\Http::ok( $request, Invoices::standing( $appData, $fresh ) + [ 'event' => self::present( $appData, $fresh ), 'ran' => $ran, 'matched' => $matched ] );

				if( $ran['made'] + $ran['adopted'] + $ran['refused'] > 0 || $ran['closed'] === true )
					\Nino\Modules\Crm\Api::made( $appData, 'Made '. $ran['made']. ' invoice drafts for the event '. $row['uid']. ( $ran['adopted'] === 0 ? '' : ', took over '. $ran['adopted'] ). ( $ran['refused'] === 0 ? '' : ', '. $ran['refused']. ' refused' ). ( $ran['stopped'] === '' ? '' : ' (stopped: '. $ran['stopped']. ')' ). ( $ran['closed'] === true ? ' and closed it' : '' ) );
			} );
		}

		/**
		 *	Fix the drafts of the event, a portion of them: uid and the people asked about (ids)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiInvoicesFix( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				$row = self::invoicing( $appData, $request, $data );

				if( $row === null )
					return;

				$ids = self::asked( $request, $data, array_column( Invoices::drafts( $appData, $row ), 'id' ) );

				if( $ids === null )
					return;

				$ran = Invoices::fix( $appData, $row, $ids );

				\Nino\Http::ok( $request, Invoices::standing( $appData, $row ) + [ 'event' => self::present( $appData, (array) Store::get( $appData, $row['uid'] ) ), 'ran' => $ran ] );

				if( $ran['fixed'] + $ran['refused'] > 0 )
					\Nino\Modules\Crm\Api::made( $appData, 'Fixed '. $ran['fixed']. ' invoices of the event '. $row['uid']. ( $ran['refused'] === 0 ? '' : ', '. $ran['refused']. ' stay drafts' ). ( $ran['stopped'] === '' ? '' : ' (stopped: '. $ran['stopped']. ')' ) );
			} );
		}

		/**
		 *	Make the project of an event: uid
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiProjectMake( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				$row = self::find( $appData, $request, $data );

				if( $row === null )
					return;

				$ran = Projects::make( $appData, (string) $row['uid'] );

				if( in_array( $ran['status'], [ 'made', 'adopted' ], true ) === false ) {
					self::projectRefusal( $request, $ran['status'] );
					return;
				}

				// The people who count are released the project at once, one client at a time under the lock of the event; what the match could not do (the lock not had, a release the CRM refused) is in its answer, and the press of "match" does the rest
				$matched = Projects::match( $appData, (string) $row['uid'] );

				\Nino\Http::ok( $request, [ 'event' => self::present( $appData, (array) Store::get( $appData, $row['uid'] ) ), 'made' => $ran['status'], 'ran' => $matched ] );
				\Nino\Modules\Crm\Api::made( $appData, ( $ran['status'] === 'made' ? 'Made' : 'Took over' ). ' the project '. $ran['project']. ' of the event '. $row['uid'] );
			} );
		}

		/**
		 *	Match the releases of the project of an event to its people: uid
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiProjectMatch( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				$row = self::find( $appData, $request, $data );

				if( $row === null )
					return;

				$ran = Projects::match( $appData, (string) $row['uid'] );

				if( $ran['status'] !== 'done' ) {
					self::projectRefusal( $request, $ran['status'] );
					return;
				}

				\Nino\Http::ok( $request, [ 'event' => self::present( $appData, (array) Store::get( $appData, $row['uid'] ) ), 'ran' => $ran ] );

				if( $ran['added'] + $ran['removed'] > 0 )
					\Nino\Modules\Crm\Api::made( $appData, 'Matched the releases of the project of the event '. $row['uid']. ': '. $ran['added']. ' added, '. $ran['removed']. ' taken back' );
			} );
		}

		/**
		 *	The client the projects of the events lie with
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiSettings( array &$appData, array &$request ): void {

			if( self::start( $appData, $request ) === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request ): void {

				\Nino\Http::ok( $request, Projects::setting( $appData ) );
			}, true );
		}

		/**
		 *	Set the client the projects of the events lie with, or none: client
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiSettingsSave( array &$appData, array &$request ): void {

			$data = self::start( $appData, $request );

			if( $data === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data ): void {

				$number = $data['client'] ?? null;

				if( is_string( $number ) === false || ( $number !== '' && preg_match( '/^K-\d{4,18}$/D', $number ) !== 1 ) ) {
					\Nino\Http::fail( $request, 400, 'the client is a number or empty', 'crm_workshops_settings_pick', [], 'client' );
					return;
				}

				$was = Projects::setting( $appData )['client'];
				$error = Projects::choose( $appData, $number, \Nino\Modules\CrmWorkshops::clock( $appData ) );

				if( $error !== '' ) {
					\Nino\Http::fail( $request, 409, $error === 'inactive' ? 'the client is switched off' : 'no such client', $error === 'inactive' ? 'crm_workshops_settings_inactive' : 'crm_workshops_settings_client', [], 'client' );
					return;
				}

				\Nino\Http::ok( $request, Projects::setting( $appData ) );

				if( $was !== $number )
					\Nino\Modules\Crm\Api::made( $appData, $number === '' ? 'Took the client of the projects of the events away' : 'Set the client of the projects of the events' );
			} );
		}

		/**
		 *	The refusal of an action on the project of an event
		 *
		 *	@param		array 		&$request
		 *	@param		string		$status				What Projects answered
		 *
		 *	@return 	void
		 */
		private static function projectRefusal( array &$request, string $status ): void {

			$known = [
				'exists'		=> [ 409, 'the event has a project', 'crm_workshops_project_exists' ],
				'off'				=> [ 409, 'no client is set for the projects', 'crm_workshops_project_off' ],
				'state'			=> [ 409, 'a project is made for an event that is open, full or closed', 'crm_workshops_project_state' ],
				'client'		=> [ 409, 'the client of the projects is gone', 'crm_workshops_project_gone' ],
				'inactive'	=> [ 409, 'the client of the projects is switched off', 'crm_workshops_project_inactive' ],
				'files'			=> [ 403, 'the account may not make the folder of the project in Files', 'crm_workshops_project_files' ],
				'refused'		=> [ 409, 'a listener of the CRM refused the project', 'crm_workshops_project_refused' ],
				'type'			=> [ 409, 'the CRM has no projects', 'crm_workshops_project_type' ],
				'wiping'		=> [ 409, 'a run of the test phase is not finished', 'crm_workshops_wiping' ],
				'none'			=> [ 409, 'the event has no project', 'crm_workshops_project_none' ],
				'unknown'		=> [ 404, 'no such event', 'crm_workshops_unknown' ],
				'busy'			=> [ 409, 'the lock was not had within the limit', 'crm_workshops_busy' ],
				'locks'			=> [ 500, 'the folder of the locks cannot be used', 'crm_workshops_locks_unusable' ],
			][$status] ?? [ 409, 'the project was not written', 'crm_workshops_project_write' ];

			\Nino\Http::fail( $request, $known[0], $known[1], $known[2] );
		}

		/**
		 *	The people a request about invoices says it is about, checked against the people there are when the request is handled: the question the owner answered named them, and where the standing is another since, the answer is the 409
		 *	crm_workshops_invoice_changed and nothing is done. A list that is no list of texts is a 400, and an empty list is the one for a standing in which nobody is asked about - never "everybody"
		 *
		 *	@param		array 		&$request
		 *	@param		array 		$data					ids: the uids of the registrations
		 *	@param		array 		$now					The uids the action would take when the request is handled
		 *
		 *	@return 	array|null								The ids; null with the failure made
		 */
		private static function asked( array &$request, array $data, array $now ): ?array {

			$ids = $data['ids'] ?? null;

			if( is_array( $ids ) === false || array_is_list( $ids ) === false || array_filter( $ids, static fn( mixed $id ): bool => is_string( $id ) === false ) !== [] ) {
				\Nino\Http::fail( $request, 400, 'the request does not name the people', 'crm_workshops_invoice_ids', [], 'ids' );
				return null;
			}

			$ids = array_values( array_unique( $ids ) );
			sort( $ids );
			sort( $now );

			if( $ids !== $now ) {
				\Nino\Http::fail( $request, 409, 'the people are not the ones asked about', 'crm_workshops_invoice_changed' );
				return null;
			}

			return $ids;
		}

		/**
		 *	The event of a request about invoices: open, full or closed
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		array 		$data
		 *
		 *	@return 	array|null								The row; null with the failure made
		 */
		private static function invoicing( array &$appData, array &$request, array $data ): ?array {

			$row = self::find( $appData, $request, $data );

			if( $row !== null && in_array( $row['state'], Invoices::STATES, true ) === false ) {
				\Nino\Http::fail( $request, 409, 'only an event that is open, full or closed has invoices', 'crm_workshops_invoice_state' );
				return null;
			}

			return $row;
		}

		/**
		 *	The refusal for a registration that was not written, as the failure of the response: the status and the code, the clients to choose from where the address belongs to several (409
		 *	crm_workshops_client_ambiguous), and the client that was made for the person where one was and the row was not written (client_made: id, number and title, for its card)
		 *
		 *	@param		array 		&$request
		 *	@param		array 		$result				What Registrations answered
		 *	@param		array 		$fields				status => the field the refusal is for
		 *	@param		string		$closed				The code for an event that takes nobody
		 *
		 *	@return 	void
		 */
		private static function given( array &$request, array $result, array $fields, string $closed = 'crm_workshops_not_open' ): void {

			$known = [
				'taken'				=> [ 409, 'the address has a sign-up already', 'crm_workshops_taken' ],
				'closed'			=> [ 409, 'this event takes nobody now', $closed ],
				'client'			=> self::clientRefusal( (string) ( $result['error'] ?? '' ) ),
				'client_gone'	=> [ 409, 'the client was deleted meanwhile', 'crm_workshops_client_gone' ],
				'ambiguous'		=> [ 409, 'the address belongs to several clients', 'crm_workshops_client_ambiguous' ],
				'busy'				=> [ 409, 'the lock was not had within the limit', 'crm_workshops_busy' ],
				'locks'				=> [ 500, 'the folder of the locks cannot be used', 'crm_workshops_locks_unusable' ],
				'changed'			=> [ 409, 'the text changed meanwhile', 'crm_workshops_text_changed' ],
				'stale'				=> [ 409, 'the sign-up changed meanwhile', 'crm_workshops_state_stale' ],
				'unknown'			=> [ 404, 'no such sign-up', 'crm_workshops_unknown' ],
			][$result['status']] ?? [ 409, 'not written', 'crm_workshops_state_stale' ];

			\Nino\Http::fail( $request, $known[0], $known[1], $known[2], [], (string) ( $fields[$result['status']] ?? '' ) );

			if( isset( $result['clients'] ) === true )
				$request['/nino/http/response']['body']['clients'] = $result['clients'];

			if( isset( $result['client_made'] ) === true )
				$request['/nino/http/response']['body']['client_made'] = $result['client_made'];
		}

		/**
		 *	The refusal for a client the core would not make: a run of the test phase that is not finished lets no client be made (409), any other word of the core is a 400
		 *
		 *	@param		string		$error				What Persons::make() answered
		 *
		 *	@return 	array											status, message and code
		 */
		private static function clientRefusal( string $error ): array {

			return $error === 'wiping' ? [ 409, 'a run of the test phase is not finished', 'crm_workshops_wiping' ] : [ 400, 'the client could not be made', 'crm_workshops_client_failed' ];
		}

		/**
		 *	The event of a request about messages: any state but draft
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		array 		$data
		 *
		 *	@return 	array|null								The row; null with the failure made
		 */
		private static function messaging( array &$appData, array &$request, array $data ): ?array {

			$row = self::find( $appData, $request, $data );

			if( $row !== null && $row['state'] === 'draft' ) {
				\Nino\Http::fail( $request, 409, 'a draft has no people to write to', 'crm_workshops_message_draft' );
				return null;
			}

			return $row;
		}

		/**
		 *	Whether a mail of a message cannot be built for the people of a group, which is then the failure of the response: the code of the reason is the code of the failure
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		array 		$event
		 *	@param		string		$audience
		 *
		 *	@return 	bool
		 */
		private static function unbuildable( array &$appData, array &$request, array $event, string $audience ): bool {

			$code = Messages::ready( $appData, $event, $audience );

			if( $code === '' )
				return false;

			\Nino\Http::fail( $request, 409, 'the mail of a message cannot be built', match( $code ) {
				'template' => 'crm_workshops_message_template',
				'address'  => 'crm_workshops_message_address',
				default    => 'crm_workshops_message_word',
			}, $code === 'template' ? [ Mails::TEMPLATES. '/'. Mails::PREFIX. 'message.tpl' ] : [] );

			return true;
		}

		/**
		 *	The messages of an event and the people each group has at the moment, with the pace the outbox delivers at
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *
		 *	@return 	array											uid, audiences, messages, pace and the state of the outbox
		 */
		private static function messages( array &$appData, array $event ): array {

			return [ 'uid' => $event['uid'], 'audiences' => Messages::audiences( $appData, $event ), 'messages' => Messages::forEvent( $appData, $event, \Nino\Modules\CrmWorkshops::clock( $appData ) ) ] + self::wave( $appData );
		}

		/**
		 *	What the page says of the pace of a wave: the mails a minute the outbox delivers of the owner's, and the state of the outbox - how many mails wait, how old the oldest is, whether that looks like a delivery that runs
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											pace and outbox
		 */
		private static function wave( array &$appData ): array {

			$outbox = Cron::state( $appData );

			return [ 'pace' => $outbox['pace'], 'outbox' => $outbox ];
		}

		/**
		 *	The check-in of an event for the owner's page: the 404 for a uid nobody has and for a draft, the 409 for a cancelled event
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		array 		$data
		 *
		 *	@return 	array|null								The row; null with the failure made
		 */
		private static function checkinEvent( array &$appData, array &$request, array $data ): ?array {

			$row = self::find( $appData, $request, $data );

			if( $row === null )
				return null;

			if( $row['state'] === 'draft' ) {
				\Nino\Http::fail( $request, 404, 'no such event', 'crm_workshops_unknown', [], 'uid' );
				return null;
			}

			if( in_array( $row['state'], Registrations::CHECKIN_STATES, true ) === false ) {
				\Nino\Http::fail( $request, 409, 'this event takes no check-in', 'crm_workshops_checkin_closed' );
				return null;
			}

			return $row;
		}

		/**
		 *	The check-in of an event: the event, the numbers and the people
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *
		 *	@return 	array											event, counts and people
		 */
		private static function checkin( array &$appData, array $event ): array {

			$clients = [];
			$confirmed = [];
			$waiting = [];
			$rank = 0;
			$locale = \Nino\Modules\Crm\Surface\Texts::locale( $appData );

			foreach( Registrations::present( $appData, (int) $event['id'] ) as $row ) {

				$client = null;

				if( $row['client_id'] !== null ) {

					$clients[(int) $row['client_id']] ??= Persons::byId( $appData, (int) $row['client_id'] );
					$client = $clients[(int) $row['client_id']];
				}

				$name = (string) $row['name'] !== '' ? (string) $row['name'] : ( $client === null ? '' : (string) $client['title'] );
				$shown = $name !== '' ? $name : (string) $row['email'];
				$person = [
					'id'          => $row['uid'],
					'name'        => $name,
					'company'     => (string) $row['company'] !== '' ? (string) $row['company'] : (string) ( $client['company'] ?? '' ),
					'email'       => $row['email'],
					'state'       => $row['state'],
					'position'    => $row['state'] === 'waiting' ? ++$rank : null,
					'attended_at' => $row['attended_at'] === null ? null : (int) $row['attended_at'],
					'onsite'      => $row['created_by'] === 'onsite',
					'incomplete'  => $client !== null && $client['ready'] === false,
					'inactive'    => $client !== null && $client['active'] === false,
				];

				if( $row['state'] === 'waiting' )
					$waiting[] = $person;
				else
					$confirmed[] = [ self::sortKey( $shown ), $row['id'], $person ];
			}

			usort( $confirmed, static fn( array $a, array $b ): int => [ $a[0], $a[1] ] <=> [ $b[0], $b[1] ] );
			$people = array_merge( array_column( $confirmed, 2 ), $waiting );

			return [
				'event'  => [ 'uid' => $event['uid'], 'title' => $event['title'], 'when' => Display::range( $event, $locale ), 'location' => $event['location'], 'state' => $event['state'] ],
				'counts' => [
					'present'   => count( array_filter( $people, static fn( array $one ): bool => $one['attended_at'] !== null ) ),
					'confirmed' => count( $confirmed ),
					'waiting'   => count( $waiting ),
				],
				'people' => $people,
			];
		}

		/**
		 *	The key a name is sorted by: lower case, the German umlauts as their base letters
		 *
		 *	@param		string		$name
		 *
		 *	@return 	string
		 */
		private static function sortKey( string $name ): string {

			return strtr( mb_strtolower( trim( $name ) ), [ 'ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'ß' => 'ss', 'é' => 'e', 'è' => 'e', 'á' => 'a', 'à' => 'a' ] );
		}

		/**
		 *	The event and the registration of a request, or the 404
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		array 		$data					uid of the event, id of the registration
		 *
		 *	@return 	array											[ the event, the registration ]; the registration is null with the failure made
		 */
		private static function registration( array &$appData, array &$request, array $data ): array {

			$event = self::find( $appData, $request, $data );

			if( $event === null )
				return [ null, null ];

			$registration = is_string( $data['id'] ?? null ) === true ? Registrations::get( $appData, $data['id'] ) : null;

			// A registration of another event is none of this one
			if( $registration === null || (int) $registration['event_id'] !== (int) $event['id'] ) {
				\Nino\Http::fail( $request, 404, 'no such sign-up', 'crm_workshops_unknown', [], 'id' );
				return [ $event, null ];
			}

			return [ $event, $registration ];
		}

		/**
		 *	Mail a person, if the owner said so (mail is on unless it is posted off): the mail is a mail of the owner, queued in this request and delivered by the outbox. A mail that is not queued is not an error of the
		 *	action - the seat is given - and its reason is in the answer (said())
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$data
		 *	@param		string		$kind
		 *	@param		array 		$event
		 *	@param		array 		$registration
		 *	@param		array 		$options
		 *
		 *	@return 	int												1 for a mail the outbox took, else 0
		 */
		private static function tell( array &$appData, array $data, string $kind, array $event, array $registration, array $options = [] ): int {

			$appData[self::REASON] = [ '', '' ];

			if( ( $data['mail'] ?? true ) === false )
				return 0;

			$sent = Mails::queue( $appData, $kind, $event, $registration, $options );
			$appData[self::REASON] = [ $sent['reason'], $sent['code'] ];

			return $sent['queued'] === true ? 1 : 0;
		}

		/**
		 *	Mail the people that moved up from the waiting list (the owner's save of a larger number of seats, the cancellation of a seat): each is told, one mail of the owner, and the answer says how many
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *	@param		array 		$promoted			The rows that moved up
		 *
		 *	@return 	array											moved_mailed
		 */
		private static function moved( array &$appData, array $event, array $promoted ): array {

			$mailed = 0;

			foreach( $promoted as $row ) {

				Journal::say( $appData, 'moved-auto', $event, $row, self::actor( $appData ) );
				$mailed += Mails::queue( $appData, 'promoted', $event, $row )['queued'] === true ? 1 : 0;
			}

			return [ 'moved_mailed' => $mailed ];
		}

		/**
		 *	What the last mail of the action came to, for the answer: the reason and its code, '' where it was queued or none was asked for
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											reason and reason_code
		 */
		private static function said( array &$appData ): array {

			$said = $appData[self::REASON] ?? [ '', '' ];

			return [ 'reason' => (string) $said[0], 'reason_code' => (string) $said[1] ];
		}

		/**
		 *	The numbers and the people of an event
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *
		 *	@return 	array											counts, free, and participants
		 */
		private static function people( array &$appData, array $event ): array {

			$counts = Registrations::counts( $appData, (int) $event['id'] );
			$people = [];
			$rank = 0;
			$clients = [];

			foreach( Registrations::forEvent( $appData, (int) $event['id'] ) as $row ) {

				$client = null;

				if( $row['client_id'] !== null ) {

					$clients[(int) $row['client_id']] ??= Persons::byId( $appData, (int) $row['client_id'] );
					$client = $clients[(int) $row['client_id']];
				}

				// What the form said that the client does not say: only the fields that were typed and differ
				$differs = [];

				if( $client !== null )
					foreach( [ 'name', 'company', 'street', 'zip', 'city', 'country' ] as $field )
						if( (string) $row[$field] !== '' && (string) $row[$field] !== (string) $client[$field] )
							$differs[$field] = (string) $row[$field];

				$people[] = [
					'id'         => $row['uid'],
					'email'      => $row['email'],
					'name'       => (string) $row['name'] !== '' ? $row['name'] : ( $client === null ? '' : $client['title'] ),
					'state'      => $row['state'],
					'position'   => $row['state'] === 'waiting' ? ++$rank : null,
					'by'         => $row['created_by'],
					'created_at' => (int) $row['created_at'],
					'completed_at' => $row['completed_at'] === null ? null : (int) $row['completed_at'],
					'attended_at' => $row['attended_at'] === null ? null : (int) $row['attended_at'],
					'cancelled_at' => $row['cancelled_at'] === null ? null : (int) $row['cancelled_at'],
					'cancelled_by' => $row['cancelled_by'],
					'locale'     => $row['locale'],
					'client'     => $row['client_id'] === null ? null : [ 'number' => $client['number'] ?? null, 'id' => (int) $row['client_id'], 'found' => $client !== null, 'ready' => $client['ready'] ?? false, 'active' => $client['active'] ?? false ],
					'form'       => $differs,
					'terms_at'   => $row['terms_at'] === null ? null : (int) $row['terms_at'],
					'privacy_at' => $row['privacy_at'] === null ? null : (int) $row['privacy_at'],
				];
			}

			return [
				'uid'          => $event['uid'],
				'state'        => $event['state'],
				'capacity'     => $event['capacity'],
				'counts'       => $counts,
				'free'         => Rules::free( $event['capacity'] === null ? null : (int) $event['capacity'], $counts['confirmed'] ),
				'participants' => $people,
			];
		}

		/**
		 *	The event a request names, or the 404
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		array 		$data
		 *
		 *	@return 	array|null								The row; null with the failure made
		 */
		private static function find( array &$appData, array &$request, array $data ): ?array {

			$row = is_string( $data['uid'] ?? null ) === true ? Store::get( $appData, $data['uid'] ) : null;

			if( $row === null )
				\Nino\Http::fail( $request, 404, 'no such event', 'crm_workshops_unknown', [], 'uid' );

			return $row;
		}

		/**
		 *	A refusal of Rules or Banner as the failure of the response
		 *
		 *	@param		array 		&$request
		 *	@param		array 		$error				[ status, message, code, params, field ]; the field may be left out
		 *
		 *	@return 	void
		 */
		private static function refuse( array &$request, array $error ): void {

			\Nino\Http::fail( $request, (int) $error[0], (string) $error[1], (string) $error[2], (array) $error[3], (string) ( $error[4] ?? '' ) );
		}

		/**
		 *	Whether an event is over: its end, or its begin where it has no end, is before the clock of the site. An event without a begin is not
		 *
		 *	@param		array 		$row
		 *	@param		int				$clock				\Nino\Modules\CrmWorkshops::clock()
		 *
		 *	@return 	bool
		 */
		private static function past( array $row, int $clock ): bool {

			$last = $row['ends_at'] ?? $row['starts_at'];

			// The instant in the zone of the event itself
			$instant = $last === null ? null : Rules::instant( (string) $last, (string) $row['timezone'] );

			return $instant !== null && $instant < $clock;
		}

		/**
		 *	An event for the list: what a row of it shows
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$row
		 *	@param		int				$clock
		 *	@param		array 		$counts				Registrations::overview()
		 *
		 *	@return 	array
		 */
		private static function summary( array &$appData, array $row, int $clock, array $counts ): array {

			$urls = Banner::seen( $appData, $row )['urls'];

			return [
				'uid'         => $row['uid'],
				'title'       => $row['title'],
				'state'       => $row['state'],
				'starts_at'   => $row['starts_at'],
				'ends_at'     => $row['ends_at'],
				'timezone'    => $row['timezone'],
				'location'    => $row['location'],
				'capacity'    => $row['capacity'],
				'price_cents' => $row['price_cents'],
				'thumb'       => $urls === [] ? '' : (string) end( $urls ),
				'past'        => self::past( $row, $clock ),
				'confirmed'   => $counts[(int) $row['id']]['confirmed'] ?? 0,
				'waiting'     => $counts[(int) $row['id']]['waiting'] ?? 0,
			];
		}

		/**
		 *	An event with every field, for its card
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$row
		 *
		 *	@return 	array
		 */
		private static function present( array &$appData, array $row ): array {

			$images = [];
			$counted = Registrations::counts( $appData, (int) $row['id'] );

			// The row the pictures belong to: the text for those who cannot see them is of the same set
			[ 'urls' => $urls, 'row' => $row ] = Banner::seen( $appData, $row );

			foreach( $urls as $width => $url )
				$images[] = [ 'width' => $width, 'url' => $url ];

			$project = Projects::concerns( $appData, $row ) === true ? [ 'project' => Projects::standing( $appData, $row ) ] : [];

			return $project + [
				'uid'            => $row['uid'],
				'title'          => $row['title'],
				'description'    => $row['description'],
				'location'       => $row['location'],
				'starts_at'      => $row['starts_at'],
				'ends_at'        => $row['ends_at'],
				'timezone'       => $row['timezone'],
				'capacity'       => $row['capacity'],
				'signup_until'   => $row['signup_until'],
				'cancel_until'   => $row['cancel_until'],
				'price_cents'    => $row['price_cents'],
				'terms'          => $row['terms'],
				'state'          => $row['state'],
				'next'           => Rules::next( $row['state'] ),
				'public_url'     => $row['state'] === 'draft' || \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === false ? '' : Signup::address( $appData, $row ),
				'confirmed'      => $counted['confirmed'],
				'waiting'        => $counted['waiting'],
				'images'         => $images,
				'image_alt'      => $row['image_alt'],
				'copied_from'    => $row['copied_from'],
				'created_at'     => $row['created_at'],
				'updated_at'     => $row['updated_at'],
			];
		}
	}
}

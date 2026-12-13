<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Logbook;
	use Nino\Modules\Crm\Settings;
	use Nino\Modules\CrmPortal\Accounts;
	use Nino\Modules\CrmPortal\Gate;
	use Nino\Modules\CrmPortal\Pages;
	use Nino\Modules\CrmPortal\Write;

	/**
	 *	Done		POST /.crm/exercises/done, the form of the portal in which a signed-in client marks an assignment of its plan as done and takes the mark back: the fields item (the id of the assignment), day (the day of an occurrence, Y-m-d, or empty), on (1 to mark,
	 *						0 to take the mark back) and the token of the form; script is 1 where the script of the portal posts. The calendar view adds the place it is to lead back to - show, from and at, the day of the page, which the field day cannot be: it is the day of the mark.
	 *						The route is entered only while the portal is on; the page that draws the forms is the portal's (Portal, Calendar, Card).
	 *
	 *						WHAT A MARK IS. One row of exercise_done for ( assignment, account, day ); day '' is the mark of the assignment as a whole, which the list view reads and writes for every assignment and the calendar view for an assignment with no day. A mark with a day is
	 *						the mark of one occurrence and is the calendar view's; it is taken only in a plan that is a calendar, and where Schedule::occurs() says the assignment is due on that day. So the owner can turn a plan from the list to the calendar and back and no mark is lost and none changes what it
	 *						means: an assignment with a day has its '' mark in the list and its marks of days in the calendar, one with no day has its '' mark in both (fits()). A mark belongs to the ACCOUNT that is signed in - two accounts of one client each have their own -
	 *						and is read only with the join on the accounts the portal holds for the client (Portal::read(), Calendar::marks()).
	 *
	 *						THE ORDER OF THE QUESTIONS is the security of the route, and each answer is the same for every visitor who asks it:
	 *						1. The token of the form (\Nino\Form::blocked()): a post the guard refused - a session that ran out under a form that stayed open - is the state expired and is not counted.
	 *						2. The address of the visitor is counted, whoever it is (\Nino\Feature::count() with a counter of its own, the bare address as the key, the setting exercises_done_attempts an hour): over the number the state is limit. Nothing was looked at before: the
	 *						   answer says nothing of the account, the assignment or the session.
	 *						3. Who and what: a visitor, an account of no client or of a client that is switched off (CrmPortal\Accounts::actor()), a client with a step of the gate to take (Gate::pending()), an item that is no id, an assignment of another client, one that is none and one whose
	 *						   exercise is gone from the type are ONE answer, a 404 in plain text that is not kept by a cache (Gate::notFound(), which is also the answer of a write whose account is not the account of its client at that time) - nothing tells an assignment that is there from one that is not.
	 *						   An exercise whose type cannot be read is no exercise that is gone: the answer is 503 with Retry-After.
	 *						4. An assignment whose mode is permanent has no mark, and a day that does not fit it - one that is no occurrence of it, a '' for an assignment with a day where the plan is a calendar (fits()) - is the state invalid (409 crm_exercises_day for the
	 *						   script); so is a value of on that is neither 1 nor 0 (400 crm_exercises_on).
	 *						5. The write, one transaction of CrmPortal\Write for the account of the client: the row of the account at the client is looked at first, the assignment and the view of the plan are asked for in the transaction, and fits() answers in it as well, and then the mark is made (INSERT ... ON CONFLICT
	 *						   DO NOTHING) or taken away, and the line of the logbook is written in it. A second post that says the same changes nothing, writes no second line and gets the same answer. The orders against the deletion of the client: the mark is written and the deletion takes it with the
	 *						   assignment (the key of the table), or the client goes first and the account is not the account of a client any more - 404, nothing written. A lock that the database is held by stops the post before the write: 503 with Retry-After, nothing written; one that stops what
	 *						   comes after the COMMIT finds the form kept and is answered as saved.
	 *						6. The answer. Without the script a 303 to the page of the exercises with ?show=, from= and day= where the post says them (the view, the first day and the chosen day of a calendar: each only where it is what Calendar says it may be), ?item=<id>, the state in
	 *						   ?done-state= (done, undone, expired, limit, invalid) and the place of the card of the assignment (#exercise-<id>) - the id is what the post said where it has the shape of an id, and nothing else of the post is ever an address. With the script (field script is 1) json: 200 { state: done|undone, item, done } for a write, and for a refusal the error of Http::fail() with the code crm_exercises_expired (409), crm_exercises_limit
	 *						   (429), crm_exercises_day (409) or crm_exercises_on (400) - every one of them carries the state in the code, and the sentence is the page's to say.
	 *
	 *						THE LOGBOOK (the client's kinds of this package, source crm-exercises): exercise-done and exercise-undone, with the address of the account as by, the id of the assignment as ref and the title of the exercise - Logbook::scrub(), and set down as the data it is - and the
	 *						day ('' for the assignment as a whole, else the day of the occurrence) as data. Written in the transaction of the step where the setting exercises_done_logged is on (it is, by default) and only for a post that changed something; an entry that cannot be written is a warning in the log and holds the mark
	 *						back from nothing. Off writes none: the mark goes all the same.
	 *
	 *	@package						Dape/Nino
	 */
	class Done {

		/**	The route of the form, the counter of the tries of an address and how long a window of it lasts in seconds	*/
		public const string ROUTE = '/.crm/exercises/done';
		public const string COUNTER = 'crm-exercises-done';
		public const int WINDOW = 3600;

		/**	The setting of the tries an hour from one network address: its key, the default and the most it takes	*/
		public const string ATTEMPTS = 'exercises_done_attempts';
		public const int DEFAULT_ATTEMPTS = 300;
		public const int MAX_ATTEMPTS = 10000;

		/**	The setting that says whether a mark and the mark taken back are written into the logbook ('1' or '0'), and the kinds of the logbook that this route writes	*/
		public const string LOGGED = 'exercises_done_logged';
		public const array KINDS = [ 'exercise-done', 'exercise-undone' ];

		/**	The states the redirect carries	*/
		public const array STATES = [ 'done', 'undone', 'expired', 'limit', 'invalid' ];

		/**	The field the script of the portal adds to its post: the answer is json then	*/
		public const string SCRIPT = 'script';

		/**
		 *	The rule of the setting ATTEMPTS: a whole number from 1 to MAX_ATTEMPTS, no leading zero and no sign
		 *
		 *	@param		string		$key
		 *	@param		string		$value
		 *
		 *	@return 	string|array
		 */
		public static function cleanAttempts( string $key, string $value ): string|array {

			if( preg_match( '/^[1-9][0-9]{0,4}$/D', $value ) !== 1 || (int) $value > self::MAX_ATTEMPTS )
				return [ 'value:'. $key ];

			return $value;
		}

		/**
		 *	The rule of the setting LOGGED: a switch
		 *
		 *	@param		string		$key
		 *	@param		string		$value
		 *
		 *	@return 	string|array
		 */
		public static function cleanLogged( string $key, string $value ): string|array {

			return Settings::flag( $key, $value );
		}

		/**
		 *	The tries an address may make in a window, as the setting says it
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	int
		 *
		 *	@throws		\PDOException							The database is held
		 */
		public static function attempts( array &$appData ): int {

			$value = Settings::get( $appData, self::ATTEMPTS );

			return preg_match( '/^[1-9][0-9]{0,4}$/D', $value ) === 1 && (int) $value <= self::MAX_ATTEMPTS ? (int) $value : self::DEFAULT_ATTEMPTS;
		}

		/**
		 *	The route
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callback( array &$appData, array &$request ): void {

			unset( $appData[Write::KEPT] );

			$item = self::posted( 'item' );

			// 1. A post whose token the guard refused: said, and not counted
			if( \Nino\Form::blocked( $request ) === true ) {
				self::refuse( $appData, $request, $item, 'expired', 409, 'crm_exercises_expired' );

				return;
			}

			$saved = [];

			try {
				// 2. Counted before anything is looked at, whoever asks. The bare address is the key, so that the kernel counts a network as one
				if( \Nino\Feature::count( $appData, self::COUNTER, \Nino\Http::getClientIp( $appData ), self::attempts( $appData ), self::WINDOW ) === false ) {
					self::refuse( $appData, $request, $item, 'limit', 429, 'crm_exercises_limit' );

					return;
				}

				self::mark( $appData, $request, $item, $saved );
			}
			catch( \PDOException $e ) {

				// A database that another process holds is a wait, and nothing else of the database is told to the visitor
				if( Write::busy( $e ) === false )
					throw $e;

				// The lock came after the COMMIT of the write: the mark is kept, and the answer is the one of a post that went through
				if( ( $appData[Write::KEPT] ?? false ) === true && $saved !== [] ) {
					trigger_error( 'CrmExercises: the mark was kept, the database was held for what follows', E_USER_WARNING );
					self::saved( $appData, $request, $item, $saved );

					return;
				}

				Gate::busy( $appData, $request );
			}
		}

		/**
		 *	What the route does for a post that passed the token and the count
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$item					What the visitor posted
		 *	@param		array 		&$saved				state (done or undone) and item, set in the transaction where the write went through
		 *
		 *	@return 	void
		 *
		 *	@throws		\PDOException							The database is held or cannot be read
		 */
		private static function mark( array &$appData, array &$request, string $item, array &$saved ): void {

			// 3. Who and what: one answer for everybody the post is not for
			$who = Accounts::actor( $appData );

			if( $who === null || Gate::pending( $appData, $who[0] ) !== '' || preg_match( Portal::ITEM, $item ) !== 1 ) {
				Gate::notFound( $request );

				return;
			}

			$client = (int) $who[0]['id'];
			$member = (string) $who[1]['id'];
			$row = Db::row( $appData, 'SELECT id, exercise, mode, day, rhythm, times FROM exercise_items WHERE id = :id AND client_id = :client', [ 'id' => (int) $item, 'client' => $client ] );
			$catalogue = $row === null ? [] : Library::catalogue( $appData );

			// The type that cannot be read is no exercise that is gone: the client is told to try later - and only the owner of the assignment is asked
			if( $row !== null && $catalogue === null ) {
				$request['/nino/http/response']['statusCode'] = 503;
				$request['/nino/http/response']['body'] = 'Service Unavailable';
				$request['/nino/http/response']['header']['Content-Type'] = 'text/plain; charset=utf-8';
				$request['/nino/http/response']['header']['Cache-Control'] = 'no-store';
				$request['/nino/http/response']['header']['Retry-After'] = '5';

				return;
			}

			$exercise = null;

			foreach( (array) ( $catalogue['exercises'] ?? [] ) as $one )
				if( $row !== null && $one['id'] === (string) $row['exercise'] )
					$exercise = $one;

			if( $row === null || $exercise === null ) {
				Gate::notFound( $request );

				return;
			}

			// 4. What does not fit the assignment: no mark for one that is permanent, no day that is no occurrence of it, no value of on that is not a switch
			$day = self::posted( 'day' );
			$on = self::posted( 'on' );

			if( self::fits( $row, $day, (string) ( Plan::row( $appData, $client )['view'] ?? 'list' ) ) === false ) {
				self::refuse( $appData, $request, $item, 'invalid', 409, 'crm_exercises_day' );

				return;
			}

			if( $on !== '1' && $on !== '0' ) {
				self::refuse( $appData, $request, $item, 'invalid', 400, 'crm_exercises_on' );

				return;
			}

			// 5. The write: the question after the assignment is asked in the transaction too, and that one decides
			$logged = Settings::get( $appData, self::LOGGED ) !== '0';
			$id = (int) $item;
			$title = Logbook::scrub( $exercise['title'] );
			$by = mb_substr( (string) $who[1]['email'], 0, Logbook::VALUE, 'UTF-8' );

			$answer = Write::asAccount( $appData, $request, $client, $member, static function() use ( &$appData, &$saved, $client, $member, $id, $day, $on, $logged, $title, $by ): string {

				$held = Db::row( $appData, 'SELECT mode, day, rhythm, times FROM exercise_items WHERE id = :id AND client_id = :client', [ 'id' => $id, 'client' => $client ] );

				if( $held === null )
					return 'gone';

				// The question of the day is asked in the transaction, with the view the plan has in it: a plan that was turned to the calendar since the form was drawn does not take the mark of the list
				if( self::fits( $held, $day, (string) ( Plan::row( $appData, $client )['view'] ?? 'list' ) ) === false )
					return 'invalid';

				if( $on === '1' )
					$changed = Db::exec( $appData, 'INSERT INTO exercise_done ( item, member_id, day, at ) VALUES ( :item, :member, :day, :at ) ON CONFLICT DO NOTHING', [ 'item' => $id, 'member' => $member, 'day' => $day, 'at' => gmdate( 'Y-m-d\TH:i:s\Z' ) ] ) > 0;
				else
					$changed = Db::exec( $appData, 'DELETE FROM exercise_done WHERE item = :item AND member_id = :member AND day = :day', [ 'item' => $id, 'member' => $member, 'day' => $day ] ) > 0;

				$kind = $on === '1' ? 'exercise-done' : 'exercise-undone';

				// A line of the logbook for what changed and for nothing else: the second of two posts that say the same writes none. A line that cannot be written is a warning, and the mark is kept
				if( $changed === true && $logged === true ) {

					$written = Logbook::add( $appData, [ 'source' => \Nino\Modules\CrmExercises::KEY, 'kind' => $kind, 'client_id' => $client, 'ref' => (string) $id, 'by' => $by !== '' ? $by : 'visitor', 'data' => [ 'title' => $title, 'day' => $day ] ] );

					if( is_string( $written ) === true )
						trigger_error( 'CrmExercises: the logbook entry '. $kind. ' was not written ('. $written. ')', E_USER_WARNING );
				}

				$saved = [ 'state' => $on === '1' ? 'done' : 'undone', 'item' => $id ];

				return 'saved';
			} );

			// Answered already: the account is none of the client (404) or the database is held (503)
			if( $answer === null )
				return;

			if( $answer === 'gone' || $answer === false ) {
				Gate::notFound( $request );

				return;
			}

			if( $answer === 'invalid' ) {
				self::refuse( $appData, $request, $item, 'invalid', 409, 'crm_exercises_day' );

				return;
			}

			// 6. The answer
			self::saved( $appData, $request, $item, $saved );
		}

		/**
		 *	Whether a mark with a day fits an assignment, in the plan as its view says: the one rule that both asks of the route (a permanent assignment has no mark; a day is taken where Schedule::occurs() says the assignment is due on it; the day '' is the mark of the
		 *	assignment as a whole, which an assignment with no day has in either view and any assignment has in the list; a day of an occurrence is taken in a plan that is a calendar only)
		 *
		 *	@param		array 		$item					mode, day, rhythm and times
		 *	@param		string		$day					What the post said: Y-m-d or ''
		 *	@param		string		$view					The view of the plan, list or calendar
		 *
		 *	@return 	bool
		 */
		private static function fits( array $item, string $day, string $view ): bool {

			if( (string) $item['mode'] !== 'check' )
				return false;

			if( $day === '' )
				return (string) $item['day'] === '' || $view !== 'calendar';

			// The mark of a day is the calendar's alone: in a plan that is a list only the day empty is taken
			return $view === 'calendar' && Schedule::occurs( $item, $day );
		}

		/**
		 *	The answer to a post that was written, or that said what was written already
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$item
		 *	@param		array 		$saved				state and item
		 *
		 *	@return 	void
		 */
		private static function saved( array &$appData, array &$request, string $item, array $saved ): void {

			if( self::posted( self::SCRIPT ) === '1' ) {
				\Nino\Http::ok( $request, [ 'state' => $saved['state'], 'item' => $saved['item'], 'done' => $saved['state'] === 'done' ] );

				return;
			}

			self::redirect( $appData, $request, $item, $saved['state'] );
		}

		/**
		 *	The answer to a post that is refused for a reason the page can say: the error with its code for the script of the portal, for any other post the redirect to the page with the state. Nothing was written
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$item					What the visitor posted
		 *	@param		string		$state				One of STATES
		 *	@param		int				$status				The status of the error
		 *	@param		string		$code					The code of the error
		 *
		 *	@return 	void
		 */
		private static function refuse( array &$appData, array &$request, string $item, string $state, int $status, string $code ): void {

			if( self::posted( self::SCRIPT ) === '1' ) {
				\Nino\Http::fail( $request, $status, 'the post of an exercise was refused: '. $state, $code, [], 'item' );

				return;
			}

			self::redirect( $appData, $request, $item, $state );
		}

		/**
		 *	The redirect to the page of the exercises: the place of a calendar where the post says one (show, from and at - each only where it is a view and a day Calendar takes), the id of the item where the post said one that has the shape of an id, the state, and the place
		 *	of the card
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$item
		 *	@param		string		$state
		 *
		 *	@return 	void
		 */
		private static function redirect( array &$appData, array &$request, string $item, string $state ): void {

			$page = Pages::address( $appData, Portal::URI );
			$shaped = preg_match( Portal::ITEM, $item ) === 1;
			$show = self::posted( Calendar::SHOW );
			$from = self::posted( Calendar::FROM );
			$at = self::posted( Calendar::AT );
			$place = ( in_array( $show, Calendar::SHOWS, true ) === true ? Calendar::SHOW. '='. $show. '&' : '' ). ( Schedule::valid( $from ) === true ? Calendar::FROM. '='. $from. '&' : '' ). ( Schedule::valid( $at ) === true ? Calendar::DAY. '='. $at. '&' : '' );

			Gate::redirect( $appData, $request, $page === '' ? '' : $page. '?'. $place. ( $shaped === true ? 'item='. $item. '&' : '' ). Portal::STATE. '='. $state. ( $shaped === true ? '#'. Portal::ANCHOR. $item : '' ) );
		}

		/**
		 *	A field of the post as a text: what is no text is ''
		 *
		 *	@param		string		$key
		 *
		 *	@return 	string
		 */
		private static function posted( string $key ): string {

			return is_string( $_POST[$key] ?? null ) === true ? $_POST[$key] : '';
		}
	}
}

<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Files;
	use Nino\Modules\CrmPortal\Accounts;
	use Nino\Modules\CrmPortal\Chrome;
	use Nino\Modules\CrmPortal\View;
	use Nino\Modules\CrmPortal\Write;

	/**
	 *	Portal	The exercises of a client in the portal: the page /portal/exercises, drawn by the shortcode [crm-exercises-portal] (guarded, and for a client whose gate has no step pending) - the route of the install unit names the features crm-exercises and crm-portal and
	 *						answers only while both are on - and the entry of the navigation that leads to it. The page shows the plan of the client as a list: on the left (on a phone above) every assignment in the order of the plan with its mark, on the right (below) the
	 *						exercise of the one that is chosen, drawn by Card. A plan whose view is the calendar is drawn by Calendar: an overview of days and the exercises of the chosen day; the view is the owner's choice (the plan), the address chooses only the days it shows.
	 *
	 *						WHAT THE PAGE READS, ONCE (read()): the type of the exercises as a whole (Library::catalogue(), one read of the file), the plan, the assignments, the marks of the account that is signed in - one question each - and the media of the exercise that is
	 *						shown (of the exercises of the chosen day, in the calendar view), in one more. Nothing is read for each assignment: a plan of two hundred assignments asks what a plan of two asks. An assignment whose exercise is gone from the type is left out of the page (the owner is told of it in the status of the CRM and
	 *						takes it out of the plan); a type that cannot be read is no plan with nothing in it - the page says that the exercises cannot be loaded at the moment, and says no word of "no plan".
	 *
	 *						WHICH MARKS A VIEW READS: the list view the mark of every assignment as a whole (the day ''), the calendar view that of an assignment with no day and the marks of the days of one with a day (Calendar). Turning a plan from one view to the other loses no mark and
	 *						changes the meaning of none.
	 *
	 *						WHOSE MARKS: only the account that is signed in, and only through the accounts the portal holds for the client at the time (the join on client_accounts): the ticks of another account of the client, of an account that left it and of one that belongs to
	 *						another client are read by nobody here. Two accounts of one client each see their own; the owner sees both in the tab of the client card (Plan).
	 *
	 *						WHICH ASSIGNMENT IS SHOWN is ?item=<id> where that is an assignment the page lists, else the first one that is ticked off and has no mark yet, else the first. An id that is none, one of another client's and one of an assignment that is not listed are the
	 *						default, and tell nothing of what is not there. What a post leaves on the page is ?done-state= (Done::STATES), said once in the card of the assignment.
	 *
	 *						The entry of the navigation (shown()) stands for a client that has a plan with at least one assignment whose exercise there is, or a text for the page - and for every client where the type cannot be read, so that the page can say it. Nothing here is stored or sent.
	 *
	 *	@package						Dape/Nino
	 */
	class Portal {

		/**	The page of the portal, as the Element-URI of the route the unit makes, and the folder of its parts as files of the project	*/
		public const string URI = '/portal/exercises';
		public const string DIRECTORY = '/templates/crm-exercises-portal';

		/**	The key of the package's entries at the points of the portal	*/
		public const string KEY = 'exercises';

		/**	The root of the words of the package in the portal	*/
		public const string WORDS = '/feature/crm-exercises/';

		/**	The prefix of the id of a card, which the redirect of a post and the rows of the list name; the shape of the id of an assignment a request names; the field of the query that carries the state of a post	*/
		public const string ANCHOR = 'exercise-';
		public const string ITEM = '/^[1-9][0-9]{0,9}$/D';
		public const string STATE = 'done-state';

		/**	The field a text of the owner is written out by: plain text with its line breaks	*/
		public const array PLAIN = [ 'type' => 'string', 'breaks' => true ];

		/**	What shown() has told for the request: the client and the answer	*/
		private const string SHOWN = './crm-exercises/portal/shown';

		/**
		 *	[crm-exercises-portal]
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	string
		 */
		public static function doExercises( array &$appData, array $args ): string {

			// The classes of the portal are not there where it is removed: the shortcode draws nothing then, on a page of the project as well
			if( \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === false )
				return '';

			return Chrome::guarded( $appData, static function() use ( &$appData, $args ): string {

				[ $client, $pending ] = Chrome::standing( $appData );

				// The portal's own gate (Chrome::gated()) answers for a visitor and a client with a step pending below as well; the sentence stays so that the head with the actions is not drawn for either, and nothing is asked of the plan for them
				if( $client === null || $pending !== '' )
					return Chrome::gated( $appData, static fn( array $client ): string => '' );

				$head = View::draw( $appData, 'head', [ '[[title]]' => View::esc( (string) \Nino\Html::resolveTextfill( $appData, '/_nino/webpage'. self::URI. '/title' ) ), '[[actions]]' => Chrome::doActions( $appData, [] ) ] );
				$classes = \Nino\Feature::classes( $args );

				return $head. Chrome::gated( $appData, static function( array $client ) use ( &$appData, $classes ): string {

					return self::page( $appData, $client, $classes );
				} );
			} );
		}

		/**
		 *	'/nino/http/response/GET://portal/exercises': where the portal is not on the route is a page that is not there - the answer is a 404 with no page in it. The route the unit installs names the features and the kernel does not
		 *	answer it then; a route of a project that does not name them reaches this answer
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackResponse( array &$appData, array &$request ): void {

			if( \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === true )
				return;

			$request['/nino/http/response']['statusCode'] = 404;
			$request['/nino/http/response']['body'] = '';
		}

		/**
		 *	Whether the entry of the navigation is shown: the client has a plan with an assignment whose exercise there is, or a text for the page - and where that cannot be told, the type cannot be read, or the database is held, the entry is shown and the page says what it can say
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it
		 *
		 *	@return 	bool
		 */
		public static function shown( array &$appData, array $client ): bool {

			$id = (int) $client['id'];

			// Asked once for a request: the bar is drawn once, and a page that draws it twice asks the file once
			if( ( $appData[self::SHOWN]['client'] ?? null ) === $id )
				return (bool) $appData[self::SHOWN]['answer'];

			try {
				$text = trim( (string) ( Plan::row( $appData, $id )['text'] ?? '' ) );
				$known = Library::ids( $appData );
				$answer = $known === null || $text !== '';

				if( $answer === false )
					foreach( Plan::items( $appData, $id ) as $item )
						$answer = $answer || in_array( $item['exercise'], $known, true );
			}
			catch( \PDOException $e ) {

				// The database that cannot be read is no plan with nothing in it
				$answer = true;
			}

			$appData[self::SHOWN] = [ 'client' => $id, 'answer' => $answer ];

			return $answer;
		}

		/**
		 *	What the page reads of the plan of a client for one account, in one question each. A plan whose view is the calendar is read by Calendar::read() from here: the same questions for the days it shows
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it
		 *	@param		string		$member				The id of the account that is signed in
		 *	@param		string		$wanted				The item the request named, as it said it
		 *	@param		array 		$at						The show, from and day the request named, as it said them: what the calendar view takes
		 *
		 *	@return 	array											state (ok, or unreadable where the type cannot be read), view and text of the plan, field (of the model of the description), by (the exercises by 'x'. their short name),
		 *																		items (the assignments whose exercise there is, in the order of the plan, each with title and, in the list view, done), selected (the id of the one that is shown, 0 for none), media (the media of its exercise) and files (whether Files can be read);
		 *																		in the calendar view frame, cells, on and galleries as Calendar::read() has them
		 *
		 *	@throws		\PDOException							The database is held or cannot be read
		 */
		public static function read( array &$appData, array $client, string $member, string $wanted, array $at = [] ): array {

			$id = (int) $client['id'];
			$plan = Plan::row( $appData, $id );
			$assignments = Plan::items( $appData, $id );
			$catalogue = Library::catalogue( $appData );

			$read = [ 'state' => $catalogue === null ? 'unreadable' : 'ok', 'view' => (string) ( $plan['view'] ?? 'list' ), 'text' => (string) ( $plan['text'] ?? '' ), 'field' => $catalogue['field'] ?? self::PLAIN, 'by' => [], 'items' => [], 'selected' => 0, 'media' => [], 'files' => true ];

			if( $catalogue === null )
				return $read;

			foreach( $catalogue['exercises'] as $exercise )
				$read['by']['x'. $exercise['id']] = $exercise;

			if( $read['view'] === 'calendar' )
				return Calendar::read( $appData, $read, $assignments, $id, $member, $at );

			$done = self::done( $appData, $id, $member );

			foreach( $assignments as $item ) {

				$exercise = $read['by']['x'. $item['exercise']] ?? null;

				// An assignment whose exercise is gone is no line of the page
				if( $exercise === null )
					continue;

				$read['items'][] = $item + [ 'title' => $exercise['title'], 'done' => $item['mode'] === 'check' && isset( $done[$item['id']] ) ];
			}

			$read['selected'] = self::choose( $read['items'], $wanted );

			if( $read['selected'] !== 0 ) {

				$exercise = '';

				foreach( $read['items'] as $item )
					if( $item['id'] === $read['selected'] )
						$exercise = $item['exercise'];

				$read['media'] = self::media( $appData, [ $exercise ], $read['files'] )[$exercise] ?? [];
			}

			return $read;
		}

		/**
		 *	The assignments of a client that the account has marked as a whole, in one question: the join on the accounts the portal holds for the client keeps out the marks of an account that left the client or belongs to another, whatever the row says, and the
		 *	question is for the account that is signed in and for no other
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$client
		 *	@param		string		$member
		 *
		 *	@return 	array											The ids of the assignments, as keys
		 */
		public static function done( array &$appData, int $client, string $member ): array {

			$done = [];

			foreach( Db::rows( $appData, 'SELECT d.item FROM exercise_done d JOIN exercise_items i ON i.id = d.item JOIN client_accounts a ON a.member_id = d.member_id AND a.client_id = i.client_id WHERE i.client_id = :client AND d.member_id = :member AND d.day = \'\'', [ 'client' => $client, 'member' => $member ] ) as $row )
				$done[(int) $row['item']] = true;

			return $done;
		}

		/**
		 *	The assignment that is shown: the one the request names where the page lists it, else the first that is ticked off and has no mark, else the first
		 *
		 *	@param		array 		$items
		 *	@param		string		$wanted
		 *
		 *	@return 	int												0 where there is none
		 */
		private static function choose( array $items, string $wanted ): int {

			if( preg_match( self::ITEM, $wanted ) === 1 )
				foreach( $items as $item )
					if( $item['id'] === (int) $wanted )
						return $item['id'];

			foreach( $items as $item )
				if( $item['mode'] === 'check' && $item['done'] === false )
					return $item['id'];

			return $items[0]['id'] ?? 0;
		}

		/**
		 *	The media of exercises, in one question: what a card draws of them, in the order of the owner. A file's state is what Files says of it - ok, or gone (Files carries it as removed, does not know it, has no bytes for it, or it lies outside the library) - and
		 *	nothing of a medium that is a link needs Files. The token of the link that shares a file is never read: it is the owner's
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$exercises		The short names, as text
		 *	@param		bool			&$files				Whether the files of the media can be told of: false where Files is off or its index cannot be read
		 *
		 *	@return 	array											short name => list of id, kind, file, url, label, name, width, height and state
		 *
		 *	@throws		\PDOException
		 */
		public static function media( array &$appData, array $exercises, bool &$files ): array {

			$names = [];
			$marks = [];

			foreach( array_values( $exercises ) as $number => $exercise ) {
				$marks[] = ':e'. $number;
				$names['e'. $number] = (string) $exercise;
			}

			if( $names === [] )
				return [];

			$files = \Nino\Modules\Crm::featureOn( $appData, 'files' ) === true && Files::indexState( $appData ) !== 'unreadable';
			$media = [];

			foreach( Db::rows( $appData, 'SELECT id, exercise, kind, file, url, label, width, height FROM exercise_media WHERE exercise IN ( '. implode( ', ', $marks ). ' ) ORDER BY exercise, position, id', $names ) as $row ) {

				$entry = $files === true && (string) $row['file'] !== '' ? Files::file( $appData, (string) $row['file'] ) : null;
				$state = 'ok';

				if( (string) $row['file'] !== '' )
					$state = $entry === null || isset( $entry['gone'] ) === true || Media::inLibrary( $appData, $entry ) === false || Files::path( $appData, (string) $row['file'] ) === null ? 'gone' : 'ok';

				$media[(string) $row['exercise']][] = [ 'id' => (int) $row['id'], 'kind' => (string) $row['kind'], 'file' => (string) $row['file'], 'url' => (string) $row['url'], 'label' => (string) $row['label'], 'name' => (string) ( $entry['name'] ?? '' ), 'width' => (int) $row['width'], 'height' => (int) $row['height'], 'state' => $state ];
			}

			return $media;
		}

		/**
		 *	The page for a client that may read it: the plan as a list or as a calendar, or the sentence that says why there is none
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		string		$classes			As Feature::classes() has them
		 *
		 *	@return 	string
		 */
		private static function page( array &$appData, array $client, string $classes ): string {

			$who = Accounts::actor( $appData );

			if( $who === null )
				return '';

			try {
				$read = self::read( $appData, $client, (string) $who[1]['id'], Chrome::query( $appData, 'item' ), [ Calendar::SHOW => Chrome::query( $appData, Calendar::SHOW ), Calendar::FROM => Chrome::query( $appData, Calendar::FROM ), Calendar::DAY => Chrome::query( $appData, Calendar::DAY ) ] );
			}
			catch( \PDOException $e ) {

				// A database that another process holds is the busy answer of the page (Chrome::guarded()); any other that cannot be read is not a plan with nothing in it: the page says it cannot be reached
				if( Write::busy( $e ) === true )
					throw $e;

				trigger_error( 'CrmExercises: the plan of a client could not be read ('. get_class( $e ). ')', E_USER_WARNING );
				$read = [ 'state' => 'unreadable', 'view' => 'list', 'text' => '', 'items' => [] ];
			}

			$lead = trim( (string) $read['text'] ) === '' ? '' : View::draw( $appData, 'lead', [ '[[text]]' => \Nino\Html::fieldValue( (string) $read['text'], self::PLAIN ) ], [], self::DIRECTORY );

			if( $read['state'] !== 'ok' || $read['items'] === [] )
				return View::draw( $appData, 'exercises-empty', [ '[[classes]]' => $classes, '[[text]]' => $read['state'] === 'ok' ? $lead : '', '[[empty]]' => Chrome::emptyState( $appData, $read['state'] === 'ok' ? 'list-checks' : 'circle-alert', View::text( $appData, self::WORDS. 'portal/'. ( $read['state'] === 'ok' ? 'empty' : 'unavailable' ) ), 'crm-ex__empty' ) ], [], self::DIRECTORY );

			$state = Chrome::query( $appData, self::STATE );

			// A plan whose view is the calendar is Calendar's page; the list is drawn for every other
			if( $read['view'] === 'calendar' )
				return Calendar::page( $appData, $read, $lead, $classes, in_array( $state, Done::STATES, true ) === true ? $state : '' );

			$rows = '';
			$shown = null;

			foreach( $read['items'] as $item ) {

				$rows .= self::row( $appData, $item, $item['id'] === $read['selected'] );

				if( $item['id'] === $read['selected'] )
					$shown = $item;
			}

			return View::draw( $appData, 'exercises', [
				'[[classes]]'	=> $classes,
				'[[text]]'		=> $lead,
				'[[live]]'		=> View::draw( $appData, 'live', [], [], self::DIRECTORY ),
				'[[rows]]'		=> $rows,
				'[[card]]'		=> $shown === null ? '' : Card::draw( $appData, [ 'item' => $shown, 'exercise' => $read['by']['x'. $shown['exercise']], 'field' => $read['field'], 'media' => $read['media'], 'done' => $shown['done'], 'state' => in_array( $state, Done::STATES, true ) === true ? $state : '', 'files' => $read['files'] ] ),
			], [], self::DIRECTORY );
		}

		/**
		 *	One line of the list: the title as a link to the assignment with the place of its card, the mark of one that is done, the line of the one that is shown marked as the current one
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$item
		 *	@param		bool			$current
		 *
		 *	@return 	string
		 */
		private static function row( array &$appData, array $item, bool $current ): string {

			$href = View::address( $appData, self::URI, '?item='. $item['id']. '#'. self::ANCHOR. $item['id'] );

			return View::draw( $appData, 'row', [
				'[[state]]'		=> ( $current === true ? ' crm-ex__row--current' : '' ). ( $item['done'] === true ? ' crm-ex__row--done' : '' ),
				'[[item]]'		=> View::esc( (string) $item['id'] ),
				'[[href]]'		=> View::esc( $href ),
				'[[current]]'	=> $current === true ? ' aria-current="true"' : '',
				'[[title]]'		=> View::esc( (string) $item['title'] ),
				'[[done]]'		=> $item['mode'] === 'check' ? View::draw( $appData, 'done', [ '[[hidden]]' => $item['done'] === true ? '' : ' hidden' ], [], self::DIRECTORY ) : '',
			], [], self::DIRECTORY );
		}
	}
}

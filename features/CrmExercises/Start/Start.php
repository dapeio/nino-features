<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\CrmPortal\Accounts;
	use Nino\Modules\CrmPortal\Fresh;
	use Nino\Modules\CrmPortal\View;
	use Nino\Modules\CrmPortal\Write;

	/**
	 *	Start		What the package says on the start page of the portal: the card of the exercises, the key figure over the cards and the news since the last visit. The card and the figure are made of what gather() reads once for the page - the exercises of today for a plan that is a
	 *							calendar, the ones still to do for a plan that is a list - and nothing else, so that a card and a figure cannot disagree.
	 *
	 *							WHAT IS READ, ONCE (load()): the type of the exercises as a whole (Library::catalogue(), one read of the file), the plan, the assignments and the marks of the account that is signed in, one question each, the way the page of the exercises asks them and by the same helpers - Portal::done()
	 *							for the list, Calendar::marks() and Calendar::due() for the calendar, with today as Plan::today() says it. There is no second rule of what is due or done: a plan of two hundred assignments asks what a plan of two asks. Only the marks of the account that is signed in are read,
	 *							and only through the accounts the portal holds for the client (the join on client_accounts): the marks of another account of the client, of one that left it and of one that belongs to another client are read by nobody here. An assignment whose exercise is gone from the type is no line.
	 *							What load() answers is a state: ok (with the view, today and the assignments of the view), unreadable (the type or the database cannot be read) or none (the account that is signed in is not the account of the client). The card and the figure say nothing in the last two, which is not
	 *							the same as "nothing to do": a type that cannot be read is never taken for a plan with nothing in it, and no sentence of "no plan" is said.
	 *
	 *							THE CARD. A calendar: the exercises of today in the order of the plan, each with its state - one that is ticked off and done with its icon and its word, one that is still to do with its word, a permanent one with none. A list: the exercises that are to do, the first
	 *							Start::ROWS of them, the number every card of the start page lists. Each line is a link to the exercise: the calendar's to the day of today (?day=<today>), the list's to the assignment (?item=<id>), both to the place of its card on the page. The card says its last line, the way to
	 *							all of them. Where there is nothing to list - no plan, nothing due today, nothing to do - the card is not there, as the card of the dates is not there when nothing is coming.
	 *
	 *							THE KEY FIGURE. A calendar: how many of the exercises of today that are ticked off are done, of how many ("2 of 3", with "today" under it); a list: how many are still to do. It stands for nothing that is none: no plan, nothing to tick off today, nothing to do.
	 *
	 *							THE NEWS. An assignment is new when it was made after the sign-in before this one (CrmPortal\Fresh, client_accounts.visited_before - the mark the documents and the files count by) and its exercise is there. Counted in one question, whatever the length of the plan.
	 *
	 *							Every value that is typed - the title of an exercise, the text of an assignment - enters the markup escaped, in ONE pass, as the characters it is. Nothing is stored or sent here.
	 *
	 *	@package						Dape/Nino
	 */
	class Start {

		/**	What the package says at the points of the start page: the key it enters them under, and the part of the words that is its own there	*/
		public const string KEY = Portal::KEY;
		public const string WORDS = Portal::WORDS;

		/**
		 *	'gather' of the start page: what the card and the figure read once
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array|null	$project
		 *
		 *	@return 	array											state (ok, unreadable or none) and, where it is ok, view, today (Y-m-d) and items (each of id, exercise, title, text, mode and done)
		 *
		 *	@throws		\PDOException							The database is held by another process: the page says so (Write::busy())
		 */
		public static function load( array &$appData, array $client, ?array $project ): array {

			$who = Accounts::actor( $appData );

			// What is read is for the account that is signed in, which is the account of this client
			if( $who === null || (int) $who[0]['id'] !== (int) $client['id'] )
				return [ 'state' => 'none' ];

			try {
				$catalogue = Library::catalogue( $appData );

				if( $catalogue === null )
					return [ 'state' => 'unreadable' ];

				$id = (int) $client['id'];
				$member = (string) $who[1]['id'];
				$view = (string) ( Plan::row( $appData, $id )['view'] ?? 'list' );
				$titles = [];

				foreach( $catalogue['exercises'] as $exercise )
					$titles['x'. $exercise['id']] = $exercise['title'];

				$items = [];

				foreach( Plan::items( $appData, $id ) as $item )
					if( isset( $titles['x'. $item['exercise']] ) === true )
						$items[] = $item + [ 'title' => $titles['x'. $item['exercise']] ];

				$today = Plan::today( $appData );

				if( $view === 'calendar' )
					$items = $items === [] ? [] : Calendar::due( $items, $today, Calendar::marks( $appData, $id, $member, $today, $today, $today ) );
				else {

					$marked = Portal::done( $appData, $id, $member );
					$items = array_map( static fn( array $item ): array => $item + [ 'done' => $item['mode'] === 'check' && isset( $marked[$item['id']] ) ], $items );
				}
			}
			catch( \PDOException $e ) {

				// A database that another process holds is the busy answer of the page; any other that cannot be read is no plan with nothing in it
				if( Write::busy( $e ) === true )
					throw $e;

				trigger_error( 'CrmExercises: the plan of a client could not be read for the start page ('. get_class( $e ). ')', E_USER_WARNING );

				return [ 'state' => 'unreadable' ];
			}

			return [ 'state' => 'ok', 'view' => $view === 'calendar' ? 'calendar' : 'list', 'today' => $today, 'items' => array_map( static fn( array $item ): array => [ 'id' => $item['id'], 'exercise' => $item['exercise'], 'title' => $item['title'], 'text' => $item['text'], 'mode' => $item['mode'], 'done' => $item['done'] ], $items ) ];
		}

		/**
		 *	'card' of the start page: the exercises of today, or the ones still to do
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$context			The context of the page, with what load() read in packages
		 *
		 *	@return 	string										'' where there is nothing to list or the portal has no page of the exercises
		 */
		public static function card( array &$appData, array &$context ): string {

			$read = self::read( $context );
			$href = View::address( $appData, Portal::URI );

			if( $read === null || $href === '' )
				return '';

			$calendar = $read['view'] === 'calendar';
			$shown = $calendar === true ? $read['items'] : array_values( array_filter( $read['items'], static fn( array $item ): bool => $item['mode'] === 'check' && $item['done'] === false ) );
			$rows = '';

			foreach( array_slice( $shown, 0, \Nino\Modules\CrmPortal\Start::ROWS ) as $item ) {

				$to = View::address( $appData, Portal::URI, ( $calendar === true ? '?'. Calendar::DAY. '='. $read['today'] : '?item='. $item['id'] ). '#'. Portal::ANCHOR. $item['id'] );

				if( $to === '' )
					return '';

				$rows .= View::draw( $appData, 'start-row', [
					'[[state]]'	=> $item['done'] === true ? ' crm-ex__start--done' : '',
					'[[href]]'	=> View::esc( $to ),
					'[[title]]'	=> View::esc( (string) $item['title'] ),
					'[[mark]]'	=> $calendar === false || $item['mode'] !== 'check' ? '' : View::draw( $appData, $item['done'] === true ? 'done' : 'todo', [ '[[hidden]]' => '' ], [], Portal::DIRECTORY ),
					'[[text]]'	=> trim( (string) $item['text'] ) === '' ? '' : View::draw( $appData, 'start-text', [ '[[text]]' => View::esc( (string) $item['text'] ) ], [], Portal::DIRECTORY ),
				], [], Portal::DIRECTORY );
			}

			if( $rows === '' )
				return '';

			return View::draw( $appData, 'start-list', [ '[[rows]]' => $rows ] ). View::draw( $appData, 'start-more', [ '[[href]]' => View::esc( $href ), '[[text]]' => View::text( $appData, self::WORDS. 'card/all' ) ] );
		}

		/**
		 *	'tile' of the start page: how many of today's exercises are done, or how many are still to do
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$context
		 *
		 *	@return 	array|null								href, value and sub; null where there is nothing to say, the type cannot be read or the portal has no page of the exercises
		 */
		public static function tile( array &$appData, array &$context ): ?array {

			$read = self::read( $context );
			$href = View::address( $appData, Portal::URI );

			if( $read === null || $href === '' )
				return null;

			$check = array_filter( $read['items'], static fn( array $item ): bool => $item['mode'] === 'check' );
			$open = array_filter( $check, static fn( array $item ): bool => $item['done'] === false );

			if( $read['view'] === 'calendar' )
				return $check === [] ? null : [ 'href' => $href, 'value' => View::plain( $appData, self::WORDS. 'tile/of', [ '{done}' => (string) ( count( $check ) - count( $open ) ), '{total}' => (string) count( $check ) ] ), 'sub' => View::plain( $appData, self::WORDS. 'tile/today' ) ];

			return $open === [] ? null : [ 'href' => $href, 'value' => (string) count( $open ), 'sub' => View::plain( $appData, self::WORDS. 'tile/open-'. ( count( $open ) === 1 ? 'one' : 'many' ), [ '{count}' => (string) count( $open ) ] ) ];
		}

		/**
		 *	'fresh': the assignments made since the last sign-in whose exercise is there
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	int
		 *
		 *	@throws		\PDOException							The database cannot be read
		 */
		public static function fresh( array &$appData, array $client ): int {

			$since = Fresh::since( $appData );

			if( $since === null )
				return 0;

			$known = Library::ids( $appData );

			if( $known === null )
				return 0;

			$count = 0;

			// One question: the time is what the module keeps, a text of one shape, so that the comparison of the database is the one in time; Fresh::isNew() has the last word
			foreach( Db::rows( $appData, 'SELECT exercise, created FROM exercise_items WHERE client_id = :client AND created > :since', [ 'client' => (int) $client['id'], 'since' => gmdate( 'Y-m-d\TH:i:s\Z', $since ) ] ) as $row )
				$count += in_array( (string) $row['exercise'], $known, true ) === true && Fresh::isNew( $appData, (string) $row['created'] ) === true ? 1 : 0;

			return $count;
		}

		/**
		 *	'fresh': where the news lead to
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	string										A path of the portal
		 */
		public static function href( array &$appData, array $client ): string {

			return View::address( $appData, Portal::URI );
		}

		/**
		 *	What load() read, where it is something to say of
		 *
		 *	@param		array 		&$context
		 *
		 *	@return 	array|null								Null where it is no more than a state of nothing to say: the type or the database cannot be read, the account is not the client's, or load() answered nothing
		 */
		private static function read( array &$context ): ?array {

			$read = $context['packages'][self::KEY] ?? null;

			return is_array( $read ) === true && ( $read['state'] ?? '' ) === 'ok' ? $read : null;
		}
	}
}

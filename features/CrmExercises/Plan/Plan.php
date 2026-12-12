<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	use Nino\Modules\Crm\Db;

	/**
	 *	Plan		The plan of a client as the owner reads it: the answer of crm-exercises/plan and of every action that writes the plan, the same form each time, and the rules a plan has (what a text, a day, a rhythm may be, how many assignments a client has). What changes a
	 *						plan is Items; the actions are PlanApi.
	 *
	 *						THE ANSWER (status 200; the 409 crm_exercises_changed carries the same keys beside its error and code):
	 *						- client		the id of the client, a whole number
	 *						- today		the day of the server, Y-m-d: the zone and the clock are those the portal answers with (CrmPortal\Greeting::zone() and clock(), which a test sets) - the browser's day is never asked
	 *						- plan			view (list or calendar), text (the text of the page for the client; '' for none) and changed (the state of the whole plan: the window sends it back as `was` with each write; '' while the client has no row of a plan,
	 *												and then `was` '' is the state of a plan that was never written). A state is one moment of the server (the first twenty characters, Y-m-dTH:i:sZ) and twelve letters or digits of its own, since two writes in one second are two states
	 *						- items		the assignments in their order, each id (a whole number), exercise (the short name, always text: '00002' and '2' are two exercises), title (the title of the exercise; '' where it is gone), missing (true where the type is whole
	 *												and has no such exercise - the assignment is shown as "exercise missing" and can be changed and taken out), hidden (the exercise is hidden: it is not offered, and this assignment keeps it), text, day (Y-m-d or ''),
	 *												rhythm (once, daily, weekly), times (0 is without end), mode (check or permanent), ticks (how many ticks the accounts of the client have given the assignment, on any day: removing it takes them with it, which the window asks about
	 *												where the number is above 0) and stand
	 *						- stand		null for an assignment whose mode is permanent: it has no stand. Else a list with one entry for each of the accounts, in the order of accounts: member (the id of the account), whole (whether the account has ticked the assignment as a whole,
	 *												the tick of the list view and of an assignment with no day), whole_at (the moment of that tick, Y-m-dTH:i:sZ, '' for none) and, for an assignment with a day, done (the occurrences up to today and today
	 *												included that the account has ticked) and due (the occurrences up to today: worked out by Schedule, never counted), last_day (the latest day among those done) and last_at (the latest moment a tick of them was made) - ''
	 *												for none. done and due are 0 for an assignment with no day. Only the ticks of a day that is an occurrence count: the rhythm of an assignment can be changed, and the ticks it had before stay where they are and are not read
	 *						- accounts	the accounts of the client as the portal gives them to the owner (CrmPortal\Accounts::accountsDetailed()): id, name, email and state (gone, off, invited, signed, members-off); [] where the client has none and where the portal is not on - then no tick is read or counted either.
	 *												Only the ticks of an account the portal holds for the client at the time of the answer are read (the join on client_accounts): one that left the client or belongs to another leaves its ticks behind and they are neither shown nor counted. ticks counts every tick read this way; the stand is given only for the accounts in accounts, so an account the portal still holds for the client and does not list (moved to another group in Members) counts in ticks and has no stand
	 *
	 *						A WINDOW THAT WRITES sends `was`, the changed it read. The state is read first in the plan (a write that comes between it and the rest makes the next save a 409, never a silent overwrite).
	 *
	 *	@package						Dape/Nino
	 */
	class Plan {

		/**	The most assignments a client has	*/
		public const int ITEMS = 200;

		/**	The most characters of the text of a plan and of an assignment	*/
		public const int PLAN_TEXT = 2000;
		public const int ITEM_TEXT = 1000;

		/**	The views of a plan, and the modes of an assignment	*/
		public const array VIEWS = [ 'list', 'calendar' ];
		public const array MODES = [ 'check', 'permanent' ];

		/**	A text of the owner has no control character but the line break, no separator of lines or paragraphs and none of the marks that turn a text around	*/
		private const string CONTROL = '/[\x{0}-\x{9}\x{B}-\x{1F}\x{7F}-\x{9F}\x{2028}\x{2029}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}\x{2066}-\x{2069}\x{FEFF}]/u';

		/**
		 *	The day of the server: the portal's zone and clock
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										Y-m-d
		 */
		public static function today( array &$appData ): string {

			$portal = \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === true;
			$clock = $portal === true ? \Nino\Modules\CrmPortal\Greeting::clock( $appData ) : time();
			$zone = $portal === true ? \Nino\Modules\CrmPortal\Greeting::zone( $appData ) : new \DateTimeZone( date_default_timezone_get() );

			return ( new \DateTimeImmutable( '@'. $clock ) )->setTimezone( $zone )->format( 'Y-m-d' );
		}

		/**
		 *	A new state of a plan: the moment and twelve hexadecimal digits of chance, so that two writes of one second are two states and none repeats an earlier one
		 *
		 *	@return 	string
		 */
		public static function state(): string {

			return gmdate( 'Y-m-d\TH:i:s\Z' ). bin2hex( random_bytes( 6 ) );
		}

		/**
		 *	A text of the owner as it is kept: line breaks are \n, the blanks around it are taken off. Refused where it is no text, no UTF-8, has a control character beside the line break, or is longer than $most characters
		 *
		 *	@param		mixed			$value
		 *	@param		int				$most
		 *
		 *	@return 	array											text and problem - '' for none, text (not a text of that kind) or long
		 */
		public static function text( mixed $value, int $most ): array {

			if( is_string( $value ) === false || preg_match( '//u', $value ) !== 1 )
				return [ 'text' => '', 'problem' => 'text' ];

			$text = trim( str_replace( [ "\r\n", "\r" ], "\n", $value ) );

			if( preg_match( self::CONTROL, $text ) === 1 )
				return [ 'text' => '', 'problem' => 'text' ];

			return [ 'text' => $text, 'problem' => mb_strlen( $text, 'UTF-8' ) > $most ? 'long' : '' ];
		}

		/**
		 *	The row of the plan of a client
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$client
		 *
		 *	@return 	array|null								view, text and changed; null for a client who has none
		 */
		public static function row( array &$appData, int $client ): ?array {

			return Db::row( $appData, 'SELECT view, text, changed FROM exercise_plans WHERE client_id = :client', [ 'client' => $client ] );
		}

		/**
		 *	The assignments of a client in their order
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$client
		 *
		 *	@return 	array											Rows of id, exercise (text), position, text, day, rhythm, times, mode
		 */
		public static function items( array &$appData, int $client ): array {

			return array_map( static fn( array $row ): array => [ 'id' => (int) $row['id'], 'exercise' => (string) $row['exercise'], 'position' => (int) $row['position'], 'text' => (string) $row['text'], 'day' => (string) $row['day'],
				'rhythm' => (string) $row['rhythm'], 'times' => (int) $row['times'], 'mode' => (string) $row['mode'] ],
				Db::rows( $appData, 'SELECT id, exercise, position, text, day, rhythm, times, mode FROM exercise_items WHERE client_id = :client ORDER BY position, id', [ 'client' => $client ] ) );
		}

		/**
		 *	The answer about the plan of a client, in the form the class describes. Every read is one question for the whole plan (the assignments, the ticks, the accounts), however long the plan is
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$client
		 *
		 *	@return 	array|null								Null where the exercises cannot be read - nothing is known of them, and the caller says so
		 */
		public static function answer( array &$appData, int $client ): ?array {

			// The state first: whatever a writer commits after it is newer than the state this answer carries
			$plan = self::row( $appData, $client );
			$exercises = Library::exercises( $appData );

			if( $exercises === null )
				return null;

			$titles = [];

			foreach( $exercises as $exercise )
				$titles['x'. $exercise['id']] = $exercise;

			$today = self::today( $appData );
			$accounts = self::accounts( $appData, $client );
			$read = \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === true ? self::read( $appData, $client ) : [];
			$items = [];

			foreach( self::items( $appData, $client ) as $item ) {

				$exercise = $titles['x'. $item['exercise']] ?? null;

				$items[] = [
					'id'				=> $item['id'],
					'exercise'	=> $item['exercise'],
					'title'			=> $exercise['title'] ?? '',
					'missing'		=> $exercise === null,
					'hidden'		=> $exercise !== null && $exercise['hidden'] === true,
					'text'			=> $item['text'],
					'day'				=> $item['day'],
					'rhythm'		=> $item['rhythm'],
					'times'			=> $item['times'],
					'mode'			=> $item['mode'],
					'ticks'			=> array_sum( array_map( 'count', $read[$item['id']] ?? [] ) ),
					'stand'			=> $item['mode'] === 'permanent' ? null : array_map( static fn( array $account ): array => self::stand( $item, (string) $account['id'], $read[$item['id']][(string) $account['id']] ?? [], $today ), $accounts ),
				];
			}

			return [
				'client'		=> $client,
				'today'			=> $today,
				'plan'			=> [ 'view' => (string) ( $plan['view'] ?? 'list' ), 'text' => (string) ( $plan['text'] ?? '' ), 'changed' => (string) ( $plan['changed'] ?? '' ) ],
				'items'			=> $items,
				'accounts'	=> array_map( static fn( array $account ): array => [ 'id' => (string) $account['id'], 'name' => (string) ( $account['name'] ?? '' ), 'email' => (string) ( $account['email'] ?? '' ), 'state' => (string) $account['state'] ], $accounts ),
			];
		}

		/**
		 *	The accounts the portal holds for a client at the time of the answer, as it lists them to the owner; none where the portal is not on
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$client
		 *
		 *	@return 	array
		 */
		private static function accounts( array &$appData, int $client ): array {

			return \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === true ? \Nino\Modules\CrmPortal\Accounts::accountsDetailed( $appData, $client ) : [];
		}

		/**
		 *	The ticks of the accounts the portal holds for the client, in one question: the join on the accounts of the portal keeps out the ticks of an account that left the client or belongs to another, whatever the row of the tick says
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$client
		 *
		 *	@return 	array											item id => member id => list of [ day, at ]
		 */
		private static function read( array &$appData, int $client ): array {

			$read = [];

			foreach( Db::rows( $appData, 'SELECT d.item, d.member_id, d.day, d.at FROM exercise_done d JOIN exercise_items i ON i.id = d.item JOIN client_accounts a ON a.member_id = d.member_id AND a.client_id = i.client_id WHERE i.client_id = :client ORDER BY d.item, d.member_id, d.day', [ 'client' => $client ] ) as $row )
				$read[(int) $row['item']][(string) $row['member_id']][] = [ (string) $row['day'], (string) $row['at'] ];

			return $read;
		}

		/**
		 *	The stand of one account at one assignment
		 *
		 *	@param		array 		$item
		 *	@param		string		$member
		 *	@param		array 		$ticks				The ticks of the account at the assignment: [ day, at ]
		 *	@param		string		$today
		 *
		 *	@return 	array											member, whole, whole_at, done, due, last_day, last_at
		 */
		private static function stand( array $item, string $member, array $ticks, string $today ): array {

			$stand = [ 'member' => $member, 'whole' => false, 'whole_at' => '', 'done' => 0, 'due' => $item['day'] === '' ? 0 : Schedule::count( $item, $today ), 'last_day' => '', 'last_at' => '' ];

			foreach( $ticks as [ $day, $at ] ) {

				if( $day === '' ) {
					$stand['whole'] = true;
					$stand['whole_at'] = $at;

					continue;
				}

				// A tick of a day that is no occurrence of the assignment as it is saved, or one that is still to come, is left where it is: it is not a state
				if( $item['day'] === '' || $day > $today || Schedule::occurs( $item, $day ) === false )
					continue;

				$stand['done']++;
				$stand['last_day'] = max( $stand['last_day'], $day );
				$stand['last_at'] = max( $stand['last_at'], $at );
			}

			return $stand;
		}
	}
}

<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Format;
	use Nino\Modules\CrmPortal\Chrome;
	use Nino\Modules\CrmPortal\View;

	/**
	 *	Calendar		The calendar view of the page of the exercises, for a client whose plan has the view calendar: an overview of days at the top - a week, a month or a list of the days of a month - and below it every exercise of the chosen day, each drawn by Card as the list
	 *							view draws it. Which view a client sees is the owner's choice (the view of the plan); the address chooses only what the view shows: /portal/exercises?show=week|month|list&from=Y-m-d&day=Y-m-d.
	 *
	 *							THE ADDRESS. A show that is none is week; a from or a day that is not a day of a plan (Schedule::valid(): a real date, read back to the same text, 2000-01-01 to 2100-12-31) is today - the day of the server in its zone, by the clock of the portal
	 *							(Plan::today(), CrmPortal\Greeting::zone() and clock(): never time(), never the zone of the machine). The week is the seven days from "from"; the month is the calendar month of "from", drawn as a grid of whole weeks Monday to Sunday (four to six
	 *							rows) whose days of the months next to it are dimmed and can be chosen too; the list is the days of that calendar month, one line each, and only those that have an exercise. Back and Forward move "from" by seven days or to the first of the month before
	 *							or after, and the chosen day with it, so that the day below is a day the overview shows; Today sets both to today. The three links of the switch keep "from" and the day. A day that lies outside the days of a plan is no link and has no count.
	 *
	 *							WHAT A DAY SAYS: its weekday and date (the words of the package in both languages and Crm\Format::day(): no setlocale, no strftime, no Intl - the musl of the target has no locales), the number of exercises due on it and, where every one of them that is
	 *							ticked off is done, a sign: an icon with the words "all done" for a screen reader. A day with only permanent assignments has a count and no sign. The day that is chosen has aria-current, and so has the switch that is on; today is marked with a word, and
	 *							in the grid with a filled number: no mark is the colour alone.
	 *
	 *							WHAT IS DUE ON A DAY (Schedule alone; there is no second rule): an assignment with no day is due on every day, and its mark is the '' mark of the assignment as a whole (one tick, done on every day); one with a day is due on the days Schedule::occurs() names, and
	 *							its mark is the mark of that day. A permanent assignment counts as an exercise and is never open: it has no mark. The mark of yesterday does not make today done, a mark of a '' for an assignment with a day belongs to the list view and is not read here - the
	 *							views read and write different marks, so that turning a plan from one to the other loses none (Done).
	 *
	 *							WHAT THE PAGE READS, ONCE (read()): the type, the plan, the assignments - as the list view reads them - and the marks of the account that is signed in for every day the page shows, with the day that is chosen, in ONE question (marks()); the media of the exercises
	 *							of the chosen day, in one more. Nothing is read for each day or each assignment: a plan of two hundred assignments, each daily and without end, asks what a plan of two asks. The counts of the days are worked out from the assignments (Schedule::between(), at most
	 *							a month of days for each), never counted in the database and never stored.
	 *
	 *	@package						Dape/Nino
	 */
	class Calendar {

		/**	The views of the overview, the names of the query that choose what it shows, and the field of a post that carries the day of the page back	*/
		public const array SHOWS = [ 'week', 'month', 'list' ];
		public const string SHOW = 'show';
		public const string FROM = 'from';
		public const string DAY = 'day';
		public const string AT = 'at';

		/**	The place of the exercises of the chosen day on the page: a link of the overview ends there	*/
		public const string ANCHOR = 'exercises-day';

		/**	The words of a part of a date a day has: its weekday and its month	*/
		private const string NAMES = 'portal/';

		/**
		 *	The days a view shows, from what the address said. Pure: the day of the server is an argument
		 *
		 *	@param		string		$show					What the address said
		 *	@param		string		$from					What the address said
		 *	@param		string		$day					What the address said
		 *	@param		string		$today				Y-m-d
		 *
		 *	@return 	array											show, from, day, today, days (the days of the overview, Y-m-d, in order), month (Y-m of the month a month or a list shows, '' for a week), before and after (the "from" the back and the forward link lead to, '' where it is no day of a plan)
		 */
		public static function frame( string $show, string $from, string $day, string $today ): array {

			$show = in_array( $show, self::SHOWS, true ) === true ? $show : 'week';
			$fallback = max( Schedule::FIRST, min( Schedule::LAST, $today ) );
			$from = Schedule::valid( $from ) === true ? $from : $fallback;
			$day = Schedule::valid( $day ) === true ? $day : $fallback;
			$first = Schedule::day( $from );
			$last = $first->modify( '+6 days' );
			$before = $first->modify( '-7 days' );
			$after = $first->modify( '+7 days' );
			$month = '';

			if( $show !== 'week' ) {

				$begin = $first->modify( 'first day of this month' );
				$end = $first->modify( 'last day of this month' );
				$month = $begin->format( 'Y-m' );
				$before = $begin->modify( '-1 month' );
				$after = $begin->modify( '+1 month' );
				$first = $begin;
				$last = $end;

				// The grid is whole weeks: from the Monday on or before the first of the month to the Sunday on or after its last day
				if( $show === 'month' ) {
					$first = $begin->modify( '-'. ( (int) $begin->format( 'N' ) - 1 ). ' days' );
					$last = $end->modify( '+'. ( 7 - (int) $end->format( 'N' ) ). ' days' );
				}
			}

			$days = [];

			for( $at = $first; $at <= $last; $at = $at->modify( '+1 day' ) )
				$days[] = $at->format( 'Y-m-d' );

			return [
				'show'		=> $show,
				'from'		=> $from,
				'day'			=> $day,
				'today'		=> $today,
				'days'		=> $days,
				'month'		=> $month,
				'before'	=> Schedule::valid( $before->format( 'Y-m-d' ) ) === true ? $before->format( 'Y-m-d' ) : '',
				'after'		=> Schedule::valid( $after->format( 'Y-m-d' ) ) === true ? $after->format( 'Y-m-d' ) : '',
			];
		}

		/**
		 *	What the page reads of the plan of a client for the calendar view: the assignments whose exercise there is, the frame of the address, the counts of its days, and the exercises of the chosen day with their marks and media
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$read					What Portal::read() has so far: state, view, text, field, by and files
		 *	@param		array 		$assignments	The assignments of the plan as Plan::items() has them
		 *	@param		int				$client
		 *	@param		string		$member				The id of the account that is signed in
		 *	@param		array 		$at						show, from and day, as the request said them
		 *
		 *	@return 	array											$read with items (the assignments whose exercise there is, each with its title), frame, cells (day => count, check, done) and, where there are items, on (the assignments due on the chosen day in the order of the plan, each with done and the day of its mark, '' for the mark of the assignment as a whole) and galleries (the media of their exercises by short name)
		 *
		 *	@throws		\PDOException							The database is held or cannot be read
		 */
		public static function read( array &$appData, array $read, array $assignments, int $client, string $member, array $at ): array {

			$items = [];

			foreach( $assignments as $item ) {

				$exercise = $read['by']['x'. $item['exercise']] ?? null;

				// An assignment whose exercise is gone is no line of the page
				if( $exercise !== null )
					$items[] = $item + [ 'title' => $exercise['title'] ];
			}

			$read['items'] = $items;
			$read['frame'] = self::frame( (string) ( $at[self::SHOW] ?? '' ), (string) ( $at[self::FROM] ?? '' ), (string) ( $at[self::DAY] ?? '' ), Plan::today( $appData ) );
			$read['cells'] = [];
			$read['on'] = [];
			$read['galleries'] = [];

			if( $items === [] )
				return $read;

			// The days of a plan among the days of the overview: a week of the last days or a grid that starts before the first is cut to them
			$usable = array_values( array_filter( $read['frame']['days'], [ Schedule::class, 'valid' ] ) );
			$marks = self::marks( $appData, $client, $member, $usable[0], $usable[count( $usable ) - 1], $read['frame']['day'] );

			foreach( $usable as $day )
				$read['cells'][$day] = [ 'count' => 0, 'check' => 0, 'done' => 0 ];

			foreach( $items as $item ) {

				$check = $item['mode'] === 'check';

				// An assignment with no day is due on every day, and is done on all of them or none; one with a day on the days it occurs
				$due = $item['day'] === '' ? $usable : (array) Schedule::between( $item, $usable[0], $usable[count( $usable ) - 1] );

				foreach( $due as $day ) {
					$read['cells'][$day]['count']++;
					$read['cells'][$day]['check'] += $check === true ? 1 : 0;
					$read['cells'][$day]['done'] += $check === true && isset( $marks[$item['id']][$item['day'] === '' ? '' : $day] ) ? 1 : 0;
				}
			}

			$read['on'] = self::due( $items, $read['frame']['day'], $marks );

			if( $read['on'] !== [] )
				$read['galleries'] = Portal::media( $appData, array_values( array_unique( array_column( $read['on'], 'exercise' ) ) ), $read['files'] );

			return $read;
		}

		/**
		 *	The assignments that are due on a day, in the order of the plan, each with its state on that day: the one rule of the page of the calendar and of the start page of the portal, which shows the exercises of today
		 *
		 *	@param		array 		$items				The assignments whose exercise there is, as Plan::items() has them
		 *	@param		string		$day					Y-m-d
		 *	@param		array 		$marks				As marks() has them
		 *
		 *	@return 	array											The assignments due on the day, each with done (a permanent one is never done) and mark (the day of its mark, '' for the mark of the assignment as a whole)
		 */
		public static function due( array $items, string $day, array $marks ): array {

			$due = [];

			foreach( $items as $item ) {

				if( $item['day'] !== '' && Schedule::occurs( $item, $day ) === false )
					continue;

				$mark = $item['day'] === '' ? '' : $day;
				$due[] = $item + [ 'done' => $item['mode'] === 'check' && isset( $marks[$item['id']][$mark] ), 'mark' => $mark ];
			}

			return $due;
		}

		/**
		 *	The marks the account has given the assignments of a client, for the days a page shows and the day that is chosen, and the marks of assignments as a whole, in one question: the join on the accounts the portal holds for the client keeps out the marks of an account that
		 *	left the client or belongs to another, whatever the row says, and the question is for the account that is signed in and for no other
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$client
		 *	@param		string		$member
		 *	@param		string		$from					The first day of a plan the page shows
		 *	@param		string		$to						The last
		 *	@param		string		$chosen				The chosen day
		 *
		 *	@return 	array											The days of the marks by the id of the assignment: item => day => true, the day '' for the mark of the assignment as a whole
		 *
		 *	@throws		\PDOException
		 */
		public static function marks( array &$appData, int $client, string $member, string $from, string $to, string $chosen ): array {

			$marks = [];

			foreach( Db::rows( $appData, 'SELECT d.item, d.day FROM exercise_done d JOIN exercise_items i ON i.id = d.item JOIN client_accounts a ON a.member_id = d.member_id AND a.client_id = i.client_id WHERE i.client_id = :client AND d.member_id = :member AND ( d.day = \'\' OR d.day = :chosen OR d.day BETWEEN :from AND :to )', [ 'client' => $client, 'member' => $member, 'chosen' => $chosen, 'from' => $from, 'to' => $to ] ) as $row )
				$marks[(int) $row['item']][(string) $row['day']] = true;

			return $marks;
		}

		/**
		 *	The address of the page for a view of the calendar
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$show
		 *	@param		string		$from
		 *	@param		string		$day
		 *	@param		string		$place				The place on the page, with its #
		 *
		 *	@return 	string										Not escaped
		 */
		private static function address( array &$appData, string $show, string $from, string $day, string $place = '' ): string {

			return View::address( $appData, Portal::URI, '?'. self::SHOW. '='. $show. '&'. self::FROM. '='. $from. '&'. self::DAY. '='. $day. $place );
		}

		/**
		 *	The page of a client whose plan is a calendar: the overview with its bar, and the exercises of the chosen day
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$read					As read() has it
		 *	@param		string		$lead					The text of the owner for the page, drawn; '' for none
		 *	@param		string		$classes			As Feature::classes() has them
		 *	@param		string		$state				The state a post left, one of Done::STATES, or ''
		 *
		 *	@return 	string
		 */
		public static function page( array &$appData, array $read, string $lead, string $classes, string $state ): string {

			$frame = $read['frame'];
			$locale = \Nino\Locales::getCurrentLocale( $appData );
			$noted = Chrome::query( $appData, 'item' );
			$cards = '';

			foreach( $read['on'] as $item )
				$cards .= Card::draw( $appData, [
					'item'			=> $item,
					'exercise'	=> $read['by']['x'. $item['exercise']],
					'field'			=> $read['field'],
					'media'			=> $read['galleries'][$item['exercise']] ?? [],
					'done'			=> $item['done'],
					'state'			=> $state !== '' && preg_match( Portal::ITEM, $noted ) === 1 && (int) $noted === $item['id'] ? $state : '',
					'files'			=> $read['files'],
					'level'			=> 3,
					'mark'			=> $item['mark'],
					'back'			=> [ self::SHOW => $frame['show'], self::FROM => $frame['from'], self::AT => $frame['day'] ],
				] );

			$overview = match( $frame['show'] ) {
				'month'	=> self::month( $appData, $read, $locale ),
				'list'	=> self::days( $appData, $read, $locale ),
				default	=> self::week( $appData, $read, $locale ),
			};

			return View::draw( $appData, 'calendar', [
				'[[classes]]'		=> $classes,
				'[[text]]'			=> $lead,
				'[[live]]'			=> View::draw( $appData, 'live', [], [], Portal::DIRECTORY ),
				'[[bar]]'				=> self::bar( $appData, $frame, $locale ),
				'[[overview]]'	=> $overview,
				'[[anchor]]'		=> View::esc( self::ANCHOR ),
				'[[heading]]'		=> View::esc( self::weekday( $appData, $frame['day'], false ). ', '. Format::day( $frame['day'], $locale ) ),
				'[[today]]'			=> $frame['day'] === $frame['today'] ? View::draw( $appData, 'today', [], [], Portal::DIRECTORY ) : '',
				'[[cards]]'			=> $cards === '' ? Chrome::emptyState( $appData, 'calendar', View::text( $appData, Portal::WORDS. 'portal/day-empty' ), 'crm-ex__empty' ) : $cards,
			], [], Portal::DIRECTORY );
		}

		/**
		 *	The bar over the overview: back, today and forward, the name of what is shown, and the three links that switch the view
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$frame
		 *	@param		string		$locale
		 *
		 *	@return 	string
		 */
		private static function bar( array &$appData, array $frame, string $locale ): string {

			$show = $frame['show'];
			$unit = $show === 'week' ? 'week' : 'month';
			$buttons = '';

			foreach( [ [ 'before', 'chevron-left', 'previous' ], [ 'today', 'calendar', 'today' ], [ 'after', 'chevron-right', 'next' ] ] as [ $which, $icon, $word ] ) {

				$target = $which === 'today' ? $frame['today'] : $frame[$which];

				// The first and the last days of a plan have no day before and after them
				if( $target === '' || Schedule::valid( $target ) === false )
					continue;

				$buttons .= View::draw( $appData, 'calendar-button', [
					'[[href]]'	=> View::esc( self::address( $appData, $show, $target, $target ) ),
					'[[icon]]'	=> View::icon( $appData, $icon ),
					'[[label]]'	=> View::text( $appData, Portal::WORDS. 'portal/'. $word ),
					'[[hint]]'	=> $which === 'today' ? '' : View::draw( $appData, 'calendar-hint', [ '[[hint]]' => View::text( $appData, Portal::WORDS. 'portal/'. $word. '-'. $unit ) ], [], Portal::DIRECTORY ),
				], [], Portal::DIRECTORY );
			}

			$switch = '';

			foreach( self::SHOWS as $one )
				$switch .= View::draw( $appData, 'calendar-switch', [
					'[[href]]'		=> View::esc( self::address( $appData, $one, $frame['from'], $frame['day'] ) ),
					'[[state]]'		=> $one === $show ? ' crm-ex__switch-item--current' : '',
					'[[current]]'	=> $one === $show ? ' aria-current="true"' : '',
					'[[label]]'		=> View::text( $appData, Portal::WORDS. 'portal/show-'. $one ),
				], [], Portal::DIRECTORY );

			return View::draw( $appData, 'calendar-bar', [
				'[[buttons]]'	=> $buttons,
				'[[title]]'		=> View::esc( self::title( $appData, $frame, $locale ) ),
				'[[switch]]'	=> $switch,
			], [], Portal::DIRECTORY );
		}

		/**
		 *	What the overview shows, in words: the days of a week, or the month and its year
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$frame
		 *	@param		string		$locale
		 *
		 *	@return 	string										Not escaped
		 */
		private static function title( array &$appData, array $frame, string $locale ): string {

			if( $frame['month'] === '' )
				return Format::day( $frame['days'][0], $locale ). ' – '. Format::day( $frame['days'][count( $frame['days'] ) - 1], $locale );

			return View::plain( $appData, Portal::WORDS. self::NAMES. 'month-'. (int) substr( $frame['month'], 5, 2 ) ). ' '. substr( $frame['month'], 0, 4 );
		}

		/**
		 *	The name of the weekday of a day: a word of the package, written in full or short
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$day					Y-m-d
		 *	@param		bool			$short
		 *
		 *	@return 	string										Not escaped
		 */
		private static function weekday( array &$appData, string $day, bool $short ): string {

			return View::plain( $appData, Portal::WORDS. self::NAMES. 'weekday-'. ( $short === true ? 'short-' : '' ). Schedule::day( $day )?->format( 'N' ) );
		}

		/**
		 *	The link of one day of the overview
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$read
		 *	@param		string		$day					Y-m-d
		 *	@param		string		$locale
		 *
		 *	@return 	string										A day of no plan is drawn without a link and without a count
		 */
		private static function day( array &$appData, array $read, string $day, string $locale ): string {

			$frame = $read['frame'];
			$cell = $read['cells'][$day] ?? null;
			$count = $cell === null ? 0 : $cell['count'];
			$done = $cell !== null && $cell['check'] > 0 && $cell['done'] === $cell['check'];
			$today = $day === $frame['today'];
			$weekday = self::weekday( $appData, $day, false );
			$said = [ $weekday. ', '. Format::day( $day, $locale ) ];

			if( $cell !== null )
				$said[] = View::plain( $appData, Portal::WORDS. 'portal/'. ( $count === 1 ? 'count-one' : 'count-many' ), [ '{count}' => (string) $count ] );

			// What a screen reader is told of a day with an assignment to tick off: with the sentence that all is done, and without it - the script of the page puts the one or the other as a mark is given and taken back
			$after = [];

			if( $today === true )
				$after[] = View::plain( $appData, Portal::WORDS. 'portal/today' );

			$open = implode( ', ', array_merge( $said, $after ) );
			$all = implode( ', ', array_merge( $said, [ View::plain( $appData, Portal::WORDS. 'portal/all-done' ) ], $after ) );
			$check = $cell !== null && $cell['check'] > 0;

			return View::draw( $appData, $cell === null ? 'day-none' : 'day', [
				'[[href]]'			=> View::esc( self::address( $appData, $frame['show'], $frame['from'], $day, '#'. self::ANCHOR ) ),
				'[[current]]'		=> $day === $frame['day'] ? ' aria-current="date"' : '',
				'[[cell]]'			=> $cell === null ? '' : ' data-ex-day="'. View::esc( $day ). '" data-ex-check="'. $cell['check']. '" data-ex-done="'. $cell['done']. '"',
				'[[said-data]]'	=> $check === true ? ' data-ex-said="'. View::esc( $open ). '" data-ex-said-all="'. View::esc( $all ). '"' : '',
				'[[said]]'			=> View::esc( $done === true ? $all : $open ),
				'[[weekday]]'		=> View::esc( self::weekday( $appData, $day, true ) ),
				'[[number]]'		=> View::esc( (string) (int) substr( $day, 8, 2 ) ),
				'[[date]]'			=> View::esc( Format::day( $day, $locale ) ),
				'[[count]]'			=> View::esc( (string) $count ),
				'[[unit]]'			=> View::text( $appData, Portal::WORDS. 'portal/'. ( $count === 1 ? 'unit-one' : 'unit-many' ) ),
				'[[done]]'			=> $check === true ? View::draw( $appData, 'day-done', [ '[[hidden]]' => $done === true ? '' : ' hidden' ], [], Portal::DIRECTORY ) : '',
				'[[today]]'			=> $today === true ? View::draw( $appData, 'day-today', [], [], Portal::DIRECTORY ) : '',
			], [], Portal::DIRECTORY );
		}

		/**
		 *	The state classes of a day in a list or a grid: the chosen one, today, one with exercises and one that is no day of the plan
		 *
		 *	@param		array 		$read
		 *	@param		string		$day
		 *
		 *	@return 	string										With a leading blank
		 */
		private static function state( array $read, string $day ): string {

			$cell = $read['cells'][$day] ?? null;

			return ( $day === $read['frame']['day'] ? ' crm-ex__day--current' : '' ). ( $day === $read['frame']['today'] ? ' crm-ex__day--today' : '' ). ( $cell === null ? ' crm-ex__day--none' : '' ). ( $cell !== null && $cell['count'] > 0 ? ' crm-ex__day--busy' : '' );
		}

		/**
		 *	The overview of a week: seven days
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$read
		 *	@param		string		$locale
		 *
		 *	@return 	string
		 */
		private static function week( array &$appData, array $read, string $locale ): string {

			$days = '';

			foreach( $read['frame']['days'] as $day )
				$days .= View::draw( $appData, 'calendar-item', [ '[[state]]' => self::state( $read, $day ), '[[day]]' => self::day( $appData, $read, $day, $locale ) ], [], Portal::DIRECTORY );

			return View::draw( $appData, 'calendar-week', [ '[[days]]' => $days ], [], Portal::DIRECTORY );
		}

		/**
		 *	The overview of a list: the days of the month that have an exercise, one line each
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$read
		 *	@param		string		$locale
		 *
		 *	@return 	string
		 */
		private static function days( array &$appData, array $read, string $locale ): string {

			$days = '';

			foreach( $read['frame']['days'] as $day )
				if( ( $read['cells'][$day]['count'] ?? 0 ) > 0 )
					$days .= View::draw( $appData, 'calendar-item', [ '[[state]]' => self::state( $read, $day ), '[[day]]' => self::day( $appData, $read, $day, $locale ) ], [], Portal::DIRECTORY );

			if( $days === '' )
				return Chrome::emptyState( $appData, 'calendar', View::text( $appData, Portal::WORDS. 'portal/list-empty' ), 'crm-ex__empty' );

			return View::draw( $appData, 'calendar-days', [ '[[days]]' => $days ], [], Portal::DIRECTORY );
		}

		/**
		 *	The overview of a month: the grid of whole weeks, Monday to Sunday, as a table with the weekdays for its head
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$read
		 *	@param		string		$locale
		 *
		 *	@return 	string
		 */
		private static function month( array &$appData, array $read, string $locale ): string {

			$head = '';

			for( $weekday = 1; $weekday <= 7; $weekday++ )
				$head .= View::draw( $appData, 'calendar-head', [ '[[full]]' => View::text( $appData, Portal::WORDS. 'portal/weekday-'. $weekday ), '[[short]]' => View::text( $appData, Portal::WORDS. 'portal/weekday-short-'. $weekday ) ], [], Portal::DIRECTORY );

			$rows = '';

			foreach( array_chunk( $read['frame']['days'], 7 ) as $week ) {

				$cells = '';

				foreach( $week as $day )
					$cells .= View::draw( $appData, 'calendar-cell', [
						'[[state]]'	=> self::state( $read, $day ). ( str_starts_with( $day, $read['frame']['month'] ) === true ? '' : ' crm-ex__day--outside' ),
						'[[day]]'		=> self::day( $appData, $read, $day, $locale ),
					], [], Portal::DIRECTORY );

				$rows .= View::draw( $appData, 'calendar-row', [ '[[cells]]' => $cells ], [], Portal::DIRECTORY );
			}

			return View::draw( $appData, 'calendar-month', [ '[[caption]]' => View::esc( self::title( $appData, $read['frame'], $locale ) ), '[[head]]' => $head, '[[rows]]' => $rows ], [], Portal::DIRECTORY );
		}
	}
}

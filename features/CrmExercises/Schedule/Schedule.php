<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	/**
	 *	Schedule		When an assignment of the plan of a client is due: the one rule that the ticks, the stand and the calendar hang on. Pure functions of an assignment (day, rhythm and times) and of days - no database, no clock, no $appData: "today" is
	 *							an argument, and the server that asks gives it (Plan::today()).
	 *
	 *							THE OCCURRENCES. An assignment with no day has none: it stands on every day of a calendar and is ticked as a whole. One with a day and the rhythm once is due on that day only. One with a day and daily or weekly is due on the day
	 *							and then every day or every seventh day after it - times of them, or without end where times is 0 (times counts only for daily and weekly). A day before the first occurrence is no occurrence. Nothing is stored of them:
	 *							an assignment without end costs the same as one with five occurrences.
	 *
	 *							DAYS ARE CALENDAR DAYS. A day is Y-m-d and is read in UTC as a calendar date (DateTimeImmutable, format !Y-m-d), and the distance of two days is diff()->days of two such dates: there is no local time and no division of seconds in it,
	 *							so the day a clock is put forward or back moves no occurrence (a weekly assignment stays on its weekday through the end of March and of October). The format is strict: four digit year, two digit month and day, a date that exists,
	 *							read back to the very text (2025-02-29 and 2025-2-1 are no days), from FIRST to LAST (2000-01-01 to 2100-12-31): the limits keep every sum below small and a day that was typed with a wrong year out of the plan.
	 *
	 *							BETWEEN is limited to SPAN days, from the first day to the last inclusive: the widest page of a calendar is the grid of one month (six weeks, 42 days), a year is generous for it, and an assignment that repeats daily answers at most one
	 *							day each, so a call is at most SPAN entries however far in the future the assignment began. A range that is longer, reversed or has a day that is none is null - never "no occurrences", which is an answer of its own.
	 *
	 *	@package						Dape/Nino
	 */
	class Schedule {

		/**	The first and the last day of a plan	*/
		public const string FIRST = '2000-01-01';
		public const string LAST = '2100-12-31';

		/**	The most days a range of between() covers	*/
		public const int SPAN = 366;

		/**	The most times an assignment repeats (0 is without end)	*/
		public const int TIMES = 999;

		/**	The rhythms, with the days between two occurrences of those that repeat	*/
		public const array RHYTHMS = [ 'once' => 0, 'daily' => 1, 'weekly' => 7 ];

		/**
		 *	A day as a date: the text is Y-m-d, the date exists and is read back to the same text, between FIRST and LAST
		 *
		 *	@param		mixed			$day
		 *
		 *	@return 	\DateTimeImmutable|null		Midnight UTC of the day; null for anything that is no day of a plan
		 */
		public static function day( mixed $day ): ?\DateTimeImmutable {

			if( is_string( $day ) === false || preg_match( '/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $day ) !== 1 || $day < self::FIRST || $day > self::LAST )
				return null;

			$made = \DateTimeImmutable::createFromFormat( '!Y-m-d', $day, new \DateTimeZone( 'UTC' ) );

			return $made !== false && $made->format( 'Y-m-d' ) === $day ? $made : null;
		}

		/**
		 *	Whether a text is a day of a plan
		 *
		 *	@param		mixed			$day
		 *
		 *	@return 	bool
		 */
		public static function valid( mixed $day ): bool {

			return self::day( $day ) !== null;
		}

		/**
		 *	Whether an assignment is due on a day
		 *
		 *	@param		array 		$item					day, rhythm and times
		 *	@param		string		$day					Y-m-d
		 *
		 *	@return 	bool											False for a day that is none, for an assignment with no day (no occurrence has a day) and for a day before the first occurrence
		 */
		public static function occurs( array $item, string $day ): bool {

			$at = self::day( $day );
			$distance = $at === null ? null : self::distance( $item, $at );

			if( $distance === null || $distance < 0 )
				return false;

			$step = self::step( $item );

			if( $step === 0 )
				return $distance === 0;

			return $distance % $step === 0 && self::within( $item, intdiv( $distance, $step ) );
		}

		/**
		 *	The days an assignment is due on between two days, both included
		 *
		 *	@param		array 		$item					day, rhythm and times
		 *	@param		string		$from					Y-m-d
		 *	@param		string		$to						Y-m-d, not before $from, and at most SPAN days from it
		 *
		 *	@return 	array|null								The days as Y-m-d, earliest first - [] for an assignment with no day; null for a range that is none (a day that is none, reversed, longer than SPAN)
		 */
		public static function between( array $item, string $from, string $to ): ?array {

			$first = self::day( $from );
			$last = self::day( $to );

			if( $first === null || $last === null || $first > $last || $first->diff( $last )->days >= self::SPAN )
				return null;

			$start = self::day( $item['day'] ?? '' );

			if( $start === null )
				return [];

			$step = self::step( $item );

			// The first and the last occurrence of the assignment, as numbers (0 is its day): the range cut to what the assignment is due in
			$begin = $first <= $start ? 0 : ( $step === 0 ? 1 : intdiv( $start->diff( $first )->days + $step - 1, $step ) );
			$end = $last < $start ? -1 : ( $step === 0 ? 0 : intdiv( $start->diff( $last )->days, $step ) );
			$days = [];

			for( $number = $begin; $number <= $end && self::within( $item, $number ) === true; $number++ )
				$days[] = $start->modify( '+'. ( $number * $step ). ' days' )->format( 'Y-m-d' );

			return $days;
		}

		/**
		 *	How many occurrences an assignment has had up to a day, the day included: the m of "n of m up to today", worked out and never counted
		 *
		 *	@param		array 		$item					day, rhythm and times
		 *	@param		string		$day					Y-m-d
		 *
		 *	@return 	int												0 for a day that is none, for an assignment with no day and for a day before the first occurrence
		 */
		public static function count( array $item, string $day ): int {

			$at = self::day( $day );
			$distance = $at === null ? null : self::distance( $item, $at );

			if( $distance === null || $distance < 0 )
				return 0;

			$step = self::step( $item );

			if( $step === 0 )
				return 1;

			$number = intdiv( $distance, $step ) + 1;
			$times = self::times( $item );

			return $times === 0 ? $number : min( $number, $times );
		}

		/**
		 *	The days from the day of an assignment to a day
		 *
		 *	@param		array 		$item
		 *	@param		\DateTimeImmutable	$at
		 *
		 *	@return 	int|null									Negative for a day before it; null for an assignment with no day
		 */
		private static function distance( array $item, \DateTimeImmutable $at ): ?int {

			$start = self::day( $item['day'] ?? '' );

			if( $start === null )
				return null;

			$days = $start->diff( $at )->days;

			return $at < $start ? -$days : $days;
		}

		/**
		 *	The days between two occurrences: 0 for an assignment that does not repeat (once, and any rhythm that is none)
		 *
		 *	@param		array 		$item
		 *
		 *	@return 	int
		 */
		private static function step( array $item ): int {

			$rhythm = $item['rhythm'] ?? 'once';

			return is_string( $rhythm ) === true ? ( self::RHYTHMS[$rhythm] ?? 0 ) : 0;
		}

		/**
		 *	How many times an assignment repeats: 0 is without end
		 *
		 *	@param		array 		$item
		 *
		 *	@return 	int
		 */
		private static function times( array $item ): int {

			return max( 0, (int) ( $item['times'] ?? 0 ) );
		}

		/**
		 *	Whether the occurrence of a number is one of the assignment (the first is 0)
		 *
		 *	@param		array 		$item
		 *	@param		int				$number
		 *
		 *	@return 	bool
		 */
		private static function within( array $item, int $number ): bool {

			$times = self::times( $item );

			return $times === 0 || $number < $times;
		}
	}
}

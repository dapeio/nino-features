<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Logbook;
	use Nino\Modules\Crm\Wipe;

	/**
	 *	Items		What changes the plan of a client: the text and the view of the page, the assignments that are added, changed, put in another order and taken out, and the lines of a standard plan copied to its end. Each is ONE Db::transaction() (BEGIN IMMEDIATE, the write lock), and in it, in this order:
	 *						the client is still there; no run of the test phase is open (Wipe::unfinished()); the state of the plan is the one the window read (`was`); then what the way asks of the data (the exercises, the assignment, the order, the number of assignments);
	 *						and only then writes - the row of the plan first (made where there is none, its state new), then the assignments, then the positions, then the logbook. Every refusal comes before the first write, so a refused way writes nothing, and what throws takes
	 *						the whole transaction back.
	 *
	 *						THE ORDERS AGAINST THE DELETION OF THE CLIENT (Erasure: its step takes the ticks, the assignments and the plan inside the write transaction of the database, and the client row after them). A write of the plan and the deletion take the same lock, one after the other:
	 *						(1) the write first - the client is there when it asks, the rows are written, the deletion follows and takes them with the client; the plan of the answer is read after the commit, so a deletion that falls between the commit and that read makes the answer 200 with an empty plan (measured with a hold point and a second process: the rows are gone with the client, as they should). (2) The deletion first - the client row is gone when the write asks:
	 *						the answer is 'client' and nothing is written, so that no row stands for a client that is not there. The table restricts the client as a second wall:
	 *						a row for a client that is gone would be refused by the database. The same two orders hold against the test phase (Wipe: its run is a journal row in the settings, which a write asks for under the lock and which makes it write nothing).
	 *
	 *						THE TWO WINDOWS: `was` is the state the window read (Plan::answer(), plan.changed; '' for a client with no plan row). Where it is not the stored state nothing is written and the answer is 'changed': two windows that read the same state have one winner,
	 *						the second sees the plan as the first left it. The state is new for every write that goes through, in the same transaction as the rows it covers, and it is never a time alone (Plan::state()).
	 *
	 *						THE LOGBOOK (the owner's kinds of this package, source crm-exercises): exercise-assigned for each assignment that is added and exercise-removed for one that is taken out, in the transaction of the step, with the id of the assignment as ref, and
	 *						the title of the exercise (Logbook::scrub(), at most Logbook::VALUE characters, set down as the data it is: no bracket and no tag of it is read as anything) and the day of the assignment as data. A change of a text, of the date or of the order, and
	 *						a save of the page text, writes none. An entry that is refused is a warning in the log and does not stop the step (the rule of the logbook).
	 *
	 *						APPLY copies the lines of a standard plan (Template) to the end of the plan, in ONE transaction of the same kind: after the state of the plan the state of the standard plan is asked (`template_was`: the lines the owner saw are the lines that are copied),
	 *						then the data - the standard plan has lines, a start day where a line has a distance, the exercises of the lines (a line whose exercise is gone is skipped and named to the caller, a hidden exercise is copied: the standard plan had it already),
	 *						every day (the start day and the distance, in calendar days: Schedule::day()) a day of the plan, the result at most ITEMS assignments - and only then the rows, the state of the plan and ONE line of the logbook, plan-applied, with the id of the
	 *						standard plan as ref and its title and the number of the assignments made as data. A standard plan whose lines are all skipped writes nothing. What is copied is a copy: the standard plan is not read again, and a later change of it changes no plan.
	 *
	 *						WHAT A WAY ANSWERS is '' where it wrote, or why it did not: client, wiping, changed, type (the exercises cannot be read), unknown (an exercise the type has not), hidden (an exercise the owner hid cannot be added), full (more than ITEMS assignments),
	 *						item (the client has no such assignment), fixed (the exercise of an assignment is not changed by saving it), order (the ids are not exactly the assignments of the client) and, of apply: template (there is no such standard plan), template_changed
	 *						(its state is not the one the window read), empty (it has no line), start (a line has a distance and there is no start day), day (a day of the result is none of the plan: the start day and the distance lead beyond the last day) and apply_full
	 *						(the result has more than ITEMS assignments).
	 *
	 *	@package						Dape/Nino
	 */
	class Items {

		/**	The kinds of the logbook this package writes for the owner, and its source	*/
		public const array KINDS = [ 'exercise-assigned', 'exercise-removed', 'plan-applied' ];

		/**
		 *	Save the view and the text of the page
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$client
		 *	@param		string		$was					The state the window read
		 *	@param		string		$view					list or calendar
		 *	@param		string		$text					As Plan::text() keeps it
		 *
		 *	@return 	string										See the class
		 *
		 *	@throws		\PDOException
		 */
		public static function savePlan( array &$appData, int $client, string $was, string $view, string $text ): string {

			return self::write( $appData, $client, $was, static function() use ( &$appData, $client, $view, $text ): string {

				self::touch( $appData, $client, $view, $text );

				return '';
			} );
		}

		/**
		 *	Add exercises at the end of the plan, one assignment for each name in the order given (a name may stand twice: one exercise can be assigned any number of times)
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$client
		 *	@param		string		$was
		 *	@param		array 		$exercises		The short names, as text
		 *
		 *	@return 	string
		 *
		 *	@throws		\PDOException
		 */
		public static function add( array &$appData, int $client, string $was, array $exercises ): string {

			return self::write( $appData, $client, $was, static function() use ( &$appData, $client, $exercises ): string {

				$known = Library::exercises( $appData );

				if( $known === null )
					return 'type';

				$by = [];

				foreach( $known as $exercise )
					$by['x'. $exercise['id']] = $exercise;

				foreach( $exercises as $name ) {

					if( isset( $by['x'. $name] ) === false )
						return 'unknown';

					if( $by['x'. $name]['hidden'] === true )
						return 'hidden';
				}

				$have = (int) ( Db::row( $appData, 'SELECT COUNT(*) AS n FROM exercise_items WHERE client_id = :client', [ 'client' => $client ] )['n'] ?? 0 );

				if( $have + count( $exercises ) > Plan::ITEMS )
					return 'full';

				self::touch( $appData, $client );
				$created = gmdate( 'Y-m-d\TH:i:s\Z' );

				foreach( $exercises as $index => $name ) {

					Db::exec( $appData, 'INSERT INTO exercise_items ( client_id, exercise, position, created ) VALUES ( :client, :exercise, :position, :created )', [ 'client' => $client, 'exercise' => $name, 'position' => $have + $index, 'created' => $created ] );
					self::log( $appData, 'exercise-assigned', $client, Db::lastId( $appData ), $by['x'. $name]['title'], '' );
				}

				self::renumber( $appData, $client );

				return '';
			} );
		}

		/**
		 *	Change an assignment: its text, day, rhythm, number of times and mode. What the ticks of it say is not touched: they stay, and what is read of them is what is an occurrence of the assignment as it is saved
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$client
		 *	@param		string		$was
		 *	@param		int				$id						The assignment
		 *	@param		array 		$fields				text, day, rhythm, times and mode as the way checked them, and exercise where the window named it (it must be the one the assignment has)
		 *
		 *	@return 	string
		 *
		 *	@throws		\PDOException
		 */
		public static function save( array &$appData, int $client, string $was, int $id, array $fields ): string {

			return self::write( $appData, $client, $was, static function() use ( &$appData, $client, $id, $fields ): string {

				$item = self::item( $appData, $client, $id );

				if( $item === null )
					return 'item';

				if( isset( $fields['exercise'] ) === true && $fields['exercise'] !== (string) $item['exercise'] )
					return 'fixed';

				self::touch( $appData, $client );
				Db::exec( $appData, 'UPDATE exercise_items SET text = :text, day = :day, rhythm = :rhythm, times = :times, mode = :mode WHERE id = :id AND client_id = :client',
					[ 'text' => $fields['text'], 'day' => $fields['day'], 'rhythm' => $fields['rhythm'], 'times' => $fields['times'], 'mode' => $fields['mode'], 'id' => $id, 'client' => $client ] );

				return '';
			} );
		}

		/**
		 *	Put the assignments in another order: the ids of all of them, the new order first to last
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$client
		 *	@param		string		$was
		 *	@param		array 		$ids					Whole numbers, each assignment of the client once
		 *
		 *	@return 	string
		 *
		 *	@throws		\PDOException
		 */
		public static function move( array &$appData, int $client, string $was, array $ids ): string {

			return self::write( $appData, $client, $was, static function() use ( &$appData, $client, $ids ): string {

				$have = array_map( 'intval', array_column( Db::rows( $appData, 'SELECT id FROM exercise_items WHERE client_id = :client', [ 'client' => $client ] ), 'id' ) );
				$want = $ids;
				sort( $have );
				sort( $want );

				if( $have !== $want )
					return 'order';

				self::touch( $appData, $client );

				foreach( $ids as $position => $id )
					Db::exec( $appData, 'UPDATE exercise_items SET position = :position WHERE id = :id AND client_id = :client', [ 'position' => $position, 'id' => $id, 'client' => $client ] );

				return '';
			} );
		}

		/**
		 *	Take an assignment out of the plan, with its ticks (the foreign key of the ticks deletes them with it)
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$client
		 *	@param		string		$was
		 *	@param		int				$id
		 *
		 *	@return 	string
		 *
		 *	@throws		\PDOException
		 */
		public static function remove( array &$appData, int $client, string $was, int $id ): string {

			return self::write( $appData, $client, $was, static function() use ( &$appData, $client, $id ): string {

				$item = self::item( $appData, $client, $id );

				if( $item === null )
					return 'item';

				// The title is what the logbook says of the exercise; an exercise that is gone, or a type that cannot be read at that moment, has none, which the entry says in its own words
				$title = '';

				foreach( Library::exercises( $appData ) ?? [] as $exercise )
					if( $exercise['id'] === (string) $item['exercise'] )
						$title = $exercise['title'];

				self::touch( $appData, $client );
				Db::exec( $appData, 'DELETE FROM exercise_items WHERE id = :id AND client_id = :client', [ 'id' => $id, 'client' => $client ] );
				self::renumber( $appData, $client );
				self::log( $appData, 'exercise-removed', $client, $id, $title, (string) $item['day'] );

				return '';
			} );
		}

		/**
		 *	Copy the lines of a standard plan to the end of the plan of a client
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$client
		 *	@param		string		$was					The state of the plan the window read
		 *	@param		int				$template			The standard plan
		 *	@param		string		$templateWas	The state of the standard plan the window read
		 *	@param		string		$start				The day the distances count from (Y-m-d, checked); '' for none
		 *	@param		array 		&$skipped			Filled with the lines that were left out, each exercise and text, where the way went through
		 *
		 *	@return 	string
		 *
		 *	@throws		\PDOException
		 */
		public static function apply( array &$appData, int $client, string $was, int $template, string $templateWas, string $start, array &$skipped ): string {

			$skipped = [];

			return self::write( $appData, $client, $was, static function() use ( &$appData, $client, $template, $templateWas, $start, &$skipped ): string {

				$standard = Template::row( $appData, $template );

				if( $standard === null )
					return 'template';

				if( $standard['changed'] !== $templateWas )
					return 'template_changed';

				$rows = Template::rows( $appData, $template );

				if( $rows === [] )
					return 'empty';

				if( $start === '' && array_filter( $rows, static fn( array $row ): bool => $row['day_offset'] !== null ) !== [] )
					return 'start';

				$known = Library::exercises( $appData );

				if( $known === null )
					return 'type';

				$names = [];

				foreach( $known as $exercise )
					$names['x'. $exercise['id']] = true;

				$first = $start === '' ? null : Schedule::day( $start );
				$copies = [];

				foreach( $rows as $row ) {

					if( isset( $names['x'. $row['exercise']] ) === false ) {
						$skipped[] = [ 'exercise' => $row['exercise'], 'text' => $row['text'] ];

						continue;
					}

					// A day of the plan: calendar days from the start day, the date of the result a day that exists in the span of the plan
					$day = $row['day_offset'] === null || $first === null ? '' : $first->add( new \DateInterval( 'P'. $row['day_offset']. 'D' ) )->format( 'Y-m-d' );

					if( $day !== '' && Schedule::valid( $day ) === false )
						return 'day';

					$copies[] = $row + [ 'day' => $day ];
				}

				if( $copies === [] )
					return '';

				$have = (int) ( Db::row( $appData, 'SELECT COUNT(*) AS n FROM exercise_items WHERE client_id = :client', [ 'client' => $client ] )['n'] ?? 0 );

				if( $have + count( $copies ) > Plan::ITEMS )
					return 'apply_full';

				self::touch( $appData, $client );
				$created = gmdate( 'Y-m-d\TH:i:s\Z' );

				foreach( $copies as $index => $copy )
					Db::exec( $appData, 'INSERT INTO exercise_items ( client_id, exercise, position, text, day, rhythm, times, mode, created ) VALUES ( :client, :exercise, :position, :text, :day, :rhythm, :times, :mode, :created )',
						[ 'client' => $client, 'exercise' => $copy['exercise'], 'position' => $have + $index, 'text' => $copy['text'], 'day' => $copy['day'], 'rhythm' => $copy['rhythm'], 'times' => $copy['times'], 'mode' => $copy['mode'], 'created' => $created ] );

				self::renumber( $appData, $client );
				self::entry( $appData, 'plan-applied', $client, (string) $template, [ 'title' => Logbook::scrub( $standard['title'] ), 'rows' => count( $copies ) ] );

				return '';
			} );
		}

		/**
		 *	The one transaction of a way: the guards, then the work of the way
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$client
		 *	@param		string		$was
		 *	@param		callable	$work					(): string - the refusal, '' where it wrote; it writes nothing before it refuses
		 *
		 *	@return 	string
		 *
		 *	@throws		\PDOException
		 */
		private static function write( array &$appData, int $client, string $was, callable $work ): string {

			return Db::transaction( $appData, static function() use ( &$appData, $client, $was, $work ): string {

				if( Db::row( $appData, 'SELECT id FROM clients WHERE id = :id', [ 'id' => $client ] ) === null )
					return 'client';

				if( Wipe::unfinished( $appData ) === true )
					return 'wiping';

				if( (string) ( Plan::row( $appData, $client )['changed'] ?? '' ) !== $was )
					return 'changed';

				return $work();
			} );
		}

		/**
		 *	The row of the plan: made where there is none, its state new. With a view and a text they are written too
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$client
		 *	@param		string|null	$view
		 *	@param		string|null	$text
		 *
		 *	@return 	void
		 */
		private static function touch( array &$appData, int $client, ?string $view = null, ?string $text = null ): void {

			if( $view === null || $text === null )
				Db::exec( $appData, 'INSERT INTO exercise_plans ( client_id, changed ) VALUES ( :client, :changed ) ON CONFLICT( client_id ) DO UPDATE SET changed = excluded.changed', [ 'client' => $client, 'changed' => Plan::state() ] );
			else
				Db::exec( $appData, 'INSERT INTO exercise_plans ( client_id, view, text, changed ) VALUES ( :client, :view, :text, :changed ) ON CONFLICT( client_id ) DO UPDATE SET view = excluded.view, text = excluded.text, changed = excluded.changed',
					[ 'client' => $client, 'view' => $view, 'text' => $text, 'changed' => Plan::state() ] );
		}

		/**
		 *	An assignment of the client: one of another client is none
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$client
		 *	@param		int				$id
		 *
		 *	@return 	array|null
		 */
		private static function item( array &$appData, int $client, int $id ): ?array {

			return Db::row( $appData, 'SELECT id, exercise, day FROM exercise_items WHERE id = :id AND client_id = :client', [ 'id' => $id, 'client' => $client ] );
		}

		/**
		 *	Make the positions of the assignments of a client 0, 1, 2 ... in the order they have
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$client
		 *
		 *	@return 	void
		 */
		private static function renumber( array &$appData, int $client ): void {

			foreach( Db::rows( $appData, 'SELECT id FROM exercise_items WHERE client_id = :client ORDER BY position, id', [ 'client' => $client ] ) as $position => $row )
				Db::exec( $appData, 'UPDATE exercise_items SET position = :position WHERE id = :id AND position <> :position', [ 'position' => $position, 'id' => (int) $row['id'] ] );
		}

		/**
		 *	One line of the logbook for an assignment, in the transaction of the step
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$kind
		 *	@param		int				$client
		 *	@param		int				$item
		 *	@param		string		$title				The title of the exercise
		 *	@param		string		$day					The day of the assignment, '' for none
		 *
		 *	@return 	void
		 */
		private static function log( array &$appData, string $kind, int $client, int $item, string $title, string $day ): void {

			self::entry( $appData, $kind, $client, (string) $item, [ 'title' => Logbook::scrub( $title ), 'day' => $day ] );
		}

		/**
		 *	One line of the logbook, in the transaction of the step
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$kind
		 *	@param		int				$client
		 *	@param		string		$ref					The assignment, or the standard plan
		 *	@param		array 		$data					The small values the line holds, made fit for a line already
		 *
		 *	@return 	void
		 */
		private static function entry( array &$appData, string $kind, int $client, string $ref, array $data ): void {

			$written = Logbook::add( $appData, [ 'source' => \Nino\Modules\CrmExercises::KEY, 'kind' => $kind, 'client_id' => $client, 'ref' => $ref, 'by' => Logbook::who( $appData ), 'data' => $data ] );

			if( is_string( $written ) === true )
				trigger_error( 'CrmExercises: the logbook entry '. $kind. ' was not written ('. $written. ')', E_USER_WARNING );
		}
	}
}

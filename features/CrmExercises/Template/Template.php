<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	use Nino\Modules\Crm\Db;

	/**
	 *	Template		The standard plans as the owner reads them: the answer of crm-exercises/templates and of every action that writes a standard plan, the same form each time, and the rules a standard plan has (what a title, a distance in days may be). What changes a
	 *								standard plan is TemplateItems; the actions are TemplateApi. A standard plan belongs to no client: it is a list of assignments with a distance in days from a start day, and it is copied to the plan of a client by plan-apply (Items::apply()).
	 *
	 *								THE ANSWER (status 200; the 409 crm_exercises_template_changed carries the same keys beside its error and code):
	 *								- templates	every standard plan, by title and then by id: id (a whole number), title, changed (its state: the window sends it back as `was` with each write) and rows (how many lines it has)
	 *								- template		only where one standard plan is asked for or written: id, title, changed and rows of it, as the entry of templates has them
	 *								- items				only with template: its lines in their order, each id (a whole number), exercise (the short name, always text: '00002' and '2' are two exercises), title (the title of the exercise; '' where it is gone), missing (true where the type is whole and
	 *												has no such exercise - the line is shown as "exercise missing", can be changed and taken out, and is skipped where the standard plan is applied), hidden (the exercise is hidden: it is not offered, and this line keeps it), text, day_offset (the
	 *												days after the start day, a whole number from 0; null for a line with no day), rhythm (once, daily, weekly), times (0 is without end) and mode (check or permanent)
	 *
	 *								A state is one moment of the server and twelve letters or digits of its own (Plan::state()), made new by every write that goes through, in the transaction of that write. `was` is the state the window read; a window that sends another one gets the 409 with
	 *								the standard plan as it is stored and nothing is written.
	 *
	 *	@package							Dape/Nino
	 */
	class Template {

		/**	The most characters of a title, and the most days a line is after the start day	*/
		public const int TITLE = 200;
		public const int OFFSET = 3650;

		/**
		 *	A title as it is kept: one line of text, the blanks around it taken off, 1 to TITLE characters, no control character
		 *
		 *	@param		mixed			$value
		 *
		 *	@return 	array											text and problem - '' for none, title (not a title: no text, no UTF-8, empty, a control character or a line break) or long
		 */
		public static function title( mixed $value ): array {

			$text = Plan::text( $value, self::TITLE );

			if( $text['problem'] === 'text' || $text['text'] === '' || str_contains( $text['text'], "\n" ) === true )
				return [ 'text' => '', 'problem' => 'title' ];

			return $text;
		}

		/**
		 *	The row of a standard plan
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *
		 *	@return 	array|null								id, title and changed; null for one that is none
		 */
		public static function row( array &$appData, int $id ): ?array {

			$row = Db::row( $appData, 'SELECT id, title, changed FROM exercise_templates WHERE id = :id', [ 'id' => $id ] );

			return $row === null ? null : [ 'id' => (int) $row['id'], 'title' => (string) $row['title'], 'changed' => (string) $row['changed'] ];
		}

		/**
		 *	The lines of a standard plan in their order
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *
		 *	@return 	array											Rows of id, exercise (text), position, text, day_offset (int or null), rhythm, times, mode
		 */
		public static function rows( array &$appData, int $id ): array {

			return array_map( static fn( array $row ): array => [ 'id' => (int) $row['id'], 'exercise' => (string) $row['exercise'], 'position' => (int) $row['position'], 'text' => (string) $row['text'],
				'day_offset' => $row['day_offset'] === null ? null : (int) $row['day_offset'], 'rhythm' => (string) $row['rhythm'], 'times' => (int) $row['times'], 'mode' => (string) $row['mode'] ],
				Db::rows( $appData, 'SELECT id, exercise, position, text, day_offset, rhythm, times, mode FROM exercise_template_items WHERE template = :template ORDER BY position, id', [ 'template' => $id ] ) );
		}

		/**
		 *	The answer about the standard plans, in the form the class describes. Every read is one question for all of them
		 *
		 *	@param		array 		&$appData
		 *	@param		int|null	$template			The standard plan to give whole; null for the list alone
		 *
		 *	@return 	array|null								Null where the lines are asked for and the exercises cannot be read - nothing is known of their titles, and the caller says so. With a template that is none, template is null and items is []
		 */
		public static function answer( array &$appData, ?int $template = null ): ?array {

			$counts = [];

			foreach( Db::rows( $appData, 'SELECT template, COUNT(*) AS n FROM exercise_template_items GROUP BY template' ) as $row )
				$counts[(int) $row['template']] = (int) $row['n'];

			$list = array_map( static fn( array $row ): array => [ 'id' => (int) $row['id'], 'title' => (string) $row['title'], 'changed' => (string) $row['changed'], 'rows' => $counts[(int) $row['id']] ?? 0 ],
				Db::rows( $appData, 'SELECT id, title, changed FROM exercise_templates ORDER BY title COLLATE NOCASE, title, id' ) );
			$answer = [ 'templates' => $list ];

			if( $template === null )
				return $answer;

			$exercises = Library::exercises( $appData );

			if( $exercises === null )
				return null;

			$titles = [];

			foreach( $exercises as $exercise )
				$titles['x'. $exercise['id']] = $exercise;

			$one = null;

			foreach( $list as $entry )
				if( $entry['id'] === $template )
					$one = $entry;

			$items = [];

			foreach( $one === null ? [] : self::rows( $appData, $template ) as $row ) {

				$exercise = $titles['x'. $row['exercise']] ?? null;

				$items[] = [
					'id'				=> $row['id'],
					'exercise'	=> $row['exercise'],
					'title'			=> $exercise['title'] ?? '',
					'missing'		=> $exercise === null,
					'hidden'		=> $exercise !== null && $exercise['hidden'] === true,
					'text'			=> $row['text'],
					'day_offset'	=> $row['day_offset'],
					'rhythm'		=> $row['rhythm'],
					'times'			=> $row['times'],
					'mode'			=> $row['mode'],
				];
			}

			return $answer + [ 'template' => $one, 'items' => $items ];
		}
	}
}

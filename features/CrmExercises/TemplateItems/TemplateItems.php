<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	use Nino\Modules\Crm\Db;

	/**
	 *	TemplateItems		What changes the standard plans: a plan that is made, renamed or deleted, and its lines that are added, changed, put in another order and taken out. Each is ONE Db::transaction() (BEGIN IMMEDIATE, the write lock), and in it, in this order: the
	 *											standard plan is still there; its state is the one the window read (`was`); then what the way asks of the data (the exercises, the line, the order, the number of lines); and only then writes - the lines, the positions, and the state of the plan
	 *											made new in the same transaction. Every refusal comes before the first write, so a refused way writes nothing, and what throws takes the whole transaction back. A way that makes a plan has no state to compare. A standard plan
	 *											belongs to no client: nothing here asks for a client, the test phase or the logbook, and nothing of a client changes.
	 *
	 *											Two ways against one another (two windows, or a deletion and a write) take the write lock one after the other: the second finds the plan as the first left it - changed (409), or gone (404) - and writes nothing.
	 *
	 *											WHAT A WAY ANSWERS is '' where it wrote, or why it did not: template (there is no such standard plan), changed, type (the exercises cannot be read), unknown (an exercise the type has not), hidden (an exercise the owner hid cannot be added),
	 *											full (more than Plan::ITEMS lines), item (the plan has no such line), fixed (the exercise of a line is not changed by saving it), order (the ids are not exactly the lines of the plan).
	 *
	 *	@package								Dape/Nino
	 */
	class TemplateItems {

		/**
		 *	Make a standard plan (id 0: its id is given back in $template) or give it another title
		 *
		 *	@param		array 		&$appData
		 *	@param		int				&$template		0 for a new plan; its id
		 *	@param		string		$was					The state the window read; of no meaning for a new plan
		 *	@param		string		$title				As Template::title() keeps it
		 *
		 *	@return 	string										See the class
		 *
		 *	@throws		\PDOException
		 */
		public static function save( array &$appData, int &$template, string $was, string $title ): string {

			$id = $template;

			$refused = Db::transaction( $appData, static function() use ( &$appData, &$id, $was, $title ): string {

				if( $id === 0 ) {
					Db::exec( $appData, 'INSERT INTO exercise_templates ( title, changed ) VALUES ( :title, :changed )', [ 'title' => $title, 'changed' => Plan::state() ] );
					$id = Db::lastId( $appData );

					return '';
				}

				$row = Template::row( $appData, $id );

				if( $row === null )
					return 'template';

				if( $row['changed'] !== $was )
					return 'changed';

				Db::exec( $appData, 'UPDATE exercise_templates SET title = :title, changed = :changed WHERE id = :id', [ 'title' => $title, 'changed' => Plan::state(), 'id' => $id ] );

				return '';
			} );

			$template = $id;

			return $refused;
		}

		/**
		 *	Delete a standard plan with its lines (the foreign key of the lines deletes them with it). The plans of the clients that were made from it are their own and stay as they are
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$template
		 *	@param		string		$was
		 *
		 *	@return 	string
		 *
		 *	@throws		\PDOException
		 */
		public static function delete( array &$appData, int $template, string $was ): string {

			return self::write( $appData, $template, $was, static function() use ( &$appData, $template ): string {

				Db::exec( $appData, 'DELETE FROM exercise_templates WHERE id = :id', [ 'id' => $template ] );

				return '';
			}, false );
		}

		/**
		 *	Add exercises at the end of a standard plan, one line for each name in the order given (a name may stand twice), with no text, no day, the rhythm once and the mode check
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$template
		 *	@param		string		$was
		 *	@param		array 		$exercises		The short names, as text
		 *
		 *	@return 	string
		 *
		 *	@throws		\PDOException
		 */
		public static function add( array &$appData, int $template, string $was, array $exercises ): string {

			return self::write( $appData, $template, $was, static function() use ( &$appData, $template, $exercises ): string {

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

				$have = (int) ( Db::row( $appData, 'SELECT COUNT(*) AS n FROM exercise_template_items WHERE template = :template', [ 'template' => $template ] )['n'] ?? 0 );

				if( $have + count( $exercises ) > Plan::ITEMS )
					return 'full';

				foreach( $exercises as $index => $name )
					Db::exec( $appData, 'INSERT INTO exercise_template_items ( template, exercise, position ) VALUES ( :template, :exercise, :position )', [ 'template' => $template, 'exercise' => $name, 'position' => $have + $index ] );

				self::renumber( $appData, $template );

				return '';
			} );
		}

		/**
		 *	Change a line: its text, day_offset, rhythm, number of times and mode
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$template
		 *	@param		string		$was
		 *	@param		int				$id						The line
		 *	@param		array 		$fields				text, day_offset (int or null), rhythm, times and mode as the way checked them, and exercise where the window named it (it must be the one the line has)
		 *
		 *	@return 	string
		 *
		 *	@throws		\PDOException
		 */
		public static function change( array &$appData, int $template, string $was, int $id, array $fields ): string {

			return self::write( $appData, $template, $was, static function() use ( &$appData, $template, $id, $fields ): string {

				$item = Db::row( $appData, 'SELECT id, exercise FROM exercise_template_items WHERE id = :id AND template = :template', [ 'id' => $id, 'template' => $template ] );

				if( $item === null )
					return 'item';

				if( isset( $fields['exercise'] ) === true && $fields['exercise'] !== (string) $item['exercise'] )
					return 'fixed';

				Db::exec( $appData, 'UPDATE exercise_template_items SET text = :text, day_offset = :offset, rhythm = :rhythm, times = :times, mode = :mode WHERE id = :id AND template = :template',
					[ 'text' => $fields['text'], 'offset' => $fields['day_offset'], 'rhythm' => $fields['rhythm'], 'times' => $fields['times'], 'mode' => $fields['mode'], 'id' => $id, 'template' => $template ] );

				return '';
			} );
		}

		/**
		 *	Put the lines in another order: the ids of all of them, the new order first to last
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$template
		 *	@param		string		$was
		 *	@param		array 		$ids					Whole numbers, each line of the plan once
		 *
		 *	@return 	string
		 *
		 *	@throws		\PDOException
		 */
		public static function move( array &$appData, int $template, string $was, array $ids ): string {

			return self::write( $appData, $template, $was, static function() use ( &$appData, $template, $ids ): string {

				$have = array_map( 'intval', array_column( Db::rows( $appData, 'SELECT id FROM exercise_template_items WHERE template = :template', [ 'template' => $template ] ), 'id' ) );
				$want = $ids;
				sort( $have );
				sort( $want );

				if( $have !== $want )
					return 'order';

				foreach( $ids as $position => $id )
					Db::exec( $appData, 'UPDATE exercise_template_items SET position = :position WHERE id = :id AND template = :template', [ 'position' => $position, 'id' => $id, 'template' => $template ] );

				return '';
			} );
		}

		/**
		 *	Take a line out of a standard plan
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$template
		 *	@param		string		$was
		 *	@param		int				$id
		 *
		 *	@return 	string
		 *
		 *	@throws		\PDOException
		 */
		public static function remove( array &$appData, int $template, string $was, int $id ): string {

			return self::write( $appData, $template, $was, static function() use ( &$appData, $template, $id ): string {

				if( Db::row( $appData, 'SELECT id FROM exercise_template_items WHERE id = :id AND template = :template', [ 'id' => $id, 'template' => $template ] ) === null )
					return 'item';

				Db::exec( $appData, 'DELETE FROM exercise_template_items WHERE id = :id AND template = :template', [ 'id' => $id, 'template' => $template ] );
				self::renumber( $appData, $template );

				return '';
			} );
		}

		/**
		 *	The one transaction of a way: the guards, then the work of the way, then the new state of the plan
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$template
		 *	@param		string		$was
		 *	@param		callable	$work					(): string - the refusal, '' where it wrote; it writes nothing before it refuses
		 *	@param		bool			$touch				Whether the plan is still there after the work, to be given its new state
		 *
		 *	@return 	string
		 *
		 *	@throws		\PDOException
		 */
		private static function write( array &$appData, int $template, string $was, callable $work, bool $touch = true ): string {

			return Db::transaction( $appData, static function() use ( &$appData, $template, $was, $work, $touch ): string {

				$row = Template::row( $appData, $template );

				if( $row === null )
					return 'template';

				if( $row['changed'] !== $was )
					return 'changed';

				$refused = $work();

				if( $refused === '' && $touch === true )
					Db::exec( $appData, 'UPDATE exercise_templates SET changed = :changed WHERE id = :id', [ 'changed' => Plan::state(), 'id' => $template ] );

				return $refused;
			} );
		}

		/**
		 *	Make the positions of the lines of a plan 0, 1, 2 ... in the order they have
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$template
		 *
		 *	@return 	void
		 */
		private static function renumber( array &$appData, int $template ): void {

			foreach( Db::rows( $appData, 'SELECT id FROM exercise_template_items WHERE template = :template ORDER BY position, id', [ 'template' => $template ] ) as $position => $row )
				Db::exec( $appData, 'UPDATE exercise_template_items SET position = :position WHERE id = :id AND position <> :position', [ 'position' => $position, 'id' => (int) $row['id'] ] );
		}
	}
}

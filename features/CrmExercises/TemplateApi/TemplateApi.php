<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	use Nino\Modules\Crm\Api as Endpoint;
	use Nino\Modules\Crm\Values;

	/**
	 *	TemplateApi		The actions of the standard plans at the endpoint of the CRM (POST /crm/api), all asking the permission of the CRM first and nothing else - a standard plan needs no file, so they are there where Files is off: crm-exercises/templates only reads;
	 *									template-save (a plan is made or given another title), template-delete, template-item-add (exercises at the end of its lines), template-item-save (text, day_offset, rhythm, times and mode of one line), template-item-move (the whole
	 *									order) and template-item-remove write. Copying a standard plan to the plan of a client is plan-apply (PlanApi). What the answers hold, and what a standard plan is, is Template; what a write does inside its transaction is TemplateItems.
	 *
	 *									Every action that changes a standard plan that is there takes `template` (its id) and `was` - the state the window read, template.changed of an answer. crm-exercises/templates takes `template` where one plan is wanted whole, and none for
	 *									the list; template-save without `template` makes a plan and takes no `was`. THE ANSWER of every action that is not refused is Template::answer(), 200, with the plan the action was about - template-delete answers the list alone - and so is the body
	 *									of the 409 crm_exercises_template_changed, which says that the plan was changed since the window read it, writes nothing and gives the window what is stored. A plan that is none is the 404 crm_exercises_template (also for a plan that another window
	 *									deleted), a type of exercises that cannot be read the 503 crm_exercises_type where the lines are read or written (never "no exercises": nothing is changed then). The refusals of what was posted are 400s with a code of their own and a field:
	 *									template id, was, title, text, ids, exercises, exercise, day_offset, rhythm, times, mode. Of the state of the data: 404 crm_exercises_unknown (the exercise is not there) and crm_exercises_template_item (the plan has no such line: one of
	 *									another plan is none), 409 crm_exercises_hidden (a hidden exercise is not added) and crm_exercises_template_full (a plan has Plan::ITEMS lines at most).
	 *
	 *									TEMPLATE-ITEM-ADD takes `exercises`, a list of short names as ITEM-ADD of the plan does, and adds one line for each, at the end, with no text, no distance, the rhythm once and the mode check. TEMPLATE-ITEM-SAVE takes the five fields of the line, all of them
	 *									(text, day_offset - a whole number from 0 to Template::OFFSET, or null or '' for none -, rhythm, times, mode): a line is saved as a whole; a rhythm that repeats needs a day_offset. The exercise of a line is not changed by saving it: `exercise` may
	 *									be sent and must be the one it has; an exercise that is hidden or gone does not keep a line from being saved. TEMPLATE-ITEM-MOVE takes `ids`, the ids of all the lines of the plan in the new order.
	 *									A standard plan belongs to no client and nothing is written to the logbook for it.
	 *
	 *	@package								Dape/Nino
	 */
	class TemplateApi {

		/**	The shape of the id of a plan and of a line	*/
		private const string ID = '/^[1-9][0-9]{0,9}$/D';

		/**
		 *	The actions of the standard plans
		 *
		 *	@return 	array											action => [ class, method ]
		 */
		public static function actions(): array {

			return [
				'crm-exercises/templates'							=> [ self::class, 'apiTemplates' ],
				'crm-exercises/template-save'					=> [ self::class, 'apiSave' ],
				'crm-exercises/template-delete'				=> [ self::class, 'apiDelete' ],
				'crm-exercises/template-item-add'			=> [ self::class, 'apiItemAdd' ],
				'crm-exercises/template-item-save'		=> [ self::class, 'apiItemSave' ],
				'crm-exercises/template-item-move'		=> [ self::class, 'apiItemMove' ],
				'crm-exercises/template-item-remove'	=> [ self::class, 'apiItemRemove' ],
			];
		}

		/**
		 *	The actions that only read
		 *
		 *	@return 	array
		 */
		public static function reads(): array {

			return [ 'crm-exercises/templates' ];
		}

		/**
		 *	The standard plans, and with `template` one of them whole
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiTemplates( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$template = null;

				if( array_key_exists( 'template', $data ) === true ) {

					$template = self::template( $appData, $request, $data );

					if( $template === null )
						return;
				}

				self::answer( $appData, $request, $template );
			}, true );
		}

		/**
		 *	Make a standard plan (title) or give one another title (template, was and title)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiSave( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$new = array_key_exists( 'template', $data ) === false;
				$template = 0;

				if( $new === false ) {

					$id = Endpoint::id( $request, $data, 'crm_exercises_template_id', 'template' );

					if( $id === null || self::was( $request, $data ) === null )
						return;

					$template = $id;
				}

				$title = Template::title( $data['title'] ?? null );

				if( $title['problem'] !== '' ) {

					if( $title['problem'] === 'long' )
						\Nino\Http::fail( $request, 400, 'the title is too long', 'crm_exercises_title_long', [ Template::TITLE ], 'title' );
					else
						\Nino\Http::fail( $request, 400, 'the title is one line of text', 'crm_exercises_title', [], 'title' );

					return;
				}

				// Nothing is written for exercises that cannot be read: the answer holds the lines of the plan, and they are not known
				if( Library::state( $appData ) !== 'ok' ) {
					\Nino\Http::fail( $request, 503, 'the type of the exercises cannot be read', 'crm_exercises_type' );

					return;
				}

				$refused = TemplateItems::save( $appData, $template, $new === true ? '' : (string) $data['was'], $title['text'] );

				if( $refused === '' )
					Endpoint::made( $appData, ( $new === true ? 'Made' : 'Renamed' ). ' standard plan '. $template );

				self::finish( $appData, $request, $refused, $template, false );
			} );
		}

		/**
		 *	Delete a standard plan: template and was
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiDelete( array &$appData, array &$request ): void {

			self::change( $appData, $request, 'Deleted standard plan ', static function( array $data, array &$request ) use ( &$appData ): callable {

				return static function( int $template, string $was ) use ( &$appData ): string {

					return TemplateItems::delete( $appData, $template, $was );
				};
			}, true, false );
		}

		/**
		 *	Add exercises at the end of a standard plan: template, was and exercises
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiItemAdd( array &$appData, array &$request ): void {

			self::change( $appData, $request, 'Added exercises to standard plan ', static function( array $data, array &$request ) use ( &$appData ): ?callable {

				$names = [];

				// A name is text; a name of digits may come as a whole number, and is made text here, once. Anything else is no name
				foreach( is_array( $data['exercises'] ?? null ) === true && array_is_list( $data['exercises'] ) === true ? $data['exercises'] : [] as $name )
					$names[] = is_int( $name ) === true || is_string( $name ) === true ? (string) $name : '';

				if( $names === [] || count( $names ) > Plan::ITEMS || array_filter( $names, static fn( string $name ): bool => preg_match( Library::ID, $name ) !== 1 ) !== [] ) {
					\Nino\Http::fail( $request, 400, 'the exercises are a list of names of exercises', 'crm_exercises_names', [ Plan::ITEMS ], 'exercises' );

					return null;
				}

				return static function( int $template, string $was ) use ( &$appData, $names ): string {

					return TemplateItems::add( $appData, $template, $was, $names );
				};
			} );
		}

		/**
		 *	Change a line: template, was, id, and text, day_offset, rhythm, times and mode
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiItemSave( array &$appData, array &$request ): void {

			self::change( $appData, $request, 'Changed a line of standard plan ', static function( array $data, array &$request ) use ( &$appData ): ?callable {

				$id = Endpoint::id( $request, $data, 'crm_exercises_template_item_id' );
				$fields = $id === null ? null : self::fields( $data, $request );

				if( $id === null || $fields === null )
					return null;

				return static function( int $template, string $was ) use ( &$appData, $id, $fields ): string {

					return TemplateItems::change( $appData, $template, $was, $id, $fields );
				};
			} );
		}

		/**
		 *	Put the lines in another order: template, was and ids
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiItemMove( array &$appData, array &$request ): void {

			self::change( $appData, $request, 'Put standard plan ', static function( array $data, array &$request ) use ( &$appData ): ?callable {

				$ids = [];

				foreach( is_array( $data['ids'] ?? null ) === true && array_is_list( $data['ids'] ) === true && count( $data['ids'] ) <= Plan::ITEMS ? $data['ids'] : [ null ] as $id ) {

					$text = is_int( $id ) === true || is_string( $id ) === true ? (string) $id : '';
					$ids[] = preg_match( self::ID, $text ) === 1 ? (int) $text : 0;
				}

				// An empty list is the order of a plan with no line: the same rule as any other. What the ids have to be - each line of the plan once - is decided against the table, in the transaction (TemplateItems::move())
				if( in_array( 0, $ids, true ) === true ) {
					\Nino\Http::fail( $request, 400, 'the order is a list of the ids of the lines', 'crm_exercises_template_order', [], 'ids' );

					return null;
				}

				return static function( int $template, string $was ) use ( &$appData, $ids ): string {

					return TemplateItems::move( $appData, $template, $was, $ids );
				};
			} );
		}

		/**
		 *	Take a line out of a standard plan: template, was and id
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiItemRemove( array &$appData, array &$request ): void {

			self::change( $appData, $request, 'Took a line out of standard plan ', static function( array $data, array &$request ) use ( &$appData ): ?callable {

				$id = Endpoint::id( $request, $data, 'crm_exercises_template_item_id' );

				if( $id === null )
					return null;

				return static function( int $template, string $was ) use ( &$appData, $id ): string {

					return TemplateItems::remove( $appData, $template, $was, $id );
				};
			} );
		}

		/**
		 *	A way that changes a plan that is there: the permission, the plan named, the state the window read, what the way checks of its fields, the type that can be read where lines are written - and then the write, in one transaction of TemplateItems - and the answer
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$line					The line of the activity log, ending where the id of the plan follows
		 *	@param		callable	$prepare			( array $data, array &$request ): the write, ( int $template, string $was ): string - TemplateItems' answer -, or null after it wrote the 400
		 *	@param		bool			$gone					Whether the way deletes the plan, so that its answer is the list alone
		 *	@param		bool			$lines				Whether the way reads or writes lines, which needs the exercises to be readable
		 *
		 *	@return 	void
		 */
		private static function change( array &$appData, array &$request, string $line, callable $prepare, bool $gone = false, bool $lines = true ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request, $line, $prepare, $gone, $lines ): void {

				$data = Values::posted();
				$template = self::template( $appData, $request, $data );

				if( $template === null )
					return;

				$was = self::was( $request, $data );

				if( $was === null )
					return;

				$write = $prepare( $data, $request );

				if( $write === null )
					return;

				// Nothing is written for exercises that cannot be read: the answer says what the plan is, and the plan is not known
				if( $lines === true && Library::state( $appData ) !== 'ok' ) {
					\Nino\Http::fail( $request, 503, 'the type of the exercises cannot be read', 'crm_exercises_type' );

					return;
				}

				$refused = $write( $template, $was );

				if( $refused === '' )
					Endpoint::made( $appData, $line. $template );

				self::finish( $appData, $request, $refused, $template, $gone );
			} );
		}

		/**
		 *	The answer of a way that wrote or was refused
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$why					As TemplateItems says it; '' where it wrote
		 *	@param		int				$template
		 *	@param		bool			$gone					The plan was deleted: the answer is the list
		 *
		 *	@return 	void
		 */
		private static function finish( array &$appData, array &$request, string $why, int $template, bool $gone ): void {

			if( $why === '' ) {
				self::answer( $appData, $request, $gone === true ? null : $template, true );

				return;
			}

			match( $why ) {
				'template'	=> \Nino\Http::fail( $request, 404, 'there is no such standard plan', 'crm_exercises_template', [], 'template' ),
				'type'			=> \Nino\Http::fail( $request, 503, 'the type of the exercises cannot be read', 'crm_exercises_type' ),
				'unknown'		=> \Nino\Http::fail( $request, 404, 'there is no such exercise', 'crm_exercises_unknown', [], 'exercises' ),
				'hidden'		=> \Nino\Http::fail( $request, 409, 'a hidden exercise is not added to a standard plan', 'crm_exercises_hidden', [], 'exercises' ),
				'full'			=> \Nino\Http::fail( $request, 409, 'a standard plan has no more lines than it takes', 'crm_exercises_template_full', [ Plan::ITEMS ] ),
				'item'			=> \Nino\Http::fail( $request, 404, 'the standard plan has no such line', 'crm_exercises_template_item', [], 'id' ),
				'fixed'			=> \Nino\Http::fail( $request, 400, 'the exercise of a line is not changed by saving it', 'crm_exercises_template_exercise_fixed', [], 'exercise' ),
				'order'			=> \Nino\Http::fail( $request, 400, 'the order has to name each line of the standard plan once', 'crm_exercises_template_order', [], 'ids' ),
				default			=> \Nino\Http::fail( $request, 409, 'the standard plan was changed since it was read', 'crm_exercises_template_changed', [], 'template' ),
			};

			// The window that lost is given what is stored, in the form of every answer of the standard plans
			if( $why === 'changed' ) {

				$answer = Template::answer( $appData, $template );

				if( $answer === null )
					\Nino\Http::fail( $request, 503, 'the type of the exercises cannot be read', 'crm_exercises_type' );
				elseif( $answer['template'] === null )
					\Nino\Http::fail( $request, 404, 'there is no such standard plan', 'crm_exercises_template', [], 'template' );
				else
					$request['/nino/http/response']['body'] += $answer;
			}
		}

		/**
		 *	The answer 200 with the standard plans, and one of them whole where $template is given
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		int|null	$template
		 *	@param		bool			$written			The answer follows a write: the exercises that cannot be read are said with the word of a plan that was saved
		 *
		 *	@return 	void
		 */
		private static function answer( array &$appData, array &$request, ?int $template, bool $written = false ): void {

			$answer = Template::answer( $appData, $template );

			if( $answer === null )
				\Nino\Http::fail( $request, 503, $written === true ? 'the standard plan was saved, and the type of the exercises cannot be read' : 'the type of the exercises cannot be read', $written === true ? 'crm_exercises_template_type_saved' : 'crm_exercises_type' );
			elseif( $template !== null && $answer['template'] === null )
				\Nino\Http::fail( $request, 404, 'there is no such standard plan', 'crm_exercises_template', [], 'template' );
			else
				\Nino\Http::ok( $request, $answer );
		}

		/**
		 *	The standard plan an action names: its id, and there
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		array 		$data
		 *
		 *	@return 	int|null									Null once the answer is written: 400 (no id) or 404
		 */
		private static function template( array &$appData, array &$request, array $data ): ?int {

			$id = Endpoint::id( $request, $data, 'crm_exercises_template_id', 'template' );

			if( $id === null )
				return null;

			if( Template::row( $appData, $id ) === null ) {
				\Nino\Http::fail( $request, 404, 'there is no such standard plan', 'crm_exercises_template', [], 'template' );

				return null;
			}

			return $id;
		}

		/**
		 *	The state the window read
		 *
		 *	@param		array 		&$request
		 *	@param		array 		$data
		 *
		 *	@return 	string|null								Null after the 400 where it is missing
		 */
		private static function was( array &$request, array $data ): ?string {

			if( is_string( $data['was'] ?? null ) === false ) {
				\Nino\Http::fail( $request, 400, 'the state of the standard plan as the window read it is missing', 'crm_exercises_template_was', [], 'was' );

				return null;
			}

			return $data['was'];
		}

		/**
		 *	The five fields of a line as they are saved
		 *
		 *	@param		array 		$data
		 *	@param		array 		&$request
		 *
		 *	@return 	array|null								text, day_offset (int or null), rhythm, times (a whole number), mode and - where the window sent it - exercise; null after the 400 that says what is wrong
		 */
		private static function fields( array $data, array &$request ): ?array {

			// Each of the five is there: the text as text, the distance as a whole number, text or nothing, and the others as text or a whole number
			foreach( [ 'text', 'day_offset', 'rhythm', 'times', 'mode' ] as $field ) {

				$value = $data[$field] ?? null;

				if( array_key_exists( $field, $data ) === false || ( $field === 'day_offset' ? $value !== null && is_string( $value ) === false && is_int( $value ) === false : ( is_string( $value ) === false && ( $field === 'text' || is_int( $value ) === false ) ) ) ) {
					\Nino\Http::fail( $request, 400, 'the field is missing', 'crm_exercises_template_field', [], $field );

					return null;
				}
			}

			$text = Plan::text( $data['text'], Plan::ITEM_TEXT );
			$offset = $data['day_offset'] === null ? '' : (string) $data['day_offset'];
			$rhythm = (string) $data['rhythm'];
			$times = (string) $data['times'];
			$mode = (string) $data['mode'];

			if( $text['problem'] !== '' )
				self::refuseText( $request, $text['problem'] );
			elseif( $offset !== '' && ( preg_match( '/^(?:0|[1-9][0-9]{0,3})$/D', $offset ) !== 1 || (int) $offset > Template::OFFSET ) )
				\Nino\Http::fail( $request, 400, 'the distance is none of the plan', 'crm_exercises_offset', [ Template::OFFSET ], 'day_offset' );
			elseif( isset( Schedule::RHYTHMS[$rhythm] ) === false )
				\Nino\Http::fail( $request, 400, 'the rhythm is once, daily or weekly', 'crm_exercises_rhythm', [], 'rhythm' );
			elseif( $rhythm !== 'once' && $offset === '' )
				\Nino\Http::fail( $request, 400, 'a line that repeats has a distance', 'crm_exercises_template_rhythm_day', [], 'rhythm' );
			elseif( preg_match( '/^(?:0|[1-9][0-9]{0,2})$/D', $times ) !== 1 )
				\Nino\Http::fail( $request, 400, 'the number of times is a whole number from 0 to 999', 'crm_exercises_times', [ Schedule::TIMES ], 'times' );
			elseif( in_array( $mode, Plan::MODES, true ) === false )
				\Nino\Http::fail( $request, 400, 'the mode is check or permanent', 'crm_exercises_mode', [], 'mode' );
			else {
				$fields = [ 'text' => $text['text'], 'day_offset' => $offset === '' ? null : (int) $offset, 'rhythm' => $rhythm, 'times' => (int) $times, 'mode' => $mode ];

				// The exercise of a line is never changed by saving it; the window may name it, and it has to be the one stored: a name is text (it may arrive as a whole number)
				if( array_key_exists( 'exercise', $data ) === true ) {

					if( ( is_string( $data['exercise'] ) === false && is_int( $data['exercise'] ) === false ) || preg_match( Library::ID, (string) $data['exercise'] ) !== 1 ) {
						\Nino\Http::fail( $request, 400, 'the name of the exercise is not valid', 'crm_exercises_exercise', [], 'exercise' );

						return null;
					}

					$fields['exercise'] = (string) $data['exercise'];
				}

				return $fields;
			}

			return null;
		}

		/**
		 *	The answer where a text is none
		 *
		 *	@param		array 		&$request
		 *	@param		string		$problem			text or long
		 *
		 *	@return 	void
		 */
		private static function refuseText( array &$request, string $problem ): void {

			if( $problem === 'long' )
				\Nino\Http::fail( $request, 400, 'the text is too long', 'crm_exercises_text_long', [ Plan::ITEM_TEXT ], 'text' );
			else
				\Nino\Http::fail( $request, 400, 'the text is plain text with line breaks', 'crm_exercises_text', [], 'text' );
		}
	}
}

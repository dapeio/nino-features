<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	use Nino\Modules\Crm\Api as Endpoint;
	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Values;

	/**
	 *	PlanApi		The actions of the plan of a client at the endpoint of the CRM (POST /crm/api), all asking the permission of the CRM first and nothing else - the plan needs no file, so they are there where Files is off: crm-exercises/plan only reads;
	 *							plan-save (view and text of the page), item-add (exercises at the end of the plan), item-save (text, day, rhythm, times and mode of one assignment), item-move (the whole order), item-remove and plan-apply (a standard plan copied to the end)
	 *							write. Each takes `client` (the id) and, where it writes, `was` - the state the window read, plan.changed of an answer. What the answers hold, and what the plan is, is Plan; what a write does inside its transaction, and its order against the deletion of a client, is Items.
	 *
	 *							THE ANSWER of every action that is not refused is the plan as Plan::answer() has it, 200, and so is the body of the 409 crm_exercises_changed - which says that the plan was changed since the window read it, writes nothing and gives the window
	 *							what is stored. A client that is none is the 404 crm_exercises_client, a type of exercises that cannot be read the 503 crm_exercises_type (never "exercise missing", which is said of an assignment, and never "no exercises": nothing is changed then, and
	 *							nothing is read). The refusals of what was posted are 400s with a code of their own and a field: client id, was, view, text, ids, exercise, day, rhythm, times, mode. Of the state of the data: 404 crm_exercises_unknown (the exercise is not there) and
	 *							crm_exercises_item (the client has no such assignment: one of another client is none), 409 crm_exercises_hidden (a hidden exercise is not added), crm_exercises_full (a client has ITEMS assignments at most) and crm_exercises_wiping (a run of the test phase is
	 *							open). A plan that was saved and cannot be answered because the exercises cannot be read any more is the 503 crm_exercises_type_saved.
	 *
	 *							PLAN-APPLY takes `template` (the id of the standard plan), `template_was` (the state of the standard plan as the window read it: Template, the `changed` of the plan in its answer), `start` (Y-m-d; the day the distances of the lines count
	 *							from: required where a line has a distance, ignored but checked where none has) and `was`, and copies the lines to the end of the plan (Items::apply()). The answer is the plan as every other answer has it, and `skipped`: the lines that were not
	 *							copied because their exercise is gone, each with its exercise and text (a standard plan whose lines are all skipped writes nothing). Its refusals: 404 crm_exercises_template (no such standard plan), 409 crm_exercises_template_changed (the
	 *							window saw other lines than would be copied: the body holds `standard`, template and items of the standard plan as it is stored, in the form of Template), 400 crm_exercises_template_was, crm_exercises_start (no start day where a line has a distance,
	 *							or one that is no day), crm_exercises_day (a day of the result is beyond the last day of the plan), crm_exercises_template_empty (the standard plan has no line) and crm_exercises_apply_full (the result would have more than Plan::ITEMS assignments).
	 *							ITEM-ADD takes `exercises`, a list of short names - text or, for a name of digits, a whole number: '00002' and 2 are two exercises, and a name is never turned into a number here - and adds one assignment for each, at the end, with no text, no day,
	 *							the rhythm once and the mode check; a name may stand twice. ITEM-SAVE takes the five fields of the assignment, all of them (text, day - '' for none, rhythm, times, mode): an assignment is saved as a whole. The exercise of an assignment is not
	 *							changed by saving it: `exercise` may be sent and must be the one it has; an exercise that is hidden or gone does not keep an assignment from being saved. ITEM-MOVE takes `ids`, the ids of all the assignments of the client in the new order.
	 *
	 *	@package						Dape/Nino
	 */
	class PlanApi {

		/**	The shape of the id of an assignment	*/
		private const string ID = '/^[1-9][0-9]{0,9}$/D';

		/**
		 *	The actions of the plan
		 *
		 *	@return 	array											action => [ class, method ]
		 */
		public static function actions(): array {

			return [
				'crm-exercises/plan'				=> [ self::class, 'apiPlan' ],
				'crm-exercises/plan-save'		=> [ self::class, 'apiPlanSave' ],
				'crm-exercises/item-add'		=> [ self::class, 'apiItemAdd' ],
				'crm-exercises/item-save'		=> [ self::class, 'apiItemSave' ],
				'crm-exercises/item-move'		=> [ self::class, 'apiItemMove' ],
				'crm-exercises/item-remove'	=> [ self::class, 'apiItemRemove' ],
				'crm-exercises/plan-apply'	=> [ self::class, 'apiPlanApply' ],
			];
		}

		/**
		 *	The actions that only read
		 *
		 *	@return 	array
		 */
		public static function reads(): array {

			return [ 'crm-exercises/plan' ];
		}

		/**
		 *	The plan of a client: client
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiPlan( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$client = self::client( $appData, $request, Values::posted() );

				if( $client === null )
					return;

				$answer = Plan::answer( $appData, $client );

				if( $answer === null ) {
					\Nino\Http::fail( $request, 503, 'the type of the exercises cannot be read', 'crm_exercises_type' );

					return;
				}

				\Nino\Http::ok( $request, $answer );
			}, true );
		}

		/**
		 *	Save the view and the text of the page: client, was, view and text
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiPlanSave( array &$appData, array &$request ): void {

			self::change( $appData, $request, 'Saved the exercise plan of client ', static function( array $data, array &$request ) use ( &$appData ): ?callable {

				$view = Values::string( $data, 'view' );
				$text = Plan::text( $data['text'] ?? null, Plan::PLAN_TEXT );

				if( in_array( $view, Plan::VIEWS, true ) === false ) {
					\Nino\Http::fail( $request, 400, 'the view is list or calendar', 'crm_exercises_view', [], 'view' );

					return null;
				}

				if( $text['problem'] !== '' ) {
					self::refuseText( $request, $text['problem'], Plan::PLAN_TEXT );

					return null;
				}

				return static function( int $client, string $was ) use ( &$appData, $view, $text ): string {

					return Items::savePlan( $appData, $client, $was, $view, $text['text'] );
				};
			} );
		}

		/**
		 *	Add exercises at the end of the plan: client, was and exercises
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiItemAdd( array &$appData, array &$request ): void {

			self::change( $appData, $request, 'Added exercises to the plan of client ', static function( array $data, array &$request ) use ( &$appData ): ?callable {

				$names = [];

				// A name is text; a name of digits may come as a whole number, and is made text here, once. Anything else is no name
				foreach( is_array( $data['exercises'] ?? null ) === true && array_is_list( $data['exercises'] ) === true ? $data['exercises'] : [] as $name )
					$names[] = is_int( $name ) === true || is_string( $name ) === true ? (string) $name : '';

				if( $names === [] || count( $names ) > Plan::ITEMS || array_filter( $names, static fn( string $name ): bool => preg_match( Library::ID, $name ) !== 1 ) !== [] ) {
					\Nino\Http::fail( $request, 400, 'the exercises are a list of names of exercises', 'crm_exercises_names', [ Plan::ITEMS ], 'exercises' );

					return null;
				}

				return static function( int $client, string $was ) use ( &$appData, $names ): string {

					return Items::add( $appData, $client, $was, $names );
				};
			} );
		}

		/**
		 *	Change an assignment: client, was, id, and text, day, rhythm, times and mode
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiItemSave( array &$appData, array &$request ): void {

			self::change( $appData, $request, 'Changed an assignment of the plan of client ', static function( array $data, array &$request ) use ( &$appData ): ?callable {

				$id = Endpoint::id( $request, $data, 'crm_exercises_item_id' );
				$fields = $id === null ? null : self::fields( $data, $request );

				if( $id === null || $fields === null )
					return null;

				return static function( int $client, string $was ) use ( &$appData, $id, $fields ): string {

					return Items::save( $appData, $client, $was, $id, $fields );
				};
			} );
		}

		/**
		 *	Put the assignments in another order: client, was and ids
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiItemMove( array &$appData, array &$request ): void {

			self::change( $appData, $request, 'Put the plan of client ', static function( array $data, array &$request ) use ( &$appData ): ?callable {

				$ids = [];

				foreach( is_array( $data['ids'] ?? null ) === true && array_is_list( $data['ids'] ) === true && count( $data['ids'] ) <= Plan::ITEMS ? $data['ids'] : [ null ] as $id ) {

					$text = is_int( $id ) === true || is_string( $id ) === true ? (string) $id : '';
					$ids[] = preg_match( self::ID, $text ) === 1 ? (int) $text : 0;
				}

				// An empty list is the order of a plan with no assignment: the same rule as any other. What the ids have to be - each assignment of the client once - is decided against the table, in the transaction (Items::move())
				if( in_array( 0, $ids, true ) === true ) {
					\Nino\Http::fail( $request, 400, 'the order is a list of the ids of the assignments', 'crm_exercises_order', [], 'ids' );

					return null;
				}

				return static function( int $client, string $was ) use ( &$appData, $ids ): string {

					return Items::move( $appData, $client, $was, $ids );
				};
			} );
		}

		/**
		 *	Take an assignment out of the plan: client, was and id
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiItemRemove( array &$appData, array &$request ): void {

			self::change( $appData, $request, 'Took an assignment out of the plan of client ', static function( array $data, array &$request ) use ( &$appData ): ?callable {

				$id = Endpoint::id( $request, $data, 'crm_exercises_item_id' );

				if( $id === null )
					return null;

				return static function( int $client, string $was ) use ( &$appData, $id ): string {

					return Items::remove( $appData, $client, $was, $id );
				};
			} );
		}

		/**
		 *	Copy a standard plan to the end of the plan: client, was, template, template_was and start
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiPlanApply( array &$appData, array &$request ): void {

			$skipped = [];

			self::change( $appData, $request, 'Applied a standard plan to the plan of client ', static function( array $data, array &$request ) use ( &$appData, &$skipped ): ?callable {

				$template = Endpoint::id( $request, $data, 'crm_exercises_template_id', 'template' );

				if( $template === null )
					return null;

				if( is_string( $data['template_was'] ?? null ) === false ) {
					\Nino\Http::fail( $request, 400, 'the state of the standard plan as the window read it is missing', 'crm_exercises_template_was', [], 'template_was' );

					return null;
				}

				// The start day is a day of the plan where there is one; where no line has a distance it is not needed, and it is still no day if it is none
				$start = $data['start'] ?? '';

				if( is_string( $start ) === false || ( $start !== '' && Schedule::valid( $start ) === false ) ) {
					\Nino\Http::fail( $request, 400, 'the start day is none of the plan', 'crm_exercises_start', [ substr( Schedule::FIRST, 0, 4 ), substr( Schedule::LAST, 0, 4 ) ], 'start' );

					return null;
				}

				$templateWas = $data['template_was'];

				return static function( int $client, string $was ) use ( &$appData, &$skipped, $template, $templateWas, $start ): string {

					return Items::apply( $appData, $client, $was, $template, $templateWas, $start, $skipped );
				};
			}, $skipped );
		}

		/**
		 *	A way that writes: the permission, the client, the state the window read, what the way checks of its fields, the type that can be read - and then the write, in one transaction of Items - and the answer, which is the plan
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$line					The line of the activity log, ending where the id of the client follows
		 *	@param		callable	$prepare			( array $data, array &$request ): the write, ( int $client, string $was ): string - Items' answer -, or null after it wrote the 400
		 *	@param		array|null	&$skipped			Where the write says which lines it left out (plan-apply), the answer then has them as `skipped`; null for a way that has none
		 *
		 *	@return 	void
		 */
		private static function change( array &$appData, array &$request, string $line, callable $prepare, ?array &$skipped = null ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request, $line, $prepare, &$skipped ): void {

				$data = Values::posted();
				$client = self::client( $appData, $request, $data );

				if( $client === null )
					return;

				if( is_string( $data['was'] ?? null ) === false ) {
					\Nino\Http::fail( $request, 400, 'the state of the plan as the window read it is missing', 'crm_exercises_plan_was', [], 'was' );

					return;
				}

				$write = $prepare( $data, $request );

				if( $write === null )
					return;

				// Nothing is written for exercises that cannot be read: the answer says what the plan is, and the plan is not known
				if( Library::state( $appData ) !== 'ok' ) {
					\Nino\Http::fail( $request, 503, 'the type of the exercises cannot be read', 'crm_exercises_type' );

					return;
				}

				$refused = $write( $client, $data['was'] );

				if( $refused === '' ) {
					Endpoint::made( $appData, $line. $client );
					$answer = Plan::answer( $appData, $client );

					if( $answer === null )
						\Nino\Http::fail( $request, 503, 'the plan was saved, and the type of the exercises cannot be read', 'crm_exercises_type_saved' );
					else
						\Nino\Http::ok( $request, $skipped === null ? $answer : $answer + [ 'skipped' => $skipped ] );

					return;
				}

				self::refuse( $appData, $request, $refused, $client );
			} );
		}

		/**
		 *	The answer to a write that Items refused
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$why					As Items says it
		 *	@param		int				$client
		 *
		 *	@return 	void
		 */
		private static function refuse( array &$appData, array &$request, string $why, int $client ): void {

			match( $why ) {
				'client'		=> \Nino\Http::fail( $request, 404, 'there is no such client', 'crm_exercises_client', [], 'client' ),
				'wiping'		=> \Nino\Http::fail( $request, 409, 'a run of the test phase is not finished', 'crm_exercises_wiping' ),
				'type'			=> \Nino\Http::fail( $request, 503, 'the type of the exercises cannot be read', 'crm_exercises_type' ),
				'unknown'		=> \Nino\Http::fail( $request, 404, 'there is no such exercise', 'crm_exercises_unknown', [], 'exercises' ),
				'hidden'		=> \Nino\Http::fail( $request, 409, 'a hidden exercise is not added to a plan', 'crm_exercises_hidden', [], 'exercises' ),
				'full'			=> \Nino\Http::fail( $request, 409, 'a client has no more assignments than the plan takes', 'crm_exercises_full', [ Plan::ITEMS ] ),
				'item'			=> \Nino\Http::fail( $request, 404, 'the client has no such assignment', 'crm_exercises_item', [], 'id' ),
				'fixed'			=> \Nino\Http::fail( $request, 400, 'the exercise of an assignment is not changed by saving it', 'crm_exercises_exercise_fixed', [], 'exercise' ),
				'order'			=> \Nino\Http::fail( $request, 400, 'the order has to name each assignment of the client once', 'crm_exercises_order', [], 'ids' ),
				'template'	=> \Nino\Http::fail( $request, 404, 'there is no such standard plan', 'crm_exercises_template', [], 'template' ),
				'template_changed' => \Nino\Http::fail( $request, 409, 'the standard plan was changed since it was read', 'crm_exercises_template_changed', [], 'template' ),
				'empty'			=> \Nino\Http::fail( $request, 400, 'the standard plan has no line to add', 'crm_exercises_template_empty', [], 'template' ),
				'start'			=> \Nino\Http::fail( $request, 400, 'a line of the standard plan has a distance, so the plan needs a start day', 'crm_exercises_start', [ substr( Schedule::FIRST, 0, 4 ), substr( Schedule::LAST, 0, 4 ) ], 'start' ),
				'day'				=> \Nino\Http::fail( $request, 400, 'a day of the plan would be beyond the last day of the plan', 'crm_exercises_apply_day', [ Schedule::LAST ], 'start' ),
				'apply_full' => \Nino\Http::fail( $request, 400, 'the plan would have more assignments than it takes', 'crm_exercises_apply_full', [ Plan::ITEMS ], 'template' ),
				default			=> \Nino\Http::fail( $request, 409, 'the plan was changed since it was read', 'crm_exercises_changed' ),
			};

			// The window that lost the race is given what is stored, in the form of every answer of the plan
			if( $why === 'changed' ) {

				$answer = Plan::answer( $appData, $client );

				if( $answer === null )
					\Nino\Http::fail( $request, 503, 'the type of the exercises cannot be read', 'crm_exercises_type' );
				else
					$request['/nino/http/response']['body'] += $answer;
			}

			// ...and so is the window that read other lines of the standard plan than are stored: the plan is as it was, and the standard plan is as it is now
			if( $why === 'template_changed' ) {

				$template = Template::answer( $appData, (int) \Nino\Modules\Crm\Values::posted()['template'] );

				if( $template === null )
					\Nino\Http::fail( $request, 503, 'the type of the exercises cannot be read', 'crm_exercises_type' );
				else
					$request['/nino/http/response']['body']['standard'] = [ 'template' => $template['template'], 'items' => $template['items'] ];
			}
		}

		/**
		 *	The client an action names: its id, and there
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		array 		$data
		 *
		 *	@return 	int|null									Null once the answer is written: 400 (no id) or 404
		 */
		private static function client( array &$appData, array &$request, array $data ): ?int {

			$id = Endpoint::id( $request, $data, 'crm_exercises_client_id', 'client' );

			if( $id === null )
				return null;

			if( Clients::get( $appData, $id ) === null ) {
				\Nino\Http::fail( $request, 404, 'there is no such client', 'crm_exercises_client', [], 'client' );

				return null;
			}

			return $id;
		}

		/**
		 *	The five fields of an assignment as they are saved
		 *
		 *	@param		array 		$data
		 *	@param		array 		&$request
		 *
		 *	@return 	array|null								text, day, rhythm, times (a whole number), mode and - where the window sent it - exercise; null after the 400 that says what is wrong
		 */
		private static function fields( array $data, array &$request ): ?array {

			// Each of the five is there, the text as text and the others as text or a whole number
			foreach( [ 'text', 'day', 'rhythm', 'times', 'mode' ] as $field ) {

				$value = $data[$field] ?? null;

				if( is_string( $value ) === false && ( $field === 'text' || is_int( $value ) === false ) ) {
					\Nino\Http::fail( $request, 400, 'the field is missing', 'crm_exercises_field', [], $field );

					return null;
				}
			}

			$text = Plan::text( $data['text'], Plan::ITEM_TEXT );
			$day = (string) $data['day'];
			$rhythm = (string) $data['rhythm'];
			$times = (string) $data['times'];
			$mode = (string) $data['mode'];

			if( $text['problem'] !== '' )
				self::refuseText( $request, $text['problem'], Plan::ITEM_TEXT );
			elseif( $day !== '' && Schedule::valid( $day ) === false )
				\Nino\Http::fail( $request, 400, 'the day is none of the plan', 'crm_exercises_day', [ substr( Schedule::FIRST, 0, 4 ), substr( Schedule::LAST, 0, 4 ) ], 'day' );
			elseif( isset( Schedule::RHYTHMS[$rhythm] ) === false )
				\Nino\Http::fail( $request, 400, 'the rhythm is once, daily or weekly', 'crm_exercises_rhythm', [], 'rhythm' );
			elseif( $rhythm !== 'once' && $day === '' )
				\Nino\Http::fail( $request, 400, 'an assignment that repeats has a day', 'crm_exercises_rhythm_day', [], 'rhythm' );
			elseif( preg_match( '/^(?:0|[1-9][0-9]{0,2})$/D', $times ) !== 1 )
				\Nino\Http::fail( $request, 400, 'the number of times is a whole number from 0 to 999', 'crm_exercises_times', [ Schedule::TIMES ], 'times' );
			elseif( in_array( $mode, Plan::MODES, true ) === false )
				\Nino\Http::fail( $request, 400, 'the mode is check or permanent', 'crm_exercises_mode', [], 'mode' );
			else {
				$fields = [ 'text' => $text['text'], 'day' => $day, 'rhythm' => $rhythm, 'times' => (int) $times, 'mode' => $mode ];

				// The exercise of an assignment is never changed by saving it; the window may name it, and it has to be the one stored: a name is text (it may arrive as a whole number)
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
		 *	@param		int				$most
		 *
		 *	@return 	void
		 */
		private static function refuseText( array &$request, string $problem, int $most ): void {

			if( $problem === 'long' )
				\Nino\Http::fail( $request, 400, 'the text is too long', 'crm_exercises_text_long', [ $most ], 'text' );
			else
				\Nino\Http::fail( $request, 400, 'the text is plain text with line breaks', 'crm_exercises_text', [], 'text' );
		}
	}
}

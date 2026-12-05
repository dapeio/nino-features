<?php
declare(strict_types=1);

namespace Nino\Modules\Crm {

	/**
	 *	Api		The endpoint of the CRM, POST /crm/api: { "action": "crm-clients/list", "data": { ... } } in, the answer of the method of the action out, with the status, the body, the code, the params and
	 *				the field the workbench gives them. The endpoint asks Values::admit(): the token of the session (the route says csrf; the page sends it in X-CSRF-Token) and a refused one is the 403 with the
	 *				code csrf; no session is the 401 with the code session, a session without MANAGE_PERM the 403, an action the table does not hold the 404 with the code action, a body that is none the 400 with
	 *				the code crm_request. The methods an action reaches read their input as the workbench posts it, from $_POST['data']: the endpoint puts the json it was given there for the length of the call and
	 *				puts back what stood there, and a method reads it with Values::posted(). A method asks Values::permit() first.
	 *
	 *				The table of the actions is entered, not written here: the core enters its own in init() and a package enters the actions it owns with add() - a map action => [ class, method ] and
	 *				the options package (the key of the feature: an action is named by it, <key>/<name>, or by a name that begins with <key>-), files (the actions that take a multipart file), reads (the actions that only read: they
	 *				write nothing a visitor of the site could see, whatever they answer) and needs (the key of one feature that has to be on, else the 409 <key>_off; a second feature is the action's own to ask). No other option is there: an option that is none is
	 *				refused, with a warning, and none of the actions is entered. A line of the activity log is written by the action itself, with made(): the dispatcher puts it into the log after an answer of 200, and a read writes none.
	 *
	 *				The page cache of the site: the kernel drops it only after a post below /_admin that went through, and the CRM writes what the site shows - the texts of the company, the elements, the dates - through this endpoint. So the
	 *				dispatcher drops it (\Nino\Modules\Cache::_invalidate()) after every action that is not entered as a read and was run, whatever it answers - one that answers 409 or 500 may have written before it did - and where php ends in
	 *				the middle of it, from a function of the shutdown. What is turned away before an action is called (the token, the session, the permission of the endpoint, an action that is none, a body that is none, a feature that is off)
	 *				drops nothing, and neither does a read. An action that is not said to read is a write: a package that does not name its reads is dropped after every action, which is the safe side.
	 *
	 *	@package						Dape/Nino
	 */
	class Api {

		/**	The address of the endpoint	*/
		public const string ROUTE = '/crm/api';

		/**	The most nested a body may be: the endpoint takes small objects, never a tree	*/
		public const int DEPTH = 16;

		/**	The actions of the core that only read: the page cache of the site stands after one of them, and is dropped after any other action of the core that goes through	*/
		private const array READS = [ 'crm-clients/list', 'crm-clients/get', 'crm-clients/delete-preview', 'crm-projects/list', 'crm-projects/get', 'crm-projects/shares', 'crm-tasks/list', 'crm-tasks/open', 'crm-logbook/list',
			'crm/settings-get', 'crm/overview', 'crm/notifications', 'crm/status', 'elements/types', 'elements/list', 'elements/get', 'text/keys' ];

		// What the module keeps for the request: the actions entered, the line of the log an action wrote
		private const string REGISTER = './crm/api/actions';
		private const string MADE = './crm/api/made';

		// The shape of the name of an action, and of an id the surface posts
		/**	The key the core enters its own actions under	*/
		public const string CORE = 'crm';

		private const string NAME = '~^[a-z][a-z0-9-]*(?:/[a-z0-9]+(?:-[a-z0-9]+)*)+$~D';
		private const string ID = '/^[1-9][0-9]{0,9}$/D';

		/**
		 *	The route and what answers it, and the actions of the core. Nothing is read or written
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			$appData['/nino/http/routes']['POST:/'. self::ROUTE] = [ 'uri' => self::ROUTE, 'csrf' => true, 'maintenance' => false ];
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/POST:/'. self::ROUTE, [ self::class, 'callbackApi' ] );

			// The core's own actions, each action on its own: one that is refused does not take the others with it. They are the core's whatever order the features start in: a package cannot enter a name of them
			foreach( self::core() as $list )
				foreach( $list as $action => $target )
					self::enter( $appData, [ $action => $target ], [ 'package' => self::CORE, 'reads' => in_array( $action, self::READS, true ) === true ? [ $action ] : [] ] );
		}

		/**
		 *	The actions of the core, by the class that makes them
		 *
		 *	@return 	array											A list of action => [ class, method ] lists
		 */
		private static function core(): array {

			return [ Clients\Api::actions(), Projects\Api::actions(), Tasks\Api::actions(), Logbook\Api::actions(), Settings\Api::actions(), Overview::actions(), Notifications::actions(), Wipe\Api::actions(),
				[ 'crm/status' => [ Admin::class, 'apiStatus' ], 'crm/setup' => [ Admin::class, 'apiSetup' ] ], Values::actions(), Company::actions(), Surface::actions() ];
		}

		/**
		 *	The first words of the names of the actions of the core: crm, crm-clients, elements, text ... A package may not be one of them
		 *
		 *	@return 	array											The words
		 */
		public static function reserved(): array {

			$words = [ self::CORE ];

			foreach( self::core() as $list )
				foreach( array_keys( $list ) as $action )
					$words[] = explode( '/', (string) $action, 2 )[0];

			return array_values( array_unique( $words ) );
		}

		/**
		 *	Enter the actions of a package. The name of an action is the key of the package, a slash and the name of the action (crm-pdf/layout-get); the key is a feature that is on and none of the core's -
		 *	not crm, and not one of the first words of its actions. The core's actions are fixed and are none of this
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$actions			action => [ class, method ], the method ( array &$appData, array &$request ): void
		 *	@param		array 		$opts					package (required), files (a list of the actions that take a file), reads (a list of the actions that only read: the page cache of the site stands after them) and needs (a key of a feature; none)
		 *
		 *	@return 	bool											false, with a warning, where an action is refused - a name that is none, one that is not the package's, one another package has, a package that is not on or is the core's - and none of the list is entered then
		 */
		public static function add( array &$appData, array $actions, array $opts = [] ): bool {

			$package = $opts['package'] ?? null;
			$known = Register::package( $appData, $package );

			if( $known === null ) {

				trigger_error( 'Crm: the actions of a package were refused (package)', E_USER_WARNING );

				return false;
			}

			// A package answers with its own code: the class of a target is the feature's main class or one below it (CrmPdf for crm-pdf), never a panel of the workbench, the kernel or another package
			$space = $known['space'];

			foreach( $actions as $target )
				if( is_array( $target ) === false || is_string( $target[0] ?? null ) === false || ( ltrim( $target[0], '\\' ) !== $space && str_starts_with( ltrim( $target[0], '\\' ), $space. '\\' ) === false ) ) {

					trigger_error( 'Crm: the actions of a package were refused (target)', E_USER_WARNING );

					return false;
				}

			return self::enter( $appData, $actions, $opts );
		}

		/**
		 *	Enter actions: the work of add() and of the core, which names itself
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$actions
		 *	@param		array 		$opts
		 *
		 *	@return 	bool
		 */
		private static function enter( array &$appData, array $actions, array $opts ): bool {

			$package = $opts['package'] ?? null;
			$files = $opts['files'] ?? [];
			$reads = $opts['reads'] ?? [];
			$needs = $opts['needs'] ?? '';

			if( array_diff( array_keys( $opts ), [ 'package', 'files', 'reads', 'needs' ] ) !== [] || Register::word( $package ) === false || is_array( $files ) === false || array_filter( $files, static fn( mixed $file ): bool => is_string( $file ) === false ) !== []
				|| is_array( $reads ) === false || array_filter( $reads, static fn( mixed $read ): bool => is_string( $read ) === false ) !== [] || array_diff( $reads, array_keys( $actions ) ) !== []
				|| is_string( $needs ) === false || ( $needs !== '' && Register::word( $needs ) === false ) || array_diff( $files, array_keys( $actions ) ) !== [] ) {

				trigger_error( 'Crm: the actions of a package were refused (options)', E_USER_WARNING );

				return false;
			}

			$list = [];

			foreach( $actions as $action => $target )
				$list[] = [ 'action' => (string) $action, 'target' => $target, 'package' => $package, 'files' => in_array( $action, $files, true ), 'reads' => in_array( $action, $reads, true ), 'needs' => $needs ];

			return Register::add( $appData, self::REGISTER, 'actions', $list, [
				'id' => 'action',
				'idRule' => self::NAME,
				'fields' => [ 'target' => Register::REQUIRED, 'package' => Register::REQUIRED, 'files' => false, 'reads' => false, 'needs' => '' ],
				'rules' => [ 'target' => static function( mixed $target ) use ( &$appData ): bool { return Register::callable( $appData, $target, 2, [ 0, 1 ] ); } ],
				'refuse' => static function( array $spec ): string {

					return $spec['package'] === self::CORE || explode( '/', (string) $spec['action'], 2 )[0] === $spec['package'] ? '' : 'name';
				},
			] );
		}

		/**
		 *	The actions that are entered
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											action => target, package, panel, files, reads, needs
		 */
		public static function actions( array &$appData ): array {

			return Register::all( $appData, self::REGISTER );
		}

		/**
		 *	A line of the activity log from the request of a package: what happened, never a name, an address or a text of a client. The package does not reach for the workbench for it. The actor is the one the
		 *	kernel finds - the address of the account that is signed in (the device that was kept signed in has its account signed in by the time its line is written), and for a request that has none feature:crm -: the
		 *	caller names nobody. The kernel cleans the line (every control and format character, separator and filler is one blank, a run of blanks is one, trimmed, at most 300
		 *	characters) and writes none for a line that is empty or no UTF-8, where the log is off or where the Logs module is not delivered
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$line					One line
		 *
		 *	@return 	bool											false where no line was written
		 */
		public static function record( array &$appData, string $line ): bool {

			return Values::log( $appData, $line );
		}

		/**
		 *	The line of the activity log of the action that is running: what it did, never a name, an address or a text of a client. Written by the method of the action after it went through, and put into the log by
		 *	the endpoint after an answer of 200 - cleaned by the kernel as record() says
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$line
		 *
		 *	@return 	void
		 */
		public static function made( array &$appData, string $line ): void {

			$appData[self::MADE] = $line;
		}

		/**
		 *	Run an action over the database: a failure of it is a 500 with the code crm_database - except a database that another process holds for longer than the connection waits (Db::occupied(): SQLITE_BUSY, SQLITE_LOCKED), which is a 503 with Retry-After (busy()).
		 *	An action that is not known to have written nothing may have written before the lock stopped it - more than one statement outside a transaction, a read after a commit, a file -, so its answer is crm_busy_unsure, which does not say that nothing was
		 *	changed. Only an action that says $reads, that it only reads, gets crm_busy
		 *
		 *	@param		array 		&$request
		 *	@param		callable	$run
		 *	@param		bool			$reads					That the action writes nothing - it only reads: a held database is then the 503 crm_busy, "nothing was changed"
		 *
		 *	@return 	void
		 */
		public static function run( array &$request, callable $run, bool $reads = false ): void {

			try {
				$run();
			}
			catch( \PDOException $e ) {

				if( Db::occupied( $e ) === true ) {
					self::busy( $request, $reads );

					return;
				}

				\Nino\Http::fail( $request, 500, 'the database failed', 'crm_database' );
			}
		}

		/**
		 *	The answer to a database that another process holds for longer than the connection waits: 503 with the time to wait. crm_busy says that nothing was changed, and the next try may succeed, and is for an action that only reads; crm_busy_unsure
		 *	is for every other, which may have changed something before the lock stopped it
		 *
		 *	@param		array 		&$request
		 *	@param		bool			$reads					That nothing was changed where the lock stopped the action: it only reads, or the lock is the first thing it asks for and nothing was written before it
		 *
		 *	@return 	void
		 */
		public static function busy( array &$request, bool $reads = false ): void {

			\Nino\Http::fail( $request, 503, 'the database is held by another process', $reads === true ? 'crm_busy' : 'crm_busy_unsure' );
			$request['/nino/http/response']['header']['Retry-After'] = '5';
		}

		/**
		 *	The id a post names: a whole number from 1, at most ten digits, as text or as a number
		 *
		 *	@param		array 		&$request
		 *	@param		array 		$data
		 *	@param		string		$code					The code of the 400 for an id that is none
		 *	@param		string		$key
		 *
		 *	@return 	int|null									Null after the 400 that says why
		 */
		public static function id( array &$request, array $data, string $code, string $key = 'id' ): ?int {

			$id = Values::string( $data, $key );

			if( preg_match( self::ID, $id ) !== 1 ) {
				\Nino\Http::fail( $request, 400, 'the id is not valid', $code, [], $key );
				return null;
			}

			return (int) $id;
		}

		/**
		 *	What the listeners of a hook answer, each asked on its own: every one is handed the argument as it is built here, and what it returns, unless that is null, takes the place of its argument. What
		 *	one listener makes of its argument is nothing of the others': a listener whose answer is none takes nothing away from the answer of another. A listener that throws is caught - a warning names the hook and the kind
		 *	of the throwable, never its message - and its answer is none: null stands in its place in the list, so that the caller sees that a listener did not answer and decides, and a caller that asks for a veto
		 *	refuses then (fail closed); a caller that only collects what is offered leaves null out. A return that is neither null nor an array (false, true, a number, a text, an object) is no answer either: the same
		 *	null and a warning that names the hook and the kind of the value, never the value. A return of null is what the kernel's hooks allow - the argument as the listener left it - and stays an answer. The name of the hook is a path of lower case words (/crm/element/check): any other is an InvalidArgumentException, and no
		 *	listener is asked
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$hook
		 *	@param		array 		$args
		 *
		 *	@return 	array											The argument as each listener left it, in the order of the listeners; null for a listener that threw or answered with a value that is no array
		 *
		 *	@throws		\InvalidArgumentException	The hook is no path of lower case words
		 */
		public static function asked( array &$appData, string $hook, array $args ): array {

			if( preg_match( '~^/[a-z0-9]+(?:[/_-][a-z0-9]+)*$~D', $hook ) !== 1 )
				throw new \InvalidArgumentException( 'Crm: the name of a hook is a path of lower case words' );

			$answers = [];

			foreach( \Nino\Callbacks::registered( $appData, $hook ) as $callback ) {

				$own = $args;

				try {
					$returned = call_user_func_array( $callback, [ &$appData, &$own ] );
				}
				catch( \Throwable $e ) {

					if( $e instanceof \Nino\Failure )
						throw $e;

					trigger_error( 'Crm: a listener of '. $hook. ' threw ('. strtok( get_class( $e ), "\0" ). ') and has no answer', E_USER_WARNING );
					$answers[] = null;

					continue;
				}

				// null is the contract of the kernel's hooks: the argument as the listener left it. Any other value that is no array (false, true, a number, a text, an object) is no answer
				if( $returned !== null && is_array( $returned ) === false ) {
					trigger_error( 'Crm: a listener of '. $hook. ' answered with a value of the kind '. gettype( $returned ). ' and has no answer', E_USER_WARNING );
					$answers[] = null;

					continue;
				}

				$answers[] = $returned ?? $own;
			}

			return $answers;
		}

		/**
		 *	POST /crm/api: one action of the table, answered as the workbench answers it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackApi( array &$appData, array &$request ): void {

			$request['/nino/http/response']['header']['Cache-Control'] = 'no-store';

			// The shell of the workbench, which only its own entry point loads, is what the language of the workbench and the note of a type in elements/types ask for and what the packages that read the data of the post the way the workbench does are written against
			if( Values::workbench( $appData ) === false ) {
				\Nino\Http::fail( $request, 500, 'the workbench is not there', 'crm_workbench' );
				return;
			}

			if( Values::admit( $appData, $request ) === false )
				return;

			$actions = self::actions( $appData );
			$type = strtolower( (string) ( $request['/nino/http/request']['header']['Content-Type'] ?? '' ) );

			// A picture larger than the server takes: the token came in the header, so the kernel let it pass, and php dropped the whole form - no field, no action
			if( $_POST === [] && str_starts_with( $type, 'multipart/form-data' ) === true && self::oversized( $request ) === true ) {
				Values::blocked( $request );
				return;
			}

			$body = json_decode( (string) ( $request['/nino/http/request']['body'] ?? '' ), true, self::DEPTH );
			$posted = $_POST;

			// A file comes as a multipart post whose fields php has read already: the action and the data are the fields. Only the actions that take a file are read that way
			if( is_array( $body ) === false && is_string( $posted['action'] ?? null ) === true && ( $actions[$posted['action']]['files'] ?? false ) === true )
				$body = [ 'action' => $posted['action'], 'data' => json_decode( is_string( $posted['data'] ?? null ) === true ? $posted['data'] : '', true, self::DEPTH ) ];

			$action = is_array( $body ) === true && is_string( $body['action'] ?? null ) === true ? $body['action'] : '';

			if( isset( $actions[$action] ) === false ) {
				\Nino\Http::fail( $request, 404, 'unknown action', 'action' );
				return;
			}

			// What is posted for an action is an object (or nothing): a text, a number or a flag in its place is a body that is none, and no action is run on it
			if( array_key_exists( 'data', $body ) === true && is_array( $body['data'] ) === false && $body['data'] !== null ) {
				\Nino\Http::fail( $request, 400, 'the data of the action is no object', 'crm_request', [], 'data' );
				return;
			}

			$needs = (string) $actions[$action]['needs'];

			if( $needs !== '' && \Nino\Modules\Crm::featureOn( $appData, $needs ) === false ) {
				\Nino\Http::fail( $request, 409, 'the feature '. $needs. ' is not active', str_replace( '-', '_', $needs ). '_off' );
				return;
			}

			// What the methods of the panel and of the packages read: the posted action and data, as the workbench posts them (Values::posted() is the way the core and a package that does not need the panel read them) - and what stood there is put back, so that the next call in this process does not see this one's
			$_POST['action'] = $action;
			$_POST['data'] = json_encode( is_array( $body['data'] ?? null ) === true ? $body['data'] : [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR );
			unset( $appData[self::MADE] );

			// An action that is not a read is run with a way out that is the last one: where php ends in the middle of it (a warning, a fatal, the limit of the time - Runtime::handleError() and handleShutdown() end the process with exit()), the
			// line after the call is never reached, and a write that was made stands behind a cache that still holds the old page. A function of the shutdown drops it then, and only then: $keep holds the app data until the drop was made on
			// the normal way, and is none after it. It holds nothing longer than that: the connection to the database is in the app data, and a process that serves more than one request (the suites do) would keep it open
			// (measured with a process of its own that wrote and raised a warning: the next visitor was given the page that was stored before the write)
			$drops = ( $actions[$action]['reads'] ?? false ) !== true;
			$keep = $drops === true ? [ &$appData ] : null;

			if( $drops === true )
				register_shutdown_function( static function() use ( &$keep ): void {
					self::drop( $keep );
				} );

			try {
				[ $class, $method ] = $actions[$action]['target'];
				$class::{$method}( $appData, $request );
			}
			catch( \Throwable $e ) {

				// An action that ends in an exception may have written before it did
				self::drop( $keep );

				throw $e;
			}
			finally {
				$_POST = $posted;
			}

			$line = self::taken( $appData );

			if( self::status( $request ) === 200 && $line !== '' )
				Values::log( $appData, $line );

			self::drop( $keep );
		}

		/**
		 *	Drop the page cache of the site after an action that may have changed what the site shows. The kernel drops it only after a post below /_admin that answered 200 (\Nino\Modules\Cache::callbackOutput()), and what the CRM writes
		 *	through this endpoint - the texts of the company, the elements, the dates - reaches the site through the same pages: without this the site shows the old state until the pages run out, an hour by default. An action that is
		 *	entered as a read leaves the cache as it is, since the surface reads all the time and a cache that every read drops stores nothing. Every other action that was run drops it, whatever it answers: one that answers 409 or
		 *	500 may have written before it did (a date that was saved and could not be read back, a step of a deletion that stopped after the database), and the status says nothing of what stands behind it. Only what is turned away
		 *	before an action is called leaves it (the token, the session, the permission of the endpoint, an action that is none, a body that is none, a feature that is off). Once for a request: the normal way and the function of the
		 *	shutdown share $keep, and what has dropped has emptied it
		 *
		 *	@param		array|null	&$keep				The app data of the request, as the only element of a list; none where the cache was dropped for the request already, or the action is a read
		 *	@param-out		null		$keep				Empty after the call: what has dropped is not dropped a second time
		 *
		 *	@return 	void
		 */
		private static function drop( ?array &$keep ): void {

			if( $keep === null )
				return;

			$appData = &$keep[0];
			$keep = null;
			\Nino\Modules\Cache::_invalidate( $appData );
		}

		/**
		 *	The line of the log an action left in the app data, which is taken out of it
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string
		 */
		private static function taken( array &$appData ): string {

			$line = (string) ( $appData[self::MADE] ?? '' );
			unset( $appData[self::MADE] );

			return $line;
		}

		/**
		 *	The status the request has been answered with so far
		 *
		 *	@param		array 		$request
		 *
		 *	@return 	int
		 */
		private static function status( array $request ): int {

			return (int) ( $request['/nino/http/response']['statusCode'] ?? 0 );
		}

		/**
		 *	Whether the request says it is larger than the server takes (post_max_size): then php has dropped its body and its fields
		 *
		 *	@param		array 		$request
		 *
		 *	@return 	bool
		 */
		private static function oversized( array $request ): bool {

			$length = $request['/nino/http/request']['header']['Content-Length'] ?? '';
			$post = \Nino\Images::limits()['post'];

			return $post > 0 && is_string( $length ) === true && ctype_digit( $length ) === true && (int) $length > $post;
		}
	}
}

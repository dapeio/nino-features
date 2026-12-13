<?php
declare(strict_types=1);

namespace Nino\Modules\Crm {

	/**
	 *	Values		The element types of the CRM and the actions of the screens that edit them - elements/types, list, get, save and delete - answered under the permission of the Elements panel of the
	 *						workbench, with the codes of the CRM in place of the kernel's.
	 *
	 *						All five actions are the public element API of the kernel: \Nino\Elements::readTypes(), readList(), read(), save() and remove() with the data the endpoint decoded (posted()), and the line of the activity
	 *						log is the one the panel writes (line()). These functions make every check of the panel and ask no door, so the guard below is asked before each of them and is the only place that does.
	 *						A save passes the options was and force on as they come (the two windows of the kernel: a field another window changed is a 409 elements_changed, and stored holds the values the file
	 *						has), a delete passes was on as it comes (an element that another window changed since it was read is a 409 elements_delete_changed, with stored, and nothing is deleted), and a delete
	 *						that deleted is a 200 whatever a callback said on the way.
	 *
	 *						types and list are the two actions that add to the public calls: the answer of types is \Nino\Elements::readTypes() in the language of the surface (locale()), cut to the types of the screen of the
	 *						values and with each type the note, what a new element starts with, what the form leaves out and, beside the types, the ones that are missing, the language the screen writes in and the languages of the site;
	 *						the answer of list is \Nino\Elements::readList() with the posted options (the language of the cells, a uri, full), the rows of which say where the text of another language was taken from. The kernel's
	 *						calls ask no door and write no line of the workbench's session: the guard below is asked before them. The endpoint keeps the body it decoded in the field data of the post for the length of a call
	 *						(Api::callbackApi()): posted() reads it, and so do the packages that call \Nino\Admin\Admin::postData() themselves.
	 *
	 *						What the core takes from the kernel's public calls it takes here, in one place each: string() is \Nino\Http::string(), scoped() is \Nino\Auth::scoped(), log() is
	 *						\Nino\Activity::record() under the key of the core, posted() reads the field data itself, and THE GUARD is \Nino\Auth::guard() and deny() with the call for the daily backup that the
	 *						guard leaves to the surface that asks for it: permit(), blocked() and admit() are the one place that asks the kernel's guard for the endpoint (Auth::guard() and deny() are called nowhere else). Other places ask the account something
	 *						of their own and decide something else: Surface::gate() who gets the login or the 403 of a page, Surface\Devices whether a device that stays signed in is let in, Erasure::allowed() and Wipe::ran() whether a run of
	 *						the deletion may begin - they ask of their own because they are calls that do not trust the one who makes them -, and Wipe::permitted() whether the account holds the permission of every panel whose data a run takes
	 *						along, which the actions of the deletion of a client and of the test phase answer with a 403 of their own.
	 *
	 *						The actions are for the element types that were entered with addType() and for no other: the core enters crm-projects (a screen of its own), crm-divisions and crm-phases (the screen of the values), a
	 *						package enters its own. A post that names another type, or none, is refused before the kernel is asked (404 crm_values_type), so that the endpoint never becomes an editor for the
	 *						elements of the site. A refusal of the kernel carries the code of its element API, which coded() turns into the CRM's own or leaves as the kernel sent it, and each of them is pinned by
	 *						a request.
	 *
	 *						Two things the kernel does not know are the core's: a project that a package holds (Projects::holds()) is not deleted and its client does not change while it does, and a phase has a
	 *						key, a title and an order of the shape the screens take. What a package wants of a save is asked with the hook CHECK ('/crm/element/check', [ type, data, refusal ]; a refusal is [
	 *						status 400-499, message, code, params, field ]) and what a new element of a type starts with with the hook START ('/crm/element/start', [ type, defaults, hidden ]).
	 *
	 *	@package						Dape/Nino
	 */
	class Values {

		/**	The permission of the panel: the one the actions ask for	*/
		public const string PERM = '/_admin/elements/manage';

		/**	The hooks a save is checked with and a new element starts with	*/
		public const string CHECK = '/crm/element/check';
		public const string START = '/crm/element/start';

		/**	The types of the core: the projects, which have a screen of their own, and the divisions and the phases, which the screen of the values edits	*/
		public const string PROJECTS = 'crm-projects';
		public const string DIVISIONS = 'crm-divisions';
		public const string PHASES = 'crm-phases';

		// Whether the daily backup was asked for in this request: the state is the request's, in the app data, and admit() begins it anew
		private const string ASKED = './crm/backup/asked';

		// The actions of the panel that are offered, and the method that answers each
		private const array ACTIONS = [ 'elements/types' => 'apiTypes', 'elements/list' => 'apiList', 'elements/get' => 'apiGet', 'elements/save' => 'apiSave', 'elements/delete' => 'apiDelete' ];

		// The types that were entered, and what a save of a project posted for the hook of the project that was made
		private const string REGISTER = './crm/values/types';

		/**
		 *	Make sure the shell of the workbench is loaded: \Nino\Admin\Admin and its Panels are classes of _admin/Admin.php, which declares them and runs nothing. The public entry point does not load it;
		 *	_admin/index.php does. It is asked for the language of the workbench, the words of its texts and the note of a type, and for the packages that call classes of the workbench in their own actions
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool											Whether the classes are there
		 */
		public static function workbench( array &$appData ): bool {

			if( class_exists( '\\Nino\\Admin\\Admin', false ) === true )
				return true;

			$file = \Nino\Filesystem::path( $appData, '/_admin/Admin.php' );

			if( is_file( $file ) === false )
				return false;

			require_once $file;

			return true;
		}

		/**
		 *	The language the workbench speaks in this session, the one the page /crm speaks too: the grip into the workbench is this class's alone, so the surface asks here
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										A locale of the site; its native locale where the workbench cannot be loaded
		 */
		public static function locale( array &$appData ): string {

			return self::workbench( $appData ) === true ? \Nino\Admin\Admin::sessionLocale( $appData ) : \Nino\Locales::getNativeLocale( $appData );
		}

		/**
		 *	THE GUARD, in three methods and nowhere else: the question whether a request may go on, and the answer where it may not. The classes of the core ask permit() first in every action and admit() asks it for the
		 *	endpoint: both ask the guard of the kernel, \Nino\Auth::guard(), write its refusal with \Nino\Auth::deny() and - after the guard has let the request pass, never for one it refused - ask for the daily backup, at the most once for
		 *	a request: one that the guard of the endpoint let pass has asked for it, also where the action then refuses the request for a permission of its own
		 */

		/**
		 *	Whether the account holds the permission for the action that runs: the guard of the kernel refuses a request with no valid token (413 post_too_large or 403 csrf, also on a route that has the token guard off,
		 *	for every method but GET, HEAD and OPTIONS), with no account (401 session) and an account that lacks the permission (403 not_allowed). It writes no line of the log and loads no base texts. A request it let pass
		 *	asks for the daily backup once (Backups::maybeRun(), behind class_exists(): a delivery may drop the module): the first guarded request of a day makes the archive, any other costs the look at the lock files and
		 *	a read of the configuration, and one that a restore holds the lock for does not wait
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$perm
		 *
		 *	@return 	bool											Whether the account holds the permission - the refusal is the answer where not
		 */
		public static function permit( array &$appData, array &$request, string $perm ): bool {

			$refusal = \Nino\Auth::guard( $appData, $request, $perm );

			if( $refusal !== null ) {
				\Nino\Auth::deny( $request, $refusal );

				return false;
			}

			// Once for a request, whatever number of times the guard is asked: the endpoint asks first (admit()), the action asks for the permission of its own as well
			if( ( $appData[self::ASKED] ?? false ) !== true && class_exists( '\\Nino\\Modules\\Backups' ) === true ) {
				$appData[self::ASKED] = true;
				\Nino\Modules\Backups::maybeRun( $appData );
			}

			return true;
		}

		/**
		 *	Answer a request the token guard refused: the 403 csrf, or the 413 post_too_large where the body never arrived
		 *
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function blocked( array &$request ): void {

			\Nino\Auth::deny( $request, \Nino\Auth::blockedRefusal( $request ) );
		}

		/**
		 *	The question of the endpoint before it reads a body: permit() with the permission of the CRM
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	bool											Whether the endpoint goes on; the answer is written where it does not
		 */
		public static function admit( array &$appData, array &$request ): bool {

			unset( $appData[self::ASKED] );

			return self::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM );
		}

		/**
		 *	The data of the action as the workbench posts them: the field data of the post, read as json. The endpoint puts the body it decoded there for the length of the call and puts back what stood
		 *	there; the actions of the panel of the workbench read the same field. Anything that is no object - a field that is no text, a text that is no json, one that is a number - is []
		 *
		 *	@return 	array
		 */
		public static function posted(): array {

			$data = json_decode( is_string( $_POST['data'] ?? null ) === true ? $_POST['data'] : '', true );

			return is_array( $data ) === true ? $data : [];
		}

		/**
		 *	One posted value as a text, never a cast: \Nino\Http::string() - a text is itself, a whole or a decimal number is its text, and an array, a flag, null and a key that is not there are $default.
		 *	Not trimmed
		 *
		 *	@param		array 		$data
		 *	@param		string		$key
		 *	@param		string		$default
		 *
		 *	@return 	string
		 */
		public static function string( array $data, string $key, string $default = '' ): string {

			return \Nino\Http::string( $data, $key, $default );
		}

		/**
		 *	One line of the activity log in the name of the core: the sentence of what was done, with the ids and the numbers of what it was done to, never a name, an address or a text of a client. The actor
		 *	is the one the kernel finds - the address of the account that is signed in, and where nobody is, feature:crm -, and the kernel cleans the line (every control and format character, separator and
		 *	filler is one blank, a run of blanks is one, at most 300 characters) and writes none for a line that is empty or no UTF-8, where the log is off, or where the Logs module is not delivered.
		 *	A package writes its line through Api::record() or Api::made()
		 *
		 *	@internal										For the endpoint, the deletion of a client and the test phase
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$line
		 *
		 *	@return 	bool											Whether the line is in the log
		 */
		public static function log( array &$appData, string $line ): bool {

			return \Nino\Activity::record( $appData, Api::CORE, $line );
		}

		/**
		 *	Whether the account holds a fine permission below a prefix: \Nino\Auth::scoped() - an account that was described in detail for the panel needs the permission itself, any other holds what its door gives
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$prefix
		 *	@param		string		$perm
		 *
		 *	@return 	bool
		 */
		public static function scoped( array &$appData, string $prefix, string $perm ): bool {

			return \Nino\Auth::scoped( $appData, $prefix, $perm );
		}

		/**
		 *	The languages of the texts, each with whether it is on - the list the workbench gives its pickers, read from \Nino\Locales so that it needs no class of the workbench
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											locale and active for each language of the texts
		 */
		public static function locales( array &$appData ): array {

			$locales = [];

			foreach( \Nino\Locales::getTextLocales( $appData ) as $locale )
				$locales[] = [ 'locale' => $locale, 'active' => \Nino\Locales::verifyLocale( $appData, $locale ) ];

			return $locales;
		}

		/**
		 *	A word of the panel's own texts in the language the account works in
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key					[[/_admin/...]]
		 *
		 *	@return 	string										'' where there is none, or the shell is not there
		 */
		public static function word( array &$appData, string $key ): string {

			if( self::workbench( $appData ) === false )
				return '';

			return (string) ( \Nino\Admin\Admin::textFills( $appData, \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/text' ), \Nino\Admin\Admin::sessionLocale( $appData ) )[$key] ?? '' );
		}

		/**
		 *	Enter an element type the actions are for
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$spec					type (an element type: lower case words joined by hyphens), screen (values: the screen of the values edits it and elements/types offers it; own: the type has a screen of its own), rank (the order, 500 by default) and package (the key of the feature that enters it, see Register::package())
		 *
		 *	@return 	bool											false, with a warning, where the description is refused - a type another package has among them - and nothing is entered
		 */
		public static function addType( array &$appData, array $spec ): bool {

			return self::enter( $appData, $spec, false );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		$spec
		 *	@param		bool			$core					The core enters its own types
		 *
		 *	@return 	bool
		 */
		private static function enter( array &$appData, array $spec, bool $core ): bool {

			return Register::add( $appData, self::REGISTER, 'element types', [ $spec ], [
				'id' => 'type',
				'idRule' => static fn( string $type ): bool => Register::word( $type, 60 ),
				'fields' => [ 'screen' => 'values', 'rank' => 500, 'package' => Register::REQUIRED ],
				'rules' => [
					'screen' => static fn( mixed $screen ): bool => in_array( $screen, [ 'values', 'own' ], true ),
					'rank' => static fn( mixed $rank ): bool => is_int( $rank ),
					'package' => Register::packageRule( $appData, $core ),
				],
			] );
		}

		/**
		 *	The types that were entered, by their rank and then the order they were entered in
		 *
		 *	@param		array 		&$appData
		 *	@param		string|null	$screen				Only the types of this screen
		 *
		 *	@return 	array											A list of type names
		 */
		public static function types( array &$appData, ?string $screen = null ): array {

			$types = Register::all( $appData, self::REGISTER );
			uasort( $types, static fn( array $a, array $b ): int => [ $a['rank'], $a[Register::SEQ] ] <=> [ $b['rank'], $b[Register::SEQ] ] );

			return array_map( 'strval', array_keys( array_filter( $types, static fn( array $type ): bool => $screen === null || $type['screen'] === $screen ) ) );
		}

		/**
		 *	The types of the core
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			self::enter( $appData, [ 'type' => self::PROJECTS, 'screen' => 'own', 'rank' => 100, 'package' => Api::CORE ], true );
			self::enter( $appData, [ 'type' => self::DIVISIONS, 'screen' => 'values', 'rank' => 150, 'package' => Api::CORE ], true );
			self::enter( $appData, [ 'type' => self::PHASES, 'screen' => 'values', 'rank' => 200, 'package' => Api::CORE ], true );
		}

		/**
		 *	The actions of the panel the endpoint answers here
		 *
		 *	@return 	array											action => [ class, method ]
		 */
		public static function actions(): array {

			$actions = [];

			foreach( self::ACTIONS as $action => $method )
				$actions[$action] = [ self::class, $method ];

			return $actions;
		}

		/**
		 *	The guard of every action: the permission of the panel first, then the type. The kernel's calls ask no door, so this is the one place the permission of the panel is asked
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	bool											Whether the kernel may be asked
		 */
		private static function guard( array &$appData, array &$request ): bool {

			if( self::permit( $appData, $request, self::PERM ) === false )
				return false;

			if( in_array( self::string( self::posted(), 'type' ), self::types( $appData ), true ) === false ) {
				\Nino\Http::fail( $request, 404, 'these actions are for the element types that were entered', 'crm_values_type' );
				return false;
			}

			return true;
		}

		/**
		 *	The line of the log of a save and a delete, in the words the Elements panel writes it in: Add Element /<type>/<uri> for a new element (a numbered type has no uri yet), Edit Element and Delete Element
		 *
		 *	@param		string		$action
		 *	@param		array 		$data						What was posted
		 *
		 *	@return 	string										'' for any other action
		 */
		private static function line( string $action, array $data ): string {

			$element = self::string( $data, 'type' ). '/'. self::string( $data, 'uri' );

			return match( $action ) {
				'elements/save' => ( ( $data['isNew'] ?? false ) === true ? 'Add Element /' : 'Edit Element /' ). $element,
				'elements/delete' => 'Delete Element /'. $element,
				default => '',
			};
		}

		/**
		 *	The line of the log of a save and a delete that went through
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$request
		 *	@param		string		$action
		 *
		 *	@return 	void
		 */
		private static function logged( array &$appData, array $request, string $action ): void {

			if( (int) ( $request['/nino/http/response']['statusCode'] ?? 0 ) === 200 )
				Api::made( $appData, self::line( $action, self::posted() ) );
		}

		/**
		 *	The refusal of a call of the kernel's element API as the answer: its status, sentence, code, params and field, the fields a callback refused and, for a stamp that is out of date (a save or a delete), the values that are stored
		 *
		 *	@param		array 		&$request
		 *	@param		array 		$refusal					[ ok => false, status, error, code, params, field, fields ] and, for elements_changed and elements_delete_changed, stored
		 *
		 *	@return 	void
		 */
		private static function answered( array &$request, array $refusal ): void {

			\Nino\Http::fail( $request, $refusal['status'], $refusal['error'], $refusal['code'], $refusal['params'], $refusal['field'] );

			if( $refusal['fields'] !== [] )
				$request['/nino/http/response']['body']['fields'] = $refusal['fields'];

			if( isset( $refusal['stored'] ) === true )
				$request['/nino/http/response']['body']['stored'] = $refusal['stored'];
		}

		/**
		 *	The types of the screen of the values with their definition: \Nino\Elements::readTypes() in the language of the surface (locale()) cut to the types of that screen, in their rank, and with each type
		 *	what a new element starts with and what the form leaves out (defaults, hidden), missing - the types of the screen that the project has not -, native, the language the screen writes in, and locales,
		 *	the languages of the site. The fills of a type are an object, so that none is {} and not []
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiTypes( array &$appData, array &$request ): void {

			if( self::permit( $appData, $request, self::PERM ) === false )
				return;

			$read = \Nino\Elements::readTypes( $appData, [ 'locale' => self::locale( $appData ) ] );
			$wanted = self::types( $appData, 'values' );
			$found = [];

			foreach( $read['types'] as $type )
				if( in_array( $type['type'], $wanted, true ) ) {
					$type['fills'] = (object) $type['fills'];
					$found[(string) $type['type']] = $type;
				}

			$types = [];
			$native = \Nino\Locales::getNativeLocale( $appData );
			$fills = \Nino\Html::getFills( $appData, $native );
			$own = \Nino\Admin\Admin::textFills( $appData, \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/text' ), $native );

			// The note of a type is the text the project says for it, or else the panel's own, in the language of the installation: '' where there is none
			foreach( $wanted as $name )
				if( isset( $found[$name] ) === true ) {
					$key = '[[/_admin/elements/type/'. $name. '/hint]]';
					$hint = is_string( $fills[$key] ?? null ) === true && $fills[$key] !== '' ? $fills[$key] : ( $own[$key] ?? '' );
					$types[] = $found[$name] + [ 'hint' => is_string( $hint ) === true ? $hint : '' ] + self::startOf( $appData, $name );
				}

			\Nino\Http::ok( $request, [ 'types' => $types, 'missing' => array_values( array_diff( $wanted, array_keys( $found ) ) ), 'native' => $native, 'locales' => \Nino\Locales::getAvailableLocales( $appData ) ] );
		}

		/**
		 *	What a new element of a type starts with and what the form leaves out, where a package says so through the hook START. Without a listener a form starts empty and hides nothing
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$type
		 *
		 *	@return 	array											defaults (field => value) and hidden (the fields the form does not draw, does not post and does not list)
		 */
		private static function startOf( array &$appData, string $type ): array {

			$start = [ 'defaults' => [], 'hidden' => [] ];

			foreach( Api::asked( $appData, self::START, [ 'type' => $type ] + $start ) as $answer ) {
				$start['defaults'] = array_merge( $start['defaults'], is_array( $answer['defaults'] ?? null ) === true ? $answer['defaults'] : [] );
				$start['hidden'] = array_values( array_unique( array_merge( $start['hidden'], is_array( $answer['hidden'] ?? null ) === true ? array_map( 'strval', array_filter( $answer['hidden'], 'is_string' ) ) : [] ) ) );
			}

			return $start;
		}

		/**
		 *	The elements of a type for a list: \Nino\Elements::readList() with the options the post names - locale, the language of the cells, uri, the one element, and full, every row with what elements/get answers
		 *	for its element - and the answer the screens read: the columns, and the row of an element in the language that was picked or in the one that holds its text, with where each text came from, which is an
		 *	object so that none is {} and not []
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiList( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request ) === false )
				return;

			$data = self::posted();
			$options = [ 'locale' => self::string( $data, 'locale' ), 'full' => $data['full'] ?? false ];

			// The option is there where the post has the key, whatever it holds: a uri that is no text is a refusal of the kernel
			if( array_key_exists( 'uri', $data ) === true )
				$options['uri'] = $data['uri'];

			$list = \Nino\Elements::readList( $appData, self::string( $data, 'type' ), $options );

			if( $list['ok'] === false )
				self::answered( $request, $list );
			else {

				foreach( $list['elements'] as $key => $row )
					$list['elements'][$key]['from'] = (object) $row['from'];

				\Nino\Http::ok( $request, [ 'columns' => $list['columns'], 'elements' => $list['elements'] ] );
			}

			self::coded( $request, false );
		}

		/**
		 *	One element for editing: \Nino\Elements::read()
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiGet( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request ) === false )
				return;

			$data = self::posted();
			$result = \Nino\Elements::read( $appData, self::string( $data, 'type' ), self::string( $data, 'uri' ) );

			if( $result['ok'] === false )
				self::answered( $request, $result );
			else {
				unset( $result['ok'] );
				\Nino\Http::ok( $request, $result );
			}

			self::coded( $request, false );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiSave( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request ) === false || self::projectSaved( $appData, $request ) === false || self::divisionSaved( $appData, $request ) === false || self::phaseSaved( $appData, $request ) === false || self::checked( $appData, $request ) === false )
				return;

			$data = self::posted();
			$isNew = ( $data['isNew'] ?? false ) === true;

			// The values the form was drawn from and the decision to write over what another window stored are the two keys beside the fields, handed on as they came: \Nino\Elements::save() judges their shape
			$options = [ 'new' => $isNew ];

			foreach( [ 'was', 'force' ] as $option )
				if( array_key_exists( $option, $data ) === true )
					$options[$option] = $data[$option];

			$saved = \Nino\Elements::save( $appData, self::string( $data, 'type' ), self::string( $data, 'uri' ), self::string( $data, 'locale' ), is_array( $data['fields'] ?? null ) === true ? $data['fields'] : [], $options );

			if( $saved['ok'] === false )
				self::answered( $request, $saved );
			else {
				unset( $saved['ok'] );
				\Nino\Http::ok( $request, $saved );
			}

			// A project that was made is told to the packages, with what the screen posted for them: a package that refuses takes it back, and the save is none
			if( (int) ( $request['/nino/http/response']['statusCode'] ?? 0 ) === 200 && $isNew === true && self::string( $data, 'type' ) === self::PROJECTS ) {

				$body = $request['/nino/http/response']['body'] ?? null;
				$id = is_array( $body ) === true && is_array( $body['element'] ?? null ) === true ? \Nino\Elements::getElementUriFromUri( (string) ( $body['element']['.uri'] ?? '' ) ) : '';
				$posted = is_array( $data['packages'] ?? null ) === true && array_is_list( $data['packages'] ) === false ? $data['packages'] : [];
				$refusal = null;
				$failure = null;

				// The project is made whole or not at all: its line in the logbook is there, and the packages have been told and none of them broke - else it is taken back and the answer says what failed
				try {
					if( $id !== '' && Db::row( $appData, 'SELECT id FROM logbook WHERE project = :project AND source = :source AND kind = \'project-added\'', [ 'project' => $id, 'source' => Logbook::SOURCE ] ) === null )
						$refusal = [ 'status' => 500, 'message' => 'the logbook of the project could not be written', 'code' => 'crm_database', 'params' => [], 'field' => '' ];
					elseif( $id !== '' )
						$refusal = Projects::tell( $appData, $id, is_string( $data['fields']['client'] ?? null ) === true ? $data['fields']['client'] : '', $posted );
				}
				catch( \Throwable $e ) {

					// A failure of the kernel ends the request, but the project is taken back first, as for a package that broke
					$failure = $e instanceof \Nino\Failure ? $e : null;

					if( $failure === null )
						trigger_error( 'Crm: a package that was told of the project '. $id. ' broke', E_USER_WARNING );

					$refusal = [ 'status' => 500, 'message' => 'the packages could not be told of the project', 'code' => 'crm_database', 'params' => [], 'field' => '' ];
				}

				if( $refusal !== null ) {

					// No right is asked of the account: it was let make the project, and taking it back is no deletion of its own. A project the kernel's remove() refused to delete for want of the right would stay
					\Nino\Elements::deleteElement( $appData, '/'. self::PROJECTS. '/'. $id, '*' );

					try {
						Db::exec( $appData, 'DELETE FROM logbook WHERE project = :project', [ 'project' => $id ] );
					}
					catch( \PDOException $e ) {
						trigger_error( 'Crm: the logbook of the project '. $id. ' could not be cleared', E_USER_WARNING );
					}

					if( $failure !== null )
						throw $failure;

					\Nino\Http::fail( $request, $refusal['status'], $refusal['message'], $refusal['code'], $refusal['params'], $refusal['field'] );
					return;
				}
			}

			self::coded( $request, true );
			self::logged( $appData, $request, 'elements/save' );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiDelete( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request ) === false || self::projectDeleted( $appData, $request ) === false || self::divisionDeleted( $appData, $request ) === false || self::phaseDeleted( $appData, $request ) === false )
				return;

			$id = self::projectId( $appData );

			if( $id === '' ) {
				self::removed( $appData, $request );
				self::coded( $request, true );
				self::logged( $appData, $request, 'elements/delete' );
				return;
			}

			self::deleteProject( $appData, $request, $id );
		}

		/**
		 *	Delete the element the post names: \Nino\Elements::remove(), whose return value decides - an element that is gone is a 200 whatever notice a callback or a hook raised on the way, and one that is not
		 *	there is deleted all the same. The option was is passed on as it came, with no check of its form (the kernel judges it): where another window changed the element since it was read,
		 *	nothing is deleted and the answer is the 409 elements_delete_changed with the element as the file holds it; without was the element is deleted as it is
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		private static function removed( array &$appData, array &$request ): void {

			$data = self::posted();
			$options = [];

			if( array_key_exists( 'was', $data ) === true )
				$options['was'] = $data['was'];

			$result = \Nino\Elements::remove( $appData, self::string( $data, 'type' ), self::string( $data, 'uri' ), $options );

			if( $result['ok'] === false )
				self::answered( $request, $result );
			else
				\Nino\Http::ok( $request );
		}

		/**
		 *	The answer of a delete that the veto of the kernel refused, where a package holds the project or a record names it: a hold or a record that came into being in the window between the question of projectDeleted() and the
		 *	write lock is found by the veto in the writer, whose answer is elements_vetoed. Both are asked once more inside the transaction, and a project that is held is refused as projectDeleted() refuses it - crm_project_held with the
		 *	sentence and the count of the package - and one that a record names as crm_project_records. Any other refusal of the kernel stays as it is, and so does the veto where the question cannot be answered or nothing holds the project and
		 *	no record names it any more: the project is not deleted in any of these cases
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$id
		 *
		 *	@return 	void
		 */
		private static function holding( array &$appData, array &$request, string $id ): void {

			if( (int) ( $request['/nino/http/response']['statusCode'] ?? 0 ) === 200 || ( $request['/nino/http/response']['body']['code'] ?? '' ) !== 'elements_vetoed' )
				return;

			try {
				$hold = Projects::held( $appData, $id, 'delete' );
				$named = $hold === null && Records::namesProject( $appData, $id ) === true;
			}
			catch( \Throwable $e ) {

				// A failure of the kernel ends the request: it is no question that cannot be answered
				if( $e instanceof \Nino\Failure )
					throw $e;

				return;
			}

			if( $hold !== null )
				self::refuse( $request, $hold, 'delete' );
			elseif( $named === true )
				self::recorded( $request );
		}

		/**
		 *	The id of the project the post asks to delete, or '' where it asks for another element
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string
		 */
		private static function projectId( array &$appData ): string {

			$data = self::posted();
			$uri = self::string( $data, 'uri' );

			return self::string( $data, 'type' ) === self::PROJECTS && preg_match( Projects::ID, $uri ) === 1 ? $uri : '';
		}

		/**
		 *	Delete a project: the rows of the core and the element go in one transaction, or - where the commit is held off by a reader - the element goes and the rows stay until they are cleared. The transaction is opened first - where it cannot be (the file is held), the element is not touched and the answer
		 *	is 503 crm_busy, and 500 crm_database where the file fails for another reason -, the rows are deleted, then the element; where the kernel deletes it the transaction is committed and the packages are told (a commit that does not go through twice is 200 with leftover: true and a warning, the project is deleted and sweep() clears its rows), else it is rolled back and the rows are as they were: a refusal of the kernel - a stamp that is out of date (409 elements_delete_changed), a veto -
		 *						changes nothing, tells no package and writes no line of the log, and a veto that is a hold or a record that came into being since the question at the head of the action is answered as the hold or the record (holding())
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$id
		 *
		 *	@return 	void
		 */
		private static function deleteProject( array &$appData, array &$request, string $id ): void {

			try {
				$pdo = Db::pdo( $appData );

				// For the suites: a closure in the app data is told the place before the write lock is asked for, and a process of its own can write there
				$at = $appData['./crm/values/at'] ?? null;

				if( $at instanceof \Closure )
					$at( 'delete' );

				$pdo->exec( 'BEGIN IMMEDIATE' );
			}
			catch( \PDOException $e ) {

				// Nothing is touched yet: a lock that is not let go in time is busy, any other failure - a file that is not the core's or cannot be read, a schema that fails - is the failure of the database as everywhere in the core
				if( Db::occupied( $e ) === true )
					Api::busy( $request, true );
				else
					\Nino\Http::fail( $request, 500, 'the database failed', 'crm_database' );

				return;
			}

			$appData[Projects::DELETING] = $id;

			try {
				Projects::dropRows( $appData, $id );
				self::removed( $appData, $request );
				self::holding( $appData, $request, $id );
				$through = (int) ( $request['/nino/http/response']['statusCode'] ?? 0 ) === 200;
				$committed = $through === false;

				if( $through === false )
					$pdo->exec( 'ROLLBACK' );

				// The commit needs the lock the readers hold off: it is tried for the whole of the wait twice. The element is gone by then, and a commit that does not go through leaves the rows to be cleared
				// (Projects::sweep()) - the answer says the project is deleted
				for( $try = 0; $through === true && $committed === false && $try < 2; $try++ )
					try {
						$pdo->exec( 'COMMIT' );
						$committed = true;
					}
					catch( \PDOException $e ) {
						continue;
					}

				if( $through === true && $committed === false ) {
					$pdo->exec( 'ROLLBACK' );
					unset( $appData[Projects::DELETING] );
					$request['/nino/http/response']['body'] = [ 'ok' => true, 'leftover' => true ];
					trigger_error( 'Crm: the rows of the project '. $id. ' stay until they are cleared', E_USER_WARNING );
					self::logged( $appData, $request, 'elements/delete' );
					return;
				}
			}
			catch( \Throwable $e ) {
				try {
					$pdo->exec( 'ROLLBACK' );
				}
				catch( \PDOException $ignored ) {
				}

				unset( $appData[Projects::DELETING] );

				// A failure of the kernel ends the request, with the rows back as they were: it is no failure of the database
				if( $e instanceof \Nino\Failure )
					throw $e;

				\Nino\Http::fail( $request, 500, 'the database failed', 'crm_database' );
				return;
			}

			unset( $appData[Projects::DELETING] );

			if( $through === true )
				Projects::forgotten( $appData, $id );

			self::coded( $request, true );
			self::logged( $appData, $request, 'elements/delete' );
		}

		/**
		 *	The code of a refusal of the kernel, in the CRM's words: every refusal of the kernel's element API carries a code (elements_*), and this maps it to the code the screens
		 *	translate, with the field it is about where the kernel names none. A refusal with no code (a callback that refused without one) is crm_elements_failed, and a code that is not the kernel's element code is
		 *	left as it is, so that a refusal of a callback keeps its own. Whether the action reads or writes matters for one code only: a type that is none is an element that is not there for a read, and a uri that is
		 *	not valid for a write.
		 *
		 *	Eight codes are the kernel's own on purpose and leave as they came: elements_fields_not_allowed, elements_image_upload, elements_wrong_type, elements_missing_key, elements_value_refused,
		 *	elements_changed, elements_delete_changed and elements_stamp_invalid. The kernel sends the key they are about as the param and the field (elements_changed: the fields as one text and the first of them, and stored, the values the file
		 *	holds; elements_delete_changed: no param and no field, and stored, the element as the file holds it), and the sentence for each of them, in both languages, is in the texts of the Elements panel, which the surface reads (Surface\Texts::all()): a CRM code would say the same. The codes of
		 *	elements/fills and the image actions of the panel (elements_fills_unavailable, elements_image_field) are for actions the endpoint does not offer
		 *
		 *	@param		array 		&$request					The answer
		 *	@param		bool 			$write						Whether the action is a save or a delete (a get and a list read)
		 *
		 *	@return 	void
		 */
		private static function coded( array &$request, bool $write ): void {

			$body = $request['/nino/http/response']['body'] ?? null;

			if( (int) ( $request['/nino/http/response']['statusCode'] ?? 200 ) < 400 || is_array( $body ) === false || is_string( $body['code'] ?? '' ) === false )
				return;

			$kernel = $body['code'] ?? '';

			// The field the kernel does not send for these: the screen says the refusal at the uri (or the language) it is about
			[ $code, $field ] = match( $kernel ) {
				'elements_locale_invalid' => [ 'crm_elements_locale', 'locale' ],
				'elements_uri_invalid' => [ 'crm_elements_uri', 'uri' ],
				'elements_type_unknown' => $write === true ? [ 'crm_elements_uri', 'uri' ] : [ 'crm_elements_unknown', 'uri' ],
				'elements_unknown' => [ 'crm_elements_unknown', 'uri' ],
				'elements_exists' => [ 'crm_elements_exists', 'uri' ],
				'elements_insert_not_allowed', 'elements_delete_not_allowed' => [ 'crm_elements_denied', '' ],
				'elements_reference' => [ 'crm_elements_value', '' ],
				'elements_vetoed' => [ 'crm_elements_vetoed', '' ],
				'elements_save_failed', '' => [ 'crm_elements_failed', '' ],
				default => [ $kernel, '' ],
			};

			if( $code === ( $body['code'] ?? '' ) )
				return;

			$request['/nino/http/response']['body']['code'] = $code;

			if( $field !== '' )
				$request['/nino/http/response']['body']['field'] = $field;
		}

		/**
		 *	What a save of a project must hold to: the client it names is a client, and it is the client it was while a package holds the project. A project that is new gets its number
		 *	from the counter of the type, which is lifted to the start number of the projects first (Projects::lift())
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	bool											Whether the panel may be asked
		 */
		private static function projectSaved( array &$appData, array &$request ): bool {

			$data = self::posted();

			if( self::string( $data, 'type' ) !== self::PROJECTS || is_array( $data['fields'] ?? null ) === false || array_key_exists( 'client', $data['fields'] ) === false )
				return true;

			$number = is_string( $data['fields']['client'] ) === true ? $data['fields']['client'] : '';
			$allowed = false;

			Api::run( $request, static function() use ( &$appData, &$request, $data, $number, &$allowed ): void {

				if( $number === '' || Clients::byNumber( $appData, $number ) === null ) {
					\Nino\Http::fail( $request, 400, 'the client is none', 'crm_project_client_unknown', [], 'client' );
					return;
				}

				$id = self::string( $data, 'uri' );
				$before = ( $data['isNew'] ?? false ) === true ? null : Projects::get( $appData, $id );
				$hold = $before !== null && $before['client'] !== $number ? Projects::held( $appData, $id, 'client' ) : null;

				if( $hold !== null ) {
					self::refuse( $request, $hold, 'client' );
					return;
				}

				if( ( $data['isNew'] ?? false ) === true )
					Projects::lift( $appData );

				$allowed = true;
			}, true );

			return $allowed;
		}

		/**
		 *	What a save of a division must hold to, the same as of a phase: the key of a new one (its uri) is of the form of Projects::PHASE_KEY, a title is one line of sixty characters at most and the order a whole number from 0 to a million.
		 *	The rules are the kernel's vetoes of the type (Divisions::callbackWrite()), which this translates into the codes of the screens
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	bool											Whether the panel may be asked
		 */
		private static function divisionSaved( array &$appData, array &$request ): bool {

			$data = self::posted();

			if( self::string( $data, 'type' ) !== self::DIVISIONS )
				return true;

			if( ( $data['isNew'] ?? false ) === true && preg_match( Projects::PHASE_KEY, self::string( $data, 'uri' ) ) !== 1 ) {
				\Nino\Http::fail( $request, 400, 'the key of a division is lower-case words divided by hyphens', 'crm_division_key', [], 'uri' );
				return false;
			}

			$fields = is_array( $data['fields'] ?? null ) === true ? $data['fields'] : [];

			if( array_key_exists( 'title', $fields ) === true && ( is_string( $fields['title'] ) === false || Projects::phaseTitleOk( $fields['title'] ) === false ) ) {
				\Nino\Http::fail( $request, 400, 'the title of a division is a line of at most sixty characters', 'crm_division_title', [], 'title' );
				return false;
			}

			if( array_key_exists( 'order', $fields ) === true && Projects::phaseOrderOk( $fields['order'] ) === false ) {
				\Nino\Http::fail( $request, 400, 'the order of a division is a whole number from 0 to '. Projects::PHASE_ORDER, 'crm_division_order', [], 'order' );
				return false;
			}

			return true;
		}

		/**
		 *	What a save of a phase must hold to: the key of a new one (its uri) is lower-case words divided by single hyphens, thirty characters at most - the key the rows of the projects hold and the
		 *	pages of a package write into an attribute -, a title is one line of sixty characters at most, the order a whole number from 0 to a million and the division '', a division that is there or the one the phase
		 *	has; a phase that projects of another division are in does not change to a division that does not fit them (409 with the number of those projects). The rules are the kernel's vetoes of the type (Projects::callbackPhaseWrite()), which this translates into the codes of the screens
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	bool											Whether the panel may be asked
		 */
		private static function phaseSaved( array &$appData, array &$request ): bool {

			$data = self::posted();

			if( self::string( $data, 'type' ) !== self::PHASES )
				return true;

			if( ( $data['isNew'] ?? false ) === true && preg_match( Projects::PHASE_KEY, self::string( $data, 'uri' ) ) !== 1 ) {
				\Nino\Http::fail( $request, 400, 'the key of a phase is lower-case words divided by hyphens', 'crm_phase_key', [], 'uri' );
				return false;
			}

			$fields = is_array( $data['fields'] ?? null ) === true ? $data['fields'] : [];

			if( array_key_exists( 'title', $fields ) === true && ( is_string( $fields['title'] ) === false || Projects::phaseTitleOk( $fields['title'] ) === false ) ) {
				\Nino\Http::fail( $request, 400, 'the title of a phase is a line of at most sixty characters', 'crm_phase_title', [], 'title' );
				return false;
			}

			if( array_key_exists( 'order', $fields ) === true && Projects::phaseOrderOk( $fields['order'] ) === false ) {
				\Nino\Http::fail( $request, 400, 'the order of a phase is a whole number from 0 to '. Projects::PHASE_ORDER, 'crm_phase_order', [], 'order' );
				return false;
			}

			if( array_key_exists( 'division', $fields ) === false )
				return true;

			$refused = false;

			Api::run( $request, static function() use ( &$appData, $data, $fields, &$refused ): void {
				$refused = Projects::phaseDivisionRefusal( $appData, self::string( $data, 'uri' ), $fields['division'] );
			}, true );

			// A database that cannot be read has answered with its own refusal
			if( $refused === false )
				return false;

			if( $refused !== null && $refused[0] === 'unknown' ) {
				\Nino\Http::fail( $request, 400, 'there is no such division', 'crm_phase_division_unknown', [], 'division' );
				return false;
			}

			if( $refused !== null ) {
				\Nino\Http::fail( $request, 409, 'projects of another division are in this phase', 'crm_phase_division', [ $refused[1] ], 'division' );
				return false;
			}

			return true;
		}

		/**
		 *	What a save of an element must hold to that a package knows of: the hook CHECK is asked with the type and what was posted, and a refusal it answers is the answer of the endpoint. Without a listener nothing is refused
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	bool											Whether the panel may be asked
		 */
		private static function checked( array &$appData, array &$request ): bool {

			$data = self::posted();

			foreach( Api::asked( $appData, self::CHECK, [ 'type' => self::string( $data, 'type' ), 'data' => $data, 'refusal' => null ] ) as $answer ) {

				// A listener that threw has no answer, and a check that did not answer is no check that passed: the save is refused
				if( $answer === null ) {
					\Nino\Http::fail( $request, 500, 'a package that checks the save broke', 'crm_elements_failed' );

					return false;
				}

				$refusal = $answer['refusal'] ?? null;

				if( is_array( $refusal ) === true && is_int( $refusal['status'] ?? null ) === true && $refusal['status'] >= 400 && $refusal['status'] <= 499 && is_string( $refusal['message'] ?? null ) === true
					&& is_string( $refusal['code'] ?? null ) === true && is_array( $refusal['params'] ?? null ) === true && is_string( $refusal['field'] ?? null ) === true ) {

					\Nino\Http::fail( $request, $refusal['status'], $refusal['message'], $refusal['code'], $refusal['params'], $refusal['field'] );

					return false;
				}
			}

			return true;
		}

		/**
		 *	A division that is in use is not deleted: a client, a project or a phase names its key, or a package says that it does (Divisions::used()). The answer carries the numbers - clients, projects, phases and
		 *	the entries of the packages. A division that cannot be asked about, for a database that cannot be read, stays: the answer is the one of the actions that find the database held
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	bool											Whether the panel may be asked
		 */
		private static function divisionDeleted( array &$appData, array &$request ): bool {

			$data = self::posted();

			if( self::string( $data, 'type' ) !== self::DIVISIONS )
				return true;

			$used = null;

			Api::run( $request, static function() use ( &$appData, $data, &$used ): void {
				$used = Divisions::used( $appData, self::string( $data, 'uri' ) );
			}, true );

			if( $used === null )
				return false;

			if( $used['used'] === true ) {
				\Nino\Http::fail( $request, 409, 'the division is in use', 'crm_division_used', [ $used['clients'], $used['projects'], $used['phases'], $used['other'] ] );
				return false;
			}

			return true;
		}

		/**
		 *	A phase that a project is in is not deleted: the row of the project holds its key, and the project would be in a phase nobody can name. The answer carries the number of the projects
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	bool											Whether the panel may be asked
		 */
		private static function phaseDeleted( array &$appData, array &$request ): bool {

			$data = self::posted();

			if( self::string( $data, 'type' ) !== self::PHASES )
				return true;

			$count = null;

			Api::run( $request, static function() use ( &$appData, $data, &$count ): void {
				$count = Projects::inPhase( $appData, self::string( $data, 'uri' ) );
			}, true );

			if( $count === null )
				return false;

			if( $count > 0 ) {
				\Nino\Http::fail( $request, 409, 'projects are in this phase', 'crm_phase_used', [ $count ] );
				return false;
			}

			return true;
		}

		/**
		 *	A project that a package holds is not deleted, and neither is one a record of the evidence names: what names it would name a project nobody can find
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	bool											Whether the panel may be asked
		 */
		private static function projectDeleted( array &$appData, array &$request ): bool {

			$data = self::posted();

			if( self::string( $data, 'type' ) !== self::PROJECTS )
				return true;

			$hold = null;
			$asked = false;
			$named = false;

			Api::run( $request, static function() use ( &$appData, $data, &$hold, &$asked, &$named ): void {
				$uri = self::string( $data, 'uri' );
				$hold = Projects::held( $appData, $uri, 'delete' );
				$asked = true;
				$named = Records::namesProject( $appData, $uri );
			}, true );

			if( $asked === false )
				return false;

			if( $hold !== null ) {
				self::refuse( $request, $hold, 'delete' );
				return false;
			}

			if( $named === true ) {
				self::recorded( $request );
				return false;
			}

			return true;
		}

		/**
		 *	The refusal of a delete of a project that a record of the evidence names
		 *
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		private static function recorded( array &$request ): void {

			\Nino\Http::fail( $request, 409, 'a record of the evidence names this project', 'crm_project_records' );
		}

		/**
		 *	The refusal of a change of a project that a package holds: 409, the sentence of the hold, and the code the hold brings (delete_code, client_code), else the code of the change with the key of the
		 *	package and the count as params
		 *
		 *	@param		array 		&$request
		 *	@param		array 		$hold					As Projects::holds() has an entry
		 *	@param		string		$change				delete or client
		 *
		 *	@return 	void
		 */
		private static function refuse( array &$request, array $hold, string $change ): void {

			$own = (string) $hold[$change. '_code'];
			$code = $own !== '' ? $own : ( $change === 'client' ? 'crm_project_client_held' : 'crm_project_held' );
			$params = $own !== '' ? [ $hold['count'] ] : [ $hold['key'], $hold['count'] ];

			if( $change === 'client' )
				\Nino\Http::fail( $request, 409, $hold['why'], $code, $params, 'client' );
			else
				\Nino\Http::fail( $request, 409, $hold['why'], $code, $params );
		}
	}
}

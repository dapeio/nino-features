<?php
declare(strict_types=1);

namespace Nino\Modules {

	/**
	 *	Nino features					A list of blocks for the Dashboard of the workbench, kept for each
	 *												role: a tile of the Dashboard's offer, a row of actions that open
	 *												a screen of the workbench, or a note in the words of the
	 *												administrator. This class is the store: it reads the lists
	 *												(blocks()), writes the list of one role (save()) and says which
	 *												role the signed-in account has (roleOf()). It draws nothing and
	 *												registers nothing
	 *
	 *												The lists are one file, STORAGE, which the manifest names under
	 *												`data` so that a backup carries it. It is a .php file: a restore
	 *												puts back the php files under data/ through the lock of the
	 *												writers, and any other file without it. The file is
	 *												[ 'version' => 1, 'roles' => [ <role id> => [ block, ... ] ] ]
	 *												and a block is one of
	 *
	 *												[ 'art' => 'tile', 'tile' => '<source>:<key>', 'options' => [ ... ], 'words' => [ 'action' => <word> ] ]
	 *												[ 'art' => 'actions', 'items' => [ [ 'word', 'panel', 'tab' | null, 'parts' ], ... ] ]
	 *												[ 'art' => 'note', 'text' => <text> ]
	 *
	 *												A role is named by its id (see \Nino\Modules\Users\Roles::all()), the
	 *												one thing of a role that stays: renaming a role changes its label
	 *												only, and a role that was deleted and made anew under the same id
	 *												has the list of the old one, because nothing the kernel keeps
	 *												tells the two apart. An address of an action is its parts - panel,
	 *												tab, parts - and never a string that is followed as it stands
	 */
	class RoleDashboard {

		// The file the lists are kept in, under data/ so that the backup carries it
		public const string STORAGE = '/data/pages.php';

		// The form of the file; a file of another version is read as if it held nothing and is never written to
		public const int VERSION = 1;

		// The kinds of block
		public const string TILE 		= 'tile';
		public const string ACTIONS = 'actions';
		public const string NOTE 		= 'note';

		// What a list holds, at most: blocks of a role, actions of a block, characters of a word of the administrator
		// (the label of an action and the word a tile shows in the place of its own), characters of a note, parts of an
		// address and characters of one part. An actions block holds at least one action
		public const int MAX_BLOCKS 	= 12;
		public const int MAX_ACTIONS 	= 6;
		public const int MAX_WORD 		= 40;
		public const int MAX_NOTE 		= 280;
		public const int MAX_PARTS 		= 8;
		public const int MAX_PART 		= 200;

		// The view of the Dashboard this feature gives: its name, and the key of its label
		public const string VIEW 			= 'redaktion';
		public const string VIEW_LABEL = '/_admin/role-dashboard/view/label';

		// The longest name of a tile, as the Dashboard takes it (\Nino\Modules\Dashboard\Admin::NAME)
		private const int MAX_TILE = 200;

		// The words of a tile that the administrator may set, by name
		private const array WORDS = [ 'action' ];

		// How deep the options of a tile may go, and how long they may be as JSON: a list is read whole whenever a role's blocks are asked for
		private const int OPTION_DEPTH = 4;
		public const int MAX_OPTIONS = 2000;

		// Why save() refused - the answer of save() where it is not true. The panel that calls it says each in its own words
		public const string REFUSED_ROLE 		= 'role';
		public const string REFUSED_BLOCKS 	= 'blocks';
		public const string REFUSED_FILE 		= 'file';
		public const string REFUSED_WRITE 	= 'write';

		/**
		 *	The callback of the Dashboard's views, registered as a string: a kernel before the views of the
		 *	Dashboard has no \Nino\Modules\Dashboard\Admin::VIEWS, and naming the constant throws there. Such a
		 *	kernel never fires it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {
			\Nino\Callbacks::registerCallback( $appData, '/nino/admin/dashboard/views', [ self::class, 'views' ] );
		}

		public static function adminPanels( array &$appData ): array {
			return [ \Nino\Modules\RoleDashboard\Admin::class ];
		}

		/**
		 *	The callback of the Dashboard's views: the page of the role of the account, as the first view. There is
		 *	none - and the Dashboard is as it is without the feature - for an account that has no role, for a role with
		 *	no list, for a list of which nothing is left for the account (see page()), and where another feature gave a
		 *	view already (the Dashboard keeps one view of a feature and names the second in a warning)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$views				(reference) The views so far, name => { label, data }
		 *
		 *	@return 	array										The views, the page among them where there is one
		 */
		public static function views( array &$appData, array &$views ): array {

			if( $views !== [] )
				return $views;

			$role = self::roleOf( $appData );
			$page = $role === null ? [] : self::page( $appData, $role );

			if( $page !== [] )
				$views[self::VIEW] = [ 'label' => self::VIEW_LABEL, 'data' => [ 'blocks' => $page ] ];

			return $views;
		}

		/**
		 *	What the page of a role shows to the account that asks: the blocks of its list that the account may see, in the
		 *	order of the list, each as it is drawn:
		 *
		 *	{ art: 'tile', tile: <the tile as the Dashboard collects it> }
		 *	{ art: 'actions', items: [ { word, address }, ... ] }
		 *	{ art: 'note', text }
		 *
		 *	A tile is read with the rights of this account (\Nino\Modules\Dashboard\Admin::tiles()): one that the account may not
		 *	see, one that the offer does not know and one that the time of the collector left out are not there, and no
		 *	block stands in their place. The list is the role's, the data the account's. A tile that stands twice in a list
		 *	is shown once, with the options of its first place: the collector reads a name once. The word of a tile for its
		 *	action is set as its label, as text - blocks() lets no word through that the workbench would read as a key.
		 *	An action is there where its panel exists and the account may open the screen it names (see _address()), its
		 *	address written by \Nino\AdminAddress::of(); a block with no action left is not there, and a note always is.
		 *	So the page holds anything at all of a list - a note alone is a page - or nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$role					The id of a role
		 *
		 *	@return 	array										[ block, ... ]; empty where there is nothing to show
		 */
		public static function page( array &$appData, string $role ): array {

			$blocks = self::blocks( $appData, $role );
			$asked 	= [];

			foreach( $blocks as $block )
				if( $block['art'] === self::TILE && array_key_exists( $block['tile'], $asked ) === false )
					$asked[$block['tile']] = [ 'name' => $block['tile'], 'options' => $block['options'] ];

			$tiles = $asked === [] ? [] : \Nino\Modules\Dashboard\Admin::tiles( $appData, array_values( $asked ) );
			$page 	= [];

			foreach( $blocks as $block ) {

				if( $block['art'] === self::NOTE ) {
					$page[] = [ 'art' => self::NOTE, 'text' => $block['text'] ];
					continue;
				}

				if( $block['art'] === self::ACTIONS ) {

					$items = self::_items( $appData, $block['items'] );

					if( $items !== [] )
						$page[] = [ 'art' => self::ACTIONS, 'items' => $items ];

					continue;
				}

				if( array_key_exists( $block['tile'], $tiles ) === false )
					continue;

				$tile = $tiles[$block['tile']];
				unset( $tiles[$block['tile']] );

				if( is_array( $tile['action'] ?? null ) === true && isset( $block['words']['action'] ) === true )
					$tile['action']['label'] = $block['words']['action'];

				$page[] = [ 'art' => self::TILE, 'tile' => $tile ];
			}

			return $page;
		}

		/**
		 *	The list of blocks of a role, as it is stored, each block in its fixed form. Reading
		 *	changes nothing and never fails: a role that is not there, a role without a list, a
		 *	file that is missing, cannot be read or is of another version answer an empty list.
		 *	A block that is none of the three kinds or breaks a limit, or has an action that does,
		 *	is left out and the rest stays; of more than MAX_BLOCKS blocks the first ones that
		 *	are valid are taken. Whether the Dashboard offers a tile is not asked here: it is
		 *	known only with the account that asks
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$role					The id of a role
		 *
		 *	@return 	array										[ block, ... ]
		 */
		public static function blocks( array &$appData, string $role ): array {

			if( self::_exists( $appData, $role ) === false )
				return [];

			$state = self::_state( $appData );

			if( $state === false || is_array( $state['roles'][$role] ?? null ) === false || array_is_list( $state['roles'][$role] ) === false )
				return [];

			$list = [];

			foreach( $state['roles'][$role] as $block ) {

				$block = self::_block( $block );

				if( $block === null )
					continue;

				$list[] = $block;

				if( count( $list ) === self::MAX_BLOCKS )
					break;
			}

			return $list;
		}

		/**
		 *	Store the list of one role. The whole list is refused where anything in it is wrong -
		 *	nothing is cut to fit - and so is a role the project does not have. An empty list takes
		 *	the entry of the role out of the file. The other roles, the entries of roles the project
		 *	does not have among them, stay exactly as they are; a file that cannot be read or is of another
		 *	version is not written over
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$role					The id of a role
		 *	@param		array 		$blocks				[ block, ... ] as blocks() answers them, or as an administrator wrote them: options may be a list or a map
		 *
		 *	@return 	true|string							true, or why it was refused: one of the REFUSED_ constants
		 */
		public static function save( array &$appData, string $role, array $blocks ): true|string {

			if( self::_exists( $appData, $role ) === false )
				return self::REFUSED_ROLE;

			if( array_is_list( $blocks ) === false || count( $blocks ) > self::MAX_BLOCKS )
				return self::REFUSED_BLOCKS;

			$list = [];

			foreach( $blocks as $block ) {

				$block = self::_block( $block );

				if( $block === null )
					return self::REFUSED_BLOCKS;

				$list[] = $block;
			}

			$refused = null;
			$same 	 = false;

			try {

				$written = \Nino\Filesystem::mutate( $appData, self::STORAGE, static function( mixed $state ) use ( $role, $list, &$refused, &$same ): ?array {

					// A file that is not there is made; one that is there must be the form this class writes
					if( $state === null )
						$state = [ 'version' => self::VERSION, 'roles' => [] ];

					if( is_array( $state ) === false || ( $state['version'] ?? null ) !== self::VERSION || is_array( $state['roles'] ?? null ) === false ) {
						$refused = self::REFUSED_FILE;
						return null;
					}

					$roles = $state['roles'];

					if( $list === [] )
						unset( $roles[$role] );
					else
						$roles[$role] = $list;

					// Nothing to write: no file is made for an empty list, and a list that is stored is not rewritten
					if( $roles === $state['roles'] ) {
						$same = true;
						return null;
					}

					return [ 'version' => self::VERSION, 'roles' => $roles ];
				}, null );
			}
			catch( \Throwable ) {
				// A .php file that does not parse throws when it is read
				return self::REFUSED_FILE;
			}

			if( $written === true || $same === true )
				return true;

			return is_string( $refused ) === true ? $refused : self::REFUSED_WRITE;
		}

		/**
		 *	The role of the account that is signed in
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	string|null							The id of its role; null for a visitor and for an account that has none
		 */
		public static function roleOf( array &$appData ): ?string {

			$current = \Nino\Auth::getCurrentUser( $appData );

			if( $current === false || is_string( $current['role'] ?? null ) === false || $current['role'] === '' )
				return null;

			return $current['role'];
		}

		/**
		 *	The actions of a block that the account may follow, each as { word, address }, in the order of the block;
		 *	one that it may not follow is left out in silence
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$items				The actions as _actions() keeps them
		 *
		 *	@return 	array										[ { word, address }, ... ]
		 */
		private static function _items( array &$appData, array $items ): array {

			$panels = \Nino\Admin\Admin::allPanels( $appData );
			$list 	= [];

			foreach( $items as $item ) {

				$address = self::_address( $appData, $panels, $item );

				if( $address !== null )
					$list[] = [ 'word' => $item['word'], 'address' => $address ];
			}

			return $list;
		}

		/**
		 *	The address of an action for the account that asks, or null. The panel must be one of the registry and no tab
		 *	of another panel, and the account must be allowed to open it - and the tab, where one is named: the right of a
		 *	tab is its own (\Nino\Admin\Admin::mayUse()), which the collector of the Dashboard does not ask of an address
		 *	that it passes on. The tab is named by its name in an address, as the registry has it (addressTab), or by
		 *	the name of the panel for its own screen. The address is written by \Nino\AdminAddress::of(), the one writer
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$panels				The registry of the screens (\Nino\Admin\Admin::allPanels())
		 *	@param		array 		$item					One action as _action() keeps it
		 *
		 *	@return 	string|null
		 */
		private static function _address( array &$appData, array $panels, array $item ): ?string {

			$panel = $panels[$item['panel']] ?? null;

			if( $panel === null || $panel['parent'] !== '' || \Nino\Admin\Admin::mayUse( $appData, $panel ) === false )
				return null;

			$tab = '';

			if( $item['tab'] !== null && $item['tab'] !== $panel['addressTab'] ) {

				$found = null;

				foreach( $panel['tabs'] as $entry )
					if( $entry['addressTab'] === $item['tab'] ) {
						$found = $entry;
						break;
					}

				if( $found === null || \Nino\Admin\Admin::mayUse( $appData, $found ) === false )
					return null;

				$tab = $found['uri'];
			}

			return \Nino\AdminAddress::of( $item['panel'], $item['parts'], $tab );
		}

		/**
		 *	Whether the project has a role of this id
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$role					The id of a role
		 *
		 *	@return 	bool
		 */
		private static function _exists( array &$appData, string $role ): bool {
			return array_key_exists( $role, \Nino\Modules\Users\Roles::all( $appData ) );
		}

		/**
		 *	The file as an array of the form of this class: false where it cannot be read or is another
		 *	version, no roles where it is not there
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array|false							{ version, roles }
		 */
		private static function _state( array &$appData ): array|false {

			try {
				$state = \Nino\Filesystem::getFileContent( $appData, self::STORAGE, null );
			}
			catch( \Throwable ) {
				return false;
			}

			if( $state === null )
				return [ 'version' => self::VERSION, 'roles' => [] ];

			return is_array( $state ) === true && ( $state['version'] ?? null ) === self::VERSION && is_array( $state['roles'] ?? null ) === true ? $state : false;
		}

		/**
		 *	One block in its fixed form
		 *
		 *	@param		mixed		$block
		 *
		 *	@return 	array|null							null where it is none of the three kinds or breaks a limit
		 */
		private static function _block( mixed $block ): ?array {

			if( is_array( $block ) === false )
				return null;

			switch( $block['art'] ?? null ) {

				case self::TILE:
					return self::_tile( $block );

				case self::ACTIONS:
					return self::_actions( $block );

				case self::NOTE:
					return self::_note( $block );
			}

			return null;
		}

		/**
		 *	A tile: the name of one of the Dashboard's offer, its options and the word it shows
		 *	in place of its own
		 *
		 *	@param		array 		$block
		 *
		 *	@return 	array|null							null where it breaks a limit
		 */
		private static function _tile( array $block ): ?array {

			if( array_diff( array_keys( $block ), [ 'art', 'tile', 'options', 'words' ] ) !== [] )
				return null;

			// The name of a tile of the Dashboard: <source>:<key>
			$name 		= $block['tile'] ?? null;
			$options 	= $block['options'] ?? [];
			$words 		= $block['words'] ?? [];

			if( is_string( $name ) === false || strlen( $name ) > self::MAX_TILE || preg_match( '/^[a-z][a-z0-9-]*:[a-z][a-z0-9-]*$/D', $name ) !== 1
				|| is_array( $options ) === false || self::_plain( $options, 1 ) === false || self::_short( $options ) === false || is_array( $words ) === false )
				return null;

			$said = [];

			foreach( $words as $key => $word ) {

				$word = self::_word( $word );

				if( in_array( $key, self::WORDS, true ) === false || $word === null )
					return null;

				$said[$key] = $word;
			}

			return [ 'art' => self::TILE, 'tile' => $name, 'options' => $options, 'words' => $said ];
		}

		/**
		 *	A row of actions: one to MAX_ACTIONS, each as _action() has it
		 *
		 *	@param		array 		$block
		 *
		 *	@return 	array|null							null where one of them is wrong or there are too many or none
		 */
		private static function _actions( array $block ): ?array {

			$items = $block['items'] ?? null;

			if( array_diff( array_keys( $block ), [ 'art', 'items' ] ) !== [] || is_array( $items ) === false || array_is_list( $items ) === false || count( $items ) < 1 || count( $items ) > self::MAX_ACTIONS )
				return null;

			$list = [];

			foreach( $items as $item ) {

				$item = self::_action( $item );

				if( $item === null )
					return null;

				$list[] = $item;
			}

			return [ 'art' => self::ACTIONS, 'items' => $list ];
		}

		/**
		 *	One action: the word it shows and the screen it opens. There is no field for an address;
		 *	the address is made from panel, tab and parts where the action is shown
		 */
		private static function _action( mixed $item ): ?array {

			if( is_array( $item ) === false || array_diff( array_keys( $item ), [ 'word', 'panel', 'tab', 'parts' ] ) !== [] )
				return null;

			$word 	= self::_word( $item['word'] ?? null );
			$panel 	= $item['panel'] ?? null;
			$tab 		= $item['tab'] ?? null;
			$parts 	= $item['parts'] ?? [];

			if( $word === null || self::_slug( $panel ) === false || ( $tab !== null && self::_slug( $tab ) === false )
				|| is_array( $parts ) === false || array_is_list( $parts ) === false || count( $parts ) > self::MAX_PARTS )
				return null;

			foreach( $parts as $part ) {

				// A word of the workbench is the one array a part may be: { word: '@new' }
				if( is_array( $part ) === true ) {

					if( array_keys( $part ) !== [ 'word' ] || is_string( $part['word'] ) === false || preg_match( \Nino\AdminAddress::WORD, $part['word'] ) !== 1 )
						return null;

					continue;
				}

				if( is_string( $part ) === false || preg_match( '/^[^\p{Cc}\x{2028}\x{2029}]{1,'. self::MAX_PART. '}$/Du', $part ) !== 1 )
					return null;
			}

			return [ 'word' => $word, 'panel' => $panel, 'tab' => $tab, 'parts' => $parts ];
		}

		/**
		 *	A note: one text of the administrator
		 *
		 *	@param		array 		$block
		 *
		 *	@return 	array|null
		 */
		private static function _note( array $block ): ?array {

			if( array_diff( array_keys( $block ), [ 'art', 'text' ] ) !== [] )
				return null;

			$text = self::_text( $block['text'] ?? null, self::MAX_NOTE );

			return $text === null ? null : [ 'art' => self::NOTE, 'text' => $text ];
		}

		/**
		 *	A word of the administrator: one line of text, and never one that begins with a slash -
		 *	the workbench reads such a word as the key of one of its own texts
		 *
		 *	@param		mixed		$word
		 *
		 *	@return 	string|null							The word without the spaces around it; null where it is none
		 */
		private static function _word( mixed $word ): ?string {

			$word = self::_text( $word, self::MAX_WORD );

			return $word === null || str_starts_with( $word, '/' ) === true ? null : $word;
		}

		/**
		 *	A text of 1 to $most characters with no control character in it - a line break is one -
		 *	and with the spaces around it taken away
		 *
		 *	@param		mixed		$text
		 *	@param		int			$most
		 *
		 *	@return 	string|null
		 */
		private static function _text( mixed $text, int $most ): ?string {

			if( is_string( $text ) === false || mb_check_encoding( $text, 'UTF-8' ) === false || preg_match( '/[\p{Cc}\x{2028}\x{2029}]/u', $text ) === 1 )
				return null;

			$text = trim( $text, ' ' );

			return $text === '' || mb_strlen( $text ) > $most ? null : $text;
		}

		/**
		 *	Whether a name is a slug of the workbench, 64 characters at most: a panel or a tab
		 *
		 *	@param		mixed		$name
		 *
		 *	@return 	bool
		 */
		private static function _slug( mixed $name ): bool {
			return is_string( $name ) === true && strlen( $name ) <= 64 && preg_match( '/^[a-z][a-z0-9-]*$/D', $name ) === 1;
		}

		/**
		 *	Whether the options are at most MAX_OPTIONS bytes long as JSON. What has no JSON - a
		 *	number that is not finite, a text that is no UTF-8, in a key or a value - is no option
		 *
		 *	@param		array 		$options
		 *
		 *	@return 	bool
		 */
		private static function _short( array $options ): bool {

			$json = json_encode( $options );

			return $json !== false && strlen( $json ) <= self::MAX_OPTIONS;
		}

		/**
		 *	Whether the options of a tile are plain data: lists and maps of strings, numbers, booleans
		 *	and null, not deeper than OPTION_DEPTH
		 *
		 *	@param		array 		$options
		 *	@param		int			$depth
		 *
		 *	@return 	bool
		 */
		private static function _plain( array $options, int $depth ): bool {

			if( $depth > self::OPTION_DEPTH )
				return false;

			foreach( $options as $key => $value ) {

				if( is_array( $value ) === true ? self::_plain( $value, $depth + 1 ) === false : is_scalar( $value ) === false && $value !== null )
					return false;

				if( is_string( $key ) === true && strlen( $key ) > self::MAX_PART )
					return false;
			}

			return true;
		}
	}
}

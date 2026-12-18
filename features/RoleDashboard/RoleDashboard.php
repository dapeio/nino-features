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
	 *												[ 'art' => 'tile', 'tile' => '<source>:<key>', 'options' => [ ... ], 'words' => [ 'action' => <word> ], 'big' => true ]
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
		public const string REFUSED_CHANGED = 'changed';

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
		 *	{ art: 'tile', tile: <the tile as the Dashboard collects it> [, big: true ] }
		 *	{ art: 'actions', items: [ { word, address }, ... ] }
		 *	{ art: 'note', text }
		 *
		 *	A tile is read with the rights of this account (\Nino\Modules\Dashboard\Admin::tiles()): one that the account may not
		 *	see, one that the offer does not know and one that the time of the collector left out are not there, and no
		 *	block stands in their place. The list is the role's, the data the account's. A tile that stands twice in a list
		 *	is shown once, with the options of its first place: the collector reads a name once; so is a tile that stands
		 *	for another (see replacements()) and the one it stands for, and a stored tile that is replaced is read as the tile
		 *	that replaces it - nothing is written for that. The word of a tile for its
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
			return self::draw( $appData, self::blocks( $appData, $role ) );
		}

		/**
		 *	A list as the account that asks sees it, the page of page() for any list: what a role stores, or a draft. Nothing is read
		 *	or written but through the Dashboard, with the rights of the signed-in account
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$blocks				The blocks as blocks() answers them
		 *
		 *	@return 	array										[ block, ... ] as page() describes them
		 */
		public static function draw( array &$appData, array $blocks ): array {

			$page = [];

			foreach( self::_drawn( $appData, $blocks ) as $one )
				if( $one['block'] !== null )
					$page[] = $one['block'];

			return $page;
		}

		/**
		 *	What the page makes of each block of a list, in the order of the list: { block, state, name }. The state is 'shown' (the
		 *	block is on the page as it is in block), 'hidden' (a tile the account may not see, the offer does not know or the time of the
		 *	collector left out: no block), 'twice' (a tile that an earlier block reads) or 'empty' (a row of actions with no action the
		 *	account may follow). name is the tile that is read, where the block is a tile
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$blocks				The blocks as blocks() answers them
		 *
		 *	@return 	array										[ { block, state, name }, ... ]
		 */
		private static function _drawn( array &$appData, array $blocks ): array {

			$asked 	= [];
			$map 		= \Nino\Modules\Dashboard\Admin::replacements( $appData );

			foreach( $blocks as $at => $block )
				if( $block['art'] === self::TILE ) {

					// A tile that another stands in for is the one that stands in for it, as the collector draws it
					$blocks[$at]['tile'] = self::_replacing( $map, $block['tile'] );

					if( array_key_exists( $blocks[$at]['tile'], $asked ) === false )
						$asked[$blocks[$at]['tile']] = [ 'name' => $blocks[$at]['tile'], 'options' => $block['options'] ];
				}

			$tiles = $asked === [] ? [] : \Nino\Modules\Dashboard\Admin::tiles( $appData, array_values( $asked ) );
			$seen	 = [];
			$drawn = [];

			foreach( $blocks as $block ) {

				if( $block['art'] === self::NOTE ) {
					$drawn[] = [ 'block' => [ 'art' => self::NOTE, 'text' => $block['text'] ], 'state' => 'shown', 'name' => '' ];
					continue;
				}

				if( $block['art'] === self::ACTIONS ) {

					$items = self::_items( $appData, $block['items'] );
					$drawn[] = $items === [] ? [ 'block' => null, 'state' => 'empty', 'name' => '' ] : [ 'block' => [ 'art' => self::ACTIONS, 'items' => $items ], 'state' => 'shown', 'name' => '' ];
					continue;
				}

				$name = $block['tile'];

				if( array_key_exists( $name, $seen ) === true ) {
					$drawn[] = [ 'block' => null, 'state' => 'twice', 'name' => $name ];
					continue;
				}

				$seen[$name] = true;

				if( array_key_exists( $name, $tiles ) === false ) {
					$drawn[] = [ 'block' => null, 'state' => 'hidden', 'name' => $name ];
					continue;
				}

				$tile = $tiles[$name];

				if( is_array( $tile['action'] ?? null ) === true && isset( $block['words']['action'] ) === true )
					$tile['action']['label'] = $block['words']['action'];

				$drawn[] = [ 'block' => [ 'art' => self::TILE, 'tile' => $tile ] + ( ( $block['big'] ?? false ) === true ? [ 'big' => true ] : [] ), 'state' => 'shown', 'name' => $name ];
			}

			return $drawn;
		}

		/**
		 *	The preview of a draft list for the signed-in account: what the page of the draft shows the account, block by block, and
		 *	what the role would not see of it. Nothing is written. A tile the account may not see is a place holder with the title the
		 *	catalogue gives it and no data; what the role lacks is told from the permissions of the role alone (the rule of the rail, see
		 *	\Nino\Admin\Admin::mayUseWith()), and never widens what the account sees
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$role					The id of a role of the project
		 *	@param		array 		$blocks				The draft as normalize() answers it
		 *
		 *	@return 	array										[ { art, state, block?, label?, lack: [ { item, area } ] }, ... ] in the order of the draft
		 */
		public static function preview( array &$appData, string $role, array $blocks ): array {

			$drawn		= self::_drawn( $appData, $blocks );
			$panels		= \Nino\Admin\Admin::allPanels( $appData );
			$perms		= \Nino\Modules\Users\Roles::all( $appData )[$role]['perms'] ?? [];
			$perms		= is_array( $perms ) === true ? array_values( array_filter( $perms, 'is_string' ) ) : [];
			$map			= \Nino\Modules\Dashboard\Admin::replacements( $appData );
			$names		= [];

			foreach( \Nino\Modules\Dashboard\Admin::catalogue( $appData ) as $entry )
				$names[$entry['name']] = $entry;

			$list = [];

			foreach( $blocks as $at => $block ) {

				$one		= $drawn[$at];
				$entry	= [ 'art' => $block['art'], 'state' => $one['state'], 'lack' => [] ];

				if( $one['block'] !== null )
					$entry['block'] = $one['block'];

				if( $block['art'] === self::TILE ) {

					$known = $names[ self::_replacing( $map, $block['tile'] ) ] ?? null;

					// The title of a place holder is the catalogue's; a tile it does not have has none, and nothing else of the tile is sent
					if( $one['state'] === 'hidden' )
						$entry['label'] = $known === null ? '' : (string) $known['label'];

					if( $known !== null )
						$entry['lack'] = self::_lacks( $appData, $panels, $perms, $known );
				}
				elseif( $block['art'] === self::ACTIONS )
					foreach( $block['items'] as $item => $action ) {

						$target = self::_target( $panels, $action );

						if( $target === null )
							continue;

						if( \Nino\Admin\Admin::mayUseWith( $appData, $perms, $target['panel'] ) === false )
							$entry['lack'][] = [ 'item' => $item, 'area' => $target['panel']['label'] ];
						elseif( $target['tab'] !== null && \Nino\Admin\Admin::mayUseWith( $appData, $perms, $target['tab'] ) === false )
							$entry['lack'][] = [ 'item' => $item, 'area' => $target['tab']['label'] ];
					}

				$list[] = $entry;
			}

			return $list;
		}

		/**
		 *	What the permissions of a role lack for a tile of the catalogue: the screen it asks, else the permission of the tile
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$panels				allPanels()
		 *	@param		array 		$perms				The permissions of the role
		 *	@param		array 		$tile					An entry of the catalogue
		 *
		 *	@return 	array										[] where the role sees the tile, else [ { item: null, area } ] - the area is the label of the screen the role lacks, a tab by its own label, as a label key of the workbench or as a text
		 */
		private static function _lacks( array &$appData, array $panels, array $perms, array $tile ): array {

			$screen = $tile['panel'] !== '' ? ( $panels[$tile['panel']] ?? null ) : null;

			if( $screen !== null && \Nino\Admin\Admin::mayUseWith( $appData, $perms, $screen ) === false )
				return [ [ 'item' => null, 'area' => $screen['label'] ] ];

			if( $tile['perm'] === '' || \Nino\Admin\Admin::permittedWith( $appData, $perms, $tile['perm'] ) === true )
				return [];

			foreach( $panels as $panel )
				if( $panel['perm'] === $tile['perm'] )
					return [ [ 'item' => null, 'area' => $panel['label'] ] ];

			return [ [ 'item' => null, 'area' => (string) $tile['label'] ] ];
		}

		/**
		 *	The tile a name stands for in the end: the name of the tile that replaces it, and of the one that replaces that
		 *	- a few steps at most, so that a loop in the declarations ends
		 *
		 *	@param		array 		$map					[ replaced name => replacing name ], see \Nino\Modules\Dashboard\Admin::replacements()
		 *	@param		string		$name
		 *
		 *	@return 	string
		 */
		private static function _replacing( array $map, string $name ): string {

			for( $step = 0; $step < 4 && array_key_exists( $name, $map ) === true; $step++ )
				$name = $map[$name];

			return $name;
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
		 *	version is not written over. With a $base the list is written only where the one that is stored is still
		 *	the one that stamp() said - the comparison is made under the lock of the file, so that two requests cannot both pass
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$role					The id of a role
		 *	@param		array 		$blocks				[ block, ... ] as blocks() answers them, or as an administrator wrote them: options may be a list or a map
		 *	@param		string|null	$base				The stamp of the list the new one is made from; null writes over whatever is there
		 *
		 *	@return 	true|string							true, or why it was refused: one of the REFUSED_ constants
		 */
		public static function save( array &$appData, string $role, array $blocks, ?string $base = null ): true|string {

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

				$written = \Nino\Filesystem::mutate( $appData, self::STORAGE, static function( mixed $state ) use ( $role, $list, $base, &$refused, &$same ): ?array {

					// A file that is not there is made; one that is there must be the form this class writes
					if( $state === null )
						$state = [ 'version' => self::VERSION, 'roles' => [] ];

					if( is_array( $state ) === false || ( $state['version'] ?? null ) !== self::VERSION || is_array( $state['roles'] ?? null ) === false ) {
						$refused = self::REFUSED_FILE;
						return null;
					}

					$roles = $state['roles'];

					// Another tab or another person wrote the list of this role since the one this was made from was read
					if( $base !== null && hash_equals( self::stampOf( is_array( $roles[$role] ?? null ) === true ? $roles[$role] : [] ), $base ) === false ) {
						$refused = self::REFUSED_CHANGED;
						return null;
					}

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
		 *	The stamp of a list: what a person who opens a list and the lock of a save compare. It is a hash of the list as it is stored,
		 *	so a list that is written is the stamp it answers, and a role without a list has the stamp of the empty list
		 *
		 *	@param		array 		$list					The blocks of a role as they are stored
		 *
		 *	@return 	string
		 */
		public static function stampOf( array $list ): string {
			return hash( 'sha256', serialize( $list ) );
		}

		/**
		 *	The stamp of the list a role has in the file - of the blocks as they stand there, the ones blocks() leaves out among them
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$role					The id of a role
		 *
		 *	@return 	string|null							null where the file cannot be read or is of another version
		 */
		public static function stamp( array &$appData, string $role ): ?string {

			$state = self::_state( $appData );

			if( $state === false )
				return null;

			return self::stampOf( is_array( $state['roles'][$role] ?? null ) === true ? $state['roles'][$role] : [] );
		}

		/**
		 *	A list as save() would store it: every block in its fixed form
		 *
		 *	@param		mixed		$blocks				As an administrator wrote them
		 *
		 *	@return 	array|null							null where it is no list, holds more than MAX_BLOCKS or has a block that is wrong
		 */
		public static function normalize( mixed $blocks ): ?array {

			if( is_array( $blocks ) === false || array_is_list( $blocks ) === false || count( $blocks ) > self::MAX_BLOCKS )
				return null;

			$list = [];

			foreach( $blocks as $block ) {

				$block = self::_block( $block );

				if( $block === null )
					return null;

				$list[] = $block;
			}

			return $list;
		}

		/**
		 *	What is wrong with a list that an administrator wrote, as a person is told: the first block, and the field of it, that
		 *	is refused - or null for a list that is right. A tile has to be one of the website's catalogue
		 *	(\Nino\Modules\Dashboard\Admin::catalogue()), whatever the account that sets the list up may see, or already be
		 *	in the stored list of this role - a block that the account does not see stays a block it can save - and an action has
		 *	to name a panel, and a tab of it, that the workbench has. The right to see any of them is not asked: it is the right of the
		 *	account that reads the page
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$role					The id of a role
		 *	@param		mixed		$blocks				As an administrator wrote them
		 *
		 *	@return 	array|null							{ code, field, params } - the code of the failure with words in both languages, the field as blocks.<index>[.<field>], what belongs in the sentence
		 */
		public static function problem( array &$appData, string $role, mixed $blocks ): ?array {

			if( is_array( $blocks ) === false || array_is_list( $blocks ) === false || count( $blocks ) > self::MAX_BLOCKS )
				return [ 'code' => 'role_dashboard_blocks', 'field' => 'blocks', 'params' => [ self::MAX_BLOCKS ] ];

			$list = [];

			foreach( $blocks as $at => $block ) {

				$fixed = self::_block( $block );

				if( $fixed === null )
					return self::_fault( $block, $at );

				$list[] = $fixed;
			}

			$known 	= array_column( \Nino\Modules\Dashboard\Admin::catalogue( $appData ), 'name' );
			$stored = array_column( array_filter( self::blocks( $appData, $role ), static fn( array $block ): bool => $block['art'] === self::TILE ), 'tile' );
			$panels = \Nino\Admin\Admin::allPanels( $appData );

			foreach( $list as $at => $block ) {

				if( $block['art'] === self::TILE ) {

					if( in_array( $block['tile'], $known, true ) === false && in_array( $block['tile'], $stored, true ) === false )
						return [ 'code' => 'role_dashboard_tile', 'field' => 'blocks.'. $at. '.tile', 'params' => [] ];

					continue;
				}

				if( $block['art'] === self::ACTIONS )
					foreach( $block['items'] as $item => $action )
						if( self::_target( $panels, $action ) === null )
							return [ 'code' => 'role_dashboard_address', 'field' => 'blocks.'. $at. '.items.'. $item. '.address', 'params' => [] ];
			}

			return null;
		}

		/**
		 *	Where a block that breaks a rule of its form breaks it, by the field the way problem() names it. A block that is no object, or has a
		 *	field that no block of its kind has, or one of a kind that is none, is the block as a whole; the field of a limit is named with
		 *	the limit
		 *
		 *	@param		mixed		$block
		 *	@param		int			$at						The place of the block in the list
		 *
		 *	@return 	array											{ code, field, params }
		 */
		private static function _fault( mixed $block, int $at ): array {

			$of 		= 'blocks.'. $at;
			$whole 	= [ 'code' => 'role_dashboard_block', 'field' => $of, 'params' => [] ];

			if( is_array( $block ) === false )
				return $whole;

			if( ( $block['art'] ?? null ) === self::NOTE && array_diff( array_keys( $block ), [ 'art', 'text' ] ) === [] )
				return [ 'code' => 'role_dashboard_note', 'field' => $of. '.text', 'params' => [ self::MAX_NOTE ] ];

			if( ( $block['art'] ?? null ) === self::TILE && array_diff( array_keys( $block ), [ 'art', 'tile', 'options', 'words', 'big' ] ) === [] ) {

				$name = $block['tile'] ?? null;

				if( is_string( $name ) === false || strlen( $name ) > self::MAX_TILE || preg_match( '/^[a-z][a-z0-9-]*:[a-z][a-z0-9-]*$/D', $name ) !== 1 )
					return [ 'code' => 'role_dashboard_tile', 'field' => $of. '.tile', 'params' => [] ];

				$options = $block['options'] ?? [];

				if( is_array( $options ) === false || self::_plain( $options, 1 ) === false || self::_short( $options ) === false )
					return [ 'code' => 'role_dashboard_option', 'field' => $of. '.options', 'params' => [] ];

				$words = $block['words'] ?? [];

				if( is_array( $words ) === true )
					foreach( $words as $key => $word )
						if( in_array( $key, self::WORDS, true ) === false || self::_word( $word ) === null )
							return [ 'code' => 'role_dashboard_word', 'field' => $of. '.words.'. ( is_string( $key ) === true && in_array( $key, self::WORDS, true ) === true ? $key : 'action' ), 'params' => [ self::MAX_WORD ] ];

				return $whole;
			}

			if( ( $block['art'] ?? null ) === self::ACTIONS && array_diff( array_keys( $block ), [ 'art', 'items' ] ) === [] ) {

				$items = $block['items'] ?? null;

				if( is_array( $items ) === false || array_is_list( $items ) === false || count( $items ) < 1 || count( $items ) > self::MAX_ACTIONS )
					return [ 'code' => 'role_dashboard_items', 'field' => $of. '.items', 'params' => [ self::MAX_ACTIONS ] ];

				foreach( $items as $item => $action ) {

					if( self::_action( $action ) !== null )
						continue;

					$place = $of. '.items.'. $item;

					// An action that is no object, or has a field no action has, is wrong as a whole; else the word is looked at before the address
					if( is_array( $action ) === false || array_diff( array_keys( $action ), [ 'word', 'panel', 'tab', 'parts' ] ) !== [] )
						return [ 'code' => 'role_dashboard_block', 'field' => $place, 'params' => [] ];

					return self::_word( $action['word'] ?? null ) === null
						? [ 'code' => 'role_dashboard_word', 'field' => $place. '.word', 'params' => [ self::MAX_WORD ] ]
						: [ 'code' => 'role_dashboard_address', 'field' => $place. '.address', 'params' => [] ];
				}
			}

			return $whole;
		}

		/**
		 *	The screen an action names, whatever the account may open: the panel of the registry that has no parent, and the tab of it where
		 *	the action names one (the name it has in an address) - or the panel's own screen
		 *
		 *	@param		array 		$panels				The registry of the screens (\Nino\Admin\Admin::allPanels())
		 *	@param		array 		$item					One action as _action() keeps it
		 *
		 *	@return 	array|null								{ panel, tab } - the entries of the registry, tab null for the panel's own screen; null where there is no such screen
		 */
		private static function _target( array $panels, array $item ): ?array {

			$panel = $panels[$item['panel']] ?? null;

			if( $panel === null || $panel['parent'] !== '' )
				return null;

			if( $item['tab'] === null || $item['tab'] === $panel['addressTab'] )
				return [ 'panel' => $panel, 'tab' => null ];

			foreach( $panel['tabs'] as $entry )
				if( $entry['addressTab'] === $item['tab'] )
					return [ 'panel' => $panel, 'tab' => $entry ];

			return null;
		}

		/**
		 *	The address of an action as a person who sets a list up reads it, written by \Nino\AdminAddress::of(), whatever the
		 *	account may open
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$item					One action as _action() keeps it
		 *
		 *	@return 	string|null								null where the workbench has no such screen
		 */
		public static function addressOf( array &$appData, array $item ): ?string {

			$target = self::_target( \Nino\Admin\Admin::allPanels( $appData ), $item );

			return $target === null ? null : \Nino\AdminAddress::of( $item['panel'], $item['parts'], $target['tab'] === null ? '' : $target['tab']['uri'] );
		}

		/**
		 *	The templates of this website: lists a person who sets a page up may start from. "blog" is the tile of the first section of
		 *	Posts with its big action and the latest requests, "website" the latest requests and the quick actions for opening hours,
		 *	pages and the title image. What this website does not have falls out - a tile that is not in the Dashboard's offer, an element
		 *	type that is not there, a screen that is not in the registry - and a template with nothing left is not offered. What a template holds is what
		 *	save() takes: its tiles are in the offer, its actions lead to screens of the registry. The words of the actions are said in the language of the
		 *	session. Reads only; nothing is written
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											id => list of blocks, in the order they are offered
		 */
		public static function templates( array &$appData ): array {

			$known 	= array_column( \Nino\Modules\Dashboard\Admin::catalogue( $appData ), 'name' );
			$panels = \Nino\Admin\Admin::allPanels( $appData );
			$types 	= \Nino\Elements::types( $appData );
			$locale = \Nino\Admin\Admin::sessionLocale( $appData );
			$words 	= [];

			foreach( preg_match( '/^[a-z]{2,3}_[A-Z]{2}$/D', $locale ) === 1 ? [ 'en_US', $locale ] : [ 'en_US' ] as $language ) {

				$file = __DIR__. '/text/'. $language. '.php';
				$said = is_file( $file ) === true ? include $file : [];

				if( is_array( $said ) === true )
					$words = array_merge( $words, array_filter( $said, 'is_string' ) );
			}

			$tile = static function( string $name, bool $big = false ) use ( $known ): array {
				return in_array( $name, $known, true ) === true ? [ array_merge( [ 'art' => self::TILE, 'tile' => $name, 'options' => [], 'words' => [] ], $big === true ? [ 'big' => true ] : [] ) ] : [];
			};

			$posts = array_values( array_filter( $known, static fn( string $name ): bool => str_starts_with( $name, 'posts:' ) ) );

			$items = [];

			foreach( [
				[ 'hours', 'elements', [ 'locations' ] ],
				[ 'pages', 'builder', [] ],
				[ 'image', 'images', [] ],
			] as [ $key, $panel, $parts ] ) {

				$item = [ 'word' => (string) ( $words[ '[[/_admin/role-dashboard/template/action/'. $key. ']]' ] ?? '' ), 'panel' => $panel, 'tab' => null, 'parts' => $parts ];

				if( $parts !== [] && in_array( $parts[0], $types, true ) === false )
					continue;

				$fixed = self::_action( $item );

				if( $fixed !== null && self::_target( $panels, $fixed ) !== null )
					$items[] = $fixed;
			}

			$found = [
				'blog' 		=> array_merge( $posts === [] ? [] : $tile( $posts[0], true ), $tile( 'submissions:latest' ) ),
				'website' => array_merge( $tile( 'submissions:latest' ), $items === [] ? [] : [ [ 'art' => self::ACTIONS, 'items' => $items ] ] ),
			];

			return array_filter( $found, static fn( array $blocks ): bool => $blocks !== [] );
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

			$target = self::_target( $panels, $item );

			if( $target === null || \Nino\Admin\Admin::mayUse( $appData, $target['panel'] ) === false || ( $target['tab'] !== null && \Nino\Admin\Admin::mayUse( $appData, $target['tab'] ) === false ) )
				return null;

			return \Nino\AdminAddress::of( $item['panel'], $item['parts'], $target['tab'] === null ? '' : $target['tab']['uri'] );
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
		 *	A tile: the name of one of the Dashboard's offer, its options, the word it shows
		 *	in place of its own and whether its action is the big one (true or false; only true is kept)
		 *
		 *	@param		array 		$block
		 *
		 *	@return 	array|null							null where it breaks a limit
		 */
		private static function _tile( array $block ): ?array {

			if( array_diff( array_keys( $block ), [ 'art', 'tile', 'options', 'words', 'big' ] ) !== [] )
				return null;

			// The name of a tile of the Dashboard: <source>:<key>
			$name 		= $block['tile'] ?? null;
			$options 	= $block['options'] ?? [];
			$words 		= $block['words'] ?? [];
			$big 			= $block['big'] ?? false;

			if( is_string( $name ) === false || strlen( $name ) > self::MAX_TILE || preg_match( '/^[a-z][a-z0-9-]*:[a-z][a-z0-9-]*$/D', $name ) !== 1
				|| is_array( $options ) === false || self::_plain( $options, 1 ) === false || self::_short( $options ) === false || is_array( $words ) === false || is_bool( $big ) === false )
				return null;

			$said = [];

			foreach( $words as $key => $word ) {

				$word = self::_word( $word );

				if( in_array( $key, self::WORDS, true ) === false || $word === null )
					return null;

				$said[$key] = $word;
			}

			return [ 'art' => self::TILE, 'tile' => $name, 'options' => $options, 'words' => $said ] + ( $big === true ? [ 'big' => true ] : [] );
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

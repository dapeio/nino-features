<?php
declare(strict_types=1);

namespace Nino\Modules\ThemeLab {

	use Nino\Modules\Builder\Custom;
	use Nino\Modules\Builder\Library;
	use Nino\Modules\Builder\Tree;
	use Nino\Modules\Theme;
	use Nino\Modules\Theme\Sources;
	use Nino\Modules\ThemeLab as Feature;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	ThemeLab\BlockPool		The block pool: the blocks of every source - the pool and the themes there are to take from - in one list, each as a tile that is drawn live, and the way a block is taken
	 *
	 *										The pool is the folder pool/<block>/ of this feature - delivered with it, and empty where the folder is not there - and the folder of the same shape in the data of the project, which is
	 *										read as well (the own pool: a block of it has the key of one the feature delivers, it is the one that is listed, marked 'own'). It is never the folder blocks/ of a feature, which
	 *										the kernel lists as blocks of the register: a block of the pool is no block of the project until it is taken. The folder of a block is read as \Nino\Packages::read() reads the folder of
	 *										a theme - a name with a dot, a link and a path that has no form in a theme are left out, the form of a path is \Nino\Packages::shape() - but beneath pool/ and not beneath blocks/:
	 *										Packages::read() reads a folder that is a theme, which pool/ is not, so the paths are put under blocks/<block>/ for the question of their form. Each block goes through
	 *										\Nino\Blocks::validate() with the parts Theme::blockParts() makes of its files, and the one the kernel refuses is listed with the reason.
	 *
	 *										A block of the pool may bring looks and additions, in the form a theme has them: parts/<group>/part.json - the contract, the looks and the additions, no more - and parts/<group>/looks/<component>.<look>.css beside the files of
	 *										the block. They are read, held to the limits, counted, duplicated and packed with the other files of the block, and the kernel checks them as it checks the parts of a theme
	 *										(\Nino\Packages::check() over the files, with a theme.json that is made for it): what it refuses is the reason of the block, which then has no tile and cannot be taken. The tile of a block that has
	 *										looks is drawn with those the working theme has not. Taking the block copies its files below blocks/<key>/ and no part; its looks are offered after it and taken one by one (takeLook(), theme-lab/take
	 *										with the kind pool), and none of them replaces a look the working theme has. The additions - words of \Nino\Components::MODS with tokens, no label and no css - are put to the part.json of the working theme by the take itself, those it lacks (_modFiles()):
	 *										the tile is drawn with them as it is with the looks
	 *
	 *										theme-lab/pool-list lists the sources and every block of every source in one answer - a source is the pool or a theme of Theme::takeSources(), and a block is told by its source (kind and
	 *										key) and its key, never by the key alone, for two sources have blocks of the same key. theme-lab/pool-tile makes the draft of one block for the preview of the kernel (kind
	 *										Feature::TILE): the block alone on a page of the website, drawn in the stylesheet of the working theme, a header at the top of the page and a footer at its foot. The request names the
	 *										source and the key, never a path, and the source and the folder of the block are looked for in what is there. theme-lab/pool-take copies a block into the working theme: of a theme as
	 *										Theme::take() does, of the pool as Theme::takeFolder() does, with the source { theme: theme-lab, name: the block pool, version: the version of the feature }. A request that names forms
	 *										takes those forms alone: a block the working theme has not comes with block.tpl and the forms named, a block of that key it has gets them as variants (takeForms()). Every action asks for
	 *										the right of the panel and for a website that is a theme website; looking and taking change nothing of a source
	 *
	 *										The lab draws the working theme itself with the same actions: theme-lab/pool-tile with the kind and the key WORKING makes the draft of a block - or of one form of it - of the working theme as it is
	 *										stored, with no looks added (the theme has its own), and says the stamp it was drawn on; theme-lab/demo-tile makes the draft of the demo of a group - or of the page - in the stylesheet of the working
	 *										theme as it is stored. Both are drafts of the kind of the tiles of the pool and share its budget (TILES)
	 *
	 *										The blocks the features bring in their folders blocks/<key>/ are offered with the pool in the same answer, as the source FEATURES (features()): every block of every feature that is installed, on or off, in every
	 *										category, each with the feature it belongs to. A feature's block is no block of the pool and none of the website's frames - a frame is a block of the working theme -, and taking it makes a copy of it there, which
	 *										the lab edits and makes the standard form of a frame. They are looked at (pool-tile), taken (pool-take) and duplicated into the own pool (pool-duplicate) as the blocks of the pool are, and are no part of the pool's
	 *										list, count or download. A block that calls a component of a feature that is off is listed with 'missing', and the lab greys it; the looks in its parts/ are offered after it is taken, as those of a block of the pool are
	 *
	 *										The own pool is written by four actions. theme-lab/pool-copy puts the folder of a block of the working theme (Theme::blockFolder()) into it under the key the block has: where the pool
	 *										holds that key - an own block or a delivered one - the request has to say that it knows (over), else the answer is theme-lab_pool_ask with the block that would be replaced and the looks
	 *										the block names that no schema of a component has (the looks of a theme: they are not copied, and the block taken from the pool is shown without them in the standard look), and nothing is written. theme-lab/pool-duplicate puts
	 *										a block of any source into it under a key that is free in the delivered and in the own pool (-2, -3 ...), with the names the request gives, the source the block comes from and a root id of
	 *										its own. theme-lab/pool-remove takes a block of the own pool away, and no block the feature delivers (theme-lab_pool_own): a delivered block of the same key is the block of the pool
	 *										once more. theme-lab/pool-download answers the whole pool - the delivered blocks with the own ones laid over them, and the entries of the look pool the same way (LookPool) - as the file that replaces the folders pool/ and pool-looks/ of this feature in its repository.
	 *										Each block that is written or packed goes through \Nino\Blocks::validate() first. A block is written into a folder with a dot before its key and then renamed to it, so that a reader never
	 *										sees half a block; what a write that was cut off leaves - a folder with a dot - is removed by the next write, except a block that was moved aside to be replaced and whose replacement did
	 *										not arrive, which is put back. The own pool holds at most MOST blocks and what a theme may hold of files and bytes (\Nino\Packages::LIMITS), as the file does; a block over that is refused
	 *										with theme-lab_pool_full. The writes take one lock (LOCK) - the own look pool's as well, which lies beside the own block pool - so that two requests are two writes one after the other. A request names the block by its key, which is checked against the
	 *										folders there are - never a path
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class BlockPool {

		// The kind and the key of the source that is the pool: no theme has the kind
		public const string KIND = 'pool';
		public const string KEY = 'pool';

		// The kind and the key a tile names for the working theme itself, whose blocks are drawn as they are stored. The working theme is no source of Theme::takeSources() - its original is, the theme as it was
		// delivered -, so that a block the lab made or changed has no tile there. Measured on a project: theme-lab/pool-tile of the kind shipped and the key of the working theme answers 404 for a block that only the
		// working theme has, and 200 with the delivered block - not the stored one - for a block both have
		public const string WORKING = 'working';

		// The group whose demo is the tile of the page: the page has none of its own (LookPool draws it the same way)
		private const string PAGE_DEMO = 'section';

		// Where the blocks of the pool are: below the folder of this feature, and in the data of the project
		public const string DELIVERED = '/ThemeLab/pool';
		public const string OWN = '/data/theme-lab/pool';

		// The lock the writes of the own pool and of the own look pool are made under, and what a write leaves while it is on its way: the block that is made, the block that is replaced and the block that is taken away
		public const string LOCK = '/data/theme-lab/pool.lock';
		private const string WORK = '.work-';
		private const string OLD = '.old-';
		private const string GONE = '.gone-';

		// How many features block.json may name under requires, as the kernel takes them
		private const int MAX_REQUIRES = 8;

		// The most blocks of a folder of the pool that a list holds; the others are counted
		public const int MOST = 200;

		// The most drafts of tiles a session holds: two pages of the largest page the view offers (96 tiles), so that a page and the page paged back to keep
		// every draft of their own. Measured with 96 tiles to a page, forward and back: with 48 drafts half of the page lost its drafts and showed blank tiles.
		// The tiles of the blocks and the tiles of the looks of the look pool are drafts of one kind (Feature::TILE) and share them. So do the tiles of the lab - a form of a block of the working theme (WORKING) and the demo of a
		// group (theme-lab/demo-tile) -, which a list of the lab shows under an open window of the pool: the lab and the window are two consumers of one budget and one order, and a screen that asks for a tile with the
		// token it holds renews it (it is the newest) or, where it fell out, gets a new draft. Chosen over a kind of its own for the lab, by measurement: Preview::issue() keeps at most Preview::LIMIT (200) drafts of a
		// kind, so the budget cannot grow beyond what it is, and ThemeLab::request() draws the drafts of the kinds it knows (TILE, BLOCK, KIND) - the page of a token of a kind of its own is none (measured: 404).
		// Measured on a project: 96 drafts of a list of the lab and the first page of 96 of the window are all held (192); the second page of the window takes the 96 of the lab, the oldest, and both pages of
		// the window are held. A list of 24 under the window goes the same way. A list of the lab that stays under a window that pages on has to ask for its drafts once more, with the tokens it holds
		public const int TILES = 192;

		// The most characters of the description of a block that is sent to the screen: the longest a block of the pool or of the features has is 236, and the 120 of a name would cut half of them
		public const int MAX_DESCRIPTION = 240;

		// The folders of a block below its own: the pictures, the variants and the texts
		private const array BELOW = [ 'images', 'variants', 'text' ];

		// The folder of a block that holds its looks and additions in the form of a theme, parts/<group>/part.json, parts/<group>/looks/<component>.<look>.css and, for an addition, tokens in the part.json alone; the part.json of such a part has these keys and no others
		private const string PARTS = 'parts';
		private const array PART_KEYS = [ 'contract', 'looks', 'mods' ];

		/** The most looks one part of a theme has of one component: the limit of the kernel (\Nino\Packages), which holds it private */
		public const int MAX_LOOKS = 8;

		// The name of the pool as a block takes it for its source, in each language the lab has words in
		private const array NAME = [ 'en_US' => 'Block pool', 'de_DE' => 'Blockpool' ];

		// The kind and the key of the second source: the blocks that the features bring in their folders blocks/, those that are on and those that are off (features(), below). It is a kind of its own, so that the pool - its list, its count, its
		// delivered and own blocks - is the pool's alone
		public const string FEATURES = 'features';
		private const array FEATURES_NAME = [ 'en_US' => 'Blocks of features', 'de_DE' => 'Blöcke der Features' ];

		// What the list says of a form that needs no feature and loops over nothing
		private const array TOLD = [ 'missing' => [], 'loop' => false ];

		// The filter of a collection is 'through' - it holds a loop - and is none: a form that has a filter and no loop of its own is no loop
		private const string FILTER = 'collection-filter';

		public static function actions(): array {

			return [
				'theme-lab/pool-list'	=> [ self::class, 'apiList' ],
				'theme-lab/pool-tile'	=> [ self::class, 'apiTile' ],
				'theme-lab/demo-tile'	=> [ self::class, 'apiDemoTile' ],
				'theme-lab/pool-take'	=> [ self::class, 'apiTake' ],
				'theme-lab/pool-copy'	=> [ self::class, 'apiCopy' ],
				'theme-lab/pool-duplicate'	=> [ self::class, 'apiDuplicate' ],
				'theme-lab/pool-remove'	=> [ self::class, 'apiRemove' ],
				'theme-lab/pool-download'	=> [ self::class, 'apiDownload' ],
			];
		}

		/**
		 *	The line of the activity log for an action of this class that was made
		 *
		 *	@param		string		$action				The action of the request
		 *	@param		array 		$data					What the request posted
		 *
		 *	@return 	string										The line, '' for an action that has none
		 */
		public static function log( string $action, array $data ): string {

			$block = \Nino\Admin\Admin::postString( $data, 'block' );

			if( $action === 'theme-lab/pool-copy' )
				return 'Copy block "'. $block. '" to the block pool';

			if( $action === 'theme-lab/pool-duplicate' )
				return 'Duplicate block "'. $block. '" of '. ( \Nino\Admin\Admin::postString( $data, 'kind' ) === self::KIND ? 'the block pool' : 'the theme "'. \Nino\Admin\Admin::postString( $data, 'key' ). '"' ). ' in the block pool';

			if( $action === 'theme-lab/pool-remove' )
				return 'Remove block "'. $block. '" from the block pool';

			if( $action === 'theme-lab/pool-download' )
				return 'Download the block pool';

			if( $action !== 'theme-lab/pool-take' )
				return '';

			return \Nino\Admin\Admin::postString( $data, 'kind' ) === self::KIND ? 'Take block "'. $block. '" from the block pool' : 'Take block "'. $block. '" from the theme "'. \Nino\Admin\Admin::postString( $data, 'key' ). '"';
		}

		/**
		 *	The source that is the pool, as a theme of the list of the sources is
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											[ 'kind', 'key', 'version', 'name' => locale => text ]
		 */
		public static function source( array &$appData ): array {

			return [ 'kind' => self::KIND, 'key' => self::KEY, 'version' => (string) ( \Nino\Features::get( $appData, Feature::KEY )['version'] ?? '1.0.0' ), 'name' => self::NAME ];
		}

		/**
		 *	The source that is the blocks of the features, as source() is the pool: the kind and the key FEATURES
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											[ 'kind', 'key', 'version', 'name' => locale => text ]
		 */
		public static function featuresSource( array &$appData ): array {

			return [ 'kind' => self::FEATURES, 'key' => self::FEATURES, 'name' => self::FEATURES_NAME ] + self::source( $appData );
		}

		/**
		 *	The features that bring a block, and for each key the one that has it: the folders blocks/<key>/ of every feature that is installed, on or off, whatever the category of the block. A key that
		 *	several features bring is the one of \Nino\Features::winner() - the feature the register takes it from where one of them is on. Only the names of the folders are read
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array														key of the block => [ 'dir' => the folder blocks/ of the feature, 'feature' => [ 'key', 'name' => as the manifest has it ] ], by key
		 */
		private static function _claims( array &$appData ): array {

			$claimed = [];
			$features = \Nino\Features::all( $appData );

			foreach( $features as $fkey => $feature )
				foreach( self::folders( (string) $feature['dir']. '/blocks' ) as $key )
					$claimed[$key][] = (string) $fkey;

			ksort( $claimed, SORT_STRING );

			$claims = [];

			foreach( $claimed as $key => $keys ) {

				// winner() weighs only the features that are on: among claimants that are all off the first of Features::all() has the key
				$fkey = count( $keys ) === 1 ? $keys[0] : ( \Nino\Features::winner( $appData, $keys ) ?? $keys[0] );
				$claims[(string) $key] = [ 'dir' => (string) $features[$fkey]['dir']. '/blocks', 'feature' => [ 'key' => $fkey, 'name' => $features[$fkey]['name'] ] ];
			}

			return $claims;
		}

		/**
		 *	The blocks of the features, each as a block of the pool is read: the folder blocks/<key>/ of every feature that is installed - on or off - in every category, the files of the shape a block has in a
		 *	theme, with its parts/. They are read from the folders and not from the register (\Nino\Blocks::all()): once a block is imported the theme's copy has the key of the register and the feature's block
		 *	is displaced there, so that the register would drop the block from the offer after its import. A block the kernel refuses is listed with the reason, as in the pool, and a block of a feature that is
		 *	off is listed with the features its forms need that are off ('missing'), which the lab greys. A key several features bring is listed once, as the block of the feature the register takes it from
		 *	(\Nino\Features::winner()). A feature's block is no block of the pool and none of the website's frames - a frame is a block of the working theme -: taking it makes a copy of it there. At most MOST
		 *	blocks of all the features are read, by key; the others are counted
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array														'more' => how many blocks the features have beyond MOST; 'blocks' => [ [ 'key', 'folder' => path below the folder of the block => bytes, 'feature' => [ 'key', 'name' ] ], ... ] by key
		 */
		public static function features( array &$appData ): array {

			$claims = self::_claims( $appData );
			$files = 0;
			$bytes = 0;
			$blocks = [];

			foreach( array_slice( $claims, 0, self::MOST, true ) as $key => $claim ) {

				$counted = [ $files, $bytes ];
				$folder = self::folder( $claim['dir']. '/'. $key, (string) $key, $files, $bytes );

				// A block that passes a limit or has no block.json is none of the offer and does not count: the blocks after it are read
				if( is_array( $folder ) === false || isset( $folder['block.json'] ) === false ) {
					[ $files, $bytes ] = $counted;
					continue;
				}

				$blocks[] = [ 'key' => (string) $key, 'folder' => $folder, 'feature' => $claim['feature'] ];
			}

			return [ 'more' => max( 0, count( $claims ) - self::MOST ), 'blocks' => $blocks ];
		}

		/**
		 *	The folder of one block of the blocks of the features: that block alone is read, in the feature the register would take it from
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The key of the source of a request: FEATURES
		 *	@param		string		$block				The key of the block
		 *
		 *	@return 	array|null								path below the folder of the block => bytes; null where the source is none or has no such block
		 */
		private static function _ofFeatures( array &$appData, string $key, string $block ): ?array {

			if( $key !== self::FEATURES || strlen( $block ) > \Nino\Components::NAME_LENGTH || preg_match( \Nino\Components::NAME, $block ) !== 1 )
				return null;

			// The names of the folders are read for the whole offer and one block is read: measured on a project with all 54 features (42 blocks), features() takes 1.35 ms and this 0.20 ms, where the whole offer
			// read for every block would take the 1.35 ms for each tile, take and duplicate
			$claim = self::_claims( $appData )[$block] ?? null;
			$folder = $claim === null ? null : self::folder( $claim['dir']. '/'. $block, $block );

			return is_array( $folder ) === true && isset( $folder['block.json'] ) === true ? $folder : null;
		}

		/**
		 *	The folder of one block of a source that brings its looks in the folder of the block: the pool or the features
		 *
		 *	@internal		Shared with Take, which lists the looks of a block that was taken from there
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$kind					FEATURES for the blocks of the features, else the pool
		 *	@param		string		$block				The key of the block
		 *
		 *	@return 	array|null								path below the folder of the block => bytes; null where there is none
		 */
		public static function folderOf( array &$appData, string $kind, string $block ): ?array {
			return $kind === self::FEATURES ? self::_ofFeatures( $appData, self::FEATURES, $block ) : ( self::block( $appData, $block )['folder'] ?? null );
		}

		/**
		 *	The folder of one block of the pool: the own one where the project has one of that key, else the one the feature delivers
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The key of the block
		 *
		 *	@return 	array|null								[ 'own' => bool, 'folder' => path below the folder of the block => bytes ]; null where there is no such block, its folder cannot be read or it has no block.json
		 */
		public static function block( array &$appData, string $key ): ?array {

			if( strlen( $key ) > \Nino\Components::NAME_LENGTH || preg_match( \Nino\Components::NAME, $key ) !== 1 )
				return null;

			foreach( [ [ true, \Nino\Filesystem::path( $appData, self::OWN ) ], [ false, \Nino\Features::dir(). self::DELIVERED ] ] as [ $own, $dir ] ) {

				$folder = self::folder( $dir. '/'. $key, $key );

				if( is_array( $folder ) === true && isset( $folder['block.json'] ) === true )
					return [ 'own' => $own, 'folder' => $folder ];
			}

			return null;
		}

		/**
		 *	The blocks of the pool: the delivered ones, the own ones laid over them
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											'more' => how many blocks the folders have beyond MOST; 'blocks' => [ [ 'key', 'own' => bool, 'covers' => whether an own block is over a delivered one, 'folder' => as block() answers it ], ... ] by key
		 */
		public static function read( array &$appData ): array {

			$more = 0;
			$blocks = [];
			$delivered = [];

			foreach( [ [ false, \Nino\Features::dir(). self::DELIVERED ], [ true, \Nino\Filesystem::path( $appData, self::OWN ) ] ] as [ $own, $dir ] ) {

				$names = self::folders( $dir );
				$more += max( 0, count( $names ) - self::MOST );
				$files = 0;
				$bytes = 0;

				foreach( array_slice( $names, 0, self::MOST ) as $key ) {

					$counted = [ $files, $bytes ];
					$folder = self::folder( $dir. '/'. $key, $key, $files, $bytes );

					// A block that passes a limit is none of the pool and does not count: the blocks after it are read
					if( is_array( $folder ) === false )
						[ $files, $bytes ] = $counted;

					if( is_array( $folder ) === true && isset( $folder['block.json'] ) === true ) {

						// An own block of the key of a delivered one covers it: taking the own one away shows the delivered one
						$blocks[$key] = [ 'key' => $key, 'own' => $own, 'covers' => $own === true && isset( $delivered[$key] ), 'folder' => $folder ];
						$delivered[$key] = true;
					}
				}
			}

			ksort( $blocks, SORT_STRING );

			return [ 'more' => $more, 'blocks' => array_values( $blocks ) ];
		}

		/**
		 *	The folder of a block of a theme there is to take from: only that block is read
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$kind					shipped, installed or own
		 *	@param		string		$key					The key of the theme
		 *	@param		string		$block				The key of the block
		 *
		 *	@return 	array|null								path below the folder of the block => bytes; null where the theme or the block is not there
		 */
		private static function _themeBlock( array &$appData, string $kind, string $key, string $block ): ?array {

			$source = self::_listed( $appData, $kind, $key );

			if( $source === null || is_link( $source['dir']. '/blocks' ) === true )
				return null;

			$folder = self::folder( $source['dir']. '/blocks/'. $block, $block );

			// The looks of a block are the pool's: the folder of a block of a theme has no parts/ of its own, and a theme has its looks in the parts of the theme
			if( is_array( $folder ) === true )
				$folder = array_filter( $folder, static fn( string $path ): bool => str_starts_with( $path, self::PARTS. '/' ) === false, ARRAY_FILTER_USE_KEY );

			return is_array( $folder ) === true && isset( $folder['block.json'] ) === true ? $folder : null;
		}

		/**
		 *	The folder of one block of the working theme, as it is stored: the files of blocks/<key>/
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The key of the source of a request: WORKING
		 *	@param		string		$block				The key of the block
		 *
		 *	@return 	array|null								path below the folder of the block => bytes; null where the source is none or the working theme has no such block
		 */
		private static function _working( array &$appData, string $key, string $block ): ?array {

			if( $key !== self::WORKING )
				return null;

			$folder = Sheet::folder( Theme::current( $appData )['files'], $block );

			return isset( $folder['block.json'] ) === true ? $folder : null;
		}

		/**
		 *	A source of Theme::takeSources(): the kind and the key of a request are looked for in the list, and nothing else names a folder
		 *
		 *	@return 	array|null								The entry of the list
		 */
		private static function _listed( array &$appData, string $kind, string $key ): ?array {

			foreach( Theme::takeSources( $appData ) as $source )
				if( $source['kind'] === $kind && $source['key'] === $key )
					return $source;

			return null;
		}

		/**
		 *	The names of the folders that are blocks of a folder of the pool: a name that is a key, no dot, no link, a folder
		 *
		 *	@internal		Shared with the look pool of the Theme lab (ThemeLab\LookPool), which reads its folders the same way
		 *
		 *	@param		string		$dir
		 *
		 *	@return 	array											The names, sorted
		 */
		public static function folders( string $dir ): array {

			$names = [];

			foreach( is_dir( $dir ) === true && is_link( $dir ) === false ? (array) scandir( $dir ) : [] as $name )
				if( is_string( $name ) === true && strlen( $name ) <= \Nino\Components::NAME_LENGTH && preg_match( \Nino\Components::NAME, $name ) === 1 && is_link( $dir. '/'. $name ) === false && is_dir( $dir. '/'. $name ) === true )
					$names[] = $name;

			sort( $names, SORT_STRING );

			return $names;
		}

		/**
		 *	The files of the folder of a block: the files whose path has a form in a theme under blocks/<key>/ (\Nino\Packages::shape()) and that are no link and have no dot in a name, each no larger
		 *	than a picture of a block. The limits of a theme count the files and the bytes of the folders of one reading, as they count those of the folders of a theme
		 *
		 *	@internal		Shared with the look pool of the Theme lab (ThemeLab\LookPool): its entries are read the same way, and only the parts/ of a folder have a form there
		 *
		 *	@param		string		$dir					The folder of the block
		 *	@param		string		$key					The key of the block
		 *	@param		int				&$files				How many files the reading holds
		 *	@param		int				&$bytes				How many bytes
		 *
		 *	@return 	array|null								path below the folder => bytes; null where the folder is no folder, a limit is passed or a file cannot be read
		 */
		public static function folder( string $dir, string $key, int &$files = 0, int &$bytes = 0 ): ?array {

			if( is_dir( $dir ) === false || is_link( $dir ) === true )
				return null;

			$out = [];
			$limits = \Nino\Packages::LIMITS[\Nino\Packages::THEME];

			foreach( self::_listing( $dir ) as $path ) {

				if( self::_shaped( $key, (string) $path ) === false )
					continue;

				$size = @filesize( $dir. '/'. $path );

				if( $size === false || $size > \Nino\Blocks::MAX_PICTURE || ++$files > $limits['files'] || ( $bytes += $size ) > $limits['bytes'] )
					return null;

				$content = @file_get_contents( $dir. '/'. $path );

				if( $content === false || strlen( $content ) !== $size )
					return null;

				$out[$path] = $content;
			}

			ksort( $out, SORT_STRING );

			return $out;
		}

		/**
		 *	The paths of the files of a folder of a block: the files of the folder and of the folders images, variants and text, none that has a dot in a segment and none that is a link
		 *
		 *	@param		string		$dir
		 *
		 *	@return 	array											The paths below the folder
		 */
		private static function _listing( string $dir ): array {

			$paths = [];

			foreach( (array) scandir( $dir ) as $name ) {

				if( is_string( $name ) === false || $name === '' || $name[0] === '.' || is_link( $dir. '/'. $name ) === true )
					continue;

				if( is_file( $dir. '/'. $name ) === true )
					$paths[] = $name;
				else if( in_array( $name, self::BELOW, true ) === true && is_dir( $dir. '/'. $name ) === true ) {

					foreach( (array) scandir( $dir. '/'. $name ) as $inner )
						if( is_string( $inner ) === true && $inner !== '' && $inner[0] !== '.' && is_link( $dir. '/'. $name. '/'. $inner ) === false && is_file( $dir. '/'. $name. '/'. $inner ) === true )
							$paths[] = $name. '/'. $inner;
				}
				else if( $name === self::PARTS && is_dir( $dir. '/'. $name ) === true )
					$paths = array_merge( $paths, self::_listingParts( $dir ) );
			}

			return $paths;
		}

		/**
		 *	The paths of the files of the folder parts/ of a block: parts/<group>/part.json and the files of parts/<group>/looks/, none that has a dot in a segment and none that is a link
		 *
		 *	@param		string		$dir					The folder of the block
		 *
		 *	@return 	array											The paths below the folder of the block
		 */
		private static function _listingParts( string $dir ): array {

			$paths = [];
			$base = $dir. '/'. self::PARTS;

			if( is_link( $base ) === true )
				return [];

			foreach( (array) scandir( $base ) as $group ) {

				if( is_string( $group ) === false || $group === '' || $group[0] === '.' || is_link( $base. '/'. $group ) === true || is_dir( $base. '/'. $group ) === false )
					continue;

				if( is_file( $base. '/'. $group. '/part.json' ) === true && is_link( $base. '/'. $group. '/part.json' ) === false )
					$paths[] = self::PARTS. '/'. $group. '/part.json';

				if( is_dir( $base. '/'. $group. '/looks' ) === false || is_link( $base. '/'. $group. '/looks' ) === true )
					continue;

				foreach( (array) scandir( $base. '/'. $group. '/looks' ) as $file )
					if( is_string( $file ) === true && $file !== '' && $file[0] !== '.' && is_link( $base. '/'. $group. '/looks/'. $file ) === false && is_file( $base. '/'. $group. '/looks/'. $file ) === true )
						$paths[] = self::PARTS. '/'. $group. '/looks/'. $file;
			}

			return $paths;
		}

		/**
		 *	Whether a path of a folder of a block has a form in the pool: a path below the block has the form it has below blocks/<key>/ in a theme (\Nino\Packages::shape()); the looks of a block - the part.json
		 *	of a part and the css of a look, as a theme has them below parts/ - have theirs, and no part.css or other file of a part is of the block
		 *
		 *	@param		string		$key					The key of the block
		 *	@param		string		$path					The path below the folder of the block
		 *
		 *	@return 	bool
		 */
		private static function _shaped( string $key, string $path ): bool {

			if( str_starts_with( $path, self::PARTS. '/' ) === true )
				return in_array( \Nino\Packages::shape( \Nino\Packages::THEME, $path ), [ 'part-json', 'part-look' ], true );

			return \Nino\Packages::shape( \Nino\Packages::THEME, 'blocks/'. $key. '/'. $path ) !== null;
		}

		/**
		 *	What a block is, as a source of blocks lists it (the form Theme::sourceBlocks() has for a block): the names, the category, the rank, the side and the number of variants, with the reason where
		 *	the kernel refuses the block. Words only
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key
		 *	@param		array			$folder				path below the folder of the block => bytes
		 *	@param		string		$locale				The language of the labels of the forms
		 *
		 *	@return 	array											[ 'key', 'names' => locale => text, 'descriptions' => locale => text (MAX_DESCRIPTION), 'category', 'rank' => 0 to 999 as the kernel reads it from block.json, 999 for a block it refuses, 'side', 'variants' => how many, 'unlisted' => whether block.json leaves the block out of the choice of the pages, 'forms' => [ [ 'key', 'label', 'standard', 'hidden', 'missing' => [ [ 'key', 'name' ], ... ], 'loop' => bool ], ... ] (_forms()), 'reason' ]
		 */
		private static function _row( array &$appData, string $key, array $folder, string $locale, array &$loops ): array {

			$json = json_decode( (string) ( $folder['block.json'] ?? '' ), true );
			$json = is_array( $json ) === true ? $json : [];
			$read = \Nino\Blocks::validate( $appData, $key, Theme::blockParts( $folder ) );
			$why = is_string( $read ) === true ? $read : self::partsProblem( $appData, $key, $folder );
			$category = is_string( $json['category'] ?? null ) === true ? $json['category'] : '';
			$names = self::_names( $json['name'] ?? null, $key );
			$sheets = is_array( $read ) === true && $why === '' ? Theme::sheets( $read ) : [];

			return [
				'key'				=> $key,
				'names'			=> $names,
				'descriptions'	=> self::_descriptions( $json['description'] ?? null ),
				'category'	=> Take::shown( $category, 20 ),
				'rank'			=> is_array( $read ) === true && is_int( $read['rank'] ?? null ) === true && $read['rank'] >= 0 && $read['rank'] <= 999 ? $read['rank'] : 999,
				'side'			=> is_array( $read ) === true && in_array( $read['side'] ?? '', [ 'page', 'header', 'footer' ], true ) === true ? (string) $read['side'] : ( in_array( $category, [ 'header', 'footer' ], true ) === true ? $category : 'page' ),
				'variants'	=> is_array( $json['variants'] ?? null ) === true ? count( $json['variants'] ) : 0,
				'unlisted'	=> ( $json['unlisted'] ?? false ) === true,
				'forms'			=> self::_forms( $key, $names, is_array( $read ) === true && $why === '' ? $read['form'] : null, is_array( $read ) === true ? array_map( static fn( array $one ): mixed => $one['label'] ?? '', (array) $read['variants'] ) : [], $locale, is_array( $read ) === true && $why === '' ? (string) $read['standard'] : '', is_array( $read ) === true && $why === '' ? self::_hidden( $read ) : [], self::_told( $appData, $sheets, $locale, $loops ) ),
				'reason'		=> Take::shown( $why, 300 ),
			];
		}

		/**
		 *	The forms of a block - block.tpl and each variant, in the order of block.json - as the lab lists them: the key of the form ('' for block.tpl), its label in a language, whether it is the standard
		 *	form and whether it is hidden (left out of the choice of a page; the pool lists it all the same). A form with no label in the language or in English is labelled by its key, block.tpl by the
		 *	name of the block. A block the kernel refuses has the one form block.tpl
		 *
		 *	@param		string		$key					The key of the block
		 *	@param		array			$names				The names of the block, locale => text
		 *	@param		array|null	$form					The label of block.tpl, locale => text ([] where it has none); null for a block that is refused
		 *	@param		array			$labels				The labels of the variants, name => the label as the source writes it (a text or locale => text)
		 *	@param		string		$locale
		 *	@param		string		$standard			The key of the standard form, '' for block.tpl
		 *	@param		array			$hidden				The keys of the hidden forms
		 *	@param		array			$needs				What _told() says of each form, by the key of the form; a form that has no entry needs no feature and loops over nothing
		 *
		 *	@return 	array											[ [ 'key', 'label', 'standard' => bool, 'hidden' => bool, 'missing' => [ [ 'key', 'name' ], ... ] the features the form needs that are off, 'loop' => bool whether the form loops over elements ], ... ]
		 */
		private static function _forms( string $key, array $names, ?array $form, array $labels, string $locale, string $standard = '', array $hidden = [], array $needs = [] ): array {

			$label = Take::words( $form ?? [], $locale );
			$label = $label === '' ? Take::words( $names, $locale ) : $label;
			$forms = [ [ 'key' => '', 'label' => $label === '' ? $key : $label, 'standard' => $standard === '', 'hidden' => in_array( '', $hidden, true ) ] + ( $needs[''] ?? self::TOLD ) ];

			foreach( $form === null ? [] : $labels as $variant => $text ) {

				$label = Take::words( $text, $locale );
				$forms[] = [ 'key' => (string) $variant, 'label' => $label === '' ? (string) $variant : $label, 'standard' => $standard === (string) $variant, 'hidden' => in_array( (string) $variant, $hidden, true ) ] + ( $needs[(string) $variant] ?? self::TOLD );
			}

			return $forms;
		}

		/**
		 *	What the list says of each form that the tile says too, and what the window filters by: the features it needs that are off - from the same answer of \Nino\Blocks::validate() that makes the tile say
		 *	off (apiTile()), so that the list and the tile cannot differ - and whether its template loops over elements. A feature is told by its key and its name in the language of the session, the key where
		 *	the feature has no name
		 *
		 *	A form loops where its template calls a component whose schema is 'through' - but not the filter of a collection, which holds a loop and is none - or one that the Builder knows as a loop
		 *	(Tree::schema(): it holds nodes and has the sort, limit, offset and query of a loop), the way Library::group() recognises it. A component the register does not know is none of them: a form
		 *	that rests because the feature of a component is off has no schema to ask, so it loops 'false' here whatever it would be with the feature on. Its template is read as it is written and no
		 *	file of a component is read past the register
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$sheets				As Theme::sheets() gives it
		 *	@param		string		$locale				The language of the names of the features
		 *	@param		array			&$loops				(reference) Whether a component is a loop, by its name: filled as the components are asked, for the rows of one answer
		 *
		 *	@return 	array											form key => [ 'missing' => [ [ 'key', 'name' ], ... ], 'loop' => bool ]
		 */
		private static function _told( array &$appData, array $sheets, string $locale, array &$loops ): array {

			$features = \Nino\Features::all( $appData );
			$registry = \Nino\Components::components( $appData );
			$needs = [];

			foreach( $sheets as $form => $sheet ) {

				$missing = [];

				foreach( $sheet['missing'] as $feature ) {

					$name = Take::words( $features[$feature]['name'] ?? '', $locale );
					$missing[] = [ 'key' => Take::shown( $feature ), 'name' => $name === '' ? Take::shown( $feature ) : $name ];
				}

				$needs[(string) $form] = [ 'missing' => $missing, 'loop' => self::_loops( $appData, $registry, Tree::read( $appData, $sheet['source'] ), $loops ) ];
			}

			return $needs;
		}

		/**
		 *	Whether a tree calls a component that is a loop, at any depth
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$registry			The components of the register
		 *	@param		array			$nodes				The nodes of a template, as Tree::read() answers them
		 *	@param		array			&$loops				(reference) As _told() has it
		 *
		 *	@return 	bool
		 */
		private static function _loops( array &$appData, array $registry, array $nodes, array &$loops ): bool {

			foreach( $nodes as $node ) {

				if( isset( $node['n'] ) === false )
					continue;

				$name = (string) $node['n'];

				if( isset( $registry[$name] ) === true )
					$loops[$name] ??= $name !== self::FILTER && ( ( $registry[$name]['through'] ?? false ) === true || ( Tree::schema( $appData, $registry, $name )['loop'] ?? false ) === true );

				if( ( $loops[$name] ?? false ) === true || ( is_array( $node['c'] ?? null ) === true && self::_loops( $appData, $registry, $node['c'], $loops ) === true ) )
					return true;
			}

			return false;
		}

		/**
		 *	The keys of the forms of a block that the kernel reads as hidden: '' for block.tpl and the name of each variant
		 *
		 *	@param		array			$read					What \Nino\Blocks::validate() answered
		 *
		 *	@return 	array
		 */
		private static function _hidden( array $read ): array {

			$hidden = ( $read['hidden'] ?? false ) === true ? [ '' ] : [];

			foreach( (array) ( $read['variants'] ?? [] ) as $name => $one )
				if( ( $one['hidden'] ?? false ) === true )
					$hidden[] = (string) $name;

			return $hidden;
		}

		/**
		 *	The parts of a block of the pool: for each group that a part.json of the block is of - the contract it says, the looks it has, each with its entry as the part.json writes it - the looks that have
		 *	their css as well or set tokens, and the additions it has, each with the entry of the part.json - the additions that set tokens. A look whose entry has no label, or has neither its css nor tokens, is none of them,
		 *	nor is an addition that sets no tokens. Looking changes nothing
		 *
		 *	@param		array			$folder				path below the folder of the block => bytes
		 *
		 *	@return 	array											[ [ 'group', 'contract', 'looks' => [ [ 'component', 'look', 'entry' => the entry of the part.json ], ... ], 'mods' => [ [ 'component', 'word', 'entry' => the entry of the part.json ], ... ] ], ... ] by group, each by component and look or word
		 */
		public static function parts( array $folder ): array {

			$parts = [];

			foreach( $folder as $path => $bytes ) {

				if( preg_match( '#^parts/([^/]+)/part\.json$#D', (string) $path, $found ) !== 1 )
					continue;

				$json = json_decode( (string) $bytes, true );
				$looks = [];
				$mods = [];

				foreach( is_array( $json ) === true && is_array( $json['mods'] ?? null ) === true ? $json['mods'] : [] as $component => $words )
					foreach( is_array( $words ) === true ? $words : [] as $word => $entry )
						if( Theme::tokened( $entry ) === true )
							$mods[] = [ 'component' => (string) $component, 'word' => (string) $word, 'entry' => $entry ];

				foreach( is_array( $json ) === true && is_array( $json['looks'] ?? null ) === true ? $json['looks'] : [] as $component => $words )
					foreach( is_array( $words ) === true ? $words : [] as $look => $entry )
						if( is_array( $entry ) === true && isset( $entry['label'] ) === true && ( isset( $folder['parts/'. $found[1]. '/looks/'. $component. '.'. $look. '.css'] ) === true || Theme::tokened( $entry ) === true ) )
							$looks[] = [ 'component' => (string) $component, 'look' => (string) $look, 'entry' => $entry ];

				usort( $looks, static fn( array $one, array $other ): int => strcmp( $one['component']. '.'. $one['look'], $other['component']. '.'. $other['look'] ) );
				usort( $mods, static fn( array $one, array $other ): int => strcmp( $one['component']. '.'. $one['word'], $other['component']. '.'. $other['word'] ) );
				$parts[$found[1]] = [ 'group' => $found[1], 'contract' => is_array( $json ) === true ? (string) ( $json['contract'] ?? '' ) : '', 'looks' => $looks, 'mods' => $mods ];
			}

			ksort( $parts, SORT_STRING );

			return array_values( $parts );
		}

		/**
		 *	What the kernel finds in the parts of a block of the pool, as it finds it in the parts of a theme: the files of the block - its looks below parts/ and the block itself below blocks/<key>/ - go through
		 *	\Nino\Packages::check() with a theme.json that is made for it, and the fault is the sentence of the kernel. A part.json that holds more than the contract, the looks and the additions is refused: the values and the
		 *	css of a part are the theme's. A block with no parts has nothing to find
		 *
		 *	@internal		Shared with the look pool of the Theme lab (ThemeLab\LookPool), whose entries are the parts of a block and no block
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The key of the block
		 *	@param		array			$folder				path below the folder of the block => bytes
		 *	@param		array			$keys					The keys a part.json may have: the contract, the looks and the additions for a block - the look pool passes its own
		 *
		 *	@return 	string											'' where the parts are good, or there are none; else the reason
		 */
		public static function partsProblem( array &$appData, string $key, array $folder, array $keys = self::PART_KEYS ): string {

			$files = [];

			foreach( $folder as $path => $bytes )
				$files[str_starts_with( (string) $path, self::PARTS. '/' ) === true ? (string) $path : 'blocks/'. $key. '/'. $path] = $bytes;

			if( count( array_filter( array_keys( $files ), static fn( string $path ): bool => str_starts_with( $path, self::PARTS. '/' ) === true ) ) === 0 )
				return '';

			foreach( $files as $path => $bytes )
				if( \Nino\Packages::shape( \Nino\Packages::THEME, $path ) === 'part-json' && ( is_array( $json = json_decode( $bytes, true ) ) === false || array_diff( array_keys( $json ), $keys ) !== [] ) )
					return $path. ': the part of a block has a contract, looks and additions and no more';

			$name = [ 'de_DE' => 'Blockpool', 'en_US' => 'Block pool' ];
			$files['theme.json'] = (string) json_encode( [ 'key' => self::KEY, 'version' => '1.0.0', 'name' => $name, 'description' => $name, 'license' => 'MIT' ] );
			$problem = \Nino\Packages::check( $appData, \Nino\Packages::THEME, $files );

			return $problem === null ? '' : \Nino\Packages::why( $problem );
		}

		/**
		 *	How many more looks of a component the part of a group can take: the most a part has of one component (MAX_LOOKS) less the looks the part.json of the working theme has of it
		 *
		 *	@param		array			$working			path => bytes, the files of the working theme
		 *	@param		string		$group				The group of the part
		 *	@param		string		$component		The component
		 *
		 *	@return 	int
		 */
		public static function room( array $working, string $group, string $component ): int {

			$mine = json_decode( (string) ( $working['parts/'. $group. '/part.json'] ?? '' ), true );

			return max( 0, self::MAX_LOOKS - count( is_array( $mine ) === true && is_array( $mine['looks'][$component] ?? null ) === true ? $mine['looks'][$component] : [] ) );
		}

		/**
		 *	The files a tile of a block is drawn with besides the working theme: the looks of the block's parts that the working theme has not - the entry in the part.json of the group, made with the contract of the
		 *	block's part where the theme has none, and the css file of the look; the additions of the block's parts that the working theme has not are put to the part.json the same way (they have no file and no room to keep). Where the working theme has the look - the entry or the file - it is the theme's. A part holds at most MAX_LOOKS looks of a component:
		 *	where those of the theme and of the block are more, the looks the template that is drawn names come first and as many as fit are drawn, the others are left off. Nothing is written
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$folder				path below the folder of the block => bytes
		 *	@param		array			$first				component => the looks the template that is drawn names - block.tpl or a variant: the ones that must fit
		 *
		 *	@param		bool			&$cut					(reference) Set where a look of the block is left off for want of room
		 *
		 *	@return 	array											path => bytes; [] where the block has no looks to add
		 */
		private static function _tileLooks( array &$appData, array $folder, array $first = [], bool &$cut = false ): array {

			$parts = self::parts( $folder );

			if( $parts === [] )
				return [];

			$working = Theme::current( $appData )['files'];
			$files = [];

			foreach( $parts as $part ) {

				$held = 'parts/'. $part['group']. '/part.json';
				$mine = json_decode( (string) ( $working[$held] ?? '' ), true );
				$json = is_array( $mine ) === true ? $mine : [ 'contract' => $part['contract'] ];
				$added = false;
				$list = [];

				foreach( $part['looks'] as $look ) {

					$path = 'parts/'. $part['group']. '/looks/'. $look['component']. '.'. $look['look']. '.css';

					if( is_array( $json['looks'][$look['component']][$look['look']] ?? null ) === false && isset( $working[$path] ) === false )
						$list[] = [ in_array( $look['look'], (array) ( $first[$look['component']] ?? [] ), true ) === true ? 0 : 1, $path, $look ];
				}

				// The looks of the template that is drawn first, the others in the order of the list
				usort( $list, static fn( array $one, array $other ): int => $one[0] <=> $other[0] );

				foreach( $list as [ $rank, $path, $look ] ) {

					if( count( (array) ( $json['looks'][$look['component']] ?? [] ) ) >= self::MAX_LOOKS ) {
						$cut = true;
						continue;
					}

					$json['looks'][$look['component']][$look['look']] = $look['entry'];

					// A look of tokens only has no file to bring
					if( isset( $folder[$path] ) === true )
						$files[$path] = $folder[$path];

					$added = true;
				}

				if( self::_withMods( $appData, $json, $part['mods'] ) === true )
					$added = true;

				if( $added === true )
					$files[$held] = (string) json_encode( $json );
			}

			return $files;
		}

		/**
		 *	Put the additions of a part of a block to the part.json of the working theme, as it is decoded: the ones the part.json has not. A word the part.json already has - as an addition, which is the theme's, or as a
		 *	look - is left as it is, and so is a word that the schema of the component lists as a look: the kernel refuses a word that is an addition and a look of one component (mod-look)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$json				(reference) The part.json of the working theme, or the one a part is made with
		 *	@param		array			$mods					The additions of the part of the block, as parts() has them
		 *
		 *	@return 	bool											Whether an addition was put
		 */
		private static function _withMods( array &$appData, array &$json, array $mods ): bool {

			$put = false;

			foreach( $mods as $mod ) {

				if( isset( $json['mods'][$mod['component']][$mod['word']] ) === true || isset( $json['looks'][$mod['component']][$mod['word']] ) === true || array_key_exists( $mod['word'], \Nino\Components::looks( $appData, $mod['component'] )['looks'] ) === true )
					continue;

				$json['mods'][$mod['component']][$mod['word']] = $mod['entry'];
				$put = true;
			}

			return $put;
		}

		/**
		 *	Write the part.json files of the additions of a block that was taken as a new block of the working theme, on the stamp the take left. A refusal is answered here
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *	@param		string		$block				The key of the block in the source
		 *	@param		array			$files				What _modFiles() answered
		 *
		 *	@return 	bool											False after the answer
		 */
		private static function _bringMods( array &$appData, array &$request, string $block, array $files ): bool {

			if( $files === [] )
				return true;

			$done = Theme::write( $appData, $files, Theme::stamp( $appData ) );

			if( $done['problem'] !== null ) {
				self::_refused( $request, $done['problem'], $block );
				return false;
			}

			return true;
		}

		/**
		 *	The additions a block of a theme calls, as the parts a block of the pool brings them in: for each group of that theme - the working theme, or the source a block is taken from - whose part.json holds an addition that a template of the block - block.tpl
		 *	or a form - calls with mod, a part.json with the contract of that part and those additions. An addition the working theme has no tokens of is not brought
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$read					What \Nino\Blocks::validate() answered for the block
		 *	@param		array|null	$files				The files of the theme that holds the additions - the parts/<group>/part.json of a source theme -, the working theme where none is given
		 *
		 *	@return 	array											path => bytes, parts/<group>/part.json; [] where no template calls an addition the theme holds
		 */
		private static function _callMods( array &$appData, array $read, ?array $files = null ): array {

			$called = [];
			$sources = array_merge( [ (string) ( $read['source'] ?? '' ) ], array_column( (array) ( $read['variants'] ?? [] ), 'source' ) );

			foreach( $sources as $source ) {

				$stack = \Nino\Markup::parse( (string) $source, \Nino\Components::containers( $appData ) );

				while( $stack !== [] ) {

					$node = array_pop( $stack );

					if( is_string( $node['n'] ?? null ) === true && is_string( $node['a']['mod'] ?? null ) === true )
						foreach( (array) preg_split( '/\s+/', trim( $node['a']['mod'] ) ) as $word )
							$called[$node['n']][(string) $word] = true;

					foreach( is_array( $node['c'] ?? null ) === true ? $node['c'] : [] as $child )
						$stack[] = $child;
				}
			}

			$parts = $files ?? Theme::current( $appData )['files'];
			$files = [];

			foreach( $parts as $path => $bytes ) {

				if( preg_match( '#^parts/([^/]+)/part\.json$#D', (string) $path, $found ) !== 1 || is_array( $json = json_decode( (string) $bytes, true ) ) === false )
					continue;

				$brought = [];

				foreach( (array) ( $json['mods'] ?? [] ) as $component => $words )
					foreach( (array) $words as $word => $entry )
						if( isset( $called[$component][$word] ) === true && Theme::tokened( $entry ) === true )
							$brought[$component][$word] = [ 'tokens' => $entry['tokens'] ];

				if( $brought !== [] )
					$files[self::PARTS. '/'. $found[1]. '/part.json'] = (string) json_encode( [ 'contract' => (string) ( $json['contract'] ?? '' ), 'mods' => $brought ] );
			}

			return $files;
		}

		/**
		 *	The additions a block of a source theme calls, as the parts a block of the pool brings them in (_callMods()): a theme holds its additions in the parts of the theme and not in the folder of its blocks, so the
		 *	parts of the source are read for the words the templates of the block call with mod. Looking changes nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$kind					shipped, installed or own
		 *	@param		string		$key					The key of the theme
		 *	@param		string		$block				The key of the block in the theme
		 *	@param		array			$folder				The folder of the block, as _themeBlock() has it
		 *
		 *	@return 	array											path => bytes, parts/<group>/part.json; [] where the block calls no addition the theme holds
		 */
		private static function _calledIn( array &$appData, string $kind, string $key, string $block, array $folder ): array {

			$read = \Nino\Blocks::validate( $appData, $block, Theme::blockParts( $folder ) );
			$source = self::_listed( $appData, $kind, $key );

			if( is_array( $read ) === false || $source === null || is_link( $source['dir']. '/'. self::PARTS ) === true )
				return [];

			$files = \Nino\Packages::read( \Nino\Packages::THEME, $source['dir'] );

			return $files['problem'] === null ? self::_callMods( $appData, $read, $files['files'] ) : [];
		}

		/**
		 *	The part.json files that bring the additions of the parts of a block into the working theme: for each part that has additions the working theme lacks, the part.json of the working theme - made with the contract of
		 *	the block's part where the theme has none - with those additions put to it. An addition has no css, no label and no ground: the entry is its tokens and nothing else. A look of the block is not put here - the screen offers it, see Take::looks()
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$folder				path below the folder of the block => bytes
		 *
		 *	@return 	array											path => bytes; [] where the block has no additions to bring
		 */
		private static function _modFiles( array &$appData, array $folder ): array {

			$working = Theme::current( $appData )['files'];
			$files = [];

			foreach( self::parts( $folder ) as $part ) {

				$held = 'parts/'. $part['group']. '/part.json';
				$mine = json_decode( (string) ( $working[$held] ?? '' ), true );
				$json = is_array( $mine ) === true ? $mine : [ 'contract' => $part['contract'] ];

				if( self::_withMods( $appData, $json, $part['mods'] ) === true )
					$files[$held] = (string) json_encode( $json );
			}

			return $files;
		}

		/**
		 *	The right of the panel and a theme website
		 *
		 *	@internal		Shared with the look pool of the Theme lab (ThemeLab\LookPool)
		 *
		 *	@return 	bool											False after the answer
		 */
		public static function gate( array &$appData, array &$request ): bool {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, Feature::PERM ) === false )
				return false;

			if( Theme::working( $appData ) === false ) {
				\Nino\Http::fail( $request, 409, 'the project is no theme website', 'theme-lab_no_theme' );
				return false;
			}

			return true;
		}

		/**
		 *	The refusal of Theme where the source or the block is the fault: what is not there to take is the code of the lab, the rest the panel Theme's
		 *
		 *	@param		array			&$request
		 *	@param		array			$problem			What a method of Theme answered under 'problem'
		 *	@param		string		$block				The key of the block
		 */
		private static function _refused( array &$request, array $problem, string $block ): void {

			$code = (string) ( $problem['code'] ?? '' );

			if( $code === 'missing' || $code === 'unknown' )
				\Nino\Http::fail( $request, 404, 'the source has no such block', 'theme-lab_take_block', [ Take::shown( $block, \Nino\Components::NAME_LENGTH ) ], 'block' );
			else if( $code === 'changed' )
				\Nino\Http::fail( $request, 409, 'the working theme was changed meanwhile', 'theme-lab_changed' );
			else
				\Nino\Modules\Theme\Admin::refuse( $request, $problem );
		}

		/**
		 *	The source and the block a request names: the kind and the key of the source and the key of the block
		 *
		 *	@return 	array|null								[ kind, key, block ]; null after the answer where the request names no block
		 */
		private static function _named( array &$request ): ?array {

			$data = \Nino\Admin\Admin::postData();
			$block = \Nino\Admin\Admin::postString( $data, 'block' );

			if( strlen( $block ) > \Nino\Components::NAME_LENGTH || preg_match( \Nino\Components::NAME, $block ) !== 1 ) {
				\Nino\Http::fail( $request, 400, 'the request names no block', 'theme-lab_take_block', [ Take::shown( $block, \Nino\Components::NAME_LENGTH ) ], 'block' );
				return null;
			}

			return [ \Nino\Admin\Admin::postString( $data, 'kind' ), \Nino\Admin\Admin::postString( $data, 'key' ), $block ];
		}

		/**
		 *	The sources and the blocks of every source, in one answer: the pool first, then each theme there is to take from, each block with the source it is of and its rank (the blocks of a theme have 999). Looking changes nothing. A source
		 *	that cannot be read is listed with failed and no blocks; the others are listed as they are. Each block has its forms (_forms()), and each form says which features it misses - the answer that makes pool-tile say off - and whether
		 *	its template loops over elements, for a block of the pool, of the features and of a theme alike; a block the kernel refuses has the one form block.tpl, with no feature missing and no loop
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiList( array &$appData, array &$request ): void {

			if( self::gate( $appData, $request ) === false )
				return;

			$locale = \Nino\Admin\Admin::sessionLocale( $appData );
			$pool = self::read( $appData );
			$source = self::source( $appData );
			$answer = [ 'sources' => [], 'blocks' => [] ];

			// Whether a component is a loop, asked of the register once for the whole answer
			$loops = [];

			$put = static function( array $source, array $rows, int $more, bool $failed ) use ( &$answer, $locale ): void {

				$named = [ 'kind' => Take::shown( $source['kind'], 20 ), 'key' => Take::shown( $source['key'], \Nino\Components::NAME_LENGTH ) ];

				foreach( $rows as $row )
					$answer['blocks'][] = [ 'source' => $named ] + $row;

				$answer['sources'][] = $named + [ 'name' => Take::words( $source['name'], $locale ), 'version' => Take::shown( $source['version'], 32 ), 'count' => count( $rows ), 'more' => $more, 'failed' => $failed ];
			};

			$put( $source, array_map( static function( array $block ) use ( &$appData, $locale, &$loops ): array {
				return [ 'own' => $block['own'], 'covers' => $block['covers'] ] + self::_row( $appData, $block['key'], $block['folder'], $locale, $loops );
			}, $pool['blocks'] ), $pool['more'], false );

			// The blocks of the features: every block of every feature that is installed, each with the feature it belongs to, which the lab says and searches
			$brought = self::features( $appData );

			$put( self::featuresSource( $appData ), array_map( static function( array $block ) use ( &$appData, $locale, &$loops ): array {
				return [ 'own' => false, 'covers' => false, 'feature' => [ 'key' => Take::shown( $block['feature']['key'], \Nino\Components::NAME_LENGTH ), 'name' => Take::words( $block['feature']['name'], $locale, 120 ) ] ] + self::_row( $appData, $block['key'], $block['folder'], $locale, $loops );
			}, $brought['blocks'] ), $brought['more'], false );

			foreach( Theme::takeSources( $appData ) as $theme ) {

				$read = Theme::sourceBlocks( $appData, (string) $theme['kind'], (string) $theme['key'] );

				$put( $theme, array_map( static function( array $block ) use ( &$appData, $locale, $theme, &$loops ): array {

					$names = self::_names( $block['name'], $block['key'] );

					return [
						'own'				=> false,
						'key'				=> $block['key'],
						'names'			=> $names,
						'descriptions'	=> self::_descriptions( $block['description'] ),
						'category'	=> Take::shown( $block['category'], 20 ),
						// Theme::sourceBlocks() does not tell the rank of a block, so the blocks of a theme have the last one and the lab orders them by category and key
						'rank'			=> 999,
						'side'			=> $block['side'],
						'variants'	=> count( $block['variants'] ),
						'unlisted'	=> self::_unlistedIn( (string) $theme['dir'], $block['key'] ),
						'forms'			=> self::_forms( $block['key'], $names, $block['reason'] === '' ? $block['form'] : null, $block['variants'], $locale, (string) $block['standard'], (array) $block['hidden'], self::_told( $appData, $block['sheets'], $locale, $loops ) ),
						'reason'		=> Take::shown( $block['reason'], 300 ),
					];
				}, $read['blocks'] ), $read['more'], $read['problem'] !== null );
			}

			\Nino\Http::ok( $request, $answer );
		}

		/**
		 *	Whether the block.json of a block of a theme leaves the block out of the choice of the pages. Theme::sourceBlocks() does not say it, so the file is read here: a file that is no link, no larger than a
		 *	picture of a block, and a key that is true
		 *
		 *	@param		string		$dir					The folder of the theme
		 *	@param		string		$block				The key of the block
		 *
		 *	@return 	bool
		 */
		private static function _unlistedIn( string $dir, string $block ): bool {

			$file = $dir. '/blocks/'. $block. '/block.json';

			if( is_link( $dir. '/blocks' ) === true || is_link( $dir. '/blocks/'. $block ) === true || is_link( $file ) === true || is_file( $file ) === false )
				return false;

			$size = @filesize( $file );
			$json = $size === false || $size > \Nino\Blocks::MAX_PICTURE ? false : @file_get_contents( $file );
			$json = is_string( $json ) === true ? json_decode( $json, true ) : null;

			return is_array( $json ) === true && ( $json['unlisted'] ?? false ) === true;
		}

		/**
		 *	The description of a block as a map of language => text, cut to MAX_DESCRIPTION: a text is the description in the language every block has. A block that has none has an empty map
		 *
		 *	@param		mixed			$description	What block.json says
		 *
		 *	@return 	array
		 */
		private static function _descriptions( mixed $description ): array {

			$texts = is_array( $description ) === true ? $description : [ \Nino\Blocks::FALLBACK => $description ];

			return array_map( static fn( mixed $text ): string => Take::shown( $text, self::MAX_DESCRIPTION ), array_filter( $texts, static fn( mixed $text, mixed $locale ): bool => is_string( $locale ) === true && is_string( $text ) === true && $text !== '', ARRAY_FILTER_USE_BOTH ) );
		}

		/**
		 *	The names of a block as a map of language => text, cut: a text is the name in the language every block has
		 *
		 *	@param		mixed			$name					What block.json says
		 *	@param		string		$key
		 *
		 *	@return 	array
		 */
		private static function _names( mixed $name, string $key ): array {

			$names = is_array( $name ) === true ? $name : [ \Nino\Blocks::FALLBACK => is_string( $name ) === true ? $name : $key ];

			return array_map( static fn( mixed $text ): string => Take::shown( $text ), array_filter( $names, static fn( mixed $text, mixed $locale ): bool => is_string( $locale ) === true && is_string( $text ) === true, ARRAY_FILTER_USE_BOTH ) );
		}

		/**
		 *	The draft of the tile of one block, held for the session: the block alone on a page of the website, a header at the top of the page and a footer at the foot of it, drawn in the stylesheet
		 *	of the working theme (Feature::request()). The pictures of the tile are the placeholders of the kernel. A block the kernel refuses, or that needs a feature that is off, has no draft: the
		 *	answer says which, and why. The request names the source, the block, the form of it that is drawn (block.tpl, or one of its variants), the language of the texts and the token it holds for this tile, which a new draft takes the place of
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiTile( array &$appData, array &$request ): void {

			if( self::gate( $appData, $request ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$locale = \Nino\Admin\Admin::postString( $data, 'locale' );

			if( $locale === '' || in_array( $locale, \Nino\Locales::getTextLocales( $appData ), true ) === false ) {
				\Nino\Http::fail( $request, 400, 'the request names no language of the website', 'theme-lab_block_language', [], 'locale' );
				return;
			}

			$named = self::_named( $request );

			if( $named === null )
				return;

			[ $kind, $key, $block ] = $named;
			$found = $kind === self::KIND ? ( $key === self::KEY ? ( self::block( $appData, $block )['folder'] ?? null ) : null ) : ( $kind === self::FEATURES ? self::_ofFeatures( $appData, $key, $block ) : ( $kind === self::WORKING ? self::_working( $appData, $key, $block ) : self::_themeBlock( $appData, $kind, $key, $block ) ) );

			if( $found === null ) {
				\Nino\Http::fail( $request, 404, 'the source has no such block', 'theme-lab_take_block', [ Take::shown( $block, \Nino\Components::NAME_LENGTH ) ], 'block' );
				return;
			}

			$read = \Nino\Blocks::validate( $appData, $block, Theme::blockParts( $found ) );

			$why = is_string( $read ) === true ? $read : self::partsProblem( $appData, $block, $found );

			// A form is block.tpl ('') or one of the variants the kernel reads of the block, by its name: a block that is refused has the one form block.tpl
			$variant = \Nino\Admin\Admin::postString( $data, 'variant' );

			if( $variant !== '' && ( $why !== '' || isset( $read['variants'][$variant] ) === false ) ) {
				\Nino\Http::fail( $request, 404, 'the block has no such variant', 'theme-lab_block_variant_unknown', [ Take::shown( $variant, 40 ) ], 'variant' );
				return;
			}

			if( $why !== '' ) {
				\Nino\Http::ok( $request, [ 'state' => 'refused', 'reason' => Take::shown( $why, 300 ) ] );
				return;
			}

			$shell = Sheet::shell( $appData, $locale );

			if( $shell === null ) {
				\Nino\Http::fail( $request, 409, 'the site has no page to draw a block on', 'theme-lab_block_shell' );
				return;
			}

			// A form that needs a feature that is off has no tile: the tile says it, and says it of that form alone
			$form = $variant === '' ? $read : $read['variants'][$variant];
			$tile = $form['missing'] === [] ? Library::tileOf( $appData, $shell['template'], $read, $locale, (string) $read['side'], $variant ) : null;

			if( $tile === null ) {
				\Nino\Http::ok( $request, [ 'state' => 'off' ] );
				return;
			}

			$draft = [ 'template' => $shell['template'], 'source' => self::_sheet( $appData, $tile['source'] ), 'fills' => $tile['fills'], 'slots' => $tile['slots'], 'locale' => $locale, 'side' => (string) $read['side'], 'hint' => '' ];
			$cut = false;

			// The folder of a block of the working theme has no parts/ (the theme has its looks in its own parts): there are no looks to add
			$looks = self::_tileLooks( $appData, $found, $form['looks'], $cut );

			// The tile is drawn in the stylesheet of the working theme with the looks of the block that the theme has not: a draft of the changes - those files - on the stamp they were made on
			if( $looks !== [] )
				$draft += [ 'files' => $looks, 'stamp' => Theme::stamp( $appData ) ];

			if( Feature::sheetPage( $appData, $draft ) === null ) {
				\Nino\Http::ok( $request, [ 'state' => 'refused', 'reason' => '' ] );
				return;
			}

			$token = \Nino\Preview::issue( $appData, Feature::TILE, Feature::PERM, $draft, \Nino\Admin\Admin::postString( $data, 'token' ), self::TILES );

			if( $token === '' ) {
				\Nino\Http::fail( $request, 500, 'the preview could not be written', 'theme-lab_block_preview' );
				return;
			}

			// The tile of a block of the working theme says the stamp it was drawn on: it is the picture of the stored theme, and a screen draws it anew where the stamp is another
			\Nino\Http::ok( $request, [ 'state' => 'ok', 'token' => $token, 'query' => \Nino\Preview::QUERY. '='. $token, 'ttl' => \Nino\Preview::TTL, 'address' => $shell['address'], 'cut' => $cut ] + ( $kind === self::WORKING ? [ 'stamp' => Theme::stamp( $appData ) ] : [] ) );
		}

		/**
		 *	The draft of the tile of the demo of a group of the working theme, held for the session: the demo the register has for the group (Components::groups()), drawn in the stylesheet of the working theme as it
		 *	is stored, without the scripts of the site - the page the preview of the lab shows for the group. The page has no demo of its own: its tile is the demo of the sections drawn as a page of the site, which the
		 *	look of the page changes (the way the tile of a look of the page is drawn, see LookPool). A group that has no demo - or none at all - has no draft: the answer says demo. The draft is one of the kind of the
		 *	tiles of the blocks (Feature::TILE) and counts in their budget (TILES): see apiTile(). The request names the group - 'page' or the key of a group - and the token it holds for this tile
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiDemoTile( array &$appData, array &$request ): void {

			if( self::gate( $appData, $request ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$group = \Nino\Admin\Admin::postString( $data, 'group' );
			$page = $group === Feature::PAGE;
			$demo = $page === true ? self::PAGE_DEMO : $group;

			if( strlen( $demo ) > \Nino\Components::NAME_LENGTH || preg_match( \Nino\Components::NAME, $demo ) !== 1 || ( \Nino\Components::groups( $appData )[$demo]['demo'] ?? '' ) === '' ) {
				\Nino\Http::ok( $request, [ 'state' => 'demo' ] );
				return;
			}

			// The group is the server's: the draft names it, the request that draws never does (Feature::request()). Nothing of the working theme is in the draft, so that the page is drawn in the stylesheet it has
			$token = \Nino\Preview::issue( $appData, Feature::TILE, Feature::PERM, [ 'demo' => $demo, 'page' => $page ], \Nino\Admin\Admin::postString( $data, 'token' ), self::TILES );

			if( $token === '' ) {
				\Nino\Http::fail( $request, 500, 'the preview could not be written', 'theme-lab_block_preview' );
				return;
			}

			\Nino\Http::ok( $request, [ 'state' => 'ok', 'token' => $token, 'query' => \Nino\Preview::QUERY. '='. $token, 'ttl' => \Nino\Preview::TTL, 'address' => '/', 'stamp' => Theme::stamp( $appData ) ] );
		}

		/**
		 *	The template a draft of a block is for the lab: the two calls of the frame and the block between them. The block is the one the tile of the Builder holds in its page
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$page					The source of a tile, as Library::tileOf() answers it
		 *
		 *	@return 	string
		 */
		private static function _sheet( array &$appData, string $page ): string {

			[ $head, $foot ] = array_pad( explode( '[[block]]', \Nino\Feature::template( $appData, '/features/Builder/templates', 'tile' ), 2 ), 2, '' );

			return Sheet::source( $appData, Tree::read( $appData, substr( $page, strlen( $head ), strlen( $page ) - strlen( $head ) - strlen( $foot ) ) ) );
		}

		/**
		 *	Take a block of a source as a copy: of a theme as Theme::take() does it (blocks/<key>), of the pool as Theme::takeFolder() does. The request names the source by its kind and key and the block by
		 *	its key in the source, and the path is made here. Soft, on the stamp the screen read. The answer says the key the copy has (its own key, or -2, -3 ... where the project or the working theme holds it, or a key of either was refused; a key only a feature holds is kept) and what the copy
		 *	leaves to do: the looks its templates name that the working theme has not, each with whether the same theme has it to be fetched - a block of the pool has none to fetch. A request with forms
		 *	takes those forms of the block and no others (takeForms())
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiTake( array &$appData, array &$request ): void {

			if( self::gate( $appData, $request ) === false )
				return;

			$named = self::_named( $request );

			if( $named === null )
				return;

			[ $kind, $key, $block ] = $named;
			$data = \Nino\Admin\Admin::postData();
			$stamp = \Nino\Admin\Admin::postString( $data, 'stamp' );
			$locale = \Nino\Admin\Admin::sessionLocale( $appData );
			$asked = self::_asked( $request, $data );

			if( $asked === false )
				return;

			if( $asked !== null ) {
				self::takeForms( $appData, $request, $kind, $key, $block, $asked, $stamp, $locale );
				return;
			}

			if( $kind === self::KIND || $kind === self::FEATURES ) {

				$found = $kind === self::FEATURES ? ( ( $folder = self::_ofFeatures( $appData, $key, $block ) ) === null ? null : [ 'own' => false, 'folder' => $folder ] ) : ( $key === self::KEY ? self::block( $appData, $block ) : null );
				$source = $kind === self::FEATURES ? self::featuresSource( $appData ) : self::source( $appData );

				if( $found === null ) {
					self::_refused( $request, [ 'code' => 'missing' ], $block );
					return;
				}

				// A block whose looks the kernel refuses is no block to take: the tile says why and has no button
				$why = self::partsProblem( $appData, $block, $found['folder'] );

				if( $why !== '' ) {
					\Nino\Http::fail( $request, 400, 'the looks of the block are not valid: '. $why, 'theme-lab_block_invalid', [ Take::shown( $block. ': '. $why, 300 ) ], 'block' );
					return;
				}

				// The block is taken as a block of a theme is: its looks are the part of a theme and are offered after it (theme-lab/take), none of them goes below blocks/<key>/
				$folder = array_filter( $found['folder'], static fn( string $path ): bool => str_starts_with( $path, self::PARTS. '/' ) === false, ARRAY_FILTER_USE_KEY );
				$mods = self::_modFiles( $appData, $found['folder'] );
				$done = Theme::takeFolder( $appData, $folder, [ 'theme' => 'theme-lab', 'name' => $source['name'], 'version' => $source['version'] ], $block, $stamp );
				$done['source'] = $source;

				if( $done['problem'] === null && self::_bringMods( $appData, $request, $block, $mods ) === false )
					return;
			}
			else {

				$done = Theme::take( $appData, $kind, $key, 'blocks/'. $block, $stamp );

				if( $done['problem'] === null ) {

					$folder = self::_themeBlock( $appData, $kind, $key, $block );

					if( $folder !== null && self::_bringMods( $appData, $request, $block, self::_modFiles( $appData, self::_calledIn( $appData, $kind, $key, $block, $folder ) ) ) === false )
						return;
				}
			}

			if( $done['problem'] !== null ) {
				self::_refused( $request, $done['problem'], $block );
				return;
			}

			self::_taken( $appData, $request, $kind, $key, $block, $done, $locale );
		}

		/**
		 *	The answer of a take that wrote: the stamp, the key the copy has, the name it was given, where it comes from and the looks the working theme is offered
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *	@param		string		$kind					The kind of the source
		 *	@param		string		$key					The key of the source
		 *	@param		string		$block				The key of the block in the source
		 *	@param		array			$done					What Theme answered, with 'source'
		 *	@param		string		$locale				The language of the session
		 *	@param		array|null	$forms				The forms the take wrote, [ [ 'form', 'as' ], ... ], and null for a take of the whole block
		 *	@param		bool			$joined				Whether the forms were put to a block the working theme had
		 */
		private static function _taken( array &$appData, array &$request, string $kind, string $key, string $block, array $done, string $locale, ?array $forms = null, bool $joined = false ): void {

			$said = [
				'stamp'		=> Theme::stamp( $appData ),
				'as'			=> $done['as'],
				'named'		=> $done['named'] === '' ? '' : Take::words( $done['named'], $locale ),
				'taken'		=> [ 'block' => $block, 'as' => $done['as'], 'source' => [ 'key' => Take::shown( $key, \Nino\Components::NAME_LENGTH ), 'name' => Take::words( $done['source']['name'] ?? '', $locale ), 'version' => Take::shown( (string) ( $done['source']['version'] ?? '' ), 32 ) ] ],
				'looks'		=> Take::looks( $appData, $kind === self::KIND ? '' : $kind, $kind === self::KIND ? '' : $key, $done['as'], $locale, $kind === self::KIND || $kind === self::FEATURES ? $block : '', $forms === null ? null : array_column( $forms, 'as' ) ),
			];

			\Nino\Http::ok( $request, $forms === null ? $said : $said + [ 'forms' => $forms, 'joined' => $joined ] );
		}

		/**
		 *	The forms a request names: the list of 'forms', where it has one. '' is block.tpl and any other name is a variant of the block
		 *
		 *	@param		array 		&$request			(reference) Current server request
		 *	@param		array			$data					What the request posted
		 *
		 *	@return 	array|false|null					The forms, each once, in the order given; null where the request names none - the whole block is taken -; false after the answer
		 */
		private static function _asked( array &$request, array $data ): array|false|null {

			if( array_key_exists( 'forms', $data ) === false )
				return null;

			$list = $data['forms'];

			if( is_array( $list ) === false || $list === [] || array_is_list( $list ) === false || count( $list ) > \Nino\Blocks::MAX_VARIANTS + 1 || count( array_filter( $list, 'is_string' ) ) !== count( $list ) ) {
				\Nino\Http::fail( $request, 400, 'the request names no form of the block', 'theme-lab_block_forms', [], 'forms' );
				return false;
			}

			return array_values( array_unique( $list ) );
		}

		/**
		 *	Take forms of a block, and no more: the block is looked for by its key in the working theme. Where the working theme has no block of that key the block is taken as a copy that has block.tpl - it is the
		 *	base of every block - and the forms named, with all its texts (the key it has is Theme::takeFolder()'s: -2 where the project or the working theme holds it, not where only a feature does). Where it has one, the forms are put to it as variants and the block
		 *	stays what it is: the template of a form has the id of its root, each text name the block has not is added and the ones it has are kept. A form whose key the block has is put under the next key that is free - lite
		 *	is lite-2, its label gets the number as well - and so is block.tpl, which a block has once: it comes as a variant that has the label of the base form of the source. The block has at most Blocks::MAX_VARIANTS
		 *	variants: where the forms would be more, nothing is written. Soft, on the stamp, one change. The answer says what was written - for each form of the request the key it has - and whether the block was there
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *	@param		string		$kind					The kind of the source
		 *	@param		string		$key					The key of the source
		 *	@param		string		$block				The key of the block in the source
		 *	@param		array			$asked				The forms, '' for block.tpl
		 *	@param		string		$stamp				The stamp the screen read
		 *	@param		string		$locale				The language of the session
		 *
		 *	@return 	void
		 */
		public static function takeForms( array &$appData, array &$request, string $kind, string $key, string $block, array $asked, string $stamp, string $locale ): void {

			if( $kind === self::KIND || $kind === self::FEATURES ) {

				$found = $kind === self::FEATURES ? self::_ofFeatures( $appData, $key, $block ) : ( $key === self::KEY ? ( self::block( $appData, $block )['folder'] ?? null ) : null );
				$source = $kind === self::FEATURES ? self::featuresSource( $appData ) : self::source( $appData );
				$says = [ 'theme' => 'theme-lab', 'name' => $source['name'], 'version' => $source['version'] ];
			}
			else {

				$found = self::_themeBlock( $appData, $kind, $key, $block );
				$source = self::_listed( $appData, $kind, $key );
				$says = $source === null ? null : [ 'theme' => $source['key'], 'name' => $source['name'], 'version' => $source['version'] ];
				$source = $source === null ? null : [ 'kind' => $source['kind'], 'key' => $source['key'], 'version' => $source['version'], 'name' => $source['name'] ];
			}

			$json = is_array( $found ) === true ? json_decode( (string) ( $found['block.json'] ?? '' ), true ) : null;

			if( $found === null || $says === null || is_array( $json ) === false || isset( $found['block.tpl'] ) === false ) {
				self::_refused( $request, [ 'code' => 'missing' ], $block );
				return;
			}

			// A block whose looks the kernel refuses is no block to take; the looks themselves are offered after the take, and none of them goes below blocks/<key>/
			$why = self::partsProblem( $appData, $block, $found );

			if( $why !== '' ) {
				\Nino\Http::fail( $request, 400, 'the looks of the block are not valid: '. $why, 'theme-lab_block_invalid', [ Take::shown( $block. ': '. $why, 300 ) ], 'block' );
				return;
			}

			// The additions of the parts go with the block: they are the tokens of a word a template calls, and no screen offers them
			// A theme holds its additions in its own parts: the ones a template of the block calls come from there
			$mods = self::_modFiles( $appData, $found + ( $kind === self::KIND || $kind === self::FEATURES ? [] : self::_calledIn( $appData, $kind, $key, $block, $found ) ) );
			$found = array_filter( $found, static fn( string $path ): bool => str_starts_with( $path, self::PARTS. '/' ) === false, ARRAY_FILTER_USE_KEY );

			// A block the kernel refuses has the one form block.tpl: any other form is none, as it is for the picture
			$read = \Nino\Blocks::validate( $appData, $block, Theme::blockParts( $found ) );
			$known = is_array( $read ) === true ? array_keys( $read['variants'] ) : [];

			foreach( $asked as $form )
				if( $form !== '' && in_array( $form, $known, true ) === false ) {
					\Nino\Http::fail( $request, 404, 'the block has no such variant', 'theme-lab_block_variant_unknown', [ Take::shown( $form, 40 ) ], 'forms' );
					return;
				}

			// The block of the working theme is read before the lock is asked for, and is the one the stamp the screen read is of
			if( $stamp !== Theme::stamp( $appData ) ) {
				self::_refused( $request, [ 'code' => 'changed' ], $block );
				return;
			}

			$mine = Sheet::partsOf( $appData, $block );
			$meta = $mine === null ? null : json_decode( $mine['json'], true );

			if( is_array( $meta ) === true ) {

				$done = self::_putForms( $appData, $request, $block, $found, $json, $asked, $mine, $meta, $stamp, $mods );

				if( $done === null )
					return;

				self::_taken( $appData, $request, $kind, $key, $block, [ 'as' => $block, 'named' => '', 'source' => $source ?? [] ] + $done, $locale, $done['forms'], true );
				return;
			}

			$kept = array_values( array_filter( $asked, static fn( string $form ): bool => $form !== '' ) );

			// Read before the forms that were not taken are left out: the kernel reads the block as the source has it
			$checked = \Nino\Blocks::validate( $appData, $block, Theme::blockParts( $found ) );
			$reads = is_array( $checked ) === true ? self::_reads( $checked, array_merge( [ '' ], $kept ) ) : null;
			$variants = [];

			foreach( is_array( $json['variants'] ?? null ) === true ? $json['variants'] : [] as $name => $variant )
				if( in_array( (string) $name, $kept, true ) === true )
					$variants[(string) $name] = $variant;

			foreach( array_keys( $found ) as $path )
				if( preg_match( '#^variants/(.+)\.tpl$#D', $path, $hit ) === 1 && isset( $variants[$hit[1]] ) === false )
					unset( $found[$path] );

			if( $variants === [] )
				unset( $json['variants'] );
			else
				$json['variants'] = $variants;

			// The standard form that was not taken is block.tpl; a block.tpl that is the standard is offered, and is left out of the choice no more
			if( ( $json['standard'] ?? '' ) !== '' && isset( $variants[$json['standard']] ) === false ) {
				$json['standard'] = '';
				unset( $json['hidden'] );
			}

			// A block that comes with some of its forms has the texts and the slots of those forms: the kernel refuses a text or a slot that no template of the block reads
			if( $reads !== null ) {

				if( is_array( $json['images'] ?? null ) === true )
					$json['images'] = array_intersect_key( $json['images'], $reads['image'] );

				foreach( $found as $path => $bytes )
					if( preg_match( '#^text/[^/]+\.json$#D', $path ) === 1 && is_array( $decoded = json_decode( $bytes, true ) ) === true )
						$found[$path] = ( $decoded === [] ? '{}' : (string) json_encode( array_intersect_key( $decoded, $reads['text'] ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ). "\n";
			}

			$found['block.json'] = (string) json_encode( $json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ). "\n";
			$done = Theme::takeFolder( $appData, $found, $says, $block, $stamp );

			if( $done['problem'] !== null ) {
				self::_refused( $request, $done['problem'], $block );
				return;
			}

			if( self::_bringMods( $appData, $request, $block, $mods ) === false )
				return;

			self::_taken( $appData, $request, $kind, $key, $block, [ 'source' => $source ] + $done, $locale, array_map( static fn( string $form ): array => [ 'form' => $form, 'as' => $form ], $asked ) );
		}

		/**
		 *	The texts and the picture slots the templates of some forms of a block read, by the name they have in the files: the kernel read them of the source (Blocks::validate()), and a name read under an id inside the
		 *	block has that id before it, so that a search in the template would not find it. A form whose template needs a component the register has not is not read to the end: the answer is null then
		 *
		 *	@param		array			$source				The answer of Blocks::validate() for the block of the source
		 *	@param		array			$forms				The forms, '' for block.tpl
		 *
		 *	@return 	array|null								[ 'image' => [ name => true ], 'text' => [ name => true ] ]
		 */
		private static function _reads( array $source, array $forms ): ?array {

			$reads = [ 'image' => [], 'text' => [] ];

			foreach( $forms as $form ) {

				$one = $form === '' ? $source : ( $source['variants'][$form] ?? null );

				if( $one === null || ( $one['missing'] ?? [] ) !== [] )
					return null;

				foreach( $one['slots'] as $slot )
					$reads[$slot['kind'] === 'image' ? 'image' : 'text'][(string) $slot['name']] = true;
			}

			return $reads;
		}

		/**
		 *	The features of the requires of a block of a source that some of its forms need: a form needs one where it calls a component that feature brings - one of a feature that is on, by the owner the
		 *	register has, or one the register has not (a feature that is off or not installed), which the kernel reads as the feature of the form in missing. A block the kernel refuses is not read to the end:
		 *	every feature it requires is needed then
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array|string	$source			The answer of Blocks::validate() for the block of the source, or its sentence
		 *	@param		array			$json					The block.json of the source, decoded
		 *	@param		array			$forms				The forms, '' for block.tpl
		 *
		 *	@return 	array											The keys of features, in the order of requires of the source
		 */
		private static function _needs( array &$appData, array|string $source, array $json, array $forms ): array {

			$requires = array_values( array_filter( is_array( $json['requires'] ?? null ) === true ? $json['requires'] : [], 'is_string' ) );

			if( $requires === [] || is_array( $source ) === false )
				return $requires;

			$needed = [];

			foreach( $forms as $form ) {

				$one = $form === '' ? $source : ( $source['variants'][$form] ?? null );

				if( $one === null )
					return $requires;

				$needed = array_merge( $needed, (array) ( $one['missing'] ?? [] ) );
				$stack = \Nino\Markup::parse( (string) $one['source'], \Nino\Components::containers( $appData ) );

				while( $stack !== [] ) {

					$node = array_pop( $stack );

					if( is_string( $name = $node['n'] ?? null ) === true && is_string( $owner = $appData[\Nino\Components::OWNERS]['names'][$name] ?? null ) === true )
						$needed[] = $owner;

					foreach( is_array( $node['c'] ?? null ) === true ? $node['c'] : [] as $child )
						$stack[] = $child;
				}
			}

			return array_values( array_intersect( $requires, $needed ) );
		}

		/**
		 *	Put forms of a block of a source to the block of that key the working theme has: see takeForms(). Nothing is written where a form is refused
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *	@param		string		$block				The key of the block, in the source and in the working theme
		 *	@param		array			$found				The files of the block of the source
		 *	@param		array			$json					Its block.json, decoded
		 *	@param		array			$asked				The forms, '' for block.tpl
		 *	@param		array			$mine					The parts of the block of the working theme, as Sheet::partsOf() has them
		 *	@param		array			$meta					Its block.json, decoded
		 *	@param		string		$stamp				The stamp the screen read
		 *	@param		array			$mods					The part.json files that bring the additions of the block's parts (_modFiles()): they are written with the forms
		 *
		 *	@return 	array|null								Theme::write()'s answer with 'forms' => [ [ 'form', 'as' ], ... ]; null after the answer
		 */
		private static function _putForms( array &$appData, array &$request, string $block, array $found, array $json, array $asked, array $mine, array $meta, string $stamp, array $mods = [] ): ?array {

			$locales = array_keys( $mine['texts'] );
			$mapped = static function( mixed $map ) use ( $locales, $block ): array {

				$map = array_filter( is_array( $map ) === true ? $map : [ $map ], static fn( mixed $text ): bool => is_string( $text ) === true && trim( $text ) !== '' );
				$out = [];

				foreach( $locales as $locale )
					$out[$locale] = (string) ( $map[$locale] ?? $map[\Nino\Blocks::FALLBACK] ?? ( $map === [] ? $block : reset( $map ) ) );

				return $out;
			};
			$variants = is_array( $meta['variants'] ?? null ) === true ? $meta['variants'] : [];

			if( count( $variants ) + count( $asked ) > \Nino\Blocks::MAX_VARIANTS ) {
				\Nino\Http::fail( $request, 409, 'the block has the most variants it may have', 'theme-lab_block_variant_most', [ \Nino\Blocks::MAX_VARIANTS ], 'forms' );
				return null;
			}

			// The labels the forms of the block have: a base form that is taken as a variant is not given one of them
			$labels = [];

			// A block that has no label shows block.tpl under its name, and a form taken from the source must not carry the same one
			foreach( array_merge( [ is_array( $meta['label'] ?? null ) === true ? $meta['label'] : $mapped( $meta['name'] ?? $block ) ], array_column( $variants, 'label' ) ) as $label )
				foreach( is_array( $label ) === true ? $label : [] as $text )
					if( is_string( $text ) === true )
						$labels[mb_strtolower( trim( $text ), 'UTF-8' )] = true;

			$id = Sheet::idOf( $appData, $mine['tpl'] );
			$files = [];
			$forms = [];

			foreach( $asked as $form ) {

				$tpl = $form === '' ? (string) ( $found['block.tpl'] ?? '' ) : (string) ( $found['variants/'. $form. '.tpl'] ?? '' );
				$label = $form === '' ? ( is_array( $json['label'] ?? null ) === true ? $json['label'] : ( $json['name'] ?? $block ) ) : ( $json['variants'][$form]['label'] ?? $form );
				$label = $mapped( $label );
				$base = $form === '' ? ( Sheet::keyOf( $label[\Nino\Blocks::FALLBACK] ?? (string) reset( $label ), Sheet::VARIANT ) ?: 'form' ) : $form;
				$as = $base;
				$number = 1;
				$text = $label;

				// A key that is taken - and, for block.tpl, a label that is - is given the next number that is free, in the key and in each label
				while( isset( $variants[$as] ) === true || ( $form === '' && count( array_filter( $text, static fn( string $one ): bool => isset( $labels[mb_strtolower( trim( $one ), 'UTF-8' )] ) ) ) > 0 ) ) {

					$number++;
					$tail = '-'. $number;
					$as = rtrim( substr( $base, 0, \Nino\Components::NAME_LENGTH - strlen( $tail ) ), '-' ). $tail;
					$text = array_map( static fn( string $one ): string => rtrim( mb_substr( trim( $one ), 0, \Nino\Blocks::MAX_NAME - strlen( ' '. $number ) ) ). ' '. $number, $label );
				}

				$entry = [ 'label' => $text ];

				if( ( $form === '' ? ( $json['hidden'] ?? false ) === true : ( $json['variants'][$form]['hidden'] ?? false ) === true ) )
					$entry['hidden'] = true;

				$variants[$as] = $entry;
				$files['blocks/'. $block. '/variants/'. $as. '.tpl'] = self::_rooted( $appData, $tpl, $id );
				$forms[] = [ 'form' => $form, 'as' => $as ];
			}

			$meta['variants'] = $variants;

			// A block that has variants has the label of the form block.tpl has
			if( is_array( $meta['label'] ?? null ) === false )
				$meta['label'] = $mapped( $meta['name'] ?? $block );

			// A name is the block's where a template of a form that was taken reads it: the kernel refuses a slot or a text that no template reads
			$source = \Nino\Blocks::validate( $appData, $block, Theme::blockParts( $found ) );
			$reads = is_array( $source ) === true ? self::_reads( $source, $asked ) : null;
			$reads ??= [ 'image' => [], 'text' => [] ];

			foreach( is_array( $json['images'] ?? null ) === true ? $json['images'] : [] as $slot => $one )
				if( ( is_array( $meta['images'] ?? null ) === false || array_key_exists( $slot, $meta['images'] ) === false ) && isset( $reads['image'][(string) $slot] ) === true )
					$meta['images'][$slot] = $one;

			// The block keeps the features the forms that were taken need: those of requires of the source, joined to the ones the block has, each once. The kernel takes at most eight
			$needs = self::_needs( $appData, $source, $json, $asked );

			if( $needs !== [] ) {

				$meta['requires'] = array_values( array_unique( array_merge( array_values( array_filter( is_array( $meta['requires'] ?? null ) === true ? $meta['requires'] : [], 'is_string' ) ), $needs ) ) );

				if( count( $meta['requires'] ) > self::MAX_REQUIRES ) {
					\Nino\Http::fail( $request, 409, 'the block would require more features than it may', 'theme-lab_block_requires_most', [ self::MAX_REQUIRES ], 'forms' );
					return null;
				}
			}

			$flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
			$files['blocks/'. $block. '/block.json'] = (string) json_encode( $meta, $flags ). "\n";

			// The texts are the block's, shared by its forms: a name the forms that were taken read and the block has not is added in each language, the ones it has stay; a name that none of them reads is not added, as the kernel refuses it
			$words = [];

			foreach( $found as $path => $bytes )
				if( preg_match( '#^text/([^/]+)\.json$#D', $path, $one ) === 1 && is_array( $decoded = json_decode( $bytes, true ) ) === true )
					$words[$one[1]] = $decoded;

			foreach( $locales as $locale ) {

				$have = json_decode( (string) $mine['texts'][$locale], true );
				$have = is_array( $have ) === true ? $have : [];
				$added = false;

				foreach( $words[\Nino\Blocks::FALLBACK] ?? [] as $name => $text )
					if( array_key_exists( $name, $have ) === false && isset( $reads['text'][(string) $name] ) === true ) {
						$have[$name] = $words[$locale][$name] ?? $text;
						$added = true;
					}

				if( $added === true )
					$files['blocks/'. $block. '/text/'. $locale. '.json'] = ( $have === [] ? '{}' : (string) json_encode( $have, $flags ) ). "\n";
			}

			$done = Theme::write( $appData, $files + $mods, $stamp );

			if( $done['problem'] !== null ) {
				self::_refused( $request, $done['problem'], $block );
				return null;
			}

			return [ 'forms' => $forms ] + $done;
		}

		/**
		 *	Take one look of a block of the pool into the working theme as a copy, the way Theme::take() takes a look of a theme: the look has the entry and the css the block's part has - Theme::takeLook() puts them
		 *	beside the looks of the part of the working theme, with the source { theme: theme-lab, name: the block pool, version: the version of the feature } - and a look of the working theme is not replaced
		 *	unless $how says replace. The block is looked for in the pool by its key, and the look by the path that is made of its words; a block or a look the pool has not is the problem missing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$block				The key of the block in the pool
		 *	@param		string		$path					parts/<group>/looks/<component>.<look>.css
		 *	@param		string		$stamp				As current() or stamp() answered it
		 *	@param		string		$how					'' or 'replace'
		 *	@param		string		$kind					FEATURES where the block is one of the blocks of the features, else the pool
		 *
		 *	@return 	array											As Theme::take() answers it for a look, with the pool - or the blocks of the features - as the source
		 */
		public static function takeLook( array &$appData, string $block, string $path, string $stamp, string $how = '', string $kind = self::KIND ): array {

			$source = $kind === self::FEATURES ? self::featuresSource( $appData ) : self::source( $appData );
			$says = [ 'theme' => 'theme-lab', 'name' => $source['name'], 'version' => $source['version'] ];
			$folder = self::folderOf( $appData, $kind, $block ) ?? [];
			$json = json_decode( (string) ( $folder[preg_replace( '#/looks/[^/]+$#D', '/part.json', $path )] ?? '' ), true );

			$entry = is_array( $json ) === true && preg_match( '#^parts/[^/]+/looks/([^/.]+)\.([^/.]+)\.css$#D', $path, $found ) === 1 ? ( $json['looks'][$found[1]][$found[2]] ?? null ) : null;

			// A look the pool has neither css nor tokens of is none of the block's looks
			$done = Theme::takeLook( $appData, isset( $folder[$path] ) === true || Theme::tokened( $entry ) === true ? (array) $json : [], $folder[$path] ?? null, $says, $path, $stamp, $how );
			$done['source'] = $source;

			if( $done['problem'] !== null && ( $done['problem']['code'] ?? '' ) === 'missing' )
				$done['problem']['params'] = [ $block ];

			return $done;
		}

		// --- the own pool: copy, duplicate, remove and download -----------------------------------------------------------

		/**
		 *	The key of a block of a request that names one: a key as a component is named, and the one the block of the pool or the working theme has
		 *
		 *	@internal		Shared with the look pool of the Theme lab (ThemeLab\LookPool), which names an entry the same way and says it with a code of its own
		 *
		 *	@param		array			&$request
		 *	@param		string		$block				What the request posted
		 *	@param		string		$field				The field of the screen that has it
		 *	@param		string		$code					The code of the refusal
		 *	@param		string		$says					The words of the refusal for the log
		 *
		 *	@return 	bool											False after the answer
		 */
		public static function keyed( array &$request, string $block, string $field = 'block', string $code = 'theme-lab_take_block', string $says = 'the request names no block' ): bool {

			if( strlen( $block ) <= \Nino\Components::NAME_LENGTH && preg_match( \Nino\Components::NAME, $block ) === 1 )
				return true;

			\Nino\Http::fail( $request, 400, $says, $code, [ Take::shown( $block, \Nino\Components::NAME_LENGTH ) ], $field );

			return false;
		}

		/**
		 *	Whether a folder is an entry of the block pool: it has a block.json
		 *
		 *	@param		array			$folder				path below the folder of the block => bytes
		 *
		 *	@return 	bool
		 */
		private static function _isBlock( array $folder ): bool {
			return isset( $folder['block.json'] ) === true;
		}

		/**
		 *	The refusal that a write of the pool answers with: the pool is full, or the folder could not be written
		 *
		 *	@param		array			&$request
		 *	@param		string		$code					What write() answered
		 *	@param		string		$block				The key of the block
		 */
		private static function _unwritten( array &$request, string $code, string $block ): void {

			$limits = \Nino\Packages::LIMITS[\Nino\Packages::THEME];

			if( $code === 'full' )
				\Nino\Http::fail( $request, 409, 'the own pool is full', 'theme-lab_pool_full', [ self::MOST, $limits['files'], intdiv( $limits['bytes'], 1048576 ) ] );
			else
				\Nino\Http::fail( $request, 500, 'the block could not be written to the pool', 'theme-lab_pool_write', [ Take::shown( $block, \Nino\Components::NAME_LENGTH ) ] );
		}

		/**
		 *	Run something that writes the own pool under its lock - the one lock of the own block pool and the own look pool, which lie in the same folder of the data
		 *
		 *	@internal		Shared with the look pool of the Theme lab (ThemeLab\LookPool)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		\Closure	$run
		 *
		 *	@return 	mixed											What $run answers; null where the lock could not be had
		 */
		public static function under( array &$appData, \Closure $run ): mixed {

			$held = \Nino\Filesystem::isLocked( $appData, self::LOCK );

			if( $held === false && \Nino\Filesystem::lockFile( $appData, self::LOCK ) === false )
				return null;

			try {
				return $run();
			}
			finally {

				if( $held === false )
					\Nino\Filesystem::unlockFile( $appData, self::LOCK );
			}
		}

		/**
		 *	What a write that was cut off left in the folder of the own pool: a name with a dot before it. A block that was moved aside to be replaced, whose replacement did not arrive,
		 *	is put back; the rest is removed
		 *
		 *	@internal		Shared with the look pool of the Theme lab (ThemeLab\LookPool)
		 *
		 *	@param		string		$base					The folder of the own pool
		 */
		public static function sweep( string $base ): void {

			foreach( (array) scandir( $base ) as $name ) {

				if( is_string( $name ) === false || $name === '' || $name[0] !== '.' || $name === '.' || $name === '..' )
					continue;

				$back = str_starts_with( $name, self::OLD ) === true ? substr( $name, strlen( self::OLD ) ) : '';

				if( $back !== '' && file_exists( $base. '/'. $back ) === false && is_link( $base. '/'. $back ) === false && @rename( $base. '/'. $name, $base. '/'. $back ) === true )
					continue;

				\Nino\Filesystem::removeDir( $base. '/'. $name );
			}
		}

		/**
		 *	Take an entry away from the own pool, under the lock: it is moved to a folder with a dot before the key - the rest of a write that was cut off goes first - and removed there, so that a reader never sees half of it
		 *
		 *	@internal		Shared with the look pool of the Theme lab (ThemeLab\LookPool)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$own					The virtual path of the folder of the own pool
		 *	@param		string		$key					The key of the entry, which the caller has found in the folder
		 *
		 *	@return 	bool											Whether the entry is gone; false where it could not be moved or the lock could not be had
		 */
		public static function away( array &$appData, string $own, string $key ): bool {

			$base = \Nino\Filesystem::path( $appData, $own );

			$done = self::under( $appData, static function() use ( $base, $key ): bool {

				self::sweep( $base );

				return @rename( $base. '/'. $key, $base. '/'. self::GONE. $key ) === true || is_dir( $base. '/'. $key ) === false;
			} );

			if( $done !== true )
				return false;

			\Nino\Filesystem::removeDir( $base. '/'. self::GONE. $key );

			return true;
		}

		/**
		 *	Whether the kernel refused a block only because a template calls a component the register does not have: the feature that brings it is off, or it is not installed. A feature that is
		 *	off is known by the folders components/<name>/ it keeps; the name of a component of a feature that is not installed is known nowhere, and the kernel says "unknown (<name>)" of it.
		 *	Measured with Forms and Hours uninstalled: the download of a pool with a block that calls [form] was refused for it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$folder				path below the folder of the block => bytes
		 *	@param		string		$read					The sentence the kernel refused the block with
		 *
		 *	@return 	bool
		 */
		private static function _callsOff( array &$appData, array $folder, string $read ): bool {

			$absent = [];

			// The names of the folders components/<name>/ of the features that are off: the kernel reads nothing else of a feature that is off (as Blocks does for the key of 'missing')
			foreach( \Nino\Features::all( $appData ) as $feature )
				if( $feature['active'] === false && is_dir( $feature['dir']. '/components' ) === true )
					foreach( (array) @scandir( $feature['dir']. '/components' ) as $entry )
						if( is_string( $entry ) === true && $entry !== '' && $entry[0] !== '.' && is_dir( $feature['dir']. '/components/'. $entry ) === true )
							$absent[$entry] = true;

			foreach( $folder as $path => $bytes )
				if( ( $path === 'block.tpl' || str_starts_with( (string) $path, 'variants/' ) === true ) && preg_match_all( '/\[([a-z][a-z0-9-]*)[\s\]\/]/', $bytes, $found ) > 0 )
					foreach( $found[1] as $name )
						if( isset( $appData[\Nino\Components::REGISTRY][$name] ) === false && ( isset( $absent[$name] ) === true || str_contains( $read, 'unknown ('. $name. ')' ) === true ) )
							return true;

			return false;
		}

		/**
		 *	Whether a folder of a block fits the own pool beside the other blocks of it: at most MOST blocks, and the files and the bytes of a theme in all of them, as a reading of the pool counts
		 *	them - a block that was written and then is not read for a limit would be gone from the list
		 *
		 *	@param		string		$base					The folder of the own pool
		 *	@param		string		$key					The key of the block that is written - it takes the place of the one that has the key
		 *	@param		array			$folder				path below the folder of the block => bytes
		 *
		 *	@return 	bool
		 */
		private static function _fits( string $base, string $key, array $folder ): bool {

			$limits = \Nino\Packages::LIMITS[\Nino\Packages::THEME];
			$names = array_values( array_diff( self::folders( $base ), [ $key ] ) );
			$files = count( $folder );
			$bytes = array_sum( array_map( 'strlen', $folder ) );

			if( count( $names ) + 1 > self::MOST )
				return false;

			// A folder that cannot be read counts what was read of it before the limit: a pool at its limit has no room
			foreach( $names as $name )
				self::folder( $base. '/'. $name, $name, $files, $bytes );

			return $files <= $limits['files'] && $bytes <= $limits['bytes'];
		}

		/**
		 *	The folder of a block written into the own pool, under the lock of the caller: into a folder with a dot before the key, which is then renamed to the key - the block that has the key is
		 *	moved aside first and removed once the new one is in place. Every path is held to the form a path has in a theme
		 *
		 *	@internal		Shared with the look pool of the Theme lab (ThemeLab\LookPool): the folder of the own pool and what an entry of it has to be are the caller's
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$own					The virtual path of the folder of the own pool
		 *	@param		string		$key					The key of the block
		 *	@param		array			$folder				path below the folder of the block => bytes
		 *	@param		\Closure	$entry				Whether the folder is an entry of that pool: it is given the folder and answers a bool
		 *
		 *	@return 	string										'' once it is written; full where the pool has no room for it; write where it could not be written
		 */
		public static function write( array &$appData, string $own, string $key, array $folder, \Closure $entry ): string {

			\Nino\Filesystem::forceDir( $appData, $own );

			$base = \Nino\Filesystem::path( $appData, $own );

			if( is_dir( $base ) === false || is_link( $base ) === true || preg_match( \Nino\Components::NAME, $key ) !== 1 || $entry( $folder ) !== true )
				return 'write';

			foreach( array_keys( $folder ) as $path )
				if( self::_shaped( $key, (string) $path ) === false )
					return 'write';

			self::sweep( $base );

			if( self::_fits( $base, $key, $folder ) === false )
				return 'full';

			$work = $base. '/'. self::WORK. $key;
			$old = $base. '/'. self::OLD. $key;
			$target = $base. '/'. $key;

			if( @mkdir( $work, 0755 ) === false )
				return 'write';

			foreach( $folder as $path => $bytes ) {

				$file = $work. '/'. $path;

				if( ( is_dir( dirname( $file ) ) === false && @mkdir( dirname( $file ), 0755, true ) === false ) || @file_put_contents( $file, $bytes ) !== strlen( $bytes ) ) {
					\Nino\Filesystem::removeDir( $work );

					return 'write';
				}
			}

			$aside = file_exists( $target ) === true || is_link( $target ) === true;

			if( $aside === true && @rename( $target, $old ) === false ) {
				\Nino\Filesystem::removeDir( $work );

				return 'write';
			}

			if( @rename( $work, $target ) === false ) {

				if( $aside === true )
					@rename( $old, $target );

				\Nino\Filesystem::removeDir( $work );

				return 'write';
			}

			\Nino\Filesystem::removeDir( $old );

			return '';
		}

		/**
		 *	The looks a block names that no schema of a component has: the looks of block.tpl and of each variant that are not among the looks the component says of itself. They are the block's own
		 *	looks - made in a theme, and only reported when the block goes into the pool: copying brings no look, and the pool block is shown in the standard look for them. Only a component the website has is judged: a block of a feature that is off is
		 *	shown as such
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$read					What \Nino\Blocks::validate() answered
		 *
		 *	@return 	array											[ [ 'component', 'look' ], ... ] by component and look
		 */
		private static function _looks( array &$appData, array $read ): array {

			$named = [];

			foreach( array_merge( [ (array) ( $read['looks'] ?? [] ) ], array_column( (array) ( $read['variants'] ?? [] ), 'looks' ) ) as $looks )
				foreach( is_array( $looks ) === true ? $looks : [] as $component => $words )
					foreach( (array) $words as $look )
						$named[(string) $component][(string) $look] = true;

			ksort( $named );

			$out = [];

			foreach( $named as $component => $words ) {

				if( isset( $appData[\Nino\Components::REGISTRY][$component] ) === false )
					continue;

				$schema = (array) ( $appData[\Nino\Components::REGISTRY][$component]['looks'] ?? [] );
				ksort( $words );

				foreach( array_keys( $words ) as $look )
					if( in_array( (string) $look, $schema, true ) === false )
						$out[] = [ 'component' => Take::shown( $component, \Nino\Components::NAME_LENGTH ), 'look' => Take::shown( (string) $look, \Nino\Components::NAME_LENGTH ) ];
			}

			return $out;
		}

		/**
		 *	Copy a block of the working theme into the own pool, under the key it has. Where the pool holds that key the answer is theme-lab_pool_ask - the block that is replaced, the own or the
		 *	delivered one, with the looks the block names that no schema has - and nothing is written until the request says over. The folder is the one Theme::blockFolder() reads, every
		 *	file of it; the block goes through the kernel's check first. On the stamp the screen read
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiCopy( array &$appData, array &$request ): void {

			if( self::gate( $appData, $request ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$block = \Nino\Admin\Admin::postString( $data, 'block' );

			if( self::keyed( $request, $block ) === false )
				return;

			if( \Nino\Admin\Admin::postString( $data, 'stamp' ) !== Theme::stamp( $appData ) ) {
				\Nino\Http::fail( $request, 409, 'the working theme was changed meanwhile', 'theme-lab_changed' );
				return;
			}

			$folder = Theme::blockFolder( $appData, $block );

			if( isset( $folder['block.json'] ) === false ) {
				\Nino\Http::fail( $request, 404, 'the working theme has no such block', 'theme-lab_take_block', [ Take::shown( $block, \Nino\Components::NAME_LENGTH ) ], 'block' );
				return;
			}

			$read = \Nino\Blocks::validate( $appData, $block, Theme::blockParts( $folder ) );

			if( is_string( $read ) === true ) {
				\Nino\Http::fail( $request, 400, 'the block is not valid: '. $read, 'theme-lab_block_invalid', [ Take::shown( $read, 300 ) ], 'block' );
				return;
			}

			$held = self::block( $appData, $block );
			$looks = self::_looks( $appData, $read );

			if( ( $held !== null || $looks !== [] ) && ( $data['over'] ?? false ) !== true ) {

				$json = json_decode( (string) ( $held['folder']['block.json'] ?? '' ), true );

				\Nino\Http::fail( $request, 409, 'the block has to be confirmed', 'theme-lab_pool_ask', [ $block ], 'block' );
				$request['/nino/http/response']['body'] += [
					'key'			=> $block,
					'held'		=> $held === null ? null : [ 'own' => $held['own'], 'name' => Take::words( self::_names( is_array( $json ) === true ? ( $json['name'] ?? null ) : null, $block ), \Nino\Admin\Admin::sessionLocale( $appData ) ) ],
					'looks'		=> $looks,
				];

				return;
			}

			// The additions the templates of the block call go with it, as the parts of the block that bring them: the working theme holds their tokens, and a copy without them draws the word as nothing
			$folder += self::_callMods( $appData, $read );

			$code = self::under( $appData, static function() use ( &$appData, $block, $folder ): string { return self::write( $appData, self::OWN, $block, $folder, self::_isBlock( ... ) ); } ) ?? 'write';

			if( $code !== '' ) {
				self::_unwritten( $request, $code, $block );
				return;
			}

			\Nino\Http::ok( $request, [ 'key' => $block, 'replaced' => $held !== null, 'looks' => $looks ] );
		}

		/**
		 *	The root id of a duplicate: the one the key makes among the blocks of the library, told apart from the ids of the blocks the pool has as well - two duplicates of one block differ in
		 *	the key and may come to one id. The id of a root of a block of a page does not end in -<number> (Sheet::rootId())
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The key of the duplicate
		 *	@param		string		$side					page, header or footer
		 *
		 *	@return 	string
		 */
		private static function _rootId( array &$appData, string $key, string $side ): string {

			$stem = Sheet::rootId( $appData, $key, '', $side );
			$id = $stem;
			$taken = [];

			foreach( self::read( $appData )['blocks'] as $one ) {

				$read = \Nino\Blocks::validate( $appData, $one['key'], Theme::blockParts( $one['folder'] ) );

				if( is_array( $read ) === true && is_string( $read['id'] ?? null ) === true )
					$taken[$read['id']] = true;
			}

			for( $number = 2; isset( $taken[$id] ) === true && $number < 1000; $number++ ) {

				$tail = '-'. ( $number <= 26 ? chr( 96 + $number ) : chr( 96 + intdiv( $number - 1, 26 ) ). chr( 97 + ( $number - 1 ) % 26 ) );
				$id = rtrim( substr( $stem, 0, Sheet::ID - strlen( $tail ) ), '-' ). $tail;
			}

			return $id;
		}

		/**
		 *	A template with another id at its root: the id of the root and every id inside it that begins with it, as the editor of a block keeps one (Keep)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$tpl					The text of block.tpl or of a variant
		 *	@param		string		$id						The id the root is to have
		 *
		 *	@return 	string
		 */
		private static function _rooted( array &$appData, string $tpl, string $id ): string {

			$registry = \Nino\Components::components( $appData );
			$nodes = Tree::read( $appData, $tpl );
			$at = Custom::frameRoot( $nodes );
			$name = $at === null || isset( $registry[$nodes[$at]['n']] ) === false ? '' : Tree::idAttribute( $registry[$nodes[$at]['n']] );
			$was = $name === '' ? '' : (string) ( $nodes[$at]['a'][$name] ?? '' );

			if( $was === '' || $was === $id )
				return $tpl;

			$nodes[$at] = Tree::renamed( $nodes[$at], $registry, $was, $id );

			return \Nino\Markup::write( $nodes, \Nino\Components::containers( $appData ) );
		}

		/**
		 *	The first key of $key, $key-2, $key-3 ... that neither the delivered nor the own pool has, cut so that it is at most as long as a key may be
		 *
		 *	@internal		Shared with the look pool of the Theme lab (ThemeLab\LookPool): the two folders of the pool are the caller's
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key
		 *	@param		string		$delivered		The virtual path of the folder the feature delivers, below the folder of the features
		 *	@param		string		$own					The virtual path of the folder of the own pool
		 *
		 *	@return 	string										'' where none is free
		 */
		public static function free( array &$appData, string $key, string $delivered, string $own ): string {

			$held = array_flip( array_merge( self::folders( \Nino\Features::dir(). $delivered ), self::folders( \Nino\Filesystem::path( $appData, $own ) ) ) );

			for( $number = 2; $number < 1000; $number++ ) {

				$tail = '-'. $number;
				$as = rtrim( substr( $key, 0, \Nino\Components::NAME_LENGTH - strlen( $tail ) ), '-' ). $tail;

				if( isset( $held[$as] ) === false )
					return $as;
			}

			return '';
		}

		/**
		 *	Duplicate a block of any source into the own pool: under the first free key of $key-2, $key-3 ..., with the names the request gives, the source it was taken from and a root id of its
		 *	own. The request names the source and the block, never a path
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiDuplicate( array &$appData, array &$request ): void {

			if( self::gate( $appData, $request ) === false )
				return;

			$named = self::_named( $request );

			if( $named === null )
				return;

			[ $kind, $key, $block ] = $named;
			$names = [];

			foreach( is_array( \Nino\Admin\Admin::postData()['names'] ?? null ) === true ? \Nino\Admin\Admin::postData()['names'] : [] as $locale => $text )
				if( is_string( $locale ) === true && is_string( $text ) === true && trim( $text ) !== '' )
					$names[$locale] = mb_substr( trim( $text ), 0, \Nino\Blocks::MAX_NAME );

			if( $names === [] ) {
				\Nino\Http::fail( $request, 400, 'the block has no name', 'theme-lab_pool_names', [], 'names' );
				return;
			}

			if( $kind === self::KIND ) {

				$found = $key === self::KEY ? ( self::block( $appData, $block )['folder'] ?? null ) : null;
				$says = $found === null ? null : [ 'theme' => 'theme-lab', 'name' => self::source( $appData )['name'], 'version' => self::source( $appData )['version'] ];
			}
			else if( $kind === self::FEATURES ) {

				$found = self::_ofFeatures( $appData, $key, $block );
				$says = $found === null ? null : [ 'theme' => 'theme-lab', 'name' => self::FEATURES_NAME, 'version' => self::source( $appData )['version'] ];
			}
			else {

				$found = self::_themeBlock( $appData, $kind, $key, $block );
				$source = self::_listed( $appData, $kind, $key );
				$says = $source === null ? null : [ 'theme' => $source['key'], 'name' => $source['name'], 'version' => $source['version'] ];
			}

			if( $found === null || $says === null || isset( $found['block.json'] ) === false ) {
				\Nino\Http::fail( $request, 404, 'the source has no such block', 'theme-lab_take_block', [ Take::shown( $block, \Nino\Components::NAME_LENGTH ) ], 'block' );
				return;
			}

			$json = json_decode( $found['block.json'], true );
			$side = (string) ( \Nino\Blocks::validate( $appData, $block, Theme::blockParts( $found ) )['side'] ?? 'page' );

			if( is_array( $json ) === false || \Nino\Packages::sourceValid( $says ) === false ) {
				\Nino\Http::fail( $request, 400, 'the block is not valid', 'theme-lab_block_invalid', [ 'block.json' ], 'block' );
				return;
			}

			// The names a block has are the ones of the languages of its texts and no others (the kernel holds a block to it): a name the request gives for a language the block has replaces the one it has,
			// and a language the request leaves out keeps its name. A block whose name is no map has the first name the request gives
			$name = is_array( $json['name'] ?? null ) === true ? array_replace( $json['name'], array_intersect_key( $names, $json['name'] ) ) : (string) reset( $names );

			$made = self::under( $appData, static function() use ( &$appData, $found, $json, $says, $name, $block, $side ): array {

				$as = self::free( $appData, $block, self::DELIVERED, self::OWN );

				if( $as === '' )
					return [ 'code' => 'full' ];

				$id = self::_rootId( $appData, $as, $side );
				$folder = $found;

				foreach( array_keys( $folder ) as $path )
					if( $path === 'block.tpl' || ( str_starts_with( $path, 'variants/' ) === true && str_ends_with( $path, '.tpl' ) === true ) )
						$folder[$path] = self::_rooted( $appData, $folder[$path], $id );

				$folder['block.json'] = (string) json_encode( array_replace( $json, [ 'name' => $name, 'source' => $says ] ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n";

				$read = \Nino\Blocks::validate( $appData, $as, Theme::blockParts( $folder ) );

				// As in the file: a block that calls a component the register has not (the feature is off or not installed) may be refused by the kernel for want of the schema, and is duplicated all the same
				if( is_string( $read ) === true && self::_callsOff( $appData, $folder, $read ) === false )
					return [ 'code' => 'invalid', 'reason' => $read ];

				return [ 'code' => self::write( $appData, self::OWN, $as, $folder, self::_isBlock( ... ) ), 'key' => $as ];
			} ) ?? [ 'code' => 'write' ];

			if( $made['code'] === 'invalid' ) {
				\Nino\Http::fail( $request, 400, 'the block is not valid: '. $made['reason'], 'theme-lab_block_invalid', [ Take::shown( $made['reason'], 300 ) ], 'names' );
				return;
			}

			if( $made['code'] !== '' ) {
				self::_unwritten( $request, $made['code'], $block );
				return;
			}

			\Nino\Http::ok( $request, [ 'key' => $made['key'], 'from' => $block ] );
		}

		/**
		 *	Take a block of the own pool away: the one that is the project's, never one the feature delivers. The key is looked for in the folders of the own pool. A delivered block of the same key
		 *	is the block of the pool once more; the answer says so (shown)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiRemove( array &$appData, array &$request ): void {

			if( self::gate( $appData, $request ) === false )
				return;

			$block = \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'block' );

			if( self::keyed( $request, $block ) === false )
				return;

			$base = \Nino\Filesystem::path( $appData, self::OWN );
			$shown = in_array( $block, self::folders( \Nino\Features::dir(). self::DELIVERED ), true ) === true;

			if( in_array( $block, self::folders( $base ), true ) === false ) {

				if( $shown === true )
					\Nino\Http::fail( $request, 409, 'the block is delivered with the feature', 'theme-lab_pool_own', [ $block ], 'block' );
				else
					\Nino\Http::fail( $request, 404, 'the pool has no such block', 'theme-lab_take_block', [ $block ], 'block' );

				return;
			}

			if( self::away( $appData, self::OWN, $block ) === false ) {
				self::_unwritten( $request, 'write', $block );
				return;
			}

			\Nino\Http::ok( $request, [ 'key' => $block, 'shown' => $shown ] );
		}

		/**
		 *	How many entries the archive of the file of the pool has at most, for the writer and for every reader of the file. The file holds the files of three folders, each within the files of a theme - the blocks
		 *	of pool/, the delivered entries and the own ones of pool-looks/ - and the folders they stand in, and a reader counts all of it together: the entries of one theme (Packages::entries()) are the files of
		 *	one folder and its folders, so the file is given the entries of three themes. Measured with the most entries both folders of the look pool list (400 delivered and 200 own, each with the css of its
		 *	look) and the blocks the feature delivers: 4174 entries, which the 4002 of two themes do not hold; with the 1.74 files for an entry of the delivered looks they are 3830
		 *
		 *	@return 	int
		 */
		public static function fileEntries(): int {
			return 3 * \Nino\Packages::entries( \Nino\Packages::THEME );
		}

		/**
		 *	The whole pool as a file: every block of the delivered pool and of the own one - the own block of a key is the one - as pool/<block>/... and every entry of the look pool the same way as
		 *	pool-looks/<entry>/... (LookPool::pack()), in one .tar.gz of the limits of a theme below the folder ThemeLab/. Each block and each entry goes through the kernel's check first; one it refuses, a folder
		 *	that cannot be read and a pool that is over a limit refuse the file with the reason, and nothing is answered but that. The file is the pool of both kinds and not an addition to it: it replaces the
		 *	folders pool/ and pool-looks/ of this feature in its repository, and no other folder of the feature
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiDownload( array &$appData, array &$request ): void {

			if( self::gate( $appData, $request ) === false )
				return;

			$limits = \Nino\Packages::LIMITS[\Nino\Packages::THEME];
			$large = [ self::MOST, $limits['files'], intdiv( $limits['bytes'], 1048576 ) ];
			$keys = array_values( array_unique( array_merge( self::folders( \Nino\Features::dir(). self::DELIVERED ), self::folders( \Nino\Filesystem::path( $appData, self::OWN ) ) ) ) );
			sort( $keys, SORT_STRING );

			if( count( $keys ) > self::MOST * 2 ) {
				\Nino\Http::fail( $request, 409, 'the pool is too large for a file', 'theme-lab_pool_large', $large );
				return;
			}

			$files = [];

			foreach( $keys as $key ) {

				$found = self::block( $appData, $key );

				if( $found === null ) {

					// A folder with no block.json is no block; a block whose folder cannot be read is a fault of the pool, and a file that left it out would delete the block from the repository
					if( is_file( \Nino\Features::dir(). self::DELIVERED. '/'. $key. '/block.json' ) === true || is_file( \Nino\Filesystem::path( $appData, self::OWN ). '/'. $key. '/block.json' ) === true ) {
						\Nino\Http::fail( $request, 400, 'the block cannot be read', 'theme-lab_block_invalid', [ Take::shown( $key. ': the folder cannot be read', 300 ) ], 'block' );
						return;
					}

					continue;
				}

				$read = \Nino\Blocks::validate( $appData, $key, Theme::blockParts( $found['folder'] ) );

				// A block that calls a component the register has not (the feature is off or not installed) is packed all the same: the kernel cannot read the call without the schema and refuses it for that, and a file
				// that left it out would delete it from the repository. What is refused for another reason stays refused
				if( is_string( $read ) === true && self::_callsOff( $appData, $found['folder'], $read ) === false ) {
					\Nino\Http::fail( $request, 400, 'the block is not valid: '. $read, 'theme-lab_block_invalid', [ Take::shown( $key. ': '. $read, 300 ) ], 'block' );
					return;
				}

				// The looks of a block go with it, and a file that packs a block whose looks the kernel refuses would put it into the repository
				$why = is_array( $read ) === true ? self::partsProblem( $appData, $key, $found['folder'] ) : '';

				if( $why !== '' ) {
					\Nino\Http::fail( $request, 400, 'the looks of the block are not valid: '. $why, 'theme-lab_block_invalid', [ Take::shown( $key. ': '. $why, 300 ) ], 'block' );
					return;
				}

				foreach( $found['folder'] as $path => $bytes )
					$files['pool/'. $key. '/'. $path] = $bytes;
			}

			// The entries of the look pool are counted for themselves: MOST of them in a folder, and the files of the blocks, the files of the delivered entries and the files of the own ones (LookPool::pack()) each
			// within the files of a theme. What all are together is the limit of the archive (the entries and the bytes of Archive::write())
			if( count( $files ) > $limits['files'] ) {
				\Nino\Http::fail( $request, 409, 'the pool is too large for a file', 'theme-lab_pool_large', $large );
				return;
			}

			$looks = LookPool::pack( $appData );

			if( ( $looks['fault']['code'] ?? '' ) === 'large' ) {
				\Nino\Http::fail( $request, 409, 'the pool is too large for a file', 'theme-lab_pool_large', $large );
				return;
			}

			if( $looks['fault'] !== null ) {
				\Nino\Http::fail( $request, 400, 'the look cannot be packed: '. $looks['fault']['reason'], 'theme-lab_pool_look_invalid', [ Take::shown( $looks['fault']['key'], \Nino\Components::NAME_LENGTH ), Take::shown( $looks['fault']['reason'], 300 ) ], 'entry' );
				return;
			}

			$files += $looks['files'];

			$entries = self::fileEntries();

			// The one folder of the file is the folder of this feature, which holds pool/ and pool-looks/: a reader that takes it back is given the paths below it
			$bytes = \Nino\Archive::write( 'ThemeLab', $files, $entries, \Nino\Blocks::MAX_PICTURE, $limits['bytes'], 0 );

			if( is_array( $bytes ) === true ) {

				$code = (string) $bytes['code'];
				\Nino\Http::fail( $request, 409, 'the file cannot be made: '. $code, in_array( $code, [ \Nino\Archive::COUNT, \Nino\Archive::TOTAL_SIZE, \Nino\Archive::FILE_SIZE ], true ) === true ? 'theme-lab_pool_large' : 'theme-lab_pool_archive', in_array( $code, [ \Nino\Archive::COUNT, \Nino\Archive::TOTAL_SIZE, \Nino\Archive::FILE_SIZE ], true ) === true ? $large : [ $code ] );
				return;
			}

			// What leaves is what a reader takes back as the same files, and the file is no larger than the catalogue takes a theme
			$back = \Nino\Archive::read( $bytes, 'ThemeLab', $entries, \Nino\Blocks::MAX_PICTURE, $limits['bytes'] );

			if( strlen( $bytes ) > \Nino\Catalogue::ARCHIVE_BYTES[\Nino\Packages::THEME] || is_array( $back ) === false || $back != $files ) {
				\Nino\Http::fail( $request, 409, 'the pool is too large for a file', 'theme-lab_pool_large', $large );
				return;
			}

			\Nino\Http::download( $request, $bytes, 'theme-lab-pool-'. self::source( $appData )['version']. '-'. gmdate( 'Y-m-d' ). '.tar.gz', 'application/gzip' );
		}
	}
}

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
	 *										theme-lab/pool-list lists the sources and every block of every source in one answer - a source is the pool or a theme of Theme::takeSources(), and a block is told by its source (kind and
	 *										key) and its key, never by the key alone, for two sources have blocks of the same key. theme-lab/pool-tile makes the draft of one block for the preview of the kernel (kind
	 *										Feature::TILE): the block alone on a page of the website, drawn in the stylesheet of the working theme, a header at the top of the page and a footer at its foot. The request names the
	 *										source and the key, never a path, and the source and the folder of the block are looked for in what is there. theme-lab/pool-take copies a block into the working theme: of a theme as
	 *										Theme::take() does, of the pool as Theme::takeFolder() does, with the source { theme: theme-lab, name: the block pool, version: the version of the feature }. Every action asks for
	 *										the right of the panel and for a website that is a theme website; looking and taking change nothing of a source
	 *
	 *										The own pool is written by four actions. theme-lab/pool-copy puts the folder of a block of the working theme (Theme::blockFolder()) into it under the key the block has: where the pool
	 *										holds that key - an own block or a delivered one - the request has to say that it knows (over), else the answer is theme-lab_pool_ask with the block that would be replaced and the looks
	 *										the block names that no schema of a component has (the block is shown without them, in the standard look, and they are not copied), and nothing is written. theme-lab/pool-duplicate puts
	 *										a block of any source into it under a key that is free in the delivered and in the own pool (-2, -3 ...), with the names the request gives, the source the block comes from and a root id of
	 *										its own. theme-lab/pool-remove takes a block of the own pool away, and no block the feature delivers (theme-lab_pool_own): a delivered block of the same key is the block of the pool
	 *										once more. theme-lab/pool-download answers the whole pool - the delivered blocks with the own ones laid over them - as the file that replaces the folder pool/ of this feature in its repository.
	 *										Each block that is written or packed goes through \Nino\Blocks::validate() first. A block is written into a folder with a dot before its key and then renamed to it, so that a reader never
	 *										sees half a block; what a write that was cut off leaves - a folder with a dot - is removed by the next write, except a block that was moved aside to be replaced and whose replacement did
	 *										not arrive, which is put back. The own pool holds at most MOST blocks and what a theme may hold of files and bytes (\Nino\Packages::LIMITS), as the file does; a block over that is refused
	 *										with theme-lab_pool_full. The writes take one lock (LOCK), so that two requests are two writes one after the other. A request names the block by its key, which is checked against the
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

		// Where the blocks of the pool are: below the folder of this feature, and in the data of the project
		public const string DELIVERED = '/ThemeLab/pool';
		public const string OWN = '/data/theme-lab/pool';

		// The lock the writes of the own pool are made under, and what a write leaves while it is on its way: the block that is made, the block that is replaced and the block that is taken away
		public const string LOCK = '/data/theme-lab/pool.lock';
		private const string WORK = '.work-';
		private const string OLD = '.old-';
		private const string GONE = '.gone-';

		// The most blocks of a folder of the pool that a list holds; the others are counted
		public const int MOST = 200;

		// The most drafts of tiles a session holds: two pages of the view, which has 24 tiles to a page (\Nino\Preview::MAX holds 24)
		public const int TILES = 48;

		// The folders of a block below its own: the pictures, the variants and the texts
		private const array BELOW = [ 'images', 'variants', 'text' ];

		// The name of the pool as a block takes it for its source, in each language the lab has words in
		private const array NAME = [ 'en_US' => 'Block pool', 'de_DE' => 'Blockpool' ];

		public static function actions(): array {

			return [
				'theme-lab/pool-list'	=> [ self::class, 'apiList' ],
				'theme-lab/pool-tile'	=> [ self::class, 'apiTile' ],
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

				$folder = self::_folder( $dir. '/'. $key, $key );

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

				$names = self::_folders( $dir );
				$more += max( 0, count( $names ) - self::MOST );
				$files = 0;
				$bytes = 0;

				foreach( array_slice( $names, 0, self::MOST ) as $key ) {

					$counted = [ $files, $bytes ];
					$folder = self::_folder( $dir. '/'. $key, $key, $files, $bytes );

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

			$folder = self::_folder( $source['dir']. '/blocks/'. $block, $block );

			return is_array( $folder ) === true && isset( $folder['block.json'] ) === true ? $folder : null;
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
		 *	@param		string		$dir
		 *
		 *	@return 	array											The names, sorted
		 */
		private static function _folders( string $dir ): array {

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
		 *	@param		string		$dir					The folder of the block
		 *	@param		string		$key					The key of the block
		 *	@param		int				&$files				How many files the reading holds
		 *	@param		int				&$bytes				How many bytes
		 *
		 *	@return 	array|null								path below the folder => bytes; null where the folder is no folder, a limit is passed or a file cannot be read
		 */
		private static function _folder( string $dir, string $key, int &$files = 0, int &$bytes = 0 ): ?array {

			if( is_dir( $dir ) === false || is_link( $dir ) === true )
				return null;

			$out = [];
			$limits = \Nino\Packages::LIMITS[\Nino\Packages::THEME];

			foreach( self::_listing( $dir ) as $path ) {

				if( \Nino\Packages::shape( \Nino\Packages::THEME, 'blocks/'. $key. '/'. $path ) === null )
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
				else if( in_array( $name, self::BELOW, true ) === true && is_dir( $dir. '/'. $name ) === true )
					foreach( (array) scandir( $dir. '/'. $name ) as $inner )
						if( is_string( $inner ) === true && $inner !== '' && $inner[0] !== '.' && is_link( $dir. '/'. $name. '/'. $inner ) === false && is_file( $dir. '/'. $name. '/'. $inner ) === true )
							$paths[] = $name. '/'. $inner;
			}

			return $paths;
		}

		/**
		 *	What a block is, as a source of blocks lists it (the form Theme::sourceBlocks() has for a block): the names, the category, the side and the number of variants, with the reason where
		 *	the kernel refuses the block. Words only
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key
		 *	@param		array			$folder				path below the folder of the block => bytes
		 *
		 *	@return 	array											[ 'key', 'names' => locale => text, 'category', 'side', 'variants' => how many, 'reason' ]
		 */
		private static function _row( array &$appData, string $key, array $folder ): array {

			$json = json_decode( (string) ( $folder['block.json'] ?? '' ), true );
			$json = is_array( $json ) === true ? $json : [];
			$read = \Nino\Blocks::validate( $appData, $key, Theme::blockParts( $folder ) );
			$category = is_string( $json['category'] ?? null ) === true ? $json['category'] : '';
			return [
				'key'				=> $key,
				'names'			=> self::_names( $json['name'] ?? null, $key ),
				'category'	=> Take::shown( $category, 20 ),
				'side'			=> is_array( $read ) === true && in_array( $read['side'] ?? '', [ 'page', 'header', 'footer' ], true ) === true ? (string) $read['side'] : ( in_array( $category, [ 'header', 'footer' ], true ) === true ? $category : 'page' ),
				'variants'	=> is_array( $json['variants'] ?? null ) === true ? count( $json['variants'] ) : 0,
				'reason'		=> is_string( $read ) === true ? Take::shown( $read, 300 ) : '',
			];
		}

		/**
		 *	The right of the panel and a theme website
		 *
		 *	@return 	bool											False after the answer
		 */
		private static function _gate( array &$appData, array &$request ): bool {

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
		 *	The sources and the blocks of every source, in one answer: the pool first, then each theme there is to take from, each block with the source it is of. Looking changes nothing. A source
		 *	that cannot be read is listed with failed and no blocks; the others are listed as they are
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiList( array &$appData, array &$request ): void {

			if( self::_gate( $appData, $request ) === false )
				return;

			$locale = \Nino\Admin\Admin::sessionLocale( $appData );
			$pool = self::read( $appData );
			$source = self::source( $appData );
			$answer = [ 'sources' => [], 'blocks' => [] ];

			$put = static function( array $source, array $rows, int $more, bool $failed ) use ( &$answer, $locale ): void {

				$named = [ 'kind' => Take::shown( $source['kind'], 20 ), 'key' => Take::shown( $source['key'], \Nino\Components::NAME_LENGTH ) ];

				foreach( $rows as $row )
					$answer['blocks'][] = [ 'source' => $named ] + $row;

				$answer['sources'][] = $named + [ 'name' => Take::words( $source['name'], $locale ), 'version' => Take::shown( $source['version'], 32 ), 'count' => count( $rows ), 'more' => $more, 'failed' => $failed ];
			};

			$put( $source, array_map( static fn( array $block ): array => [ 'own' => $block['own'], 'covers' => $block['covers'] ] + self::_row( $appData, $block['key'], $block['folder'] ), $pool['blocks'] ), $pool['more'], false );

			foreach( Theme::takeSources( $appData ) as $theme ) {

				$read = Theme::sourceBlocks( $appData, (string) $theme['kind'], (string) $theme['key'] );

				$put( $theme, array_map( static fn( array $block ): array => [
					'own'				=> false,
					'key'				=> $block['key'],
					'names'			=> self::_names( $block['name'], $block['key'] ),
					'category'	=> Take::shown( $block['category'], 20 ),
					'side'			=> $block['side'],
					'variants'	=> count( $block['variants'] ),
					'reason'		=> Take::shown( $block['reason'], 300 ),
				], $read['blocks'] ), $read['more'], $read['problem'] !== null );
			}

			\Nino\Http::ok( $request, $answer );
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
		 *	answer says which, and why. The request names the source, the block, the language of the texts and the token it holds for this tile, which a new draft takes the place of
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiTile( array &$appData, array &$request ): void {

			if( self::_gate( $appData, $request ) === false )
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
			$found = $kind === self::KIND ? ( $key === self::KEY ? ( self::block( $appData, $block )['folder'] ?? null ) : null ) : self::_themeBlock( $appData, $kind, $key, $block );

			if( $found === null ) {
				\Nino\Http::fail( $request, 404, 'the source has no such block', 'theme-lab_take_block', [ Take::shown( $block, \Nino\Components::NAME_LENGTH ) ], 'block' );
				return;
			}

			$read = \Nino\Blocks::validate( $appData, $block, Theme::blockParts( $found ) );

			if( is_string( $read ) === true ) {
				\Nino\Http::ok( $request, [ 'state' => 'refused', 'reason' => Take::shown( $read, 300 ) ] );
				return;
			}

			$shell = Sheet::shell( $appData, $locale );

			if( $shell === null ) {
				\Nino\Http::fail( $request, 409, 'the site has no page to draw a block on', 'theme-lab_block_shell' );
				return;
			}

			// A block that needs a feature that is off has no tile: the tile says it
			$tile = $read['missing'] === [] ? Library::tileOf( $appData, $shell['template'], $read, $locale, (string) $read['side'] ) : null;

			if( $tile === null ) {
				\Nino\Http::ok( $request, [ 'state' => 'off' ] );
				return;
			}

			$draft = [ 'template' => $shell['template'], 'source' => self::_sheet( $appData, $tile['source'] ), 'fills' => $tile['fills'], 'slots' => $tile['slots'], 'locale' => $locale, 'side' => (string) $read['side'], 'hint' => '' ];

			if( Feature::sheetPage( $appData, $draft ) === null ) {
				\Nino\Http::ok( $request, [ 'state' => 'refused', 'reason' => '' ] );
				return;
			}

			$token = \Nino\Preview::issue( $appData, Feature::TILE, Feature::PERM, $draft, \Nino\Admin\Admin::postString( $data, 'token' ), self::TILES );

			if( $token === '' ) {
				\Nino\Http::fail( $request, 500, 'the preview could not be written', 'theme-lab_block_preview' );
				return;
			}

			\Nino\Http::ok( $request, [ 'state' => 'ok', 'token' => $token, 'query' => \Nino\Preview::QUERY. '='. $token, 'ttl' => \Nino\Preview::TTL, 'address' => $shell['address'] ] );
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
		 *	its key in the source, and the path is made here. Soft, on the stamp the screen read. The answer says the key the copy has (it is -2, -3 ... where the key was taken) and what the copy
		 *	leaves to do: the looks its templates name that the working theme has not, each with whether the same theme has it to be fetched - a block of the pool has none to fetch
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiTake( array &$appData, array &$request ): void {

			if( self::_gate( $appData, $request ) === false )
				return;

			$named = self::_named( $request );

			if( $named === null )
				return;

			[ $kind, $key, $block ] = $named;
			$stamp = \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'stamp' );
			$locale = \Nino\Admin\Admin::sessionLocale( $appData );

			if( $kind === self::KIND ) {

				$found = $key === self::KEY ? self::block( $appData, $block ) : null;
				$source = self::source( $appData );

				if( $found === null ) {
					self::_refused( $request, [ 'code' => 'missing' ], $block );
					return;
				}

				$done = Theme::takeFolder( $appData, $found['folder'], [ 'theme' => 'theme-lab', 'name' => $source['name'], 'version' => $source['version'] ], $block, $stamp );
				$done['source'] = $source;
			}
			else
				$done = Theme::take( $appData, $kind, $key, 'blocks/'. $block, $stamp );

			if( $done['problem'] !== null ) {
				self::_refused( $request, $done['problem'], $block );
				return;
			}

			\Nino\Http::ok( $request, [
				'stamp'		=> Theme::stamp( $appData ),
				'as'			=> $done['as'],
				'named'		=> $done['named'] === '' ? '' : Take::words( $done['named'], $locale ),
				'taken'		=> [ 'block' => $block, 'as' => $done['as'], 'source' => [ 'key' => Take::shown( $key, \Nino\Components::NAME_LENGTH ), 'name' => Take::words( $done['source']['name'] ?? '', $locale ), 'version' => Take::shown( (string) ( $done['source']['version'] ?? '' ), 32 ) ] ],
				'looks'		=> Take::looks( $appData, $kind === self::KIND ? '' : $kind, $kind === self::KIND ? '' : $key, $done['as'], $locale ),
			] );
		}

		// --- the own pool: copy, duplicate, remove and download -----------------------------------------------------------

		/**
		 *	The key of a block of a request that names one: a key as a component is named, and the one the block of the pool or the working theme has
		 *
		 *	@param		array			&$request
		 *	@param		string		$block				What the request posted
		 *	@param		string		$field				The field of the screen that has it
		 *
		 *	@return 	bool											False after the answer
		 */
		private static function _keyed( array &$request, string $block, string $field = 'block' ): bool {

			if( strlen( $block ) <= \Nino\Components::NAME_LENGTH && preg_match( \Nino\Components::NAME, $block ) === 1 )
				return true;

			\Nino\Http::fail( $request, 400, 'the request names no block', 'theme-lab_take_block', [ Take::shown( $block, \Nino\Components::NAME_LENGTH ) ], $field );

			return false;
		}

		/**
		 *	The refusal that a write of the pool answers with: the pool is full, or the folder could not be written
		 *
		 *	@param		array			&$request
		 *	@param		string		$code					What _write() answered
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
		 *	Run something that writes the own pool under its lock
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		\Closure	$run
		 *
		 *	@return 	mixed											What $run answers; null where the lock could not be had
		 */
		private static function _under( array &$appData, \Closure $run ): mixed {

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
		 *	@param		string		$base					The folder of the own pool
		 */
		private static function _sweep( string $base ): void {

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
		 *	Whether a template of a block calls a component that a feature which is off brings: a name the kernel knows an owner of and has no schema of
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$folder				path below the folder of the block => bytes
		 *
		 *	@return 	bool
		 */
		private static function _callsOff( array &$appData, array $folder ): bool {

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
						if( isset( $absent[$name] ) === true && isset( $appData[\Nino\Components::REGISTRY][$name] ) === false )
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
			$names = array_values( array_diff( self::_folders( $base ), [ $key ] ) );
			$files = count( $folder );
			$bytes = array_sum( array_map( 'strlen', $folder ) );

			if( count( $names ) + 1 > self::MOST )
				return false;

			// A folder that cannot be read counts what was read of it before the limit: a pool at its limit has no room
			foreach( $names as $name )
				self::_folder( $base. '/'. $name, $name, $files, $bytes );

			return $files <= $limits['files'] && $bytes <= $limits['bytes'];
		}

		/**
		 *	The folder of a block written into the own pool, under the lock of the caller: into a folder with a dot before the key, which is then renamed to the key - the block that has the key is
		 *	moved aside first and removed once the new one is in place. Every path is held to the form a path has in a theme
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The key of the block
		 *	@param		array			$folder				path below the folder of the block => bytes
		 *
		 *	@return 	string										'' once it is written; full where the pool has no room for it; write where it could not be written
		 */
		private static function _write( array &$appData, string $key, array $folder ): string {

			\Nino\Filesystem::forceDir( $appData, self::OWN );

			$base = \Nino\Filesystem::path( $appData, self::OWN );

			if( is_dir( $base ) === false || is_link( $base ) === true || preg_match( \Nino\Components::NAME, $key ) !== 1 || isset( $folder['block.json'] ) === false )
				return 'write';

			foreach( array_keys( $folder ) as $path )
				if( \Nino\Packages::shape( \Nino\Packages::THEME, 'blocks/'. $key. '/'. $path ) === null )
					return 'write';

			self::_sweep( $base );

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
		 *	looks - made in a theme, and left behind when the block goes into the pool, which carries no looks. Only a component the website has is judged: a block of a feature that is off is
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

			if( self::_gate( $appData, $request ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$block = \Nino\Admin\Admin::postString( $data, 'block' );

			if( self::_keyed( $request, $block ) === false )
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

			$code = self::_under( $appData, static function() use ( &$appData, $block, $folder ): string { return self::_write( $appData, $block, $folder ); } ) ?? 'write';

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
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key
		 *
		 *	@return 	string										'' where none is free
		 */
		private static function _free( array &$appData, string $key ): string {

			$held = array_flip( array_merge( self::_folders( \Nino\Features::dir(). self::DELIVERED ), self::_folders( \Nino\Filesystem::path( $appData, self::OWN ) ) ) );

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

			if( self::_gate( $appData, $request ) === false )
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

			$made = self::_under( $appData, static function() use ( &$appData, $found, $json, $says, $name, $block, $side ): array {

				$as = self::_free( $appData, $block );

				if( $as === '' )
					return [ 'code' => 'full' ];

				$id = self::_rootId( $appData, $as, $side );
				$folder = $found;

				foreach( array_keys( $folder ) as $path )
					if( $path === 'block.tpl' || ( str_starts_with( $path, 'variants/' ) === true && str_ends_with( $path, '.tpl' ) === true ) )
						$folder[$path] = self::_rooted( $appData, $folder[$path], $id );

				$folder['block.json'] = (string) json_encode( array_replace( $json, [ 'name' => $name, 'source' => $says ] ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n";

				$read = \Nino\Blocks::validate( $appData, $as, Theme::blockParts( $folder ) );

				// As in the file: a block that calls a component of a feature that is off may be refused by the kernel for want of the schema, and is duplicated all the same
				if( is_string( $read ) === true && self::_callsOff( $appData, $folder ) === false )
					return [ 'code' => 'invalid', 'reason' => $read ];

				return [ 'code' => self::_write( $appData, $as, $folder ), 'key' => $as ];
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

			if( self::_gate( $appData, $request ) === false )
				return;

			$block = \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'block' );

			if( self::_keyed( $request, $block ) === false )
				return;

			$base = \Nino\Filesystem::path( $appData, self::OWN );
			$shown = in_array( $block, self::_folders( \Nino\Features::dir(). self::DELIVERED ), true ) === true;

			if( in_array( $block, self::_folders( $base ), true ) === false ) {

				if( $shown === true )
					\Nino\Http::fail( $request, 409, 'the block is delivered with the feature', 'theme-lab_pool_own', [ $block ], 'block' );
				else
					\Nino\Http::fail( $request, 404, 'the pool has no such block', 'theme-lab_take_block', [ $block ], 'block' );

				return;
			}

			$done = self::_under( $appData, static function() use ( $base, $block ): bool {

				self::_sweep( $base );

				return @rename( $base. '/'. $block, $base. '/'. self::GONE. $block ) === true || is_dir( $base. '/'. $block ) === false;
			} );

			if( $done !== true ) {
				self::_unwritten( $request, 'write', $block );
				return;
			}

			\Nino\Filesystem::removeDir( $base. '/'. self::GONE. $block );
			\Nino\Http::ok( $request, [ 'key' => $block, 'shown' => $shown ] );
		}

		/**
		 *	The whole pool as a file: every block of the delivered pool and of the own one - the own block of a key is the one - as pool/<block>/... in a .tar.gz of the limits of a theme. Each block goes
		 *	through the kernel's check first; one it refuses, a folder that cannot be read and a pool that is over a limit refuse the file with the reason, and nothing is answered but that. The file is the
		 *	pool and not an addition to it: it replaces the folder pool/ of this feature in its repository
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiDownload( array &$appData, array &$request ): void {

			if( self::_gate( $appData, $request ) === false )
				return;

			$limits = \Nino\Packages::LIMITS[\Nino\Packages::THEME];
			$large = [ self::MOST, $limits['files'], intdiv( $limits['bytes'], 1048576 ) ];
			$keys = array_values( array_unique( array_merge( self::_folders( \Nino\Features::dir(). self::DELIVERED ), self::_folders( \Nino\Filesystem::path( $appData, self::OWN ) ) ) ) );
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

				// A block that calls a component of a feature that is off is packed all the same: the kernel cannot read its attributes without the schema and may refuse it for that, and a file
				// that left it out would delete it from the repository. What is refused for another reason stays refused
				if( is_string( $read ) === true && self::_callsOff( $appData, $found['folder'] ) === false ) {
					\Nino\Http::fail( $request, 400, 'the block is not valid: '. $read, 'theme-lab_block_invalid', [ Take::shown( $key. ': '. $read, 300 ) ], 'block' );
					return;
				}

				foreach( $found['folder'] as $path => $bytes )
					$files[$key. '/'. $path] = $bytes;
			}

			if( count( $files ) > $limits['files'] ) {
				\Nino\Http::fail( $request, 409, 'the pool is too large for a file', 'theme-lab_pool_large', $large );
				return;
			}

			$bytes = \Nino\Archive::write( 'pool', $files, \Nino\Packages::entries( \Nino\Packages::THEME ), \Nino\Blocks::MAX_PICTURE, $limits['bytes'], 0 );

			if( is_array( $bytes ) === true ) {

				$code = (string) $bytes['code'];
				\Nino\Http::fail( $request, 409, 'the file cannot be made: '. $code, in_array( $code, [ \Nino\Archive::COUNT, \Nino\Archive::TOTAL_SIZE, \Nino\Archive::FILE_SIZE ], true ) === true ? 'theme-lab_pool_large' : 'theme-lab_pool_archive', in_array( $code, [ \Nino\Archive::COUNT, \Nino\Archive::TOTAL_SIZE, \Nino\Archive::FILE_SIZE ], true ) === true ? $large : [ $code ] );
				return;
			}

			// What leaves is what a reader takes back as the same files, and the file is no larger than the catalogue takes a theme
			$back = \Nino\Archive::read( $bytes, 'pool', \Nino\Packages::entries( \Nino\Packages::THEME ), \Nino\Blocks::MAX_PICTURE, $limits['bytes'] );

			if( strlen( $bytes ) > \Nino\Catalogue::ARCHIVE_BYTES[\Nino\Packages::THEME] || is_array( $back ) === false || $back != $files ) {
				\Nino\Http::fail( $request, 409, 'the pool is too large for a file', 'theme-lab_pool_large', $large );
				return;
			}

			\Nino\Http::download( $request, $bytes, 'theme-lab-pool-'. self::source( $appData )['version']. '-'. gmdate( 'Y-m-d' ). '.tar.gz', 'application/gzip' );
		}
	}
}

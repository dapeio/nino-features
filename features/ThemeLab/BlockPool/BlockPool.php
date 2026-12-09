<?php
declare(strict_types=1);

namespace Nino\Modules\ThemeLab {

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
	 *										the right of the panel and for a website that is a theme website, and nothing of a source is changed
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

			if( $action !== 'theme-lab/pool-take' )
				return '';

			$block = \Nino\Admin\Admin::postString( $data, 'block' );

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
		 *	@return 	array											'more' => how many blocks the folders have beyond MOST; 'blocks' => [ [ 'key', 'own' => bool, 'folder' => as block() answers it ], ... ] by key
		 */
		public static function read( array &$appData ): array {

			$more = 0;
			$blocks = [];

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
					else if( isset( $folder['block.json'] ) === true )
						$blocks[$key] = [ 'key' => $key, 'own' => $own, 'folder' => $folder ];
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

			$put( $source, array_map( static fn( array $block ): array => [ 'own' => $block['own'] ] + self::_row( $appData, $block['key'], $block['folder'] ), $pool['blocks'] ), $pool['more'], false );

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
	}
}

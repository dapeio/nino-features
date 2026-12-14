<?php
declare(strict_types=1);

namespace Nino\Modules\ThemeLab {

	use Nino\Modules\Theme;
	use Nino\Modules\ThemeLab as Feature;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	ThemeLab\LookPool		The look pool: the looks of components - one entry for each look - that can be imported into the working theme as a copy, each as a tile that is drawn live in the working theme, and the way
	 *										an entry is imported, copied from the theme, duplicated and removed
	 *
	 *										The pool is the folder pool-looks/<entry>/ of this feature - delivered with it, and empty where the folder is not there - and the folder of the same shape in the data of the project, which is
	 *										read as well (the own look pool: an entry of it has the key of one the feature delivers, it is the one that is listed, marked 'own'). It is never the folder parts/ or looks/ of a feature, which the
	 *										kernel reads as the parts and the looks of the feature, and it is no folder of the block pool (BlockPool, pool/): the two pools share the way a folder is read, written and packed - BlockPool's
	 *										methods that carry the word internal - and no list, no key and no entry. A look of a block of the block pool is not in this pool, and no block names a look of this one.
	 *
	 *										An entry is a part in the form a theme has it, with one look in it: parts/<group>/part.json - the contract and the looks, no more, and in looks one component with one look - and the css of
	 *										that look, parts/<group>/looks/<component>.<look>.css - a look that sets tokens may have none -, and no other file. The kernel checks it as it checks the parts of a theme (BlockPool::partsProblem(): \Nino\Packages::check() over the files
	 *										with a theme.json that is made for it - the ground of a look is the kernel's to hold); the pool holds it to what the kernel leaves open: one part.json with one look, no standard, a word that is not
	 *										regular and not one the schema of the component has (the looks of the schema are the component's, and a look of the pool is one more). What is refused is listed with its reason and has no tile and
	 *										cannot be imported. A component the register does not know - its feature is off - is no fault: the entry is listed as off.
	 *
	 *										theme-lab/lookpool-list lists the entries of both folders, each with its group, component, look, labels, whether it is the project's own (and covers a delivered one), the reason it is refused or whether it is off,
	 *										and whether the working theme has the look. theme-lab/lookpool-tile makes the draft of one entry for the preview of the kernel (kind Feature::TILE): the working theme with the file of the look and the
	 *										look as the standard of its component - only in the draft - and the group whose demo is drawn (Feature::request() draws the demo of that group, without the scripts of the website; the group is the
	 *										draft's and never the request's). Nothing is written. theme-lab/lookpool-take copies an entry into the part of its group of the working theme as Theme::takeLook() does, with the source
	 *										{ theme: theme-lab, name: the look pool, version: the version of the feature }, soft and on the stamp the screen read; a look the working theme has is theme-lab_taken, and how = replace puts the entry in its
	 *										place; a component that has the most looks a part may have takes none (theme-lab_pool_look_limit). Every action asks for the right of the panel and for a website that is a theme website; a request
	 *										names an entry by its key - never a path - and the folder it is of is looked for in what is there.
	 *
	 *										The own pool is written by three actions. theme-lab/lookpool-copy puts a look of the saved working theme - never the draft - into it under the key the request gives (<component>-<look> where it gives none):
	 *										where the pool holds that key the answer is theme-lab_pool_look_ask and nothing is written until the request says over. theme-lab/lookpool-duplicate puts an entry into it under a free key,
	 *										with a new word and new labels and its css written with the new word (the class --look-<word>). theme-lab/lookpool-remove takes an entry of the own pool away, and none the feature delivers
	 *										(theme-lab_pool_look_own): a delivered entry of the same key is the entry of the pool once more. The writes are those of the block pool - into a folder with a dot, renamed, under the one lock (BlockPool::LOCK).
	 *										theme-lab/pool-download packs the entries with the blocks (see BlockPool::apiDownload(), pack() here).
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class LookPool {

		// Where the entries of the pool are: below the folder of this feature, and in the data of the project
		public const string DELIVERED = '/ThemeLab/pool-looks';
		public const string OWN = '/data/theme-lab/pool-looks';

		// The most entries of the own folder of the pool that a list holds, as many as the block pool holds blocks; the others are counted
		public const int MOST = BlockPool::MOST;

		// The most entries of the delivered folder that a list holds: the folder is the repository's and not the project's, so it has a limit of its own, above the own folder's; the others are counted
		public const int DELIVERED_MOST = 400;

		// The group whose demo is the tile of a look of the page
		private const string PAGE_DEMO = 'section';

		// The name of the pool as a look takes it for its source, in each language the lab has words in
		private const array NAME = [ 'en_US' => 'Look pool', 'de_DE' => 'Stilpool' ];

		public static function actions(): array {

			return [
				'theme-lab/lookpool-list'	=> [ self::class, 'apiList' ],
				'theme-lab/lookpool-tile'	=> [ self::class, 'apiTile' ],
				'theme-lab/lookpool-take'	=> [ self::class, 'apiTake' ],
				'theme-lab/lookpool-copy'	=> [ self::class, 'apiCopy' ],
				'theme-lab/lookpool-duplicate'	=> [ self::class, 'apiDuplicate' ],
				'theme-lab/lookpool-remove'	=> [ self::class, 'apiRemove' ],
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

			$entry = \Nino\Admin\Admin::postString( $data, 'entry' );

			if( $action === 'theme-lab/lookpool-copy' )
				return 'Copy look "'. \Nino\Admin\Admin::postString( $data, 'component' ). '.'. \Nino\Admin\Admin::postString( $data, 'look' ). '" to the look pool';

			if( $action === 'theme-lab/lookpool-duplicate' )
				return 'Duplicate look "'. $entry. '" of the look pool as "'. \Nino\Admin\Admin::postString( $data, 'word' ). '"';

			if( $action === 'theme-lab/lookpool-remove' )
				return 'Remove look "'. $entry. '" from the look pool';

			return $action === 'theme-lab/lookpool-take' ? 'Take look "'. $entry. '" from the look pool' : '';
		}

		/**
		 *	The source that is the pool, as a look it was taken from says it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											[ 'theme' => the key of this feature, 'name' => locale => text, 'version' ]
		 */
		public static function source( array &$appData ): array {
			return [ 'theme' => Feature::KEY, 'name' => self::NAME, 'version' => BlockPool::source( $appData )['version'] ];
		}

		/**
		 *	The folder of one entry of the pool: the own one where the project has one of that key, else the one the feature delivers
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The key of the entry
		 *
		 *	@return 	array|null								[ 'own' => bool, 'folder' => path below the folder of the entry => bytes ]; null where there is no such entry or its folder cannot be read
		 */
		public static function entry( array &$appData, string $key ): ?array {

			if( strlen( $key ) > \Nino\Components::NAME_LENGTH || preg_match( \Nino\Components::NAME, $key ) !== 1 )
				return null;

			foreach( [ [ true, \Nino\Filesystem::path( $appData, self::OWN ) ], [ false, \Nino\Features::dir(). self::DELIVERED ] ] as [ $own, $dir ] ) {

				$folder = BlockPool::folder( $dir. '/'. $key, $key );

				if( is_array( $folder ) === true )
					return [ 'own' => $own, 'folder' => $folder ];
			}

			return null;
		}

		/**
		 *	The entries of the pool: the delivered ones, the own ones laid over them. Every folder of a key is an entry, whether or not it is a good one: analyse() says
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											'more' => how many entries the folders have beyond their limits, DELIVERED_MOST and MOST; 'entries' => [ [ 'key', 'own' => bool, 'covers' => whether an own entry is over a delivered one, 'folder' => as entry() answers it ], ... ] by key
		 */
		public static function read( array &$appData ): array {

			$more = 0;
			$entries = [];
			$delivered = [];

			foreach( [ [ false, \Nino\Features::dir(). self::DELIVERED ], [ true, \Nino\Filesystem::path( $appData, self::OWN ) ] ] as [ $own, $dir ] ) {

				$names = BlockPool::folders( $dir );
				$most = $own === true ? self::MOST : self::DELIVERED_MOST;
				$more += max( 0, count( $names ) - $most );
				$files = 0;
				$bytes = 0;

				foreach( array_slice( $names, 0, $most ) as $key ) {

					$counted = [ $files, $bytes ];
					$folder = BlockPool::folder( $dir. '/'. $key, $key, $files, $bytes );

					// An entry that passes a limit is none of the pool and does not count: the entries after it are read
					if( is_array( $folder ) === false ) {
						[ $files, $bytes ] = $counted;
						continue;
					}

					// An own entry of the key of a delivered one covers it: taking the own one away shows the delivered one
					$entries[$key] = [ 'key' => $key, 'own' => $own, 'covers' => $own === true && isset( $delivered[$key] ), 'folder' => $folder ];
					$delivered[$key] = true;
				}
			}

			ksort( $entries, SORT_STRING );

			return [ 'more' => $more, 'entries' => array_values( $entries ) ];
		}

		/**
		 *	The word for the page in the list of the looks: the text of the workbench for the page in the language - the one the project has, which an account may have changed - and, where the project has none, the one the feature ships
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$locale
		 *
		 *	@return 	string
		 */
		private static function _pageWord( array &$appData, string $locale ): string {

			$key = '[[/_admin/theme-lab/components/page]]';
			$file = dirname( __DIR__ ). '/text/'. $locale. '.php';
			$shipped = preg_match( '/^[a-z]{2,3}_[A-Z]{2,4}$/D', $locale ) === 1 && is_file( $file ) === true ? (array) include $file : [];
			$word = \Nino\Html::getFills( $appData, $locale )[$key] ?? $shipped[$key] ?? '';

			return Take::words( $word, $locale );
		}

		/**
		 *	Whether the entry of a look says all it has to without a css file: it sets tokens, or it is a look of the page that says its ground - the ground is the look, as the tokens are
		 *
		 *	@param		string		$group
		 *	@param		string		$component
		 *	@param		mixed			$entry				The entry of the look
		 *
		 *	@return 	bool
		 */
		private static function _says( string $group, string $component, mixed $entry ): bool {
			return Theme::tokened( $entry ) === true || ( $group === Feature::PAGE && $component === Feature::PAGE && is_array( $entry ) === true && isset( $entry['ground'] ) === true );
		}

		/**
		 *	The one look of an entry, where the folder is an entry by its shape: one part.json - the contract and the looks, no more - with one look of one component, and the css of that look, and no other
		 *	file. Nothing of the kernel or of the register is asked here
		 *
		 *	@param		array			$folder				path below the folder of the entry => bytes
		 *
		 *	@return 	array|string							[ 'group', 'component', 'look', 'json' => the part.json, decoded, 'entry' => the entry of the look, 'contract', 'css' => the text of the file, null for a look of tokens that has none, 'path' => the path of the css ]; else the reason
		 */
		private static function _one( array $folder ): array|string {

			$parts = array_values( array_filter( array_map( 'strval', array_keys( $folder ) ), static fn( string $path ): bool => preg_match( '#^parts/[^/]+/part\.json$#D', $path ) === 1 ) );

			if( count( $parts ) !== 1 )
				return 'an entry of the look pool holds exactly one part.json';

			$group = explode( '/', $parts[0] )[1];
			$json = json_decode( (string) $folder[$parts[0]], true );

			if( is_array( $json ) === false || array_diff( array_keys( $json ), [ 'contract', 'looks' ] ) !== [] )
				return $parts[0]. ': the part of an entry has a contract and one look and no more';

			$looks = $json['looks'] ?? null;

			if( is_array( $looks ) === false || count( $looks ) !== 1 || is_array( $words = reset( $looks ) ) === false || count( $words ) !== 1 )
				return $parts[0]. ': the part of an entry has the one look of one component';

			$component = (string) key( $looks );
			$look = (string) key( $words );
			$entry = reset( $words );

			if( is_array( $entry ) === false || isset( $entry['label'] ) === false )
				return $parts[0]. ': the look has no label';

			// The page is the group page and the component page together, as Theme::takeLook() holds it; a look of the page has no hidden, which is the theme's choice
			if( ( $group === Feature::PAGE ) !== ( $component === Feature::PAGE ) )
				return $parts[0]. ': the look of the page is the component page of the group page';

			if( $component === Feature::PAGE && array_key_exists( 'hidden', $entry ) === true )
				return $parts[0]. ': a look of the page has no hidden';

			$path = 'parts/'. $group. '/looks/'. $component. '.'. $look. '.css';
			$held = array_map( 'strval', array_keys( $folder ) );

			// The css of a look is not asked of a look that sets tokens: it has none where the tokens are all it says. A look of the page that says a ground says all it has to: its ground is the look
			$wanted = isset( $folder[$path] ) === true || self::_says( $group, $component, $entry ) === false ? [ $path, $parts[0] ] : [ $parts[0] ];
			sort( $held, SORT_STRING );
			sort( $wanted, SORT_STRING );

			if( $held !== $wanted )
				return 'an entry of the look pool holds the part.json and the css of its look - or its tokens in place of the css - and no more';

			return [ 'group' => $group, 'component' => $component, 'look' => $look, 'json' => $json, 'entry' => $entry, 'contract' => (string) ( $json['contract'] ?? '' ), 'css' => isset( $folder[$path] ) === true ? (string) $folder[$path] : null, 'path' => $path ];
		}

		/**
		 *	Whether the schema of a component has a look of the word - regular, or one the component says of itself. A component the register does not know has none that is said
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$component
		 *	@param		string		$look
		 *
		 *	@return 	bool
		 */
		private static function _built( array &$appData, string $component, string $look ): bool {
			return $look === 'regular' || in_array( $look, array_map( 'strval', (array) ( $appData[\Nino\Components::REGISTRY][$component]['looks'] ?? [] ) ), true ) === true;
		}

		/**
		 *	What an entry is, and what is wrong with it: its shape (_one()), a word that is no look of a component but one more (regular and the looks of the schema are the component's: the schema is the register's, so a
		 *	component it does not know has none to hold the word to) and what the kernel finds in the part (BlockPool::partsProblem())
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The key of the entry
		 *	@param		array			$folder				path below the folder of the entry => bytes
		 *
		 *	@return 	array											As _one() answers it, with 'reason' => '' where the entry is good, else the sentence that says why not (the keys of a shape that is none are '' and null), and 'off' => whether the register does not know the component
		 */
		public static function analyse( array &$appData, string $key, array $folder ): array {

			$one = self::_one( $folder );
			$out = is_array( $one ) === true ? $one + [ 'reason' => '' ] : [ 'group' => '', 'component' => '', 'look' => '', 'json' => null, 'entry' => null, 'contract' => '', 'css' => '', 'path' => '', 'reason' => $one ];
			// The page is no component of the register, and its looks are never off: the part of the page is the kernel's
			$out['off'] = is_array( $one ) === true && $out['component'] !== Feature::PAGE && isset( $appData[\Nino\Components::REGISTRY][$out['component']] ) === false;

			if( is_array( $one ) === false )
				return $out;

			if( $out['look'] === 'regular' )
				$out['reason'] = 'regular is the built-in look of every component';
			else if( self::_built( $appData, $out['component'], $out['look'] ) === true )
				$out['reason'] = 'the component "'. $out['component']. '" has the look "'. $out['look']. '" built in';
			else
				$out['reason'] = BlockPool::partsProblem( $appData, $key, $folder );

			return $out;
		}

		/**
		 *	Whether the working theme has a look: it has an entry of it in the part of the group, or the file of its css
		 *
		 *	@param		array			$working			path => bytes, the files of the working theme
		 *	@param		string		$group
		 *	@param		string		$component
		 *	@param		string		$look
		 *
		 *	@return 	bool
		 */
		public static function has( array $working, string $group, string $component, string $look ): bool {

			$mine = json_decode( (string) ( $working['parts/'. $group. '/part.json'] ?? '' ), true );

			return ( is_array( $mine ) === true && is_array( $mine['looks'][$component][$look] ?? null ) === true ) || isset( $working['parts/'. $group. '/looks/'. $component. '.'. $look. '.css'] ) === true;
		}

		/**
		 *	The labels of a look as a map of language => text, cut: a text is the label in the language every theme has
		 *
		 *	@param		mixed			$label				What the part.json says
		 *
		 *	@return 	array
		 */
		private static function _labels( mixed $label ): array {

			$labels = is_array( $label ) === true ? $label : [ \Nino\Blocks::FALLBACK => $label ];

			return array_map( static fn( mixed $text ): string => Take::shown( $text ), array_filter( $labels, static fn( mixed $text, mixed $locale ): bool => is_string( $locale ) === true && is_string( $text ) === true, ARRAY_FILTER_USE_BOTH ) );
		}

		/**
		 *	The directions of a look as a list of words: what the kernel takes for the directions of a look, and none for an entry that has no field or one the kernel refuses
		 *
		 *	@param		mixed			$directions		What the part.json says
		 *
		 *	@return 	array
		 */
		private static function _directions( mixed $directions ): array {
			return \Nino\Components::directionsValid( $directions ) === true ? $directions : [];
		}

		/**
		 *	The entries of the pool, in one answer: the delivered ones and the own ones that cover them. Looking changes nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiList( array &$appData, array &$request ): void {

			if( BlockPool::gate( $appData, $request ) === false )
				return;

			$locale = \Nino\Admin\Admin::sessionLocale( $appData );
			$working = Theme::current( $appData )['files'];
			$read = self::read( $appData );
			$pageWord = self::_pageWord( $appData, $locale );
			$entries = [];

			foreach( $read['entries'] as $one ) {

				$found = self::analyse( $appData, $one['key'], $one['folder'] );

				$entries[] = [
					'key'							=> $one['key'],
					'group'						=> Take::shown( $found['group'], \Nino\Components::NAME_LENGTH ),
					'component'				=> Take::shown( $found['component'], \Nino\Components::NAME_LENGTH ),
					'componentLabel'	=> $found['component'] === Feature::PAGE ? $pageWord : Take::words( $appData[\Nino\Components::REGISTRY][$found['component']]['label'] ?? '', $locale ),
					'look'						=> Take::shown( $found['look'], \Nino\Components::NAME_LENGTH ),
					'labels'					=> self::_labels( $found['entry']['label'] ?? null ),
					'directions'			=> self::_directions( $found['entry']['directions'] ?? null ),
					'own'							=> $one['own'],
					'covers'					=> $one['covers'],
					'off'							=> $found['off'],
					'reason'					=> Take::shown( $found['reason'], 300 ),
					'has'							=> $found['reason'] === '' && self::has( $working, $found['group'], $found['component'], $found['look'] ),
				];
			}

			\Nino\Http::ok( $request, [ 'entries' => $entries, 'more' => $read['more'], 'directions' => \Nino\Components::DIRECTIONS ] );
		}

		/**
		 *	The entry a request names, read and held to what it has to be: the answer is the refusal where the request names none, the folder is not there or the entry is refused
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *	@param		string		$key					What the request posted
		 *	@param		bool			$good					Whether an entry that is refused is answered with its reason
		 *
		 *	@return 	array|null								[ 'key', 'own', 'folder', ... as analyse() answers it ]; null after the answer
		 */
		private static function _named( array &$appData, array &$request, string $key, bool $good = true ): ?array {

			if( BlockPool::keyed( $request, $key, 'entry', 'theme-lab_pool_look_missing', 'the request names no entry' ) === false )
				return null;

			$found = self::entry( $appData, $key );

			if( $found === null ) {
				\Nino\Http::fail( $request, 404, 'the look pool has no such entry', 'theme-lab_pool_look_missing', [ Take::shown( $key, \Nino\Components::NAME_LENGTH ) ], 'entry' );
				return null;
			}

			$read = self::analyse( $appData, $key, $found['folder'] ) + [ 'key' => $key ] + $found;

			if( $good === true && $read['reason'] !== '' ) {
				\Nino\Http::fail( $request, 400, 'the entry is not valid: '. $read['reason'], 'theme-lab_pool_look_invalid', [ Take::shown( $key, \Nino\Components::NAME_LENGTH ), Take::shown( $read['reason'], 300 ) ], 'entry' );
				return null;
			}

			return $read;
		}

		/**
		 *	The draft of the tile of one entry, held for the session: the working theme with the file of the look and the look as the standard look of its component - in the draft and nowhere else - and
		 *	the group whose demo it is drawn on (Feature::request(): the demo of the group, in the stylesheet of the draft, without the scripts of the site). The tile of a look of the page is the demo of the group
		 *	section, drawn as a page of the site: the draft says so, and the page carries the look and its ground. Where the working theme has the word the look of the entry is drawn in its place, and an entry
		 *	that has no css file is drawn without the file of the working theme at its path. Nothing is written. An entry that is refused has no draft, and neither has one whose component has no feature that is on, whose group has no demo or whose
		 *	component has the most looks a part may have: the answer says which (state refused with the reason, off, demo, limit). The request names the entry and the token it holds for this tile, which a new draft takes the place of
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiTile( array &$appData, array &$request ): void {

			if( BlockPool::gate( $appData, $request ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$read = self::_named( $appData, $request, \Nino\Admin\Admin::postString( $data, 'entry' ), false );

			if( $read === null )
				return;

			if( $read['reason'] !== '' ) {
				\Nino\Http::ok( $request, [ 'state' => 'refused', 'reason' => Take::shown( $read['reason'], 300 ) ] );
				return;
			}

			if( $read['off'] === true ) {
				\Nino\Http::ok( $request, [ 'state' => 'off' ] );
				return;
			}

			// The page has no demo of its own: the tile of a look of the page is the demo of the sections, which the look of the page changes in their width, their rhythm and their titles
			$demo = $read['group'] === Feature::PAGE ? self::PAGE_DEMO : $read['group'];

			if( ( \Nino\Components::groups( $appData )[$demo]['demo'] ?? '' ) === '' ) {
				\Nino\Http::ok( $request, [ 'state' => 'demo' ] );
				return;
			}

			$working = Theme::current( $appData )['files'];

			// The part of the draft has a look more than the working theme's: where the component has the most looks already, the draft would be refused by the kernel and the tile has no draft
			if( self::has( $working, $read['group'], $read['component'], $read['look'] ) === false && BlockPool::room( $working, $read['group'], $read['component'] ) === 0 ) {
				\Nino\Http::ok( $request, [ 'state' => 'limit' ] );
				return;
			}

			$held = 'parts/'. $read['group']. '/part.json';
			$mine = json_decode( (string) ( $working[$held] ?? '' ), true );
			$json = is_array( $mine ) === true ? $mine : [ 'contract' => $read['contract'] ];
			$json['looks'][$read['component']][$read['look']] = $read['entry'];
			$json['standard'][$read['component']] = $read['look'];
			// An entry that has no css file has none in the draft either: the file of the working theme at the same path would be drawn under the look, and the draft takes only text over the working theme's files,
			// so where the working theme has the file the draft holds it empty
			$files = [ $held => (string) json_encode( $json ) ] + ( $read['css'] !== null ? [ $read['path'] => $read['css'] ] : ( isset( $working[$read['path']] ) === true ? [ $read['path'] => '' ] : [] ) );
			$problem = \Nino\Packages::check( $appData, \Nino\Packages::THEME, array_replace( $working, $files ) );

			if( $problem !== null ) {
				\Nino\Http::ok( $request, [ 'state' => 'refused', 'reason' => Take::shown( \Nino\Packages::why( $problem ), 300 ) ] );
				return;
			}

			// The draft of the changes - those two files - on the stamp they were made on; the group is the server's, set here and nowhere else
			$token = \Nino\Preview::issue( $appData, Feature::TILE, Feature::PERM, [ 'files' => $files, 'stamp' => Theme::stamp( $appData ), 'demo' => $demo, 'page' => $read['group'] === Feature::PAGE ], \Nino\Admin\Admin::postString( $data, 'token' ), BlockPool::TILES );

			if( $token === '' ) {
				\Nino\Http::fail( $request, 500, 'the preview could not be written', 'theme-lab_block_preview' );
				return;
			}

			\Nino\Http::ok( $request, [ 'state' => 'ok', 'token' => $token, 'query' => \Nino\Preview::QUERY. '='. $token, 'ttl' => \Nino\Preview::TTL, 'address' => '/' ] );
		}

		/**
		 *	The refusal of Theme where the entry is the fault: a look the working theme has, the stamp, what is not there to take are the codes of the lab, the rest the panel Theme's
		 *
		 *	@param		array			&$request
		 *	@param		array			$problem			What a method of Theme answered under 'problem'
		 *	@param		string		$key					The key of the entry
		 */
		private static function _refused( array &$request, array $problem, string $key ): void {

			$code = (string) ( $problem['code'] ?? '' );

			if( $code === 'missing' || $code === 'unknown' )
				\Nino\Http::fail( $request, 404, 'the look pool has no such entry', 'theme-lab_pool_look_missing', [ Take::shown( $key, \Nino\Components::NAME_LENGTH ) ], 'entry' );
			else if( $code === 'changed' )
				\Nino\Http::fail( $request, 409, 'the working theme was changed meanwhile', 'theme-lab_changed' );
			else if( $code === 'exists' )
				\Nino\Http::fail( $request, 409, 'the working theme has the look', 'theme-lab_taken', [ Take::shown( (string) ( $problem['params'][0] ?? '' ), 90 ) ], 'entry' );
			else
				\Nino\Modules\Theme\Admin::refuse( $request, $problem );
		}

		/**
		 *	Take an entry as a copy: Theme::takeLook() puts the entry and the css of the look beside the looks of the part of its group in the working theme - made, with the contract of the entry, where the
		 *	theme has none - with the source { theme: theme-lab, name: the look pool, version: the version of the feature }. A look the working theme has is not replaced unless the request says how = replace.
		 *	The request names the entry by its key and the stamp the screen read; the path is made of the entry. Soft. An entry that is refused is no entry to take, one whose component the register does not
		 *	know is no entry to take (theme-lab_pool_look_off), and a component that has the most looks a part may have takes no look more (theme-lab_pool_look_limit) - the kernel's own refusal of a ninth look is
		 *	an English sentence and is not what the screen says. The answer is as the answer of theme-lab/take for a look
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiTake( array &$appData, array &$request ): void {

			if( BlockPool::gate( $appData, $request ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$stamp = \Nino\Admin\Admin::postString( $data, 'stamp' );
			$key = \Nino\Admin\Admin::postString( $data, 'entry' );
			$read = self::_named( $appData, $request, $key );

			if( $read === null )
				return;

			if( $read['off'] === true ) {
				\Nino\Http::fail( $request, 409, 'the feature of the component is off', 'theme-lab_pool_look_off', [ $key ], 'entry' );
				return;
			}

			if( $stamp !== Theme::stamp( $appData ) ) {
				\Nino\Http::fail( $request, 409, 'the working theme was changed meanwhile', 'theme-lab_changed' );
				return;
			}

			$working = Theme::current( $appData )['files'];

			if( self::has( $working, $read['group'], $read['component'], $read['look'] ) === false && BlockPool::room( $working, $read['group'], $read['component'] ) === 0 ) {
				\Nino\Http::fail( $request, 409, 'the component has the most looks', 'theme-lab_pool_look_limit', [ $read['look'], $read['component'], BlockPool::MAX_LOOKS ], 'entry' );
				return;
			}

			$source = self::source( $appData );
			$done = Theme::takeLook( $appData, $read['json'], $read['css'], $source, $read['path'], $stamp, \Nino\Admin\Admin::postString( $data, 'how' ) );

			if( $done['problem'] !== null ) {
				self::_refused( $request, $done['problem'], $key );
				return;
			}

			$locale = \Nino\Admin\Admin::sessionLocale( $appData );

			\Nino\Http::ok( $request, [
				'stamp'		=> Theme::stamp( $appData ),
				'taken'		=> [ 'entry' => $key, 'group' => $read['group'], 'component' => $read['component'], 'look' => $read['look'], 'source' => [ 'name' => Take::words( $source['name'], $locale ), 'version' => Take::shown( $source['version'], 32 ) ] ],
				'part'		=> Feature::partWord( $done['part'] ),
				'parts'		=> Feature::parts( $appData ),
				'looks'		=> Feature::looks( $appData, $locale ),
				'uses'		=> Feature::uses( $appData ),
				'partList'	=> Feature::partList( $appData, $locale ),
				'mode'		=> Theme\Admin::mode( $appData ),
			] );
		}

		/**
		 *	Whether a folder is an entry of the look pool by its shape (_one()): what a write of the pool is asked before it writes
		 *
		 *	@param		array			$folder				path below the folder of the entry => bytes
		 *
		 *	@return 	bool
		 */
		private static function _isEntry( array $folder ): bool {
			return is_array( self::_one( $folder ) ) === true;
		}

		/**
		 *	The refusal that a write of the pool answers with: the pool is full, or the folder could not be written
		 *
		 *	@param		array			&$request
		 *	@param		string		$code					What BlockPool::write() answered
		 *	@param		string		$key					The key of the entry
		 */
		private static function _unwritten( array &$request, string $code, string $key ): void {

			$limits = \Nino\Packages::LIMITS[\Nino\Packages::THEME];

			if( $code === 'full' )
				\Nino\Http::fail( $request, 409, 'the own look pool is full', 'theme-lab_pool_look_full', [ self::MOST, $limits['files'], intdiv( $limits['bytes'], 1048576 ) ] );
			else
				\Nino\Http::fail( $request, 500, 'the entry could not be written to the look pool', 'theme-lab_pool_look_write', [ Take::shown( $key, \Nino\Components::NAME_LENGTH ) ] );
		}

		/**
		 *	Copy a look of the working theme into the own pool: the look of the part of its group as the working theme has it saved - the stamp the screen read, never the draft - as the entry the key says, which is
		 *	<component>-<look> where the request gives none. The look is the theme's own: one that is not in the part.json of the working theme is theme-lab_no_look, and a word of the schema of
		 *	the component is no look of the working theme at all. Where the pool holds the key - an own entry or a delivered one - the answer is theme-lab_pool_look_ask with the entry that would be replaced and nothing is
		 *	written until the request says over. What the theme says of where the look came from stays with the theme: the entry has the label and the ground and no source
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiCopy( array &$appData, array &$request ): void {

			if( BlockPool::gate( $appData, $request ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$group = \Nino\Admin\Admin::postString( $data, 'group' );
			$component = \Nino\Admin\Admin::postString( $data, 'component' );
			$look = \Nino\Admin\Admin::postString( $data, 'look' );
			$key = \Nino\Admin\Admin::postString( $data, 'entry' );
			$key = $key === '' ? rtrim( substr( $component. '-'. $look, 0, \Nino\Components::NAME_LENGTH ), '-' ) : $key;

			if( BlockPool::keyed( $request, $key, 'entry', 'theme-lab_pool_look_missing', 'the request names no entry' ) === false )
				return;

			if( \Nino\Admin\Admin::postString( $data, 'stamp' ) !== Theme::stamp( $appData ) ) {
				\Nino\Http::fail( $request, 409, 'the working theme was changed meanwhile', 'theme-lab_changed' );
				return;
			}

			$working = Theme::current( $appData )['files'];
			$part = json_decode( (string) ( $working['parts/'. $group. '/part.json'] ?? '' ), true );
			$entry = Feature::takePath( $group, $component, $look ) === null || $component === '' || ( $group === Feature::PAGE ) !== ( $component === Feature::PAGE ) || is_array( $part ) === false ? null : ( $part['looks'][$component][$look] ?? null );

			if( is_array( $entry ) === false ) {
				\Nino\Http::fail( $request, 404, 'the working theme has no such look', 'theme-lab_no_look', [ Take::shown( $component. '.'. $look, 90 ) ], 'look' );
				return;
			}

			unset( $entry['source'] );

			// The entry of a look of the page has no hidden: the choice to hide it is the theme's
			if( $component === Feature::PAGE )
				unset( $entry['hidden'] );

			$path = 'parts/'. $group. '/looks/'. $component. '.'. $look. '.css';
			$folder = [ 'parts/'. $group. '/part.json' => (string) json_encode( [ 'contract' => (string) ( $part['contract'] ?? '' ), 'looks' => [ $component => [ $look => $entry ] ] ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n" ];

			// A look that sets tokens and has no file is copied with none, a look of the page with a ground the same; a look that says nothing else than its label is the one with the file, empty as it is
			if( isset( $working[$path] ) === true || self::_says( $group, $component, $entry ) === false )
				$folder[$path] = (string) ( $working[$path] ?? '' );
			$why = self::analyse( $appData, $key, $folder )['reason'];

			if( $why !== '' ) {
				\Nino\Http::fail( $request, 400, 'the look is not valid: '. $why, 'theme-lab_pool_look_invalid', [ Take::shown( $key, \Nino\Components::NAME_LENGTH ), Take::shown( $why, 300 ) ], 'look' );
				return;
			}

			$held = self::entry( $appData, $key );

			if( $held !== null && ( $data['over'] ?? false ) !== true ) {

				$one = self::_one( $held['folder'] );

				\Nino\Http::fail( $request, 409, 'the entry has to be confirmed', 'theme-lab_pool_look_ask', [ $key ], 'entry' );
				$request['/nino/http/response']['body'] += [
					'key'		=> $key,
					'held'	=> [ 'own' => $held['own'], 'labels' => self::_labels( is_array( $one ) === true ? $one['entry']['label'] : null ) ],
				];

				return;
			}

			$code = BlockPool::under( $appData, static function() use ( &$appData, $key, $folder ): string { return BlockPool::write( $appData, self::OWN, $key, $folder, self::_isEntry( ... ) ); } ) ?? 'write';

			if( $code !== '' ) {
				self::_unwritten( $request, $code, $key );
				return;
			}

			\Nino\Http::ok( $request, [ 'key' => $key, 'replaced' => $held !== null ] );
		}

		/**
		 *	Duplicate an entry into the own pool: under the first free key of <key>-2, <key>-3 ..., with the new word and the labels the request gives, and its css written with the new word - every class
		 *	--look-<word> of it. The word is held to the rules of the lab for a word (theme-lab_look_regular, theme-lab_look_word) and is none the schema of the component has (theme-lab_pool_look_schema); the
		 *	labels to the rule of the lab for a label (theme-lab_look_label). The entry that is made goes through the checks of an entry like any other. An entry that is refused by the checks of an entry is no entry to duplicate
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiDuplicate( array &$appData, array &$request ): void {

			if( BlockPool::gate( $appData, $request ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$names = [];

			foreach( is_array( $data['names'] ?? null ) === true ? $data['names'] : [] as $locale => $text )
				if( is_string( $locale ) === true && is_string( $text ) === true && trim( $text ) !== '' )
					$names[$locale] = trim( $text );

			if( $names === [] ) {
				\Nino\Http::fail( $request, 400, 'the look has no label', 'theme-lab_pool_names', [], 'names' );
				return;
			}

			$word = \Nino\Admin\Admin::postString( $data, 'word' );

			if( $word === 'regular' ) {
				\Nino\Http::fail( $request, 400, 'regular is the built-in look', 'theme-lab_look_regular', [], 'word' );
				return;
			}

			if( strlen( $word ) > \Nino\Components::NAME_LENGTH || preg_match( \Nino\Components::NAME, $word ) !== 1 ) {
				\Nino\Http::fail( $request, 400, 'the word is no word of a look', 'theme-lab_look_word', [ Take::shown( $word, \Nino\Components::NAME_LENGTH ) ], 'word' );
				return;
			}

			$key = \Nino\Admin\Admin::postString( $data, 'entry' );

			if( BlockPool::keyed( $request, $key, 'entry', 'theme-lab_pool_look_missing', 'the request names no entry' ) === false )
				return;

			$found = self::entry( $appData, $key );

			if( $found === null ) {
				\Nino\Http::fail( $request, 404, 'the look pool has no such entry', 'theme-lab_pool_look_missing', [ Take::shown( $key, \Nino\Components::NAME_LENGTH ) ], 'entry' );
				return;
			}

			// An entry the checks refuse is no entry to build on, though a new word would make its look one the checks take
			$why = self::analyse( $appData, $key, $found['folder'] )['reason'];
			$one = self::_one( $found['folder'] );

			if( $why !== '' || is_array( $one ) === false ) {
				$why = $why === '' ? (string) $one : $why;
				\Nino\Http::fail( $request, 400, 'the entry is not valid: '. $why, 'theme-lab_pool_look_invalid', [ Take::shown( $key, \Nino\Components::NAME_LENGTH ), Take::shown( $why, 300 ) ], 'entry' );
				return;
			}

			if( self::_built( $appData, $one['component'], $word ) === true ) {
				\Nino\Http::fail( $request, 409, 'the component has the look built in', 'theme-lab_pool_look_schema', [ $one['component'], $word ], 'word' );
				return;
			}

			if( Feature::labelProblem( $names ) === true ) {
				\Nino\Http::fail( $request, 400, 'the label is not valid', 'theme-lab_look_label', [ Take::shown( $one['component']. '.'. $word, 90 ), Feature::LABEL ], 'names' );
				return;
			}

			// The class of the look is the component's with the word: the word it had is the word it has
			$css = $one['css'] === null ? null : (string) preg_replace( '/--look-'. preg_quote( $one['look'], '/' ). '(?![a-z0-9-])/', '--look-'. $word, $one['css'] );
			$json = [ 'contract' => $one['contract'], 'looks' => [ $one['component'] => [ $word => array_replace( $one['entry'], [ 'label' => $names ] ) ] ] ];
			$folder = [ 'parts/'. $one['group']. '/part.json' => (string) json_encode( $json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n" ];

			// The file is written where the entry has one
			if( $css !== null )
				$folder['parts/'. $one['group']. '/looks/'. $one['component']. '.'. $word. '.css'] = $css;
			$why = self::analyse( $appData, $key, $folder )['reason'];

			if( $why !== '' ) {
				\Nino\Http::fail( $request, 400, 'the look is not valid: '. $why, 'theme-lab_pool_look_invalid', [ Take::shown( $key, \Nino\Components::NAME_LENGTH ), Take::shown( $why, 300 ) ], 'names' );
				return;
			}

			$made = BlockPool::under( $appData, static function() use ( &$appData, $key, $folder ): array {

				$as = BlockPool::free( $appData, $key, self::DELIVERED, self::OWN );

				if( $as === '' )
					return [ 'code' => 'full' ];

				return [ 'code' => BlockPool::write( $appData, self::OWN, $as, $folder, self::_isEntry( ... ) ), 'key' => $as ];
			} ) ?? [ 'code' => 'write' ];

			if( $made['code'] !== '' ) {
				self::_unwritten( $request, $made['code'], $key );
				return;
			}

			\Nino\Http::ok( $request, [ 'key' => $made['key'], 'from' => $key ] );
		}

		/**
		 *	Take an entry of the own pool away: the one that is the project's, never one the feature delivers. The key is looked for in the folders of the own pool. A delivered entry of the same key is the entry of
		 *	the pool once more; the answer says so (shown)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiRemove( array &$appData, array &$request ): void {

			if( BlockPool::gate( $appData, $request ) === false )
				return;

			$key = \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'entry' );

			if( BlockPool::keyed( $request, $key, 'entry', 'theme-lab_pool_look_missing', 'the request names no entry' ) === false )
				return;

			$shown = in_array( $key, BlockPool::folders( \Nino\Features::dir(). self::DELIVERED ), true ) === true;

			if( in_array( $key, BlockPool::folders( \Nino\Filesystem::path( $appData, self::OWN ) ), true ) === false ) {

				if( $shown === true )
					\Nino\Http::fail( $request, 409, 'the entry is delivered with the feature', 'theme-lab_pool_look_own', [ $key ], 'entry' );
				else
					\Nino\Http::fail( $request, 404, 'the look pool has no such entry', 'theme-lab_pool_look_missing', [ $key ], 'entry' );

				return;
			}

			if( BlockPool::away( $appData, self::OWN, $key ) === false ) {
				self::_unwritten( $request, 'write', $key );
				return;
			}

			\Nino\Http::ok( $request, [ 'key' => $key, 'shown' => $shown ] );
		}

		/**
		 *	The files of the pool for the file that replaces the folder pool-looks/ of this feature: every entry of the delivered pool and of the own one - the own entry of a key is the one - as
		 *	pool-looks/<entry>/<path>. Each entry goes through the checks of an entry first; one that is refused or whose folder cannot be read (a file that left it out would delete it from the repository)
		 *	and a folder of more entries than it lists (DELIVERED_MOST, MOST) or of more files than the files of a theme are no files. The files of the delivered folder and of the own one are each counted against
	 *	that limit, as the folders are read: the files of both together are no folder of a theme
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											'files' => pool-looks/<entry>/<path> => bytes; 'fault' => null, or [ 'code' => invalid, 'key', 'reason' ] or [ 'code' => large ]
		 */
		public static function pack( array &$appData ): array {

			$delivered = BlockPool::folders( \Nino\Features::dir(). self::DELIVERED );
			$own = BlockPool::folders( \Nino\Filesystem::path( $appData, self::OWN ) );
			$keys = array_values( array_unique( array_merge( $delivered, $own ) ) );
			sort( $keys, SORT_STRING );

			if( count( $delivered ) > self::DELIVERED_MOST || count( $own ) > self::MOST )
				return [ 'files' => [], 'fault' => [ 'code' => 'large' ] ];

			$files = [];
			$most = \Nino\Packages::LIMITS[\Nino\Packages::THEME]['files'];
			$counted = [ 'delivered' => 0, 'own' => 0 ];

			foreach( $keys as $key ) {

				$found = self::entry( $appData, $key );
				$why = $found === null ? 'the folder cannot be read' : self::analyse( $appData, $key, $found['folder'] )['reason'];

				if( $why !== '' )
					return [ 'files' => [], 'fault' => [ 'code' => 'invalid', 'key' => $key, 'reason' => $why ] ];

				// An entry is one look of at most two files, so the 400 delivered and the 200 own entries are at most 800 and 400 files; measured with the 256 delivered entries (447 files, 1.74 for each), the full
				// pools are about 700 and 350 files, which is above the 1000 of a theme together and within it each
				$counted[$found['own'] === true ? 'own' : 'delivered'] += count( (array) $found['folder'] );

				if( max( $counted ) > $most )
					return [ 'files' => [], 'fault' => [ 'code' => 'large' ] ];

				foreach( (array) $found['folder'] as $path => $bytes )
					$files['pool-looks/'. $key. '/'. $path] = $bytes;
			}

			return [ 'files' => $files, 'fault' => null ];
		}
	}
}

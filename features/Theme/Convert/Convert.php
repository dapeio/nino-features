<?php
declare(strict_types=1);
/**
 *	Nino									A compact filesystembased php framework
 *	Modules\Theme\Convert	see _nino/Nino/Modules/Modules.php for the
 *												package-level docblock
 *
 *	@package							Dape/Nino
 *	@author								David Perchermeier <mail@dape.io>
 *	@link									https://github.com/dapeio/nino
 */
namespace Nino\Modules\Theme {

	use Nino\Modules\Theme as Feature;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Modules\Theme			What the conversion of a website of the setup wizard to a Theme website does to the files of the project
	 *
	 *										The steps are Theme::convert()'s; this class holds the ones that are about the project and not about the working theme: the backup of the
	 *										kernel, the copies in before/, the templates, the words, the menus and the blocks of the project.
	 *
	 *										The templates are the fixed list of the unit of this feature (install/manifest.php), never a name that begins with page- or frame-: what other features
	 *										laid - the pages of Members, Sign, Posts - is not in it and is not touched. Of the three, those the project has are replaced, and no other is laid: a project
	 *										without a contact page gets none. Words are laid only where the project has no word of that key; a word of the project is never written. The pictures and the
	 *										picture place of the title area are the project's and stay.
	 *
	 *										What a stop leaves: the steps before the working theme change files of the project one by one - a template, the stylesheet, a file of words, the
	 *										routes - and none of it can be taken back by a change of the working theme. A stop in them leaves the templates as far as they were laid and the rest
	 *										as it was; the website is no Theme website then (there is no theme.json), the panel offers the conversion, and a second run ends it where the first
	 *										stopped: a copy in before/ is made once - the first copy is the project's own, so it is never overwritten -, a template laid is laid with
	 *										the same bytes, a word that was laid is a word of the project, a page that is in a menu is not put in a second time. A stop in the working theme is the stop of
	 *										any change of it (Store::write(): the mark, and the panel says so). The backup that was made first is the way back in every case.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Convert {

		// The stylesheet of the project: the layer of its own in the bundle, which the conversion empties
		public const string STYLE = '/assets/style.css';

		// The menus a start page and a contact page are put into where they are in none of them yet
		private const array MENUS = [ 'main', 'footer' ];
		private const array PAGES = [ 'page-home', 'page-contact' ];

		// The pause before the one more try of a backup that finds the lock of the backups taken, in microseconds
		private const int PAUSE = 400000;

		/**
		 *	The templates of the unit of this feature: the fixed list the conversion replaces, by their names without .tpl, and the folder of the unit
		 *
		 *	@return 	array|null								[ 'dir' => the folder of the unit, absolute, 'templates' => [ name, ... ] ]; null where the unit or a template of it is not there
		 */
		public static function unit(): ?array {

			$dir = dirname( __DIR__ ). '/install';
			$manifest = is_file( $dir. '/manifest.php' ) === true ? ( static fn( string $path ): mixed => include $path )( $dir. '/manifest.php' ) : null;
			$names = [];

			foreach( is_array( $manifest ) === true && is_array( $manifest['templates'] ?? null ) === true ? $manifest['templates'] : [] as $file )
				if( is_string( $file ) === true && str_ends_with( $file, '.tpl' ) === true && is_file( $dir. '/templates/'. $file ) === true )
					$names[] = substr( $file, 0, -4 );

			return $names === [] ? null : [ 'dir' => $dir, 'templates' => $names ];
		}

		/**
		 *	The header and the footer of the project that the conversion replaces: the standard frames of the sides the theme of the unit names, where the project has the file. They are copied to
		 *	before/ and listed with the templates that are replaced; the theme Nino brings its own, which the build writes (Theme::convert() hands the sides to it), with the texts the project has
		 *	under the keys of the frame kept
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$unit					As unit() answers it
		 *
		 *	@return 	array											The names, without .tpl: frame-header, frame-footer
		 */
		public static function frames( array &$appData, array $unit ): array {

			$named = (array) json_decode( (string) @file_get_contents( $unit['dir']. '/data/theme/start/theme.json' ), true );
			$names = [];

			foreach( Feature::SIDES as $side )
				if( is_string( ( $named['frames'] ?? [] )[$side] ?? null ) === true && is_file( \Nino\Filesystem::path( $appData, '/templates/frame-'. $side. '.tpl' ) ) === true )
					$names[] = 'frame-'. $side;

			return $names;
		}

		/**
		 *	What the conversion would do to this project, for the dialog: offered while the project has pages of its own and the working theme has no theme.json
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array|null								[ 'replaces' => the templates of the unit the project has, 'absent' => those it has not, 'style' => whether style.css holds rules ]; null where it is not offered
		 */
		public static function offer( array &$appData ): ?array {

			$unit = self::unit();

			if( $unit === null || Feature::isTheme( $appData ) === true || self::pages( $appData ) === 0 )
				return null;

			$has = array_values( array_filter( $unit['templates'], static fn( string $name ): bool => is_file( \Nino\Filesystem::path( $appData, '/templates/'. $name. '.tpl' ) ) === true ) );
			$has = array_merge( $has, self::frames( $appData, $unit ) );
			$sheet = \Nino\Filesystem::path( $appData, self::STYLE );

			$begun = self::begun( $appData );

			// A conversion that stopped has emptied style.css: its rules are where it set them aside - or, where it stopped before the copy, in style.css still
			if( $begun !== null && is_file( \Nino\Filesystem::path( $appData, Feature::BEFORE ). '/style.css' ) === true )
				$sheet = \Nino\Filesystem::path( $appData, Feature::BEFORE ). '/style.css';

			return [ 'replaces' => $has, 'absent' => array_values( array_diff( $unit['templates'], $has ) ), 'style' => is_file( $sheet ) === true && (int) filesize( $sheet ) > 0,
				'stopped' => $begun === null ? null : [ 'backup' => $begun['backup'], 'there' => $begun['there'] ] ];
		}

		/**
		 *	Whether a conversion began and did not end: the state of the occasion convert that no state of another occasion follows - its detail is the backup the conversion was made
		 *	after, the first one, as every run that ends the conversion names that one - or, where no such state is the youngest, a copy in before/. Where the project is a theme website the question is not asked
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array|null								null where none began; 'backup' => the name of the first archive, '' where no state names one; 'state' => the name of that state, ''; 'there' => whether that archive is in the folder of the backups
		 */
		public static function begun( array &$appData ): ?array {

			// The state of the conversion names the backup it was made after. Where no state does - it was deleted, the pruning of the states pushed it out, or a state of another occasion
			// follows - the copies in before/ say that a conversion began, without a backup to name. They do not lie: a run that is refused at its copy step before a file of the project
			// changed takes away the copies it made, and a run that changed a file has them as the originals of what it replaced
			$state = Feature::states( $appData )[0] ?? null;

			if( $state !== null && $state['occasion'] === 'convert' ) {

				$backup = (string) $state['detail'];

				return [ 'backup' => $backup, 'state' => (string) $state['id'], 'there' => preg_match( '/^[0-9A-Za-z._-]+$/D', $backup ) === 1 && is_file( \Nino\Modules\Backups::dir( $appData ). '/'. $backup. '.php' ) === true ];
			}

			// Two patterns, not one with braces: the brace flag of glob() is glibc's, and a php on musl has no such constant - there the call ends in an exception and every request of the panel with it
			$before = \Nino\Filesystem::path( $appData, Feature::BEFORE );

			if( count( array_filter( array_merge( glob( $before. '/style.css' ) ?: [], glob( $before. '/templates/*.tpl' ) ?: [] ), 'is_file' ) ) === 0 )
				return null;

			return [ 'backup' => '', 'state' => '', 'there' => false ];
		}

		/**
		 *	How many pages the project has of its own: the pages a module makes at run time - the imprint - are not counted
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	int
		 */
		public static function pages( array &$appData ): int {
			return count( array_filter( \Nino\Pages::all( $appData ), static fn( array $page ): bool => $page['runtime'] === false ) );
		}

		/**
		 *	The backup of the kernel that the conversion is made after. A backup that finds the lock of the backups taken is tried once more after a short pause, as the
		 *	workbench's own requests take it too; then the refusal is the answer
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											'problem' => null, or backup (params: the code and the sentence of the kernel), backup_busy, backup_disk (params: MB needed, MB free); 'id' => the name of the archive; 'lacking' => the names of the files it lacks
		 */
		public static function backup( array &$appData ): array {

			for( $try = 0; ; $try++ ) {

				$held = [];
				$unfit = [];
				$made = \Nino\Modules\Backups::now( $appData, $held, $unfit );

				if( is_string( $made ) === true )
					return [ 'problem' => null, 'id' => $made, 'lacking' => array_values( array_unique( array_merge( $held, $unfit ) ) ) ];

				$code = (string) ( $made[2] ?? '' );

				if( $code !== 'backups_busy' )
					break;

				if( $try > 0 )
					return [ 'problem' => [ 'code' => 'backup_busy', 'path' => '', 'params' => [] ], 'id' => '', 'lacking' => [] ];

				// A test says here what happens between the two tries; a request waits a moment
				if( ( $appData['./nino/theme/convert/pause'] ?? null ) instanceof \Closure )
					$appData['./nino/theme/convert/pause']();
				else
					usleep( self::PAUSE );
			}

			if( $code === 'backups_disk' )
				return [ 'problem' => [ 'code' => 'backup_disk', 'path' => '', 'params' => [ (int) ( $made[3][0] ?? 0 ), (int) ( $made[3][1] ?? 0 ) ] ], 'id' => '', 'lacking' => [] ];

			return [ 'problem' => [ 'code' => 'backup', 'path' => '', 'params' => [ $code, (string) ( $made[1] ?? '' ) ] ], 'id' => '', 'lacking' => [] ];
		}

		/**
		 *	The files of the project the conversion changes, in the order of its steps: a copy of what is replaced into before/ - once, the first copy is the project's own -, the
		 *	stylesheet emptied, the templates of the unit laid over the ones the project has, the words of them that the project has none of, the menus. The caller holds the lock of the
		 *	working theme; a failure stops here with the files laid so far, and the class says what that leaves
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$unit					As unit() answers it
		 *
		 *	@return 	array											'problem' => null, or laid (the file that could not be written); 'written' => the files of the project that were changed, below the folder of the project; 'replaced', 'absent' => the templates; 'before' => the copies
		 *																made, below before/; 'style' => whether before/style.css holds rules; 'texts' => how many words were laid; 'menus' => [ [ 'uri', 'menus' => [ ... ] ], ... ]; 'menusFailed' => the pages that were not put into a menu
		 */
		public static function lay( array &$appData, array $unit ): array {

			$answer = [ 'problem' => null, 'written' => [], 'replaced' => [], 'absent' => [], 'before' => [], 'style' => false, 'texts' => 0, 'menus' => [], 'menusFailed' => [] ];
			$stop = static function( array $answer, string $path ) use ( &$appData ): array {

				// A refusal before a file of the project changed is no change: the copies this run made are taken away, and a copy an earlier run made is not in the list
				if( $answer['written'] === [] ) {

					foreach( $answer['before'] as $copy )
						@unlink( \Nino\Filesystem::path( $appData, Feature::BEFORE ). '/'. $copy );

					$answer['before'] = [];
				}

				$answer['problem'] = [ 'code' => 'laid', 'path' => $path, 'params' => [] ];

				return $answer;
			};

			foreach( $unit['templates'] as $name )
				$answer[is_file( \Nino\Filesystem::path( $appData, '/templates/'. $name. '.tpl' ) ) === true ? 'replaced' : 'absent'][] = $name;

			$answer['replaced'] = array_merge( $answer['replaced'], self::frames( $appData, $unit ) );

			// What is replaced is copied first, and a copy that is there is the project's own and stays: the run that follows a stop copies nothing over it
			$before = \Nino\Filesystem::path( $appData, Feature::BEFORE );

			// A link in the way would take the copies out of the project, as it would take the files of the working theme: nothing is written where one is
			foreach( [ 'data/theme' => dirname( $before ), 'data/theme/before' => $before, 'data/theme/before/templates' => $before. '/templates' ] as $name => $folder )
				if( is_link( $folder ) === true )
					return $stop( $answer, $name );

			$sheet = \Nino\Filesystem::path( $appData, self::STYLE );
			$copies = [];

			foreach( $answer['replaced'] as $name )
				$copies[\Nino\Filesystem::path( $appData, '/templates/'. $name. '.tpl' )] = 'templates/'. $name. '.tpl';

			if( is_file( $sheet ) === true )
				$copies[$sheet] = 'style.css';

			foreach( $copies as $from => $to ) {

				if( is_file( $before. '/'. $to ) === true )
					continue;

				$bytes = @file_get_contents( $from );

				if( $bytes === false || ( is_dir( dirname( $before. '/'. $to ) ) === false && @mkdir( dirname( $before. '/'. $to ), 0755, true ) === false && is_dir( dirname( $before. '/'. $to ) ) === false )
					|| \Nino\Filesystem::writeAtomic( $before. '/'. $to, $bytes ) === false )
					return $stop( $answer, 'data/theme/before/'. $to );

				$answer['before'][] = $to;
			}

			$answer['style'] = is_file( $before. '/style.css' ) === true && (int) filesize( $before. '/style.css' ) > 0;

			// From here on a file of the project changes: what is written is named, so that a stop is told as one that changed something
			if( is_file( $sheet ) === true && (int) filesize( $sheet ) > 0 ) {

				if( \Nino\Filesystem::writeAtomic( $sheet, '' ) === false )
					return $stop( $answer, 'assets/style.css' );

				$answer['written'][] = 'assets/style.css';
			}

			foreach( $answer['replaced'] as $name ) {

				// A header or a footer is not laid: the build writes it from the block of the theme
				if( str_starts_with( $name, 'frame-' ) === true )
					continue;

				$path = \Nino\Filesystem::path( $appData, '/templates/'. $name. '.tpl' );
				$bytes = (string) file_get_contents( $unit['dir']. '/templates/'. $name. '.tpl' );

				if( @file_get_contents( $path ) === $bytes )
					continue;

				if( \Nino\Filesystem::writeAtomic( $path, $bytes ) === false )
					return $stop( $answer, 'templates/'. $name. '.tpl' );

				$answer['written'][] = 'templates/'. $name. '.tpl';

				// A test says here what happens between two files: a process that is killed leaves the files laid so far
				if( ( $appData['./nino/theme/convert/after'] ?? null ) instanceof \Closure )
					$appData['./nino/theme/convert/after']( $name );
			}

			$texts = self::_texts( $appData, $unit, $answer['replaced'] );

			if( is_string( $texts ) === true )
				return $stop( $answer, $texts );

			$answer['texts'] = $texts['added'];
			$answer['written'] = array_merge( $answer['written'], $texts['written'] );

			$menus = self::_menus( $appData, $answer['replaced'] );
			$answer['menus'] = $menus['put'];
			$answer['menusFailed'] = $menus['failed'];

			if( $menus['put'] !== [] )
				$answer['written'][] = 'config.php';

			return $answer;
		}

		/**
		 *	The blocks of the project that move into the theme: each folder of private/blocks/ that is a block of a theme - the files of the forms of a theme alone - whose key the
		 *	theme the conversion lays has no block of, and that the check of a theme takes together with it. Nothing is read of what stays or written anywhere
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$base					path => bytes, the files of the theme the conversion lays
		 *
		 *	@return 	array											'files' => path => bytes of the blocks that move, below the folder of the theme; 'moved' => their keys; 'kept' => [ [ 'key', 'why' => shipped, files, unreadable or the code of the check, 'detail' => what the check says of it, '' for none ], ... ]
		 */
		public static function blocks( array &$appData, array $base ): array {

			$answer = [ 'files' => [], 'moved' => [], 'kept' => [] ];
			$dir = self::_blocksDir( $appData );
			$keys = [];

			$answered = [];

			foreach( is_dir( $dir ) === true && is_link( $dir ) === false ? (array) scandir( $dir ) : [] as $name ) {

				if( is_string( $name ) === false || $name === '.' || $name === '..' || $name[0] === '.' || is_dir( $dir. '/'. $name ) === false )
					continue;

				// A folder that is a link is no block of the project: it is named, and not read
				if( is_link( $dir. '/'. $name ) === true )
					$answered[$name] = [ 'key' => $name, 'why' => 'link', 'detail' => '' ];
				elseif( preg_match( '/^[a-z][a-z0-9-]*$/D', $name ) !== 1 )
					$answered[$name] = [ 'key' => $name, 'why' => 'key', 'detail' => '' ];
				else
					$keys[] = $name;
			}

			sort( $keys, SORT_STRING );
			$answer['kept'] = array_values( $answered );

			if( $keys === [] )
				return self::_sorted( $answer );

			// The folder above is read, so that the paths are the ones of a theme; whatever it holds that is no block is not looked at
			$read = \Nino\Packages::read( \Nino\Packages::THEME, dirname( $dir ) );

			if( $read['problem'] !== null ) {

				foreach( $keys as $key )
					$answer['kept'][] = [ 'key' => $key, 'why' => 'unreadable', 'detail' => (string) ( $read['problem']['code'] ?? '' ) ];

				return self::_sorted( $answer );
			}

			$result = $base;

			foreach( $keys as $key ) {

				$own = array_filter( $read['files'], static fn( string $path ): bool => str_starts_with( $path, 'blocks/'. $key. '/' ), ARRAY_FILTER_USE_KEY );
				$left = array_filter( (array) $read['skipped'], static fn( mixed $path ): bool => is_string( $path ) === true && str_starts_with( $path, 'blocks/'. $key. '/' ) );

				// A block with a file no form of a theme names would be torn apart by the move
				if( $left !== [] || $own === [] ) {
					$answer['kept'][] = [ 'key' => $key, 'why' => 'files', 'detail' => '' ];
					continue;
				}

				if( array_filter( $base, static fn( string $path ): bool => str_starts_with( $path, 'blocks/'. $key. '/' ), ARRAY_FILTER_USE_KEY ) !== [] ) {
					$answer['kept'][] = [ 'key' => $key, 'why' => 'shipped', 'detail' => '' ];
					continue;
				}

				$problem = \Nino\Packages::check( $appData, \Nino\Packages::THEME, $result + $own );

				if( $problem !== null ) {
					$answer['kept'][] = [ 'key' => $key, 'why' => (string) $problem['code'], 'detail' => is_string( $problem['params'][0] ?? null ) === true ? $problem['params'][0] : '' ];
					continue;
				}

				$result += $own;
				$answer['files'] += $own;
				$answer['moved'][] = $key;
			}

			return self::_sorted( $answer );
		}

		/**
		 *	Take the blocks that moved out of private/blocks/: they are in the working theme, and its folder of blocks is the one the website reads first
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$keys					The keys of the blocks that moved
		 *
		 *	@return 	array											The keys that are still in private/blocks/
		 */
		public static function release( array &$appData, array $keys ): array {

			$dir = self::_blocksDir( $appData );
			$left = [];

			foreach( $keys as $key ) {

				\Nino\Filesystem::removeDir( $dir. '/'. $key );

				if( @lstat( $dir. '/'. $key ) !== false )
					$left[] = $key;
			}

			return $left;
		}

		/**
		 *	The blocks that stay, by their keys
		 *
		 *	@param		array 		$answer				As blocks() answers it
		 *
		 *	@return 	array
		 */
		private static function _sorted( array $answer ): array {

			usort( $answer['kept'], static fn( array $one, array $other ): int => strcmp( $one['key'], $other['key'] ) );

			return $answer;
		}

		/**
		 *	The folder of the blocks of the project, where the kernel reads them first: the content folder of the project and the one of its blocks
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	string
		 */
		private static function _blocksDir( array &$appData ): string {
			return ( (string) ( $appData['./nino/filesystem/contentpath'] ?? '' ) !== '' ? (string) $appData['./nino/filesystem/contentpath'] : \Nino\Filesystem::path( $appData, '' ) ). \Nino\Blocks::OWN;
		}

		/**
		 *	The words of the templates that were replaced, laid in every language the project has, for the keys the project has none of: the words of the template itself, and the
		 *	name, title, description and address of the page it draws. In a language the unit has no words of, a key is laid empty, as the kernel does for a unit
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$unit					As unit() answers it
		 *	@param		array			$names				The templates that were replaced
		 *
		 *	@return 	array|string							[ 'added' => how many keys, 'written' => the files of words that were written ]; the file that could not be written
		 */
		private static function _texts( array &$appData, array $unit, array $names ): array|string {

			$pages = array_map( static fn( string $name ): string => substr( $name, 5 ), array_filter( $names, static fn( string $name ): bool => str_starts_with( $name, 'page-' ) === true ) );
			$mine = static function( string $key ) use ( $names, $pages ): bool {

				foreach( $names as $name )
					if( str_starts_with( $key, '[[/template/'. $name. '/' ) === true )
						return true;

				foreach( $pages as $page )
					if( str_starts_with( $key, '[[/_nino/webpage/'. $page. '/' ) === true )
						return true;

				return false;
			};

			$files = [ '/text/global.php' => $unit['dir']. '/text/global.php' ];
			$native = \Nino\Locales::getNativeLocale( $appData );
			$standard = [ $native, 'en_US' ];

			foreach( \Nino\Locales::getAvailableLocales( $appData ) as $locale ) {

				$from = $unit['dir']. '/text/'. $locale. '.php';

				foreach( $standard as $other )
					if( is_file( $from ) === false && is_file( $unit['dir']. '/text/'. $other. '.php' ) === true )
						$from = $unit['dir']. '/text/'. $other. '.php';

				$files['/text/'. $locale. '.php'] = $from;
			}

			$added = 0;
			$written = [];

			foreach( $files as $path => $from ) {

				$fragment = is_file( $from ) === true ? (array) ( static fn( string $file ): mixed => include $file )( $from ) : [];
				$fragment = array_filter( $fragment, static fn( mixed $text, mixed $key ): bool => is_string( $key ) === true && $mine( $key ) === true, ARRAY_FILTER_USE_BOTH );

				// A language the unit has no words of is laid empty
				if( $path !== '/text/global.php' && is_file( $unit['dir']. $path ) === false )
					$fragment = array_fill_keys( array_keys( $fragment ), '' );

				$before = \Nino\Filesystem::getFileContent( $appData, $path, [] );
				$new = count( array_diff_key( $fragment, is_array( $before ) === true ? $before : [] ) );

				if( $new === 0 )
					continue;

				if( \Nino\Features::mergeText( $appData, $path, $fragment, false ) === false )
					return ltrim( $path, '/' );

				$added += $new;
				$written[] = ltrim( $path, '/' );
			}

			return [ 'added' => $added, 'written' => $written ];
		}

		/**
		 *	Put the start page and the contact page into the main menu and the footer menu, each menu it is not in yet and that the project has. The page is saved as it stands - its
		 *	addresses, its words, its status - with the menus it was in and the new ones, by \Nino\Pages::put(), which writes nothing that does not change and puts a page behind the ones
		 *	a menu has. A page of the project that draws another template is not looked at
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$names				The templates that were replaced
		 *
		 *	@return 	array											'put' => [ [ 'uri', 'menus' => the menus it was put into ], ... ]; 'failed' => the Element-URIs of the pages that were not saved
		 */
		private static function _menus( array &$appData, array $names ): array {

			$answer = [ 'put' => [], 'failed' => [] ];
			$menus = array_values( array_intersect( self::MENUS, \Nino\Pages::navKeys( $appData ) ) );

			if( $menus === [] )
				return $answer;

			$locales = \Nino\Locales::getAvailableLocales( $appData );

			foreach( \Nino\Pages::all( $appData ) as $page ) {

				$missing = array_values( array_diff( $menus, $page['navs'] ) );

				if( $page['runtime'] === true || in_array( $page['template'], self::PAGES, true ) === false || in_array( $page['template'], $names, true ) === false || $missing === [] )
					continue;

				$routes = (array) \Nino\AppData::stored( $appData, '/nino/http/routes', [] );
				$keys = \Nino\Pages::keys( $routes, $page['uri'] );
				$first = is_array( $routes[$keys[0] ?? ''] ?? null ) === true ? $routes[$keys[0]] : [];
				$addresses = [];

				foreach( $keys as $key )
					$addresses[is_string( $routes[$key]['locale'] ?? null ) === true ? $routes[$key]['locale'] : ''] ??= substr( $key, strlen( 'GET:/' ) );

				$text = [];

				foreach( $locales as $locale ) {

					$words = (array) \Nino\Filesystem::getFileContent( $appData, '/text/'. $locale. '.php', [] );

					foreach( [ 'name', 'title', 'description' ] as $field )
						$text[$locale][$field] = is_string( $words['[[/_nino/webpage'. $page['uri']. '/'. $field. ']]'] ?? null ) === true ? $words['[[/_nino/webpage'. $page['uri']. '/'. $field. ']]'] : '';
				}

				$put = \Nino\Pages::put( $appData, [ 'uri' => $page['uri'], 'originalUri' => $page['uri'], 'template' => $page['template'], 'httpUris' => $addresses, 'text' => $text,
					'navs' => array_merge( $page['navs'], $missing ), 'statusCode' => (int) ( $first['statusCode'] ?? 200 ) ] );

				if( isset( $put['error'] ) === true ) {
					$answer['failed'][] = $page['uri'];
					continue;
				}

				// put() takes the words as a form hands them over and writes them as it stores a form: a word the dev wrote by hand, with a quote in it, would come back in another spelling. The words of the page are the dev's: the three keys are written back as they were read
				foreach( $locales as $locale ) {

					$current = (array) \Nino\Filesystem::getFileContent( $appData, '/text/'. $locale. '.php', [] );
					$back = [];

					foreach( $text[$locale] as $field => $word )
						if( isset( $current['[[/_nino/webpage'. $page['uri']. '/'. $field. ']]'] ) === true && $current['[[/_nino/webpage'. $page['uri']. '/'. $field. ']]'] !== $word )
							$back['[[/_nino/webpage'. $page['uri']. '/'. $field. ']]'] = $word;

					if( $back !== [] && \Nino\Features::mergeText( $appData, '/text/'. $locale. '.php', $back, true ) === false )
						$answer['failed'][] = $page['uri'];
				}

				$answer['put'][] = [ 'uri' => $page['uri'], 'menus' => $missing ];
			}

			return $answer;
		}
	}
}

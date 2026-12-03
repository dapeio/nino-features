<?php
declare(strict_types=1);
/**
 *	Nino									A compact filesystembased php framework
 *	Modules\Theme\Store		see _nino/Nino/Modules/Modules.php for the
 *												package-level docblock
 *
 *	@package							Dape/Nino
 *	@author								David Perchermeier <mail@dape.io>
 *	@link									https://github.com/dapeio/nino
 */
namespace Nino\Modules\Theme {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Modules\Theme			The store: the working theme as the folder private/data/theme/current/, read through the list of the forms of a theme of
	 *										the kernel (\Nino\Packages) and written file by file
	 *
	 *										The folder is read by \Nino\Packages::read() and held to \Nino\Packages::check(): what has no form is left out of what is read, named,
	 *										and never touched - a .git folder, a note, a file of another tool in a part stay where they are through every write. A write changes the
	 *										files it is given and no other: each is written beside its place and renamed over it, a file whose bytes are the ones it holds is not
	 *										written, and the theme that results is checked before the first byte is written - a write that would make the folder no theme is refused whole.
	 *										A json file is written in one form, whoever wrote it before: the keys of the file in a fixed order, a map of tokens, looks or words sorted
	 *										by its keys, the indentation of php, a line feed at the end - so that a diff shows what changed and nothing else.
	 *
	 *										One lock holds the writers apart (LOCK, a lock of the kernel's file locks). A writer waits for it a short time and is then refused with
	 *										the code busy. Reading takes no lock, frees none and mends nothing: a lock another request holds is theirs, and a reader that came upon a
	 *										folder in the middle of a change reads what the files say at that moment and leaves it.
	 *
	 *										The stamp is what a person who read the folder passes back with a change, and what tells the workbench that the output is not built from
	 *										the folder as it is: the names, sizes and times of the files of the list, the version of the register of the components, the groups
	 *										and the versions of the features that bring them, and the version of the kernel. No file is read for it.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Store {

		// How long a writer waits for the lock: this many tries, this many microseconds apart
		public const int WAIT_TRIES = 20;
		public const int WAIT_PAUSE = 100000;

		// The order of the keys of the json files of a theme; keys a file has that are not listed follow in the order they came
		private const array ORDER = [
			'theme.json'	=> [ 'key', 'version', 'name', 'description', 'license', 'brand', 'source' ],
			'part.json'		=> [ 'contract', 'tokens', 'looks', 'standard', 'source' ],
			'block.json'	=> [ 'name', 'description', 'category', 'rank', 'images', 'label', 'variants', 'source' ],
		];

		// How far below the folder the files of the list lie: blocks/<block>/images/<file>
		private const int DEPTH = 4;

		// The folders of a theme the stamp looks into, and nothing else: they are the roots of the forms with folders in the list of the kernel
		private const array BRANCHES = [ 'parts', 'blocks' ];

		/**
		 *	The folder of the working theme, absolute
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	string
		 */
		public static function dir( array &$appData ): string {
			return \Nino\Filesystem::path( $appData, \Nino\Modules\Theme::CURRENT );
		}

		/**
		 *	The working theme as the files the list knows, and what was left out and what is wrong. Nothing is locked, written or mended
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											'files' => path => bytes; 'skipped' => the paths left out, as \Nino\Packages::read() names them; 'problem' => null, or the first fault of
		 *																reading the folder or of checking its files as a theme, as \Nino\Packages::check() answers it: [ 'code', 'path', 'params' ]
		 */
		public static function read( array &$appData ): array {

			return self::readDir( $appData, self::dir( $appData ) );
		}

		/**
		 *	A folder as a theme, as read() does for the working theme: what is read of it and what is wrong with it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$dir					The folder, absolute
		 *
		 *	@return 	array											As read() answers it
		 */
		public static function readDir( array &$appData, string $dir ): array {

			$read = \Nino\Packages::read( \Nino\Packages::THEME, $dir );

			if( $read['problem'] === null )
				$read['problem'] = \Nino\Packages::check( $appData, \Nino\Packages::THEME, $read['files'] );

			// A name the disk holds may be no UTF-8: it is named in the report and in json, so a name that is none is shown with ? for every byte that is no plain character
			$read['skipped'] = array_map( static fn( $name ): string => is_string( $name ) === true && mb_check_encoding( $name, 'UTF-8' ) === true ? $name : (string) preg_replace( '/[^\x20-\x7e]/', '?', (string) $name ), (array) $read['skipped'] );

			return $read;
		}

		/**
		 *	The stamp of the working theme: what a change is passed with, and what the build is compared with
		 *
		 *	The names, sizes and times of the files of the folder that the list names - never what they hold -, the version of the register of the components
		 *	(a feature that is switched on or changed alters which parts hold), the groups of the register with the version of the feature each belongs to, and the
		 *	version of the kernel (the contract of the page is one with it). The time of a file is in whole seconds: a file that is written by hand within the
		 *	second of the build, to the byte of the same length, is not seen by it - a write through write() is, since it builds
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	string										sha1
		 */
		public static function stamp( array &$appData ): string {

			$lines = [];
			$dir = self::dir( $appData );

			foreach( self::BRANCHES as $branch )
				self::_walk( $dir, $branch, 1, $lines );

			foreach( [ 'theme.json', 'theme.css', 'preview.webp', 'LICENSE.txt', 'README.md' ] as $name )
				self::_note( $dir, $name, $lines );

			sort( $lines, SORT_STRING );

			$groups = [];

			foreach( \Nino\Components::groups( $appData ) as $group => $declared )
				$groups[] = $group. '@'. (string) ( \Nino\Features::get( $appData, (string) ( $declared['feature'] ?? '' ) )['version'] ?? '' );

			sort( $groups, SORT_STRING );

			return sha1( implode( "\n", $lines ). "\n\n". \Nino\Components::version( $appData ). "\n". implode( "\n", $groups ). "\n". \Nino\VERSION );
		}

		/**
		 *	Run a function holding the lock of the writers. A request that holds it already - a writer that builds - runs the function with it and does not release it
		 *	afterwards: the one that took it does. The lock is waited for a short time (WAIT_TRIES) unless $wait is false, which tries it once
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		\Closure	$run					function(): mixed - what it answers is answered; it may not answer null
		 *	@param		array|null								&$problem			(reference) Set where the lock was not had: [ 'code' => busy or unlockable, 'path' => '', 'params' => [] ]
		 *	@param		bool			$wait					Whether to wait
		 *
		 *	@return 	mixed											What the function answered; null where the lock was not had
		 */
		public static function under( array &$appData, \Closure $run, ?array &$problem = null, bool $wait = true ): mixed {

			$problem = null;
			$held = \Nino\Filesystem::isLocked( $appData, \Nino\Modules\Theme::LOCK );

			if( $held === false ) {

				if( \Nino\Filesystem::lockUsable( $appData, \Nino\Modules\Theme::LOCK ) === false ) {
					$problem = [ 'code' => 'unlockable', 'path' => '', 'params' => [] ];

					return null;
				}

				$taken = false;

				for( $try = 0; $try < ( $wait === true ? self::WAIT_TRIES : 1 ) && $taken === false; $try++ ) {

					if( $try > 0 )
						usleep( self::WAIT_PAUSE );

					$taken = \Nino\Filesystem::lockFile( $appData, \Nino\Modules\Theme::LOCK, false );
				}

				if( $taken === false ) {
					$problem = [ 'code' => 'busy', 'path' => '', 'params' => [] ];

					return null;
				}
			}

			try {

				// Before anything reads or builds the working theme: the one who holds the lock takes the delivery of the unit first
				if( $held === false )
					self::_take( $appData );

				return $run();
			}
			finally {

				if( $held === false )
					\Nino\Filesystem::unlockFile( $appData, \Nino\Modules\Theme::LOCK );
			}
		}

		/**
		 *	Take the delivery of the install unit where there is one: the folder START is no theme the site reads, and goes either way. It is a cheap look at one path where there is none
		 *
		 *	Every request that asks whether the project is a theme website passes here (Theme::working()), and so does every writer and every build (under()). The lock is tried once: where
		 *	another request holds it, that one takes the delivery before it does anything else, and this request goes on without
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		public static function deliver( array &$appData ): void {

			if( @lstat( \Nino\Filesystem::path( $appData, \Nino\Modules\Theme::START ) ) !== false )
				self::under( $appData, static fn(): bool => true, $problem, false );
		}

		/**
		 *	The delivery of the install unit becomes the working theme, or is removed. The caller holds the lock
		 *
		 *	Where the working theme has no theme.json and the folder is not there or is empty, the delivery becomes the folder whole, by one rename. A folder with anything in it and no
		 *	theme.json is the project's - a .git, notes, a css of its own - and is never overwritten: the delivery is removed and the build reports what is wrong with the folder.
		 *	Where the working theme has a theme.json - the unit was applied a second time, in a project that has a theme of its own - the delivery is removed and the folder of the working
		 *	theme is not touched: a file of Nino never reaches another theme
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		private static function _take( array &$appData ): void {

			$start = \Nino\Filesystem::path( $appData, \Nino\Modules\Theme::START );

			if( @lstat( $start ) === false )
				return;

			$current = self::dir( $appData );
			$file = $current. '/theme.json';

			// A link or a file in the place of the delivery is none
			if( is_link( $start ) === true || is_dir( $start ) === false || ( is_file( $file ) === true && is_link( $file ) === false ) ) {
				\Nino\Filesystem::removeDir( $start );

				return;
			}

			// Nothing of the project is overwritten: a folder with anything in it and no theme.json stays as it is - the build says what is wrong with it - and the delivery goes. Only
			// a folder that is not there or is empty gives its place to the delivery
			if( @lstat( $current ) !== false ) {

				if( is_link( $current ) === true || is_dir( $current ) === false || array_diff( (array) @scandir( $current ), [ '.', '..' ] ) !== [] ) {
					\Nino\Filesystem::removeDir( $start );

					return;
				}

				if( @rmdir( $current ) === false )
					return;
			}

			@rename( $start, $current );
		}

		/**
		 *	Change files of the working theme. The caller holds the lock (under()) and has compared the stamp
		 *
		 *	The files that result are checked as a theme before a byte is written, and what is refused is refused whole. A file that is not in the list of the
		 *	forms is refused by its path. A file is written only where its bytes differ from the ones it holds. Nothing the list does not know is read, changed
		 *	or removed. A folder that is a link, or a link in the way of a file, is not written through
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$changes			path => the new bytes, or null to remove the file
		 *
		 *	@return 	array											'problem' => null, or [ 'code', 'path', 'params' ]; 'written' => the paths written; 'removed' => the paths removed
		 */
		public static function write( array &$appData, array $changes ): array {

			$answer = [ 'problem' => null, 'written' => [], 'removed' => [] ];
			$dir = self::dir( $appData );

			if( $dir === '' )
				return [ 'problem' => [ 'code' => 'unreadable', 'path' => '', 'params' => [] ] ] + $answer;

			foreach( $changes as $path => $bytes )
				if( \Nino\Packages::shape( \Nino\Packages::THEME, (string) $path ) === null )
					return [ 'problem' => [ 'code' => 'not-allowed', 'path' => (string) $path, 'params' => [ 'theme' ] ] ] + $answer;
				else if( $bytes !== null && is_string( $bytes ) === false )
					return [ 'problem' => [ 'code' => 'text', 'path' => (string) $path, 'params' => [] ] ] + $answer;

			$read = \Nino\Packages::read( \Nino\Packages::THEME, $dir );

			// A folder that does not exist is a theme with no file yet: the first write makes it
			if( $read['problem'] !== null && is_dir( $dir ) === true )
				return [ 'problem' => $read['problem'] ] + $answer;

			$files = $read['files'];
			$result = $files;

			foreach( $changes as $path => $bytes ) {

				$path = (string) $path;

				if( $bytes === null )
					unset( $result[$path] );
				else
					$result[$path] = self::form( $path, $bytes );
			}

			$problem = \Nino\Packages::check( $appData, \Nino\Packages::THEME, $result );

			if( $problem !== null )
				return [ 'problem' => $problem ] + $answer;

			$put = [];

			foreach( $changes as $path => $bytes ) {

				$path = (string) $path;

				if( $bytes === null ? isset( $files[$path] ) === true : ( $files[$path] ?? null ) !== $result[$path] )
					$put[$path] = $bytes === null ? null : $result[$path];
			}

			foreach( array_keys( $put ) as $path )
				if( self::_linked( $dir, $path ) === true )
					return [ 'problem' => [ 'code' => 'path', 'path' => $path, 'params' => [] ] ] + $answer;

			foreach( $put as $path => $bytes ) {

				$file = $dir. '/'. $path;

				if( $bytes === null ) {

					if( @unlink( $file ) === false && file_exists( $file ) === true )
						return [ 'problem' => [ 'code' => 'remove', 'path' => $path, 'params' => [] ] ] + $answer;

					$answer['removed'][] = $path;
					self::_tidy( $dir, dirname( $path ) );

					continue;
				}

				if( is_dir( dirname( $file ) ) === false && @mkdir( dirname( $file ), 0755, true ) === false && is_dir( dirname( $file ) ) === false )
					return [ 'problem' => [ 'code' => 'write', 'path' => $path, 'params' => [] ] ] + $answer;

				if( \Nino\Filesystem::writeAtomic( $file, $bytes ) === false )
					return [ 'problem' => [ 'code' => 'write', 'path' => $path, 'params' => [] ] ] + $answer;

				$answer['written'][] = $path;
			}

			return $answer;
		}

		/**
		 *	The bytes of a file of a theme in the one form it is written in. A json file is encoded again with its keys in the order of its kind, a text that is
		 *	no json map is left as it is for the check to refuse; any other file is as it is
		 *
		 *	@param		string		$path					Below the folder of the theme
		 *	@param		string		$bytes
		 *
		 *	@return 	string
		 */
		public static function form( string $path, string $bytes ): string {

			if( str_ends_with( $path, '.json' ) === false )
				return $bytes;

			$data = json_decode( $bytes, true );

			if( is_array( $data ) === false )
				return $bytes;

			$name = basename( $path );

			if( isset( self::ORDER[$name] ) === true && $data !== [] && array_is_list( $data ) === false ) {

				$first = [];

				foreach( self::ORDER[$name] as $key )
					if( array_key_exists( $key, $data ) === true )
						$first[$key] = $data[$key];

				$data = $first + $data;

				foreach( [ 'name', 'description', 'label' ] as $key )
					if( is_array( $data[$key] ?? null ) === true )
						ksort( $data[$key] );

				if( $name === 'theme.json' && is_array( $data['brand'] ?? null ) === true )
					$data['brand'] = self::_sorted( $data['brand'], \Nino\Modules\Design\Brand::KEYS );

				if( is_array( $data['source'] ?? null ) === true )
					$data['source'] = self::_sorted( $data['source'], [ 'theme', 'name', 'version' ] );

				if( $name === 'part.json' ) {

					foreach( [ 'tokens', 'standard' ] as $key )
						if( is_array( $data[$key] ?? null ) === true )
							ksort( $data[$key] );

					if( is_array( $data['looks'] ?? null ) === true ) {

						ksort( $data['looks'] );

						foreach( $data['looks'] as $component => $looks ) {

							if( is_array( $looks ) === false )
								continue;

							ksort( $looks );

							foreach( $looks as $look => $entry )
								if( is_array( $entry ) === true ) {

									$entry = self::_sorted( $entry, [ 'label', 'source' ] );

									if( is_array( $entry['label'] ?? null ) === true )
										ksort( $entry['label'] );

									if( is_array( $entry['source'] ?? null ) === true )
										$entry['source'] = self::_sorted( $entry['source'], [ 'theme', 'name', 'version' ] );

									$looks[$look] = $entry;
								}

							$data['looks'][$component] = $looks;
						}
					}
				}
			}

			// A map with nothing in it stays a map: a reader of tokens, standard, brand or looks expects an object
			if( isset( self::ORDER[$name] ) === true && array_is_list( $data ) === false ) {

				foreach( [ 'tokens', 'standard', 'brand', 'looks', 'source', 'name', 'description', 'label' ] as $key )
					if( ( $data[$key] ?? null ) === [] )
						$data[$key] = new \stdClass();

				if( is_array( $data['looks'] ?? null ) === true )
					foreach( $data['looks'] as $component => $looks )
						if( $looks === [] )
							$data['looks'][$component] = new \stdClass();
			}

			return (string) json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n";
		}

		/**
		 *	A map with the keys of a list first, in its order, and the others after them as they came
		 *
		 *	@param		array			$map
		 *	@param		array			$order
		 *
		 *	@return 	array
		 */
		private static function _sorted( array $map, array $order ): array {

			$first = [];

			foreach( $order as $key )
				if( array_key_exists( $key, $map ) === true )
					$first[$key] = $map[$key];

			return $first + $map;
		}

		/**
		 *	Whether a folder on the way to a file, or the file, is a link: nothing is written through one
		 *
		 *	@param		string		$dir					The folder of the theme
		 *	@param		string		$path					Below it
		 *
		 *	@return 	bool
		 */
		private static function _linked( string $dir, string $path ): bool {

			$at = $dir;

			foreach( explode( '/', $path ) as $segment ) {

				$at .= '/'. $segment;

				if( is_link( $at ) === true )
					return true;
			}

			return false;
		}

		/**
		 *	Take the folders that a removed file left empty away, up to the folder of the theme and not it. A folder that holds anything is left: rmdir() refuses it
		 *
		 *	@param		string		$dir					The folder of the theme
		 *	@param		string		$below				The folder of the file that was removed, below it
		 *
		 *	@return 	void
		 */
		private static function _tidy( string $dir, string $below ): void {

			while( $below !== '' && $below !== '.' && @rmdir( $dir. '/'. $below ) === true )
				$below = dirname( $below );
		}

		/**
		 *	The files of a folder of a theme that the list names, as lines of the stamp: path, size and time
		 *
		 *	@param		string		$dir					The folder of the theme
		 *	@param		string		$below				The folder to look into, below it
		 *	@param		int				$depth
		 *	@param		array			&$lines				(reference)
		 *
		 *	@return 	void
		 */
		private static function _walk( string $dir, string $below, int $depth, array &$lines ): void {

			$names = is_dir( $dir. '/'. $below ) === true && is_link( $dir. '/'. $below ) === false ? @scandir( $dir. '/'. $below ) : false;

			foreach( $names === false ? [] : $names as $name ) {

				if( $name === '' || $name[0] === '.' )
					continue;

				$path = $below. '/'. $name;

				if( is_link( $dir. '/'. $path ) === true )
					continue;

				if( is_dir( $dir. '/'. $path ) === true ) {

					if( $depth < self::DEPTH )
						self::_walk( $dir, $path, $depth + 1, $lines );

					continue;
				}

				self::_note( $dir, $path, $lines );
			}
		}

		/**
		 *	One line of the stamp, for a file that is a file of the list
		 *
		 *	@param		string		$dir
		 *	@param		string		$path
		 *	@param		array			&$lines				(reference)
		 *
		 *	@return 	void
		 */
		private static function _note( string $dir, string $path, array &$lines ): void {

			$file = $dir. '/'. $path;

			if( is_file( $file ) === false || is_link( $file ) === true || \Nino\Packages::shape( \Nino\Packages::THEME, $path ) === null )
				return;

			clearstatcache( true, $file );
			$lines[] = $path. "\0". (int) filesize( $file ). "\0". (int) filemtime( $file );
		}
	}
}

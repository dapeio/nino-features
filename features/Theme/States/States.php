<?php
declare(strict_types=1);
/**
 *	Nino									A compact filesystembased php framework
 *	Modules\Theme\States	see _nino/Nino/Modules/Modules.php for the
 *												package-level docblock
 *
 *	@package							Dape/Nino
 *	@author								David Perchermeier <mail@dape.io>
 *	@link									https://github.com/dapeio/nino
 */
namespace Nino\Modules\Theme {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Modules\Theme			The states: what the website was before a hard change - the working theme and the values of Design - kept in a folder each
	 *
	 *										private/data/theme/states/<time>-<n>/ holds theme/ (the files of the working theme that the list of \Nino\Packages knows, in the forms of the list), design.json
	 *										(what \Nino\Modules\Design::values() answered), state.json (when, by what, which theme, which account) and, where the project owns the standard frame of a side at that
	 *										moment, frames/frame-<side>.tpl (the template of the project, byte for byte: a file that is there, no link, within \Nino\Modules\Template::MAX_BYTES (what the kernel draws), and none of the files the build of the
	 *										frames wrote - a state does not hold what a build writes anew) and, where the build of the frames owns files or a form with a word rests, built.json: the texts of every frame the build wrote (the standard
	 *										frames and the forms of the words) and of the forms with a word that rest on a feature that is off, as the text files of the project had them, so that putting the state back lays them over what the build writes from the form (a build
	 *										that sets another form sets the texts of that form; the state is the way back to the texts a person made). A project that has no theme has a state with design.json
	 *										alone. A working theme whose change did not end (Store::unfinished()) is saved as far as it is there, and the state says so: restoring it sets the mark.
	 *
	 *										A state is written beside its place, as a folder with a name that ends in .tmp, and renamed. Writing, pruning and removing are done under the lock of the working
	 *										theme (Store::under()), which the caller holds: a state is never half there for a reader that holds the lock, and two writers never take the same name. The ten
	 *										youngest states stay; the write of an eleventh is followed by prune(), which removes the oldest, and only it - after a change that succeeded: a hard change that failed leaves
	 *										its state and the older ones, so more than ten may stand until the next change that succeeds.
	 *
	 *										<time> is the time of the write as 14 digits in UTC, and never earlier than the youngest state there is, so that the order of the names is the order of the states
	 *										whatever the clock does; <n> counts the states of one <time>.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class States {

		// How many states stay
		public const int KEEP = 10;

		// The name of a state: the time in UTC as 14 digits, a hyphen and a number
		public const string ID = '/^(\d{14})-([1-9]\d{0,3})$/D';

		// The files of a state, and the folder of the theme in it
		public const string THEME = 'theme';
		public const string DESIGN = 'design.json';
		public const string STATE = 'state.json';

		// The folder of the standard frames that the project owned when the state was saved
		public const string FRAMES = 'frames';

		/** The texts of the standard frames a state holds: side => locale => key => text, the keys of /template/frame-<side>/ as the text files had them */
		public const string FRAME_TEXTS = 'frames.json';

		/** The texts of the frames the build wrote and of the forms that rest that a state holds: category (the name of the template without .tpl) => locale => key => text, the keys of /template/<category>/ as the text files had them */
		public const string BUILT_TEXTS = 'built.json';

		/** The most bytes of the file of the texts of the frames a state is read with */
		private const int MAX_FRAME_TEXTS = 1048576;

		// The most bytes of a state.json that is read
		private const int MAX_JSON = 1048576;

		/**
		 *	The folder of the states, absolute
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	string
		 */
		public static function dir( array &$appData ): string {
			return \Nino\Filesystem::path( $appData, \Nino\Modules\Theme::STATES );
		}

		/**
		 *	The folder of one state, absolute
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id
		 *
		 *	@return 	string										'' where the id is no name of a state
		 */
		public static function path( array &$appData, string $id ): string {
			// A folder of the states that is a link is none: what stands behind it is not the project's data of this feature, and no state is read, kept or deleted through it
			return preg_match( self::ID, $id ) === 1 && is_link( self::dir( $appData ) ) === false ? self::dir( $appData ). '/'. $id : '';
		}

		/**
		 *	The names of the states there are, the youngest first. A folder that is no state by its name - a stage that was left, a note - is not one
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											[ id, ... ]
		 */
		public static function ids( array &$appData ): array {

			$dir = self::dir( $appData );
			$ids = [];

			foreach( is_dir( $dir ) === true && is_link( $dir ) === false ? (array) scandir( $dir ) : [] as $name )
				if( is_string( $name ) === true && preg_match( self::ID, $name ) === 1 && is_dir( $dir. '/'. $name ) === true && is_link( $dir. '/'. $name ) === false )
					$ids[] = $name;

			usort( $ids, static fn( string $a, string $b ): int => self::_order( $b ) <=> self::_order( $a ) );

			return $ids;
		}

		/**
		 *	The states with what their state.json says, the youngest first. A folder whose state.json is no map of the form is left out of the list and stays on the disk
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											[ [ 'id', 'time', 'occasion', 'detail', 'theme' => null or [ 'key', 'name', 'version' ], 'account', 'unfinished', 'whole' => whether theme/ holds a theme.json ], ... ]
		 */
		public static function all( array &$appData ): array {

			$list = [];

			foreach( self::ids( $appData ) as $id )
				if( ( $state = self::get( $appData, $id ) ) !== null )
					$list[] = $state;

			return $list;
		}

		/**
		 *	One state
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id
		 *
		 *	@return 	array|null								As all() lists it, with 'dir' - the folder of the state; null where there is no such state or its state.json is not of the form
		 */
		public static function get( array &$appData, string $id ): ?array {

			$dir = self::path( $appData, $id );
			$file = $dir. '/'. self::STATE;

			if( $dir === '' || is_dir( $dir ) === false || is_link( $dir ) === true || is_file( $file ) === false || is_link( $file ) === true || (int) filesize( $file ) > self::MAX_JSON )
				return null;

			$bytes = @file_get_contents( $file );
			$json = $bytes === false ? null : json_decode( $bytes, true );

			if( is_array( $json ) === false || is_int( $json['time'] ?? null ) === false || is_string( $json['occasion'] ?? null ) === false || is_string( $json['detail'] ?? null ) === false
				|| is_string( $json['account'] ?? null ) === false || is_bool( $json['unfinished'] ?? null ) === false )
				return null;

			$theme = $json['theme'] ?? null;

			if( $theme !== null && ( is_array( $theme ) === false || is_string( $theme['key'] ?? null ) === false || is_string( $theme['version'] ?? null ) === false
				|| ( is_string( $theme['name'] ?? null ) === false && is_array( $theme['name'] ?? null ) === false ) ) )
				return null;

			return [
				'id'					=> $id,
				'dir'					=> $dir,
				'time'				=> $json['time'],
				'occasion'		=> $json['occasion'],
				'detail'			=> $json['detail'],
				'theme'				=> $theme === null ? null : [ 'key' => $theme['key'], 'name' => $theme['name'], 'version' => $theme['version'] ],
				'account'			=> $json['account'],
				'unfinished'	=> $json['unfinished'],
				'whole'				=> is_link( $dir. '/'. self::THEME ) === false && is_file( $dir. '/'. self::THEME. '/theme.json' ) === true,
			];
		}

		/**
		 *	The values of Design in a state, as Design::restore() takes them
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id
		 *
		 *	@return 	array|null								key => value; null where the state has no design.json or it holds no map
		 */
		public static function design( array &$appData, string $id ): ?array {

			$dir = self::path( $appData, $id );
			$file = $dir. '/'. self::DESIGN;

			if( $dir === '' || is_file( $file ) === false || is_link( $file ) === true || (int) filesize( $file ) > self::MAX_JSON )
				return null;

			$values = json_decode( (string) @file_get_contents( $file ), true );

			return is_array( $values ) === true && ( $values === [] || array_is_list( $values ) === false ) ? $values : null;
		}

		/**
		 *	The standard frames of the sides that a state holds: the templates of the project at the moment it was saved. A state saved before they were held has none
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id
		 *
		 *	@return 	array											side => the bytes of frame-<side>.tpl; [] where the state holds none
		 */
		public static function frames( array &$appData, string $id ): array {

			$state = self::path( $appData, $id );
			$dir = $state. '/'. self::FRAMES;
			$held = [];

			if( $state === '' || is_dir( $dir ) === false || is_link( $dir ) === true )
				return [];

			foreach( \Nino\Modules\Theme::SIDES as $side ) {

				$file = $dir. '/frame-'. $side. '.tpl';

				if( is_file( $file ) === true && is_link( $file ) === false && (int) filesize( $file ) <= \Nino\Modules\Template::MAX_BYTES && ( $bytes = @file_get_contents( $file ) ) !== false )
					$held[$side] = $bytes;
			}

			return $held;
		}

		/**
		 *	The texts of the standard frames that a state holds, as the text files of the project had them when it was saved: only the sides it holds a template of, only keys of
		 *	/template/frame-<side>/, only strings. A state saved before they were held has none
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id
		 *
		 *	@return 	array											side => locale => key => text; [] where the state holds none
		 */
		public static function frameTexts( array &$appData, string $id ): array {

			$state = self::path( $appData, $id );
			$file = $state. '/'. self::FRAME_TEXTS;
			$sides = array_keys( self::frames( $appData, $id ) );

			if( $state === '' || $sides === [] || is_file( $file ) === false || is_link( $file ) === true || (int) filesize( $file ) > self::MAX_FRAME_TEXTS )
				return [];

			$read = json_decode( (string) @file_get_contents( $file ), true );
			$texts = [];

			foreach( $sides as $side )
				foreach( is_array( $read[$side] ?? null ) === true ? $read[$side] : [] as $locale => $words )
					if( is_string( $locale ) === true && preg_match( '/^[a-z]{2}_[A-Z]{2}$/D', $locale ) === 1 && is_array( $words ) === true )
						foreach( $words as $key => $text )
							if( is_string( $key ) === true && str_starts_with( $key, '[[/template/frame-'. $side. '/' ) === true && str_ends_with( $key, ']]' ) === true && is_string( $text ) === true )
								$texts[$side][$locale][$key] = $text;

			return $texts;
		}

		/**
		 *	The texts of the frames the build wrote that a state holds, as the text files of the project had them when it was saved: only the templates the build writes or a form with a word that rests would (Frames::isFrame()), only
		 *	keys of /template/<category>/ of that template, only strings, only languages by their form. A state saved before they were held, a file that is no map, a link and a file over the
		 *	limit of frameTexts() hold none: the state is put back with the texts the build writes, and nothing is refused
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id
		 *
		 *	@return 	array											category => locale => key => text; [] where the state holds none
		 */
		public static function builtTexts( array &$appData, string $id ): array {

			$state = self::path( $appData, $id );
			$file = $state. '/'. self::BUILT_TEXTS;

			if( $state === '' || is_file( $file ) === false || is_link( $file ) === true || (int) filesize( $file ) > self::MAX_FRAME_TEXTS )
				return [];

			$read = json_decode( (string) @file_get_contents( $file ), true );
			$texts = [];

			foreach( is_array( $read ) === true ? $read : [] as $category => $perLocale )
				if( is_string( $category ) === true && Frames::isFrame( $category. '.tpl' ) === true && is_array( $perLocale ) === true )
					foreach( $perLocale as $locale => $words )
						if( is_string( $locale ) === true && preg_match( '/^[a-z]{2}_[A-Z]{2}$/D', $locale ) === 1 && is_array( $words ) === true )
							foreach( $words as $key => $text )
								if( is_string( $key ) === true && str_starts_with( $key, '[[/template/'. $category. '/' ) === true && str_ends_with( $key, ']]' ) === true && is_string( $text ) === true )
									$texts[$category][$locale][$key] = $text;

			return $texts;
		}

		/**
		 *	Write a state of the project as it is at that moment: the working theme as the list reads it, the standard frames the project owns with their texts, the texts of the frames the build wrote and of the forms that rest, the values of Design and the state.json. The caller holds the lock of the working
		 *	theme (Store::under()). Nothing is removed: prune() does that, after the change the state is for
		 *
		 *	A folder is made first beside its place and renamed into it, so that a state is there whole or not at all. Where the states cannot be written - the folder is no
		 *	folder, a file is in its place, the disk is full - the answer says so and nothing of the state is left
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$occasion			What the state is for: activate, restore, convert, ...
		 *	@param		string		$detail				What belongs to it: the key of the theme taken, the name of the state restored; '' for none
		 *
		 *	@return 	array											'problem' => null, or [ 'code' => 'state', 'path' => the file or folder that could not be written, 'params' => [] ]; 'id' => the name of the state, '' where there is none
		 */
		public static function save( array &$appData, string $occasion, string $detail = '' ): array {

			$refused = static fn( string $path ): array => [ 'problem' => [ 'code' => 'state', 'path' => $path, 'params' => [] ], 'id' => '' ];
			$dir = self::dir( $appData );

			// A link in the place of the folder is written through to nowhere that is the project's own
			if( is_link( $dir ) === true || ( is_dir( $dir ) === false && @mkdir( $dir, 0755, true ) === false && is_dir( $dir ) === false ) )
				return $refused( basename( $dir ) );

			$read = \Nino\Packages::read( \Nino\Packages::THEME, Store::dir( $appData ) );

			// A folder that is not there holds no theme; one that is there and cannot be read is no state to be made of it. One exception, on purpose: a change that did not end has
			// left a folder of more files or bytes than a theme may have, and only a whole change (an activation, a restore) goes on over it - that is how it is ended. It has to
			// save a state first like every hard change, so the folder is not kept (it is no theme, and a part of it is no more than the mix it is) and the state holds the values of Design alone
			if( $read['problem'] !== null && is_dir( Store::dir( $appData ) ) === true ) {

				if( Store::unfinished( $appData ) === false || in_array( $read['problem']['code'] ?? '', [ 'files-many', 'bytes-many' ], true ) === false )
					return $refused( 'theme' );

				$read['files'] = [];
			}

			$files = $read['files'];
			$theme = null;
			$says = isset( $files['theme.json'] ) === true ? json_decode( $files['theme.json'], true ) : null;

			if( is_array( $says ) === true && is_string( $says['key'] ?? null ) === true )
				$theme = [ 'key' => $says['key'], 'name' => is_string( $says['name'] ?? null ) === true || is_array( $says['name'] ?? null ) === true ? $says['name'] : $says['key'], 'version' => is_string( $says['version'] ?? null ) === true ? $says['version'] : '' ];

			$user = \Nino\Auth::getCurrentUser( $appData );
			$state = [
				'time'				=> time(),
				'occasion'		=> $occasion,
				'detail'			=> $detail,
				'theme'				=> $theme,
				'account'			=> $user !== false && is_string( $user['mail'] ?? null ) === true ? $user['mail'] : '',
				'unfinished'	=> Store::unfinished( $appData ),
			];

			self::_sweep( $dir );

			$id = self::_next( $dir, self::ids( $appData ) );
			$stage = $dir. '/'. $id. '.'. bin2hex( random_bytes( 6 ) ). '.tmp';
			$form = static fn( mixed $data ): string => (string) json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n";
			$problem = null;

			if( @mkdir( $stage, 0755 ) === false )
				return $refused( $id );

			if( $files !== [] && ( $made = Package::write( $stage. '/'. self::THEME, $files ) ) !== null )
				$problem = self::THEME. '/'. $made['path'];

			$held = self::_held( $appData );

			if( $problem === null && $held !== [] && ( $made = Package::write( $stage. '/'. self::FRAMES, array_combine( array_map( static fn( string $side ): string => 'frame-'. $side. '.tpl', array_keys( $held ) ), $held ) ) ) !== null )
				$problem = self::FRAMES. '/'. $made['path'];

			if( $problem === null && $held !== [] && @file_put_contents( $stage. '/'. self::FRAME_TEXTS, $form( self::_heldTexts( $appData, array_keys( $held ) ) ) ) === false )
				$problem = self::FRAME_TEXTS;

			// Only where the build owns files: a project that has none holds nothing of the kind, and its state is the folder it always was
			$built = array_map( static fn( string $name ): string => substr( $name, 0, -4 ), Frames::map( $appData )['files'] );

			// The forms with a word that rest on a feature that is off have no file: their texts are held in the map and go in with the ones of the build
			$rests = self::_restingTexts( $appData );
			$texts = array_replace( $built !== [] ? self::_categoryTexts( $appData, $built ) : [], $rests );

			if( $problem === null && ( $built !== [] || $rests !== [] ) && @file_put_contents( $stage. '/'. self::BUILT_TEXTS, $form( $texts ) ) === false )
				$problem = self::BUILT_TEXTS;

			if( $problem === null && @file_put_contents( $stage. '/'. self::DESIGN, $form( \Nino\Modules\Design::stored( \Nino\Modules\Design::values( $appData ) ) ) ) === false )
				$problem = self::DESIGN;

			if( $problem === null && @file_put_contents( $stage. '/'. self::STATE, $form( $state ) ) === false )
				$problem = self::STATE;

			if( $problem === null && @rename( $stage, $dir. '/'. $id ) === false )
				$problem = $id;

			if( $problem !== null ) {

				\Nino\Filesystem::removeDir( $stage );

				return $refused( $problem );
			}

			return [ 'problem' => null, 'id' => $id ];
		}

		/**
		 *	Remove the oldest states there are more than KEEP of, and only them
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											The names of the states removed
		 */
		public static function prune( array &$appData ): array {

			$gone = [];

			foreach( array_slice( self::ids( $appData ), self::KEEP ) as $id ) {

				\Nino\Filesystem::removeDir( self::dir( $appData ). '/'. $id );
				$gone[] = $id;
			}

			return $gone;
		}

		/**
		 *	Remove one state
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id
		 *
		 *	@return 	bool											Whether the state is gone; true for one that was not there
		 */
		public static function remove( array &$appData, string $id ): bool {

			$dir = self::path( $appData, $id );

			if( $dir === '' )
				return false;

			\Nino\Filesystem::removeDir( $dir );

			return @lstat( $dir ) === false;
		}

		/**
		 *	The standard frames of the sides that the project owns at this moment: the file is there, is no link, is within the size of a template of a block and is none that the build of the frames wrote
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											side => bytes
		 */
		private static function _held( array &$appData ): array {

			$owned = Frames::map( $appData )['files'];
			$held = [];

			foreach( \Nino\Modules\Theme::SIDES as $side ) {

				$file = \Nino\Filesystem::path( $appData, '/templates/frame-'. $side. '.tpl' );

				if( is_file( $file ) === true && is_link( $file ) === false && in_array( 'frame-'. $side. '.tpl', $owned, true ) === false && (int) filesize( $file ) <= \Nino\Modules\Template::MAX_BYTES && ( $bytes = @file_get_contents( $file ) ) !== false )
					$held[$side] = $bytes;
			}

			return $held;
		}

		/**
		 *	The texts of the standard frames of the sides the project owns at this moment, from the text file of each language of the project
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$sides				The sides held
		 *
		 *	@return 	array											side => locale => key => text
		 */
		private static function _heldTexts( array &$appData, array $sides ): array {

			$all = self::_categoryTexts( $appData, array_map( static fn( string $side ): string => 'frame-'. $side, $sides ) );
			$texts = [];

			foreach( $sides as $side )
				$texts[$side] = $all['frame-'. $side] ?? [];

			return $texts;
		}

		/**
		 *	The texts of the forms with a word that rest on a feature that is off (Frames::map() 'resting'), as the text files of the project would have them: the texts of the hold with the keys of the
		 *	category that stand in the text files on top - those a person wrote while the form rested, as Frames::_recall() takes them. Only a form whose fingerprint is the one of the form the working
		 *	theme has (print is current): where the theme changed the form while it rested, the texts of the hold are older than the ones of the theme and are not taken. Strings only
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											category => locale => key => text; [] where no form rests
		 */
		private static function _restingTexts( array &$appData ): array {

			$texts = [];

			foreach( Frames::map( $appData )['resting'] as $side => $words )
				foreach( $words as $word => $rest ) {

					if( $rest['print'] === '' || $rest['print'] !== $rest['current'] )
						continue;

					$category = 'frame-'. $side. '-'. $word;

					foreach( $rest['texts'] as $locale => $says )
						foreach( $says as $key => $text )
							if( is_string( $text ) === true )
								$texts[$category][$locale]['[['. $key. ']]'] = $text;

					foreach( self::_categoryTexts( $appData, [ $category ] )[$category] ?? [] as $locale => $says )
						foreach( $says as $key => $text )
							$texts[$category][$locale][$key] = $text;
				}

			return $texts;
		}

		/**
		 *	The texts of templates, from the text file of each language of the project: the keys of /template/<category>/ for each category asked for, strings only
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$categories		The names of the templates without .tpl
		 *
		 *	@return 	array											category => locale => key => text; a category without a text is not there
		 */
		private static function _categoryTexts( array &$appData, array $categories ): array {

			$texts = [];

			foreach( array_unique( array_merge( \Nino\Locales::getAvailableLocales( $appData ), \Nino\Locales::getTextLocales( $appData ) ) ) as $locale )
				foreach( (array) \Nino\Filesystem::getFileContent( $appData, '/text/'. $locale. '.php', [] ) as $key => $text )
					foreach( $categories as $category )
						if( is_string( $text ) === true && str_starts_with( (string) $key, '[[/template/'. $category. '/' ) === true )
							$texts[$category][(string) $locale][(string) $key] = $text;

			return $texts;
		}

		/**
		 *	The place of a state in the order of the states: its time and its number
		 *
		 *	@param		string		$id
		 *
		 *	@return 	array											[ time, n ]
		 */
		private static function _order( string $id ): array {

			preg_match( self::ID, $id, $parts );

			return [ (int) ( $parts[1] ?? 0 ), (int) ( $parts[2] ?? 0 ) ];
		}

		/**
		 *	The name the next state takes: the time of the moment, or the time of the youngest state where that is later, and the number after the highest of the states of that time
		 *
		 *	@param		string		$dir					The folder of the states
		 *	@param		array			$ids					The names there are, the youngest first
		 *
		 *	@return 	string
		 */
		private static function _next( string $dir, array $ids ): string {

			$time = (int) gmdate( 'YmdHis' );
			$n = 1;

			if( $ids !== [] ) {

				[ $last, $number ] = self::_order( $ids[0] );

				if( $last >= $time ) {
					$time = $last;
					$n = $number + 1;
				}
			}

			// A name that is taken - a folder that is no state, with a name of one - is passed
			while( file_exists( $dir. '/'. $time. '-'. $n ) === true || is_link( $dir. '/'. $time. '-'. $n ) === true )
				$n++;

			return $time. '-'. $n;
		}

		/**
		 *	Remove the stages of a write that was killed: the writers are held apart by the lock the caller has, so none of them is in use
		 *
		 *	@param		string		$dir					The folder of the states
		 *
		 *	@return 	void
		 */
		private static function _sweep( string $dir ): void {

			foreach( (array) scandir( $dir ) as $name )
				if( is_string( $name ) === true && str_ends_with( $name, '.tmp' ) === true && preg_match( '/^\d{14}-\d+\.[0-9a-f]{12}\.tmp$/D', $name ) === 1 )
					\Nino\Filesystem::removeDir( $dir. '/'. $name );
		}
	}
}

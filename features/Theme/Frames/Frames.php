<?php
declare(strict_types=1);
/**
 *	Nino									A compact filesystembased php framework
 *	Modules\Theme\Frames	see _nino/Nino/Modules/Modules.php for the
 *												package-level docblock
 *
 *	@package							Dape/Nino
 *	@author								David Perchermeier <mail@dape.io>
 *	@link									https://github.com/dapeio/nino
 */
namespace Nino\Modules\Theme {

	use Nino\Modules\Template;
	use Nino\Modules\Theme as Feature;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Modules\Theme			The header and the footer of the website, built from the blocks of the working theme
	 *
	 *										The kernel draws a frame by name: [frame /templates/frame-header] is the standard frame of the header, [frame /templates/frame-header-<word>] one of the others,
	 *										each a template of the project. theme.json says which block of the working theme is the header of the website and which the footer ("frames": { "header": <block>,
	 *										"footer": <block> }); the build writes the templates from the blocks, and nothing else writes them:
	 *
	 *											templates/frame-<side>.tpl				the standard form of the block named for the side
	 *											templates/frame-<side>-<word>.tpl	every form of every block of the working theme whose category is the side - the hidden forms too, since a page that
	 *																												names one keeps it - one file each, with the word the map gives it
	 *
	 *										The source of a form is the text of block.tpl or of variants/<name>.tpl as the kernel (\Nino\Blocks::get()) answers it, byte for byte. It carries no mark
	 *										(block="", variant=""): whoever answers the hook USES counts a mark in a frame as the use of that form, and a form that every file carries is used by every frame. What
	 *										a page uses is the word it names, and the answerers of the hook USES count the words. The words of a form are read from the project's texts, under
	 *										/template/<name of the file without .tpl>/<id of the call>/<name>: the build writes the texts of the form there, in every language the project has
	 *
	 *										Who owns a file. The build keeps the list of the templates it wrote (live/frames.php, "files") and writes or removes only those, and writes a file that is
	 *										not there. A template that is there and is not in the list belongs to the project and is never written, replaced or removed: a form whose word is taken by
	 *										one takes the next free word (<word>-2, <word>-3). The one exception is the standard frame of a side the theme names, which the build takes over
	 *										where Theme::adoptFrames() has made a backup of the project first (see there). A file the build wrote that no form of the theme asks for any more is removed
	 *										with its texts - "no more" includes the file of a side the theme does not name.
	 *
	 *										The words of a form. A word is <block> for the form of block.tpl and <block>-<variant> for a variant; it is at most Template::FRAME_LENGTH characters, is none
	 *										of none and default, and is taken by no template the project owns. Where it is not, it is cut and a number is added (the hyphen and the number are within the
	 *										limit). A form keeps its word from one build to the next while the word is free; a name that is longer than the limit, or a template of the project that
	 *										appeared, does not change the word of a form whose page may name it.
	 *
	 *										The texts. The texts of a form are written when the text of the form is not the one that was written last (the stamp in live/frames.php, "stamps"), or
	 *										when the template is written anew. The texts a person changes in the panel of the texts stay until the form is changed in the Theme lab: a build that
	 *										changes nothing in the form writes none (every write of the working theme is a build).
	 *
	 *										live/frames.php returns:
	 *
	 *											'header', 'footer'	[ 'standard' => [ 'block', 'variant' ('' for block.tpl), 'own' => whether the file frame-<side>.tpl is the build's ] or null for none - the side is not
	 *																					named, or the block it names is not there -, 'words' => word => [ 'block', 'variant', 'hidden' ] ]
	 *											'files'							the names of the files in templates/ that the build wrote and owns, sorted
	 *											'stamps'						name of a file without .tpl => the hash of the texts written for it, for the files that have texts
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Frames {

		// The languages a text falls back to where the block has none in a language of the project: the native language, then this one
		private const string FALLBACK = 'en_US';

		// The names of the templates this class writes
		private const string FILE = '#^frame-(header|footer)(?:-[a-z0-9]+(?:-[a-z0-9]+)*)?\.tpl$#D';

		/**
		 *	The map the last build wrote, in its whole shape. Nothing of it is there before a build: the sides are not named, no file is owned
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											As the docblock says, with 'built' => whether there is a file
		 */
		public static function map( array &$appData ): array {

			$file = \Nino\Filesystem::path( $appData, Feature::MAP );
			$read = [];

			if( is_file( $file ) === true ) {

				// A file that prints - the project's hand was in it - says its text to nobody
				ob_start();

				try {
					$read = ( static fn( string $path ): mixed => include $path )( $file );
				}
				catch( \Throwable ) {
					$read = [];
				}

				ob_end_clean();
			}

			$read = is_array( $read ) === true ? $read : [];
			$map = [ 'built' => is_file( $file ) === true && $read !== [], 'files' => [], 'stamps' => [] ];

			foreach( Feature::SIDES as $side ) {

				$words = [];

				foreach( (array) ( $read[$side]['words'] ?? [] ) as $word => $form )
					if( is_string( $word ) === true && is_array( $form ) === true && is_string( $form['block'] ?? null ) === true && is_string( $form['variant'] ?? null ) === true )
						$words[$word] = [ 'block' => $form['block'], 'variant' => $form['variant'], 'hidden' => ( $form['hidden'] ?? false ) === true ];

				$standard = $read[$side]['standard'] ?? null;
				$map[$side] = [
					'standard'	=> is_array( $standard ) === true && is_string( $standard['block'] ?? null ) === true && is_string( $standard['variant'] ?? null ) === true ? [ 'block' => $standard['block'], 'variant' => $standard['variant'], 'own' => ( $standard['own'] ?? false ) === true ] : null,
					'words'			=> $words,
				];
			}

			$map['files'] = array_values( array_filter( (array) ( $read['files'] ?? [] ), static fn( mixed $name ): bool => is_string( $name ) === true && preg_match( self::FILE, $name ) === 1 ) );

			foreach( (array) ( $read['stamps'] ?? [] ) as $category => $stamps )
				if( is_string( $category ) === true && is_array( $stamps ) === true )
					foreach( $stamps as $locale => $stamp )
						if( is_string( $locale ) === true && is_string( $stamp ) === true )
							$map['stamps'][$category][$locale] = $stamp;

			return $map;
		}

		/**
		 *	What the build writes for the frames of a theme: the templates, the texts and the map, worked out and nothing written. The caller holds the lock of the working theme
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$files				path => bytes, the files of the theme that is built (as Packages::read() has them: they passed the check)
		 *	@param		array			$adopt				The sides whose standard frame the build takes over although the project's own file is there (Theme::adoptFrames() made the backup)
		 *
		 *	@return 	array											'map' => the map to write; 'put' => name => bytes of the templates to write; 'gone' => the names of the templates the build wrote that go; 'texts' => [ 'set' => category => key => locale => text,
		 *																'drop' => the categories whose texts go ]; 'report' => [ 'missing' => side => the block it names that the theme has not, 'images' => the blocks that carry pictures and so are not built, 'foreign' => the sides
		 *																whose standard frame is the project's and stays ]
		 */
		public static function plan( array &$appData, array $files, array $adopt = [] ): array {

			$theme = (array) json_decode( (string) ( $files['theme.json'] ?? '' ), true );
			$named = is_array( $theme['frames'] ?? null ) === true ? $theme['frames'] : [];
			$last = self::map( $appData );
			// The word 'keep' among the sides: the takeover is the conversion's, which keeps the texts the project has under the keys of the form and writes the missing ones
			$keep = in_array( 'keep', $adopt, true );
			$owned = array_flip( $last['files'] );
			$dir = \Nino\Filesystem::path( $appData, '/templates' );
			$native = \Nino\Locales::getNativeLocale( $appData );
			$locales = array_values( array_unique( array_merge( \Nino\Locales::getAvailableLocales( $appData ), \Nino\Locales::getTextLocales( $appData ) ) ) );

			// The blocks of the working theme are what the register of the project lists under the origin theme: the register is read afresh, since this request may have read it before the change
			if( in_array( [ Feature::class, 'blocks' ], \Nino\Callbacks::registered( $appData, \Nino\Blocks::HOOK ), true ) === false )
				Feature::init( $appData );

			\Nino\Blocks::forget( $appData );
			$all = \Nino\Blocks::all( $appData );

			$plan = [ 'map' => [ 'header' => [ 'standard' => null, 'words' => [] ], 'footer' => [ 'standard' => null, 'words' => [] ], 'files' => [], 'stamps' => [] ], 'put' => [], 'gone' => [], 'texts' => [ 'set' => [], 'drop' => [], 'keep' => [] ],
				'report' => [ 'missing' => [], 'images' => [], 'foreign' => [] ] ];

			foreach( Feature::SIDES as $side ) {

				$block = is_string( $named[$side] ?? null ) === true ? $named[$side] : null;
				$standard = 'frame-'. $side. '.tpl';

				// The forms of every block of the theme whose category is the side, in the order of the list of the register: the block, then its forms in the order of block.json
				$forms = [];

				// Every form of every block of the category has its word template, whether the theme names the side or not: only the standard frame hangs on the name
				foreach( $all as $key => $entry )
						if( ( $entry['origin'] ?? '' ) === 'theme' && ( $entry['category'] ?? '' ) === $side ) {

							if( ( $entry['images'] ?? [] ) !== [] ) {
								$plan['report']['images'][] = (string) $key;
								continue;
							}

							foreach( self::_forms( $appData, (string) $key ) as $variant => $form )
								$forms[] = [ 'block' => (string) $key, 'variant' => (string) $variant ] + $form;
						}

				$have = array_values( array_filter( $forms, static fn( array $form ): bool => $form['block'] === $block ) );
				$chosen = null;

				if( $block !== null && isset( $all[$block] ) === true )
					foreach( $have as $form )
						if( $form['variant'] === (string) ( $all[$block]['standard'] ?? '' ) )
							$chosen = $form;

				$exists = is_file( $dir. '/'. $standard ) === true && is_link( $dir. '/'. $standard ) === false;
				$mine = isset( $owned[$standard] ) === true || in_array( $side, $adopt, true ) === true;

				if( $block !== null ) {

					if( $chosen === null )
						$plan['report']['missing'][$side] = $block;

					if( $exists === false || $mine === true ) {

						$plan['put'][$standard] = $chosen === null ? '' : $chosen['source'];
						$plan['map']['files'][] = $standard;
						$plan['map'][$side]['standard'] = $chosen === null ? null : [ 'block' => $chosen['block'], 'variant' => $chosen['variant'], 'own' => true ];

						// A side whose block is not there has an empty frame and no words of the frame
						if( $chosen === null )
							$plan['texts']['drop'][] = substr( $standard, 0, -4 );
						else
							self::_texts( $plan, substr( $standard, 0, -4 ), $chosen, $last, $locales, $native, $exists === false || isset( $owned[$standard] ) === false, $keep );
					}
					else {

						$plan['report']['foreign'][] = $side;
						$plan['map'][$side]['standard'] = $chosen === null ? null : [ 'block' => $chosen['block'], 'variant' => $chosen['variant'], 'own' => false ];
					}
				}

				if( $forms === [] )
					continue;

				// The words: a form keeps the one it had where it is free, the others get theirs in order
				$taken = array_fill_keys( Template::FRAME_RESERVED, true );

				foreach( glob( $dir. '/frame-'. $side. '-*.tpl' ) ?: [] as $file )
					if( isset( $owned[basename( $file )] ) === false )
						$taken[substr( basename( $file ), strlen( 'frame-'. $side. '-' ), -4 )] = true;

				$before = [];

				foreach( $last[$side]['words'] as $word => $form )
					$before[$form['block']. "\0". $form['variant']] = $word;

				$given = [];

				foreach( $forms as $at => $form )
					if( isset( $before[$form['block']. "\0". $form['variant']] ) === true && isset( $taken[$before[$form['block']. "\0". $form['variant']]] ) === false && preg_match( '#^[a-z0-9]+(?:-[a-z0-9]+)*$#D', $before[$form['block']. "\0". $form['variant']] ) === 1 ) {

						$given[$at] = $before[$form['block']. "\0". $form['variant']];
						$taken[$given[$at]] = true;
					}

				foreach( $forms as $at => $form ) {

					if( isset( $given[$at] ) === false ) {

						$given[$at] = self::_word( $form['variant'] === '' ? $form['block'] : $form['block']. '-'. $form['variant'], $taken );
						$taken[$given[$at]] = true;
					}

					$file = 'frame-'. $side. '-'. $given[$at]. '.tpl';
					$plan['put'][$file] = $form['source'];
					$plan['map']['files'][] = $file;
					$plan['map'][$side]['words'][$given[$at]] = [ 'block' => $form['block'], 'variant' => $form['variant'], 'hidden' => $form['hidden'] ];
					self::_texts( $plan, substr( $file, 0, -4 ), $form, $last, $locales, $native, isset( $owned[$file] ) === false || is_file( $dir. '/'. $file ) === false, $keep );
				}
			}

			sort( $plan['map']['files'], SORT_STRING );
			$plan['map']['files'] = array_values( array_unique( $plan['map']['files'] ) );
			$plan['report']['images'] = array_values( array_unique( $plan['report']['images'] ) );

			// What the build wrote and asks for no more goes, with its texts
			foreach( $last['files'] as $name )
				if( in_array( $name, $plan['map']['files'], true ) === false ) {

					$plan['gone'][] = $name;
					$plan['texts']['drop'][] = substr( $name, 0, -4 );
				}

			return $plan;
		}

		/**
		 *	The forms of a block that a frame can be made of: block.tpl (the key '') and each variant that needs no feature that is off
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The key of the block
		 *
		 *	@return 	array											variant => [ 'source', 'slots', 'texts', 'id', 'hidden' ]
		 */
		private static function _forms( array &$appData, string $key ): array {

			$block = \Nino\Blocks::get( $appData, $key );
			$forms = [];

			if( $block === null )
				return [];

			if( ( $block['missing'] ?? [] ) === [] && is_string( $block['source'] ?? null ) === true )
				$forms[''] = [ 'source' => $block['source'], 'slots' => (array) $block['slots'], 'texts' => (array) $block['texts'], 'id' => (string) $block['id'], 'hidden' => ( $block['hidden'] ?? false ) === true ];

			foreach( (array) ( $block['variants'] ?? [] ) as $name => $variant ) {

				if( is_array( $variant ) === false || is_string( $variant['source'] ?? null ) === false || ( $variant['missing'] ?? [] ) !== [] )
					continue;

				$root = null;

				foreach( (array) ( $variant['tree'] ?? [] ) as $node )
					if( $root === null && is_array( $node ) === true && isset( $node['n'] ) === true )
						$root = $node;

				$forms[(string) $name] = [ 'source' => $variant['source'], 'slots' => (array) $variant['slots'], 'texts' => (array) ( $variant['texts'] ?? [] ), 'id' => (string) ( $root['a']['id'] ?? '' ), 'hidden' => ( $variant['hidden'] ?? false ) === true ];
			}

			return $forms;
		}

		/**
		 *	The word of a form: the name it is given, cut to the limit, and the next number where it is taken
		 *
		 *	@param		string		$name					<block> or <block>-<variant>
		 *	@param		array			$taken				word => true, the words that are no more free
		 *
		 *	@return 	string
		 */
		private static function _word( string $name, array $taken ): string {

			$word = rtrim( substr( $name, 0, Template::FRAME_LENGTH ), '-' );

			for( $number = 2; isset( $taken[$word] ) === true; $number++ )
				$word = rtrim( substr( $name, 0, Template::FRAME_LENGTH - strlen( '-'. $number ) ), '-' ). '-'. $number;

			return $word;
		}

		/**
		 *	The texts of a form, for the plan: set where the text of the form is not the one that was written last, or where the template is written anew; the stamp is kept in both cases
		 *
		 *	@param		array			&$plan				(reference) The plan
		 *	@param		string		$category			The name of the template without .tpl: the category of its keys
		 *	@param		array			$form					As _forms() gives it
		 *	@param		array			$last					The map the last build wrote
		 *	@param		array			$locales			The languages to write
		 *	@param		string		$native
		 *	@param		bool			$fresh				Whether the template is written anew
		 *	@param		bool			$keep					Whether the texts the project has under the keys of the form stay, and only the missing ones are written
		 *
		 *	@return 	void
		 */
		private static function _texts( array &$plan, string $category, array $form, array $last, array $locales, string $native, bool $fresh, bool $keep = false ): void {

			$set = [];

			foreach( $form['slots'] as $slot ) {

				if( ( $slot['kind'] ?? '' ) === 'image' || is_string( $slot['source'] ?? null ) === false )
					continue;

				$key = '/template/'. $category. '/'. ( (string) $slot['scope'] === '' ? $form['id'] : $form['id']. '-'. $slot['scope'] ). '/'. substr( $slot['source'], 1 );

				foreach( $locales as $locale ) {

					$text = '';

					foreach( [ $locale, $native, self::FALLBACK ] as $from )
						if( is_string( $form['texts'][$from][$slot['name']] ?? null ) === true ) {
							$text = $form['texts'][$from][$slot['name']];
							break;
						}

					$set[$key][$locale] = $text;
				}
			}

			ksort( $set );

			// One stamp for each language: the text of the form in that language. A language is written where its text is not the one written last or where it is new to the template;
			// the texts of the others - a person may have changed them in the panel of the texts - are left as they are
			$write = [];

			foreach( $locales as $locale ) {

				$says = [];

				foreach( $set as $key => $texts )
					$says[$key] = $texts[$locale] ?? '';

				$stamp = hash( 'sha256', (string) json_encode( $says ) );
				$plan['map']['stamps'][$category][$locale] = $stamp;

				// A template that is kept - the takeover of the conversion - holds the texts the project has, and the stamp says the form's text was seen: a later change of the form writes
				if( $fresh === true || ( $last['stamps'][$category][$locale] ?? '' ) !== $stamp )
					$write[$locale] = $says;
			}

			if( $write !== [] ) {

				$plan['texts']['set'][$category] = $write;

				if( $keep === true )
					$plan['texts']['keep'][$category] = true;
			}
		}

		/**
		 *	Write the texts of a plan into the files of the texts of the project: of each category in 'set' the keys below it are replaced by the ones of the form, and the keys
		 *	of the categories in 'drop' are removed. The texts of a template the build does not own are never named
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$plan					As plan() answers it
		 *
		 *	@return 	string|null								null where all was written, else the path of the file of texts that could not be
		 */
		public static function write( array &$appData, array $plan ): ?string {

			if( $plan['texts']['set'] === [] && $plan['texts']['drop'] === [] )
				return null;

			$locales = array_values( array_unique( array_merge( \Nino\Locales::getAvailableLocales( $appData ), \Nino\Locales::getTextLocales( $appData ) ) ) );

			foreach( $locales as $locale ) {

				$path = '/text/'. $locale. '.php';
				$prefixes = [];

				foreach( array_merge( array_keys( $plan['texts']['set'] ), $plan['texts']['drop'] ) as $category )
					$prefixes[$category] = '[[/template/'. $category. '/';

				$done = \Nino\Filesystem::mutate( $appData, $path, static function( mixed $content ) use ( $plan, $locale, $prefixes ): array {

					$content = is_array( $content ) === true ? $content : [];

					// The keys of a category go where its texts are written for this language (unless they are kept) and where the template goes
					foreach( array_keys( $content ) as $key )
						foreach( $prefixes as $category => $prefix )
							if( str_starts_with( (string) $key, $prefix ) === true && ( in_array( $category, $plan['texts']['drop'], true ) === true || ( isset( $plan['texts']['set'][$category][$locale] ) === true && isset( $plan['texts']['keep'][$category] ) === false ) ) ) {
								unset( $content[$key] );
								break;
							}

					foreach( $plan['texts']['set'] as $category => $perLocale )
						foreach( $perLocale[$locale] ?? [] as $key => $says )
							if( isset( $plan['texts']['keep'][$category] ) === false || array_key_exists( '[['. $key. ']]', $content ) === false )
								$content['[['. $key. ']]'] = $says;

					return $content;
				} );

				if( $done === false )
					return ltrim( $path, '/' );
			}

			return null;
		}

		/**
		 *	Whether a name is one of the templates this class writes: a standard frame or a frame with a word
		 *
		 *	@param		string		$name					The file name
		 *
		 *	@return 	bool
		 */
		public static function isFrame( string $name ): bool {
			return preg_match( self::FILE, $name ) === 1;
		}

		/**
		 *	The sides whose standard frame a theme would replace: the theme names a block it has for the side, and the project has a file frame-<side>.tpl that the build did not write
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$files				path => bytes, the files of the theme
		 *
		 *	@return 	array											The sides, in the order header, footer
		 */
		public static function foreign( array &$appData, array $files ): array {

			$theme = (array) json_decode( (string) ( $files['theme.json'] ?? '' ), true );
			$named = is_array( $theme['frames'] ?? null ) === true ? $theme['frames'] : [];
			$owned = self::map( $appData )['files'];
			$sides = [];

			foreach( Feature::SIDES as $side ) {

				$block = $named[$side] ?? null;

				if( is_string( $block ) === false || isset( $files['blocks/'. $block. '/block.tpl'] ) === false )
					continue;

				$json = (array) json_decode( (string) ( $files['blocks/'. $block. '/block.json'] ?? '' ), true );

				if( ( $json['category'] ?? '' ) !== $side )
					continue;

				$file = \Nino\Filesystem::path( $appData, '/templates/frame-'. $side. '.tpl' );

				if( ( is_file( $file ) === true || is_link( $file ) === true ) && in_array( 'frame-'. $side. '.tpl', $owned, true ) === false )
					$sides[] = $side;
			}

			return $sides;
		}

		/**
		 *	Make the standard frames of the sides the build's: they are in the list of the files it owns, so that the next build writes them. Under the lock of the working theme
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$sides				The sides
		 *
		 *	@return 	bool											Whether the map was written
		 */
		public static function adopt( array &$appData, array $sides ): bool {

			$map = self::map( $appData );
			$files = $map['files'];

			foreach( $sides as $side )
				if( in_array( 'frame-'. $side. '.tpl', $files, true ) === false )
					$files[] = 'frame-'. $side. '.tpl';

			sort( $files, SORT_STRING );
			$map['files'] = $files;

			return self::_store( $appData, $map );
		}

		/**
		 *	Let the standard frames of sides stand as the project's: they are no more in the list of the files the build owns, so that the next build does not remove them, and the texts under
		 *	/template/frame-<side>/ stay, since the build drops the texts of the files it removes only. The file is not touched: it is the last frame the build wrote, and the website keeps
		 *	showing it. Under the lock of the working theme, before the build the caller makes (Theme::restore() for a state that holds no frame and whose theme names none of the side). A later takeover
		 *	(Theme::adoptFrames()) finds the file foreign and makes its backup as it does for any file of the project
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$sides				The sides
		 *
		 *	@return 	array|null								The sides that were the build's and are released, in the order header, footer; null where the map could not be written
		 */
		public static function release( array &$appData, array $sides ): ?array {

			$map = self::map( $appData );
			$released = [];

			foreach( Feature::SIDES as $side )
				if( in_array( $side, $sides, true ) === true && in_array( 'frame-'. $side. '.tpl', $map['files'], true ) === true && is_file( \Nino\Filesystem::path( $appData, '/templates/frame-'. $side. '.tpl' ) ) === true
					&& is_link( \Nino\Filesystem::path( $appData, '/templates/frame-'. $side. '.tpl' ) ) === false ) {

					$map['files'] = array_values( array_diff( $map['files'], [ 'frame-'. $side. '.tpl' ] ) );
					$released[] = $side;

					if( $map[$side]['standard'] !== null )
						$map[$side]['standard']['own'] = false;
				}

			if( $released === [] )
				return [];

			return self::_store( $appData, $map ) === true ? $released : null;
		}

		/**
		 *	Give the standard frames of sides back to the project: the templates a state held (States::frames()) are written byte for byte, and the sides are no more the build's - the
		 *	list of its files does not name them, so no build writes or removes them. The texts of a side that is laid are those the state held (States::frameTexts()): its keys of
		 *	/template/frame-<side>/ in each language the state has texts of are those of the state; a state without texts leaves them as they are. Under the lock of the working theme, after
		 *	the build of the change that put the state back, which may have removed a file of a side the theme of the state does not name, or written one from a block
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$held					side => bytes
		 *	@param		array			$texts				side => locale => key => text, as States::frameTexts() answers it
		 *
		 *	@return 	bool											Whether the templates and the map are written; a side whose place is a link is left as it is and is no failure of the others
		 */
		public static function lay( array &$appData, array $held, array $texts = [] ): bool {

			$map = self::map( $appData );
			$files = $map['files'];
			$laid = false;

			\Nino\Filesystem::forceDir( $appData, '/templates' );

			foreach( Feature::SIDES as $side ) {

				$name = 'frame-'. $side. '.tpl';
				$path = \Nino\Filesystem::path( $appData, '/templates/'. $name );

				if( is_string( $held[$side] ?? null ) === false || is_link( $path ) === true )
					continue;

				$temp = $path. '.'. bin2hex( random_bytes( 6 ) ). '.tmp';

				if( @file_put_contents( $temp, $held[$side] ) !== strlen( $held[$side] ) || @rename( $temp, $path ) === false ) {
					@unlink( $temp );
					return false;
				}

				$laid = true;
				$files = array_values( array_diff( $files, [ $name ] ) );

				if( $map[$side]['standard'] !== null )
					$map[$side]['standard']['own'] = false;
			}

			if( $laid === false )
				return true;

			$map['files'] = $files;
			$back = [];

			foreach( $texts as $side => $perLocale )
				if( is_string( $held[$side] ?? null ) === true && is_link( \Nino\Filesystem::path( $appData, '/templates/frame-'. $side. '.tpl' ) ) === false )
					foreach( $perLocale as $locale => $words )
						$back[$locale][$side] = $words;

			foreach( $back as $locale => $sides ) {

				$done = \Nino\Filesystem::mutate( $appData, '/text/'. $locale. '.php', static function( mixed $content ) use ( $sides ): array {

					$content = is_array( $content ) === true ? $content : [];

					foreach( $sides as $side => $words ) {

						foreach( array_keys( $content ) as $key )
							if( str_starts_with( (string) $key, '[[/template/frame-'. $side. '/' ) === true )
								unset( $content[$key] );

						$content = $words + $content;
					}

					return $content;
				} );

				if( $done === false )
					return false;
			}

			// The pages that are kept hold the frame that was there before
			\Nino\Modules\Cache::drop( $appData );

			return self::_store( $appData, $map );
		}

		/**
		 *	Lay the texts a state held of the frames the build wrote (States::builtTexts()) over what the build of the change that put the state back wrote, for each frame the map lists
		 *	after that build. The map is not touched: its stamps are those of the build, which are the texts of the forms, so that a later build that changes no form writes none and the
		 *	texts laid stay
		 *
		 *	What is laid, where the state and the build differ: the build says which keys a frame has and the state says what stands in them. A key the state holds that the form of the
		 *	frame has not (the file of the word holds another form after the build) is not laid, so no key stands in the text files that no template reads; a key of the form that the state does not hold
		 *	keeps the text the build wrote. A language the state holds no text of for a frame keeps what the build wrote, and a language the project has not (any more) has no stamp in the map, so none of its texts is laid. A frame is laid for the languages where its texts are still the texts of the form (see below). A frame the
		 *	build does not own after its change - a side that lay() gave back to the project, a file the theme of the state does not ask for - is not named. The texts are written the way
		 *	lay() and write() write them: one text file for each language under its lock, and the pages that are kept are dropped. Under the lock of the working theme
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$texts				category => locale => key => text, as States::builtTexts() answers it
		 *
		 *	@return 	bool											Whether the texts are written; false where a text file could not be
		 */
		public static function relay( array &$appData, array $texts ): bool {

			$map = self::map( $appData );
			$owned = array_map( static fn( string $name ): string => substr( $name, 0, -4 ), $map['files'] );
			$back = [];

			foreach( $texts as $category => $perLocale )
				if( in_array( (string) $category, $owned, true ) === true )
					foreach( $perLocale as $locale => $words )
						if( $words !== [] )
							$back[(string) $locale][(string) $category] = $words;

			$laid = false;

			foreach( $back as $locale => $categories ) {

				$done = \Nino\Filesystem::mutate( $appData, '/text/'. $locale. '.php', static function( mixed $content ) use ( $categories, $map, $locale ): array {

					$content = is_array( $content ) === true ? $content : [];

					foreach( $categories as $category => $words ) {

						// Only where the texts of the frame in this language are the texts of the form, as the build wrote them: the stamp of the map is the hash of the keys of the form with their
						// texts (_texts()), and the same hash of the keys the text file holds under the frame says nobody changed one since. A text a person wrote after the state was saved is no
						// text of the form, and stays (the texts of a form are written when the form changes, never over a person's text); a build that wrote the texts, or a theme of the same form
						// between, leaves the texts of the form, which the state replaces. A key the form does not have in the file (a rest) is no text of the form: the frame is left as it is
						$says = [];

						foreach( $content as $key => $text )
							if( str_starts_with( (string) $key, '[[/template/'. $category. '/' ) === true && str_ends_with( (string) $key, ']]' ) === true )
								$says[substr( (string) $key, 2, -2 )] = $text;

						ksort( $says );

						if( isset( $map['stamps'][$category][$locale] ) === false || hash( 'sha256', (string) json_encode( $says ) ) !== $map['stamps'][$category][$locale] )
							continue;

						foreach( $words as $key => $text )
							if( str_starts_with( (string) $key, '[[/template/'. $category. '/' ) === true && array_key_exists( $key, $content ) === true )
								$content[$key] = $text;
					}

					return $content;
				} );

				if( $done === false )
					return false;

				$laid = true;
			}

			if( $laid === true )
				\Nino\Modules\Cache::drop( $appData );

			return true;
		}

		/**
		 *	Write the map the build reads, the way the build does: beside its place and renamed into it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$map					As map() answers it
		 *
		 *	@return 	bool											Whether it is written
		 */
		private static function _store( array &$appData, array $map ): bool {

			unset( $map['built'] );
			$bytes = '<?php return '. var_export( $map, true ). ';';
			$path = \Nino\Filesystem::path( $appData, Feature::MAP );

			\Nino\Filesystem::forceDir( $appData, Feature::LIVE );

			$temp = $path. '.'. bin2hex( random_bytes( 6 ) ). '.tmp';

			if( @file_put_contents( $temp, $bytes ) !== strlen( $bytes ) || @rename( $temp, $path ) === false ) {
				@unlink( $temp );
				return false;
			}

			if( function_exists( 'opcache_invalidate' ) === true )
				opcache_invalidate( $path, true );

			return true;
		}

		/**
		 *	What the website offers as its frames, for the hook FRAMES: the standard frame of each side and the forms there are to choose, each with the words of the frame
		 *	and its name as a person reads it - "<block> · <form>" in each language of the project, the name of the block alone for a block that has no label for its form
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											[] where no build has written the map; else 'header' and 'footer' => [ 'standard' => null, or [ 'word' => '', 'block', 'variant', 'label' => locale => text, 'hidden' => false, 'own' => whether the
		 *																file is the build's ], 'forms' => [ [ 'word', 'block', 'variant', 'label', 'hidden' ], ... ] in the order of the map ]
		 */
		public static function answer( array &$appData ): array {

			$map = self::map( $appData );

			if( $map['built'] === false )
				return [];

			$all = \Nino\Blocks::all( $appData );
			$locales = array_values( array_unique( array_merge( [ \Nino\Locales::getNativeLocale( $appData ), self::FALLBACK ], \Nino\Locales::getAvailableLocales( $appData ) ) ) );
			$pick = static function( mixed $words, string $locale, string $else ): string {

				$words = is_array( $words ) === true ? $words : [];

				foreach( [ $locale, self::FALLBACK ] as $from )
					if( is_string( $words[$from] ?? null ) === true && $words[$from] !== '' )
						return $words[$from];

				foreach( $words as $text )
					if( is_string( $text ) === true && $text !== '' )
						return $text;

				return $else;
			};
			$label = static function( string $block, string $variant ) use ( $all, $locales, $pick ): array {

				$entry = $all[$block] ?? [];
				$labels = [];

				foreach( $locales as $locale ) {

					$name = $pick( $entry['name'] ?? [], $locale, $block );
					$form = $variant === '' ? $pick( $entry['form'] ?? [], $locale, '' ) : $pick( $entry['variants'][$variant]['label'] ?? [], $locale, $variant );
					$labels[$locale] = $form === '' ? $name : $name. ' · '. $form;
				}

				return $labels;
			};

			$answer = [];

			foreach( Feature::SIDES as $side ) {

				$standard = $map[$side]['standard'];
				$forms = [];

				foreach( $map[$side]['words'] as $word => $form )
					$forms[] = [ 'word' => (string) $word, 'block' => $form['block'], 'variant' => $form['variant'], 'label' => $label( $form['block'], $form['variant'] ), 'hidden' => $form['hidden'] ];

				$answer[$side] = [
					'standard'	=> $standard === null ? null : [ 'word' => '', 'block' => $standard['block'], 'variant' => $standard['variant'], 'label' => $label( $standard['block'], $standard['variant'] ), 'hidden' => false, 'own' => $standard['own'] ],
					'forms'			=> $forms,
				];
			}

			return $answer;
		}

		/**
		 *	The words the pages name that the website has no frame for: of the answer of the hook USES, 'words' => side => word => the number of pages. A word is known where the map has it, where
		 *	it is default (the standard) or none (no frame), and where a template of the project has its name - the kernel draws that file for it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		mixed			$words				What the answerers of USES said of the words
		 *
		 *	@return 	array											[ [ 'side', 'word', 'pages' ], ... ] sorted by the side and the word
		 */
		public static function unknown( array &$appData, mixed $words ): array {

			if( is_array( $words ) === false )
				return [];

			$map = self::map( $appData );
			$unknown = [];

			foreach( Feature::SIDES as $side )
				foreach( is_array( $words[$side] ?? null ) === true ? $words[$side] : [] as $word => $count ) {

					$word = (string) $word;
					$pages = is_array( $count ) === true ? (int) ( $count['pages'] ?? 0 ) : ( is_int( $count ) === true ? $count : 0 );

					if( $pages < 1 || $word === '' || in_array( $word, Template::FRAME_RESERVED, true ) === true || isset( $map[$side]['words'][$word] ) === true )
						continue;

					$file = \Nino\Filesystem::path( $appData, '/templates/frame-'. $side. '-'. $word. '.tpl' );

					if( preg_match( '#^[a-z0-9]+(?:-[a-z0-9]+)*$#D', $word ) === 1 && is_file( $file ) === true && is_link( $file ) === false )
						continue;

					$unknown[] = [ 'side' => $side, 'word' => $word, 'pages' => $pages ];
				}

			usort( $unknown, static fn( array $one, array $other ): int => [ $one['side'], $one['word'] ] <=> [ $other['side'], $other['word'] ] );

			return $unknown;
		}
	}
}

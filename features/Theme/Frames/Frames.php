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
	 *											templates/frame-<side>.tpl				the standard form of the block named for the side; where that form rests on a feature that is off, the first form of the side that is drawn
	 *																												and not hidden - the other forms of the block, then those of the other blocks of the side -, and empty where there is none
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
	 *										changes nothing in the form writes none (every write of the working theme is a build). While the standard form of a side rests, the map holds the texts the
	 *										project had for it ("held"), and the build lays them back when the form draws - each key whose text is still the one the form that stood in wrote.
	 *										A form with a word that rests on a feature that is off keeps its word and its texts the same way ("resting"): the word is reserved, so that no other form takes it and the
	 *										page that names it shows the same form when the feature is switched on, and the texts come back with the form where the theme did not change what the form says. A state put back
	 *										while the form rests gives its hold the texts the state held of it (relay()), where the fingerprint of the form of the hold is the one of the form the theme of the state has (see _print()) and the hold has the texts of the form. A key
	 *										that stands in the texts of the project when the form is back was written while it rested and stays. The hold ends where the form does not come back: its block or variant is
	 *										not in the theme, the block is of another category or carries pictures, or the project has a template of its own with the word.
	 *
	 *										live/frames.php returns:
	 *
	 *											'header', 'footer'	[ 'standard' => [ 'block', 'variant' ('' for block.tpl), 'own' => whether the file frame-<side>.tpl is the build's ] of the form the standard frame
	 *																					draws, or null for none - the side is not named, or the block it names is not there or rests with no form to draw in its place -, 'words' => word => [ 'block', 'variant', 'hidden', 'print' => the fingerprint of the block as the build drew it ('' where the map had none) ] ]
	 *											'files'							the names of the files in templates/ that the build wrote and owns, sorted
	 *											'stamps'						name of a file without .tpl => the hash of the texts written for it, for the files that have texts
	 *											'held'							side => [ 'block', 'variant', 'texts' => locale => key => text, 'stamps' => locale => stamp ]: the texts of the standard frame of a side whose standard form
	 *																					rests, as the project had them when the build drew the form last, with the stamps of that build; [] where no side rests
	 *											'resting'						side => word => [ 'block', 'variant', 'texts' => locale => key => text, 'stamps' => locale => stamp, 'print' => the fingerprint of the form the texts belong to, 'current' => the fingerprint the working theme has of the block of the form, as the last build saw it ('' where there is none) ]: the word and the texts of each form with a word that rests on a
	 *																					feature that is off, as the project had them when the build drew the form last, or as a state put back while it rests held them; [] where none rests. It is a key of its own and not a part of 'held', which is read by side;
	 *																					map() reads it, since adopt(), release() and lay() write the map as map() gives it and drop what map() does not read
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
						$words[$word] = [ 'block' => $form['block'], 'variant' => $form['variant'], 'hidden' => ( $form['hidden'] ?? false ) === true, 'print' => is_string( $form['print'] ?? null ) === true ? $form['print'] : '' ];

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

			$map['held'] = [];

			foreach( Feature::SIDES as $side ) {

				$held = $read['held'][$side] ?? null;

				if( is_array( $held ) === false || is_string( $held['block'] ?? null ) === false || is_string( $held['variant'] ?? null ) === false )
					continue;

				$keep = [ 'block' => $held['block'], 'variant' => $held['variant'], 'texts' => [], 'stamps' => [] ];

				foreach( (array) ( $held['texts'] ?? [] ) as $locale => $words )
					if( is_string( $locale ) === true && is_array( $words ) === true )
						foreach( $words as $key => $text )
							if( is_string( $key ) === true && str_starts_with( $key, '/template/frame-'. $side. '/' ) === true && ( is_string( $text ) === true || is_array( $text ) === true ) )
								$keep['texts'][$locale][$key] = $text;

				foreach( (array) ( $held['stamps'] ?? [] ) as $locale => $stamp )
					if( is_string( $locale ) === true && is_string( $stamp ) === true )
						$keep['stamps'][$locale] = $stamp;

				$map['held'][$side] = $keep;
			}

			// The forms with a word that rest: read as strictly as the held texts. A map without the key says nothing rests
			$map['resting'] = [];

			foreach( Feature::SIDES as $side )
				foreach( (array) ( $read['resting'][$side] ?? [] ) as $word => $rest ) {

					if( is_string( $word ) === false || preg_match( '#^[a-z0-9]+(?:-[a-z0-9]+)*$#D', $word ) !== 1 || is_array( $rest ) === false || is_string( $rest['block'] ?? null ) === false || is_string( $rest['variant'] ?? null ) === false )
						continue;

					$keep = [ 'block' => $rest['block'], 'variant' => $rest['variant'], 'texts' => [], 'stamps' => [], 'print' => is_string( $rest['print'] ?? null ) === true ? $rest['print'] : '', 'current' => is_string( $rest['current'] ?? null ) === true ? $rest['current'] : '' ];

					foreach( (array) ( $rest['texts'] ?? [] ) as $locale => $says )
						if( is_string( $locale ) === true && is_array( $says ) === true )
							foreach( $says as $key => $text )
								if( is_string( $key ) === true && str_starts_with( $key, '/template/frame-'. $side. '-'. $word. '/' ) === true && ( is_string( $text ) === true || is_array( $text ) === true ) )
									$keep['texts'][$locale][$key] = $text;

					foreach( (array) ( $rest['stamps'] ?? [] ) as $locale => $stamp )
						if( is_string( $locale ) === true && is_string( $stamp ) === true )
							$keep['stamps'][$locale] = $stamp;

					$map['resting'][$side][$word] = $keep;
				}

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
		 *																'drop' => the categories whose texts go ]; 'report' => [ 'missing' => side => the block it names whose standard form the theme has not or that rests, 'replaced' => side => [ 'block', 'variant' (the standard
		 *																form that rests), 'instead' => [ 'block', 'variant' ] (the form the standard frame draws) ], 'images' => the blocks that carry pictures and so are not built, 'foreign' => the sides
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

			$plan = [ 'map' => [ 'header' => [ 'standard' => null, 'words' => [] ], 'footer' => [ 'standard' => null, 'words' => [] ], 'files' => [], 'stamps' => [], 'held' => [], 'resting' => [] ], 'put' => [], 'gone' => [], 'texts' => [ 'set' => [], 'drop' => [], 'keep' => [] ],
				'report' => [ 'missing' => [], 'replaced' => [], 'images' => [], 'foreign' => [] ] ];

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

				// The standard form rests where the block is a frame of the side in the theme and the form needs a feature that is off: the standard frame is then the first form of the side that
				// is drawn and not hidden - the other forms of the block in the order of block.json, then the forms of the other blocks in the order of the list. A block the theme has not, or one
				// with pictures, has no form that rests: its frame stays empty, as does the frame of a side where no form is left to draw. What rests is what the register of this request says:
				// a request that switched the feature off keeps the register it started with, and the build of the next request finds the form at rest (theme-frames-smoke, L)
				$instead = null;
				$rests = $block !== null && $chosen === null && ( $all[$block]['origin'] ?? '' ) === 'theme' && ( $all[$block]['category'] ?? '' ) === $side && ( $all[$block]['images'] ?? [] ) === []
					&& ( (string) ( $all[$block]['standard'] ?? '' ) === '' ? (array) ( $all[$block]['missing'] ?? [] ) : (array) ( $all[$block]['variants'][(string) $all[$block]['standard']]['missing'] ?? [] ) ) !== [];

				if( $rests === true )
					foreach( array_merge( $have, array_filter( $forms, static fn( array $form ): bool => $form['block'] !== $block ) ) as $form )
						if( $instead === null && $form['hidden'] === false )
							$instead = $form;

				$exists = is_file( $dir. '/'. $standard ) === true && is_link( $dir. '/'. $standard ) === false;
				$mine = isset( $owned[$standard] ) === true || in_array( $side, $adopt, true ) === true;

				if( $block !== null ) {

					if( $chosen === null )
						$plan['report']['missing'][$side] = $block;

					if( $exists === false || $mine === true ) {

						$drawn = $chosen ?? $instead;
						$plan['put'][$standard] = $drawn === null ? '' : $drawn['source'];
						$plan['map']['files'][] = $standard;
						$plan['map'][$side]['standard'] = $drawn === null ? null : [ 'block' => $drawn['block'], 'variant' => $drawn['variant'], 'own' => true ];

						// A side whose block is not there has an empty frame and no words of the frame
						if( $drawn === null )
							$plan['texts']['drop'][] = substr( $standard, 0, -4 );
						else
							self::_texts( $plan, substr( $standard, 0, -4 ), $drawn, $last, $locales, $native, $exists === false || isset( $owned[$standard] ) === false, $keep );

						if( $instead !== null ) {

							$plan['report']['replaced'][$side] = [ 'block' => $block, 'variant' => (string) ( $all[$block]['standard'] ?? '' ), 'instead' => [ 'block' => $instead['block'], 'variant' => $instead['variant'] ] ];
							$held = self::_hold( $appData, $side, $block, (string) ( $all[$block]['standard'] ?? '' ), $last, $locales );

							if( $held !== null )
								$plan['map']['held'][$side] = $held;
						}
						elseif( $chosen !== null && ( $last['held'][$side]['block'] ?? null ) === $chosen['block'] && ( $last['held'][$side]['variant'] ?? null ) === $chosen['variant'] ) {

							// The standard form is back: the texts it had when it came to rest are laid where the form says what it said then - the stamp of the form is the one _texts()
							// gave, so the texts count as the project's and the next build writes none. A language whose text of the form changed in the meantime has the texts of the form
							$category = substr( $standard, 0, -4 );
							$stood = null;

							// What the form that stood in wrote: its texts, where their stamp is the one of the last build (the form may have changed with this build)
							foreach( $forms as $form )
								if( $stood === null && [ 'block' => $form['block'], 'variant' => $form['variant'], 'own' => true ] === $last[$side]['standard'] )
									$stood = self::_says( $category, $form, $locales, $native );

							foreach( $last['held'][$side]['texts'] as $locale => $words ) {

								if( in_array( $locale, $locales, true ) === false || isset( $plan['map']['stamps'][$category][$locale] ) === false || ( $last['held'][$side]['stamps'][$locale] ?? '' ) !== $plan['map']['stamps'][$category][$locale] )
									continue;

								// A key whose text is not what the form that stood in wrote was written by a person while it stood: the newer text stays, as relay() leaves a text that is not the
								// form's. Where what it wrote is not known (its stamp is not the last one), the held texts are laid. A key of the form that stood in alone goes with the
								// other keys of the category, as on any change of the form: write() replaces the keys of the category in this language
								$wrote = $stood !== null && hash( 'sha256', (string) json_encode( $stood[$locale] ) ) === ( $last['stamps'][$category][$locale] ?? '' ) ? $stood[$locale] : null;

								if( $wrote !== null )
									foreach( (array) \Nino\Filesystem::getFileContent( $appData, '/text/'. $locale. '.php', [] ) as $key => $text )
										if( str_starts_with( (string) $key, '[[/template/'. $category. '/' ) === true && str_ends_with( (string) $key, ']]' ) === true && array_key_exists( substr( (string) $key, 2, -2 ), $words ) === true
											&& ( array_key_exists( substr( (string) $key, 2, -2 ), $wrote ) === false || $wrote[substr( (string) $key, 2, -2 )] !== $text ) )
											$words[substr( (string) $key, 2, -2 )] = $text;

								$plan['texts']['set'][$category][$locale] = $words;
							}
						}
					}
					else {

						$plan['report']['foreign'][] = $side;
						$plan['map'][$side]['standard'] = $chosen === null ? null : [ 'block' => $chosen['block'], 'variant' => $chosen['variant'], 'own' => false ];
					}
				}

				// The forms with a word that rest on a feature that is off keep word and texts. This is before the check for forms: a side whose forms all rest still holds them
				$resting = self::_resting( $appData, $side, $all, $last, $locales, $dir, $owned, $files );

				if( $resting !== [] )
					$plan['map']['resting'][$side] = $resting;

				if( $forms === [] )
					continue;

				// The words: a form keeps the one it had where it is free, the others get theirs in order
				$taken = array_fill_keys( Template::FRAME_RESERVED, true );

				// The forms that come back to a word they held: the hold of the last build, where the project has no template of its own with the word. A word a form holds is no word for another
				$back = [];

				foreach( (array) ( $last['resting'][$side] ?? [] ) as $word => $rest )
					if( is_file( $dir. '/frame-'. $side. '-'. $word. '.tpl' ) === false && is_link( $dir. '/frame-'. $side. '-'. $word. '.tpl' ) === false )
						$back[$rest['block']. "\0". $rest['variant']] = $word;

				foreach( array_merge( array_keys( $resting ), array_values( $back ) ) as $word )
					$taken[(string) $word] = true;

				foreach( glob( $dir. '/frame-'. $side. '-*.tpl' ) ?: [] as $file )
					if( isset( $owned[basename( $file )] ) === false )
						$taken[substr( basename( $file ), strlen( 'frame-'. $side. '-' ), -4 )] = true;

				$before = [];

				foreach( $last[$side]['words'] as $word => $form )
					$before[$form['block']. "\0". $form['variant']] = $word;

				$given = [];
				$returned = [];

				// A form that held its word takes it before anything else is asked: the word is in $taken for the others, and the hold ends here
				foreach( $forms as $at => $form )
					if( isset( $back[$form['block']. "\0". $form['variant']] ) === true ) {

						$given[$at] = $back[$form['block']. "\0". $form['variant']];
						$returned[$at] = true;
					}
					elseif( isset( $before[$form['block']. "\0". $form['variant']] ) === true && isset( $taken[$before[$form['block']. "\0". $form['variant']]] ) === false && preg_match( '#^[a-z0-9]+(?:-[a-z0-9]+)*$#D', $before[$form['block']. "\0". $form['variant']] ) === 1 ) {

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
					$plan['map'][$side]['words'][$given[$at]] = [ 'block' => $form['block'], 'variant' => $form['variant'], 'hidden' => $form['hidden'], 'print' => self::_print( $files, $form['block'] ) ];
					self::_texts( $plan, substr( $file, 0, -4 ), $form, $last, $locales, $native, isset( $owned[$file] ) === false || is_file( $dir. '/'. $file ) === false, $keep );

					if( isset( $returned[$at] ) === true )
						self::_recall( $appData, $plan, substr( $file, 0, -4 ), $last['resting'][$side][$given[$at]], $locales );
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
		 *	The texts of the standard frame of a side whose standard form rests, for the map: those the map held at the last build where it held them for the same form, else those the project
		 *	has under /template/frame-<side>/ where the last build drew that form as the standard frame of the build, with the stamps of that build - the texts a person may have changed in the
		 *	panel of the texts, which the build gives back when the form draws (see plan())
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$side
		 *	@param		string		$block				The block theme.json names for the side
		 *	@param		string		$variant			Its standard form, '' for block.tpl
		 *	@param		array			$last					The map the last build wrote
		 *	@param		array			$locales			The languages of the project
		 *
		 *	@return 	array|null								[ 'block', 'variant', 'texts' => locale => key => text, 'stamps' => locale => stamp ], null where there is nothing to hold
		 */
		private static function _hold( array &$appData, string $side, string $block, string $variant, array $last, array $locales ): ?array {

			if( ( $last['held'][$side]['block'] ?? null ) === $block && ( $last['held'][$side]['variant'] ?? null ) === $variant )
				return $last['held'][$side];

			if( $last[$side]['standard'] !== [ 'block' => $block, 'variant' => $variant, 'own' => true ] )
				return null;

			$held = [ 'block' => $block, 'variant' => $variant, 'texts' => [], 'stamps' => [] ];
			$prefix = '[[/template/frame-'. $side. '/';

			foreach( $locales as $locale ) {

				if( isset( $last['stamps']['frame-'. $side][$locale] ) === false )
					continue;

				$words = [];

				foreach( (array) \Nino\Filesystem::getFileContent( $appData, '/text/'. $locale. '.php', [] ) as $key => $text )
					if( str_starts_with( (string) $key, $prefix ) === true && str_ends_with( (string) $key, ']]' ) === true && ( is_string( $text ) === true || is_array( $text ) === true ) )
						$words[substr( (string) $key, 2, -2 )] = $text;

				ksort( $words );
				$held['texts'][$locale] = $words;
				$held['stamps'][$locale] = $last['stamps']['frame-'. $side][$locale];
			}

			return $held;
		}

		/**
		 *	The forms of a side with a word that rest on a feature that is off, for the map: the words the last build drew whose form needs a feature that is off, with the texts the project had for
		 *	them, and the words the map held at the last build that rest still. A form rests where its block is of the theme, of the category of the side, carries no pictures and the form says
		 *	it needs a feature that is off - the test of the standard form in plan(), for each form. A hold ends where the form does not rest and does not come back as it is (its block or variant is not
		 *	there, the block is of another category or has pictures) and where the project has a template of its own with the word: such a word is not kept
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$side
		 *	@param		array			$all					The blocks of the register
		 *	@param		array			$last					The map the last build wrote
		 *	@param		array			$locales			The languages of the project
		 *	@param		string		$dir					The folder of the templates
		 *	@param		array			$owned				name of a file => the index, the files the last build wrote
		 *
		 *	@return 	array											word => [ 'block', 'variant', 'texts' => locale => key => text, 'stamps' => locale => stamp ]
		 */
		private static function _resting( array &$appData, string $side, array $all, array $last, array $locales, string $dir, array $owned, array $files ): array {

			$rests = static function( string $block, string $variant ) use ( $all, $side ): bool {

				$entry = $all[$block] ?? null;

				if( is_array( $entry ) === false || ( $entry['origin'] ?? '' ) !== 'theme' || ( $entry['category'] ?? '' ) !== $side || ( $entry['images'] ?? [] ) !== [] )
					return false;

				if( $variant === '' )
					return (array) ( $entry['missing'] ?? [] ) !== [];

				return isset( $entry['variants'][$variant] ) === true && (array) ( $entry['variants'][$variant]['missing'] ?? [] ) !== [];
			};

			$resting = [];

			// A form that rests since this build: its texts are read before write() drops them with its file, as _hold() does
			foreach( $last[$side]['words'] as $word => $form ) {

				if( $rests( $form['block'], $form['variant'] ) === false )
					continue;

				$file = 'frame-'. $side. '-'. $word;
				$held = [ 'block' => $form['block'], 'variant' => $form['variant'], 'texts' => [], 'stamps' => [], 'print' => $form['print'], 'current' => self::_print( $files, $form['block'] ) ];
				$prefix = '[[/template/'. $file. '/';

				foreach( $locales as $locale ) {

					if( isset( $last['stamps'][$file][$locale] ) === false || isset( $owned[$file. '.tpl'] ) === false )
						continue;

					$says = [];

					foreach( (array) \Nino\Filesystem::getFileContent( $appData, '/text/'. $locale. '.php', [] ) as $key => $text )
						if( str_starts_with( (string) $key, $prefix ) === true && str_ends_with( (string) $key, ']]' ) === true && ( is_string( $text ) === true || is_array( $text ) === true ) )
							$says[substr( (string) $key, 2, -2 )] = $text;

					ksort( $says );
					$held['texts'][$locale] = $says;
					$held['stamps'][$locale] = $last['stamps'][$file][$locale];
				}

				$resting[(string) $word] = $held;
			}

			// A form that rested at the last build and rests still keeps what the map held, byte for byte: no build writes a text for it, so the texts are the ones from the time it rested
			foreach( (array) ( $last['resting'][$side] ?? [] ) as $word => $held )
				if( $rests( $held['block'], $held['variant'] ) === true && is_file( $dir. '/frame-'. $side. '-'. $word. '.tpl' ) === false && is_link( $dir. '/frame-'. $side. '-'. $word. '.tpl' ) === false )
					$resting[(string) $word] = array_merge( $held, [ 'current' => self::_print( $files, $held['block'] ) ] );

			return $resting;
		}

		/**
		 *	The texts a form that held its word has when it is back, for the plan: where the stamp the hold has of a language is the one _texts() gave, the held texts - those the hold was made with, or those a state put back while the form rested gave it - stand for those of the form, and a key of
		 *	the category that the project has in that language is one a person wrote while the form rested - no build writes a text of a form that rests - and stays over the held text. Where the stamps differ,
		 *	the theme changed the form while it rested, and the texts of the theme stand
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$plan				(reference) The plan, with the texts of the form in it
		 *	@param		string		$category			The name of the template without .tpl: the category of its keys
		 *	@param		array			$held					The hold of the form: [ 'block', 'variant', 'texts', 'stamps' ]
		 *	@param		array			$locales			The languages
		 *
		 *	@return 	void
		 */
		private static function _recall( array &$appData, array &$plan, string $category, array $held, array $locales ): void {

			foreach( $held['texts'] as $locale => $says ) {

				if( in_array( $locale, $locales, true ) === false || isset( $plan['map']['stamps'][$category][$locale] ) === false || ( $held['stamps'][$locale] ?? '' ) !== $plan['map']['stamps'][$category][$locale] )
					continue;

				foreach( (array) \Nino\Filesystem::getFileContent( $appData, '/text/'. $locale. '.php', [] ) as $key => $text )
					if( str_starts_with( (string) $key, '[[/template/'. $category. '/' ) === true && str_ends_with( (string) $key, ']]' ) === true && ( is_string( $text ) === true || is_array( $text ) === true ) )
						$says[substr( (string) $key, 2, -2 )] = $text;

				ksort( $says );
				$plan['texts']['set'][$category][$locale] = $says;
			}
		}

		/**
		 *	The texts of a form in each language, under the keys of a template: of the language, else of the native language, else of FALLBACK, else empty
		 *
		 *	@param		string		$category			The name of the template without .tpl: the category of its keys
		 *	@param		array			$form					As _forms() gives it
		 *	@param		array			$locales			The languages
		 *	@param		string		$native
		 *
		 *	@return 	array											locale => key => text, the keys sorted
		 */
		private static function _says( string $category, array $form, array $locales, string $native ): array {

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
			$said = [];

			foreach( $locales as $locale ) {

				$said[$locale] = [];

				foreach( $set as $key => $texts )
					$said[$locale][$key] = $texts[$locale] ?? '';
			}

			return $said;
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

			$said = self::_says( $category, $form, $locales, $native );

			// One stamp for each language: the text of the form in that language. A language is written where its text is not the one written last or where it is new to the template;
			// the texts of the others - a person may have changed them in the panel of the texts - are left as they are
			$write = [];

			foreach( $locales as $locale ) {

				$says = $said[$locale];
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
		 *	Lay the texts a state held of the frames the build wrote and of the forms that rested (States::builtTexts()) over what the build of the change that put the state back wrote, for each frame the map lists
		 *	after that build. The stamps of the map are not touched: they are those of the build, which are the texts of the forms, so that a later build that changes no form writes none and the
		 *	texts laid stay. The hold of a form with a word that rests ('resting') takes the texts of the state the same way, for the keys it has, and is stored once; its stamps stay, so that _recall() lays them
		 *	when the form is back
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
			$rested = false;

			foreach( $texts as $category => $perLocale ) {

				if( in_array( (string) $category, $owned, true ) === true ) {

					foreach( $perLocale as $locale => $words )
						if( $words !== [] )
							$back[(string) $locale][(string) $category] = $words;

					continue;
				}

				// A form with a word that rests: no file of it is the build's, the hold of the map stands for its texts. Where the hold has the texts of the form in a language - its stamp is the
				// hash of them, as for the file of a frame below - the texts of the state replace those of the hold, key by key for the keys the hold has, and the stamp stays: the form comes
				// back with them (_recall()), and they count as the project's once it is drawn. A hold that does not hold the texts of the form any more has a text a person wrote, which stays.
				// Only a hold of the same form: a form that rests shows no slots and no texts to the kernel, so the one proof is the fingerprint of its block (_print()) - the hold has the one of the form it was
				// drawn from, and the build that put the state back wrote the one of the form the theme of the state has. A hold of another theme, of an older state of the same theme, or one written before
				// the fingerprints (none) takes nothing: its stamp is the stamp of a form that is not the one that comes back
				if( preg_match( self::FILE, (string) $category. '.tpl', $found ) !== 1 || str_starts_with( (string) $category, 'frame-'. $found[1]. '-' ) === false )
					continue;

				$side = $found[1];
				$word = substr( (string) $category, strlen( 'frame-'. $side. '-' ) );

				if( isset( $map['resting'][$side][$word] ) === false || $map['resting'][$side][$word]['print'] === '' || $map['resting'][$side][$word]['print'] !== $map['resting'][$side][$word]['current'] )
					continue;

				foreach( $perLocale as $locale => $words ) {

					$hold = $map['resting'][$side][$word];

					if( isset( $hold['stamps'][$locale], $hold['texts'][$locale] ) === false || hash( 'sha256', (string) json_encode( $hold['texts'][$locale] ) ) !== $hold['stamps'][$locale] )
						continue;

					foreach( $words as $key => $text )
						if( str_starts_with( (string) $key, '[[/template/'. $category. '/' ) === true && str_ends_with( (string) $key, ']]' ) === true && array_key_exists( substr( (string) $key, 2, -2 ), $hold['texts'][$locale] ) === true ) {
							$map['resting'][$side][$word]['texts'][$locale][substr( (string) $key, 2, -2 )] = $text;
							$rested = true;
						}
				}
			}

			if( $rested === true && self::_store( $appData, $map ) === false )
				return false;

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
		 *	The fingerprint of a block of the working theme: the hash of the names and the bytes of every file of its folder. A form that rests on a feature that is off is hidden from the kernel (no
		 *	slots, no texts), so what tells one form of a word from another is what the theme holds of its block; key and version of a theme do not (a change of a form in the Theme lab keeps both)
		 *
		 *	@param		array			$files				The files of the working theme, path => bytes
		 *	@param		string		$block				The key of the block
		 *
		 *	@return 	string											The hash, '' where the theme has no file of the block
		 */
		private static function _print( array $files, string $block ): string {

			$below = 'blocks/'. $block. '/';
			$found = [];

			foreach( $files as $path => $bytes )
				if( is_string( $bytes ) === true && str_starts_with( (string) $path, $below ) === true )
					$found[(string) $path] = $bytes;

			if( $found === [] )
				return '';

			ksort( $found );

			return hash( 'sha256', (string) json_encode( $found ) );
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

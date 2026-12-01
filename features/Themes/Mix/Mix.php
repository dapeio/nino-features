<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\Themes\Mix	see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules\Themes {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Modules\Themes		The mix: which theme each group takes its part from, which variants stand where a page names none and
	 *										which step each knob is on - and the free css of the developer
	 *
	 *										{ "name": "Lindner", "css": "...", "parts": {
	 *											"page":    { "from": "nino@2.0.0", "values": { "radius": 1 } },
	 *											"section": { "from": "craft@1.0.0", "standard": { "section-wrap": "soft" }, "values": { "section-wrap.space": 2 }, "css": "..." },
	 *											"button":  { "from": "standard" } } }
	 *
	 *										The css of a part is the part.css the part is to have: where a part says none, its part is as the theme it comes from has it. It is held to the rule of a part,
	 *										not to the one of the css of a theme, and a part has its own limit for it
	 *
	 *										A step is -2 to +2 and 0 is the middle one, which is left out; the brand is not in it - an own theme carries it in its theme.json, written from the
	 *										brand that holds when the theme is saved (files()). Where a
	 *										group changes its part, the steps of knobs of the same name stay and every other knob begins at its
	 *										middle step: clean() keeps what the part has a knob for and drops the rest.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Mix {

		// What a part is taken from: the standard part of the group, an installed theme, an own theme - own:<key> - which holds its parts in full, or the copy of the
		// theme the website shows - current - which only the store names, while it builds
		private const string FROM = '/^(?:standard|current|own:([a-z0-9]+(?:-[a-z0-9]+)*)|([a-z0-9]+(?:-[a-z0-9]+)*)(?:@(\d{1,4}\.\d{1,4}\.\d{1,4}(?:-[A-Za-z0-9.]{1,20})?))?)$/D';
		private const string KNOB = '/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*(?:\.[a-z][a-z0-9]*(?:-[a-z0-9]+)*)?$/D';

		// What the details of an own theme say: the languages its name and its description are in - the two the workbench speaks -, the version as the kernel holds it (\Nino\Packages),
		// the characters a line of a name or a description may not have (the rule of Upload::refuse(), which an export is held to) and what the kernel does not allow in the words of a package
		public const array LOCALES = [ 'de_DE', 'en_US' ];
		private const string VERSION = '/^\d{1,4}\.\d{1,4}\.\d{1,4}(?:-[A-Za-z0-9.]{1,20})?$/D';
		private const string UNSAFE = '/[\p{Cc}\p{Cf}\p{Zl}\p{Zp}]/u';
		private const string MARKUP = '/[<>]|\[\[/';

		// How much a mix may say: the longest name of an own theme, the longest css, the most groups
		public const int NAME_LENGTH = 60;
		public const int CSS_LENGTH = 65536;
		private const int GROUPS = 40;

		// What is left in the folder of the own themes by a change that was broken off, as a name: .<key>.new-<8 hex> a folder that was being written, .<key>.old a folder that was put
		// aside, .<key>.gone-<8 hex> one that was being taken away - the key is one a theme has, a slug that begins with a letter. The one pattern of what is made whole (heal()) and of what
		// the request that lists the themes looks for (leftovers())
		public const string LEFT = '/^\.([a-z][a-z0-9]*(?:-[a-z0-9]+)*)\.(new-[0-9a-f]{8}|old-[0-9a-f]{8}|gone-[0-9a-f]{8})$/D';

		// What a copy of a folder takes beyond the files the mix writes - the files of the form of a package that the mix does not say: the licence, the readme, the blocks of the folder
		// (what the kernel reads of a block), and where the folder is the one that is saved over its picture - and how much of it
		private const string BLOCK = '~^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$~D';
		private const int CARRY_FILES = 255;
		private const int CARRY_FOLDERS = 64;
		private const int CARRY_BYTES = 2097152;

		// How many knobs and components of a group a mix may speak of, and how many bytes it may come to: well below what the store reads (Store::MAX_FILE)
		private const int ENTRIES = 40;
		public const int BYTES = 262144;

		/**
		 *	The mix a theme is: its part for the page and for every group of the register that it has one for - the standard part
		 *	for the rest (F5) - each at the steps the theme is delivered at, which are the middle step where its part says none: a
		 *	step moves no ladder, the middle of the scale stays the middle. The css of the theme as a whole, where it has one and
		 *	the rule holds it, is the css of the mix - after the parts, where an own theme made of the mix keeps it to change
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The key of an installed theme
		 *
		 *	@return 	array|null								null where the theme is not installed
		 */
		public static function of( array &$appData, string $key ): ?array {

			$theme = Reader::read( $appData )['themes'][$key] ?? null;

			if( $theme === null )
				return null;

			$parts = [];

			foreach( array_merge( [ 'page' ], array_keys( \Nino\Components::groups( $appData ) ) ) as $group ) {

				$parts[$group] = [ 'from' => isset( $theme['parts'][$group] ) === true ? $key. '@'. $theme['version'] : 'standard' ];
				$delivered = (array) ( $theme['parts'][$group]['part']['values'] ?? [] );

				if( $delivered !== [] )
					$parts[$group]['values'] = $delivered;
			}

			ksort( $parts );

			return [ 'parts' => $parts ] + ( ( $theme['css'] ?? '' ) !== '' ? [ 'css' => (string) $theme['css'] ] : [] );
		}

		/**
		 *	The mix an own theme is, read from its folder: the name, the css - the text of theme.css, also where it breaks the rule, so that it can be corrected - and for each
		 *	group the part it holds, at the steps and the variants its part.json says. Where the part is the same part an installed theme has - the same part.json but for the steps and the
		 *	variants, the same part.css - the group is told from that theme, 'key@version', which is only what a person reads of it; for a part that is no installed one's it is
		 *	'own:<key>'. A part that is no more than a contract, steps and variants is the standard part of its group
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The key of the own theme
		 *	@param		bool			$told					Whether a part that is an installed theme's is told from it - for what a person sees; false for what is built, which stands on the folder alone
		 *
		 *	@return 	array|null								null where there is no such theme
		 */
		public static function ofOwn( array &$appData, string $key, bool $told = false ): ?array {

			$theme = Reader::own( $appData )['themes'][$key] ?? null;

			return $theme === null ? null : self::_ofTheme( $appData, $theme, 'own:'. $key, $told );
		}

		/**
		 *	The mix of the copy of the theme the website shows, as folder() read it: every part it has is 'current'. What the stylesheet of the website is built from
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$theme				As Reader::folder() answers it
		 *
		 *	@return 	array
		 */
		public static function ofCurrent( array &$appData, array $theme ): array {
			return self::_ofTheme( $appData, $theme, 'current', false );
		}

		/**
		 *	A theme that holds its parts in full as a mix
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$theme				As the reader has read it, with its parts checked
		 *	@param		string		$own					What a part that is the theme's own is taken from: 'own:<key>' or 'current'
		 *	@param		bool			$told					See ofOwn()
		 *
		 *	@return 	array
		 */
		private static function _ofTheme( array &$appData, array $theme, string $own, bool $told ): array {

			$installed = $told === true ? Reader::read( $appData )['themes'] : [];
			$parts = [];

			foreach( array_merge( [ 'page' ], array_keys( \Nino\Components::groups( $appData ) ) ) as $group ) {

				$part = $theme['parts'][$group] ?? null;

				if( $part === null || ( $part['ok'] === true && $part['bare'] === true ) )
					$parts[$group] = [ 'from' => 'standard' ];
				else {

					$parts[$group] = [ 'from' => $own ];

					foreach( $installed as $other => $offered )
						if( $part['code'] !== '' && ( $offered['parts'][$group]['code'] ?? '' ) === $part['code'] ) {
							$parts[$group]['from'] = $other. '@'. $offered['version'];
							break;
						}
				}

				$values = (array) ( $part['part']['values'] ?? [] );
				$standard = (array) ( $part['part']['standard'] ?? [] );

				if( $standard !== [] )
					$parts[$group]['standard'] = $standard;

				if( $values !== [] )
					$parts[$group]['values'] = $values;
			}

			ksort( $parts );

			$css = (string) ( $theme['css'] ?: ( $theme['cssRaw'] ?? '' ) );

			return [ 'name' => (string) ( $theme['label'] ?? $theme['key'] ), 'parts' => $parts ] + ( $css !== '' ? [ 'css' => $css ] : [] );
		}

		/**
		 *	What the folder of an own theme is made of, before anything is written: every file by its path in the folder. The mix says for each group where its part is taken from and
		 *	at which steps and variants it stands; the part is the copy of the one it is taken from, as the files of that theme have it, with the steps and the variants of the mix
		 *	in its part.json. Nothing is made up that the reader would not read back: every part is checked as the reader checks it, and the theme is read once more
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The key of the theme, which is the name of its folder
		 *	@param		array			$mix					As clean() answers it, with the name
		 *	@param		array			$brand				What the theme.json says of the brand: key => value, as Brand::suggestion() answers it - the keys the brand in force names when the theme is written, whatever part its page comes from
		 *	@param		array|null								$base					The theme this one is made of or made over, as the reader has read it: its version and its description are kept where it is saved over
		 *	@param		bool			$over					Whether the theme is the one that is saved over - its version and description stay - and not another that is made of it
		 *	@param		array|null								$details			As details() answers it, with the keys the request named: what the theme.json and the licence and the readme of the folder are to say
		 *
		 *	@return 	array|string							path => text, or what is wrong
		 */
		public static function files( array &$appData, string $key, array $mix, array $brand, ?array $base = null, bool $over = false, ?array $details = null ): array|string {

			$groups = \Nino\Components::groups( $appData );
			$files = [];

			foreach( array_merge( [ 'page' ], array_keys( $groups ) ) as $group ) {

				$entry = (array) ( $mix['parts'][$group] ?? [ 'from' => 'standard' ] );
				$values = (array) ( $entry['values'] ?? [] );
				$standard = (array) ( $entry['standard'] ?? [] );
				$from = (string) ( $entry['from'] ?? 'standard' );
				$resolved = $from === 'standard' ? null : Reader::resolve( $appData, $from, $group );
				$json = null;
				$text = null;
				$css = '';

				// The css that was typed for the part, where it was: the part.css of the part is that, and what the part had of it is not carried
				$typed = $group !== 'page' && is_string( $entry['css'] ?? null ) === true ? (string) $entry['css'] : null;

				if( $resolved !== null && $resolved['part'] !== null && $resolved['problem'] === '' ) {

					[ $text, $css ] = Reader::partFiles( $resolved['dir'], $group );
					$json = $text === null ? null : json_decode( $text, false, 16 );

					if( is_object( $json ) === false )
						return $group. ': the part of '. $from. ' cannot be read';

					$css = self::_typed( $typed, $css );
				}
				// A part of the theme's own folder that rests is the theme's to keep, as it was written - what a person put there by hand is not made away by a save of the rest. Where css is typed
				// for a part that rests it is put right: the part.json in its folder - of whichever theme it is - stands with the typed css, as the preview checked it, and what the preview says
				// rests is not written as another part
				else if( $resolved !== null && $resolved['part'] === null && $resolved['problem'] !== '' && $resolved['dir'] !== '' && ( $typed !== null || ( $over === true && $from === 'own:'. $key ) ) ) {

					[ $kept, $keptCss ] = Reader::partFiles( $resolved['dir'], $group );

					if( $typed === null ) {

						if( is_string( $kept ) === true ) {
							$files['parts/'. $group. '/part.json'] = $kept;

							if( trim( $keptCss ) !== '' )
								$files['parts/'. $group. '/part.css'] = $keptCss;
						}

						continue;
					}

					$json = is_string( $kept ) === true ? json_decode( $kept, false, 16 ) : null;

					if( is_object( $json ) === false )
						return $group. ': '. $resolved['problem'];

					$text = $kept;
					$css = self::_typed( $typed, $keptCss );

					// The steps and the variants the part says stay, where the mix says none: the knobs it was drawn with were the ones of the standard part
					$values = $values !== [] ? $values : (array) ( $json->values ?? [] );
				}
				// The standard part has no folder of its own - unless steps or variants are said for it, which the part.json of a part that is no more than a contract keeps, or css is typed
				// for it, which is a part of the project's own
				else if( $group !== 'page' && ( $values !== [] || $standard !== [] || trim( (string) $typed ) !== '' ) ) {

					$contract = Reader::contract( $appData, $group );

					if( $contract === null )
						continue;

					$json = (object) [ 'contract' => $contract ];
					$css = self::_typed( $typed, '' );
				}

				if( $json === null )
					continue;

				$now = (array) ( $json->standard ?? [] );
				$set = array_replace( $now, $standard );
				$json->values = (object) $values;
				$json->standard = (object) $set;

				if( $values === [] )
					unset( $json->values );

				if( $set === [] )
					unset( $json->standard );

				// A part that is the part it was made of, steps and variants as it has them, is copied as the bytes it is: what is not changed is not written anew
				$files['parts/'. $group. '/part.json'] = is_string( $text ) === true && json_decode( $text, true ) == json_decode( (string) json_encode( $json ), true ) ? $text : self::_json( $json );

				if( trim( $css ) !== '' )
					$files['parts/'. $group. '/part.css'] = $css;

				$raw = [ 'json' => json_decode( (string) json_encode( $json ), true ), 'css' => $css, 'problem' => '' ];
				$checked = Reader::check( $appData, $group, $raw );

				if( $checked['ok'] !== true )
					return $group. ': '. $checked['problem'];
			}

			// The words and the version: what the details name, else - for the theme that is saved over - what its folder says; a new theme begins at 1.0.0 and its description is its name. The name
			// of a language the details do not name stays as it is written, so a save of the name in one language is no loss of the other
			$had = $over === true && $base !== null ? $base : null;
			$details = $details ?? [];
			[ $work, $other ] = self::locales( $appData );
			$said = [ $work => (string) $mix['name'] ];

			// The field of the name shows the text of its own language - or, where the theme has none in it, the label the card carries - and a save that leaves that label as it is
			// writes no text in a language that had none: nothing the fields do not show is made or changed by a save
			if( is_array( $had['name'] ?? null ) === true && isset( $had['name'][$work] ) === false && (string) $mix['name'] === (string) ( $had['label'] ?? '' ) )
				unset( $said[$work] );

			if( isset( $details['other'] ) === true )
				$said[$other] = (string) $details['other'];

			uksort( $said, static fn( string $one, string $two ): int => array_search( $one, self::LOCALES, true ) <=> array_search( $two, self::LOCALES, true ) );

			$name = self::_worded( $had['name'] ?? null, $said );
			$description = $had !== null ? $had['description'] : $name;

			if( isset( $details['description'] ) === true )
				$description = self::_worded( $had['description'] ?? null, $details['description'] ) ?: $name;

			// A copy takes the description of its source as it is, whatever languages it has
			if( isset( $details['descriptionAs'] ) === true )
				$description = $details['descriptionAs'];

			$theme = [ 'key' => $key, 'version' => (string) ( $details['version'] ?? ( $had !== null ? $had['version'] : '1.0.0' ) ), 'name' => $name, 'description' => $description ];

			// The theme suggests what its theme.json says, whichever part its page is taken from: the brand is the caller's to name, and a page that is the standard part loses none of it
			if( $brand !== [] )
				$theme['brand'] = $brand;

			$files['theme.json'] = self::_json( (object) $theme );

			// A text of the details is the file as a package holds it; no text is no file (write() takes a file there is away)
			foreach( [ 'licence' => 'LICENSE.txt', 'readme' => 'README.md' ] as $field => $file )
				if( ( $details[$field] ?? '' ) !== '' )
					$files[$file] = $details[$field]. "\n";

			if( trim( (string) ( $mix['css'] ?? '' ) ) !== '' )
				$files['theme.css'] = trim( (string) $mix['css'] ). "\n";

			return $files;
		}

		/**
		 *	The part.css a part is written with: the css that was typed for it, as a file - a line ending at its end, as theme.css has - and the css it has where nothing was typed or what was typed is what it has,
		 *	byte for byte
		 *
		 *	@param		string|null								$typed				The css of the entry of the mix, null where it says none
		 *	@param		string		$had					The css the part has
		 *
		 *	@return 	string
		 */
		private static function _typed( ?string $typed, string $had ): string {

			if( $typed === null || Reader::sameCss( $typed, $had ) === true )
				return $had;

			// A line end behind css that fills the limit would make a file the reader does not take: a part.css is read up to the bytes a mix may name for it
			$text = trim( $typed );

			return strlen( $text ) < self::CSS_LENGTH ? ( $text === '' ? '' : $text. "\n" ) : $text;
		}

		/**
		 *	The two languages the panel names an own theme in: the one of the name field - the native language of the site where the workbench speaks it, else English - and the other
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											[ the language of the name field, the other one ]
		 */
		public static function locales( array &$appData ): array {

			$native = \Nino\Locales::getNativeLocale( $appData );
			$work = in_array( $native, self::LOCALES, true ) === true ? $native : 'en_US';

			return [ $work, $work === 'de_DE' ? 'en_US' : 'de_DE' ];
		}

		/**
		 *	The name the field of the name shows: the text of the theme in the language of the field - the one its label names - and where it has none in it, the label the card carries
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$theme				As the reader has read it, with its label
		 *
		 *	@return 	string
		 */
		public static function fieldName( array &$appData, array $theme ): string {

			$name = $theme['name'] ?? '';
			$text = is_array( $name ) === true ? ( $name[self::locales( $appData )[0]] ?? '' ) : '';

			return is_string( $text ) === true && trim( $text ) !== '' ? $text : (string) ( $theme['label'] ?? $theme['key'] );
		}

		/**
		 *	The name or the description of a theme as theme.json says it: what it said, with the texts of the languages put in - a language that is given no text has none - and
		 *	one text where every language says the same. A language the workbench does not speak stays as it was written, in its place
		 *
		 *	@param		mixed			$had					What the file said: a text, a map of language => text, or nothing
		 *	@param		array			$texts				language => text, '' for none
		 *
		 *	@return 	array|string							'' where no language has a text
		 */
		private static function _worded( mixed $had, array $texts ): array|string {

			$map = is_array( $had ) === true ? array_filter( $had, 'is_string' ) : [];

			foreach( $texts as $locale => $text ) {

				if( $text === '' )
					unset( $map[$locale] );
				else
					$map[$locale] = $text;
			}

			$same = count( array_unique( array_values( $map ) ) ) === 1;

			// Nothing but the two languages, and the same text in each: it is the text of the theme, for every language
			if( array_diff( array_keys( $map ), self::LOCALES ) === [] && $same === true )
				return (string) reset( $map );

			return $map === [] ? '' : $map;
		}

		/**
		 *	The details of a theme as the panel shows them, read from its folder: its version, its name in the other language, its description in each language, its licence and its readme
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$theme				As the reader has read it
		 *
		 *	@return 	array											'version', 'other' (the name in the other language: '' where the name is one text for both), 'description' => language => text, 'licence' and 'readme' (the text,
		 *																'' where the folder has no such file and null where it has one that cannot be read as text)
		 */
		public static function detailsOf( array &$appData, array $theme ): array {

			$other = self::locales( $appData )[1];
			$name = $theme['name'] ?? '';
			$words = $theme['description'] ?? '';
			$description = [];

			foreach( self::LOCALES as $locale )
				$description[$locale] = is_string( $words ) === true ? $words : ( is_array( $words ) === true && is_string( $words[$locale] ?? null ) === true ? $words[$locale] : '' );

			return [
				'version'			=> (string) $theme['version'],
				'other'				=> is_array( $name ) === true && is_string( $name[$other] ?? null ) === true ? $name[$other] : '',
				'description'	=> $description,
				'licence'			=> self::_text( (string) ( $theme['dir'] ?? '' ), 'LICENSE.txt' ),
				'readme'			=> self::_text( (string) ( $theme['dir'] ?? '' ), 'README.md' ),
			];
		}

		/**
		 *	A text file of the folder of a theme, as the panel shows it: no line end at its end - the file is written with one - and no more than a package holds
		 *
		 *	@param		string		$dir					The real path of the folder
		 *	@param		string		$file
		 *
		 *	@return 	string|null								'' where there is no such file, null where it is no text a package may hold or cannot be read
		 */
		private static function _text( string $dir, string $file ): ?string {

			$path = $dir. '/'. $file;

			if( $dir === '' || file_exists( $path ) === false && is_link( $path ) === false )
				return '';

			$real = realpath( $path );

			if( is_link( $path ) === true || $real === false || is_file( $real ) === false || str_starts_with( $real, $dir. '/' ) === false || Store::readable( $real ) === false || filesize( $real ) > \Nino\Packages::MAX_TEXT )
				return null;

			$text = Store::quietRead( $real );

			if( $text === false || str_contains( $text, "\0" ) === true || mb_check_encoding( $text, 'UTF-8' ) === false )
				return null;

			return rtrim( str_replace( [ "\r\n", "\r" ], "\n", $text ) );
		}

		/**
		 *	Check what a person says of the details of an own theme and make it whole: the keys that are there, each held to what the kernel and the panel hold a package to - no key is
		 *	made up for one that is not there
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		mixed			$input				'version', 'other' (the name in the other language), 'description' (a map of both languages), 'licence', 'readme'
		 *
		 *	@return 	array|string							The clean details, or what is wrong as 'field: reason', 'description.<language>: reason' for the one language
		 */
		public static function details( array &$appData, mixed $input ): array|string {

			if( is_array( $input ) === false || array_diff( array_keys( $input ), [ 'version', 'other', 'description', 'licence', 'readme' ] ) !== [] )
				return 'details: the details are a version, a name in the other language, a description, a licence and a readme';

			$clean = [];

			if( array_key_exists( 'version', $input ) === true ) {

				if( is_string( $input['version'] ) === false || preg_match( self::VERSION, $input['version'] ) !== 1 )
					return 'version: a version is major.minor.patch';

				$clean['version'] = $input['version'];
			}

			if( array_key_exists( 'other', $input ) === true ) {

				$text = self::_line( $input['other'], self::NAME_LENGTH );

				if( $text === null )
					return 'other: a name is text of at most '. self::NAME_LENGTH. ' characters, in one line, with no < or > and no [[';

				$clean['other'] = $text;
			}

			if( array_key_exists( 'description', $input ) === true ) {

				if( is_array( $input['description'] ) === false || count( $input['description'] ) !== count( self::LOCALES ) || array_diff( self::LOCALES, array_keys( $input['description'] ) ) !== [] )
					return 'details: a description is a text for each language';

				foreach( self::LOCALES as $locale ) {

					$text = self::_line( $input['description'][$locale], \Nino\Blocks::MAX_DESCRIPTION );

					if( $text === null )
						return 'description.'. $locale. ': a description is text of at most '. \Nino\Blocks::MAX_DESCRIPTION. ' characters, in one line, with no < or > and no [[';

					$clean['description'][$locale] = $text;
				}
			}

			foreach( [ 'licence', 'readme' ] as $field ) {

				if( array_key_exists( $field, $input ) === false )
					continue;

				$text = $input[$field];

				if( is_string( $text ) === false )
					return $field. ': a text of at most '. ( \Nino\Packages::MAX_TEXT - 1 ). ' bytes, in UTF-8, with no null byte';

				$text = rtrim( str_replace( [ "\r\n", "\r" ], "\n", $text ) );

				// The file has a line end behind the text: the bytes a package holds are at most MAX_TEXT
				if( strlen( $text ) >= \Nino\Packages::MAX_TEXT || str_contains( $text, "\0" ) === true || mb_check_encoding( $text, 'UTF-8' ) === false )
					return $field. ': a text of at most '. ( \Nino\Packages::MAX_TEXT - 1 ). ' bytes, in UTF-8, with no null byte';

				$clean[$field] = $text;
			}

			return $clean;
		}

		/**
		 *	A name or a description as one line: text, trimmed, of at most so many characters, with none of the characters that turn a line round and none that the kernel keeps out of
		 *	the words of a package
		 *
		 *	@param		mixed			$text
		 *	@param		int				$length
		 *
		 *	@return 	string|null								null where it is none
		 */
		private static function _line( mixed $text, int $length ): ?string {

			if( is_string( $text ) === false || mb_check_encoding( $text, 'UTF-8' ) === false )
				return null;

			$text = trim( $text );

			return mb_strlen( $text ) > $length || preg_match( self::UNSAFE, $text ) === 1 || preg_match( self::MARKUP, $text ) === 1 ? null : $text;
		}

		/**
		 *	The picture of an own theme written or taken away: its folder is made as a save makes it - next to its place, then in it, with the journal - of what the folder has, theme.json and
		 *	theme.css byte for byte, the parts, the licence, the readme and the blocks as a save carries them; the picture is the one given, or none
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The key of the theme
		 *	@param		array			$base					The theme as the reader has read it, with the lock held
		 *	@param		string|null								$picture			The bytes of the webp, or null where the picture is taken away
		 *
		 *	@return 	bool|string								true, or what is wrong
		 */
		public static function picture( array &$appData, string $key, array $base, ?string $picture ): bool|string {

			if( preg_match( \Nino\Components::NAME, $key ) !== 1 || strlen( $key ) > \Nino\Components::NAME_LENGTH )
				return 'the key of the theme is a slug';

			$files = [];

			foreach( [ 'theme.json', 'theme.css' ] as $file ) {

				$path = (string) $base['dir']. '/'. $file;

				if( is_file( $path ) === false )
					continue;

				$bytes = Store::readable( $path ) === true ? Store::quietRead( $path ) : false;

				if( $bytes === false )
					return $file. ' cannot be read';

				$files[$file] = $bytes;
			}

			if( $picture !== null )
				$files['preview.webp'] = $picture;

			return self::_put( $appData, $key, $files, $base, true, false, $picture === null ? [ 'preview.webp' ] : [] );
		}

		/**
		 *	A JSON file as it is written: one entry to a line, the text as it is
		 */
		private static function _json( object $value ): string {
			return json_encode( $value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n";
		}

		/**
		 *	Write the folder of an own theme: in a folder next to it - private/themes/.<key>.new-<random> - and then in its place, so that a request that is broken off leaves
		 *	the folder as it was or the folder as it is made, and never one that is half. Where the theme is saved over, the folder it had is put aside as .<key>.old
		 *	until the store says, with the lock still held, whether the change holds (settle()); what is about to move is written down before it moves. What the old folder has and no mix says - a licence, a readme, a picture, the blocks, a part of a group no feature of
		 *	this project brings - is copied into the new one; for a theme that is made of another, what that theme has of the same, but not its picture
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The key of the theme
		 *	@param		array			$mix					As clean() answers it, with the name
		 *	@param		array			$brand				As files() has it
		 *	@param		array|null								$base					The theme it is made of or made over, as the reader has read it
		 *	@param		bool			$over					Whether the folder of the theme is replaced
		 *	@param		array|null								$details			As files() has it
		 *
		 *	@return 	bool|string								true, or what is wrong
		 */
		public static function write( array &$appData, string $key, array $mix, array $brand, ?array $base = null, bool $over = false, ?array $details = null ): bool|string {

			if( preg_match( \Nino\Components::NAME, $key ) !== 1 || strlen( $key ) > \Nino\Components::NAME_LENGTH )
				return 'the key of the theme is a slug';

			$files = self::files( $appData, $key, $mix, $brand, $base, $over, $details );

			if( is_string( $files ) === true )
				return $files;

			// A licence or a readme the details name as no text is no file: what the old folder had of it is not carried
			$none = [];

			foreach( [ 'licence' => 'LICENSE.txt', 'readme' => 'README.md' ] as $field => $file )
				if( isset( $details[$field] ) === true && $details[$field] === '' )
					$none[] = $file;

			return self::_put( $appData, $key, $files, $base, $over, true, $none );
		}

		/**
		 *	Write the folder of a new own theme from the files of a package, as they are: the folder is the package's, byte for byte - what the caller has made of its theme.json is
		 *	what is written. The folder is made as write() makes one: next to its place, then in it, with the journal written first
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The key of the theme, which is the key in its theme.json
		 *	@param		array			$files				path => bytes
		 *
		 *	@return 	bool|string								true, or what is wrong
		 */
		public static function place( array &$appData, string $key, array $files ): bool|string {

			if( preg_match( \Nino\Components::NAME, $key ) !== 1 || strlen( $key ) > \Nino\Components::NAME_LENGTH )
				return 'the key of the theme is a slug';

			// Only the files a package has, at the paths it has them: nothing that leaves the folder, nothing the reader of a theme does not know
			foreach( $files as $path => $bytes )
				if( is_string( $bytes ) === false || preg_match( Upload::ALLOWED, (string) $path ) !== 1 )
					return 'a file is none a package has';

			return self::_put( $appData, $key, $files, null, false, false );
		}

		/**
		 *	The folder of an own theme made of files, in place and written down: what write() and place() have in common
		 *
		 *	@param		bool			$groups				Whether the folders of the groups the register has are the files' alone - what a mix writes - and not what the old folder had
		 *	@param		array			$none					The files of the old folder that are not carried: the folder is to have no such file
		 */
		private static function _put( array &$appData, string $key, array $files, ?array $base, bool $over, bool $groups, array $none = [] ): bool|string {

			\Nino\Filesystem::forceDir( $appData, \Nino\Modules\Themes::OWN );

			$dir = Reader::ownDir( $appData );
			$final = $dir. '/'. $key;
			$id = bin2hex( random_bytes( 4 ) );
			$new = $dir. '/.'. $key. '.new-'. $id;
			$old = $dir. '/.'. $key. '.old-'. $id;

			if( ( $over === false && file_exists( $final ) === true ) || is_link( $final ) === true )
				return 'there is a folder of that name';

			if( @mkdir( $new, 0755 ) === false )
				return 'the folder of the theme could not be made';

			if( $base !== null && is_string( $base['dir'] ?? null ) === true )
				self::_carry( $base['dir'], $new, $over === true );

			foreach( $none as $file )
				@unlink( $new. '/'. $file );

			// What is carried of the folder of a group the register has is not carried: the part of such a group is what the mix says and the files that are written for it - a file in
			// it that nobody named is none of the theme's. The parts of groups no feature here brings are the theme's to keep
			if( $groups === true )
				foreach( array_merge( [ 'page' ], array_keys( \Nino\Components::groups( $appData ) ) ) as $group )
					\Nino\Filesystem::removeDir( $new. '/parts/'. $group );

			foreach( $files as $path => $text ) {

				if( is_dir( dirname( $new. '/'. $path ) ) === false )
					@mkdir( dirname( $new. '/'. $path ), 0755, true );

				if( @file_put_contents( $new. '/'. $path, $text ) === false ) {
					\Nino\Filesystem::removeDir( $new );
					return 'the folder of the theme could not be written';
				}
			}

			$had = $over === true && is_dir( $final ) === true;

			// What is about to move is written down first, with the lock held: the identity of the change - the number that is in the names of the folders it makes - and the inodes of the folder
			// that is replaced and of the one that replaces it, by which a request that is broken off from here on is told, by the next one, which folder is the change's and which is not (heal())
			if( self::_journal( $appData, [ 'key' => $key, 'id' => $id, 'op' => 'write', 'orig' => $had === true ? self::_inode( $final ) : null, 'ino' => self::_inode( $new ), 'kept' => null ] ) === false ) {
				\Nino\Filesystem::removeDir( $new );
				return 'the folder of the theme could not be replaced';
			}

			if( $had === true ) {

				if( @rename( $final, $old ) === false ) {
					\Nino\Filesystem::removeDir( $new );
					self::_forget( $appData );
					return 'the folder of the theme could not be replaced';
				}
			}

			if( @rename( $new, $final ) === false ) {

				if( $had === true && file_exists( $final ) === false )
					@rename( $old, $final );

				\Nino\Filesystem::removeDir( $new );
				self::_forget( $appData );

				return 'the folder of the theme could not be replaced';
			}

			unset( $appData['./nino/themes/own'] );

			return true;
		}

		/**
		 *	What a change of the folder of an own theme came to, said by the store with the lock still held: kept, the folder that was put aside is taken away; not kept, the folder is what it
		 *	was - or, for a theme that was made, none. The outcome is written down before anything moves, so that a request that is broken off in the middle is made whole to the same outcome
		 *	by the next one (heal()). Nothing where no folder was changed
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		bool			$kept
		 *
		 *	@return 	void
		 */
		public static function settle( array &$appData, bool $kept ): void {

			$journal = self::_pending( $appData );

			if( $journal === null )
				return;

			$journal['kept'] = $kept;

			if( self::_journal( $appData, $journal ) === true )
				self::_apply( $appData, $journal );
		}

		/**
		 *	The number of the change of a folder that is under way, as the journal has it: what the store writes into the state it makes, so that the state tells whether the change holds
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	string|null								null where no folder was changed or its outcome is told already
		 */
		public static function pending( array &$appData ): ?string {

			$journal = self::_pending( $appData );

			return $journal !== null && $journal['kept'] === null ? $journal['id'] : null;
		}

		/**
		 *	Take the folder of an own theme away: put aside as .<key>.old-<number>, where settle() takes it away for good - or puts it back where the change that asked for it is refused
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key
		 *
		 *	@return 	bool|string								true, or what is wrong
		 */
		public static function drop( array &$appData, string $key ): bool|string {

			$dir = Reader::ownDir( $appData );

			if( preg_match( \Nino\Components::NAME, $key ) !== 1 || is_dir( $dir. '/'. $key ) === false || is_link( $dir. '/'. $key ) === true )
				return 'there is no such folder';

			$id = bin2hex( random_bytes( 4 ) );

			if( self::_journal( $appData, [ 'key' => $key, 'id' => $id, 'op' => 'drop', 'orig' => self::_inode( $dir. '/'. $key ), 'ino' => null, 'kept' => null ] ) === false )
				return 'the folder of the theme could not be taken away';

			if( @rename( $dir. '/'. $key, $dir. '/.'. $key. '.old-'. $id ) === false ) {
				self::_forget( $appData );
				return 'the folder of the theme could not be taken away';
			}

			unset( $appData['./nino/themes/own'] );

			return true;
		}

		/**
		 *	What a change that was broken off left in the folder of the own themes, as names: see LEFT. A link is none, and none is touched
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											The names; where the journal of a change is there, the file of it is named too
		 */
		public static function leftovers( array &$appData ): array {

			$dir = Reader::ownDir( $appData );
			$left = [];

			foreach( is_dir( $dir ) === true ? (array) scandir( $dir ) : [] as $entry )
				if( preg_match( self::LEFT, (string) $entry ) === 1 && is_link( $dir. '/'. $entry ) === false )
					$left[] = (string) $entry;

			return is_file( \Nino\Filesystem::path( $appData, \Nino\Modules\Themes::DIR. '/'. self::JOURNAL ) ) === true || is_link( \Nino\Filesystem::path( $appData, \Nino\Modules\Themes::DIR. '/'. self::JOURNAL ) ) === true ? array_merge( [ self::JOURNAL ], $left ) : $left;
		}

		/**
		 *	A theme as a package has it, copied: theme.json, theme.css, the part.json and part.css of each part, the licence and the readme - the files of the form of a package that
		 *	a theme of the website needs; not the blocks, not the picture. Files only: no link is followed, none longer than 2 MB, a part or a folder that is a link is not copied
		 *
		 *	@param		string		$from					The real path of the folder of the theme
		 *	@param		string		$to						The path of the folder it is copied into, which is made
		 *
		 *	@return 	bool											Whether it was copied
		 */
		public static function copy( string $from, string $to ): bool {

			$files = array_merge( [ 'theme.json', 'theme.css', 'LICENSE.txt', 'README.md' ], self::_parts( $from ) );

			if( is_link( $from ) === true || is_dir( $from ) === false )
				return false;

			if( is_dir( $to ) === false && @mkdir( $to, 0755, true ) === false )
				return false;

			foreach( $files as $file ) {

				if( is_file( $from. '/'. $file ) === false || is_link( $from. '/'. $file ) === true || filesize( $from. '/'. $file ) > 2097152 )
					continue;

				if( is_dir( dirname( $to. '/'. $file ) ) === false && @mkdir( dirname( $to. '/'. $file ), 0755, true ) === false )
					return false;

				$text = Store::readable( $from. '/'. $file ) === true ? Store::quietRead( $from. '/'. $file ) : false;

				if( $text === false || @file_put_contents( $to. '/'. $file, $text ) === false )
					return false;
			}

			return true;
		}

		/**
		 *	The files of the parts of a folder that a copy takes: a part is copied whole or not at all - one of its files that is a link, or longer than may be, leaves the part out: it rests
		 *	where it was, and is not made another by a copy that has the rest of it
		 *
		 *	@param		string		$from					The folder of the theme
		 *
		 *	@return 	array											The paths below the folder: parts/<group>/part.json and parts/<group>/part.css
		 */
		private static function _parts( string $from ): array {

			$files = [];

			foreach( is_dir( $from. '/parts' ) === true && is_link( $from. '/parts' ) === false ? (array) glob( $from. '/parts/*', GLOB_ONLYDIR ) : [] as $part ) {

				$whole = is_link( (string) $part ) === false && preg_match( \Nino\Components::NAME, basename( (string) $part ) ) === 1;

				foreach( [ 'part.json', 'part.css' ] as $name )
					if( $whole === true && ( file_exists( $part. '/'. $name ) === true || is_link( $part. '/'. $name ) === true ) && ( is_link( $part. '/'. $name ) === true || is_file( $part. '/'. $name ) === false || filesize( $part. '/'. $name ) > 2097152 ) )
						$whole = false;

				if( $whole === true )
					foreach( [ 'part.json', 'part.css' ] as $name )
						$files[] = 'parts/'. basename( (string) $part ). '/'. $name;
			}

			return $files;
		}

		/**
		 *	What the build of the website reads of a folder, as one hash: the css of the theme, the parts that a copy takes - the files of each - and the brand its theme.json suggests. The
		 *	folder of a theme and the copy of it that the state holds say the same here where the build of the one is the build of the other; the name, the version, the description, the
		 *	licence, the readme and the picture are no part of it
		 *
		 *	@param		string		$dir					The folder of a theme, or the copy of one
		 *
		 *	@return 	string										A sha256
		 */
		public static function drawn( string $dir ): string {

			$sort = static function( mixed $value ) use ( &$sort ): mixed {

				if( is_array( $value ) === false )
					return $value;

				ksort( $value );

				return array_map( $sort, $value );
			};
			$hashes = [];

			foreach( array_merge( [ 'theme.css' ], self::_parts( $dir ) ) as $file ) {

				$path = $dir. '/'. $file;
				$hashes[] = $file. ':'. ( is_file( $path ) === true && is_link( $path ) === false && filesize( $path ) <= 2097152 && Store::readable( $path ) === true ? sha1_file( $path ) : '-' );
			}

			$json = is_file( $dir. '/theme.json' ) === true && is_link( $dir. '/theme.json' ) === false && Store::readable( $dir. '/theme.json' ) === true ? json_decode( (string) Store::quietRead( $dir. '/theme.json' ), true ) : null;
			$brand = is_array( $json ) === true && is_array( $json['brand'] ?? null ) === true ? $json['brand'] : [];
			$hashes[] = 'brand:'. json_encode( $sort( $brand ) );

			return hash( 'sha256', implode( "\n", $hashes ) );
		}

		/**
		 *	Where each part of a theme comes from, as the note beside the state of the website keeps it: for a theme of a package, that package at its version; for an own theme, the
		 *	installed theme whose part it is the same as, else the own theme itself. A group that has no part of its own is the standard part and is not in it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The key of an installed theme, or own:<key>
		 *
		 *	@return 	array											group => [ 'theme' => key, 'version' => ... ] or [ 'own' => key ]
		 */
		public static function origins( array &$appData, string $key ): array {

			$origin = [];

			if( str_starts_with( $key, 'own:' ) === true ) {

				foreach( (array) ( self::ofOwn( $appData, substr( $key, 4 ), true )['parts'] ?? [] ) as $group => $entry ) {

					$from = (string) ( $entry['from'] ?? 'standard' );

					if( $from === 'standard' )
						continue;

					[ $theme, $version ] = explode( '@', $from, 2 ) + [ 1 => '' ];
					$origin[$group] = str_starts_with( $from, 'own:' ) === true ? [ 'own' => substr( $from, 4 ) ] : [ 'theme' => $theme, 'version' => $version ];
				}

				return $origin;
			}

			$theme = Reader::read( $appData )['themes'][$key] ?? null;

			foreach( array_keys( (array) ( $theme['parts'] ?? [] ) ) as $group )
				$origin[$group] = [ 'theme' => $key, 'version' => (string) $theme['version'] ];

			ksort( $origin );

			return $origin;
		}

		/**
		 *	Make whole what a change that was broken off left in the folder of the own themes, with the lock held - and only then: it is what the store does at the start of a change and
		 *	what a request that finds something left does after taking the lock itself. A change that was written down is finished as its outcome says - not said: it was not done -; of
		 *	the rest: a folder that was being written is taken away, a folder that was put aside is back where the theme's folder is not there, and is taken away where it is
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		public static function heal( array &$appData ): void {

			$dir = Reader::ownDir( $appData );
			$journal = self::_pending( $appData );

			// A journal that is not one - written by hand, left by a version that wrote others, or kept in a backup from the time of a change - touches nothing: it is thrown away. Where
			// the outcome is not told, the state that is in place tells it: it holds the change - the number is in it - or it does not (the states are made whole before)
			if( $journal !== null && $journal['kept'] === null )
				$journal['kept'] = Store::holds( $appData, $journal['id'] );

			if( $journal !== null )
				self::_apply( $appData, $journal );
			else
				self::_forget( $appData );

			foreach( self::leftovers( $appData ) as $entry ) {

				if( preg_match( self::LEFT, $entry, $found ) !== 1 )
					continue;

				$path = $dir. '/'. $entry;

				if( str_starts_with( $found[2], 'old-' ) === true && file_exists( $dir. '/'. $found[1] ) === false )
					@rename( $path, $dir. '/'. $found[1] );
				else
					\Nino\Filesystem::removeDir( $path );
			}

			unset( $appData['./nino/themes/own'] );
		}

		// The name of the journal, in the folder of the state: what a change of an own folder is about to do, and its outcome once the store knows it
		private const string JOURNAL = 'own.pending.json';

		/**
		 *	The journal of a change that is under way or was broken off: what it says is taken only where it is whole - a key a theme can have, the number of the change, what it did,
		 *	the inodes, and an outcome that is true, false or not said - and is a file, not a link
		 *
		 *	@return 	array|null								[ 'key', 'id', 'op' ('write' or 'drop'), 'orig' (the inode of the folder that was replaced or taken away, or null), 'ino' (the inode of the folder that was written, or null), 'kept' ]
		 */
		private static function _pending( array &$appData ): ?array {

			$file = \Nino\Filesystem::path( $appData, \Nino\Modules\Themes::DIR. '/'. self::JOURNAL );
			$text = is_file( $file ) === true && is_link( $file ) === false ? Store::quietRead( $file ) : false;
			$json = $text === false ? null : json_decode( $text, true );

			if( is_array( $json ) === false || array_keys( $json ) !== [ 'key', 'id', 'op', 'orig', 'ino', 'kept' ] )
				return null;

			if( is_string( $json['key'] ) === false || preg_match( \Nino\Components::NAME, $json['key'] ) !== 1 || strlen( $json['key'] ) > \Nino\Components::NAME_LENGTH || is_string( $json['id'] ) === false || preg_match( '/^[0-9a-f]{8}$/D', $json['id'] ) !== 1 )
				return null;

			if( in_array( $json['op'], [ 'write', 'drop' ], true ) === false || ( $json['orig'] !== null && is_int( $json['orig'] ) === false ) || ( $json['ino'] !== null && is_int( $json['ino'] ) === false ) || ( $json['kept'] !== null && is_bool( $json['kept'] ) === false ) )
				return null;

			return $json;
		}

		private static function _journal( array &$appData, array $journal ): bool {
			return \Nino\Filesystem::putFileContent( $appData, \Nino\Modules\Themes::DIR. '/'. self::JOURNAL, $journal );
		}

		private static function _forget( array &$appData ): void {
			@unlink( \Nino\Filesystem::path( $appData, \Nino\Modules\Themes::DIR. '/'. self::JOURNAL ) );
		}

		/**
		 *	Carry out what a journal says, as far as the folders show that they are the change's: a folder is the change's where it has the inode that the journal names and the name has the
		 *	number of the change. Kept, the folder put aside goes. Any other outcome - refused, or not said - takes away the folder that was written and puts the one that was put aside
		 *	back where nothing else is. A folder that is not the change's is left where it is, whatever the journal says: the folder of the theme is never taken away on a guess. Every step can
		 *	be done again, so that a break in it is mended by the same call
		 */
		private static function _apply( array &$appData, array $journal ): void {

			$dir = Reader::ownDir( $appData );
			$final = $dir. '/'. $journal['key'];
			$old = $dir. '/.'. $journal['key']. '.old-'. $journal['id'];
			$new = $dir. '/.'. $journal['key']. '.new-'. $journal['id'];
			$ours = static fn( string $path, ?int $inode ): bool => $inode !== null && is_dir( $path ) === true && is_link( $path ) === false && self::_inode( $path ) === $inode;

			if( $journal['kept'] === true ) {

				// The folder that was written is in its place where the change was past its swap; a break between the two renames leaves it beside, and it is put in place
				if( $ours( $old, $journal['orig'] ) === true ) {

					if( file_exists( $final ) === false && is_link( $final ) === false && $ours( $new, $journal['ino'] ) === true )
						@rename( $new, $final );

					\Nino\Filesystem::removeDir( $old );
				}

				if( $ours( $new, $journal['ino'] ) === true )
					\Nino\Filesystem::removeDir( $new );
			}
			else {

				// Only where the folder that was put aside is there - the proof that the swap was begun - is the folder in its place the change's to take away: a folder of the name
				// that no change put aside is the theme's, whatever the journal says of it, and stays
				if( $ours( $old, $journal['orig'] ) === true ) {

					if( $journal['op'] === 'write' && $ours( $final, $journal['ino'] ) === true )
						\Nino\Filesystem::removeDir( $final );

					if( file_exists( $final ) === false && is_link( $final ) === false )
						@rename( $old, $final );
				}

				if( $ours( $new, $journal['ino'] ) === true )
					\Nino\Filesystem::removeDir( $new );
			}

			self::_forget( $appData );
			unset( $appData['./nino/themes/own'] );
		}

		/**
		 *	The inode of a folder, as a number: what is the same folder after it was renamed
		 *
		 *	@return 	int|null									null where there is no such folder
		 */
		private static function _inode( string $path ): ?int {

			clearstatcache( true, $path );
			$stat = @stat( $path );

			return $stat === false ? null : (int) $stat['ino'];
		}

		/**
		 *	What a folder has that no mix says, copied: the licence, the readme, the blocks and - where the theme is the same - the picture and the parts of groups that no feature here brings.
		 *	Only these, by name: a file of another name is none of the form of a package and is not taken, nor is a folder that is a link, a file that is a link or longer than 2 MB, more than
		 *	255 files or 64 blocks. What a block may hold is what the kernel reads of one
		 *
		 *	@param		string		$from					The real path of the folder
		 *	@param		string		$to						The path of the new folder, which is there
		 *	@param		bool			$same					Whether the new folder is the old one made new
		 *
		 *	@return 	void
		 */
		private static function _carry( string $from, string $to, bool $same ): void {

			$names = [ 'LICENSE.txt', 'README.md' ];
			$folders = [ 'blocks' => 0, 'parts' => 0 ];

			if( $same === true )
				$names[] = 'preview.webp';

			// The folders that hold files by name: a block, with its two files, its texts and its pictures; a part, with its two
			foreach( [ 'blocks' => [ 'block.json', 'block.tpl' ], 'parts' => $same === true ? [ 'part.json', 'part.css' ] : [] ] as $folder => $inside ) {

				if( is_dir( $from. '/'. $folder ) === false || is_link( $from. '/'. $folder ) === true )
					continue;

				foreach( (array) scandir( $from. '/'. $folder ) as $entry ) {

					if( preg_match( self::BLOCK, (string) $entry ) !== 1 || is_dir( $from. '/'. $folder. '/'. $entry ) === false || is_link( $from. '/'. $folder. '/'. $entry ) === true || strlen( (string) $entry ) > \Nino\Components::NAME_LENGTH || ++$folders[$folder] > self::CARRY_FOLDERS )
						continue;

					foreach( $inside as $name )
						$names[] = $folder. '/'. $entry. '/'. $name;

					if( $folder !== 'blocks' )
						continue;

					foreach( [ 'text' => '/^[a-z]{2}_[A-Z]{2}\.json$/D', 'images' => '/^[a-z0-9]+(?:-[a-z0-9]+)*\.(?:svg|webp|png|jpg)$/D' ] as $kind => $pattern )
						if( is_dir( $from. '/blocks/'. $entry. '/'. $kind ) === true && is_link( $from. '/blocks/'. $entry. '/'. $kind ) === false )
							foreach( array_slice( (array) scandir( $from. '/blocks/'. $entry. '/'. $kind ), 0, 40 ) as $file )
								if( preg_match( $pattern, (string) $file ) === 1 )
									$names[] = 'blocks/'. $entry. '/'. $kind. '/'. $file;
				}
			}

			$count = 0;

			foreach( $names as $name ) {

				if( is_file( $from. '/'. $name ) === false || is_link( $from. '/'. $name ) === true || filesize( $from. '/'. $name ) > self::CARRY_BYTES || ++$count > self::CARRY_FILES )
					continue;

				if( is_dir( dirname( $to. '/'. $name ) ) === false && @mkdir( dirname( $to. '/'. $name ), 0755, true ) === false )
					continue;

				@copy( $from. '/'. $name, $to. '/'. $name );
			}
		}

		/**
		 *	Check what a person says of a mix and make it whole: a name where it is an own theme's, the css, and for each group a
		 *	part from a theme that is installed or has a copy, variants that part has, steps of its knobs
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		mixed			$input
		 *	@param		bool			$named				Whether a name is needed, as for an own theme
		 *
		 *	@return 	array|string							The clean mix, or what is wrong, as 'field: reason'
		 */
		public static function clean( array &$appData, mixed $input, bool $named ): array|string {

			if( is_array( $input ) === false || array_diff( array_keys( $input ), [ 'name', 'css', 'parts' ] ) !== [] )
				return 'mix: a mix is a name, a css and parts';

			$clean = [];

			if( $named === true ) {

				$name = $input['name'] ?? null;

				// What a package refuses in a name is refused here: a theme whose name the kernel would not take could not be exported
				if( is_string( $name ) === false || trim( $name ) === '' || mb_strlen( $name ) > self::NAME_LENGTH || preg_match( '/[\x00-\x1F\x7F]/', $name ) === 1 || mb_check_encoding( $name, 'UTF-8' ) === false || preg_match( self::UNSAFE, $name ) === 1 || preg_match( self::MARKUP, $name ) === 1 )
					return 'name: a name is text of 1 to '. self::NAME_LENGTH. ' characters, in one line, with no < or > and no [[';

				$clean['name'] = trim( $name );
			}

			$css = self::css( $input['css'] ?? '' );

			if( $css === null )
				return 'css: the css is text of at most '. self::CSS_LENGTH. ' bytes, with no null byte';

			$clean['css'] = $css;
			$parts = $input['parts'] ?? [];

			if( is_array( $parts ) === false || count( $parts ) > self::GROUPS )
				return 'parts: a map of at most '. self::GROUPS. ' groups';

			$groups = \Nino\Components::groups( $appData );
			$clean['parts'] = [];

			foreach( $parts as $group => $entry ) {

				if( is_string( $group ) === false || ( $group !== 'page' && preg_match( \Nino\Components::NAME, $group ) !== 1 ) || strlen( $group ) > \Nino\Components::NAME_LENGTH )
					return 'parts: a group is a slug';

				if( is_array( $entry ) === false || array_diff( array_keys( $entry ), [ 'from', 'standard', 'values', 'css' ] ) !== [] )
					return $group. ': a part is from, standard, values and css';

				// What neither the register nor the page has is not kept: a mix does not grow by what nothing reads
				if( $group !== 'page' && isset( $groups[$group] ) === false )
					continue;

				$from = $entry['from'] ?? 'standard';

				if( is_string( $from ) === false || preg_match( self::FROM, $from, $found ) !== 1 )
					return $group. '.from: standard, or a theme as key@version';

				// A bare key is the version that is installed, which is what a copy is made of
				if( $from !== 'standard' && $from !== 'current' && ( $found[1] ?? '' ) === '' && ( $found[3] ?? '' ) === '' ) {

					$theme = Reader::read( $appData )['themes'][$found[2]] ?? null;

					if( $theme === null )
						return $group. '.from: the theme "'. $found[2]. '" is not installed';

					$from = $found[2]. '@'. $theme['version'];
				}

				$resolved = $from === 'standard' ? null : Reader::resolve( $appData, $from, $group );

				if( $resolved !== null && $resolved['origin'] === '' )
					return $group. '.from: '. $resolved['problem'];

				$mix = [ 'from' => $from ];
				$known = self::_knobs( $groups, $group, $resolved );
				$variants = self::_variants( $appData, $groups, $group, $resolved );

				$values = $entry['values'] ?? [];

				if( is_array( $values ) === false || count( $values ) > self::ENTRIES )
					return $group. '.values: a map of at most '. self::ENTRIES. ' knobs to steps';

				foreach( $values as $knob => $step ) {

					if( is_string( $knob ) === false || preg_match( self::KNOB, $knob ) !== 1 || strlen( $knob ) > 2 * \Nino\Components::NAME_LENGTH + 1 )
						return $group. '.values: a knob is <component>.<name>, or a name for the page';

					if( is_int( $step ) === false || $step < -2 || $step > 2 )
						return $group. '.values.'. $knob. ': a step is a whole number from -2 to 2';

					if( $step !== 0 && isset( $known[$knob] ) === true )
						$mix['values'][$knob] = $step;
				}

				$standard = $entry['standard'] ?? [];

				if( is_array( $standard ) === false || count( $standard ) > self::ENTRIES )
					return $group. '.standard: a map of at most '. self::ENTRIES. ' components to variants';

				foreach( $standard as $component => $variant ) {

					if( is_string( $component ) === false || preg_match( \Nino\Components::NAME, $component ) !== 1 || is_string( $variant ) === false || preg_match( \Nino\Components::NAME, $variant ) !== 1 )
						return $group. '.standard: a component and one of its variants, as slugs';

					if( in_array( $variant, $variants[$component] ?? [], true ) === true )
						$mix['standard'][$component] = $variant;
				}

				// The css of a part: what the part.css of the part is to be, which says nothing where it is left out. The page has no stylesheet
				if( array_key_exists( 'css', $entry ) === true ) {

					if( $group === 'page' )
						return 'page.css: the page has no stylesheet: its part is part.json alone';

					$partCss = self::css( $entry['css'] );

					if( $partCss === null )
						return $group. '.css: the css of a part is text of at most '. self::CSS_LENGTH. ' bytes, with no null byte';

					$mix['css'] = $partCss;
				}

				foreach( [ 'standard', 'values' ] as $key ) {

					if( isset( $mix[$key] ) === false )
						continue;

					ksort( $mix[$key] );
					$ordered = $mix[$key];
					unset( $mix[$key] );
					$mix[$key] = $ordered;
				}

				$clean['parts'][$group] = $mix;
			}

			ksort( $clean['parts'] );

			// Nothing is written that the store would not read back. The css of a part has the limit of a part.css, for each part: the bytes of the mix are what it says without them
			$sparse = $clean;

			foreach( $sparse['parts'] as $group => $mix )
				unset( $sparse['parts'][$group]['css'] );

			if( strlen( (string) json_encode( $sparse ) ) > self::BYTES )
				return 'mix: a mix is at most '. self::BYTES. ' bytes';

			return $clean;
		}

		/**
		 *	The group a refusal of clean() is about: the first word of 'group.field: reason' and of 'group: a part is ...', where that word names a part
		 *	of the mix and not the mix, its name, its css or its list of parts
		 *
		 *	@param		string		$reason				What clean() answered
		 *
		 *	@return 	string										The key of the group, 'page' for the page; '' where the refusal is about no part
		 */
		public static function where( string $reason ): string {

			if( preg_match( '/^([a-z][a-z0-9-]*)(\.[a-z0-9.\-]+)?: (.*)$/Ds', $reason, $found ) !== 1 )
				return '';

			return $found[2] !== '' || str_starts_with( $found[3], 'a part is from' ) === true ? $found[1] : '';
		}

		/**
		 *	What the css of a theme does against the rule of a theme - the rule of \Nino\Components::themeProblems(), which a package is held to: every part of a selector is a
		 *	class, no element, id, universal or attribute selector, no url(), @import, @font-face, @property or !important, no token of the brand or the page set. The same rule
		 *	for the css a person writes in the panel as for the css a package brings
		 *
		 *	@param		string		$css					The css as it is stored
		 *
		 *	@return 	array											One sentence for each thing that is wrong, with its line; [] where it keeps the rule or there is none
		 */
		public static function cssRule( string $css ): array {
			return trim( $css ) === '' ? [] : \Nino\Components::themeProblems( $css );
		}

		/**
		 *	What cssRule() finds, by code: where the kernel gives each finding as a code with its params and its line (\Nino\Components::themeFindings()) the panel says it in the
		 *	language of the workbench; a kernel that does not gives [] and the panel says the sentences of cssRule()
		 *
		 *	@param		string		$css					The css as it is stored
		 *
		 *	@return 	array											[ [ 'code' => ..., 'params' => [ ... ], 'line' => int|null ], ... ] in the order of cssRule()
		 */
		public static function cssFindings( string $css ): array {

			// Asked of the class: a kernel that has no such call gives none
			$kernel = new \ReflectionClass( \Nino\Components::class );

			if( trim( $css ) === '' || $kernel->hasMethod( 'themeFindings' ) === false )
				return [];

			return array_map( static fn( array $found ): array => [ 'code' => (string) $found['code'], 'params' => array_map( 'strval', (array) $found['params'] ), 'line' => $found['line'] ?? null ], (array) $kernel->getMethod( 'themeFindings' )->invoke( null, $css ) );
		}

		/**
		 *	What the css of a part does against the rule of a part (\Nino\Components::partProblems()), by code: the sentence the kernel gives for each, and the code of CSS_WHY it is a sentence of with the params
		 *	that stand where its %s are - so that the panel says it in its own words, the way it says what cssFindings() gives. The kernel gives a part's findings as sentences alone, without a line
		 *
		 *	@param		string		$css					The css as it is stored
		 *	@param		array			$components		The names of the components of the group
		 *
		 *	@return 	array											[ [ 'code' => ..., 'params' => [ ... ], 'text' => the sentence ], ... ] in the order of partProblems(); a sentence that is none of CSS_WHY has no code - ''
		 */
		public static function partFindings( string $css, array $components ): array {

			if( trim( $css ) === '' )
				return [];

			return array_map( static fn( string $sentence ): array => self::partCode( $sentence ) + [ 'text' => $sentence ], \Nino\Components::partProblems( $css, $components ) );
		}

		/**
		 *	The code and the params of a sentence of the rule of a part - what Reader::explain() does for the sentences of the reader. A sentence is the one of the code it fits; where two fit -
		 *	'uses @%s' and 'uses @page' - the one that names no param is the code's own
		 *
		 *	@param		string		$sentence			A sentence of \Nino\Components::CSS_WHY with its params put in
		 *
		 *	@return 	array											[ 'code' => ..., 'params' => [ ... ] ]; the code is '' for a sentence that is none of them
		 */
		public static function partCode( string $sentence ): array {

			$coded = [ 'code' => '', 'params' => [] ];
			$places = 0;

			foreach( \Nino\Components::CSS_WHY as $code => $words )
				if( preg_match( '/^'. str_replace( '%s', '(.*?)', preg_quote( $words, '/' ) ). '$/Ds', $sentence, $match ) === 1 && ( $coded['code'] === '' || substr_count( $words, '%s' ) < $places ) ) {
					$coded = [ 'code' => $code, 'params' => array_slice( $match, 1 ) ];
					$places = substr_count( $words, '%s' );
				}

			return $coded;
		}

		/**
		 *	The part a refusal of files() or write() is about, where a part is what is refused: the group it names and the reason as the reader gives it
		 *
		 *	@param		string		$reason				What write() answered
		 *
		 *	@return 	array|null								[ 'group' => ..., 'why' => [ 'code' => ..., 'params' => [ ... ] ] ]; null for any other refusal
		 */
		public static function refusal( string $reason ): ?array {

			if( preg_match( '/^([a-z][a-z0-9-]*): (.*)$/Ds', $reason, $found ) !== 1 )
				return null;

			try {
				$why = Reader::explain( $found[2] );
			}
			catch( \LogicException ) {
				return null;
			}

			return $why === null ? null : [ 'group' => $found[1], 'why' => $why ];
		}

		/**
		 *	The css of the developer as it is stored: text, one line ending, a null byte is none, a length is the limit
		 *
		 *	@param		mixed			$css
		 *
		 *	@return 	string|null								null where it is none
		 */
		public static function css( mixed $css ): ?string {

			if( is_string( $css ) === false || strlen( $css ) > self::CSS_LENGTH || str_contains( $css, "\0" ) === true || mb_check_encoding( $css, 'UTF-8' ) === false )
				return null;

			return trim( str_replace( [ "\r\n", "\r" ], "\n", $css ) );
		}

		/**
		 *	The knobs a group has with a part: those of the part where it holds, else those of the group; the page has those of its part
		 *
		 *	@param		array			$groups				The register's groups
		 *	@param		string		$group
		 *	@param		array|null								$resolved			What Reader::resolve() answered, null for the standard part
		 *
		 *	@return 	array											Knob key => true
		 */
		private static function _knobs( array $groups, string $group, ?array $resolved ): array {

			$part = $resolved !== null && $resolved['problem'] === '' ? $resolved['part'] : null;

			if( $group === 'page' )
				return $part !== null ? array_fill_keys( array_keys( $part['knobs'] ), true ) : [];

			return array_fill_keys( array_keys( $part !== null ? $part['knobs'] : $groups[$group]['knobs'] ), true );
		}

		/**
		 *	The variants each component of a group has with a part: those of its schema and those of the part
		 *
		 *	@return 	array											component => names
		 */
		private static function _variants( array &$appData, array $groups, string $group, ?array $resolved ): array {

			if( $group === 'page' )
				return [];

			$part = $resolved !== null && $resolved['problem'] === '' ? $resolved['part'] : null;
			$schemas = \Nino\Components::components( $appData );
			$variants = [];

			foreach( $groups[$group]['components'] as $component )
				$variants[$component] = array_merge( (array) ( $schemas[$component]['variants'] ?? [ 'regular' ] ), array_keys( $part['variants'][$component] ?? [] ) );

			return $variants;
		}
	}
}

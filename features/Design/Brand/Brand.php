<?php
declare(strict_types=1);
/**
 *	Nino									A compact filesystembased php framework
 *	Modules\Design\Brand	see _nino/Nino/Modules/Modules.php for the
 *												package-level docblock
 *
 *	@package							Dape/Nino
 *	@author								David Perchermeier <mail@dape.io>
 *	@link									https://github.com/dapeio/nino
 */
namespace Nino\Modules\Design {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Modules\Design\Brand	The brand of the project: two colours, the tone of the grounds, the mode of the page and a font for
	 *										the titles, the text, the buttons and the code - and the fonts there are. Each of the two gradients may be
	 *										given its start colour, its end (a colour or transparent) or be turned off (none); a gradient that is
	 *										not named is the kernel's
	 *
	 *										Every value is either the project's own or follows a suggestion that is asked for when the stylesheet is
	 *										built: an own value wins over a suggestion until it is taken back. The values the project set are kept as
	 *										a flat map, { "color-1": "#9a4b1d", "font-title": "open-sans" }, and a key that is not there is not set.
	 *										A suggestion is a map of the same keys and never holds a logo.
	 *
	 *										A font is a slug: one of the system stacks, or a folder public/fonts/<slug>/ with a font.json
	 *										and the .woff2 files it names. The stylesheet has @font-face for the folders it uses and
	 *										loads nothing from another host.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Brand {

		// The values of the brand and what each may be. What the page says where nothing else does is the standard of Nino.css: the two colours are read from
		// its file (defaults()), the words of STANDARD are the code's own (its font of the text and of the buttons is the font of the titles, which
		// effective() follows; the font of the code, the mono font, is its own)
		public const array KEYS = [ 'color-1', 'color-2', 'tone', 'mode', 'font-title', 'font-text', 'font-button', 'font-mono',
			'gradient-1-from', 'gradient-1-to', 'gradient-1-off', 'gradient-2-from', 'gradient-2-to', 'gradient-2-off' ];
		public const array MODES = [ 'auto', 'light', 'dark' ];
		public const array STANDARD = [
			'tone' => 'neutral', 'mode' => 'auto',
			'font-title' => 'system-sans', 'font-text' => 'system-sans', 'font-button' => 'system-sans', 'font-mono' => 'system-mono',
		];

		// The keys of the two gradients: they have no default. A gradient that is not named is the kernel's (the first colour to the second, and the
		// other way round), and effective() names no value for it. -to is a colour or the word transparent, -off the word none
		public const array GRADIENT_KEYS = [ 'gradient-1-from', 'gradient-1-to', 'gradient-1-off', 'gradient-2-from', 'gradient-2-to', 'gradient-2-off' ];

		// The stacks of the system: what the browser has, in the order a page of that kind asks for it
		public const array SYSTEM = [
			'system-sans'		=> 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
			'system-serif'	=> 'Georgia, Cambria, "Times New Roman", Times, serif',
			'system-mono'		=> 'ui-monospace, "SF Mono", Menlo, Consolas, monospace',
		];

		// What follows the name of a font of public/fonts/ in a stack, by what font.json calls its fallback
		private const array FALLBACKS = [
			'sans-serif'	=> 'system-ui, sans-serif',
			'serif'				=> 'Georgia, serif',
			'monospace'		=> 'ui-monospace, monospace',
		];

		// A folder of public/fonts/ is a slug; the name of a family is written in quotes into a stylesheet, so it holds no quote
		private const string SLUG = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D';
		private const int SLUG_LENGTH = 60;
		private const string FAMILY = '/^[A-Za-z0-9][A-Za-z0-9 _-]{0,59}$/D';
		private const string FILE = '/^[a-z0-9][a-z0-9._-]{0,80}\.woff2$/D';
		private const int FACES = 12;
		public const int MAX_FONTS = 50;

		/**
		 *	The value of a key of a gradient as the brand takes it
		 *
		 *	@param		string		$key					One of GRADIENT_KEYS
		 *	@param		mixed			$value
		 *
		 *	@return 	string|null								The value as it is kept, null where the key does not take it
		 */
		private static function _gradient( string $key, mixed $value ): ?string {

			if( str_ends_with( $key, '-off' ) === true )
				return $value === 'none' ? 'none' : null;

			if( str_ends_with( $key, '-to' ) === true && $value === 'transparent' )
				return 'transparent';

			return Palette::color( $value );
		}

		/**
		 *	Whether a text is the name of a folder of public/fonts/ as a file that is written by hand may spell it: a slug, and not longer than a name of a family
		 *
		 *	@param		string		$value
		 *
		 *	@return 	bool
		 */
		private static function _slug( string $value ): bool {
			return strlen( $value ) <= self::SLUG_LENGTH && preg_match( self::SLUG, $value ) === 1;
		}

		/**
		 *	The fonts there are: the system stacks and every folder of public/fonts/ whose font.json is what it should be, the first MAX_FONTS of them
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											slug => [ 'name' => ..., 'stack' => ..., 'system' => bool, 'mono' => bool, 'faces' => [ [ weight, style, file ] ] ]
		 */
		public static function fonts( array &$appData ): array {

			$fonts = [];

			foreach( self::SYSTEM as $slug => $stack )
				$fonts[$slug] = [ 'name' => $slug, 'stack' => $stack, 'system' => true, 'mono' => $slug === 'system-mono', 'faces' => [] ];

			$dir = \Nino\Filesystem::path( $appData, '/fonts' );
			$found = is_dir( $dir ) === true ? glob( $dir. '/*', GLOB_ONLYDIR ) : [];

			$count = 0;

			// The cap counts the folders that are fonts, not the folders there are: a folder that is none takes no place from a font that sorts after it
			foreach( $found === false ? [] : $found as $folder ) {

				$slug = basename( $folder );

				if( self::_slug( $slug ) === true && isset( $fonts[$slug] ) === false && is_link( $folder ) === false && is_array( $font = self::_font( $appData, $slug ) ) === true ) {

					$fonts[$slug] = $font;

					if( ++$count === self::MAX_FONTS )
						break;
				}
			}

			return $fonts;
		}

		/**
		 *	@param		mixed			$weight				400, or '100 900' for a file that carries the weight axis
		 *
		 *	@return 	int|string|null								The weight as it is kept, null where it is none
		 */
		public static function weight( mixed $weight ): int|string|null {

			if( is_int( $weight ) === true )
				return $weight >= 100 && $weight <= 900 ? $weight : null;

			if( is_string( $weight ) === true && preg_match( '/^([1-9]\d*) ([1-9]\d*)$/D', $weight, $axis ) === 1 )
				return (int) $axis[1] >= 100 && (int) $axis[1] < (int) $axis[2] && (int) $axis[2] <= 900 ? (int) $axis[1]. ' '. (int) $axis[2] : null;

			return null;
		}

		/**
		 *	One folder of public/fonts/ as a font: { "name": "Open Sans", "fallback": "sans-serif", "faces": [ { "weight": 400,
		 *	"style": "normal", "file": "open-sans-400.woff2" } ] }, every file there. A weight is a number from 100 to 900, or "100 900"
		 *	for a file that carries the weight axis
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$slug					The folder
		 *
		 *	@return 	array|null								null where the folder is no font
		 */
		private static function _font( array &$appData, string $slug ): ?array {

			$declared = \Nino\Filesystem::getFileContent( $appData, '/fonts/'. $slug. '/font.json', null );

			if( is_array( $declared ) === false || is_string( $declared['name'] ?? null ) === false || preg_match( self::FAMILY, $declared['name'] ) !== 1
				|| isset( self::FALLBACKS[$declared['fallback'] ?? ''] ) === false || is_array( $declared['faces'] ?? null ) === false
				|| array_is_list( $declared['faces'] ) === false || $declared['faces'] === [] || count( $declared['faces'] ) > self::FACES )
				return null;

			$faces = [];

			foreach( $declared['faces'] as $face ) {

				if( is_array( $face ) === false || self::weight( $face['weight'] ?? null ) === null
					|| in_array( $face['style'] ?? '', [ 'normal', 'italic' ], true ) === false || is_string( $face['file'] ?? null ) === false
					|| preg_match( self::FILE, $face['file'] ) !== 1 || is_file( \Nino\Filesystem::path( $appData, '/fonts/'. $slug. '/'. $face['file'] ) ) === false )
					return null;

				$faces[] = [ $face['weight'], $face['style'], $face['file'] ];
			}

			return [ 'name' => $declared['name'], 'stack' => '"'. $declared['name']. '", '. self::FALLBACKS[$declared['fallback']], 'system' => false, 'mono' => $declared['fallback'] === 'monospace', 'faces' => $faces ];
		}

		/**
		 *	Check what a person says of the brand: a flat map of the values that are set, each a value its key takes, in the order of KEYS.
		 *	A value that is not what the key takes is refused, and so is a key the brand has not
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		mixed			$input				{ key: value }, only the keys that are set
		 *	@param		array			$keep					The values as they are stored: a font that is the stored value is taken as it stands, folder or no folder - a font that
		 *																	is not there is the stored value of the project until it is changed, and a request that leaves it alone is no request to change it
		 *
		 *	@return 	array|string							The clean values, or the key that is wrong ('' for an input that is no map)
		 */
		public static function clean( array &$appData, mixed $input, array $keep = [] ): array|string {

			if( is_array( $input ) === false )
				return '';

			foreach( array_keys( $input ) as $key )
				if( in_array( $key, self::KEYS, true ) === false )
					return (string) $key;

			$fonts = null;
			$clean = [];

			foreach( self::KEYS as $key ) {

				if( array_key_exists( $key, $input ) === false )
					continue;

				$value = $input[$key];

				if( str_starts_with( $key, 'font-' ) === true ) {
					$fonts ??= self::fonts( $appData );
					$ok = is_string( $value ) === true && ( isset( $fonts[$value] ) === true || ( ( $keep[$key] ?? null ) === $value && self::_slug( $value ) === true ) );
				}
				else if( $key === 'tone' )
					$ok = is_string( $value ) === true && isset( Palette::TONES[$value] ) === true;
				else if( $key === 'mode' )
					$ok = in_array( $value, self::MODES, true ) === true;
				else if( in_array( $key, self::GRADIENT_KEYS, true ) === true )
					$ok = ( $value = self::_gradient( $key, $value ) ) !== null;
				else
					$ok = ( $value = Palette::color( $value ) ) !== null;

				if( $ok === false )
					return $key;

				$clean[$key] = $value;
			}

			return $clean;
		}

		/**
		 *	The brand as it is stored, read for what it says and not held to what a request may say: every value is looked at for itself, and one that is
		 *	wrong is not set, where the others stay. A font whose folder is gone stays the project's own value (the stylesheet
		 *	draws the stack of the system for it until the folder is back)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		mixed			$input				The values of the brand as the file holds them
		 *
		 *	@return 	array											As clean() answers it, with what is wrong left out
		 */
		public static function read( array &$appData, mixed $input ): array {

			$input = is_array( $input ) === true ? $input : [];
			$brand = [];

			foreach( self::KEYS as $key ) {

				if( array_key_exists( $key, $input ) === false )
					continue;

				$one = self::clean( $appData, [ $key => $input[$key] ], [ $key => $input[$key] ] );

				if( is_array( $one ) === true && $one !== [] )
					$brand[$key] = $one[$key];
			}

			return $brand;
		}

		/**
		 *	What is suggested for the brand, checked: a map of keys to values, each as the brand takes it, or [] for none. The font of a suggestion is
		 *	not looked for - a font may be installed later
		 *
		 *	@param		mixed			$suggestion		The answer of the hook, or any map of suggested values
		 *
		 *	@return 	array|string							The suggestion, or the key that is wrong ('brand' for an answer that is no map)
		 */
		public static function suggestion( mixed $suggestion ): array|string {

			if( is_array( $suggestion ) === false )
				return 'brand';

			$clean = [];

			foreach( $suggestion as $key => $value ) {

				if( in_array( $key, self::KEYS, true ) === false )
					return (string) $key;

				if( str_starts_with( $key, 'font-' ) === true )
					$ok = is_string( $value ) === true && self::_slug( $value ) === true;
				else if( $key === 'tone' )
					$ok = is_string( $value ) === true && isset( Palette::TONES[$value] ) === true;
				else if( $key === 'mode' )
					$ok = in_array( $value, self::MODES, true ) === true;
				else if( in_array( $key, self::GRADIENT_KEYS, true ) === true )
					$ok = ( $value = self::_gradient( $key, $value ) ) !== null;
				else
					$ok = ( $value = Palette::color( $value ) ) !== null;

				if( $ok === false )
					return (string) $key;

				$clean[$key] = $value;
			}

			return $clean;
		}

		/**
		 *	The keys the brand in force says something of: an own value of the project, or a suggestion.
		 *	What it does not name is the reset's and is not written
		 *
		 *	@param		array			$brand				As read() answers it
		 *	@param		array			$suggestion		As suggestion() answers it, [] for none
		 *
		 *	@return 	array											The named keys
		 */
		public static function named( array $brand, array $suggestion ): array {

			return array_values( array_filter( self::KEYS, static fn( string $key ): bool => isset( $brand[$key] ) === true || isset( $suggestion[$key] ) === true ) );
		}

		/**
		 *	Whether there is a palette to work out: the brand names a colour, or a tone that is not the neutral one, and effective() has the first colour (it has not where it is neither named nor given by Nino.css). Otherwise the
		 *	colours of the page are those of the reset, which this feature does not write
		 *
		 *	@param		array			$values				As effective() answers it
		 *	@param		array			$named				As named() answers it
		 *
		 *	@return 	bool
		 */
		public static function colours( array $values, array $named ): bool {

			// The palette is worked out from the first colour; where Nino.css gives none and the brand names none there is nothing to work from
			if( isset( $values['color-1'] ) === false )
				return false;

			return in_array( 'color-1', $named, true ) === true || in_array( 'color-2', $named, true ) === true || ( in_array( 'tone', $named, true ) === true && $values['tone'] !== 'neutral' );
		}

		/**
		 *	The --brand-* tokens of Nino.css, each as the file writes it, the first line of a name where it is written twice
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array<string, string>			Token name => value; [] where the file cannot be read
		 */
		private static function _tokens( array &$appData ): array {

			$css = \Nino\Filesystem::getFileContent( $appData, '/_nino/Nino.css', '' );
			$tokens = [];

			if( is_string( $css ) === true && preg_match_all( '/^\s*(--brand-[a-z0-9-]+):\s*([^;]+);/m', $css, $found, PREG_SET_ORDER ) > 0 )
				foreach( $found as $line )
					$tokens[$line[1]] = $tokens[$line[1]] ?? trim( $line[2] );

			return $tokens;
		}

		/**
		 *	A colour of Nino.css as #rrggbb in lower case, a token it names (var( --brand-x )) followed
		 *
		 *	@param		string		$value
		 *	@param		array			$tokens				As _tokens() answers it
		 *
		 *	@return 	string										'' or what is not a colour where it is none
		 */
		private static function _hex( string $value, array $tokens ): string {

			$value = trim( $value );

			if( preg_match( '/^var\(\s*(--[a-z0-9-]+)\s*\)$/', $value, $var ) === 1 )
				$value = $tokens[$var[1]] ?? '';

			if( preg_match( '/^#([0-9a-fA-F])([0-9a-fA-F])([0-9a-fA-F])$/', $value, $short ) === 1 )
				$value = '#'. $short[1]. $short[1]. $short[2]. $short[2]. $short[3]. $short[3];

			return strtolower( $value );
		}

		/**
		 *	The colours the reset sets, read from Nino.css as a palette - what a page has where the brand names none - and the notice
		 *	that they are the reset's
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											As Palette::make() answers, with 'color-1' and 'color-2'; [] where the file cannot be read
		 */
		public static function reset( array &$appData ): array {

			$tokens = self::_tokens( $appData );
			$hex = static fn( string $value ): string => self::_hex( $value, $tokens );
			$pair = static function( string $token ) use ( &$tokens, $hex ): array {

				preg_match( '/^light-dark\(\s*(.+?)\s*,\s*(.+?)\s*\)$/', $tokens[$token] ?? '', $parts );

				return [ $hex( $parts[1] ?? '' ), $hex( $parts[2] ?? '' ) ];
			};
			$palette = [];
			$roles = [ 'base' => '--brand-ground-base', 'alt' => '--brand-ground-alt', 'tint' => '--brand-ground-tint', 'ink' => '--brand-ink-base', 'quiet' => '--brand-ink-quiet-base', 'line' => '--brand-line-base', 'accent' => '--brand-accent-base', 'on' => '--brand-on-accent-base' ];

			foreach( $roles as $role => $token ) {

				[ $light, $dark ] = $pair( $token );
				$palette['light'][$role] = $light;
				$palette['dark'][$role] = $dark;
			}

			$palette['on-color-1'] = $hex( $tokens['--brand-on-color-1'] ?? '' );
			$palette['on-color-2'] = $hex( $tokens['--brand-on-color-2'] ?? '' );
			$palette['color-1'] = $hex( $tokens['--brand-color-1'] ?? '' );
			$palette['color-2'] = $hex( $tokens['--brand-color-2'] ?? '' );

			foreach( array_merge( array_values( $palette['light'] ), array_values( $palette['dark'] ), [ $palette['on-color-1'], $palette['color-1'], $palette['on-color-2'], $palette['color-2'] ] ) as $color )
				if( Palette::color( $color ) === null )
					return [];

			return $palette;
		}

		/**
		 *	What the page says for each key where nothing else does: the two colours as Nino.css sets them (--brand-color-1 and --brand-color-2) and the words of STANDARD
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											key => value in the order of KEYS; a colour that Nino.css does not give as a colour is not a key - there is no
		 *																			colour of the reset to name, and none is made up
		 */
		public static function defaults( array &$appData ): array {

			$tokens = self::_tokens( $appData );
			$defaults = [];

			foreach( [ 'color-1', 'color-2' ] as $key ) {

				$colour = self::_hex( $tokens['--brand-'. $key] ?? '', $tokens );

				if( Palette::color( $colour ) !== null )
					$defaults[$key] = $colour;
			}

			return $defaults + self::STANDARD;
		}

		/**
		 *	The value of every key: the project's own, else the suggestion, else the default of
		 *	Nino.css (defaults(); a key of a gradient has none) - which for the font of the text and of the buttons is the font of the titles, as it is there, and for the second colour,
		 *	where the first is named and the second is not, the colour that follows the first (derived())
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$brand				As read() answers it
		 *	@param		array			$suggestion		As suggestion() answers it, [] for none
		 *
		 *	@return 	array											key => value; the keys of the gradients only where they are named, and a colour only where it is known: it is the
		 *																			own one, the suggested one or the one Nino.css gives - and where that file gives none (it cannot be read, or has no line
		 *																			for the colour that follows the first), the key is not there and no colour is made up
		 */
		public static function effective( array &$appData, array $brand, array $suggestion ): array {

			$values = [];
			$defaults = self::defaults( $appData );

			foreach( self::KEYS as $key ) {

				// A key of a gradient that is not named has no value: the kernel decides what the gradient is
				if( in_array( $key, self::GRADIENT_KEYS, true ) === true ) {

					if( isset( $brand[$key] ) === true || isset( $suggestion[$key] ) === true )
						$values[$key] = $brand[$key] ?? $suggestion[$key];

					continue;
				}

				$value = $brand[$key] ?? $suggestion[$key] ?? ( in_array( $key, [ 'font-text', 'font-button' ], true ) === true ? $values['font-title'] : ( $defaults[$key] ?? null ) );

				if( $value !== null )
					$values[$key] = $value;
			}

			if( self::follows( self::named( $brand, $suggestion ) ) === true ) {

				$second = self::derived( $appData, $values['color-1'] );

				if( $second === null )
					unset( $values['color-2'] );
				else
					$values['color-2'] = $second;
			}

			return $values;
		}

		/**
		 *	Whether the second colour follows the first: the first is named and the second is not. Then the page has no value of its own for the
		 *	second - Design::css() writes it as initial - and shows the colour the first one gives it (derived())
		 *
		 *	@param		array			$named				As named() answers it
		 *
		 *	@return 	bool
		 */
		public static function follows( array $named ): bool {
			return in_array( 'color-1', $named, true ) === true && in_array( 'color-2', $named, true ) === false;
		}

		/**
		 *	What Nino.css makes of --brand-second-from-1, the second colour where it follows the first: a share of the first colour, in percent, mixed with an ink in sRGB
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array|null								[ 'share' => int, 'ink' => #rrggbb ]; null where the file cannot be read or has no line in this form: a mix is not guessed
		 */
		public static function mix( array &$appData ): ?array {

			$tokens = self::_tokens( $appData );

			if( preg_match( '/^color-mix\(\s*in\s+srgb\s*,\s*var\(\s*--brand-color-1\s*\)\s+(\d{1,3})%\s*,\s*(.+?)\s*\)$/', $tokens['--brand-second-from-1'] ?? '', $mix ) !== 1 )
				return null;

			$ink = self::_hex( $mix[2], $tokens );

			return (int) $mix[1] > 100 || Palette::color( $ink ) === null ? null : [ 'share' => (int) $mix[1], 'ink' => $ink ];
		}

		/**
		 *	The second colour where it follows the first: the mix (mix()) of the first colour with the ink of Nino.css, each channel rounded as the page rounds it, white
		 *	written on it. Measured in Chromium: a button of the tone secondary with --brand-color-1 #9a4b1d and
		 *	--brand-color-2 and --brand-on-color-2 set to initial has the background color(srgb 0.2802 0.1769 0.1239) in the light scheme - this colour,
		 *	#472d20, before it is rounded to eight bits, with the share 35 % and the ink #1b1d21 the file has - and 45 % of that mixed with white in the dark scheme (--brand-second-base)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$color1				#rrggbb
		 *
		 *	@return 	string|null								#rrggbb; null where there is no mix
		 */
		public static function derived( array &$appData, string $color1 ): ?string {

			$mix = self::mix( $appData );

			if( $mix === null || Palette::color( $color1 ) === null )
				return null;

			$channel = static fn( int $at ): string => sprintf( '%02x', intdiv( $mix['share'] * (int) hexdec( substr( $color1, $at, 2 ) ) + ( 100 - $mix['share'] ) * (int) hexdec( substr( $mix['ink'], $at, 2 ) ) + 50, 100 ) );

			return '#'. $channel( 1 ). $channel( 3 ). $channel( 5 );
		}
	}
}

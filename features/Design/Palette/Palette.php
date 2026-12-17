<?php
declare(strict_types=1);
/**
 *	Nino										A compact filesystembased php framework
 *	Modules\Design\Palette	see _nino/Nino/Modules/Modules.php for the
 *													package-level docblock
 *
 *	@package								Dape/Nino
 *	@author									David Perchermeier <mail@dape.io>
 *	@link										https://github.com/dapeio/nino
 */
namespace Nino\Modules\Design {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Modules\Design		The palette of the brand: eight light-dark() pairs and the colour written on each colour,
	 *										worked out of two colours, a tone and the mode of the page
	 *
	 *										The colours are searched, not scaled: the ink, the quiet ink and the accent move in lightness
	 *										(OKLCH, after Bjoern Ottosson) until each holds its contrast against every ground of its mode -
	 *										in the dark mode against the lightest ground a picture under the veil of a section leaves as
	 *										well - and the colour written on a colour is white or black, whichever carries better, which
	 *										is never below the square root of 21. The contrast is that of WCAG 2.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Palette {

		// The tones of the grey: the hue and the chroma of the grounds; the hue of neutral is the one of the first colour
		public const array TONES = [ 'warm' => [ 70, 0.012 ], 'neutral' => [ null, 0.004 ], 'cool' => [ 250, 0.012 ] ];

		// 4.5 : 1 with room for the rounding to eight bits per channel; the ink aims higher
		public const float TARGET = 4.6;
		public const float TARGET_INK = 7.0;

		// A white picture under a veil of .75 black: the lightest ground the writing of the dark mode stands on
		public const string VEIL = '#404040';

		// What a colour of the brand is: six hexadecimal digits
		private const string HEX = '/^#[0-9a-fA-F]{6}$/D';

		/**
		 *	Whether a text is a colour the palette takes, and the colour as it is written down: six digits, lower case
		 *
		 *	@param		mixed			$color
		 *
		 *	@return 	string|null								null where it is none
		 */
		public static function color( mixed $color ): ?string {
			return is_string( $color ) === true && preg_match( self::HEX, $color ) === 1 ? strtolower( $color ) : null;
		}

		/**
		 *	The palette of two colours and a tone
		 *
		 *	@param		string		$color1				The first colour of the brand, #rrggbb
		 *	@param		string		$color2				The second colour, #rrggbb
		 *	@param		string		$tone					warm, neutral or cool
		 *
		 *	@return 	array											'light' and 'dark' => base, alt, tint, ink, quiet, line, accent, on; 'on-color-1', 'on-color-2'
		 */
		public static function make( string $color1, string $color2, string $tone ): array {

			[ $lightness, $chroma, $hue ] = self::_oklch( $color1 );
			[ $toneHue, $toneChroma ] = self::TONES[$tone] ?? self::TONES['neutral'];
			$toneHue ??= $hue;
			$palette = [];

			foreach( [ 'light' => [ 1.0, 0.965, 0.95, 0.24 ], 'dark' => [ 0.19, 0.23, 0.26, 0.93 ] ] as $mode => [ $base, $alt, $tint, $ink ] ) {

				$grounds = [
					'base'	=> self::_color( $base, $mode === 'light' && $tone === 'neutral' ? 0 : $toneChroma, $toneHue ),
					'alt'		=> self::_color( $alt, $toneChroma * 1.5, $toneHue ),
					'tint'	=> self::_color( $tint, min( 0.035, $chroma ), $hue ),
				];
				$stands = $mode === 'light' ? array_values( $grounds ) : array_merge( array_values( $grounds ), [ self::VEIL ] );

				// The accent is the first colour as it is where it can be read on every ground, and its hue in the lightness it takes otherwise
				$accent = self::_solve( $lightness, $chroma, $hue, $stands, self::TARGET, $mode === 'light' );

				$palette[$mode] = $grounds + [
					'ink'			=> self::_solve( $ink, $toneChroma, $toneHue, $stands, self::TARGET_INK, $mode === 'light' ),
					'quiet'		=> self::_solve( $mode === 'light' ? 0.5 : 0.75, $toneChroma, $toneHue, $stands, self::TARGET, $mode === 'light' ),
					'line'		=> self::_color( $mode === 'light' ? 0.86 : 0.36, $toneChroma, $toneHue ),
					'accent'	=> $accent,
					'on'			=> self::on( $accent ),
				];
			}

			$palette['on-color-1'] = self::on( $color1 );
			$palette['on-color-2'] = self::on( $color2 );

			return $palette;
		}

		/**
		 *	The colour that is written on a colour: white or black, whichever has the better contrast
		 *
		 *	@param		string		$color				#rrggbb
		 *
		 *	@return 	string
		 */
		public static function on( string $color ): string {
			return self::contrast( '#ffffff', $color ) >= self::contrast( '#000000', $color ) ? '#ffffff' : '#000000';
		}

		/**
		 *	The contrast of two colours, WCAG 2: from 1 to 21
		 *
		 *	@param		string		$a						#rrggbb
		 *	@param		string		$b						#rrggbb
		 *
		 *	@return 	float
		 */
		public static function contrast( string $a, string $b ): float {

			$x = self::_luminance( $a );
			$y = self::_luminance( $b );

			return ( max( $x, $y ) + 0.05 ) / ( min( $x, $y ) + 0.05 );
		}

		/**
		 *	The end of a gradient moved until the writing on it can be read along the whole of the run
		 *
		 *	The writing is the one of the start (the kernel sets --brand-on-gradient-<n> to the writing of the start colour), so it is the end that gives way and
		 *	not the writing: moving the writing would not help where it holds on the start and fails at the end, and the start is the colour the brand names.
		 *	The run is eleven points, from the start to the end in steps of a tenth. The mix is that of the screen for a linear-gradient() with no colour space
		 *	named: sRGB, on the encoded channels, as eight bits per channel (measured in Chromium, the pixel of each point is the mix within one per channel;
		 *	eleven points are as close as the steps of an eight bit channel and the contrast between two points changes by less than the room TARGET keeps).
		 *	Where the least contrast of the run is under TARGET the lightness of the end (OKLCH) moves in steps of .005 away from the writing, as _solve()
		 *	moves a colour, with the chroma and the hue of the end kept, until it holds; the colour is worked out in OKLCH and the contrast in sRGB.
		 *	Where no end holds, which is where the start does not hold, the end is black or white and the least that is left is told
		 *
		 *	@param		string		$from					The start, #rrggbb
		 *	@param		string		$to						The end, #rrggbb
		 *	@param		string		$on						The writing, #rrggbb: on( $from ) for the gradient of a brand
		 *
		 *	@return 	array											'to' => the end, moved or not, 'on' => the writing, 'adjusted' => whether the end that is answered is another one than the end given,
		 *																			'before' => the least contrast with the end as it was given, 'after' => with the end that is answered
		 */
		public static function gradient( string $from, string $to, string $on ): array {

			$before = self::_least( $from, $to, $on );

			if( $before >= self::TARGET )
				return [ 'to' => $to, 'on' => $on, 'adjusted' => false, 'before' => $before, 'after' => $before ];

			[ $lightness, $chroma, $hue ] = self::_oklch( $to );
			$darker = $on === '#ffffff';
			$end = $darker === true ? '#000000' : '#ffffff';

			for( $l = $lightness; $darker === true ? $l >= 0 : $l <= 1; $l += $darker === true ? -0.005 : 0.005 ) {

				$color = self::_color( $l, $chroma, $hue );

				if( self::_least( $from, $color, $on ) >= self::TARGET ) {
					$end = $color;
					break;
				}
			}

			return [ 'to' => $end, 'on' => $on, 'adjusted' => $end !== $to, 'before' => $before, 'after' => self::_least( $from, $end, $on ) ];
		}

		/**
		 *	The veil of a gradient that ends in nothing: the start colour laid over the ground of the page - base, which is what stands under it - at the
		 *	largest opacity, in whole percent, at which the ink holds TARGET_INK and the quiet ink TARGET on it, for the light page and for the dark one
		 *
		 *	The run goes from the opacity at the start to nothing, so that every opacity below it is passed through and the search stops at the first one that
		 *	does not hold. The opacity is written as the eight bits of an alpha channel, and the contrast is worked out for that byte, composited in sRGB
		 *
		 *	@param		string		$from					The start, #rrggbb
		 *	@param		array			$palette			As make() answers it
		 *
		 *	@return 	array											'light' and 'dark' => [ 'opacity' => percent, 'color' => #rrggbbaa ]
		 */
		public static function veil( string $from, array $palette ): array {

			$veil = [];

			foreach( [ 'light', 'dark' ] as $mode ) {

				$opacity = 0;

				for( $percent = 1; $percent <= 100; $percent++ ) {

					$over = self::_over( $from, $palette[$mode]['base'], self::_alpha( $percent ) );

					if( self::contrast( $palette[$mode]['ink'], $over ) < self::TARGET_INK || self::contrast( $palette[$mode]['quiet'], $over ) < self::TARGET )
						break;

					$opacity = $percent;
				}

				$veil[$mode] = [ 'opacity' => $opacity, 'color' => $from. sprintf( '%02x', self::_alpha( $opacity ) ) ];
			}

			return $veil;
		}

		/**
		 *	Every pair a part reads, with its contrast: the ink, the quiet ink and the accent on each ground of each mode (the
		 *	dark mode on the picture under the veil too), the colour on the accent, the colour on the first colour and the colour on the second one (the
		 *	fill of a button of the weight "second colour" in the light scheme, which the kernel mixes with white in the dark one)
		 *
		 *	@param		array			$palette			As make() answers it
		 *	@param		string		$color1				The first colour, #rrggbb
		 *	@param		string		$color2				The second colour, #rrggbb
		 *
		 *	@return 	array											'<mode> <ink|quiet|accent>/<ground>', '<mode> button', 'primary', 'second' => contrast
		 */
		public static function pairs( array $palette, string $color1, string $color2 ): array {

			$pairs = [];

			foreach( [ 'light', 'dark' ] as $mode ) {

				$grounds = [ 'base' => $palette[$mode]['base'], 'alt' => $palette[$mode]['alt'], 'tint' => $palette[$mode]['tint'] ] + ( $mode === 'dark' ? [ 'picture' => self::VEIL ] : [] );

				foreach( $grounds as $name => $ground )
					foreach( [ 'ink', 'quiet', 'accent' ] as $role )
						$pairs[$mode. ' '. $role. '/'. $name] = self::contrast( $palette[$mode][$role], $ground );

				$pairs[$mode. ' button'] = self::contrast( $palette[$mode]['on'], $palette[$mode]['accent'] );
			}

			$pairs['primary'] = self::contrast( $palette['on-color-1'], $color1 );
			$pairs['second'] = self::contrast( $palette['on-color-2'], $color2 );

			return $pairs;
		}

		private static function _linear( float $c ): float {
			return $c <= 0.04045 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4;
		}

		private static function _gamma( float $c ): float {
			return $c <= 0.0031308 ? 12.92 * $c : 1.055 * $c ** ( 1 / 2.4 ) - 0.055;
		}

		/**
		 *	@return 	array											The three channels of a #rrggbb, 0 to 1
		 */
		private static function _rgb( string $hex ): array {

			$digits = ltrim( $hex, '#' );

			return [ hexdec( substr( $digits, 0, 2 ) ) / 255, hexdec( substr( $digits, 2, 2 ) ) / 255, hexdec( substr( $digits, 4, 2 ) ) / 255 ];
		}

		private static function _hex( array $channels ): string {
			return sprintf( '#%02x%02x%02x', ...array_map( static fn( float $x ): int => (int) round( max( 0, min( 1, $x ) ) * 255 ), $channels ) );
		}

		/**
		 *	@return 	int												The eight bits of the alpha channel of an opacity in whole percent
		 */
		private static function _alpha( int $percent ): int {
			return (int) round( $percent * 255 / 100 );
		}

		/**
		 *	@return 	string										A colour of an alpha channel laid over a ground, composited in sRGB on the encoded channels, as eight bits
		 */
		private static function _over( string $color, string $ground, int $alpha ): string {
			return self::_mix( $ground, $color, $alpha / 255 );
		}

		/**
		 *	@return 	string										The mix of two colours in sRGB on the encoded channels as the screen draws it, as eight bits per channel
		 */
		private static function _mix( string $a, string $b, float $at ): string {

			$x = self::_rgb( $a );
			$y = self::_rgb( $b );

			return self::_hex( [ $x[0] + ( $y[0] - $x[0] ) * $at, $x[1] + ( $y[1] - $x[1] ) * $at, $x[2] + ( $y[2] - $x[2] ) * $at ] );
		}

		/**
		 *	@return 	float											The least contrast of a writing over the eleven points of the run from one colour to another
		 */
		private static function _least( string $from, string $to, string $on ): float {

			$least = INF;

			for( $point = 0; $point <= 10; $point++ )
				$least = min( $least, self::contrast( $on, self::_mix( $from, $to, $point / 10 ) ) );

			return $least;
		}

		private static function _luminance( string $hex ): float {

			[ $r, $g, $b ] = array_map( [ self::class, '_linear' ], self::_rgb( $hex ) );

			return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
		}

		/**
		 *	@return 	array											Lightness, chroma and hue (degrees) of a #rrggbb in OKLCH
		 */
		private static function _oklch( string $hex ): array {

			[ $r, $g, $b ] = array_map( [ self::class, '_linear' ], self::_rgb( $hex ) );

			$l = ( 0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b ) ** ( 1 / 3 );
			$m = ( 0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b ) ** ( 1 / 3 );
			$s = ( 0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b ) ** ( 1 / 3 );
			$a = 1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s;
			$c = 0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s;

			return [ 0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s, sqrt( $a * $a + $c * $c ), fmod( rad2deg( atan2( $c, $a ) ) + 360, 360 ) ];
		}

		/**
		 *	@return 	array											The linear channels of an OKLCH colour, which may lie outside 0 to 1
		 */
		private static function _linearOf( float $lightness, float $chroma, float $hue ): array {

			$a = $chroma * cos( deg2rad( $hue ) );
			$b = $chroma * sin( deg2rad( $hue ) );
			$l = ( $lightness + 0.3963377774 * $a + 0.2158037573 * $b ) ** 3;
			$m = ( $lightness - 0.1055613458 * $a - 0.0638541728 * $b ) ** 3;
			$s = ( $lightness - 0.0894841775 * $a - 1.2914855480 * $b ) ** 3;

			return [ 4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s, -1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s, -0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s ];
		}

		/**
		 *	A colour of the screen: the chroma sinks until the colour can be shown, lightness and hue stay
		 */
		private static function _color( float $lightness, float $chroma, float $hue ): string {

			$clamp = static fn( float $x ): float => max( 0, min( 1, $x ) );

			for( $c = $chroma; $c >= 0; $c -= 0.002 ) {

				$linear = self::_linearOf( $lightness, $c, $hue );

				if( min( $linear ) >= -0.0001 && max( $linear ) <= 1.0001 )
					return self::_hex( array_map( [ self::class, '_gamma' ], array_map( $clamp, $linear ) ) );
			}

			return self::_hex( array_map( [ self::class, '_gamma' ], array_map( $clamp, self::_linearOf( $lightness, 0, $hue ) ) ) );
		}

		/**
		 *	The lightness at which a colour holds its target against every ground: the given one if it does, else the nearest in one
		 *	direction, black or white at the end of it
		 *
		 *	@param		array			$grounds			#rrggbb each
		 *	@param		bool			$darker				Search towards black
		 */
		private static function _solve( float $lightness, float $chroma, float $hue, array $grounds, float $target, bool $darker ): string {

			$holds = static function( string $color ) use ( $grounds, $target ): bool {

				foreach( $grounds as $ground )
					if( self::contrast( $color, $ground ) < $target )
						return false;

				return true;
			};

			$first = self::_color( $lightness, $chroma, $hue );

			if( $holds( $first ) === true )
				return $first;

			for( $l = $lightness; $darker === true ? $l >= 0 : $l <= 1; $l += $darker === true ? -0.005 : 0.005 ) {

				$color = self::_color( $l, $chroma, $hue );

				if( $holds( $color ) === true )
					return $color;
			}

			return $darker === true ? '#000000' : '#ffffff';
		}
	}
}

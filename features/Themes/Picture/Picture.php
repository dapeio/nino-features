<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\Themes\Picture	see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules\Themes {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Modules\Themes		The picture of an own theme: the preview.webp its folder has, which the catalogue shows the theme by. A person gives a screenshot - a PNG, a JPEG or a
	 *										WebP - and the picture is made of it within what the kernel holds a package to: a WebP of at most \Nino\Packages::MAX_PREVIEW bytes and
	 *										\Nino\Blocks::MAX_SIDE pixels on a side. Where this server cannot write a WebP, only a WebP that keeps those limits is taken, as it is
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Picture {

		// The width a screenshot is scaled down to, and the qualities the encoder tries one after the other: the first that fits is the picture. Measured on a 1280 x 900 screenshot: 17 KB at 1200 px
		public const int WIDTH = 1600;
		private const array QUALITIES = [ 82, 72, 62, 52, 42, 32 ];

		// How often the picture is made smaller when even the lowest quality does not fit
		private const int SHRINKS = 3;

		/**
		 *	Whether this server writes a WebP: the library has it and the project has not switched it off, as the kernel asks for it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	bool
		 */
		public static function writes( array &$appData ): bool {
			return ( $appData['/nino/images/webp'] ?? true ) === true && function_exists( 'imagewebp' ) === true && function_exists( 'imagecreatefromstring' ) === true && ( imagetypes() & IMG_WEBP ) !== 0;
		}

		/**
		 *	What a WebP has to be to be the picture of a theme, as \Nino\Packages::check() holds it: the bytes, the type and the pixels
		 *
		 *	@param		string		$bytes
		 *
		 *	@return 	bool
		 */
		public static function fits( string $bytes ): bool {

			$size = strlen( $bytes ) <= \Nino\Packages::MAX_PREVIEW ? \Nino\Images::size( $bytes ) : false;

			return $size !== false && $size['type'] === IMAGETYPE_WEBP && $size['width'] <= \Nino\Blocks::MAX_SIDE && $size['height'] <= \Nino\Blocks::MAX_SIDE;
		}

		/**
		 *	Whether a WebP is an animation: the extended container says so in the second bit of its flags. A picture of a theme is a still image, whether or not this server writes a WebP
		 *
		 *	@param		string		$bytes
		 *
		 *	@return 	bool
		 */
		public static function moves( string $bytes ): bool {
			return strlen( $bytes ) > 20 && substr( $bytes, 8, 4 ) === 'WEBP' && substr( $bytes, 12, 4 ) === 'VP8X' && ( ord( $bytes[20] ) & 0x02 ) !== 0;
		}

		/**
		 *	The picture turned upright as its EXIF orientation says: the kernel hands a handler that renders itself the pixels as they are stored and asks it to apply the orientation
		 *	(\Nino\Images, the payload of the render hook); the kernel does the turning in a private method, so it is done here the way it does it
		 *
		 *	@param		\GdImage		$image
		 *	@param		int				$orientation	1 to 8
		 *
		 *	@return 	\GdImage|false
		 */
		private static function _upright( \GdImage $image, int $orientation ): \GdImage|false {

			$angle = match( $orientation ) { 3 => 180, 5, 6, 7 => -90, 8 => 90, default => 0 };
			$flip = match( $orientation ) { 2, 5 => IMG_FLIP_HORIZONTAL, 4, 7 => IMG_FLIP_VERTICAL, default => 0 };

			if( $angle !== 0 ) {

				$image = imagerotate( $image, $angle, 0 );

				if( $image === false )
					return false;
			}

			if( $flip !== 0 )
				imageflip( $image, $flip );

			return $image;
		}

		/**
		 *	The bytes of an uploaded file, read - after their size is looked at: a file above what the kernel takes is refused before a byte of it is in memory. Measured: with a limit of
		 *	upload that lets 150 MB through and memory_limit 128M, reading first was a fatal error of the memory, a 500, where the answer is 400 image_too_large
		 *
		 *	@param		string		$tmp					Where php put the file
		 *
		 *	@return 	array											'bytes' => the file; or 'failure' => [ status, message, code, params ]
		 */
		public static function read( string $tmp ): array {

			$size = (int) @filesize( $tmp );

			if( $size > \Nino\Images::MAX_UPLOAD_BYTES )
				return [ 'failure' => [ 400, 'the picture is refused: image_too_large', 'image_too_large', [ \Nino\Images::MAX_UPLOAD_BYTES / 1048576 ] ] ];

			return [ 'bytes' => (string) @file_get_contents( $tmp ) ];
		}

		/**
		 *	The picture of a theme made of the bytes somebody gave
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$bytes				The uploaded file
		 *
		 *	@return 	array											'webp' => the bytes of the picture; or 'failure' => [ status, message, code, params ]
		 */
		public static function make( array &$appData, string $bytes ): array {

			if( $bytes === '' )
				return [ 'failure' => [ 400, 'the file is empty', 'themes_picture_empty', [] ] ];

			// The checks of the kernel come first, as they come before anything it does with an upload: the bytes and the pixels, from the header and before the picture is decoded - a source
			// of 20 million pixels, the most the kernel takes, is a buffer of 80 MB that the memory limit of php does not count: a screenshot of a whole page, 1600 x 12000, is 19.2 million
			$refused = \Nino\Images::reject( $bytes );

			if( $refused !== null && $refused['code'] !== 'image_type' )
				return [ 'failure' => [ 400, 'the picture is refused: '. $refused['code'], $refused['code'], $refused['params'] ] ];

			$size = $refused === null ? \Nino\Images::size( $bytes ) : false;

			if( $size === false || in_array( $size['type'], [ IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP ], true ) === false )
				return [ 'failure' => [ 400, 'the file is no PNG, JPEG or WebP', 'themes_picture_type', [] ] ];

			// A picture that moves is none, whether or not this server writes a WebP
			if( $size['type'] === IMAGETYPE_WEBP && self::moves( $bytes ) === true )
				return [ 'failure' => [ 400, 'the picture is an animation', 'themes_picture_moving', [] ] ];

			// A still WebP that keeps the limits is taken as it is: it is the picture the person made
			if( $size['type'] === IMAGETYPE_WEBP && self::fits( $bytes ) === true )
				return [ 'webp' => $bytes ];

			if( self::writes( $appData ) === false ) {

				return [ 'failure' => [ 400, 'this server writes no WebP and the file is none that is held to the limits of a picture', 'themes_picture_webp', [ intdiv( \Nino\Packages::MAX_PREVIEW, 1024 ), \Nino\Blocks::MAX_SIDE ] ] ];
			}

			$source = @imagecreatefromstring( $bytes );

			if( $source === false )
				return [ 'failure' => [ 400, 'the picture cannot be read', 'themes_picture_decode', [] ] ];

			// A photograph is stored as the sensor saw it and carries the turn that makes it upright
			if( $size['orientation'] > 1 ) {

				$source = self::_upright( $source, $size['orientation'] );

				if( $source === false )
					return [ 'failure' => [ 400, 'the picture cannot be read', 'themes_picture_decode', [] ] ];
			}

			$width = imagesx( $source );
			$height = imagesy( $source );

			// At most as wide as WIDTH, and no side above what the kernel holds a picture to - a screenshot of a whole page is taller than it is wide
			$scale = min( 1.0, self::WIDTH / $width, \Nino\Blocks::MAX_SIDE / $height );
			$webp = '';

			for( $shrink = 0; $shrink <= self::SHRINKS; $shrink++ ) {

				$wide = max( 1, (int) round( $width * $scale ) );
				$high = max( 1, (int) round( $height * $scale ) );
				$canvas = imagecreatetruecolor( $wide, $high );

				if( $canvas === false )
					return [ 'failure' => [ 500, 'the picture could not be made', 'themes_picture_decode', [] ] ];

				// A screenshot with a see-through corner keeps it
				imagealphablending( $canvas, false );
				imagesavealpha( $canvas, true );
				imagefill( $canvas, 0, 0, (int) imagecolorallocatealpha( $canvas, 0, 0, 0, 127 ) );
				imagecopyresampled( $canvas, $source, 0, 0, 0, 0, $wide, $high, $width, $height );

				foreach( self::QUALITIES as $quality ) {

					ob_start();
					imagewebp( $canvas, null, $quality );
					$webp = (string) ob_get_clean();

					if( $webp !== '' && self::fits( $webp ) === true )
						break 2;

					$webp = '';
				}

				$scale *= 0.75;
			}

			if( $webp === '' )
				return [ 'failure' => [ 400, 'the picture does not fit in '. \Nino\Packages::MAX_PREVIEW. ' bytes', 'themes_picture_fit', [ intdiv( \Nino\Packages::MAX_PREVIEW, 1024 ) ] ] ];

			return [ 'webp' => $webp ];
		}
	}
}

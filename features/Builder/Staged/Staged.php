<?php
declare(strict_types=1);

namespace Nino\Modules\Builder {

	// The pictures a person chose for the places of a block of the project and has not saved yet. A picture is checked and made anew by the kernel, written under a name of its own into
	// data/.preview/builder-picture/ and noted in the session of the one who made it, with the block it was for and until when. Only that session reads it, for that block only - the
	// session's note is what holds a file to its block, and a name in a request is never a path. Whoever saves the block (see Admin::apiPicture() for the actions) gives the file to the
	// block with read() and lets go of it with letGo(); what nobody takes is gone within an hour (sweep())
	class Staged {

		// Where the session keeps what it put aside: token => [ the block it was for, until when ]
		private const string SESSION = 'nino_builder_pictures';

		// How long a file stays, in seconds
		private const int TTL = 3600;

		// The name of a file that was put aside: 32 hex digits and the kind of the picture
		public const string TOKEN = '/^[a-f0-9]{32}\.(?:svg|webp|png|jpg)$/D';

		/**
		 *	The folder the files are in
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	string										With its closing slash
		 */
		public static function dir( array &$appData ): string {
			return (string) ( $appData['./nino/filesystem/contentpath'] ?? '' ). '/data/.preview/builder-picture/';
		}

		/**
		 *	Put a picture aside for a block: the bytes are written under a name of their own and noted for this session
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The block the picture is for
		 *	@param		string		$bytes				A picture the kernel made or a svg it cleaned
		 *	@param		string		$kind					svg, webp, png or jpg
		 *
		 *	@return 	string|null								The name of the file; null where it could not be written
		 */
		public static function put( array &$appData, string $key, string $bytes, string $kind ): ?string {

			$dir = self::dir( $appData );
			$token = bin2hex( random_bytes( 16 ) ). '.'. $kind;

			if( ( is_dir( $dir ) === false && @mkdir( $dir, 0755, true ) === false && is_dir( $dir ) === false ) || file_put_contents( $dir. $token, $bytes ) === false )
				return null;

			$_SESSION[self::SESSION][$token] = [ 'key' => $key, 'until' => time() + self::TTL ];

			return $token;
		}

		/**
		 *	Whether this session put a file aside for this block
		 *
		 *	@param		string		$key					The block
		 *	@param		string		$token				The name of the file
		 *
		 *	@return 	bool
		 */
		public static function holds( string $key, string $token ): bool {
			return preg_match( self::TOKEN, $token ) === 1 && ( $_SESSION[self::SESSION][$token]['key'] ?? null ) === $key;
		}

		/**
		 *	The bytes of a file that was put aside - the caller asked holds() first, which says whose it is
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$token				The name of the file
		 *
		 *	@return 	string|null								null where the file is gone
		 */
		public static function read( array &$appData, string $token ): ?string {

			if( preg_match( self::TOKEN, $token ) !== 1 )
				return null;

			$bytes = @file_get_contents( self::dir( $appData ). $token );

			return is_string( $bytes ) === true ? $bytes : null;
		}

		/**
		 *	A file that was put aside is let go of: the file and the session's note of it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$token				The name of the file
		 *
		 *	@return 	void
		 */
		public static function letGo( array &$appData, string $token ): void {

			unset( $_SESSION[self::SESSION][$token] );

			if( preg_match( self::TOKEN, $token ) === 1 )
				@unlink( self::dir( $appData ). $token );
		}

		/**
		 *	What was put aside and is old goes: the notes of the session that ran out, and the files of any session that nobody asked for in an hour
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		public static function sweep( array &$appData ): void {

			foreach( (array) ( $_SESSION[self::SESSION] ?? [] ) as $token => $note )
				if( is_array( $note ) === false || (int) ( $note['until'] ?? 0 ) < time() )
					self::letGo( $appData, (string) $token );

			foreach( (array) glob( self::dir( $appData ). '*' ) as $old )
				if( is_file( $old ) === true && filemtime( $old ) < time() - self::TTL )
					@unlink( $old );
		}
	}
}

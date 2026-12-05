<?php
declare(strict_types=1);
/**
 *	Nino									A compact filesystembased php framework
 *	Modules\Theme\Staging	see _nino/Nino/Modules/Modules.php for the
 *												package-level docblock
 *
 *	@package							Dape/Nino
 *	@author								David Perchermeier <mail@dape.io>
 *	@link									https://github.com/dapeio/nino
 */
namespace Nino\Modules\Theme {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Modules\Theme			The file of a theme that somebody sent and is shown before it is kept: held for the session and the account that sent it, for a quarter of an hour
	 *
	 *										The archive is written to a file below the data of the theme - a name that begins with a dot, which no list shows - and nothing else: the session holds
	 *										the name of the stage (a number nobody can guess), the hash of the bytes, the account and the time it is held until, so that the session file of an account does
	 *										not carry up to 16 MiB for a quarter of an hour. One file is held for a session at a time; a new one lets go of the one before. The bytes are read from
	 *										the file when they are asked for, held to their hash and to the account, and are read and checked once more by whoever keeps them (Theme::read(), Theme::keep()): what
	 *										the request says of the file is its name and the choice of what to do with its key, nothing of its content. A file of a request that never came back - the preview was left,
	 *										the session ended, the request was killed - is removed by sweep(), which every action that stages, drops or stores asks for first.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Staging {

		// How long a file is held for the one who is shown what is in it, and the key of the session it is held under
		public const int HOLD = 900;
		public const string SESSION = 'nino-theme-staging';

		// The name of a stage below the data of the theme, and what it is made of
		private const string NAME = '/^\.upload-([0-9a-f]{32})\.tgz$/D';

		/**
		 *	Hold the bytes of an archive that was sent: for this session and this account, under a name that is made here. The one that was held before is let go of
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$bytes				The .tar.gz
		 *
		 *	@return 	array											'problem' => null, or stage (the file cannot be written, or nobody is signed in); 'id' => the name, 'seconds' => how long it is held
		 */
		public static function hold( array &$appData, string $bytes ): array {

			$answer = [ 'problem' => null, 'id' => '', 'seconds' => self::HOLD ];
			$account = self::_account( $appData );

			self::sweep( $appData );
			self::release( $appData );

			$dir = self::_dir( $appData );
			$id = bin2hex( random_bytes( 16 ) );

			if( $account === '' || ( is_dir( $dir ) === false && @mkdir( $dir, 0755, true ) === false && is_dir( $dir ) === false ) || @file_put_contents( $dir. '/.upload-'. $id. '.tgz', $bytes ) !== strlen( $bytes ) ) {

				@unlink( $dir. '/.upload-'. $id. '.tgz' );

				return [ 'problem' => [ 'code' => 'stage', 'path' => '', 'params' => [] ] ] + $answer;
			}

			$_SESSION[self::SESSION] = [ 'id' => $id, 'sum' => hash( 'sha256', $bytes ), 'account' => $account, 'until' => time() + self::HOLD ];

			return [ 'id' => $id ] + $answer;
		}

		/**
		 *	The bytes that are held under a name, for the session and the account that hold them and while they are held. A file that is not the bytes the session has the hash of is removed
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id						The name
		 *
		 *	@return 	string|null								The bytes; null where nothing is held under the name for this session and this account
		 */
		public static function held( array &$appData, string $id ): ?string {

			$held = self::_record( $appData, $id );

			if( $held === null )
				return null;

			$file = self::_dir( $appData ). '/.upload-'. $held['id']. '.tgz';
			$bytes = is_file( $file ) === true && is_link( $file ) === false && (int) filesize( $file ) <= \Nino\Catalogue::ARCHIVE_BYTES[\Nino\Packages::THEME] ? @file_get_contents( $file ) : false;

			// What lies in the stage is what the session saw: the hash is the one it holds, or the file is of no use to anybody
			if( is_string( $bytes ) === false || hash_equals( (string) $held['sum'], hash( 'sha256', $bytes ) ) === false ) {

				self::release( $appData, $held['id'] );

				return null;
			}

			return $bytes;
		}

		/**
		 *	Let go of what is held: it was kept, or it is not wanted. With a name, only that one, and only for the account that holds it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id						The name; '' for what the session holds
		 *
		 *	@return 	void
		 */
		public static function release( array &$appData, string $id = '' ): void {

			$held = $_SESSION[self::SESSION] ?? null;

			if( is_array( $held ) === false || is_string( $held['id'] ?? null ) === false || preg_match( '/^[0-9a-f]{32}$/D', $held['id'] ) !== 1 )
				return;

			if( $id !== '' && ( hash_equals( $held['id'], $id ) === false || self::_record( $appData, $id ) === null ) )
				return;

			@unlink( self::_dir( $appData ). '/.upload-'. $held['id']. '.tgz' );
			unset( $_SESSION[self::SESSION] );
		}

		/**
		 *	Remove what no one asks for any more: the file of a session whose time is out, and a stage of any session that is older than the time a file is held - a request that was killed, a
		 *	session that ended
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		public static function sweep( array &$appData ): void {

			$held = $_SESSION[self::SESSION] ?? null;

			if( $held !== null && ( is_array( $held ) === false || (int) ( $held['until'] ?? 0 ) < time() ) )
				self::release( $appData );

			$dir = self::_dir( $appData );

			foreach( is_dir( $dir ) === true ? (array) scandir( $dir ) : [] as $name )
				if( is_string( $name ) === true && preg_match( self::NAME, $name ) === 1 && is_link( $dir. '/'. $name ) === false && (int) @filemtime( $dir. '/'. $name ) < time() - self::HOLD )
					@unlink( $dir. '/'. $name );
		}

		/**
		 *	What the session holds, where it is the name that is asked for, for the account that is signed in and not out of time
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$id
		 *
		 *	@return 	array|null								[ 'id', 'sum', 'account', 'until' ]
		 */
		private static function _record( array &$appData, string $id ): ?array {

			$held = $_SESSION[self::SESSION] ?? null;

			if( is_array( $held ) === false || is_string( $held['id'] ?? null ) === false || is_string( $held['sum'] ?? null ) === false || is_string( $held['account'] ?? null ) === false
				|| preg_match( '/^[0-9a-f]{32}$/D', $held['id'] ) !== 1 || hash_equals( $held['id'], $id ) === false || (int) ( $held['until'] ?? 0 ) < time() )
				return null;

			// Another account in the same session is not the one who was shown the file
			$account = self::_account( $appData );

			return $account !== '' && hash_equals( $held['account'], $account ) === true ? $held : null;
		}

		/**
		 *	The account that is signed in, as the hold names it
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										'' where nobody is
		 */
		private static function _account( array &$appData ): string {

			$user = \Nino\Auth::getCurrentUser( $appData );

			return $user === false ? '' : (string) ( $user['mail'] ?? '' );
		}

		/**
		 *	The folder the stages are in: the data of the theme
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										Absolute
		 */
		private static function _dir( array &$appData ): string {
			return \Nino\Filesystem::path( $appData, \Nino\Modules\Theme::DIR );
		}
	}
}

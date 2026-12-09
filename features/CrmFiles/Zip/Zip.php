<?php
declare(strict_types=1);

namespace Nino\Modules\CrmFiles {

	use Nino\Modules\Crm\Surface\Texts;
	use Nino\Modules\Files;
	use Nino\Modules\Files\Store;

	/**
	 *	Zip		The files of a choice as one ZIP: GET /crm/files.zip?ids=<id>,<id> (each as <number of the client>/<folder>/<name>) and GET /crm/uploads.zip?ids=<id>,<id> (each as <number>/<name>; only files of upload folders).
	 *						A session first (401), the permission of the CRM and that of the panel of Files (403), the index of Files that can be read (503) and ZipArchive there (409), a choice of one to MAX_FILES ids (400); then every id has to be
	 *						a file in a folder of a client whose bytes are there (404 for the first that is not - for an id that is none, a file nobody has and a file that is no client's alike -, 410 for one that was removed) - and only then
	 *						the ZIP is made, and a ZIP is made of what the disk has room for (507 where the files, which are stored and not compressed, would not fit).
	 *
	 *						WHAT IS TOUCHED. The ZIP is made of paths the index of Files gives for ids that were looked at - bytes below the folder of Files, never a link -, with nothing else: pack() takes a list of paths and names and opens
	 *						no database, reads none, and knows no client; everything that needs the database (who the client of a folder is, what its number is) is asked before, in the answer of packable(). A ZIP lives in /data/crm-zip
	 *						for the length of the request: it is the file the kernel streams, and it is taken away when the request ends (a shutdown function, which a killed process does not run) - and so are the files libzip leaves
	 *						beside a ZIP it could not finish, at once where pack() fails. What a killed request leaves is taken away by the next ZIP that is asked for, once it is older than an hour. A ZIP never holds more in memory than libzip's
	 *						bookkeeping: the bytes of a file are read from the disk when the ZIP is closed, piece by piece.
	 *
	 *	@package						Dape/Nino
	 */
	class Zip {

		/**	A choice of more files than this is refused: the ids are the query of a link	*/
		public const int MAX_FILES = 400;

		/**	A ZIP of more bytes than this is said to be large by the screen; it is made all the same	*/
		public const int LARGE = 2147483648;

		/**	Where the ZIPs are made below /data, and how long one that a request left behind stays	*/
		public const string DIRECTORY = '/data/crm-zip';
		public const int STALE = 3600;

		/**	What a ZIP of the files, one of the uploads and the one of the final files of a project are called	*/
		public const string FILES = 'files';
		public const string UPLOADS = 'uploads';
		public const string FINAL = 'final';

		// The most characters of the name of a folder in a ZIP
		private const int ENTRY = 80;

		// What the package keeps for the request: the ZIPs that are to go when it ends, and whether the function that removes them is registered
		private const string PENDING = './crm-files/zip/pending';
		private const string REGISTERED = './crm-files/zip/registered';

		// What a ZIP needs besides the bytes of its files: the headers of its entries and its end, at most, for each file
		private const int HEADER = 1024;

		/**
		 *	Whether ZipArchive is there
		 *
		 *	@return 	bool
		 */
		public static function available(): bool {

			return class_exists( '\ZipArchive' ) === true;
		}

		/**
		 *	The files a ZIP is made of: a list of one to MAX_FILES ids of files in folders of clients whose bytes are there, each once. The database is asked here and nowhere later
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$asked				The ids, as they were sent
		 *	@param		bool			$uploads			Only the files of upload folders
		 *
		 *	@return 	array|string							Each with file, number (the entry's directory) and path; or why not: ids (400), unknown (404), gone (410)
		 */
		public static function packable( array &$appData, array $asked, bool $uploads = false ): array|string {

			$ids = [];

			foreach( $asked as $id )
				if( is_string( $id ) === false || preg_match( Store::ID, $id ) !== 1 )
					return 'ids';
				elseif( in_array( $id, $ids, true ) === false )
					$ids[] = $id;

			if( $ids === [] || count( $ids ) > self::MAX_FILES )
				return 'ids';

			$files = [];

			foreach( $ids as $id ) {

				$found = Scope::fileOf( $appData, $id );

				if( $found === null || ( $uploads === true && $found[1]['upload'] !== true ) )
					return 'unknown';

				if( isset( $found[0]['gone'] ) === true )
					return 'gone';

				$path = Files::path( $appData, $id );

				if( $path === null || is_link( $path ) === true )
					return 'unknown';

				$files[] = [ 'file' => $found[0], 'number' => (string) $found[2]['number']. ( $uploads === true ? '' : '/'. self::entryName( $found[1] ) ), 'path' => $path ];
			}

			return $files;
		}

		/**
		 *	The name of a folder as a directory of a ZIP: no slash, no control character and none of the signs a file system keeps for itself, no dot or blank at its start or end, at most ENTRY characters - so that nothing in a ZIP
		 *	reaches out of the directory it is unpacked into; a folder with no such name is called by its id
		 *
		 *	@param		array 		$folder				With its id and name
		 *
		 *	@return 	string
		 */
		public static function entryName( array $folder ): string {

			$name = (string) preg_replace( '/\p{Cf}+/u', '', Store::cleanFolder( (string) $folder['name'] ) );
			$name = (string) preg_replace( '/[\x00-\x1f\x7f\/\\\\:*?"<>|]+/u', '-', $name );
			$name = trim( mb_substr( trim( $name, " .-\t" ), 0, self::ENTRY, 'UTF-8' ), " .-\t" );

			return $name === '' ? (string) $folder['id'] : $name;
		}

		/**
		 *	The bytes the files of a ZIP are, and what the ZIP takes of the disk at the most
		 *
		 *	@param		array 		$files				As packable() has them
		 *
		 *	@return 	array											bytes (of the files) and need (of the ZIP: stored, so as large as the files and a header each)
		 */
		public static function weigh( array $files ): array {

			$bytes = array_sum( array_map( static fn( array $one ): int => (int) $one['file']['size'], $files ) );

			return [ 'bytes' => $bytes, 'need' => $bytes + count( $files ) * self::HEADER ];
		}

		/**
		 *	The ZIP of the files: each as <number>/<name>, a name that is there already made unique with -2, -3 ... before its extension, whatever the case - a file system that does not tell A.wav from a.wav must not take one for the
		 *	other. Stored without compression: what is uploaded is audio, video, images and archives already. Opens no database
		 *
		 *	@param		array 		$files				Each with file (the entry of Files), number (the directory) and path (the bytes)
		 *	@param		string		$target				The path of the ZIP to make
		 *
		 *	@return 	bool											Whether the ZIP is there, whole; on false nothing of it is left
		 */
		public static function pack( array $files, string $target ): bool {

			$zip = new \ZipArchive();

			if( $zip->open( $target, \ZipArchive::CREATE | \ZipArchive::OVERWRITE ) !== true )
				return self::drop( $target );

			$taken = [];

			foreach( $files as $one ) {

				[ $name ] = Store::cleanName( (string) $one['file']['name'] );
				$name = $name !== '' ? $name : $one['file']['id']. '.'. $one['file']['ext'];
				$dot = (int) strrpos( $name, '.' );
				$base = $dot > 0 ? substr( $name, 0, $dot ) : $name;
				$ext = $dot > 0 ? substr( $name, $dot ) : '';
				$entry = $one['number']. '/'. $name;
				$count = 1;

				while( isset( $taken[mb_strtolower( $entry )] ) === true )
					$entry = $one['number']. '/'. $base. '-'. ++$count. $ext;

				$taken[mb_strtolower( $entry )] = true;

				// A file that is gone since it was looked at, or is a link now, is no file of the ZIP: the ZIP is not made, and says nothing in the log of PHP
				if( is_file( $one['path'] ) === false || is_link( $one['path'] ) === true || $zip->addFile( $one['path'], $entry ) === false || $zip->setCompressionName( $entry, \ZipArchive::CM_STORE ) === false ) {
					@$zip->close();

					return self::drop( $target );
				}
			}

			// libzip makes the ZIP at close(), reading the files then: where that fails - the disk is full, a file went - it leaves a half ZIP and a file of its own beside it
			if( @$zip->close() === false || is_file( $target ) === false )
				return self::drop( $target );

			return true;
		}

		/**
		 *	Take away a ZIP that was not made whole, and what libzip left beside it
		 *
		 *	@param		string		$target
		 *
		 *	@return 	bool											false
		 */
		private static function drop( string $target ): bool {

			foreach( array_merge( [ $target ], glob( $target. '.*' ) ?: [] ) as $path )
				if( is_file( $path ) === true || is_link( $path ) === true )
					@unlink( $path );

			return false;
		}

		/**
		 *	Make the ZIP of the files and set the answer to it: the file the kernel streams, as an attachment that no cache keeps and a browser does not sniff
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		array 		$files				As packable() has them
		 *	@param		string		$name					uploads, files or final
		 *	@param		bool			$record				Whether the owner's logbook of the API says the download: the ZIP of the owner is told, the one a customer takes of its own project is no act of the owner
		 *
		 *	@return 	void
		 */
		public static function send( array &$appData, array &$request, array $files, string $name, bool $record = true ): void {

			self::sweep( $appData );

			$directory = \Nino\Filesystem::path( $appData, self::DIRECTORY );

			if( is_dir( $directory ) === false && @mkdir( $directory, 0755, true ) === false && is_dir( $directory ) === false ) {
				self::answer( $request, 500, Texts::word( $appData, 'files.zip-failed' ) );

				return;
			}

			$free = \Nino\Backup::freeSpace( $appData, $directory );

			if( $free !== null && self::weigh( $files )['need'] > $free ) {
				self::answer( $request, 507, Texts::word( $appData, 'files.zip-room' ) );

				return;
			}

			$target = $directory. '/'. $name. '-'. bin2hex( random_bytes( 8 ) ). '.zip';

			self::remember( $appData, $target );

			if( self::pack( $files, $target ) === false ) {
				self::cleanup( $appData );
				self::answer( $request, 500, Texts::word( $appData, 'files.zip-failed' ) );

				return;
			}

			$request['/nino/http/response']['file'] = $target;
			$request['/nino/http/response']['header']['Content-Type'] = 'application/zip';
			$request['/nino/http/response']['header']['Content-Disposition'] = Files::disposition( $name. '-'. date( 'Y-m-d' ). '.zip', false );
			$request['/nino/http/response']['header']['Cache-Control'] = 'private, no-store';
			$request['/nino/http/response']['header']['X-Content-Type-Options'] = 'nosniff';

			if( $record === true )
				\Nino\Modules\Crm\Api::record( $appData, 'Downloaded '. count( $files ). ' '. ( $name === self::UPLOADS ? 'uploaded ' : '' ). ( count( $files ) === 1 ? 'file' : 'files' ). ' of the clients as a zip' );
		}

		/**
		 *	A plain-text answer that is no file
		 *
		 *	@param		array 		&$request
		 *	@param		int				$status
		 *	@param		string		$body
		 *
		 *	@return 	void
		 */
		public static function answer( array &$request, int $status, string $body ): void {

			$request['/nino/http/response']['statusCode'] = $status;
			$request['/nino/http/response']['body'] = $body;
			$request['/nino/http/response']['header']['Content-Type'] = 'text/plain; charset=utf-8';
			$request['/nino/http/response']['header']['Cache-Control'] = 'no-store';
		}

		/**
		 *	GET /crm/files.zip and GET /crm/uploads.zip. A database that another process holds for longer than the core waits is the 503 with the sentence of crm_busy and Retry-After; any other failure of the database is the 503 with the sentence of crm_database
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callback( array &$appData, array &$request ): void {

			$user = \Nino\Auth::getCurrentUser( $appData );

			if( $user === false ) {
				self::answer( $request, 401, Texts::word( $appData, 'files.session' ) );

				return;
			}

			if( \Nino\Auth::checkPermission( $appData, \Nino\Modules\Crm::MANAGE_PERM ) === false || \Nino\Auth::checkPermission( $appData, Files::MANAGE_PERM ) === false ) {
				self::answer( $request, 403, Texts::word( $appData, 'error.forbidden' ) );

				return;
			}

			$uploads = str_ends_with( (string) ( $request['/nino/http/request']['uri'] ?? '' ), '/uploads.zip' ) === true;

			if( Scope::state( $appData ) === 'unreadable' ) {
				self::answer( $request, 503, Texts::word( $appData, 'files.zip-index' ) );

				return;
			}

			if( self::available() === false ) {
				self::answer( $request, 409, Texts::word( $appData, 'files.zip-off' ) );

				return;
			}

			$query = $request['/nino/http/request']['query'] ?? [];
			$asked = is_array( $query ) === true && is_string( $query['ids'] ?? null ) === true ? explode( ',', $query['ids'] ) : [];

			try {
				$files = self::packable( $appData, $asked, $uploads );
			}
			catch( \PDOException $e ) {

				// A database that another process holds is busy, with the time to wait as the actions of the page say it; any other failure of the database is the one it was
				if( \Nino\Modules\Crm\Db::occupied( $e ) === true ) {
					self::answer( $request, 503, Texts::word( $appData, 'error.crm_busy' ) );
					$request['/nino/http/response']['header']['Retry-After'] = '5';

					return;
				}

				self::answer( $request, 503, Texts::word( $appData, 'error.crm_database' ) );

				return;
			}

			if( is_string( $files ) === true ) {
				self::answer( $request, [ 'ids' => 400, 'unknown' => 404, 'gone' => 410 ][$files] ?? 500, sprintf( Texts::word( $appData, 'files.zip-'. $files ), self::MAX_FILES ) );

				return;
			}

			self::send( $appData, $request, $files, $uploads === true ? self::UPLOADS : self::FILES );
		}

		/**
		 *	Remove the ZIPs of this package - and the files libzip leaves beside an unfinished one - that a request left behind and that are older than STALE: the next ZIP that is asked for does it, so that nothing runs on a timer
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	int												How many went
		 */
		public static function sweep( array &$appData ): int {

			$gone = 0;
			$directory = \Nino\Filesystem::path( $appData, self::DIRECTORY );

			foreach( self::found( $directory, [ 'files', 'uploads', 'final' ] ) as $zip )
				if( is_file( $zip ) === true && (int) @filemtime( $zip ) < time() - self::STALE && @unlink( $zip ) === true )
					$gone++;

			return $gone;
		}

		/**
		 *	The ZIPs of these kinds in a directory, whole and as the files libzip leaves beside a ZIP (<kind>-*.zip.*). One pattern for each: the glob of musl, where Nino runs, knows no braces -
		 *	the flag for braces is a constant of the glibc alone, and PHP on musl stops at it with "Undefined constant"
		 *
		 *	@param		string		$directory
		 *	@param		array 		$kinds
		 *
		 *	@return 	array											The paths
		 */
		public static function found( string $directory, array $kinds ): array {

			$paths = [];

			foreach( $kinds as $kind )
				foreach( [ '.zip', '.zip.*' ] as $end )
					$paths = array_merge( $paths, glob( $directory. '/'. $kind. '-*'. $end ) ?: [] );

			return $paths;
		}

		/**
		 *	Remove the ZIPs of this request: what the shutdown function does once the response is sent
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	int												How many files went
		 */
		public static function cleanup( array &$appData ): int {

			$gone = 0;

			foreach( (array) ( $appData[self::PENDING] ?? [] ) as $path )
				if( is_string( $path ) === true )
					foreach( array_merge( [ $path ], glob( $path. '.*' ) ?: [] ) as $one )
						if( ( is_file( $one ) === true || is_link( $one ) === true ) && @unlink( $one ) === true )
							$gone++;

			$appData[self::PENDING] = [];

			return $gone;
		}

		/**
		 *	A ZIP that is to be removed when the request ends
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$path
		 *
		 *	@return 	void
		 */
		private static function remember( array &$appData, string $path ): void {

			$appData[self::PENDING][] = $path;

			if( ( $appData[self::REGISTERED] ?? false ) === false ) {
				$appData[self::REGISTERED] = true;
				register_shutdown_function( static function() use ( &$appData ): void {
					self::cleanup( $appData );
				} );
			}
		}
	}
}

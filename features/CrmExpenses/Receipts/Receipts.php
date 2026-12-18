<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExpenses {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Surface\Texts;

	/**
	 *	Receipts		The files that belong to an entry, as bytes on the disk: what an upload is recognised as, how a file is written and gets its name, where it lies, and the route that hands it out. The rows are written by Entries
	 *							(addFile(), removeFile(), remove()), which hold the order of the writes; nothing here knows a request but the route.
	 *
	 *							WHERE A FILE LIES: /data/crm/receipts/<year>/<number>-<n>.<ext>, the path the row stores, with the year of the entry at the time of the upload (the folder is where the file was put and no statement about the entry:
	 *							a year that changes later leaves the file where it is), the number of the entry (B<year>-<at least 4 digits>), <n> the number of the file within its entry and <ext> the type found in the bytes. <n> is one more than the
	 *							highest the rows of the entry have and goes on counting while anything lies at a name of that <n>, so that a number that a deleted row had is never given to a file that meets the file the row left (a
	 *							process that died before it deleted the file, a backup that was restored). A file is written once and never replaced.
	 *
	 *							THE TWO STEPS: stage() writes the bytes beside the place they are to have, as <number>.pending-<12 hex> in the folder of the year, in a file that is made new ('xb'); the row is written in a transaction; publish()
	 *							then links the pending file to the name the row has (link(), never rename(): a name that is taken is never replaced) and takes the pending name away. A process that dies before the transaction leaves a pending file
	 *							that no row names (purge() deletes it once it is an hour old and no row has its hash: two uploads that are staged at once must not take each other's file); one that dies between the commit and publish() leaves
	 *							a row whose file is found under the pending name by its hash (settle(), which the route asks first). Where link() fails - a file system without hard links, a name that is taken - the file stays under its pending
	 *							name, the upload is answered as made (the row stands), and the route answers 409 until the file has a name.
	 *
	 *							WHAT AN UPLOAD IS: the bytes decide, never the name or the type the browser gave. PDF begins with %PDF- at the very first byte; JPEG and PNG begin with their signature and have a header that getimagesize() reads, with at
	 *							most Images::MAX_SOURCE_PIXELS pixels; XML (the electronic invoice) is valid UTF-8 of up to 2 MB whose first character after a byte order mark and white space is '<', that has no DOCTYPE and no ENTITY and whose
	 *							root element is no page (html) and no drawing (svg) - and it is never parsed. Anything else is refused. SVG and HTML run script where a browser shows them, and an XML parser follows entities and external
	 *							subsets; a file that one of the three stands in is no file of this package.
	 *
	 *							THE ROUTE: GET /crm/receipt/<id of the file>, for an account that has the permission of the CRM and the one of the package, answers the file; an account without either, no session, a file nobody has and a file whose
	 *							row is gone are one 404. The type comes from the row (a PDF and the two pictures are shown, an XML file is sent as application/octet-stream and as an attachment, always), the hash is checked at every request, and
	 *							every answer of the route - a file or a refusal - has Content-Security-Policy: default-src 'none'; sandbox, X-Content-Type-Options: nosniff and Cache-Control: private, no-store. The route is not shared with the other
	 *							hosts of the project (Hosts::share() is not called): it answers where /crm does.
	 *
	 *	@package						Dape/Nino
	 */
	class Receipts {

		/**	The virtual folder of the files	*/
		public const string DIR = '/data/crm/receipts';

		/**	The most files an entry has	*/
		public const int MAX = 5;

		/**	The most bytes of an XML file	*/
		public const int XML_BYTES = 2097152;

		/**	The middle of the name a file has until its row is committed: no final name has it, and its end is a number nobody else draws	*/
		public const string PENDING = '.pending-';

		/**	How old a pending file is, in seconds, before purge() may take it away	*/
		public const int PURGE_AFTER = 3600;

		/**	The type of a file => what the route says it is. An XML file is sent as bytes that are saved and never shown	*/
		public const array TYPES = [ 'pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png', 'xml' => 'application/octet-stream' ];

		/**	The longest name a file is shown by, in characters	*/
		public const int NAME = 120;

		// The path a file has: below DIR, the year of the folder, the number of the entry, the number of the file and the type
		private const string PATH = '~^/data/crm/receipts/([0-9]{4})/(B[0-9]{4}-[0-9]{4,})-([1-9][0-9]{0,3})\.(pdf|jpg|png|xml)$~D';

		private const string ROUTE = '/crm/receipt/';

		/**	The code of the sentence that says the file of a row is not there	*/
		public const string MISSING = 'crm_expenses_file_missing';

		/**
		 *	What an upload is, from its bytes
		 *
		 *	A PDF is looked for at offset 0 only. Readers tolerate a few hundred bytes before %PDF-, and a file with a page of HTML in front of the mark is a PDF to them and a page to a browser: offset 0 gives that file no way in
		 *
		 *	@param		string		$file					The absolute path of the file PHP stored
		 *
		 *	@return 	array											type (pdf, jpg, png, xml), or refused
		 */
		public static function kind( string $file ): array {

			$handle = is_file( $file ) === true ? @fopen( $file, 'rb' ) : false;

			if( $handle === false )
				return self::refuse( 'crm_expenses_file_type' );

			$head = (string) fread( $handle, 16 );
			fclose( $handle );

			if( str_starts_with( $head, '%PDF-' ) === true )
				return [ 'type' => 'pdf' ];

			if( str_starts_with( $head, "\xFF\xD8\xFF" ) === true )
				return self::picture( $file, 'jpg', IMAGETYPE_JPEG );

			// The signature and the first chunk, which is the header of the image
			if( str_starts_with( $head, "\x89PNG\r\n\x1A\n" ) === true && substr( $head, 12, 4 ) === 'IHDR' )
				return self::picture( $file, 'png', IMAGETYPE_PNG );

			return self::xml( $file );
		}

		/**
		 *	The name a file is shown by: what the browser called it, with no control or format character (a null byte, a line break, a mark that turns the text round) and no slash, cut to NAME characters. It is shown and never used
		 *	for a path, a header or a place on the disk
		 *
		 *	@param		mixed			$given
		 *
		 *	@return 	string
		 */
		public static function name( mixed $given ): string {

			if( is_string( $given ) === false )
				return '';

			$text = preg_replace( '/[\p{Cc}\p{Cf}\/\\\\]/u', '', mb_scrub( $given ) ) ?? '';

			return mb_substr( trim( $text ), 0, self::NAME );
		}

		/**
		 *	Write the bytes of an upload to a place no row can name: a new file beside the name the file is to have, as a stream - never the whole file in memory - and its hash of the file as it lies
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$tmp					The file PHP stored
		 *	@param		int				$year					The year of the entry
		 *	@param		string		$number				The number of the entry
		 *
		 *	@return 	array|null								pending (the absolute path of the file as it lies), sha256 and bytes; null where it could not be written
		 */
		public static function stage( array &$appData, string $tmp, int $year, string $number ): ?array {

			if( $year < 2000 || $year > 2100 || preg_match( '/^B[0-9]{4}-[0-9]{4,}$/D', $number ) !== 1 )
				return null;

			$folder = self::DIR. '/'. sprintf( '%04d', $year );
			\Nino\Filesystem::forceDir( $appData, $folder );
			$dir = \Nino\Filesystem::path( $appData, $folder );

			if( $dir === '' || is_dir( $dir ) === false )
				return null;

			$from = @fopen( $tmp, 'rb' );
			$pending = $dir. '/'. $number. self::PENDING. bin2hex( random_bytes( 6 ) );
			$to = $from === false ? false : @fopen( $pending, 'xb' );

			if( $from === false || $to === false ) {

				if( $from !== false )
					fclose( $from );

				return null;
			}

			$copied = stream_copy_to_stream( $from, $to );
			fclose( $from );
			$closed = fclose( $to );
			$bytes = @filesize( $pending );
			$hash = $bytes === false ? false : @hash_file( 'sha256', $pending );

			if( $copied === false || $closed === false || $bytes === false || $bytes !== $copied || $hash === false ) {
				@unlink( $pending );

				return null;
			}

			return [ 'pending' => $pending, 'sha256' => $hash, 'bytes' => $bytes ];
		}

		/**
		 *	The path a new file of an entry gets: below the folder of the year, with the number of the entry and the next number of a file. Asked inside the transaction that writes the row
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$year
		 *	@param		string		$number				The number of the entry
		 *	@param		string		$type
		 *	@param		array 		$paths				The paths the rows of the entry have
		 *
		 *	@return 	string										The virtual path; '' where there is no number of a file that is free
		 */
		public static function free( array &$appData, int $year, string $number, string $type, array $paths ): string {

			$next = 1;

			foreach( $paths as $path )
				if( preg_match( self::PATH, (string) $path, $found ) === 1 && $found[2] === $number )
					$next = max( $next, (int) $found[3] + 1 );

			for( ; $next <= 9999; $next++ ) {

				$path = self::DIR. '/'. sprintf( '%04d', $year ). '/'. $number. '-'. $next. '.'. $type;
				$file = \Nino\Filesystem::path( $appData, $path );

				if( preg_match( self::PATH, $path ) !== 1 || $file === '' )
					return '';

				// Anything at a name of this number - whatever its type - is a file some row left: the number is given to no second file
				if( self::taken( $file ) === false )
					return $path;
			}

			return '';
		}

		/**
		 *	Give a file its name: the pending file is linked to the name the row has - made only where the name is free - and the pending name goes. Where the name is taken what counts is whether the file there is the one with the
		 *	hash of the row
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$path					The virtual path of the row
		 *	@param		string		$pending			The absolute path stage() answered
		 *	@param		string		$hash					The sha256 the row holds
		 *
		 *	@return 	bool											Whether the file with this hash lies at the name; false leaves the pending file where it is
		 */
		public static function publish( array &$appData, string $path, string $pending, string $hash ): bool {

			$file = \Nino\Filesystem::path( $appData, $path );

			if( preg_match( self::PATH, $path ) !== 1 || $file === '' )
				return false;

			if( is_file( $pending ) === true && is_link( $pending ) === false && @link( $pending, $file ) === true ) {
				@unlink( $pending );

				return true;
			}

			if( self::holds( $file, $hash ) === false )
				return false;

			if( is_file( $pending ) === true && is_link( $pending ) === false && self::holds( $pending, $hash ) === true )
				@unlink( $pending );

			return true;
		}

		/**
		 *	Give the file of a committed row its name where a process died between the commit and the name: the pending file of the entry that has the hash of the row is linked to the name. A file with another hash is not the file of
		 *	the row and is left
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$path					The virtual path a row names
		 *	@param		string		$hash					The sha256 the row holds
		 *
		 *	@return 	bool											Whether the file with that hash lies at the name
		 */
		public static function settle( array &$appData, string $path, string $hash ): bool {

			$file = \Nino\Filesystem::path( $appData, $path );

			if( preg_match( self::PATH, $path, $found ) !== 1 || $file === '' || preg_match( '/^[0-9a-f]{64}$/D', $hash ) !== 1 )
				return false;

			if( self::holds( $file, $hash ) === true )
				return true;

			$prefix = $found[2]. self::PENDING;

			foreach( self::lying( dirname( $file ) ) as $name ) {

				$pending = dirname( $file ). '/'. $name;

				if( str_starts_with( $name, $prefix ) === true && self::holds( $pending, $hash ) === true && self::publish( $appData, $path, $pending, $hash ) === true )
					return true;
			}

			return false;
		}

		/**
		 *	Delete the pending files that no row is waiting for: older than an hour, with a hash that no row holds. It is asked inside the transaction of a write, under the write lock, so that no row is committed between the list of
		 *	hashes and the delete; an upload that is staged and not committed yet is younger than an hour. A file whose hash a row holds is never deleted: it is the file of a row that needs only its name
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	int												How many files were deleted
		 */
		public static function purge( array &$appData ): int {

			$root = \Nino\Filesystem::path( $appData, self::DIR );
			$known = [];
			$deleted = 0;

			foreach( self::years( $root ) as $year ) {

				foreach( self::lying( $root. '/'. $year ) as $name ) {

					$pending = $root. '/'. $year. '/'. $name;
					$age = @filemtime( $pending );

					if( $age === false || time() - $age < self::PURGE_AFTER )
						continue;

					if( $known === [] )
						foreach( Db::rows( $appData, 'SELECT sha256 FROM entry_files' ) as $row )
							$known[(string) $row['sha256']] = true;

					$hash = (string) @hash_file( 'sha256', $pending );

					if( $hash !== '' && isset( $known[$hash] ) === false && @unlink( $pending ) === true )
						$deleted++;
				}
			}

			return $deleted;
		}

		/**
		 *	The file of a stored path
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$path					As the row stores it
		 *
		 *	@return 	string|null								The absolute path; null for a path the package did not write and for a file that is not there
		 */
		public static function file( array &$appData, string $path ): ?string {

			if( preg_match( self::PATH, $path ) !== 1 )
				return null;

			$file = \Nino\Filesystem::path( $appData, $path );

			return $file !== '' && is_file( $file ) === true && is_link( $file ) === false ? $file : null;
		}

		/**
		 *	Take the files of rows that are gone away, after the transaction that deleted the rows was committed. A file that cannot be taken is a warning that names no file; nothing else is touched
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$paths				The virtual paths the deleted rows had
		 *
		 *	@return 	void
		 */
		public static function drop( array &$appData, array $paths ): void {

			foreach( $paths as $path ) {

				$file = self::file( $appData, (string) $path );

				if( $file !== null && @unlink( $file ) === false )
					trigger_error( 'CrmExpenses: the file of a row that was deleted could not be deleted', E_USER_WARNING );
			}
		}

		/**
		 *	The files of an entry as the answers have them
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$entry
		 *
		 *	@return 	array											Each id, type, bytes and name, in the order they were added
		 */
		public static function listOf( array &$appData, int $entry ): array {

			return array_map( static fn( array $row ): array => self::shape( $row ), Db::rows( $appData, 'SELECT id, type, bytes, name FROM entry_files WHERE entry_id = :id ORDER BY id', [ 'id' => $entry ] ) );
		}

		/**
		 *	A file as the answers have it
		 *
		 *	@param		array 		$row
		 *
		 *	@return 	array											id, type, bytes and name
		 */
		public static function shape( array $row ): array {

			return [ 'id' => (int) $row['id'], 'type' => (string) $row['type'], 'bytes' => (int) $row['bytes'], 'name' => (string) $row['name'] ];
		}

		/**
		 *	GET /crm/receipt/<id>: the file of a row, to an account that has the permission of the CRM and the one of the package. The id is a number or the answer is the 404; so are no session, a missing permission, a row that is not
		 *	there and a path the package did not write. A file whose row is there and whose bytes are not is a 409 (missing, or a hash that is not the stored one, with a line in the log that names the number of the entry). ?download=1
		 *	saves the file under its name and does not show it. Every answer has the headers that make it harmless as a page
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackDownload( array &$appData, array &$request ): void {

			$uri = (string) ( $request['/nino/http/request']['uri'] ?? '' );
			$id = str_starts_with( $uri, self::ROUTE ) === true ? substr( $uri, strlen( self::ROUTE ) ) : '';
			$row = null;

			if( preg_match( '/^[1-9][0-9]{0,9}$/D', $id ) === 1 && \Nino\Auth::getCurrentUser( $appData ) !== false && \Nino\Auth::checkPermission( $appData, \Nino\Modules\Crm::MANAGE_PERM ) === true
				&& \Nino\Auth::checkPermission( $appData, \Nino\Modules\CrmExpenses::PERM ) === true ) {

				try {
					$row = Db::row( $appData, 'SELECT entry_files.path AS path, entry_files.sha256 AS sha256, entry_files.type AS type, entries.number AS number FROM entry_files JOIN entries ON entries.id = entry_files.entry_id WHERE entry_files.id = :id', [ 'id' => (int) $id ] );
				}
				catch( \PDOException $e ) {

					// A database that cannot be read is no file that is not there
					self::answer( $request, 503, Texts::word( $appData, 'error.crm_database' ) );

					return;
				}
			}

			if( $row === null || preg_match( self::PATH, (string) $row['path'], $found ) !== 1 || isset( self::TYPES[(string) $row['type']] ) === false ) {
				self::answer( $request, 404, 'Not Found' );

				return;
			}

			$file = self::file( $appData, (string) $row['path'] );

			// A process that died between the commit and the name left the file under a pending name: it is given its name where its hash is the one the row holds
			if( $file === null && self::settle( $appData, (string) $row['path'], (string) $row['sha256'] ) === true )
				$file = self::file( $appData, (string) $row['path'] );

			if( $file === null ) {
				trigger_error( 'CrmExpenses: the file of an attachment of entry '. $found[2]. ' is gone', E_USER_WARNING );
				self::answer( $request, 409, Texts::word( $appData, 'error.'. self::MISSING ) );

				return;
			}

			if( hash_equals( (string) $row['sha256'], (string) hash_file( 'sha256', $file ) ) === false ) {
				trigger_error( 'CrmExpenses: the file of an attachment of entry '. $found[2]. ' does not match its hash', E_USER_WARNING );
				self::answer( $request, 409, 'Conflict' );

				return;
			}

			$query = $request['/nino/http/request']['query'] ?? [];
			$saved = is_array( $query ) === true && ( $query['download'] ?? null ) === '1';
			$type = (string) $row['type'];

			self::headers( $request );
			$request['/nino/http/response']['file'] = $file;
			$request['/nino/http/response']['header']['Content-Type'] = self::TYPES[$type];
			$request['/nino/http/response']['header']['Content-Disposition'] = ( $saved === true || $type === 'xml' ? 'attachment' : 'inline' ). '; filename="'. $found[2]. '-'. $found[3]. '.'. $found[4]. '"';
		}

		/**
		 *	A plain-text answer that is no file, with the headers of the route
		 *
		 *	@param		array 		&$request
		 *	@param		int				$status
		 *	@param		string		$body
		 *
		 *	@return 	void
		 */
		private static function answer( array &$request, int $status, string $body ): void {

			self::headers( $request );
			$request['/nino/http/response']['statusCode'] = $status;
			$request['/nino/http/response']['body'] = $body;
			$request['/nino/http/response']['raw'] = true;
			$request['/nino/http/response']['header']['Content-Type'] = 'text/plain; charset=utf-8';
		}

		/**
		 *	The headers of every answer of the route: not stored by anything that is shared, never read as another type, and a page - if a browser made one of the bytes - that may load nothing, run nothing and has no origin
		 *
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		private static function headers( array &$request ): void {

			$request['/nino/http/response']['header']['Cache-Control'] = 'private, no-store';
			$request['/nino/http/response']['header']['X-Content-Type-Options'] = 'nosniff';
			$request['/nino/http/response']['header']['Content-Security-Policy'] = "default-src 'none'; sandbox";
		}

		/**
		 *	A PNG or a JPEG: its header is one a decoder reads, with the type the first bytes said, and it has at most Images::MAX_SOURCE_PIXELS pixels - the header is read and nothing is decoded
		 *
		 *	@param		string		$file
		 *	@param		string		$type
		 *	@param		int				$image				IMAGETYPE_JPEG or IMAGETYPE_PNG
		 *
		 *	@return 	array											type, or refused
		 */
		private static function picture( string $file, string $type, int $image ): array {

			$info = @getimagesize( $file );

			if( is_array( $info ) === false || $info[2] !== $image || (int) $info[0] < 1 || (int) $info[1] < 1 )
				return self::refuse( 'crm_expenses_file_type' );

			if( (int) $info[0] * (int) $info[1] > \Nino\Images::MAX_SOURCE_PIXELS )
				return self::refuse( 'crm_expenses_file_pixels', [ \Nino\Images::MAX_SOURCE_PIXELS / 1000000 ] );

			return [ 'type' => $type ];
		}

		/**
		 *	An XML file: UTF-8 of up to XML_BYTES with no null byte, no DOCTYPE and no ENTITY, that begins with '<' (after a byte order mark and white space) and whose root element is no page and no drawing. It is read as bytes and never parsed
		 *
		 *	@param		string		$file
		 *
		 *	@return 	array											type, or refused
		 */
		private static function xml( string $file ): array {

			$size = @filesize( $file );

			if( $size === false || $size > self::XML_BYTES )
				return self::refuse( 'crm_expenses_file_xml' );

			$bytes = (string) @file_get_contents( $file );
			$text = str_starts_with( $bytes, "\xEF\xBB\xBF" ) === true ? substr( $bytes, 3 ) : $bytes;

			if( $text === '' || str_contains( $text, "\0" ) === true || mb_check_encoding( $text, 'UTF-8' ) === false || preg_match( '/<!(?:DOCTYPE|ENTITY)/i', $text ) === 1 )
				return self::refuse( preg_match( '/^[ \t\r\n]*</', $text ) === 1 ? 'crm_expenses_file_xml' : 'crm_expenses_file_type' );

			$rest = ltrim( $text, " \t\r\n" );

			if( $rest === '' || $rest[0] !== '<' )
				return self::refuse( 'crm_expenses_file_type' );

			// The declaration, the processing instructions and the comments in front of the root element are skipped
			while( str_starts_with( $rest, '<?' ) === true || str_starts_with( $rest, '<!--' ) === true ) {

				$end = strpos( $rest, str_starts_with( $rest, '<?' ) === true ? '?>' : '-->' );

				if( $end === false )
					return self::refuse( 'crm_expenses_file_type' );

				$rest = ltrim( substr( $rest, $end + ( str_starts_with( $rest, '<?' ) === true ? 2 : 3 ) ), " \t\r\n" );
			}

			if( preg_match( '/^<(?:[A-Za-z_][A-Za-z0-9_.-]*:)?([A-Za-z_][A-Za-z0-9_.-]*)(?:[ \t\r\n\/>])/', $rest, $root ) !== 1 || in_array( strtolower( $root[1] ), [ 'html', 'svg' ], true ) === true )
				return self::refuse( 'crm_expenses_file_type' );

			return [ 'type' => 'xml' ];
		}

		/**
		 *	Whether a file is a regular file with the hash given
		 *
		 *	@param		string		$file
		 *	@param		string		$hash
		 *
		 *	@return 	bool
		 */
		private static function holds( string $file, string $hash ): bool {

			return $file !== '' && is_file( $file ) === true && is_link( $file ) === false && preg_match( '/^[0-9a-f]{64}$/D', $hash ) === 1 && hash_equals( $hash, (string) @hash_file( 'sha256', $file ) ) === true;
		}

		/**
		 *	Whether anything lies at the final name of a file or at one of the same number with another type: a file, a link, a folder
		 *
		 *	@param		string		$file					The absolute path of the final name
		 *
		 *	@return 	bool
		 */
		private static function taken( string $file ): bool {

			$name = preg_replace( '/\.[a-z]+$/D', '', basename( $file ) );

			foreach( is_dir( dirname( $file ) ) === true ? (array) scandir( dirname( $file ) ) : [] as $one )
				if( is_string( $one ) === true && str_starts_with( $one, $name. '.' ) === true )
					return true;

			return false;
		}

		/**
		 *	The years that have a folder, as the names of the folders
		 *
		 *	@param		string		$root
		 *
		 *	@return 	array
		 */
		public static function years( string $root ): array {

			return array_values( array_filter( is_dir( $root ) === true ? (array) scandir( $root ) : [], static fn( mixed $name ): bool => is_string( $name ) === true && preg_match( '/^[0-9]{4}$/D', $name ) === 1 ) );
		}

		/**
		 *	The names of the pending files in a folder of a year: <number>.pending-<12 hex>, regular files
		 *
		 *	@param		string		$dir
		 *
		 *	@return 	array
		 */
		private static function lying( string $dir ): array {

			return array_values( array_filter( is_dir( $dir ) === true ? (array) scandir( $dir ) : [], static fn( mixed $name ): bool => is_string( $name ) === true
				&& self::pending( $name ) !== null && is_file( $dir. '/'. $name ) === true && is_link( $dir. '/'. $name ) === false ) );
		}

		/**
		 *	The number of the entry a pending name belongs to
		 *
		 *	@param		string		$name					The name of a file in the folder of a year
		 *
		 *	@return 	string|null								The number (B<year>-<at least 4 digits>) where the name is <number>.pending-<12 hex>; null for any other name
		 */
		public static function pending( string $name ): ?string {

			return preg_match( '/^(B[0-9]{4}-[0-9]{4,})'. preg_quote( self::PENDING, '/' ). '[0-9a-f]{12}$/D', $name, $found ) === 1 ? $found[1] : null;
		}

		/**
		 *	A refusal of an upload
		 *
		 *	@param		string		$code
		 *	@param		array 		$params
		 *
		 *	@return 	array											refused
		 */
		private static function refuse( string $code, array $params = [] ): array {

			return [ 'refused' => [ 'status' => 400, 'error' => 'the file is not one the package takes', 'code' => $code, 'field' => 'file', 'params' => $params ] ];
		}
	}
}

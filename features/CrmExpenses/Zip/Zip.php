<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExpenses {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Surface\Texts;

	/**
	 *	Zip		The package for the adviser: ONE ZIP of a tax year with the overview (uebersicht.pdf, where the package of the PDF is on), the journal (journal.csv) and the attachments of every entry of the year, the cancelled ones too (anhaenge/<name>), the way the route
	 *						/crm/euer/<year>.zip hands it out (Export checks the account and the name). The journal, the overview and the list of the files are made from ONE answer of Ledger::year(), so that the three say the same of the same rows. The request writes nothing to the database.
	 *
	 *						THE NAMES in the ZIP are the last part of the path the row stores (B2026-0017-1.pdf) and never the name the file was uploaded with, which is a stranger's text: Receipts::file() takes only a path the package wrote (below /data/crm/receipts, a year, the number of the entry,
	 *						the number of the file and a type), so that no name has a dot-dot or a slash. Two rows cannot have one name: the number of an entry is unique and the number of a file within its entry is, and the journal names the files as the ZIP does. A row of the folder of another year that
	 *						had the name of a file already in the ZIP - a row nobody writes but by hand - is left out like a file that is gone, whatever the case of its letters.
	 *
	 *						A FILE IS PACKED as it is handed out by its route: the file is there (a file whose name a process left unfinished is given its name first, Receipts::settle()) and its SHA-256 is the one of its row. One that is not there, whose bytes are not the ones of the row or whose name is taken
	 *						is left out and named - the number of the entry, the name in the ZIP and the name it was uploaded with - in fehlt.txt, the first file of the ZIP that says it; the answer is made all the same and the log line counts them. With ?files=0 no attachment is packed and fehlt.txt says so and names the files the journal lists.
	 *						The attachments are stored (ZipArchive::CM_STORE: a PDF or a photo does not shrink, and deflating 1 500 files of 400 KB took 13 s of the time limit of the request against 0.75 s measured), the overview, the journal and fehlt.txt are deflated.
	 *
	 *						THE LIMIT is measured, by SQL, before anything is read or packed: more than MAX_FILES files or MAX_BYTES bytes (the sum of entry_files.bytes of the year) is refused with 413 and the sentence that offers ?files=0; no ZIP is begun. ZipArchive reads the files when it closes,
	 *						and the ZIP lies on the disk as large as the files are: where \Nino\Backup::freeSpace() of the folder says less than the bytes and a tenth more and RESERVE for the journal and the overview, the answer is 507 and no ZIP is begun. A ZIP that cannot be finished is taken away whole - with the files libzip
	 *						leaves beside it - and the answer is 500: there is no half ZIP.
	 *
	 *						WHERE THE ZIP LIES: /data/crm-zip as euer-<16 hex>.zip, the folder the ZIPs of the documents (documents-*.zip) and of the files (files-*, uploads-*, final-*) share and where each package takes only its own names; never below /data/crm/receipts (the status of the package counts what lies
	 *						there as a file of an entry, and the backup keeps it). The kernel streams it (response.file); the request takes it away when it ends - a function the request registers once - and sweep() takes the euer-* ZIPs an interrupted request left, once they are STALE seconds old, at the next ZIP. Nothing runs on a timer.
	 *
	 *	@package						Dape/Nino
	 */
	class Zip {

		/**	Where the ZIPs are made below /data, how old one that a request left behind is before the next ZIP takes it, and what the name of a ZIP of this package begins with	*/
		public const string DIRECTORY = '/data/crm-zip';
		public const int STALE = 3600;
		public const string PREFIX = 'euer-';

		/**	More files than this, or more bytes of them, is no package: 1 500 files and 400 MiB, as measured (a ZIP of 1 500 files of 400 KB took 0.75 s stored, 586 MB of room, and 13 s deflated)	*/
		public const int MAX_FILES = 1500;
		public const int MAX_BYTES = 419430400;

		/**	What the journal and the overview need of the disk besides the bytes of the files and a tenth more, in bytes	*/
		public const int RESERVE = 1048576;

		/**	The limits a test lowers in place of the two above - 400 MB are no file of a test: a static of the class, which no file of a project - config.php and so an archive - can set; null for the constants	*/
		public static ?int $filesLimit = null;
		public static ?int $bytesLimit = null;

		/**	What a test runs after the files are chosen and before the ZIP is packed - it takes a file away, so that the packing fails: a static of the class, which no file of a project can set; null for nothing; gets the files (the name in the ZIP => the absolute path)	*/
		public static ?\Closure $beforePack = null;

		// What the package keeps for the request: the ZIPs that are to go when it ends, and whether the function that removes them is registered
		private const string PENDING = './crm-expenses/zip/pending';
		private const string REGISTERED = './crm-expenses/zip/registered';

		/**
		 *	Whether ZipArchive is there
		 *
		 *	@return 	bool
		 */
		public static function available(): bool {

			return class_exists( '\ZipArchive' ) === true;
		}

		/**
		 *	The limits that hold: the constants, or what a test set
		 *
		 *	@return 	array											files and bytes
		 */
		public static function limits(): array {

			return [ 'files' => self::$filesLimit ?? self::MAX_FILES, 'bytes' => self::$bytesLimit ?? self::MAX_BYTES ];
		}

		/**
		 *	What the files of a year are: how many and how many bytes, by SQL, from the rows of every entry of the year
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$year
		 *
		 *	@return 	array											files and bytes
		 */
		public static function weigh( array &$appData, int $year ): array {

			$row = (array) Db::row( $appData, 'SELECT COUNT( entry_files.id ) AS files, COALESCE( SUM( entry_files.bytes ), 0 ) AS bytes FROM entry_files JOIN entries ON entries.id = entry_files.entry_id WHERE entries.year = :year', [ 'year' => $year ] );

			return [ 'files' => (int) ( $row['files'] ?? 0 ), 'bytes' => (int) ( $row['bytes'] ?? 0 ) ];
		}

		/**
		 *	The room a ZIP needs: the bytes of its files and a tenth more, and the room of the journal and the overview
		 *
		 *	@param		int				$bytes				The bytes of the files that go in
		 *
		 *	@return 	int
		 */
		public static function need( int $bytes ): int {

			return $bytes + intdiv( $bytes + 9, 10 ) + self::RESERVE;
		}

		/**
		 *	GET /crm/euer/<year>.zip: set the answer to the ZIP of the year, or the refusal
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		int				$year
		 *	@param		bool			$attachments	Whether the files of the entries go in
		 *
		 *	@return 	void
		 */
		public static function send( array &$appData, array &$request, int $year, bool $attachments ): void {

			if( self::available() === false ) {
				Export::answer( $request, 409, Texts::word( $appData, 'exp.out-zip-off' ) );

				return;
			}

			$bytes = 0;

			if( $attachments === true ) {

				$weight = self::weigh( $appData, $year );
				$limits = self::limits();

				if( $weight['files'] > $limits['files'] || $weight['bytes'] > $limits['bytes'] ) {
					Export::answer( $request, 413, sprintf( Texts::word( $appData, 'exp.zip-many' ), $limits['files'], intdiv( $limits['bytes'], 1048576 ), Export::ROUTE. $year. '.zip?files=0' ) );

					return;
				}

				$bytes = $weight['bytes'];
			}

			self::sweep( $appData );

			$directory = \Nino\Filesystem::path( $appData, self::DIRECTORY );

			if( is_dir( $directory ) === false && @mkdir( $directory, 0755, true ) === false && is_dir( $directory ) === false ) {
				Export::answer( $request, 500, Texts::word( $appData, 'exp.zip-failed' ) );

				return;
			}

			$free = \Nino\Backup::freeSpace( $appData, $directory );

			if( $free !== null && self::need( $bytes ) > $free ) {
				Export::answer( $request, 507, Texts::word( $appData, 'exp.zip-room' ) );

				return;
			}

			// One answer of the ledger is what the journal, the overview and the list of the files are made from
			$ledger = Ledger::year( $appData, $year );
			[ 'files' => $files, 'left' => $left ] = self::files( $appData, $ledger, $attachments );

			$head = [];

			if( \Nino\Modules\Crm::featureOn( $appData, 'pdf' ) === true )
				$head['uebersicht.pdf'] = Overview::pdf( $appData, $year, $ledger );

			$head['journal.csv'] = Journal::csv( $ledger, Texts::all( $appData ), Export::divisions( $appData ) );

			if( self::$beforePack !== null )
				( self::$beforePack )( $files );

			$target = $directory. '/'. self::PREFIX. bin2hex( random_bytes( 8 ) ). '.zip';

			self::remember( $appData, $target );

			if( self::pack( $target, $head, $files, self::note( $appData, $left, $attachments ) ) === false ) {
				self::drop( $target );
				Export::answer( $request, 500, Texts::word( $appData, 'exp.zip-failed' ) );

				return;
			}

			$request['/nino/http/response']['file'] = $target;
			$request['/nino/http/response']['header']['Content-Type'] = 'application/zip';
			$request['/nino/http/response']['header']['Content-Disposition'] = 'attachment; filename="EUER-'. $year. '.zip"';
			$request['/nino/http/response']['header']['Cache-Control'] = 'private, no-store';
			$request['/nino/http/response']['header']['X-Content-Type-Options'] = 'nosniff';

			\Nino\Modules\Crm\Api::record( $appData, $attachments === false ? 'Exported the EÜR of '. $year. ' as a zip without the attachments'
				: 'Exported the EÜR of '. $year. ' as a zip, '. count( $files ). ( count( $files ) === 1 ? ' file' : ' files' ). ( $left === [] ? '' : ', '. count( $left ). ' left out' ) );
		}

		/**
		 *	The files of the entries of the year that are there and are the ones the rows have the hash of
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$ledger				What Ledger::year() answered
		 *	@param		bool			$attachments	false leaves every file out
		 *
		 *	@return 	array											files (the name in the ZIP => the absolute path) and left (each with number, name - in the ZIP - and given: the name the file was uploaded with)
		 */
		public static function files( array &$appData, array $ledger, bool $attachments ): array {

			$files = [];
			$left = [];
			$taken = [];

			foreach( $ledger['entries'] as $entry )
				foreach( $entry['files'] as $file ) {

					$path = (string) $file['path'];
					$name = basename( $path );
					$line = [ 'number' => (string) $entry['number'], 'name' => Receipts::name( $name ), 'given' => Receipts::name( $file['name'] ) ];

					if( $attachments === false ) {
						$left[] = $line;
						continue;
					}

					$found = Receipts::file( $appData, $path );

					// A process that died between the commit and the name left the file under a pending name: it is given its name where its hash is the one the row holds
					if( $found === null && Receipts::settle( $appData, $path, (string) $file['sha256'] ) === true )
						$found = Receipts::file( $appData, $path );

					if( $found === null || hash_equals( (string) $file['sha256'], (string) hash_file( 'sha256', $found ) ) === false || isset( $taken[mb_strtolower( $name )] ) === true ) {
						$left[] = $line;
						continue;
					}

					$taken[mb_strtolower( $name )] = true;
					$files[$name] = $found;
				}

			return [ 'files' => $files, 'left' => $left ];
		}

		/**
		 *	The text of fehlt.txt: a sentence and a line for each file that is not in the package, in the language of the request
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$left					As files() has them
		 *	@param		bool			$attachments	false: the package was asked for without the files
		 *
		 *	@return 	string										'' for none: then the ZIP has no such file
		 */
		public static function note( array &$appData, array $left, bool $attachments ): string {

			if( $left === [] && $attachments === true )
				return '';

			$lines = [ Texts::word( $appData, $attachments === true ? 'exp.zip-left-out' : 'exp.zip-no-files' ) ];

			foreach( $left as $one )
				$lines[] = $one['number']. '  '. $one['name']. ( $one['given'] === '' ? '' : '  ('. $one['given']. ')' );

			return implode( "\r\n", $lines ). "\r\n";
		}

		/**
		 *	The ZIP: the head - the overview and the journal - deflated, the attachments stored, and fehlt.txt last where there is one
		 *
		 *	@param		string		$target				The path of the ZIP to make
		 *	@param		array 		$head					The name of each text in the ZIP => its bytes
		 *	@param		array 		$files				The name of each attachment in the ZIP, without its folder => the absolute path of the file
		 *	@param		string		$left					The text of fehlt.txt; '' for none, and then there is no such file
		 *
		 *	@return 	bool											Whether the ZIP is there, whole
		 */
		public static function pack( string $target, array $head, array $files, string $left = '' ): bool {

			$zip = new \ZipArchive();

			if( $zip->open( $target, \ZipArchive::CREATE | \ZipArchive::OVERWRITE ) !== true )
				return false;

			foreach( $head as $name => $bytes )
				if( $zip->addFromString( (string) $name, $bytes ) === false || $zip->setCompressionName( (string) $name, \ZipArchive::CM_DEFLATE ) === false ) {
					$zip->close();

					return false;
				}

			foreach( $files as $name => $path ) {

				$in = 'anhaenge/'. $name;

				if( @$zip->addFile( $path, $in ) === false || $zip->setCompressionName( $in, \ZipArchive::CM_STORE ) === false ) {
					$zip->close();

					return false;
				}
			}

			if( $left !== '' && ( $zip->addFromString( 'fehlt.txt', $left ) === false || $zip->setCompressionName( 'fehlt.txt', \ZipArchive::CM_DEFLATE ) === false ) ) {
				$zip->close();

				return false;
			}

			return $zip->close() === true && is_file( $target ) === true;
		}

		/**
		 *	Remove what a request that was interrupted left behind: every ZIP of this package - euer-<hex>.zip, and the files libzip leaves beside a ZIP it could not finish - that is older than STALE. The ZIPs of the documents and of the files are not touched: each package of the folder takes its own names
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	int												How many went
		 */
		public static function sweep( array &$appData ): int {

			$gone = 0;
			$directory = \Nino\Filesystem::path( $appData, self::DIRECTORY );

			foreach( array_merge( glob( $directory. '/'. self::PREFIX. '*.zip' ) ?: [], glob( $directory. '/'. self::PREFIX. '*.zip.*' ) ?: [] ) as $zip )
				if( is_file( $zip ) === true && (int) @filemtime( $zip ) < time() - self::STALE && @unlink( $zip ) === true )
					$gone++;

			return $gone;
		}

		/**
		 *	Remove the ZIPs of this request: what the shutdown function does once the response is sent
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	int												How many went
		 */
		public static function cleanup( array &$appData ): int {

			$gone = 0;

			foreach( (array) ( $appData[self::PENDING] ?? [] ) as $path )
				if( is_string( $path ) === true && is_file( $path ) === true && @unlink( $path ) === true )
					$gone++;

			$appData[self::PENDING] = [];

			return $gone;
		}

		/**
		 *	Take a ZIP that could not be finished away, with the files libzip leaves beside it
		 *
		 *	@param		string		$target
		 *
		 *	@return 	void
		 */
		private static function drop( string $target ): void {

			foreach( array_merge( [ $target ], glob( $target. '.*' ) ?: [] ) as $path )
				if( is_file( $path ) === true || is_link( $path ) === true )
					@unlink( $path );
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

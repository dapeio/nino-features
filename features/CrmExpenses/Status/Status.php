<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExpenses {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Surface\Texts;

	/**
	 *	Status		The lines of the status of the CRM that are the expenses': the folder of the files of the entries can be written (expenses-dir), the files the rows name are there with the size the row holds and no file lies there that no row names
	 *						(expenses-files, a hint), and what the files weigh in the daily backup (expenses-backup, a hint). A line says its label and its sentence itself, in the language of the person who looks, from the words of the surface.
	 *
	 *						THE STATUS OF THE CRM is read by every account that has the permission of the CRM, and what these lines know - how many files, how heavy, whose entries - are the finances of the owner: an account that has not the permission of
	 *						the package (CrmExpenses::PERM) is told the state and nothing else - ok or warning, in a sentence with no number, no size and no number of an entry, and in no value of the answer.
	 *
	 *						Nothing is deleted or moved here. The files are the records of the owner, and what to do with a file that no row names is for the owner: it is what a backup that was restored older than the files looks like.
	 *
	 *	@package						Dape/Nino
	 */
	class Status {

		/**	The keys of the lines	*/
		public const string DIR = 'expenses-dir';
		public const string FILES = 'expenses-files';
		public const string BACKUP = 'expenses-backup';

		// How many numbers of entries the line of the files tells
		private const int NAMES = 5;

		/**
		 *	Enter the lines
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool											Whether every line was taken
		 */
		public static function register( array &$appData ): bool {

			$taken = true;

			foreach( [ [ self::DIR, 570, 'directory', false ], [ self::FILES, 571, 'files', true ], [ self::BACKUP, 572, 'backup', true ] ] as [ $key, $rank, $method, $hint ] )
				$taken = \Nino\Modules\Crm\Status::add( $appData, [ 'package' => \Nino\Modules\CrmExpenses::KEY, 'key' => $key, 'rank' => $rank, 'state' => [ self::class, $method ], 'hint' => $hint ] ) === true && $taken === true;

			return $taken;
		}

		/**
		 *	The folder the files are kept in can be written
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											state ok, unwritable
		 */
		public static function directory( array &$appData ): array {

			$dir = \Nino\Filesystem::path( $appData, Receipts::DIR );

			// The nearest directory there is must be writable, and nothing that is no directory may lie in the way
			while( $dir !== '' && is_dir( $dir ) === false && file_exists( $dir ) === false && dirname( $dir ) !== $dir )
				$dir = dirname( $dir );

			return self::line( $appData, self::DIR, is_dir( $dir ) === true && is_writable( $dir ) === true ? 'ok' : 'unwritable' );
		}

		/**
		 *	The files against the rows. A file that a process left when it died after its commit is given its name first (Receipts::settle()). Then the line tells, as a hint and no fault, what is not in order: missing - a row names a file
		 *	that is not there or that has not the size the row holds (how many files, and the numbers of up to five entries); stray - a file in a folder of a year that no row names, which is what a backup that was restored looks like
		 *	for the files that were made after it (how many; a pending file that waits for an entry that has its number, or is younger than an hour, is on its way to a row and is none). The status asks the file system once for each
		 *	file and reads none of them, so that it stays cheap with many files: a file of another CONTENT is not told here, it shows when the file is opened (409). Without the permission of the package the line is ok or warning, in
		 *	a sentence with no number
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											state ok, missing, stray (the worse of them), warning (without the permission); files (stray) and missing (how many) and numbers (the entries of the missing ones), with the permission
		 */
		public static function files( array &$appData ): array {

			$named = [];
			$missing = [];

			foreach( Db::rows( $appData, 'SELECT entry_files.path AS path, entry_files.sha256 AS sha256, entry_files.bytes AS bytes, entries.number AS number FROM entry_files JOIN entries ON entries.id = entry_files.entry_id ORDER BY entry_files.id' ) as $row ) {

				$path = (string) $row['path'];
				$file = Receipts::file( $appData, $path );

				if( $file === null && Receipts::settle( $appData, $path, (string) $row['sha256'] ) === true )
					$file = Receipts::file( $appData, $path );

				$named[basename( dirname( $path ) ). '/'. basename( $path )] = true;

				if( $file === null || @filesize( $file ) !== (int) $row['bytes'] )
					$missing[] = (string) $row['number'];
			}

			$numbers = [];

			foreach( Db::rows( $appData, 'SELECT number FROM entries' ) as $row )
				$numbers[(string) $row['number']] = true;

			$stray = 0;
			$root = \Nino\Filesystem::path( $appData, Receipts::DIR );

			foreach( Receipts::years( $root ) as $year ) {

				if( is_link( $root. '/'. $year ) === true || is_dir( $root. '/'. $year ) === false )
					continue;

				foreach( array_diff( (array) scandir( $root. '/'. $year ), [ '.', '..' ] ) as $name ) {

					$file = $root. '/'. $year. '/'. $name;
					$pending = Receipts::pending( (string) $name );

					if( is_dir( $file ) === true && is_link( $file ) === false )
						continue;

					if( $pending !== null ) {

						$age = @filemtime( $file );

						if( isset( $numbers[$pending] ) === false && $age !== false && time() - $age >= Receipts::PURGE_AFTER )
							$stray++;
					}
					elseif( isset( $named[$year. '/'. $name] ) === false )
						$stray++;
				}
			}

			$state = $missing !== [] ? 'missing' : ( $stray > 0 ? 'stray' : 'ok' );

			if( self::allowed( $appData ) === false )
				return self::plain( $appData, self::FILES, $state === 'ok' ? 'ok' : 'warning' );

			$list = array_values( array_unique( $missing ) );
			sort( $list );
			$list = array_slice( $list, 0, self::NAMES );
			$line = self::line( $appData, self::FILES, $state, [ 'missing' => count( $missing ), 'files' => $stray, 'numbers' => $list ], $state === 'missing' ? [ (string) count( $missing ), implode( ', ', $list ) ] : [ (string) $stray ] );

			// What else is the matter is told after the worst
			if( $state === 'missing' && $stray > 0 )
				$line['detail'] .= ' '. sprintf( Texts::word( $appData, 'expenses.detail-files-stray' ), (string) $stray );

			return $line;
		}

		/**
		 *	What the files weigh in the daily backup: they are in it (the manifest of the package names the folder), and the disk the archive is made on needs room for the whole of it. A hint and no fault
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											state ok, short (the disk that packs has not the room for the backup at its current size: megabytes needed and free), warning (short, without the permission); files and megabytes with the permission
		 */
		public static function backup( array &$appData ): array {

			$files = 0;
			$bytes = 0;
			$root = \Nino\Filesystem::path( $appData, Receipts::DIR );

			foreach( is_dir( $root ) === true ? ( glob( $root. '/[0-9][0-9][0-9][0-9]/*' ) ?: [] ) : [] as $file ) {

				if( is_file( $file ) === false || is_link( $file ) === true )
					continue;

				$files++;
				$bytes += (int) @filesize( $file );
			}

			$whole = 0;
			$all = \Nino\Backup::manifest( $appData );

			foreach( array_keys( $all ) as $file )
				$whole += (int) @filesize( (string) $file );

			$short = \Nino\Backup::spaceShort( $appData, $whole, count( $all ), null );
			$megabytes = (int) ceil( $bytes / 1048576 );

			if( self::allowed( $appData ) === false )
				return self::plain( $appData, self::BACKUP, $short === null ? 'ok' : 'warning' );

			if( $short !== null )
				return self::line( $appData, self::BACKUP, 'short', [ 'files' => $files, 'megabytes' => $megabytes, 'need' => $short[0], 'free' => $short[1] ], [ (string) $short[0], (string) $short[1] ] );

			return self::line( $appData, self::BACKUP, 'ok', [ 'files' => $files, 'megabytes' => $megabytes ], [ (string) $files, (string) $megabytes ], $files === 1 );
		}

		/**
		 *	Whether the account that looks has the permission of the package: it alone is told a number
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool
		 */
		private static function allowed( array &$appData ): bool {

			return \Nino\Auth::checkPermission( $appData, \Nino\Modules\CrmExpenses::PERM ) === true;
		}

		/**
		 *	A line for an account that has not the permission of the package: the state, ok or warning, and a sentence that has no number in it and no value beside it
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key					The key of the line
		 *	@param		string		$state				ok or warning
		 *
		 *	@return 	array
		 */
		private static function plain( array &$appData, string $key, string $state ): array {

			$short = substr( $key, strlen( 'expenses-' ) );

			return [ 'state' => $state, 'label' => Texts::word( $appData, 'expenses.line-'. $short ), 'detail' => Texts::word( $appData, 'expenses.detail-'. $short. '-hidden-'. $state ) ];
		}

		/**
		 *	One line as the status draws it: the state, its label and its sentence in the language of the person who looks
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key					The key of the line
		 *	@param		string		$state
		 *	@param		array 		$values				More values the screens may use
		 *	@param		array 		$params				The values of the sentence
		 *	@param		bool			$one					The sentence says one thing, as the sentence of the singular does (the word of the state, then -one)
		 *
		 *	@return 	array
		 */
		private static function line( array &$appData, string $key, string $state, array $values = [], array $params = [], bool $one = false ): array {

			$short = substr( $key, strlen( 'expenses-' ) );
			$sentence = Texts::word( $appData, 'expenses.detail-'. $short. '-'. $state. ( $one === true ? '-one' : '' ) );

			return [ 'state' => $state, 'label' => Texts::word( $appData, 'expenses.line-'. $short ), 'detail' => $params === [] ? $sentence : vsprintf( $sentence, $params ) ] + $values;
		}
	}
}

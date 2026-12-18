<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExpenses {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Surface\Texts;

	/**
	 *	Hooks		What the package answers of the hooks of the core: '/crm/division/holds' - the entries that name a division, cancelled ones included, keep it from being deleted; '/nino/admin/restore' - the files of the
	 *						entries follow the database of a restore (callbackRestore()); and the leftover of the test phase, which takes the files that no entry names (wipeFiles()).
	 *
	 *	@package						Dape/Nino
	 */
	class Hooks {

		/**
		 *	'/crm/division/holds': the entries that hold a division, in every state, keep it from being deleted. A division that no entry holds adds nothing - the core takes a count of 0 for an answer it cannot use. The sentence and the name
		 *	of the hold are words of the surface in the language of the request. Reads only
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$args				division and holds
		 *
		 *	@return 	void
		 */
		public static function callbackDivisionHolds( array &$appData, array &$args ): void {

			if( is_string( $args['division'] ?? null ) === false || $args['division'] === '' || is_array( $args['holds'] ?? null ) === false )
				return;

			$count = (int) ( Db::row( $appData, 'SELECT COUNT(*) AS n FROM entries WHERE division = :division', [ 'division' => $args['division'] ] )['n'] ?? 0 );

			if( $count > 0 )
				$args['holds'][] = [ 'key' => \Nino\Modules\CrmExpenses::KEY, 'count' => $count, 'why' => Texts::word( $appData, 'expenses.division-hold-why' ), 'names' => Texts::word( $appData, 'expenses.division-hold-names' ) ];
		}

		/**
		 *	The restore of a backup, asked by the kernel ('/nino/admin/restore') after the core has restored its database: the files of the entries lie in the staging as files, and the kernel would copy them over the live ones. They
		 *	belong to the rows of the database, so they follow it: where the core says its database becomes the one of the archive ('restored'), the files stay in the staging and are copied - a live file with a name the archive has is
		 *	replaced by the file of the archive, which is the file of the row the restore brought back; a file that was made after the backup stays where it is, nobody deletes it, and the status tells it as a file without an entry. Where
		 *	the database stays as it is ('kept': it is held by a process, the copy was refused, or the core is off), the folder of the files is taken out of the staging whole, so that not one file of a live entry is touched. A link is
		 *	taken away as the link it is and never followed; nothing outside the staging is touched
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$args					dataDir: the live data directory, staging: the folder of the extracted archive
		 *
		 *	@return 	void
		 *
		 *	@throws		\RuntimeException			The arguments are not what the restore gives, or the files could not be taken out of the staging
		 */
		public static function callbackRestore( array &$appData, array &$args ): void {

			if( is_string( $args['dataDir'] ?? null ) === false || is_string( $args['staging'] ?? null ) === false || $args['dataDir'] === '' || $args['staging'] === '' )
				throw new \RuntimeException( 'the restore did not say where the data is and where the copy lies' );

			// The core off is a core that did not restore its database
			if( \Nino\Modules\Crm::featureOn( $appData, 'crm' ) === true && \Nino\Modules\Crm::restore( $appData, $args ) === 'restored' )
				return;

			$staging = rtrim( $args['staging'], '/' );
			$folder = $staging. Receipts::DIR;

			if( is_link( $folder ) === true ) {

				if( @unlink( $folder ) === false )
					throw new \RuntimeException( 'the files of the entries could not be taken out of the staging of the restore' );

				return;
			}

			if( is_dir( $folder ) === false )
				return;

			// A link among the folders above it would lead out of the staging: the folder is taken only where it really lies below it
			$real = realpath( $folder );
			$base = realpath( $staging );

			if( $real === false || $base === false || str_starts_with( $real. '/', $base. '/' ) === false )
				throw new \RuntimeException( 'the files of the entries could not be taken out of the staging of the restore' );

			$entries = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST );

			foreach( $entries as $entry ) {

				$gone = $entry->isDir() === true && $entry->isLink() === false ? @rmdir( $entry->getPathname() ) : @unlink( $entry->getPathname() );

				if( $gone === false )
					throw new \RuntimeException( 'the files of the entries could not be taken out of the staging of the restore' );
			}

			if( @rmdir( $folder ) === false )
				throw new \RuntimeException( 'the files of the entries could not be taken out of the staging of the restore' );
		}

		/**
		 *	The leftover of the test phase: delete the files that no entry names. The leftover runs after the commit of the test phase - days later, or after a restore - and an entry may have been made since, with a number that an entry
		 *	of the old run had: the file a row names is that entry's and stays, and so does a file that waits under its pending name for an entry that has its number (<number>.pending-<12 hex>: it is staged before its row is written, and the row
		 *	of the entry is there). Whatever else is a regular file or a link in a folder of a year goes; a folder in it is none of the package's and is left, a link is taken away as the link it is and never followed, and nothing
		 *	outside <DIR>/<4 digits>/ is looked at. The rows are read and the files deleted in one transaction that holds the write lock: a file-add stages its file and writes its row under that lock, so that no file is looked at
		 *	that is on its way to a row
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$done				The counts so far: not touched, the step of the entries counts the entries
		 *
		 *	@return 	bool											false where a file that no entry names is still there: the run stops at the package and the next press asks it once more
		 */
		public static function wipeFiles( array &$appData, array &$done ): bool {

			$root = \Nino\Filesystem::path( $appData, Receipts::DIR );
			$pdo = Db::pdo( $appData );
			$pdo->exec( 'BEGIN IMMEDIATE' );

			try {
				$named = [];
				$numbers = [];
				$years = [];

				foreach( Db::rows( $appData, 'SELECT path FROM entry_files' ) as $row ) {
					$named[basename( dirname( (string) $row['path'] ) ). '/'. basename( (string) $row['path'] )] = true;
					$years[basename( dirname( (string) $row['path'] ) )] = true;
				}

				foreach( Db::rows( $appData, 'SELECT number FROM entries' ) as $row )
					$numbers[(string) $row['number']] = true;

				$clean = true;

				foreach( is_dir( $root ) === true && is_link( $root ) === false ? (array) scandir( $root ) : [] as $year ) {

					if( is_string( $year ) === false || preg_match( '/^[0-9]{4}$/D', $year ) !== 1 )
						continue;

					$folder = $root. '/'. $year;

					// A link at the place of a folder is no folder of the package: it is taken away as the link it is, where no row names a file in that year
					if( is_link( $folder ) === true ) {

						if( isset( $years[$year] ) === false && @unlink( $folder ) === false )
							$clean = false;

						continue;
					}

					foreach( is_dir( $folder ) === true ? array_diff( (array) scandir( $folder ), [ '.', '..' ] ) : [] as $name ) {

						$file = $folder. '/'. $name;
						$pending = Receipts::pending( (string) $name );

						// A folder in a folder of a year is nothing the package made: it is not looked into
						if( is_dir( $file ) === true && is_link( $file ) === false )
							continue;

						if( isset( $named[$year. '/'. $name] ) === true || ( $pending !== null && isset( $numbers[$pending] ) === true ) )
							continue;

						if( @unlink( $file ) === false )
							$clean = false;
					}

					// A folder of a year that holds nothing goes; rmdir() takes only an empty one
					@rmdir( $folder );
				}

				$pdo->exec( 'COMMIT' );
			}
			catch( \Throwable $e ) {
				$pdo->exec( 'ROLLBACK' );
				throw $e;
			}

			return $clean;
		}
	}
}

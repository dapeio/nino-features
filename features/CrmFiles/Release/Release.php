<?php
declare(strict_types=1);

namespace Nino\Modules\CrmFiles {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Logbook;
	use Nino\Modules\Crm\Projects;

	/**
	 *	Release		Whether the client of a project may download its files: the row of the project in files_downloads, written by the owner (the action crm-files/download) or by a package that opens the files with something it releases
	 *							(a document: the hook '/crm-documents/released', heard where crm-documents is on - prepared: crm-documents fires it nowhere yet). No row means closed. The row names the client the project belonged to when it was opened: a project that belongs to another client
	 *							since is closed again until the owner opens it for the new one (on() asks the client of the project now) - a switch the owner turned for one client is no switch for another.
	 *
	 *							The day and the account are those of the first opening: a project that is open stays open since that day, however often the owner presses. What is read and what is written are one step in a Db::transaction()
	 *							that holds the write lock, so that two openings at once make one row and one line of the logbook; the row is written for a client, which the table restricts, so that a project of a client that was deleted before the write is no project to open
	 *							(answered client), and what stands in the way of a row is asked under the same lock (Scope::blocked()): a run of the test phase that is not finished, a project that another process removed - it has no row and no line of the logbook.
	 *
	 *	@package						Dape/Nino
	 */
	class Release {

		/**	What the work of the opening throws where the logbook refuses its line	*/
		private const string UNLOGGED = 'the logbook refused the line';

		/**
		 *	The row of a project, valid or not
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$project
		 *
		 *	@return 	array|null								project, client_id, at, by
		 */
		public static function row( array &$appData, string $project ): ?array {

			return Db::row( $appData, 'SELECT project, client_id, at, by FROM files_downloads WHERE project = :project', [ 'project' => $project ] );
		}

		/**
		 *	Whether the files of a project may be downloaded by its client: the project is there, its client is the one the row names, and a row is there
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$project
		 *
		 *	@return 	bool
		 */
		public static function on( array &$appData, string $project ): bool {

			$row = self::row( $appData, $project );
			$found = $row === null ? null : Scope::get( $appData, $project );
			$client = $found === null ? null : Clients::byNumber( $appData, (string) $found['client'] );

			return $client !== null && (int) $client['id'] === (int) $row['client_id'];
		}

		/**
		 *	Whether the download is open for every project that names a folder: the strictest holds, and a folder that no project names is no folder of a project
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$folder
		 *
		 *	@return 	bool|null									null where no project names the folder
		 */
		public static function onFolder( array &$appData, string $folder ): ?bool {

			$projects = Folders::projectsOf( $appData, $folder );

			foreach( $projects as $project )
				if( self::on( $appData, (string) $project['id'] ) === false )
					return false;

			return $projects === [] ? null : true;
		}

		/**
		 *	The state of a project as the screens say it
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$project
		 *
		 *	@return 	array											download (bool) and download_at ('' where it is closed)
		 */
		public static function state( array &$appData, string $project ): array {

			$on = self::on( $appData, $project );

			return [ 'download' => $on, 'download_at' => $on === true ? (string) ( self::row( $appData, $project )['at'] ?? '' ) : '' ];
		}

		/**
		 *	Open or close the download of a project. Opening a project that is open for its client changes nothing and writes no line of the logbook
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$project
		 *	@param		bool			$on
		 *	@param		string		$by						The account
		 *
		 *	@return 	array|string							download, download_at and opened (whether this call opened it); or why not: unknown (no such project), client (it has no client, or the client was deleted), projects (the projects cannot be read), write
		 */
		public static function set( array &$appData, string $project, bool $on, string $by = '' ): array|string {

			$written = self::write( $appData, $project, $on, $by );

			return is_string( $written ) === true ? $written : self::state( $appData, $project ) + [ 'opened' => $written === true ];
		}

		/**
		 *	The row is written - or deleted - in one Db::transaction(), which holds the write lock, and the line of the logbook with it. For an opening nothing is written where a run of the test phase is not finished, where the project is gone or where
		 *	the projects cannot be looked at (Scope::blocked(), asked under the lock): a project that is gone has no row and no line of the logbook, and the answer says so
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$project
		 *	@param		bool			$on
		 *	@param		string		$by
		 *
		 *	@return 	bool|string								Whether this call opened the download; or why not: unknown (no such project, or it was removed), client (the client was deleted: the table restricts), projects (the projects cannot be looked at), wiping (a run of the test phase is not finished), busy (the database is held by another process for longer than the core waits), write
		 */
		public static function write( array &$appData, string $project, bool $on, string $by = '' ): bool|string {

			$found = Scope::get( $appData, $project );
			$client = $found === null ? null : Clients::byNumber( $appData, (string) $found['client'] );

			// A project that is not found where the projects cannot be looked at is no project that is not there
			if( $found === null )
				return Scope::project( $appData, $project ) === null ? 'projects' : 'unknown';

			if( $client === null )
				return 'client';

			$by = Scope::line( $by !== '' ? $by : Logbook::who( $appData ), 200 );

			try {
				return Db::transaction( $appData, static function() use ( &$appData, $project, $on, $client, $by ): bool|string {

					if( $on === false ) {
						Db::exec( $appData, 'DELETE FROM files_downloads WHERE project = :project', [ 'project' => $project ] );

						return false;
					}

					$blocked = Scope::blocked( $appData, $project );

					if( $blocked !== null )
						return $blocked;

					if( self::on( $appData, $project ) === true )
						return false;

					Db::exec( $appData, 'DELETE FROM files_downloads WHERE project = :project', [ 'project' => $project ] );
					Db::exec( $appData, 'INSERT INTO files_downloads ( project, client_id, at, by ) VALUES ( :project, :client, :at, :by )', [ 'project' => $project, 'client' => (int) $client['id'], 'at' => Scope::now(), 'by' => $by ] );

					$written = Logbook::add( $appData, [ 'source' => Scope::KEY, 'kind' => 'download-released', 'client_id' => (int) $client['id'], 'project' => $project, 'ref' => $project, 'by' => $by ] );

					// An opening that has no line in the logbook is not an opening: the table and the line are written together or not at all, and what the work throws takes the transaction back
					if( is_string( $written ) === true )
						throw new \PDOException( self::UNLOGGED );

					return true;
				} );
			}
			catch( \PDOException $e ) {

				if( str_contains( $e->getMessage(), 'FOREIGN KEY' ) === true )
					return 'client';

				if( $e->getMessage() === self::UNLOGGED )
					return 'write';

				// A lock that was not got - the file is held by another process longer than the core waits (SQLITE_BUSY, SQLITE_LOCKED) - is no row that was written
				if( in_array( (int) ( $e->errorInfo[1] ?? 0 ) & 0xFF, [ 5, 6 ], true ) === true )
					return 'busy';

				throw $e;
			}
		}

		/**
		 *	'/crm-documents/released': a document that is released to its client may open the files of its project in the same transaction. Heard only where crm-documents is on, and prepared only: nothing fires it yet (crm-documents will with its part for the portal). The argument is document (as Documents has it: the
		 *	project it names is what is read), download (whether the owner asked for the files to be opened), by (the account) and refusal, which a refusal of the opening is written to - the release then does not happen
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$told
		 *
		 *	@return 	void
		 */
		public static function callbackReleased( array &$appData, mixed &$told ): void {

			if( is_array( $told ) === false || ( $told['download'] ?? false ) !== true || is_array( $told['document'] ?? null ) === false || is_string( $told['document']['project'] ?? null ) === false || $told['document']['project'] === '' )
				return;

			$set = self::set( $appData, $told['document']['project'], true, is_string( $told['by'] ?? null ) === true ? $told['by'] : '' );

			if( is_string( $set ) === true )
				$told['refusal'] = [ 'status' => 409, 'message' => 'the files of the project could not be opened', 'code' => 'crm_files_release', 'params' => [], 'field' => 'download' ];
		}
	}
}

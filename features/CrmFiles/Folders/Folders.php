<?php
declare(strict_types=1);

namespace Nino\Modules\CrmFiles {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Projects;
	use Nino\Modules\Crm\Wipe;
	use Nino\Modules\Files;
	use Nino\Modules\Files\Store;

	/**
	 *	Folders		The folder of Files a project keeps its files in, and the upload folder of a client. The mapping is the table files_folders: a project, the client it was made for, the folder, the day and the account. Several projects may
	 *							name one folder - the owner points them at it by hand in the database, or a project was copied - and the rules of the strictest hold for the folder (Release::onFolder()). A row is a valid mapping only
	 *							while the project is there, belongs to the client the row names, and the folder is there and lies in the group of that client: a row that is not valid is none, and answers nothing - the folder it names is shown by
	 *							no project and handed out under no project's name (fail closed), and the status says so.
	 *
	 *							THE WAY A FOLDER IS MADE, in this order and no other (make(), and the same shape for the folders of a client that have no row, makeIn()):
	 *							1. the folder is made in Files, in the group of the client (Store::addFolder(): Files::createFolder() asks for a group that has a member, and a client has none when its first folder is made); 2. in ONE Db::transaction(),
	 *							under the write lock, nothing is written where a run of the test phase is not finished or the project is gone or cannot be looked at (Scope::blocked()), and the row is written - it names the client, and the
	 *							table restricts, so that a client that was deleted before this point is no client for it. The deletion of a client deletes its rows in a transaction and its folders after the commit, by group: the folder made
	 *							before the commit is there when the folders of the group go, or the row finds no client and the maker deletes the folder. The removal of a project deletes its rows when it is told (callbackRemoved()): the row
	 *							is there when it is told, and goes, or the project is not there when the transaction looks, and no row is written.
	 *
	 *							A FOLDER IS DELETED BY THE PACKAGE ONLY WHERE IT IS EMPTY, AND THEN BY Files::deleteFolder( ..., true ): to look whether a folder is empty and to delete it are ONE step under the lock of the index there, so that a file that is
	 *							moved into the folder at that moment is either in it when it is looked at - the folder stays - or finds no folder. The maker deletes the folder it made where no row will name it (the project is gone, a row was written
	 *							by another request, the client is gone, the test phase is not finished), and the removal of a project deletes its folder where no other project names it. A folder that is not empty stays - shut to the members of the client
	 *							(Access), named by the status line files-folders (loose) - and the owner deletes it with folder-delete, which asks the packages. A folder is never deleted for having no row: after an older backup was restored, a folder
	 *							without a row is a real folder.
	 *
	 *	@package						Dape/Nino
	 */
	class Folders {

		/**
		 *	The row of a project, valid or not
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$project
		 *
		 *	@return 	array|null								project, client_id, folder, since, by
		 */
		public static function row( array &$appData, string $project ): ?array {

			return Db::row( $appData, 'SELECT project, client_id, folder, since, by FROM files_folders WHERE project = :project', [ 'project' => $project ] );
		}

		/**
		 *	The folder a project keeps its files in
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$project
		 *
		 *	@return 	string										The id of the folder; '' where the project has none that is valid
		 */
		public static function of( array &$appData, string $project ): string {

			$row = self::row( $appData, $project );

			return $row !== null && self::valid( $appData, $row ) === true ? (string) $row['folder'] : '';
		}

		/**
		 *	Whether a row is a mapping: the project is there, it belongs to the client the row names, and the folder is there, in the group of that client
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$row
		 *
		 *	@return 	bool
		 */
		public static function valid( array &$appData, array $row ): bool {

			$project = Scope::get( $appData, (string) $row['project'] );
			$client = $project === null ? null : Clients::byNumber( $appData, (string) $project['client'] );
			$folder = preg_match( Store::ID, (string) $row['folder'] ) === 1 ? Store::folder( $appData, (string) $row['folder'] ) : null;

			return $client !== null && (int) $client['id'] === (int) $row['client_id'] && $folder !== null && $folder['group'] === Clients::group( (string) $client['number'] );
		}

		/**
		 *	The projects whose valid mapping names a folder
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$folder
		 *
		 *	@return 	array											Each as Projects::get() has it, with client_id; in the order of the ids
		 */
		public static function projectsOf( array &$appData, string $folder ): array {

			$found = [];

			foreach( Db::rows( $appData, 'SELECT project, client_id, folder, since, by FROM files_folders WHERE folder = :folder ORDER BY project', [ 'folder' => $folder ] ) as $row )
				if( self::valid( $appData, $row ) === true ) {
					$project = (array) Scope::get( $appData, (string) $row['project'] );
					$found[] = $project + [ 'client_id' => (int) $row['client_id'] ];
				}

			return $found;
		}

		/**
		 *	Every valid mapping, by project
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											project id => folder id
		 */
		public static function all( array &$appData ): array {

			$all = [];

			foreach( Db::rows( $appData, 'SELECT project, client_id, folder, since, by FROM files_folders ORDER BY project' ) as $row )
				if( self::valid( $appData, $row ) === true )
					$all[(string) $row['project']] = (string) $row['folder'];

			return $all;
		}

		/**
		 *	The rows that are no mapping any more, for the status: the project is gone, or it belongs to another client now, or the folder is gone or lies in another group
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											The rows
		 */
		public static function stray( array &$appData ): array {

			return array_values( array_filter( Db::rows( $appData, 'SELECT project, client_id, folder, since, by FROM files_folders ORDER BY project' ), static function( array $row ) use ( &$appData ): bool { return self::valid( $appData, $row ) === false; } ) );
		}

		/**
		 *	The name of a folder made for a project: its title, as a folder is named
		 *
		 *	@param		array 		$project
		 *
		 *	@return 	string
		 */
		public static function named( array $project ): string {

			return mb_substr( Store::cleanFolder( (string) $project['title'] ), 0, Store::FOLDER_LENGTH, 'UTF-8' );
		}

		/**
		 *	Make the folder of a project: the folder in Files, then the row written in one transaction that is told what stands in the way (see the class). A project that has a folder already is answered with it, and nothing is made. A person acts: the
		 *	permission of the panel of Files is asked first, and a folder is made for nobody that has not got it
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$project
		 *	@param		string		$by						The account that asks
		 *
		 *	@return 	array|string							folder (as Files has it) and made (whether this call made it); or why not: denied (no permission of Files), unknown (no such project), client (no client, or it was deleted), inactive (the client is switched off), index (the index of Files cannot be read), projects (the projects cannot be looked at), wiping (a run of the test phase is not finished), write
		 */
		public static function make( array &$appData, string $project, string $by = '' ): array|string {

			if( \Nino\Auth::checkPermission( $appData, Files::MANAGE_PERM ) === false )
				return 'denied';

			$found = Scope::get( $appData, $project );
			$client = $found === null ? null : Clients::byNumber( $appData, (string) $found['client'] );

			// A project that is not found where the projects cannot be looked at is no project that is not there
			if( $found === null )
				return Scope::project( $appData, $project ) === null ? 'projects' : 'unknown';

			if( $client === null )
				return 'client';

			if( $client['active'] !== true )
				return 'inactive';

			if( Scope::state( $appData ) === 'unreadable' )
				return 'index';

			$have = self::of( $appData, $project );

			if( $have !== '' )
				return [ 'folder' => (array) Store::folder( $appData, $have ), 'made' => false ];

			// Nothing is made while a run of the test phase is not finished; the transaction of attach() asks it under the lock
			if( Wipe::unfinished( $appData ) === true )
				return 'wiping';

			$added = Store::addFolder( $appData, Clients::group( (string) $client['number'] ), self::named( $found ) );

			if( is_string( $added ) === true )
				return 'write';

			// The folder is the maker's until a row names it: attach() deletes it where none will
			$attached = self::attach( $appData, $project, (int) $client['id'], $added['id'], $by );

			if( is_array( $attached ) === true )
				return [ 'folder' => (array) Store::folder( $appData, (string) $attached['folder'] ), 'made' => false ];

			if( $attached !== '' )
				return $attached;

			return [ 'folder' => $added, 'made' => true ];
		}

		/**
		 *	The row for a folder that was made: step 2 of the way a folder is made. A row the project has already - one that is a mapping, which another request wrote first - stays, and is answered; one that is no mapping is replaced.
		 *	Where the row is not written the folder is deleted - by Files::deleteFolder( ..., true ), so that nothing that was put into it meanwhile goes with it, and a folder that is not empty stays, empty of the maker's meaning and named
		 *	by the status
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$project
		 *	@param		int				$client
		 *	@param		string		$folder				The id of the folder the caller made
		 *	@param		string		$by
		 *
		 *	@return 	array|string							'' where the row is written; the row that was there (a mapping) as a list with folder; or why not: client (the client was deleted), unknown (the project was removed), projects (the projects cannot be looked at), wiping (a run of the test phase is not finished), busy (another process holds the database longer than the core waits: nothing was written), write
		 */
		public static function attach( array &$appData, string $project, int $client, string $folder, string $by ): array|string {

			$kept = null;

			try {
				$wrote = Db::transaction( $appData, function() use ( &$appData, $project, $client, $folder, $by, &$kept ): string {

					// What stands in the way is asked under the write lock, and nothing is written for it: a run of the test phase that is not finished, a project that is gone, projects that cannot be looked at
					$blocked = Scope::blocked( $appData, $project );

					if( $blocked !== null )
						return $blocked;

					$row = self::row( $appData, $project );

					if( $row !== null && self::valid( $appData, $row ) === true ) {
						$kept = $row;

						return 'kept';
					}

					Db::exec( $appData, 'DELETE FROM files_folders WHERE project = :project', [ 'project' => $project ] );
					Db::exec( $appData, 'INSERT INTO files_folders ( project, client_id, folder, since, by ) VALUES ( :project, :client, :folder, :since, :by )',
						[ 'project' => $project, 'client' => $client, 'folder' => $folder, 'since' => Scope::now(), 'by' => Scope::line( $by ) ] );

					return 'written';
				} );
			}
			catch( \PDOException $e ) {

				// The client is not there: the table restricts, and the folder is deleted where it is empty
				if( str_contains( $e->getMessage(), 'FOREIGN KEY' ) === true ) {
					self::drop( $appData, $folder );

					return 'client';
				}

				// A lock that was not got - another process holds the file longer than the core waits (SQLITE_BUSY, SQLITE_LOCKED) - is no row that was written: nothing names the folder, and it is deleted where it is empty. Any other failure of the database is
				// the caller's, and the folder stays: whether the row was kept is not known
				if( in_array( (int) ( $e->errorInfo[1] ?? 0 ) & 0xFF, [ 5, 6 ], true ) === true ) {
					self::drop( $appData, $folder );

					return 'busy';
				}

				throw $e;
			}

			// A client that is gone has no folders: where the folder was made after the folders of its group were deleted, nobody else deletes it
			if( $wrote !== 'written' && Clients::get( $appData, $client ) === null ) {
				self::drop( $appData, $folder );

				return 'client';
			}

			if( $wrote !== 'written' )
				self::drop( $appData, $folder );

			if( $wrote === 'kept' )
				return (array) $kept;

			if( $wrote !== 'written' )
				return $wrote;

			return '';
		}

		/**
		 *	A folder in the group of a client that no project names: the folder is made, then the client is looked at a second time - where it was deleted meanwhile the folder is deleted - and the answer is the folder. A person acts: the permission of the panel of Files is asked first
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it
		 *	@param		string		$name
		 *
		 *	@return 	array|string							The folder as Files has it; or why not: denied, inactive, client (it was deleted), wiping (a run of the test phase is not finished), empty, long, write
		 */
		public static function makeIn( array &$appData, array $client, string $name ): array|string {

			if( \Nino\Auth::checkPermission( $appData, Files::MANAGE_PERM ) === false )
				return 'denied';

			if( $client['active'] !== true )
				return 'inactive';

			// A folder of Files is no row of the database, so nothing here is held by its lock: this is the state of the moment, and what a run of the test phase that begins after it leaves is the business of settle() and the grave stone of the group
			if( Wipe::unfinished( $appData ) === true )
				return 'wiping';

			$group = Clients::group( (string) $client['number'] );
			$added = Store::addFolder( $appData, $group, $name );

			return is_string( $added ) === true ? $added : self::settle( $appData, (int) $client['id'], $group, $added );
		}

		/**
		 *	The last step of a folder that has no row: the client is looked at a second time, and where it was deleted meanwhile the folder is deleted where it is empty - the deletion of the client has been through before the folder was there,
		 *	and nothing else will delete it
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$client
		 *	@param		string		$group
		 *	@param		array 		$folder				As Files has it
		 *
		 *	@return 	array|string							The folder; or client where it was deleted
		 */
		public static function settle( array &$appData, int $client, string $group, array $folder ): array|string {

			if( Scope::stillThere( $appData, $client, $group ) === false ) {
				self::drop( $appData, (string) $folder['id'] );

				return 'client';
			}

			return $folder;
		}

		/**
		 *	The folder the members of a client's group upload into
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	array|null								The folder as Files has it; null for a group without one
		 */
		public static function uploadFolder( array &$appData, array $client ): ?array {

			foreach( Store::folders( $appData, Clients::group( (string) $client['number'] ) ) as $folder )
				if( $folder['upload'] === true )
					return $folder;

			return null;
		}

		/**
		 *	Make the upload folder of a client where it has none: a folder in its group named by its number and its title, marked as the folder the group uploads into. One at a time, whoever asks: two calls at once make one
		 *	folder. A folder that was made and could not be marked stays a folder of the client, and one whose client was deleted while it was made is deleted where it is empty. A person acts: the permission of the panel of Files is asked first
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it
		 *
		 *	@return 	array|string							The folder, as uploadFolder() has it; or why not: denied, inactive, client, wiping (a run of the test phase is not finished), write
		 */
		public static function makeUploadFolder( array &$appData, array $client ): array|string {

			if( \Nino\Auth::checkPermission( $appData, Files::MANAGE_PERM ) === false )
				return 'denied';

			if( $client['active'] !== true )
				return 'inactive';

			if( \Nino\Filesystem::lockFile( $appData, '/data/crm-files-upload-folder' ) === false )
				return 'write';

			try {
				$have = self::uploadFolder( $appData, $client );

				if( $have !== null )
					return $have;

				$name = mb_substr( Store::cleanFolder( (string) $client['number']. ' '. (string) $client['title'] ), 0, Store::FOLDER_LENGTH, 'UTF-8' );
				$folder = self::makeIn( $appData, $client, $name );

				if( is_string( $folder ) === true )
					return in_array( $folder, [ 'client', 'wiping' ], true ) === true ? $folder : 'write';

				$marked = Files::markFolder( $appData, (string) $folder['id'], true );

				if( is_string( $marked ) === true ) {

					// A client that was deleted meanwhile is the answer, not a failure of the write, and its folder goes with its group; where the client is there the folder stays - empty, and a folder of the client like any other
					if( Scope::stillThere( $appData, (int) $client['id'], Clients::group( (string) $client['number'] ) ) === true )
						return 'write';

					self::drop( $appData, (string) $folder['id'] );

					return 'client';
				}

				return $marked;
			}
			finally {
				\Nino\Filesystem::unlockFile( $appData, '/data/crm-files-upload-folder' );
			}
		}

		/**
		 *	'/crm/project/added': the form of a project says folder where the owner asked for one. No folder is made for a project that nobody asked it for; one that is asked for and cannot be made takes the project back. The refusal is 403 where
		 *	the account lacks the permission of Files, and 409 for every other reason
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$told				project, client (the number), posted and refusal
		 *
		 *	@return 	void
		 */
		public static function callbackAdded( array &$appData, mixed &$told ): void {

			if( is_array( $told ) === false || is_string( $told['project'] ?? null ) === false || ( $told['posted'][Scope::KEY]['folder'] ?? false ) !== true )
				return;

			$made = self::make( $appData, $told['project'], \Nino\Modules\Crm\Logbook::who( $appData ) );

			if( is_array( $made ) === false )
				$told['refusal'] = [ 'status' => match( $made ) { 'denied' => 403, 'busy' => 503, default => 409 }, 'message' => 'the folder of the project could not be made', 'code' => 'crm_files_folder_'. $made, 'params' => [], 'field' => 'folder' ];
		}

		/**
		 *	'/crm/project/removed': the rows of a project that is gone go with it, and so does its folder where it is EMPTY and no other project names it: Files::deleteFolder( ..., true ) looks and deletes in one step, so that a file moved into
		 *	the folder at that moment is never lost with it - the folder stays then, shut to the members of the client, named by the status line files-folders (loose), and the owner deletes it with folder-delete. A folder with files in it is
		 *	the client's and stays whatever happened to the project. Where the account lacks the permission of Files, or the index cannot be written, the folder stays as well
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$told				project
		 *
		 *	@return 	void
		 */
		public static function callbackRemoved( array &$appData, mixed &$told ): void {

			if( is_array( $told ) === false || is_string( $told['project'] ?? null ) === false )
				return;

			$row = self::row( $appData, $told['project'] );

			Db::exec( $appData, 'DELETE FROM files_folders WHERE project = :project', [ 'project' => $told['project'] ] );
			Db::exec( $appData, 'DELETE FROM files_downloads WHERE project = :project', [ 'project' => $told['project'] ] );

			// A folder that another project names is that project's too
			if( $row !== null && Db::row( $appData, 'SELECT project FROM files_folders WHERE folder = :folder', [ 'folder' => $row['folder'] ] ) === null )
				self::drop( $appData, (string) $row['folder'] );
		}

		/**
		 *	Delete a folder that nothing names where it is empty: ONE step in Files, under the lock of its index. A folder that has a file stays, and so does one the owner may not delete or that a package holds; the answer is not needed - what stays is named by the status
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$folder
		 *
		 *	@return 	void
		 */
		private static function drop( array &$appData, string $folder ): void {

			if( preg_match( Store::ID, $folder ) === 1 )
				Files::deleteFolder( $appData, $folder, true );
		}

		/**
		 *	'/crm/client/added': the form of a client says upload where the owner asked for the upload folder of the client. The answer to the page names the folder, or says why there is none
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$told				client, posted and answers
		 *
		 *	@return 	void
		 */
		public static function callbackClientAdded( array &$appData, mixed &$told ): void {

			if( is_array( $told ) === false || is_array( $told['client'] ?? null ) === false || ( $told['posted'][Scope::KEY]['upload'] ?? false ) !== true )
				return;

			$folder = self::makeUploadFolder( $appData, $told['client'] );

			$told['answers'][Scope::KEY] = is_array( $folder ) === true ? [ 'folder' => (string) $folder['id'] ] : [ 'folder' => '', 'refused' => $folder ];
		}
	}
}

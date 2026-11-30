<?php
declare(strict_types=1);

namespace Nino\Modules\CrmFiles {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Projects;
	use Nino\Modules\Crm\Surface\Texts;
	use Nino\Modules\Files\Store;

	/**
	 *	Status		The lines of the status of the CRM that are the files': the index of Files can be read (files-index), ZipArchive is there (files-zip, a hint), the rows that name a project's folder are mappings (files-folders), no ZIP of a request that
	 *								was killed is left in /data/crm-zip (files-zip-left, a hint) the folders of the groups of clients belong to a client (files-groups, a hint) and no group of a deleted client is still being closed (files-closing, with a fix that takes the mark from a group whose folders are gone). files-folders also names the folders of clients that no project names and that hold no file (loose): shut to the members, deleted by the owner only. A line says its label and its sentence itself, in the language of the person who looks,
	 *								from the words of the surface. A state is a read: nothing here makes a file or a row.
	 *
	 *								The two lines with a fix mend what is the package's alone: files-folders deletes the rows whose project or whose folder is gone - the row of a project that belongs to another client now stays, as the owner may have
	 *								moved it on purpose -, and never a folder; files-zip-left deletes the ZIPs that are older than an hour. A folder that no row names is never deleted: after an older backup was restored it is a real folder.
	 *								Where the index of Files cannot be read, neither the state nor the fix says anything of the folders: it cannot be judged, and what cannot be judged is not deleted. A project is gone where the core says it is
	 *								(Projects::exists(), asked for each row: it reads from the disk, and throws where the type of the projects cannot be read) - a row whose project cannot be looked at is neither stray nor deleted, the state says projects and the fix says so.
	 *								The core declares no call that tells a type file that is an array and no list of projects from one that has no project: exists() answers that no project is there, and the fix deletes the rows then.
	 *
	 *	@package						Dape/Nino
	 */
	class Status {

		/**
		 *	Enter the lines
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool											Whether every line was taken
		 */
		public static function register( array &$appData ): bool {

			$taken = true;

			foreach( [
				[ 'files-index', 600, 'index', false, null ], [ 'files-zip', 610, 'zip', true, null ], [ 'files-folders', 620, 'folders', false, 'fixFolders' ],
				[ 'files-zip-left', 630, 'left', true, 'fixLeft' ], [ 'files-groups', 640, 'groups', true, null ], [ 'files-closing', 650, 'closing', false, 'fixClosing' ],
			] as [ $key, $rank, $method, $hint, $fix ] )
				$taken = \Nino\Modules\Crm\Status::add( $appData, [ 'package' => Scope::KEY, 'key' => $key, 'rank' => $rank, 'state' => [ self::class, $method ], 'hint' => $hint ] + ( $fix === null ? [] : [ 'fix' => [ self::class, $fix ] ] ) ) === true && $taken === true;

			return $taken;
		}

		/**
		 *	The index of Files can be read
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											state ok (also where there is no file yet) or unreadable
		 */
		public static function index( array &$appData ): array {

			return self::line( $appData, 'files-index', match( Scope::state( $appData ) ) { 'unreadable' => 'unreadable', 'off' => 'off', default => 'ok' } );
		}

		/**
		 *	ZipArchive is there
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											state ok or missing
		 */
		public static function zip( array &$appData ): array {

			return self::line( $appData, 'files-zip', Scope::state( $appData ) === 'off' ? 'off' : ( Zip::available() === true ? 'ok' : 'missing' ) ) + ( Scope::state( $appData ) === 'off' ? [ 'fixable' => false ] : [] );
		}

		/**
		 *	The rows that are no mapping
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											state ok, loose, stray (with count), projects (the projects of a row cannot be looked at) or index (the index of Files cannot be read: nothing is said)
		 */
		public static function folders( array &$appData ): array {

			if( Scope::state( $appData ) !== 'ok' ) {

				// Nothing to judge where there is no row and the index is only not there yet
				if( Scope::state( $appData ) === 'none' && (int) ( Db::row( $appData, 'SELECT COUNT(*) AS n FROM files_folders' )['n'] ?? 1 ) === 0 )
					return self::line( $appData, 'files-folders', 'ok' ) + [ 'fixable' => false ];

				return self::line( $appData, 'files-folders', Scope::state( $appData ) === 'off' ? 'off' : 'index' ) + [ 'fixable' => false ];
			}

			$stray = Folders::stray( $appData );

			// A row whose project cannot be looked at is judged by nothing: where the core says that nobody knows which projects there are, the row is neither stray nor deleted
			foreach( $stray as $row )
				if( Scope::project( $appData, (string) $row['project'] ) === null )
					return self::line( $appData, 'files-folders', 'projects' ) + [ 'fixable' => false ];

			if( $stray === [] ) {

				$loose = self::loose( $appData );

				if( $loose !== [] )
					return self::line( $appData, 'files-folders', 'loose', [ 'count' => count( $loose ), 'fixable' => false ], [ (string) count( $loose ) ] );
			}

			return self::line( $appData, 'files-folders', $stray === [] ? 'ok' : 'stray', [ 'count' => count( $stray ) ], [ (string) count( $stray ) ] );
		}

		/**
		 *	Delete the rows whose project or whose folder is gone, each judged for itself: the project by Projects::exists(), the folder by the index of Files
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	true|string								true where they are deleted; else the reason - index (the index of Files cannot be read) or projects (the projects of a row cannot be looked at: the rows that could be judged are done, the others stay)
		 */
		public static function fixFolders( array &$appData ): true|string {

			// Not where the index of Files cannot be looked at: a folder that is not found there is no folder that is gone
			if( Scope::state( $appData ) !== 'ok' )
				return 'index';

			$unsure = false;

			foreach( Folders::stray( $appData ) as $row ) {

				$there = Scope::project( $appData, (string) $row['project'] );

				if( $there === null ) {
					$unsure = true;

					continue;
				}

				if( $there === false || preg_match( Store::ID, (string) $row['folder'] ) !== 1 || Store::folder( $appData, (string) $row['folder'] ) === null )
					Db::exec( $appData, 'DELETE FROM files_folders WHERE project = :project AND folder = :folder AND client_id = :client', [ 'project' => $row['project'], 'folder' => $row['folder'], 'client' => (int) $row['client_id'] ] );
			}

			return $unsure === true ? 'projects' : true;
		}

		/**
		 *	The folders of clients that no project names and that hold no file: what a folder that was made for a project that is gone, or for one another package took back, is, and what the owner made and left empty. They are shut to
		 *	the members; the owner deletes them with folder-delete, which asks the packages. Nothing else of the package deletes a folder that has a file: the removal of a project and the maker delete an empty one in ONE step of Files (Files::deleteFolder() with onlyEmpty), and a folder that is not empty stays
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											The folders
		 */
		private static function loose( array &$appData ): array {

			$index = Store::read( $appData );
			$filled = array_flip( array_column( $index['files'], 'folder' ) );
			$loose = [];

			foreach( $index['folders'] as $id => $folder )
				if( preg_match( Clients::GROUP, (string) $folder['group'] ) === 1 && $folder['upload'] !== true && isset( $filled[(string) $id] ) === false
					&& Clients::ofGroup( $appData, (string) $folder['group'] ) !== null && Folders::projectsOf( $appData, (string) $id ) === [] )
					$loose[] = [ 'id' => (string) $id ] + $folder;

			return $loose;
		}

		/**
		 *	The groups of deleted clients whose folders are not gone: their folders are shut to everybody (Scope::closing())
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											state ok, closing (with count) or index
		 */
		public static function closing( array &$appData ): array {

			if( in_array( Scope::state( $appData ), [ 'unreadable', 'off' ], true ) === true )
				return self::line( $appData, 'files-closing', Scope::state( $appData ) === 'off' ? 'off' : 'index' ) + [ 'fixable' => false ];

			$count = count( Db::rows( $appData, 'SELECT grp FROM files_closing' ) );

			return self::line( $appData, 'files-closing', $count === 0 ? 'ok' : 'closing', [ 'count' => $count ], [ (string) $count ] );
		}

		/**
		 *	Take the mark away from the groups that have no folder left in Files. A group whose folders are there stays shut: they are deleted by the step of the deletion of the client, or by the owner
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	true|string
		 */
		public static function fixClosing( array &$appData ): true|string {

			if( in_array( Scope::state( $appData ), [ 'unreadable', 'off' ], true ) === true )
				return 'index';

			$left = false;

			foreach( Db::rows( $appData, 'SELECT grp FROM files_closing' ) as $row )
				if( Store::folders( $appData, (string) $row['grp'] ) === [] )
					Db::exec( $appData, 'DELETE FROM files_closing WHERE grp = :group', [ 'group' => $row['grp'] ] );
				else
					$left = true;

			return $left === true ? 'left' : true;
		}

		/**
		 *	The ZIPs of killed requests that lie in /data/crm-zip
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											state ok or left (with count)
		 */
		public static function left( array &$appData ): array {

			if( Scope::state( $appData ) === 'off' )
				return self::line( $appData, 'files-zip-left', 'off' ) + [ 'fixable' => false ];

			$count = count( self::stale( $appData ) );

			return self::line( $appData, 'files-zip-left', $count === 0 ? 'ok' : 'left', [ 'count' => $count ], [ (string) $count ] );
		}

		/**
		 *	Delete them
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	true|string
		 */
		public static function fixLeft( array &$appData ): true|string {

			if( Scope::state( $appData ) === 'off' )
				return 'off';

			Zip::sweep( $appData );

			return self::stale( $appData ) === [] ? true : 'left';
		}

		/**
		 *	The folders of the groups of clients that no client has: files that belong to nobody - the client was deleted and the step that deletes its folders is not through, or a number was typed in Members
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											state ok, orphans (with count) or index
		 */
		public static function groups( array &$appData ): array {

			if( in_array( Scope::state( $appData ), [ 'unreadable', 'off' ], true ) === true )
				return self::line( $appData, 'files-groups', Scope::state( $appData ) === 'off' ? 'off' : 'index' ) + [ 'fixable' => false ];

			$orphans = 0;
			$known = [];

			foreach( Store::read( $appData )['folders'] as $folder ) {

				if( preg_match( Clients::GROUP, (string) $folder['group'] ) !== 1 )
					continue;

				$known[$folder['group']] ??= Clients::ofGroup( $appData, (string) $folder['group'] ) !== null;

				if( $known[$folder['group']] === false )
					$orphans++;
			}

			return self::line( $appData, 'files-groups', $orphans === 0 ? 'ok' : 'orphans', [ 'count' => $orphans ], [ (string) $orphans ] );
		}

		/**
		 *	The ZIPs of this package that are older than an hour
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											The paths
		 */
		private static function stale( array &$appData ): array {

			$directory = \Nino\Filesystem::path( $appData, Zip::DIRECTORY );

			return array_values( array_filter( array_merge( glob( $directory. '/{files,uploads}-*.zip', GLOB_BRACE ) ?: [], glob( $directory. '/{files,uploads}-*.zip.*', GLOB_BRACE ) ?: [] ),
				static fn( string $path ): bool => is_file( $path ) === true && (int) @filemtime( $path ) < time() - Zip::STALE ) );
		}

		/**
		 *	One line as the status draws it: the state, its label and its sentence in the language of the person who looks
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key
		 *	@param		string		$state
		 *	@param		array 		$values				More values the screens may use
		 *	@param		array 		$params				The values of the sentence
		 *
		 *	@return 	array
		 */
		private static function line( array &$appData, string $key, string $state, array $values = [], array $params = [] ): array {

			$sentence = Texts::word( $appData, 'files.detail-'. $key. '-'. $state );

			return [ 'state' => $state, 'label' => Texts::word( $appData, 'files.line-'. $key ), 'detail' => $params === [] ? $sentence : vsprintf( $sentence, $params ) ] + $values;
		}
	}
}

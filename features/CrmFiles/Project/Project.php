<?php
declare(strict_types=1);

namespace Nino\Modules\CrmFiles {

	use Nino\Modules\Crm\Api as Endpoint;
	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Projects;
	use Nino\Modules\Crm\Values;
	use Nino\Modules\Files;
	use Nino\Modules\Files\Store;

	/**
	 *	Project		What the tab Files of a project in the surface reads and does: the file half of the card of a project (the folder, its files, the download, the marks), the download of its files for its client, the mark Final, the
	 *								folders - the folder of a project, the folders of a client's group, the upload folder - and the owner's own upload, change, mail and removal of a file. The work of the files is Files' (its operations of the owner, which
	 *								ask the permission of its panel themselves, and its store, whose callers decide who may); what this adds is that every one of the actions is for the folders of the clients and for no others (404 crm_files_group, crm_files_folder,
	 *								crm_files_unknown, alike for an id that is none, one nobody has and one of a group that is no client's), and that Files asks the packages (Held) under the lock of its index before a change that takes a file away, moves it, renames it or writes it over.
	 *
	 *								crm-files/project					id (a project): the card's file half
	 *								crm-files/download				id (a project), on: whether its client may download its files
	 *								crm-files/final						id (a file), on: the mark Final of the owner (a flag of Files, which nothing of the package reads as an approval)
	 *								crm-files/upload-folder		client (an id): the folder the group of the client uploads into, made where there is none
	 *								crm-files/overview				client (an id), folder (an id, none): what Files lists of the group of the client
	 *								crm-files/folder-make			id (a project): the folder of the project, made in the group of its client with the row that names it
	 *								crm-files/folder-add			client (an id), name: another folder in the group of a client
	 *								crm-files/folder-rename		id, name
	 *								crm-files/folder-delete		id: the folder and its files; a package that holds the folder or one of its files refuses it (409)
	 *								crm-files/upload					a chunk of the owner's upload into a folder of a client (multipart: the part chunk and the fields of Files')
	 *								crm-files/change					id and any of visible, final, folder, name: as Files::change() takes them; Files asks the packages for a move and for another name
	 *								crm-files/notify					ids: the mail of Files to the group about files that are visible
	 *								crm-files/remove					id: the bytes go from the server and the entry stays; a package may hold it
	 *
	 *	@package						Dape/Nino
	 */
	class Project {

		/**
		 *	The actions of the package that are the project's
		 *
		 *	@return 	array											action => [ class, method ]
		 */
		public static function actions(): array {

			return [
				'crm-files/project'       => [ self::class, 'apiProject' ],
				'crm-files/download'      => [ self::class, 'apiDownload' ],
				'crm-files/final'         => [ self::class, 'apiFinal' ],
				'crm-files/upload-folder' => [ self::class, 'apiUploadFolder' ],
				'crm-files/overview'      => [ self::class, 'apiOverview' ],
				'crm-files/folder-make'   => [ self::class, 'apiFolderMake' ],
				'crm-files/folder-add'    => [ self::class, 'apiFolderAdd' ],
				'crm-files/folder-rename' => [ self::class, 'apiFolderRename' ],
				'crm-files/folder-delete' => [ self::class, 'apiFolderDelete' ],
				'crm-files/upload'        => [ self::class, 'apiUpload' ],
				'crm-files/change'        => [ self::class, 'apiChange' ],
				'crm-files/notify'        => [ self::class, 'apiNotify' ],
				'crm-files/remove'        => [ self::class, 'apiRemove' ],
			];
		}

		/**
		 *	The file half of a project's card
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiProject( array &$appData, array &$request ): void {

			if( Guard::reading( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$found = self::projectOf( $appData, $request );

				if( $found === null )
					return;

				[ $project, $client ] = $found;
				$id = (string) $project['id'];
				$folder = Folders::of( $appData, $id );
				$entry = $folder === '' ? null : Store::folder( $appData, $folder );
				$files = $entry === null ? [] : Store::files( $appData, $folder );
				$state = Release::state( $appData, $id );

				\Nino\Http::ok( $request, [
					'project'  => $project + $state,
					'client'   => [ 'id' => $client['id'], 'number' => $client['number'], 'title' => $client['title'], 'active' => $client['active'] ],
					'folder'   => $entry === null ? null : [ 'id' => $entry['id'], 'name' => $entry['name'] ],
					'list'     => Rows::shown( $appData, $files ),
					'allowed'  => \Nino\Auth::checkPermission( $appData, Files::MANAGE_PERM ),
					'withheld' => Access::withheld( $appData, $id, (int) $client['id'] ),
					'notify'   => \Nino\Modules\Crm\Settings::get( $appData, 'notify_files' ) === '1',
					'limits'   => $entry === null ? null : [ 'chunk' => Store::chunkBytes( $appData ), 'max' => Store::maxBytes( $appData ), 'php' => \Nino\Images::limits()['php'], 'quota' => Store::quotaBytes( $appData ), 'used' => Store::used( $appData, (string) $entry['group'] ) ],
				] );
			} );
		}

		/**
		 *	Switch the download of the files of a project on or off: id and on (true or false). Answers the project's id and its state
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiDownload( array &$appData, array &$request ): void {

			// What hands the files of a project to its client is the owner's of Files as well: the two permissions, as for every action that changes a file or hands it on. The index is not asked for - the download can be closed whatever the index is
			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false || Values::permit( $appData, $request, Files::MANAGE_PERM ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$id = Values::string( $data, 'id' );

				if( is_bool( $data['on'] ?? null ) === false ) {
					\Nino\Http::fail( $request, 400, 'on is true or false', 'crm_files_format', [], 'on' );

					return;
				}

				if( preg_match( Projects::ID, $id ) !== 1 ) {
					\Nino\Http::fail( $request, 404, 'there is no such project', 'crm_files_project', [], 'id' );

					return;
				}

				$user = \Nino\Auth::getCurrentUser( $appData );
				$state = Release::set( $appData, $id, $data['on'], $user === false ? '' : (string) $user['mail'] );

				if( is_string( $state ) === true ) {

					if( in_array( $state, [ 'write', 'projects', 'wiping', 'busy' ], true ) === true )
						Guard::refuse( $appData, $request, $state );
					else
						\Nino\Http::fail( $request, 404, 'there is no such project', 'crm_files_project', [], 'id' );

					return;
				}

				Endpoint::made( $appData, ( $data['on'] === true ? 'Opened' : 'Closed' ). ' the download of project '. $id );
				\Nino\Http::ok( $request, [ 'id' => $id, 'download' => $state['download'], 'download_at' => $state['download_at'] ] );
			} );
		}

		/**
		 *	Mark a file as final or take the mark off: id (the file) and on (true or false)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiFinal( array &$appData, array &$request ): void {

			if( Guard::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();

				if( is_bool( $data['on'] ?? null ) === false ) {
					\Nino\Http::fail( $request, 400, 'on is true or false', 'crm_files_format', [], 'on' );

					return;
				}

				$found = Guard::fileOf( $appData, $request, Values::string( $data, 'id' ) );

				if( $found === null )
					return;

				// A file that was removed from the server is no file to hand over
				if( isset( $found[0]['gone'] ) === true ) {
					Guard::refuse( $appData, $request, 'gone' );

					return;
				}

				$saved = Files::change( $appData, (string) $found[0]['id'], [ 'final' => $data['on'] ], false );

				if( is_string( $saved ) === true ) {
					Guard::refuse( $appData, $request, $saved );

					return;
				}

				Endpoint::made( $appData, ( $data['on'] === true ? 'Marked' : 'Unmarked' ). ' file '. $found[0]['id']. ' as final' );
				\Nino\Http::ok( $request, [ 'id' => $found[0]['id'], 'final' => $saved['file']['final'] ] );
			} );
		}

		/**
		 *	The upload folder of a client: client (an id)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiUploadFolder( array &$appData, array &$request ): void {

			if( Guard::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$client = self::clientOf( $appData, $request, Values::string( Values::posted(), 'client' ) );

				if( $client === null )
					return;

				$folder = Folders::makeUploadFolder( $appData, $client );

				if( is_string( $folder ) === true ) {
					Guard::refuse( $appData, $request, $folder );

					return;
				}

				Endpoint::made( $appData, 'Made the upload folder '. $folder['id']. ' of client '. $client['id'] );
				\Nino\Http::ok( $request, [ 'folder' => [ 'id' => $folder['id'], 'name' => $folder['name'], 'upload' => $folder['upload'] ] ] );
			} );
		}

		/**
		 *	What Files lists of the group of a client: its folders, and the files of the folder that is asked for
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiOverview( array &$appData, array &$request ): void {

			if( Guard::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$client = self::clientOf( $appData, $request, Values::string( $data, 'client' ) );

				if( $client === null )
					return;

				$group = Clients::group( (string) $client['number'] );
				$folder = Values::string( $data, 'folder' );

				if( $folder !== '' ) {

					$one = Guard::folderOf( $appData, $request, $folder );

					if( $one === null )
						return;

					if( $one[0]['group'] !== $group ) {
						Guard::refuse( $appData, $request, 'folder' );

						return;
					}
				}

				$overview = Files::overview( $appData, $group, $folder );

				if( is_string( $overview ) === true ) {
					Guard::refuse( $appData, $request, $overview );

					return;
				}

				// Files falls back to no group for one it does not know - a client with no account and no folder: the answer is the group that was asked for, and nothing of another
				$overview['folders'] = array_values( array_filter( $overview['folders'], static fn( array $one ): bool => $one['group'] === $group ) );
				$overview['files'] = Rows::shown( $appData, array_values( array_filter( $overview['files'], static fn( array $one ): bool => in_array( $one['folder'], array_column( $overview['folders'], 'id' ), true ) ) ) );

				\Nino\Http::ok( $request, [ 'group' => $group ] + array_diff_key( $overview, [ 'groups' => 0, 'members' => 0, 'group' => 0 ] ) );
			} );
		}

		/**
		 *	The folder of a project: id (the project)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiFolderMake( array &$appData, array &$request ): void {

			if( Guard::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$id = Values::string( Values::posted(), 'id' );

				if( preg_match( Projects::ID, $id ) !== 1 ) {
					\Nino\Http::fail( $request, 404, 'there is no such project', 'crm_files_project', [], 'id' );

					return;
				}

				$user = \Nino\Auth::getCurrentUser( $appData );
				$made = Folders::make( $appData, $id, $user === false ? '' : (string) $user['mail'] );

				if( is_string( $made ) === true ) {

					if( $made === 'unknown' )
						\Nino\Http::fail( $request, 404, 'there is no such project', 'crm_files_project', [], 'id' );
					else
						Guard::refuse( $appData, $request, $made );

					return;
				}

				if( $made['made'] === true )
					Endpoint::made( $appData, 'Made folder '. $made['folder']['id']. ' for project '. $id );

				\Nino\Http::ok( $request, [ 'folder' => [ 'id' => $made['folder']['id'], 'name' => $made['folder']['name'] ], 'made' => $made['made'] ] );
			} );
		}

		/**
		 *	Another folder in the group of a client: client (an id) and name
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiFolderAdd( array &$appData, array &$request ): void {

			if( Guard::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$client = self::clientOf( $appData, $request, Values::string( $data, 'client' ) );

				if( $client === null || Guard::nameOf( $request, $data ) === null )
					return;

				$folder = Folders::makeIn( $appData, $client, $data['name'] );

				if( is_string( $folder ) === true ) {
					Guard::refuse( $appData, $request, $folder );

					return;
				}

				Endpoint::made( $appData, 'Made folder '. $folder['id']. ' for client '. $client['id'] );
				\Nino\Http::ok( $request, [ 'folder' => [ 'id' => $folder['id'], 'name' => $folder['name'], 'upload' => $folder['upload'] ] ] );
			} );
		}

		/**
		 *	Rename a folder of a client: id and name. A package may hold the folder (Files asks the hook with the change rename and no file, under the lock of its index, where the name is another one)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiFolderRename( array &$appData, array &$request ): void {

			if( Guard::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$found = Guard::folderOf( $appData, $request, Values::string( $data, 'id' ), 'id' );

				if( $found === null || Guard::nameOf( $request, $data ) === null )
					return;

				$renamed = Files::renameFolder( $appData, (string) $found[0]['id'], $data['name'] );

				if( is_string( $renamed ) === true ) {
					Guard::refuse( $appData, $request, $renamed );

					return;
				}

				Endpoint::made( $appData, 'Renamed folder '. $found[0]['id'] );
				\Nino\Http::ok( $request, [ 'folder' => [ 'id' => $renamed['id'], 'name' => $renamed['name'], 'upload' => $renamed['upload'] ] ] );
			} );
		}

		/**
		 *	Delete a folder of a client with its files: id. Files asks the packages about the folder and about every file in it (Files::deleteFolder())
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiFolderDelete( array &$appData, array &$request ): void {

			if( Guard::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$found = Guard::folderOf( $appData, $request, Values::string( Values::posted(), 'id' ), 'id' );

				if( $found === null )
					return;

				// Files asks the packages about the folder and about every file in it, one after the other, under the lock of its index, and deletes only where none holds: what comes into the folder meanwhile is asked about as well
				$gone = Files::deleteFolder( $appData, (string) $found[0]['id'] );

				if( is_string( $gone ) === true ) {
					Guard::refuse( $appData, $request, $gone );

					return;
				}

				// The rows that name the folder are no mapping any more; a project that had it has none
				Db::exec( $appData, 'DELETE FROM files_folders WHERE folder = :folder', [ 'folder' => $found[0]['id'] ] );

				Endpoint::made( $appData, 'Deleted folder '. $found[0]['id'] );
				\Nino\Http::ok( $request, [ 'id' => $found[0]['id'], 'deleted' => $gone['deleted'] ] );
			} );
		}

		/**
		 *	One chunk of the owner's upload into a folder of a client: the fields of Files' upload - folder, name, size, upload, index and count, visible, notify and page - and the part chunk
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiUpload( array &$appData, array &$request ): void {

			if( Guard::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$found = Guard::folderOf( $appData, $request, Values::string( $data, 'folder' ) );

				if( $found === null )
					return;

				$result = Files::upload( $appData, (string) $found[0]['id'], $data, $_FILES['chunk'] ?? null, ( $data['visible'] ?? true ) !== false, self::notifyOf( $data ), self::pageOf( $data ) );

				if( is_string( $result ) === true ) {
					Guard::refuse( $appData, $request, $result );

					return;
				}

				if( isset( $result['fail'] ) === true ) {
					\Nino\Http::fail( $request, ...$result['fail'] );

					return;
				}

				if( isset( $result['part'] ) === true ) {
					\Nino\Http::ok( $request, [ 'upload' => $result['part']['upload'], 'index' => $result['part']['index'] ] );

					return;
				}

				Endpoint::made( $appData, 'Uploaded file '. $result['file']['id']. ' into folder '. $found[0]['id'] );
				\Nino\Http::ok( $request, [ 'id' => $result['file']['id'], 'name' => $result['file']['name'], 'size' => $result['file']['size'], 'mailed' => $result['mailed'] ] );
			} );
		}

		/**
		 *	Change a file of a client: id and any of visible, final, folder and name. Files asks the packages for a change of the folder and for another name, in the one write that makes the change
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiChange( array &$appData, array &$request ): void {

			if( Guard::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$found = Guard::fileOf( $appData, $request, Values::string( $data, 'id' ) );

				if( $found === null )
					return;

				// The folder a file goes to is a folder of a client, like the one it is in
				if( is_string( $data['folder'] ?? null ) === true && $data['folder'] !== $found[0]['folder'] && Guard::folderOf( $appData, $request, $data['folder'] ) === null )
					return;

				if( is_string( $data['name'] ?? null ) === true && mb_strlen( $data['name'], 'UTF-8' ) > Guard::SENT ) {
					Guard::nameOf( $request, $data );

					return;
				}

				$saved = Files::change( $appData, (string) $found[0]['id'], $data, self::notifyOf( $data ), self::pageOf( $data ) );

				if( is_string( $saved ) === true ) {
					Guard::refuse( $appData, $request, $saved );

					return;
				}

				Endpoint::made( $appData, 'Changed file '. $found[0]['id'] );
				\Nino\Http::ok( $request, [ 'file' => Rows::one( $appData, $saved['file'] ), 'mailed' => $saved['mailed'] ] );
			} );
		}

		/**
		 *	The mail about the files of an upload: every file it names lies in a folder of a client, or nothing is asked of Files. A member of a group whose folder is shut to it (Access) is not mailed: Files asks the hook '/files/folder-allowed' for each recipient
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiNotify( array &$appData, array &$request ): void {

			if( Guard::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$ids = is_array( $data['ids'] ?? null ) === true ? array_values( $data['ids'] ) : [];

				foreach( $ids as $id )
					if( is_string( $id ) === false || Scope::fileOf( $appData, $id ) === null ) {
						Guard::refuse( $appData, $request, 'unknown' );

						return;
					}

				$told = Files::notify( $appData, $ids, self::notifyOf( $data ), self::pageOf( $data ) );

				if( is_string( $told ) === true ) {
					Guard::refuse( $appData, $request, $told );

					return;
				}

				Endpoint::made( $appData, $told['told'] );
				\Nino\Http::ok( $request, [ 'mailed' => $told['mailed'] ] );
			} );
		}

		/**
		 *	The bytes of a file are removed from the server and its entry stays: id. A package may hold it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiRemove( array &$appData, array &$request ): void {

			if( Guard::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$found = Guard::fileOf( $appData, $request, Values::string( Values::posted(), 'id' ) );

				if( $found === null )
					return;

				$removed = Files::removeFile( $appData, (string) $found[0]['id'] );

				if( is_string( $removed ) === true ) {
					Guard::refuse( $appData, $request, $removed );

					return;
				}

				if( $removed['changed'] === true )
					Endpoint::made( $appData, 'Removed file '. $found[0]['id']. ' from the server' );

				\Nino\Http::ok( $request, [ 'file' => Rows::one( $appData, $removed['file'] ), 'changed' => $removed['changed'] ] );
			} );
		}

		/**
		 *	The project an action names, with its client
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	array|null								[ project, client ]; null once the 404 is written
		 */
		private static function projectOf( array &$appData, array &$request ): ?array {

			$id = Values::string( Values::posted(), 'id' );
			// The projects are asked first, from the disk: where they cannot be looked at nothing is given - what the request has kept of a project from before is no answer
			if( preg_match( Projects::ID, $id ) === 1 && Scope::project( $appData, $id ) === null ) {
				Guard::refuse( $appData, $request, 'projects' );

				return null;
			}

			$project = preg_match( Projects::ID, $id ) === 1 ? Scope::get( $appData, $id ) : null;
			$client = $project === null ? null : Clients::byNumber( $appData, (string) $project['client'] );

			if( $project === null || $client === null )
				\Nino\Http::fail( $request, 404, 'there is no such project', 'crm_files_project', [], 'id' );

			return $project === null || $client === null ? null : [ $project, $client ];
		}

		/**
		 *	The client an action names by its id
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$id
		 *
		 *	@return 	array|null								As Clients::get() has it; null once the answer is written
		 */
		private static function clientOf( array &$appData, array &$request, string $id ): ?array {

			if( preg_match( '/^[1-9][0-9]{0,9}$/D', $id ) !== 1 ) {
				\Nino\Http::fail( $request, 400, 'the id is not valid', 'crm_files_client', [], 'client' );

				return null;
			}

			$client = Clients::get( $appData, (int) $id );

			if( $client === null )
				\Nino\Http::fail( $request, 404, 'there is no such client', 'crm_files_client', [], 'client' );

			return $client;
		}

		/**
		 *	The field notify of a request as it stands, where it is a bool
		 *
		 *	@param		array 		$data
		 *
		 *	@return 	bool|null									The field notify where it is a bool; null (the setting of Files decides) otherwise
		 */
		private static function notifyOf( array $data ): ?bool {

			return is_bool( $data['notify'] ?? null ) === true ? $data['notify'] : null;
		}

		/**
		 *	The page the mail links, where the owner's action names one Files accepts
		 *
		 *	@param		array 		$data
		 *
		 *	@return 	string|null
		 */
		private static function pageOf( array $data ): ?string {

			return is_string( $data['page'] ?? null ) === true && Files::page( $data['page'] ) === true ? $data['page'] : null;
		}
	}
}

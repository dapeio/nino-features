<?php
declare(strict_types=1);

namespace Nino\Modules\CrmFiles {

	use Nino\Modules\Crm\Api as Endpoint;
	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Values;
	use Nino\Modules\Files;
	use Nino\Modules\Files\Store;

	/**
	 *	Browser		What the screen Files of the surface reads and does: the files of the clients as three levels of folders - the clients, the folders of a client (its projects, its upload folder and the folders of its group that no project has),
	 *								the files of a folder - and what is done with a file there. The data is the feature Files'; the permissions are the CRM's and - for everything that changes a file or hands it on - the Files panel's, and every action is for the
	 *								folders and the files of the clients and for no others (404 crm_files_unknown, crm_files_folder). Every change that takes a file away or moves it asks the packages (Held, through Files).
	 *
	 *								crm-files/tree			the clients that are active with the number of their projects, their files and their bytes, and the projects that are favorites; with client (an id) the folders of that client instead
	 *								crm-files/list			folder (an id): the folder with its client and project and its files - the files of one title together, each with the address it is opened at - and the limits an upload runs into
	 *								crm-files/rename		id, name: the name it is kept under (Files::renameFile()); a package that holds the file refuses it (409)
	 *								crm-files/delete		id: the bytes go and the entry with them (Files::deleteFile()); a package that holds the file refuses it (409)
	 *								crm-files/move			id, folder: any folder of any client (Files::moveFile(), or Files::change() where the name is taken up to the next version: one write for both), but not away from what a package holds; whether the file is visible stays
	 *								crm-files/copy			id, folder and name (none: the name it has): the next version where the folder has a file of that name
	 *								crm-files/read			id: the text of a file of the type txt or md with the sha256 of its bytes and whether it can be edited
	 *								crm-files/write			id, text, sha: the new bytes of such a file (Files::writeFile()) - a package that holds the file refuses it (409), the content is the file; a file that has another sha since was changed by somebody else (409 crm_files_changed, nothing written)
	 *								crm-files/create		folder, name: an empty file of the type txt or md in a folder, hidden from the customer (Files::createTextFile())
	 *								crm-files/share			id: the page of the portal a link for the customer leads to (entered only where the portal is on; it asks the portal through the hook '/crm-files/page')
	 *								crm-files/zip				ids: whether the files can be packed, their number and size
	 *
	 *								Every change that takes a file away, moves it, renames it or writes it over is asked of the packages by Files itself, under the lock of its index, right before it is made (Held::callbackFiles()): the actions ask nothing of their own and
	 *								answer 409 where Files says held (Guard::refuse()). Nothing of a client's name or address and no file name is written to the log: the lines hold the ids.
	 *
	 *	@package						Dape/Nino
	 */
	class Browser {

		/**	The hook the portal answers: the page a link for the customer to a file leads to (project, file, upload and page)	*/
		public const string PAGE = '/crm-files/page';

		/**	The Element-URI of the page of the portal where a customer uploads	*/
		public const string UPLOAD_PAGE = '/portal/upload';

		/**	The highest version number a name takes	*/
		private const int VERSION_MAX = 999;

		/**	The types of file the screen opens in its editor, and the most bytes of text it reads and writes	*/
		public const array TEXT = [ 'txt', 'md' ];
		public const int EDIT = Store::MEGABYTE;

		/**
		 *	The actions of the package that are the browser's
		 *
		 *	@param		bool			$portal				Whether the portal is on
		 *
		 *	@return 	array											action => [ class, method ]
		 */
		public static function actions( bool $portal ): array {

			return [
				'crm-files/tree'   => [ self::class, 'apiTree' ],
				'crm-files/list'   => [ self::class, 'apiList' ],
				'crm-files/rename' => [ self::class, 'apiRename' ],
				'crm-files/delete' => [ self::class, 'apiDelete' ],
				'crm-files/move'   => [ self::class, 'apiMove' ],
				'crm-files/copy'   => [ self::class, 'apiCopy' ],
				'crm-files/read'   => [ self::class, 'apiRead' ],
				'crm-files/write'  => [ self::class, 'apiWrite' ],
				'crm-files/create' => [ self::class, 'apiCreate' ],
				'crm-files/zip'    => [ self::class, 'apiZip' ],
			] + ( $portal === true ? [ 'crm-files/share' => [ self::class, 'apiShare' ] ] : [] );
		}

		/**
		 *	The name a copy of a file gets in a folder: the version after the highest one the files of that title have there. A name that says no version is the title of its own, and its first copy is the version 01
		 *
		 *	@param		array 		$names				The names of the files of the folder
		 *	@param		string		$name					The name that is taken already, Title.NN.ext or Title.ext
		 *
		 *	@return 	string										Title.NN.ext with NN of two digits at least; '' where the version would pass VERSION_MAX
		 */
		public static function nextName( array $names, string $name ): string {

			$read = Files::version( $name );
			$dot = strrpos( $name, '.' );
			$ext = $dot === false ? '' : substr( $name, $dot + 1 );
			$top = $read['number'] ?? 0;

			foreach( $names as $other ) {

				if( is_string( $other ) === false )
					continue;

				$seen = Files::version( $other );
				$dotted = strrpos( $other, '.' );

				if( mb_strtolower( $seen['title'], 'UTF-8' ) === mb_strtolower( $read['title'], 'UTF-8' ) && $seen['number'] !== null && $dotted !== false && strcasecmp( substr( $other, $dotted + 1 ), $ext ) === 0 )
					$top = max( $top, $seen['number'] );
			}

			return $top + 1 > self::VERSION_MAX ? '' : $read['title']. '.'. str_pad( (string) ( $top + 1 ), 2, '0', STR_PAD_LEFT ). '.'. $ext;
		}

		/**
		 *	Why a text cannot be edited
		 *
		 *	@param		string		$text					The bytes
		 *
		 *	@return 	string										'' where it can; 'big' (more than EDIT bytes), 'utf8' (not valid UTF-8, or a null byte in it: no text a field holds)
		 */
		public static function textProblem( string $text ): string {

			if( strlen( $text ) > self::EDIT )
				return 'big';

			return mb_check_encoding( $text, 'UTF-8' ) === false || str_contains( $text, "\0" ) === true ? 'utf8' : '';
		}

		/**
		 *	What every read says besides its data: whether the account may change files, and what the ZIP of a choice takes
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array
		 */
		private static function flags( array &$appData ): array {

			return [ 'allowed' => \Nino\Auth::checkPermission( $appData, Files::MANAGE_PERM ), 'zip' => Zip::available(), 'limit' => Zip::MAX_FILES, 'large' => Zip::LARGE ];
		}

		/**
		 *	The clients and the favorites, or - for a client - its folders
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiTree( array &$appData, array &$request ): void {

			if( Guard::reading( $appData, $request ) === false )
				return;

			Guard::run( $request, static function() use ( &$appData, &$request ): void {

				$asked = Values::string( Values::posted(), 'client' );
				$index = Store::read( $appData );
				$sums = self::sums( $index );
				$mapped = Folders::all( $appData );
				$projects = Scope::projects( $appData );

				if( $asked !== '' ) {

					if( preg_match( '/^[1-9][0-9]{0,9}$/D', $asked ) !== 1 ) {
						\Nino\Http::fail( $request, 400, 'the id is not valid', 'crm_files_client', [], 'client' );

						return;
					}

					$client = Clients::get( $appData, (int) $asked );

					if( $client === null ) {
						\Nino\Http::fail( $request, 404, 'there is no such client', 'crm_files_client', [], 'client' );

						return;
					}

					\Nino\Http::ok( $request, self::flags( $appData ) + [ 'client' => self::clientShown( $client ), 'folders' => self::foldersOf( $client, $index, $sums, $projects, $mapped ) ] );

					return;
				}

				$clients = [];
				$found = [];

				foreach( Clients::list( $appData ) as $client ) {

					$found[$client['number']] = $client;

					if( $client['active'] === false )
						continue;

					$folders = self::foldersOf( $client, $index, $sums, $projects, $mapped );

					$clients[] = self::clientShown( $client ) + [
						'projects' => count( array_filter( $folders, static fn( array $one ): bool => $one['kind'] === 'project' ) ),
						'files'    => array_sum( array_column( $folders, 'files' ) ),
						'bytes'    => array_sum( array_column( $folders, 'bytes' ) ),
					];
				}

				$favorites = [];

				foreach( $projects as $project ) {

					$client = $found[$project['client']] ?? null;

					if( $project['favorite'] !== true || $client === null )
						continue;

					$favorites[] = self::projectShown( $project, $sums, $mapped ) + [ 'client_id' => $client['id'], 'client' => $client['number'], 'client_title' => $client['title'] ];
				}

				\Nino\Http::ok( $request, self::flags( $appData ) + [ 'clients' => $clients, 'favorites' => $favorites ] );
			} );
		}

		/**
		 *	The files of a folder
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiList( array &$appData, array &$request ): void {

			if( Guard::reading( $appData, $request ) === false )
				return;

			Guard::run( $request, static function() use ( &$appData, &$request ): void {

				$found = Guard::folderOf( $appData, $request, Values::string( Values::posted(), 'folder' ) );

				if( $found === null )
					return;

				[ $folder, $client ] = $found;
				$project = null;

				foreach( Folders::projectsOf( $appData, (string) $folder['id'] ) as $one )
					if( $one['client'] === $client['number'] )
						$project = $one;

				$kind = $project !== null ? 'project' : ( $folder['upload'] === true ? 'uploads' : 'folder' );
				$files = Store::files( $appData, (string) $folder['id'] );
				$names = array_column( $files, 'name' );
				$rows = Rows::shown( $appData, $files );

				foreach( $rows as &$row ) {
					$row['copy'] = $row['gone'] === '' ? self::nextName( $names, $row['name'] ) : '';
					$row['text'] = $row['gone'] === '' && in_array( $row['ext'], self::TEXT, true ) === true;
					$row['share'] = $kind !== 'folder' && $row['gone'] === '' && $row['visible'] === true;
				}

				unset( $row );

				\Nino\Http::ok( $request, self::flags( $appData ) + [
					'folder'  => [ 'id' => $folder['id'], 'name' => $folder['name'], 'kind' => $kind, 'upload' => $folder['upload'] ],
					'client'  => self::clientShown( $client ),
					'project' => $project === null ? null : [ 'id' => $project['id'], 'title' => $project['title'], 'done' => $project['done'], 'phase' => $project['phase'], 'favorite' => $project['favorite'], 'download' => Release::on( $appData, (string) $project['id'] ) ],
					'list'    => $rows,
					'notify'  => $project !== null && \Nino\Modules\Crm\Settings::get( $appData, 'notify_files' ) === '1',
					'limits'  => [ 'chunk' => Store::chunkBytes( $appData ), 'max' => Store::maxBytes( $appData ), 'php' => \Nino\Images::limits()['php'], 'quota' => Store::quotaBytes( $appData ), 'used' => Store::used( $appData, (string) $folder['group'] ) ],
				] );
			} );
		}

		/**
		 *	Rename a file: id and name
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiRename( array &$appData, array &$request ): void {

			if( Guard::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$found = Guard::fileOf( $appData, $request, Values::string( $data, 'id' ) );

				if( $found === null || Guard::nameOf( $request, $data ) === null )
					return;

				// A name the folder has already is no name for a second file: the others of the folder are asked, without regard to case
				[ $clean ] = Store::cleanName( $data['name'] );

				if( $clean !== '' && self::taken( $appData, (string) $found[0]['folder'], $clean, (string) $found[0]['id'] ) === true ) {
					\Nino\Http::fail( $request, 409, 'the folder has a file of that name', 'crm_files_taken', [], 'name' );

					return;
				}

				$renamed = Files::renameFile( $appData, (string) $found[0]['id'], $data['name'] );

				if( is_string( $renamed ) === true ) {
					Guard::refuse( $appData, $request, $renamed );

					return;
				}

				Endpoint::made( $appData, 'Renamed file '. $found[0]['id'] );
				\Nino\Http::ok( $request, [ 'file' => Rows::one( $appData, $renamed['file'] ) ] );
			} );
		}

		/**
		 *	Delete a file with its bytes: for a file of a client, unless a package holds it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiDelete( array &$appData, array &$request ): void {

			if( Guard::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$found = Guard::fileOf( $appData, $request, Values::string( Values::posted(), 'id' ) );

				if( $found === null )
					return;

				$gone = Files::deleteFile( $appData, (string) $found[0]['id'] );

				if( is_string( $gone ) === true ) {
					Guard::refuse( $appData, $request, $gone );

					return;
				}

				Endpoint::made( $appData, 'Deleted file '. $found[0]['id'] );
				\Nino\Http::ok( $request, [ 'id' => $found[0]['id'] ] );
			} );
		}

		/**
		 *	Move a file into a folder of any client: id and folder
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiMove( array &$appData, array &$request ): void {

			if( Guard::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$found = Guard::fileOf( $appData, $request, Values::string( $data, 'id' ) );

				if( $found === null )
					return;

				$target = Guard::folderOf( $appData, $request, Values::string( $data, 'folder' ) );

				if( $target === null )
					return;

				// A name the folder has already is taken up to the next version, as a copy's is - but not by the file itself, which stays where it is
				$next = '';

				if( $target[0]['id'] !== $found[0]['folder'] && self::taken( $appData, (string) $target[0]['id'], (string) $found[0]['name'], (string) $found[0]['id'] ) === true ) {

					$next = self::nextName( array_column( Store::files( $appData, (string) $target[0]['id'] ), 'name' ), (string) $found[0]['name'] );

					if( $next === '' ) {
						\Nino\Http::fail( $request, 409, 'the version would be higher than a name takes', 'crm_files_version' );

						return;
					}
				}

				// The move and the new name are ONE write of Files, which asks the packages for both - a package that holds the name leaves the file where it is -, and a file that is moved to the folder it is in is moved nowhere
				$moved = $next !== '' ? Files::change( $appData, (string) $found[0]['id'], [ 'folder' => (string) $target[0]['id'], 'name' => $next ], false ) : Files::moveFile( $appData, (string) $found[0]['id'], (string) $target[0]['id'] );

				if( is_string( $moved ) === true ) {
					Guard::refuse( $appData, $request, $moved );

					return;
				}

				Endpoint::made( $appData, 'Moved file '. $found[0]['id']. ' from folder '. $found[1]['id']. ' to folder '. $target[0]['id'] );
				\Nino\Http::ok( $request, [ 'file' => Rows::one( $appData, $moved['file'] ) ] );
			} );
		}

		/**
		 *	Copy a file into a folder of any client: id, folder and - none: the name it has - name. A name that a file of the folder has is made the next version
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiCopy( array &$appData, array &$request ): void {

			if( Guard::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$found = Guard::fileOf( $appData, $request, Values::string( $data, 'id' ) );

				if( $found === null )
					return;

				$target = Guard::folderOf( $appData, $request, Values::string( $data, 'folder' ) );

				if( $target === null || ( array_key_exists( 'name', $data ) === true && Guard::nameOf( $request, $data ) === null ) )
					return;

				$wanted = array_key_exists( 'name', $data ) === true ? $data['name'] : $found[0]['name'];
				[ $name ] = Store::cleanName( $wanted );
				$requested = $name;
				$names = array_column( Store::files( $appData, (string) $target[0]['id'] ), 'name' );

				if( $name !== '' && in_array( mb_strtolower( $name ), array_map( 'mb_strtolower', $names ), true ) === true ) {

					$name = self::nextName( $names, $name );

					if( $name === '' ) {
						\Nino\Http::fail( $request, 409, 'the version would be higher than a name takes', 'crm_files_version' );

						return;
					}
				}

				$made = Files::copyFile( $appData, (string) $found[0]['id'], (string) $target[0]['id'], $name );

				if( is_string( $made ) === true ) {
					Guard::refuse( $appData, $request, $made );

					return;
				}

				Endpoint::made( $appData, 'Copied file '. $found[0]['id']. ' to file '. $made['id']. ' in folder '. $target[0]['id'] );
				\Nino\Http::ok( $request, [ 'file' => Rows::one( $appData, $made ), 'renamed' => $made['name'] !== $requested ] );
			} );
		}

		/**
		 *	The text of a file: id. The bytes are read from the disk and handed out as they are - up to EDIT of them - with the sha256 the index has for them, which write() asks for back
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiRead( array &$appData, array &$request ): void {

			if( Guard::changing( $appData, $request ) === false )
				return;

			Guard::run( $request, static function() use ( &$appData, &$request ): void {

				$found = self::textFileOf( $appData, $request, Values::string( Values::posted(), 'id' ) );

				if( $found === null )
					return;

				[ $file, $path ] = $found;
				$bytes = $file['size'] > self::EDIT ? '' : @file_get_contents( $path );

				if( $bytes === false ) {
					\Nino\Http::fail( $request, 500, 'could not read the file', 'crm_files_write' );

					return;
				}

				$problem = $file['size'] > self::EDIT ? 'big' : self::textProblem( $bytes );
				$bytes = $problem === 'big' ? '' : $bytes;

				\Nino\Http::ok( $request, [
					'id'       => $file['id'],
					'name'     => $file['name'],
					'size'     => $file['size'],
					'created'  => $file['created'],
					'sha'      => $file['sha256'],
					'text'     => $problem === 'utf8' ? str_replace( "\0", '', mb_scrub( $bytes, 'UTF-8' ) ) : $bytes,
					'editable' => $problem === '',
					'reason'   => $problem,
					'limit'    => self::EDIT,
				] );
			} );
		}

		/**
		 *	Write the text of a file: id, text and sha - the sha256 that read() gave. A file that has another sha256 now was written by somebody else after it was read: 409 crm_files_changed and nothing is written
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiWrite( array &$appData, array &$request ): void {

			if( Guard::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$found = self::textFileOf( $appData, $request, Values::string( $data, 'id' ) );

				if( $found === null )
					return;

				[ $file, $path ] = $found;
				$text = $data['text'] ?? null;
				$sha = $data['sha'] ?? null;

				if( is_string( $text ) === false ) {
					\Nino\Http::fail( $request, 400, 'the text is missing', 'crm_files_text', [], 'text' );

					return;
				}

				if( is_string( $sha ) === false || preg_match( '/^[a-f0-9]{64}$/D', $sha ) !== 1 ) {
					\Nino\Http::fail( $request, 400, 'the sha256 is not valid', 'crm_files_sha', [], 'sha' );

					return;
				}

				$problem = self::textProblem( $text );

				if( $problem !== '' ) {
					\Nino\Http::fail( $request, 400, $problem === 'big' ? 'the text is too long' : 'the text is not valid UTF-8 or holds a null byte', 'crm_files_'. $problem, $problem === 'big' ? [ intdiv( self::EDIT, Store::MEGABYTE ) ] : [], 'text' );

					return;
				}

				if( hash_equals( (string) $file['sha256'], $sha ) === false ) {
					\Nino\Http::fail( $request, 409, 'the file was changed since it was read', 'crm_files_changed', [], 'sha' );

					return;
				}

				$now = $file['size'] > self::EDIT ? false : @file_get_contents( $path );

				if( $now === false || self::textProblem( $now ) !== '' ) {
					\Nino\Http::fail( $request, 409, 'the file is no text to edit', 'crm_files_readonly', [], 'id' );

					return;
				}

				// The content of a file is the file: another text under the same id is the old one gone, and Files asks the packages before it is
				$written = Files::writeFile( $appData, (string) $file['id'], $text, $sha );

				if( is_string( $written ) === true ) {
					Guard::refuse( $appData, $request, $written );

					return;
				}

				Endpoint::made( $appData, 'Saved text of file '. $file['id'] );
				\Nino\Http::ok( $request, [ 'file' => Rows::one( $appData, $written['file'] ), 'sha' => $written['file']['sha256'] ] );
			} );
		}

		/**
		 *	Make an empty text file in a folder of a client: folder and name (Files::createTextFile(), which decides all of it in one write of its index). A name with no dot is a .txt; the extension has to be txt or md and one the setting of Files lists, and the folder may not have a file of the name (any
		 *	case) already. The file is hidden from the customer until the owner shows it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiCreate( array &$appData, array &$request ): void {

			if( Guard::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$target = Guard::folderOf( $appData, $request, Values::string( $data, 'folder' ) );

				if( $target === null || Guard::nameOf( $request, $data ) === null )
					return;

				$added = Files::createTextFile( $appData, (string) $target[0]['id'], trim( $data['name'] ) );

				if( is_string( $added ) === true ) {
					Guard::refuse( $appData, $request, $added );

					return;
				}

				$id = $added['id'];

				Endpoint::made( $appData, 'Created file '. $id. ' in folder '. $target[0]['id'] );
				\Nino\Http::ok( $request, [ 'file' => Rows::one( $appData, $added ) ] );
			} );
		}

		/**
		 *	Where a link for the customer to a file leads: id. The portal answers the hook PAGE - a listener that belongs to a package that is on, and nobody else; where nobody does there is no page (409 crm_files_page)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiShare( array &$appData, array &$request ): void {

			if( Guard::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$found = Guard::fileOf( $appData, $request, Values::string( Values::posted(), 'id' ) );

				if( $found === null )
					return;

				[ $file, $folder, $client ] = $found;

				if( isset( $file['gone'] ) === true ) {
					\Nino\Http::fail( $request, 409, 'the bytes of the file were removed from the server', 'crm_files_gone', [], 'id' );

					return;
				}

				if( $file['visible'] !== true ) {
					\Nino\Http::fail( $request, 409, 'the customer does not see the file', 'crm_files_hidden', [], 'id' );

					return;
				}

				$project = null;

				foreach( Folders::projectsOf( $appData, (string) $folder['id'] ) as $one )
					if( $one['client'] === $client['number'] )
						$project = $one;

				// The page is the one the hook answers - a path of the project's own (one slash, no second, no backslash, no blank); the last answer of that shape counts, and an answer of another shape takes none away. A listener that belongs to no package
				// that is on is asked as the others are - Api::asked() asks every listener - and its answer is not read
				$target = '';
				$listeners = \Nino\Callbacks::registered( $appData, self::PAGE );

				foreach( Endpoint::asked( $appData, self::PAGE, [ 'project' => $project !== null ? (string) $project['id'] : '', 'file' => $file, 'upload' => $folder['upload'] === true, 'page' => '' ] ) as $at => $answer )
					if( is_array( $answer ) === true && Held::owner( $appData, $listeners[$at] ?? null ) !== '' && is_string( $answer['page'] ?? null ) === true && preg_match( '~^/(?![/\\\\])[^\s\\\\]*$~D', $answer['page'] ) === 1 )
						$target = $answer['page'];

				if( $target === '' ) {
					\Nino\Http::fail( $request, 409, 'the portal has no page for the files of this folder', 'crm_files_page', [], 'id' );

					return;
				}

				\Nino\Http::ok( $request, [ 'client' => $client['id'], 'target' => $target, 'object' => $file['name'] ] );
			} );
		}

		/**
		 *	PAGE, answered where the portal is on: the tab of the page of the project that the kind of the file belongs to (Tabs::kind()) with the file named in its query - the address the portal writes for it (Projects::address()) - or, for a file of the upload folder of a client, the page of the uploads. Nothing
		 *	is said for a file of no project and no upload folder, and nothing where the portal has no route for the page: the link then has no page (409 crm_files_page). The listener is a method of this package, which is on
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$asked				project, file, upload and page
		 *
		 *	@return 	mixed
		 */
		public static function callbackPage( array &$appData, mixed &$asked ): mixed {

			if( is_array( $asked ) === false || is_array( $asked['file'] ?? null ) === false || is_string( $asked['file']['id'] ?? null ) === false )
				return $asked;

			$id = rawurlencode( $asked['file']['id'] );
			$page = '';

			if( ( $asked['upload'] ?? false ) === true ) {
				$base = \Nino\Modules\CrmPortal\View::address( $appData, self::UPLOAD_PAGE );
				$page = $base === '' ? '' : $base. '?file='. $id;
			}
			elseif( is_string( $asked['project'] ?? null ) === true && $asked['project'] !== '' ) {
				$base = \Nino\Modules\CrmPortal\Projects::address( $appData, $asked['project'], Tabs::kind( $asked['file'] ) );
				$page = $base === '' ? '' : $base. '&file='. $id;
			}

			$asked['page'] = $page;

			return $asked;
		}

		/**
		 *	Whether the files of a choice can be packed, and how many and how large they are: ids. The route answers the ZIP itself; this is the question before it, so that a refusal is said by the page and is not a download that failed
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiZip( array &$appData, array &$request ): void {

			if( Guard::changing( $appData, $request ) === false )
				return;

			Guard::run( $request, static function() use ( &$appData, &$request ): void {

				if( Zip::available() === false ) {
					\Nino\Http::fail( $request, 409, 'ZipArchive is not there', 'crm_files_zip' );

					return;
				}

				$ids = Values::posted()['ids'] ?? null;
				$packed = Zip::packable( $appData, is_array( $ids ) === true ? array_values( $ids ) : [] );

				if( is_string( $packed ) === true ) {
					Guard::refuse( $appData, $request, $packed );

					return;
				}

				$weight = Zip::weigh( $packed );

				\Nino\Http::ok( $request, [ 'count' => count( $packed ), 'bytes' => $weight['bytes'], 'large' => $weight['bytes'] >= Zip::LARGE ] );
			} );
		}

		/**
		 *	Whether a folder has a file of a name other than the one given, without regard to case
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$folder				The id of the folder
		 *	@param		string		$name
		 *	@param		string		$except				The id of the file that does not count: it is the one that is renamed or moved
		 *
		 *	@return 	bool
		 */
		private static function taken( array &$appData, string $folder, string $name, string $except ): bool {

			foreach( Store::files( $appData, $folder ) as $file )
				if( $file['id'] !== $except && mb_strtolower( (string) $file['name'], 'UTF-8' ) === mb_strtolower( $name, 'UTF-8' ) )
					return true;

			return false;
		}

		/**
		 *	The text file an action names, of a client, whose bytes are there
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$id
		 *
		 *	@return 	array|null								[ file, absolute path of its bytes ]; null once the answer is written
		 */
		private static function textFileOf( array &$appData, array &$request, string $id ): ?array {

			$found = Guard::fileOf( $appData, $request, $id );

			if( $found === null )
				return null;

			if( in_array( $found[0]['ext'], self::TEXT, true ) === false ) {
				\Nino\Http::fail( $request, 409, 'the file is no text file', 'crm_files_kind', [], 'id' );

				return null;
			}

			$path = isset( $found[0]['gone'] ) === true ? null : Files::path( $appData, (string) $found[0]['id'] );

			// A link where the bytes of a file should be is no file of Files: it is not read and not written
			if( $path !== null && is_link( $path ) === true ) {
				\Nino\Http::fail( $request, 404, 'there is no such file among the files of the clients', 'crm_files_unknown', [], 'id' );

				return null;
			}

			if( $path === null ) {
				\Nino\Http::fail( $request, 409, 'the bytes of the file were removed from the server', 'crm_files_gone', [], 'id' );

				return null;
			}

			return [ $found[0], $path ];
		}

		/**
		 *	How many files are on the server in each folder and how many bytes they take; a file that was removed from the server counts for neither
		 *
		 *	@param		array 		$index				As Store::read() has it
		 *
		 *	@return 	array											folder id => [ files, bytes ]
		 */
		private static function sums( array $index ): array {

			$sums = [];

			foreach( $index['files'] as $file ) {

				if( isset( $file['gone'] ) === true )
					continue;

				$sums[$file['folder']][0] = ( $sums[$file['folder']][0] ?? 0 ) + 1;
				$sums[$file['folder']][1] = ( $sums[$file['folder']][1] ?? 0 ) + $file['size'];
			}

			return $sums;
		}

		/**
		 *	@param		array 		$client
		 *
		 *	@return 	array
		 */
		private static function clientShown( array $client ): array {

			return [ 'id' => $client['id'], 'number' => $client['number'], 'title' => $client['title'], 'active' => $client['active'] ];
		}

		/**
		 *	A project as a folder of its client's level
		 *
		 *	@param		array 		$project			As Projects::ofClient() has it
		 *	@param		array 		$sums
		 *	@param		array 		$mapped				project => folder, the valid mappings
		 *
		 *	@return 	array
		 */
		private static function projectShown( array $project, array $sums, array $mapped ): array {

			$folder = $mapped[(string) $project['id']] ?? '';

			return [
				'kind'     => 'project',
				'id'       => $project['id'],
				'title'    => $project['title'],
				'done'     => $project['done'],
				'phase'    => $project['phase'],
				'favorite' => $project['favorite'],
				'folder'   => $folder,
				'files'    => $folder === '' ? 0 : ( $sums[$folder][0] ?? 0 ),
				'bytes'    => $folder === '' ? 0 : ( $sums[$folder][1] ?? 0 ),
			];
		}

		/**
		 *	The folders of a client: its projects (the newest first), then its upload folder, then the other folders of its group by name
		 *
		 *	@param		array 		$client
		 *	@param		array 		$index
		 *	@param		array 		$sums
		 *	@param		array 		$projects			Every project, as Projects::list() has them
		 *	@param		array 		$mapped
		 *
		 *	@return 	array
		 */
		private static function foldersOf( array $client, array $index, array $sums, array $projects, array $mapped ): array {

			$folders = [];
			$taken = [];

			foreach( $projects as $project )
				if( $project['client'] === $client['number'] ) {
					$shown = self::projectShown( $project, $sums, $mapped );
					$folders[] = $shown;

					if( $shown['folder'] !== '' )
						$taken[$shown['folder']] = true;
				}

			$others = [];
			$group = Clients::group( (string) $client['number'] );

			foreach( $index['folders'] as $id => $folder )
				if( $folder['group'] === $group && isset( $taken[(string) $id] ) === false )
					$others[] = [ 'kind' => $folder['upload'] === true ? 'uploads' : 'folder', 'id' => (string) $id, 'folder' => (string) $id, 'name' => $folder['name'], 'files' => $sums[(string) $id][0] ?? 0, 'bytes' => $sums[(string) $id][1] ?? 0 ];

			usort( $others, static fn( array $a, array $b ): int => [ $a['kind'] === 'uploads' ? 0 : 1, mb_strtolower( $a['name'] ), $a['id'] ] <=> [ $b['kind'] === 'uploads' ? 0 : 1, mb_strtolower( $b['name'] ), $b['id'] ] );

			return array_merge( $folders, $others );
		}
	}
}

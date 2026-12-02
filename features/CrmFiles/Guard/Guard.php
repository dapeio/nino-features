<?php
declare(strict_types=1);

namespace Nino\Modules\CrmFiles {

	use Nino\Modules\Crm\Api as Endpoint;
	use Nino\Modules\Crm\Values;
	use Nino\Modules\Files;
	use Nino\Modules\Files\Store;

	/**
	 *	Guard		What every action of the package asks before it does anything, and how it answers what Files and the packages refuse: the permission of the CRM for a read; for what changes a file or hands it on, that of the panel of Files
	 *							as well - a 403 as the panel gives it -, the index of Files that can be read (503 crm_files_index: an index that cannot be read is no list of nothing), a folder or a file that is a client's (404 crm_files_unknown
	 *							and crm_files_folder, alike for an id that is none, one nobody has and one of a group that is no client's), and the answer of what Files refuses: 403 where the permission of its panel is missing (not_allowed, as the guard of the kernel says it), 409 with the code of the package where a package holds the change (Held), and the codes of the package for the rest. Whatever a hold
	 *							of a package is asked about, Files asks it itself, under the lock of its index (Held::callbackFiles()): the package asks nothing before it calls an operation of Files.
	 *
	 *	@package						Dape/Nino
	 */
	class Guard {

		/**	The longest name a person may send: a name is kept at Store::NAME_LENGTH, and what is sent is not cut but refused	*/
		public const int SENT = Store::NAME_LENGTH;

		/**
		 *	The guard of the reads: the permission of the CRM, and an index of Files that can be read
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	bool
		 */
		public static function reading( array &$appData, array &$request ): bool {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return false;

			return self::readable( $appData, $request );
		}

		/**
		 *	The guard of what changes a file or hands it on: the permission of the CRM, then that of the Files panel
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	bool
		 */
		public static function changing( array &$appData, array &$request ): bool {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false || Values::permit( $appData, $request, Files::MANAGE_PERM ) === false )
				return false;

			// What a package held in an action before this one is no answer of this one
			unset( $appData[Held::KEPT] );

			return self::readable( $appData, $request );
		}

		/**
		 *	One action that only reads, as the core runs one (Api::run()) with one thing said by this class: a database that another process holds for longer than the core waits (SQLITE_BUSY, SQLITE_LOCKED) is the 503 crm_busy with the time to wait,
		 *	as the writing actions answer it - nothing was written, and the next try may succeed. Any other failure of the database is the core's: 500 crm_database
		 *
		 *	@param		array 		&$request
		 *	@param		callable	$run
		 *
		 *	@return 	void
		 */
		public static function run( array &$request, callable $run ): void {

			Endpoint::run( $request, static function() use ( &$request, $run ): void {

				try {
					$run();
				}
				catch( \PDOException $e ) {

					if( in_array( (int) ( $e->errorInfo[1] ?? 0 ) & 0xFF, [ 5, 6 ], true ) === false )
						throw $e;

					self::busy( $request );
				}
			} );
		}

		/**
		 *	Whether the index of Files can be read; the 503 is written where it cannot
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	bool
		 */
		private static function readable( array &$appData, array &$request ): bool {

			if( Scope::state( $appData ) !== 'unreadable' )
				return true;

			\Nino\Http::fail( $request, 503, 'the index of Files cannot be read', 'crm_files_index' );

			return false;
		}

		/**
		 *	The file an action names, in a folder of a client
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$id
		 *
		 *	@return 	array|null								[ file, folder, client ]; null once the 404 is written
		 */
		public static function fileOf( array &$appData, array &$request, string $id ): ?array {

			$found = Scope::fileOf( $appData, $id );

			if( $found === null )
				\Nino\Http::fail( $request, 404, 'there is no such file among the files of the clients', 'crm_files_unknown', [], 'id' );

			return $found;
		}

		/**
		 *	The folder an action names, of a client
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$id
		 *	@param		string		$field				The field of the post, for the answer
		 *
		 *	@return 	array|null								[ folder, client ]; null once the 400 or the 404 is written
		 */
		public static function folderOf( array &$appData, array &$request, string $id, string $field = 'folder' ): ?array {

			if( preg_match( Store::ID, $id ) !== 1 ) {
				\Nino\Http::fail( $request, 400, 'the id of the folder is not valid', 'crm_files_folder', [], $field );

				return null;
			}

			$found = Scope::folderOf( $appData, $id );

			if( $found === null )
				\Nino\Http::fail( $request, 404, 'there is no such folder among the folders of the clients', 'crm_files_folder', [], $field );

			return $found;
		}

		/**
		 *	The name that was sent: a string, no longer than a name may be
		 *
		 *	@param		array 		&$request
		 *	@param		array 		$data
		 *	@param		string		$key
		 *
		 *	@return 	string|null								null once the 400 is written
		 */
		public static function nameOf( array &$request, array $data, string $key = 'name' ): ?string {

			if( is_string( $data[$key] ?? null ) === false ) {
				\Nino\Http::fail( $request, 400, 'the name is missing', 'crm_files_name', [], $key );

				return null;
			}

			if( mb_strlen( $data[$key], 'UTF-8' ) > self::SENT ) {
				\Nino\Http::fail( $request, 400, 'the name is too long', 'crm_files_long', [ Store::NAME_LENGTH ], $key );

				return null;
			}

			return $data[$key];
		}

		/**
		 *	Answer a refusal of Files or of the package
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$why					What Files answered, or what an action did: denied, held, unknown, folder, gone, name, ext, type, version, changed, quota, taken, ids, group, empty, long, write, inactive, client, index, projects, busy or wiping
		 *
		 *	@return 	void
		 */
		public static function refuse( array &$appData, array &$request, string $why ): void {

			match( $why ) {
				'denied'   => \Nino\Http::fail( $request, 403, 'not allowed', 'not_allowed' ),
				'held'     => self::held( $appData, $request ),
				'unknown'  => \Nino\Http::fail( $request, 404, 'there is no such file among the files of the clients', 'crm_files_unknown', [], 'id' ),
				'folder'   => \Nino\Http::fail( $request, 404, 'there is no such folder among the folders of the clients', 'crm_files_folder', [], 'folder' ),
				'gone'     => \Nino\Http::fail( $request, 409, 'the bytes of the file were removed from the server', 'crm_files_gone', [], 'id' ),
				'name'     => \Nino\Http::fail( $request, 400, 'the name is none', 'crm_files_name', [], 'name' ),
				'empty'    => \Nino\Http::fail( $request, 400, 'the name is none', 'crm_files_name', [], 'name' ),
				'long'     => \Nino\Http::fail( $request, 400, 'the name is too long', 'crm_files_long', [ Store::FOLDER_LENGTH ], 'name' ),
				'ext'      => \Nino\Http::fail( $request, 400, 'the extension of a file stays', 'crm_files_ext', [], 'name' ),
				'version'  => \Nino\Http::fail( $request, 400, 'a version stays a version', 'crm_files_version', [], 'name' ),
				'changed'  => \Nino\Http::fail( $request, 409, 'the file was changed since it was read', 'crm_files_changed', [], 'sha' ),
				'quota'    => \Nino\Http::fail( $request, 409, 'the group has no room for the file', 'crm_files_quota', [ intdiv( Store::quotaBytes( $appData ), Store::MEGABYTE ) ], 'folder' ),
				'taken'    => \Nino\Http::fail( $request, 409, 'the folder has a file of that name', 'crm_files_taken', [], 'name' ),
				'type'     => \Nino\Http::fail( $request, 400, 'a new text file is a txt or an md that the setting lists', 'crm_files_type', [], 'name' ),
				'ids'      => \Nino\Http::fail( $request, 400, 'the choice is empty or too large', 'crm_files_ids', [ Zip::MAX_FILES ], 'ids' ),
				'inactive' => \Nino\Http::fail( $request, 409, 'the client is switched off', 'crm_files_inactive', [], 'client' ),
				'client'   => \Nino\Http::fail( $request, 404, 'there is no such client', 'crm_files_client', [], 'client' ),
				'index'    => \Nino\Http::fail( $request, 503, 'the index of Files cannot be read', 'crm_files_index' ),
				'projects' => \Nino\Http::fail( $request, 503, 'the projects cannot be read', 'crm_files_projects' ),
				'busy'     => self::busy( $request ),
				'wiping'   => \Nino\Http::fail( $request, 409, 'a run of the test phase is not finished', 'crm_files_wiping' ),
				default    => \Nino\Http::fail( $request, 500, 'could not write the files', 'crm_files_write' ),
			};
		}

		/**
		 *	The database is held by another process for longer than the core waits: 503 crm_busy with the time to wait, as the core says it - nothing was written, and the next try may
		 *
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		private static function busy( array &$request ): void {

			\Nino\Http::fail( $request, 503, 'the database is held by another process', 'crm_busy' );
			$request['/nino/http/response']['header']['Retry-After'] = '5';
		}

		/**
		 *	The answer to a change that a package holds: 409 with the code of the package that held it and its sentence, as Held kept them when Files asked; a hold that no listener of this package made (a listener of Files that is of another feature)
		 *	has the sentence Files kept and the code crm_files_held
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		private static function held( array &$appData, array &$request ): void {

			$kept = $appData[Held::KEPT] ?? null;
			unset( $appData[Held::KEPT] );

			if( is_array( $kept ) === false ) {
				$veto = Files::veto( $appData );
				$why = is_array( $veto ) === true && $veto['why'] !== '' ? $veto['why'] : 'a package holds the file and gave no reason';
				$kept = [ 'package' => '', 'why' => $why, 'code' => 'crm_files_held' ];
			}

			\Nino\Http::fail( $request, 409, $kept['why'], $kept['code'], [ $kept['package'], $kept['why'] ] );
		}
	}
}

<?php
declare(strict_types=1);

namespace Nino\Modules\CrmFiles {

	use Nino\Modules\Crm;
	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Projects;
	use Nino\Modules\Crm\Wipe;
	use Nino\Modules\Files;
	use Nino\Modules\Files\Store;

	/**
	 *	Scope		What is a client's among the folders and files of Files, and what stands in the way of a row of the package. The index of Files knows groups and no clients: a folder is a client's where its group is the group of a client
	 *							that is there (Clients::ofGroup()), and every action of the package is for those folders and for no others - a folder of the site, of Members or of nobody is none of its business, answered as unknown.
	 *
	 *							The index of Files is a php file. Where it cannot be read it is NOT empty: state() says so, and whatever would take "nothing there" for an answer - a count, a deletion, a list - stops with a sentence instead.
	 *
	 *							The rows of the package are written in Db::transaction() of the core, which joins a transaction the caller holds already - the release of a document will, once crm-documents fires its hook, which nothing does yet - and in which
	 *							the package asks, before it writes a row, whether a run of the test phase is not finished (Wipe::unfinished()) and whether the project is there (project()).
	 *
	 *	@package						Dape/Nino
	 */
	class Scope {

		/**	The key of the package	*/
		public const string KEY = 'crm-files';

		/**	Set in the app data of a request that was told that the projects cannot be read	*/
		private const string UNREAD = './crm-files/projects-unread';

		/**
		 *	Whether the package works: it is on and so is Files
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool
		 */
		public static function on( array &$appData ): bool {

			return Crm::featureOn( $appData, self::KEY ) === true && Crm::featureOn( $appData, 'files' ) === true;
		}

		/**
		 *	What the index of Files is, as Files says it (Files::indexState()): ok (readable), none (there is no file: no folder, no file), unreadable (a file that is there and is no index, or that php cannot load) or off (Files is not on)
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string
		 */
		public static function state( array &$appData ): string {

			// Files that is not on has no index to read: what is in it cannot be told, which is not the same as nothing
			if( Crm::featureOn( $appData, 'files' ) === false )
				return 'off';

			return match( Files::indexState( $appData ) ) { 'readable' => 'ok', 'missing' => 'none', default => 'unreadable' };
		}

		/**
		 *	The client of a group, where the group is the group of a client
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$group
		 *
		 *	@return 	array|null								As Clients::get() has it
		 */
		public static function clientOfGroup( array &$appData, string $group ): ?array {

			return Clients::ofGroup( $appData, $group );
		}

		/**
		 *	A folder that is a client's
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$id						The id of a folder; anything else is none
		 *
		 *	@return 	array|null								[ the folder as Files has it, the client ]; null for an id that is none, a folder nobody has and a folder of a group that is no client's
		 */
		public static function folderOf( array &$appData, string $id ): ?array {

			$folder = preg_match( Store::ID, $id ) === 1 ? Store::folder( $appData, $id ) : null;
			$client = $folder === null ? null : self::clientOfGroup( $appData, (string) $folder['group'] );

			return $folder === null || $client === null ? null : [ $folder, $client ];
		}

		/**
		 *	A file that lies in a folder of a client
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$id
		 *
		 *	@return 	array|null								[ the file, its folder, the client ]; null where there is none of that
		 */
		public static function fileOf( array &$appData, string $id ): ?array {

			$file = preg_match( Store::ID, $id ) === 1 ? Store::file( $appData, $id ) : null;
			$found = $file === null ? null : self::folderOf( $appData, (string) $file['folder'] );

			return $found === null ? null : [ $file, $found[0], $found[1] ];
		}

		/**
		 *	Whether a thing that was made in the group of a client is still the client's: where the client was deleted while it was made, the deletion has been through before the thing was there, and nothing will
		 *	delete it - the caller does, and answers as it would to a client that is none. Asked AFTER the thing is in the index of Files, so that whichever came first, the thing or the deletion, one of them takes it
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id						The client the thing was made for
		 *	@param		string		$group
		 *
		 *	@return 	bool
		 */
		public static function stillThere( array &$appData, int $id, string $group ): bool {

			$client = self::clientOfGroup( $appData, $group );

			return $client !== null && (int) $client['id'] === $id;
		}

		/**
		 *	Whether the group of a client is being closed: a client was deleted, or the test phase ran, and the step that deletes the folders of the group is not through. Its folders are shut to the members until it is. A group
		 *	that is no group of a client is never closed; where the table cannot be read, a group of a client is taken for one that is (what cannot be judged is not given). A database that another process holds is no such table: it is
		 *	not "closed" either, and the \PDOException goes on to the caller, which decides: the hook of Files (Access::shut() through callbackFolder()) refuses what it cannot judge, so a member is shut out as for a group that is being closed, and a caller inside Api::run() answers 503 with the time to wait
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$group
		 *
		 *	@return 	bool
		 *
		 *	@throws		\PDOException							The database is held by another process for longer than the core waits (Db::occupied())
		 */
		public static function closing( array &$appData, string $group ): bool {

			if( preg_match( Clients::GROUP, $group ) !== 1 )
				return false;

			try {
				return Db::row( $appData, 'SELECT grp FROM files_closing WHERE grp = :group', [ 'group' => $group ] ) !== null;
			}
			catch( \Throwable $e ) {

				if( $e instanceof \Nino\Failure || ( $e instanceof \PDOException && Db::occupied( $e ) === true ) )
					throw $e;

				return true;
			}
		}

		/**
		 *	Whether a project is there, as the core says it (Projects::exists(): read from the disk at the time of the call, and not from what this request has kept). Asked inside Db::transaction() it is as sure as the transaction; the callers that
		 *	write a row ask it there, after Wipe::unfinished(), and write nothing where the answer is not true
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$id
		 *
		 *	@return 	bool|null									null where the projects cannot be read (the core throws a \RuntimeException, and a file that is no php is a \ParseError): nobody knows, which is neither there nor gone - nothing is written, nothing is deleted, nothing is given
		 */
		public static function project( array &$appData, string $id ): ?bool {

			// What this request could not look at it does not look at a second time: the kernel keeps what it read of a file it could not include, and a second read in the same request is given the old content - a request that was told that the projects cannot
			// be read writes nothing for them
			if( ( $appData[self::UNREAD] ?? false ) === true )
				return null;

			try {
				return Projects::exists( $appData, $id );
			}
			catch( \Throwable $e ) {

				if( $e instanceof \Nino\Failure )
					throw $e;

				$appData[self::UNREAD] = true;

				return null;
			}
		}

		/**
		 *	A project, as the core has it (Projects::get()): null for one that is not found, and for a type file the kernel cannot read - no php, a number, a list that is no list: what cannot be looked at is not a project, and no caller takes it for one. Whether
		 *	"not found" is "gone" or "nobody knows" is project()'s to say; a request that met a file it cannot read is told so by project() from then on
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$id
		 *
		 *	@return 	array|null
		 */
		public static function get( array &$appData, string $id ): ?array {

			try {
				return Projects::get( $appData, $id );
			}
			catch( \PDOException $e ) {

				// A database that cannot be read or is held is what it is, and is answered as that: it says nothing of whether the projects can be read, and the request is not told that they cannot
				throw $e;
			}
			catch( \Throwable $e ) {

				if( $e instanceof \Nino\Failure )
					throw $e;

				$appData[self::UNREAD] = true;

				return null;
			}
		}

		/**
		 *	What stands in the way of a row for a project, asked INSIDE Db::transaction() - under the write lock, so that the answer is true of the moment the row is written: a run of the test phase that is not finished (Wipe::unfinished():
		 *	what the run still holds was read before its rows went, and a row written at that moment could be taken for one of them), a project that is gone, a project that cannot be looked at. The caller writes nothing where this answers
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$project
		 *
		 *	@return 	string|null								null where the row may be written; wiping, unknown (the project is gone) or projects (it cannot be looked at)
		 */
		public static function blocked( array &$appData, string $project ): ?string {

			if( Wipe::unfinished( $appData ) === true )
				return 'wiping';

			$there = self::project( $appData, $project );

			return $there === true ? null : ( $there === false ? 'unknown' : 'projects' );
		}

		/**
		 *	Every project of every client, the newest first within a client: what the screens list. A project of a client that is none is not here
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											Each as Projects::ofClient() has it
		 */
		public static function projects( array &$appData ): array {

			$all = [];

			foreach( Clients::list( $appData ) as $client )
				foreach( Projects::ofClient( $appData, (string) $client['number'] ) as $project )
					$all[] = $project;

			return $all;
		}

		/**
		 *	The time of an entry, as the tables of the core write it
		 *
		 *	@return 	string
		 */
		public static function now(): string {

			return gmdate( 'Y-m-d\TH:i:s\Z' );
		}

		/**
		 *	One line of text that may stand in a row: no control character, valid UTF-8, cut to a length
		 *
		 *	@param		string		$text
		 *	@param		int				$most
		 *
		 *	@return 	string
		 */
		public static function line( string $text, int $most = 200 ): string {

			return trim( mb_substr( (string) preg_replace( '/[\x00-\x1F\x7F\x{2028}\x{2029}]+/u', ' ', mb_scrub( $text, 'UTF-8' ) ), 0, $most, 'UTF-8' ) );
		}
	}
}

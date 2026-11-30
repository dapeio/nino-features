<?php
declare(strict_types=1);

namespace Nino\Modules\CrmFiles {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Surface\Texts;
	use Nino\Modules\Files;
	use Nino\Modules\Files\Store;

	/**
	 *	Erase		What the package holds of a client that goes with its deletion and with the test phase: the rows of its tables, and the folders of its group in Files with the files in them. The step of the deletion of a client
	 *							(Erasure::add() of the core, key files) counts the files, deletes the rows in the transaction of the database step (the client row goes after them, and the tables restrict it) and, after the commit, the folders
	 *							of the group with their files - Store::wipeGroups(), which takes the entries out of the index in one write and the bytes after it - again and again until none is left. The step of the test phase does the same for
	 *							every client at once. The folders go BY GROUP, as they stand when the step runs and not as a list that was read before: a folder made while the client was being deleted is in the group too.
	 *
	 *							The steps run without a person at the workbench of Files, and what they delete is the data layer's (Store::wipeGroups(), which Files has no public operation for: the data of a group that leaves goes with it, and a package that must keep
	 *							a file keeps the group); the uploads that were begun in the folders that go are taken by Files::dropParts() before the folders go and once more after them (the ids of the folders are what Files keeps them under). What the steps do NOT do: they never ask the packages whether a file may go
	 *							(Held) - a client that is deleted takes its files, which is what the owner typed the number for - and they delete no folder for having no row:
	 *							the folders of a group are the client's, and a group is the client's only while a client has it.
	 *							A step can run days after the database step, or after an older backup was restored; it deletes only what is nobody's now: where a client has the group again - the restore brought it back, or the number was given
	 *							anew - nothing is deleted and the step is done. Nothing here takes "I cannot read it" for "there is nothing": where the index of Files cannot be read the client is held back (the hook '/crm/client/holds'), the gather
	 *							of the test phase throws so that the run ends before anything is deleted, and a step that is asked all the same answers that it is not done.
	 *
	 *							The grave stone. The folders of a group go AFTER the commit of the deletion, and a group that has no client is not Files' to judge: its members - the accounts of Members stay - would have every file of it from the commit
	 *							until the step is through, and for good where it fails. So the step that has rows writes, in the transaction of the deletion of the client and of the test phase, a row of the table files_closing for the group, and
	 *							the folders of a group with such a row are shut to the members (Access::shut()) - for the file, the listing and the mails; finish() and leftover() take the row away when the folders of the group are gone. Where a
	 *							client has the group again the row stays and the folders stay shut; the status line files-closing says so.
	 *
	 *							Concurrency. Whatever makes a folder or a row for a client while it is deleted comes before the commit of the deletion - the folders go with the group after it, the rows with the transaction - or after it: the row finds no
	 *							client, the folder is deleted by whoever made it (see Folders). Every order is one of the two, and the answer of the action says which.
	 *
	 *	@package						Dape/Nino
	 */
	class Erase {

		/**	The key of the step of the deletion and of the test phase: the name of its count	*/
		public const string KEY = 'files';

		/**
		 *	How many files the client has in the folders of its group
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				id, number and email
		 *
		 *	@return 	int
		 */
		public static function count( array &$appData, array $client ): int {

			$group = self::group( $client );

			if( $group === '' || in_array( Scope::state( $appData ), [ 'unreadable', 'off' ], true ) === true )
				return 0;

			$folders = array_column( Store::folders( $appData, $group ), 'id' );

			return count( array_filter( Store::read( $appData )['files'], static fn( array $file ): bool => in_array( $file['folder'], $folders, true ) ) );
		}

		/**
		 *	What the step needs to find the folders when the client row is gone: the group, asked before the database step and kept in the journal
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				id, number and email
		 *
		 *	@return 	array											group
		 */
		public static function gather( array &$appData, array $client ): array {

			return [ 'group' => self::group( $client ) ];
		}

		/**
		 *	The rows of the client, inside the transaction of the database step: the client row goes after them
		 *
		 *	@param		array 		&$appData
		 *	@param		callable	$run					A statement of the transaction
		 *	@param		array 		$client				id, number and email
		 *
		 *	@return 	int												0: the files that went are counted by the step that deletes them
		 */
		public static function rows( array &$appData, callable $run, array $client ): int {

			$run( 'DELETE FROM files_folders WHERE client_id = :id', [ 'id' => (int) $client['id'] ] );
			$run( 'DELETE FROM files_downloads WHERE client_id = :id', [ 'id' => (int) $client['id'] ] );
			self::close( $run, self::group( $client ) );

			return 0;
		}

		/**
		 *	Delete the folders of the group with their files, after the commit. Done only where the index could be read and no folder of the group is left; a step that cannot read, cannot write or finds one left answers false
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$gathered			group
		 *	@param		array 		&$done				The counts so far: files is raised by what was deleted now
		 *
		 *	@return 	bool
		 */
		public static function finish( array &$appData, array $gathered, array &$done ): bool {

			$group = is_string( $gathered['group'] ?? null ) === true ? $gathered['group'] : '';

			if( preg_match( Clients::GROUP, $group ) !== 1 )
				return false;

			$gone = [];

			if( self::remove( $appData, $group, $gone ) === false )
				return false;

			$done[self::KEY] = (int) ( $done[self::KEY] ?? 0 ) + $gone['files'];

			return true;
		}

		/**
		 *	The hook '/crm/client/holds': a client is held back while the index of Files cannot be read - what it holds could not be deleted, and nothing may be taken for nothing
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$asked				id, number, emails and holds, to which an entry is added
		 *
		 *	@return 	void
		 */
		public static function callbackHolds( array &$appData, array &$asked ): void {

			$state = Scope::state( $appData );

			if( is_array( $asked['holds'] ?? null ) === false || in_array( $state, [ 'unreadable', 'off' ], true ) === false )
				return;

			$asked['holds'][] = [ 'key' => Scope::KEY, 'label' => Texts::word( $appData, 'files.hold-label' ), 'count' => 0, 'blocks' => true, 'why' => Texts::word( $appData, $state === 'off' ? 'files.hold-off' : 'files.hold-index' ) ];
		}

		/**
		 *	What the test phase has to find, read in its transaction before a client goes: the groups of all the clients. Where the index cannot be read this throws, and the run ends before anything is deleted
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											groups: a list of the groups
		 *
		 *	@throws		\RuntimeException					The index of Files cannot be read
		 */
		public static function gatherAll( array &$appData ): array {

			if( in_array( Scope::state( $appData ), [ 'unreadable', 'off' ], true ) === true )
				throw new \RuntimeException( 'the index of Files cannot be read' );

			// The group of EVERY client, with a folder or without: a client that has none now may be given one while the run goes (the owner makes it, a customer's upload folder), and after the run the number is given anew
			$groups = [];

			foreach( Clients::list( $appData ) as $client ) {

				$group = self::group( $client );

				if( $group !== '' )
					$groups[] = $group;
			}

			return [ 'groups' => array_values( array_unique( $groups ) ) ];
		}

		/**
		 *	The step of the test phase that has rows: the rows of every client, in front of the clients
		 *
		 *	@param		array 		&$appData
		 *	@param		callable	$run					A statement of the transaction
		 *
		 *	@return 	int												0: the files that went are counted by the step that deletes them
		 */
		public static function rowsAll( array &$appData, callable $run ): int {

			// The groups of the clients are marked in the transaction that deletes the clients: from the commit on the folders of a group that has no client are shut, until the step that deletes them is through
			foreach( Clients::list( $appData ) as $client )
				self::close( $run, self::group( $client ) );

			$run( 'DELETE FROM files_downloads' );
			$run( 'DELETE FROM files_folders' );

			return 0;
		}

		/**
		 *	The test phase: delete the folders of the groups the gather read, and their files, where no client has the group now. Done only where the index could be read and no folder of any of the groups is left
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$done				The counts so far: files is raised to what was deleted now
		 *	@param		array 		$gathered			groups
		 *
		 *	@return 	bool
		 */
		public static function leftover( array &$appData, array &$done, array $gathered ): bool {

			$groups = $gathered['groups'] ?? null;

			if( is_array( $groups ) === false || array_filter( $groups, static fn( mixed $group ): bool => is_string( $group ) === false || preg_match( Clients::GROUP, $group ) !== 1 ) !== [] )
				return false;

			$deleted = 0;

			foreach( $groups as $group ) {

				$gone = [];

				if( self::remove( $appData, (string) $group, $gone ) === false )
					return false;

				$deleted += $gone['files'];
			}

			$done[self::KEY] = max( (int) ( $done[self::KEY] ?? 0 ), $deleted );

			return true;
		}

		/**
		 *	The grave stone of a group, written in the transaction of the step that deletes its client: from the commit on, the folders of the group are shut to its members (Access) - the folders go after the commit, and until they
		 *	are gone a group that has no client is not Files' to judge. It is taken away by finish() and leftover() when the folders are gone, and by the fix of the status where none is left
		 *
		 *	@param		callable	$run					A statement of the transaction
		 *	@param		string		$group
		 *
		 *	@return 	void
		 */
		private static function close( callable $run, string $group ): void {

			if( preg_match( Clients::GROUP, $group ) === 1 )
				$run( 'INSERT OR IGNORE INTO files_closing ( grp, since ) VALUES ( :group, :since )', [ 'group' => $group, 'since' => Scope::now() ] );
		}

		/**
		 *	Delete the folders of a group and read the index once more. Nothing is deleted where a client has the group
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$group
		 *	@param		array 		&$gone				files: how many files went with the folders
		 *
		 *	@return 	bool											True where the index could be read and no folder of the group is left
		 */
		private static function remove( array &$appData, string $group, array &$gone ): bool {

			$gone = [ 'files' => 0 ];

			if( in_array( Scope::state( $appData ), [ 'unreadable', 'off' ], true ) === true )
				return false;

			// A client that has the group - one an older backup brought back, one that was given the number anew - is somebody's: what is its is not deleted by the step of a client that is gone. The grave stone of the group
			// stays, so that the folders stay shut to its members until the owner has looked at them (the status says so)
			if( Clients::ofGroup( $appData, $group ) !== null )
				return true;

			// The uploads that were begun in the folders that go are taken BEFORE the folders: the part of an upload that is not finished has no entry in the index, nobody would delete it with the folder, and a run that stops after the folders went is
			// run a second time by a press that does not know the ids of the folders
			$folders = array_map( 'strval', array_column( Store::folders( $appData, $group ), 'id' ) );

			if( is_string( Files::dropParts( $appData, $folders ) ) === true )
				return false;

			$wiped = Store::wipeGroups( $appData, static fn( string $found ): bool => $found === $group );

			if( is_string( $wiped ) === true )
				return false;

			foreach( $wiped['files'] as $file )
				\Nino\Callbacks::doCallbacks( $appData, '/files/delete', $file );

			$gone['files'] = count( $wiped['files'] );

			if( in_array( Scope::state( $appData ), [ 'unreadable', 'off' ], true ) === true || Store::folders( $appData, $group ) !== [] )
				return false;

			// And once more after the folders went: an upload that was begun while they went is kept by Files under the folder it was begun for, which the ids name. What this cannot take - the index is refused a write - is for the sweep of Files,
			// and the step is done: the folders are gone, which is what the step is for
			Files::dropParts( $appData, $folders );

			// The folders are gone, and the grave stone goes with the last of them
			Db::exec( $appData, 'DELETE FROM files_closing WHERE grp = :group', [ 'group' => $group ] );

			return true;
		}

		/**
		 *	The group of a client as the step files it: '' for a number that is none
		 *
		 *	@param		array 		$client
		 *
		 *	@return 	string
		 */
		private static function group( array $client ): string {

			return is_string( $client['number'] ?? null ) === true ? Clients::group( $client['number'] ) : '';
		}
	}
}

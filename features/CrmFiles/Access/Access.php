<?php
declare(strict_types=1);

namespace Nino\Modules\CrmFiles {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Files\Store;

	/**
	 *	Access		What Files lets a member of a client have, narrowed by what the owner holds back: the two hooks of Files that only take away, '/files/folder-allowed' (whether a member may know of a folder at all: callbackFolder()) and '/files/allowed' (what of
	 *							a file the member may have: callbackAllowed()). The package answers them with the portal or without; the portal that comes with its own rules - a step of its gate that is pending, a guest of a released project - answers the same hooks
	 *							of Files and the hook '/files/granted' itself, and asks reach() here for what the folder is.
	 *
	 *							A member of a client is a member of its group (Clients::ofGroup()). A FOLDER IS SHUT (shut()) to the members of its group where its group is being closed (a client that is deleted, the test phase: Scope::closing(), Erase), where it is a folder of a client that is
	 *							no upload folder and no valid row opens it - the folder of a living project of that client (Folders::projectsOf(), see Folders::valid()) is the one a row opens; a folder with no valid mapping - the project went to another client, was removed, the
	 *							row is not there (an older backup was restored, a crash between the folder and the row), the projects cannot be read - is a folder of nobody's project - and where something holds the project of the folder back from its client (the hook
	 *							'/crm/project/withheld'). Files asks the question of a shut folder in every place where a member learns of a folder or writes into it - the browser (the name of the folder is not drawn), the files of the folder, the upload, and the mails
	 *							about it, for each recipient (no mail names a file of it) - and the owner, who has the permission of Files, still sees it. A folder of a group that is no client's is left as Files has it, the upload folder of a client is the group's own, and an answer
	 *							of false is never turned into true. THE RULES of a project, for a file of an open folder (callbackAllowed()): without the download of the project (Release::on()) its files are not saved: what a browser plays or shows in place (audio, video, an image, a PDF) is given to
	 *							be played and shown, but a file that is asked for as a download, a final file and a file the route hands out as an attachment (text, an archive, a document) are held back - and what a member put there themselves is theirs, whatever the switch
	 *							says. Where several projects name one folder, the strictest holds: one that is held back, or whose download is closed, holds the folder for all of them. A file that cannot be judged - the database cannot be read, a listener broke - is not given
	 *							(fail closed). Both hooks run under the lock of the index of Files where Files asks them inside a write (an upload), and neither writes nor asks Files::allowed() or Files::folderAllowed().
	 *
	 *	@package						Dape/Nino
	 */
	class Access {

		/**	The hook the packages say what holds the files of a project back from its client with, as the core asks it	*/
		public const string WITHHELD = '/crm/project/withheld';

		/**
		 *	What reaches a member of a client to a file by its folder: own where the folder is one of the group of the client, with the projects whose rules hold (those that name the folder); none for the rest
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				The client of the member
		 *	@param		string		$folder
		 *
		 *	@return 	array											as (own or none) and projects
		 *
		 *	@throws		\PDOException							The database is held by another process for longer than the core waits: it is not known whether the group is being closed, and nothing is given (Scope::closing())
		 */
		public static function reach( array &$appData, array $client, string $folder ): array {

			$held = $folder === '' ? null : Store::folder( $appData, $folder );

			if( $held === null || $held['group'] !== Clients::group( (string) $client['number'] ) || Scope::closing( $appData, (string) $held['group'] ) === true )
				return [ 'as' => 'none', 'projects' => [] ];

			return [ 'as' => 'own', 'projects' => Folders::projectsOf( $appData, $folder ) ];
		}

		/**
		 *	Whether a file is one the owner's finished work: visible and final - the only files a guest of a released project reads, of any kind
		 *
		 *	@param		array 		$file
		 *
		 *	@return 	bool
		 */
		public static function guestFile( array $file ): bool {

			return ( $file['visible'] ?? false ) === true && ( $file['final'] ?? false ) === true;
		}

		/**
		 *	Whether a file is one a player plays: audio or video
		 *
		 *	@param		string		$mime
		 *
		 *	@return 	bool
		 */
		public static function medium( string $mime ): bool {

			return preg_match( '#^(audio|video)/#', $mime ) === 1;
		}

		/**
		 *	Whether something holds the files of a project back from its client: a listener of the hook says so with an entry of the list withheld, or breaks - what it would have said is not known. A listener that throws or answers in no form holds the files back
		 *	here as it does in Projects::waiting() (fail closed: what is given cannot be taken back); this asks the listeners afresh each time, where waiting() keeps its answer for the rest of the request, and a release that cannot be taken back is not made on an answer that was kept
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$project
		 *	@param		int				$client
		 *
		 *	@return 	bool
		 */
		public static function withheld( array &$appData, string $project, int $client ): bool {

			foreach( \Nino\Callbacks::registered( $appData, self::WITHHELD ) as $callback ) {

				$own = [ 'project' => $project, 'client' => $client, 'withheld' => [] ];

				try {
					$returned = call_user_func_array( $callback, [ &$appData, &$own ] );
				}
				catch( \Throwable $e ) {

					if( $e instanceof \Nino\Failure )
						throw $e;

					return true;
				}

				$answer = $returned ?? $own;

				if( is_array( $answer ) === false || is_array( $answer['withheld'] ?? null ) === false )
					return true;

				// Anything in the list holds the files back, whatever it says: an entry that is no entry of the form is no "nothing is held back" either
				if( $answer['withheld'] !== [] )
					return true;
			}

			return false;
		}

		/**
		 *	'/files/allowed'
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$args				file, member, download, listing and allowed
		 *
		 *	@return 	void
		 */
		public static function callbackAllowed( array &$appData, mixed &$args ): void {

			if( is_array( $args ) === false || ( $args['allowed'] ?? false ) !== true )
				return;

			try {
				$denied = self::denied( $appData, $args );
			}
			catch( \Throwable $e ) {

				if( $e instanceof \Nino\Failure )
					throw $e;

				// Whatever cannot be read cannot be judged, and what cannot be judged is not given
				$denied = true;
			}

			if( $denied === true )
				$args['allowed'] = false;
		}

		/**
		 *	'/files/folder-allowed': a member may not know of a folder that is shut (shut()), whatever it asks for - to list it, to read a file of it, to upload into it, to be mailed about it. Runs under the lock of the index where Files asks it inside the write of an
		 *	upload: it reads (the table of the package, the elements, the hooks of the withheld projects) and writes nothing. A question that cannot be answered - a table that cannot be read, a listener that breaks - is a no, and the folder is not there for the member
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$asked				group, folder, member, purpose and allowed
		 *
		 *	@return 	void
		 */
		public static function callbackFolder( array &$appData, mixed &$asked ): void {

			if( is_array( $asked ) === false || ( $asked['allowed'] ?? false ) !== true )
				return;

			try {
				$shut = is_array( $asked['folder'] ?? null ) === false || self::shut( $appData, $asked['folder'] ) === true;
			}
			catch( \Throwable $e ) {

				if( $e instanceof \Nino\Failure )
					throw $e;

				// Whatever cannot be read cannot be judged, and what cannot be judged is not given
				$shut = true;
			}

			if( $shut === true )
				$asked['allowed'] = false;
		}

		/**
		 *	Whether the file of the question is held back from the member by the rules of its project. A folder that is shut has been answered before: Files asks '/files/folder-allowed' for the folder of the file ahead of this hook, and a no ends it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	bool
		 */
		private static function denied( array &$appData, array $args ): bool {

			$file = is_array( $args['file'] ?? null ) === true ? $args['file'] : [];
			$folder = Store::folder( $appData, (string) ( $file['folder'] ?? '' ) );

			// A folder that is no client's - the group is none of a client - is Files' to judge
			if( $folder === null || Clients::ofGroup( $appData, (string) $folder['group'] ) === null )
				return false;

			// The upload folder of a client is the group's own: Files' rule stands there
			if( $folder['upload'] === true )
				return false;

			$projects = Folders::projectsOf( $appData, (string) $folder['id'] );
			$own = ( $file['by']['kind'] ?? '' ) === 'member' && ( $file['by']['id'] ?? '' ) === ( $args['member']['id'] ?? null );

			foreach( $projects as $project )
				if( Release::on( $appData, (string) $project['id'] ) === false && $own === false )
					return ( $args['listing'] ?? false ) === false && ( ( $args['download'] ?? false ) === true || ( $file['final'] ?? false ) === true || Store::inline( (string) ( $file['mime'] ?? '' ) ) === false );

			return false;
		}

		/**
		 *	Whether a folder is shut to the members of its group, and nothing of it is theirs to know: its files are not given, listed or mailed about. A folder of a group that is being closed (Scope::closing(): the client is deleted
		 *	and the step that deletes its folders is not through); a folder of a client that is no upload folder and that no valid row names, which is where a project is gone, a client was changed or the rows cannot be read
		 *	(fail closed); and a folder of a project that something holds back from its client (the hook '/crm/project/withheld'). A folder that is no client's is never shut here: it is Files' to judge
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$folder				As Files has it
		 *
		 *	@return 	bool
		 *
		 *	@throws		\PDOException							The database is held by another process for longer than the core waits (Scope::closing()); callbackFolder() takes it for a no, as it takes every question it cannot answer
		 */
		public static function shut( array &$appData, array $folder ): bool {

			$group = (string) ( $folder['group'] ?? '' );

			if( Scope::closing( $appData, $group ) === true )
				return true;

			if( Clients::ofGroup( $appData, $group ) === null || ( $folder['upload'] ?? false ) === true )
				return false;

			$projects = Folders::projectsOf( $appData, (string) $folder['id'] );

			if( $projects === [] )
				return true;

			foreach( $projects as $project )
				if( self::withheld( $appData, (string) $project['id'], (int) $project['client_id'] ) === true )
					return true;

			return false;
		}
	}
}

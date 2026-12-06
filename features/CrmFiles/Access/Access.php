<?php
declare(strict_types=1);

namespace Nino\Modules\CrmFiles {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Projects as Core;
	use Nino\Modules\CrmPortal\Accounts;
	use Nino\Modules\CrmPortal\Gate;
	use Nino\Modules\Files\Store;

	/**
	 *	Access		What Files lets a member of a client have, narrowed by what the owner holds back: the two hooks of Files that only take away, '/files/folder-allowed' (whether a member may know of a folder at all: callbackFolder()) and '/files/allowed' (what of
	 *							a file the member may have: callbackAllowed()) - and the hook of the route of Files that opens a file for an account of the workbench ('/files/opened': callbackOpened()). The package answers them with the portal or without; the portal that comes with its own rules - a step of its gate that is pending, a guest of a released project - answers the same hooks
	 *							of Files and the hook '/files/granted' itself, and asks reach() here for what the folder is.
	 *							With the portal on a step of its gate that is pending for the client holds back every account of the group of the client, the one without an account of the portal too: it reads and uploads nothing, and is mailed nothing about a folder.
	 *
	 *							AN ACCOUNT AT THE WORKBENCH with the permission of the CRM and not that of the panel of Files is shown the files of the clients by the CRM - its lists, the threads of its media, its links - and is given the bytes of exactly those: a file in a folder of a client, whatever its
	 *							kind, hidden or visible (callbackOpened()). The rules of a member - the gate, the download of a project - are no rules of the owner's side and are not asked there.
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
		 *	What reaches a member of a client to a file by its folder: own where the folder is one of the group of the client, with the projects whose rules hold (those that name the folder); guest where the portal is on and the folder is the folder of
		 *	a project that is released to the client (the projects are the released ones that name it); none for the rest
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				The client of the member
		 *	@param		string		$folder
		 *
		 *	@return 	array											as (own, guest or none) and projects
		 *
		 *	@throws		\PDOException							The database is held by another process for longer than the core waits: it is not known whether the group is being closed, and nothing is given (Scope::closing())
		 */
		public static function reach( array &$appData, array $client, string $folder ): array {

			$held = $folder === '' ? null : Store::folder( $appData, $folder );

			if( $held === null || Scope::closing( $appData, (string) $held['group'] ) === true )
				return [ 'as' => 'none', 'projects' => [] ];

			if( $held['group'] === Clients::group( (string) $client['number'] ) )
				return [ 'as' => 'own', 'projects' => Folders::projectsOf( $appData, $folder ) ];

			$released = self::released( $appData, $client, $held );

			return $released === [] ? [ 'as' => 'none', 'projects' => [] ] : [ 'as' => 'guest', 'projects' => $released ];
		}

		/**
		 *	The projects named by a folder that are released to a client: none where the portal is not on, for an upload folder and for a folder that no valid mapping names
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it
		 *	@param		array 		$folder				As Files has it
		 *
		 *	@return 	array											Each as Folders::projectsOf() has it
		 *
		 *	@throws		\PDOException							The database is held by another process for longer than the core waits
		 */
		private static function released( array &$appData, array $client, array $folder ): array {

			// The upload folder is no folder of a project and no row names it, so the projects of it are none all the same: the test stays for the day a row names one, because a guest never reaches the upload folder of the client it is a guest of
			if( \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === false || $folder['upload'] === true )
				return [];

			return array_values( array_filter( Folders::projectsOf( $appData, (string) $folder['id'] ), static fn( array $project ): bool => Core::shared( $appData, (int) $client['id'], (string) $project['id'] ) !== null ) );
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
		 *	'/files/folder-allowed': a member may not know of a folder that is shut (shut()), whatever it asks for - to list it, to read a file of it, to upload into it, to be mailed about it; and a client with a step of the gate to take uploads nothing and is mailed nothing, with the portal on. Runs under the lock of the index where Files asks it inside the write of an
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
				// An upload is asked afresh, each time: the write that follows it must not go on what an earlier question of the request found while the group was not yet being closed. The other questions are asked many times for the same folder
				// (once for each file of a list) and are kept for the request (see kept())
				$upload = ( $asked['purpose'] ?? '' ) === 'upload';

				// A mail cannot be taken back either: the question of the recipients of a mail is asked afresh, as the gate stands at that moment
				$fresh = $upload === true || ( $asked['purpose'] ?? '' ) === 'notify';
				$shut = is_array( $asked['folder'] ?? null ) === false || ( $upload === true ? self::shut( $appData, $asked['folder'] ) : self::shutKept( $appData, $asked['folder'] ) ) === true
					// A client with a step of the gate to take sends nothing either: the page of the uploads is the portal's and the portal leads it to the step, but the route of Files is open to whoever posts to it. Nor is it mailed about the files of
					// its folder: the mail names them, and the gate holds them back from every account of the group (callbackAllowed())
					|| ( $fresh === true && self::gateOpen( $appData, $asked['member'] ?? null, true ) === true );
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
		 *	'/files/opened': the bytes of a file for an account at the workbench that holds the permission of the CRM and not that of the panel of Files, as Files asks it on its route after its own rules said no - and only for what the CRM shows that account: a file in a folder
		 *	of a client (Scope::fileOf(): the lists, the threads and the links of the CRM name no other), of any kind, visible or hidden, in a folder that is shut to the members of the client or not. An account without the permission of the CRM, a visitor, a member and a file of a
		 *	folder that is no client's are not answered yes; a question that cannot be answered - the index of Files that cannot be read, a table that cannot be read, a listener that breaks - is not either
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$asked				file, download and opened
		 *
		 *	@return 	void
		 */
		public static function callbackOpened( array &$appData, mixed &$asked ): void {

			if( is_array( $asked ) === false || ( $asked['opened'] ?? false ) === true || is_array( $asked['file'] ?? null ) === false || is_string( $asked['file']['id'] ?? null ) === false )
				return;

			try {
				$given = \Nino\Auth::checkPermission( $appData, \Nino\Modules\Crm::MANAGE_PERM ) === true && Scope::state( $appData ) !== 'unreadable' && Scope::fileOf( $appData, $asked['file']['id'] ) !== null;
			}
			catch( \Throwable $e ) {

				if( $e instanceof \Nino\Failure )
					throw $e;

				// Whatever cannot be read cannot be judged, and what cannot be judged is not given
				$given = false;
			}

			if( $given === true )
				$asked['opened'] = true;
		}

		/**
		 *	'/files/granted': the read access of a guest of a released project - to a visible final file of the folder of a project that is released to the client of the account, of any kind. The hook of Files asks it where its own rule says no, and the folder
		 *	(callbackFolder()) and the rules of the project (callbackAllowed(): the download of the project, the gate) are asked after it, so that a project that is withheld or whose download is closed gives the guest nothing it does not give its client. Entered only
		 *	where the portal is on. A question that cannot be answered is no grant
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$asked				file, member, download, listing and granted
		 *
		 *	@return 	void
		 */
		public static function callbackGranted( array &$appData, mixed &$asked ): void {

			if( is_array( $asked ) === false || ( $asked['granted'] ?? false ) === true )
				return;

			try {
				$given = self::guest( $appData, $asked );
			}
			catch( \Throwable $e ) {

				if( $e instanceof \Nino\Failure )
					throw $e;

				// Whatever cannot be read cannot be judged, and what cannot be judged is not given
				$given = false;
			}

			if( $given === true )
				$asked['granted'] = true;
		}

		/**
		 *	Whether the account of the question is a guest of a project whose folder holds the file, and the file is one it reads
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$asked
		 *
		 *	@return 	bool
		 */
		private static function guest( array &$appData, array $asked ): bool {

			if( is_array( $asked['file'] ?? null ) === false || is_array( $asked['member'] ?? null ) === false || self::guestFile( $asked['file'] ) === false )
				return false;

			$client = is_string( $asked['member']['id'] ?? null ) === true ? Accounts::ofMember( $appData, $asked['member']['id'] ) : null;
			$folder = Store::folder( $appData, (string) ( $asked['file']['folder'] ?? '' ) );

			// A client that has a step of the gate to take is no guest yet: callbackAllowed() would say no all the same, and what is not asked is not given
			if( $client === null || $folder === null || Gate::pending( $appData, $client ) !== '' )
				return false;

			return self::released( $appData, $client, $folder ) !== [];
		}

		/**
		 *	Whether the account of a question has a step of the portal's gate to take: the client of the account - the account of a client that is off as well - or the client of the group of the member has the privacy text or its data pending. A member of no client's group whose account is linked to no client has no gate. Where the portal is
		 *	not on there is none. A question with no account is one that cannot be told: the gate is taken for open (fail closed)
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			$member				As Files hands it to the hook
		 *	@param		bool			$fresh				Ask the database even where the request holds an answer (the question of an upload)
		 *
		 *	@return 	bool
		 */
		private static function gateOpen( array &$appData, mixed $member, bool $fresh = false ): bool {

			if( \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === false )
				return false;

			if( is_array( $member ) === false || is_string( $member['id'] ?? null ) === false )
				return true;

			$id = $member['id'];
			$group = is_string( $member['group'] ?? null ) === true ? $member['group'] : '';

			// The step is the client's: it stands for every account of the group of the client, the one that is linked to the client and one that is not (a member of the group with no account of the portal) alike
			$read = static function() use ( &$appData, $id, $group ): bool {

				foreach( [ Accounts::clientOf( $appData, $id ), Clients::ofGroup( $appData, $group ) ] as $client )
					if( $client !== null && Gate::pending( $appData, $client ) !== '' )
						return true;

				return false;
			};

			return $fresh === true ? $read() : self::kept( $appData, 'gate|'. $id. '|'. $group, $read );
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

			// A client that has a step of the gate to take is given no file, whatever the file is
			if( self::gateOpen( $appData, $args['member'] ?? null ) === true )
				return true;

			$file = is_array( $args['file'] ?? null ) === true ? $args['file'] : [];
			$folder = Store::folder( $appData, (string) ( $file['folder'] ?? '' ) );

			// A folder that is no client's - the group is none of a client - is Files' to judge
			if( $folder === null )
				return false;

			$closed = self::closedDownload( $appData, $folder );

			// A folder of no client, and the upload folder of a client (the group's own: Files' rule stands there), have no project whose rules hold
			if( $closed === null )
				return false;

			$own = ( $file['by']['kind'] ?? '' ) === 'member' && ( $file['by']['id'] ?? '' ) === ( $args['member']['id'] ?? null );

			if( $closed === true && $own === false )
				return ( $args['listing'] ?? false ) === false && ( ( $args['download'] ?? false ) === true || ( $file['final'] ?? false ) === true || Store::inline( (string) ( $file['mime'] ?? '' ) ) === false );

			return false;
		}

		/**
		 *	Whether a project that names the folder has the download closed - what the rule of a project says of every file of the folder, asked once for the request and not for each file. null for a folder of no client and for an upload folder
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$folder				As Files has it
		 *
		 *	@return 	bool|null
		 *
		 *	@throws		\PDOException							The database is held by another process for longer than the core waits
		 */
		private static function closedDownload( array &$appData, array $folder ): ?bool {

			return self::kept( $appData, 'closed|'. (string) $folder['id'], static function() use ( &$appData, $folder ): ?bool {

				if( Clients::ofGroup( $appData, (string) $folder['group'] ) === null || $folder['upload'] === true )
					return null;

				foreach( Folders::projectsOf( $appData, (string) $folder['id'] ) as $project )
					if( Release::on( $appData, (string) $project['id'] ) === false )
						return true;

				return false;
			} );
		}

		/**
		 *	shut(), kept for the rest of the request: the answer for a folder is the same for each of its files, and a write of the core (the database, the projects) drops it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$folder				As Files has it
		 *
		 *	@return 	bool
		 *
		 *	@throws		\PDOException							As shut() has it
		 */
		private static function shutKept( array &$appData, array $folder ): bool {

			return (bool) self::kept( $appData, 'shut|'. (string) ( $folder['id'] ?? '' ). '|'. (string) ( $folder['group'] ?? '' ). '|'. ( ( $folder['upload'] ?? false ) === true ? '1' : '0' ), static fn(): bool => self::shut( $appData, $folder ) );
		}

		/**
		 *	What the request keeps of the answers the rules ask over and over (the same folder, the same account, for each file of a list): it lives with the answers of the database that the core keeps for the request - a write through the core and a change of the
		 *	projects drop it (the group of the projects) - and an answer that fails is not kept. The questions of a write that follows (an upload) are not asked through here
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$question			What is asked, with every value the answer depends on
		 *	@param		callable	$read
		 *
		 *	@return 	mixed
		 */
		private static function kept( array &$appData, string $question, callable $read ): mixed {

			return \Nino\Modules\Crm\Db::kept( $appData, 'projects', 'crm-files|'. $question, $read );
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

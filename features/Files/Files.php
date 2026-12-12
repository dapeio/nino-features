<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\\Files						see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Files							Folders and files for the groups of the Members feature. A folder
	 *										belongs to one group; the owner makes folders and uploads files
	 *										in the panel, and may mark one folder of a group as the one its
	 *										members upload into. A member sees the folders of their group and
	 *										the files that are visible to them, and downloads them through
	 *										GET /.files/<id>, which answers the file the kernel streams
	 *										(\Nino\Http, "Answering a File": the length, the ranges and the
	 *										pieces are the kernel's, so that a browser can play a long audio
	 *										file); a stranger and a member of another group are answered 404
	 *										alike, so nothing tells that an id exists - and the owner, whose
	 *										workbench session holds the permission of the panel, is answered with
	 *										any file that has bytes, the hidden ones and those of any group
	 *										included, so that the panel links its files to the same route. A
	 *										member uploads through POST /.files/upload, in chunks (see
	 *										Files\Upload), or with one plain form post when there is no script.
	 *
	 *										The data is Files\Store's: the index /data/files.php and the bytes
	 *										in /data/files/ - the manifest names the index only, so the daily backup
	 *										carries the index and the operator saves the bytes with the server,
	 *										and a restore marks an entry whose bytes are not there as removed (callbackRestore()).
	 *										A file can be removed from the server and stay in the index: the
	 *										entry keeps its name, size and sender and carries gone, the time the bytes went; its address
	 *										answers 410 to those who may have the file, and nothing offers it for download.
	 *
	 *										Two components put the file browser and the upload form on any page
	 *										the Builder composes (componentFilesBrowser() and componentFilesUpload()),
	 *										and the panel in Admin/Admin.php manages everything.
	 *
	 *										What other features may call - the interface this feature declares:
	 *										folders(), files(), file(), path(), allowed(), folderAllowed(), url(), version(),
	 *										grouped(), disposition(), veto(), indexState(), page(), notifyOwner() and notifyMembers(); the owner's
	 *										operations, which every one of them asks the permission of the panel for itself
	 *										(overview(), createFolder(), renameFolder(), moveFolder(), markFolder(), deleteFolder(), upload(),
	 *										change(), notify(), deleteFile(), removeFile(), moveFile(), copyFile(), renameFile(), writeFile() and
	 *										createTextFile(), which the panel's actions are made of or which do what its actions do for a file or a folder);
	 *										dropParts(), which asks no one;
	 *										and the class Files\Store, the data layer, whose methods do not ask - the caller has
	 *										decided who may. The callbacks it fires are '/files/upload' (a member's upload), '/files/add' (the
	 *										owner's) and '/files/delete', each with the entry, '/files/granted',
	 *										which allowed() fires when its own rule says no for a visible file and which
	 *										lets a module give a member read access to that file, and '/files/allowed',
	 *										which allowed() fires when it would say yes and which can withhold the file, and '/files/opened'
	 *										(the route asks it for an account at the workbench that has no permission of the panel). Two more are
	 *										questions: '/files/folder-allowed' (folderAllowed(): whether a member may know of a folder - the
	 *										browser, the files of the folder, the upload into it and the mails about it ask it, and a folder that
	 *										is withheld is a folder that is not there) and '/files/held' (whether a file or a folder is held: asked
	 *										inside the write of the index, under its lock, right before a file or a folder is deleted, removed,
	 *										moved, renamed or written over - the Store methods ask it where they are given the question).
	 *										What a group that is wiped or an account that is erased takes with it (Store::wipeGroups()) is asked
	 *										nobody: the data of a group that leaves goes with it, and a package that must keep a file keeps the group.
	 *										It listens to '/members/removed': the uploads of an account that is deleted stay in
	 *										their folder, and their sender has no name any more.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Files {

		// Where this feature's own templates are, as \Nino\Filesystem resolves them
		public const string TEMPLATES = '/features/Files/templates';

		// The permission of the panel, which the owner's operations ask for as well
		public const string MANAGE_PERM = '/_admin/files/manage';

		// The longest page the mail about new files may link
		public const int PAGE_MAX = 500;

		// The most files one mail of a notify names
		public const int NOTIFY_MAX = 200;

		// The counter of the chunk requests, \Nino\Feature::count() under this name: the folder /data/.counters/files-tries/.
		// Not 'files' all the same: a counter and the file of the index of one name do not disturb each other, but the kernel names the file in a warning
		// and the operator who finds both has to guess. It is not in the manifest's 'data': a window of an hour is nothing a backup carries
		private const string COUNTER = 'files-tries';

		private const int WINDOW = 3600;
		private const int DEFAULT_ATTEMPTS = 300;
		private const string FEATURE_KEY = 'files';

		// How many upload forms this request has drawn
		private const string FORMS = './files/forms';

		// How many mails the last call of notifyMembers() delivered
		private const string MAILED = './nino/files/mailed';

		// The hooks of the two questions other features answer: whether a member may know of a folder, and whether a file or a folder is held
		public const string FOLDER_HOOK = '/files/folder-allowed';
		public const string HELD_HOOK = '/files/held';

		// The hook of the route that lets a module open a file for an account of the workbench that has not the permission of the panel
		public const string OPENED_HOOK = '/files/opened';

		// What the question about a folder is asked for: the folder is listed (browse), a file in it is read (read), a member uploads into it (upload), a mail about it is sent (notify)
		public const array PURPOSES = [ 'browse', 'read', 'upload', 'notify' ];

		// What the question about a change is asked for
		public const array OPERATIONS = [ 'delete', 'remove', 'move', 'rename', 'write', 'folder-delete', 'folder-rename', 'folder-move' ];

		// The longest sentence of a listener that is passed on, in characters
		public const int HELD_LENGTH = 300;

		// Set in the app data while the listeners of the question about a change are heard: the index is locked then, and Store writes nothing of it meanwhile
		public const string ASKING = './nino/files/asking';

		// Set while the listeners of the question about a folder are heard: a listener that repeats the question is answered no
		private const string FOLDER_ASKING = './nino/files/folder-asking';

		// The last answer that held something in this request: operation and sentence, see veto()
		private const string VETO = './nino/files/veto';

		// What the form may say besides nothing: the query 'files' is one of these, the refusals by their codes
		private const array STATES = [ 'sent', 'files_folder', 'files_type', 'files_size', 'files_post', 'files_quota', 'files_chunk', 'files_limit', 'files_write' ];

		/**
		 *	Register the two routes this feature owns with their handlers, the merge of a restore, the hook of a deleted
		 *	account, and tell the Jstext module the words the script reads
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			// [mail-head] at the head of the mails is the place of a band: the project's own module answers it, and where none does it is empty
			\Nino\Feature::shortcode( $appData, 'mail-head', [ self::class, 'doShortcodeMailHead' ], false );

			$appData['/nino/http/routes']['GET://.files/*']				= [ 'uri' => '/.files/*' ];
			$appData['/nino/http/routes']['POST://.files/upload']	= [ 'uri' => '/.files/upload' ];

			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET://.files/*', [ self::class, 'callbackDownload' ] );
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/POST://.files/upload', [ self::class, 'callbackUpload' ] );

			// A restore of the daily backup may bring the index of a day that names files whose bytes are not on the server - see callbackRestore()
			\Nino\Callbacks::registerCallback( $appData, '/nino/admin/restore', [ self::class, 'callbackRestore' ] );

			// The accounts Members deletes: what they uploaded stays, and no longer says who sent it
			\Nino\Callbacks::registerCallback( $appData, '/members/removed', [ self::class, 'callbackRemoved' ] );

			// The words of the upload script: a published key is public, so the two lists are the words the script reads and nothing else
			if( class_exists( '\\Nino\\Modules\\Jstext' ) === true )
				\Nino\Modules\Jstext::publish( $appData, [ '/feature/files/state/', '/feature/files/script/' ] );
		}

		/**
		 *	The shortcode [mail-head], the first line of every mail that has the frame: the place of the band at its head. Another module's answer for it stands (the shortcode runs
		 *	the callbacks registered for it in turn, each given the answer of the one before); where no module answers it the place is empty
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		mixed			$args					The arguments of the shortcode, or the answer of a callback that ran before this one
		 *
		 *	@return 	string
		 */
		public static function doShortcodeMailHead( array &$appData, mixed $args ): string {

			return is_string( $args ) === true ? $args : '';
		}

		// The panel comes and goes with the feature
		public static function adminPanels( array &$appData ): array {

			return [ \Nino\Modules\Files\Admin::class ];
		}

		/**
		 *	The folders of a group, sorted by name
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$group				A slug, as Members writes it
		 *
		 *	@return 	array										A list of folders: id, group, name, upload (whether the members upload into it) and created
		 */
		public static function folders( array &$appData, string $group ): array {

			return \Nino\Modules\Files\Store::folders( $appData, $group );
		}

		/**
		 *	The files of a folder, the newest first - the hidden ones too: whether the current member may have one is
		 *	allowed()'s to say
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$folder				The id of a folder
		 *
		 *	@return 	array										A list of files: id, folder, name, ext, size, mime, sha256, by (kind and id), visible, final (whether the owner marked it as the finished file) and created - and gone, the time the bytes were removed, for a file that was
		 */
		public static function files( array &$appData, string $folder ): array {

			return \Nino\Modules\Files\Store::files( $appData, $folder );
		}

		/**
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id
		 *
		 *	@return 	array|null								The entry with its id (and gone, for a file whose bytes were removed); null for an id nobody has
		 */
		public static function file( array &$appData, string $id ): ?array {

			return \Nino\Modules\Files\Store::file( $appData, $id );
		}

		/**
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id
		 *
		 *	@return 	string|null								The absolute path of the bytes; null where there is no such file, it was removed or its bytes are gone
		 */
		public static function path( array &$appData, string $id ): ?string {

			return \Nino\Modules\Files\Store::path( $appData, $id );
		}

		/**
		 *	The rule for the member who is signed in, which the browser component lists by and the features that build on
		 *	this one filter with: a member of the group the folder of the file belongs to, if the file is visible - and
		 *	the member who uploaded the file, whatever it is and wherever it is now. The owner's workbench session is no
		 *	member: nobody who is not signed in as a member is allowed anything here. The route answers the owner by the
		 *	permission of the panel on its own (see callbackDownload()) and leaves this rule as it is.
		 *
		 *	Where the rule says no and the file is visible, the callback '/files/granted' is asked, with the file, the member, whether the request is a download, whether a page lists the
		 *	file (listing) and granted (false): a module that has a reason to let a member read a file of a group the member is not in - the file of a project that was shared with the member's
		 *	client - sets granted to true. It gives READ access and nothing else: the upload, the renaming and the deleting of a file are no part of this rule, and a file that is not
		 *	visible is never asked about. A value other than true is ignored, and with no callback registered nobody is granted anything: the rule stands as it is.
		 *
		 *	Where the rule says yes - or a callback granted the file -, the callback '/files/allowed' is asked before the answer is given, with the file, the member, whether the request is a download and
		 *	allowed (true): a project that has a reason to withhold a file from a member - a condition of its own, before the member has what the group is given - sets
		 *	allowed to false. It never makes a no a yes: a value other than false is ignored, a no of one callback - allowed false, or the false a callback returns as a veto - stays whatever the next sets, and a no of the rule that no callback granted is not asked about
		 *
		 *	Before that, where the rule says yes or a callback granted the file, the folder of the file is asked about with folderAllowed() for the purpose 'read': a folder that a callback of '/files/folder-allowed'
		 *	withholds from the member withholds every file in it - the uploader's own, and a file that '/files/granted' gave - and the answer is the no of every other, so that a file of such a folder is no file the
		 *	member can tell from one that is not there (the route answers both the same 404). The order is: the rule, '/files/granted', '/files/folder-allowed', '/files/allowed'; a no ends it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$file					An entry, as file() answers it
		 *	@param		bool			$download			Whether the file is asked for to be saved (?download=1) and not shown
		 *	@param		bool			$listing			Whether a page lists the file and does not hand it out: the callback is told (listing), so that a project that withholds the bytes of a file still has the row of it to show
		 *
		 *	@return 	bool
		 */
		public static function allowed( array &$appData, array $file, bool $download = false, bool $listing = false ): bool {

			return self::_allowed( $appData, $file, $download, $listing, true );
		}

		/**
		 *	allowed(), with the question about the folder left out where the caller has asked it for the same member already (the browser does, for the folder it lists)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$file					An entry, as file() answers it
		 *	@param		bool			$download			See allowed()
		 *	@param		bool			$listing			See allowed()
		 *	@param		bool			$folderAsked	Whether the folder of the file is asked about - true for every caller but one that did it
		 *
		 *	@return 	bool
		 */
		private static function _allowed( array &$appData, array $file, bool $download, bool $listing, bool $folderAsked ): bool {

			$member = \Nino\Modules\Members::current( $appData );

			if( $member === null )
				return false;

			if( ( $file['by']['kind'] ?? null ) === 'member' && ( $file['by']['id'] ?? null ) === $member['id'] )
				$allowed = true;
			else if( ( $file['visible'] ?? false ) !== true || $member['group'] === '' )
				$allowed = false;
			else {
				$folder = \Nino\Modules\Files\Store::folder( $appData, (string) ( $file['folder'] ?? '' ) );
				$allowed = $folder !== null && $folder['group'] === $member['group'];
			}

			// A visible file the rule keeps from the member may be granted by a module: read access, asked only where the rule says no
			if( $allowed === false && ( $file['visible'] ?? false ) === true )
				$allowed = self::_granted( $appData, $file, $member, $download, $listing );

			if( $allowed === false )
				return false;

			// The folder of the file is a folder the member may know of, or the file is no file for them
			if( $folderAsked === true && \Nino\Callbacks::registered( $appData, self::FOLDER_HOOK ) !== [] && self::folderAllowed( $appData, \Nino\Modules\Files\Store::folder( $appData, (string) ( $file['folder'] ?? '' ) ) ?? [], $member, 'read' ) === false )
				return false;

			// Each callback is asked in turn with allowed true, and a no stays a no: what a later callback sets does not take it back
			$asked = [ 'file' => $file, 'member' => $member, 'download' => $download, 'listing' => $listing, 'allowed' => true ];
			$denied = false;

			foreach( \Nino\Callbacks::registered( $appData, '/files/allowed' ) as $callback ) {

				$asked['allowed'] = true;
				$replaced = call_user_func_array( $callback, [ &$appData, &$asked ] );
				$asked = is_array( $replaced ) === true ? $replaced : $asked;
				$denied = $denied === true || $replaced === false || ( $asked['allowed'] ?? true ) === false;
			}

			return $denied === false;
		}

		/**
		 *	Whether a member may know of a folder: the callback '/files/folder-allowed' is asked, once for each listener and in turn, and one no is the answer. It is the ONE question that every place
		 *	of this feature asks where a member learns of a folder or writes into it - the file browser (for each folder it would list: purpose 'browse'), allowed() for the folder of the file (purpose
		 *	'read', which is the download, a listing and every feature that filters by allowed()), the upload form and the route of a member's upload (purpose 'upload': a folder that is no folder for the
		 *	member is the folder that the group has no upload folder in, and the route answers it as the folder nobody has) and the mails to the members about a folder (purpose 'notify', once for each
		 *	recipient: nobody who may not know of the folder is mailed, and when nobody is left no mail goes out). A folder that is no folder for the member is answered as one that is not there: no name of it,
		 *	no count, no file, no mail. The owner at the workbench is no member and is not asked: the panel sees everything. The rule of the group - whose folder it is - is the caller's, as it is everywhere
		 *	in this feature: this asks nothing but the listeners, and with none registered every folder is allowed.
		 *
		 *	WHAT A LISTENER IS TOLD: an array of group (the slug of the folder), folder (as folders() has it: id, group, name, upload, created), member (the account as Members has it - id, email, name, group, active,
		 *	created, login - or null for somebody who is signed in as no member), purpose (one of PURPOSES) and allowed (true). It says no by setting allowed to false in the array it was given, or by returning
		 *	the array with allowed false; it answers yes by leaving allowed true. Every listener has an array of its own and one no ends the question: what one answers is nothing to the others, and the
		 *	order of the callbacks is the order of their priority and their registration.
		 *
		 *	FAIL CLOSED: the answer is no where a listener throws (a warning names its class), where it returns anything that is no array and is not null (null leaves the array it was given as its answer), and where
		 *	the array it answers has no allowed that is true. The warning never names a member. Where a listener is registered, a purpose that is none of PURPOSES and a folder that is no folder (no id of 12 hex characters, no group) are a no
		 *	without asking anybody; where none is, nobody is asked and nothing of the arguments is looked at. A listener reads what it needs; it does not write what is Files', and it does not set the member: what it sets in its array is read for allowed and for nothing else.
		 *
		 *	A LISTENER DOES NOT ASK THE QUESTION IT IS ASKED: while the listeners are heard, a call of this method - and with it of allowed(), the browser and everything else that asks it - is answered no, with a warning,
		 *	so that a question that asks itself ends and is no recursion. A listener reads with folders(), files(), file() and path(), which ask nobody.
		 *
		 *	WHEN THE QUESTION IS ASKED: at the moment of looking - a page that was drawn, a mail that was sent and a file that was handed out are what they were; a folder that is withheld afterwards is withheld from the next. The one write is the
		 *	last chunk of a member's upload: the question 'upload' is asked for each chunk before anything is taken and once more inside the write of the index that puts the file in, under its lock (the listener is heard with the index locked and
		 *	writes nothing of it, see '/files/held'), together with the rule of the group and the mark of the upload folder, so that the file of a member never lands in a folder that has been moved to another group or has lost its mark.
		 *
		 *	THREE LIMITS: the quota of an upload counts the bytes of the folders the member may not know of - the group's room is the group's, and the largest upload a member is told of is what is left of it -, and an id of a file in a withheld folder
		 *	costs the time of the listeners where an id nobody has costs none: the answers are the same, the time they take is not. The third is the lock: the question inside the write is heard with the lock of the index taken, and every
		 *	other write of the index - an upload, a change at the workbench, a member's account that is removed - waits for the listener. A second process that asked for the lock while a listener waited for a signal file got none until the signal
		 *	came (tests/files-hooks-smoke.php), and where the listener slept 0.5 s the upload took 0.52 s and a rename of a folder that was started meanwhile took 0.24 s of its own call: the wait is the rest of the time of the listener, for each last chunk. The question stays in the write because
		 *	its answer is the listener's, not the index's: a folder can be withheld between a question asked before the lock and the write, which no comparison of the folder with the index could tell, so what is asked in the lock is what is true when the
		 *	file goes in. A listener of '/files/folder-allowed' therefore answers from what it holds or from one quick read - no network, no waiting for another process - or it holds every writer of the index back with it.
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$folder				A folder, as folders() or folder() has it - its id and its group
		 *	@param		array|null	$member				The account that asks, as Members::current() has it; null for nobody
		 *	@param		string		$purpose			browse, read, upload or notify
		 *
		 *	@return 	bool
		 */
		public static function folderAllowed( array &$appData, array $folder, ?array $member, string $purpose ): bool {

			$listeners = \Nino\Callbacks::registered( $appData, self::FOLDER_HOOK );

			if( $listeners === [] )
				return true;

			$id = $folder['id'] ?? null;
			$group = $folder['group'] ?? null;

			if( in_array( $purpose, self::PURPOSES, true ) === false || is_string( $id ) === false || preg_match( \Nino\Modules\Files\Store::ID, $id ) !== 1 || is_string( $group ) === false || $group === '' )
				return false;

			if( ( $appData[self::FOLDER_ASKING] ?? false ) === true ) {
				trigger_error( 'Files: a listener of \''. self::FOLDER_HOOK. '\' asked the question it is being asked: the folder is withheld', E_USER_WARNING );

				return false;
			}

			$appData[self::FOLDER_ASKING] = true;

			try {
				foreach( $listeners as $callback ) {

					$answer = self::_listen( $appData, $callback, [ 'group' => $group, 'folder' => $folder, 'member' => $member, 'purpose' => $purpose, 'allowed' => true ], self::FOLDER_HOOK );

					if( $answer === null )
						return false;

					if( ( $answer['allowed'] ?? null ) !== true ) {

						if( ( $answer['allowed'] ?? null ) !== false )
							trigger_error( 'Files: a listener of \''. self::FOLDER_HOOK. '\' ('. (string) \Nino\Callbacks::owner( $callback ). ') answered with an allowed that is neither true nor false: the folder is withheld', E_USER_WARNING );

						return false;
					}
				}
			}
			finally {
				unset( $appData[self::FOLDER_ASKING] );
			}

			return true;
		}

		/**
		 *	What the last question about a change answered in this request, for the one who is told that a change is held (the answer 'held' of deleteFile() and its like)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array|null								op (the operation that was held) and why (the sentence of the listener, cleaned and cut to HELD_LENGTH characters - '' where it gave none or a broken one); null where nothing was held since the last call of an operation
		 */
		public static function veto( array &$appData ): ?array {

			$veto = $appData[self::VETO] ?? null;

			return is_array( $veto ) === true && is_string( $veto['op'] ?? null ) === true && is_string( $veto['why'] ?? null ) === true ? [ 'op' => $veto['op'], 'why' => $veto['why'] ] : null;
		}

		/**
		 *	The callable that asks the question about a change for the data layer, which asks it inside its write - or null where nobody listens, which is the data layer asking nobody
		 *	and doing exactly what it does without the question
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	callable|null							The question for the data layer, which gives it the operation, the file or null, the folder or null, the target and the name, and answers the sentence of a hold or null - see _hold()
		 */
		private static function _holder( array &$appData ): ?callable {

			unset( $appData[self::VETO] );

			if( \Nino\Callbacks::registered( $appData, self::HELD_HOOK ) === [] )
				return null;

			return static function( string $op, ?array $file, ?array $folder, string $to, string $name ) use ( &$appData ): ?string {
				return self::_hold( $appData, $op, $file, $folder, $to, $name );
			};
		}

		/**
		 *	Whether a change is held: the callback '/files/held' is asked, for each listener and in turn, and the first that holds it ends the question. It is asked INSIDE the write of the index that makes the
		 *	change - the lock of the index is held from the question to the change, so that nothing is moved, removed or put in between: what is asked about is what is done. Because of that a listener
		 *	runs under the lock of the index: it reads what it needs (a listener may call the reading methods of this feature, and its own storage), it writes nothing of Files - a write of the index meanwhile is a write that
		 *	did not work, 'write', and no deadlock - and it takes no long while: every other writer of the index waits for it.
		 *
		 *	WHAT IS ASKED ABOUT, by operation: delete (a file leaves the index and the server: deleteFile(), and each file of a folder that is deleted), remove (the bytes of a file leave the server, its row stays:
		 *	removeFile() - not asked for a file whose bytes are gone already), move (a file goes to another folder: change() with a folder, moveFile(), and each file of a folder that is moved), rename (a file gets another
		 *	name: change() with a name, renameFile() - not asked where the name stays), write (a file gets other bytes: writeFile()), folder-delete (deleteFolder(), asked before its files), folder-rename (renameFolder()
		 *	- not asked where the name stays) and folder-move (moveFolder(), asked before its files). Not asked: that a file is shown to the members or hidden, the mark final, a copy (a new file), an upload (a new file), the
		 *	new empty text file, what a deleted account or a wiped group takes with it (wipeGroups() is no question: the data of a group that is wiped goes - see the class) and a restore of a backup (callbackRestore() puts the index of a
		 *	day in place of the live one as a whole: nobody is asked about its files, and an entry whose bytes are not on the server is marked as removed).
		 *
		 *	WHAT A LISTENER IS TOLD: an array of op (one of OPERATIONS), file (the entry with its id, as file() has it - null for an operation of a folder), folder (the folder as folders() has it: for a file the folder it is in,
		 *	for a move the folder it leaves), to (the id of the folder a file goes to, the slug of the group a folder goes to, '' for the others), name (the name it is given, cleaned: for rename and folder-rename, '' for the others),
		 *	held (false) and why (''). It says that the change is held by setting held to true - with why, a sentence for the owner of one line - in the array it was given or in the one it returns (null returns the array it was
		 *	given). Every listener has an array of its own and the first that holds ends the question.
		 *
		 *	FAIL CLOSED: the change is held where a listener throws (a warning names its class), where it returns anything that is no array and is not null, and where the array it answers has a held that is neither true nor
		 *	false. A why that is no text, or only blanks, is no sentence; a sentence is cleaned of control and format characters, blanks run together and the rest is cut to HELD_LENGTH characters - and what is said of it is
		 *	said by the panel in its own place and never as markup. The warning of a broken listener never names a file or an account.
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$op						One of OPERATIONS
		 *	@param		array|null	$file					The file as it is in the index, with its id; null for an operation of a folder
		 *	@param		array|null	$folder				The folder as it is in the index, with its id
		 *	@param		string		$to						See above
		 *	@param		string		$name					See above
		 *
		 *	@return 	string|null								null where nothing holds it; the sentence otherwise - '' where there is none: the change is held all the same
		 */
		private static function _hold( array &$appData, string $op, ?array $file, ?array $folder, string $to, string $name ): ?string {

			$appData[self::ASKING] = true;

			try {
				foreach( \Nino\Callbacks::registered( $appData, self::HELD_HOOK ) as $callback ) {

					$answer = self::_listen( $appData, $callback, [ 'op' => $op, 'file' => $file, 'folder' => $folder, 'to' => $to, 'name' => $name, 'held' => false, 'why' => '' ], self::HELD_HOOK );

					// null is a listener that broke (a warning said so): the change is held, with no sentence
					$held = $answer['held'] ?? null;
					$said = $answer['why'] ?? null;

					if( $held === false )
						continue;

					if( $answer !== null && $held !== true )
						trigger_error( 'Files: a listener of \''. self::HELD_HOOK. '\' ('. (string) \Nino\Callbacks::owner( $callback ). ') answered with a held that is neither true nor false: the change is held', E_USER_WARNING );

					$why = $held === true ? self::_sentence( $said ) : '';
					$appData[self::VETO] = [ 'op' => $op, 'why' => $why ];

					return $why;
				}
			}
			finally {
				unset( $appData[self::ASKING] );
			}

			return null;
		}

		/**
		 *	One listener asked: the array it was given and the one it answers
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		mixed			$callback			The listener
		 *	@param		array 		$asked				What it is told
		 *	@param		string		$hook					Its name, for the warning
		 *
		 *	@return 	array|null								What it answers - the array it returned, or the one it was given where it returned null; null where it threw or returned something that is no array (a warning says so)
		 */
		private static function _listen( array &$appData, mixed $callback, array $asked, string $hook ): ?array {

			try {
				$returned = call_user_func_array( $callback, [ &$appData, &$asked ] );
			}
			catch( \Throwable $e ) {

				if( $e instanceof \Nino\Failure )
					throw $e;

				trigger_error( 'Files: a listener of \''. $hook. '\' ('. (string) \Nino\Callbacks::owner( $callback ). ') threw a '. $e::class. ': it is taken as a no', E_USER_WARNING );

				return null;
			}

			$answer = $returned ?? $asked;

			if( is_array( $answer ) === false ) {
				trigger_error( 'Files: a listener of \''. $hook. '\' ('. (string) \Nino\Callbacks::owner( $callback ). ') answered with something that is no array: it is taken as a no', E_USER_WARNING );

				return null;
			}

			return $answer;
		}

		/**
		 *	The sentence of a listener as it is passed on: text only, no control or format character, blanks run together, at most HELD_LENGTH characters
		 *
		 *	@param		mixed			$why
		 *
		 *	@return 	string										'' for anything that is no text, or text of blanks
		 */
		private static function _sentence( mixed $why ): string {

			if( is_string( $why ) === false )
				return '';

			$text = (string) preg_replace( '/[\x00-\x1f\x7f]+/', ' ', mb_scrub( $why, 'UTF-8' ) );
			$text = (string) preg_replace( '/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', '', $text );

			return mb_substr( trim( (string) preg_replace( '/\s+/u', ' ', $text ) ), 0, self::HELD_LENGTH, 'UTF-8' );
		}

		/**
		 *	Whether a module grants a member read access to a file that the rule of allowed() keeps from them: the callback '/files/granted' is asked in turn, each with granted false,
		 *	and one yes is enough. A value other than true, and a file with no callback registered, is no grant
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$file					An entry, as file() answers it
		 *	@param		array 		$member				The account that is signed in
		 *	@param		bool			$download			Whether the file is asked for to be saved
		 *	@param		bool			$listing			Whether a page lists the file and does not hand it out
		 *
		 *	@return 	bool
		 */
		private static function _granted( array &$appData, array $file, array $member, bool $download, bool $listing ): bool {

			$granted = false;

			foreach( \Nino\Callbacks::registered( $appData, '/files/granted' ) as $callback ) {

				$asked = [ 'file' => $file, 'member' => $member, 'download' => $download, 'listing' => $listing, 'granted' => false ];
				$replaced = call_user_func_array( $callback, [ &$appData, &$asked ] );
				$asked = is_array( $replaced ) === true ? $replaced : $asked;
				$granted = $granted === true || ( $asked['granted'] ?? false ) === true;
			}

			return $granted;
		}

		/**
		 *	Whether a module opens a file for the account at the workbench that is signed in, though that account has not the permission of the panel: the callback '/files/opened' is asked in turn, each with the file,
		 *	whether it is asked for to be saved (download) and opened (false), and one yes is enough. The route asks it, after the rule of allowed() and the permission of the panel have said no for a file that is in the index.
		 *	The listener decides for itself who is asking - the account at the workbench, with a permission of its own - and which files it shows that account; a file it opens is answered with the bytes and the headers of the owner.
		 *	A value other than true, no listener, and a listener that throws (a warning names its class) is no yes
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$file					An entry, as file() answers it
		 *	@param		bool			$download			Whether the file is asked for to be saved
		 *
		 *	@return 	bool
		 */
		private static function _opened( array &$appData, array $file, bool $download ): bool {

			foreach( \Nino\Callbacks::registered( $appData, self::OPENED_HOOK ) as $callback ) {

				$asked = [ 'file' => $file, 'download' => $download, 'opened' => false ];

				try {
					$replaced = call_user_func_array( $callback, [ &$appData, &$asked ] );
				}
				catch( \Throwable $e ) {

					if( $e instanceof \Nino\Failure )
						throw $e;

					trigger_error( 'Files: a listener of '. self::OPENED_HOOK. ' broke ('. get_debug_type( $e ). '), the file is not opened', E_USER_WARNING );
					continue;
				}

				$asked = is_array( $replaced ) === true ? $replaced : $asked;

				if( ( $asked['opened'] ?? false ) === true )
					return true;
			}

			return false;
		}

		/**
		 *	The address a file is downloaded at, from the directory the project is served from: a page links it and an
		 *	audio element plays it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id
		 *
		 *	@return 	string										'' for an id that is none
		 */
		public static function url( array &$appData, string $id ): string {

			return preg_match( \Nino\Modules\Files\Store::ID, $id ) === 1 ? \Nino\Filesystem::getDir( $appData ). '/.files/'. $id : '';
		}

		/**
		 *	The title and the version a file name says: Title.NN.ext, the version one to three digits between two dots and the
		 *	extension one to eight letters and digits, in any case. The title is what stands before the version, dots among it
		 *	('Kunde-Titel.final.03.wav' is the title 'Kunde-Titel.final'). A name that does not say it - no version, a version of
		 *	four digits, no extension after it - is a title of its own: the name without its extension. Pure; a name is read as
		 *	it stands and nothing is looked up
		 *
		 *	@param		string		$name					A name as the index keeps it
		 *
		 *	@return 	array											title, version (the digits as written, '' for none) and number (the version as an integer, null for none)
		 */
		public static function version( string $name ): array {

			if( preg_match( '/^(.+)\.([0-9]{1,3})\.[A-Za-z0-9]{1,8}$/D', $name, $found ) === 1 && trim( $found[1] ) !== '' )
				return [ 'title' => $found[1], 'version' => $found[2], 'number' => (int) $found[2] ];

			return [ 'title' => preg_match( '/^(.+)\.[A-Za-z0-9]{1,8}$/D', $name, $found ) === 1 ? $found[1] : $name, 'version' => '', 'number' => null ];
		}

		/**
		 *	Files of one folder as the titles they are versions of: two files belong together when the title version() reads
		 *	from their names is the same, in the case it stands in, and so is their extension (Song.03.wav and Song.03.mp3 are
		 *	two titles). The versions of a title stand from the highest
		 *	number down, the one of the same number that came later first and a file without a version after the numbered ones: it counts as the
		 *	oldest version of its title, so that the version a list shows is never older than a file it leaves out. The titles come in the order of the day of
		 *	that shown version - the first that is not removed from the server, else the first. A file whose name says no version is a title with one version
		 *	that has no number. The files of one call are the
		 *	caller's choice of one folder: nothing is looked up, so a title never spans two folders. Pure
		 *
		 *	@param		array 		$files				A list of files as files() has them
		 *
		 *	@return 	array											A list of titles: title, ext and versions - a list of the files as they were given, each with version and number added
		 */
		public static function grouped( array $files ): array {

			$titles = [];

			foreach( $files as $file ) {

				if( is_array( $file ) === false )
					continue;

				$read = self::version( (string) ( $file['name'] ?? '' ) );
				$ext = strtolower( (string) ( $file['ext'] ?? '' ) );
				$key = $ext. "\0". $read['title'];

				$titles[$key] ??= [ 'title' => $read['title'], 'ext' => $ext, 'versions' => [] ];
				$titles[$key]['versions'][] = $file + [ 'version' => $read['version'], 'number' => $read['number'] ];
			}

			foreach( $titles as $key => $title ) {

				// A stable sort: the files of the same number keep the order they were given in, the newer first among them
				usort( $title['versions'], static fn( array $a, array $b ): int => [ $b['number'] ?? -1, (string) ( $b['created'] ?? '' ) ] <=> [ $a['number'] ?? -1, (string) ( $a['created'] ?? '' ) ] );
				$titles[$key] = $title;
			}

			// The title whose shown version - the highest number on the server - is the newest first; of two of the same time the one that was listed first
			$order = array_keys( $titles );
			$newest = static function( string $key ) use ( $titles ): string {

				foreach( $titles[$key]['versions'] as $file )
					if( isset( $file['gone'] ) === false )
						return (string) ( $file['created'] ?? '' );

				return (string) ( $titles[$key]['versions'][0]['created'] ?? '' );
			};

			usort( $order, static fn( string $a, string $b ): int => strcmp( $newest( $b ), $newest( $a ) ) );

			return array_map( static fn( string $key ): array => $titles[$key], $order );
		}

		/**
		 *	The value of the header Content-Disposition for a file: shown (inline) or saved (attachment), with the name
		 *	twice - the plain one for a browser that knows no better, cut down to letters, digits and a few signs, and the
		 *	one of RFC 5987 with the whole UTF-8 name percent-encoded
		 *
		 *	@param		string		$name					The name a file is kept under
		 *	@param		bool			$inline
		 *
		 *	@return 	string
		 */
		public static function disposition( string $name, bool $inline ): string {

			$plain = trim( (string) preg_replace( '/[^A-Za-z0-9._ -]+/', '_', $name ) );

			return ( $inline === true ? 'inline' : 'attachment' ). '; filename="'. ( $plain === '' ? 'file' : $plain ). '"; filename*=UTF-8\'\''. rawurlencode( $name );
		}

		/**
		 *	GET /.files/<id>: answer a file. The segment after /.files/ is an id of 12 hex characters or the answer is
		 *	the 404; the file is named for the kernel to stream (it is the absolute path of the bytes this feature
		 *	resolved itself, never a path the request said) with the type of the index, shown for audio, video, images
		 *	and pdf and saved for the rest - and always saved with ?download=1 - under the cleaned name, kept out of
		 *	every cache but the browser's own, and with a Content-Security-Policy that lets the bytes run nothing (a pdf that is shown: sandbox; the rest: no script, and the own picture, sound or film of the address - which a media page loads from the origin of the site, hence allow-same-origin without allow-scripts). It is answered to a member by the rule of allowed() and to the workbench
		 *	session of the owner by the permission of the panel (\Nino\Auth::checkPermission(), which a parent of it
		 *	such as '/_admin/*' or '/*' holds as well): any file that has bytes, a hidden one and one of any group
		 *	included - and to the account at the workbench that a listener of '/files/opened' opens the file for, with the same bytes, type and headers as the owner has. A file that was removed from the server is answered 410 with a plain sentence to whoever may have it
		 *	(allowed(), or the permission) - nobody else is told that it ever was. All the rest is the same 404 with a plain
		 *	body - a visitor, a member of another group, an account at the workbench without the permission, an id nobody has
		 *	and a file whose bytes are gone
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function callbackDownload( array &$appData, array &$request ): void {

			$uri = (string) ( $request['/nino/http/request']['uri'] ?? '' );
			$id = str_starts_with( $uri, '/.files/' ) === true ? substr( $uri, 8 ) : '';
			$file = $id !== '' ? \Nino\Modules\Files\Store::file( $appData, $id ) : null;
			$query = $request['/nino/http/request']['query'] ?? [];
			$saved = is_array( $query ) === true && ( $query['download'] ?? null ) === '1';
			$may = $file !== null && ( self::allowed( $appData, $file, $saved ) === true || self::_may( $appData ) === true || self::_opened( $appData, $file, $saved ) === true );
			$path = $may === true ? \Nino\Modules\Files\Store::path( $appData, $id ) : null;

			if( $may === true && isset( $file['gone'] ) === true ) {

				$request['/nino/http/response']['statusCode']								= 410;
				$request['/nino/http/response']['body']										= trim( (string) \Nino\Html::resolveTextfill( $appData, '/feature/files/download/removed' ) );
				$request['/nino/http/response']['header']['Content-Type']		= 'text/plain; charset=utf-8';
				$request['/nino/http/response']['header']['Cache-Control']	= 'no-store';

				return;
			}

			if( $file === null || $path === null ) {

				$request['/nino/http/response']['statusCode']								= 404;
				$request['/nino/http/response']['body']										= 'Not Found';
				$request['/nino/http/response']['header']['Content-Type']		= 'text/plain; charset=utf-8';
				$request['/nino/http/response']['header']['Cache-Control']	= 'no-store';

				return;
			}

			$request['/nino/http/response']['file']															= $path;
			$request['/nino/http/response']['header']['Content-Type']						= $file['mime'] !== '' ? $file['mime'] : 'application/octet-stream';
			$request['/nino/http/response']['header']['Content-Disposition']		= self::disposition( $file['name'], $saved === false && \Nino\Modules\Files\Store::inline( $file['mime'] ) === true );
			$request['/nino/http/response']['header']['Cache-Control']					= 'private, no-store';
			$request['/nino/http/response']['header']['X-Content-Type-Options']	= 'nosniff';

			// What a browser may do with the bytes: a pdf that is shown is shown in a sandbox, so that nothing in it - a script of its own among it - runs as this site; anything else is let run nothing at all
			$request['/nino/http/response']['header']['Content-Security-Policy']	= $file['mime'] === 'application/pdf' && $saved === false ? 'sandbox' : "default-src 'none'; img-src 'self'; media-src 'self'; style-src 'unsafe-inline'; sandbox allow-same-origin";
		}

		/**
		 *	POST /.files/upload: one chunk of a member's upload, with the csrf token of the form (a post the csrf guard
		 *	refused is left as the kernel answers it, a 403). The visitor is counted first (the setting attempts, per
		 *	hour), whoever they are; then the member has to be signed in and the folder the one their group uploads
		 *	into - a visitor, a member of another group, a folder that is not the upload folder and a folder that a listener of
		 *	'/files/folder-allowed' withholds from the member (folderAllowed(), purpose 'upload', asked for every chunk) are the same
		 *	files_folder, a 404. The rest is Files\Upload's. The answer is json: the upload id of a chunk that is taken,
		 *	or the id, the name and the size of the file of the last chunk - and, with that, the callback '/files/upload'
		 *	and, after the answer, the mail to the owner.
		 *
		 *	A form post with no script is the same request with one chunk that is the whole file and no name or size of
		 *	its own: the file carries them. It is answered with a redirect (303) to the page it was posted from, with
		 *	?files=sent, or the code of the refusal. A form post above post_max_size has no body when it arrives (php drops all of it, the token with it) and the
		 *	guard refuses it as such (the code 'post_too_large' of \Nino\Auth::blockedRefusal()): that one is answered with the redirect to the page of
		 *	its Referer - where that is a page of this site, else the front page - with ?files=files_post, the sentence of a file that is too large for a form without script
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function callbackUpload( array &$appData, array &$request ): void {

			if( \Nino\Form::blocked( $request ) === true ) {

				// A post above post_max_size reaches here with no body at all: php dropped the fields and the file, the folder and the 'return' with them, and the guard
				// refused it for the token it lacks. The form without script that posted it is sent back to the page it came from with the sentence of the file that is too large;
				// a post with a body, and any other refusal of the guard, is left as the guard answers it (measured with php -S -d post_max_size=3M: a 3.5 MB file ended on a bare "false")
				if( $_POST === [] && ( \Nino\Auth::blockedRefusal( $request )['code'] ?? '' ) === 'post_too_large' )
					\Nino\Http::redirect( $appData, $request, self::_returnPath( self::_referer( $appData, $request ) ). '?files=files_post', 303 );

				return;
			}

			$plain = array_key_exists( 'name', $_POST ) === false;
			$return = $plain === true ? self::_returnPath( self::_posted( 'return' ) ) : '';
			$attempts = (int) \Nino\Features::setting( $appData, self::FEATURE_KEY, 'attempts', self::DEFAULT_ATTEMPTS );

			// Counted before anything is looked at: a visitor who is no member is counted as well
			if( \Nino\Feature::count( $appData, self::COUNTER, 'visitor|'. \Nino\Http::clientBucket( \Nino\Http::getClientIp( $appData ) ), $attempts, self::WINDOW ) === false ) {
				self::_refuse( $appData, $request, $return, [ 429, 'too many requests', 'files_limit', [], '' ] );
				return;
			}

			$member = \Nino\Modules\Members::current( $appData );
			$folder = \Nino\Modules\Files\Store::folder( $appData, self::_posted( 'folder' ) );

			// A folder that a listener of '/files/folder-allowed' withholds from the member is the folder nobody has: the answer is the same
			if( $member === null || $folder === null || $member['group'] === '' || $folder['group'] !== $member['group'] || $folder['upload'] !== true || self::folderAllowed( $appData, $folder, $member, 'upload' ) === false ) {
				self::_refuse( $appData, $request, $return, [ 404, 'there is no such folder', 'files_folder', [], 'folder' ] );
				return;
			}

			$file = $_FILES['chunk'] ?? null;
			$post = [ 'name' => self::_posted( 'name' ), 'size' => self::_posted( 'size' ), 'upload' => self::_posted( 'upload' ), 'index' => self::_posted( 'index' ), 'count' => self::_posted( 'count' ) ];

			if( $plain === true ) {

				$post = [ 'name' => is_array( $file ) === true && is_string( $file['name'] ?? null ) === true ? $file['name'] : '',
					'size' => is_array( $file ) === true && is_int( $file['size'] ?? null ) === true ? $file['size'] : 0, 'upload' => '', 'index' => 0, 'count' => 1 ];

				// One post is one chunk: a file longer than a chunk is for the script to cut - and a file php refused for its size
				// (upload_max_filesize, or the field of the form) comes with no bytes and no size, which is no chunk that did not arrive
				$refused = is_array( $file ) === true && in_array( $file['error'] ?? null, [ UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ], true ) === true;

				if( $refused === true || $post['size'] > \Nino\Modules\Files\Store::chunkBytes( $appData ) ) {
					self::_refuse( $appData, $request, $return, [ 400, 'the file is larger than one post takes', 'files_post', [], 'size' ] );
					return;
				}
			}

			// What was asked above is asked a second time inside the write that puts the file in: the folder may have been moved to another group, or lost its mark, since
			$admit = static function( array $folder ) use ( &$appData, $member ): bool {

				// The listeners of '/files/folder-allowed' are heard under the lock of the index here: what they write of the index is refused as it is while a question of '/files/held' is heard, and a slow one holds every other write of the index (see folderAllowed())
				$appData[self::ASKING] = true;

				try {
					return $folder['group'] === $member['group'] && $folder['upload'] === true && self::folderAllowed( $appData, $folder, $member, 'upload' ) === true;
				}
				finally {
					unset( $appData[self::ASKING] );
				}
			};

			$result = \Nino\Modules\Files\Upload::receive( $appData, $folder, $post, $file, [ 'kind' => 'member', 'id' => $member['id'] ], true, $admit );

			if( isset( $result['fail'] ) === true ) {
				self::_refuse( $appData, $request, $return, $result['fail'] );
				return;
			}

			if( isset( $result['file'] ) === true ) {

				$entry = $result['file'];

				\Nino\Callbacks::doCallbacks( $appData, '/files/upload', $entry );

				// The mail to the owner waits in the outbox of the kernel, which delivers it after the answer: the member who uploaded has no business waiting for a transport,
				// and the upload is in whatever becomes of the mail
				if( \Nino\Features::setting( $appData, self::FEATURE_KEY, 'notifyOwner', false ) === true )
					self::notifyOwner( $appData, $entry, $folder, $member );

				if( $plain === true ) {
					\Nino\Http::redirect( $appData, $request, $return. '?files=sent', 303 );
					return;
				}

				\Nino\Http::ok( $request, [ 'id' => $entry['id'], 'name' => $entry['name'], 'size' => $entry['size'] ] );
				return;
			}

			\Nino\Http::ok( $request, [ 'upload' => $result['part']['upload'], 'index' => $result['part']['index'] ] );
		}

		/**
		 *	The account Members deleted: what it uploaded stays in its folder - the files are the folder's - and the sender of each is
		 *	nobody any more: the entry says it was a member's and no longer which. The write is one mutation of the index; nothing is
		 *	told to anybody, since no file changed hands. Where a listener of '/files/held' deletes the account while its question is heard, the index is locked and the write is
		 *	refused - a warning says so, and the files keep the id of the account as their sender: an id no account has, which allows nobody anything, until forgetSender()
		 *	is called for it once the question is over, which is for the code that deleted the account to do
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$account			(reference) What '/members/removed' hands over: id, email and group of the account
		 *
		 *	@return 	void
		 */
		public static function callbackRemoved( array &$appData, array &$account ): void {

			$id = is_string( $account['id'] ?? null ) === true ? $account['id'] : '';

			if( $id === '' )
				return;

			// A write that did not work leaves the id of a deleted account in the index: said, without the address of the account
			if( \Nino\Modules\Files\Store::forgetSender( $appData, $id ) === false )
				trigger_error( 'Files: the uploads of a deleted account could not be made nameless, the index was not written', E_USER_WARNING );
		}

		/**
		 *	Make the uploads of an account nameless: the sender of each is a member without an id afterwards. It is what '/members/removed' does for a deleted account, and the call that finishes it
		 *	where the write was refused because a question of '/files/held' was being heard. It asks no permission and takes nothing from the files
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$account			The id of the account that is gone
		 *
		 *	@return 	bool										False where the index could not be written, or where Members is not there, cannot be read or still has an account with this id (a warning says so) - nothing is changed then; true where it was or there was nothing to change
		 */
		public static function forgetSender( array &$appData, string $account ): bool {

			if( $account === '' )
				return true;

			// Only for an account that is gone: Members has to be there, its accounts have to be readable and none of them may have this id - a live account keeps its uploads
			$known = null;

			if( class_exists( '\\Nino\\Modules\\Members' ) === true ) {

				$state = \Nino\Filesystem::getFileContent( $appData, \Nino\Modules\Members::ACCOUNTS, null );
				$known = is_array( $state ) === true && is_array( $state['accounts'] ?? null ) === true ? \Nino\Modules\Members::account( $appData, $account ) !== null : null;
			}

			if( $known !== false ) {
				trigger_error( 'Files: the uploads of an account are made nameless only where Members is there, can be read and has no such account', E_USER_WARNING );

				return false;
			}

			return \Nino\Modules\Files\Store::forgetSender( $appData, $account );
		}

		/**
		 *	[files-browser] - for a member who is signed in, the folders of their group, each with the files that are
		 *	visible to them (allowed()): the name as a link to the file, its size, the day it was put there and - where the
		 *	attribute downloads is on - a link that saves it. A row carries the id and the MIME type of its file, for the
		 *	features and the scripts that build on it. Nothing for a visitor
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The resolved arguments (see \Nino\Components::dispatch())
		 *	@param		string		$content			What stands between its tags (nothing: it is a leaf)
		 *	@param		array			$context			Where the call stands
		 *
		 *	A folder that a listener of '/files/folder-allowed' withholds from the member (folderAllowed(), purpose 'browse') is left out whole - no name, no count, no row - and where
		 *	that leaves no folder the page says what it says for a group that has none. The files of a folder that is listed are asked about as allowed() asks, except that the folder is
		 *	not asked a second time for each of them
		 *
		 *	@return 	string
		 */
		public static function componentFilesBrowser( array &$appData, array $args, string $content, array $context ): string {

			$member = \Nino\Modules\Members::current( $appData );

			if( $member === null )
				return '';

			$words = self::_words( $appData );
			$folders = '';

			foreach( $member['group'] === '' ? [] : \Nino\Modules\Files\Store::folders( $appData, $member['group'] ) as $folder ) {

				if( self::folderAllowed( $appData, $folder, $member, 'browse' ) === false )
					continue;

				$rows = '';
				$count = 0;

				foreach( \Nino\Modules\Files\Store::files( $appData, $folder['id'] ) as $file ) {

					if( self::_allowed( $appData, $file, false, false, false ) === false || isset( $file['gone'] ) === true )
						continue;

					$count++;
					$url = \Nino\Components::escape( self::url( $appData, $file['id'] ) );

					$rows .= self::_draw( $appData, 'files-row', [
						'[[id]]'				=> $file['id'],
						'[[mime]]'			=> \Nino\Components::escape( $file['mime'] ),
						'[[name]]'			=> \Nino\Components::escape( $file['name'] ),
						'[[size]]'			=> \Nino\Components::escape( \Nino\Modules\Files\Store::size( $file['size'], $words ) ),
						'[[created]]'		=> \Nino\Components::escape( $file['created'] ),
						'[[date]]'			=> \Nino\Components::escape( substr( $file['created'], 0, 10 ) ),
						'[[url]]'				=> $url,
						'[[download]]'	=> ( $args['downloads'] ?? '1' ) === '1' ? self::_draw( $appData, 'files-download', [ '[[url]]' => $url ] ) : '',
					] );
				}

				$folders .= self::_draw( $appData, 'files-folder', [
					'[[id]]'		=> $folder['id'],
					'[[name]]'	=> \Nino\Components::escape( $folder['name'] ),
					'[[count]]'	=> (string) $count,
					'[[rows]]'	=> $rows !== '' ? $rows : self::_draw( $appData, 'files-empty', [] ),
				] );
			}

			return \Nino\Components::fill( $appData, 'files-browser', $args, $content, [ '[[folders]]' => $folders !== '' ? $folders : self::_draw( $appData, 'files-none', [] ) ] );
		}

		/**
		 *	[files-upload] - for a member whose group has an upload folder, the form that uploads into it: a file input,
		 *	the size of the chunks (data-files-chunk) and of the largest file (data-files-max) for the script, the
		 *	hidden folder, the csrf token and the page the form stands on, and a state line when the query says one. It
		 *	is a form that posts to /.files/upload and works without the script, for one file at a time. Nothing for a
		 *	visitor, and nothing for a group without an upload folder - or whose upload folder a listener of
		 *	'/files/folder-allowed' withholds from the member (folderAllowed(), purpose 'upload')
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The resolved arguments
		 *	@param		string		$content			What stands between its tags (nothing: it is a leaf)
		 *	@param		array			$context			Where the call stands
		 *
		 *	@return 	string
		 */
		public static function componentFilesUpload( array &$appData, array $args, string $content, array $context ): string {

			$member = \Nino\Modules\Members::current( $appData );

			if( $member === null || $member['group'] === '' )
				return '';

			$target = null;

			foreach( \Nino\Modules\Files\Store::folders( $appData, $member['group'] ) as $folder )
				if( $folder['upload'] === true && self::folderAllowed( $appData, $folder, $member, 'upload' ) === true ) {
					$target = $folder;
					break;
				}

			if( $target === null )
				return '';

			$words = self::_words( $appData );
			$state = self::_state( $appData );
			$request = \Nino\Http::getRequest( $appData );

			$id = 'files-upload-'. ( $appData[self::FORMS] = (int) ( $appData[self::FORMS] ?? 0 ) + 1 );

			return \Nino\Components::fill( $appData, 'files-upload', $args, $content, [
				'[[multiple]]'	=> ( $args['multiple'] ?? '1' ) === '1' ? '1' : '0',
				'[[id]]'				=> $id,
				// The field is invalid where the form says a refusal, and what describes it - the limits and, where there is one, the sentence of the state - is named by ids
				'[[invalid]]'		=> $state !== '' && $state !== 'sent' ? 'true' : 'false',
				'[[described]]'	=> $id. '-size '. $id. '-types'. ( $state === '' ? '' : ' '. $id. '-state' ),
				'[[action]]'		=> \Nino\Components::escape( rtrim( \Nino\Filesystem::getDir( $appData ), '/' ). '/.files/upload' ),
				'[[csrf]]'			=> \Nino\Components::escape( \Nino\Csrf::getToken( $appData ) ),
				'[[return]]'		=> \Nino\Components::escape( $request === false ? '' : (string) ( $request['/nino/http/request']['uri'] ?? '' ) ),
				'[[folder]]'		=> $target['id'],
				'[[chunk]]'			=> (string) \Nino\Modules\Files\Store::chunkBytes( $appData ),
				'[[max]]'				=> (string) \Nino\Modules\Files\Store::maxBytes( $appData ),
				'[[size]]'			=> \Nino\Components::escape( \Nino\Modules\Files\Store::size( \Nino\Modules\Files\Store::maxBytes( $appData ), $words ) ),
				'[[types]]'			=> \Nino\Components::escape( implode( ', ', \Nino\Modules\Files\Store::types( $appData ) ) ),
				'[[state]]'			=> $state === '' ? '' : self::_draw( $appData, 'files-state', [ '[[id]]' => $id, '[[text]]' => \Nino\Components::escape( $state === 'post' ? sprintf( (string) \Nino\Html::resolveTextfill( $appData, '/feature/files/state/post' ), \Nino\Modules\Files\Store::size( \Nino\Modules\Files\Store::chunkBytes( $appData ), $words ) ) : (string) \Nino\Html::resolveTextfill( $appData, '/feature/files/state/'. $state ) ) ] ),
			] );
		}

		/**
		 *	Tell the owner of a member's upload, where the setting notifyOwner is on: one mail to the contact address
		 *	of the website, with the name of the file, its folder and who put it there, kept in the outbox of the kernel
		 *	(\Nino\Mail::queue(), key 'files/upload-<id>'), which delivers it after the answer and tries again where the
		 *	transport does not answer. A site without an address, or without a contact address that is one, sends none and
		 *	says so in a warning that names neither; a mail the outbox refuses (invalid, size, full, conflict, ratelimited,
		 *	unwritable) is a warning too, naming the file by its id and the reason and never an address - the upload is in
		 *	whatever becomes of the mail
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$file					The entry, with its id
		 *	@param		array 		$folder				Its folder
		 *	@param		array 		$member				The account that uploaded it
		 *
		 *	@return 	bool										Whether the mail is in the outbox
		 */
		public static function notifyOwner( array &$appData, array $file, array $folder, array $member ): bool {

			if( \Nino\Features::setting( $appData, self::FEATURE_KEY, 'notifyOwner', false ) !== true )
				return false;

			$to = trim( (string) \Nino\Html::resolveTextfill( $appData, '/project/company/contact/email' ) );
			$link = \Nino\Html::absoluteUrl( $appData, '/_admin'. \Nino\AdminAddress::of( 'files', [ $folder['id'] ] ) );

			if( filter_var( $to, FILTER_VALIDATE_EMAIL ) === false || $link === '' ) {
				trigger_error( 'Files: no mail was sent to the owner, the site has no contact address or no address of its own', E_USER_WARNING );
				return false;
			}

			$mail = self::_render( $appData, 'mail-upload', 'upload', static function( array $words ) use ( $file, $folder, $member, $link ): array {

				return [
					'[[file]]'		=> \Nino\Components::escape( $file['name'] ),
					'[[size]]'		=> \Nino\Components::escape( \Nino\Modules\Files\Store::size( $file['size'], $words ) ),
					'[[folder]]'	=> \Nino\Components::escape( $folder['name'] ),
					'[[who]]'			=> \Nino\Components::escape( $member['name'] !== '' ? $member['name'] : $member['email'] ),
					'[[link]]'		=> \Nino\Components::escape( $link ),
				];
			} );

			// One mail for one file, however often the request comes: the key is the feature's name and the id of the file
			$id = \Nino\Mail::queue( $appData, [ 'to' => $to, 'subject' => $mail['subject'], 'body' => $mail['body'], 'replyTo' => '' ], \Nino\Mail::CLIENT, 'files/upload-'. $file['id'] );

			if( $id !== '' )
				return true;

			// The upload is in; the mail is a message and no part of the answer: said in the log - by the id of the file and the reason, never an address - and not an error
			trigger_error( 'Files: the mail to the owner about the file '. $file['id']. ' was not kept for delivery: '. \Nino\Mail::queueRefused( $appData ), E_USER_WARNING );

			return false;
		}

		/**
		 *	Whether a text is a page the mail about new files may link: a path of this site - a single slash first, no blank or control character, no colon before the next slash,
		 *	no backslash after the first slash and no endpoint of a module ('/.') - of at most PAGE_MAX characters. The query is part of it
		 *
		 *	@param		string		$page
		 *
		 *	@return 	bool
		 */
		public static function page( string $page ): bool {

			return strlen( $page ) <= self::PAGE_MAX && str_starts_with( $page, '/' ) === true && str_starts_with( $page, '//' ) === false && str_starts_with( $page, '/\\' ) === false
				&& str_starts_with( $page, '/.' ) === false && preg_match( '/[\s\x00-\x1f\x7f]/', $page ) !== 1 && preg_match( '#^/[^/]*:#', $page ) !== 1;
		}

		/**
		 *	Tell a group of files that are there for them, where the setting notifyMembers is on or the owner chose so for this action: one mail to each
		 *	active member of the folder's group who may know of the folder - folderAllowed() for each, purpose 'notify'; with nobody left no mail goes out and the answer is true - naming the files - all the files of one panel request in one mail - and
		 *	linking the page members land on after they sign in - or the page the caller names (see page()). The mails go out in one call of the kernel's mail
		 *	cap, which counts a call and not a mail. Mails that are not all delivered, or that the cap refuses, are a
		 *	warning that names the files by their ids and never an address
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$folder				The folder, with its id
		 *	@param		array 		$files				The entries that are visible now, each with its id
		 *	@param		bool|null	$notify				The owner's choice for this action: true mails the group whatever the setting says, false mails nobody, null (not asked) is the setting
		 *	@param		string|null	$page				The page the mail links, a path of this site as page() accepts it; null, or a text it does not accept, is the page members land on
		 *
		 *	@return 	bool										Whether every mail was delivered - true where there was none to send: the setting off or the choice false, no file, nobody in the group. The number delivered is in './nino/files/mailed'
		 */
		public static function notifyMembers( array &$appData, array $folder, array $files, ?bool $notify = null, ?string $page = null ): bool {

			// How many mails were delivered, for the panel's answer to say whether the members were told: none until some are
			$appData[self::MAILED] = 0;

			if( ( $notify ?? \Nino\Features::setting( $appData, self::FEATURE_KEY, 'notifyMembers', false ) ) !== true || $files === [] )
				return true;

			$recipients = array_values( array_filter( \Nino\Modules\Members::accounts( $appData ),
				static fn( array $account ): bool => $account['group'] === $folder['group'] && $account['active'] === true ) );

			// Who may not know of the folder is not mailed about it: '/files/folder-allowed', once for each recipient, purpose 'notify' - and with nobody left no mail goes out
			$recipients = array_values( array_filter( $recipients, static function( array $account ) use ( &$appData, $folder ): bool {
				return self::folderAllowed( $appData, $folder, $account, 'notify' ) === true;
			} ) );

			if( $recipients === [] )
				return true;

			$link = \Nino\Html::absoluteUrl( $appData, $page !== null && self::page( $page ) === true ? $page : (string) \Nino\Features::setting( $appData, 'members', 'start', '/' ) );

			if( $link === '' ) {
				trigger_error( 'Files: no mail was sent to the group, the site has no address of its own', E_USER_WARNING );
				return false;
			}

			$replyTo = trim( (string) \Nino\Html::resolveTextfill( $appData, '/project/company/contact/email' ) );
			$replyTo = filter_var( $replyTo, FILTER_VALIDATE_EMAIL ) === false ? '' : $replyTo;
			$mails = [];

			foreach( $recipients as $account ) {

				$mail = self::_render( $appData, 'mail-new', 'new', function( array $words ) use ( &$appData, $folder, $files, $link, $account ): array {

					$items = '';

					foreach( $files as $file )
						$items .= strtr( \Nino\Feature::template( $appData, self::TEMPLATES, 'mail-item' ), [
							'[[file]]' => \Nino\Components::escape( $file['name'] ),
							'[[size]]' => \Nino\Components::escape( \Nino\Modules\Files\Store::size( $file['size'], $words ) ),
						] );

					return [
						'[[name]]'		=> \Nino\Components::escape( $account['name'] !== '' ? $account['name'] : $account['email'] ),
						'[[folder]]'	=> \Nino\Components::escape( $folder['name'] ),
						'[[link]]'		=> \Nino\Components::escape( $link ),
						'[[files]]'		=> $items,
					];
				}, $account['id'] );

				$mails[] = [ 'to' => $account['email'], 'subject' => $mail['subject'], 'body' => $mail['body'], 'replyTo' => $replyTo ];
			}

			if( \Nino\Mail::sendAll( $appData, $mails ) === true ) {
				$appData[self::MAILED] = count( $mails );
				return true;
			}

			trigger_error( 'Files: the mails to the group about the files '. implode( ', ', array_column( $files, 'id' ) ). ( \Nino\Mail::rateLimited( $appData ) === true ? ' were refused by the cap of mails an hour' : ' were not all delivered' ), E_USER_WARNING );

			return false;
		}

		/**
		 *	What the panel draws: the groups, the folders - those of one group, or of every group - with their number of files and the bytes
		 *	they hold, the files of the folders that are asked for - each with the address it is downloaded at, url() - and the limits the
		 *	uploads run into. The files are those of the folder $folder where it names one, else those of every folder of $group, else
		 *	none. A group is listed when a member has it and when a folder has it: a folder of a group that has no member any more can
		 *	still be seen and deleted. Asks the permission of the panel
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$group				A slug that is one of the groups; any other is no group
		 *	@param		string		$folder				The id of a folder; any other text is none
		 *
		 *	@return 	array|string							groups, group, folders, files, types, notify and limits; or 'denied'
		 */
		public static function overview( array &$appData, string $group = '', string $folder = '' ): array|string {

			if( self::_may( $appData ) === false )
				return 'denied';

			$groups = self::_groups( $appData );
			$group = in_array( $group, $groups, true ) === true ? $group : '';
			$open = preg_match( \Nino\Modules\Files\Store::ID, $folder ) === 1 ? \Nino\Modules\Files\Store::folder( $appData, $folder ) : null;
			$index = \Nino\Modules\Files\Store::read( $appData );
			$counts = array_count_values( array_column( $index['files'], 'folder' ) );
			$sizes = [];
			$folders = [];
			$files = [];
			$labels = [];

			foreach( $index['files'] as $each )
				if( isset( $each['gone'] ) === false )
					$sizes[$each['folder']] = ( $sizes[$each['folder']] ?? 0 ) + $each['size'];

			foreach( $index['folders'] as $id => $each ) {

				if( $group !== '' && $each['group'] !== $group )
					continue;

				$folders[] = [ 'id' => (string) $id, 'key' => (string) $id ] + $each + [ 'count' => (int) ( $counts[$id] ?? 0 ), 'bytes' => (int) ( $sizes[$id] ?? 0 ) ];
			}

			usort( $folders, static fn( array $a, array $b ): int => [ $a['group'], mb_strtolower( $a['name'] ), $a['id'] ] <=> [ $b['group'], mb_strtolower( $b['name'] ), $b['id'] ] );

			foreach( $folders as $each ) {

				if( $open !== null ? $each['id'] !== $open['id'] : $group === '' )
					continue;

				foreach( \Nino\Modules\Files\Store::files( $appData, $each['id'] ) as $file ) {

					$who = $file['by']['id'];

					if( $file['by']['kind'] === 'member' && isset( $labels[$who] ) === false ) {
						$account = $who === '' ? null : \Nino\Modules\Members::account( $appData, $who );
						$labels[$who] = $account === null ? '' : ( $account['name'] !== '' ? $account['name'] : $account['email'] );
					}

					$files[] = array_merge( $file, [ 'key' => $file['id'], 'by' => $file['by'] + [ 'label' => $file['by']['kind'] === 'member' ? $labels[$who] : '' ], 'url' => self::url( $appData, $file['id'] ) ] );
				}
			}

			// The folder that is open is in the answer even where the group filter would leave it out
			$used = $open !== null ? \Nino\Modules\Files\Store::used( $appData, $open['group'] ) : ( $group === '' ? 0 : \Nino\Modules\Files\Store::used( $appData, $group ) );

			$held = $open !== null ? \Nino\Modules\Files\Store::held( $appData, $open['group'] ) : ( $group === '' ? 0 : \Nino\Modules\Files\Store::held( $appData, $group ) );

			return [
				'groups'	=> $groups,
				'members'	=> \Nino\Modules\Members::groups( $appData ),
				'group'		=> $group,
				'folders'	=> $folders,
				'files'		=> $files,
				'types'		=> \Nino\Modules\Files\Store::types( $appData ),
				'notify'	=> \Nino\Features::setting( $appData, self::FEATURE_KEY, 'notifyMembers', false ) === true,
				'limits'	=> [
					'chunk'		=> \Nino\Modules\Files\Store::chunkBytes( $appData ),
					'max'			=> \Nino\Modules\Files\Store::maxBytes( $appData ),
					'php'			=> \Nino\Images::limits()['php'],
					'quota'		=> \Nino\Modules\Files\Store::quotaBytes( $appData ),
					'used'		=> $used,
					'held'		=> $held,
				],
			];
		}

		/**
		 *	Add a folder to a group of the Members feature. A group the members do not have, a name that is empty and one
		 *	that is too long are refused with their codes. Asks the permission of the panel
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$group				One of the groups Members::groups() names
		 *	@param		string		$name
		 *
		 *	@return 	array|string							The folder with its id; or why not: 'denied', 'group', 'empty', 'long', 'write'
		 */
		public static function createFolder( array &$appData, string $group, string $name ): array|string {

			if( self::_may( $appData ) === false )
				return 'denied';

			if( in_array( $group, \Nino\Modules\Members::groups( $appData ), true ) === false )
				return 'group';

			return \Nino\Modules\Files\Store::addFolder( $appData, $group, $name );
		}

		/**
		 *	Rename a folder. Asks the permission of the panel, and - where the name is another one - the callback '/files/held' (operation folder-rename, name the cleaned new name) inside the write
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id						The id of the folder
		 *	@param		string		$name
		 *
		 *	@return 	array|string							The folder as it stands afterwards; or why not: 'denied', 'unknown', 'empty', 'long', 'held' (see veto()), 'write'
		 */
		public static function renameFolder( array &$appData, string $id, string $name ): array|string {

			if( self::_may( $appData ) === false )
				return 'denied';

			return \Nino\Modules\Files\Store::renameFolder( $appData, self::_id( $id ), $name, self::_holder( $appData ) );
		}

		/**
		 *	Move a folder to another group, with its files: the members of that group see it and those of the old group do not - the mark of the upload folder is taken off and a file a member put there is the owner's
		 *	afterwards (see Store::moveFolder()). Where the group is the folder's own group nothing happens and the folder is answered as it is. The group has to have room for the files that are on the server, or
		 *	the answer is 'quota'; it need not have a member (a folder of a group that has none is the owner's to see, as createFolder() leaves it). The callback '/files/held' is asked inside the write, right before the
		 *	folder moves: operation folder-move for the folder (to: the group), then operation move for each of its files (to: the id of the folder). Asks the permission of the panel
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id						The id of the folder
		 *	@param		string		$group				A slug
		 *
		 *	@return 	array|string							The folder as it stands afterwards; or why not: 'denied', 'unknown', 'group' (no slug), 'quota', 'held' (see veto()), 'write'
		 */
		public static function moveFolder( array &$appData, string $id, string $group ): array|string {

			if( self::_may( $appData ) === false )
				return 'denied';

			return \Nino\Modules\Files\Store::moveFolder( $appData, self::_id( $id ), $group, self::_holder( $appData ) );
		}

		/**
		 *	Mark a folder as the one the members of its group upload into - the folder that had the mark loses it - or,
		 *	with $on false, take the mark off, and the group has none. Asks the permission of the panel
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id						The id of the folder
		 *	@param		bool			$on
		 *
		 *	@return 	array|string							The folder as it is now; or why not: 'denied', 'unknown', 'write'
		 */
		public static function markFolder( array &$appData, string $id, bool $on = true ): array|string {

			if( self::_may( $appData ) === false )
				return 'denied';

			return \Nino\Modules\Files\Store::markUpload( $appData, preg_match( \Nino\Modules\Files\Store::ID, $id ) === 1 ? $id : '', $on );
		}

		/**
		 *	Delete a folder and its files, the bytes with them; the callback '/files/delete' is told of each file. With $onlyEmpty the folder goes only where nothing of the index is in it - the check and the
		 *	deletion are ONE write under one lock, so that a file that is moved into the folder that moment is never lost with it: either it was there and the folder stays ('notempty'), or the folder was gone
		 *	before it came ('folder' for the one who moves). The callback '/files/held' is asked inside that write, right before the entries leave the index: operation folder-delete for the folder, then operation
		 *	delete for each file in it - the first that holds ends it, and nothing is deleted. Asks the permission of the panel
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id						The id of the folder
		 *	@param		bool			$onlyEmpty		Whether the folder is deleted only where it holds no file - a file whose bytes were removed from the server is one
		 *
		 *	@return 	array|string							deleted, the number of files that went with it (0 with $onlyEmpty); or why not: 'denied', 'unknown', 'notempty', 'held' (see veto()), 'write'
		 */
		public static function deleteFolder( array &$appData, string $id, bool $onlyEmpty = false ): array|string {

			if( self::_may( $appData ) === false )
				return 'denied';

			$gone = \Nino\Modules\Files\Store::deleteFolder( $appData, self::_id( $id ), $onlyEmpty, self::_holder( $appData ) );

			if( is_string( $gone ) === true )
				return $gone;

			foreach( $gone['files'] as $file )
				\Nino\Callbacks::doCallbacks( $appData, '/files/delete', $file );

			return [ 'deleted' => count( $gone['files'] ) ];
		}

		/**
		 *	One chunk of the owner's upload, with the fields of the route of the members' - name, size, upload, index and count - and the
		 *	bytes as the file part of php ($_FILES['chunk']). The owner uploads into any folder. The last chunk puts the file in: the callback
		 *	'/files/add' is told of it and, where it is visible and the setting notifyMembers is on - or $notify says true; false mails nobody -
		 *	the group is mailed, the page the mail links being $page where it is a path page() accepts. Asks the permission of the panel
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$folder				The id of the folder
		 *	@param		array 		$post					The fields: name, size, upload, index and count
		 *	@param		mixed			$file					The file part of the request - whatever is there
		 *	@param		bool			$visible			Whether the file is shown to the members once it is in
		 *	@param		bool|null	$notify				See notifyMembers()
		 *	@param		string|null	$page					See notifyMembers()
		 *
		 *	@return 	array|string							fail (status, error, code, params and field, as Upload::receive() has them), or part (upload, index and count) for a chunk that is taken, or file (the entry) and mailed (the number of mails delivered) for the last; 'denied'
		 */
		public static function upload( array &$appData, string $folder, array $post, mixed $file, bool $visible = true, ?bool $notify = null, ?string $page = null ): array|string {

			if( self::_may( $appData ) === false )
				return 'denied';

			$target = preg_match( \Nino\Modules\Files\Store::ID, $folder ) === 1 ? \Nino\Modules\Files\Store::folder( $appData, $folder ) : null;

			if( $target === null )
				return [ 'fail' => [ 404, 'there is no such folder', 'files_folder', [], 'folder' ] ];

			$result = \Nino\Modules\Files\Upload::receive( $appData, $target, $post, $file, [ 'kind' => 'owner', 'id' => '' ], $visible );

			if( isset( $result['file'] ) === false )
				return $result;

			$entry = $result['file'];

			\Nino\Callbacks::doCallbacks( $appData, '/files/add', $entry );

			$appData[self::MAILED] = 0;

			if( $entry['visible'] === true )
				self::notifyMembers( $appData, $target, [ $entry ], $notify, $page );

			return [ 'file' => $entry, 'mailed' => (int) $appData[self::MAILED] ];
		}

		/**
		 *	Change a file: its name, whether it is visible to the members, whether the owner marked it as final, and the folder it is in - another folder of the same group. A file that is
		 *	made visible is told to the group where the setting notifyMembers is on or $notify says true (false: not told). The change is made whole or not at all, in one write of the index: every refusal comes first - the name before the folder - and then
		 *	the callback '/files/held' is asked, operation rename (where the name is another one) and operation move (where the folder is another one), so that a veto of either leaves the name, the folder and the rest as they were. Asks the permission of the panel
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id						The id of the file
		 *	@param		array 		$changes			Any of 'visible' (bool), 'final' (bool), 'folder' (an id) and 'name' (as typed): what is no such value is not changed
		 *	@param		bool|null	$notify				See notifyMembers()
		 *	@param		string|null	$page					See notifyMembers()
		 *
		 *	@return 	array|string							file (as it stands afterwards) and mailed; or why not: 'denied', 'unknown', 'name' (none), 'ext' (not the extension of the file), 'version' (a version no more), 'folder', 'held' (see veto()), 'write'
		 */
		public static function change( array &$appData, string $id, array $changes, ?bool $notify = null, ?string $page = null ): array|string {

			if( self::_may( $appData ) === false )
				return 'denied';

			$wanted = [];
			$id = preg_match( \Nino\Modules\Files\Store::ID, $id ) === 1 ? $id : '';

			if( is_bool( $changes['visible'] ?? null ) === true )
				$wanted['visible'] = $changes['visible'];

			if( is_bool( $changes['final'] ?? null ) === true )
				$wanted['final'] = $changes['final'];

			if( is_string( $changes['folder'] ?? null ) === true )
				$wanted['folder'] = $changes['folder'];

			if( is_string( $changes['name'] ?? null ) === true )
				$wanted['name'] = $changes['name'];

			if( \Nino\Modules\Files\Store::file( $appData, $id ) === null )
				return 'unknown';

			$saved = \Nino\Modules\Files\Store::changeFile( $appData, $id, $wanted, self::_holder( $appData ) );

			if( is_string( $saved ) === true )
				return $saved;

			$appData[self::MAILED] = 0;

			if( $saved['before']['visible'] === false && $saved['file']['visible'] === true && isset( $saved['file']['gone'] ) === false ) {

				$folder = \Nino\Modules\Files\Store::folder( $appData, $saved['file']['folder'] );

				if( $folder !== null )
					self::notifyMembers( $appData, $folder, [ $saved['file'] ], $notify, $page );
			}

			return [ 'file' => $saved['file'], 'mailed' => (int) $appData[self::MAILED] ];
		}

		/**
		 *	Tell the group of a folder of the files an upload brought, in one mail: the files of one upload are put in one by one, each with notify false, and this is the one
		 *	call that mails them. Asks the permission of the panel
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$ids					The ids of the files - at most NOTIFY_MAX, all of them visible, kept and in one folder, or nobody is mailed
		 *	@param		bool|null	$notify				See notifyMembers()
		 *	@param		string|null	$page					See notifyMembers()
		 *
		 *	@return 	array|string							mailed, and told - the line of the activity log; or why not: 'denied', 'unknown'
		 */
		public static function notify( array &$appData, array $ids, ?bool $notify = null, ?string $page = null ): array|string {

			if( self::_may( $appData ) === false )
				return 'denied';

			$files = [];

			if( $ids === [] || count( $ids ) > self::NOTIFY_MAX )
				return 'unknown';

			foreach( $ids as $id ) {

				$file = is_string( $id ) === true && preg_match( \Nino\Modules\Files\Store::ID, $id ) === 1 ? \Nino\Modules\Files\Store::file( $appData, $id ) : null;

				if( $file === null || $file['visible'] !== true || isset( $file['gone'] ) === true || ( $files !== [] && $file['folder'] !== $files[0]['folder'] ) )
					return 'unknown';

				// A file named twice is told once
				if( in_array( $file['id'], array_column( $files, 'id' ), true ) === false )
					$files[] = $file;
			}

			$folder = \Nino\Modules\Files\Store::folder( $appData, (string) $files[0]['folder'] );

			if( $folder === null )
				return 'unknown';

			self::notifyMembers( $appData, $folder, $files, $notify, $page );

			return [ 'mailed' => (int) $appData[self::MAILED], 'told' => 'Told the group of folder '. $folder['id']. ' of '. count( $files ). ' files'. ( $notify === false ? ', members not mailed' : '' ) ];
		}

		/**
		 *	Delete a file, the bytes with it; the callback '/files/delete' is told of it - after the deletion, and not where the callback '/files/held' held the file (operation delete, asked inside the write, right
		 *	before the entry leaves the index). Asks the permission of the panel
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id
		 *
		 *	@return 	array|string							The file as it was, with its id; or why not: 'denied', 'unknown', 'held' (see veto()), 'write'
		 */
		public static function deleteFile( array &$appData, string $id ): array|string {

			if( self::_may( $appData ) === false )
				return 'denied';

			$gone = \Nino\Modules\Files\Store::deleteFile( $appData, self::_id( $id ), self::_holder( $appData ) );

			if( is_string( $gone ) === true )
				return $gone;

			\Nino\Callbacks::doCallbacks( $appData, '/files/delete', $gone );

			return $gone;
		}

		/**
		 *	Remove the bytes of a file from the server and keep its row: the name, the size, who put it there and when stay, with the time the bytes went
		 *	in gone. A file that is removed already is answered as it is, nothing changed; the comments of other features on it stay. No callback is told:
		 *	the file is still there for them. The callback '/files/held' is asked (operation remove) inside the write, right before the entry gets its time - not for a file that was removed already. Asks the permission of the panel
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id
		 *
		 *	@return 	array|string							file (as it stands afterwards) and changed (whether the entry was changed); or why not: 'denied', 'unknown', 'held' (see veto()), 'write'
		 */
		public static function removeFile( array &$appData, string $id ): array|string {

			if( self::_may( $appData ) === false )
				return 'denied';

			return \Nino\Modules\Files\Store::removeBytes( $appData, self::_id( $id ), self::_holder( $appData ) );
		}

		/**
		 *	Move a file into a folder - of its group or of another. The entry changes its folder inside one write; whether it is visible, its id and with that whatever hangs on the id stay. Who put it there
		 *	stays within the group, and a file of a member that goes into another group is the owner's: the member must not reach a file of another group. Into another group the file goes only where that
		 *	group has room for it (a file whose bytes were removed takes none). Moving a file into the folder it is in is no move: nothing is asked and the file is answered as it is. The callback '/files/held' is
		 *	asked (operation move, to the id of the folder) inside the write, after the checks and right before the entry moves. Asks the permission of the panel
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id						The id of the file
		 *	@param		string		$folder				The id of the folder it goes to
		 *
		 *	@return 	array|string							file (as it stands afterwards) and before (as it was); or why not: 'denied', 'unknown', 'folder' (no such folder), 'quota', 'held' (see veto()), 'write'
		 */
		public static function moveFile( array &$appData, string $id, string $folder ): array|string {

			if( self::_may( $appData ) === false )
				return 'denied';

			return \Nino\Modules\Files\Store::moveFile( $appData, self::_id( $id ), self::_id( $folder ), self::_holder( $appData ) );
		}

		/**
		 *	Copy a file into a folder of any group under a name: the bytes are copied under a new id first, then the entry is put into the index - the quota of the group of the folder is decided inside that
		 *	write - and it is visible as the original is. The copy is the owner's, not the member's who put the original there. The name keeps the extension of the original. A copy is a new file and no change
		 *	of the old one: nobody is asked. Asks the permission of the panel
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id						The id of the file
		 *	@param		string		$folder				The id of the folder the copy goes to
		 *	@param		string		$name					As a person typed it: the name it is kept under is made of it as for an upload
		 *
		 *	@return 	array|string							The new file, with its id; or why not: 'denied', 'unknown', 'gone' (the bytes were removed or are not there), 'folder', 'name' (none), 'ext' (not the extension of the original), 'quota', 'write'
		 */
		public static function copyFile( array &$appData, string $id, string $folder, string $name ): array|string {

			if( self::_may( $appData ) === false )
				return 'denied';

			return \Nino\Modules\Files\Store::copyFile( $appData, self::_id( $id ), self::_id( $folder ), $name );
		}

		/**
		 *	Give a file another name: the name it is kept under, made of what a person typed as for an upload. The extension stays the extension of the file (the bytes were checked against it) and a name
		 *	that says a version keeps saying one; its folder, whether it is visible, its id and its bytes stay. A name that stays is no change: nothing is asked. The callback '/files/held' is asked (operation rename,
		 *	name the new name) inside the write, after the checks and right before the name changes. Asks the permission of the panel
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id						The id of the file
		 *	@param		string		$name					As a person typed it
		 *
		 *	@return 	array|string							file (as it stands afterwards) and before (as it was); or why not: 'denied', 'unknown', 'name' (none), 'ext' (not the extension of the file), 'version' (a version no more), 'held' (see veto()), 'write'
		 */
		public static function renameFile( array &$appData, string $id, string $name ): array|string {

			if( self::_may( $appData ) === false )
				return 'denied';

			return \Nino\Modules\Files\Store::renameFile( $appData, self::_id( $id ), $name, self::_holder( $appData ) );
		}

		/**
		 *	Put other bytes in the place of the bytes of a file, under its id: they are written beside it first and renamed over it inside the write of the index, so that a reader sees the old bytes or the new
		 *	ones. The size, the sha256 and the day follow the bytes; the name, the folder, who put it there, whether it is visible and the id stay. A file grows only where its group has room for the growth.
		 *	$expected is the sha256 the file has to have when it is written: a file that has another was changed since the caller read it, and nothing is written. The callback '/files/held' is asked (operation write) inside
		 *	the write, after those checks and right before the new bytes go over the old. Asks the permission of the panel
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id						The id of the file
		 *	@param		string		$bytes				The new content
		 *	@param		string|null	$expected			The sha256 the file has when it is written, or null for no question
		 *
		 *	@return 	array|string							file (as it stands afterwards) and before (as it was); or why not: 'denied', 'unknown', 'gone' (the bytes were removed or are not there), 'changed', 'quota', 'held' (see veto()), 'write'
		 */
		public static function writeFile( array &$appData, string $id, string $bytes, ?string $expected = null ): array|string {

			if( self::_may( $appData ) === false )
				return 'denied';

			return \Nino\Modules\Files\Store::writeBytes( $appData, self::_id( $id ), $bytes, $expected, self::_holder( $appData ) );
		}

		/**
		 *	Make an empty text file in a folder of any group: the name made as for an upload - a name with no dot is a txt - has to be a txt or an md that the setting types lists, and no file of the
		 *	folder may have it, in any case; the last is decided inside the write, so that two at once do not both fit. It is hidden from the members until it is shown, and the owner's. Nobody is asked: it is a
		 *	new file. Asks the permission of the panel
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$folder				The id of the folder
		 *	@param		string		$name					As a person typed it
		 *
		 *	@return 	array|string							The new file, with its id; or why not: 'denied', 'folder', 'name' (none), 'type' (not a txt or md of the setting), 'taken', 'write'
		 */
		public static function createTextFile( array &$appData, string $folder, string $name ): array|string {

			if( self::_may( $appData ) === false )
				return 'denied';

			return \Nino\Modules\Files\Store::createText( $appData, self::_id( $folder ), $name );
		}

		/**
		 *	Remove the uploads that are not finished and that were begun for the folders named - the part, the length kept with it and the reservation of each. Which folder an upload is for is what its
		 *	reservation says, so a part that has none, or one that cannot be read, is nobody's and stays for the sweep. No ids is nothing, never every folder; an id that is no id of a folder is named for nothing.
		 *	It asks no permission: it is for what runs without a person at the workbench - a group that is wiped or an account that is erased - and it takes nothing but uploads that are not finished
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$folderIds		The ids of the folders
		 *
		 *	@return 	int|string								How many parts went; 'write' where the index could not be locked
		 */
		public static function dropParts( array &$appData, array $folderIds ): int|string {

			return \Nino\Modules\Files\Store::dropPartsOf( $appData, $folderIds );
		}

		/**
		 *	What the index is: 'missing' (no file: nothing was ever put in), 'unreadable' (a file that is there and is no array, or that php cannot load) or 'readable'. The methods that read the index answer
		 *	an unreadable one as an index with nothing in it, which is no knowledge: a caller that must not take "unreadable" for "empty" - one that deletes or lets pass for what it does not find - asks here first
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	string
		 */
		public static function indexState( array &$appData ): string {

			return \Nino\Modules\Files\Store::state( $appData );
		}

		/**
		 *	Rewrite the staged index of a backup before /_admin's Restore copies it over the live one. The backup carries the index and
		 *	not the bytes (the operator saves /data/files with the server), so the index of a day may name files whose bytes are not
		 *	on this server: such an entry is kept and marked as removed from the server, with the time of the restore, so that the owner
		 *	sees the row and no member is offered a file that is not there. An entry whose bytes are in the live directory (or, for an
		 *	older backup that has them, in the backup) and as long as the entry says is kept as it is. An entry that was removed from the server stays removed, and so does
		 *	one the live index has removed since the day of the backup. Reached through the '/nino/admin/restore' callback init() registers,
		 *	with the live /data directory and the extracted backup as arguments; a no-op if the backup carries no index. The write is not
		 *	silenced: one that fails is php's own warning, and the staged index stays as it was
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$args				(reference) { dataDir: live /data (read only), staging: extracted backup }
		 *
		 *	@return 	void
		 */
		public static function callbackRestore( array &$appData, array &$args ): void {

			$dataDir = (string) ( $args['dataDir'] ?? '' );
			$staging = (string) ( $args['staging'] ?? '' );
			$staged = $staging. '/data/files.php';

			if( $dataDir === '' || $staging === '' || is_file( $staged ) === false )
				return;

			$index = \Nino\Modules\Files\Store::parse( include $staged );
			$live = is_file( $dataDir. '/files.php' ) === true ? \Nino\Modules\Files\Store::parse( include $dataDir. '/files.php' ) : [ 'files' => [] ];

			foreach( $index['files'] as $id => $file ) {

				// An entry that was removed has no bytes to look for: it stays, as removed - and so does one the live index has removed since the backup
				if( isset( $file['gone'] ) === false && isset( $live['files'][$id]['gone'] ) === true )
					$index['files'][$id]['gone'] = $live['files'][$id]['gone'];
				elseif( isset( $file['gone'] ) === false ) {

					// The bytes under the name of the row, on the server or in an older backup, have to be as long as the row says: a file of another size is not the file of the row
					$there = false;

					foreach( [ $dataDir. '/files/'. $id. '.'. $file['ext'], $staging. '/data/files/'. $id. '.'. $file['ext'] ] as $path )
						if( is_file( $path ) === true && filesize( $path ) === $file['size'] )
							$there = true;

					if( $there === false )
						$index['files'][$id]['gone'] = gmdate( \Nino\Modules\Files\Store::TIME );
				}
			}

			file_put_contents( $staged, '<?php return '. var_export( $index, true ). ';' );
		}

		/**
		 *	Whether the account at the workbench holds the permission of the panel (or one above it, such as '/_admin/*')
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	bool
		 */
		private static function _may( array &$appData ): bool {

			return \Nino\Auth::checkPermission( $appData, self::MANAGE_PERM ) === true;
		}

		/**
		 *	@param		string		$id
		 *
		 *	@return 	string										The id where it is the id of a folder or a file; '' for anything else, which is an id nobody has
		 */
		private static function _id( string $id ): string {

			return preg_match( \Nino\Modules\Files\Store::ID, $id ) === 1 ? $id : '';
		}

		/**
		 *	The groups the owner is offered: those the members have and those that have a folder
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array										Slugs, sorted
		 */
		private static function _groups( array &$appData ): array {

			$groups = \Nino\Modules\Members::groups( $appData );

			foreach( \Nino\Modules\Files\Store::read( $appData )['folders'] as $folder )
				$groups[] = $folder['group'];

			$groups = array_values( array_unique( $groups ) );
			sort( $groups );

			return $groups;
		}

		/**
		 *	A template of the feature's own filled: the tokens first, and the words of the template - every
		 *	/feature/files/... fill of it - as the project has them, each as text. One pass over the template, so
		 *	nothing that is put in is read again
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$name					The template, without .tpl, in TEMPLATES
		 *	@param		array 		$tokens				[ '[[token]]' => finished markup or escaped text ]
		 *
		 *	@return 	string
		 */
		private static function _draw( array &$appData, string $name, array $tokens ): string {

			$text = \Nino\Feature::template( $appData, self::TEMPLATES, $name );

			preg_match_all( '~\[\[(/feature/files/[a-z0-9/-]+)\]\]~', $text, $found );

			foreach( array_unique( $found[1] ) as $key )
				$tokens['[['. $key. ']]'] = \Nino\Components::escape( (string) \Nino\Html::resolveTextfill( $appData, $key ) );

			return strtr( $text, $tokens );
		}

		/**
		 *	The state the form says: what the query 'files' names, one of STATES
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	string										The name of its word below /feature/files/state/ - 'sent', or the code without 'files_'; '' for none
		 */
		private static function _state( array &$appData ): string {

			$request = \Nino\Http::getRequest( $appData );
			$query = $request === false ? null : ( $request['/nino/http/request']['query'] ?? null );
			$asked = is_array( $query ) === true ? ( $query['files'] ?? null ) : null;

			if( is_string( $asked ) === false || in_array( $asked, self::STATES, true ) === false )
				return '';

			return str_starts_with( $asked, 'files_' ) === true ? substr( $asked, 6 ) : $asked;
		}

		/**
		 *	The words of a size: the units and the separator of the decimals, in the language of the page
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array
		 */
		private static function _words( array &$appData ): array {

			$words = [];

			foreach( [ 'b' => 'byte', 'kb' => 'kilobyte', 'mb' => 'megabyte', 'gb' => 'gigabyte', 'separator' => 'separator' ] as $key => $name )
				$words[$key] = (string) \Nino\Html::resolveTextfill( $appData, '/feature/files/unit/'. $name );

			return $words;
		}

		/**
		 *	A mail rendered in the site's native language - or, for a mail to an account that has a language, in that - whoever asked: the template and the subject are rendered
		 *	first - their words are the keys of the unit - and the values are put in afterwards, in the result, so that
		 *	nothing in them is ever read as a fill or a shortcode (the order \Nino\Form::render() keeps)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$template			mail-upload or mail-new
		 *	@param		string		$kind					upload or new: the subject is /feature/files/mail/<kind>-subject
		 *	@param		callable	$values				( array $words ): array - token => value, the values escaped, the markup last
		 *	@param		string		$account			The account the mail is for, where it is for one: the language Members::mailLocale() names for it is the language of the mail, else the native one
		 *
		 *	@return 	array										[ 'subject' => ..., 'body' => ... ]
		 */
		private static function _render( array &$appData, string $template, string $kind, callable $values, string $account = '' ): array {

			$locale = \Nino\Locales::getCurrentLocale( $appData );
			$written = $account === '' ? '' : \Nino\Modules\Members::mailLocale( $appData, $account );

			\Nino\Locales::useLocale( $appData, $written !== '' ? $written : \Nino\Locales::getNativeLocale( $appData ) );

			try {
				$body = \Nino\Html::renderHtml( $appData, \Nino\Feature::template( $appData, self::TEMPLATES, $template ) );
				$subject = \Nino\Html::renderHtml( $appData, '[[/feature/files/mail/'. $kind. '-subject]]' );
				$filled = $values( self::_words( $appData ) );
			}
			finally {
				\Nino\Locales::useLocale( $appData, $locale );
			}

			return [ 'subject' => $subject, 'body' => strtr( $body, $filled ) ];
		}

		/**
		 *	Answer a refusal of the upload: the failure as json, or - for the form without script - a redirect to the page
		 *	it was posted from with the code in the query
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *	@param		string		$return				The page of a plain form post, '' for a post of the script
		 *	@param		array 		$fail					status, error, code, params and field, as Upload::receive() has them
		 *
		 *	@return 	void
		 */
		private static function _refuse( array &$appData, array &$request, string $return, array $fail ): void {

			if( $return !== '' ) {
				\Nino\Http::redirect( $appData, $request, $return. '?files='. $fail[2], 303 );
				return;
			}

			\Nino\Http::fail( $request, ...$fail );
		}

		/**
		 *	One posted value, as a string - nothing says a post carries strings, and 'folder[]=x' would be an "Array to
		 *	string conversion", a level the runtime treats as fatal
		 *
		 *	@param		string		$name
		 *
		 *	@return 	string
		 */
		private static function _posted( string $name ): string {

			return is_string( $_POST[$name] ?? null ) === true ? $_POST[$name] : '';
		}

		/**
		 *	The path of the page a post came from, below the directory of the project: the path of the Referer where it is an address of this very
		 *	site - its scheme, host and port the ones the request was made to - and '' for anything else (no Referer, another site, credentials, a
		 *	space, a control character or a backslash, a path outside the directory). The caller has _returnPath() judge it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$request			Current server request
		 *
		 *	@return 	string
		 */
		private static function _referer( array &$appData, array $request ): string {

			$header = $request['/nino/http/request']['header'] ?? [];
			$from = $header['Referer'] ?? '';
			$host = $header['Host'] ?? '';

			if( is_string( $from ) === false || is_string( $host ) === false || $from === '' || $host === '' || strlen( $from ) > 2048 || preg_match( '/[\x00-\x20\x7f\\\\]/', $from. $host ) === 1 )
				return '';

			$scheme = ( $appData['/nino/session/force-secure-cookie'] ?? false ) === true || ( ( $_SERVER['HTTPS'] ?? '' ) !== '' && ( $_SERVER['HTTPS'] ?? '' ) !== 'off' ) ? 'https' : 'http';
			$own = parse_url( $scheme. '://'. $host );
			$url = parse_url( $from );

			if( is_array( $own ) === false || is_array( $url ) === false || isset( $own['host'], $url['host'], $url['scheme'] ) === false || isset( $url['user'] ) === true || isset( $url['pass'] ) === true )
				return '';

			$port = static fn( array $parts, string $with ): int => (int) ( $parts['port'] ?? ( $with === 'https' ? 443 : 80 ) );

			if( strtolower( $url['scheme'] ) !== $scheme || strtolower( $url['host'] ) !== strtolower( $own['host'] ) || $port( $url, $scheme ) !== $port( $own, $scheme ) )
				return '';

			$path = (string) ( $url['path'] ?? '/' );
			$dir = rtrim( \Nino\Filesystem::getDir( $appData ), '/' );

			if( $dir === '' )
				return $path;

			return $path === $dir ? '/' : ( str_starts_with( $path, $dir. '/' ) === true ? substr( $path, strlen( $dir ) ) : '' );
		}

		/**
		 *	The page the answer of a plain post goes back to: the posted 'return' without its query, where it is a path
		 *	of this site and no endpoint of a module - the front page for anything else
		 *
		 *	@param		string		$posted
		 *
		 *	@return 	string
		 */
		private static function _returnPath( string $posted ): string {

			$path = substr( $posted, 0, strcspn( $posted, '?#' ) );

			return str_starts_with( $path, '/' ) === true && str_starts_with( $path, '//' ) === false && str_starts_with( $path, '/\\' ) === false && str_starts_with( $path, '/.' ) === false
				&& preg_match( '/[\s\x00-\x1f\x7f]/', $path ) !== 1 && preg_match( '#^/[^/]*:#', $path ) !== 1 ? $path : '/';
		}
	}
}

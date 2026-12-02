<?php
declare(strict_types=1);

namespace Nino\Modules\CrmFiles {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Register;

	/**
	 *	Held		The one hook through which a package keeps a file or a folder of a client from being deleted, its bytes removed from the server, moved, written over or given another name: '/crm-files/held'. It is the package's own answer to the
	 *						hook of Files, '/files/held' (callbackFiles()): Files asks that INSIDE the write of its index, under the lock, right before it deletes, removes, moves, renames or writes a file or a folder, and so does every place that asks it - the actions
	 *						of this package, which call the operations of Files and ask nothing of their own, and the panel of the feature Files. The listener answers for the folders of the clients only (a group of the shape of a client's: k-0001) and
	 *						hands the question to the listeners of '/crm-files/held'; a folder that is no client's is Files' and the hooks of the packages that listen to it. What the deletion of a client and the test phase delete goes with the client and asks nobody.
	 *
	 *						WHAT IS ASKED: a change that takes a file away (delete, remove), moves it (move), puts other bytes in its place (write) or gives it another name (rename), and the same of a folder - the question about a folder has no file. The folders:
	 *						deleting one is delete with no file, then delete for each file in it (Files asks them one after the other, under the same lock, and deletes only where none holds - nothing that comes into the folder meanwhile is missed, nothing that is asked about
	 *						goes before all were), renaming one is rename with no file, moving one to another group is move with no file and the slug of the group in to. Not asked: whether a file is visible to the customer, the mark Final, a copy (a new file),
	 *						a move that keeps the folder, an upload (a new file under a new id, whatever name it has) and the new empty text file.
	 *
	 *						The argument a listener is handed, as an array it may return or change: op and change (the same word: delete, remove, move, write or rename), file (the file as Files has it: id, folder, name, ... - null where the change is the one of a folder), folder
	 *						(the folder as Files has it; for a file its folder, for a move the folder it leaves), to (the id of the folder a file is moved to, the slug of the group a folder is moved to; '' otherwise) and held (false). A listener says it holds the file by returning held
	 *						true with why (one line: what the owner reads) and, where it likes, code (the code the answer of the action carries: the key of the package with underscores, then more words - crm_mediareview_approved).
	 *						Every listener is asked on its own, with an argument of its own: what one answers is nothing of the others', the file is held as soon as ONE of them says so, and the first that does is the answer.
	 *
	 *						A LISTENER RUNS UNDER THE LOCK OF THE INDEX OF FILES, at the moment before the change: it reads what it needs (its own storage, Files::file(), Files::folders(), Files::files()), writes nothing of Files (a write of the index meanwhile is a write
	 *						that did not work), asks neither Files::allowed() nor Files::folderAllowed(), and is short - every other writer of the index waits for it. The answer of the first that holds is kept for the action that is answered 409, with the code of the package.
	 *
	 *						FAIL CLOSED. A file is held where a listener cannot be trusted to have said no: it throws; it answers anything that is no array and is not null (null is no answer, which says no); it answers held with anything
	 *						but true or false, or why with anything but a text; or it belongs to no package that is on. The last is read from the class of the listener (Register::owned(): a method [ class, method ] written down, public and static, declared in a file in the folder of
	 *						a feature that is on and in its namespace) and never from a name: a listener that is a closure, a function or a class of no feature is none of a package. Such a refusal names the package where it can be told
	 *						and says, in its sentence, what was the matter; it is never silent. The hook of Files itself is asked with Api::asked() nowhere here: that call answers null, with a warning, for a listener that throws or returns what is neither null nor an array, and the caller of a veto refuses then; this class asks the listeners itself and holds the same way.
	 *
	 *	@package						Dape/Nino
	 */
	class Held {

		/**	The hook the packages listen to	*/
		public const string HOOK = '/crm-files/held';

		/**	What a change may be	*/
		public const array CHANGES = [ 'delete', 'remove', 'move', 'write', 'rename' ];

		/**	The longest sentence of a listener that is passed on	*/
		public const int WHY = 300;

		/**	The app data key under which the last hold of an action is kept, for the answer that is made of it	*/
		public const string KEPT = './crm-files/held';

		/**	What Files asks about (Files::OPERATIONS) as this hook says it: the operations of a folder are the changes of the file with no file	*/
		private const array OPERATIONS = [ 'delete' => 'delete', 'remove' => 'remove', 'move' => 'move', 'rename' => 'rename', 'write' => 'write', 'folder-delete' => 'delete', 'folder-rename' => 'rename', 'folder-move' => 'move' ];

		/**
		 *	'/files/held': the question of Files about a change, answered for the files and folders of the clients with what the listeners of the hook of the packages say. Runs under the lock of the index of Files: it reads and writes
		 *	nothing of Files. A change that is none this hook knows, asked about a folder of a client, is held: what cannot be judged is not given. The answer of a package is kept in app data for the action that is refused (KEPT)
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$asked				op, file, folder, to, name, held and why
		 *
		 *	@return 	void
		 */
		public static function callbackFiles( array &$appData, mixed &$asked ): void {

			if( is_array( $asked ) === false )
				return;

			$folder = is_array( $asked['folder'] ?? null ) === true ? $asked['folder'] : null;

			// What is not a folder of a client is not asked about here: the group has the shape of the group of a client, or the question is none of this package's
			if( $folder === null || is_string( $folder['group'] ?? null ) === false || preg_match( Clients::GROUP, $folder['group'] ) !== 1 )
				return;

			$change = is_string( $asked['op'] ?? null ) === true ? ( self::OPERATIONS[$asked['op']] ?? '' ) : '';
			$held = $change === '' ? self::refusal( '', 'the change is none that a package may be asked about' ) : self::ask( $appData, $change, is_array( $asked['file'] ?? null ) === true ? $asked['file'] : null, $folder, is_string( $asked['to'] ?? null ) === true ? $asked['to'] : '' );

			if( $held === null )
				return;

			$appData[self::KEPT] = $held;
			$asked['held'] = true;
			$asked['why'] = $held['why'];
		}

		/**
		 *	Whether anything holds a change, and what and why
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$change				delete, remove, move, write or rename
		 *	@param		array|null	$file					The file; null for a change of a folder
		 *	@param		array|null	$folder				The folder
		 *	@param		string		$to						The folder a file is moved to
		 *
		 *	@return 	array|null								package ('' where it cannot be told), why and code of the first that holds; null where nothing does
		 */
		public static function ask( array &$appData, string $change, ?array $file, ?array $folder, string $to = '' ): ?array {

			if( in_array( $change, self::CHANGES, true ) === false )
				return [ 'package' => '', 'why' => 'the change is none that a package may be asked about', 'code' => 'crm_files_held' ];

			foreach( \Nino\Callbacks::registered( $appData, self::HOOK ) as $callback ) {

				$owner = self::owner( $appData, $callback );

				// A listener that is of no package that is on is not asked: it is not known what it would do with the file
				if( $owner === '' )
					return self::refusal( '', 'a listener that belongs to no package that is on is registered: the file is held' );

				$asked = [ 'change' => $change, 'op' => $change, 'file' => $file, 'folder' => $folder, 'to' => $to, 'held' => false ];

				try {
					$returned = call_user_func_array( $callback, [ &$appData, &$asked ] );
				}
				catch( \Throwable $e ) {

					if( $e instanceof \Nino\Failure )
						throw $e;

					return self::refusal( $owner, 'a package that was asked whether the file may go broke: it is held' );
				}

				// What the listener returns takes the place of its argument, unless it is null
				$answer = $returned === null ? $asked : $returned;

				if( is_array( $answer ) === false )
					return self::refusal( $owner, 'a package answered in a form that is none: the file is held' );

				$held = $answer['held'] ?? false;

				if( is_bool( $held ) === false )
					return self::refusal( $owner, 'a package answered in a form that is none: the file is held' );

				if( $held === true )
					return self::answer( $owner, $answer['why'] ?? null, $answer['code'] ?? null );
			}

			return null;
		}

		/**
		 *	The answer a held change gets: the package, the sentence and the code
		 *
		 *	@param		string		$owner
		 *	@param		mixed			$why
		 *	@param		mixed			$code
		 *
		 *	@return 	array
		 */
		private static function answer( string $owner, mixed $why, mixed $code ): array {

			$line = is_string( $why ) === true ? trim( (string) preg_replace( '/[\x00-\x1F\x7F\x{2028}\x{2029}]+/u', ' ', $why ) ) : '';

			// A sentence that is no text, is none or is not valid UTF-8 is not passed on: the file is held all the same, and the sentence says so
			if( $line === '' || preg_match( '//u', $line ) !== 1 )
				return self::refusal( $owner, 'a package holds the file and gave no reason' );

			$prefix = str_replace( '-', '_', $owner ). '_';
			$code = is_string( $code ) === true && $owner !== '' && str_starts_with( $code, $prefix ) === true && preg_match( '/^[a-z][a-z0-9_]{1,59}$/D', $code ) === 1 ? $code : 'crm_files_held';

			return [ 'package' => $owner, 'why' => mb_substr( $line, 0, self::WHY, 'UTF-8' ), 'code' => $code ];
		}

		/**
		 *	The refusal of a listener that cannot be trusted
		 *
		 *	@param		string		$owner
		 *	@param		string		$why
		 *
		 *	@return 	array
		 */
		private static function refusal( string $owner, string $why ): array {

			return [ 'package' => $owner, 'why' => $why, 'code' => 'crm_files_held' ];
		}

		/**
		 *	The package a listener belongs to: the key of the feature that is on and that Register::owned() says the listener is the code of - a method written [ class, method ], public and static, in the namespace and the folder of the feature
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			$callback
		 *
		 *	@return 	string										'' for a listener that is no method of a feature that is on
		 */
		public static function owner( array &$appData, mixed $callback ): string {

			foreach( array_keys( \Nino\Features::all( $appData ) ) as $key )
				if( Register::owned( $appData, (string) $key, $callback, 2, [ 0, 1 ] ) === true )
					return (string) $key;

			return '';
		}
	}
}

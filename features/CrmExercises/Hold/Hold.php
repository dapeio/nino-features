<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Surface\Texts;

	/**
	 *	Hold		The two answers the package gives Files, the feature that keeps the bytes of the media: whether a member may know of a folder (callbackFolder(), '/files/folder-allowed') and whether a change of a file or a folder is held (callbackHeld(), '/files/held').
	 *
	 *						THE FOLDER IS NO FOLDER OF A MEMBER'S. Every folder of the group of the library (Library::GROUP) is withheld from every member, for every purpose Files asks it for - to list it, to read a file of it, to upload into it, to be mailed about it -,
	 *						and so is the file in it: Files asks the folder of a file for the purpose read before it answers the file, after the rule of the group and whatever a module granted (the order of Files::allowed(): the rule, '/files/granted', '/files/folder-allowed',
	 *						'/files/allowed'), so that a member the owner put in the group by hand - Members takes any slug for a group - sees nothing of the library, and /.files/<id> of one of its files is the 404 every unknown id has. The question is answered from
	 *						what Files tells (the group of the folder) and from nothing else: it is asked under the lock of the index, for each file of a list, and it reads and writes nothing. The package does not answer '/files/granted': a folder that is withheld
	 *						withholds what was granted too, and the package serves the bytes itself (Download).
	 *						The owner, who holds the permission of the panel of Files, is no member and is not asked: the panel and /.files/<id> give him the file as they give him any other.
	 *
	 *						A FILE THAT A MEDIUM NAMES IS HELD. delete, remove, move and write of a file that a row of exercise_media names - and folder-move of a folder of the library - are refused with a sentence of the package for the owner who asks in the panel of Files; renaming
	 *						is free (the name is no key of the row), and so is every change of a file no row names: a file that was uploaded and never got its row is the owner's to delete. The package itself deletes in the order row, COMMIT, file (Api, Removal), so that nothing
	 *						holds the file by then. The question is answered with ONE statement against the database, under the lock of the index of Files, and where it cannot be answered - the database is held, the file has no id - the change is held (fail closed).
	 *						Nothing of Files is called here, and nothing of the database is written.
	 *
	 *	@package						Dape/Nino
	 */
	class Hold {

		/**	The code a held change carries for the surfaces that read one	*/
		public const string CODE = 'crm_exercises_held';

		/**	The changes of a file that a medium holds	*/
		public const array FILE_CHANGES = [ 'delete', 'remove', 'move', 'write' ];

		/**
		 *	'/files/folder-allowed'
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$asked				group, folder, member, purpose and allowed
		 *
		 *	@return 	void
		 */
		public static function callbackFolder( array &$appData, mixed &$asked ): void {

			if( is_array( $asked ) === false )
				return;

			$folder = is_array( $asked['folder'] ?? null ) === true ? $asked['folder'] : [];

			if( ( $asked['group'] ?? null ) === Library::GROUP || ( $folder['group'] ?? null ) === Library::GROUP )
				$asked['allowed'] = false;
		}

		/**
		 *	'/files/held'
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$asked				op, file, folder, to, name, held and why
		 *
		 *	@return 	void
		 */
		public static function callbackHeld( array &$appData, mixed &$asked ): void {

			if( is_array( $asked ) === false || ( $asked['held'] ?? false ) === true )
				return;

			$op = is_string( $asked['op'] ?? null ) === true ? $asked['op'] : '';

			if( $op === 'folder-move' ) {

				if( is_array( $asked['folder'] ?? null ) === true && ( $asked['folder']['group'] ?? null ) === Library::GROUP )
					self::hold( $appData, $asked, 'held-folder' );

				return;
			}

			if( in_array( $op, self::FILE_CHANGES, true ) === false )
				return;

			// A change of a file that does not say which file is a change that cannot be judged
			$id = is_array( $asked['file'] ?? null ) === true && is_string( $asked['file']['id'] ?? null ) === true ? $asked['file']['id'] : '';

			if( $id === '' ) {
				self::hold( $appData, $asked, 'held-unreadable' );

				return;
			}

			try {
				$named = Db::row( $appData, 'SELECT id FROM exercise_media WHERE file = :file LIMIT 1', [ 'file' => $id ] ) !== null;
			}
			catch( \Throwable $e ) {

				if( $e instanceof \Nino\Failure )
					throw $e;

				// Whatever cannot be read cannot be judged, and what cannot be judged is not changed
				self::hold( $appData, $asked, 'held-unreadable' );

				return;
			}

			if( $named === true )
				self::hold( $appData, $asked, 'held-file' );
		}

		/**
		 *	Say that the change is held
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$asked
		 *	@param		string		$word					The word of the sentence below exercises.
		 *
		 *	@return 	void
		 */
		private static function hold( array &$appData, array &$asked, string $word ): void {

			$asked['held'] = true;
			$asked['why'] = Texts::word( $appData, 'exercises.'. $word );
			$asked['code'] = self::CODE;
		}
	}
}

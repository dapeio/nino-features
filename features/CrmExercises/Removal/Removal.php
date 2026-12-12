<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Surface\Texts;

	/**
	 *	Removal		What goes with the deletion of an exercise - in the surface (elements/delete of the endpoint of the CRM) and in the panel Elements of the workbench, which are one deletion of the kernel, hooks and all.
	 *
	 *							THE VETO ('/nino/elements/delete/crm-exercises', callbackDelete()): an exercise that an assignment of a client or a line of a standard plan names is not deleted. The kernel gives the type file as it will be written; what is gone from it, compared
	 *							with the file as it is, is what is being deleted - exactly that, so that an exercise that is missing already, with an assignment left behind, holds up the deletion of no other. The sentence is the package's own and never
	 *							one of the forms the kernel's sentences have (the endpoint reads those: "does not exist", "could not be written"): it says that the exercise is in use and where, in the language of the request. The question is ONE count of two tables; where the
	 *							database cannot be read the deletion is vetoed with a sentence that says so (fail closed). The hook runs under the lock of the type file: nothing is read through the elements here (getElement() reads the file that is locked), only the file
	 *							itself and the database, and nothing is written.
	 *
	 *							THE CLEARING ('/nino/elements/committed', callbackCommitted()): once the exercise is gone from the type file, in every language, the rows of its media and their links are deleted in one transaction and COMMITted, and then - never inside the
	 *							transaction, never before the COMMIT - the files they named are deleted from Files with Files\Store::deleteFile(). The Store does not ask the permission of the panel of Files and does not ask '/files/held', which the owner of the exercises
	 *							does not have to hold: the panel Elements asks for the right to delete an element of this type and for nothing of Files, so the right of Files cannot be asked here, and the files belong to no one but the exercise that is gone. A file that
	 *							cannot be deleted (the index is held) stays as a file no row names, which the status says. A type file that cannot be read says nothing of the exercise: nothing is cleared then.
	 *
	 *	@package						Dape/Nino
	 */
	class Removal {

		/**
		 *	'/nino/elements/delete/crm-exercises'
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$typeData		The type file after the delete
		 *
		 *	@return 	mixed											false vetoes; the type file otherwise
		 */
		public static function callbackDelete( array &$appData, mixed &$typeData ): mixed {

			if( is_array( $typeData ) === false )
				return $typeData;

			$gone = array_diff( self::stored( $appData ), self::named( $typeData ) );

			foreach( $gone as $id ) {

				try {
					$used = (int) ( Db::row( $appData, 'SELECT ( SELECT COUNT(*) FROM exercise_items WHERE exercise = :exercise ) + ( SELECT COUNT(*) FROM exercise_template_items WHERE exercise = :exercise ) AS n', [ 'exercise' => $id ] )['n'] ?? 1 );
				}
				catch( \Throwable $e ) {

					if( $e instanceof \Nino\Failure )
						throw $e;

					trigger_error( Texts::word( $appData, 'exercises.veto-unreadable' ) );

					return false;
				}

				if( $used > 0 ) {
					trigger_error( Texts::word( $appData, 'exercises.veto-used' ) );

					return false;
				}
			}

			return $typeData;
		}

		/**
		 *	'/nino/elements/committed'
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$change			operation, type and uri
		 *
		 *	@return 	void
		 */
		public static function callbackCommitted( array &$appData, mixed &$change ): void {

			if( is_array( $change ) === false || ( $change['operation'] ?? '' ) !== 'delete' || ( $change['type'] ?? '' ) !== Library::TYPE )
				return;

			$id = \Nino\Elements::getElementUriFromUri( (string) ( $change['uri'] ?? '' ) );

			// Only where it is known that the exercise is gone, in every language: a type file that cannot be read, or one that still has it, says nothing of the media
			if( preg_match( Library::ID, $id ) !== 1 || Library::exists( $appData, $id ) !== 'no' )
				return;

			try {
				$files = Db::transaction( $appData, static function() use ( &$appData, $id ): array {
					return Media::dropOf( $appData, $id );
				} );
			}
			catch( \PDOException $e ) {
				trigger_error( 'CrmExercises: the media of the exercise '. $id. ' could not be removed', E_USER_WARNING );

				return;
			}

			// The rows are gone and committed: nothing names the files any more, and Files is asked after the lock of the database is let go
			foreach( $files as $file )
				if( in_array( \Nino\Modules\Files\Store::deleteFile( $appData, $file ), [ 'held', 'write' ], true ) === true )
					trigger_error( 'CrmExercises: a file of the exercise '. $id. ' could not be deleted from Files', E_USER_WARNING );
		}

		/**
		 *	The names of the exercises the type file has at the moment, in any language, as text
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array
		 */
		private static function stored( array &$appData ): array {

			$file = \Nino\Filesystem::getFileContent( $appData, Library::FILE, [] );

			return is_array( $file ) === true ? self::named( $file ) : [];
		}

		/**
		 *	The names of the elements a type file holds: every bucket of it but the plain values beside them, and not the entry '*' that holds the defaults of a bucket
		 *
		 *	@param		array 		$typeData
		 *
		 *	@return 	array											As text
		 */
		private static function named( array $typeData ): array {

			$names = [];

			foreach( $typeData as $key => $bucket ) {

				if( in_array( $key, [ 'model', 'title', 'autoincrement' ], true ) === true || is_array( $bucket ) === false )
					continue;

				foreach( $bucket as $name => $fields )
					if( $name !== '*' && is_array( $fields ) === true )
						$names[(string) $name] = true;
			}

			return array_map( 'strval', array_keys( $names ) );
		}
	}
}

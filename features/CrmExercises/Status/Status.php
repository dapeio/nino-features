<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Surface\Texts;
	use Nino\Modules\Files;

	/**
	 *	Status		The lines of the status of the CRM that this package enters. exercises-type: whether the element type of the exercises is there and whole (Library::state()) - no fix: the type is the unit's, and the
	 *						owner applies the content of the feature a second time, which adds a type that is missing and never replaces one that is there. exercises-library: whether the folder of the library is in Files
	 *						(Library::folderState()), in the states the surface knows - ok, missing (Fix makes it), unreadable (the index of Files cannot be read: nothing is known of the folder and none is made) and off (Files is not on).
	 *						Fix is offered to an account that may manage Files, the right Files asks for making a folder, and is no use where the folder is there: a second press makes no second folder (Library::make()).
	 *						exercises-files and exercises-lost are hints about the media, with a number and no fix: the files in the folders of the library that no medium names, and the media whose file is not there (Files does not know it, carries it as gone or has no bytes).
	 *						The label and the sentence are the words of the surface in the language of the account.
	 *
	 *	@package						Dape/Nino
	 */
	class Status {

		/**	The keys of the lines	*/
		public const string TYPE = 'exercises-type';
		public const string LIBRARY = 'exercises-library';
		public const string FILES = 'exercises-files';
		public const string LOST = 'exercises-lost';

		/**
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											state (ok, missing, damaged), label and detail
		 */
		public static function type( array &$appData ): array {

			$state = Library::state( $appData );

			return [
				'state'		=> [ 'ok' => 'ok', 'missing' => 'missing', 'broken' => 'damaged' ][$state],
				'label'		=> \Nino\Modules\Crm\Surface\Texts::word( $appData, 'exercises.type-label' ),
				'detail'	=> \Nino\Modules\Crm\Surface\Texts::word( $appData, 'exercises.type-'. $state ),
			];
		}

		/**
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											state (ok, missing, unreadable, off), label and detail; not fixable where the folder is not to be made (it is there, the index cannot be read, Files is off, the account may not manage Files)
		 */
		public static function library( array &$appData ): array {

			$state = Library::folderState( $appData );
			$allowed = \Nino\Auth::checkPermission( $appData, \Nino\Modules\Files::MANAGE_PERM ) === true;
			$answer = [
				'state'		=> $state,
				'label'		=> \Nino\Modules\Crm\Surface\Texts::word( $appData, 'exercises.library-label' ),
				'detail'	=> \Nino\Modules\Crm\Surface\Texts::word( $appData, 'exercises.library-'. ( $state === 'missing' && $allowed === false ? 'permission' : $state ) ),
			];

			return $state === 'missing' && $allowed === true ? $answer : $answer + [ 'fixable' => false ];
		}

		/**
		 *	exercises-files, a hint: the files in the folders of the library that no medium names - an upload that ended between the file and its row, a medium whose row was deleted and whose file could not be. Nothing deletes them: a file that no row names is
		 *	no leftover of a request that ended (a backup that was restored brings the same picture), and the owner decides in Files - to delete it, or to upload it in the exercise as a medium
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											state ok, stray (with count), unreadable (the index of Files cannot be read: nothing is counted) or off; never fixable
		 */
		public static function files( array &$appData ): array {

			$state = Library::folderState( $appData );
			$count = 0;

			if( $state === 'ok' ) {

				$named = array_flip( array_map( 'strval', array_column( Db::rows( $appData, 'SELECT file FROM exercise_media WHERE file <> \'\'' ), 'file' ) ) );

				foreach( Library::folders( $appData ) as $folder )
					foreach( Files::files( $appData, (string) $folder['id'] ) as $file )
						if( isset( $named[(string) $file['id']] ) === false )
							$count++;
			}

			$state = $state === 'ok' ? ( $count > 0 ? 'stray' : 'ok' ) : ( $state === 'missing' ? 'ok' : $state );

			return [
				'state'		=> $state,
				'label'		=> Texts::word( $appData, 'exercises.files-label' ),
				'detail'	=> $state === 'stray' ? sprintf( Texts::word( $appData, 'exercises.files-stray' ), $count ) : Texts::word( $appData, 'exercises.files-'. $state ),
				'count'		=> $count,
				'fixable'	=> false,
			];
		}

		/**
		 *	exercises-lost, a hint: the media whose file is not there - Files does not know it, carries it as removed from the server (a backup was restored without the bytes), or has no bytes for it
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											state ok, lost (with count), unreadable (the index of Files cannot be read: nothing is counted) or off; never fixable
		 */
		public static function lost( array &$appData ): array {

			$index = \Nino\Modules\Crm::featureOn( $appData, 'files' ) === false ? 'off' : \Nino\Modules\Files::indexState( $appData );
			$count = 0;

			if( $index === 'readable' || $index === 'missing' )
				foreach( Db::rows( $appData, 'SELECT file FROM exercise_media WHERE file <> \'\'' ) as $row ) {

					$entry = Files::file( $appData, (string) $row['file'] );

					if( $entry === null || isset( $entry['gone'] ) === true || Files::path( $appData, (string) $row['file'] ) === null )
						$count++;
				}

			$state = $index === 'off' ? 'off' : ( $index === 'unreadable' ? 'unreadable' : ( $count > 0 ? 'lost' : 'ok' ) );

			return [
				'state'		=> $state,
				'label'		=> Texts::word( $appData, 'exercises.lost-label' ),
				'detail'	=> $state === 'lost' ? sprintf( Texts::word( $appData, 'exercises.lost-lost' ), $count ) : Texts::word( $appData, 'exercises.lost-'. $state ),
				'count'		=> $count,
				'fixable'	=> false,
			];
		}

		/**
		 *	The fix of exercises-library: make the folder
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	true|string								See Library::make()
		 */
		public static function fixLibrary( array &$appData ): true|string {

			return Library::make( $appData );
		}
	}
}

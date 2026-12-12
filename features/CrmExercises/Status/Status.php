<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	/**
	 *	Status		The two lines of the status of the CRM that this package enters. exercises-type: whether the element type of the exercises is there and whole (Library::state()) - no fix: the type is the unit's, and the
	 *						owner applies the content of the feature a second time, which adds a type that is missing and never replaces one that is there. exercises-library: whether the folder of the library is in Files
	 *						(Library::folderState()), in the states the surface knows - ok, missing (Fix makes it), unreadable (the index of Files cannot be read: nothing is known of the folder and none is made) and off (Files is not on).
	 *						Fix is offered to an account that may manage Files, the right Files asks for making a folder, and is no use where the folder is there: a second press makes no second folder (Library::make()).
	 *						The label and the sentence are the words of the surface in the language of the account.
	 *
	 *	@package						Dape/Nino
	 */
	class Status {

		/**	The keys of the lines	*/
		public const string TYPE = 'exercises-type';
		public const string LIBRARY = 'exercises-library';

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

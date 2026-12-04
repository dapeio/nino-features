<?php
declare(strict_types=1);

namespace Nino\Modules\CrmMediareview {

	use Nino\Modules\Crm\Surface\Texts;

	/**
	 *	Protect		What keeps an approved version as it is, through the two places the other packages offer for it. '/crm-files/held' is asked by CRM files - INSIDE the write of the index of Files, under its lock - right before a file of a client is
	 *							deleted, moved, renamed or written over: the file is held where an approval names it and the project of the approval is there (the code is crm_mediareview_approved, the sentence a word of the surface in the language of the request). A change that takes the BYTES from the
	 *							server (remove) is not asked: the evidence keeps the SHA-256 of the version, and the owner may free the room. A question about a folder has no file and is no business of this hook: Files asks it for every file in the folder, one after the
	 *							other, and deletes the folder only where none holds. '/crm/project/holds' is asked by the core before a project is deleted or given to another client: a project with an approval is held (delete and client), with the code
	 *							crm_project_approved for the deletion.
	 *
	 *							FAIL CLOSED. The question runs under the lock of the index and reads the database: where the approvals cannot be read - the database is held, a file is no database - the listener throws, and CRM files holds the file for a
	 *							listener that throws (Held::ask()); a hold of the project that cannot be read is the hold of the core (Projects::holds()). Nothing is written here, and nothing is opened but the database of the core.
	 *
	 *							WITHOUT THIS PACKAGE nobody listens: an approved file is deleted, moved and renamed like any other, and the record of its approval stays and names a file that is gone. The core still refuses to delete the project the record names
	 *							(Projects, a record names it), with its own sentence. That is the decision of the owner of the catalogue: the approval is a function of this package, and CRM files has none.
	 *
	 *	@package						Dape/Nino
	 */
	class Protect {

		/**	The code the answer of a refused change carries	*/
		public const string CODE = 'crm_mediareview_approved';

		/**	What a change may be, of those CRM files asks about, for a file that was approved	*/
		public const array CHANGES = [ 'delete', 'move', 'rename', 'write' ];

		/**
		 *	'/crm-files/held'
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$asked				change, file, folder, to and held
		 *
		 *	@return 	void
		 *
		 *	@throws		\PDOException							The approvals cannot be read: the file is held
		 *
		 *	@throws		\RuntimeException					The projects cannot be told: the file is held
		 */
		public static function callbackHeld( array &$appData, mixed &$asked ): void {

			if( is_array( $asked ) === false || is_array( $asked['file'] ?? null ) === false || is_string( $asked['file']['id'] ?? null ) === false || in_array( $asked['change'] ?? null, self::CHANGES, true ) === false )
				return;

			if( Approval::holding( $appData, $asked['file']['id'] ) === false )
				return;

			$asked['held'] = true;
			$asked['why'] = Texts::word( $appData, 'mediareview.held-approved' );
			$asked['code'] = self::CODE;
		}

		/**
		 *	'/crm/project/holds': the approvals of a version in a project keep the project from being deleted and from changing its client
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$args				project and holds
		 *
		 *	@return 	void
		 */
		public static function callbackProject( array &$appData, mixed &$args ): void {

			if( is_array( $args ) === false || is_string( $args['project'] ?? null ) === false || is_array( $args['holds'] ?? null ) === false )
				return;

			$count = count( Approval::ofProject( $appData, $args['project'] ) );

			if( $count > 0 )
				$args['holds'][] = [ 'key' => \Nino\Modules\CrmMediareview::KEY, 'count' => $count, 'delete' => true, 'client' => true, 'why' => Texts::word( $appData, 'mediareview.project-hold-why' ), 'names' => Texts::word( $appData, 'mediareview.project-hold-names' ),
					'delete_code' => 'crm_project_approved', 'client_code' => 'crm_mediareview_project_client' ];
		}
	}
}

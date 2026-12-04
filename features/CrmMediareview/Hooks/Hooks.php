<?php
declare(strict_types=1);

namespace Nino\Modules\CrmMediareview {

	/**
	 *	Hooks		What the package hears of Members and of Files. '/members/removed' is fired after an account was deleted: the comments it wrote stay - they are the conversation of the project, and the answers of the owner stand under them -
	 *							and lose the account, so that the page says "a former member" and no mail goes to an address that is gone. '/files/delete' is fired with the entry of a file that Files deleted, in the panel, with its folder, by the
	 *							deletion of a client or by the test phase: the comments on the file are dropped, since nothing can show them any more.
	 *
	 *							Both run after what they hear of is done, and neither may fail it: a database that cannot be written is a warning that names no person, and the next status line (mediareview-comments) shows what is left.
	 *
	 *	@package						Dape/Nino
	 */
	class Hooks {

		/**
		 *	'/members/removed'
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$account			id, email and group of the account
		 *
		 *	@return 	void
		 */
		public static function callbackRemoved( array &$appData, mixed &$account ): void {

			if( is_array( $account ) === false || is_string( $account['id'] ?? null ) === false )
				return;

			try {
				Comments::forget( $appData, $account['id'] );
			}
			catch( \PDOException $e ) {
				trigger_error( 'CrmMediareview: the comments of a deleted account could not be made nameless', E_USER_WARNING );
			}
		}

		/**
		 *	'/files/delete'
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$file				The entry of the file, as Files had it
		 *
		 *	@return 	void
		 */
		public static function callbackDeleted( array &$appData, mixed &$file ): void {

			if( is_array( $file ) === false || is_string( $file['id'] ?? null ) === false )
				return;

			try {
				Comments::purge( $appData, $file['id'] );
			}
			catch( \PDOException $e ) {
				trigger_error( 'CrmMediareview: the comments on a deleted file could not be deleted', E_USER_WARNING );
			}
		}
	}
}

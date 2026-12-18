<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExpenses {

	/**
	 *	Erasure		What the package holds that the test phase takes: every entry, the rows of the files that belong to them and the handovers; the files themselves lie below /data/crm/receipts and are taken by the leftover of the step, which runs after the commit (Hooks::wipeFiles()). The entries name no client, so that the deletion of a client touches none of the package and there is no step
	 *						of it (Erasure::add() of the core is not used). The step of the test phase counts the entries (key expenses).
	 *
	 *	@package						Dape/Nino
	 */
	class Erasure {

		/**	The key of the step of the test phase	*/
		public const string KEY = 'expenses';

		/**
		 *	The step of the test phase: the rows of the files first - they hold the entries - then the entries, then the handovers
		 *
		 *	@param		array 		&$appData
		 *	@param		callable	$run					A statement of the transaction
		 *
		 *	@return 	int												How many entries went
		 */
		public static function rowsAll( array &$appData, callable $run ): int {

			$run( 'DELETE FROM entry_files' );
			$entries = (int) $run( 'DELETE FROM entries' );
			$run( 'DELETE FROM handovers' );

			return $entries;
		}
	}
}

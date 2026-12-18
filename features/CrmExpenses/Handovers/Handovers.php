<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExpenses {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Logbook;
	use Nino\Modules\Crm\Wipe;

	/**
	 *	Handovers		The one write of the handover of a tax year: the owner says the figures of the year are with the tax adviser, and one row of the table handovers says when, by whom, how many entries the year had and the two sums it was handed over with. After it the entries of the
	 *						year that were made before are not deleted but cancelled (Entries::remove()), and the tax year of such an entry stays (Entries::change()); what is written or made later stands as changed or new in the next export (Ledger::since()). A handover is never taken back: there is no
	 *						action that deletes the row.
	 *
	 *						The row is written from what Ledger::year() answers, in the one transaction that reads it: the number of the entries (all the rows of the year, the cancelled ones too, as the journal lists them) and the sums of income and expenses are the ones of the ledger of that moment, and no entry
	 *						is made, changed or cancelled between the reading and the row. The ledger reads the tables of the documents with the connection of the transaction, and the projects through the files of the elements, which take no lock: the transaction waits for no one but the database.
	 *
	 *						The orders it can meet: a handover and a save, a delete or a new entry are one after the other, and the entry that comes after has the handover before it (a new entry of the second of the handover is handed over, as Entries::handedOver() reads it: created at or before the time of
	 *						the handover); two handovers of a year are one after the other, each with its own figures, and the later one is the latest (a later one adds what was missed); a handover and the test phase are one after the other and the one after the test phase finds no entry in the year and is refused.
	 *						The answer is true of one of them.
	 *
	 *	@package						Dape/Nino
	 */
	class Handovers {

		/**
		 *	Hand a tax year over
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$year					A year that was checked (Entries::taxYear())
		 *
		 *	@return 	array											handover (id, year, at, by, entries, income, expenses), or refused: 409 crm_expenses_handover_future for a year after the one of the clock, 409 crm_expenses_handover_empty for a year with no entry and no invoice, 409 crm_wipe_unfinished
		 */
		public static function make( array &$appData, int $year ): array {

			if( $year > (int) substr( Clock::today(), 0, 4 ) )
				return self::refuse( 'the year has not come yet', 'crm_expenses_handover_future', 'year' );

			return (array) Db::transaction( $appData, static function() use ( &$appData, $year ): array {

				if( Wipe::unfinished( $appData ) === true )
					return self::refuse( 'the test phase is not finished yet', 'crm_wipe_unfinished', '' );

				$figures = Ledger::year( $appData, $year );

				if( $figures['entries'] === [] && ( $figures['invoices'] ?? [] ) === [] )
					return self::refuse( 'the year has no entry and no invoice', 'crm_expenses_handover_empty', 'year' );

				$row = [ 'year' => $year, 'at' => Clock::now(), 'by' => Logbook::who( $appData ), 'entries' => count( $figures['entries'] ), 'income' => $figures['income']['total']['counted'], 'expenses' => $figures['expenses']['total']['counted'] ];

				Db::exec( $appData, 'INSERT INTO handovers ( year, at, by, entries, income, expenses ) VALUES ( :year, :at, :by, :entries, :income, :expenses )', $row );

				return [ 'handover' => [ 'id' => Db::lastId( $appData ) ] + $row ];
			} );
		}

		/**
		 *	@param		string		$error				The sentence for a developer
		 *	@param		string		$code
		 *	@param		string		$field
		 *
		 *	@return 	array											refused: 409
		 */
		private static function refuse( string $error, string $code, string $field ): array {

			return [ 'refused' => [ 'status' => 409, 'error' => $error, 'code' => $code, 'field' => $field, 'params' => [] ] ];
		}
	}
}

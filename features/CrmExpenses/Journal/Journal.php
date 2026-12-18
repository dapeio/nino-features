<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExpenses {

	/**
	 *	Journal		The lines of a tax year for the adviser: one line for each invoice of the CRM that was paid in the year and one for each entry of the year, the cancelled ones and the acquisitions too, with their amount and what each counts for. It adds up nothing and
	 *						decides nothing of its own: every figure is one of Ledger::year(), so that the journal is the calculation the overview follows from - the counted column of the income less the counted column of the expenses is the result of the ledger.
	 *
	 *						THE LINES are by the day of the payment and then the number (an invoice and an entry of one day by their numbers, and an invoice before an entry where the numbers are the same). THE COLUMNS, in this order: number, kind (invoice, income, expense),
	 *						paid on, the day of the invoice, tax year, who was paid or who paid, what it was for, category, amount, share in percent, counted, the number of the invoice of the issuer, service from abroad (13b), division, attachments, state, note.
	 *						An invoice has its number in the first column and nothing in the column of the number of the issuer, the day of its date, the year of the ledger as its tax year, the client as it was frozen into the invoice, the title of the invoice category
	 *						as its category, its gross as the amount and as what it counts for - whatever state it is in: the money came - and a share of 100. An entry has the day of its invoice where it names one and the day of its payment where it names none (the form says
	 *						to leave it empty for the day of the payment), the amount as it is stored (an expense is positive, a refund negative), the share it copied from its category and what the ledger counts for it: 0 for a cancelled entry and for an acquisition, which keep their
	 *						amount in the line. The column of the counted figure has no sign of its own: the kind says whether it is income or expense.
	 *						The state of an entry is empty, cancelled, new since the handover or changed since the handover: a cancelled entry says cancelled whatever the handover says, the others say what the ledger says of them (since). The attachments are the names of the files as
	 *						the package of the adviser has them - the last part of the stored path (B2026-0017-1.pdf) - joined by a space. The division is its title in the native language of the site, and a key that no division has any more as it is stored.
	 *
	 *						The cells go through Csv: the text a person typed is led by an apostrophe where a spreadsheet would read it as a formula, an amount is no text. The words are the ones of the page in its language (the head of the columns, the kinds, the states and the titles of the categories),
	 *						so that the head of the file is in the language of the person who asked and the lines are the same whatever it is.
	 *
	 *	@package						Dape/Nino
	 */
	class Journal {

		/**	The columns, by the key of their words (exp.csv-col-<key>)	*/
		public const array COLUMNS = [ 'number', 'kind', 'paid', 'receipt-date', 'year', 'party', 'subject', 'category', 'amount', 'share', 'counted', 'reference', 'foreign', 'division', 'files', 'state', 'note' ];

		/**
		 *	The file
		 *
		 *	@param		array 		$year					What Ledger::year() answers
		 *	@param		array 		$words				The words of the page: key => text
		 *	@param		array 		$divisions		The titles of the divisions in the native language of the site, by their key
		 *
		 *	@return 	string										With the byte order mark in front
		 */
		public static function csv( array $year, array $words, array $divisions ): string {

			$lines = [ Csv::line( array_map( static fn( string $key ): string => (string) ( $words['exp.csv-col-'. $key] ?? $key ), self::COLUMNS ) ) ];

			foreach( self::rows( $year, $words, $divisions ) as $row )
				$lines[] = Csv::line( $row['cells'] );

			return Csv::file( $lines );
		}

		/**
		 *	The lines in their order
		 *
		 *	@param		array 		$year					What Ledger::year() answers
		 *	@param		array 		$words
		 *	@param		array 		$divisions
		 *
		 *	@return 	array											Each with day and number (what it is ordered by) and cells (the cells of the line, in the order of COLUMNS)
		 */
		public static function rows( array $year, array $words, array $divisions ): array {

			$rows = [];
			$title = static fn( string $key ): string => $key === '' ? '' : (string) ( $divisions[$key] ?? $key );

			foreach( (array) $year['invoices'] as $invoice )
				$rows[] = [ 'day' => $invoice['paid_at'], 'number' => $invoice['number'], 'cells' => [
					Csv::text( $invoice['number'] ),
					(string) ( $words['exp.csv-kind-invoice'] ?? '' ),
					Csv::day( $invoice['paid_at'] ),
					Csv::day( $invoice['date'] ),
					(string) $year['year'],
					Csv::text( $invoice['client_title'] ),
					'',
					Csv::text( (string) ( $words['exp.euer-invoices'] ?? '' ) ),
					Csv::amount( $invoice['gross'] ),
					'100',
					Csv::amount( $invoice['gross'] ),
					'',
					'',
					Csv::text( $title( $invoice['division'] ) ),
					'',
					'',
					'',
				] ];

			foreach( $year['entries'] as $entry )
				$rows[] = [ 'day' => $entry['paid_on'], 'number' => $entry['number'], 'cells' => [
					Csv::text( $entry['number'] ),
					(string) ( $words['exp.kind-'. $entry['kind']] ?? $entry['kind'] ),
					Csv::day( $entry['paid_on'] ),
					Csv::day( $entry['receipt_date'] === '' ? $entry['paid_on'] : $entry['receipt_date'] ),
					(string) $entry['year'],
					Csv::text( $entry['party'] ),
					Csv::text( $entry['subject'] ),
					Csv::text( (string) ( $words['cat.'. $entry['category']] ?? $entry['category'] ) ),
					Csv::amount( $entry['amount'] ),
					(string) $entry['share'],
					Csv::amount( $entry['counted'] ),
					Csv::text( $entry['reference'] ),
					$entry['foreign_service'] === 1 ? (string) ( $words['exp.yes'] ?? '' ) : '',
					Csv::text( $title( $entry['division'] ) ),
					Csv::text( implode( ' ', array_map( static fn( array $file ): string => basename( $file['path'] ), $entry['files'] ) ) ),
					self::state( $entry, $words ),
					Csv::text( $entry['note'] ),
				] ];

			// The sort of PHP is stable: an invoice stands before an entry that has its day and its number
			usort( $rows, static fn( array $one, array $two ): int => [ $one['day'], $one['number'] ] <=> [ $two['day'], $two['number'] ] );

			return $rows;
		}

		/**
		 *	What the state column says of an entry
		 *
		 *	@param		array 		$entry				With state and since
		 *	@param		array 		$words
		 *
		 *	@return 	string
		 */
		private static function state( array $entry, array $words ): string {

			if( $entry['state'] === 'void' )
				return (string) ( $words['exp.csv-state-void'] ?? '' );

			return match( $entry['since'] ) {
				'new' => (string) ( $words['exp.csv-state-new'] ?? '' ),
				'changed' => (string) ( $words['exp.csv-state-changed'] ?? '' ),
				default => '',
			};
		}
	}
}

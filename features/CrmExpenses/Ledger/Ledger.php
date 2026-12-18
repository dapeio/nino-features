<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExpenses {

	use Nino\Modules\Crm\Db;

	/**
	 *	Ledger		The one place that counts: what an entry counts for, the sums of a set of entries, and the whole of a tax year - the income of the invoices, the entries with what each counts for, the sums by category, the result and the notes an adviser
	 *						is given (what has no attachment, what was bought from abroad, what is no expense, what is counted in another year than it was paid in) - from the rows of the tables and never from a figure somebody else has added. The list of the page, the overview, the journal and the
	 *						handover read this class and add nothing of their own. It only reads: no row is written, no file is touched, nothing is put out.
	 *
	 *						THE RULE (counted()): an entry counts in the tax year it names (year), with its amount x its share / 100 rounded half away from zero for each entry (Money::share()) and then added - never the sum of a category times the share, which differs by cents; a
	 *						refund is a negative amount and takes from its sum, a category may be below nothing. An entry that is cancelled counts for 0, and so does one of a category that counts for nothing (assets: it is listed and never summed, the depreciation is an entry of its own).
	 *
	 *						THE INVOICES: an invoice of the CRM counts as income in the year of the day it was paid - the first ten characters of its paid_at, a date of UTC - with its gross, whatever state it has (the money came), and never in the year of its date. Offers and drafts
	 *						never count, a credit note is listed (credits) and counts for nothing: the CRM does not know whether money went back. They are read only where Crm::featureOn( 'crm-documents' ) is true, and with the one call CrmDocuments\Figures::ledger( $appData, null ), once - its
	 *						year filters by the day of the invoice, which is no day of the income - and cut to the year here. Where the package of the documents is off the answer says null and no invoice is summed: null is "not there", [] is "none"; a figure of 0 would be a statement.
	 *						A paid_at that holds no day (the owner marks an invoice as paid without naming one) is the time of the server in UTC: shortly after midnight on the first of January in Germany it is the last day of the year before and the invoice counts there. This is
	 *						meant: one invoice has one year, the same in every count of the CRM, and it is not corrected here.
	 *
	 *						figures() is year() for the page: the same figures without the lines of the entries, with their number and how many stand as new, changed or voided since the latest handover. handover() is the latest handover of a year; since() is where a row
	 *						of the table stands against it (the list of the page asks it for each of its rows), so that the list and the year say the same of an entry.
	 *
	 *						WHAT year() ANSWERS, every list in the order given and every amount in cents:
	 *							year				the tax year asked for
	 *							invoices		null, or the invoices paid in the year, by the day of the payment and then the number: number, paid_at (Y-m-d), date (the day of the invoice), client_title, gross, state, division ('' for none)
	 *							credits			null, or the credit notes dated in the year, by date and number: number, date, client_title, gross (negative), state, division
	 *							entries			every entry of the year, cancelled ones too, by the day of the payment and then the number: the fields Entries::shape() has, counted, files (id, type, bytes, name, path, sha256 of each, by id) and since - '' where the
	 *													latest handover of the year, or none, has it as it was handed over, 'new' (made after it), 'voided' (made before it and cancelled since), 'changed' (made before it and written since). A handover has an entry that was made at or
	 *													before its time: an entry of the same second is handed over (the same rule as Entries::handedOver()), so that new is created > at, and changed and voided are updated > at. The latest handover is the one of the latest time, the highest id
	 *													among the ones of a time; with two handovers of a year (a later one adds what was missed) an entry is measured against the later one
	 *							income			invoices (null, or count and amount), categories (each category of income that has an active entry, in the order of Categories: count, amount, counted) and total (count, amount, counted: the invoices and the entries)
	 *							expenses		categories (each category of expense that counts and has an active entry, in the order of Categories: count, amount, counted) and total (count, amount, counted)
	 *							result			income.total.counted less expenses.total.counted
	 *							assets			list (the active entries of a category that counts for nothing: id, number, paid_on, party, subject, amount) and sum (their amounts)
	 *							foreign			count and sum (amount) of the active entries marked as a service from abroad
	 *							missing			the active entries without a file whose category expects one: id and number of each
	 *							shifted			the active entries whose year is not the year of their paid_on: id, number, paid_on and year
	 *							handover		the latest handover of the year - id, year, at, by, entries, income, expenses - or null
	 *
	 *						A cancelled entry is in entries and in nothing else: it is no count and no amount of a category, and it is not marked missing or shifted.
	 *
	 *	@package						Dape/Nino
	 */
	class Ledger {

		/**
		 *	The tax year
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$year
		 *
		 *	@return 	array											As the docblock of the class says
		 */
		public static function year( array &$appData, int $year ): array {

			$entries = [];
			$files = [];

			foreach( Db::rows( $appData, 'SELECT entry_files.* FROM entry_files JOIN entries ON entries.id = entry_files.entry_id WHERE entries.year = :year ORDER BY entry_files.id', [ 'year' => $year ] ) as $row )
				$files[(int) $row['entry_id']][] = [ 'id' => (int) $row['id'], 'type' => (string) $row['type'], 'bytes' => (int) $row['bytes'], 'name' => (string) $row['name'], 'path' => (string) $row['path'], 'sha256' => (string) $row['sha256'] ];

			$handover = self::handover( $appData, $year );

			$expenses = [];
			$income = [];
			$assets = [ 'list' => [], 'sum' => 0 ];
			$foreign = [ 'count' => 0, 'sum' => 0 ];
			$missing = [];
			$shifted = [];
			$expecting = Categories::expecting();

			foreach( Db::rows( $appData, 'SELECT * FROM entries WHERE year = :year ORDER BY paid_on, number', [ 'year' => $year ] ) as $row ) {

				$entry = Entries::shape( $row );
				$entry['counted'] = self::counted( $entry );
				$entry['files'] = $files[$entry['id']] ?? [];
				$entry['since'] = self::since( $entry, $handover );
				$entries[] = $entry;

				if( $entry['state'] !== 'active' )
					continue;

				$category = Categories::of( $entry['category'] );

				if( $category === null )
					continue;

				if( $category['counts'] === false ) {
					$assets['list'][] = [ 'id' => $entry['id'], 'number' => $entry['number'], 'paid_on' => $entry['paid_on'], 'party' => $entry['party'], 'subject' => $entry['subject'], 'amount' => $entry['amount'] ];
					$assets['sum'] += $entry['amount'];
				}
				elseif( $entry['kind'] === 'expense' )
					self::add( $expenses, $entry );
				elseif( $entry['kind'] === 'income' )
					self::add( $income, $entry );

				if( $entry['foreign_service'] === 1 ) {
					$foreign['count']++;
					$foreign['sum'] += $entry['amount'];
				}

				if( $entry['files'] === [] && in_array( $entry['category'], $expecting, true ) === true )
					$missing[] = [ 'id' => $entry['id'], 'number' => $entry['number'] ];

				if( (int) substr( $entry['paid_on'], 0, 4 ) !== $entry['year'] )
					$shifted[] = [ 'id' => $entry['id'], 'number' => $entry['number'], 'paid_on' => $entry['paid_on'], 'year' => $entry['year'] ];
			}

			[ $invoices, $credits ] = self::documents( $appData, $year );

			$expenses = self::table( $expenses );
			$income = [ 'invoices' => $invoices === null ? null : [ 'count' => count( $invoices ), 'amount' => array_sum( array_column( $invoices, 'gross' ) ) ] ] + self::table( $income );

			if( $income['invoices'] !== null ) {
				$income['total']['count'] += $income['invoices']['count'];
				$income['total']['amount'] += $income['invoices']['amount'];
				$income['total']['counted'] += $income['invoices']['amount'];
			}

			return [ 'year' => $year, 'invoices' => $invoices, 'credits' => $credits, 'entries' => $entries, 'income' => $income, 'expenses' => $expenses, 'result' => $income['total']['counted'] - $expenses['total']['counted'], 'assets' => $assets, 'foreign' => $foreign,
				'missing' => $missing, 'shifted' => $shifted, 'handover' => $handover ];
		}

		/**
		 *	The figures of a tax year without its lines: what year() answers, less entries, and with the number of the entries of the year (count: the cancelled ones too) and how many of them stand as new, changed or voided against the latest handover (since) - what the page shows
		 *	of a year, and nothing a person has typed
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$year
		 *
		 *	@return 	array											The keys of year() but entries, then count and since (new, changed, voided)
		 */
		public static function figures( array &$appData, int $year ): array {

			$figures = self::year( $appData, $year );
			$since = [ 'new' => 0, 'changed' => 0, 'voided' => 0 ];

			foreach( $figures['entries'] as $entry )
				if( $entry['since'] !== '' )
					$since[$entry['since']]++;

			$count = count( $figures['entries'] );
			unset( $figures['entries'] );

			return $figures + [ 'count' => $count, 'since' => $since ];
		}

		/**
		 *	The latest handover of a year: the one of the latest time, the highest id among the ones of a time
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$year
		 *
		 *	@return 	array|null								id, year, at, by, entries, income, expenses; null where the year was never handed over
		 */
		public static function handover( array &$appData, int $year ): ?array {

			$row = Db::row( $appData, 'SELECT * FROM handovers WHERE year = :year ORDER BY at DESC, id DESC LIMIT 1', [ 'year' => $year ] );

			return $row === null ? null : [ 'id' => (int) $row['id'], 'year' => (int) $row['year'], 'at' => (string) $row['at'], 'by' => (string) $row['by'], 'entries' => (int) $row['entries'], 'income' => (int) $row['income'], 'expenses' => (int) $row['expenses'] ];
		}

		/**
		 *	What an entry counts for: the part of its amount its share says, rounded for the entry; 0 where it is cancelled, where its category counts for nothing and where its category or its kind is none
		 *
		 *	@param		array 		$row					With kind, amount, share, category and state
		 *
		 *	@return 	int												Cents
		 */
		public static function counted( array $row ): int {

			if( $row['state'] !== 'active' || ( Categories::of( (string) $row['category'] )['counts'] ?? false ) !== true || in_array( (string) $row['kind'], Categories::KINDS, true ) === false )
				return 0;

			return Money::share( (int) $row['amount'], (int) $row['share'] );
		}

		/**
		 *	What a set of entries sums to - the entries of a year, or the ones of it that a filter keeps: each entry counts as counted() says, expenses and income each added
		 *
		 *	@param		array 		$rows					Each with kind, amount, share, category and state
		 *
		 *	@return 	array											expenses and income (cents) and count (the number of rows given, cancelled ones and ones that count for nothing included)
		 */
		public static function sums( array $rows ): array {

			$sums = [ 'expense' => 0, 'income' => 0 ];

			foreach( $rows as $row )
				if( array_key_exists( (string) $row['kind'], $sums ) === true )
					$sums[$row['kind']] += self::counted( $row );

			return [ 'expenses' => $sums['expense'], 'income' => $sums['income'], 'count' => count( $rows ) ];
		}

		/**
		 *	The invoices paid in a year and the credit notes dated in it
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$year
		 *
		 *	@return 	array											[ invoices, credits ], each null where the package of the documents is not on
		 */
		private static function documents( array &$appData, int $year ): array {

			if( \Nino\Modules\Crm::featureOn( $appData, 'crm-documents' ) === false )
				return [ null, null ];

			$prefix = sprintf( '%04d-', $year );
			$invoices = [];
			$credits = [];

			foreach( \Nino\Modules\CrmDocuments\Figures::ledger( $appData, null ) as $row )
				if( $row['category'] === 'invoice' && str_starts_with( $row['paid_at'], $prefix ) === true )
					$invoices[] = [ 'number' => $row['number'], 'paid_at' => $row['paid_at'], 'date' => $row['date'], 'client_title' => $row['client_title'], 'gross' => $row['gross'], 'state' => $row['state'], 'division' => $row['division'] ];
				elseif( $row['category'] === 'credit' && str_starts_with( $row['date'], $prefix ) === true )
					$credits[] = [ 'number' => $row['number'], 'date' => $row['date'], 'client_title' => $row['client_title'], 'gross' => $row['gross'], 'state' => $row['state'], 'division' => $row['division'] ];

			usort( $invoices, static fn( array $one, array $two ): int => [ $one['paid_at'], $one['number'] ] <=> [ $two['paid_at'], $two['number'] ] );
			usort( $credits, static fn( array $one, array $two ): int => [ $one['date'], $one['number'] ] <=> [ $two['date'], $two['number'] ] );

			return [ $invoices, $credits ];
		}

		/**
		 *	Where an entry stands against the latest handover of its year
		 *
		 *	@param		array 		$entry				With created, updated and state
		 *	@param		array|null	$handover			The latest handover of the year
		 *
		 *	@return 	string										'', new, voided or changed
		 */
		public static function since( array $entry, ?array $handover ): string {

			if( $handover === null )
				return '';

			if( $entry['created'] > $handover['at'] )
				return 'new';

			if( $entry['updated'] > $handover['at'] )
				return $entry['state'] === 'void' ? 'voided' : 'changed';

			return '';
		}

		/**
		 *	Add an active entry to a table by category
		 *
		 *	@param		array 		&$table
		 *	@param		array 		$entry				With category, amount and counted
		 *
		 *	@return 	void
		 */
		private static function add( array &$table, array $entry ): void {

			$one = $table[$entry['category']] ?? [ 'count' => 0, 'amount' => 0, 'counted' => 0 ];
			$table[$entry['category']] = [ 'count' => $one['count'] + 1, 'amount' => $one['amount'] + $entry['amount'], 'counted' => $one['counted'] + $entry['counted'] ];
		}

		/**
		 *	A table by category in the order of the list of the categories, with its total
		 *
		 *	@param		array 		$table				category => count, amount and counted
		 *
		 *	@return 	array											categories and total
		 */
		private static function table( array $table ): array {

			$ordered = [];
			$total = [ 'count' => 0, 'amount' => 0, 'counted' => 0 ];

			foreach( Categories::all() as $category )
				if( array_key_exists( $category['key'], $table ) === true ) {
					$ordered[$category['key']] = $table[$category['key']];

					foreach( $total as $name => $value )
						$total[$name] += $table[$category['key']][$name];
				}

			return [ 'categories' => $ordered, 'total' => $total ];
		}
	}
}

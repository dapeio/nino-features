<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExpenses {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Divisions;
	use Nino\Modules\Crm\Sequences;
	use Nino\Modules\Crm\Wipe;

	/**
	 *	Entries		The entries of the package, one expense or one income each: what a post is checked for (read()), how an entry is made, changed, deleted or cancelled, brought back and copied, the list of a year with the filters and the
	 *						sums, and the suggestions for a name. Nothing here knows a request: a refusal is an array under the key refused (status, error, code, field, params) that the actions of Api answer, and what a method makes is
	 *						an array with the entry (shape()) under the key entry.
	 *
	 *						The number of an entry is 'B<year>-<4 digits>', drawn from the sequences of the core (category expense-entry) for the tax year of the entry, inside the transaction that inserts it and after every check: a post that is refused draws none,
	 *						and a transaction that is rolled back gives its number back. A number is a name and no date: it stays when the year of the entry changes. A row that is deleted for good leaves a gap, which no counter fills - an entry
	 *						is no running invoice.
	 *
	 *						Concurrency. Every write is one transaction that holds the write lock from its first statement (Db::transaction()) and asks inside it what decides: that no run of the test phase is open, that the mark of a draft is not
	 *						there, that the entry is there, in which state and at which version, whether a handover of its year came after it, whether it has files. The orders two writes can meet are the orders of the transaction, and each answer is
	 *						true of one of them: two saves of one mark are one after the other and the second finds the row of the first (replayed) and draws no number; two changes that name one version are one after the other and the second
	 *						names an old version (409 changed, with the stored entry); a change and a delete are one after the other and the one that follows answers 404 or 409; a delete and the test phase are one after the other and the delete after
	 *						the test phase answers 404. The key of a division is checked before the transaction, so that a division that is deleted between the check and the insert leaves an entry that names a key which no division has: it is
	 *						shown as unknown, as the key of any division that is deleted later.
	 *
	 *	@package						Dape/Nino
	 */
	class Entries {

		/**	The first day an entry may have	*/
		public const string FIRST = '2000-01-01';

		/**	The longest text of a field, in characters	*/
		public const array LENGTHS = [ 'party' => 120, 'subject' => 200, 'reference' => 60, 'note' => 2000 ];

		/**	The fields of an entry that the owner writes, as the shape has them	*/
		private const array COLUMNS = [ 'id', 'number', 'kind', 'paid_on', 'receipt_date', 'year', 'amount', 'category', 'share', 'party', 'subject', 'reference', 'foreign_service', 'division', 'note', 'state', 'version', 'created', 'updated' ];

		/**	The fields a save must carry	*/
		private const array REQUIRED = [ 'kind', 'paid_on', 'amount', 'category', 'subject' ];

		/**
		 *	An entry as the answers have it: the numbers are numbers, the mark of the draft is not part of it
		 *
		 *	@param		array 		$row
		 *
		 *	@return 	array
		 */
		public static function shape( array $row ): array {

			$entry = [];

			foreach( self::COLUMNS as $column )
				$entry[$column] = in_array( $column, [ 'id', 'year', 'amount', 'share', 'foreign_service', 'version' ], true ) === true ? (int) $row[$column] : (string) $row[$column];

			return $entry;
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *
		 *	@return 	array|null								The entry; null where there is none
		 */
		public static function get( array &$appData, int $id ): ?array {

			$row = Db::row( $appData, 'SELECT * FROM entries WHERE id = :id', [ 'id' => $id ] );

			return $row === null ? null : self::shape( $row );
		}

		/**
		 *	What a save posts, checked field by field before any is used
		 *
		 *	The five fields kind, paid_on, amount, category and subject are there in every save, and a save that changes an entry sends them all. Every other field a save leaves out is the default of a new entry, or the value the entry has where it is
		 *	changed; a field that is there is checked whole, and what is no text, no whole number or no flag where one is asked is refused: an amount is a text and never a number, a list or a flag. The share is the one of the category where the entry is new or its
		 *	category changes, and the stored one otherwise. The key of the division is checked by the caller.
		 *
		 *	@param		array 		$data					The post
		 *	@param		array|null	$stored				The entry that is changed; null for a new one
		 *
		 *	@return 	array											fields (the columns a save writes) or refused
		 */
		public static function read( array $data, ?array $stored ): array {

			foreach( self::REQUIRED as $name )
				if( array_key_exists( $name, $data ) === false || $data[$name] === null || ( is_string( $data[$name] ) === true && trim( $data[$name] ) === '' ) )
					return self::refuse( 400, 'the field is missing', 'crm_expenses_missing', $name );

			$kind = is_string( $data['kind'] ) === true ? trim( $data['kind'] ) : '';

			if( in_array( $kind, Categories::KINDS, true ) === false )
				return self::refuse( 400, 'the kind is none', 'crm_expenses_kind', 'kind' );

			$paid = self::day( $data['paid_on'] );

			if( $paid === null )
				return self::refuse( 400, 'the day of the payment is none', 'crm_expenses_paid_on', 'paid_on' );

			// A field that is not there is the value of the entry that is changed, or the default of a new one; a field that is there is checked whole - null is none
			$value = static fn( string $name, mixed $default ): mixed => array_key_exists( $name, $data ) === true ? $data[$name] : ( $stored[$name] ?? $default );

			$given = $value( 'receipt_date', '' );
			$receipt = $given === '' ? '' : self::day( $given );

			if( $receipt === null )
				return self::refuse( 400, 'the day of the receipt is none', 'crm_expenses_receipt_date', 'receipt_date' );

			$year = self::year( $data, $paid, $stored );

			if( $year === null )
				return self::refuse( 400, 'the tax year is none', 'crm_expenses_year', 'year' );

			$amount = is_string( $data['amount'] ) === true ? Money::parse( trim( $data['amount'] ) ) : null;

			if( $amount === null || $amount === 0 )
				return self::refuse( 400, 'the amount is none', 'crm_expenses_amount', 'amount' );

			$category = is_string( $data['category'] ) === true ? trim( $data['category'] ) : '';

			if( Categories::known( $kind, $category ) === false )
				return self::refuse( 400, 'the category is none of this kind', 'crm_expenses_category', 'category' );

			$fields = [ 'kind' => $kind, 'paid_on' => $paid, 'receipt_date' => $receipt, 'year' => $year, 'amount' => $amount, 'category' => $category ];

			foreach( [ 'party', 'subject', 'reference', 'note' ] as $name ) {

				$text = self::text( $value( $name, '' ), self::LENGTHS[$name], $name === 'note' );

				if( $text === null || ( $name === 'subject' && $text === '' ) )
					return self::refuse( 400, 'the text is none', 'crm_expenses_text', $name, [ self::LENGTHS[$name] ] );

				$fields[$name] = $text;
			}

			$flag = $value( 'foreign_service', 0 );
			$flag = is_bool( $flag ) === true ? (int) $flag : $flag;

			if( $flag !== 0 && $flag !== 1 )
				return self::refuse( 400, 'the flag is none', 'crm_expenses_foreign_service', 'foreign_service' );

			$division = $value( 'division', '' );
			$division = is_string( $division ) === true ? trim( $division ) : null;

			if( $division === null || mb_strlen( $division ) > 100 || preg_match( '/\p{Cc}/u', $division ) === 1 )
				return self::refuse( 400, 'the division is none', 'crm_expenses_division', 'division' );

			$fields['foreign_service'] = $flag;
			$fields['division'] = $division;
			$fields['share'] = $stored !== null && $stored['category'] === $category ? $stored['share'] : Categories::of( $category )['share'];

			return [ 'fields' => $fields ];
		}

		/**
		 *	Whether the division a post names is one of the CRM: asked before the transaction, never inside it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$data
		 *
		 *	@return 	bool											false for no division, for a text that is none and for a key no division has
		 */
		public static function division( array &$appData, array $data ): bool {

			return is_string( $data['division'] ?? null ) === true && trim( $data['division'] ) !== '' && mb_strlen( trim( $data['division'] ) ) <= 100 && Divisions::known( $appData, trim( $data['division'] ) ) === true;
		}

		/**
		 *	Make an entry
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$fields				What read() kept
		 *	@param		string		$draft				The mark of the draft the account made; '' for none
		 *	@param		bool			$known				Whether the division is one of the CRM
		 *
		 *	@return 	array											entry and replayed, or refused
		 */
		public static function create( array &$appData, array $fields, string $draft, bool $known ): array {

			return (array) Db::transaction( $appData, static function( \PDO $pdo ) use ( &$appData, $fields, $draft, $known ): array {

				if( Wipe::unfinished( $appData ) === true )
					return self::refuse( 409, 'the test phase is not finished yet', 'crm_wipe_unfinished' );

				if( $draft !== '' && ( $found = Db::row( $appData, 'SELECT * FROM entries WHERE draft_mark = :mark', [ 'mark' => $draft ] ) ) !== null )
					return [ 'entry' => self::shape( $found ), 'replayed' => true ];

				if( $fields['division'] !== '' && $known === false )
					return self::refuse( 400, 'the division is none', 'crm_expenses_division', 'division' );

				return [ 'entry' => self::insert( $appData, $pdo, $fields, $draft ), 'replayed' => false ];
			} );
		}

		/**
		 *	Change an entry
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *	@param		int				$version			The version the window read
		 *	@param		array 		$data					The post
		 *	@param		bool			$known				Whether the division the post names is one of the CRM
		 *
		 *	@return 	array											entry, or refused: 404 for an entry that is not there, 409 void for a cancelled one, 409 changed - with the stored entry - for a version that is not the stored one
		 */
		public static function change( array &$appData, int $id, int $version, array $data, bool $known ): array {

			return (array) Db::transaction( $appData, static function() use ( &$appData, $id, $version, $data, $known ): array {

				if( Wipe::unfinished( $appData ) === true )
					return self::refuse( 409, 'the test phase is not finished yet', 'crm_wipe_unfinished' );

				$stored = self::get( $appData, $id );
				$refused = self::standing( $stored, $version, true );

				if( $refused !== null )
					return $refused;

				$read = self::read( $data, $stored );

				if( array_key_exists( 'refused', $read ) === true )
					return $read;

				$fields = $read['fields'];

				// A key that the entry has is allowed while it is not changed, also where its division was deleted
				if( $fields['division'] !== '' && $fields['division'] !== $stored['division'] && $known === false )
					return self::refuse( 400, 'the division is none', 'crm_expenses_division', 'division' );

				$changed = Db::exec( $appData, 'UPDATE entries SET kind = :kind, paid_on = :paid_on, receipt_date = :receipt_date, year = :year, amount = :amount, category = :category, share = :share, party = :party, subject = :subject, reference = :reference,
					foreign_service = :foreign_service, division = :division, note = :note, version = version + 1, updated = :updated WHERE id = :id AND version = :version', $fields + [ 'updated' => Clock::now(), 'id' => $id, 'version' => $version ] );

				return $changed === 1 ? [ 'entry' => self::get( $appData, $id ) ] : self::standing( self::get( $appData, $id ), $version, true ) ?? self::refuse( 409, 'the entry was changed', 'crm_expenses_changed' );
			} );
		}

		/**
		 *	Delete an entry - for good, or, where a handover of its year came after it was made, cancel it: it stays with its files and counts for nothing
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *	@param		int				$version
		 *
		 *	@return 	array											entry and voided (true), or id, number and deleted (true), or refused: also 409 files for an entry with files that would be deleted
		 */
		public static function remove( array &$appData, int $id, int $version ): array {

			return (array) Db::transaction( $appData, static function() use ( &$appData, $id, $version ): array {

				if( Wipe::unfinished( $appData ) === true )
					return self::refuse( 409, 'the test phase is not finished yet', 'crm_wipe_unfinished' );

				$stored = self::get( $appData, $id );
				$refused = self::standing( $stored, $version, true );

				if( $refused !== null )
					return $refused;

				if( Db::row( $appData, 'SELECT id FROM handovers WHERE year = :year AND at >= :created LIMIT 1', [ 'year' => $stored['year'], 'created' => $stored['created'] ] ) !== null ) {

					Db::exec( $appData, 'UPDATE entries SET state = \'void\', version = version + 1, updated = :updated WHERE id = :id AND version = :version', [ 'updated' => Clock::now(), 'id' => $id, 'version' => $version ] );

					return [ 'entry' => self::get( $appData, $id ), 'voided' => true ];
				}

				if( Db::row( $appData, 'SELECT id FROM entry_files WHERE entry_id = :id LIMIT 1', [ 'id' => $id ] ) !== null )
					return self::refuse( 409, 'the entry has files', 'crm_expenses_files' );

				Db::exec( $appData, 'DELETE FROM entries WHERE id = :id AND version = :version', [ 'id' => $id, 'version' => $version ] );

				return [ 'id' => $id, 'number' => $stored['number'], 'deleted' => true ];
			} );
		}

		/**
		 *	Bring a cancelled entry back
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *	@param		int				$version
		 *
		 *	@return 	array											entry, or refused: 409 active for an entry that is not cancelled
		 */
		public static function restore( array &$appData, int $id, int $version ): array {

			return (array) Db::transaction( $appData, static function() use ( &$appData, $id, $version ): array {

				if( Wipe::unfinished( $appData ) === true )
					return self::refuse( 409, 'the test phase is not finished yet', 'crm_wipe_unfinished' );

				$stored = self::get( $appData, $id );
				$refused = self::standing( $stored, $version, false );

				if( $refused !== null )
					return $refused;

				if( $stored['state'] !== 'void' )
					return self::refuse( 409, 'the entry is not cancelled', 'crm_expenses_active' );

				Db::exec( $appData, 'UPDATE entries SET state = \'active\', version = version + 1, updated = :updated WHERE id = :id AND version = :version', [ 'updated' => Clock::now(), 'id' => $id, 'version' => $version ] );

				return [ 'entry' => self::get( $appData, $id ) ];
			} );
		}

		/**
		 *	Copy an entry for the next month: a new number, paid today, in the tax year of today, with no day of a receipt and no reference of the issuer, active, the share of the category; a copy of a cancelled entry is as good. The copy
		 *	has a mark of its own: a copy that is sent twice is one
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *	@param		string		$draft				The mark of the copy
		 *	@param		bool			$known				Whether the division of the entry is one of the CRM at the time of the copy: a copy does not keep the key of a division that is gone
		 *
		 *	@return 	array											entry and replayed, or refused
		 */
		public static function duplicate( array &$appData, int $id, string $draft, bool $known ): array {

			return (array) Db::transaction( $appData, static function( \PDO $pdo ) use ( &$appData, $id, $draft, $known ): array {

				if( Wipe::unfinished( $appData ) === true )
					return self::refuse( 409, 'the test phase is not finished yet', 'crm_wipe_unfinished' );

				if( $draft !== '' && ( $found = Db::row( $appData, 'SELECT * FROM entries WHERE draft_mark = :mark', [ 'mark' => $draft ] ) ) !== null )
					return [ 'entry' => self::shape( $found ), 'replayed' => true ];

				$stored = self::get( $appData, $id );

				if( $stored === null )
					return self::refuse( 404, 'there is no such entry', 'crm_expenses_unknown', 'id' );

				$today = Clock::today();
				$fields = [ 'kind' => $stored['kind'], 'paid_on' => $today, 'receipt_date' => '', 'year' => (int) substr( $today, 0, 4 ), 'amount' => $stored['amount'], 'category' => $stored['category'], 'share' => Categories::of( $stored['category'] )['share'] ?? $stored['share'],
					'party' => $stored['party'], 'subject' => $stored['subject'], 'reference' => '', 'foreign_service' => $stored['foreign_service'], 'division' => $known === true ? $stored['division'] : '', 'note' => $stored['note'] ];

				return [ 'entry' => self::insert( $appData, $pdo, $fields, $draft ), 'replayed' => false ];
			} );
		}

		/**
		 *	The entries of a year, filtered, and what they sum to
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$filter				year, and where set kind, category, division ('' for none), state and q (the text searched in the name, the description, the reference and the number); read by filter()
		 *
		 *	@return 	array											rows (newest day first, then the newest entry) and sums
		 */
		public static function list( array &$appData, array $filter ): array {

			$where = [ 'year = :year' ];
			$params = [ 'year' => $filter['year'] ];

			// The names of the columns are the keys of this list: no text of the post is one of them
			foreach( [ 'kind', 'category', 'division', 'state' ] as $column )
				if( array_key_exists( $column, $filter ) === true ) {
					$where[] = $column. ' = :'. $column;
					$params[$column] = $filter[$column];
				}

			$rows = Db::rows( $appData, 'SELECT id, number, kind, paid_on, year, amount, category, share, party, subject, reference, division, state, version FROM entries WHERE '. implode( ' AND ', $where ). ' ORDER BY paid_on DESC, id DESC', $params );

			// The search is made here and not by LIKE of the database: the case of a letter beyond ASCII, and no sign of the text is a wildcard
			if( ( $filter['q'] ?? '' ) !== '' ) {

				$needle = mb_strtolower( $filter['q'] );
				$rows = array_values( array_filter( $rows, static fn( array $row ): bool => array_filter( [ $row['party'], $row['subject'], $row['reference'], $row['number'] ], static fn( string $text ): bool => str_contains( mb_strtolower( $text ), $needle ) ) !== [] ) );
			}

			$rows = array_map( static fn( array $row ): array => [ 'id' => (int) $row['id'], 'number' => $row['number'], 'kind' => $row['kind'], 'paid_on' => $row['paid_on'], 'year' => (int) $row['year'], 'amount' => (int) $row['amount'], 'category' => $row['category'],
				'share' => (int) $row['share'], 'party' => $row['party'], 'subject' => $row['subject'], 'division' => $row['division'], 'state' => $row['state'], 'version' => (int) $row['version'] ], $rows );

			return [ 'rows' => $rows, 'sums' => self::sums( $rows ) ];
		}

		/**
		 *	What entries sum to: the one place that counts. An entry counts where it is active and its category counts; it counts with the part of its amount that the share says, rounded for each entry (Money::share()) and then added -
		 *	a refund is a negative amount and takes from the sum. The count is the number of entries given, cancelled ones and ones that count for nothing included
		 *
		 *	@param		array 		$rows					Each with kind, amount, share, category and state
		 *
		 *	@return 	array											expenses and income (cents) and count
		 */
		public static function sums( array $rows ): array {

			$sums = [ 'expense' => 0, 'income' => 0 ];

			foreach( $rows as $row )
				if( $row['state'] === 'active' && ( Categories::of( (string) $row['category'] )['counts'] ?? false ) === true && array_key_exists( (string) $row['kind'], $sums ) === true )
					$sums[$row['kind']] += Money::share( (int) $row['amount'], (int) $row['share'] );

			return [ 'expenses' => $sums['expense'], 'income' => $sums['income'], 'count' => count( $rows ) ];
		}

		/**
		 *	What a name that is typed fills in: the category, the description, the division and the kind of the entry with the name that was used last, and the names that begin as the text does. Names are compared without the case of
		 *	letters, in PHP, so that the case of an umlaut does not matter; only entries of the package are read
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$party				What is typed, cut by trim()
		 *
		 *	@return 	array											match (category, subject, division, kind of the last entry of exactly this name; null for none) and names (up to 8, the one used last first)
		 */
		public static function suggest( array &$appData, string $party ): array {

			$answer = [ 'match' => null, 'names' => [] ];

			if( $party === '' || mb_strlen( $party ) > self::LENGTHS['party'] )
				return $answer;

			$needle = mb_strtolower( $party );
			$seen = [];

			foreach( Db::rows( $appData, 'SELECT party, kind, category, subject, division FROM entries WHERE party <> \'\' ORDER BY updated DESC, id DESC' ) as $row ) {

				$name = mb_strtolower( $row['party'] );

				if( $name === $needle && $answer['match'] === null )
					$answer['match'] = [ 'category' => $row['category'], 'subject' => $row['subject'], 'division' => $row['division'], 'kind' => $row['kind'] ];

				if( str_starts_with( $name, $needle ) === true && array_key_exists( $name, $seen ) === false && count( $answer['names'] ) < 8 ) {
					$seen[$name] = true;
					$answer['names'][] = $row['party'];
				}

				if( $answer['match'] !== null && count( $answer['names'] ) >= 8 )
					break;
			}

			return $answer;
		}

		/**
		 *	The years that have entries, newest first
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											Whole numbers
		 */
		public static function years( array &$appData ): array {

			return array_map( static fn( array $row ): int => (int) $row['year'], Db::rows( $appData, 'SELECT DISTINCT year FROM entries ORDER BY year DESC' ) );
		}

		/**
		 *	The categories used last for each kind: up to five, the one whose entry was written last first
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											kind => keys
		 */
		public static function recent( array &$appData ): array {

			$recent = [ 'expense' => [], 'income' => [] ];

			foreach( Db::rows( $appData, 'SELECT kind, category FROM entries GROUP BY kind, category ORDER BY MAX( updated ) DESC, MAX( id ) DESC' ) as $row )
				if( array_key_exists( $row['kind'], $recent ) === true && count( $recent[$row['kind']] ) < 5 )
					$recent[$row['kind']][] = $row['category'];

			return $recent;
		}

		/**
		 *	What a list is asked for, checked: the year (a whole number from 2000 to 2100) is needed; kind, category, state, division ('' is the entries with none) and q are used where they are there and are refused where they are no text or no
		 *	value of theirs - an empty choice is no "all" -; a field that is not there is no filter
		 *
		 *	@param		array 		$data
		 *
		 *	@return 	array											filter, or refused
		 */
		public static function filter( array $data ): array {

			$year = $data['year'] ?? null;

			if( ( is_int( $year ) === false && ( is_string( $year ) === false || preg_match( '/^\d{4}$/D', $year ) !== 1 ) ) || (int) $year < 2000 || (int) $year > 2100 )
				return self::refuse( 400, 'the year is none', 'crm_expenses_year', 'year' );

			$filter = [ 'year' => (int) $year ];

			foreach( [ 'kind' => Categories::KINDS, 'state' => [ 'active', 'void' ] ] as $name => $values )
				if( array_key_exists( $name, $data ) === true ) {

					if( is_string( $data[$name] ) === false || in_array( $data[$name], $values, true ) === false )
						return self::refuse( 400, 'the filter is none', 'crm_expenses_filter', $name );

					$filter[$name] = $data[$name];
				}

			if( array_key_exists( 'category', $data ) === true ) {

				if( is_string( $data['category'] ) === false || Categories::of( $data['category'] ) === null )
					return self::refuse( 400, 'the filter is none', 'crm_expenses_filter', 'category' );

				$filter['category'] = $data['category'];
			}

			if( array_key_exists( 'division', $data ) === true ) {

				if( is_string( $data['division'] ) === false || mb_strlen( $data['division'] ) > 100 )
					return self::refuse( 400, 'the filter is none', 'crm_expenses_filter', 'division' );

				$filter['division'] = $data['division'];
			}

			if( array_key_exists( 'q', $data ) === true ) {

				if( is_string( $data['q'] ) === false || mb_check_encoding( $data['q'], 'UTF-8' ) === false || mb_strlen( $data['q'] ) > 200 )
					return self::refuse( 400, 'the filter is none', 'crm_expenses_filter', 'q' );

				$filter['q'] = trim( $data['q'] );
			}

			return [ 'filter' => $filter ];
		}

		/**
		 *	The refusal for an entry that is not there, for one that is cancelled where it may not be, and for a version that is not the stored one
		 *
		 *	@param		array|null	$stored
		 *	@param		int				$version
		 *	@param		bool			$live					A cancelled entry is refused too
		 *
		 *	@return 	array|null								null where the entry is there, not refused for its state and at the version that was named
		 */
		private static function standing( ?array $stored, int $version, bool $live ): ?array {

			if( $stored === null )
				return self::refuse( 404, 'there is no such entry', 'crm_expenses_unknown', 'id' );

			if( $live === true && $stored['state'] === 'void' )
				return self::refuse( 409, 'the entry is cancelled', 'crm_expenses_void' );

			return $stored['version'] === $version ? null : self::refuse( 409, 'the entry was changed', 'crm_expenses_changed' ) + [ 'entry' => $stored ];
		}

		/**
		 *	Write the row of a new entry: the number is drawn here, after every check and in the transaction of the caller
		 *
		 *	@param		array 		&$appData
		 *	@param		\PDO			$pdo
		 *	@param		array 		$fields
		 *	@param		string		$draft
		 *
		 *	@return 	array											The entry
		 */
		private static function insert( array &$appData, \PDO $pdo, array $fields, string $draft ): array {

			$number = sprintf( 'B%04d-%04d', $fields['year'], Sequences::next( $appData, $pdo, 'expense-entry', $fields['year'] ) );
			$time = Clock::now();

			Db::exec( $appData, 'INSERT INTO entries ( kind, number, paid_on, receipt_date, year, amount, category, share, party, subject, reference, foreign_service, division, note, state, version, draft_mark, created, updated )
				VALUES ( :kind, :number, :paid_on, :receipt_date, :year, :amount, :category, :share, :party, :subject, :reference, :foreign_service, :division, :note, \'active\', 1, :draft, :time, :time )', $fields + [ 'number' => $number, 'draft' => $draft, 'time' => $time ] );

			return (array) self::get( $appData, (int) $pdo->lastInsertId() );
		}

		/**
		 *	A day of the calendar as Y-m-d, from the first of the year 2000 to tomorrow of the clock
		 *
		 *	@param		mixed			$value
		 *
		 *	@return 	string|null								null for anything else
		 */
		private static function day( mixed $value ): ?string {

			if( is_string( $value ) === false || preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $found ) !== 1 || checkdate( (int) $found[2], (int) $found[3], (int) $found[1] ) === false )
				return null;

			return $value >= self::FIRST && $value <= Clock::after( Clock::today(), 1 ) ? $value : null;
		}

		/**
		 *	The tax year of a save: '' is the year of the day of the payment, a year is that year or one before or after it; where the field is not there it is the year the entry has, or the year of the day
		 *
		 *	@param		array 		$data
		 *	@param		string		$paid					Y-m-d
		 *	@param		array|null	$stored
		 *
		 *	@return 	int|null									null for a year that is none
		 */
		private static function year( array $data, string $paid, ?array $stored ): ?int {

			$base = (int) substr( $paid, 0, 4 );
			$year = array_key_exists( 'year', $data ) === true ? $data['year'] : ( $stored === null ? '' : $stored['year'] );

			if( $year === '' )
				return $base;

			if( is_string( $year ) === true && preg_match( '/^\d{4}$/D', $year ) === 1 )
				$year = (int) $year;

			return is_int( $year ) === true && abs( $year - $base ) <= 1 ? $year : null;
		}

		/**
		 *	A text of a field: cut by trim(), valid UTF-8, no control character - a note may have line feeds, and a line break of another kind is one -, at most $max characters
		 *
		 *	@param		mixed			$value
		 *	@param		int				$max
		 *	@param		bool			$lines				Line feeds are allowed
		 *
		 *	@return 	string|null								null for anything else
		 */
		private static function text( mixed $value, int $max, bool $lines ): ?string {

			if( is_string( $value ) === false || mb_check_encoding( $value, 'UTF-8' ) === false )
				return null;

			$text = trim( $lines === true ? str_replace( [ "\r\n", "\r" ], "\n", $value ) : $value );

			if( preg_match( $lines === true ? '/[^\P{Cc}\n]/u' : '/\p{Cc}/u', $text ) === 1 || mb_strlen( $text ) > $max )
				return null;

			return $text;
		}

		/**
		 *	A refusal of an action
		 *
		 *	@param		int				$status
		 *	@param		string		$error				The sentence for a developer
		 *	@param		string		$code
		 *	@param		string		$field
		 *	@param		array 		$params
		 *
		 *	@return 	array											refused
		 */
		private static function refuse( int $status, string $error, string $code, string $field = '', array $params = [] ): array {

			return [ 'refused' => [ 'status' => $status, 'error' => $error, 'code' => $code, 'field' => $field, 'params' => $params ] ];
		}
	}
}

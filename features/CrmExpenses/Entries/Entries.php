<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExpenses {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Divisions;
	use Nino\Modules\Crm\Sequences;
	use Nino\Modules\Crm\Wipe;

	/**
	 *	Entries		The entries of the package, one expense or one income each: what a post is checked for (read()), how an entry is made, changed, deleted or cancelled, brought back and copied, how a file is added to it and taken from it, the list of a year with
	 *						the filters and the sums (which Ledger counts), and the suggestions for a name. Nothing here knows a request: a refusal is an array under the key refused (status, error, code, field, params) that the actions of Api answer, and what a method makes is
	 *						an array with the entry (shape()) under the key entry.
	 *
	 *						The number of an entry is 'B<year>-<4 digits>', drawn from the sequences of the core (category expense-entry) for the tax year of the entry, inside the transaction that inserts it and after every check: a post that is refused draws none,
	 *						and a transaction that is rolled back gives its number back. A number is a name and no date: it stays when the year of the entry changes. A row that is deleted for good leaves a gap, which no counter fills - an entry
	 *						is no running invoice.
	 *
	 *						Concurrency. Every write is one transaction that holds the write lock from its first statement (Db::transaction()) and asks inside it what decides: that no run of the test phase is open, that the mark of a draft is not
	 *						there, that the entry is there, in which state and at which version, whether a handover of its year came after it, how many files it has. The orders two writes can meet are the orders of the transaction, and each answer is
	 *						true of one of them: two saves of one mark are one after the other and the second finds the row of the first (replayed) and draws no number; two changes that name one version are one after the other and the second
	 *						names an old version (409 changed, with the stored entry); a change and a delete are one after the other and the one that follows answers 404 or 409; a change of the tax year and a handover of that year are one after the other, and the change that follows the handover is refused (409 year_handed_over), so that no entry leaves the year a handover covers and takes its cover away from the delete; a delete and the test phase are one after the other and the delete after
	 *						the test phase answers 404; a delete takes the rows of the files and the entry in the one transaction and the files after the commit; a file that is added or taken is one write of the entry and moves its version, so that the window that read the entry before it names an old version. The key of a division is checked before the transaction, so that a division that is deleted between the check and the insert leaves an entry that names a key which no division has: it is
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
		 *	@return 	array|null								The entry with its files (id, type, bytes and name of each); null where there is none
		 */
		public static function get( array &$appData, int $id ): ?array {

			$row = Db::row( $appData, 'SELECT * FROM entries WHERE id = :id', [ 'id' => $id ] );

			return $row === null ? null : self::shape( $row ) + [ 'files' => Receipts::listOf( $appData, $id ) ];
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
					return [ 'entry' => (array) self::get( $appData, (int) $found['id'] ), 'replayed' => true ];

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
		 *	@return 	array											entry, or refused: 404 for an entry that is not there, 409 void for a cancelled one, 409 changed - with the stored entry - for a version that is not the stored one, 409 year_handed_over for a change of the tax year of an entry that a handover covers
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

				// The tax year of an entry that a handover covers stays: the handover is what the adviser was given for that year, and an entry that moves to another year takes the cover with it (handedOver() asks the year the entry has). The year is
				// read from the post by read() - an empty year with another day of the payment moves it as well - and the question is asked in this transaction, before the write
				if( $fields['year'] !== $stored['year'] && self::handedOver( $appData, $stored ) === true )
					return self::refuse( 409, 'the year of the entry was handed over', 'crm_expenses_year_handed_over', 'year' );

				// A key that the entry has is allowed while it is not changed, also where its division was deleted
				if( $fields['division'] !== '' && $fields['division'] !== $stored['division'] && $known === false )
					return self::refuse( 400, 'the division is none', 'crm_expenses_division', 'division' );

				$changed = Db::exec( $appData, 'UPDATE entries SET kind = :kind, paid_on = :paid_on, receipt_date = :receipt_date, year = :year, amount = :amount, category = :category, share = :share, party = :party, subject = :subject, reference = :reference,
					foreign_service = :foreign_service, division = :division, note = :note, version = version + 1, updated = :updated WHERE id = :id AND version = :version', $fields + [ 'updated' => Clock::now(), 'id' => $id, 'version' => $version ] );

				return $changed === 1 ? [ 'entry' => self::get( $appData, $id ) ] : self::standing( self::get( $appData, $id ), $version, true ) ?? self::refuse( 409, 'the entry was changed', 'crm_expenses_changed' );
			} );
		}

		/**
		 *	Delete an entry - for good, with its files, or, where a handover of its year came after it was made, cancel it: it stays with its files and counts for nothing
		 *
		 *	The rows of the files go first and the entry after them, in the transaction; the files themselves are taken after the commit by the caller (Receipts::drop()), from the paths that are answered here. A process that dies between the two leaves files
		 *	that no row names, which the files of the test phase and the status of the package list; a row never outlives its file by it
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *	@param		int				$version
		 *
		 *	@return 	array											entry and voided (true), or id, number, paths (of the files of the rows that were deleted) and deleted (true), or refused
		 */
		public static function remove( array &$appData, int $id, int $version ): array {

			return (array) Db::transaction( $appData, static function() use ( &$appData, $id, $version ): array {

				if( Wipe::unfinished( $appData ) === true )
					return self::refuse( 409, 'the test phase is not finished yet', 'crm_wipe_unfinished' );

				$stored = self::get( $appData, $id );
				$refused = self::standing( $stored, $version, true );

				if( $refused !== null )
					return $refused;

				if( self::handedOver( $appData, $stored ) === true ) {

					Db::exec( $appData, 'UPDATE entries SET state = \'void\', version = version + 1, updated = :updated WHERE id = :id AND version = :version', [ 'updated' => Clock::now(), 'id' => $id, 'version' => $version ] );

					return [ 'entry' => self::get( $appData, $id ), 'voided' => true ];
				}

				$paths = array_column( Db::rows( $appData, 'SELECT path FROM entry_files WHERE entry_id = :id', [ 'id' => $id ] ), 'path' );

				Db::exec( $appData, 'DELETE FROM entry_files WHERE entry_id = :id', [ 'id' => $id ] );
				Db::exec( $appData, 'DELETE FROM entries WHERE id = :id AND version = :version', [ 'id' => $id, 'version' => $version ] );

				return [ 'id' => $id, 'number' => $stored['number'], 'paths' => $paths, 'deleted' => true ];
			} );
		}

		/**
		 *	Add a file to an entry: the row, and the version of the entry one more. The file was written under a pending name before the transaction (Receipts::stage()); it gets its name when the caller has the answer (Receipts::publish())
		 *
		 *	The orders it can meet: two files added at once to one entry are one after the other, and the second sees the version of the first (409 changed) or, where it names that version, the count - at most Receipts::MAX rows -, so that no
		 *	sixth row and no two rows with one path are made; a file added and a delete of the entry are one after the other and the one that follows answers 404; a file added after a handover of the year is allowed, as a change is. A transaction that
		 *	is refused or fails leaves the pending file, which the caller deletes
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *	@param		int				$version			The version the window read
		 *	@param		array 		$staged				What Receipts::stage() answered, with type (what Receipts::kind() found), name (Receipts::name()), year and number (of the entry at the time of staging)
		 *
		 *	@return 	array											entry (with its files), file and path, or refused: 404 for an entry that is not there, 409 void, 409 changed - with the stored entry - and 409 file limit
		 */
		public static function addFile( array &$appData, int $id, int $version, array $staged ): array {

			return (array) Db::transaction( $appData, static function( \PDO $pdo ) use ( &$appData, $id, $version, $staged ): array {

				if( Wipe::unfinished( $appData ) === true )
					return self::refuse( 409, 'the test phase is not finished yet', 'crm_wipe_unfinished' );

				$stored = self::get( $appData, $id );
				$refused = self::standing( $stored, $version, true );

				if( $refused !== null )
					return $refused;

				$paths = array_column( Db::rows( $appData, 'SELECT path FROM entry_files WHERE entry_id = :id', [ 'id' => $id ] ), 'path' );

				if( count( $paths ) >= Receipts::MAX )
					return self::refuse( 409, 'the entry has all the files it may have', 'crm_expenses_file_limit', 'file', [ Receipts::MAX ] );

				$path = Receipts::free( $appData, $staged['year'], $stored['number'], $staged['type'], $paths );

				if( $path === '' )
					return self::refuse( 500, 'the file could not be given a name', 'crm_expenses_file_write', 'file' );

				$time = Clock::now();

				Db::exec( $appData, 'INSERT INTO entry_files ( entry_id, path, sha256, bytes, type, name, created ) VALUES ( :entry, :path, :sha256, :bytes, :type, :name, :created )',
					[ 'entry' => $id, 'path' => $path, 'sha256' => $staged['sha256'], 'bytes' => $staged['bytes'], 'type' => $staged['type'], 'name' => $staged['name'], 'created' => $time ] );

				$file = (int) $pdo->lastInsertId();

				Db::exec( $appData, 'UPDATE entries SET version = version + 1, updated = :updated WHERE id = :id AND version = :version', [ 'updated' => $time, 'id' => $id, 'version' => $version ] );

				// Under the write lock: what no row waits for and is old enough goes
				Receipts::purge( $appData );

				return [ 'entry' => self::get( $appData, $id ), 'file' => [ 'id' => $file, 'type' => $staged['type'], 'bytes' => $staged['bytes'], 'name' => $staged['name'] ], 'path' => $path ];
			} );
		}

		/**
		 *	Take a file from an entry: the row goes and the version of the entry is one more. The file itself is deleted by the caller after the commit (Receipts::drop()). Where a handover of the year came after the entry was made the file stays: it is
		 *	what the tax adviser was handed, and the answer is 409 handed_over
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *	@param		int				$file					The id of the row of the file
		 *	@param		int				$version
		 *
		 *	@return 	array											entry (with its files) and path, or refused: 404 for an entry or a file of it that is not there, 409 void, changed and handed_over
		 */
		public static function removeFile( array &$appData, int $id, int $file, int $version ): array {

			return (array) Db::transaction( $appData, static function() use ( &$appData, $id, $file, $version ): array {

				if( Wipe::unfinished( $appData ) === true )
					return self::refuse( 409, 'the test phase is not finished yet', 'crm_wipe_unfinished' );

				$stored = self::get( $appData, $id );
				$refused = self::standing( $stored, $version, true );

				if( $refused !== null )
					return $refused;

				if( self::handedOver( $appData, $stored ) === true )
					return self::refuse( 409, 'the year of the entry was handed over', 'crm_expenses_handed_over', 'file' );

				$row = Db::row( $appData, 'SELECT path FROM entry_files WHERE id = :file AND entry_id = :id', [ 'file' => $file, 'id' => $id ] );

				if( $row === null )
					return self::refuse( 404, 'there is no such file', 'crm_expenses_file_unknown', 'file' );

				Db::exec( $appData, 'DELETE FROM entry_files WHERE id = :file AND entry_id = :id', [ 'file' => $file, 'id' => $id ] );
				Db::exec( $appData, 'UPDATE entries SET version = version + 1, updated = :updated WHERE id = :id AND version = :version', [ 'updated' => Clock::now(), 'id' => $id, 'version' => $version ] );

				return [ 'entry' => self::get( $appData, $id ), 'path' => (string) $row['path'] ];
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
					return [ 'entry' => (array) self::get( $appData, (int) $found['id'] ), 'replayed' => true ];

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
		 *	@param		array 		$filter				year, and where set kind, category, division ('' for none), state, files ('none': the entries whose category expects a file and that have none), since ('any': the entries that stand as new, changed or cancelled against the latest handover of the year) and q (the text searched in the name, the description, the reference and the number); read by filter()
		 *
		 *	@return 	array											rows (newest day first, then the newest entry; each with files, how many it has, and since, where it stands against the latest handover of the year, as Ledger::since() says) and sums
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

			// Only the entries whose category expects a file and that have none: the keys are the ones of the list of the code, bound as values
			if( ( $filter['files'] ?? '' ) === 'none' ) {

				$keys = [];

				foreach( Categories::expecting() as $at => $key ) {
					$keys[] = ':expecting'. $at;
					$params['expecting'. $at] = $key;
				}

				$where[] = 'category IN ( '. implode( ', ', $keys ). ' )';
				$where[] = 'NOT EXISTS ( SELECT 1 FROM entry_files WHERE entry_files.entry_id = entries.id )';
			}

			$rows = Db::rows( $appData, 'SELECT id, number, kind, paid_on, year, amount, category, share, party, subject, reference, division, state, version, created, updated, ( SELECT COUNT(*) FROM entry_files WHERE entry_files.entry_id = entries.id ) AS files FROM entries WHERE '. implode( ' AND ', $where ). ' ORDER BY paid_on DESC, id DESC', $params );

			// The search is made here and not by LIKE of the database: the case of a letter beyond ASCII, and no sign of the text is a wildcard
			if( ( $filter['q'] ?? '' ) !== '' ) {

				$needle = mb_strtolower( $filter['q'] );
				$rows = array_values( array_filter( $rows, static fn( array $row ): bool => array_filter( [ $row['party'], $row['subject'], $row['reference'], $row['number'] ], static fn( string $text ): bool => str_contains( mb_strtolower( $text ), $needle ) ) !== [] ) );
			}

			// Against the latest handover of the year the list is of: the same word of the ledger for a row as for the year
			$handover = Ledger::handover( $appData, $filter['year'] );

			if( ( $filter['since'] ?? '' ) === 'any' )
				$rows = array_values( array_filter( $rows, static fn( array $row ): bool => Ledger::since( $row, $handover ) !== '' ) );

			$rows = array_map( static fn( array $row ): array => [ 'id' => (int) $row['id'], 'number' => $row['number'], 'kind' => $row['kind'], 'paid_on' => $row['paid_on'], 'year' => (int) $row['year'], 'amount' => (int) $row['amount'], 'category' => $row['category'],
				'share' => (int) $row['share'], 'party' => $row['party'], 'subject' => $row['subject'], 'division' => $row['division'], 'state' => $row['state'], 'version' => (int) $row['version'], 'files' => (int) $row['files'], 'since' => Ledger::since( $row, $handover ) ], $rows );

			return [ 'rows' => $rows, 'sums' => Ledger::sums( $rows ) ];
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
		 *	The tax year a request names: a whole number from 2000 to 2100, as a number or as four digits
		 *
		 *	@param		array 		$data
		 *
		 *	@return 	array											year, or refused: 400 crm_expenses_year
		 */
		public static function taxYear( array $data ): array {

			$year = $data['year'] ?? null;

			if( ( is_int( $year ) === false && ( is_string( $year ) === false || preg_match( '/^\d{4}$/D', $year ) !== 1 ) ) || (int) $year < 2000 || (int) $year > 2100 )
				return self::refuse( 400, 'the year is none', 'crm_expenses_year', 'year' );

			return [ 'year' => (int) $year ];
		}

		/**
		 *	What a list is asked for, checked: the year (a whole number from 2000 to 2100) is needed; kind, category, state, files ('none' is the only value), since ('any' is the only value), division ('' is the entries with none) and q are used where they are there and are refused where they are no text or no
		 *	value of theirs - an empty choice is no "all" -; a field that is not there is no filter
		 *
		 *	@param		array 		$data
		 *
		 *	@return 	array											filter, or refused
		 */
		public static function filter( array $data ): array {

			$asked = self::taxYear( $data );

			if( array_key_exists( 'refused', $asked ) === true )
				return $asked;

			$filter = [ 'year' => $asked['year'] ];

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

			if( array_key_exists( 'files', $data ) === true ) {

				if( $data['files'] !== 'none' )
					return self::refuse( 400, 'the filter is none', 'crm_expenses_filter', 'files' );

				$filter['files'] = 'none';
			}

			if( array_key_exists( 'since', $data ) === true ) {

				if( $data['since'] !== 'any' )
					return self::refuse( 400, 'the filter is none', 'crm_expenses_filter', 'since' );

				$filter['since'] = 'any';
			}

			if( array_key_exists( 'q', $data ) === true ) {

				if( is_string( $data['q'] ) === false || mb_check_encoding( $data['q'], 'UTF-8' ) === false || mb_strlen( $data['q'] ) > 200 )
					return self::refuse( 400, 'the filter is none', 'crm_expenses_filter', 'q' );

				$filter['q'] = trim( $data['q'] );
			}

			return [ 'filter' => $filter ];
		}

		/**
		 *	Whether a handover of the year of an entry came after the entry was made: the entry is then deleted by no one, and its files stay
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$stored				The entry
		 *
		 *	@return 	bool
		 */
		private static function handedOver( array &$appData, array $stored ): bool {

			return Db::row( $appData, 'SELECT id FROM handovers WHERE year = :year AND at >= :created LIMIT 1', [ 'year' => $stored['year'], 'created' => $stored['created'] ] ) !== null;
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

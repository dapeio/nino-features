<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExpenses {

	use Nino\Modules\Crm\Values;

	/**
	 *	Api		The actions of the entries behind the endpoint of the CRM (/crm/api):
	 *
	 *						crm-expenses/list				the entries of a year (year), with the filters kind, category, division ('' is the entries with none), state, files ('none'), since ('any': the entries that stand as new, changed or cancelled against the latest handover of the year) and q (a text searched in the name, the description, the reference and the number, without
	 *																		the case of letters); rows (id, number, kind, paid_on, year, amount, category, share, party, subject, division, state, version, files, since, the newest day first) and sums (expenses, income, count - Ledger::sums(), over the rows the filters keep). It only reads
	 *						crm-expenses/get				one entry (id) with all its fields and its version. It only reads
	 *						crm-expenses/save				make an entry - kind, paid_on, amount (a text), category and subject, and any of receipt_date, year, party, reference, foreign_service, division and note, with the mark of the draft (mark: 32 hexadecimal
	 *																		digits the page makes for each new entry) - or change one (id and the version that was read, with the same fields). A mark that was saved before answers that entry (replayed) and makes no second one, and
	 *																		draws no number. The answer is the entry
	 *						crm-expenses/delete			delete an entry (id, version) for good (deleted), with its files, or cancel it where a handover of its year came after it was made (voided, with the entry): its files stay then
	 *						crm-expenses/restore		bring a cancelled entry back (id, version)
	 *						crm-expenses/duplicate	copy an entry (id) as a new one, paid today, with a mark of its own (mark)
	 *						crm-expenses/suggest		what a name (party) that is typed fills in, and the names that begin so (Entries::suggest()). It only reads
	 *						crm-expenses/file-add		add a file to an entry: a multipart post whose fields are action and data (id, version) and whose part file is the file. What the file is, is read from its bytes (PDF, JPEG, PNG or an XML invoice,
	 *																		Receipts::kind()), never from its name or the type the browser gave; an entry has at most five. The answer is the entry, with the version one more and its files, and the file (id, type, bytes, name)
	 *						crm-expenses/file-remove	take a file from an entry (id, file, version). Where a handover of the year came after the entry was made the file stays and the answer is 409 crm_expenses_handed_over. The answer is the entry
	 *						crm-expenses/year				the figures of a tax year (year) as Ledger::figures() has them: the income and the expenses by category, the result, the invoices of the CRM (null where the documents are off), the notes (what has no attachment, what was bought from abroad,
	 *																		the assets, the entries counted in another year than they were paid in, the credit notes) with the numbers of the entries, the latest handover and how many entries are new, changed or cancelled since it. No line of an entry is in it. It only reads
	 *						crm-expenses/handover		hand a tax year over (year): one row of the handovers with the time of the clock, the account, the number of the entries and the income and the expenses of the ledger of that moment (Handovers::make()). It is never taken back. The answer is the row (handover)
	 *
	 *						The guard of every action, those that read among them, is Values::permit() twice: the permission of the CRM, then the permission of the panel of this package (CrmExpenses::PERM) - the entries are the finances of the owner. An account
	 *						with one and not the other is refused with 403 not_allowed before the post is read. Every field is checked before it is used and a refusal is a code and a status, never a partial save: crm_expenses_format (400, a
	 *						mark, a version or a field that is none), crm_expenses_id (400), crm_expenses_missing, crm_expenses_kind, crm_expenses_paid_on, crm_expenses_receipt_date, crm_expenses_year, crm_expenses_amount,
	 *						crm_expenses_category, crm_expenses_text, crm_expenses_foreign_service, crm_expenses_division and crm_expenses_filter (400, with the field), crm_expenses_unknown (404, no such entry), crm_expenses_changed (409, the version is not
	 *						the stored one: the answer has the stored entry), crm_expenses_void (409, the entry is cancelled), crm_expenses_active (409, the entry is not cancelled), crm_expenses_file_limit (409, the entry has five files), crm_expenses_handed_over (409, a file of a handed over entry is not taken), crm_expenses_year_handed_over (409, with the field year: the tax year of an entry that a handover covers is not changed), crm_expenses_handover_future and crm_expenses_handover_empty (409, with the field year: the year lies after the one of the clock; the year has no entry and no invoice),
	 *						crm_expenses_file_unknown (404, no such file of the entry), crm_expenses_file_type, crm_expenses_file_xml and crm_expenses_file_pixels (400, with the field file: the bytes are none of the four types,
	 *						an XML file is not one the package takes, a picture has more pixels than the server decodes), crm_expenses_file_too_large (413, more bytes than the server takes), crm_expenses_file_write (500, the file could not be written),
	 *						the codes of \Nino\Admin\Admin::uploadError() for an upload that did not arrive, and crm_wipe_unfinished (409, a run of the test phase is not finished: nothing is written then). The orders two writes can meet are in the class Entries.
	 *
	 *	@package						Dape/Nino
	 */
	class Api {

		/**	The key of the package: the actions are named by it	*/
		public const string KEY = 'crm-expenses';

		/**
		 *	@return 	array											action => [ class, method ]
		 */
		public static function actions(): array {

			return [
				self::KEY. '/list' => [ self::class, 'apiList' ],
				self::KEY. '/get' => [ self::class, 'apiGet' ],
				self::KEY. '/save' => [ self::class, 'apiSave' ],
				self::KEY. '/delete' => [ self::class, 'apiDelete' ],
				self::KEY. '/restore' => [ self::class, 'apiRestore' ],
				self::KEY. '/duplicate' => [ self::class, 'apiDuplicate' ],
				self::KEY. '/suggest' => [ self::class, 'apiSuggest' ],
				self::KEY. '/file-add' => [ self::class, 'apiFileAdd' ],
				self::KEY. '/file-remove' => [ self::class, 'apiFileRemove' ],
				self::KEY. '/year' => [ self::class, 'apiYear' ],
				self::KEY. '/handover' => [ self::class, 'apiHandover' ],
			];
		}

		/**
		 *	@return 	array											The actions that take a file: the endpoint reads their post as multipart
		 */
		public static function files(): array {

			return [ self::KEY. '/file-add' ];
		}

		/**
		 *	@return 	array											The actions that only read
		 */
		public static function reads(): array {

			return [ self::KEY. '/list', self::KEY. '/get', self::KEY. '/suggest', self::KEY. '/year' ];
		}

		/**
		 *	The entries of a year
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiList( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request ) === false )
				return;

			$read = Entries::filter( Values::posted() );

			if( array_key_exists( 'refused', $read ) === true ) {
				self::refused( $request, $read );
				return;
			}

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $read ): void {

				\Nino\Http::ok( $request, Entries::list( $appData, $read['filter'] ) );
			}, true );
		}

		/**
		 *	One entry: id
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiGet( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request ) === false )
				return;

			$id = \Nino\Modules\Crm\Api::id( $request, Values::posted(), 'crm_expenses_id' );

			if( $id === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $id ): void {

				$entry = Entries::get( $appData, $id );

				if( $entry === null ) {
					\Nino\Http::fail( $request, 404, 'there is no such entry', 'crm_expenses_unknown', [], 'id' );
					return;
				}

				\Nino\Http::ok( $request, [ 'entry' => $entry ] );
			}, true );
		}

		/**
		 *	Make an entry or change one
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiSave( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request ) === false )
				return;

			$data = Values::posted();
			$id = null;
			$version = null;
			$mark = '';
			$read = [];

			if( array_key_exists( 'id', $data ) === true && $data['id'] !== null ) {

				$id = \Nino\Modules\Crm\Api::id( $request, $data, 'crm_expenses_id' );
				$version = $id === null ? null : self::version( $request, $data );

				if( $id === null || $version === null )
					return;
			}
			else {

				$mark = self::mark( $request, $data );

				if( $mark === null )
					return;

				$read = Entries::read( $data, null );

				if( array_key_exists( 'refused', $read ) === true ) {
					self::refused( $request, $read );
					return;
				}
			}

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $data, $id, $version, $mark, $read ): void {

				$known = Entries::division( $appData, $data );

				if( $id === null )
					$made = Entries::create( $appData, $read['fields'], self::key( $appData, $read['fields']['kind'], $mark ), $known );
				else
					$made = Entries::change( $appData, $id, $version, $data, $known );

				if( array_key_exists( 'refused', $made ) === true ) {
					self::refused( $request, $made );
					return;
				}

				if( ( $made['replayed'] ?? false ) === false )
					\Nino\Modules\Crm\Api::made( $appData, ( $id === null ? 'Added ' : 'Changed ' ). $made['entry']['kind']. ' entry '. $made['entry']['number'] );

				\Nino\Http::ok( $request, [ 'entry' => $made['entry'] ] + ( $id === null ? [ 'created' => ( $made['replayed'] ?? false ) === false ] : [] ) + ( ( $made['replayed'] ?? false ) === true ? [ 'replayed' => true ] : [] ) );
			} );
		}

		/**
		 *	Delete an entry or cancel it: id and version
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiDelete( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request ) === false )
				return;

			$data = Values::posted();
			$id = \Nino\Modules\Crm\Api::id( $request, $data, 'crm_expenses_id' );
			$version = $id === null ? null : self::version( $request, $data );

			if( $id === null || $version === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $id, $version ): void {

				$made = Entries::remove( $appData, $id, $version );

				if( array_key_exists( 'refused', $made ) === true ) {
					self::refused( $request, $made );
					return;
				}

				if( array_key_exists( 'voided', $made ) === true ) {
					\Nino\Modules\Crm\Api::made( $appData, 'Cancelled '. $made['entry']['kind']. ' entry '. $made['entry']['number'] );
					\Nino\Http::ok( $request, [ 'voided' => true, 'entry' => $made['entry'] ] );
					return;
				}

				// The rows are gone and committed: the files are deleted after them
				Receipts::drop( $appData, $made['paths'] );

				\Nino\Modules\Crm\Api::made( $appData, 'Deleted entry '. $made['number'] );
				\Nino\Http::ok( $request, [ 'deleted' => true, 'id' => $id ] );
			} );
		}

		/**
		 *	Bring a cancelled entry back: id and version
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiRestore( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request ) === false )
				return;

			$data = Values::posted();
			$id = \Nino\Modules\Crm\Api::id( $request, $data, 'crm_expenses_id' );
			$version = $id === null ? null : self::version( $request, $data );

			if( $id === null || $version === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $id, $version ): void {

				$made = Entries::restore( $appData, $id, $version );

				if( array_key_exists( 'refused', $made ) === true ) {
					self::refused( $request, $made );
					return;
				}

				\Nino\Modules\Crm\Api::made( $appData, 'Restored '. $made['entry']['kind']. ' entry '. $made['entry']['number'] );
				\Nino\Http::ok( $request, [ 'entry' => $made['entry'] ] );
			} );
		}

		/**
		 *	Copy an entry: id and the mark of the copy
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiDuplicate( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request ) === false )
				return;

			$data = Values::posted();
			$id = \Nino\Modules\Crm\Api::id( $request, $data, 'crm_expenses_id' );
			$mark = $id === null ? null : self::mark( $request, $data );

			if( $id === null || $mark === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $id, $mark ): void {

				$stored = Entries::get( $appData, $id );

				if( $stored === null ) {
					\Nino\Http::fail( $request, 404, 'there is no such entry', 'crm_expenses_unknown', [], 'id' );
					return;
				}

				$known = Entries::division( $appData, [ 'division' => $stored['division'] ] );
				$made = Entries::duplicate( $appData, $id, self::key( $appData, $stored['kind'], $mark ), $known );

				if( array_key_exists( 'refused', $made ) === true ) {
					self::refused( $request, $made );
					return;
				}

				if( $made['replayed'] === false )
					\Nino\Modules\Crm\Api::made( $appData, 'Added '. $made['entry']['kind']. ' entry '. $made['entry']['number']. ' as a copy of '. $stored['number'] );

				\Nino\Http::ok( $request, [ 'entry' => $made['entry'], 'created' => $made['replayed'] === false ] + ( $made['replayed'] === true ? [ 'replayed' => true ] : [] ) );
			} );
		}

		/**
		 *	Add a file to an entry: id and version as fields of a multipart post, the file as its part file
		 *
		 *	Order: every check of the post and of the bytes first, with nothing written; the file is written under a pending name; the row and the version in one transaction; the name of the file once the transaction is committed. A refusal
		 *	and a failure leave no row and take the pending file away. A name that could not be given (the disk, a file system without hard links) is a warning and the answer is the same as for a file that has its name: the row stands, and the
		 *	route gives the file its name at the first request that finds it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiFileAdd( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request ) === false )
				return;

			$data = Values::posted();
			$id = \Nino\Modules\Crm\Api::id( $request, $data, 'crm_expenses_id' );
			$version = $id === null ? null : self::version( $request, $data );

			if( $id === null || $version === null )
				return;

			$failure = \Nino\Admin\Admin::uploadError( $_FILES['file'] ?? null );

			if( $failure !== null ) {
				\Nino\Http::fail( $request, $failure['status'], $failure['error'], $failure['code'], $failure['params'], 'file' );
				return;
			}

			// The bytes come from the file PHP stored, never from a name the browser gave
			$tmp = $_FILES['file']['tmp_name'] ?? null;
			$size = is_string( $tmp ) === true && str_contains( $tmp, "\0" ) === false && is_file( $tmp ) === true ? @filesize( $tmp ) : false;

			if( $size === false || $size === 0 ) {
				\Nino\Http::fail( $request, 400, 'no file uploaded', 'upload_missing', [], 'file' );
				return;
			}

			$limit = \Nino\Images::limits()['bytes'];

			if( $size > $limit ) {
				\Nino\Http::fail( $request, 413, 'the file is larger than the package takes', 'crm_expenses_file_too_large', [ \Nino\Images::megabytes( $limit ) ], 'file' );
				return;
			}

			$kind = Receipts::kind( (string) $tmp );

			if( array_key_exists( 'refused', $kind ) === true ) {
				self::refused( $request, $kind );
				return;
			}

			$name = Receipts::name( $_FILES['file']['name'] ?? '' );

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $id, $version, $tmp, $kind, $name ): void {

				$entry = Entries::get( $appData, $id );

				if( $entry === null ) {
					\Nino\Http::fail( $request, 404, 'there is no such entry', 'crm_expenses_unknown', [], 'id' );
					return;
				}

				if( $entry['state'] === 'void' ) {
					\Nino\Http::fail( $request, 409, 'the entry is cancelled', 'crm_expenses_void' );
					return;
				}

				$staged = Receipts::stage( $appData, (string) $tmp, $entry['year'], $entry['number'] );

				if( $staged === null ) {
					\Nino\Http::fail( $request, 500, 'the file could not be written', 'crm_expenses_file_write', [], 'file' );
					return;
				}

				$made = [];

				try {
					$made = Entries::addFile( $appData, $id, $version, $staged + [ 'type' => $kind['type'], 'name' => $name, 'year' => $entry['year'], 'number' => $entry['number'] ] );
				}
				finally {

					// A pending file that no row was made for is deleted - also where the lock was not got
					if( array_key_exists( 'path', $made ) === false )
						@unlink( $staged['pending'] );
				}

				if( array_key_exists( 'refused', $made ) === true ) {
					self::refused( $request, $made );
					return;
				}

				if( Receipts::publish( $appData, $made['path'], $staged['pending'], $staged['sha256'] ) === false )
					trigger_error( 'CrmExpenses: a file of entry '. $entry['number']. ' has not got its name; it is given the name the next time it is asked for', E_USER_WARNING );

				\Nino\Modules\Crm\Api::made( $appData, 'Added a file to entry '. $entry['number'] );
				\Nino\Http::ok( $request, [ 'entry' => $made['entry'], 'file' => $made['file'] ] );
			} );
		}

		/**
		 *	Take a file from an entry: id, file and version
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiFileRemove( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request ) === false )
				return;

			$data = Values::posted();
			$id = \Nino\Modules\Crm\Api::id( $request, $data, 'crm_expenses_id' );
			$file = $id === null ? null : \Nino\Modules\Crm\Api::id( $request, $data, 'crm_expenses_id', 'file' );
			$version = $file === null ? null : self::version( $request, $data );

			if( $id === null || $file === null || $version === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $id, $file, $version ): void {

				$made = Entries::removeFile( $appData, $id, $file, $version );

				if( array_key_exists( 'refused', $made ) === true ) {
					self::refused( $request, $made );
					return;
				}

				// The row is gone and committed: the file is deleted after it
				Receipts::drop( $appData, [ $made['path'] ] );

				\Nino\Modules\Crm\Api::made( $appData, 'Removed a file from entry '. $made['entry']['number'] );
				\Nino\Http::ok( $request, [ 'entry' => $made['entry'], 'removed' => true ] );
			} );
		}

		/**
		 *	What a typed name fills in: party
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiSuggest( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request ) === false )
				return;

			$data = Values::posted();

			if( array_key_exists( 'party', $data ) === true && is_string( $data['party'] ) === false ) {
				\Nino\Http::fail( $request, 400, 'the post has a field that is none', 'crm_expenses_format', [], 'party' );
				return;
			}

			$party = trim( (string) ( $data['party'] ?? '' ) );

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $party ): void {

				\Nino\Http::ok( $request, Entries::suggest( $appData, $party ) );
			}, true );
		}

		/**
		 *	The figures of a tax year: year
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiYear( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request ) === false )
				return;

			$read = Entries::taxYear( Values::posted() );

			if( array_key_exists( 'refused', $read ) === true ) {
				self::refused( $request, $read );
				return;
			}

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $read ): void {

				\Nino\Http::ok( $request, Ledger::figures( $appData, $read['year'] ) );
			}, true );
		}

		/**
		 *	Hand a tax year over: year
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiHandover( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request ) === false )
				return;

			$read = Entries::taxYear( Values::posted() );

			if( array_key_exists( 'refused', $read ) === true ) {
				self::refused( $request, $read );
				return;
			}

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $read ): void {

				$made = Handovers::make( $appData, $read['year'] );

				if( array_key_exists( 'refused', $made ) === true ) {
					self::refused( $request, $made );
					return;
				}

				\Nino\Modules\Crm\Api::made( $appData, 'Handed over the tax year '. $made['handover']['year']. ' with '. $made['handover']['entries']. ' entries' );
				\Nino\Http::ok( $request, [ 'handover' => $made['handover'] ] );
			} );
		}

		/**
		 *	The guard of an action: the permission of the CRM, then the permission of the panel of the package - for the actions that read as for those that write
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	bool											false where the refusal is the answer
		 */
		private static function guard( array &$appData, array &$request ): bool {

			return Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === true && Values::permit( $appData, $request, \Nino\Modules\CrmExpenses::PERM ) === true;
		}

		/**
		 *	The version a change names: a whole number of up to nine digits, as text or as a number
		 *
		 *	@param		array 		&$request
		 *	@param		array 		$data
		 *
		 *	@return 	int|null									null after the 400
		 */
		private static function version( array &$request, array $data ): ?int {

			$version = Values::string( $data, 'version' );

			if( preg_match( '/^[1-9][0-9]{0,8}$/D', $version ) !== 1 ) {
				\Nino\Http::fail( $request, 400, 'the version of the entry is missing', 'crm_expenses_format', [], 'version' );
				return null;
			}

			return (int) $version;
		}

		/**
		 *	The mark of a draft: 32 hexadecimal digits, as the page makes it
		 *
		 *	@param		array 		&$request
		 *	@param		array 		$data
		 *
		 *	@return 	string|null								null after the 400
		 */
		private static function mark( array &$request, array $data ): ?string {

			$mark = is_string( $data['mark'] ?? null ) === true ? $data['mark'] : '';

			if( preg_match( '/^[0-9a-f]{32}$/D', $mark ) !== 1 ) {
				\Nino\Http::fail( $request, 400, 'the mark of the draft has no form', 'crm_expenses_format', [], 'mark' );
				return null;
			}

			return $mark;
		}

		/**
		 *	The key a new entry is made under: a hash of the address of the account that is signed in, the kind and the mark that was posted, so that the mark of another account or kind is no mark of this entry. The one string that is hashed is a list,
		 *	so that no two sets of values are one text
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$kind
		 *	@param		string		$mark					A mark that was checked
		 *
		 *	@return 	string
		 */
		private static function key( array &$appData, string $kind, string $mark ): string {

			$user = \Nino\Auth::getCurrentUser( $appData );

			return hash( 'sha256', json_encode( [ is_array( $user ) === true && is_string( $user['mail'] ?? null ) === true ? $user['mail'] : '', $kind, $mark ], JSON_THROW_ON_ERROR ) );
		}

		/**
		 *	Answer a refusal of Entries: the status, the code and the field, and for a version that is not the stored one the stored entry
		 *
		 *	@param		array 		&$request
		 *	@param		array 		$refusal			The array with the key refused
		 *
		 *	@return 	void
		 */
		private static function refused( array &$request, array $refusal ): void {

			$why = $refusal['refused'];
			\Nino\Http::fail( $request, $why['status'], $why['error'], $why['code'], $why['params'], $why['field'] );

			if( array_key_exists( 'entry', $refusal ) === true )
				$request['/nino/http/response']['body']['entry'] = $refusal['entry'];
		}
	}
}

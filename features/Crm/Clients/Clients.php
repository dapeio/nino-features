<?php
declare(strict_types=1);

namespace Nino\Modules\Crm {

	/**
	 *	Clients		The clients of the business. A client has a number K-0001, counted inside a write transaction; all storage is Db and every statement is prepared. A client is known by its title(): the company,
	 *								else the name, else the address. Only the master data are the core's - what a package keeps of a client (accounts, a message, files, documents) is the package's, and it hears of a client
	 *								through the hooks of the core: '/crm/client/added' (client, posted: what the form of the package posted for it, key => values; answers: what a listener answers the page with),
	 *								'/crm/client/changed' (client) and '/crm/client/active' (client, active, answers). What a package shows of a client is asked of it by two more: VIEW '/crm/client/view' for the card of one client
	 *								and VIEWS '/crm/clients/view' for the whole list, in one question (see view() and views()).
	 *
	 *								A client that a package refuses to lose is not deleted (see Erasure); its number is not given again.
	 *
	 *								A write answers the client as list() has it, or a string: 'wiping' (add() only: a run of the test phase is not finished), 'empty' (neither company nor name), 'email:email', 'long:<field>' or 'format:<field>' (the field a value was refused for - a control
	 *								character (the line break of the notes excepted), a text that is no UTF-8 and a country that is none of COUNTRIES are 'format:'; format:business for a flag that is none, format:division for a division that is no key of Divisions::known() and not the one the client has) or 'unknown'
	 *								(no such client). A database failure is a \PDOException the caller answers.
	 *
	 *	@package						Dape/Nino
	 */
	class Clients {

		/**	The fields a client is edited by, with the longest value each takes	*/
		public const array FIELDS = [
			'company' => 120, 'name' => 120, 'street' => 120, 'zip' => 12, 'city' => 80, 'country' => 2,
			'email' => 160, 'phone' => 40, 'vat_id' => 20, 'buyer_reference' => 100, 'notes' => 2000,
		];

		// What a field may hold besides its length, as a full-match pattern (an empty value always passes)
		private const array FORMATS = [
			'zip'     => '/^[A-Za-z0-9][A-Za-z0-9 -]*$/D',
			'country' => '/^[A-Z]{2}$/D',
			'phone'   => '/^[0-9+][0-9 +()\/.-]*$/D',
			'vat_id'  => '/^[A-Z]{2}[A-Za-z0-9]{2,18}$/D',
		];

		/**	The countries a client's data is offered in, by their code: the neighbours and the usual ones, Germany first; the client's own code besides where it is none of these, so that nothing is lost	*/
		public const array COUNTRIES = [ 'DE', 'AT', 'CH', 'NL', 'BE', 'LU', 'DK', 'FR', 'IT', 'ES', 'PT', 'PL', 'CZ', 'SE', 'NO', 'FI', 'IE', 'GB', 'US' ];

		/**	The hooks that tell a package a client was made, was changed or was switched on or off	*/
		public const string ADDED = '/crm/client/added';
		public const string CHANGED = '/crm/client/changed';
		public const string ACTIVE = '/crm/client/active';

		/**	The hooks that ask what a package adds to the answer of a client and of the list of clients: its fields, under its own key	*/
		public const string VIEW = '/crm/client/view';
		public const string VIEWS = '/crm/clients/view';

		/**	The deepest a part of a package may nest - the fields of one client in the list as in the card - and the most it may be, in bytes as serialize() counts them	*/
		public const int PART_DEPTH = 6;
		public const int PART_BYTES = 16384;

		/**	The most the parts of one package may be over the whole list of clients, in bytes as serialize() counts them	*/
		public const int LIST_BYTES = 1048576;

		/**	The shape of the group of a client, the number as a slug: k- and at least four digits; group() makes one and ofGroup() takes no text that is not of this shape	*/
		public const string GROUP = '/^k-[0-9]{4,}$/D';

		/**	The category of the number sequence of the clients: one row, year 0, whose counter is the least the next client may get	*/
		public const string CATEGORY = 'client';

		/**	The key in app data that change() sets to the id of the client once its COMMIT went through: a caller that is stopped by a lock after it knows that the change is written	*/
		public const string WRITTEN = './crm/clients/written';

		/**	The year of the row of the counter of the ids of the clients in the sequences, beside the counter of the numbers, which is the year 0 of the category client: the counter is the least id the next client gets. An id is given once - the table has no AUTOINCREMENT, which would give the id of a client that was deleted last to the next one. A year below 0 is none that Sequences takes, so no package counts with the row	*/
		public const int ID_YEAR = -1;

		private const string TIME = 'Y-m-d\TH:i:s\Z';

		// The highest number a client has or had, as a figure: the highest of the clients there are and the number a deleted client spent (Erasure keeps the least the next one may get in sequences), so that a number is never given twice
		private const string HIGHEST = 'SELECT MAX( COALESCE( ( SELECT MAX( CAST( SUBSTR( number, 3 ) AS INTEGER ) ) FROM clients ), 0 ), COALESCE( ( SELECT next - 1 FROM sequences WHERE category = \'client\' AND year = 0 ), 0 ) ) AS highest';

		/**
		 *	The clients, by number
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											A list of clients
		 */
		public static function list( array &$appData ): array {

			return array_map( [ self::class, 'shape' ], Db::rows( $appData, 'SELECT c.* FROM clients c ORDER BY c.number' ) );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *
		 *	@return 	array|null
		 */
		public static function get( array &$appData, int $id ): ?array {

			$row = Db::row( $appData, 'SELECT c.* FROM clients c WHERE c.id = :id', [ 'id' => $id ] );

			return $row === null ? null : self::shape( $row );
		}

		/**
		 *	One client with what the packages add to it: the hook VIEW is asked with [ 'client' => the client as get() has it, 'packages' => [] ], and each listener answers with a part under packages, under the key of its
		 *	package: [ 'packages' => [ 'crm-portal' => [ 'account' => true, 'last' => '2026-01-01' ] ] ]. The listener is a method of a class of that package, written as [ class, method ] ( array &$appData, mixed &$argument ) in its folder
		 *	(Register::owned()), and it answers under the key of its own package and under no other: a closure, a function, a method of another package and a key that is none of the listener's are left out. The part is a list of
		 *	fields made of plain values - texts of valid UTF-8, whole numbers, finite floats, booleans, null and lists of them, six levels deep and at most PART_BYTES bytes (as serialize() counts them) - and it is copied, value by value, at the moment it is
		 *	taken: what the listener keeps a reference to and changes later is not in it. The fields of a package are the package's own, under its key, and nothing else of the answer is the package's: a listener cannot change a
		 *	field of the client, and what it answers besides packages is not read. A part is left out - with one warning that names the hook and says why: key (the key is no package that is on, or no key of the listener's own package, or the
		 *	listener is no method of a package), key taken (a part under it was taken before), part (no list, or a value that is none of the plain ones, or too deep or too large) - and nothing of the others is lost; a listener that throws is
		 *	left out with a warning that names the hook and the kind of the throwable, and the others are asked all the same. A package that is switched off or removed has no listener, and its part is not there. Every listener is
		 *	handed an argument of its own, so that what one makes of it is nothing of the others'. Whatever shape a part has - too deep, too large, no plain value, a reference changed later - the card is the client with the parts that were taken and the answer is 200 (measured, see the tests)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As get() has it
		 *
		 *	@return 	array											The client with packages: key of the package => its part; [] where no package adds one
		 */
		public static function view( array &$appData, array $client ): array {

			$parts = self::asked( $appData, self::VIEW, [ 'client' => $client, 'packages' => [] ], false );
			$client['packages'] = $parts;

			return $client;
		}

		/**
		 *	The list of clients with what the packages add to them, in one question for all of the rows: the hook VIEWS is asked with [ 'clients' => the list as list() has it, 'packages' => [] ], and each listener answers
		 *	with a part under packages, under the key of its package, that is a map of the id of a client to the fields it adds to that client: [ 'packages' => [ 'crm-portal' => [ 7 => [ 'account' => true ], 9 => [ ... ] ] ] ].
		 *	A client the part holds no entry for gets none from that package, an id that is no client of the list is not read. The rules of view() hold, and the same limits: every entry - the fields of one client - is as deep
		 *	and as large as a part of the card may be; the listener is a method of the package it answers for; a part with one entry that is no list of fields or that does not keep the limits is left out whole (part), the
		 *	others are not, and the list is the list of the core with what was taken
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$clients			As list() has them
		 *
		 *	@return 	array											The clients, each with packages: key of the package => the fields it adds to that client; [] for a client none adds to
		 */
		public static function views( array &$appData, array $clients ): array {

			$parts = self::asked( $appData, self::VIEWS, [ 'clients' => $clients, 'packages' => [] ], true );
			$rows = [];

			foreach( $clients as $at => $client ) {

				$client['packages'] = [];

				foreach( $parts as $key => $part )
					if( is_array( $part[$client['id'] ?? 0] ?? null ) === true )
						$client['packages'][$key] = $part[$client['id']];

				$rows[$at] = $client;
			}

			return $rows;
		}

		/**
		 *	What the listeners of a hook of the view answer, each asked on its own: the argument is the one the hook is given, and what comes back is read for packages and for nothing else. A part is taken - checked and copied
		 *	in one pass, so that no reference of the listener is left in it - before the next listener is asked
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$hook					VIEW or VIEWS
		 *	@param		array 		$argument			The argument of the hook, with packages
		 *	@param		bool			$list					Whether a part is a map of the ids of clients to lists of fields
		 *
		 *	@return 	array											key of the package => its part, as a copy, the parts that are as the hook says
		 */
		private static function asked( array &$appData, string $hook, array $argument, bool $list ): array {

			$found = [];

			foreach( \Nino\Callbacks::registered( $appData, $hook ) as $callback ) {

				$own = $argument;

				try {
					$returned = call_user_func_array( $callback, [ &$appData, &$own ] );
				}
				catch( \Throwable $e ) {

					// A failure of the kernel ends the request: it is no listener that broke
					if( $e instanceof \Nino\Failure )
						throw $e;

					trigger_error( 'Crm: a listener of '. $hook. ' was left out ('. strtok( get_class( $e ), "\0" ). ')', E_USER_WARNING );

					continue;
				}

				$answer = $returned ?? $own;

				foreach( is_array( $answer ) === true && is_array( $answer['packages'] ?? null ) === true ? $answer['packages'] : [] as $key => $part ) {

					$copy = null;
					$refused = match( true ) {
						Register::owned( $appData, (string) $key, $callback, 2, [ 0, 1 ] ) === false => 'key',
						array_key_exists( (string) $key, $found ) === true => 'key taken',
						is_array( $part ) === false => 'part',
						default => '',
					};

					if( $refused === '' ) {
						$copy = $list === true ? self::taken( $part ) : self::plain( $part, self::PART_DEPTH );
						$refused = $copy === null ? 'part' : '';
					}

					if( $refused !== '' ) {
						trigger_error( 'Crm: a part of '. $hook. ' was left out ('. $refused. ')', E_USER_WARNING );

						continue;
					}

					$found[(string) $key] = $copy;
				}
			}

			return $found;
		}

		/**
		 *	The part of a listener of the list: a map of ids of clients to lists of fields, each list kept to the limits of a part of the card, as a copy
		 *
		 *	@param		array 		$part
		 *
		 *	@return 	array|null								null where an id is none or an entry is none or breaks a limit
		 */
		private static function taken( array $part ): ?array {

			$copy = [];
			$bytes = 0;

			foreach( $part as $id => $entry ) {

				$fields = is_array( $entry ) === true ? self::plain( $entry, self::PART_DEPTH ) : null;

				if( is_int( $id ) === false || $fields === null )
					return null;

				// What a package adds to the whole list is kept to LIST_BYTES, counted as the entries are copied: the memory of the answer is the sum of the packages' parts and no more
				$bytes += strlen( serialize( $fields ) );

				if( $bytes > self::LIST_BYTES )
					return null;

				$copy[$id] = $fields;
			}

			return $copy;
		}

		/**
		 *	A copy of a list of fields made of plain values and nothing else: texts of valid UTF-8 (as values and as keys), whole numbers, floats that are numbers, booleans, null and lists and maps of them, no deeper than $depth
		 *	and no larger than PART_BYTES bytes serialised. What the copy holds is the value the listener had at the moment it was read; no object, no closure and no reference is in it
		 *
		 *	@param		array 		$value
		 *	@param		int				$depth
		 *
		 *	@return 	array|null								null for what is not plain, too deep or too large
		 */
		private static function plain( array $value, int $depth ): ?array {

			$copy = self::copied( $value, $depth );

			return is_array( $copy ) === true && strlen( serialize( $copy ) ) <= self::PART_BYTES ? $copy : null;
		}

		/**
		 *	The copy that plain() makes: one level, and the levels below it
		 *
		 *	@param		array 		$value
		 *	@param		int				$depth
		 *
		 *	@return 	array|null								null for what is not plain
		 */
		private static function copied( array $value, int $depth ): ?array {

			if( $depth < 1 )
				return null;

			$copy = [];

			foreach( $value as $key => $one ) {

				if( is_string( $key ) === true && preg_match( '//u', $key ) !== 1 )
					return null;

				if( is_array( $one ) === true ) {

					$inner = self::copied( $one, $depth - 1 );

					if( $inner === null )
						return null;

					$copy[$key] = $inner;
				}
				elseif( $one === null || is_bool( $one ) === true || is_int( $one ) === true || ( is_float( $one ) === true && is_finite( $one ) === true ) || ( is_string( $one ) === true && preg_match( '//u', $one ) === 1 ) )
					$copy[$key] = $one;
				else
					return null;
			}

			return $copy;
		}

		/**
		 *	The client with a number
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$number				K-0001
		 *
		 *	@return 	array|null								As get() has it; null for a number nobody has
		 */
		public static function byNumber( array &$appData, string $number ): ?array {

			$row = Db::row( $appData, 'SELECT c.id FROM clients c WHERE c.number = :number', [ 'number' => $number ] );

			return $row === null ? null : self::get( $appData, (int) $row['id'] );
		}

		/**
		 *	The group of a client: its number as a slug (k-0001), the name a package files what belongs to the client under. A text that is no number of a client has none
		 *
		 *	@param		string		$number				K-0001
		 *
		 *	@return 	string										k-0001; '' for a text that is no number of a client as the core writes it - K- and at least four digits, nothing around them, a blank, a line end or another dash is none
		 */
		public static function group( string $number ): string {

			// The number as the core writes it: K- and at least four digits, nothing before it, nothing after it, no other dash
			if( preg_match( '/^K-[0-9]{4,}$/D', $number ) !== 1 )
				return '';

			$group = \Nino\Feature::slug( $number );

			return preg_match( self::GROUP, $group ) === 1 ? $group : '';
		}

		/**
		 *	The client a group is the group of
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$group				k-0001, of the shape GROUP
		 *
		 *	@return 	array|null								As get() has it; null for a text that is the group of no client, among them one that only looks like it (k-1, K-0001, k-0002 with a blank)
		 */
		public static function ofGroup( array &$appData, string $group ): ?array {

			if( preg_match( self::GROUP, $group ) !== 1 )
				return null;

			return self::byNumber( $appData, strtoupper( $group ) );
		}

		/**
		 *	Whether the master data of a client are complete for an invoice: a company or a name, and street, postcode, town and country. Of the fields the core holds, no more
		 *
		 *	@param		array 		$values				The fields of a client as get() has them, or as they are posted
		 *
		 *	@return 	bool
		 */
		public static function complete( array $values ): bool {

			$text = static fn( string $field ): string => is_string( $values[$field] ?? null ) === true ? trim( $values[$field] ) : '';

			if( $text( 'company' ) === '' && $text( 'name' ) === '' )
				return false;

			foreach( [ 'street', 'zip', 'city', 'country' ] as $field )
				if( $text( $field ) === '' )
					return false;

			return true;
		}

		/**
		 *	The active clients whose own address an address is, compared without regard to case and the blanks around it, by id. More than one is possible - the core asks no address to be unique - and a caller that acts for one of
		 *	them asks the owner which, and never takes the first. A client that is switched off is not one of them. Nothing is changed; a caller that tells a stranger nothing about who is a client uses it for what it does with
		 *	the client, never for an answer
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$email					The address; an empty one and one that is longer than the field of a client are no client's
		 *
		 *	@return 	array											A list of clients as get() has them, the lowest id first; [] for an address that is no active client's, and for one that is none
		 */
		public static function byEmail( array &$appData, string $email ): array {

			// The case is folded the way the database folds it, for the letters of ASCII: an address of a client is one that FILTER_VALIDATE_EMAIL takes, which has no others
			$email = strtolower( trim( $email ) );

			if( $email === '' || mb_strlen( $email, 'UTF-8' ) > self::FIELDS['email'] )
				return [];

			$clients = [];

			foreach( Db::rows( $appData, 'SELECT id FROM clients WHERE active = 1 AND LOWER( TRIM( email ) ) = :email ORDER BY id', [ 'email' => $email ] ) as $row ) {

				$client = self::get( $appData, (int) $row['id'] );

				if( $client !== null )
					$clients[] = $client;
			}

			return $clients;
		}

		/**
		 *	How many clients are active
		 *
		 *	@param		array 		&$appData
		 *	@param		string|null	$division			null for all of them, '' for those whose default division is none, else those that hold exactly that key (also one no division has any more)
		 *
		 *	@return 	int
		 */
		public static function countActive( array &$appData, ?string $division = null ): int {

			return (int) ( Db::row( $appData, 'SELECT COUNT(*) AS n FROM clients WHERE active = 1'. ( $division === null ? '' : ' AND division = :division' ), $division === null ? [] : [ 'division' => $division ] )['n'] ?? 0 );
		}

		/**
		 *	How a client is called: its company, else its name, else its address
		 *
		 *	@param		array 		$client				company, name and email - a frozen client of a document has them as well
		 *	@param		string		$fallback			What it is called by where it has none of them
		 *
		 *	@return 	string										'' for a client with nothing to be called by
		 */
		public static function title( array $client, string $fallback = '' ): string {

			foreach( [ 'company', 'name', 'email' ] as $field )
				if( trim( (string) ( $client[$field] ?? '' ) ) !== '' )
					return trim( (string) $client[$field] );

			return trim( $fallback );
		}

		/**
		 *	A number of a client as it is written: K- and the count, zero-padded to four digits and never cut
		 *
		 *	@param		int				$count
		 *
		 *	@return 	string
		 */
		public static function number( int $count ): string {

			return 'K-'. sprintf( '%04d', $count );
		}

		/**
		 *	The number the next client gets, as it is now: read, never taken - one more than the highest there is, and never below the start number of the clients
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string
		 */
		public static function upcoming( array &$appData ): string {

			$row = Db::row( $appData, self::HIGHEST );

			return self::number( max( (int) ( $row['highest'] ?? 0 ) + 1, Settings::start( $appData, 'client' ) ) );
		}

		/**
		 *	Add a client with the next number and the next id: the number is one more than the highest there is or was, the id is the counter of the ids (the row of the year ID_YEAR) or one more than the highest there is, whichever is more - an id that
		 *	a client had is not given to another, even where the client with the highest id was deleted, so that what was written for it at the wrong moment is nobody's. The write lock is taken first, and the number, the id, the row and the line of the logbook are one step
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$input				Any of FIELDS, business (a boolean) and division (a key of Divisions::known(), or '' for none; not a field of FIELDS)
		 *	@param		array 		$posted				What the forms of the packages posted for the client, key of the package => values: the hook ADDED hands it on
		 *
		 *	@return 	array|string							The client with packages (what the listeners answered, key => values; none where none did); or why not, see the class
		 */
		public static function add( array &$appData, array $input, array $posted = [] ): array|string {

			$values = self::clean( $appData, $input );

			if( is_string( $values ) === true )
				return $values;

			$pdo = Db::pdo( $appData );
			$now = gmdate( self::TIME );

			// The start number of the clients is the least a new client gets: it is one more than the highest there is, and never below the start
			$start = Settings::start( $appData, 'client' );

			// IMMEDIATE takes the write lock before the number is read, so two requests cannot count the same one
			$pdo->exec( 'BEGIN IMMEDIATE' );

			try {

				// Under the lock: a run of the test phase that is not finished (Wipe::unfinished()) lets no client be made, whoever asks
				if( Wipe::unfinished( $appData ) === true ) {
					$pdo->exec( 'ROLLBACK' );

					return 'wiping';
				}

				$max = (int) $pdo->query( self::HIGHEST )->fetchColumn();
				$number = self::number( max( $max + 1, $start ) );

				// The id is the counter's or the next above the highest there is, whichever is more, and the counter goes above it: the id of a client that was deleted is given to no other client, and what was written
				// for it at the wrong moment stays nobody's
				$id = (int) $pdo->query( 'SELECT MAX( COALESCE( ( SELECT next FROM sequences WHERE category = \''. self::CATEGORY. '\' AND year = '. self::ID_YEAR. ' ), 1 ), COALESCE( ( SELECT MAX( id ) FROM clients ), 0 ) + 1 )' )->fetchColumn();

				$statement = $pdo->prepare( 'INSERT INTO clients ( id, number, company, name, street, zip, city, country, email, phone, vat_id, buyer_reference, business, notes, active, created, updated, division )
					VALUES ( :id, :number, :company, :name, :street, :zip, :city, :country, :email, :phone, :vat_id, :buyer_reference, :business, :notes, 1, :now, :now, :division )' );
				$statement->execute( [ 'id' => $id, 'number' => $number, 'now' => $now ] + $values );
				$pdo->prepare( 'INSERT INTO sequences ( category, year, next ) VALUES ( :category, :year, :next ) ON CONFLICT( category, year ) DO UPDATE SET next = MAX( next, excluded.next )' )->execute( [ 'category' => self::CATEGORY, 'year' => self::ID_YEAR, 'next' => $id + 1 ] );

				Logbook::crm( $appData, 'client-added', [ 'client_id' => $id, 'ref' => (string) $id ] );

				$pdo->exec( 'COMMIT' );
			}
			catch( \Throwable $e ) {
				$pdo->exec( 'ROLLBACK' );
				throw $e;
			}

			Db::drop( $appData );

			$client = (array) self::get( $appData, $id );
			$told = [ 'client' => $client, 'posted' => $posted, 'answers' => [] ];

			self::tell( $appData, self::ADDED, $told );

			return $client + [ 'packages' => self::answers( $told ) ];
		}

		/**
		 *	Tell the packages: a listener that breaks is a warning that names the hook and nothing of the client - what it was told about has happened already, and the answer of the others stands
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$hook
		 *	@param		mixed			&$told
		 *
		 *	@return 	bool											false where a listener broke
		 */
		private static function tell( array &$appData, string $hook, mixed &$told ): bool {

			try {
				\Nino\Callbacks::doCallbacks( $appData, $hook, $told );
			}
			catch( \Throwable $e ) {

				if( $e instanceof \Nino\Failure )
					throw $e;

				trigger_error( 'Crm: a package that was told by '. $hook. ' broke', E_USER_WARNING );

				return false;
			}

			return true;
		}

		/**
		 *	What the listeners of a hook answered, as the endpoint hands it on: key of the package => a list of small values
		 *
		 *	@param		mixed			$told
		 *
		 *	@return 	array
		 */
		private static function answers( mixed $told ): array {

			$answers = [];

			foreach( is_array( $told ) === true && is_array( $told['answers'] ?? null ) === true ? $told['answers'] : [] as $key => $answer )
				if( is_string( $key ) === true && Register::word( $key ) === true && is_array( $answer ) === true )
					$answers[$key] = $answer;

			return $answers;
		}

		/**
		 *	What hangs on a client and whether it may be deleted: see Erasure. The holds of the projects that go with it are not asked here: the deletion asks them inside its transaction, and says projects-held
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *
		 *	@return 	array											found, number, deletable, reasons, counts, shared and features, see Erasure::plan()
		 */
		public static function deletable( array &$appData, int $id ): array {

			return Erasure::plan( $appData, $id );
		}

		/**
		 *	Delete a client with everything that hangs on it and spend its number: see Erasure. The one place the module deletes a client
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *	@param		array|null	&$done				The counts so far, also where a step failed
		 *
		 *	@return 	array|string							number, counts and features; or why not, see Erasure::run() - projects-held where a package holds a project that goes with the client: nothing is changed, and $done['kept'] names the projects
		 */
		public static function delete( array &$appData, int $id, ?array &$done = null ): array|string {

			return Erasure::run( $appData, $id, $done );
		}

		/**
		 *	Change the fields given; the others, the number and the active flag stay. The read and the write are one transaction of its own (BEGIN IMMEDIATE): a caller that has a transaction open is refused
		 *	with a \PDOException ("cannot start a transaction within a transaction") and its transaction is as it was
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *	@param		array 		$input				Any of FIELDS, business (a boolean) and division (a key of Divisions::known(), the key the client has, or '' for none)
		 *	@param		array 		$posted				What the forms of the packages posted, see add()
		 *
		 *	@return 	array|string
		 *
		 *	@throws		\PDOException							The lock was not got - nothing is written - or the read after the COMMIT met a lock: $appData[Clients::WRITTEN] is then the id of the client, and the change is written
		 */
		public static function change( array &$appData, int $id, array $input, array $posted = [] ): array|string {

			$pdo = Db::pdo( $appData );

			// The client is read, the fields sent are put on it and written in one piece with the write lock held: a second writer that changes another field in the meantime keeps its change, for only the
			// fields that were sent are written
			$pdo->exec( 'BEGIN IMMEDIATE' );

			try {
				$current = self::get( $appData, $id );

				if( $current === null ) {
					$pdo->exec( 'ROLLBACK' );
					return 'unknown';
				}

				$sent = array_map( 'strval', array_keys( $input ) );
				$values = self::clean( $appData, $input + $current, (string) $current['country'], $sent, (string) $current['division'] );

				if( is_string( $values ) === true ) {
					$pdo->exec( 'ROLLBACK' );
					return $values;
				}

				$columns = array_values( array_intersect( array_merge( array_keys( self::FIELDS ), [ 'business', 'division' ] ), $sent ) );
				$params = [ 'id' => $id, 'now' => gmdate( self::TIME ) ];

				foreach( $columns as $column )
					$params[$column] = $values[$column];

				Db::exec( $appData, 'UPDATE clients SET '. implode( ', ', array_map( static fn( string $column ): string => $column. ' = :'. $column, $columns ) ). ( $columns === [] ? '' : ', ' ). 'updated = :now WHERE id = :id', $params );

				// For the suites: the place before the COMMIT, where a reader of another process makes the COMMIT wait and fail
				$at = $appData['./crm/clients/at'] ?? null;

				if( $at instanceof \Closure )
					$at( 'commit' );

				$pdo->exec( 'COMMIT' );
			}
			catch( \Throwable $e ) {
				$pdo->exec( 'ROLLBACK' );
				throw $e;
			}

			// What follows reads the database once more, and a lock that stops that read finds the change written: the caller can tell it by this
			$appData[self::WRITTEN] = $id;

			// For the suites: a closure in the app data is told the place before the read after the COMMIT, and a process of its own can take the file there
			$at = $appData['./crm/clients/at'] ?? null;

			if( $at instanceof \Closure )
				$at( 'written' );

			$client = (array) self::get( $appData, $id );
			$told = [ 'client' => $client, 'posted' => $posted, 'answers' => [] ];

			self::tell( $appData, self::CHANGED, $told );

			return $client + [ 'packages' => self::answers( $told ) ];
		}

		/**
		 *	Switch a client on or off. A client is never deleted by it: its documents belong to the books. What a package keeps of a client that is switched off (an account that may not reach the portal) the
		 *	package decides when the hook ACTIVE tells it; one that cannot do it says so in failed, and the client stays as it was
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *	@param		bool			$active
		 *
		 *	@return 	array|string							The client with packages (what the listeners answered); or 'unknown', or 'write' (a package could not follow - the client stays as it was)
		 */
		public static function setActive( array &$appData, int $id, bool $active ): array|string {

			$client = self::get( $appData, $id );

			if( $client === null )
				return 'unknown';

			$told = [ 'client' => $client, 'active' => $active, 'answers' => [], 'failed' => [] ];

			// A package that breaks, and one that says it could not follow, is no reason to go on: the client is as it was
			if( self::tell( $appData, self::ACTIVE, $told ) === false || ( is_array( $told ) === true && is_array( $told['failed'] ?? null ) === true && $told['failed'] !== [] ) )
				return 'write';

			Db::exec( $appData, 'UPDATE clients SET active = :active, updated = :now WHERE id = :id', [ 'active' => $active === true ? 1 : 0, 'now' => gmdate( self::TIME ), 'id' => $id ] );

			return (array) self::get( $appData, $id ) + [ 'packages' => self::answers( $told ) ];
		}

		/**
		 *	Trim and check the fields of a client
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$input
		 *	@param		string		$country			The code the client has already, which stays valid besides the countries
		 *	@param		array|null	$sent					The fields the caller sent; the others are what the client holds and are not looked at - null for all
		 *	@param		string		$division			The key the client has already, which stays valid besides the keys of the divisions - also where its element is gone
		 *
		 *	@return 	array|string							name => value for every field; or why not
		 */
		private static function clean( array &$appData, array $input, string $country = '', ?array $sent = null, string $division = '' ): array|string {

			$values = [];

			foreach( self::FIELDS as $field => $max ) {

				$value = $input[$field] ?? '';

				if( is_string( $value ) === false )
					return 'format:'. $field;

				$looked = $sent === null || in_array( $field, $sent, true ) === true;

				// The master data are one line: no control character (the null byte among them), no separator of lines, no mark that turns the text around, and no text that is no UTF-8 -
				// preg_match() answers false for it. The notes keep their line breaks; the reference of the buyer is what a document takes: no character of the class C at all
				if( $looked === true ) {

					$pattern = $field === 'buyer_reference' ? '/[\p{C}\x{2028}\x{2029}]/u' : '/[\p{Cc}\x{2028}\x{2029}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u';

					if( preg_match( $pattern, $field === 'notes' ? str_replace( [ "\r", "\n" ], '', $value ) : $value ) !== 0 )
						return 'format:'. $field;
				}

				$value = trim( $value );

				if( $field === 'country' || $field === 'vat_id' )
					$value = strtoupper( str_replace( ' ', '', $value ) );

				if( $field === 'country' && $value === '' )
					$value = 'DE';

				if( $looked === true && mb_strlen( $value, 'UTF-8' ) > $max )
					return 'long:'. $field;

				if( $looked === true && $value !== '' && isset( self::FORMATS[$field] ) === true && preg_match( self::FORMATS[$field], $value ) !== 1 )
					return 'format:'. $field;

				// The country is one of COUNTRIES, or the code the client has already
				if( $looked === true && $field === 'country' && in_array( $value, self::COUNTRIES, true ) === false && $value !== $country )
					return 'format:country';

				if( $looked === true && $field === 'email' && $value !== '' && filter_var( $value, FILTER_VALIDATE_EMAIL ) === false )
					return 'email:email';

				$values[$field] = $value;
			}

			if( $values['company'] === '' && $values['name'] === '' )
				return 'empty';

			// Whether the client is a business, and so gets an electronic invoice: a flag the editor posts as a boolean; a text is none
			$business = $input['business'] ?? false;

			if( is_bool( $business ) === false && $business !== 0 && $business !== 1 )
				return 'format:business';

			$values['business'] = $business === true || $business === 1 ? 1 : 0;

			// The division sits beside FIELDS (a text of the master data the client's own portal form could post is no place for it): '', a key of a division, or - where the caller did not send it - the key the
			// client has, whose element may be gone; one that is sent and is another key that no element has is refused
			$key = $input['division'] ?? '';

			if( is_string( $key ) === false )
				return 'format:division';

			if( $sent !== null && in_array( 'division', $sent, true ) === false )
				$key = $division;

			if( $key !== '' && $key !== $division && Divisions::known( $appData, $key ) === false )
				return 'format:division';

			$values['division'] = $key;

			return $values;
		}

		/**
		 *	@param		array 		$row
		 *
		 *	@return 	array											The row with id as a number, active and business as flags and title, how the client is called (division is the key as it is stored)
		 */
		private static function shape( array $row ): array {

			$row['id'] = (int) $row['id'];
			$row['active'] = (int) $row['active'] === 1;
			$row['business'] = (int) $row['business'] === 1;
			$row['title'] = self::title( $row );

			return $row;
		}
	}
}

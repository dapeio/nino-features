<?php
declare(strict_types=1);

namespace Nino\Modules\CrmWorkshops {

	/**
	 *	Persons		The people of the events as clients of the CRM, and the one place of the package that asks the core for a client: the client an address belongs to, the client that is made for a person that is none,
	 *						and a client as the page of the owner and the mails know it. Only what the core declares is called (Clients::list(), get(), title(), complete(), add()); the core has no call that finds a client by
	 *						its address among those, so the address is looked for in the list - the CRM of a small business holds hundreds of clients, and a person is taken in a few times a day.
	 *
	 *						An address that belongs to several active clients is never decided by the package: where it is chosen is the owner's word, as the id of one of them or as new. A client is never changed by a sign-up: the master data a person typed stay with the registration, and the page of the owner shows where they differ from the client's.
	 *
	 *	@package						Dape/Nino
	 */
	class Persons {

		/**	The countries the form offers: the codes the core offers for the data of a client (a test holds the two lists the same)	*/
		public const array COUNTRIES = [ 'DE', 'AT', 'CH', 'NL', 'BE', 'LU', 'DK', 'FR', 'IT', 'ES', 'PT', 'PL', 'CZ', 'SE', 'NO', 'FI', 'IE', 'GB', 'US' ];

		/**
		 *	The active clients an address belongs to - compared without regard to case and the blanks round it - in the order of the core, the oldest first. A client that is off is no client of a person
		 *	who signs up: an address that only an inactive client has is nobody's, and a new client is made for it. Nothing is chosen here: where the address belongs to several active clients (a
		 *	shared address - info@, a family) the owner says which, or that it is a new one
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$email
		 *
		 *	@return 	array											The clients as shape() has them; an empty list for an address that is none and for one that is nobody's
		 */
		public static function find( array &$appData, string $email ): array {

			$key = strtolower( trim( $email ) );

			if( $key === '' )
				return [];

			$found = [];

			foreach( \Nino\Modules\Crm\Clients::list( $appData ) as $client )
				if( $client['active'] === true && strtolower( trim( (string) $client['email'] ) ) === $key )
					$found[] = self::shape( $client );

			usort( $found, static fn( array $a, array $b ): int => $a['id'] <=> $b['id'] );

			return $found;
		}

		/**
		 *	The client a person is taken in as, from what an address belongs to and what the owner said: exactly one active client is the one; none makes a new one; several are the owner's to choose from
		 *
		 *	@param		array 		$clients			What find() gave
		 *	@param		mixed			$choice				null for no word, 'new' for a new client - which makes a second client of an address that has one, and an address of two is then not clear for the next person - or a client id (an integer or its digits) for one of them
		 *
		 *	@return 	array											[ 'client' => the client as shape() has it, or null where a new one is to be made ] or [ 'ambiguous' => the clients, to choose from ]
		 */
		public static function decide( array $clients, mixed $choice ): array {

			if( $choice === 'new' )
				return [ 'client' => null ];

			// An id is a word: it must be the id of one of the active clients of the address - where there is none (it was switched off, deleted, or is another's) the owner is asked again, never given a new client
			if( is_int( $choice ) === true || ( is_string( $choice ) === true && preg_match( '/^[1-9][0-9]{0,15}$/D', $choice ) === 1 ) ) {

				foreach( $clients as $client )
					if( $client['id'] === (int) $choice )
						return [ 'client' => $client ];

				return [ 'ambiguous' => $clients ];
			}

			if( $clients === [] )
				return [ 'client' => null ];

			return count( $clients ) === 1 && $choice === null ? [ 'client' => $clients[0] ] : [ 'ambiguous' => $clients ];
		}

		/**
		 *	The clients of a refusal that asks the owner to choose: the number and the name, nothing else of them
		 *
		 *	@param		array 		$clients			As shape() has them
		 *
		 *	@return 	array
		 */
		public static function choices( array $clients ): array {

			return array_map( static fn( array $client ): array => [ 'id' => $client['id'], 'number' => $client['number'], 'name' => (string) ( $client['name'] ?? '' ), 'company' => (string) ( $client['company'] ?? '' ) ], $clients );
		}

		/**
		 *	A client by its id
		 *
		 *	@param		array 		&$appData
		 *	@param		int|null	$id
		 *
		 *	@return 	array|null								As shape() has it; null for none
		 */
		public static function byId( array &$appData, ?int $id ): ?array {

			$client = $id === null ? null : \Nino\Modules\Crm\Clients::get( $appData, $id );

			return $client === null ? null : self::shape( $client );
		}

		/**
		 *	Make a client for a person that is none: its master data are the fields of the form and the address. The caller holds the lock of the address (Registrations::serialized()) from its looking for a client to the
		 *	row it writes, so that two requests for one address make one client
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$email
		 *	@param		array 		$values				name, company, street, zip, city and country
		 *
		 *	@return 	array|string							The client as shape() has it; or the word the core refused it with: wiping, empty, email:email, long:<field> or format:<field>
		 */
		public static function make( array &$appData, string $email, array $values ): array|string {

			$made = \Nino\Modules\Crm\Clients::add( $appData, array_intersect_key( $values, array_flip( [ 'name', 'company', 'street', 'zip', 'city', 'country' ] ) ) + [ 'email' => $email ] );

			return is_string( $made ) === true ? $made : self::shape( $made );
		}

		/**
		 *	A client as the package knows it: what the owner's page and the mails need of it
		 *
		 *	@param		array 		$client				As Clients::get() has it
		 *
		 *	@return 	array											id, number, label (a first name and an initial, or the company cut short), ready (whether an invoice can name the client), active, title and the master data
		 */
		public static function shape( array $client ): array {

			$person = trim( (string) $client['name'] );
			$parts = preg_split( '/\s+/u', $person ) ?: [];

			// A person is a first name and the first letter of the rest; a company without a person is its name cut short, never "Firma G." - the last word of a company is no surname
			if( $person !== '' )
				$label = count( $parts ) > 1 ? $parts[0]. ' '. mb_substr( (string) end( $parts ), 0, 1 ). '.' : $person;
			else
				$label = mb_strlen( trim( (string) $client['company'] ) ) > 24 ? mb_substr( trim( (string) $client['company'] ), 0, 23 ). '…' : trim( (string) $client['company'] );

			return [
				'id'		=> (int) $client['id'], 'number' => (string) $client['number'], 'label' => $label, 'ready' => \Nino\Modules\Crm\Clients::complete( $client ), 'active' => $client['active'] === true,
				'title'	=> (string) $client['title'], 'email' => (string) $client['email'],
			] + array_map( 'strval', array_intersect_key( $client, array_flip( [ 'company', 'name', 'street', 'zip', 'city', 'country' ] ) ) );
		}

		/**
		 *	A title of an event as a line of an invoice or of a project: one line, none of the marks that show nothing or turn the text (the soft hyphen, the joiners, the marks of direction, the separators of a line) and no control character - the CRM refuses them in a title -, cut short
		 *
		 *	@param		string		$value
		 *	@param		int				$max					The most characters
		 *
		 *	@return 	string
		 */
		public static function plain( string $value, int $max ): string {

			// What the CRM refuses in a title is the controls and the formats of Unicode (the soft hyphen, U+200B to U+200F, U+2060, the byte order mark among them) and the separators of a line and a paragraph: they are taken out, not turned into a blank, so that a word a soft hyphen cut is one word
			$value = (string) preg_replace( '/[\p{Cf}\x{2028}\x{2029}]/u', '', $value );
			$value = (string) preg_replace( '/\p{Cc}+/u', ' ', $value );

			return mb_substr( trim( (string) preg_replace( '/ {2,}/', ' ', $value ) ), 0, $max, 'UTF-8' );
		}

		/**
		 *	The log line a person's name is written into: no control character, no mark that turns the text, one line, cut short
		 *
		 *	@param		string		$value
		 *
		 *	@return 	string
		 */
		public static function line( string $value ): string {

			return mb_substr( trim( (string) preg_replace( '/[\x{0}-\x{1F}\x{7F}-\x{9F}\x{2028}\x{2029}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{200B}\x{200E}\x{200F}\x{2060}\x{FEFF}\x{061C}]/u', ' ', $value ) ), 0, 120 );
		}
	}
}

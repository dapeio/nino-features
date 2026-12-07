<?php
declare(strict_types=1);

namespace Nino\Modules\CrmDocuments {

	use Nino\Modules\Crm;
	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Logbook;
	use Nino\Modules\Crm\Records;
	use Nino\Modules\Crm\Settings;
	use Nino\Modules\CrmPortal\Consent;
	use Nino\Modules\CrmPortal\Write;

	/**
	 *	Orders		What a customer does with a released document in the portal: orders an offer (with the consents it ticks beside the box), declines it with a reason, or reports an invoice as paid. Each is one record of the package's own kinds - order, decline
	 *								and payment, about the thing 'document' - and a line of the logbook (offer-ordered, offer-declined, payment-reported) that Records::insert() writes with it, in the transaction of the step. The transaction is the portal's
	 *								(Write::inAccount()): its first look is at the row of the account at the client, and the document is looked at again inside it - the client's, released, finalised, still orderable or payable - so that two posts of one button, or of
	 *								two processes, keep one record and one mail, and an offer that was ordered, declined, taken back or let run out meanwhile is not ordered. The mail follows the COMMIT and never fails the step: the keys of it are kept in the transaction.
	 *
	 *								The consents the customer ticked are records of the portal's own kind (Consent::give(), the sentence of the setting as it is now), written in the transaction of the order before the order record, which keeps their ids with what the
	 *								customer was shown: the assignment of a consent to the document is the package's. No consent is written for a purpose that was not offered or for which the client holds one for the project.
	 *
	 *								A step answers a string where it refuses: unknown (no document of the client), state (it cannot be ordered, declined or reported), shown (the hash the page carried is not the one of what is shown now), reason, again (reported already),
	 *								gone (the account is not the account of the client any more), and what Records::insert() says. It answers null where the account is not the account of this client: the caller ends with the 404.
	 *
	 *	@package						Dape/Nino
	 */
	class Orders {

		/**	The kinds of the records, what they are about and the entries of the logbook they write	*/
		public const string ORDER = 'order';
		public const string DECLINE = 'decline';
		public const string PAYMENT = 'payment';
		public const string THING = 'document';
		public const array LOGBOOK = [ self::ORDER => 'offer-ordered', self::DECLINE => 'offer-declined', self::PAYMENT => 'payment-reported' ];

		/**	The longest reason a customer may give for declining, in characters	*/
		public const int REASON = 500;

		/**
		 *	Enter the kinds of the records and of the logbook entries of the portal part. Called where the portal is on
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool											Whether every kind was taken
		 */
		public static function register( array &$appData ): bool {

			$package = [ 'package' => \Nino\Modules\CrmDocuments::KEY ];
			$done = Logbook::addKinds( $appData, Hooks::PORTAL_KINDS, $package );

			foreach( self::LOGBOOK as $kind => $entry )
				$done = Records::addKind( $appData, $package + [ 'kind' => $kind, 'thing' => self::THING, 'purposes' => [], 'logbook' => $entry, 'owner' => [ self::class, 'clientOf' ], 'label' => [ self::class, 'label' ] ] ) && $done;

			return $done;
		}

		/**
		 *	The client that holds a document, as the core asks it before it keeps a record about the document: a record of the document of another client is refused
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$id
		 *
		 *	@return 	int|null									null for a document that is none
		 */
		public static function clientOf( array &$appData, string $id ): ?int {

			$row = preg_match( '/^[1-9][0-9]{0,17}$/D', $id ) === 1 ? Db::row( $appData, 'SELECT client_id FROM documents WHERE id = :id', [ 'id' => (int) $id ] ) : null;

			return $row === null ? null : (int) $row['client_id'];
		}

		/**
		 *	The document in a few words for the entry of the logbook: its number, else its title
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$id
		 *
		 *	@return 	string
		 */
		public static function label( array &$appData, string $id ): string {

			$row = preg_match( '/^[1-9][0-9]{0,17}$/D', $id ) === 1 ? Db::row( $appData, 'SELECT number, title FROM documents WHERE id = :id', [ 'id' => (int) $id ] ) : null;

			return $row === null ? '' : ( (string) ( $row['number'] ?? '' ) !== '' ? (string) $row['number'] : (string) $row['title'] );
		}

		/**
		 *	Whether an offer may be ordered: it is an offer, open or sent, and not past its validity day (an offer without one does not run out)
		 *
		 *	@param		array 		$row					category, state, valid_until
		 *
		 *	@return 	bool
		 */
		public static function orderable( array $row ): bool {

			return ( $row['category'] ?? '' ) === 'offer' && in_array( $row['state'] ?? '', [ 'open', 'sent' ], true ) === true && Documents::expired( $row + [ 'valid_until' => null ], date( 'Y-m-d' ) ) === false;
		}

		/**
		 *	The offer that holds the files of a project back from its client: a released offer of the client the project belongs to, in the project, that can still be ordered. Read only; the newest offer is the answer where there are several
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$project			The id of a project
		 *
		 *	@return 	array|null								id and label (the number, else the title) of the offer; null where no offer holds the files or the project is none, or has no client
		 */
		public static function holding( array &$appData, string $project ): ?array {

			$found = \Nino\Modules\Crm\Projects::get( $appData, $project );
			$client = $found === null || (string) $found['client'] === '' ? null : \Nino\Modules\Crm\Clients::byNumber( $appData, (string) $found['client'] );

			if( $client === null )
				return null;

			// The same offers the customer sees (Customer::visible()): released, finalised with a file, in a project of the client itself
			foreach( Db::rows( $appData, 'SELECT id, category, number, title, state, valid_until FROM documents WHERE client_id = :client AND project = :project AND category = \'offer\' AND released = 1 AND state IN ( \'open\', \'sent\' ) AND pdf_path != \'\' ORDER BY date DESC, id DESC', [ 'client' => (int) $client['id'], 'project' => (string) $found['id'] ] ) as $row )
				if( self::orderable( $row ) === true )
					return [ 'id' => (int) $row['id'], 'label' => (string) $row['number'] !== '' ? (string) $row['number'] : (string) $row['title'] ];

			return null;
		}

		/**
		 *	Whether an invoice may be reported as paid: it is an invoice, open or sent, finalised and released to the portal
		 *
		 *	@param		array 		$row					category, state, released (a bool) and pdf_path
		 *
		 *	@return 	bool
		 */
		public static function payable( array $row ): bool {

			return ( $row['category'] ?? '' ) === 'invoice' && in_array( $row['state'] ?? '', [ 'open', 'sent' ], true ) === true && ( $row['released'] ?? false ) === true && ( $row['pdf_path'] ?? '' ) !== '';
		}

		/**
		 *	The reason a customer wrote for declining: line breaks as \n, trimmed, no control character but the line break and the tab, no invisible mark of direction
		 *
		 *	@param		mixed			$posted
		 *
		 *	@return 	string|null								'' for none; null for one that is no text, no UTF-8 or longer than REASON characters
		 */
		public static function reason( mixed $posted ): ?string {

			if( $posted === null )
				return '';

			if( is_string( $posted ) === false || mb_check_encoding( $posted, 'UTF-8' ) === false )
				return null;

			$text = trim( (string) preg_replace( '/[^\P{Cc}\n\t]|[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', '', str_replace( [ "\r\n", "\r" ], "\n", $posted ) ) );

			return mb_strlen( $text, 'UTF-8' ) > self::REASON ? null : $text;
		}

		/**
		 *	What the page of an offer shows - the number, the title, the day, the validity, the lines, the sums, the VAT mode and the particulars of the company - as JSON. The same document gives the same text, so the hash of a record can be made again
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$document			As Documents::get() has it, finalised
		 *	@param		array 		$extra				What is shown beside it: sentence and consents (an order), reason (a decline)
		 *
		 *	@return 	string
		 */
		public static function shown( array &$appData, array $document, array $extra = [] ): string {

			$totals = Money::totals( $document['lines'], (string) $document['vat_mode'], (bool) $document['reverse_charge'] );
			$sums = [ 'net' => $totals['net'], 'vat' => [], 'gross' => $totals['gross'] ];

			foreach( $totals['rates'] as $rate => $part )
				$sums['vat'][] = [ 'rate' => (int) $rate, 'net' => (int) $part['net'], 'vat' => (int) $part['vat'] ];

			$lines = [];

			foreach( $document['lines'] as $index => $line )
				$lines[] = [ 'title' => (string) $line['title'], 'description' => (string) $line['description'], 'qty' => (int) $line['qty'], 'unit' => (string) $line['unit'], 'price_net' => (int) $line['price_net'], 'vat_rate' => (int) $line['vat_rate'], 'amount_net' => (int) $totals['amounts'][$index] ];

			$company = [];

			foreach( [ 'name' => 'general/name', 'address' => 'contact/address', 'country' => 'contact/country', 'email' => 'contact/email', 'phone' => 'contact/phone' ] as $field => $key )
				$company[$field] = trim( html_entity_decode( (string) \Nino\Html::resolveTextfill( $appData, '/project/company/'. $key ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );

			$company['tax_id'] = Settings::get( $appData, 'tax_id' );

			return self::json( [
				'document' => (int) $document['id'], 'number' => (string) $document['number'], 'title' => (string) $document['title'], 'date' => (string) $document['date'], 'valid_until' => (string) ( $document['valid_until'] ?? '' ),
				'project' => (string) $document['project'], 'vat_mode' => (string) $document['vat_mode'], 'reverse_charge' => (bool) $document['reverse_charge'], 'currency' => Settings::get( $appData, 'currency' ),
				'lines' => $lines, 'sums' => $sums, 'company' => $company,
			] + $extra );
		}

		/**
		 *	What the report of a payment shows: the number of the invoice, its sum in hundredths of the currency, the currency and the day of the report
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$document
		 *
		 *	@return 	string
		 */
		public static function paymentShown( array &$appData, array $document ): string {

			return self::json( [ 'document' => (int) $document['id'], 'number' => (string) $document['number'], 'gross' => (int) $document['gross'], 'currency' => Settings::get( $appData, 'currency' ), 'date' => gmdate( 'Y-m-d' ) ] );
		}

		/**
		 *	What the customers did with a document, the newest first: the orders, the declines and the reports of a payment
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *
		 *	@return 	array 											Each kind, at (the time of the record), name and email of the account and reason (a decline; '' for none)
		 */
		public static function answers( array &$appData, int $id ): array {

			$answers = [];

			foreach( Records::forThings( $appData, self::THING, [ $id ] ) as $record )
				if( in_array( $record['kind'], [ self::ORDER, self::DECLINE, self::PAYMENT ], true ) === true )
					$answers[] = [ 'kind' => $record['kind'], 'at' => (string) $record['at'], 'name' => (string) $record['member_name'], 'email' => (string) $record['member_email'], 'reason' => $record['kind'] === self::DECLINE ? self::reasonOf( $record ) : '' ];

			return $answers;
		}

		/**
		 *	The reason a decline kept
		 *
		 *	@param		array 		$record				A record of kind decline
		 *
		 *	@return 	string										'' for none
		 */
		public static function reasonOf( array $record ): string {

			$shown = json_decode( (string) ( $record['shown'] ?? '' ), true );

			return is_array( $shown ) === true && is_string( $shown['reason'] ?? null ) === true ? $shown['reason'] : '';
		}

		/**
		 *	The customer orders an offer: the consents it ticked, the record of the order and the step of the offer to accepted are one transaction
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it
		 *	@param		array 		$member				id, email and name of the account that orders
		 *	@param		int				$id						The offer
		 *	@param		string		$sentence			The words beside the box, as the customer read them
		 *	@param		array 		$offered			purpose => the sentence beside the box of a consent the page showed with the order
		 *	@param		array 		$given				The purposes of the offered boxes that were ticked
		 *	@param		array 		$source				ip and agent of the request, see Accounts::source()
		 *	@param		string|null	$hash					The hash of what the page showed; null for none to compare
		 *
		 *	@return 	array|string|null					document (accepted), record, consents (the records that were made) and mailed (how many mails the outbox took); or why not, see the class; null where the account is none of the client's
		 *
		 *	@throws		\PDOException							The lock was not got in time, or the database refused
		 */
		public static function order( array &$appData, array $client, array $member, int $id, string $sentence, array $offered, array $given, array $source, ?string $hash = null ): array|string|null {

			$why = 'state';
			$made = [ 'consents' => [], 'record' => null ];

			$answer = Write::inAccount( $appData, (int) $client['id'], (string) $member['id'], static function( \PDO $pdo ) use ( &$appData, $client, $member, $id, $sentence, $offered, $given, $source, $hash, &$why, &$made ): array|false {

				$document = self::looked( $appData, $pdo, $client, $id );

				if( $document === null || self::orderable( $document ) === false || $document['released'] !== true || $document['pdf_path'] === '' ) {
					$why = $document === null ? 'unknown' : 'state';

					return false;
				}

				$shown = self::shown( $appData, $document, [ 'sentence' => $sentence ] + ( $offered === [] ? [] : [ 'consents' => $offered ] ) );

				if( $hash !== null && hash_equals( Records::hash( $shown ), $hash ) === false ) {
					$why = 'shown';

					return false;
				}

				$consents = [];

				// The consents ticked beside the order, each looked at again inside the transaction: a client that holds one for the project has no second
				foreach( array_values( array_intersect( Consent::PURPOSES, $given, array_keys( $offered ) ) ) as $purpose ) {

					if( Consent::holding( $appData, (int) $client['id'], $purpose, (string) $document['project'] ) !== null )
						continue;

					$consent = Consent::give( $appData, $pdo, $client, $member, $purpose, (string) $document['project'], $source );

					if( is_string( $consent ) === true ) {
						$why = $consent;

						return false;
					}

					$consents[] = $consent;
				}

				// What the customer was shown keeps the ids of the consents it gave with the order: the assignment of the consents to the document
				$kept = $consents === [] ? $shown : self::json( (array) json_decode( $shown, true ) + [ 'given' => array_map( static fn( array $consent ): array => [ 'id' => $consent['id'], 'purpose' => $consent['purpose'] ], $consents ) ] );
				$record = self::record( $appData, $pdo, self::ORDER, $client, $member, $document, $kept, $source );

				if( is_string( $record ) === true ) {
					$why = $record;

					return false;
				}

				$moved = Documents::moveIn( $pdo, $id, 'accepted', date( 'Y-m-d' ) );

				if( $moved !== '' ) {
					$why = 'state';

					return false;
				}

				if( Notify::keep( $appData, $client, Notify::orderKey( (int) $record['id'] ) ) === false ) {
					$why = 'gone';

					return false;
				}

				$made = [ 'consents' => $consents, 'record' => $record ];

				return $made;
			} );

			if( $answer === null )
				return null;

			if( $answer === false )
				return $why;

			$document = (array) Documents::get( $appData, $id );

			return [ 'document' => $document, 'record' => $made['record'], 'consents' => $made['consents'], 'mailed' => self::tell( $appData, function() use ( &$appData, $document, $made, $client ): int|string { return Notify::ordered( $appData, $document, $made['record'], $client, $made['consents'] ); } ) ];
		}

		/**
		 *	The customer declines an offer: the record of the decline and the step of the offer to declined are one transaction
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$member
		 *	@param		int				$id
		 *	@param		string		$reason				As reason() has it, '' for none
		 *	@param		array 		$source
		 *	@param		string|null	$hash					The hash of what the page showed without a reason; null for none to compare
		 *
		 *	@return 	array|string|null					document (declined), record and mailed; or why not; null where the account is none of the client's
		 *
		 *	@throws		\PDOException
		 */
		public static function decline( array &$appData, array $client, array $member, int $id, string $reason, array $source, ?string $hash = null ): array|string|null {

			if( self::reason( $reason ) !== $reason )
				return 'reason';

			$why = 'state';
			$made = null;

			$answer = Write::inAccount( $appData, (int) $client['id'], (string) $member['id'], static function( \PDO $pdo ) use ( &$appData, $client, $member, $id, $reason, $source, $hash, &$why, &$made ): array|false {

				$document = self::looked( $appData, $pdo, $client, $id );

				if( $document === null || self::orderable( $document ) === false || $document['released'] !== true || $document['pdf_path'] === '' ) {
					$why = $document === null ? 'unknown' : 'state';

					return false;
				}

				if( $hash !== null && hash_equals( Records::hash( self::shown( $appData, $document, [ 'reason' => '' ] ) ), $hash ) === false ) {
					$why = 'shown';

					return false;
				}

				$record = self::record( $appData, $pdo, self::DECLINE, $client, $member, $document, self::shown( $appData, $document, [ 'reason' => $reason ] ), $source );

				if( is_string( $record ) === true ) {
					$why = $record;

					return false;
				}

				if( Documents::moveIn( $pdo, $id, 'declined', null ) !== '' ) {
					$why = 'state';

					return false;
				}

				if( Notify::keep( $appData, $client, Notify::declineKey( (int) $record['id'] ), 1 ) === false ) {
					$why = 'gone';

					return false;
				}

				$made = $record;

				return $record;
			} );

			if( $answer === null )
				return null;

			if( $answer === false )
				return $why;

			$document = (array) Documents::get( $appData, $id );

			return [ 'document' => $document, 'record' => $made, 'mailed' => self::tell( $appData, function() use ( &$appData, $document, $made, $client, $reason ): int|string { return Notify::declined( $appData, $document, $made, $client, $reason ); } ) ];
		}

		/**
		 *	The customer reports in the portal that it has paid an invoice: one record of kind payment, and nothing else - the state of the invoice stays as it is, because it is the owner who sees the money. One report for each invoice
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$member
		 *	@param		int				$id
		 *	@param		array 		$source
		 *
		 *	@return 	array|string|null					document, record and mailed; or why not (again: reported already); null where the account is none of the client's
		 *
		 *	@throws		\PDOException
		 */
		public static function payment( array &$appData, array $client, array $member, int $id, array $source ): array|string|null {

			$why = 'state';
			$made = null;

			$answer = Write::inAccount( $appData, (int) $client['id'], (string) $member['id'], static function( \PDO $pdo ) use ( &$appData, $client, $member, $id, $source, &$why, &$made ): array|false {

				$document = self::looked( $appData, $pdo, $client, $id );

				if( $document === null || self::payable( $document ) === false ) {
					$why = $document === null ? 'unknown' : 'state';

					return false;
				}

				foreach( Records::forThings( $appData, self::THING, [ $id ] ) as $earlier )
					if( $earlier['kind'] === self::PAYMENT ) {
						$why = 'again';

						return false;
					}

				$record = self::record( $appData, $pdo, self::PAYMENT, $client, $member, $document, self::paymentShown( $appData, $document ), $source );

				if( is_string( $record ) === true ) {
					$why = $record;

					return false;
				}

				if( Notify::keep( $appData, $client, Notify::paymentKey( (int) $record['id'] ), 1 ) === false ) {
					$why = 'gone';

					return false;
				}

				$made = $record;

				return $record;
			} );

			if( $answer === null )
				return null;

			if( $answer === false )
				return $why;

			$document = (array) Documents::get( $appData, $id );

			return [ 'document' => $document, 'record' => $made, 'mailed' => self::tell( $appData, function() use ( &$appData, $document, $made, $client ): int|string { return Notify::paid( $appData, $document, $made, $client ); } ) ];
		}

		/**
		 *	The document of the client by its id, read on the connection of the transaction: null for one that is none of the client's, a draft, or none
		 *
		 *	@param		array 		&$appData
		 *	@param		\PDO			$pdo
		 *	@param		array 		$client
		 *	@param		int				$id
		 *
		 *	@return 	array|null
		 */
		private static function looked( array &$appData, \PDO $pdo, array $client, int $id ): ?array {

			$statement = $pdo->prepare( 'SELECT id FROM documents WHERE id = :id AND client_id = :client AND state != \'draft\'' );
			$statement->execute( [ 'id' => $id, 'client' => (int) $client['id'] ] );

			return $statement->fetchColumn() === false ? null : Documents::get( $appData, $id );
		}

		/**
		 *	Keep a record about a document on the connection of the transaction
		 *
		 *	@return 	array|string
		 */
		private static function record( array &$appData, \PDO $pdo, string $kind, array $client, array $member, array $document, string $shown, array $source ): array|string {

			return Records::insert( $appData, $pdo, [
				'kind' => $kind, 'origin' => \Nino\Modules\CrmDocuments::KEY, 'source' => \Nino\Modules\CrmDocuments::KEY, 'client_id' => (int) $client['id'],
				'member' => [ 'id' => (string) $member['id'], 'email' => (string) $member['email'], 'name' => (string) $member['name'] ],
				'thing' => self::THING, 'thing_id' => (string) $document['id'], 'project' => (string) $document['project'], 'shown' => $shown,
			] + $source );
		}

		/**
		 *	The mail that follows a step that is kept: it never fails the step
		 *
		 *	@param		array 		&$appData
		 *	@param		\Closure	$mail
		 *
		 *	@return 	int|string								What the mail answers; 0 where it could not be made
		 */
		private static function tell( array &$appData, \Closure $mail ): int|string {

			try {
				return $mail();
			}
			catch( \Throwable $e ) {

				if( $e instanceof \Nino\Failure )
					throw $e;

				trigger_error( 'CrmDocuments: a mail about a document was not sent', E_USER_WARNING );

				return 0;
			}
		}

		/**
		 *	@param		array 		$data
		 *
		 *	@return 	string										JSON
		 */
		private static function json( array $data ): string {

			return (string) json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR );
		}
	}
}

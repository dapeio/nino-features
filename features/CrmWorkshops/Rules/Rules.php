<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\CrmWorkshops\Rules	see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules\CrmWorkshops {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Rules							What an event may be: the fields, their limits, the order of the moments and the way a state changes. Pure
	 *										functions of what they are handed - no database, no request - so that the endpoint answers with what they
	 *										say and the script of the page mirrors them (workshops.js holds the same numbers).
	 *
	 *										Text. The title, the place and the alt text of the banner are one line; the description and the terms are
	 *										plain text with paragraphs - a blank line starts a paragraph, a line break stays one. They are plain text
	 *										on purpose: an owner's markup is never put on a public page as it is, and the page that shows them later
	 *										escapes the text where it stands (and writes every bracket as &#91;) and makes the paragraphs and the line
	 *										breaks itself. What is kept is the text the owner typed, with the control characters left out - a null
	 *										byte, an escape, the separators of lines and the marks that turn the direction of the text; a text that is
	 *										not UTF-8 is refused. A bracket, a tag or a fill in it is a letter like any other.
	 *
	 *										Moments. 2026-12-10T18:30, the local time in the zone of the event: the zone of the website when the event was
	 *										made, kept beside it and never changed (an event does not move when the website's zone does). Seconds are
	 *										dropped. A time the zone does not have - the hour that daylight saving time skips - is refused at its field; one
	 *										it has twice (the clock put back) is the first. The end is not before the begin; the last day to sign up and the
	 *										last day to cancel are not after the begin; none of the three is set without a begin. The order is the order of
	 *										the instants, so a change of the clock between two moments is counted.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Rules {

		// The states, and the ones the owner may send a state to: draft -> open, then cancelled. full is no step of the owner: an open event is full with its
		// last confirmed seat and open again with a seat that is free (Registrations::balance()), so the registrations decide it and no button does. closed is no step
		// of the owner either: the closing of the event (Invoices) takes the event there once nobody who was there lacks an invoice. A cancelled or closed event is
		// history and does not change
		public const array STATES = [ 'draft', 'open', 'full', 'cancelled', 'closed' ];
		public const array TRANSITIONS = [
			'draft'     => [ 'open' ],
			'open'      => [ 'cancelled' ],
			'full'      => [ 'cancelled' ],
			'cancelled' => [],
			'closed'    => [],
		];

		// The states in which the fields may change
		public const array EDITABLE = [ 'draft', 'open', 'full' ];

		// The longest text of a field, in characters
		public const array LIMITS = [ 'title' => 120, 'location' => 160, 'description' => 5000, 'terms' => 5000, 'image_alt' => 160 ];

		// The largest price, in cents (the limit of the price in the editor of documents of the CRM), and the most seats
		public const int MAX_PRICE = 1000000000;
		public const int MAX_CAPACITY = 100000;

		// What an event needs to be opened: title, begin and place
		public const array OPEN_NEEDS = [ 'title', 'starts_at', 'location' ];

		// The longest address of a person (the CRM keeps a client's address to the same length) and the longest text of the fields of the second step, in characters: the
		// name, the company and the street are the fields of a client of the CRM, with the same limits, so that what a visitor typed is what a client can hold
		public const int EMAIL_MAX = 160;
		public const array PERSON_LIMITS = [ 'name' => 120, 'company' => 120, 'street' => 120, 'zip' => 12, 'city' => 80, 'country' => 2 ];

		// The shape of a postal code, as the CRM takes it
		public const string ZIP_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9 -]*$/D';

		// The reasons why nobody can sign up for a visible event, in the order they are told: cancelled, closed, over (the event is past), deadline (the last day to sign up is past)
		public const array CLOSED_REASONS = [ 'cancelled', 'closed', 'over', 'deadline' ];

		/**
		 *	A line: a text of one line, the control characters taken out, the white space of a line break or a tab a space, the ends trimmed
		 *
		 *	@param		string		$value
		 *
		 *	@return 	string|null								null for a text that is not UTF-8
		 */
		public static function line( string $value ): ?string {

			if( mb_check_encoding( $value, 'UTF-8' ) === false )
				return null;

			$value = (string) preg_replace( '/[\r\n\t]+/u', ' ', $value );
			$value = (string) preg_replace( '/[\p{Cc}\x{2028}\x{2029}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', '', $value );

			return trim( $value );
		}

		/**
		 *	A text with paragraphs: the line ends made \n, the control characters taken out (the \n stays), a tab a space, the spaces at the end of a line cut, never more than one blank line in a row, the ends trimmed
		 *
		 *	@param		string		$value
		 *
		 *	@return 	string|null								null for a text that is not UTF-8
		 */
		public static function text( string $value ): ?string {

			if( mb_check_encoding( $value, 'UTF-8' ) === false )
				return null;

			$value = (string) preg_replace( '/\r\n?/u', "\n", $value );
			$value = (string) preg_replace( '/\t/u', ' ', $value );
			$value = (string) preg_replace( '/[^\P{Cc}\n]|[\x{2028}\x{2029}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', '', $value );
			$value = (string) preg_replace( '/[ ]+\n/u', "\n", $value );
			$value = (string) preg_replace( '/\n{3,}/u', "\n\n", $value );

			return trim( $value );
		}

		/**
		 *	A moment as the editor posts it - 2026-12-10T18:30, a space for the T allowed, seconds dropped - as the text it is kept as
		 *
		 *	@param		mixed			$value
		 *
		 *	@return 	string|null								null for a text that is no moment and for a day that does not exist; '' is no moment either, the caller asks first
		 */
		public static function moment( mixed $value ): ?string {

			if( is_string( $value ) === false || preg_match( '/^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})(?::\d{2})?$/D', trim( $value ), $found ) !== 1 )
				return null;

			[ , $year, $month, $day, $hour, $minute ] = array_map( 'intval', $found );

			if( $year < 1970 || $year > 2100 || checkdate( $month, $day, $year ) === false || $hour > 23 || $minute > 59 )
				return null;

			return sprintf( '%04d-%02d-%02dT%02d:%02d', $year, $month, $day, $hour, $minute );
		}

		/**
		 *	The instant of a local moment in a zone
		 *
		 *	@param		string		$moment				2026-12-10T18:30
		 *	@param		string		$zone					A timezone identifier
		 *
		 *	@return 	int|null									Seconds; null for a time the zone does not have (the hour daylight saving time skips) and for a moment or a zone that is none
		 */
		public static function instant( string $moment, string $zone ): ?int {

			try {
				$date = \DateTimeImmutable::createFromFormat( 'Y-m-d\TH:i', $moment, new \DateTimeZone( $zone ) );
			}
			catch( \Exception $e ) {
				return null;
			}

			// A time in the skipped hour is moved on by the zone, and the text it comes back as is not the one that went in
			if( $date === false || $date->format( 'Y-m-d\TH:i' ) !== $moment )
				return null;

			$instant = $date->getTimestamp();

			// A time the clock shows twice is read as the first of the two (PHP takes the second): a quarter of an hour, half an hour or an hour earlier, the same wall time
			foreach( [ 3600, 1800 ] as $back )
				if( ( new \DateTimeImmutable( '@'. ( $instant - $back ) ) )->setTimezone( $date->getTimezone() )->format( 'Y-m-d\TH:i' ) === $moment )
					return $instant - $back;

			return $instant;
		}

		/**
		 *	A whole number from what a post carries: a number, or a string of digits
		 *
		 *	@param		mixed			$value
		 *
		 *	@return 	int|null									null for anything else (a float, a sign, a space, a bool)
		 */
		public static function whole( mixed $value ): ?int {

			if( is_int( $value ) === true )
				return $value;

			return is_string( $value ) === true && preg_match( '/^\d{1,12}$/D', $value ) === 1 ? (int) $value : null;
		}

		/**
		 *	The fields of an event from what was posted, checked
		 *
		 *	A field the post leaves out stays what $current holds, or the default of a new event. The ones it names are checked in the order of
		 *	the card: title, description, location, begin and end, seats, the last days, price, the terms, the alt text
		 *
		 *	@param		array 		$posted				What the page posted
		 *	@param		array 		$current			The event as it is kept, [] for a new one
		 *	@param		string		$zone					The zone of the event: its own where it exists, the website's for a new one
		 *
		 *	@return 	array											[ 'values' => the fields, 'error' => null or [ status, message, code, params, field ] ]
		 */
		public static function fields( array $posted, array $current = [], string $zone = 'UTC' ): array {

			$values = [
				'title'          => (string) ( $current['title'] ?? '' ),
				'description'    => (string) ( $current['description'] ?? '' ),
				'location'       => (string) ( $current['location'] ?? '' ),
				'starts_at'      => $current['starts_at'] ?? null,
				'ends_at'        => $current['ends_at'] ?? null,
				'capacity'       => $current['capacity'] ?? null,
				'signup_until'   => $current['signup_until'] ?? null,
				'cancel_until'   => $current['cancel_until'] ?? null,
				'price_cents'    => (int) ( $current['price_cents'] ?? 0 ),
				'terms'          => (string) ( $current['terms'] ?? '' ),
				'image_alt'      => (string) ( $current['image_alt'] ?? '' ),
			];

			foreach( [ 'title' => 'line', 'description' => 'text', 'location' => 'line' ] as $field => $kind ) {

				if( array_key_exists( $field, $posted ) === false )
					continue;

				$error = self::textField( $values, $field, $posted[$field], $kind );

				if( $error !== null )
					return [ 'values' => $values, 'error' => $error ];
			}

			if( $values['title'] === '' )
				return [ 'values' => $values, 'error' => [ 400, 'the title is missing', 'crm_workshops_title_missing', [], 'title' ] ];

			foreach( [ 'starts_at', 'ends_at' ] as $field ) {

				if( array_key_exists( $field, $posted ) === false )
					continue;

				$moment = self::optionalMoment( $posted[$field] );

				if( $moment === false || ( $moment !== null && self::instant( $moment, $zone ) === null ) )
					return [ 'values' => $values, 'error' => $moment === false ? [ 400, 'not a moment', 'crm_workshops_moment_invalid', [], $field ] : [ 400, 'the zone has no such time', 'crm_workshops_moment_gap', [], $field ] ];

				$values[$field] = $moment;
			}

			if( array_key_exists( 'capacity', $posted ) === true ) {

				$empty = $posted['capacity'] === null || $posted['capacity'] === '';
				$seats = $empty === true ? null : self::whole( $posted['capacity'] );

				if( $empty === false && ( $seats === null || $seats < 1 || $seats > self::MAX_CAPACITY ) )
					return [ 'values' => $values, 'error' => [ 400, 'not a number of seats', 'crm_workshops_capacity_invalid', [ self::MAX_CAPACITY ], 'capacity' ] ];

				$values['capacity'] = $seats;
			}

			foreach( [ 'signup_until', 'cancel_until' ] as $field ) {

				if( array_key_exists( $field, $posted ) === false )
					continue;

				$moment = self::optionalMoment( $posted[$field] );

				if( $moment === false || ( $moment !== null && self::instant( $moment, $zone ) === null ) )
					return [ 'values' => $values, 'error' => $moment === false ? [ 400, 'not a moment', 'crm_workshops_moment_invalid', [], $field ] : [ 400, 'the zone has no such time', 'crm_workshops_moment_gap', [], $field ] ];

				$values[$field] = $moment;
			}

			if( array_key_exists( 'price_cents', $posted ) === true ) {

				$price = self::whole( $posted['price_cents'] );

				if( $price === null || $price < 0 || $price > self::MAX_PRICE )
					return [ 'values' => $values, 'error' => [ 400, 'not a price', 'crm_workshops_price_invalid', [], 'price_cents' ] ];

				$values['price_cents'] = $price;
			}

			foreach( [ 'terms' => 'text', 'image_alt' => 'line' ] as $field => $kind ) {

				if( array_key_exists( $field, $posted ) === false )
					continue;

				$error = self::textField( $values, $field, $posted[$field], $kind );

				if( $error !== null )
					return [ 'values' => $values, 'error' => $error ];
			}

			return [ 'values' => $values, 'error' => self::order( $values, $zone ) ];
		}

		/**
		 *	The error of an event that does not hold together, null for one that does: the order of the moments, the moments that need a begin
		 *
		 *	@param		array 		$values				The fields
		 *	@param		string		$zone					The zone of the event
		 *
		 *	@return 	array|null								[ status, message, code, params, field ]
		 */
		public static function order( array $values, string $zone = 'UTC' ): ?array {

			// The instants, not the texts: the order holds over a change of the clock. A moment the zone cannot place (a stored one, edited by hand) is read as UTC
			$at = static fn( ?string $moment ): int => $moment === null ? 0 : ( self::instant( $moment, $zone ) ?? (int) strtotime( $moment. ' UTC' ) );

			foreach( [ 'ends_at', 'signup_until', 'cancel_until' ] as $field )
				if( $values[$field] !== null && $values['starts_at'] === null )
					return [ 400, 'the moment needs a begin', 'crm_workshops_moment_needs_start', [], $field ];

			if( $values['ends_at'] !== null && $at( $values['ends_at'] ) < $at( $values['starts_at'] ) )
				return [ 400, 'the end is before the begin', 'crm_workshops_end_before_start', [], 'ends_at' ];

			foreach( [ 'signup_until' => 'crm_workshops_signup_after_start', 'cancel_until' => 'crm_workshops_cancel_after_start' ] as $field => $code )
				if( $values[$field] !== null && $at( $values[$field] ) > $at( $values['starts_at'] ) )
					return [ 400, 'the moment is after the begin', $code, [], $field ];

			return null;
		}

		/**
		 *	What is missing to open an event
		 *
		 *	@param		array 		$values				The fields
		 *
		 *	@return 	array|null								[ status, message, code, params, field ] for the first thing missing; null where nothing is
		 */
		public static function openable( array $values ): ?array {

			foreach( self::OPEN_NEEDS as $field )
				if( $values[$field] === null || $values[$field] === '' )
					return [ 409, 'the event needs a title, a begin and a place to be opened', 'crm_workshops_open_incomplete', [], $field ];

			return null;
		}

		/**
		 *	The states an event in a state may go to
		 *
		 *	@param		string		$state
		 *
		 *	@return 	array
		 */
		public static function next( string $state ): array {

			return self::TRANSITIONS[$state] ?? [];
		}

		/**
		 *	The hash of a text that a person was shown: what a sign-up keeps beside it and what the form carries to be compared by, so that a text that changed meanwhile is not agreed to
		 *
		 *	@param		string		$text
		 *
		 *	@return 	string										64 hexadecimal characters
		 */
		public static function hash( string $text ): string {

			return hash( 'sha256', $text );
		}

		/**
		 *	An address as a person types it into the first step: trimmed, ASCII, one @ and a domain, nothing a header line, a fill or a shortcode could be made of. The domain of an
		 *	address in a script other than ASCII is written as punycode, as a mail server reads it; a local part that is not ASCII is refused. Two spellings that differ in case alone
		 *	are one address (key), a "+" tag is a part of the address
		 *
		 *	@param		mixed			$value
		 *
		 *	@return 	array|null								[ 'email' => the address as it is mailed, 'key' => the address as it is compared ]; null for one that is none
		 */
		public static function email( mixed $value ): ?array {

			if( is_string( $value ) === false )
				return null;

			$value = trim( $value );
			$at = strrpos( $value, '@' );

			if( $at === false || $at === 0 )
				return null;

			$domain = substr( $value, $at + 1 );

			// An international domain is the punycode of it
			if( preg_match( '/[^\x00-\x7f]/', $domain ) === 1 && function_exists( 'idn_to_ascii' ) === true ) {

				$ascii = idn_to_ascii( $domain, IDNA_NONTRANSITIONAL_TO_ASCII, INTL_IDNA_VARIANT_UTS46 );
				$domain = $ascii === false ? $domain : $ascii;
				$value = substr( $value, 0, $at + 1 ). $domain;
			}

			if( strlen( $value ) > self::EMAIL_MAX || preg_match( '/^[A-Za-z0-9._%+\'-]+@[A-Za-z0-9.-]+$/D', $value ) !== 1 || filter_var( $value, FILTER_VALIDATE_EMAIL ) === false )
				return null;

			return [ 'email' => $value, 'key' => strtolower( $value ) ];
		}

		/**
		 *	The fields of the second step, from what the form posted: the name (asked for), the company, the street, the postal code, the city and the country - each one line, the
		 *	control characters taken out, the limits of the fields of a client of the CRM. The country is one of the codes the form offers
		 *
		 *	@param		array 		$posted
		 *	@param		array 		$countries		The codes the form offers
		 *	@param		bool			$strict				Whether the street, the postal code, the city and the country are asked for too (what an invoice needs), else the name alone
		 *
		 *	@return 	array											[ 'values' => the fields, 'error' => null or the first of the errors, 'errors' => every refused field => [ status, message, code, params, field ] ]
		 */
		public static function person( array $posted, array $countries, bool $strict = true ): array {

			$values = [ 'name' => '', 'company' => '', 'street' => '', 'zip' => '', 'city' => '', 'country' => '' ];
			$required = $strict === true ? [ 'name', 'street', 'zip', 'city', 'country' ] : [ 'name' ];
			$errors = [];

			foreach( self::PERSON_LIMITS as $field => $max ) {

				$value = $posted[$field] ?? '';
				$text = is_string( $value ) === true ? self::line( $value ) : null;

				if( $text === null ) {
					$errors[$field] = [ 400, 'not a text', 'crm_workshops_text_invalid', [], $field ];
					continue;
				}

				if( $field === 'country' )
					$text = strtoupper( str_replace( ' ', '', $text ) );

				if( $text === '' && in_array( $field, $required, true ) === true )
					$errors[$field] = [ 400, 'the field is missing', 'crm_workshops_field_missing', [], $field ];
				else if( mb_strlen( $text ) > $max )
					$errors[$field] = [ 400, 'the text is too long', 'crm_workshops_text_long', [ $max ], $field ];
				else if( $text !== '' && ( ( $field === 'zip' && preg_match( self::ZIP_PATTERN, $text ) !== 1 ) || ( $field === 'country' && in_array( $text, $countries, true ) === false ) ) )
					$errors[$field] = [ 400, 'not a '. $field, 'crm_workshops_field_invalid', [], $field ];
				else
					$values[$field] = $text;
			}

			return [ 'values' => $values, 'error' => $errors === [] ? null : reset( $errors ), 'errors' => $errors ];
		}

		/**
		 *	Why nobody can sign up for an event, null where somebody can: an event that is cancelled or closed, one that is over (its end, or its begin where it has no end, is
		 *	before the clock), one whose last day to sign up has gone by - the begin of the event where it has no last day. An event that is full can be signed up for - the person waits. A draft is not visible at all and has
		 *	no reason: the caller does not ask
		 *
		 *	@param		array 		$event				A row of events
		 *	@param		int				$clock				Seconds
		 *
		 *	@return 	string|null								One of CLOSED_REASONS
		 */
		public static function closed( array $event, int $clock ): ?string {

			if( $event['state'] === 'cancelled' )
				return 'cancelled';

			if( $event['state'] === 'closed' )
				return 'closed';

			$zone = (string) $event['timezone'];
			$last = $event['ends_at'] ?? $event['starts_at'];
			$over = $last === null ? null : self::instant( (string) $last, $zone );

			if( $over !== null && $over < $clock )
				return 'over';

			// The last day to sign up; none is the begin of the event
			$moment = $event['signup_until'] ?? $event['starts_at'];
			$until = $moment === null ? null : self::instant( (string) $moment, $zone );

			return $until !== null && $until < $clock ? 'deadline' : null;
		}

		/**
		 *	The moment until which a participant can cancel: the last day to cancel the owner set, else the begin of the event
		 *
		 *	@param		array 		$event
		 *
		 *	@return 	int|null									Seconds; null for an event without a begin
		 */
		public static function cancelBy( array $event ): ?int {

			$moment = $event['cancel_until'] ?? $event['starts_at'];

			return $moment === null ? null : self::instant( (string) $moment, (string) $event['timezone'] );
		}

		/**
		 *	The seats that are free: the capacity less the confirmed, never below nothing; null for an event with no limit
		 *
		 *	@param		int|null	$capacity
		 *	@param		int				$confirmed
		 *
		 *	@return 	int|null
		 */
		public static function free( ?int $capacity, int $confirmed ): ?int {

			return $capacity === null ? null : max( 0, $capacity - $confirmed );
		}

		/**
		 *	Set a field of text: the text made, its length checked
		 *
		 *	@param		array 		&$values
		 *	@param		string		$field
		 *	@param		mixed			$value
		 *	@param		string		$kind					line or text
		 *
		 *	@return 	array|null								The error, null where the field is set
		 */
		private static function textField( array &$values, string $field, mixed $value, string $kind ): ?array {

			if( is_string( $value ) === false )
				return [ 400, 'not a text', 'crm_workshops_text_invalid', [], $field ];

			$text = $kind === 'line' ? self::line( $value ) : self::text( $value );

			if( $text === null )
				return [ 400, 'not a text', 'crm_workshops_text_invalid', [], $field ];

			if( mb_strlen( $text ) > self::LIMITS[$field] )
				return [ 400, 'the text is too long', 'crm_workshops_text_long', [ self::LIMITS[$field] ], $field ];

			$values[$field] = $text;

			return null;
		}

		/**
		 *	A moment that may be left out
		 *
		 *	@param		mixed			$value
		 *
		 *	@return 	string|false|null					The moment, null for none (null or the empty text), false for a text that is no moment
		 */
		private static function optionalMoment( mixed $value ): string|false|null {

			if( $value === null || ( is_string( $value ) === true && trim( $value ) === '' ) )
				return null;

			return self::moment( $value ) ?? false;
		}
	}
}

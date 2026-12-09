<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	use Nino\Modules\Crm\Settings;

	/**
	 *	Greeting		The card that opens the start page of the portal, a section of its own with no heading: the greeting of the hour with the name of the account, a sentence and up to two particulars, three lines the owner
	 *								switches on and off in the settings (greet_hello, greet_sentence, greet_facts; each on until it is taken away, all three off draw no card, and a line that is off is neither drawn nor read - no count is made and
	 *								no element is looked at).
	 *
	 *								The hour is the server's, in the timezone of the site (the zone a package answers to the hook /crm/portal/zone, else the one php runs in), because the portal works without a script: early from 5 to 7,
	 *								morning 8 to 10, noon 11 to 13, afternoon 14 to 16, evening 17 to 21 and night 22 to 4, whole hours. The clock is clock(): it reads a time the test of the module puts in $appData and else time().
	 *
	 *								The name is the one the account has on the page of its data, as plain text: it enters the markup escaped (the brackets of a shortcode with it) and a sentence with %s is drawn for an account that has a
	 *								name only. Without a name the greeting is the formula alone, with no comma.
	 *
	 *								The sentence is one of the elements of the type /crm-greetings that fit: visible, with a text of at most SENTENCE_MAX characters and no control character, in the language of the page (a language without the
	 *								sentence takes the native one's), and with each choice one of OPTIONS - the file is plain php anybody can edit, and a sentence with another value is never drawn. Those that fit are the sentences of the hour
	 *								of the day or of any hour, together with those of the weekday (monday, friday, weekend) or of any weekday; on the 24th to the 26th of December and on the 31st of December and the 1st of January only the
	 *								sentences of that occasion (christmas, new-year). The name of the last one drawn is kept in the session (LAST) so that it does not come twice in a row, where another one fits.
	 *
	 *								The particulars are the last visit ("You were last here today", "yesterday", "n days ago"; the first one "Glad you are here") and one number since the last visit - the first entry of the point fresh that says
	 *								a fact and has more than nothing (Fresh). The card carries the part of the day as data-part. Nothing is stored by a page view, and a visitor and a member of no client get nothing.
	 *
	 *	@package						Dape/Nino
	 */
	class Greeting {

		/**	The element type of the sentences, and the session value that keeps the name of the last one drawn	*/
		public const string TYPE = '/crm-greetings';
		private const string FILE = '/elements/crm-greetings.php';
		public const string LAST = './crm/portal/greeting/last';

		/**	The hook that asks for the timezone of the site: the listener answers zone, the name of a timezone	*/
		public const string ZONE = '/crm/portal/zone';

		/**	The time the clock reads in a test: a unix time in $appData, else time()	*/
		public const string CLOCK = './crm/portal/greeting/clock';

		/**	The first hour of each part of the day, in the order of the day (the hours before the first belong to the last)	*/
		public const array PHASES = [ 5 => 'early', 8 => 'morning', 11 => 'noon', 14 => 'afternoon', 17 => 'evening', 22 => 'night' ];

		/**	The setting of each line of the card	*/
		public const array LINES = [ 'hello' => 'greet_hello', 'sentence' => 'greet_sentence', 'facts' => 'greet_facts' ];

		/**	The longest a sentence is drawn: the length the type allows	*/
		public const int SENTENCE_MAX = 200;

		/**	The choices of a sentence: the options of the fields of the type, the first of each the one that fits always	*/
		public const array OPTIONS = [
			'daytime'		=> [ 'any', 'early', 'morning', 'noon', 'afternoon', 'evening', 'night' ],
			'weekday'		=> [ 'any', 'monday', 'friday', 'weekend' ],
			'occasion'	=> [ 'none', 'christmas', 'new-year' ],
		];

		/**	What separates the particulars	*/
		private const string SEPARATOR = ' · ';

		/**	What the name of an account and the text of a sentence may not hold: control characters and the marks that turn the direction of a text around	*/
		private const string UNSAFE = '/[\x00-\x1F\x7F\x{202A}-\x{202E}\x{2066}-\x{2069}]/u';

		/**	The shape of the name of an element	*/
		private const string ELEMENT = '/^[A-Za-z0-9][A-Za-z0-9_-]{0,99}$/D';

		/**
		 *	The moment the card is drawn for
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	int												A unix time; the one put into $appData where a test sets one, else the time of the server
		 */
		public static function clock( array &$appData ): int {

			return is_int( $appData[self::CLOCK] ?? null ) === true ? $appData[self::CLOCK] : time();
		}

		/**
		 *	The zone of the site: the one a package answers to the hook ZONE, else the one php runs in
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	\DateTimeZone
		 */
		public static function zone( array &$appData ): \DateTimeZone {

			$ask = [ 'zone' => null ];
			\Nino\Callbacks::doCallbacks( $appData, self::ZONE, $ask );
			$name = is_array( $ask ) === true && is_string( $ask['zone'] ?? null ) === true ? $ask['zone'] : '';

			return new \DateTimeZone( $name !== '' && in_array( $name, \DateTimeZone::listIdentifiers(), true ) === true ? $name : date_default_timezone_get() );
		}

		/**
		 *	The names of the sentences the install unit of the package brings to the type, read from the file of the unit so that the list is kept in one place
		 *
		 *	@return 	array											The names; [] where the file cannot be read, so that no sentence is taken for one the unit brings
		 */
		public static function seeded(): array {

			$file = dirname( __DIR__ ). '/install'. self::FILE;
			$data = is_file( $file ) === true ? ( static fn( string $file ): mixed => include $file )( $file ) : [];
			$names = [];

			foreach( is_array( $data ) === true ? $data : [] as $bucket )
				foreach( is_array( $bucket ) === true ? array_keys( $bucket ) : [] as $name )
					if( $name !== '*' )
						$names[(string) $name] = true;

			return array_map( 'strval', array_keys( $names ) );
		}

		/**
		 *	The notification of the kernel that an element was written or deleted ('/nino/elements/committed'): a sentence the unit brings that the owner deleted for good is remembered as deleted, so that applying the unit once more
		 *	does not bring it back, and one that is made anew under its name is forgotten (Projects::keepRemoved(), the way the four phases are kept)
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$change			operation, type, uri and locale
		 *
		 *	@return 	void
		 */
		public static function callbackCommitted( array &$appData, mixed &$change ): void {

			if( is_array( $change ) === true && ( $change['type'] ?? '' ) === self::TYPE )
				\Nino\Modules\Crm\Projects::keepRemoved( $appData, self::TYPE, self::seeded(), $change );
		}

		/**
		 *	The part of the day an hour belongs to
		 *
		 *	@param		int				$hour					0 to 23
		 *
		 *	@return 	string										early, morning, noon, afternoon, evening or night
		 */
		public static function phase( int $hour ): string {

			$phase = 'night';

			foreach( self::PHASES as $from => $name )
				if( $hour >= $from )
					$phase = $name;

			return $phase;
		}

		/**
		 *	The day of the year that has sentences of its own
		 *
		 *	@param		int				$month				1 to 12
		 *	@param		int				$day					1 to 31
		 *
		 *	@return 	string										christmas (24 to 26 December), new-year (31 December and 1 January) or none
		 */
		public static function occasion( int $month, int $day ): string {

			return match( true ) {
				$month === 12 && $day >= 24 && $day <= 26 => 'christmas',
				( $month === 12 && $day === 31 ) || ( $month === 1 && $day === 1 ) => 'new-year',
				default => 'none',
			};
		}

		/**
		 *	The pool of sentences a weekday has
		 *
		 *	@param		int				$weekday			1 (Monday) to 7 (Sunday)
		 *
		 *	@return 	string										monday, friday, weekend, or any for a day that has no pool of its own
		 */
		public static function weekday( int $weekday ): string {

			return match( $weekday ) {
				1 => 'monday',
				5 => 'friday',
				6, 7 => 'weekend',
				default => 'any',
			};
		}

		/**
		 *	The name of an account as the greeting says it
		 *
		 *	@param		array 		$member				As Members::current() has it
		 *
		 *	@return 	string										Plain text, not escaped; '' for an account with no name
		 */
		public static function name( array $member ): string {

			return trim( (string) preg_replace( self::UNSAFE, '', (string) ( $member['name'] ?? '' ) ) );
		}

		/**
		 *	The card
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it
		 *	@param		array 		$member				As Members::current() has it
		 *
		 *	@return 	string										Markup; '' where all three lines are switched off, or where none of them has anything to say
		 */
		public static function card( array &$appData, array $client, array $member ): string {

			$settings = Settings::all( $appData );
			$on = array_map( static fn( string $key ): bool => ( $settings[$key] ?? '1' ) === '1', self::LINES );

			if( in_array( true, $on, true ) === false )
				return '';

			$moment = ( new \DateTimeImmutable( '@'. self::clock( $appData ) ) )->setTimezone( self::zone( $appData ) );
			$phase = self::phase( (int) $moment->format( 'G' ) );
			$name = self::name( $member );
			$lines = '';

			if( $on['hello'] === true )
				$lines .= View::draw( $appData, 'greeting-hello', [ '[[text]]' => View::text( $appData, '/feature/crm-portal/greeting/hello-'. $phase ). ( $name === '' ? '' : ', '. View::esc( $name ) ) ] );

			$sentence = $on['sentence'] === true ? self::sentence( $appData, $moment, $name ) : null;

			if( $sentence !== null )
				$lines .= View::draw( $appData, 'greeting-sentence', [ '[[lang]]' => $sentence['lang'] === '' ? '' : ' lang="'. View::esc( $sentence['lang'] ). '"', '[[text]]' => $sentence['text'] ] );

			$facts = $on['facts'] === true ? self::facts( $appData, $client, $moment ) : [];

			if( $facts !== [] )
				$lines .= View::draw( $appData, 'greeting-facts', [ '[[facts]]' => implode( self::SEPARATOR, $facts ) ] );

			return $lines === '' ? '' : View::draw( $appData, 'greeting', [ '[[phase]]' => $phase, '[[lines]]' => $lines ] );
		}

		/**
		 *	A sentence that fits the moment, other than the one drawn last where another fits
		 *
		 *	@param		array 		&$appData
		 *	@param		\DateTimeImmutable	$moment		In the zone of the site
		 *	@param		string		$name					The name of the account; '' for none
		 *
		 *	@return 	array|null								text (escaped, the name in it) and lang ('' where the sentence is in the language of the page); null where none fits or the type is not there
		 */
		private static function sentence( array &$appData, \DateTimeImmutable $moment, string $name ): ?array {

			// A project that took the type away has no sentence, and the kernel is not asked for what is not there (it says so with a warning at every page)
			if( \Nino\Filesystem::fileExists( $appData, self::FILE ) === false )
				return null;

			$hits = \Nino\Elements::queryElements( $appData, self::TYPE, [], '*', [] );

			if( is_array( $hits ) === false )
				return null;

			$occasion = self::occasion( (int) $moment->format( 'n' ), (int) $moment->format( 'j' ) );
			$phases = [ 'any', self::phase( (int) $moment->format( 'G' ) ) ];
			$weekdays = [ 'any', self::weekday( (int) $moment->format( 'N' ) ) ];
			$fits = [];

			foreach( $hits as $hit ) {

				$uri = (string) ( $hit['.uri'] ?? '' );
				$id = \Nino\Elements::getElementUriFromUri( $uri );
				$element = preg_match( self::ELEMENT, $id ) === 1 ? \Nino\Elements::getElementWithFallback( $appData, $uri, '' ) : false;

				if( is_array( $element ) === false || in_array( $element['hidden'] ?? false, [ true, 1, '1' ], true ) === true )
					continue;

				// What the file holds for a choice is one of its options or nothing, which is the option that always fits: a sentence with another value - the file is plain php anybody can edit - is not drawn
				$choices = [];

				foreach( self::OPTIONS as $field => $options ) {

					$value = $element[$field] ?? null;
					$value = $value === null || $value === '' ? $options[0] : $value;

					if( is_string( $value ) === false || in_array( $value, $options, true ) === false )
						continue 2;

					$choices[$field] = $value;
				}

				// A day with an occasion draws the sentences of the occasion and no others; any other day those of the hour and the weekday, which add up
				if( $occasion !== 'none' ? $choices['occasion'] !== $occasion : ( $choices['occasion'] !== 'none' || in_array( $choices['daytime'], $phases, true ) === false || in_array( $choices['weekday'], $weekdays, true ) === false ) )
					continue;

				$text = trim( (string) preg_replace( self::UNSAFE, '', is_string( $element['text'] ?? null ) === true ? $element['text'] : '' ) );

				if( $text === '' || mb_strlen( $text, 'UTF-8' ) > self::SENTENCE_MAX || ( $name === '' && str_contains( $text, '%s' ) === true ) )
					continue;

				// The text is made safe first and the name after it: the name is put in as the characters it is
				$fits[$id] = [ 'text' => str_replace( '%s', View::esc( $name ), View::esc( $text ) ), 'lang' => is_string( $element['.lang'] ?? null ) === true && preg_match( '/^[a-z]{2,3}(?:-[A-Za-z0-9]{2,8})*$/D', $element['.lang'] ) === 1 ? $element['.lang'] : '' ];
			}

			if( $fits === [] )
				return null;

			// Not the one that came last, where another fits; the name of the one that comes is kept for the next page
			$last = \Nino\Runtime::getSessionValue( $appData, self::LAST, '' );
			$ids = array_keys( $fits );
			$others = array_values( array_filter( $ids, static fn( string|int $id ): bool => (string) $id !== $last ) );
			$pool = $others === [] ? $ids : $others;
			$id = (string) $pool[random_int( 0, count( $pool ) - 1 )];

			\Nino\Runtime::setSessionValue( $appData, self::LAST, $id );

			return $fits[$id];
		}

		/**
		 *	The particulars: when the account was here before and one number of what came in since - the first entry of the point fresh that has a fact and more than nothing
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		\DateTimeImmutable	$moment		In the zone of the site
		 *
		 *	@return 	array											Up to two lines, escaped; the first visit has one
		 */
		private static function facts( array &$appData, array $client, \DateTimeImmutable $moment ): array {

			$since = Fresh::since( $appData );

			if( $since === null )
				return [ View::text( $appData, '/feature/crm-portal/greeting/first' ) ];

			$then = ( new \DateTimeImmutable( '@'. $since ) )->setTimezone( $moment->getTimezone() )->setTime( 0, 0 );
			$days = max( 0, (int) $then->diff( $moment->setTime( 0, 0 ) )->format( '%r%a' ) );
			$facts = [ $days === 0 ? View::text( $appData, '/feature/crm-portal/greeting/today' ) : ( $days === 1 ? View::text( $appData, '/feature/crm-portal/greeting/yesterday' ) : View::text( $appData, '/feature/crm-portal/greeting/days', [ '{count}' => (string) $days ] ) ) ];

			foreach( Fresh::counts( $appData, $client ) as $news ) {

				if( $news['fact'] === null )
					continue;

				$facts[] = View::text( $appData, $news['fact'][$news['count'] === 1 ? 'one' : 'many'], [ '{count}' => (string) $news['count'] ] );
				break;
			}

			return $facts;
		}
	}
}

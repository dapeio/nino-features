<?php
declare(strict_types=1);

namespace Nino\Modules\CrmDates {

	use Nino\Modules\Events;
	use Nino\Modules\CrmPortal\Chrome;
	use Nino\Modules\CrmPortal\View;

	/**
	 *	Portal		The dates in the portal of the customer: the page /portal/dates, the card and the key figure of the start page, the button that subscribes to the calendar, and the zone of the site for the greeting. The page is drawn by
	 *						the shortcode [crm-dates-portal] (guarded, and for a client whose gate has no step pending), the route of the install unit names the features crm-dates and crm-portal and answers only while both are on.
	 *
	 *						WHAT A CLIENT SEES is what upcoming() reads: the dates of the client - the rows of the table of the package that name the client, whose element carries the group of that client (Dates::groupOf(), k-0003) - that are not over
	 *						and begin within the days Events looks ahead (its setting), as Events selects them (Events::dates(): a date that has begun and is not over is in it, a day is over when its day ends), soonest first, in the language of the
	 *						page with the fallback to the native one. A date of another group, of none, of a group that is no slug (Events keeps it for nobody), one a row names for another client and one with no row - made by hand in the Elements panel,
	 *						and nobody's until the owner says whose - is not the client's, and neither is any date of a client that is switched off: the portal lets that account in nowhere. The dates for everyone, which carry no group, are no part of
	 *						this page. Where the type of Events cannot be read the page says so, and the card and the key figure say nothing; an empty list is the sentence that nothing is coming. The calendar file of one date, /.events/<slug>.ics,
	 *						is Events' own route (its rule is the group of the member signed in, which is the group of the client) and so is the feed, /.events.ics; the portal host answers for both (the point owned).
	 *
	 *						Every value of a date enters the markup through View::esc(), in ONE pass: the parts are templates of the project below /templates/crm-dates-portal, and the two calls of Events that draw a link - [event-ics] of a date and
	 *						[event-feed] - are drawn with \Nino\Html::renderSource() on their own, the source being a slug that matches Events::NAME and nothing a visitor typed, and their html is put in as a token that nothing reads a second time.
	 *						Nothing is stored here.
	 *
	 *	@package						Dape/Nino
	 */
	class Portal {

		/**	The page of the portal, as the Element-URI of the route the unit makes, and the folder of its parts as files of the project	*/
		public const string URI = '/portal/dates';
		public const string DIRECTORY = '/templates/crm-dates-portal';

		/**	The key of the package's entries at the points of the portal, which is where the card finds what load() read	*/
		public const string KEY = 'dates';

		/**	The classes of the portal's own design that a part wears: the button of a link into a calendar, the card of a row	*/
		public const string BUTTON = 'crm-btn crm-btn--secondary crm-btn--holds';
		public const string BUTTON_SMALL = 'crm-btn crm-btn--secondary crm-btn--small crm-btn--holds';
		public const string CARD = 'crm-card';

		/**	The root of the words of the package in the portal	*/
		public const string WORDS = '/feature/crm-dates/';

		/**	How far ahead the card of the start page looks, in days, and the prefix of the id of a row, which the card links to	*/
		public const int DAYS = 30;
		public const string ANCHOR = 'date-';

		/**
		 *	[crm-dates-portal]
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	string
		 */
		public static function doDates( array &$appData, array $args ): string {

			// The classes of the portal are not there where it is removed: the shortcode draws nothing then, on a page of the project as well
			if( \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === false )
				return '';

			return Chrome::guarded( $appData, static function() use ( &$appData, $args ): string {

				[ $client, $pending ] = Chrome::standing( $appData );

				// The portal's own gate (Chrome::gated()) answers for a visitor and a client with a step pending below as well; the sentence stays so that the head with the actions is not drawn for either, and the dates are not asked for them
				if( $client === null || $pending !== '' )
					return Chrome::gated( $appData, static fn( array $client ): string => '' );

				$head = View::draw( $appData, 'head', [ '[[title]]' => View::esc( (string) \Nino\Html::resolveTextfill( $appData, '/_nino/webpage'. self::URI. '/title' ) ), '[[actions]]' => Chrome::doActions( $appData, [] ) ] );

				$classes = \Nino\Feature::classes( $args );

				return $head. Chrome::gated( $appData, static function( array $client ) use ( &$appData, $classes ): string {

					return self::page( $appData, $client, $classes );
				} );
			} );
		}

		/**
		 *	'/nino/http/response/GET://portal/dates': where the portal is not on the route is a page that is not there - the answer is a 404 with no page in it. The route the unit installs names the features and the kernel does not
		 *	answer it then; a route of a project that does not name them reaches this answer
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackResponse( array &$appData, array &$request ): void {

			if( \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === true )
				return;

			$request['/nino/http/response']['statusCode'] = 404;
			$request['/nino/http/response']['body'] = '';
		}

		/**
		 *	The dates of a client that are coming, soonest first
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it
		 *
		 *	@return 	array|string							Records of Events::dates(), each with its element; the word Dates::state() gives where the type of Events cannot be read
		 *
		 *	@throws		\PDOException							The database cannot be read
		 */
		public static function upcoming( array &$appData, array $client ): array|string {

			$state = Dates::state( $appData );

			if( $state !== 'ok' )
				return $state;

			$group = Dates::groupOf( $client );

			// A number that is no number of a client has no group, and a date of no group is for everyone and so no client's
			if( $group === '' )
				return [];

			$elements = [];

			foreach( Dates::rows( $appData, (int) $client['id'] ) as [ $name ] ) {

				if( preg_match( Dates::ID, $name ) !== 1 )
					continue;

				$element = \Nino\Elements::getElementWithFallback( $appData, Dates::TYPE. '/'. $name, '' );

				if( is_array( $element ) === true && Dates::slug( $element['group'] ?? null ) === $group )
					$elements[] = $element;
			}

			return Events::dates( $appData, $elements, 'upcoming', $group );
		}

		/**
		 *	What the package reads once for the start page (the point gather): the card and the key figure take it from the context
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array|null	$project
		 *
		 *	@return 	array|string							As upcoming() has it
		 */
		public static function load( array &$appData, array $client, ?array $project ): array|string {

			return self::upcoming( $appData, $client );
		}

		/**
		 *	The card of the dates: a row for each date of the next DAYS days, the first rows of the start page and the way to the rest
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$context			The context of the page, with what load() read in packages
		 *
		 *	@return 	string										'' where nothing is coming or the portal has no page for the dates
		 */
		public static function card( array &$appData, array &$context ): string {

			$limit = Events::now( $appData )->modify( '+'. self::DAYS. ' days' );
			$dates = array_values( array_filter( self::coming( $appData, $context ), static fn( array $date ): bool => $date['start'] <= $limit ) );
			$rows = [];

			foreach( array_slice( $dates, 0, \Nino\Modules\CrmPortal\Start::ROWS ) as $date ) {

				$href = View::address( $appData, self::URI, '#'. self::ANCHOR. rawurlencode( (string) $date['slug'] ) );

				if( $href === '' )
					return '';

				$rows[] = \Nino\Modules\CrmPortal\Start::row( $appData, [ 'title' => (string) $date['title'], 'href' => $href, 'meta' => (string) $date['place'], 'extra' => self::when( $appData, $date, true ), 'pill' => '', 'important' => false, 'new' => false ] );
			}

			if( $rows === [] )
				return '';

			$more = count( $dates ) - count( $rows );

			return View::draw( $appData, 'start-list', [ '[[rows]]' => implode( "\n\t\t\t\t", $rows ) ] )
				. ( $more > 0 ? View::draw( $appData, 'start-more', [ '[[href]]' => View::esc( View::address( $appData, self::URI ) ), '[[text]]' => View::text( $appData, self::WORDS. 'card/more', [ '{count}' => (string) $more ] ) ] ) : '' );
		}

		/**
		 *	The key figure of the next date: its day, and when it is - today, tomorrow or in some days
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$context
		 *
		 *	@return 	array|null								href, value and sub; null where nothing is coming or the portal has no page for the dates
		 */
		public static function tile( array &$appData, array &$context ): ?array {

			$next = self::coming( $appData, $context )[0] ?? null;
			$href = View::address( $appData, self::URI );

			if( $next === null || $href === '' )
				return null;

			$moment = Events::now( $appData );
			$days = max( 0, (int) $moment->setTime( 0, 0 )->diff( $next['start']->setTime( 0, 0 ) )->format( '%r%a' ) );
			$sub = match( $days ) {
				0 => View::plain( $appData, self::WORDS. 'tile/today' ),
				1 => View::plain( $appData, self::WORDS. 'tile/tomorrow' ),
				default => View::plain( $appData, self::WORDS. 'tile/days', [ '{days}' => (string) $days ] ),
			};

			return [ 'href' => $href, 'value' => self::short( $appData, $next['start'] ), 'sub' => $sub ];
		}

		/**
		 *	The button of the head of the page: the subscription to the calendar of Events, drawn by its own call
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	string										'' where Events draws no feed (its setting is off)
		 */
		public static function button( array &$appData, array $client ): string {

			$feed = \Nino\Html::renderSource( $appData, '[event-feed]', \Nino\Html::context( $appData ) );

			return trim( $feed ) === '' ? '' : View::draw( $appData, 'head-calendar', [ '[[button]]' => self::BUTTON, '[[feed]]' => $feed ], [], self::DIRECTORY );
		}

		/**
		 *	'/crm/portal/zone': the zone the site's clock runs in, which the greeting of the portal reads the hour in
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$ask					zone, which this fills
		 *
		 *	@return 	void
		 */
		public static function callbackZone( array &$appData, array &$ask ): void {

			$ask['zone'] = Events::zone( $appData )->getName();
		}

		/**
		 *	When a date takes place, in the words of the page: the day as Events writes it and the time - "all day" for a day, the end for a date that ends the same day, the day of the end for one that goes on
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$date					A record of Events::dates()
		 *	@param		bool			$short				Only where it begins: the day and the time, as far as a row of a card has room for (the portal does not let its extra wrap)
		 *
		 *	@return 	string										Plain text, not escaped
		 */
		public static function when( array &$appData, array $date, bool $short = false ): string {

			$day = Events::pattern( $appData, $date['start'], true );

			if( $date['allDay'] === true )
				return $day. ', '. View::plain( $appData, self::WORDS. 'portal/all-day' );

			$time = Events::pattern( $appData, $date['start'], false );
			$end = $date['end'];

			if( $end === null || $short === true )
				return $day. ', '. $time;

			if( $end->format( 'Y-m-d' ) === $date['start']->format( 'Y-m-d' ) )
				return $day. ', '. $time. '–'. Events::pattern( $appData, $end, false );

			return $day. ', '. $time. ' '. View::plain( $appData, self::WORDS. 'portal/until' ). ' '. Events::pattern( $appData, $end, true ). ', '. Events::pattern( $appData, $end, false );
		}

		/**
		 *	The dates that are coming for the page that asks: what load() read, or what the page reads itself where it was not given any
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$context
		 *
		 *	@return 	array											Records as upcoming() has them; none where they cannot be read
		 */
		private static function coming( array &$appData, array &$context ): array {

			$dates = array_key_exists( self::KEY, (array) ( $context['packages'] ?? [] ) ) === true ? $context['packages'][self::KEY] : self::upcoming( $appData, $context['client'] );

			return is_array( $dates ) === true ? $dates : [];
		}

		/**
		 *	The page for a client that may read it: the list of its dates, or the sentence that says why there is none
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		string		$classes			As Feature::classes() has them
		 *
		 *	@return 	string
		 */
		private static function page( array &$appData, array $client, string $classes ): string {

			try {
				$dates = self::upcoming( $appData, $client );
			}
			catch( \PDOException $e ) {

				// A database that cannot be read is not a list with nothing in it: the page says it cannot be reached
				trigger_error( 'CrmDates: the dates of a client could not be read ('. get_class( $e ). ')', E_USER_WARNING );
				$dates = 'unreadable';
			}

			if( is_array( $dates ) === false || $dates === [] )
				return View::draw( $appData, 'dates-empty', [ '[[classes]]' => $classes, '[[empty]]' => Chrome::emptyState( $appData, 'calendar', View::text( $appData, self::WORDS. 'portal/'. ( is_array( $dates ) === true ? 'empty' : 'unavailable' ) ), 'crm-dates__empty' ) ], [], self::DIRECTORY );

			$moment = Events::now( $appData );
			$rows = '';

			foreach( $dates as $date )
				$rows .= self::row( $appData, $date, $moment );

			return View::draw( $appData, 'dates', [ '[[classes]]' => $classes, '[[rows]]' => $rows ], [], self::DIRECTORY );
		}

		/**
		 *	One row of the list: the day, the title, the time, the place and the link that puts the date into a calendar app
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$date					A record of Events::dates()
		 *	@param		\DateTimeImmutable	$moment
		 *
		 *	@return 	string
		 */
		private static function row( array &$appData, array $date, \DateTimeImmutable $moment ): string {

			$slug = (string) $date['slug'];

			// The link is Events' call, and Events draws it for a name of its own form only: a date whose name is of another form has no calendar file
			$link = preg_match( '~^'. Events::NAME. '$~D', $slug ) === 1 ? \Nino\Html::renderSource( $appData, '[event-ics text="'. $slug. '"]', \Nino\Html::context( $appData ) ) : '';
			$running = $date['start'] <= $moment;

			return View::draw( $appData, 'date', [
				'[[slug]]'		=> View::esc( $slug ),
				'[[anchor]]'	=> View::esc( self::ANCHOR. $slug ),
				'[[card]]'		=> self::CARD,
				'[[state]]'		=> $running === true ? ' crm-dates__row--running' : '',
				'[[iso]]'			=> View::esc( $date['start']->format( $date['allDay'] === true ? 'Y-m-d' : 'Y-m-d\TH:i' ) ),
				'[[day]]'			=> View::esc( $date['start']->format( 'd' ) ),
				'[[month]]'		=> View::esc( self::month( $appData, $date['start'] ) ),
				'[[title]]'		=> View::esc( (string) $date['title'] ),
				'[[running]]'	=> $running === true ? View::draw( $appData, 'pill', [ '[[tone]]' => 'info', '[[text]]' => View::text( $appData, self::WORDS. 'portal/running' ) ] ) : '',
				'[[when]]'		=> View::esc( self::when( $appData, $date ) ),
				'[[place]]'		=> $date['place'] === '' ? '' : View::draw( $appData, 'date-place', [ '[[place]]' => View::esc( (string) $date['place'] ) ], [], self::DIRECTORY ),
				'[[ics]]'			=> trim( $link ) === '' ? '' : View::draw( $appData, 'date-ics', [ '[[button]]' => self::BUTTON_SMALL, '[[link]]' => $link ], [], self::DIRECTORY ),
			], [], self::DIRECTORY );
		}

		/**
		 *	The month of a date, short, in the language of the page: the intl extension's where it is loaded, else the number with a dot
		 *
		 *	@param		array 		&$appData
		 *	@param		\DateTimeImmutable	$moment
		 *
		 *	@return 	string										Plain text, not escaped
		 */
		private static function month( array &$appData, \DateTimeImmutable $moment ): string {

			if( extension_loaded( 'intl' ) === true ) {

				$formatter = new \IntlDateFormatter( \Nino\Locales::getCurrentLocale( $appData ), \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, $moment->getTimezone(), \IntlDateFormatter::GREGORIAN, 'LLL' );
				$text = $formatter->format( $moment );

				if( is_string( $text ) === true && $text !== '' )
					return $text;
			}

			return $moment->format( 'm' ). '.';
		}

		/**
		 *	A day as the key figure writes it: the day and the short month in the order the language has them (12. Dez., Dec 12), else the day and the month as numbers
		 *
		 *	@param		array 		&$appData
		 *	@param		\DateTimeImmutable	$moment
		 *
		 *	@return 	string										Plain text, not escaped
		 */
		private static function short( array &$appData, \DateTimeImmutable $moment ): string {

			if( extension_loaded( 'intl' ) === true && class_exists( \IntlDatePatternGenerator::class ) === true ) {

				$locale = \Nino\Locales::getCurrentLocale( $appData );
				$pattern = ( new \IntlDatePatternGenerator( $locale ) )->getBestPattern( 'MMMd' );
				$text = $pattern === false ? false : ( new \IntlDateFormatter( $locale, \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, $moment->getTimezone(), \IntlDateFormatter::GREGORIAN, $pattern ) )->format( $moment );

				if( is_string( $text ) === true && $text !== '' )
					return $text;
			}

			return $moment->format( 'd.m.' );
		}
	}
}

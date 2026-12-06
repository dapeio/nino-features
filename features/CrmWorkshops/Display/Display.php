<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\CrmWorkshops\Display	see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules\CrmWorkshops {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Display						How the fields of an event are written for a visitor, on the page and in a mail: a moment in the zone of the event and the language of the
	 *										reader, the price as the final price, the name of a country. Every function returns text and no markup: the mails and the page escape the values where
	 *										they put them in.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Display {

		/**	The paragraph of a text of the owner, and the break inside it: the piece of markup of a text that has no template of its own	*/
		private const string PARAGRAPH = '<p>[[text]]</p>';
		private const string LINE = '[[line]]<br>';

		/**
		 *	A moment of an event in its zone and the language of the reader: a day with its weekday and a time (2026-12-10T18:30 is "Donnerstag, 10. Dezember 2026, 18:30" in German)
		 *
		 *	@param		string		$moment				2026-12-10T18:30
		 *	@param		string		$zone					The zone of the event
		 *	@param		string		$locale				The language of the reader, de_DE
		 *	@param		bool			$time					Whether the time stands with the day
		 *
		 *	@return 	string
		 */
		public static function moment( string $moment, string $zone, string $locale, bool $time = true ): string {

			$instant = Rules::instant( $moment, $zone );

			if( $instant === null )
				return str_replace( 'T', ' ', $moment );

			if( class_exists( '\\IntlDateFormatter' ) === true ) {

				$formatter = new \IntlDateFormatter( $locale, \IntlDateFormatter::FULL, $time === true ? \IntlDateFormatter::SHORT : \IntlDateFormatter::NONE, new \DateTimeZone( $zone ) );

				// FULL puts a word between the day and the time ("um", "at"); the pattern keeps a comma, which reads the same in every language of the site
				$pattern = $formatter->getPattern();
				$pattern = (string) preg_replace( "/[\\s,]*(?:'um'|'at'|'à'|'a las'|'alle')[\\s,]*/u", ', ', $pattern );
				$formatter->setPattern( $pattern );

				$written = $formatter->format( $instant );

				if( is_string( $written ) === true && $written !== '' )
					return str_replace( "\u{202F}", ' ', $written );
			}

			return ( new \DateTimeImmutable( '@'. $instant ) )->setTimezone( new \DateTimeZone( $zone ) )->format( $time === true ? 'Y-m-d H:i' : 'Y-m-d' );
		}

		/**
		 *	The day of a moment in its zone and the language of the reader, as short as the language writes a date: 10.12.2026 in German, Dec 10, 2026 in English
		 *
		 *	@param		string		$moment				2026-12-10T18:30
		 *	@param		string		$zone					The zone of the event
		 *	@param		string		$locale				The language of the reader, de_DE
		 *
		 *	@return 	string										The day as 2026-12-10 where the library has no formatter for the language
		 */
		public static function day( string $moment, string $zone, string $locale ): string {

			$instant = Rules::instant( $moment, $zone );

			if( $instant === null )
				return substr( $moment, 0, 10 );

			if( class_exists( '\\IntlDateFormatter' ) === true ) {

				$written = ( new \IntlDateFormatter( $locale, \IntlDateFormatter::MEDIUM, \IntlDateFormatter::NONE, new \DateTimeZone( $zone ) ) )->format( $instant );

				if( is_string( $written ) === true && $written !== '' )
					return str_replace( "\u{202F}", ' ', $written );
			}

			return substr( $moment, 0, 10 );
		}

		/**
		 *	The time of a moment alone, written as the time of the begin is: 6:30 PM in English, 18:30 in German
		 *
		 *	@param		string		$moment
		 *	@param		string		$zone
		 *	@param		string		$locale
		 *
		 *	@return 	string
		 */
		public static function clock( string $moment, string $zone, string $locale ): string {

			$instant = Rules::instant( $moment, $zone );

			if( $instant !== null && class_exists( '\\IntlDateFormatter' ) === true ) {

				$written = ( new \IntlDateFormatter( $locale, \IntlDateFormatter::NONE, \IntlDateFormatter::SHORT, new \DateTimeZone( $zone ) ) )->format( $instant );

				if( is_string( $written ) === true && $written !== '' )
					return str_replace( "\u{202F}", ' ', $written );
			}

			return substr( $moment, 11, 5 );
		}

		/**
		 *	The begin and the end of an event as one line: the begin, and the end after a dash - the time alone when it is the same day
		 *
		 *	@param		array 		$event
		 *	@param		string		$locale
		 *
		 *	@return 	string										'' for an event without a begin
		 */
		public static function range( array $event, string $locale ): string {

			if( $event['starts_at'] === null )
				return '';

			$zone = (string) $event['timezone'];
			$begin = self::moment( (string) $event['starts_at'], $zone, $locale );

			if( $event['ends_at'] === null || $event['ends_at'] === $event['starts_at'] )
				return $begin;

			if( substr( (string) $event['ends_at'], 0, 10 ) === substr( (string) $event['starts_at'], 0, 10 ) )
				return $begin. ' – '. self::clock( (string) $event['ends_at'], $zone, $locale );

			return $begin. ' – '. self::moment( (string) $event['ends_at'], $zone, $locale );
		}

		/**
		 *	A price in cents as the final price in euros: 3500 is "35,00 €" in German
		 *
		 *	@param		int				$cents
		 *	@param		string		$locale
		 *
		 *	@return 	string
		 */
		public static function price( int $cents, string $locale ): string {

			if( class_exists( '\\NumberFormatter' ) === true ) {

				$written = ( new \NumberFormatter( $locale, \NumberFormatter::CURRENCY ) )->formatCurrency( $cents / 100, 'EUR' );

				if( is_string( $written ) === true && $written !== '' )
					return str_replace( "\u{00A0}", ' ', $written );
			}

			return number_format( $cents / 100, 2, ',', '.' ). ' €';
		}

		/**
		 *	The name of a country in the language of the reader
		 *
		 *	@param		string		$code					DE
		 *	@param		string		$locale
		 *
		 *	@return 	string										The code where the name is not known
		 */
		public static function country( string $code, string $locale ): string {

			if( class_exists( '\\Locale' ) === true ) {

				$name = \Locale::getDisplayRegion( '-'. $code, $locale );

				if( $name !== '' && $name !== $code )
					return $name;
			}

			return $code;
		}

		/**
		 *	A text of a person with paragraphs as html: a blank line starts a paragraph, a line break stays one; every character of html and every bracket is written as an entity, so that nothing the
		 *	page is drawn with afterwards reads it
		 *
		 *	@param		string		$text
		 *
		 *	@return 	string
		 */
		public static function paragraphs( string $text ): string {

			$html = '';

			foreach( preg_split( '/\n{2,}/', trim( $text ) ) ?: [] as $paragraph )
				if( trim( $paragraph ) !== '' )
					$html .= strtr( self::PARAGRAPH, [ '[[text]]' => implode( strtr( self::LINE, [ '[[line]]' => '' ] ), explode( "\n", \Nino\Modules\CrmPortal\View::esc( $paragraph ) ) ) ] );

			return $html;
		}

		/**
		 *	The start of a text as one line, cut at a number of characters with a sign of the cut: the description of a page
		 *
		 *	@param		string		$text
		 *	@param		int				$max
		 *
		 *	@return 	string
		 */
		public static function excerpt( string $text, int $max = 160 ): string {

			$line = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );

			if( mb_strlen( $line ) <= $max )
				return $line;

			return rtrim( mb_substr( $line, 0, $max - 1 ), " ,.;:-" ). '…';
		}
	}
}

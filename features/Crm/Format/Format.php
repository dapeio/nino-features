<?php
declare(strict_types=1);

namespace Nino\Modules\Crm {

	/**
	 *	Format		How the core writes what several parts show: a day as the language of the reader writes it (day()) and a country by its name in a language (country()). The money of the documents is
	 *							the documents', the name of a document its own.
	 *
	 *	@package						Dape/Nino
	 */
	class Format {

		/**
		 *	A Y-m-d as the language of the reader writes it: German (de, de_AT, de_CH) 24.11.2026; American English (en_US and a bare en) 11/24/2026, the order of the month, the day and the year; any other English (en_GB, en_AU)
		 *	24/11/2026. Every other language is written 2026-11-24, the one order that nobody reads as another: a reader of a language the core has no habit for is not shown a day that can be two
		 *
		 *	@param		string		$date					Y-m-d
		 *	@param		string		$locale				The language the page or the mail is written in for this reader, a locale of the site (en_US) or a bare language (en)
		 *
		 *	@return 	string										'' for anything that is not a day written Y-m-d
		 */
		public static function day( string $date, string $locale ): string {

			if( preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $found ) !== 1 )
				return '';

			$language = strtolower( (string) strstr( $locale. '_', '_', true ) );

			return match( true ) {
				$language === 'de' => $found[3]. '.'. $found[2]. '.'. $found[1],
				$language === 'en' && in_array( $locale, [ 'en', 'en_US' ], true ) === true => $found[2]. '/'. $found[3]. '/'. $found[1],
				$language === 'en' => $found[3]. '/'. $found[2]. '/'. $found[1],
				default => $date,
			};
		}

		/**
		 *	The name of a country in a language where the intl extension is loaded, its code where it is not
		 *
		 *	@param		string		$code					Two capital letters
		 *	@param		string		$locale				The language the name is written in, a locale of the site (de_DE)
		 *
		 *	@return 	string
		 */
		public static function country( string $code, string $locale ): string {

			if( extension_loaded( 'intl' ) === false || preg_match( '/^[A-Z]{2}$/D', $code ) !== 1 || preg_match( \Nino\Locales::PATTERN, $locale ) !== 1 )
				return $code;

			$name = \Locale::getDisplayRegion( '-'. $code, $locale );

			return $name === '' ? $code : $name;
		}
	}
}

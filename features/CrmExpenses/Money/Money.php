<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExpenses {

	/**
	 *	Money		Cents in whole numbers: an amount a person writes as cents and back, and the part of an amount that counts. No float anywhere. The reading is the one of the documents of the CRM (the package runs without them, so the code is its
	 *						own): 1.234,56, 1234,56, 1234.56 and -12,5 are numbers, the dots of the German form group three digits and need the comma behind them, 12,345, 1.234, 1e3, +5, a blank inside, a currency sign and an
	 *						empty text are none. The text is cut by the caller with the trim() of PHP before it is read - a non-breaking space is none of what trim() cuts, so that it is no number here either.
	 *						0, 0,00 and -0 are read as 0: that an entry has no amount of 0 is a rule of the entries (Entries), not of the reading.
	 *						The cases of tests/money-cases.json are run by the suite; the script of the surface runs the same ones.
	 *
	 *	@package						Dape/Nino
	 */
	class Money {

		/**	The largest amount, in cents: 10 000 000,00	*/
		public const int MAX = 1000000000;

		/**	The non-breaking space between a number and its currency	*/
		public const string NBSP = "\u{00A0}";

		/**
		 *	A number written by a person as cents
		 *
		 *	@param		string		$text
		 *
		 *	@return 	int|null									Cents; null for any other text and for one past MAX
		 */
		public static function parse( string $text ): ?int {

			$value = self::parseNumber( $text, 2 );

			return $value === null || abs( $value ) > self::MAX ? null : $value;
		}

		/**
		 *	A number with up to $decimals decimals as a whole number of its smallest part
		 *
		 *	@param		string		$text
		 *	@param		int				$decimals
		 *
		 *	@return 	int|null
		 */
		public static function parseNumber( string $text, int $decimals ): ?int {

			$german = '/^(-?)(\d{1,3}(?:\.\d{3})+),(\d{1,'. $decimals. '})$/D';
			$plain = '/^(-?)(\d{1,15})(?:[.,](\d{1,'. $decimals. '}))?$/D';

			// 1.000 is a thousand where it is German and one where it is English: a number of one to three digits, a dot and three more is neither
			if( preg_match( '/^-?\d{1,3}\.\d{3}$/D', $text ) === 1 )
				return null;

			if( preg_match( $german, $text, $found ) === 1 )
				$found[2] = str_replace( '.', '', $found[2] );
			elseif( preg_match( $plain, $text, $found ) !== 1 )
				return null;

			$fraction = str_pad( $found[3] ?? '', $decimals, '0' );
			$value = (int) ( $found[2]. $fraction );

			return $found[1] === '-' ? -$value : $value;
		}

		/**
		 *	Cents as 1.234,56 - or, in English, as 1,234.56 -, the currency behind a non-breaking space
		 *
		 *	@param		int				$cents
		 *	@param		string		$currency			'' for the number alone
		 *	@param		bool			$english
		 *
		 *	@return 	string
		 */
		public static function format( int $cents, string $currency = '', bool $english = false ): string {

			$text = ( $cents < 0 ? '-' : '' ). self::group( intdiv( abs( $cents ), 100 ), $english === true ? ',' : '.' ). ( $english === true ? '.' : ',' ). sprintf( '%02d', abs( $cents ) % 100 );

			return $currency === '' ? $text : $text. self::NBSP. $currency;
		}

		/**
		 *	The part of an amount that counts: amount x share / 100, in whole numbers, rounded half away from zero - a negative amount (a refund) is rounded as its positive: -1001 at 70 is -701, and 5 at 70 (3,5) is 4
		 *
		 *	@param		int				$amount				Cents
		 *	@param		int				$share				Percent, 0 to 100
		 *
		 *	@return 	int												Cents
		 */
		public static function share( int $amount, int $share ): int {

			$part = intdiv( abs( $amount ) * $share + 50, 100 );

			return $amount < 0 ? -$part : $part;
		}

		/**
		 *	A whole number with a sign between the groups of three digits
		 *
		 *	@param		int				$number
		 *	@param		string		$sign					The dot of German, the comma of English
		 *
		 *	@return 	string
		 */
		private static function group( int $number, string $sign ): string {

			return (string) preg_replace( '/\B(?=(\d{3})+(?!\d))/', $sign, (string) $number );
		}
	}
}

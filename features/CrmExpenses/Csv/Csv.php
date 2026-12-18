<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExpenses {

	/**
	 *	Csv		The form of the cells and lines of the journal, as the files of a tax adviser take it: UTF-8 with the byte order mark, a semicolon between the cells, CRLF at the end of a line, the amounts as the German books write them (1234,56, a minus for a refund, no thousands
	 *				mark, no currency) and the days as d.m.Y. The package has its own code for it, so that it runs without the package of the documents.
	 *
	 *				A cell of TEXT that begins with = + - @, a tab or a carriage return is led by an apostrophe, so that a spreadsheet reads it as text and never as a formula; a null byte is dropped. An AMOUNT is no text: it has no apostrophe, also where it
	 *				begins with the minus, because a cell with an apostrophe is a word that a sum does not add. A cell that holds a semicolon, a quote or a line break is quoted, a quote inside it doubled.
	 *
	 *	@package						Dape/Nino
	 */
	class Csv {

		/**	The first bytes of a file that the spreadsheets read as UTF-8	*/
		public const string BOM = "\xEF\xBB\xBF";

		/**	What leads a cell that a spreadsheet takes for a formula	*/
		private const string FORMULA = "=+-@\t\r";

		/**
		 *	A cell of text made safe: no null byte, led by an apostrophe where a spreadsheet would read a formula. It is not yet quoted - line() does that
		 *
		 *	@param		string		$text
		 *
		 *	@return 	string
		 */
		public static function text( string $text ): string {

			$text = str_replace( "\0", '', $text );

			return $text !== '' && str_contains( self::FORMULA, $text[0] ) === true ? '\''. $text : $text;
		}

		/**
		 *	An amount in cents as the German books write it: 1234,56, a minus for a refund, no thousands mark, no currency, and never an apostrophe
		 *
		 *	@param		int				$cents
		 *
		 *	@return 	string
		 */
		public static function amount( int $cents ): string {

			return ( $cents < 0 ? '-' : '' ). intdiv( abs( $cents ), 100 ). ','. sprintf( '%02d', abs( $cents ) % 100 );
		}

		/**
		 *	A day as the books write it, whatever language the page is in
		 *
		 *	@param		string		$day					Y-m-d
		 *
		 *	@return 	string										d.m.Y; '' for anything that is no day
		 */
		public static function day( string $day ): string {

			return \Nino\Modules\Crm\Format::day( $day, 'de_DE' );
		}

		/**
		 *	The cells of a line joined by the semicolon, each quoted where it holds a semicolon, a quote or a line break
		 *
		 *	@param		array 		$cells
		 *
		 *	@return 	string
		 */
		public static function line( array $cells ): string {

			return implode( ';', array_map( static fn( string $cell ): string => preg_match( '/[;"\r\n]/', $cell ) === 1 ? '"'. str_replace( '"', '""', $cell ). '"' : $cell, array_map( 'strval', $cells ) ) );
		}

		/**
		 *	The file: the lines, each ended by CRLF, behind the byte order mark
		 *
		 *	@param		array 		$lines				Each as line() made it
		 *
		 *	@return 	string
		 */
		public static function file( array $lines ): string {

			return self::BOM. implode( "\r\n", $lines ). "\r\n";
		}
	}
}

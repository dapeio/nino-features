<?php
declare(strict_types=1);

namespace Nino\Modules\CrmDocuments {

	/**
	 *	Glyphs		Which characters of a document the PDF cannot print. The sheet of the feature Pdf sets its text in WinAnsi (Windows-1252) in every font it has, the twelve standard ones and the TrueType files of the project alike, and a character
	 *						that code page cannot carry is turned by iconv (//TRANSLIT) - and where iconv has no turn for it, it is printed as a question mark. A document that is finalised is the books and is written once: a question mark in the name of
	 *						a client or in a line is a mistake in a legal paper, which nobody sees before the file is there. So the finalising asks first (Finalise::unprintable()), and a text that holds such a character is refused with the character and the field.
	 *
	 *						The feature Pdf has no question for it (a wish: Pdf::unprintable( $appData, $text ) that answers the characters its layout cannot draw), so this class asks the code page itself, the way the sheet does:
	 *						the soft hyphen, the zero width space, the joiners and the byte order mark are dropped by the sheet - nothing of them is printed, so they are named like any other character that stands for nothing; a character that iconv turns into letters (an l with a stroke into l) is printed as those letters and is not named here;
	 *						a character that iconv cannot turn is the one that is named - and so is one that iconv turns into nothing, a combining mark that stands alone: nothing of it would be printed, and what stands on the paper is not what
	 *						the owner wrote - and so is an emoji that iconv turns into signs of its own (a face into ":-)"), which the sheet would print in its place. An ordinary blank and a line break are no such character. What the sheet draws in a font of the project that lacks a glyph the code page has is not looked at: that is a question of the font.
	 *
	 *						What is asked is everything the package hands to Pdf: the texts of the document, the frozen client, the particulars of the seller the footer shows, the currency and the tokens other packages add. What the layout
	 *						of Pdf brings itself - the texts of the project the template names, such as the name and the address of the company - is Pdf's own and is not looked at here.
	 */
	class Glyphs {

		// What the sheet drops before it encodes: nothing of it is printed. The texts that are saved lose these characters (Lines::normal()); what is in the books from before is refused here, with its field, and never changed:
		// a document that is finalised is made again from what it holds, so its file has the bytes it had
		private const array DROPPED = [ "\u{AD}", "\u{200B}", "\u{200C}", "\u{200D}", "\u{FEFF}" ];

		/**
		 *	The first character of a text that the PDF would print as a question mark or as nothing
		 *
		 *	@param		string		$text					UTF-8
		 *
		 *	@return 	string|null								The character; null where the sheet prints every character of the text. A text that is no UTF-8 gives the replacement character
		 */
		public static function first( string $text ): ?string {

			$chars = preg_split( '//u', $text, -1, PREG_SPLIT_NO_EMPTY );

			if( $chars === false )
				return "\u{FFFD}";

			foreach( $chars as $char ) {

				if( strlen( $char ) === 1 )
					continue;

				if( in_array( $char, self::DROPPED, true ) === true )
					return $char;

				$ansi = @iconv( 'UTF-8', 'WINDOWS-1252//TRANSLIT', $char );

				if( $ansi === false || $ansi === '' || str_contains( $ansi, '?' ) === true )
					return $char;

				// A picture - an emoji - is no letter the code page spells otherwise: iconv of glibc answers some of them with signs of their own (U+1F642 with ":-)", U+2764 with "<3", U+263A with ":)"; measured with glibc 2.39 in the POSIX
				// locale), the sheet prints those signs, and what stands on the paper is not what the owner wrote. What the code page has itself - the copyright sign, the trade mark - is converted without //TRANSLIT too and is no picture here
				if( preg_match( '/\p{Extended_Pictographic}/u', $char ) === 1 && @iconv( 'UTF-8', 'WINDOWS-1252', $char ) === false )
					return $char;
			}

			return null;
		}

		/**
		 *	The code point of a character as it is written in a sentence: U+0141
		 *
		 *	@param		string		$char
		 *
		 *	@return 	string
		 */
		public static function point( string $char ): string {

			return sprintf( 'U+%04X', mb_ord( $char, 'UTF-8' ) ?: 0xFFFD );
		}
	}
}

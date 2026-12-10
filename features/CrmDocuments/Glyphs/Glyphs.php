<?php
declare(strict_types=1);

namespace Nino\Modules\CrmDocuments {

	/**
	 *	Glyphs		Which characters of a document the PDF cannot print. The sheet of the feature Pdf sets its text in WinAnsi (Windows-1252) in every font it has, the twelve standard ones and the TrueType files of the project alike, and a character
	 *						that code page does not have is printed as a question mark. A document that is finalised is the books and is written once: a question mark in the name of a client or in a line is a mistake in a legal paper, which nobody
	 *						sees before the file is there. So the finalising asks first (Finalise::unprintable()), and a text that holds such a character is refused with the character and the field.
	 *
	 *						There is one rule and it is the sheet's: \Nino\Modules\Pdf::unprintable() names the characters its layout does not print as they are - one the code page does not have (an l with a stroke, a letter of another script, an emoji,
	 *						a combining mark that stands alone), one it drops (the soft hyphen, the zero width space, the joiners and the byte order mark) - and none that it has: the umlauts, the sharp s, the euro sign, the typographic quotes and dashes.
	 *						Nothing is written as another letter, so no character is "almost" printed. What this class leaves out of the question are the characters of ASCII: a blank is a blank, and a control character of a field is refused by the check of the field itself
	 *						(a title, a reference and the particulars of the seller are held to \p{C} when they are saved), so that a document of plain ASCII that could be finalised is never refused for its glyphs; and it adds the text that is no UTF-8, which is the replacement character.
	 *						What the sheet draws in a font of the project that lacks a glyph the code page has is not looked at: that is a question of the font.
	 *
	 *						What is asked is everything the package hands to Pdf: the texts of the document, the frozen client, the particulars of the seller the footer shows, the currency and the tokens other packages add. What the layout
	 *						of Pdf brings itself - the texts of the project the template names, such as the name and the address of the company - is Pdf's own and is not looked at here.
	 */
	class Glyphs {

		/**
		 *	The first character of a text that the PDF would print as a question mark or as nothing
		 *
		 *	@param		string		$text					UTF-8
		 *
		 *	@return 	string|null								The character; null where the sheet prints every character of the text. A text that is no UTF-8 gives the replacement character
		 */
		public static function first( string $text ): ?string {

			if( mb_check_encoding( $text, 'UTF-8' ) === false )
				return "\u{FFFD}";

			foreach( \Nino\Modules\Pdf::unprintable( $text ) as $char ) {

				// A character of ASCII - a control character, a blank - is not a glyph the owner chose
				if( strlen( $char ) > 1 )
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

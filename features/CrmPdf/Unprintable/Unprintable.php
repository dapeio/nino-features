<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPdf {

	/**
	 *	Unprintable		The characters of the owner's texts that a preview of a PDF does not print as they are. The feature Pdf sets every text in Windows-1252 and answers for a text which characters of it come out as other characters, as a question mark or as nothing
	 *										(Pdf::unprintable()); this class asks it of the texts the owner wrote and that the preview prints, and of nothing else.
	 *
	 *										WHICH TEXTS. For the preview of a template: the header and the footer of the layout, the text of each block of the template as it is posted - a text of the block's own, or the text of the block of the library it names -, the label of an
	 *										input block (the preview prints it in brackets where a document prints what was typed) and the label of a signature block whose page the document has (the label is drawn under the box; a box on a page that is not there is not
	 *										drawn; a box that lies on a page but below the paper, a label that falls off it, is asked and named though no page shows it, and so is the text of a footer that is taller than the layout lets it be, which is cut off). For the preview of the layout: the header and the footer. NOT asked: the sample values of the tokens (a caller's, not the owner's), the sample texts and the words of the feature, the name of the template (the file keeps it as the
	 *										title of the document in UTF-16, every character as it is) and the title of a block of the library (it is printed nowhere). A token that stands in a text is written as it is typed ([[/document/number]] is ASCII); what it stands for
	 *										is not the owner's text. The texts of the site a token may name are not asked either: Pdf has no call that gives them but a render.
	 *
	 *										WHICH TEXT OF A PIECE OF HTML. A text of a block, a header and a footer are HTML; they are asked of Pdf::unprintableHtml(), which reads the HTML as the layout reads it. A text that is no HTML - a label - is asked of Pdf::unprintable().
	 *
	 *										THE ANSWER is the first LIMIT characters in the order of the page - the header, the blocks, the footer - each once, and how many there are besides. The count is exact: a character is marked in a bit field of the Unicode range as it is met,
	 *										so that a text of many thousand characters that are all strange costs the answer a list of LIMIT and a number, never more.
	 *
	 *	@package						Dape/Nino
	 */
	class Unprintable {

		/**	How many characters the answer names; the others are counted	*/
		public const int LIMIT = 12;

		/**
		 *	The characters of the texts a preview of a template prints that are the owner's
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$template			The template the preview was made of, as Pdf::preview() answers it: what the feature accepted and printed, so that a block it did not take is none of it
		 *	@param		string		$bytes				The PDF the preview made: where its pages are counted
		 *
		 *	@return 	array											characters (the first LIMIT, each once), more (how many others there are)
		 */
		public static function ofTemplate( array &$appData, array $template, string $bytes ): array {

			$layout = \Nino\Modules\Pdf::layout( $appData );
			$library = \Nino\Modules\Pdf::blocks( $appData );
			$pages = preg_match( '~/Type /Pages /Kids \[[^\]]*\] /Count ([0-9]+)~', $bytes, $found ) === 1 ? (int) $found[1] : null;
			$texts = [ [ 'html', (string) $layout['header'] ] ];

			foreach( $template['blocks'] as $block ) {

				if( is_array( $block ) === false )
					continue;

				$type = $block['type'] ?? null;

				if( $type === 'html' ) {

					$ref = is_string( $block['block'] ?? null ) === true ? $block['block'] : '';
					$texts[] = [ 'html', $ref !== '' ? (string) ( $library[$ref]['html'] ?? '' ) : ( is_string( $block['html'] ?? null ) === true ? $block['html'] : '' ) ];
				}
				else if( $type === 'input' && is_string( $block['label'] ?? null ) === true )
					$texts[] = [ 'text', '['. $block['label']. ']' ];
				else if( $type === 'signature' && is_string( $block['label'] ?? null ) === true && self::_drawn( $block['page'] ?? null, $pages ) === true )
					$texts[] = [ 'text', $block['label'] ];
			}

			$texts[] = [ 'html', (string) $layout['footer'] ];

			return self::_name( $texts );
		}

		/**
		 *	The characters of the texts a preview of the layout prints that are the owner's: the header and the footer. The sample text it sets between them is the feature's own
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											characters, more
		 */
		public static function ofLayout( array &$appData ): array {

			$layout = \Nino\Modules\Pdf::layout( $appData );

			return self::_name( [ [ 'html', (string) $layout['header'] ], [ 'html', (string) $layout['footer'] ] ] );
		}

		/**
		 *	Whether the box of a signature block is on a page the document has
		 *
		 *	@param		mixed			$page					last, or a number from 1, as a number or as a text of digits
		 *	@param		int|null	$pages				How many pages the document has; null where that is not known - the box is then counted as drawn
		 *
		 *	@return 	bool
		 */
		private static function _drawn( mixed $page, ?int $pages ): bool {

			if( $page === 'last' || $pages === null )
				return true;

			$page = is_string( $page ) === true && preg_match( '/^[1-9][0-9]{0,3}$/D', $page ) === 1 ? (int) $page : $page;

			return is_int( $page ) === true && $page >= 1 && $page <= $pages;
		}

		/**
		 *	The characters of some texts that the PDF does not print as they are, each once, in the order of the first place, as the answer says them
		 *
		 *	@param		array 		$texts				[ kind (html: a piece of HTML, text: a text), the text ] in the order of the page
		 *
		 *	@return 	array											characters (the first LIMIT), more (the number of the others)
		 */
		private static function _name( array $texts ): array {

			$characters = [];
			$more = 0;

			// One bit for each code point: a character that is in the list or was counted already is not met a second time, whatever a text holds
			$met = str_repeat( "\0", 0x110000 >> 3 );
			$done = [];

			foreach( $texts as [ $kind, $text ] ) {

				if( $text === '' || isset( $done[$kind. $text] ) === true )
					continue;

				$done[$kind. $text] = true;

				foreach( ( $kind === 'html' ? \Nino\Modules\Pdf::unprintableHtml( $text ) : \Nino\Modules\Pdf::unprintable( $text ) ) as $character ) {

					// A character of Pdf::unprintable() is one code point, UTF-8 that is valid
					$point = (int) mb_ord( $character, 'UTF-8' );

					if( ( ord( $met[ $point >> 3 ] ) & ( 1 << ( $point & 7 ) ) ) !== 0 )
						continue;

					$met[ $point >> 3 ] = chr( ord( $met[ $point >> 3 ] ) | ( 1 << ( $point & 7 ) ) );

					if( count( $characters ) < self::LIMIT )
						$characters[] = $character;
					else
						$more++;
				}
			}

			return [ 'characters' => $characters, 'more' => $more ];
		}
	}
}

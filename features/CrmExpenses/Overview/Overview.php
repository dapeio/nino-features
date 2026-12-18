<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExpenses {

	use Nino\Modules\Crm\Format;
	use Nino\Modules\Crm\Settings;
	use Nino\Modules\Crm\Surface\Texts;

	/**
	 *	Overview		The summary of a tax year as a PDF for the adviser: the income, the expenses by category, the surplus, what was bought as fixed assets and is not counted, the services from abroad and the notes - every figure one of Ledger::year(), never a sum of its own. Only where the
	 *							package of the PDF is on (Crm::featureOn( 'pdf' )); the route says 404 with a sentence where it is not.
	 *
	 *							THE FILE is made by Pdf::compose() from a template of ONE slot (body) and with $preview false: no template is stored, nothing is written below /data/pdf and nothing is written at all. The markup of the slot is the templates overview*.tpl of the package, filled by strtr()
	 *							in one pass each, and every text a person typed - a name, a description, a number - goes through typed(): the control characters fall away, a character the PDF does not print (Pdf::unprintableHtml() names them: an emoji, a letter of another script) is a question mark and is counted
	 *							- the notes say how many - and never refuses the file, a word of more than WORD characters without a blank is cut to WORD (the journal has the whole text), and the rest is escaped. A minus is the hyphen and never U+2212, which the PDF does not print.
	 *							The columns have their width in percent (the day of a table is 15 percent: a day of 12 percent breaks 02.03.2026 into two lines), the amounts stand to the right, and the head of a table is repeated on the next page.
	 *
	 *							THE ORDER of the sheet: the title and, in a line, the owner and the day it was made (the day of the clock, the only date of the file), the sentence of the small business where the documents are on and the owner is one (Settings vat_mode; a project without the package of the
	 *							documents has no such setting and is asked nothing), the income (the invoices of the CRM that were paid in the year, then each category; where the package of the documents is off - null in the ledger, not 0 - the sentence that the invoices are not included), the
	 *							expenses (the column of what counts is filled only where it differs from the amount, a category without an entry is not there), the surplus, the acquisitions of fixed assets (not counted), the services from abroad, the notes - what lacks an attachment, the credit notes of the year,
	 *							the entries whose tax year is not the one of their payment, what is new, changed or cancelled since the handover and what was not printed - and, as the last line, the sentence that this is no tax review.
	 *							The footer of the layout is filled with the particulars of the owner's invoices where the documents are on (the same tokens the documents of the CRM fill) and with nothing where they are not, so that it has no placeholder to print.
	 *
	 *	@package						Dape/Nino
	 */
	class Overview {

		/**	The longest word without a blank the sheet prints, in characters	*/
		public const int WORD = 60;

		/**	The templates of the markup	*/
		private const string TEMPLATES = '/features/CrmExpenses/templates';

		/**
		 *	The PDF of a tax year
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$year
		 *	@param		array|null	$ledger				What Ledger::year() answered for the year, where the caller has it and makes other files from it (the package of the adviser); null reads it
		 *
		 *	@return 	string										The bytes of the file; the same bytes for the same rows and the same day
		 */
		public static function pdf( array &$appData, int $year, ?array $ledger = null ): string {

			$day = Clock::today();
			$made = self::slot( $appData, $ledger ?? Ledger::year( $appData, $year ), $day );
			$words = Texts::all( $appData );

			return \Nino\Modules\Pdf::compose( $appData, [ 'name' => 'euer-overview', 'tag' => '', 'blocks' => [ [ 'type' => 'slot', 'name' => 'body' ] ] ], [ 'slots' => [ 'body' => $made['html'] ], 'tokens' => self::tokens( $appData ) ],
				[ 'date' => $day, 'title' => sprintf( (string) ( $words['exp.euer-title'] ?? '' ), $year ) ], false );
		}

		/**
		 *	The markup of the slot
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$year					What Ledger::year() answers
		 *	@param		string		$day					The day it is made, Y-m-d
		 *
		 *	@return 	array											html, and replaced: how many characters the PDF cannot print were made a question mark
		 */
		public static function slot( array &$appData, array $year, string $day ): array {

			$locale = Texts::locale( $appData );
			$state = [ 'appData' => &$appData, 'words' => Texts::all( $appData ), 'english' => str_starts_with( $locale, 'en' ), 'locale' => $locale, 'replaced' => 0, 'templates' => [] ];
			$word = static fn( string $key ): string => (string) ( $state['words'][$key] ?? $key );

			$owner = self::typed( Settings::ownerName( $appData ), $state );
			$made = sprintf( $word( 'exp.pdf-made' ), Format::day( $day, $locale ) );
			$small = \Nino\Modules\Crm::featureOn( $appData, 'crm-documents' ) === true && Settings::get( $appData, 'vat_mode' ) === 'small_business' ? self::fill( $state, 'overview-paragraph', [ '[[text]]' => self::esc( $word( 'exp.pdf-small-business' ) ) ] ) : '';

			$sections = [
				self::section( $state, 'exp.pdf-income', self::income( $state, $year ) ),
				self::section( $state, 'exp.pdf-expenses', self::expenses( $state, $year ) ),
				self::section( $state, 'exp.pdf-result', self::result( $state, $year ) ),
				self::section( $state, 'exp.pdf-assets', self::assets( $state, $year ) ),
				self::section( $state, 'exp.pdf-foreign', self::foreign( $state, $year ) ),
			];

			$notes = self::notes( $state, $year );

			// What was not printed is counted when every text of the sheet has been through typed()
			if( $state['replaced'] > 0 )
				$notes[] = self::paragraph( $state, sprintf( $word( 'exp.pdf-replaced' ), $state['replaced'] ) );

			$sections[] = self::section( $state, 'exp.euer-notes', $notes === [] ? self::paragraph( $state, $word( 'exp.euer-notes-none' ) ) : implode( '', $notes ) );

			return [ 'html' => self::fill( $state, 'overview', [
				'[[title]]' => self::esc( sprintf( $word( 'exp.pdf-title' ), $year['year'] ) ),
				'[[line]]' => $owner === '' ? self::esc( $made ) : $owner. ' · '. self::esc( $made ),
				'[[small-business]]' => $small,
				'[[sections]]' => implode( '', $sections ),
				'[[disclaimer]]' => self::esc( $word( 'exp.euer-disclaimer' ) ),
			] ), 'replaced' => $state['replaced'] ];
		}

		/**
		 *	The tokens of the footer of the layout: the particulars of the owner's invoices, the way the documents of the CRM give them to a document, and nothing where the package of the documents is off
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											/site/tax, /site/bank, /site/iban and /site/bic
		 */
		public static function tokens( array &$appData ): array {

			$on = \Nino\Modules\Crm::featureOn( $appData, 'crm-documents' ) === true;
			$tokens = [];

			foreach( [ 'tax' => 'tax_id', 'bank' => 'bank_name', 'iban' => 'iban', 'bic' => 'bic' ] as $token => $key )
				$tokens['/site/'. $token] = $on === true ? Settings::get( $appData, $key ) : '';

			return $tokens;
		}

		/**
		 *	The income: the invoices of the CRM and each category of income, then the sum; the sentence that the invoices are not included where the ledger has none to say
		 *
		 *	@param		array 		&$state
		 *	@param		array 		$year
		 *
		 *	@return 	string
		 */
		private static function income( array &$state, array $year ): string {

			$rows = [];

			if( $year['income']['invoices'] !== null )
				$rows[] = [ [ self::esc( sprintf( $state['words']['exp.pdf-income-invoices'] ?? '', $year['year'] ) ), false ], [ (string) $year['income']['invoices']['count'], true ], [ self::money( $state, $year['income']['invoices']['amount'] ), true ] ];

			foreach( $year['income']['categories'] as $key => $line )
				$rows[] = [ [ self::esc( (string) ( $state['words']['cat.'. $key] ?? $key ) ), false ], [ (string) $line['count'], true ], [ self::money( $state, $line['counted'] ), true ] ];

			$rows[] = [ [ self::esc( (string) ( $state['words']['exp.euer-total'] ?? '' ) ), false ], [ '', true ], [ self::money( $state, $year['income']['total']['counted'] ), true ] ];

			return self::table( $state, [ [ 'exp.col-category', 55, false ], [ 'exp.euer-col-count', 15, true ], [ 'exp.col-amount', 30, true ] ], $rows )
				. ( $year['income']['invoices'] === null ? self::paragraph( $state, (string) ( $state['words']['exp.euer-no-invoices'] ?? '' ) ) : '' );
		}

		/**
		 *	The expenses by category: the amount, and what counts of it only where that is another figure; the sum of what counts
		 *
		 *	@param		array 		&$state
		 *	@param		array 		$year
		 *
		 *	@return 	string
		 */
		private static function expenses( array &$state, array $year ): string {

			$rows = [];

			foreach( $year['expenses']['categories'] as $key => $line )
				$rows[] = [ [ self::esc( (string) ( $state['words']['cat.'. $key] ?? $key ) ), false ], [ (string) $line['count'], true ], [ self::money( $state, $line['amount'] ), true ], [ $line['counted'] === $line['amount'] ? '' : self::money( $state, $line['counted'] ), true ] ];

			$rows[] = [ [ self::esc( (string) ( $state['words']['exp.euer-total'] ?? '' ) ), false ], [ '', true ], [ '', true ], [ self::money( $state, $year['expenses']['total']['counted'] ), true ] ];

			return self::table( $state, [ [ 'exp.col-category', 45, false ], [ 'exp.euer-col-count', 13, true ], [ 'exp.col-amount', 21, true ], [ 'exp.euer-col-counted', 21, true ] ], $rows );
		}

		/**
		 *	The surplus: the income less the expenses, as the ledger says it
		 *
		 *	@param		array 		&$state
		 *	@param		array 		$year
		 *
		 *	@return 	string
		 */
		private static function result( array &$state, array $year ): string {

			return self::table( $state, [ [ '', 70, false ], [ 'exp.col-amount', 30, true ] ], [ [ [ self::esc( (string) ( $state['words']['exp.pdf-result-line'] ?? '' ) ), false ], [ self::money( $state, $year['result'] ), true ] ] ] );
		}

		/**
		 *	The acquisitions of fixed assets, which count for nothing, one line each
		 *
		 *	@param		array 		&$state
		 *	@param		array 		$year
		 *
		 *	@return 	string
		 */
		private static function assets( array &$state, array $year ): string {

			if( $year['assets']['list'] === [] )
				return self::paragraph( $state, (string) ( $state['words']['exp.pdf-none'] ?? '' ) );

			$rows = [];

			foreach( $year['assets']['list'] as $asset )
				$rows[] = [ [ self::esc( Format::day( $asset['paid_on'], $state['locale'] ) ), false ], [ self::typed( $asset['party'], $state ), false ], [ self::typed( $asset['subject'], $state ), false ], [ self::money( $state, $asset['amount'] ), true ] ];

			return self::table( $state, [ [ 'exp.col-paid', 15, false ], [ 'exp.col-party-expense', 25, false ], [ 'exp.col-subject', 40, false ], [ 'exp.col-amount', 20, true ] ], $rows ). self::paragraph( $state, (string) ( $state['words']['exp.pdf-assets-note'] ?? '' ) );
		}

		/**
		 *	The services bought from abroad: how many and what they cost
		 *
		 *	@param		array 		&$state
		 *	@param		array 		$year
		 *
		 *	@return 	string
		 */
		private static function foreign( array &$state, array $year ): string {

			return self::paragraph( $state, $year['foreign']['count'] === 0 ? (string) ( $state['words']['exp.pdf-none'] ?? '' ) : sprintf( (string) ( $state['words']['exp.pdf-foreign-sum'] ?? '' ), $year['foreign']['count'], Money::format( $year['foreign']['sum'], '€', $state['english'] ) ) );
		}

		/**
		 *	The notes for the adviser, each a paragraph: what lacks an attachment, the credit notes of the year, what is counted in another year than it was paid in, and what changed since the handover
		 *
		 *	@param		array 		&$state
		 *	@param		array 		$year
		 *
		 *	@return 	array											The paragraphs, [] where there is nothing to say
		 */
		private static function notes( array &$state, array $year ): array {

			$words = $state['words'];
			$notes = [];

			if( $year['missing'] !== [] )
				$notes[] = self::paragraph( $state, sprintf( (string) ( $words['exp.euer-missing'] ?? '' ), count( $year['missing'] ), self::numbers( $state, $year['missing'] ) ) );

			if( $year['credits'] !== null && $year['credits'] !== [] )
				$notes[] = self::paragraph( $state, sprintf( (string) ( $words['exp.pdf-credits'] ?? '' ), $year['year'], count( $year['credits'] ), self::numbers( $state, $year['credits'] ) ) );

			if( $year['shifted'] !== [] ) {

				$paid = [];

				foreach( $year['shifted'] as $row )
					$paid[] = sprintf( (string) ( $words['exp.pdf-paid-on'] ?? '' ), self::typed( (string) $row['number'], $state, false ), Format::day( $row['paid_on'], $state['locale'] ) );

				$notes[] = self::paragraph( $state, sprintf( (string) ( $words['exp.pdf-shifted'] ?? '' ), count( $paid ), implode( '; ', $paid ) ) );
			}

			if( $year['handover'] !== null ) {

				$since = [ 'new' => [], 'changed' => [], 'voided' => [] ];

				foreach( $year['entries'] as $entry )
					if( $entry['since'] !== '' )
						$since[$entry['since']][] = $entry;

				$at = Format::day( substr( $year['handover']['at'], 0, 10 ), $state['locale'] );

				foreach( $since as $kind => $rows )
					if( $rows !== [] )
						$notes[] = self::paragraph( $state, sprintf( (string) ( $words['exp.pdf-since-'. $kind] ?? '' ), $at, count( $rows ), self::numbers( $state, $rows ) ) );

				if( array_filter( $since ) === [] )
					$notes[] = self::paragraph( $state, sprintf( (string) ( $words['exp.pdf-since-none'] ?? '' ), $at ) );
			}

			return $notes;
		}

		/**
		 *	The numbers of some rows, each as typed() makes it, joined by a comma
		 *
		 *	@param		array 		&$state
		 *	@param		array 		$rows					Each with a number
		 *
		 *	@return 	string										Not escaped: the sentence it is put in is
		 */
		private static function numbers( array &$state, array $rows ): string {

			$numbers = [];

			foreach( $rows as $row )
				$numbers[] = self::typed( (string) $row['number'], $state, false );

			return implode( ', ', $numbers );
		}

		/**
		 *	A table: the head with the width of each column in percent, and the rows
		 *
		 *	@param		array 		&$state
		 *	@param		array 		$columns			Each the key of the word of its head ('' for none), its width in percent and whether it stands to the right
		 *	@param		array 		$rows					Each a list of cells, each a pair: the text, escaped, and whether it stands to the right
		 *
		 *	@return 	string
		 */
		private static function table( array &$state, array $columns, array $rows ): string {

			$heads = '';
			$body = '';

			foreach( $columns as [ $key, $width, $right ] )
				$heads .= self::fill( $state, $right === true ? 'overview-head-right' : 'overview-head', [ '[[width]]' => (string) $width, '[[text]]' => self::esc( $key === '' ? '' : (string) ( $state['words'][$key] ?? $key ) ) ] );

			foreach( $rows as $row ) {

				$cells = '';

				foreach( $row as [ $text, $right ] )
					$cells .= self::fill( $state, $right === true ? 'overview-cell-right' : 'overview-cell', [ '[[text]]' => $text ] );

				$body .= self::fill( $state, 'overview-row', [ '[[cells]]' => $cells ] );
			}

			return self::fill( $state, 'overview-table', [ '[[heads]]' => $heads, '[[rows]]' => $body ] );
		}

		/**
		 *	A section: its heading and what it holds
		 *
		 *	@param		array 		&$state
		 *	@param		string		$key					The key of the word of the heading
		 *	@param		string		$content			Markup
		 *
		 *	@return 	string
		 */
		private static function section( array &$state, string $key, string $content ): string {

			return self::fill( $state, 'overview-section', [ '[[heading]]' => self::esc( (string) ( $state['words'][$key] ?? $key ) ), '[[content]]' => $content ] );
		}

		/**
		 *	A paragraph
		 *
		 *	@param		array 		&$state
		 *	@param		string		$text					Plain text: a sentence of the package, in which what a person typed went through typed() before it was put in
		 *
		 *	@return 	string
		 */
		private static function paragraph( array &$state, string $text ): string {

			return self::fill( $state, 'overview-paragraph', [ '[[text]]' => self::esc( $text ) ] );
		}

		/**
		 *	A template filled in one pass
		 *
		 *	@param		array 		&$state
		 *	@param		string		$name
		 *	@param		array 		$tokens				[[token]] => markup
		 *
		 *	@return 	string
		 */
		private static function fill( array &$state, string $name, array $tokens ): string {

			if( isset( $state['templates'][$name] ) === false )
				$state['templates'][$name] = \Nino\Feature::template( $state['appData'], self::TEMPLATES, $name );

			return strtr( $state['templates'][$name], $tokens );
		}

		/**
		 *	A text a person typed, made fit for the sheet and escaped: no control character, a character the PDF cannot print a question mark (and counted), a word of more than WORD characters cut
		 *
		 *	@param		string		$text
		 *	@param		array 		&$state
		 *	@param		bool			$escape				false where the caller puts the text into a sentence and escapes the sentence
		 *
		 *	@return 	string
		 */
		private static function typed( string $text, array &$state, bool $escape = true ): string {

			$text = (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', mb_scrub( $text, 'UTF-8' ) );

			foreach( \Nino\Modules\Pdf::unprintableHtml( self::esc( $text ) ) as $char ) {
				$state['replaced'] += substr_count( $text, $char );
				$text = str_replace( $char, '?', $text );
			}

			$text = (string) preg_replace_callback( '/\S{'. ( self::WORD + 1 ). ',}/u', static fn( array $found ): string => mb_substr( $found[0], 0, self::WORD - 1, 'UTF-8' ). '…', $text );

			return $escape === true ? self::esc( $text ) : $text;
		}

		/**
		 *	@param		string		$text
		 *
		 *	@return 	string										Escaped for the markup of the sheet
		 */
		private static function esc( string $text ): string {

			return htmlspecialchars( $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
		}

		/**
		 *	@param		array 		$state
		 *	@param		int				$cents
		 *
		 *	@return 	string										As the language of the page writes it, with the euro sign; the minus is the hyphen
		 */
		private static function money( array $state, int $cents ): string {

			return self::esc( Money::format( $cents, '€', $state['english'] ) );
		}
	}
}

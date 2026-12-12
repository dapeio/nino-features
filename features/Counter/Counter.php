<?php
declare(strict_types=1);
namespace Nino\Modules {

	/**
	 *	Counter: a number that counts up from zero once it is seen. The server writes the final value, in the language of the
	 *	page, so that it stands there where no script runs; the script only counts toward the figure that is already there, and
	 *	puts the very same text back when it is done
	 *
	 *	@package	Nino
	 *	@subpackage	Modules
	 */
	class Counter {

		// What a number may be: digits, one minus in front, one point and more digits - no thousands sign, no comma, nothing a language
		// writes differently. At most 15 digits in all, which is what a script can hold without rounding
		public const string NUMBER = '/^(-?)(\d{1,15})(?:\.(\d{1,15}))?$/D';
		public const int DIGITS = 15;

		// The words of the page the number is written in
		public const string DECIMAL = '/feature/counter/number/decimal';
		public const string THOUSANDS = '/feature/counter/number/thousands';

		// The markup the renderer writes besides the template of the component: the label, which stands there only where the call has one
		public static array $html = [
			'caption'	=> '<span class="counter-label">[[text]]</span>',
			'target'	=> ' data-counter-to="[[value]]"',
		];

		/**
		 *	The renderer of the component counter, [counter to="1250.5"]
		 *
		 *	Where "to" is not a number the counter is drawn all the same, with what was written in the place of the number and no
		 *	target on it, so that the script leaves it alone: a counter that vanished from the page and from the preview of the Builder
		 *	would leave nobody a hand to correct the figure by. The figure that could not be read is said out loud in the log. The
		 *	register has made the attributes ready, so each arrives escaped: what is read is decoded first, and what is written is
		 *	escaped on its way out.
		 *
		 *	The final value is written here, in the words of the page, and the script writes the same text when it is done; the
		 *	number in view is hidden from a screen reader and a copy of the final value, with the text before and after it, is
		 *	there for it, so that it never hears a figure from the middle of the count
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The attributes of the call
		 *	@param		string		$content			Nothing: the component holds nothing
		 *	@param		array			$context			Where the call stands
		 *
		 *	@return 	string								The counter
		 */
		public static function componentCounter( array &$appData, array $args, string $content, array $context ): string {

			$number = self::number( html_entity_decode( $args['to'], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			$decimal = self::_word( $appData, self::DECIMAL, '.' );
			$thousands = self::_word( $appData, self::THOUSANDS, '' );

			// What is written is the figure in the words of the page; where it is no figure it is what the call wrote, which the register has escaped
			$written = $number === null ? $args['to'] : \Nino\Components::escape( self::format( $number, $decimal, $thousands ) );

			return \Nino\Components::fill( $appData, 'counter', $args, $content, [
				'[[target]]'		=> $number === null ? '' : str_replace( '[[value]]', $number, self::$html['target'] ),
				'[[decimal]]'		=> \Nino\Components::escape( $decimal ),
				'[[thousands]]'	=> \Nino\Components::escape( $thousands ),
				'[[number]]'		=> $written,
				'[[said]]'			=> trim( $args['prefix']. $written. $args['suffix'] ),
				'[[caption]]'		=> $args['label'] === '' ? '' : strtr( self::$html['caption'], [ '[[text]]' => $args['label'] ] ),
			] );
		}

		/**
		 *	The number a call counts to, written the one way every language reads: or null where what was written is not one - a comma,
		 *	a thousands sign, a point with no digit beside it, a letter, more than 15 digits - which is said out loud in the log. Leading
		 *	zeros are dropped and a minus in front of nothing but zeros is none; the digits after the point stay as many as they were
		 *	written, which is how many the count shows
		 *
		 *	@param		string		$to						What the call wrote
		 *
		 *	@return 	string|null						1250.5, -3.25, 0 - or null
		 */
		public static function number( string $to ): ?string {

			$to = trim( $to );

			if( preg_match( self::NUMBER, $to, $found ) !== 1 || strlen( $found[2]. ( $found[3] ?? '' ) ) > self::DIGITS ) {
				trigger_error( 'Nino: [counter to="'. self::_said( $to ). '"] is not a number this can read.', E_USER_WARNING );
				return null;
			}

			$whole = ltrim( $found[2], '0' );
			$whole = $whole === '' ? '0' : $whole;
			$fraction = $found[3] ?? '';

			// -0 and -0.00 are nothing, and nothing has no sign
			$sign = $found[1] === '-' && trim( $whole. $fraction, '0' ) !== '' ? '-' : '';

			return $sign. $whole. ( $fraction === '' ? '' : '.'. $fraction );
		}

		/**
		 *	A number as a language writes it: the whole part in groups of three behind the thousands sign, the decimal sign, the digits
		 *	after the point as they were written. No intl, no float - the digits are the ones of the call, so a long number rounds nowhere
		 *
		 *	@param		string		$number				A number as number() answers it
		 *	@param		string		$decimal			The decimal sign of the page
		 *	@param		string		$thousands		The thousands sign of the page
		 *
		 *	@return 	string
		 */
		public static function format( string $number, string $decimal, string $thousands ): string {

			$sign = str_starts_with( $number, '-' ) === true ? '-' : '';
			[ $whole, $fraction ] = explode( '.', ltrim( $number, '-' ). '.' );
			$groups = [];

			for( $end = strlen( $whole ); $end > 0; $end -= 3 )
				array_unshift( $groups, substr( $whole, max( 0, $end - 3 ), min( 3, $end ) ) );

			return $sign. implode( $thousands, $groups ). ( $fraction === '' ? '' : $decimal. $fraction );
		}

		/**
		 *	A word of the number as the page says it: the text of the key in the language of the page, as the characters it is, for the
		 *	caller to escape once. The Text panel stores a text as html - a quote is &#039;, a tag is cut out - and a page that escaped
		 *	that a second time would show the entity; so the stored form is read back the way the kernel reads a text it writes into an attribute
		 *	(strip the tags, decode the entities). Where no language has the word the number is written the way "to" writes it, since a
		 *	key in the middle of a figure would be worse
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key
		 *	@param		string		$none					What stands where there is no word
		 *
		 *	@return 	string
		 */
		private static function _word( array &$appData, string $key, string $none ): string {

			$word = \Nino\Html::resolveTextfill( $appData, $key );

			return $word === null ? $none : \Nino\Components::clean( html_entity_decode( strip_tags( $word ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		}

		/**
		 *	What somebody wrote, cut and cleaned to go into a line of the log: it is whatever was pasted
		 *
		 *	@param		string		$written
		 *
		 *	@return 	string
		 */
		private static function _said( string $written ): string {
			return (string) preg_replace( '/[\x00-\x1F\x7F]+/', ' ', mb_strcut( $written, 0, 200, 'UTF-8' ) );
		}
	}

}

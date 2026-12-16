<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\Rating			see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Rating						A score from 0 to 5 as five stars, with the number of votes and the source it comes from.
	 *
	 *										Everything on the page is what the call says: nothing is loaded from the
	 *										source and no structured data is written. The sentence "4,8 von 5 Sternen"
	 *										is on the page whatever `show` says - beside the stars for a reader, hidden
	 *										from the eye for `stars` - and the stars themselves are hidden from a screen
	 *										reader, so that it hears the sentence once.
	 *
	 *										A score is a number from 0 to 5 with at most one decimal, written with a
	 *										point, as the kernel reads a number (\Nino\Format): "4,8", "4.85", "9" and
	 *										"abc" are none. Without one the website draws nothing; the preview of the
	 *										Builder says what is missing, so that the component keeps a handle there.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Rating {

		// A score: 0 to 4 with an optional decimal, or 5 with an optional zero; a point and no other sign
		public const string SCORE = '/^(?:[0-4](?:\.[0-9])?|5(?:\.0)?)$/D';

		// The type the entries are, and the word of the entry that is any visible one
		public const string TYPE = '/rating';
		public const string RANDOM = 'random';

		// An element id as the Elements panel accepts one
		private const string ID = '/^[A-Za-z0-9][A-Za-z0-9_-]*$/D';

		// The outline of one star in a 24 by 24 box: five points, drawn by this feature
		public const string STAR = 'M12 3.4L14.35 9.66L21.04 9.96L15.8 14.14L17.58 20.59L12 16.9L6.42 20.59L8.2 14.14L2.96 9.96L9.65 9.66Z';

		// The markup the renderer writes besides the template of the component, the tokens in double brackets
		public static array $html = [
			'star' => '<svg class="rating-star rating-star--[[fill]]" viewBox="0 0 24 24" focusable="false"><path class="rating-star-fill" d="[[path]]"/><path d="[[path]]"/></svg>',
			'stars' => '<span class="rating-stars" aria-hidden="true">[[stars]]</span>',
			'count' => ' <span class="rating-count">[[count]]</span>',
			'by' => ' <span class="rating-by">[[by]]</span>',
			'quote' => '<span class="rating-text"[[lang]]>[[quote]]</span>',
			'who' => ' <span class="rating-name">[[who]]</span>',
			'item' => '<li class="ratings-item">[[item]]</li>',
			'link' => '<a class="rating-link" href="[[href]]">[[by]]</a>',
		];

		/**
		 *	The renderer of the component rating, [rating score="4.8" count="127" label="bei Google" href="https://example.com"]
		 *
		 *	Everything is what the call says: the register has made the attributes ready, so each arrives escaped and a link that is
		 *	none is ''. Without a valid score the website draws nothing; the preview of the Builder gets a sentence that says so
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The attributes of the call
		 *	@param		string		$content			Nothing: the component holds nothing
		 *	@param		array			$context			Where the call stands
		 *
		 *	@return 	string								The rating; '' for no valid score, but in the preview a sentence
		 */
		public static function componentRating( array &$appData, array $args, string $content, array $context ): string {

			$score = trim( $args['score'] );

			if( preg_match( self::SCORE, $score ) !== 1 )
				return self::_note( $appData, 'rating', $args, $content, 'score/missing' );

			$by = $args['label'] !== '' && $args['href'] !== '' ? strtr( self::$html['link'], [ '[[href]]' => $args['href'], '[[by]]' => $args['label'] ] ) : $args['label'];

			return self::_draw( $appData, 'rating', $args, $content, $score, (int) $args['count'], $by, '', '', $args['show'] );
		}

		/**
		 *	The renderer of the component rating-entry, [rating-entry entry="anna" show="both"]: one entry of the type /rating - or
		 *	any visible one, entry="random" - with its score, text, name, votes and source. Nothing is drawn on the website for no
		 *	choice, an entry that is gone, a hidden one or one without a valid score, and for a type without an entry; the preview
		 *	of the Builder gets a sentence that says so. The register holds a choice whose entry is gone to the empty one, which
		 *	draws nothing as well
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The attributes of the call
		 *	@param		string		$content			Nothing: the component holds nothing
		 *	@param		array			$context			Where the call stands
		 *
		 *	@return 	string								The entry; '' where there is none, but in the preview a sentence
		 */
		public static function componentRatingEntry( array &$appData, array $args, string $content, array $context ): string {

			$args['class'] = self::_class( (string) ( $args['class'] ?? '' ) );
			$chosen = (string) ( $args['entry'] ?? '' );
			$entries = $chosen === '' ? [] : self::entries( $appData );
			$visible = array_values( array_filter( $entries, static fn( array $e ): bool => $e['hidden'] === false ) );
			$entry = $chosen === self::RANDOM ? ( $visible === [] ? null : $visible[random_int( 0, count( $visible ) - 1 )] ) : ( $entries[$chosen] ?? null );

			return $entry === null || $entry['hidden'] === true ? self::_note( $appData, 'rating-entry', $args, $content, 'entry/missing' ) : self::_card( $appData, $args, $content, $entry, $args['show'] );
		}

		/**
		 *	The renderer of the component ratings, [ratings sort="order" limit="3" show="both"]: entries of the type /rating as a
		 *	list, sorted by their position, their date (the newest first), their score (the best first, equal scores by position) or
		 *	in a random order, at most limit of them (0 is all). A hidden entry and one without a valid score are not in it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The attributes of the call
		 *	@param		string		$content			Nothing: the component holds nothing
		 *	@param		array			$context			Where the call stands
		 *
		 *	@return 	string								The list; '' where no entry is left, but in the preview a sentence
		 */
		public static function componentRatings( array &$appData, array $args, string $content, array $context ): string {

			$entries = array_values( array_filter( self::entries( $appData ), static fn( array $e ): bool => $e['hidden'] === false ) );

			// entries() has the list by position and usort() is stable: what compares equal stays by position
			if( $args['sort'] === 'random' )
				shuffle( $entries );
			else if( $args['sort'] === 'date' )
				// No date is '', which a descending sort puts last; entries() has the list by position and usort() is stable, so equal dates stay by position
				usort( $entries, static fn( array $a, array $b ): int => strcmp( $b['date'], $a['date'] ) );
			else if( $args['sort'] === 'score' )
				usort( $entries, static fn( array $a, array $b ): int => (float) $b['score'] <=> (float) $a['score'] );

			$limit = (int) $args['limit'];
			$entries = $limit > 0 ? array_slice( $entries, 0, $limit ) : $entries;

			if( $entries === [] )
				return self::_note( $appData, 'rating-entry', [ 'class' => 'rating' ], '', 'entry/missing' );

			$items = '';

			foreach( $entries as $entry )
				$items .= str_replace( '[[item]]', self::_card( $appData, [ 'class' => 'rating' ], '', $entry, $args['show'] ), self::$html['item'] );

			return \Nino\Components::fill( $appData, 'ratings', $args, $content, [ '[[items]]' => $items ] );
		}

		/**
		 *	The options of the attribute entry of rating-entry: nothing chosen, any visible entry, and every entry
		 *	there is - the register drops a value that is no option and takes the empty one, so an entry that is gone is drawn as nothing like
		 *	a hidden one, which the choice still names. An entry named random is none of them: that name is the word of the second
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$attribute		entry
		 *
		 *	@return 	array										entry id => name
		 */
		public static function entryOptions( array &$appData, string $attribute ): array {

			$options = [ '' => [ 'de_DE' => 'Keine Wahl', 'en_US' => 'No choice' ], self::RANDOM => [ 'de_DE' => 'Zufällig', 'en_US' => 'Random' ] ];

			foreach( self::entries( $appData, false ) as $id => $entry )
				$options[(string) $id] = $entry['title'];

			return $options;
		}

		/**
		 *	The entries of the type /rating that have a valid score, by id, by position - a hidden one among them, which the caller
		 *	leaves out where it is not asked for by name. A hidden one is never drawn. The position sorts as a number and none (0, which
		 *	the Elements panel saves for a field left empty) goes last; usort() is stable, so entries of one position keep the order of
		 *	the type file. A text is the one of the language of the page, else of another language (getElementWithFallback()), with
		 *	the tag of that language where it is not the page's. An entry named random and one whose id the Elements panel would not
		 *	accept are none
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		bool			$valid				false: the entries whose score is none too, with '' as their score - the choice names them
		 *
		 *	@return 	array										[ id => [ 'title', 'score', 'text', 'lang', 'label', 'link', 'date', 'count', 'position', 'hidden' ], ... ]
		 */
		public static function entries( array &$appData, bool $valid = true ): array {

			$found = \Nino\Elements::queryElements( $appData, self::TYPE, [], '', [] );

			if( is_array( $found ) === false )
				return [];

			$entries = [];

			foreach( $found as $hit ) {

				$uri = is_array( $hit ) === true ? (string) ( $hit['.uri'] ?? '' ) : '';
				$id = substr( $uri, strlen( self::TYPE ) + 1 );
				$element = preg_match( self::ID, $id ) === 1 && $id !== self::RANDOM ? \Nino\Elements::getElementWithFallback( $appData, $uri, '' ) : false;

				if( is_array( $element ) === false )
					continue;

				$score = $element['score'] ?? null;

				// One decimal at most, from 0 to 5: what the Elements panel saves is a number, and a type file edited by hand holds anything
				$fits = ( is_int( $score ) === true || is_float( $score ) === true ) && $score >= 0 && $score <= 5 && abs( $score * 10 - round( $score * 10 ) ) <= 1e-6;

				if( $fits === false && $valid === true )
					continue;

				$order = $element['order'] ?? null;
				$count = $element['count'] ?? null;
				$title = trim( is_string( $element['title'] ?? null ) === true ? $element['title'] : '' );

				$entries[$id] = [
					'title'			=> $title !== '' ? $title : $id,
					'score'			=> $fits === true ? number_format( (float) $score, 1, '.', '' ) : '',
					'text'			=> trim( is_string( $element['text'] ?? null ) === true ? $element['text'] : '' ),
					'lang'			=> is_string( $element['.langs']['text'] ?? null ) === true ? $element['.langs']['text'] : '',
					'label'			=> trim( is_string( $element['label'] ?? null ) === true ? $element['label'] : '' ),
					'link'			=> self::safeUrl( is_string( $element['link'] ?? null ) === true ? $element['link'] : '' ) ?? '',
					'date'			=> is_string( $element['date'] ?? null ) === true && preg_match( '/^\d{4}-\d{2}-\d{2}/', $element['date'] ) === 1 ? substr( $element['date'], 0, 10 ) : '',
					'count'			=> is_int( $count ) === true && $count > 0 ? $count : 0,
					'position'	=> is_numeric( $order ) === true && (float) $order !== 0.0 ? (float) $order : INF,
					'hidden'		=> filter_var( $element['hidden'] ?? false, FILTER_VALIDATE_BOOLEAN ),
				];
			}

			uasort( $entries, static fn( array $a, array $b ): int => $a['position'] <=> $b['position'] );

			return $entries;
		}

		/**
		 *	An address that may go into href, or '': http(s) with a host and nothing before it, mailto:, tel:, or a path on this
		 *	site. Whitespace and control characters anywhere are a refusal
		 *
		 *	@param		string		$url					What the element holds
		 *
		 *	@return 	string|null
		 */
		public static function safeUrl( string $url ): ?string {

			$url = trim( $url );

			if( $url === '' || preg_match( '/[\x00-\x20\x7F]/', $url ) === 1 )
				return null;

			// A path, but not "//host" or "/\host", which a browser reads as one
			if( preg_match( '#^/(?![/\\\\])#', $url ) === 1 )
				return $url;

			// A host and nothing before it: user@host is a link to host
			if( preg_match( '#^https?://[^/?\#\\\\@]+(?:[/?\#]|$)#i', $url ) === 1 )
				return $url;

			return preg_match( '#^(?:mailto|tel):[^/\\\\]#i', $url ) === 1 ? $url : null;
		}

		/**
		 *	One entry drawn: the stars and the score, then the text, the name, the number of votes and the source, each only
		 *	where the entry has it. Every value is the editor's and is escaped here; a line break of the text stays one (the part shows it, white-space: pre-line)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					What fill() is given for the component
		 *	@param		string		$content
		 *	@param		array			$entry				One of entries()
		 *	@param		string		$show					stars, both or value
		 *
		 *	@return 	string
		 */
		private static function _card( array &$appData, array $args, string $content, array $entry, string $show ): string {

			$label = \Nino\Components::escape( $entry['label'] );
			$link = $entry['link'] === '' ? '' : \Nino\Components::escape( str_starts_with( $entry['link'], '/' ) === true ? rtrim( \Nino\Filesystem::getDir( $appData ), '/' ). $entry['link'] : $entry['link'] );
			$by = $label !== '' && $link !== '' ? strtr( self::$html['link'], [ '[[href]]' => $link, '[[by]]' => $label ] ) : $label;
			$text = $entry['text'] === '' ? '' : strtr( self::$html['quote'], [ '[[lang]]' => $entry['lang'] === '' ? '' : ' lang="'. \Nino\Components::escape( $entry['lang'] ). '"', '[[quote]]' => \Nino\Components::escape( str_replace( [ "\r\n", "\r" ], "\n", $entry['text'] ) ) ] );
			$name = $entry['title'] === '' ? '' : str_replace( '[[who]]', \Nino\Components::escape( $entry['title'] ), self::$html['who'] );

			return self::_draw( $appData, 'rating-entry', $args, $content, $entry['score'], $entry['count'], $by, $text, $name, $show );
		}

		/**
		 *	The markup of a rating, the one place that writes it for a call with fixed attributes and for an entry
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$component		The component whose template is filled: rating, or rating-entry for an entry
		 *	@param		array			$args					What fill() is given for the component
		 *	@param		string		$content
		 *	@param		string		$score				A valid score, SCORE
		 *	@param		int				$count				The number of votes, 0 for none
		 *	@param		string		$by						The source as markup, escaped, '' for none
		 *	@param		string		$text					The text as markup, '' for none
		 *	@param		string		$name					The name as markup, '' for none
		 *	@param		string		$show					stars, both or value
		 *
		 *	@return 	string
		 */
		private static function _draw( array &$appData, string $component, array $args, string $content, string $score, int $count, string $by, string $text, string $name, string $show ): string {

			// Tenths as a whole number, and from them the halves: 4.7 is four and a half stars, 4.8 is five, 0.2 is none, 0.3 is half of one
			$tenths = (int) round( (float) $score * 10 );
			$halves = intdiv( $tenths + 2, 5 );
			$stars = '';

			for( $i = 1; $i <= 5; $i++ )
				$stars .= strtr( self::$html['star'], [ '[[fill]]' => $halves >= 2 * $i ? 'full' : ( $halves === 2 * $i - 1 ? 'half' : 'empty' ), '[[path]]' => self::STAR ] );

			return \Nino\Components::fill( $appData, $component, $args, $content, [
				'[[stars]]'				=> $show === 'value' ? '' : str_replace( '[[stars]]', $stars, self::$html['stars'] ),
				'[[said]]'				=> $show === 'stars' ? 'rating-said' : 'rating-value',
				'[[sentence]]'		=> \Nino\Components::escape( strtr( self::_word( $appData, 'score/said' ), [ '{score}' => \Nino\Format::number( $appData, number_format( $tenths / 10, 1, '.', '' ) ) ?? $score ] ) ),
				'[[quote]]'				=> $text,
				'[[who]]'					=> $name,
				'[[count-text]]'	=> $count < 1 ? '' : str_replace( '[[count]]', \Nino\Components::escape( strtr( self::_word( $appData, $count === 1 ? 'count/one' : 'count/many' ), [ '{count}' => \Nino\Format::number( $appData, $count ) ?? (string) $count ] ) ), self::$html['count'] ),
				'[[by]]'					=> $by === '' ? '' : str_replace( '[[by]]', $by, self::$html['by'] ),
			] );
		}

		/**
		 *	The class of an entry: the class the register made for rating-entry with the name of the component rating in its place, so
		 *	that an entry looks as the list shows it
		 *
		 *	@param		string		$class				The class of the call
		 *
		 *	@return 	string
		 */
		private static function _class( string $class ): string {

			return str_starts_with( $class, 'rating-entry' ) === true ? 'rating'. substr( $class, strlen( 'rating-entry' ) ) : $class;
		}

		/**
		 *	What stands where there is nothing to draw: nothing on the website, a sentence in the preview of the Builder, so that the
		 *	component keeps a handle there
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					What fill() is given for the component
		 *	@param		string		$content
		 *	@param		string		$component		rating, or rating-entry
		 *	@param		string		$word					score/missing or entry/missing, below /feature/rating/
		 *
		 *	@return 	string
		 */
		private static function _note( array &$appData, string $component, array $args, string $content, string $word ): string {

			if( \Nino\Preview::active( $appData ) === false )
				return '';

			return \Nino\Components::fill( $appData, $component, $args, $content, [
				'[[stars]]'				=> '',
				'[[said]]'				=> 'rating-note',
				'[[sentence]]'		=> \Nino\Components::escape( self::_word( $appData, $word ) ),
				'[[quote]]'				=> '',
				'[[who]]'					=> '',
				'[[count-text]]'	=> '',
				'[[by]]'					=> '',
			] );
		}

		/**
		 *	A word of the rating as the characters it is, for the caller to escape once: the text of the key in the language of
		 *	the page - the Text panel stores a text as html - and the key itself where no language has it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					Below /feature/rating/
		 *
		 *	@return 	string
		 */
		private static function _word( array &$appData, string $key ): string {

			$text = \Nino\Html::resolveTextfill( $appData, '/feature/rating/'. $key );

			return $text === null ? '[[/feature/rating/'. $key. ']]' : \Nino\Components::clean( html_entity_decode( strip_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		}
	}
}

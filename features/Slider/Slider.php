<?php
declare(strict_types=1);
namespace Nino\Modules {

	/**
	 *	Slider: a row of slides that rolls and snaps with no script. The slides stand in a list that scrolls sideways, so
	 *	that a swipe, a trackpad and the keys roll it; the script adds the buttons and the points and keeps them true
	 *
	 *	@package	Nino
	 *	@subpackage	Modules
	 */
	class Slider {

		// The count of the request, shared with every component that numbers what it draws: one key of its own for the sliders
		private const string COUNT = './nino/components/count';

		// What a slider holds while it draws its children: its count of the request ('n') and how many slides have been drawn in it so far ('counter'). Each slide
		// that is drawn - written there or one round of a loop - takes the next number from it
		private const string HELD = './nino/slider/held';

		// The markup the renderer writes besides the templates of the two components: the id of a slide,
		public static array $html = [
			'anchor'	=> ' id="[[slide]]"',
			// Classes the server adds to the root: a row that never has controls to show, and one that has the points alone
			'still'		=> ' slider--still',
			'dots'		=> ' slider--dots',
		];

		/**
		 *	Replace slider: its children drawn in one pass, with the count of the slider and a counter held where the slides find them. Each slide that is drawn,
		 *	written there or as a round of a loop, counts itself and takes slider-<n>-<k> where its call gives no id, n the count of the request and k its place
		 *	among all the slides drawn, so that a page has the same ids on every request and the cache of a page is no harm. The row is still when it has drawn
		 *	at most one slide. The pictures of the two buttons are drawn by the component icon. A child that is no slide is drawn as it is and takes no number.
		 *	Each child keeps its own position in the tree, which is what a preview follows
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			''
		 *	@param		array			$context			The place the call stands in, with the children
		 *
		 *	@return 	string
		 */
		public static function componentSlider( array &$appData, array $args, string $content, array $context ): string {

			$count = $appData[self::COUNT]['slider'] = (int) ( $appData[self::COUNT]['slider'] ?? 0 ) + 1;
			$children = (array) ( $context['children'] ?? [] );
			unset( $context['children'] );

			// A loop in the slider must not wrap its rounds: the slides have to be direct children of the row for the script. The mark of a filter above is
			// taken off here (measured: a filter around such a slider then offers no buttons for this loop - the register refuses that nesting, it is written by hand only)
			$context = \Nino\Modules\Elements::markContext( $context, '' );

			// A slider inside a slide of another one hands the outer state, counter included, back when it is drawn: a slide draws after its children
			$held = $appData[self::HELD] ?? null;
			$appData[self::HELD] = [ 'n' => $count, 'counter' => 0 ];
			$drawn = '';

			foreach( $children as $at => $node )
				$drawn .= \Nino\Components::render( $appData, [ $at => $node ], $context );

			$number = (int) $appData[self::HELD]['counter'];

			if( $held === null )
				unset( $appData[self::HELD] );
			else
				$appData[self::HELD] = $held;

			// The pictures come from the component icon of Basis and not from its files; no trace of the preview in a button
			$icon = static fn( string $name ): string => \Nino\Html::renderSource( $appData, '[icon name="'. $name. '"]', [ 'trace' => false ] );

			// With one slide, or with neither buttons nor points, there is nothing for the script to show, and the style sheet keeps no room for it
			$state = $number <= 1 || ( $args['arrows'] === '0' && $args['points'] === '0' ) ? self::$html['still'] : ( $args['arrows'] === '0' ? self::$html['dots'] : '' );

			return \Nino\Components::fill( $appData, 'slider', $args, $drawn, [
				'[[state]]'		=> $state,
				'[[label]]'		=> $args['label'] === '' ? self::_word( $appData, '/feature/slider/region/name' ) : $args['label'],
				'[[previous]]'	=> $icon( 'arrow-left' ),
				'[[next]]'		=> $icon( 'arrow-right' ),
			] );
		}

		/**
		 *	Replace slide: one slide of the row. It counts itself in its slider, written there or drawn as a round of a loop, and its id is the call's or
		 *	slider-<n>-<k> from the slider that holds it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			What the children drew
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		public static function componentSlide( array &$appData, array $args, string $content, array $context ): string {

			$id = $args['id'];

			if( isset( $appData[self::HELD] ) === true ) {
				$appData[self::HELD]['counter']++;
				$id = $id !== '' ? $id : 'slider-'. (string) $appData[self::HELD]['n']. '-'. (string) $appData[self::HELD]['counter'];
			}

			return \Nino\Components::fill( $appData, 'slide', $args, $content, [
				'[[id]]' => $id === '' ? '' : str_replace( '[[slide]]', $id, self::$html['anchor'] ),
			] );
		}

		/**
		 *	A word of the slider as it is written into html: the text of the key in the language of the page, escaped; where no language has it, the key
		 *	stands there, as it does everywhere else. The name of a row whose call gives none is chosen here, which is why it is no text fill of the template
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key
		 *
		 *	@return 	string
		 */
		private static function _word( array &$appData, string $key ): string {
			$word = \Nino\Html::resolveTextfill( $appData, $key );

			// The Text panel stores what a person typed as html (' is &#039;), so the word is made text before it is escaped, as the kernel does for a text fill of a template
			return \Nino\Components::escape( $word === null ? '[['. $key. ']]' : html_entity_decode( \Nino\Components::clean( $word ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		}
	}
}

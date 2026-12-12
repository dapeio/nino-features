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

		// What a slider tells the slide it is drawing: the id the slide takes where its call gives none
		private const string HELD = './nino/slider/held';

		// The markup the renderer writes besides the templates of the two components: the id of a slide,
		public static array $html = [
			'anchor'	=> ' id="[[slide]]"',
			// Classes the server adds to the root: a row that never has controls to show, and one that has the points alone
			'still'		=> ' slider--still',
			'dots'		=> ' slider--dots',
		];

		/**
		 *	Replace slider: its children drawn one by one, each told the id it takes where its call gives none - slider-<n>-<k>, n the count of the request and k
		 *	the place among the slides of this slider, so that a page has the same ids on every request and the cache of a page is no harm - and the pictures
		 *	of the two buttons drawn by the component icon. A child that is no slide is drawn as it is. Each child keeps its own position in the tree, which
		 *	is what a preview follows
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

			// A slider inside a slide of another one hands the outer state back when it is drawn
			$held = $appData[self::HELD] ?? null;
			$drawn = '';
			$number = 0;

			foreach( $children as $at => $node ) {

				$number += is_array( $node ) === true && ( $node['n'] ?? null ) === 'slide' ? 1 : 0;
				$appData[self::HELD] = [ 'fallback' => 'slider-'. (string) $count. '-'. (string) $number ];
				$drawn .= \Nino\Components::render( $appData, [ $at => $node ], $context );
			}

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
		 *	Replace slide: one slide of the row. The id is the call's or the one its slider handed it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			What the children drew
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		public static function componentSlide( array &$appData, array $args, string $content, array $context ): string {

			$id = $args['id'] !== '' ? $args['id'] : (string) ( $appData[self::HELD]['fallback'] ?? '' );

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

<?php
declare(strict_types=1);
namespace Nino\Modules {

	/**
	 *	Tabs: a set of fields of which one shows at a time. The bar of the labels is written by the server, beside the
	 *	fields, so that the page does not move when the script arrives, and where no script runs every field stands under
	 *	its own title
	 *
	 *	@package	Nino
	 *	@subpackage	Modules
	 */
	class Tabs {

		// The count of the request, shared with every component that numbers what it draws: one key of its own for the sets of tabs
		private const string COUNT = './nino/components/count';

		// What a set holds while it draws its children, and what its tabs tell it: the count n of the set, the number of tabs drawn so far and the list of [ id, title ] each of them appended.
		// A tab takes tabs-<n>-<number> where its call gives no id; the set builds its bar from the list once all children are drawn
		private const string HELD = './nino/tabs/held';

		// The markup the renderer writes besides the templates of the two components: one label of the bar, the id a field takes where its call gave none
		// and the link a field names its label by
		public static array $html = [
			'anchor'	=> ' id="[[panel]]"',
			'label'		=> '<a class="tabs-tab" href="#[[panel]]" id="[[panel]]-tab">[[title]]</a>',
			'labelled'	=> ' aria-labelledby="[[panel]]-tab"',
		];

		/**
		 *	Replace tabs: its children drawn once, in one pass. Each tab that is drawn - written directly or as a round of a loop - reports itself into the state
		 *	the set holds: it takes the next number of the set, tabs-<n>-<k> with n the count of the request and k the number among the tabs drawn, as its id where
		 *	its call gives none, so that a page has the same ids on every request and the cache of a page is no harm, and it appends its id and its title to the
		 *	list the bar is built from, in the order of drawing. The title a tab says is the one the register has made ready, which is what a text place of a block
		 *	is resolved to; the attributes of the node would hold it unresolved. A child that is no tab is drawn as it is and takes no number and has no label.
		 *	Each child keeps its own position in the tree, which is what a preview follows
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			''
		 *	@param		array			$context			The place the call stands in, with the children
		 *
		 *	@return 	string
		 */
		public static function componentTabs( array &$appData, array $args, string $content, array $context ): string {

			$count = $appData[self::COUNT]['tabs'] = (int) ( $appData[self::COUNT]['tabs'] ?? 0 ) + 1;
			$children = (array) ( $context['children'] ?? [] );
			unset( $context['children'] );

			// A loop in the set must not wrap its rounds: under a collection-filter every round is put in a div, which is not a direct child of the panels, and
			// the script then finds no field for the labels (measured in Chromium: the set is left alone and all fields show). Without the mark the rounds are the
			// tabs themselves; the filter then shows no buttons for this loop
			$context = \Nino\Modules\Elements::markContext( $context, '' );

			// A set inside a field of another one hands the outer state back when it is drawn
			$held = $appData[self::HELD] ?? null;
			$appData[self::HELD] = [ 'count' => $count, 'number' => 0, 'said' => [] ];
			$drawn = \Nino\Components::render( $appData, $children, $context );
			$bar = '';

			foreach( (array) $appData[self::HELD]['said'] as $said )
				$bar .= strtr( self::$html['label'], [ '[[panel]]' => $said['id'], '[[title]]' => $said['title'] ] );

			if( $held === null )
				unset( $appData[self::HELD] );
			else
				$appData[self::HELD] = $held;

			return \Nino\Components::fill( $appData, 'tabs', $args, $drawn, [ '[[bar]]' => $bar ] );
		}

		/**
		 *	Replace tab: a field with its title above what it holds. The tab reports itself to the set it is drawn in: it takes the next number of the set, its id is
		 *	the call's or tabs-<n>-<number>, and the id and the title are appended to what the set builds its label from. Its content is drawn before this runs, so
		 *	a set inside it has been drawn and has handed the state of the outer set back by then. A tab that stands outside a set has the id of its call, if any,
		 *	and no label anywhere. In a loop the id of the call is dropped by the loop, so the tab takes the number
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			What the children drew
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		public static function componentTab( array &$appData, array $args, string $content, array $context ): string {

			$number = isset( $appData[self::HELD] ) === true ? ++$appData[self::HELD]['number'] : 0;
			$id = $args['id'] !== '' ? $args['id'] : ( $number === 0 ? '' : 'tabs-'. (string) $appData[self::HELD]['count']. '-'. (string) $number );

			if( $id !== '' && isset( $appData[self::HELD] ) === true )
				$appData[self::HELD]['said'][] = [ 'id' => $id, 'title' => $args['title'] ];

			return \Nino\Components::fill( $appData, 'tab', $args, $content, [
				'[[id]]'			=> $id === '' ? '' : str_replace( '[[panel]]', $id, self::$html['anchor'] ),
				'[[labelled]]'	=> $id === '' ? '' : str_replace( '[[panel]]', $id, self::$html['labelled'] ),
			] );
		}
	}
}

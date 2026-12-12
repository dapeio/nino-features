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

		// What a set tells the tab it is drawing and what the tab tells back: the id the tab takes where the call gives none and, once drawn, the id and the title it ended up with
		private const string HELD = './nino/tabs/held';

		// The markup the renderer writes besides the templates of the two components: one label of the bar, the id a field takes where its call gave none
		// and the link a field names its label by
		public static array $html = [
			'anchor'	=> ' id="[[panel]]"',
			'label'		=> '<a class="tabs-tab" href="#[[panel]]" id="[[panel]]-tab">[[title]]</a>',
			'labelled'	=> ' aria-labelledby="[[panel]]-tab"',
		];

		/**
		 *	Replace tabs: its children drawn one by one, each told the id it takes where its call gives none - tabs-<n>-<k>, n the count of the request and k the
		 *	place among the tabs of this set, so that a page has the same ids on every request and the cache of a page is no harm - and the bar of labels built
		 *	from what each of them said about itself. The title a tab says is the one the register has made ready, which is what a text place of a block is
		 *	resolved to; the attributes of the node would hold it unresolved. A child that is no tab is drawn as it is and has no label. Each child keeps its own
		 *	position in the tree, which is what a preview follows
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

			// A set inside a field of another one hands the outer state back when it is drawn
			$held = $appData[self::HELD] ?? null;
			$drawn = '';
			$bar = '';
			$number = 0;

			foreach( $children as $at => $node ) {

				$tab = is_array( $node ) === true && ( $node['n'] ?? null ) === 'tab';
				$number += $tab === true ? 1 : 0;
				$appData[self::HELD] = [ 'fallback' => 'tabs-'. (string) $count. '-'. (string) $number, 'said' => null ];
				$drawn .= \Nino\Components::render( $appData, [ $at => $node ], $context );
				$said = $appData[self::HELD]['said'] ?? null;

				if( $tab === true && is_array( $said ) === true )
					$bar .= strtr( self::$html['label'], [ '[[panel]]' => $said['id'], '[[title]]' => $said['title'] ] );
			}

			if( $held === null )
				unset( $appData[self::HELD] );
			else
				$appData[self::HELD] = $held;

			return \Nino\Components::fill( $appData, 'tabs', $args, $drawn, [ '[[bar]]' => $bar ] );
		}

		/**
		 *	Replace tab: a field with its title above what it holds. The id is the call's or the one its set handed it, and the title and the id are what the
		 *	set builds its label from. A tab that stands outside a set has the id of its call, if any, and no label anywhere
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			What the children drew
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		public static function componentTab( array &$appData, array $args, string $content, array $context ): string {

			$id = $args['id'] !== '' ? $args['id'] : (string) ( $appData[self::HELD]['fallback'] ?? '' );

			if( $id !== '' && isset( $appData[self::HELD] ) === true )
				$appData[self::HELD]['said'] = [ 'id' => $id, 'title' => $args['title'] ];

			return \Nino\Components::fill( $appData, 'tab', $args, $content, [
				'[[id]]'			=> $id === '' ? '' : str_replace( '[[panel]]', $id, self::$html['anchor'] ),
				'[[labelled]]'	=> $id === '' ? '' : str_replace( '[[panel]]', $id, self::$html['labelled'] ),
			] );
		}
	}
}

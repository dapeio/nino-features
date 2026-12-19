<?php
declare(strict_types=1);
namespace Nino\Modules {

	/**
	 *	Reveal: images, columns and the titles of sections move into view as the page scrolls, and a button takes the visitor back
	 *	to the top. The manifest names the tokens of the page and the assets; the stylesheet holds the movements and the script
	 *	marks what moves, makes the button and shows the arrow of a section, so there is nothing to do at the request but tell the script its word
	 *
	 *	@package	Nino
	 *	@subpackage	Modules
	 */
	class Reveal {

		/**
		 *	Tell the Jstext module the name of the button: a published key is public, so the prefix is the word the script reads and nothing else
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			if( class_exists( '\\Nino\\Modules\\Jstext' ) === true )
				\Nino\Modules\Jstext::publish( $appData, [ '/feature/reveal/top/' ] );
		}
	}
}

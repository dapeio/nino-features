<?php
declare(strict_types=1);

namespace Nino\Modules\ThemeLab {

	use Nino\Modules\Theme;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	ThemeLab\Offer		The answer of the lab to the hook /builder/offer: on a theme website the dialog "Insert block" of a page offers the blocks of the project and of the working theme. A block that
	 *										comes from a feature - the Basis too - is not offered: the person imports it into the theme in the lab, and then it is a block of the theme. The note says so. A block that is
	 *										not offered is not locked: a page that carries it opens, changes its form and is saved
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Offer {

		/**
		 *	The listener of the hook: the entries of a page whose source is a feature other than the theme are taken out of the list, and the note says that the blocks of the features are imported
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$event				(reference) 'side' and 'blocks'; 'blocks' is set to what stays and 'note' to import where something was taken
		 *
		 *	@return 	void
		 */
		public static function listen( array &$appData, array &$event ): void {

			if( ( $event['side'] ?? '' ) !== \Nino\Modules\Builder\Library::PAGE || is_array( $event['blocks'] ?? null ) === false || Theme::working( $appData ) === false )
				return;

			$features = \Nino\Features::all( $appData );
			$stay = array_values( array_filter( $event['blocks'], static fn( array $entry ): bool => in_array( (string) ( $entry['source'] ?? '' ), [ 'project', 'theme' ], true ) === true || isset( $features[(string) ( $entry['source'] ?? '' )] ) === false ) );

			if( count( $stay ) === count( $event['blocks'] ) )
				return;

			$event['blocks'] = $stay;
			$event['note'] = 'import';
		}
	}
}

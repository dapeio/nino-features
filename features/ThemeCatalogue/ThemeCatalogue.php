<?php
declare(strict_types=1);
/**
 *	Nino									A compact filesystembased php framework
 *	Modules\ThemeCatalogue	see _nino/Nino/Modules/Modules.php for the
 *												package-level docblock
 *
 *	@package							Dape/Nino
 *	@author								David Perchermeier <mail@dape.io>
 *	@link									https://github.com/dapeio/nino
 */
namespace Nino\Modules {

	use Nino\Modules\Theme\Sources;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	ThemeCatalogue		The themes a project can take, as a list with a picture each: the one delivered with Theme, the installed ones and the themes of the project
	 *
	 *										The feature reads what Theme lists (Theme::sources()) and writes nothing of its own: a theme is taken as the working theme by Theme::activate(), which
	 *										saves a state first and answers what the change left out; a theme file that is chosen is held and shown (Theme::stage()) and then kept in the own themes
	 *										(Theme::keep()), a theme of the own themes is packed as a file (Theme::pack()) and taken away (Theme::removeOwn()) - all of it Theme's, behind the right of the panel. The themes of the catalogue
	 *										on the net are the kernel's (\Nino\Catalogue): they are offered, installed below private/packages/themes - with the features they ask for, which are switched on as the Features panel
	 *										switches them - and taken away from the panel, behind the right of the panel and the right of the Features panel. It registers nothing for the website - no hook, no stylesheet, no script - so that a
	 *										project that switches it off shows its pages as it did, and it writes nothing but the config.php that lists the features. Everything else is the
	 *										panel (ThemeCatalogue\Admin)
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class ThemeCatalogue {

		// The right to work in the panel and through its actions, which no role gets by itself
		public const string PERM = '/_admin/theme-catalogue/manage';

		/**
		 *	The panels of this feature
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											The classes of the panels
		 */
		public static function adminPanels( array &$appData ): array {
			return [ \Nino\Modules\ThemeCatalogue\Admin::class ];
		}

		/**
		 *	The themes of the project in the order Theme lists them, each with what a card needs: the working theme is the one of the same key and version as the working theme - the first
		 *	of the own themes, the installed ones and the delivered one, in that order, since a working theme carries no kind and a key may be in more than one of them
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											[ [ 'kind' => shipped, installed or own, 'key', 'name' (text or locale => text), 'version', 'license', 'preview' => bool, 'working' => bool ], ... ]
		 */
		public static function themes( array &$appData ): array {

			$themes = [];

			foreach( \Nino\Modules\Theme::sources( $appData ) as $source )
				$themes[] = [ 'kind' => $source['kind'], 'key' => $source['key'], 'name' => $source['name'], 'version' => $source['version'], 'license' => $source['license'], 'preview' => $source['preview'], 'working' => false ];

			$working = \Nino\Modules\Theme::working( $appData ) === true ? ( \Nino\Modules\Theme::current( $appData )['theme'] ?? null ) : null;

			if( is_array( $working ) === false || is_string( $working['key'] ?? null ) === false || is_string( $working['version'] ?? null ) === false )
				return $themes;

			foreach( [ Sources::OWN, Sources::INSTALLED, Sources::SHIPPED ] as $kind )
				foreach( $themes as $at => $theme )
					if( $theme['kind'] === $kind && $theme['key'] === $working['key'] && $theme['version'] === $working['version'] ) {

						$themes[$at]['working'] = true;

						return $themes;
					}

			return $themes;
		}
	}
}

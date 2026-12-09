<?php
declare(strict_types=1);

namespace Nino\Modules\ThemeLab {

	use Nino\Modules\Theme;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	ThemeLab\Take			What a copy of a block leaves to do: the looks its templates name that the working theme has not. Those the source of the copy has are offered to be fetched by the look
	 *										path of Theme::take() (theme-lab/take); those it has not - and every one for a block of the block pool, which brings no looks - are said: the block is drawn in the standard look
	 *										there. The copy itself is made by ThemeLab\BlockPool (theme-lab/pool-take); this class changes nothing
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Take {

		// The most characters of a name or a word that is sent to the screen
		private const int SHOWN = 120;

		public static function shown( mixed $text, int $most = self::SHOWN ): string {
			return is_string( $text ) === true ? mb_substr( (string) preg_replace( '/[\x00-\x1F\x7F]/', '', $text ), 0, $most ) : '';
		}

		/**
		 *	A text a theme writes - a text, or a map of language => text - as the text of a language, cut
		 *
		 *	@param		mixed			$text
		 *	@param		string		$locale
		 *	@param		int				$most
		 *
		 *	@return 	string
		 */
		public static function words( mixed $text, string $locale, int $most = self::SHOWN ): string {
			return self::shown( is_string( $text ) === true || is_array( $text ) === true ? \Nino\Features::localized( $text, $locale ) : '', $most );
		}

		/**
		 *	What a block of the working theme names that the working theme has not: every look its templates name - block.tpl and each variant - that the looks of its component do not list. For each the
		 *	source it was taken from - the theme the request names - says whether it has the look: then 'group' and 'label' are its own and the look is to be fetched with theme-lab/take, else the
		 *	group is '' and the block draws the standard look of the component there
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$kind					The kind of the source the block was taken from, '' for a block of the pool
		 *	@param		string		$key					The key of the source, '' for a block of the pool
		 *	@param		string		$block				The key of the block in the working theme
		 *	@param		string		$locale				The language of the labels
		 *
		 *	@return 	array											[ [ 'component', 'look', 'group', 'label', 'fetch' => bool ], ... ] by component and look
		 */
		public static function looks( array &$appData, string $kind, string $key, string $block, string $locale ): array {

			$listed = \Nino\Blocks::all( $appData )[$block] ?? null;

			if( is_array( $listed ) === false )
				return [];

			$named = [];

			foreach( array_merge( [ (array) ( $listed['looks'] ?? [] ) ], array_column( (array) ( $listed['variants'] ?? [] ), 'looks' ) ) as $looks )
				foreach( is_array( $looks ) === true ? $looks : [] as $component => $words )
					foreach( (array) $words as $look )
						$named[(string) $component][(string) $look] = true;

			ksort( $named );

			$source = [];

			foreach( Theme::sourceParts( $appData, $kind, $key )['parts'] as $part )
				foreach( $part['looks'] as $look )
					$source[$look['component']. '.'. $look['look']] = [ 'group' => $part['group'], 'label' => $look['label'] ];

			$out = [];

			foreach( $named as $component => $words ) {

				// A component the website has none of - the feature of it is off - has no looks to have: the block is not drawn there at all
				if( isset( $appData[\Nino\Components::REGISTRY][$component] ) === false )
					continue;

				$have = \Nino\Components::looks( $appData, $component )['looks'];
				ksort( $words );

				foreach( array_keys( $words ) as $look ) {

					if( array_key_exists( $look, $have ) === true )
						continue;

					$there = $source[$component. '.'. $look] ?? null;
					$out[] = [
						'component'	=> self::shown( $component, \Nino\Components::NAME_LENGTH ),
						'look'			=> self::shown( $look, \Nino\Components::NAME_LENGTH ),
						'group'			=> $there === null ? '' : self::shown( $there['group'], \Nino\Components::NAME_LENGTH ),
						'label'			=> $there === null ? '' : self::words( $there['label'], $locale ),
						'fetch'			=> $there !== null,
					];
				}
			}

			return $out;
		}
	}
}

<?php
declare(strict_types=1);

namespace Nino\Modules\ThemeLab {

	use Nino\Modules\Theme;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	ThemeLab\Take			What a copy of a block leaves to do: the looks its templates name that the working theme has not. Those the source of the copy has are offered to be fetched by the look
	 *										path of Theme::take() (theme-lab/take); those it has not are said: the block is drawn in the standard look
	 *										there. For a block of the block pool the looks the block brings are offered (carried by the block, ticked where its templates name them), and a look the working theme has is left as it is. The copy itself is made by ThemeLab\BlockPool (theme-lab/pool-take); this class changes nothing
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
		 *	The block of the pool brings its looks itself: every look of its parts is listed, the ones its templates name as 'named' and the ones the working theme has as 'have' - those are not fetched, the
		 *	look of the working theme stays as it is. The looks its templates name that its parts have none of are listed as a theme's are, with no group
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$kind					The kind of the source the block was taken from, '' for a block of the pool, FEATURES for a block of the features
		 *	@param		string		$key					The key of the source, '' for a block of the pool
		 *	@param		string		$block				The key of the block in the working theme
		 *	@param		string		$locale				The language of the labels
		 *	@param		string		$from					The key of the block in the pool or in the blocks of the features (the kind says which) where it was taken from there, else ''
		 *	@param		array|null	$forms				The forms of the block that were taken, '' for block.tpl: the looks of those forms alone are listed - of a pool block the ones its parts bring that those templates do not name are left out. null lists them all
		 *
		 *	@return 	array											[ [ 'component', 'look', 'group', 'label', 'fetch' => bool ], ... ] by component and look; for a block of the pool each entry has 'named', 'have', 'room' - how many more looks of the component the part of the working theme can take - and 'limit', the most a part has of one component as well
		 */
		public static function looks( array &$appData, string $kind, string $key, string $block, string $locale, string $from = '', ?array $forms = null ): array {

			$listed = \Nino\Blocks::all( $appData )[$block] ?? null;

			if( is_array( $listed ) === false )
				return [];

			$named = [];

			$lists = $forms === null || in_array( '', $forms, true ) === true ? [ (array) ( $listed['looks'] ?? [] ) ] : [];

			foreach( (array) ( $listed['variants'] ?? [] ) as $name => $variant )
				if( $forms === null || in_array( (string) $name, $forms, true ) === true )
					$lists[] = (array) ( $variant['looks'] ?? [] );

			foreach( $lists as $looks )
				foreach( $looks as $component => $words )
					foreach( (array) $words as $look )
						$named[(string) $component][(string) $look] = true;

			ksort( $named );

			if( $from !== '' ) {

				$brought = self::_poolLooks( $appData, $kind, $from, $named, $locale, $forms !== null );

				// A block of the features is offered as a block of a theme is: the looks of its parts that the working theme has stay as they are and are not listed
				return $kind === BlockPool::FEATURES ? array_values( array_filter( $brought, static fn( array $one ): bool => $one['have'] !== true ) ) : $brought;
			}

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

		/**
		 *	The looks of a block taken from the pool: those its parts bring, whether its templates name them or not, and those its templates name that its parts have none of and the working theme has not
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$kind					'' for a block of the pool, FEATURES for a block of the features
		 *	@param		string		$from					The key of the block in that source
		 *	@param		array			$named				component => look => true, the looks the templates of the copy name
		 *	@param		string		$locale				The language of the labels
		 *	@param		bool			$only					Whether the looks the templates do not name are left out: forms were taken, and the parts of the block are those of all its forms
		 *
		 *	@return 	array											As looks() answers it, each entry with 'named' - the templates of the copy name the look -, 'have' - the working theme has the look: it is not fetched and stays as it is -, 'room' and 'limit' (see looks())
		 */
		private static function _poolLooks( array &$appData, string $kind, string $from, array $named, string $locale, bool $only = false ): array {

			$carried = [];

			foreach( BlockPool::parts( BlockPool::folderOf( $appData, $kind, $from ) ?? [] ) as $part )
				foreach( $part['looks'] as $look )
					$carried[$look['component']][$look['look']] = [ 'group' => $part['group'], 'label' => $look['entry']['label'] ];

			$all = $named;

			foreach( $only === true ? [] : $carried as $component => $words )
				foreach( array_keys( $words ) as $look )
					$all[$component][$look] = true;

			ksort( $all );

			$out = [];
			$working = Theme::current( $appData )['files'];

			foreach( $all as $component => $words ) {

				// A component the website has none of - the feature of it is off - has no looks to have: the block is not drawn there at all
				if( isset( $appData[\Nino\Components::REGISTRY][$component] ) === false )
					continue;

				$have = \Nino\Components::looks( $appData, (string) $component )['looks'];
				ksort( $words );

				foreach( array_keys( $words ) as $look ) {

					$there = $carried[$component][$look] ?? null;
					$has = array_key_exists( $look, $have );

					// A look the block's parts have none of is said as a theme's is, and only where the working theme has none
					if( $has === true && $there === null )
						continue;

					$out[] = [
						'component'	=> self::shown( (string) $component, \Nino\Components::NAME_LENGTH ),
						'look'			=> self::shown( (string) $look, \Nino\Components::NAME_LENGTH ),
						'group'			=> $there === null ? '' : self::shown( $there['group'], \Nino\Components::NAME_LENGTH ),
						'label'			=> $there === null ? '' : self::words( $there['label'], $locale ),
						'fetch'			=> $there !== null && $has === false,
						'named'			=> isset( $named[$component][$look] ),
						'have'			=> $has,
						'room'			=> $there === null ? 0 : BlockPool::room( $working, $there['group'], (string) $component ),
						'limit'			=> BlockPool::MAX_LOOKS,
					];
				}
			}

			return $out;
		}
	}
}

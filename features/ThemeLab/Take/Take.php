<?php
declare(strict_types=1);

namespace Nino\Modules\ThemeLab {

	use Nino\Modules\Theme;
	use Nino\Modules\ThemeLab as Feature;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	ThemeLab\Take			Taking a block of another theme into the working theme: the blocks a source has, the copy (Theme::take(), the form blocks/<key>) and what the copy leaves to do - the looks its
	 *										templates name that the working theme has not. Those the same source has are offered to be fetched by the look path of Theme::take() (theme-lab/take); those it has not are said:
	 *										the block draws the standard look there. Every action asks for the right of the panel and for a website that is a theme website, and nothing of the source is changed
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Take {

		// The most characters of a name or a word that is sent to the screen
		private const int SHOWN = 120;

		public static function actions(): array {

			return [
				'theme-lab/take-blocks'	=> [ self::class, 'apiBlocks' ],
				'theme-lab/take-block'	=> [ self::class, 'apiBlock' ],
			];
		}

		/**
		 *	The line of the activity log for an action of this class that was made
		 *
		 *	@param		string		$action				The action of the request
		 *	@param		array 		$data					What the request posted
		 *
		 *	@return 	string										The line, '' for an action that has none
		 */
		public static function log( string $action, array $data ): string {

			return $action === 'theme-lab/take-block' ? 'Take block "'. \Nino\Admin\Admin::postString( $data, 'block' ). '" from the theme "'. \Nino\Admin\Admin::postString( $data, 'key' ). '"' : '';
		}

		private static function _shown( mixed $text, int $most = self::SHOWN ): string {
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
		private static function _words( mixed $text, string $locale, int $most = self::SHOWN ): string {
			return self::_shown( is_string( $text ) === true || is_array( $text ) === true ? \Nino\Features::localized( $text, $locale ) : '', $most );
		}

		/**
		 *	The right of the panel and a theme website
		 *
		 *	@return 	bool											False after the answer
		 */
		private static function _gate( array &$appData, array &$request ): bool {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, Feature::PERM ) === false )
				return false;

			if( Theme::working( $appData ) === false ) {
				\Nino\Http::fail( $request, 409, 'the project is no theme website', 'theme-lab_no_theme' );
				return false;
			}

			return true;
		}

		/**
		 *	The refusal of Theme where the source or the block is the fault: what is not there to take is the code of the lab, the rest the panel Theme's
		 *
		 *	@param		array			&$request
		 *	@param		array			$problem			What a method of Theme answered under 'problem'
		 *	@param		string		$block				The key of the block
		 */
		private static function _refused( array &$request, array $problem, string $block ): void {

			$code = (string) ( $problem['code'] ?? '' );

			if( $code === 'missing' || $code === 'unknown' )
				\Nino\Http::fail( $request, 404, 'the theme has no such block to take', 'theme-lab_take_block', [ self::_shown( $block, \Nino\Components::NAME_LENGTH ) ], 'block' );
			else if( $code === 'changed' )
				\Nino\Http::fail( $request, 409, 'the working theme was changed meanwhile', 'theme-lab_changed' );
			else
				\Nino\Modules\Theme\Admin::refuse( $request, $problem );
		}

		/**
		 *	The source a request names: its kind and key
		 *
		 *	@return 	array											[ kind, key ]
		 */
		private static function _source(): array {

			$data = \Nino\Admin\Admin::postData();

			return [ \Nino\Admin\Admin::postString( $data, 'kind' ), \Nino\Admin\Admin::postString( $data, 'key' ) ];
		}

		/**
		 *	The blocks a source has to take, for the dialog: words only. Looking changes nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiBlocks( array &$appData, array &$request ): void {

			if( self::_gate( $appData, $request ) === false )
				return;

			[ $kind, $key ] = self::_source();
			$locale = \Nino\Admin\Admin::sessionLocale( $appData );
			$read = Theme::sourceBlocks( $appData, $kind, $key );

			if( $read['problem'] !== null ) {
				self::_refused( $request, $read['problem'], '' );
				return;
			}

			$blocks = [];

			foreach( $read['blocks'] as $block ) {

				$looks = [];

				foreach( $block['looks'] as $component => $words )
					foreach( $words as $look )
						$looks[] = [ 'component' => self::_shown( (string) $component, \Nino\Components::NAME_LENGTH ), 'look' => self::_shown( (string) $look, \Nino\Components::NAME_LENGTH ) ];

				$variants = [];

				foreach( $block['variants'] as $name => $label )
					$variants[] = [ 'name' => self::_shown( (string) $name, \Nino\Components::NAME_LENGTH ), 'label' => self::_words( $label, $locale ) ];

				$blocks[] = [
					'key'					=> self::_shown( $block['key'], \Nino\Components::NAME_LENGTH ),
					'name'				=> self::_words( $block['name'], $locale ),
					'description'	=> self::_words( $block['description'], $locale, 240 ),
					'category'		=> self::_shown( $block['category'], 20 ),
					'side'				=> $block['side'],
					'variants'		=> $variants,
					'looks'				=> $looks,
					'pictures'		=> count( $block['pictures'] ),
					'reason'			=> self::_shown( $block['reason'], 300 ),
				];
			}

			\Nino\Http::ok( $request, [
				'source'	=> [ 'kind' => $kind, 'key' => self::_shown( $key, \Nino\Components::NAME_LENGTH ), 'version' => self::_shown( (string) $read['source']['version'], 32 ), 'name' => self::_words( $read['source']['name'], $locale ) ],
				'blocks'	=> $blocks,
				'more'		=> $read['more'],
			] );
		}

		/**
		 *	Take a block of a source as a copy (Theme::take(), blocks/<key>): the request names the source by its kind and key and the block by its key in the source, and the path is made here.
		 *	Soft, on the stamp the screen read. The answer says the key the copy has (it is -2, -3 ... where the key was taken) and what the copy leaves to do: the looks its templates name that the
		 *	working theme has not, each with whether the source has it to be fetched
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiBlock( array &$appData, array &$request ): void {

			if( self::_gate( $appData, $request ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$block = \Nino\Admin\Admin::postString( $data, 'block' );

			if( strlen( $block ) > \Nino\Components::NAME_LENGTH || preg_match( \Nino\Components::NAME, $block ) !== 1 ) {
				\Nino\Http::fail( $request, 400, 'the request names no block', 'theme-lab_take_block', [ self::_shown( $block, \Nino\Components::NAME_LENGTH ) ], 'block' );
				return;
			}

			if( \Nino\Admin\Admin::postString( $data, 'stamp' ) !== Theme::stamp( $appData ) ) {
				\Nino\Http::fail( $request, 409, 'the working theme was changed meanwhile', 'theme-lab_changed' );
				return;
			}

			[ $kind, $key ] = self::_source();
			$done = Theme::take( $appData, $kind, $key, 'blocks/'. $block, \Nino\Admin\Admin::postString( $data, 'stamp' ) );

			if( $done['problem'] !== null ) {
				self::_refused( $request, $done['problem'], $block );
				return;
			}

			$locale = \Nino\Admin\Admin::sessionLocale( $appData );

			\Nino\Http::ok( $request, [
				'stamp'		=> Theme::stamp( $appData ),
				'as'			=> $done['as'],
				'named'		=> $done['named'] === '' ? '' : self::_words( $done['named'], $locale ),
				'taken'		=> [ 'block' => $block, 'as' => $done['as'], 'source' => [ 'key' => self::_shown( $key, \Nino\Components::NAME_LENGTH ), 'name' => self::_words( $done['source']['name'] ?? '', $locale ), 'version' => self::_shown( (string) ( $done['source']['version'] ?? '' ), 32 ) ] ],
				'looks'		=> self::looks( $appData, $kind, $key, $done['as'], $locale ),
			] );
		}

		/**
		 *	What a block of the working theme names that the working theme has not: every look its templates name - block.tpl and each variant - that the looks of its component do not list. For each the
		 *	source it was taken from - the theme the request names - says whether it has the look: then 'group' and 'label' are its own and the look is to be fetched with theme-lab/take, else the
		 *	group is '' and the block draws the standard look of the component there
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$kind					The kind of the source the block was taken from
		 *	@param		string		$key					The key of the source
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
						'component'	=> self::_shown( $component, \Nino\Components::NAME_LENGTH ),
						'look'			=> self::_shown( $look, \Nino\Components::NAME_LENGTH ),
						'group'			=> $there === null ? '' : self::_shown( $there['group'], \Nino\Components::NAME_LENGTH ),
						'label'			=> $there === null ? '' : self::_words( $there['label'], $locale ),
						'fetch'			=> $there !== null,
					];
				}
			}

			return $out;
		}
	}
}

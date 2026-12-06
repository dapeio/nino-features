<?php
declare(strict_types=1);

namespace Nino\Modules\ThemeLab {

	use Nino\Modules\Builder\Custom;
	use Nino\Modules\Builder\Library;
	use Nino\Modules\Builder\Staged;
	use Nino\Modules\Builder\Tree;
	use Nino\Modules\Theme;
	use Nino\Modules\ThemeLab as Feature;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	ThemeLab\Block		The actions of the area Blocks of the panel of the lab: the list of the blocks of the working theme, making one, the sheet of the editor of the Builder that one of them is - its
	 *										preview, its save and the three questions the editor asks of its host - renaming and removing one. Every action asks for the right of the panel and for a website that is a theme
	 *										website. A block is written by Theme (Theme::write(), Theme::change()) into blocks/<key>/ of the working theme and nowhere else, on the stamp the screen read; the pictures a person
	 *										chose for a place come from the Builder's Staged, which keeps them for the session and the block they were for
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Block {

		// What a failed question of the editor says where the sheet was changed meanwhile: the code the editor takes for the conflict of a save
		private const string CHANGED = 'blocks_changed';

		// The pattern of a text that is no name, no description and no label: markup, control characters, the marks of the format and the opening of a fill
		private const string UNSAFE = '/[<>\x00-\x1F\x7F\p{Cf}\p{Zl}\p{Zp}]|\[\[/u';

		public static function actions(): array {

			return [
				'theme-lab/block-list'			=> [ self::class, 'apiList' ],
				'theme-lab/block-make'			=> [ self::class, 'apiMake' ],
				'theme-lab/block-open'			=> [ self::class, 'apiOpen' ],
				'theme-lab/block-preview'		=> [ self::class, 'apiPreview' ],
				'theme-lab/block-save'			=> [ self::class, 'apiSave' ],
				'theme-lab/block-offer'			=> [ self::class, 'apiOffer' ],
				'theme-lab/block-notation'	=> [ self::class, 'apiNotation' ],
				'theme-lab/block-keys'			=> [ self::class, 'apiKeys' ],
				'theme-lab/block-rename'		=> [ self::class, 'apiRename' ],
				'theme-lab/block-remove'		=> [ self::class, 'apiRemove' ],
			];
		}

		/**
		 *	The line of the activity log for an action of this area that was made
		 *
		 *	@param		string		$action				The action of the request
		 *	@param		array 		$data					What the request posted
		 *
		 *	@return 	string										The line, '' for an action that has none
		 */
		public static function log( string $action, array $data ): string {

			$key = \Nino\Admin\Admin::postString( $data, 'key' );

			return match( $action ) {
				'theme-lab/block-make'		=> 'Make block "'. Sheet::keyOf( self::_first( $data['name'] ?? '' ) ). '" in the working theme',
				'theme-lab/block-save'		=> 'Save block "'. $key. '" of the working theme',
				'theme-lab/block-rename'	=> 'Rename block "'. $key. '" of the working theme to "'. \Nino\Admin\Admin::postString( $data, 'to' ). '"',
				'theme-lab/block-remove'	=> 'Remove block "'. $key. '" from the working theme',
				default										=> '',
			};
		}

		/**
		 *	A name a request gives as one text: the text, or the first of a map of languages
		 *
		 *	@param		mixed			$given
		 *
		 *	@return 	string
		 */
		private static function _first( mixed $given ): string {

			if( is_array( $given ) === true )
				$given = reset( $given );

			return is_string( $given ) === true ? mb_substr( (string) preg_replace( '/[\x00-\x1F\x7F]/', '', $given ), 0, 120 ) : '';
		}

		private static function _fail( array &$request, int $status, string $message, string $code, array $params = [], string $field = '' ): void {
			\Nino\Http::fail( $request, $status, $message, $code, $params, $field );
		}

		/**
		 *	The right of the panel, a website that is a theme website, and the staged pictures that ran out let go of
		 *
		 *	@return 	bool											False after the answer
		 */
		private static function _gate( array &$appData, array &$request ): bool {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, Feature::PERM ) === false )
				return false;

			if( Theme::working( $appData ) === false ) {
				self::_fail( $request, 409, 'the project is no theme website', 'theme-lab_no_theme' );
				return false;
			}

			Staged::sweep( $appData );

			return true;
		}

		/**
		 *	The stamp of a writing request, held to the working theme
		 *
		 *	@param		string		$code					The code of the refusal: theme-lab_changed for the screens of the lab, blocks_changed for the editor
		 *
		 *	@return 	string|null								null after the answer
		 */
		private static function _stamp( array &$appData, array &$request, string $code = 'theme-lab_changed' ): ?string {

			$stamp = \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'stamp' );

			if( $stamp !== Theme::stamp( $appData ) ) {
				self::_fail( $request, 409, 'the working theme was changed meanwhile', $code );
				return null;
			}

			return $stamp;
		}

		/**
		 *	The language a request is about: one of the languages the project has texts in
		 *
		 *	@return 	string|null								null after the answer
		 */
		private static function _locale( array &$appData, array &$request ): ?string {

			$locale = \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'locale' );

			if( $locale === '' || in_array( $locale, \Nino\Locales::getTextLocales( $appData ), true ) === false ) {
				self::_fail( $request, 400, 'the request names no language of the website', 'theme-lab_block_language', [], 'locale' );
				return null;
			}

			return $locale;
		}

		/**
		 *	The key of a block the kernel lists out of the working theme: the one the editor works on
		 *
		 *	@return 	string|null								null after the answer
		 */
		private static function _own( array &$appData, array &$request, string $key ): ?string {

			if( strlen( $key ) > \Nino\Components::NAME_LENGTH || preg_match( \Nino\Components::NAME, $key ) !== 1 || ( \Nino\Blocks::all( $appData )[$key]['origin'] ?? '' ) !== 'theme' ) {
				self::_fail( $request, 404, 'the working theme has no such block', 'theme-lab_block_unknown', [], 'key' );
				return null;
			}

			return $key;
		}

		/**
		 *	The key of a block the working theme has a folder of, whether the kernel lists it or not: what is renamed and removed
		 *
		 *	@return 	string|null								null after the answer
		 */
		private static function _folder( array &$appData, array &$request, string $key, string $field = 'key' ): ?string {

			if( strlen( $key ) > \Nino\Components::NAME_LENGTH || preg_match( \Nino\Components::NAME, $key ) !== 1 || Sheet::folder( Theme::current( $appData )['files'], $key ) === [] ) {
				self::_fail( $request, 404, 'the working theme has no such block', 'theme-lab_block_unknown', [], $field );
				return null;
			}

			return $key;
		}

		/**
		 *	The side a block of the working theme is of: the kernel's word for it
		 */
		private static function _side( array &$appData, string $key ): string {

			$side = (string) ( \Nino\Blocks::all( $appData )[$key]['side'] ?? Library::PAGE );

			return in_array( $side, \Nino\Components::SIDES, true ) === true ? $side : Library::PAGE;
		}

		/**
		 *	The name a request gives a block, in each language of the site: the working language is required, a language that is left empty has the name of the working language
		 *
		 *	@param		mixed			$given				language => name, or one name for each language
		 *	@param		string		$work					The language the form was in
		 *
		 *	@return 	array|null								locale => name; null after the answer
		 */
		private static function _names( array &$appData, array &$request, mixed $given, string $field, string $work ): ?array {

			$locales = array_values( array_unique( array_merge( [ \Nino\Blocks::FALLBACK ], \Nino\Locales::getTextLocales( $appData ) ) ) );
			$names = [];

			if( is_string( $given ) === true )
				$given = array_fill_keys( $locales, $given );

			$main = is_array( $given ) === true && is_string( $given[$work] ?? null ) === true ? trim( $given[$work] ) : '';

			foreach( $locales as $locale ) {

				$name = is_array( $given ) === true && is_string( $given[$locale] ?? null ) === true ? trim( $given[$locale] ) : '';
				$name = $name === '' ? $main : $name;

				if( $name === '' || mb_strlen( $name ) > \Nino\Blocks::MAX_NAME || preg_match( self::UNSAFE, $name ) === 1 ) {
					self::_fail( $request, 400, 'the name is none', 'theme-lab_block_name', [ \Nino\Blocks::MAX_NAME ], $field );
					return null;
				}

				$names[$locale] = $name;
			}

			return $names;
		}

		/**
		 *	Whether another block of the library has the name - of any source: two blocks of one name are two tiles that a person cannot tell apart in the dialog "Insert block"
		 *
		 *	@param		array			$names				locale => name
		 *	@param		string		$except				The key of the block that is named - it may keep its name
		 *
		 *	@return 	bool											False after the answer
		 */
		private static function _distinct( array &$appData, array &$request, array $names, string $except, string $field ): bool {

			foreach( \Nino\Blocks::all( $appData ) as $key => $block ) {

				if( (string) $key === $except )
					continue;

				$has = is_array( $block['name'] ?? null ) === true ? $block['name'] : [ \Nino\Blocks::FALLBACK => (string) ( $block['name'] ?? '' ) ];

				foreach( $names as $locale => $name )
					if( is_string( $has[$locale] ?? null ) === true && mb_strtolower( trim( $has[$locale] ), 'UTF-8' ) === mb_strtolower( $name, 'UTF-8' ) ) {
						self::_fail( $request, 409, 'the name is taken', 'theme-lab_block_name_taken', [ self::_shown( $name ) ], $field );
						return false;
					}
			}

			return true;
		}

		/**
		 *	A text of each language as the languages of the block have it: what the map has for the language, else for English, else the first it has
		 *
		 *	@param		array			$map					language => text
		 *	@param		array			$locales
		 *
		 *	@return 	array
		 */
		private static function _filled( array $map, array $locales ): array {

			$out = [];

			foreach( $locales as $locale )
				$out[(string) $locale] = (string) ( $map[$locale] ?? $map[\Nino\Blocks::FALLBACK] ?? reset( $map ) );

			return $out;
		}

		private static function _category( array &$request, string $category, string $side ): ?string {

			if( in_array( $category, Library::categories( $side ), true ) === false ) {
				self::_fail( $request, 400, 'the category is none', 'theme-lab_block_category', [], 'category' );
				return null;
			}

			return $category;
		}

		/**
		 *	A text of the project as the screen is given it: cut, and with no control character
		 */
		private static function _shown( mixed $text, int $most = 120 ): string {
			return is_string( $text ) === true ? mb_substr( (string) preg_replace( '/[\x00-\x1F\x7F]/', '', $text ), 0, $most ) : '';
		}

		/**
		 *	The failure of a step of Custom, as the panel answers it: its code is one the Builder has words for
		 *
		 *	@param		array			$failure			[ status, message, code, params, field ]
		 */
		private static function _failed( array &$request, array $failure ): void {
			self::_fail( $request, $failure[0], $failure[1], (string) $failure[2], (array) $failure[3], (string) $failure[4] );
		}

		/**
		 *	The parts of a block held to the rule of the kernel: what \Nino\Blocks::validate() refuses is the answer, with its reason
		 *
		 *	@return 	bool											False after the answer
		 */
		private static function _checked( array &$appData, array &$request, string $key, array $parts ): bool {

			$reason = \Nino\Blocks::validate( $appData, $key, $parts );

			if( is_string( $reason ) === true ) {
				self::_fail( $request, 400, 'the block is not valid: '. $reason, 'theme-lab_block_invalid', [ self::_shown( $reason, 300 ) ], 'at' );
				return false;
			}

			return true;
		}

		/**
		 *	The refusal of Theme as the panel Theme says it, a stamp that was not the working theme's by the code of the screen that asked
		 *
		 *	@param		array			$problem			What a method of Theme answered under 'problem'
		 *	@param		array			$more					What the screen is to know besides the refusal
		 *	@param		string		$code					The code of a stamp that is not the working theme's
		 */
		private static function _refused( array &$request, array $problem, array $more = [], string $code = 'theme-lab_changed' ): void {

			if( ( $problem['code'] ?? '' ) === 'changed' )
				self::_fail( $request, 409, 'the working theme was changed meanwhile', $code );
			else
				\Nino\Modules\Theme\Admin::refuse( $request, $problem, $more );
		}

		/**
		 *	What a screen of the area needs besides the blocks: what a new block is made with and where it is drawn
		 *
		 *	@param		string		$locale
		 *
		 *	@return 	array											'categories' (of a page), 'limits' (name, description, key, id), 'shell' (whether the site has a page to draw a block on)
		 */
		public static function meta( array &$appData, string $locale ): array {

			return [
				'categories'	=> Library::categories( Library::PAGE ),
				'limits'			=> [ 'name' => \Nino\Blocks::MAX_NAME, 'description' => \Nino\Blocks::MAX_DESCRIPTION, 'key' => \Nino\Components::NAME_LENGTH, 'id' => Sheet::ID ],
				'shell'				=> Sheet::shell( $appData, $locale ) !== null,
			];
		}

		/**
		 *	What a screen of the area reads anew after a change: the stamp, the list, the finder
		 *
		 *	@return 	array
		 */
		private static function _screen( array &$appData ): array {

			unset( $appData['./nino/blocks/state'] );

			return [ 'stamp' => Theme::stamp( $appData ), 'blocks' => Sheet::listed( $appData, \Nino\Admin\Admin::sessionLocale( $appData ) ), 'uses' => Feature::uses( $appData ) ];
		}

		// --- the screen ---------------------------------------------------------------------------------------------------------

		/**
		 *	The blocks of the working theme with what the screen says of them, and what a new block is made with. Nothing is changed
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiList( array &$appData, array &$request ): void {

			if( self::_gate( $appData, $request ) === false )
				return;

			$locale = \Nino\Admin\Admin::sessionLocale( $appData );

			\Nino\Http::ok( $request, self::_screen( $appData ) + [ 'blockMeta' => self::meta( $appData, $locale ), 'mode' => Theme\Admin::mode( $appData ), 'locales' => \Nino\Admin\Admin::textLocales( $appData ), 'native' => \Nino\Locales::getNativeLocale( $appData ) ] );
		}

		/**
		 *	Make a block: the key comes from the name (at most as long as a key may be), the root gets the id of the key, cut to the length of an id and told apart from the ids of the other
		 *	blocks. A key the working theme or the project holds is refused; a key only a feature holds is made where the request says over - the block of the feature is hidden then. Soft: the
		 *	files are written on the stamp the screen read
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiMake( array &$appData, array &$request ): void {

			if( self::_gate( $appData, $request ) === false )
				return;

			$stamp = self::_stamp( $appData, $request );
			$locale = $stamp === null ? null : self::_locale( $appData, $request );

			if( $locale === null )
				return;

			$data = \Nino\Admin\Admin::postData();
			$names = self::_names( $appData, $request, $data['name'] ?? '', 'name', $locale );

			if( $names === null )
				return;

			$side = \Nino\Admin\Admin::postString( $data, 'side' );
			$side = $side === '' ? Library::PAGE : $side;

			if( in_array( $side, \Nino\Components::SIDES, true ) === false ) {
				self::_fail( $request, 400, 'the side is none', 'theme-lab_block_category', [], 'category' );
				return;
			}

			$category = self::_category( $request, \Nino\Admin\Admin::postString( $data, 'category' ) === '' ? ( $side === Library::PAGE ? 'content' : $side ) : \Nino\Admin\Admin::postString( $data, 'category' ), $side );
			$key = Sheet::keyOf( $names[$locale] );

			if( $category === null )
				return;

			if( $key === '' ) {
				self::_fail( $request, 400, 'the name makes no key', 'theme-lab_block_key', [], 'name' );
				return;
			}

			if( self::_distinct( $appData, $request, $names, '', 'name' ) === false )
				return;

			$held = Sheet::held( $appData, $key );

			if( $held['theme'] === true || $held['project'] === true ) {
				self::_fail( $request, 409, 'the key is taken', 'theme-lab_block_taken', [ $key ], 'name' );
				return;
			}

			if( $held['features'] !== [] && ( $data['over'] ?? false ) !== true ) {

				self::_fail( $request, 409, 'a block of a feature has the key', 'theme-lab_block_hides', [ $key, implode( ', ', array_values( $held['features'] ) ) ], 'name' );
				$request['/nino/http/response']['body'] += [ 'hides' => array_map( static fn( string $origin, string $label ): array => [ 'origin' => $origin, 'label' => $label ], array_keys( $held['features'] ), array_values( $held['features'] ) ), 'key' => $key ];

				return;
			}

			$parts = Sheet::begun( $appData, Sheet::rootId( $appData, $key, '', $side ), $names, $category, $side );

			if( self::_checked( $appData, $request, $key, $parts ) === false )
				return;

			$done = Theme::write( $appData, Sheet::files( $appData, $key, $parts ), $stamp );

			if( $done['problem'] !== null ) {
				self::_refused( $request, $done['problem'] );
				return;
			}

			\Nino\Http::ok( $request, [ 'key' => $key, 'hides' => array_values( $held['features'] ) ] + self::_screen( $appData ) );
		}

		// --- the editor ---------------------------------------------------------------------------------------------------------

		/**
		 *	The sheet of a block of the working theme, for the editor of the Builder: the draft and what the panel keeps beside it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiOpen( array &$appData, array &$request ): void {

			if( self::_gate( $appData, $request ) === false )
				return;

			$locale = self::_locale( $appData, $request );

			if( $locale === null )
				return;

			$key = self::_own( $appData, $request, \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'key' ) );
			$shell = $key === null ? null : self::_shell( $appData, $request, $locale );

			if( $key === null || $shell === null )
				return;

			self::_answer( $appData, $request, $key, $shell, $locale, [] );
		}

		/**
		 *	The page a draft is drawn on, or the answer that says there is none
		 *
		 *	@return 	array|null
		 */
		private static function _shell( array &$appData, array &$request, string $locale ): ?array {

			$shell = Sheet::shell( $appData, $locale );

			if( $shell === null )
				self::_fail( $request, 409, 'the site has no page to draw a block on', 'theme-lab_block_shell' );

			return $shell;
		}

		/**
		 *	The answer of an open and of a save: the sheet as the files of the block make it
		 *
		 *	@param		array			$more					What the answer says besides the sheet
		 */
		private static function _answer( array &$appData, array &$request, string $key, array $shell, string $locale, array $more ): void {

			unset( $appData['./nino/blocks/state'] );

			$side = self::_side( $appData, $key );
			$block = Sheet::block( $appData, $key, $side );

			if( $block === null ) {
				self::_fail( $request, 404, 'the working theme has no such block', 'theme-lab_block_unknown', [], 'key' );
				return;
			}

			$draft = Sheet::draft( $appData, $block, $shell, $locale, $key, $side );

			\Nino\Http::ok( $request, $more + [ 'key' => $key, 'side' => $side, 'stamp' => Theme::stamp( $appData ), 'name' => $draft['details']['names'] ] + $draft );
		}

		/**
		 *	The tree of a draft - the sheet - and the block in it: canonical, in the form of a sheet, and held to the rule of a draft of the design against the block as it is saved: nothing
		 *	that a block may not hold and no source that is not the block's
		 *
		 *	@param		string		$key					The block the sheet was opened from
		 *
		 *	@return 	array|null								[ 'nodes', 'at', 'registry', 'template', 'shell', 'side' ]; null after the answer
		 */
		private static function _sheet( array &$appData, array &$request, string $key, string $locale ): ?array {

			$data = \Nino\Admin\Admin::postData();
			$canonical = Tree::canonical( $appData, $data['tree'] ?? null );
			$shell = self::_shell( $appData, $request, $locale );

			if( $shell === null )
				return null;

			$side = self::_side( $appData, $key );
			$at = $canonical === null ? null : Sheet::rootAt( $appData, $canonical[1], $side );

			if( $canonical === null || $at === null ) {
				self::_fail( $request, 400, 'the tree is none of a block', 'theme-lab_block_tree', [], 'tree' );
				return null;
			}

			$registry = \Nino\Components::components( $appData );
			$block = Library::block( $appData, $key, '', $side );

			if( $block === null ) {
				self::_fail( $request, 404, 'the working theme has no such block', 'theme-lab_block_unknown', [], 'key' );
				return null;
			}

			$old = Tree::read( $appData, Sheet::source( $appData, $block['tree'] ) );

			if( Tree::designed( $appData, $old, $canonical[1], $registry, Tree::taken( $old, $registry, [] ), false ) !== null ) {
				self::_fail( $request, 403, 'the block may not be changed like that', 'theme-lab_block_refused', [], 'tree' );
				return null;
			}

			return [ 'nodes' => $canonical[1], 'at' => $at, 'registry' => $registry, 'template' => $shell['template'], 'shell' => $shell, 'side' => $side ];
		}

		/**
		 *	The draft of a block as a preview: the token the editor draws the block with, alone on a page of its own (Feature::alone()). Nothing is written
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiPreview( array &$appData, array &$request ): void {

			if( self::_gate( $appData, $request ) === false )
				return;

			$locale = self::_locale( $appData, $request );
			$data = \Nino\Admin\Admin::postData();
			$key = $locale === null ? null : self::_own( $appData, $request, \Nino\Admin\Admin::postString( $data, 'key' ) );
			$sheet = $key === null ? null : self::_sheet( $appData, $request, $key, $locale );

			if( $sheet === null )
				return;

			// The words a block reads, as plain text in this language: nothing a person typed is markup or a fill of the site
			$template = $sheet['template'];
			$source = \Nino\Markup::write( $sheet['nodes'], \Nino\Components::containers( $appData ) );
			$sources = Tree::sources( $sheet['nodes'], $sheet['registry'], $template );
			$words = is_array( $data['texts'] ?? null ) === true ? $data['texts'] : [];
			$fills = [];
			$pictures = [];
			$wanted = [];
			$chosen = is_array( $data['pictures'] ?? null ) === true ? $data['pictures'] : [];

			foreach( Tree::readKeys( $sheet['nodes'], $sheet['registry'], $template, $source ) as $read ) {

				$text = is_array( $words[$read] ?? null ) === true && is_string( $words[$read][$locale] ?? null ) === true ? $words[$read][$locale] : '';
				$text = trim( (string) preg_replace( "/[\\x00-\\x09\\x0B-\\x1F\\x7F]+/", ' ', str_replace( [ '[[', ']]' ], '', strip_tags( $text ) ) ) );

				if( $text !== '' )
					$fills[$read] = mb_substr( $text, 0, \Nino\Blocks::MAX_TEXT, 'UTF-8' );
			}

			foreach( $sources as $entry ) {

				if( $entry['kind'] !== 'image' || $entry['key'] === '' )
					continue;

				$slot = is_array( $chosen[$entry['key']] ?? null ) === true ? $chosen[$entry['key']] : [];
				$width = (int) ( $slot['width'] ?? 0 );
				$height = (int) ( $slot['height'] ?? 0 );
				$pictures[$entry['key']] = $width >= $height * 1.25 ? '/nino/placeholder/landscape' : '/nino/placeholder/mark';
				$wanted[$entry['key']] = true;
			}

			// A place that the saved block has a picture of its own for shows that picture - made the way the tile makes it - and a place whose own picture the draft takes away, or that has
			// none, the placeholder of the kernel
			$away = is_array( $data['taken'] ?? null ) === true ? array_filter( $data['taken'], 'is_string' ) : [];
			$block = $wanted === [] ? null : Library::block( $appData, $key, '', $sheet['side'] );
			$slots = [];

			if( $block !== null ) {

				foreach( Library::places( $block, (string) $block['id'], $template ) as $place )
					if( in_array( $place['name'], $away, true ) === true )
						unset( $wanted[$place['key']] );

				$made = Library::pictures( $appData, $block, (string) $block['id'], $template, $locale, true, $wanted );

				foreach( $made['slots'] as $uri => $slot )
					if( in_array( $slot['filename'], $made['staged'], true ) === true ) {
						$slots[$uri] = $slot;
						unset( $pictures[$uri] );
					}
			}

			$hint = \Nino\Admin\Admin::postString( $data, 'hint' );
			$draft = [
				'template'	=> $template,
				'source'		=> \Nino\Markup::write( Sheet::hinted( $appData, Tree::shown( $sheet['nodes'], $sources, $pictures ), $hint ), \Nino\Components::containers( $appData ) ),
				'fills'			=> $fills,
				'slots'			=> $slots === [] ? new \stdClass() : $slots,
				'locale'		=> $locale,
				'side'			=> $sheet['side'],
				'hint'			=> mb_substr( $hint, 0, 80 ),
			];
			$token = \Nino\Preview::issue( $appData, Feature::BLOCK, Feature::PERM, $draft, \Nino\Admin\Admin::postString( $data, 'token' ) );

			if( $token === '' ) {
				self::_fail( $request, 500, 'the preview could not be written', 'theme-lab_block_preview' );
				return;
			}

			\Nino\Http::ok( $request, [
				'token'			=> $token,
				'query'			=> \Nino\Preview::QUERY. '='. $token,
				'ttl'				=> \Nino\Preview::TTL,
				'sources'		=> $sources,
				'address'		=> $sheet['shell']['address'],
				'findings'	=> Tree::findings( $appData, $sheet['nodes'] ),
				'notation'	=> \Nino\Modules\Builder\Admin::notationOf( $appData, $sheet['nodes'], $data['look'] ?? null ),
				'variants'	=> [],
			] );
		}

		/**
		 *	The details of a block as a request brings them over what the block has: the names and the descriptions in each language, the category, the rank and the places of the
		 *	pictures. What the request does not bring stays as it is; what it brings is held to the rule of each - nothing is taken over as it comes
		 *
		 *	@param		array			$listed				The block as \Nino\Blocks::all() lists it
		 *
		 *	@return 	array|null								'names', 'descriptions', 'category', 'rank', 'images' (name => [ placeholder, width, height, label ] of those the request names); null after the answer
		 */
		private static function _details( array &$appData, array &$request, array $data, array $listed, string $locale ): ?array {

			$given = is_array( $data['details'] ?? null ) === true ? $data['details'] : [];
			$out = [ 'names' => array_map( 'strval', (array) $listed['name'] ), 'descriptions' => array_map( 'strval', (array) $listed['description'] ), 'category' => (string) $listed['category'], 'rank' => (int) $listed['rank'], 'images' => [] ];
			$locales = array_values( array_unique( array_merge( [ \Nino\Blocks::FALLBACK ], \Nino\Locales::getTextLocales( $appData ) ) ) );

			if( array_key_exists( 'names', $given ) === true ) {

				$out['names'] = self::_names( $appData, $request, $given['names'], 'name', $locale );

				if( $out['names'] === null )
					return null;
			}

			if( array_key_exists( 'descriptions', $given ) === true ) {

				$words = is_array( $given['descriptions'] ) === true ? $given['descriptions'] : [];
				$text = [];

				foreach( $locales as $one ) {

					// A language the request says nothing of keeps the description it has; one it empties has the name where the kernel asks for a text
					$line = is_string( $words[$one] ?? null ) === true ? trim( $words[$one] ) : trim( (string) ( ( (array) $listed['description'] )[$one] ?? '' ) );
					$line = $line === '' ? (string) ( $out['names'][$one] ?? reset( $out['names'] ) ) : $line;

					if( mb_strlen( $line ) > \Nino\Blocks::MAX_DESCRIPTION || preg_match( self::UNSAFE, $line ) === 1 ) {
						self::_fail( $request, 400, 'the description is none', 'theme-lab_block_description', [ \Nino\Blocks::MAX_DESCRIPTION ], 'description' );
						return null;
					}

					$text[$one] = $line;
				}

				$out['descriptions'] = $text;
			}

			if( array_key_exists( 'category', $given ) === true ) {

				// The category of a block is the rule of the kernel: the side of a header or of a footer, one of the others for a page - never one of another side
				$out['category'] = self::_category( $request, is_string( $given['category'] ) === true ? $given['category'] : '', (string) ( $listed['side'] ?? Library::PAGE ) );

				if( $out['category'] === null )
					return null;
			}

			if( array_key_exists( 'rank', $given ) === true ) {

				if( ( is_int( $given['rank'] ) === false && ( is_string( $given['rank'] ) === false || preg_match( '/^\d{1,3}$/D', $given['rank'] ) !== 1 ) ) || (int) $given['rank'] < 0 || (int) $given['rank'] > 999 ) {
					self::_fail( $request, 400, 'the rank is a number from 0 to 999', 'theme-lab_block_rank', [], 'rank' );
					return null;
				}

				$out['rank'] = (int) $given['rank'];
			}

			foreach( is_array( $given['images'] ?? null ) === true ? $given['images'] : [] as $name => $image ) {

				$label = [];
				$words = is_array( $image ) === true && is_array( $image['label'] ?? null ) === true ? $image['label'] : [];
				$main = is_string( $words[$locale] ?? null ) === true ? trim( $words[$locale] ) : '';

				foreach( $locales as $one ) {

					$text = is_string( $words[$one] ?? null ) === true && trim( $words[$one] ) !== '' ? trim( $words[$one] ) : $main;

					if( $text === '' || mb_strlen( $text ) > \Nino\Blocks::MAX_NAME || preg_match( self::UNSAFE, $text ) === 1 ) {
						self::_fail( $request, 400, 'the label of a picture is none', 'theme-lab_block_picture_label', [ (string) $name ], 'images' );
						return null;
					}

					$label[$one] = $text;
				}

				$width = is_array( $image ) === true ? ( $image['width'] ?? null ) : null;
				$height = is_array( $image ) === true ? ( $image['height'] ?? null ) : null;
				$placeholder = is_array( $image ) === true && is_string( $image['placeholder'] ?? null ) === true ? $image['placeholder'] : '';

				if( is_string( $name ) === false || preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $name ) !== 1 || is_int( $width ) === false || is_int( $height ) === false || $width < 16 || $width > \Nino\Blocks::MAX_SIDE || $height < 16 || $height > \Nino\Blocks::MAX_SIDE || isset( \Nino\Images::PLACEHOLDERS[$placeholder] ) === false ) {
					self::_fail( $request, 400, 'a place of a picture is none', 'theme-lab_block_picture_place', [ self::_shown( (string) $name, 60 ) ], 'images' );
					return null;
				}

				$out['images'][$name] = [ 'placeholder' => $placeholder, 'width' => $width, 'height' => $height, 'label' => $label ];
			}

			return $out;
		}

		/**
		 *	The places of the pictures a sheet has, each with a size: one the person has not given a size - a picture that was just put in - is as large as a picture of a page is made, so that
		 *	the block can be saved and the size is changed where the picture is
		 *
		 *	@param		array			$chosen				uri => [ label, width, height ] as the request brings them
		 *
		 *	@return 	array											The same, and an entry for each place that had none
		 */
		private static function _pictured( array $sheet, array $state, array $chosen ): array {

			foreach( Tree::sources( $sheet['nodes'], $sheet['registry'], $sheet['template'] ) as $entry ) {

				if( $entry['kind'] !== 'image' || $entry['key'] === '' || isset( $state['slots'][$entry['key']] ) === true )
					continue;

				$slot = is_array( $chosen[$entry['key']] ?? null ) === true ? $chosen[$entry['key']] : [];

				if( is_int( $slot['width'] ?? null ) === false || is_int( $slot['height'] ?? null ) === false || $slot['width'] < 16 || $slot['height'] < 16 )
					$chosen[$entry['key']] = [ 'label' => is_string( $slot['label'] ?? null ) === true && trim( $slot['label'] ) !== '' ? $slot['label'] : substr( $entry['key'], (int) strrpos( $entry['key'], '/' ) + 1 ), 'width' => Sheet::PICTURE[0], 'height' => Sheet::PICTURE[1] ];
			}

			return $chosen;
		}

		/**
		 *	The parts of the block a sheet is, from the tree and the words the request brings: Custom::parts() against the words and the slots the block has. The names and the
		 *	descriptions are the block's in each language - the ones given, never one language made into another
		 *
		 *	@param		array			$names				locale => name
		 *	@param		array			$descriptions	locale => description
		 *
		 *	@return 	array|null								parts() answer - 'key', 'parts'; null after the answer
		 */
		private static function _parts( array &$appData, array &$request, array $sheet, array $block, string $key, array $names, array $descriptions, string $category, string $locale ): ?array {

			$data = \Nino\Admin\Admin::postData();

			// A place has one call: two calls that read the same place of the block would show one set of words, and a name given to one of them would take the words from the other
			$reads = [];

			foreach( Tree::sources( $sheet['nodes'], $sheet['registry'], $sheet['template'] ) as $entry )
				if( is_string( $entry['key'] ?? null ) === true && str_starts_with( $entry['key'], '/template/'. $sheet['template']. '/' ) === true )
					$reads[$entry['key']] = ( $reads[$entry['key']] ?? 0 ) + 1;

			foreach( $reads as $place => $number )
				if( $number > 1 ) {
					self::_fail( $request, 400, 'two components read one place of the block', 'theme-lab_block_place_twice', [ self::_shown( substr( $place, (int) strrpos( $place, '/' ) + 1 ), 60 ) ], 'tree' );
					return null;
				}

			$state = Sheet::state( $block, $sheet['template'], $locale );
			$input = [
				'at'					=> (string) $sheet['at'],
				'key'					=> $key,
				'name'				=> (string) reset( $names ),
				'description'	=> (string) reset( $descriptions ),
				'category'		=> $category,
				'texts'				=> is_array( $data['texts'] ?? null ) === true ? $data['texts'] : [],
				'pictures'		=> self::_pictured( $sheet, $state, is_array( $data['pictures'] ?? null ) === true ? $data['pictures'] : [] ),
				'lenient'			=> true,
				// A frame that lacks a text in a language takes it from the language the sheet is worked on in: the sheet shows one language at a time
				'fill'				=> $locale,
				'locale'			=> $locale,
			];
			$made = Custom::parts( $appData, $sheet['template'], [ 'source' => '', 'texts' => $state['texts'], 'slots' => $state['slots'] ], $sheet['nodes'], $input, $sheet['side'] );

			if( isset( $made['failure'] ) === true ) {
				self::_failed( $request, $made['failure'] );
				return null;
			}

			$locales = array_keys( $made['parts']['texts'] );
			$meta = json_decode( (string) $made['parts']['json'], true );
			$meta['name'] = self::_filled( $names, $locales );
			$meta['description'] = self::_filled( $descriptions, $locales );
			$made['parts']['json'] = json_encode( $meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ). "\n";

			return $made;
		}

		/**
		 *	Save the sheet of a block into the working theme. The block.json of the file keeps what the sheet does not touch: its source, its label and its variants; the rank and the places
		 *	of the pictures are the details' where the request brings them. A request with no tree changes the details alone: the names, the descriptions, the category and the rank.
		 *	Where a picture was chosen for a place (own: place => the name of a staged file) it becomes the picture of the place, and '' takes it away. Soft, on the stamp the sheet was opened
		 *	with, or whatever the stamp is where the request says force; written by Theme and by nothing else
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiSave( array &$appData, array &$request ): void {

			if( self::_gate( $appData, $request ) === false )
				return;

			$locale = self::_locale( $appData, $request );
			$data = \Nino\Admin\Admin::postData();
			$key = $locale === null ? null : self::_own( $appData, $request, \Nino\Admin\Admin::postString( $data, 'key' ) );

			if( $key === null )
				return;

			$forced = ( $data['force'] ?? false ) === true;
			$base = is_string( $data['base'] ?? null ) === true ? $data['base'] : ( is_string( $data['stamp'] ?? null ) === true ? $data['stamp'] : '' );

			// Another session changed the working theme since the sheet was opened: it is not written over unless force says so
			if( $forced === false && $base !== Theme::stamp( $appData ) ) {
				self::_fail( $request, 409, 'the block was changed since it was opened', self::CHANGED, [], 'key' );
				return;
			}

			$shell = self::_shell( $appData, $request, $locale );
			$listed = \Nino\Blocks::all( $appData )[$key];
			$old = Sheet::partsOf( $appData, $key );

			if( $shell === null )
				return;

			if( $old === null ) {
				self::_fail( $request, 404, 'the working theme has no such block', 'theme-lab_block_unknown', [], 'key' );
				return;
			}

			$details = self::_details( $appData, $request, $data, $listed, $locale );

			if( $details === null || self::_distinct( $appData, $request, $details['names'], $key, 'name' ) === false )
				return;

			$was = json_decode( $old['json'], true );
			$was = is_array( $was ) === true ? $was : [];
			$made = [];

			if( array_key_exists( 'tree', $data ) === false ) {

				// The details alone: block.json as it is, with the names, the descriptions, the category and the rank
				$meta = $was;
				$meta['name'] = $details['names'] + (array) ( $was['name'] ?? [] );
				$meta['description'] = $details['descriptions'] + (array) ( $was['description'] ?? [] );
				$meta['category'] = $details['category'];
				$meta['rank'] = $details['rank'];
				$parts = [ 'json' => json_encode( $meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ). "\n", 'tpl' => $old['tpl'], 'texts' => $old['texts'], 'pictures' => $old['pictures'], 'variants' => $old['variants'] ];
				$chosen = [];
			}
			else {

				$sheet = self::_sheet( $appData, $request, $key, $locale );
				$block = Library::block( $appData, $key, '', self::_side( $appData, $key ) );

				if( $sheet === null || $block === null )
					return;

				$made = self::_parts( $appData, $request, $sheet, $block, $key, $details['names'], $details['descriptions'], $details['category'], $locale );

				if( $made === null )
					return;

				$meta = json_decode( (string) $made['parts']['json'], true );
				$meta['rank'] = $details['rank'];

				foreach( $meta['images'] ?? [] as $name => $image )
					if( isset( $details['images'][$name] ) === true )
						$meta['images'][$name] = $details['images'][$name];

				// What the block names and the sheet does not touch stays as the file has it
				foreach( [ 'label', 'variants', 'source' ] as $kept )
					if( array_key_exists( $kept, $was ) === true )
						$meta[$kept] = $was[$kept];

				// The pictures the block has of its own stay, for the slots that are still there: a save does not take them away
				$parts = [
					'json'				=> json_encode( $meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ). "\n",
					'tpl'					=> $made['parts']['tpl'],
					'texts'				=> $made['parts']['texts'],
					'pictures'		=> array_filter( $old['pictures'], static fn( string $file ): bool => isset( $meta['images'][(string) preg_replace( '/\.[a-z]+$/D', '', $file )] ), ARRAY_FILTER_USE_KEY ),
					'variants'		=> $old['variants'],
				];
				$chosen = is_array( $data['own'] ?? null ) === true ? $data['own'] : [];
			}

			// The picture a person chose for a place, or took away: a staged file becomes the place's own picture - one at a time, whatever it was - and '' takes it away
			foreach( $chosen as $place => $token ) {

				$place = (string) $place;

				if( preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $place ) !== 1 || strlen( $place ) > \Nino\Components::NAME_LENGTH ) {
					self::_fail( $request, 400, 'the name of the place is none', 'theme-lab_block_picture_name', [], 'own' );
					return;
				}

				if( isset( $meta['images'][$place] ) === false || ( $token !== null && $token !== '' && ( is_string( $token ) === false || preg_match( Staged::TOKEN, $token ) !== 1 ) ) ) {
					self::_fail( $request, 400, 'the picture of the place is none', 'theme-lab_block_picture_own', [ self::_shown( $place, 60 ) ], 'own' );
					return;
				}

				// A file that was put aside is the session's that did it and the block's it was for
				if( is_string( $token ) === true && $token !== '' && Staged::holds( $key, $token ) === false ) {
					self::_fail( $request, 403, 'the picture was put aside for another', 'theme-lab_block_picture_own', [ self::_shown( $place, 60 ) ], 'own' );
					return;
				}

				foreach( [ 'svg', 'webp', 'png', 'jpg' ] as $kind )
					unset( $parts['pictures'][$place. '.'. $kind] );

				if( is_string( $token ) === true && $token !== '' ) {

					$bytes = Staged::read( $appData, $token );

					if( $bytes === null ) {
						self::_fail( $request, 400, 'the picture of the place is gone', 'theme-lab_block_picture_own', [ self::_shown( $place, 60 ) ], 'own' );
						return;
					}

					$parts['pictures'][$place. '.'. substr( $token, 33 )] = $bytes;
				}
			}

			if( self::_checked( $appData, $request, $key, $parts ) === false )
				return;

			$done = Theme::write( $appData, Sheet::files( $appData, $key, $parts ), $forced === true ? Theme::stamp( $appData ) : $base );

			if( $done['problem'] !== null ) {
				self::_refused( $request, $done['problem'], [], self::CHANGED );
				return;
			}

			foreach( $chosen as $token )
				if( is_string( $token ) === true && preg_match( Staged::TOKEN, $token ) === 1 )
					Staged::letGo( $appData, $token );

			self::_answer( $appData, $request, $key, $shell, $locale, [ 'saved' => true, 'changed' => $done['written'] !== [] || $done['removed'] !== [], 'filled' => (array) ( $made['filled'] ?? [] ) ] + self::_screen( $appData ) );
		}

		/**
		 *	What a place of a block may be given: the components that may stand there, as the panel of the pages offers them. A tree that is no sheet of a block has no place
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiOffer( array &$appData, array &$request ): void {

			if( self::_gate( $appData, $request ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$canonical = Tree::canonical( $appData, $data['tree'] ?? null );
			$shaped = $canonical !== null && ( Sheet::rootAt( $appData, $canonical[1] ) ?? Sheet::rootAt( $appData, $canonical[1], 'header' ) ?? Sheet::rootAt( $appData, $canonical[1], 'footer' ) ) !== null;
			$offered = $shaped === false ? null : \Nino\Modules\Builder\Admin::offered( $appData, $canonical[1], \Nino\Admin\Admin::postString( $data, 'at' ), \Nino\Modules\Builder::LEVEL_DESIGN );

			if( $offered === null ) {
				self::_fail( $request, 400, 'there is no place for a component there', 'theme-lab_block_place', [], 'at' );
				return;
			}

			\Nino\Http::ok( $request, $offered );
		}

		/**
		 *	The notation of a place of the tree: what the editor shows beside it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiNotation( array &$appData, array &$request ): void {

			if( self::_gate( $appData, $request ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$canonical = Tree::canonical( $appData, $data['tree'] ?? null );

			if( $canonical === null ) {
				self::_fail( $request, 400, 'the tree is none of a block', 'theme-lab_block_tree', [], 'tree' );
				return;
			}

			\Nino\Http::ok( $request, [ 'notation' => \Nino\Modules\Builder\Admin::notationOf( $appData, $canonical[1], $data['look'] ?? null ) ] );
		}

		/**
		 *	The keys the dialog of a source offers: the fields of a type of the loops, the one type a block has, and - for a block of a header or a footer, which reads the texts of the site - the
		 *	keys of the text store that the kernel takes in such a block
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiKeys( array &$appData, array &$request ): void {

			if( self::_gate( $appData, $request ) === false )
				return;

			$locale = self::_locale( $appData, $request );

			if( $locale === null )
				return;

			$data = \Nino\Admin\Admin::postData();
			$kind = \Nino\Admin\Admin::postString( $data, 'kind' );
			$key = \Nino\Admin\Admin::postString( $data, 'key' );

			if( $kind === 'fields' )
				\Nino\Http::ok( $request, \Nino\Modules\Builder\Admin::fieldsOf( $appData, \Nino\Admin\Admin::postString( $data, 'type' ), $locale ) );
			else if( $kind === 'types' )
				\Nino\Http::ok( $request, [ 'types' => [ [ 'type' => '/_placeholder', 'title' => (string) \Nino\Elements::PLACEHOLDERS['/_placeholder']['title'] ] ] ] );
			else if( $kind === 'text' && ( \Nino\Blocks::all( $appData )[$key]['origin'] ?? '' ) === 'theme' && self::_side( $appData, $key ) !== Library::PAGE )
				\Nino\Http::ok( $request, \Nino\Modules\Builder\Admin::textKeys( $appData, $locale, mb_strtolower( trim( mb_substr( \Nino\Admin\Admin::postString( $data, 'query' ), 0, 80 ) ) ), '/', null, static function( string $found ) use ( &$appData ): bool { return Library::frameReads( $appData, $found ); } ) );
			else
				\Nino\Http::ok( $request, [ 'entries' => [], 'more' => false ] );
		}

		// --- rename and remove ----------------------------------------------------------------------------------------------------

		/**
		 *	Give a block another key: the files of blocks/<key>/ are put under the new key and taken from the old, in one change. A block that a page names is not renamed (theme-lab_block_used):
		 *	the marks of the pages hold the key; so is a block that nobody can say is not named. The new key is the one of the form of a key and is held by no block of the working theme or the
		 *	project; a key that only a feature holds is taken over it where the request says so (over), as making a block says. Soft, on the stamp the screen read
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiRename( array &$appData, array &$request ): void {

			if( self::_gate( $appData, $request ) === false )
				return;

			$stamp = self::_stamp( $appData, $request );
			$data = \Nino\Admin\Admin::postData();
			$key = $stamp === null ? null : self::_folder( $appData, $request, \Nino\Admin\Admin::postString( $data, 'key' ) );

			if( $key === null )
				return;

			$to = \Nino\Admin\Admin::postString( $data, 'to' );

			if( $to === '' || strlen( $to ) > \Nino\Components::NAME_LENGTH || preg_match( \Nino\Components::NAME, $to ) !== 1 ) {
				self::_fail( $request, 400, 'the key is none', 'theme-lab_block_key', [], 'to' );
				return;
			}

			if( $to === $key ) {
				self::_fail( $request, 409, 'the key is the block\'s own', 'theme-lab_block_taken', [ $to ], 'to' );
				return;
			}

			$held = Sheet::held( $appData, $to );

			if( $held['theme'] === true || $held['project'] === true ) {
				self::_fail( $request, 409, 'the key is taken', 'theme-lab_block_taken', [ $to ], 'to' );
				return;
			}

			if( $held['features'] !== [] && ( $data['over'] ?? false ) !== true ) {

				self::_fail( $request, 409, 'a block of a feature has the key', 'theme-lab_block_hides', [ $to, implode( ', ', array_values( $held['features'] ) ) ], 'to' );
				$request['/nino/http/response']['body'] += [ 'hides' => array_map( static fn( string $origin, string $label ): array => [ 'origin' => $origin, 'label' => $label ], array_keys( $held['features'] ), array_values( $held['features'] ) ), 'key' => $to ];

				return;
			}

			$used = Feature::blockUsed( $appData, $key );

			if( $used === null || Feature::tally( $used ) > 0 ) {

				self::_fail( $request, 409, 'the block is named by templates', 'theme-lab_block_used', [ $key, $used === null ? 0 : Feature::tally( $used ) ] );
				$request['/nino/http/response']['body'] += [ 'used' => $used ];

				return;
			}

			$files = Sheet::removal( $appData, $key );

			foreach( Sheet::folder( Theme::current( $appData )['files'], $key ) as $path => $bytes )
				$files[Sheet::DIR. $to. '/'. $path] = $bytes;

			$done = Theme::write( $appData, $files, $stamp );

			if( $done['problem'] !== null ) {
				self::_refused( $request, $done['problem'] );
				return;
			}

			\Nino\Http::ok( $request, [ 'key' => $to, 'from' => $key ] + self::_screen( $appData ) );
		}

		/**
		 *	Take a block away from the working theme: the whole of blocks/<key>/. Soft where no template names the block; a hard change - the state first (Theme::change(), the occasion remove-block) -
		 *	where a page or a frame does, or where nobody can say, which the request has to say it knows (hard, else theme-lab_block_used with what names the block). The pages that name it
		 *	stay as they are and say that the block is not in the project. The website goes into the maintenance mode for a hard change where the request asks and the account may
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiRemove( array &$appData, array &$request ): void {

			if( self::_gate( $appData, $request ) === false )
				return;

			$stamp = self::_stamp( $appData, $request );
			$data = \Nino\Admin\Admin::postData();
			$key = $stamp === null ? null : self::_folder( $appData, $request, \Nino\Admin\Admin::postString( $data, 'key' ) );

			if( $key === null )
				return;

			// What names the block is read here, outside the lock of Theme that the write below takes: a page that is saved between this reading and the write is not seen by a soft removal,
			// and draws "not in this project" from then on, as every page does that names a block the project lacks
			$used = Feature::blockUsed( $appData, $key );
			$hard = $used === null || Feature::tally( $used ) > 0;
			$maintenance = ( $data['maintenance'] ?? false ) === true;

			if( $hard === true && ( $data['hard'] ?? false ) !== true ) {

				self::_fail( $request, 409, 'the block is named by templates', 'theme-lab_block_used', [ $key, $used === null ? 0 : Feature::tally( $used ) ] );
				$request['/nino/http/response']['body'] += [ 'used' => $used ];

				return;
			}

			// The tick reaches what another right guards: the maintenance mode
			if( $hard === true && $maintenance === true && Theme::maintenanceMay( $appData ) === false ) {
				self::_fail( $request, 403, 'not allowed', 'not_allowed' );
				return;
			}

			$files = Sheet::removal( $appData, $key );
			$done = $hard === true ? Theme::change( $appData, $files, $stamp, 'remove-block', $key, $maintenance ) : Theme::write( $appData, $files, $stamp ) + [ 'state' => '', 'maintenance' => null ];

			if( $done['problem'] !== null ) {

				$actor = \Nino\Auth::getCurrentUser( $appData );

				if( $done['state'] !== '' && $actor !== false )
					\Nino\Admin\Admin::record( $appData, $actor['mail'], 'Remove block "'. $key. '" failed: '. Theme::why( $done['problem'] ) );

				self::_refused( $request, $done['problem'], [ 'state' => $done['state'], 'mode' => Theme\Admin::mode( $appData ) ] );
				return;
			}

			\Nino\Http::ok( $request, [ 'hard' => $hard, 'state' => $done['state'], 'maintenance' => $done['maintenance'], 'removed' => self::_shown( $key, 40 ), 'mode' => Theme\Admin::mode( $appData ) ] + self::_screen( $appData ) );
		}
	}
}

<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\Menu				see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Menu							A menu of the site whose entries may open a dropdown panel
	 *										of content of their own, drawn by the component menu.
	 *
	 *										A menu has one level. An entry is a link to a page of the
	 *										site or to an address, and may carry a panel of one to
	 *										four columns; a column holds titles, subtitles, pictures,
	 *										links to pages and to addresses, and HTML+ - and nothing
	 *										else. The words are text keys of the grammar
	 *										/feature/menu/<menu>/<name> that the Text panel translates,
	 *										the pictures are image slots of the same name; the menus
	 *										themselves are /data/menus.php, written by the panel of
	 *										the feature.
	 *
	 *										The component stands where the header of the feature Basis
	 *										has its menu (in header-wrap) or in a column of a row of
	 *										the header (the place header), and in a column of the
	 *										footer (footer-col) or of a row of the footer (the place
	 *										footer). It writes a nav with a details for the small
	 *										screen and, for every entry that has a panel, the link, a
	 *										button with aria-expanded and the panel after it; menu.js
	 *										makes the button work, and where there is no script the
	 *										stylesheet leaves every panel open under its entry.
	 *
	 *										What a menu holds is validated by entries() whether it is
	 *										written or read: a save names the entry that is wrong, a
	 *										page draws what is right and leaves out the rest. A word
	 *										of a menu is text - a title, a name, an alternative text
	 *										is escaped and never read as a call or a fill - and the
	 *										HTML+ of a column passes \Nino\Html::sanitizeHtml() when it
	 *										is written and again when it is drawn.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Menu {

		public const string STORAGE = '/data/menus.php';
		public const string TEMPLATES = '/features/Menu/templates';

		// A menu key and an entry id are the words of a text key and of an image slot, which start with a letter
		public const string SLUG = '/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D';
		public const int MAX_SLUG = 32;
		public const string RESERVED_MENU = 'panel';
		public const int MAX_MENUS = 12;
		public const int MAX_ENTRIES = 24;
		public const int MAX_ITEMS = 24;
		public const int MAX_COLUMNS = 4;
		public const int MAX_HTML = 20000;
		public const int MAX_HREF = 500;

		// The kinds of the items of a column, and no others
		public const array ITEMS = [ 'title', 'subtitle', 'image', 'page', 'link', 'html' ];

		// Where the ids of the second menu of a key on a page are counted, as the request goes
		private const string COUNT = './menu/count';

		/**
		 *	The /_admin screen this feature brings along
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array										Panel class names
		 */
		public static function adminPanels( array &$appData ): array {
			return [ \Nino\Modules\Menu\Admin::class ];
		}

		/**
		 *	The menus there are, for the attribute key of the component: the first menu, which is what an empty
		 *	key draws, and then each menu by its key
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$attribute		The attribute that asks
		 *
		 *	@return 	array										key => name, a locale => string map for the first
		 */
		public static function options( array &$appData, string $attribute ): array {

			$options = [ '' => [ 'de_DE' => 'Erstes Menü', 'en_US' => 'First menu' ] ];

			foreach( array_keys( self::menus( $appData ) ) as $key )
				$options[$key] = $key;

			return $options;
		}

		/**
		 *	The menus of the data by key, each as [ 'entries' => ... ] read with entries(): what is not
		 *	valid is not in it. A key that is no slug is no menu, a file that is no map holds none, and
		 *	at most MAX_MENUS are read
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array										key => [ 'entries' => [ ... ] ]
		 */
		public static function menus( array &$appData ): array {

			$stored = \Nino\Filesystem::getFileContent( $appData, self::STORAGE, [] );
			$menus = [];

			foreach( is_array( $stored ) === true ? $stored : [] as $key => $menu ) {

				if( is_string( $key ) === false || self::isMenuKey( $key ) === false || is_array( $menu ) === false )
					continue;

				if( count( $menus ) >= self::MAX_MENUS )
					break;

				$problems = [];
				$menus[$key] = [ 'entries' => self::entries( $key, $menu['entries'] ?? [], $problems, true ) ];
			}

			return $menus;
		}

		/**
		 *	Whether a text is a slug a menu key and an entry id may be
		 *
		 *	@param		string		$text
		 *
		 *	@return 	bool
		 */
		public static function isSlug( string $text ): bool {
			return strlen( $text ) <= self::MAX_SLUG && preg_match( self::SLUG, $text ) === 1;
		}

		/**
		 *	Whether a text is a key a menu may have: a slug, and not panel - the keys of a menu are /feature/menu/<menu>/<name>, and
		 *	/feature/menu/panel/open is the feature's own word of the button that opens a panel
		 *
		 *	@param		string		$text
		 *
		 *	@return 	bool
		 */
		public static function isMenuKey( string $text ): bool {
			return self::isSlug( $text ) === true && $text !== self::RESERVED_MENU;
		}

		/**
		 *	Whether a text is the Element-URI of a page: a path of letters, digits, hyphens, underscores and
		 *	dots, with none of the segments being . or .. - the form of the details a page is given under
		 *	/_nino/webpage<uri>/name
		 *
		 *	@param		string		$uri
		 *
		 *	@return 	bool
		 */
		public static function isUri( string $uri ): bool {
			return strlen( $uri ) > 1 && strlen( $uri ) <= 200 && preg_match( '#^/[A-Za-z0-9_.-]+(?:/[A-Za-z0-9_.-]+)*$#D', $uri ) === 1 && preg_match( '#(?:^|/)\.{1,2}(?:/|$)#', $uri ) !== 1;
		}

		/**
		 *	An address as it may be written into a link: a fragment as it stands, a path of this site with the
		 *	directory of the project in front of it, an address with the scheme https, http, mailto or tel.
		 *	Anything else - another scheme, a protocol-relative address, a space or a control character in it -
		 *	is none
		 *
		 *	@param		string		$href
		 *	@param		string		$dir					The directory the project is served from, without the closing slash
		 *
		 *	@return 	string										'' for an address that is not allowed
		 */
		public static function address( string $href, string $dir ): string {

			$href = trim( $href );

			if( $href === '' || strlen( $href ) > self::MAX_HREF || preg_match( '/[\x00-\x20\x7f"<>]/', $href ) === 1 )
				return '';

			if( $href[0] === '#' )
				return $href;

			// A path that climbs - with a dot segment, written or percent-encoded - leaves the site's own pages for what the server makes of it
			$path = (string) preg_split( '/[?#]/', $href )[0];

			if( $href[0] === '/' && ( preg_match( '#(?:^|/)\.{1,2}(?:/|$)#', $path ) === 1 || stripos( $path, '%2e' ) !== false || str_contains( $path, '\\' ) === true ) )
				return '';

			if( $href[0] === '/' )
				return isset( $href[1] ) === true && ( $href[1] === '/' || $href[1] === '\\' ) ? '' : $dir. $href;

			return preg_match( '#^(?:https?://[^/?\#]\S*|mailto:\S+|tel:[+0-9().;-]+)$#iD', $href ) === 1 ? $href : '';
		}

		/**
		 *	The name of a text key or an image slot of an entry: /feature/menu/<menu>/<id> for the label of the
		 *	entry itself, /feature/menu/<menu>/<id>-<n> for the n-th thing in its panel
		 *
		 *	@param		string		$menu
		 *	@param		string		$id
		 *	@param		int				$number				0 for the entry's own
		 *
		 *	@return 	string
		 */
		public static function name( string $menu, string $id, int $number = 0 ): string {
			return '/feature/menu/'. $menu. '/'. $id. ( $number > 0 ? '-'. $number : '' );
		}

		/**
		 *	The entries of a menu, read: the ones that are valid come back in the shape the data has, and the
		 *	problems are told, each naming the entry - its id where it has one, else its place - and what is
		 *	wrong. A list of any other shape, an entry or an item that is no array and a key that is none of
		 *	the entry's own are problems too. Whoever writes (the panel) refuses a menu that has any;
		 *	whoever draws leaves out what is wrong
		 *
		 *	@param		string		$menu					The menu's key
		 *	@param		mixed			$raw					What the data (or a request) holds for 'entries'
		 *	@param		array			&$problems		(reference) Appended: [ 'entry' => the id or '#<place>', 'why' => a sentence in English ]
		 *	@param		bool			$draw					Whether the entries are read to be drawn: an address that is not allowed is kept then, and drawn as #; written, it is a problem, and the HTML+ is sanitized
		 *
		 *	@return 	array										The valid entries, in order
		 */
		public static function entries( string $menu, mixed $raw, array &$problems, bool $draw = false ): array {

			if( is_array( $raw ) === false || array_is_list( $raw ) === false ) {
				$problems[] = [ 'entry' => '#0', 'why' => 'the entries are a list' ];
				return [];
			}

			if( count( $raw ) > self::MAX_ENTRIES )
				$problems[] = [ 'entry' => '#0', 'why' => 'a menu has '. self::MAX_ENTRIES. ' entries at the most' ];

			$entries = [];
			$ids = [];

			foreach( array_slice( $raw, 0, self::MAX_ENTRIES ) as $place => $entry ) {

				$id = is_array( $entry ) === true && is_string( $entry['id'] ?? null ) === true && self::isSlug( $entry['id'] ) === true ? $entry['id'] : '#'. ( $place + 1 );
				$why = '';
				$read = self::_entry( $menu, $entry, $ids, $why, $draw );

				if( $read === null ) {
					$problems[] = [ 'entry' => $id, 'why' => $why ];
					continue;
				}

				$ids[$read['id']] = true;
				$entries[] = $read;
			}

			return $entries;
		}

		/**
		 *	One entry read
		 *
		 *	@param		string		$menu
		 *	@param		mixed			$entry
		 *	@param		array			$ids					The ids that are taken: id => true
		 *	@param		string		&$why					(reference) Why it is none
		 *	@param		bool			$draw
		 *
		 *	@return 	array|null
		 */
		private static function _entry( string $menu, mixed $entry, array $ids, string &$why, bool $draw ): ?array {

			if( is_array( $entry ) === false )
				return self::_no( $why, 'an entry is a map' );

			$id = $entry['id'] ?? null;

			if( is_string( $id ) === false || self::isSlug( $id ) === false || preg_match( '/-[0-9]+$/D', $id ) === 1 || $id === 'list' )
				return self::_no( $why, 'the id is a slug of lower case words that does not end in a number and is not "list"' );

			if( isset( $ids[$id] ) === true )
				return self::_no( $why, 'the id is the id of another entry' );

			$own = self::name( $menu, $id );
			$read = [ 'id' => $id, 'kind' => $entry['kind'] ?? null ];

			if( $read['kind'] === 'page' ) {

				if( is_string( $entry['uri'] ?? null ) === false || self::isUri( $entry['uri'] ) === false )
					return self::_no( $why, 'the uri is the path of a page' );

				$read['uri'] = $entry['uri'];

				if( ( $entry['label'] ?? null ) !== '' && ( $entry['label'] ?? null ) !== $own )
					return self::_no( $why, 'the label of a page is empty or the key '. $own );
			}
			else if( $read['kind'] === 'link' ) {

				$link = self::_link( $entry, $draw, $why );

				if( $link === null )
					return null;

				$read += $link;

				if( ( $entry['label'] ?? null ) !== $own )
					return self::_no( $why, 'the label of a link is the key '. $own );
			}
			else
				return self::_no( $why, 'the kind is page or link' );

			$read['label'] = $entry['label'];
			$read['panel'] = null;

			if( ( $entry['panel'] ?? null ) === null )
				return $read;

			$panel = self::_panel( $menu, $id, $entry['panel'], $why, $draw );

			if( $panel === null )
				return null;

			$read['panel'] = $panel;

			return $read;
		}

		/**
		 *	The address and the target of a link, which is an entry or an item
		 *
		 *	@param		array			$link
		 *	@param		bool			$draw
		 *	@param		string		&$why
		 *
		 *	@return 	array|null								[ 'href', 'target' ]; null where the address is not allowed
		 */
		private static function _link( array $link, bool $draw, string &$why ): ?array {

			if( is_string( $link['href'] ?? null ) === false )
				return self::_no( $why, 'the address is text' );

			if( in_array( $link['target'] ?? '', [ '', '_blank' ], true ) === false )
				return self::_no( $why, 'the target is empty (the same window) or _blank (a new one)' );

			// What a page draws writes # for an address that is not allowed; what is written is refused
			if( $draw === true ? ( strlen( $link['href'] ) > self::MAX_HREF || str_contains( $link['href'], "\0" ) === true ) : self::address( $link['href'], '' ) === '' )
				return self::_no( $why, 'the address is a path, a fragment or an address with https, http, mailto or tel' );

			return [ 'href' => trim( $link['href'] ), 'target' => $link['target'] ?? '' ];
		}

		/**
		 *	The panel of an entry: its columns and the items in them
		 *
		 *	@param		string		$menu
		 *	@param		string		$id
		 *	@param		mixed			$panel
		 *	@param		string		&$why
		 *	@param		bool			$draw
		 *
		 *	@return 	array|null
		 */
		private static function _panel( string $menu, string $id, mixed $panel, string &$why, bool $draw ): ?array {

			if( is_array( $panel ) === false || is_int( $panel['columns'] ?? null ) === false || $panel['columns'] < 1 || $panel['columns'] > self::MAX_COLUMNS )
				return self::_no( $why, 'a panel has 1 to '. self::MAX_COLUMNS. ' columns' );

			if( is_array( $panel['cols'] ?? null ) === false || array_is_list( $panel['cols'] ) === false || count( $panel['cols'] ) !== $panel['columns'] )
				return self::_no( $why, 'a panel has as many lists of items as it has columns' );

			$names = [];
			$cols = [];

			foreach( $panel['cols'] as $items ) {

				if( is_array( $items ) === false || array_is_list( $items ) === false || count( $items ) > self::MAX_ITEMS )
					return self::_no( $why, 'a column is a list of at most '. self::MAX_ITEMS. ' items' );

				$col = [];

				foreach( $items as $item ) {

					$read = self::_item( $menu, $id, $item, $names, $why, $draw );

					if( $read === null )
						return null;

					$col[] = $read;
				}

				$cols[] = $col;
			}

			return [ 'columns' => $panel['columns'], 'cols' => $cols ];
		}

		/**
		 *	One item of a column
		 *
		 *	@param		string		$menu
		 *	@param		string		$id
		 *	@param		mixed			$item
		 *	@param		array			&$names				(reference) The keys and slots of the entry's items: name => true
		 *	@param		string		&$why
		 *	@param		bool			$draw
		 *
		 *	@return 	array|null
		 */
		private static function _item( string $menu, string $id, mixed $item, array &$names, string &$why, bool $draw ): ?array {

			if( is_array( $item ) === false || in_array( $item['kind'] ?? null, self::ITEMS, true ) === false )
				return self::_no( $why, 'an item is a title, a subtitle, an image, a page, a link or html' );

			$kind = $item['kind'];

			if( $kind === 'html' ) {

				if( is_string( $item['html'] ?? null ) === false || strlen( $item['html'] ) > self::MAX_HTML || str_contains( $item['html'], "\0" ) === true )
					return self::_no( $why, 'the html is text of at most '. self::MAX_HTML. ' bytes without a null byte' );

				// Written, it is what the sanitizer of the kernel keeps of it; drawn, the drawing asks it again (the file may be written by hand)
				return [ 'kind' => 'html', 'html' => $draw === true ? $item['html'] : \Nino\Html::sanitizeHtml( $item['html'], 'blocks' ) ];
			}

			// What the item is called: the key of a text, the slot of a picture, the label of a link
			$field = match( $kind ) { 'image' => 'slot', 'page', 'link' => 'label', default => 'key' };
			$name = $item[$field] ?? null;

			if( $kind === 'page' && $name === '' )
				$name = null;
			else if( is_string( $name ) === false || preg_match( '#^'. preg_quote( self::name( $menu, $id ), '#' ). '-([1-9][0-9]{0,2})$#D', $name ) !== 1 )
				return self::_no( $why, 'the '. $field. ' of '. ( $kind === 'image' ? 'a picture' : 'an item' ). ' is '. self::name( $menu, $id ). ', a hyphen and a number from 1' );
			else if( isset( $names[$name] ) === true )
				return self::_no( $why, 'the name '. $name. ' belongs to two items' );

			if( $name !== null )
				$names[$name] = true;

			return match( $kind ) {
				'page'	=> is_string( $item['uri'] ?? null ) === true && self::isUri( $item['uri'] ) === true
					? [ 'kind' => 'page', 'uri' => $item['uri'], 'label' => $name ?? '' ]
					: self::_no( $why, 'the uri is the path of a page' ),
				'link'	=> ( $link = self::_link( $item, $draw, $why ) ) === null || $name === null
					? ( $link === null ? null : self::_no( $why, 'a link has a label' ) )
					: [ 'kind' => 'link' ] + $link + [ 'label' => $name ],
				'image'	=> [ 'kind' => 'image', 'slot' => $name ],
				default	=> [ 'kind' => $kind, 'key' => $name ],
			};
		}

		/**
		 *	Say why and answer none
		 *
		 *	@param		string		&$why
		 *	@param		string		$because
		 *
		 *	@return 	null
		 */
		private static function _no( string &$why, string $because ): null {
			$why = $because;
			return null;
		}

		/**
		 *	A text of the site as it is written into html: escaped, a control character left out, and every bracket an
		 *	entity - a word of the menu is text, and what it spells is never read as a call or a fill
		 *
		 *	@param		string		$value
		 *
		 *	@return 	string
		 */
		private static function _text( string $value ): string {
			return str_replace( [ '[', ']' ], [ '&#91;', '&#93;' ], \Nino\Components::escape( \Nino\Components::clean( $value ) ) );
		}

		/**
		 *	A word the Text panel kept as plain text, read back: the five entities its sanitizer writes - the quotes, the brackets and the < that opens no tag - are the
		 *	characters they stand for, and nothing else is decoded, so that an entity somebody typed stays what they typed
		 *
		 *	@param		string		$value
		 *
		 *	@return 	string
		 */
		public static function plain( string $value ): string {
			// The sanitizer writes &lt; only for a < that no letter, / , ! or ? follows, so an &lt; before one of those is an entity somebody typed
			return (string) preg_replace( '/&lt;(?![A-Za-z\/!?])/', '<', strtr( $value, [ '&quot;' => '"', '&#039;' => "'", '&#91;' => '[', '&#93;' => ']' ] ) );
		}

		/**
		 *	The text of a key of the site as the menu writes it: the value as it stands in the text files for the
		 *	language of the page - no fill inside it is looked up - and the language it is of where that is another
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key
		 *
		 *	@return 	array										[ the text written for html, ' lang="..."' or '' ]; '' for a key nobody wrote a text for
		 */
		private static function _word( array &$appData, string $key ): array {

			// A word the Text panel wrote is plain text kept with its quotes and brackets as entities: it is read back to text, and escaped once
			$value = trim( self::plain( \Nino\Html::renderTextfill( $appData, $key ) ) );

			if( $value === '' )
				return [ '', '' ];

			$origin = \Nino\Html::fillOrigin( $appData, $key );

			return [ self::_text( $value ), $origin === null ? '' : ' lang="'. \Nino\Components::escape( \Nino\Locales::languageTag( $origin ) ). '"' ];
		}

		/**
		 *	The side of a page a component stands on - header, footer or page - as the register says it: the side its schema gives it as the root of a block, or that of the root it
		 *	is put in. Nothing is read of a name
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$name					The component
		 *
		 *	@return 	string										header, footer, page or '' for a component that is none of the sides
		 */
		private static function _side( array &$appData, string $name ): string {

			$wraps = \Nino\Blocks::wraps( $appData );

			foreach( array_merge( [ $name ], (array) ( \Nino\Components::components( $appData )[$name]['in'] ?? [] ) ) as $one )
				if( isset( $wraps[$one] ) === true )
					return $wraps[$one];

			return '';
		}

		/**
		 *	The renderer of the component menu: [menu key="main"], the list of a menu in a nav, each entry that has a
		 *	panel with the button that opens it. The first menu where no key is named; nothing for a key that is none, a
		 *	menu that is not there or one with nothing to draw
		 *
		 *	The register has made the attributes ready, so they arrive escaped; the key is read back to look it up and
		 *	only a key of the pattern is looked up
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			What the children drew
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		public static function componentMenu( array &$appData, array $args, string $content, array $context ): string {

			$menus = self::menus( $appData );
			$key = html_entity_decode( $args['key'], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$key = $key === '' ? (string) array_key_first( $menus ) : $key;

			if( self::isMenuKey( $key ) === false || isset( $menus[$key] ) === false )
				return '';

			// The second menu of this key on a page (the header's and the footer's) gets ids of its own, joined with a double hyphen, which no slug has
			$count = $appData[self::COUNT][$key] = (int) ( $appData[self::COUNT][$key] ?? 0 ) + 1;
			$base = 'menu-'. $key. ( $count > 1 ? '--'. $count : '' );
			$current = (string) ( \Nino\Http::getRequest( $appData )['/nino/http/response']['uri'] ?? '' );
			$dir = rtrim( \Nino\Filesystem::getDir( $appData ), '/' );
			$items = '';

			foreach( $menus[$key]['entries'] as $entry )
				$items .= self::_drawEntry( $appData, $entry, $base, $current, $dir );

			if( $items === '' )
				return '';

			// The foot is where the outermost component is the footer, or - the markup that has the parts directly in the wrap - the column of it; the register says so, no call does.
			// A menu in the header that stands below a column, not in the line of the wrap itself, is in a row: the part lays its open list under the row. The details of a menu in the header says data-header-menu: the header of the kernel makes itself an overlay over the window, and the script of the kernel holds the page, while that list is open and folded
			$place = (string) ( $context['place'] ?? '' );
			$root = (string) ( $context['root'] ?? '' );
			$footer = self::_side( $appData, $root ) === 'footer' || self::_side( $appData, $place ) === 'footer';
			$inRow = $footer === false && self::_side( $appData, $root ) === 'header' && $place !== $root;
			$args['class'] .= $footer === true ? ' menu--footer' : ( $inRow === true ? ' menu--in-row' : '' );
			// The words of the menus are Basis's, below the root the kernel names for the words of a feature
			$name = $args['label'] !== '' ? $args['label'] : self::_text( \Nino\Html::renderTextfill( $appData, self::_basisWord( $appData, $footer === true ? 'footer' : 'primary' ) ) );

			return \Nino\Components::fill( $appData, 'menu', $args, $content, [
				'[[uid]]'			=> $base,
				'[[named]]'		=> $name === '' ? '' : ' aria-label="'. $name. '"',
				'[[toggle]]'	=> self::_text( \Nino\Html::renderTextfill( $appData, self::_basisWord( $appData, 'menu' ) ) ),
				'[[open]]'		=> $footer === true ? ' open' : '',
				'[[folds]]'		=> $footer === true ? '' : ' data-header-menu',
				'[[entries]]'	=> $items,
			] );
		}

		/**
		 *	The key of a word of Basis for what a menu is called: below the root the kernel names for the words of Basis, /feature/basis/ and, where the feature has no text of its own for it,
		 *	below /module/basis/, which is where a project that was set up while Basis was a module of the kernel keeps it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$word					primary, menu or footer
		 *
		 *	@return 	string
		 */
		private static function _basisWord( array &$appData, string $word ): string {

			$root = \Nino\Features::textRoot( $appData, 'basis' );

			if( $root !== '/module/basis/' && ( \Nino\Html::resolveTextfill( $appData, $root. 'navigation/'. $word ) ?? '' ) === '' )
				return '/module/basis/navigation/'. $word;

			return $root. 'navigation/'. $word;
		}

		/**
		 *	One entry of the list
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$entry				As entries() reads it
		 *	@param		string		$base					menu-<key>, the start of the ids of the panels
		 *	@param		string		$current			The Element-URI of the page that is shown
		 *	@param		string		$dir					The directory the project is served from, without the closing slash
		 *
		 *	@return 	string										'' for an entry with nothing to show: a page that has no route or no name
		 */
		private static function _drawEntry( array &$appData, array $entry, string $base, string $current, string $dir ): string {

			// The link of an entry with a panel has an id, which the button of the panel is described by: every button would else have the same name
			$id = $base. '--'. $entry['id'];
			$link = self::_drawLink( $appData, $entry, $current, $dir, 'menu-link' );

			if( $link === '' )
				return '';

			$panel = '';
			$named = self::_label( $appData, $entry )[0];
			$here = $entry['kind'] === 'page' && $entry['uri'] === $current;

			if( $entry['panel'] !== null ) {

				$cols = '';

				foreach( $entry['panel']['cols'] as $items ) {

					$col = '';

					foreach( $items as $item ) {

						$col .= self::_drawItem( $appData, $item, $current, $dir );

						if( $item['kind'] === 'page' && $item['uri'] === $current )
							$here = true;
					}

					if( $col !== '' )
						$cols .= str_replace( '[[items]]', $col, \Nino\Feature::template( $appData, self::TEMPLATES, 'menu-col' ) );
				}

				// A panel whose items all have nothing to show is not drawn, and its button with it
				if( $cols !== '' )
					$panel = str_replace(
						[ '[[open]]', '[[id]]', '[[columns]]', '[[cols]]' ],
						[ trim( self::_text( \Nino\Html::renderTextfill( $appData, '/feature/menu/panel/open' ) ). ': '. $named ), $id, (string) $entry['panel']['columns'], $cols ],
						\Nino\Feature::template( $appData, self::TEMPLATES, 'menu-panel' )
					);
			}

			return str_replace(
				[ '[[modifiers]]', '[[link]]', '[[panel]]' ],
				[ ( $panel === '' ? '' : ' menu-item--panel' ). ( $here === true ? ' menu-item--current' : '' ), $link, $panel ],
				\Nino\Feature::template( $appData, self::TEMPLATES, 'menu-entry' )
			);
		}

		/**
		 *	What a link says: the words of its label, and for a page that has none the name of the page
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$link					An entry or an item of the kind page or link
		 *
		 *	@return 	array										[ the text written for html, ' lang="..."' or '' ]
		 */
		private static function _label( array &$appData, array $link ): array {

			$word = $link['label'] === '' ? [ '', '' ] : self::_word( $appData, (string) $link['label'] );

			return $word[0] === '' && $link['kind'] === 'page' ? self::_word( $appData, '/_nino/webpage'. $link['uri']. '/name' ) : $word;
		}

		/**
		 *	The link of an entry or of a link item: a page's, with its name as the label where the label is empty
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$link					An entry or an item of the kind page or link
		 *	@param		string		$current
		 *	@param		string		$dir
		 *	@param		string		$template			menu-link for the link of an entry, menu-sublink for one in a panel
		 *	@param		string		$id						The id of the link, '' for none
		 *
		 *	@return 	string
		 */
		private static function _drawLink( array &$appData, array $link, string $current, string $dir, string $template, string $id = '' ): string {

			$active = false;

			if( $link['kind'] === 'page' ) {

				$route = \Nino\Http::findRouteUri( $appData, $link['uri'], \Nino\Locales::getCurrentLocale( $appData ) );

				// A page that has no route any more is not a link to draw
				if( $route === null || str_ends_with( $route, '/*' ) === true )
					return '';

				$href = $dir. substr( $route, strlen( 'GET:/' ) );
				$active = $link['uri'] === $current;
				$target = '';
			}
			else {
				$href = self::address( $link['href'], $dir );
				$target = $link['target'] === '_blank' ? ' target="_blank" rel="noopener"' : '';
			}

			[ $text, $lang ] = self::_label( $appData, $link );

			// A label nobody wrote in any language is no link to draw
			if( $text === '' )
				return '';

			return str_replace(
				[ '[[id]]', '[[current]]', '[[target]]', '[[href]]', '[[lang]]', '[[label]]' ],
				[ $id === '' ? '' : ' id="'. $id. '"', $active === true ? ' aria-current="page"' : '', $target, self::_text( $href === '' ? '#' : $href ), $lang, $text ],
				\Nino\Feature::template( $appData, self::TEMPLATES, $template )
			);
		}

		/**
		 *	One item of a column
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$item					As entries() reads it
		 *	@param		string		$current
		 *	@param		string		$dir
		 *
		 *	@return 	string										'' for an item with nothing to show - a text nobody wrote, an empty slot, a page that is gone
		 */
		private static function _drawItem( array &$appData, array $item, string $current, string $dir ): string {

			switch( $item['kind'] ) {

				case 'html':

					$html = str_replace( '[', '&#91;', \Nino\Components::clean( \Nino\Html::sanitizeHtml( $item['html'], 'blocks' ) ) );

					return $html === '' ? '' : str_replace( '[[html]]', $html, \Nino\Feature::template( $appData, self::TEMPLATES, 'menu-html' ) );

				case 'page':
				case 'link':
					return self::_drawLink( $appData, $item, $current, $dir, 'menu-sublink' );

				case 'image':

					$picture = \Nino\Images::picture( $appData, $item['slot'], null );

					if( $picture === null )
						return '';

					$size = $picture['width'] > 0 && $picture['height'] > 0 ? ' width="'. (int) $picture['width']. '" height="'. (int) $picture['height']. '"' : '';

					return str_replace(
						[ '[[alt]]', '[[src]]', '[[size]]' ],
						[ self::_text( (string) $picture['alt'] ), self::_text( (string) $picture['url'] ), $size ],
						\Nino\Feature::template( $appData, self::TEMPLATES, 'menu-image' )
					);

				default:

					[ $text, $lang ] = self::_word( $appData, $item['key'] );

					return $text === '' ? '' : str_replace( [ '[[lang]]', '[[text]]' ], [ $lang, $text ], \Nino\Feature::template( $appData, self::TEMPLATES, 'menu-'. $item['kind'] ) );
			}
		}
	}
}

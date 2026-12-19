<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\Basis				see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Modules						All optional modules
	 *	Basis							The basic components of a page - header, footer, section, button, image and text -
	 *										with a standard look. A feature of the catalogue, switched off until a project switches it on
	 *
	 *										What this class holds is what the schemas of components/ cannot say: the renderers
	 *										of the twenty-three components that compute (a picture looked up, the entries of a menu, a link
	 *										that is none, a text that is cleaned, the name that ties the entries of an accordion together, an icon read from a file, the languages of a site as a list or a menu) and the options of the attributes
	 *										that name a menu and an icon. The kernel reads the folders, registers the components and puts the standard
	 *										part of each group into the style bundle (\Nino\Features::registerComponents(),
	 *										registerParts()); there is nothing to register here, so there is no init(). The other
	 *										eight components are drawn from their template alone.
	 *
	 *										A renderer has the template of its component filled by \Nino\Components::fill() and
	 *										gives it the tokens it made - markup that is there only sometimes, written once as a
	 *										fragment of $html. What a token holds is text, escaped for its place by _text(); what
	 *										the call said arrives escaped by the register. Nothing here reads a value again.
	 *
	 *										Menus, the legal pages and the languages stay modules of the kernel (Navigation,
	 *										Legal, Localepicker): this class asks them for data and draws it, and where one is
	 *										not there the menu or the list is not drawn - a menu with no entry is none. A picture is
	 *										\Nino\Images::picture().
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Basis {

		/**
		 *	What a renderer puts into the template of its component where there is something to put: one line each,
		 *	the tokens in double brackets
		 */
		public static array $html = [
			'img'					=> '<img src="[[src]]"[[size]] alt="[[alt]]" loading="lazy" decoding="async">',
			'logo'				=> '<img class="header-logo-[[ground]]" src="[[src]]"[[size]] alt="">',
			'background'	=> '<div class="[[wrap]]-image"><img class="[[wrap]]-picture" src="[[src]]"[[size]] alt="" decoding="async"></div>',
			'size'				=> ' width="[[width]]" height="[[height]]"',
			'link'				=> '<a href="[[href]]">',
			'a'						=> ' href="[[href]]"[[blank]]',
			'blank'				=> ' target="_blank" rel="noopener"',
			'entry'				=> '<li><a href="[[href]]"[[current]]>[[title]]</a></li>',
			'entry-text'	=> '<li><span>[[title]]</span></li>',
			'page'				=> ' aria-current="page"',
			'open'				=> ' open',
			'name'				=> ' name="[[name]]"',
			'legal'				=> '<ul class="footer-legal-pages">[[entries]]</ul>',
			'switch-list'	=> '<ul class="locale-switch-list"[[label]]>[[items]]</ul>',
			// A folded switch is a details of its own and carries no data-header-menu: the part of the header turns a details with that mark into an overlay of the whole window
			'switch-menu'	=> '<details class="locale-switch-menu"><summary class="locale-switch-button">[[button]]</summary>[[list]]</details>',
			'switch-link'	=> '<li class="locale-switch-item"><a class="locale-switch-link" href="[[href]]" lang="[[lang]]" hreflang="[[lang]]"[[title]]>[[text]]</a></li>',
			'switch-current'	=> '<li class="locale-switch-item"><span class="locale-switch-current" aria-current="true" lang="[[lang]]"[[title]]>[[text]]</span></li>',
			'switch-label'	=> ' aria-label="[[label]]"',
			'switch-title'	=> ' title="[[title]]"',
			'figcaption'	=> '<figcaption class="image-caption">[[caption]]</figcaption>',
			'by'					=> '<figcaption class="quote-by">[[image]]<span class="quote-by-name">[[name]]</span>[[role]]</figcaption>',
			'by-image'		=> '<img class="quote-by-image" src="[[src]]"[[size]] alt="" loading="lazy" decoding="async">',
			'by-role'			=> '<span class="quote-by-role">[[role]]</span>',
			'item'				=> '<div class="collection-item" data-collection-value="[[value]]">[[content]]</div>',
			'empty'				=> '<p class="collection-empty">[[text]]</p>',
			'row'					=> '<li class="collection-list-row"[[lang]][[value]]>[[content]]</li>',
			'value'				=> ' data-collection-value="[[value]]"',
			'lang'				=> ' lang="[[lang]]"',
			'table-caption'	=> '<caption class="table-caption" id="[[id]]">[[caption]]</caption>',
			'table-labelled'	=> ' aria-labelledby="[[id]]"',
			'table-label'	=> ' aria-label="[[label]]"',
			'table-head'	=> '<thead><tr class="table-row">[[cells]]</tr></thead>',
			'table-line'	=> '<tr class="table-row">[[cells]]</tr>',
			'table-th'		=> '<th class="table-cell" scope="[[scope]]">[[cell]]</th>',
			'table-td'		=> '<td class="table-cell[[number]]">[[cell]]</td>',
			'table-number'	=> ' table-cell--number',
			'table-thead'	=> '<thead>[[row]]</thead>',
			'table-scope'	=> ' scope="[[scope]]"',
			'table-open'	=> '<tr class="[[class]]',
			'table-mark'	=> '<tr data-collection-value="[[value]]" class="[[class]]',
			'cell-tag'		=> '<[[tag]]>[[inner]]</[[tag]]>',
			'cell-a'			=> '<a href="[[href]]">[[inner]]</a>',
			'button-icon'	=> '<span class="button-icon" aria-hidden="true">[[svg]]</span>',
		];

		// Where the log has been told that a picture is a link with no name: once for each picture of the request
		private const string NOTICED = './nino/basis/noticed';

		// The count of the components of one kind a request has drawn, for the names a group of them makes up for itself (the same key a menu and a set of tabs count by), and the state an accordion
		// keeps for the entries it draws (name, whether it opens the first, the count of entries so far): the register draws the children of a component before the component, so an entry cannot ask its accordion for it
		private const string COUNT = './nino/components/count';
		private const string ACCORDION = './nino/basis/accordion';

		// The state a table keeps while it draws what it holds: whether its first row is the head, whether its first column heads the rows, whether numbers go to the right, the
		// rows drawn so far (the rows of its text first), the column of the cell a row is drawing and the head row a child drew. A table, a row and a cell draw the nodes they hold themselves
		// (children nodes), in this order, because the register draws what a component holds before the component and so a cell could not ask its row, nor a row its table
		private const string TABLE = './nino/basis/table';

		// Where the pictures of the component icon are: one file each, named as the list below
		private const string ICONS_DIR = '/features/Basis/icons';

		// The picture a call that names none of ICONS is drawn with
		private const string ICON = 'check';

		/**
		 *	The pictures there are, one file each in ICONS_DIR and one option each of the attribute name of icon: the one
		 *	list a picture is held to, whatever a call says. name => its label
		 */
		public const array ICONS = [
			'phone' => [ 'de_DE' => 'Telefon', 'en_US' => 'Phone' ],
			'phone-call' => [ 'de_DE' => 'Anruf', 'en_US' => 'Call' ],
			'mail' => [ 'de_DE' => 'E-Mail', 'en_US' => 'Email' ],
			'message-circle' => [ 'de_DE' => 'Nachricht', 'en_US' => 'Message' ],
			'smartphone' => [ 'de_DE' => 'Handy', 'en_US' => 'Mobile phone' ],
			'send' => [ 'de_DE' => 'Senden', 'en_US' => 'Send' ],
			'contact' => [ 'de_DE' => 'Kontakt', 'en_US' => 'Contact' ],
			'user' => [ 'de_DE' => 'Person', 'en_US' => 'Person' ],
			'users' => [ 'de_DE' => 'Team', 'en_US' => 'Team' ],
			'globe' => [ 'de_DE' => 'Website', 'en_US' => 'Website' ],
			'clock' => [ 'de_DE' => 'Uhrzeit', 'en_US' => 'Time' ],
			'calendar' => [ 'de_DE' => 'Kalender', 'en_US' => 'Calendar' ],
			'calendar-check' => [ 'de_DE' => 'Termin', 'en_US' => 'Appointment' ],
			'map-pin' => [ 'de_DE' => 'Standort', 'en_US' => 'Location' ],
			'map' => [ 'de_DE' => 'Karte', 'en_US' => 'Map' ],
			'navigation' => [ 'de_DE' => 'Anfahrt', 'en_US' => 'Directions' ],
			'car' => [ 'de_DE' => 'Auto', 'en_US' => 'Car' ],
			'house' => [ 'de_DE' => 'Haus', 'en_US' => 'House' ],
			'wrench' => [ 'de_DE' => 'Schraubenschlüssel', 'en_US' => 'Wrench' ],
			'hammer' => [ 'de_DE' => 'Hammer', 'en_US' => 'Hammer' ],
			'drill' => [ 'de_DE' => 'Bohrmaschine', 'en_US' => 'Drill' ],
			'paintbrush' => [ 'de_DE' => 'Pinsel', 'en_US' => 'Paintbrush' ],
			'ruler' => [ 'de_DE' => 'Lineal', 'en_US' => 'Ruler' ],
			'plug' => [ 'de_DE' => 'Stecker', 'en_US' => 'Plug' ],
			'zap' => [ 'de_DE' => 'Strom', 'en_US' => 'Electricity' ],
			'cog' => [ 'de_DE' => 'Zahnrad', 'en_US' => 'Gear' ],
			'hard-hat' => [ 'de_DE' => 'Bauhelm', 'en_US' => 'Hard hat' ],
			'truck' => [ 'de_DE' => 'Lieferwagen', 'en_US' => 'Truck' ],
			'heart-pulse' => [ 'de_DE' => 'Herzschlag', 'en_US' => 'Heartbeat' ],
			'stethoscope' => [ 'de_DE' => 'Stethoskop', 'en_US' => 'Stethoscope' ],
			'pill' => [ 'de_DE' => 'Tablette', 'en_US' => 'Pill' ],
			'activity' => [ 'de_DE' => 'Puls', 'en_US' => 'Pulse' ],
			'syringe' => [ 'de_DE' => 'Spritze', 'en_US' => 'Syringe' ],
			'hospital' => [ 'de_DE' => 'Krankenhaus', 'en_US' => 'Hospital' ],
			'accessibility' => [ 'de_DE' => 'Barrierefreiheit', 'en_US' => 'Accessibility' ],
			'utensils' => [ 'de_DE' => 'Besteck', 'en_US' => 'Cutlery' ],
			'coffee' => [ 'de_DE' => 'Kaffee', 'en_US' => 'Coffee' ],
			'chef-hat' => [ 'de_DE' => 'Kochmütze', 'en_US' => 'Chef\'s hat' ],
			'wine' => [ 'de_DE' => 'Wein', 'en_US' => 'Wine' ],
			'beer' => [ 'de_DE' => 'Bier', 'en_US' => 'Beer' ],
			'pizza' => [ 'de_DE' => 'Pizza', 'en_US' => 'Pizza' ],
			'cake' => [ 'de_DE' => 'Kuchen', 'en_US' => 'Cake' ],
			'briefcase' => [ 'de_DE' => 'Aktentasche', 'en_US' => 'Briefcase' ],
			'file-text' => [ 'de_DE' => 'Dokument', 'en_US' => 'Document' ],
			'folder' => [ 'de_DE' => 'Ordner', 'en_US' => 'Folder' ],
			'scale' => [ 'de_DE' => 'Waage', 'en_US' => 'Scales' ],
			'gavel' => [ 'de_DE' => 'Richterhammer', 'en_US' => 'Gavel' ],
			'landmark' => [ 'de_DE' => 'Behörde', 'en_US' => 'Public building' ],
			'clipboard-check' => [ 'de_DE' => 'Checkliste', 'en_US' => 'Checklist' ],
			'printer' => [ 'de_DE' => 'Drucker', 'en_US' => 'Printer' ],
			'euro' => [ 'de_DE' => 'Euro', 'en_US' => 'Euro' ],
			'credit-card' => [ 'de_DE' => 'Kreditkarte', 'en_US' => 'Credit card' ],
			'wallet' => [ 'de_DE' => 'Geldbörse', 'en_US' => 'Wallet' ],
			'piggy-bank' => [ 'de_DE' => 'Sparschwein', 'en_US' => 'Piggy bank' ],
			'receipt' => [ 'de_DE' => 'Beleg', 'en_US' => 'Receipt' ],
			'banknote' => [ 'de_DE' => 'Geldschein', 'en_US' => 'Banknote' ],
			'leaf' => [ 'de_DE' => 'Blatt', 'en_US' => 'Leaf' ],
			'tree-pine' => [ 'de_DE' => 'Nadelbaum', 'en_US' => 'Pine tree' ],
			'sun' => [ 'de_DE' => 'Sonne', 'en_US' => 'Sun' ],
			'flower-2' => [ 'de_DE' => 'Blume', 'en_US' => 'Flower' ],
			'droplet' => [ 'de_DE' => 'Tropfen', 'en_US' => 'Drop' ],
			'mountain' => [ 'de_DE' => 'Berg', 'en_US' => 'Mountain' ],
			'recycle' => [ 'de_DE' => 'Recycling', 'en_US' => 'Recycling' ],
			'arrow-right' => [ 'de_DE' => 'Pfeil nach rechts', 'en_US' => 'Arrow right' ],
			'arrow-left' => [ 'de_DE' => 'Pfeil nach links', 'en_US' => 'Arrow left' ],
			'arrow-up' => [ 'de_DE' => 'Pfeil nach oben', 'en_US' => 'Arrow up' ],
			'arrow-down' => [ 'de_DE' => 'Pfeil nach unten', 'en_US' => 'Arrow down' ],
			'arrow-up-right' => [ 'de_DE' => 'Pfeil nach rechts oben', 'en_US' => 'Arrow up right' ],
			'chevron-right' => [ 'de_DE' => 'Pfeilspitze nach rechts', 'en_US' => 'Chevron right' ],
			'check' => [ 'de_DE' => 'Haken', 'en_US' => 'Check mark' ],
			'circle-check' => [ 'de_DE' => 'Haken im Kreis', 'en_US' => 'Check mark in a circle' ],
			'square-check' => [ 'de_DE' => 'Haken im Kästchen', 'en_US' => 'Check mark in a box' ],
			'badge-check' => [ 'de_DE' => 'Geprüft', 'en_US' => 'Verified' ],
			'shield-check' => [ 'de_DE' => 'Geschützt', 'en_US' => 'Protected' ],
			'star' => [ 'de_DE' => 'Stern', 'en_US' => 'Star' ],
			'heart' => [ 'de_DE' => 'Herz', 'en_US' => 'Heart' ],
			'award' => [ 'de_DE' => 'Auszeichnung', 'en_US' => 'Award' ],
			'thumbs-up' => [ 'de_DE' => 'Daumen hoch', 'en_US' => 'Thumbs up' ],
			'lightbulb' => [ 'de_DE' => 'Idee', 'en_US' => 'Idea' ],
			'handshake' => [ 'de_DE' => 'Handschlag', 'en_US' => 'Handshake' ],
			'rocket' => [ 'de_DE' => 'Rakete', 'en_US' => 'Rocket' ],
			'sparkles' => [ 'de_DE' => 'Funken', 'en_US' => 'Sparkles' ],
			'target' => [ 'de_DE' => 'Zielscheibe', 'en_US' => 'Target' ],
			'trending-up' => [ 'de_DE' => 'Steigende Kurve', 'en_US' => 'Rising line' ],
			'chart-column' => [ 'de_DE' => 'Säulendiagramm', 'en_US' => 'Column chart' ],
			'gauge' => [ 'de_DE' => 'Tacho', 'en_US' => 'Gauge' ],
			'timer' => [ 'de_DE' => 'Stoppuhr', 'en_US' => 'Stopwatch' ],
			'infinity' => [ 'de_DE' => 'Unendlich-Zeichen', 'en_US' => 'Infinity sign' ],
			'code' => [ 'de_DE' => 'Spitze Klammern', 'en_US' => 'Angle brackets' ],
			'terminal' => [ 'de_DE' => 'Eingabezeile', 'en_US' => 'Command line' ],
			'cloud' => [ 'de_DE' => 'Wolke', 'en_US' => 'Cloud' ],
			'database' => [ 'de_DE' => 'Datenbank', 'en_US' => 'Database' ],
			'cpu' => [ 'de_DE' => 'Chip', 'en_US' => 'Chip' ],
			'bot' => [ 'de_DE' => 'Roboter', 'en_US' => 'Robot' ],
			'layers' => [ 'de_DE' => 'Ebenen', 'en_US' => 'Layers' ],
			'blocks' => [ 'de_DE' => 'Bausteine', 'en_US' => 'Building blocks' ],
			'puzzle' => [ 'de_DE' => 'Puzzleteil', 'en_US' => 'Puzzle piece' ],
			'workflow' => [ 'de_DE' => 'Ablaufplan', 'en_US' => 'Flow chart' ],
			'package' => [ 'de_DE' => 'Paket', 'en_US' => 'Package' ],
			'lock' => [ 'de_DE' => 'Schloss', 'en_US' => 'Lock' ],
			'key-round' => [ 'de_DE' => 'Schlüssel', 'en_US' => 'Key' ],
			'eye' => [ 'de_DE' => 'Auge', 'en_US' => 'Eye' ],
			'bell' => [ 'de_DE' => 'Glocke', 'en_US' => 'Bell' ],
			'search' => [ 'de_DE' => 'Lupe', 'en_US' => 'Magnifying glass' ],
			'link' => [ 'de_DE' => 'Kettenglieder', 'en_US' => 'Chain links' ],
			'refresh-cw' => [ 'de_DE' => 'Kreispfeile', 'en_US' => 'Circular arrows' ],
			'sliders-horizontal' => [ 'de_DE' => 'Schieberegler', 'en_US' => 'Sliders' ],
			'monitor' => [ 'de_DE' => 'Bildschirm', 'en_US' => 'Monitor' ],
			'laptop' => [ 'de_DE' => 'Laptop', 'en_US' => 'Laptop' ],
			'headphones' => [ 'de_DE' => 'Kopfhörer', 'en_US' => 'Headphones' ],
			'graduation-cap' => [ 'de_DE' => 'Doktorhut', 'en_US' => 'Graduation cap' ],
			'palette' => [ 'de_DE' => 'Farbpalette', 'en_US' => 'Palette' ],
			'pen-tool' => [ 'de_DE' => 'Federspitze', 'en_US' => 'Pen nib' ],
			'play' => [ 'de_DE' => 'Play-Taste', 'en_US' => 'Play button' ],
			'download' => [ 'de_DE' => 'Download', 'en_US' => 'Download' ],
			'plus' => [ 'de_DE' => 'Plus', 'en_US' => 'Plus' ],
			'minus' => [ 'de_DE' => 'Minus', 'en_US' => 'Minus' ],
			'x' => [ 'de_DE' => 'Kreuz', 'en_US' => 'Cross' ],
		];

		/**
		 *	The menus of the project, for the attribute menu of header-nav and footer-nav
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$attribute		The attribute that asks
		 *
		 *	@return 	array										menu => its name
		 */
		public static function menus( array &$appData, string $attribute ): array {

			$menus = [];

			foreach( (array) ( $appData['/nino/html/navs'] ?? [] ) as $menu )
				if( is_string( $menu ) === true && $menu !== '' )
					$menus[$menu] = $menu;

			return $menus;
		}

		/**
		 *	The pictures of the component icon, for its attribute name
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$attribute		The attribute that asks
		 *
		 *	@return 	array										name => its label
		 */
		public static function icons( array &$appData, string $attribute ): array {
			return self::ICONS;
		}

		/**
		 *	The names of the symbols for a field that may stay empty: no symbol first, then the names of icons()
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$attribute		The attribute that asks
		 *
		 *	@return 	array										name => its label, '' for none
		 */
		public static function iconsOrNone( array &$appData, string $attribute ): array {
			return [ '' => [ 'de_DE' => 'Keines', 'en_US' => 'None' ] ] + self::ICONS;
		}

		/**
		 *	The file of a symbol, read only by a key of ICONS: any other name, a path included, gives ''
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$name					The name of the symbol
		 *
		 *	@return 	string										The svg, '' where the name is no key or the file holds none
		 */
		private static function _svg( array &$appData, string $name ): string {

			if( isset( self::ICONS[$name] ) === false )
				return '';

			$svg = \Nino\Filesystem::getFileContent( $appData, self::ICONS_DIR. '/'. $name. '.svg', '' );
			$svg = is_string( $svg ) === true ? trim( $svg ) : '';

			return str_starts_with( $svg, '<svg' ) === true ? $svg : '';
		}

		/**
		 *	A text of the site as it is written into html: a control character that is no tab and no line break left out
		 *	(html has no use for it), escaped, and every bracket an entity, as the words of an editor are written wherever
		 *	they reach a page (\Nino\Modules\Navigation does the same with the title of an entry)
		 *
		 *	@param		string		$value
		 *
		 *	@return 	string
		 */
		private static function _text( string $value ): string {
			return str_replace( [ '[', ']' ], [ '&#91;', '&#93;' ], \Nino\Components::escape( $value ) );
		}

		/**
		 *	The picture a reference names, written for an <img>: the address, the size where the picture has one, and the
		 *	alt text that is stored with it. The register hands a reference over escaped, which is read back here
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$reference		The uri of a slot or the name of an image field of the element, as the register wrote it
		 *	@param		array			$context			What the renderer was handed
		 *
		 *	@return 	array|null								[ 'src', 'size', 'alt' ], each of them written for html; null where there is no picture
		 */
		private static function _picture( array &$appData, string $reference, array $context ): ?array {

			$picture = \Nino\Images::picture( $appData, html_entity_decode( $reference, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), is_array( $context['element'] ?? null ) === true ? $context['element'] : null );

			if( $picture === null )
				return null;

			// A size that is not known is no size: width="0" would be a box of nothing
			$size = $picture['width'] > 0 && $picture['height'] > 0 ? strtr( self::$html['size'], [ '[[width]]' => (string) $picture['width'], '[[height]]' => (string) $picture['height'] ] ) : '';

			return [ 'src' => self::_text( $picture['url'] ), 'size' => $size, 'alt' => self::_text( $picture['alt'] ) ];
		}

		/**
		 *	A word of the feature for what a menu is called: the text <the words of the feature>navigation/<word>, in the language of the
		 *	page. The words of a feature are /feature/<key>/ (\Nino\Features::textRoot())
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$word					primary, menu or footer
		 *
		 *	@return 	string										Written for html
		 */
		private static function _word( array &$appData, string $word ): string {

			$root = \Nino\Features::textRoot( $appData, 'basis' );
			$text = (string) ( \Nino\Html::resolveTextfill( $appData, $root. 'navigation/'. $word ) ?? '' );

			// A project that was set up while Basis was a module of the kernel keeps its words below /module/basis/: where the feature has none of its own they are read there
			if( $text === '' && $root !== '/module/basis/' )
				$text = (string) ( \Nino\Html::resolveTextfill( $appData, '/module/basis/navigation/'. $word ) ?? '' );

			return self::_text( $text );
		}

		/**
		 *	The name of a navigation: the one the call gives it, else the word of the feature for it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					What the renderer was handed
		 *	@param		string		$word					primary or footer: the part of navigation/ in the words of the feature
		 *
		 *	@return 	string										Written for html
		 */
		private static function _name( array &$appData, array $args, string $word ): string {
			return $args['label'] !== '' ? $args['label'] : self::_word( $appData, $word );
		}

		/**
		 *	The alt text of a picture: the call's own where it says one, nothing where it says the picture is decorative,
		 *	else the one stored with the picture for the language of the page
		 *
		 *	@param		array			$args					What the renderer was handed
		 *	@param		array			$picture			As _picture() answers it
		 *
		 *	@return 	string										Written for html
		 */
		private static function _alt( array $args, array $picture ): string {
			return $args['alt'] !== '' ? $args['alt'] : ( $args['decorative'] === '1' ? '' : $picture['alt'] );
		}

		/**
		 *	The entries of a menu as list items. An entry that has no address is a line a callback left behind:
		 *	text in the list, and one with no title is none
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$menu
		 *
		 *	@return 	string										'' where the menu has no entry
		 */
		private static function _entries( array &$appData, string $menu ): string {

			if( class_exists( Navigation::class ) === false )
				return '';

			$html = '';

			foreach( Navigation::entries( $appData, $menu ) as $entry ) {

				if( trim( $entry['title'] ) === '' )
					continue;

				$html .= strtr( self::$html[ $entry['href'] === '' ? 'entry-text' : 'entry' ], [
					'[[href]]'		=> self::_text( $entry['href'] ),
					'[[current]]'	=> $entry['current'] === true ? self::$html['page'] : '',
					'[[title]]'		=> self::_text( $entry['title'] ),
				] );
			}

			return $html;
		}

		/**
		 *	The link a title or an image is put in: the address the register made of the call, or nothing
		 *
		 *	@param		string		$href					An address as the register wrote it, '' for none
		 *
		 *	@return 	array										[ the opening tag, the closing tag ]
		 */
		private static function _link( string $href ): array {
			return $href === '' ? [ '', '' ] : [ str_replace( '[[href]]', $href, self::$html['link'] ), '</a>' ];
		}

		/**
		 *	Replace header-logo: the picture for a light and the one for a dark ground, and the name of the company, which
		 *	is the name of the link and stays where there is no picture
		 *
		 *	The two pictures are both written and the style shows the one that fits the colour scheme of the page. A link
		 *	that leads nowhere is the start of the site. The <img> has no alt text: the name beside it is the one a screen
		 *	reader reads, and a second would say it twice
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			What the children drew
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		public static function componentHeaderLogo( array &$appData, array $args, string $content, array $context ): string {

			$pictures = '';

			foreach( [ 'light', 'dark' ] as $ground ) {

				$picture = self::_picture( $appData, $args[$ground], $context );

				if( $picture !== null )
					$pictures .= strtr( self::$html['logo'], [ '[[ground]]' => $ground, '[[src]]' => $picture['src'], '[[size]]' => $picture['size'] ] );
			}

			if( $args['href'] === '' )
				$args['href'] = self::_text( rtrim( \Nino\Filesystem::getDir( $appData ), '/' ). '/' );

			return \Nino\Components::fill( $appData, 'header-logo', $args, $content, [ '[[pictures]]' => $pictures ] );
		}

		/**
		 *	Replace header-nav: the menu in a details, which a small screen opens and closes with its button and a wide one
		 *	shows as a row. No script: the browser does it, and the keyboard finds the entries in their order. A menu that
		 *	never collapses is a details that is open. A menu with no entry is not drawn, and neither is its button
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			What the children drew
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		public static function componentHeaderNav( array &$appData, array $args, string $content, array $context ): string {

			$entries = self::_entries( $appData, html_entity_decode( $args['menu'], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );

			if( $entries === '' )
				return '';

			return \Nino\Components::fill( $appData, 'header-nav', $args, $content, [ '[[entries]]' => $entries, '[[open]]' => $args['collapse'] === 'never' ? self::$html['open'] : '', '[[name]]' => self::_name( $appData, $args, 'primary' ), '[[toggle]]' => self::_word( $appData, 'menu' ) ] );
		}

		/**
		 *	Replace footer-logo: the picture of the first word, a slot or an image field. No picture, nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			What the children drew
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		public static function componentFooterLogo( array &$appData, array $args, string $content, array $context ): string {

			$picture = self::_picture( $appData, $args['value'], $context );

			if( $picture === null )
				return '';

			$picture['alt'] = self::_alt( $args, $picture );

			return \Nino\Components::fill( $appData, 'footer-logo', $args, $content, [ '[[picture]]' => strtr( self::$html['img'], [ '[[src]]' => $picture['src'], '[[size]]' => $picture['size'], '[[alt]]' => $picture['alt'] ] ) ] );
		}

		/**
		 *	Replace footer-nav: the entries of a menu as a list. A menu with no entry is not drawn
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			What the children drew
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		public static function componentFooterNav( array &$appData, array $args, string $content, array $context ): string {

			$entries = self::_entries( $appData, html_entity_decode( $args['menu'], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );

			return $entries === '' ? '' : \Nino\Components::fill( $appData, 'footer-nav', $args, $content, [ '[[entries]]' => $entries, '[[name]]' => self::_name( $appData, $args, 'footer' ) ] );
		}

		/**
		 *	Replace footer-legal: the copyright line, the legal pages (the menu legal) and - where the site has more than
		 *	one - the languages, drawn by the language switch
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			What the children drew
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		public static function componentFooterLegal( array &$appData, array $args, string $content, array $context ): string {

			$legal = self::_entries( $appData, 'legal' );

			// The languages are the language switch with its defaults, drawn by the register as a call of its own: the register is re-entered
			// from its own renderer, with the context of this call and no trace (a preview marks the calls of a source, and this one is in none).
			// Measured on a site of one and of two languages - the pages of a one-language site are the same bytes, and the footer of two holds what
			// the switch draws. So a look the theme gives the group locale reaches the footer as well, which a list written here would not have
			$languages = \Nino\Components::render( $appData, [ [ 'n' => 'locale-switch', 'a' => [] ] ], [ 'trace' => false, 'place' => 'footer-legal' ] + $context );

			return \Nino\Components::fill( $appData, 'footer-legal', $args, $content, [
				'[[legal]]'		=> $legal === '' ? '' : str_replace( '[[entries]]', $legal, self::$html['legal'] ),
				'[[locales]]'	=> $languages,
			] );
		}

		/**
		 *	Replace locale-switch: the languages of the site, as the module of the kernel lists them (in the order the site has them), as a
		 *	list or - folded - as a details whose button is the current language. The current language is no link: it is where the visitor is.
		 *	A site with fewer than two languages draws nothing, not an empty element. current="false" leaves the current language out of the
		 *	list, and where that leaves one language it is drawn all the same: it is the way to the other language. A folded switch of a site
		 *	whose current language is none of its languages is drawn as a list: a button without a name cannot be used
		 *
		 *	show="code" writes the two letters of the language, in capitals, and the region as well where two languages of the site have the
		 *	same two letters (EN-US, EN-GB); the name of the language, in its own language, is then the title of the link
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			What the children drew
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		public static function componentLocaleSwitch( array &$appData, array $args, string $content, array $context ): string {

			$entries = class_exists( Localepicker::class ) === true ? Localepicker::entries( $appData ) : [];

			if( count( $entries ) < 2 )
				return '';

			$codes = [];

			foreach( $entries as $entry )
				$codes[] = strtoupper( (string) strtok( $entry['locale'], '_' ) );

			$items = '';
			$button = '';

			foreach( $entries as $at => $entry ) {

				// Two languages of one code (en_US, en_GB) are told apart by their region
				$code = $codes[$at];

				if( count( array_keys( $codes, $code, true ) ) > 1 )
					$code .= '-'. strtoupper( (string) substr( $entry['locale'], 3 ) );

				$text = self::_text( $args['show'] === 'code' ? $code : $entry['name'] );
				$values = [ '[[lang]]' => self::_text( $entry['lang'] ), '[[title]]' => $args['show'] === 'code' ? strtr( self::$html['switch-title'], [ '[[title]]' => self::_text( $entry['name'] ) ] ) : '', '[[text]]' => $text ];

				if( $entry['current'] === true )
					$button = $text;

				if( $entry['current'] === true && $args['current'] === '1' )
					$items .= strtr( self::$html['switch-current'], $values );
				else if( $entry['current'] === false )
					$items .= strtr( self::$html['switch-link'], $values + [ '[[href]]' => self::_text( $entry['href'] ) ] );
			}

			// The name of the list is the one the kernel's own list has. A text of the site is stored escaped, so it is decoded before _text() writes it once: left as it is, a quote in it would be read out as &quot;
			$name = html_entity_decode( (string) ( \Nino\Html::resolveTextfill( $appData, '/module/localepicker/menu/title' ) ?? '' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$list = strtr( self::$html['switch-list'], [ '[[label]]' => $name === '' ? '' : str_replace( '[[label]]', self::_text( $name ), self::$html['switch-label'] ), '[[items]]' => $items ] );

			return \Nino\Components::fill( $appData, 'locale-switch', $args, $content, [ '[[switch]]' => $args['collapse'] === 'always' && $button !== '' ? strtr( self::$html['switch-menu'], [ '[[button]]' => $button, '[[list]]' => $list ] ) : $list ] );
		}

		/**
		 *	Replace header-wrap: the picture behind the content, as the section has it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			What the children drew
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		public static function componentHeaderWrap( array &$appData, array $args, string $content, array $context ): string {
			return self::_wrap( $appData, 'header-wrap', $args, $content, $context );
		}

		/**
		 *	Replace footer-wrap: the picture behind the content, as the section has it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			What the children drew
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		public static function componentFooterWrap( array &$appData, array $args, string $content, array $context ): string {
			return self::_wrap( $appData, 'footer-wrap', $args, $content, $context );
		}

		/**
		 *	Replace section-wrap: the picture behind the content, where the call names one, it has a file and picture is not off
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			What the children drew
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		public static function componentSectionWrap( array &$appData, array $args, string $content, array $context ): string {
			return self::_wrap( $appData, 'section-wrap', $args, $content, $context );
		}

		/**
		 *	The one place the three wraps are drawn: the picture behind the content, with the classes of the wrap that has it, so that the
		 *	standard part of each group stands for itself
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$wrap					header-wrap, footer-wrap or section-wrap
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			What the children drew
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		private static function _wrap( array &$appData, string $wrap, array $args, string $content, array $context ): string {

			$picture = $args['picture'] === 'off' ? null : self::_picture( $appData, $args['image'], $context );

			return \Nino\Components::fill( $appData, $wrap, $args, $content, [
				'[[picture]]' => $picture === null ? '' : strtr( self::$html['background'], [ '[[wrap]]' => $wrap, '[[src]]' => $picture['src'], '[[size]]' => $picture['size'] ] ),
			] );
		}

		/**
		 *	Replace section-title: the title, in a link where the call has an address
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			What the children drew
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		public static function componentSectionTitle( array &$appData, array $args, string $content, array $context ): string {

			[ $open, $close ] = self::_link( $args['href'] );

			return \Nino\Components::fill( $appData, 'section-title', $args, $content, [ '[[open]]' => $open, '[[close]]' => $close ] );
		}

		/**
		 *	Replace button: a link, or - where the call has no address, or one that is none - a span of the same classes,
		 *	which no keyboard stops at
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			What the children drew
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		public static function componentButton( array &$appData, array $args, string $content, array $context ): string {

			$link = $args['href'] === '' ? '' : strtr( self::$html['a'], [ '[[href]]' => $args['href'], '[[blank]]' => $args['target'] === 'blank' ? self::$html['blank'] : '' ] );

			// The placeholders are no attribute names: the register fills those with the value of the call
			$svg = trim( $args['value'] ) === '' ? '' : self::_svg( $appData, $args['icon'] );
			$icon = $svg === '' ? '' : str_replace( '[[svg]]', $svg, self::$html['button-icon'] );

			return \Nino\Components::fill( $appData, 'button', $args, $content, [ '[[tag]]' => $link === '' ? 'span' : 'a', '[[link]]' => $link, '[[start]]' => $args['iconPlace'] === 'end' ? '' : $icon, '[[end]]' => $args['iconPlace'] === 'end' ? $icon : '' ] );
		}

		/**
		 *	Replace image: the picture of a slot or of an image field, in a figure with its caption, in a link where the
		 *	call has an address. No picture, nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			What the children drew
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		public static function componentImage( array &$appData, array $args, string $content, array $context ): string {

			$picture = self::_picture( $appData, $args['value'], $context );

			if( $picture === null )
				return '';

			$picture['alt'] = self::_alt( $args, $picture );

			// A picture with no alt text in a link is a link with no name, which neither a keyboard user nor a screen reader can use: the link is left out and the log says so
			$href = $args['href'];

			if( $href !== '' && $picture['alt'] === '' ) {

				$href = '';

				if( isset( $appData[self::NOTICED][$args['value']] ) === false ) {

					$appData[self::NOTICED][$args['value']] = true;
					trigger_error( 'Basis: the image "'. preg_replace( '/[^\x20-\x7E]/', '?', substr( html_entity_decode( $args['value'], ENT_QUOTES | ENT_HTML5, 'UTF-8' ), 0, 80 ) ). '" is a link and has no alt text - it is drawn without the link', E_USER_NOTICE );
				}
			}

			[ $open, $close ] = self::_link( $href );

			return \Nino\Components::fill( $appData, 'image', $args, $content, [
				'[[picture]]'		=> strtr( self::$html['img'], [ '[[src]]' => $picture['src'], '[[size]]' => $picture['size'], '[[alt]]' => $picture['alt'] ] ),
				'[[open]]'			=> $open,
				'[[close]]'			=> $close,
				'[[figcaption]]'	=> $args['caption'] === '' ? '' : str_replace( '[[caption]]', $args['caption'], self::$html['figcaption'] ),
			] );
		}

		/**
		 *	Replace icon: one picture of ICONS drawn inline in the colour of the text, in a span that carries its size. A call
		 *	with no label is decoration and hidden from assistive technology; one with a label is an image of that name. A name
		 *	that is none of ICONS draws the picture ICON: the file is read by a name of the list and never by what a call says
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			What the children drew
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		public static function componentIcon( array &$appData, array $args, string $content, array $context ): string {

			$svg = self::_svg( $appData, isset( self::ICONS[$args['name']] ) === true ? $args['name'] : self::ICON );

			if( $svg === '' )
				return '';

			// The label arrives escaped, once
			$label = trim( $args['label'] );

			return \Nino\Components::fill( $appData, 'icon', $args, $content, [ '[[svg]]' => $svg, '[[aria]]' => $label === '' ? ' aria-hidden="true"' : ' role="img" aria-label="'. $label. '"' ] );
		}

		/**
		 *	Replace html: what stands between the tags is the page's own markup, drawn, and then what
		 *	\Nino\Html::sanitizeHtml() keeps of it in the format blocks - paragraphs, lists and the inline tags - with the
		 *	brackets it was written with. What a fill put into it is cleaned with the rest. Where nothing is left, nothing is drawn
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			What the children drew
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		public static function componentHtml( array &$appData, array $args, string $content, array $context ): string {

			$clean = \Nino\Components::clean( \Nino\Html::sanitizeHtml( $content, 'blocks', true ) );

			return $clean === '' ? '' : \Nino\Components::fill( $appData, 'html', $args, $clean, [] );
		}

		/**
		 *	Replace quote: the words in a blockquote and, where the call names an author, the name under them - in a link where the
		 *	call has an address - with the portrait before it and the role after it. No name, no line under the words: the portrait,
		 *	the role and the address belong to the name and are left out with it. The portrait has no alt text, since the name
		 *	beside it is the one a screen reader reads. The lang of a text of the fallback language stands on the figure: quotes: auto reads it there, and not on the blockquote
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			What the children drew
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		public static function componentQuote( array &$appData, array $args, string $content, array $context ): string {

			$by = '';

			if( $args['name'] !== '' ) {

				$picture = $args['image'] === '' ? null : self::_picture( $appData, $args['image'], $context );
				[ $open, $close ] = self::_link( $args['href'] );

				$by = strtr( self::$html['by'], [
					'[[image]]'	=> $picture === null ? '' : strtr( self::$html['by-image'], [ '[[src]]' => $picture['src'], '[[size]]' => $picture['size'] ] ),
					'[[role]]'	=> $args['role'] === '' ? '' : str_replace( '[[role]]', $args['role'], self::$html['by-role'] ),
					'[[name]]'	=> $open. $args['name']. $close,
				] );
			}

			return \Nino\Components::fill( $appData, 'quote', $args, $content, [ '[[by]]' => $by ] );
		}

		/**
		 *	The lines and cells of the text of a table, read from the tree of the value and not from its string: a row ends at a <br> that stands
		 *	directly in the value, a cell at a tab or at " | " (a space, a bar, a space) in a text that stands directly in the value. A bar or a tab
		 *	inside a link or another tag, in an address, or with no space beside it (A|B) divides nothing. Each cell is rebuilt from the
		 *	nodes - the text escaped, the tags the value may hold with the one attribute a link has, the address held to \Nino\Components::address() -
		 *	so nothing is written that the value did not hold, and every bracket is an entity (the register reads the answer of a renderer once, measured with
		 *	\Nino\Html::renderSource(), and a page's own fills are not read in it either; the entity keeps it so wherever it is put). A cell stays a cell where it is empty; a row with no content in it is left out
		 *
		 *	@param		string		$value				What the register made of a text of the format lines
	 *	@param		bool			$head					Whether the first row is the head, which the corner of a table pasted from a spreadsheet is put back in
		 *
		 *	@return 	array											[ [ [ 'html' => string, 'text' => string ], ... ], ... ], every row as long as the longest, [] where no cell has content
		 */
		private static function _grid( string $value, bool $head ): array {

			$doc = new \DOMDocument();
			$before = libxml_use_internal_errors( true );

			// Wrapped in a tag no html has, as \Nino\Html::sanitizeHtml() reads a value, and told it is utf-8
			$doc->loadHTML( '<?xml encoding="utf-8"?><nino-sanitize>'. $value. '</nino-sanitize>', LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_HTML_NODEFDTD | LIBXML_HTML_NOIMPLIED );
			libxml_clear_errors();
			libxml_use_internal_errors( $before );

			$wrap = $doc->getElementsByTagName( 'nino-sanitize' )->item( 0 );

			if( $wrap === null )
				return [];

			$rows = [];
			$row = [];
			$cell = [];
			$fresh = true;

			foreach( iterator_to_array( $wrap->childNodes ) as $node ) {

				if( $node->nodeType === XML_TEXT_NODE ) {

					$text = $node->textContent;

					// lines trims the whole value, so the space before the bar of a first cell that is empty is gone: a row that starts with "| " has an empty first cell
					if( $fresh === true && str_starts_with( $text, '| ' ) === true )
						$text = ' '. $text;

					// lines trims the whole value, so the space after the bar of an empty last cell is gone as well: a line that ends in " |" (the end of the value,
					// or a break after it) has an empty last cell
					$after = $node->nextSibling;

					if( str_ends_with( $text, ' |' ) === true && ( $after === null || strtolower( $after->nodeName ) === 'br' ) )
						$text .= ' ';

					$fresh = false;

					// The bar needs a space before it and one after it (A|B is one cell); the space after is looked at and not taken, so that "A | | C" has an empty cell between the bars as "A |  | C" has
					foreach( preg_split( '/\t| \|(?= )/', $text ) ?: [] as $at => $piece ) {

						if( $at > 0 ) {
							$row[] = self::_cell( $cell );
							$cell = [];
						}

						if( $piece !== '' )
							$cell[] = [ 'text', '', $piece ];
					}

					continue;
				}

				if( $node->nodeType !== XML_ELEMENT_NODE )
					continue;

				if( strtolower( $node->nodeName ) === 'br' ) {

					$row[] = self::_cell( $cell );
					$rows[] = $row;
					$row = [];
					$cell = [];
					$fresh = true;
					continue;
				}

				$fresh = false;
				$cell[] = [ 'html', self::_cellNode( $node ), $node->textContent ];
			}

			$row[] = self::_cell( $cell );
			$rows[] = $row;

			// A row with no content in any cell is no row
			$rows = array_values( array_filter( $rows, static fn( array $row ): bool => array_filter( $row, static fn( array $found ): bool => $found['has'] === true ) !== [] ) );

			if( $rows === [] )
				return [];

			$width = max( array_map( 'count', $rows ) );

			// A table pasted from a spreadsheet starts with a tab where its corner is empty, and lines trims the tab off the whole value (measured on
			// \Nino\Html::_trimBreaks()): the first row, one cell short of the longest, has lost the empty cell at its left
			if( $head === true && count( $rows[0] ) === $width - 1 && $width > 1 )
				array_unshift( $rows[0], [ 'html' => '', 'text' => '', 'has' => false ] );

			foreach( $rows as $at => $row )
				for( $count = count( $row ); $count < $width; $count++ )
					$rows[$at][] = [ 'html' => '', 'text' => '', 'has' => false ];

			return $rows;
		}

		/**
		 *	One cell of a table written from its parts, the space at its two ends cut
		 *
		 *	@param		array			$parts				[ 'text' | 'html', the html of the part, the plain text of it ], in the order they stand
		 *
		 *	@return 	array											[ 'html' => the cell written for html, 'text' => its plain text, 'has' => whether it holds anything ]
		 */
		private static function _cell( array $parts ): array {

			$first = array_key_first( $parts );
			$last = array_key_last( $parts );

			if( $first !== null && $parts[$first][0] === 'text' )
				$parts[$first][2] = ltrim( $parts[$first][2] );

			if( $last !== null && $parts[$last][0] === 'text' )
				$parts[$last][2] = rtrim( $parts[$last][2] );

			$html = '';
			$text = '';
			$has = false;

			foreach( $parts as [ $kind, $written, $plain ] ) {

				$html .= $kind === 'text' ? self::_text( $plain ) : $written;
				$text .= $plain;
				$has = $has === true || $plain !== '' || $kind === 'html';
			}

			return [ 'html' => $html, 'text' => $text, 'has' => $has ];
		}

		/**
		 *	A tag of a value rebuilt: the tags of the value (strong, em, span, code, a, and br in them) with the one attribute a link has,
		 *	and the text of any other tag - what a value holds is the clean one, and what it does not hold is not written
		 *
		 *	@param		\DOMNode	$node
		 *
		 *	@return 	string										Written for html
		 */
		private static function _cellNode( \DOMNode $node ): string {

			$inner = '';

			foreach( iterator_to_array( $node->childNodes ) as $child ) {

				if( $child->nodeType === XML_TEXT_NODE )
					$inner .= self::_text( $child->textContent );
				elseif( $child->nodeType === XML_ELEMENT_NODE )
					$inner .= self::_cellNode( $child );
			}

			$tag = strtolower( $node->nodeName );

			// A line break inside a tag of the value is written as the parser writes it
			if( $tag === 'br' )
				return (string) $node->ownerDocument?->saveHTML( $node );

			if( $tag === 'a' && $node instanceof \DOMElement ) {

				$href = trim( $node->getAttribute( 'href' ) );

				return \Nino\Components::address( $href ) === true && str_starts_with( $href, 'page:' ) === false
					? strtr( self::$html['cell-a'], [ '[[href]]' => self::_text( $href ), '[[inner]]' => $inner ] )
					: $inner;
			}

			return in_array( $tag, [ 'strong', 'em', 'span', 'code' ], true ) === true ? strtr( self::$html['cell-tag'], [ '[[tag]]' => $tag, '[[inner]]' => $inner ] ) : $inner;
		}

		/**
		 *	Whether the text of a cell is only a number, an amount or a percentage: 12, 1 200, -3,5 %, 90 €, € 1.200,50 - digits in groups of three
		 *	with a space, a point, a comma or an apostrophe, a decimal part, a sign, and a currency sign or a percent sign on either side
		 *
		 *	@param		string		$text
		 *
		 *	@return 	bool
		 */
		private static function _number( string $text ): bool {
			return preg_match( '/^[-+\x{2212}]?[ \x{00A0}]?(?:[\x{20AC}$\x{00A3}\x{00A5}][ \x{00A0}]?)?[-+\x{2212}]?\d+(?:[ .,\x{0027}\x{2019}\x{00A0}\x{202F}]\d{3})*(?:[.,]\d+)?(?:[ \x{00A0}]?(?:%|[\x{20AC}$\x{00A3}\x{00A5}]|EUR|USD|CHF|GBP))?$/Du', $text ) === 1;
		}

		/**
		 *	Replace table: a table from what it holds - the text of the call, a line of it a row, a tab or " | " dividing the cells of a row, and the rows and cells it holds
		 *	as calls, a loop of rows among them. The rows of the text come first, then those of the calls; the first row of all is the head and the first column the heads
		 *	of the rows where the call says so, and a cell that is only a number is set to the right, unless numbers is off. The table stands in a box that scrolls where the
		 *	page is too narrow for it, and the box is a region a keyboard stops at, named by the caption, or by a word of the feature where there is none. Where it holds no
		 *	cell, nothing is drawn
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			''
		 *	@param		array			$context			The place the call stands in, with the children
		 *
		 *	@return 	string
		 */
		public static function componentTable( array &$appData, array $args, string $content, array $context ): string {

			$head = $args['head'] === '1';
			$rows = self::_grid( (string) $args['value'], $head );
			$rowhead = $args['rowhead'] === '1';
			$numbers = $args['numbers'] === 'auto';
			$lines = '';
			$top = '';

			foreach( $rows as $at => $row ) {

				$cells = '';

				foreach( $row as $column => $found ) {

					$scope = self::_scope( $head, $rowhead, $at, $column );

					if( $scope !== '' )
						$cells .= strtr( self::$html['table-th'], [ '[[scope]]' => $scope, '[[cell]]' => $found['html'] ] );
					else
						$cells .= strtr( self::$html['table-td'], [ '[[number]]' => $numbers === true && self::_number( $found['text'] ) === true ? self::$html['table-number'] : '', '[[cell]]' => $found['html'] ] );
				}

				if( $head === true && $at === 0 )
					$top = str_replace( '[[cells]]', $cells, self::$html['table-head'] );
				else
					$lines .= str_replace( '[[cells]]', $cells, self::$html['table-line'] );
			}

			// The rows the children draw follow those of the text, and the state tells each of them how many rows stand above it. A table that stands in a table gives the state back
			$children = (array) ( $context['children'] ?? [] );
			unset( $context['children'] );
			$held = $appData[self::TABLE] ?? null;
			$appData[self::TABLE] = [ 'head' => $head, 'rowhead' => $rowhead, 'numbers' => $numbers, 'rows' => count( $rows ), 'column' => 0, 'top' => '' ];

			foreach( $children as $at => $node )
				if( is_array( $node ) === true && isset( $node['n'] ) === true )
					$lines .= \Nino\Components::render( $appData, [ $at => $node ], $context );

			// The head a child drew is the head where the text has none: the first row of all
			$top = $top !== '' ? $top : (string) $appData[self::TABLE]['top'];

			if( $held === null )
				unset( $appData[self::TABLE] );
			else
				$appData[self::TABLE] = $held;

			if( $lines === '' && $top === '' )
				return '';

			// The register hands the caption over escaped but leaves a bracket as it is: written as an entity it is text wherever the page goes on
			$caption = str_replace( [ '[', ']' ], [ '&#91;', '&#93;' ], trim( (string) $args['caption'] ) );
			$word = $caption === '' ? self::_featureWord( $appData, 'table/label' ) : '';
			$id = 'table-'. (string) ( $appData[self::COUNT]['table'] = (int) ( $appData[self::COUNT]['table'] ?? 0 ) + 1 );

			return \Nino\Components::fill( $appData, 'table', $args, $lines, [
				'[[caption]]'	=> $caption === '' ? '' : strtr( self::$html['table-caption'], [ '[[id]]' => $id, '[[caption]]' => $caption ] ),
				'[[head]]'		=> $top,
				'[[name]]'		=> $caption === '' ? ( $word === '' ? '' : str_replace( '[[label]]', $word, self::$html['table-label'] ) ) : str_replace( '[[id]]', $id, self::$html['table-labelled'] ),
			] );
		}

		/**
		 *	The scope of the cell at a place of a table: col for a cell of the head row, row for a cell of the first column where that heads the rows, '' for a cell that heads nothing
		 *
		 *	@param		bool			$head					Whether the first row of the table is the head
		 *	@param		bool			$rowhead			Whether the first column heads the rows
		 *	@param		int				$row					The place of the row among the rows of the table, from 0
		 *	@param		int				$column				The place of the cell in its row, from 0
		 *
		 *	@return 	string
		 */
		private static function _scope( bool $head, bool $rowhead, int $row, int $column ): string {
			return $head === true && $row === 0 ? 'col' : ( $rowhead === true && $column === 0 ? 'row' : '' );
		}

		/**
		 *	Replace table-row: a row of the table it stands in, drawn from the cells it holds. A cell that draws nothing - a field the element has no value in, a text left empty -
		 *	stays a cell, so that the cells of a row keep their columns; a row of cells that all draw nothing is no row, and a cell that is no table-cell is not drawn. The first
		 *	row of the table, where its first row is the head, is given to the table as the head and not drawn here - so a head that is the first round of a loop is no row for a filter to hide. Anywhere but in a table it is nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			''
		 *	@param		array			$context			The place the call stands in, with the children
		 *
		 *	@return 	string
		 */
		public static function componentTableRow( array &$appData, array $args, string $content, array $context ): string {

			if( isset( $appData[self::TABLE] ) === false )
				return '';

			$state = (array) $appData[self::TABLE];
			$row = (int) $state['rows'];
			$children = (array) ( $context['children'] ?? [] );
			unset( $context['children'] );
			$cells = '';
			$column = 0;
			$has = false;

			foreach( $children as $at => $node ) {

				if( is_array( $node ) === false || ( $node['n'] ?? '' ) !== 'table-cell' )
					continue;

				$appData[self::TABLE]['column'] = $column;
				$html = \Nino\Components::render( $appData, [ $at => $node ], $context );
				$has = $has === true || $html !== '';
				$scope = self::_scope( $state['head'] === true, $state['rowhead'] === true, $row, $column );

				if( $html === '' )
					$html = $scope === '' ? strtr( self::$html['table-td'], [ '[[number]]' => '', '[[cell]]' => '' ] ) : strtr( self::$html['table-th'], [ '[[scope]]' => $scope, '[[cell]]' => '' ] );

				$cells .= $html;
				$column++;
			}

			if( $has === false )
				return '';

			$appData[self::TABLE]['rows'] = $row + 1;
			$line = \Nino\Components::fill( $appData, 'table-row', $args, $cells, [] );

			if( $state['head'] !== true || $row !== 0 )
				return $line;

			$appData[self::TABLE]['top'] = str_replace( '[[row]]', $line, self::$html['table-thead'] );

			return '';
		}

		/**
		 *	Replace table-cell: one cell of a row - a th with a scope where it is in the head row or the first column of a table that heads its rows, a td otherwise. Its text
		 *	is the fixed text of the call or the field of the element a loop draws it for (.price), the field written by the format `as` names, and a cell that is only a
		 *	number is set to the right where its table says so. A field the element has no value in is no value: the row draws the cell empty. Anywhere but in a row it is nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			''
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		public static function componentTableCell( array &$appData, array $args, string $content, array $context ): string {

			if( isset( $appData[self::TABLE] ) === false || ( $context['place'] ?? '' ) !== 'table-row' )
				return '';

			$state = (array) $appData[self::TABLE];
			$scope = self::_scope( $state['head'] === true, $state['rowhead'] === true, (int) $state['rows'], (int) $state['column'] );
			$value = (string) $args['value'];
			$lang = (string) $args['lang'];
			$element = $context['element'] ?? null;

			// A field is read as the element stores it and written in the language of the page by the format of the call; what a format cannot read stays as it is
			if( is_array( $element ) === true && preg_match( '/^\.(?!id$|uri$|slug$)([A-Za-z][A-Za-z0-9_-]*)$/D', (string) $args['source'], $found ) === 1 && isset( $element['model'][$found[1]] ) === true ) {

				$name = $found[1];

				if( $value !== '' && $args['as'] !== '' && is_scalar( $element['element'][$name] ?? null ) === true ) {

					$formatted = \Nino\Format::apply( $appData, $args['as'], $element['element'][$name] );

					if( $formatted !== null )
						$value = \Nino\Components::escape( $formatted );
				}

				// The element says for each field which language its text is from: only that field is written with a lang
				$tag = is_array( $element['element']['.langs'] ?? null ) === true ? $element['element']['.langs'][$name] ?? '' : '';

				if( $lang === '' && is_string( $tag ) === true && $tag !== '' )
					$lang = ' lang="'. \Nino\Components::escape( $tag ). '"';
			}

			// A bracket is an entity, as in the cells of a text: the answer of a renderer is read once, and a text a page holds is no call
			$written = str_replace( [ '[', ']' ], [ '&#91;', '&#93;' ], $value );
			$tokens = [ '[[tag]]' => $scope === '' ? 'td' : 'th', '[[scope]]' => $scope === '' ? '' : str_replace( '[[scope]]', $scope, self::$html['table-scope'] ), '[[lang]]' => $lang ];

			// The text of the cell stands in the tokens only where it changed, so that a preview of the text of the call finds it where the register put it
			if( $written !== $args['value'] )
				$tokens['[[value]]'] = $written;

			if( $scope === '' && $state['numbers'] === true && self::_number( trim( html_entity_decode( strip_tags( $written ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) === true )
				$args['class'] .= self::$html['table-number'];

			return \Nino\Components::fill( $appData, 'table-cell', $args, '', $tokens );
		}

		/**
		 *	The options of the attribute as of a cell: the formatters of the kernel, by name
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$attribute
		 *
		 *	@return 	array										value => label
		 */
		public static function formats( array &$appData, string $attribute ): array {
			return \Nino\Format::options( $appData, $attribute );
		}

		/**
		 *	One word of the feature, written for html: the text <the words of the feature><name>, in the language of the page; ''
		 *	where the project has none (it has not applied the contents of the feature anew). The word of a table without a caption
		 *	is one of them, and so are the three of the filter: a box with an empty name is worse than one with none
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$name					The part and the name of the key below the words of the feature
		 *
		 *	@return 	string										Written for html
		 */
		private static function _featureWord( array &$appData, string $name ): string {
			return self::_text( html_entity_decode( (string) ( \Nino\Html::resolveTextfill( $appData, \Nino\Features::textRoot( $appData, 'basis' ). $name ) ?? '' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		}

		/**
		 *	Replace accordion: its children drawn once, one by one, in the state that tells each entry the name every entry of this accordion shares -
		 *	accordion-<n>, n the count of the request, so that one page has one name for each accordion on every request and the cache of a page is no harm -
		 *	and whether the accordion opens its first entry. The name is what lets the browser keep one entry open (the attribute name of details); it is none
		 *	where single is off. The entry takes its number from that state, not from its place among the children: an entry that a loop draws for each of its
		 *	elements counts like an entry that is written, and a child that is no entry takes no number. Each child keeps its own position in the tree, which is
		 *	what a preview follows
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			''
		 *	@param		array			$context			The place the call stands in, with the children
		 *
		 *	@return 	string
		 */
		public static function componentAccordion( array &$appData, array $args, string $content, array $context ): string {

			$count = $appData[self::COUNT]['accordion'] = (int) ( $appData[self::COUNT]['accordion'] ?? 0 ) + 1;
			$children = (array) ( $context['children'] ?? [] );
			unset( $context['children'] );

			// The mark of a collection-filter around stays in the context: a loop in the accordion wraps each round, and its entries stay details that
			// share their name across the wrappers, so the filter shows and hides them (measured in Chromium). A slider and tabs take the mark away
			// with Elements::markContext(), as their scripts need the rounds as direct children
			// An accordion in an entry of another one has a state of its own, with its own count of entries, and gives the state back when it is drawn
			$held = $appData[self::ACCORDION] ?? null;
			$appData[self::ACCORDION] = [ 'name' => $args['single'] === '1' ? 'accordion-'. (string) $count : '', 'first' => $args['open'] === 'first', 'entries' => 0 ];
			$drawn = '';

			foreach( $children as $at => $node )
				$drawn .= \Nino\Components::render( $appData, [ $at => $node ], $context );

			if( $held === null )
				unset( $appData[self::ACCORDION] );
			else
				$appData[self::ACCORDION] = $held;

			return \Nino\Components::fill( $appData, 'accordion', $args, $drawn, [] );
		}

		/**
		 *	Replace accordion-item: a details whose summary holds the title in its heading, and the name its accordion handed it. It counts itself in the state of
		 *	its accordion - drawn where it is written or as a round of a loop - and is open where it is the first entry and the accordion opens the first
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			What the children drew
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		public static function componentAccordionItem( array &$appData, array $args, string $content, array $context ): string {

			$held = (array) ( $appData[self::ACCORDION] ?? [] );
			$name = is_string( $held['name'] ?? null ) === true ? $held['name'] : '';
			$number = (int) ( $held['entries'] ?? 0 ) + 1;

			if( isset( $appData[self::ACCORDION] ) === true )
				$appData[self::ACCORDION]['entries'] = $number;

			return \Nino\Components::fill( $appData, 'accordion-item', $args, $content, [
				'[[name]]'	=> $name === '' ? '' : str_replace( '[[name]]', $name, self::$html['name'] ),
				'[[open]]'	=> $number === 1 && ( $held['first'] ?? false ) === true ? self::$html['open'] : '',
			] );
		}

		/**
		 *	Replace collection: its children once for each element of the type, one after the other where the call stands. Nothing is
		 *	drawn around them, so that a column stands in the row it was written in; where a component above marks a field, each
		 *	round is in a box of its own that the style takes out of the layout - in a table, the rows of the round carry the mark themselves, since a box is no html between rows. A call with
		 *	no round is the text of its empty attribute, or nothing - nothing in a table, which holds no paragraph
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			''
		 *	@param		array			$context			The place the call stands in, with the children
		 *
		 *	@return 	string
		 */
		public static function componentCollection( array &$appData, array $args, string $content, array $context ): string {

			$rounds = \Nino\Modules\Elements::loop( $appData, '', $args, (array) $context['children'], $context );

			// What a table holds is rows: a paragraph or a box between them is no html there
			$inTable = isset( $appData[self::TABLE] ) === true;

			if( $rounds === [] )
				return $inTable === true ? '' : self::_empty( $args );

			$html = '';

			foreach( $rounds as $round ) {

				if( $round['mark'] === null )
					$html .= $round['html'];
				// A row is marked for a filter by an attribute of its own: the rounds of a table hold nothing but rows, each of which opens as the template of table-row writes it, with its classes after the
				// start of the attribute class (a text of a cell is escaped, so that no cell holds an opening of a row)
				elseif( $inTable === true )
					$html .= str_replace( str_replace( '[[class]]', '', self::$html['table-open'] ), strtr( self::$html['table-mark'], [ '[[value]]' => $round['mark'], '[[class]]' => '' ] ), $round['html'] );
				else
					$html .= strtr( self::$html['item'], [ '[[value]]' => $round['mark'], '[[content]]' => $round['html'] ] );
			}

			return $html;
		}

		/**
		 *	What stands where a loop has no element: the text of the call, if it has one
		 *
		 *	@param		array			$args					What the renderer was handed
		 *
		 *	@return 	string
		 */
		private static function _empty( array $args ): string {

			$text = trim( (string) $args['empty'] );

			return $text === '' ? '' : str_replace( '[[text]]', $text, self::$html['empty'] );
		}

		/**
		 *	The attribute that marks a row of a list for the filter
		 *
		 *	@param		string|null	$value				null where no filter asks
		 *
		 *	@return 	string
		 */
		private static function _marked( ?string $value ): string {
			return $value === null ? '' : str_replace( '[[value]]', $value, self::$html['value'] );
		}

		/**
		 *	The values of the filtered field in the order of the buttons: the order the kernel sorts a field in, in the language
		 *	of the page - with intl an umlaut stands with its letter, a number is a number -, once for each value. The script
		 *	reads it, since the browser knows no order of the kernel's
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$seen					The values as the loop of the kernel marked them, escaped, one for each row
		 *
		 *	@return 	string										A list in json, written for an attribute
		 */
		private static function _order( array &$appData, array $seen ): string {

			$rows = [];

			foreach( $seen as $value ) {

				$text = html_entity_decode( (string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
				$rows[$text] = [ 'value' => $text ];
			}

			$sorted = \Nino\Elements::sortElements( array_values( $rows ), 'value', \Nino\Elements::sortLocale( $appData, '' ) );
			$order = json_encode( array_column( $sorted, 'value' ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

			return str_replace( '[', '&#91;', \Nino\Components::escape( $order === false ? '[]' : $order ) );
		}

		/**
		 *	Replace collection-list: a list with one row for each element, the children of the call in it. The marker of the
		 *	row is a look: a check, a number or none
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			''
		 *	@param		array			$context			The place the call stands in, with the children
		 *
		 *	@return 	string
		 */
		public static function componentCollectionList( array &$appData, array $args, string $content, array $context ): string {

			$rows = '';

			foreach( \Nino\Modules\Elements::loop( $appData, '', $args, (array) $context['children'], $context ) as $round )
				$rows .= strtr( self::$html['row'], [ '[[lang]]' => $round['lang'] === '' ? '' : str_replace( '[[lang]]', \Nino\Components::escape( $round['lang'] ), self::$html['lang'] ), '[[value]]' => self::_marked( $round['mark'] ), '[[content]]' => $round['html'] ] );

			if( $rows === '' )
				return self::_empty( $args );

			return \Nino\Components::fill( $appData, 'collection-list', $args, $rows, [ '[[tag]]' => $args['look'] === 'numbered' ? 'ol' : 'ul' ] );
		}

		/**
		 *	Replace collection-filter: what it holds, in a box that the script of the feature turns into a filter. The
		 *	loops below it mark each of their rows with the value of the field and the script makes a button for each
		 *	value. The call is drawn alone - what it holds, nothing around it - where it names no field or where the words
		 *	of the buttons are missing, since a button with no name is worse than none
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			''
		 *	@param		array			$context			The place the call stands in, with the children
		 *
		 *	@return 	string
		 */
		public static function componentCollectionFilter( array &$appData, array $args, string $content, array $context ): string {

			$field = preg_match( '/^\.?([A-Za-z][A-Za-z0-9_-]{0,63})$/D', html_entity_decode( $args['by'], ENT_QUOTES | ENT_HTML5, 'UTF-8' ), $found ) === 1 ? $found[1] : '';

			// The loops below ask this filter and no other one: what an outer filter asked stays with the loops it holds
			$round = \Nino\Modules\Elements::markContext( $context, $field );

			// The values of the field that the loops below mark, for the order of the buttons
			$marked = \Nino\Modules\Elements::drawMarked( $appData, (array) $context['children'], $round );
			$drawn = $marked['html'];
			$seen = $marked['seen'];

			// Nothing to filter
			if( $drawn === '' )
				return '';

			$args['all'] = $args['all'] !== '' ? $args['all'] : self::_featureWord( $appData, 'filter/all' );
			$shown = self::_featureWord( $appData, 'filter/shown' );
			$label = self::_featureWord( $appData, 'filter/label' );

			if( $field === '' || $args['all'] === '' || $shown === '' || $label === '' )
				return $drawn;

			return \Nino\Components::fill( $appData, 'collection-filter', $args, $drawn, [ '[[shown]]' => $shown, '[[label]]' => $label, '[[order]]' => self::_order( $appData, $seen ) ] );
		}
	}
}

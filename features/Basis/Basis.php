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
	 *										of the sixteen components that compute (a picture looked up, the entries of a menu, a link
	 *										that is none, a text that is cleaned, the name that ties the entries of an accordion together, an icon read from a file) and the options of the attributes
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
			'language'		=> ' aria-current="true"',
			'open'				=> ' open',
			'name'				=> ' name="[[name]]"',
			'legal'				=> '<ul class="footer-legal-pages">[[entries]]</ul>',
			'locales'			=> '<ul class="footer-legal-locales">[[entries]]</ul>',
			'locale'			=> '<li><a href="[[href]]" lang="[[lang]]" hreflang="[[lang]]"[[current]]>[[name]]</a></li>',
			'figcaption'	=> '<figcaption class="image-caption">[[caption]]</figcaption>',
			'by'					=> '<figcaption class="quote-by">[[image]]<span class="quote-by-name">[[name]]</span>[[role]]</figcaption>',
			'by-image'		=> '<img class="quote-by-image" src="[[src]]"[[size]] alt="" loading="lazy" decoding="async">',
			'by-role'			=> '<span class="quote-by-role">[[role]]</span>',
			'item'				=> '<div class="collection-item" data-collection-value="[[value]]">[[content]]</div>',
			'empty'				=> '<p class="collection-empty">[[text]]</p>',
		];

		// Where the log has been told that a picture is a link with no name: once for each picture of the request
		private const string NOTICED = './nino/basis/noticed';

		// The count of the components of one kind a request has drawn, for the names a group of them makes up for itself (the same key a menu and a set of tabs count by), and the state an accordion
		// keeps for the entries it draws (name, whether it opens the first, the count of entries so far): the register draws the children of a component before the component, so an entry cannot ask its accordion for it
		private const string COUNT = './nino/components/count';
		private const string ACCORDION = './nino/basis/accordion';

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
		 *	one - the languages, as the modules of the kernel list them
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
			$languages = '';
			$entries = class_exists( Localepicker::class ) === true ? Localepicker::entries( $appData ) : [];

			if( count( $entries ) > 1 )
				foreach( $entries as $entry )
					$languages .= strtr( self::$html['locale'], [
						'[[href]]'		=> self::_text( $entry['href'] ),
						'[[lang]]'		=> self::_text( $entry['lang'] ),
						'[[current]]'	=> $entry['current'] === true ? self::$html['language'] : '',
						'[[name]]'		=> self::_text( $entry['name'] ),
					] );

			return \Nino\Components::fill( $appData, 'footer-legal', $args, $content, [
				'[[legal]]'		=> $legal === '' ? '' : str_replace( '[[entries]]', $legal, self::$html['legal'] ),
				'[[locales]]'	=> $languages === '' ? '' : str_replace( '[[entries]]', $languages, self::$html['locales'] ),
			] );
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

			return \Nino\Components::fill( $appData, 'button', $args, $content, [ '[[tag]]' => $link === '' ? 'span' : 'a', '[[link]]' => $link ] );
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

			$name = isset( self::ICONS[$args['name']] ) === true ? $args['name'] : self::ICON;
			$svg = \Nino\Filesystem::getFileContent( $appData, self::ICONS_DIR. '/'. $name. '.svg', '' );
			$svg = is_string( $svg ) === true ? trim( $svg ) : '';

			if( str_starts_with( $svg, '<svg' ) === false )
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
		 *	round is in a box of its own that the style takes out of the layout. A call with no round is the text of its empty
		 *	attribute, or nothing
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

			if( $rounds === [] ) {

				$text = trim( (string) $args['empty'] );

				return $text === '' ? '' : str_replace( '[[text]]', $text, self::$html['empty'] );
			}

			$html = '';

			foreach( $rounds as $round )
				$html .= $round['mark'] === null ? $round['html'] : strtr( self::$html['item'], [ '[[value]]' => $round['mark'], '[[content]]' => $round['html'] ] );

			return $html;
		}
	}
}

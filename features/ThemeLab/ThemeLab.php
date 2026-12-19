<?php
declare(strict_types=1);
/**
 *	Nino									A compact filesystembased php framework
 *	Modules\ThemeLab			see _nino/Nino/Modules/Modules.php for the
 *												package-level docblock
 *
 *	@package							Dape/Nino
 *	@author								David Perchermeier <mail@dape.io>
 *	@link									https://github.com/dapeio/nino
 */
namespace Nino\Modules {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	ThemeLab					The workshop at the working theme: a work surface with the website beside it, drawn with the changes of the lab that are not saved yet
	 *
	 *										The lab holds one draft of the kind KIND: the text files that differ from the working theme and the stamp of the working theme they were made on - Theme lays
	 *										them over the files of the working theme when a request carries the token of the draft (Theme::draftFor()), and draws the stylesheet and the looks from the result.
	 *										A visitor and an account without the right of the lab are never given a draft; a draft that is made on another stamp than the stamp of the working theme draws the
	 *										working theme. The draft is written by the panel (ThemeLab\Admin) and kept by the kernel (\Nino\Preview), and nothing of it is written to the working theme.
	 *
	 *										The area Styles is the looks of the components: the looks a component has of its own in the schema (read, never changed), the looks the working theme adds - a file
	 *										parts/<group>/looks/<component>.<look>.css and its entry in the part.json of the group - and the look that is drawn where a call names none (standard). looks() gives
	 *										them to the screen, problem() holds what the screen writes of them - an entry of looks, a standard, the css of a look - to what the lab takes, and remove() makes the
	 *										files of a look that is taken away. What the pages name of a look is Theme::uses() (the answer of the Builder), and a look that a page names is taken away by a hard change.
										The page is a group of this list as well, with one component, page: its looks are looks.page.<look> and standard.page in parts/page/part.json - with hidden, which only a look of the page has - and a css file each,
										parts/page/looks/page.<look>.css, held to the rule of a look of the page (pageLookCss()); they are saved, taken away and taken from a theme as the looks of a component are.
	 *
	 *										A component has additions beside its looks: the words of \Nino\Components::MODS that the working theme gives token values in the key mods of its part.json (mods.<component>.<word>.tokens, no label, no css).
	 *										looks() gives them with the axes for each component - the lab offers all but the words an attribute of the component says already (ATTRIBUTE_MODS) - and problem() holds what the screen writes of them
	 *										to what the lab takes: a word of the kernel, an axis the lab offers, no word that is a look of the component as well, tokens that are held as the tokens of a look are.
	 *
	 *										The area Parts is the part of each group of the register: where it came from (the source of its part.json, none for a part of the theme's own), its contract,
	 *										whether it applies or rests - the report of the compiler, with the register of the project for a group whose feature is off - and its css (part.css), which the rule of the kernel for a
	 *										part holds with the components of the group. partList() gives them to the screen, partCssProblem() holds the css of a part to what the lab takes, and partRemoval() makes the
	 *										files that take the whole part away: the group draws the standard part of its feature then, and the part of the page is no part to take away. A group the working theme has no part of is listed as drawing
	 *										the standard part; css saved for it makes the part, with its contract (emptied()).
	 *
	 *										Taking from a theme is offered in both areas: sources() names the themes there are to take from - the delivered one, the installed ones and the own ones, never the working
	 *										theme - and sourceParts() what one of them has to take, in words: for each group its contract, its values, its css and its looks. takePath() makes the path of what is
	 *										asked for - a part by its group, a look by its group, component and word, never a path the screen wrote - and partWord() cuts the compiler's word for the part that was
	 *										touched. What is taken is Theme::take()'s: a copy with its source, a part hard and a look soft. The lab saves no source: a part.json that a save brings keeps the
	 *										source of the working theme's part and of each of its looks, and says no other (problem())
	 *
	 *										The area Blocks is the blocks of the working theme: the folders of blocks/ of it, by side, each with its category, how many templates name it (uses(), the answer of the Builder's finder
	 *										- nobody answering is unknown, not none) and the hint where it hides the block of a feature that has its key (Sheet::listed()). A block is made, changed in the editor of the
	 *										Builder, renamed and taken away through Theme alone; the sheet of the editor is Sheet's, and the page that draws a block alone is the lab's own (alone()), a draft of the kind
	 *										BLOCK. The looks that the blocks of the working theme name count for the finder of the looks: a look that such a block names is named, and taking it away is a hard change.
	 *
	 *										The area has a window over it, the Block pool (BlockPool), which the button Import of the bar opens and which has no address of its own: the blocks of every source there is to import from - the pool of the project and each theme - in one
	 *										list (theme-lab/pool-list), each form as a live tile whose picture is the page of the website with the block alone on it (theme-lab/pool-tile, a draft of the kind TILE, drawn in the stylesheet of
	 *										the working theme without the scripts of the site) and imported into the working theme with a click (theme-lab/pool-take: Theme::take() for a theme, Theme::takeFolder() for the pool).
	 *										The own pool is written from the panel: a block of the working theme is copied into it (theme-lab/pool-copy, asked first where the key is held or the block names looks no schema has), any tile is duplicated
	 *										into it under a free key (theme-lab/pool-duplicate), a block of it is deleted (theme-lab/pool-remove) and the whole pool is one file (theme-lab/pool-download). Each block passes \Nino\Blocks::validate().
	 *
	 *										The demo of a group of components - the piece of a page its groups/<group>/demo.tpl brings - is a page of the lab's own: a request for the start page that holds the
	 *										draft of the lab and says nino-demo=<group> is answered with a page that holds the demo, drawn with the bundle of the draft. A request that is not the lab's has
	 *										the start page as it is. The feature registers no stylesheet and no script for the website and writes no file of the project: where it is switched off the website
	 *										is as it was
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class ThemeLab {

		// The right to work in the panel and through its actions, which no role gets by itself, and the kind of the draft of the preview: { files: path => bytes, the text files
		// that differ from the working theme, stamp: the stamp of the working theme they were made on }
		public const string PERM = '/_admin/theme-lab/manage';
		public const string KIND = 'theme-lab';

		// The key of this feature, which is the theme a block of the pool says it comes from
		public const string KEY = 'theme-lab';

		// The kind of the draft of a block that is worked on in the editor of the Builder: the page that draws it alone is alone(). Theme draws the stylesheet of the working theme with it
		// (Theme::draftFor()), the draft holds no changed file of the theme
		public const string BLOCK = 'theme-lab-block';

		// The kind of the draft of the tile of a block of the pool (ThemeLab\BlockPool): the block alone on a page of the website - a header at the top, a footer at the foot - drawn in the stylesheet
		// of the working theme, without the scripts of the site; the draft is the one of a block, with its side and no hint. It is also the kind of the draft of the tile of an entry of the look pool
		// (ThemeLab\LookPool): the demo of a group - the group is in the draft - drawn in the working theme with the look, also without the scripts. The tiles of both share the drafts a session holds
		// (BlockPool::TILES)
		public const string TILE = 'theme-lab-tile';

		// The word of the query that asks for the demo of a group, and the folder of the page that draws it
		public const string DEMO = 'nino-demo';
		public const string TEMPLATES = '/features/ThemeLab/templates';

		// The most pages the preview offers, and the feature whose pages come last in the list
		public const int PAGES = 60;
		private const string PORTAL = 'crm-portal';

		// The name of the part of the page: its tokens are the kernel's, and it is no group of the register
		public const string PAGE = 'page';

		// The two files of the working theme besides its parts that the screen writes: the free css and the details; the picture is no draft, it is a file that is sent
		public const string CSS = 'theme.css';
		public const string INFO = 'theme.json';
		public const string PICTURE = 'preview.webp';

		// What the details of a theme are - the keys of theme.json the screen changes; the key and the source are the working theme's and the screen never changes them
		private const array DETAILS = [ 'name', 'description', 'version', 'license', 'brand' ];
		private const array KEPT = [ 'key', 'source', 'frames' ];

		// The most findings of the rule for a css that an answer names
		public const int FINDINGS = 100;

		// The most looks of its own a component has in one part, as \Nino\Packages holds a part to it - which is the authority: a ninth look is refused by its check - and the most
		// bytes the label of a look has in a language, which the register of the components holds a label to (it leaves a longer one out when it draws the list)
		public const int LOOKS = 8;
		public const int LABEL = 200;

		// The most templates an answer names for a look, and the most it says of the ones that name a look
		public const int NAMED = 20;

		// The most sources and the most looks of a source that the dialog of taking offers
		public const int SOURCES = 500;

		// The path of the css of a look in the working theme: group, component, look
		private const string LOOK_FILE = '#^parts/([a-z][a-z0-9]*(?:-[a-z0-9]+)*)/looks/([a-z][a-z0-9]*(?:-[a-z0-9]+)*)\.([a-z][a-z0-9]*(?:-[a-z0-9]+)*)\.css$#D';

		// The path of the css of a part in the working theme: its group
		private const string PART_FILE = '#^parts/([a-z][a-z0-9]*(?:-[a-z0-9]+)*)/part\.css$#D';

		// The most tokens of a part that an answer says the compiler left out
		public const int DROPPED = 20;

		// What the screen changes of a part: the keys of its part.json that are not the contract and the source
		private const array PART_EDITS = [ 'tokens', 'looks', 'standard', 'mods' ];

		// The words of the additions (\Nino\Components::MODS) that an attribute of a component says already: component => [ word => the attribute ]. Where an attribute says the word there is no addition of it (a call that
		// names both would set one thing twice), so the lab offers no such word for the component and refuses to make one; an addition the theme has of such a word is shown and may be changed and taken away. The axis stays
		// offered for the words the attribute does not say. Measured at the options of the attributes in the schemas, word by word: the name of an attribute is no rule - size is the width of section-col and footer-col and the
		// height of spacer, none of which is the axis size, and the height of a wrap (a share of the screen) and the ground of a section (the surface behind it) are none of the words of density and colour - so only what is the same thing is here
		public const array ATTRIBUTE_MODS = [
			// size: the options s, m, l (xl) of size are small and large of the axis; social has small and large among its options
			'button'				=> [ 'small' => 'size', 'large' => 'size', 'quiet' => 'tone' ],
			'icon'					=> [ 'small' => 'size', 'large' => 'size' ],
			'section-title'	=> [ 'small' => 'size', 'large' => 'size' ],
			'text'					=> [ 'small' => 'size', 'large' => 'size' ],
			'social'				=> [ 'small' => 'size', 'large' => 'size' ],
			// density: the padding of a column and the gap of a row and of a slider are the room that dense and airy say; slim and tall are heights and are not said
			'section-col'		=> [ 'dense' => 'pad', 'airy' => 'pad', 'center' => 'align' ],
			'section-row'		=> [ 'dense' => 'gap', 'airy' => 'gap', 'center' => 'halign', 'spread' => 'halign' ],
			'slider'				=> [ 'dense' => 'gap', 'airy' => 'gap' ],
			// layout: the options center of align, and center and between (spread) of halign, are those words; stacked is no option of any of them, and the columns of a gallery are the word columns
			'button-group'	=> [ 'center' => 'align' ],
			'gallery'				=> [ 'columns' => 'columns' ],
		];

		// The group whose demo the request names, '' for none, whether the demo is drawn without the scripts of the site (the tile of a look), and whether it is drawn as a page of the site (the tile of a look of the page)
		private static string $_demo = '';
		private static bool $_bare = false;
		private static bool $_page = false;

		/**
		 *	Says the kind and the right of the draft to Theme, watches the first stage of a request for a demo and answers the hooks of the Builder for the blocks that are kept and offered
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			self::$_demo = '';
			self::$_bare = false;
			self::$_page = false;

			\Nino\Modules\Theme::draftFor( $appData, self::KIND, self::PERM, true );
			\Nino\Modules\Theme::draftFor( $appData, self::BLOCK, self::PERM, true );
			\Nino\Modules\Theme::draftFor( $appData, self::TILE, self::PERM, true );

			if( in_array( [ self::class, 'request' ], \Nino\Callbacks::registered( $appData, '/nino/http/request' ), true ) === false )
				\Nino\Callbacks::registerCallback( $appData, '/nino/http/request', [ self::class, 'request' ] );

			// The Builder shows "Save as block" where somebody answers this hook, and the lab keeps the block in the working theme
			if( in_array( [ \Nino\Modules\ThemeLab\Keep::class, 'listen' ], \Nino\Callbacks::registered( $appData, \Nino\Modules\Builder::KEEP ), true ) === false )
				\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Builder::KEEP, [ \Nino\Modules\ThemeLab\Keep::class, 'listen' ] );

			// The dialog "Insert block" of a page offers the blocks of the project and of the working theme where somebody answers this hook: the lab takes the blocks of the features out of it on a theme website
			if( in_array( [ \Nino\Modules\ThemeLab\Offer::class, 'listen' ], \Nino\Callbacks::registered( $appData, \Nino\Modules\Builder::OFFER ), true ) === false )
				\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Builder::OFFER, [ \Nino\Modules\ThemeLab\Offer::class, 'listen' ] );

			// The Builder shows the way from the header or the footer of a page to the form in the lab where somebody answers this hook
			if( in_array( [ self::class, 'form' ], \Nino\Callbacks::registered( $appData, \Nino\Modules\Builder::FORM ), true ) === false )
				\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Builder::FORM, [ self::class, 'form' ] );
		}

		/**
		 *	The listener of the hook of the Builder for the place of a form: for an account that holds the right of the lab, on a theme website, the panel of the lab and the address of the form
		 *	of a block of the working theme - its blocks, the key, the variant. With no block it says only that the lab is there
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$event				(reference) 'block', 'variant' and 'open', which is set to [ 'panel' => string, 'parts' => list ] where the lab has the form
		 *
		 *	@return 	void
		 */
		public static function form( array &$appData, array &$event ): void {

			if( \Nino\Modules\Theme::working( $appData ) === false || \Nino\Auth::checkPermission( $appData, self::PERM ) === false )
				return;

			$block = is_string( $event['block'] ?? null ) === true ? $event['block'] : '';
			$variant = is_string( $event['variant'] ?? null ) === true ? $event['variant'] : '';

			if( $block === '' ) {
				$event['open'] = [ 'panel' => 'theme-lab', 'parts' => [] ];
				return;
			}

			if( ( \Nino\Blocks::all( $appData )[$block]['origin'] ?? '' ) !== 'theme' || preg_match( '#^[a-z0-9][a-z0-9-]*$#D', $variant ) !== ( $variant === '' ? 0 : 1 ) )
				return;

			$event['open'] = [ 'panel' => 'theme-lab', 'parts' => $variant === '' ? [ 'blocks', $block ] : [ 'blocks', $block, $variant ] ];
		}

		/**
		 *	The panels of this feature
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											The classes of the panels
		 */
		public static function adminPanels( array &$appData ): array {
			return [ \Nino\Modules\ThemeLab\Admin::class ];
		}

		/**
		 *	The first stage of a request: does it ask for the demo of a group, and may it have it. Only a request that holds the draft of the lab - the token of this session, of the
		 *	account that is signed in and holds the right of the lab - is answered with a demo, and only for the name of a group that the register has with a demo: the text of the demo
		 *	is the register's and nothing of the request ever is. The draft of a tile (TILE) that names a group - the tile of a look of the look pool - is answered with the demo of that group as well,
		 *	the group being the one the draft holds. Where the draft says that its look is one of the page, the demo is drawn as a page of the site, with the look of the page at its <html>
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *
		 *	@return 	void
		 */
		public static function request( array &$appData, array &$request ): void {

			self::$_demo = '';
			self::$_bare = false;
			self::$_page = false;

			// The draft of a block that is worked on: drawn alone, where the session holds it and the account still has the right
			if( isset( $request['/nino/http/request']['query'][\Nino\Preview::QUERY] ) === true && ( $held = \Nino\Preview::held( $appData, $request, self::BLOCK, self::PERM ) ) !== null ) {
				self::alone( $appData, $request, $held['data'] );
				return;
			}

			$tile = null;

			// The tile of a block of the pool: the same page, as a picture - the scripts of the site do not run in it
			if( isset( $request['/nino/http/request']['query'][\Nino\Preview::QUERY] ) === true && ( $held = \Nino\Preview::held( $appData, $request, self::TILE, self::PERM ) ) !== null ) {

				if( is_string( $held['data']['demo'] ?? null ) === false ) {
					self::alone( $appData, $request, $held['data'], false );
					return;
				}

				// The tile of a look of the look pool is the demo of a group, drawn in the draft, as a picture - without the scripts. The group is the draft's: the server wrote it there, and the request never names one
				$tile = $held['data']['demo'];
			}

			$demo = $tile ?? $request['/nino/http/request']['query'][self::DEMO] ?? null;

			if( is_string( $demo ) === false || strlen( $demo ) > \Nino\Components::NAME_LENGTH || preg_match( \Nino\Components::NAME, $demo ) !== 1
				|| ( \Nino\Components::groups( $appData )[$demo]['demo'] ?? '' ) === '' || ( $tile === null && \Nino\Preview::held( $appData, $request, self::KIND, self::PERM ) === null ) )
				return;

			self::$_demo = $demo;
			self::$_bare = $tile !== null;
			self::$_page = $tile !== null && ( $held['data']['page'] ?? false ) === true;

			if( in_array( [ self::class, 'demo' ], \Nino\Callbacks::registered( $appData, '/nino/http/response' ), true ) === false )
				\Nino\Callbacks::registerCallback( $appData, '/nino/http/response', [ self::class, 'demo' ] );
		}

		/**
		 *	The answer of a request that asks for the demo of a group: a page of its own in place of the start page. The header and the footer are drawn where a group is
		 *	one, the other groups in the main part. Drawn by the response like any page, so that the bundle is the one of the draft (Theme::previewCss()); not kept, and none for a
		 *	search engine
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *
		 *	@return 	void
		 */
		public static function demo( array &$appData, array &$request ): void {

			// The start address of the site and no other: a page of the preview is any page, the demo is the answer of one
			if( self::$_demo === '' || ( $request['/nino/http/request']['uri'] ?? '' ) !== '/' || ( $request['/nino/http/request']['method'] ?? '' ) !== 'GET' )
				return;

			$source = (string) ( \Nino\Components::groups( $appData )[self::$_demo]['demo'] ?? '' );
			$page = $source === '' ? '' : \Nino\Feature::template( $appData, self::TEMPLATES, 'demo' );

			if( $page === '' )
				return;

			$at = [ 'header' => '[[before]]', 'footer' => '[[after]]' ][self::$_demo] ?? '[[main]]';

			// The tile of a look of the page is a page of the site: the kernel writes the look of the page at the <html> and its ground at the <body> only for a page that has drawn its document
			if( self::$_page === true )
				\Nino\Components::pageDrawn( $appData );

			// One pass: what the demo holds is no template of this page. The tile of a look has no scripts: the texts for them and the script of the site are left out
			$request['/nino/http/response']['body'] = strtr( $page, [ '[[before]]' => $at === '[[before]]' ? $source : '', '[[main]]' => $at === '[[main]]' ? $source : '', '[[after]]' => $at === '[[after]]' ? $source : '', '[[hidden]]' => $at === '[[main]]' ? '' : ' hidden',
				'[[scripts]]' => self::$_bare === true ? '' : "[jstext]\n\t\t[assets /.cache/script.js]" ] );
			$request['/nino/http/response']['statusCode'] = 200;
			$request['/nino/http/response']['header'] = [ 'Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex' ] + (array) ( $request['/nino/http/response']['header'] ?? [] );
		}

		/**
		 *	The two halves of the page a sheet is drawn on: what comes before the block and what comes after it. For the block of a page the bare page of the tile; for the block of a header or a
		 *	footer a header stands over the page and a footer under it, as on the site, the page being a quiet place with the sentence of the sheet. The sentence is cleaned of tags, markup characters
		 *	and control characters, and what is left is written as text
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$draft				template, source, hint, side as the server wrote them
		 *
		 *	@return 	array|null								[ head, foot ]; null for a source that is no sheet of that root
		 */
		public static function sheetPage( array &$appData, array $draft ): ?array {

			if( is_string( $draft['source'] ?? null ) === false )
				return null;

			$side = in_array( $draft['side'] ?? '', [ 'header', 'footer' ], true ) === true ? (string) $draft['side'] : \Nino\Modules\Builder\Library::PAGE;

			if( \Nino\Modules\ThemeLab\Sheet::rootAt( $appData, \Nino\Modules\Builder\Tree::read( $appData, $draft['source'] ), $side ) === null )
				return null;

			[ $head, $foot ] = array_pad( explode( '[[block]]', \Nino\Feature::template( $appData, '/features/Builder/templates', 'tile' ), 2 ), 2, '' );

			if( $side === \Nino\Modules\Builder\Library::PAGE )
				return [ $head, $foot ];

			$hint = trim( mb_substr( (string) preg_replace( '/[\x00-\x1F\x7F<>&"\[\]]+/u', ' ', strip_tags( (string) ( $draft['hint'] ?? '' ) ) ), 0, 80, 'UTF-8' ) );
			$place = str_replace( '[[hint]]', htmlspecialchars( $hint, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ), rtrim( \Nino\Feature::template( $appData, self::TEMPLATES, 'frame-place' ) ) );
			// The page of the sheet has its own main: the one the tile draws round the block is taken away - the head ends with it and the foot begins with its end
			$open = '<'. 'main>';
			$close = '</'. 'main>';
			$top = str_ends_with( rtrim( $head ), $open ) === true ? substr( rtrim( $head ), 0, -strlen( $open ) ) : $head;
			$bottom = str_starts_with( ltrim( $foot ), $close ) === true ? substr( ltrim( $foot ), strlen( $close ) ) : $foot;

			return $side === 'header' ? [ $top, $place. $bottom ] : [ $top. $place, $bottom ];
		}

		/**
		 *	Draw the draft of a block alone: on the page of the Builder's tiles - the stylesheet of the site and a main - without the head and the foot of the site. The draft is the sheet - the
		 *	two calls of the frame and the block - and a draft that is anything else is not drawn. The sheet is drawn as it is - so that the marks the drawing leaves in the page have the places
		 *	of the tree of the sheet, which the editor finds its components by - and the two templates that the calls of the frame are, for this request, the two halves of the page: what comes
		 *	before the block and what comes after it. The right was checked where the draft was held
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *	@param		array			$draft				template, source, fills, slots, locale, hint, side as the server wrote them
		 *	@param		bool			$trace				Whether the page carries the trace the editor finds its components by; a tile is drawn without it, and without the scripts of the site
		 *
		 *	@return 	bool											Whether it was drawn
		 */
		public static function alone( array &$appData, array &$request, array $draft, bool $trace = true ): bool {

			$page = self::sheetPage( $appData, $draft );

			if( $page === null )
				return false;

			\Nino\Modules\Template::swap( $appData, \Nino\Modules\ThemeLab\Sheet::FRAMES[0], $page[0] );
			\Nino\Modules\Template::swap( $appData, \Nino\Modules\ThemeLab\Sheet::FRAMES[1], $page[1] );

			return \Nino\Modules\Builder::draw( $appData, $request, $draft, true, $trace );
		}

		/**
		 *	The pages of the site the preview may show: the paths of the routes that answer html, as the kernel lists them - the legal pages and the sign-in among them, whatever the
		 *	maintenance mode says of them. The pages of the client portal (the routes of the install unit of the feature crm-portal, where it is installed) come last, each marked
		 *	'portal' => true: they are drawn with the portal's own header and footer and use the parts of the theme only in part; where the list reaches PAGES, they are the ones that go
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											[ [ 'path' => ..., 'title' => ... ], ... ] at most PAGES, a page of the portal with 'portal' => true as well
		 */
		public static function pages( array &$appData ): array {

			$portal = [];
			$unit = \Nino\Features::get( $appData, self::PORTAL );

			if( $unit !== null )
				foreach( \Nino\Http::pages( (array) ( \Nino\Features::readUnitManifest( $unit['dir']. '/install' )['routes'] ?? [] ) ) as $page )
					$portal[$page['path']] = true;

			$pages = [];
			$last = [];

			foreach( \Nino\Http::pages( (array) ( $appData['/nino/http/routes'] ?? [] ) ) as $page )
				if( $page['html'] === true && $page['wildcard'] === false && $page['status'] < 400 && isset( $pages[$page['path']] ) === false && isset( $last[$page['path']] ) === false ) {

					$row = [ 'path' => $page['path'], 'title' => trim( \Nino\Html::renderTextfill( $appData, '/_nino/webpage'. $page['uri']. '/title' ) ) ];

					if( isset( $portal[$page['path']] ) === true )
						$last[$page['path']] = $row + [ 'portal' => true ];
					else
						$pages[$page['path']] = $row;
				}

			$pages = array_slice( array_values( $pages ), 0, self::PAGES );

			return array_merge( $pages, array_slice( array_values( $last ), 0, self::PAGES - count( $pages ) ) );
		}

		/**
		 *	The tokens the screen offers, in the order of the lists the kernel keeps: first the page, then each group of the project that has tokens - each with its components and
		 *	their tokens - and for each of them the part the working theme has (the bytes of its part.json, '' where it has none) and the contract a part of it that is new is made with.
		 *	Only what the project has: a group of a feature that is off is not in the register
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$locale				The language of the labels
		 *
		 *	@return 	array											[ [ 'group' => 'page' or a group, 'label' => its name, 'contract', 'part', 'components' => [ [ 'component', 'label', 'tokens' => [ token, ... ] ], ... ] ], ... ];
		 *																	a token is [ 'key' => as part.json names it, 'token' => the custom property, 'label', 'kind', 'default' => what it is without a theme, and 'min', 'max', 'step',
		 *																	'options' => [ [ word, label ], ... ], 'signed' where its kind has them; a token of the page that a feature brings has 'feature' => [ 'key', 'name' ] and, where the feature words one, 'hint' ]
		 */
		public static function tokens( array &$appData, string $locale ): array {

			$files = \Nino\Modules\Theme::current( $appData )['files'];
			$labels = [];

			foreach( \Nino\Components::components( $appData ) as $name => $schema )
				$labels[(string) $name] = \Nino\Features::localized( $schema['label'] ?? '', $locale );

			$page = [];

			$features = \Nino\Features::all( $appData );

			foreach( \Nino\Components::page( $appData ) as $token => $declared )
				$page[] = self::_token( substr( $token, 7 ), $token, $declared + [ 'default' => $declared['value'] ], $locale, isset( $declared['feature'] ) === true ? [ 'key' => (string) $declared['feature'], 'name' => \Nino\Features::localized( $features[$declared['feature']]['name'] ?? '', $locale ) ] : null );

			$answer = [ [ 'group' => self::PAGE, 'label' => '', 'contract' => self::contract( $appData, self::PAGE ), 'part' => (string) ( $files[self::partPath( self::PAGE )] ?? '' ), 'components' => [ [ 'component' => '', 'label' => '', 'tokens' => $page ] ] ] ];

			foreach( \Nino\Components::groups( $appData ) as $group => $declared ) {

				if( (array) ( $declared['tokens'] ?? [] ) === [] )
					continue;

				$components = [];

				foreach( (array) $declared['tokens'] as $key => $token ) {

					$component = explode( '.', (string) $key )[0];
					$components[$component] ??= [ 'component' => $component, 'label' => $labels[$component] ?? '', 'tokens' => [] ];
					$components[$component]['tokens'][] = self::_token( (string) $key, (string) $token['token'], $token, $locale );
				}

				$answer[] = [ 'group' => (string) $group, 'label' => \Nino\Features::localized( $declared['label'] ?? '', $locale ), 'contract' => self::contract( $appData, (string) $group ),
					'part' => (string) ( $files[self::partPath( (string) $group )] ?? '' ), 'components' => array_values( $components ) ];
			}

			return $answer;
		}

		/**
		 *	The parts of the working theme that hold tokens, as they are on the disk: for the screen that has saved, to read them anew
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											group => the bytes of its part.json, '' where it has none; the page and each group that has tokens
		 */
		public static function parts( array &$appData ): array {

			$files = \Nino\Modules\Theme::current( $appData )['files'];
			$parts = [ self::PAGE => (string) ( $files[self::partPath( self::PAGE )] ?? '' ) ];

			foreach( \Nino\Components::groups( $appData ) as $group => $declared )
				if( (array) ( $declared['tokens'] ?? [] ) !== [] )
					$parts[(string) $group] = (string) ( $files[self::partPath( (string) $group )] ?? '' );

			return $parts;
		}

		/**
		 *	The form of the draft as it is written: a part whose tokens are empty has no key tokens, and a part that holds nothing else - no key but its contract, no looks, no
		 *	stylesheet and no file of its own in its folder - is no part: it is removed where this save has emptied it (the working theme has it with tokens, or it is new), so that a value that was set
		 *	and taken away is back at the start in the files as well; a part with its contract alone that the theme came with stays.
		 *	The files are the draft's, checked by problem()
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$files				[ path => bytes ]
		 *
		 *	@return 	array											[ path => bytes or null where the file is removed ]
		 */
		public static function emptied( array &$appData, array $files ): array {

			$working = \Nino\Modules\Theme::current( $appData )['files'];
			$out = [];

			// A group of the register that has no part in the working theme gets one with its contract where css is saved for it: a part.css is no file without its part.json
			foreach( $files as $path => $bytes )
				if( preg_match( self::PART_FILE, (string) $path, $found ) === 1 && trim( (string) $bytes ) !== '' && isset( $files[self::partPath( $found[1] )] ) === false && isset( $working[self::partPath( $found[1] )] ) === false
					&& isset( \Nino\Components::groups( $appData )[$found[1]] ) === true )
					$files[self::partPath( $found[1] )] = (string) json_encode( [ 'contract' => self::contract( $appData, $found[1] ) ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

			foreach( $files as $path => $bytes ) {

				// A part.css of no text is no file: the part draws the standard of its group, and a file with nothing in it is a file for the theme to carry
				if( preg_match( self::PART_FILE, (string) $path ) === 1 ) {
					$out[(string) $path] = trim( (string) $bytes ) === '' ? null : (string) $bytes;
					continue;
				}

				$json = json_decode( (string) $bytes, true );

				$cut = false;

				if( is_array( $json ) === true && array_key_exists( 'tokens', $json ) === true && (array) $json['tokens'] === [] ) {
					unset( $json['tokens'] );
					$cut = true;
				}

				// A component that has no look of its own in the part, a component that has no standard and a component that has no addition are no keys; nor are looks, standard and mods where none is left
				foreach( [ 'looks', 'standard', 'mods' ] as $key )
					if( is_array( $json ) === true && is_array( $json[$key] ?? null ) === true ) {

						$kept = array_filter( $json[$key], static fn( mixed $one ): bool => $one !== [] && $one !== '' );

						if( $kept === [] ) {
							unset( $json[$key] );
							$cut = true;
						} else if( $kept !== $json[$key] ) {
							$json[$key] = $kept;
							$cut = true;
						}
					}

				if( $cut === true )
					$bytes = (string) json_encode( $json === [] ? new \stdClass() : $json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

				$alone = is_array( $json ) === true && array_keys( $json ) === [ 'contract' ];

				// Only a part that this save empties is removed: one the working theme has with tokens, or one that is new - not a part with its contract alone that the theme came with
				$was = json_decode( (string) ( $working[(string) $path] ?? '' ), true );

				if( isset( $working[(string) $path] ) === true && ( is_array( $was ) === false || (array) ( $was['tokens'] ?? [] ) === [] ) )
					$alone = false;

				foreach( $alone === true ? array_keys( $working ) : [] as $other )
					if( (string) $other !== (string) $path && str_starts_with( (string) $other, dirname( (string) $path ). '/' ) === true )
						$alone = false;

				// A file this save brings into the folder of the part is the part's
				foreach( $alone === true ? $files : [] as $other => $text )
					if( (string) $other !== (string) $path && str_starts_with( (string) $other, dirname( (string) $path ). '/' ) === true && trim( (string) $text ) !== '' )
						$alone = false;

				$out[(string) $path] = $alone === true ? null : $bytes;
			}

			return $out;
		}

		/**
		 *	The custom properties that the CSS of the working theme sets on :root: the declarations in the rules of its stylesheets - the theme's, its parts' and its looks' - whose
		 *	selector is :root or html, alone or as one of a list. A token that is among them is set by the CSS of the theme for every element, and a value of the lab does not move
		 *	what the preview measures. A setting at an element (a look, a class) is not among them: the frame's element check tells it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											[ '--section-title-size', ... ], sorted, each once
		 */
		public static function cssSet( array &$appData ): array {

			$names = [];

			foreach( \Nino\Modules\Theme::current( $appData )['files'] as $path => $bytes )
				if( str_ends_with( (string) $path, '.css' ) === true )
					foreach( self::declared( (string) $bytes ) as $name )
						$names[$name] = true;

			$names = array_keys( $names );
			sort( $names );

			return array_slice( $names, 0, 2000 );
		}

		/**
		 *	The custom properties a text of CSS declares in a rule of :root or html, comments cut away: the names that stand before a colon in the block of such a rule, at any depth of
		 *	at-rules (a media query, a layer) around it
		 *
		 *	@param		string		$css
		 *
		 *	@return 	array											[ '--name', ... ], each once
		 */
		public static function declared( string $css ): array {

			$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
			$names = [];
			$open = [];
			$text = '';

			$take = static function( string $text, array $open ) use ( &$names ): void {

				$rule = $open === [] ? '' : (string) end( $open );

				if( $rule === '' || $rule[0] === '@' || preg_match( '/^\s*(--[A-Za-z0-9_-]+)\s*:/', $text, $found ) !== 1 )
					return;

				foreach( explode( ',', $rule ) as $selector )
					if( in_array( strtolower( trim( $selector ) ), [ ':root', 'html' ], true ) === true ) {
						$names[$found[1]] = true;
						return;
					}
			};

			for( $at = 0, $end = strlen( $css ); $at < $end; $at++ ) {

				$char = $css[$at];

				if( $char === '{' ) {
					$open[] = trim( $text );
					$text = '';
				} elseif( $char === '}' ) {
					$take( $text, $open );
					array_pop( $open );
					$text = '';
				} elseif( $char === ';' ) {
					$take( $text, $open );
					$text = '';
				} else
					$text .= $char;
			}

			$take( $text, $open );

			return array_keys( $names );
		}

		/**
		 *	A token as the screen is given it
		 *
		 *	@param		string		$key					As part.json names it
		 *	@param		string		$token				The custom property
		 *	@param		array			$declared			The token of a group, or of the page with its value as 'default'
		 *	@param		string		$locale
		 *	@param		array|null	$feature			[ 'key', 'name' ] of the feature that brings a token of the page, null for every other token
		 *
		 *	@return 	array
		 */
		private static function _token( string $key, string $token, array $declared, string $locale, ?array $feature = null ): array {

			$one = [ 'key' => $key, 'token' => $token, 'label' => \Nino\Features::localized( $declared['label'] ?? '', $locale ), 'kind' => (string) $declared['kind'], 'default' => (string) ( $declared['default'] ?? '' ) ];

			foreach( [ 'min', 'max', 'step' ] as $limit )
				if( isset( $declared[$limit] ) === true )
					$one[$limit] = $declared[$limit];

			if( $declared['kind'] === 'choice' )
				$one['options'] = array_map( static fn( string $word, mixed $label ): array => [ $word, \Nino\Features::localized( $label, $locale ) ], array_map( 'strval', array_keys( (array) $declared['options'] ) ), array_values( (array) $declared['options'] ) );
			else if( $declared['kind'] === 'colour' )
				$one['options'] = array_map( static fn( string $word ): array => [ $word, '' ], \Nino\Components::COLOURS );
			else if( $declared['kind'] === 'font' )
				$one['options'] = array_map( static fn( string $word ): array => [ $word, '' ], \Nino\Components::FONTS );
			else if( $declared['kind'] === 'gradient' )
				$one['options'] = array_map( static fn( string $word ): array => [ $word, '' ], \Nino\Components::GRADIENTS );

			if( ( $declared['signed'] ?? false ) === true )
				$one['signed'] = true;

			if( $feature !== null ) {

				$one['feature'] = $feature;

				// The sentence a feature gives its token; the screen shows it behind the (?) at the field
				$hint = \Nino\Features::localized( $declared['hint'] ?? '', $locale );

				if( $hint !== '' )
					$one['hint'] = $hint;
			}

			return $one;
		}

		/**
		 *	The token a part of the working theme names, as the register declares it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$group				PAGE or a group
		 *	@param		string		$key					As part.json names it: the name of a token of the page (of the kernel, or of a feature that is on), <component>.<name> of a group
		 *
		 *	@return 	array|null								The token with 'token' (the custom property) and 'default'; null where the project has none of that name
		 */
		public static function spec( array &$appData, string $group, string $key ): ?array {

			if( $group === self::PAGE ) {

				$page = \Nino\Components::page( $appData );

				return isset( $page['--page-'. $key] ) === true ? $page['--page-'. $key] + [ 'token' => '--page-'. $key, 'default' => $page['--page-'. $key]['value'] ] : null;
			}

			$token = \Nino\Components::groups( $appData )[$group]['tokens'][$key] ?? null;

			return is_array( $token ) === true ? $token : null;
		}

		/**
		 *	A map with its keys sorted, at every depth, so that two maps are compared by what they say and not by the order they say it in
		 *
		 *	@param		array			$map
		 *
		 *	@return 	array
		 */
		private static function _sorted( array $map ): array {

			ksort( $map );

			return array_map( static fn( mixed $value ): mixed => is_array( $value ) === true ? self::_sorted( $value ) : $value, $map );
		}

		/**
		 *	The path of the part of a group in the working theme
		 *
		 *	@param		string		$group				PAGE or a group
		 *
		 *	@return 	string
		 */
		public static function partPath( string $group ): string {
			return 'parts/'. $group. '/part.json';
		}

		/**
		 *	The contract a part of a group that is new is made with: the feature of the group at its major version, the kernel for the page
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$group				PAGE or a group
		 *
		 *	@return 	string
		 */
		public static function contract( array &$appData, string $group ): string {

			$feature = $group === self::PAGE ? 'kernel' : (string) ( \Nino\Components::groups( $appData )[$group]['feature'] ?? '' );
			$version = $feature === 'kernel' ? \Nino\VERSION : (string) ( \Nino\Features::get( $appData, $feature )['version'] ?? '' );

			return $feature. '@^'. ( (int) $version ). '.0';
		}

		/**
		 *	What is wrong with the files of a draft that is to be saved, the first fault: each file is the part.json of the page or of a group of the register, holds
		 *	what the working theme's part holds and only its tokens, its looks, its standard and its mods differ - which _looksProblem() and _modsProblem() hold to what the lab takes, for the page as for a group -, and each token that
		 *	differs from the working theme's is one of the project with a value its kind takes -
		 *	\Nino\Components::validValue(), which is the check; the browser checks coarsely - or it is the css of a look of a component of a group or of a look of the page (lookCssProblem()), or the theme.css, which the rule of the kernel for the css of a theme takes whole or
		 *	refuses with its findings, or the theme.json, whose key and source are the working theme's and whose brand is the working theme's, none, or what the project holds in Design
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$files				path => bytes, the files of the draft
		 *
		 *	@return 	array|null								null where all is as it should be; else [ 'code' => the code of the refusal, 'params' => its words ], and 'findings' with the code of a css
		 *																	that breaks the rule of the kernel
		 */
		public static function problem( array &$appData, array $files ): ?array {

			$working = \Nino\Modules\Theme::current( $appData )['files'];

			foreach( $files as $path => $bytes ) {

				$path = (string) $path;

				if( $path === self::CSS || $path === self::INFO ) {

					$problem = $path === self::CSS ? self::cssProblem( (string) $bytes ) : self::_infoProblem( $appData, (string) $bytes, (string) ( $working[self::INFO] ?? '' ) );

					if( $problem !== null )
						return $problem;

					continue;
				}

				if( preg_match( self::PART_FILE, $path, $found ) === 1 ) {

					$problem = self::partCssProblem( $appData, $found[1], (string) $bytes );

					if( $problem !== null )
						return $problem;

					continue;
				}

				if( preg_match( self::LOOK_FILE, $path, $found ) === 1 ) {

					$problem = self::lookCssProblem( $appData, $found[1], $found[2], $found[3], (string) $bytes );

					if( $problem !== null )
						return $problem;

					continue;
				}

				$group = preg_match( '#^parts/([a-z][a-z0-9]*(?:-[a-z0-9]+)*)/part\.json$#D', $path, $found ) === 1 ? $found[1] : '';

				// The page has tokens, looks and a standard look and no css of its own; a group is a group of the register, with tokens or with components that may have looks
				if( $group === '' || ( $group !== self::PAGE && isset( \Nino\Components::groups( $appData )[$group] ) === false ) )
					return [ 'code' => 'theme-lab_path', 'params' => [ $path ] ];

				$held = json_decode( (string) ( $working[$path] ?? '' ), true );
				$held = is_array( $held ) === true ? $held : [ 'contract' => self::contract( $appData, $group ) ];
				$json = json_decode( (string) $bytes, true );

				if( is_array( $json ) === false || ( array_is_list( $json ) === true && $json !== [] ) || is_array( $json['tokens'] ?? [] ) === false )
					return [ 'code' => 'theme-lab_part', 'params' => [ $path ] ];

				// What the screen changes of a part is its tokens, its looks and its standard: the rest of the file is the working theme's
				$edits = array_flip( self::PART_EDITS );

				if( self::_sorted( array_diff_key( $json, $edits ) ) !== self::_sorted( array_diff_key( $held, $edits ) ) )
					return [ 'code' => 'theme-lab_part', 'params' => [ $path ] ];

				if( ( $problem = self::_looksProblem( $appData, $group, $path, $json, $held ) ) !== null )
					return $problem;

				if( ( $problem = self::_modsProblem( $appData, $group, $path, $json, $held ) ) !== null )
					return $problem;

				$had = (array) ( $held['tokens'] ?? [] );

				if( ( $problem = self::_tokensProblem( $appData, $group, (array) ( $json['tokens'] ?? [] ), $had ) ) !== null )
					return $problem;
			}

			return null;
		}

		/**
		 *	What is wrong with the tokens of a part or of a look of it: a token the project does not have, or a value its kind does not take. A value the working theme has already is left as
		 *	it is, whatever the project makes of it: the compiler names what it drops
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$group				PAGE or a group
		 *	@param		array			$tokens				The tokens of the draft
		 *	@param		array			$had					The tokens the working theme has at that place
		 *
		 *	@return 	array|null								null where all is as it should be; else [ 'code', 'params' ]
		 */
		private static function _tokensProblem( array &$appData, string $group, array $tokens, array $had ): ?array {

			foreach( $tokens as $key => $value ) {

				if( array_key_exists( $key, $had ) === true && $had[$key] === $value )
					continue;

				$spec = is_string( $key ) === true ? self::spec( $appData, $group, $key ) : null;

				if( $spec === null )
					return [ 'code' => 'theme-lab_token', 'params' => [ (string) $key ] ];

				if( \Nino\Components::validValue( $spec, $value ) === false )
					return [ 'code' => 'theme-lab_value', 'params' => [ (string) $key, mb_substr( (string) preg_replace( '/[\x00-\x1F\x7F]/', '', is_string( $value ) === true ? $value : (string) json_encode( $value ) ), 0, 60 ) ] ];
			}

			return null;
		}

		/**
		 *	What is wrong with the looks and the standard of the part of a group - or of the page, whose one component is page and whose looks have no schema, may be hidden and stand on any ground but none - that is to be saved: a look the working theme has stays - taking one away is remove(), which asks the pages
		 *	first - and a look that is new or changed is an entry with a label, a ground, tokens, directions and - in a look of the page - hidden and nothing else (the source of an entry is the working theme's), in a component of the group, with a word that
		 *	\Nino\Components::NAME takes and that is not regular, a label of at most LABEL bytes in each language and, where it has a ground, a word of the attribute ground of the component but none; a standard that is new or changed is regular or a look the component has
		 *	- of its schema or of the part. How many looks a component may have is the kernel's rule, which every write is held to: it is not asked here
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$group				A group of the register
		 *	@param		string		$path					The path of its part.json
		 *	@param		array			$json					The part of the draft
		 *	@param		array			$held					The part of the working theme, or the part a group begins with
		 *
		 *	@return 	array|null								null where all is as it should be; else [ 'code', 'params' ]
		 */
		private static function _looksProblem( array &$appData, string $group, string $path, array $json, array $held ): ?array {

			$page = $group === self::PAGE;
			$components = $page === true ? [ self::PAGE ] : array_map( 'strval', (array) \Nino\Components::groups( $appData )[$group]['components'] );
			$schemas = $page === true ? [] : \Nino\Components::components( $appData );
			$looks = $json['looks'] ?? [];
			$was = $held['looks'] ?? [];
			$part = [ 'code' => 'theme-lab_part', 'params' => [ $path ] ];

			if( is_array( $looks ) === false || is_array( $was ) === false || is_array( $json['standard'] ?? [] ) === false || is_array( $held['standard'] ?? [] ) === false )
				return $part;

			foreach( $was as $component => $words )
				foreach( is_array( $words ) === true ? array_keys( $words ) : [] as $word )
					if( is_array( $looks[$component] ?? null ) === false || array_key_exists( $word, $looks[$component] ) === false )
						return $part;

			foreach( $looks as $component => $words ) {

				if( is_string( $component ) === false || is_array( $words ) === false )
					return $part;

				foreach( $words as $word => $entry ) {

					$word = (string) $word;

					if( is_array( $was[$component] ?? null ) === true && array_key_exists( $word, $was[$component] ) === true && self::_sorted( (array) $was[$component][$word] ) === self::_sorted( is_array( $entry ) === true ? $entry : [ $entry ] ) )
						continue;

					if( in_array( $component, $components, true ) === false || is_array( $entry ) === false || array_diff_key( $entry, [ 'label' => 1, 'ground' => 1, 'tokens' => 1, 'directions' => 1, 'source' => 1 ] + ( $page === true ? [ 'hidden' => 1 ] : [] ) ) !== [] || is_array( $entry['tokens'] ?? [] ) === false )
						return $part;

					// Only a look of the page can be hidden, with a true or a false
					if( array_key_exists( 'hidden', $entry ) === true && is_bool( $entry['hidden'] ) === false )
						return $part;

					if( $word === 'regular' )
						return [ 'code' => 'theme-lab_look_regular', 'params' => [] ];

					if( strlen( $word ) > \Nino\Components::NAME_LENGTH || preg_match( \Nino\Components::NAME, $word ) !== 1 )
						return [ 'code' => 'theme-lab_look_word', 'params' => [ self::_clean( $word, \Nino\Components::NAME_LENGTH ) ] ];

					// A word is a look or an addition of a component, never both: the kernel refuses the part (mod-look) with a sentence that does not say which word it is
					if( is_array( $json['mods'] ?? null ) === true && is_array( $json['mods'][$component] ?? null ) === true && array_key_exists( $word, $json['mods'][$component] ) === true )
						return [ 'code' => 'theme-lab_look_mod', 'params' => [ self::_clean( $component, \Nino\Components::NAME_LENGTH ), $word ] ];

					// Where a look came from is what the theme says of it: the screen keeps what is there and writes none
					if( self::_sorted( [ 'source' => $entry['source'] ?? null ] ) !== self::_sorted( [ 'source' => $was[$component][$word]['source'] ?? null ] ) )
						return $part;

					if( self::labelProblem( $entry['label'] ?? null ) === true )
						return [ 'code' => 'theme-lab_look_label', 'params' => [ $component. '.'. $word, self::LABEL ] ];

					// The ground is a word the attribute ground of the component takes but none: a component without that attribute has no word, and none is said by leaving the key out
					if( array_key_exists( 'ground', $entry ) === true && ( is_string( $entry['ground'] ) === false || in_array( $entry['ground'], $page === true ? array_values( array_diff( \Nino\Components::GROUNDS, [ 'none' ] ) ) : self::_grounds( $schemas[$component] ?? [] ), true ) === false ) )
						return [ 'code' => 'theme-lab_look_ground', 'params' => [ $component. '.'. $word, self::_clean( is_string( $entry['ground'] ) === true ? $entry['ground'] : '', 40 ) ] ];

					// The directions of a look, of a component or of the page: one to three different words of the kernel's list, in its order - the kernel's own check, so that the lab and the kernel say the same
					if( array_key_exists( 'directions', $entry ) === true && \Nino\Components::directionsValid( $entry['directions'] ) === false )
						return [ 'code' => 'theme-lab_look_directions', 'params' => [ $component. '.'. $word ] ];

					// The tokens of a look are judged as the tokens of the part are; the form (the component they belong to, none for regular) is the kernel's, asked when the file is written
					if( ( $problem = self::_tokensProblem( $appData, $group, (array) ( $entry['tokens'] ?? [] ), (array) ( $was[$component][$word]['tokens'] ?? [] ) ) ) !== null )
						return $problem;
				}
			}

			foreach( (array) ( $json['standard'] ?? [] ) as $component => $word ) {

				if( ( $held['standard'][$component] ?? null ) === $word )
					continue;

				$have = array_merge( [ 'regular' ], array_map( 'strval', (array) ( $schemas[$component]['looks'] ?? [] ) ), array_map( 'strval', array_keys( is_array( $looks[$component] ?? null ) === true ? $looks[$component] : [] ) ) );

				if( is_string( $component ) === false || in_array( $component, $components, true ) === false || is_string( $word ) === false || in_array( $word, $have, true ) === false )
					return [ 'code' => 'theme-lab_standard', 'params' => [ self::_clean( (string) $component, \Nino\Components::NAME_LENGTH ), self::_clean( is_string( $word ) === true ? $word : '', \Nino\Components::NAME_LENGTH ) ] ];
			}

			return null;
		}

		/**
		 *	What is wrong with the additions of the part of a group that is to be saved: an addition the working theme has stays - taking one away is modRemoval() - and one that is new or changed is the entry { tokens } and nothing else (the word is its name: no label, no css, no ground), of a component of the group, with a word of
		 *	\Nino\Components::MODS, in an axis the lab offers for the component (ATTRIBUTE_MODS: a word an attribute says already is not made, one the theme has may be changed), that is no look of the component - of its schema or of
		 *	the part - and with tokens that are held as the tokens of a look are, at least one. The page has no additions
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$group				PAGE or a group of the register
		 *	@param		string		$path					The path of its part.json
		 *	@param		array			$json					The part of the draft
		 *	@param		array			$held					The part of the working theme, or the part a group begins with
		 *
		 *	@return 	array|null								null where all is as it should be; else [ 'code', 'params' ]
		 */
		private static function _modsProblem( array &$appData, string $group, string $path, array $json, array $held ): ?array {

			$mods = $json['mods'] ?? [];
			$was = $held['mods'] ?? [];
			$part = [ 'code' => 'theme-lab_part', 'params' => [ $path ] ];

			if( is_array( $mods ) === false || is_array( $was ) === false )
				return $part;

			// The page has no additions: its part.json says none, whatever the working theme's says
			if( $group === self::PAGE )
				return self::_sorted( $mods ) === self::_sorted( $was ) ? null : $part;

			// An addition the working theme has stays: taking one away is modRemoval(), which saves a state first - a page that names the word is drawn without it afterwards, and no one can say which
			foreach( $was as $component => $words )
				foreach( is_array( $words ) === true ? array_keys( $words ) : [] as $word )
					if( is_array( $mods[$component] ?? null ) === false || array_key_exists( $word, $mods[$component] ) === false )
						return $part;

			$components = array_map( 'strval', (array) \Nino\Components::groups( $appData )[$group]['components'] );
			$schemas = \Nino\Components::components( $appData );
			$axes = [];

			foreach( \Nino\Components::MODS as $axis => $words )
				foreach( $words as $word )
					$axes[$word] = $axis;

			foreach( $mods as $component => $words ) {

				if( is_string( $component ) === false || is_array( $words ) === false )
					return $part;

				foreach( $words as $word => $entry ) {

					$word = (string) $word;
					$had = is_array( $was[$component] ?? null ) === true && array_key_exists( $word, $was[$component] ) === true;

					if( $had === true && self::_sorted( (array) $was[$component][$word] ) === self::_sorted( is_array( $entry ) === true ? $entry : [ $entry ] ) )
						continue;

					if( in_array( $component, $components, true ) === false || is_array( $entry ) === false || array_diff_key( $entry, [ 'tokens' => 1 ] ) !== [] || is_array( $entry['tokens'] ?? null ) === false )
						return $part;

					$name = self::_clean( $component, \Nino\Components::NAME_LENGTH );

					if( isset( $axes[$word] ) === false )
						return [ 'code' => 'theme-lab_mod_word', 'params' => [ self::_clean( $word, \Nino\Components::NAME_LENGTH ) ] ];

					if( $had === false && isset( self::ATTRIBUTE_MODS[$component][$word] ) === true )
						return [ 'code' => 'theme-lab_mod_axis', 'params' => [ $name, $word, self::ATTRIBUTE_MODS[$component][$word] ] ];

					if( in_array( $word, array_map( 'strval', array_merge( (array) ( $schemas[$component]['looks'] ?? [] ), array_keys( is_array( $json['looks'][$component] ?? null ) === true ? $json['looks'][$component] : [] ) ) ), true ) === true )
						return [ 'code' => 'theme-lab_mod_look', 'params' => [ $name, $word ] ];

					// The kernel refuses an addition that sets nothing: the words of an addition are its values
					if( $entry['tokens'] === [] )
						return [ 'code' => 'theme-lab_mod_tokens', 'params' => [ $word, $name ] ];

					if( ( $problem = self::_tokensProblem( $appData, $group, $entry['tokens'], (array) ( $was[$component][$word]['tokens'] ?? [] ) ) ) !== null )
						return $problem;
				}
			}

			return null;
		}

		/**
		 *	The words a look of a component may stand on: the options of its attribute ground but none, as the kernel checks the ground of a look (\Nino\Packages)
		 *
		 *	@param		array			$schema				The component of \Nino\Components::components()
		 *
		 *	@return 	array											The words in the order of the options; [] for a component without that attribute
		 */
		private static function _grounds( array $schema ): array {

			$declared = $schema['attributes']['ground'] ?? null;

			return is_array( $declared ) === true && is_array( $declared['options'] ?? null ) === true ? array_values( array_map( 'strval', array_diff( $declared['options'], [ 'none' ] ) ) ) : [];
		}

		/**
		 *	Whether the label of a look is none: a text, or a map of language => text, with no text empty, none over LABEL bytes, no markup and no control character (the C0 and C1 ones with tab and line breaks, the separators of lines and paragraphs and the marks that turn the direction of a text)
		 *
		 *	@param		mixed			$label
		 *
		 *	@return 	bool											true where the label is wrong
		 */
		public static function labelProblem( mixed $label ): bool {

			if( is_string( $label ) === false && ( is_array( $label ) === false || $label === [] ) )
				return true;

			foreach( is_array( $label ) === true ? $label : [ '' => $label ] as $locale => $text )
				if( ( is_array( $label ) === true && ( is_string( $locale ) === false || $locale === '' ) ) || is_string( $text ) === false || trim( $text ) === '' || strlen( $text ) > self::LABEL
					|| preg_match( '/[<>]|\[\[|[\x00-\x1F\x7F]|\xC2[\x80-\x9F]|\xE2\x80[\xA8-\xAE]|\xE2\x81[\xA6-\xA9]/', $text ) === 1 )
					return true;

			return false;
		}

		/**
		 *	What is wrong with the css of a look that is to be saved or to be put in a field: the file is one of a component of the group and its word is one a theme may give a look, and the css
		 *	is no larger than a theme holds and keeps the rule of the kernel for the css of a part (\Nino\Components::partProblems(), with the components of the group)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$group				The group the look is of
		 *	@param		string		$component		The component the look is of
		 *	@param		string		$look					The word of the look
		 *	@param		string		$css					The text of the file
		 *
		 *	@return 	array|null								null where the css is as a look takes it; else [ 'code', 'params', 'findings' ]
		 */
		public static function lookCssProblem( array &$appData, string $group, string $component, string $look, string $css ): ?array {

			$declared = $group === self::PAGE ? null : ( \Nino\Components::groups( $appData )[$group] ?? null );

			// The looks of the page are of its one component, page, and the page has no group of the register
			if( $group === self::PAGE ? $component !== self::PAGE : ( $declared === null || in_array( $component, array_map( 'strval', (array) $declared['components'] ), true ) === false ) )
				return [ 'code' => 'theme-lab_path', 'params' => [ 'parts/'. $group. '/looks/'. $component. '.'. $look. '.css' ] ];

			if( $look === 'regular' )
				return [ 'code' => 'theme-lab_look_regular', 'params' => [] ];

			if( strlen( $look ) > \Nino\Components::NAME_LENGTH || preg_match( \Nino\Components::NAME, $look ) !== 1 )
				return [ 'code' => 'theme-lab_look_word', 'params' => [ self::_clean( $look, \Nino\Components::NAME_LENGTH ) ] ];

			return $group === self::PAGE ? self::pageLookCss( $css, $look ) : self::lookCss( $appData, $group, $css );
		}

		/**
		 *	What the rule of the kernel finds in the css of a look of the page: the rule of a theme.css, and every selector starts with the class .page--look-<look> of the look
		 *	(\Nino\Components::pageLookFindings()) - the findings with their codes and the words they put in, at most FINDINGS
		 *
		 *	@param		string		$css					The text of the file
		 *	@param		string		$look					The word of the look
		 *
		 *	@return 	array|null								null where the css keeps the rule; else [ 'code', 'params', 'findings' ] with a finding as findings() makes it
		 */
		public static function pageLookCss( string $css, string $look ): ?array {

			if( strlen( $css ) > \Nino\Packages::MAX_CSS )
				return [ 'code' => 'theme-lab_css_large', 'params' => [ intdiv( \Nino\Packages::MAX_CSS, 1024 ) ], 'findings' => [] ];

			$found = \Nino\Components::pageLookFindings( $css, $look );

			if( $found === [] )
				return null;

			return [ 'code' => 'theme-lab_look_css', 'params' => [ count( $found ) ], 'findings' => array_map( static fn( array $one ): array => [
				'code'		=> (string) $one['code'],
				'params'	=> array_map( static fn( mixed $param ): string => self::_clean( (string) $param, 120 ), (array) $one['params'] ),
				'line'		=> is_int( $one['line'] ) === true ? $one['line'] : null,
				'text'		=> self::_clean( (string) $one['text'], 300 ),
			], array_slice( $found, 0, self::FINDINGS ) ) ];
		}

		/**
		 *	What the rule of the kernel finds in the css of a look or of a part of a group: the sentences of \Nino\Components::partProblems() as they come - they have no code and no line - at most FINDINGS
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$group				A group of the register
		 *	@param		string		$css					The text of the file
		 *	@param		string		$code					The code of the refusal where the css breaks the rule: the one of a look, or the one of a part
		 *
		 *	@return 	array|null								null where the css keeps the rule; else [ 'code', 'params', 'findings' ] with a finding as findings() makes it, its code ''
		 */
		public static function lookCss( array &$appData, string $group, string $css, string $code = 'theme-lab_look_css' ): ?array {

			if( strlen( $css ) > \Nino\Packages::MAX_CSS )
				return [ 'code' => 'theme-lab_css_large', 'params' => [ intdiv( \Nino\Packages::MAX_CSS, 1024 ) ], 'findings' => [] ];

			$found = \Nino\Components::partProblems( $css, array_map( 'strval', (array) ( \Nino\Components::groups( $appData )[$group]['components'] ?? [] ) ) );

			if( $found === [] )
				return null;

			return [ 'code' => $code, 'params' => [ count( $found ) ], 'findings' => array_map( static fn( string $text ): array => [ 'code' => '', 'params' => [], 'line' => null, 'text' => self::_clean( $text, 300 ) ], array_slice( $found, 0, self::FINDINGS ) ) ];
		}

		/**
		 *	What is wrong with the css of a part that is to be saved or to be put in a field: the part is one of a group of the register, with a part.json in the working theme or not (the save
		 *	then brings one with its contract) - a group whose feature is off has no components to hold the css to, and the part of the page has no css - and the css is no larger than a theme holds and keeps the rule of the kernel for the css of a
		 *	part (\Nino\Components::partProblems(), with the components of the group)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$group				The group the part is of
		 *	@param		string		$css					The text of the file
		 *
		 *	@return 	array|null								null where the css is as a part takes it; else [ 'code', 'params', 'findings' ]
		 */
		public static function partCssProblem( array &$appData, string $group, string $css ): ?array {

			if( $group === self::PAGE || isset( \Nino\Components::groups( $appData )[$group] ) === false )
				return [ 'code' => 'theme-lab_path', 'params' => [ 'parts/'. $group. '/part.css' ] ];

			return self::lookCss( $appData, $group, $css, 'theme-lab_part_css' );
		}

		/**
		 *	The parts for the screen of the area Parts: each group of the register and each group the part.json of the working theme names - the part of the page is the area Tokens' and has no css -
		 *	a group without a part in the working theme draws the standard part of its feature ('exists' is false, its contract is the one a part would be made with, 'applies' is true and the screen goes by 'exists'); of a part it says where the part came from (its source, none for a part of the theme's own), its contract, its css, whether it applies or rests and why, the tokens the compiler left out, and the looks it
		 *	brings with how many places name each. Whether it applies is what the report of the last build says, and the register of the project as it is for a group whose feature is off
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$locale				The language of the labels and of the name of a source
		 *
		 *	@return 	array											[ [ 'group', 'exists' => whether the working theme has a part of the group, 'label', 'contract', 'source' => null or [ 'theme', 'name', 'version' ], 'css', 'applies' => bool, 'why' => '' where it applies, else absent (the feature of the group
		 *																	is off), feature (the contract names a feature the project has not) or version, 'have' => the version the project has where why is version, 'dropped' => [ [ 'token', 'value', 'why' ] ... ],
		 *																	'looks' => [ [ 'component', 'look', 'named' => places, null where nobody can say ] ... ], 'editable' => whether its css is held to a group of the register ], ... ], by group
		 */
		public static function partList( array &$appData, string $locale ): array {

			$files = \Nino\Modules\Theme::current( $appData )['files'];
			$report = \Nino\Modules\Theme::report( $appData );
			$groups = \Nino\Components::groups( $appData );
			$uses = self::uses( $appData );
			$resting = [];
			$dropped = [];

			foreach( (array) ( $report['resting'] ?? [] ) as $one )
				if( is_array( $one ) === true && is_string( $one['part'] ?? null ) === true )
					$resting[$one['part']] = $one;

			foreach( (array) ( $report['dropped'] ?? [] ) as $one )
				if( is_array( $one ) === true && is_string( $one['part'] ?? null ) === true )
					$dropped[$one['part']][] = [ 'token' => self::_clean( (string) ( $one['token'] ?? '' ), 80 ), 'value' => self::_clean( (string) ( $one['value'] ?? '' ), 60 ), 'why' => self::_clean( (string) ( $one['why'] ?? '' ), 20 ) ];

			$answer = [];

			// Each group of the register has its place in the list: with the part the working theme has of it, or with none - it draws the standard part of its feature
			foreach( array_keys( $groups ) as $group )
				if( (string) $group !== self::PAGE )
					$answer[(string) $group] = null;

			foreach( $files as $path => $bytes )
				if( preg_match( '#^parts/([a-z][a-z0-9]*(?:-[a-z0-9]+)*)/part\.json$#D', (string) $path, $found ) === 1 && $found[1] !== self::PAGE )
					$answer[$found[1]] = (string) $bytes;

			ksort( $answer );

			$list = [];

			foreach( $answer as $group => $bytes ) {

				$part = $bytes === null ? [ 'contract' => self::contract( $appData, (string) $group ) ] : json_decode( $bytes, true );
				$part = is_array( $part ) === true ? $part : [];
				$source = is_array( $part['source'] ?? null ) === true ? $part['source'] : null;
				$why = isset( $groups[$group] ) === false ? 'absent' : ( $resting[$group]['why'] ?? '' );
				$looks = [];

				foreach( is_array( $part['looks'] ?? null ) === true ? $part['looks'] : [] as $component => $words )
					foreach( is_array( $words ) === true ? array_keys( $words ) : [] as $look ) {

						$used = $uses['known'] === true ? ( $uses['looks'][(string) $component][(string) $look] ?? null ) : null;
						$looks[] = [ 'component' => self::_clean( (string) $component, \Nino\Components::NAME_LENGTH ), 'look' => self::_clean( (string) $look, \Nino\Components::NAME_LENGTH ),
							'named' => $uses['known'] === false ? null : ( $used === null ? 0 : self::tally( $used ) ) ];
					}

				$list[] = [
					'group'			=> (string) $group,
					'exists'		=> $bytes !== null,
					'label'			=> isset( $groups[$group] ) === true ? self::_clean( \Nino\Features::localized( $groups[$group]['label'] ?? '', $locale ), 120 ) : '',
					'contract'	=> self::_clean( (string) ( $part['contract'] ?? '' ), 80 ),
					'source'		=> $source === null ? null : [ 'theme' => self::_clean( (string) ( $source['theme'] ?? '' ), \Nino\Components::NAME_LENGTH ), 'name' => self::_clean( \Nino\Features::localized( $source['name'] ?? '', $locale ), 120 ), 'version' => self::_clean( (string) ( $source['version'] ?? '' ), 32 ) ],
					'css'				=> (string) ( $files['parts/'. $group. '/part.css'] ?? '' ),
					'applies'		=> $why === '',
					'why'				=> self::_clean( (string) $why, 20 ),
					'have'			=> self::_clean( (string) ( $resting[$group]['have'] ?? '' ), 32 ),
					'dropped'		=> array_slice( $dropped[$group] ?? [], 0, self::DROPPED ),
					'looks'			=> $looks,
					'editable'	=> isset( $groups[$group] ),
				];
			}

			return $list;
		}

		/**
		 *	The files that take a whole part away from the working theme: everything below parts/<group>/ - the part.json, the part.css and the looks. Nothing is written
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$group
		 *
		 *	@return 	array|null								path => null for each file of the part; null where the working theme has no such part, and for the part of the page
		 */
		public static function partRemoval( array &$appData, string $group ): ?array {

			$files = \Nino\Modules\Theme::current( $appData )['files'];

			if( $group === self::PAGE || preg_match( '#^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$#D', $group ) !== 1 || isset( $files[self::partPath( $group )] ) === false )
				return null;

			$out = [];

			foreach( array_keys( $files ) as $path )
				if( str_starts_with( (string) $path, 'parts/'. $group. '/' ) === true )
					$out[(string) $path] = null;

			return $out;
		}

		/**
		 *	The looks the screen of the area Styles draws, by group: for each group of the register that has components, each component with the looks of its schema (read only: a word and its
		 *	label), the looks the working theme gives it (the word, the label as the part.json says it and in the language of the screen, the css of the file, where the look came from, and whether
		 *	the word is one the schema has - the look then colours the built-in look, and the word of the ground the look stands on, '' for none) and the look it draws where a call names none and the words of the grounds a look of it may stand on, and its additions (the working theme's, with the axis of each) and the axes that hold words (each with the attribute of the component that says it, '' where the lab offers it). A group of a feature that is off is not in the register
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$locale				The language of the labels
		 *
		 *	@return 	array											[ [ 'group', 'label', 'contract', 'part' => the bytes of its part.json, '' where it has none, 'components' => [ [ 'component', 'label', 'standard',
		 *																	'mods' => [ [ 'mod', 'axis', 'tokens' ], ... ] in the order of the axes, 'axes' => [ [ 'axis', 'words', 'covered' => [ word => the attribute that says it ] ], ... ] the axes that hold a word,
		 *																	'grounds' => [ [ 'word', 'label' ], ... ] the grounds of its attribute ground but none, [] for a component without it, 'schema' => [ [ 'look', 'label' ], ... ],
		 *																	'own' => [ [ 'look', 'label', 'text', 'css', 'ground', 'tokens', 'source', 'colours' ], ... ] ], ... ] ], ... ]
		 */
		public static function looks( array &$appData, string $locale ): array {

			$files = \Nino\Modules\Theme::current( $appData )['files'];
			$schemas = \Nino\Components::components( $appData );
			$answer = [];

			foreach( \Nino\Components::groups( $appData ) as $group => $declared ) {

				$group = (string) $group;
				$names = array_map( 'strval', (array) $declared['components'] );

				if( $names === [] )
					continue;

				$bytes = (string) ( $files[self::partPath( $group )] ?? '' );
				$part = json_decode( $bytes, true );
				$part = is_array( $part ) === true ? $part : [];
				$components = [];

				foreach( $names as $name ) {

					$schema = $schemas[$name] ?? null;

					if( is_array( $schema ) === false )
						continue;

					$words = array_map( 'strval', (array) ( $schema['looks'] ?? [] ) );
					$labels = (array) ( $schema['labels'] ?? [] );
					$built = array_map( static fn( string $word ): array => [ 'look' => $word, 'label' => self::_clean( \Nino\Features::localized( $labels[$word] ?? '', $locale ), 120 ) ], $words );
					$own = [];

					foreach( is_array( $part['looks'][$name] ?? null ) === true ? $part['looks'][$name] : [] as $word => $entry ) {

						$word = (string) $word;
						$label = is_array( $entry ) === true ? ( $entry['label'] ?? '' ) : '';

						$own[] = [
							'look'			=> $word,
							'label'			=> is_array( $label ) === true ? array_map( static fn( mixed $text ): string => self::_clean( (string) $text, self::LABEL ), $label ) : self::_clean( (string) $label, self::LABEL ),
							'text'			=> self::_clean( \Nino\Features::localized( $label, $locale ), 120 ),
							'css'				=> (string) ( $files['parts/'. $group. '/looks/'. $name. '.'. $word. '.css'] ?? '' ),
							'ground'		=> is_array( $entry ) === true && is_string( $entry['ground'] ?? null ) === true ? $entry['ground'] : '',
							'directions'	=> is_array( $entry ) === true && \Nino\Components::directionsValid( $entry['directions'] ?? null ) === true ? $entry['directions'] : [],
							'tokens'		=> is_array( $entry ) === true && is_array( $entry['tokens'] ?? null ) === true ? $entry['tokens'] : [],
							'source'		=> is_array( $entry ) === true && is_array( $entry['source'] ?? null ) === true,
							'colours'		=> in_array( $word, $words, true ),
						];
					}

					$standard = $part['standard'][$name] ?? 'regular';
					[ $mods, $axes ] = self::_mods( $name, is_array( $part['mods'][$name] ?? null ) === true ? $part['mods'][$name] : [] );

					$components[] = [ 'component' => $name, 'label' => self::_clean( \Nino\Features::localized( $schema['label'] ?? '', $locale ), 120 ), 'standard' => is_string( $standard ) === true ? $standard : 'regular', 'mods' => $mods, 'axes' => $axes, 'grounds' => array_map( static fn( string $word ): array => [ 'word' => $word, 'label' => self::_clean( \Nino\Features::localized( $schema['attributes']['ground']['labels'][$word] ?? '', $locale ), 120 ) ], self::_grounds( $schema ) ), 'schema' => $built, 'own' => $own ];
				}

				$answer[] = [ 'group' => $group, 'label' => self::_clean( \Nino\Features::localized( $declared['label'] ?? '', $locale ), 120 ), 'contract' => self::contract( $appData, $group ), 'part' => $bytes, 'components' => $components ];
			}

			$answer[] = self::_pageLooks( $appData, $files, $locale );

			return $answer;
		}

		/**
		 *	The additions of a component for the screen: those the working theme has, each with its axis and its tokens, and the axes of the kernel that hold a word, each with its words and the words an attribute of the component says already
		 *	(ATTRIBUTE_MODS) with that attribute - the order of both is the order of the axes of the kernel, which is the order the drawing writes the classes of a call in
		 *
		 *	@param		string		$component
		 *	@param		array			$held					The mods of the part.json for the component: word => { tokens }
		 *
		 *	@return 	array											[ [ [ 'mod', 'axis', 'tokens' ], ... ], [ [ 'axis', 'words' => [ word, ... ], 'covered' => [ word => attribute ] ], ... ] ]
		 */
		private static function _mods( string $component, array $held ): array {

			$mods = [];
			$axes = [];

			foreach( \Nino\Components::MODS as $axis => $words ) {

				foreach( $words as $word )
					if( is_array( $held[$word] ?? null ) === true )
						$mods[] = [ 'mod' => $word, 'axis' => $axis, 'tokens' => is_array( $held[$word]['tokens'] ?? null ) === true ? $held[$word]['tokens'] : [] ];

				if( $words !== [] )
					$axes[] = [ 'axis' => $axis, 'words' => $words, 'covered' => array_intersect_key( self::ATTRIBUTE_MODS[$component] ?? [], array_flip( $words ) ) ];
			}

			return [ $mods, $axes ];
		}

		/**
		 *	The looks of the page for the screen, as the entry of a group with one component, page: the page is no group of the register, its looks are the part.json of the page - looks.page.<look>, the
		 *	look it draws where a page chooses none (standard.page) - and the css file of each look. The page has no look of a schema, and a look of it can be hidden: the tool that offers the looks of the page
		 *	leaves it out (the pages that name it keep it). The grounds are the words of the kernel's grounds but none
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$files				The files of the working theme
		 *	@param		string		$locale				The language of the labels
		 *
		 *	@return 	array											As the entries of looks() are, with 'hidden' in each of the 'own' looks
		 */
		private static function _pageLooks( array &$appData, array $files, string $locale ): array {

			$bytes = (string) ( $files[self::partPath( self::PAGE )] ?? '' );
			$part = json_decode( $bytes, true );
			$part = is_array( $part ) === true ? $part : [];
			$own = [];

			foreach( is_array( $part['looks'][self::PAGE] ?? null ) === true ? $part['looks'][self::PAGE] : [] as $word => $entry ) {

				$word = (string) $word;
				$label = is_array( $entry ) === true ? ( $entry['label'] ?? '' ) : '';

				$own[] = [
					'look'			=> $word,
					'label'			=> is_array( $label ) === true ? array_map( static fn( mixed $text ): string => self::_clean( (string) $text, self::LABEL ), $label ) : self::_clean( (string) $label, self::LABEL ),
					'text'			=> self::_clean( \Nino\Features::localized( $label, $locale ), 120 ),
					'css'				=> (string) ( $files['parts/'. self::PAGE. '/looks/'. self::PAGE. '.'. $word. '.css'] ?? '' ),
					'ground'		=> is_array( $entry ) === true && is_string( $entry['ground'] ?? null ) === true ? $entry['ground'] : '',
					'directions'	=> is_array( $entry ) === true && \Nino\Components::directionsValid( $entry['directions'] ?? null ) === true ? $entry['directions'] : [],
					'tokens'		=> is_array( $entry ) === true && is_array( $entry['tokens'] ?? null ) === true ? $entry['tokens'] : [],
					'source'		=> is_array( $entry ) === true && is_array( $entry['source'] ?? null ) === true,
					'colours'		=> false,
					'hidden'		=> is_array( $entry ) === true && ( $entry['hidden'] ?? false ) === true,
				];
			}

			$standard = $part['standard'][self::PAGE] ?? 'regular';

			return [
				'group'				=> self::PAGE,
				'label'				=> '',
				'contract'		=> self::contract( $appData, self::PAGE ),
				'part'				=> $bytes,
				'components'	=> [ [
					'component'	=> self::PAGE,
					'label'			=> '',
					'standard'	=> is_string( $standard ) === true ? $standard : 'regular',
					'mods'			=> [],
					'axes'			=> [],
					'grounds'		=> array_map( static fn( string $word ): array => [ 'word' => $word, 'label' => '' ], array_values( array_diff( \Nino\Components::GROUNDS, [ 'none' ] ) ) ),
					'schema'		=> [],
					'own'				=> $own,
				] ],
			];
		}

		/**
		 *	What the pages and the frames name of the looks and of the blocks, for the screen: the answer of the hook of Theme (Theme::uses()) cut to what the screen draws - for each component and look, for
		 *	each component the calls that name no look - for each component and addition the pages that write its word in mod - for the page the pages that name no look of the page - and for each block - with the names of the templates, at most NAMED of them. A look that a block of the working theme names is named by that
		 *	block, as one more place ('other', the name blocks/<key>): the pages that carry the block draw it. Nobody answering is said as it is: 'known' is false, and the lists are empty
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											[ 'known' => bool, 'looks' => component => look => entry, 'bare' => component => entry, 'mods' => component => word => entry, 'blocks' => key => entry, 'forms' => key => form => entry ]; an entry is [ 'pages', 'frames', 'last', 'other', 'calls', 'templates' => [ name, ... ], 'more' => how many names are left out ]; a block's entry counts the templates that name it in any of its forms (block.tpl and every variant), and 'forms' has the entry of each form by itself - '' for block.tpl, else the name of the variant
		 */
		public static function uses( array &$appData ): array {

			$asked = \Nino\Modules\Theme::uses( $appData );
			$out = [ 'known' => $asked !== null, 'looks' => [], 'bare' => [], 'mods' => [], 'blocks' => [], 'forms' => [] ];

			if( $asked === null )
				return $out;

			foreach( is_array( $asked['looks'] ?? null ) === true ? $asked['looks'] : [] as $component => $words )
				foreach( is_array( $words ) === true ? $words : [] as $look => $entry )
					$out['looks'][self::_clean( (string) $component, \Nino\Components::NAME_LENGTH )][self::_clean( (string) $look, \Nino\Components::NAME_LENGTH )] = self::_named( $entry );

			foreach( is_array( $asked['bare'] ?? null ) === true ? $asked['bare'] : [] as $component => $entry )
				$out['bare'][self::_clean( (string) $component, \Nino\Components::NAME_LENGTH )] = self::_named( $entry );

			foreach( is_array( $asked['mods'] ?? null ) === true ? $asked['mods'] : [] as $component => $words )
				foreach( is_array( $words ) === true ? $words : [] as $word => $entry )
					$out['mods'][self::_clean( (string) $component, \Nino\Components::NAME_LENGTH )][self::_clean( (string) $word, \Nino\Components::NAME_LENGTH )] = self::_named( $entry );

			foreach( is_array( $asked['blocks'] ?? null ) === true ? $asked['blocks'] : [] as $key => $forms ) {

				$key = self::_clean( (string) $key, \Nino\Components::NAME_LENGTH );
				$out['blocks'][$key] = self::_joined( is_array( $forms ) === true ? $forms : [] );

				foreach( is_array( $forms ) === true ? $forms : [] as $form => $entry )
					$out['forms'][$key][self::_clean( (string) $form, \Nino\Components::NAME_LENGTH )] = self::_named( $entry );
			}

			// The pages that choose a form of a header or a footer by its word: the form of the word is named by them, as a template names it. The answerers of USES say the words as side => word => the number of
			// pages; the map of the build says which block and which form a word is, and the word of a form that the map lacks names nothing that is here
			$map = \Nino\Modules\Theme\Frames::map( $appData );

			foreach( \Nino\Modules\Theme::SIDES as $side )
				foreach( $map[$side]['words'] as $word => $form ) {

					$count = $asked['words'][$side][$word] ?? null;
					$count = is_array( $count ) === true ? ( $count['pages'] ?? 0 ) : $count;
					$count = is_int( $count ) === true ? max( 0, $count ) : 0;

					if( $count === 0 )
						continue;

					$out['blocks'][$form['block']] = self::_chosen( $out['blocks'][$form['block']] ?? self::_named( null ), $count );
					$out['forms'][$form['block']][$form['variant']] = self::_chosen( $out['forms'][$form['block']][$form['variant']] ?? self::_named( null ), $count );
				}

			// The pages that show the standard look of the page: those that draw the scaffold of the document - [template /templates/html-header], or a [frame] of the header, the way
			// \Nino\Modules\Template::frameFiles() reads them - or call [page], and that choose no look the theme has (a look that is none is the standard too, as the kernel draws it). The finder counts
			// calls and the scaffold is no call, so the routes and the source of each template are read here; a template without the scaffold has no <html> and no class
			$part = json_decode( (string) ( \Nino\Modules\Theme::current( $appData )['files'][self::partPath( self::PAGE )] ?? '' ), true );
			$held = array_keys( is_array( $part['looks'][self::PAGE] ?? null ) === true ? $part['looks'][self::PAGE] : [] );
			$chosen = [];

			foreach( is_array( $asked['looks']['page'] ?? null ) === true ? $asked['looks']['page'] : [] as $look => $entry )
				foreach( is_array( $entry ) === true && is_array( $entry['templates'] ?? null ) === true ? $entry['templates'] : [] as $name => $when )
					if( ( is_array( $when ) === false || ( $when['live'] ?? true ) !== false ) && ( (string) $look === 'regular' || in_array( (string) $look, array_map( 'strval', $held ), true ) === true ) )
						$chosen[(string) $name] = true;

			$bare = [];

			foreach( \Nino\Pages::all( $appData ) as $page ) {

				$name = $page['template'] ?? null;

				if( is_string( $name ) === false || $name === '' || isset( $chosen[$name] ) === true || isset( $bare[$name] ) === true )
					continue;

				$source = \Nino\Filesystem::getFileContent( $appData, '/templates/'. $name. '.tpl', null );

				if( is_string( $source ) === true && preg_match( '#\[template /templates/html-header[\] ]|\[frame /templates/frame-header(?:-[a-z0-9]+(?:-[a-z0-9]+)*)?[\] ]|\[page[ \]]#', $source ) === 1 )
					$bare[$name] = [ 'live' => true, 'last' => false ];
			}

			if( $bare !== [] )
				$out['bare'][self::PAGE] = self::_named( [ 'pages' => count( $bare ), 'templates' => $bare ] );

			foreach( \Nino\Blocks::all( $appData ) as $key => $block )
				if( (string) $block['origin'] === 'theme' )
					foreach( self::_looksOf( $block ) as $component => $looks )
						foreach( $looks as $look )
							$out['looks'][$component][$look] = self::_with( $out['looks'][$component][$look] ?? self::_named( null ), 'blocks/'. $key );

			return $out;
		}

		/**
		 *	The looks a block names, in block.tpl and in each of its variants: component => [ look, ... ]
		 *
		 *	@param		array			$block				As \Nino\Blocks::all() lists it
		 *
		 *	@return 	array
		 */
		private static function _looksOf( array $block ): array {

			$out = [];
			$lists = array_merge( [ (array) ( $block['looks'] ?? [] ) ], array_map( static fn( mixed $variant ): array => is_array( $variant ) === true ? (array) ( $variant['looks'] ?? [] ) : [], array_values( (array) ( $block['variants'] ?? [] ) ) ) );

			foreach( $lists as $list )
				foreach( $list as $component => $looks )
					foreach( is_array( $looks ) === true ? $looks : [] as $look )
						if( is_string( $look ) === true && in_array( $look, $out[(string) $component] ?? [], true ) === false )
							$out[(string) $component][] = $look;

			return $out;
		}

		/**
		 *	An entry of the finder with one more place: a block of the working theme that names the look
		 *
		 *	@param		array			$entry				As _named() makes it
		 *	@param		string		$name					What names it
		 *
		 *	@return 	array
		 */
		private static function _with( array $entry, string $name ): array {

			$entry['other']++;

			if( count( $entry['templates'] ) < self::NAMED )
				$entry['templates'][] = $name;
			else
				$entry['more']++;

			return $entry;
		}

		/**
		 *	An entry of the finder with the pages that choose the form by its word, as the header or the footer of the page: they name the form without a template of the folder that carries its marks
		 *
		 *	@param		array			$entry				As _named() makes it
		 *	@param		int				$pages				How many pages choose the word
		 *
		 *	@return 	array
		 */
		private static function _chosen( array $entry, int $pages ): array {

			$entry['words'] += $pages;

			return $entry;
		}

		/**
		 *	The entries of the forms of a block - block.tpl under '' and each variant under its name - as one: the counts added, the names of the templates once each
		 *
		 *	@param		array			$forms				form => the entry the hook answers
		 *
		 *	@return 	array											As _named() makes it
		 */
		private static function _joined( array $forms ): array {

			$sum = self::_named( null );
			$names = [];

			foreach( $forms as $entry ) {

				$entry = is_array( $entry ) === true ? $entry : [];

				foreach( [ 'pages', 'frames', 'last', 'other' ] as $count )
					$sum[$count] += is_int( $entry[$count] ?? null ) === true ? max( 0, $entry[$count] ) : 0;

				foreach( array_keys( is_array( $entry['templates'] ?? null ) === true ? $entry['templates'] : [] ) as $name )
					$names[(string) $name] = true;
			}

			$names = array_keys( $names );
			$sum['templates'] = array_map( static fn( string|int $name ): string => self::_clean( (string) $name, 80 ), array_slice( $names, 0, self::NAMED ) );
			$sum['more'] = max( 0, count( $names ) - self::NAMED );

			return $sum;
		}

		/**
		 *	An entry of the answer of the hook as the screen has it: the counts and the names of the templates, cut
		 *
		 *	@param		mixed			$entry
		 *
		 *	@return 	array											[ 'pages', 'frames', 'last', 'calls', 'templates', 'more' ]
		 */
		private static function _named( mixed $entry ): array {

			$entry = is_array( $entry ) === true ? $entry : [];
			$names = array_keys( is_array( $entry['templates'] ?? null ) === true ? $entry['templates'] : [] );
			$count = static fn( string $key ): int => is_int( $entry[$key] ?? null ) === true ? max( 0, $entry[$key] ) : 0;

			return [
				'pages'			=> $count( 'pages' ),
				'frames'		=> $count( 'frames' ),
				'last'			=> $count( 'last' ),
				'other'			=> $count( 'other' ),
				'words'			=> $count( 'words' ),
				'calls'			=> $count( 'calls' ),
				'templates'	=> array_map( static fn( string|int $name ): string => self::_clean( (string) $name, 80 ), array_slice( $names, 0, self::NAMED ) ),
				'more'			=> max( 0, count( $names ) - self::NAMED ),
			];
		}

		/**
		 *	Who names a look: the templates of the pages and the frames that write it, as they stand and in the last state of the Builder - the finder of Theme::uses(). A look is used where one
		 *	of them names it, in any state: taking it away would leave that template without it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$component
		 *	@param		string		$look
		 *
		 *	@return 	array|null								null where nobody answers - what no one says is not zero -; else [ 'pages', 'frames', 'last', 'calls', 'templates', 'more' ], all of them 0 or empty for a look nothing names
		 */
		public static function used( array &$appData, string $component, string $look ): ?array {

			$uses = self::uses( $appData );

			return $uses['known'] === false ? null : ( $uses['looks'][$component][$look] ?? self::_named( null ) );
		}

		/**
		 *	Who names a block: the templates of the pages and the frames that carry its marks, as they stand and in the last state of the Builder, in any form of it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key
		 *
		 *	@return 	array|null								null where nobody answers - what no one says is not zero -; else [ 'pages', 'frames', 'last', 'other', 'calls', 'templates', 'more' ], all of them 0 or empty for a block nothing names
		 */
		public static function blockUsed( array &$appData, string $key ): ?array {

			$uses = self::uses( $appData );

			return $uses['known'] === false ? null : ( $uses['blocks'][$key] ?? self::_named( null ) );
		}

		/**
		 *	Who names one form of a block: the templates of the pages and the frames whose marks carry the key of the block and the name of the variant, as they stand and in the last state of the Builder
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key
		 *	@param		string		$variant			The name of the variant, '' for block.tpl
		 *
		 *	@return 	array|null								null where nobody answers; else as blockUsed() answers it, all of them 0 or empty for a form nothing names
		 */
		public static function formUsed( array &$appData, string $key, string $variant ): ?array {

			$uses = self::uses( $appData );

			return $uses['known'] === false ? null : ( $uses['forms'][$key][$variant] ?? self::_named( null ) );
		}

		/**
		 *	What the website shows as its header and its footer, for the screen: the block that theme.json names for the side, whether the working theme has it, the form it is shown in and whether the
		 *	template of the side is the project's own - a file frame-<side>.tpl that no build of a theme wrote, which the website shows in place of the block until Theme::adoptFrames() takes it over. The
		 *	owner of the file is the map of the last build (Theme\Frames::map(), the list of the files the build owns); nothing is read of the template
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											side => [ 'block' => the key theme.json names, '' for none, 'found' => whether the working theme has a block of that key and of the category of the side, 'form' => the name of the standard form of that block,
		 *																'' for block.tpl, 'foreign' => whether the file frame-<side>.tpl is the project's ]
		 */
		public static function frames( array &$appData ): array {

			$json = json_decode( (string) ( Theme::current( $appData )['files'][self::INFO] ?? '' ), true );
			$named = is_array( $json ) === true && is_array( $json['frames'] ?? null ) === true ? $json['frames'] : [];
			$owned = \Nino\Modules\Theme\Frames::map( $appData )['files'];
			$blocks = \Nino\Blocks::all( $appData );
			$out = [];

			foreach( Theme::SIDES as $side ) {

				$block = is_string( $named[$side] ?? null ) === true ? $named[$side] : '';
				$entry = $block === '' ? null : ( $blocks[$block] ?? null );
				$found = is_array( $entry ) === true && (string) $entry['origin'] === 'theme' && (string) $entry['category'] === $side;
				$file = \Nino\Filesystem::path( $appData, '/templates/frame-'. $side. '.tpl' );

				$out[$side] = [
					'block'		=> $block,
					'found'		=> $found,
					'form'		=> $found === true ? (string) ( $entry['standard'] ?? '' ) : '',
					'foreign'	=> ( is_file( $file ) === true || is_link( $file ) === true ) && in_array( 'frame-'. $side. '.tpl', $owned, true ) === false,
				];
			}

			return $out;
		}

		/**
		 *	The theme.json of the working theme with the blocks of its frames changed: for each side given the block of the website, or null to take the side away - and the key frames with the last of them. Everything
		 *	else in the file is the file's own, key by key, in the form the lab writes it in
		 *
		 *	@param		array			$files				As Theme::current() answers them
		 *	@param		array			$set					side => the key of the block, or null
		 *
		 *	@return 	string										The bytes of the new theme.json
		 */
		public static function framed( array $files, array $set ): string {

			$json = json_decode( (string) ( $files[self::INFO] ?? '' ) );
			$json = $json instanceof \stdClass ? $json : new \stdClass();
			$frames = isset( $json->frames ) === true && $json->frames instanceof \stdClass ? $json->frames : new \stdClass();

			foreach( $set as $side => $block ) {

				if( $block === null )
					unset( $frames->$side );
				else
					$frames->$side = $block;
			}

			if( get_object_vars( $frames ) === [] )
				unset( $json->frames );
			else
				$json->frames = $frames;

			return (string) json_encode( $json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n";
		}

		/**
		 *	The themes the screen offers to take a part or a look from: the delivered one, the installed ones and the own ones - never the working theme - as words only; no folder is in the answer
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$locale				The language of the names
		 *
		 *	@return 	array											[ [ 'kind' => shipped, installed or own, 'key', 'version', 'name', 'license' ], ... ], at most SOURCES
		 */
		public static function sources( array &$appData, string $locale ): array {

			$list = [];

			foreach( array_slice( \Nino\Modules\Theme::takeSources( $appData ), 0, self::SOURCES ) as $source )
				$list[] = [
					'kind'			=> (string) $source['kind'],
					'key'				=> self::_clean( (string) $source['key'], \Nino\Components::NAME_LENGTH ),
					'version'		=> self::_clean( (string) $source['version'], 32 ),
					'name'			=> self::_clean( \Nino\Features::localized( $source['name'], $locale ), 120 ),
					'license'		=> self::_clean( (string) $source['license'], 32 ),
					'original'	=> $source['original'] === true,
				];

			return $list;
		}

		/**
		 *	What one source has to take, for the screen of the dialog: for each group it has a part of, what the part holds - and what the working theme has of it, so that the dialog can say what is
		 *	replaced and what rests where the feature of the group is off. Words only
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$locale				The language of the labels
		 *	@param		string		$kind					shipped, installed or own
		 *	@param		string		$key					The key of the source
		 *
		 *	@return 	array											'problem' => as Theme::sourceParts() says it; 'source' => [ 'kind', 'key', 'version', 'name' ]; 'parts' => the part of the page first, where the source has one - its looks are of the component page, and the screen offers them and no part of it -, then [ [ 'group', 'label', 'known' => whether the project has the group,
		 *																	'has' => whether the working theme has a part of it, 'mine' => the looks of that part as component.look, 'mods' => the additions of that part as [ 'component', 'word' ], 'named' => how many places name them, 'contract', 'tokens', 'css', 'standard', 'looks' => [ [ 'component', 'look', 'label', 'taken' => whether the working theme has the word, 'refused' => '' or component (the group has no such component) or limit (the component has the most looks a part may) ], ... ] ], ... ]
		 */
		public static function sourceParts( array &$appData, string $locale, string $kind, string $key ): array {

			$read = \Nino\Modules\Theme::sourceParts( $appData, $kind, $key );
			$answer = [ 'problem' => $read['problem'], 'source' => null, 'parts' => [] ];

			if( is_array( $read['source'] ) === true )
				$answer['source'] = [
					'kind'			=> (string) $read['source']['kind'],
					'key'				=> self::_clean( (string) $read['source']['key'], \Nino\Components::NAME_LENGTH ),
					'version'		=> self::_clean( (string) $read['source']['version'], 32 ),
					'name'			=> self::_clean( \Nino\Features::localized( $read['source']['name'], $locale ), 120 ),
				];

			if( $read['problem'] !== null )
				return $answer;

			$files = \Nino\Modules\Theme::current( $appData )['files'];
			$groups = \Nino\Components::groups( $appData );
			$counts = [];

			// How many places name each look of the working theme's part, as the area Parts counts them: the hard dialog says it for the looks that go
			foreach( self::partList( $appData, $locale ) as $entry )
				foreach( $entry['looks'] as $own )
					$counts[$entry['group']] = ( $counts[$entry['group']] ?? 0 ) + (int) $own['named'];

			// The part of the page comes first: it has no group of the register - its one component is page - and the screen offers its looks and no part of it
			foreach( array_merge( $read['page'] === null ? [] : [ $read['page'] ], $read['parts'] ) as $part ) {

				$group = $part['group'];
				$page = $group === self::PAGE;
				$mine = json_decode( (string) ( $files[self::partPath( $group )] ?? '' ), true );
				$components = $page === true ? [ self::PAGE ] : ( isset( $groups[$group] ) === true ? array_map( 'strval', (array) $groups[$group]['components'] ) : null );
				$looks = [];

				foreach( array_slice( $part['looks'], 0, self::SOURCES ) as $look ) {

					$taken = is_array( $mine ) === true && is_array( $mine['looks'][$look['component']][$look['look']] ?? null ) === true;

					// What the check of the kernel refuses and the lab can tell beforehand, by what it mirrors itself: a component the group has none of, and a ninth look - no second rule, the kernel's stays the one
					// that decides (a group that is not in the register, whose feature is off, is not judged)
					$refused = $components !== null && in_array( $look['component'], $components, true ) === false ? 'component'
						: ( $taken === false && is_array( $mine ) === true && count( (array) ( $mine['looks'][$look['component']] ?? [] ) ) >= self::LOOKS ? 'limit' : '' );

					$looks[] = [
						'component'	=> self::_clean( $look['component'], \Nino\Components::NAME_LENGTH ),
						'look'			=> self::_clean( $look['look'], \Nino\Components::NAME_LENGTH ),
						'label'			=> self::_clean( \Nino\Features::localized( $look['label'], $locale ), 120 ),
						'taken'			=> $taken,
						'refused'		=> $refused,
					];
				}

				$kept = [];

				foreach( is_array( $mine['looks'] ?? null ) === true ? $mine['looks'] : [] as $component => $words )
					foreach( is_array( $words ) === true ? array_keys( $words ) : [] as $word )
						$kept[] = self::_clean( $component. '.'. $word, 2 * \Nino\Components::NAME_LENGTH + 1 );

				// The additions of that part go with it as the looks do: the word of each, which the screen names with the words of the lab
				$held = [];

				foreach( is_array( $mine['mods'] ?? null ) === true ? $mine['mods'] : [] as $component => $words )
					foreach( is_array( $words ) === true ? array_keys( $words ) : [] as $word )
						$held[] = [ 'component' => self::_clean( (string) $component, \Nino\Components::NAME_LENGTH ), 'word' => self::_clean( (string) $word, \Nino\Components::NAME_LENGTH ) ];

				$answer['parts'][] = [
					'group'			=> self::_clean( $group, \Nino\Components::NAME_LENGTH ),
					'label'			=> isset( $groups[$group] ) === true ? self::_clean( \Nino\Features::localized( $groups[$group]['label'] ?? '', $locale ), 120 ) : '',
					'known'			=> $page === true || isset( $groups[$group] ),
					'has'				=> isset( $files[self::partPath( $group )] ),
					'mine'			=> array_slice( $kept, 0, self::SOURCES ),
					'mods'			=> array_slice( $held, 0, self::SOURCES ),
					'named'			=> $counts[$group] ?? 0,
					'contract'	=> self::_clean( $part['contract'], 80 ),
					'tokens'		=> $part['tokens'],
					'css'				=> $part['css'],
					'standard'	=> array_map( static fn( string $look ): string => self::_clean( $look, \Nino\Components::NAME_LENGTH ), $part['standard'] ),
					'looks'			=> $looks,
				];
			}

			return $answer;
		}

		/**
		 *	The compiler's word for the part that was taken or touched, as the screen is given it: cut, with no control character
		 *
		 *	@param		array|null	$word					As Theme::take() answers 'part'
		 *
		 *	@return 	array|null								[ 'group', 'word' => applies, rests, absent or dropped, 'why', 'have', 'dropped' => [ [ 'token', 'value', 'why' ], ... ] ]; null for none
		 */
		public static function partWord( ?array $word ): ?array {

			if( $word === null )
				return null;

			return [
				'group'		=> self::_clean( (string) $word['group'], \Nino\Components::NAME_LENGTH ),
				'word'		=> self::_clean( (string) $word['word'], 20 ),
				'why'			=> self::_clean( (string) $word['why'], 20 ),
				'have'		=> self::_clean( (string) $word['have'], 32 ),
				'contract'	=> self::_clean( (string) $word['contract'], 80 ),
				'dropped'	=> array_map( static fn( array $one ): array => [ 'token' => self::_clean( $one['token'], 80 ), 'value' => self::_clean( $one['value'], 60 ), 'why' => self::_clean( $one['why'], 20 ) ], array_slice( $word['dropped'], 0, self::DROPPED ) ),
			];
		}

		/**
		 *	The path of what a request asks to take, made of words: a part by its group, a look by its group, component and word. A word that is no word of a group, a component or a look is none, and no
		 *	path the screen wrote is ever taken
		 *
		 *	@param		string		$group
		 *	@param		string		$component		'' for a part
		 *	@param		string		$look					'' for a part
		 *
		 *	@return 	string|null								parts/<group> or parts/<group>/looks/<component>.<look>.css; null where a word is none, or only one of component and look is told
		 */
		public static function takePath( string $group, string $component, string $look ): ?string {

			$word = static fn( string $text ): bool => strlen( $text ) <= \Nino\Components::NAME_LENGTH && preg_match( \Nino\Components::NAME, $text ) === 1;

			if( $word( $group ) === false || ( $component === '' ) !== ( $look === '' ) || ( $component !== '' && ( $word( $component ) === false || $word( $look ) === false ) ) )
				return null;

			return $component === '' ? 'parts/'. $group : 'parts/'. $group. '/looks/'. $component. '.'. $look. '.css';
		}

		/**
		 *	Whether the standard look of a component goes with the look: the look is the standard and its word is no look of the schema - a word of the schema stays a look of the component, the
		 *	own look was only its colouring
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$part					The part.json of the group, decoded
		 *	@param		string		$component
		 *	@param		string		$look
		 *
		 *	@return 	bool
		 */
		private static function _standardGoes( array &$appData, array $part, string $component, string $look ): bool {

			$schema = array_map( 'strval', (array) ( \Nino\Components::components( $appData )[$component]['looks'] ?? [] ) );

			return is_array( $part['standard'] ?? null ) === true && ( $part['standard'][$component] ?? null ) === $look && in_array( $look, $schema, true ) === false;
		}

		/**
		 *	How many templates draw the look as the standard look of their component - calls that name no look - where taking the look away takes the standard with it: the count of what
		 *	changes silently. 0 where the look is no standard that goes, where nobody draws it, or where nobody answers (the removal is hard then in any case)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$group
		 *	@param		string		$component
		 *	@param		string		$look
		 *
		 *	@return 	int
		 */
		public static function drawn( array &$appData, string $group, string $component, string $look ): int {

			$part = json_decode( (string) ( \Nino\Modules\Theme::current( $appData )['files'][self::partPath( $group )] ?? '' ), true );

			if( is_array( $part ) === false || self::_standardGoes( $appData, $part, $component, $look ) === false )
				return 0;

			$uses = self::uses( $appData );

			return $uses['known'] === false ? 0 : self::tally( $uses['bare'][$component] ?? self::_named( null ) );
		}

		/**
		 *	How many templates an entry of the finder counts: the pages, the frames, the others and the last states
		 *
		 *	@param		array			$entry				As uses() makes it
		 *
		 *	@return 	int
		 */
		public static function tally( array $entry ): int {

			return $entry['pages'] + $entry['frames'] + $entry['last'] + $entry['other'] + ( $entry['words'] ?? 0 );
		}

		/**
		 *	The files that take an addition away: the part.json of the group without the word, and without its component or its key mods where none is left
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$group				A group of the register
		 *	@param		string		$component
		 *	@param		string		$word					The word of the addition
		 *
		 *	@return 	array|null								path => the new bytes; null where the working theme has no such addition
		 */
		public static function modRemoval( array &$appData, string $group, string $component, string $word ): ?array {

			$path = self::partPath( $group );
			$part = json_decode( (string) ( \Nino\Modules\Theme::current( $appData )['files'][$path] ?? '' ), true );

			if( $group === self::PAGE || is_array( $part ) === false || is_array( $part['mods'][$component][$word] ?? null ) === false )
				return null;

			unset( $part['mods'][$component][$word] );

			if( $part['mods'][$component] === [] )
				unset( $part['mods'][$component] );

			if( $part['mods'] === [] )
				unset( $part['mods'] );

			return [ $path => (string) json_encode( $part, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n" ];
		}

		/**
		 *	The files that take a look away from the working theme: its entry in the part.json of the group - the component has no look key left where it was the last one, the part no
		 *	looks key, and a standard that was this look is no standard where the word is no look of the schema - and its css file. Nothing is written
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$group
		 *	@param		string		$component
		 *	@param		string		$look
		 *
		 *	@return 	array|null								path => the bytes of the part.json, and path => null for the css; null where the working theme has no such look
		 */
		public static function removal( array &$appData, string $group, string $component, string $look ): ?array {

			$files = \Nino\Modules\Theme::current( $appData )['files'];
			$path = self::partPath( $group );
			$part = json_decode( (string) ( $files[$path] ?? '' ), true );

			if( ( $group === self::PAGE ) !== ( $component === self::PAGE ) || is_array( $part ) === false || is_array( $part['looks'][$component][$look] ?? null ) === false )
				return null;

			unset( $part['looks'][$component][$look] );

			if( $part['looks'][$component] === [] )
				unset( $part['looks'][$component] );

			if( $part['looks'] === [] )
				unset( $part['looks'] );

			if( self::_standardGoes( $appData, $part, $component, $look ) === true ) {

				unset( $part['standard'][$component] );

				if( $part['standard'] === [] )
					unset( $part['standard'] );
			}

			$out = [ $path => (string) json_encode( $part, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n" ];
			$css = 'parts/'. $group. '/looks/'. $component. '.'. $look. '.css';

			if( isset( $files[$css] ) === true )
				$out[$css] = null;

			return $out;
		}

		/**
		 *	What the rule of the kernel finds in the css of a theme, for a screen to say in its own words: each finding with its code, the words it puts in and the line it
		 *	stands on. The first FINDINGS only, a sentence of the kernel as the fallback for a code the screen has no words for
		 *
		 *	@param		string		$css					The text of theme.css
		 *
		 *	@return 	array											[ [ 'code', 'params' => [ string, ... ], 'line' => int|null, 'text' ], ... ]; [] where the css keeps the rule
		 */
		public static function findings( string $css ): array {

			return array_map( static fn( array $found ): array => [
				'code'		=> (string) $found['code'],
				'params'	=> array_map( static fn( mixed $param ): string => self::_clean( (string) $param, 120 ), (array) $found['params'] ),
				'line'		=> is_int( $found['line'] ) === true ? $found['line'] : null,
				'text'		=> self::_clean( (string) $found['text'], 300 ),
			], array_slice( \Nino\Components::themeFindings( $css ), 0, self::FINDINGS ) );
		}

		/**
		 *	What is wrong with a theme.css that is to be saved: more than a theme holds, or what the rule of the kernel for the css of a theme finds. The css is not saved, nor drawn
		 *	by a preview that is made of it; the findings are the answer
		 *
		 *	@param		string		$css					The text of theme.css
		 *
		 *	@return 	array|null								null where the css is as a theme takes it; else [ 'code', 'params', 'findings' ]
		 */
		public static function cssProblem( string $css ): ?array {

			if( strlen( $css ) > \Nino\Packages::MAX_CSS )
				return [ 'code' => 'theme-lab_css_large', 'params' => [ intdiv( \Nino\Packages::MAX_CSS, 1024 ) ], 'findings' => [] ];

			$findings = self::findings( $css );

			return $findings === [] ? null : [ 'code' => 'theme-lab_css', 'params' => [ count( $findings ) ], 'findings' => $findings ];
		}

		/**
		 *	What is wrong with a theme.json that is to be saved: it is the working theme's with its details changed. Its key and its source are the working theme's; what it
		 *	says of the brand is the working theme's own, nothing, or what the project holds in Design - the one way the values of Design get into a theme, and only as the person
		 *	asked for it; the words, the version and the licence are of the kind a theme takes and the check of the kernel decides the rest, where they are written
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$bytes				The draft
		 *	@param		string		$working			The theme.json of the working theme
		 *
		 *	@return 	array|null								null where all is as it should be; else [ 'code', 'params' ]
		 */
		private static function _infoProblem( array &$appData, string $bytes, string $working ): ?array {

			$json = json_decode( $bytes, true );
			$held = json_decode( $working, true );
			$held = is_array( $held ) === true ? $held : [];

			if( is_array( $json ) === false )
				return [ 'code' => 'theme-lab_detail', 'params' => [ self::INFO ] ];

			foreach( array_keys( $json ) as $key )
				if( in_array( $key, array_merge( self::DETAILS, self::KEPT ), true ) === false )
					return [ 'code' => 'theme-lab_detail', 'params' => [ self::_clean( (string) $key, 40 ) ] ];

			foreach( self::KEPT as $key )
				if( self::_sorted( [ $key => $json[$key] ?? null ] ) !== self::_sorted( [ $key => $held[$key] ?? null ] ) )
					return [ 'code' => 'theme-lab_detail', 'params' => [ $key ] ];

			foreach( [ 'name', 'description' ] as $key )
				if( array_key_exists( $key, $json ) === true && is_string( $json[$key] ) === false && ( is_array( $json[$key] ) === false || array_filter( $json[$key], static fn( mixed $text, mixed $locale ): bool => is_string( $text ) === false || is_string( $locale ) === false, ARRAY_FILTER_USE_BOTH ) !== [] ) )
					return [ 'code' => 'theme-lab_detail', 'params' => [ $key ] ];

			foreach( [ 'version', 'license' ] as $key )
				if( array_key_exists( $key, $json ) === true && is_string( $json[$key] ) === false )
					return [ 'code' => 'theme-lab_detail', 'params' => [ $key ] ];

			$brand = $json['brand'] ?? [];

			if( is_array( $brand ) === false )
				return [ 'code' => 'theme-lab_detail', 'params' => [ 'brand' ] ];

			$brand = self::_sorted( $brand );

			if( $brand !== [] && $brand !== self::_sorted( (array) ( $held['brand'] ?? [] ) ) && $brand !== self::_sorted( self::taken( (array) ( $held['brand'] ?? [] ), self::project( $appData ) ) ) )
				return [ 'code' => 'theme-lab_brand', 'params' => [] ];

			return null;
		}

		/**
		 *	What the screen of the area Details is given: the bytes of the theme.json and of the theme.css of the working theme, its picture as a data address, what the project holds
		 *	for the brand - the values it set in Design, read and not changed - and the languages of the site that a text is written in
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											[ 'info' => theme.json, 'css' => theme.css, 'picture' => the data address, '' for none, 'project' => key => value, 'locales' => [ code, ... ] ]
		 */
		public static function details( array &$appData ): array {

			$files = \Nino\Modules\Theme::current( $appData )['files'];
			$picture = (string) ( $files[self::PICTURE] ?? '' );
			$locales = array_values( array_map( 'strval', \Nino\Locales::getTextLocales( $appData ) ) );

			return [
				'info'			=> (string) ( $files[self::INFO] ?? '' ),
				'css'				=> (string) ( $files[self::CSS] ?? '' ),
				'picture'		=> $picture === '' ? '' : self::address( $picture ),
				'project'		=> self::project( $appData ),
				'brandKeys'	=> \Nino\Modules\Design\Brand::KEYS,
				'locales'		=> $locales === [] ? [ \Nino\Locales::getNativeLocale( $appData ) ] : $locales,
			];
		}

		/**
		 *	The data address of a picture of a theme
		 *
		 *	@param		string		$webp					The bytes of preview.webp
		 *
		 *	@return 	string
		 */
		public static function address( string $webp ): string {
			return 'data:image/webp;base64,'. base64_encode( $webp );
		}

		/**
		 *	The files of the working theme as a theme of its own: its theme.json says the key and the name a person gave. The one place the key and the name of a theme are written
		 *	by this feature; every other file is the working theme's as it is on the disk, the draft of the screen is not in it
		 *
		 *	@param		array			$files				As Theme::current() answers them
		 *	@param		string		$key					The key, \Nino\Feature::slug() of the name
		 *	@param		string		$name					The name
		 *
		 *	@return 	array											path => bytes
		 */
		public static function named( array $files, string $key, string $name ): array {

			$json = json_decode( (string) ( $files[self::INFO] ?? '' ) );
			$json = $json instanceof \stdClass ? $json : new \stdClass();
			$json->key = $key;
			$json->name = $name;
			$files[self::INFO] = (string) json_encode( $json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n";

			return $files;
		}

		/**
		 *	The brand that the button takes the project's values into: the suggestion the theme has, key by key, with the values the project set laid over it - a key the project sets
		 *	wins, a key it does not set keeps the theme's value. Both sides are held to Design\Brand::KEYS
		 *
		 *	@param		array 		$theme				The brand of the working theme's theme.json
		 *	@param		array 		$project			What the project holds (self::project())
		 *
		 *	@return 	array
		 */
		public static function taken( array $theme, array $project ): array {

			$keys = array_flip( \Nino\Modules\Design\Brand::KEYS );

			return array_merge( array_intersect_key( $theme, $keys ), array_intersect_key( $project, $keys ) );
		}

		/**
		 *	What the project holds of the brand in Design: the values of the brand, never the controls of size, text and space, which a brand is not (Design\Brand::KEYS)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array
		 */
		public static function project( array &$appData ): array {
			return array_intersect_key( \Nino\Modules\Design::values( $appData ), array_flip( \Nino\Modules\Design\Brand::KEYS ) );
		}

		/**
		 *	A text with no control character and cut, for a sentence of an answer
		 *
		 *	@param		string		$text
		 *	@param		int				$most					The characters it is cut to
		 *
		 *	@return 	string
		 */
		private static function _clean( string $text, int $most ): string {
			return mb_substr( (string) preg_replace( '/[\x00-\x1F\x7F]/u', '', mb_scrub( $text ) ), 0, $most );
		}

		/**
		 *	The groups of components that have a demo, for the choice of what the preview shows
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$locale				The language of the labels
		 *
		 *	@return 	array											[ [ 'key' => the group, 'label' => its name ], ... ] in the order they were registered
		 */
		public static function demos( array &$appData, string $locale ): array {

			$demos = [];

			foreach( \Nino\Components::groups( $appData ) as $group => $declared )
				if( $declared['demo'] !== '' )
					$demos[] = [ 'key' => (string) $group, 'label' => \Nino\Features::localized( $declared['label'], $locale ) ];

			return $demos;
		}
	}
}

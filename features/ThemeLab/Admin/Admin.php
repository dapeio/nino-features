<?php
declare(strict_types=1);
/**
 *	Nino									A compact filesystembased php framework
 *	Modules\ThemeLab\Admin	The /_admin panel of the ThemeLab feature - see docs/features.md, "The panel"
 *
 *	@package							Dape/Nino
 *	@author								David Perchermeier <mail@dape.io>
 *	@link									https://github.com/dapeio/nino
 */
namespace Nino\Modules\ThemeLab {

	use Nino\Modules\Theme;
	use Nino\Modules\ThemeLab as Feature;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	ThemeLab\Admin		The panel "Theme lab": the work surface at the working theme and the draft that its preview draws
	 *
	 *										theme-lab/list answers whether the website is a theme website, the working theme (key, name, version), its stamp, the pages the preview may show and the groups
	 *										of components that have a demo. Looking changes nothing. theme-lab/preview takes the draft - the text files that differ from the working theme, and the stamp they were
	 *										made on - and hands it to the kernel's preview (\Nino\Preview::issue(), the kind Feature::KIND), which answers the token and the query that make a request for a page
	 *										of the website draw the draft; the token the screen holds goes with the next draft, so that it is renewed and not made anew. A website that is no theme website refuses
	 *										it with the code theme-lab_no_theme; a stamp that is not the one of the working theme with theme-lab_changed, after which the screen reads the theme anew; files that
	 *										are no text files, or that make no theme laid over the working theme, with theme-lab_files and theme-lab_refused; a draft larger than the preview keeps with
	 *										theme-lab_large. theme-lab/list also answers the tokens of the page and of every group that has components with tokens, with the part.json of the working theme, and cssSet, the custom properties that the stylesheets of the working theme declare (a token among them is set by the CSS of the theme). theme-lab/save writes the changed
	 *										part.json files of the draft (parts/<group>/part.json and parts/page/part.json, and in them only the tokens) through Theme::write(), soft and on the stamp the screen read - a part that holds only its contract is removed and a part with no tokens has no key tokens (Feature::emptied()); a value that
	 *										\Nino\Components::validValue() refuses is 400 at the field files, and a stamp that is not the working theme's is 409 theme-lab_changed. The preview writes nothing to the working
	 *										theme. The save writes the theme.css of the draft whole or not at all: the rule of the kernel for the css of a theme says its findings, with their lines, in the answer
	 *										(theme-lab_css), and theme-lab/css asks the same rule without writing; and the theme.json of the draft, whose key and source are the working theme's and whose brand is the working
	 *										theme's, none, or the values the project holds in Design - the one way they come into a theme. theme-lab/list answers the bytes of both files, the picture as a data address, the
	 *										values of Design and the languages of the site. theme-lab/picture makes the preview.webp of a screenshot (Theme::picture()) and writes it, soft. theme-lab/keep keeps the working
	 *										theme under the key its new name makes (Theme::keep()): a key that is taken is theme-lab_exists with what is there, and how = replace puts the new one in its place. theme-lab/download answers
	 *										the working theme as the file Theme packs (Theme::pack()). Every writing action carries the stamp the screen read, and every action asks for the right of the panel.
	 *
	 *										The area Styles: theme-lab/list also answers the looks of the components (Feature::looks(): the looks of the schema, the looks of the working theme with their css, their directions and the standard
	 *										of each component, and its additions with the axes of the kernel and the attribute of the component that says an axis already) and the words of the directions the kernel has, what the pages and the frames name of them (Feature::uses(), the answer of the Builder through Theme::uses()) and the maintenance mode, as the panel Theme
	 *										says it. The save takes the part.json of a group with its looks, its additions and its standard and the css of a look, soft and on the stamp, and answers the looks anew; an addition the working theme has stays in it (a save that leaves one out is theme-lab_part); theme-lab/css asks
	 *										the rule of the kernel for the css of a look where it is told the group. theme-lab/remove takes an addition away with the word in mod - a hard change always, the state first (the occasion remove-mod), never with the maintenance mode, and theme-lab_mod_hard where the request does not say it knows - and a look away: soft where no page names it, and a hard change - the state
	 *										first (Theme::change(), the occasion remove-look) - where a template does or nobody can say, which the request has to say it knows (hard), with the maintenance mode as
	 *										the panel Theme offers it; a look that is named and was not said to be is refused with theme-lab_used and what names it
	 *
	 *										The area Parts: theme-lab/list also answers the parts of the working theme (Feature::partList(): the source of each, its contract, its css, whether it applies or rests and why).
	 *										The save takes the part.css of a group of the register that the working theme has a part for, soft and on the stamp, held to the rule of the kernel for a part with the
	 *										components of the group (theme-lab_part_css, its findings in the answer; theme-lab/css asks it where it is told the group). theme-lab/remove-part takes the whole part away - its
	 *										part.json, its part.css and its looks - as a hard change that the request has to say it knows (hard, else theme-lab_hard), the state first (Theme::change(), the occasion
	 *										remove-part) and the maintenance mode as the panel Theme offers it; the group draws the standard part of its feature afterwards. The part of the page is none to take away
	 *										(theme-lab_part_page), a group the working theme has no part of is theme-lab_no_part
	 *
	 *										Taking from a theme: theme-lab/sources lists the themes there are to take from - the delivered one, the installed ones, the own ones, not the working theme - and theme-lab/source what one of
	 *										them has to take, in words. theme-lab/take takes a part or a look of it as a copy with its source (Theme::take()): the request names the kind and the key of the source and what is taken by
	 *										its group, and for a look its component and word - the path is made here (Feature::takePath()) and is never the screen's. A part replaces the working theme's whole and is a hard change that the request
	 *										has to say it knows (hard, else theme-lab_take_hard), the state first (the occasion take-part) and the maintenance mode as the panel Theme offers it. A look is soft: a word the part has
	 *										is theme-lab_taken, and how = replace puts the look of the source in its place. The answer says whether the part applies, rests, is absent or has values left out. A theme that has
	 *										nothing at the name is theme-lab_take_missing and what is no part or look is theme-lab_take_path
	 *
	 *										The area Blocks (Block, theme-lab/block-*): theme-lab/list also answers the blocks of the working theme (Sheet::listed(): the folder blocks/<key>/ of each, its side, category and state, the
	 *										blocks of features it hides) and what the finder says of them (uses.blocks). theme-lab/block-make makes a block from a name, a category and a side, theme-lab/block-open, -preview,
	 *										-save, -offer, -notation and -keys are the requests of the editor of the Builder that works on the sheet of a block, theme-lab/block-rename gives it another key where no template
	 *										names it, and theme-lab/block-remove takes it away: soft where no template names it, a hard change (the state first, the occasion remove-block) where one does or nobody can say.
	 *										theme-lab/block-order writes the order of the blocks of one place, the header or the footer: the rank of each, 10, 20 ..., in one soft write.
	 *										theme-lab/block-unlisted hides a block of the pages from the choice where a page is built, or shows it: "unlisted": true in block.json, or no such key; a block that pages use is hidden without a question, and the block of a header or a footer is refused. Soft.
	 *										Every one writes through Theme, on the stamp, and asks for the right of the panel
	 *
	 *										The block pool (BlockPool, theme-lab/pool-list, theme-lab/pool-tile and theme-lab/pool-take): the first lists the blocks of every source - the pool and the themes there are to take from - in one
	 *										answer, each block with the source it is of, the second makes the draft of the tile of one block (the preview of the kernel, drawn live in the stylesheet of the working theme) and the
	 *										third takes one as a copy, of a theme as Theme::take() does (the form blocks/<key>), of the pool as Theme::takeFolder() does, soft, on the stamp. A key that the project or the working theme holds is taken as -2, -3 ... (a key only a feature holds is kept) and
	 *										the answer says it (as); the answer also lists the looks the copy names that the working theme has not, each with whether the same theme has it - to be fetched with theme-lab/take - or
	 *										not, when the block draws the standard look; for a block of the pool it is the looks the block brings (parts/), each fetched by theme-lab/take with the kind pool and the block, soft. The own pool of the project is written by theme-lab/pool-copy (a block of the working theme into it, after the
	 *										question of what it replaces and of the looks it leaves behind), theme-lab/pool-duplicate and theme-lab/pool-remove, and theme-lab/pool-download answers the whole pool as the file that replaces the
	 *										folders pool/ and pool-looks/ of this feature in its repository: see the class BlockPool; theme-lab/pool-tile also draws a block of the working theme (the kind working) and theme-lab/demo-tile the demo
	 *										of a group of it. The answer of the Builder's hook for keeping a block is the lab's too (Keep): see its class
	 *
	 *										The look pool (LookPool, theme-lab/lookpool-list, -tile, -take, -copy, -duplicate and -remove): the entries of the pool of looks - one look of a component each - listed with their directions and the words of the directions, drawn as a tile (the demo of the
	 *										group of the component, in the working theme with the look), imported into the working theme as a copy, and the own pool of the project written from a look of the working theme and from an entry: see the
	 *										class LookPool
	 *										The variants of a block (Block, theme-lab/variant-*): theme-lab/variant-make makes one - empty or as a copy of another template of the block, at most as many as the kernel takes -,
	 *										-rename gives it another label and, where no template names it, another key, -order puts them in the order block.json has them in, and -remove takes one away: soft where no
	 *										template names it, a hard change (the state first, the occasion remove-variant) where one does or nobody can say. Each template is a sheet of its own: theme-lab/block-open,
	 *										-preview and -save take the name of the variant, and the texts and the pictures stay the block's. Every one writes through Theme, on the stamp, and asks for the right of the panel
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Admin {

		// The words a name and a key are cut to
		private const int NAME = 120;

		public static function perm(): string {
			return Feature::PERM;
		}

		public static function actions(): array {

			return [
				'theme-lab/list'		=> [ self::class, 'apiList' ],
				'theme-lab/preview'	=> [ self::class, 'apiPreview' ],
				'theme-lab/save'		=> [ self::class, 'apiSave' ],
				'theme-lab/css'			=> [ self::class, 'apiCss' ],
				'theme-lab/picture'	=> [ self::class, 'apiPicture' ],
				'theme-lab/keep'		=> [ self::class, 'apiKeep' ],
				'theme-lab/download'	=> [ self::class, 'apiDownload' ],
				'theme-lab/remove'	=> [ self::class, 'apiRemove' ],
				'theme-lab/remove-part'	=> [ self::class, 'apiRemovePart' ],
				'theme-lab/sources'	=> [ self::class, 'apiSources' ],
				'theme-lab/source'	=> [ self::class, 'apiSource' ],
				'theme-lab/take'		=> [ self::class, 'apiTake' ],
			] + Block::actions() + BlockPool::actions() + LookPool::actions();
		}

		/**
		 *	The line of the activity log for an action that was made: the shell asks for it after an answer with status 200 and writes it. The line is English, and names what the request
		 *	names; a change that failed after its state was saved is written where it fails (see apiRemove()). The other actions write none
		 *
		 *	@param		string		$action				The action of the request
		 *	@param		array 		$data					What the request posted
		 *
		 *	@return 	string										The line, '' for an action that has none
		 */
		public static function log( string $action, array $data ): string {

			if( $action === 'theme-lab/take' ) {

				$component = \Nino\Admin\Admin::postString( $data, 'component' );

				return ( $component === '' ? 'Take part "'. \Nino\Admin\Admin::postString( $data, 'group' ). '"' : 'Take look "'. $component. '.'. \Nino\Admin\Admin::postString( $data, 'look' ). '" of "'. \Nino\Admin\Admin::postString( $data, 'group' ). '"' )
					. ( \Nino\Admin\Admin::postString( $data, 'kind' ) === BlockPool::KIND ? ' from the block "'. \Nino\Admin\Admin::postString( $data, 'block' ). '" of the block pool' : ' from the theme "'. \Nino\Admin\Admin::postString( $data, 'key' ). '"' );
			}

			if( str_starts_with( $action, 'theme-lab/block-' ) === true || str_starts_with( $action, 'theme-lab/variant-' ) === true )
				return Block::log( $action, $data );

			if( str_starts_with( $action, 'theme-lab/pool-' ) === true )
				return BlockPool::log( $action, $data );

			if( str_starts_with( $action, 'theme-lab/lookpool-' ) === true )
				return LookPool::log( $action, $data );

			if( $action === 'theme-lab/remove-part' )
				return 'Remove part "'. \Nino\Admin\Admin::postString( $data, 'group' ). '" from the working theme';

			if( $action === 'theme-lab/remove' && \Nino\Admin\Admin::postString( $data, 'mod' ) !== '' )
				return 'Remove addition "'. \Nino\Admin\Admin::postString( $data, 'mod' ). '" of "'. \Nino\Admin\Admin::postString( $data, 'component' ). '" from the working theme';

			return $action === 'theme-lab/remove'
				? 'Remove look "'. \Nino\Admin\Admin::postString( $data, 'look' ). '" of "'. \Nino\Admin\Admin::postString( $data, 'component' ). '" from the working theme'
				: '';
		}

		// The surface of the lab and the level the editor of the Builder is hosted in for the sheet of a block (see Block)
		public static function panes(): array {
			return [ 'theme-lab-list', 'theme-lab-sheet' ];
		}

		public static function nav(): array {
			return [ 'theme-lab', '/_admin/theme-lab/nav', 58 ];
		}

		// The sign of the rail entry: Lucide flask-conical, geometry and no view
		public static function icon(): string {
			return '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2v6a2 2 0 0 0 .245.96l5.51 10.08A2 2 0 0 1 18 22H6a2 2 0 0 1-1.755-2.96l5.51-10.08A2 2 0 0 0 10 8V2"/><path d="M6.453 15h11.094"/><path d="M8.5 2h7"/></svg>';
		}

		public static function assets(): array {
			return [ \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/admin.js' ), \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/admin-blocks.js' ), \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/admin-take.js' ), \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/admin-pool.js' ), \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/admin.css' ) ];
		}

		public static function text(): string {
			return \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/text' );
		}

		/**
		 *	The screen: the working theme and what the preview may show. Nothing is changed
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiList( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$locale = \Nino\Admin\Admin::sessionLocale( $appData );
			$website = Theme::working( $appData );
			$theme = $website === true ? Theme::current( $appData )['theme'] : null;
			$stamp = Theme::stamp( $appData );

			\Nino\Http::ok( $request, [
				'website'	=> $website,
				'stamp'		=> $stamp,
				'theme'		=> $website === false ? null : [
					'key'			=> self::_shown( is_array( $theme ) === true ? $theme['key'] ?? '' : '' ),
					'name'		=> self::_shown( is_array( $theme ) === true ? \Nino\Features::localized( $theme['name'] ?? '', $locale ) : '' ),
					'version'	=> self::_shown( is_array( $theme ) === true ? $theme['version'] ?? '' : '', 32 ),
				],
				'pages'		=> array_map( static fn( array $page ): array => [ 'path' => $page['path'], 'title' => self::_shown( $page['title'] ) ] + ( isset( $page['portal'] ) === true ? [ 'portal' => true ] : [] ), $website === true ? Feature::pages( $appData ) : [] ),
				'demos'		=> array_map( static fn( array $demo ): array => [ 'key' => $demo['key'], 'label' => self::_shown( $demo['label'] ) ], $website === true ? Feature::demos( $appData, $locale ) : [] ),
				'tokens'	=> $website === true ? Feature::tokens( $appData, $locale ) : [],
				'cssSet'	=> $website === true ? Feature::cssSet( $appData ) : [],
				'looks'		=> $website === true ? Feature::looks( $appData, $locale ) : [],
				'uses'		=> $website === true ? Feature::uses( $appData ) : [ 'known' => false, 'looks' => [], 'bare' => [], 'blocks' => [] ],
				'blocks'	=> $website === true ? Sheet::listed( $appData, $locale ) : [],
				'blockMeta'	=> $website === true ? Block::meta( $appData, $locale ) : [ 'categories' => [], 'limits' => [], 'shell' => false ],
				'frames'	=> $website === true ? Feature::frames( $appData ) : [],
				'partList'	=> $website === true ? Feature::partList( $appData, $locale ) : [],
				'mode'		=> Theme\Admin::mode( $appData ),
				'limits'	=> [ 'looks' => Feature::LOOKS, 'label' => Feature::LABEL ],
				'directions'	=> \Nino\Components::DIRECTIONS,
			] + ( $website === true ? Feature::details( $appData ) : [] ) );
		}

		/**
		 *	The draft as a preview: the token the screen draws the website with. The files are the text files that differ from the working theme; laid over it they have to make a
		 *	theme, which the kernel's check of a theme says. Nothing of it is written to the working theme
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiPreview( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();

			if( Theme::working( $appData ) === false ) {
				\Nino\Http::fail( $request, 409, 'the project is no theme website', 'theme-lab_no_theme' );
				return;
			}

			if( \Nino\Admin\Admin::postString( $data, 'stamp' ) !== Theme::stamp( $appData ) ) {
				\Nino\Http::fail( $request, 409, 'the working theme was changed meanwhile', 'theme-lab_changed' );
				return;
			}

			$files = $data['files'] ?? [];

			if( is_array( $files ) === false || array_filter( $files, static fn( mixed $bytes, mixed $path ): bool => is_string( $bytes ) === false || is_string( $path ) === false || $path === '', ARRAY_FILTER_USE_BOTH ) !== [] ) {
				\Nino\Http::fail( $request, 400, 'the files of the draft are no text files', 'theme-lab_files', [], 'files' );
				return;
			}

			$draft = [ 'files' => $files, 'stamp' => Theme::stamp( $appData ) ];
			$encoded = json_encode( $draft, JSON_UNESCAPED_SLASHES );

			if( $encoded === false || strlen( $encoded ) > \Nino\Preview::MAX_BYTES ) {
				\Nino\Http::fail( $request, 413, 'the draft is larger than a preview keeps', 'theme-lab_large', [ (int) ( \Nino\Preview::MAX_BYTES / 1048576 ) ], 'files' );
				return;
			}

			// What is laid over the working theme has to be a theme: the check is the one of the kernel, over the files as the preview will have them
			if( $files !== [] && ( $problem = \Nino\Packages::check( $appData, \Nino\Packages::THEME, array_replace( Theme::current( $appData )['files'], $files ) ) ) !== null ) {
				\Nino\Http::fail( $request, 400, 'the files of the draft make no theme: '. Theme::why( $problem ), 'theme-lab_refused', [ self::_shown( (string) ( $problem['path'] ?? '' ), 120 ), self::_shown( (string) ( $problem['code'] ?? '' ), 40 ) ], 'files' );
				return;
			}

			$token = \Nino\Preview::issue( $appData, Feature::KIND, self::perm(), $draft, \Nino\Admin\Admin::postString( $data, 'token' ) );

			if( $token === '' ) {
				\Nino\Http::fail( $request, 500, 'the preview could not be written' );
				return;
			}

			\Nino\Http::ok( $request, [ 'token' => $token, 'query' => \Nino\Preview::QUERY. '='. $token, 'ttl' => \Nino\Preview::TTL ] );
		}

		/**
		 *	Save the draft: the files that differ from the working theme are written to it, as they are, and the website is built from the result. No question and no state - the
		 *	change is soft. The screen says the stamp it read; a working theme that is not as it was then is not written to and the answer is theme-lab_changed. What is written is
		 *	checked first, and a draft that holds a file this screen does not save, a part that differs in more than its tokens, a token the project does not have or a value its
		 *	kind does not take is refused whole (theme-lab_path, theme-lab_part, theme-lab_token, theme-lab_value). The files are written by Theme in their one form, so that a draft
		 *	that changes nothing changes no byte. Only files of the working theme are written: nothing of Design and nothing of the project
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiSave( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();

			if( Theme::working( $appData ) === false ) {
				\Nino\Http::fail( $request, 409, 'the project is no theme website', 'theme-lab_no_theme' );
				return;
			}

			// The stamp the screen read goes to the write, which is checked under the lock of the writers
			$stamp = \Nino\Admin\Admin::postString( $data, 'stamp' );

			if( $stamp !== Theme::stamp( $appData ) ) {
				\Nino\Http::fail( $request, 409, 'the working theme was changed meanwhile', 'theme-lab_changed' );
				return;
			}

			$files = $data['files'] ?? [];

			if( is_array( $files ) === false || array_filter( $files, static fn( mixed $bytes, mixed $path ): bool => is_string( $bytes ) === false || is_string( $path ) === false || $path === '', ARRAY_FILTER_USE_BOTH ) !== [] ) {
				\Nino\Http::fail( $request, 400, 'the files of the draft are no text files', 'theme-lab_files', [], 'files' );
				return;
			}

			if( ( $problem = Feature::problem( $appData, $files ) ) !== null ) {
				self::_refused( $request, $problem );
				return;
			}

			$files = Feature::emptied( $appData, $files );
			$done = $files === [] ? [ 'problem' => null, 'written' => [] ] : Theme::write( $appData, $files, $stamp );

			if( $done['problem'] !== null ) {
				self::_failed( $request, $done['problem'] );
				return;
			}

			$details = Feature::details( $appData );

			\Nino\Http::ok( $request, [ 'stamp' => Theme::stamp( $appData ), 'written' => array_values( array_map( 'strval', $done['written'] ) ), 'parts' => Feature::parts( $appData ), 'info' => $details['info'], 'css' => $details['css'],
				'looks' => Feature::looks( $appData, \Nino\Admin\Admin::sessionLocale( $appData ) ), 'uses' => Feature::uses( $appData ), 'partList' => Feature::partList( $appData, \Nino\Admin\Admin::sessionLocale( $appData ) ) ] );
		}

		/**
		 *	What the rule of the kernel finds in a css: nothing is changed, nothing is drawn. The screen asks it once the hand has rested, so that a css the rule refuses is said at the
		 *	field, with the lines, and is kept out of the draft. A css larger than a theme holds is refused with its own code
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiCss( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$group = \Nino\Admin\Admin::postString( $data, 'group' );

			// The css of a look is held to the rule for a part, with the components of its group, and the css of a look of the page - the request names the look - to the rule of a look of the page; the css of the theme to the rule for a theme
			$problem = $group === '' ? Feature::cssProblem( \Nino\Admin\Admin::postString( $data, 'css' ) ) : self::_lookCss( $appData, $group, \Nino\Admin\Admin::postString( $data, 'css' ), \Nino\Admin\Admin::postString( $data, 'look' ) );

			// A css is judged by its findings; a path, a size or a word of a look that is none is a refusal of its own
			if( $problem !== null && in_array( $problem['code'], [ 'theme-lab_path', 'theme-lab_css_large', 'theme-lab_look_regular', 'theme-lab_look_word' ], true ) === true ) {
				self::_refused( $request, $problem );
				return;
			}

			\Nino\Http::ok( $request, [ 'findings' => $problem['findings'] ?? [] ] );
		}

		/**
		 *	The picture of the theme: a screenshot is made a preview.webp by Theme (Theme::picture()) and written to the working theme, soft, on the stamp the screen read. A file that
		 *	did not arrive, one above what the kernel takes for an upload and one Theme cannot make a picture of are refused with their words, and nothing is written. The picture is
		 *	no part of the draft - a text file is - it is a file that is sent, and the answer carries the stamp after the write, which the draft the screen holds goes on with
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiPicture( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$stamp = self::_stamp( $appData, $request );

			if( $stamp === null )
				return;

			$failure = \Nino\Admin\Admin::uploadError( $_FILES['file'] ?? null );

			if( $failure !== null ) {
				\Nino\Http::fail( $request, $failure['status'], $failure['error'], $failure['code'], $failure['params'] );
				return;
			}

			$tmp = $_FILES['file']['tmp_name'] ?? null;
			$size = is_string( $tmp ) === true ? (int) @filesize( $tmp ) : 0;

			// The size is looked at before the file is read: a file above what the kernel takes is never in memory
			if( $size > \Nino\Images::MAX_UPLOAD_BYTES ) {
				\Nino\Http::fail( $request, 400, 'the picture is refused: image_too_large', 'image_too_large', [ \Nino\Images::MAX_UPLOAD_BYTES / 1048576 ] );
				return;
			}

			$made = $size < 1 ? [ 'failure' => [ 400, 'the file is empty', 'theme_picture_empty', [] ] ] : Theme::picture( $appData, (string) @file_get_contents( (string) $tmp ) );

			if( isset( $made['webp'] ) === false ) {

				[ $status, $message, $code, $params ] = $made['failure'];

				\Nino\Http::fail( $request, (int) $status, (string) $message, str_starts_with( (string) $code, 'theme_picture_' ) === true ? 'theme-lab_'. substr( (string) $code, 6 ) : (string) $code, array_map( 'strval', (array) $params ) );
				return;
			}

			$done = Theme::write( $appData, [ Feature::PICTURE => $made['webp'] ], $stamp );

			if( $done['problem'] !== null ) {
				self::_failed( $request, $done['problem'] );
				return;
			}

			\Nino\Http::ok( $request, [ 'stamp' => Theme::stamp( $appData ), 'picture' => Feature::address( $made['webp'] ) ] );
		}

		/**
		 *	Keep the working theme as a theme of its own: its name, as a person gave it, makes the key (\Nino\Feature::slug()), and Theme keeps the files of the working theme - as they
		 *	are on the disk, with every part, style and block, and not the draft of the screen - below the own themes (Theme::keep()). The lab names no catalogue: where the key is taken the
		 *	answer is theme-lab_exists with what is there, and the screen asks whether to replace it or to give another name (how = replace). A key a shipped or an installed theme has is
		 *	never taken over: Theme keeps the theme under the next free one, which the answer says. The working theme stays what it was. On the stamp the screen read
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiKeep( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$stamp = self::_stamp( $appData, $request );

			if( $stamp === null )
				return;

			$name = trim( self::_shown( \Nino\Admin\Admin::postString( $data, 'name' ) ) );
			$key = \Nino\Feature::slug( $name, \Nino\Components::NAME_LENGTH );

			if( $key === '' ) {
				\Nino\Http::fail( $request, 400, 'the name makes no key: it has no letter or digit', 'theme-lab_name', [], 'name' );
				return;
			}

			$how = \Nino\Admin\Admin::postString( $data, 'how' ) === 'replace' ? 'replace' : '';
			$working = Theme::current( $appData );

			if( $working['problem'] !== null ) {
				Theme\Admin::refuse( $request, $working['problem'] );
				return;
			}

			$done = Theme::keep( $appData, Feature::named( $working['files'], $key, $name ), $how );

			if( ( $done['problem']['code'] ?? '' ) === 'exists' ) {

				\Nino\Http::fail( $request, 409, 'a theme of the own themes has the key '. $key, 'theme-lab_exists', [ $key ], 'name' );
				$request['/nino/http/response']['body'] += [ 'taken' => [ 'key' => $key, 'version' => self::_shown( (string) ( $done['taken']['version'] ?? '' ), 32 ), 'time' => (int) ( $done['taken']['time'] ?? 0 ) ] ];
				return;
			}

			if( $done['problem'] !== null ) {
				self::_failed( $request, $done['problem'] );
				return;
			}

			\Nino\Http::ok( $request, [ 'key' => self::_shown( $done['key'] ), 'asked' => $key, 'version' => self::_shown( $done['version'], 32 ), 'replaced' => $done['replaced'] ] );
		}

		/**
		 *	The working theme as a file: the files of the folder as Theme packs them (Theme::pack()), the same bytes for the same files, under the name <key>-<version>.tar.gz, a source in the theme.json that names the theme itself left out. A POST that
		 *	the screen sends into a frame it reads back, so that a refusal - a stamp that is not the working theme's among them - is said. On the stamp the screen read: what is
		 *	downloaded is the theme the screen shows. Nothing is written
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiDownload( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$stamp = self::_stamp( $appData, $request );

			if( $stamp === null )
				return;

			$working = Theme::current( $appData );

			if( $working['problem'] !== null ) {
				Theme\Admin::refuse( $request, $working['problem'] );
				return;
			}

			$packed = Theme::pack( $appData, $working['dir'], true );

			if( $packed['problem'] !== null ) {
				self::_failed( $request, $packed['problem'] );
				return;
			}

			\Nino\Http::download( $request, $packed['bytes'], $packed['file'], 'application/gzip' );
		}

		/**
		 *	Take a look away from the working theme: its entry in the part.json of the group and its css. A look that no template names is taken away as a save writes - soft, no state. A look that
		 *	a page, a header or a footer names, or one that the Builder holds only in the last state of a template, or one that nobody can say anything of (nobody answers the hook of what the pages
		 *	use), is taken away by a hard change: the request has to say it knows (hard), else the answer is theme-lab_used with the templates that name it and nothing is changed; a state is saved
		 *	first (Theme::change(), the occasion remove-look) and the website goes into the maintenance mode for the change where the request asks and the account may. A page that names the look
		 *	afterwards draws the standard of the component. On the stamp the screen read
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiRemove( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$stamp = self::_stamp( $appData, $request );

			if( $stamp === null )
				return;

			$group = \Nino\Admin\Admin::postString( $data, 'group' );
			$component = \Nino\Admin\Admin::postString( $data, 'component' );
			$look = \Nino\Admin\Admin::postString( $data, 'look' );
			$mod = \Nino\Admin\Admin::postString( $data, 'mod' );

			// An addition is taken away as a hard change always: the state is saved first and the request has to say it knows (hard); the screen counts the pages that write the word (Theme::uses(), 'mods') for its question
			if( $mod !== '' ) {
				self::_removeMod( $appData, $request, $data, $stamp, $group, $component, $mod );
				return;
			}

			$files = Feature::removal( $appData, $group, $component, $look );

			if( $files === null ) {
				\Nino\Http::fail( $request, 409, 'the working theme has no such look', 'theme-lab_no_look', [ self::_shown( $component. '.'. $look, 90 ) ] );
				return;
			}

			// What names the look is read here, outside the lock of Theme that the write below takes and outside the lock of the Builder that a page is saved under: the two do not know one another. A
			// page that is saved between this reading and the write - and that names the look - is not seen by a soft removal; the look is then taken away from a template that has just named it, which
			// draws the standard look from then on and is no breakage (a look that a template names and the theme lacks is drawn as the standard). The hard path is no safer in this, it only has the
			// state saved first, and a hard change made on a page that was named a moment ago is told by the pages the list names after it
			$used = Feature::used( $appData, $component, $look );
			$drawn = Feature::drawn( $appData, $group, $component, $look );
			$hard = $used === null || Feature::tally( $used ) > 0 || $drawn > 0;
			$maintenance = ( $data['maintenance'] ?? false ) === true;

			if( $hard === true && ( $data['hard'] ?? false ) !== true ) {

				if( $used !== null && Feature::tally( $used ) === 0 )
					\Nino\Http::fail( $request, 409, 'the look is the standard look of calls', 'theme-lab_drawn', [ self::_shown( $component. '.'. $look, 90 ), $drawn ] );
				else
					\Nino\Http::fail( $request, 409, 'the look is named by templates', 'theme-lab_used', [ self::_shown( $component. '.'. $look, 90 ), $used === null ? 0 : Feature::tally( $used ) ] );

				if( is_array( $request['/nino/http/response']['body'] ?? null ) === true )
					$request['/nino/http/response']['body'] += [ 'used' => $used ];

				return;
			}

			// The tick reaches what another right guards: the maintenance mode
			if( $hard === true && $maintenance === true && Theme::maintenanceMay( $appData ) === false ) {
				\Nino\Http::fail( $request, 403, 'not allowed', 'not_allowed' );
				return;
			}

			$done = $hard === true ? Theme::change( $appData, $files, $stamp, 'remove-look', $component. '.'. $look, $maintenance ) : Theme::write( $appData, $files, $stamp ) + [ 'state' => '', 'maintenance' => null ];

			// A removal of a look, hard or soft: whatever the failure was - before the state was saved or after - the screen is told the state ('' where none) and the mode, as the removal of a part tells it, and reads the theme anew
			if( $done['problem'] !== null ) {

				$actor = \Nino\Auth::getCurrentUser( $appData );

				if( $done['state'] !== '' && $actor !== false )
					\Nino\Admin\Admin::record( $appData, $actor['mail'], 'Remove look "'. $look. '" of "'. $component. '" failed: '. Theme::why( $done['problem'] ) );

				self::_failed( $request, $done['problem'], [ 'state' => $done['state'], 'mode' => Theme\Admin::mode( $appData ) ] );
				return;
			}

			\Nino\Http::ok( $request, [
				'stamp'				=> Theme::stamp( $appData ),
				'hard'				=> $hard,
				'state'				=> $done['state'],
				'maintenance'	=> $done['maintenance'],
				'removed'			=> [ 'component' => self::_shown( $component, 40 ), 'look' => self::_shown( $look, 40 ) ],
				'parts'				=> Feature::parts( $appData ),
				'looks'				=> Feature::looks( $appData, \Nino\Admin\Admin::sessionLocale( $appData ) ),
				'uses'				=> Feature::uses( $appData ),
				'partList'		=> Feature::partList( $appData, \Nino\Admin\Admin::sessionLocale( $appData ) ),
				'mode'				=> Theme\Admin::mode( $appData ),
			] );
		}

		/**
		 *	Take an addition away: theme-lab/remove with the word in mod. It is a hard change - the state of the theme is saved first (Theme::change(), the occasion remove-mod with component.word) - because
		 *	the pages that write the word are drawn without it afterwards; the screen asks with their number (Theme::uses(), 'mods'); the request says it knows (hard), else theme-lab_mod_hard. The maintenance mode is never switched on for it: an addition holds values alone. The answer is that of a look that was taken away
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *	@param		array			$data					What the request posted
		 *	@param		string		$stamp				The stamp the screen read, checked
		 *	@param		string		$group
		 *	@param		string		$component
		 *	@param		string		$mod					The word of the addition
		 *
		 *	@return 	void
		 */
		private static function _removeMod( array &$appData, array &$request, array $data, string $stamp, string $group, string $component, string $mod ): void {

			$files = Feature::modRemoval( $appData, $group, $component, $mod );

			if( $files === null ) {
				\Nino\Http::fail( $request, 409, 'the working theme has no such addition', 'theme-lab_no_look', [ self::_shown( $component. '.'. $mod, 90 ) ] );
				return;
			}

			if( ( $data['hard'] ?? false ) !== true ) {
				\Nino\Http::fail( $request, 409, 'taking an addition away needs to be confirmed', 'theme-lab_mod_hard', [ self::_shown( $component. '.'. $mod, 90 ) ] );
				return;
			}

			// An addition holds values and nothing else: taking one away needs no maintenance mode, and a request that asks for it is not given it
			$done = Theme::change( $appData, $files, $stamp, 'remove-mod', $component. '.'. $mod, false );

			if( $done['problem'] !== null ) {

				$actor = \Nino\Auth::getCurrentUser( $appData );

				if( $done['state'] !== '' && $actor !== false )
					\Nino\Admin\Admin::record( $appData, $actor['mail'], 'Remove addition "'. $mod. '" of "'. $component. '" failed: '. Theme::why( $done['problem'] ) );

				self::_failed( $request, $done['problem'], [ 'state' => $done['state'], 'mode' => Theme\Admin::mode( $appData ) ] );
				return;
			}

			\Nino\Http::ok( $request, [
				'stamp'				=> Theme::stamp( $appData ),
				'hard'				=> true,
				'state'				=> $done['state'],
				'maintenance'	=> $done['maintenance'],
				'removed'			=> [ 'component' => self::_shown( $component, 40 ), 'mod' => self::_shown( $mod, 40 ) ],
				'parts'				=> Feature::parts( $appData ),
				'looks'				=> Feature::looks( $appData, \Nino\Admin\Admin::sessionLocale( $appData ) ),
				'uses'				=> Feature::uses( $appData ),
				'partList'		=> Feature::partList( $appData, \Nino\Admin\Admin::sessionLocale( $appData ) ),
				'mode'				=> Theme\Admin::mode( $appData ),
			] );
		}

		/**
		 *	Take a part away from the working theme: the whole of parts/<group>/ - its part.json with the tokens, the looks and the source, its part.css and the css of its looks. It is a hard change
		 *	whatever the part holds: the request has to say it knows (hard), else the answer is theme-lab_hard and nothing is changed; a state is saved first (Theme::change(), the occasion remove-part)
		 *	and the website goes into the maintenance mode for the change where the request asks and the account may. The group draws the standard part of its feature afterwards - where its
		 *	feature is on - and a page that names a look of the part draws the standard look of the component. The part of the page is none to take away. On the stamp the screen read
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiRemovePart( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$stamp = self::_stamp( $appData, $request );

			if( $stamp === null )
				return;

			$group = \Nino\Admin\Admin::postString( $data, 'group' );

			if( $group === Feature::PAGE ) {
				\Nino\Http::fail( $request, 409, 'the part of the page cannot be removed', 'theme-lab_part_page' );
				return;
			}

			$files = Feature::partRemoval( $appData, $group );

			if( $files === null ) {
				\Nino\Http::fail( $request, 409, 'the working theme has no such part', 'theme-lab_no_part', [ self::_shown( $group, 90 ) ] );
				return;
			}

			if( ( $data['hard'] ?? false ) !== true ) {
				\Nino\Http::fail( $request, 409, 'taking a part away is a hard change', 'theme-lab_hard', [ self::_shown( $group, 90 ) ] );
				return;
			}

			$maintenance = ( $data['maintenance'] ?? false ) === true;

			// The tick reaches what another right guards: the maintenance mode
			if( $maintenance === true && Theme::maintenanceMay( $appData ) === false ) {
				\Nino\Http::fail( $request, 403, 'not allowed', 'not_allowed' );
				return;
			}

			$done = Theme::change( $appData, $files, $stamp, 'remove-part', $group, $maintenance );

			// A part is a hard change: whatever the failure was - before the state was saved or after - the screen is told the state ('' where none) and the mode, as the removal of a part tells it, and reads the theme anew
			if( $done['problem'] !== null ) {

				$actor = \Nino\Auth::getCurrentUser( $appData );

				if( $done['state'] !== '' && $actor !== false )
					\Nino\Admin\Admin::record( $appData, $actor['mail'], 'Remove part "'. $group. '" failed: '. Theme::why( $done['problem'] ) );

				self::_failed( $request, $done['problem'], [ 'state' => $done['state'], 'mode' => Theme\Admin::mode( $appData ) ] );
				return;
			}

			$locale = \Nino\Admin\Admin::sessionLocale( $appData );

			\Nino\Http::ok( $request, [
				'stamp'				=> Theme::stamp( $appData ),
				'hard'				=> true,
				'state'				=> $done['state'],
				'maintenance'	=> $done['maintenance'],
				'removed'			=> [ 'group' => self::_shown( $group, 40 ), 'files' => count( $files ), 'standard' => isset( \Nino\Components::groups( $appData )[$group] ) ],
				'parts'				=> Feature::parts( $appData ),
				'looks'				=> Feature::looks( $appData, $locale ),
				'uses'				=> Feature::uses( $appData ),
				'partList'		=> Feature::partList( $appData, $locale ),
				'mode'				=> Theme\Admin::mode( $appData ),
			] );
		}

		/**
		 *	The themes a part or a look can be taken from: the delivered one, the installed ones and the own ones, never the working theme. Looking changes nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiSources( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			if( Theme::working( $appData ) === false ) {
				\Nino\Http::fail( $request, 409, 'the project is no theme website', 'theme-lab_no_theme' );
				return;
			}

			\Nino\Http::ok( $request, [ 'sources' => Feature::sources( $appData, \Nino\Admin\Admin::sessionLocale( $appData ) ) ] );
		}

		/**
		 *	What one source has to take: its parts, each with its contract, its values, its css and its looks, and what the working theme has of it. The request names the kind and the key of the
		 *	source and nothing else; the answer has words only. A theme that is none, and the working theme, are refused with their codes. Looking changes nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiSource( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();

			if( Theme::working( $appData ) === false ) {
				\Nino\Http::fail( $request, 409, 'the project is no theme website', 'theme-lab_no_theme' );
				return;
			}

			$kind = \Nino\Admin\Admin::postString( $data, 'kind' );
			$key = \Nino\Admin\Admin::postString( $data, 'key' );
			$read = Feature::sourceParts( $appData, \Nino\Admin\Admin::sessionLocale( $appData ), $kind, $key );

			if( $read['problem'] !== null ) {
				self::_takeRefused( $request, $read['problem'] );
				return;
			}

			\Nino\Http::ok( $request, [ 'source' => $read['source'], 'parts' => $read['parts'], 'mode' => Theme\Admin::mode( $appData ) ] );
		}

		/**
		 *	Take a part or a look of another theme as a copy (Theme::take()): the request names the source by its kind and key and what is taken by words - the group, and for a look its component and
		 *	word -, and the path is made here, never read. A part replaces the part of the working theme whole and is a hard change: the request has to say it knows (hard), else the answer is
		 *	theme-lab_take_hard and nothing is changed; a state is saved first (the occasion take-part) and the website goes into the maintenance mode for the change where the request asks and the account
		 *	may. A look is soft: a word the part has is theme-lab_taken, and how = replace puts the look of the source in its place. The answer says what the build makes of the part: it applies,
		 *	it rests, it is absent, or values are left out. On the stamp the screen read
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiTake( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$stamp = self::_stamp( $appData, $request );

			if( $stamp === null )
				return;

			$group = \Nino\Admin\Admin::postString( $data, 'group' );
			$component = \Nino\Admin\Admin::postString( $data, 'component' );
			$look = \Nino\Admin\Admin::postString( $data, 'look' );
			$path = Feature::takePath( $group, $component, $look );

			// The page has looks to take, never a part: the part of the page is no part of a group, and its tokens are the area's of the page
			if( $path === null || ( $group === Feature::PAGE && $component !== Feature::PAGE ) ) {
				\Nino\Http::fail( $request, 409, 'this cannot be taken from another theme', 'theme-lab_take_path', [ self::_shown( $path ?? $group, 120 ) ] );
				return;
			}

			$kind = \Nino\Admin\Admin::postString( $data, 'kind' );
			$key = \Nino\Admin\Admin::postString( $data, 'key' );
			$hard = $component === '';
			$maintenance = $hard === true && ( $data['maintenance'] ?? false ) === true;

			if( $hard === true && ( $data['hard'] ?? false ) !== true ) {
				\Nino\Http::fail( $request, 409, 'taking a part from another theme is a hard change', 'theme-lab_take_hard', [ self::_shown( $group, 90 ) ] );
				return;
			}

			// The tick reaches what another right guards: the maintenance mode
			if( $maintenance === true && Theme::maintenanceMay( $appData ) === false ) {
				\Nino\Http::fail( $request, 403, 'not allowed', 'not_allowed' );
				return;
			}

			$done = $kind === BlockPool::KIND || $kind === BlockPool::FEATURES
				? BlockPool::takeLook( $appData, $key === ( $kind === BlockPool::KIND ? BlockPool::KEY : BlockPool::FEATURES ) ? \Nino\Admin\Admin::postString( $data, 'block' ) : '', $path, $stamp, \Nino\Admin\Admin::postString( $data, 'how' ), $kind )
				: Theme::take( $appData, $kind, $key, $path, $stamp, $maintenance, \Nino\Admin\Admin::postString( $data, 'how' ) );

			// A part is a hard change: whatever the failure was - before the state was saved or after - the screen is told the state ('' where none) and the mode, as the removal of a part tells it, and reads the theme anew
			if( $done['problem'] !== null ) {

				$actor = \Nino\Auth::getCurrentUser( $appData );

				if( $done['state'] !== '' && $actor !== false )
					\Nino\Admin\Admin::record( $appData, $actor['mail'], 'Take part "'. $group. '" from the theme "'. $key. '" failed: '. Theme::why( $done['problem'] ) );

				self::_takeRefused( $request, $done['problem'], $hard === true || $done['state'] !== '' || $done['maintenance'] !== null ? [ 'state' => $done['state'], 'mode' => Theme\Admin::mode( $appData ) ] : [] );
				return;
			}

			$locale = \Nino\Admin\Admin::sessionLocale( $appData );

			\Nino\Http::ok( $request, [
				'stamp'				=> Theme::stamp( $appData ),
				'hard'				=> $done['hard'],
				'state'				=> $done['state'],
				'maintenance'	=> $done['maintenance'],
				'taken'				=> [ 'group' => self::_shown( $group, 40 ), 'component' => self::_shown( $component, 40 ), 'look' => self::_shown( $look, 40 ), 'source' => [ 'key' => self::_shown( $key, 40 ), 'name' => self::_shown( \Nino\Features::localized( $done['source']['name'] ?? '', $locale ) ), 'version' => self::_shown( (string) ( $done['source']['version'] ?? '' ), 32 ) ] ],
				'part'				=> Feature::partWord( $done['part'] ),
				'parts'				=> Feature::parts( $appData ),
				'looks'				=> Feature::looks( $appData, $locale ),
				'uses'				=> Feature::uses( $appData ),
				'partList'		=> Feature::partList( $appData, $locale ),
				'mode'				=> Theme\Admin::mode( $appData ),
			] );
		}

		/**
		 *	What the rule of the kernel finds in the css of a look of a group, for the field of the look: the css of a group that the register does not have is refused. The page is a group
		 *	of its own here: its css is the css of a look - the request names the word - and the page has no css besides
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$group
		 *	@param		string		$css
		 *	@param		string		$look					The word of the look of the page; '' for none
		 *
		 *	@return 	array|null								As ThemeLab::lookCss() answers it; a refusal with the code theme-lab_path for a group that is none
		 */
		private static function _lookCss( array &$appData, string $group, string $css, string $look ): ?array {

			if( $group === Feature::PAGE )
				return Feature::lookCssProblem( $appData, $group, Feature::PAGE, $look, $css );

			if( isset( \Nino\Components::groups( $appData )[$group] ) === false )
				return [ 'code' => 'theme-lab_path', 'params' => [ self::_shown( 'parts/'. $group, 120 ) ] ];

			return Feature::lookCss( $appData, $group, $css );
		}

		/**
		 *	The stamp a writing request carries, held to the working theme: the answer where the project is no theme website or the stamp is not the working theme's is the refusal
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	string|null								The stamp; null where the request was answered with a refusal
		 */
		private static function _stamp( array &$appData, array &$request ): ?string {

			if( Theme::working( $appData ) === false ) {
				\Nino\Http::fail( $request, 409, 'the project is no theme website', 'theme-lab_no_theme' );
				return null;
			}

			$stamp = \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'stamp' );

			if( $stamp !== Theme::stamp( $appData ) ) {
				\Nino\Http::fail( $request, 409, 'the working theme was changed meanwhile', 'theme-lab_changed' );
				return null;
			}

			return $stamp;
		}

		/**
		 *	A refusal of Theme answered as the panel Theme says it, a stamp that was not the working theme's by the code of the lab
		 *
		 *	@param		array 		&$request			(reference) Current server request
		 *	@param		array			$problem			What a method of Theme answered under 'problem'
		 *	@param		array			$more					What the screen is to know besides the refusal
		 *
		 *	@return 	void
		 */
		private static function _failed( array &$request, array $problem, array $more = [] ): void {

			if( ( $problem['code'] ?? '' ) === 'changed' )
				\Nino\Http::fail( $request, 409, 'the working theme was changed meanwhile', 'theme-lab_changed' );
			else
				Theme\Admin::refuse( $request, $problem, $more );
		}

		/**
		 *	The refusal of taking from a theme: a path that is none, what the source does not have, the working theme as a source and a look the part has already are the codes of the lab; the rest is the
		 *	panel Theme's - a theme that is gone, a stamp that is not the working theme's, a fault of the result as the kernel says it
		 *
		 *	@param		array 		&$request			(reference) Current server request
		 *	@param		array			$problem			What a method of Theme answered under 'problem'
		 *	@param		array			$more					What the screen is to know besides the refusal
		 *
		 *	@return 	void
		 */
		private static function _takeRefused( array &$request, array $problem, array $more = [] ): void {

			$words = [ 'unknown' => [ 'theme-lab_take_path', 'this cannot be taken from another theme' ], 'missing' => [ 'theme-lab_take_missing', 'the theme has nothing of this name to take' ],
				'exists' => [ 'theme-lab_taken', 'the working theme has the look' ] ];
			$code = (string) ( $problem['code'] ?? '' );

			if( isset( $words[$code] ) === false ) {
				self::_failed( $request, $problem, $more );
				return;
			}

			\Nino\Http::fail( $request, 409, $words[$code][1], $words[$code][0], $code === 'exists' ? [ self::_shown( (string) ( $problem['params'][0] ?? '' ), 90 ) ] : [ self::_shown( $code === 'unknown' ? (string) ( $problem['path'] ?? '' ) : (string) ( $problem['params'][0] ?? '' ), 120 ) ] );

			if( $more !== [] && is_array( $request['/nino/http/response']['body'] ?? null ) === true )
				$request['/nino/http/response']['body'] += $more;
		}

		/**
		 *	The refusal of a draft that cannot be saved: its code and words at the field files, and the findings of the rule for a css that holds them
		 *
		 *	@param		array 		&$request			(reference) Current server request
		 *	@param		array			$problem			As ThemeLab::problem() answers it
		 *
		 *	@return 	void
		 */
		private static function _refused( array &$request, array $problem ): void {

			\Nino\Http::fail( $request, 400, 'the draft cannot be saved: '. $problem['code'], $problem['code'], array_map( 'strval', $problem['params'] ), 'files' );

			if( isset( $problem['findings'] ) === true )
				$request['/nino/http/response']['body'] += [ 'findings' => $problem['findings'] ];
		}

		/**
		 *	A text of the project as the screen is given it: cut, and with no control character
		 *
		 *	@param		mixed			$text
		 *	@param		int				$most					The characters it is cut to
		 *
		 *	@return 	string
		 */
		private static function _shown( mixed $text, int $most = self::NAME ): string {
			return is_string( $text ) === true ? mb_substr( (string) preg_replace( '/[\x00-\x1F\x7F]/', '', $text ), 0, $most ) : '';
		}
	}
}

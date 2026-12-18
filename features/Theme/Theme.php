<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\Theme				see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules {

	use Nino\Modules\Theme\Compiler;
	use Nino\Modules\Theme\Convert;
	use Nino\Modules\Theme\Frames;
	use Nino\Modules\Theme\Package;
	use Nino\Modules\Theme\Picture;
	use Nino\Modules\Theme\Sources;
	use Nino\Modules\Theme\Staging;
	use Nino\Modules\Theme\States;
	use Nino\Modules\Theme\Store;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Theme							The working theme of the project and what is built from it
	 *
	 *										A theme is a folder in the form that \Nino\Packages holds every theme to: theme.json, theme.css, parts, looks, blocks. The working theme
	 *										is that folder in private/data/theme/current/; a project that has a theme.json there is a theme website. This feature reads it
	 *										and writes it file by file (Store), builds from it the stylesheet private/assets/theme.css and the looks private/data/theme/live/looks.php with the
	 *										report private/data/theme/live/report.php (Compiler), names the themes it can be taken from (Sources), takes one of them as the
	 *										working theme (activate()), packs a theme as a file and unpacks one (Package) and makes the picture of a theme (Picture).
	 *
	 *										The website reads the two built files and never the folder; a request of a visitor builds nothing. Whoever changes the folder - a
	 *										write(), an activation, the developer by hand or with git - is seen by the next build: build() builds where the stamp of the folder is
	 *										not the one of the report. The writers are held apart by one lock; reading takes none. A change of several files that stops midway - a failing disk,
	 *										a killed process - leaves a mark (UNFINISHED): the build refuses and the report and the panel name it, every change is refused with the code unfinished, and a whole
	 *										activation ends it (see Store::write()).
	 *
	 *										init() puts the output into the site where the project is a theme website - a working theme with its theme.json: the stylesheet into the bundle,
	 *										the looks into the register of the components from looks.php alone, the blocks of the working theme into the blocks of the project - and
	 *										answers the suggestion of the brand with the brand of its theme.json and the roles of the brand it paints (roles()). Only a request of the workbench by a signed-in account builds, when the
	 *										stamp of the folder is not the one of the report; a request of a visitor builds nothing, except once where the stylesheet is not there at all
	 *										(a looks.php or a report that is missing is made by the next request of the workbench).
	 *
	 *										A website of the setup wizard becomes a theme website by convert(), once: after a backup of the kernel it replaces the three templates of the unit and, where the theme names the header or the footer, takes the project's own over (adoptFrames()), empties
	 *										the stylesheet of the project and takes the theme Nino as the working theme (see Convert).
	 *
	 *										The install unit puts the theme Nino into private/data/theme/start/, which is a delivery and no theme the site reads. Where the project
	 *										has no theme.json in the working theme, the first writer, build or check of a request (Store::under(), working()) makes the delivery the working
	 *										theme whole; where it has one, the delivery is removed and the working theme is not touched. The folder is gone either way.
	 *
	 *										A theme file becomes an own theme through keep(): in the lock of the writers it holds the key to the rule of the own themes - a free key is kept, a key of the own
	 *										themes asks for Replace or Keep both, a key of a delivered or an installed theme is kept under the next free key - and writes the folder aside with a name that
	 *										begins with a dot, then puts it in place; no more than OWN_MOST own themes are kept. A file that was chosen is held, for the session and the account that sent it,
	 *										until it is shown and answered (stage(), staged(), unstage(), sweepStages(); see Staging), and read() checks it without writing anything. removeOwn() takes an own theme
	 *										away, never the working one.
	 *
	 *										A part or a look of another theme - a source: the delivered one, an installed one, an own one, never the working theme - is taken as a copy (take()): the part of a group
	 *										replaces the part of the working theme whole, as a hard change, and a look is put beside the looks of the part, soft; both say where they came from ('source') and nothing
	 *										follows the source afterwards. What a source has to take is read by sourceParts(); the sources there are to take from are takeSources().
	 *
	 *										The answers of the methods that change something are maps with 'problem' in them: null where it was done, else
	 *										[ 'code' => a key of WHY or of \Nino\Packages::WHY, 'path' => the file it is about, '' for none, 'params' => [ ... ] ] - why() makes the English
	 *										sentence of it for the log, a panel says it in its words by the code.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Theme {

		// Where Theme keeps what it holds, below the data of the project: the working theme, the themes of the project, what is built, the lock of the writers
		public const string DIR = '/data/theme';
		public const string CURRENT = '/data/theme/current';
		public const string OWN = '/data/theme/own';
		public const string STATES = '/data/theme/states';
		public const string LIVE = '/data/theme/live';
		public const string LOOKS = '/data/theme/live/looks.php';
		public const string REPORT = '/data/theme/live/report.php';
		public const string MAP = '/data/theme/live/frames.php';
		public const string LOCK = '/data/theme/state.lock';

		// The most themes the own themes of the project hold
		public const int OWN_MOST = 200;

		// The lock of a conversion: it is outside the folder of the theme, which may be a link
		public const string LOCK_CONVERT = '/_admin/theme-convert';
		public const string UNFINISHED = '/data/theme/unfinished.php';

		// What the conversion of a website of the setup wizard sets aside: the templates it replaces and its stylesheet, as they were
		public const string BEFORE = '/data/theme/before';

		// The stylesheet the website reads: the file the kernel gives the layer of the theme (\Nino\Modules\Assets)
		public const string SHEET = '/assets/theme.css';

		// The hook that asks what the pages and the frames of the project name: the blocks with their variants and the looks of the components, each with the number of pages and
		// of frames that name it. An answer is a map [ 'blocks' => block => variant ('' for block.tpl) => [ 'pages' => n, 'frames' => n ], 'looks' => component => look => [ 'pages' => n, 'frames' => n ],
		// 'bare' => component => [ 'pages' => n, 'frames' => n ] for the calls of the component that name no look and so draw its standard ]; an entry may say more (the names of the templates, how many
		// only a last state of the Builder holds). A callback is handed what the ones before it answered and answers the whole map. Nobody answering is no naming (uses()). An activation puts what the new theme lacks of it into its answer
		public const string USES = '/theme/uses';

		// The hook this feature answers: the frames of the website - the header and the footer the theme names, and the forms of the blocks of the working theme that a page may choose (Frames::answer()). The
		// answer is a map side => [ 'standard' => null or [ 'word' => '', 'block', 'variant' ('' for block.tpl), 'label' => locale => "block · form", 'hidden' => false, 'own' => whether the file frame-<side>.tpl is built by
		// this feature ], 'forms' => [ [ 'word', 'block', 'variant', 'label', 'hidden' ], ... ] ] for header and footer, built from live/frames.php; no entry at all where no build has written the map and where the project is
		// no theme website. The word is what a page writes behind frame-<side>- in [frame /templates/frame-<side>-<word>], '' being the standard. A caller that wants the form of a word asks this hook and reads no file of this feature
		public const string FRAMES = '/theme/frames';

		// The sides of a page that have a frame: the kernel's list
		public const array SIDES = [ 'header', 'footer' ];

		// The right to work in the panel and through its actions, which no role gets by itself, and the kind of the drafts of a preview: { files: path => bytes, all
		// the files of a theme } as Theme::draft() takes them
		public const string PERM = '/_admin/theme/manage';
		public const string KIND = 'theme';

		// The bundle the stylesheet joins, and the place the workbench answers from
		private const string BUNDLE = '/.cache/style.css';
		private const string WORKBENCH = '/_admin';

		// The style element a preview draws in place of the link to the bundle; what stands before its end is how it begins
		private const string PREVIEW_STYLE = '<style data-nino-theme-preview>[[css]]</style>';

		// The files of a draft of this request, null for a request that holds none, the looks that draft gives (what the compiler would write as looks.php, in memory, null
		// until asked for), and the plain link of the bundle, which a draft replaces in the template of the bundle for the rest of the process
		private static ?array $_draft = null;
		private static ?array $_draftLooks = null;
		private static ?string $_link = null;

		// Where the callers that hold a draft of their own say it, in the data of the request: [ [ kind, right, whether the draft holds the changed files only ], ... ]
		private const string DRAFTS = './nino/theme/drafts';

		// The theme the feature delivers, below the folder of the feature, and the folder the install unit puts it into in a project: a delivery, never a theme the site reads
		public const string SHIPPED = '/install/data/theme/start';
		public const string START = '/data/theme/start';

		// What take() takes, by the path it is asked for: the part of a group, a look of a group (its group, component and word), and the part.json of a group in a theme
		private const string TAKE_PART = '#^parts/([a-z][a-z0-9]*(?:-[a-z0-9]+)*)$#D';
		private const string TAKE_LOOK = '#^parts/([a-z][a-z0-9]*(?:-[a-z0-9]+)*)/looks/([a-z][a-z0-9]*(?:-[a-z0-9]+)*)\.([a-z][a-z0-9]*(?:-[a-z0-9]+)*)\.css$#D';
		private const string TAKE_JSON = '#^parts/([a-z][a-z0-9]*(?:-[a-z0-9]+)*)/part\.json$#D';

		// What take() takes of a block: the folder of a block of the source, by its key
		private const string TAKE_BLOCK = '#^blocks/([a-z][a-z0-9]*(?:-[a-z0-9]+)*)$#D';

		// The most blocks sourceBlocks() lists of a source
		public const int SOURCE_BLOCKS = 200;

		// Why a change is not made, beside what \Nino\Packages::WHY says of a file of a theme: one sentence each, %s where a name goes. Where the answer has a path, the
		// sentence is the rest of one that begins with it
		public const array WHY = [
			'unreadable'			=> 'the folder of the working theme cannot be read',
			'busy'						=> 'another change of the working theme is running',
			'mark'						=> 'the mark of a change that did not end is no file; it has to be taken away by hand',
			'unfinished'			=> 'a change of several files of the working theme did not end; an activation of a theme that is whole ends it',
			'unlockable'			=> 'the working theme cannot be locked for a change',
			'unknown'					=> 'there is no part, look or block of this form to take from another theme',
			'missing'					=> 'the theme "%s" has nothing of this name to take',
			'state'						=> 'a state of the project cannot be saved before the change; nothing was changed',
			'converted'				=> 'the project is a theme website already',
			'unit'						=> 'the templates of the feature are not there',
			'backup'					=> 'the backup of the project was refused (%s): %s; nothing was changed',
			'backup_busy'			=> 'a backup or a restore is running, so no backup could be made; nothing was changed',
			'backup_disk'			=> 'the disk has too little room for the backup of the project (about %s MB needed, %s MB free); nothing was changed',
			'laid'						=> 'the file of the project cannot be written',
			'frames_mode'			=> 'the website is in the maintenance mode: the backup before the header and the footer are replaced would hold the mode; end the mode first',
			'convert_open'		=> 'the state names the backup of a conversion that is not ended, and is not deleted',
			'convert_mode'		=> 'a conversion stopped and its first backup is gone, and the website is in the maintenance mode: a backup then would hold the mode; end the mode first',
			'convert_mode_on'	=> 'the website is in the maintenance mode: the backup before the conversion would hold the mode; end the mode first',
			'nostate'					=> 'there is no state "%s"',
			'notheme'					=> 'the state "%s" holds no theme, only the values of Design',
			'changed'					=> 'the working theme was changed meanwhile',
			'source'					=> 'there is no theme "%s" among the %s sources',
			'write'						=> 'the file cannot be written',
			'keepwrite'				=> 'the file cannot be written into the own themes',
			'ownremove'				=> 'the own theme "%s" cannot be removed',
			'remove'					=> 'the file cannot be removed',
			'swap'						=> 'the file of the output cannot be swapped',
			'exists'					=> 'there is a folder for the theme "%s" already',
			'archive'					=> 'the archive is refused: %s',
			'archive-large'		=> 'the archive is larger than %s bytes',
			'many'						=> 'the own themes hold %s themes, the most they may hold',
			'working'					=> 'the theme "%s" is the working theme and is not taken away',
			'stage'						=> 'the file of the theme cannot be held for the preview',
			'unstaged'				=> 'no file of a theme is held for this session and this account',
		];

		/**
		 *	Where the project is a theme website: the stylesheet joins the bundle where it is there, the looks, the blocks and the suggestion of the brand are answered, and
		 *	the first stage of a request is watched. Nothing else of a project: a project with no working theme has none of it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			// A request begins without a preview: the hook of the request says whether it asks for one
			self::$_draft = self::$_draftLooks = null;

			if( self::working( $appData ) === false )
				return;

			if( \Nino\Filesystem::fileExists( $appData, self::SHEET ) === true )
				\Nino\Html::addAsset( $appData, self::BUNDLE, self::SHEET );

			foreach( [
				[ \Nino\Components::LOOKS, 'looks' ],
				[ \Nino\Blocks::HOOK, 'blocks' ],
				[ Design::SUGGESTION, 'suggestion' ],
				[ Design::ROLES, 'roles' ],
				[ self::FRAMES, 'frames' ],
				[ '/nino/http/request', 'request' ],
			] as [ $hook, $method ] )
				if( in_array( [ self::class, $method ], \Nino\Callbacks::registered( $appData, $hook ), true ) === false )
					\Nino\Callbacks::registerCallback( $appData, $hook, [ self::class, $method ] );
		}

		/**
		 *	The panels of this feature
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											The classes of the panels
		 */
		public static function adminPanels( array &$appData ): array {
			return [ \Nino\Modules\Theme\Admin::class ];
		}

		/**
		 *	The looks the theme adds to a component and the look drawn where a page names none: what live/looks.php says of the component, and nothing of the folder - in a
		 *	request that holds a draft, what the compiler would write as looks.php from the files of the draft, made in memory and written nowhere. A file that
		 *	is not there, is no php or holds no entry for the component leaves what was asked as it is; so does one whose entry is none
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$asked				[ 'name' => the component, 'looks' => the list of words, 'standard' => the word ], and 'labels', 'grounds' and 'mods' where an earlier callback gave some
		 *
		 *	@return 	array											The same, with the looks added, the standard chosen, 'labels' => look => text or locale => text map and 'grounds' => look => the word of the ground it stands on;
		 *																'mods' => the list of the words of the additions where the theme gives the component some; for the page - the name page - 'hidden' as well: the looks that are not offered where a look is chosen, a list of words
		 */
		public static function looks( array &$appData, array $asked ): array {

			$mine = ( self::$_draft === null ? self::_looks( $appData ) : self::_draftLooks( $appData, self::$_draft ) )[(string) ( $asked['name'] ?? '' )] ?? null;

			// A component that has additions and no look is an entry with an empty 'looks': the compiler writes the key for every entry
			if( is_array( $mine ) === false || is_array( $mine['looks'] ?? null ) === false || ( isset( $mine['standard'] ) === true && is_string( $mine['standard'] ) === false ) )
				return $asked;

			$labels = [];

			foreach( $mine['looks'] as $look => $label )
				if( is_string( $look ) === true && ( is_string( $label ) === true || is_array( $label ) === true ) )
					$labels[$look] = $label;

			$grounds = [];

			foreach( (array) ( $mine['grounds'] ?? [] ) as $look => $word )
				if( is_string( $look ) === true && isset( $labels[$look] ) === true && is_string( $word ) === true )
					$grounds[$look] = $word;

			$answer = [
				'looks'			=> array_values( array_unique( array_merge( (array) ( $asked['looks'] ?? [] ), array_keys( $labels ) ) ) ),
				'standard'	=> $mine['standard'] ?? $asked['standard'] ?? 'regular',
				'labels'		=> $labels + (array) ( $asked['labels'] ?? [] ),
				'grounds'		=> $grounds + (array) ( $asked['grounds'] ?? [] ),
			] + $asked;

			// Only the looks of the page can be hidden
			if( ( $asked['name'] ?? '' ) === 'page' && is_array( $mine['hidden'] ?? null ) === true )
				$answer['hidden'] = array_values( array_filter( $mine['hidden'], static fn( mixed $look ): bool => is_string( $look ) === true && isset( $labels[$look] ) === true ) );

			// The additions of the component: the words of Components::MODS that the theme names, behind those an earlier callback gave. The kernel takes an answer that holds a word
			// that is none of them as no list at all, so only the words of the list are passed on
			if( is_array( $mine['mods'] ?? null ) === true ) {

				$all = array_merge( ...array_values( \Nino\Components::MODS ) );
				$given = is_array( $asked['mods'] ?? null ) === true && array_is_list( $asked['mods'] ) === true ? $asked['mods'] : [];
				$answer['mods'] = array_values( array_unique( array_merge( $given, array_filter( $mine['mods'], static fn( mixed $word ): bool => is_string( $word ) === true && in_array( $word, $all, true ) === true ) ) ) );
			}

			return $answer;
		}

		/**
		 *	The folder of the blocks of the working theme, as the blocks of the project that win against a block of a feature of the same key: the kernel reads it as the folder
		 *	of the project is read and checks every block in it. A working theme with no folder of blocks adds none
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$roots				The entries the callbacks before this one added
		 *
		 *	@return 	array											The same, and an entry for the folder of the blocks
		 */
		public static function blocks( array &$appData, array $roots ): array {

			$dir = Store::dir( $appData ). '/blocks';

			if( is_dir( $dir ) === false || is_link( $dir ) === true )
				return $roots;

			$roots[] = [ 'dir' => $dir, 'origin' => 'theme', 'label' => self::_label( Compiler::report( $appData )['theme']['name'] ?? null ), 'first' => true ];

			return $roots;
		}

		/**
		 *	The frames of the website, for the hook FRAMES: the standard frame and the forms of each side, as Frames::answer() says it, from the map the last build wrote. Nothing is read of the working
		 *	theme folder; where no build has written the map the answer is empty
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		mixed			$args					What the callbacks before this one answered
		 *
		 *	@return 	array											As the constant FRAMES says
		 */
		public static function frames( array &$appData, mixed $args = null ): array {
			return Frames::answer( $appData );
		}

		/**
		 *	The name of a theme as the label of its blocks: a text or a map of language => text of at most \Nino\Blocks::MAX_NAME characters with no control character, in a locale of the form xx_XX, which is what the kernel
		 *	takes of a label - a name that is longer or holds one is cut or cleaned here, since a theme file may carry one and the kernel says so in its log at every read of the blocks
		 *
		 *	@param		mixed			$name					The name as theme.json holds it
		 *
		 *	@return 	string|array							A text, or a map of language => text; 'Theme' where nothing of the name is left
		 */
		private static function _label( mixed $name ): string|array {

			$clean = static fn( mixed $text ): string => is_string( $text ) === true ? trim( mb_substr( (string) preg_replace( '/[\x00-\x1F\x7F]/', '', $text ), 0, \Nino\Blocks::MAX_NAME ) ) : '';

			if( is_array( $name ) === false )
				return $clean( $name ) !== '' ? $clean( $name ) : 'Theme';

			$label = [];

			foreach( $name as $locale => $text )
				if( preg_match( '/^[a-z]{2,3}_[A-Z]{2}$/D', (string) $locale ) === 1 && $clean( $text ) !== '' )
					$label[$locale] = $clean( $text );

			return $label === [] ? 'Theme' : $label;
		}

		/**
		 *	The brand the working theme suggests, for the hook of Design: what theme.json says, held to what Design takes. Nothing where it says none or says it wrongly
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		mixed			$args					What the callbacks before this one answered
		 *
		 *	@return 	array											key => value of the brand, [] for none
		 */
		public static function suggestion( array &$appData, mixed $args = null ): array {
			return self::brand( $appData );
		}

		/**
		 *	The roles of the brand the working theme paints, for the hook of Design: 'second' where the stylesheet the website reads (SHEET) has a var() of the second
		 *	colour - which holds the css of the theme, of its parts and looks and the colour tokens set to a role - or where a block of the working theme draws a
		 *	component of the tone secondary, which the part of Basis paints with the second colour; 'gradient-1' and 'gradient-2' where that stylesheet paints the gradient
		 *	(a var() of --page-gradient-<n>, which a token of the kind gradient set to it writes, or a class --ground-gradient-<n> of a component) or a block of the theme
		 *	draws a component on the ground gradient-<n>. Worked out at every answer from the files as they are; nothing is kept
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		mixed			$args					What the callbacks before this one answered: a list of roles
		 *
		 *	@return 	array											The list, with the roles added that the theme paints
		 */
		public static function roles( array &$appData, mixed $args = null ): array {

			$roles = is_array( $args ) === true ? $args : [];
			$sheet = (string) \Nino\Filesystem::getFileContent( $appData, self::SHEET, '' );
			$blocks = self::_blocksRoles( $appData );

			if( in_array( 'second', $roles, true ) === false && ( Design::usesSecond( $sheet ) === true || in_array( 'second', $blocks, true ) === true ) )
				$roles[] = 'second';

			foreach( array_merge( Design::usesGradients( $sheet ), $blocks ) as $role )
				if( $role !== 'second' && in_array( $role, $roles, true ) === false )
					$roles[] = $role;

			return $roles;
		}

		/**
		 *	Which roles a block of the working theme names: block.tpl or a variant of a folder of blocks/. A block has no css of its own; it paints the second colour through a
		 *	component of the tone secondary, and a gradient through a component on the ground gradient-<n>. A folder or a file that is a link is not read, as blocks() does not read it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											'second', 'gradient-1' and 'gradient-2', those the blocks name, in that order
		 */
		private static function _blocksRoles( array &$appData ): array {

			$dir = Store::dir( $appData ). '/blocks';

			if( is_dir( $dir ) === false || is_link( $dir ) === true )
				return [];

			$found = [];

			foreach( array_merge( glob( $dir. '/*/block.tpl' ) ?: [], glob( $dir. '/*/variants/*.tpl' ) ?: [] ) as $file ) {

				if( is_file( $file ) === false || is_link( $file ) === true )
					continue;

				$text = (string) @file_get_contents( $file );

				if( preg_match( '/\btone\s*=\s*(["\']?)secondary\1(?![\w-])/', $text ) === 1 )
					$found['second'] = true;

				if( preg_match_all( '/\bground\s*=\s*(["\']?)gradient-([12])\1(?![\w-])/', $text, $grounds ) > 0 )
					foreach( $grounds[2] as $number )
						$found['gradient-'. $number] = true;
			}

			return array_values( array_filter( [ 'second', ...Design::GRADIENT_ROLES ], static fn( string $role ): bool => isset( $found[$role] ) ) );
		}

		/**
		 *	The first stage of a request. A request of the workbench by a signed-in account builds where the stamp of the folder is not the one of the report - a file changed by hand
		 *	or with git, a feature switched on - and does not wait for a writer that holds the lock: that writer builds, and the request goes on with the output there is. Any other
		 *	request builds nothing, but one where the stylesheet is not there at all although the working theme is: that is built once, so that the site has what a theme gives. Then
		 *	the draft: does the request ask for the preview, and may it have it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *
		 *	@return 	void
		 */
		public static function request( array &$appData, array &$request ): void {

			self::$_draft = self::$_draftLooks = null;

			$uri = (string) ( $request['/nino/http/request']['uri'] ?? '' );
			$workbench = ( $uri === self::WORKBENCH || str_starts_with( $uri, self::WORKBENCH. '/' ) === true ) && \Nino\Auth::getCurrentUser( $appData ) !== false;

			if( self::refresh( $appData, $workbench ) === true )
				\Nino\Html::addAsset( $appData, self::BUNDLE, self::SHEET );

			// The draft of the panel of this feature first, then the drafts of the callers that named a kind and a right of their own
			$held = null;

			$changes = false;

			foreach( array_merge( [ [ self::KIND, self::PERM, false ] ], (array) ( $appData[self::DRAFTS] ?? [] ) ) as [ $kind, $perm, $changes ] )
				if( ( $held = \Nino\Preview::held( $appData, $request, $kind, $perm ) ) !== null )
					break;

			if( $held === null || is_array( $held['data']['files'] ?? null ) === false )
				return;

			self::$_draft = $changes === true ? self::_merged( $appData, $held['data'] ) : $held['data']['files'];

			if( self::$_draft === null )
				return;

			if( in_array( [ self::class, 'previewCss' ], \Nino\Callbacks::registered( $appData, '/nino/shortcodes/assets/output/css' ), true ) === false )
				\Nino\Callbacks::registerCallback( $appData, '/nino/shortcodes/assets/output/css', [ self::class, 'previewCss' ] );
		}

		/**
		 *	A kind of draft of a caller: a request that carries a token of this kind, of the signed-in account that holds the right, is drawn with the draft in place of the working
		 *	theme - the stylesheet and the looks, as for the draft of the panel of this feature. The caller issues the token with \Nino\Preview::issue() and a draft of the form
		 *	{ files: path => bytes, all the files of a theme }. A caller that holds the changes only says so with $changes: its draft is { files: path => bytes, the text files that
		 *	differ from the working theme, stamp: the stamp of the working theme they were made on }, which the request lays over the files of the working theme. Where the
		 *	working theme has another stamp by then the draft was made on a folder that is not there any more, and the request is drawn with the working theme. The panel of this
		 *	feature keeps its own kind and right. Call it when the request begins (the init() of the caller)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$kind					The kind of the draft, as \Nino\Preview takes it
		 *	@param		string		$perm					The right the account must hold to have it
		 *	@param		bool			$changes			Whether the draft holds the changed files only, with the stamp they were made on
		 *
		 *	@return 	bool											Whether the kind and the right are taken: a kind of the form of \Nino\Preview::KIND, a right that is no empty text
		 */
		public static function draftFor( array &$appData, string $kind, string $perm, bool $changes = false ): bool {

			if( preg_match( \Nino\Preview::KIND, $kind ) !== 1 || $perm === '' )
				return false;

			$list = (array) ( $appData[self::DRAFTS] ?? [] );

			if( in_array( [ $kind, $perm, $changes ], $list, true ) === false )
				$appData[self::DRAFTS] = array_merge( $list, [ [ $kind, $perm, $changes ] ] );

			return true;
		}

		/**
		 *	The files of a draft that holds the changes only, laid over the files of the working theme: the text files of the draft, each at its path. A draft that was made on
		 *	another stamp than the one of the working theme draws nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$draft				The data of the draft: 'files' => path => bytes, 'stamp'
		 *
		 *	@return 	array|null								path => bytes, all the files of a theme; null where the draft is no draft of this working theme
		 */
		private static function _merged( array &$appData, array $draft ): ?array {

			if( is_string( $draft['stamp'] ?? null ) === false || $draft['stamp'] !== Store::stamp( $appData ) )
				return null;

			$changed = [];

			foreach( (array) $draft['files'] as $path => $bytes )
				if( is_string( $path ) === true && is_string( $bytes ) === true )
					$changed[$path] = $bytes;

			return array_replace( self::current( $appData )['files'], $changed );
		}

		/**
		 *	The link to the stylesheet of the site, where the request holds a draft: a style element with the bundle built in memory and the draft in the place of the stylesheet
		 *	of the theme - which is added to the bundle first where the project has none yet, so that a draft shows before the first build. The public bundle is not touched.
		 *	A draft that is no theme draws the site as it is
		 *
		 *	The bundle's shortcode hands this callback its template and the name of the bundle, and what the callback answers stays the template for the rest of the process. So the plain link is kept, and
		 *	given back to a request that holds no draft. A template that is neither the plain link nor this feature's own style element was made by another feature for a draft
		 *	of its own: it is left as it is
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$template			The link, as the bundle's shortcode has it
		 *	@param		string		$bundle				The bundle the link is written for, as the kernel names it; the link of any bundle but the site's stylesheet is left as it is
		 *
		 *	@return 	string
		 */
		public static function previewCss( array &$appData, string $template, string $bundle ): string {

			if( $bundle !== self::BUNDLE )
				return $template;

			$plain = str_contains( $template, '[[filename]]' ) === true ? $template : ( str_starts_with( $template, (string) strstr( self::PREVIEW_STYLE, '[[css]]', true ) ) === true ? self::$_link : null );

			if( $plain === null )
				return $template;

			self::$_link = $plain;

			$css = self::$_draft === null ? '' : self::draft( $appData, self::$_draft );

			if( $css === '' )
				return $plain;

			$list = $appData['/nino/html/assets'][self::BUNDLE] ?? [];

			\Nino\Html::addAsset( $appData, self::BUNDLE, self::SHEET );

			$own = \Nino\Filesystem::path( $appData, self::SHEET );
			$named = self::SHEET;

			// The file as the list spells it, which is what the bundle matches a replacement by
			foreach( \Nino\Html::getAssets( $appData, self::BUNDLE ) as $file )
				if( \Nino\Filesystem::path( $appData, $file ) === $own )
					$named = $file;

			$built = \Nino\Modules\Assets::stylesheet( $appData, self::BUNDLE, [ $named => $css ] );
			$appData['/nino/html/assets'][self::BUNDLE] = $list;

			// A style element ends at the first closing tag in it, so none may stand in the text
			return $built === '' ? $plain : strtr( self::PREVIEW_STYLE, [ '[[css]]' => str_replace( '</', '<\\/', $built ) ] );
		}

		/**
		 *	Build where the output is not what the working theme says: for a request of the workbench where the stamp of the folder is not the one of the report, for any other
		 *	where the stylesheet is not there at all. A build that cannot have the lock is not waited for and is no fault of the request
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		bool			$workbench		Whether the request is one of the workbench, by an account that is signed in
		 *
		 *	@return 	bool											Whether the stylesheet is there afterwards, to be put into the bundle
		 */
		public static function refresh( array &$appData, bool $workbench ): bool {

			if( self::working( $appData ) === false )
				return false;

			$sheet = \Nino\Filesystem::path( $appData, self::SHEET );

			// A visitor's request with the stylesheet there looks at nothing: the folder is never read for it, and a looks.php or a report.php that is missing is made by the next request of the workbench
			if( $workbench === false && is_file( $sheet ) === true )
				return false;

			$report = Compiler::report( $appData );
			$stamp = Store::stamp( $appData );

			// A visitor's request builds for a stylesheet that is not there - it is the only reason - and not for a folder that was refused at this stamp: the build would meet the same refusal
			$stale = $workbench === true ? ( $report['stamp'] ?? '' ) !== $stamp || ( $report['handed'] ?? true ) === false || Compiler::complete( $appData ) === false || Store::unfinished( $appData ) !== ( ( $report['problem']['code'] ?? '' ) === 'unfinished' ) : ( $report['stamp'] ?? '' ) !== $stamp || ( $report['problem'] ?? null ) === null;

			if( $stale === false )
				return false;

			// A refused build leaves the output as it is, and the report says why
			$built = Compiler::build( $appData, false, false );

			unset( $appData['./nino/theme/looks'] );

			return $built['built'] === true && is_file( $sheet ) === true;
		}

		/**
		 *	Why a change is not made or a folder is no theme, as the sentence of the log
		 *
		 *	@param		array			$problem			What a method of this class or of \Nino\Packages answered under 'problem'
		 *
		 *	@return 	string
		 */
		public static function why( array $problem ): string {

			if( isset( self::WHY[$problem['code'] ?? ''] ) === false )
				return \Nino\Packages::why( $problem );

			$path = (string) ( $problem['path'] ?? '' );

			return ( $path === '' ? '' : addcslashes( $path, "\0..\37" ). ': ' ). vsprintf( self::WHY[$problem['code']], array_map( 'strval', (array) ( $problem['params'] ?? [] ) ) );
		}

		/**
		 *	Whether the project is a theme website: the working theme has its theme.json
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	bool
		 */
		public static function isTheme( array &$appData ): bool {

			$file = Store::dir( $appData ). '/theme.json';

			return is_file( $file ) === true && is_link( $file ) === false;
		}

		/**
		 *	Whether the project is a theme website for what the website does: the working theme has its theme.json, or has had it - a build of it is on record. A theme.json that was
		 *	taken away by hand does not take the theme from the website: the output of the last build stays, and the report says what is wrong with the folder
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	bool
		 */
		public static function working( array &$appData ): bool {

			// The delivery of the install unit is taken before the folder is asked
			Store::deliver( $appData );

			return self::isTheme( $appData ) === true || (int) ( Compiler::report( $appData )['built']['at'] ?? 0 ) > 0;
		}

		/**
		 *	The working theme as it is on the disk: its files, what is left out, what is wrong with it, its theme.json and the stamp it was read at. Nothing is locked or
		 *	changed. The stamp is the one to pass to the next write()
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											'stamp'; 'dir' => the folder, absolute; 'files' => path => bytes of the files that have a form in a theme; 'skipped' => the paths that have none and are never touched;
		 *																'problem' => null, or [ 'code', 'path', 'params', 'message' ] - the first fault of the folder as a theme, the files are read nevertheless where the folder could be read;
		 *																'theme' => the theme.json as a map, null where it is none
		 */
		public static function current( array &$appData ): array {

			$stamp = Store::stamp( $appData );
			$read = Store::read( $appData );
			$theme = isset( $read['files']['theme.json'] ) === true ? json_decode( $read['files']['theme.json'], true ) : null;

			return [
				'stamp'		=> $stamp,
				'dir'			=> Store::dir( $appData ),
				'files'		=> $read['files'],
				'skipped'	=> $read['skipped'],
				'problem'	=> $read['problem'] === null ? null : $read['problem'] + [ 'message' => self::why( $read['problem'] ) ],
				'theme'		=> is_array( $theme ) === true ? $theme : null,
			];
		}

		/**
		 *	The stamp of the working theme: the names, sizes and times of its files, the register of the components and the groups with the versions of their features, the
		 *	kernel. Cheap: no file is read. See Store::stamp()
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	string
		 */
		public static function stamp( array &$appData ): string {
			return Store::stamp( $appData );
		}

		/**
		 *	Change files of the working theme, and build from it. The caller says the stamp it read: where the folder is not as it was then - somebody wrote, a file
		 *	changed on the disk, a feature was switched on - nothing is written and the answer is the code changed. The resulting theme is checked before a byte is
		 *	written; a file that is not in the list of the forms of a theme, and a result that is no theme, are refused. What the list does not know is never touched
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$files				path => the new bytes of the file, or null to remove it
		 *	@param		string		$stamp				As current() or stamp() answered it
		 *
		 *	@return 	array											'problem' => null, or busy, unlockable, changed, unfinished (a change of several files did not end: only a whole activation goes on), mark (the mark is no file), a fault of the result as
		 *																\Nino\Packages::check() says it, write, remove, swap; 'written', 'removed' => the paths; 'stamp' => the stamp of the folder after, also where the change did not end;
		 *																'report' => the report of the build, null where there was no build
		 */
		public static function write( array &$appData, array $files, string $stamp ): array {

			$answer = [ 'problem' => null, 'written' => [], 'removed' => [], 'stamp' => $stamp, 'report' => null ];
			$result = Store::under( $appData, static function() use ( &$appData, $files, $stamp, $answer ): array {

				if( Store::stamp( $appData ) !== $stamp )
					return [ 'problem' => [ 'code' => 'changed', 'path' => '', 'params' => [] ] ] + $answer;

				return self::_changed( $appData, $files ) + $answer;
			}, $problem );

			return $result ?? [ 'problem' => $problem ] + $answer;
		}

		/**
		 *	Build the output from the working theme: the stylesheet, the looks and the report. Where the stamp of the folder is the one the report holds and the stylesheet is
		 *	there, nothing is done, unless $always. A folder with no file of a theme in it is no theme of the project and gives no output. See Compiler
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		bool			$always				Build whatever the report says
		 *	@param		bool			$wait					Wait a short time for the lock of the writers; a request that must not wait passes false and is refused as busy where it is held
		 *
		 *	@return 	array											'problem' => null, or busy, unlockable, unfinished, swap; 'built' => whether the output was written; 'report' => the report as it stands, null where there is no working theme.
		 *																A folder that is no theme is no 'problem' here: the output stays, and the report names the file
		 */
		public static function build( array &$appData, bool $always = false, bool $wait = true ): array {

			$built = Compiler::build( $appData, $always, $wait );
			$built['report'] = self::_told( $appData, $built['report'] );

			return $built;
		}

		/**
		 *	The report of the last build, read from the file as it is on the disk
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											As Compiler documents it, and 'rejected' => [ [ 'block' => the folder, 'why' => the kernel's reason ], ... ] of the blocks of the working theme that the kernel does not list
		 *																(a foreign file or folder in it, a picture that is none, a key another block has); [] where nothing was built
		 */
		public static function report( array &$appData ): array {
			return self::_told( $appData, Compiler::report( $appData ) ) ?? [];
		}

		/**
		 *	A report with the blocks of the working theme that the kernel rejects: the build leaves them where they are and does not know them, the kernel reads the folder of the blocks on its own
		 *	(\Nino\Blocks::rejected()), so the answer is asked of it each time and never stored in the report. A block of a feature or of the project is the business of its owner
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array|null		$report				A report as Compiler makes it; null or [] for none
		 *
		 *	@return 	array|null								The report and 'rejected'; null or [] as they were passed where there is no report
		 */
		private static function _told( array &$appData, ?array $report ): ?array {

			if( $report === null || $report === [] )
				return $report;

			$rejected = [];

			// What this request read of the blocks may be older than the folder: the files of the theme were written in it
			\Nino\Blocks::forget( $appData );

			foreach( \Nino\Blocks::rejected( $appData ) as $where => $why )
				if( str_starts_with( $where, 'theme/' ) === true )
					$rejected[] = [ 'block' => substr( $where, 6 ), 'why' => $why ];

			return $report + [ 'rejected' => $rejected ];
		}

		/**
		 *	The themes a theme can be taken from: the one delivered with the feature, the installed ones and the own ones of the project
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											[ [ 'kind' => shipped, installed or own, 'key', 'version', 'name', 'description', 'license', 'preview' (whether it has a picture), 'dir' ], ... ]
		 */
		public static function sources( array &$appData ): array {
			return Sources::all( $appData );
		}

		/**
		 *	The picture of a source: the bytes of its preview.webp - a WebP of at most \Nino\Packages::MAX_PREVIEW bytes and \Nino\Blocks::MAX_SIDE pixels on a side - and nothing
		 *	of the website is touched. See Sources::preview()
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$kind					shipped, installed or own
		 *	@param		string		$key					The key of the theme
		 *
		 *	@return 	string|null								The bytes; null where there is no such theme, it has no picture or the file is no picture of a theme
		 */
		public static function preview( array &$appData, string $kind, string $key ): ?string {
			return Sources::preview( $appData, $kind, $key );
		}

		/**
		 *	Take a theme as the working theme: the files of the folder the list knows are replaced by the files of the source - those the old theme has and the source
		 *	has not are removed, nothing the list does not know is touched - with the key, name and version of the source, and its theme.json says where it came from
		 *	('source'). Then the output is built and Design builds the stylesheet of the brand anew, since the suggestion of the theme is another. A source is only read:
		 *	what is done to it afterwards does not touch the working theme.
		 *
		 *	It is a hard change: a state of the project as it is - the working theme and the values of Design - is saved first, in the same request, and where it cannot be
		 *	saved nothing is changed (the code state). Pages that name looks or blocks the new theme lacks draw the standard look and the block as it is; what they name is
		 *	asked of the hook USES after the change, and what the new theme lacks of it is in 'unmet'. Parts that rest are in the report
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$kind					shipped, installed or own
		 *	@param		string		$key					The key of the theme
		 *	@param		string		$stamp				As current() or stamp() answered it
		 *	@param		bool			$maintenance	Whether the website is put into the maintenance mode, after the state is saved and before the change; it stays there until somebody ends it
		 *
		 *	@return 	array											'problem' => null, or source (there is no such theme), a fault of the source as a theme, busy, unlockable, changed, state, mark (the mark of a change that did not end is no file), or what write() says;
		 *																'source' => [ 'kind', 'key', 'version', 'name' ]; 'written', 'removed' => the paths; 'stamp' => after; 'report' => the report of the build;
		 *																'state' => the name of the state that was saved, '' for none; 'maintenance' => null where it was not asked for, else whether the mode is on;
		 *																'unmet' => [ 'blocks' => [ [ 'block', 'variant' ('' for the block itself), 'pages', 'frames' ], ... ], 'looks' => [ [ 'component', 'look', 'pages', 'frames' ], ... ], 'words' => [ [ 'side', 'word', 'pages' ], ... ] where there are some ] - what pages and
		 *																frames name and the working theme, built, does not have, the words of the frames of pages among them; all empty where nobody answers USES or the change did not end;
		 *																'backup' => the name of the backup of the kernel made before the header or the footer of the project was replaced, '' where none was needed; 'adopted' => the sides it replaced
		 */
		public static function activate( array &$appData, string $kind, string $key, string $stamp, bool $maintenance = false ): array {

			$answer = [ 'problem' => null, 'source' => null, 'written' => [], 'removed' => [], 'stamp' => $stamp, 'report' => null, 'state' => '', 'maintenance' => null, 'unmet' => [ 'blocks' => [], 'looks' => [] ], 'backup' => '', 'adopted' => [] ];
			$taken = self::_source( $appData, $kind, $key );

			if( $taken['problem'] !== null )
				return [ 'problem' => $taken['problem'] ] + $answer;

			$files = $taken['files'];
			$answer['source'] = $taken['source'];

			// The header or the footer of the project that no theme wrote is replaced by the one the theme names: the backup of the kernel is made first, before any lock of the working theme is taken
			$adopt = Frames::foreign( $appData, $files );

			if( $adopt !== [] ) {

				$adopted = self::adoptFrames( $appData, $adopt, false );

				if( $adopted['problem'] !== null )
					return [ 'problem' => $adopted['problem'] ] + $answer;

				$answer['backup'] = $adopted['backup'];
				$answer['adopted'] = $adopted['adopted'];
			}

			$result = Store::under( $appData, static function() use ( &$appData, $files, $stamp, $answer, $key, $maintenance, $adopt ): array {

				if( Store::stamp( $appData ) !== $stamp )
					return [ 'problem' => [ 'code' => 'changed', 'path' => '', 'params' => [] ] ] + $answer;

				return self::_hard( $appData, 'activate', $key, $maintenance, static function() use ( &$appData, $files, $adopt ): array {

					// The files of the old theme that the list knows and the source has none of go; the others of it are replaced
					$old = \Nino\Packages::read( \Nino\Packages::THEME, Store::dir( $appData ) );

					// A whole activation is the one change that goes on where a change of several files did not end, and ends it
					return self::_changed( $appData, $files + array_fill_keys( array_keys( array_diff_key( $old['files'], $files ) ), null ), true, false, $adopt );
				} ) + $answer;
			}, $problem );

			if( $result === null )
				return [ 'problem' => $problem ] + $answer;

			// The suggestion of the theme is another: Design asks for it when it builds
			if( $result['problem'] === null ) {
				Design::build( $appData );
				$result['unmet'] = self::_unmet( $appData );
			}

			return $result;
		}

		/**
		 *	The states there are - what the website was before a hard change -, the youngest first. See States
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											As States::all() lists them
		 */
		public static function states( array &$appData ): array {
			return States::all( $appData );
		}

		/**
		 *	What the pages and the frames of the project name, as the answerers of the hook USES say it: the answer as it is - 'blocks', 'looks' and what else the answerers put in it, among
		 *	them 'bare', component => the calls of it that name no look and so draw the standard, and 'mods', component => word => who writes the addition in mod -, or null where nobody answers. "Nobody answers" is no naming: it is not the same as
		 *	an answer that names nothing, and a caller that decides by it says which of the two it has
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array|null								The answer; null where no callback is registered for USES or what they answered is no map
		 */
		public static function uses( array &$appData ): ?array {

			if( \Nino\Callbacks::registered( $appData, self::USES ) === [] )
				return null;

			$args = [];
			$asked = \Nino\Callbacks::doCallbacks( $appData, self::USES, $args );

			return is_array( $asked ) === true ? $asked : null;
		}

		/**
		 *	Change files of the working theme as a hard change: a state of the project as it is is saved first, in the same request, and where it cannot be saved nothing is changed. The
		 *	door for a feature that makes a hard change of its own - taking a look away that pages name - and no second way: the state, the maintenance mode and the pruning are the ones of
		 *	an activation (_hard()). A change that is refused before its first file leaves no state behind
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$files				As write() takes them: path => the new bytes of the file, or null to remove it
		 *	@param		string		$stamp				As current() or stamp() answered it
		 *	@param		string		$occasion			What the state is for, a word the panel Theme has words for: remove-look, remove-mod, remove-block, remove-part, take-part
		 *	@param		string		$detail				What belongs to it: component.look for a look, component.word for an addition, the key for a block, the group for a part
		 *	@param		bool			$maintenance	As activate() takes it
		 *
		 *	@return 	array											As write() answers it, and 'state' => the name of the state that was saved, '' for none; 'maintenance' => null where it was not asked for, else whether the mode is on
		 */
		public static function change( array &$appData, array $files, string $stamp, string $occasion, string $detail = '', bool $maintenance = false ): array {

			$answer = [ 'problem' => null, 'written' => [], 'removed' => [], 'stamp' => $stamp, 'report' => null, 'state' => '', 'maintenance' => null ];
			$result = Store::under( $appData, static function() use ( &$appData, $files, $stamp, $occasion, $detail, $maintenance, $answer ): array {

				if( Store::stamp( $appData ) !== $stamp )
					return [ 'problem' => [ 'code' => 'changed', 'path' => '', 'params' => [] ] ] + $answer;

				return self::_hard( $appData, $occasion, $detail, $maintenance, static fn(): array => self::_changed( $appData, $files ) ) + $answer;
			}, $problem );

			return $result ?? [ 'problem' => $problem ] + $answer;
		}

		/**
		 *	The themes a part or a look can be taken from: every source there is. The original of the working theme - the source with the key and version the working theme says of itself - is among them
		 *	and marked, so that a part can be taken back from the theme the work began with; the working theme's own folder is no source, and no kind names it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											As sources() lists them, each with 'original' => whether it is the original of the working theme
		 */
		public static function takeSources( array &$appData ): array {

			$working = self::_identity( $appData );

			return array_map( static fn( array $source ): array => $source + [ 'original' => $working === [ $source['key'], $source['version'] ] ], Sources::all( $appData ) );
		}

		/**
		 *	Whether the entry of a look in a part.json sets tokens: a look with values and no css file is a look as one with a file is
		 *
		 *	@param		mixed			$entry				The entry of the look
		 *
		 *	@return 	bool
		 */
		public static function tokened( mixed $entry ): bool {
			return is_array( $entry ) === true && is_array( $entry['tokens'] ?? null ) === true && $entry['tokens'] !== [];
		}

		/**
		 *	What a source has to take: for each group of components it has a part of - the part of the page is no group - its contract, how many values it sets, whether it has a part.css,
		 *	the standard looks it names and the looks it brings - those with a css file and those with tokens - with their labels as the source writes them. Only words: no path and no file is in the answer, and nothing of the source or of the
		 *	working theme is changed
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$kind					shipped, installed or own
		 *	@param		string		$key					The key of the theme
		 *
		 *	@return 	array											'problem' => null, or source (there is no such theme) or a fault of the folder; 'source' => [ 'kind', 'key', 'version', 'name' ];
		 *																'parts' => [ [ 'group', 'contract', 'tokens' => how many, 'css' => bool, 'standard' => component => look, 'looks' => [ [ 'component', 'look', 'label' ], ... ] ], ... ] by group;
		 *																'page' => the part of the page in the same form, with the looks of the page (component page), null where the source has no part of the page - it is no group,
		 *																and is not among the parts
		 */
		public static function sourceParts( array &$appData, string $kind, string $key ): array {

			$taken = self::_taken( $appData, $kind, $key );
			$answer = [ 'problem' => $taken['problem'], 'source' => $taken['source'], 'parts' => [], 'page' => null ];

			if( $taken['problem'] !== null )
				return $answer;

			foreach( $taken['files'] as $path => $bytes ) {

				if( preg_match( self::TAKE_JSON, (string) $path, $found ) !== 1 )
					continue;

				$json = json_decode( (string) $bytes, true );

				if( is_array( $json ) === false )
					continue;

				$looks = [];

				foreach( is_array( $json['looks'] ?? null ) === true ? $json['looks'] : [] as $component => $words )
					foreach( is_array( $words ) === true ? $words : [] as $look => $entry )
						if( is_array( $entry ) === true && ( isset( $taken['files']['parts/'. $found[1]. '/looks/'. $component. '.'. $look. '.css'] ) === true || self::tokened( $entry ) === true ) )
							$looks[] = [ 'component' => (string) $component, 'look' => (string) $look, 'label' => $entry['label'] ?? '' ];

				$part = [
					'group'			=> $found[1],
					'contract'	=> (string) ( $json['contract'] ?? '' ),
					'tokens'		=> is_array( $json['tokens'] ?? null ) === true ? count( $json['tokens'] ) : 0,
					'css'				=> isset( $taken['files']['parts/'. $found[1]. '/part.css'] ),
					'standard'	=> is_array( $json['standard'] ?? null ) === true ? array_map( 'strval', $json['standard'] ) : [],
					'looks'			=> $looks,
				];

				if( $found[1] === 'page' )
					$answer['page'] = $part;
				else
					$answer['parts'][] = $part;
			}

			usort( $answer['parts'], static fn( array $one, array $other ): int => strcmp( $one['group'], $other['group'] ) );

			return $answer;
		}

		/**
		 *	What the kernel has read of each form of a block it reads: the features that are off and whose components the template of the form calls, and the template as it is written - block.tpl and each variant
		 *
		 *	@param		array			$read					What \Nino\Blocks::validate() answered for a block it reads
		 *
		 *	@return 	array											'' for block.tpl and the name of each variant => [ 'missing' => the keys of the features, 'source' => the template ]
		 */
		public static function sheets( array $read ): array {

			$sheets = [ '' => [ 'missing' => (array) $read['missing'], 'source' => (string) $read['source'] ] ];

			foreach( (array) $read['variants'] as $name => $one )
				$sheets[(string) $name] = [ 'missing' => (array) $one['missing'], 'source' => (string) $one['source'] ];

			return $sheets;
		}

		/**
		 *	What a source has of blocks to take: for each folder blocks/<key>/ of it that holds a block.json - its key, name and description as the source writes them, its category and the side of the
		 *	page the block is of, the names and labels of its variants, the looks its templates name (block.tpl and every variant) and the slots that have a picture of their own. The kernel reads the
		 *	parts as it reads the folder of a block (\Nino\Blocks::validate()); a block it refuses is listed with its reason and no looks. Only words: no path and no bytes are in the answer, and nothing
		 *	of the source or of the working theme is changed
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$kind					shipped, installed or own
		 *	@param		string		$key					The key of the theme
		 *
		 *	@return 	array											'problem' => null, or source (there is no such theme) or a fault of the folder; 'source' => [ 'kind', 'key', 'version', 'name' ]; 'more' => how many blocks are left out of the
		 *																list (it has at most SOURCE_BLOCKS); 'blocks' => [ [ 'key', 'name', 'description' => text or locale => text, 'category', 'side' => page, header or footer, 'form' => the label of block.tpl as the kernel
		 *																reads it, locale => text, [] where it has none (and for a block the kernel refuses), 'variants' => name => the label as the
		 *																source writes it, 'standard' => the name of the standard form, '' for block.tpl (and for a block the kernel refuses), 'hidden' => the keys of the hidden forms, '' for block.tpl ([] for a block the kernel refuses), 'sheets' => '' for block.tpl and the name of each variant => [ 'missing' => the keys of the features that are off and whose components the template calls, 'source' => the template as it is written ] ([] for a block the kernel refuses), 'looks' => component => [ look, ... ], 'pictures' => [ slot, ... ], 'reason' => '' or what the kernel refuses of the block ], ... ] by key
		 */
		public static function sourceBlocks( array &$appData, string $kind, string $key ): array {

			$taken = self::_taken( $appData, $kind, $key );
			$answer = [ 'problem' => $taken['problem'], 'source' => $taken['source'], 'more' => 0, 'blocks' => [] ];

			if( $taken['problem'] !== null )
				return $answer;

			$keys = [];

			foreach( array_keys( $taken['files'] ) as $path )
				if( preg_match( '#^blocks/([^/]+)/block\.json$#D', (string) $path, $found ) === 1 )
					$keys[] = $found[1];

			sort( $keys );
			$answer['more'] = max( 0, count( $keys ) - self::SOURCE_BLOCKS );

			foreach( array_slice( $keys, 0, self::SOURCE_BLOCKS ) as $block ) {

				$folder = self::_folder( $taken['files'], $block );
				$json = json_decode( $folder['block.json'], true );
				$parts = self::blockParts( $folder );

				$json = is_array( $json ) === true ? $json : [];
				$read = \Nino\Blocks::validate( $appData, $block, $parts );
				$category = is_string( $json['category'] ?? null ) === true ? $json['category'] : '';
				$looks = [];

				if( is_array( $read ) === true )
					foreach( array_merge( [ $read['looks'] ?? [] ], array_column( (array) ( $read['variants'] ?? [] ), 'looks' ) ) as $named )
						foreach( is_array( $named ) === true ? $named : [] as $component => $words )
							$looks[(string) $component] = array_values( array_unique( array_merge( $looks[(string) $component] ?? [], array_map( 'strval', (array) $words ) ) ) );

				ksort( $looks );

				$variants = [];

				foreach( is_array( $json['variants'] ?? null ) === true ? $json['variants'] : [] as $name => $entry )
					$variants[(string) $name] = is_array( $entry ) === true ? ( $entry['label'] ?? '' ) : '';

				// The keys of the forms the block leaves out of the choice of a page: '' for block.tpl and the name of each variant
				$hidden = is_array( $read ) === true && ( $read['hidden'] ?? false ) === true ? [ '' ] : [];

				foreach( is_array( $read ) === true ? (array) ( $read['variants'] ?? [] ) : [] as $name => $one )
					if( ( $one['hidden'] ?? false ) === true )
						$hidden[] = (string) $name;

				$pictures = array_map( static fn( string $file ): string => (string) preg_replace( '#\.[a-z]+$#D', '', $file ), array_keys( $parts['pictures'] ) );
				sort( $pictures );

				$answer['blocks'][] = [
					'key'					=> $block,
					'name'				=> $json['name'] ?? $block,
					'description'	=> $json['description'] ?? '',
					'category'		=> $category,
					'side'				=> is_array( $read ) === true && in_array( $read['side'] ?? '', [ 'page', 'header', 'footer' ], true ) === true ? (string) $read['side'] : ( in_array( $category, [ 'header', 'footer' ], true ) === true ? $category : 'page' ),
					'form'				=> is_array( $read ) === true && is_array( $read['form'] ?? null ) === true ? $read['form'] : [],
					'variants'		=> $variants,
					'standard'		=> is_array( $read ) === true ? (string) ( $read['standard'] ?? '' ) : '',
					'hidden'			=> $hidden,
					'sheets'			=> is_array( $read ) === true ? self::sheets( $read ) : [],
					'looks'				=> $looks,
					'pictures'		=> $pictures,
					'reason'			=> is_string( $read ) === true ? $read : '',
				];
			}

			return $answer;
		}

		/**
		 *	Take a part or a look of another theme as a copy: nothing of the source is referred to afterwards, and what is done to the source - a theme that is updated, removed or changed -
		 *	does not touch the working theme (a source is only read). What is taken goes through the check of the kernel with the rest of the working theme, as every change does (Store::write()), and a
		 *	source whose part the check refuses is refused whole, with the kernel's words. Where the state is told, the answer carries the compiler's word for the group that was touched: it applies,
		 *	it rests (its contract is not met), it is absent (the feature of the group is off or not installed: the part comes along and stays in the theme, which draws nothing of it), or it
		 *	applies and the build leaves values out
		 *
		 *	$path says what is taken, and no more than these two forms are known: parts/<group> takes the part of the group whole - a hard change - and parts/<group>/looks/<component>.<look>.css
		 *	takes one look - soft. The part of a group replaces the one of the working theme: its part.json with the values, the looks and the standard, its part.css and the css of its looks,
		 *	each as the source has them, with 'source' => [ 'theme', 'name', 'version' ] of the source in the part.json; no file of the old part stays. A look is put beside the looks of the
		 *	part of the working theme - made, with the contract of the source's part, where it has none - as its css file and its entry, the entry with the label of the source and its
		 *	'source' (takeLook() does that); a word the part has already is the problem exists unless $how is 'replace'. blocks/<key> takes the folder of a block of the source - its templates, its variants, its texts and its pictures,
		 *	every file the one list of a theme holds below blocks/<key>/ - as blocks/<as>/ of the working theme, with 'source' in its block.json: soft, with no state. The key of the copy is the key of the block
		 *	where no block of the project, no block or folder of the working theme and no refused block of either has it - a key only a feature holds is the copy's own, the copy displaces the block of the feature - else the first of -2, -3 ...
		 *	that no block of any origin has, behind the key, cut so that it is at most as long as a key may be; the answer says it ('as'). The root of the copy keeps the id it has. The part of the page (parts/page) and a look of it (parts/page/looks/page.<look>.css) are taken as the part of a group and a look of
	 *	a component are; the part.json of the page has no source of its own, so each look of it that is taken with the part says where it comes from. Anything else is unknown
		 *
		 *	The part is a hard change: a state of the project as it is is saved first, in the same request, and where it cannot be saved nothing is changed (the code state); the occasion is
		 *	take-part and the detail the group
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$kind					shipped, installed or own
		 *	@param		string		$key					The key of the source
		 *	@param		string		$path					parts/<group> or parts/<group>/looks/<component>.<look>.css
		 *	@param		string		$stamp				As current() or stamp() answered it
		 *	@param		bool			$maintenance	Whether the website is put into the maintenance mode, after the state is saved and before the change, for a part; it stays there until somebody ends it
		 *	@param		string		$how					'' or 'replace': what is done with a look whose word the working theme has
		 *
		 *	@return 	array											'problem' => null, or unknown (the path is no form that is taken), source (there is no such theme), missing (the source has no such part, look or block), exists (the
		 *																working theme has the look: say replace), busy, unlockable, changed, state, mark, a fault of the result as the kernel says it, write, remove, swap; 'source' => [ 'kind', 'key', 'version', 'name' ];
		 *																'path'; 'as' => the key a block was taken as, '' for anything else; 'named' => the name map the copy of a block was given where its own was held by another block, '' where it keeps its name; 'hard' => whether the change was hard; 'written', 'removed' => the paths; 'stamp' => after; 'report' => the report of the build; 'state' => the name of the state that was saved,
		 *																'' for none; 'maintenance' => null where it was not asked for, else whether the mode is on; 'part' => null, or [ 'group', 'word' => applies, rests, absent or dropped, 'why' => feature or version
		 *																where it rests, 'have' => the version of the project where why is version, 'dropped' => [ [ 'token', 'value', 'why' ], ... ] ]
		 */
		public static function take( array &$appData, string $kind, string $key, string $path, string $stamp, bool $maintenance = false, string $how = '' ): array {

			$answer = [ 'problem' => null, 'source' => null, 'path' => $path, 'as' => '', 'named' => '', 'hard' => false, 'written' => [], 'removed' => [], 'stamp' => $stamp, 'report' => null, 'state' => '', 'maintenance' => null, 'part' => null ];
			$how = $how === 'replace' ? 'replace' : '';

			if( strlen( $path ) <= 7 + \Nino\Components::NAME_LENGTH && preg_match( self::TAKE_BLOCK, $path, $found ) === 1 )
				return self::_takeBlock( $appData, $kind, $key, $found[1], $stamp, $answer );

			$part = preg_match( self::TAKE_PART, $path, $found ) === 1 ? $found : null;
			$look = $part === null && preg_match( self::TAKE_LOOK, $path, $found ) === 1 ? $found : null;
			$group = $part[1] ?? $look[1] ?? 'page';

			if( $part === null && $look === null )
				return [ 'problem' => [ 'code' => 'unknown', 'path' => $path, 'params' => [] ] ] + $answer;

			$taken = self::_taken( $appData, $kind, $key );
			$answer['source'] = $taken['source'];

			if( $taken['problem'] !== null )
				return [ 'problem' => $taken['problem'] ] + $answer;

			$files = $taken['files'];
			$says = $taken['says'];
			$json = json_decode( (string) ( $files['parts/'. $group. '/part.json'] ?? '' ), true );

			// What is not there to take is told before the lock is asked for: a source is only read
			if( is_array( $json ) === false )
				return [ 'problem' => [ 'code' => 'missing', 'path' => $path, 'params' => [ $key ] ] ] + $answer;

			if( $look !== null )
				return [ 'source' => $taken['source'] ] + self::takeLook( $appData, $json, $files[$path] ?? null, $says, $path, $stamp, $how );

			$result = Store::under( $appData, static function() use ( &$appData, $files, $says, $json, $group, $stamp, $maintenance, $answer ): array {

				if( Store::stamp( $appData ) !== $stamp )
					return [ 'problem' => [ 'code' => 'changed', 'path' => '', 'params' => [] ] ] + $answer;

				$working = \Nino\Packages::read( \Nino\Packages::THEME, Store::dir( $appData ) )['files'];
				$put = [];
				$below = 'parts/'. $group. '/';

				foreach( $files as $name => $bytes )
					if( str_starts_with( (string) $name, $below ) === true )
						$put[(string) $name] = $bytes;

				// The part.json of the page has no key of a source: where the looks of the page come from is said by each of them, as a look that is taken alone says it
				if( $group === 'page' ) {

					foreach( (array) ( $json['looks']['page'] ?? [] ) as $look => $entry )
						if( is_array( $entry ) === true )
							$json['looks']['page'][$look] = array_replace( $entry, [ 'source' => $says ] );

					$put[$below. 'part.json'] = (string) json_encode( array_diff_key( $json, [ 'source' => 1 ] ) );
				}
				else
					$put[$below. 'part.json'] = (string) json_encode( [ 'source' => $says ] + $json );

				// No file of the old part stays: what the source's part does not have goes
				foreach( array_keys( $working ) as $name )
					if( str_starts_with( (string) $name, $below ) === true && isset( $put[(string) $name] ) === false )
						$put[(string) $name] = null;

				$done = self::_hard( $appData, 'take-part', $group, $maintenance, static fn(): array => self::_changed( $appData, $put ) );

				// The change ran on a copy of the data of the request (an arrow function takes it by value), and the looks this request has read are those from before it
				unset( $appData['./nino/theme/looks'] );

				return [ 'hard' => true, 'part' => $done['problem'] === null ? self::_word( $done['report'], $group ) : null ] + $done + $answer;
			}, $problem );

			return $result ?? [ 'problem' => $problem ] + $answer;
		}

		/**
		 *	Take one look of a part as a copy: the one path of the take of a look, the way take() takes it from a theme and a block of the pool brings it. The look is put beside the looks of the part of the
		 *	working theme - made, with the contract of the part the look comes from, where the working theme has none - as its css file and its entry, the entry with the label of the source (and what else
		 *	it says, as a ground will) and 'source' => $says. A word the part has already is the problem exists unless $how is 'replace'. Soft: no state is saved. The caller says where the look comes from
		 *	and has read it: $json is the part.json of the source's part, $css the css file of the look ('' is a file, null is none: the css of a look that is replaced does not stay)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$json					The part.json of the source's part, decoded
		 *	@param		string|null	$css				The css file of the look in the source
		 *	@param		array			$says					Where the look comes from: [ 'theme' => the key, 'name' => its name, 'version' => its version ]
		 *	@param		string		$path					parts/<group>/looks/<component>.<look>.css
		 *	@param		string		$stamp				As current() or stamp() answered it
		 *	@param		string		$how					'' or 'replace': what is done with a look whose word the working theme has
		 *
		 *	@return 	array											As take() answers it for a look, with 'source' => null; 'problem' is also unknown (the path is no look of a group) and missing (the part has no entry with a label for it), with the key of the source as the parameter
		 */
		public static function takeLook( array &$appData, array $json, ?string $css, array $says, string $path, string $stamp, string $how = '' ): array {

			$answer = [ 'problem' => null, 'source' => null, 'path' => $path, 'as' => '', 'named' => '', 'hard' => false, 'written' => [], 'removed' => [], 'stamp' => $stamp, 'report' => null, 'state' => '', 'maintenance' => null, 'part' => null ];
			$how = $how === 'replace' ? 'replace' : '';

			// A look of the page is of the part page, and a look of a component is of the part of a group: the one of another is no look that is taken
			if( preg_match( self::TAKE_LOOK, $path, $look ) !== 1 || ( $look[1] === 'page' ) !== ( $look[2] === 'page' ) )
				return [ 'problem' => [ 'code' => 'unknown', 'path' => $path, 'params' => [] ] ] + $answer;

			$entry = $json['looks'][$look[2]][$look[3]] ?? null;

			if( is_array( $entry ) === false || isset( $entry['label'] ) === false )
				return [ 'problem' => [ 'code' => 'missing', 'path' => $path, 'params' => [ (string) ( $says['theme'] ?? '' ) ] ] ] + $answer;

			$result = Store::under( $appData, static function() use ( &$appData, $css, $says, $json, $entry, $look, $path, $stamp, $how, $answer ): array {

				if( Store::stamp( $appData ) !== $stamp )
					return [ 'problem' => [ 'code' => 'changed', 'path' => '', 'params' => [] ] ] + $answer;

				$working = \Nino\Packages::read( \Nino\Packages::THEME, Store::dir( $appData ) )['files'];
				$held = 'parts/'. $look[1]. '/part.json';
				$mine = json_decode( (string) ( $working[$held] ?? '' ), true );
				$has = ( is_array( $mine ) === true && is_array( $mine['looks'][$look[2]][$look[3]] ?? null ) === true ) || isset( $working[$path] ) === true;

				if( $has === true && $how !== 'replace' )
					return [ 'problem' => [ 'code' => 'exists', 'path' => $path, 'params' => [ $look[2]. '.'. $look[3] ] ] ] + $answer;

				// A part the working theme has none of is made with the contract of the part the look comes from
				$mine = is_array( $mine ) === true ? $mine : [ 'contract' => (string) ( $json['contract'] ?? '' ) ];
				// The whole entry of the source's look - what it says beyond its label, as a ground will - and the theme it was taken from, as the part path does
				$mine['looks'][$look[2]][$look[3]] = array_replace( $entry, [ 'source' => $says ] );

				// A look of the source that has an entry and no css is taken so: the css of the look that is replaced does not stay
				$done = self::_changed( $appData, [ $held => (string) json_encode( $mine ), $path => $css ] );

				return [ 'part' => $done['problem'] === null ? self::_word( $done['report'], $look[1] ) : null ] + $done + $answer;
			}, $problem );

			return $result ?? [ 'problem' => $problem ] + $answer;
		}

		/**
		 *	The files of a block of the working theme: the path below blocks/<key>/ => the bytes, as the one list of the theme holds them (a path that begins with a dot is not in it) - the way a block is
		 *	read to be kept elsewhere, in the direction opposite to takeFolder()
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The key of the block in the working theme
		 *
		 *	@return 	array											path => bytes; [] for a key the working theme has no folder of, and where the folder of the theme cannot be read
		 */
		public static function blockFolder( array &$appData, string $key ): array {

			// A key is one segment: a path such as 'hero/images' would match the prefix of a subfolder in _folder() and read part of a block
			if( $key === '' || str_starts_with( $key, '.' ) === true || str_contains( $key, '/' ) === true || str_contains( $key, '\\' ) === true )
				return [];

			return self::_folder( \Nino\Packages::read( \Nino\Packages::THEME, Store::dir( $appData ) )['files'], $key );
		}

		/**
		 *	The parts of a block the kernel checks it by, made of the files of its folder: what \Nino\Blocks::validate() is given
		 *
		 *	@param		array			$folder				path => bytes below the folder of the block, as blockFolder() answers them
		 *
		 *	@return 	array											[ 'json' => block.json, 'tpl' => block.tpl ('' for a folder that has none), 'texts' => locale => the text of the file, 'pictures' => name => bytes, 'variants' => name => the text of its template ]
		 */
		public static function blockParts( array $folder ): array {

			$parts = [ 'json' => $folder['block.json'] ?? '', 'tpl' => $folder['block.tpl'] ?? '', 'texts' => [], 'pictures' => [], 'variants' => [] ];

			foreach( $folder as $name => $bytes ) {

				if( preg_match( '#^text/([^/]+)\.json$#D', (string) $name, $found ) === 1 )
					$parts['texts'][$found[1]] = $bytes;
				else if( preg_match( '#^images/([^/]+)$#D', (string) $name, $found ) === 1 )
					$parts['pictures'][$found[1]] = $bytes;
				else if( preg_match( '#^variants/([^/]+)\.tpl$#D', (string) $name, $found ) === 1 )
					$parts['variants'][$found[1]] = $bytes;
			}

			return $parts;
		}

		/**
		 *	The files of a block in a list of the files of a theme: the path below blocks/<key>/ => the bytes
		 *
		 *	@param		array			$files				path => bytes, as \Nino\Packages::read() answers them
		 *	@param		string		$key
		 *
		 *	@return 	array
		 */
		private static function _folder( array $files, string $key ): array {

			$out = [];
			$below = 'blocks/'. $key. '/';

			foreach( $files as $path => $bytes )
				if( str_starts_with( (string) $path, $below ) === true )
					$out[substr( (string) $path, strlen( $below ) )] = (string) $bytes;

			return $out;
		}

		/**
		 *	The key a block taken from another theme is kept under: its own where nothing but a feature holds it, else the first of -2, -3 ... that is free. Held is a key of the working theme, of the project
		 *	or one of them refused - a folder either has, a block the kernel lists of either or hides of either -; a key that only a feature holds is free, and a numbered key is free where no block of any origin
		 *	and no refused block has it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The key of the block in the source
		 *	@param		array			$working			The files of the working theme, as \Nino\Packages::read() answers them
		 *
		 *	@return 	string										'' where no key of at most as many characters as a key may have is free
		 */
		private static function _blockKey( array &$appData, string $key, array $working ): string {

			$listed = \Nino\Blocks::all( $appData );
			$refused = [];
			$mine = [];

			foreach( array_keys( \Nino\Blocks::rejected( $appData ) ) as $where ) {

				$name = (string) substr( (string) $where, (int) strrpos( (string) $where, '/' ) + 1 );
				$refused[$name] = true;

				if( in_array( explode( '/', (string) $where, 2 )[0], [ 'project', 'theme' ], true ) === true )
					$mine[$name] = true;
			}

			$content = (string) ( $appData['./nino/filesystem/contentpath'] ?? '' );

			$held = static function( string $name, bool $any ) use ( $listed, $refused, $mine, $working, $content ): bool {

				if( isset( $listed[$name] ) === true && ( $any === true || in_array( $listed[$name]['origin'] ?? '', [ 'project', 'theme' ], true ) === true ) )
					return true;

				if( ( $any === true ? isset( $refused[$name] ) : isset( $mine[$name] ) ) === true || file_exists( $content. \Nino\Blocks::OWN. '/'. $name ) === true || is_link( $content. \Nino\Blocks::OWN. '/'. $name ) === true )
					return true;

				foreach( array_keys( $working ) as $path )
					if( str_starts_with( (string) $path, 'blocks/'. $name. '/' ) === true )
						return true;

				return false;
			};

			// A key that only a feature holds is free: the copy in the working theme displaces the block of the feature by the rank rule of the kernel (the block of the theme stays, the one of the feature is
			// refused), and the owner wants the copy under the key of the block it was taken from, so that pages that name the key keep their block
			if( $held( $key, false ) === false )
				return $key;

			for( $number = 2; $number < 1000; $number++ ) {

				$tail = '-'. $number;
				$as = rtrim( substr( $key, 0, \Nino\Components::NAME_LENGTH - strlen( $tail ) ), '-' ). $tail;

				if( $held( $as, true ) === false )
					return $as;
			}

			return '';
		}

		/**
		 *	The name a taken block is given where the name it has is held by another block of the library: the name and a number - the one the key has, where the key was counted, else 2 -, the
		 *	first number that is free in every language the name has. A name nothing holds is left as it is
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		mixed			$name					The name of block.json: a text, or a map of language => text
		 *	@param		int				$from					The first number to try
		 *	@param		string		$as						The key of the copy: the name of the block the register lists under it is not held
		 *
		 *	@return 	string|array							'' where the name is free, else the name in the form it was given in, with the number
		 */
		private static function _blockName( array &$appData, mixed $name, int $from, string $as ): string|array {

			$names = is_array( $name ) === true ? $name : [ \Nino\Blocks::FALLBACK => $name ];
			$names = array_filter( $names, static fn( mixed $text ): bool => is_string( $text ) === true && trim( $text ) !== '' );
			$held = [];

			foreach( \Nino\Blocks::all( $appData ) as $key => $block ) {

				// The block of a feature the copy displaces holds nothing once the copy is there
				if( (string) $key === $as )
					continue;

				$has = is_array( $block['name'] ?? null ) === true ? $block['name'] : [ \Nino\Blocks::FALLBACK => (string) ( $block['name'] ?? '' ) ];

				foreach( $has as $locale => $text )
					if( is_string( $text ) === true )
						$held[(string) $locale][mb_strtolower( trim( $text ), 'UTF-8' )] = true;
			}

			$taken = static function( array $candidates ) use ( $held ): bool {

				foreach( $candidates as $locale => $text )
					if( isset( $held[(string) $locale][mb_strtolower( trim( $text ), 'UTF-8' )] ) === true )
						return true;

				return false;
			};

			if( $names === [] || $taken( $names ) === false )
				return '';

			for( $number = $from; $number < $from + 10000; $number++ ) {

				$room = \Nino\Blocks::MAX_NAME - strlen( ' '. $number );
				$tried = array_map( static fn( string $text ): string => rtrim( mb_substr( trim( $text ), 0, $room ) ). ' '. $number, $names );

				if( $taken( $tried ) === false )
					return is_array( $name ) === true ? $tried + array_diff_key( $name, $tried ) : (string) reset( $tried );
			}

			return '';
		}

		/**
		 *	Take the folder of a block of another theme as a copy: the one path of the take of a block. Every file the one list of the source holds below blocks/<key>/ goes to blocks/<as>/ of the working
		 *	theme with its bytes, and block.json says where it comes from. The key of the copy is chosen under the lock, from the folder as it is there: two takes of one block are two copies
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$kind					shipped, installed or own
		 *	@param		string		$key					The key of the source
		 *	@param		string		$block				The key of the block in the source
		 *	@param		string		$stamp				As current() or stamp() answered it
		 *	@param		array			$answer				What take() answers where nothing was done
		 *
		 *	@return 	array											As take() answers it
		 */
		private static function _takeBlock( array &$appData, string $kind, string $key, string $block, string $stamp, array $answer ): array {

			$taken = self::_taken( $appData, $kind, $key );
			$answer['source'] = $taken['source'];

			if( $taken['problem'] !== null )
				return [ 'problem' => $taken['problem'] ] + $answer;

			$folder = self::_folder( $taken['files'], $block );
			$json = json_decode( $folder['block.json'] ?? '', true );

			// What is not there to take is told before the lock is asked for: a source is only read
			if( is_array( $json ) === false || isset( $folder['block.tpl'] ) === false )
				return [ 'problem' => [ 'code' => 'missing', 'path' => $answer['path'], 'params' => [ $key ] ] ] + $answer;

			return self::_putFolder( $appData, $folder, $json, $taken['says'], $block, $stamp, $answer );
		}

		/**
		 *	Take the folder of a block that is not one of a theme of the project as a copy: the way a block of a pool is taken. The files of the folder go to blocks/<as>/ of the working theme with their
		 *	bytes and the block.json says where they come from, by the key, the name and the one path of take() of a block: the key of the copy is the key of the block where nothing but a feature holds it (_blockKey()), else the key
		 *	with -2, -3 ... behind it, chosen under the lock from the folder of the theme as it is there
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$folder				path => bytes below the folder of the block, as blockFolder() answers them
		 *	@param		array			$says					Where the block comes from: [ 'theme' => the key, 'name' => its name, 'version' => its version ], as \Nino\Packages::sourceValid() takes it
		 *	@param		string		$block				The key of the block
		 *	@param		string		$stamp				As current() or stamp() answered it
		 *
		 *	@return 	array											As take() answers it for a block, with 'source' => null and 'path' => blocks/<block>; 'problem' is also source where $says is no source, and missing where the folder has no block.json
		 *																that is an object or no block.tpl, with the key of the block as the parameter
		 */
		public static function takeFolder( array &$appData, array $folder, array $says, string $block, string $stamp ): array {

			$answer = [ 'problem' => null, 'source' => null, 'path' => 'blocks/'. $block, 'as' => '', 'named' => '', 'hard' => false, 'written' => [], 'removed' => [], 'stamp' => $stamp, 'report' => null, 'state' => '', 'maintenance' => null, 'part' => null ];

			if( \Nino\Packages::sourceValid( $says ) === false )
				return [ 'problem' => [ 'code' => 'source', 'path' => '', 'params' => [ $block ] ] ] + $answer;

			$json = json_decode( $folder['block.json'] ?? '', true );

			if( is_array( $json ) === false || isset( $folder['block.tpl'] ) === false )
				return [ 'problem' => [ 'code' => 'missing', 'path' => $answer['path'], 'params' => [ $block ] ] ] + $answer;

			return self::_putFolder( $appData, $folder, $json, $says, $block, $stamp, $answer );
		}

		/**
		 *	Put the folder of a block into the working theme as a copy under the lock: what take() of a block and takeFolder() do after they have checked what they were given
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$folder				path => bytes below the folder of the block
		 *	@param		array			$json					The block.json of the folder, decoded
		 *	@param		array			$says					Where the block comes from
		 *	@param		string		$block				The key of the block
		 *	@param		string		$stamp				As current() or stamp() answered it
		 *	@param		array			$answer				What take() answers where nothing was done
		 *
		 *	@return 	array											As take() answers it
		 */
		private static function _putFolder( array &$appData, array $folder, array $json, array $says, string $block, string $stamp, array $answer ): array {

			$result = Store::under( $appData, static function() use ( &$appData, $folder, $json, $says, $block, $stamp, $answer ): array {

				if( Store::stamp( $appData ) !== $stamp )
					return [ 'problem' => [ 'code' => 'changed', 'path' => '', 'params' => [] ] ] + $answer;

				$as = self::_blockKey( $appData, $block, \Nino\Packages::read( \Nino\Packages::THEME, Store::dir( $appData ) )['files'] );

				if( $as === '' )
					return [ 'problem' => [ 'code' => 'write', 'path' => 'blocks/'. $block, 'params' => [] ] ] + $answer;

				$put = [];

				foreach( $folder as $name => $bytes )
					$put['blocks/'. $as. '/'. $name] = $bytes;

				// The name a block has is its own among the tiles of the dialog "Insert block": a copy whose name another block holds is given a free one
				$named = self::_blockName( $appData, $json['name'] ?? '', $as === $block ? 2 : max( 2, (int) substr( $as, (int) strrpos( $as, '-' ) + 1 ) ), $as );
				$changes = [ 'source' => $says ];

				if( $named !== '' )
					$changes['name'] = $named;

				// The theme the block was taken from: the copy refers to nothing there
				$put['blocks/'. $as. '/block.json'] = (string) json_encode( array_replace( $json, $changes ) );

				$done = self::_changed( $appData, $put );

				return [ 'as' => $done['problem'] === null ? $as : '', 'named' => $done['problem'] === null ? $named : '' ] + $done + $answer;
			}, $problem );

			return $result ?? [ 'problem' => $problem ] + $answer;
		}

		/**
		 *	What the build says of a group after a part or a look of it was taken: the compiler's word - it applies, it rests, it is absent, or it applies and values are left out
		 *
		 *	@param		array|null	$report				The report of the build, as _changed() answers it
		 *	@param		string		$group
		 *
		 *	@return 	array											[ 'group', 'word', 'why', 'have', 'contract', 'dropped' ]
		 */
		private static function _word( ?array $report, string $group ): array {

			$word = [ 'group' => $group, 'word' => 'applies', 'why' => '', 'have' => '', 'contract' => '', 'dropped' => [] ];

			if( in_array( $group, array_map( 'strval', (array) ( $report['absent'] ?? [] ) ), true ) === true )
				return [ 'word' => 'absent' ] + $word;

			foreach( (array) ( $report['resting'] ?? [] ) as $one )
				if( is_array( $one ) === true && ( $one['part'] ?? null ) === $group )
					return [ 'word' => 'rests', 'why' => (string) ( $one['why'] ?? '' ), 'have' => (string) ( $one['have'] ?? '' ), 'contract' => (string) ( $one['contract'] ?? '' ) ] + $word;

			foreach( (array) ( $report['dropped'] ?? [] ) as $one )
				if( is_array( $one ) === true && ( $one['part'] ?? null ) === $group )
					$word['dropped'][] = [ 'token' => (string) ( $one['token'] ?? '' ), 'value' => (string) ( $one['value'] ?? '' ), 'why' => (string) ( $one['why'] ?? '' ) ];

			return $word['dropped'] === [] ? $word : [ 'word' => 'dropped' ] + $word;
		}

		/**
		 *	The key and the version the working theme says of itself, the identity a source is told from it by
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											[ key, version ]; [] where the project has no working theme
		 */
		private static function _identity( array &$appData ): array {

			if( self::isTheme( $appData ) === false )
				return [];

			$json = (array) json_decode( (string) @file_get_contents( Store::dir( $appData ). '/theme.json' ), true );

			return isset( $json['key'], $json['version'] ) === true ? [ $json['key'], $json['version'] ] : [];
		}

		/**
		 *	The files of a source that something is taken from, and where it came from as a part or a look says it: the key, the name and the version of its theme.json
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$kind					shipped, installed or own
		 *	@param		string		$key					The key of the theme
		 *
		 *	@return 	array											'problem' => null, or source (there is no such theme) or the fault of reading the folder; 'files' => path => bytes; 'says' => [ 'theme', 'name', 'version' ];
		 *																'source' => [ 'kind', 'key', 'version', 'name' ]
		 */
		private static function _taken( array &$appData, string $kind, string $key ): array {

			$answer = [ 'problem' => null, 'files' => [], 'says' => [], 'source' => null ];
			$source = Sources::get( $appData, $kind, $key );

			if( $source === null )
				return [ 'problem' => [ 'code' => 'source', 'path' => '', 'params' => [ $key, $kind ] ] ] + $answer;

			$answer['source'] = [ 'kind' => $kind, 'key' => $key, 'version' => $source['version'], 'name' => $source['name'] ];

			$read = \Nino\Packages::read( \Nino\Packages::THEME, $source['dir'] );

			if( $read['problem'] !== null )
				return [ 'problem' => $read['problem'] ] + $answer;

			return [ 'files' => $read['files'], 'says' => [ 'theme' => $key, 'name' => $source['name'], 'version' => $source['version'] ] ] + $answer;
		}

		/**
		 *	Put a state back: the working theme is replaced by the theme of the state, as an activation replaces it, and built. Before that a state of the project as it is at that moment is
		 *	saved, in the same request, and where it cannot be saved nothing is changed. The values of Design stay as they are, unless $design says that the values of the state come
		 *	back with the theme (Design::restore()). The standard frames of the sides that the project owned when the state was saved (States::frames()) are laid back after the build as the
		 *	project's - byte for byte, not in the map of the build, their texts untouched - and those sides are not taken over (no backup for them); a state that holds none is put back as the theme says, except for a side the theme does not name: the frame the build wrote for it stays, as
		 *	the project's, with its texts (Frames::release()), where the build would remove it.
		 *	The texts of the frames the build writes and of the forms that rested when the state was saved (States::builtTexts()) are laid over what that build wrote, for the frames it owns after the change and for the forms with a word that rest (Frames::relay()): the texts a person changed in the panel
		 *	of the texts before the state was saved are back, and the stamps of the build stay, so that a later build that changes no form writes none. A state that was saved from a change that did not end puts back the folder as it was and sets the mark: nothing is built
		 *	from it until a whole change has ended it. A state with no theme - the project had none - is refused: it holds only the values of Design
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id						The name of the state
		 *	@param		string		$stamp				As current() or stamp() answered it
		 *	@param		bool			$design				Whether the colours, fonts and sizes of the state come back too
		 *	@param		bool			$maintenance	As activate() takes it
		 *
		 *	@return 	array											As activate() answers it, without 'source', and 'restored' => the name of the state put back; 'unmet', 'backup' and 'adopted' as there; 'unfinished' => whether the state is one of a change that did not end,
		 *																the folder is that mix and the build refused it; 'design' => null where the values of Design were not asked for, else whether they were put back.
		 *																'problem' is also nostate (there is no such state) and notheme (it holds none); 'kept' => the sides whose frame of the build stays as the project's, since the state holds none and its theme names none
		 */
		public static function restore( array &$appData, string $id, string $stamp, bool $design = false, bool $maintenance = false ): array {

			$answer = [ 'problem' => null, 'restored' => $id, 'written' => [], 'removed' => [], 'stamp' => $stamp, 'report' => null, 'state' => '', 'maintenance' => null, 'unfinished' => false, 'design' => null, 'unmet' => [ 'blocks' => [], 'looks' => [] ], 'backup' => '', 'adopted' => [], 'kept' => [] ];
			$state = States::get( $appData, $id );

			if( $state === null )
				return [ 'problem' => [ 'code' => 'nostate', 'path' => '', 'params' => [ $id ] ] ] + $answer;

			if( $state['whole'] === false )
				return [ 'problem' => [ 'code' => 'notheme', 'path' => '', 'params' => [ $id ] ] ] + $answer;

			$values = $design === true ? States::design( $appData, $id ) : null;
			$read = Store::readDir( $appData, $state['dir']. '/'. States::THEME );

			// What the state holds is held to the check of a theme as it is put back: a folder that was changed by hand since is no theme any more, and is refused before anything is saved
			if( $read['problem'] !== null )
				return [ 'problem' => $read['problem'] ] + $answer;

			$files = $read['files'];
			$unfinished = $state['unfinished'];

			// The standard frames the project owned when the state was saved come back as the project's after the build, so the sides they are for are not taken over; a state saved before
			// they were held has none and takes over what activate() does
			$held = $unfinished === true ? [] : States::frames( $appData, $id );
			$heldTexts = $unfinished === true ? [] : States::frameTexts( $appData, $id );

			// The texts of the frames the build writes, as the project had them: laid over the texts of the build, whatever frames it makes (a state saved before they were held has none)
			$builtTexts = $unfinished === true ? [] : States::builtTexts( $appData, $id );

			// A header or footer of the project that no theme wrote, where the theme of the state names one: see activate()
			$adopt = $unfinished === true ? [] : array_values( array_diff( Frames::foreign( $appData, $files ), array_keys( $held ) ) );

			// A side the state holds no frame of and whose block the theme of the state does not name - every state saved before the frames were built is one - is not put back as no frame: the
			// file the build wrote, and its texts, stay as the project's, and the answer says which ('kept'). A side the theme names stays the build's: the build writes the block it names, or, where
			// the file is the project's, the takeover below makes its backup first (a block that is named and not there is an empty frame, as it is for an activation). A state that holds the frame
			// of the side lays it after the build. A project with no frame of the build has nothing to release, and a state that did not end builds nothing. Which of these files the build owns is
			// read from the map under the lock, in the change
			$theme = (array) json_decode( (string) ( $files['theme.json'] ?? '' ), true );
			$named = is_array( $theme['frames'] ?? null ) === true ? $theme['frames'] : [];
			$release = $unfinished === true ? [] : array_values( array_filter( self::SIDES, static fn( string $side ): bool => isset( $held[$side] ) === false && is_string( $named[$side] ?? null ) === false ) );

			if( $adopt !== [] ) {

				$adopted = self::adoptFrames( $appData, $adopt, false );

				if( $adopted['problem'] !== null )
					return [ 'problem' => $adopted['problem'] ] + $answer;

				$answer['backup'] = $adopted['backup'];
				$answer['adopted'] = $adopted['adopted'];
			}

			$result = Store::under( $appData, static function() use ( &$appData, $files, $stamp, $answer, $id, $maintenance, $unfinished, $adopt, $release, $held, $heldTexts, $builtTexts ): array {

				if( Store::stamp( $appData ) !== $stamp )
					return [ 'problem' => [ 'code' => 'changed', 'path' => '', 'params' => [] ] ] + $answer;

				return self::_hard( $appData, 'restore', $id, $maintenance, static function() use ( &$appData, $files, $unfinished, $adopt, $release, $held, $heldTexts, $builtTexts ): array {

					// After the state of the project is saved (_hard()), before the build, under the same lock: the sides are not in the list of the build when it runs, so it removes neither the file
					// nor its texts. A change that fails after this leaves the file, the texts and the map as they are: the website shows the frame it showed and the side is the project's, which harms
					// nothing - the next takeover of the side finds the file foreign and makes its backup - so the map is not put back
					$kept = $release === [] ? [] : Frames::release( $appData, $release );

					if( $kept === null )
						return [ 'problem' => [ 'code' => 'laid', 'path' => ltrim( self::MAP, '/' ), 'params' => [] ], 'written' => [], 'removed' => [] ];

					$old = \Nino\Packages::read( \Nino\Packages::THEME, Store::dir( $appData ) );

					$made = self::_changed( $appData, $files + array_fill_keys( array_keys( array_diff_key( $old['files'], $files ) ), null ), true, $unfinished, $adopt );
					$made['kept'] = $kept;

					if( $made['problem'] === null && $held !== [] && Frames::lay( $appData, $held, $heldTexts ) === false )
						$made['problem'] = [ 'code' => 'laid', 'path' => 'templates', 'params' => [] ];

					// After lay(): the map then names the frames the build still owns
					if( $made['problem'] === null && $builtTexts !== [] && Frames::relay( $appData, $builtTexts ) === false )
						$made['problem'] = [ 'code' => 'laid', 'path' => 'text', 'params' => [] ];

					// The mark that the state sets is no refusal of the way back: the folder is what the state held, and the build says that it is not built
					if( $unfinished === true && ( $made['problem']['code'] ?? '' ) === 'unfinished' )
						return [ 'problem' => null, 'unfinished' => true ] + $made;

					return $made;
				} ) + $answer;
			}, $problem );

			if( $result === null )
				return [ 'problem' => $problem ] + $answer;

			if( $result['problem'] !== null )
				return $result;

			// The suggestion of the theme is another: Design builds the stylesheet of the brand from the values of the project, or from the ones of the state where they come back too
			if( $design === true )
				$result['design'] = $values !== null && Design::restore( $appData, $values ) === true;
			else if( $result['unfinished'] === false )
				Design::build( $appData );

			// What the pages name that the theme of the state has not: a state that did not end was not built, and its folder is the mix that the build refused
			if( $result['unfinished'] === false )
				$result['unmet'] = self::_unmet( $appData );

			return $result;
		}

		/**
		 *	Make the header or the footer of the project the theme's: the standard frames of the sides (templates/frame-header.tpl, frame-footer.tpl) that the project has and no build of
		 *	a theme wrote are replaced by the next build, so before that a backup of the kernel is made - like the conversion makes one, with Convert::backup(), and for the same reason: what a
		 *	person built in the file, and the texts under /template/frame-<side>/, are not in a state of the theme (States holds theme/ and design.json) and come back with the backup
		 *	only. Where no file of the sides is the project's, nothing is made and the answer says so
		 *
		 *	activate(), restore() and convert() call it where the theme they bring names a header or a footer, and the Theme lab calls it before it names one ("As standard of the website").
		 *	The backup is made before any lock of the working theme is taken, so a caller does not hold the lock of the writers; the maintenance mode must be off for it, as for the conversion:
		 *	a backup made in the mode would put the mode into every restore of it. With $mark the sides are the build's from then on - the next build of the working theme writes each from the block theme.json names
		 *	for it, and removes it where theme.json names none; without it the caller passes the sides to Compiler::build() itself
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$sides				The sides to take, header and footer; [] for those the working theme names and whose file is the project's
		 *	@param		bool			$mark					Whether the sides become the build's at once
		 *
		 *	@return 	array											'problem' => null, or frames_mode (the website is in the maintenance mode), backup, backup_busy, backup_disk (as convert() says them), busy, unlockable, laid (the list of the files that the build owns cannot be written);
		 *																'adopted' => the sides whose file is the project's and is replaced, [] where there is none; 'backup' => the name of the archive, '' where none was made; 'lacking' => the files the archive lacks
		 */
		public static function adoptFrames( array &$appData, array $sides = [], bool $mark = true ): array {

			$answer = [ 'problem' => null, 'adopted' => [], 'backup' => '', 'lacking' => [] ];

			if( $sides === [] )
				$sides = Frames::foreign( $appData, Store::read( $appData )['files'] );

			$sides = array_values( array_intersect( self::SIDES, $sides ) );
			$owned = Frames::map( $appData )['files'];

			// Only a file that is there and the build did not write is the project's
			$sides = array_values( array_filter( $sides, static function( string $side ) use ( &$appData, $owned ): bool {

				$file = \Nino\Filesystem::path( $appData, '/templates/frame-'. $side. '.tpl' );

				return ( is_file( $file ) === true || is_link( $file ) === true ) && in_array( 'frame-'. $side. '.tpl', $owned, true ) === false;
			} ) );

			if( $sides === [] )
				return $answer;

			if( self::maintenanceOn( $appData ) === true )
				return [ 'problem' => [ 'code' => 'frames_mode', 'path' => '', 'params' => [] ] ] + $answer;

			$backup = Convert::backup( $appData );

			if( $backup['problem'] !== null )
				return [ 'problem' => $backup['problem'] ] + $answer;

			$answer['backup'] = $backup['id'];
			$answer['lacking'] = $backup['lacking'];
			$answer['adopted'] = $sides;

			if( $mark === false )
				return $answer;

			$done = Store::under( $appData, static function() use ( &$appData, $sides ): bool {
				return Frames::adopt( $appData, $sides );
			}, $problem );

			if( $done !== true )
				return [ 'problem' => $problem ?? [ 'code' => 'laid', 'path' => ltrim( self::MAP, '/' ), 'params' => [] ] ] + $answer;

			return $answer;
		}

		/**
		 *	What the conversion of this project would do, for the dialog of the panel: the templates it replaces and those it has none of, whether style.css holds rules. Null where it is
		 *	not offered - the project has no page of its own, or it is a theme website
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array|null								As Convert::offer() answers it
		 */
		public static function offer( array &$appData ): ?array {
			return Convert::offer( $appData );
		}

		/**
		 *	Make a website of the setup wizard a theme website, once. The steps are, in this order: the backup of the kernel (without it nothing is changed: the answer is the problem
		 *	backup, backup_busy or backup_disk, one of them after a try more where the backups are busy) - a state of the project, the one entry of every hard change - the maintenance mode
		 *	where $maintenance asks for it, which is after the backup only, because a backup that is made in the mode would put the mode into every restore of it - the templates that are replaced and
		 *	style.css into before/, style.css empty, the templates of the feature laid over the ones the project has, the words they lack, the menus, and the theme Nino as the working theme
		 *	together with the blocks of the project that it can hold - then the build, and Design builds the stylesheet of the brand anew. Words, pictures, the other pages and templates
		 *	of other features are not touched; see Convert for what is laid and what a stop leaves
		 *
		 *	A project that has a theme.json in the working theme is refused with the code converted: one conversion, and an unfinished change of the theme is ended by an activation
		 *
		 *	One conversion runs at a time (LOCK_CONVERT): the check that none is done, the backup and the change are under it, so a second request finds the project converted and makes no backup.
		 *	A conversion that began and stopped (Convert::begun()) is ended by a run that makes no backup while the first archive is there - it is named, 'backupKind' first; where it is gone
		 *	a backup is made with the mode off ('late'), and the run is refused with convert_mode while the mode is on. A first conversion is refused with convert_mode_on while the mode is on, before any backup
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		bool			$maintenance	As activate() takes it
		 *
		 *	@return 	array											'problem' => null, or converted, unit (the templates of the feature are not there), backup, backup_busy, backup_disk, laid (a file of the project that could not be written, with its path), busy, unlockable,
		 *																state, or what a change of the working theme says; 'backup' => the name of the archive, '' where there is none; 'lacking' => the files the archive lacks; 'state', 'maintenance' as activate() answers them;
		 *																'written', 'removed' => the files the conversion changed (of the project and of the theme); 'report' => the report of the build;
		 *																'laid' => what Convert::lay() answers, null where the conversion did not get there; 'blocks' => what Convert::blocks() answers, with 'left' => the keys that could not be taken out of private/blocks
		 */
		public static function convert( array &$appData, bool $maintenance = false ): array {

			// One conversion at a time, from the check that none is done to its end: a second request waits here, and finds the project converted, with no backup of its own
			$mine = \Nino\Filesystem::isLocked( $appData, self::LOCK_CONVERT ) === false;

			if( $mine === true && \Nino\Filesystem::lockFile( $appData, self::LOCK_CONVERT, true ) === false )
				return [ 'problem' => [ 'code' => 'busy', 'path' => '', 'params' => [] ], 'backup' => '', 'backupKind' => '', 'lacking' => [], 'state' => '', 'maintenance' => null, 'written' => [], 'removed' => [], 'stamp' => '', 'report' => null, 'laid' => null, 'blocks' => null ];

			try {
				return self::_convert( $appData, $maintenance );
			}
			finally {

				if( $mine === true )
					\Nino\Filesystem::unlockFile( $appData, self::LOCK_CONVERT );
			}
		}

		/**
		 *	The steps of convert(), the lock of the conversion held
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		bool			$maintenance
		 *
		 *	@return 	array											As convert() answers it
		 */
		private static function _convert( array &$appData, bool $maintenance ): array {

			$answer = [ 'problem' => null, 'backup' => '', 'backupKind' => '', 'lacking' => [], 'state' => '', 'maintenance' => null, 'written' => [], 'removed' => [], 'stamp' => '', 'report' => null, 'laid' => null, 'blocks' => null ];

			// A website that shows a theme is converted, whether the theme.json is there or was taken away by hand: working() says it
			if( self::working( $appData ) === true )
				return [ 'problem' => [ 'code' => 'converted', 'path' => '', 'params' => [] ] ] + $answer;

			$unit = Convert::unit();
			$shipped = array_values( array_filter( Sources::all( $appData ), static fn( array $source ): bool => $source['kind'] === Sources::SHIPPED ) );

			if( $unit === null || $shipped === [] )
				return [ 'problem' => [ 'code' => 'unit', 'path' => '', 'params' => [] ] ] + $answer;

			// A conversion that stopped has its backup, the first one: it holds the website as it was, and a backup made at that point would hold what the stop left - in the maintenance mode, where the
			// stop left it on. So a run that ends the conversion makes none while that archive is there. Where it is gone, a backup is made with the mode off only, and is named for what it holds
			$begun = Convert::begun( $appData );

			if( $begun !== null && $begun['there'] === true ) {
				$backup = [ 'problem' => null, 'id' => $begun['backup'], 'lacking' => [] ];
				$answer['backupKind'] = 'first';
			}
			elseif( self::maintenanceOn( $appData ) === true )
				return [ 'problem' => [ 'code' => $begun === null ? 'convert_mode_on' : 'convert_mode', 'path' => '', 'params' => [] ] ] + $answer;
			else {

				// The backup holds none of the locks of this request that it can do without: the lock of the working theme is taken after it
				$backup = Convert::backup( $appData );
				$answer['backupKind'] = $begun === null ? 'new' : 'late';
			}

			if( $backup['problem'] !== null )
				return [ 'problem' => $backup['problem'] ] + $answer;

			$answer['backup'] = $backup['id'];
			$answer['lacking'] = $backup['lacking'];
			$key = (string) $shipped[0]['key'];

			$result = Store::under( $appData, static function() use ( &$appData, $unit, $key, $maintenance, $answer ): array {

				// Another request converted the project while the backup was made
				if( self::working( $appData ) === true )
					return [ 'problem' => [ 'code' => 'converted', 'path' => '', 'params' => [] ] ] + $answer;

				return self::_hard( $appData, 'convert', $answer['backup'], $maintenance, static function() use ( &$appData, $unit, $key ): array {

					$laid = Convert::lay( $appData, $unit );

					if( $laid['problem'] !== null )
						return [ 'problem' => $laid['problem'], 'written' => $laid['written'], 'removed' => [], 'stamp' => Store::stamp( $appData ), 'report' => null, 'laid' => $laid ];

					$taken = self::_source( $appData, Sources::SHIPPED, $key );

					if( $taken['problem'] !== null )
						return [ 'problem' => $taken['problem'], 'written' => $laid['written'], 'removed' => [], 'stamp' => Store::stamp( $appData ), 'report' => null, 'laid' => $laid ];

					$blocks = Convert::blocks( $appData, $taken['files'] );
					$files = $taken['files'] + $blocks['files'];
					$old = \Nino\Packages::read( \Nino\Packages::THEME, Store::dir( $appData ) );

					// The working theme is the files of the theme Nino and the blocks that move, as a whole change: it goes on over a change that did not end, and ends it. The header and the footer the
					// setup wizard made are replaced by the ones the theme names - the backup of the conversion holds them
					$made = self::_changed( $appData, $files + array_fill_keys( array_keys( array_diff_key( $old['files'], $files ) ), null ), true, false, array_merge( Frames::foreign( $appData, $taken['files'] ), [ 'keep' ] ) );
					$blocks['left'] = $made['problem'] === null ? Convert::release( $appData, $blocks['moved'] ) : $blocks['moved'];

					return [ 'written' => array_merge( $laid['written'], $made['written'] ), 'laid' => $laid, 'blocks' => $blocks ] + $made;
				} ) + $answer;
			}, $problem );

			if( $result === null )
				return [ 'problem' => $problem ] + $answer;

			// The suggestion of the theme is another: Design asks for it when it builds
			if( $result['problem'] === null )
				Design::build( $appData );

			return $result;
		}

		/**
		 *	Take the theme of a state into the own themes of the project: the folder theme/ of the state becomes private/data/theme/own/<key>/, by the rule of every own theme - see keep(). The state stays.
		 *	A state that was saved from a change that did not end is never kept
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id						The name of the state
		 *	@param		string		$how					'', 'replace' or 'both'
		 *
		 *	@return 	array											As keep() answers it, and the problem nostate, notheme or state_unfinished (the state was saved from a change that did not end) before it
		 */
		public static function keepState( array &$appData, string $id, string $how = '' ): array {

			$answer = [ 'problem' => null, 'key' => '', 'version' => '', 'dir' => '', 'files' => 0, 'replaced' => false, 'taken' => null ];

			$result = Store::under( $appData, static function() use ( &$appData, $id, $how, $answer ): array {

				self::_sweepOwn( $appData );

				$state = States::get( $appData, $id );

				if( $state === null )
					return [ 'problem' => [ 'code' => 'nostate', 'path' => '', 'params' => [ $id ] ] ] + $answer;

				if( $state['whole'] === false )
					return [ 'problem' => [ 'code' => 'notheme', 'path' => '', 'params' => [ $id ] ] ] + $answer;

				// A state saved from a change that did not end holds files of two themes: it can be put back, and it is no theme to keep among the own ones
				if( $state['unfinished'] === true )
					return [ 'problem' => [ 'code' => 'state_unfinished', 'path' => '', 'params' => [ $id ] ] ] + $answer;

				$read = Store::readDir( $appData, $state['dir']. '/'. States::THEME );

				if( $read['problem'] !== null )
					return [ 'problem' => $read['problem'] ] + $answer;

				// The lock is held: keep() runs with it
				return self::keep( $appData, $read['files'], $how );
			}, $problem );

			return $result ?? [ 'problem' => $problem ] + $answer;
		}

		/**
		 *	Take the files of a theme into the own themes of the project: they become private/data/theme/own/<key>/, checked as a theme, written beside the place and renamed into it, under the
		 *	lock of the writers, so that of two requests with one key one is kept and the other is told the key is taken
		 *
		 *	A taken key is dealt with as a theme that is put beside another is (the concept's rule for a key that is taken): where the own themes hold the key, $how says what is done - ''
		 *	asks (the answer is the problem exists, with what the theme there is), 'replace' puts the theme in the place of the one there, whole, 'both' keeps both, the new one under the next free
		 *	<key>-<n>. A key that a shipped or an installed theme carries is never taken over: the theme is kept under the next free <key>-<n> without a question, as the key of a theme of the
		 *	project that is put beside them is. The theme under a new key has the name <name> (<n>) in every language, the n of the key. There is no rule of versions: a theme of an older version
		 *	replaces one of a newer. The own themes hold OWN_MOST themes at most, a replaced one not counted. A stage a stopped request left in own/ is removed first
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$files				path => bytes of a theme, as an archive or a state gives them
		 *	@param		string		$how					'', 'replace' or 'both'
		 *
		 *	@return 	array											'problem' => null, or busy, unlockable, a fault of the theme, exists (the own themes have a folder of that key and $how did not say), many (the own themes are full), keepwrite (own/ cannot be written; 'path' the file);
		 *																'key' => the key it is kept under, 'version', 'dir', 'files' as Package::place() says; 'replaced' => whether a theme of the own themes was replaced; 'taken' => with exists, [ 'version', 'time' ] of the theme in the way
		 */
		public static function keep( array &$appData, array $files, string $how = '' ): array {

			$answer = [ 'problem' => null, 'key' => '', 'version' => '', 'dir' => '', 'files' => 0, 'replaced' => false, 'taken' => null ];
			$how = in_array( $how, [ 'replace', 'both' ], true ) === true ? $how : '';

			$result = Store::under( $appData, static function() use ( &$appData, $files, $how, $answer ): array {

				self::_sweepOwn( $appData );

				$problem = \Nino\Packages::check( $appData, \Nino\Packages::THEME, $files );
				$says = $problem === null ? \Nino\Packages::identity( \Nino\Packages::THEME, $files ) : null;

				if( $says === null )
					return [ 'problem' => $problem ?? [ 'code' => 'json', 'path' => 'theme.json', 'params' => [ \Nino\Packages::DEPTH ] ] ] + $answer;

				$key = $says['key'];
				$target = self::keepTarget( $appData, $key );
				$as = $key;

				if( $target['own'] !== null && $how === '' )
					return [ 'problem' => [ 'code' => 'exists', 'path' => '', 'params' => [ $key ] ], 'taken' => $target['own'] ] + $answer;

				if( ( $target['own'] !== null && $how === 'both' ) || ( $target['own'] === null && $target['other'] === true ) )
					$as = self::keepFree( $appData, $key );

				$replace = $target['own'] !== null && $how === 'replace';

				if( $replace === false && Sources::count( $appData, Sources::OWN ) >= self::OWN_MOST )
					return [ 'problem' => [ 'code' => 'many', 'path' => '', 'params' => [ self::OWN_MOST ] ] ] + $answer;

				if( $as !== $key )
					$files = self::_rekey( $files, $as );

				$placed = $replace === true ? self::_replaceOwn( $appData, $files, $key ) : Package::place( $appData, $files );

				// What cannot be written here is the own themes, not the working theme: its own code, with the file
				if( ( $placed['problem']['code'] ?? '' ) === 'write' )
					$placed['problem'] = [ 'code' => 'keepwrite', 'path' => (string) ( $placed['problem']['path'] ?? '' ), 'params' => [] ];

				return $placed + [ 'replaced' => $replace === true && $placed['problem'] === null, 'taken' => null ];
			}, $problem );

			return $result ?? [ 'problem' => $problem ] + $answer;
		}

		/**
		 *	Take a theme out of the own themes of the project: its folder is set aside under a name that begins with a dot - which no listing shows and the sweep of the own themes removes, as it
		 *	removes a stage - and removed, under the lock of the writers. Never the working theme: the own theme that has the key and the version of the working theme is the one the list marks as
		 *	working (it is the first of the sources the mark looks at), so it is refused
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The key of the own theme
		 *
		 *	@return 	array											'problem' => null, or source (there is no such own theme), working (it is the working theme), busy, unlockable, ownremove (the folder is not taken away; 'params' the key); 'key' => the key
		 */
		public static function removeOwn( array &$appData, string $key ): array {

			$answer = [ 'problem' => null, 'key' => $key ];

			$result = Store::under( $appData, static function() use ( &$appData, $key, $answer ): array {

				self::_sweepOwn( $appData );

				$source = Sources::get( $appData, Sources::OWN, $key );

				if( $source === null )
					return [ 'problem' => [ 'code' => 'source', 'path' => '', 'params' => [ $key, Sources::OWN ] ] ] + $answer;

				$file = Store::dir( $appData ). '/theme.json';
				$working = self::isTheme( $appData ) === true ? (array) json_decode( (string) @file_get_contents( $file ), true ) : [];

				if( ( $working['key'] ?? null ) === $source['key'] && ( $working['version'] ?? null ) === $source['version'] )
					return [ 'problem' => [ 'code' => 'working', 'path' => '', 'params' => [ $key ] ] ] + $answer;

				// The name of a stage that the sweep removes, as a stage of a keep is: a stopped request leaves no theme that is half taken away
				$aside = dirname( $source['dir'] ). '/.'. $key. '.'. bin2hex( random_bytes( 6 ) ). '.tmp';

				if( @rename( $source['dir'], $aside ) === false )
					return [ 'problem' => [ 'code' => 'ownremove', 'path' => '', 'params' => [ $key ] ] ] + $answer;

				\Nino\Filesystem::removeDir( $aside );

				return [ 'problem' => file_exists( $aside ) === true ? [ 'code' => 'ownremove', 'path' => '', 'params' => [ $key ] ] : null ] + $answer;
			}, $problem );

			return $result ?? [ 'problem' => $problem ] + $answer;
		}

		/**
		 *	The files of a theme under another key: theme.json says the new key, and the name of the theme gets the number the key ends in - the copy <key>-3 of "Nino" is "Nino (3)", in every
		 *	language of the name, so that two copies of one theme are told apart in a list. The name is cut to the length a name may have where the website uses it as the label of its blocks
		 *	(\Nino\Blocks::MAX_NAME), the number kept
		 *
		 *	@param		array			$files				path => bytes of a theme that is checked, with a theme.json
		 *	@param		string		$as						The new key, <key>-<n> as keepFree() makes it
		 *
		 *	@return 	array											The same files, with the theme.json written in the form of the store
		 */
		private static function _rekey( array $files, string $as ): array {

			$json = (array) json_decode( (string) $files['theme.json'], true );
			$suffix = ' ('. (int) substr( $as, (int) strrpos( $as, '-' ) + 1 ). ')';
			$room = max( 1, \Nino\Blocks::MAX_NAME - mb_strlen( $suffix ) );
			$name = $json['name'] ?? $as;

			$told = [];

			foreach( is_array( $name ) === true ? $name : [ '' => $name ] as $locale => $text )
				$told[$locale] = rtrim( mb_substr( (string) $text, 0, $room ) ). $suffix;

			$json['key'] = $as;
			$json['name'] = is_array( $name ) === true ? $told : $told[''];
			$files['theme.json'] = Store::form( 'theme.json', (string) json_encode( $json ) );

			return $files;
		}

		/**
		 *	What a key is in the way of, for the question that keeping a state asks: the own theme of that key, and whether a shipped or an installed theme carries it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key
		 *
		 *	@return 	array											'own' => null, or [ 'version', 'time' ] of the folder in the own themes; 'other' => whether a shipped or an installed theme carries the key
		 */
		public static function keepTarget( array &$appData, string $key ): array {

			$dir = \Nino\Filesystem::path( $appData, self::OWN. '/'. $key );
			$own = null;

			if( file_exists( $dir ) === true || is_link( $dir ) === true ) {

				$source = Sources::get( $appData, Sources::OWN, $key );
				$time = is_file( $dir. '/theme.json' ) === true ? (int) @filemtime( $dir. '/theme.json' ) : (int) @filemtime( $dir );
				$own = [ 'version' => $source === null ? '' : (string) $source['version'], 'time' => $time ];
			}

			return [ 'own' => $own, 'other' => Sources::get( $appData, Sources::SHIPPED, $key ) !== null || Sources::get( $appData, Sources::INSTALLED, $key ) !== null ];
		}

		/**
		 *	The next free key beside a key: <key>-2, <key>-3 ... that no own, shipped or installed theme has
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key
		 *
		 *	@return 	string
		 */
		public static function keepFree( array &$appData, string $key ): string {

			for( $number = 2; ; $number++ ) {

				$free = substr( $key, 0, max( 1, \Nino\Components::NAME_LENGTH - strlen( '-'. $number ) ) ). '-'. $number;
				$target = self::keepTarget( $appData, $free );

				if( $target['own'] === null && $target['other'] === false )
					return $free;
			}
		}

		/**
		 *	Put the files of a theme in the place of the own theme of that key: written beside, the one there set aside, the new one renamed into its place, the old one removed. Where a step
		 *	fails the one that was there is as it was. The stages carry a dot at the front of their names, which the listing of the own themes passes over, so that a stage a killed process
		 *	left is never taken for an own theme (_sweepOwn() removes it, or gives the old theme back)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$files
		 *	@param		string		$key
		 *	@param		\Closure|null								$between			Called between the two renames, for a test that makes the second one fail
		 *
		 *	@return 	array											As Package::place() answers
		 */
		private static function _replaceOwn( array &$appData, array $files, string $key, ?\Closure $between = null ): array {

			$dir = \Nino\Filesystem::path( $appData, self::OWN. '/'. $key );
			$new = dirname( $dir ). '/.'. $key. '.'. bin2hex( random_bytes( 6 ) ). '.tmp';
			$aside = dirname( $dir ). '/.'. $key. '.'. bin2hex( random_bytes( 6 ) ). '.old';
			$placed = Package::place( $appData, $files, $new );

			if( $placed['problem'] !== null )
				return $placed;

			$moved = @rename( $dir, $aside );

			if( $moved === true && $between !== null )
				$between( $new );

			if( $moved === false || @rename( $new, $dir ) === false ) {

				// The one that was there goes back where the first step took it from
				if( is_dir( $aside ) === true && file_exists( $dir ) === false )
					@rename( $aside, $dir );

				\Nino\Filesystem::removeDir( $new );

				return [ 'problem' => [ 'code' => 'write', 'path' => '', 'params' => [] ] ] + $placed;
			}

			\Nino\Filesystem::removeDir( $aside );

			return [ 'dir' => $dir ] + $placed;
		}

		/**
		 *	Clear the stages of a replace that was killed: the caller holds the lock. A new stage is removed. A theme that was set aside is given back to its place where the place is empty -
		 *	the process was killed between the two renames, and the own theme is that one - and removed where the place is taken
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		private static function _sweepOwn( array &$appData ): void {

			$parent = \Nino\Filesystem::path( $appData, self::OWN );

			foreach( is_dir( $parent ) === true ? (array) scandir( $parent ) : [] as $name ) {

				if( is_string( $name ) === false || preg_match( '/^\.([a-z0-9-]+)\.[0-9a-f]{12}\.(tmp|old)(\.[0-9a-f]{12}\.tmp)?$/D', $name, $part ) !== 1 )
					continue;

				$stage = $parent. '/'. $name;
				$place = $parent. '/'. $part[1];

				if( $part[2] === 'old' && isset( $part[3] ) === false && file_exists( $place ) === false && is_link( $place ) === false && is_dir( $stage ) === true && is_link( $stage ) === false )
					@rename( $stage, $place );
				else
					\Nino\Filesystem::removeDir( $stage );
			}
		}

		/**
		 *	Delete a state
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id						The name of the state
		 *
		 *	@return 	array											'problem' => null, or nostate, convert_open (the state of a conversion that is not ended), busy, unlockable, remove (the state is still there)
		 */
		public static function removeState( array &$appData, string $id ): array {

			$result = Store::under( $appData, static function() use ( &$appData, $id ): array {

				if( States::get( $appData, $id ) === null )
					return [ 'problem' => [ 'code' => 'nostate', 'path' => '', 'params' => [ $id ] ] ];

				// The state of a conversion that is not ended is the name of its backup: the panel would forget the conversion with it
				$begun = Convert::begun( $appData );

				if( self::isTheme( $appData ) === false && $begun !== null && $begun['state'] === $id )
					return [ 'problem' => [ 'code' => 'convert_open', 'path' => '', 'params' => [] ] ];

				return [ 'problem' => States::remove( $appData, $id ) === true ? null : [ 'code' => 'remove', 'path' => $id, 'params' => [] ] ];
			}, $problem );

			return $result ?? [ 'problem' => $problem ];
		}

		/**
		 *	Whether the website can be put into the maintenance mode from here: the module Maintenance is delivered and listed in the modules of the project
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	bool
		 */
		public static function maintenanceAvailable( array &$appData ): bool {

			return class_exists( '\\Nino\\Modules\\Maintenance' ) === true
				&& in_array( '\\Nino\\Modules\\Maintenance', array_map( static fn( mixed $class ): string => '\\'. ltrim( (string) $class, '\\' ), (array) ( $appData['/nino/modules'] ?? [] ) ), true );
		}

		/**
		 *	Whether the signed-in account may put the website into the maintenance mode from here: the module is there, and the account holds the right of its panel too - which no
		 *	right of this feature includes
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	bool
		 */
		public static function maintenanceMay( array &$appData ): bool {
			return self::maintenanceAvailable( $appData ) === true && \Nino\Admin\Admin::permitted( $appData, \Nino\Modules\Maintenance\Admin::MANAGE_PERM ) === true;
		}

		/**
		 *	Whether the website shows the maintenance page to its visitors
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	bool
		 */
		public static function maintenanceOn( array &$appData ): bool {
			return ( $appData['/nino/maintenance/status'] ?? false ) === true;
		}

		/**
		 *	Switch the maintenance mode, as a hard change does and as the panel's button does
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		bool			$on
		 *
		 *	@return 	bool											Whether the mode is as asked afterwards; false where the module is not there or config.php could not be written
		 */
		public static function maintenance( array &$appData, bool $on ): bool {
			return self::maintenanceAvailable( $appData ) === true && \Nino\Modules\Maintenance::set( $appData, $on ) === true;
		}

		/**
		 *	The suggestion for the brand that the working theme makes: the one of the last good build, as its report holds it - the brand of its theme.json, held to what Design takes
		 *	(\Nino\Modules\Design\Brand::suggestion()), [] where it had none or Design refused it. Never the folder as it is at the moment: the brand is the one of the output the
		 *	visitors see. Reads the report and changes nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											key => value of the brand, [] for none
		 */
		public static function brand( array &$appData ): array {

			$suggestion = Compiler::report( $appData )['suggestion'] ?? null;

			return is_array( $suggestion ) === true ? $suggestion : [];
		}

		/**
		 *	The stylesheet a set of files would give, in memory: the compiler that builds is the one that answers, and nothing is written. The caller names the kind and the
		 *	right of the preview. A set that is no theme gives ''
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$files				path => bytes, all the files of a theme; to change the working theme in a draft: array_replace( current()['files'], the changes )
		 *
		 *	@return 	string
		 */
		public static function draft( array &$appData, array $files ): string {
			return Compiler::draft( $appData, $files );
		}

		/**
		 *	A folder of a theme as a file: a .tar.gz of the files the list names, the same bytes for the same files. See Package
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$dir					The folder, absolute - Store::dir() of the working theme, 'dir' of a source
		 *	@param		bool			$dropOwnSource	Whether a source of the theme.json that names the theme itself is left out of the file
		 *
		 *	@return 	array											'problem', 'bytes', 'file', 'files', 'unpacked', 'skipped' as Package::pack() says
		 */
		public static function pack( array &$appData, string $dir, bool $dropOwnSource = false ): array {
			return Package::pack( $appData, $dir, $dropOwnSource );
		}

		/**
		 *	A file of a theme into a folder that is not there yet. See Package
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$bytes				The .tar.gz
		 *	@param		string|null								$dir					Absolute; null for the folder of the own themes of the project that the key of the theme names
		 *
		 *	@return 	array											'problem', 'key', 'version', 'dir', 'files' as Package::unpack() says
		 */
		public static function unpack( array &$appData, string $bytes, ?string $dir = null ): array {
			return Package::unpack( $appData, $bytes, $dir );
		}

		/**
		 *	The files of a theme out of a file, read and checked and written nowhere. See Package::read()
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$bytes				The .tar.gz
		 *
		 *	@return 	array											'problem', 'files', 'key', 'version' as Package::read() says
		 */
		public static function read( array &$appData, string $bytes ): array {
			return Package::read( $appData, $bytes );
		}

		/**
		 *	Hold the file of a theme that was sent, for the session and the account that sent it, to be shown before it is kept: a file below the data of the theme with a name that begins with
		 *	a dot, held for Staging::HOLD seconds, one at a time for a session. See Staging
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$bytes				The .tar.gz
		 *
		 *	@return 	array											'problem' => null, or stage; 'id' => the name it is held under; 'seconds' => how long
		 */
		public static function stage( array &$appData, string $bytes ): array {
			return Staging::hold( $appData, $bytes );
		}

		/**
		 *	The bytes of a file that stage() holds, for the session and the account that hold it and while it is held; read from the file and held to their hash
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id						The name stage() answered
		 *
		 *	@return 	string|null								null where nothing is held under the name for this session and account
		 */
		public static function staged( array &$appData, string $id ): ?string {

			Staging::sweep( $appData );

			return Staging::held( $appData, $id );
		}

		/**
		 *	Let go of a file that stage() holds: it was kept, or it is not wanted. Only for the session and the account that hold it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id						The name stage() answered
		 *
		 *	@return 	void
		 */
		public static function unstage( array &$appData, string $id ): void {
			Staging::release( $appData, $id );
		}

		/**
		 *	Remove the staged files that are out of time - those of a session that was left, a request that was killed
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		public static function sweepStages( array &$appData ): void {
			Staging::sweep( $appData );
		}

		/**
		 *	The picture of a theme made of the bytes somebody gave: a WebP within the limits of a theme. See Picture
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$bytes				A PNG, a JPEG or a WebP
		 *
		 *	@return 	array											'webp' => the bytes of the picture; or 'failure' => [ status, message, code, params ]
		 */
		public static function picture( array &$appData, string $bytes ): array {
			return Picture::make( $appData, $bytes );
		}

		/**
		 *	What the pages and the frames name and the working theme, as it is built, does not have: the answer of the hook USES held to the blocks and the looks of this moment. A block is
		 *	lacking where no block of the key is listed - of any origin, the blocks of the features count - and a variant where the block lists none of the name; a look is lacking where the
		 *	component has looks and none of the word, and a look of the page where the page has not the word, with looks of the theme or none. A naming of no page and no frame - what only the last state of a page names - is no naming
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											[ 'blocks' => [ [ 'block', 'variant', 'pages', 'frames' ], ... ], 'looks' => [ [ 'component', 'look', 'pages', 'frames' ], ... ], 'words' => [ [ 'side', 'word', 'pages' ], ... ] where there are some ], each sorted by what it names
		 */
		private static function _unmet( array &$appData ): array {

			$asked = self::uses( $appData );
			$unmet = [ 'blocks' => [], 'looks' => [] ];

			if( $asked === null )
				return $unmet;

			// The register of the blocks was read before the change in this request
			\Nino\Blocks::forget( $appData );
			$blocks = \Nino\Blocks::all( $appData );

			// The count of an entry of the answer: null for one that is no count or names no page and no frame
			$count = static function( mixed $entry ): ?array {

				$pages = is_array( $entry ) === true && is_int( $entry['pages'] ?? null ) === true ? max( 0, $entry['pages'] ) : 0;
				$frames = is_array( $entry ) === true && is_int( $entry['frames'] ?? null ) === true ? max( 0, $entry['frames'] ) : 0;

				// A template of the folder that is no page and no frame - a part a page includes, what a feature laid - counts with the pages: the website draws it
				$pages += is_array( $entry ) === true && is_int( $entry['other'] ?? null ) === true ? max( 0, $entry['other'] ) : 0;


				return $pages + $frames > 0 ? [ 'pages' => $pages, 'frames' => $frames ] : null;
			};

			foreach( is_array( $asked['blocks'] ?? null ) === true ? $asked['blocks'] : [] as $block => $variants )
				foreach( is_array( $variants ) === true ? $variants : [] as $variant => $entry ) {

					$block = (string) $block;
					$variant = (string) $variant;
					$named = $count( $entry );

					if( $named === null || ( isset( $blocks[$block] ) === true && ( $variant === '' || isset( $blocks[$block]['variants'][$variant] ) === true ) ) )
						continue;

					$unmet['blocks'][] = [ 'block' => $block, 'variant' => $variant ] + $named;
				}

			foreach( is_array( $asked['looks'] ?? null ) === true ? $asked['looks'] : [] as $component => $looks )
				foreach( is_array( $looks ) === true ? $looks : [] as $look => $entry ) {

					$component = (string) $component;
					$look = (string) $look;
					$named = $count( $entry );

					// The page has looks of the theme alone, and a theme with none of them has the page draw its own look: a page that names one is then unmet as well. regular is no look of
					// the list, it is the page itself
					if( $component === 'page' )
						$have = \Nino\Components::pageLooks( $appData )['looks'] + [ 'regular' => null ];
					else
						$have = \Nino\Components::looks( $appData, $component )['looks'];

					if( $named === null || $have === [] || array_key_exists( $look, $have ) === true )
						continue;

					$unmet['looks'][] = [ 'component' => $component, 'look' => $look ] + $named;
				}

			// The words of the frames the pages choose: a page that names a word the map of the frames has not draws the standard frame. The answerers of USES say them, as side => word => the number of pages
			$words = Frames::unknown( $appData, $asked['words'] ?? null );

			if( $words !== [] )
				$unmet['words'] = $words;

			usort( $unmet['blocks'], static fn( array $one, array $other ): int => [ $one['block'], $one['variant'] ] <=> [ $other['block'], $other['variant'] ] );
			usort( $unmet['looks'], static fn( array $one, array $other ): int => [ $one['component'], $one['look'] ] <=> [ $other['component'], $other['look'] ] );

			return $unmet;
		}

		/**
		 *	The files of a source as the working theme takes them: its theme.json says where it came from
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$kind					shipped, installed or own
		 *	@param		string		$key					The key of the theme
		 *
		 *	@return 	array											'problem' => null, or source (there is no such theme) or a fault of the source as a theme; 'files' => path => bytes; 'source' => [ 'kind', 'key', 'version', 'name' ]
		 */
		private static function _source( array &$appData, string $kind, string $key ): array {

			$answer = [ 'problem' => null, 'files' => [], 'source' => null ];
			$source = Sources::get( $appData, $kind, $key );

			if( $source === null )
				return [ 'problem' => [ 'code' => 'source', 'path' => '', 'params' => [ $key, $kind ] ] ] + $answer;

			$read = Store::readDir( $appData, $source['dir'] );

			if( $read['problem'] !== null )
				return [ 'problem' => $read['problem'] ] + $answer;

			$json = (array) json_decode( $read['files']['theme.json'], true );
			$json['source'] = [ 'theme' => $key, 'name' => $source['name'], 'version' => $source['version'] ];

			return [ 'files' => [ 'theme.json' => (string) json_encode( $json ) ] + $read['files'], 'source' => [ 'kind' => $kind, 'key' => $key, 'version' => $source['version'], 'name' => $source['name'] ] ] + $answer;
		}

		/**
		 *	What live/looks.php holds, read once for the request: the file is php the compiler wrote, and nothing of the folder is read
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											component => [ 'looks' => look => label, 'standard' => the look ]; [] where the file is not there or is no map
		 */
		private static function _looks( array &$appData ): array {

			if( isset( $appData['./nino/theme/looks'] ) === true )
				return $appData['./nino/theme/looks'];

			$file = \Nino\Filesystem::path( $appData, self::LOOKS );
			$looks = [];

			// A file that is no php - the project's hand was in it - says its text to nobody
			if( is_file( $file ) === true ) {

				ob_start();

				try {
					$looks = ( static fn( string $path ): mixed => include $path )( $file );
				}
				catch( \Throwable ) {
					$looks = [];
				}

				ob_end_clean();
			}

			return $appData['./nino/theme/looks'] = is_array( $looks ) === true ? $looks : [];
		}

		/**
		 *	What the compiler would write as looks.php from the files of a draft, in memory and never written, read once for the request. A draft that is no theme gives what
		 *	live/looks.php says, as the stylesheet of the draft is none then and the site is drawn as it is
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$files				path => bytes, the draft
		 *
		 *	@return 	array											As _looks()
		 */
		private static function _draftLooks( array &$appData, array $files ): array {

			if( self::$_draftLooks === null ) {

				// The check of the blocks of the draft asks the register of the components, which asks the looks hook, which asks this method: while the draft is checked
				// and compiled the answer is the live looks, and the looks of the draft replace it after
				self::$_draftLooks = self::_looks( $appData );
				self::$_draftLooks = \Nino\Packages::check( $appData, \Nino\Packages::THEME, $files ) === null ? Compiler::compile( $appData, $files )['looks'] : self::$_draftLooks;
			}

			return self::$_draftLooks;
		}

		/**
		 *	Change files and build, under the lock the caller holds
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$files				As write() takes them
		 *	@param		bool			$whole				Whether the change is a whole one - the files of a theme that is whole, so that the folder is that theme when it is done - and goes on where a change did
		 *																not end: an activation is one; the way back to a state and the conversion are to be (see Store::write())
		 *	@param		bool			$unfinished		Whether the files are the ones of a state that was saved from a change that did not end: the mark is set before the first file and stands through the build, which then refuses
		 *	@param		array			$adopt				The sides whose standard frame the build takes over from the project (Frames), after the backup that adoptFrames() makes
		 *
		 *	@return 	array											'problem', 'written', 'removed', 'stamp', 'report'
		 */
		private static function _changed( array &$appData, array $files, bool $whole = false, bool $unfinished = false, array $adopt = [] ): array {

			$made = Store::write( $appData, $files, $whole, $unfinished );

			// The stamp of the folder as it is at this moment: a change that stopped midway has changed it, and the one that was passed in is not it
			if( $made['problem'] !== null )
				return $made + [ 'stamp' => Store::stamp( $appData ) ];

			$built = Compiler::build( $appData, true, true, $adopt );

			return [ 'problem' => $built['problem'], 'written' => $made['written'], 'removed' => $made['removed'], 'stamp' => Store::stamp( $appData ), 'report' => self::_told( $appData, $built['report'] ) ];
		}

		/**
		 *	A hard change: save a state of the project as it is, then run the change. The one way every hard change goes - the activation of a theme, the way back to a state, the
		 *	conversion of a website - so that none of them is made without a state, in the request that makes it. The caller holds the lock (Store::under()) and has compared the stamp
		 *
		 *	The state is saved first and the change does not begin where it cannot be (the answer is the problem state). Then, where $maintenance says so, the website is put into the
		 *	maintenance mode: after the state, so that the state is not the thing that waits for it, and before the change, so that no visitor sees the change. Where the mode cannot be
		 *	switched the change is made nevertheless and the answer says the mode is not on. The mode stays on until somebody ends it - the panel has a button for it - except where the
		 *	change was refused before it wrote anything: that change was none, the state of it is taken away (it holds what is there) and the mode this change switched on goes off
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$occasion			What the state is for: activate, restore, convert
		 *	@param		string		$detail				What belongs to it: the key of the theme taken, the name of the state put back
		 *	@param		bool			$maintenance	Whether the website goes into the maintenance mode for the change
		 *	@param		\Closure	$change				function(): array - the change, answering as _changed() does
		 *
		 *	@return 	array											What the change answers, and 'state' => the name of the state saved, '' for none; 'maintenance' => null where it was not asked for, else whether the mode is on
		 */
		private static function _hard( array &$appData, string $occasion, string $detail, bool $maintenance, \Closure $change ): array {

			$saved = States::save( $appData, $occasion, $detail );

			if( $saved['problem'] !== null )
				return [ 'problem' => $saved['problem'], 'written' => [], 'removed' => [], 'state' => '', 'maintenance' => null ];

			$switched = null;
			$was = self::maintenanceOn( $appData );

			if( $maintenance === true )
				$switched = self::maintenance( $appData, true );

			$result = $change();

			// A change that was refused before its first file is no change: it leaves no state of its own, and no mode that it switched on
			if( $result['problem'] !== null && ( $result['written'] ?? [] ) === [] && ( $result['removed'] ?? [] ) === [] ) {

				States::remove( $appData, $saved['id'] );

				if( $switched === true && $was === false )
					self::maintenance( $appData, false );

				return [ 'state' => '', 'maintenance' => null ] + $result;
			}

			// A change that failed after its first file keeps every state: the one it was to bring back may be among those a prune would drop
			if( $result['problem'] === null )
				States::prune( $appData );

			return [ 'state' => $saved['id'], 'maintenance' => $switched ] + $result;
		}
	}
}

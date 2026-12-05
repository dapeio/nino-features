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
	use Nino\Modules\Theme\Package;
	use Nino\Modules\Theme\Picture;
	use Nino\Modules\Theme\Sources;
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
	 *										answers the suggestion of the brand with the brand of its theme.json. Only a request of the workbench by a signed-in account builds, when the
	 *										stamp of the folder is not the one of the report; a request of a visitor builds nothing, except once where the stylesheet is not there at all
	 *										(a looks.php or a report that is missing is made by the next request of the workbench).
	 *
	 *										The install unit puts the theme Nino into private/data/theme/start/, which is a delivery and no theme the site reads. Where the project
	 *										has no theme.json in the working theme, the first writer, build or check of a request (Store::under(), working()) makes the delivery the working
	 *										theme whole; where it has one, the delivery is removed and the working theme is not touched. The folder is gone either way.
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
		public const string LIVE = '/data/theme/live';
		public const string LOOKS = '/data/theme/live/looks.php';
		public const string REPORT = '/data/theme/live/report.php';
		public const string LOCK = '/data/theme/state.lock';
		public const string UNFINISHED = '/data/theme/unfinished.php';

		// The stylesheet the website reads: the file the kernel gives the layer of the theme (\Nino\Modules\Assets)
		public const string SHEET = '/assets/theme.css';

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

		// Where the callers that hold a draft of their own say it, in the data of the request: [ [ kind, right ], ... ]
		private const string DRAFTS = './nino/theme/drafts';

		// The theme the feature delivers, below the folder of the feature, and the folder the install unit puts it into in a project: a delivery, never a theme the site reads
		public const string SHIPPED = '/install/data/theme/start';
		public const string START = '/data/theme/start';

		// Why a change is not made, beside what \Nino\Packages::WHY says of a file of a theme: one sentence each, %s where a name goes. Where the answer has a path, the
		// sentence is the rest of one that begins with it
		public const array WHY = [
			'unreadable'			=> 'the folder of the working theme cannot be read',
			'busy'						=> 'another change of the working theme is running',
			'mark'						=> 'the mark of a change that did not end is no file; it has to be taken away by hand',
			'unfinished'			=> 'a change of several files of the working theme did not end; an activation of a theme that is whole ends it',
			'unlockable'			=> 'the working theme cannot be locked for a change',
			'changed'					=> 'the working theme was changed meanwhile',
			'source'					=> 'there is no theme "%s" among the %s sources',
			'write'						=> 'the file cannot be written',
			'remove'					=> 'the file cannot be removed',
			'swap'						=> 'the file of the output cannot be swapped',
			'exists'					=> 'there is a folder for the theme "%s" already',
			'archive'					=> 'the archive is refused: %s',
			'archive-large'		=> 'the archive is larger than %s bytes',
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
		 *	@param		array			$asked				[ 'name' => the component, 'looks' => the list of words, 'standard' => the word ], and 'labels' where an earlier callback gave some
		 *
		 *	@return 	array											The same, with the looks added, the standard chosen and 'labels' => look => text or locale => text map
		 */
		public static function looks( array &$appData, array $asked ): array {

			$mine = ( self::$_draft === null ? self::_looks( $appData ) : self::_draftLooks( $appData, self::$_draft ) )[(string) ( $asked['name'] ?? '' )] ?? null;

			if( is_array( $mine ) === false || is_array( $mine['looks'] ?? null ) === false || ( isset( $mine['standard'] ) === true && is_string( $mine['standard'] ) === false ) )
				return $asked;

			$labels = [];

			foreach( $mine['looks'] as $look => $label )
				if( is_string( $look ) === true && ( is_string( $label ) === true || is_array( $label ) === true ) )
					$labels[$look] = $label;

			return [
				'looks'			=> array_values( array_unique( array_merge( (array) ( $asked['looks'] ?? [] ), array_keys( $labels ) ) ) ),
				'standard'	=> $mine['standard'] ?? $asked['standard'] ?? 'regular',
				'labels'		=> $labels + (array) ( $asked['labels'] ?? [] ),
			] + $asked;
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

			$name = Compiler::report( $appData )['theme']['name'] ?? null;
			$roots[] = [ 'dir' => $dir, 'origin' => 'theme', 'label' => is_string( $name ) === true || is_array( $name ) === true ? $name : 'Theme', 'first' => true ];

			return $roots;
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

			foreach( array_merge( [ [ self::KIND, self::PERM ] ], (array) ( $appData[self::DRAFTS] ?? [] ) ) as [ $kind, $perm ] )
				if( ( $held = \Nino\Preview::held( $appData, $request, $kind, $perm ) ) !== null )
					break;

			if( $held === null || is_array( $held['data']['files'] ?? null ) === false )
				return;

			self::$_draft = $held['data']['files'];

			if( in_array( [ self::class, 'previewCss' ], \Nino\Callbacks::registered( $appData, '/nino/shortcodes/assets/output/css' ), true ) === false )
				\Nino\Callbacks::registerCallback( $appData, '/nino/shortcodes/assets/output/css', [ self::class, 'previewCss' ] );
		}

		/**
		 *	A kind of draft of a caller: a request that carries a token of this kind, of the signed-in account that holds the right, is drawn with the draft in place of the working
		 *	theme - the stylesheet and the looks, as for the draft of the panel of this feature. The caller issues the token with \Nino\Preview::issue() and a draft of the form
		 *	{ files: path => bytes, all the files of a theme }. The panel of this feature keeps its own kind and right. Call it when the request begins (the init() of the caller)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$kind					The kind of the draft, as \Nino\Preview takes it
		 *	@param		string		$perm					The right the account must hold to have it
		 *
		 *	@return 	bool											Whether the kind and the right are taken: a kind of the form of \Nino\Preview::KIND, a right that is no empty text
		 */
		public static function draftFor( array &$appData, string $kind, string $perm ): bool {

			if( preg_match( \Nino\Preview::KIND, $kind ) !== 1 || $perm === '' )
				return false;

			$list = (array) ( $appData[self::DRAFTS] ?? [] );

			if( in_array( [ $kind, $perm ], $list, true ) === false )
				$appData[self::DRAFTS] = array_merge( $list, [ [ $kind, $perm ] ] );

			return true;
		}

		/**
		 *	The link to the stylesheet of the site, where the request holds a draft: a style element with the bundle built in memory and the draft in the place of the stylesheet
		 *	of the theme - which is added to the bundle first where the project has none yet, so that a draft shows before the first build. The public bundle is not touched.
		 *	A draft that is no theme draws the site as it is
		 *
		 *	The bundle's shortcode hands this callback its template and what the callback answers stays the template for the rest of the process. So the plain link is kept, and
		 *	given back to a request that holds no draft. A template that is neither the plain link nor this feature's own style element was made by another feature for a draft
		 *	of its own: it is left as it is
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$template			The link, as the bundle's shortcode has it
		 *
		 *	@return 	string
		 */
		public static function previewCss( array &$appData, string $template ): string {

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

			$bundle = \Nino\Modules\Assets::stylesheet( $appData, self::BUNDLE, [ $named => $css ] );
			$appData['/nino/html/assets'][self::BUNDLE] = $list;

			// A style element ends at the first closing tag in it, so none may stand in the text
			return $bundle === '' ? $plain : strtr( self::PREVIEW_STYLE, [ '[[css]]' => str_replace( '</', '<\\/', $bundle ) ] );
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
			return Compiler::build( $appData, $always, $wait );
		}

		/**
		 *	The report of the last build, read from the file as it is on the disk
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											As Compiler documents it; [] where nothing was built
		 */
		public static function report( array &$appData ): array {
			return Compiler::report( $appData );
		}

		/**
		 *	The themes a theme can be taken from: the one delivered with the feature, the installed ones and the own ones of the project
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											[ [ 'kind' => shipped, installed or own, 'key', 'version', 'name', 'description', 'dir' ], ... ]
		 */
		public static function sources( array &$appData ): array {
			return Sources::all( $appData );
		}

		/**
		 *	Take a theme as the working theme: the files of the folder the list knows are replaced by the files of the source - those the old theme has and the source
		 *	has not are removed, nothing the list does not know is touched - with the key, name and version of the source, and its theme.json says where it came from
		 *	('source'). Then the output is built and Design builds the stylesheet of the brand anew, since the suggestion of the theme is another. A source is only read:
		 *	what is done to it afterwards does not touch the working theme.
		 *
		 *	It does not ask for a state before, and does not look for pages that name looks or blocks the new theme lacks: those draw the standard look and the block as it
		 *	is. Parts that rest are in the report
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$kind					shipped, installed or own
		 *	@param		string		$key					The key of the theme
		 *	@param		string		$stamp				As current() or stamp() answered it
		 *
		 *	@return 	array											'problem' => null, or source (there is no such theme), a fault of the source as a theme, busy, unlockable, changed, mark (the mark of a change that did not end is no file), or what write() says;
		 *																'source' => [ 'kind', 'key', 'version', 'name' ]; 'written', 'removed' => the paths; 'stamp' => after; 'report' => the report of the build
		 */
		public static function activate( array &$appData, string $kind, string $key, string $stamp ): array {

			$answer = [ 'problem' => null, 'source' => null, 'written' => [], 'removed' => [], 'stamp' => $stamp, 'report' => null ];
			$source = Sources::get( $appData, $kind, $key );

			if( $source === null )
				return [ 'problem' => [ 'code' => 'source', 'path' => '', 'params' => [ $key, $kind ] ] ] + $answer;

			$read = Store::readDir( $appData, $source['dir'] );

			if( $read['problem'] !== null )
				return [ 'problem' => $read['problem'] ] + $answer;

			$json = (array) json_decode( $read['files']['theme.json'], true );
			$json['source'] = [ 'theme' => $key, 'name' => $source['name'], 'version' => $source['version'] ];
			$files = [ 'theme.json' => (string) json_encode( $json ) ] + $read['files'];
			$answer['source'] = [ 'kind' => $kind, 'key' => $key, 'version' => $source['version'], 'name' => $source['name'] ];

			$result = Store::under( $appData, static function() use ( &$appData, $files, $stamp, $answer ): array {

				if( Store::stamp( $appData ) !== $stamp )
					return [ 'problem' => [ 'code' => 'changed', 'path' => '', 'params' => [] ] ] + $answer;

				// The files of the old theme that the list knows and the source has none of go; the others of it are replaced
				$old = \Nino\Packages::read( \Nino\Packages::THEME, Store::dir( $appData ) );

				// A whole activation is the one change that goes on where a change of several files did not end, and ends it
				return self::_changed( $appData, $files + array_fill_keys( array_keys( array_diff_key( $old['files'], $files ) ), null ), true ) + $answer;
			}, $problem );

			if( $result === null )
				return [ 'problem' => $problem ] + $answer;

			// The suggestion of the theme is another: Design asks for it when it builds
			if( $result['problem'] === null )
				Design::build( $appData );

			return $result;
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
		 *
		 *	@return 	array											'problem', 'bytes', 'file', 'files', 'unpacked', 'skipped' as Package::pack() says
		 */
		public static function pack( array &$appData, string $dir ): array {
			return Package::pack( $appData, $dir );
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
		 *
		 *	@return 	array											'problem', 'written', 'removed', 'stamp', 'report'
		 */
		private static function _changed( array &$appData, array $files, bool $whole = false ): array {

			$made = Store::write( $appData, $files, $whole );

			// The stamp of the folder as it is at this moment: a change that stopped midway has changed it, and the one that was passed in is not it
			if( $made['problem'] !== null )
				return $made + [ 'stamp' => Store::stamp( $appData ) ];

			$built = Compiler::build( $appData, true );

			return [ 'problem' => $built['problem'], 'written' => $made['written'], 'removed' => $made['removed'], 'stamp' => Store::stamp( $appData ), 'report' => $built['report'] ];
		}
	}
}

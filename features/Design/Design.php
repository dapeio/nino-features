<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\Design			see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules {

	use Nino\Modules\Design\Brand;
	use Nino\Modules\Design\Palette;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Design						The look that belongs to the project: the brand - two colours, the tone of the grounds, the mode of
	 *										the page and a font for the titles, the text, the buttons and the code - and three sizes, one for the page, one for the
	 *										text and one for the space between things
	 *
	 *										The values the project set are kept in private/data/design/design.json as a flat map of only those:
	 *										{ "color-1": "#9a4b1d", "size": "large" }. A size is small or large; medium is the standard of the page and
	 *										is not kept. What a value is where the project set none comes from a suggestion, which this feature asks for
	 *										by the hook /design/suggestion whenever it builds: an answer is a map of the values of the brand or
	 *										nothing, and a feature that answers it never writes an own value. Per value: the own one, else the suggestion,
	 *										else nothing - and what is nothing is not written, so the page keeps what its stylesheets say. The one exception is
	 *										the second colour: where the first is named and the second is not, the stylesheet sets the second to initial in a rule
	 *										without specificity, and the page derives it from the first (Nino.css) unless the own css of the project sets it.
	 *
	 *										Which roles of the brand a feature paints is asked by the hook /design/roles: an answer is a list of the words of
	 *										\Nino\Components::COLOURS and of its gradients (gradient-1, gradient-2). The panel offers the second colour where nobody
	 *										answers, where an answer names it, where the own css of the project reads it or where the project set a value for it,
	 *										and each gradient the same way - an answer that names it, the own css of the project or a template of a page that uses
	 *										it, or a value of its own (see roles()).
	 *
	 *										The stylesheet is private/assets/brand.css, built from the values and the suggestion and put at the end of the
	 *										bundle of the site, behind the stylesheet of the project, so that a value set here is the one that counts.
	 *										It holds @font-face for the fonts it names and one :root rule of --brand-* tokens (and --page-gradient-<n>-on where a gradient is turned off), and no file at all
	 *										where nothing is named. Whoever changes the values calls build(); css() is the same text without a file.
	 *
	 *										The panel (Design\Admin) sets the values and shows a draft of them before they are saved: a draft is a preview
	 *										of the kernel of the kind KIND, a token held by the session that asked for it, and a page that is asked for with
	 *										the token has the stylesheet of the draft in place of the stylesheet of the brand - in the bundle of that request
	 *										only. The site keeps what is saved until a save.
	 *
	 *										The tab "Own CSS" of the panel (Design\ProjectCss) writes private/assets/style.css as it is, behind a right of its own,
	 *										and shows a draft of it the same way: a preview of the kind CSS_KIND, whose text a page that is asked for with the token has
	 *										in place of that file. The two kinds are handled by the same hook of the request, and a bundle that another feature made
	 *										its own preview of is left to it for both.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Design {

		// Where the values of the project are, the stylesheet that is built from them and the hook that is asked for a suggestion
		public const string VALUES = '/data/design/design.json';
		public const string SHEET = '/assets/brand.css';
		public const string SUGGESTION = '/design/suggestion';
		public const string ROLES = '/design/roles';

		// The words of the gradients an answer to the hook ROLES may carry besides the colours of \Nino\Components::COLOURS (the words of \Nino\Components::GRADIENTS but none)
		public const array GRADIENT_ROLES = [ 'gradient-1', 'gradient-2' ];

		// The right to work in the panel and through its actions: the values of the brand and the three sizes. No role gets it by itself
		public const string PERM = '/_admin/design/manage';

		// The kind of the drafts of a preview, and how many of them a session holds
		public const string KIND = 'design';
		public const int PREVIEWS_MAX = 5;

		// The own css of the project (see Design\ProjectCss): the file the kernel gives every site for it, the right to write it - which the right of the panel
		// is not enough for, and which no role gets by itself - and the kind of its drafts, a kind of its own
		public const string PROJECT_SHEET = '/assets/style.css';
		public const string CSS_PERM = '/_admin/design/css';
		public const string CSS_KIND = 'design-css';

		// The style element a preview draws in place of the link to the bundle; what stands before its end is how it begins
		private const string PREVIEW_STYLE = '<style data-nino-design-preview>[[css]]</style>';

		// The bundle the stylesheet joins: the one of the site's style sheets
		private const string BUNDLE = '/.cache/style.css';

		// The three sizes and what each factor multiplies: the page (font size of the root), the text (every text size) and the space (every
		// distance). The standard, medium, is 1 and is not kept and not written
		public const array FACTORS = [
			'size'	=> [ 'small' => 0.9375, 'medium' => 1.0, 'large' => 1.125 ],
			'text'	=> [ 'small' => 0.9, 'medium' => 1.0, 'large' => 1.1 ],
			'space'	=> [ 'small' => 0.8, 'medium' => 1.0, 'large' => 1.25 ],
		];

		// The pairs of the palette that go into :root, by the token they set
		private const array PAIRS = [
			'--brand-ground-base' => 'base', '--brand-ground-alt' => 'alt', '--brand-ground-tint' => 'tint', '--brand-ink-base' => 'ink',
			'--brand-ink-quiet-base' => 'quiet', '--brand-line-base' => 'line', '--brand-accent-base' => 'accent', '--brand-on-accent-base' => 'on',
		];

		// The values of the mode as the token --brand-scheme says them
		private const array SCHEMES = [ 'auto' => 'light dark', 'light' => 'light', 'dark' => 'dark' ];

		// What the draft of this request is, as css - null for a request that holds none - and the plain link of the bundle, which a draft replaces in the
		// template of the bundle for the rest of the process
		private static ?string $_draft = null;
		private static ?string $_link = null;

		// The draft of the own css of the project that this request is asked to show, null for none
		private static ?string $_project = null;

		/**
		 *	Put the stylesheet of the brand into the bundle of the site, where there is one. It stands at the end of the bundle, in the layer
		 *	of the project and behind style.css: a token set here wins against the same token set by hand there
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			// A request begins without a preview: the hook of the request says whether it asks for one
			self::$_draft = null;
			self::$_project = null;

			if( \Nino\Filesystem::fileExists( $appData, self::SHEET ) === true )
				\Nino\Html::addAsset( $appData, self::BUNDLE, self::SHEET );

			if( in_array( [ self::class, 'callbackRestore' ], \Nino\Callbacks::registered( $appData, '/nino/admin/restore' ), true ) === false )
				\Nino\Callbacks::registerCallback( $appData, '/nino/admin/restore', [ self::class, 'callbackRestore' ] );

			if( in_array( [ self::class, 'request' ], \Nino\Callbacks::registered( $appData, '/nino/http/request' ), true ) === false )
				\Nino\Callbacks::registerCallback( $appData, '/nino/http/request', [ self::class, 'request' ] );
		}

		/**
		 *	The panels of this feature
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											The classes of the panels
		 */
		public static function adminPanels( array &$appData ): array {
			return [ \Nino\Modules\Design\Admin::class ];
		}

		/**
		 *	The first stage of a request: does it ask for the preview, and may it have it. The draft is the one this session was given and has not
		 *	run out, by the account that asked for it and holds the right still (\Nino\Preview::held()); anything else is a request for the page as it
		 *	is, and says nothing of why. The link to the bundle is looked at only by a request that holds a draft, and by one that follows a draft
		 *	of an earlier request of the same process, which left the bundle's template as it was
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *
		 *	@return 	void
		 */
		public static function request( array &$appData, array &$request ): void {

			self::$_draft = null;
			self::$_project = null;

			// The draft of the own css is a token of its own kind, held by an account that has the right to write it; the draft of the brand is one of
			// the kind of the panel. A request holds one token, and so one of them
			$held = \Nino\Preview::held( $appData, $request, self::CSS_KIND, self::CSS_PERM );

			if( $held !== null && is_string( $held['data']['css'] ?? null ) === true )
				self::$_project = $held['data']['css'];
			else {
				$held = \Nino\Preview::held( $appData, $request, self::KIND, self::PERM );

				if( $held !== null && is_string( $held['data']['css'] ?? null ) === true )
					self::$_draft = $held['data']['css'];
			}

			if( ( self::$_draft !== null || self::$_project !== null || self::$_link !== null ) && in_array( [ self::class, 'previewCss' ], \Nino\Callbacks::registered( $appData, '/nino/shortcodes/assets/output/css' ), true ) === false )
				\Nino\Callbacks::registerCallback( $appData, '/nino/shortcodes/assets/output/css', [ self::class, 'previewCss' ] );
		}

		/**
		 *	The link to the stylesheet of the site, where the request holds a draft: a style element with the bundle built in memory and the draft in the
		 *	place of the stylesheet of the brand - which is added to the bundle first where the project has none yet, so that a draft shows before the
		 *	first save - or, for a draft of the own css, in the place of the stylesheet of the project. The public bundle is not touched
		 *
		 *	The bundle's shortcode hands this callback its template and the name of the bundle, and what the callback answers stays the template for the rest of the process.
		 *	So the plain link is kept, and given back to a request that holds no draft. A template that is neither the plain link nor this feature's own
		 *	style element was made by another feature for a draft of its own: it is left as it is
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

			if( self::$_draft === null && self::$_project === null )
				return $plain;

			$list = $appData['/nino/html/assets'][self::BUNDLE] ?? [];
			$swap = [];

			// A file as the list spells it, which is what the bundle matches a replacement by; one that is not on it yet is, for this call
			foreach( [ self::SHEET => self::$_draft, self::PROJECT_SHEET => self::$_project ] as $sheet => $text ) {

				if( $text === null )
					continue;

				\Nino\Html::addAsset( $appData, self::BUNDLE, $sheet );
				$own = \Nino\Filesystem::path( $appData, $sheet );
				$named = $sheet;

				foreach( \Nino\Html::getAssets( $appData, self::BUNDLE ) as $file )
					if( \Nino\Filesystem::path( $appData, $file ) === $own )
						$named = $file;

				$swap[$named] = $text;
			}

			$built = \Nino\Modules\Assets::stylesheet( $appData, self::BUNDLE, $swap );
			$appData['/nino/html/assets'][self::BUNDLE] = $list;

			// A style element ends at the first closing tag in it, so none may stand in the text
			return $built === '' ? $plain : strtr( self::PREVIEW_STYLE, [ '[[css]]' => str_replace( '</', '<\\/', $built ) ] );
		}

		/**
		 *	Check what a person says of the values: a flat map of the keys of the brand and of the three sizes, each with a value its key takes. A
		 *	size of medium is the standard and is left out, so that "medium" and "not set" are one state. A value that is not what the key takes is
		 *	refused, and so is a key there is none of
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		mixed			$input				{ key: value }, only the keys that are set
		 *	@param		array			$keep					The values as they are stored, see Brand::clean()
		 *
		 *	@return 	array|string							The clean values, in the order of the brand and then the sizes, or the key that is wrong ('' for an input that is no map)
		 */
		public static function clean( array &$appData, mixed $input, array $keep = [] ): array|string {

			if( is_array( $input ) === false )
				return '';

			$brand = [];
			$sizes = [];

			foreach( $input as $key => $value ) {

				if( is_string( $key ) === true && isset( self::FACTORS[$key] ) === true ) {

					if( is_string( $value ) === false || isset( self::FACTORS[$key][$value] ) === false )
						return $key;

					$sizes[$key] = $value;
				}
				else
					$brand[$key] = $value;
			}

			$brand = Brand::clean( $appData, $brand, $keep );

			if( is_string( $brand ) === true )
				return $brand;

			return $brand + self::_sizes( $sizes );
		}

		/**
		 *	The values as they are stored, read for what they say and not held to what a request may say: every value is looked at for itself, and one
		 *	that is wrong is not set, where the others stay
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		mixed			$input				The content of design.json
		 *
		 *	@return 	array											As clean() answers it, with what is wrong left out
		 */
		public static function read( array &$appData, mixed $input ): array {

			$input = is_array( $input ) === true ? $input : [];
			$sizes = [];

			foreach( self::FACTORS as $key => $steps )
				if( is_string( $input[$key] ?? null ) === true && isset( $steps[$input[$key]] ) === true )
					$sizes[$key] = $input[$key];

			return Brand::read( $appData, $input ) + self::_sizes( $sizes );
		}

		/**
		 *	The sizes that are kept, in the order of FACTORS: those that are not medium
		 *
		 *	@param		array			$sizes				key => small|medium|large
		 *
		 *	@return 	array
		 */
		private static function _sizes( array $sizes ): array {

			$kept = [];

			foreach( array_keys( self::FACTORS ) as $key )
				if( isset( $sizes[$key] ) === true && $sizes[$key] !== 'medium' )
					$kept[$key] = $sizes[$key];

			return $kept;
		}

		/**
		 *	The values as design.json holds them: a map, and where nothing is set an empty one, written {} and not []
		 *
		 *	@param		array			$values				As clean() answers it
		 *
		 *	@return 	array|object							What putFileContent() is given for the file
		 */
		public static function stored( array $values ): array|object {
			return $values === [] ? new \stdClass() : $values;
		}

		/**
		 *	The values the project set: what design.json holds, as read() answers it. Empty where it set none
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											key => value, only the keys that are set
		 */
		public static function values( array &$appData ): array {

			$stored = \Nino\Filesystem::getFileContent( $appData, self::VALUES, null );

			// The empty map as this process wrote it is the object it was given
			$stored = $stored instanceof \stdClass ? (array) $stored : $stored;

			// A file that holds no map - it is no json, or a list, a string, a null - holds no value, and a person who wrote it by hand is told
			if( ( $stored === null && \Nino\Filesystem::fileExists( $appData, self::VALUES ) === true ) || ( is_array( $stored ) === true && $stored !== [] && array_is_list( $stored ) === true ) || ( $stored !== null && is_array( $stored ) === false ) )
				trigger_error( 'Design: '. self::VALUES. ' holds no map of values, and counts as none', E_USER_WARNING );

			return self::read( $appData, $stored );
		}

		/**
		 *	The stamp of a set of values: a text that is the same for the same values whatever the order of the keys, to tell a person that the values
		 *	were changed since they were read
		 *
		 *	@param		array			$values				As values() answers it
		 *
		 *	@return 	string										sha256 of the json of the values, the keys sorted
		 */
		public static function stamp( array $values ): string {

			ksort( $values );

			return hash( 'sha256', (string) json_encode( $values ) );
		}

		/**
		 *	What is suggested for the brand: the answer of the hook SUGGESTION, checked by Brand::suggestion(). Nobody answering is no suggestion. An
		 *	answer that is no map of the values of the brand, or holds a value a key does not take, is no suggestion either, and is said in a warning
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											key => value of the brand, [] for none
		 */
		public static function suggestion( array &$appData ): array {

			$args = [];
			$suggestion = Brand::suggestion( \Nino\Callbacks::doCallbacks( $appData, self::SUGGESTION, $args ) );

			if( is_string( $suggestion ) === true ) {
				trigger_error( 'Design: the answer to '. self::SUGGESTION. ' is no suggestion - what is wrong is "'. addcslashes( $suggestion, "\0..\37" ). '" - and counts as none', E_USER_WARNING );
				return [];
			}

			return $suggestion;
		}

		/**
		 *	Which roles of the brand the website paints: the answer of the hook ROLES, a list of the words of \Nino\Components::COLOURS and of its two gradients (gradient-1,
		 *	gradient-2), and 'second' as well where the own css of the project (PROJECT_SHEET) reads the second colour, and the gradient that the own css of the project reads
		 *	(usesGradients()) or that a template of a page of the project paints as a ground (ground="gradient-1"). Null where nobody answers the hook: then nothing is known
		 *	of what paints the brand, and the panel offers every colour and gradient. An answer that is no list of those words is no answer, and is said in a warning - the same
		 *	as nobody
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array|null								The roles, in the order of the words of the colours and then the gradients; null where nobody answers
		 */
		public static function roles( array &$appData ): ?array {

			if( \Nino\Callbacks::registered( $appData, self::ROLES ) === [] )
				return null;

			$args = [];
			$asked = \Nino\Callbacks::doCallbacks( $appData, self::ROLES, $args );
			$words = array_merge( \Nino\Components::COLOURS, self::GRADIENT_ROLES );

			if( is_array( $asked ) === false || array_is_list( $asked ) === false || array_filter( $asked, static fn( mixed $role ): bool => is_string( $role ) === false || in_array( $role, $words, true ) === false ) !== [] ) {
				trigger_error( 'Design: the answer to '. self::ROLES. ' is no list of the roles of the brand and counts as no answer', E_USER_WARNING );
				return null;
			}

			$project = (string) \Nino\Filesystem::getFileContent( $appData, self::PROJECT_SHEET, '' );

			if( in_array( 'second', $asked, true ) === false && self::usesSecond( $project ) === true )
				$asked[] = 'second';

			$asked = array_merge( $asked, self::usesGradients( $project ) );

			if( array_diff( self::GRADIENT_ROLES, $asked ) !== [] )
				$asked = array_merge( $asked, self::_grounds( $appData ) );

			return array_values( array_filter( $words, static fn( string $role ): bool => in_array( $role, $asked, true ) ) );
		}

		/**
		 *	Whether a stylesheet reads the second colour: a var() of one of the six custom properties that carry it - --brand-second and --brand-on-second, the colours
		 *	they are made of (--brand-second-base, --brand-on-second-base) and the two values of the brand itself (--brand-color-2, --brand-on-color-2) - outside a
		 *	comment. A definition of one of them reads nothing, and neither does a longer name (--brand-second-from-1). An unclosed comment runs to the end
		 *
		 *	@param		string		$css
		 *
		 *	@return 	bool
		 */
		public static function usesSecond( string $css ): bool {

			$css = (string) preg_replace( '~/\*.*?(?:\*/|$)~s', '', $css );

			return preg_match( '/var\(\s*--brand-(?:on-)?(?:second(?:-base)?|color-2)\s*[,)]/i', $css ) === 1;
		}

		/**
		 *	Which of the two gradients a stylesheet paints: a var() of --page-gradient-<n>, the gradient of the page, or a class of the ground of a component,
		 *	--ground-gradient-<n>, outside a comment. A definition reads nothing, and neither does a longer name (--page-gradient-1-off, --ground-gradient-12). An unclosed
		 *	comment runs to the end
		 *
		 *	@param		string		$css
		 *
		 *	@return 	array											The words of the gradients it paints (gradient-1, gradient-2), in that order
		 */
		public static function usesGradients( string $css ): array {

			$css = (string) preg_replace( '~/\*.*?(?:\*/|$)~s', '', $css );
			$used = [];

			if( preg_match_all( '/var\(\s*--page-gradient-([12])\s*[,)]|--ground-gradient-([12])(?![\w-])/i', $css, $found, PREG_SET_ORDER ) > 0 )
				foreach( $found as $one )
					$used[] = 'gradient-'. ( $one[2] ?? $one[1] );

			return array_values( array_filter( self::GRADIENT_ROLES, static fn( string $word ): bool => in_array( $word, $used, true ) ) );
		}

		/**
		 *	The gradients that a template of a page paints as the ground of a component: ground="gradient-<n>", in every template of the project's templates folder, in any
		 *	folder of it. A link is not followed, and a file that cannot be read is no template
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											The words of the gradients, in the order of GRADIENT_ROLES
		 */
		private static function _grounds( array &$appData ): array {

			$root = \Nino\Filesystem::path( $appData, '/templates' );

			if( is_dir( $root ) === false )
				return [];

			$used = [];

			try {

				foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {

					if( $file->isFile() === false || $file->isLink() === true || $file->getExtension() !== 'tpl' )
						continue;

					// The text of a template is read once per file: ground="gradient-1", with or without quotes, and not a longer word (gradient-12)
					if( preg_match_all( '/\bground\s*=\s*(["\']?)gradient-([12])\1(?![\w-])/', (string) @file_get_contents( $file->getPathname() ), $found ) > 0 )
						foreach( $found[2] as $number )
							$used['gradient-'. $number] = true;

					if( count( $used ) === count( self::GRADIENT_ROLES ) )
						break;
				}
			}
			catch( \UnexpectedValueException ) {
				// A folder that cannot be opened is no template
			}

			return array_keys( $used );
		}

		/**
		 *	What each of the two gradients is: the colours as they stand (the key of the gradient, else the colour the kernel runs it from and to - gradient 1 from
		 *	the first colour to the second, gradient 2 back, the second colour being the derived one where the brand has one colour), the writing on it, and what
		 *	Palette::gradient() or Palette::veil() makes of them. The same values the stylesheet is written from, and the panel is told
		 *
		 *	A part of a gradient is known where its key names it or where the colour it reads is named by the brand (the first colour named; the second colour named, or
		 *	following a first one that is named). A colour that is not named may be set by the own css of the project, which Design does not read, so that it
		 *	is not a colour to work out with: a gradient is corrected only where its start and its end are both known, and a veil is worked out only where its start is
		 *
		 *	@param		array			$effective		As Brand::effective() answers it
		 *	@param		array			$named				As Brand::named() answers it
		 *
		 *	@return 	array											'1' and '2' => 'off' => bool, 'start', 'end' => as written (the end moved where it had to), 'chosen' => whether the
		 *																			brand names the end, 'known' => whether the start and the end (for a veil the start) are known, 'on' => the writing (for a veil
		 *																			the ink of the page: 'light' and 'dark' => its colour on the ground base; null for a veil whose start is not known, as the writing depends on it), 'adjusted' => whether the end that is written is another one than
		 *																			the end that was chosen, 'before' and 'after' => the least contrast of the run (the same where nothing is
		 *																			corrected; null for a veil), 'veil' => null or Palette::veil() - null for a veil whose start is not known
		 */
		public static function gradients( array $effective, array $named ): array {

			$gradients = [];
			$palette = null;
			$known = static fn( string $color ): bool => $color === 'color-1' ? in_array( 'color-1', $named, true ) : ( in_array( 'color-2', $named, true ) || Brand::follows( $named ) );

			foreach( [ '1' => [ 'color-1', 'color-2' ], '2' => [ 'color-2', 'color-1' ] ] as $number => [ $start, $end ] ) {

				$key = 'gradient-'. $number;
				$from = $effective[$key. '-from'] ?? $effective[$start];
				$to = $effective[$key. '-to'] ?? $effective[$end];
				$knowsStart = isset( $effective[$key. '-from'] ) === true || $known( $start ) === true;
				$gradient = [ 'off' => ( $effective[$key. '-off'] ?? '' ) === 'none', 'start' => $from, 'end' => $to, 'chosen' => isset( $effective[$key. '-to'] ),
					'known' => $knowsStart === true && ( isset( $effective[$key. '-to'] ) === true || $known( $end ) === true ), 'on' => Palette::on( $from ), 'adjusted' => false, 'before' => null, 'after' => null, 'veil' => null ];

				if( $gradient['off'] === false && $to === 'transparent' ) {
					$gradient['known'] = $knowsStart;

					// A start the brand does not know may be set by the own css: there is no veil to work out and no writing to tell - the page runs from the colour the kernel
					// has to nothing, with the writing of that colour
					if( $knowsStart === true ) {
						$palette ??= Palette::make( $effective['color-1'], $effective['color-2'], $effective['tone'] );
						$gradient['veil'] = Palette::veil( $from, $palette );
						$gradient['on'] = [ 'light' => $palette['light']['ink'], 'dark' => $palette['dark']['ink'] ];
					}
					else
						$gradient['on'] = null;
				}
				else if( $gradient['off'] === false ) {
					$run = Palette::gradient( $from, $to, $gradient['on'] );
					$gradient = ( $gradient['known'] === true ? [ 'end' => $run['to'], 'adjusted' => $run['adjusted'] ] : [] ) + [ 'before' => $run['before'], 'after' => $gradient['known'] === true ? $run['after'] : $run['before'] ] + $gradient;
				}

				$gradients[$number] = $gradient;
			}

			return $gradients;
		}

		/**
		 *	The stylesheet of the brand and the sizes: @font-face for each font of public/fonts/ that is named, then a :root rule - the
		 *	mode (--brand-scheme), the colours, the stacks of the fonts and the factors of the sizes that are not medium. Only what is named is
		 *	written: a colour has its lines only where it is named - the palette, the eight pairs of the grounds, the ink and the accent, is worked out
		 *	of the colours as they stand, named or not, where a colour or a tone that is not neutral is named; a second colour that is not named, where the
		 *	first is, is written as initial in a rule of its own without specificity, so that the page derives it from the first unless the own css of the project sets it - and a font whose folder is gone is
		 *	the stack of the system, with no face. A gradient whose writing does not hold along its run has its end written, moved until it does (gradients()), and a gradient that ends in transparent has the opacity of its start worked out for the light page and for the dark one. Only --brand-* tokens and, where a gradient is turned off, its --page-gradient-<n>-on, only on :root and :where( :root ). Nothing is read but the fonts and the colours of Nino.css, and nothing written: the same
		 *	values and the same fonts give the same bytes
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$values				As values() answers it; read() makes it whole, so that what is no value of its key is left out
		 *	@param		array			$suggestion		As suggestion() answers it, [] for none; one that Brand::suggestion() refuses is none
		 *
		 *	@return 	string										The stylesheet, '' where nothing is named
		 */
		public static function css( array &$appData, array $values, array $suggestion ): string {

			// A draft is as good as a stored set only once it is looked at: what is not a value of its key is not set, and a suggestion that is none is none
			$values = self::read( $appData, $values );
			$suggestion = Brand::suggestion( $suggestion );
			$suggestion = is_array( $suggestion ) === true ? $suggestion : [];

			$named = Brand::named( $values, $suggestion );
			$effective = Brand::effective( $appData, $values, $suggestion );
			$lines = [];
			$follow = false;
			$faces = [];

			if( in_array( 'mode', $named, true ) === true )
				$lines['--brand-scheme'] = self::SCHEMES[$effective['mode']];

			if( Brand::colours( $effective, $named ) === true ) {

				// The second colour matters to the palette for the colour written on it, which is written only where the second colour is named, and then it is there
				$palette = Palette::make( $effective['color-1'], $effective['color-2'] ?? $effective['color-1'], $effective['tone'] );

				foreach( [ '1', '2' ] as $number )
					if( in_array( 'color-'. $number, $named, true ) === true ) {
						$lines['--brand-color-'. $number] = $effective['color-'. $number];
						$lines['--brand-on-color-'. $number] = $palette['on-color-'. $number];
					}

				// A first colour and no second: the second follows the first. Nino.css says what an unset second is - --brand-color-2 and --brand-on-color-2 set to
				// initial make var( --brand-color-2, --brand-second-from-1 ) fall back to a share of the first colour mixed with the ink (its comment at --brand-second-from-1).
				// The two lines stand in a rule of their own, :where( :root ), which has no specificity: brand.css comes after style.css in the layer of the project, and
				// a --brand-color-2 that the project keeps in its own css by hand, on :root, must win against them. Measured in Chromium, colour 1 #9a4b1d: with
				// :root { --brand-color-2: initial } a style.css that sets --brand-color-2 #663399 loses (the button is the derived colour); with :where( :root ) it wins
				// and a [button tone="secondary"] is #663399 in the light scheme and 45 % of it mixed with white in the dark one, as for any colour 2 that is set; with no colour 2 in style.css the background is Brand::derived() in the light scheme and
				// 45 % of it mixed with white in the dark one, and with no line at all the reset's #17233a (rgb(23, 35, 58)) in the light scheme
				$follow = Brand::follows( $named );

				// What the first colour makes - the tint of the grounds, the accent and what is written on it - stays with the stylesheet of the project
				// where the project did not set that colour
				foreach( self::PAIRS as $token => $role )
					if( in_array( 'color-1', $named, true ) === true || in_array( $role, [ 'tint', 'accent', 'on' ], true ) === false )
						$lines[$token] = 'light-dark( '. $palette['light'][$role]. ', '. $palette['dark'][$role]. ' )';
			}

			/*	The gradients. The kernel's gradient 1 runs from the first colour to the second and gradient 2 back, and its lines stay with the kernel where they hold
				and the brand names nothing of the gradient. Where the brand names a part, the other part is written out from the colours as they stand, so that the
				lines belong together, and the writing is the one of the start. The colours are the same in a light and a dark page: no light-dark(), but for the
				veil, whose opacity is worked out for each of the two pages. Where the writing does not hold on the whole run, the end is the one that moves
				(gradients()), and it is written whether or not the brand named it. A no (none) is written with --page-gradient-<n>-on: initial, the one line that is not
				a --brand-* token: without it a token of a component that reads the writing of the gradient keeps the writing of the colour while the gradient is off,
				white on the accent (2.09 : 1 measured). A gradient that is off has no colours here */
			// Without the two colours (Brand::effective(): Nino.css could not give one) there is no palette and no gradient to work out, and none is made up
			if( isset( $effective['color-1'], $effective['color-2'] ) === true && ( Brand::colours( $effective, $named ) === true || array_intersect( $named, Brand::GRADIENT_KEYS ) !== [] ) )
				foreach( self::gradients( $effective, $named ) as $number => $gradient ) {

					$token = '--brand-gradient-'. $number;
					$key = 'gradient-'. $number;

					if( $gradient['off'] === true ) {
						$lines[$token. '-off'] = 'none';
						$lines['--page-gradient-'. $number. '-on'] = 'initial';
					}
					else if( $gradient['veil'] !== null ) {

						// An end that is transparent is the brand's own whatever the start is; the opacity needs the start
						if( $gradient['known'] === true ) {
							// The ground under a veil is the page's own, so the writing on it is the ink of the page
							$lines[$token. '-from'] = 'light-dark( '. $gradient['veil']['light']['color']. ', '. $gradient['veil']['dark']['color']. ' )';
							$lines[$token. '-to'] = 'transparent';
							$lines[$token. '-under'] = 'var(--brand-ground-base)';
							$lines['--brand-on-gradient-'. $number] = 'var(--brand-ink-base)';
						}
						else
							$lines[$token. '-to'] = 'transparent';
					}
					else {

						// What the brand names is written, and a part that it does not know is left to the kernel, with the writing that depends on the start: a start the
						// brand does not know has no writing here, and a gradient is corrected only where both of its ends are known, written whole
						$from = isset( $effective[$key. '-from'] ) === true;
						$to = isset( $effective[$key. '-to'] ) === true;

						// Both known: the three lines belong together
						if( $gradient['known'] === true && ( $from === true || $to === true || $gradient['adjusted'] === true ) ) {
							$lines[$token. '-from'] = $gradient['start'];
							$lines[$token. '-to'] = $gradient['end'];
							$lines['--brand-on-gradient-'. $number] = $gradient['on'];
						}
						else {
							if( $from === true ) {
								$lines[$token. '-from'] = $gradient['start'];
								$lines['--brand-on-gradient-'. $number] = $gradient['on'];
							}

							if( $to === true )
								$lines[$token. '-to'] = $gradient['end'];
						}
					}
				}

			$fonts = null;

			foreach( [ 'title', 'text', 'button', 'mono' ] as $role ) {

				if( in_array( 'font-'. $role, $named, true ) === false )
					continue;

				$fonts ??= Brand::fonts( $appData );
				// A font that no folder has is the stack of the system of its kind: the stack of the code is the one of equal width
				$slug = isset( $fonts[$effective['font-'. $role]] ) === true ? $effective['font-'. $role] : ( $role === 'mono' ? 'system-mono' : 'system-sans' );
				$lines['--brand-font-'. $role] = $fonts[$slug]['stack'];

				if( $fonts[$slug]['system'] === false && isset( $faces[$slug] ) === false )
					foreach( $fonts[$slug]['faces'] as [ $weight, $style, $file ] )
						$faces[$slug][] = '@font-face { font-family: "'. $fonts[$slug]['name']. '"; font-style: '. $style. '; font-weight: '. $weight. '; font-display: swap; src: url("[[/nino/public]]/fonts/'. $slug. '/'. $file. '") format("woff2"); }';
			}

			foreach( self::FACTORS as $key => $steps )
				if( is_string( $values[$key] ?? null ) === true && isset( $steps[$values[$key]] ) === true && $steps[$values[$key]] !== 1.0 )
					$lines['--brand-scale-'. $key] = rtrim( rtrim( number_format( $steps[$values[$key]], 4, '.', '' ), '0' ), '.' );

			$blocks = [];

			foreach( $faces as $list )
				$blocks[] = implode( "\n", $list );

			if( $lines !== [] ) {

				$text = '';

				foreach( $lines as $token => $value )
					$text .= "\t". $token. ': '. $value. ";\n";

				$blocks[] = ":root {\n". $text. '}';
			}

			if( $follow === true )
				$blocks[] = ":where( :root ) {\n\t--brand-color-2: initial;\n\t--brand-on-color-2: initial;\n}";

			return $blocks === [] ? '' : implode( "\n", $blocks ). "\n";
		}

		/**
		 *	Write the stylesheet of the brand from the values the project set and the suggestion the hook gives, by rename; where nothing
		 *	is named the file is taken away. The bundle of the site is told that a stylesheet changed
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	bool											Whether the file is as the values say: written, or not there where it should not be
		 */
		public static function build( array &$appData ): bool {

			$path = \Nino\Filesystem::path( $appData, self::SHEET );

			/*	The lock of the stylesheet is taken before the values and the suggestion are read and held until the file is written or taken
				away: a build that read the values, and a save that wrote others and built meanwhile, would leave the stylesheet of the older
				values behind. A second build waits here, and reads what the first one saved	*/
			if( \Nino\Filesystem::lockFile( $appData, self::SHEET ) === false )
				return false;

			$css = self::css( $appData, self::values( $appData ), self::suggestion( $appData ) );

			if( $css === '' ) {

				$done = is_file( $path ) === false || @unlink( $path ) === true;
				\Nino\Filesystem::unlockFile( $appData, self::SHEET );
				unset( $appData['./nino/html/cache'] );

				return $done;
			}

			// The write releases the lock
			if( \Nino\Filesystem::putFileContent( $appData, self::SHEET, $css, true ) === false ) {
				\Nino\Filesystem::unlockFile( $appData, self::SHEET );

				return false;
			}

			unset( $appData['./nino/html/cache'] );

			return true;
		}

		/**
		 *	A restore: the values of the archive are put back by this feature itself, and the stylesheet is built from them. The kernel calls it before it
		 *	copies the files of the archive over the project's, with the folder of the archive: the values of the archive stand in
		 *	<staging>/data/design/design.json. An archive that has none, or one that holds no map, has no value. The staged file is taken out of the staging,
		 *	so that the kernel puts back nothing of it, and the stylesheet is built here from what the project holds then: of the same moment
		 *	as the values, and gone where there is no value, in a second in which the kernel leaves files that were written in it where they are.
		 *	An archive that holds no stylesheet is of a project that had none of the brand, whatever values it holds (values that write no stylesheet are saved without one): the live stylesheet is taken away and none is built, because
		 *	the suggestion that a build would ask for is the one of the theme that is the working theme, not of the project as the archive holds it
		 *	Where the values could not be put back it throws and leaves the staged file in place. The lock of the stylesheet is taken at the end and held
		 *	to the end of the request, so that a save of another session waits for the kernel's copy of the archive
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$args				(reference) { dataDir, staging }
		 *
		 *	@return 	void
		 *
		 *	@throws 	\RuntimeException				Where the values of the archive were not written
		 */
		public static function callbackRestore( array &$appData, array &$args ): void {

			$staged = (string) ( $args['staging'] ?? '' ). '/data/design/design.json';
			$values = [];

			if( is_file( $staged ) === true ) {

				$read = json_decode( (string) file_get_contents( $staged ), true );

				if( is_array( $read ) === false || ( $read !== [] && array_is_list( $read ) === true ) )
					trigger_error( 'Design: the design.json of the archive holds no map of values, and counts as none', E_USER_WARNING );
				else
					$values = self::read( $appData, $read );
			}

			$sheet = is_file( (string) ( $args['staging'] ?? '' ). self::SHEET ) === true;

			// The staged file is taken out only after the values are written: where they are not, it stays for the kernel to copy, and the kernel names the feature
			if( ( $sheet === true ? self::restore( $appData, $values ) : self::_put( $appData, $values ) ) === false )
				throw new \RuntimeException( 'the values of the archive could not be put back' );

			if( is_file( $staged ) === true )
				@unlink( $staged );

			/*	The lock of the stylesheet is held to the end of the request, which is after the kernel has copied the stylesheet of the archive over
				the live one (text, elements, templates and data first, assets last). A save of another session that lands in between writes its values
				and builds, and the kernel would then put the archive's stylesheet over it: design.json and brand.css in two states, the panel showing the
				saved colour and the site the archive's. Held, that save's build() waits here and builds from its own values once the copy is done.
				Measured with a second process that saves while the restore pauses between this callback and the kernel's copy: 3 of 3 rounds apart
				without this line, 0 of 3 with it. The handle stays in the locks of the request and PHP closes it with the request; a build() later in
				the same request releases it. Not the way out: taking assets/brand.css out of the staging, which leaves a font that only the archive
				has without its @font-face	*/
			\Nino\Filesystem::lockFile( $appData, self::SHEET );

			if( $sheet === false ) {

				@unlink( \Nino\Filesystem::path( $appData, self::SHEET ) );
				unset( $appData['./nino/html/cache'] );
			}
		}

		/**
		 *	Put values back: the whole set is checked as a request is, written in place of the one there is - whole, under the lock, by rename -
		 *	and the stylesheet is built from it. For values that were kept elsewhere, a saved state or a copy from another project. A font of the
		 *	values stands without its folder, as a stored value does
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$values				The values to keep, as values() answers it; only what is set
		 *
		 *	@return 	bool											Whether the values were written and the stylesheet built; false, with a warning that names the key, where a value is not one the brand takes
		 */
		public static function restore( array &$appData, array $values ): bool {
			return self::_put( $appData, $values ) === true && self::build( $appData );
		}

		/**
		 *	Write values as restore() does, and build nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$values				The values to keep, as values() answers it; only what is set
		 *
		 *	@return 	bool											Whether the values were written; false, with a warning that names the key, where a value is not one the brand takes
		 */
		private static function _put( array &$appData, array $values ): bool {

			$clean = self::clean( $appData, $values, $values );

			if( is_string( $clean ) === true ) {
				trigger_error( 'Design: the value "'. addcslashes( $clean, "\0..\37" ). '" is not one the brand takes, nothing was written', E_USER_WARNING );
				return false;
			}

			return \Nino\Filesystem::putFileContent( $appData, self::VALUES, self::stored( $clean ) );
		}
	}

}

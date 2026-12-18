<?php
declare(strict_types=1);
/**
 *	Nino							A compact filesystembased php framework
 *	Modules\Builder		see _nino/Nino/Modules/Modules.php for the
 *										package-level docblock
 *
 *	@package					Dape/Nino
 *	@author						David Perchermeier <mail@dape.io>
 *	@link							https://github.com/dapeio/nino
 */
namespace Nino\Modules {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Modules						All optional modules
	 *	Builder						A page as a row of blocks: the list of the pages, the page drawn as a draft with its blocks moved, copied or left out and its
	 *										texts written where they stand, saved in one step with the last state kept
	 *
	 *										What a request does is little: one that carries the query of a preview - \Nino\Preview::QUERY - is asked whether
	 *										the session holds the draft and the account still has the right, and then draws the draft in place of the template of
	 *										the page, with the trace and the draft's texts for the language of the view. Any other request is the page as it
	 *										is and is not looked at. Everything else is the API of the workbench (Admin): the tree a person sends is checked against
	 *										the one on disk by one rule (Tree::refused()), and a save writes the last state, the words, the slots and the
	 *										template in that order (Store).
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Builder {

		// The right to work in the panel and through its API; the Editor role does not get it by itself
		public const string PERM = '/_admin/builder/manage';

		// What a person may do once inside, in three steps: the content (the words and the pictures of the blocks of a page), the build (the blocks of a page and the pages themselves: blocks are put
		// in, moved, copied and taken out, a variant is chosen, a page is made, copied and removed) and the design (the components of a block and their settings, the header, the footer and the style of a page).
		// The scope is the panel's: an account that holds no permission below it - the door alone - is not described in detail and works at the content; one that
		// is described holds what it is given, and the permission of a step is any that lies below it
		public const string SCOPE = '/_admin/builder/';
		public const string CONTENT = '/_admin/builder/content/edit';
		public const string BUILD = '/_admin/builder/build/edit';
		public const string DESIGN = '/_admin/builder/design/edit';

		// The right to see what is left out of the choice: a block that block.json marks unlisted, a form it hides, a hidden form of the header or the footer and a hidden style of a page.
		// It is one segment below the scope on purpose - a permission with more than one is a description of the account (see _scoped()), and this one is no step: it gives no step and takes none
		public const string HIDDEN = '/_admin/builder/hidden';

		// The steps as numbers
		public const int LEVEL_CONTENT = 1;
		public const int LEVEL_BUILD = 2;
		public const int LEVEL_DESIGN = 3;

		// The hook of the blocks that are kept: whoever answers it makes a block of the project of a page. Asked with check set, it is the question whether the account that is
		// signed in may keep one (the answer is allowed set to true); asked without it, it is the keeping itself, with the request of the action in request, the payload in data
		// and the answer in the response of that request - answered set to true says that the listener took it (see Admin::apiKeep()). Where nobody
		// answers, the Builder offers no way to keep a block
		public const string KEEP = '/builder/keep';

		// The hook the Builder asks of what it offers in the dialog "Insert block" of a page: the event is [ 'side' => the side, 'blocks' => the entries of the dialog ]. A listener may only take entries away: it
		// answers 'blocks' with the entries it leaves, and the Builder keeps its own entries whose key is still among them - an entry, a field or an order of the answer is never taken. It may add 'note', a
		// word of NOTES that says why the dialog offers less; the note counts only where an entry is gone. The hook is no lock: a block that is not offered is still put in a page, changed and saved
		public const string OFFER = '/builder/offer';

		// The words a listener of OFFER may give as its note, which the dialog turns into a sentence: import says that the blocks of the features come into the theme through the lab
		public const array NOTES = [ 'import' ];

		// The hook that asks what the pages name, which Theme asks after a theme is activated; the Builder answers it with the blocks and variants its pages carry the marks of and with the forms of
		// the header and the footer they choose
		public const string USES = '/theme/uses';

		// The hook the Builder asks for the header and the footer of the website: the standard form of each side and the forms a page may choose, as Theme answers it ([] where there is no theme or no build)
		public const string FRAMES = '/theme/frames';

		// The hook the Builder asks where a form of the header or the footer is made: the event is [ 'block' => the block, 'variant' => its form ('' for the plain one), 'open' => null ]; the listener that
		// has a place for it and may let the account in sets 'open' to [ 'panel' => the panel, 'parts' => the address inside it ]. With 'block' '' it is only asked whether there is such a place at all
		public const string FORM = '/builder/form';

		// What the drafts of the previews are called in \Nino\Preview
		public const string KIND = 'builder';

		// The right of the panel Routes: a page is made with its routes, so whoever makes one holds it as well as the step of the design
		public const string ROUTES = '/_admin/routes/manage';

		public static function init( array &$appData ): void {
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/request', [ self::class, 'request' ] );
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response', [ self::class, 'refuse' ], 9 );
			\Nino\Callbacks::registerCallback( $appData, '/nino/pages/removed', [ self::class, 'removed' ] );
			\Nino\Callbacks::registerCallback( $appData, self::USES, [ self::class, 'uses' ] );
		}

		/**
		 *	What the pages and the frames of the site use, for whoever asks the hook USES - a feature that has to say what a change of the blocks would leave without a block: for each block
		 *	and each of its variants how many pages carry its marks, as Library::uses() counts them, for each component and look how many pages and frames write it,
		 *	and for each component how many write no look at all ('bare': they draw its standard) and for each component and word of an addition how many write it in mod ('mods'), as Library::looks() counts them, and for each side of the page - header and footer - the words
		 *	of the forms its pages choose with [frame /templates/frame-<side>-<word>], as Library::words() counts them. What an asker before this one answered is kept
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		mixed			&$answer			(reference) What the callbacks before this one answered: the map, [] where there is none
		 *
		 *	@return 	array											The map with 'blocks' => block => variant ('' for block.tpl) => [ 'pages', 'frames', ... ], 'looks' => component => look => [ 'pages', 'frames', 'last', 'other', 'templates' ],
		 *																	'bare' => component => [ 'pages', 'frames', 'last', 'other', 'templates', 'calls' ], 'mods' => component => word => as 'looks' and 'words' => side => word => how many pages, and what the others put in it
		 */
		public static function uses( array &$appData, mixed &$answer = null ): array {

			$map = is_array( $answer ) === true ? $answer : [];

			// What an asker before this one said stays: where both name the same block and variant, or the same component and look, the earlier entry is kept
			$map['blocks'] = array_replace_recursive( \Nino\Modules\Builder\Library::uses( $appData ), is_array( $map['blocks'] ?? null ) === true ? $map['blocks'] : [] );

			$found = \Nino\Modules\Builder\Library::looks( $appData );
			$map['looks'] = array_replace_recursive( $found['looks'], is_array( $map['looks'] ?? null ) === true ? $map['looks'] : [] );
			$map['bare'] = array_replace_recursive( $found['bare'], is_array( $map['bare'] ?? null ) === true ? $map['bare'] : [] );
			$map['mods'] = array_replace_recursive( $found['mods'], is_array( $map['mods'] ?? null ) === true ? $map['mods'] : [] );
			$map['words'] = array_replace_recursive( \Nino\Modules\Builder\Library::words( $appData ), is_array( $map['words'] ?? null ) === true ? $map['words'] : [] );

			return $map;
		}

		/**
		 *	A page was removed by the kernel: what the Builder keeps of it - its last state, the drafts of its previews - goes with it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$event				(reference) What \Nino\Pages::remove() answered: 'template' is the name of the page that is gone
		 *
		 *	@return 	void
		 */
		public static function removed( array &$appData, array &$event ): void {

			if( is_string( $event['template'] ?? null ) === true )
				\Nino\Modules\Builder\Store::forget( $appData, $event['template'] );
		}

		public static function adminPanels( array &$appData ): array {
			return [ \Nino\Modules\Builder\Admin::class ];
		}

		/**
		 *	The step of work the signed-in account may do: 3 for the one who may design - the permission of the design, the blanket of the panel or of the site -, 2 for the one who may
		 *	build, 1 for the content - which is all the door alone gives -, 0 for none of them
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	int
		 */
		public static function level( array &$appData ): int {

			if( self::_scoped( $appData, self::DESIGN ) === true )
				return self::LEVEL_DESIGN;

			if( self::_scoped( $appData, self::BUILD ) === true )
				return self::LEVEL_BUILD;

			return self::_scoped( $appData, self::CONTENT ) === true ? self::LEVEL_CONTENT : 0;
		}

		/**
		 *	Whether the signed-in account has a step of work of at least $least: the rule of the gate of every action of the panel and of what the search of the workbench finds
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		int				$least				LEVEL_CONTENT, LEVEL_BUILD or LEVEL_DESIGN
		 *
		 *	@return 	bool
		 */
		public static function reaches( array &$appData, int $least ): bool {
			return self::level( $appData ) >= $least;
		}

		/**
		 *	Whether the signed-in account is offered what is left out of the choice and may put it in: it holds the right HIDDEN, the permission of the panel or of the site covering it. It is no step
		 *	of work: level() does not read it, and it is asked after the step has let the account in
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	bool
		 */
		public static function sees( array &$appData ): bool {

			return \Nino\Auth::checkPermission( $appData, self::HIDDEN );
		}

		/**
		 *	Whether the signed-in account may do what a permission of the scope of this panel names. One that is described - it holds a permission below the scope that is not the blanket and
		 *	has no area of its own - may do what it holds. One that is not described holds the door alone or a blanket: the door alone may do the content and nothing above it, a
		 *	blanket what it covers. It is the reading of \Nino\Admin\Admin::scoped() for this scope but for the door alone, which that gives every step and this gives the content; it is kept here
		 *	because the class of the workbench is not there in a request of the site
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$perm					The permission of a step
		 *
		 *	@return 	bool
		 */
		private static function _scoped( array &$appData, string $perm ): bool {

			$user = \Nino\Auth::getCurrentUser( $appData );

			if( $user === false )
				return false;

			foreach( \Nino\Auth::permissions( $appData, $user ) as $held ) {

				if( is_string( $held ) === false || str_starts_with( $held, self::SCOPE ) === false )
					continue;

				$rest = substr( $held, strlen( self::SCOPE ) );

				if( $rest !== '*' && str_contains( $rest, '/' ) === true )
					return \Nino\Auth::checkPermission( $appData, $perm );
			}

			// Not described: what a blanket covers and the content for the door - no step above it comes with the door alone
			return $perm === self::CONTENT || \Nino\Auth::checkPermission( $appData, $perm ) === true;
		}

		/**
		 *	Whether the signed-in account may keep a block of a page as a block of the project: somebody answers the hook KEEP and says yes for this account. What the
		 *	page shows of it - the way to keep a block - and nothing more: the action asks for the door and the step itself, and the listener for its own right
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	bool
		 */
		public static function keep( array &$appData ): bool {

			foreach( \Nino\Callbacks::registered( $appData, self::KEEP ) as $callback )
				if( ( self::listen( $appData, $callback, [ 'check' => true, 'allowed' => false ] )['allowed'] ?? false ) === true )
					return true;

			return false;
		}

		/**
		 *	One listener of the hook KEEP asked: what it answers, or null where it threw or answered with no array - a listener that broke says no and is told in a warning
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		mixed			$callback			The callable that is registered
		 *	@param		array			$event				What is asked, as KEEP says
		 *
		 *	@return 	array|null
		 */
		public static function listen( array &$appData, mixed $callback, array $event ): ?array {

			try {
				$answer = call_user_func_array( $callback, [ &$appData, &$event ] ) ?? $event;
			}
			catch( \Throwable $e ) {

				if( $e instanceof \Nino\Failure )
					throw $e;

				trigger_error( 'Builder: a listener of \''. self::KEEP. '\' ('. (string) \Nino\Callbacks::owner( $callback ). ') threw a '. $e::class. ': it is taken as a no', E_USER_WARNING );

				return null;
			}

			if( is_array( $answer ) === false ) {
				trigger_error( 'Builder: a listener of \''. self::KEEP. '\' ('. (string) \Nino\Callbacks::owner( $callback ). ') answered with something that is no array: it is taken as a no', E_USER_WARNING );

				return null;
			}

			return $answer;
		}

		/**
		 *	What the dialog of a page offers once the listeners of OFFER have taken their entries away: each of them is asked one by one, and a listener that threw or answered with no array has taken nothing and
		 *	is told in a warning. Only entries of $blocks are returned, in their order and as they are - what a listener answers decides which of them stay, never what they hold
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$side					The side of the dialog
		 *	@param		array			$blocks				The entries of the dialog, each with its 'key'
		 *
		 *	@return 	array											[ 'blocks' => the entries that stay, 'note' => a word of NOTES a listener gave where it took an entry away, or '' ]
		 */
		public static function offer( array &$appData, string $side, array $blocks ): array {

			$note = '';
			$kept = $blocks;

			foreach( \Nino\Callbacks::registered( $appData, self::OFFER ) as $callback ) {

				$event = [ 'side' => $side, 'blocks' => $kept ];

				try {
					$answer = call_user_func_array( $callback, [ &$appData, &$event ] ) ?? $event;
				}
				catch( \Throwable $e ) {

					if( $e instanceof \Nino\Failure )
						throw $e;

					trigger_error( 'Builder: a listener of \''. self::OFFER. '\' ('. (string) \Nino\Callbacks::owner( $callback ). ') threw a '. $e::class. ': it has taken nothing', E_USER_WARNING );
					continue;
				}

				if( is_array( $answer ) === false || is_array( $answer['blocks'] ?? null ) === false ) {
					trigger_error( 'Builder: a listener of \''. self::OFFER. '\' ('. (string) \Nino\Callbacks::owner( $callback ). ') answered with something that holds no list of blocks: it has taken nothing', E_USER_WARNING );
					continue;
				}

				$stay = [];

				foreach( $answer['blocks'] as $entry )
					if( is_array( $entry ) === true && is_string( $entry['key'] ?? null ) === true )
						$stay[$entry['key']] = true;

				$rest = array_values( array_filter( $kept, static fn( array $entry ): bool => isset( $stay[$entry['key']] ) ) );

				if( count( $rest ) < count( $kept ) && $note === '' && is_string( $answer['note'] ?? null ) === true && in_array( $answer['note'], self::NOTES, true ) === true )
					$note = $answer['note'];

				$kept = $rest;
			}

			return [ 'blocks' => $kept, 'note' => $note ];
		}

		/**
		 *	The link to the script bundle of a page that is the picture of a block: none
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$template			The link, as the bundle's shortcode has it
		 *
		 *	@return 	string
		 */
		public static function noScript( array &$appData, string $template ): string {
			return '';
		}

		/**
		 *	The inline script of the texts of a page that is the picture of a block: none - the picture stands in a frame that may run no script, and the browser would say so for each one
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		mixed			$args					What the shortcode answered so far
		 *
		 *	@return 	string
		 */
		public static function noJstext( array &$appData, mixed $args ): string {
			return '';
		}

		/**
		 *	Whether the query names a draft that no kind of the website holds: a token of the right form with no folder, or whose time is out - as one that was dropped or ran out is. A token that is
		 *	held - by this feature, by another, for another account or without the right - is not stray: it keeps the answer it has
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *
		 *	@return 	bool
		 */
		public static function stray( array &$appData, array &$request ): bool {

			$token = $request['/nino/http/request']['query'][\Nino\Preview::QUERY] ?? null;

			if( is_string( $token ) === false || preg_match( \Nino\Preview::TOKEN, $token ) !== 1 )
				return false;

			// A folder of any kind that is there and whose time is not out: a draft that ran out is no more a draft than one that was dropped - its folder is cleared with the next token that is given
			foreach( glob( \Nino\Filesystem::path( $appData, \Nino\Preview::DIR ). '/*/'. $token ) ?: [] as $folder ) {

				$meta = \Nino\Filesystem::getFileContent( $appData, \Nino\Preview::DIR. '/'. basename( dirname( $folder ) ). '/'. $token. '/meta.json', [] );

				if( is_array( $meta ) === true && (int) ( $meta['expires'] ?? 0 ) > time() )
					return false;
			}

			return true;
		}

		/**
		 *	The answer to the address of a draft that nobody holds: no page - an empty one, as not found - and nothing that is stored
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *
		 *	@return 	void
		 */
		public static function refuse( array &$appData, array &$request ): void {

			if( ( $appData['./nino/builder/stray'] ?? false ) !== true )
				return;

			$request['/nino/http/response']['statusCode'] = 404;
			$request['/nino/http/response']['body'] = '';
			$request['/nino/http/response']['header'] = [ 'Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex' ] + (array) ( $request['/nino/http/response']['header'] ?? [] );
		}

		/**
		 *	The first stage of a request: does it ask for the draft of a page, and may it have it. A request without the query is not looked at; one with it that
		 *	may not have the draft - another session, an account without the right, a token that ran out - is the page as the visitors have it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *
		 *	@return 	void
		 */
		public static function request( array &$appData, array &$request ): void {

			if( isset( $request['/nino/http/request']['query'][\Nino\Preview::QUERY] ) === false )
				return;

			// A draft of a page, or the small picture of a block in the dialog: a page that is drawn without the trace, and without the scripts of the site
			$held = \Nino\Preview::held( $appData, $request, self::KIND, self::PERM );
			$tile = false;

			if( $held === null ) {

				$held = \Nino\Preview::held( $appData, $request, \Nino\Modules\Builder\Library::KIND, self::PERM );
				$tile = true;
			}

			if( $held === null ) {

				// A draft that nobody holds any more - its token went out of the newest ones of its session, or ran out - is no page: the address of a picture never shows the page of the website
				if( self::stray( $appData, $request ) === true )
					$appData['./nino/builder/stray'] = true;

				return;
			}

			// The right was checked where the draft was held: the token is the session's and the account still has the permission
			self::draw( $appData, $request, $held['data'], true, $tile === false );
		}

		/**
		 *	Draw a draft in place of its template: the template is swapped for the draft's source, the language of the view is the draft's and its words are the fills of the
		 *	page. For a page of the Builder and for any other feature that holds drafts of its own with \Nino\Preview. The right is not looked at here and is no default: whoever
		 *	calls says, in $allowed, that the account may have the draft - a call that says no draws nothing - and a draft that is not one is not drawn
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *	@param		array			$draft				template (the name), source, fills (key => text), locale and slots (uri => slot of a picture)
		 *	@param		bool			$allowed			Whether the account may have the draft - the caller's check, with no default
		 *	@param		bool			$trace				With the trace of the drawing, as the views that mark the page need it; without it the scripts of the site are left out, as for the picture of a block
		 *
		 *	@return 	bool											Whether the draft was drawn
		 */
		public static function draw( array &$appData, array &$request, array $draft, bool $allowed, bool $trace ): bool {

			if( $allowed === false || is_string( $draft['template'] ?? null ) === false || is_string( $draft['source'] ?? null ) === false || is_array( $draft['fills'] ?? null ) === false )
				return false;

			if( $trace === true )
				\Nino\Preview::trace( $appData );
			else {

				\Nino\Callbacks::registerCallback( $appData, '/nino/shortcodes/assets/output/js', [ self::class, 'noScript' ] );

				// ...and the inline script of the texts, which is registered before this request and is answered by what comes after it
				\Nino\Callbacks::registerCallback( $appData, '/nino/html/shortcode/jstext', [ self::class, 'noJstext' ] );
			}

			\Nino\Modules\Template::swap( $appData, '/templates/'. $draft['template'], $draft['source'] );

			// The language of the view: the words of the draft are the ones of that language, and the page is drawn in it for this request only
			$locale = is_string( $draft['locale'] ?? null ) === true ? $draft['locale'] : '';

			if( $locale !== '' && \Nino\Locales::verifyLocale( $appData, $locale ) === true ) {
				\Nino\Locales::useLocale( $appData, $locale );
				$request['/nino/http/response']['locale'] = $locale;
				\Nino\Html::addFills( $appData, array_map( 'strval', $draft['fills'] ), $locale );

				// The slots of the copies the draft holds: the pictures are drawn before they are saved
				foreach( (array) ( $draft['slots'] ?? [] ) as $uri => $slot )
					if( is_string( $uri ) === true && is_array( $slot ) === true )
						$appData['/nino/html/images'][$uri] = $slot;
			}

			return true;
		}

		/**
		 *	Draw the draft of ONE block - a source whose top level is a single call of a block with nothing but blanks round it - with the trace: the picture of a block that is
		 *	worked on, for a feature that edits the blocks of the library. The right is the caller's and is asked for here as a parameter that has no default; a draft with more than
		 *	one call, with free markup or with none is not drawn
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *	@param		array			$draft				As draw() takes it
		 *	@param		bool			$allowed			Whether the account may have the draft - the caller's check, with no default
		 *
		 *	@return 	bool											Whether the draft was drawn
		 */
		public static function drawBlock( array &$appData, array &$request, array $draft, bool $allowed ): bool {

			if( $allowed === false || is_string( $draft['source'] ?? null ) === false )
				return false;

			$calls = 0;

			foreach( \Nino\Modules\Builder\Tree::read( $appData, $draft['source'] ) as $node ) {

				if( isset( $node['n'] ) === true )
					$calls++;
				elseif( trim( (string) ( $node['t'] ?? '.' ), " \t\r\n" ) !== '' || isset( $node['f'] ) === true )
					return false;
			}

			return $calls === 1 && self::draw( $appData, $request, $draft, true, true );
		}
	}
}

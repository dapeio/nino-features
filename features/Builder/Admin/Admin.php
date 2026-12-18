<?php
declare(strict_types=1);

namespace Nino\Modules\Builder {

	// The API of the workbench for the Builder, and the panel that draws its answers (assets/admin.js). Every action guards itself with the right
	// /_admin/builder/manage, and so does the entry in the rail: an account without it has no panel
	//
	//	builder/list			the pages, the language of the view
	//	builder/open			one template: its tree, where each call reads its text, the words of its namespace in every language, its stamp
	//	builder/preview		a draft - a tree and words, not saved - as a token, the query that names it and the address of the page it is shown on
	//	builder/save			the tree and the words in one step: the last state, the words, the slots, the template
	//	builder/restore		the last state in place of this one, and this one in place of the last
	//	builder/blocks		the blocks of the dialog "Insert block": what \Nino\Blocks offers for a page, and what it left out for a feature that is off
	//	builder/block			one block as it is put in: its tree laid out, its texts in every language and where its sources are
	//	builder/tile			a draft of a page with one block in it, for the small picture of the block in the dialog
	//	builder/keys			the texts of the project - or the picture slots - to choose a source from, found by name or by text
	//	builder/upload		a picture for a slot of the page, made at once under a name no slot has; the save gives it to the slot
	//	builder/unstage		the pictures of a draft that is thrown away: the files nobody has been given
	//	builder/pageframes	the choice of a page for its header and its footer: what the theme offers - the standard form, its visible forms, none - and what the page has
	//	builder/pageframetile	the small picture of one of those forms, drawn the way the tiles of the blocks are
	//	builder/create		a page: its template, its routes, its menu entries and the words of its first block, in one step
	//	builder/keep			a block of a page as a block of the project, kept by whoever answers the hook /builder/keep (see Builder::KEEP): the page stays as it is
	//	builder/picture		a picture for the place of a block of the project, put aside for this session and this block until the block is saved (see Staged); -show gives it back as an address of data and -drop lets go of it
	class Admin {

		// How many texts a search of the dialog Source answers with
		private const int KEYS = 60;

		public static function perm(): string {
			return \Nino\Modules\Builder::PERM;
		}

		public static function actions(): array {

			return [
				'builder/list'		=> [ self::class, 'apiList' ],
				'builder/open'		=> [ self::class, 'apiOpen' ],
				'builder/preview'	=> [ self::class, 'apiPreview' ],
				'builder/save'		=> [ self::class, 'apiSave' ],
				'builder/restore'	=> [ self::class, 'apiRestore' ],
				'builder/blocks'	=> [ self::class, 'apiBlocks' ],
				'builder/block'		=> [ self::class, 'apiBlock' ],
				'builder/tile'		=> [ self::class, 'apiTile' ],
				'builder/variant'	=> [ self::class, 'apiVariant' ],
				'builder/keys'		=> [ self::class, 'apiKeys' ],
				'builder/upload'	=> [ self::class, 'apiUpload' ],
				'builder/unstage'	=> [ self::class, 'apiUnstage' ],
				'builder/pageframes'	=> [ self::class, 'apiPageFrames' ],
				'builder/pageframetile'	=> [ self::class, 'apiPageFrameTile' ],
				'builder/scaffold'	=> [ self::class, 'apiScaffold' ],
				'builder/anchorlinks'	=> [ self::class, 'apiAnchorLinks' ],
				'builder/create'	=> [ self::class, 'apiCreate' ],
				'builder/copyof'	=> [ self::class, 'apiCopyOf' ],
				'builder/duplicate'	=> [ self::class, 'apiDuplicate' ],
				'builder/uses'		=> [ self::class, 'apiUses' ],
				'builder/blockuses'	=> [ self::class, 'apiBlockUses' ],
				'builder/remove'	=> [ self::class, 'apiRemove' ],
				'builder/keep'		=> [ self::class, 'apiKeep' ],
				'builder/picture'	=> [ self::class, 'apiPicture' ],
				'builder/picture-show'	=> [ self::class, 'apiPictureShow' ],
				'builder/picture-drop'	=> [ self::class, 'apiPictureDrop' ],
			];
		}

		/**
		 *	The permissions of the three steps for the roles tab: the area of each, and the one action that stands for it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array
		 */
		public static function scopes( array &$appData ): array {

			$areas = [];

			// The label of an area is shown as it is, and so the words are the ones of the language of the workbench; the label of an action is a fill key the roles tab
			// resolves itself
			foreach( [ 'content' => \Nino\Modules\Builder::CONTENT, 'build' => \Nino\Modules\Builder::BUILD, 'design' => \Nino\Modules\Builder::DESIGN ] as $area => $perm )
				$areas[] = [
					'id'				=> $area,
					'label'			=> self::_word( $appData, 'scope/'. $area ),
					'perm'			=> \Nino\Modules\Builder::SCOPE. $area. '/*',
					'actions'		=> [ [ 'id' => 'edit', 'label' => '/_admin/builder/scope/'. $area. '-edit', 'perm' => $perm ] ],
				];

			// The right to see what is hidden is no step: it stands beside the three as an area of its own with one action and no permission for the whole area, and gives no step and takes none
			$areas[] = [
				'id'				=> 'hidden',
				'label'			=> self::_word( $appData, 'scope/hidden' ),
				'actions'		=> [ [ 'id' => 'show', 'label' => '/_admin/builder/scope/hidden-show', 'perm' => \Nino\Modules\Builder::HIDDEN ] ],
			];

			return [ [ 'scope' => \Nino\Modules\Builder::SCOPE, 'door' => self::perm(), 'label' => '/_admin/builder/scope/name', 'areas' => $areas ] ];
		}

		/**
		 *	A word of the panel in the language of the workbench, for a place that shows what it is given as it is
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The key below /_admin/builder/
		 *	@param		string		$locale				The language of the word; '' for the one of the workbench
		 *
		 *	@return 	string
		 */
		private static function _word( array &$appData, string $key, string $locale = '' ): string {

			$locale = $locale === '' ? \Nino\Locales::getCurrentLocale( $appData ) : $locale;
			$file = dirname( __DIR__ ). '/text/'. ( preg_match( '/^[a-z]{2}_[A-Z]{2}$/D', $locale ) === 1 && is_file( dirname( __DIR__ ). '/text/'. $locale. '.php' ) === true ? $locale : 'en_US' ). '.php';
			$words = require $file;

			return (string) ( $words['[[/_admin/builder/'. $key. ']]'] ?? $key );
		}

		// The panel is called Pages, in the rail and over the pane - a person who edits the content works on the pages of the site -; the feature, its right and its address keep the name Builder
		public static function nav(): array {
			return [ 'builder', '/_admin/builder/nav', 61 ];
		}

		public static function tab(): string {
			return '/_admin/builder/tab/pages';
		}

		public static function template(): string {
			return \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/templates/panel' );
		}

		public static function assets(): array {
			return [ \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/admin.js' ), \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/admin.css' ) ];
		}

		public static function icon(): string {
			return '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="6" rx="1"/><rect x="3" y="11" width="18" height="4" rx="1"/><rect x="3" y="17" width="18" height="4" rx="1"/></svg>';
		}

		public static function text(): string {
			return \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/text' );
		}

		public static function log( string $action, array $data ): string {

			return match( $action ) {
				'builder/save'		=> 'Save Page '. Store::shown( \Nino\Admin\Admin::postString( $data, 'template' ) ),
				'builder/restore'	=> 'Restore Last Page State '. Store::shown( \Nino\Admin\Admin::postString( $data, 'template' ) ),
				'builder/scaffold'	=> 'Turn Scaffold '. Store::shown( \Nino\Admin\Admin::postString( $data, 'side' ) ),
				'builder/upload'	=> 'Upload Page Picture '. Store::shown( \Nino\Admin\Admin::postString( $data, 'uri' ) ),
				'builder/create'	=> 'Create Page '. Store::shown( is_array( $data['addresses'] ?? null ) === true ? implode( ' ', array_filter( array_map( 'strval', array_slice( array_values( $data['addresses'] ), 0, 3 ) ), 'is_string' ) ) : '' ),
				'builder/duplicate'	=> 'Duplicate Page '. Store::shown( \Nino\Admin\Admin::postString( $data, 'from' ) ). ' as '. Store::shown( is_array( $data['addresses'] ?? null ) === true ? implode( ' ', array_filter( array_map( 'strval', array_slice( array_values( $data['addresses'] ), 0, 3 ) ), 'is_string' ) ) : '' ),
				'builder/remove'	=> 'Delete Page '. Store::shown( \Nino\Admin\Admin::postString( $data, 'template' ) ),
				// The question that only asks - check - writes nothing and leaves no line
				'builder/keep'		=> ( $data['check'] ?? false ) === true ? '' : 'Keep Block '. Store::shown( \Nino\Admin\Admin::postString( $data, 'key' ) ),
				'builder/picture'	=> 'Upload Block Picture '. Store::shown( \Nino\Admin\Admin::postString( $data, 'key' ) ),
				default						=> '',
			};
		}

		public static function apiList( array &$appData, array &$request ): void {

			$level = self::_gate( $appData, $request, \Nino\Modules\Builder::LEVEL_CONTENT );

			if( $level === null )
				return;

			$locale = self::_locale( $appData, $request );

			if( $locale === null )
				return;

			// What was uploaded for a draft of a page that nobody opens any more is taken away with the next look at the list
			$pages = Pages::listed( $appData, $locale );

			foreach( $pages as $page )
				Pictures::sweep( $appData, $page['template'] );

			// A page is made by the one who may build and may write routes: the list says so, and the action checks it as well
			$create = $level >= \Nino\Modules\Builder::LEVEL_BUILD && \Nino\Auth::checkPermission( $appData, \Nino\Modules\Builder::ROUTES ) === true;

			\Nino\Http::ok( $request, [ 'pages' => $pages, 'create' => $create, 'keep' => \Nino\Modules\Builder::keep( $appData ), 'form' => self::_formOpen( $appData, '', '' ) !== null, 'navs' => \Nino\Pages::navKeys( $appData ) ] + self::_view( $appData, $locale, $level ) );
		}

		/**
		 *	What the pages of the Builder find for a query of the search of the workbench: the pages whose name, title or address has every word of it, in the working language first, then
		 *	those that only another language of the website finds, each marked with the code of that language. The text of a page is not looked in. A hit opens the page in this panel
		 *
		 *	Only a kernel that has the collector of the search (\Nino\Admin\Admin::apiFind()) asks, and it hands the helpers used here (words(), containsWords(), findLocale(), findExpired())
		 *	with it. The collector asks only an account that may use the panel; the step of work is asked here as the list asks it. The list itself is not used: it takes away the pictures
		 *	nobody has been given, and a search writes nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$query
		 *	@param		int				$most					How many hits at most
		 *
		 *	@return 	array											[ { label, hint, tab, parts, locale } ]
		 */
		public static function find( array &$appData, string $query, int $most ): array {

			$words = \Nino\Admin\Admin::words( $query );

			if( $words === [] || \Nino\Modules\Builder::reaches( $appData, \Nino\Modules\Builder::LEVEL_CONTENT ) === false )
				return [];

			$work = \Nino\Admin\Admin::findLocale( $appData );
			$locales = array_merge( [ $work ], array_values( array_diff( \Nino\Locales::getTextLocales( $appData ), [ $work ] ) ) );
			$hits = [];
			$seen = [];

			foreach( $locales as $locale ) {

				foreach( Pages::all( $appData, $locale ) as $page ) {

					if( \Nino\Admin\Admin::findExpired() === true || count( $hits ) >= $most )
						return $hits;

					$template = (string) $page['template'];

					if( isset( $seen[$template] ) === true || \Nino\Admin\Admin::containsWords( $words, (string) $page['name'], (string) $page['title'], (string) $page['path'] ) === false )
						continue;

					$seen[$template] = true;
					$hits[] = [ 'label' => (string) $page['name'], 'hint' => (string) $page['path'], 'tab' => 'builder', 'parts' => [ substr( $template, 5 ) ], 'locale' => $locale === $work ? '' : $locale ];
				}
			}

			return $hits;
		}

		public static function apiOpen( array &$appData, array &$request ): void {

			$level = self::_gate( $appData, $request, \Nino\Modules\Builder::LEVEL_CONTENT );

			if( $level === null )
				return;

			$opened = self::_open( $appData, $request );

			if( $opened === null )
				return;

			[ $template, $state, $nodes, $locale ] = $opened;
			$registry = \Nino\Components::components( $appData );

			// The pictures that were uploaded for a draft nobody saved and are older than a day are taken away when a page is opened
			Pictures::sweep( $appData, $template );
			$sources = Tree::sources( $nodes, $registry, $template );

			\Nino\Http::ok( $request, [
				'template'	=> $template,
				'tree'			=> $nodes,
				'sources'		=> $sources,
				'shared'		=> $shared = self::_shared( $appData, $sources, $template, $locale ),
				'uses'			=> self::_uses( $appData, array_keys( $shared ), $locale ),
				'texts'			=> $state['texts'],
				'known'			=> Tree::known( $nodes, $registry ),
				'slots'			=> array_keys( $state['slots'] ),
				'images'		=> Pictures::shown( $appData, $state['slots'] ),
				'stamp'			=> Store::stamp( $state ),
				'address'		=> self::_address( $appData, $template, $locale ),
				'last'			=> self::_last( $appData, $template ),
				'unback'		=> self::_unbacked( $appData, $template, $state, $nodes, $level ),
				'fresh'			=> array_combine( \Nino\Locales::getTextLocales( $appData ), array_map( static fn( string $text ): string => self::_word( $appData, 'new/text', $text ), \Nino\Locales::getTextLocales( $appData ) ) ),
			] + self::_more( $appData, $nodes, $registry, $level, $locale, $template ) + self::_view( $appData, $locale, $level ) );
		}

		/**
		 *	The words of the texts a page reads from another place - the facts of the company, the words several templates share -, as the page shows them in the language of the
		 *	view: what the screen tells the account that may only write the content, which cannot change them here. Only the keys a text may name as a textfill are offered
		 *
		 *	@param		array 		&$appData
		 *	@param		array			$sources			Tree::sources()
		 *	@param		string		$template
		 *	@param		string		$locale
		 *
		 *	@return 	array											key => text
		 */
		private static function _shared( array &$appData, array $sources, string $template, string $locale ): array {

			$out = [];
			$native = \Nino\Locales::getNativeLocale( $appData );
			$prefixes = \Nino\Text::FILL_FORMS['textfill']['prefixes'];

			foreach( $sources as $entry ) {

				$key = (string) $entry['key'];

				if( $entry['kind'] !== 'text' || $key === '' || isset( $out[$key] ) === true || Tree::own( $key, $template ) === true || count( explode( '/', $key ) ) !== 5 )
					continue;

				if( array_filter( $prefixes, static fn( string $prefix ): bool => str_starts_with( $key, $prefix ) ) === [] )
					continue;

				$values = \Nino\Text::values( $appData, dirname( $key, 2 ) )[$key] ?? [];
				$text = (string) ( $values[$locale] ?? $values[$native] ?? reset( $values ) ?: '' );

				if( $text !== '' )
					$out[$key] = mb_substr( $text, 0, 200, 'UTF-8' );
			}

			return $out;
		}

		/**
		 *	On how many templates of the site - the pages and the two frames - each of some keys is written: what the screen says of a text that more than one page reads. A key
		 *	of another place is always written with its slash in front, so that the count is a search for it in the files, which reads no markup and costs a file each
		 *
		 *	@param		array 		&$appData
		 *	@param		array			$keys					The keys of the texts of another place
		 *	@param		string		$locale
		 *
		 *	@return 	array											key => the number of templates, for the keys that are on two or more
		 */
		private static function _uses( array &$appData, array $keys, string $locale ): array {

			if( $keys === [] )
				return [];

			$templates = array_values( Store::frames( $appData ) );

			foreach( Pages::all( $appData, $locale ) as $page )
				$templates[] = (string) $page['template'];

			$count = array_fill_keys( $keys, 0 );

			foreach( array_unique( $templates ) as $template ) {

				$source = Store::named( $template ) === null && Store::side( $template ) === null ? null : \Nino\Filesystem::getFileContent( $appData, '/templates/'. $template. '.tpl', null );

				if( is_string( $source ) === false )
					continue;

				// The whole key: one that goes on - `/x/y/z/text` in `/x/y/z/textlong` - is another key
				foreach( $keys as $key )
					if( preg_match( '#(?<![a-z0-9_/-])'. preg_quote( $key, '#' ). '(?![a-z0-9_/-])#', $source ) === 1 )
						$count[$key]++;
			}

			return array_filter( $count, static fn( int $number ): bool => $number > 1 );
		}

		public static function apiPreview( array &$appData, array &$request ): void {

			$level = self::_gate( $appData, $request, \Nino\Modules\Builder::LEVEL_CONTENT );

			if( $level === null )
				return;

			$data = \Nino\Admin\Admin::postData();
			$opened = self::_open( $appData, $request );

			if( $opened === null )
				return;

			[ $template, $state, , $locale ] = $opened;
			$prepared = Store::prepare( $appData, $template, $state, $data['tree'] ?? null, $data['texts'] ?? [], $data['slots'] ?? [], $data['inserted'] ?? [], $level, $data['pictures'] ?? [], \Nino\Modules\Builder::sees( $appData ) );

			if( isset( $prepared['failure'] ) === true ) {
				self::_fail( $request, $prepared['failure'] );
				return;
			}

			$fills = [];

			// A text that is empty draws what the website would draw for it: the text of the next language that has one - the chain the fills of the kernel follow, the
			// native language first. Where no language has one, the key has no fill and the page draws nothing there
			$chain = array_diff( array_unique( array_merge( [ \Nino\Locales::getNativeLocale( $appData ) ], \Nino\Locales::getAvailableLocales( $appData ), \Nino\Locales::getTextLocales( $appData ) ) ), [ $locale ] );

			foreach( $prepared['texts'] as $key => $values ) {

				if( isset( $values[$locale] ) === false )
					continue;

				$text = trim( $values[$locale] ) !== '' ? $values[$locale] : '';

				foreach( $chain as $other )
					if( $text === '' && trim( (string) ( $values[$other] ?? '' ) ) !== '' )
						$text = $values[$other];

				if( $text !== '' )
					$fills[$key] = $text;
			}

			$draft = [ 'template' => $template, 'source' => $prepared['draft'], 'fills' => $fills, 'slots' => $prepared['shown'], 'locale' => $locale ];
			$token = \Nino\Preview::issue( $appData, \Nino\Modules\Builder::KIND, self::perm(), $draft, \Nino\Admin\Admin::postString( $data, 'token' ) );

			if( $token === '' ) {
				self::_fail( $request, [ 500, 'the preview could not be written', 'builder_preview', [], '' ] );
				return;
			}

			\Nino\Http::ok( $request, [
				'token'			=> $token,
				'query'			=> \Nino\Preview::QUERY. '='. $token,
				'ttl'				=> \Nino\Preview::TTL,
				'sources'		=> $prepared['sources'],
				'staged'		=> $prepared['staged'],
				'address'		=> self::_address( $appData, $template, $locale ),
				'findings'	=> $prepared['findings'],
			] + ( $level >= \Nino\Modules\Builder::LEVEL_BUILD ? [ 'variants' => Library::shown( $appData, $prepared['tree'], \Nino\Components::components( $appData ), Library::PAGE, \Nino\Modules\Builder::sees( $appData ) ) ] : [] ) );
		}

		public static function apiSave( array &$appData, array &$request ): void {

			$level = self::_gate( $appData, $request, \Nino\Modules\Builder::LEVEL_CONTENT );

			if( $level === null )
				return;

			$data = \Nino\Admin\Admin::postData();
			$opened = self::_open( $appData, $request );

			if( $opened === null )
				return;

			[ $template, $state ] = $opened;
			$prepared = Store::prepare( $appData, $template, $state, $data['tree'] ?? null, $data['texts'] ?? [], $data['slots'] ?? [], $data['inserted'] ?? [], $level, $data['pictures'] ?? [], \Nino\Modules\Builder::sees( $appData ) );

			if( isset( $prepared['failure'] ) === true ) {
				self::_fail( $request, $prepared['failure'] );
				return;
			}

			// A page that was changed since the one who asks opened it - by another tab, or in the panel of the texts - is not written over unless force says so
			if( ( $data['force'] ?? false ) !== true && ( is_string( $data['base'] ?? null ) === false || hash_equals( Store::stamp( $state ), $data['base'] ) === false ) ) {
				self::_fail( $request, self::_changed() );
				return;
			}

			self::_commit( $appData, $request, $template, $state, $prepared, $level );
		}

		/**
		 *	A draft that was prepared, written: what changed - the template, the words, the slots - is committed under the lock of the store, and the answer is what the screen needs
		 *	of the state that stands now; a draft that changes nothing is answered as saved and writes nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *	@param		string		$template
		 *	@param		array			$state				The state the draft was made against
		 *	@param		array			$prepared			Store::prepare()
		 *	@param		int				$level
		 *
		 *	@return 	void
		 */
		private static function _commit( array &$appData, array &$request, string $template, array $state, array $prepared, int $level ): void {

			$changes = Store::changes( $state, $prepared, $template );
			$target = [ 'source' => $prepared['source'], 'texts' => $state['texts'], 'slots' => array_replace( array_diff_key( $state['slots'], array_flip( $changes['dropSlots'] ) ), $prepared['slots'] ) ];

			// The words as they will stand: the old ones, the changed ones laid over them, the ones nothing reads taken away
			foreach( $changes['set'] as $key => $values )
				$target['texts'][$key] = $values + ( $state['texts'][$key] ?? [] );

			foreach( $changes['drop'] as $key )
				unset( $target['texts'][$key] );

			ksort( $target['texts'] );

			// A slot that the draft makes the way the state has it already - the same label, size and file - is no change: a choice that leaves the file, the words and the slots as they are writes
			// nothing and leaves the last state alone
			$slotsMade = array_filter( $prepared['slots'], static fn( mixed $slot, mixed $uri ): bool => ( $state['slots'][$uri] ?? null ) !== $slot, ARRAY_FILTER_USE_BOTH );

			if( $target['source'] === $state['source'] && $changes['set'] === [] && $changes['drop'] === [] && $changes['dropSlots'] === [] && $slotsMade === [] ) {
				\Nino\Http::ok( $request, [ 'saved' => true, 'changed' => false, 'stamp' => Store::stamp( $state ) ] + self::_after( $appData, $template, $level ) );
				return;
			}

			$failed = Store::commit( $appData, $template, $state, $target, $changes, $prepared['formats'], null, $prepared['files'], $level );

			if( $failed !== null ) {
				self::_fail( $request, self::_unsaved( $failed ) );
				return;
			}

			$now = Store::state( $appData, $template ) ?? $state;
			\Nino\Http::ok( $request, [ 'saved' => true, 'changed' => true, 'stamp' => Store::stamp( $now ), 'texts' => $now['texts'] ] + self::_after( $appData, $template, $level ) );
		}

		public static function apiRestore( array &$appData, array &$request ): void {

			$level = self::_gate( $appData, $request, \Nino\Modules\Builder::LEVEL_CONTENT );

			if( $level === null )
				return;

			$data = \Nino\Admin\Admin::postData();
			$opened = self::_open( $appData, $request );

			if( $opened === null )
				return;

			[ $template, $state, $nodes ] = $opened;
			$previous = Store::previous( $appData, $template );

			if( $previous === null ) {
				self::_fail( $request, [ 409, 'there is no last state yet', 'builder_nothing', [], '' ] );
				return;
			}

			if( ( $data['force'] ?? false ) !== true && ( is_string( $data['base'] ?? null ) === false || hash_equals( Store::stamp( $state ), $data['base'] ) === false ) ) {
				self::_fail( $request, self::_changed() );
				return;
			}

			$failure = self::_unback( $appData, $template, $state, $nodes, $previous, $level );

			if( $failure !== null ) {
				self::_fail( $request, $failure );
				return;
			}

			$target = [
				'source'	=> $previous['source'],
				'texts'		=> array_filter( $previous['texts'], static fn( mixed $key ): bool => is_string( $key ) === true && Tree::own( $key, $template ) === true, ARRAY_FILTER_USE_KEY ),
				'slots'		=> array_filter( $previous['slots'], static fn( mixed $uri ): bool => is_string( $uri ) === true && Tree::own( $uri, $template ) === true, ARRAY_FILTER_USE_KEY ),
			];

			$failed = Store::commit( $appData, $template, $state, $target, null, [], null, [], $level );

			if( $failed !== null ) {
				self::_fail( $request, self::_unsaved( $failed ) );
				return;
			}

			// A form of the header or the footer that the restored state names and the site has no more: the page says so at once - the website draws the standard one
			$gone = [];

			foreach( Tree::read( $appData, $target['source'] ) as $node )
				if( ( $choice = Tree::frameChoice( $node ) ) !== null && in_array( $choice[1], [ 'default', 'none' ], true ) === false && in_array( Store::FRAMES[$choice[0]]. '-'. $choice[1], Store::frames( $appData ), true ) === false )
					$gone[] = $choice[1];

			\Nino\Http::ok( $request, [ 'restored' => true, 'missingFrames' => array_values( array_unique( $gone ) ) ] + self::_after( $appData, $template, $level ) );
		}

		/**
		 *	Whether the last state of a page may be put back by an account of this step of permission, as a restore holds it - and what is against it where it may not
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$template
		 *	@param		array			$state				As Store::state() answers
		 *	@param		array			$nodes				The tree of the page as it is
		 *	@param		array			$previous			As Store::previous() answers, not null
		 *	@param		int				$level
		 *
		 *	@return 	array|null								The failure as _fail() takes it; null where the last state may be put back
		 */
		private static function _unback( array &$appData, string $template, array $state, array $nodes, array $previous, int $level ): ?array {

			// What the last state brings back is held to the rule of the step of the account, as a save of it would be: for the content the page as it is must be the
			// last state with its blocks moved, copied or left out - that is how it came to be -; for the design the last state is the tree that
			// is written, and pieces the account may not put in are not brought back, while a target it brings back is held to its form only, as the steps below hold it.
			// Only the words and the slots of the namespace of the page are written, whatever
			// the file of the last state says
			$registry = \Nino\Components::components( $appData );
			$back = Tree::read( $appData, $previous['source'] );

			// A last state that was kept by a save of this step or a lower one is that save taken back, and is the account's to swap: nobody is held to what they wrote
			// themselves. One that a higher step kept - or one that says no step, as every state of an earlier version does - is held to the rule of the account as a save would be
			$wrote = is_int( $previous['step'] ?? null ) === true ? $previous['step'] : PHP_INT_MAX;

			if( $level >= \Nino\Modules\Builder::LEVEL_DESIGN ) {

				$taken = Tree::taken( $nodes, $registry, array_merge( array_keys( $state['texts'] ), array_keys( $state['slots'] ) ) );
				$why = $level >= $wrote ? null : Tree::designed( $appData, $nodes, $back, $registry, $taken, [], true );
			}
			else {

				$taken = Tree::taken( $back, $registry, array_merge( array_keys( $previous['texts'] ), array_keys( $previous['slots'] ) ) );

				// The build puts back what it wrote itself - or the content did; the last state of a higher step is held to the page as the content holds it
				$why = $level >= \Nino\Modules\Builder::LEVEL_BUILD && $level >= $wrote ? null : Tree::refused( $back, $nodes, $registry );
			}

			if( $why !== null ) {

				return [ 403, 'the last state may not be put back: '. $why, 'builder_refused_'. $why, [], 'tree' ];
			}

			// A loop draws its elements for every visitor of the page: an account that may not read the elements (Tree::readsTypes()) brings back no loop of a type that the page as
			// it is does not loop as often, whichever step kept the last state - its own included, as a save of it names no type in a loop that is new. Measured: an admin took a loop
			// of an inner type off a page, and a designer without the door of the Elements panel put it back with a restore
			if( Tree::readsTypes( $appData ) === false ) {

				$stands = array_count_values( self::_looped( $nodes, $registry ) );

				foreach( array_count_values( self::_looped( $back, $registry ) ) as $type => $count )
					if( $count > ( $stands[$type] ?? 0 ) )
						return [ 403, 'the last state may not be put back: source', 'builder_refused_source', [], 'tree' ];
			}

			// What the last state brings back is held to the rule for where a link goes, as the block that is put in is: by the form of the target, not by whether the page is there -
			// a block of the catalogue brings page:/contact on a site that may have no such page (measured: Undo of a put in hero-full)
			$links = Tree::linksOk( $appData, $back, $registry, false );

			foreach( Tree::sources( $back, $registry, $template ) as $entry )
				if( $entry['kind'] === 'link' && Tree::own( $entry['key'], $template ) === true )
					foreach( (array) ( $previous['texts'][$entry['key']] ?? [] ) as $word )
						$links = $links === true && Tree::linkTarget( $appData, (string) $word, false ) === true;

			if( $links === false ) {
				return [ 403, 'the last state may not be put back: link', 'builder_refused_link', [], 'tree' ];
			}

			return null;
		}

		/**
		 *	The types of elements the loops of a tree show, once for each loop - a loop is a call that holds calls and has no source of its own, and its first word is its type
		 *	(as Tree reads the references of a tree); the type of example elements of the kernel is none of them
		 *
		 *	@param		array			$nodes
		 *	@param		array			$registry
		 *
		 *	@return 	array											[ '/services', ... ]
		 */
		private static function _looped( array $nodes, array $registry ): array {

			$types = [];

			foreach( $nodes as $node ) {

				if( isset( $node['n'] ) === false || isset( $registry[$node['n']] ) === false )
					continue;

				if( ( $registry[$node['n']]['children'] ?? '' ) === 'nodes' && ( $registry[$node['n']]['source'] ?? 'none' ) === 'none' && is_string( $node['s'] ?? null ) === true && $node['s'] !== '' && isset( \Nino\Elements::PLACEHOLDERS[$node['s']] ) === false )
					$types[] = $node['s'];

				if( is_array( $node['c'] ?? null ) === true )
					array_push( $types, ...self::_looped( $node['c'], $registry ) );
			}

			return $types;
		}

		/**
		 *	The code of what keeps this account from putting the last state of a page back, '' where nothing does or there is no last state: the screen leaves the button off and says why
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$template
		 *	@param		array			$state
		 *	@param		array			$nodes
		 *	@param		int				$level
		 *
		 *	@return 	string
		 */
		private static function _unbacked( array &$appData, string $template, array $state, array $nodes, int $level ): string {

			$previous = Store::previous( $appData, $template );

			return $previous === null ? '' : (string) ( self::_unback( $appData, $template, $state, $nodes, $previous, $level )[2] ?? '' );
		}

		public static function apiBlocks( array &$appData, array &$request ): void {

			if( self::_gate( $appData, $request, \Nino\Modules\Builder::LEVEL_BUILD ) === null )
				return;

			\Nino\Http::ok( $request, Library::all( $appData, Library::PAGE, \Nino\Modules\Builder::sees( $appData ) ) );
		}

		public static function apiBlock( array &$appData, array &$request ): void {

			$level = self::_gate( $appData, $request, \Nino\Modules\Builder::LEVEL_BUILD );

			if( $level === null )
				return;

			$data = \Nino\Admin\Admin::postData();
			$block = Library::block( $appData, \Nino\Admin\Admin::postString( $data, 'key' ), \Nino\Admin\Admin::postString( $data, 'variant' ), Library::PAGE );

			if( $block === null ) {
				self::_fail( $request, [ 404, 'there is no such block', 'builder_block', [], 'key' ] );
				return;
			}

			// A block that is left out of the choice, or a form of it, is not put in by an account that does not see what is hidden
			if( Library::offered( $appData, $block['key'], $block['variant'], \Nino\Modules\Builder::sees( $appData ) ) === false ) {
				self::_fail( $request, [ 403, 'the block is none that is offered', 'builder_block', [], 'key' ] );
				return;
			}

			// A person who designs gets the schemas of its components as well: the block is theirs to open at once
			if( $level >= \Nino\Modules\Builder::LEVEL_DESIGN )
				$block['schemas'] = Tree::schemas( $appData, $block['tree'], \Nino\Components::components( $appData ) );

			\Nino\Http::ok( $request, $block );
		}

		public static function apiTile( array &$appData, array &$request ): void {

			$level = self::_gate( $appData, $request, \Nino\Modules\Builder::LEVEL_BUILD );

			if( $level === null )
				return;

			self::_tile( $appData, $request, $level );
		}

		/**
		 *	The draft of a tile, held for the session, and where to ask for it: the answer of apiTile()
		 */
		private static function _tile( array &$appData, array &$request, int $level ): void {

			$data = \Nino\Admin\Admin::postData();
			$opened = self::_open( $appData, $request );

			if( $opened === null )
				return;

			[ $template, , , $locale ] = $opened;
			$host = self::_tileHost( $appData, $template, $locale );
			$tile = Library::tile( $appData, $host, \Nino\Admin\Admin::postString( $data, 'key' ), \Nino\Admin\Admin::postString( $data, 'variant' ), $locale, $level >= \Nino\Modules\Builder::LEVEL_BUILD, Library::PAGE );

			if( $tile === null ) {
				self::_fail( $request, [ 404, 'there is no such block', 'builder_block', [], 'key' ] );
				return;
			}

			if( Library::offered( $appData, \Nino\Admin\Admin::postString( $data, 'key' ), \Nino\Admin\Admin::postString( $data, 'variant' ), \Nino\Modules\Builder::sees( $appData ) ) === false ) {
				self::_fail( $request, [ 403, 'the block is none that is offered', 'builder_block', [], 'key' ] );
				return;
			}

			// The picture of a block is held for the right of this panel
			$token = \Nino\Preview::issue( $appData, Library::KIND, self::perm(), $tile, \Nino\Admin\Admin::postString( $data, 'token' ), Library::TILES );

			if( $token === '' ) {
				self::_fail( $request, [ 500, 'the preview could not be written', 'builder_preview', [], '' ] );
				return;
			}

			\Nino\Http::ok( $request, [ 'token' => $token, 'query' => \Nino\Preview::QUERY. '='. $token, 'ttl' => \Nino\Preview::TTL, 'address' => self::_address( $appData, $host, $locale ) ] );
		}

		/**
		 *	The template a tile is drawn under: the one of the page the dialog is on - and for the page of the status 404 the one of the first page that is answered, whose address the tile is
		 *	asked at. The kernel answers 404 for that page whatever it draws, and a browser reports every tile in it as a failed request (measured: one console error per tile); the draft
		 *	swaps the template, so the address and the template go together
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$template
		 *	@param		string		$locale
		 *
		 *	@return 	string
		 */
		private static function _tileHost( array &$appData, string $template, string $locale ): string {

			$pages = Pages::all( $appData, $locale );

			foreach( $pages as $entry )
				if( $entry['template'] === $template && $entry['locked'] === 'not-found' )
					foreach( $pages as $other )
						if( $other['locked'] !== 'not-found' )
							return $other['template'];

			return $template;
		}

		// Where a component stands in the dialog that offers them - the one place that says it, for the blocks, the frames and every other place a component is put in. It is the
		// dialog's own order and no group of the register: a part of a section, a part of a card, what is of a group of components, the loops, what a
		// feature brings under the name of the feature, and the rest as general
		private const array DIALOG = [
			'section-row'			=> 'section',
			'section-col'			=> 'section',
			'section-title'		=> 'section',
			'section-subtitle'	=> 'section',
			'card'						=> 'card',
			'card-title'			=> 'card',
			'card-subtitle'		=> 'card',
			'card-text'				=> 'card',
			'card-image'			=> 'card',
			'text'						=> 'general',
			'button'					=> 'general',
			'image'						=> 'general',
			'logo'						=> 'general',
			'spacer'					=> 'general',
			'scroll-hint'			=> 'general',
			'button-group'		=> 'groups',
			'tabs'						=> 'groups',
			'accordion'				=> 'groups',
			'collection-filter'	=> 'loops',
		];

		// The order of the tiles in a part of the dialog, the common ones first: this is the one place that says it, as DIALOG says the parts. What is not named stands behind them
		// in the order the register has it, and the filter, which holds loops and is none, is the last of the loops
		private const array DIALOG_ORDER = [ 'section-title', 'section-subtitle', 'section-row', 'section-col', 'card', 'card-title', 'card-subtitle', 'card-text', 'card-image', 'text', 'button', 'image', 'logo', 'spacer', 'scroll-hint', 'html', 'table', 'table-row', 'table-cell', 'button-group', 'tabs', 'accordion', 'collection', 'collection-list', 'collection-filter' ];

		// The place at the top of a page, the one the register calls 'page' in the "in" of a component: a place, not the side of a block
		private const string TOP = 'page';

		/**
		 *	The places that are the frames' own: the top of a page, the roots of a header and of a footer - by the side their schema says (\Nino\Blocks::wraps()) - the places those open
		 *	to everything below them (their 'deep'), and every component that is put in them and in nothing else of the register: the parts they hold. A component that stands
		 *	only at these places is the frames' and no choice anywhere else
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$registry
		 *
		 *	@return 	array											[ the places, the roots of a header and of a footer ]
		 */
		private static function _framePlaces( array &$appData, array $registry ): array {

			$roots = array_keys( array_filter( \Nino\Blocks::wraps( $appData ), static fn( string $side ): bool => $side !== Library::PAGE ) );
			$own = $roots;

			foreach( $roots as $root )
				foreach( (array) ( $registry[$root]['deep'] ?? [] ) as $word )
					$own[] = (string) $word;

			do {

				$grew = false;

				foreach( $registry as $name => $schema ) {

					$in = array_map( 'strval', (array) ( $schema['in'] ?? [] ) );

					if( in_array( (string) $name, $own, true ) === false && array_intersect( $in, $own ) !== [] && array_diff( $in, $own, [ self::TOP ] ) === [] ) {
						$own[] = (string) $name;
						$grew = true;
					}
				}
			}
			while( $grew === true );

			return [ array_merge( [ self::TOP ], $own ), $roots ];
		}

		/**
		 *	The part of the dialog a component is in
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$name					The component
		 *	@param		bool			$loop					Whether it is a loop
		 *
		 *	@return 	array											'section' (section, card, general, features, groups or loops), 'feature' (the key of the feature, for features), 'featureLabel' (its name)
		 */
		public static function dialogGroup( array &$appData, string $name, bool $loop ): array {

			$owner = $appData[\Nino\Components::OWNERS]['names'][$name] ?? null;
			$feature = is_string( $owner ) === true && $owner !== 'basis' ? $owner : null;
			$section = self::DIALOG[$name] ?? ( $loop === true ? 'loops' : ( $feature !== null ? 'features' : 'general' ) );

			// A feature is told by its name where it brings a component of its own: the loops are the loops whoever brings them
			$manifest = $feature === null || $section !== 'features' ? null : \Nino\Features::get( $appData, $feature );

			return [ 'section' => $section, 'feature' => $section === 'features' ? $feature : null, 'featureLabel' => $manifest === null ? null : ( $manifest['name'] ?? $feature ) ];
		}

		/**
		 *	What the register offers at a place of a tree: each component that may stand there, as the call it would be, with the schemas of them - the answer of the action
		 *	"offer", for any panel that edits a tree with the code of the Builder. The call of html is offered to no step
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$nodes				The tree
		 *	@param		string		$at						The place of the container, 'a.b.c'
		 *
		 *	@return 	array|null								'offers', 'blank', 'schemas', 'container' - null where the register has no place for a component there
		 */
		public static function offered( array &$appData, array $nodes, string $at ): ?array {

			$registry = \Nino\Components::components( $appData );
			$route = Tree::route( $nodes, $at );
			$container = Tree::at( $nodes, $at );

			if( $route === null || $container === null || isset( $registry[$route[count( $route ) - 1]]['offers'] ) === false )
				return null;

			$groups = \Nino\Components::groups( $appData );
			$entries = [];
			$names = [];
			$offered = \Nino\Components::offer( $appData, $route, (array) ( $container['c'] ?? [] ) );

			// What the register has that this place does not take is in the dialog as well, grey and with its reason: the person sees what there is, and why not here. The
			// frames' own parts, what stands at the top of a page - a section - and what a feature offers only at the places of the frames - the menu in a column of a header
			// or a footer - are no choice of any place outside the frames, inside a block or a page; within a header or a footer they are grey where they do not fit
			[ $framePlaces, $frameRoots ] = self::_framePlaces( $appData, $registry );
			$inFrame = array_intersect( $frameRoots, $route ) !== [];

			foreach( $registry as $name => $schema )
				if( isset( $offered[$name] ) === false && in_array( (string) ( $schema['group'] ?? '' ), [ 'header', 'footer' ], true ) === false && ( $schema['in'] ?? [] ) !== [ self::TOP ] && ( $inFrame === true || ( $schema['in'] ?? [] ) === [] || array_diff( (array) $schema['in'], $framePlaces ) !== [] ) && ( $schema['markup'] ?? false ) !== true )
					$offered[$name] = 'place';

			$schemas = Tree::schemas( $appData, [], $registry, array_map( 'strval', array_keys( $offered ) ) );

			foreach( $offered as $name => $answer ) {

				// The call of html is for nobody to write: it is not offered, not even grey
				if( $answer === \Nino\Components::CODE_HTML )
					continue;

				$schema = $registry[$name];
				$names[] = (string) $name;
				$entries[] = [
					'name'				=> (string) $name,
					'label'				=> $schema['label'],
					'icon'				=> (string) ( $schema['icon'] ?? '' ),
					'group'				=> (string) ( $schema['group'] ?? '' ),
					'groupLabel'	=> $groups[$schema['group'] ?? '']['label'] ?? null,
				] + self::dialogGroup( $appData, (string) $name, $schemas[$name]['loop'] ?? false ) + [
					'ok'					=> $answer === true,
					'why'					=> $answer === true ? '' : (string) $answer,
					'node'				=> [ 'n' => (string) $name, 's' => '', 'a' => [], 'c' => isset( $schema['offers'] ) === true ? [] : null ],
				];
			}

			// The tiles of a part stand in the order of DIALOG_ORDER, and a tile that is named like another says what it is a part of
			$rank = static function( string $name ) use ( $entries ): int {

				$at = array_search( $name, self::DIALOG_ORDER, true );

				return $at === false ? 1000 + (int) array_search( $name, array_column( $entries, 'name' ), true ) : (int) $at;
			};
			usort( $entries, static fn( array $one, array $other ): int => $rank( $one['name'] ) <=> $rank( $other['name'] ) );

			// Of two tiles with one name the one a feature brings says what it is a part of; where no feature is in it, both do
			$named = $entries;

			foreach( $named as $index => $entry ) {

				$same = array_filter( $named, static fn( array $other ): bool => $other['name'] !== $entry['name'] && $other['label'] == $entry['label'] );
				$mine = ( $appData[\Nino\Components::OWNERS]['names'][$entry['name']] ?? 'basis' ) !== 'basis';
				$theirs = array_filter( $same, static fn( array $other ): bool => ( $appData[\Nino\Components::OWNERS]['names'][$other['name']] ?? 'basis' ) !== 'basis' );

				if( $same === [] || ( $mine === false && $theirs !== [] ) )
					continue;

				$parent = null;

				foreach( (array) ( $registry[$entry['name']]['in'] ?? [] ) as $above )
					if( isset( $registry[$above] ) === true ) {
						$parent = $registry[$above]['label'];
						break;
					}

				if( is_array( $parent ) === true && is_array( $entry['label'] ) === true )
					foreach( $entry['label'] as $locale => $text )
						$entries[$index]['label'][$locale] = $text. ' ('. ( $parent[$locale] ?? reset( $parent ) ). ')';
			}

			// What stands between two calls at this depth, as the kernel writes a template: the blanks of a new call come from there
			$call = [ 'n' => 'spacer', 's' => '', 'a' => [], 'c' => null ];
			$laid = \Nino\Markup::layout( [ $call, $call ], count( $route ) );

			return [ 'offers' => $entries, 'blank' => (string) ( $laid[1]['t'] ?? "\n" ), 'schemas' => $schemas, 'container' => $route[count( $route ) - 1] ];
		}

		/**
		 *	The variant of a block of the page: the one who builds names the place of the block in the draft and the name of a variant, '' for the template block.tpl. The block and the
		 *	variant it has are those its root carries as marks - the request names neither -, and the answer is the root of the same block in the template of the new variant: its tree
		 *	under the id the root has, with the marks. What the draft holds under the root is replaced; the words and the pictures that both templates read stay, the answer says which ones the new
		 *	template brings, and which ones it does not read and are lost, so that the screen can ask before it changes the draft. Nothing is written here: the draft that comes of it is held to the
		 *	rule of a draft like any other
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *
		 *	@return 	void
		 */
		public static function apiVariant( array &$appData, array &$request ): void {

			$level = self::_gate( $appData, $request, \Nino\Modules\Builder::LEVEL_BUILD );

			if( $level === null )
				return;

			$data = \Nino\Admin\Admin::postData();
			$opened = self::_open( $appData, $request );

			if( $opened === null )
				return;

			[ $template, $state, , $locale ] = $opened;
			$canonical = Tree::canonical( $appData, $data['tree'] ?? null );
			$at = \Nino\Admin\Admin::postString( $data, 'at' );
			$name = \Nino\Admin\Admin::postString( $data, 'name' );
			$registry = \Nino\Components::components( $appData );

			if( $canonical === null || preg_match( '/^(?:0|[1-9]\d{0,5})$/D', $at ) !== 1 || isset( $canonical[1][(int) $at]['n'] ) === false ) {
				self::_fail( $request, [ 400, 'there is no block there', 'builder_place', [], 'at' ] );
				return;
			}

			$node = $canonical[1][(int) $at];
			$made = Library::variant( $appData, $node, $registry, $name, Library::PAGE, \Nino\Modules\Builder::sees( $appData ) );

			if( is_string( $made ) === true ) {
				self::_fail( $request, [ 403, $made === 'variant' ? 'the block has no such variant' : ( $made === 'gone' ? 'the block is not in this project' : 'the block has no marks' ), 'builder_variant'. ( $made === 'variant' ? '' : '_'. $made ), [], 'name' ] );
				return;
			}

			$block = $made['block'];
			$id = (string) $made['node']['a'][Tree::idAttribute( $registry[$made['node']['n']] )];
			$claim = $block['key']. ( $name === '' ? '' : '/'. $name );
			$tree = $canonical[1];
			$tree[(int) $at] = $made['node'];
			$inserted = is_array( $data['inserted'] ?? null ) === true ? $data['inserted'] : [];
			$inserted[$id] = $claim;

			// The draft that comes of it is a draft like any other: held to the rule of the step, and nothing of it is written here
			$prepared = Store::prepare( $appData, $template, $state, $tree, $data['texts'] ?? [], $data['slots'] ?? [], $inserted, $level, $data['pictures'] ?? [], \Nino\Modules\Builder::sees( $appData ) );

			if( isset( $prepared['failure'] ) === true ) {
				self::_fail( $request, $prepared['failure'] );
				return;
			}

			// What the old root read and the new one reads, by key: the same key is the same word or picture, whatever the template
			$kinds = static function( array $root ) use ( $registry, $template ): array {

				$keys = [];

				foreach( Tree::sources( [ $root ], $registry, $template ) as $entry )
					if( $entry['key'] !== '' && Tree::own( $entry['key'], $template ) === true && in_array( $entry['kind'], [ 'text', 'link', 'image' ], true ) === true )
						$keys[$entry['key']] ??= [ 'kind' => $entry['kind'] === 'image' ? 'image' : 'text', 'component' => $entry['name'] ];

				return $keys;
			};
			$was = $kinds( $node );
			$now = $kinds( $made['node'] );
			$words = is_array( $data['texts'] ?? null ) === true ? $data['texts'] : [];
			$pictured = array_merge( is_array( $data['pictures'] ?? null ) === true ? array_keys( $data['pictures'] ) : [], array_keys( $state['slots'] ) );
			$lost = [];

			// What stands under the root that the template of its variant does not have - a call put in by hand or by the one who designs, an attribute changed - goes with the switch;
			// both are laid out the same way first, so that a root that is only indented otherwise is its template
			$marks = Tree::marks( $node );
			$stock = $marks === null ? null : Library::block( $appData, $marks['block'], $marks['variant'], Library::PAGE );

			if( is_array( $stock['tree'][0] ?? null ) === true && Tree::likeBlock( Tree::strip( \Nino\Markup::layout( [ $node ], 0 ) )[0] ?? $node, $stock['tree'][0], $registry ) === false )
				$lost[] = [ 'kind' => 'layout', 'key' => '', 'component' => (string) $node['n'], 'label' => '' ];

			foreach( array_diff_key( $was, $now ) as $key => $entry ) {

				if( $entry['kind'] === 'image' ) {
					if( in_array( $key, $pictured, true ) === true )
						$lost[] = [ 'kind' => 'image', 'key' => $key, 'component' => $entry['component'], 'label' => (string) ( $state['slots'][$key]['label'] ?? $data['pictures'][$key]['label'] ?? '' ) ];

					continue;
				}

				$said = array_filter( array_merge( (array) ( $state['texts'][$key] ?? [] ), is_array( $words[$key] ?? null ) === true ? $words[$key] : [] ), static fn( mixed $text ): bool => is_string( $text ) === true && trim( $text ) !== '' );

				if( $said !== [] )
					$lost[] = [ 'kind' => 'text', 'key' => $key, 'component' => $entry['component'], 'label' => mb_substr( trim( strip_tags( (string) ( $said[$locale] ?? reset( $said ) ) ) ), 0, 60 ) ];
			}

			// What the new template reads that the old one did not: the words of the block in every language of the site, and the places for its pictures
			$native = \Nino\Locales::getNativeLocale( $appData );
			$added = [];
			$places = [];

			foreach( Library::places( $block, $id, $template ) as $place ) {

				if( isset( $was[$place['key']] ) === true )
					continue;

				if( $place['kind'] === 'image' ) {

					if( isset( $block['images'][$place['name']] ) === true )
						$places[$place['key']] = [ 'label' => $block['images'][$place['name']]['label'], 'width' => $block['images'][$place['name']]['width'], 'height' => $block['images'][$place['name']]['height'] ];

					continue;
				}

				foreach( \Nino\Locales::getTextLocales( $appData ) as $code ) {

					$text = $block['texts'][$code][$place['name']] ?? ( $code === $native ? ( $block['texts'][\Nino\Blocks::FALLBACK][$place['name']] ?? null ) : null );

					if( is_string( $text ) === true )
						$added[$place['key']][$code] = $text;
				}
			}

			\Nino\Http::ok( $request, [
				'node'			=> $made['node'],
				'key'				=> $block['key'],
				'variant'		=> $name,
				'claim'			=> $claim,
				'texts'			=> $added,
				'pictures'	=> $places,
				'lost'			=> $lost,
				'known'			=> $block['known'],
				'schemas'		=> Tree::schemas( $appData, [ $made['node'] ], $registry ),
			] );
		}

		/**
		 *	Where the blocks of the site are used: for each block and variant the page templates and the templates of a header or a footer that carry its marks, and the last state of
		 *	each (see Library::uses()). The door is the one of the list of the blocks
		 */
		public static function apiBlockUses( array &$appData, array &$request ): void {

			if( self::_gate( $appData, $request, \Nino\Modules\Builder::LEVEL_BUILD ) === null )
				return;

			\Nino\Http::ok( $request, [ 'uses' => Library::uses( $appData ) ] );
		}

		public static function apiKeys( array &$appData, array &$request ): void {

			if( self::_gate( $appData, $request, \Nino\Modules\Builder::LEVEL_DESIGN ) === null )
				return;

			$data = \Nino\Admin\Admin::postData();
			$query = mb_strtolower( trim( mb_substr( \Nino\Admin\Admin::postString( $data, 'query' ), 0, 80 ) ) );
			$locale = self::_locale( $appData, $request );

			if( $locale === null )
				return;

			$template = \Nino\Admin\Admin::postString( $data, 'template' );
			$prefix = Store::named( $template ) === null ? '/' : '/template/'. $template. '/';
			$found = [];

			if( $template !== '' && Store::named( $template ) === null ) {
				self::_fail( $request, [ 404, 'there is no such page', 'builder_unknown', [ Store::shown( $template ) ], 'template' ] );
				return;
			}

			// The fields of the elements of a type, for the source that is a field of the element of a loop
			if( \Nino\Admin\Admin::postString( $data, 'kind' ) === 'fields' ) {

				\Nino\Http::ok( $request, self::fieldsOf( $appData, \Nino\Admin\Admin::postString( $data, 'type' ), $locale ) );
				return;
			}

			// What a loop may show: the types of elements the project has, with their titles - the example type of the kernel is none of them
			if( \Nino\Admin\Admin::postString( $data, 'kind' ) === 'types' ) {

				\Nino\Http::ok( $request, [ 'types' => self::typesOf( $appData ) ] );
				return;
			}

			$places = [];

			foreach( \Nino\Pages::all( $appData ) as $page ) {

				$places[(string) $page['template']] = (string) ( $page['names'][$locale] ?? '' ) !== '' ? (string) $page['names'][$locale] : (string) $page['template'];
				$places[(string) $page['uri']] = $places[(string) $page['template']];
			}

			if( \Nino\Admin\Admin::postString( $data, 'kind' ) === 'image' ) {

				foreach( \Nino\Images::getSlots( $appData ) as $uri => $slot ) {

					$label = is_array( $slot ) === true ? (string) ( $slot['label'] ?? $uri ) : '';

					if( is_string( $uri ) === false || $label === '' || ( $query !== '' && str_contains( mb_strtolower( $label. ' '. $uri ), $query ) === false ) )
						continue;

					$found[] = [ 'key' => $uri, 'name' => $label, 'text' => '', 'own' => str_starts_with( $uri, $prefix ), 'url' => is_string( $slot['filename'] ?? null ) === true && $slot['filename'] !== '' ? \Nino\Images::getUrl( $appData, $slot['filename'] ) : '' ];
				}
			}
			else {

				// The texts of the store: the keys with the words each has, those of the page first
				$all = self::textKeys( $appData, $locale, $query, $prefix, $places );

				\Nino\Http::ok( $request, $all );
				return;
			}

			// What belongs to the page stands first
			usort( $found, static fn( array $a, array $b ): int => [ $b['own'], $a['key'] ] <=> [ $a['own'], $b['key'] ] );

			\Nino\Http::ok( $request, [ 'entries' => array_slice( $found, 0, self::KEYS ), 'more' => count( $found ) > self::KEYS ] );
		}

		/**
		 *	The texts of the store for a person who looks for one: each key with its words in the language - the first language that has one else - and where it belongs, those below the
		 *	prefix first, the keys that hold words only. The editor of the blocks of the theme looks for the texts a block reads with it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$locale
		 *	@param		string		$query				Lower case; part of the key or of the words
		 *	@param		string		$prefix				The keys below it stand first
		 *	@param		array|null	$places				template or Element-URI of a page => its name; null for the pages of the site
		 *
		 *	@return 	array											'entries' (at most KEYS), 'more'
		 */
		public static function textKeys( array &$appData, string $locale, string $query, string $prefix = '/', ?array $places = null, ?callable $accept = null ): array {

			if( $places === null ) {

				$places = [];

				foreach( \Nino\Pages::all( $appData ) as $page ) {

					$places[(string) $page['template']] = (string) ( $page['names'][$locale] ?? '' ) !== '' ? (string) $page['names'][$locale] : (string) $page['template'];
					$places[(string) $page['uri']] = $places[(string) $page['template']];
				}
			}

			$found = [];

			foreach( \Nino\Text::entries( $appData, false ) as $entry ) {

				$all = array_filter( array_map( static fn( string $text ): string => trim( (string) preg_replace( '/\s+/', ' ', html_entity_decode( strip_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ), $entry['values'] ), static fn( string $text ): bool => $text !== '' );

				if( $all === [] || ( $query !== '' && str_contains( mb_strtolower( $entry['key']. ' '. implode( ' ', $all ) ), $query ) === false ) || ( $accept !== null && $accept( $entry['key'] ) === false ) )
					continue;

				$found[] = [ 'key' => $entry['key'], 'name' => substr( $entry['key'], (int) strrpos( $entry['key'], '/' ) + 1 ), 'text' => mb_substr( $all[$locale] ?? $all['*'] ?? reset( $all ), 0, 120 ), 'own' => str_starts_with( $entry['key'], $prefix ), 'withheld' => self::_withheld( $entry['key'] ) ] + self::_area( $entry['key'], $places );
			}

			usort( $found, static fn( array $a, array $b ): int => [ $b['own'], $a['key'] ] <=> [ $a['own'], $b['key'] ] );

			return [ 'entries' => array_slice( $found, 0, self::KEYS ), 'more' => count( $found ) > self::KEYS ];
		}

		/**
		 *	Whether the kernel keeps a text out of the lists it offers texts in - the textfills: a key of the project that is no company, website or legal text, the mailbox the forms deliver to among
		 *	them. A block may read it all the same; the list says so. The texts of the pages are the pages' own
		 *
		 *	@param		string		$key
		 *
		 *	@return 	bool
		 */
		private static function _withheld( string $key ): bool {

			if( str_starts_with( $key, '/template/' ) === true )
				return false;

			foreach( \Nino\Text::FILL_FORMS['textfill']['prefixes'] as $prefix )
				if( str_starts_with( $key, $prefix ) === true )
					return false;

			return true;
		}

		/**
		 *	Where a text of the project belongs, for a person: the part of the project it is of, or the page - with its name - it is the words of
		 *
		 *	@param		string		$key
		 *	@param		array			$places				template or Element-URI of a page => its name
		 *
		 *	@return 	array											[ 'area' => company, website, mail, project, common, page, feature or other, 'of' => the name of the page or the key of the feature, '' for none ]
		 */
		private static function _area( string $key, array $places ): array {

			$parts = explode( '/', $key );

			if( ( $parts[1] ?? '' ) === 'project' )
				return [ 'area' => in_array( $parts[2] ?? '', [ 'company', 'website', 'mail' ], true ) === true ? $parts[2] : 'project', 'of' => '' ];

			if( ( $parts[1] ?? '' ) === 'template' )
				return ( $parts[2] ?? '' ) === 'common' ? [ 'area' => 'common', 'of' => '' ] : [ 'area' => 'page', 'of' => $places[$parts[2] ?? ''] ?? (string) ( $parts[2] ?? '' ) ];

			if( ( $parts[1] ?? '' ) === '_nino' && ( $parts[2] ?? '' ) === 'webpage' )
				return [ 'area' => 'page', 'of' => $places['/'. ( $parts[3] ?? '' )] ?? (string) ( $parts[3] ?? '' ) ];

			return ( $parts[1] ?? '' ) === 'feature' ? [ 'area' => 'feature', 'of' => (string) ( $parts[2] ?? '' ) ] : [ 'area' => 'other', 'of' => '' ];
		}

		public static function apiUpload( array &$appData, array &$request ): void {

			$level = self::_gate( $appData, $request, \Nino\Modules\Builder::LEVEL_CONTENT );

			if( $level === null )
				return;

			$data = \Nino\Admin\Admin::postData();
			$opened = self::_open( $appData, $request );

			if( $opened === null )
				return;

			[ $template, $state ] = $opened;
			$uri = \Nino\Admin\Admin::postString( $data, 'uri' );
			$slot = $state['slots'][$uri] ?? [];
			$width = (int) ( $slot['width'] ?? $data['width'] ?? 0 );
			$height = (int) ( $slot['height'] ?? $data['height'] ?? 0 );

			if( Tree::own( $uri, $template ) === false || \Nino\Images::isSlotUri( $uri ) === false || $width < 1 || $height < 1 || $width > Pictures::MAX_SIDE || $height > Pictures::MAX_SIDE ) {
				self::_fail( $request, [ 403, 'the picture is not one of the page', 'builder_picture', [], 'uri' ] );
				return;
			}

			$failure = \Nino\Admin\Admin::uploadError( $_FILES['file'] ?? null );

			if( $failure !== null ) {
				\Nino\Http::fail( $request, $failure['status'], $failure['error'], $failure['code'], $failure['params'] );
				return;
			}

			$bytes = is_string( $_FILES['file']['tmp_name'] ?? null ) === true ? file_get_contents( $_FILES['file']['tmp_name'] ) : false;

			if( $bytes === false ) {
				\Nino\Http::fail( $request, 500, 'could not read upload', 'upload_server' );
				return;
			}

			$rejection = \Nino\Images::reject( $bytes );

			if( $rejection !== null ) {
				\Nino\Http::fail( $request, 400, 'the image was refused: '. $rejection['code'], $rejection['code'], $rejection['params'] );
				return;
			}

			// Whatever was uploaded for a draft that nobody saved, and is older than a day, goes before another is made
			Pictures::sweep( $appData, $template );

			$file = Pictures::stage( $appData, $uri, $bytes, $width, $height );

			if( $file === false ) {
				\Nino\Http::fail( $request, 400, 'the image could not be processed', 'image_unreadable' );
				return;
			}

			$shown = \Nino\Images::size( $bytes );

			\Nino\Http::ok( $request, [ 'file' => $file, 'url' => \Nino\Images::getUrl( $appData, $file ), 'belowTarget' => $shown !== false && ( $shown['width'] < $width || $shown['height'] < $height ) ] );
		}

		public static function apiUnstage( array &$appData, array &$request ): void {

			$level = self::_gate( $appData, $request, \Nino\Modules\Builder::LEVEL_CONTENT );

			if( $level === null )
				return;

			$data = \Nino\Admin\Admin::postData();
			$opened = self::_open( $appData, $request );

			if( $opened === null )
				return;

			$files = is_array( $data['files'] ?? null ) === true ? array_slice( array_values( array_filter( $data['files'], 'is_string' ) ), 0, 40 ) : [];

			\Nino\Http::ok( $request, [ 'removed' => Pictures::sweep( $appData, $opened[0], $files ) ] );
		}

		/**
		 *	A block of a page kept as a block of the project: the hook KEEP is called with the request, and whoever answers it - the one that holds the right to keep a
		 *	block, checks the names and the key and writes the block with adopt() - gives the answer of the request. The door of this panel is asked here; the page is read by adopt()
		 *	with the step it needs. Where nobody answers there is no way to keep a block, and the request is told so
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *
		 *	@return 	void
		 */
		public static function apiKeep( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$event = [ 'check' => false, 'data' => $data, 'request' => $request, 'answered' => false ];

			foreach( \Nino\Callbacks::registered( $appData, \Nino\Modules\Builder::KEEP ) as $callback ) {

				$answer = \Nino\Modules\Builder::listen( $appData, $callback, $event );

				if( ( $answer['answered'] ?? false ) === true && is_array( $answer['request']['/nino/http/response'] ?? null ) === true ) {
					$request['/nino/http/response'] = $answer['request']['/nino/http/response'];
					return;
				}
			}

			self::_fail( $request, [ 404, 'nothing here keeps a block', 'builder_keep_none', [], '' ] );
		}

		/**
		 *	A block of the page as a block of the project: private/blocks/<key>/, only if the kernel takes it as one - the page is not changed. It
		 *	is what the listener of KEEP calls to write the block, once it has asked what is its own to ask; this panel asks for its own door and step as well: the step of the content;
		 *	whether a link may name a page the site has not yet is not for a request to say
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *
		 *	@return 	void
		 */
		public static function adopt( array &$appData, array &$request ): void {

			// The page is read by the door and the step of this panel, as every action on a page does: the right of the listener alone opens no page
			$level = self::_gate( $appData, $request, \Nino\Modules\Builder::LEVEL_CONTENT );

			if( $level === null )
				return;

			$data = \Nino\Admin\Admin::postData();
			unset( $data['lenient'] );
			$opened = self::_open( $appData, $request );

			if( $opened === null )
				return;

			$canonical = Tree::canonical( $appData, $data['tree'] ?? null );

			if( $canonical === null ) {
				self::_fail( $request, [ 400, 'the tree is none the Builder takes', 'builder_tree', [], 'tree' ] );
				return;
			}

			$made = Custom::save( $appData, $opened[0], $opened[1], $canonical[1], $data );

			if( isset( $made['failure'] ) === true ) {
				self::_fail( $request, $made['failure'] );
				return;
			}

			\Nino\Http::ok( $request, $made );
		}

		/**
		 *	The door of the actions that put the pictures of a block of the project aside: the door of this panel and the step of the design, and what was put aside and is old is let go of
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *
		 *	@return 	bool
		 */
		private static function _gatePicture( array &$appData, array &$request ): bool {

			if( self::_gate( $appData, $request, \Nino\Modules\Builder::LEVEL_DESIGN ) === null )
				return false;

			Staged::sweep( $appData );

			return true;
		}

		/**
		 *	The key of a block that a request puts pictures aside for: a key of the form of a key - no path, no capital, no null byte - that the kernel lists with the origin 'project' or
		 *	'theme' (the working theme's block, which the lab of the theme works on), or that it does not list at all - a block that is in the making. A block a feature brings is never
		 *	one of them. Anything else is refused with its answer
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *
		 *	@return 	string|null								null after the answer
		 */
		private static function _project( array &$appData, array &$request ): ?string {

			$key = \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'key' );
			$known = strlen( $key ) <= \Nino\Components::NAME_LENGTH && preg_match( \Nino\Components::NAME, $key ) === 1;
			$listed = $known === true ? ( \Nino\Blocks::all( $appData )[$key] ?? null ) : null;

			// A key the kernel does not list is a block in the making; a listed one has to be the project's or the working theme's
			if( $known === false || ( $listed !== null && in_array( $listed['origin'] ?? '', [ 'project', 'theme' ], true ) === false ) ) {
				self::_fail( $request, [ 404, 'there is no such block of the project', 'builder_stage_unknown', [], 'key' ] );
				return null;
			}

			return $key;
		}

		/**
		 *	A picture for the place of a block of the project: the file is looked at as the kernel looks at a picture, and a raster picture is written anew by the kernel - nothing that was
		 *	appended to it, no foreign data of it is kept - a svg is cleaned, and any other kind is refused here and not when the block is saved. It is kept apart, for this session and
		 *	this block, until the block is saved (see Staged). Nothing of the block is written; the answer is the name the save asks for
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *
		 *	@return 	void
		 */
		public static function apiPicture( array &$appData, array &$request ): void {

			if( self::_gatePicture( $appData, $request ) === false )
				return;

			$key = self::_project( $appData, $request );

			if( $key === null )
				return;

			$failure = \Nino\Admin\Admin::uploadError( $_FILES['file'] ?? null );

			if( $failure !== null ) {
				\Nino\Http::fail( $request, $failure['status'], $failure['error'], $failure['code'], $failure['params'] );
				return;
			}

			$bytes = is_string( $_FILES['file']['tmp_name'] ?? null ) === true ? file_get_contents( $_FILES['file']['tmp_name'] ) : false;

			if( $bytes === false ) {
				\Nino\Http::fail( $request, 500, 'could not read upload', 'upload_server' );
				return;
			}

			if( $bytes === '' ) {
				self::_fail( $request, [ 400, 'the file is empty', 'builder_stage_empty', [], '' ] );
				return;
			}

			if( str_starts_with( ltrim( $bytes ), '<' ) === true ) {

				$bytes = \Nino\Images::cleanSvg( $bytes );

				if( $bytes === null ) {
					\Nino\Http::fail( $request, 400, 'the image was refused: svg', 'image_unreadable' );
					return;
				}

				$kind = 'svg';
			}
			else {

				$rejection = \Nino\Images::reject( $bytes );

				if( $rejection !== null ) {
					\Nino\Http::fail( $request, 400, 'the image was refused: '. $rejection['code'], $rejection['code'], $rejection['params'] );
					return;
				}

				$size = \Nino\Images::size( $bytes );

				// A block carries a png, a jpeg, a webp or a svg: another kind - a gif - is told so at once
				if( $size === false || in_array( $size['type'], [ IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP ], true ) === false ) {
					self::_fail( $request, [ 400, 'a block takes no picture of that kind', 'builder_stage_type', [], '' ] );
					return;
				}

				// Written anew by the kernel, as every picture it is given is: the whole picture, upright, never larger than it was
				$made = \Nino\Images::fit( $appData, $bytes, Pictures::MAX_SIDE, Pictures::MAX_SIDE, 'builder-picture/'. bin2hex( random_bytes( 8 ) ) );
				$remade = $made === false ? false : \Nino\Images::read( $appData, $made );

				if( $made !== false )
					\Nino\Images::delete( $appData, $made );

				// fit() makes the folder it writes into and the file only passes through it: the folder is not left behind empty (rmdir takes nothing that has a file in it)
				@rmdir( \Nino\Filesystem::path( $appData, '/images/builder-picture' ) );

				if( $remade === false || $remade === '' ) {
					\Nino\Http::fail( $request, 400, 'the image could not be processed', 'image_unreadable' );
					return;
				}

				$bytes = $remade;
				$kind = str_starts_with( $bytes, "\x89PNG" ) === true ? 'png' : ( str_starts_with( $bytes, 'RIFF' ) === true ? 'webp' : 'jpg' );
			}

			$token = Staged::put( $appData, $key, $bytes, $kind );

			if( $token === null ) {
				self::_fail( $request, [ 500, 'could not keep the picture', 'builder_stage_write', [], '' ] );
				return;
			}

			\Nino\Http::ok( $request, [ 'file' => $token, 'type' => $kind ] );
		}

		/**
		 *	The picture that was put aside, for the preview of the editor: the bytes of the file as an address of data, to the session that put it aside and for the block it was for - no
		 *	address of the site is made for it, and nothing is written
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *
		 *	@return 	void
		 */
		public static function apiPictureShow( array &$appData, array &$request ): void {

			if( self::_gatePicture( $appData, $request ) === false )
				return;

			$key = self::_project( $appData, $request );

			if( $key === null )
				return;

			$token = \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'file' );

			if( preg_match( Staged::TOKEN, $token ) !== 1 ) {
				self::_fail( $request, [ 400, 'the picture of the place is none', 'builder_stage_file', [], 'own' ] );
				return;
			}

			if( Staged::holds( $key, $token ) === false ) {
				self::_fail( $request, [ 403, 'the picture was put aside for another', 'builder_stage_file', [], 'own' ] );
				return;
			}

			$bytes = Staged::read( $appData, $token );

			if( $bytes === null ) {
				self::_fail( $request, [ 400, 'the picture of the place is gone', 'builder_stage_file', [], 'own' ] );
				return;
			}

			$mime = [ 'svg' => 'image/svg+xml', 'webp' => 'image/webp', 'png' => 'image/png', 'jpg' => 'image/jpeg' ][substr( $token, 33 )];

			\Nino\Http::ok( $request, [ 'url' => 'data:'. $mime. ';base64,'. base64_encode( $bytes ) ] );
		}

		/**
		 *	Pictures that were put aside and are not wanted - the draft was given up, the editor was left, another picture came for the place: let go of, those of this session and this block
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *
		 *	@return 	void
		 */
		public static function apiPictureDrop( array &$appData, array &$request ): void {

			if( self::_gatePicture( $appData, $request ) === false )
				return;

			$key = self::_project( $appData, $request );

			if( $key === null )
				return;

			$data = \Nino\Admin\Admin::postData();
			$gone = 0;

			foreach( is_array( $data['files'] ?? null ) === true ? array_slice( $data['files'], 0, 64 ) : [] as $token )
				if( is_string( $token ) === true && Staged::holds( $key, $token ) === true ) {
					Staged::letGo( $appData, $token );
					$gone++;
				}

			\Nino\Http::ok( $request, [ 'dropped' => $gone ] );
		}

		/**
		 *	What a page chooses for its header and its footer: of each side the choice it has - the standard form, none, or the word of a form - and what there is to choose from: the
		 *	standard form, every form of the theme that is not hidden (a hidden one the page has chosen stays), none; and whether the scaffold of the site carries the place for the choice at all.
		 *	What the theme offers is asked of the hook FRAMES; where nobody answers - no theme, no build - the page may choose the standard form and none. The door is the one of the design of a page
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *
		 *	@return 	void											'sides' => side => [ 'locked', 'missing' (the word is none of the site), 'current' (default, none, a word or null), 'options' (the words in the order of the
		 *																	dialog: default, the forms, none), 'labels' (word => "Block · Form" in the language of the request), 'standard' ("Block · Form" of the standard form the theme builds, null
		 *																	for none), 'framed' ], 'look' and 'level'
		 */
		public static function apiPageFrames( array &$appData, array &$request ): void {

			$level = self::_gate( $appData, $request, \Nino\Modules\Builder::LEVEL_DESIGN );

			if( $level === null )
				return;

			$opened = self::_open( $appData, $request );

			if( $opened === null )
				return;

			$current = [ 'header' => null, 'footer' => null ];
			$locked = [ 'header' => false, 'footer' => false ];
			$looks = [];
			$other = false;

			foreach( Tree::read( $appData, (string) $opened[1]['source'] ) as $node ) {

				if( ( $word = Tree::lookChoice( $node ) ) !== null )
					$looks[] = $word;
				// A call of page that is none of the form the choice writes is a piece of the page as it is written, and the choice of a look is not offered over it
				else if( ( $node['n'] ?? '' ) === 'page' )
					$other = true;

				if( ( $choice = Tree::frameChoice( $node ) ) !== null )
					$current[$choice[0]] = $choice[1];
				else if( ( $node['n'] ?? '' ) === 'template' && in_array( $node['s'] ?? '', Tree::FRAME_CALLS, true ) === true ) {

					$side = $node['s'] === Tree::FRAME_CALLS[0] ? 'header' : 'footer';
					$current[$side] = 'default';

					// A call of the scaffold with an attribute or a content is one that cannot be rewritten as the call of a frame without changing what it does
					if( ( $node['a'] ?? [] ) !== [] || ( $node['c'] ?? null ) !== null )
						$locked[$side] = true;
				}
				else if( ( $node['n'] ?? '' ) === 'frame' && preg_match( '#^/templates/frame-(header|footer)(?:-|$)#', (string) ( $node['s'] ?? '' ), $found ) === 1 )
					$locked[$found[1]] = true;
			}

			$locale = $opened[3];
			$offered = self::_frames( $appData );
			$files = [ 'header' => [], 'footer' => [] ];

			foreach( Store::frames( $appData ) as $key => $template )
				if( $key !== Store::side( $template ) )
					$files[(string) Store::side( $template )][] = substr( $template, strlen( 'frame-'. Store::side( $template ) ) + 1 );

			$framed = Store::framed( $appData );
			$sides = [];
			$sees = \Nino\Modules\Builder::sees( $appData );

			foreach( [ 'header', 'footer' ] as $side ) {

				$choice = $current[$side];
				$options = [];
				$labels = [];
				$targets = [];
				$known = [];
				$marked = [];

				// The forms of the theme in the order it names them: a form that is hidden is no choice of a page, unless the page has chosen it - or the account sees what is hidden, which marks each of them
				foreach( $offered[$side]['forms'] as $form ) {

					$known[] = $form['word'];
					$targets[$form['word']] = [ 'block' => $form['block'], 'variant' => $form['variant'] ];

					if( $form['hidden'] === false || $form['word'] === $choice || $sees === true ) {
						$options[] = $form['word'];
						$labels[$form['word']] = self::_formLabel( $form['label'], $locale, $form['word'] );

						if( $form['hidden'] === true )
							$marked[] = $form['word'];
					}
				}

				// A word the theme does not know but a template of the site has - one that was written by hand - is drawn as it is: it stays the choice of the page that has it. A word that no template has
				// is a form the site has no more: the website draws the standard one, and the page says which word it is
				$gone = $choice !== null && in_array( $choice, [ 'default', 'none' ], true ) === false && in_array( $choice, $known, true ) === false && in_array( $choice, $files[$side], true ) === false;

				if( $choice !== null && $gone === false && in_array( $choice, [ 'default', 'none' ], true ) === false && in_array( $choice, $options, true ) === false ) {
					$options[] = $choice;
					$labels[$choice] = $choice;
				}

				$standard = $offered[$side]['standard'];

				if( $standard !== null )
					$targets['default'] = [ 'block' => $standard['block'], 'variant' => $standard['variant'] ];

				$sides[$side] = [
					'locked'		=> $locked[$side],
					'missing'		=> $gone,
					'current'		=> $choice,
					'options'		=> array_merge( is_file( \Nino\Filesystem::path( $appData, '/templates/'. Store::FRAMES[$side]. '.tpl' ) ) === true || $choice === 'default' ? [ 'default' ] : [], $options, [ 'none' ] ),
					'labels'		=> $labels,
					'standard'	=> $standard === null || $standard['label'] === null ? null : self::_formLabel( $standard['label'], $locale, '' ),
					'open'			=> isset( $targets[(string) $choice] ) === true ? self::_formOpen( $appData, $targets[(string) $choice]['block'], $targets[(string) $choice]['variant'] ) : null,
					'framed'		=> ( $framed[$side] ?? false ) === true,
				] + ( $sees === true ? [ 'hidden' => $marked ] : [] );
			}

			\Nino\Http::ok( $request, [ 'sides' => $sides, 'look' => self::_pageLook( $appData, $current['header'] !== null, $looks, $other, $sees ), 'level' => $level ] );
		}

		/**
		 *	Where a form of the header or the footer is made, as the hook FORM answers it: the panel and the address inside it, for the account that the listener lets in. With no block it says
		 *	whether the hook has a place at all
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$block
		 *	@param		string		$variant			'' for the plain form of the block
		 *
		 *	@return 	array|null								[ 'panel' => string, 'parts' => list of strings ], null where nobody has a place for it
		 */
		private static function _formOpen( array &$appData, string $block, string $variant ): ?array {

			if( \Nino\Callbacks::registered( $appData, \Nino\Modules\Builder::FORM ) === [] )
				return null;

			$event = [ 'block' => $block, 'variant' => $variant, 'open' => null ];
			$answer = \Nino\Callbacks::doCallbacks( $appData, \Nino\Modules\Builder::FORM, $event );
			$open = is_array( $answer ) === true ? ( $answer['open'] ?? null ) : null;

			if( is_array( $open ) === false || is_string( $open['panel'] ?? null ) === false || preg_match( '#^[a-z][a-z0-9-]*$#D', $open['panel'] ) !== 1 || is_array( $open['parts'] ?? null ) === false || count( $open['parts'] ) > 8 )
				return null;

			$parts = [];

			foreach( $open['parts'] as $part ) {

				if( is_string( $part ) === false || $part === '' || strlen( $part ) > 120 )
					return null;

				$parts[] = $part;
			}

			return [ 'panel' => $open['panel'], 'parts' => $parts ];
		}

		/**
		 *	What the theme offers a page for its header and its footer, as the hook FRAMES answers it and held to its form: of each side the standard form - its label only where the file of it is the
		 *	build's own, else the standard frame is one the theme does not name - and the forms, each with its word, its label and whether it is hidden. Nothing where nobody answers
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											side => [ 'standard' => null or [ 'block', 'variant', 'label' => locale => text or null where the file is not the build's ], 'forms' => [ [ 'word', 'block', 'variant', 'label', 'hidden' ], ... ] ] for header and footer
		 */
		private static function _frames( array &$appData ): array {

			$out = [ 'header' => [ 'standard' => null, 'forms' => [] ], 'footer' => [ 'standard' => null, 'forms' => [] ] ];

			if( \Nino\Callbacks::registered( $appData, \Nino\Modules\Builder::FRAMES ) === [] )
				return $out;

			$args = [];
			$answer = \Nino\Callbacks::doCallbacks( $appData, \Nino\Modules\Builder::FRAMES, $args );

			foreach( [ 'header', 'footer' ] as $side ) {

				$entry = is_array( $answer ) === true && is_array( $answer[$side] ?? null ) === true ? $answer[$side] : [];
				$standard = $entry['standard'] ?? null;

				if( is_array( $standard ) === true && is_string( $standard['block'] ?? null ) === true && is_string( $standard['variant'] ?? null ) === true )
					$out[$side]['standard'] = [ 'block' => $standard['block'], 'variant' => $standard['variant'], 'label' => ( $standard['own'] ?? false ) === true && is_array( $standard['label'] ?? null ) === true ? $standard['label'] : null ];

				foreach( is_array( $entry['forms'] ?? null ) === true ? $entry['forms'] : [] as $form )
					if( is_array( $form ) === true && is_string( $form['word'] ?? null ) === true && preg_match( Store::FRAME_WORD, $form['word'] ) === 1 && is_array( $form['label'] ?? null ) === true )
						$out[$side]['forms'][] = [ 'word' => $form['word'], 'block' => is_string( $form['block'] ?? null ) === true ? $form['block'] : '', 'variant' => is_string( $form['variant'] ?? null ) === true ? $form['variant'] : '', 'label' => $form['label'], 'hidden' => ( $form['hidden'] ?? false ) === true ];
			}

			return $out;
		}

		/**
		 *	The label of a form in a language: its text in that language, else in another one, else the word
		 *
		 *	@param		array			$label				locale => text
		 *	@param		string		$locale
		 *	@param		string		$word
		 *
		 *	@return 	string
		 */
		private static function _formLabel( array $label, string $locale, string $word ): string {

			foreach( [ $locale, ...array_keys( $label ) ] as $from )
				if( is_string( $label[$from] ?? null ) === true && $label[$from] !== '' )
					return mb_substr( $label[$from], 0, 120 );

			return $word;
		}

		/**
		 *	What a page chooses for its look: the looks the theme brings for the page, the one a page that chooses none has, the one the page has chosen and whether the call that chooses it can
		 *	be written. The looks are the kernel's to say (\Nino\Components::pageLooks()), whoever answers for them
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		bool			$headed				Whether the page calls its head: the call that chooses the look is written behind it
		 *	@param		array			$chosen				The words of the calls that choose a look, in the order the page has them
		 *	@param		bool			$other				Whether the page has a call of page that is none of the form of a choice
		 *	@param		bool			$sees					Whether the account sees what is hidden: the hidden looks are among the options, and 'hidden' names them
		 *
		 *	@return 	array|null								[ 'standard' => word, 'options' => the words to choose from, 'labels' => word => text or locale => text, 'current' => word or null, 'missing' => bool, 'locked' => bool, and for an account that sees what is hidden 'hidden' => the words of the options that are hidden ];
		 *																null where there is nothing to choose: the site has no look of the page, or the page calls no head
		 */
		private static function _pageLook( array &$appData, bool $headed, array $chosen, bool $other, bool $sees = false ): ?array {

			$known = \Nino\Components::pageLooks( $appData );

			if( $headed === false || $known['looks'] === [] )
				return null;

			$current = $chosen[0] ?? null;
			$options = array_values( $sees === true ? array_keys( $known['looks'] ) : array_diff( array_keys( $known['looks'] ), $known['hidden'] ) );
			$labels = [];

			// A look that is hidden stays among the choices where the page has it; regular is the look of the page itself, and a page that says it has it
			if( $current !== null && ( array_key_exists( $current, $known['looks'] ) === true || $current === 'regular' ) && in_array( $current, $options, true ) === false && ( $current !== 'regular' || $known['standard'] !== 'regular' ) )
				$options[] = $current;

			foreach( array_unique( array_merge( $options, [ $known['standard'] ] ) ) as $word )
				if( ( $known['looks'][$word] ?? null ) !== null )
					$labels[(string) $word] = $known['looks'][$word];

			return [
				'standard'	=> $known['standard'],
				'options'		=> array_map( 'strval', $options ),
				'labels'		=> $labels,
				'current'		=> $current,
				'missing'		=> $current !== null && $current !== 'regular' && array_key_exists( $current, $known['looks'] ) === false,
				'locked'		=> $other === true || count( $chosen ) > 1,
			] + ( $sees === true ? [ 'hidden' => array_values( array_map( 'strval', array_intersect( $options, $known['hidden'] ) ) ) ] : [] );
		}

		/**
		 *	The picture of a frame for the choice of a page: the scaffold with that frame in it and the other side empty, drawn the way the tiles of the blocks are. The side and the word are
		 *	what the request names; the call is built here, from a word of a frame of the site and no other
		 */
		public static function apiPageFrameTile( array &$appData, array &$request ): void {

			$level = self::_gate( $appData, $request, \Nino\Modules\Builder::LEVEL_DESIGN );

			if( $level === null )
				return;

			$opened = self::_open( $appData, $request );

			if( $opened === null )
				return;

			$data = \Nino\Admin\Admin::postData();
			$side = \Nino\Admin\Admin::postString( $data, 'side' );
			$word = \Nino\Admin\Admin::postString( $data, 'word' );
			$template = $word === 'default' ? ( Store::FRAMES[$side] ?? '' ) : ( Store::FRAMES[$side] ?? 'x' ). '-'. $word;

			if( isset( Store::FRAMES[$side] ) === false || Store::isFrame( $appData, $template ) === false ) {
				self::_fail( $request, [ 404, 'there is no such frame', 'builder_unknown', [], 'word' ] );
				return;
			}

			$call = static fn( string $of, string $name ): string => '[frame /templates/'. $name. ']';
			$source = $call( 'header', $side === 'header' ? $template : 'frame-header-none' ). "\n". $call( 'footer', $side === 'footer' ? $template : 'frame-footer-none' ). "\n";
			$host = self::_tileHost( $appData, $opened[0], $opened[3] );
			$tile = [ 'template' => $host, 'source' => $source, 'fills' => [], 'slots' => [], 'locale' => $opened[3] ];
			$token = \Nino\Preview::issue( $appData, Library::KIND, self::perm(), $tile, \Nino\Admin\Admin::postString( $data, 'token' ), Library::TILES );

			if( $token === '' ) {
				self::_fail( $request, [ 500, 'the preview could not be written', 'builder_preview', [], '' ] );
				return;
			}

			\Nino\Http::ok( $request, [ 'token' => $token, 'query' => \Nino\Preview::QUERY. '='. $token, 'ttl' => \Nino\Preview::TTL, 'address' => self::_address( $appData, $host, $opened[3] ) ] );
		}

		/**
		 *	The links of other pages to the sections of this page that get another id: the request names the page and the ids it had; the answer names the other pages - the name, the address and the
		 *	number of links - that hold a link page:<address of this page>#<id> in their template or in one of their texts. Nothing is changed and nothing is locked: it is a hint for the one who changes
		 *	an id. The templates of the pages are looked through, each once - a site has few
		 */
		public static function apiAnchorLinks( array &$appData, array &$request ): void {

			$level = self::_gate( $appData, $request, \Nino\Modules\Builder::LEVEL_DESIGN );

			if( $level === null )
				return;

			$locale = self::_locale( $appData, $request );

			if( $locale === null )
				return;

			$data = \Nino\Admin\Admin::postData();
			$template = \Nino\Admin\Admin::postString( $data, 'template' );

			if( Store::named( $template ) === null ) {
				self::_fail( $request, [ 404, 'there is no such page', 'builder_unknown', [ Store::shown( $template ) ], 'template' ] );
				return;
			}

			$ids = array_values( array_unique( array_filter( is_array( $data['ids'] ?? null ) === true ? array_slice( $data['ids'], 0, 64 ) : [], static fn( mixed $id ): bool => is_string( $id ) === true && preg_match( '/^[A-Za-z][A-Za-z0-9_-]{0,80}$/D', $id ) === 1 ) ) );
			$known = [];
			$paths = [];

			foreach( \Nino\Locales::getTextLocales( $appData ) as $code )
				foreach( Pages::all( $appData, $code ) as $page ) {

					$known[(string) $page['template']] ??= [ 'name' => (string) ( $page['name'] ?? $page['template'] ), 'path' => (string) ( $page['path'] ?? '' ) ];

					if( $page['template'] === $template && ( $page['path'] ?? '' ) !== '' )
						$paths[(string) $page['path']] = true;
				}

			$found = [];

			if( $ids !== [] && $paths !== [] ) {

				$pattern = '#(?<![A-Za-z0-9_-])page:(?:'. implode( '|', array_map( static fn( string $path ): string => preg_quote( $path, '#' ), array_keys( $paths ) ) ). ')\#(?:'. implode( '|', array_map( static fn( string $id ): string => preg_quote( $id, '#' ), $ids ) ). ')(?![A-Za-z0-9_-])#';
				$dir = \Nino\Filesystem::path( $appData, '/templates' );
				$files = $dir === '' ? [] : (array) glob( $dir. '/page-*.tpl' );
				sort( $files );

				foreach( $files as $file ) {

					$other = basename( (string) $file, '.tpl' );

					if( $other === $template || Store::named( $other ) === null || is_link( (string) $file ) === true )
						continue;

					$source = \Nino\Filesystem::getFileContent( $appData, '/templates/'. $other. '.tpl', null );
					$count = is_string( $source ) === true ? (int) preg_match_all( $pattern, $source ) : 0;

					foreach( \Nino\Text::values( $appData, '/template/'. $other ) as $values )
						foreach( (array) $values as $text )
							if( is_string( $text ) === true && preg_match( $pattern, $text ) === 1 ) {
								$count++;
								break;
							}

					if( $count > 0 )
						$found[] = [ 'template' => $other, 'name' => $known[$other]['name'] ?? $other. '.tpl', 'path' => $known[$other]['path'] ?? '', 'links' => $count ];
				}
			}

			\Nino\Http::ok( $request, [ 'pages' => $found, 'links' => array_sum( array_column( $found, 'links' ) ) ] );
		}

		/**
		 *	The scaffold of a site that is older - html-header.tpl or html-footer.tpl draws its frame by [template /templates/frame-header] - turned to the one that carries the place for the choice of
		 *	a page, [[header]] or [[footer]]: that one call and nothing else, only where the file holds it exactly once and the scaffold does not carry the place yet. The door is the one that writes a
		 *	file: the right of this panel and the step of the design
		 */
		public static function apiScaffold( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			if( \Nino\Modules\Builder::level( $appData ) < \Nino\Modules\Builder::LEVEL_DESIGN ) {
				self::_fail( $request, self::_level() );
				return;
			}

			$side = \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'side' );

			if( isset( Store::FRAMES[$side] ) === false ) {
				self::_fail( $request, [ 400, 'the request names no side of the page', 'builder_unknown', [], 'side' ] );
				return;
			}

			$file = '/templates/html-'. $side. '.tpl';
			$call = '/templates/'. Store::FRAMES[$side];
			$old = '[template '. $call. ']';
			$new = '[['. $side. ']]';
			$source = \Nino\Filesystem::getFileContent( $appData, $file, null );
			$framed = Store::framed( $appData );

			// What is in a comment of html is blanked, to the byte, before the text is searched: the place of the call is the place in the text, and a call that the notation reads inside a
			// comment is none that the turn counts
			$bare = is_string( $source ) === true ? (string) preg_replace_callback( '/<!--.*?-->/s', static fn( array $found ): string => str_repeat( ' ', strlen( $found[0] ) ), $source ) : '';

			// The calls are read as the notation reads them: a call that is written in another way - with an attribute, with blanks - is one the text search would not find, which the turn
			// does not touch: it is told, with the two lines to do by hand
			$real = 0;
			$walk = static function( array $nodes ) use ( &$walk, &$real, $call, $bare ): void {

				foreach( $nodes as $node )
					if( isset( $node['n'] ) === true ) {

						if( $node['n'] === 'template' && ( $node['s'] ?? '' ) === $call && ( $bare[(int) ( $node['o'] ?? -1 )] ?? '' ) === '[' )
							$real++;

						if( is_array( $node['c'] ?? null ) === true )
							$walk( $node['c'] );
					}
			};

			if( is_string( $source ) === true )
				$walk( \Nino\Markup::parse( $source, \Nino\Components::containers( $appData ) ) );

			$at = strpos( $bare, $old );

			if( is_string( $source ) === false || ( $framed[$side] ?? false ) === true || $real !== 1 || $at === false || substr_count( $bare, $old ) !== 1 ) {
				self::_fail( $request, [ 409, 'the scaffold does not carry the call exactly once', 'builder_scaffold', [ 'html-'. $side. '.tpl', $old, $new ], 'side' ] );
				return;
			}

			// The file as it was is kept beside the others of the Builder, so that there is a way back; and the turn is the turn of the notation too: where the scaffold does not carry the
			// place afterwards, the file is as it was
			$kept = Store::SCAFFOLD. '/html-'. $side. '.tpl';
			\Nino\Filesystem::putFileContent( $appData, $kept, $source );
			\Nino\Filesystem::putFileContent( $appData, $file, substr_replace( $source, $new, $at, strlen( $old ) ) );
			unset( $appData['./nino/html/cache'] );
			$now = Store::framed( $appData );

			if( ( $now[$side] ?? false ) !== true ) {

				\Nino\Filesystem::putFileContent( $appData, $file, $source );
				self::_fail( $request, [ 409, 'the scaffold does not carry the call exactly once', 'builder_scaffold', [ 'html-'. $side. '.tpl', $old, $new ], 'side' ] );
				return;
			}

			\Nino\Http::ok( $request, [ 'side' => $side, 'kept' => 'private'. $kept ] );
		}

		public static function apiCreate( array &$appData, array &$request ): void {

			if( self::_maker( $appData, $request ) === false )
				return;

			$made = Pages::create( $appData, \Nino\Admin\Admin::postData() );

			if( isset( $made['failure'] ) === true ) {
				self::_fail( $request, $made['failure'] );
				return;
			}

			\Nino\Http::ok( $request, $made );
		}

		/**
		 *	The door of what makes, copies and takes away a page: the step of the build and the right of the routes, both - the right that makes a page is the one that takes it
		 *	away and copies it
		 *
		 *	@param		array 		&$appData
		 *	@param		array			&$request
		 *
		 *	@return 	bool											false after the answer that says why not
		 */
		private static function _maker( array &$appData, array &$request ): bool {
			return self::_gate( $appData, $request, \Nino\Modules\Builder::LEVEL_BUILD ) !== null && \Nino\Admin\Admin::guardPerm( $appData, $request, \Nino\Modules\Builder::ROUTES ) === true;
		}

		public static function apiCopyOf( array &$appData, array &$request ): void {

			if( self::_maker( $appData, $request ) === false )
				return;

			$locale = self::_locale( $appData, $request );

			if( $locale === null )
				return;

			$template = \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'template' );
			$origin = Pages::origin( $appData, $template );

			if( $origin === null ) {
				self::_fail( $request, [ 404, 'there is no such page', 'builder_unknown', [ Store::shown( $template ) ], 'template' ] );
				return;
			}

			// The name of the copy is the name of the page and a word that says so, in the language of each name
			foreach( $origin['names'] as $each => $name )
				$origin['names'][$each] = $name === '' ? '' : $name. ' '. self::_word( $appData, 'new/copy', $each );

			\Nino\Http::ok( $request, $origin + [ 'label' => Pages::label( $appData, $template, $locale ) ] );
		}

		public static function apiDuplicate( array &$appData, array &$request ): void {

			if( self::_maker( $appData, $request ) === false )
				return;

			$made = Pages::duplicate( $appData, \Nino\Admin\Admin::postData() );

			if( isset( $made['failure'] ) === true ) {
				self::_fail( $request, $made['failure'] );
				return;
			}

			\Nino\Http::ok( $request, $made );
		}

		public static function apiUses( array &$appData, array &$request ): void {

			if( self::_maker( $appData, $request ) === false )
				return;

			$locale = self::_locale( $appData, $request );

			if( $locale === null )
				return;

			$asked = Pages::uses( $appData, \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'template' ), $locale );

			if( isset( $asked['failure'] ) === true ) {
				self::_fail( $request, $asked['failure'] );
				return;
			}

			\Nino\Http::ok( $request, $asked );
		}

		public static function apiRemove( array &$appData, array &$request ): void {

			if( self::_maker( $appData, $request ) === false )
				return;

			$gone = Pages::remove( $appData, \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'template' ) );

			if( isset( $gone['failure'] ) === true ) {
				self::_fail( $request, $gone['failure'] );
				return;
			}

			\Nino\Http::ok( $request, $gone );
		}

		/**
		 *	The template a request is about, read: its name checked, the file there, its markup one that is read as it stands and written as it was
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *
		 *	@return 	array|null								[ template, state, nodes, locale ]; null after the answer that says why not
		 */
		private static function _open( array &$appData, array &$request ): ?array {

			$locale = self::_locale( $appData, $request );

			if( $locale === null )
				return null;

			$data = \Nino\Admin\Admin::postData();
			$template = \Nino\Admin\Admin::postString( $data, 'template' );

			if( Store::named( $template ) === null ) {
				self::_fail( $request, [ 404, 'there is no such page', 'builder_unknown', [ Store::shown( $template ) ], 'template' ] );
				return null;
			}

			$state = Store::state( $appData, $template );

			if( $state === null ) {
				self::_fail( $request, [ 404, 'there is no such page', 'builder_unknown', [ Store::shown( $template ) ], 'template' ] );
				return null;
			}

			$notes = [];
			$nodes = Tree::read( $appData, $state['source'], $notes );

			// A template that is not written as it was read would be changed by being saved: it is left to the one who wrote it, and the line where the reading
			// stops is told - a start without an end, an end without a start
			$offset = Tree::stops( $appData, $state['source'], $nodes, $notes );

			if( $offset !== null ) {

				self::_fail( $request, [ 409, 'the template cannot be read as it stands', 'builder_unreadable', [ Store::shown( Pages::label( $appData, $template, $locale ) ), Store::line( $state['source'], $offset ) ], 'template' ] );
				return null;
			}

			return [ $template, $state, $nodes, $locale ];
		}

		/**
		 *	What the screen needs of the language: the one of the view, and the languages that have words, and how the page shows the block under the pointer (the setting "dim")
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$locale
		 *
		 *	@return 	array
		 */
		private static function _view( array &$appData, string $locale, int $level ): array {
			return [ 'contentLocale' => $locale, 'native' => \Nino\Locales::getNativeLocale( $appData ), 'locales' => \Nino\Admin\Admin::textLocales( $appData ), 'dir' => (string) ( $appData['/nino/dir'] ?? '' ), 'level' => $level, 'dim' => (string) \Nino\Features::setting( $appData, 'builder', 'dim', 'frame' ) ];
		}

		/**
		 *	The path the page is shown at: the address of the language of the view, else of the first page. The page of the status 404, whose answer is the page that has no block in it, is
		 *	the one of a page that has none of its own
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$template
		 *	@param		string		$locale
		 *
		 *	@return 	string
		 */
		private static function _address( array &$appData, string $template, string $locale ): string {

			$pages = Pages::all( $appData, $locale );

			foreach( $pages as $page )
				if( $page['template'] === $template )
					return $page['path'];

			return $pages[0]['path'] ?? '/';
		}

		/**
		 *	When the last state was kept, 0 for none
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$template
		 *
		 *	@return 	int
		 */
		private static function _last( array &$appData, string $template ): int {
			return (int) ( Store::previous( $appData, $template )['saved'] ?? 0 );
		}

		/**
		 *	What a person needs to know after a save or a restore
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$template
		 *	@param		int				$level
		 *
		 *	@return 	array
		 */
		private static function _after( array &$appData, string $template, int $level ): array {

			$state = Store::state( $appData, $template );
			$nodes = $state === null ? [] : Tree::read( $appData, $state['source'] );
			$registry = \Nino\Components::components( $appData );

			return [ 'last' => self::_last( $appData, $template ), 'unback' => $state === null ? '' : self::_unbacked( $appData, $template, $state, $nodes, $level ), 'stamp' => $state === null ? '' : Store::stamp( $state ), 'tree' => $nodes, 'texts' => $state['texts'] ?? [], 'sources' => Tree::sources( $nodes, $registry, $template ), 'known' => Tree::known( $nodes, $registry ), 'slots' => array_keys( $state['slots'] ?? [] ), 'images' => Pictures::shown( $appData, $state['slots'] ?? [] ) ]
				+ [ 'schemas' => Tree::schemas( $appData, $nodes, $registry ) ] + ( $level >= \Nino\Modules\Builder::LEVEL_BUILD ? [ 'variants' => Library::shown( $appData, $nodes, $registry, Library::sideOf( $template ), \Nino\Modules\Builder::sees( $appData ) ) ] : [] ) + ( $level >= \Nino\Modules\Builder::LEVEL_DESIGN ? [ 'findings' => Tree::findings( $appData, $nodes ) ] : [] );
		}

		/**
		 *	What the screen needs of a page that is opened beyond the page itself: the schemas of its components and the pages of the site a link can name - for every step - and, for the
		 *	one that designs, what the register has against the page
		 *
		 *	@param		array 		&$appData
		 *	@param		array			$nodes
		 *	@param		array			$registry
		 *	@param		int				$level
		 *	@param		string		$locale
		 *
		 *	@return 	array
		 */
		private static function _more( array &$appData, array $nodes, array $registry, int $level, string $locale, string $template ): array {

			// What the lightbox of a component is drawn from - its kind, what it reads and what it offers - is the register's and is told to every step: it shows the account that may write the
			// content the source to read and the content to write, and the pages a link may go to: every step may change where a link goes. The findings are for the design
			// The variants a block of the page has are for the account that builds: it chooses them
			$links = [];

			foreach( \Nino\Pages::all( $appData ) as $page )
				if( preg_match( '#^/(?:[A-Za-z0-9._~-]+(?:/[A-Za-z0-9._~-]+)*)?$#D', (string) $page['uri'] ) === 1 )
					$links[] = [ 'uri' => (string) $page['uri'], 'name' => (string) ( $page['names'][$locale] ?? '' ) !== '' ? (string) $page['names'][$locale] : (string) $page['uri'] ];

			if( $level < \Nino\Modules\Builder::LEVEL_DESIGN )
				return [ 'schemas' => Tree::schemas( $appData, $nodes, $registry ), 'links' => $links, 'titles' => self::_titles( $appData, $nodes ) ] + ( $level >= \Nino\Modules\Builder::LEVEL_BUILD ? [ 'variants' => Library::shown( $appData, $nodes, $registry, Library::sideOf( $template ), \Nino\Modules\Builder::sees( $appData ) ) ] : [] );

			return [ 'schemas' => Tree::schemas( $appData, $nodes, $registry ), 'findings' => Tree::findings( $appData, $nodes ), 'links' => $links, 'variants' => Library::shown( $appData, $nodes, $registry, Library::sideOf( $template ), \Nino\Modules\Builder::sees( $appData ) ), 'titles' => self::_titles( $appData, $nodes ) ];
		}

		/**
		 *	The titles of the types of elements the loops of a page show - only those, for every step: a person who may write the content reads "Team" where the loop says /team
		 *
		 *	@param		array 		&$appData
		 *	@param		array			$nodes
		 *
		 *	@return 	array											'/type' => title
		 */
		private static function _titles( array &$appData, array $nodes ): array {

			$used = [];
			$walk = static function( array $list ) use ( &$walk, &$used ): void {

				foreach( $list as $node )
					if( isset( $node['n'] ) === true ) {

						if( is_string( $node['s'] ?? null ) === true && preg_match( '/^\/[a-z][a-z0-9_-]{0,63}$/D', $node['s'] ) === 1 )
							$used[$node['s']] = true;

						if( is_array( $node['c'] ?? null ) === true )
							$walk( $node['c'] );
					}
			};

			$walk( $nodes );

			if( $used === [] )
				return [];

			$titles = [];

			foreach( \Nino\Modules\Elements\Types::summaries( $appData ) as $type )
				if( isset( $used['/'. $type['uri']] ) === true && (string) $type['title'] !== '' )
					$titles['/'. $type['uri']] = (string) $type['title'];

			return $titles;
		}

		/**
		 *	The notation of the whole block and of the first line of a component, for any panel that shows it beside the settings
		 *
		 *	@param		array 		&$appData
		 *	@param		array			$nodes				The tree of the draft
		 *	@param		mixed			$look					[ 'block' => position, 'node' => position ]
		 *
		 *	@return 	array											'block' and 'node'
		 */
		public static function notationOf( array &$appData, array $nodes, mixed $look ): array {
			return self::_notation( $appData, $nodes, $look );
		}

		/**
		 *	The fields of the elements of a type and the words the model gives them: for the source that is a field of the element of a loop
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$type					'/team'
		 *	@param		string		$locale
		 *
		 *	@return 	array											'fields' and 'labels'
		 */
		public static function fieldsOf( array &$appData, string $type, string $locale ): array {

			$known = preg_match( '/^\/[a-z][a-z0-9_-]{0,63}$/D', $type ) === 1 || isset( \Nino\Elements::PLACEHOLDERS[$type] ) === true;
			$labels = [];

			// The words a field has in the model of its type, where it has some: a text, or the words of each language
			foreach( $known === true ? \Nino\Elements::getElementModel( $appData, $type ) : [] as $name => $field ) {

				$label = $field['label'] ?? null;
				$label = is_array( $label ) === true ? ( $label[$locale] ?? reset( $label ) ) : $label;

				if( is_string( $label ) === true && $label !== '' && str_contains( $label, '/' ) === false )
					$labels[(string) $name] = mb_substr( $label, 0, 60 );
			}

			return [ 'fields' => $known === true ? Tree::fields( $appData, $type ) : [], 'labels' => $labels ];
		}

		/**
		 *	What a loop may show: the types of elements the project has, with their titles - the example type of the kernel is none of them -, and none to an account
		 *	that may not read the elements (Tree::readsTypes())
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											[ [ type, title ] ]
		 */
		public static function typesOf( array &$appData ): array {
			return Tree::readsTypes( $appData ) === false ? [] : array_map( static fn( array $type ): array => [ 'type' => '/'. $type['uri'], 'title' => (string) $type['title'] ], \Nino\Modules\Elements\Types::summaries( $appData ) );
		}

		/**
		 *	The notation the screen shows beside the settings: the whole block and the first line of the component that is chosen, as the template has them written
		 *
		 *	@param		array 		&$appData
		 *	@param		array			$nodes				The tree of the draft
		 *	@param		mixed			$look					[ 'block' => position, 'node' => position ] as the screen sends it
		 *
		 *	@return 	array											'block' and 'node', where the positions name calls
		 */
		private static function _notation( array &$appData, array $nodes, mixed $look ): array {

			$out = [];

			if( is_array( $look ) === false )
				return $out;

			$containers = \Nino\Components::containers( $appData );
			$block = is_string( $look['block'] ?? null ) === true ? Tree::at( $nodes, $look['block'] ) : null;
			$node = is_string( $look['node'] ?? null ) === true ? Tree::at( $nodes, $look['node'] ) : null;

			if( $block !== null && isset( $block['n'] ) === true )
				$out['block'] = \Nino\Markup::write( [ $block ], $containers );

			if( $node !== null && isset( $node['n'] ) === true )
				$out['node'] = Tree::opening( $node, $containers );

			return $out;
		}

		/**
		 *	The door and the step: the account holds the right of the panel and a step of at least $least
		 *
		 *	@param		array 		&$appData
		 *	@param		array			&$request
		 *	@param		int				$least
		 *
		 *	@return 	int|null									The step; null after the answer that says why not
		 */
		private static function _gate( array &$appData, array &$request, int $least ): ?int {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return null;

			$level = \Nino\Modules\Builder::level( $appData );

			if( \Nino\Modules\Builder::reaches( $appData, $least ) === false ) {
				self::_fail( $request, self::_level() );
				return null;
			}

			return $level;
		}

		/**
		 *	The language a request is about: the one it names, one of the languages the project has texts in. The session's working language is never read - the one
		 *	who asks may have changed it in another tab since the page was drawn, and what is drawn or written follows what the page shows
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *
		 *	@return 	string|null								null after the answer that says the request names none or a language the project does not have
		 */
		private static function _locale( array &$appData, array &$request ): ?string {

			$locale = \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'locale' );

			if( $locale === '' || in_array( $locale, \Nino\Locales::getTextLocales( $appData ), true ) === false ) {
				self::_fail( $request, [ 400, 'the request names no language of the website', 'builder_language', [], 'locale' ] );
				return null;
			}

			return $locale;
		}

		private static function _level(): array {
			return [ 403, 'the account does not hold the right for this', 'builder_level', [], '' ];
		}

		/**
		 *	The failure of a commit as the panel says it: a page that was changed since it was opened, a page that was taken away meanwhile, or a write that failed
		 *
		 *	@param		string		$failed				What Store::commit() answered
		 *
		 *	@return 	array
		 */
		private static function _unsaved( string $failed ): array {

			if( $failed === 'gone' )
				return [ 404, 'the page was taken away meanwhile', 'builder_gone', [], 'template' ];

			return $failed === 'changed' ? self::_changed() : [ 500, 'the page could not be written, and is as it was', 'builder_write', [], '' ];
		}

		private static function _changed(): array {
			return [ 409, 'the page was changed since it was opened', 'builder_changed', [], 'template' ];
		}

		private static function _fail( array &$request, array $failure ): void {
			\Nino\Http::fail( $request, $failure[0], $failure[1], $failure[2], $failure[3], $failure[4] );
		}
	}
}

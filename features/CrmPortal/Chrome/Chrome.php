<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	/**
	 *	Chrome		The frame of the pages of the portal and the shortcodes that draw them. The pages are pages of the kernel: a route of the unit, a body of a template of the project that opens with the frame of the portal
	 *							(portal-header, portal-footer) and holds one shortcode. A shortcode answers final html; what it draws is drawn by View in one pass from the parts below /templates/portal/.
	 *
	 *							[crm-portal-bar]					the bar: the name of the site, the report of a problem, the language, the account, the way out, and under it the navigation - the pages of the portal and the entries of the packages -
	 *																				then the message of the owner. Nothing for a visitor
	 *							[crm-portal-gate]...[/]		what stands in it is drawn once the client has passed the gate, in the area of the page; a step that is pending is told instead
	 *							[crm-portal-data]					the page of the data of the client, [crm-portal-privacy] the page of the privacy policy, [crm-portal-door] the way in for a visitor
	 *							[crm-portal-start]				the start page, [crm-portal-projects] the list of the projects and the page of one of them (both for a client that has passed the gate)
	 *							[crm-portal-tags]					the tags in the head that a package asked for with Chrome::head(): the canonical address, the description and the picture of the sharing
	 *							[crm-portal-foot]					the foot: the links of the law, the language and the switch between light and dark - [crm-portal-app] the lines of the head of the app
	 *
	 *							The bundles /.cache/crm-portal.css and /.cache/crm-portal.js are linked by the frame and so only the pages of the portal load them.
	 *
	 *							STYLES		The owner picks one style for the whole portal in the settings of the CRM (portal_style; the choice lists the keys of STYLES that have a word portal-style.<key>). A style changes how the
	 *												portal looks - grounds, corners, shadows, lines, the bar and the menu - and never the markup or the order of a page. Its sheet assets/styles/<key>.css sets roles of section 1 of
	 *												portal.css in :where(:root), and rules only where a role does not reach; it stands in the bundle straight behind portal.css and ahead of the sheets of the packages (doStyle()), so a
	 *												package that reads the roles follows the style. 'bar' names the colour the bar of the browser takes (theme-color, App::headTags()). The standard has no sheet. A new style is a line
	 *												in STYLES, its sheet and its two words; a key, once given, stays (a stored key that is gone reads as the standard)
	 *
	 *	@package						Dape/Nino
	 */
	class Chrome {

		/**	The files of the bundles, as paths of the project	*/
		public const string STYLE = '/features/CrmPortal/assets/portal.css';
		public const string SCRIPT = '/features/CrmPortal/assets/portal.js';

		/**
		 *	The styles of the portal (the setting portal_style): the key of each, whether it has a sheet (assets/styles/<key>.css, which stands in the bundle straight behind the sheet of the portal) and the role that paints the bar of the browser
		 *	(theme-color): 'page' the ground of the page as AppIcons::colours() reads it, in the light and in the dark scheme, 'brand' the colour of the brand in both. A style that comes is a line here and, where it has one, a sheet
		 */
		public const array STYLES = [
			'standard' => [ 'sheet' => false, 'bar' => 'page' ],
			'quiet' => [ 'sheet' => true, 'bar' => 'page' ],
			'bold' => [ 'sheet' => true, 'bar' => 'brand' ],
			'app' => [ 'sheet' => true, 'bar' => 'page' ],
		];

		/**	The setting that names the style, the style where it holds none that is in STYLES, and the folder of the sheets of the styles	*/
		public const string STYLE_SETTING = 'portal_style';
		public const string STYLE_STANDARD = 'standard';
		public const string STYLE_DIR = '/features/CrmPortal/assets/styles/';

		/**	The hook of Design that asks for the roles of the brand the website paints	*/
		public const string ROLES = '/design/roles';

		/**	What the request keeps: the Element-URI of the page that is answered, and that the database was held while the page was drawn	*/
		private const string URI = './crm/portal/uri';
		private const string BUSY = './crm/portal/busy';

		/**	The tags of the head that were asked for by the request: kind => value; a kind is one of the keys of TAGS	*/
		private const string HEAD = './crm/portal/head';

		/**	The kinds of tags a package may ask for, each with the part that draws it and whether its value is an address	*/
		private const array TAGS = [ 'canonical' => [ 'tags-canonical', true ], 'description' => [ 'tags-description', false ], 'image' => [ 'tags-image', true ] ];

		/**
		 *	Register the shortcodes, the bundles and the door
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			\Nino\Html::addAsset( $appData, '/.cache/crm-portal.css', self::STYLE );
			\Nino\Html::addAsset( $appData, '/.cache/crm-portal.js', self::SCRIPT );

			\Nino\Feature::shortcode( $appData, 'crm-portal-bar', [ self::class, 'doBarGuarded' ], false );
			\Nino\Feature::shortcode( $appData, 'crm-portal-gate', [ self::class, 'doGate' ], true );
			\Nino\Feature::shortcode( $appData, 'crm-portal-data', [ self::class, 'doDataGuarded' ], false );
			\Nino\Feature::shortcode( $appData, 'crm-portal-privacy', [ self::class, 'doPrivacyGuarded' ], false );
			\Nino\Feature::shortcode( $appData, 'crm-portal-style', [ self::class, 'doStyle' ], false );
			\Nino\Feature::shortcode( $appData, 'crm-portal-script', [ self::class, 'doScript' ], false );
			\Nino\Feature::shortcode( $appData, 'crm-portal-door', [ self::class, 'doDoor' ], false );
			\Nino\Feature::shortcode( $appData, 'crm-portal-start', [ Start::class, 'doStart' ], false );
			\Nino\Feature::shortcode( $appData, 'crm-portal-projects', [ self::class, 'doProjectsGuarded' ], false );
			\Nino\Feature::shortcode( $appData, 'crm-portal-foot', [ self::class, 'doFoot' ], false );
			\Nino\Feature::shortcode( $appData, 'crm-portal-app', [ App::class, 'doHead' ], false );
			\Nino\Callbacks::registerCallback( $appData, '/crm/portal/legal', [ self::class, 'callbackLegal' ] );
			\Nino\Callbacks::registerCallback( $appData, self::ROLES, [ self::class, 'callbackRoles' ] );
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/output', [ self::class, 'callbackBusy' ], 0 );

			// The sign-in page of Members is the door of the portal where the sign-in is for a page of the portal
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response', [ self::class, 'callbackDoor' ], 9 );
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response', [ self::class, 'callbackBundle' ], 9 );
			\Nino\Feature::shortcode( $appData, 'crm-portal-actions', [ self::class, 'doActions' ], false );
			\Nino\Feature::shortcode( $appData, 'crm-portal-tags', [ self::class, 'doTags' ], false );

			App::init( $appData );
			Fragments::init( $appData );
		}

		/**
		 *	The answer to the hook of Design that asks which roles of the brand the website paints (/design/roles, see Design): the menu of the portal is drawn in the second colour (assets/portal.css,
		 *	--crm-menu), so Design offers that colour while the portal is on. The hook is named by its path: the portal does not require Design, and where Design is not there nobody asks
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		mixed			$args					What the callbacks before this one answered: a list of roles
		 *
		 *	@return 	array											The list, with 'second' added once
		 */
		public static function callbackRoles( array &$appData, mixed $args = null ): array {

			$roles = is_array( $args ) === true ? $args : [];

			if( in_array( 'second', $roles, true ) === false )
				$roles[] = 'second';

			return $roles;
		}

		/**
		 *	The style of the portal the owner chose (portal_style)
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										A key of STYLES. A value that is none of them - nothing stored, or a style that is gone - is STYLE_STANDARD
		 */
		public static function styleKey( array &$appData ): string {

			$value = \Nino\Modules\Crm\Settings::readOnly( $appData, self::STYLE_SETTING );

			return array_key_exists( $value, self::STYLES ) === true ? $value : self::STYLE_STANDARD;
		}

		/**
		 *	[crm-portal-style]: the link of the bundle of the sheet. It is a shortcode of the package so that a project where the package is off - its pages stay, the unit only adds - links no bundle that is not built
		 *
		 *	The sheet of the style the owner chose stands in the list of the bundle straight behind the sheet of the portal, so the order is the portal, the style, the sheets of the packages. It is entered here and not in init() or in the
		 *	hook that orders the bundle: init() runs on every request of the website (the setting would be read for each, and the lists the page cache stamps would change with it), and a sheet entered before callbackBundle()
		 *	is moved behind the sheets of the packages with everything else that stood behind the sheet of the portal (measured: the order of the bundle of each place and the cost of the read). Here the page that links the bundle
		 *	is the one that reads the setting, after every hook of the response; the bundle is built from the list as it stands when the link is drawn, and a changed list is a new address
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	string
		 */
		public static function doStyle( array &$appData, array $args ): string {

			$key = self::styleKey( $appData );
			$sheet = self::STYLES[$key]['sheet'] === true ? self::STYLE_DIR. $key. '.css' : '';
			$files = array_values( (array) ( $appData['/nino/html/assets']['/.cache/crm-portal.css'] ?? [] ) );
			$at = array_search( self::STYLE, $files, true );

			if( $sheet !== '' && $at !== false && in_array( $sheet, $files, true ) === false ) {

				array_splice( $files, $at + 1, 0, [ $sheet ] );
				$appData['/nino/html/assets']['/.cache/crm-portal.css'] = $files;
			}

			return \Nino\Html::renderSource( $appData, '[assets /.cache/crm-portal.css]', \Nino\Html::context( $appData ) );
		}

		/**
		 *	[crm-portal-script]: the same for the bundle of the script
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	string
		 */
		public static function doScript( array &$appData, array $args ): string {

			return \Nino\Html::renderSource( $appData, '[assets /.cache/crm-portal.js]', \Nino\Html::context( $appData ) );
		}

		/**
		 *	'/nino/http/response': the files of the packages in the two bundles stand after the sheet and the script of the portal, in the order of their rank and then of their entry - not in the order the packages were started in (the entries came in at init(), where the order is
		 *	the order of the modules). Only the files of the entries move; every other file of the bundle keeps its place
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackBundle( array &$appData, array &$request ): void {

			// The Element-URI of the page: the uri of the response is it here, while the copy of the request that Http::getRequest() answers later holds the path of the request - which differs on every route the project gave another address
			$appData[self::URI] = (string) ( $request['/nino/http/response']['uri'] ?? '' );

			foreach( [ [ 'style', '/.cache/crm-portal.css', self::STYLE ], [ 'script', '/.cache/crm-portal.js', self::SCRIPT ] ] as [ $point, $library, $own ] ) {

				$files = array_values( (array) ( $appData['/nino/html/assets'][$library] ?? [] ) );
				$mine = array_values( array_map( static fn( array $entry ): string => (string) $entry['file'], Slots::list( $appData, $point ) ) );
				$rest = array_values( array_filter( $files, static fn( mixed $file ): bool => in_array( $file, $mine, true ) === false ) );
				$at = array_search( $own, $rest, true );

				if( $mine === [] || $at === false )
					continue;

				array_splice( $rest, $at + 1, 0, array_values( array_filter( $mine, static fn( string $file ): bool => in_array( $file, $files, true ) ) ) );
				$appData['/nino/html/assets'][$library] = $rest;
			}
		}

		/**
		 *	[crm-portal-actions]: the buttons that packages put in the head of the page they name (the point headAction), one after the other by rank; a button that cannot be drawn is left out with a warning
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	string
		 */
		public static function doActions( array &$appData, array $args ): string {

			$here = self::here( $appData );
			$html = '';

			try {
				$client = Accounts::current( $appData );
			}
			catch( \PDOException $e ) {

				if( Write::busy( $e ) === false )
					throw $e;

				return '';
			}

			if( $client === null )
				return '';

			foreach( Slots::list( $appData, 'headAction' ) as $entry ) {

				if( $entry['area'] !== $here )
					continue;

				try {
					$html .= (string) call_user_func_array( $entry['button'], [ &$appData, $client ] );
				}
				catch( \Throwable $e ) {

					if( $e instanceof \Nino\Failure )
						throw $e;

					trigger_error( 'CrmPortal: a button of the head of a page ('. $entry['key']. ') could not be drawn ('. strtok( get_class( $e ), "\0" ). ')', E_USER_WARNING );
				}
			}

			return $html === '' ? '' : View::draw( $appData, 'actions', [ '[[items]]' => $html ] );
		}

		/**
		 *	Ask for a tag in the head of the page that is being answered: 'canonical' (the link rel=canonical and og:url), 'description' (the meta description and og:description) or 'image' (og:image and twitter:image).
		 *	A package says a kind and its value, never html. The values are held by the request ($appData); a later value of a kind replaces an earlier one, and '' takes the kind back. An address is drawn only
		 *	where it is http or https
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$kind
		 *	@param		string		$value						The text of the description, or the absolute address
		 *
		 *	@return 	bool											False for a kind there is none of, and for an address that is no http(s) address (nothing is held then)
		 */
		public static function head( array &$appData, string $kind, string $value ): bool {

			$spec = self::TAGS[$kind] ?? null;

			if( $spec === null || ( $value !== '' && $spec[1] === true && preg_match( '~^https?://[^\x00-\x1f\x7f]+$~Di', $value ) !== 1 ) )
				return false;

			if( $value === '' )
				unset( $appData[self::HEAD][$kind] );
			else
				$appData[self::HEAD][$kind] = $value;

			return true;
		}

		/**
		 *	[crm-portal-tags]: the tags that were asked for with head(), in the order of TAGS, every value escaped by View::esc and drawn from its part in one pass; nothing where none was asked for
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	string
		 */
		public static function doTags( array &$appData, array $args ): string {

			$html = '';

			foreach( self::TAGS as $kind => [ $part ] )
				if( is_string( $appData[self::HEAD][$kind] ?? null ) === true )
					$html .= View::draw( $appData, $part, [ '[[value]]' => View::esc( $appData[self::HEAD][$kind] ) ] );

			return $html;
		}

		/**
		 *	The name of the site as a line of text, escaped
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string
		 */
		private static function site( array &$appData ): string {

			return View::esc( \Nino\Modules\Crm::siteName( $appData ) );
		}

		/**
		 *	The entries of the navigation: the pages of the portal and what the packages entered, by rank
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		string		$here					The Element-URI of the page
		 *
		 *	@return 	array											Each href, label, icon, current and dot
		 */
		public static function entries( array &$appData, array $client, string $here ): array {

			$privacy = Gate::privacyOpen( $appData, $client );
			$list = [
				[ 'uri' => Pages::HOME, 'icon' => 'house', 'rank' => 100, 'also' => [], 'dot' => false ],
				[ 'uri' => Pages::PROJECTS, 'icon' => 'folder', 'rank' => 200, 'also' => [], 'dot' => false ],
				[ 'uri' => Pages::DATA, 'icon' => 'user', 'rank' => 900, 'also' => [], 'dot' => false ],
				[ 'uri' => Pages::PRIVACY, 'icon' => 'shield-check', 'rank' => 950, 'also' => [], 'dot' => $privacy ],
			];

			foreach( Slots::list( $appData, 'area' ) as $entry ) {

				// The question whether the entry is shown is the entry's: where it cannot be told the entry is left out. The question of the dot is the dot's: where it cannot be told the entry stays, without it
				try {
					$shown = isset( $entry['when'] ) === false || call_user_func_array( $entry['when'], [ &$appData, $client ] ) === true;
				}
				catch( \Throwable $e ) {

					if( $e instanceof \Nino\Failure )
						throw $e;

					trigger_error( 'CrmPortal: an entry of the navigation ('. $entry['key']. ') could not be told ('. strtok( get_class( $e ), "\0" ). ')', E_USER_WARNING );
					continue;
				}

				$dot = false;

				try {
					$dot = $shown === true && isset( $entry['dot'] ) === true && call_user_func_array( $entry['dot'], [ &$appData, $client ] ) === true;
				}
				catch( \Throwable $e ) {

					if( $e instanceof \Nino\Failure )
						throw $e;

					trigger_error( 'CrmPortal: the dot of an entry of the navigation ('. $entry['key']. ') could not be told ('. strtok( get_class( $e ), "\0" ). ')', E_USER_WARNING );
				}

				if( $shown === true )
					$list[] = [ 'uri' => $entry['uri'], 'icon' => $entry['icon'], 'rank' => $entry['rank'] ?? Slots::RANK, 'also' => $entry['also'] ?? [], 'dot' => $dot ];
			}

			usort( $list, static fn( array $a, array $b ): int => $a['rank'] <=> $b['rank'] );

			$entries = [];

			foreach( $list as $item ) {

				$path = Pages::address( $appData, $item['uri'] );

				if( $path === '' )
					continue;

				$entries[] = [
					'href'		=> Host::href( $appData, $path ),
					'label'		=> View::esc( (string) \Nino\Html::resolveTextfill( $appData, '/_nino/webpage'. $item['uri']. '/name' ) ),
					'icon'		=> $item['icon'],
					'current'	=> $here === $item['uri'] || in_array( $here, $item['also'], true ),
					'dot'			=> $item['dot'],
				];
			}

			return $entries;
		}

		/**
		 *	The Element-URI of the page that is being answered
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string
		 */
		public static function here( array &$appData ): string {

			return (string) ( $appData[self::URI] ?? '' );
		}

		/**
		 *	[crm-portal-bar]
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	string
		 */
		public static function doBar( array &$appData, array $args ): string {

			// A database that another process holds: the frame of the busy page has no bar: the bar is the account (who is signed in, the name, the sign-out) and the entries of the navigation (their `when` and `dot` may ask the database too), so none of it can be drawn without the database; the page names the way on in its own words, and nothing else fails
			try {
				$who = Accounts::actor( $appData );
			}
			catch( \PDOException $e ) {

				if( Write::busy( $e ) === false )
					throw $e;

				return '';
			}

			if( $who === null )
				return '';

			[ $client, $member ] = $who;
			$here = self::here( $appData );
			$home = Pages::address( $appData, Pages::HOME );
			$data = Pages::address( $appData, Pages::DATA );
			$name = trim( (string) ( $member['name'] ?? '' ) ) !== '' ? (string) $member['name'] : (string) ( $member['email'] ?? '' );
			$problem = Problem::mode( $appData ) === 'nav';

			$items = '';
			$legal = \Nino\Modules\Crm\Settings::get( $appData, 'portal_legal' ) === '1' ? self::legal( $appData ) : '';

			foreach( self::entries( $appData, $client, $here ) as $entry )
				$items .= View::draw( $appData, 'nav-item', [
					'[[href]]'		=> View::esc( $entry['href'] ),
					'[[label]]'		=> $entry['label'],
					'[[icon]]'		=> Icons::svg( $entry['icon'] ),
					'[[current]]'	=> $entry['current'] === true ? ' aria-current="page"' : '',
					'[[dot]]'			=> $entry['dot'] === true ? View::draw( $appData, 'dot' ) : '',
				] );

			$bar = View::draw( $appData, 'bar', [
				'[[home]]'					=> View::esc( Host::href( $appData, $home === '' ? '/' : $home ) ),
				'[[site]]'					=> self::site( $appData ),
				'[[problem]]'				=> $problem === true ? View::draw( $appData, 'problem-button' ) : '',
				'[[account-href]]'	=> View::esc( $data === '' ? '#' : Host::href( $appData, $data ) ),
				'[[account-current]]'	=> $here === Pages::DATA ? ' aria-current="page"' : '',
				'[[initials]]'			=> View::esc( mb_strtoupper( mb_substr( $name, 0, 1, 'UTF-8' ), 'UTF-8' ) ),
				'[[name]]'					=> View::esc( $name ),
				'[[logout]]'				=> View::esc( rtrim( \Nino\Filesystem::getDir( $appData ), '/' ). '/.members/logout' ),
				'[[items]]'					=> $items,
				'[[legal]]'					=> $legal === '' ? '' : View::draw( $appData, 'nav-legal', [ '[[links]]' => $legal ] ),
				'[[switch]]'				=> self::modeSwitch( $appData ),
			], [ 'localepicker' => '[localepicker]' ] );

			return $bar. self::band( $appData, $client, $member ). ( $problem === true ? self::dialog( $appData ) : '' ). self::states( $appData ). Welcome::dialog( $appData );
		}

		/**
		 *	The report of a problem, as a dialog
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string
		 */
		public static function dialog( array &$appData ): string {

			return View::draw( $appData, 'problem', [
				'[[action]]'	=> View::esc( Host::href( $appData, Problem::ROUTE ) ),
				'[[page]]'		=> View::esc( self::currentPath( $appData ) ),
				'[[min]]'			=> (string) Problem::MIN,
				'[[max]]'			=> (string) Problem::MAX,
			] );
		}

		/**
		 *	The path of the page with its query, the page the problem form returns to
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string
		 */
		public static function currentPath( array &$appData ): string {

			$request = \Nino\Http::getRequest( $appData );

			return $request === false ? '' : Problem::without( (string) ( $request['/nino/http/request']['uri'] ?? '' ) );
		}

		/**
		 *	The messages of the owner that the member has not put away, one band each
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$member
		 *
		 *	@return 	string
		 */
		private static function band( array &$appData, array $client, array $member ): string {

			$put = Message::dismissed( $appData, (string) $member['id'] );
			$html = '';

			foreach( Message::current( $appData, $client ) as $message ) {

				if( in_array( $message['sha256'], $put, true ) === true )
					continue;

				$html .= View::draw( $appData, 'message', [
					'[[owner]]'		=> self::site( $appData ),
					'[[text]]'		=> View::esc( $message['text'] ),
					'[[sha256]]'	=> View::esc( $message['sha256'] ),
					'[[action]]'	=> View::esc( Host::href( $appData, Message::ROUTE ) ),
					'[[next]]'		=> View::esc( self::currentPath( $appData ) ),
				] );
			}

			return $html === '' ? '' : View::draw( $appData, 'messages', [ '[[items]]' => $html ] );
		}

		/**
		 *	What a form of any page says after it was posted: the report of a problem
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string
		 */
		private static function states( array &$appData ): string {

			$state = self::query( $appData, 'state' );

			if( $state === 'message-expired' )
				return View::draw( $appData, 'notes', [ '[[items]]' => View::note( $appData, 'warning', 'triangle-alert', View::text( $appData, '/feature/crm-portal/message/expired' ) ) ] );

			if( in_array( $state, Problem::STATES, true ) === false )
				return '';

			$tone = $state === 'problem-sent' ? 'success' : 'warning';

			return View::draw( $appData, 'notes', [ '[[items]]' => View::note( $appData, $tone, $tone === 'success' ? 'circle-check' : 'triangle-alert', View::text( $appData, '/feature/crm-portal/problem/state-'. substr( $state, 8 ) ) ) ] );
		}

		/**
		 *	A value of the query of the request
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$name
		 *
		 *	@return 	string										'' for none and for what is no plain string
		 */
		public static function query( array &$appData, string $name ): string {

			$request = \Nino\Http::getRequest( $appData );
			$value = $request === false ? null : ( $request['/nino/http/request']['query'][$name] ?? null );

			return is_string( $value ) === true ? $value : '';
		}

		/**
		 *	The html of a page of the portal that reads the database while it is drawn, and what a database that another process holds does to it: the page is not drawn and the answer is the page of the busy answer - 503, Retry-After, the
		 *	sentence in the frame, as it is where the database is held from the beginning of the request (callbackBusy() sets it when the page is done; a shortcode cannot change the status of the answer)
		 *
		 *	@param		array 		&$appData
		 *	@param		callable	$draw					( ): string
		 *
		 *	@return 	string
		 */
		public static function guarded( array &$appData, callable $draw ): string {

			try {
				return $draw();
			}
			catch( \PDOException $e ) {

				if( Write::busy( $e ) === false )
					throw $e;

				$appData[self::BUSY] = true;

				return '';
			}
		}

		/**
		 *	'/nino/http/output': a page that was drawn while the database was held is the answer "busy" (see guarded())
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackBusy( array &$appData, array &$request ): void {

			if( ( $appData[self::BUSY] ?? false ) !== true )
				return;

			Gate::busy( $appData, $request );

			if( str_starts_with( (string) ( $request['/nino/http/response']['body'] ?? '' ), '[template' ) === true )
				$request['/nino/http/response']['body'] = \Nino\Html::renderSource( $appData, (string) $request['/nino/http/response']['body'], \Nino\Html::context( $appData ) );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	string
		 */
		public static function doBarGuarded( array &$appData, array $args ): string {

			// The page of the busy answer is drawn in the frame after the database was found held: the bar is not asked for, which would wait for the database a second time
			if( ( $appData[self::BUSY] ?? false ) === true )
				return '';

			return self::guarded( $appData, static function() use ( &$appData, $args ): string {

				return self::doBar( $appData, $args );
			} );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	string
		 */
		public static function doProjectsGuarded( array &$appData, array $args ): string {

			return self::guarded( $appData, static function() use ( &$appData, $args ): string {

				return Projects::doProjects( $appData, $args );
			} );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	string
		 */
		public static function doDataGuarded( array &$appData, array $args ): string {

			return self::guarded( $appData, static function() use ( &$appData, $args ): string {

				return Page::doData( $appData, $args );
			} );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	string
		 */
		public static function doPrivacyGuarded( array &$appData, array $args ): string {

			return self::guarded( $appData, static function() use ( &$appData, $args ): string {

				return Page::doPrivacy( $appData, $args );
			} );
		}

		/**
		 *	[crm-portal-gate]...[/crm-portal-gate]
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	string
		 */
		public static function doGate( array &$appData, array $args ): string {

			return self::guarded( $appData, static function() use ( &$appData, $args ): string {

				return self::gated( $appData, static function( array $client ) use ( &$appData, $args ): string {

					return \Nino\Html::renderSource( $appData, (string) ( $args['content'] ?? '' ), \Nino\Html::context( $appData ) );
				} );
			} );
		}

		/**
		 *	Where the request stands before a page of the portal is drawn
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											[ the client, the step of the gate that is pending ('' for none) ]; the client is null for a visitor and for a member of no client
		 */
		public static function standing( array &$appData ): array {

			$client = Accounts::current( $appData );

			return [ $client, $client === null ? '' : Gate::pending( $appData, $client ) ];
		}

		/**
		 *	The area of a page for what the gate says: the door for a visitor, the sentence of the step that is pending for a client that has one, and what the callable draws for a client that may read the page
		 *
		 *	@param		array 		&$appData
		 *	@param		callable	$draw					( array $client ): string, the html of the page
		 *
		 *	@return 	string
		 */
		public static function gated( array &$appData, callable $draw ): string {

			[ $client, $pending ] = self::standing( $appData );

			if( $client === null )
				return self::doDoor( $appData, [] );

			if( $pending !== '' )
				return View::draw( $appData, 'area', [ '[[heading]]' => '', '[[content]]' => View::note( $appData, 'warning', 'info', View::text( $appData, '/feature/crm-portal/gate/'. $pending ) ) ] );

			return View::draw( $appData, 'area', [ '[[heading]]' => '', '[[content]]' => $draw( $client ) ] );
		}

		/**
		 *	An empty state: an icon, the sentence that says what happens next, and the way to the owner - its e-mail address and its phone as links, from the words of the site
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$icon					A name of Icons
		 *	@param		string		$message			Escaped
		 *	@param		string		$classes			Classes of the box beside crm-empty, '' for none
		 *
		 *	@return 	string
		 */
		public static function emptyState( array &$appData, string $icon, string $message, string $classes = '' ): string {

			$mail = self::contactMail( $appData );
			$phone = trim( html_entity_decode( (string) \Nino\Html::resolveTextfill( $appData, '/project/company/contact/phone' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			$number = (string) preg_replace( '/[^0-9+]/', '', $phone );
			$mailLink = $mail !== '' ? View::draw( $appData, 'empty-mail', [ '[[address]]' => View::esc( $mail ) ] ) : '';
			$phoneLink = $number !== '' && $number !== '+' ? View::draw( $appData, 'empty-phone', [ '[[number]]' => View::esc( $number ), '[[phone]]' => View::esc( $phone ) ] ) : '';

			return View::draw( $appData, 'empty', [
				'[[classes]]'	=> $classes === '' ? '' : ' '. View::esc( $classes ),
				'[[icon]]'		=> View::icon( $appData, $icon ),
				'[[message]]'	=> $message,
				'[[contact]]'	=> $mailLink === '' && $phoneLink === '' ? '' : View::draw( $appData, 'empty-contact', [ '[[mail]]' => $mailLink, '[[phone]]' => $phoneLink ] ),
			] );
		}

		/**
		 *	The e-mail address of the owner, from the words of the site
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										'' where the site has none or what it has is no address
		 */
		public static function contactMail( array &$appData ): string {

			$mail = trim( html_entity_decode( (string) \Nino\Html::resolveTextfill( $appData, '/project/company/contact/email' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );

			return filter_var( $mail, FILTER_VALIDATE_EMAIL ) !== false ? $mail : '';
		}

		/**
		 *	Whether a shortcode of the kernel is there to be drawn: a call of a module that the project may not have on (the links of the law, the picker of the language, the switch of light and dark)
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$name
		 *
		 *	@return 	bool
		 */
		public static function drawn( array &$appData, string $name ): bool {

			return in_array( $name, \Nino\Html::shortcodes( $appData ), true ) === true || isset( \Nino\Components::components( $appData )[$name] ) === true;
		}

		/**
		 *	The links of the law of the site, the navigation 'legal' of the kernel, as the portal draws them
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										'' where the kernel has no navigation or the navigation has no link of the law
		 */
		public static function legal( array &$appData ): string {

			if( self::drawn( $appData, 'navigation' ) === false )
				return '';

			$links = trim( \Nino\Html::renderSource( $appData, '[navigation nav="legal" id="crm-legal" callback="/crm/portal/legal"][/navigation]', \Nino\Html::context( $appData ) ) );

			return $links === '' ? '' : View::draw( $appData, 'foot-legal', [ '[[links]]' => $links ] );
		}

		/**
		 *	The switch between light and dark of the feature Modeswitch, where it is there
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string
		 */
		public static function modeSwitch( array &$appData ): string {

			return self::drawn( $appData, 'mode-switch' ) === true ? View::draw( $appData, 'foot-switch', [], [ 'switch' => '[mode-switch icons class="crm-mode"]' ] ) : '';
		}

		/**
		 *	[crm-portal-foot]: the foot of the door, for a visitor, who has no bar: the links of the law of the site, the picker of the language and the switch between light and dark, small, at the foot of the page. A client has them
		 *	in its bar and on the page of its data (and in the navigation where the owner wants them there). Nothing where there is none of them
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	string
		 */
		public static function doFoot( array &$appData, array $args ): string {

			if( ( $appData[self::BUSY] ?? false ) === true )
				return '';

			// A database that another process holds: the page of the busy answer has no foot - whether somebody is signed in cannot be told without it
			try {
				$member = Accounts::current( $appData ) !== null;
			}
			catch( \PDOException $e ) {

				if( Write::busy( $e ) === false )
					throw $e;

				return '';
			}

			if( $member === true )
				return '';

			$legal = self::legal( $appData );
			$lang = self::drawn( $appData, 'localepicker' ) === true ? View::draw( $appData, 'foot-lang', [], [ 'lang' => '[localepicker]' ] ) : '';
			$switch = self::modeSwitch( $appData );

			return $legal. $lang. $switch === '' ? '' : View::draw( $appData, 'foot', [ '[[classes]]' => '', '[[legal]]' => $legal, '[[lang]]' => $lang, '[[switch]]' => $switch ] );
		}

		/**
		 *	'/crm/portal/legal': the links of the navigation 'legal' where the portal draws them - the foot of the pages, the menu and the page of the data, which name this callback in their call - open in a tab of their own: every link
		 *	the navigation drew gets target="_blank" and rel="noopener noreferrer", and after its words a note for a screen reader that it opens in a new tab. On the portal host, where the pages of the site are not, a link to a page of
		 *	the site is the absolute address of the page on the site. The list the navigation drew is all this touches; the module Navigation is not told anything
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed 		&$html				The markup of the navigation
		 *
		 *	@return 	string|null								The markup with the links changed; null for anything that is no markup
		 */
		public static function callbackLegal( array &$appData, mixed &$html ): ?string {

			if( is_string( $html ) === false )
				return null;

			$site = Host::active( $appData ) === true ? \Nino\Html::absoluteUrl( $appData ) : '';
			$note = View::draw( $appData, 'legal-note', [ '[[text]]' => View::text( $appData, '/feature/crm-portal/legal/new-tab' ) ] );

			// Every link opens in a tab of its own, and says so after its words; on the portal host a link to a page of the site is the address of the page on the site
			$html = (string) preg_replace( '~<a\s~i', '${0}target="_blank" rel="noopener noreferrer" ', $html );
			$html = (string) preg_replace_callback( '~</a>~i', static fn( array $end ): string => ' '. $note. $end[0], $html );

			return $site === '' ? $html : (string) preg_replace_callback( '~\bhref=(["\'])(/(?!/)[^"\']*)\1~', static fn( array $href ): string => 'href='. $href[1]. $site. $href[2]. $href[1], $html );
		}

		/**
		 *	[crm-portal-door]: for a visitor the sign-in, for a member the way in
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	string
		 */
		public static function doDoor( array &$appData, array $args ): string {

			$client = Accounts::current( $appData );
			$home = Pages::address( $appData, Pages::HOME );

			if( $client !== null )
				return View::draw( $appData, 'door', [ '[[next]]' => '', '[[form]]' => View::draw( $appData, 'door-enter', [ '[[start]]' => View::esc( Host::href( $appData, $home === '' ? '/' : $home ) ) ] ) ] );

			// A member that belongs to no client has nothing to enter - the start page would lead back to this door: it is told so, and can sign out
			if( \Nino\Modules\Crm::featureOn( $appData, 'members' ) === true && \Nino\Modules\Members::current( $appData ) !== null )
				return View::draw( $appData, 'door', [ '[[next]]' => '', '[[form]]' => View::note( $appData, 'warning', 'info', View::text( $appData, '/feature/crm-portal/door/no-client' ) ) ] );

			if( \Nino\Modules\Crm::featureOn( $appData, 'members' ) === false )
				return View::draw( $appData, 'door', [ '[[next]]' => '', '[[form]]' => '' ] );

			return View::draw( $appData, 'door', [ '[[next]]' => '', '[[form]]' => self::login( $appData ) ] );
		}

		/**
		 *	The form of Members
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string
		 */
		private static function login( array &$appData ): string {

			return \Nino\Html::renderSource( $appData, '[members-login]', \Nino\Html::context( $appData ) );
		}

		/**
		 *	'/nino/http/response': the sign-in page of Members answers as the door of the portal where it was asked for a page of the portal - the request is for a path below the base, its query names one as the page to return to, or the
		 *	portal has a host of its own and this is it. The door is a page of the project; where the file is not there the page of Members stays
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackDoor( array &$appData, array &$request ): void {

			$body = (string) ( $request['/nino/http/response']['body'] ?? '' );

			if( in_array( $body, [ '[template /templates/page-members-login]', '[template /templates/page-members-confirm]' ], true ) === false )
				return;

			if( \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === false )
				return;

			$base = Pages::base( $appData );
			$uri = (string) ( $request['/nino/http/request']['uri'] ?? '' );
			$inside = static fn( string $path ): bool => $base !== '' && ( $path === $base || str_starts_with( $path, $base. '/' ) === true );

			// The sign-in of Members for a page of the portal is answered where the page is (a path below the base) or where the host is the portal's. Members does not say for which page a sign-in was asked (it posts the page it came from, it does not
			// put it in the query), and the link of an invitation is /.members/login?t=...: it is the door of the portal on the host of the portal only - on the site it is the page of Members (the wish to Members is in the report)
			if( $inside( $uri ) === false && Host::active( $appData, $request ) === false )
				return;

			$template = $body === '[template /templates/page-members-login]' ? 'page-portal-signin' : 'page-portal-confirm';

			if( \Nino\Feature::template( $appData, '/templates', $template ) === '' )
				return;

			$request['/nino/http/response']['body'] = '[template /templates/'. $template. ']';

			// The title of the page is the portal's, not the one of the sign-in page of Members: the head of the frame reads it with the uri of the answer, which is the start page of the portal for the door
			$request['/nino/http/response']['uri'] = Pages::HOME;
		}
	}
}

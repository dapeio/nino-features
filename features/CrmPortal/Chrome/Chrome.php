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
	 *
	 *							The bundles /.cache/crm-portal.css and /.cache/crm-portal.js are linked by the frame and so only the pages of the portal load them.
	 *
	 *	@package						Dape/Nino
	 */
	class Chrome {

		/**	The files of the bundles, as paths of the project	*/
		public const string STYLE = '/features/CrmPortal/assets/portal.css';
		public const string SCRIPT = '/features/CrmPortal/assets/portal.js';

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

			\Nino\Feature::shortcode( $appData, 'crm-portal-bar', [ self::class, 'doBar' ], false );
			\Nino\Feature::shortcode( $appData, 'crm-portal-gate', [ self::class, 'doGate' ], true );
			\Nino\Feature::shortcode( $appData, 'crm-portal-data', [ Page::class, 'doData' ], false );
			\Nino\Feature::shortcode( $appData, 'crm-portal-privacy', [ Page::class, 'doPrivacy' ], false );
			\Nino\Feature::shortcode( $appData, 'crm-portal-style', [ self::class, 'doStyle' ], false );
			\Nino\Feature::shortcode( $appData, 'crm-portal-script', [ self::class, 'doScript' ], false );
			\Nino\Feature::shortcode( $appData, 'crm-portal-door', [ self::class, 'doDoor' ], false );

			// The sign-in page of Members is the door of the portal where the sign-in is for a page of the portal
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response', [ self::class, 'callbackDoor' ], 9 );
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response', [ self::class, 'callbackBundle' ], 9 );
			\Nino\Feature::shortcode( $appData, 'crm-portal-actions', [ self::class, 'doActions' ], false );
		}

		/**
		 *	[crm-portal-style]: the link of the bundle of the sheet. It is a shortcode of the package so that a project where the package is off - its pages stay, the unit only adds - links no bundle that is not built
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	string
		 */
		public static function doStyle( array &$appData, array $args ): string {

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

			$request = \Nino\Http::getRequest( $appData );

			return $request === false ? '' : (string) ( $request['/nino/http/response']['uri'] ?? '' );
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
			], [ 'localepicker' => '[localepicker]' ] );

			return $bar. self::band( $appData, $client, $member ). ( $problem === true ? self::dialog( $appData ) : '' ). self::states( $appData );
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
		private static function currentPath( array &$appData ): string {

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
		 *	[crm-portal-gate]...[/crm-portal-gate]
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	string
		 */
		public static function doGate( array &$appData, array $args ): string {

			$client = Accounts::current( $appData );

			if( $client === null )
				return self::doDoor( $appData, [] );

			$pending = Gate::pending( $appData, $client );

			if( $pending !== '' )
				return View::draw( $appData, 'area', [ '[[heading]]' => '', '[[content]]' => View::note( $appData, 'warning', 'info', View::text( $appData, '/feature/crm-portal/gate/'. $pending ) ) ] );

			return View::draw( $appData, 'area', [ '[[heading]]' => '', '[[content]]' => \Nino\Html::renderSource( $appData, (string) ( $args['content'] ?? '' ), \Nino\Html::context( $appData ) ) ] );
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

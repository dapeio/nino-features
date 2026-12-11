<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	use Nino\Modules\Crm\Format;
	use Nino\Modules\Crm\Projects as Core;

	/**
	 *	Projects		The shortcode [crm-portal-projects] of the portal: the projects of the client of the member signed in. Without a project in the query it is the list - the open projects first, the one that was last active
	 *									at the top, the done ones under their own heading - and with ?project=<id> the page of one project: its tabs. A project is one of the client's own or one that is released to the client (a guest: the core lists them
	 *									beside the client's own and the portal marks them).
	 *
	 *									The portal draws what every project has: its name, state, phase, start and description, and what the packages enter - the pills of the list (point pill), what waits for the client (need), the lines of the details
	 *									(fact), the buttons (button), what holds the files back (hold) and the tabs (tab). A project page of the bare portal is the overview alone, and its tab row is not drawn: with the entry of a package it has the overview
	 *									and the tab of the package. The tab that stands open is the one of the query (?tab=<key>), else the first that claims the query (claims), else the overview. Without a script the tabs are links to the page with
	 *									?tab=, and the script of the portal switches the panels where it can; the panels that are not open are hidden in the markup, so that nothing moves when the script takes over.
	 *
	 *									Nothing here is stored or sent, and every value enters the markup escaped. A project of another client and an id that is none are the list with a sentence that the project is unknown. What a package says
	 *									is the package's: it is asked in a try, and an entry that cannot say is left out with a warning, the page is drawn.
	 *
	 *	@package						Dape/Nino
	 */
	class Projects {

		/**	The most rows the short list of the start page shows	*/
		public const int SHORT = 5;

		/**	The tabs the portal itself has	*/
		public const string OVERVIEW = 'overview';

		/**	The project of this request, once it was looked up	*/
		private const string CURRENT = './crm/portal/project';

		/**	The icon of each tab the portal has, and of a tab of a package that gives none	*/
		private const array TAB_ICONS = [ self::OVERVIEW => 'layout-dashboard' ];
		private const string TAB_ICON = 'folder';

		/**
		 *	The projects of the client: its own and the ones released to it, each with guest (whether it is one of the released ones). Nothing where the core has no type of projects
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it
		 *
		 *	@return 	array											The projects as Projects::list() has them, the client's own first
		 */
		public static function of( array &$appData, array $client ): array {

			$own = array_map( static fn( array $project ): array => $project + [ 'guest' => false ], Core::list( $appData, (string) $client['number'] ) );

			return array_merge( $own, array_map( static fn( array $project ): array => $project + [ 'guest' => true ], Core::sharedList( $appData, (int) $client['id'] ) ) );
		}

		/**
		 *	One project of the client by its id: one of its own, or one that is released to it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		string		$id
		 *
		 *	@return 	array|null								As of() has it; null for an id that is none and for the project of another client
		 */
		public static function find( array &$appData, array $client, string $id ): ?array {

			if( preg_match( Core::ID, $id ) !== 1 )
				return null;

			$project = Core::get( $appData, $id );

			if( $project !== null && $project['client'] === (string) $client['number'] )
				return $project + [ 'guest' => false ];

			$guest = Core::shared( $appData, (int) $client['id'], $id );

			return $guest === null ? null : $guest + [ 'guest' => true ];
		}

		/**
		 *	The project the request is about: the one of ?project=<id> where it is the client's. Looked up once for the request; the head of the page and the content both ask
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	array|null								As find() has it; null where the request names none of the client's
		 */
		public static function current( array &$appData, array $client ): ?array {

			$asked = Chrome::query( $appData, 'project' );
			$key = $client['number']. '|'. $asked;

			// The answer is kept with what it was asked for, so that a second request in the same process (a test, a worker) never gets the answer of the first
			if( ( $appData[self::CURRENT]['key'] ?? null ) === $key )
				return $appData[self::CURRENT]['project'];

			$project = $asked === '' ? null : self::find( $appData, $client, $asked );
			$appData[self::CURRENT] = [ 'key' => $key, 'project' => $project ];

			return $project;
		}

		/**
		 *	[crm-portal-projects]: the head of the page and the list, or the page of the project the query names
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	string
		 */
		public static function doProjects( array &$appData, array $args ): string {

			[ $client, $pending ] = Chrome::standing( $appData );

			if( $client === null || $pending !== '' )
				return Chrome::gated( $appData, static fn( array $client ): string => '' );

			$member = \Nino\Modules\Members::current( $appData );
			$project = self::current( $appData, $client );
			$asked = Chrome::query( $appData, 'project' ) !== '' && $project === null;
			$head = $project === null ? self::head( $appData ) : self::path( $appData, $project );

			return $head. Chrome::gated( $appData, static function( array $client ) use ( &$appData, $member, $project, $asked ): string {

				return $project === null ? self::list( $appData, $client, $asked ) : self::page( $appData, $client, (array) $member, $project );
			} );
		}

		/**
		 *	The head of the list: the title of the page and the buttons the packages put there
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string
		 */
		private static function head( array &$appData ): string {

			return View::draw( $appData, 'head', [ '[[title]]' => View::esc( (string) \Nino\Html::resolveTextfill( $appData, '/_nino/webpage'. Pages::PROJECTS. '/title' ) ), '[[actions]]' => Chrome::doActions( $appData, [] ) ] );
		}

		/**
		 *	The head of the page of a project: the path to it, the title read by a screen reader
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$project
		 *
		 *	@return 	string
		 */
		private static function path( array &$appData, array $project ): string {

			$name = View::esc( str_replace( "\0", '', Core::named( (string) $project['id'], (string) $project['title'] ) ) );

			return View::draw( $appData, 'head-path', [
				'[[title]]'		=> $name,
				'[[crumbs]]'	=> View::draw( $appData, 'head-crumbs', [ '[[href]]' => View::esc( View::address( $appData, Pages::PROJECTS ) ), '[[parent]]' => View::esc( (string) \Nino\Html::resolveTextfill( $appData, '/_nino/webpage'. Pages::PROJECTS. '/name' ) ), '[[here]]' => $name ] ),
			] );
		}

		/**
		 *	The address of the page of a project, with the tab
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$id
		 *	@param		string		$tab					'' for none
		 *
		 *	@return 	string										Not escaped; '' where the project has no page for the list
		 */
		public static function address( array &$appData, string $id, string $tab = '' ): string {

			return View::address( $appData, Pages::PROJECTS, '?project='. rawurlencode( $id ). ( $tab === '' ? '' : '&tab='. rawurlencode( $tab ) ) );
		}

		/**
		 *	The pills the packages enter beside the projects of the list: what each says of each project
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	array											A list of key, word (the stem of the two texts), guest and counts (the id of the project => count and last day), in the order of the ranks
		 */
		private static function pills( array &$appData, array $client ): array {

			$pills = [];

			foreach( Slots::list( $appData, 'pill' ) as $entry ) {

				try {
					$counts = call_user_func_array( $entry['counts'], [ &$appData, $client ] );
				}
				catch( \Throwable $e ) {

					if( Slots::rethrows( $e ) === true )
						throw $e;

					trigger_error( 'CrmPortal: what a package counts for the projects ('. $entry['key']. ') could not be told ('. strtok( get_class( $e ), "\0" ). ')', E_USER_WARNING );
					continue;
				}

				$clean = [];

				foreach( is_array( $counts ) === true ? $counts : [] as $id => $count )
					if( is_int( $count['count'] ?? null ) === true && $count['count'] > 0 && preg_match( Core::ID, (string) $id ) === 1 )
						$clean[(string) $id] = [ 'count' => $count['count'], 'last' => is_string( $count['last'] ?? null ) === true && preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $count['last'] ) === 1 ? $count['last'] : '' ];

				if( is_array( $counts ) === false )
					trigger_error( 'CrmPortal: what a package counts for the projects ('. $entry['key']. ') answered no list', E_USER_WARNING );

				$pills[] = [ 'key' => (string) $entry['key'], 'word' => (string) $entry['word'], 'guest' => ( $entry['guest'] ?? false ) === true, 'counts' => $clean ];
			}

			return $pills;
		}

		/**
		 *	The projects of the client in the order of the list, the one that was last active first: the day it began or the latest day a package says it was active in it (a count with a last day), whichever is later
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	array											projects (each with the pills that count something in it) in that order
		 */
		public static function ranked( array &$appData, array $client ): array {

			$projects = self::of( $appData, $client );

			if( $projects === [] )
				return [];

			$pills = self::pills( $appData, $client );
			$active = [];

			foreach( $projects as $index => $project ) {

				$id = (string) $project['id'];
				$active[$id] = (string) $project['started'];
				$projects[$index]['pills'] = [];

				foreach( $pills as $pill )
					if( isset( $pill['counts'][$id] ) === true && ( $project['guest'] === false || $pill['guest'] === true ) ) {
						$projects[$index]['pills'][] = [ 'key' => $pill['key'], 'word' => $pill['word'] ] + $pill['counts'][$id];
						$active[$id] = max( $active[$id], $pill['counts'][$id]['last'] );
					}
			}

			// The latest day first; of two on a day the newer project (the list has it first already) - a stable sort keeps it so
			usort( $projects, static fn( array $a, array $b ): int => strcmp( $active[(string) $b['id']], $active[(string) $a['id']] ) );

			return $projects;
		}

		/**
		 *	The tone of the pill of a project: one that runs is positive, one that is done is over
		 *
		 *	@param		bool			$done
		 *
		 *	@return 	string
		 */
		private static function tone( bool $done ): string {

			return $done === true ? 'muted' : 'success';
		}

		/**
		 *	The pill of the phase a project is in: none for a project without one, and none for a project that is done - its state says so, and says it before anything. The word is the title the element of the phase has in
		 *	the language of the page (another language's where it has none of its own), the word of the portal for a phase without a title (the key of a phase of one's own)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$project
		 *
		 *	@return 	string										Markup; '' for none
		 */
		private static function phase( array &$appData, array $project ): string {

			if( $project['done'] === true || $project['guest'] === true || ( $project['phase'] ?? '' ) === '' )
				return '';

			foreach( Core::phases( $appData, \Nino\Locales::getCurrentLocale( $appData ) ) as $phase ) {

				if( $phase['key'] !== $project['phase'] )
					continue;

				$word = match( true ) {
					$phase['title'] !== '' => View::esc( (string) $phase['title'] ),
					in_array( $phase['key'], Core::PHASES, true ) === true => View::text( $appData, '/feature/crm-portal/projects/phase-'. $phase['key'] ),
					default => View::esc( (string) $phase['key'] ),
				};

				return View::draw( $appData, 'project-phase', [ '[[phase]]' => View::esc( (string) $phase['key'] ), '[[word]]' => $word ] );
			}

			return '';
		}

		/**
		 *	The list of the client's projects, the one that was last active first
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		bool			$unknown			Say that the project asked for is none of the client's
		 *
		 *	@return 	string
		 */
		private static function list( array &$appData, array $client, bool $unknown ): string {

			$say = $unknown === true ? View::draw( $appData, 'projects-unknown' ) : '';
			$projects = self::ranked( $appData, $client );
			$note = App::note( $appData );

			if( $projects === [] )
				return $note. View::draw( $appData, 'projects-empty', [ '[[unknown]]' => $say, '[[empty]]' => Chrome::emptyState( $appData, 'folder', View::text( $appData, '/feature/crm-portal/projects/none' ), 'crm-projects__empty' ) ] );

			$rows = [ 'open' => '', 'done' => '' ];
			$total = [ 'open' => 0, 'done' => 0 ];

			foreach( $projects as $project ) {

				$state = $project['done'] === true ? 'done' : 'open';
				$rows[$state] .= self::row( $appData, $project );
				++$total[$state];
			}

			// The filter is for the whole list, and a list of one state has nothing to filter
			$filtered = $total['open'] > 0 && $total['done'] > 0;
			$chosen = $filtered === true ? self::chosenState( $appData ) : '';
			$all = $total['open'] + $total['done'];
			$shown = $chosen === '' ? $all : $total[$chosen];
			$word = static function( int $number ) use ( &$appData ): string {

				return $number. ' '. View::text( $appData, '/feature/crm-portal/projects/project-'. ( $number === 1 ? 'one' : 'many' ) );
			};

			return $note. View::draw( $appData, 'projects', [
				'[[classes]]'	=> '',
				'[[unknown]]'	=> $say,
				'[[filter]]'	=> $filtered === true ? self::filter( $appData, $chosen ) : '',
				'[[total]]'		=> $filtered === true ? View::draw( $appData, 'projects-total', [ '[[all]]' => $word( $all ), '[[count]]' => $shown === $all ? $word( $all ) : View::text( $appData, '/feature/crm-portal/projects/shown', [ '{shown}' => (string) $shown, '{total}' => (string) $all ] ) ] ) : '',
				'[[open]]'		=> $rows['open'] === '' ? '' : View::draw( $appData, 'projects-open', [ '[[rows]]' => $rows['open'], '[[hidden]]' => $chosen === 'done' ? ' hidden' : '' ] ),
				'[[done]]'		=> $rows['done'] === '' ? '' : View::draw( $appData, 'projects-done', [ '[[rows]]' => $rows['done'], '[[hidden]]' => $chosen === 'open' ? ' hidden' : '' ] ),
			] );
		}

		/**
		 *	The state of the projects the address asks for: ?status=active is the projects that run, ?status=done those that are done. Any other value, and a value that is no text, is all of them
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										open, done; '' for all
		 */
		private static function chosenState( array &$appData ): string {

			return [ 'active' => 'open', 'done' => 'done' ][Chrome::query( $appData, 'status' )] ?? '';
		}

		/**
		 *	The pills over the list of projects: All, Active and Completed, the one the address names pressed (All for none). They stand hidden - the script shows them and filters the list; without it the address is the filter and
		 *	the list is as it says
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$chosen				open, done or '' for all
		 *
		 *	@return 	string										Markup
		 */
		private static function filter( array &$appData, string $chosen ): string {

			$pills = '';

			foreach( [ 'all' => '', 'active' => 'open', 'done' => 'done' ] as $name => $state )
				$pills .= View::draw( $appData, 'filter-pill', [
					'[[name]]'		=> $name,
					'[[label]]'		=> View::text( $appData, '/feature/crm-portal/filter/'. $name ),
					'[[state]]'		=> $state,
					'[[pressed]]'	=> $state === $chosen ? 'true' : 'false',
				] );

			return View::draw( $appData, 'projects-filter', [ '[[pills]]' => $pills ] );
		}

		/**
		 *	One row of the list: a card that links the page of the project
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$project			As ranked() has it
		 *
		 *	@return 	string
		 */
		public static function row( array &$appData, array $project ): string {

			$id = (string) $project['id'];
			$day = Format::day( (string) $project['started'], \Nino\Locales::getCurrentLocale( $appData ) );
			$state = $project['done'] === true ? 'done' : 'open';
			$counts = '';

			foreach( (array) ( $project['pills'] ?? [] ) as $pill )
				$counts .= View::draw( $appData, 'project-count', [ '[[kind]]' => View::esc( $pill['key'] ), '[[number]]' => (string) $pill['count'], '[[word]]' => View::text( $appData, $pill['word']. '-'. ( $pill['count'] === 1 ? 'one' : 'many' ) ) ] );

			return View::draw( $appData, 'project-row', [
				'[[id]]'			=> View::esc( $id ),
				'[[state]]'		=> $state,
				'[[tone]]'		=> self::tone( $project['done'] === true ),
				'[[href]]'		=> View::esc( self::address( $appData, $id ) ),
				'[[title]]'		=> View::esc( str_replace( "\0", '', (string) $project['title'] ) ),
				'[[no]]'			=> View::draw( $appData, 'project-no', [ '[[label]]' => View::esc( Core::label( $id ) ) ] ),
				'[[phase]]'		=> self::phase( $appData, $project ),
				'[[guest]]'		=> $project['guest'] === true ? View::draw( $appData, 'project-guest' ) : '',
				'[[started]]'	=> $day === '' ? '' : View::draw( $appData, 'project-started', [ '[[iso]]' => View::esc( (string) $project['started'] ), '[[date]]' => View::esc( $day ) ] ),
				'[[counts]]'	=> $counts,
				'[[word]]'		=> View::text( $appData, '/feature/crm-portal/projects/state-'. $state ),
			] );
		}

		/**
		 *	The tabs of the page of a project: the overview, and the tabs of the packages that say they are shown
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *	@param		array 		&$context
		 *
		 *	@return 	array											A list of name, label (a text, escaped), icon, entry (null for the overview), count and fresh
		 */
		private static function tabs( array &$appData, array $client, array $project, array &$context ): array {

			$tabs = [ [ 'name' => self::OVERVIEW, 'label' => View::text( $appData, '/feature/crm-portal/project/tab-overview' ), 'icon' => self::TAB_ICONS[self::OVERVIEW], 'entry' => null, 'count' => 0, 'fresh' => 0 ] ];

			foreach( Slots::list( $appData, 'tab' ) as $entry ) {

				// What a package says of its tab is asked in a try: a tab that cannot say is left out, the page is drawn
				try {
					$shown = isset( $entry['when'] ) === false || call_user_func_array( $entry['when'], [ &$appData, $client, $project ] ) === true;
					$count = $shown === true && isset( $entry['count'] ) === true ? call_user_func_array( $entry['count'], [ &$appData, $client, $project ] ) : 0;
					$fresh = $shown === true && isset( $entry['fresh'] ) === true ? call_user_func_array( $entry['fresh'], [ &$appData, $client, $project ] ) : 0;
				}
				catch( \Throwable $e ) {

					if( Slots::rethrows( $e ) === true )
						throw $e;

					trigger_error( 'CrmPortal: a tab of a project ('. $entry['key']. ') could not be told ('. strtok( get_class( $e ), "\0" ). ')', E_USER_WARNING );
					continue;
				}

				if( $shown === false )
					continue;

				$tabs[] = [ 'name' => (string) $entry['key'], 'label' => View::text( $appData, (string) $entry['word'] ), 'icon' => isset( $entry['icon'] ) === true && Icons::known( $appData, (string) $entry['icon'] ) === true ? (string) $entry['icon'] : self::TAB_ICON, 'entry' => $entry, 'count' => is_int( $count ) === true && $count > 0 ? $count : 0, 'fresh' => is_int( $fresh ) === true && $fresh > 0 ? $fresh : 0 ];
			}

			return $tabs;
		}

		/**
		 *	The tab that stands open: the one the query names, else the first that claims the query, else the overview
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$tabs					As tabs() has them
		 *	@param		array 		&$context
		 *
		 *	@return 	string										The name of the tab
		 */
		private static function open( array &$appData, array $tabs, array &$context ): string {

			$asked = Chrome::query( $appData, 'tab' );

			if( $asked !== '' && in_array( $asked, array_column( $tabs, 'name' ), true ) === true )
				return $asked;

			$request = \Nino\Http::getRequest( $appData );
			$query = [];

			foreach( $request === false || is_array( $request['/nino/http/request']['query'] ?? null ) === false ? [] : $request['/nino/http/request']['query'] as $name => $value )
				if( is_string( $value ) === true )
					$query[(string) $name] = $value;

			foreach( $tabs as $tab ) {

				if( $tab['entry'] === null || isset( $tab['entry']['claims'] ) === false )
					continue;

				try {

					if( call_user_func_array( $tab['entry']['claims'], [ &$appData, $query, &$context ] ) === true )
						return $tab['name'];
				}
				catch( \Throwable $e ) {

					if( Slots::rethrows( $e ) === true )
						throw $e;

					trigger_error( 'CrmPortal: a tab of a project ('. $tab['name']. ') could not say what it claims ('. strtok( get_class( $e ), "\0" ). ')', E_USER_WARNING );
				}
			}

			return self::OVERVIEW;
		}

		/**
		 *	The page of one project: its overview, and its tabs where a package entered one
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$member
		 *	@param		array 		$project			As find() has it
		 *
		 *	@return 	string
		 */
		private static function page( array &$appData, array $client, array $member, array $project ): string {

			$context = Slots::context( $appData, $client, $member, 'project', $project );
			$tabs = self::tabs( $appData, $client, $project, $context );
			$open = self::open( $appData, $tabs, $context );
			$id = (string) $project['id'];
			$items = '';
			$sections = '';

			foreach( $tabs as $tab ) {

				$content = $tab['entry'] === null ? self::overview( $appData, $client, $project, $context ) : self::tabContent( $appData, $client, $project, $context, $tab['entry'] );
				$current = $tab['name'] === $open;
				$number = $tab['fresh'] > 0 ? View::draw( $appData, 'project-tab-new', [ '[[number]]' => (string) $tab['fresh'] ] ) : ( $tab['count'] > 0 ? View::draw( $appData, 'project-tab-count', [ '[[number]]' => (string) $tab['count'] ] ) : '' );

				$items .= View::draw( $appData, 'project-tab', [
					'[[name]]'			=> View::esc( $tab['name'] ),
					'[[href]]'			=> View::esc( self::address( $appData, $id, $tab['name'] ) ),
					'[[active]]'		=> $current === true ? ' crm-is-active' : '',
					'[[current]]'		=> $current === true ? ' aria-current="true"' : '',
					'[[icon]]'			=> View::icon( $appData, $tab['icon'] ),
					'[[label]]'			=> $tab['label'],
					'[[announce]]'	=> $tab['fresh'] > 0 ? ', '. $tab['fresh']. ' '. View::text( $appData, '/feature/crm-portal/project/tab-new' ) : '',
					'[[count]]'			=> $number,
				] );
				$sections .= View::draw( $appData, 'project-section', [
					'[[name]]'		=> View::esc( $tab['name'] ),
					'[[hidden]]'	=> $current === true ? '' : ' hidden',
					'[[label]]'		=> $tab['label'],
					'[[content]]'	=> $content,
				] );
			}

			return View::draw( $appData, 'project', [
				'[[id]]'			=> View::esc( $id ),
				'[[state]]'		=> $project['done'] === true ? 'done' : 'open',
				'[[tabs]]'		=> count( $tabs ) > 1 ? View::draw( $appData, 'project-tabs', [ '[[items]]' => $items ] ) : '',
				'[[sections]]'	=> $sections,
			] );
		}

		/**
		 *	What a tab of a package holds: what the package draws, or nothing where it cannot
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *	@param		array 		&$context
		 *	@param		array 		$entry				The tab
		 *
		 *	@return 	string
		 */
		private static function tabContent( array &$appData, array $client, array $project, array &$context, array $entry ): string {

			try {
				return (string) call_user_func_array( $entry['content'], [ &$appData, $client, $project, &$context ] );
			}
			catch( \Throwable $e ) {

				if( Slots::rethrows( $e ) === true )
					throw $e;

				trigger_error( 'CrmPortal: a tab of a project ('. $entry['key']. ') could not be drawn ('. strtok( get_class( $e ), "\0" ). ')', E_USER_WARNING );

				return '';
			}
		}

		/**
		 *	The strings the entries of a point answer for a project, one each, in the order of their ranks; one that cannot say is left out with a warning
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$point
		 *	@param		string		$field
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *	@param		array 		&$context
		 *
		 *	@return 	array											A list of key and html; an answer that is no text, or is empty, is none
		 */
		private static function said( array &$appData, string $point, string $field, array $client, array $project, array &$context ): array {

			$said = [];

			foreach( Slots::list( $appData, $point ) as $entry ) {

				try {
					$html = call_user_func_array( $entry[$field], [ &$appData, $client, $project, &$context ] );
				}
				catch( \Throwable $e ) {

					if( Slots::rethrows( $e ) === true )
						throw $e;

					trigger_error( 'CrmPortal: an entry of the point '. $point. ' ('. $entry['key']. ') could not be told ('. strtok( get_class( $e ), "\0" ). ')', E_USER_WARNING );
					continue;
				}

				if( is_string( $html ) === false )
					trigger_error( 'CrmPortal: an entry of the point '. $point. ' ('. $entry['key']. ') answered no text', E_USER_WARNING );
				else if( trim( $html ) !== '' )
					$said[] = [ 'key' => (string) $entry['key'], 'html' => $html, 'entry' => $entry ];
			}

			return $said;
		}

		/**
		 *	The sentence where the files of a project are held back: the entry of the point hold that has the key of what holds them says it, else the portal says what the core says of it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *
		 *	@return 	string
		 */
		private static function hold( array &$appData, array $client, array $project ): string {

			$held = Core::waiting( $appData, (string) $project['id'], (int) $client['id'] );

			if( $held === null )
				return '';

			$entry = Slots::find( $appData, 'hold', (string) ( $held['key'] ?? '' ) );
			$said = null;

			if( $entry !== null ) {

				try {
					$said = call_user_func_array( $entry['note'], [ &$appData, $project, $held ] );
				}
				catch( \Throwable $e ) {

					if( Slots::rethrows( $e ) === true )
						throw $e;

					trigger_error( 'CrmPortal: what holds the files of a project back ('. $entry['key']. ') could not be told ('. strtok( get_class( $e ), "\0" ). ')', E_USER_WARNING );
				}
			}

			$text = is_array( $said ) === true && is_string( $said['text'] ?? null ) === true && trim( $said['text'] ) !== '' ? $said['text'] : View::plain( $appData, '/feature/crm-portal/project/held' ). ' '. (string) ( $held['label'] ?? '' );
			$href = is_array( $said ) === true && is_string( $said['href'] ?? null ) === true && Host::local( $said['href'] ) === true ? $said['href'] : '';
			$link = $href !== '' && is_string( $said['link'] ?? null ) === true && trim( $said['link'] ) !== '' ? View::draw( $appData, 'project-hold-link', [ '[[href]]' => View::esc( $href ), '[[text]]' => View::esc( $said['link'] ) ] ) : '';

			return View::draw( $appData, 'project-hold', [ '[[icon]]' => View::icon( $appData, 'clock' ), '[[text]]' => View::esc( $text ), '[[link]]' => $link ] );
		}

		/**
		 *	The overview of a project: its name, the line of its badges, its description, what holds the files back, what waits for the client, the buttons and the details
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *	@param		array 		&$context
		 *
		 *	@return 	string
		 */
		private static function overview( array &$appData, array $client, array $project, array &$context ): string {

			$day = Format::day( (string) $project['started'], \Nino\Locales::getCurrentLocale( $appData ) );
			$state = $project['done'] === true ? 'done' : 'open';
			$since = $day === '' ? '' : View::draw( $appData, 'head-since', [ '[[iso]]' => View::esc( (string) $project['started'] ), '[[date]]' => View::esc( $day ) ] );
			$guest = $project['guest'] === true ? View::draw( $appData, 'project-guest' ) : '';

			$needs = '';

			foreach( self::said( $appData, 'need', 'items', $client, $project, $context ) as $need )
				$needs .= View::draw( $appData, 'project-need', [ '[[item]]' => $need['html'] ] );

			$buttons = '';

			foreach( self::said( $appData, 'button', 'button', $client, $project, $context ) as $button )
				$buttons .= $button['html'];

			$facts = [ [ 'number', View::text( $appData, '/feature/crm-portal/project/fact-number' ), View::esc( Core::label( (string) $project['id'] ) ) ] ];

			if( $project['guest'] === false )
				$facts[] = [ 'client', View::text( $appData, '/feature/crm-portal/project/fact-client' ), View::esc( str_replace( "\0", '', (string) ( $client['company'] !== '' ? $client['company'] : $client['name'] ) ) ) ];

			if( $day !== '' )
				$facts[] = [ 'started', View::text( $appData, '/feature/crm-portal/project/fact-started' ), View::draw( $appData, 'fact-day', [ '[[iso]]' => View::esc( (string) $project['started'] ), '[[date]]' => View::esc( $day ) ] ) ];

			if( self::phase( $appData, $project ) !== '' )
				$facts[] = [ 'phase', View::text( $appData, '/feature/crm-portal/project/fact-phase' ), self::phase( $appData, $project ) ];

			foreach( self::said( $appData, 'fact', 'value', $client, $project, $context ) as $fact )
				$facts[] = [ $fact['key'], View::text( $appData, (string) $fact['entry']['label'] ), $fact['html'] ];

			$rows = '';

			foreach( $facts as [ $name, $label, $value ] )
				$rows .= View::draw( $appData, 'overview-row', [ '[[name]]' => View::esc( (string) $name ), '[[label]]' => $label, '[[value]]' => $value ] );

			$description = trim( (string) $project['description'] );

			return View::draw( $appData, 'project-overview', [
				'[[title]]'				=> View::esc( str_replace( "\0", '', (string) $project['title'] ) ),
				'[[badge]]'				=> View::draw( $appData, 'head-badge', [ '[[tone]]' => self::tone( $project['done'] === true ), '[[state]]' => View::text( $appData, '/feature/crm-portal/projects/state-'. $state ), '[[extra]]' => $guest, '[[since]]' => $since ] ),
				'[[description]]'	=> $description === '' ? '' : View::draw( $appData, 'project-description', [ '[[text]]' => nl2br( View::esc( str_replace( "\0", '', $description ) ), false ) ] ),
				'[[hold]]'				=> self::hold( $appData, $client, $project ),
				'[[needs]]'				=> $needs === '' ? '' : View::draw( $appData, 'project-needs', [ '[[items]]' => $needs ] ),
				'[[actions]]'			=> $buttons === '' ? '' : View::draw( $appData, 'project-actions', [ '[[buttons]]' => $buttons ] ),
				'[[rows]]'				=> $rows,
			] );
		}
	}
}

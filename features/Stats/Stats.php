<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\\Stats						see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Stats							Page-view counting without any personal data: no cookie,
	 *										no ip address, no fingerprint, nothing kept per visitor -
	 *										only counts. Registers on '/nino/http/response' at
	 *										priority 8, ie. before Modules\Cache answers a hit at
	 *										priority 9 (see Cache::init()), so a cached page is still
	 *										counted every time it is served. Counted per calendar day
	 *										into one file per month under /data/stats/ - views per
	 *										uri, views per referrer host, and a total - written
	 *										through \Nino\Filesystem::mutate() (locked, atomic), one
	 *										mutate per counted view. There is no
	 *										unique-visitor number: telling one visitor from another
	 *										would be personal data. Only pages are counted, and only
	 *										pages are shown: see isPage(). A page whose route has a
	 *										response callback of its own is counted once its answer
	 *										is finished, and not when that answer carries the
	 *										directive private in its Cache-Control: such an answer
	 *										is for one visitor and often has a secret in its address
	 *										(the token of a signup), so it is not counted (see
	 *										callbackOutput()).
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Stats {

		public const string KEY = 'stats';

		public const string STORAGE_DIR = '/data/stats';

		// A distinct uri beyond the configured maxUris budget is folded into
		// this single bucket instead of its own key - an ellipsis is never a
		// real path, so it cannot collide with one
		public const string OVERFLOW_URI = '/…';

		// The same for the referrer hosts of a day: MAX_REFERRERS of them are kept
		// under their own names, and every further one is counted in this bucket.
		// An ellipsis is no name a host can have - a Referer that spells one
		// anyway is counted here too, with the others that are no row of their own
		public const string OVERFLOW_REFERRER = '…';

		// How many referrer hosts a day keeps under their own names. A constant
		// of its own and not the maxUris setting: how many pages a site has varies
		// by orders of magnitude, which is what that setting is for, while how
		// many sites link to it in one day does not - and the hosts are what a
		// visitor sends, whatever the site is like
		private const int MAX_REFERRERS = 500;

		// The longest a host is kept, in bytes: 253 is the most a name can have in
		// DNS, and no browser sends a longer one - what is longer was written by hand
		private const int MAX_HOST_LENGTH = 253;

		// The longest a uri is kept under its own name, in bytes - the same
		// bound as a host's, and nothing a site has is longer: a longer one is
		// counted in OVERFLOW_URI, the way a host past the budget is, because a
		// day of them would fill the month's file through their length where
		// maxUris stops their number. A visitor sends the uri as freely as the
		// host, and a request line is what the web server allows, not this
		private const int MAX_URI_LENGTH = 253;

		// The Dashboard tile: the days of its course, the days of its count, the pages it lists
		private const int TILE_DAYS = 30;
		private const int TILE_WEEK = 7;
		private const int TILE_ROWS = 3;

		// What a uri ending in one of these is: a file a crawler or a browser
		// fetches, not a page somebody reads. Counted neither by the counter
		// nor by the panel - the declared Content-Type decides first, this is
		// for the route that declares none (a hand-written /feed.xml)
		private const array FILE_EXTENSIONS = [ 'txt', 'xml', 'json', 'rss', 'atom', 'webmanifest' ];

		/**
		 *	The /_admin screen this feature brings along - collected by
		 *	Admin::panels() through Modules::collect(), so it appears in the
		 *	workbench exactly while this feature is active
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array										Panel class names
		 */
		public static function adminPanels( array &$appData ): array {
			return [ \Nino\Modules\Stats\Admin::class ];
		}

		/**
		 *	Register the counter at priority 8 - one below Modules\Cache's
		 *	own priority 9 handler on the same hook (see that class'
		 *	callbackResponse()), so this runs and counts the view before a
		 *	cache hit answers the request and ends it. A visitor answered
		 *	from the cache is therefore still one view; only the render
		 *	itself is skipped.
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response', [ self::class, 'callbackCount' ], 8 );

			// 9 is the last priority there is (a number above it is read as 5, see \Nino\Callbacks::registerCallback()): after the
			// callbacks that set a header at the default priority 5, which is where a page of a feature sets its Cache-Control
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/output', [ self::class, 'callbackOutput' ], 9 );
		}

		/**
		 *	Count one qualifying view. Never throws, never fails the
		 *	response: a storage problem is left to \Nino\Filesystem::mutate()'s
		 *	own false return, silently skipped here the same way a dropped
		 *	page view is - a visitor's page must never turn into a 500
		 *	because a stats file could not be written.
		 *
		 *	What a visitor chooses reaches the month's file, which is read and
		 *	written again for every view, and it is bounded in part: the number
		 *	of uris by the maxUris setting and the number of referrer hosts by
		 *	MAX_REFERRERS - a view beyond a budget is counted in a bucket of its
		 *	own (OVERFLOW_URI, OVERFLOW_REFERRER) - and the length of a host by
		 *	MAX_HOST_LENGTH (see _referrerHost()) and the length of a uri by
		 *	MAX_URI_LENGTH - a longer one is counted in OVERFLOW_URI rather than
		 *	under a name of its own. A view is counted before the route's own
		 *	callback runs, so a path below a wildcard route that the route then
		 *	answers with a 404 - a post nobody has - is counted as the 200 it
		 *	still is at priority 8; a route that has a callback of its own is the
		 *	one exception, counted by callbackOutput() with the status it ends in
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current request
		 *
		 *	@return 	void
		 */
		public static function callbackCount( array &$appData, array &$request ): void {

			if( self::_countable( $appData, $request ) === false )
				return;

			// A page whose route has a callback of its own is never answered from the cache (Cache::_cacheable() leaves it out
			// by this very test), so it is no hit that ends at the response stage, and its answer is finished only on
			// '/nino/http/output': the kernel gives every answer Cache-Control no-store and a feature sets its own value
			// there (measured: the signup page of CrmWorkshops sends private, no-store from its output callback). It is decided
			// here and written there
			if( isset( $appData['./nino/callbacks'][ '/nino/http/response/'. ( $request['/nino/http/request']['method'] ?? '' ). ':/'. ( $request['/nino/http/response']['uri'] ?? '' ) ] ) === true ) {
				$request['./stats/pending'] = true;
				return;
			}

			self::_write( $appData, $request );
		}

		/**
		 *	Count the page whose view callbackCount() decided on and left pending, after its answer is finished: still a
		 *	200 and with no private directive in its Cache-Control. An answer marked private is for one visitor and often
		 *	carries a secret in its address - the token of a signup is the credential of one participant - and the panel
		 *	shows every counted uri to whoever may read the statistics, so such an answer is not counted and its uri is never
		 *	stored. no-store says nothing here, the kernel sends it with every answer. Registered at the last priority of
		 *	'/nino/http/output'.
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current request
		 *
		 *	@return 	void
		 */
		public static function callbackOutput( array &$appData, array &$request ): void {

			if( ( $request['./stats/pending'] ?? false ) !== true )
				return;

			unset( $request['./stats/pending'] );

			if( (int) ( $request['/nino/http/response']['statusCode'] ?? 0 ) !== 200 || self::_isPrivate( (array) ( $request['/nino/http/response']['header'] ?? [] ) ) === true )
				return;

			self::_write( $appData, $request );
		}

		/**
		 *	Whether a response header carries the directive private in its Cache-Control: the name in any case, the value a list of
		 *	directives in any case, each compared whole - x-private is another directive, and private="Set-Cookie" is private
		 *
		 *	@param		array 		$header
		 *
		 *	@return 	bool
		 */
		private static function _isPrivate( array $header ): bool {

			foreach( $header as $name => $value ) {

				if( strtolower( (string) $name ) !== 'cache-control' )
					continue;

				foreach( explode( ',', is_array( $value ) === true ? implode( ',', $value ) : (string) $value ) as $directive )
					if( strtolower( trim( explode( '=', $directive, 2 )[0] ) ) === 'private' )
						return true;
			}

			return false;
		}

		/**
		 *	Write one view of this request's uri and referrer host into the month's file - the one way both of the counting
		 *	paths end in
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$request
		 *
		 *	@return 	void
		 */
		private static function _write( array &$appData, array $request ): void {

			$uri 			= (string) ( $request['/nino/http/request']['uri'] ?? '' );
			$referrer	= self::_referrerHost( $request );
			$maxUris	= (int) \Nino\Features::setting( $appData, self::KEY, 'maxUris', 500 );

			$day	= date( 'Y-m-d' );
			$path	= self::STORAGE_DIR. '/'. date( 'Y-m' ). '.php';

			$isNewDay = false;

			\Nino\Filesystem::mutate( $appData, $path, function( array $state ) use ( $day, $uri, $referrer, $maxUris, &$isNewDay ): array {

				if( is_array( $state['days'] ?? null ) === false )
					$state['days'] = [];

				if( isset( $state['days'][$day] ) === false ) {
					$isNewDay = true;
					$state['days'][$day] = [ 'total' => 0, 'uris' => [], 'referrers' => [] ];
				}

				$day_ = $state['days'][$day];
				$day_['total'] = (int) ( $day_['total'] ?? 0 ) + 1;

				$uris = is_array( $day_['uris'] ?? null ) ? $day_['uris'] : [];
				if( isset( $uris[$uri] ) === true )
					$uris[$uri]++;
				elseif( count( $uris ) < $maxUris && strlen( $uri ) <= self::MAX_URI_LENGTH )
					$uris[$uri] = 1;
				else
					$uris[self::OVERFLOW_URI] = (int) ( $uris[self::OVERFLOW_URI] ?? 0 ) + 1;
				$day_['uris'] = $uris;

				if( $referrer !== '' ) {
					$referrers = is_array( $day_['referrers'] ?? null ) ? $day_['referrers'] : [];
					if( isset( $referrers[$referrer] ) === true )
						$referrers[$referrer]++;
					elseif( count( $referrers ) < self::MAX_REFERRERS )
						$referrers[$referrer] = 1;
					else
						$referrers[self::OVERFLOW_REFERRER] = (int) ( $referrers[self::OVERFLOW_REFERRER] ?? 0 ) + 1;
					$day_['referrers'] = $referrers;
				}

				$state['days'][$day] = $day_;

				return $state;
			}, [ 'days' => [] ] );

			// Checked after the write, not before: two views racing the same
			// new day both see it missing under mutate()'s own lock, but only
			// the write that actually happened should trigger the sweep -
			// prune() itself is idempotent, so running it twice costs nothing
			// beyond a wasted glob()
			if( $isNewDay === true )
				self::_prune( $appData, (int) \Nino\Features::setting( $appData, self::KEY, 'retentionMonths', 13 ) );
		}

		/**
		 *	Every month that has a stats file, newest first - what the panel's
		 *	month selector offers
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array										[ 'YYYY-MM', ... ], newest first
		 */
		public static function months( array &$appData ): array {

			$dir = \Nino\Filesystem::path( $appData, self::STORAGE_DIR );
			$months = [];

			foreach( glob( $dir. '/*.php' ) ?: [] as $file ) {
				$name = basename( $file, '.php' );
				if( preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/D', $name ) === 1 )
					$months[] = $name;
			}

			rsort( $months, SORT_STRING );

			return $months;
		}

		/**
		 *	One month's stored state, read as it is - the panel does the
		 *	aggregating (top uris/referrers, the day list)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$month				'YYYY-MM'
		 *
		 *	@return 	array|null							{ days: { 'YYYY-MM-DD': { total, uris, referrers } } }, null for a malformed month
		 */
		public static function monthData( array &$appData, string $month ): ?array {

			if( preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/D', $month ) !== 1 )
				return null;

			$state = \Nino\Filesystem::getFileContent( $appData, self::STORAGE_DIR. '/'. $month. '.php', [ 'days' => [] ] );

			if( is_array( $state ) === false )
				return [ 'days' => [] ];

			if( is_array( $state['days'] ?? null ) === false )
				$state['days'] = [];

			return $state;
		}

		/**
		 *	Whether a uri is a page - something a visitor reads - rather than a
		 *	file the site also answers, robots.txt and sitemap.xml among them.
		 *	What the counter does not count from now on, and what the panel and
		 *	the tile leave out of the months that were counted before: the file
		 *	hits of those stay on disk as they were, and are simply not shown.
		 *
		 *	The route decides, the way the request did (\Nino\Http::requestRoute(),
		 *	wildcard routes included): a route that declares a Content-Type other
		 *	than text/html is a file, whatever its address. A route that declares
		 *	none is looked at by its last segment - txt, xml, json, rss, atom and
		 *	webmanifest are files - and an address no route answers any more
		 *	counts as the page it was. Not the extension alone: '/v1.2-release-notes'
		 *	has one to pathinfo(), and is a page.
		 *
		 *	A JSON endpoint that declares no Content-Type on its route still
		 *	counts, then, unless it ends in .json: a route that answers anything
		 *	but a page says so by declaring its Content-Type.
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$uri					As counted: the request path
		 *
		 *	@return 	bool
		 */
		public static function isPage( array &$appData, string $uri ): bool {

			if( $uri === self::OVERFLOW_URI )
				return true;

			$route = \Nino\Http::requestRoute( $appData, $uri, 'GET' );

			return \Nino\Http::answersHtml( is_array( $route ) === true ? $route : [] ) === true
				&& self::_isFile( $uri ) === false;
		}

		/**
		 *	The Dashboard tile, in the two forms one answer carries: value and
		 *	label for the list of the Dashboard and for a kernel that reads
		 *	nothing else, and tiles for one that offers rich tiles - the views of
		 *	the last 7 days (today included) as the count, the views of 7 and of
		 *	30 days as figures, the 30 days as a course, oldest first, and the
		 *	three pages read most in them, each with its views. All of it comes
		 *	from one reading of the month files, counted by the rules of the
		 *	panel (see _collect()). A page goes out under its title as the panel
		 *	shows it, or its address where it has none, as the text of a row.
		 *
		 *	Until a month has been counted there is nothing to say: no count and no
		 *	course - a 0 would say that nothing was read, when nothing was counted
		 *	yet - and one figure, a dash with that word.
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array										{ value, label, tiles }
		 */
		public static function summary( array &$appData ): array {

			$label		= '/_admin/stats/label/tile';
			$address	= \Nino\AdminAddress::of( 'stats' );

			if( self::months( $appData ) === [] )
				return [
					'value'	=> '–',
					'label'	=> $label,
					'tiles'	=> [ [
						'key'			=> 'summary',
						'label'		=> $label,
						'figures'	=> [ [ 'value' => '–', 'label' => '/_admin/stats/label/none' ] ],
						'perm'		=> \Nino\Modules\Stats\Admin::VIEW_PERM,
					] ],
				];

			$counted	= self::_collect( $appData, self::TILE_DAYS );
			$week		= (string) array_sum( array_slice( $counted['series'], -self::TILE_WEEK ) );
			$rows		= [];
			$fills	= [];

			// The overflow bucket is the pages the file had no room for, not a page
			foreach( array_slice( array_diff_key( $counted['uris'], [ self::OVERFLOW_URI => 0 ] ), 0, self::TILE_ROWS, true ) as $uri => $views ) {

				$title = \Nino\Modules\Stats\Admin::title( $appData, (string) $uri, $fills );
				$rows[] = [ 'label' => $title !== '' ? $title : (string) $uri, 'hint' => (string) $uri, 'tail' => (string) $views, 'address' => $address ];
			}

			return [
				'value'	=> $week,
				'label'	=> $label,
				'tiles'	=> [ [
					'key'			=> 'summary',
					'label'		=> $label,
					'count'		=> $week,
					'kind'		=> 'stock',
					'figures'	=> [
						[ 'value' => $week, 'label' => '/_admin/stats/label/seven-days' ],
						[ 'value' => (string) array_sum( $counted['series'] ), 'label' => '/_admin/stats/label/thirty-days' ],
					],
					'series'	=> $counted['series'],
					'rows'		=> $rows,
					'more'		=> [ 'label' => '/_admin/dashboard/label/all', 'address' => $address ],
					'perm'		=> \Nino\Modules\Stats\Admin::VIEW_PERM,
				] ],
			];
		}

		/**
		 *	Whether a response qualifies as one countable page view: a plain
		 *	GET (the raw method too, so a HEAD folded to GET for routing is
		 *	not one - see \Nino\Http::_cleanRawMethod()), answered 200, not
		 *	one of the workbench's or a module's own technical uris, not a
		 *	file (the response declares a Content-Type other than text/html, or
		 *	the uri ends in .txt, .xml, ... - see isPage()), not a uri the
		 *	operator excluded, and not a signed-in visitor unless countSignedIn
		 *	is on. What it cannot see is the answer a page of its own route
		 *	finishes later: whether that carries private is decided by
		 *	callbackOutput().
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$request
		 *
		 *	@return 	bool
		 */
		private static function _countable( array &$appData, array $request ): bool {

			if( ( $request['/nino/http/request']['method'] ?? '' ) !== 'GET' || ( $request['/nino/http/request']['rawMethod'] ?? '' ) !== 'GET' )
				return false;

			if( (int) ( $request['/nino/http/response']['statusCode'] ?? 0 ) !== 200 )
				return false;

			$uri = (string) ( $request['/nino/http/request']['uri'] ?? '' );

			if( $uri === '' || self::_isTool( $uri ) === true )
				return false;

			// The header the response carries now: the route's own, merged in by
			// \Nino\Http::response() before this callback runs
			if( \Nino\Http::answersHtml( $request['/nino/http/response'] ) === false || self::_isFile( $uri ) === true )
				return false;

			if( \Nino\Features::setting( $appData, self::KEY, 'countSignedIn', false ) !== true && \Nino\Auth::getCurrentUser( $appData ) !== false )
				return false;

			return \Nino\Http::matchesPath( $uri, (array) \Nino\Features::setting( $appData, self::KEY, 'exclude', [] ) ) === false;
		}

		/**
		 *	Whether the last segment of a uri ends in one of FILE_EXTENSIONS
		 *
		 *	@param		string		$uri
		 *
		 *	@return 	bool
		 */
		private static function _isFile( string $uri ): bool {

			return in_array( strtolower( pathinfo( $uri, PATHINFO_EXTENSION ) ), self::FILE_EXTENSIONS, true );
		}

		/**
		 *	Whether a uri is one of Nino's own technical endpoints rather than
		 *	a page a visitor reads: the workbench itself, a module's own
		 *	dot-prefixed endpoint (\Nino\Modules\Form's /.form, this
		 *	catalogue's own Newsletter under /.newsletter, Auth's
		 *	/.nino/auth/*), or a /nino/... tool uri. The kernel publishes no
		 *	list of them, so the three are spelled out here.
		 *
		 *	@param		string		$uri
		 *
		 *	@return 	bool
		 */
		private static function _isTool( string $uri ): bool {

			if( $uri === '/_admin' || str_starts_with( $uri, '/_admin/' ) === true )
				return true;

			if( str_starts_with( $uri, '/.' ) === true )
				return true;

			// No shipped route is ever a literal /nino/... url (that
			// namespace is $appData's own, not something routed to) - kept
			// as a belt-and-braces exclusion in case a module ever wires one
			// up as a technical endpoint under that prefix
			return $uri === '/nino' || str_starts_with( $uri, '/nino/' ) === true;
		}

		/**
		 *	The Referer header's host, lowercased, with an empty header and
		 *	the site's own host both answering '' - neither is a referrer
		 *	worth counting, and the own-host check is what keeps an internal
		 *	navigation from inflating "views from elsewhere".
		 *
		 *	At most MAX_HOST_LENGTH bytes of it are kept: the header is the
		 *	visitor's, and a host of thousands of characters would be stored
		 *	whole, once for every day it is sent on. Cut with mb_strcut(), not
		 *	substr() - a cut through the middle of a multibyte character leaves a
		 *	sequence that is not utf-8
		 *
		 *	@param		array			$request
		 *
		 *	@return 	string
		 */
		private static function _referrerHost( array $request ): string {

			$referer = (string) ( $request['/nino/http/request']['header']['Referer'] ?? '' );
			if( $referer === '' )
				return '';

			$host = strtolower( (string) ( parse_url( $referer, PHP_URL_HOST ) ?? '' ) );
			if( $host === '' )
				return '';

			$ownHost = strtolower( (string) ( $request['/nino/http/request']['header']['Host'] ?? '' ) );
			// A Host header may carry a port (eg. "example.com:8080" in a dev
			// setup); parse_url() on the referer never includes one on its
			// own PHP_URL_HOST, so the own side has to drop it to compare
			// like with like
			$ownHost = (string) ( preg_replace( '/:\d+$/D', '', $ownHost ) ?? $ownHost );

			// A host is letters, digits, hyphens and dots - an internationalised name as its ascii form where the server can make it: whatever else a Referer says is no host, and is not kept
			if( preg_match( '/[^\x00-\x7F]/', $host ) === 1 )
				$host = function_exists( 'idn_to_ascii' ) === true ? (string) ( idn_to_ascii( $host ) ?: '' ) : '';

			if( preg_match( '/^[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?$/D', $host ) !== 1 )
				return '';

			return $host === $ownHost ? '' : mb_strcut( $host, 0, self::MAX_HOST_LENGTH, 'UTF-8' );
		}

		/**
		 *	The views of the last $days calendar days, today included, in the
		 *	zone the counting is done in (the day of _write() is date() as well).
		 *	The day it counts back from is today, unless a test holds './stats/now'
		 *	(a unix time, a key of the runtime that is never stored), so that a range
		 *	over a month boundary can be pinned on any day of the calendar,
		 *	reading each month file at most once even when the range crosses a
		 *	month boundary. The views of the pages only: the days' uris are summed,
		 *	each classified once by isPage(), so the tile says what the panel
		 *	does and a file hit counted before this was fixed is not in it.
		 *	Every counted view increments exactly one uri, so the sum over the
		 *	kept uris is exact.
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		int				$days
		 *
		 *	@return 	array										{ series: [ views of each day, the oldest first, today last ],
		 *														uris: [ uri => views over all the days, the most read first ] }
		 */
		private static function _collect( array &$appData, int $days ): array {

			$held		= $appData['./stats/now'] ?? null;
			$now		= is_int( $held ) === true ? $held : time();
			$series	= [];
			$uris		= [];
			$cache	= [];
			$pages	= [];

			for( $i = $days - 1; $i >= 0; $i-- ) {

				$day	= date( 'Y-m-d', strtotime( '-'. $i. ' days', $now ) );
				$month = substr( $day, 0, 7 );
				$sum	= 0;

				if( array_key_exists( $month, $cache ) === false )
					$cache[$month] = self::monthData( $appData, $month );

				foreach( (array) ( $cache[$month]['days'][$day]['uris'] ?? [] ) as $uri => $views ) {

					$uri = (string) $uri;

					if( isset( $pages[$uri] ) === false )
						$pages[$uri] = self::isPage( $appData, $uri );

					if( $pages[$uri] === false )
						continue;

					$sum += (int) $views;
					$uris[$uri] = ( $uris[$uri] ?? 0 ) + (int) $views;
				}

				$series[] = $sum;
			}

			arsort( $uris );

			return [ 'series' => $series, 'uris' => $uris ];
		}

		/**
		 *	Delete month files older than the configured retention - run once
		 *	whenever the first view of a new day is counted (see
		 *	callbackCount()), never on every single view
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		int				$retentionMonths
		 *
		 *	@return 	void
		 */
		private static function _prune( array &$appData, int $retentionMonths ): void {

			/*	This month counts as one of the months that are kept, so the
				oldest one to survive is the month $retentionMonths - 1 back and
				the cutoff is its first day. Taken from $retentionMonths itself,
				the cutoff left that month on disk as well and the setting kept
				one more file than it says it keeps - "Keep for 13 months" kept
				fourteen	*/
			$cutoff = ( new \DateTime( 'first day of -'. ( $retentionMonths - 1 ). ' months' ) )->setTime( 0, 0 );

			\Nino\RotatingLog::prune( \Nino\Filesystem::path( $appData, self::STORAGE_DIR ), '', 'Y-m', '.php', $cutoff );
		}
	}
}

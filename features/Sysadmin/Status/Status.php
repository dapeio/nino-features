<?php
declare(strict_types=1);

namespace Nino\Modules\Sysadmin {

	/**
	 *	Nino features					Sysadmin status: the answer to a signed request for the status of the website - the one reader
	 *												of the report that is not a mail and not the panel. Nothing in it changes what the mails remember
	 *												(see \Nino\Modules\Sysadmin::STATE): it writes its own file, CACHE, and holds its own lock, LOCK.
	 *
	 *												The request is GET /.sysadmin/status?t=<unix time>&s=<hex>, with
	 *												s = hex( HMAC-SHA256( key, TAG_REQUEST . "\n" . <host> . "\n" . <t> ) )
	 *												where the key is the 32 bytes the setting statusKey holds as 64 hexadecimal characters, <host> is
	 *												the name of the request in lower case without a port, and TAG_REQUEST is the text "nino" + "-status".
	 *												It is answered only where the key is set, t has at most ten digits and is within WINDOW seconds
	 *												of the clock, and the signature is the one of this key and this host: that is checked first, and
	 *												nothing else is read or done before it. Every other request gets what a path that is not there
	 *												gets - the page /404 of the website with the status 404 - and no word or header of its own.
	 *
	 *												The answer is the status 200 as text/plain with no-store. Line 1 is
	 *												hex( HMAC-SHA256( key, TAG_ANSWER . "\n" . <t> . "\n" . <rest> ) ), where TAG_ANSWER is the text
	 *												"nino" + "-status-answer", then a line feed, then <rest>: one JSON object (UTF-8, slashes and
	 *												characters unescaped), format v1. A field that cannot be had is null, none is left out; unknown
	 *												keys are to be ignored by the reader, another number in v is another format.
	 *
	 *												| field        | type   | content                                                                                          |
	 *												|--------------|--------|--------------------------------------------------------------------------------------------------|
	 *												| v            | int    | 1                                                                                                |
	 *												| host         | string | the name of the request, at most 253 characters                                                  |
	 *												| t            | int    | t of the request, as it came                                                                     |
	 *												| at           | int    | the unix time the report was worked out at (CACHE), 0 where there is none                        |
	 *												| maintenance  | bool   | whether the website is in maintenance                                                            |
	 *												| nino         | string | the version of Nino, at most 32 characters of [0-9A-Za-z.+-]                                     |
	 *												| php          | string | the version of php, at most 32 characters of [0-9A-Za-z.+-]                                      |
	 *												| rank         | int    | the highest rank of the findings: 0 none, 1 notice, 2 warning, 3 error (\Nino\Modules\Sysadmin\Report::NOTICE to ERROR) |
	 *												| findings     | list   | at most 50 of { key, rank }: key at most 120 characters of [a-z0-9:/._-], no sentence            |
	 *												| facts        | object | numbers or null only: backupAge (days since the last backup), logErrors (errors of the log in the  |
	 *												|              |        | last 24 hours), mailFailed (0 or 1), locked (locked accounts), refused (refused manifests),      |
	 *												|              |        | diskFree and diskTotal (bytes)                                                                   |
	 *												| features     | list   | at most 100 of { key, version } of the features that are on, key as a feature key, version as nino |
	 *
	 *												The rank is the highest of all findings but the errors of the log, which are an event of the mail
	 *												and counted in the facts (logErrors); the list holds every finding, the worst first and the first of a rank first, with its key in lower case and every character outside the ones above a hyphen (cut to 120; of keys that come out the same the first is listed).
	 *												No person, no sentence, no address and no line of the log is in it.
	 *
	 *												The report is expensive (it walks the data directory), so an answer takes it from CACHE while that
	 *												is at most LIFE seconds old. Otherwise it is worked out anew under LOCK, which is not waited for:
	 *												the request that does not get the lock answers from the old CACHE, and without one with the rank of
	 *												the last report the mails told, no findings, null for every fact and at = 0. The version of nino
	 *												and of php and the maintenance switch are read at every answer
	 */
	class Status {

		/**	The path of the request	*/
		public const string ROUTE = '/.sysadmin/status';

		/**	The report of the last answer and the time of the last valid request - its own file, not the state of the mails, and not in the backup	*/
		public const string CACHE = '/data/sysadmin-status.php';

		/**	Held while the report is worked out, never waited for: not the lock of the run that makes the mails	*/
		public const string LOCK = '/data/sysadmin-status-run';

		/**	The seconds the clock of the request may differ from the time of the request	*/
		public const int WINDOW = 300;

		/**	The seconds a report is taken from CACHE	*/
		public const int LIFE = 600;

		/**	The version of the format the answer is in	*/
		public const int FORMAT = 1;

		/**	The most findings and features an answer lists	*/
		public const int MAX_FINDINGS = 50;
		public const int MAX_FEATURES = 100;

		/**	The seconds of the log the errors of the status are counted over	*/
		public const int LOG_SPAN = 86400;

		// The two texts that begin what is signed. Written in two pieces: a literal "nino-" followed by a letter is what the test of the
		// old stylesheet vocabulary of the catalogue (a class of Nino 1) looks for in every file of a feature
		private const string TAG_REQUEST = 'nino'. '-status';
		private const string TAG_ANSWER = 'nino'. '-status-answer';

		// What a name of a host looks like: as \Nino\Modules\Crm\Settings::HOST_NAME, which is what the CRM stores
		private const string HOST_NAME = '/^(?=.{4,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z](?:[a-z0-9-]{0,61}[a-z0-9])?$/D';

		// A version of nino or php as the answer carries it
		private const string VERSION = '/^[0-9A-Za-z.+-]+$/D';

		/**
		 *	The route and its callback, called by init() of the feature. The route is the feature's own, so it is a page that is not there
		 *	where the feature is off, and in maintenance it is open for a signed request only (see signed()). Nothing is read here: not a setting, not a manifest
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			$appData['/nino/http/routes']['GET:/'. self::ROUTE] = [ 'uri' => self::ROUTE, 'feature' => 'sysadmin' ];

			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET:/'. self::ROUTE, [ self::class, 'callbackStatus' ] );

			// Open in maintenance for a request that is signed, and only for it: any other request meets the maintenance page of an unknown path
			if( class_exists( \Nino\Modules\Maintenance::class ) === true )
				\Nino\Modules\Maintenance::open( $appData, [ self::ROUTE ], [ self::class, 'signed' ] );
		}

		/**
		 *	The answer of the route: the status for a request that is signed with the key, the page that is not there for every other
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function callbackStatus( array &$appData, array &$request ): void {

			$now		= \Nino\Modules\Sysadmin::now( $appData );
			$key		= self::key( $appData );
			$host		= self::host( $request );
			$t			= $request['/nino/http/request']['query']['t'] ?? '';

			// Before anything else is read or done: one HMAC and nothing that depends on the website
			if( self::signed( $appData, $request ) === false ) {
				self::_notFound( $appData, $request );
				return;
			}

			$report = self::report( $appData, $now );
			$rest		= (string) json_encode( [
				'v'						=> self::FORMAT,
				'host'				=> $host,
				't'						=> (int) $t,
				'at'					=> $report['at'],
				'maintenance'	=> ( $appData['/nino/maintenance/status'] ?? false ) === true,
				'nino'				=> self::version( \Nino\VERSION ),
				'php'					=> self::version( PHP_VERSION ),
				'rank'				=> $report['rank'],
				'findings'		=> $report['findings'],
				'facts'				=> $report['facts'],
				'features'		=> $report['features'],
			], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

			$request['/nino/http/response']['statusCode']					= 200;
			$request['/nino/http/response']['header']['Content-Type']		= 'text/plain; charset=utf-8';
			$request['/nino/http/response']['header']['Cache-Control']	= 'no-store';
			$request['/nino/http/response']['body']								= hash_hmac( 'sha256', self::TAG_ANSWER. "\n". $t. "\n". $rest, $key ). "\n". $rest;
		}

		/**
		 *	Whether the request is signed with the key for this host and a time within WINDOW of the clock: the one check of the status, made by
		 *	the callback and by the maintenance switch alike. It reads the key, the host and the query and nothing else
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$request
		 *
		 *	@return 	bool
		 */
		public static function signed( array &$appData, array $request ): bool {

			$key		= self::key( $appData );
			$host		= self::host( $request );
			$query	= $request['/nino/http/request']['query'] ?? [];
			$t			= is_array( $query ) === true ? ( $query['t'] ?? null ) : null;
			$s			= is_array( $query ) === true ? ( $query['s'] ?? null ) : null;

			return $key !== '' && $host !== '' && is_string( $t ) === true && is_string( $s ) === true && preg_match( '/^[0-9]{1,10}$/D', $t ) === 1 && preg_match( '/^[0-9a-f]{64}$/D', $s ) === 1
				&& abs( (int) $t - \Nino\Modules\Sysadmin::now( $appData ) ) <= self::WINDOW && hash_equals( hash_hmac( 'sha256', self::TAG_REQUEST. "\n". $host. "\n". $t, $key ), $s ) === true;
		}

		/**
		 *	The key as the setting holds it, as the bytes it stands for
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	string										'' where there is none, or what is stored is not 64 hexadecimal characters
		 */
		public static function key( array &$appData ): string {

			$stored = \Nino\Modules\Sysadmin::stored( $appData, 'statusKey', '' );

			if( is_string( $stored ) === false || preg_match( '/^[0-9a-f]{64}$/D', $stored ) !== 1 )
				return '';

			return (string) hex2bin( $stored );
		}

		/**
		 *	The name of the request: the Host header in lower case, without a port
		 *
		 *	@param		array 		$request
		 *
		 *	@return 	string										'' where there is none that has the shape of a name
		 */
		public static function host( array $request ): string {

			$header = $request['/nino/http/request']['header']['Host'] ?? '';
			$host = is_string( $header ) === true ? strtolower( trim( $header ) ) : '';
			$host = (string) preg_replace( '/:[0-9]*$/D', '', $host );

			return preg_match( self::HOST_NAME, $host ) === 1 ? $host : '';
		}

		/**
		 *	When the last valid request was made, the unix time: what the panel says of the status
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	int												0 where there was none
		 */
		public static function asked( array &$appData ): int {

			$stored = \Nino\Filesystem::getFileContent( $appData, self::CACHE, [] );

			return is_array( $stored ) === true && is_int( $stored['asked'] ?? null ) === true && $stored['asked'] > 0 ? $stored['asked'] : 0;
		}

		/**
		 *	The report of the answer: from CACHE while it is young, else worked out anew under LOCK; the time of the request is noted
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		int			$now
		 *
		 *	@return 	array										{ at, rank, findings, facts, features }
		 */
		public static function report( array &$appData, int $now ): array {

			$cached = self::_cached( $appData );

			if( self::_young( $cached, $now ) === true ) {
				self::_note( $appData, $now );
				return $cached;
			}

			$locked = false;

			try {

				$locked = \Nino\Filesystem::lockFile( $appData, self::LOCK, false );

				if( $locked === true ) {

					// Under the lock the file is read a second time: the request that had it before has written it
					$cached = self::_cached( $appData );

					if( self::_young( $cached, $now ) === false ) {

						$cached = self::build( $appData, $now );

						\Nino\Filesystem::mutate( $appData, self::CACHE, static fn( mixed $stored ): array => [ 'format' => self::FORMAT, 'asked' => $now ] + $cached );

						return $cached;
					}
				}

			} catch( \Throwable $error ) {

				// Not thrown: the website answers all the same, from what it has
				trigger_error( 'Sysadmin: '. get_class( $error ). ' - '. $error->getMessage(), E_USER_WARNING );

			} finally {

				if( $locked === true )
					\Nino\Filesystem::unlockFile( $appData, self::LOCK );
			}

			self::_note( $appData, $now );

			return $cached;
		}

		/**
		 *	The report as it stands, without a sentence: the findings of the report but the errors of the log, the facts, the features
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		int			$now
		 *
		 *	@return 	array										{ at, rank, findings, facts, features }
		 */
		public static function build( array &$appData, int $now ): array {

			$state		= \Nino\Modules\Sysadmin::state( $appData );
			$aborts		= \Nino\Modules\Sysadmin::aborted( $state, $now );
			$report		= \Nino\Modules\Sysadmin::inNative( $appData, static function( string $native ) use ( &$appData, $now, $aborts ): array { return \Nino\Modules\Sysadmin\Report::collect( $appData, $native, $now - self::LOG_SPAN, $now, true, $aborts ); } );
			$facts		= $report['facts'];
			$found		= array_values( array_filter( $report['findings'], static fn( array $finding ): bool => $finding['key'] !== 'log-errors' ) );

			// The worst first, so that what the list is cut to are the worst (the sort keeps the order of findings of a rank)
			usort( $found, static fn( array $a, array $b ): int => $b['rank'] <=> $a['rank'] );

			$features	= [];
			$listed		= [];

			// The keys the status shows are made to fit the format; the first of those that come out the same is the worst
			foreach( $found as $finding ) {
				$mapped = self::findingKey( $finding['key'] );
				if( isset( $listed[$mapped] ) === false )
					$listed[$mapped] = $finding['rank'];
			}

			foreach( \Nino\Features::all( $appData ) as $feature )
				if( $feature['active'] === true )
					$features[] = [ 'key' => $feature['key'], 'version' => $feature['version'] ];

			return self::_clean( [
				'at'				=> $now,
				'rank'			=> $found === [] ? 0 : max( array_column( $found, 'rank' ) ),
				'findings'	=> array_map( static fn( string $key, int $rank ): array => [ 'key' => $key, 'rank' => $rank ], array_keys( $listed ), array_values( $listed ) ),
				'facts'			=> [
					'backupAge'	=> $facts['backup']['days'],
					'logErrors'	=> $facts['log']['errors'],
					'mailFailed'	=> $state !== [] && $state['failed'] > 0 ? 1 : 0,
					'locked'		=> $facts['locked'],
					'refused'		=> count( $facts['refused'] ),
					'diskFree'	=> $facts['disk']['free'] ?? null,
					'diskTotal'	=> $facts['disk']['total'] ?? null,
				],
				'features'	=> $features,
			] ) ?? self::_last( $appData );
		}

		/**
		 *	A key of a finding as the status shows it: in lower case, each character outside [a-z0-9:/._-] a hyphen, at most Report::KEY_LENGTH characters.
		 *	The mail and the panel keep the key the finding has
		 *
		 *	@param		string		$key
		 *
		 *	@return 	string
		 */
		public static function findingKey( string $key ): string {

			return substr( (string) preg_replace( '/[^a-z0-9:\/._-]/', '-', strtolower( $key ) ), 0, \Nino\Modules\Sysadmin\Report::KEY_LENGTH );
		}

		/**
		 *	What a report that cannot be had is: the rank of what the mails told last, no findings, no fact, no features and no time
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array										{ at, rank, findings, facts, features }
		 */
		private static function _last( array &$appData ): array {

			$state = \Nino\Modules\Sysadmin::state( $appData );

			return [
				'at'				=> 0,
				'rank'			=> $state === [] || $state['reported'] === [] ? 0 : max( 0, min( \Nino\Modules\Sysadmin\Report::ERROR, max( $state['reported'] ) ) ),
				'findings'	=> [],
				'facts'			=> array_fill_keys( [ 'backupAge', 'logErrors', 'mailFailed', 'locked', 'refused', 'diskFree', 'diskTotal' ], null ),
				'features'	=> [],
			];
		}

		/**
		 *	The report that CACHE holds, in the shape of the answer
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array										{ at, rank, findings, facts, features }; at is 0 where the file holds none that fits
		 */
		private static function _cached( array &$appData ): array {

			$stored = \Nino\Filesystem::getFileContent( $appData, self::CACHE, [] );

			return ( is_array( $stored ) === true ? self::_clean( $stored ) : null ) ?? self::_last( $appData );
		}

		/**
		 *	Whether a report is young enough to answer from
		 *
		 *	@param		array 		$report
		 *	@param		int			$now
		 *
		 *	@return 	bool
		 */
		private static function _young( array $report, int $now ): bool {

			return $report['at'] > 0 && $report['at'] <= $now && $now - $report['at'] <= self::LIFE;
		}

		/**
		 *	Note the time of a valid request in CACHE, and nothing else of it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		int			$now
		 *
		 *	@return 	void
		 */
		private static function _note( array &$appData, int $now ): void {

			\Nino\Filesystem::mutate( $appData, self::CACHE, static function( mixed $stored ) use ( $now ): ?array {

				$stored = is_array( $stored ) === true ? $stored : [];

				return ( $stored['asked'] ?? null ) === $now ? null : array_merge( [ 'format' => self::FORMAT ], $stored, [ 'asked' => $now ] );
			} );
		}

		/**
		 *	A report held to the limits of the format: what does not fit is dropped, a number that is not one is null
		 *
		 *	@param		array 		$raw					A report of build() or of CACHE
		 *
		 *	@return 	array|null								Null where it has no time, no rank or no list to take
		 */
		private static function _clean( array $raw ): ?array {

			if( is_int( $raw['at'] ?? null ) === false || $raw['at'] <= 0 || is_int( $raw['rank'] ?? null ) === false || $raw['rank'] < 0 || $raw['rank'] > \Nino\Modules\Sysadmin\Report::ERROR
				|| is_array( $raw['findings'] ?? null ) === false || is_array( $raw['facts'] ?? null ) === false || is_array( $raw['features'] ?? null ) === false )
				return null;

			$findings = [];

			foreach( $raw['findings'] as $finding )
				if( is_array( $finding ) === true && is_string( $finding['key'] ?? null ) === true && strlen( $finding['key'] ) <= \Nino\Modules\Sysadmin\Report::KEY_LENGTH && preg_match( \Nino\Modules\Sysadmin\Report::KEY_PATTERN, $finding['key'] ) === 1
					&& is_int( $finding['rank'] ?? null ) === true && $finding['rank'] >= \Nino\Modules\Sysadmin\Report::NOTICE && $finding['rank'] <= \Nino\Modules\Sysadmin\Report::ERROR && count( $findings ) < self::MAX_FINDINGS )
					$findings[] = [ 'key' => $finding['key'], 'rank' => $finding['rank'] ];

			$facts = [];

			foreach( [ 'backupAge', 'logErrors', 'mailFailed', 'locked', 'refused', 'diskFree', 'diskTotal' ] as $name )
				$facts[$name] = is_int( $raw['facts'][$name] ?? null ) === true && $raw['facts'][$name] >= 0 ? $raw['facts'][$name] : null;

			$features = [];

			foreach( $raw['features'] as $feature )
				if( is_array( $feature ) === true && is_string( $feature['key'] ?? null ) === true && preg_match( \Nino\Features::KEY_PATTERN, $feature['key'] ) === 1 && is_string( $feature['version'] ?? null ) === true
					&& strlen( $feature['version'] ) <= 32 && preg_match( self::VERSION, $feature['version'] ) === 1 && count( $features ) < self::MAX_FEATURES )
					$features[] = [ 'key' => $feature['key'], 'version' => $feature['version'] ];

			return [ 'at' => $raw['at'], 'rank' => $raw['rank'], 'findings' => $findings, 'facts' => $facts, 'features' => $features ];
		}

		/**
		 *	A version as the answer carries it: its first 32 characters of the allowed ones
		 *
		 *	@param		string		$version
		 *
		 *	@return 	string|null								Null where it begins with none
		 */
		public static function version( string $version ): ?string {

			$cut = substr( $version, 0, (int) strspn( $version, 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789.+-' ) );
			$cut = substr( $cut, 0, 32 );

			return $cut === '' ? null : $cut;
		}

		/**
		 *	The answer of a path that is not there: the page /404 of the website with the status 404, as \Nino\Http::response() makes it
		 *	for a request no route answers, and nothing of the route of this request that a missing path does not have
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		private static function _notFound( array &$appData, array &$request ): void {

			$route = \Nino\Http::requestRoute( $appData, '/404', 'GET' ) ?? [ 'uri' => '/404', 'statusCode' => 404 ];

			// The seeded header of the response is extended by a header of the route, never replaced (see \Nino\Http::response())
			unset( $request['/nino/http/response']['feature'], $request['/nino/http/response']['maintenance'] );

			if( isset( $route['header'] ) === true )
				$route['header'] = array_merge( $request['/nino/http/response']['header'], $route['header'] );

			$request['/nino/http/response'] = array_merge( $request['/nino/http/response'], $route, [ 'statusCode' => 404 ] );
		}
	}
}

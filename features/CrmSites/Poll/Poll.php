<?php
declare(strict_types=1);

namespace Nino\Modules\CrmSites {

	use Nino\Modules\Crm\Db;

	/**
	 *	Poll		The CRM asks the websites for their status, one website at a time, and keeps what they answer (Status). It is no cron: a run is work after the response of a request to the CRM (\Nino\Http::afterResponse()), and where nobody opens
	 *						the CRM nobody fetches. A server that cannot let the client go before the end of the script drops that work at times; the next request that finds a run due makes it good.
	 *
	 *						WHEN. init() looks at one small file, RUN_FILE (the time of the last run), and asks for the work only where GAP_RUN seconds have passed; nothing else is read or asked in a request that has nothing to do. The work takes the lock
	 *						LOCK without waiting for it - a run that does not get it is another's, and does nothing - and reads the file a second time under the lock. A run takes ONE website: of those that are live and have a key, the one that was tried
	 *						the longest ago, and only if that was GAP_SITE seconds ago. With more than GAP_SITE / GAP_RUN websites a website is therefore asked less often than every GAP_SITE seconds: the gaps are the least that pass, not a rhythm.
	 *						A suite sets the runtime key INLINE and has the work run in init(), since \Nino\request() does not run work after the response.
	 *
	 *						THE DATABASE. The run reads the directory with Db::rows() and the key of the one website with Db::row(), and never writes there (nothing of what a website reported is kept in it) - and only where the file of the database is
	 *						there: a read of a project that has none would make one. A database that another process holds for longer than the connection waits (Db::occupied()) ends the run with no change of any state: a website is not down
	 *						because the CRM could not read its key. The key is in no file of this package and in no answer.
	 *
	 *						THE TRY of one website: the host is checked (\Nino\Fetch::check(): a name that is none is no-name, one of a private network not-public) and nothing is asked of those; else the request is made with the limits TIMEOUT and
	 *						Answer::MAX_BYTES to the addresses that were checked. What it is is told by the status and not by the text of the error, which is the one thing of it that is not the website's: a status 0 is unreachable (the connection, the
	 *						time, the certificate and the name cannot be told apart); more than the limit is too-big, whatever the status - the page that says 404 may be larger than the limit -; a 3xx is redirect, and the address it names is not
	 *						followed, nor known (\Nino\Fetch gives no headers); a 404 is invalid, as an answer of a website that has no status, or another key or another clock does; a 200 that is no answer is the time that ran out after the headers,
	 *						unreachable; any other status is http with its number; an answer with a valid signature is read by Answer.
	 *
	 *						THE BUTTON. fetch() is one website by its id, any state, with the limits and the lock of the run and the gap GAP_FETCH since its last try in place of GAP_SITE: it answers the new status or why not (unknown, no-key, busy,
	 *						soon). It does not move the time of the run.
	 *
	 *	@package						Dape/Nino
	 */
	class Poll {

		/**	The file of the time of the last run: all init() reads	*/
		public const string RUN_FILE = '/data/crm-sites-run.php';

		/**	Held by a run and by a fetch, never waited for	*/
		public const string LOCK = '/data/crm-sites-run';

		/**	The seconds between two runs, and between two tries of a website by a run	*/
		public const int GAP_RUN = 120;
		public const int GAP_SITE = 900;

		/**	The seconds that have to pass after a try of a website for another that is asked for	*/
		public const int GAP_FETCH = 60;

		/**	The seconds a request is given	*/
		public const int TIMEOUT = 5;

		/**	The runtime key a suite sets to have the work run in init()	*/
		public const string INLINE = './crm-sites/inline';

		/**
		 *	Ask for a run where one is due: called by init() of the package, once the package is on
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			if( self::due( $appData, Clock::now( $appData ) ) === false )
				return;

			if( ( $appData[self::INLINE] ?? false ) === true ) {
				self::run( $appData );
				return;
			}

			\Nino\Http::afterResponse( $appData, static function() use ( &$appData ): void {
				self::run( $appData );
			} );
		}

		/**
		 *	Whether a run is due: GAP_RUN seconds have passed since the last, or the clock is before it
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$now
		 *
		 *	@return 	bool
		 */
		private static function due( array &$appData, int $now ): bool {

			$stored = \Nino\Filesystem::getFileContent( $appData, self::RUN_FILE, [] );
			$last = is_array( $stored ) === true && is_int( $stored['last'] ?? null ) === true ? $stored['last'] : 0;

			return $last > $now || $now - $last >= self::GAP_RUN;
		}

		/**
		 *	One run: the website that was tried the longest ago is tried, if it is time; the file of the status is brought to the directory. Nothing is thrown: a run that fails says it as a warning of php
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function run( array &$appData ): void {

			$locked = false;

			try {

				$locked = \Nino\Filesystem::lockFile( $appData, self::LOCK, false );

				// Another process is at it
				if( $locked === false )
					return;

				$now = Clock::now( $appData );

				// Under the lock the file is read a second time: the run that had it before has written it
				if( self::due( $appData, $now ) === false )
					return;

				\Nino\Filesystem::putFileContent( $appData, self::RUN_FILE, [ 'last' => $now ] );

				self::work( $appData, $now );
			}
			catch( \Throwable $error ) {

				// Not thrown: the page that asked for the run is out
				trigger_error( 'CrmSites: '. get_class( $error ). ' - '. $error->getMessage(), E_USER_WARNING );
			}
			finally {

				if( $locked === true )
					\Nino\Filesystem::unlockFile( $appData, self::LOCK );
			}
		}

		/**
		 *	Fetch the status of one website at once: the button of the owner. The lock is the one of the run and is not waited for, and a website that was tried less than GAP_FETCH seconds ago is not tried
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id						The id of the website
		 *
		 *	@return 	array|string							The status of the website (Status::view()); or why not: unknown, no-key, busy, soon
		 *
		 *	@throws		\PDOException							From the database, for Api::run() to answer
		 */
		public static function fetch( array &$appData, int $id ): array|string {

			$row = Db::row( $appData, 'SELECT id, host, state, status_key FROM sites WHERE id = :id', [ 'id' => $id ] );

			if( $row === null )
				return 'unknown';

			if( (string) $row['status_key'] === '' )
				return 'no-key';

			$locked = \Nino\Filesystem::lockFile( $appData, self::LOCK, false );

			if( $locked === false )
				return 'busy';

			try {

				$now = Clock::now( $appData );
				$host = (string) $row['host'];
				$tried = Status::read( $appData )[$host]['tried'] ?? 0;

				if( $tried <= $now && $now - $tried < self::GAP_FETCH )
					return 'soon';

				$outcome = self::attempt( $appData, $host, (string) $row['status_key'], $now );
				Status::record( $appData, $host, (string) $row['state'] === 'live', $outcome, $now, self::directory( $appData ) );

				return Status::view( Status::read( $appData )[$host] ?? null, Status::own() );
			}
			finally {
				\Nino\Filesystem::unlockFile( $appData, self::LOCK );
			}
		}

		/**
		 *	The work of a run, under the lock
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$now
		 *
		 *	@return 	void
		 */
		private static function work( array &$appData, int $now ): void {

			if( is_file( \Nino\Filesystem::path( $appData, Db::FILE ) ) === false )
				return;

			try {
				$rows = Db::rows( $appData, 'SELECT id, host, state, status_key <> \'\' AS keyed FROM sites ORDER BY id' );
			}
			catch( \PDOException $e ) {

				// The database is held: no website is down for it, and nothing is changed
				if( Db::occupied( $e ) === true )
					return;

				throw $e;
			}

			$directory = [];
			$known = Status::read( $appData );
			$next = null;

			foreach( $rows as $row ) {

				$directory[(string) $row['host']] = (string) $row['state'];

				if( (string) $row['state'] !== 'live' || (int) $row['keyed'] !== 1 )
					continue;

				$tried = $known[(string) $row['host']]['tried'] ?? 0;

				// Due: never tried, GAP_SITE seconds ago or the clock was set back; the one tried the longest ago first
				if( ( $tried > $now || $now - $tried >= self::GAP_SITE ) && ( $next === null || $tried < $next['tried'] ) )
					$next = [ 'host' => (string) $row['host'], 'id' => (int) $row['id'], 'tried' => $tried ];
			}

			if( $next === null ) {
				Status::sync( $appData, $directory );
				return;
			}

			// The key of the one website that is tried, read where it is used and not kept
			$key = Db::row( $appData, 'SELECT status_key FROM sites WHERE id = :id AND state = \'live\'', [ 'id' => $next['id'] ] );

			if( $key === null ) {
				Status::sync( $appData, $directory );
				return;
			}

			Status::record( $appData, $next['host'], true, self::attempt( $appData, $next['host'], (string) $key['status_key'], $now ), $now, $directory );
		}

		/**
		 *	The hosts of the directory with their states
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											host => state
		 */
		private static function directory( array &$appData ): array {

			return array_column( Db::rows( $appData, 'SELECT host, state FROM sites' ), 'state', 'host' );
		}

		/**
		 *	One try of one website
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$host
		 *	@param		string		$key					64 hexadecimal characters
		 *	@param		int				$now
		 *
		 *	@return 	array											state, detail and, for an answer, data
		 */
		private static function attempt( array &$appData, string $host, string $key, int $now ): array {

			// A key that is no key signs nothing: the website cannot answer it
			if( preg_match( '/^[0-9a-f]{64}$/D', $key ) !== 1 )
				return [ 'state' => 'invalid', 'detail' => '' ];

			$url = Answer::url( $host, $key, $now );
			$checked = \Nino\Fetch::check( $appData, $url );

			if( is_string( $checked ) === true )
				return [ 'state' => $checked === 'private' ? 'not-public' : 'no-name', 'detail' => '' ];

			$got = \Nino\Fetch::get( $appData, $url, [ 'timeout' => self::TIMEOUT, 'maxBytes' => Answer::MAX_BYTES, 'addresses' => $checked ] );
			$status = (int) $got['status'];
			$error = (string) $got['error'];

			if( $got['ok'] === true ) {

				$read = Answer::read( (string) $got['body'], $key, $host, $now );

				if( is_string( $read ) === true )
					return [ 'state' => $read, 'detail' => '' ];

				return [ 'state' => Status::answered( $read['rank'], $read['maintenance'] ), 'detail' => '', 'data' => $read ];
			}

			if( $status === 0 )
				return [ 'state' => 'unreachable', 'detail' => self::line( $error ) ];

			// The limit is the one fact the text of the error is the only word of: \Nino\Fetch has no code for it, and the status of such an answer is the website's
			if( str_starts_with( $error, 'the answer exceeds' ) === true )
				return [ 'state' => 'too-big', 'detail' => '' ];

			if( $status >= 300 && $status < 400 )
				return [ 'state' => 'redirect', 'detail' => (string) $status ];

			if( $status === 404 )
				return [ 'state' => 'invalid', 'detail' => '' ];

			if( $status === 200 )
				return [ 'state' => 'unreachable', 'detail' => self::line( $error ) ];

			return [ 'state' => 'http', 'detail' => (string) $status ];
		}

		/**
		 *	The text of an error of the client as a detail: one line of printable ASCII, cut
		 *
		 *	@param		string		$text
		 *
		 *	@return 	string
		 */
		private static function line( string $text ): string {

			return substr( (string) preg_replace( '/[^\x20-\x7e]/', '?', $text ), 0, Status::DETAIL );
		}
	}
}

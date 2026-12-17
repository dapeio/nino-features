<?php
declare(strict_types=1);

namespace Nino\Modules\CrmSites {

	/**
	 *	Status		What the websites reported of themselves, kept in a file of its own, FILE: /data/crm-sites-status.php - not in the database of the CRM (a run that wrote there would meet a held database, and the key of a website is read there and
	 *						nowhere else) and not in the backup (the next run fetches the status anew after a restore). The file is written whole through Filesystem::mutate(), so that a reader sees all of the old file or all of the new one. The key of a
	 *						website is never in it.
	 *
	 *						The file is an array host => entry. An entry holds
	 *						live			whether the website is live in the directory, as the last run saw it; what a website that is not live reported stays in the file, and no report of the package is made of it
	 *						state			the state of the last try (STATES): ok, notice, warning, error and maintenance are the answers of the website, rank by rank; unreachable, invalid, redirect, http, too-big, unknown-format, no-name and not-public are the
	 *											tries that got none; never is a website that was not tried, and has no entry
	 *						since			the unix time the state began; first, the time of the first try; tried, of the last; success, of the last answer that was one (0 for none)
	 *						fails			how many tries in a row were no answer
	 *						detail		for unreachable the sentence of the client of the CRM, cleaned and cut; for http and redirect the number of the status; otherwise ''
	 *						nino, php, rank, findings (key, rank), facts, features (key, version), maintenance: what the last answer said. A try that got none leaves them as they were: they are what the website said last, and success is when
	 *						it said it.
	 *
	 *	@package						Dape/Nino
	 */
	class Status {

		/**	The file of the status of the websites	*/
		public const string FILE = '/data/crm-sites-status.php';

		/**	The states of an entry	*/
		public const array STATES = [ 'ok', 'notice', 'warning', 'error', 'maintenance', 'unreachable', 'invalid', 'redirect', 'http', 'too-big', 'unknown-format', 'no-name', 'not-public' ];

		/**	The states that are an answer of the website; the rank of the findings gives the first four	*/
		public const array ANSWERED = [ 'ok', 'notice', 'warning', 'error', 'maintenance' ];

		/**	The longest detail that is kept	*/
		public const int DETAIL = 200;

		/**
		 *	The state of an answer, by the rank of its findings
		 *
		 *	@param		int				$rank					0 to 3
		 *	@param		bool			$maintenance
		 *
		 *	@return 	string
		 */
		public static function answered( int $rank, bool $maintenance ): string {

			return $maintenance === true ? 'maintenance' : [ 'ok', 'notice', 'warning', 'error' ][max( 0, min( 3, $rank ) )];
		}

		/**
		 *	Whether a state is a try that got no answer: one that counts for the failures in a row
		 *
		 *	@param		string		$state
		 *
		 *	@return 	bool
		 */
		public static function failed( string $state ): bool {

			return in_array( $state, self::STATES, true ) === true && in_array( $state, self::ANSWERED, true ) === false;
		}

		/**
		 *	The entries of the file, each held to its shape: what is not an entry is left out
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											host => entry
		 */
		public static function read( array &$appData ): array {

			return self::clean( \Nino\Filesystem::getFileContent( $appData, self::FILE, [] ) );
		}

		/**
		 *	Put the result of a try in the file, and bring the file to the directory: a website that is not in it any more goes, and every other has the flag of whether it is live. Nothing is written where the file would not change
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$host
		 *	@param		bool			$live					Whether the website is live
		 *	@param		array 		$outcome			state, detail and, for an answer, data (nino, php, rank, findings, facts, features, maintenance)
		 *	@param		int				$now
		 *	@param		array 		$directory		host => state of every website of the directory
		 *
		 *	@return 	void
		 */
		public static function record( array &$appData, string $host, bool $live, array $outcome, int $now, array $directory ): void {

			\Nino\Filesystem::mutate( $appData, self::FILE, static function( mixed $stored ) use ( $host, $live, $outcome, $now, $directory ): array {

				$entries = self::bring( self::clean( $stored ), $directory );
				$old = $entries[$host] ?? null;
				$state = (string) $outcome['state'];
				$failed = self::failed( $state );

				$entries[$host] = [
					'live' => $live,
					'state' => $state,
					'since' => $old !== null && $old['state'] === $state ? $old['since'] : $now,
					'first' => $old !== null && $old['first'] > 0 ? $old['first'] : $now,
					'tried' => $now,
					'success' => $failed === true ? ( $old['success'] ?? 0 ) : $now,
					'fails' => $failed === true ? min( 1000000, ( $old['fails'] ?? 0 ) + 1 ) : 0,
					'detail' => (string) $outcome['detail'],
				] + ( $outcome['data'] ?? ( $old !== null ? array_diff_key( $old, array_flip( [ 'live', 'state', 'since', 'first', 'tried', 'success', 'fails', 'detail' ] ) ) : self::blank() ) );

				return self::clean( $entries );
			} );
		}

		/**
		 *	Bring the file to the directory without a try
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$directory		host => state
		 *
		 *	@return 	void
		 */
		public static function sync( array &$appData, array $directory ): void {

			\Nino\Filesystem::mutate( $appData, self::FILE, static function( mixed $stored ) use ( $directory ): ?array {

				$entries = self::clean( $stored );
				$brought = self::bring( $entries, $directory );

				return $brought === $entries && is_array( $stored ) === true && $stored === $entries ? null : $brought;
			} );
		}

		/**
		 *	The status of a website as an answer of the package carries it: no key, no sentence of the website, the times as unix seconds. A website that was never tried has the state never and no time
		 *
		 *	@param		array|null	$entry				The entry of the host, null for none
		 *	@param		array 		$own					nino and php of this site (own())
		 *
		 *	@return 	array											state, since, tried, success, detail, nino, php, rank, findings (the keys), facts, maintenance, older (nino, php: whether the website runs an older version than this site)
		 */
		public static function view( ?array $entry, array $own ): array {

			$entry ??= [ 'state' => 'never', 'since' => 0, 'tried' => 0, 'success' => 0, 'detail' => '' ] + self::blank();

			return [
				'state' => $entry['state'],
				'since' => $entry['since'],
				'tried' => $entry['tried'],
				'success' => $entry['success'],
				'detail' => $entry['detail'],
				'nino' => $entry['nino'],
				'php' => $entry['php'],
				'rank' => $entry['rank'],
				'findings' => array_column( $entry['findings'], 'key' ),
				'facts' => $entry['facts'],
				'maintenance' => $entry['maintenance'],
				'older' => [ 'nino' => self::older( $entry['nino'], $own['nino'] ), 'php' => self::older( $entry['php'], $own['php'] ) ],
			];
		}

		/**
		 *	The versions of this site, as the status of a website is compared with them
		 *
		 *	@return 	array											nino, php
		 */
		public static function own(): array {

			return [ 'nino' => Answer::version( \Nino\VERSION ), 'php' => Answer::version( PHP_VERSION ) ];
		}

		/**
		 *	Whether a version is older than another: a version that is none, or has no number at its start, is not compared
		 *
		 *	@param		string|null	$version
		 *	@param		string|null	$than
		 *
		 *	@return 	bool
		 */
		private static function older( ?string $version, ?string $than ): bool {

			return $version !== null && $than !== null && preg_match( '/^[0-9]/', $version ) === 1 && preg_match( '/^[0-9]/', $than ) === 1 && version_compare( $version, $than ) < 0;
		}

		/**
		 *	What an entry holds of an answer before there was one
		 *
		 *	@return 	array
		 */
		private static function blank(): array {

			return [ 'nino' => null, 'php' => null, 'rank' => 0, 'findings' => [], 'facts' => array_fill_keys( Answer::FACTS, null ), 'features' => [], 'maintenance' => false ];
		}

		/**
		 *	The entries of a directory: those of the hosts it names, each with whether it is live
		 *
		 *	@param		array 		$entries
		 *	@param		array 		$directory		host => state
		 *
		 *	@return 	array
		 */
		private static function bring( array $entries, array $directory ): array {

			$brought = [];

			foreach( $entries as $host => $entry )
				if( array_key_exists( $host, $directory ) === true )
					$brought[$host] = [ 'live' => $directory[$host] === 'live' ] + $entry;

			return $brought;
		}

		/**
		 *	The content of the file as entries
		 *
		 *	@param		mixed			$stored
		 *
		 *	@return 	array											host => entry
		 */
		private static function clean( mixed $stored ): array {

			$entries = [];

			foreach( is_array( $stored ) === true ? $stored : [] as $host => $raw ) {

				if( is_string( $host ) === false || is_array( $raw ) === false || in_array( $raw['state'] ?? null, self::STATES, true ) === false )
					continue;

				$entry = [ 'live' => ( $raw['live'] ?? false ) === true, 'state' => $raw['state'] ];

				foreach( [ 'since', 'first', 'tried', 'success', 'fails' ] as $name )
					$entry[$name] = is_int( $raw[$name] ?? null ) === true && $raw[$name] >= 0 ? $raw[$name] : 0;

				$entry['detail'] = is_string( $raw['detail'] ?? null ) === true ? substr( $raw['detail'], 0, self::DETAIL ) : '';

				foreach( [ 'nino', 'php' ] as $name )
					$entry[$name] = is_string( $raw[$name] ?? null ) === true ? $raw[$name] : null;

				$entry['rank'] = is_int( $raw['rank'] ?? null ) === true && $raw['rank'] >= 0 && $raw['rank'] <= 3 ? $raw['rank'] : 0;
				$entry['findings'] = self::pairs( $raw['findings'] ?? null, 'rank', Answer::MAX_FINDINGS );
				$entry['facts'] = [];

				foreach( Answer::FACTS as $name )
					$entry['facts'][$name] = is_int( $raw['facts'][$name] ?? null ) === true && $raw['facts'][$name] >= 0 ? $raw['facts'][$name] : null;

				$entry['features'] = self::pairs( $raw['features'] ?? null, 'version', Answer::MAX_FEATURES );
				$entry['maintenance'] = ( $raw['maintenance'] ?? false ) === true;
				$entries[$host] = $entry;
			}

			return $entries;
		}

		/**
		 *	A list of { key, <second> } as the file holds it
		 *
		 *	@param		mixed			$list
		 *	@param		string		$second				rank or version
		 *	@param		int				$most
		 *
		 *	@return 	array
		 */
		private static function pairs( mixed $list, string $second, int $most ): array {

			$pairs = [];

			foreach( is_array( $list ) === true ? $list : [] as $pair )
				if( is_array( $pair ) === true && is_string( $pair['key'] ?? null ) === true && ( $second === 'rank' ? is_int( $pair[$second] ?? null ) : is_string( $pair[$second] ?? null ) ) === true && count( $pairs ) < $most )
					$pairs[] = [ 'key' => $pair['key'], $second => $pair[$second] ];

			return $pairs;
		}
	}
}

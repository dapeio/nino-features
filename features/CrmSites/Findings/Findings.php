<?php
declare(strict_types=1);

namespace Nino\Modules\CrmSites {

	/**
	 *	Findings		What the package brings to the report of the Sysadmin feature of this site, through its hook '/sysadmin/findings' (the mail of problems and the status this site gives itself). The package reads the file of the status
	 *							(Status) and nothing else: no database, no request. Where the Sysadmin feature is off or sends no mail nothing is told, and the list of the websites is the only place that shows the state.
	 *
	 *							A WEBSITE THAT STAYS DOWN is a finding of rank 3 (error) with the key crm-sites:<host>: its last FAILS tries in a row got no answer - the states of Status::failed() - and the time since its last answer, or since its first try where it
	 *							had none, is at least SPAN seconds. One failed try is a hiccup of the network, and the threshold is what the CRM can know of a website it asks every quarter of an hour at the best. A host that would make the key longer than
	 *							the report takes (120 characters) is keyed by the first 16 hexadecimal characters of the SHA-256 of the host. Only websites that are live count; one that is planned or ended is none.
	 *
	 *							ALL WEBSITES AT ONCE: where two websites or more have been tried and every one of them is down by that measure in a state that says there is no connection (unreachable or no-name), the one fault is more likely the CRM's own network than the websites': one finding of rank 3 with
	 *							the key crm-sites:network is made in place of one for each. A single website that has been tried is judged on its own.
	 *
	 *							A WEBSITE THAT REPORTS A WARNING OR AN ERROR of its own is a finding of rank 2 (warning). What counts is the last answer it gave (Status keeps it through tries that got none), so that one failed try does not take the
	 *							finding away, which the report would take for solved and say it anew when it came back. It gives way to a new answer with no warning, and to the finding of rank 3 of the same website when that is made; where the one
	 *							finding of the network is made in place of those, the rank 2 stays. The rank of the last answer is the one Answer made of its findings without those of crm-sites (a CRM instance that is asked about itself reports
	 *							the websites it asks, and a rank that stays by them would hold itself up).
	 *
	 *							The sentence is in the language of the request, which for the report is the language of the site, from the files under text/ of this folder; the report drops a sentence it cannot use (empty or longer than 300 characters),
	 *							so the host in it is cut. The words of the surface (Surface\Texts) are the language of the person at the workbench and are not used here. No finding is an event: the mail says each once, until something changes.
	 *
	 *	@package						Dape/Nino
	 */
	class Findings {

		/**	How many tries in a row a website has to fail	*/
		public const int FAILS = 3;

		/**	How many seconds have to pass since the last answer of a website, or its first try, for a website that fails	*/
		public const int SPAN = 2700;

		/**	The longest key of a finding the report takes	*/
		private const int KEY = 120;

		/**	The most characters of a host in a sentence	*/
		private const int SHOWN = 100;

		/**
		 *	'/sysadmin/findings'
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$ask					feature key => findings
		 *
		 *	@return 	void
		 */
		public static function callbackFindings( array &$appData, mixed &$ask ): void {

			if( is_array( $ask ) === false )
				return;

			$now = Clock::now( $appData );
			$tried = array_filter( Status::read( $appData ), static fn( array $entry ): bool => $entry['live'] === true && $entry['tried'] > 0 );
			$down = array_keys( array_filter( $tried, static fn( array $entry ): bool => self::down( $entry, $now ) ) );
			$words = self::words( $appData );
			// The one fault is the CRM's own network only where every website is down in a state that says there is no connection: a 404 or a redirect is an answer, and names a website
			$network = count( $tried ) >= 2 && count( $down ) === count( $tried ) && count( array_filter( $tried, static fn( array $entry ): bool => in_array( $entry['state'], [ 'unreachable', 'no-name' ], true ) === true ) ) === count( $tried );

			if( $network === true )
				$ask[\Nino\Modules\CrmSites::KEY][] = [ 'key' => \Nino\Modules\CrmSites::KEY. ':network', 'rank' => 3, 'event' => false, 'text' => $words['network'] ];

			foreach( $tried as $host => $entry ) {

				$host = (string) $host;
				$isDown = in_array( $host, $down, true );

				if( $isDown === true && $network === false )
					$ask[\Nino\Modules\CrmSites::KEY][] = [ 'key' => self::key( $host ), 'rank' => 3, 'event' => false, 'text' => strtr( $words['down'], [ '%host' => self::shown( $host ), '%minutes' => (string) intdiv( self::SPAN, 60 ) ] ) ];
				elseif( in_array( Status::answered( $entry['rank'], $entry['maintenance'] ), [ 'warning', 'error' ], true ) === true )
					$ask[\Nino\Modules\CrmSites::KEY][] = [ 'key' => self::key( $host ), 'rank' => 2, 'event' => false, 'text' => strtr( $words['warning'], [ '%host' => self::shown( $host ) ] ) ];
			}
		}

		/**
		 *	The key of the finding of a host: crm-sites:<host>, or its short form where that is longer than the report takes
		 *
		 *	@param		string		$host
		 *
		 *	@return 	string
		 */
		public static function key( string $host ): string {

			$key = \Nino\Modules\CrmSites::KEY. ':'. $host;

			return strlen( $key ) > self::KEY ? \Nino\Modules\CrmSites::KEY. ':'. substr( hash( 'sha256', $host ), 0, 16 ) : $key;
		}

		/**
		 *	Whether a website is down by the measure of the finding
		 *
		 *	@param		array 		$entry
		 *	@param		int				$now
		 *
		 *	@return 	bool
		 */
		private static function down( array $entry, int $now ): bool {

			$since = $entry['success'] > 0 ? $entry['success'] : $entry['first'];

			return Status::failed( $entry['state'] ) === true && $entry['fails'] >= self::FAILS && $now >= $since && $now - $since >= self::SPAN;
		}

		/**
		 *	A host as a sentence shows it: cut where it is long
		 *
		 *	@param		string		$host
		 *
		 *	@return 	string
		 */
		private static function shown( string $host ): string {

			return strlen( $host ) > self::SHOWN ? substr( $host, 0, self::SHOWN - 1 ). '…' : $host;
		}

		/**
		 *	The sentences, in the language of the request; en_US where the language has none
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											down, network, warning
		 */
		private static function words( array &$appData ): array {

			$locale = \Nino\Locales::getCurrentLocale( $appData );
			$file = preg_match( '/^[a-z]{2}_[A-Z]{2}$/D', $locale ) === 1 && is_file( __DIR__. '/text/'. $locale. '.php' ) === true ? __DIR__. '/text/'. $locale. '.php' : __DIR__. '/text/en_US.php';

			return (array) include $file;
		}
	}
}

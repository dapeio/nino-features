<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	/**
	 *	Fresh		What the portal marks as new: whatever came in after the visit before the one that is going on. "Seen" is not kept for each thing - there is no table and no click is counted -: the sign-in before this one is
	 *							the mark (client_accounts.visited_before, written by Accounts::visit()), and what is younger than it is what the client could not have seen when the page opened. The mark is read once for a request and for one
	 *							account. The first visit has no mark, and an account that signed in before the marks were kept has none either: nothing is new to it, rather than everything.
	 *
	 *							A package says what is new in its own things at the point fresh (Slots): how many, in which words and where to go. The pills, the numbers on a tab, the card of what is new on the start page and the
	 *							particular of the greeting all ask here, so that they cannot disagree. isNew() is what a package asks of a time of its own.
	 *
	 *	@package						Dape/Nino
	 */
	class Fresh {

		/**	What is kept of a request: the member it was read for and the mark of that member, and what the entries said for one client and one mark	*/
		private const string CACHE = './crm/portal/fresh';
		private const string TALLY = './crm/portal/fresh/tally';

		/**	The first moment a mark may name: 1 January 2000, UTC	*/
		private const int EARLIEST = 946684800;

		/**	The shape of a time the module keeps	*/
		private const string TIME = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D';

		/**
		 *	The mark: the moment of the visit before the one that is going on
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	int|null									A unix time; null for a visitor, a member of no client, the first visit and an account that has no mark
		 */
		public static function since( array &$appData ): ?int {

			if( \Nino\Modules\Crm::featureOn( $appData, 'members' ) === false )
				return null;

			$member = \Nino\Modules\Members::current( $appData );

			if( $member === null )
				return null;

			// What is kept is the mark of one member: another member in the same process reads its own
			if( ( $appData[self::CACHE]['member'] ?? null ) !== $member['id'] ) {

				$before = (string) ( Accounts::accountGet( $appData, (string) $member['id'], [ 'visited_before' ] )['visited_before'] ?? '' );
				$time = preg_match( self::TIME, $before ) === 1 ? strtotime( $before ) : false;

				// A time before the year 2000 is no sign-in of this portal: the date of a row that was written by hand or went wrong would make everything new
				$time = $time === false || $time < self::EARLIEST ? false : $time;
				$appData[self::CACHE] = [ 'member' => $member['id'], 'since' => $time === false ? null : $time ];
			}

			return $appData[self::CACHE]['since'];
		}

		/**
		 *	Drop the mark of this request: a sign-in wrote a new one
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function forget( array &$appData ): void {

			unset( $appData[self::CACHE], $appData[self::TALLY] );
		}

		/**
		 *	Whether a moment is after the mark
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$time					A time of the module, Y-m-d\TH:i:s\Z
		 *
		 *	@return 	bool											False where there is no mark or the time is none
		 */
		public static function isNew( array &$appData, string $time ): bool {

			$since = self::since( $appData );
			$moment = $since === null || $time === '' ? false : strtotime( $time );

			return $moment !== false && $moment > $since;
		}

		/**
		 *	What is new to a client, as the packages say it at the point fresh: for each entry that has more than nothing its key, the number, where to go, the words and the words of the greeting. Nothing where there is no mark.
		 *	An entry that cannot say (it throws, it answers no whole number) is left out with a warning: what cannot be told is not news
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it
		 *
		 *	@return 	array											A list in the order of the ranks; each key, count, href (a path of the portal, '' for the start page), words (one and many) and fact (one and many, or null)
		 */
		public static function counts( array &$appData, array $client ): array {

			$since = self::since( $appData );

			if( $since === null )
				return [];

			$key = ( \Nino\Modules\Members::current( $appData )['id'] ?? '' ). '|'. (int) $client['id']. '|'. $since;

			if( ( $appData[self::TALLY]['key'] ?? null ) === $key )
				return $appData[self::TALLY]['counts'];

			$counts = [];

			foreach( Slots::list( $appData, 'fresh' ) as $entry ) {

				$said = self::asked( $appData, $entry, $client );

				if( $said !== null && $said[0] > 0 )
					$counts[] = [ 'key' => $entry['key'], 'count' => $said[0], 'href' => $said[1], 'words' => $entry['words'], 'fact' => $entry['fact'] ?? null ];
			}

			$appData[self::TALLY] = [ 'key' => $key, 'counts' => $counts ];

			return $counts;
		}

		/**
		 *	What one entry says is new: how many and where to go. An entry that cannot say - it throws, it answers no whole number from nothing up or an address that is no text - is told of with a warning and says nothing
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$entry				An entry of the point fresh
		 *	@param		array 		$client
		 *
		 *	@return 	array|null								The number and the address ('' for the start page, and for a number that is none); null for an entry that cannot say
		 */
		private static function asked( array &$appData, array $entry, array $client ): ?array {

			try {
				$number = call_user_func_array( $entry['count'], [ &$appData, $client ] );

				if( is_int( $number ) === false || $number < 0 ) {
					trigger_error( 'CrmPortal: what is new in a package ('. $entry['key']. ') answered no number', E_USER_WARNING );

					return null;
				}

				// What is not new has no address to ask for
				$href = $number === 0 ? '' : call_user_func_array( $entry['href'], [ &$appData, $client ] );
			}
			catch( \Throwable $e ) {

				// A failure of the kernel ends the request; a database that is held is the answer of the page, not news that could not be told
				if( Slots::rethrows( $e ) === true )
					throw $e;

				trigger_error( 'CrmPortal: what is new in a package ('. $entry['key']. ') could not be told ('. strtok( get_class( $e ), "\0" ). ')', E_USER_WARNING );

				return null;
			}

			if( is_string( $href ) === false ) {
				trigger_error( 'CrmPortal: what is new in a package ('. $entry['key']. ') answered no address', E_USER_WARNING );

				return null;
			}

			return [ $number, $href ];
		}
	}
}

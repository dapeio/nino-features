<?php
declare(strict_types=1);

namespace Nino\Modules\CrmSites {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Settings;

	/**
	 *	Sites		The rows of the directory and the rules of their fields. A row is read through COLUMNS and nothing else: the key of a website (status_key) is a column of the table that no question of this class asks for,
	 *						so that no answer built from a row can carry it. The rules are the ones of the core where it has them - a host (Settings::validHost()), a line (Settings::line()), a text (Settings::note()) - and the
	 *						fields of the package: a state, a day. A value that is none is a refusal and never a repair, except the two ways a host is written that name the same one (capitals, one dot at the end).
	 *
	 *	@package						Dape/Nino
	 */
	class Sites {

		/**	The time of a row, UTC	*/
		public const string TIME = 'Y-m-d\TH:i:s\Z';

		/**	The states of a website	*/
		public const array STATES = [ 'planned', 'live', 'ended' ];

		/**	The most characters of the package of a website	*/
		public const int PACKAGE = 120;

		/**	The most characters of the note of a website, as Settings::note() of the core takes a text	*/
		public const int NOTE = 2000;

		/**	The columns a row is read with: all but the key	*/
		public const string COLUMNS = 'id, client_id, host, state, golive, package, domain_until, note, key_set_at, created_at, updated_at';

		/**
		 *	Whether a text is a day of the calendar, Y-m-d
		 *
		 *	@param		string		$day
		 *
		 *	@return 	bool
		 */
		public static function day( string $day ): bool {

			return preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', $day, $found ) === 1 && checkdate( (int) $found[2], (int) $found[3], (int) $found[1] ) === true;
		}

		/**
		 *	The host a text names: blanks at either end and capitals are no part of it, nor is one dot at the end - the name of a host in full
		 *
		 *	@param		string		$text
		 *
		 *	@return 	string|null								The host as it is kept; null for a text that is none (no scheme, port, path or blank in it, no address of numbers)
		 */
		public static function host( string $text ): ?string {

			$host = strtolower( trim( $text, " \t" ) );

			if( str_ends_with( $host, '.' ) === true )
				$host = substr( $host, 0, -1 );

			return Settings::validHost( $host ) === true ? $host : null;
		}

		/**
		 *	The row of a website as the surface shows it
		 *
		 *	@param		array 		$row					As the columns say
		 *
		 *	@return 	array											id, client_id, host, state, golive, package, domain_until, note, key_set (whether a key was made), key_set_at, created_at, updated_at
		 */
		public static function shape( array $row ): array {

			return [
				'id' => (int) $row['id'],
				'client_id' => (int) $row['client_id'],
				'host' => (string) $row['host'],
				'state' => (string) $row['state'],
				'golive' => (string) $row['golive'],
				'package' => (string) $row['package'],
				'domain_until' => (string) $row['domain_until'],
				'note' => (string) $row['note'],
				'key_set' => (string) $row['key_set_at'] !== '',
				'key_set_at' => (string) $row['key_set_at'],
				'created_at' => (string) $row['created_at'],
				'updated_at' => (string) $row['updated_at'],
			];
		}

		/**
		 *	One website
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *
		 *	@return 	array|null
		 */
		public static function get( array &$appData, int $id ): ?array {

			$row = Db::row( $appData, 'SELECT '. self::COLUMNS. ' FROM sites WHERE id = :id', [ 'id' => $id ] );

			return $row === null ? null : self::shape( $row );
		}

		/**
		 *	The websites, by host: all of them, or those of one client
		 *
		 *	@param		array 		&$appData
		 *	@param		int|null	$client				The id of a client; null for all
		 *
		 *	@return 	array											A list of rows as shape() has them
		 */
		public static function all( array &$appData, ?int $client = null ): array {

			$rows = $client === null ? Db::rows( $appData, 'SELECT '. self::COLUMNS. ' FROM sites ORDER BY host, id' ) : Db::rows( $appData, 'SELECT '. self::COLUMNS. ' FROM sites WHERE client_id = :client ORDER BY host, id', [ 'client' => $client ] );

			return array_map( [ self::class, 'shape' ], $rows );
		}

		/**
		 *	How many websites a client has, and how many of them are live
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											client id => [ count, live ]
		 */
		public static function counts( array &$appData ): array {

			$counts = [];

			foreach( Db::rows( $appData, 'SELECT client_id, COUNT(*) AS n, SUM( CASE WHEN state = \'live\' THEN 1 ELSE 0 END ) AS live FROM sites GROUP BY client_id' ) as $row )
				$counts[(int) $row['client_id']] = [ 'count' => (int) $row['n'], 'live' => (int) $row['live'] ];

			return $counts;
		}

		/**
		 *	How many live websites a client has
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$client
		 *
		 *	@return 	int
		 */
		public static function live( array &$appData, int $client ): int {

			return (int) ( Db::row( $appData, 'SELECT COUNT(*) AS n FROM sites WHERE client_id = :client AND state = \'live\'', [ 'client' => $client ] )['n'] ?? 0 );
		}

		/**
		 *	The client as the surface shows it next to a website: the id, the number, how it is called, its division and whether it is active - no address, no phone, no note
		 *
		 *	@param		array 		$client				As Clients::get() has it
		 *
		 *	@return 	array
		 */
		public static function client( array $client ): array {

			return [ 'id' => (int) $client['id'], 'number' => (string) $client['number'], 'title' => (string) $client['title'], 'division' => (string) $client['division'], 'active' => $client['active'] === true ];
		}
	}
}

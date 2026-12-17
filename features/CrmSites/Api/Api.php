<?php
declare(strict_types=1);

namespace Nino\Modules\CrmSites {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Settings;
	use Nino\Modules\Crm\Values;
	use Nino\Modules\Crm\Wipe;

	/**
	 *	Api		The actions of the websites behind the endpoint of the CRM (/crm/api):
	 *
	 *						crm-sites/list		all websites by host, each with the client it is of (id, number, title, division, active) and its status (Status::view(): what the website reported of itself, by host, and for each version whether it is older than this
	 *															site's), the most the directory holds (limit), what the account may do (can.write) and the versions of this site (own: nino, php). It only reads
	 *						crm-sites/client	the websites of one client (client_id), with the client, the status of each and own. It only reads
	 *						crm-sites/save		make a website - client_id and host, and any of state (planned by default), golive, package, domain_until and note - or change one (id): only the fields that are sent are changed, a field that is sent
	 *															is checked whole and a post with one that is not valid changes nothing. The answer is the website, and created
	 *						crm-sites/delete	delete a website (id)
	 *						crm-sites/key			make the key of a website (id) and answer it - once: it is the only answer anywhere that carries it (key), with the day it was made (key_set_at). A key that was made before is replaced
	 *						crm-sites/fetch		ask one website (id) for its status at once, whatever its state, and answer it (status) with own: the button of the owner. It takes the lock of the run, which it does not wait for (503 crm_sites_fetch_busy), refuses a
	 *															website that was tried less than Poll::GAP_FETCH seconds ago (429 crm_sites_fetch_soon) and one that has no key (409 crm_sites_no_key), and gives the request Poll::TIMEOUT seconds. It writes the file of the
	 *															status, never the database, and is no read in the sense of the endpoint (the page cache of the site is dropped after it, as after every action that is not said to read)
	 *
	 *						The guard of every action is Values::permit() of the core: the permission of the CRM reads, and the actions that write - fetch among them - ask the permission of the panel of this package as well (CrmSites::PERM) - an account with the
	 *						first and not the second reads the directory and is refused the rest with 403 not_allowed, before the post is read. Every field is checked before it is used and a refusal is a code and a status, never a partial
	 *						save: crm_sites_format (a field that is none), crm_sites_id, crm_sites_client (400, the id of a client that is none), crm_sites_host, crm_sites_state, crm_sites_golive, crm_sites_until, crm_sites_package,
	 *						crm_sites_note (400, the value is not valid), crm_sites_client_unknown and crm_sites_unknown (404, the client or the website is not there), crm_sites_host_taken (409, another website has the host - however
	 *						it is written: capitals and one dot at the end name the same host), crm_sites_full (409, the directory holds LIMIT websites), crm_wipe_unfinished (409, a run of the test phase is not finished: nothing is made then) and, of
	 *						fetch, crm_sites_no_key (409), crm_sites_fetch_soon (429) and crm_sites_fetch_busy (503).
	 *
	 *						Concurrency. Every write is one transaction that holds the write lock (Db::transaction()) and asks what decides inside it: that the client is there, that no run of the test phase is open, that the website is there,
	 *						that no other website has the host, how many websites there are. The orders a save can meet are the ones of its neighbours, and each answer is true of one of them: the client is deleted before it - the save finds
	 *						no client and answers 404 - or after it - the row is there and the deletion of the client takes it with it (or is held by it, where it is live); a second save of the same host is before or after the first and the
	 *						second answers 409; the 51st website counts the 50 before it, so that two saves that meet at 49 make one of them; a delete and a save of the same website are one after the other, and the save after the delete
	 *						answers 404. The last save wins a field both of them send: the actions keep no version of a website.
	 *
	 *	@package						Dape/Nino
	 */
	class Api {

		/**	The key of the package: the actions are named by it	*/
		public const string KEY = 'crm-sites';

		/**	What a save is posted: the fields of a website that the owner writes, and the id of the one that is changed	*/
		private const array FIELDS = [ 'id', 'client_id', 'host', 'state', 'golive', 'package', 'domain_until', 'note' ];

		/**	What a new website has where a post leaves the field out	*/
		private const array DEFAULTS = [ 'state' => 'planned', 'golive' => '', 'package' => '', 'domain_until' => '', 'note' => '' ];

		/**
		 *	@return 	array											action => [ class, method ]
		 */
		public static function actions(): array {

			return [
				self::KEY. '/list' => [ self::class, 'apiList' ],
				self::KEY. '/client' => [ self::class, 'apiClient' ],
				self::KEY. '/save' => [ self::class, 'apiSave' ],
				self::KEY. '/delete' => [ self::class, 'apiDelete' ],
				self::KEY. '/key' => [ self::class, 'apiKey' ],
				self::KEY. '/fetch' => [ self::class, 'apiFetch' ],
			];
		}

		/**
		 *	The websites of all clients
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiList( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request, false ) === false )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request ): void {

				$clients = [];

				foreach( Clients::list( $appData ) as $client )
					$clients[(int) $client['id']] = Sites::client( $client );

				$sites = array_map( static fn( array $site ): array => $site + [ 'client' => $clients[$site['client_id']] ?? null ], self::withStatus( $appData, Sites::all( $appData ) ) );

				\Nino\Http::ok( $request, [ 'sites' => $sites, 'limit' => \Nino\Modules\CrmSites::LIMIT, 'can' => self::can( $appData ), 'own' => Status::own() ] );
			}, true );
		}

		/**
		 *	The websites of one client: client_id
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiClient( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request, false ) === false )
				return;

			$client = \Nino\Modules\Crm\Api::id( $request, Values::posted(), 'crm_sites_client', 'client_id' );

			if( $client === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $client ): void {

				$found = Clients::get( $appData, $client );

				if( $found === null ) {
					\Nino\Http::fail( $request, 404, 'there is no such client', 'crm_sites_client_unknown', [], 'client_id' );
					return;
				}

				\Nino\Http::ok( $request, [ 'client' => Sites::client( $found ), 'sites' => self::withStatus( $appData, Sites::all( $appData, $client ) ), 'limit' => \Nino\Modules\CrmSites::LIMIT, 'can' => self::can( $appData ), 'own' => Status::own() ] );
			}, true );
		}

		/**
		 *	Make a website or change one
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiSave( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request, true ) === false )
				return;

			$data = Values::posted();
			$id = null;

			if( array_key_exists( 'id', $data ) === true && $data['id'] !== null ) {

				$id = \Nino\Modules\Crm\Api::id( $request, $data, 'crm_sites_id' );

				if( $id === null )
					return;
			}

			$fields = self::read( $request, $data, $id === null );

			if( $fields === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $id, $fields ): void {

				$made = Db::transaction( $appData, static function( \PDO $pdo ) use ( &$appData, $id, $fields ): int|string {

					if( Wipe::unfinished( $appData ) === true )
						return 'wiping';

					if( array_key_exists( 'client_id', $fields ) === true && Db::row( $appData, 'SELECT id FROM clients WHERE id = :id', [ 'id' => $fields['client_id'] ] ) === null )
						return 'client';

					if( $id !== null && Db::row( $appData, 'SELECT id FROM sites WHERE id = :id', [ 'id' => $id ] ) === null )
						return 'unknown';

					if( array_key_exists( 'host', $fields ) === true && Db::row( $appData, 'SELECT id FROM sites WHERE host = :host AND id <> :id', [ 'host' => $fields['host'], 'id' => $id ?? 0 ] ) !== null )
						return 'taken';

					$time = gmdate( Sites::TIME );

					if( $id === null ) {

						if( (int) ( Db::row( $appData, 'SELECT COUNT(*) AS n FROM sites' )['n'] ?? 0 ) >= \Nino\Modules\CrmSites::LIMIT )
							return 'full';

						$row = $fields + self::DEFAULTS;
						Db::exec( $appData, 'INSERT INTO sites ( client_id, host, state, golive, package, domain_until, note, created_at, updated_at ) VALUES ( :client_id, :host, :state, :golive, :package, :domain_until, :note, :time, :time )',
							[ 'client_id' => $row['client_id'], 'host' => $row['host'], 'state' => $row['state'], 'golive' => $row['golive'], 'package' => $row['package'], 'domain_until' => $row['domain_until'], 'note' => $row['note'], 'time' => $time ] );

						return (int) $pdo->lastInsertId();
					}

					// The names of the columns are the keys of FIELDS that read() kept: no text of the post is one of them
					$set = array_map( static fn( string $column ): string => $column. ' = :'. $column, array_keys( $fields ) );

					if( $set !== [] )
						Db::exec( $appData, 'UPDATE sites SET '. implode( ', ', $set ). ', updated_at = :time WHERE id = :id', $fields + [ 'time' => $time, 'id' => $id ] );

					return $id;
				} );

				if( is_string( $made ) === true ) {
					self::refuse( $request, $made );
					return;
				}

				\Nino\Modules\Crm\Api::made( $appData, ( $id === null ? 'Added' : 'Changed' ). ' website '. $made );
				\Nino\Http::ok( $request, [ 'site' => Sites::get( $appData, $made ), 'created' => $id === null ] );
			} );
		}

		/**
		 *	Delete a website: id
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiDelete( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request, true ) === false )
				return;

			$id = \Nino\Modules\Crm\Api::id( $request, Values::posted(), 'crm_sites_id' );

			if( $id === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $id ): void {

				// One statement, which is one step of the database: the row is there to delete or it is not
				if( Db::exec( $appData, 'DELETE FROM sites WHERE id = :id', [ 'id' => $id ] ) !== 1 ) {
					self::refuse( $request, 'unknown' );
					return;
				}

				\Nino\Modules\Crm\Api::made( $appData, 'Deleted website '. $id );
				\Nino\Http::ok( $request, [ 'deleted' => $id ] );
			} );
		}

		/**
		 *	Make the key of a website: id. The key is in this answer and in no other
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiKey( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request, true ) === false )
				return;

			$id = \Nino\Modules\Crm\Api::id( $request, Values::posted(), 'crm_sites_id' );

			if( $id === null )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $id ): void {

				$key = bin2hex( random_bytes( 32 ) );
				$time = gmdate( Sites::TIME );

				$made = Db::transaction( $appData, static function( \PDO $pdo ) use ( &$appData, $id, $key, $time ): string {

					if( Wipe::unfinished( $appData ) === true )
						return 'wiping';

					return Db::exec( $appData, 'UPDATE sites SET status_key = :key, key_set_at = :time, updated_at = :time WHERE id = :id', [ 'key' => $key, 'time' => $time, 'id' => $id ] ) === 1 ? '' : 'unknown';
				} );

				if( $made !== '' ) {
					self::refuse( $request, $made );
					return;
				}

				\Nino\Modules\Crm\Api::made( $appData, 'Made the key of website '. $id );
				\Nino\Http::ok( $request, [ 'id' => $id, 'key' => $key, 'key_set_at' => $time ] );
			} );
		}

		/**
		 *	Ask one website for its status at once: id
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiFetch( array &$appData, array &$request ): void {

			if( self::guard( $appData, $request, true ) === false )
				return;

			$id = \Nino\Modules\Crm\Api::id( $request, Values::posted(), 'crm_sites_id' );

			if( $id === null )
				return;

			// A held database is the 503 that says nothing was changed: the one write of the action is the file of the status
			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request, $id ): void {

				$status = Poll::fetch( $appData, $id );

				if( is_string( $status ) === true ) {
					self::refuse( $request, $status );
					return;
				}

				\Nino\Http::ok( $request, [ 'id' => $id, 'status' => $status, 'own' => Status::own() ] );
			}, true );
		}

		/**
		 *	What the account may do: write is the permission of the panel of the package - the permission of the CRM, which every action asks, is held already
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											write (bool)
		 */
		public static function can( array &$appData ): array {

			return [ 'write' => \Nino\Auth::checkPermission( $appData, \Nino\Modules\CrmSites::PERM ) === true ];
		}

		/**
		 *	The guard of an action: the permission of the CRM, and for one that writes the permission of the panel as well
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		bool			$write
		 *
		 *	@return 	bool											false where the refusal is the answer
		 */
		private static function guard( array &$appData, array &$request, bool $write ): bool {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return false;

			return $write === false || Values::permit( $appData, $request, \Nino\Modules\CrmSites::PERM ) === true;
		}

		/**
		 *	What a save is posted, checked field by field before any is used
		 *
		 *	@param		array 		&$request
		 *	@param		array 		$data
		 *	@param		bool			$create				A new website: client_id and host are needed
		 *
		 *	@return 	array|null								column => value of the fields that were sent; null after the 400 that says what is wrong
		 */
		private static function read( array &$request, array $data, bool $create ): ?array {

			foreach( array_keys( $data ) as $name )
				if( in_array( (string) $name, self::FIELDS, true ) === false ) {
					\Nino\Http::fail( $request, 400, 'the post has a field that is none', 'crm_sites_format' );
					return null;
				}

			$fields = [];

			if( $create === true || array_key_exists( 'client_id', $data ) === true ) {

				$client = \Nino\Modules\Crm\Api::id( $request, $data, 'crm_sites_client', 'client_id' );

				if( $client === null )
					return null;

				$fields['client_id'] = $client;
			}

			if( $create === true || array_key_exists( 'host', $data ) === true ) {

				$host = is_string( $data['host'] ?? null ) === true ? Sites::host( $data['host'] ) : null;

				if( $host === null ) {
					\Nino\Http::fail( $request, 400, 'the host is not valid', 'crm_sites_host', [], 'host' );
					return null;
				}

				$fields['host'] = $host;
			}

			foreach( [ 'state' => 'crm_sites_state', 'golive' => 'crm_sites_golive', 'domain_until' => 'crm_sites_until', 'package' => 'crm_sites_package', 'note' => 'crm_sites_note' ] as $field => $code ) {

				if( array_key_exists( $field, $data ) === false )
					continue;

				$value = is_string( $data[$field] ) === true ? self::value( $field, $data[$field] ) : null;

				if( $value === null ) {
					\Nino\Http::fail( $request, 400, 'the '. $field. ' is not valid', $code, [ 'package' => [ Sites::PACKAGE ], 'note' => [ Sites::NOTE ] ][$field] ?? [], $field );
					return null;
				}

				$fields[$field] = $value;
			}

			return $fields;
		}

		/**
		 *	The value of a field of text as it is kept
		 *
		 *	@param		string		$field
		 *	@param		string		$text
		 *
		 *	@return 	string|null								null for a text that is none
		 */
		private static function value( string $field, string $text ): ?string {

			if( $field === 'state' )
				return in_array( $text, Sites::STATES, true ) === true ? $text : null;

			if( $field === 'golive' || $field === 'domain_until' )
				return $text === '' || Sites::day( $text ) === true ? $text : null;

			$value = $field === 'package' ? Settings::line( $field, $text, Sites::PACKAGE ) : Settings::note( $field, $text );

			return is_string( $value ) === true ? $value : null;
		}

		/**
		 *	The answer to a write that was refused inside the transaction
		 *
		 *	@param		array 		&$request
		 *	@param		string		$why					wiping, client, unknown, taken, no-key, soon, busy or full
		 *
		 *	@return 	void
		 */
		private static function refuse( array &$request, string $why ): void {

			match( $why ) {
				'wiping' => \Nino\Http::fail( $request, 409, 'the test phase is not finished yet', 'crm_wipe_unfinished' ),
				'client' => \Nino\Http::fail( $request, 404, 'there is no such client', 'crm_sites_client_unknown', [], 'client_id' ),
				'unknown' => \Nino\Http::fail( $request, 404, 'there is no such website', 'crm_sites_unknown' ),
				'taken' => \Nino\Http::fail( $request, 409, 'another website has that host', 'crm_sites_host_taken', [], 'host' ),
				'no-key' => \Nino\Http::fail( $request, 409, 'the website has no key', 'crm_sites_no_key' ),
				'soon' => self::wait( $request, 429, 'the website was asked a moment ago', 'crm_sites_fetch_soon', (string) Poll::GAP_FETCH ),
				'busy' => self::wait( $request, 503, 'another fetch of a status is running', 'crm_sites_fetch_busy', '5' ),
				default => \Nino\Http::fail( $request, 409, 'the directory is full', 'crm_sites_full', [ \Nino\Modules\CrmSites::LIMIT ] ),
			};
		}

		/**
		 *	The websites with the status of each, from the file of the status
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$sites				A list of rows as Sites::shape() has them
		 *
		 *	@return 	array
		 */
		private static function withStatus( array &$appData, array $sites ): array {

			$entries = Status::read( $appData );
			$own = Status::own();

			return array_map( static fn( array $site ): array => $site + [ 'status' => Status::view( $entries[$site['host']] ?? null, $own ) ], $sites );
		}

		/**
		 *	A refusal that the person is asked to wait out: the status and the time to wait
		 *
		 *	@param		array 		&$request
		 *	@param		int				$status
		 *	@param		string		$error
		 *	@param		string		$code
		 *	@param		string		$seconds
		 *
		 *	@return 	void
		 */
		private static function wait( array &$request, int $status, string $error, string $code, string $seconds ): void {

			\Nino\Http::fail( $request, $status, $error, $code );
			$request['/nino/http/response']['header']['Retry-After'] = $seconds;
		}
	}
}

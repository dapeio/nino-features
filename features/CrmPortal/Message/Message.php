<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Settings;

	/**
	 *	Message		The messages the owner wrote to the client, as the portal shows them over the head of a page, and the member's way to put one away. A message is its text - the one to every client (the setting
	 *								portal_message, with the time it was written in portal_state) and the one to this client (a row of portal_messages: no row, no message) - and the SHA-256 of that text names it: POST /.crm/portal/message/dismiss
	 *								keeps a row (the member, the sum, the time) in portal_dismissals, and the card of a message whose sum has a row of the signed-in member is not drawn. A message the owner changes has another sum and is there again; every
	 *								member puts away for itself, and nobody else sees a trace of it (no count in the surface, no entry in a log, no mail).
	 *
	 *								Only the signed-in member of a client may post (a visitor and a member of no client are answered 404, and so is a member whose client was deleted while the form was on its way: the sum is kept in a transaction that begins with the look at the row of the account at the client). A token that is not the session's is the redirect to the page with ?state=expired; a sum that is no message
	 *								of the member now - a text the owner has changed since the page was drawn, or one that was never written - keeps no row. Every answer that is no 404 is a redirect (303) to the page the form stood on
	 *								(next, see Gate::onward()), the start page of the portal where it names none.
	 *
	 *	@package						Dape/Nino
	 */
	class Message {

		/**	The route the form posts to, and the longest message to a client	*/
		public const string ROUTE = '/.crm/portal/message/dismiss';
		public const int MAX = 2000;

		/**	The parts of the query a page says once and a redirect to it does not repeat	*/
		public const array TRANSIENT = [ 'state', 'field', 'why', 'login', 'sign', 'sign-state', 'welcome', 'language', 'consent' ];

		private const string TIME = 'Y-m-d\TH:i:s\Z';

		/**
		 *	The message to one client
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$clientId
		 *
		 *	@return 	array										text and written ('' and '' where there is none)
		 */
		public static function of( array &$appData, int $clientId ): array {

			$row = Db::row( $appData, 'SELECT text, written FROM portal_messages WHERE client_id = :id', [ 'id' => $clientId ] );

			return $row === null ? [ 'text' => '', 'written' => '' ] : [ 'text' => (string) $row['text'], 'written' => (string) $row['written'] ];
		}

		/**
		 *	Which of the clients have a message
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$ids					The ids of the clients
		 *
		 *	@return 	array										The ids that have one
		 */
		public static function held( array &$appData, array $ids ): array {

			$held = array_map( 'intval', array_column( Db::rows( $appData, 'SELECT client_id FROM portal_messages' ), 'client_id' ) );

			return array_values( array_intersect( array_map( 'intval', $ids ), $held ) );
		}

		/**
		 *	Write the message to a client, or take it away (an empty text). The time is the time of the write
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$clientId
		 *	@param		string		$text					Empty to remove the message
		 *
		 *	@return 	array|string							text and written, as of() has them; or why not: 'unknown' (no such client), 'long:message' or 'format:message'
		 */
		public static function set( array &$appData, int $clientId, string $text ): array|string {

			if( \Nino\Modules\Crm\Clients::get( $appData, $clientId ) === null )
				return 'unknown';

			$text = trim( str_replace( [ "\r\n", "\r" ], "\n", $text ) );

			if( mb_strlen( $text, 'UTF-8' ) > self::MAX )
				return 'long:message';

			// A text that is no UTF-8 is none: preg_match() answers false for it
			if( preg_match( '/[^\P{Cc}\n\t]|[\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', $text ) !== 0 )
				return 'format:message';

			if( $text === '' )
				Db::exec( $appData, 'DELETE FROM portal_messages WHERE client_id = :id', [ 'id' => $clientId ] );
			else {

				// One statement that writes only while the client is there; the foreign key refuses the rest. Orders against the deletion of the client: the text is written and then deleted with the client, or the client goes first and nothing is written - 'unknown', never a row of a client that is gone
				try {
					$written = Db::exec( $appData, 'INSERT INTO portal_messages ( client_id, text, written ) SELECT :id, :text, :at WHERE EXISTS ( SELECT 1 FROM clients WHERE id = :again ) ON CONFLICT( client_id ) DO UPDATE SET text = excluded.text, written = excluded.written', [ 'id' => $clientId, 'text' => $text, 'at' => gmdate( self::TIME ), 'again' => $clientId ] );
				}
				catch( \PDOException $e ) {

					// Only a refusal of the key - the client is not there - is "unknown": a database that is held, or any other failure, goes on to the caller, which answers it as it is
					if( is_array( $e->errorInfo ) === false || (int) ( $e->errorInfo[1] ?? 0 ) !== 19 )
						throw $e;

					$written = 0;
				}

				if( $written === 0 )
					return 'unknown';
			}

			return self::of( $appData, $clientId );
		}

		/**
		 *	The messages the client reads now: the one to every client first, then the one to this client - those with a text
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it
		 *
		 *	@return 	array										A list of text (without a null byte, trimmed), at (the time it was written, UTC) and sha256 (of the text)
		 */
		public static function current( array &$appData, array $client ): array {

			$all = Settings::all( $appData );
			$own = self::of( $appData, (int) $client['id'] );
			$messages = [];

			foreach( [ [ (string) $all['portal_message'], self::state( $appData, 'message_at' ) ], [ $own['text'], $own['written'] ] ] as [ $text, $at ] ) {

				$text = trim( str_replace( "\0", '', $text ) );

				if( $text !== '' )
					$messages[] = [ 'text' => $text, 'at' => $at, 'sha256' => hash( 'sha256', $text ) ];
			}

			return $messages;
		}

		/**
		 *	The sums of the messages a member has put away
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$member				The id of the member
		 *
		 *	@return 	array										A list of sums
		 */
		public static function dismissed( array &$appData, string $member ): array {

			return array_map( 'strval', array_column( Db::rows( $appData, 'SELECT sha256 FROM portal_dismissals WHERE member_id = :member', [ 'member' => $member ] ), 'sha256' ) );
		}

		/**
		 *	'/crm/settings/changed' for the message to every client: the time it was written, kept by the module beside the text (Settings::add(), written)
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$value				As stored
		 *	@param		bool			$changed			Whether the value is another than the one before
		 *
		 *	@return 	void
		 */
		public static function written( array &$appData, string $value, bool $changed ): void {

			if( $changed === true )
				self::keep( $appData, 'message_at', $value === '' ? '' : gmdate( self::TIME ) );
		}

		/**
		 *	A moment the portal keeps in its own table, beside the settings of the owner
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$name
		 *	@param		string		$value
		 *
		 *	@return 	void
		 */
		public static function keep( array &$appData, string $name, string $value ): void {

			Db::exec( $appData, 'INSERT INTO portal_state ( name, value ) VALUES ( :n, :v ) ON CONFLICT( name ) DO UPDATE SET value = excluded.value', [ 'n' => $name, 'v' => $value ] );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		string		$name
		 *
		 *	@return 	string										''  where it was never kept
		 */
		public static function state( array &$appData, string $name ): string {

			return (string) ( Db::row( $appData, 'SELECT value FROM portal_state WHERE name = :n', [ 'n' => $name ] )['value'] ?? '' );
		}

		/**
		 *	'/nino/http/response/POST://.crm/portal/message/dismiss': the form on the card of a message
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackDismiss( array &$appData, array &$request ): void {

			$who = Accounts::actor( $appData );

			if( $who === null ) {
				Gate::notFound( $request );

				return;
			}

			[ $client, $member ] = $who;
			$onward = Gate::onward( $appData, $_POST['next'] ?? null );
			$page = $onward === '' ? Pages::base( $appData ) : $onward;

			// The token comes first, whether the project has a start page or not: with none the answer is the 404 of a page that is not there, and nothing is written
			if( \Nino\Csrf::blocked( $request ) === true ) {
				Gate::redirect( $appData, $request, $page === '' ? '' : Gate::withState( $page, 'message-expired' ) );

				return;
			}

			// The privacy text comes first
			if( Gate::privacyFirst( $appData, $request, $client ) === true )
				return;

			$sum = $_POST['sha256'] ?? null;

			// Only the sum of a message that is there now is kept: nothing else is a message of this member
			if( is_string( $sum ) === true && in_array( $sum, array_column( self::current( $appData, $client ), 'sha256' ), true ) === true ) {

				// Orders against the removal of the account or of the client: the sum is kept and then taken with the account, or the account goes first and nothing is kept - 404, as for a client that is not there
				$kept = Write::asAccount( $appData, $request, (int) $client['id'], (string) $member['id'], static function( \PDO $pdo ) use ( $member, $sum ): bool {

					$pdo->prepare( 'INSERT OR IGNORE INTO portal_dismissals ( member_id, sha256, at ) VALUES ( :member, :sha256, :at )' )->execute( [ 'member' => (string) $member['id'], 'sha256' => $sum, 'at' => gmdate( self::TIME ) ] );

					return true;
				} );

				if( $kept === null )
					return;
			}

			Gate::redirect( $appData, $request, $page );
		}

		/**
		 *	The answer of the form where a lock stops what follows the write of the sum: the redirect to the page the member came from, as callbackDismiss() answers it, and the message is put away
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function kept( array &$appData, array &$request ): void {

			$onward = Gate::onward( $appData, $_POST['next'] ?? null );

			Gate::redirect( $appData, $request, $onward === '' ? Pages::base( $appData ) : $onward );
		}

		/**
		 *	The messages the accounts of a client put away, in the transaction of the deletion of a client
		 *
		 *	@param		callable	$run					( string $sql, array $params = [] ): int, a statement of the transaction
		 *	@param		array 		$members			The ids of the accounts
		 *
		 *	@return 	void
		 */
		public static function erase( callable $run, array $members ): void {

			$named = [];

			foreach( array_values( $members ) as $at => $member )
				$named['v'. $at] = (string) $member;

			if( $named !== [] )
				$run( 'DELETE FROM portal_dismissals WHERE member_id IN ( '. implode( ', ', array_map( static fn( string $name ): string => ':'. $name, array_keys( $named ) ) ). ' )', $named );
		}
	}
}

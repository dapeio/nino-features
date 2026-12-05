<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	use Nino\Modules\Crm\Records;
	use Nino\Modules\Crm\Settings;

	/**
	 *	Privacy		The privacy text in the portal: the text the owner keeps in the settings (privacy_text, with its line breaks) and where a client stands with it. What the portal keeps is that the client took note of the text
	 *								- a record of the kind privacy: the text as it was shown, its hash, the account, the time and the address and browser -, never a consent: the box says the text was read and taken note of, the button confirms. A
	 *								client has taken note of the text of now; a text that is changed is asked again (the day it changed is kept in portal_state). Where the owner keeps no text the portal asks for nothing and
	 *								says so (asked false).
	 *
	 *								POST /.crm/portal/privacy keeps the agreement: only the signed-in member of a client may post (a visitor and a member of no client are answered 404), a token that is not the session's, a
	 *								text that changed after the form was drawn (the form carries the hash of the text it showed), a box that was not ticked and a text that is none are redirects to the page with a state in the query
	 *								(expired, changed, unchecked, invalid); a second post makes no second record. No mail goes out. The page it leads to is the next step of the gate, else the page the member wanted.
	 *
	 *								The kind privacy is entered with foreign: a package that has a person with no account - the sign-up of a workshop - keeps its proof in the same kind, with the key of that package as its origin and the
	 *								reference of its own to the thing the person agreed in (Records::add() with ref and at). The portal does not write it: the package asks text() and agreed() and writes the record itself.
	 *
	 *	@package						Dape/Nino
	 */
	class Privacy {

		/**	The kind of the record, and the route the form posts to	*/
		public const string KIND = 'privacy';
		public const string ROUTE = '/.crm/portal/privacy';

		/**	The longest text of the privacy policy the settings take	*/
		public const int MAX = 20000;

		/**	The states a page says after a post	*/
		public const array STATES = [ 'agreed', 'unchecked', 'invalid', 'expired', 'changed' ];

		/**
		 *	The text of the privacy policy as the portal shows it now
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										'' where the portal asks for nothing
		 */
		public static function text( array &$appData ): string {

			return Settings::get( $appData, 'privacy_text' );
		}

		/**
		 *	The hash of a text: what a record of the kind keeps beside the text, and what an agreement is compared by
		 *
		 *	@param		string		$text
		 *
		 *	@return 	string										64 hexadecimal characters
		 */
		public static function hash( string $text ): string {

			return hash( 'sha256', $text );
		}

		/**
		 *	Where a client stands with the privacy text of now. What counts is the hash of the text and no date: where the owner puts an earlier text back, the agreement that was given to that very text counts again - it was given to this text, and it is as true as it was
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$clientId
		 *
		 *	@return 	array											asked (the portal has a text to agree to), agreed (a record holds the hash of that text), at (the time of the newest such record), member_name (who agreed: the name of the account, its address where it has none) and origin (crm-portal, or the key of the package that kept the proof); '' for the last three where not agreed
		 */
		public static function standing( array &$appData, int $clientId ): array {

			$text = self::text( $appData );

			return self::shape( $text, $text === '' ? null : self::found( Records::of( $appData, $clientId, self::KIND ), self::hash( $text ) ) );
		}

		/**
		 *	The standing of several clients with the privacy text of now, read in one question
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$ids					The ids of the clients
		 *
		 *	@return 	array											client id => as standing() has it
		 */
		public static function standings( array &$appData, array $ids ): array {

			$text = self::text( $appData );
			$records = $text === '' ? [] : Records::ofClients( $appData, $ids, self::KIND );
			$standing = [];

			foreach( $ids as $id )
				if( is_int( $id ) === true )
					$standing[$id] = self::shape( $text, $text === '' ? null : self::found( (array) ( $records[$id] ?? [] ), self::hash( $text ) ) );

			return $standing;
		}

		/**
		 *	Whether a client has taken note of the privacy text of now: the question another package asks before it keeps what the client does
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$clientId
		 *
		 *	@return 	bool
		 */
		public static function agreed( array &$appData, int $clientId ): bool {

			return self::standing( $appData, $clientId )['agreed'] === true;
		}

		/**
		 *	The newest agreement of a client, whatever text it was to
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$clientId
		 *
		 *	@return 	array|null								The record as Records::of() has it
		 */
		public static function latest( array &$appData, int $clientId ): ?array {

			return Records::of( $appData, $clientId, self::KIND )[0] ?? null;
		}

		/**
		 *	The newest record of a list, newest first, that holds a hash
		 *
		 *	@param		array 		$records
		 *	@param		string		$hash
		 *
		 *	@return 	array|null
		 */
		private static function found( array $records, string $hash ): ?array {

			foreach( $records as $record )
				if( is_array( $record ) === true && ( $record['sha256'] ?? null ) === $hash )
					return $record;

			return null;
		}

		/**
		 *	@param		string		$text
		 *	@param		array|null	$record
		 *
		 *	@return 	array
		 */
		private static function shape( string $text, ?array $record ): array {

			if( $text === '' || $record === null )
				return [ 'asked' => $text !== '', 'agreed' => false, 'at' => '', 'member_name' => '', 'origin' => '' ];

			return [
				'asked'       => true,
				'agreed'      => true,
				'at'          => (string) $record['at'],
				'member_name' => (string) $record['member_name'] !== '' ? (string) $record['member_name'] : (string) $record['member_email'],
				'origin'      => (string) $record['origin'],
			];
		}

		/**
		 *	What is done after the text of the privacy policy was written (Settings::add(), written): the day it changed is kept - a text that is another than the one before is a new text, and the customers are asked again
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$value				As stored
		 *	@param		bool			$changed			Whether the value is another than the one before
		 *
		 *	@return 	void
		 */
		public static function written( array &$appData, string $value, bool $changed ): void {

			if( $changed === true )
				Message::keep( $appData, 'privacy_changed', gmdate( 'Y-m-d' ) );
		}

		/**
		 *	'/nino/http/response/POST://.crm/portal/privacy': the form of the privacy page. A visitor and a member of no client are answered 404; the Location is the page of the form with its state, or the next step
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackAgree( array &$appData, array &$request ): void {

			$who = Accounts::actor( $appData );

			if( $who === null ) {
				Gate::notFound( $request );

				return;
			}

			[ $client, $member ] = $who;
			$onward = Gate::onward( $appData, $_POST['next'] ?? null );

			if( \Nino\Csrf::blocked( $request ) === true ) {
				self::redirect( $appData, $request, 'expired', $onward );

				return;
			}

			$text = self::text( $appData );

			if( $text === '' ) {
				self::redirect( $appData, $request, 'invalid', $onward );

				return;
			}

			// What the customer read is what is kept: the form carries the hash of the text it showed, and a text that was changed meanwhile is not agreed to by a click on the old one
			if( ( $_POST['shown'] ?? null ) !== self::hash( $text ) ) {
				self::redirect( $appData, $request, 'changed', $onward );

				return;
			}

			if( ( $_POST['agree'] ?? null ) !== '1' ) {
				self::redirect( $appData, $request, 'unchecked', $onward );

				return;
			}

			// Posted twice - a double click, the back button - the text is agreed to once: the look at the account of the client, the look at the standing and the record are one step of one write transaction, so two posts at once do not make two records.
			// Orders against the deletion of the client: the record is written and the deletion takes it with the client, or the client goes first and nothing is written - 404, never 'agreed'
			$failed = null;

			try {
				$kept = Write::asAccount( $appData, $request, (int) $client['id'], (string) $member['id'], static function( \PDO $pdo ) use ( &$appData, $client, $member, $text, $request, &$failed ): bool {

					if( self::standing( $appData, (int) $client['id'] )['agreed'] === true )
						return true;

					$kept = Records::insert( $appData, $pdo, [
						'kind' => self::KIND, 'origin' => \Nino\Modules\CrmPortal::KEY, 'source' => \Nino\Modules\CrmPortal::KEY, 'client_id' => (int) $client['id'],
						'member' => [ 'id' => (string) $member['id'], 'email' => (string) $member['email'], 'name' => (string) $member['name'] ], 'shown' => $text,
					] + Accounts::source( $appData, $request ) );

					if( is_string( $kept ) === true )
						$failed = $kept;

					return $failed === null;
				} );
			}
			catch( \Throwable $e ) {

				// A failure of the kernel ends the request: it is no failed keeping
				if( $e instanceof \Nino\Failure )
					throw $e;

				$kept = false;
				$failed = get_class( $e );
			}

			if( $kept === null )
				return;

			if( $failed !== null ) {
				trigger_error( 'CrmPortal: the agreement to the privacy text was not kept ('. $failed. ')', E_USER_WARNING );
				Gate::answer( $request, 500, 'Internal Server Error' );

				return;
			}

			// The next step (the data of the invoice) or the page the member wanted; with neither, this page and its state
			self::redirect( $appData, $request, 'agreed', $onward, Gate::proceed( $appData, $client, $onward ) );
		}

		/**
		 *	The answer of the form where a lock stops what follows the record of the agreement - the look at the next step of the gate: the page of the form with ?state=agreed and the page the member wanted, as callbackAgree() answers it where no step is pending, and the agreement is kept
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function kept( array &$appData, array &$request ): void {

			self::redirect( $appData, $request, 'agreed', Gate::onward( $appData, $_POST['next'] ?? null ) );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$state				One of STATES
		 *	@param		string		$onward				The page to go on to, as Gate::onward() has it; the page of the form keeps it
		 *	@param		string		$next					Where a confirmed text goes on to, as Gate::proceed() has it; '' for the page itself
		 *
		 *	@return 	void
		 */
		private static function redirect( array &$appData, array &$request, string $state, string $onward, string $next = '' ): void {

			$page = Pages::address( $appData, Pages::PRIVACY );
			$to = $next !== '' ? $next : ( $page === '' ? '' : $page. '?state='. $state. ( $onward === '' ? '' : '&next='. rawurlencode( $onward ) ) );

			if( $to === '' ) {
				Gate::notFound( $request );

				return;
			}

			\Nino\Http::redirect( $appData, $request, $to, 303 );
		}
	}
}

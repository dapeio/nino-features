<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Records;
	use Nino\Modules\Crm\Settings;

	/**
	 *	Consent		What the customer has agreed to beyond the contract, and takes back. The owner writes one sentence per purpose in the settings (consent_social, the use of the work for the references and channels of the owner, and
	 *								consent_archive, the keeping of it beyond the periods); a package that asks for a consent shows its sentence where it asks (sentence()) and keeps the consent with give(), which a package that has a transaction of its own
	 *								calls inside it - an order and its consent are one step -; the consents the client holds are the records of kind consent, and a revocation is a record of kind revocation that names the consent it takes back and holds what
	 *								it held (the purpose, the project, the sentence): a consent is taken back once, and nothing a revocation does deletes anything - it acts for the future.
	 *
	 *								A consent is no record of a thing: it names no document or order of the package that asked for it - that package keeps which of its things the consent was given with, and the portal knows nothing of it. What the
	 *								client sees of it - the purpose, the project, who gave it and when, the sentence it was given with and, while it holds, the button that takes it back - is the page of the data's.
	 *
	 *								POST /.crm/portal/consent/revoke takes the button. Only the signed-in member of a client may post (a visitor and a member of no client are answered 404); a token that is not the session's is the redirect with
	 *								?state=expired; a client that has to take note of the privacy text first is sent to that page (the step of the data is the page of the data, where the button stands: it stops nothing); a consent that is none of the client's
	 *								or is taken back already is ?state=invalid. The revocation is written in a transaction that begins with the look at the row of the account at the client: where the client was deleted meanwhile the answer is the 404 of a client that is not there. Else the revocation is kept, the owner is mailed - the customer is not - and the answer is ?state=revoked, or nomail where the mail did not go out. Every answer is a redirect
	 *								to the block (#crm-consents) of the page of the data, with consent=1 beside the state, which says the state is the block's and not the form's.
	 *
	 *	@package						Dape/Nino
	 */
	class Consent {

		/**	The kinds of the records, the route the button posts to and the block it goes back to	*/
		public const string KIND = 'consent';
		public const string REVOCATION = 'revocation';
		public const string ROUTE = '/.crm/portal/consent/revoke';
		public const string ANCHOR = 'crm-consents';

		/**	What a consent is for: the use of the work by the owner, and the keeping of it	*/
		public const array PURPOSES = [ 'social', 'archive' ];

		/**	The states the block says after a post	*/
		public const array STATES = [ 'revoked', 'nomail', 'invalid', 'expired' ];

		/**
		 *	The sentence beside the box of a consent, as the portal shows it now
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$purpose			One of PURPOSES
		 *
		 *	@return 	string										'' where the portal offers no box for the purpose (or the purpose is none)
		 */
		public static function sentence( array &$appData, string $purpose ): string {

			return in_array( $purpose, self::PURPOSES, true ) === true ? Settings::get( $appData, 'consent_'. $purpose ) : '';
		}

		/**
		 *	The consents of a client with what became of them, the newest first
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$clientId
		 *
		 *	@return 	array										The records of kind consent as Records::of() has them, each with revoked: the record of kind revocation that names it, null for a consent that holds
		 */
		public static function of( array &$appData, int $clientId ): array {

			$taken = [];

			foreach( Records::of( $appData, $clientId, self::REVOCATION ) as $revocation )
				if( is_int( $revocation['parent'] ?? null ) === true )
					$taken[$revocation['parent']] = $revocation;

			return array_map( static fn( array $consent ): array => $consent + [ 'revoked' => $taken[$consent['id']] ?? null ], Records::of( $appData, $clientId, self::KIND ) );
		}

		/**
		 *	'/crm/project/figures': whether the client of each project of a list consented to the use of the work for the references of the owner, for that project or for all of them - the mark of the project list
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$args				projects (the ids) and figures
		 *
		 *	@return 	void
		 */
		public static function callbackFigures( array &$appData, array &$args ): void {

			$clients = [];

			foreach( is_array( $args['projects'] ?? null ) === true ? $args['projects'] : [] as $id ) {

				$project = \Nino\Modules\Crm\Projects::get( $appData, (string) $id );
				$number = is_array( $project ) === true ? (string) $project['client'] : '';

				if( $number !== '' && isset( $clients[$number] ) === false )
					$clients[$number] = \Nino\Modules\Crm\Clients::byNumber( $appData, $number )['id'] ?? 0;

				$args['figures'][(string) $id] = ( $args['figures'][(string) $id] ?? [] ) + [ 'consent_social' => $number !== '' && (int) $clients[$number] > 0 && self::holding( $appData, (int) $clients[$number], 'social', (string) $id ) !== null ];
			}
		}

		/**
		 *	The consent that holds for a purpose and a project of a client
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$clientId
		 *	@param		string		$purpose			One of PURPOSES
		 *	@param		string		$project			The id of the project, '' for a consent that is not for one
		 *
		 *	@return 	array|null								The newest consent of that purpose that no revocation names and that holds for the project: one given for it, or one given for all projects (project ''); null for none
		 */
		public static function holding( array &$appData, int $clientId, string $purpose, string $project ): ?array {

			foreach( self::of( $appData, $clientId ) as $consent )
				if( $consent['revoked'] === null && $consent['purpose'] === $purpose && ( $consent['project'] === $project || $consent['project'] === '' ) )
					return $consent;

			return null;
		}

		/**
		 *	Keep a consent in a transaction that is open: what a package that asks for a consent with an order does, so that the order and its consent are one step. The consent is the one the client gave with the sentence of its purpose,
		 *	as it is now; the sentence is part of the record. Nothing is written where the sentence is empty - the portal offers no box then
		 *
		 *	@param		array 		&$appData
		 *	@param		\PDO			$pdo					The connection of the transaction, Db::pdo()
		 *	@param		array 		$client				As Clients::get() has it
		 *	@param		array 		$member				id, email and name of the account that gave it
		 *	@param		string		$purpose			One of PURPOSES
		 *	@param		string		$project			The id of the project the consent is for, '' for all projects
		 *	@param		array 		$source				ip and agent, as Accounts::source() has them
		 *
		 *	@return 	array|string							The record as Records::insert() has it; or why not, see Records ('shown' where the sentence is empty), or 'gone' where the account is not the account of this client in the transaction
		 */
		public static function give( array &$appData, \PDO $pdo, array $client, array $member, string $purpose, string $project, array $source ): array|string {

			// The look at the row of the account comes first, in the transaction of the caller: a consent is the consent of an account that is the client's
			if( Accounts::holds( $pdo, (int) $client['id'], (string) $member['id'] ) === false )
				return 'gone';

			return Records::insert( $appData, $pdo, [
				'kind' => self::KIND, 'origin' => \Nino\Modules\CrmPortal::KEY, 'source' => \Nino\Modules\CrmPortal::KEY, 'client_id' => (int) $client['id'],
				'member' => [ 'id' => (string) $member['id'], 'email' => (string) $member['email'], 'name' => (string) $member['name'] ],
				'purpose' => $purpose, 'project' => $project, 'shown' => self::sentence( $appData, $purpose ),
			] + $source );
		}

		/**
		 *	Take a consent back: a record of kind revocation that names it and holds what it held. One that is none of the client's, is none or is taken back already is refused
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		int				$clientId
		 *	@param		int				$consent			The id of the record of the consent
		 *	@param		array 		$member				id, email and name of the account that takes it back
		 *	@param		array 		$source				ip and agent
		 *
		 *	@return 	array|string							The record of the revocation; or 'parent' for a consent that cannot be taken back, see Records, or null where the request is answered already - the 404 of an account that is not the account of this client any more, the 503 of a busy database - and nothing was written
		 */
		public static function revoke( array &$appData, array &$request, int $clientId, int $consent, array $member, array $source ): array|string|null {

			$why = 'parent';

			// One write transaction: the row of this account at this client is looked for in it - the record is for the account's own client alone - and the record with the line of the logbook is written in it. A refusal of the core takes
			// the transaction back with it
			try {
				$record = Write::asAccount( $appData, $request, $clientId, (string) $member['id'], static function( \PDO $pdo ) use ( &$appData, $clientId, $consent, $member, $source, &$why ): array|false {

					$made = Records::insert( $appData, $pdo, [
						'kind' => self::REVOCATION, 'origin' => \Nino\Modules\CrmPortal::KEY, 'source' => \Nino\Modules\CrmPortal::KEY, 'client_id' => $clientId, 'parent' => $consent,
						'member' => [ 'id' => (string) $member['id'], 'email' => (string) $member['email'], 'name' => (string) $member['name'] ],
					] + $source );

					if( is_string( $made ) === true ) {
						$why = $made;

						return false;
					}

					// The key of the mail to the owner is kept in this transaction, with the record
					$number = (string) ( Db::row( $appData, 'SELECT number FROM clients WHERE id = :id', [ 'id' => $clientId ] )['number'] ?? '' );

					if( Mail::keepIn( $appData, [ 'id' => $clientId, 'number' => $number ], Mail::revocationKey( (int) $made['id'] ) ) === false ) {
						$why = 'parent';

						return false;
					}

					return $made;
				} );
			}
			catch( \PDOException $e ) {

				// A failure after the COMMIT - what Write::run() reads once the revocation is kept - is no failed write: the route answers it as the revocation that is kept (CrmPortal::init())
				if( ( $appData[Write::KEPT] ?? false ) === true )
					throw $e;

				return 'write';
			}

			return $record === false ? $why : $record;
		}

		/**
		 *	'/nino/http/response/POST://.crm/portal/consent/revoke': the button of a consent in the block of the page of the data
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackRevoke( array &$appData, array &$request ): void {

			$who = Accounts::actor( $appData );

			if( $who === null ) {
				Gate::notFound( $request );

				return;
			}

			[ $client, $member ] = $who;

			if( \Nino\Csrf::blocked( $request ) === true ) {
				self::redirect( $appData, $request, 'expired' );

				return;
			}

			// The privacy text comes first; the step of the data is the page of the data itself, where the button stands, so it stops nothing
			if( Gate::pending( $appData, $client ) === Gate::PRIVACY ) {
				Gate::redirect( $appData, $request, Gate::stepAddress( $appData, Gate::PRIVACY ) );

				return;
			}

			$id = is_string( $_POST['id'] ?? null ) === true && preg_match( '/^[1-9][0-9]{0,9}$/D', $_POST['id'] ) === 1 ? (int) $_POST['id'] : 0;
			$record = $id === 0 ? 'parent' : self::revoke( $appData, $request, (int) $client['id'], $id, $member, Accounts::source( $appData, $request ) );

			if( $record === null )
				return;

			if( is_array( $record ) === false ) {
				self::redirect( $appData, $request, 'invalid' );

				return;
			}

			// The page promises nothing about the mail to the owner except that the revocation is kept; it says so where the mail did not go out
			$mailed = Mail::revoked( $appData, $record, $client, true );
			self::redirect( $appData, $request, is_int( $mailed ) === true && $mailed > 0 ? 'revoked' : 'nomail' );
		}

		/**
		 *	The answer of the form where a lock stops what follows the revocation - the mail to the owner: the revocation is kept and the mail is not made, which is ?state=nomail, as callbackRevoke() answers it where the mail did not go out
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function kept( array &$appData, array &$request ): void {

			self::redirect( $appData, $request, 'nomail' );
		}

		/**
		 *	The redirect to the block, with a state
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$state				One of STATES
		 *
		 *	@return 	void
		 */
		private static function redirect( array &$appData, array &$request, string $state ): void {

			$page = Pages::address( $appData, Pages::DATA );

			Gate::redirect( $appData, $request, $page === '' ? '' : $page. '?state='. $state. '&consent=1#'. self::ANCHOR );
		}
	}
}

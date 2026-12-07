<?php
declare(strict_types=1);

namespace Nino\Modules\CrmDocuments {

	use Nino\Modules\Crm;
	use Nino\Modules\Crm\Api as Endpoint;
	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Erasure;
	use Nino\Modules\Crm\Wipe;
	use Nino\Modules\CrmPortal\Accounts;
	use Nino\Modules\CrmPortal\Gate;
	use Nino\Modules\CrmPortal\Host;
	use Nino\Modules\CrmPortal\Pages;

	/**
	 *	Signing		What a contract and a privacy document do with the feature Sign: the request for a signature to an account of the client, the reminder, the taking back, and what Sign tells when the member has signed or declined. It is entered only
	 *							where the portal is on - the member signs on a page of the portal and comes back to it -, and it is the only class of the package that names Sign and the portal's accounts of a client.
	 *
	 *							A document asks once: the request is claimed with ONE update that writes its id where no request waits, and the request that lost that claim is taken back with Sign::cancel(), so that two requests made at once leave one. Sign
	 *							tells the package two things only - '/sign/signed' and '/sign/declined' - and the document follows by the id of the request (sign_id): a request that no document names, a request the panel of Sign made, touches no document, and
	 *							a document that is not open or sent is not moved. The state the owner sees while the request waits - viewed, expired, taken back in the panel of Sign - is Sign's, laid over the stored column for the
	 *							length of the answer by live(): list and get write nothing. The column is written by the two callbacks, by the three actions and by heal(), which an action calls first so that it works on what Sign says at the time of the action. An index that
	 *							cannot be read changes nothing; a request that a readable index does not hold any more is cancelled.
	 *
	 *							What the deletion of a client asks of Sign (Erasure): Sign keeps a signed request for good, as the owner's record, and removes the requests of an account that is deleted only while it runs ('/members/removed', which it listens
	 *							to only where it is on). So a client whose accounts have a signed request is not deleted (reason signed, 409 crm_documents_client_signed, the number is the requests), and a client whose accounts may have a request while Sign
	 *							cannot take them away - it is installed and off, or has a problem, or its index cannot be read - is not deleted either (reason signoff, 409 crm_documents_client_sign_off, the number is the requests, or the accounts where the index
	 *							cannot say). Both are counted a second time inside the transaction of the deletion, with the write lock held. A signature that comes between that count and the removal of the accounts after the commit leaves a signed request under an account
	 *							that is gone, which is the owner's record and which the owner deletes in the panel of Sign; the orders that can happen are: the member signs before the count (the deletion is refused), after it (the deletion goes and the request stays),
	 *							and a document that asked for the signature is finalised, so that the step of its own refuses the deletion first. The test phase takes every request of the accounts of the clients, the signed ones too.
	 *
	 *	@package						Dape/Nino
	 */
	class Signing {

		/**	The kinds of document that are signed	*/
		public const array SIGNABLE = [ 'contract', 'privacy' ];

		/**	The states of a request that waits for the member	*/
		public const array PENDING = [ 'requested', 'viewed' ];

		/**	The states of a request that the stored column follows while the document is open	*/
		public const array WAITING = [ 'requested', 'viewed', 'expired' ];

		/**	The id of a request of Sign	*/
		public const string ID = '/^[a-f0-9]{12}$/D';

		/**	The permission of the panel of Sign that shows a link without a mail and the PDFs of a request	*/
		public const string PERM = '/_admin/sign/manage';

		/**	The page of the portal the member signs on, a template of the install unit	*/
		public const string FRAME = '/templates/page-portal-signing';

		/**	What Sign refuses a request with that the person is told of	*/
		public const array REFUSALS = [
			'template' => [ 409, 'crm_documents_sign_template' ],
			'input'    => [ 409, 'crm_documents_sign_input' ],
			'render'   => [ 500, 'crm_documents_sign_render' ],
			'write'    => [ 500, 'crm_documents_sign_write' ],
		];

		/**
		 *	Enter what the package does with Sign: the three actions (where the portal is on, whether Sign is on or not: the endpoint answers 409 sign_off for Sign that is not on), the two steps of the deletion of a client and the step of the test phase (where
		 *	Sign is installed, on or off), and the listeners of what Sign tells (where it is on)
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool											Whether every place took what was entered
		 */
		public static function register( array &$appData ): bool {

			$done = Endpoint::add( $appData, [
				'crm-documents/sign'        => [ Api::class, 'apiSign' ],
				'crm-documents/sign-remind' => [ Api::class, 'apiSignRemind' ],
				'crm-documents/sign-cancel' => [ Api::class, 'apiSignCancel' ],
			], [ 'package' => \Nino\Modules\CrmDocuments::KEY, 'needs' => 'sign' ] );

			if( \Nino\Features::get( $appData, 'sign' ) !== null ) {

				$done = Erasure::add( $appData, [ 'package' => \Nino\Modules\CrmDocuments::KEY, 'key' => 'signed', 'count' => [ self::class, 'countSigned' ], 'reason' => 'signed', 'answer' => [ 409, 'the accounts of the client have signed requests', 'crm_documents_client_signed' ] ] ) && $done;
				$done = Erasure::add( $appData, [ 'package' => \Nino\Modules\CrmDocuments::KEY, 'key' => 'signoff', 'count' => [ self::class, 'countSignOff' ], 'reason' => 'signoff', 'answer' => [ 409, 'Sign cannot take the requests of the accounts of the client away', 'crm_documents_client_sign_off' ] ] ) && $done;
				$done = Wipe::add( $appData, [ 'package' => \Nino\Modules\CrmDocuments::KEY, 'key' => 'sign', 'gather' => [ self::class, 'wipeGather' ], 'leftover' => [ self::class, 'wipeLeftover' ], 'perm' => self::PERM ] ) && $done;
			}

			if( Crm::featureOn( $appData, 'sign' ) === true ) {
				\Nino\Callbacks::registerCallback( $appData, '/sign/signed', [ self::class, 'callbackSigned' ] );
				\Nino\Callbacks::registerCallback( $appData, '/sign/declined', [ self::class, 'callbackDeclined' ] );
				\Nino\Callbacks::registerCallback( $appData, '/sign/page', [ self::class, 'callbackPage' ] );
			}

			return $done;
		}

		/**
		 *	Whether a document is one that is signed and the request may be asked of it
		 *
		 *	@param		array 		$document			As Documents::get() has it
		 *
		 *	@return 	bool
		 */
		public static function pending( array $document ): bool {

			return in_array( $document['sign_state'] ?? '', self::PENDING, true ) === true;
		}

		/**
		 *	What the signed-in member may do with the request of each document: the request is the member's when its account is the member's own, which the page of Sign and its files answer for that account alone. Where the index cannot be read nobody is known to own one, and a request waits only where Sign is on to answer it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$documents		Rows as Customer::visible() has them, with what live() laid over them
		 *
		 *	@return 	array											The same rows, each with sign_mine (the request of the document is the member's) and sign_waiting (the id of that request where it waits for the signature, '' for none)
		 */
		public static function own( array &$appData, array $documents ): array {

			$account = (string) ( \Nino\Modules\Members::current( $appData )['id'] ?? '' );
			$held = [];

			if( $account !== '' && array_filter( $documents, static fn( array $document ): bool => preg_match( self::ID, (string) ( $document['sign_id'] ?? '' ) ) === 1 ) !== [] )
				$held = array_column( \Nino\Modules\Sign::requestsRead( $appData ) ?? [], 'account', 'id' );

			foreach( $documents as $index => $document ) {

				$id = (string) ( $document['sign_id'] ?? '' );
				$mine = $account !== '' && $id !== '' && ( $held[$id] ?? null ) === $account;

				$documents[$index]['sign_mine'] = $mine;
				$documents[$index]['sign_waiting'] = $mine === true && Crm::featureOn( $appData, 'sign' ) === true && in_array( $document['state'] ?? '', [ 'open', 'sent' ], true ) === true && self::pending( $document ) === true ? $id : '';
			}

			return $documents;
		}

		/**
		 *	What the script asks of a document that may be asked for a signature: the accounts of its client that may be asked, and the days a link is good for where nothing else is said. Nothing is read where Sign is not on, the portal is not, or the
		 *	document is none that is signed
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$document			As Documents::get() has it
		 *
		 *	@return 	array											accounts (id, email, name, active) and sign_days, or [] for a document that is asked nothing
		 */
		public static function asked( array &$appData, array $document ): array {

			if( Crm::featureOn( $appData, 'sign' ) === false || Crm::featureOn( $appData, 'crm-portal' ) === false || in_array( $document['category'], self::SIGNABLE, true ) === false )
				return [];

			$accounts = [];

			foreach( Accounts::accounts( $appData, (int) $document['client_id'] ) as $id ) {

				$account = \Nino\Modules\Members::account( $appData, (string) $id );

				if( $account !== null )
					$accounts[] = [ 'id' => (string) $account['id'], 'email' => (string) $account['email'], 'name' => (string) $account['name'], 'active' => $account['active'] === true ];
			}

			return [ 'accounts' => $accounts, 'sign_days' => max( 1, min( 90, (int) \Nino\Features::setting( $appData, 'sign', 'days', 14 ) ) ) ];
		}

		/**
		 *	The data a template of Pdf is handed for a document that is finalised: what its PDF was made with, made anew from what the document keeps (the frozen client, its lines, the offer of a contract)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$document			As Documents::get() has it, finalised
		 *
		 *	@return 	array											See Render::data()
		 */
		public static function dataOf( array &$appData, array $document ): array {

			$plain = in_array( $document['category'], Documents::PLAIN, true );

			if( $plain === true )
				$document['offer'] = Documents::offerOf( $appData, $document );

			return Render::data( $appData, $document, $plain === true ? [] : $document['lines'], $document['client_frozen'] );
		}

		// --- What Sign says of the requests -----------------------------------------------------------------------------------------------

		/**
		 *	The documents as they are with what Sign says of their requests laid over the stored state: viewed, expired and taken back, and a signature or a decline the callback did not bring. The answer is for showing; nothing is written
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$documents		A list of rows or documents, each with state, sign_id and sign_state
		 *
		 *	@return 	array											The same list
		 */
		public static function live( array &$appData, array $documents ): array {

			$known = self::known( $appData, $documents );

			if( $known === null )
				return $documents;

			foreach( $documents as $index => $document ) {

				$status = self::status( $known, $document );

				if( $status === null || $status === $document['sign_state'] )
					continue;

				$documents[$index]['sign_state'] = $status;

				if( in_array( $status, [ 'signed', 'declined' ], true ) === true )
					$documents[$index]['state'] = $status;
			}

			return $documents;
		}

		/**
		 *	The requests of Sign by id, where a document waits for one: null where none does, where Sign is not on and where its index cannot be read (what that says is nothing); a list, empty too, where the index is read - a request it does not hold is gone
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$documents
		 *
		 *	@return 	array|null
		 */
		private static function known( array &$appData, array $documents ): ?array {

			if( Crm::featureOn( $appData, 'sign' ) === false || array_filter( $documents, static fn( array $document ): bool => self::follows( $document ) ) === [] )
				return null;

			$read = \Nino\Modules\Sign::requestsRead( $appData );

			return $read === null ? null : array_column( $read, null, 'id' );
		}

		/**
		 *	Whether the stored state of a document follows its request: it is open or sent, names a request and says it waits
		 *
		 *	@param		array 		$document
		 *
		 *	@return 	bool
		 */
		private static function follows( array $document ): bool {

			return in_array( $document['state'] ?? '', [ 'open', 'sent' ], true ) === true && preg_match( self::ID, (string) ( $document['sign_id'] ?? '' ) ) === 1 && in_array( $document['sign_state'] ?? '', self::WAITING, true ) === true;
		}

		/**
		 *	What Sign says of the request of a document that follows it
		 *
		 *	@param		array 		$known				As known() has it
		 *	@param		array 		$document
		 *
		 *	@return 	string|null								The status; null for a document that does not follow a request. A request a readable index does not hold is cancelled
		 */
		private static function status( array $known, array $document ): ?string {

			if( self::follows( $document ) === false )
				return null;

			$request = $known[(string) $document['sign_id']] ?? null;

			return $request === null ? 'cancelled' : (string) $request['status'];
		}

		/**
		 *	Write what Sign says of the request of a document at the time of the call, and answer the document as it is then: an action that works on the request calls it first, so that a request that ran out, was taken back in the panel of Sign or was signed while the
		 *	callback did not reach the package is no request that waits any more. Nothing is written where the index cannot be read or where Sign is not on
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$document			As Documents::get() has it
		 *
		 *	@return 	array											The document as Documents::get() has it after
		 */
		private static function heal( array &$appData, array $document ): array {

			$known = self::known( $appData, [ $document ] );
			$status = $known === null ? null : self::status( $known, $document );

			if( $status === null || $status === $document['sign_state'] )
				return $document;

			$request = $known[(string) $document['sign_id']] ?? null;
			self::apply( $appData, (string) $document['sign_id'], $status, is_string( $request['signed'] ?? null ) === true ? $request['signed'] : gmdate( Documents::TIME ) );

			return (array) Documents::get( $appData, (int) $document['id'] );
		}

		/**
		 *	Write what Sign says of a request on the document that asked for it: signed and declined end the document, the other states only say how the request stands. A document that is not open or sent is not touched, and a request that
		 *	no document names touches none
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$signId
		 *	@param		string		$status				requested, viewed, signed, declined, cancelled, changed or expired
		 *	@param		string		$at						When it was signed
		 *
		 *	@return 	int												How many documents were written
		 */
		private static function apply( array &$appData, string $signId, string $status, string $at ): int {

			$now = gmdate( Documents::TIME );

			if( $status === 'signed' || $status === 'declined' )
				return Db::exec( $appData, 'UPDATE documents SET state = :status, sign_state = :status, signed_at = :signed, updated = :now WHERE sign_id = :sign AND state IN ( \'open\', \'sent\' )',
					[ 'status' => $status, 'signed' => $status === 'signed' ? $at : null, 'now' => $now, 'sign' => $signId ] );

			return Db::exec( $appData, 'UPDATE documents SET sign_state = :status, updated = :now WHERE sign_id = :sign AND state IN ( \'open\', \'sent\' ) AND sign_state != :status', [ 'status' => $status, 'now' => $now, 'sign' => $signId ] );
		}

		// --- The three actions ------------------------------------------------------------------------------------------------

		/**
		 *	Ask an account of the document's client for a signature: a contract or a privacy document that is open or sent, with no request waiting. The request is made with the data the PDF was made with, and brings the member back to the
		 *	page of the documents of the portal. The request that was written by another process in the meantime is the one that stays: the claim is one update, and the one that lost it is taken back
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *	@param		string		$account			An account of the client
		 *	@param		int|null	$days					How long the link is good for, 1 to 90; the setting of Sign for none
		 *	@param		bool			$notify				With false the request is made all the same, nobody is mailed and the answer carries the link, once
		 *
		 *	@return 	array|string							document (as Documents::get() has it), mailed and with $notify false link; or unknown, category, state, pending, days, sign (Sign is not on), account, field (the template has no field for the member), limit, sign:<template|input|render|write>
		 */
		public static function request( array &$appData, int $id, string $account, ?int $days = null, bool $notify = true ): array|string {

			$document = Documents::get( $appData, $id );

			if( $document === null )
				return 'unknown';

			if( in_array( $document['category'], self::SIGNABLE, true ) === false )
				return 'category';

			if( in_array( $document['state'], [ 'open', 'sent' ], true ) === false )
				return 'state';

			if( $days !== null && ( $days < 1 || $days > 90 ) )
				return 'days';

			if( Crm::featureOn( $appData, 'sign' ) === false || Crm::featureOn( $appData, 'pdf' ) === false || Crm::featureOn( $appData, 'members' ) === false )
				return 'sign';

			$document = self::heal( $appData, $document );

			if( self::pending( $document ) === true )
				return 'pending';

			if( in_array( $account, Accounts::accounts( $appData, $document['client_id'] ), true ) === false )
				return 'account';

			$back = Pages::address( $appData, Page::URI );
			$options = [ 'title' => $document['title'] ] + ( $back === '' ? [] : [ 'page' => $back ] ) + ( $days === null ? [] : [ 'days' => $days ] ) + ( $notify === false ? [ 'notify' => false ] : [] );
			$request = \Nino\Modules\Sign::request( $appData, $document['template_key'], self::dataOf( $appData, $document ), $account, $options );

			if( is_string( $request ) === true )
				return match( $request ) { 'member' => 'field', 'account' => 'account', 'ratelimit' => 'limit', default => 'sign:'. $request };

			// Two requests made at once: the one that wrote its id first is the request of the document, the other is taken back
			$claimed = Db::exec( $appData, 'UPDATE documents SET sign_id = :sign, sign_state = \'requested\', updated = :now WHERE id = :id AND state IN ( \'open\', \'sent\' ) AND sign_state NOT IN ( \'requested\', \'viewed\' )',
				[ 'sign' => $request['id'], 'now' => gmdate( Documents::TIME ), 'id' => $id ] );

			if( $claimed === 0 ) {
				\Nino\Modules\Sign::cancel( $appData, $request['id'] );

				return 'pending';
			}

			return [ 'document' => (array) Documents::get( $appData, $id ), 'mailed' => $request['mailed'] === true ] + ( $notify === false ? [ 'link' => (string) ( $request['link'] ?? '' ) ] : [] );
		}

		/**
		 *	Send the link of the request once more, with a new token and a new time: the request waits or ran out of time
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *	@param		bool			$notify				With false the request gets its new token all the same - the old link is dead - and the answer carries the new link, once
		 *
		 *	@return 	array|string							The document as Documents::get() has it and with $notify false link; or unknown, category, state (no request waits or ran out), sign (Sign is not on), mail (the member was not mailed, the link is as it was), limit
		 */
		public static function remind( array &$appData, int $id, bool $notify = true ): array|string {

			$document = Documents::get( $appData, $id );

			if( $document === null )
				return 'unknown';

			if( in_array( $document['category'], self::SIGNABLE, true ) === false )
				return 'category';

			if( Crm::featureOn( $appData, 'sign' ) === false )
				return 'sign';

			$document = self::heal( $appData, $document );

			if( in_array( $document['state'], [ 'open', 'sent' ], true ) === false || $document['sign_id'] === '' || in_array( $document['sign_state'], self::WAITING, true ) === false )
				return 'state';

			$reminded = \Nino\Modules\Sign::remind( $appData, $document['sign_id'], $notify );

			if( $reminded === false )
				return \Nino\Mail::rateLimited( $appData ) === true ? 'limit' : 'mail';

			// A request that ran out gets a new time with the new token: the document follows it
			return self::heal( $appData, (array) Documents::get( $appData, $id ) ) + ( $notify === false ? [ 'link' => (string) $reminded ] : [] );
		}

		/**
		 *	Take the request back: the link is dead, the document can ask anew
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *
		 *	@return 	array|string							The document as Documents::get() has it; or unknown, category, state (no request waits), sign (Sign is not on)
		 */
		public static function cancel( array &$appData, int $id ): array|string {

			$document = Documents::get( $appData, $id );

			if( $document === null )
				return 'unknown';

			if( in_array( $document['category'], self::SIGNABLE, true ) === false )
				return 'category';

			if( Crm::featureOn( $appData, 'sign' ) === false )
				return 'sign';

			$document = self::heal( $appData, $document );

			if( in_array( $document['state'], [ 'open', 'sent' ], true ) === false || $document['sign_id'] === '' || self::pending( $document ) === false )
				return 'state';

			if( \Nino\Modules\Sign::cancel( $appData, $document['sign_id'] ) === false )
				return 'state';

			// Sign took the request back; the document says so in the same answer
			self::apply( $appData, $document['sign_id'], 'cancelled', gmdate( Documents::TIME ) );

			return (array) Documents::get( $appData, $id );
		}

		// --- What Sign tells -------------------------------------------------------------------------------------------------

		/**
		 *	'/sign/signed': a member signed - the document of the request is signed and the logbook says so. A request that no document names is left alone
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request			The request as Sign::get() has it
		 *
		 *	@return 	void
		 */
		public static function callbackSigned( array &$appData, array &$request ): void {

			self::follow( $appData, $request, 'signed' );
		}

		/**
		 *	'/sign/declined': a member declined - the document of the request is declined and the logbook says so
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request			The request as Sign::get() has it
		 *
		 *	@return 	void
		 */
		public static function callbackDeclined( array &$appData, array &$request ): void {

			self::follow( $appData, $request, 'declined' );
		}

		/**
		 *	A request of Sign told the package its state: the document of the request moves with it, and a document that moved is a line of the logbook. The signing is done and the answer of Sign to the member does not wait for the package: a write that fails
		 *	here is made good by the next action on the document or the next reading of the list, which lays Sign's state over it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$request			As Sign::get() has it
		 *	@param		string		$status				signed or declined
		 *
		 *	@return 	void
		 */
		private static function follow( array &$appData, array $request, string $status ): void {

			$id = is_string( $request['id'] ?? null ) === true ? $request['id'] : '';

			if( preg_match( self::ID, $id ) !== 1 )
				return;

			$at = is_string( $request['signed'] ?? null ) === true && preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D', $request['signed'] ) === 1 ? $request['signed'] : gmdate( Documents::TIME );

			try {
				if( self::apply( $appData, $id, $status, $at ) === 0 )
					return;

				$row = Db::row( $appData, 'SELECT id FROM documents WHERE sign_id = :sign', [ 'sign' => $id ] );
				$document = $row === null ? null : Documents::get( $appData, (int) $row['id'] );
				$member = is_string( $request['account'] ?? null ) === true ? \Nino\Modules\Members::account( $appData, $request['account'] ) : null;

				if( $document !== null )
					Documents::logged( $appData, $status === 'signed' ? 'document-signed' : 'document-sign-declined', $document, [], $status === 'signed' ? $at : null, $member === null ? 'system' : (string) $member['email'] );
			}
			catch( \PDOException $e ) {
				trigger_error( 'Crm: the document of the request '. $id. ' could not follow it ('. $status. ')', E_USER_WARNING );
			}
		}

		/**
		 *	'/sign/page': the page a member signs on, drawn as a page of the portal - the bar of the portal and its footer - where the request is that of the signed-in client: the return path is a page of the portal, a client is signed in, and the request is one of
		 *	the accounts of that client. A visitor with a link, an account of no client, a return path that is none and a request of another client are shown the page of Sign as it is. Sign takes the body only where it is the call of a template that is there
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$framed			id, state, key, account, return and body
		 *
		 *	@return 	void
		 */
		public static function callbackPage( array &$appData, array &$framed ): void {

			$account = (string) ( $framed['account'] ?? '' );

			if( preg_match( self::ID, $account ) !== 1 || Gate::onward( $appData, $framed['return'] ?? null ) === '' )
				return;

			$client = Accounts::current( $appData );

			if( $client !== null && in_array( $account, Accounts::accounts( $appData, (int) $client['id'] ), true ) === true )
				$framed['body'] = '[template '. self::FRAME. ']';
		}

		// --- The deletion of a client and the test phase ----------------------------------------------------------------------

		/**
		 *	The accounts of a client, where they can be known: the file of Members is read as it lies, and a file that cannot be read is no file with no account
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$client
		 *
		 *	@return 	array|null								The ids; null where Members cannot be read
		 */
		private static function accountsOf( array &$appData, int $client ): ?array {

			if( \Nino\Modules\Members::accountsRead( $appData ) === null )
				return null;

			return Accounts::accounts( $appData, $client );
		}

		/**
		 *	The requests of Sign of the accounts of a client
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$accounts			The ids
		 *
		 *	@return 	array|null								A list as Sign::requestsRead() has it; null where the index of Sign cannot be read - Sign is then asked nothing where the client has no account
		 */
		private static function requestsOf( array &$appData, array $accounts ): ?array {

			if( $accounts === [] )
				return [];

			$read = \Nino\Modules\Sign::requestsRead( $appData );

			return $read === null ? null : array_values( array_filter( $read, static fn( array $request ): bool => in_array( $request['account'], $accounts, true ) === true ) );
		}

		/**
		 *	The count of the step 'signed': the signed requests of the accounts of the client, where Sign is on and can be read. Where it is not, the step 'signoff' counts and holds the client
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				id, number and email
		 *
		 *	@return 	int
		 */
		public static function countSigned( array &$appData, array $client ): int {

			if( Crm::featureOn( $appData, 'sign' ) === false )
				return 0;

			$accounts = self::accountsOf( $appData, (int) $client['id'] );
			$requests = $accounts === null ? null : self::requestsOf( $appData, $accounts );

			return $requests === null ? 0 : count( array_filter( $requests, static fn( array $request ): bool => $request['status'] === 'signed' ) );
		}

		/**
		 *	The count of the step 'signoff': what keeps Sign from taking the requests of the accounts of the client away when the accounts go. Sign that is installed and not on listens to nobody, so every request of the accounts counts; Sign that is on
		 *	counts nothing while its index can be read. The number is never nought where nothing is known: the accounts of the client where the index of Sign cannot be read, one where the file of Members cannot
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				id, number and email
		 *
		 *	@return 	int
		 */
		public static function countSignOff( array &$appData, array $client ): int {

			$accounts = self::accountsOf( $appData, (int) $client['id'] );

			if( $accounts === null )
				return 1;

			$requests = self::requestsOf( $appData, $accounts );

			if( $requests === null )
				return count( $accounts );

			return Crm::featureOn( $appData, 'sign' ) === true ? 0 : count( $requests );
		}

		/**
		 *	The test phase: the requests of Sign of the accounts of the clients, as pairs of the id of the request and of its account, read in the transaction of the run where the accounts are still there. A file that cannot be read, of the accounts or of
		 *	Sign, stops the run before anything is removed. Reads and writes nothing
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											A list of [ id, account ]
		 *
		 *	@throws		\RuntimeException					The accounts or the index of Sign cannot be read
		 */
		public static function wipeGather( array &$appData ): array {

			$accounts = array_column( \Nino\Modules\CrmPortal\Erasure::gatherAll( $appData ), 0 );
			$pairs = [];

			if( $accounts === [] )
				return [];

			$read = \Nino\Modules\Sign::requestsRead( $appData );

			if( $read === null )
				throw new \RuntimeException( 'the requests of Sign cannot be read' );

			foreach( $read as $request )
				if( in_array( $request['account'], $accounts, true ) === true )
					$pairs[] = [ (string) $request['id'], (string) $request['account'] ];

			return $pairs;
		}

		/**
		 *	The test phase, after the commit: remove the requests of the pairs that are still the request of that account - signed ones too, whether Sign is on or not -, with their files. A request that is gone is done; one whose id has another account by then
		 *	is not the one that was read and is left alone. It runs days later or after a restore, and stops at an index it cannot read or a request it cannot remove
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$done				The counts so far; Sign gives none
		 *	@param		array 		$gathered			A list of [ id, account ]
		 *
		 *	@return 	bool											Whether every pair is done
		 */
		public static function wipeLeftover( array &$appData, array &$done, array $gathered ): bool {

			foreach( $gathered as $pair )
				if( is_array( $pair ) === false || preg_match( self::ID, (string) ( $pair[0] ?? '' ) ) !== 1 || preg_match( self::ID, (string) ( $pair[1] ?? '' ) ) !== 1 )
					return false;

			if( $gathered === [] )
				return true;

			$read = \Nino\Modules\Sign::requestsRead( $appData );

			if( $read === null )
				return false;

			$held = array_column( $read, 'account', 'id' );

			foreach( $gathered as [ $id, $account ] )
				if( ( $held[$id] ?? null ) === $account && \Nino\Modules\Sign::remove( $appData, (string) $id ) !== true )
					return false;

			return true;
		}

		// --- The portal -------------------------------------------------------------------------------------------------------

		/**
		 *	The address of the page of Sign for the request of a document, with the way back to the page of the documents
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$id						The id of the request
		 *
		 *	@return 	string										'' where the project has no page for the documents; not escaped
		 */
		public static function href( array &$appData, string $id ): string {

			$back = Pages::address( $appData, Page::URI );

			return $back === '' ? '' : Host::href( $appData, '/.sign?r='. $id. '&return='. rawurlencode( $back ) );
		}
	}
}

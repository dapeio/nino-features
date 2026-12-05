<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Db;

	/**
	 *	Profile		The data of the client in the portal, the part that keeps what the member typed: POST /.crm/portal/data keeps the fields of the form - through Clients::change(), with its validation - and tells the owner by mail what
	 *								changed. Only the signed-in member of a client may post (a visitor and a member of no client are answered 404). Every answer is a redirect to the page with a state in the query: saved, invalid (with the field that was
	 *								refused) or expired (the token of the form was not the session's). What was typed under a refusal or an expired token is kept once, in the session of the member alone (never in the address): the next drawing of the
	 *								form puts it into the fields - escaped, the text fields and the country code only - and drops it (kept()), and a page that is not that state drops it unseen. The address of the account is Members' and is shown, never posted.
	 *
	 *								Under the form stands the block of the sign-in address: the address the account signs in with and a way to change it that needs the new address - POST /.crm/portal/address asks Members for a code to it (askChange()), the
	 *								second step takes it (POST /.crm/portal/address/code, confirmChange()). Both answer like the form: a redirect with a state in the query - login=code for the second step -, 404 for whoever is no member of a client,
	 *								?state=expired for a token that is not the session's. A box in the form does the same for the address of the client: with it, saving asks for the code as well. Nothing of what the address says is kept in the page: an
	 *								address a code was asked for is read from the session. The owner is mailed when the member has changed the address (callbackChanged(), what Members tells under '/members/changed'). The button of the devices
	 *								(POST /.crm/portal/devices) signs the account out of every device: Members::forgetAll(), the session that asks stays.
	 *
	 *								The steps that write for the account - both steps of the sign-in address, the code that the box of the form asks for, the devices - run in one write transaction that begins with the look at the row of the account at its client (Write::asAccount()): where the client was deleted
	 *								meanwhile the answer is the 404 of a client that is not there, and where the database is held by another process longer than the connection waits it is the 503 of Write::asAccount() - in both Members is not asked. The question for the code that the box of the form of the data asks comes after the data are saved: what stops it - the account gone, a database that is held - is answered as the form is answered where no code was asked for, saved with no second step, since the data are saved and the answer says nothing else. The data are the one write that cannot be in a transaction: Clients::change() begins one of its own and is refused inside one; a database that is held answers it 503 as well, with nothing written. The look is made just before it, and the orders are
	 *								these: the deletion of the client first - the id of a client is given once, the core finds no client with it, answers 'unknown' and nothing is written, the answer is 404 - or the change first, which the deletion that follows takes away with the client. The one thing the look
	 *								cannot shut is the removal of the account itself (the owner takes it out of the client) between the look and the write: the one change that the account began is made.
	 *
	 *								The form is the second step of the gate of the client: street, postal code, city and country are required, and a name or a company - the server asks for all of it, Clients::change() does not (the owner may keep a client
	 *								without an address). The form carries the page to go on to (next, see Gate::onward()); saved, it goes on to the next step or to that page. A name the client gives is the name of the member's account too, where the
	 *								account has none. A form that was the pending step and is saved without a page to go on to leads the client to the start page, with ?state=saved, which the pages there say once.
	 *
	 *	@package						Dape/Nino
	 */
	class Profile {

		/**	The routes the forms post to	*/
		public const string ROUTE = '/.crm/portal/data';
		public const string ROUTE_LOGIN = '/.crm/portal/address';
		public const string ROUTE_CODE = '/.crm/portal/address/code';
		public const string ROUTE_DEVICES = '/.crm/portal/devices';

		/**	The fields of the form, in their order: the client's fields the member may change, how the input is made, whether it takes the whole line and whether it is required (a company or a name is required too, either of the two: the server asks it of the pair)	*/
		public const array FIELDS = [
			'name'    => [ 'type' => 'text', 'autocomplete' => 'name', 'wide' => false, 'required' => false ],
			'company' => [ 'type' => 'text', 'autocomplete' => 'organization', 'wide' => false, 'required' => false ],
			'street'  => [ 'type' => 'text', 'autocomplete' => 'street-address', 'wide' => true, 'required' => true ],
			'zip'     => [ 'type' => 'text', 'autocomplete' => 'postal-code', 'wide' => false, 'required' => true ],
			'city'    => [ 'type' => 'text', 'autocomplete' => 'address-level2', 'wide' => false, 'required' => true ],
			'country' => [ 'type' => 'select', 'autocomplete' => 'country', 'wide' => true, 'required' => true ],
			'phone'   => [ 'type' => 'tel', 'autocomplete' => 'tel', 'wide' => false, 'required' => false ],
			'vat_id'  => [ 'type' => 'text', 'autocomplete' => 'off', 'wide' => false, 'required' => false ],
		];

		/**	The states of the form and of the block of the address that a page says, after a post	*/
		public const array STATES = [ 'saved', 'invalid', 'expired', 'login-changed', 'devices', 'devices-failed', 'same', 'limit', 'gone', 'wrong' ];

		/**	Where what was typed is kept for the next drawing of the form, and the most of a value it keeps (the longest field plus the room a "too long" needs to show)	*/
		private const string KEPT = './crm/portal/data-kept';
		private const int KEPT_MAX = 400;

		/**	The most of a name that the account of Members takes: the name of a client is held to the same length	*/
		private const int ACCOUNT_NAME = 120;

		/**
		 *	What was kept, taken out of the session: a drawing of the form reads it once, whether it puts it in the fields or not
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array										form (name => value) and email, as far as they were kept; [] for none
		 */
		public static function kept( array &$appData ): array {

			$kept = \Nino\Runtime::getSessionValue( $appData, self::KEPT );
			\Nino\Runtime::unsetSessionValue( $appData, self::KEPT );

			return is_array( $kept ) === true ? $kept : [];
		}

		/**
		 *	'/nino/http/response/POST://.crm/portal/data': the form of the page of the data. A visitor and a member of no client are answered 404; a token that is not the session's is the redirect with ?state=expired. The input is handed to
		 *	Clients::change() - the fields of the form only, whatever else was posted - and a refusal is the redirect with ?state=invalid&field=<name>; else ?state=saved, and where a field is different now the owner is mailed (what it was and
		 *	what it is, the client, the account); no mail where nothing changed
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackSave( array &$appData, array &$request ): void {

			$who = Accounts::actor( $appData );

			if( $who === null ) {
				Gate::notFound( $request );

				return;
			}

			[ $client, $member ] = $who;
			$onward = Gate::onward( $appData, $_POST['next'] ?? null );

			if( \Nino\Csrf::blocked( $request ) === true ) {
				self::keepForm( $appData );
				self::redirect( $appData, $request, 'expired', $onward );

				return;
			}

			$wasPending = Gate::pending( $appData, $client ) === Gate::DATA;

			// The privacy text comes first: nothing is saved, nobody is mailed and no account is named before it is confirmed
			if( Gate::pending( $appData, $client ) === Gate::PRIVACY ) {
				Gate::redirect( $appData, $request, Gate::stepAddress( $appData, Gate::PRIVACY, Gate::stepAddress( $appData, Gate::DATA, $onward ) ) );

				return;
			}

			$input = [];

			foreach( array_keys( self::FIELDS ) as $name )
				$input[$name] = $_POST[$name] ?? '';

			// What an invoice names the client by: a company or a name, then the four fields of the address - the first that is empty is the one the page points at
			foreach( [ 'name' => [ 'company', 'name' ], 'street' => [ 'street' ], 'zip' => [ 'zip' ], 'city' => [ 'city' ], 'country' => [ 'country' ] ] as $field => $names )
				if( array_filter( $names, static fn( string $name ): bool => is_string( $input[$name] ) === true && trim( $input[$name] ) !== '' ) === [] ) {
					self::keepForm( $appData );
					self::redirect( $appData, $request, 'invalid', $onward, $field, '', $field === 'name' ? 'name' : 'required' );

					return;
				}

			// Clients::change() opens a transaction of its own and is refused inside one, so the look at the row of this account at this client cannot be in the transaction of the write: it is made as late as it can be, before it. A deletion of the
			// client that comes between the look and the write is the order deletion first - the id is given once, so the core finds no client with it, answers 'unknown' and nothing is written - and the answer is 404 as it is for a client that is not there. What the
			// look cannot shut is the removal of the account itself (the owner took the account out of the client) in that time: the one change of the data of a client that the account began is still made
			// A database that another process holds is no client that is not there: the answer says it is busy, and nothing of the data of the client was written - the change of the core is a transaction that is begun before it writes (the key
			// of the mail that Mail::keepIn() keeps before it may be written)
			$dataKey = '';
			unset( $appData[Clients::WRITTEN] );

			try {
				if( Accounts::holds( Db::pdo( $appData ), (int) $client['id'], (string) $member['id'] ) === false ) {
					Gate::notFound( $request );

					return;
				}

				// The key of the mail to the owner is kept before the data are written - the write of the core is a transaction of its own - and in a statement that a held database refuses as it refuses the write; the mail is made after it
				$dataKey = Mail::dataKey( (int) $client['id'], $input, array_intersect_key( $client, self::FIELDS ), (string) $member['email'] );

				if( Mail::keepIn( $appData, $client, $dataKey ) === false ) {
					Gate::notFound( $request );

					return;
				}

				$changed = Clients::change( $appData, (int) $client['id'], $input );
			}
			catch( \PDOException $e ) {

				if( Write::busy( $e ) === false )
					throw $e;

				// A lock that stops the read after the COMMIT of the change finds the data written: the answer is not "nothing was kept". What follows the write - the name of the account, the mail to the owner, the code of the address - is not
				// done; the key of the mail stays kept and no mail is made
				if( ( $appData[Clients::WRITTEN] ?? null ) === (int) $client['id'] ) {
					trigger_error( 'CrmPortal: the data of a client are saved, the database was held for what follows: the mail to the owner is not made', E_USER_WARNING );
					self::redirect( $appData, $request, 'saved', $onward );

					return;
				}

				// "Nothing of this was kept" is the sentence of the data of the client: a lock that stops Clients::change() - or the look before it - leaves them as they were. What may stand is the row of the key of the mail to the owner that Mail::keepIn()
				// wrote before (a mark of the mail in portal_state, which runs out, and no datum of the client): the sentence does not speak of it
				Gate::busy( $appData, $request );

				return;
			}

			if( is_string( $changed ) === true ) {

				// 'empty' is neither company nor name; 'long:zip', 'format:zip' name their field
				$field = $changed === 'empty' ? 'name' : substr( $changed, (int) strpos( $changed, ':' ) + 1 );

				if( $changed === 'unknown' || isset( self::FIELDS[$field] ) === false ) {
					Gate::notFound( $request );

					return;
				}

				self::keepForm( $appData );
				self::redirect( $appData, $request, 'invalid', $onward, $field, '', $changed === 'empty' ? 'name' : ( str_starts_with( $changed, 'long:' ) === true ? 'long' : 'format' ) );

				return;
			}

			// The data are saved: a lock that stops a read of what follows - the name of the account, the mail to the owner, the code of the address, the next step of the gate - is answered as saved, as the lock after the COMMIT above is
			try {
				Accounts::forgetCurrent( $appData );

				// The name of the client is the name of the account that has none: the chip of the bar, the comments and the mail to the owner read it from there
				if( trim( (string) $changed['name'] ) !== '' && trim( (string) $member['name'] ) === '' ) {

					$named = \Nino\Modules\Members::change( $appData, (string) $member['id'], [ 'name' => mb_substr( trim( (string) $changed['name'] ), 0, self::ACCOUNT_NAME, 'UTF-8' ) ] );
					$member = is_array( $named ) === true ? $named : $member;
				}

				$differences = [];

				foreach( array_keys( self::FIELDS ) as $name )
					if( (string) $client[$name] !== (string) $changed[$name] )
						$differences[$name] = [ (string) $client[$name], (string) $changed[$name] ];

				if( $differences !== [] )
					Mail::dataChanged( $appData, $changed, $differences, $member, 'crm-portal-data-mail', $dataKey );

				// The box of the form: the address the client has is the sign-in address as well - saved first, then a code to it, and the page shows the second step under the note that it was saved. An address the account has already, or none, asks for nothing
				if( ( $_POST['login'] ?? null ) === '1' && (string) $changed['email'] !== '' && mb_strtolower( (string) $changed['email'], 'UTF-8' ) !== $member['email'] ) {

					// The data are saved already: whatever stops the question for the code - the account that is not the client's at the write, a database that is held - the answer is that they are saved, with no second step, and says nothing else
					try {
						$asked = Write::inAccount( $appData, (int) $client['id'], (string) $member['id'], static function() use ( &$appData, $member, $changed ): string {

							return \Nino\Modules\Members::askChange( $appData, $member, (string) $changed['email'] );
						}, null, false );
					}
					catch( \PDOException $e ) {

						if( Write::busy( $e ) === false )
							throw $e;

						$asked = null;
					}

					if( $asked === 'sent' ) {
						self::redirect( $appData, $request, 'saved', $onward, '', '', '', 'code' );

						return;
					}

					if( $asked === 'limit' ) {
						self::redirect( $appData, $request, 'limit', $onward );

						return;
					}
				}

				$next = Gate::proceed( $appData, $changed, $onward );

				// The last step of the gate, with no page asked for: on to the start page
				if( $next === '' && $wasPending === true )
					$next = Gate::saved( $appData, '' );

				self::redirect( $appData, $request, 'saved', $onward, '', $next );
			}
			catch( \PDOException $e ) {

				if( Write::busy( $e ) === false )
					throw $e;

				trigger_error( 'CrmPortal: the data of a client are saved, the database was held for what follows', E_USER_WARNING );
				self::redirect( $appData, $request, 'saved', $onward );
			}
		}

		/**
		 *	'/nino/http/response/POST://.crm/portal/address': the first step of the block of the sign-in address. A visitor and a member of no client are answered 404; a token that is not the session's is the redirect with
		 *	?state=expired&login=change. The address is handed to Members::askChange(): sent - a code is on its way if the address is free, and nothing here says whether it is - goes to ?login=code, the second step; invalid to
		 *	?state=invalid&field=login; same (the address the account has) and limit (the caps of Members) to ?state=same and ?state=limit
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackLogin( array &$appData, array &$request ): void {

			$who = Accounts::actor( $appData );

			if( $who === null ) {
				Gate::notFound( $request );

				return;
			}

			if( \Nino\Csrf::blocked( $request ) === true ) {
				self::keepEmail( $appData );
				self::redirect( $appData, $request, 'expired', '', '', '', '', 'change' );

				return;
			}

			// The privacy text comes first
			if( Gate::privacyFirst( $appData, $request, $who[0] ) === true )
				return;

			$status = Write::asAccount( $appData, $request, (int) $who[0]['id'], (string) $who[1]['id'], static function() use ( &$appData, $who ): string {

				return \Nino\Modules\Members::askChange( $appData, $who[1], is_string( $_POST['email'] ?? null ) === true ? $_POST['email'] : '' );
			}, null, false );

			if( $status === null )
				return;

			if( $status !== 'sent' )
				self::keepEmail( $appData );

			match( $status ) {
				'sent'    => self::redirect( $appData, $request, '', '', '', '', '', 'code' ),
				'invalid' => self::redirect( $appData, $request, 'invalid', '', 'login' ),
				default   => self::redirect( $appData, $request, $status ),
			};
		}

		/**
		 *	'/nino/http/response/POST://.crm/portal/address/code': the second step. A visitor and a member of no client are answered 404; a token that is not the session's is the redirect with ?login=code&state=expired. The code is handed to
		 *	Members::confirmChange(): ok is ?state=login-changed, wrong is ?login=code&state=wrong, and gone - no request, one that ran out or was used up, an address that is another account's by now, and a write that failed - is ?state=gone
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackCode( array &$appData, array &$request ): void {

			$who = Accounts::actor( $appData );

			if( $who === null ) {
				Gate::notFound( $request );

				return;
			}

			if( \Nino\Csrf::blocked( $request ) === true ) {
				self::redirect( $appData, $request, 'expired', '', '', '', '', 'code' );

				return;
			}

			// The privacy text comes first
			if( Gate::privacyFirst( $appData, $request, $who[0] ) === true )
				return;

			$status = Write::asAccount( $appData, $request, (int) $who[0]['id'], (string) $who[1]['id'], static function() use ( &$appData, $who ): string {

				return \Nino\Modules\Members::confirmChange( $appData, $who[1], is_string( $_POST['code'] ?? null ) === true ? $_POST['code'] : '' );
			}, null, false );

			if( $status === null )
				return;

			match( $status ) {
				'ok'    => self::redirect( $appData, $request, 'login-changed' ),
				'wrong' => self::redirect( $appData, $request, 'wrong', '', '', '', '', 'code' ),
				default => self::redirect( $appData, $request, 'gone' ),
			};
		}

		/**
		 *	'/nino/http/response/POST://.crm/portal/devices': the button of the block of the sign-in address signs the account out of every device. A visitor and a member of no client are answered 404; a token that is not the session's is
		 *	the redirect with ?state=expired. Members::forgetAll() empties the list of the devices that stay signed in and gives the account an epoch of its own, so that every other session ends and no cookie signs it in again; the
		 *	session that asks stays - it is written again with the new epoch - and the redirect is ?state=devices. A write that failed is ?state=devices-failed
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackDevices( array &$appData, array &$request ): void {

			$who = Accounts::actor( $appData );

			if( $who === null ) {
				Gate::notFound( $request );

				return;
			}

			if( \Nino\Csrf::blocked( $request ) === true ) {
				self::redirect( $appData, $request, 'expired' );

				return;
			}

			// The privacy text comes first
			if( Gate::privacyFirst( $appData, $request, $who[0] ) === true )
				return;

			$forgot = Write::asAccount( $appData, $request, (int) $who[0]['id'], (string) $who[1]['id'], static function() use ( &$appData, $who ): string {

				return \Nino\Modules\Members::forgetAll( $appData, (string) $who[1]['id'] ) === true ? 'devices' : 'devices-failed';
			}, null, false );

			if( $forgot === null )
				return;

			self::redirect( $appData, $request, (string) $forgot );
		}

		/**
		 *	'/members/changed': the address of an account was changed. Where the member changed it (the owner knows what he did himself) the owner is mailed, as for any change of the data in the portal: the client, the line of the sign-in
		 *	address with the address it was and the one it is, and the account, which the reply goes to. An account of no client is nobody's business here, and a mail that does not go out is a warning of the mail and no reason to undo the change
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$told				account (the new address in it), old and by, as Members fires it
		 *
		 *	@return 	void
		 */
		public static function callbackChanged( array &$appData, array &$told ): void {

			if( ( $told['by'] ?? null ) !== 'member' || is_array( $told['account'] ?? null ) === false || is_string( $told['old'] ?? null ) === false || is_string( $told['account']['id'] ?? null ) === false )
				return;

			try {
				$client = Accounts::ofMember( $appData, $told['account']['id'] );
			}
			catch( \PDOException $e ) {
				trigger_error( 'CrmPortal: the client of an account whose sign-in address was changed could not be read', E_USER_WARNING );

				return;
			}

			if( $client !== null )
				Mail::dataChanged( $appData, $client, [ 'login' => [ $told['old'], (string) $told['account']['email'] ] ], $told['account'], 'crm-portal-address-mail' );
		}

		/**
		 *	Keep what the member typed into the form of the data for the next drawing of the form: the text fields and the country code, as strings of at most KEPT_MAX characters without control characters, in the session of the member and nowhere else
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		private static function keepForm( array &$appData ): void {

			$form = [];

			foreach( array_keys( self::FIELDS ) as $name )
				if( is_string( $_POST[$name] ?? null ) === true )
					$form[$name] = mb_substr( (string) preg_replace( '/[\x00-\x1F\x7F]+/', ' ', $_POST[$name] ), 0, self::KEPT_MAX, 'UTF-8' );

			$kept = (array) \Nino\Runtime::getSessionValue( $appData, self::KEPT, [] );
			$kept['form'] = $form;
			\Nino\Runtime::setSessionValue( $appData, self::KEPT, $kept );
		}

		/**
		 *	Keep the address the member typed into the field of the block of the sign-in address, the same way (an address is 254 characters at most)
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		private static function keepEmail( array &$appData ): void {

			if( is_string( $_POST['email'] ?? null ) === false )
				return;

			$kept = (array) \Nino\Runtime::getSessionValue( $appData, self::KEPT, [] );
			$kept['email'] = mb_substr( (string) preg_replace( '/[\x00-\x1F\x7F]+/', ' ', $_POST['email'] ), 0, 254, 'UTF-8' );
			\Nino\Runtime::setSessionValue( $appData, self::KEPT, $kept );
		}

		/**
		 *	The answer of the form of the data where a lock stops what follows the write of the data: the redirect with ?state=saved and the page the member wanted, as callbackSave() answers it, and the data are written
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function keptData( array &$appData, array &$request ): void {

			self::redirect( $appData, $request, 'saved', Gate::onward( $appData, $_POST['next'] ?? null ) );
		}

		/**
		 *	The answer of the first step of the sign-in address where a lock stops what follows the question for the code: the second step, which is what callbackLogin() answers for a code that is on its way
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function keptLogin( array &$appData, array &$request ): void {

			self::redirect( $appData, $request, '', '', '', '', '', 'code' );
		}

		/**
		 *	The answer of the second step of the sign-in address where a lock stops what follows the change of the address: ?state=login-changed, as callbackCode() answers it for the code that was right, and the address is changed
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function keptCode( array &$appData, array &$request ): void {

			self::redirect( $appData, $request, 'login-changed' );
		}

		/**
		 *	The answer of the button of the devices where a lock stops what follows the sign-out of the other devices: ?state=devices, as callbackDevices() answers it, and the devices are signed out
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function keptDevices( array &$appData, array &$request ): void {

			self::redirect( $appData, $request, 'devices' );
		}

		/**
		 *	The redirect to the page of the data with a state
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$state				One of STATES
		 *	@param		string		$onward				The page to go on to, as Gate::onward() has it; the page of the form keeps it
		 *	@param		string		$field				For invalid: the field that was refused
		 *	@param		string		$next					Where a saved form goes on to, as Gate::proceed() has it; '' for the page itself
		 *	@param		string		$why					For invalid: required, name, long or format - the page words the sentence beside the field by it
		 *	@param		string		$login				change or code: the step of the block of the sign-in address the page shows
		 *
		 *	@return 	void
		 */
		private static function redirect( array &$appData, array &$request, string $state, string $onward = '', string $field = '', string $next = '', string $why = '', string $login = '' ): void {

			$page = Pages::address( $appData, Pages::DATA );
			$query = array_filter( [ 'state' => $state, 'field' => $field, 'why' => $why, 'login' => $login, 'next' => $onward ], static fn( string $value ): bool => $value !== '' );

			Gate::redirect( $appData, $request, $next !== '' ? $next : ( $page === '' ? '' : $page. ( $query === [] ? '' : '?'. http_build_query( $query, '', '&', PHP_QUERY_RFC3986 ) ) ) );
		}
	}
}

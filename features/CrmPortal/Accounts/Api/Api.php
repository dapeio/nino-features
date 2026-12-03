<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal\Accounts {

	use Nino\Modules\Crm\Api as Endpoint;
	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Values;
	use Nino\Modules\CrmPortal\Accounts;
	use Nino\Modules\CrmPortal\Gate;
	use Nino\Modules\CrmPortal\Message;

	/**
	 *	Api		The actions of the portal behind the endpoint of the CRM, under the permission of the CRM: the accounts of the logins of a client in Members - made, invited, linked, sent a link again, switched off or on, renamed, given another
	 *						sign-in address, signed out of every device and deleted from the card, so that the panel of Members need not be opened -, the message of the owner to a client, what the portal records of a client (the evidence), and the card of what
	 *						the clients did in the portal. It calls the PHP interface of Members, never its files. A link that is shown and not mailed, and the sign-in address of an account, are the permission of Members as well (403 crm_portal_link_perm): the
	 *						new address is where the next sign-in of the account goes, and a link that is shown signs in whoever has it. It validates what it is posted and answers the failures a person can cause with codes; the rules of the data are
	 *						Accounts', the storage Db's. A database that another process holds longer than the connection waits is answered 503 with Retry-After, as the core answers it - crm_busy for an action that only reads, crm_busy_unsure for one that writes -, and any other failure of the database 500 with the code crm_database. Where Members is not on every action of an account is 409 crm_portal_members.
	 *
	 *						What the portal adds to a client for the card and the list is no action: the hooks of the core ask it (Accounts::callbackView(), callbackViews()). A new client with the address of a first account is the form's of the package
	 *						(packages.crm-portal of the save of the client, Accounts::callbackAdded()).
	 *
	 *	@package						Dape/Nino
	 */
	class Api {

		/**	The id of an account of Members: 12 hex characters	*/
		private const string ACCOUNT_ID = '/^[0-9a-f]{12}$/D';

		/**	What Members and the model answer when an account is refused: the status, the sentence for the log, the code, its parameters and the field	*/
		private const array REFUSALS = [
			'invalid'        => [ 400, 'the address is not valid', 'crm_clients_email', [], 'email' ],
			'long'           => [ 400, 'the name is too long', 'crm_clients_long', [ 120 ], 'name' ],
			'taken'          => [ 409, 'the address is an account already', 'crm_portal_taken', [], 'email' ],
			'unknown'        => [ 404, 'the client has no such account', 'crm_portal_member', [], 'account' ],
			'member'         => [ 404, 'the client has no such account', 'crm_portal_member', [], 'account' ],
			'held'           => [ 409, 'a client holds the account already', 'crm_portal_held', [], 'account' ],
			'inactive'       => [ 409, 'the client is not active', 'crm_portal_inactive', [], '' ],
			'write'          => [ 500, 'the account could not be written', 'crm_portal_write', [], '' ],
			'link'           => [ 500, 'no link could be made', 'crm_portal_link', [], '' ],
			'ratelimit'      => [ 429, 'the mail cap of the kernel for one address is reached', 'crm_portal_ratelimit', [], '' ],
			'link_perm'      => [ 403, 'a link without the mail needs the permission of Members', 'crm_portal_link_perm', [], '' ],
			'database'       => [ 500, 'the database failed', 'crm_database', [], '' ],
			'message_long'   => [ 400, 'the message is too long', 'crm_clients_long', [ Accounts::MESSAGE_MAX ], 'message' ],
			'message_format' => [ 400, 'the message has a wrong format', 'crm_clients_format', [], 'message' ],
			'members'        => [ 409, 'the Members feature is not active', 'crm_portal_members', [], '' ],
			'format'         => [ 400, 'the value has a wrong format', 'crm_clients_format', [], '' ],
		];

		/**
		 *	@return 	array											action => [ class, method ]
		 */
		public static function actions(): array {

			return [
				'crm-portal/invite'          => [ self::class, 'apiInvite' ],
				'crm-portal/accounts'        => [ self::class, 'apiAccounts' ],
				'crm-portal/unlinked'        => [ self::class, 'apiUnlinked' ],
				'crm-portal/account-link'    => [ self::class, 'apiAccountLink' ],
				'crm-portal/account-resend'  => [ self::class, 'apiAccountResend' ],
				'crm-portal/account-active'  => [ self::class, 'apiAccountActive' ],
				'crm-portal/account-name'    => [ self::class, 'apiAccountName' ],
				'crm-portal/account-email'   => [ self::class, 'apiAccountEmail' ],
				'crm-portal/account-forget'  => [ self::class, 'apiAccountForget' ],
				'crm-portal/account-remove'  => [ self::class, 'apiAccountRemove' ],
				'crm-portal/message'         => [ self::class, 'apiMessage' ],
				'crm-portal/records'         => [ self::class, 'apiRecords' ],
				'crm-portal/activity'        => [ \Nino\Modules\CrmPortal\Activity::class, 'apiActivity' ],
			];
		}

		/**
		 *	One action over the database, as the core runs one (Api::run()): a database that another process holds longer than the connection waits is 503 with Retry-After, and never "there is none". An action that says $reads only reads: its answer
		 *	is crm_busy, "nothing was changed". Every other is crm_busy_unsure, which does not say that: the write of these actions is one transaction that keeps all of it or none (Write::run()), but what comes after its COMMIT - the mail, which asks
		 *	Members for the language of the account, the message to the old address - reads the database once more, and a lock that stops that read has found the account or the address written. Another failure of the database is the core's: 500 crm_database
		 *
		 *	@param		array 		&$request
		 *	@param		callable	$run
		 *	@param		bool			$reads					That the action writes nothing
		 *
		 *	@return 	void
		 */
		private static function run( array &$request, callable $run, bool $reads = false ): void {

			Endpoint::run( $request, $run, $reads );
		}

		/**
		 *	Invite an account: a Members account in the client's group, linked to the client, with the invitation mail, which may carry message, a personal message of the owner (see Accounts::messageCheck(); it is not kept, and with notify false
		 *	it is left out). The mail goes after the answer, so that the answer says it is on its way (mailed true), never that it arrived
		 */
		public static function apiInvite( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			self::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$client = self::client( $appData, $request, $data );

				if( $client === null )
					return;

				if( $client['active'] === false ) {
					self::refuse( $request, 'inactive' );

					return;
				}

				if( self::members( $appData, $request ) === false )
					return;

				$notify = ( $data['notify'] ?? true ) !== false;

				if( $notify === false && \Nino\Auth::checkPermission( $appData, Accounts::LINK_PERM ) !== true ) {
					self::refuse( $request, 'link_perm' );

					return;
				}

				$message = $notify === false ? '' : self::message( $request, $data, 'message' );

				if( $message === null )
					return;

				$made = Accounts::invite( $appData, $client, trim( Values::string( $data, 'email' ) ), Values::string( $data, 'name' ), $notify, '', $message );

				if( is_string( $made ) === true ) {
					self::refuse( $request, $made );

					return;
				}

				Endpoint::made( $appData, 'Invited an account for client '. $client['number']. ( $notify === true ? '' : ', without mail' ) );
				\Nino\Http::ok( $request, $made );
			} );
		}

		/**
		 *	The accounts of a client with their state in Members
		 */
		public static function apiAccounts( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			self::run( $request, static function() use ( &$appData, &$request ): void {

				$client = self::client( $appData, $request, Values::posted() );

				if( $client !== null )
					\Nino\Http::ok( $request, [ 'accounts' => Accounts::accountsDetailed( $appData, (int) $client['id'] ) ] );
			}, true );
		}

		/**
		 *	The accounts of Members that no client holds, to choose one to link
		 */
		public static function apiUnlinked( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			// What touches the accounts of the website's members besides the clients' needs the right to manage them as well
			if( Values::permit( $appData, $request, Accounts::LINK_PERM ) === false )
				return;

			self::run( $request, static function() use ( &$appData, &$request ): void {

				if( self::members( $appData, $request ) === false )
					return;

				\Nino\Http::ok( $request, [ 'accounts' => array_map( static fn( array $account ): array => [ 'id' => $account['id'], 'email' => $account['email'], 'name' => $account['name'], 'group' => $account['group'] ], Accounts::unlinked( $appData ) ) ] );
			}, true );
		}

		/**
		 *	Link an account of Members that no client holds to the client, and move it into the client's group
		 */
		public static function apiAccountLink( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			// What touches the accounts of the website's members besides the clients' needs the right to manage them as well
			if( Values::permit( $appData, $request, Accounts::LINK_PERM ) === false )
				return;

			self::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$client = self::client( $appData, $request, $data );

				if( $client === null || self::members( $appData, $request ) === false )
					return;

				$id = Values::string( $data, 'account' );

				if( preg_match( self::ACCOUNT_ID, $id ) !== 1 ) {
					\Nino\Http::fail( $request, 400, 'the id of the account is not valid', 'crm_portal_account', [], 'account' );

					return;
				}

				$account = Accounts::linkExisting( $appData, (int) $client['id'], $id );

				if( is_string( $account ) === true ) {
					self::refuse( $request, $account );

					return;
				}

				Endpoint::made( $appData, 'Linked account '. $id. ' to client '. $client['number'] );
				\Nino\Http::ok( $request, [ 'account' => $account ] );
			} );
		}

		/**
		 *	Send an account its link again: the invitation where it never signed in, a link to sign in where it did, to the page of the portal the field target names (none: the start page of the portal). A target that is no page of the portal is 400
		 *	crm_portal_target. An account that is switched off has nothing to sign in to (409 crm_portal_off); the cap of mails of the kernel is a 429 of its own. The mail may carry message, a personal message of the owner (it is not kept, and with
		 *	notify false it is left out)
		 */
		public static function apiAccountResend( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			self::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$target = self::target( $appData, $request, $data, true, true );

				if( $target === null )
					return;

				[ $client, $account ] = $target;

				// Where the link leads: a page of the portal, or nothing for its start page
				$page = '';

				if( array_key_exists( 'target', $data ) === true ) {

					$page = Gate::onward( $appData, $data['target'] );

					if( $page === '' ) {
						\Nino\Http::fail( $request, 400, 'the target is no page of the portal', 'crm_portal_target', [], 'target' );

						return;
					}
				}

				if( $account['active'] === false ) {
					\Nino\Http::fail( $request, 409, 'the account is switched off', 'crm_portal_off', [], 'account' );

					return;
				}

				$notify = ( $data['notify'] ?? true ) !== false;

				if( $notify === false && \Nino\Auth::checkPermission( $appData, Accounts::LINK_PERM ) !== true ) {
					self::refuse( $request, 'link_perm' );

					return;
				}

				$message = $notify === false ? '' : self::message( $request, $data, 'message' );

				if( $message === null )
					return;

				$sent = Accounts::resend( $appData, $account, $notify, $page, $message );

				if( $sent === false ) {

					if( \Nino\Mail::rateLimited( $appData ) === true )
						self::refuse( $request, 'ratelimit' );
					else
						\Nino\Http::fail( $request, 500, $notify === false ? 'the link could not be made' : 'the link could not be sent', $notify === false ? 'crm_portal_link' : 'crm_portal_mail' );

					return;
				}

				Endpoint::made( $appData, ( $notify === true ? 'Sent a link to account ' : 'Made a link without mail for account ' ). $account['id']. ' of client '. $client['number'] );

				$kind = $account['login'] === null ? 'invite' : 'login';

				// A link that is shown says how long it stays good
				\Nino\Http::ok( $request, [ 'sent' => $notify, 'kind' => $kind ] + ( $notify === false ? [ 'link' => (string) $sent, 'expires' => Accounts::linkSeconds( $appData, $kind ) ] : [] ) );
			} );
		}

		/**
		 *	Switch an account on or off: active true or false, without it the other way round. An account of a client that is switched off stays off until the client is on again
		 */
		public static function apiAccountActive( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			self::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$target = self::target( $appData, $request, $data, true, false );

				if( $target === null )
					return;

				[ $client, $account ] = $target;
				$active = is_bool( $data['active'] ?? null ) === true ? $data['active'] : $account['active'] === false;

				if( $active === true && $client['active'] === false ) {
					self::refuse( $request, 'inactive' );

					return;
				}

				$changed = Accounts::switchAccount( $appData, $account['id'], $active );

				if( is_string( $changed ) === true ) {
					self::refuse( $request, $changed );

					return;
				}

				Endpoint::made( $appData, 'Switched account '. $account['id']. ' of client '. $client['number'] );
				\Nino\Http::ok( $request, [ 'account' => $changed ] );
			} );
		}

		/**
		 *	Change the name of an account
		 */
		public static function apiAccountName( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			self::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$target = self::target( $appData, $request, $data, true, false );

				if( $target === null )
					return;

				[ $client, $account ] = $target;
				$changed = Accounts::renameAccount( $appData, $account['id'], Values::string( $data, 'name' ) );

				if( is_string( $changed ) === true ) {
					self::refuse( $request, $changed );

					return;
				}

				Endpoint::made( $appData, 'Renamed account '. $account['id']. ' of client '. $client['number'] );
				\Nino\Http::ok( $request, [ 'account' => $changed ] );
			} );
		}

		/**
		 *	Change the sign-in address of an account: id (the client), member (the account) and email, and master - true to enter the address as the client's own as well. The account has to be the client's, and the permission of Members is asked
		 *	for as it is for a link without the mail (403 crm_portal_link_perm). Members writes it (400 crm_clients_email, 409 crm_portal_taken - the owner may be told that -, 500 crm_portal_write); the links and codes of the account die with the old
		 *	address, its other sessions end and the old address is told. The log names the client and the account, never an address. The answer is the account as the card draws it, and the client when master was set
		 */
		public static function apiAccountEmail( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			$data = Values::posted();

			if( array_key_exists( 'master', $data ) === true && is_bool( $data['master'] ) === false ) {
				\Nino\Http::fail( $request, 400, 'the value is no flag', 'crm_clients_format', [], 'master' );

				return;
			}

			self::run( $request, static function() use ( &$appData, &$request, $data ): void {

				if( \Nino\Auth::checkPermission( $appData, Accounts::LINK_PERM ) !== true ) {
					self::refuse( $request, 'link_perm' );

					return;
				}

				$target = self::target( $appData, $request, [ 'id' => Values::string( $data, 'id' ), 'account' => Values::string( $data, 'member' ) ], true, false );

				if( $target === null )
					return;

				[ $client, $account ] = $target;
				$email = trim( Values::string( $data, 'email' ) );
				$master = ( $data['master'] ?? false ) === true;

				// With the master the address of the client is written first, in a transaction of its own, and the account of Members after it: a lock that stops the second step, or the read of the mail after it, finds the address of the client
				// written, so the answer of a held database is crm_busy_unsure (run()), which does not say that nothing was changed. What the client's own address refuses (it is too long, it is none) is a refusal before the account is touched. An account
				// whose address is taken by another is refused before the client is. What fails in Members after that - it is the write of the file - takes the address of the client back where it can, and the answer is the failure of the account
				$old = (string) $client['email'];
				$saved = [];
				$new = mb_strtolower( $email, 'UTF-8' );

				if( $master === true ) {

					foreach( Accounts::members( $appData ) as $other )
						if( $other['id'] !== $account['id'] && $other['email'] === $new ) {
							self::refuse( $request, 'taken' );

							return;
						}

					$saved = Clients::change( $appData, (int) $client['id'], [ 'email' => $new ] );

					if( is_string( $saved ) === true ) {
						[ $kind, $field ] = array_pad( explode( ':', $saved, 2 ), 2, '' );
						\Nino\Http::fail( $request, 400, 'the address is not valid', $kind === 'email' ? 'crm_clients_email' : ( $kind === 'long' ? 'crm_clients_long' : 'crm_clients_format' ), $kind === 'long' ? [ Clients::FIELDS[$field] ?? 0 ] : [], 'email' );

						return;
					}
				}

				$changed = Accounts::changeAccountEmail( $appData, $account['id'], $email );

				if( is_string( $changed ) === true ) {

					if( $master === true && $old !== $new )
						try {
							Clients::change( $appData, (int) $client['id'], [ 'email' => $old ] );
						}
						catch( \Throwable $e ) {

							if( $e instanceof \Nino\Failure )
								throw $e;

							trigger_error( 'CrmPortal: the address of a client could not be taken back after the account refused its address', E_USER_WARNING );
						}

					self::refuse( $request, $changed );

					return;
				}

				// Only a real change is logged: the address the account has already writes nothing and says nothing
				if( $changed['email'] !== $account['email'] )
					Endpoint::made( $appData, 'Changed the sign-in address of account '. $account['id']. ' of client '. $client['number'] );

				$answer = [ 'account' => $changed ];

				if( $master === true )
					$answer['client'] = array_diff_key( $saved, [ 'packages' => 1 ] );

				\Nino\Http::ok( $request, $answer );
			} );
		}

		/**
		 *	Sign an account out of every device: the devices that stay signed in are forgotten and the sessions of the account end (Members::forgetAll()). The owner's own session is not the account's and is left alone. The log line names the client and the account
		 */
		public static function apiAccountForget( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			self::run( $request, static function() use ( &$appData, &$request ): void {

				$target = self::target( $appData, $request, Values::posted(), true, false );

				if( $target === null )
					return;

				[ $client, $account ] = $target;

				if( \Nino\Modules\Members::forgetAll( $appData, $account['id'] ) === false ) {
					self::refuse( $request, 'write' );

					return;
				}

				Endpoint::made( $appData, 'Signed account '. $account['id']. ' of client '. $client['number']. ' out of all devices' );
				\Nino\Http::ok( $request, [ 'forgotten' => true ] );
			} );
		}

		/**
		 *	Delete an account in Members; its row goes with it (Members tells the portal), in the write transaction of the portal that is taken first: a database that is held is a 503 crm_busy_unsure, as for every action of the owner that writes, and nothing is deleted. The documents of the client and the requests of Sign are not touched
		 */
		public static function apiAccountRemove( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			// What touches the accounts of the website's members besides the clients' needs the right to manage them as well
			if( Values::permit( $appData, $request, Accounts::LINK_PERM ) === false )
				return;

			self::run( $request, static function() use ( &$appData, &$request ): void {

				$target = self::target( $appData, $request, Values::posted(), false, false );

				if( $target === null )
					return;

				[ $client, $account ] = $target;

				if( Accounts::removeAccount( $appData, (int) $client['id'], $account['id'] ) !== 'ok' ) {
					self::refuse( $request, 'write' );

					return;
				}

				Endpoint::made( $appData, 'Deleted account '. $account['id']. ' of client '. $client['number'] );
				\Nino\Http::ok( $request, [ 'removed' => true ] );
			} );
		}

		/**
		 *	Write the message the client reads in the portal (text), or take it away (an empty text). The log line names the number of the client, never the text
		 */
		public static function apiMessage( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			self::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$client = self::client( $appData, $request, $data );

				if( $client === null )
					return;

				if( is_string( $data['text'] ?? null ) === false ) {
					\Nino\Http::fail( $request, 400, 'the value is no text', 'crm_clients_format', [], 'message' );

					return;
				}

				$saved = Message::set( $appData, (int) $client['id'], $data['text'] );

				if( is_string( $saved ) === true ) {

					if( $saved === 'unknown' )
						\Nino\Http::fail( $request, 404, 'there is no such client', 'crm_clients_unknown', [], 'id' );
					else
						\Nino\Http::fail( $request, 400, $saved === 'long:message' ? 'the message is too long' : 'the message has a wrong format', $saved === 'long:message' ? 'crm_clients_long' : 'crm_clients_format', $saved === 'long:message' ? [ Message::MAX ] : [], 'message' );

					return;
				}

				Endpoint::made( $appData, 'Changed the message of client '. $client['number'] );
				\Nino\Http::ok( $request, [ 'message' => $saved ] );
			} );
		}

		/**
		 *	What the portal records of a client, the newest first: the agreements to the privacy text, the consents and their revocations - each with the text the person was shown, the account, the time, the address and the browser. The evidence
		 *	of the owner: nothing here changes anything
		 */
		public static function apiRecords( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			self::run( $request, static function() use ( &$appData, &$request ): void {

				$client = self::client( $appData, $request, Values::posted() );

				if( $client === null )
					return;

				$records = array_merge( ...array_map( static function( string $kind ) use ( &$appData, $client ): array {

					return \Nino\Modules\Crm\Records::of( $appData, (int) $client['id'], $kind );
				}, [ 'privacy', 'consent', 'revocation' ] ) );
				usort( $records, static fn( array $a, array $b ): int => $b['id'] <=> $a['id'] );

				\Nino\Http::ok( $request, [ 'records' => $records ] );
			}, true );
		}

		/**
		 *	The client a request names by id, or the 400/404 that says why not
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		array 		$data
		 *
		 *	@return 	array|null
		 */
		private static function client( array &$appData, array &$request, array $data ): ?array {

			$id = Endpoint::id( $request, $data, 'crm_clients_id' );

			if( $id === null )
				return null;

			$client = Clients::get( $appData, $id );

			if( $client === null )
				\Nino\Http::fail( $request, 404, 'there is no such client', 'crm_clients_unknown', [], 'id' );

			return $client === null ? null : $client + [ 'group' => Accounts::group( $client ) ];
		}

		/**
		 *	Answer a refusal of Members or of the model about an account
		 *
		 *	@param		array 		&$request
		 *	@param		string		$why					A key of REFUSALS
		 *
		 *	@return 	void
		 */
		private static function refuse( array &$request, string $why ): void {

			[ $status, $error, $code, $params, $field ] = self::REFUSALS[$why] ?? self::REFUSALS['write'];

			\Nino\Http::fail( $request, $status, $error, $code, $params, $field );
		}

		/**
		 *	The personal message of a request, as the mail takes it, or the 400 that says why not
		 *
		 *	@param		array 		&$request
		 *	@param		array 		$data
		 *	@param		string		$field				The key of the message in the post, which is the field the refusal names
		 *
		 *	@return 	string|null								The message, '' where the post has none; null with the answer given
		 */
		private static function message( array &$request, array $data, string $field ): ?string {

			if( array_key_exists( $field, $data ) === false )
				return '';

			if( is_string( $data[$field] ) === false ) {
				\Nino\Http::fail( $request, 400, 'the value is no text', 'crm_clients_format', [], $field );

				return null;
			}

			$checked = Accounts::messageCheck( $data[$field] );

			if( $checked['why'] !== '' )
				self::refuse( $request, 'message_'. $checked['why'] );

			return $checked['why'] === '' ? $checked['text'] : null;
		}

		/**
		 *	Whether the feature Members is on; if not, the 409 that says so
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	bool
		 */
		private static function members( array &$appData, array &$request ): bool {

			if( \Nino\Modules\Crm::featureOn( $appData, 'members' ) === true )
				return true;

			self::refuse( $request, 'members' );

			return false;
		}

		/**
		 *	The client and the account an action of an account names: the client by id, the feature Members on, the account by its id - one the client holds, and for an action on a live account one that Members still has
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		array 		$data
		 *	@param		bool			$live					Whether the account has to be there in Members (deleting a gone one is allowed)
		 *	@param		bool			$mustBeActive	Whether the client has to be active
		 *
		 *	@return 	array|null								[ client, account ]; null once the answer is written
		 */
		private static function target( array &$appData, array &$request, array $data, bool $live, bool $mustBeActive ): ?array {

			$client = self::client( $appData, $request, $data );

			if( $client === null || self::members( $appData, $request ) === false )
				return null;

			if( $mustBeActive === true && $client['active'] === false ) {
				self::refuse( $request, 'inactive' );

				return null;
			}

			$id = Values::string( $data, 'account' );

			if( preg_match( self::ACCOUNT_ID, $id ) !== 1 ) {
				\Nino\Http::fail( $request, 400, 'the id of the account is not valid', 'crm_portal_account', [], 'account' );

				return null;
			}

			$account = Accounts::accountOf( $appData, (int) $client['id'], $id );

			if( $account === null || ( $live === true && $account['gone'] === true ) ) {
				self::refuse( $request, 'unknown' );

				return null;
			}

			return [ $client, $account ];
		}
	}
}

<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Db;

	/**
	 *	Accounts		The accounts of the clients in the portal. An account is an account of Members whose group is the group of the client (k-0001) plus one row of client_accounts, which holds what the portal keeps of it - the
	 *								language it chose, the sign-in that is going on and the one before, the time it closed the welcome. Members stays the truth for the address, the name, whether the account is on, its links, codes and devices;
	 *								nothing of them is copied here. An account that Members has in another group is no longer the client's, whatever its row says, and an account Members does not have any more is a row that names nobody.
	 *
	 *								Where Members is off (Crm::featureOn( $appData, 'members' ) says no) nothing here asks it: no client has an account, nobody is signed in, and the rows are listed as accounts that are not there (state
	 *								members-off) so that the owner is told why instead of being shown a client without accounts. The mails of the invitation and of a link are Members' own, and go after the answer: the answer says they are on their way.
	 *
	 *								What the package hears of a client and of Members it hears through the hooks of the core and of Members: a client that is made with the address of a first account (/crm/client/added), a client that is switched off
	 *								(/crm/client/active: its accounts are switched off with it; one that cannot be leaves the client as it was), an account that is gone (/members/removed: its row and its dismissed messages go, its reports of problems stay - they are the
	 *								client's), a sign-in and a sign-out (/members/login, /members/logout: who is here changed; a sign-in is a visit), the way a client asks the CRM what the portal adds to it (/crm/client/view, /crm/clients/view) and a
	 *								deletion of a client that the portal cannot do while Members is off (/crm/client/holds).
	 *
	 *								Every write that is for the account of a client begins, in its write transaction, with the look at the row of that account at that client (holds(), Write::asAccount()), and the invitation with the look at the client (there()): a client that is deleted
	 *								is a client that is not there, and what was begun for it writes nothing - the answer is the one of a client that does not exist. The id of a client is given once, so a client that is made afterwards is never the one a request was begun for.
	 *
	 *	@package						Dape/Nino
	 */
	class Accounts {

		/**	The columns of the row of an account besides its client: the language it chose, the sign-in that is going on and the one before, the time it closed the welcome. Each is text, empty for none	*/
		public const array FIELDS = [ 'locale', 'visited', 'visited_before', 'welcomed' ];

		/**	The longest personal message of an invitation, and the permission of Members a link that is shown and not mailed needs	*/
		public const int MESSAGE_MAX = 2000;
		public const string LINK_PERM = '/_admin/members/manage';

		/**	The longest report of the link of an invitation that is kept in the request: the client of the account that is signed in	*/
		private const string CURRENT = './crm/portal/current';

		private const string TIME = 'Y-m-d\TH:i:s\Z';

		/**
		 *	The accounts of Members by id; none where the feature is not on
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array										id => account as Members has it, sorted by name
		 */
		public static function members( array &$appData ): array {

			if( \Nino\Modules\Crm::featureOn( $appData, 'members' ) === false )
				return [];

			$accounts = [];

			foreach( \Nino\Modules\Members::accounts( $appData ) as $account )
				$accounts[(string) $account['id']] = $account;

			return $accounts;
		}

		/**
		 *	The group a client's accounts have in Members
		 *
		 *	@param		array 		$client				As Clients::get() has it
		 *
		 *	@return 	string									k-0001; '' for a client whose number is none the core wrote
		 */
		public static function group( array $client ): string {

			return Clients::group( (string) ( $client['number'] ?? '' ) );
		}

		/**
		 *	Link an account of Members to a client, once. An account that another client holds is not linked: the key of member_id keeps it with the first
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id						The client
		 *	@param		string		$memberId
		 *
		 *	@return 	bool										Whether the client holds the account now
		 */
		public static function link( array &$appData, int $id, string $memberId ): bool {

			Db::exec( $appData, 'INSERT OR IGNORE INTO client_accounts ( client_id, member_id ) VALUES ( :client, :member )', [ 'client' => $id, 'member' => $memberId ] );

			return (int) ( Db::row( $appData, 'SELECT client_id FROM client_accounts WHERE member_id = :member', [ 'member' => $memberId ] )['client_id'] ?? 0 ) === $id;
		}

		/**
		 *	Whether an account is the account of a client, as the open transaction sees it: the row of the portal for exactly this account and exactly this client. The one look every write for the account of a client begins with
		 *	(Write::asAccount()): an account whose client was deleted has no row - it went with the client - and a request that was begun for it writes nothing. The id of a client is given once, so the row names the client the request was
		 *	begun for and never a client that was made after it
		 *
		 *	@param		\PDO			$pdo					The connection that is in the transaction
		 *	@param		int				$clientId
		 *	@param		string		$memberId
		 *
		 *	@return 	bool
		 */
		public static function holds( \PDO $pdo, int $clientId, string $memberId ): bool {

			$row = $pdo->prepare( 'SELECT COUNT(*) FROM client_accounts WHERE client_id = :client AND member_id = :member' );
			$row->execute( [ 'client' => $clientId, 'member' => $memberId ] );

			return (int) $row->fetchColumn() === 1;
		}

		/**
		 *	Whether a client is there, as the open transaction sees it: what an action of the owner that acts for a client begins with, where the account it makes does not exist yet
		 *
		 *	@param		\PDO			$pdo					The connection that is in the transaction
		 *	@param		int				$clientId
		 *
		 *	@return 	bool
		 */
		public static function there( \PDO $pdo, int $clientId ): bool {

			$row = $pdo->prepare( 'SELECT COUNT(*) FROM clients WHERE id = :client' );
			$row->execute( [ 'client' => $clientId ] );

			return (int) $row->fetchColumn() === 1;
		}

		/**
		 *	The ids of the accounts of a client
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *
		 *	@return 	array										Member ids, in the order they were linked; an account that Members has in another group is not among them
		 */
		public static function accounts( array &$appData, int $id ): array {

			$client = Clients::get( $appData, $id );

			return $client === null ? [] : self::kept( self::group( $client ), self::linked( $appData, $id ), self::members( $appData ) );
		}

		/**
		 *	The accounts of a client as Members has them, with their state
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *
		 *	@return 	array										Each as row() has it, in the order they were linked
		 */
		public static function accountsDetailed( array &$appData, int $id ): array {

			$members = self::members( $appData );

			// Without the feature nothing is known of an account: the row says that, not that the account is gone
			if( \Nino\Modules\Crm::featureOn( $appData, 'members' ) === false )
				return array_map( static fn( string $member ): array => [ 'id' => $member, 'gone' => true, 'state' => 'members-off' ], self::linked( $appData, $id ) );

			return array_map( static fn( string $member ): array => self::row( $member, $members[$member] ?? null ), self::accounts( $appData, $id ) );
		}

		/**
		 *	One account of a client as accountsDetailed() has it
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *	@param		string		$memberId
		 *
		 *	@return 	array|null							null where the client does not hold the account
		 */
		public static function accountOf( array &$appData, int $id, string $memberId ): ?array {

			foreach( self::accountsDetailed( $appData, $id ) as $account )
				if( $account['id'] === $memberId )
					return $account;

			return null;
		}

		/**
		 *	The accounts of Members that no client holds: the ones without a row, and the ones whose row is a client's they have left
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array										Accounts as Members has them, sorted by name
		 */
		public static function unlinked( array &$appData ): array {

			$holders = self::holders( $appData );

			return array_values( array_filter( self::members( $appData ), static fn( array $account ): bool => ( $holders[$account['id']] ?? null ) !== $account['group'] ) );
		}

		/**
		 *	Link an account of Members that no client holds to a client, and move it into the client's group. The row and the move are one write transaction, and the client and the account are read in it, under the lock: two links of one
		 *	account at once are one after the other, and the later one finds the account held. The orders against the deletion of the client are the two of Write: the deletion first - the client is not there, Members is not touched,
		 *	the answer is 'unknown' - or the link first - the deletion waits for the commit and takes the account with the group.
		 *
		 *	What a process that ends between the move and the COMMIT - a kill, a power cut - leaves is an account in the group of the client with no row of the portal: it has lost the group it had (a club, say), which is written nowhere
		 *	else, and it is listed under unlinked() with the others that no client holds. account-link takes it into the client without moving it, account-remove deletes it, and the deletion of the client takes it away with the group - the rule of the
		 *	deletion is that every account in the group of a client belongs to the client. A COMMIT that fails is another thing: the account goes back to the group it had, which the step read under the lock
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *	@param		string		$memberId
		 *
		 *	@return 	array|string						The account as accountsDetailed() has it; or why not: 'unknown' (no such client), 'inactive' (the client is off), 'member' (Members has no such account), 'held' (a client holds it), 'write'
		 */
		public static function linkExisting( array &$appData, int $id, string $memberId ): array|string {

			$client = Clients::get( $appData, $id );

			if( $client === null )
				return 'unknown';

			if( $client['active'] === false )
				return 'inactive';

			if( ( self::members( $appData )[$memberId] ?? null ) === null )
				return 'member';

			$group = self::group( $client );

			// What the step tells the code around it: why it refused, whether the account was moved in Members and the group it had when the step read it
			/** @var array{ why: string, moved: bool, old: string } $told */
			$told = [ 'why' => 'write', 'moved' => false, 'old' => '' ];

			try {
				$done = Write::run( $appData, static function( \PDO $pdo ) use ( &$appData, $id, $memberId, $group, &$told ): array|false {

					// Without this look the key of the row would refuse it at the INSERT, before Members is touched, and the answer would be the same: the look says it without the failure, so that no pin can tell the two apart
					if( self::there( $pdo, $id ) === false ) {
						$told['why'] = 'unknown';

						return false;
					}

					// The account is read under the lock, not before it
					$fresh = \Nino\Modules\Members::account( $appData, $memberId );

					if( $fresh === null ) {
						$told['why'] = 'member';

						return false;
					}

					$told['old'] = (string) $fresh['group'];
					$holder = $pdo->prepare( 'SELECT c.number FROM client_accounts a JOIN clients c ON c.id = a.client_id WHERE a.member_id = :member' );
					$holder->execute( [ 'member' => $memberId ] );
					$number = $holder->fetchColumn();

					// A row of a client the account has left is no holder: it goes, the account is free
					if( $number !== false && Clients::group( (string) $number ) === $told['old'] ) {
						$told['why'] = 'held';

						return false;
					}

					$pdo->prepare( 'DELETE FROM client_accounts WHERE member_id = :member' )->execute( [ 'member' => $memberId ] );
					$pdo->prepare( 'INSERT INTO client_accounts ( client_id, member_id ) VALUES ( :client, :member )' )->execute( [ 'client' => $id, 'member' => $memberId ] );

					if( $told['old'] === $group )
						return $fresh;

					$changed = \Nino\Modules\Members::change( $appData, $memberId, [ 'group' => $group ] );

					// An account that could not be moved is not the client's: the row goes with the rollback
					if( is_string( $changed ) === true ) {
						$told['why'] = $changed === 'unknown' ? 'member' : 'write';

						return false;
					}

					$told['moved'] = true;

					return $changed;
				}, static function() use ( &$appData, $memberId, &$told ): void {

					// The commit failed: the account goes back to the group it had
					if( $told['moved'] === true )
						\Nino\Modules\Members::change( $appData, $memberId, [ 'group' => $told['old'] ] );
				} );
			}
			catch( \PDOException $e ) {

				if( Clients::get( $appData, $id ) === null )
					return 'unknown';

				throw $e;
			}

			return $done === false ? (string) $told['why'] : self::row( $memberId, $done );
		}

		/**
		 *	Make an account of Members in the group of a client, link it and send the invitation - or, with $notify false, keep the invitation and mail nobody: the answer carries its link, once
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		string		$email
		 *	@param		string		$name
		 *	@param		bool			$notify				Whether the invitation is mailed
		 *	@param		string		$target				The page the invitation leads to once the account has signed in: a page as Gate::onward() has it; '' - and any other text - is no page: the link leads to the start page of the website
		 *	@param		string		$message			The personal message of the owner, a paragraph of the mail before the link (see messageCheck()); '' for none. With $notify false it is of no use and not looked at
		 *
		 *	@return 	array|string						account (as accountsDetailed() has it) and mailed - true where the mail was handed on, which Members does after the answer - and link, with $notify false; or Members' reason: 'invalid', 'long', 'taken' or 'write', or 'unknown' (the client was deleted meanwhile), 'message_long' or 'message_format' for a message that is refused (nothing is made then), 'ratelimit' or 'link' where a link that was to be shown could not be made. An account that cannot be linked is taken back and the \PDOException goes on
		 */
		public static function invite( array &$appData, array $client, string $email, string $name, bool $notify = true, string $target = '', string $message = '' ): array|string {

			$checked = $notify === true ? self::messageCheck( $message ) : [ 'text' => '', 'why' => '' ];

			if( $checked['why'] !== '' )
				return 'message_'. $checked['why'];

			// A link that is to be shown is charged to the cap of mails of the kernel: where the cap is spent already nothing is made - no account to be asked for again, no 'taken' at the retry
			if( $notify === false && \Nino\Feature::spent( $appData, 'ratelimit', \Nino\Http::getClientIp( $appData ), (int) ( $appData['/nino/mail/cap'] ?? \Nino\AppData::DEFAULTS['/nino/mail/cap'] ) ) === true ) {
				$appData['./nino/mail/ratelimited'] = true;

				return 'ratelimit';
			}

			// The client is looked for under the write lock, the account is made in Members and its row is written before the COMMIT. Orders against the deletion of the client: the deletion first - 'unknown', nothing is made;
			// the row first - the deletion waits for the commit and takes the account with it, in finish(). The account made and not linked (the process ended in between: a kill, a power cut) stays in the group of the client with
			// no row: it is listed as unlinked, can be linked by account-link or removed, and the address is 'taken' until then - the owner finds it there
			$account = null;

			try {
				$account = Write::run( $appData, static function( \PDO $pdo ) use ( &$appData, $client, $email, $name ): array|string {

					if( self::there( $pdo, (int) $client['id'] ) === false )
						return 'unknown';

					$made = \Nino\Modules\Members::add( $appData, $email, $name, self::group( $client ) );

					if( is_string( $made ) === true )
						return $made;

					try {
						$pdo->prepare( 'INSERT OR IGNORE INTO client_accounts ( client_id, member_id ) VALUES ( :client, :member )' )->execute( [ 'client' => (int) $client['id'], 'member' => $made['id'] ] );
					}
					catch( \Throwable $e ) {
						\Nino\Modules\Members::remove( $appData, $made['id'] );

						throw $e;
					}

					return $made;
				}, static function( mixed $made ) use ( &$appData ): void {

					// The commit failed: the account that was made for it goes again
					if( is_array( $made ) === true )
						\Nino\Modules\Members::remove( $appData, $made['id'] );
				} );
			}
			catch( \PDOException $e ) {

				if( Clients::get( $appData, (int) $client['id'] ) === null )
					return 'unknown';

				throw $e;
			}

			if( is_string( $account ) === true )
				return $account;

			if( is_array( $account ) === false )
				return 'write';

			$made = self::clientLink( $appData, $account, 'invite', Gate::onward( $appData, $target ), $notify, $checked['text'] );

			// A link that was to be shown and could not be made is a refusal, never an empty link in an answer: the account is there and its link can be asked for again
			if( $notify === false && is_string( $made ) === false )
				return \Nino\Mail::rateLimited( $appData ) === true ? 'ratelimit' : 'link';

			return [ 'account' => self::row( $account['id'], $account ), 'mailed' => $made === true ] + ( $notify === false ? [ 'link' => (string) $made ] : [] );
		}

		/**
		 *	A link of Members for an account of a client: with the portal host set, it is the address on that host
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$account
		 *	@param		string		$kind
		 *	@param		string		$target
		 *	@param		bool			$notify
		 *	@param		string		$message
		 *
		 *	@return 	bool|string
		 */
		private static function clientLink( array &$appData, array $account, string $kind, string $target, bool $notify, string $message ): bool|string {

			$appData[Host::LINK] = true;

			try {
				return \Nino\Modules\Members::link( $appData, $account, $kind, $target, true, $notify, $message );
			}
			finally {
				unset( $appData[Host::LINK] );
			}
		}

		/**
		 *	Send an account its link again: the invitation where it never signed in, a link of the owner (kind 'send': the days of an invitation and a mail of its own) where it did
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$account			As accountsDetailed() has it, and not gone
		 *	@param		bool			$notify				Whether the mail is sent; with false nobody is mailed and the link is the answer, once
		 *	@param		string		$target				The page the link leads to once the account has signed in, as Gate::onward() has it
		 *	@param		string		$message			The personal message of the owner, as messageCheck() cleaned it - the caller asks that first; '' for none. With $notify false it is left out
		 *
		 *	@return 	bool|string							Whether the mail was handed on; with $notify false the link, or false where it could not be made
		 */
		public static function resend( array &$appData, array $account, bool $notify = true, string $target = '', string $message = '' ): bool|string {

			return self::clientLink( $appData, $account, $account['login'] === null ? 'invite' : 'send', $target, $notify, $notify === true ? $message : '' );
		}

		/**
		 *	Check the personal message of an invitation or of a link sent again: text with line breaks, trimmed, at most MESSAGE_MAX characters, no control character but the line break, no separator of lines or paragraphs
		 *	and no mark that turns the text around (the mail writes it as text, so no markup is needed)
		 *
		 *	@param		string		$text
		 *
		 *	@return 	array										text, the message as the mail takes it, and why: '' for a good one, 'long' or 'format' (a text that is no UTF-8 is one of format)
		 */
		public static function messageCheck( string $text ): array {

			$text = trim( str_replace( [ "\r\n", "\r" ], "\n", $text ) );

			if( mb_strlen( $text, 'UTF-8' ) > self::MESSAGE_MAX )
				return [ 'text' => '', 'why' => 'long' ];

			// A text that is no UTF-8 is none: preg_match() answers false for it
			if( preg_match( '/[^\P{Cc}\n]|[\x{2028}\x{2029}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', $text ) !== 0 )
				return [ 'text' => '', 'why' => 'format' ];

			return [ 'text' => $text, 'why' => '' ];
		}

		/**
		 *	How long a link of Members that is made here stays good: the setting inviteDays of Members for an invitation, linkMinutes for a link to sign in - the two settings Members::link() reads
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$kind					invite or login
		 *
		 *	@return 	int											Seconds
		 */
		public static function linkSeconds( array &$appData, string $kind ): int {

			return $kind === 'invite'
				? (int) \Nino\Features::setting( $appData, 'members', 'inviteDays', 7 ) * 86400
				: (int) \Nino\Features::setting( $appData, 'members', 'linkMinutes', 15 ) * 60;
		}

		/**
		 *	Switch an account of Members on or off
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$memberId
		 *	@param		bool			$active
		 *
		 *	@return 	array|string						The account as accountsDetailed() has it; or 'unknown' or 'write'
		 */
		public static function switchAccount( array &$appData, string $memberId, bool $active ): array|string {

			$changed = \Nino\Modules\Members::change( $appData, $memberId, [ 'active' => $active ] );

			return is_string( $changed ) === true ? $changed : self::row( $memberId, $changed );
		}

		/**
		 *	Change the name of an account of Members
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$memberId
		 *	@param		string		$name
		 *
		 *	@return 	array|string						The account as accountsDetailed() has it; or 'long', 'unknown' or 'write'
		 */
		public static function renameAccount( array &$appData, string $memberId, string $name ): array|string {

			$changed = \Nino\Modules\Members::change( $appData, $memberId, [ 'name' => $name ] );

			return is_string( $changed ) === true ? $changed : self::row( $memberId, $changed );
		}

		/**
		 *	Change the sign-in address of an account of Members, as the owner does: no code, no question to the member - the owner is the one who knows. The rules of Members::change() hold: the links and codes of the account
		 *	die with the old address, its other sessions end and the old address is told. The address of the client itself is not touched here
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$memberId
		 *	@param		string		$email
		 *
		 *	@return 	array|string						The account as accountsDetailed() has it; or 'invalid', 'taken' (another account has the address), 'unknown' or 'write'
		 */
		public static function changeAccountEmail( array &$appData, string $memberId, string $email ): array|string {

			$changed = \Nino\Modules\Members::change( $appData, $memberId, [ 'email' => $email ] );

			return is_string( $changed ) === true ? $changed : self::row( $memberId, $changed );
		}

		/**
		 *	Delete an account in Members; its row goes with it, through the hook '/members/removed' that Members fires once the file is written (callbackRemoved()) - the one place a row of an account is taken away. An account Members has
		 *	not got any more is only a row, which Members does not tell of: the row goes here
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id						The client
		 *	@param		string		$memberId
		 *
		 *	@return 	string									'ok' or 'write' (Members could not write: nothing changed)
		 *
		 *	@throws		\PDOException							The database is held by another process longer than the connection waits: the lock is taken before Members is written, so nothing was changed
		 */
		public static function removeAccount( array &$appData, int $id, string $memberId ): string {

			// The write transaction first, then Members: its hook '/members/removed' takes the row away in the same transaction, so the account and its row go together. Whatever ends the transaction after the step - a COMMIT that a reader of the file or a foreign key refuses, a transaction that the database takes back itself - leaves the account deleted in Members and the rows that the hook took
			// away where they were: its row of client_accounts and the rows of portal_dismissals that name it - rows of an account that is gone, which the lists show as gone and which the next removal or the deletion of the client takes - and the answer
			// is the one of the removal that was made, 'ok', which is true since the account is gone ($writes false)
			$answer = Write::run( $appData, static function() use ( &$appData, $memberId ): string|false {

				$removed = \Nino\Modules\Members::remove( $appData, $memberId );

				if( $removed === 'write' )
					return false;

				// 'unknown': Members has no such account any more, and the row of it names nobody
				if( $removed === 'unknown' )
					self::unlink( $appData, $memberId );

				return 'ok';
			}, null, false );

			return $answer === false ? 'write' : 'ok';
		}

		/**
		 *	The client an account of Members belongs to, whether the client is on or off: the row, the client and the group must all agree
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$memberId
		 *
		 *	@return 	array|null							As Clients::get() has it, with group; null where Members is off, the account has no row, no client or is in the group of another
		 */
		public static function clientOf( array &$appData, string $memberId ): ?array {

			if( \Nino\Modules\Crm::featureOn( $appData, 'members' ) === false )
				return null;

			$row = Db::row( $appData, 'SELECT client_id FROM client_accounts WHERE member_id = :member', [ 'member' => $memberId ] );
			$client = $row === null ? null : Clients::get( $appData, (int) $row['client_id'] );
			$account = \Nino\Modules\Members::account( $appData, $memberId );

			if( $client === null || $account === null || self::group( $client ) === '' || $account['group'] !== self::group( $client ) )
				return null;

			return $client + [ 'group' => self::group( $client ) ];
		}

		/**
		 *	The client of an account of Members that the portal lets in: the client of clientOf(), where it is on. The one place every way into the portal asks - the gate, the forms, the actions that act for a member - so
		 *	that the account of a client that is off reaches nothing, however the account came to be on (the owner switched it on in Members, a race with the switching off of the client, an account made before its row)
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$memberId
		 *
		 *	@return 	array|null							As clientOf() has it; null as well for a client that is off
		 */
		public static function ofMember( array &$appData, string $memberId ): ?array {

			$client = self::clientOf( $appData, $memberId );

			return $client === null || $client['active'] === false ? null : $client;
		}

		/**
		 *	Whether the signed-in member is the account of a client that is off: the gate answers it with the 404 of the pages of the portal
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool
		 */
		public static function switchedOff( array &$appData ): bool {

			if( \Nino\Modules\Crm::featureOn( $appData, 'members' ) === false )
				return false;

			$member = \Nino\Modules\Members::current( $appData );
			$client = $member === null ? null : self::clientOf( $appData, (string) $member['id'] );

			return $client !== null && $client['active'] === false;
		}

		/**
		 *	The client of the signed-in member
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array|null							As Clients::get() has it, with group; null for a visitor, for an account no client owns and where Members is off
		 */
		public static function current( array &$appData ): ?array {

			if( \Nino\Modules\Crm::featureOn( $appData, 'members' ) === false )
				return null;

			$member = \Nino\Modules\Members::current( $appData );

			if( $member === null )
				return null;

			// What is kept is the client of one member: another member in the same process reads its own
			if( ( $appData[self::CURRENT]['member'] ?? null ) !== $member['id'] )
				$appData[self::CURRENT] = [ 'member' => $member['id'], 'client' => self::ofMember( $appData, (string) $member['id'] ) ];

			return $appData[self::CURRENT]['client'];
		}

		/**
		 *	Who the request is for: the client and the account of the signed-in member of a client
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array|null							[ client, member ]; null for a visitor, for a member of no client and where Members is off
		 */
		public static function actor( array &$appData ): ?array {

			$client = self::current( $appData );
			$member = $client === null ? null : \Nino\Modules\Members::current( $appData );

			return $client === null || $member === null ? null : [ $client, $member ];
		}

		/**
		 *	Drop the lookup of current() for this request: the client was changed, and what is drawn after it reads the client as it is now
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function forgetCurrent( array &$appData ): void {

			unset( $appData[self::CURRENT] );
		}

		/**
		 *	The circumstances of the request that is being answered, as a record keeps them
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$request			The request of the callback
		 *
		 *	@return 	array										ip and agent (the browser's name on one line, cut to the length a record keeps)
		 */
		public static function source( array &$appData, array $request ): array {

			$header = $request['/nino/http/request']['header'] ?? [];
			$agent = is_array( $header ) === true && is_string( $header['User-Agent'] ?? null ) === true ? $header['User-Agent'] : '';

			return [
				'ip'    => \Nino\Http::getClientIp( $appData ),
				'agent' => mb_substr( trim( (string) preg_replace( '/[\s\p{C}]+/u', ' ', $agent ) ), 0, \Nino\Modules\Crm\Records::AGENT, 'UTF-8' ),
			];
		}

		/**
		 *	Read fields of the row of an account of a client, in one question
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$memberId			The id of the account of Members
		 *	@param		array 		$fields				Some of FIELDS
		 *
		 *	@return 	array|null							field => text; null for an account no client holds, and for a field that is none of FIELDS
		 */
		public static function accountGet( array &$appData, string $memberId, array $fields ): ?array {

			if( $fields === [] || array_diff( $fields, self::FIELDS ) !== [] )
				return null;

			$row = Db::row( $appData, 'SELECT '. implode( ', ', $fields ). ' FROM client_accounts WHERE member_id = :member', [ 'member' => $memberId ] );

			return $row === null ? null : array_map( static fn( mixed $value ): string => (string) $value, array_intersect_key( $row, array_flip( $fields ) ) );
		}

		/**
		 *	Write fields of the row of an account of a client, in one statement
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$memberId			The id of the account of Members
		 *	@param		array 		$values				field => the text it takes
		 *	@param		array 		$copies				field => the field whose value it takes (the one it has in the row now), together with $values in one write
		 *	@param		array 		$given				field => the text it must hold now for the row to be written (the write is none for a row that holds another)
		 *
		 *	@return 	int											How many rows were written: 0 for an account no client holds, for a row that holds another text than $given says and for a field that is none of FIELDS
		 */
		public static function accountSet( array &$appData, string $memberId, array $values, array $copies = [], array $given = [] ): int {

			$set = [];
			$where = [];
			$params = [ 'member' => $memberId ];

			foreach( $values as $field => $text )
				if( in_array( $field, self::FIELDS, true ) === false || is_string( $text ) === false )
					return 0;
				else {
					$set[] = $field. ' = :v_'. $field;
					$params['v_'. $field] = $text;
				}

			foreach( $copies as $field => $from )
				if( in_array( $field, self::FIELDS, true ) === false || in_array( $from, self::FIELDS, true ) === false )
					return 0;
				else
					$set[] = $field. ' = '. $from;

			foreach( $given as $field => $text )
				if( in_array( $field, self::FIELDS, true ) === false || is_string( $text ) === false )
					return 0;
				else {
					$where[] = ' AND '. $field. ' = :w_'. $field;
					$params['w_'. $field] = $text;
				}

			return $set === [] ? 0 : Db::exec( $appData, 'UPDATE client_accounts SET '. implode( ', ', $set ). ' WHERE member_id = :member'. implode( '', $where ), $params );
		}

		/**
		 *	Write down that the account signed in: the sign-in before this one becomes the last visit, and this one the visit that is going on. The account of a member that no client holds has no row, and nothing is written
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$memberId			The id of the account of Members
		 *
		 *	@return 	void
		 */
		public static function visit( array &$appData, string $memberId ): void {

			self::accountSet( $appData, $memberId, [ 'visited' => gmdate( self::TIME ) ], [ 'visited_before' => 'visited' ] );
		}

		/**
		 *	Take the row of an account away, and what it dismissed: the account is gone
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$memberId
		 *
		 *	@return 	void
		 */
		private static function unlink( array &$appData, string $memberId ): void {

			Db::exec( $appData, 'DELETE FROM client_accounts WHERE member_id = :member', [ 'member' => $memberId ] );
			Db::exec( $appData, 'DELETE FROM portal_dismissals WHERE member_id = :member', [ 'member' => $memberId ] );
		}

		/**
		 *	'/members/removed': an account is gone - from the panel of Members, from removeAccount(), from the deletion of a client or from the test phase. Its row and the messages it put away go; the reports of problems it made stay,
		 *	they are the client's, and so do the records, which are the core's evidence. Told to the portal only while the portal is on; where it is not, the rows stay and the core keeps the client from being deleted (the data of a package that is not on)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$told				id, email and group
		 *
		 *	@return 	void
		 */
		public static function callbackRemoved( array &$appData, array &$told ): void {

			if( is_string( $told['id'] ?? null ) === false || $told['id'] === '' )
				return;

			try {
				self::unlink( $appData, $told['id'] );
				self::forgetCurrent( $appData );
			}
			catch( \PDOException $e ) {
				trigger_error( 'CrmPortal: the row of an account that is gone could not be taken away', E_USER_WARNING );
			}
		}

		/**
		 *	'/members/login' and '/members/logout': who is here changed - the lookup of current() is dropped, so what is drawn after it does not answer for whoever was here before. A sign-in is a visit of the account to the portal,
		 *	and the time is kept for the greeting; a sign-out writes nothing. Where the time cannot be written the sign-in goes on all the same
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$account			The account of Members
		 *
		 *	@return 	void
		 */
		public static function callbackSession( array &$appData, array &$account ): void {

			self::forgetCurrent( $appData );
			Fresh::forget( $appData );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		&$account			The account of Members that signed in
		 *
		 *	@return 	void
		 */
		public static function callbackVisit( array &$appData, array &$account ): void {

			self::forgetCurrent( $appData );
			Fresh::forget( $appData );

			if( is_string( $account['id'] ?? null ) === false || \Nino\Modules\Crm::featureOn( $appData, 'members' ) === false )
				return;

			try {
				self::visit( $appData, $account['id'] );
			}
			catch( \PDOException $e ) {
				trigger_error( 'CrmPortal: the visit of an account could not be kept', E_USER_WARNING );
			}
		}

		/**
		 *	'/crm/client/added': a client was made. What the form of the package posted for it - packages.crm-portal: the address, the name, whether the invitation is mailed (notify, true where it is not said) and the personal message of
		 *	the owner - makes the first account of the client. Nothing is posted: nothing is done. What is refused leaves the client as it is (a hook cannot take a client back) and is said in the answer under refused - a code of the
		 *	API: the address, the name, the message, an account that is taken, Members off, the permission of Members a link that is shown needs, the cap of mails, the database. The answer is account (the account as
		 *	accountsDetailed() has it, or null), mailed, link (a link that was shown, once) and refused ('' for none)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$told				client, posted and answers
		 *
		 *	@return 	void
		 */
		public static function callbackAdded( array &$appData, array &$told ): void {

			$posted = is_array( $told['posted']['crm-portal'] ?? null ) === true ? $told['posted']['crm-portal'] : null;
			$client = is_array( $told['client'] ?? null ) === true ? $told['client'] : null;

			if( $posted === null || $client === null || is_int( $client['id'] ?? null ) === false || trim( is_string( $posted['email'] ?? null ) === true ? $posted['email'] : '' ) === '' )
				return;

			$answer = static function( string $refused, ?array $account = null, bool $mailed = false, string $link = '' ) use ( &$told ): void {
				$told['answers']['crm-portal'] = [ 'refused' => $refused, 'account' => $account, 'mailed' => $mailed, 'link' => $link ];
			};

			$notify = ( $posted['notify'] ?? true ) !== false;

			if( is_string( $posted['name'] ?? '' ) === false || is_string( $posted['message'] ?? '' ) === false || is_bool( $posted['notify'] ?? true ) === false ) {
				$answer( 'format' );

				return;
			}

			if( \Nino\Modules\Crm::featureOn( $appData, 'members' ) === false ) {
				$answer( 'members' );

				return;
			}

			if( $notify === false && \Nino\Auth::checkPermission( $appData, self::LINK_PERM ) !== true ) {
				$answer( 'link_perm' );

				return;
			}

			try {
				$made = self::invite( $appData, $client, trim( (string) $posted['email'] ), (string) ( $posted['name'] ?? '' ), $notify, '', (string) ( $posted['message'] ?? '' ) );
			}
			catch( \PDOException $e ) {
				$answer( 'database' );

				return;
			}

			if( is_string( $made ) === true )
				$answer( $made );
			else
				$answer( '', $made['account'], $made['mailed'], (string) ( $made['link'] ?? '' ) );
		}

		/**
		 *	'/crm/client/active': a client is switched on or off. One that is switched off has its accounts switched off with it - a client that is off must not reach the portal; switching it on does not switch them on again, that is
		 *	for the owner to do by account. An account that cannot be switched off says so in failed, and the client stays as it was; the accounts switched off before it stay off. The answer is the number switched off
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$told				client, active, answers and failed
		 *
		 *	@return 	void
		 */
		public static function callbackActive( array &$appData, array &$told ): void {

			if( ( $told['active'] ?? true ) !== false || is_int( $told['client']['id'] ?? null ) === false )
				return;

			$switched = 0;

			try {
				foreach( self::accountsDetailed( $appData, $told['client']['id'] ) as $account ) {

					// Where Members is off the accounts of the client are not known: the client cannot be switched off with them, and says so
					if( $account['state'] === 'members-off' ) {
						$told['failed'][] = \Nino\Modules\CrmPortal::KEY;

						return;
					}

					if( $account['gone'] === true || $account['active'] === false )
						continue;

					if( is_string( \Nino\Modules\Members::change( $appData, $account['id'], [ 'active' => false ] ) ) === true ) {
						$told['failed'][] = \Nino\Modules\CrmPortal::KEY;

						return;
					}

					$switched++;
				}
			}
			catch( \PDOException $e ) {
				$told['failed'][] = \Nino\Modules\CrmPortal::KEY;

				return;
			}

			$told['answers']['crm-portal'] = [ 'switched' => $switched ];
		}

		/**
		 *	'/crm/client/holds': what keeps a client from being deleted. The accounts of a client are accounts of Members, and Members cannot be asked while it is off: a client with an account is held then, with a sentence that says why,
		 *	and one with none is not. The same where the rows cannot be read
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$asked				id, number, emails and holds, to which an entry is added
		 *
		 *	@return 	void
		 */
		public static function callbackHolds( array &$appData, array &$asked ): void {

			if( is_array( $asked['holds'] ?? null ) === false || is_int( $asked['id'] ?? null ) === false || \Nino\Modules\Crm::featureOn( $appData, 'members' ) === true )
				return;

			try {
				$rows = count( self::linked( $appData, $asked['id'] ) );
			}
			catch( \PDOException $e ) {
				$rows = 1;
			}

			if( $rows === 0 )
				return;

			$asked['holds'][] = [
				'key'    => \Nino\Modules\CrmPortal::KEY,
				'label'  => \Nino\Modules\Crm\Surface\Texts::word( $appData, 'portal.hold-label' ),
				'count'  => $rows,
				'blocks' => true,
				'why'    => \Nino\Modules\Crm\Surface\Texts::word( $appData, 'portal.hold-members' ),
			];
		}

		/**
		 *	'/crm/client/view': what the portal adds to the card of a client (packages.crm-portal): the accounts - how many, how many are on, how many of those have signed in -, where the client stands with the privacy text and the day the text was changed, the message
		 *	of the owner to it with the time it was written, whether the data a package needs of it are given, how many consents it holds and how many problems it reported. Plain values, small: no text of a record, no address, no browser
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$argument		client and packages
		 *
		 *	@return 	void
		 */
		public static function callbackView( array &$appData, array &$argument ): void {

			$client = is_array( $argument['client'] ?? null ) === true && is_int( $argument['client']['id'] ?? null ) === true ? $argument['client'] : null;

			if( $client === null )
				return;

			$id = (int) $client['id'];
			$counts = self::counts( $appData, [ $id => $client ] )[$id];
			$privacy = Privacy::standing( $appData, $id );
			$message = Message::of( $appData, $id );

			$argument['packages'][\Nino\Modules\CrmPortal::KEY] = $counts + [
				'members'  => \Nino\Modules\Crm::featureOn( $appData, 'members' ),
				'privacy'  => [ 'asked' => $privacy['asked'], 'agreed' => $privacy['agreed'], 'at' => $privacy['at'], 'member_name' => $privacy['member_name'], 'changed' => Message::state( $appData, 'privacy_changed' ) ],
				'message'  => [ 'text' => $message['text'], 'at' => $message['written'] ],
				'ready'    => Slots::dataReady( $appData, $client ),
				'consents' => count( \Nino\Modules\Crm\Records::of( $appData, $id, 'consent' ) ),
				'problems' => (int) ( Db::row( $appData, 'SELECT COUNT(*) AS n FROM portal_problems WHERE client_id = :id', [ 'id' => $id ] )['n'] ?? 0 ),
			];
		}

		/**
		 *	'/crm/clients/view': what the portal adds to the list of the clients, in one question for all of the rows: for each client the number of its accounts, how many are on and how many of those have signed in, whether it has taken
		 *	note of the privacy text, whether a message waits for it and whether its data are given. A client the portal knows nothing of is in the map all the same - with nought accounts -: the list says it has none
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$argument		clients and packages
		 *
		 *	@return 	void
		 */
		public static function callbackViews( array &$appData, array &$argument ): void {

			$clients = [];

			foreach( is_array( $argument['clients'] ?? null ) === true ? $argument['clients'] : [] as $client )
				if( is_array( $client ) === true && is_int( $client['id'] ?? null ) === true )
					$clients[$client['id']] = $client;

			$counts = self::counts( $appData, $clients );
			$privacy = Privacy::standings( $appData, array_keys( $clients ) );
			$messages = Message::held( $appData, array_keys( $clients ) );
			$part = [];

			foreach( $clients as $id => $client )
				$part[$id] = $counts[$id] + [
					'members' => \Nino\Modules\Crm::featureOn( $appData, 'members' ),
					'privacy' => [ 'asked' => $privacy[$id]['asked'], 'agreed' => $privacy[$id]['agreed'] ],
					'message' => in_array( $id, $messages, true ),
					'ready'   => Slots::dataReady( $appData, $client ),
				];

			$argument['packages'][\Nino\Modules\CrmPortal::KEY] = $part;
		}

		/**
		 *	The accounts of clients counted: how many each has, how many are on, how many of those have signed in, read in one question of the rows and one of Members. Where Members is off the accounts are not known: each client has the accounts
		 *	its rows name, and none that is on or has signed in - the part says members false, so that nobody takes "none" for "none that is on"
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$clients			id => client as Clients::get() has it
		 *
		 *	@return 	array										id => accounts, active, signed
		 */
		private static function counts( array &$appData, array $clients ): array {

			$counts = [];

			foreach( $clients as $id => $client )
				$counts[$id] = [ 'accounts' => 0, 'active' => 0, 'signed' => 0 ];

			if( $clients === [] )
				return $counts;

			$on = \Nino\Modules\Crm::featureOn( $appData, 'members' ) === true;
			$members = self::members( $appData );
			$groups = [];

			foreach( $clients as $id => $client )
				$groups[$id] = self::group( $client );

			foreach( Db::rows( $appData, 'SELECT client_id, member_id FROM client_accounts' ) as $row ) {

				$id = (int) $row['client_id'];
				$account = $members[(string) $row['member_id']] ?? null;

				// An account Members has in another group is no longer the client's; one it has not any more is a row that names nobody, and is counted as the card lists it
				if( isset( $counts[$id] ) === false || ( $account !== null && ( $groups[$id] === '' || $account['group'] !== $groups[$id] ) ) )
					continue;

				$counts[$id]['accounts']++;

				if( $account === null )
					continue;

				$counts[$id]['active'] += $account['active'] === true ? 1 : 0;
				$counts[$id]['signed'] += $account['active'] === true && $account['login'] !== null ? 1 : 0;
			}

			return $on === true ? $counts : array_map( static fn( array $count ): array => [ 'accounts' => $count['accounts'], 'active' => 0, 'signed' => 0 ], $counts );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *
		 *	@return 	array										The ids of the rows of a client, in the order they were linked
		 */
		private static function linked( array &$appData, int $id ): array {

			return array_map( 'strval', array_column( Db::rows( $appData, 'SELECT member_id FROM client_accounts WHERE client_id = :id ORDER BY rowid', [ 'id' => $id ] ), 'member_id' ) );
		}

		/**
		 *	@param		array 		&$appData
		 *
		 *	@return 	array										member id => the group of the client whose row it is
		 */
		private static function holders( array &$appData ): array {

			$holders = [];

			foreach( Db::rows( $appData, 'SELECT a.member_id, c.number FROM client_accounts a JOIN clients c ON c.id = a.client_id' ) as $row )
				$holders[(string) $row['member_id']] = Clients::group( (string) $row['number'] );

			return $holders;
		}

		/**
		 *	The ids of a client's rows that are still the client's
		 *
		 *	@param		string		$group
		 *	@param		array 		$ids
		 *	@param		array 		$members			As members() has them
		 *
		 *	@return 	array
		 */
		private static function kept( string $group, array $ids, array $members ): array {

			return array_values( array_filter( $ids, static fn( string $id ): bool => isset( $members[$id] ) === false || ( $group !== '' && $members[$id]['group'] === $group ) ) );
		}

		/**
		 *	An account of a client
		 *
		 *	@param		string		$id
		 *	@param		array|null	$account			As Members has it; null for one it has not (any more)
		 *
		 *	@return 	array										id, gone and state - gone, off, invited (never signed in) or signed - and for one that is not gone email, name, active and login
		 */
		private static function row( string $id, ?array $account ): array {

			if( $account === null )
				return [ 'id' => $id, 'gone' => true, 'state' => 'gone' ];

			return [ 'id' => $id, 'gone' => false, 'state' => $account['active'] === false ? 'off' : ( $account['login'] === null ? 'invited' : 'signed' ),
				'email' => $account['email'], 'name' => $account['name'], 'active' => $account['active'], 'login' => $account['login'] ];
		}
	}
}

<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Db;

	/**
	 *	Mail		The mails that only the portal sends. They go to the owner and tell him what a client did there: the changed data (mail-data-changed.tpl, mail-data-changed-row.tpl), the revocation of a consent
	 *						(mail-consent-revoked.tpl) and the report of a problem (mail-problem.tpl). A package that has forms in the portal sends its own in the same way with toOwner(). They are the feature's own templates,
	 *						beside this class, and not files of the project: what a client did is a message to the owner, not a letter the project signs. The words are texts of the project below /feature/crm-portal/, in the native
	 *						language of the website (the owner reads them in it, whatever language the client signed in with), and the band at the head is the core's ([mail-head]).
	 *
	 *						A mail is set off by a visitor - the client in the portal - and goes to the outbox of the kernel as CLIENT, so that the cap of mails an hour counts the one who set it off and never the cap of the whole
	 *						site; the owner is not signed in, so OWNER is none of these (a signed-in member of the portal is no account of the workbench: Auth::getCurrentUser() does not know it). A mail is made inside the request and
	 *						kept by the outbox until it is out: the page of the client does not wait for it. Each has a key of its own, <package>/<what>, so that a request that comes twice is one mail, and none has a time after which
	 *						it is worth nothing. A mail whose template or word the project lacks is not sent: a warning names it and the answer is 0, and the client is told what it is told of a mail that did not go out.
	 *
	 *						A mail that waits in the outbox holds what the client did - its data, its report, the person who revoked a consent - and is taken back when the client is deleted (Erasure). The keys of the changed data cannot be told from the rows of
	 *						the client, so each mail writes its key in the table portal_state, in a row mail.<group of the client>.<key> with the time the mail was queued. The orders are: the row, written in the transaction that writes the thing the mail is
	 *						about (the report, the revocation, the address that was confirmed) or, for the data of the client, which the core writes in a transaction of its own, in a statement before it; the COMMIT; then \Nino\Mail::queue() - never in an open
	 *						transaction: a mail that is made while a transaction of Write is open waits in pending() and is queued by flush() once the COMMIT went through, and is dropped with the row where it did not - except where the step only looked and its transaction ended in a failure after the step - the lock of a reader, a foreign key, a transaction that the database took back itself: its answer stands, the mail goes on, and the rows are written in a transaction of their own (catchUp()) -; then a look at the client, and where it is gone
	 *						the mail is taken back by the one that queued it. The row is not written for a client that is not there, so that nothing is queued for it. Erasure reads the rows, withdraws the keys (withdraw()) and deletes them last. The rows of mails
	 *						older than the outbox keeps a mail (\Nino\MailQueue::MAX_AGE, and a day) go with the next mail.
	 *
	 *						What the portal cannot take back, and says so: (a) the outbox is no part of a backup, the rows are - after an older backup is written back the deletion of a client does not know the mails that were queued after that backup;
	 *						(b) a process that ends between queue() and the look at the client, while a deletion of that client is finished in that time, leaves the mail in the outbox; (c) where the outbox cannot be written when a
	 *						client is deleted, the step is not done, and a run of the outbox before the next press delivers the mails of the client; (d) a mail whose transport has been asked; (e) a mail of a step that only looks, whose row the database refused to write or whose transaction ended in a failure after the step (the COMMIT that a reader of the file refuses, one that a foreign key refuses, a transaction that the database took back itself), and whose row could not be written afterwards either (catchUp()) - it waits with no row, and the deletion of its client does not find it.
	 *
	 *	@package						Dape/Nino
	 */
	class Mail {

		/**	The folder of the templates of the feature, as \Nino\Filesystem resolves it	*/
		public const string TEMPLATES = '/features/CrmPortal/templates';

		/**	The root of the words of the mails	*/
		public const string WORDS = '/feature/crm-portal/';

		/**	How many mails about changed data one account causes in an hour	*/
		public const int DATA_LIMIT = 5;

		/**	The beginning of the name of a row of portal_state that keeps the key of a mail of a client: mail.<group of the client>.<key>, its value the second the mail was queued	*/
		public const string KEPT = 'mail.';

		/**	The key in the app data of the mails that wait for the COMMIT of a transaction of Write	*/
		private const string PENDING = './crm-portal/mail/pending';

		/**	How long a row of a mail that waits is kept after the mail was queued: what the outbox keeps a mail for, and a day more	*/
		private const int KEPT_FOR = \Nino\MailQueue::MAX_AGE + 86400;

		/**
		 *	Mail the owner that a client changed its data in the portal: one mail to the contact address of the company, with the client's number and company, the fields that changed as they were and as they are now, and the account
		 *	that changed them; the reply goes to that account
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it, after the change
		 *	@param		array 		$changes			field => [ before, after ] of each field that is different - the fields of the form, and login: the address the account signs in with, which the member changed
		 *	@param		array 		$account			The account of Members that changed them: id, email and name
		 *	@param		string		$counter			The counter of the cap of an hour for the account: the mails about the data and the mail about the sign-in address have one each, so that the one does not use the other up
		 *	@param		string		$kept					The key of the mail where its row is kept already (dataKey(), kept before the data were written); '' where the key is made of the changes and kept with the mail
		 *
		 *	@return 	int|string								How many mails the outbox took; 'address' where the company has no contact address that is one, 'limit' where the cap of mails an hour refused it
		 */
		public static function dataChanged( array &$appData, array $client, array $changes, array $account, string $counter = 'crm-portal-data-mail', string $kept = '' ): int|string {

			// Not more than a few of these an hour for one account: a client that saves in a loop does not fill the inbox of the owner - what it saved is saved all the same
			if( is_string( $account['id'] ?? null ) === true && \Nino\Feature::count( $appData, $counter, (string) $account['id'], self::DATA_LIMIT, 3600 ) === false )
				return 'limit';

			return self::made( $appData, 'the changed data of client '. $client['number'], static function() use ( &$appData, $client, $changes, $account, $kept ): int|string {

				$markup = self::markup( $appData, 'mail-data-changed' );
				$row = self::markup( $appData, 'mail-data-changed-row' );
				$owner = self::owner( $appData );

				if( $owner === '' )
					return 'address';

				$empty = self::word( $appData, 'mail-data/empty' );
				$rows = '';

				foreach( $changes as $field => [ $before, $after ] )
					$rows .= strtr( $row, [
						'[[field]]'  => self::escape( self::word( $appData, 'mail-data/field-'. str_replace( '_', '-', (string) $field ) ) ),
						'[[before]]' => self::escape( $before !== '' ? $before : $empty ),
						'[[after]]'  => self::escape( $after !== '' ? $after : $empty ),
					] );

				$name = (string) $client['number']. ' '. (string) $client['title'];
				$values = [
					'[[heading]]'     => self::word( $appData, 'mail-data/title' ),
					'[[intro]]'       => self::word( $appData, 'mail-data/intro' ),
					'[[client]]'      => $name,
					'[[head-field]]'  => self::word( $appData, 'mail-data/head-field' ),
					'[[head-before]]' => self::word( $appData, 'mail-data/head-before' ),
					'[[head-after]]'  => self::word( $appData, 'mail-data/head-after' ),
					'[[account]]'     => self::word( $appData, 'mail-data/account', self::who( $account ) ),
					'[[notice]]'      => self::word( $appData, array_key_exists( 'login', $changes ) === true ? 'mail-data/notice-login' : 'mail-data/notice' ),
				];

				// What the changes are enters in the same pass as the rest: the rows are finished markup, whose values were escaped above, and the other values are escaped here
				$body = strtr( $markup, array_map( [ self::class, 'escape' ], $values ) + [ '[[rows]]' => $rows ] );

				return self::deliver( $appData, $owner, self::word( $appData, 'mail-data/subject', $name ), $body, (string) $account['email'], 'the mail about the changed data of client '. $client['number'],
					$kept !== '' ? $kept : \Nino\Modules\CrmPortal::KEY. '/data-'. (int) $client['id']. '-'. substr( hash( 'sha256', (string) json_encode( [ $changes, (string) $account['email'] ] ) ), 0, 16 ), $client, $kept !== '' );
			} );
		}

		/**
		 *	Mail the owner that a client took a consent back in the portal: one mail to the contact address of the company (the reply to the account, the link to the card of the client in the surface). The customer gets no mail
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$revocation		The record of kind revocation, as Consent::revoke() has it: it holds the purpose and the project of the consent
		 *	@param		array 		$client				As Clients::get() has it
		 *	@param		bool			$kept					Whether the row of the key was written in the transaction of the revocation (keepIn()), so that no second row is written
		 *
		 *	@return 	int|string								How many mails the outbox took; 'address' where the site has no address to link to or the company has no contact address, 'limit' where the cap of mails an hour refused it
		 */
		public static function revoked( array &$appData, array $revocation, array $client, bool $kept = false ): int|string {

			return self::made( $appData, 'the revocation of a consent', static function() use ( &$appData, $revocation, $client, $kept ): int|string {

				$project = (string) $revocation['project'];
				$purpose = self::word( $appData, 'mail-consent/purpose-'. (string) $revocation['purpose'] );
				$customer = self::line( (string) $client['number']. ' '. (string) $client['title'] );
				$who = self::line( (string) $revocation['member_name'] !== '' ? (string) $revocation['member_name'] : (string) $revocation['member_email'] );
				$titles = $project === '' ? [] : \Nino\Modules\Crm\Projects::titles( $appData );
				$name = $project === '' ? '' : self::line( \Nino\Modules\Crm\Projects::named( $project, (string) ( $titles[$project] ?? '' ) ) );

				return self::toOwner( $appData, self::TEMPLATES, 'mail-consent-revoked', 'mail-consent', 'revocation of a consent', [ 'email' => (string) $revocation['member_email'], 'name' => (string) $revocation['member_name'] ],
					self::surface( $appData, '#client-'. (int) $client['id'] ), [
						'[[purpose]]' => self::word( $appData, 'mail-consent/purpose', $purpose ),
						'[[project]]' => $project === '' ? self::word( $appData, 'mail-consent/project-all' ) : self::word( $appData, 'mail-consent/project', $name ),
						'[[client]]'  => self::word( $appData, 'mail-consent/client', $customer ),
						'[[cta]]'     => self::word( $appData, 'mail-consent/button' ),
					], [], [ $purpose, $project === '' ? self::word( $appData, 'mail-consent/all' ) : $name, $customer ], self::revocationKey( (int) $revocation['id'] ), $client, $kept );
			} );
		}

		/**
		 *	Mail the owner that a client reported a problem of the portal: one mail to the contact address of the company (the reply to the account, the text the client wrote with its line breaks, the page it was written on as an
		 *	absolute link, the client, the time, the browser and a button to the card of the client in the surface). The customer gets no mail. Where $kept is false the row of the key is written here, in a statement of its own, and where the database is held by
		 *	another process longer than the connection waits it is not written: a warning says so, nothing is queued and the answer is 0. The report of the portal (Problem) writes the row in the transaction of the report and passes true
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it
		 *	@param		array 		$account			member_name and member_email of the account that reported it
		 *	@param		string		$text					As Problem::clean() has it
		 *	@param		string		$page					A path of the portal with its query, '' for none
		 *	@param		string		$agent				The browser on one line, '' for none
		 *	@param		string		$at						Y-m-d\TH:i:s\Z
		 *	@param		int				$row					The id of the report: the key of the mail
		 *	@param		bool			$kept					Whether the row of the key was written in the transaction of the report (keepIn()), so that no second row is written
		 *
		 *	@return 	int|string								How many mails the outbox took; 'address' or 'limit'
		 */
		public static function problem( array &$appData, array $client, array $account, string $text, string $page, string $agent, string $at, int $row, bool $kept = false ): int|string {

			return self::made( $appData, 'a problem of client '. $client['number'], static function() use ( &$appData, $client, $account, $text, $page, $agent, $at, $row, $kept ): int|string {

				$customer = self::line( (string) $client['number']. ' '. (string) $client['title'] );
				$where = $page === '' ? Pages::base( $appData ) : $page;

				return self::toOwner( $appData, self::TEMPLATES, 'mail-problem', 'mail-problem', 'problem report', [ 'email' => (string) $account['member_email'], 'name' => (string) $account['member_name'] ],
					self::surface( $appData, '#client-'. (int) $client['id'] ), [
						'[[client]]'     => self::word( $appData, 'mail-problem/client', $customer ),
						'[[page-label]]' => self::word( $appData, 'mail-problem/page' ),
						'[[page-link]]'  => $where === '' ? '' : \Nino\Html::absoluteUrl( $appData, $where ),
						'[[when]]'       => self::word( $appData, 'mail-problem/time', gmdate( 'd.m.Y H:i', (int) strtotime( $at ) ). ' UTC' ),
						'[[agent]]'      => $agent === '' ? self::word( $appData, 'mail-problem/agent-none' ) : self::word( $appData, 'mail-problem/agent', self::line( $agent ) ),
						'[[cta]]'        => self::word( $appData, 'mail-problem/button' ),
					], [ '[[report]]' => $text ], [ mb_substr( $customer, 0, 80, 'UTF-8' ), mb_substr( self::line( $where ), 0, 80, 'UTF-8' ) ], self::problemKey( $row ), $client, $kept );
			} );
		}

		/**
		 *	The one mail to the contact address of the company that tells what a customer did in the portal: the template and the words of a kind, the account that did it as the reply-to and in the body, the link and its button.
		 *	Called inside made(), which has the words read in the native language and says what a missing template or word is
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$directory		The templates of the package that sends it, a virtual path
		 *	@param		string		$template			A file of the directory without .tpl
		 *	@param		string		$words				The part of the words: <part>/subject, /title, /intro, /account and /notice are read besides the ones the values carry
		 *	@param		string		$about				What happened, for the warning
		 *	@param		array 		$account			email and name of the account that did it
		 *	@param		string		$link					Absolute; '' where the site has no address
		 *	@param		array 		$values				The tokens of the body that are the kind's: texts, escaped here
		 *	@param		array 		$free					Tokens of the body that hold text a customer wrote: escaped, their line breaks made breaks
		 *	@param		array 		$subject			The values of the word <part>/subject before the account
		 *	@param		string		$key					The key of the mail in the outbox, <key of the package>/<what>
		 *	@param		array 		$client				The client the mail is about, as Clients::get() has it: its number is where the key is kept for the deletion of the client (see the class), a package that sends a mail of its own is withdrawn with it
		 *	@param		bool			$kept					Whether the row of the key is kept already, in the transaction of what the mail is about
		 *
		 *	@return 	int|string								How many mails the outbox took; 'address' where the site has no address to link to or the company has no contact address, 'limit' where the cap of mails an hour refused it; 0 where the client is not there
		 *
		 *	@throws		\OutOfBoundsException			The template or a word the project lacks
		 */
		public static function toOwner( array &$appData, string $directory, string $template, string $words, string $about, array $account, string $link, array $values, array $free, array $subject, string $key, array $client, bool $kept = false ): int|string {

			$markup = \Nino\Html::renderHtml( $appData, self::body( $appData, $directory, $template ) );
			$owner = self::owner( $appData );

			if( $link === '' || $owner === '' ) {
				trigger_error( 'CrmPortal: the mail about the '. $about. ' was not sent: '. ( $link === '' ? 'the site has no address to link to' : 'the company has no contact address' ), E_USER_WARNING );

				return 'address';
			}

			$who = self::who( $account );
			$values += [
				'[[heading]]' => self::word( $appData, $words. '/title' ),
				'[[intro]]'   => self::word( $appData, $words. '/intro' ),
				'[[account]]' => self::word( $appData, $words. '/account', $who ),
				'[[link]]'    => $link,
				'[[notice]]'  => self::word( $appData, $words. '/notice' ),
			];

			// One pass: nothing a value holds is read again, and a text a customer wrote is escaped with its line breaks made breaks
			$tokens = array_map( [ self::class, 'escape' ], $values );

			$line = self::body( $appData, self::TEMPLATES, 'mail-line' );

			foreach( $free as $token => $text ) {

				$tokens[$token] = '';

				foreach( explode( "\n", str_replace( [ "\r\n", "\r" ], "\n", $text ) ) as $each )
					$tokens[$token] .= strtr( $line, [ '[[line]]' => self::escape( $each ) ] );
			}

			return self::deliver( $appData, $owner, self::word( $appData, $words. '/subject', ...array_merge( $subject, [ self::line( $who ) ] ) ), strtr( $markup, $tokens ), (string) ( $account['email'] ?? '' ), 'the mail about the '. $about, $key, $client, $kept );
		}

		/**
		 *	One word of a mail: the text of the project below the root of the portal, in the language the mail is written in (made() sets it), with the values in its places (%s)
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key					Below /feature/crm-portal/, <part>/<name>
		 *	@param		string		...$params		Values for the places of the word
		 *
		 *	@return 	string
		 *
		 *	@throws		\OutOfBoundsException			The project has no such word or an empty one, or one that does not fit its values: a mail cannot say a key or an empty line
		 */
		public static function word( array &$appData, string $key, string ...$params ): string {

			$text = \Nino\Html::resolveTextfill( $appData, self::WORDS. $key );

			if( $text === null || trim( $text ) === '' )
				throw new \OutOfBoundsException( 'the word '. self::WORDS. $key. ' is missing or empty' );

			// A word the project changed may carry any percent sign: only %s, %n$s and %% are places of the mail
			if( preg_match( '/%(?!(?:\d+\$)?s)/', str_replace( '%%', '', $text ) ) === 1 )
				throw new \OutOfBoundsException( 'the word '. self::WORDS. $key. ' has a place that is none of %s, %n$s and %%' );

			try {
				return vsprintf( $text, $params );
			}
			catch( \ValueError $e ) {
				throw new \OutOfBoundsException( 'the word '. self::WORDS. $key. ' has more places than the mail has values' );
			}
		}

		/**
		 *	Make a mail in the native language of the website - the owner reads it in that - and say, where the project lacks a template or a word, which: a warning that names the mail, nothing sent, the answer 0
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$about
		 *	@param		\Closure	$make
		 *
		 *	@return 	int|string								What $make answers; 0 for a mail that could not be made
		 */
		private static function made( array &$appData, string $about, \Closure $make ): int|string {

			$locale = \Nino\Locales::getCurrentLocale( $appData );
			\Nino\Locales::useLocale( $appData, \Nino\Locales::getNativeLocale( $appData ) );

			try {
				return $make();
			}
			catch( \OutOfBoundsException $e ) {
				trigger_error( 'CrmPortal: the mail about '. $about. ' was not sent: '. $e->getMessage(), E_USER_WARNING );

				return 0;
			}
			finally {
				\Nino\Locales::useLocale( $appData, $locale );
			}
		}

		/**
		 *	Hand the mail to the outbox of the kernel: a mail a visitor set off, to the owner. It is rendered, so that the outbox keeps the finished mail. The orders are the row of its key, the COMMIT of what the mail is about, queue(), and a look at
		 *	the client: the deletion of the client that commits before the row finds no client and no mail is queued, one that commits after the row withdraws the key in its own step, and one that commits between queue() and the look has
		 *	withdrawn nothing of the mail, so that the mail is taken back here. Where a transaction of Write is open the row is written in it and the mail is not queued: it waits in the pending mails until flush() runs after the COMMIT
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$to
		 *	@param		string		$subject
		 *	@param		string		$body
		 *	@param		string		$replyTo			The address of the account; none where it is no address
		 *	@param		string		$about
		 *	@param		string		$key
		 *	@param		array 		$client				The client the mail is about: id and number
		 *	@param		bool			$kept					Whether the row of the key was written by the caller, in the transaction of what the mail is about
		 *
		 *	@return 	int|string								How many mails the outbox took (1 for one that waits for the COMMIT); 'limit'; 0 where the key could not be kept - the client is not there, or the database is held - and nothing was queued
		 */
		private static function deliver( array &$appData, string $to, string $subject, string $body, string $replyTo, string $about, string $key, array $client, bool $kept = false ): int|string {

			$mail = [
				'to'      => $to,
				'subject' => $subject,
				'body'    => $body,
				'replyTo' => filter_var( $replyTo, FILTER_VALIDATE_EMAIL ) === false ? '' : $replyTo,
			];
			$open = (int) ( $appData[Write::OPEN] ?? 0 ) > 0;

			$written = true;

			if( $kept === false && $open === true ) {

				// A step that only looks has done its work in Members: a row that the database refuses to write is written once more with its COMMIT (catchUp()), and the mail does not wait for it. In a step that writes the refusal is the step's
				try {
					if( self::keepIn( $appData, $client, $key ) === false )
						return 0;
				}
				catch( \PDOException $e ) {

					if( ( $appData[Write::LOOKS] ?? false ) !== true )
						throw $e;

					$written = false;
				}
			}
			elseif( $kept === false && self::keep( $appData, $client, $key, $about ) === false )
				return 0;

			if( $open === true ) {
				$appData[self::PENDING][] = [ $mail, $about, $key, $client, $written ];

				return 1;
			}

			return self::queue( $appData, $mail, $about, $key, $client );
		}

		/**
		 *	Put the mails that waited for the COMMIT of a transaction of Write into the outbox, once no transaction is open. A transaction that went back takes its mails with it (discard())
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function flush( array &$appData ): void {

			if( (int) ( $appData[Write::OPEN] ?? 0 ) > 0 )
				return;

			$pending = (array) ( $appData[self::PENDING] ?? [] );
			unset( $appData[self::PENDING] );

			foreach( $pending as [ $mail, $about, $key, $client ] )
				self::queue( $appData, $mail, $about, $key, $client );
		}

		/**
		 *	Drop the mails that waited for a COMMIT that did not come, with their rows, which went back with the transaction
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function discard( array &$appData ): void {

			if( (int) ( $appData[Write::OPEN] ?? 0 ) === 0 )
				unset( $appData[self::PENDING] );
		}

		/**
		 *	Write the rows of the keys that a step that only looks (Write::run(), $writes false) could not keep, in a transaction of their own: the transaction of the step ended in a failure after the step - the COMMIT was refused, or the database took the transaction back itself - and the rows went back with it ($all), or the database
		 *	refused to write a row - the step has done its work in Members and its answer stands either way, so the mails it made go on. The transaction waits for the lock as every one does (Db::BUSY) and is made once. A client that is not there by then has
		 *	no row and no mail. Where the rows cannot be written either, the mails are queued with no row, with one warning that names neither a client nor an address: such a mail waits in the outbox under a key that nothing holds, so that the
		 *	deletion of its client does not find it (the limit (e) of the class). Where a transaction is open the mails are the one that is open's: nothing is done
		 *
		 *	@param		array 		&$appData
		 *	@param		bool			$all						Whether the rows of all the mails that wait went back with the transaction; otherwise only the mails whose row was refused are written
		 *
		 *	@return 	void
		 */
		public static function catchUp( array &$appData, bool $all ): void {

			$pending = (array) ( $appData[self::PENDING] ?? [] );

			if( (int) ( $appData[Write::OPEN] ?? 0 ) > 0 || array_filter( $pending, static fn( array $each ): bool => $all === true || ( $each[4] ?? true ) === false ) === [] )
				return;

			$kept = [];

			try {
				Db::transaction( $appData, static function() use ( &$appData, $pending, $all, &$kept ): void {

					$kept = [];

					foreach( $pending as $each )
						if( ( $all === false && ( $each[4] ?? true ) === true ) || self::keepIn( $appData, $each[3], $each[2] ) === true )
							$kept[] = $each;
				} );
			}
			catch( \PDOException $e ) {
				trigger_error( 'CrmPortal: a mail to the owner waits in the outbox with no row that names its key ('. ( Write::busy( $e ) === true ? 'the database is held' : 'the database refused' ). ')', E_USER_WARNING );

				return;
			}

			$appData[self::PENDING] = $kept;
		}

		/**
		 *	The mail into the outbox, and the second look at the client: where it is gone the mail is taken back
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$mail					to, subject, body, replyTo
		 *	@param		string		$about
		 *	@param		string		$key
		 *	@param		array 		$client
		 *
		 *	@return 	int|string
		 */
		private static function queue( array &$appData, array $mail, string $about, string $key, array $client ): int|string {

			$taken = \Nino\Modules\Crm\Mail::deliver( $appData, [ $mail ], $about, false, $key, \Nino\Mail::CLIENT );

			// The client was deleted between the row and the mail: its step has read the rows before this mail was in the outbox
			if( self::held( $appData, $client ) === false && self::withdraw( $appData, [ $key ] ) === false )
				trigger_error( 'CrmPortal: '. $about. ' of a client that is deleted could not be taken back from the outbox', E_USER_WARNING );

			return $taken;
		}

		/**
		 *	The key of the mail about a report of a problem
		 *
		 *	@param		int				$row					The id of the report
		 *
		 *	@return 	string
		 */
		public static function problemKey( int $row ): string {

			return \Nino\Modules\CrmPortal::KEY. '/problem-'. $row;
		}

		/**
		 *	The key of the mail about a revocation
		 *
		 *	@param		int				$id						The id of the record of the revocation
		 *
		 *	@return 	string
		 */
		public static function revocationKey( int $id ): string {

			return \Nino\Modules\CrmPortal::KEY. '/revocation-'. $id;
		}

		/**
		 *	The key of the mail about changed data, made before the data are written - the core writes them in a transaction of its own, which no row can join, so the row goes first and where the write is refused the row stays, one that names no mail - of what
		 *	was posted and what the client was: the same post for the same client is the same mail
		 *
		 *	@param		int				$clientId
		 *	@param		array 		$posted				The fields that were posted
		 *	@param		array 		$before				The fields of the client as they were
		 *	@param		string		$email				The address of the account
		 *
		 *	@return 	string
		 */
		public static function dataKey( int $clientId, array $posted, array $before, string $email ): string {

			return \Nino\Modules\CrmPortal::KEY. '/data-'. $clientId. '-'. substr( hash( 'sha256', (string) json_encode( [ $posted, $before, $email ] ) ), 0, 16 );
		}

		/**
		 *	Keep the key of a mail of a client in the row of portal_state that names it, where the client is there: one statement, so that the look at the client and the write are one. The rows of mails that no outbox keeps any more are deleted
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				id and number
		 *	@param		string		$key
		 *	@param		string		$about				What the warning names
		 *
		 *	@return 	bool											false where the client is not there - no warning: a deletion came first - or where the key cannot be kept, a warning then: no mail is queued whose key nobody knows
		 */
		private static function keep( array &$appData, array $client, string $key, string $about ): bool {

			$group = Clients::group( (string) ( $client['number'] ?? '' ) );
			$id = (int) ( $client['id'] ?? 0 );

			if( $group === '' || $id < 1 ) {
				trigger_error( 'CrmPortal: '. $about. ' was not sent: the client has no group to keep its key under', E_USER_WARNING );

				return false;
			}

			try {
				return self::keepIn( $appData, $client, $key );
			}
			catch( \PDOException $e ) {
				trigger_error( 'CrmPortal: '. $about. ' was not sent: its key could not be kept ('. ( Write::busy( $e ) === true ? 'the database is held' : 'the database refused' ). ')', E_USER_WARNING );

				return false;
			}
		}

		/**
		 *	Write the row of a key where the caller is in a transaction, or in a statement of its own before it writes: no catch - a database that is held or refuses is the failure of the caller, which answers it as it answers its own write
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				id and number
		 *	@param		string		$key
		 *
		 *	@return 	bool											false where the client is not there or has no group: nothing is queued for it
		 *
		 *	@throws		\PDOException
		 */
		public static function keepIn( array &$appData, array $client, string $key ): bool {

			$group = Clients::group( (string) ( $client['number'] ?? '' ) );
			$id = (int) ( $client['id'] ?? 0 );

			if( $group === '' || $id < 1 )
				return false;

			$now = \Nino\MailQueue::now( $appData );
			Db::exec( $appData, 'DELETE FROM portal_state WHERE SUBSTR( name, 1, :n ) = :kept AND CAST( value AS INTEGER ) < :cut', [ 'n' => strlen( self::KEPT ), 'kept' => self::KEPT, 'cut' => $now - self::KEPT_FOR ] );

			return Db::exec( $appData, 'INSERT INTO portal_state ( name, value ) SELECT :name, :value WHERE EXISTS ( SELECT 1 FROM clients WHERE id = :id ) ON CONFLICT( name ) DO UPDATE SET value = excluded.value',
				[ 'name' => self::KEPT. $group. '.'. $key, 'value' => (string) $now, 'id' => $id ] ) === 1;
		}

		/**
		 *	Whether the client is there. A database that cannot be read is no answer that the client is gone: it is there
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				id
		 *
		 *	@return 	bool
		 */
		private static function held( array &$appData, array $client ): bool {

			try {
				return Db::row( $appData, 'SELECT id FROM clients WHERE id = :id', [ 'id' => (int) $client['id'] ] ) !== null;
			}
			catch( \PDOException $e ) {
				return true;
			}
		}

		/**
		 *	The keys the portal holds of the mails of the clients that were deleted or are being deleted: the rows of one group, or of every group where none is named
		 *
		 *	@param		array 		&$appData
		 *	@param		string|null	$group				The group of a client (k-0001); null for every group
		 *
		 *	@return 	array											name of the row => [ group, key ]
		 */
		public static function kept( array &$appData, ?string $group = null ): array {

			$prefix = self::KEPT. ( $group ?? '' );
			$found = [];

			foreach( Db::rows( $appData, 'SELECT name FROM portal_state WHERE SUBSTR( name, 1, :n ) = :prefix ORDER BY name', [ 'n' => strlen( $prefix ), 'prefix' => $prefix ] ) as $row ) {

				$name = (string) $row['name'];
				$rest = substr( $name, strlen( self::KEPT ) );
				$cut = strpos( $rest, '.' );

				// A row that has no group and key is none of the portal's mails: it is left alone, and so is a row of another group whose name begins with the same letters
				if( $cut === false || $cut === 0 || strlen( $rest ) === $cut + 1 || ( $group !== null && substr( $rest, 0, $cut ) !== $group ) )
					continue;

				$found[$name] = [ substr( $rest, 0, $cut ), substr( $rest, $cut + 1 ) ];
			}

			return $found;
		}

		/**
		 *	Delete rows of kept keys: the mails they name are out of the outbox
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$names				The names of the rows
		 *
		 *	@return 	void
		 */
		public static function forget( array &$appData, array $names ): void {

			foreach( $names as $name )
				Db::exec( $appData, 'DELETE FROM portal_state WHERE name = :name', [ 'name' => (string) $name ] );
		}

		/**
		 *	Take the mails of keys out of the outbox, with their text: \Nino\Mail::withdraw() for each key. A mail that a deliverer holds, or that cannot be taken out because the outbox cannot be written or read, is no mail that is gone -
		 *	\Nino\Mail::state() says waiting or unreadable for it -, and the answer is false; the other keys are withdrawn all the same. The attempt that a deliverer holds is the last one the mail has (the outbox ends it with
		 *	the attempt), and the state says waiting until the deliverer is through
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$keys					The keys the portal made
		 *
		 *	@return 	bool											Whether none of the keys waits any more
		 */
		public static function withdraw( array &$appData, array $keys ): bool {

			$done = true;

			foreach( $keys as $key )
				if( \Nino\Mail::withdraw( $appData, (string) $key ) === false && in_array( \Nino\Mail::state( $appData, (string) $key ), [ \Nino\Mail::STATE_WAITING, \Nino\Mail::STATE_UNREADABLE ], true ) === true )
					$done = false;

			return $done;
		}

		/**
		 *	The markup of a template of the feature, drawn - the fills of the project and the band - and finished: a mail with no body is no mail
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$name
		 *
		 *	@return 	string
		 *
		 *	@throws		\OutOfBoundsException			The template is missing or empty
		 */
		private static function markup( array &$appData, string $name ): string {

			return \Nino\Html::renderHtml( $appData, self::body( $appData, self::TEMPLATES, $name ) );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		string		$directory
		 *	@param		string		$name
		 *
		 *	@return 	string
		 *
		 *	@throws		\OutOfBoundsException			The template is missing or empty
		 */
		private static function body( array &$appData, string $directory, string $name ): string {

			$markup = \Nino\Feature::template( $appData, $directory, $name );

			if( $markup === '' )
				throw new \OutOfBoundsException( 'the template '. $directory. '/'. $name. '.tpl is missing or empty' );

			return $markup;
		}

		/**
		 *	The contact address of the company, as the owner wrote it
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										'' where there is none that is an address
		 */
		private static function owner( array &$appData ): string {

			$owner = trim( (string) \Nino\Html::resolveTextfill( $appData, '/project/company/contact/email' ) );

			return filter_var( $owner, FILTER_VALIDATE_EMAIL ) === false ? '' : $owner;
		}

		/**
		 *	The address of a page of the surface of the CRM, absolute
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$place				The place on the page: #client-7
		 *
		 *	@return 	string										'' where the site has no address to link to
		 */
		private static function surface( array &$appData, string $place ): string {

			return \Nino\Html::absoluteUrl( $appData, '/crm'. $place );
		}

		/**
		 *	Who an account is called by in a mail: the name and the address, or the address alone, on one line
		 *
		 *	@param		array 		$account			email and name, or member_email and member_name
		 *
		 *	@return 	string
		 */
		private static function who( array $account ): string {

			$name = self::line( (string) ( $account['name'] ?? $account['member_name'] ?? '' ) );
			$email = self::line( (string) ( $account['email'] ?? $account['member_email'] ?? '' ) );

			return $name !== '' && $email !== '' ? $name. ' <'. $email. '>' : ( $name !== '' ? $name : $email );
		}

		/**
		 *	A text on one line: no control character, no separator of lines, runs of blanks as one
		 *
		 *	@param		string		$text
		 *
		 *	@return 	string
		 */
		private static function line( string $text ): string {

			return trim( (string) preg_replace( '/[\s\p{C}\p{Zl}\p{Zp}]+/u', ' ', $text ) );
		}

		/**
		 *	A value for a body: escaped, and with the brackets of a fill or a shortcode written as entities, so that nothing in it is read again
		 *
		 *	@param		string		$text
		 *
		 *	@return 	string
		 */
		private static function escape( string $text ): string {

			return \Nino\Components::escape( $text );
		}
	}
}

<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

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
	 *	@package						Dape/Nino
	 */
	class Mail {

		/**	The folder of the templates of the feature, as \Nino\Filesystem resolves it	*/
		public const string TEMPLATES = '/features/CrmPortal/templates';

		/**	The root of the words of the mails	*/
		public const string WORDS = '/feature/crm-portal/';

		/**	How many mails about changed data one account causes in an hour	*/
		public const int DATA_LIMIT = 5;

		/**
		 *	Mail the owner that a client changed its data in the portal: one mail to the contact address of the company, with the client's number and company, the fields that changed as they were and as they are now, and the account
		 *	that changed them; the reply goes to that account
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it, after the change
		 *	@param		array 		$changes			field => [ before, after ] of each field that is different - the fields of the form, and login: the address the account signs in with, which the member changed
		 *	@param		array 		$account			The account of Members that changed them: id, email and name
		 *	@param		string		$counter			The counter of the cap of an hour for the account: the mails about the data and the mail about the sign-in address have one each, so that the one does not use the other up
		 *
		 *	@return 	int|string								How many mails the outbox took; 'address' where the company has no contact address that is one, 'limit' where the cap of mails an hour refused it
		 */
		public static function dataChanged( array &$appData, array $client, array $changes, array $account, string $counter = 'crm-portal-data-mail' ): int|string {

			// Not more than a few of these an hour for one account: a client that saves in a loop does not fill the inbox of the owner - what it saved is saved all the same
			if( is_string( $account['id'] ?? null ) === true && \Nino\Feature::count( $appData, $counter, (string) $account['id'], self::DATA_LIMIT, 3600 ) === false )
				return 'limit';

			return self::made( $appData, 'the changed data of client '. $client['number'], static function() use ( &$appData, $client, $changes, $account ): int|string {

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
					\Nino\Modules\CrmPortal::KEY. '/data-'. (int) $client['id']. '-'. substr( hash( 'sha256', (string) json_encode( [ $changes, (string) $account['email'] ] ) ), 0, 16 ) );
			} );
		}

		/**
		 *	Mail the owner that a client took a consent back in the portal: one mail to the contact address of the company (the reply to the account, the link to the card of the client in the surface). The customer gets no mail
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$revocation		The record of kind revocation, as Consent::revoke() has it: it holds the purpose and the project of the consent
		 *	@param		array 		$client				As Clients::get() has it
		 *
		 *	@return 	int|string								How many mails the outbox took; 'address' where the site has no address to link to or the company has no contact address, 'limit' where the cap of mails an hour refused it
		 */
		public static function revoked( array &$appData, array $revocation, array $client ): int|string {

			return self::made( $appData, 'the revocation of a consent', static function() use ( &$appData, $revocation, $client ): int|string {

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
					], [], [ $purpose, $project === '' ? self::word( $appData, 'mail-consent/all' ) : $name, $customer ], \Nino\Modules\CrmPortal::KEY. '/revocation-'. (int) $revocation['id'] );
			} );
		}

		/**
		 *	Mail the owner that a client reported a problem of the portal: one mail to the contact address of the company (the reply to the account, the text the client wrote with its line breaks, the page it was written on as an
		 *	absolute link, the client, the time, the browser and a button to the card of the client in the surface). The customer gets no mail
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it
		 *	@param		array 		$account			member_name and member_email of the account that reported it
		 *	@param		string		$text					As Problem::clean() has it
		 *	@param		string		$page					A path of the portal with its query, '' for none
		 *	@param		string		$agent				The browser on one line, '' for none
		 *	@param		string		$at						Y-m-d\TH:i:s\Z
		 *	@param		int				$row					The id of the report: the key of the mail
		 *
		 *	@return 	int|string								How many mails the outbox took; 'address' or 'limit'
		 */
		public static function problem( array &$appData, array $client, array $account, string $text, string $page, string $agent, string $at, int $row ): int|string {

			return self::made( $appData, 'a problem of client '. $client['number'], static function() use ( &$appData, $client, $account, $text, $page, $agent, $at, $row ): int|string {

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
					], [ '[[report]]' => $text ], [ mb_substr( $customer, 0, 80, 'UTF-8' ), mb_substr( self::line( $where ), 0, 80, 'UTF-8' ) ], \Nino\Modules\CrmPortal::KEY. '/problem-'. $row );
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
		 *
		 *	@return 	int|string								How many mails the outbox took; 'address' where the site has no address to link to or the company has no contact address, 'limit' where the cap of mails an hour refused it
		 *
		 *	@throws		\OutOfBoundsException			The template or a word the project lacks
		 */
		public static function toOwner( array &$appData, string $directory, string $template, string $words, string $about, array $account, string $link, array $values, array $free, array $subject, string $key ): int|string {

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

			return self::deliver( $appData, $owner, self::word( $appData, $words. '/subject', ...array_merge( $subject, [ self::line( $who ) ] ) ), strtr( $markup, $tokens ), (string) ( $account['email'] ?? '' ), 'the mail about the '. $about, $key );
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
		 *	Hand the mail to the outbox of the kernel: a mail a visitor set off, to the owner. It is rendered, so that the outbox keeps the finished mail
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$to
		 *	@param		string		$subject
		 *	@param		string		$body
		 *	@param		string		$replyTo			The address of the account; none where it is no address
		 *	@param		string		$about
		 *	@param		string		$key
		 *
		 *	@return 	int|string
		 */
		private static function deliver( array &$appData, string $to, string $subject, string $body, string $replyTo, string $about, string $key ): int|string {

			return \Nino\Modules\Crm\Mail::deliver( $appData, [ [
				'to'      => $to,
				'subject' => $subject,
				'body'    => $body,
				'replyTo' => filter_var( $replyTo, FILTER_VALIDATE_EMAIL ) === false ? '' : $replyTo,
			] ], $about, false, $key, \Nino\Mail::CLIENT );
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
